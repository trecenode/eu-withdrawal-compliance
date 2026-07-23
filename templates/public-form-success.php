<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="trece-wdeu-success">
    <h3><?php esc_html_e( 'Your withdrawal request has been submitted successfully.', 'trece-euwd-compliance' ); ?></h3>
    <?php /* translators: %d: request ID. */ ?>
    <p><?php printf( esc_html__( 'Your request reference number is #%d.', 'trece-euwd-compliance' ), $withdrawal_id ); ?></p>
    
    <div style="margin: 1.5rem 0;">
        <strong><?php esc_html_e( 'Receipt hash (SHA-256):', 'trece-euwd-compliance' ); ?></strong><br>
        <div class="trece-wdeu-hash"><?php echo esc_html( $hash ); ?></div>
        <small><?php esc_html_e( 'This cryptographic hash ensures the integrity of your request. A confirmation has been sent to your email address.', 'trece-euwd-compliance' ); ?></small>
    </div>

    <p><?php esc_html_e( 'We will process your request and issue the refund within 14 days of confirmation.', 'trece-euwd-compliance' ); ?></p>
</div>
