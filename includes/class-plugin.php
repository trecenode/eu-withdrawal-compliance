<?php
/**
 * Main plugin orchestrator.
 *
 * Implements the Singleton pattern, detects WooCommerce, loads every module
 * conditionally, and provides shared helpers consumed by the rest of the
 * plugin.
 *
 * @package Trece_Withdrawal_EU
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Trece_WDEU_Plugin
 *
 * Central bootstrap class for the Withdrawal EU Law plugin. Responsible for
 * loading all sub-modules at the correct hook priority and providing shared
 * utility methods such as settings retrieval and WooCommerce detection.
 *
 * @since 1.0.0
 */
class Trece_WDEU_Plugin {

	/**
	 * Capability required to view and manage withdrawal requests.
	 *
	 * Granted to the administrator on activation and to any role ticked in
	 * Settings → Permissions. Requests hold personal data (name, email, IP),
	 * so access is opt-in per role instead of piggybacking on `manage_options`.
	 *
	 * @var string
	 */
	const CAPABILITY = 'manage_trece_withdrawals';

	/**
	 * Singleton instance.
	 *
	 * @var Trece_WDEU_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Whether WooCommerce is detected as active.
	 *
	 * @var bool
	 */
	private $woocommerce_active = false;

	/**
	 * Cached merged settings array.
	 *
	 * @var array|null
	 */
	private $settings_cache = null;

