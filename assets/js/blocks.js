/**
 * Cart & Checkout blocks: indent bundled items and hide their "Remove" link.
 * Data comes from the Store API extension registered in TF_Bundles_Blocks.
 */
( function () {
	'use strict';

	var checkout = window.wc && window.wc.blocksCheckout;
	if ( ! checkout || typeof checkout.registerCheckoutFilters !== 'function' ) {
		return;
	}

	function flags( extensions ) {
		return ( extensions && extensions[ 'tf-bundles' ] ) || {};
	}

	checkout.registerCheckoutFilters( 'tf-bundles', {
		cartItemClass: function ( value, extensions ) {
			var data = flags( extensions );
			if ( data.is_child ) {
				return value + ' ipb-bundled-item';
			}
			if ( data.is_container ) {
				return value + ' ipb-bundle-container';
			}
			return value;
		},
		showRemoveItemLink: function ( value, extensions ) {
			return flags( extensions ).is_child ? false : value;
		}
	} );
} )();
