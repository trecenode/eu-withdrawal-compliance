<?php
/**
 * Standalone self-check for the ALTCHA proof-of-work verification.
 *
 * This is the gate that decides whether a submission is a human or a script,
 * so the arithmetic gets a check that fails loudly if it drifts. Run with
 * plain PHP, no WordPress and no test framework:
 *
 *     php tests/test-altcha.php
 *
 * @package Trece_Withdrawal_EU
 */

// ── Minimal WordPress surface ──────────────────────────────────────────────

define( 'ABSPATH', __DIR__ );

$GLOBALS['options'] = array();

function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['options'] ) ? $GLOBALS['options'][ $name ] : $default;
}

function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['options'][ $name ] = $value;
	return true;
}

define( 'MINUTE_IN_SECONDS', 60 );

function sanitize_text_field( $value ) {
	return trim( (string) $value );
}

function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

function __( $text, $domain = null ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames
	return $text;
}

/**
 * Deterministic stand-in for wp_rand(), so the amortised purge fires exactly
 * when a check wants it to.
 */
$GLOBALS['rand_value'] = 2;

function wp_rand( $min = 0, $max = 0 ) {
	return $GLOBALS['rand_value'];
}

/**
 * Enough of $wpdb to exercise the replay guard.
 *
 * The guard leans on one property of the real options table: `option_name`
 * carries a unique index, so `INSERT IGNORE` reports zero affected rows when
 * the name is already taken. That is the contract reproduced here — MySQL
 * enforces it across concurrent connections, which no unit test can stage.
 */
class Trece_WDEU_Test_Wpdb {

	/** @var string Options table name. */
	public $options = 'wp_options';

	/** @var array<string,string> Stored rows, option_name => option_value. */
	public $rows = array();

	/** @var int Statements executed, to prove the purge did or did not run. */
	public $deletes = 0;

	public function prepare( $query, ...$args ) {

		foreach ( $args as $arg ) {
			$replacement = is_int( $arg ) ? (string) $arg : "'" . $arg . "'";
			$query       = preg_replace( '/%[sd]/', $replacement, $query, 1 );
		}

		return $query;
	}

	public function esc_like( $text ) {
		return addcslashes( $text, '_%\\' );
	}

	public function query( $query ) {

		if ( preg_match( "/^INSERT IGNORE INTO .* VALUES \('([^']+)', '([^']+)'/", $query, $m ) ) {

			if ( isset( $this->rows[ $m[1] ] ) ) {
				return 0; // Unique index rejected the duplicate.
			}

			$this->rows[ $m[1] ] = $m[2];

			return 1;
		}

		if ( preg_match( "/^DELETE FROM .* LIKE '([^']*)%' AND option_value < (\d+)/", $query, $m ) ) {

			++$this->deletes;

			$prefix = stripslashes( $m[1] );

			foreach ( $this->rows as $name => $value ) {
				if ( 0 === strpos( $name, $prefix ) && (int) $value < (int) $m[2] ) {
					unset( $this->rows[ $name ] );
				}
			}

			return 1;
		}

		return false;
	}
}

$GLOBALS['wpdb'] = new Trece_WDEU_Test_Wpdb();

require_once dirname( __DIR__ ) . '/includes/class-altcha.php';

$key = 'test-signing-key';
$now = 1700000000;

/**
 * Build the payload a browser would post for a given challenge.
 *
 * @param array  $challenge Challenge as minted by the server.
 * @param int    $number    Solution the browser found.
 * @param string $algorithm Algorithm claimed by the client.
 *
 * @return string Base64 payload.
 */
function trece_wdeu_test_payload( $challenge, $number, $algorithm = 'SHA-256' ) {

	return base64_encode(
		wp_json_encode_compat(
			array(
				'algorithm' => $algorithm,
				'challenge' => $challenge['challenge'],
				'number'    => $number,
				'salt'      => $challenge['salt'],
				'signature' => $challenge['signature'],
				'took'      => 42,
			)
		)
	);
}

/**
 * Mint a challenge the way the server does, with a fixed number and expiry.
 *
 * @param int    $number  Number the browser is meant to find.
 * @param int    $expires Expiry timestamp to embed in the salt.
 * @param string $key     Signing key.
 *
 * @return array
 */
