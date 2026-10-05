/**
 * DadsFam SEO — SEO Brain screen (2.12.0).
 * Vanilla JS; data comes from wp_localize_script as window.dfseoBrain.
 */
/* global dfseoBrain */
( function () {
	'use strict';

	const root = document.getElementById( 'dfb' );
	if ( ! root || typeof dfseoBrain === 'undefined' ) {
		return;
	}
	const t = dfseoBrain.i18n || {};

	/* ── helpers ─────────────────────────────────────────────────────── */
	function post( op, data ) {
		const body = new FormData();
		body.append( 'action', 'dfseo_brain' );
		body.append( 'nonce', dfseoBrain.nonce );
		body.append( 'op', op );
		Object.keys( data || {} ).forEach( function ( k ) {
			body.append( k, data[ k ] );
		} );
		return fetch( dfseoBrain.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( j ) {
				if ( ! j || ! j.success ) {
					throw new Error( ( j && j.data && j.data.message ) || t.failed );
				}
				return j.data;
			} );
	}

	let toastTimer = null;
	function toast( msg ) {
		const el = root.querySelector( '.dfb-toast' );
		if ( ! el || ! msg ) {
			return;
		}
		el.textContent = msg;
		el.hidden = false;
		el.style.animation = 'none';
		void el.offsetWidth; // restart the entrance animation
		el.style.animation = '';
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			el.hidden = true;
		}, 3800 );
	}

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ c ];
		} );
	}

	function busy( btn, on ) {
		if ( btn ) {
			btn.classList.toggle( 'is-busy', on );
		}
	}

	function dec( el ) {
		if ( el ) {
			const n = parseInt( String( el.textContent ).replace( /[^0-9]/g, '' ), 10 ) || 0;
			el.textContent = Math.max( 0, n - 1 ).toLocaleString();
		}
	}

	function leave( item ) {
		item.classList.add( 'is-leaving' );
		dec( root.querySelector( '.dfb-queue .dfb-pill' ) );
		dec( root.querySelector( '.dfb-chip[data-filter="' + item.getAttribute( 'data-type' ) + '"] b' ) );
		setTimeout( function () {
			item.remove();
		}, 380 );
	}

	function applyAll( btn ) {
		const bar = root.querySelector( '.dfb-learnbar' );
		const fill = root.querySelector( '.dfb-learnbar-fill' );
		const text = root.querySelector( '.dfb-learnbar-text' );
		let done = 0;
		let total = 0;
		let rounds = 0;
		if ( bar ) {
			bar.hidden = false;
		}
		function step() {
			rounds++;
			return post( 'apply_all' ).then( function ( d ) {
				done += d.applied || 0;
				total = total || done + ( d.remaining || 0 ) + ( d.skipped || 0 );
				if ( fill ) {
					fill.style.width = ( total ? Math.round( ( 100 * done ) / total ) : 100 ) + '%';
				}
				if ( text ) {
					text.textContent = ( t.applying || 'Applying… %1$d of %2$d' ).replace( '%1$d', done ).replace( '%2$d', total );
				}
				if ( ( d.remaining || 0 ) > 0 && ( d.applied || 0 ) > 0 && rounds < 100 ) {
					return step();
				}
				toast( ( t.appliedAll || '%d fixes applied.' ).replace( '%d', done ) );
				setTimeout( function () {
					window.location.reload();
				}, 900 );
				return null;
			} );
		}
		return step().catch( function ( err ) {
			toast( err.message );
			busy( btn, false );
		} );
	}

	/* ── count-up numbers ────────────────────────────────────────────── */
	const reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	root.querySelectorAll( '.dfb-count' ).forEach( function ( el ) {
		const to = parseInt( el.getAttribute( 'data-to' ), 10 ) || 0;
		if ( reduce || to <= 0 ) {
			return;
		}
		const start = performance.now();
		const dur = 1200;
		function tick( now ) {
			const p = Math.min( 1, ( now - start ) / dur );
			const eased = 1 - Math.pow( 1 - p, 3 );
			el.textContent = Math.round( to * eased ).toLocaleString();
			if ( p < 1 ) {
				requestAnimationFrame( tick );
			}
		}
		el.textContent = '0';
		requestAnimationFrame( tick );
	} );

	/* ── learning with live progress ─────────────────────────────────── */
	function learn( first ) {
		const bar = root.querySelector( '.dfb-learnbar' );
		const fill = root.querySelector( '.dfb-learnbar-fill' );
		const text = root.querySelector( '.dfb-learnbar-text' );
		let rounds = 0;
		if ( bar ) {
			bar.hidden = false;
		}
		function step( op ) {
			rounds++;
			return post( op ).then( function ( d ) {
				const total = d.total || 0;
				const learned = d.learned || 0;
				const pct = total ? Math.round( ( 100 * learned ) / total ) : 100;
				if ( fill ) {
					fill.style.width = pct + '%';
				}
				if ( text ) {
					text.textContent = ( t.reading || '%1$d of %2$d pages read' ).replace( '%1$d', learned ).replace( '%2$d', total );
				}
				if ( d.complete || rounds > 60 ) {
					if ( text ) {
						text.textContent = t.thinking || 'Thinking…';
					}
					setTimeout( function () {
						window.location.reload();
					}, 700 );
					return null;
				}
				return step( 'learn' );
			} );
		}
		return step( first );
	}

	/* ── one handler for every button ────────────────────────────────── */
	root.addEventListener( 'click', function ( e ) {
		const btn = e.target.closest( '[data-op]' );
		if ( ! btn || ! root.contains( btn ) || 'INPUT' === btn.tagName ) {
			return;
		}
		const op = btn.getAttribute( 'data-op' );
		const item = btn.closest( '.dfb-item' );
		const confirmMsg = btn.getAttribute( 'data-confirm' );
		if ( confirmMsg && ! window.confirm( confirmMsg ) ) {
			return;
		}
		e.preventDefault();
		busy( btn, true );

		if ( 'apply_all' === op ) {
			applyAll( btn );
			return;
		}

		if ( 'learn' === op || 'relearn' === op ) {
			learn( op ).catch( function ( err ) {
				toast( err.message );
				busy( btn, false );
			} );
			return;
		}

		if ( 'mode' === op ) {
			post( 'mode', { value: btn.getAttribute( 'data-value' ) } )
				.then( function () {
					root.querySelectorAll( '.dfb-mode-opt' ).forEach( function ( b ) {
						const on = b === btn;
						b.classList.toggle( 'is-on', on );
						b.setAttribute( 'aria-checked', on ? 'true' : 'false' );
					} );
					toast( t.modeSaved );
					setTimeout( function () {
						window.location.reload();
					}, 600 );
				} )
				.catch( function ( err ) {
					toast( err.message );
					busy( btn, false );
				} );
			return;
		}

		const data = {};
		if ( item ) {
			data.id = item.getAttribute( 'data-id' );
		}
		if ( btn.hasAttribute( 'data-value' ) && 'apply' === op ) {
			data.value = btn.getAttribute( 'data-value' );
		}

		post( op, data )
			.then( function ( d ) {
				if ( 'apply' === op || 'dismiss' === op ) {
					if ( 'dismiss' === op || d.ok ) {
						leave( item );
						toast( 'dismiss' === op ? t.dismissed : d.message );
					} else {
						toast( d.message );
						busy( btn, false );
					}
					return;
				}
				if ( 'undo' === op ) {
					toast( d.message );
					if ( d.ok && item ) {
						item.classList.add( 'is-undone' );
						btn.replaceWith( Object.assign( document.createElement( 'span' ), { className: 'dfb-muted dfb-small', textContent: t.undone } ) );
					} else {
						busy( btn, false );
					}
					return;
				}
				if ( 'apply_all' === op ) {
					toast( ( t.appliedAll || '%d fixes applied.' ).replace( '%d', d.applied || 0 ) );
				} else if ( 'undo_all' === op ) {
					toast( ( t.undoneAll || '%d changes undone.' ).replace( '%d', d.undone || 0 ) );
				}
				setTimeout( function () {
					window.location.reload();
				}, 900 );
			} )
			.catch( function ( err ) {
				toast( err.message );
				busy( btn, false );
			} );
	} );

	/* ── fix-type switches ───────────────────────────────────────────── */
	root.addEventListener( 'change', function ( e ) {
		const input = e.target.closest( 'input[data-op="fix"]' );
		if ( ! input ) {
			return;
		}
		post( 'fix', { id: input.getAttribute( 'data-id' ), value: input.checked ? '1' : '0' } )
			.then( function () {
				toast( input.checked ? t.fixOn : t.fixOff );
			} )
			.catch( function ( err ) {
				input.checked = ! input.checked;
				toast( err.message );
			} );
	} );

	/* ── filter chips ────────────────────────────────────────────────── */
	root.querySelectorAll( '.dfb-chip' ).forEach( function ( chip ) {
		chip.addEventListener( 'click', function () {
			const f = chip.getAttribute( 'data-filter' );
			root.querySelectorAll( '.dfb-chip' ).forEach( function ( c ) {
				c.classList.toggle( 'is-on', c === chip );
			} );
			root.querySelectorAll( '.dfb-queue .dfb-item' ).forEach( function ( it ) {
				it.classList.toggle( 'is-hidden', '' !== f && it.getAttribute( 'data-type' ) !== f );
			} );
		} );
	} );

	/* ── page X-ray ──────────────────────────────────────────────────── */
	const sel = document.getElementById( 'dfb-xray-select' );
	const out = document.getElementById( 'dfb-xray-out' );
	function copyBtn( text ) {
		return '<button type="button" class="dfb-copy" data-copy="' + esc( text ) + '">' + esc( t.copy ) + '</button>';
	}
	if ( sel && out ) {
		sel.addEventListener( 'change', function () {
			if ( ! sel.value ) {
				out.innerHTML = '';
				return;
			}
			out.innerHTML = '<div class="dfb-x dfb-x-wide">' + esc( t.xraying ) + '</div>';
			post( 'page', { id: sel.value } )
				.then( function ( d ) {
					if ( ! d || ! d.post_id ) {
						out.innerHTML = '<div class="dfb-x dfb-x-wide">' + esc( t.noPage ) + '</div>';
						return;
					}
					let h = '';
					h += '<div class="dfb-x"><h4>' + esc( t.keywordIdeas ) + '</h4><ul>';
					( d.suggested || [] ).forEach( function ( s ) {
						h += '<li><strong>' + esc( s.phrase ) + '</strong> <span class="dfb-muted">' + Math.round( s.confidence * 100 ) + '%</span><br><span class="dfb-muted dfb-small">' + esc( s.reason ) + '</span></li>';
					} );
					h += '</ul>' + ( d.keyword ? '<p class="dfb-small">' + esc( t.current ) + ' <strong>' + esc( d.keyword ) + '</strong></p>' : '' ) + '</div>';
					h += '<div class="dfb-x"><h4>' + esc( t.description ) + '</h4><p>' + ( d.description ? esc( d.description ) + copyBtn( d.description ) : '<span class="dfb-muted">' + esc( t.none ) + '</span>' ) + '</p>';
					h += '<p class="dfb-muted dfb-small">' + esc( ( t.pageStats || '' ).replace( '%1$d', d.words ).replace( '%2$d', d.inbound ).replace( '%3$d', d.rank ) ) + '</p></div>';
					h += '<div class="dfb-x"><h4>' + esc( t.takeaways ) + '</h4><ul>';
					( d.takeaways || [] ).forEach( function ( s ) {
						h += '<li>' + esc( s ) + '</li>';
					} );
					h += '</ul>' + ( d.takeaways && d.takeaways.length ? copyBtn( d.takeaways.join( '\n' ) ) : '' ) + '</div>';
					h += '<div class="dfb-x"><h4>' + esc( t.questions ) + '</h4><ul>';
					( d.questions || [] ).forEach( function ( q ) {
						h += '<li>' + esc( q ) + '</li>';
					} );
					h += '</ul></div>';
					h += '<div class="dfb-x dfb-x-wide"><h4>' + esc( t.related ) + '</h4><ul>';
					( d.related || [] ).forEach( function ( r ) {
						h += '<li><a href="' + esc( r.url ) + '" target="_blank" rel="noopener">' + esc( r.title ) + '</a> <span class="dfb-muted dfb-small">' + ( r.linked ? esc( t.linked ) : esc( t.notLinked ) ) + '</span></li>';
					} );
					h += '</ul>';
					if ( d.broken && d.broken.length ) {
						h += '<p class="dfb-small"><strong>' + esc( t.broken ) + '</strong> ' + d.broken.map( esc ).join( ', ' ) + '</p>';
					}
					h += '</div>';
					out.innerHTML = h;
				} )
				.catch( function ( err ) {
					out.innerHTML = '<div class="dfb-x dfb-x-wide">' + esc( err.message ) + '</div>';
				} );
		} );
		out.addEventListener( 'click', function ( e ) {
			const b = e.target.closest( '.dfb-copy' );
			if ( ! b ) {
				return;
			}
			const text = b.getAttribute( 'data-copy' ) || '';
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( function () {
					toast( t.copied );
				} );
			}
		} );
	}
} )();
