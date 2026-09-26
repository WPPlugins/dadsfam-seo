/**
 * DadsFam SEO — Health Check screen.
 *
 * Extracted from the view in 2.9.0 so it is enqueued rather than inlined.
 * Data (ajax URL, nonce, translated strings) arrives in `dfseoHealth` via
 * wp_localize_script().
 */

( function () {
	var runBtn   = document.getElementById( 'dfseo-health-run' );
	var results  = document.getElementById( 'dfseo-health-results' );
	var groupsEl = document.getElementById( 'dfseo-health-groups' );
	var scoreEl  = document.getElementById( 'dfseo-health-score' );
	var verdict  = document.getElementById( 'dfseo-health-verdict' );
	var countsEl = document.getElementById( 'dfseo-health-counts' );
	var fixAll   = document.getElementById( 'dfseo-health-fixall' );
	var fixNote  = document.getElementById( 'dfseo-health-fixall-note' );

	var CFG = window.dfseoHealth || {};
	// Never let missing config brick the button — fall back to English and,
	// if the essentials truly are not there, say so out loud on click rather
	// than throwing silently.
	CFG.i18n = CFG.i18n || {};
	var I = {
		checking:    CFG.i18n.checking    || 'Checking your site…',
		recheck:     CFG.i18n.recheck     || 'Check again',
		failed:      CFG.i18n.failed      || 'Something went wrong running the check. Please try again.',
		needsYou:    CFG.i18n.needsYou    || 'Needs you',
		verdictGood: CFG.i18n.verdictGood || 'Looking good.',
		verdictWarn: CFG.i18n.verdictWarn || 'A few things to sort out.',
		verdictBad:  CFG.i18n.verdictBad  || 'Some real problems here.',
		counts:      CFG.i18n.counts      || '%1$d passing · %2$d worth a look · %3$d need fixing'
	};
	var ICO = { good: '✅', warn: '⚠️', bad: '❌' };

	function post( action, extra ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', CFG.nonce );
		if ( extra ) {
			Object.keys( extra ).forEach( function ( k ) {
				var v = extra[ k ];
				if ( Array.isArray( v ) ) { v.forEach( function ( i ) { body.append( k + '[]', i ); } ); }
				else { body.append( k, v ); }
			} );
		}
		return fetch( CFG.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } );
	}

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : String( s );
		return d.innerHTML;
	}

	function render( data ) {
		results.hidden = false;

		var s = data.score;
		scoreEl.innerHTML = '<span>' + s + '</span>';
		scoreEl.className = 'dfseo-health-score ' + ( s >= 90 ? 'is-good' : ( s >= 60 ? 'is-warn' : 'is-bad' ) );

		var c = data.counts;
		verdict.textContent = s >= 90 ? I.verdictGood : ( s >= 60 ? I.verdictWarn : I.verdictBad );
		countsEl.textContent = I.counts
			.replace( '%1$d', c.good ).replace( '%2$d', c.warn ).replace( '%3$d', c.bad );

		var groups = {};
		data.checks.forEach( function ( ch ) {
			( groups[ ch.group ] = groups[ ch.group ] || [] ).push( ch );
		} );

		var html = '';
		Object.keys( groups ).forEach( function ( g ) {
			html += '<div class="dfseo-health-group"><h3>' + esc( g ) + '</h3>';
			groups[ g ].forEach( function ( ch ) {
				html += '<div class="dfseo-health-item is-' + esc( ch.status ) + '" data-id="' + esc( ch.id ) + '">';
				html += '<div class="dfseo-health-ico">' + ICO[ ch.status ] + '</div>';
				html += '<div class="dfseo-health-body">';
				html += '<div class="dfseo-health-label">' + esc( ch.label ) + '</div>';
				if ( ch.message ) html += '<div class="dfseo-health-msg">' + esc( ch.message ) + '</div>';
				if ( ch.status !== 'good' && ch.why ) html += '<div class="dfseo-health-why">' + esc( ch.why ) + '</div>';
				html += '</div><div class="dfseo-health-side">';
				if ( ch.fixable ) {
					html += '<button type="button" class="dfseo-btn dfseo-health-fix" data-id="' + esc( ch.id ) + '">' + esc( ch.fix_label ) + '</button>';
				} else if ( ch.manual ) {
					html += '<span class="dfseo-health-manual">' + esc( I.needsYou ) + '</span>';
				}
				if ( ch.action_url && ch.status !== 'good' ) {
					html += '<a class="dfseo-btn dfseo-btn-secondary" href="' + esc( ch.action_url ) + '">' + esc( ch.action_text ) + '</a>';
				}
				html += '</div></div>';
			} );
			html += '</div>';
		} );
		groupsEl.innerHTML = html;

		var anyFixable = data.checks.some( function ( ch ) { return ch.fixable; } );
		fixAll.hidden  = ! anyFixable;
		fixNote.hidden = ! anyFixable;

		bind();
	}

	function toast( msgs ) {
		var box = document.createElement( 'div' );
		box.className = 'dfseo-health-toast';
		box.textContent = msgs.join( ' ' );
		groupsEl.parentNode.insertBefore( box, groupsEl );
		setTimeout( function () { box.remove(); }, 6000 );
	}

	function doFix( ids, el ) {
		if ( el ) el.classList.add( 'dfseo-health-busy' );
		post( 'dfseo_health_fix', { ids: ids } ).then( function ( res ) {
			if ( ! res.success ) { alert( ( res.data && res.data.message ) || I.failed ); return; }
			render( res.data.results );
			var msgs = Object.keys( res.data.fixed ).map( function ( k ) { return res.data.fixed[ k ]; } );
			if ( msgs.length ) toast( msgs );
		} ).catch( function () { alert( I.failed ); } );
	}

	function bind() {
		Array.prototype.forEach.call( document.querySelectorAll( '.dfseo-health-fix' ), function ( b ) {
			b.addEventListener( 'click', function () { doFix( [ b.dataset.id ], b.closest( '.dfseo-health-item' ) ); } );
		} );
	}

	runBtn.addEventListener( 'click', function () {
		if ( ! CFG.ajaxUrl || ! CFG.nonce ) {
			alert( 'Health Check could not load its settings. Hard-refresh this page (Ctrl+F5) and try again.' );
			return;
		}
		runBtn.classList.add( 'dfseo-health-busy' );
		runBtn.textContent = I.checking;
		post( 'dfseo_health_run' ).then( function ( res ) {
			runBtn.classList.remove( 'dfseo-health-busy' );
			runBtn.textContent = I.recheck;
			if ( ! res.success ) { alert( ( res.data && res.data.message ) || I.failed ); return; }
			render( res.data );
			hideLast();
		} ).catch( function () {
			runBtn.classList.remove( 'dfseo-health-busy' );
			runBtn.textContent = I.recheck;
			alert( I.failed );
		} );
	} );

	// 2.11.0: the last report is shown straight away, so the page is never empty.
	function hideLast() {
		var el = document.getElementById( 'dfseo-health-last' );
		if ( el ) {
			el.hidden = true;
		}
	}
	if ( CFG.last && CFG.last.data && CFG.last.data.checks ) {
		render( CFG.last.data );
		runBtn.textContent = I.recheck;
		var lastEl = document.getElementById( 'dfseo-health-last' );
		if ( lastEl && CFG.last.ago ) {
			lastEl.textContent = ( CFG.i18n.lastChecked || 'Last checked %s ago' ).replace( '%s', CFG.last.ago );
			lastEl.hidden = false;
		}
	}

	fixAll.addEventListener( 'click', function () {
		var ids = Array.prototype.map.call( document.querySelectorAll( '.dfseo-health-fix' ), function ( b ) { return b.dataset.id; } );
		if ( ids.length ) doFix( ids, fixAll );
	} );
}() );
