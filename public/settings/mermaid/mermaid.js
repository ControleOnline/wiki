/*
 * Mermaid syntax errors (app-community#1843). The Mermaid extension only logs a broken diagram to the
 * console and mermaid.js leaves its error drawing at the end of <body>. Here each diagram is checked
 * with mermaid.parse(): a broken one shows a readable message in its own place, and the stray error
 * drawings are removed, so the rest of the page is untouched.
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

	mw.loader.using( 'ext.mermaid' ).then( check );
}() );
