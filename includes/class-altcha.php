<?php
/**
 * ALTCHA proof-of-work verification for the public form.
 *
 * Self-hosted: the challenge is minted here and signed with a key that never
 * leaves the site, so no third-party service sees the visitor. The widget is
 * bundled, nothing is fetched from a CDN.
 *
 * Wire-format is the ALTCHA v1 challenge/payload pair, which the bundled v3
 * widget still speaks:
 *
 *   challenge = SHA-256( salt . number )
 *   signature = HMAC-SHA-256( challenge, site key )
 *
 * The browser searches for `number`, posts the solved payload back, and this
 * class recomputes both halves before accepting the request.
 *
 * @package Trece_Withdrawal_EU
 * @since   1.9.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Trece_WDEU_Altcha
 *
 * @since 1.9.0
 */
class Trece_WDEU_Altcha {

	/**
	 * admin-ajax action serving the challenge.
	 *
	 * @var string
	 */
	const AJAX_ACTION = 'trece_wdeu_altcha_challenge';

	/**
	 * Option holding the site's signing key.
	 *
	 * @var string
	 */
	const KEY_OPTION = 'trece_wdeu_altcha_key';

	/**
	 * Option-name prefix of the single-use claim rows.
	 *
	 * @var string
	 */
	const CLAIM_PREFIX = 'trece_wdeu_altcha_used_';

	/**
	 * Seconds a minted challenge stays solvable.
	 *
	 * @var int
	 */
	const EXPIRY = 900;

	/**
	 * Upper bound of the number the browser searches for.
	 *
	 * @var int
	 */
	const MAX_NUMBER = 60000;

	/**
	 * Registered script handle.
	 *
	 * @var string
	 */
	const HANDLE = 'trece-wdeu-altcha';

