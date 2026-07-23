<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Trece_WDEU_GDPR {
    public static function init() {
        add_filter('wp_privacy_personal_data_exporters', [__CLASS__, 'register_exporter']);
        add_filter('wp_privacy_personal_data_erasers', [__CLASS__, 'register_eraser']);
        add_action('admin_init', [__CLASS__, 'add_privacy_policy_content']);
    }

    public static function register_exporter($exporters) {
        $exporters['trece_wdeu'] = [
            'exporter_friendly_name' => __('Withdrawal Requests', 'trece-euwd-compliance'),
            'callback' => [__CLASS__, 'exporter_callback'],
        ];
        return $exporters;
    }

    public static function register_eraser($erasers) {
        $erasers['trece_wdeu'] = [
            'eraser_friendly_name' => __('Withdrawal Requests', 'trece-euwd-compliance'),
            'callback' => [__CLASS__, 'eraser_callback'],
        ];
        return $erasers;
    }

    /**
     * Export every personal field stored with a withdrawal request.
     *
     * A subject access request has to return everything held about the person,
     * so this mirrors the meta the plugin actually writes — including the IP,
     * user agent and receipt hash kept as durable-medium proof. Exporting a
     * subset would under-answer the request.
     */
    public static function exporter_callback($email_address, $page = 1) {
        $export_items = [];
        // get_withdrawals_by_email() returns an array of post IDs.
        $ids = Trece_WDEU_CPT::get_withdrawals_by_email($email_address);

        foreach ($ids as $id) {
            $w = Trece_WDEU_CPT::get_withdrawal($id);
            if (!$w) {
                continue;
            }

            $fields = [
                'id'                => __('Request ID', 'trece-euwd-compliance'),
                'customer_name'     => __('Customer name', 'trece-euwd-compliance'),
                'customer_email'    => __('Customer email', 'trece-euwd-compliance'),
                'order_number'      => __('Order reference', 'trece-euwd-compliance'),
                'order_date'        => __('Order date', 'trece-euwd-compliance'),
                'scope'             => __('Scope', 'trece-euwd-compliance'),
                'products'          => __('Products withdrawn', 'trece-euwd-compliance'),
                'excluded_items'    => __('Items excluded from withdrawal', 'trece-euwd-compliance'),
                'consumer_declared' => __('Declared purchase as a consumer', 'trece-euwd-compliance'),
                'status'            => __('Status', 'trece-euwd-compliance'),
                'submitted_at'      => __('Submitted at (UTC)', 'trece-euwd-compliance'),
                'resolved_at'       => __('Resolved at (UTC)', 'trece-euwd-compliance'),
                'ip_address'        => __('IP address', 'trece-euwd-compliance'),
                'user_agent'        => __('Browser user agent', 'trece-euwd-compliance'),
                'receipt_hash'      => __('Receipt hash (SHA-256)', 'trece-euwd-compliance'),
            ];

            $data = [];

            foreach ($fields as $key => $label) {
                $value = isset($w[$key]) ? $w[$key] : '';

                if (is_array($value)) {
                    $value = implode(', ', $value);
                }

                if ('consumer_declared' === $key) {
                    // Only meaningful when the declaration was actually shown.
                    if (!$value) {
                        continue;
                    }
                    $value = __('Yes', 'trece-euwd-compliance');
                }

                if ('' === $value || null === $value) {
                    continue;
                }

                $data[] = ['name' => $label, 'value' => $value];
            }

            $export_items[] = [
                'group_id' => 'trece_wdeu',
                'group_label' => __('Withdrawal Requests', 'trece-euwd-compliance'),
                'item_id' => 'withdrawal-' . $id,
                'data' => $data,
            ];
        }

        return [
            'data' => $export_items,
            'done' => true,
        ];
    }

    public static function eraser_callback($email_address, $page = 1) {
        $ids = Trece_WDEU_CPT::get_withdrawals_by_email($email_address);
        $items_removed = false;
        $items_retained = false;
        $messages = [];

        foreach ($ids as $id) {
            update_post_meta($id, '_trece_wdeu_customer_name', 'Anonymized');
            update_post_meta($id, '_trece_wdeu_customer_email', 'deleted@anonymized.invalid');
            update_post_meta($id, '_trece_wdeu_ip_address', '');
            update_post_meta($id, '_trece_wdeu_user_agent', '');

            // Redact IP addresses captured in the activity log.
            $logs = Trece_WDEU_CPT::get_logs($id);
            if (!empty($logs)) {
                foreach ($logs as &$log) {
                    if (!empty($log['payload']['ip'])) {
                        $log['payload']['ip'] = '[erased]';
                    }
                }
                unset($log);
                update_post_meta($id, '_trece_wdeu_logs', $logs);
            }

            $items_removed = true;
        }

        if ($items_removed) {
            // The request itself is kept: it is the record of a withdrawal the
            // trader must be able to evidence. Only the identifying fields are
            // cleared, and WordPress is told so rather than reporting a clean
            // deletion that did not happen.
            $items_retained = true;
            $messages[]     = __('The withdrawal requests themselves are kept as a record of the exercised right, with the name, email address, IP address and user agent removed.', 'trece-euwd-compliance');
        }

        return [
            'items_removed' => $items_removed,
            'items_retained' => $items_retained,
            'messages' => $messages,
            'done' => true,
        ];
    }

    public static function add_privacy_policy_content() {
        if (!function_exists('wp_add_privacy_policy_content')) return;

        $content = '<p>' . __('When you request a withdrawal, we store your name, email address, order details, IP address, and browser user agent. This data is kept as durable proof of your request to comply with consumer protection laws (Directive 2023/2673).', 'trece-euwd-compliance') . '</p>';
        wp_add_privacy_policy_content(__('Withdrawal Requests', 'trece-euwd-compliance'), $content);
    }
}
