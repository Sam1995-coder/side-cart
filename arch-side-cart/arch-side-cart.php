<?php
/**
 * Plugin Name: Arch Side Cart
 * Plugin URI:  https://example.com/arch-side-cart
 * Description: A feature-rich WooCommerce side cart drawer with free shipping progress, bundle discounts, COA badges, bundle upsell prompts, rewards (Lazarus Pass), and secure checkout.
 * Version:     1.0.0
 * Author:      Arch
 * License:     GPL-2.0+
 * Text Domain: arch-side-cart
 * WC requires at least: 6.0
 * WC tested up to: 8.5
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'ARCH_SIDE_CART_VERSION', '1.0.0' );
define( 'ARCH_SIDE_CART_PATH', plugin_dir_path( __FILE__ ) );
define( 'ARCH_SIDE_CART_URL',  plugin_dir_url( __FILE__ ) );

// Check WooCommerce is active
add_action( 'plugins_loaded', 'arch_side_cart_init' );
function arch_side_cart_init() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-error"><p><strong>Arch Side Cart</strong> requires WooCommerce to be installed and active.</p></div>';
        });
        return;
    }

    require_once ARCH_SIDE_CART_PATH . 'includes/settings.php';
    require_once ARCH_SIDE_CART_PATH . 'includes/cart-functions.php';
    require_once ARCH_SIDE_CART_PATH . 'includes/ajax.php';
    require_once ARCH_SIDE_CART_PATH . 'includes/hooks.php';
	require_once ARCH_SIDE_CART_PATH . 'includes/shortcode.php';

    // Prevent WooCommerce from redirecting to cart page after add-to-cart
    add_filter( 'woocommerce_add_to_cart_redirect',      '__return_false' );
    add_filter( 'woocommerce_cart_redirect_after_add',   '__return_false' );
}