	/**
	 * Hook the widget, its challenge endpoint and its check — or nothing at all.
	 *
	 * @return void
	 */
	public static function init() {

		if ( ! self::enabled() ) {
			return;
		}

		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_challenge' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_challenge' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'trece_wdeu_form_before_submit', array( __CLASS__, 'render_widget' ) );
		add_filter( 'trece_wdeu_validation_errors', array( __CLASS__, 'validate' ), 10, 2 );
	}

	/**
	 * Whether the anti-bot check is switched on.
	 *
	 * @return bool
	 */
	public static function enabled() {

		$enabled = ! empty( Trece_WDEU_Plugin::instance()->get_settings()['altcha_enabled'] );

		/**
		 * Filter whether the ALTCHA anti-bot check runs on the public form.
		 *
		 * @since 1.9.0
		 *
		 * @param bool $enabled Value from the settings.
		 */
		return (bool) apply_filters( 'trece_wdeu_altcha_enabled', $enabled );
	}

	/*
	|----------------------------------------------------------------------
	| Front-end
	|----------------------------------------------------------------------
	*/

	/**
	 * Register the bundled widget.
	 *
	 * Registered rather than enqueued: the form may be rendered by a shortcode
	 * on any page, so the actual enqueue happens in {@see self::render_widget()}
	 * and lands in the footer with the rest of the front-end scripts.
	 *
	 * @return void
	 */
	public static function register_assets() {

		wp_register_script(
			self::HANDLE,
			TRECE_WDEU_URL . 'assets/js/altcha.min.js',
			array(),
			TRECE_WDEU_VERSION,
			true
		);

		wp_add_inline_script(
			self::HANDLE,
			sprintf(
				'if(window.$altcha&&window.$altcha.i18n){window.$altcha.i18n.set(%s,%s);}',
				wp_json_encode( self::language_code() ),
				wp_json_encode( self::widget_strings() )
			)
		);
	}

	/**
	 * Print the widget inside the public form.
	 *
	 * @return void
	 */
	public static function render_widget() {

		wp_enqueue_script( self::HANDLE );

		printf(
			'<div class="trece-wdeu-field trece-wdeu-altcha"><altcha-widget challenge="%s" name="altcha"></altcha-widget><noscript><p class="trece-wdeu-field-desc">%s</p></noscript></div>',
			esc_url( add_query_arg( 'action', self::AJAX_ACTION, admin_url( 'admin-ajax.php' ) ) ),
			esc_html__( 'This form needs JavaScript enabled to verify you are not a bot.', 'trece-euwd-compliance' )
		);
	}

	/**
	 * Two-letter language code the widget strings are registered under.
	 *
	 * @return string
	 */
	private static function language_code() {

		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();

		return strtolower( substr( str_replace( '-', '_', (string) $locale ), 0, 2 ) );
	}

	/**
	 * Translatable widget strings.
	 *
	 * Only the ones the checkbox flow can reach; the audio and code-challenge
	 * screens are never opened, since verification is local.
	 *
	 * @return array<string,string>
	 */
	private static function widget_strings() {

		return array(
			'ariaLinkLabel'         => __( 'ALTCHA (official website)', 'trece-euwd-compliance' ),
			'cancel'                => __( 'Cancel', 'trece-euwd-compliance' ),
			'error'                 => __( 'Verification failed. Try again later.', 'trece-euwd-compliance' ),
			'expired'               => __( 'Verification expired. Try again.', 'trece-euwd-compliance' ),
			'footer'                => sprintf(
				/* translators: %s: ALTCHA link markup. */
				__( 'Protected by %s', 'trece-euwd-compliance' ),
				'<a href="https://altcha.org/" tabindex="-1" target="_blank" rel="noopener" aria-label="ALTCHA">ALTCHA</a>'
			),
			'label'                 => __( 'I am not a robot', 'trece-euwd-compliance' ),
			'loading'               => __( 'Loading…', 'trece-euwd-compliance' ),
			'reload'                => __( 'Reload', 'trece-euwd-compliance' ),
			'verificationRequired'  => __( 'Verification required!', 'trece-euwd-compliance' ),
			'verified'              => __( 'Verified', 'trece-euwd-compliance' ),
			'verify'                => __( 'Verify', 'trece-euwd-compliance' ),
			'verifying'             => __( 'Verifying…', 'trece-euwd-compliance' ),
			'waitAlert'             => __( 'Verifying… please wait.', 'trece-euwd-compliance' ),
		);
	}

	/*
	|----------------------------------------------------------------------
	| Challenge
	|----------------------------------------------------------------------
	*/

	/**
	 * Serve a freshly minted challenge.
	 *
	 * @return void
	 */
	public static function ajax_challenge() {

		nocache_headers();

		wp_send_json( self::create_challenge() );
	}

	/**
	 * Mint a signed challenge.
	 *
	 * @return array<string,mixed>
	 */
	public static function create_challenge() {

		$salt      = bin2hex( random_bytes( 12 ) ) . '?expires=' . ( time() + self::EXPIRY );
		$number    = random_int( 1, self::MAX_NUMBER );
		$challenge = hash( 'sha256', $salt . $number );

		return array(
			'algorithm' => 'SHA-256',
			'challenge' => $challenge,
			'maxnumber' => self::MAX_NUMBER,
			'salt'      => $salt,
			'signature' => hash_hmac( 'sha256', $challenge, self::signing_key() ),
		);
	}

	/**
	 * The site's signing key, created on first use.
	 *
	 * Autoload is off: it is only read when a challenge is minted or verified.
	 *
	 * @return string
	 */
	private static function signing_key() {

		$key = (string) get_option( self::KEY_OPTION, '' );

		if ( '' === $key ) {
			$key = bin2hex( random_bytes( 32 ) );
			update_option( self::KEY_OPTION, $key, false );
		}

		return $key;
	}

	/*
	|----------------------------------------------------------------------
	| Verification
	|----------------------------------------------------------------------
	*/

	/**
	 * Reject the submission when the solved payload does not check out.
	 *
	 * @param string[]      $errors Validation errors collected so far.
	 * @param WC_Order|null $order  Resolved order, or null. Unused.
	 *
	 * @return string[]
	 */
	public static function validate( $errors, $order = null ) {

		$payload = isset( $_POST['altcha'] ) ? sanitize_text_field( wp_unslash( $_POST['altcha'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The caller verified the form nonce before running this filter.

		if ( ! self::verify_payload( $payload, self::signing_key() ) || ! self::consume( $payload ) ) {
			$errors[] = __( 'Please complete the anti-bot verification and try again.', 'trece-euwd-compliance' );
		}

		return (array) $errors;
	}

	/**
	 * Destroy a verified payload so it cannot be reused.
	 *
	 * @param string $payload Base64 payload posted by the widget.
	 *
	 * @return bool False when the payload was already used.
	 */
	private static function consume( $payload ) {

		global $wpdb;

		$data = json_decode( (string) base64_decode( $payload, true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Already verified by verify_payload().
		$name = self::CLAIM_PREFIX . md5( (string) ( $data['challenge'] ?? '' ) );

		self::purge_expired_claims();

		$claimed = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomicity is the point; the option API cannot express it.
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
				$name,
				(string) ( time() + self::EXPIRY + MINUTE_IN_SECONDS )
			)
		);

		return 1 === (int) $claimed;
	}

	/**
	 * Drop claim rows whose challenge can no longer be solved.
	 *
	 * @return void
	 */
	private static function purge_expired_claims() {

		global $wpdb;

		if ( 1 !== wp_rand( 1, 50 ) ) {
			return;
		}

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
				$wpdb->esc_like( self::CLAIM_PREFIX ) . '%',
				time()
			)
		);
	}

	/**
	 * Whether a solved payload is genuine, unexpired and unused.
	 *
	 * @param string $payload Base64 payload posted by the widget.
	 * @param string $key     Signing key.
	 * @param int    $now     Current timestamp, for testing.
	 *
	 * @return bool
	 */
	public static function verify_payload( $payload, $key, $now = 0 ) {

		$now = $now ? (int) $now : time();

		if ( ! is_string( $payload ) || '' === $payload ) {
			return false;
		}

		$json = base64_decode( $payload, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Transport encoding of the widget payload, verified below.

		if ( false === $json ) {
			return false;
		}

		$data = json_decode( $json, true );

		if ( ! is_array( $data ) ) {
			return false;
		}

		foreach ( array( 'algorithm', 'challenge', 'number', 'salt', 'signature' ) as $field ) {
			if ( ! isset( $data[ $field ] ) || ! is_scalar( $data[ $field ] ) ) {
				return false;
			}
		}

		if ( 'SHA-256' !== $data['algorithm'] ) {
			return false;
		}

		$salt = (string) $data['salt'];

		if ( ! self::salt_is_current( $salt, $now ) ) {
			return false;
		}

		$challenge = hash( 'sha256', $salt . (int) $data['number'] );

		if ( ! hash_equals( $challenge, (string) $data['challenge'] ) ) {
			return false;
		}

		return hash_equals( hash_hmac( 'sha256', $challenge, (string) $key ), (string) $data['signature'] );
	}

	/**
	 * Whether the salt carries an expiry that has not passed yet.
	 *
	 * A salt without one is rejected: without an expiry a single solved payload
	 * would stay valid forever.
	 *
	 * @param string $salt Salt from the payload.
	 * @param int    $now  Current timestamp.
	 *
	 * @return bool
	 */
	private static function salt_is_current( $salt, $now ) {

		$parts = explode( '?', $salt, 2 );

		if ( ! isset( $parts[1] ) ) {
			return false;
		}

		$params = array();
		parse_str( $parts[1], $params );

		$expires = isset( $params['expires'] ) ? (int) $params['expires'] : 0;

		return $expires > $now && $expires <= $now + self::EXPIRY;
	}
}
