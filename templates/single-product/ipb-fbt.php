<?php
/**
 * "Frequently bought together" box.
 *
 * Override by copying to yourtheme/woocommerce/single-product/ipb-fbt.php.
 *
 * @package TFBundles
 * @version 1.0.0
 *
 * @var WC_Product   $product  Main product.
 * @var WC_Product[] $offers   Offered products.
 * @var float        $discount Percentage off when bought together.
 * @var array        $ui       Appearance options and labels (see TF_Bundles_Settings::ui()).
 */

defined( 'ABSPATH' ) || exit;

$tf_bundles_ui  = isset( $ui ) && is_array( $ui ) ? $ui : TF_Bundles_Settings::ui();
$tf_bundles_all = array_merge( array( $product ), $offers );
?>
<section class="ipb-fbt <?php echo esc_attr( $tf_bundles_ui['class'] ); ?>"<?php echo $tf_bundles_ui['style'] ? ' style="' . esc_attr( $tf_bundles_ui['style'] ) . '"' : ''; ?> data-product="<?php echo esc_attr( $product->get_id() ); ?>" data-discount="<?php echo esc_attr( wc_format_decimal( $discount ) ); ?>">
	<?php if ( '' !== $tf_bundles_ui['labels']['fbt_title'] ) : ?>
		<h2 class="ipb-fbt__title"><?php echo esc_html( $tf_bundles_ui['labels']['fbt_title'] ); ?></h2>
	<?php endif; ?>

	<?php if ( $discount > 0 && $tf_bundles_ui['show_savings'] ) : ?>
		<p class="ipb-fbt__note">
			<?php echo esc_html( str_replace( '%s', wc_format_localized_decimal( $discount ) . '%', $tf_bundles_ui['labels']['fbt_note'] ) ); ?>
		</p>
	<?php endif; ?>

	<?php if ( $tf_bundles_ui['show_images'] ) : ?>
		<ul class="ipb-fbt__images" aria-hidden="true">
			<?php foreach ( $tf_bundles_all as $tf_bundles_index => $tf_bundles_product ) : ?>
				<?php if ( $tf_bundles_index > 0 ) : ?>
					<li class="ipb-fbt__plus">+</li>
				<?php endif; ?>
				<li class="ipb-fbt__image" data-id="<?php echo esc_attr( $tf_bundles_product->get_id() ); ?>"><?php echo wp_kses_post( $tf_bundles_product->get_image( 'woocommerce_thumbnail' ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<ul class="ipb-fbt__list">
		<?php foreach ( $tf_bundles_all as $tf_bundles_index => $tf_bundles_product ) : ?>
			<?php
			$tf_bundles_is_main = 0 === $tf_bundles_index;
			$tf_bundles_price   = wc_get_price_to_display( $tf_bundles_product );
			$tf_bundles_input   = 'ipb-fbt-' . $product->get_id() . '-' . $tf_bundles_product->get_id();
			?>
			<li class="ipb-fbt__item">
				<input type="checkbox" id="<?php echo esc_attr( $tf_bundles_input ); ?>" class="ipb-fbt__check" value="<?php echo esc_attr( $tf_bundles_product->get_id() ); ?>" data-price="<?php echo esc_attr( wc_format_decimal( $tf_bundles_price ) ); ?>" checked <?php disabled( $tf_bundles_is_main ); ?> />
				<label for="<?php echo esc_attr( $tf_bundles_input ); ?>">
					<?php if ( $tf_bundles_is_main ) : ?>
						<strong><?php echo esc_html( $tf_bundles_ui['labels']['fbt_this_item'] ); ?></strong>
					<?php endif; ?>
					<?php echo esc_html( $tf_bundles_product->get_name() ); ?>
				</label>
				<span class="ipb-fbt__price"><?php echo wp_kses_post( $tf_bundles_product->get_price_html() ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>

	<div class="ipb-fbt__footer">
		<div class="ipb-fbt__total">
			<span><?php echo esc_html( $tf_bundles_ui['labels']['fbt_total'] ); ?></span>
			<span class="ipb-fbt__total-price price"></span>
		</div>
		<button type="button" class="<?php echo esc_attr( TF_Bundles_Settings::button_class( 'ipb-fbt__add' ) ); ?>"><?php echo esc_html( $tf_bundles_ui['labels']['fbt_button'] ); ?></button>
		<div class="ipb-fbt__message" role="status" aria-live="polite"></div>
	</div>
</section>
