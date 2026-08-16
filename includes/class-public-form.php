<?php
/**
 * Public Form Class
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Trece_WDEU_Public_Form {

	/**
	 * Review token minted in handle_submission() (init hook) and consumed by
	 * render() (shortcode) within the same request. Never derived from $_POST.
	 *
	 * @var string
	 */
	private static $pending_token = '';

	/**
	 * Validation errors raised by handle_submission() (init hook) and consumed
	 * by render() (shortcode) within the same request.
	 *
	 * Kept in memory rather than in a transient: both run in the same PHP
	 * process, so there is nothing to persist, and the previous session-keyed
	 * transient collapsed to a single shared key whenever PHP sessions were not
	 * started — leaking one visitor's errors to the next.
	 *
	 * @var string[]
	 */
	private static $errors = [];

	public static function init() {
		add_shortcode( 'trece_withdrawal_form', [ __CLASS__, 'render' ] );
		add_action( 'init', [ __CLASS__, 'handle_submission' ] );
	}

	public static function render( $atts = [] ) {
		$atts = shortcode_atts( [ 'consumer_check' => '' ], (array) $atts, 'trece_withdrawal_form' );

		$step   = isset( $_POST['trece_wdeu_step'] ) ? intval( $_POST['trece_wdeu_step'] ) : 1;
		$errors = self::$errors;

		ob_start();

		if ( isset( $_GET['success'] ) && isset( $_GET['id'] ) && isset( $_GET['hash'] ) ) {
			$withdrawal_id = absint( $_GET['id'] );
			$hash          = sanitize_text_field( $_GET['hash'] );
			
			// Get withdrawal data to show in success
			$data = Trece_WDEU_CPT::get_withdrawal( $withdrawal_id );
			
			include TRECE_WDEU_PATH . 'templates/public-form-success.php';
		} else {
            // Auto-withdraw fast path for logged-in customers and tokenized guests.
            if ( isset( $_GET['auto_withdraw'] ) && $_GET['auto_withdraw'] == '1' && $step === 1 && empty($errors) ) {
                $order_number = sanitize_text_field( $_GET['order_number'] ?? '' );
                $guest_token  = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
                if ( $order_number ) {
                    $order = self::resolve_order( $order_number );

                    if ( $order && self::can_auto_withdraw( $order, $guest_token ) ) {
                        $classified = Trece_WDEU_WC_Product::classify_order_items( $order );

                        $data = [
                            'customer_name'  => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                            'customer_email' => $order->get_billing_email(),
                            'order_number'   => $order_number,
                            'order_date'     => $order->get_date_created() ? $order->get_date_created()->date('Y-m-d') : '',
                            'scope'          => empty( $classified['excluded'] ) ? 'full' : 'partial',
                            'products'       => $classified['withdrawable'],
                            'excluded_items' => $classified['excluded'],
                            'deadline_flag'  => self::deadline_passed( $order ),
                        ];
                        
                        $token = wp_generate_password( 32, false );
                        set_transient( 'trece_wdeu_token_' . $token, $data, 15 * MINUTE_IN_SECONDS );
                        
                        $step = 2; // Jump directly to step 2
                    }
                }
            }

            // The review token is server-minted only: by the auto-withdraw fast
            // path above ($token local) or by step 1 of handle_submission()
            // (carried via the private static). It is never reconstructed from
            // raw $_POST here, so an unauthenticated POST cannot reach step 2.
            if ( empty( $token ) ) {
                $token = self::$pending_token;
            }
            $data = $token ? get_transient( 'trece_wdeu_token_' . $token ) : false;

            if ( $step === 2 && empty( $errors ) && $data ) {
                include TRECE_WDEU_PATH . 'templates/public-form-step2.php';
		} else {
			// Render step 1
			$settings       = Trece_WDEU_Plugin::instance()->get_settings();
			$prefill_order  = isset( $_GET['order_number'] ) ? sanitize_text_field( $_GET['order_number'] ) : '';
			$is_woocommerce = Trece_WDEU_Plugin::instance()->is_woocommerce_active();

			$show_consumer_check = self::show_consumer_check( $atts['consumer_check'] );

			include TRECE_WDEU_PATH . 'templates/public-form-step1.php';
            
            echo Trece_WDEU_Annex_Form::render();
		}
		}

		return ob_get_clean();
	}

	/**
	 * Resolve a WooCommerce order from the reference the customer typed.
	 *
	 * Strategies, in order:
	 *
	 *   1. `trece_wdeu_pre_resolve_order` filter — short-circuit for numbering
	 *      schemes computed on the fly (YITH Sequential Order Number, ERP
	 *      integrations) that store nothing in post meta.
	 *   2. Lookup across the known order-number meta keys, first match wins.
	 *      Covers Sequential Order Numbers (free and Pro) and Custom Order
	 *      Numbers for WooCommerce (Tyche and WPFactory) out of the box.
	 *   3. Literal ID lookup, accepted only when the order's displayed number
	 *      matches what was typed — otherwise a store with custom numbering
	 *      would let a visitor address orders by guessing internal IDs.
	 *
	 * @param string $order_number Order number or free-text reference.
	 *
	 * @return WC_Order|null Order object, or null if not found / WC inactive.
	 */
	public static function resolve_order( $order_number ) {

		$order_number = is_scalar( $order_number ) ? trim( (string) $order_number ) : '';

		if ( '' === $order_number || ! function_exists( 'wc_get_order' ) ) {
			return null;
		}

		/**
		 * Short-circuit the order resolver.
		 *
		 * Return a WC_Order to accept, false to reject outright, or null
		 * (default) to fall through to the built-in strategies.
		 *
		 * @since 1.5.0
		 *
		 * @param WC_Order|false|null $pre          Pre-resolved order.
		 * @param string              $order_number Reference typed by the customer.
		 */
		$pre = apply_filters( 'trece_wdeu_pre_resolve_order', null, $order_number );

		if ( $pre instanceof WC_Order ) {
			return $pre;
		}

		if ( false === $pre ) {
			return null;
		}

		// Back-compat: the 1.x filter passed an order ID, though the README
		// documented a WC_Order — accept either.
		$legacy = apply_filters( 'trece_wdeu_resolve_order_number', 0, $order_number );

		if ( $legacy instanceof WC_Order ) {
			return $legacy;
		}

		if ( absint( $legacy ) ) {
			return wc_get_order( absint( $legacy ) ) ?: null;
		}

		$order = null;

		// Strategy 1 — custom order-number meta, HPOS-agnostic via wc_get_orders().
		if ( function_exists( 'wc_get_orders' ) ) {

			/**
			 * Filter the order-number meta keys checked when matching a typed
			 * reference, in priority order (first match wins).
			 *
			 * @since 1.5.0
			 *
			 * @param string[] $meta_keys    Meta keys to try.
			 * @param string   $order_number Reference typed by the customer.
			 */
			$meta_keys = apply_filters(
				'trece_wdeu_order_number_meta_keys',
				[
					'_order_number',
					'_order_number_formatted',
					'_alg_wc_full_custom_order_number',
					'_alg_wc_custom_order_number',
				],
				$order_number
			);

			foreach ( (array) $meta_keys as $meta_key ) {

				$meta_key = (string) $meta_key;

				if ( '' === $meta_key ) {
					continue;
				}

				$matches = wc_get_orders(
					[
						'limit'      => 1,
						'meta_key'   => $meta_key,   // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'meta_value' => $order_number, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
						'orderby'    => 'date',
						'order'      => 'DESC',
						'return'     => 'ids',
						'status'     => array_keys( wc_get_order_statuses() ),
					]
				);

				if ( ! empty( $matches ) ) {
					$order = wc_get_order( (int) $matches[0] );
					break;
				}
			}
		}

		// Strategy 2 — literal ID, accepted only if the displayed number matches.
		if ( ! $order && ctype_digit( $order_number ) ) {

			$candidate = wc_get_order( absint( $order_number ) );

			if ( $candidate ) {
				$displayed = method_exists( $candidate, 'get_order_number' )
					? (string) $candidate->get_order_number()
					: (string) $candidate->get_id();

				if ( trim( $displayed ) === $order_number ) {
					$order = $candidate;
				}
			}
		}

		/**
		 * Filter the final resolution result, for auditing or a last-chance override.
		 *
		 * @since 1.5.0
		 *
		 * @param WC_Order|null $order        Resolved order, or null.
		 * @param string        $order_number Reference typed by the customer.
		 */
		return apply_filters( 'trece_wdeu_resolve_order', $order ?: null, $order_number );
	}

	/**
	 * Whether unmatched requests are registered as Unverified instead of rejected.
	 *
	 * @return bool
	 */
	private static function accepts_unmatched() {

		$settings = Trece_WDEU_Plugin::instance()->get_settings();

		/**
		 * Filter whether a request whose order/email pair cannot be matched is
		 * accepted and flagged for manual review.
		 *
		 * @since 1.5.0
		 *
		 * @param bool $accept Value from the settings.
		 */
		return (bool) apply_filters( 'trece_wdeu_accept_unmatched', ! empty( $settings['accept_unmatched'] ) );
	}

	/**
	 * Whether the "I bought as a consumer" self-declaration is shown.
	 *
	 * The right of withdrawal protects consumers, not business buyers, but the
	 * plugin never decides that on its own: a business that cannot tick the box
	 * self-excludes, and the declaration is stored with the request as proof.
	 *
	 * @param string $shortcode_attr Value of the `consumer_check` shortcode attribute.
	 *
	 * @return bool
	 */
	private static function show_consumer_check( $shortcode_attr = '' ) {

		$settings = Trece_WDEU_Plugin::instance()->get_settings();
		$show     = ! empty( $settings['consumer_check'] );

		if ( '' !== $shortcode_attr ) {
			$show = in_array( strtolower( $shortcode_attr ), [ 'yes', '1', 'true' ], true );
		}

		/**
		 * Filter whether the consumer self-declaration checkbox is shown.
		 *
		 * @since 1.5.0
		 *
		 * @param bool $show Whether to show the checkbox.
		 */
		return (bool) apply_filters( 'trece_wdeu_show_consumer_check', $show );
	}

	/**
	 * Label of the consumer self-declaration checkbox.
	 *
	 * @return string
	 */
	public static function get_consumer_check_text() {

		$settings = Trece_WDEU_Plugin::instance()->get_settings();
		$text     = trim( (string) $settings['consumer_check_text'] );

		if ( '' === $text ) {
			$text = __( 'I declare that I purchased as a consumer, outside my trade, business or profession.', 'trece-euwd-compliance' );
		}

		return apply_filters( 'trece_wdeu_consumer_check_text', $text );
	}

	/**
	 * Introductory text shown above the public form, when the merchant set one.
	 *
	 * @return string
	 */
	public static function get_form_intro() {

		$settings = Trece_WDEU_Plugin::instance()->get_settings();

		return apply_filters( 'trece_wdeu_form_intro_text', trim( (string) $settings['form_intro_text'] ) );
	}

	/**
	 * Whether the advisory withdrawal deadline has already passed for an order.
	 *
	 * Only ever a flag for the merchant unless enforcement is set to strict:
	 * the 14-day period legally runs from delivery, a date the shop cannot
	 * detect, so rejecting on the order or completion date would turn away
	 * customers who are still within their legal window.
	 *
	 * @param WC_Order $order Order object.
	 *
	 * @return bool True when the approximate deadline has passed.
	 */
	public static function deadline_passed( $order ) {

		$settings = Trece_WDEU_Plugin::instance()->get_settings();

		/**
		 * Filter the grace days added on top of the withdrawal period.
		 *
		 * Separate from the total below so a shop can extend only its own margin
		 * (shipping lead time, holidays) without restating the statutory period.
		 *
		 * @since 1.8.0
		 *
		 * @param int      $grace_days Grace days from the settings.
		 * @param WC_Order $order      Order being checked.
		 */
		$grace_days = (int) apply_filters( 'trece_wdeu_grace_days', intval( $settings['grace_days'] ), $order );

		$days = intval( $settings['deadline_days'] ) + $grace_days;
		$days = apply_filters( 'trece_wdeu_withdrawal_deadline_days', $days, $order );

		$start_date = ( 'completion_date' === $settings['deadline_basis'] )
			? $order->get_date_completed()
			: $order->get_date_created();

		// Not completed yet → the period has not started.
		if ( ! $start_date ) {
			return false;
		}

		return time() > ( $start_date->getTimestamp() + ( $days * DAY_IN_SECONDS ) );
	}

	/**
	 * Whether the current visitor may auto-start a withdrawal for an order.
	 *
	 * Logged-in customers must own the order; guests must present the order's
	 * tokenized email link (validated via hash_equals).
	 *
	 * @param WC_Order $order       Order object.
	 * @param string   $guest_token Token from the email link (guests only).
	 *
	 * @return bool
	 */
	private static function can_auto_withdraw( $order, $guest_token ) {

		if ( ! in_array( $order->get_status(), Trece_WDEU_Plugin::get_eligible_statuses(), true ) ) {
			return false;
		}

		$customer_id = (int) $order->get_customer_id();

		if ( $customer_id ) {
			return is_user_logged_in() && $customer_id === get_current_user_id();
		}

		if ( '' === $guest_token ) {
			return false;
		}

		$stored = (string) $order->get_meta( '_trece_wdeu_guest_token', true );

		return '' !== $stored && hash_equals( $stored, $guest_token );
	}

	public static function handle_submission() {
		if ( ! isset( $_POST['trece_wdeu_action'] ) || $_POST['trece_wdeu_action'] !== 'submit_withdrawal' ) {
			return;
		}

		$step = isset( $_POST['trece_wdeu_step'] ) ? intval( $_POST['trece_wdeu_step'] ) : 1;

		if ( $step === 1 ) {
			if ( ! isset( $_POST['trece_wdeu_nonce'] ) || ! wp_verify_nonce( $_POST['trece_wdeu_nonce'], 'trece_wdeu_step1' ) ) {
				return;
			}

			// Honeypot
			if ( ! empty( $_POST['trece_wdeu_website'] ) ) {
				wp_die( 'Spam detected' );
			}

			$errors = [];

			if ( empty( $_POST['customer_name'] ) ) {
				$errors[] = __( 'Full name is required.', 'trece-euwd-compliance' );
			}
			if ( empty( $_POST['customer_email'] ) || ! is_email( $_POST['customer_email'] ) ) {
				$errors[] = __( 'Valid email is required.', 'trece-euwd-compliance' );
			}
			if ( empty( $_POST['order_date'] ) ) {
				$errors[] = __( 'Order date is required.', 'trece-euwd-compliance' );
			}
			if ( empty( $_POST['privacy_policy'] ) ) {
				$errors[] = __( 'You must accept the privacy policy.', 'trece-euwd-compliance' );
			}

			if ( self::show_consumer_check() && empty( $_POST['consumer_declaration'] ) ) {
				$errors[] = __( 'You must declare that you purchased as a consumer.', 'trece-euwd-compliance' );
			}

			$order         = null;
			$unverified    = false;
			$deadline_flag = false;

			$is_wc = Trece_WDEU_Plugin::instance()->is_woocommerce_active();
			if ( $is_wc ) {
				if ( empty( $_POST['order_number'] ) ) {
					$errors[] = __( 'Order number is required.', 'trece-euwd-compliance' );
				} else {
					$order_number = sanitize_text_field( $_POST['order_number'] );
					$email        = sanitize_email( $_POST['customer_email'] );

					$order = self::resolve_order( $order_number );

					if ( ! $order || strtolower( $order->get_billing_email() ) !== strtolower( $email ) ) {

						if ( self::accepts_unmatched() ) {
							// Register it anyway, flagged for manual review, and
							// never linked to an order.
							$order      = null;
							$unverified = true;
						} else {
							$errors[] = __( 'The email address does not match the order.', 'trece-euwd-compliance' );
						}
					} elseif ( class_exists( 'Trece_WDEU_WC_Checkout' ) && ! Trece_WDEU_WC_Checkout::country_in_scope( $order->get_billing_country() ) ) {
						$errors[] = __( 'Withdrawal requests are not available for this order.', 'trece-euwd-compliance' );
					} elseif ( ! in_array( $order->get_status(), Trece_WDEU_Plugin::get_eligible_statuses(), true ) ) {
						// Same gate the My Account button uses, so a link kept from
						// an older email cannot open a request on a cancelled or
						// refunded order the merchant excluded on purpose.
						$errors[] = __( 'This order is not eligible for a withdrawal request at its current status.', 'trece-euwd-compliance' );
					} else {
						$settings      = Trece_WDEU_Plugin::instance()->get_settings();
						$deadline_flag = self::deadline_passed( $order );

						// Advisory (default): record the flag for the merchant.
						// Strict: block, for shops whose start date is reliable.
						if ( $deadline_flag && 'strict' === $settings['deadline_enforcement'] ) {
							$errors[] = __( 'The withdrawal period has expired for this order.', 'trece-euwd-compliance' );
						}
					}
				}
			}

			/**
			 * Filter the validation result before the request proceeds.
			 *
			 * Append to `$errors` to reject a submission, e.g. from a captcha
			 * integration.
			 *
			 * @since 1.5.0
			 *
			 * @param string[]      $errors Validation errors collected so far.
			 * @param WC_Order|null $order  Resolved order, or null.
			 */
			$errors = (array) apply_filters( 'trece_wdeu_validation_errors', $errors, $order );

			if ( ! empty( $errors ) ) {
				self::$errors = $errors;
				// Let the form re-render with errors
				$_POST['trece_wdeu_step'] = 1;
			} else {
				// Step 1 valid (ownership verified above) → build the review
				// payload server-side and mint a single-use token. render()
				// only ever displays a token minted here, so the order data is
				// never disclosed to an unauthenticated request.
				$data = [
					'customer_name'       => sanitize_text_field( $_POST['customer_name'] ?? '' ),
					'customer_email'      => sanitize_email( $_POST['customer_email'] ?? '' ),
					'order_number'        => sanitize_text_field( $_POST['order_number'] ?? '' ),
					'order_date'          => sanitize_text_field( $_POST['order_date'] ?? '' ),
					'scope'               => sanitize_text_field( $_POST['scope'] ?? 'full' ),
					'products'            => sanitize_textarea_field( $_POST['products'] ?? '' ),
					'unverified'          => $unverified,
					'deadline_flag'       => $deadline_flag,
					'consumer_declared'   => ! empty( $_POST['consumer_declaration'] ),
				];

				// WooCommerce: replace free-text products with the order's
				// actual lines, reusing the order validated above.
				if ( $is_wc && ! empty( $data['order_number'] ) && ! empty( $order ) ) {
					$classified             = Trece_WDEU_WC_Product::classify_order_items( $order );
					$data['products']       = $classified['withdrawable'];
					$data['excluded_items'] = $classified['excluded'];
					$data['scope']          = empty( $classified['excluded'] ) ? 'full' : 'partial';
				}

				$token = wp_generate_password( 32, false );
				set_transient( 'trece_wdeu_token_' . $token, $data, 15 * MINUTE_IN_SECONDS );
				self::$pending_token = $token;

				// Advance to the review step on render.
				$_POST['trece_wdeu_step'] = 2;
			}

		} elseif ( $step === 2 ) {
			if ( ! isset( $_POST['trece_wdeu_nonce'] ) || ! wp_verify_nonce( $_POST['trece_wdeu_nonce'], 'trece_wdeu_step2' ) ) {
				return;
			}

			$token = sanitize_text_field( $_POST['trece_wdeu_token'] ?? '' );
			$data  = get_transient( 'trece_wdeu_token_' . $token );

			if ( ! $data ) {
				wp_die( __( 'Session expired. Please try again.', 'trece-euwd-compliance' ) );
			}

			delete_transient( 'trece_wdeu_token_' . $token );

			// Defence in depth: re-assert email-vs-order ownership before
			// creating anything, so a leaked or replayed token cannot be used
			// against an order it does not match. Resolve the order once and
			// reuse it for $wc_order_id below.
			//
			// Unverified requests skip this: they never matched an order in the
			// first place and are deliberately stored unlinked for manual review.
			$order = ( ! empty( $data['unverified'] ) || ! Trece_WDEU_Plugin::instance()->is_woocommerce_active() )
				? null
				: self::resolve_order( $data['order_number'] ?? '' );

			if ( $order && strtolower( $order->get_billing_email() ) !== strtolower( $data['customer_email'] ?? '' ) ) {
				wp_die( __( 'This withdrawal request could not be verified.', 'trece-euwd-compliance' ) );
			}

			// If the order's lines were classified (structured products array),
			// honour the customer's per-line selection from the review step.
			// The selection is intersected with the withdrawable lines stored in
			// the token so an excluded item can never be smuggled back in.
			if ( isset( $data['products'] ) && is_array( $data['products'] ) ) {
				$withdrawable = $data['products']; // Full set of eligible lines from the token.
				$excluded     = isset( $data['excluded_items'] ) && is_array( $data['excluded_items'] ) ? $data['excluded_items'] : array();

				$selected = isset( $_POST['withdraw_items'] ) && is_array( $_POST['withdraw_items'] )
					? array_map( 'sanitize_text_field', wp_unslash( $_POST['withdraw_items'] ) )
					: array();

				// Intersect with eligible lines so excluded items can't be added.
				// No selection posted → withdraw all eligible lines.
				$data['products'] = empty( $selected )
					? $withdrawable
					: array_values( array_intersect( $withdrawable, $selected ) );

				// Full only when nothing is excluded and every eligible line is withdrawn.
				$data['scope'] = ( empty( $excluded ) && count( $data['products'] ) === count( $withdrawable ) )
					? 'full'
					: 'partial';
			}

			// Linked WooCommerce order (resolved above for the ownership re-check).
			$wc_order_id = $order ? $order->get_id() : 0;

			$submitted_at = current_time( 'mysql', true );
			
			$data['ip_address']   = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' );
			$data['user_agent']   = sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' );
			$data['submitted_at'] = $submitted_at;
			$data['status']       = 'pending';
			$data['wc_order_id']  = $wc_order_id;

			$post_id = Trece_WDEU_CPT::create_withdrawal( $data );

			if ( $post_id && ! is_wp_error( $post_id ) ) {

				// Single source of truth: the hash stored by create_withdrawal(),
				// so the code the customer sees always matches the one on file.
				$hash = get_post_meta( $post_id, '_trece_wdeu_receipt_hash', true );
				Trece_WDEU_Email_Service::send_receipt_email( $post_id );
				Trece_WDEU_Email_Service::send_admin_notification( $post_id );

				// Security plugins that lock down /wp-admin/ can strip the referer
				// before the submission is dispatched; without the fallback the
				// customer lands on the site home instead of the success screen.
				$return_to = wp_get_referer();

				if ( ! $return_to ) {
					$return_to = Trece_WDEU_Plugin::get_page_url();
				}

				$redirect_url = add_query_arg( [
					'success' => 1,
					'id'      => $post_id,
					'hash'    => $hash,
				], $return_to );

				wp_safe_redirect( $redirect_url );
				exit;
			}
		}
	}
}
