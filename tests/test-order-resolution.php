<?php
/**
 * Standalone self-check for the order resolver and the advisory deadline.
 *
 * These two carry the ownership and eligibility decisions, so they get a check
 * that fails loudly if the logic drifts. Run with plain PHP, no WordPress and
 * no test framework:
 *
 *     php tests/test-order-resolution.php
 *
 * @package Trece_Withdrawal_EU
 */

// ── Minimal WordPress / WooCommerce surface ─────────────────────────────────

define( 'ABSPATH', __DIR__ );
define( 'TRECE_WDEU_PATH', dirname( __DIR__ ) . '/' );
define( 'DAY_IN_SECONDS', 86400 );

function add_shortcode() {}
function add_action() {}
function absint( $v ) { return abs( (int) $v ); }
function sanitize_text_field( $v ) { return is_scalar( $v ) ? trim( strip_tags( (string) $v ) ) : ''; }
function apply_filters( $tag, $value ) { return $value; }
function wc_get_order_statuses() { return array( 'wc-processing' => 'Processing', 'wc-completed' => 'Completed' ); }

/** Orders the fake shop knows about, keyed by internal ID. */
$GLOBALS['orders'] = array();

/** Meta lookup table: meta_key => [ meta_value => order_id ]. */
$GLOBALS['order_meta'] = array();

class WC_Order {
	public $id;
	public $number;
	public $created;
	public $completed;

	public function __construct( $id, $number, $created = null, $completed = null ) {
		$this->id        = $id;
		$this->number    = $number;
		$this->created   = $created;
		$this->completed = $completed;
	}

	public function get_id() { return $this->id; }
	public function get_order_number() { return $this->number; }
	public function get_date_created() { return $this->created; }
	public function get_date_completed() { return $this->completed; }
}

/** Stand-in for WC_DateTime: only getTimestamp() is used. */
class Fake_Date {
	private $ts;
	public function __construct( $ts ) { $this->ts = $ts; }
	public function getTimestamp() { return $this->ts; }
}

function wc_get_order( $id ) {
	return isset( $GLOBALS['orders'][ (int) $id ] ) ? $GLOBALS['orders'][ (int) $id ] : false;
}

function wc_get_orders( $args ) {
	$key   = isset( $args['meta_key'] ) ? $args['meta_key'] : '';
	$value = isset( $args['meta_value'] ) ? $args['meta_value'] : '';

	return isset( $GLOBALS['order_meta'][ $key ][ $value ] )
		? array( $GLOBALS['order_meta'][ $key ][ $value ] )
		: array();
}

/** Settings double, swapped per assertion. */
class Trece_WDEU_Plugin {
	public static $settings = array();
	public static function instance() { return new self(); }
	public function get_settings() { return self::$settings; }
	public function is_woocommerce_active() { return true; }
}

require_once TRECE_WDEU_PATH . 'includes/class-public-form.php';

// ── Fixtures ────────────────────────────────────────────────────────────────

$GLOBALS['orders'][101] = new WC_Order( 101, '101' );      // Default numbering.
$GLOBALS['orders'][202] = new WC_Order( 202, 'INV-9001' ); // Custom numbering.

$GLOBALS['order_meta']['_order_number']['INV-9001']                = 202;
$GLOBALS['order_meta']['_alg_wc_custom_order_number']['ALG-77']    = 101;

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

// ── Order resolution ────────────────────────────────────────────────────────

echo "Order resolution\n";

$resolved = Trece_WDEU_Public_Form::resolve_order( 'INV-9001' );
check( 'matches a custom order number via _order_number', $resolved && 202 === $resolved->get_id() );

$resolved = Trece_WDEU_Public_Form::resolve_order( 'ALG-77' );
check( 'matches a Tyche/WPFactory order number', $resolved && 101 === $resolved->get_id() );

$resolved = Trece_WDEU_Public_Form::resolve_order( '101' );
check( 'accepts a literal ID when the displayed number matches', $resolved && 101 === $resolved->get_id() );

// The heart of the cross-check: order 202 exists, but its customer-facing
// number is INV-9001. Typing the internal ID must not reach it, otherwise a
// visitor could probe orders by guessing IDs in a custom-numbering shop.
$resolved = Trece_WDEU_Public_Form::resolve_order( '202' );
check( 'rejects a literal ID when the displayed number differs', null === $resolved );

check( 'rejects an unknown reference', null === Trece_WDEU_Public_Form::resolve_order( 'NOPE-1' ) );
check( 'rejects an empty reference', null === Trece_WDEU_Public_Form::resolve_order( '' ) );

// ── Advisory deadline ───────────────────────────────────────────────────────

echo "Advisory deadline\n";

$now       = time();
$ten_days  = new Fake_Date( $now - ( 10 * DAY_IN_SECONDS ) );
$sixty_days = new Fake_Date( $now - ( 60 * DAY_IN_SECONDS ) );

Trece_WDEU_Plugin::$settings = array(
	'deadline_days'  => 14,
	'grace_days'     => 0,
	'deadline_basis' => 'order_date',
);

check(
	'inside the window is not flagged',
	false === Trece_WDEU_Public_Form::deadline_passed( new WC_Order( 1, '1', $ten_days ) )
);

check(
	'past the window is flagged',
	true === Trece_WDEU_Public_Form::deadline_passed( new WC_Order( 2, '2', $sixty_days ) )
);

Trece_WDEU_Plugin::$settings['grace_days'] = 60;

check(
	'grace days push the flag out',
	false === Trece_WDEU_Public_Form::deadline_passed( new WC_Order( 3, '3', $sixty_days ) )
);

Trece_WDEU_Plugin::$settings['grace_days']     = 0;
Trece_WDEU_Plugin::$settings['deadline_basis'] = 'completion_date';

check(
	'an order not completed yet has not started its period',
	false === Trece_WDEU_Public_Form::deadline_passed( new WC_Order( 4, '4', $sixty_days, null ) )
);

check(
	'completion date is used when that basis is set',
	true === Trece_WDEU_Public_Form::deadline_passed( new WC_Order( 5, '5', $ten_days, $sixty_days ) )
);

echo $failures ? "\n$failures failing check(s)\n" : "\nAll checks passed\n";

exit( $failures ? 1 : 0 );
