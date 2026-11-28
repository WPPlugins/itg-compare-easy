/**
 * ITG Compare Easy — Frontend Script v1.0
 *
 * @package ITG_Compare_Easy
 */
( function ( $, cfg ) {
	'use strict';

	/* =================================================================
	 * 1. Cookie helpers
	 * =============================================================== */
	var Cookie = {
		getItems: function () {
			var raw = Cookie._read( cfg.cookie ) || Cookie._read( cfg.legacyCookie );
			if ( ! raw ) { return []; }
			try {
				var parsed = JSON.parse( decodeURIComponent( raw ) );
				if ( ! Array.isArray( parsed ) ) { return []; }
				return parsed.reduce( function ( items, id ) {
					if ( ( typeof id !== 'number' && typeof id !== 'string' ) || ! /^[1-9]\d*$/.test( String( id ) ) ) {
						return items;
					}
					id = Number( id );
					if ( Number.isSafeInteger( id ) && items.indexOf( id ) === -1 ) { items.push( id ); }
					return items;
				}, [] );
			} catch ( e ) { return []; }
		},
		count: function () { return Cookie.getItems().length; },
		has: function ( id ) { return Cookie.getItems().indexOf( parseInt( id, 10 ) ) !== -1; },
		_read: function ( name ) {
			var match = document.cookie.match(
				new RegExp( '(?:^|;\\s*)' + name.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) + '=([^;]*)' )
			);
			return match ? match[1] : null;
		},
	};

	/* =================================================================
	 * 2. UI helpers
	 * =============================================================== */
	var UI = {
		showEmpty: function () {
			var $wrap = $( '#itgcoea-table-wrap' );
			var message = $wrap.attr( 'data-empty-message' );
			$wrap.replaceWith( $( '<p>', { 'class': 'itgcoea-empty' } ).text(
				typeof message === 'string' ? message : ( cfg.i18n.emptyList || '' )
			) );
		},
		setButtonState: function ( $btn, inList ) {
			var tooltip = inList ? cfg.i18n.added : cfg.i18n.add;
			$btn
				.toggleClass( 'itgcoea-btn--active', inList )
				.attr( 'aria-label', tooltip )
				.attr( 'title', tooltip );
		},

		updateBadges: function ( count ) {
			count = parseInt( count, 10 ) || 0;
			$( '.itgcoea-count-badge' ).each( function () {
				var $b = $( this );
				// The Elementor header badge wraps its number in a span that is
				// nudged up by 1px; keep that wrapper intact when updating.
				var $num = $b.find( '.itgcoea-el-btn__badge__num' );
				if ( $num.length ) {
					$num.text( count );
				} else {
					$b.text( count );
				}
				$b.css( 'display', count > 0 ? 'inline-flex' : 'none' );
				// "Enable badge flash" toggle: only pulse when the option is on.
				if ( cfg.badgeFlash && $b.hasClass( 'itgcoea-el-btn__badge' ) && count > 0 ) {
					$b.addClass( 'itgcoea-el-btn__badge--bump' );
					setTimeout( function () { $b.removeClass( 'itgcoea-el-btn__badge--bump' ); }, 300 );
				}
			} );
		},

		syncButtons: function () {
			$( '.itgcoea-btn' ).each( function () {
				UI.setButtonState( $( this ), Cookie.has( $( this ).data( 'product-id' ) ) );
			} );
		},

		toast: function ( data ) {
			// "Show the popup" toggle: skip rendering when disabled.
			if ( ! cfg.enablePopup && ! data.isError ) { return; }
			var SHOW_MS = 2800;
			var old = document.getElementById( 'itgcoea-toast' );
			if ( old ) { clearTimeout( old._itgcoeaTimer ); old.parentNode && old.parentNode.removeChild( old ); }

			var el = document.createElement( 'div' );
			el.id        = 'itgcoea-toast';
			el.className = data.isError ? 'itgcoea-toast--error' : '';

			// Build the toast via DOM APIs (textContent) to avoid HTML injection
			// from product names or messages.
			if ( data.thumb ) {
				var img = document.createElement( 'img' );
				img.className = 'itgcoea-toast__thumb';
				img.src = data.thumb;
				img.alt = '';
				el.appendChild( img );
			}
			var body = document.createElement( 'div' );
			body.className = 'itgcoea-toast__body';
			var title = document.createElement( 'span' );
			title.className = 'itgcoea-toast__title';
			title.textContent = data.message || '';
			body.appendChild( title );
			if ( data.name ) {
				var nm = document.createElement( 'span' );
				nm.className = 'itgcoea-toast__name';
				nm.textContent = data.name;
				body.appendChild( nm );
			}
			el.appendChild( body );

			// "Popup appearance" hook: apply CSS custom properties from toastVars.
			if ( cfg.toastVars && typeof cfg.toastVars === 'object' ) {
				Object.keys( cfg.toastVars ).forEach( function ( key ) {
					if ( /^--[\w-]+$/.test( key ) ) {
						el.style.setProperty( key, String( cfg.toastVars[ key ] ) );
					}
				} );
			}
			// "Popup position" + "Popup offset" settings: distance from the top
			// or bottom screen edge depending on the chosen position.
			var offset = parseInt( cfg.toastTop, 10 );
			if ( ! isNaN( offset ) ) {
				if ( cfg.toastPosition === 'bottom' ) {
					el.style.top    = 'auto';
					el.style.bottom = offset + 'px';
				} else {
					el.style.bottom = 'auto';
					el.style.top    = offset + 'px';
				}
			}
			document.body.appendChild( el );
			void el.offsetWidth;
			el.classList.add( 'itgcoea-toast--visible' );
			el._itgcoeaTimer = setTimeout( function () {
				el.classList.remove( 'itgcoea-toast--visible' );
				el.addEventListener( 'transitionend', function () {
					el.parentNode && el.parentNode.removeChild( el );
				}, { once: true } );
			}, SHOW_MS );
		},
	};

	/* =================================================================
	 * 3. AJAX
	 * =============================================================== */
	function ajaxPost( action, productId ) {
		return $.post( cfg.ajaxurl, {
			action:     action,
			nonce:      cfg.nonce,
			product_id: productId,
		} );
	}

	/* =================================================================
	 * 4. removeFromTable — removes a product column from the compare table.
	 * Structure: thead > tr > th.itgcoea-col-product[data-product-id]
	 *            tbody > tr > td at the th index
	 * =============================================================== */
	function removeFromTable( productId ) {
		productId = parseInt( productId, 10 );

		// Find the th in the header and remember its index.
		var $th = $( '#itgcoea-table-wrap thead th.itgcoea-col-product[data-product-id="' + productId + '"]' );
		if ( ! $th.length ) { return; }

		var colIndex = $th.index(); // Column position (0-based).

		// Animate the whole column: th + every td at that position.
		var $allCells = $th;
		$( '#itgcoea-table-wrap tbody tr' ).each( function () {
			$allCells = $allCells.add( $( this ).find( 'td' ).eq( colIndex ) );
		} );

		$allCells.css( { transition: 'opacity .22s ease', opacity: 0 } );

		setTimeout( function () {
			$allCells.remove();

			// If no products remain, replace the table with a message.
			var remaining = $( '#itgcoea-table-wrap thead th.itgcoea-col-product' ).length;
			if ( remaining === 0 ) {
				UI.showEmpty();
			} else {
				$( '#itgcoea-table-wrap .itgcoea-table' ).attr( 'data-count', remaining );
				$( '#itgcoea-table-wrap tbody tr' ).each( function () {
					var $cells = $( this ).find( 'td' );
					var firstValue = $cells.first().attr( 'data-value' );
					var allSame = true;
					$cells.each( function ( index ) {
						var $cell = $( this );
						$cell.toggleClass( 'itgcoea-cell--first', index === 0 );
						$cell.find( '.itgcoea-cell__label' ).toggleClass( 'itgcoea-cell__label--hidden', index !== 0 );
						if ( $cell.attr( 'data-value' ) !== firstValue ) { allSame = false; }
					} );
					$( this ).toggleClass( 'itgcoea-row--same', allSame );
				} );
			}
		}, 240 );
	}

	/* =================================================================
	 * 5. Event handlers
	 * =============================================================== */

	// Toggle button on cards and the product page.
	$( document ).on( 'click', '.itgcoea-btn', function ( e ) {
		e.preventDefault();
		var $btn      = $( this );
		var productId = $btn.data( 'product-id' );
		if ( $btn.hasClass( 'itgcoea-btn--loading' ) ) { return; }
		$btn.addClass( 'itgcoea-btn--loading' );

		ajaxPost( 'itgcoea_toggle', productId )
			.done( function ( res ) {
				if ( res.success ) {
					var inList = res.data.in_list;

					if ( ! inList ) {
						// Remove from the table if we are on the compare page.
						if ( cfg.comparePageId && $( 'body' ).hasClass( 'page-id-' + cfg.comparePageId ) ) {
							removeFromTable( productId );
						}
					}

					// Update every button for this product.
					$( '.itgcoea-btn[data-product-id="' + productId + '"]' ).each( function () {
						UI.setButtonState( $( this ), inList );
					} );

					UI.updateBadges( res.data.count );
					UI.toast( { message: res.data.message, thumb: res.data.thumb, name: res.data.name } );
				} else {
					UI.toast( { message: ( res.data && res.data.message ) || cfg.i18n.error, isError: true } );
				}
			} )
			.fail( function () { UI.toast( { message: cfg.i18n.error, isError: true } ); } )
			.always( function () { $btn.removeClass( 'itgcoea-btn--loading' ); } );
	} );

	// "Remove" button in the compare table.
	$( document ).on( 'click', '.itgcoea-remove-btn', function ( e ) {
		e.preventDefault();
		var $btn      = $( this );
		var productId = $btn.data( 'product-id' );
		$btn.prop( 'disabled', true );

		// Capture the product data before it leaves the DOM.
		var $th    = $( '#itgcoea-table-wrap thead th.itgcoea-col-product[data-product-id="' + productId + '"]' );
		var thumb  = $th.find( '.itgcoea-card__img' ).attr( 'src' ) || '';
		var name   = $th.find( '.itgcoea-card__name' ).text().trim();

		ajaxPost( 'itgcoea_remove', productId )
			.done( function ( res ) {
				if ( res.success ) {
					removeFromTable( productId );
					$( '.itgcoea-btn[data-product-id="' + productId + '"]' ).each( function () {
						UI.setButtonState( $( this ), false );
					} );
					UI.updateBadges( res.data.count );
					UI.toast( {
						message: cfg.i18n.removed,
						thumb:   thumb,
						name:    name,
					} );
				} else {
					UI.toast( { message: ( res.data && res.data.message ) || cfg.i18n.error, isError: true } );
				}
			} )
			.fail( function () { UI.toast( { message: cfg.i18n.error, isError: true } ); } )
			.always( function () { $btn.prop( 'disabled', false ); } );
	} );

	// "Clear compare" button — no confirmation.
	$( document ).on( 'click', '#itgcoea-clear-btn', function () {
		var $btn = $( this );
		$btn.prop( 'disabled', true );
		ajaxPost( 'itgcoea_clear', 0 )
			.done( function ( res ) {
				if ( res.success ) {
					UI.showEmpty();
					$( '.itgcoea-btn' ).each( function () { UI.setButtonState( $( this ), false ); } );
					UI.updateBadges( 0 );
				} else {
					UI.toast( { message: ( res.data && res.data.message ) || cfg.i18n.error, isError: true } );
				}
			} )
			.fail( function () { UI.toast( { message: cfg.i18n.error, isError: true } ); } )
			.always( function () { $btn.prop( 'disabled', false ); } );
	} );

	// "Differences only" checkbox.
	$( document ).on( 'change', '#itgcoea-diff-chk', function () {
		$( '#itgcoea-table-wrap' ).toggleClass( 'itgcoea-diff-mode', this.checked );
	} );

	/* =================================================================
	 * 6. Init on DOMReady
	 * =============================================================== */
	$( function () {
		UI.syncButtons();
		UI.updateBadges( Cookie.count() );
	} );

}( jQuery, typeof itgcoeaData !== 'undefined' ? itgcoeaData : {} ) );
