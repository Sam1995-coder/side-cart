<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Default plugin settings.
 */
function arch_side_cart_defaults() {
    return [
        'free_shipping_threshold'  => 100,
        'quantity_discount_tiers'  => [
            [ 'min_qty' => 2,  'max_qty' => 3,  'pct' => 5 ],
            [ 'min_qty' => 4,  'max_qty' => 8,  'pct' => 10 ],
            [ 'min_qty' => 9,  'max_qty' => 10, 'pct' => 20 ],
            [ 'min_qty' => 11, 'max_qty' => '', 'pct' => 30 ], // empty max_qty = "and above"
        ],
//         'rewards_program_name'     => 'Lazarus Pass',
//         'rewards_cashback_pct'     => 3,   // % of order back as store credit
        'show_coa_badge'           => true,
        'accent_color'             => '#ADFF2F',
        'cart_title'               => 'Your Cart',
        'checkout_button_text'     => 'Secure Checkout',
//         'enable_rewards_section'   => true,
		'enable_ajax_add_to_cart'  => false,
    ];
}

function arch_side_cart_get_option( $key ) {
    $opts     = get_option( 'arch_side_cart_options', [] );
    $defaults = arch_side_cart_defaults();
    return isset( $opts[ $key ] ) ? $opts[ $key ] : ( $defaults[ $key ] ?? null );
}

// Admin settings page
add_action( 'admin_menu', 'arch_side_cart_admin_menu' );
function arch_side_cart_admin_menu() {
    add_options_page(
        'Arch Side Cart Settings',
        'Arch Side Cart',
        'manage_options',
        'arch-side-cart',
        'arch_side_cart_settings_page'
    );
}

add_action( 'admin_init', 'arch_side_cart_register_settings' );
function arch_side_cart_register_settings() {
    register_setting( 'arch_side_cart_group', 'arch_side_cart_options', 'arch_side_cart_sanitize' );
}

function arch_side_cart_sanitize( $input ) {
    $clean = [];
    $clean['free_shipping_threshold'] = absint( $input['free_shipping_threshold'] ?? 100 );

    $clean['quantity_discount_tiers'] = arch_side_cart_sanitize_tiers( $input['quantity_discount_tiers'] ?? [] );

//     $clean['rewards_program_name']    = sanitize_text_field( $input['rewards_program_name'] ?? 'Lazarus Pass' );
//     $clean['rewards_cashback_pct']    = absint( $input['rewards_cashback_pct']    ?? 3  );
    $clean['show_coa_badge']          = ! empty( $input['show_coa_badge'] );
    $clean['accent_color']            = sanitize_hex_color( $input['accent_color'] ?? '#ADFF2F' );
    $clean['cart_title']              = sanitize_text_field( $input['cart_title']  ?? 'Your Cart' );
    $clean['checkout_button_text']    = sanitize_text_field( $input['checkout_button_text'] ?? 'Secure Checkout' );
//     $clean['enable_rewards_section']  = ! empty( $input['enable_rewards_section'] );
	$clean['enable_ajax_add_to_cart'] = ! empty( $input['enable_ajax_add_to_cart'] );
    return $clean;
}

/**
 * Sanitize the repeatable quantity-discount-tier rows submitted from the
 * settings form. Each row: min_qty (required, >=1), max_qty (optional —
 * empty/0 means "and above", i.e. an open-ended top tier), pct (0-100).
 * Rows missing a min_qty or pct are dropped. Result is re-indexed and
 * sorted by min_qty ascending so tier lookups can rely on order.
 */
function arch_side_cart_sanitize_tiers( $raw_tiers ) {
    $clean = [];

    if ( ! is_array( $raw_tiers ) ) {
        return $clean;
    }

    foreach ( $raw_tiers as $row ) {
        if ( ! is_array( $row ) ) continue;

        $min_qty = isset( $row['min_qty'] ) ? absint( $row['min_qty'] ) : 0;
        $pct     = isset( $row['pct'] ) ? absint( $row['pct'] ) : 0;

        // Skip incomplete/blank rows (e.g. an extra empty row left in the form).
        if ( $min_qty < 1 ) continue;

        $max_qty = '';
        if ( isset( $row['max_qty'] ) && $row['max_qty'] !== '' ) {
            $max_qty = absint( $row['max_qty'] );
            // A max_qty lower than min_qty doesn't make sense — treat as open-ended instead.
            if ( $max_qty < $min_qty ) {
                $max_qty = '';
            }
        }

        $pct = max( 0, min( 100, $pct ) );

        $clean[] = [
            'min_qty' => $min_qty,
            'max_qty' => $max_qty, // '' (empty string) means open-ended / "and above"
            'pct'     => $pct,
        ];
    }

    // Sort by min_qty ascending so later lookups can assume increasing order.
    usort( $clean, function( $a, $b ) {
        return $a['min_qty'] <=> $b['min_qty'];
    } );

    return array_values( $clean );
}

