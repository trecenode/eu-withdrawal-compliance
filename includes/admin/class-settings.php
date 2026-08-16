<?php
/**
 * Admin Settings page.
 *
 * Registers the top-level "Withdrawals" admin menu and the "Settings"
 * submenu. Uses the WordPress Settings API for all fields. Also provides
 * the entry point for sibling admin classes (Admin_Log, Admin_Export) to
 * attach their own submenus.
 *
 * @package Trece_Withdrawal_EU
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Trece_WDEU_Settings
 *
 * Builds the plugin settings page using the WordPress Settings API.
 * Sections: General, Deadline, Checkout Consents, Excluded Notices,
 * Trader Info (Annex I.B), Email, Advanced.
 *
 * @since 1.0.0
 */
class Trece_WDEU_Settings {

	/**
	 * Option name in wp_options.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'trece_wdeu_settings';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'trece-wdeu-settings';

	/**
	 * Menu capability.
	 *
	 * Deliberately still `manage_options`: the request screens are scoped to
	 * the roles picked under Permissions, but plugin configuration stays with
	 * the administrator.
	 *
	 * @var string
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Constructor.
	 *
	 * Hooks menu registration and Settings API initialisation.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/*
	|----------------------------------------------------------------------
	| Menu Registration
	|----------------------------------------------------------------------
	*/

