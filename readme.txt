=== TheFareed Bundle Builder for WooCommerce ===
Contributors: fareeddaar
Tags: woocommerce, product bundles, mix and match, frequently bought together, bundle discount
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free product bundles for WooCommerce: fixed bundles, Mix & Match boxes, optional add-ons and "Frequently bought together" offers.

== Description ==

TheFareed Bundle Builder adds a **Product bundle** type to WooCommerce, plus a "Frequently bought together" box for regular products. Everything is free, with no paid upgrade.

**Bundle types**

* **Fixed bundle**: a set list of products and quantities (for example Camera + Lens + Bag).
* **Optional add-ons**: mark any item in a fixed bundle as optional. Customers tick the extras they want.
* **Mix & Match**: customers choose their own items from a list, with a minimum and maximum box size (for example "pick any 6 cookies") and an optional limit per item.
* **Frequently bought together**: on any simple product, offer up to 4 related products with checkboxes and a percentage discount when they are bought together.

**Pricing**

* **Sum of items minus a discount**: the price follows the chosen items, less a percentage or a fixed amount.
* **Fixed price**: one price for the whole bundle, whatever the customer picks.

**Stock**

Stock is deducted from each bundled product. A bundle shows as out of stock when its required items run out.

**Looks like your store**

* **Uses your theme's colours** by default: the palette from block themes (theme.json) and the global colours of Elementor, Astra, Kadence and Blocksy. Change theme and bundles follow.
* **Or pick custom colours** for buttons, savings text and errors.
* **Three layouts**: List, Cards or Minimal, with an adjustable corner radius.
* **Button style**: keep your theme's button, or use a filled or outline button in your colour, optionally full width.
* **Every label is editable**: "Bundle price", "You save", "Optional", the "Frequently bought together" title and buttons, and more. Empty fields use the translated default.
* All of this is under **WooCommerce → Settings → Bundles**.

**Show bundles anywhere**

* **Product Bundle block** for the block editor, with its own layout, colour and text options.
* **Shortcodes** for any page builder: `[tf_bundles id="123"]` and `[tf_bundles_fbt id="45"]`.
* Choose where "Frequently bought together" appears on product pages: above or below the tabs, under the add-to-cart button, in its own tab, or only where you place it.

**Lightweight**

No jQuery on the front end. The script and stylesheet are about 5 KB together (gzipped). The script only loads where a bundle or "bought together" box is shown; the stylesheet loads on store pages.

**Compatibility**

* Variable products inside bundles: customers pick the variation (size, colour…).
* High-Performance Order Storage (HPOS).
* Cart and Checkout blocks, as well as the classic cart and checkout.
* Theme-overridable templates.

== Hire the developer ==

TheFareed Bundle Builder is built and maintained by Fareed Daar, a WordPress and WooCommerce developer. If you need help beyond the plugin, I take on client work:

* Custom WooCommerce features: bundles, checkout rules and integrations
* Custom WordPress plugins and plugin changes for your site
* WordPress and WooCommerce maintenance, updates and speed work

