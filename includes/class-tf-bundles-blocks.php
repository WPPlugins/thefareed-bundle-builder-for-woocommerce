<?php
/**
 * Cart & Checkout blocks (Store API) support.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Exposes bundle flags to the blocks and locks bundled items.
 */
class TF_Bundles_Blocks {

	/**
	 * Store API namespace for our data.
	 */
	const NAMESPACE_KEY = 'tf-bundles';

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->register_endpoint_data();
		} else {
			add_action( 'woocommerce_blocks_loaded', array( $this, 'register_endpoint_data' ) );
		}

		add_filter( 'woocommerce_store_api_product_quantity_editable', array( $this, 'quantity_editable' ), 10, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'quantity_maximum' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add is_container / is_child to each cart item in the Store API.
	 */
	public function register_endpoint_data() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) || ! class_exists( '\Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema::IDENTIFIER,
				'namespace'       => self::NAMESPACE_KEY,
				'data_callback'   => static function ( $cart_item ) {
					return array(
						'is_container' => ! empty( $cart_item['tf_bundles_config'] ),
						'is_child'     => ! empty( $cart_item['tf_bundles_bundled_by'] ),
					);
				},
				'schema_callback' => static function () {
					return array(
						'is_container' => array(
							'description' => __( 'Whether this item is a product bundle.', 'thefareed-bundle-builder-for-woocommerce' ),
							'type'        => 'boolean',
							'readonly'    => true,
						),
						'is_child'     => array(
							'description' => __( 'Whether this item is part of a product bundle.', 'thefareed-bundle-builder-for-woocommerce' ),
							'type'        => 'boolean',
							'readonly'    => true,
						),
					);
				},
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Bundled items' quantity follows the bundle.
	 *
	 * @param bool       $editable  Editable.
	 * @param WC_Product $product   Product.
	 * @param array      $cart_item Cart item.
	 * @return bool
	 */
	public function quantity_editable( $editable, $product, $cart_item = array() ) {
		return empty( $cart_item['tf_bundles_bundled_by'] ) ? $editable : false;
	}

	/**
	 * A bundle that contains a "sold individually" product can only be bought once.
	 *
	 * @param int        $maximum   Maximum.
	 * @param WC_Product $product   Product.
	 * @param array      $cart_item Cart item.
	 * @return int
	 */
	public function quantity_maximum( $maximum, $product, $cart_item = array() ) {
		if ( empty( $cart_item['tf_bundles_config']['items'] ) ) {
			return $maximum;
		}
		foreach ( $cart_item['tf_bundles_config']['items'] as $line ) {
			$child = wc_get_product( $line['variation_id'] ? $line['variation_id'] : $line['product_id'] );
			if ( $child && $child->is_sold_individually() ) {
				return 1;
			}
		}
		return $maximum;
	}

	/**
	 * Load the block filters on cart and checkout pages.
	 */
	public function enqueue() {
		if ( ! ( is_cart() || is_checkout() ) || ! wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
			return;
		}

		wp_enqueue_script( 'tf-bundles-blocks', TF_BUNDLES_URL . 'assets/js/blocks.js', array( 'wc-blocks-checkout' ), TF_Bundles_Plugin::asset_version( 'assets/js/blocks.js' ), true );
		wp_enqueue_style( 'tf-bundles-frontend' );
	}
}
