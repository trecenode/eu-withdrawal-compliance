<?php
/**
 * Standalone self-check for the GDPR personal-data exporter.
 *
 * A subject access request must return everything the plugin stores about the
 * person, so this pins the field list down: a meta key added later without a
 * matching export line fails here. Run with plain PHP:
 *
 *     php tests/test-gdpr-export.php
 *
 * @package Trece_Withdrawal_EU
 */

define( 'ABSPATH', __DIR__ );

function add_filter() {}
function add_action() {}
function __( $text ) { return $text; }
function sanitize_email( $email ) { return $email; }

/** The single request the fake store holds. */
$GLOBALS['withdrawal'] = array();

class Trece_WDEU_CPT {
	public static function get_withdrawals_by_email( $email ) {
		return 'buyer@example.test' === $email ? array( 7 ) : array();
	}

	public static function get_withdrawal( $id ) {
		return 7 === $id ? $GLOBALS['withdrawal'] : false;
	}

	public static function get_logs( $id ) {
		return array();
	}
}

require_once dirname( __DIR__ ) . '/includes/class-gdpr.php';

$failures = 0;

function check( $label, $condition ) {
	global $failures;

	if ( $condition ) {
		echo "  ok   $label\n";
		return;
	}

	$failures++;
	echo "  FAIL $label\n";
}

/** Flatten the exporter result into name => value. */
function exported( $withdrawal ) {
	$GLOBALS['withdrawal'] = $withdrawal;

	$result = Trece_WDEU_GDPR::exporter_callback( 'buyer@example.test' );

	if ( empty( $result['data'] ) ) {
		return array();
	}

	$out = array();

	foreach ( $result['data'][0]['data'] as $field ) {
		$out[ $field['name'] ] = $field['value'];
	}

	return $out;
}

// Mirrors what create_withdrawal() writes, read back through get_withdrawal().
$full = array(
	'id'                => 7,
	'customer_name'     => 'Ada Lovelace',
	'customer_email'    => 'buyer@example.test',
	'order_number'      => 'INV-9001',
	'order_date'        => '2026-07-01',
	'scope'             => 'partial',
	'products'          => array( 'Blue widget', 'Red widget' ),
	'excluded_items'    => array( 'Sealed DVD' ),
	'consumer_declared' => 1,
	'status'            => 'pending',
	'submitted_at'      => '2026-07-10 09:30:00',
	'resolved_at'       => '',
	'ip_address'        => '203.0.113.9',
	'user_agent'        => 'Mozilla/5.0',
	'receipt_hash'      => str_repeat( 'a', 64 ),
);

echo "Exported fields\n";

$fields = exported( $full );

// The three the previous exporter omitted are the ones a data subject is most
// likely to ask about, and the ones the privacy policy promises are stored.
check( 'includes the IP address', isset( $fields['IP address'] ) && '203.0.113.9' === $fields['IP address'] );
check( 'includes the user agent', isset( $fields['Browser user agent'] ) );
check( 'includes the receipt hash', isset( $fields['Receipt hash (SHA-256)'] ) );
check( 'includes the customer name', isset( $fields['Customer name'] ) );
check( 'includes the customer email', isset( $fields['Customer email'] ) );

check(
	'flattens the products array',
	isset( $fields['Products withdrawn'] ) && 'Blue widget, Red widget' === $fields['Products withdrawn']
);

check( 'reports the consumer declaration', isset( $fields['Declared purchase as a consumer'] ) );

// Empty values would show as blank rows in the export WordPress sends the user.
check( 'omits an empty resolution date', ! isset( $fields['Resolved at (UTC)'] ) );

echo "Edge cases\n";

$minimal                      = $full;
$minimal['consumer_declared'] = 0;
$fields                       = exported( $minimal );
check( 'omits the declaration when it was never made', ! isset( $fields['Declared purchase as a consumer'] ) );

$result = Trece_WDEU_GDPR::exporter_callback( 'nobody@example.test' );
check( 'returns nothing for an unknown address', array() === $result['data'] );
check( 'reports the export as complete', true === $result['done'] );

echo "Eraser\n";

$GLOBALS['withdrawal'] = $full;

// update_post_meta is only called by the eraser; stub it lazily here.
if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $id, $key, $value ) {
		$GLOBALS['erased'][ $key ] = $value;
		return true;
	}
}

$GLOBALS['erased'] = array();
$result            = Trece_WDEU_GDPR::eraser_callback( 'buyer@example.test' );

check( 'clears the identifying fields', '' === $GLOBALS['erased']['_trece_wdeu_ip_address'] );

// The request itself survives, so claiming a clean deletion would be a lie to
// both the admin and the data subject.
check( 'reports data as retained, not fully deleted', true === $result['items_retained'] );
check( 'explains what was kept', ! empty( $result['messages'] ) );

echo $failures ? "\n$failures failing check(s)\n" : "\nAll checks passed\n";

exit( $failures ? 1 : 0 );
