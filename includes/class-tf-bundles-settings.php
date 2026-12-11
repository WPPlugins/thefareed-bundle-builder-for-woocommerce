<?php
/**
 * Store-wide appearance settings: colours, layout, buttons and labels.
 *
 * Everything lives in one autoloaded option, `tf_bundles_settings`.
 *
 * @package TFBundles
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings reader and CSS builder.
 */
class TF_Bundles_Settings {

	/**
	 * Option name.
	 */
	const OPTION = 'tf_bundles_settings';

	/**
	 * Cached settings for this request.
	 *
	 * @var array|null
	 */
	private static $settings = null;

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'color_mode'      => 'theme',
			'theme_primary'   => 'auto',
			'theme_secondary' => 'auto',
			'primary'         => '#2563eb',
			'button_text'     => '#ffffff',
			'secondary'       => '#1a7f37',
			'error'           => '#b32d2e',
			'radius'          => 8,
			'layout'          => 'list',
			'button_style'    => 'theme',
			'button_full'     => 'no',
			'show_images'     => 'yes',
			'show_savings'    => 'yes',
			'show_badge'      => 'yes',
			'fbt_position'    => 'after_summary',
			'label_bundle_button' => '',
			'label_total'         => '',
			'label_you_save'      => '',
			'label_optional'      => '',
			'label_add'           => '',
			'label_fbt_title'     => '',
			'label_fbt_note'      => '',
			'label_fbt_this_item' => '',
			'label_fbt_total'     => '',
			'label_fbt_button'    => '',
		);
	}

	/**
	 * Translated default text for each label.
	 *
	 * @return string[]
	 */
	public static function default_labels() {
		return array(
			'bundle_button' => __( 'Add bundle to cart', 'thefareed-bundle-builder-for-woocommerce' ),
			'total'         => __( 'Bundle price', 'thefareed-bundle-builder-for-woocommerce' ),
			/* translators: %s: amount saved */
			'you_save'      => __( 'You save %s', 'thefareed-bundle-builder-for-woocommerce' ),
			'optional'      => __( 'Optional', 'thefareed-bundle-builder-for-woocommerce' ),
			'add'           => __( 'Add', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_title'     => __( 'Frequently bought together', 'thefareed-bundle-builder-for-woocommerce' ),
			/* translators: %s: discount percentage, e.g. 10% */
			'fbt_note'      => __( 'Buy them together and save %s on each item.', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_this_item' => __( 'This item:', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_total'     => __( 'Total price:', 'thefareed-bundle-builder-for-woocommerce' ),
			'fbt_button'    => __( 'Add selected to cart', 'thefareed-bundle-builder-for-woocommerce' ),
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$settings ) {
			$saved          = get_option( self::OPTION, array() );
			self::$settings = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$settings;
	}

	/**
	 * Forget the cache (after saving).
	 */
	public static function flush() {
		self::$settings = null;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * A label: the store owner's text, or the translated default when blank.
	 *
	 * @param string $key Label key (without the label_ prefix).
	 * @return string
	 */
	public static function label( $key ) {
		$custom   = (string) self::get( 'label_' . $key );
		$defaults = self::default_labels();
		if ( '' !== trim( $custom ) ) {
			return $custom;
		}
		return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	}

	/* -----------------------------------------------------------------
	 * Theme colours.
	 * -------------------------------------------------------------- */

	/**
	 * The active theme's colour palette (theme.json), slug => [ name, color ].
	 *
	 * @return array
	 */
	public static function theme_palette() {
		static $palette = null;
		if ( null !== $palette ) {
			return $palette;
		}

		$palette = array();
		if ( ! function_exists( 'wp_get_global_settings' ) ) {
			return $palette;
		}

		$sets = wp_get_global_settings( array( 'color', 'palette' ) );
		foreach ( array( 'theme', 'custom' ) as $origin ) {
			if ( empty( $sets[ $origin ] ) || ! is_array( $sets[ $origin ] ) ) {
				continue;
			}
			foreach ( $sets[ $origin ] as $entry ) {
				if ( empty( $entry['slug'] ) || empty( $entry['color'] ) ) {
					continue;
				}
				$palette[ sanitize_key( $entry['slug'] ) ] = array(
					'name'  => isset( $entry['name'] ) ? $entry['name'] : $entry['slug'],
					'color' => $entry['color'],
				);
			}
		}

		return $palette;
	}

	/**
	 * Guess which palette slug plays a role.
	 *
	 * @param string $role primary | secondary.
	 * @return string Slug, or '' when nothing fits.
	 */
	public static function detect_slug( $role ) {
		$palette    = self::theme_palette();
		$candidates = 'primary' === $role
			? array( 'primary', 'accent', 'accent-1', 'brand', 'vivid-cyan-blue' )
			: array( 'secondary', 'accent-2', 'tertiary', 'accent-3', 'accent' );

		foreach ( $candidates as $slug ) {
			if ( isset( $palette[ $slug ] ) ) {
				return $slug;
			}
		}
		return '';
	}

	/**
	 * Slug used for a role, honouring the store owner's choice.
	 *
	 * @param string $role primary | secondary.
	 * @return string
	 */
	public static function slug_for( $role ) {
		$chosen  = (string) self::get( 'theme_' . $role );
		$palette = self::theme_palette();

		if ( 'auto' !== $chosen && isset( $palette[ $chosen ] ) ) {
			return $chosen;
		}
		return self::detect_slug( $role );
	}

	/**
	 * CSS value that resolves to the theme's colour for a role.
	 *
	 * Tries the theme.json preset first, then common theme and page-builder
	 * globals, then a safe fallback.
	 *
	 * @param string $role primary | secondary.
	 * @return string
	 */
	private static function theme_color_chain( $role ) {
		$globals = 'primary' === $role
			? array( '--e-global-color-primary', '--ast-global-color-0', '--global-palette1', '--theme-palette-color-1' )
			: array( '--e-global-color-secondary', '--ast-global-color-1', '--global-palette2', '--theme-palette-color-2' );

		$value = 'primary' === $role ? 'currentColor' : '#1a7f37';
		foreach ( array_reverse( $globals ) as $var ) {
			$value = 'var(' . $var . ', ' . $value . ')';
		}

		$slug = self::slug_for( $role );
		if ( $slug ) {
			$value = 'var(--wp--preset--color--' . $slug . ', ' . $value . ')';
		}

		return $value;
	}

	/**
	 * Relative luminance of a hex colour (null when not a hex colour).
	 *
	 * @param string $hex Colour.
	 * @return float|null
	 */
	private static function luminance( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			return null;
		}

		$channels = array();
		foreach ( str_split( $hex, 2 ) as $part ) {
			$c          = hexdec( $part ) / 255;
			$channels[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * WCAG contrast ratio between two hex colours (0 when unknown).
	 *
	 * @param string $a Colour.
	 * @param string $b Colour.
	 * @return float
	 */
	public static function contrast_ratio( $a, $b ) {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		if ( null === $la || null === $lb ) {
			return 0.0;
		}
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Black or white, whichever reads better on a hex colour.
	 *
	 * @param string $hex Colour.
	 * @return string
	 */
	public static function contrast_color( $hex ) {
		$luminance = self::luminance( $hex );
		return null !== $luminance && $luminance > 0.4 ? '#111111' : '#ffffff';
	}

	/**
	 * Known hex value of the theme colour used for a role, if any.
	 *
	 * @param string $role primary | secondary.
	 * @return string
	 */
	private static function known_hex( $role ) {
		$palette = self::theme_palette();
		$slug    = self::slug_for( $role );
		return $slug && isset( $palette[ $slug ] ) ? (string) sanitize_hex_color( $palette[ $slug ]['color'] ) : '';
	}

	/**
	 * The page background from the theme palette (assume white when unknown).
	 *
	 * @return string
	 */
	private static function background_hex() {
		$palette = self::theme_palette();
		foreach ( array( 'base', 'background', 'white' ) as $slug ) {
			if ( isset( $palette[ $slug ] ) && sanitize_hex_color( $palette[ $slug ]['color'] ) ) {
				return $palette[ $slug ]['color'];
			}
		}
		return '#ffffff';
	}

	/**
	 * A colour used for text: when it is too light (or dark) to read on the page
	 * background, blend it towards the text colour so it stays readable.
	 *
	 * @param string $value CSS colour value.
	 * @param string $hex   Its hex value when known.
	 * @param string $bg    Background hex.
	 * @return string
	 */
	private static function readable( $value, $hex, $bg ) {
		if ( $hex && self::contrast_ratio( $hex, $bg ) < 3 ) {
			return 'color-mix(in srgb, ' . $value . ' 35%, currentColor)';
		}
		return $value;
	}

	/**
	 * CSS variables for the whole store.
	 *
	 * @return string
	 */
	public static function css() {
		$s    = self::all();
		$vars = array();

		if ( 'custom' === $s['color_mode'] ) {
			$vars['--ipb-primary']    = self::hex( $s['primary'], '#2563eb' );
			$vars['--ipb-on-primary'] = self::hex( $s['button_text'], '#ffffff' );
			$vars['--ipb-save']       = self::hex( $s['secondary'], '#1a7f37' );
			$vars['--ipb-error']      = self::hex( $s['error'], '#b32d2e' );
		} else {
			$bg            = self::background_hex();
			$primary_hex   = self::known_hex( 'primary' );
			$secondary_hex = self::known_hex( 'secondary' );
			$primary       = self::theme_color_chain( 'primary' );

			$vars['--ipb-primary']      = $primary;
			$vars['--ipb-primary-text'] = self::readable( $primary, $primary_hex, $bg );
			$vars['--ipb-save']         = self::readable( self::theme_color_chain( 'secondary' ), $secondary_hex, $bg );
			$vars['--ipb-on-primary']   = $primary_hex ? self::contrast_color( $primary_hex ) : 'var(--wp--preset--color--base, #ffffff)';
		}

		$vars['--ipb-radius'] = min( 30, absint( $s['radius'] ) ) . 'px';

		$css = '';
		foreach ( $vars as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}

		return '.ipb-ui{' . $css . '}';
	}

	/**
	 * Valid hex colour or a fallback.
	 *
	 * @param string $value    Value.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	private static function hex( $value, $fallback ) {
		$hex = sanitize_hex_color( $value );
		return $hex ? $hex : $fallback;
	}

	/* -----------------------------------------------------------------
	 * Per-render UI options (settings + shortcode/block overrides).
	 * -------------------------------------------------------------- */

	/**
	 * Everything a template needs to style one bundle or "bought together" box.
	 *
	 * @param array $overrides Optional overrides: layout, button_style, button_full,
	 *                         show_images, show_savings, show_badge, primary,
	 *                         secondary, radius, and labels[ key => text ].
	 * @return array
	 */
	public static function ui( $overrides = array() ) {
		$s = self::all();
		$o = is_array( $overrides ) ? $overrides : array();

		$pick = static function ( $key, $allowed ) use ( $s, $o ) {
			$value = isset( $o[ $key ] ) && '' !== $o[ $key ] ? (string) $o[ $key ] : (string) $s[ $key ];
			return in_array( $value, $allowed, true ) ? $value : $allowed[0];
		};
		$flag = static function ( $key ) use ( $s, $o ) {
			$value = isset( $o[ $key ] ) && '' !== $o[ $key ] ? $o[ $key ] : $s[ $key ];
			return in_array( $value, array( true, 1, '1', 'yes', 'true', 'on', 'show' ), true );
		};

		$ui = array(
			'layout'       => $pick( 'layout', array( 'list', 'cards', 'minimal' ) ),
			'button_style' => $pick( 'button_style', array( 'theme', 'filled', 'outline' ) ),
			'button_full'  => $flag( 'button_full' ),
			'show_images'  => $flag( 'show_images' ),
			'show_savings' => $flag( 'show_savings' ),
			'show_badge'   => $flag( 'show_badge' ),
			'labels'       => array(),
		);

		foreach ( array_keys( self::default_labels() ) as $key ) {
			$ui['labels'][ $key ] = ! empty( $o['labels'][ $key ] ) ? (string) $o['labels'][ $key ] : self::label( $key );
		}

		$classes = array(
			'ipb-ui',
			'ipb-layout-' . $ui['layout'],
			'ipb-btn-' . $ui['button_style'],
		);
		if ( $ui['button_full'] ) {
			$classes[] = 'ipb-btn-full';
		}
		if ( ! $ui['show_images'] ) {
			$classes[] = 'ipb-no-images';
		}

		$style = '';
		if ( ! empty( $o['primary'] ) && sanitize_hex_color( $o['primary'] ) ) {
			$primary = sanitize_hex_color( $o['primary'] );
			$style  .= '--ipb-primary:' . $primary . ';--ipb-primary-text:' . $primary . ';--ipb-on-primary:' . self::contrast_color( $primary ) . ';';
		}
		if ( ! empty( $o['secondary'] ) && sanitize_hex_color( $o['secondary'] ) ) {
			$style .= '--ipb-save:' . sanitize_hex_color( $o['secondary'] ) . ';';
		}
		if ( isset( $o['radius'] ) && '' !== $o['radius'] && is_numeric( $o['radius'] ) ) {
			$style .= '--ipb-radius:' . min( 30, absint( $o['radius'] ) ) . 'px;';
		}

		$ui['class'] = implode( ' ', $classes );
		$ui['style'] = $style;

		return apply_filters( 'tf_bundles_ui', $ui, $overrides );
	}

	/**
	 * Button classes for a template.
	 *
	 * @param string $extra Extra classes.
	 * @return string
	 */
	public static function button_class( $extra = '' ) {
		$class = 'button alt ipb-button';
		if ( function_exists( 'wc_wp_theme_get_element_class_name' ) ) {
			$element = wc_wp_theme_get_element_class_name( 'button' );
			if ( $element ) {
				$class .= ' ' . $element;
			}
		}
		return trim( $extra . ' ' . $class );
	}
}
