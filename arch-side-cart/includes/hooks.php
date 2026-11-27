<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Enqueue front-end assets.
 * Load at priority 999 so we run AFTER HFE/Elementor scripts.
 */
add_action( 'wp_enqueue_scripts', 'arch_side_cart_enqueue', 999 );
function arch_side_cart_enqueue() {
	wp_enqueue_script(
		'arch-side-cart',
		ARCH_SIDE_CART_URL . 'assets/js/cart-drawer.js',
		array( 'jquery' ),
		filemtime( ARCH_SIDE_CART_PATH . 'assets/js/cart-drawer.js' ),
		true
	);

	wp_enqueue_style(
		'arch-side-cart',
		ARCH_SIDE_CART_URL . 'assets/css/cart-drawer.css',
		array(),
		filemtime( ARCH_SIDE_CART_PATH . 'assets/css/cart-drawer.css' )
	);

    wp_localize_script( 'arch-side-cart', 'archCart', [
        'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
        'nonce'       => wp_create_nonce( 'arch_side_cart_nonce' ),
        'checkoutUrl' => wc_get_checkout_url(),
        'cartUrl'     => wc_get_cart_url(),
        'accentColor' => arch_side_cart_get_option( 'accent_color' ),
    ] );

    $accent = arch_side_cart_get_option( 'accent_color' );
    wp_add_inline_style( 'arch-side-cart', ":root { --arch-accent: {$accent}; }" );

    // Inline JS injected at priority 999 AFTER all other scripts.
    // Removes href + rewrites onclick on the HFE cart button so nothing
    // can redirect to the cart page — no race condition possible.
    wp_add_inline_script( 'arch-side-cart', "
        (function() {
            function patchHfeCart() {
                // Target the exact HFE cart anchor by ID and class
                var selectors = [
                    '#hfe-menu-cart__toggle_button',
                    '.hfe-cart-container',
                    '.hfe-site-header-cart a',
                    '.hfe-menu-cart__toggle a'
                ];
                selectors.forEach(function(sel) {
                    document.querySelectorAll(sel).forEach(function(el) {
                        // Strip the href so the browser won't navigate
                        el.removeAttribute('href');
                        el.style.cursor = 'pointer';

                        // Clone to remove all existing event listeners
                        var clone = el.cloneNode(true);
                        el.parentNode.replaceChild(clone, el);

                        // Add our own clean listener
                        clone.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            var drawer  = document.getElementById('arch-cart-drawer');
                            var overlay = document.getElementById('arch-cart-overlay');
                            if (drawer)  { drawer.classList.add('arch-open');  drawer.setAttribute('aria-hidden','false'); }
                            if (overlay) { overlay.classList.add('arch-open'); }
                            document.body.classList.add('arch-drawer-open');
                            return false;
                        }, true); // useCapture = true → fires before bubbled events
                    });
                });
            }

            // Run on DOM ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', patchHfeCart);
            } else {
                patchHfeCart();
            }

            // Also run after a short delay in case Elementor renders late
            setTimeout(patchHfeCart, 500);
            setTimeout(patchHfeCart, 1500);
        })();
    " );
	// AJAX add-to-cart on single product pages (opt-in via settings).
	if ( is_product() && arch_side_cart_get_option( 'enable_ajax_add_to_cart' ) ) {
		wp_add_inline_script( 'arch-side-cart', "
			jQuery(function ($) {
				$('form.cart').on('submit', function (e) {
					e.preventDefault();
					var \$form     = $(this);
					var productId = \$form.find('[name=add-to-cart]').val();
					var quantity  = \$form.find('[name=quantity]').val() || 1;

					$.post(archCart.ajaxUrl, {
						action: 'arch_add_to_cart',
						nonce: archCart.nonce,
						product_id: productId,
						quantity: quantity
					}, function (res) {
						if (res.success) {
							\$(document.body).trigger('arch_added_to_cart', [res.data]);
						}
					});
				});
			});
		" );
	}
}

/**
 * Inject the cart drawer HTML into wp_footer.
 */
add_action( 'wp_footer', 'arch_side_cart_render_drawer' );
function arch_side_cart_render_drawer() {
    include ARCH_SIDE_CART_PATH . 'templates/mini-cart.php';
}

/**
 * WooCommerce fragments – refresh drawer HTML on cart update.
 */
add_filter( 'woocommerce_add_to_cart_fragments', 'arch_side_cart_fragments' );
function arch_side_cart_fragments( $fragments ) {
    $fragments['#arch-cart-drawer-inner'] = arch_render_cart_drawer_inner();
    $fragments['arch_cart_count']         = arch_cart_item_count();
    return $fragments;
}
