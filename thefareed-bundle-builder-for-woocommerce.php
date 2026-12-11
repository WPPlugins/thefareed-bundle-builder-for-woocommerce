<?php
/**
 * Plugin Name:          TheFareed Bundle Builder for WooCommerce
 * Plugin URI:           https://wordpress.org/plugins/thefareed-bundle-builder-for-woocommerce/
 * Description:          Free product bundles for WooCommerce: fixed bundles, Mix &amp; Match boxes, optional add-ons and "Frequently bought together" offers.
 * Version:              1.0.0
 * Requires at least:    6.3
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Fareed Daar
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          thefareed-bundle-builder-for-woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      11.3
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

define( 'TF_BUNDLES_VERSION', '1.0.0' );
define( 'TF_BUNDLES_FILE', __FILE__ );
define( 'TF_BUNDLES_PATH', plugin_dir_path( __FILE__ ) );
define( 'TF_BUNDLES_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare compatibility with HPOS and the Cart & Checkout blocks.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TF_BUNDLES_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', TF_BUNDLES_FILE, true );
		}
	}
);

/**
 * Boot the plugin once WooCommerce is available.
 */
function tf_bundles_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'tf_bundles_missing_wc_notice' );
		return;
	}

	require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-plugin.php';
	TF_Bundles_Plugin::instance();
}
add_action( 'plugins_loaded', 'tf_bundles_init', 20 );

/**
 * Admin notice shown when WooCommerce is not active.
 */
function tf_bundles_missing_wc_notice() {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'TheFareed Bundle Builder requires WooCommerce to be installed and active.', 'thefareed-bundle-builder-for-woocommerce' ) . '</p></div>';
}
