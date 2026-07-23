<?php
/**
 * Plugin Name:       Withdrawal EU Law Compliance
 * Plugin URI:        https://13node.com/plugins/withdrawal-eu-law
 * Update URI:        https://github.com/trecenode/trece-euwd-compliance
 * Description:       Implements the EU Directive 2023/2673 electronic withdrawal function for WooCommerce stores. Provides a compliant withdrawal button, consent management, and automated confirmation emails.
 * Version:           1.7.0
 * Author:            13Node
 * Author URI:        https://13node.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       trece-euwd-compliance
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   10.9
 *
 * @package Trece_Withdrawal_EU
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version.
 *
 * @var string
 */
define( 'TRECE_WDEU_VERSION', '1.7.0' );

/**
 * Plugin directory path (with trailing slash).
 *
 * @var string
 */
define( 'TRECE_WDEU_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL (with trailing slash).
 *
 * @var string
 */
define( 'TRECE_WDEU_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 *
 * @var string
 */
define( 'TRECE_WDEU_BASENAME', plugin_basename( __FILE__ ) );

/*
|--------------------------------------------------------------------------
| HPOS Compatibility
|--------------------------------------------------------------------------
|
| Declare compatibility with WooCommerce High-Performance Order Storage.
|
*/
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

/*
|--------------------------------------------------------------------------
| Activation Hook
|--------------------------------------------------------------------------
|
| Create the withdrawal page with shortcode, save settings, and flush
| rewrite rules on first activation.
|
*/
register_activation_hook( __FILE__, 'trece_wdeu_activate' );

/**
 * Plugin activation callback.
 *
 * Creates the withdrawal form page, stores its ID in the plugin settings,
 * and flushes rewrite rules so the CPT permalinks work immediately.
 *
 * @return void
 */
function trece_wdeu_activate() {

	require_once TRECE_WDEU_PATH . 'includes/class-plugin.php';

	$settings = get_option( 'trece_wdeu_settings', array() );

	// Only create the page if one has not already been assigned.
	$page_id = isset( $settings['withdrawal_page_id'] ) ? absint( $settings['withdrawal_page_id'] ) : 0;

	if ( ! $page_id || false === get_post_status( $page_id ) ) {

		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Right of withdrawal', 'trece-euwd-compliance' ),
				'post_content' => trece_wdeu_default_page_content(),
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_author'  => get_current_user_id() ? get_current_user_id() : 1,
			)
		);

		if ( ! is_wp_error( $page_id ) ) {
			$settings['withdrawal_page_id'] = $page_id;
			update_option( 'trece_wdeu_settings', $settings );
		}
	}

	// Scope the request screens to the administrator; other roles are opted in
	// from Settings → Permissions.
	Trece_WDEU_Plugin::setup_capabilities( false );

	update_option( 'trece_wdeu_version', TRECE_WDEU_VERSION );

	// Trigger the welcome notice on the next admin page load.
	set_transient( 'trece_wdeu_just_activated', 1, MINUTE_IN_SECONDS );

	// Flush rewrite rules so the CPT is accessible immediately.
	flush_rewrite_rules();
}

/**
 * Build the block content of the auto-created withdrawal page.
 *
 * A neutral, translation-ready legal template covering the withdrawal right
 * and the Article 16 exceptions, with the form shortcode at the end. It is a
 * starting point the merchant is told to review, not finished legal copy.
 *
 * @return string Serialized block markup.
 */