[Get in touch](https://thefareeddaar.com/contact/?service=plugin&utm_source=wordpress.org&utm_medium=readme&utm_campaign=tf-bundles) · [Free WordPress health check](https://thefareeddaar.com/wordpress-health-check/?from=readme&utm_source=wordpress.org&utm_medium=readme&utm_campaign=tf-bundles) · [More plugins by me](https://thefareeddaar.com/plugins/?utm_source=wordpress.org&utm_medium=readme&utm_campaign=tf-bundles)

== Installation ==

1. Upload the `thefareed-bundle-builder-for-woocommerce` folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate the plugin. WooCommerce must be active.
3. Go to **Products → Add New** and choose **Product bundle** from the product type dropdown.
4. Open the **Bundle** tab, choose the bundle type and pricing, then click **Add product** to add items.
5. For "Frequently bought together", edit a simple product and open **Linked Products**.
6. Optional: adjust colours, layout and labels in **WooCommerce → Settings → Bundles**.

== Frequently Asked Questions ==

= How is a bundle shown in the cart and in orders? =

As one bundle line with the bundle price, followed by each bundled product (price 0, labelled "Part of: …"). Stock is reduced on the bundled products, so your inventory stays accurate.

= Which products can go in a bundle? =

Simple products and variable products. For variable products the customer picks the variation. Variations that use "Any …" attributes cannot be chosen inside a bundle. Grouped, external and other bundle products cannot be bundled.

= How do I change the colours, buttons or text? =

Go to **WooCommerce → Settings → Bundles**. By default bundles use your theme's colours. Choose "Custom colours" to set your own. The Text labels section lets you rename every label and button.

= How do I show a bundle on another page? =

Add the **Product Bundle** block, or use a shortcode:

`[tf_bundles id="123"]` shows a bundle's form. Options: `layout` (list, cards, minimal), `button_text`, `button_style` (theme, filled, outline), `full_width`, `primary` and `secondary` (hex colours), `radius`, `show_images`, `show_savings`, `show_badge`, `show_title` (yes or no).

`[tf_bundles_fbt id="45"]` shows the "Frequently bought together" box of a simple product. Options: `title`, `note`, `button_text`, `layout`, `primary`, `secondary`, `radius`, `show_images`, `show_savings`.

Leave out an option to use the store setting.

= My product pages are built with Elementor (or another page builder) and the bundle does not show =

Bundles appear where your product template shows the add-to-cart button. If your template has no Add to Cart widget, add one (in Elementor Pro: the "Add To Cart" widget), or place `[tf_bundles]` in a Shortcode widget; without an id it shows the current product's bundle. Page-builder templates may also skip the place where "Frequently bought together" normally appears. Add `[tf_bundles_fbt]` in a Shortcode widget where you want the box.

= Can a bundle include a "sold individually" product? =

Yes. The customer can then buy that bundle once per order, and not when the product is already in the cart.

= Can I change the HTML? =

Yes. Copy `templates/single-product/add-to-cart/ipb-bundle.php` or `templates/single-product/ipb-fbt.php` into `yourtheme/woocommerce/` (keeping the same sub-folders) and edit it.

= What is removed when I delete the plugin? =

Only the plugin's settings. Bundle products and order history are kept, so past orders keep their details.

= Which tax class is used? =

The bundle's own tax class (on the General tab) applies to the bundle price.

== Screenshots ==

1. A fixed bundle with a variable item, an optional add-on and a live bundle price showing the saving.
2. A Mix & Match box: customers choose 3 items, with per-item limits and a running count.
3. "Frequently bought together" box with a bought-together discount.
4. The cart shows the bundle with its products grouped underneath.
5. Bundle settings: type, pricing, discount and bundled products (drag to reorder).
6. Mix & Match settings: minimum and maximum items, and a maximum per item.
7. "Frequently bought together" settings on the Linked Products tab.
8. Orders keep bundled products grouped under their bundle, and stock is reduced on each product.
9. WooCommerce → Settings → Bundles: use your theme's colours or your own, and pick the layout and button style.
10. Every label can be renamed, or left empty to use the translated default.

== Known limitations (1.0) ==

* "Order again" skips bundles; the customer is asked to add them again from the product page.
* The bundle price uses the bundle's tax class rather than each item's tax class.
* For calculated pricing, the stored price used for sorting is refreshed when the bundle is saved. If an item's price changes, re-save the bundle to update sorting. The price shown to customers is always live.
* "Frequently bought together" is shown on simple products only.

== Changelog ==

= 1.0.0 =
* First release: fixed bundles, optional add-ons, Mix & Match, Frequently bought together, HPOS and Cart/Checkout blocks support.
* Appearance settings: theme or custom colours, three layouts, button styles and editable labels.
* Product Bundle block and the `[tf_bundles]` and `[tf_bundles_fbt]` shortcodes.
