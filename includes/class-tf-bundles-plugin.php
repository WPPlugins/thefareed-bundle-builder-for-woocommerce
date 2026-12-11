<?php
/**
 * Main plugin loader.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires every component together.
 */
final class TF_Bundles_Plugin {

	/**
	 * Product type slug used for bundles.
	 */
	const PRODUCT_TYPE = 'tf_bundle';

	/**
	 * Singleton instance.
	 *
	 * @var TF_Bundles_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton.
	 *
	 * @return TF_Bundles_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->includes();

		add_filter( 'woocommerce_product_class', array( $this, 'product_class' ), 10, 2 );
		add_filter( 'woocommerce_data_stores', array( $this, 'data_stores' ) );
		add_action( 'init', array( $this, 'register_frontend_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'add_inline_css' ) );
		add_action( 'enqueue_block_assets', array( $this, 'add_inline_css' ) );
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'settings_page' ) );
		add_filter( 'product_type_selector', array( $this, 'product_type_selector' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TF_BUNDLES_FILE ), array( $this, 'action_links' ) );

		// Runs for every save (admin, REST API, imports), not just the edit screen.
		add_action( 'woocommerce_new_product', array( $this, 'sync_price' ), 20, 2 );
		add_action( 'woocommerce_update_product', array( $this, 'sync_price' ), 20, 2 );

		new TF_Bundles_Frontend();
		new TF_Bundles_Cart();
		new TF_Bundles_Order();
		new TF_Bundles_FBT();
		new TF_Bundles_Blocks();
		new TF_Bundles_Shortcodes();

		if ( is_admin() ) {
			new TF_Bundles_Admin();
		}
	}

	/**
	 * Load class files.
	 */
	private function includes() {
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-settings.php';
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-product.php';
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-helpers.php';
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-frontend.php';
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-cart.php';
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-order.php';
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-fbt.php';
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-blocks.php';
		require_once TF_BUNDLES_PATH . 'includes/class-tf-bundles-shortcodes.php';

		if ( is_admin() ) {
			require_once TF_BUNDLES_PATH . 'includes/admin/class-tf-bundles-admin.php';
		}
	}

	/**
	 * Map our product type to its class.
	 *
	 * @param string $classname    Class name.
	 * @param string $product_type Product type.
	 * @return string
	 */
	public function product_class( $classname, $product_type ) {
		return self::PRODUCT_TYPE === $product_type ? 'TF_Bundles_Product' : $classname;
	}

	/**
	 * Bundles use the standard product data store.
	 *
	 * @param array $stores Data stores.
	 * @return array
	 */
	public function data_stores( $stores ) {
		$stores[ 'product-' . self::PRODUCT_TYPE ] = 'WC_Product_Data_Store_CPT';
		return $stores;
	}

	/**
	 * Store the cheapest bundle price in _price so sorting and price filters work
	 * for bundles priced from their items.
	 *
	 * @param int        $product_id Product id.
	 * @param WC_Product $product    Product.
	 */
	public function sync_price( $product_id, $product = null ) {
		if ( ! $product instanceof WC_Product ) {
			$product = wc_get_product( $product_id );
		}
		if ( ! TF_Bundles_Helpers::is_bundle( $product ) || 'sum' !== $product->get_pricing_mode() ) {
			return;
		}

		$range = TF_Bundles_Helpers::get_price_range( $product );
		update_post_meta( $product_id, '_price', wc_format_decimal( $range['min'] ) );
		wc_delete_product_transients( $product_id );
	}

	/**
	 * Add the "Bundles" tab to WooCommerce → Settings.
	 *
	 * @param WC_Settings_Page[] $pages Pages.
	 * @return WC_Settings_Page[]
	 */
	public function settings_page( $pages ) {
		static $page = null;
		if ( null === $page ) {
			require_once TF_BUNDLES_PATH . 'includes/admin/class-tf-bundles-settings-page.php';
			$page = new TF_Bundles_Settings_Page();
		}
		$pages[] = $page;
		return $pages;
	}

