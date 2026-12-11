<?php
/**
 * [tf_bundles] and [tf_bundles_fbt] shortcodes, and the Product Bundle block.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Show bundles and "bought together" boxes anywhere.
 */
class TF_Bundles_Shortcodes {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_shortcode( 'tf_bundles', array( $this, 'bundle_shortcode' ) );
		add_shortcode( 'tf_bundles_fbt', array( $this, 'fbt_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Attributes shared by both shortcodes.
	 *
	 * @return array
	 */
	private static function common_defaults() {
		return array(
			'id'           => 0,
			'layout'       => '',
			'button_text'  => '',
			'button_style' => '',
			'full_width'   => '',
			'primary'      => '',
			'secondary'    => '',
			'radius'       => '',
			'show_images'  => '',
			'show_savings' => '',
		);
	}

	/**
	 * Turn shortcode attributes into TF_Bundles_Settings::ui() overrides.
	 *
	 * @param array $atts Attributes.
	 * @return array
	 */
	private static function overrides( $atts ) {
		$o = array(
			'layout'       => sanitize_key( $atts['layout'] ),
			'button_style' => sanitize_key( $atts['button_style'] ),
			'button_full'  => self::bool_att( $atts['full_width'] ),
			'primary'      => (string) sanitize_hex_color( $atts['primary'] ),
			'secondary'    => (string) sanitize_hex_color( $atts['secondary'] ),
			'radius'       => '' === $atts['radius'] ? '' : absint( $atts['radius'] ),
			'show_images'  => self::bool_att( $atts['show_images'] ),
			'show_savings' => self::bool_att( $atts['show_savings'] ),
			'labels'       => array(),
		);
		if ( isset( $atts['show_badge'] ) ) {
			$o['show_badge'] = self::bool_att( $atts['show_badge'] );
		}
		return $o;
	}

	/**
	 * "yes"/"no" style attribute to an override value ('' = use the store setting).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function bool_att( $value ) {
		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( 'yes', 'true', '1', 'on', 'show' ), true ) ) {
			return 'yes';
		}
		if ( in_array( $value, array( 'no', 'false', '0', 'off', 'hide' ), true ) ) {
			return 'no';
		}
		return '';
	}

	/**
	 * A short message for editors when a shortcode cannot show anything.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	private static function editor_notice( $message ) {
		if ( ! current_user_can( 'edit_products' ) ) {
			return '';
		}
		return '<p class="ipb-editor-notice"><em>' . esc_html( $message ) . '</em></p>';
	}

	/**
	 * Store notices (e.g. "added to cart") on pages that do not print them.
	 *
	 * @return string
	 */
	private static function notices() {
		if ( is_product() || is_cart() || is_checkout() || ! function_exists( 'wc_print_notices' ) || ! WC()->session ) {
			return '';
		}
		return (string) wc_print_notices( true );
	}

	/**
	 * Optional product name and price above the form.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private static function header( $product ) {
		$link = $product->is_visible() ? $product->get_permalink() : '';
		$name = esc_html( $product->get_name() );

		return '<div class="ipb-embed__header"><h3 class="ipb-embed__title">'
			. ( $link ? '<a href="' . esc_url( $link ) . '">' . $name . '</a>' : $name )
			. '</h3><p class="price">' . wp_kses_post( $product->get_price_html() ) . '</p></div>';
	}

	/**
	 * Run a render callback with the global $product set, and capture its output.
	 *
	 * @param WC_Product $product  Product.
	 * @param callable   $callback Callback.
	 * @return string
	 */
	private static function capture( $product, $callback ) {
		$previous           = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's own global; restored below.

		ob_start();
		call_user_func( $callback );
		$html = ob_get_clean();

		$GLOBALS['product'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		return $html;
	}

	/**
	 * [tf_bundles id="123"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function bundle_shortcode( $atts ) {
		$atts = shortcode_atts(
			self::common_defaults() + array(
				'show_title' => '',
				'show_badge' => '',
			),
			$atts,
			'tf_bundles'
		);

		$product = $atts['id'] ? wc_get_product( absint( $atts['id'] ) ) : null;
		if ( ! $product && ! absint( $atts['id'] ) && isset( $GLOBALS['product'] ) ) {
			$product = $GLOBALS['product'];
		}
		if ( ! TF_Bundles_Helpers::is_bundle( $product ) ) {
			return self::editor_notice( __( 'TheFareed Bundle Builder: no bundle found. Check the id in the shortcode or block.', 'thefareed-bundle-builder-for-woocommerce' ) );
		}
		if ( 'publish' !== $product->get_status() && ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return '';
		}

		$ui = TF_Bundles_Settings::ui( self::overrides( $atts ) );
		if ( '' !== trim( $atts['button_text'] ) ) {
			$ui['button_text'] = sanitize_text_field( $atts['button_text'] );
		}

		$is_own_page = is_singular( 'product' ) && get_queried_object_id() === $product->get_id();
		$show_title  = 'no' !== self::bool_att( $atts['show_title'] ) && ! $is_own_page;

		$html = self::capture(
			$product,
			static function () use ( $product, $ui, $is_own_page ) {
				TF_Bundles_Frontend::render( $product, $ui, $is_own_page ? null : '' );
			}
		);

		return '<div class="ipb-embed ipb-embed--bundle">' . self::notices() . ( $show_title ? self::header( $product ) : '' ) . $html . '</div>';
	}

	/**
	 * [tf_bundles_fbt id="45"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function fbt_shortcode( $atts ) {
		$atts = shortcode_atts(
			self::common_defaults() + array(
				'title' => '',
				'note'  => '',
			),
			$atts,
			'tf_bundles_fbt'
		);

		$product = $atts['id'] ? wc_get_product( absint( $atts['id'] ) ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		if ( ! $product instanceof WC_Product ) {
			return self::editor_notice( __( 'TheFareed Bundle Builder: no product found. Check the id in the shortcode or block.', 'thefareed-bundle-builder-for-woocommerce' ) );
		}
		if ( ! TF_Bundles_FBT::offers_for( $product ) ) {
			return self::editor_notice( __( 'TheFareed Bundle Builder: this product has no "Frequently bought together" products, or it is not a simple product.', 'thefareed-bundle-builder-for-woocommerce' ) );
		}

		$overrides = self::overrides( $atts );
		foreach ( array(
			'button_text' => 'fbt_button',
			'title'       => 'fbt_title',
			'note'        => 'fbt_note',
		) as $att => $label ) {
			if ( '' !== trim( $atts[ $att ] ) ) {
				$overrides['labels'][ $label ] = sanitize_text_field( $atts[ $att ] );
			}
		}
		$ui = TF_Bundles_Settings::ui( $overrides );

		$html = self::capture(
			$product,
			static function () use ( $product, $ui ) {
				TF_Bundles_FBT::render_box( $product, $ui );
			}
		);

		return '<div class="ipb-embed ipb-embed--fbt">' . self::notices() . $html . '</div>';
	}

	/* -----------------------------------------------------------------
	 * Block.
	 * -------------------------------------------------------------- */

	/**
	 * Register the Product Bundle block (rendered on the server, no build step).
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			TF_BUNDLES_PATH . 'blocks/product-bundle',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'tf-bundles-product-bundle-editor-script', 'thefareed-bundle-builder-for-woocommerce' );
		}
	}

	/**
	 * Block output.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		$a    = wp_parse_args(
			$attributes,
			array(
				'display'     => 'bundle',
				'productId'   => 0,
				'layout'      => '',
				'buttonStyle' => '',
				'buttonText'  => '',
				'title'       => '',
				'primary'     => '',
				'secondary'   => '',
				'showImages'  => '',
				'showSavings' => '',
				'showTitle'   => '',
			)
		);
		$atts = array(
			'id'           => absint( $a['productId'] ),
			'layout'       => $a['layout'],
			'button_style' => $a['buttonStyle'],
			'button_text'  => $a['buttonText'],
			'primary'      => $a['primary'],
			'secondary'    => $a['secondary'],
			'show_images'  => $a['showImages'],
			'show_savings' => $a['showSavings'],
		);

		if ( 'fbt' === $a['display'] ) {
			$atts['title'] = $a['title'];
			$html          = $this->fbt_shortcode( $atts );
		} else {
			$atts['show_title'] = $a['showTitle'];
			$html               = $this->bundle_shortcode( $atts );
		}

		if ( '' === $html ) {
			return '';
		}

		$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes() : '';
		return '<div ' . $wrapper . '>' . $html . '</div>';
	}
}
