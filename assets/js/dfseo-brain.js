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
				// Another run is going (in the background): wait for it, so
				// what you see next is what it found.
				if ( d.busy && rounds <= 60 ) {
					if ( text ) {
						text.textContent = t.waiting || 'Waiting for the run in progress…';
					}
					return new Promise( function ( resolve ) {
						setTimeout( resolve, 2000 );
					} ).then( function () {
						return step( 'learn' );
					} );
				}
				if ( text ) {
					text.textContent = ( t.reading || '%1$d of %2$d pages read' ).replace( '%1$d', learned ).replace( '%2$d', total );
				}
				// Reading sits out for now, after errors (2.18.0): the screen
				// says why.
				if ( d.complete || d.paused || rounds > 60 ) {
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

		if ( 'report_test' === op ) {
			const to = document.getElementById( 'dfb-report-to' );
			post( 'report_test', { email: to ? to.value : '' } )
				.then( function ( d ) {
					toast( d.message );
					busy( btn, false );
				} )
				.catch( function ( err ) {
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
		} else if ( btn.hasAttribute( 'data-id' ) ) {
			data.id = btn.getAttribute( 'data-id' );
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
				if ( 'restore' === op ) {
					toast( d.message );
					if ( d.ok ) {
						setTimeout( function () {
							window.location.reload();
						}, 1400 );
					} else {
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
				} else if ( d && d.message ) {
					toast( d.message );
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

	/* ── weekly email ────────────────────────────────────────────────── */
	const reportOn = root.querySelector( 'input[data-op="report"]' );
	const reportTo = document.getElementById( 'dfb-report-to' );
	function saveReport( on ) {
		return post( 'report', { value: on ? '1' : '0', email: reportTo ? reportTo.value : '' } ).then( function ( d ) {
			toast( d.message );
		} );
	}
	if ( reportOn ) {
		reportOn.addEventListener( 'change', function () {
			saveReport( reportOn.checked ).catch( function ( err ) {
				reportOn.checked = ! reportOn.checked;
				toast( err.message );
			} );
		} );
	}
	if ( reportTo ) {
		reportTo.addEventListener( 'change', function () {
			if ( reportOn && reportOn.checked ) {
				saveReport( true ).catch( function ( err ) {
					toast( err.message );
				} );
			}
		} );
	}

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

	/* ── the spelling DadsFam AI writes in (2.17.0) ─────────────────────── */
	root.addEventListener( 'change', function ( e ) {
		const pick = e.target.closest( 'select[data-op="spelling"]' );
		if ( ! pick ) {
			return;
		}
		post( 'spelling', { value: pick.value } )
			.then( function () {
				toast( t.spellSaved );
			} )
			.catch( function ( err ) {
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
	function fmt( str, val ) {
		return String( str || '' ).replace( /%(\d\$)?[sd]/, String( val ) );
	}
	function card( title, body, wide, extra ) {
		return '<div class="dfb-x' + ( wide ? ' dfb-x-wide' : '' ) + ( extra ? ' ' + extra : '' ) + '"><h4>' + esc( title ) + '</h4>' + body + '</div>';
	}
	/* The page as DadsFam AI sees it (2.17.0). */
	function xrayAi( d ) {
		const ai = d.ai;
		let h = '';
		// Topic and badge.
		let head = '<div class="dfb-x dfb-x-wide dfb-x-ai-head"><span class="dfb-x-badge">' + esc( t.aiBadge ) + '</span>';
		head += ai.topic
			? '<span class="dfb-x-topic">' + esc( fmt( t.aiTopic, ai.topic ) ) + ( ai.pillar ? ' · ' + esc( t.aiPillar ) : '' ) + '</span>'
			: '<span class="dfb-x-topic is-none">' + esc( t.aiNoTopic ) + '</span>';
		head += '<span class="dfb-muted dfb-small">' + esc( ( t.pageStats || '' ).replace( '%1$d', d.words ).replace( '%2$d', d.inbound ).replace( '%3$d', d.rank ) ) + '</span></div>';
		h += head;
		// Titles.
		let b = '<ul class="dfb-x-list">';
		( ai.titles || [] ).forEach( function ( x ) {
			const pct = Math.min( 100, Math.round( x.px / 580 * 100 ) );
			b += '<li><strong class="dfb-x-serp">' + esc( x.title ) + '</strong>' + copyBtn( x.title )
				+ '<span class="dfb-x-px' + ( x.px > 560 ? ' is-tight' : '' ) + '" aria-hidden="true"><i style="width:' + pct + '%"></i></span>'
				+ '<span class="dfb-muted dfb-small">' + esc( x.why ) + '</span></li>';
		} );
		b += '</ul>';
		h += ( ai.titles || [] ).length ? card( t.aiTitles, b ) : '';
		// Descriptions.
		b = '<ul class="dfb-x-list">';
		( ai.descriptions || [] ).forEach( function ( x ) {
			b += '<li><span class="dfb-x-desc">' + esc( x.text ) + '</span>' + copyBtn( x.text )
				+ '<span class="dfb-muted dfb-small">' + esc( x.why ) + '</span></li>';
		} );
		b += '</ul>';
		h += card( t.aiDescs, ( ai.descriptions || [] ).length ? b : '<p class="dfb-muted">' + esc( t.none ) + '</p>' );
		// Keywords.
		b = '<ul class="dfb-x-list">';
		( ai.keywords || [] ).forEach( function ( x ) {
			const from = ( t.aiFrom && t.aiFrom[ x.from ] ) || x.from;
			b += '<li><strong>' + esc( x.phrase ) + '</strong> <span class="dfb-x-chip is-' + esc( x.from ) + '">' + esc( from ) + '</span>'
				+ ( x.taken ? ' <span class="dfb-x-chip is-warn">' + esc( t.aiTaken ) + '</span>' : '' )
				+ '<span class="dfb-muted dfb-small">' + esc( x.why ) + '</span></li>';
		} );
		b += '</ul>' + ( d.keyword ? '<p class="dfb-small">' + esc( t.current ) + ' <strong>' + esc( d.keyword ) + '</strong></p>' : '' );
		h += ( ai.keywords || [] ).length || d.keyword ? card( t.aiKeywords, b ) : '';
		// The direct answer.
		if ( ai.direct && ai.direct.text ) {
			b = '<p class="dfb-x-for">' + esc( fmt( t.aiAnswerFor, ai.direct.for ) ) + '</p><blockquote class="dfb-x-answer">' + esc( ai.direct.text ) + '</blockquote>' + copyBtn( ai.direct.text );
		} else {
			b = '<p class="dfb-muted">' + esc( t.aiNoAnswer ) + '</p>';
		}
		h += card( t.aiAnswer, b, false, 'dfb-x-quote' );
		// Questions.
		if ( ( ai.questions || [] ).length ) {
			b = '<ul class="dfb-x-list dfb-x-qs">';
			ai.questions.forEach( function ( q ) {
				let src = 'search' === q.from ? fmt( t.aiSearched, q.impressions ) : ( 'page' === q.from ? t.aiFromPage : t.aiFromIdea );
				b += '<li class="' + ( q.answered ? 'is-yes' : 'is-no' ) + '"><span class="dfb-x-dot" aria-hidden="true"></span><span><strong>' + esc( q.question ) + '</strong>'
					+ '<span class="dfb-muted dfb-small">' + esc( q.answered ? t.aiAnswered : t.aiOpen ) + ' · ' + esc( src ) + '</span></span></li>';
			} );
			b += '</ul>';
			h += card( t.aiQuestions, b );
		}
		// FAQ.
		if ( ( ai.faqs || [] ).length ) {
			b = '<dl class="dfb-x-faq">';
			let plain = '';
			ai.faqs.forEach( function ( f ) {
				b += '<dt>' + esc( f.question ) + '</dt><dd>' + esc( f.answer ) + '</dd>';
				plain += f.question + '\n' + f.answer + '\n\n';
			} );
			b += '</dl><button type="button" class="dfb-copy" data-copy="' + esc( plain.trim() ) + '">' + esc( t.aiCopyFaq ) + '</button>';
			h += card( t.aiFaq, b, true );
		} else {
			h += card( t.aiFaq, '<p class="dfb-muted">' + esc( t.aiFaqNone ) + '</p>', true );
		}
		// Takeaways.
		if ( ( ai.takeaways || [] ).length ) {
			b = '<ul class="dfb-x-list">';
			ai.takeaways.forEach( function ( s ) {
				b += '<li>' + esc( s ) + '</li>';
			} );
			b += '</ul>' + copyBtn( ai.takeaways.join( '\n' ) );
			h += card( t.takeaways, b );
		}
		// What to fix first.
		b = '<ol class="dfb-x-list dfb-x-review">';
		( ai.review || [] ).forEach( function ( r ) {
			b += '<li><span>' + esc( r.text ) + '</span>' + ( r.example ? '<span class="dfb-muted dfb-small">' + esc( r.example ) + '</span>' : '' ) + '</li>';
		} );
		b += '</ol>';
		h += card( t.aiReview, ( ai.review || [] ).length ? b : '<p class="dfb-muted">' + esc( t.aiReviewNone ) + '</p>' );
		// Pages to link to.
		b = '<ul class="dfb-x-list">';
		( d.related || [] ).forEach( function ( r ) {
			b += '<li><a href="' + esc( r.url ) + '" target="_blank" rel="noopener">' + esc( r.title ) + '</a> <span class="dfb-muted dfb-small">' + ( r.linked ? esc( t.linked ) : esc( t.notLinked ) ) + '</span></li>';
		} );
		b += '</ul>';
		if ( d.broken && d.broken.length ) {
			b += '<p class="dfb-small"><strong>' + esc( t.broken ) + '</strong> ' + d.broken.map( esc ).join( ', ' ) + '</p>';
		}
		h += ( d.related || [] ).length || ( d.broken || [] ).length ? card( t.related, b ) : '';
		return h;
	}
	/* Without DadsFam AI (an older page payload). */
	function xrayPlain( d ) {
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
		return h;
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
					out.innerHTML = d.ai && d.ai.titles ? xrayAi( d ) : xrayPlain( d );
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
