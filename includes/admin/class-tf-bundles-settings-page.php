<?php
/**
 * WooCommerce → Settings → Bundles.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab.
 */
class TF_Bundles_Settings_Page extends WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'tf_bundles';
		$this->label = __( 'Bundles', 'thefareed-bundle-builder-for-woocommerce' );

		parent::__construct();

		add_action( 'woocommerce_admin_field_tf_bundles_palette', array( $this, 'palette_field' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize' ), 10, 3 );
		add_action( 'woocommerce_update_options_' . $this->id, array( 'TF_Bundles_Settings', 'flush' ), 20 );
	}

	/**
	 * Sections.
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		return array(
			''        => __( 'Colours & style', 'thefareed-bundle-builder-for-woocommerce' ),
			'labels'  => __( 'Text labels', 'thefareed-bundle-builder-for-woocommerce' ),
			'display' => __( 'Display', 'thefareed-bundle-builder-for-woocommerce' ),
		);
	}

	/**
	 * Option id inside the single settings array.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private function id( $key ) {
		return TF_Bundles_Settings::OPTION . '[' . $key . ']';
	}

	/**
	 * Colours & style.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$d       = TF_Bundles_Settings::defaults();
		$palette = TF_Bundles_Settings::theme_palette();

		$slugs = array();
		foreach ( $palette as $slug => $entry ) {
			$slugs[ $slug ] = $entry['name'];
		}

		$auto_label = static function ( $role ) use ( $palette ) {
			$slug = TF_Bundles_Settings::detect_slug( $role );
			if ( ! $slug ) {
				return __( 'Automatic', 'thefareed-bundle-builder-for-woocommerce' );
			}
			/* translators: %s: colour name from the theme palette */
			return sprintf( __( 'Automatic (%s)', 'thefareed-bundle-builder-for-woocommerce' ), $palette[ $slug ]['name'] );
		};

		return array(
			array(
				'type' => 'title',
				'id'   => 'tf_bundles_colors_title',
				'name' => __( 'Colours', 'thefareed-bundle-builder-for-woocommerce' ),
				'desc' => __( 'Bundles and the "Frequently bought together" box can follow your theme\'s colours or use their own.', 'thefareed-bundle-builder-for-woocommerce' ),
			),
			array(
				'id'      => $this->id( 'color_mode' ),
				'name'    => __( 'Colour source', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'radio',
				'default' => $d['color_mode'],
				'options' => array(
					'theme'  => __( 'Use my theme\'s colours (recommended, updates when you change theme)', 'thefareed-bundle-builder-for-woocommerce' ),
					'custom' => __( 'Custom colours', 'thefareed-bundle-builder-for-woocommerce' ),
				),
			),
			array(
				'id'        => 'tf_bundles_palette',
				'name'      => __( 'Detected theme palette', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'      => 'tf_bundles_palette',
				'is_option' => false,
			),
			array(
				'id'       => $this->id( 'theme_primary' ),
				'name'     => __( 'Buttons and checks use', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'     => 'select',
				'class'    => 'ipb-theme-only',
				'default'  => 'auto',
				'options'  => array( 'auto' => $auto_label( 'primary' ) ) + $slugs,
				'desc_tip' => __( 'Which colour from your theme palette to use. Automatic also looks for Elementor, Astra, Kadence and Blocksy global colours.', 'thefareed-bundle-builder-for-woocommerce' ),
			),
			array(
				'id'       => $this->id( 'theme_secondary' ),
				'name'     => __( 'Savings and badges use', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'     => 'select',
				'class'    => 'ipb-theme-only',
				'default'  => 'auto',
				'options'  => array( 'auto' => $auto_label( 'secondary' ) ) + $slugs,
				'desc_tip' => __( 'Used for the "You save" text, the "Optional" badge and the discount note. Falls back to green when the theme has no secondary colour.', 'thefareed-bundle-builder-for-woocommerce' ),
			),
			array(
				'id'      => $this->id( 'primary' ),
				'name'    => __( 'Primary colour', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'color',
				'class'   => 'ipb-custom-only',
				'css'     => 'width:6em;',
				'default' => $d['primary'],
				'desc'    => __( 'Buttons, check marks, selected items.', 'thefareed-bundle-builder-for-woocommerce' ),
			),
			array(
				'id'      => $this->id( 'button_text' ),
				'name'    => __( 'Button text colour', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'color',
				'class'   => 'ipb-custom-only',
				'css'     => 'width:6em;',
				'default' => $d['button_text'],
			),
			array(
				'id'      => $this->id( 'secondary' ),
				'name'    => __( 'Savings colour', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'color',
				'class'   => 'ipb-custom-only',
				'css'     => 'width:6em;',
				'default' => $d['secondary'],
				'desc'    => __( '"You save" text, badges and discount notes.', 'thefareed-bundle-builder-for-woocommerce' ),
			),
			array(
				'id'      => $this->id( 'error' ),
				'name'    => __( 'Error colour', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'color',
				'class'   => 'ipb-custom-only',
				'css'     => 'width:6em;',
				'default' => $d['error'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'tf_bundles_colors_title',
			),
			array(
				'type' => 'title',
				'id'   => 'tf_bundles_style_title',
				'name' => __( 'Layout and buttons', 'thefareed-bundle-builder-for-woocommerce' ),
			),
			array(
				'id'      => $this->id( 'layout' ),
				'name'    => __( 'Bundle layout', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'select',
				'default' => $d['layout'],
				'options' => array(
					'list'    => __( 'List (rows inside one box)', 'thefareed-bundle-builder-for-woocommerce' ),
					'cards'   => __( 'Cards (one card per product)', 'thefareed-bundle-builder-for-woocommerce' ),
					'minimal' => __( 'Minimal (no boxes, divider lines only)', 'thefareed-bundle-builder-for-woocommerce' ),
				),
			),
			array(
				'id'                => $this->id( 'radius' ),
				'name'              => __( 'Corner radius (px)', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'              => 'number',
				'default'           => $d['radius'],
				'css'               => 'width:6em;',
				'custom_attributes' => array(
					'min'  => 0,
					'max'  => 30,
					'step' => 1,
				),
			),
			array(
				'id'      => $this->id( 'button_style' ),
				'name'    => __( 'Button style', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'select',
				'default' => $d['button_style'],
				'options' => array(
					'theme'   => __( 'Theme default (keeps your theme\'s button design)', 'thefareed-bundle-builder-for-woocommerce' ),
					'filled'  => __( 'Filled with the primary colour', 'thefareed-bundle-builder-for-woocommerce' ),
					'outline' => __( 'Outline in the primary colour', 'thefareed-bundle-builder-for-woocommerce' ),
				),
			),
			array(
				'id'      => $this->id( 'button_full' ),
				'name'    => __( 'Full-width button', 'thefareed-bundle-builder-for-woocommerce' ),
				'desc'    => __( 'Stretch the add-to-cart button to the full width', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => $d['button_full'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'tf_bundles_style_title',
			),
		);
	}

	/**
	 * Text labels.
	 *
	 * @return array
	 */
	protected function get_settings_for_labels_section() {
		$defaults = TF_Bundles_Settings::default_labels();
		$names    = array(
			'bundle_button' => __( 'Bundle button', 'thefareed-bundle-builder-for-woocommerce' ),
			'total'         => __( 'Bundle total label', 'thefareed-bundle-builder-for-woocommerce' ),
			'you_save'      => __( 'Savings text', 'thefareed-bundle-builder-for-woocommerce' ),
			'optional'      => __( 'Optional badge', 'thefareed-bundle-builder-for-woocommerce' ),
			'add'           => __( 'Optional item checkbox', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_title'     => __( '"Bought together" title', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_note'      => __( '"Bought together" discount note', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_this_item' => __( 'Current product label', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_total'     => __( '"Bought together" total label', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_button'    => __( '"Bought together" button', 'thefareed-bundle-builder-for-woocommerce' ),
		);

		$settings = array(
			array(
				'type' => 'title',
				'id'   => 'tf_bundles_labels_title',
				'name' => __( 'Text labels', 'thefareed-bundle-builder-for-woocommerce' ),
				/* translators: %s is shown as-is to the store owner; keep it unchanged. */
				'desc' => __( 'Leave a field empty to use the default text, which is translated into your site language. In the savings text and discount note, %s is replaced with the amount.', 'thefareed-bundle-builder-for-woocommerce' ),
			),
		);

		foreach ( $names as $key => $name ) {
			$settings[] = array(
				'id'          => $this->id( 'label_' . $key ),
				'name'        => $name,
				'type'        => 'text',
				'default'     => '',
				'placeholder' => $defaults[ $key ],
				'css'         => 'min-width:20em;',
			);
		}

		$settings[] = array(
			'type' => 'sectionend',
			'id'   => 'tf_bundles_labels_title',
		);

		return $settings;
	}

	/**
	 * Display.
	 *
	 * @return array
	 */
	protected function get_settings_for_display_section() {
		$d = TF_Bundles_Settings::defaults();

		return array(
			array(
				'type' => 'title',
				'id'   => 'tf_bundles_display_title',
				'name' => __( 'Display', 'thefareed-bundle-builder-for-woocommerce' ),
				'desc' => sprintf(
					/* translators: 1: bundle shortcode, 2: bought-together shortcode */
					__( 'To show a bundle or a "Frequently bought together" box anywhere, use the Product Bundle block or the shortcodes %1$s and %2$s.', 'thefareed-bundle-builder-for-woocommerce' ),
					'<code>[tf_bundles id="123"]</code>',
					'<code>[tf_bundles_fbt id="45"]</code>'
				),
			),
			array(
				'id'            => $this->id( 'show_images' ),
				'name'          => __( 'Show', 'thefareed-bundle-builder-for-woocommerce' ),
				'desc'          => __( 'Product images', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'          => 'checkbox',
				'default'       => $d['show_images'],
				'checkboxgroup' => 'start',
			),
			array(
				'id'            => $this->id( 'show_savings' ),
				'desc'          => __( 'Savings amount ("You save …")', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'          => 'checkbox',
				'default'       => $d['show_savings'],
				'checkboxgroup' => '',
			),
			array(
				'id'            => $this->id( 'show_badge' ),
				'desc'          => __( '"Optional" badge on optional items', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'          => 'checkbox',
				'default'       => $d['show_badge'],
				'checkboxgroup' => 'end',
			),
			array(
				'id'      => $this->id( 'fbt_position' ),
				'name'    => __( '"Bought together" position', 'thefareed-bundle-builder-for-woocommerce' ),
				'type'    => 'select',
				'default' => $d['fbt_position'],
				'options' => array(
					'after_summary' => __( 'Below the product summary, above the tabs', 'thefareed-bundle-builder-for-woocommerce' ),
					'after_tabs'    => __( 'Below the tabs, above related products', 'thefareed-bundle-builder-for-woocommerce' ),
					'in_summary'    => __( 'Under the add to cart button', 'thefareed-bundle-builder-for-woocommerce' ),
					'tab'           => __( 'In its own product tab', 'thefareed-bundle-builder-for-woocommerce' ),
					'none'          => __( 'Hidden (use the block or shortcode)', 'thefareed-bundle-builder-for-woocommerce' ),
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'tf_bundles_display_title',
			),
		);
	}

	/**
	 * Swatches of the detected theme palette.
	 *
	 * @param array $field Field.
	 */
	public function palette_field( $field ) {
		$palette = TF_Bundles_Settings::theme_palette();
		?>
		<tr valign="top" class="ipb-theme-only">
			<th scope="row" class="titledesc"><?php echo esc_html( $field['name'] ); ?></th>
			<td class="forminp">
				<?php if ( $palette ) : ?>
					<div class="ipb-swatches">
						<?php foreach ( $palette as $slug => $entry ) : ?>
							<span class="ipb-swatch" title="<?php echo esc_attr( $slug ); ?>">
								<i style="background:<?php echo esc_attr( $entry['color'] ); ?>"></i><?php echo esc_html( $entry['name'] ); ?>
							</span>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'Your theme does not publish a colour palette. Global colours from Elementor, Astra, Kadence or Blocksy are used when available; otherwise bundles follow your text colour.', 'thefareed-bundle-builder-for-woocommerce' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Sanitise our values.
	 *
	 * @param mixed $value     Sanitised by WooCommerce.
	 * @param array $option    Field.
	 * @param mixed $raw_value Raw value.
	 * @return mixed
	 */
	public function sanitize( $value, $option, $raw_value ) {
		if ( empty( $option['id'] ) || 0 !== strpos( $option['id'], TF_Bundles_Settings::OPTION . '[' ) ) {
			return $value;
		}

		$key      = substr( $option['id'], strlen( TF_Bundles_Settings::OPTION ) + 1, -1 );
		$defaults = TF_Bundles_Settings::defaults();

		if ( in_array( $key, array( 'primary', 'button_text', 'secondary', 'error' ), true ) ) {
			$hex = sanitize_hex_color( is_string( $raw_value ) ? trim( $raw_value ) : '' );
			return $hex ? $hex : $defaults[ $key ];
		}
		if ( 'radius' === $key ) {
			return min( 30, absint( $raw_value ) );
		}
		if ( 'color_mode' === $key ) {
			return 'custom' === $raw_value ? 'custom' : 'theme';
		}
		if ( in_array( $key, array( 'theme_primary', 'theme_secondary' ), true ) ) {
			$slug = sanitize_key( (string) $raw_value );
			return ( 'auto' === $slug || isset( TF_Bundles_Settings::theme_palette()[ $slug ] ) ) ? $slug : 'auto';
		}
		if ( 0 === strpos( $key, 'label_' ) ) {
			return sanitize_text_field( (string) $raw_value );
		}

		return $value;
	}
}

