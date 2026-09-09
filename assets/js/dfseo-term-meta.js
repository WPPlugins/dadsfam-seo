/**
 * DadsFam SEO — category and tag SEO fields.
 *
 * Extracted from the class in 2.9.0 so it is enqueued rather than inlined.
 * Data arrives in `dfseoTermMeta` via wp_localize_script().
 */

( function () {
			var autoTitle = dfseoTermMeta.autoTitle;
			var autoDesc  = dfseoTermMeta.autoDesc;

			function attach( el ) {
				var ideal = parseInt( el.getAttribute( 'data-dfseo-count' ), 10 ) || 60;
				var note  = document.createElement( 'div' );
				note.style.cssText = 'font-size:12px;margin-top:4px;font-weight:600;';
				el.parentNode.insertBefore( note, el.nextSibling );

				function paint() {
					var n = el.value.length;
					var label, colour;
					if ( n === 0 )            { label = 'Auto — worked out for you'; colour = '#646970'; }
					else if ( n > ideal )     { label = n + ' / ' + ideal + ' — a bit long, Google may cut it off'; colour = '#d97706'; }
					else if ( n < ideal * 0.5 ) { label = n + ' / ' + ideal + ' — room for more'; colour = '#d97706'; }
					else                      { label = n + ' / ' + ideal + ' — good length'; colour = '#16a34a'; }
					note.textContent = label;
					note.style.color = colour;
				}
				el.addEventListener( 'input', paint );
				paint();
			}

			document.querySelectorAll( '[data-dfseo-count]' ).forEach( attach );

			var t  = document.getElementById( 'dfseo_term_title' );
			var d  = document.getElementById( 'dfseo_term_desc' );
			var pt = document.getElementById( 'dfseo-tp-title' );
			var pd = document.getElementById( 'dfseo-tp-desc' );
			if ( t && pt ) { t.addEventListener( 'input', function () { pt.textContent = t.value || autoTitle; } ); }
			if ( d && pd ) { d.addEventListener( 'input', function () { pd.textContent = d.value || autoDesc; } ); }
		}() );
