/**
 * Carrossel ({{Carrossel}}): enhances the core slideshow gallery (mediawiki.page.gallery.slideshow)
 * with position (1 / N, announced to screen readers), labels on the arrow buttons, arrow keys
 * while the carousel has focus and swipe on touch screens. Styles live in the template's
 * TemplateStyles (Predefinição:Carrossel/styles.css).
 */
( function () {
	var SWIPE = 40;

	function enhance( gallery ) {
		var $gallery = $( gallery ),
			$carousel = $gallery.children( '.gallerycarousel' ),
			$boxes = $gallery.children( '.gallerybox' ),
			$buttons = $carousel.find( '.mw-gallery-slideshow-buttons .oo-ui-buttonElement-button' ),
			$prev = $buttons.eq( 0 ),
			$toggle = $buttons.eq( 1 ),
			$next = $buttons.eq( 2 ),
			title = $.trim( $gallery.children( '.gallerycaption' ).text() ),
			$pos = $( '<span>' ).addClass( 'co-carousel__pos' ).attr( 'aria-live', 'polite' ),
			startX = null;

		if ( !$carousel.length || $carousel.data( 'coCarousel' ) ) {
			return;
		}
		$carousel.data( 'coCarousel', true ).attr( {
			tabindex: 0,
			role: 'region',
			'aria-roledescription': 'carrossel',
			'aria-label': title || 'Carrossel de imagens'
		} );
		$prev.attr( { 'aria-label': 'Imagem anterior', title: 'Imagem anterior' } );
		$next.attr( { 'aria-label': 'Próxima imagem', title: 'Próxima imagem' } );
		$toggle.attr( 'aria-label', $toggle.attr( 'title' ) || 'Miniaturas' );
		$carousel.find( '.mw-gallery-slideshow-caption' ).before( $pos );

		function update() {
			var index = $boxes.index( $boxes.filter( '.slideshow-current' ) );
			$pos.text( ( index < 0 ? 1 : index + 1 ) + ' / ' + $boxes.length );
		}
		update();
		$boxes.each( function () {
			new MutationObserver( update ).observe( this, { attributes: true, attributeFilter: [ 'class' ] } );
		} );

		$carousel.on( 'keydown', function ( e ) {
			if ( e.target !== this ) {
				return;
			}
			if ( e.key === 'ArrowLeft' ) {
				$prev[ 0 ].click();
				e.preventDefault();
			} else if ( e.key === 'ArrowRight' ) {
				$next[ 0 ].click();
				e.preventDefault();
			}
		} );
		$carousel.find( '.mw-gallery-slideshow-img-container' )
			.on( 'touchstart', function ( e ) {
				startX = e.originalEvent.touches[ 0 ].clientX;
			} )
			.on( 'touchend', function ( e ) {
				var dx;
				if ( startX === null ) {
					return;
				}
				dx = e.originalEvent.changedTouches[ 0 ].clientX - startX;
				startX = null;
				if ( Math.abs( dx ) >= SWIPE ) {
					( dx < 0 ? $next : $prev )[ 0 ].click();
				}
			} );
	}

	// Runs after the core handler (this module depends on it), so the carousel already exists.
	mw.hook( 'wikipage.content' ).add( function ( $content ) {
		$content.find( '.co-carousel .mw-gallery-slideshow' ).each( function () {
			enhance( this );
		} );
	} );
}() );
