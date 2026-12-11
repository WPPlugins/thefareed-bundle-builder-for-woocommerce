<?php
/**
 * Order line items for bundles (HPOS-safe: only uses order item meta APIs).
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Order handling.
 */
class TF_Bundles_Order {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_line_item_meta' ), 10, 4 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hidden_meta' ) );
		add_filter( 'woocommerce_order_item_class', array( $this, 'item_class' ), 10, 2 );
		add_filter( 'woocommerce_admin_html_order_item_class', array( $this, 'item_class' ), 10, 2 );
	}

	/**
	 * Copy bundle links from the cart into the order.
	 *
	 * @param WC_Order_Item_Product $item          Order item.
	 * @param string                $cart_item_key Cart key.
	 * @param array                 $values        Cart item.
	 * @param WC_Order              $order         Order.
	 */
	public function add_line_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( ! empty( $values['tf_bundles_config'] ) ) {
			$item->add_meta_data( '_tf_bundles_bundle_key', $cart_item_key, true );
			$item->add_meta_data( '_tf_bundles_config', $values['tf_bundles_config'], true );
			return;
		}

		if ( ! empty( $values['tf_bundles_bundled_by'] ) ) {
			$item->add_meta_data( '_tf_bundles_bundled_by', $values['tf_bundles_bundled_by'], true );
			$item->add_meta_data( '_tf_bundles_item_id', isset( $values['tf_bundles_item_id'] ) ? $values['tf_bundles_item_id'] : '', true );

			$cart = WC()->cart;
			if ( $cart && isset( $cart->cart_contents[ $values['tf_bundles_bundled_by'] ]['data'] ) ) {
				$item->add_meta_data( __( 'Part of', 'thefareed-bundle-builder-for-woocommerce' ), $cart->cart_contents[ $values['tf_bundles_bundled_by'] ]['data']->get_name(), true );
			}
		}
	}

	/**
	 * Hide internal meta in the admin.
	 *
	 * @param array $keys Hidden keys.
	 * @return array
	 */
	public function hidden_meta( $keys ) {
		return array_merge( $keys, array( '_tf_bundles_bundle_key', '_tf_bundles_config', '_tf_bundles_bundled_by', '_tf_bundles_item_id' ) );
	}

	/**
	 * Row classes for order tables (front end and admin).
	 *
	 * @param string        $class Class.
	 * @param WC_Order_Item $item  Item.
	 * @return string
	 */
	public function item_class( $class, $item ) {
		if ( ! $item instanceof WC_Order_Item ) {
			return $class;
		}
		if ( $item->get_meta( '_tf_bundles_bundled_by' ) ) {
			$class .= ' ipb-bundled-item';
		} elseif ( $item->get_meta( '_tf_bundles_bundle_key' ) ) {
			$class .= ' ipb-bundle-container';
		}
		return $class;
	}
}