	/**
	 * Register the "Settings" submenu under the "Withdrawals" menu.
	 *
	 * The top-level "Withdrawals" menu is registered by
	 * {@see Trece_WDEU_Admin_Log}; this class only attaches its Settings
	 * submenu to that existing parent.
	 *
	 * @return void
	 */
	public function register_menus() {

		// ── Settings submenu ───────────────────────────────────────────
		add_submenu_page(
			'trece-euwd-compliance',
			__( 'Settings — Withdrawal EU Law Compliance', 'trece-euwd-compliance' ),
			__( 'Settings', 'trece-euwd-compliance' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/*
	|----------------------------------------------------------------------
	| Settings API Registration
	|----------------------------------------------------------------------
	*/

	/**
	 * Register the option, sections, and fields with the Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {

		register_setting(
			'trece_wdeu_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);

		// ── Sections ───────────────────────────────────────────────────
		$this->add_section( 'general', __( 'General', 'trece-euwd-compliance' ) );
		$this->add_section( 'applicability', __( 'Applicability (Country)', 'trece-euwd-compliance' ) );
		$this->add_section( 'deadline', __( 'Deadline', 'trece-euwd-compliance' ) );
		$this->add_section( 'checkout_consents', __( 'Checkout Consents', 'trece-euwd-compliance' ) );
		$this->add_section( 'excluded_notices', __( 'Excluded Notices', 'trece-euwd-compliance' ) );
		$this->add_section( 'trader_info', __( 'Trader Info (Annex I.B)', 'trece-euwd-compliance' ) );
		$this->add_section( 'email', __( 'Email', 'trece-euwd-compliance' ) );
		$this->add_section( 'permissions', __( 'Permissions', 'trece-euwd-compliance' ) );
		$this->add_section( 'advanced', __( 'Advanced', 'trece-euwd-compliance' ) );

		// ── General ────────────────────────────────────────────────────
		$this->add_field( 'general', 'withdrawal_page_id', __( 'Withdrawal Page [MANDATORY]', 'trece-euwd-compliance' ), 'render_page_dropdown' );

		// ── Applicability ──────────────────────────────────────────────
		$this->add_field( 'applicability', 'use_billing_country', __( 'Restrict by billing country [OPTIONAL]', 'trece-euwd-compliance' ), 'render_checkbox_field' );
		$this->add_field( 'applicability', 'allowed_countries', __( 'Allowed countries [OPTIONAL]', 'trece-euwd-compliance' ), 'render_countries_field' );

		// ── Deadline ───────────────────────────────────────────────────
		$this->add_field( 'deadline', 'deadline_days', __( 'Deadline Days [MANDATORY]', 'trece-euwd-compliance' ), 'render_number_field' );
		$this->add_field( 'deadline', 'deadline_basis', __( 'Deadline Basis [RECOMMENDED]', 'trece-euwd-compliance' ), 'render_deadline_basis_field' );
		$this->add_field( 'deadline', 'grace_days', __( 'Grace Days [OPTIONAL]', 'trece-euwd-compliance' ), 'render_number_field' );
		$this->add_field(
			'deadline',
			'deadline_enforcement',
			__( 'Deadline Enforcement [RECOMMENDED]', 'trece-euwd-compliance' ),
			'render_deadline_enforcement_field',
			__( 'The 14-day period legally runs from delivery, a date the shop cannot detect, so Advisory only flags late-looking requests for you to review. Switch to Strict only if your start date is reliable (services, digital content, shop pickup).', 'trece-euwd-compliance' )
		);

		// ── Checkout Consents ──────────────────────────────────────────
		$this->add_field(
			'checkout_consents',
			'consent_digital_enabled',
			__( 'Digital Content Consent (Art. 16(m)) [RECOMMENDED]', 'trece-euwd-compliance' ),
			'render_checkbox_field',
			__( 'Mandatory checkbox shown when the cart contains digital content. Without a recorded consent the customer keeps the 14-day withdrawal right even after accessing the content.', 'trece-euwd-compliance' )
		);
		$this->add_field( 'checkout_consents', 'consent_digital_text', __( 'Digital Content Consent Text [MANDATORY]', 'trece-euwd-compliance' ), 'render_textarea_field' );
		$this->add_field(
			'checkout_consents',
			'consent_service_enabled',
			__( 'Service Early Performance Consent (Art. 14(4)(a)) [OPTIONAL]', 'trece-euwd-compliance' ),
			'render_checkbox_field',
			__( 'Optional checkbox shown when the cart contains a service started within the withdrawal period. If accepted, a later withdrawal can be charged pro rata; without it, an early withdrawal forces a full refund.', 'trece-euwd-compliance' )
		);
		$this->add_field( 'checkout_consents', 'consent_service_text', __( 'Service Early Performance Consent Text [MANDATORY]', 'trece-euwd-compliance' ), 'render_textarea_field' );
		$this->add_field(
			'checkout_consents',
			'consent_service_required',
			__( 'Require the Service Consent to Place the Order [OPTIONAL]', 'trece-euwd-compliance' ),
			'render_checkbox_field',
			__( 'Off by default: asking for the service to start inside the withdrawal period is the customer\'s choice. Turn it on only when your service always starts there (live sessions, bookings), where placing the order without that request makes no sense.', 'trece-euwd-compliance' )
		);

		// ── Excluded Notices ───────────────────────────────────────────
		$this->add_field( 'excluded_notices', 'show_excluded_notices_on_products', __( 'Show Exclusion Notice on Product Page [RECOMMENDED]', 'trece-euwd-compliance' ), 'render_checkbox_field' );
		$this->add_field( 'excluded_notices', 'excluded_notice_other_title', __( 'Other Exclusion Notice Title [RECOMMENDED]', 'trece-euwd-compliance' ), 'render_text_field' );
		$this->add_field( 'excluded_notices', 'excluded_notice_other_body', __( 'Other Exclusion Notice Body [RECOMMENDED]', 'trece-euwd-compliance' ), 'render_textarea_field' );
		$this->add_field(
			'excluded_notices',
			'excluded_notice_dated_title',
			__( 'Dated Services Notice Title (Art. 16(l)) [RECOMMENDED]', 'trece-euwd-compliance' ),
			'render_text_field',
			__( 'Shown on products marked as dated accommodation, transport, car rental, catering or leisure.', 'trece-euwd-compliance' )
		);
		$this->add_field( 'excluded_notices', 'excluded_notice_dated_body', __( 'Dated Services Notice Body (Art. 16(l)) [RECOMMENDED]', 'trece-euwd-compliance' ), 'render_textarea_field' );
		$this->add_field(
			'excluded_notices',
			'excluded_notice_digital_title',
			__( 'Digital Content Notice Title (Art. 16(m)) [OPTIONAL]', 'trece-euwd-compliance' ),
			'render_text_field',
			__( 'Shown on digital-content products. The right is not lost upfront: it ends once the customer consents at checkout and the content is supplied. Leave both fields empty to show nothing.', 'trece-euwd-compliance' )
		);
		$this->add_field( 'excluded_notices', 'excluded_notice_digital_body', __( 'Digital Content Notice Body (Art. 16(m)) [OPTIONAL]', 'trece-euwd-compliance' ), 'render_textarea_field' );

		// ── Trader Info ────────────────────────────────────────────────
		$this->add_field(
			'trader_info',
			'annex_enabled',
			__( 'Show Annex I.B Model Form [RECOMMENDED]', 'trece-euwd-compliance' ),
			'render_checkbox_field',
			__( 'Renders the model withdrawal form of Directive 2011/83/EU below the public form, with a printable view. Providing the model is a pre-contractual information duty under Art. 6(1)(h).', 'trece-euwd-compliance' )
		);
		$this->add_field( 'trader_info', 'trader_name', __( 'Trader Name [MANDATORY]', 'trece-euwd-compliance' ), 'render_text_field' );
		$this->add_field( 'trader_info', 'trader_address', __( 'Trader Address [MANDATORY]', 'trece-euwd-compliance' ), 'render_textarea_field' );
		$this->add_field( 'trader_info', 'trader_email', __( 'Trader Email [MANDATORY]', 'trece-euwd-compliance' ), 'render_email_field' );
		$this->add_field( 'trader_info', 'trader_phone', __( 'Trader Phone [OPTIONAL]', 'trece-euwd-compliance' ), 'render_text_field' );
		$this->add_field( 'trader_info', 'trader_fax', __( 'Trader Fax [OPTIONAL]', 'trece-euwd-compliance' ), 'render_text_field' );

		// ── Public form ────────────────────────────────────────────────
		$this->add_field(
			'general',
			'form_intro_text',
			__( 'Form Introduction [OPTIONAL]', 'trece-euwd-compliance' ),
			'render_textarea_field',
			__( 'Plain text shown above the public form. Leave empty to show nothing.', 'trece-euwd-compliance' )
		);
		$this->add_field(
			'general',
			'consumer_check',
			__( 'Consumer Self-Declaration [OPTIONAL]', 'trece-euwd-compliance' ),
			'render_checkbox_field',
			__( 'Shows a required checkbox where the buyer declares they purchased as a consumer. The right of withdrawal protects consumers, not businesses: a business buyer who cannot tick it self-excludes, and the declaration is stored with the request as proof.', 'trece-euwd-compliance' )
		);
		$this->add_field(
			'general',
			'consumer_check_text',
			__( 'Consumer Self-Declaration Text [OPTIONAL]', 'trece-euwd-compliance' ),
			'render_textarea_field',
			__( 'Leave empty to use the bundled default wording.', 'trece-euwd-compliance' )
		);
		$this->add_field(
			'general',
			'altcha_enabled',
			__( 'Anti-Bot Check (ALTCHA) [OPTIONAL]', 'trece-euwd-compliance' ),
			'render_checkbox_field',
			__( 'Adds a self-hosted ALTCHA proof-of-work checkbox to the public form. No third-party service, no cookies and no personal data leave your site. It does require JavaScript, so the form stops working for the few visitors who browse without it — leave it off unless you actually receive spam requests.', 'trece-euwd-compliance' )
		);

		// ── Email ──────────────────────────────────────────────────────
		$this->add_field(
			'email',
			'admin_email',
			__( 'Admin Notification Email(s) [MANDATORY]', 'trece-euwd-compliance' ),
			'render_recipients_field',
			__( 'One or more addresses, separated by commas.', 'trece-euwd-compliance' )
		);
		$this->add_field( 'email', 'email_from_name', __( 'From Name [OPTIONAL]', 'trece-euwd-compliance' ), 'render_text_field' );
		$this->add_field( 'email', 'email_from_address', __( 'From Address [OPTIONAL]', 'trece-euwd-compliance' ), 'render_email_field' );
		$this->add_field( 'email', 'show_in_emails', __( 'Show Withdrawal Link in Order Emails [RECOMMENDED]', 'trece-euwd-compliance' ), 'render_checkbox_field' );
		$empty_falls_back = __( 'Leave empty to use the bundled default text.', 'trece-euwd-compliance' );

		$this->add_field( 'email', 'email_text_accepted', __( 'Accepted Email Text [OPTIONAL]', 'trece-euwd-compliance' ), 'render_textarea_field', $empty_falls_back );
		$this->add_field( 'email', 'email_text_rejected', __( 'Rejected Email Text [OPTIONAL]', 'trece-euwd-compliance' ), 'render_textarea_field', $empty_falls_back );
		$this->add_field( 'email', 'email_text_completed', __( 'Completed Email Text [OPTIONAL]', 'trece-euwd-compliance' ), 'render_textarea_field', $empty_falls_back );

		// ── Permissions ────────────────────────────────────────────────
		$this->add_field(
			'permissions',
			'manager_roles',
			__( 'Roles That Manage Requests [RECOMMENDED]', 'trece-euwd-compliance' ),
			'render_manager_roles_field',
			__( 'Requests store personal data (name, email, IP), so pick which roles besides the administrator may view and manage them. The administrator always has access.', 'trece-euwd-compliance' )
		);

		// ── Advanced ───────────────────────────────────────────────────
		$this->add_field( 'advanced', 'eligible_statuses', __( 'Eligible Order Statuses [RECOMMENDED]', 'trece-euwd-compliance' ), 'render_eligible_statuses_field' );
		$this->add_field(
			'advanced',
			'accept_unmatched',
			__( 'Accept Unmatched Requests [OPTIONAL]', 'trece-euwd-compliance' ),
			'render_checkbox_field',
			__( 'When the order number and email do not match any order, register the request anyway flagged as Unverified for manual review, instead of rejecting it upfront. Unverified requests are never linked to an order.', 'trece-euwd-compliance' )
		);
	}

	/*
	|----------------------------------------------------------------------
	| Page Rendering
	|----------------------------------------------------------------------
	*/

	/**
	 * Render the Settings page.
	 *
	 * @return void
	 */
	public function render_page() {

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'trece-euwd-compliance' ) );
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Withdrawal EU Law Compliance — Settings', 'trece-euwd-compliance' ); ?></h1>

			<?php $page_warning = $this->get_page_warning(); ?>
			<?php if ( '' !== $page_warning ) : ?>
				<div class="notice notice-error inline" style="margin-bottom:20px;">
					<p>
						<strong><?php echo esc_html__( 'Withdrawal page', 'trece-euwd-compliance' ); ?>:</strong>
						<?php echo esc_html( $page_warning ); ?>
					</p>
				</div>
			<?php endif; ?>

			<div class="notice notice-warning inline" style="margin-bottom:20px;">
				<p>
					<strong><?php echo esc_html__( 'Legal Disclaimer', 'trece-euwd-compliance' ); ?>:</strong>
					<?php
					echo esc_html__(
						'This plugin provides technical tools to facilitate compliance with EU Directive 2023/2673. It does not constitute legal advice and does not guarantee legal compliance. Please consult a legal advisor.',
						'trece-euwd-compliance'
					);
					?>
				</p>
			</div>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'trece_wdeu_settings_group' );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Health check of the configured withdrawal page.
	 *
	 * Every front-end link the plugin prints (order emails, My Account, product
	 * notice, shortcodes, Annex I.B) points at this page. Deleted, unpublished
	 * or emptied of the shortcode by mistake, they all lead nowhere and nothing
	 * says so — hence the check on the screen where it gets fixed.
	 *
	 * @return string Warning text, or an empty string when the page is fine.
	 */
	private function get_page_warning() {

		$page_id = absint( $this->get_field_value( 'withdrawal_page_id' ) );

		if ( ! $page_id ) {
			return __( 'No page is selected, so the withdrawal form is not reachable. Pick the page that contains the [trece_withdrawal_form] shortcode.', 'trece-euwd-compliance' );
		}

		$page = get_post( $page_id );

		if ( ! $page || 'page' !== $page->post_type ) {
			return __( 'The selected page no longer exists. Pick another one.', 'trece-euwd-compliance' );
		}

		if ( 'trash' === $page->post_status ) {
			return __( 'The selected page is in the trash, so customers following a withdrawal link reach a "not found" page.', 'trece-euwd-compliance' );
		}

		if ( 'publish' !== $page->post_status ) {
			return __( 'The selected page is not published, so only logged-in editors can see it.', 'trece-euwd-compliance' );
		}

		// An empty page is left alone: a page builder may render the shortcode
		// from its own storage instead of post_content.
		if ( '' !== trim( (string) $page->post_content )
			&& ! has_shortcode( $page->post_content, 'trece_withdrawal_form' ) ) {
			return __( 'The selected page no longer contains the [trece_withdrawal_form] shortcode, so it shows no form.', 'trece-euwd-compliance' );
		}

		return '';
	}

	/*
	|----------------------------------------------------------------------
	| Field Renderers
	|----------------------------------------------------------------------
	*/

	/**
	 * Render an `<input>` of the given type.
	 *
	 * An array value is joined with commas, which is what the comma-separated
	 * recipients field stores.
	 *
	 * @param array  $args  Field arguments containing 'field' key.
	 * @param string $type  Input type attribute.
	 * @param string $class CSS class.
	 * @param array  $extra Extra attributes as name => value.
	 *
	 * @return void
	 */
	private function render_input( $args, $type, $class = 'regular-text', $extra = array() ) {

		$value = $this->get_field_value( $args['field'] );

		$attributes = '';

		foreach ( $extra as $name => $attr_value ) {
			$attributes .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $attr_value ) );
		}

