<?php
/**
 * "Frequently bought together" offers on regular product pages.
 *
 * Stored on the main product:
 *  _tf_bundles_fbt_ids       int[]  products or variations offered together
 *  _tf_bundles_fbt_discount  float  percentage off each item when 2+ are bought together
 *
 * Items added from the box share a cart item key 'tf_bundles_fbt' => [ group, discount ].
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frequently bought together.
 */
class TF_Bundles_FBT {

	/**
	 * Undiscounted prices seen this request, keyed by cart item key.
	 *
	 * @var float[]
	 */
	private $base_prices = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		switch ( TF_Bundles_Settings::get( 'fbt_position' ) ) {
			case 'after_tabs':
				add_action( 'woocommerce_after_single_product_summary', array( $this, 'render' ), 15 );
				break;
			case 'in_summary':
				add_action( 'woocommerce_single_product_summary', array( $this, 'render' ), 35 );
				break;
			case 'tab':
				add_filter( 'woocommerce_product_tabs', array( $this, 'add_tab' ) );
				break;
			case 'none':
				break;
			default:
				add_action( 'woocommerce_after_single_product_summary', array( $this, 'render' ), 5 );
		}
		add_action( 'wp_ajax_tf_bundles_fbt_add', array( $this, 'ajax_add' ) );
		add_action( 'wp_ajax_nopriv_tf_bundles_fbt_add', array( $this, 'ajax_add' ) );
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'apply_discounts' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_discounts' ), 30 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 10, 2 );
	}

	/**
	 * Products offered with the main product.
	 *
	 * @param WC_Product $main Main product.
	 * @return WC_Product[]
	 */
	public static function get_offer_products( $main ) {
		$ids      = array_filter( array_map( 'absint', (array) $main->get_meta( '_tf_bundles_fbt_ids' ) ) );
		$limit    = (int) apply_filters( 'tf_bundles_fbt_limit', 4, $main );
		$products = array();

		foreach ( $ids as $id ) {
			if ( $id === $main->get_id() ) {
				continue;
			}
			$product = wc_get_product( $id );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				continue;
			}
			if ( $product->is_type( 'variation' ) ) {
				if ( ! TF_Bundles_Helpers::variation_is_fully_defined( $product ) ) {
					continue;
				}
			} elseif ( ! $product->is_type( 'simple' ) ) {
				continue;
			}
			$products[] = $product;
			if ( count( $products ) >= $limit ) {
				break;
			}
		}

		return $products;
	}

	/**
	 * Can this product show a box, and with which offers?
	 *
	 * @param mixed $product Product.
	 * @return WC_Product[] Offers, or an empty array.
	 */
	public static function offers_for( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return array();
		}
		return self::get_offer_products( $product );
	}

	/**
	 * Output the box on the product page.
	 */
	public function render() {
		global $product;
		self::render_box( $product );
	}

	/**
	 * Output the box for a product (product page, tab, block or shortcode).
	 *
	 * @param WC_Product $product Main product.
	 * @param array|null $ui      Appearance from TF_Bundles_Settings::ui(); null = store settings.
	 * @return bool Whether anything was shown.
	 */
	public static function render_box( $product, $ui = null ) {
		$offers = self::offers_for( $product );
		if ( ! $offers ) {
			return false;
		}

		TF_Bundles_Plugin::enqueue_frontend_assets();

		wc_get_template(
			'single-product/ipb-fbt.php',
			array(
				'product'  => $product,
				'offers'   => $offers,
				'discount' => min( 100, max( 0, (float) $product->get_meta( '_tf_bundles_fbt_discount' ) ) ),
				'ui'       => is_array( $ui ) ? $ui : TF_Bundles_Settings::ui(),
			),
			'',
			TF_BUNDLES_PATH . 'templates/'
		);

		return true;
	}

	/**
	 * Show the box in its own product tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		global $product;

		if ( self::offers_for( $product ) ) {
			$tabs['tf_bundles_fbt'] = array(
				'title'    => TF_Bundles_Settings::label( 'fbt_title' ),
				'priority' => 25,
				'callback' => array( $this, 'render' ),
			);
		}

		return $tabs;
	}

	/**
	 * AJAX: add the main product and the ticked offers to the cart.
	 */
	public function ajax_add() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'tf_bundles_fbt_add' ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page and try again.', 'thefareed-bundle-builder-for-woocommerce' ) ), 403 );
		}

		$main_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$main    = wc_get_product( $main_id );

		if ( ! $main || ! $main->is_type( 'simple' ) ) {
			wp_send_json_error( array( 'message' => __( 'This product is not available.', 'thefareed-bundle-builder-for-woocommerce' ) ) );
		}

		$allowed   = array_map(
			static function ( $product ) {
				return $product->get_id();
			},
			self::get_offer_products( $main )
		);
		$requested = isset( $_POST['items'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['items'] ) ) : array();
		$extra_ids = array_values( array_intersect( $requested, $allowed ) );

		$data = array(
			'tf_bundles_fbt' => array(
				'group'    => wp_generate_uuid4(),
				'discount' => min( 100, max( 0, (float) $main->get_meta( '_tf_bundles_fbt_discount' ) ) ),
			),
		);

		$added = 0;
		foreach ( array_merge( array( $main_id ), $extra_ids ) as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}

			$product_id   = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
			$variation_id = $product->is_type( 'variation' ) ? $product->get_id() : 0;
			$attributes   = $variation_id ? wc_get_product_variation_attributes( $variation_id ) : array();

			if ( ! apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, 1, $variation_id, $attributes ) ) {
				continue;
			}
			if ( false !== WC()->cart->add_to_cart( $product_id, 1, $variation_id, $attributes, $data ) ) {
				++$added;
			}
		}

		$errors = wc_get_notices( 'error' );
		wc_clear_notices();

		if ( ! $added ) {
			$message = $errors ? wp_strip_all_tags( $errors[0]['notice'] ) : __( 'Sorry, these products could not be added to your cart.', 'thefareed-bundle-builder-for-woocommerce' );
			wp_send_json_error( array( 'message' => $message ) );
		}

		WC()->cart->calculate_totals();

		ob_start();
		woocommerce_mini_cart();
		$mini_cart = ob_get_clean();

		wp_send_json_success(
			array(
				'message'   => sprintf(
					/* translators: %d: number of products */
					_n( '%d product added to your cart.', '%d products added to your cart.', $added, 'thefareed-bundle-builder-for-woocommerce' ),
					$added
				),
				'errors'    => array_map(
					static function ( $error ) {
						return wp_strip_all_tags( $error['notice'] );
					},
					$errors
				),
				'cart_url'  => wc_get_cart_url(),
				'fragments' => apply_filters(
					'woocommerce_add_to_cart_fragments',
					array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>' )
				),
				'cart_hash' => WC()->cart->get_cart_hash(),
			)
		);
	}

	/**
	 * Discount every item of a group while at least two of its items are in the cart.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function apply_discounts( $cart ) {
		$groups = array();

		foreach ( $cart->cart_contents as $item ) {
			if ( ! empty( $item['tf_bundles_fbt']['group'] ) ) {
				$group            = $item['tf_bundles_fbt']['group'];
				$groups[ $group ] = isset( $groups[ $group ] ) ? $groups[ $group ] + 1 : 1;
			}
		}

		if ( ! $groups ) {
			return;
		}

		foreach ( $cart->cart_contents as $key => $item ) {
			if ( empty( $item['tf_bundles_fbt']['group'] ) || empty( $item['data'] ) ) {
				continue;
			}

			if ( ! isset( $this->base_prices[ $key ] ) ) {
				$this->base_prices[ $key ] = (float) $item['data']->get_price();
			}

			$base     = $this->base_prices[ $key ];
			$discount = (float) $item['tf_bundles_fbt']['discount'];
			$active   = $discount > 0 && $groups[ $item['tf_bundles_fbt']['group'] ] >= 2;

			$item['data']->set_price( $active ? $base * ( 1 - $discount / 100 ) : $base );
		}
	}

	/**
	 * Show the discount under discounted items.
	 *
	 * @param array $data      Item data.
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function item_data( $data, $cart_item ) {
		if ( empty( $cart_item['tf_bundles_fbt']['discount'] ) || ! WC()->cart ) {
			return $data;
		}

		$count = 0;
		foreach ( WC()->cart->cart_contents as $item ) {
			if ( ! empty( $item['tf_bundles_fbt']['group'] ) && $item['tf_bundles_fbt']['group'] === $cart_item['tf_bundles_fbt']['group'] ) {
				++$count;
			}
		}

		if ( $count >= 2 ) {
			$data[] = array(
				'key'   => __( 'Bought together', 'thefareed-bundle-builder-for-woocommerce' ),
				/* translators: %s: discount percentage */
				'value' => sprintf( __( '%s%% off', 'thefareed-bundle-builder-for-woocommerce' ), wc_format_localized_decimal( $cart_item['tf_bundles_fbt']['discount'] ) ),
			);
		}

		return $data;
	}
}
