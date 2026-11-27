<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Shared security check.
 */
function arch_ajax_verify() {
    if ( ! check_ajax_referer( 'arch_side_cart_nonce', 'nonce', false ) ) {
        wp_send_json_error( [ 'message' => 'Security check failed.' ], 403 );
    }
}

/**
 * Return fresh cart HTML.
 */
function arch_ajax_get_cart() {
    arch_ajax_verify();
    WC()->cart->calculate_totals();
    $html = arch_render_cart_drawer_inner();
    wp_send_json_success( [ 'html' => $html, 'count' => arch_cart_item_count() ] );
}
add_action( 'wp_ajax_arch_get_cart',        'arch_ajax_get_cart' );
add_action( 'wp_ajax_nopriv_arch_get_cart', 'arch_ajax_get_cart' );

/**
 * Update item quantity.
 * Expects: cart_item_key, quantity (int, 0 = remove).
 */
function arch_ajax_update_qty() {
    arch_ajax_verify();
    $key = sanitize_key( $_POST['cart_item_key'] ?? '' );
    $qty = max( 0, (int) ( $_POST['quantity'] ?? 1 ) );

    if ( ! $key ) {
        wp_send_json_error( [ 'message' => 'Invalid item.' ], 400 );
    }

    if ( $qty === 0 ) {
        WC()->cart->remove_cart_item( $key );
    } else {
        WC()->cart->set_quantity( $key, $qty );
    }

    WC()->cart->calculate_totals();
    $html = arch_render_cart_drawer_inner();
    wp_send_json_success( [ 'html' => $html, 'count' => arch_cart_item_count() ] );
}
add_action( 'wp_ajax_arch_update_qty',        'arch_ajax_update_qty' );
add_action( 'wp_ajax_nopriv_arch_update_qty', 'arch_ajax_update_qty' );

/**
 * Remove item from cart.
 * Expects: cart_item_key.
 */
function arch_ajax_remove_item() {
    arch_ajax_verify();
    $key = sanitize_key( $_POST['cart_item_key'] ?? '' );
    if ( $key ) {
        WC()->cart->remove_cart_item( $key );
    }
    WC()->cart->calculate_totals();
    $html = arch_render_cart_drawer_inner();
    wp_send_json_success( [ 'html' => $html, 'count' => arch_cart_item_count() ] );
}
add_action( 'wp_ajax_arch_remove_item',        'arch_ajax_remove_item' );
add_action( 'wp_ajax_nopriv_arch_remove_item', 'arch_ajax_remove_item' );

/**
 * Add N more of an item (upsell "Add N" button — N is however many are
 * needed to reach the next quantity-discount tier, sent as add_qty).
 * Expects: cart_item_key, add_qty (optional, defaults to 1).
 */
function arch_ajax_add_one() {
    arch_ajax_verify();
    $key     = sanitize_key( $_POST['cart_item_key'] ?? '' );
    $add_qty = isset( $_POST['add_qty'] ) ? max( 1, (int) $_POST['add_qty'] ) : 1;
    $cart    = WC()->cart->get_cart();

    if ( isset( $cart[ $key ] ) ) {
        $new_qty = (int) $cart[ $key ]['quantity'] + $add_qty;
        WC()->cart->set_quantity( $key, $new_qty );
    }

    WC()->cart->calculate_totals();
    $html = arch_render_cart_drawer_inner();
    wp_send_json_success( [ 'html' => $html, 'count' => arch_cart_item_count() ] );
}
add_action( 'wp_ajax_arch_add_one',        'arch_ajax_add_one' );
add_action( 'wp_ajax_nopriv_arch_add_one', 'arch_ajax_add_one' );

/**
 * AJAX add-to-cart for the single product page (used when "AJAX Add to
 * Cart" is enabled in settings). Mirrors WooCommerce's own AJAX add-to-cart
 * but returns our drawer HTML directly instead of relying on the
 * woocommerce_add_to_cart_fragments filter, so it works even on themes
 * that don't call wc-cart-fragments.
 * Expects: product_id, quantity (optional, defaults to 1).
 */
function arch_ajax_add_to_cart() {
    arch_ajax_verify();

    $product_id = absint( $_POST['product_id'] ?? 0 );
    $quantity   = absint( $_POST['quantity'] ?? 1 );

    if ( ! $product_id ) {
        wp_send_json_error( [ 'message' => 'Invalid product.' ], 400 );
    }

    $added = WC()->cart->add_to_cart( $product_id, $quantity );

    if ( ! $added ) {
        wp_send_json_error( [ 'message' => 'Could not add product to cart.' ], 400 );
    }

    WC()->cart->calculate_totals();
    $html = arch_render_cart_drawer_inner();
    wp_send_json_success( [ 'html' => $html, 'count' => arch_cart_item_count() ] );
}
add_action( 'wp_ajax_arch_add_to_cart',        'arch_ajax_add_to_cart' );
add_action( 'wp_ajax_nopriv_arch_add_to_cart', 'arch_ajax_add_to_cart' );
