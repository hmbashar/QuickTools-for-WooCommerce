=== QuickTools for WooCommerce ===
Contributors: hmbashar
Tags: total sold, ecommerce, low stock, orders, product sales
Requires at least: 5.3
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 2.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

QuickTools for WooCommerce adds sales insights on products and previous-order badges on the orders list for faster store management.

== Description ==

QuickTools for WooCommerce enhances your WooCommerce admin and storefront with lightweight sales tools. Use the Control Center under WooCommerce → QuickTools to enable or disable each feature independently.

== Key Features ==

* **Control Center:** Modern admin panel to toggle every feature on or off.
* **Sold column (Products):** Sortable units-sold badge column on the Products list.
* **Stock Qty column (Products):** Sortable color-coded stock quantity badge on the Products list.
* **Total Sold (Storefront):** Premium Total Sold UI on shop/archive loops and single product pages (separately toggleable).
* **Recently Sold label (Storefront):** "12 sold in the last 24 hours" label on shop loops and single product pages, cached for performance.
* **Only X Left badge (Storefront):** "Only 3 left in stock" urgency badge when stock runs low (threshold filterable via `qtfw_only_left_threshold`).
* **Low Stock email alert:** Emails the store admin once when a product reaches its low-stock threshold.
* **Best Seller badge (Storefront):** Badge on the top-selling products (count filterable via `qtfw_best_seller_count`).
* **Sale Countdown (Storefront):** Live countdown when a scheduled sale is about to end (window filterable via `qtfw_sale_countdown_window`).
* **Quick ID / SKU copy (Products):** One-click Copy ID and Copy SKU row actions on the Products list.
* **Store Snapshot:** Today's paid orders and sales, low-stock products and top sellers on one page under WooCommerce.
* **Last Sold column (Products):** How long ago each product was last part of a paid order.
* **Order Items column:** Products and quantities of each order, right on the orders list.
* **Order Notes column:** Note count on the orders list, with the latest note on hover.
* **Stock & Sales CSV export:** Download every product with stock and units sold.
* **Previous Orders column (Orders):** Previous-order status badges matched by billing phone (with/without country code). Works with classic orders and HPOS.
* **Performance-minded:** Disabled features are not loaded; CSS/JS enqueue only on relevant screens.

== Installation ==

1. Upload the `quicktools-for-woocommerce` directory to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Ensure that WooCommerce is installed and activated to use this plugin.

== Frequently Asked Questions ==

= What is the purpose of this plugin? =
It adds product sales visibility (admin + storefront) and previous-order status badges on the orders list, matched by billing phone.

= Is WooCommerce required? =
Yes. QuickTools for WooCommerce requires WooCommerce to be installed and activated.

= Does it support High-Performance Order Storage (HPOS)? =
Yes. The Previous Orders column registers on both the classic and HPOS orders screens and reads billing phone from HPOS address tables when enabled.

= Can I disable individual features? =
Yes. Go to WooCommerce → QuickTools and toggle each feature. Disabled features are not loaded.

= How can I report a bug or request a feature? =
Open an issue on the plugin's [GitHub repository](https://github.com/hmbashar/QuickTools-for-WooCommerce).

== Source code ==

All PHP, CSS and JavaScript ships unminified in the plugin. The repository is public: https://github.com/hmbashar/QuickTools-for-WooCommerce

== Privacy ==

The plugin does not track users and sends no data to outside servers. It reads orders and products in your own database, including the billing phone for the Previous Orders column. The Low Stock email goes to your site admin address through your site's own mail setup.

== External services ==

This plugin does not use any external service.

== Trademarks ==

The name joins the words "quick" and "tools": small tools that save time. WooCommerce is a trademark of its owner; this plugin is not affiliated with or endorsed by WooCommerce or Automattic.

== Screenshots ==

1. Control Center — enable or disable each QuickTools feature from WooCommerce → QuickTools.
2. Total Sold metric card on the single product page.
3. Previous Orders status badges on the orders list.
4. Sold column badges with tooltips on the products list.
5. Last Sold column on the products list.
6. Store Snapshot page under WooCommerce.
7. Order Items column on the orders list.
8. Order Notes column with the latest note on hover.
9. Stock and sales CSV export button on the products list.

== Changelog ==

= 2.4.0 =
* Added a Stock & Sales CSV export button on the Products list, with its own Control Center toggle.

= 2.3.0 =
* Added an Order Notes column to the orders list, with its own Control Center toggle.

= 2.2.0 =
* Added an Order Items column to the orders list, with its own Control Center toggle.

= 2.1.0 =
* Added a Last Sold column to the Products list, with its own Control Center toggle.
* New card-based design for the Store Snapshot page, with product images and sales bars.

= 2.0.0 =
* Added the Store Snapshot page (WooCommerce → Store Snapshot) with today's sales, low stock and top sellers, and its own Control Center toggle.
* Added a license file and Privacy, Source code, External services and Trademarks notes.

= 1.8.0 =
* Added Quick ID/SKU copy row actions on the Products list, with its own Control Center toggle.

= 1.7.0 =
* Added Sale Countdown for scheduled sales ending within 7 days, with its own Control Center toggle.

= 1.6.0 =
* Added Best Seller storefront badge for top-selling products with its own Control Center toggle.

= 1.5.0 =
* Added Low Stock email alert (one email per product until restocked) with its own Control Center toggle.

= 1.4.0 =
* Added "Only X left" storefront urgency badge for low-stock products with its own Control Center toggle.

= 1.3.0 =
* Added Recently Sold storefront label (units sold in the last 24 hours) with its own Control Center toggle.

= 1.2.0 =
* Added Stock Qty column showing color-coded, sortable stock quantity badges on the Products list (toggleable in the Control Center).

= 1.1.0 =
* Added QuickTools Control Center (WooCommerce → QuickTools) with per-feature enable/disable toggles.
* Premium Total Sold UI for admin and storefront.
* Disabled features are not loaded; assets load only when needed.
* Settings saved via the WordPress Settings API with capability and sanitize checks.

= 1.0.0 =
* Initial release.
* Total Sold on products list, shop loop, and single product.
* Previous Orders column (billing phone) with legacy + HPOS support.
* Security and performance hardening: capability checks, escaped output, request-level query cache, conditional asset loading.

== Upgrade Notice ==

= 2.4.0 =
Adds a CSV export button to the Products list.

= 2.3.0 =
Adds a Notes column to the orders list.

= 2.2.0 =
Adds an Items column to the orders list.

= 2.1.0 =
Adds a Last Sold column to the Products list.

= 2.0.0 =
Adds a Store Snapshot page under WooCommerce for users who can view store reports. Requires WordPress 5.3 or later.

= 1.1.0 =
Adds a Control Center to enable/disable each feature securely.
