/**
 * Product Bundle block (editor). Rendered on the server; written without a build step.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	var showOptions = [
		{ label: __( 'Store setting', 'thefareed-bundle-builder-for-woocommerce' ), value: '' },
		{ label: __( 'Show', 'thefareed-bundle-builder-for-woocommerce' ), value: 'yes' },
		{ label: __( 'Hide', 'thefareed-bundle-builder-for-woocommerce' ), value: 'no' }
	];

	/**
	 * Search products through the Store API and pick one.
	 */
	function ProductPicker( props ) {
		var wanted = props.display === 'fbt' ? 'simple' : 'tf_bundle';
		var state = useState( [] );
		var options = state[ 0 ];
		var setOptions = state[ 1 ];
		var searchState = useState( '' );
		var search = searchState[ 0 ];
		var setSearch = searchState[ 1 ];

		useEffect( function () {
			var path = '/wc/store/v1/products?per_page=20&type=' + wanted + '&search=' + encodeURIComponent( search );
			var cancelled = false;
			wp.apiFetch( { path: path } ).then( function ( products ) {
				if ( cancelled ) {
					return;
				}
				var list = ( products || [] ).filter( function ( p ) {
					return p.type === wanted;
				} ).map( function ( p ) {
					return { value: p.id, label: p.name + ' (#' + p.id + ')' };
				} );
				if ( props.value && ! list.some( function ( o ) { return o.value === props.value; } ) ) {
					list.unshift( { value: props.value, label: '#' + props.value } );
				}
				setOptions( list );
			} ).catch( function () {
				setOptions( props.value ? [ { value: props.value, label: '#' + props.value } ] : [] );
			} );
			return function () {
				cancelled = true;
			};
		}, [ search, wanted ] );

		return el( c.ComboboxControl, {
			label: props.display === 'fbt'
				? __( 'Main product', 'thefareed-bundle-builder-for-woocommerce' )
				: __( 'Bundle', 'thefareed-bundle-builder-for-woocommerce' ),
			help: props.display === 'fbt'
				? __( 'A simple product with "Frequently bought together" products set on its Linked Products tab. Leave empty on product pages to use the current product.', 'thefareed-bundle-builder-for-woocommerce' )
				: __( 'Search for a product of type "Product bundle".', 'thefareed-bundle-builder-for-woocommerce' ),
			value: props.value || null,
			options: options,
			onFilterValueChange: setSearch,
			onChange: function ( value ) {
				props.onChange( value ? parseInt( value, 10 ) : 0 );
			}
		} );
	}

	function ColorSetting( props ) {
		var colors = wp.data.select( 'core/block-editor' ).getSettings().colors || [];
		return el( c.BaseControl, { label: props.label, help: __( 'Leave empty to use the store setting.', 'thefareed-bundle-builder-for-woocommerce' ), __nextHasNoMarginBottom: true },
			el( c.ColorPalette, {
				colors: colors,
				value: props.value || undefined,
				onChange: function ( value ) {
					props.onChange( value || '' );
				},
				clearable: true
			} )
		);
	}

	wp.blocks.registerBlockType( 'tf-bundles/product-bundle', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = be.useBlockProps();
			var isFbt = a.display === 'fbt';

			var controls = el( be.InspectorControls, {},
				el( c.PanelBody, { title: __( 'Content', 'thefareed-bundle-builder-for-woocommerce' ) },
					el( c.SelectControl, {
						label: __( 'Show', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.display,
						options: [
							{ label: __( 'Product bundle', 'thefareed-bundle-builder-for-woocommerce' ), value: 'bundle' },
							{ label: __( 'Frequently bought together', 'thefareed-bundle-builder-for-woocommerce' ), value: 'fbt' }
						],
						onChange: function ( value ) {
							set( { display: value, productId: 0 } );
						},
						__nextHasNoMarginBottom: true
					} ),
					el( ProductPicker, {
						display: a.display,
						value: a.productId,
						onChange: function ( value ) {
							set( { productId: value } );
						}
					} ),
					isFbt ? el( c.TextControl, {
						label: __( 'Title', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.title,
						placeholder: __( 'Store setting', 'thefareed-bundle-builder-for-woocommerce' ),
						onChange: function ( value ) {
							set( { title: value } );
						},
						__nextHasNoMarginBottom: true
					} ) : el( c.SelectControl, {
						label: __( 'Product name and price above the bundle', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.showTitle,
						options: [
							{ label: __( 'Show', 'thefareed-bundle-builder-for-woocommerce' ), value: '' },
							{ label: __( 'Hide', 'thefareed-bundle-builder-for-woocommerce' ), value: 'no' }
						],
						onChange: function ( value ) {
							set( { showTitle: value } );
						},
						__nextHasNoMarginBottom: true
					} ),
					el( c.TextControl, {
						label: __( 'Button text', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.buttonText,
						placeholder: __( 'Store setting', 'thefareed-bundle-builder-for-woocommerce' ),
						onChange: function ( value ) {
							set( { buttonText: value } );
						},
						__nextHasNoMarginBottom: true
					} )
				),
				el( c.PanelBody, { title: __( 'Style', 'thefareed-bundle-builder-for-woocommerce' ), initialOpen: false },
					el( c.SelectControl, {
						label: __( 'Layout', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.layout,
						options: [
							{ label: __( 'Store setting', 'thefareed-bundle-builder-for-woocommerce' ), value: '' },
							{ label: __( 'List', 'thefareed-bundle-builder-for-woocommerce' ), value: 'list' },
							{ label: __( 'Cards', 'thefareed-bundle-builder-for-woocommerce' ), value: 'cards' },
							{ label: __( 'Minimal', 'thefareed-bundle-builder-for-woocommerce' ), value: 'minimal' }
						],
						onChange: function ( value ) {
							set( { layout: value } );
						},
						__nextHasNoMarginBottom: true
					} ),
					el( c.SelectControl, {
						label: __( 'Button style', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.buttonStyle,
						options: [
							{ label: __( 'Store setting', 'thefareed-bundle-builder-for-woocommerce' ), value: '' },
							{ label: __( 'Theme default', 'thefareed-bundle-builder-for-woocommerce' ), value: 'theme' },
							{ label: __( 'Filled', 'thefareed-bundle-builder-for-woocommerce' ), value: 'filled' },
							{ label: __( 'Outline', 'thefareed-bundle-builder-for-woocommerce' ), value: 'outline' }
						],
						onChange: function ( value ) {
							set( { buttonStyle: value } );
						},
						__nextHasNoMarginBottom: true
					} ),
					el( ColorSetting, {
						label: __( 'Primary colour', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.primary,
						onChange: function ( value ) {
							set( { primary: value } );
						}
					} ),
					el( ColorSetting, {
						label: __( 'Savings colour', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.secondary,
						onChange: function ( value ) {
							set( { secondary: value } );
						}
					} ),
					el( c.SelectControl, {
						label: __( 'Product images', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.showImages,
						options: showOptions,
						onChange: function ( value ) {
							set( { showImages: value } );
						},
						__nextHasNoMarginBottom: true
					} ),
					el( c.SelectControl, {
						label: __( 'Savings amount', 'thefareed-bundle-builder-for-woocommerce' ),
						value: a.showSavings,
						options: showOptions,
						onChange: function ( value ) {
							set( { showSavings: value } );
						},
						__nextHasNoMarginBottom: true
					} )
				)
			);

			var body = ( ! a.productId && ! isFbt )
				? el( c.Placeholder, {
					icon: 'archive',
					label: __( 'Product Bundle', 'thefareed-bundle-builder-for-woocommerce' ),
					instructions: __( 'Choose a bundle in the block settings sidebar.', 'thefareed-bundle-builder-for-woocommerce' )
				} )
				: el( c.Disabled, {}, el( ServerSideRender, {
					block: 'tf-bundles/product-bundle',
					attributes: a,
					EmptyResponsePlaceholder: function () {
						return el( c.Placeholder, {
							icon: 'archive',
							label: __( 'Product Bundle', 'thefareed-bundle-builder-for-woocommerce' ),
							instructions: __( 'Nothing to show. Choose a product in the block settings sidebar.', 'thefareed-bundle-builder-for-woocommerce' )
						} );
					}
				} ) );

			return el( 'div', blockProps, controls, body );
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