	/**
	 * Register "Product bundle" as a product type everywhere (admin, REST, Store API).
	 *
	 * @param array $types Types.
	 * @return array
	 */
	public function product_type_selector( $types ) {
		$types[ self::PRODUCT_TYPE ] = __( 'Product bundle', 'thefareed-bundle-builder-for-woocommerce' );
		return $types;
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=tf_bundles' ) ) . '">' . esc_html__( 'Settings', 'thefareed-bundle-builder-for-woocommerce' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Print the colour variables with the stylesheet (once).
	 */
	public function add_inline_css() {
		static $done = false;
		if ( $done || ! wp_style_is( 'tf-bundles-frontend', 'registered' ) ) {
			return;
		}
		$done = true;
		wp_add_inline_style( 'tf-bundles-frontend', TF_Bundles_Settings::css() );
	}

	/**
	 * Asset version: the plugin version plus the file's modification time, so a
	 * changed file gets a new URL even when caches/CDNs keep the old one.
	 *
	 * @param string $relative Path relative to the plugin folder.
	 * @return string
	 */
	public static function asset_version( $relative ) {
		$file = TF_BUNDLES_PATH . $relative;
		return file_exists( $file ) ? TF_BUNDLES_VERSION . '.' . filemtime( $file ) : TF_BUNDLES_VERSION;
	}

	/**
	 * Register (not enqueue) the front-end assets. Runs on init so the block can use them.
	 */
	public function register_frontend_assets() {
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		wp_register_style( 'tf-bundles-frontend', TF_BUNDLES_URL . 'assets/css/frontend' . $min . '.css', array(), self::asset_version( 'assets/css/frontend' . $min . '.css' ) );
		wp_register_script(
			'tf-bundles-frontend',
			TF_BUNDLES_URL . 'assets/js/frontend' . $min . '.js',
			array(),
			self::asset_version( 'assets/js/frontend' . $min . '.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script(
			'tf-bundles-frontend',
			'tfBundlesParams',
			array(
				'ajax_url'       => admin_url( 'admin-ajax.php' ),
				'fbt_nonce'      => wp_create_nonce( 'tf_bundles_fbt_add' ),
				'currency'       => array(
					'symbol'        => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, get_bloginfo( 'charset' ) ),
					'position'      => get_option( 'woocommerce_currency_pos', 'left' ),
					'decimals'      => wc_get_price_decimals(),
					'decimal_sep'   => wc_get_price_decimal_separator(),
					'thousand_sep'  => wc_get_price_thousand_separator(),
				),
				'i18n'           => array(
					/* translators: 1: number of items selected, 2: required number */
					'mm_status'        => __( '%1$s of %2$s selected', 'thefareed-bundle-builder-for-woocommerce' ),
					/* translators: 1: number of items selected, 2: minimum number */
					'mm_status_min'    => __( '%1$s selected (choose at least %2$s)', 'thefareed-bundle-builder-for-woocommerce' ),
					/* translators: %s: minimum number of items */
					'mm_too_few'       => __( 'Please choose at least %s items.', 'thefareed-bundle-builder-for-woocommerce' ),
					/* translators: %s: maximum number of items */
					'mm_too_many'      => __( 'Please choose no more than %s items.', 'thefareed-bundle-builder-for-woocommerce' ),
					'select_one'       => __( 'Please select at least one item.', 'thefareed-bundle-builder-for-woocommerce' ),
					/* translators: %s: product names */
					'choose_options'   => __( 'Please choose options for: %s', 'thefareed-bundle-builder-for-woocommerce' ),
					'you_save'         => TF_Bundles_Settings::label( 'you_save' ),
					'adding'           => __( 'Adding…', 'thefareed-bundle-builder-for-woocommerce' ),
					'view_cart'        => __( 'View cart', 'thefareed-bundle-builder-for-woocommerce' ),
					'error'            => __( 'Something went wrong. Please try again.', 'thefareed-bundle-builder-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Enqueue the front-end assets.
	 */
	public static function enqueue_frontend_assets() {
		wp_enqueue_style( 'tf-bundles-frontend' );
		wp_enqueue_script( 'tf-bundles-frontend' );
	}
}
