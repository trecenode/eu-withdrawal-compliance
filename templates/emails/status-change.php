<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php esc_html_e('Hello,', 'trece-euwd-compliance'); ?>

<?php /* translators: %d: request ID. */ ?>
<?php printf(esc_html__('The status of your withdrawal request (#%d) has been updated.', 'trece-euwd-compliance'), $withdrawal['id']); ?>


<?php esc_html_e('New status:', 'trece-euwd-compliance'); ?> <?php echo esc_html(strtoupper($new_status)); ?>


<?php if (!empty($custom_text)) : ?>
<?php echo esc_html($custom_text); ?>
<?php endif; ?>


<?php if (!empty($comment)) : ?>
<?php esc_html_e('Message from the shop:', 'trece-euwd-compliance'); ?>

<?php echo esc_html($comment); ?>

<?php endif; ?>

<?php esc_html_e('Thank you,', 'trece-euwd-compliance'); ?>

<?php echo esc_html($site_name); ?>
