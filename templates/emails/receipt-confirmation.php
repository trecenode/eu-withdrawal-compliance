<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php esc_html_e('Hello,', 'trece-euwd-compliance'); ?>

<?php /* translators: %s: site name. */ ?>
<?php printf(esc_html__('We have received your request to withdraw from the contract with %s.', 'trece-euwd-compliance'), $site_name); ?>

<?php esc_html_e('Below is the complete content of your declaration:', 'trece-euwd-compliance'); ?>

------------------------------------------------------
<?php esc_html_e('Full name', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['customer_name']); ?>

<?php esc_html_e('Email address', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['customer_email']); ?>

<?php if (!empty($withdrawal['order_number'])) : ?>
<?php esc_html_e('Order number', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['order_number']); ?>
<?php endif; ?>

<?php esc_html_e('Order date', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['order_date']); ?>

<?php esc_html_e('Scope', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['scope']); ?>

<?php if ($withdrawal['scope'] === 'partial' && !empty($withdrawal['products'])) : ?>
<?php esc_html_e('Products affected', 'trece-euwd-compliance'); ?>:
<?php echo esc_html(is_array($withdrawal['products']) ? implode(', ', $withdrawal['products']) : $withdrawal['products']); ?>
<?php endif; ?>
<?php if (!empty($withdrawal['excluded_items'])) : ?>
<?php esc_html_e('Excluded from withdrawal (Art. 16)', 'trece-euwd-compliance'); ?>:
<?php echo esc_html(is_array($withdrawal['excluded_items']) ? implode(', ', $withdrawal['excluded_items']) : $withdrawal['excluded_items']); ?>
<?php endif; ?>

------------------------------------------------------

<?php esc_html_e('Date and time of submission (UTC)', 'trece-euwd-compliance'); ?>: <?php echo esc_html($withdrawal['submitted_at']); ?>

<?php esc_html_e('Receipt hash (SHA-256)', 'trece-euwd-compliance'); ?>:
<?php echo esc_html($hash); ?>


<?php esc_html_e('This cryptographic hash is provided as a durable medium proof of your request. It can be recomputed from the exact data fields submitted if a dispute arises.', 'trece-euwd-compliance'); ?>


<?php esc_html_e('We will process your request shortly. You will be notified when the status changes.', 'trece-euwd-compliance'); ?>

<?php esc_html_e('Thank you,', 'trece-euwd-compliance'); ?>

<?php echo esc_html($site_name); ?>
