<?php
/**
 * Pricing and availability helpers.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stateless helpers shared by the front end, cart and admin.
 */
class TF_Bundles_Helpers {

	/**
	 * Is this product a bundle?
	 *
	 * @param mixed $product Product.
	 * @return bool
	 */
	public static function is_bundle( $product ) {
		return $product instanceof TF_Bundles_Product;
	}

	/**
	 * A variation can only go in a bundle when every attribute has a value ("Any …" cannot).
	 *
	 * @param WC_Product $variation Variation.
	 * @return bool
	 */
	public static function variation_is_fully_defined( $variation ) {
		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			return false;
		}
		foreach ( $variation->get_variation_attributes() as $value ) {
			if ( '' === $value ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Variations a customer can pick for a bundled variable product.
	 *
	 * @param WC_Product $product Variable product.
	 * @return WC_Product_Variation[]
	 */
	public static function get_bundle_variations( $product ) {
		$variations = array();

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( $variation && $variation->is_purchasable() && $variation->variation_is_visible() && self::variation_is_fully_defined( $variation ) ) {
				$variations[] = $variation;
			}
		}

		return $variations;
	}

	/**
	 * Lowest raw price and its regular price for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return float[] [ price, regular ]
	 */
	public static function get_unit_prices( $product ) {
		if ( $product->is_type( 'variable' ) ) {
			$price   = 0.0;
			$regular = 0.0;
			$found   = false;

			foreach ( self::get_bundle_variations( $product ) as $variation ) {
				if ( ! $variation->is_in_stock() ) {
					continue;
				}
				list( $v_price, $v_regular ) = self::get_unit_prices( $variation );
				if ( ! $found || $v_price < $price ) {
					$price   = $v_price;
					$regular = $v_regular;
					$found   = true;
				}
			}

			return array( $price, $regular );
		}

		$price   = (float) $product->get_price();
		$regular = $product->get_regular_price();
		$regular = '' === $regular ? $price : (float) $regular;

		return array( $price, max( $price, $regular ) );
	}

	/**
	 * Apply the bundle discount to a calculated total.
	 *
	 * @param TF_Bundles_Product $bundle Bundle.
	 * @param float                 $total  Undiscounted total.
	 * @return float
	 */
	public static function apply_discount( $bundle, $total ) {
		$discount = $bundle->get_discount();

		if ( $discount <= 0 ) {
			return (float) $total;
		}

		if ( 'percent' === $bundle->get_discount_type() ) {
			$total = $total * ( 1 - $discount / 100 );
		} else {
			$total = $total - $discount;
		}

		return max( 0.0, (float) $total );
	}

	/**
	 * Cheapest possible configuration price (raw, before tax display adjustments).
	 *
	 * @param TF_Bundles_Product $bundle Bundle.
	 * @return float[] [ 'min' => discounted, 'min_regular' => undiscounted regular ]
	 */
	public static function get_price_range( $bundle ) {
		$min     = 0.0;
		$regular = 0.0;

		if ( $bundle->is_mix_match() ) {
			$units = array();

			foreach ( $bundle->get_bundle_items() as $item ) {
				$product = wc_get_product( $item['product_id'] );
				if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
					continue;
				}
				list( $price, $reg ) = self::get_unit_prices( $product );
				$count               = $item['qty'] > 0 ? min( $item['qty'], $bundle->get_mm_min() ) : $bundle->get_mm_min();
				for ( $i = 0; $i < $count; $i++ ) {
					$units[] = array( $price, $reg );
				}
			}

			usort(
				$units,
				static function ( $a, $b ) {
					return $a[0] <=> $b[0];
				}
			);

			foreach ( array_slice( $units, 0, $bundle->get_mm_min() ) as $unit ) {
				$min     += $unit[0];
				$regular += $unit[1];
			}
		} else {
			foreach ( $bundle->get_bundle_items() as $item ) {
				if ( $item['optional'] ) {
					continue;
				}
				$product = wc_get_product( $item['product_id'] );
				if ( ! $product ) {
					continue;
				}
				list( $price, $reg ) = self::get_unit_prices( $product );
				$qty                 = max( 1, $item['qty'] );
				$min                += $price * $qty;
				$regular            += $reg * $qty;
			}
		}

		return array(
			'min'         => self::apply_discount( $bundle, $min ),
			'min_regular' => $regular,
		);
	}

	/**
	 * Raw price of one bundle for a specific configuration.
	 *
	 * @param TF_Bundles_Product $bundle Bundle.
	 * @param array                 $config Config with an 'items' array.
	 * @return float
	 */
	public static function get_config_price( $bundle, $config ) {
		if ( 'fixed' === $bundle->get_pricing_mode() ) {
			$fresh = wc_get_product( $bundle->get_id() );
			return $fresh ? (float) $fresh->get_price() : (float) $bundle->get_price();
		}

		$total = 0.0;
		$items = isset( $config['items'] ) && is_array( $config['items'] ) ? $config['items'] : array();

		foreach ( $items as $line ) {
			$product = wc_get_product( ! empty( $line['variation_id'] ) ? $line['variation_id'] : $line['product_id'] );
			if ( $product ) {
				$total += (float) $product->get_price() * absint( $line['qty'] );
			}
		}

		return self::apply_discount( $bundle, $total );
	}

	/**
	 * Can the required items currently be bought?
	 *
	 * @param TF_Bundles_Product $bundle Bundle.
	 * @return bool
	 */
	public static function bundle_items_available( $bundle ) {
		$items = $bundle->get_bundle_items();
		if ( ! $items ) {
			return false;
		}

		if ( $bundle->is_mix_match() ) {
			$units = 0;
			foreach ( $items as $item ) {
				$units += self::available_units( $item );
				if ( $units >= $bundle->get_mm_min() ) {
					return true;
				}
			}
			return false;
		}

		foreach ( $items as $item ) {
			if ( $item['optional'] ) {
				continue;
			}
			if ( self::available_units( $item ) < max( 1, $item['qty'] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * How many units of a bundled item can be bought (capped at what the bundle allows).
	 *
	 * @param array $item Bundle item.
	 * @return int
	 */
	private static function available_units( $item ) {
		$product = wc_get_product( $item['product_id'] );
		$cap     = $item['qty'] > 0 ? $item['qty'] : PHP_INT_MAX;

		if ( ! $product || ! $product->is_purchasable() ) {
			return 0;
		}

		if ( $product->is_type( 'variable' ) ) {
			$best = 0;
			foreach ( self::get_bundle_variations( $product ) as $variation ) {
				$best = max( $best, self::stock_units( $variation, $cap ) );
			}
			return $best;
		}

		return self::stock_units( $product, $cap );
	}

	/**
	 * Units in stock, capped.
	 *
	 * @param WC_Product $product Product.
	 * @param int        $cap     Cap.
	 * @return int
	 */
	private static function stock_units( $product, $cap ) {
		if ( ! $product->is_in_stock() ) {
			return 0;
		}
		if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
			return (int) min( $cap, max( 0, (int) $product->get_stock_quantity() ) );
		}
		return $cap;
	}

	/**
	 * Most units a customer may add for one product (null = no limit).
	 *
	 * @param WC_Product $product Product.
	 * @return int|null
	 */
	public static function max_purchasable( $product ) {
		if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
			return max( 0, (int) $product->get_stock_quantity() );
		}
		return null;
	}

	/**
	 * Plain-text price (for <option> labels).
	 *
	 * @param float $price Display price.
	 * @return string
	 */
	public static function plain_price( $price ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $price ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
	}
}