	/**
	 * Return the singleton instance, creating it on first call.
	 *
	 * @return Trece_WDEU_Plugin
	 */
	public static function instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * Private to enforce singleton usage. Hooks the main initialisation
	 * method to `plugins_loaded` so that WooCommerce has had a chance to
	 * load first.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ), 15 );
	}

	/*
	|----------------------------------------------------------------------
	| Initialisation
	|----------------------------------------------------------------------
	*/

	/**
	 * Detect WooCommerce and load every module.
	 *
	 * Fires on `plugins_loaded` at priority 15 so WooCommerce (priority 10)
	 * is already available.
	 *
	 * @return void
	 */
	public function init() {

		$this->woocommerce_active = class_exists( 'WooCommerce' );

		$this->load_always();

		if ( is_admin() ) {
			$this->load_admin();
		}

		if ( $this->woocommerce_active ) {
			$this->load_woocommerce();
		}

		// Conditional asset loading.
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_admin_assets' ) );

		// Run pending upgrade routines (rewrite flush, capability sync).
		add_action( 'init', array( $this, 'maybe_upgrade' ), 100 );
	}

	/**
	 * Run one-off upgrade routines when the stored version is out of date.
	 *
	 * Fires late on `init` so the CPT and any endpoint are already registered
	 * before the rewrite rules are rebuilt. Skips entirely on regular requests,
	 * so it costs one option read.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {

		if ( get_option( 'trece_wdeu_version' ) === TRECE_WDEU_VERSION ) {
			return;
		}

		flush_rewrite_rules();

		// Seed the capability from the roles that could already manage
		// requests, so an existing site keeps its current access after the
		// switch away from `manage_options`.
		self::setup_capabilities( true );

		// Drop the cached release so the update screen reflects the version now
		// running instead of the one it was told to install.
		delete_transient( Trece_WDEU_Updater::CACHE_KEY );

		update_option( 'trece_wdeu_version', TRECE_WDEU_VERSION );
	}

	/*
	|----------------------------------------------------------------------
	| Module Loaders
	|----------------------------------------------------------------------
	*/

	/**
	 * Load modules that are always required regardless of context.
	 *
	 * @return void
	 */
	private function load_always() {

		require_once TRECE_WDEU_PATH . 'includes/class-withdrawal-cpt.php';
		require_once TRECE_WDEU_PATH . 'includes/class-public-form.php';
		require_once TRECE_WDEU_PATH . 'includes/class-annex-form.php';
		require_once TRECE_WDEU_PATH . 'includes/class-shortcodes.php';
		require_once TRECE_WDEU_PATH . 'includes/class-email-service.php';
		require_once TRECE_WDEU_PATH . 'includes/class-gdpr.php';
		require_once TRECE_WDEU_PATH . 'includes/class-updater.php';

		new Trece_WDEU_CPT();
		Trece_WDEU_Public_Form::init();
		Trece_WDEU_Annex_Form::init();
		Trece_WDEU_Shortcodes::init();
		Trece_WDEU_GDPR::init();

		// Loaded outside the admin too: the scheduled `wp_update_plugins` event
		// runs the update check from wp-cron, where is_admin() is false, and a
		// check that ran without this filter would cache a result missing our
		// plugin for the next twelve hours.
		Trece_WDEU_Updater::init();
	}

	/**
	 * Load admin-only modules.
	 *
	 * @return void
	 */
	private function load_admin() {

		require_once TRECE_WDEU_PATH . 'includes/admin/class-admin-log.php';
		require_once TRECE_WDEU_PATH . 'includes/admin/class-admin-detail.php';
		require_once TRECE_WDEU_PATH . 'includes/admin/class-admin-export.php';
		require_once TRECE_WDEU_PATH . 'includes/admin/class-settings.php';

		new Trece_WDEU_Admin_Log();
		new Trece_WDEU_Admin_Detail();
		new Trece_WDEU_Admin_Export();
		new Trece_WDEU_Settings();
	}

	/**
	 * Load WooCommerce-specific modules.
	 *
	 * @return void
	 */
	private function load_woocommerce() {

		require_once TRECE_WDEU_PATH . 'includes/woocommerce/class-wc-checkout.php';
		require_once TRECE_WDEU_PATH . 'includes/woocommerce/class-wc-orders.php';
		require_once TRECE_WDEU_PATH . 'includes/woocommerce/class-wc-myaccount.php';
		require_once TRECE_WDEU_PATH . 'includes/woocommerce/class-wc-emails.php';
		require_once TRECE_WDEU_PATH . 'includes/woocommerce/class-wc-product.php';

		new Trece_WDEU_WC_Checkout();
		new Trece_WDEU_WC_Orders();
		new Trece_WDEU_WC_MyAccount();
		new Trece_WDEU_WC_Emails();
		new Trece_WDEU_WC_Product();
	}

	/*
	|----------------------------------------------------------------------
	| Asset Enqueueing
	|----------------------------------------------------------------------
	*/

	/**
	 * Conditionally enqueue front-end CSS and JS.
	 *
	 * Assets are loaded only on:
	 * - The designated withdrawal page.
	 * - Single-product pages that show an exclusion notice.
	 *
	 * @return void
	 */
	public function maybe_enqueue_frontend_assets() {

		$settings = $this->get_settings();
		$load     = false;

		// Withdrawal page.
		if ( is_page( self::get_page_id() ) ) {
			$load = true;
		}

		// Single product pages (notices may appear).
		if ( ! $load && function_exists( 'is_product' ) && is_product() ) {
			$load = true;
		}

		if ( $load ) {
			$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

			wp_enqueue_style(
				'trece-wdeu-public',
				TRECE_WDEU_URL . 'assets/css/public-form' . $suffix . '.css',
				array(),
				TRECE_WDEU_VERSION
			);

			wp_enqueue_script(
				'trece-wdeu-public',
				TRECE_WDEU_URL . 'assets/js/public-form' . $suffix . '.js',
				array(),
				TRECE_WDEU_VERSION,
				true
			);
		}
	}

	/**
	 * Conditionally enqueue admin CSS and JS.
	 *
	 * Assets are loaded only on plugin admin screens.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 *
	 * @return void
	 */
	public function maybe_enqueue_admin_assets( $hook_suffix ) {

		// Only load on our own admin pages.
		$plugin_pages = array(
			'toplevel_page_trece-euwd-compliance',
			'withdrawals_page_trece-wdeu-settings',
			'withdrawals_page_trece-wdeu-export',
		);

		if ( ! in_array( $hook_suffix, $plugin_pages, true ) ) {
			return;
		}

		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_enqueue_style(
			'trece-wdeu-admin',
			TRECE_WDEU_URL . 'assets/css/admin' . $suffix . '.css',
			array(),
			TRECE_WDEU_VERSION
		);

		wp_enqueue_script(
			'trece-wdeu-admin',
			TRECE_WDEU_URL . 'assets/js/admin' . $suffix . '.js',
			array( 'jquery' ),
			TRECE_WDEU_VERSION,
			true
		);
	}

	/*
	|----------------------------------------------------------------------
	| Helpers
	|----------------------------------------------------------------------
	*/

	/**
	 * Return the merged plugin settings.
	 *
	 * The saved option array is merged over sensible defaults so that every
	 * key is always guaranteed to exist.
	 *
	 * @param bool $force_refresh Whether to bypass the internal cache.
	 *
	 * @return array
	 */
	public function get_settings( $force_refresh = false ) {

		if ( null !== $this->settings_cache && ! $force_refresh ) {
			return $this->settings_cache;
		}

		$defaults = array(
			'withdrawal_page_id'           => 0,
			'deadline_days'                => 14,
			'deadline_basis'               => 'order_date',
			'deadline_enforcement'         => 'advisory',
			'grace_days'                   => 0,
			'admin_email'                  => get_option( 'admin_email' ),
			'email_from_name'              => get_bloginfo( 'name' ),
			'email_from_address'           => get_option( 'admin_email' ),
			'email_text_accepted'          => '',
			'email_text_rejected'          => '',
			'email_text_completed'         => '',
			'accept_unmatched'             => false,
			'consumer_check'               => false,
			'consumer_check_text'          => '',
			'form_intro_text'              => '',
			'consent_digital_enabled'      => true,
			'consent_service_enabled'      => true,
			'consent_service_required'     => false,
			'annex_enabled'                => true,
			'manager_roles'                => array(),
			'consent_digital_text'         => __(
				'I consent to the immediate supply of digital content and acknowledge that I will lose my right of withdrawal.',
				'trece-euwd-compliance'
			),
			'consent_service_text'         => __(
				'I request that the service begins during the withdrawal period and acknowledge that, should I withdraw, I will be liable for the proportionate cost of the service already provided.',
				'trece-euwd-compliance'
			),
			'excluded_notice_other_title'   => __( 'No right of withdrawal', 'trece-euwd-compliance' ),
			'excluded_notice_other_body'    => __(
				'This product is exempt from the right of withdrawal under Article 16 of Directive 2011/83/EU.',
				'trece-euwd-compliance'
			),
			'excluded_notice_digital_title' => __( 'Digital content: withdrawal right lost on delivery', 'trece-euwd-compliance' ),
			'excluded_notice_digital_body'  => __(
				'This is digital content supplied immediately. At checkout you will be asked to consent to that immediate supply; once you do and the content is delivered, the right of withdrawal is lost under Article 16(m) of Directive 2011/83/EU.',
				'trece-euwd-compliance'
			),
			'excluded_notice_dated_title'   => __( 'No right of withdrawal', 'trece-euwd-compliance' ),
			'excluded_notice_dated_body'    => __(
				'Accommodation, transport of goods, vehicle rental, catering and leisure services provided on a specific date or period are exempt from the right of withdrawal under Article 16(l) of Directive 2011/83/EU.',
				'trece-euwd-compliance'
			),
			'show_excluded_notices_on_products' => true,
			'trader_name'                  => '',
			'trader_address'               => '',
			'trader_email'                 => '',
			'trader_phone'                 => '',
			'trader_fax'                   => '',
			'eligible_statuses'            => array( 'processing', 'completed' ),
			'show_in_emails'               => true,
		);

		$saved = get_option( 'trece_wdeu_settings', array() );

		$this->settings_cache = wp_parse_args( $saved, $defaults );

		return $this->settings_cache;
	}

	/**
	 * Check whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public function is_woocommerce_active() {
		return $this->woocommerce_active;
	}

	/**
	 * WooCommerce order statuses a withdrawal request may be opened for.
	 *
	 * @return string[] Status slugs, without the `wc-` prefix.
	 */
	public static function get_eligible_statuses() {

		$statuses = self::instance()->get_settings()['eligible_statuses'];
		$statuses = is_array( $statuses ) ? $statuses : array( 'processing', 'completed' );
		$statuses = array_map( 'sanitize_text_field', $statuses );

		/**
		 * Filter the order statuses that make an order eligible for withdrawal.
		 *
		 * @since 1.8.0
		 *
		 * @param string[] $statuses Status slugs from the settings.
		 */
		return (array) apply_filters( 'trece_wdeu_eligible_statuses', $statuses );
	}

	/*
	|----------------------------------------------------------------------
	| Multilingual Source Resolution (WPML / Polylang)
	|----------------------------------------------------------------------
	*/

	/**
	 * Resolve a post to its counterpart in the site's default language.
	 *
	 * Withdrawal statuses are set on the product the merchant edits, which on a
	 * multilingual shop is normally the original-language one. Without this, a
	 * customer browsing a translation buys a product the plugin sees as
	 * `standard`: no exclusion notice, no checkout consent, no excluded items
	 * recorded on the order. Returns the ID unchanged on single-language sites.
	 *
	 * @param int    $post_id   Post ID in the current language.
	 * @param string $post_type Post type (`product`, `page`, …).
	 *
	 * @return int Source post ID, or the given ID when there is nothing to map.
	 */
	public static function get_source_post_id( $post_id, $post_type = 'post' ) {

		$post_id = absint( $post_id );

		if ( ! $post_id ) {
			return 0;
		}

		// Polylang.
		if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {

			$default = pll_default_language();

			if ( $default ) {
				$source = (int) pll_get_post( $post_id, $default );

				if ( $source ) {
					return $source;
				}
			}
		}

		// WPML.
		if ( has_filter( 'wpml_object_id' ) ) {

			$default = (string) apply_filters( 'wpml_default_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Consuming WPML's own documented filter.

			if ( '' !== $default ) {
				$source = (int) apply_filters( 'wpml_object_id', $post_id, $post_type, true, $default ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Consuming WPML's own documented filter.

				if ( $source ) {
					return $source;
				}
			}
		}

		return $post_id;
	}

	/**
	 * Resolve a term to its counterpart in the site's default language.
	 *
	 * Same rationale as {@see self::get_source_post_id()}, for the category-level
	 * withdrawal status.
	 *
	 * @param int    $term_id  Term ID in the current language.
	 * @param string $taxonomy Taxonomy name.
	 *
	 * @return int Source term ID, or the given ID when there is nothing to map.
	 */
	public static function get_source_term_id( $term_id, $taxonomy = 'product_cat' ) {

		$term_id = absint( $term_id );

		if ( ! $term_id ) {
			return 0;
		}

		// Polylang.
		if ( function_exists( 'pll_get_term' ) && function_exists( 'pll_default_language' ) ) {

			$default = pll_default_language();

			if ( $default ) {
				$source = (int) pll_get_term( $term_id, $default );

				if ( $source ) {
					return $source;
				}
			}
		}

		// WPML.
		if ( has_filter( 'wpml_object_id' ) ) {

			$default = (string) apply_filters( 'wpml_default_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Consuming WPML's own documented filter.

			if ( '' !== $default ) {
				$source = (int) apply_filters( 'wpml_object_id', $term_id, $taxonomy, true, $default ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Consuming WPML's own documented filter.

				if ( $source ) {
					return $source;
				}
			}
		}

		return $term_id;
	}

	/**
	 * Whether a multilingual plugin able to map translations is active.
	 *
	 * Lets callers skip the source lookups entirely on single-language sites.
	 *
	 * @return bool
	 */
	public static function is_multilingual() {

		return function_exists( 'pll_get_post' ) || has_filter( 'wpml_object_id' );
	}

	/*
	|----------------------------------------------------------------------
	| Withdrawal Page Resolution
	|----------------------------------------------------------------------
	*/

	/**
	 * Resolve the ID of the withdrawal page for the current language.
	 *
	 * Reads the canonical page from the settings and, on a multilingual site,
	 * maps it to the translation in the active language so every front-end
	 * link (order emails, My Account, product notice, shortcodes, Annex I.B)
	 * points the visitor at the page in their own language. Polylang and WPML
	 * are both supported; without either the canonical ID is returned
	 * unchanged, so this is a no-op on single-language sites.
	 *
	 * Admin-side reads keep using the raw setting: there the merchant manages
	 * the single canonical page, not a per-language view.
	 *
	 * @return int Resolved page ID, or 0 when none is configured.
	 */
	public static function get_page_id() {

		$page_id = absint( self::instance()->get_settings()['withdrawal_page_id'] );

		if ( ! $page_id ) {
			return 0;
		}

		// Polylang: use the translation when it exists, else the canonical page.
		if ( function_exists( 'pll_get_post' ) ) {

			$translated = (int) pll_get_post( $page_id );

			return $translated ? $translated : $page_id;
		}

		// WPML: with the fourth argument true the filter falls back to the
		// canonical ID itself when no translation exists.
		if ( has_filter( 'wpml_object_id' ) ) {

			$translated = (int) apply_filters( 'wpml_object_id', $page_id, 'page', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Consuming WPML's own documented filter.

			return $translated ? $translated : $page_id;
		}

		return $page_id;
	}

	/**
	 * Permalink of the withdrawal page in the current language.
	 *
	 * @param array $args Optional query arguments to append.
	 *
	 * @return string Empty string when no page is configured.
	 */
	public static function get_page_url( $args = array() ) {

		$page_id = self::get_page_id();

		if ( ! $page_id ) {
			return '';
		}

		$url = get_permalink( $page_id );

		if ( ! $url ) {
			return '';
		}

		return empty( $args ) ? $url : add_query_arg( $args, $url );
	}

	/*
	|----------------------------------------------------------------------
	| Capabilities
	|----------------------------------------------------------------------
	*/

	/**
	 * Grant the withdrawal capability to the administrator and the opted-in roles.
	 *
	 * @param bool $seed_from_existing Seed the manager-roles option from the roles
	 *                                 that could already manage requests. Used on
	 *                                 upgrade so an existing site keeps its access;
	 *                                 fresh installs start administrator-only.
	 *
	 * @return void
	 */
	public static function setup_capabilities( $seed_from_existing = false ) {

		$admin = get_role( 'administrator' );

		if ( $admin ) {
			$admin->add_cap( self::CAPABILITY );
		}

		if ( '' === (string) get_option( 'trece_wdeu_caps_setup_done', '' ) ) {

			// Shop managers could reach the request screens through
			// `manage_options` before access was scoped, so an upgrading site
			// keeps them; fresh installs start administrator-only.
			$seed = ( $seed_from_existing && get_role( 'shop_manager' ) ) ? array( 'shop_manager' ) : array();

			$settings                  = get_option( 'trece_wdeu_settings', array() );
			$settings['manager_roles'] = $seed;

			update_option( 'trece_wdeu_settings', $settings );
			update_option( 'trece_wdeu_caps_setup_done', '1' );
		}

		self::apply_manager_roles();
	}

	/**
	 * Re-apply the capability to exactly the roles stored in the settings.
	 *
	 * Removes it from every other non-administrator role so unticking a role
	 * in the settings actually revokes access.
	 *
	 * @return void
	 */
	public static function apply_manager_roles() {

		$settings = get_option( 'trece_wdeu_settings', array() );
		$allowed  = isset( $settings['manager_roles'] ) ? (array) $settings['manager_roles'] : array();

		foreach ( wp_roles()->get_names() as $role_slug => $label ) {

			if ( 'administrator' === $role_slug ) {
				continue;
			}

			$role = get_role( $role_slug );

			if ( ! $role ) {
				continue;
			}

			if ( in_array( $role_slug, $allowed, true ) ) {
				$role->add_cap( self::CAPABILITY );
			} else {
				$role->remove_cap( self::CAPABILITY );
			}
		}
	}
}

// Keep the granted capability in sync with the Permissions setting. Reads the
// fresh option, so the differing hook signatures do not matter.
add_action( 'update_option_trece_wdeu_settings', array( 'Trece_WDEU_Plugin', 'apply_manager_roles' ) );
add_action( 'add_option_trece_wdeu_settings', array( 'Trece_WDEU_Plugin', 'apply_manager_roles' ) );
