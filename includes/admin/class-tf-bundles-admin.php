<?php
/**
 * Product editor screens.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI for bundles and "Frequently bought together".
 */
class TF_Bundles_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'product_data_tabs' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'bundle_panel' ) );
		add_action( 'woocommerce_product_options_related', array( $this, 'fbt_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add the "Bundle" tab; show inventory (for SKU), hide shipping (children ship).
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function product_data_tabs( $tabs ) {
		$type = TF_Bundles_Plugin::PRODUCT_TYPE;

		if ( isset( $tabs['inventory']['class'] ) ) {
			$tabs['inventory']['class'][] = 'show_if_' . $type;
		}
		if ( isset( $tabs['shipping']['class'] ) ) {
			$tabs['shipping']['class'][] = 'hide_if_' . $type;
		}

		$tabs['tf_bundles'] = array(
			'label'    => __( 'Bundle', 'thefareed-bundle-builder-for-woocommerce' ),
			'target'   => 'tf_bundles_data',
			'class'    => array( 'show_if_' . $type ),
			'priority' => 5,
		);

		return $tabs;
	}

	/**
	 * The "Bundle" panel.
	 */
	public function bundle_panel() {
		global $post, $product_object;

		$product = $product_object instanceof WC_Product ? $product_object : wc_get_product( $post->ID );
		$bundle  = TF_Bundles_Helpers::is_bundle( $product ) ? $product : null;
		$items   = $bundle ? $bundle->get_bundle_items() : array();
		$mode    = $bundle ? $bundle->get_bundle_mode() : 'fixed';
		$pricing = $bundle ? $bundle->get_pricing_mode() : 'sum';
		$post_id = $post ? $post->ID : 0;
		?>
		<div id="tf_bundles_data" class="panel woocommerce_options_panel hidden">
			<div class="options_group">
				<?php
				woocommerce_wp_select(
					array(
						'id'          => '_tf_bundles_mode',
						'label'       => __( 'Bundle type', 'thefareed-bundle-builder-for-woocommerce' ),
						'value'       => $mode,
						'options'     => array(
							'fixed'     => __( 'Fixed bundle', 'thefareed-bundle-builder-for-woocommerce' ),
							'mix_match' => __( 'Mix & Match', 'thefareed-bundle-builder-for-woocommerce' ),
						),
						'desc_tip'    => true,
						'description' => __( 'Fixed bundles always contain the items below (optional items can be ticked by the customer). Mix & Match lets the customer choose a quantity of each item.', 'thefareed-bundle-builder-for-woocommerce' ),
					)
				);

				woocommerce_wp_select(
					array(
						'id'          => '_tf_bundles_pricing',
						'label'       => __( 'Pricing', 'thefareed-bundle-builder-for-woocommerce' ),
						'value'       => $pricing,
						'options'     => array(
							'sum'   => __( 'Calculated from items', 'thefareed-bundle-builder-for-woocommerce' ),
							'fixed' => __( 'Fixed price', 'thefareed-bundle-builder-for-woocommerce' ),
						),
						'desc_tip'    => true,
						'description' => __( 'Calculated: the total of the chosen items, minus the discount below. Fixed: the customer always pays the price set on the General tab, whatever they choose.', 'thefareed-bundle-builder-for-woocommerce' ),
					)
				);

				woocommerce_wp_select(
					array(
						'id'            => '_tf_bundles_discount_type',
						'label'         => __( 'Discount type', 'thefareed-bundle-builder-for-woocommerce' ),
						'value'         => $bundle ? $bundle->get_discount_type() : 'percent',
						'options'       => array(
							'percent' => __( 'Percentage off the total', 'thefareed-bundle-builder-for-woocommerce' ),
							'fixed'   => __( 'Fixed amount off the total', 'thefareed-bundle-builder-for-woocommerce' ),
						),
						'wrapper_class' => 'ipb-show-if-sum',
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_tf_bundles_discount',
						'label'             => __( 'Discount', 'thefareed-bundle-builder-for-woocommerce' ),
						'value'             => $bundle && $bundle->get_discount() ? wc_format_localized_decimal( $bundle->get_discount() ) : '',
						'placeholder'       => '0',
						'data_type'         => 'decimal',
						'wrapper_class'     => 'ipb-show-if-sum',
						'desc_tip'          => true,
						'description'       => __( 'Taken off the total of the chosen items. Leave empty for no discount.', 'thefareed-bundle-builder-for-woocommerce' ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_tf_bundles_mm_min',
						'label'             => __( 'Minimum items', 'thefareed-bundle-builder-for-woocommerce' ),
						'value'             => $bundle ? $bundle->get_mm_min() : 1,
						'type'              => 'number',
						'custom_attributes' => array(
							'min'  => 1,
							'step' => 1,
						),
						'wrapper_class'     => 'ipb-show-if-mm',
						'desc_tip'          => true,
						'description'       => __( 'Total number of items the customer must choose.', 'thefareed-bundle-builder-for-woocommerce' ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_tf_bundles_mm_max',
						'label'             => __( 'Maximum items', 'thefareed-bundle-builder-for-woocommerce' ),
						'value'             => $bundle ? $bundle->get_mm_max() : 0,
						'type'              => 'number',
						'custom_attributes' => array(
							'min'  => 0,
							'step' => 1,
						),
						'wrapper_class'     => 'ipb-show-if-mm',
						'desc_tip'          => true,
						'description'       => __( 'Most items the customer may choose. 0 means no limit. Set it equal to the minimum for an exact box size (e.g. "pick 6").', 'thefareed-bundle-builder-for-woocommerce' ),
					)
				);
				?>
			</div>

			<div class="options_group ipb-items-group">
				<h4 class="ipb-items-heading"><?php esc_html_e( 'Bundled products', 'thefareed-bundle-builder-for-woocommerce' ); ?></h4>
				<table class="widefat ipb-items-table">
					<thead>
						<tr>
							<th class="ipb-col-handle"><span class="screen-reader-text"><?php esc_html_e( 'Sort', 'thefareed-bundle-builder-for-woocommerce' ); ?></span></th>
							<th class="ipb-col-product"><?php esc_html_e( 'Product', 'thefareed-bundle-builder-for-woocommerce' ); ?></th>
							<th class="ipb-col-qty">
								<span class="ipb-label-fixed"><?php esc_html_e( 'Quantity', 'thefareed-bundle-builder-for-woocommerce' ); ?></span>
								<span class="ipb-label-mm"><?php esc_html_e( 'Max per item', 'thefareed-bundle-builder-for-woocommerce' ); ?> <?php echo wc_help_tip( __( '0 means no per-item limit.', 'thefareed-bundle-builder-for-woocommerce' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							</th>
							<th class="ipb-col-optional"><?php esc_html_e( 'Optional', 'thefareed-bundle-builder-for-woocommerce' ); ?></th>
							<th class="ipb-col-remove"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'thefareed-bundle-builder-for-woocommerce' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php
						$index = 0;
						foreach ( $items as $item ) {
							$child = wc_get_product( $item['product_id'] );
							$this->item_row( $index++, $item, $child ? $child->get_formatted_name() : '#' . $item['product_id'], $post_id );
						}
						?>
						<tr class="ipb-empty"<?php echo $items ? ' hidden' : ''; ?>>
							<td colspan="5"><?php esc_html_e( 'No products yet. Click "Add product" to start building your bundle.', 'thefareed-bundle-builder-for-woocommerce' ); ?></td>
						</tr>
					</tbody>
				</table>
				<p class="ipb-items-toolbar">
					<button type="button" class="button ipb-add-item"><?php esc_html_e( 'Add product', 'thefareed-bundle-builder-for-woocommerce' ); ?></button>
					<span class="description"><?php esc_html_e( 'Simple and variable products can be bundled. Customers choose the variation of a variable product.', 'thefareed-bundle-builder-for-woocommerce' ); ?></span>
				</p>
				<script type="text/html" id="tmpl-ipb-item-row">
					<?php
					$this->item_row(
						'{{INDEX}}',
						array(
							'id'         => '{{ID}}',
							'product_id' => 0,
							'qty'        => 1,
							'optional'   => false,
						),
						'',
						$post_id
					);
					?>
				</script>
			</div>
		</div>
		<?php
	}

	/**
	 * One row of the items table.
	 *
	 * @param int|string $index   Row index.
	 * @param array      $item    Item.
	 * @param string     $label   Selected product label.
	 * @param int        $post_id Current product id.
	 */
	private function item_row( $index, $item, $label, $post_id ) {
		$name = 'tf_bundles_items[' . $index . ']';
		?>
		<tr class="ipb-item">
			<td class="ipb-col-handle"><span class="ipb-handle dashicons dashicons-menu" aria-hidden="true"></span></td>
			<td class="ipb-col-product">
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $item['id'] ); ?>" />
				<select class="wc-product-search ipb-product-search" style="width:100%;" name="<?php echo esc_attr( $name ); ?>[product_id]"
					data-placeholder="<?php esc_attr_e( 'Search for a product&hellip;', 'thefareed-bundle-builder-for-woocommerce' ); ?>"
					data-action="woocommerce_json_search_products"
					data-exclude="<?php echo esc_attr( $post_id ); ?>"
					data-exclude_type="<?php echo esc_attr( TF_Bundles_Plugin::PRODUCT_TYPE . ',grouped,external' ); ?>">
					<?php if ( $item['product_id'] ) : ?>
						<option value="<?php echo esc_attr( $item['product_id'] ); ?>" selected="selected"><?php echo esc_html( wp_strip_all_tags( $label ) ); ?></option>
					<?php endif; ?>
				</select>
			</td>
			<td class="ipb-col-qty">
				<input type="number" min="0" step="1" class="small-text" name="<?php echo esc_attr( $name ); ?>[qty]" value="<?php echo esc_attr( $item['qty'] ); ?>" />
			</td>
			<td class="ipb-col-optional">
				<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[optional]" value="1" <?php checked( $item['optional'] ); ?> />
			</td>
			<td class="ipb-col-remove">
				<button type="button" class="button-link button-link-delete ipb-remove-item"><?php esc_html_e( 'Remove', 'thefareed-bundle-builder-for-woocommerce' ); ?></button>
			</td>
		</tr>
		<?php
	}

	/**
	 * "Frequently bought together" fields on the Linked Products tab (simple products).
	 */
	public function fbt_fields() {
		global $post, $product_object;

		$product  = $product_object instanceof WC_Product ? $product_object : wc_get_product( $post->ID );
		$ids      = $product ? array_filter( array_map( 'absint', (array) $product->get_meta( '_tf_bundles_fbt_ids' ) ) ) : array();
		$discount = $product ? $product->get_meta( '_tf_bundles_fbt_discount' ) : '';
		?>
		<div class="options_group show_if_simple ipb-fbt-fields">
			<p class="form-field">
				<label for="tf_bundles_fbt_ids"><?php esc_html_e( 'Bought together', 'thefareed-bundle-builder-for-woocommerce' ); ?></label>
				<select class="wc-product-search" multiple="multiple" style="width: 50%;" id="tf_bundles_fbt_ids" name="tf_bundles_fbt_ids[]"
					data-placeholder="<?php esc_attr_e( 'Search for a product&hellip;', 'thefareed-bundle-builder-for-woocommerce' ); ?>"
					data-action="woocommerce_json_search_products_and_variations"
					data-exclude="<?php echo esc_attr( $post ? $post->ID : 0 ); ?>"
					data-exclude_type="<?php echo esc_attr( 'variable,grouped,external,' . TF_Bundles_Plugin::PRODUCT_TYPE ); ?>">
					<?php
					foreach ( $ids as $id ) {
						$offer = wc_get_product( $id );
						if ( $offer ) {
							echo '<option value="' . esc_attr( $id ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $offer->get_formatted_name() ) ) . '</option>';
						}
					}
					?>
				</select>
				<?php echo wc_help_tip( __( 'Shown as a "Frequently bought together" box below the product summary, with checkboxes so customers can add them all at once. Simple products and specific variations only; up to 4 are shown.', 'thefareed-bundle-builder-for-woocommerce' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</p>
			<?php
			woocommerce_wp_text_input(
				array(
					'id'          => '_tf_bundles_fbt_discount',
					'label'       => __( 'Together discount %', 'thefareed-bundle-builder-for-woocommerce' ),
					'value'       => $discount,
					'placeholder' => '0',
					'data_type'   => 'decimal',
					'desc_tip'    => true,
					'description' => __( 'Percentage off each product added from the box, while at least two of them are in the cart.', 'thefareed-bundle-builder-for-woocommerce' ),
				)
			);
			?>
		</div>
		<?php
	}

	/**
	 * Save the bundle and "bought together" fields from the product editor.
	 *
	 * @param WC_Product $product Product.
	 */
	public function save( $product ) {
		if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}

		// Frequently bought together (any product type; only shown for simple products).
		if ( isset( $_POST['_tf_bundles_fbt_discount'] ) || isset( $_POST['tf_bundles_fbt_ids'] ) ) {
			$fbt_ids = isset( $_POST['tf_bundles_fbt_ids'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['tf_bundles_fbt_ids'] ) ) ) ) : array();
			$fbt_ids = array_values( array_diff( $fbt_ids, array( $product->get_id() ) ) );
			$product->update_meta_data( '_tf_bundles_fbt_ids', $fbt_ids );

			$fbt_discount = isset( $_POST['_tf_bundles_fbt_discount'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['_tf_bundles_fbt_discount'] ) ) ) : '';
			$product->update_meta_data( '_tf_bundles_fbt_discount', '' === $fbt_discount ? '' : min( 100, max( 0, (float) $fbt_discount ) ) );
		}

		if ( ! $product->is_type( TF_Bundles_Plugin::PRODUCT_TYPE ) ) {
			return;
		}

		$mode          = isset( $_POST['_tf_bundles_mode'] ) && 'mix_match' === $_POST['_tf_bundles_mode'] ? 'mix_match' : 'fixed';
		$pricing       = isset( $_POST['_tf_bundles_pricing'] ) && 'fixed' === $_POST['_tf_bundles_pricing'] ? 'fixed' : 'sum';
		$discount_type = isset( $_POST['_tf_bundles_discount_type'] ) && 'fixed' === $_POST['_tf_bundles_discount_type'] ? 'fixed' : 'percent';
		$discount      = isset( $_POST['_tf_bundles_discount'] ) ? max( 0, (float) wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['_tf_bundles_discount'] ) ) ) ) : 0;
		$mm_min        = isset( $_POST['_tf_bundles_mm_min'] ) ? max( 1, absint( $_POST['_tf_bundles_mm_min'] ) ) : 1;
		$mm_max        = isset( $_POST['_tf_bundles_mm_max'] ) ? absint( $_POST['_tf_bundles_mm_max'] ) : 0;

		if ( 'percent' === $discount_type ) {
			$discount = min( 100, $discount );
		}
		if ( $mm_max && $mm_max < $mm_min ) {
			$mm_max = $mm_min;
		}

		$items = array();
		$raw   = isset( $_POST['tf_bundles_items'] ) && is_array( $_POST['tf_bundles_items'] ) ? wp_unslash( $_POST['tf_bundles_items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized below.

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$child_id = isset( $row['product_id'] ) ? absint( $row['product_id'] ) : 0;
			$child    = $child_id ? wc_get_product( $child_id ) : null;

			if ( ! $child || $child_id === $product->get_id() ) {
				continue;
			}
			if ( ! $child->is_type( array( 'simple', 'variable' ) ) && ! apply_filters( 'tf_bundles_allowed_child_type', false, $child ) ) {
				continue;
			}

			$id = isset( $row['id'] ) ? sanitize_key( $row['id'] ) : '';
			if ( '' === $id || isset( $items[ $id ] ) ) {
				$id = 'i' . strtolower( wp_generate_password( 8, false ) );
			}

			$qty = isset( $row['qty'] ) ? absint( $row['qty'] ) : 1;
			if ( 'fixed' === $mode ) {
				$qty = max( 1, $qty );
			}

			$items[ $id ] = array(
				'id'         => $id,
				'product_id' => $child_id,
				'qty'        => $qty,
				'optional'   => 'fixed' === $mode && ! empty( $row['optional'] ),
			);
		}

		$product->update_meta_data( '_tf_bundles_mode', $mode );
		$product->update_meta_data( '_tf_bundles_pricing', $pricing );
		$product->update_meta_data( '_tf_bundles_discount_type', $discount_type );
		$product->update_meta_data( '_tf_bundles_discount', $discount );
		$product->update_meta_data( '_tf_bundles_mm_min', $mm_min );
		$product->update_meta_data( '_tf_bundles_mm_max', $mm_max );
		$product->update_meta_data( '_tf_bundles_items', $items );

		// Stock is tracked on the bundled products.
		$product->set_manage_stock( false );

		if ( 'fixed' === $pricing && '' === $product->get_regular_price( 'edit' ) ) {
			WC_Admin_Meta_Boxes::add_error( __( 'This bundle uses a fixed price but has no regular price, so customers cannot buy it yet. Set a price on the General tab.', 'thefareed-bundle-builder-for-woocommerce' ) );
		}
		if ( ! $items ) {
			WC_Admin_Meta_Boxes::add_error( __( 'This bundle has no products yet.', 'thefareed-bundle-builder-for-woocommerce' ) );
		}
	}

	/**
	 * Scripts and styles for the product editor and order screens.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function enqueue( $hook ) {
		$this->settings_assets();

		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_product = 'product' === $screen->id;
		$is_order   = in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true );

		if ( ! $is_product && ! $is_order ) {
			return;
		}

		wp_enqueue_style( 'tf-bundles-admin', TF_BUNDLES_URL . 'assets/css/admin.css', array(), TF_Bundles_Plugin::asset_version( 'assets/css/admin.css' ) );

		if ( $is_product ) {
			wp_enqueue_script( 'tf-bundles-admin', TF_BUNDLES_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wc-enhanced-select' ), TF_Bundles_Plugin::asset_version( 'assets/js/admin.js' ), true );
			wp_localize_script(
				'tf-bundles-admin',
				'tfBundlesAdmin',
				array(
					'type'          => TF_Bundles_Plugin::PRODUCT_TYPE,
					'confirmRemove' => __( 'Remove this product from the bundle?', 'thefareed-bundle-builder-for-woocommerce' ),
				)
			);
		}
	}

	/**
	 * Settings → Bundles: styles, and show the colour fields that match the chosen colour source.
	 * Lives here (not in the settings page class) because WooCommerce creates that class
	 * after admin scripts have been enqueued.
	 */
	private function settings_assets() {
		// Every WooCommerce settings tab shares this screen; the script stops when our fields are absent.
		$screen = get_current_screen();
		if ( ! $screen || 'woocommerce_page_wc-settings' !== $screen->id ) {
			return;
		}

		wp_enqueue_style( 'tf-bundles-admin', TF_BUNDLES_URL . 'assets/css/admin.css', array(), TF_Bundles_Plugin::asset_version( 'assets/css/admin.css' ) );
		wp_register_script( 'tf-bundles-settings', false, array(), TF_BUNDLES_VERSION, true );
		wp_enqueue_script( 'tf-bundles-settings' );
		wp_add_inline_script(
			'tf-bundles-settings',
			'(function(){' .
			'var P="tf_bundles_settings",C=["primary","button_text","secondary","error"],T=["theme_primary","theme_secondary"];' .
			'var radios=document.querySelectorAll(\'input[name="\'+P+\'[color_mode]"]\');if(!radios.length){return;}' .
			'function row(n){var e=document.querySelector(\'[name="\'+P+\'[\'+n+\']"]\');return e?e.closest("tr"):null;}' .
			'function show(t,on){if(t){t.style.display=on?"":"none";}}' .
			'function sync(){var c=document.querySelector(\'input[name="\'+P+\'[color_mode]"]:checked\'),m=c?c.value:"theme";' .
			'C.forEach(function(n){show(row(n),m==="custom");});T.forEach(function(n){show(row(n),m==="theme");});' .
			'document.querySelectorAll("tr.ipb-theme-only").forEach(function(t){show(t,m==="theme");});}' .
			'radios.forEach(function(r){r.addEventListener("change",sync);});sync();' .
			'})();'
		);
	}
}
