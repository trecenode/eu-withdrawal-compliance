<?php
/**
 * WooCommerce Product & Category Fields
 *
 * Adds withdrawal-status metadata to products and product categories,
 * plus a front-end notice for excluded products.
 *
 * @package Trece_Withdrawal_EU
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Trece_WDEU_WC_Product
 *
 * Handles:
 * - Product-level withdrawal-status select (General tab).
 * - Category-level withdrawal-status select (add / edit term screens).
 * - Front-end excluded-product notice on single-product pages.
 */
class Trece_WDEU_WC_Product {

	/**
	 * Allowed withdrawal statuses and their labels.
	 *
	 * @var array
	 */
	private static $statuses = array();

	/**
	 * Constructor – register hooks.
	 */
	public function __construct() {

		// Product fields.
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'add_product_field' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_field' ) );

		// Category fields.
		add_action( 'product_cat_add_form_fields', array( $this, 'add_category_field' ) );
		add_action( 'product_cat_edit_form_fields', array( $this, 'edit_category_field' ) );
		add_action( 'created_product_cat', array( $this, 'save_category_field' ) );
		add_action( 'edited_product_cat', array( $this, 'save_category_field' ) );

		// Front-end excluded-product notice.
		add_action( 'woocommerce_single_product_summary', array( $this, 'show_excluded_notice' ), 25 );
	}

	/* ------------------------------------------------------------------
	 * Status Options Helper
	 * ----------------------------------------------------------------*/

	/**
	 * Return the available withdrawal-status options.
	 *
	 * @param bool $include_inherit Whether to prepend an "Inherit from parent" option.
	 *
	 * @return array Associative array value => label.
	 */
	public static function get_status_options( $include_inherit = false ) {

		$options = array(
			'standard'        => __( 'Standard (14-day right of withdrawal)', 'trece-euwd-compliance' ),
			'digital_content' => __( 'Digital content (Art. 16(m))', 'trece-euwd-compliance' ),
			'service_early'   => __( 'Service started early (Art. 14(4)(a))', 'trece-euwd-compliance' ),
			'dated_services'  => __( 'Dated accommodation, transport, car rental, catering or leisure (Art. 16(l)) — excluded, no consent needed', 'trece-euwd-compliance' ),
			'other_article16' => __( 'Other Article 16 exception', 'trece-euwd-compliance' ),
		);

		if ( $include_inherit ) {
			$options = array( '' => __( 'Inherit from parent', 'trece-euwd-compliance' ) ) + $options;
		}

		return $options;
	}

	/* ------------------------------------------------------------------
	 * Product Fields
	 * ----------------------------------------------------------------*/

	/**
	 * Render the withdrawal-status select in the General product-data tab.
	 *
	 * @return void
	 */
	public function add_product_field() {

		echo '<div class="options_group">';

		woocommerce_wp_select(
			array(
				'id'          => '_trece_wdeu_withdrawal_status',
				'label'       => __( 'Withdrawal status', 'trece-euwd-compliance' ),
				'description' => __( 'Defines how the right of withdrawal applies to this product under EU consumer law.', 'trece-euwd-compliance' ),
				'desc_tip'    => true,
				'options'     => self::get_status_options(),
			)
		);

		// A product with no status of its own inherits one — from its categories,
		// or from the original-language product on a multilingual shop. Saying so
		// here stops a translation from looking unflagged when it is not.
		global $post;

		if ( $post && '' === (string) get_post_meta( $post->ID, '_trece_wdeu_withdrawal_status', true ) ) {

			$effective = self::get_product_withdrawal_status( $post->ID );
			$labels    = self::get_status_options();

			echo '<p class="form-field" style="padding:0 12px;">';
			printf(
				/* translators: %s: effective withdrawal status label. */
				esc_html__( 'Inherited status in effect: %s', 'trece-euwd-compliance' ),
				'<strong>' . esc_html( isset( $labels[ $effective ] ) ? $labels[ $effective ] : $effective ) . '</strong>'
			);
			echo '</p>';
		}

		echo '</div>';

		// When "Virtual" is checked, default the withdrawal status to
		// "Digital content (Art. 16(m))" — still editable before saving.
		?>
		<script>
		jQuery( function ( $ ) {
			$( '#_virtual' ).on( 'change', function () {
				var $status = $( '#_trece_wdeu_withdrawal_status' );

				if ( this.checked && 'standard' === $status.val() ) {
					$status.val( 'digital_content' ).trigger( 'change' );
				}
			} );
		} );
		</script>
		<?php
	}

