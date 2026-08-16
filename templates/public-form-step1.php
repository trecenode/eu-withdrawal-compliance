<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<?php $trece_wdeu_intro = Trece_WDEU_Public_Form::get_form_intro(); ?>
<?php if ( '' !== $trece_wdeu_intro ) : ?>
    <div class="trece-wdeu-form-intro">
        <?php echo wpautop( esc_html( $trece_wdeu_intro ) ); ?>
    </div>
<?php endif; ?>

<form method="post" action="" class="trece-wdeu-form trece-wdeu-step1">
    <input type="hidden" name="trece_wdeu_action" value="submit_withdrawal">
    <input type="hidden" name="trece_wdeu_step" value="1">
    <?php wp_nonce_field( 'trece_wdeu_step1', 'trece_wdeu_nonce' ); ?>
    
    <!-- Honeypot -->
    <div class="trece-wdeu-honeypot" style="display:none !important;">
        <label for="trece_wdeu_website">Website</label>
        <input type="text" id="trece_wdeu_website" name="trece_wdeu_website" value="">
    </div>

    <?php if ( ! empty( $errors ) ) : ?>
        <div class="trece-wdeu-error-message">
            <ul>
                <?php foreach ( $errors as $error ) : ?>
                    <li><?php echo esc_html( $error ); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="trece-wdeu-field trece-wdeu-field-required">
        <label for="customer_name"><?php esc_html_e( 'Full name', 'trece-euwd-compliance' ); ?></label>
        <input type="text" id="customer_name" name="customer_name" value="<?php echo esc_attr( $_POST['customer_name'] ?? '' ); ?>" aria-describedby="customer_name_desc" required>
        <p class="trece-wdeu-field-desc" id="customer_name_desc"><?php esc_html_e( 'As it appears on the order.', 'trece-euwd-compliance' ); ?></p>
    </div>

    <div class="trece-wdeu-field trece-wdeu-field-required">
        <label for="customer_email"><?php esc_html_e( 'Email address', 'trece-euwd-compliance' ); ?></label>
        <input type="email" id="customer_email" name="customer_email" value="<?php echo esc_attr( $_POST['customer_email'] ?? '' ); ?>" aria-describedby="customer_email_desc" required>
        <p class="trece-wdeu-field-desc" id="customer_email_desc"><?php esc_html_e( 'Use the same address you placed the order with, so we can match the request to it.', 'trece-euwd-compliance' ); ?></p>
    </div>

    <?php if ( $is_woocommerce ) : ?>
        <div class="trece-wdeu-field trece-wdeu-field-required">
            <label for="order_number"><?php esc_html_e( 'Order number', 'trece-euwd-compliance' ); ?></label>
            <input type="text" id="order_number" name="order_number" value="<?php echo esc_attr( $_POST['order_number'] ?? $prefill_order ); ?>" aria-describedby="order_number_desc" required>
            <p class="trece-wdeu-field-desc" id="order_number_desc"><?php esc_html_e( 'The reference printed on your order confirmation email.', 'trece-euwd-compliance' ); ?></p>
        </div>
    <?php endif; ?>

    <div class="trece-wdeu-field trece-wdeu-field-required">
        <label for="order_date"><?php esc_html_e( 'Order date', 'trece-euwd-compliance' ); ?></label>
        <input type="date" id="order_date" name="order_date" value="<?php echo esc_attr( $_POST['order_date'] ?? '' ); ?>" aria-describedby="order_date_desc" required>
        <p class="trece-wdeu-field-desc" id="order_date_desc"><?php esc_html_e( 'The day you placed the order, not the day you received it.', 'trece-euwd-compliance' ); ?></p>
    </div>

    <fieldset class="trece-wdeu-field" aria-describedby="scope_desc">
        <legend><?php esc_html_e( 'Scope', 'trece-euwd-compliance' ); ?></legend>
        <div class="trece-wdeu-radio-group">
            <label>
                <input type="radio" name="scope" value="full" <?php checked( $_POST['scope'] ?? 'full', 'full' ); ?>>
                <?php esc_html_e( 'Full order', 'trece-euwd-compliance' ); ?>
            </label>
            <label>
                <input type="radio" name="scope" value="partial" <?php checked( $_POST['scope'] ?? '', 'partial' ); ?>>
                <?php esc_html_e( 'Partial order', 'trece-euwd-compliance' ); ?>
            </label>
        </div>
        <p class="trece-wdeu-field-desc" id="scope_desc"><?php esc_html_e( 'Choose "Partial order" to withdraw from only some of the items.', 'trece-euwd-compliance' ); ?></p>
    </fieldset>

    <?php
    // Two layers, because the stylesheet is only enqueued on the withdrawal page
    // and on product pages: `hidden` is the server-rendered state, correct on its
    // own wherever the shortcode is embedded without the CSS, and the :has() rule
    // in public-form.css takes over live when the stylesheet is present.
    $trece_wdeu_partial = isset( $_POST['scope'] ) && 'partial' === $_POST['scope'];
    ?>
    <div class="trece-wdeu-field" id="trece_wdeu_products_wrapper" <?php echo $trece_wdeu_partial ? '' : 'hidden'; ?>>
        <label for="products"><?php esc_html_e( 'Products affected', 'trece-euwd-compliance' ); ?></label>
        <textarea id="products" name="products" rows="3" aria-describedby="products_desc"><?php echo esc_textarea( $_POST['products'] ?? '' ); ?></textarea>
        <p class="trece-wdeu-field-desc" id="products_desc"><?php esc_html_e( 'One item per line. On orders we can match, you will pick the exact items on the next screen.', 'trece-euwd-compliance' ); ?></p>
    </div>

    <?php if ( ! empty( $show_consumer_check ) ) : ?>
        <div class="trece-wdeu-checkbox trece-wdeu-field-required">
            <input type="checkbox" id="consumer_declaration" name="consumer_declaration" value="1" required>
            <label for="consumer_declaration">
                <?php echo esc_html( Trece_WDEU_Public_Form::get_consumer_check_text() ); ?>
            </label>
        </div>
    <?php endif; ?>

    <div class="trece-wdeu-checkbox trece-wdeu-field-required">
        <input type="checkbox" id="privacy_policy" name="privacy_policy" value="1" required>
        <label for="privacy_policy">
            <?php esc_html_e( 'I accept the privacy policy', 'trece-euwd-compliance' ); ?>
        </label>
    </div>

    <?php
    /**
     * Fires inside the public form, just before the submit button.
     *
     * Insertion point for a captcha widget or an extra declaration; pair it
     * with the `trece_wdeu_validation_errors` filter to enforce it.
     *
     * @since 1.8.0
     */
    do_action( 'trece_wdeu_form_before_submit' );
    ?>

    <button type="submit" class="trece-wdeu-btn trece-wdeu-btn-primary">
        <?php esc_html_e( 'Continue to review', 'trece-euwd-compliance' ); ?>
    </button>
</form>

<?php
/**
 * Fires after the public withdrawal form, before the Annex I.B block.
 *
 * @since 1.8.0
 */
do_action( 'trece_wdeu_after_form' );
