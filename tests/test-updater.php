<?php
/**
 * Standalone self-check for the GitHub tag selection.
 *
 * The tags endpoint returns commit order, not version order, so picking the
 * newest release is real logic and gets a check. Run with plain PHP:
 *
 *     php tests/test-updater.php
 *
 * @package Trece_Withdrawal_EU
 */

define( 'ABSPATH', __DIR__ );
define( 'HOUR_IN_SECONDS', 3600 );

require_once dirname( __DIR__ ) . '/includes/class-updater.php';

$failures = 0;

/**
 * Assert helper.
 *
 * @param string $label     What is being checked.
 * @param bool   $condition Result.
 */
function check( $label, $condition ) {
	global $failures;

	if ( $condition ) {
		echo "  ok   $label\n";
		return;
	}

	$failures++;
	echo "  FAIL $label\n";
}

function tag( $name, $url = null ) {
	return array(
		'name'        => $name,
		'zipball_url' => null === $url ? 'https://example.test/' . $name . '.zip' : $url,
	);
}

echo "Tag selection\n";

// Commit order puts the older 1.4.1 patch last; version order must win.
$picked = Trece_WDEU_Updater::select_highest(
	array( tag( '1.4.1' ), tag( '1.10.0' ), tag( '1.9.0' ) )
);
check( 'picks the highest version, not the first listed', $picked && '1.10.0' === $picked['version'] );

$picked = Trece_WDEU_Updater::select_highest( array( tag( 'v2.0.0' ), tag( '1.9.9' ) ) );
check( 'strips a leading v from the tag name', $picked && '2.0.0' === $picked['version'] );

check( 'returns the matching package url', $picked && 'https://example.test/v2.0.0.zip' === $picked['package'] );

// 1.10.0 > 1.9.0 numerically but < as a string: a string comparison here would
// keep offering the older release forever.
$picked = Trece_WDEU_Updater::select_highest( array( tag( '1.9.0' ), tag( '1.10.0' ) ) );
check( 'compares versions numerically, not as strings', $picked && '1.10.0' === $picked['version'] );

$picked = Trece_WDEU_Updater::select_highest(
	array( array( 'name' => '3.0.0' ), tag( '1.0.0' ) )
);
check( 'skips a tag with no downloadable archive', $picked && '1.0.0' === $picked['version'] );

check( 'returns false for an empty list', false === Trece_WDEU_Updater::select_highest( array() ) );

// A repository that also carries non-version tags must not offer them as an
// update: version_compare() would read "nightly" as older than any number.
$picked = Trece_WDEU_Updater::select_highest( array( tag( '1.2.0' ), tag( 'nightly' ) ) );
check( 'ignores a non-version tag when a version exists', $picked && '1.2.0' === $picked['version'] );

echo $failures ? "\n$failures failing check(s)\n" : "\nAll checks passed\n";

exit( $failures ? 1 : 0 );
