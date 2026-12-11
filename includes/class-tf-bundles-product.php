<?php
/**
 * Bundle product type.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * A product made of other products.
 *
 * Settings live in post meta:
 *  _tf_bundles_mode           fixed | mix_match
 *  _tf_bundles_pricing        sum | fixed
 *  _tf_bundles_discount_type  percent | fixed
 *  _tf_bundles_discount       float
 *  _tf_bundles_mm_min         int  (Mix & Match minimum total quantity)
 *  _tf_bundles_mm_max         int  (Mix & Match maximum total quantity, 0 = no limit)
 *  _tf_bundles_items          array keyed by item id: product_id, qty, optional
 */
class TF_Bundles_Product extends WC_Product {

	/**
	 * Per-request cache for the availability check.
	 *
	 * @var bool|null
	 */
	private $tf_bundles_available = null;

	/**
	 * Per-request cache for the cheapest price.
	 *
	 * @var array|null
	 */
	private $tf_bundles_range = null;

	/**
	 * Product type.
	 *
	 * @return string
	 */
	public function get_type() {
		return TF_Bundles_Plugin::PRODUCT_TYPE;
	}

	/* -----------------------------------------------------------------
	 * Bundle settings.
	 * -------------------------------------------------------------- */

	/**
	 * Fixed bundle or Mix & Match.
	 *
	 * @return string
	 */
	public function get_bundle_mode() {
		$mode = $this->get_meta( '_tf_bundles_mode' );
		return 'mix_match' === $mode ? 'mix_match' : 'fixed';
	}

	/**
	 * Whether this is a Mix & Match bundle.
	 *
	 * @return bool
	 */
	public function is_mix_match() {
		return 'mix_match' === $this->get_bundle_mode();
	}

	/**
	 * Price calculated from items ("sum") or set by hand ("fixed").
	 *
	 * @return string
	 */
	public function get_pricing_mode() {
		return 'fixed' === $this->get_meta( '_tf_bundles_pricing' ) ? 'fixed' : 'sum';
	}

	/**
	 * Discount type for calculated pricing.
	 *
	 * @return string
	 */
	public function get_discount_type() {
		return 'fixed' === $this->get_meta( '_tf_bundles_discount_type' ) ? 'fixed' : 'percent';
	}

	/**
	 * Discount amount for calculated pricing.
	 *
	 * @return float
	 */
	public function get_discount() {
		$discount = (float) $this->get_meta( '_tf_bundles_discount' );
		if ( 'percent' === $this->get_discount_type() ) {
			$discount = min( 100, $discount );
		}
		return max( 0, $discount );
	}

	/**
	 * Mix & Match minimum quantity.
	 *
	 * @return int
	 */
	public function get_mm_min() {
		return max( 1, absint( $this->get_meta( '_tf_bundles_mm_min' ) ) );
	}

	/**
	 * Mix & Match maximum quantity (0 = unlimited).
	 *
	 * @return int
	 */
	public function get_mm_max() {
		$max = absint( $this->get_meta( '_tf_bundles_mm_max' ) );
		return ( $max && $max < $this->get_mm_min() ) ? $this->get_mm_min() : $max;
	}

	/**
	 * Bundled items, keyed by item id.
	 *
	 * @return array[]
	 */
	public function get_bundle_items() {
		$raw   = $this->get_meta( '_tf_bundles_items' );
		$items = array();

		if ( ! is_array( $raw ) ) {
			return $items;
		}

		foreach ( $raw as $key => $item ) {
			$item = self::normalize_item( $item, $key );
			if ( $item ) {
				$items[ $item['id'] ] = $item;
			}
		}

		return $items;
	}

	/**
	 * Clean up a stored item.
	 *
	 * @param mixed      $item Raw item.
	 * @param string|int $key  Array key, used as a fallback id.
	 * @return array|null
	 */
	public static function normalize_item( $item, $key = '' ) {
		if ( ! is_array( $item ) || empty( $item['product_id'] ) ) {
			return null;
		}

		$id = isset( $item['id'] ) ? sanitize_key( $item['id'] ) : '';
		if ( '' === $id ) {
			$id = sanitize_key( 'i' . $key );
		}

		return array(
			'id'         => $id,
			'product_id' => absint( $item['product_id'] ),
			'qty'        => isset( $item['qty'] ) ? absint( $item['qty'] ) : 1,
			'optional'   => ! empty( $item['optional'] ),
		);
	}

