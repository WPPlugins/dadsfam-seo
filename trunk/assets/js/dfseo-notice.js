/**
 * DadsFam SEO — welcome notice dismissal.
 *
 * The notice appears on the Dashboard and Plugins screens, which do not load
 * the plugin's admin bundle, so this tiny file handles the dismiss on its own.
 * Extracted from an inline <script> in 2.9.0.
 */

( function () {
	var notice = document.getElementById( 'dfseo-welcome-notice' );
	if ( ! notice || typeof dfseoNotice === 'undefined' ) {
		return;
	}
	notice.addEventListener( 'click', function ( e ) {
		if ( ! e.target || ! e.target.classList.contains( 'notice-dismiss' ) ) {
			return;
		}
		var body = 'action=dfseo_dismiss_notice&notice=welcome&nonce=' + encodeURIComponent( dfseoNotice.nonce );
		if ( window.fetch ) {
			window.fetch( dfseoNotice.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body
			} );
			return;
		}
		var x = new XMLHttpRequest();
		x.open( 'POST', dfseoNotice.ajaxUrl );
		x.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded' );
		x.send( body );
	} );
}() );
