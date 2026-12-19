/* Dots for .nz-slider (scroll-snap). IntersectionObserver keeps it RTL-safe. */
( function () {
	document.querySelectorAll( '.nz-slider' ).forEach( function ( root ) {
		var track = root.querySelector( '.nz-slider__track' );
		var slides = root.querySelectorAll( '.nz-slide' );
		var dots = root.querySelector( '.nz-slider__dots' );
		if ( ! track || slides.length < 2 ) { return; }
		var btns = [];
		slides.forEach( function ( s, i ) {
			var b = document.createElement( 'span' );
			dots.appendChild( b );
			btns.push( b );
		} );
		btns[0].className = 'is-on';
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( e.isIntersecting && e.intersectionRatio > 0.6 ) {
					var i = Array.prototype.indexOf.call( slides, e.target );
					btns.forEach( function ( b, j ) { b.className = j === i ? 'is-on' : ''; } );
				}
			} );
		}, { root: track, threshold: [ 0.6 ] } );
		slides.forEach( function ( s ) { io.observe( s ); } );
	} );
}() );
