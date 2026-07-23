<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Trece_WDEU_Email_Service {

    /**
     * Build the common mail headers, including the configured sender.
     *
     * Both values are stripped of CR/LF: they land in a mail header, and the
     * settings screen is not the only way an option can end up populated.
     *
     * @param array $extra Additional header lines.
     *
     * @return string[]
     */
    private static function get_headers($extra = []) {
        $settings = Trece_WDEU_Plugin::instance()->get_settings();

        $from_name    = str_replace(["\r", "\n"], '', (string) $settings['email_from_name']);
        $from_address = sanitize_email((string) $settings['email_from_address']);

        $headers = $extra;

        if ($from_address && is_email($from_address)) {
            $headers[] = $from_name
                ? sprintf('From: %s <%s>', $from_name, $from_address)
                : 'From: ' . $from_address;
        }

        return $headers;
    }

    /**
     * Notification recipients, from the comma-separated setting.
     *
     * @return string[]
     */
    private static function get_admin_recipients() {
        $settings = Trece_WDEU_Plugin::instance()->get_settings();

        $recipients = array_filter(
            array_map('sanitize_email', array_map('trim', explode(',', (string) $settings['admin_email']))),
            'is_email'
        );

        return !empty($recipients) ? $recipients : [get_option('admin_email')];
    }

    public static function send_receipt_email($withdrawal_id) {
        $withdrawal = Trece_WDEU_CPT::get_withdrawal($withdrawal_id);
        if (!$withdrawal) return;

        $site_name = get_bloginfo('name');
        $hash = $withdrawal['receipt_hash'];
        $to = $withdrawal['customer_email'];

        /* translators: %s: site name. */
        $subject = sprintf(__('Withdrawal confirmation — %s', 'trece-euwd-compliance'), $site_name);

        ob_start();
        include TRECE_WDEU_PATH . 'templates/emails/receipt-confirmation.php';
        $message = ob_get_clean();

        $message = apply_filters('trece_wdeu_receipt_email_content', $message, $withdrawal, $hash);

        $sent = wp_mail($to, $subject, $message, self::get_headers());

        // Record whether the acknowledgement was accepted for delivery: it is
        // the Art. 11a(4) durable-medium receipt, so the burden of proof sits
        // with the trader.
        update_post_meta($withdrawal_id, '_trece_wdeu_email_sent', $sent ? 1 : 0);
        update_post_meta($withdrawal_id, '_trece_wdeu_email_sent_at', current_time('mysql', true));
    }

    public static function send_admin_notification($withdrawal_id) {
        $withdrawal = Trece_WDEU_CPT::get_withdrawal($withdrawal_id);
        if (!$withdrawal) return;

        $site_name = get_bloginfo('name');
        /* translators: 1: request ID, 2: site name. */
        $subject = sprintf(__('New withdrawal request #%1$d — %2$s', 'trece-euwd-compliance'), $withdrawal_id, $site_name);

        $reply_to = str_replace(["\r", "\n"], '', $withdrawal['customer_email']);
        $headers = self::get_headers(['Reply-To: ' . $reply_to]);

        $admin_url = admin_url('admin.php?page=trece-euwd-compliance&action=view&id=' . $withdrawal_id);

        // Review flags surfaced up front, so the merchant sees them without
        // opening the request. None of them rejects anything on its own.
        $flags = [];

        if (!empty($withdrawal['unverified'])) {
            $flags[] = __('UNVERIFIED: the order number and email did not match any order. Check it against your records.', 'trece-euwd-compliance');
        }

        if (!empty($withdrawal['deadline_flag'])) {
            $flags[] = __('PAST DEADLINE (advisory): submitted after the approximate 14-day window. The period runs from delivery, so verify the real delivery date before deciding.', 'trece-euwd-compliance');
        }

        if (!empty($withdrawal['excluded_items'])) {
            $flags[] = __('This order contains items excluded from the right of withdrawal under Article 16. A partial withdrawal over the remaining items can still be valid.', 'trece-euwd-compliance');
        }

        ob_start();
        include TRECE_WDEU_PATH . 'templates/emails/admin-notification.php';
        $message = ob_get_clean();

        wp_mail(self::get_admin_recipients(), $subject, $message, $headers);
    }

    public static function send_status_change($withdrawal_id, $new_status, $comment = '') {
        $withdrawal = Trece_WDEU_CPT::get_withdrawal($withdrawal_id);
        if (!$withdrawal) return;

        $settings  = Trece_WDEU_Plugin::instance()->get_settings();
        $site_name = get_bloginfo('name');
        $to = $withdrawal['customer_email'];
        /* translators: 1: request ID, 2: site name. */
        $subject = sprintf(__('Update on your withdrawal request #%1$d — %2$s', 'trece-euwd-compliance'), $withdrawal_id, $site_name);

        // Merchant-authored body for this transition; empty falls back to the
        // bundled default in the template.
        $custom_text = trim((string) ($settings['email_text_' . $new_status] ?? ''));

        ob_start();
        include TRECE_WDEU_PATH . 'templates/emails/status-change.php';
        $message = ob_get_clean();

        wp_mail($to, $subject, $message, self::get_headers());
    }

}
