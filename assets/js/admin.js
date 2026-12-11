/* global jQuery, tfBundlesAdmin */
jQuery( function ( $ ) {
	'use strict';

	var type = tfBundlesAdmin.type;
	var $panel = $( '#tf_bundles_data' );
	var $tbody = $panel.find( '.ipb-items-table tbody' );
	var $productType = $( 'select#product-type' );

	// Let bundles use the General tab's price and tax fields.
	$( '.options_group.pricing' ).addClass( 'show_if_' + type );
	$( '#general_product_data ._tax_status_field' ).closest( '.options_group' ).addClass( 'show_if_' + type );

	function newId() {
		return 'i' + Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 6 );
	}

	function refresh() {
		var isBundle = $productType.val() === type;
		var mode = $( '#_tf_bundles_mode' ).val();
		var pricing = $( '#_tf_bundles_pricing' ).val();
		var isMixMatch = mode === 'mix_match';

		if ( isBundle ) {
			$( '.options_group.pricing' ).toggle( pricing === 'fixed' );
		}

		$panel.find( '.ipb-show-if-sum' ).toggle( pricing === 'sum' );
		$panel.find( '.ipb-show-if-mm' ).toggle( isMixMatch );
		$panel.find( '.ipb-col-optional' ).toggle( ! isMixMatch );
		$panel.find( '.ipb-label-fixed' ).toggle( ! isMixMatch );
		$panel.find( '.ipb-label-mm' ).toggle( isMixMatch );
		$panel.find( '.ipb-col-qty input' ).attr( 'min', isMixMatch ? 0 : 1 );
		$tbody.find( '.ipb-empty' ).prop( 'hidden', $tbody.find( 'tr.ipb-item' ).length > 0 );
	}

	$( document.body ).on( 'woocommerce-product-type-change', refresh );
	$panel.on( 'change', '#_tf_bundles_mode, #_tf_bundles_pricing', refresh );

	// Add a row.
	var counter = $tbody.find( 'tr.ipb-item' ).length;
	$panel.on( 'click', '.ipb-add-item', function ( e ) {
		e.preventDefault();
		var html = $( '#tmpl-ipb-item-row' ).html()
			.replace( /\{\{INDEX\}\}/g, 'n' + ( counter++ ) )
			.replace( /\{\{ID\}\}/g, newId() );

		var $row = $( html.trim() );
		$tbody.find( '.ipb-empty' ).before( $row );
		$( document.body ).trigger( 'wc-enhanced-select-init' );
		refresh();
		$row.find( 'select.wc-product-search' ).selectWoo( 'open' );
	} );

	// Remove a row.
	$panel.on( 'click', '.ipb-remove-item', function ( e ) {
		e.preventDefault();
		var $row = $( this ).closest( 'tr' );
		var hasProduct = !! $row.find( 'select' ).val();
		if ( ! hasProduct || window.confirm( tfBundlesAdmin.confirmRemove ) ) {
			$row.remove();
			refresh();
		}
	} );

	// Drag to reorder.
	$tbody.sortable( {
		items: 'tr.ipb-item',
		handle: '.ipb-handle',
		axis: 'y',
		helper: function ( e, $tr ) {
			var $cells = $tr.children();
			var $helper = $tr.clone();
			$helper.children().each( function ( i ) {
				$( this ).width( $cells.eq( i ).width() );
			} );
			return $helper;
		}
	} );

	// Re-run WooCommerce's show/hide logic now that the classes above exist.
	$productType.trigger( 'change' );
	refresh();
} );
