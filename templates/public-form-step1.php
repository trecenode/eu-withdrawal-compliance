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
        <input type="text" id="customer_name" name="customer_name" value="<?php echo esc_attr( $_POST['customer_name'] ?? '' ); ?>" required>
    </div>

    <div class="trece-wdeu-field trece-wdeu-field-required">
        <label for="customer_email"><?php esc_html_e( 'Email address', 'trece-euwd-compliance' ); ?></label>
        <input type="email" id="customer_email" name="customer_email" value="<?php echo esc_attr( $_POST['customer_email'] ?? '' ); ?>" required>
    </div>

    <?php if ( $is_woocommerce ) : ?>
        <div class="trece-wdeu-field trece-wdeu-field-required">
            <label for="order_number"><?php esc_html_e( 'Order number', 'trece-euwd-compliance' ); ?></label>
            <input type="text" id="order_number" name="order_number" value="<?php echo esc_attr( $_POST['order_number'] ?? $prefill_order ); ?>" required>
        </div>
    <?php endif; ?>

    <div class="trece-wdeu-field trece-wdeu-field-required">
        <label for="order_date"><?php esc_html_e( 'Order date', 'trece-euwd-compliance' ); ?></label>
        <input type="date" id="order_date" name="order_date" value="<?php echo esc_attr( $_POST['order_date'] ?? '' ); ?>" required>
    </div>

    <div class="trece-wdeu-field">
        <label><?php esc_html_e( 'Scope', 'trece-euwd-compliance' ); ?></label>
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
    </div>

    <div class="trece-wdeu-field" id="trece_wdeu_products_wrapper" style="<?php echo (isset($_POST['scope']) && $_POST['scope'] === 'partial') ? '' : 'display:none;'; ?>">
        <label for="products"><?php esc_html_e( 'Products affected', 'trece-euwd-compliance' ); ?></label>
        <textarea id="products" name="products" rows="3"><?php echo esc_textarea( $_POST['products'] ?? '' ); ?></textarea>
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

    <button type="submit" class="trece-wdeu-btn trece-wdeu-btn-primary">
        <?php esc_html_e( 'Continue to review', 'trece-euwd-compliance' ); ?>
    </button>
</form>