	/**
	 * Whether the customer has choices to make (so prices start "From").
	 *
	 * @return bool
	 */
	public function is_configurable() {
		if ( $this->is_mix_match() ) {
			return true;
		}
		foreach ( $this->get_bundle_items() as $item ) {
			if ( $item['optional'] ) {
				return true;
			}
			$product = wc_get_product( $item['product_id'] );
			if ( $product && $product->is_type( 'variable' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Cheapest configuration price, cached for this request.
	 *
	 * @return float[] [ 'min', 'min_regular' ]
	 */
	public function get_bundle_price_range() {
		if ( null === $this->tf_bundles_range ) {
			$this->tf_bundles_range = TF_Bundles_Helpers::get_price_range( $this );
		}
		return $this->tf_bundles_range;
	}

	/* -----------------------------------------------------------------
	 * WooCommerce overrides.
	 * -------------------------------------------------------------- */

	/**
	 * The container never ships; the bundled items do.
	 *
	 * @return bool
	 */
	public function needs_shipping() {
		return false;
	}

	/**
	 * Purchasable when it has items and, with fixed pricing, a price.
	 *
	 * @return bool
	 */
	public function is_purchasable() {
		$purchasable = $this->exists()
			&& ( 'publish' === $this->get_status() || current_user_can( 'edit_post', $this->get_id() ) )
			&& ! empty( $this->get_bundle_items() );

		if ( $purchasable && 'fixed' === $this->get_pricing_mode() ) {
			$purchasable = '' !== $this->get_price();
		}

		return apply_filters( 'woocommerce_is_purchasable', $purchasable, $this );
	}

	/**
	 * In stock only if the bundled items can be bought.
	 *
	 * @return bool
	 */
	public function is_in_stock() {
		$in_stock = parent::is_in_stock();

		if ( $in_stock ) {
			if ( null === $this->tf_bundles_available ) {
				$this->tf_bundles_available = TF_Bundles_Helpers::bundle_items_available( $this );
			}
			$in_stock = $this->tf_bundles_available;
		}

		return $in_stock;
	}

	/**
	 * On sale when calculated pricing gives a discount.
	 *
	 * @param string $context Context.
	 * @return bool
	 */
	public function is_on_sale( $context = 'view' ) {
		if ( 'sum' === $this->get_pricing_mode() && 'view' === $context ) {
			$range = $this->get_bundle_price_range();
			return apply_filters( 'woocommerce_product_is_on_sale', $range['min'] < $range['min_regular'], $this );
		}
		return parent::is_on_sale( $context );
	}

	/**
	 * Price HTML for shop and product pages.
	 *
	 * @param string $deprecated Unused.
	 * @return string
	 */
	public function get_price_html( $deprecated = '' ) {
		if ( ! $this->get_bundle_items() ) {
			return '';
		}

		if ( 'fixed' === $this->get_pricing_mode() ) {
			return parent::get_price_html();
		}

		$range   = $this->get_bundle_price_range();
		$min     = wc_get_price_to_display( $this, array( 'price' => $range['min'] ) );
		$regular = wc_get_price_to_display( $this, array( 'price' => $range['min_regular'] ) );

		$html = $min < $regular ? wc_format_sale_price( $regular, $min ) : wc_price( $min );

		if ( $this->is_configurable() ) {
			$html = wc_get_price_html_from_text() . $html;
		}

		$html .= $this->get_price_suffix( $range['min'] );

		return apply_filters( 'woocommerce_get_price_html', $html, $this );
	}

	/**
	 * Shop loop buttons link to the product page, where the bundle is configured.
	 *
	 * @return string
	 */
	public function add_to_cart_url() {
		return apply_filters( 'woocommerce_product_add_to_cart_url', $this->get_permalink(), $this );
	}

	/**
	 * Shop loop button text.
	 *
	 * @return string
	 */
	public function add_to_cart_text() {
		$text = $this->is_purchasable() && $this->is_in_stock()
			? __( 'View bundle', 'thefareed-bundle-builder-for-woocommerce' )
			: __( 'Read more', 'thefareed-bundle-builder-for-woocommerce' );

		return apply_filters( 'woocommerce_product_add_to_cart_text', $text, $this );
	}

	/**
	 * Single product button text.
	 *
	 * @return string
	 */
	public function single_add_to_cart_text() {
		return apply_filters( 'woocommerce_product_single_add_to_cart_text', TF_Bundles_Settings::label( 'bundle_button' ), $this );
	}

	/**
	 * Accessible description for loop buttons.
	 *
	 * @return string
	 */
	public function add_to_cart_description() {
		/* translators: %s: product name */
		$text = __( 'View the &ldquo;%s&rdquo; bundle', 'thefareed-bundle-builder-for-woocommerce' );
		return apply_filters( 'woocommerce_product_add_to_cart_description', sprintf( $text, $this->get_name() ), $this );
	}
}
