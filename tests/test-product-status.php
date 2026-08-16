<?php
/**
 * Standalone self-check for the withdrawal-status resolver.
 *
 * The resolver decides whether a consent is asked for at checkout and whether
 * an item is excluded from the right of withdrawal, across variations,
 * category inheritance and translations — so it gets a check that fails loudly
 * if the logic drifts. Run with plain PHP, no WordPress and no test framework:
 *
 *     php tests/test-product-status.php
 *
 * @package Trece_Withdrawal_EU
 */

// ── Minimal WordPress / WooCommerce surface ─────────────────────────────────

define( 'ABSPATH', __DIR__ );

/** Fake post store: id => [ 'type' => …, 'parent' => …, 'meta' => …, 'terms' => [] ]. */
$GLOBALS['posts'] = array();

/** Fake term store: id => [ 'meta' => …, 'parent' => … ]. */
$GLOBALS['terms'] = array();

/** Translation maps: translated id => source id. */
$GLOBALS['post_source'] = array();
$GLOBALS['term_source'] = array();

/** Whether the fake site runs a multilingual plugin. */
$GLOBALS['multilingual'] = false;

function absint( $v ) {
	return abs( (int) $v );
}

function apply_filters( $tag, $value ) {
	return $value;
}

function __( $text ) {
	return $text;
}

function is_wp_error( $thing ) {
	return false;
}

function get_post_type( $post_id ) {
	return isset( $GLOBALS['posts'][ $post_id ] ) ? $GLOBALS['posts'][ $post_id ]['type'] : 'product';
}

function wp_get_post_parent_id( $post_id ) {
	return isset( $GLOBALS['posts'][ $post_id ]['parent'] ) ? (int) $GLOBALS['posts'][ $post_id ]['parent'] : 0;
}

function get_post_meta( $post_id, $key, $single = false ) {
	return isset( $GLOBALS['posts'][ $post_id ]['meta'] ) ? $GLOBALS['posts'][ $post_id ]['meta'] : '';
}

function wp_get_post_terms( $post_id, $taxonomy, $args = array() ) {
	return isset( $GLOBALS['posts'][ $post_id ]['terms'] ) ? $GLOBALS['posts'][ $post_id ]['terms'] : array();
}

function get_term_meta( $term_id, $key, $single = false ) {
	return isset( $GLOBALS['terms'][ $term_id ]['meta'] ) ? $GLOBALS['terms'][ $term_id ]['meta'] : '';
}

function get_ancestors( $term_id, $taxonomy, $type = 'taxonomy' ) {
	$ancestors = array();
	$current   = isset( $GLOBALS['terms'][ $term_id ]['parent'] ) ? (int) $GLOBALS['terms'][ $term_id ]['parent'] : 0;

	while ( $current ) {
		$ancestors[] = $current;
		$current     = isset( $GLOBALS['terms'][ $current ]['parent'] ) ? (int) $GLOBALS['terms'][ $current ]['parent'] : 0;
	}

	return $ancestors;
}

/**
 * Stand-in for the plugin singleton: only the three static helpers the resolver
 * calls, backed by the fake translation maps above.
 */
class Trece_WDEU_Plugin {

	public static function is_multilingual() {
		return (bool) $GLOBALS['multilingual'];
	}

	public static function get_source_post_id( $post_id, $post_type = 'post' ) {
		return isset( $GLOBALS['post_source'][ $post_id ] ) ? (int) $GLOBALS['post_source'][ $post_id ] : (int) $post_id;
	}

	public static function get_source_term_id( $term_id, $taxonomy = 'product_cat' ) {
		return isset( $GLOBALS['term_source'][ $term_id ] ) ? (int) $GLOBALS['term_source'][ $term_id ] : (int) $term_id;
	}
}

/** Order line stubs, enough for classify_order_items(). */
class Fake_Product {
	public $id;
	public $downloadable;

	public function __construct( $id, $downloadable = false ) {
		$this->id           = $id;
		$this->downloadable = $downloadable;
	}

