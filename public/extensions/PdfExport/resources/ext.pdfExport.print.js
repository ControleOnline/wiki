/**
 * action=pdf: opens the print dialog once the page is ready, so the PDF has every image and
 * every diagram drawn in the browser (Mermaid and similar). Gives up waiting after 10 seconds.
 */
( function () {
	var MAX_WAIT = 10000,
		started = Date.now();

	function pending() {
		var images = Array.prototype.some.call( document.images, function ( img ) {
				return !img.complete;
			} ),
			diagrams = Array.prototype.some.call( document.querySelectorAll( '.ext-mermaid' ), function ( el ) {
				return !el.querySelector( 'svg, .ext-mermaid-error' );
			} );
		return images || diagrams;
	}

	function printWhenReady() {
		if ( pending() && Date.now() - started < MAX_WAIT ) {
			setTimeout( printWhenReady, 250 );
			return;
		}
		// Let the last diagram finish its layout.
		setTimeout( function () {
			window.print();
		}, 300 );
	}

	// Lazy images would be missing from the PDF.
	Array.prototype.forEach.call( document.querySelectorAll( 'img[loading="lazy"]' ), function ( img ) {
		img.loading = 'eager';
	} );

	window.addEventListener( 'beforeprint', function () {
		var date = document.querySelector( '.pdfexport-date' );
		if ( date ) {
			date.textContent = new Date().toLocaleDateString( document.documentElement.lang || undefined );
		}
	} );

	if ( document.readyState === 'complete' ) {
		printWhenReady();
	} else {
		window.addEventListener( 'load', printWhenReady );
	}
}() );
