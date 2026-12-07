/**
 * Close button of the 404 notice. Without JavaScript the button stays hidden.
 */
document.querySelectorAll( '.sc404-notice__close' ).forEach( function ( button ) {
	var notice = button.closest( '.sc404-notice' );

	button.hidden = false;
	button.addEventListener( 'click', function () {
		var next = notice.nextElementSibling || document.querySelector( 'main' );

		notice.hidden = true;
		if ( next ) {
			if ( ! next.matches( 'a[href], button, input, select, textarea, [tabindex]' ) ) {
				next.setAttribute( 'tabindex', '-1' );
			}
			next.focus();
		}
	} );
} );
