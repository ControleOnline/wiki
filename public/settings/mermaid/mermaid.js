/*
 * Mermaid syntax errors (app-community#1843). The Mermaid extension only logs a broken diagram to the
 * console and mermaid.js leaves its error drawing at the end of <body>. Here each diagram is checked
 * with mermaid.parse(): a broken one shows a readable message in its own place, and the stray error
 * drawings are removed, so the rest of the page is untouched.
 *
 * The extension also draws only the diagrams already in the page when its script runs, which on a
 * long page can be before the parser reaches them (app-community#1847): those are drawn here once
 * the page is loaded, with the same strict security level.
 */
( function () {
	'use strict';

	function decode( html ) {
		var textarea = document.createElement( 'textarea' );
		textarea.innerHTML = html;
		return textarea.value;
	}

	function removeStrayErrors() {
		document.querySelectorAll( 'body > div[id^="dext-mermaid-"]' ).forEach( function ( node ) {
			node.remove();
		} );
	}

	function showError( item, error ) {
		if ( item.querySelector( '.ext-mermaid-error' ) ) {
			return;
		}
		var detail = String( ( error && ( error.message || error.str ) ) || error || '' ).trim();
		var box = document.createElement( 'pre' );
		box.className = 'ext-mermaid-error';
		box.textContent = 'Erro no diagrama Mermaid: confira a sintaxe.' + ( detail ? '\n' + detail : '' );
		item.querySelectorAll( '.mermaid-dots' ).forEach( function ( dots ) {
			dots.style.display = 'none';
		} );
		item.appendChild( box );
	}

	function check() {
		var mermaid = window.mermaid;
		if ( !mermaid || typeof mermaid.parse !== 'function' ) {
			return;
		}
		document.querySelectorAll( '.ext-mermaid' ).forEach( function ( item ) {
			var data;
			try {
				data = JSON.parse( item.getAttribute( 'data-mermaid' ) || '{}' );
			} catch ( e ) {
				showError( item, e );
				return;
			}
			Promise.resolve()
				.then( function () {
					return mermaid.parse( decode( data.content || '' ) );
				} )
				.catch( function ( e ) {
					showError( item, e );
					removeStrayErrors();
					// mermaid.js may draw its error after this check: clean up again.
					setTimeout( removeStrayErrors, 1000 );
					setTimeout( removeStrayErrors, 4000 );
				} );
		} );
	}

	var counter = 0;

	function renderMissed() {
		var mermaid = window.mermaid;
		if ( !mermaid || typeof mermaid.render !== 'function' ) {
			return;
		}
		document.querySelectorAll( '.ext-mermaid' ).forEach( function ( item ) {
			var dots = item.querySelector( '.mermaid-dots' ),
				data, id;
			// The extension hides the dots as soon as it takes a diagram: visible dots = never taken.
			if ( !dots || dots.style.display === 'none' || item.querySelector( 'svg, .ext-mermaid-error' ) ) {
				return;
			}
			try {
				data = JSON.parse( item.getAttribute( 'data-mermaid' ) || '{}' );
			} catch ( e ) {
				showError( item, e );
				return;
			}
			dots.style.display = 'none';
			id = 'ext-mermaid-late-' + ( counter++ );
			mermaid.initialize( $.extend( {}, data.config || {}, { securityLevel: 'strict' } ) );
			mermaid.render( id + '-svg', decode( data.content || '' ) ).then( function ( result ) {
				var box = document.createElement( 'div' );
				box.id = id;
				box.innerHTML = result.svg;
				item.appendChild( box );
			}, function ( e ) {
				showError( item, e );
				removeStrayErrors();
			} );
		} );
	}

	mw.loader.using( 'ext.mermaid' ).then( function () {
		$( function () {
			check();
			renderMissed();
		} );
	} );
}() );
