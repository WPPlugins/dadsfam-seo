/**
 * DadsFam SEO icons (2.11.0).
 *
 * Generated from the same source as includes/class-dfseo-icons.php. The PHP
 * side swaps emoji for SVG icons in every screen it prints; this does the same
 * for anything the screens draw later with JavaScript (the editor's checks,
 * Health Check results, the indexing log), including emoji WordPress has
 * already turned into images.
 */
( function () {
	'use strict';

	var SHAPES = {
		"home": "<path d=\"M4 11.5 12 5l8 6.5\"/><path d=\"M6 10v9h12v-9\"/><path d=\"M10 19v-5h4v5\"/>",
		"cog": "<circle cx=\"12\" cy=\"12\" r=\"3.2\"/><path d=\"M12 3v2.5M12 18.5V21M3 12h2.5M18.5 12H21M5.6 5.6l1.8 1.8M16.6 16.6l1.8 1.8M5.6 18.4l1.8-1.8M16.6 7.4l1.8-1.8\"/>",
		"pulse": "<path d=\"M3 12h4l2-5 4 10 2-5h6\"/>",
		"shuffle": "<path d=\"M4 7h3c3 0 4 2 5.5 5S16 17 19 17h1\"/><path d=\"M4 17h3c1.4 0 2.4-.5 3.2-1.3M14 8.3C14.8 7.5 15.8 7 17 7h3\"/><path d=\"m17 4 3 3-3 3M17 14l3 3-3 3\"/>",
		"chart": "<path d=\"M4 19.5h16\"/><path d=\"m5.5 15 4-5 3.5 3 5.5-7.5\"/>",
		"table": "<rect x=\"4\" y=\"5\" width=\"16\" height=\"14\" rx=\"2\"/><path d=\"M4 10h16M10 10v9\"/>",
		"spark": "<path d=\"M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6\"/>",
		"lifebuoy": "<circle cx=\"12\" cy=\"12\" r=\"8\"/><circle cx=\"12\" cy=\"12\" r=\"3.2\"/><path d=\"m6.3 6.3 3.4 3.4M14.3 14.3l3.4 3.4M17.7 6.3l-3.4 3.4M9.7 14.3l-3.4 3.4\"/>",
		"key": "<circle cx=\"8\" cy=\"15\" r=\"4\"/><path d=\"m11 12 8-8M16 7l2.5 2.5M14 9l2 2\"/>",
		"search": "<circle cx=\"11\" cy=\"11\" r=\"6\"/><path d=\"m20 20-4.2-4.2\"/>",
		"bulb": "<path d=\"M9 18h6M10 21h4\"/><path d=\"M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z\"/>",
		"check": "<path d=\"m5 12.5 4.5 4.5L19 7.5\"/>",
		"check-circle": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><path d=\"m8.2 12.3 2.6 2.6 5-5.2\"/>",
		"x": "<path d=\"M6 6l12 12M18 6 6 18\"/>",
		"x-circle": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><path d=\"m9 9 6 6M15 9l-6 6\"/>",
		"minus": "<path d=\"M6 12h12\"/>",
		"alert": "<path d=\"M12 4 2.8 19.5h18.4z\"/><path d=\"M12 10v4.2M12 17h.01\"/>",
		"info": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><path d=\"M12 11v5M12 8h.01\"/>",
		"star": "<path d=\"m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z\"/>",
		"lock": "<rect x=\"5\" y=\"11\" width=\"14\" height=\"9\" rx=\"2\"/><path d=\"M8 11V8a4 4 0 0 1 8 0v3\"/>",
		"sparkle": "<path d=\"M11 3c.6 3.6 2.4 5.4 6 6-3.6.6-5.4 2.4-6 6-.6-3.6-2.4-5.4-6-6 3.6-.6 5.4-2.4 6-6z\"/><path d=\"M18.5 14.5c.3 1.6 1 2.3 2.5 2.5-1.5.3-2.2 1-2.5 2.5-.3-1.5-1-2.2-2.5-2.5 1.5-.2 2.2-.9 2.5-2.5z\"/>",
		"trophy": "<path d=\"M8 4h8v5a4 4 0 0 1-8 0z\"/><path d=\"M8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M12 13v4M9 20h6\"/>",
		"list": "<path d=\"M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01\"/>",
		"bot": "<rect x=\"5\" y=\"8\" width=\"14\" height=\"11\" rx=\"3\"/><path d=\"M12 8V5M12 4.2h.01M9.5 13h.01M14.5 13h.01M9.5 16.2h5\"/>",
		"pencil": "<path d=\"m4 20 1-4L16 5l3 3L8 19z\"/><path d=\"m14 7 3 3\"/>",
		"book": "<path d=\"M5 4.5h10.5A3.5 3.5 0 0 1 19 8v11.5H8.5A3.5 3.5 0 0 1 5 16z\"/><path d=\"M5 16a3.5 3.5 0 0 1 3.5-3.5H19\"/>",
		"building": "<rect x=\"5\" y=\"3.5\" width=\"14\" height=\"17\" rx=\"1.5\"/><path d=\"M9 8h.01M15 8h.01M9 12h.01M15 12h.01M10 20.5v-4h4v4\"/>",
		"pin": "<path d=\"M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z\"/><circle cx=\"12\" cy=\"10\" r=\"2.4\"/>",
		"map": "<path d=\"m3.5 6.5 5.5-2.5 6 2.5 5.5-2.5v13.5l-5.5 2.5-6-2.5-5.5 2.5z\"/><path d=\"M9 4v13.5M15 6.5V20\"/>",
		"cart": "<path d=\"M3.5 4.5h2.2l2.1 10.2h9.7l2-7H7\"/><circle cx=\"9.5\" cy=\"19\" r=\"1.3\"/><circle cx=\"17\" cy=\"19\" r=\"1.3\"/>",
		"bolt": "<path d=\"M13.5 3 5 13.5h6L10 21l8.5-10.5h-6z\"/>",
		"news": "<rect x=\"4\" y=\"5\" width=\"16\" height=\"14\" rx=\"2\"/><path d=\"M8 9h8M8 12.5h8M8 16h5\"/>",
		"target": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><circle cx=\"12\" cy=\"12\" r=\"4.5\"/><path d=\"M12 12h.01\"/>",
		"rocket": "<path d=\"M12 15.5 8.5 12c1.8-5 5-8 10.5-8.5-.5 5.5-3.5 8.7-8.5 10.5z\"/><path d=\"M8.5 12 5 11.5l2.5-3.5H11M12 15.5l.5 3.5 3.5-2.5V13M5.5 18.5c.5-1.8 1.5-2.8 3-3\"/>",
		"note": "<path d=\"M6 3.5h8l4 4v13H6z\"/><path d=\"M14 3.5v4h4M9 12h6M9 15.5h6\"/>",
		"shield": "<path d=\"M12 3 5 6v5.5c0 4.4 3 8 7 9.5 4-1.5 7-5.1 7-9.5V6z\"/>",
		"briefcase": "<rect x=\"3.5\" y=\"7.5\" width=\"17\" height=\"12\" rx=\"2\"/><path d=\"M9 7.5v-2h6v2M3.5 12.5h17\"/>",
		"chat": "<path d=\"M20 11.5a7.5 7.5 0 0 1-11 6.6L4 19.5l1.4-4.3A7.5 7.5 0 1 1 20 11.5z\"/>",
		"user": "<circle cx=\"12\" cy=\"8.5\" r=\"3.5\"/><path d=\"M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5\"/>",
		"external": "<path d=\"M8 16 16 8M9.5 8H16v6.5\"/>",
		"globe": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><path d=\"M3.5 12h17M12 3.5c2.4 2.4 3.5 5.2 3.5 8.5s-1.1 6.1-3.5 8.5c-2.4-2.4-3.5-5.2-3.5-8.5S9.6 5.9 12 3.5z\"/>",
		"wand": "<path d=\"m4 20 11-11\"/><path d=\"m13.5 5.5 1-2 1 2 2 1-2 1-1 2-1-2-2-1zM18.5 11l.6-1.2.6 1.2 1.2.6-1.2.6-.6 1.2-.6-1.2-1.2-.6z\"/>",
		"camera": "<rect x=\"3.5\" y=\"7\" width=\"17\" height=\"12.5\" rx=\"2.5\"/><path d=\"M8.5 7 10 4.5h4L15.5 7\"/><circle cx=\"12\" cy=\"13\" r=\"3.2\"/>",
		"music": "<path d=\"M9 18V6l10-2v12\"/><circle cx=\"6.5\" cy=\"18\" r=\"2.5\"/><circle cx=\"16.5\" cy=\"16\" r=\"2.5\"/>",
		"megaphone": "<path d=\"M4 10v4h3l7 4.5v-13L7 10z\"/><path d=\"M17.5 9.5a3.5 3.5 0 0 1 0 5M8 14l1 5h2.5l-1-4.5\"/>",
		"contrast": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><path d=\"M12 3.5v17a8.5 8.5 0 0 0 0-17z\" fill=\"currentColor\"/>",
		"sun": "<circle cx=\"12\" cy=\"12\" r=\"4\"/><path d=\"M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6\"/>",
		"moon": "<path d=\"M19.5 14.5a7.5 7.5 0 0 1-10-10 7.5 7.5 0 1 0 10 10z\"/>",
		"question": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><path d=\"M9.6 9.5a2.5 2.5 0 1 1 3.4 2.3c-.7.3-1 .8-1 1.5v.5M12 16.8h.01\"/>",
		"link": "<path d=\"M10 14a3.5 3.5 0 0 0 5 0l3-3a3.5 3.5 0 0 0-5-5l-1 1\"/><path d=\"M14 10a3.5 3.5 0 0 0-5 0l-3 3a3.5 3.5 0 0 0 5 5l1-1\"/>",
		"signal": "<path d=\"M5 19A10 10 0 0 1 5 5M19 5a10 10 0 0 1 0 14M8 16a5.5 5.5 0 0 1 0-8M16 8a5.5 5.5 0 0 1 0 8\"/><circle cx=\"12\" cy=\"12\" r=\"1.6\"/>",
		"mail": "<rect x=\"3.5\" y=\"5.5\" width=\"17\" height=\"13\" rx=\"2\"/><path d=\"m4 7 8 6 8-6\"/>",
		"circle": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/>",
		"bug": "<path d=\"M8 9.5a4 4 0 0 1 8 0v4a4 4 0 0 1-8 0z\"/><path d=\"M12 9.5v8M4 11h4M16 11h4M5 17l3-1.5M19 17l-3-1.5M6 5.5 8.5 8M18 5.5 15.5 8\"/>",
		"ban": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><path d=\"m6 6 12 12\"/>",
		"speaker": "<path d=\"M4 9.5v5h3.5l4.5 4v-13l-4.5 4z\"/><path d=\"M15.5 9a4 4 0 0 1 0 6M18 6.5a7.5 7.5 0 0 1 0 11\"/>",
		"upload": "<path d=\"M12 16V4.5M7.5 9 12 4.5 16.5 9M4.5 15v4h15v-4\"/>",
		"clock": "<circle cx=\"12\" cy=\"12\" r=\"8.5\"/><path d=\"M12 7.5V12l3 2\"/>",
		"trash": "<path d=\"M5 7h14M10 7V4.5h4V7M7 7l1 13h8l1-13\"/>",
		"at": "<circle cx=\"12\" cy=\"12\" r=\"3.5\"/><path d=\"M15.5 12v1.3a2.2 2.2 0 0 0 4.4 0V12a7.9 7.9 0 1 0-3.1 6.3\"/>",
		"code": "<path d=\"m8.5 8-4 4 4 4M15.5 8l4 4-4 4M13.5 5.5l-3 13\"/>",
		"send": "<path d=\"m3.5 11.5 16-7-4.5 16-3.5-6.5z\"/><path d=\"m11.5 14 8-9.5\"/>",
		"plus": "<path d=\"M12 5v14M5 12h14\"/>",
		"refresh": "<path d=\"M19.5 12a7.5 7.5 0 0 1-13.2 4.9M4.5 12a7.5 7.5 0 0 1 13.2-4.9\"/><path d=\"M18 3.5v4h-4M6 20.5v-4h4\"/>",
		"box": "<path d=\"M12 3 4 7v10l8 4 8-4V7z\"/><path d=\"m4 7 8 4 8-4M12 11v10\"/>",
		"sitemap": "<rect x=\"9.5\" y=\"3.5\" width=\"5\" height=\"4\" rx=\"1\"/><rect x=\"3.5\" y=\"16.5\" width=\"5\" height=\"4\" rx=\"1\"/><rect x=\"15.5\" y=\"16.5\" width=\"5\" height=\"4\" rx=\"1\"/><path d=\"M12 7.5V12M6 16.5V12h12v4.5\"/>",
		"share": "<circle cx=\"17.5\" cy=\"6\" r=\"2.5\"/><circle cx=\"6.5\" cy=\"12\" r=\"2.5\"/><circle cx=\"17.5\" cy=\"18\" r=\"2.5\"/><path d=\"m8.8 10.8 6.4-3.6M8.8 13.2l6.4 3.6\"/>",
		"eye": "<path d=\"M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z\"/><circle cx=\"12\" cy=\"12\" r=\"3\"/>",
		"arrow-right": "<path d=\"M5 12h14M13 6l6 6-6 6\"/>",
		"chevron-down": "<path d=\"m6 9 6 6 6-6\"/>",
		"heart": "<path d=\"M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.3 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z\"/>",
		"gauge": "<path d=\"M4.5 17a8.5 8.5 0 1 1 15 0\"/><path d=\"m12 13 3.5-4\"/><circle cx=\"12\" cy=\"13.5\" r=\"1.3\"/>",
		"tag": "<path d=\"M3.5 12.5V4.5h8l9 9-8 8z\"/><circle cx=\"8\" cy=\"9\" r=\"1.5\"/>",
		"image": "<rect x=\"3.5\" y=\"5\" width=\"17\" height=\"14\" rx=\"2\"/><circle cx=\"9\" cy=\"10\" r=\"1.8\"/><path d=\"m4 17 5-4.5 3.5 3 3-2.5 4.5 4\"/>",
		"download": "<path d=\"M12 4.5V16M7.5 11.5 12 16l4.5-4.5M4.5 15v4h15v-4\"/>",
		"trend-down": "<path d=\"m3.5 7.5 6 6 4-4 7 7\"/><path d=\"M14.5 16.5h6v-6\"/>"
	};

	var EMOJI = {
		"💡": "bulb",
		"✓": "check",
		"✔": "check",
		"⭐": "star",
		"🔒": "lock",
		"✅": "check-circle",
		"✨": "sparkle",
		"🏆": "trophy",
		"⚠": "alert",
		"📋": "list",
		"🔍": "search",
		"🔎": "search",
		"🤖": "bot",
		"🔑": "key",
		"✏": "pencil",
		"📘": "book",
		"⚙": "cog",
		"🏢": "building",
		"📍": "pin",
		"🗺": "map",
		"🛒": "cart",
		"⚡": "bolt",
		"📈": "chart",
		"📊": "chart",
		"🎉": "sparkle",
		"📰": "news",
		"🎯": "target",
		"🚀": "rocket",
		"📝": "note",
		"🔀": "shuffle",
		"🛡": "shield",
		"💼": "briefcase",
		"💬": "chat",
		"👋": "sparkle",
		"👤": "user",
		"🏗": "building",
		"↗": "external",
		"🌐": "globe",
		"🧙": "wand",
		"🩺": "pulse",
		"📸": "camera",
		"🎵": "music",
		"📣": "megaphone",
		"🏠": "home",
		"🌗": "contrast",
		"☀": "sun",
		"🌙": "moon",
		"❌": "x-circle",
		"✗": "x",
		"✘": "x",
		"➖": "minus",
		"❓": "question",
		"🔗": "link",
		"📡": "signal",
		"✉": "mail",
		"⬜": "circle",
		"📄": "note",
		"🕷": "bug",
		"🚫": "ban",
		"🔊": "speaker",
		"📤": "upload",
		"ℹ": "info",
		"⏳": "clock",
		"🕐": "clock",
		"🗑": "trash",
		"🧵": "at",
		"🐘": "at",
		"🐙": "code",
		"✈": "send",
		"➕": "plus",
		"🧠": "sparkle",
		"🔄": "refresh",
		"📦": "box",
		"🍽": "building",
		"🏥": "building",
		"💅": "building",
		"⚖": "building",
		"🧾": "note",
		"🚗": "building",
		"🏨": "building",
		"🍕": "building",
		"🔨": "building",
		"📌": "pin",
		"🔔": "megaphone",
		"👉": "arrow-right",
		"➡": "arrow-right",
		"💚": "heart",
		"❤": "heart",
		"🌍": "globe",
		"📱": "globe",
		"🔥": "bolt",
		"💰": "tag",
		"🏷": "tag",
		"🖼": "image",
		"📥": "download",
		"🎨": "sparkle",
		"⏱": "clock",
		"📅": "clock",
		"🗂": "list",
		"🔧": "cog",
		"🛠": "cog",
		"💻": "code",
		"⭕": "circle",
		"⬆": "upload",
		"⬇": "download",
		"🆕": "spark",
		"🐛": "bug",
		"🔐": "lock",
		"🔓": "lock",
		"🙌": "sparkle",
		"👍": "check",
		"📚": "book",
		"🧪": "bulb"
	};

	var DOTS = {
		"🟢": "green",
		"🔵": "blue",
		"🟠": "orange",
		"🟣": "violet",
		"⚫": "ink",
		"🟤": "brown",
		"🔴": "red"
	};

	var ROOTS = '.dfseo-wrap, .dfseo-header, #dfseo_meta_box, .dfseo-term-seo, .dfseo-dw, .wz-card, .dfseo-notice';
	var SKIP  = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, OPTION: 1, SELECT: 1, INPUT: 1, TITLE: 1 };
	var keys  = Object.keys( EMOJI ).concat( Object.keys( DOTS ) ).sort( function ( a, b ) { return b.length - a.length; } );
	var RE    = new RegExp( '(' + keys.map( function ( k ) { return k.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ); } ).join( '|' ) + ')\uFE0F? ?', 'g' );

	function svg( name ) {
		return '<span class="dfseo-i dfseo-i-' + name + '" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false">' + SHAPES[ name ] + '</svg></span>';
	}

	function markupFor( emoji, space ) {
		if ( DOTS[ emoji ] ) {
			return '<span class="dfseo-dot dfseo-dot-' + DOTS[ emoji ] + '" aria-hidden="true"></span>' + space;
		}
		return svg( EMOJI[ emoji ] ) + space;
	}

	function esc( s ) {
		return s.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
	}

	function swapText( node ) {
		var text = node.nodeValue;
		RE.lastIndex = 0;
		if ( ! text || ! RE.test( text ) ) {
			return;
		}
		RE.lastIndex = 0;
		var html = esc( text ).replace( RE, function ( all, emoji ) {
			return markupFor( emoji, / $/.test( all ) ? ' ' : '' );
		} );
		var tpl = document.createElement( 'template' );
		tpl.innerHTML = html;
		node.parentNode.replaceChild( tpl.content, node );
	}

	function swapImage( img ) {
		var alt = ( img.getAttribute( 'alt' ) || '' ).replace( /\uFE0F/g, '' );
		if ( ! EMOJI[ alt ] && ! DOTS[ alt ] ) {
			return;
		}
		var tpl = document.createElement( 'template' );
		tpl.innerHTML = markupFor( alt, '' );
		img.parentNode.replaceChild( tpl.content, img );
	}

	function walk( root ) {
		if ( ! root || 1 !== root.nodeType && 3 !== root.nodeType ) {
			return;
		}
		if ( 3 === root.nodeType ) {
			if ( root.parentNode && ! SKIP[ root.parentNode.nodeName ] ) {
				swapText( root );
			}
			return;
		}
		if ( SKIP[ root.nodeName ] || root.isContentEditable ) {
			return;
		}
		Array.prototype.slice.call( root.querySelectorAll( 'img.emoji, img.wp-smiley' ) ).forEach( swapImage );
		if ( 'IMG' === root.nodeName ) {
			swapImage( root );
			return;
		}
		var walker = document.createTreeWalker( root, NodeFilter.SHOW_TEXT, null );
		var found  = [];
		var n;
		while ( ( n = walker.nextNode() ) ) {
			if ( n.parentNode && ! SKIP[ n.parentNode.nodeName ] && ! n.parentNode.isContentEditable ) {
				found.push( n );
			}
		}
		found.forEach( swapText );
	}

	function init() {
		var roots = Array.prototype.slice.call( document.querySelectorAll( ROOTS ) );
		roots.forEach( walk );
		if ( ! window.MutationObserver ) {
			return;
		}
		var mo = new MutationObserver( function ( list ) {
			list.forEach( function ( m ) {
				Array.prototype.slice.call( m.addedNodes ).forEach( walk );
			} );
		} );
		roots.forEach( function ( r ) {
			mo.observe( r, { childList: true, subtree: true } );
		} );
	}

	window.dfseoIcon = function ( name ) {
		return SHAPES[ name ] ? svg( name ) : '';
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
