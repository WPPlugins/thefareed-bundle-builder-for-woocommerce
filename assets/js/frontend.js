/**
 * TheFareed Bundle Builder – live bundle prices and "Frequently bought together" (no jQuery).
 */
( function () {
	'use strict';

	var params = window.tfBundlesParams || {};
	var cur = params.currency || {};
	var i18n = params.i18n || {};

	function sprintf( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( str || '' ).replace( /%(\d+\$)?[sd]/g, function ( m, pos ) {
			return pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
		} );
	}

	function num( value ) {
		var n = parseFloat( value );
		return isNaN( n ) ? 0 : n;
	}

	function formatPrice( amount ) {
		var decimals = parseInt( cur.decimals, 10 ) || 0;
		var parts = Math.abs( amount ).toFixed( decimals ).split( '.' );
		var whole = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, cur.thousand_sep || '' );
		var n = decimals > 0 ? whole + ( cur.decimal_sep || '.' ) + parts[ 1 ] : whole;
		var sym = cur.symbol || '';
		var out = {
			right: n + sym,
			left_space: sym + ' ' + n,
			right_space: n + ' ' + sym
		}[ cur.position ] || sym + n;
		return ( amount < 0 ? '-' : '' ) + out;
	}

	function setPrice( target, price, regular ) {
		target.textContent = '';
		if ( regular > price + 0.0001 ) {
			var del = document.createElement( 'del' );
			var ins = document.createElement( 'ins' );
			del.textContent = formatPrice( regular );
			ins.textContent = formatPrice( price );
			target.appendChild( del );
			target.appendChild( document.createTextNode( ' ' ) );
			target.appendChild( ins );
		} else {
			target.textContent = formatPrice( price );
		}
	}

	function each( root, selector, fn ) {
		Array.prototype.forEach.call( root.querySelectorAll( selector ), fn );
	}

	/* ------------------------------------------------------------------
	 * Bundle form.
	 * ---------------------------------------------------------------- */

	function Bundle( form ) {
		var self = this;
		this.form = form;
		this.errors = [];
		try {
			this.cfg = JSON.parse( form.getAttribute( 'data-ipb' ) ) || {};
		} catch ( e ) {
			this.cfg = {};
		}
		this.button = form.querySelector( '.single_add_to_cart_button' );
		this.error = form.querySelector( '.ipb-error' );

		var onChange = function ( e ) {
			if ( e.target.matches( '.ipb-optional, .ipb-mm-qty, .ipb-variation' ) ) {
				self.update();
			}
		};
		form.addEventListener( 'change', onChange );
		form.addEventListener( 'input', onChange );

		form.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.ipb-plus, .ipb-minus' );
			if ( ! btn || ! form.contains( btn ) ) {
				return;
			}
			var input = btn.parentNode.querySelector( '.ipb-mm-qty' );
			var max = input.getAttribute( 'max' );
			var limit = max !== null && max !== '' ? parseInt( max, 10 ) : Infinity;
			var val = ( parseInt( input.value, 10 ) || 0 ) + ( btn.classList.contains( 'ipb-plus' ) ? 1 : -1 );
			input.value = Math.max( 0, Math.min( limit, val ) );
			self.update();
		} );

		form.addEventListener( 'submit', function ( e ) {
			self.update();
			if ( self.errors.length ) {
				e.preventDefault();
				if ( self.error ) {
					self.error.textContent = self.errors.join( ' ' );
					self.error.hidden = false;
				}
			}
		} );

		this.update();
	}

	Bundle.prototype.update = function () {
		var cfg = this.cfg;
		var form = this.form;
		var isMixMatch = cfg.mode === 'mix_match';
		var total = 0;
		var regular = 0;
		var count = 0;
		var missing = [];

		each( form, '.ipb-item', function ( item ) {
			var d = item.dataset;
			var price = num( d.price );
			var reg = num( d.regular ) || price;
			var qtyInput = item.querySelector( '.ipb-mm-qty' );
			var qty;

			if ( isMixMatch ) {
				qty = qtyInput ? parseInt( qtyInput.value, 10 ) || 0 : 0;
			} else {
				qty = parseInt( d.qty, 10 ) || 1;
				var optional = item.querySelector( '.ipb-optional' );
				if ( d.optional === '1' && ! ( optional && optional.checked ) ) {
					qty = 0;
				}
			}

			if ( d.variable === '1' ) {
				var select = item.querySelector( '.ipb-variation' );
				var opt = select && select.options[ select.selectedIndex ];
				if ( opt && opt.value ) {
					price = num( opt.dataset.price );
					reg = num( opt.dataset.regular ) || price;
					var priceEl = item.querySelector( '.ipb-item__price' );
					if ( priceEl && opt.dataset.priceHtml ) {
						priceEl.innerHTML = opt.dataset.priceHtml;
					}

					// Respect the chosen variation's stock in Mix & Match.
					if ( isMixMatch && qtyInput ) {
						var limits = [ opt.dataset.max, d.itemMax ].filter( function ( v ) {
							return v !== '' && v !== undefined && parseInt( v, 10 ) > 0;
						} ).map( Number );
						if ( limits.length ) {
							var max = Math.min.apply( null, limits );
							qtyInput.setAttribute( 'max', max );
							if ( qty > max ) {
								qty = max;
								qtyInput.value = max;
							}
						}
					}
				} else if ( qty > 0 ) {
					missing.push( d.name );
					price = 0;
					reg = 0;
				}
			}

			item.classList.toggle( 'is-selected', qty > 0 );
			total += price * qty;
			regular += reg * qty;
			count += qty;
		} );

		var finalPrice = total;
		if ( cfg.pricing === 'fixed' ) {
			finalPrice = num( cfg.fixed_price );
		} else if ( cfg.discount > 0 ) {
			finalPrice = cfg.discount_type === 'percent' ? total * ( 1 - cfg.discount / 100 ) : total - cfg.discount;
			finalPrice = Math.max( 0, finalPrice );
		}

		var errors = [];
		if ( isMixMatch ) {
			if ( count < cfg.mm_min ) {
				errors.push( sprintf( i18n.mm_too_few, cfg.mm_min ) );
			} else if ( cfg.mm_max && count > cfg.mm_max ) {
				errors.push( sprintf( i18n.mm_too_many, cfg.mm_max ) );
			}

			var status = form.querySelector( '.ipb-mm-status' );
			if ( status ) {
				status.textContent = cfg.mm_max && cfg.mm_max === cfg.mm_min
					? sprintf( i18n.mm_status, count, cfg.mm_min )
					: sprintf( i18n.mm_status_min, count, cfg.mm_min );
				status.classList.toggle( 'is-complete', ! errors.length );
			}

			// Stop "+" once the box is full or the item is at its limit.
			var full = cfg.mm_max && count >= cfg.mm_max;
			each( form, '.ipb-plus', function ( plus ) {
				var input = plus.parentNode.querySelector( '.ipb-mm-qty' );
				var max = input.getAttribute( 'max' );
				var atMax = max !== null && max !== '' && ( parseInt( input.value, 10 ) || 0 ) >= parseInt( max, 10 );
				plus.disabled = input.disabled || !! full || atMax;
			} );
			each( form, '.ipb-minus', function ( minus ) {
				var input = minus.parentNode.querySelector( '.ipb-mm-qty' );
				minus.disabled = input.disabled || ( parseInt( input.value, 10 ) || 0 ) <= 0;
			} );
		} else if ( count === 0 ) {
			errors.push( i18n.select_one );
		}

		if ( missing.length ) {
			errors.push( sprintf( i18n.choose_options, missing.join( ', ' ) ) );
		}

		this.errors = errors;

		var priceEl = form.querySelector( '.ipb-total__price' );
		if ( priceEl ) {
			setPrice( priceEl, finalPrice, Math.max( regular, finalPrice ) );
		}

		var save = form.querySelector( '.ipb-total__save' );
		if ( save ) {
			var saving = regular - finalPrice;
			save.textContent = saving > 0.005 && count > 0 ? sprintf( cfg.you_save || i18n.you_save, formatPrice( saving ) ) : '';
		}

		if ( this.button ) {
			this.button.classList.toggle( 'disabled', errors.length > 0 );
			this.button.setAttribute( 'aria-disabled', errors.length > 0 ? 'true' : 'false' );
		}
		if ( ! errors.length && this.error ) {
			this.error.hidden = true;
			this.error.textContent = '';
		}
	};

	/* ------------------------------------------------------------------
	 * Frequently bought together.
	 * ---------------------------------------------------------------- */

	function FBT( box ) {
		var self = this;
		this.box = box;
		this.discount = num( box.dataset.discount );

		box.addEventListener( 'change', function ( e ) {
			if ( ! e.target.matches( '.ipb-fbt__check' ) ) {
				return;
			}
			var image = box.querySelector( '.ipb-fbt__image[data-id="' + e.target.value + '"]' );
			if ( image ) {
				image.classList.toggle( 'is-off', ! e.target.checked );
			}
			self.update();
		} );

		box.addEventListener( 'click', function ( e ) {
			var button = e.target.closest( '.ipb-fbt__add' );
			if ( button && box.contains( button ) ) {
				e.preventDefault();
				self.add( button );
			}
		} );

		this.update();
	}

	FBT.prototype.update = function () {
		var checked = this.box.querySelectorAll( '.ipb-fbt__check:checked' );
		var total = 0;
		each( this.box, '.ipb-fbt__check:checked', function ( input ) {
			total += num( input.dataset.price );
		} );
		var final = checked.length >= 2 && this.discount > 0 ? total * ( 1 - this.discount / 100 ) : total;
		var target = this.box.querySelector( '.ipb-fbt__total-price' );
		if ( target ) {
			setPrice( target, final, total );
		}
	};

	FBT.prototype.add = function ( button ) {
		var box = this.box;
		var msg = box.querySelector( '.ipb-fbt__message' );
		var label = button.textContent;
		var body = new URLSearchParams();

		body.append( 'action', 'tf_bundles_fbt_add' );
		body.append( 'nonce', params.fbt_nonce || '' );
		body.append( 'product_id', box.dataset.product );
		each( box, '.ipb-fbt__check:checked:not(:disabled)', function ( input ) {
			body.append( 'items[]', input.value );
		} );

		button.disabled = true;
		button.classList.add( 'loading' );
		button.textContent = i18n.adding;
		msg.classList.remove( 'is-error' );
		msg.textContent = '';

		function fail( text ) {
			msg.classList.add( 'is-error' );
			msg.textContent = text || i18n.error;
		}

		fetch( params.ajax_url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} ).then( function ( r ) {
			return r.json();
		} ).then( function ( res ) {
			if ( ! res || ! res.success ) {
				fail( res && res.data && res.data.message );
				return;
			}
			msg.textContent = res.data.message + ' ';
			var link = document.createElement( 'a' );
			link.href = res.data.cart_url;
			link.textContent = i18n.view_cart;
			msg.appendChild( link );
			if ( res.data.errors && res.data.errors.length ) {
				var err = document.createElement( 'div' );
				err.className = 'is-error';
				err.textContent = res.data.errors.join( ' ' );
				msg.appendChild( err );
			}

			// Refresh classic mini carts (jQuery events) and the Mini-Cart block.
			if ( window.jQuery ) {
				window.jQuery( document.body ).trigger( 'added_to_cart', [ res.data.fragments, res.data.cart_hash, window.jQuery( button ) ] );
			}
			document.body.dispatchEvent( new CustomEvent( 'wc-blocks_added_to_cart', { bubbles: true, cancelable: true } ) );
		} ).catch( function () {
			fail();
		} ).then( function () {
			button.disabled = false;
			button.classList.remove( 'loading' );
			button.textContent = label;
		} );
	};

	/* ------------------------------------------------------------------
	 * Boot. window.tfBundlesInit() can be called again after content is loaded
	 * dynamically (quick views, page builders).
	 * ---------------------------------------------------------------- */

	function init( root ) {
		root = root || document;
		each( root, '.ipb-bundle-form', function ( form ) {
			if ( ! form.tfBundlesReady ) {
				form.tfBundlesReady = true;
				new Bundle( form );
			}
		} );
		each( root, '.ipb-fbt', function ( box ) {
			if ( ! box.tfBundlesReady ) {
				box.tfBundlesReady = true;
				new FBT( box );
			}
		} );
	}

	window.tfBundlesInit = init;

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}
} )();
