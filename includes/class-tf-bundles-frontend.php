<?php
/**
 * Single product page output for bundles.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the bundle add-to-cart form.
 */
class TF_Bundles_Frontend {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_' . TF_Bundles_Plugin::PRODUCT_TYPE . '_add_to_cart', array( $this, 'add_to_cart_form' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 20 );
	}

	/**
	 * Load the stylesheet on WooCommerce pages (cart rows and order details are indented).
	 */
	public function enqueue_styles() {
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			wp_enqueue_style( 'tf-bundles-frontend' );
		}
	}

	/**
	 * Output the form.
	 */
	public function add_to_cart_form() {
		global $product;

		if ( TF_Bundles_Helpers::is_bundle( $product ) ) {
			self::render( $product );
		}
	}

	/**
	 * Output a bundle form (product page, block or shortcode).
	 *
	 * @param TF_Bundles_Product $bundle      Bundle.
	 * @param array|null            $ui          Appearance from TF_Bundles_Settings::ui(); null = store settings.
	 * @param string|null           $form_action Form action URL; null = the product page.
	 */
	public static function render( $bundle, $ui = null, $form_action = null ) {
		TF_Bundles_Plugin::enqueue_frontend_assets();

		$ui        = is_array( $ui ) ? $ui : TF_Bundles_Settings::ui();
		$js_config = self::js_config( $bundle );

		$js_config['you_save'] = $ui['labels']['you_save'];

		wc_get_template(
			'single-product/add-to-cart/ipb-bundle.php',
			array(
				'product'     => $bundle,
				'items'       => self::prepare_items( $bundle ),
				'js_config'   => $js_config,
				'ui'          => $ui,
				'form_action' => $form_action,
			),
			'',
			TF_BUNDLES_PATH . 'templates/'
		);
	}

	/**
	 * Settings the script needs.
	 *
	 * @param TF_Bundles_Product $bundle Bundle.
	 * @return array
	 */
	private static function js_config( $bundle ) {
		$discount = $bundle->get_discount();
		if ( 'fixed' === $bundle->get_discount_type() ) {
			$discount = wc_get_price_to_display( $bundle, array( 'price' => $discount ) );
		}

		return array(
			'mode'          => $bundle->get_bundle_mode(),
			'pricing'       => $bundle->get_pricing_mode(),
			'discount_type' => $bundle->get_discount_type(),
			'discount'      => (float) $discount,
			'fixed_price'   => 'fixed' === $bundle->get_pricing_mode() ? (float) wc_get_price_to_display( $bundle ) : 0,
			'mm_min'        => $bundle->get_mm_min(),
			'mm_max'        => $bundle->get_mm_max(),
		);
	}

	/**
	 * Turn stored items into display data.
	 *
	 * @param TF_Bundles_Product $bundle Bundle.
	 * @return array[]
	 */
	private static function prepare_items( $bundle ) {
		$items = array();

		foreach ( $bundle->get_bundle_items() as $item ) {
			$product = wc_get_product( $item['product_id'] );
			// Products hidden from the catalog are still shown inside the bundle, just without a link.
			if ( ! $product || 'trash' === $product->get_status() ) {
				continue;
			}

			$row = array(
				'id'          => $item['id'],
				'product'     => $product,
				'name'        => $product->get_name(),
				'permalink'   => $product->is_visible() ? $product->get_permalink() : '',
				'image'       => $product->get_image( 'woocommerce_gallery_thumbnail' ),
				'qty'         => max( 1, $item['qty'] ),
				'max'         => $item['qty'],
				'optional'    => $item['optional'],
				'is_variable' => $product->is_type( 'variable' ),
				'variations'  => array(),
				'price'       => 0,
				'regular'     => 0,
				'price_html'  => '',
				'available'   => $product->is_purchasable() && $product->is_in_stock(),
			);

			if ( $row['is_variable'] ) {
				foreach ( TF_Bundles_Helpers::get_bundle_variations( $product ) as $variation ) {
					list( $price, $regular ) = TF_Bundles_Helpers::get_unit_prices( $variation );

					$display_price   = wc_get_price_to_display( $variation, array( 'price' => $price ) );
					$display_regular = wc_get_price_to_display( $variation, array( 'price' => $regular ) );
					$in_stock        = $variation->is_in_stock();

					$row['variations'][] = array(
						'id'         => $variation->get_id(),
						'label'      => wc_get_formatted_variation( $variation, true, true, false ),
						'price'      => $display_price,
						'regular'    => $display_regular,
						'price_html' => $variation->get_price_html(),
						'in_stock'   => $in_stock,
						'max'        => TF_Bundles_Helpers::max_purchasable( $variation ),
					);
				}

				$row['available']  = $row['available'] && ! empty( $row['variations'] );
				$row['price_html'] = $product->get_price_html();
			} else {
				list( $price, $regular ) = TF_Bundles_Helpers::get_unit_prices( $product );

				$row['price']      = wc_get_price_to_display( $product, array( 'price' => $price ) );
				$row['regular']    = wc_get_price_to_display( $product, array( 'price' => $regular ) );
				$row['price_html'] = $product->get_price_html();
				$row['stock_max']  = TF_Bundles_Helpers::max_purchasable( $product );
			}

			$items[] = $row;
		}

		return $items;
	}
}