	public function get_id() {
		return $this->id;
	}

	public function is_downloadable() {
		return $this->downloadable;
	}
}

class Fake_Item {
	public $product;
	public $name;

	public function __construct( $product, $name ) {
		$this->product = $product;
		$this->name    = $name;
	}

	public function get_product() {
		return $this->product;
	}

	public function get_name() {
		return $this->name;
	}
}

class Fake_Order {
	public $items;
	public $meta;

	public function __construct( array $items, array $meta = array() ) {
		$this->items = $items;
		$this->meta  = $meta;
	}

	public function get_items() {
		return $this->items;
	}

	public function get_meta( $key ) {
		return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : '';
	}
}

require_once dirname( __DIR__ ) . '/includes/woocommerce/class-wc-product.php';

// ── Harness ────────────────────────────────────────────────────────────────

$failures = 0;

function check( $label, $expected, $actual ) {
	global $failures;

	if ( $expected === $actual ) {
		echo "  ok   {$label}\n";
		return;
	}

	++$failures;
	echo "  FAIL {$label}\n";
	echo '       expected: ' . var_export( $expected, true ) . "\n";
	echo '       actual:   ' . var_export( $actual, true ) . "\n";
}

function reset_store() {
	$GLOBALS['posts']        = array();
	$GLOBALS['terms']        = array();
	$GLOBALS['post_source']  = array();
	$GLOBALS['term_source']  = array();
	$GLOBALS['multilingual'] = false;
}

// ── The Art. 16(l) option exists ───────────────────────────────────────────

echo "Status options\n";

$options = Trece_WDEU_WC_Product::get_status_options();

check( 'dated_services is offered', true, isset( $options['dated_services'] ) );
check( 'inherit is prepended when asked', '', array_keys( Trece_WDEU_WC_Product::get_status_options( true ) )[0] );

// ── Product-level meta wins ────────────────────────────────────────────────

echo "\nProduct-level status\n";

reset_store();
$GLOBALS['posts'][10] = array( 'type' => 'product', 'meta' => 'digital_content' );

check( 'own meta wins', 'digital_content', Trece_WDEU_WC_Product::get_product_withdrawal_status( 10 ) );

reset_store();
$GLOBALS['posts'][10] = array( 'type' => 'product' );

check( 'no meta anywhere falls back to standard', 'standard', Trece_WDEU_WC_Product::get_product_withdrawal_status( 10 ) );
check( 'an empty id is standard, not a warning', 'standard', Trece_WDEU_WC_Product::get_product_withdrawal_status( 0 ) );

// ── Variations fall back to the parent ─────────────────────────────────────

echo "\nVariations\n";

reset_store();
$GLOBALS['posts'][10] = array( 'type' => 'product', 'meta' => 'dated_services' );
$GLOBALS['posts'][11] = array( 'type' => 'product_variation', 'parent' => 10 );

check( 'variation inherits the parent status', 'dated_services', Trece_WDEU_WC_Product::get_product_withdrawal_status( 11 ) );

$GLOBALS['posts'][11]['meta'] = 'standard';

check( 'a status set on the variation still wins', 'standard', Trece_WDEU_WC_Product::get_product_withdrawal_status( 11 ) );

// ── Category inheritance ───────────────────────────────────────────────────

echo "\nCategory inheritance\n";

reset_store();
$GLOBALS['posts'][10] = array( 'type' => 'product', 'terms' => array( 30 ) );
$GLOBALS['terms'][30] = array( 'parent' => 20 );
$GLOBALS['terms'][20] = array( 'meta' => 'other_article16' );

check( 'status inherited from an ancestor category', 'other_article16', Trece_WDEU_WC_Product::get_product_withdrawal_status( 10 ) );

$GLOBALS['terms'][30]['meta'] = 'dated_services';

check( 'the nearest category wins over its ancestor', 'dated_services', Trece_WDEU_WC_Product::get_product_withdrawal_status( 10 ) );