function trece_wdeu_default_page_content() {

	$paragraphs = array(
		'disclaimer' => __( '[Sample template — review it with a legal advisor before publishing, and delete the sections that do not apply to your shop.]', 'trece-euwd-compliance' ),
		'right'      => __( 'You have 14 days from the moment you receive your order to withdraw from your purchase, without giving any reason and without penalty, as established by EU Directive 2023/2673 and the consumer protection laws applicable in your country.', 'trece-euwd-compliance' ),
		'how'        => __( 'Fill in the form below. You will receive an automatic acknowledgement of receipt by email once your request is registered. The refund will be processed within the legal deadline that applies to your purchase.', 'trece-euwd-compliance' ),
		'excl_intro' => __( 'Directive 2011/83/EU lists several categories of goods and services excluded from the 14-day right of withdrawal. The sections below cover the cases that may apply to this shop — remove the ones you do not sell.', 'trece-euwd-compliance' ),
		'digital'    => __( 'When you purchase digital content (downloadable files, streamed video, online courses with immediate access, software licences) and expressly request its immediate supply, acknowledging that you lose the withdrawal right by doing so, the 14-day period no longer applies — Art. 16(m) of Directive 2011/83/EU. That express consent is collected at checkout.', 'trece-euwd-compliance' ),
		'service'    => __( 'When you ask us to start providing a service before the 14-day period has expired, you may still withdraw, but you owe us a pro-rated amount for the work already performed — Art. 14(4)(a) of Directive 2011/83/EU. Your express request is collected at checkout.', 'trece-euwd-compliance' ),
		'goods'      => __( 'Items made to your specifications or clearly personalised, goods likely to deteriorate or expire rapidly, items sealed for hygiene or health protection and unsealed after delivery, and sealed audio, video or software recordings unsealed after delivery are excluded from the right of withdrawal — Art. 16(a), (c), (d), (e), (i) of Directive 2011/83/EU.', 'trece-euwd-compliance' ),
		'dated'      => __( 'Services tied to a specific date or period of performance — accommodation other than for residential purposes, vehicle rental, transport of goods, catering and leisure services such as event tickets — are excluded from the right of withdrawal — Art. 16(l) of Directive 2011/83/EU.', 'trece-euwd-compliance' ),
	);

	$headings = array(
		'right'      => array( 2, __( 'Your 14-day right of withdrawal', 'trece-euwd-compliance' ) ),
		'how'        => array( 2, __( 'How to exercise it', 'trece-euwd-compliance' ) ),
		'excl_intro' => array( 2, __( 'When the right of withdrawal does not apply', 'trece-euwd-compliance' ) ),
		'digital'    => array( 3, __( 'Digital content supplied with your express consent', 'trece-euwd-compliance' ) ),
		'service'    => array( 3, __( 'Services started during the withdrawal period at your request', 'trece-euwd-compliance' ) ),
		'goods'      => array( 3, __( 'Custom-made, perishable, hygiene-sealed or sealed media items', 'trece-euwd-compliance' ) ),
		'dated'      => array( 3, __( 'Dated accommodation, rentals, catering or leisure services', 'trece-euwd-compliance' ) ),
	);

	$blocks = array(
		sprintf( "<!-- wp:paragraph -->\n<p><strong>%s</strong></p>\n<!-- /wp:paragraph -->", esc_html( $paragraphs['disclaimer'] ) ),
	);

	foreach ( $headings as $key => $heading ) {

		list( $level, $text ) = $heading;

		$blocks[] = 2 === $level
			? sprintf( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->", esc_html( $text ) )
			: sprintf( "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">%s</h3>\n<!-- /wp:heading -->", esc_html( $text ) );

		$blocks[] = sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $paragraphs[ $key ] ) );
	}

	$blocks[] = '<!-- wp:shortcode -->[trece_withdrawal_form]<!-- /wp:shortcode -->';

	return implode( "\n\n", $blocks );
}

/**
 * Show a one-time admin notice right after activation.
 *
 * @return void
 */
function trece_wdeu_activation_notice() {

	if ( ! get_transient( 'trece_wdeu_just_activated' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	delete_transient( 'trece_wdeu_just_activated' );

	$settings  = get_option( 'trece_wdeu_settings', array() );
	$page_id   = isset( $settings['withdrawal_page_id'] ) ? absint( $settings['withdrawal_page_id'] ) : 0;
	$page_edit = ( $page_id && get_post( $page_id ) ) ? get_edit_post_link( $page_id ) : '';
	?>
	<div class="notice notice-success is-dismissible">
		<p><strong><?php esc_html_e( 'Withdrawal EU Law Compliance is active.', 'trece-euwd-compliance' ); ?></strong></p>
		<p><?php esc_html_e( 'A "Right of withdrawal" page was created with a sample legal template. Review the text, link the page from your footer and configure the notification email.', 'trece-euwd-compliance' ); ?></p>
		<p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=trece-wdeu-settings' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Open settings', 'trece-euwd-compliance' ); ?>
			</a>
			<?php if ( $page_edit ) : ?>
				<a href="<?php echo esc_url( $page_edit ); ?>" class="button">
					<?php esc_html_e( 'Edit withdrawal page', 'trece-euwd-compliance' ); ?>
				</a>
			<?php endif; ?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'trece_wdeu_activation_notice' );

/**
 * Add Settings / Withdrawals quick links to the plugin row.
 *
 * @param array $links Existing action links.
 *
 * @return array
 */
function trece_wdeu_plugin_action_links( $links ) {

	$custom = array(
		'settings'    => sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=trece-wdeu-settings' ) ),
			esc_html__( 'Settings', 'trece-euwd-compliance' )
		),
		'withdrawals' => sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=trece-euwd-compliance' ) ),
			esc_html__( 'Withdrawals', 'trece-euwd-compliance' )
		),
	);

	return array_merge( $custom, $links );
}
add_filter( 'plugin_action_links_' . TRECE_WDEU_BASENAME, 'trece_wdeu_plugin_action_links' );

/*
|--------------------------------------------------------------------------
| Deactivation Hook
|--------------------------------------------------------------------------
*/
register_deactivation_hook( __FILE__, 'trece_wdeu_deactivate' );

/**
 * Plugin deactivation callback.
 *
 * @return void
 */
function trece_wdeu_deactivate() {
	flush_rewrite_rules();
}

/*
|--------------------------------------------------------------------------
| Load Text Domain
|--------------------------------------------------------------------------
*/
add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain(
			'trece-euwd-compliance',
			false,
			dirname( TRECE_WDEU_BASENAME ) . '/languages'
		);
	}
);

/*
|--------------------------------------------------------------------------
| Bootstrap the Plugin
|--------------------------------------------------------------------------
|
| Require the main plugin class and initialise the singleton instance.
|
*/
require_once TRECE_WDEU_PATH . 'includes/class-plugin.php';

Trece_WDEU_Plugin::instance();