	/**
	 * Save the product-level withdrawal-status meta.
	 *
	 * @param int $post_id Product (post) ID.
	 *
	 * @return void
	 */
	public function save_product_field( $post_id ) {

		if ( ! isset( $_POST['_trece_wdeu_withdrawal_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce handles the nonce.
			return;
		}

		$allowed = array_keys( self::get_status_options() );
		$value   = sanitize_text_field( wp_unslash( $_POST['_trece_wdeu_withdrawal_status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( in_array( $value, $allowed, true ) ) {
			update_post_meta( $post_id, '_trece_wdeu_withdrawal_status', $value );
		}
	}

	/* ------------------------------------------------------------------
	 * Category Fields
	 * ----------------------------------------------------------------*/

	/**
	 * Render the field on the "Add new category" screen.
	 *
	 * @return void
	 */
	public function add_category_field() {

		$options = self::get_status_options( true );
		?>
		<div class="form-field">
			<label for="trece_wdeu_withdrawal_status">
				<?php esc_html_e( 'Withdrawal status', 'trece-euwd-compliance' ); ?>
			</label>
			<select name="_trece_wdeu_withdrawal_status" id="trece_wdeu_withdrawal_status">
				<?php foreach ( $options as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>">
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="description">
				<?php esc_html_e( 'Defines how the right of withdrawal applies to products in this category. Leave as "Inherit from parent" to use the parent category\'s value.', 'trece-euwd-compliance' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render the field on the "Edit category" screen.
	 *
	 * @param WP_Term $term Current term object.
	 *
	 * @return void
	 */
	public function edit_category_field( $term ) {

		$current = get_term_meta( $term->term_id, '_trece_wdeu_withdrawal_status', true );
		$options = self::get_status_options( true );
		?>
		<tr class="form-field">
			<th scope="row">
				<label for="trece_wdeu_withdrawal_status">
					<?php esc_html_e( 'Withdrawal status', 'trece-euwd-compliance' ); ?>
				</label>
			</th>
			<td>
				<select name="_trece_wdeu_withdrawal_status" id="trece_wdeu_withdrawal_status">
					<?php foreach ( $options as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>"
							<?php selected( $current, $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<p class="description">
					<?php esc_html_e( 'Defines how the right of withdrawal applies to products in this category. Leave as "Inherit from parent" to use the parent category\'s value.', 'trece-euwd-compliance' ); ?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save category withdrawal-status term meta.
	 *
	 * @param int $term_id Term ID.
	 *
	 * @return void
	 */
	public function save_category_field( $term_id ) {

		if ( ! isset( $_POST['_trece_wdeu_withdrawal_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WP handles the nonce for term saves.
			return;
		}

		$allowed = array_keys( self::get_status_options( true ) );
		$value   = sanitize_text_field( wp_unslash( $_POST['_trece_wdeu_withdrawal_status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( in_array( $value, $allowed, true ) ) {
			update_term_meta( $term_id, '_trece_wdeu_withdrawal_status', $value );
		} else {
			delete_term_meta( $term_id, '_trece_wdeu_withdrawal_status' );
		}
	}

	/* ------------------------------------------------------------------
	 * Front-end Excluded-Product Notice
	 * ----------------------------------------------------------------*/

	/**
	 * Show an informational notice on the single product page when the
	 * product is excluded from the right of withdrawal.
	 *
	 * @return void
	 */
	public function show_excluded_notice() {

		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		self::render_excluded_notice( $product->get_id() );
	}

	/**
	 * Echo the exclusion notice for a product, if it applies.
	 *
	 * Shared by the WooCommerce hook and the
	 * `[trece_withdrawal_excluded_notice]` shortcode, which page builders need
	 * because they render their own product template and never fire
	 * `woocommerce_single_product_summary`.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return void
	 */
	public static function render_excluded_notice( $product_id ) {

		$product_id = absint( $product_id );

		if ( ! $product_id ) {
			return;
		}

		$status = self::get_product_withdrawal_status( $product_id );

		// One notice text per status that changes what the buyer may expect.
		// `service_early` is deliberately absent: the right is not lost there, it
		// only becomes pro-rated, and the checkout consent already states that.
		$notice_keys = array(
			'other_article16' => 'other',
			'dated_services'  => 'dated',
			'digital_content' => 'digital',
		);

		if ( ! isset( $notice_keys[ $status ] ) ) {
			return;
		}

		$settings = Trece_WDEU_Plugin::instance()->get_settings();

		if ( empty( $settings['show_excluded_notices_on_products'] ) ) {
			return;
		}

		$title = $settings[ 'excluded_notice_' . $notice_keys[ $status ] . '_title' ];
		$body  = $settings[ 'excluded_notice_' . $notice_keys[ $status ] . '_body' ];

		if ( '' === trim( (string) $title ) && '' === trim( (string) $body ) ) {
			return;
		}

		$html = '<div class="trece-wdeu-excluded-notice">';
		$html .= '<strong>' . esc_html( $title ) . '</strong>';
		$html .= '<p>' . esc_html( $body ) . '</p>';
		$html .= '</div>';

		/**
		 * Filter the excluded-product notice HTML.
		 *
		 * @since 1.0.0
		 *
		 * @param string $html    Notice markup.
		 * @param string $status  Withdrawal status value.
		 * @param int    $product_id Product ID.
		 */
		$html = apply_filters( 'trece_wdeu_excluded_notice_html', $html, $status, $product_id );

		// Enqueue CSS only when notice is shown.
		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
		wp_enqueue_style(
			'trece-wdeu-product-notice',
			plugin_dir_url( dirname( __DIR__ ) ) . 'assets/css/product-notice' . $suffix . '.css',
			array(),
			TRECE_WDEU_VERSION
		);

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above; filterable.
	}

	/* ------------------------------------------------------------------
	 * Static Helper – Product Withdrawal Status Resolution
	 * ----------------------------------------------------------------*/

	/**
	 * Determine the effective withdrawal status for a product.
	 *
	 * Resolution order:
	 *  1. Product-level meta `_trece_wdeu_withdrawal_status`. For a variation,
	 *     its own meta first, then its parent's — the status is set on the
	 *     parent product, but carts and order lines report the variation ID.
	 *  2. On a multilingual site, the same lookup on the original-language
	 *     product, so a translation inherits the status set on its source. An
	 *     explicit status on the translation still wins (step 1).
	 *  3. Direct product categories (term meta), then parent categories
	 *     walking up the hierarchy (inheritance).
	 *  4. Default: 'standard'.
	 *
	 * @param int $product_id Product / variation (post) ID.
	 *
	 * @return string One of standard|digital_content|service_early|dated_services|other_article16.
	 */
	public static function get_product_withdrawal_status( $product_id ) {

		$product_id = absint( $product_id );

		if ( ! $product_id ) {
			return 'standard';
		}

		// Variations carry no status of their own in the editor; the parent's
		// applies. Its own meta is still honoured if something set one.
		$parent_id = ( 'product_variation' === get_post_type( $product_id ) )
			? (int) wp_get_post_parent_id( $product_id )
			: 0;

		$candidates = array( $product_id );

		if ( $parent_id ) {
			$candidates[] = $parent_id;
		}

		// Original-language product, when a translation was passed in.
		if ( Trece_WDEU_Plugin::is_multilingual() ) {
			foreach ( $candidates as $candidate_id ) {
				$source_id = Trece_WDEU_Plugin::get_source_post_id( $candidate_id, get_post_type( $candidate_id ) );

				if ( $source_id && ! in_array( $source_id, $candidates, true ) ) {
					$candidates[] = $source_id;
				}
			}
		}

		// 1-2. Product-level meta, own language first.
		foreach ( $candidates as $candidate_id ) {
			$status = get_post_meta( $candidate_id, '_trece_wdeu_withdrawal_status', true );

			if ( ! empty( $status ) ) {
				return $status;
			}
		}

		// 3. Category-level meta with ancestor walk. A translated product carries
		// translated categories, so each term is resolved back to its source too.
		foreach ( $candidates as $candidate_id ) {

			$terms = wp_get_post_terms( $candidate_id, 'product_cat', array( 'fields' => 'ids' ) );

			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}

			foreach ( $terms as $term_id ) {
				$cat_status = self::resolve_category_status( $term_id );

				if ( ! empty( $cat_status ) ) {
					return $cat_status;
				}
			}
		}

		// 4. Default.
		return 'standard';
	}

	/**
	 * Classify an order's line items into withdrawable vs. excluded.
	 *
	 * Exclusion rules (Art. 16):
	 *  - other_article16        → always excluded.
	 *  - dated_services         → always excluded (Art. 16(l): accommodation,
	 *                             transport, car rental, catering or leisure
	 *                             tied to a specific date or period).
	 *  - service_early          → excluded once the customer consented to early
	 *                             commencement.
	 *  - digital_content        → for downloadable products, excluded only once
	 *                             consent was given AND supply has begun (the
	 *                             file was actually downloaded); for
	 *                             non-downloadable digital content, consent alone
	 *                             governs.
	 * Everything else keeps the right of withdrawal. Mirrors the eligibility
	 * logic used by Trece_WDEU_WC_MyAccount::has_withdrawable_items().
	 *
	 * @param WC_Order $order Order object.
	 *
	 * @return array { @type string[] $withdrawable, @type string[] $excluded }
	 */
	public static function classify_order_items( $order ) {

		$result = array(
			'withdrawable' => array(),
			'excluded'     => array(),
		);

		if ( ! $order || ! method_exists( $order, 'get_items' ) ) {
			return $result;
		}

		$digital_consent = 'yes' === $order->get_meta( '_trece_wdeu_consent_digital_content_accepted' );
		$service_consent = 'yes' === $order->get_meta( '_trece_wdeu_consent_service_early_accepted' );

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$status = self::get_product_withdrawal_status( $product->get_id() );
			$name   = $item->get_name();

			$excluded = false;

			if ( 'other_article16' === $status || 'dated_services' === $status ) {
				$excluded = true;
			} elseif ( 'service_early' === $status ) {
				$excluded = $service_consent;
			} elseif ( 'digital_content' === $status && $digital_consent ) {
				// Right is lost only once performance (download) has begun.
				$excluded = $product->is_downloadable()
					? self::get_download_count( $order, $product->get_id() ) > 0
					: true;
			}

			$result[ $excluded ? 'excluded' : 'withdrawable' ][] = $name;
		}

		return $result;
	}

	/**
	 * Number of times a downloadable product was downloaded for an order.
	 *
	 * @param WC_Order $order      Order object.
	 * @param int      $product_id Product / variation ID.
	 *
	 * @return int
	 */
	public static function get_download_count( $order, $product_id ) {

		global $wpdb;

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';

		$count = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT SUM(download_count) FROM {$table} WHERE order_id = %d AND product_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$order->get_id(),
				$product_id
			)
		);

		return absint( $count );
	}

	/**
	 * Resolve withdrawal status from a category, walking up ancestor terms.
	 *
	 * @param int $term_id Term ID to start from.
	 *
	 * @return string|null Status value or null if none found.
	 */
	private static function resolve_category_status( $term_id ) {

		$term_ids = array( absint( $term_id ) );

		// On a multilingual site the status lives on the original-language term.
		if ( Trece_WDEU_Plugin::is_multilingual() ) {
			$source_id = Trece_WDEU_Plugin::get_source_term_id( $term_id, 'product_cat' );

			if ( $source_id && ! in_array( $source_id, $term_ids, true ) ) {
				$term_ids[] = $source_id;
			}
		}

		foreach ( $term_ids as $current_id ) {

			$status = get_term_meta( $current_id, '_trece_wdeu_withdrawal_status', true );

			if ( ! empty( $status ) ) {
				return $status;
			}

			// Walk up parent categories.
			$ancestors = get_ancestors( $current_id, 'product_cat', 'taxonomy' );

			foreach ( $ancestors as $ancestor_id ) {
				$ancestor_status = get_term_meta( $ancestor_id, '_trece_wdeu_withdrawal_status', true );

				if ( ! empty( $ancestor_status ) ) {
					return $ancestor_status;
				}
			}
		}

		return null;
	}
}
