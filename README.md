# Arch Side Cart

A custom WooCommerce side cart plugin designed to make the shopping experience smoother. It gives customers quick access to their cart in a slide-out drawer, lets them manage items without refreshing the page, and encourages larger orders with free-shipping progress and quantity-based bundle discounts.

## Features

- **Slide-out cart drawer** — View cart contents in a drawer instead of navigating to the cart page.
- **AJAX cart updates** — Update quantities, remove items, and refresh cart content without a full page reload.
- **Free-shipping progress** — Shows how much more a customer needs to add to reach the configured free-shipping threshold.
- **Quantity-based bundle discounts** — Configure discount tiers based on the quantity of the same product in the cart.
- **Discount tier upsell prompts** — Encourages customers to add the quantity needed to reach the next discount tier, with an Add button.
- **AJAX add-to-cart option** — Optionally intercept the single-product add-to-cart form and open the side cart after adding.
- **Buy Now shortcode** — Add a custom Buy Now button for a product anywhere shortcodes are supported; optionally display the product price.
- **COA verified badge option** — Enable a COA Verified badge in the cart display.
- **Customizable cart display** — Set the cart title, checkout button label, and accent color.
- **Secure checkout shortcut** — A checkout button takes customers directly to the WooCommerce checkout page.
- **WooCommerce cart integration** — Uses WooCommerce cart totals and cart fragments to keep the drawer content in sync.

## Requirements

- WordPress
- WooCommerce (plugin requires WooCommerce to be active)

## Installation

1. Download or clone this repository.
2. Upload the `arch-side-cart` folder to your WordPress site's `wp-content/plugins/` directory, or create a ZIP of the plugin folder and upload it through WordPress.
3. In WordPress admin, go to **Plugins → Add New → Upload Plugin**.
4. Upload the plugin ZIP and click **Install Now**.
5. Activate **Arch Side Cart**.
6. Make sure WooCommerce is installed and activated first.


## Configuration

After activation, open **Arch Side Cart** in the WordPress admin menu and configure the available settings:


### Shipping and discounts

- **Free shipping threshold** — Set the cart subtotal required to reach the free-shipping progress goal.
- **Quantity discount tiers** — Define minimum and maximum quantities and the discount percentage for each tier. Leave a tier's maximum quantity blank to make that tier open-ended.

Example tiers:

| Quantity | Discount |
| --- | ---: |
| 2–3 items | 5% |
| 4–8 items | 10% |
| 9–10 items | 20% |
| 11+ items | 30% |

Discount tiers apply to the quantity of the same cart product.

### Display options

- Enable or disable the COA Verified badge.
- Choose the accent color used by the cart.
- Customize the cart title.
- Customize the checkout button text.

### AJAX add-to-cart

Enable **AJAX Side Cart Auto Open After Add to Cart In Single Product Page** to add the product through AJAX and open the drawer without the usual page reload.

## Buy Now shortcode

Use the `[arch_buy_now]` shortcode to place a Buy Now button for a specific WooCommerce product.

### Shortcode attributes

| Attribute | Required | Default | Description |
| --- | --- | --- | --- |
| `product_id` | Yes | — | The WooCommerce product ID to add to the cart. |
| `show_price` | No | `no` | Set to `yes` to display the product price before the button. |

### Examples

Display a Buy Now button for product ID `123`:

```text
[arch_buy_now product_id="123"]
```

Display the product price and Buy Now button:

```text
[arch_buy_now product_id="123" show_price="yes"]
```

The button adds the product using AJAX and opens the side cart.

## How it works

- The drawer is rendered in the site's footer.
- Cart interactions use WordPress AJAX endpoints and a nonce check.
- Cart totals are recalculated by WooCommerce after cart changes.
- The plugin includes front-end JavaScript and CSS for drawer behavior and styling.

## License

GPL-2.0-or-later
