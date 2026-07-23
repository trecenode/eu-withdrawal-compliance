<?php
/**
 * Annex I.B model withdrawal form.
 *
 * Renders the model form from Annex I.B of Directive 2011/83/EU below the
 * public withdrawal form, plus a standalone printable view on the same URL.
 * Providing the model is a pre-contractual information duty under Art. 6(1)(h);
 * the online function added by Directive 2023/2673 complements it rather than
 * replacing it.
 *
 * @package Trece_Withdrawal_EU
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Trece_WDEU_Annex_Form {

    public static function init() {
        add_action('template_redirect', [__CLASS__, 'handle_print_view']);
    }

    private static function get_trader_data() {
        $settings = Trece_WDEU_Plugin::instance()->get_settings();
        return apply_filters('trece_wdeu_annex_trader_data', [
            'name' => $settings['trader_name'] ?? '',
            'address' => $settings['trader_address'] ?? '',
            'email' => $settings['trader_email'] ?? '',
            'phone' => $settings['trader_phone'] ?? '',
            'fax' => $settings['trader_fax'] ?? ''
        ]);
    }

    /**
     * Whether the Annex I.B block is offered at all.
     *
     * @return bool
     */
    public static function is_enabled() {
        $settings = Trece_WDEU_Plugin::instance()->get_settings();

        return ! empty($settings['annex_enabled']);
    }

    /**
     * Render the standalone printable document.
     *
     * Answers only on the configured withdrawal page. Responding on every URL
     * that happens to carry `?print=annex` would turn the whole site into
     * printable-annex duplicates — thin pages a crawler could index, since this
     * view replaces the theme's output and never emits the usual head tags.
     *
     * @return void
     */
    public static function handle_print_view() {
        if (!isset($_GET['print']) || 'annex' !== $_GET['print']) {
            return;
        }

        if (!self::is_enabled()) {
            return;
        }

        $page_id = Trece_WDEU_Plugin::get_page_id();

        if (!$page_id || get_queried_object_id() !== $page_id) {
            return;
        }

        $trader = self::get_trader_data();
        $title  = __('Model withdrawal form (Annex I.B)', 'trece-euwd-compliance');

        $suffix = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) ? '' : '.min';

        wp_register_style(
            'trece-wdeu-annex-print',
            TRECE_WDEU_URL . 'assets/css/annex-print' . $suffix . '.css',
            [],
            TRECE_WDEU_VERSION
        );

        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        ?><!doctype html>
<html lang="<?php echo esc_attr(get_bloginfo('language')); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?php echo esc_html($title); ?></title>
    <?php // wp_head() never runs on this view, so the stylesheet is printed by hand. ?>
    <?php wp_print_styles(['trece-wdeu-annex-print']); ?>
</head>
<body>
    <div class="trece-wdeu-annex-toolbar">
        <a href="<?php echo esc_url(get_permalink($page_id)); ?>" rel="noopener nofollow">
            &larr; <?php esc_html_e('Back to the withdrawal page', 'trece-euwd-compliance'); ?>
        </a>
        <?php // Opening the print dialog is the visitor's call, not ours. ?>
        <button type="button" onclick="window.print()">
            <?php esc_html_e('Print / Save as PDF', 'trece-euwd-compliance'); ?>
        </button>
    </div>

    <div class="trece-wdeu-annex-document">
        <?php include TRECE_WDEU_PATH . 'templates/annex-form.php'; ?>
    </div>
</body>
</html>
        <?php
        exit;
    }

    public static function render() {
        if (!self::is_enabled()) {
            return '';
        }

        $trader = self::get_trader_data();

        ob_start();
        echo '<details class="trece-wdeu-annex">';
        echo '<summary>' . esc_html__('Model withdrawal form', 'trece-euwd-compliance') . '</summary>';
        echo '<div class="trece-wdeu-annex-content">';
        include TRECE_WDEU_PATH . 'templates/annex-form.php';

        // Built from the withdrawal page, not from the current URL: the form can
        // be embedded anywhere via shortcode, and the print view only answers on
        // the configured page.
        $print_url = add_query_arg('print', 'annex', Trece_WDEU_Plugin::get_page_url());

        echo '<p><br><a href="'.esc_url($print_url).'" target="_blank" rel="noopener nofollow" class="trece-wdeu-btn trece-wdeu-btn-secondary">' . esc_html__('Print Form', 'trece-euwd-compliance') . '</a></p>';
        echo '</div></details>';
        return ob_get_clean();
    }
}
