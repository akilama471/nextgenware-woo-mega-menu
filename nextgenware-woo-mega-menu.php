<?php

/** 
 * Plugin Name: NextGenWare Woo Mega Menu
 * Plugin URI: nextgenware.lk/wordpress/plugins/woo-mega-menu
 * Description: Display WooCommerce categories & products on hover (Mega Menu)
 * Author: NextGenWare
 * Author URI: nextgenware.lk
 * Text Domain: nextgenware-woo-mega-menu
 * Domain Path: /languages
 * WC requires at least: 7.6
 * WC tested up to: 10.2.0
 * Requires at least: 6.0
 * Requires PHP: 7.3
 * Version: 1.1.0
 * Requires Plugins: woocommerce
 *
 */

if (! defined('ABSPATH')) exit;

define('WMM_PATH', plugin_dir_path(__FILE__));

add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
});

include WMM_PATH . 'includes/menu.php';

// CSS + JS
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('wmm-style', plugin_dir_url(__FILE__) . 'assets/style.css', array(), '2.3');
    wp_enqueue_script('wmm-script', plugin_dir_url(__FILE__) . 'assets/script.js', array('jquery'), '2.3', true);

    wp_localize_script('wmm-script', 'wmm_ajax_obj', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('wmm_add_to_cart_nonce'),
        'checkout_url'  => wc_get_checkout_url(),
        'cart_url'      => wc_get_cart_url(),
    ));

    // Debug: Log the localized script data
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('WMM Localized script data: ' . print_r(array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wmm_add_to_cart_nonce')
        ), true));
    }
});