// ── Multilingual resolution ────────────────────────────────────────────────

echo "\nTranslations\n";

reset_store();
$GLOBALS['multilingual']    = true;
$GLOBALS['posts'][10]       = array( 'type' => 'product', 'meta' => 'digital_content' );
$GLOBALS['posts'][12]       = array( 'type' => 'product' ); // Translation, no meta.
$GLOBALS['post_source'][12] = 10;

check( 'translation inherits from its source product', 'digital_content', Trece_WDEU_WC_Product::get_product_withdrawal_status( 12 ) );

$GLOBALS['posts'][12]['meta'] = 'standard';

check( 'an explicit status on the translation wins', 'standard', Trece_WDEU_WC_Product::get_product_withdrawal_status( 12 ) );

reset_store();
$GLOBALS['multilingual']    = true;
$GLOBALS['posts'][12]       = array( 'type' => 'product', 'terms' => array( 31 ) );
$GLOBALS['terms'][31]       = array(); // Translated category, no meta.
$GLOBALS['terms'][30]       = array( 'meta' => 'dated_services' );
$GLOBALS['term_source'][31] = 30;

check( 'translated category inherits from its source term', 'dated_services', Trece_WDEU_WC_Product::get_product_withdrawal_status( 12 ) );

reset_store();
$GLOBALS['posts'][12]       = array( 'type' => 'product' );
$GLOBALS['post_source'][12] = 10;
$GLOBALS['posts'][10]       = array( 'type' => 'product', 'meta' => 'digital_content' );

check( 'single-language site never looks up a source', 'standard', Trece_WDEU_WC_Product::get_product_withdrawal_status( 12 ) );

// ── Order classification ───────────────────────────────────────────────────

echo "\nOrder classification\n";

reset_store();
$GLOBALS['posts'][10] = array( 'type' => 'product', 'meta' => 'dated_services' );
$GLOBALS['posts'][20] = array( 'type' => 'product', 'meta' => 'standard' );
$GLOBALS['posts'][30] = array( 'type' => 'product', 'meta' => 'service_early' );

$order = new Fake_Order(
	array(
		new Fake_Item( new Fake_Product( 10 ), 'Hotel night' ),
		new Fake_Item( new Fake_Product( 20 ), 'T-shirt' ),
		new Fake_Item( new Fake_Product( 30 ), 'Coaching session' ),
	)
);

$classified = Trece_WDEU_WC_Product::classify_order_items( $order );

check( 'Art. 16(l) item is excluded without any consent', array( 'Hotel night' ), $classified['excluded'] );
check( 'standard and unconsented service stay withdrawable', array( 'T-shirt', 'Coaching session' ), $classified['withdrawable'] );

$order_consented = new Fake_Order(
	array( new Fake_Item( new Fake_Product( 30 ), 'Coaching session' ) ),
	array( '_trece_wdeu_consent_service_early_accepted' => 'yes' )
);

$classified = Trece_WDEU_WC_Product::classify_order_items( $order_consented );

check( 'service becomes excluded once consented', array( 'Coaching session' ), $classified['excluded'] );

// A variation on the order line resolves through its parent, the case that
// silently returned "standard" before.
reset_store();
$GLOBALS['posts'][10] = array( 'type' => 'product', 'meta' => 'dated_services' );
$GLOBALS['posts'][11] = array( 'type' => 'product_variation', 'parent' => 10 );

$order_variation = new Fake_Order( array( new Fake_Item( new Fake_Product( 11 ), 'Hotel night — double room' ) ) );
$classified      = Trece_WDEU_WC_Product::classify_order_items( $order_variation );

check( 'variation line is excluded like its parent', array( 'Hotel night — double room' ), $classified['excluded'] );

// ── Result ─────────────────────────────────────────────────────────────────

echo "\n";

if ( $failures ) {
	echo "{$failures} check(s) failed.\n";
	exit( 1 );
}

echo "All checks passed.\n";
