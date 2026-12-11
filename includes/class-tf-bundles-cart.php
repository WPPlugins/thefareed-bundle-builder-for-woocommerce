<?php
/**
 * Cart behaviour for bundles.
 *
 * A bundle in the cart is one "container" line (carries the bundle price) plus one
 * "child" line per bundled product (price 0, real stock is deducted from these).
 *
 * Container cart item keys:  tf_bundles_config   => [ 'items' => [ item_id => [ product_id, variation_id, qty ] ] ]
 *                            tf_bundles_children => [ child cart keys ]
 * Child cart item keys:      tf_bundles_bundled_by => container cart key
 *                            tf_bundles_item_id    => bundle item id
 *                            tf_bundles_qty        => quantity per one bundle
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart handling.
 */
class TF_Bundles_Cart {

	/**
	 * Configurations validated during this request, keyed by product id.
	 *
	 * @var array
	 */
	private $validated = array();

	/**
	 * True while children are being added.
	 *
	 * @var bool
	 */
	private $adding_children = false;

	/**
	 * Keys currently being removed (stops recursion).
	 *
	 * @var array
	 */
	private $removing = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Adding.
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 6 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 4 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'add_children' ), 10, 6 );

		// Prices.
		add_filter( 'woocommerce_add_cart_item', array( $this, 'apply_item_price' ), 20 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'apply_item_price' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'before_calculate_totals' ), 20 );

		// Keeping containers and children together.
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'remove_orphans' ), 5 );
		add_action( 'woocommerce_after_cart_item_quantity_update', array( $this, 'sync_child_quantities' ), 10, 4 );
		add_action( 'woocommerce_before_cart_item_quantity_zero', array( $this, 'quantity_zero' ), 10, 2 );
		add_action( 'woocommerce_cart_item_removed', array( $this, 'item_removed' ), 10, 2 );
		add_action( 'woocommerce_cart_item_restored', array( $this, 'item_restored' ), 10, 2 );
		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_cart_update' ), 10, 4 );

		// Display.
		add_filter( 'woocommerce_cart_item_class', array( $this, 'item_class' ), 10, 3 );
		add_filter( 'woocommerce_mini_cart_item_class', array( $this, 'item_class' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_quantity', array( $this, 'child_quantity' ), 10, 3 );
		add_filter( 'woocommerce_widget_cart_item_quantity', array( $this, 'child_widget_quantity' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_remove_link', array( $this, 'child_remove_link' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_price', array( $this, 'child_price' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'child_price' ), 10, 2 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 10, 2 );
		add_filter( 'woocommerce_cart_contents_count', array( $this, 'contents_count' ) );

		// Order again.
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'order_again_item_data' ), 10, 2 );
	}

	/* -----------------------------------------------------------------
	 * Adding to cart.
	 * -------------------------------------------------------------- */

	/**
	 * Validate the posted configuration.
	 *
	 * @param bool  $passed         Passed so far.
	 * @param int   $product_id     Product id.
	 * @param int   $quantity       Quantity.
	 * @param int   $variation_id   Variation id.
	 * @param array $variations     Variation attributes.
	 * @param array $cart_item_data Extra data (only passed by "order again").
	 * @return bool
	 */
	public function validate_add_to_cart( $passed, $product_id, $quantity, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
		if ( ! empty( $cart_item_data['tf_bundles_order_again_skip'] ) ) {
			$this->order_again_notice();
			return false;
		}

		if ( ! $passed ) {
			return $passed;
		}

		$product = wc_get_product( $product_id );
		if ( ! TF_Bundles_Helpers::is_bundle( $product ) ) {
			return $passed;
		}

		$config = $this->get_posted_config( $product, $quantity );
		if ( is_wp_error( $config ) ) {
			wc_add_notice( $config->get_error_message(), 'error' );
			return false;
		}

		$this->validated[ $product->get_id() ] = $config;
		return true;
	}

	/**
	 * Read and check the customer's choices from the request.
	 *
	 * @param TF_Bundles_Product $bundle   Bundle.
	 * @param int                   $quantity Number of bundles.
	 * @return array|WP_Error
	 */
	public function get_posted_config( $bundle, $quantity = 1 ) {
		$selected   = array();
		$quantities = array();
		$variations = array();

		// The bundle form carries a nonce. Choices are read only when it verifies; a request without
		// one (for example a plain ?add-to-cart= link) is treated as "no choices made".
		if ( isset( $_REQUEST['tf_bundles_nonce'] ) ) {
			if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['tf_bundles_nonce'] ) ), 'tf_bundles_add_to_cart' ) ) {
				return new WP_Error( 'tf_bundles_nonce', __( 'Your session has expired. Please reload the page and try again.', 'thefareed-bundle-builder-for-woocommerce' ) );
			}
			$selected   = isset( $_REQUEST['tf_bundles_selected'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['tf_bundles_selected'] ) ) : array();
			$quantities = isset( $_REQUEST['tf_bundles_qty'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['tf_bundles_qty'] ) ) : array();
			$variations = isset( $_REQUEST['tf_bundles_variation'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['tf_bundles_variation'] ) ) : array();
		}

		$quantity = max( 1, absint( $quantity ) );
		$items    = $bundle->get_bundle_items();
		$config   = array();
		$units    = 0;

		if ( ! $items ) {
			return new WP_Error( 'tf_bundles_empty', __( 'This bundle has no products.', 'thefareed-bundle-builder-for-woocommerce' ) );
		}

		foreach ( $items as $id => $item ) {
			$product = wc_get_product( $item['product_id'] );
			$name    = $product ? $product->get_name() : __( 'A bundled product', 'thefareed-bundle-builder-for-woocommerce' );

			if ( $bundle->is_mix_match() ) {
				$qty = isset( $quantities[ $id ] ) ? $quantities[ $id ] : 0;
				if ( ! $qty ) {
					continue;
				}
				if ( $item['qty'] > 0 && $qty > $item['qty'] ) {
					/* translators: 1: maximum quantity, 2: product name */
					return new WP_Error( 'tf_bundles_item_max', sprintf( __( 'You can choose up to %1$d of &ldquo;%2$s&rdquo;.', 'thefareed-bundle-builder-for-woocommerce' ), $item['qty'], $name ) );
				}
			} else {
				if ( $item['optional'] && empty( $selected[ $id ] ) ) {
					continue;
				}
				$qty = max( 1, $item['qty'] );
			}

			if ( ! $product || ! $product->is_purchasable() ) {
				/* translators: %s: product name */
				return new WP_Error( 'tf_bundles_unavailable', sprintf( __( '&ldquo;%s&rdquo; is not available right now.', 'thefareed-bundle-builder-for-woocommerce' ), $name ) );
			}

			$variation_id = 0;
			$check        = $product;

			if ( $product->is_type( 'variable' ) ) {
				$variation_id = isset( $variations[ $id ] ) ? $variations[ $id ] : 0;
				$variation    = $variation_id ? wc_get_product( $variation_id ) : null;

				if ( ! $variation || $variation->get_parent_id() !== $product->get_id() || ! $variation->is_purchasable() || ! TF_Bundles_Helpers::variation_is_fully_defined( $variation ) ) {
					/* translators: %s: product name */
					return new WP_Error( 'tf_bundles_variation', sprintf( __( 'Please choose an option for &ldquo;%s&rdquo;.', 'thefareed-bundle-builder-for-woocommerce' ), $name ) );
				}
				$check = $variation;
			} elseif ( ! $product->is_type( array( 'simple', 'variation' ) ) && ! apply_filters( 'tf_bundles_allowed_child_type', false, $product ) ) {
				/* translators: %s: product name */
				return new WP_Error( 'tf_bundles_type', sprintf( __( '&ldquo;%s&rdquo; cannot be sold in a bundle.', 'thefareed-bundle-builder-for-woocommerce' ), $name ) );
			}

			if ( ! $check->is_in_stock() ) {
				/* translators: %s: product name */
				return new WP_Error( 'tf_bundles_stock', sprintf( __( '&ldquo;%s&rdquo; is out of stock.', 'thefareed-bundle-builder-for-woocommerce' ), $check->get_name() ) );
			}

			if ( $check->is_sold_individually() && ( $qty * $quantity > 1 || $this->quantity_in_cart( $check, true ) > 0 ) ) {
				return new WP_Error(
					'tf_bundles_sold_individually',
					/* translators: %s: product name */
					sprintf( __( '&ldquo;%s&rdquo; can only be bought once per order, and it is already in your cart or this bundle needs more than one.', 'thefareed-bundle-builder-for-woocommerce' ), $check->get_name() )
				);
			}

			if ( ! $check->has_enough_stock( $qty * $quantity + $this->quantity_in_cart( $check ) ) ) {
				return new WP_Error(
					'tf_bundles_stock',
					/* translators: 1: product name, 2: stock available */
					sprintf( __( 'There is not enough stock of &ldquo;%1$s&rdquo; for this bundle (%2$s available).', 'thefareed-bundle-builder-for-woocommerce' ), $check->get_name(), wc_format_stock_quantity_for_display( $check->get_stock_quantity(), $check ) )
				);
			}

			$config[ $id ] = array(
				'product_id'   => $product->get_id(),
				'variation_id' => $variation_id,
				'qty'          => $qty,
			);
			$units        += $qty;
		}

		if ( $bundle->is_mix_match() ) {
			if ( $units < $bundle->get_mm_min() ) {
				/* translators: %d: minimum number of items */
				return new WP_Error( 'tf_bundles_mm_min', sprintf( __( 'Please choose at least %d items for this bundle.', 'thefareed-bundle-builder-for-woocommerce' ), $bundle->get_mm_min() ) );
			}
			if ( $bundle->get_mm_max() && $units > $bundle->get_mm_max() ) {
				/* translators: %d: maximum number of items */
				return new WP_Error( 'tf_bundles_mm_max', sprintf( __( 'Please choose no more than %d items for this bundle.', 'thefareed-bundle-builder-for-woocommerce' ), $bundle->get_mm_max() ) );
			}
		} elseif ( ! $config ) {
			return new WP_Error( 'tf_bundles_none', __( 'Please select at least one item.', 'thefareed-bundle-builder-for-woocommerce' ) );
		}

		return apply_filters( 'tf_bundles_posted_config', array( 'items' => $config ), $bundle, $quantity );
	}

	/**
	 * Units of a product already in the cart (bundled or not).
	 *
	 * @param WC_Product $product Product or variation.
	 * @param bool       $always  Count even when the product does not manage stock.
	 * @return int
	 */
	private function quantity_in_cart( $product, $always = false ) {
		if ( ! WC()->cart || ( ! $always && ! $product->managing_stock() ) ) {
			return 0;
		}
		$count = 0;
		$id    = $product->get_id();
		$stock = $product->managing_stock() ? $product->get_stock_managed_by_id() : $id;
		foreach ( WC()->cart->get_cart() as $item ) {
			$line = ! empty( $item['data'] ) ? $item['data'] : null;
			if ( ! $line ) {
				continue;
			}
			$match = $line->get_id() === $id || ( $product->managing_stock() && $line->managing_stock() && $line->get_stock_managed_by_id() === $stock );
			if ( $match ) {
				$count += (int) $item['quantity'];
			}
		}
		return $count;
	}

	/**
	 * Attach the configuration to the container line.
	 *
	 * @param array $data         Cart item data.
	 * @param int   $product_id   Product id.
	 * @param int   $variation_id Variation id.
	 * @param int   $quantity     Quantity.
	 * @return array
	 * @throws Exception When the configuration is not valid (WooCommerce shows the message).
	 */
	public function add_cart_item_data( $data, $product_id, $variation_id = 0, $quantity = 1 ) {
		if ( isset( $data['tf_bundles_bundled_by'] ) || isset( $data['tf_bundles_config'] ) ) {
			return $data;
		}

		$product = wc_get_product( $product_id );
		if ( ! TF_Bundles_Helpers::is_bundle( $product ) ) {
			return $data;
		}

		$config = isset( $this->validated[ $product_id ] ) ? $this->validated[ $product_id ] : $this->get_posted_config( $product, $quantity );
		if ( is_wp_error( $config ) ) {
			throw new Exception( wp_kses_post( $config->get_error_message() ) );
		}

		$data['tf_bundles_config'] = $config;
		return $data;
	}

	/**
	 * After the container is added, add each bundled product as its own line.
	 *
	 * @param string $cart_item_key  Container key.
	 * @param int    $product_id     Product id.
	 * @param int    $quantity       Quantity added.
	 * @param int    $variation_id   Variation id.
	 * @param array  $variation      Attributes.
	 * @param array  $cart_item_data Item data.
	 * @throws Exception When a bundled product cannot be added.
	 */
	public function add_children( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
		if ( empty( $cart_item_data['tf_bundles_config'] ) || $this->adding_children ) {
			return;
		}

		$cart = WC()->cart;

		// The same configuration was already in the cart: WooCommerce merged the
		// quantities and sync_child_quantities() has updated the children.
		if ( ! empty( $cart->cart_contents[ $cart_item_key ]['tf_bundles_children'] ) ) {
			return;
		}

		$this->adding_children = true;
		$children              = array();
		$failed                = false;
		$container_qty         = $cart->cart_contents[ $cart_item_key ]['quantity'];

		$reason                = '';

		foreach ( $cart_item_data['tf_bundles_config']['items'] as $item_id => $line ) {
			$attributes = $line['variation_id'] ? wc_get_product_variation_attributes( $line['variation_id'] ) : array();

			// add_to_cart() throws for some errors (e.g. "sold individually"); treat them like a failed add.
			try {
				$child_key = $cart->add_to_cart(
					$line['product_id'],
					$line['qty'] * $container_qty,
					$line['variation_id'],
					$attributes,
					array(
						'tf_bundles_bundled_by' => $cart_item_key,
						'tf_bundles_item_id'    => $item_id,
						'tf_bundles_qty'        => $line['qty'],
					)
				);
			} catch ( Exception $e ) {
				$child_key = false;
				$reason    = $e->getMessage();
			}

			if ( ! $child_key ) {
				$failed = true;
				break;
			}
			$children[] = $child_key;
		}

		$this->adding_children = false;

		if ( $failed ) {
			foreach ( $children as $child_key ) {
				unset( $cart->cart_contents[ $child_key ] );
			}
			unset( $cart->cart_contents[ $cart_item_key ] );
			if ( $reason ) {
				wc_add_notice( $reason, 'error' );
			}
			throw new Exception( esc_html__( 'Sorry, this bundle could not be added to your cart.', 'thefareed-bundle-builder-for-woocommerce' ) );
		}

		$cart->cart_contents[ $cart_item_key ]['tf_bundles_children'] = $children;
	}

	/* -----------------------------------------------------------------
	 * Prices.
	 * -------------------------------------------------------------- */

	/**
	 * Children cost nothing on their own; the container carries the bundle price.
	 *
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function apply_item_price( $cart_item ) {
		if ( empty( $cart_item['data'] ) || ! $cart_item['data'] instanceof WC_Product ) {
			return $cart_item;
		}

		if ( ! empty( $cart_item['tf_bundles_bundled_by'] ) ) {
			$cart_item['data']->set_price( 0 );
		} elseif ( ! empty( $cart_item['tf_bundles_config'] ) && TF_Bundles_Helpers::is_bundle( $cart_item['data'] ) ) {
			$cart_item['data']->set_price( TF_Bundles_Helpers::get_config_price( $cart_item['data'], $cart_item['tf_bundles_config'] ) );
		}

		return $cart_item;
	}

	/**
	 * Re-apply prices before totals (covers restored items and other plugins' changes).
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function before_calculate_totals( $cart ) {
		foreach ( $cart->cart_contents as $key => $item ) {
			$cart->cart_contents[ $key ] = $this->apply_item_price( $item );
		}
	}

	/* -----------------------------------------------------------------
	 * Keeping containers and children together.
	 * -------------------------------------------------------------- */

	/**
	 * Drop half-bundles left in a session (for example after a product was deleted).
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function remove_orphans( $cart ) {
		foreach ( $cart->cart_contents as $key => $item ) {
			if ( ! empty( $item['tf_bundles_bundled_by'] ) && ! isset( $cart->cart_contents[ $item['tf_bundles_bundled_by'] ] ) ) {
				unset( $cart->cart_contents[ $key ] );
				continue;
			}

			if ( ! empty( $item['tf_bundles_config'] ) ) {
				$children = isset( $item['tf_bundles_children'] ) ? (array) $item['tf_bundles_children'] : array();
				$complete = ! empty( $children );

				foreach ( $children as $child_key ) {
					if ( ! isset( $cart->cart_contents[ $child_key ] ) ) {
						$complete = false;
					}
				}

				if ( ! $complete ) {
					foreach ( $children as $child_key ) {
						unset( $cart->cart_contents[ $child_key ] );
					}
					unset( $cart->cart_contents[ $key ] );
					/* translators: %s: bundle name */
					wc_add_notice( sprintf( __( '&ldquo;%s&rdquo; was removed from your cart because one of its products is no longer available.', 'thefareed-bundle-builder-for-woocommerce' ), $item['data']->get_name() ), 'notice' );
				}
			}
		}
	}

	/**
	 * Children follow the container's quantity.
	 *
	 * @param string  $cart_item_key Key.
	 * @param int     $quantity      New quantity.
	 * @param int     $old_quantity  Old quantity.
	 * @param WC_Cart $cart          Cart.
	 */
	public function sync_child_quantities( $cart_item_key, $quantity, $old_quantity, $cart ) {
		$item = isset( $cart->cart_contents[ $cart_item_key ] ) ? $cart->cart_contents[ $cart_item_key ] : null;
		if ( ! $item || empty( $item['tf_bundles_children'] ) ) {
			return;
		}

		foreach ( $item['tf_bundles_children'] as $child_key ) {
			if ( isset( $cart->cart_contents[ $child_key ] ) ) {
				$per_bundle = max( 1, absint( $cart->cart_contents[ $child_key ]['tf_bundles_qty'] ) );
				$cart->cart_contents[ $child_key ]['quantity'] = $per_bundle * $quantity;
			}
		}
	}

	/**
	 * Setting a container's quantity to zero removes its children.
	 *
	 * @param string  $cart_item_key Key.
	 * @param WC_Cart $cart          Cart.
	 */
	public function quantity_zero( $cart_item_key, $cart ) {
		$item = isset( $cart->cart_contents[ $cart_item_key ] ) ? $cart->cart_contents[ $cart_item_key ] : null;
		if ( ! $item ) {
			return;
		}

		if ( ! empty( $item['tf_bundles_children'] ) ) {
			foreach ( $item['tf_bundles_children'] as $child_key ) {
				unset( $cart->cart_contents[ $child_key ] );
			}
		} elseif ( ! empty( $item['tf_bundles_bundled_by'] ) && isset( $cart->cart_contents[ $item['tf_bundles_bundled_by'] ] ) ) {
			$parent = $cart->cart_contents[ $item['tf_bundles_bundled_by'] ];
			foreach ( (array) $parent['tf_bundles_children'] as $child_key ) {
				if ( $child_key !== $cart_item_key ) {
					unset( $cart->cart_contents[ $child_key ] );
				}
			}
			unset( $cart->cart_contents[ $item['tf_bundles_bundled_by'] ] );
		}
	}

	/**
	 * Removing a container removes its children; removing a child (possible in the
	 * Cart block) removes the whole bundle.
	 *
	 * @param string  $cart_item_key Key.
	 * @param WC_Cart $cart          Cart.
	 */
	public function item_removed( $cart_item_key, $cart ) {
		if ( isset( $this->removing[ $cart_item_key ] ) || ! isset( $cart->removed_cart_contents[ $cart_item_key ] ) ) {
			return;
		}

		$this->removing[ $cart_item_key ] = true;
		$item                             = $cart->removed_cart_contents[ $cart_item_key ];

		if ( ! empty( $item['tf_bundles_children'] ) ) {
			foreach ( $item['tf_bundles_children'] as $child_key ) {
				if ( $child_key !== $cart_item_key && isset( $cart->cart_contents[ $child_key ] ) && ! isset( $this->removing[ $child_key ] ) ) {
					$cart->remove_cart_item( $child_key );
				}
			}
		} elseif ( ! empty( $item['tf_bundles_bundled_by'] ) ) {
			$parent_key = $item['tf_bundles_bundled_by'];
			if ( isset( $cart->cart_contents[ $parent_key ] ) && ! isset( $this->removing[ $parent_key ] ) ) {
				$cart->remove_cart_item( $parent_key );
			}
		}

		unset( $this->removing[ $cart_item_key ] );
	}

	/**
	 * "Undo" on a container brings its children back.
	 *
	 * @param string  $cart_item_key Key.
	 * @param WC_Cart $cart          Cart.
	 */
	public function item_restored( $cart_item_key, $cart ) {
		$item = isset( $cart->cart_contents[ $cart_item_key ] ) ? $cart->cart_contents[ $cart_item_key ] : null;
		if ( ! $item || empty( $item['tf_bundles_children'] ) ) {
			return;
		}

		foreach ( $item['tf_bundles_children'] as $child_key ) {
			if ( isset( $cart->removed_cart_contents[ $child_key ] ) ) {
				$cart->restore_cart_item( $child_key );
			}
		}
	}

	/**
	 * Check stock for every bundled product when the bundle quantity changes on the cart page.
	 *
	 * @param bool   $passed        Passed so far.
	 * @param string $cart_item_key Key.
	 * @param array  $values        Cart item.
	 * @param int    $quantity      New quantity.
	 * @return bool
	 */
	public function validate_cart_update( $passed, $cart_item_key, $values, $quantity ) {
		if ( ! $passed || empty( $values['tf_bundles_config']['items'] ) ) {
			return $passed;
		}

		foreach ( $values['tf_bundles_config']['items'] as $line ) {
			$product = wc_get_product( $line['variation_id'] ? $line['variation_id'] : $line['product_id'] );
			if ( $product && $product->is_sold_individually() && $line['qty'] * $quantity > 1 ) {
				/* translators: %s: product name */
				wc_add_notice( sprintf( __( 'This bundle includes &ldquo;%s&rdquo;, which can only be bought once per order.', 'thefareed-bundle-builder-for-woocommerce' ), $product->get_name() ), 'error' );
				return false;
			}
			if ( $product && ! $product->has_enough_stock( $line['qty'] * $quantity ) ) {
				/* translators: 1: product name, 2: stock available */
				wc_add_notice( sprintf( __( 'There is not enough stock of &ldquo;%1$s&rdquo; for this many bundles (%2$s available).', 'thefareed-bundle-builder-for-woocommerce' ), $product->get_name(), wc_format_stock_quantity_for_display( $product->get_stock_quantity(), $product ) ), 'error' );
				return false;
			}
		}

		return $passed;
	}

	/* -----------------------------------------------------------------
	 * Display.
	 * -------------------------------------------------------------- */

	/**
	 * Row classes so children can be indented.
	 *
	 * @param string $class         Class.
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Key.
	 * @return string
	 */
	public function item_class( $class, $cart_item, $cart_item_key ) {
		if ( ! empty( $cart_item['tf_bundles_bundled_by'] ) ) {
			$class .= ' ipb-bundled-item';
		} elseif ( ! empty( $cart_item['tf_bundles_config'] ) ) {
			$class .= ' ipb-bundle-container';
		}
		return $class;
	}

	/**
	 * Children's quantity is not editable.
	 *
	 * @param string $html          Quantity HTML.
	 * @param string $cart_item_key Key.
	 * @param array  $cart_item     Cart item.
	 * @return string
	 */
	public function child_quantity( $html, $cart_item_key, $cart_item = array() ) {
		if ( ! empty( $cart_item['tf_bundles_bundled_by'] ) ) {
			return '<span class="ipb-child-qty">' . esc_html( $cart_item['quantity'] ) . '</span>';
		}
		return $html;
	}

	/**
	 * Mini cart quantity for children.
	 *
	 * @param string $html          HTML.
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Key.
	 * @return string
	 */
	public function child_widget_quantity( $html, $cart_item, $cart_item_key ) {
		if ( ! empty( $cart_item['tf_bundles_bundled_by'] ) ) {
			return '<span class="quantity">' . esc_html( $cart_item['quantity'] ) . ' &times; ' . esc_html__( 'included', 'thefareed-bundle-builder-for-woocommerce' ) . '</span>';
		}
		return $html;
	}

	/**
	 * Children cannot be removed on their own.
	 *
	 * @param string $link          Link HTML.
	 * @param string $cart_item_key Key.
	 * @return string
	 */
	public function child_remove_link( $link, $cart_item_key ) {
		$cart = WC()->cart;
		if ( $cart && ! empty( $cart->cart_contents[ $cart_item_key ]['tf_bundles_bundled_by'] ) ) {
			return '';
		}
		return $link;
	}

	/**
	 * Children show no price.
	 *
	 * @param string $html      Price HTML.
	 * @param array  $cart_item Cart item.
	 * @return string
	 */
	public function child_price( $html, $cart_item ) {
		return empty( $cart_item['tf_bundles_bundled_by'] ) ? $html : '';
	}

	/**
	 * "Part of: Bundle name" under each child.
	 *
	 * @param array $data      Item data.
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function item_data( $data, $cart_item ) {
		if ( empty( $cart_item['tf_bundles_bundled_by'] ) || ! WC()->cart ) {
			return $data;
		}

		$contents = WC()->cart->cart_contents;
		$parent   = isset( $contents[ $cart_item['tf_bundles_bundled_by'] ] ) ? $contents[ $cart_item['tf_bundles_bundled_by'] ] : null;

		if ( $parent && ! empty( $parent['data'] ) ) {
			$data[] = array(
				'key'   => __( 'Part of', 'thefareed-bundle-builder-for-woocommerce' ),
				'value' => $parent['data']->get_name(),
			);
		}

		return $data;
	}

	/**
	 * Count a bundle as its container only.
	 *
	 * @param int $count Item count.
	 * @return int
	 */
	public function contents_count( $count ) {
		$cart = WC()->cart;
		if ( ! $cart ) {
			return $count;
		}
		foreach ( $cart->cart_contents as $item ) {
			if ( ! empty( $item['tf_bundles_bundled_by'] ) ) {
				$count -= $item['quantity'];
			}
		}
		return max( 0, $count );
	}

	/* -----------------------------------------------------------------
	 * Order again.
	 * -------------------------------------------------------------- */

	/**
	 * Bundles cannot be rebuilt by "Order again" (it bypasses add_to_cart), so skip them.
	 *
	 * @param array         $data Cart item data.
	 * @param WC_Order_Item $item Order item.
	 * @return array
	 */
	public function order_again_item_data( $data, $item ) {
		if ( $item->get_meta( '_tf_bundles_bundled_by' ) || $item->get_meta( '_tf_bundles_bundle_key' ) ) {
			$data['tf_bundles_order_again_skip'] = true;
		}
		return $data;
	}

	/**
	 * Tell the customer once that bundles need adding again.
	 */
	private function order_again_notice() {
		static $shown = false;
		if ( $shown ) {
			return;
		}
		$shown = true;
		wc_add_notice( __( 'Bundles from your previous order were not added automatically. Please add them again from the product page.', 'thefareed-bundle-builder-for-woocommerce' ), 'notice' );
	}
}