function arch_side_cart_settings_page() {
    $opts     = get_option( 'arch_side_cart_options', arch_side_cart_defaults() );
    $defaults = arch_side_cart_defaults();
    foreach ( $defaults as $k => $v ) {
        if ( ! isset( $opts[ $k ] ) ) $opts[ $k ] = $v;
    }
    ?>
    <div class="wrap">
        <h1>Arch Side Cart Settings</h1>
        <form method="post" action="options.php">
            <?php settings_fields( 'arch_side_cart_group' ); ?>
            <table class="form-table">
                <tr><th colspan="2"><h2>Shipping &amp; Discounts</h2></th></tr>
                <tr>
                    <th><label>Free Shipping Threshold ($)</label></th>
                    <td><input type="number" name="arch_side_cart_options[free_shipping_threshold]" value="<?php echo esc_attr($opts['free_shipping_threshold']); ?>" class="small-text"> <p class="description">Cart subtotal needed to unlock free shipping.</p></td>
                </tr>
                <tr>
                    <th valign="top"><label>Quantity Discount Tiers</label></th>
                    <td>
                        <p class="description" style="margin-top:0;">
                            Discount based on how many of the <em>same product</em> are in the cart.
                            "To" can be left blank on the last row to mean "and above" (no upper limit).
                            Example: 2&ndash;3 &rarr; 5%, 4&ndash;8 &rarr; 10%, 9&ndash;10 &rarr; 20%, 11+ &rarr; 30%.
                        </p>
                        <table id="arch-tier-table" class="widefat" style="max-width:520px;">
                            <thead>
                                <tr>
                                    <th>Qty From</th>
                                    <th>Qty To</th>
                                    <th>Discount %</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="arch-tier-rows">
                                <?php foreach ( $opts['quantity_discount_tiers'] as $i => $tier ) : ?>
                                <tr class="arch-tier-row">
                                    <td><input type="number" min="1" step="1" name="arch_side_cart_options[quantity_discount_tiers][<?php echo $i; ?>][min_qty]" value="<?php echo esc_attr( $tier['min_qty'] ); ?>" class="small-text" required></td>
                                    <td><input type="number" min="1" step="1" name="arch_side_cart_options[quantity_discount_tiers][<?php echo $i; ?>][max_qty]" value="<?php echo esc_attr( $tier['max_qty'] ); ?>" class="small-text" placeholder="and up"></td>
                                    <td><input type="number" min="0" max="100" step="1" name="arch_side_cart_options[quantity_discount_tiers][<?php echo $i; ?>][pct]" value="<?php echo esc_attr( $tier['pct'] ); ?>" class="small-text" required>%</td>
                                    <td><button type="button" class="button arch-tier-remove">Remove</button></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p><button type="button" id="arch-tier-add" class="button">Add Tier</button></p>
                    </td>
                </tr>

<!--                 <tr><th colspan="2"><h2>Rewards Program</h2></th></tr>
                <tr>
                    <th><label>Enable Rewards Section</label></th>
                    <td><input type="checkbox" name="arch_side_cart_options[enable_rewards_section]" <?php checked($opts['enable_rewards_section']); ?>> Show cashback / store credit section in cart.</td>
                </tr>
                <tr>
                    <th><label>Program Name</label></th>
                    <td><input type="text" name="arch_side_cart_options[rewards_program_name]" value="<?php echo esc_attr($opts['rewards_program_name']); ?>"></td>
                </tr>
                <tr>
                    <th><label>Cashback %</label></th>
                    <td><input type="number" name="arch_side_cart_options[rewards_cashback_pct]" value="<?php echo esc_attr($opts['rewards_cashback_pct']); ?>" class="small-text">%</td>
                </tr> -->
				<tr>
					<th><label>AJAX Side Cart Auto Open After Add to Cart In Single Product Page</label></th>
					<td><input type="checkbox" name="arch_side_cart_options[enable_ajax_add_to_cart]" <?php checked($opts['enable_ajax_add_to_cart']); ?>> </td>
				</tr>
                <tr><th colspan="2"><h2>Display</h2></th></tr>
                <tr>
                    <th><label>Show COA Verified Badge</label></th>
                    <td><input type="checkbox" name="arch_side_cart_options[show_coa_badge]" <?php checked($opts['show_coa_badge']); ?>></td>
                </tr>
                <tr>
                    <th><label>Accent Colour</label></th>
                    <td><input type="color" name="arch_side_cart_options[accent_color]" value="<?php echo esc_attr($opts['accent_color']); ?>"></td>
                </tr>
                <tr>
                    <th><label>Cart Title</label></th>
                    <td><input type="text" name="arch_side_cart_options[cart_title]" value="<?php echo esc_attr($opts['cart_title']); ?>"></td>
                </tr>
                <tr>
                    <th><label>Checkout Button Text</label></th>
                    <td><input type="text" name="arch_side_cart_options[checkout_button_text]" value="<?php echo esc_attr($opts['checkout_button_text']); ?>"></td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <script>
    (function () {
        var rowsBody = document.getElementById('arch-tier-rows');
        var addBtn   = document.getElementById('arch-tier-add');

        function nextIndex() {
            var rows = rowsBody.querySelectorAll('.arch-tier-row');
            return rows.length ? rows.length : 0;
        }

        function makeRow( index ) {
            var tr = document.createElement('tr');
            tr.className = 'arch-tier-row';
            tr.innerHTML =
                '<td><input type="number" min="1" step="1" name="arch_side_cart_options[quantity_discount_tiers][' + index + '][min_qty]" class="small-text" required></td>' +
                '<td><input type="number" min="1" step="1" name="arch_side_cart_options[quantity_discount_tiers][' + index + '][max_qty]" class="small-text" placeholder="and up"></td>' +
                '<td><input type="number" min="0" max="100" step="1" name="arch_side_cart_options[quantity_discount_tiers][' + index + '][pct]" class="small-text" required>%</td>' +
                '<td><button type="button" class="button arch-tier-remove">Remove</button></td>';
            return tr;
        }

        addBtn.addEventListener( 'click', function () {
            rowsBody.appendChild( makeRow( nextIndex() ) );
        } );

        rowsBody.addEventListener( 'click', function ( e ) {
            if ( e.target && e.target.classList.contains( 'arch-tier-remove' ) ) {
                var row = e.target.closest( '.arch-tier-row' );
                if ( row ) row.parentNode.removeChild( row );
            }
        } );
    })();
    </script>
    <?php
}
