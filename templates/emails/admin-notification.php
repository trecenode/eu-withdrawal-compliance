<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php esc_html_e('Hello,', 'trece-euwd-compliance'); ?>

<?php /* translators: 1: request ID, 2: site name. */ ?>
<?php printf(esc_html__('A new withdrawal request (#%1$d) has been submitted on %2$s.', 'trece-euwd-compliance'), $withdrawal['id'], $site_name); ?>

<?php esc_html_e('Customer details:', 'trece-euwd-compliance'); ?>

- <?php esc_html_e('Name', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['customer_name']); ?>

- <?php esc_html_e('Email', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['customer_email']); ?>


<?php esc_html_e('Order details:', 'trece-euwd-compliance'); ?>

- <?php esc_html_e('Order number', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['order_number'] ?? 'N/A'); ?>

- <?php esc_html_e('Scope', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['scope']); ?>


<?php if (!empty($flags)) : ?>
<?php esc_html_e('Needs review:', 'trece-euwd-compliance'); ?>

<?php foreach ($flags as $flag) : ?>
- <?php echo esc_html($flag); ?>

<?php endforeach; ?>

<?php endif; ?>
<?php esc_html_e('You can review and process this request in the WordPress admin:', 'trece-euwd-compliance'); ?>

<?php echo esc_url($admin_url); ?>