function trece_wdeu_test_challenge( $number, $expires, $key ) {

	$salt      = 'a1b2c3d4e5f60718293a4b5c' . '?expires=' . $expires;
	$challenge = hash( 'sha256', $salt . $number );

	return array(
		'challenge' => $challenge,
		'salt'      => $salt,
		'signature' => hash_hmac( 'sha256', $challenge, $key ),
	);
}

/**
 * json_encode with the flags the plugin would use.
 *
 * @param mixed $data Data to encode.
 *
 * @return string
 */
function wp_json_encode_compat( $data ) {
	return json_encode( $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
}

// ── Checks ─────────────────────────────────────────────────────────────────

$passed = 0;
$failed = 0;

/**
 * Assert a condition, reporting the outcome.
 *
 * @param bool   $condition Condition to assert.
 * @param string $label     What is being checked.
 *
 * @return void
 */
function trece_wdeu_check( $condition, $label ) {

	global $passed, $failed;

	if ( $condition ) {
		++$passed;
		echo "  ok   $label\n";
	} else {
		++$failed;
		echo "  FAIL $label\n";
	}
}

echo "ALTCHA verification\n";

$valid_challenge = trece_wdeu_test_challenge( 1234, $now + 600, $key );

trece_wdeu_check(
	Trece_WDEU_Altcha::verify_payload( trece_wdeu_test_payload( $valid_challenge, 1234 ), $key, $now ),
	'a correctly solved challenge is accepted'
);

trece_wdeu_check(
	! Trece_WDEU_Altcha::verify_payload( trece_wdeu_test_payload( $valid_challenge, 1235 ), $key, $now ),
	'a wrong number is rejected'
);

trece_wdeu_check(
	! Trece_WDEU_Altcha::verify_payload( trece_wdeu_test_payload( $valid_challenge, 1234 ), 'other-key', $now ),
	'a challenge signed with another key is rejected'
);

// A client that mints and solves its own challenge: internally consistent,
// but never signed by this site.
$forged = trece_wdeu_test_challenge( 7, $now + 600, 'attacker-key' );

trece_wdeu_check(
	! Trece_WDEU_Altcha::verify_payload( trece_wdeu_test_payload( $forged, 7 ), $key, $now ),
	'a self-minted challenge is rejected'
);

$expired = trece_wdeu_test_challenge( 1234, $now - 1, $key );

trece_wdeu_check(
	! Trece_WDEU_Altcha::verify_payload( trece_wdeu_test_payload( $expired, 1234 ), $key, $now ),
	'an expired challenge is rejected'
);

// A salt claiming an expiry further out than the server ever mints: the sign
// of a replayed or hand-built salt.
$far_future = trece_wdeu_test_challenge( 1234, $now + ( 10 * Trece_WDEU_Altcha::EXPIRY ), $key );

trece_wdeu_check(
	! Trece_WDEU_Altcha::verify_payload( trece_wdeu_test_payload( $far_future, 1234 ), $key, $now ),
	'an over-long expiry is rejected'
);

$no_expiry            = trece_wdeu_test_challenge( 1234, $now + 600, $key );
$no_expiry['salt']    = 'a1b2c3d4e5f60718293a4b5c';
$no_expiry['challenge'] = hash( 'sha256', $no_expiry['salt'] . 1234 );
$no_expiry['signature'] = hash_hmac( 'sha256', $no_expiry['challenge'], $key );

trece_wdeu_check(
	! Trece_WDEU_Altcha::verify_payload( trece_wdeu_test_payload( $no_expiry, 1234 ), $key, $now ),
	'a salt without an expiry is rejected'
);

trece_wdeu_check(
	! Trece_WDEU_Altcha::verify_payload( trece_wdeu_test_payload( $valid_challenge, 1234, 'SHA-1' ), $key, $now ),
	'an unexpected algorithm is rejected'
);

foreach ( array( '', 'not-base64-@@@', base64_encode( 'not json' ), base64_encode( '{"algorithm":"SHA-256"}' ) ) as $i => $junk ) {
	trece_wdeu_check(
		! Trece_WDEU_Altcha::verify_payload( $junk, $key, $now ),
		"malformed payload #$i is rejected"
	);
}

echo "\nChallenge minting\n";

$minted = Trece_WDEU_Altcha::create_challenge();

trece_wdeu_check(
	'SHA-256' === $minted['algorithm'] && 64 === strlen( $minted['challenge'] ) && false !== strpos( $minted['salt'], '?expires=' ),
	'a minted challenge carries the algorithm, a hash and an expiry'
);

// Solve it the way the browser does, by searching for the number.
$solution = null;

for ( $n = 0; $n <= Trece_WDEU_Altcha::MAX_NUMBER; $n++ ) {
	if ( hash( 'sha256', $minted['salt'] . $n ) === $minted['challenge'] ) {
		$solution = $n;
		break;
	}
}

trece_wdeu_check( null !== $solution, 'a minted challenge is solvable within maxnumber' );

echo "\nReplay guard\n";

// Drive the real entry point: validate() verifies the payload and then claims
// it, which is the pair a replayer attacks.
$solved = base64_encode(
	wp_json_encode_compat(
		array(
			'algorithm' => 'SHA-256',
			'challenge' => $minted['challenge'],
			'number'    => $solution,
			'salt'      => $minted['salt'],
			'signature' => $minted['signature'],
			'took'      => 42,
		)
	)
);

$_POST['altcha'] = $solved;

trece_wdeu_check(
	array() === Trece_WDEU_Altcha::validate( array() ),
	'a freshly solved payload is accepted'
);

trece_wdeu_check(
	array() !== Trece_WDEU_Altcha::validate( array() ),
	'the same payload posted again is rejected'
);

// The claim is keyed on the challenge, not on the whole payload: re-timing the
// solution must not mint a fresh key.
$_POST['altcha'] = base64_encode(
	wp_json_encode_compat(
		array(
			'algorithm' => 'SHA-256',
			'challenge' => $minted['challenge'],
			'number'    => $solution,
			'salt'      => $minted['salt'],
			'signature' => $minted['signature'],
			'took'      => 999,
		)
	)
);

trece_wdeu_check(
	array() !== Trece_WDEU_Altcha::validate( array() ),
	'the same challenge under a different solving time is rejected'
);

// A second, independent challenge still gets through: the guard burns one
// challenge, not the whole feature.
$second = Trece_WDEU_Altcha::create_challenge();

for ( $n = 0; $n <= Trece_WDEU_Altcha::MAX_NUMBER; $n++ ) {
	if ( hash( 'sha256', $second['salt'] . $n ) === $second['challenge'] ) {
		break;
	}
}

$_POST['altcha'] = base64_encode(
	wp_json_encode_compat(
		array(
			'algorithm' => 'SHA-256',
			'challenge' => $second['challenge'],
			'number'    => $n,
			'salt'      => $second['salt'],
			'signature' => $second['signature'],
			'took'      => 42,
		)
	)
);

trece_wdeu_check(
	array() === Trece_WDEU_Altcha::validate( array() ),
	'a different challenge is still accepted'
);

echo "\nClaim housekeeping\n";

$wpdb = $GLOBALS['wpdb'];

trece_wdeu_check( 0 === $wpdb->deletes, 'the purge stays out of the way on a normal submission' );

// Force the amortised sweep, with one stale row and one still guarding a
// solvable challenge.
$wpdb->rows['trece_wdeu_altcha_used_stale']   = (string) ( time() - 1 );
$wpdb->rows['trece_wdeu_altcha_used_current'] = (string) ( time() + Trece_WDEU_Altcha::EXPIRY );

// The sweep runs inside the claim, which validate() only reaches on a payload
// that verifies — so this needs a real third challenge, not junk.
$third = Trece_WDEU_Altcha::create_challenge();

for ( $t = 0; $t <= Trece_WDEU_Altcha::MAX_NUMBER; $t++ ) {
	if ( hash( 'sha256', $third['salt'] . $t ) === $third['challenge'] ) {
		break;
	}
}

$GLOBALS['rand_value'] = 1;

$_POST['altcha'] = base64_encode(
	wp_json_encode_compat(
		array(
			'algorithm' => 'SHA-256',
			'challenge' => $third['challenge'],
			'number'    => $t,
			'salt'      => $third['salt'],
			'signature' => $third['signature'],
			'took'      => 42,
		)
	)
);

Trece_WDEU_Altcha::validate( array() );

trece_wdeu_check(
	! isset( $wpdb->rows['trece_wdeu_altcha_used_stale'] ),
	'an expired claim is swept'
);

trece_wdeu_check(
	isset( $wpdb->rows['trece_wdeu_altcha_used_current'] ),
	'a claim still guarding a solvable challenge survives the sweep'
);

echo "\n$passed passed, $failed failed\n";

exit( $failed > 0 ? 1 : 0 );
