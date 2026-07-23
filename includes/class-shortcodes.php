<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Trece_WDEU_Shortcodes {
    public static function init() {
        add_shortcode('trece_withdrawal_link', [__CLASS__, 'render_link']);
        add_shortcode('trece_withdrawal_excluded_notice', [__CLASS__, 'render_excluded_notice']);
    }

    public static function render_link($atts) {
        $url = Trece_WDEU_Plugin::get_page_url();

        if ('' === $url) return '';

        $text = apply_filters('trece_wdeu_link_text', __('Right of Withdrawal', 'trece-euwd-compliance'));

        return sprintf(
            '<a href="%s" rel="noopener nofollow" class="trece-wdeu-link">%s</a>',
            esc_url($url),
            esc_html($text)
        );
    }

    /**
     * Render the Article 16 exclusion notice for a product.
     *
     * Page builders (Divi, Elementor, Bricks, ShopLentor) render their own
     * single-product template and never fire
     * `woocommerce_single_product_summary`, where the notice is normally
     * injected — drop this shortcode into the layout instead. With no
     * attributes it resolves the product being viewed.
     *
     * @param array $atts Shortcode attributes: `id` to target a specific product.
     *
     * @return string
     */
    public static function render_excluded_notice($atts) {
        if (!class_exists('Trece_WDEU_WC_Product')) return '';

        $atts = shortcode_atts(['id' => 0], (array) $atts, 'trece_withdrawal_excluded_notice');

        $product_id = absint($atts['id']) ?: absint(get_the_ID());

        if (!$product_id) return '';

        ob_start();
        Trece_WDEU_WC_Product::render_excluded_notice($product_id);
        return ob_get_clean();
    }
}