		printf(
			'<input type="%1$s" id="%2$s" name="%3$s[%2$s]" value="%4$s" class="%5$s"%6$s />',
			esc_attr( $type ),
			esc_attr( $args['field'] ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( is_array( $value ) ? implode( ', ', $value ) : $value ),
			esc_attr( $class ),
			$attributes // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Name and value escaped individually above.
		);
	}

	/**
	 * Render a text input field.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_text_field( $args ) {

		$this->render_input( $args, 'text' );
	}

	/**
	 * Render an email input field.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_email_field( $args ) {

		$this->render_input( $args, 'email' );
	}

	/**
	 * Render a number input field.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_number_field( $args ) {

		$this->render_input( $args, 'number', 'small-text', array( 'min' => '0', 'step' => '1' ) );
	}

	/**
	 * Render a textarea field.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_textarea_field( $args ) {

		$value = $this->get_field_value( $args['field'] );
		printf(
			'<textarea id="%1$s" name="%2$s[%1$s]" rows="4" cols="60" class="large-text">%3$s</textarea>',
			esc_attr( $args['field'] ),
			esc_attr( self::OPTION_NAME ),
			esc_textarea( $value )
		);
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_checkbox_field( $args ) {

		$value = $this->get_field_value( $args['field'] );
		printf(
			'<label><input type="checkbox" id="%1$s" name="%2$s[%1$s]" value="1" %3$s /> %4$s</label>',
			esc_attr( $args['field'] ),
			esc_attr( self::OPTION_NAME ),
			checked( $value, true, false ),
			esc_html__( 'Enabled', 'trece-euwd-compliance' )
		);
	}

	/**
	 * Render the page dropdown for the withdrawal page selection.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_page_dropdown( $args ) {

		$value = absint( $this->get_field_value( $args['field'] ) );
		wp_dropdown_pages(
			array(
				'name'              => self::OPTION_NAME . '[' . $args['field'] . ']',
				'id'                => $args['field'],
				'selected'          => $value,
				'show_option_none'  => __( '— Select a page —', 'trece-euwd-compliance' ),
				'option_none_value' => 0,
			)
		);
	}

	/**
	 * Render a single-choice `<select>`.
	 *
	 * @param array $args    Field arguments containing 'field' key.
	 * @param array $options Option value => label.
	 *
	 * @return void
	 */
	private function render_select( $args, $options ) {

		$value = $this->get_field_value( $args['field'] );

		printf(
			'<select id="%1$s" name="%2$s[%1$s]">',
			esc_attr( $args['field'] ),
			esc_attr( self::OPTION_NAME )
		);

		foreach ( $options as $option_value => $label ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $option_value ),
				selected( $value, $option_value, false ),
				esc_html( $label )
			);
		}

		echo '</select>';
	}

	/**
	 * Render the deadline basis dropdown.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_deadline_basis_field( $args ) {

		$this->render_select(
			$args,
			array(
				'order_date'      => __( 'Order date', 'trece-euwd-compliance' ),
				'completion_date' => __( 'Completion date', 'trece-euwd-compliance' ),
			)
		);
	}

	/**
	 * Render the deadline enforcement dropdown.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_deadline_enforcement_field( $args ) {

		$this->render_select(
			$args,
			array(
				'advisory' => __( 'Advisory — flag late requests, never block them', 'trece-euwd-compliance' ),
				'strict'   => __( 'Strict — block requests past the deadline', 'trece-euwd-compliance' ),
			)
		);
	}

	/**
	 * Render the comma-separated notification recipients field.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_recipients_field( $args ) {

		$this->render_input( $args, 'text' );
	}

	/**
	 * Render the roles multi-checkbox for the Permissions section.
	 *
	 * The administrator is shown ticked and disabled: it always keeps access.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_manager_roles_field( $args ) {

		$roles = array();

		foreach ( wp_roles()->get_names() as $role_slug => $role_label ) {

			if ( 'administrator' === $role_slug ) {
				continue;
			}

			$roles[ $role_slug ] = translate_user_role( $role_label );
		}

		printf(
			'<fieldset><label style="display:block;margin-bottom:4px;"><input type="checkbox" checked disabled /> %s</label>',
			esc_html__( 'Administrator (always)', 'trece-euwd-compliance' )
		);

		$this->render_checkbox_list( $args, $roles, false );

		echo '</fieldset>';
	}

	/**
	 * Render a multi-choice checkbox list bound to an array setting.
	 *
	 * @param array $args     Field arguments containing 'field' key.
	 * @param array $options  Option value => label.
	 * @param bool  $fieldset Whether to wrap the list in its own `<fieldset>`.
	 * @param array $fallback Values ticked when nothing is saved yet.
	 *
	 * @return void
	 */
	private function render_checkbox_list( $args, $options, $fieldset = true, $fallback = array() ) {

		$selected = $this->get_field_value( $args['field'] );
		$selected = is_array( $selected ) ? $selected : $fallback;

		if ( $fieldset ) {
			echo '<fieldset>';
		}

		foreach ( $options as $option_value => $label ) {
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="%1$s[%2$s][]" value="%3$s" %4$s /> %5$s</label>',
				esc_attr( self::OPTION_NAME ),
				esc_attr( $args['field'] ),
				esc_attr( $option_value ),
				checked( in_array( $option_value, $selected, true ), true, false ),
				esc_html( $label )
			);
		}

		if ( $fieldset ) {
			echo '</fieldset>';
		}
	}

	/**
	 * Render the eligible WooCommerce order statuses multi-checkbox.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_eligible_statuses_field( $args ) {

		$all_statuses = array(
			'pending'    => __( 'Pending payment', 'trece-euwd-compliance' ),
			'processing' => __( 'Processing', 'trece-euwd-compliance' ),
			'on-hold'    => __( 'On hold', 'trece-euwd-compliance' ),
			'completed'  => __( 'Completed', 'trece-euwd-compliance' ),
			'refunded'   => __( 'Refunded', 'trece-euwd-compliance' ),
		);

		// Merge WooCommerce registered statuses if available.
		if ( function_exists( 'wc_get_order_statuses' ) ) {
			$wc_statuses = wc_get_order_statuses();

			foreach ( $wc_statuses as $slug => $label ) {
				$clean_slug = str_replace( 'wc-', '', $slug );

				if ( ! isset( $all_statuses[ $clean_slug ] ) ) {
					$all_statuses[ $clean_slug ] = $label;
				}
			}
		}

		$this->render_checkbox_list( $args, $all_statuses, true, array( 'processing', 'completed' ) );
	}

	/**
	 * Render the allowed-countries multiple select.
	 *
	 * Defaults to the EU countries enabled in WooCommerce when nothing is saved.
	 *
	 * @param array $args Field arguments containing 'field' key.
	 *
	 * @return void
	 */
	public function render_countries_field( $args ) {

		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			echo '<p class="description">' . esc_html__( 'WooCommerce is required for country restrictions.', 'trece-euwd-compliance' ) . '</p>';
			return;
		}

		$selected = $this->get_field_value( $args['field'] );

		if ( ! is_array( $selected ) || empty( $selected ) ) {
			$enabled  = WC()->countries->get_allowed_countries();
			$selected = array_intersect( array_keys( $enabled ), WC()->countries->get_european_union_countries() );
		}

		$countries = WC()->countries->get_countries();

		printf(
			'<select multiple size="10" id="%1$s" name="%2$s[%1$s][]" class="wc-enhanced-select" style="min-width:350px;">',
			esc_attr( $args['field'] ),
			esc_attr( self::OPTION_NAME )
		);

		foreach ( $countries as $code => $name ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $code ),
				selected( in_array( $code, (array) $selected, true ), true, false ),
				esc_html( $name )
			);
		}

		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Only orders billed to these countries are offered the withdrawal flow. Takes effect only when "Restrict by billing country" is enabled.', 'trece-euwd-compliance' ) . '</p>';
	}

	/*
	|----------------------------------------------------------------------
	| Sanitisation
	|----------------------------------------------------------------------
	*/

	/**
	 * Sanitize the entire settings array before saving.
	 *
	 * @param array $input Raw form data.
	 *
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {

		$clean = array();

		// ── General ────────────────────────────────────────────────────
		$clean['withdrawal_page_id'] = isset( $input['withdrawal_page_id'] ) ? absint( $input['withdrawal_page_id'] ) : 0;

		// ── Applicability ──────────────────────────────────────────────
		$clean['use_billing_country'] = ! empty( $input['use_billing_country'] );

		if ( isset( $input['allowed_countries'] ) && is_array( $input['allowed_countries'] ) ) {
			$clean['allowed_countries'] = array_values( array_map( 'sanitize_text_field', $input['allowed_countries'] ) );
		} else {
			$clean['allowed_countries'] = array();
		}

		// ── Deadline ───────────────────────────────────────────────────
		$clean['deadline_days'] = isset( $input['deadline_days'] ) ? absint( $input['deadline_days'] ) : 14;

		$valid_basis            = array( 'order_date', 'completion_date' );
		$clean['deadline_basis'] = isset( $input['deadline_basis'] ) && in_array( $input['deadline_basis'], $valid_basis, true )
			? $input['deadline_basis']
			: 'order_date';

		$clean['grace_days'] = isset( $input['grace_days'] ) ? absint( $input['grace_days'] ) : 0;

		$clean['deadline_enforcement'] = ( isset( $input['deadline_enforcement'] ) && 'strict' === $input['deadline_enforcement'] )
			? 'strict'
			: 'advisory';

		// ── Checkout Consents ──────────────────────────────────────────
		$clean['consent_digital_enabled']  = ! empty( $input['consent_digital_enabled'] );
		$clean['consent_service_enabled']  = ! empty( $input['consent_service_enabled'] );
		$clean['consent_service_required'] = ! empty( $input['consent_service_required'] );

		$clean['consent_digital_text'] = isset( $input['consent_digital_text'] )
			? sanitize_textarea_field( $input['consent_digital_text'] )
			: '';

		$clean['consent_service_text'] = isset( $input['consent_service_text'] )
			? sanitize_textarea_field( $input['consent_service_text'] )
			: '';

		// ── Excluded Notices ───────────────────────────────────────────
		$clean['show_excluded_notices_on_products'] = ! empty( $input['show_excluded_notices_on_products'] );

		foreach ( array( 'other', 'dated', 'digital' ) as $notice_type ) {

			$title_key = 'excluded_notice_' . $notice_type . '_title';
			$body_key  = 'excluded_notice_' . $notice_type . '_body';

			$clean[ $title_key ] = isset( $input[ $title_key ] ) ? sanitize_text_field( $input[ $title_key ] ) : '';
			$clean[ $body_key ]  = isset( $input[ $body_key ] ) ? sanitize_textarea_field( $input[ $body_key ] ) : '';
		}

		// ── Trader Info ────────────────────────────────────────────────
		$clean['annex_enabled']  = ! empty( $input['annex_enabled'] );
		$clean['trader_name']    = isset( $input['trader_name'] ) ? sanitize_text_field( $input['trader_name'] ) : '';
		$clean['trader_address'] = isset( $input['trader_address'] ) ? sanitize_textarea_field( $input['trader_address'] ) : '';
		$clean['trader_email']   = isset( $input['trader_email'] ) ? sanitize_email( $input['trader_email'] ) : '';
		$clean['trader_phone']   = isset( $input['trader_phone'] ) ? sanitize_text_field( $input['trader_phone'] ) : '';
		$clean['trader_fax']     = isset( $input['trader_fax'] ) ? sanitize_text_field( $input['trader_fax'] ) : '';

		// ── Public form ────────────────────────────────────────────────
		$clean['consumer_check'] = ! empty( $input['consumer_check'] );
		$clean['altcha_enabled'] = ! empty( $input['altcha_enabled'] );

		$clean['consumer_check_text'] = isset( $input['consumer_check_text'] )
			? sanitize_textarea_field( $input['consumer_check_text'] )
			: '';

		$clean['form_intro_text'] = isset( $input['form_intro_text'] )
			? sanitize_textarea_field( $input['form_intro_text'] )
			: '';

		// ── Email ──────────────────────────────────────────────────────
		// Several recipients allowed, comma separated. Invalid entries are
		// dropped; an empty result falls back to the site admin so a
		// notification is never silently lost.
		$recipients = array_filter(
			array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $input['admin_email'] ?? '' ) ) ) ),
			'is_email'
		);

		$clean['admin_email'] = ! empty( $recipients ) ? implode( ', ', $recipients ) : get_option( 'admin_email' );

		$clean['email_from_name']    = isset( $input['email_from_name'] ) ? sanitize_text_field( $input['email_from_name'] ) : '';
		$clean['email_from_address'] = isset( $input['email_from_address'] ) ? sanitize_email( $input['email_from_address'] ) : '';

		foreach ( array( 'accepted', 'rejected', 'completed' ) as $status ) {
			$key           = 'email_text_' . $status;
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_textarea_field( $input[ $key ] ) : '';
		}

		$clean['show_in_emails'] = ! empty( $input['show_in_emails'] );

		// ── Permissions ────────────────────────────────────────────────
		$all_roles = array_keys( wp_roles()->get_names() );

		$clean['manager_roles'] = ( isset( $input['manager_roles'] ) && is_array( $input['manager_roles'] ) )
			? array_values( array_intersect( array_map( 'sanitize_key', $input['manager_roles'] ), $all_roles ) )
			: array();

		// ── Advanced ───────────────────────────────────────────────────
		if ( isset( $input['eligible_statuses'] ) && is_array( $input['eligible_statuses'] ) ) {
			$clean['eligible_statuses'] = array_map( 'sanitize_text_field', $input['eligible_statuses'] );
		} else {
			$clean['eligible_statuses'] = array( 'processing', 'completed' );
		}

		$clean['accept_unmatched'] = ! empty( $input['accept_unmatched'] );

		return $clean;
	}

	/*
	|----------------------------------------------------------------------
	| Internal Helpers
	|----------------------------------------------------------------------
	*/

	/**
	 * Register a settings section.
	 *
	 * @param string $id    Section identifier.
	 * @param string $title Section display title.
	 *
	 * @return void
	 */
	private function add_section( $id, $title ) {

		add_settings_section(
			'trece_wdeu_section_' . $id,
			$title,
			'__return_null',
			self::PAGE_SLUG
		);
	}

	/**
	 * Register a settings field.
	 *
	 * @param string $section  Section identifier (without prefix).
	 * @param string $field    Field / option key.
	 * @param string $label    Human-readable label.
	 * @param string $callback Method name on this class for rendering.
	 *
	 * @return void
	 */
	private function add_field( $section, $field, $label, $callback, $description = '' ) {

		add_settings_field(
			'trece_wdeu_field_' . $field,
			$label,
			array( $this, 'render_field' ),
			self::PAGE_SLUG,
			'trece_wdeu_section_' . $section,
			array(
				'field'       => $field,
				'callback'    => $callback,
				'description' => $description,
			)
		);
	}

	/**
	 * Render a field through its specific renderer, then its description.
	 *
	 * Keeps the per-type renderers free of description handling.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function render_field( $args ) {

		call_user_func( array( $this, $args['callback'] ), $args );

		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	/**
	 * Retrieve the current value for a settings field.
	 *
	 * Falls back to the merged defaults from the plugin singleton.
	 *
	 * @param string $field The settings key.
	 *
	 * @return mixed
	 */
	private function get_field_value( $field ) {

		$settings = Trece_WDEU_Plugin::instance()->get_settings();

		return isset( $settings[ $field ] ) ? $settings[ $field ] : '';
	}
}
