<?php
/**
 * Bundle add-to-cart form.
 *
 * Override by copying to yourtheme/woocommerce/single-product/add-to-cart/ipb-bundle.php.
 *
 * @package TFBundles
 * @version 1.0.0
 *
 * @var TF_Bundles_Product $product
 * @var array[]               $items
 * @var array                 $js_config
 * @var array                 $ui          Appearance options and labels (see TF_Bundles_Settings::ui()).
 * @var string|null           $form_action Where the form posts; null = the product page.
 */

defined( 'ABSPATH' ) || exit;

$tf_bundles_mix_match = $product->is_mix_match();
$tf_bundles_ui        = isset( $ui ) && is_array( $ui ) ? $ui : TF_Bundles_Settings::ui();
$tf_bundles_action    = isset( $form_action ) && null !== $form_action ? $form_action : $product->get_permalink();

if ( ! $product->is_purchasable() || ! $items ) {
	echo '<p class="ipb-unavailable">' . esc_html__( 'This bundle is currently unavailable.', 'thefareed-bundle-builder-for-woocommerce' ) . '</p>';
	return;
}

echo wc_get_stock_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! $product->is_in_stock() ) {
	return;
}

do_action( 'woocommerce_before_add_to_cart_form' );
?>
<form class="cart ipb-bundle-form <?php echo esc_attr( $tf_bundles_ui['class'] ); ?> ipb-mode-<?php echo esc_attr( $product->get_bundle_mode() ); ?>"<?php echo $tf_bundles_ui['style'] ? ' style="' . esc_attr( $tf_bundles_ui['style'] ) . '"' : ''; ?> action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $tf_bundles_action ) ); ?>" method="post" enctype="multipart/form-data" data-ipb="<?php echo esc_attr( wp_json_encode( $js_config ) ); ?>">

	<?php if ( $tf_bundles_mix_match ) : ?>
		<p class="ipb-intro">
			<?php
			if ( $js_config['mm_max'] && $js_config['mm_max'] === $js_config['mm_min'] ) {
				/* translators: %d: number of items */
				printf( esc_html( _n( 'Choose %d item for your bundle.', 'Choose %d items for your bundle.', $js_config['mm_min'], 'thefareed-bundle-builder-for-woocommerce' ) ), (int) $js_config['mm_min'] );
			} elseif ( $js_config['mm_max'] ) {
				/* translators: 1: minimum, 2: maximum */
				printf( esc_html__( 'Choose between %1$d and %2$d items for your bundle.', 'thefareed-bundle-builder-for-woocommerce' ), (int) $js_config['mm_min'], (int) $js_config['mm_max'] );
			} else {
				/* translators: %d: minimum number of items */
				printf( esc_html__( 'Choose at least %d items for your bundle.', 'thefareed-bundle-builder-for-woocommerce' ), (int) $js_config['mm_min'] );
			}
			?>
		</p>
	<?php endif; ?>

	<ul class="ipb-items">
		<?php
		foreach ( $items as $tf_bundles_item ) :
			$tf_bundles_classes = array( 'ipb-item' );
			if ( $tf_bundles_item['optional'] ) {
				$tf_bundles_classes[] = 'ipb-item--optional';
			}
			if ( ! $tf_bundles_item['available'] ) {
				$tf_bundles_classes[] = 'ipb-item--unavailable';
			}
			$tf_bundles_stock_max = isset( $tf_bundles_item['stock_max'] ) ? $tf_bundles_item['stock_max'] : null;
			$tf_bundles_mm_max    = $tf_bundles_item['max'] > 0 ? $tf_bundles_item['max'] : null;
			if ( null !== $tf_bundles_stock_max ) {
				$tf_bundles_mm_max = null === $tf_bundles_mm_max ? $tf_bundles_stock_max : min( $tf_bundles_mm_max, $tf_bundles_stock_max );
			}
			?>
			<li class="<?php echo esc_attr( implode( ' ', $tf_bundles_classes ) ); ?>"
				data-item="<?php echo esc_attr( $tf_bundles_item['id'] ); ?>"
				data-name="<?php echo esc_attr( $tf_bundles_item['name'] ); ?>"
				data-qty="<?php echo esc_attr( $tf_bundles_item['qty'] ); ?>"
				data-item-max="<?php echo esc_attr( $tf_bundles_item['max'] ); ?>"
				data-optional="<?php echo $tf_bundles_item['optional'] ? '1' : '0'; ?>"
				data-variable="<?php echo $tf_bundles_item['is_variable'] ? '1' : '0'; ?>"
				data-price="<?php echo esc_attr( wc_format_decimal( $tf_bundles_item['price'] ) ); ?>"
				data-regular="<?php echo esc_attr( wc_format_decimal( $tf_bundles_item['regular'] ) ); ?>">

				<?php if ( $tf_bundles_ui['show_images'] ) : ?>
					<div class="ipb-item__image">
						<?php echo wp_kses_post( $tf_bundles_item['image'] ); ?>
					</div>
				<?php endif; ?>

				<div class="ipb-item__details">
					<div class="ipb-item__title">
						<?php if ( ! $tf_bundles_mix_match ) : ?>
							<span class="ipb-item__qty"><?php echo esc_html( $tf_bundles_item['qty'] ); ?> &times;</span>
						<?php endif; ?>
						<?php if ( $tf_bundles_item['permalink'] ) : ?>
							<a href="<?php echo esc_url( $tf_bundles_item['permalink'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $tf_bundles_item['name'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $tf_bundles_item['name'] ); ?>
						<?php endif; ?>
						<?php if ( $tf_bundles_item['optional'] && $tf_bundles_ui['show_badge'] ) : ?>
							<span class="ipb-badge"><?php echo esc_html( $tf_bundles_ui['labels']['optional'] ); ?></span>
						<?php endif; ?>
					</div>

					<div class="ipb-item__price"><?php echo wp_kses_post( $tf_bundles_item['price_html'] ); ?></div>

					<?php if ( $tf_bundles_item['is_variable'] && $tf_bundles_item['variations'] ) : ?>
						<label class="screen-reader-text" for="ipb-variation-<?php echo esc_attr( $tf_bundles_item['id'] ); ?>">
							<?php
							/* translators: %s: product name */
							printf( esc_html__( 'Choose an option for %s', 'thefareed-bundle-builder-for-woocommerce' ), esc_html( $tf_bundles_item['name'] ) );
							?>
						</label>
						<select class="ipb-variation" id="ipb-variation-<?php echo esc_attr( $tf_bundles_item['id'] ); ?>" name="tf_bundles_variation[<?php echo esc_attr( $tf_bundles_item['id'] ); ?>]">
							<option value=""><?php esc_html_e( 'Choose an option', 'thefareed-bundle-builder-for-woocommerce' ); ?></option>
							<?php foreach ( $tf_bundles_item['variations'] as $tf_bundles_variation ) : ?>
								<option value="<?php echo esc_attr( $tf_bundles_variation['id'] ); ?>"
									data-price="<?php echo esc_attr( wc_format_decimal( $tf_bundles_variation['price'] ) ); ?>"
									data-regular="<?php echo esc_attr( wc_format_decimal( $tf_bundles_variation['regular'] ) ); ?>"
									data-price-html="<?php echo esc_attr( $tf_bundles_variation['price_html'] ); ?>"
									data-max="<?php echo esc_attr( null === $tf_bundles_variation['max'] ? '' : $tf_bundles_variation['max'] ); ?>"
									<?php disabled( ! $tf_bundles_variation['in_stock'] ); ?>>
									<?php
									echo esc_html( $tf_bundles_variation['label'] . ' — ' . TF_Bundles_Helpers::plain_price( $tf_bundles_variation['price'] ) );
									if ( ! $tf_bundles_variation['in_stock'] ) {
										echo ' ' . esc_html__( '(out of stock)', 'thefareed-bundle-builder-for-woocommerce' );
									}
									?>
								</option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>

					<?php if ( ! $tf_bundles_item['available'] ) : ?>
						<p class="ipb-item__stock"><?php esc_html_e( 'Out of stock', 'thefareed-bundle-builder-for-woocommerce' ); ?></p>
					<?php endif; ?>
				</div>

				<div class="ipb-item__control">
					<?php if ( $tf_bundles_mix_match ) : ?>
						<div class="ipb-stepper">
							<button type="button" class="ipb-stepper__btn ipb-minus" aria-label="<?php esc_attr_e( 'Remove one', 'thefareed-bundle-builder-for-woocommerce' ); ?>" <?php disabled( ! $tf_bundles_item['available'] ); ?>>&minus;</button>
							<input type="number" class="ipb-mm-qty" name="tf_bundles_qty[<?php echo esc_attr( $tf_bundles_item['id'] ); ?>]" value="0" min="0" step="1"
								<?php echo null !== $tf_bundles_mm_max ? 'max="' . esc_attr( $tf_bundles_mm_max ) . '"' : ''; ?>
								inputmode="numeric"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Quantity of %s', 'thefareed-bundle-builder-for-woocommerce' ), $tf_bundles_item['name'] ) ); ?>"
								<?php disabled( ! $tf_bundles_item['available'] ); ?> />
							<button type="button" class="ipb-stepper__btn ipb-plus" aria-label="<?php esc_attr_e( 'Add one', 'thefareed-bundle-builder-for-woocommerce' ); ?>" <?php disabled( ! $tf_bundles_item['available'] ); ?>>+</button>
						</div>
					<?php elseif ( $tf_bundles_item['optional'] ) : ?>
						<label class="ipb-toggle">
							<input type="checkbox" class="ipb-optional" name="tf_bundles_selected[<?php echo esc_attr( $tf_bundles_item['id'] ); ?>]" value="1" <?php disabled( ! $tf_bundles_item['available'] ); ?> />
							<span><?php echo esc_html( $tf_bundles_ui['labels']['add'] ); ?></span>
						</label>
					<?php else : ?>
						<span class="ipb-included" aria-hidden="true">&#10003;</span>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>

	<div class="ipb-summary">
		<?php if ( $tf_bundles_mix_match ) : ?>
			<div class="ipb-mm-status" aria-live="polite"></div>
		<?php endif; ?>
		<div class="ipb-total">
			<span class="ipb-total__label"><?php echo esc_html( $tf_bundles_ui['labels']['total'] ); ?></span>
			<span class="ipb-total__price price"></span>
		</div>
		<?php if ( $tf_bundles_ui['show_savings'] ) : ?>
			<div class="ipb-total__save"></div>
		<?php endif; ?>
		<div class="ipb-error" role="alert" hidden></div>
	</div>

	<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>

	<?php wp_nonce_field( 'tf_bundles_add_to_cart', 'tf_bundles_nonce' ); ?>

	<div class="ipb-cart-row">
	<?php
	do_action( 'woocommerce_before_add_to_cart_quantity' );

	woocommerce_quantity_input(
		array(
			'min_value'   => apply_filters( 'woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product ),
			'max_value'   => apply_filters( 'woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product ),
			'input_value' => $product->get_min_purchase_quantity(),
		)
	);

	do_action( 'woocommerce_after_add_to_cart_quantity' );
	?>

	<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" class="<?php echo esc_attr( TF_Bundles_Settings::button_class( 'single_add_to_cart_button' ) ); ?>"><?php echo esc_html( empty( $tf_bundles_ui['button_text'] ) ? $product->single_add_to_cart_text() : $tf_bundles_ui['button_text'] ); ?></button>
	</div>

	<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
</form>
<?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>
