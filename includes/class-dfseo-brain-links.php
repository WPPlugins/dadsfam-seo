<?php
/**
 * SEO Brain: internal links (2.15.0).
 *
 * Pages that need links — pages no other page links to, pages with only a
 * few links, and pages close to page one in Google — get them from your
 * other pages that already mention their focus keyword: those words, in
 * the page's own text, become the link. Nothing is rewritten. The Brain
 * keeps the few words around each link exactly as they were, so Undo puts
 * the page back character for character.
 *
 * Only plain text in paragraphs and lists is linked: never headings,
 * buttons, quotes, captions, code or text that is already a link, never
 * inside a shortcode, and never on pages laid out with a page builder
 * (their content lives outside the editor, where an edit would not show).
 *
 * @package DadsFam_SEO
 * @since   2.15.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds where an internal link belongs.
 */
final class DFSEO_Brain_Links {

	/** Pages that need links, looked at per run (neediest first). */
	const MAX_TARGETS = 40;

	/** Pages read for mentions per run (the strongest pages first). */
	const MAX_SOURCES = 800;

	/** New links to one page per run. */
	const PER_TARGET = 3;

	/** Links the Brain ever adds to one page. */
	const PER_SOURCE = 3;

	/** Link ideas per run. */
	const MAX_IDEAS = 30;

	/** A page with fewer links to it than this needs more. */
	const FEW_LINKS = 3;

	/** ...or fewer than this when it is close to page one in Google. */
	const NEAR_LINKS = 10;

	/** A page needs this many words to link from. */
	const MIN_WORDS = 150;

	/** Seconds to spend per run. */
	const BUDGET = 3.0;

	/** Elements whose text never becomes a link. */
	const SKIP_TAGS = array( 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'script', 'style', 'code', 'pre', 'kbd', 'samp', 'var', 'button', 'label', 'select', 'option', 'textarea', 'figcaption', 'summary', 'svg', 'math', 'iframe', 'noscript', 'template', 'object', 'video', 'audio', 'canvas', 'blockquote', 'q', 'cite', 'dt', 'th', 'caption', 'nav', 'form', 'title' );

	/** Blocks whose text may be linked (in block-editor pages). */
	const BLOCKS = array( 'paragraph', 'list-item', 'list' );

	/** Post meta that marks a page laid out with a page builder => value that means "on" ('' for any). */
	const BUILDER_META = array(
		'_elementor_edit_mode'           => 'builder',
		'_et_pb_use_builder'             => 'on',
		'_bricks_page_content_2'         => '',
		'_breakdance_data'               => '',
		'ct_builder_shortcodes'          => '',
		'_fl_builder_enabled'            => '1',
		'_wpb_vc_js_status'              => 'true',
		'tcb_editor_enabled'             => '1',
		'brizy_post_uid'                 => '',
		'panels_data'                    => '',
		'fusion_builder_status'          => 'active',
		'_themify_builder_settings_json' => '',
		'_zionbuilder_page_status'       => 'enabled',
	);

	/** Content written by a shortcode-based builder. */
	const BUILDER_MARKS = array( '[vc_row', '[et_pb_', '[fusion_', '[fl_builder', '[cs_content', '[av_', '[themify_', '[mk_page_section', '[tatsu_', '[x_section' );

	/**
	 * Link ideas: which page gets a link, from where, with which words.
	 *
	 * @param array $pages    Learned pages: ID => [type, title, slug, fp].
	 * @param array $graph    ID => [rank 0–100, links to it].
	 * @param array $seo      ID => SEO fields.
	 * @param array $made     Source ID => links the Brain added there already.
	 * @param array $done     "source:target" => true for pairs tried before.
	 * @param float $deadline microtime( true ) to stop by.
	 * @return array[] Each: source, target, url, keyword, anchor, before, after, context, confidence, reason, impact.
	 */
	public static function find( array $pages, array $graph, array $seo, array $made, array $done, float $deadline ): array {
		$front   = (int) get_option( 'page_on_front' );
		$skip    = array_flip(
			array_filter(
				array_merge(
					array( $front, (int) get_option( 'page_for_posts' ), (int) get_option( 'wp_page_for_privacy_policy' ) ),
					class_exists( 'DFSEO_Content' ) ? DFSEO_Content::hidden_ids() : array(),
					// Contact, the policies and the terms: never a link's source
					// or its target (2.17.1).
					class_exists( 'DFSEO_Content' ) ? DFSEO_Content::site_page_ids() : array()
				)
			)
		);
		$near    = class_exists( 'DFSEO_Brain_Demand' ) ? DFSEO_Brain_Demand::near_page_one() : array();
		$all_kw  = array();
		$kw_uses = array();
		foreach ( $seo as $pid => $m ) {
			$k = self::keyword( (string) ( $m['_dfseo_focus_keyword'] ?? '' ) );
			if ( '' !== $k ) {
				$all_kw[ (int) $pid ] = $k;
				$kw_uses[ $k ]        = ( $kw_uses[ $k ] ?? 0 ) + 1;
			}
		}

		// The main page of each of DadsFam AI's topics, and how many of the
		// topic's pages do not link to it yet (2.17.0): a topic's pages should
		// all point to its main page.
		$pillars = array();
		foreach ( class_exists( 'DFSEO_AI_Mind' ) ? DFSEO_AI_Mind::topics() : array() as $t ) {
			if ( ! empty( $t['unlinked'] ) ) {
				$pillars[ (int) $t['pillar'] ] = $t;
			}
		}

		// Pages that need links, neediest first.
		$targets = array();
		foreach ( $all_kw as $pid => $k ) {
			if ( ! isset( $pages[ $pid ] ) || isset( $skip[ $pid ] ) || 1 !== $kw_uses[ $k ] || '1' === (string) ( $seo[ $pid ]['_dfseo_noindex'] ?? '' ) ) {
				continue; // Two pages sharing a keyword: which one a link means is a guess.
			}
			$in     = (int) ( $graph[ $pid ][1] ?? 0 );
			$hot    = $near[ $pid ] ?? null;
			$pillar = $pillars[ $pid ] ?? null;
			$room   = $hot ? self::NEAR_LINKS : self::FEW_LINKS;
			if ( $pillar ) {
				$room = max( $room, $in + count( (array) $pillar['unlinked'] ) );
			}
			if ( $in >= $room ) {
				continue;
			}
			$need            = ( 0 === $in ? 3.0 : 1.0 / $in ) + ( $hot ? 2.0 + min( 2.0, log10( 1 + (int) $hot['impressions'] ) / 2 ) : 0.0 ) + ( $pillar ? 1.5 * min( 1.0, count( (array) $pillar['unlinked'] ) / max( 1, (int) $pillar['size'] - 1 ) ) : 0.0 );
			$targets[ $pid ] = array(
				'kw'     => $k,
				'alt'    => self::plural_twin( $k ),
				'in'     => $in,
				'near'   => $hot,
				'need'   => $need,
				'pillar' => $pillar ? array(
					'label'    => (string) $pillar['label'],
					'size'     => (int) $pillar['size'],
					'unlinked' => array_map( 'intval', (array) $pillar['unlinked'] ),
				) : null,
			);
		}
		if ( ! $targets ) {
			return array();
		}
		uasort(
			$targets,
			static function ( $a, $b ) {
				return $b['need'] <=> $a['need'];
			}
		);
		$targets = array_slice( $targets, 0, self::MAX_TARGETS, true );
		foreach ( $targets as $pid => $t ) {
			$targets[ $pid ]['url']   = (string) get_permalink( $pid );
			$targets[ $pid ]['title'] = html_entity_decode( wp_strip_all_tags( (string) $pages[ $pid ]['title'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			// A longer keyword of another page that holds this one ("web
			// hosting" in "web hosting south africa") is that page's.
			$avoid = array();
			foreach ( $all_kw as $other => $ok ) {
				if ( $other !== $pid && $ok !== $t['kw'] && false !== strpos( ' ' . $ok . ' ', ' ' . $t['kw'] . ' ' ) ) {
					$avoid[] = $ok;
				}
			}
			$targets[ $pid ]['avoid'] = array_slice( array_values( array_unique( $avoid ) ), 0, 20 );
		}

		// Pages to link from: the strongest first, so links pass the most.
		$sources = array();
		foreach ( $pages as $pid => $pg ) {
			if ( isset( $skip[ $pid ] ) || '1' === (string) ( $seo[ $pid ]['_dfseo_noindex'] ?? '' ) || (int) ( $pg['fp']['w'] ?? 0 ) < self::MIN_WORDS ) {
				continue;
			}
			if ( ( $made[ $pid ] ?? 0 ) >= self::PER_SOURCE || count( (array) ( $pg['fp']['l'] ?? array() ) ) >= 100 ) {
				continue;
			}
			$sources[ (int) $pid ] = (int) ( $graph[ $pid ][0] ?? 0 );
		}
		arsort( $sources );
		$sources = array_slice( $sources, 0, self::MAX_SOURCES, true );

		$out   = array();
		$given = array();
		foreach ( array_chunk( array_keys( $sources ), 100 ) as $chunk ) {
			if ( microtime( true ) > $deadline || count( $out ) >= self::MAX_IDEAS ) {
				break;
			}
			$rows    = self::contents( $chunk );
			$builder = self::builder_meta( $chunk );
			foreach ( $chunk as $sid ) {
				if ( microtime( true ) > $deadline || count( $out ) >= self::MAX_IDEAS ) {
					break 2;
				}
				$content = (string) ( $rows[ $sid ] ?? '' );
				if ( '' === $content || self::is_builder( $builder[ $sid ] ?? array(), $content ) ) {
					continue;
				}
				$words = ' ' . implode( ' ', DFSEO_Brain_Text::words( DFSEO_Brain_Text::plain( $content ) ) ) . ' ';
				$links = array_flip( array_map( 'intval', (array) ( $pages[ $sid ]['fp']['l'] ?? array() ) ) );
				$nodes = null;
				foreach ( $targets as $tid => $t ) {
					if ( $tid === $sid || isset( $links[ $tid ] ) || isset( $done[ $sid . ':' . $tid ] ) || ( $given[ $tid ] ?? 0 ) >= self::PER_TARGET || '' === $t['url'] ) {
						continue;
					}
					if ( false === strpos( $words, ' ' . $t['kw'] . ' ' ) && false === strpos( $words, ' ' . $t['alt'] . ' ' ) ) {
						continue;
					}
					if ( self::links_to( $content, $t['url'], $tid ) ) {
						continue;
					}
					if ( null === $nodes ) {
						$nodes = self::nodes( $content );
					}
					$spot = self::spot( $content, $nodes, $t['kw'], $t['url'], $t['avoid'] );
					if ( ! $spot ) {
						continue;
					}
					$sim = DFSEO_Brain_Text::similarity( (array) ( $pages[ $sid ]['fp']['p'] ?? array() ), (array) ( $pages[ $tid ]['fp']['p'] ?? array() ) );
					// How alike DadsFam AI finds the two pages (2.17.0): a link
					// between pages on one subject is the one Google values.
					$ai_sim        = class_exists( 'DFSEO_AI_Mind' ) ? DFSEO_AI_Mind::similarity( (int) $sid, (int) $tid ) : 0.0;
					$sim           = max( $sim, 0.25 * $ai_sim );
					$in_topic      = ! empty( $t['pillar'] ) && in_array( (int) $sid, (array) $t['pillar']['unlinked'], true );
					$conf          = 0.8 + ( count( explode( ' ', $t['kw'] ) ) >= 3 ? 0.05 : 0.0 ) + ( $sim >= 0.04 ? 0.05 : 0.0 ) + ( $spot['exact'] ? 0.05 : 0.0 ) + ( $in_topic ? 0.03 : 0.0 );
					$out[]         = array(
						'source'     => $sid,
						'target'     => $tid,
						'url'        => $t['url'],
						'title'      => $t['title'],
						'keyword'    => $t['kw'],
						'anchor'     => $spot['anchor'],
						'before'     => $spot['before'],
						'after'      => $spot['after'],
						'context'    => $spot['context'],
						'confidence' => min( 0.95, $conf ),
						'reason'     => self::reason( html_entity_decode( wp_strip_all_tags( (string) $pages[ $sid ]['title'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $t, $in_topic ),
						'impact'     => 4.0 + $t['need'] + 2 * $sim + ( $in_topic ? 1.5 : 0.0 ),
					);
					$given[ $tid ] = ( $given[ $tid ] ?? 0 ) + 1;
					break; // One new link per page per run.
				}
			}
		}
		return $out;
	}

	/**
	 * Why, in plain words.
	 *
	 * @param string $from     Page the link goes on.
	 * @param array  $t        Target.
	 * @param bool   $in_topic The page is one of the target's topic pages not linking to it.
	 * @return string
	 */
	private static function reason( string $from, array $t, bool $in_topic = false ): string {
		if ( $in_topic && ! empty( $t['pillar'] ) ) {
			return sprintf(
				/* translators: 1: page the link goes on, 2: focus keyword, 3: main page, 4: topic, 5: pages not linking to it, 6: pages on the topic. */
				__( '"%3$s" is your main page on %4$s, but %5$d of your %6$d pages on it do not link to it yet — "%1$s" is one, and it already mentions "%2$s". Pages on one subject that all point to its main page are how Google learns which page to rank.', 'dadsfam-seo' ),
				$from,
				$t['kw'],
				$t['title'],
				DFSEO_AI_Lang::lower_first( (string) $t['pillar']['label'], (string) $t['pillar']['label'] ),
				count( (array) $t['pillar']['unlinked'] ),
				(int) $t['pillar']['size']
			);
		}
		if ( $t['near'] ) {
			return sprintf(
				/* translators: 1: page the link goes on, 2: focus keyword, 3: page linked to, 4: position in Google, 5: search. */
				__( '"%1$s" mentions "%2$s", the focus keyword of "%3$s", which is at position %4$s in Google for "%5$s". A link from your own pages, with those words, is one of the surest ways to move a page up.', 'dadsfam-seo' ),
				$from,
				$t['kw'],
				$t['title'],
				number_format_i18n( (float) $t['near']['position'], 0 ),
				(string) $t['near']['query']
			);
		}
		if ( 0 === (int) $t['in'] ) {
			return sprintf(
				/* translators: 1: page the link goes on, 2: focus keyword, 3: page linked to. */
				__( '"%1$s" mentions "%2$s", the focus keyword of "%3$s", and no page on your site links to "%3$s" yet. Turning those words into a link sends readers there and tells Google what the page is about.', 'dadsfam-seo' ),
				$from,
				$t['kw'],
				$t['title']
			);
		}
		return sprintf(
			/* translators: 1: page the link goes on, 2: focus keyword, 3: page linked to, 4: number of pages. */
			_n( '"%1$s" mentions "%2$s", the focus keyword of "%3$s", which only %4$d other page links to. Turning those words into a link sends readers there and tells Google what the page is about.', '"%1$s" mentions "%2$s", the focus keyword of "%3$s", which only %4$d other pages link to. Turning those words into a link sends readers there and tells Google what the page is about.', (int) $t['in'], 'dadsfam-seo' ),
			$from,
			$t['kw'],
			$t['title'],
			(int) $t['in']
		);
	}

	/**
	 * A focus keyword as the Brain links it: two to six words, at least two
	 * of them real words ("backup plugin", not "how to"). '' when not one.
	 *
	 * @param string $raw Focus keyword as stored.
	 * @return string
	 */
	public static function keyword( string $raw ): string {
		$words = DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( trim( wp_strip_all_tags( $raw ) ) ) );
		$n     = count( $words );
		if ( $n < 2 || $n > 6 ) {
			return '';
		}
		$real = 0;
		foreach ( $words as $w ) {
			if ( ! DFSEO_Brain_Text::is_stop( $w ) && ! is_numeric( $w ) ) {
				++$real;
			}
		}
		$k = implode( ' ', $words );
		return $real >= 2 && strlen( $k ) <= 60 ? $k : '';
	}

	/**
	 * The same phrase with its last word singular or plural.
	 *
	 * @param string $k Keyword.
	 * @return string
	 */
	private static function plural_twin( string $k ): string {
		$stem = DFSEO_Brain_Text::stem( (string) substr( $k, (int) strrpos( ' ' . $k, ' ' ) ) );
		$last = (string) substr( $k, (int) strrpos( ' ' . $k, ' ' ) );
		$head = (string) substr( $k, 0, strlen( $k ) - strlen( $last ) );
		return $head . ( $stem === $last ? $last . 's' : $stem );
	}

	/**
	 * Whether some HTML already links to a page.
	 *
	 * @param string $content HTML.
	 * @param string $url     The page's address.
	 * @param int    $id      The page's ID.
	 * @return bool
	 */
	public static function links_to( string $content, string $url, int $id ): bool {
		$path = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( '' !== $path && preg_match( '#href\s*=\s*["\'](?:(?:https?:)?//[^/"\']+)?' . preg_quote( $path, '#' ) . '/?(?:["\'\#?])#i', $content ) ) {
			return true;
		}
		return (bool) preg_match( '#href\s*=\s*["\'][^"\']*[?&](?:amp;|\#038;)?(?:p|page_id)=' . $id . '(?:["\'&\#])#i', $content );
	}

	/**
	 * The stretches of text a link may go in, with where each starts.
	 *
	 * @param string $content Post content.
	 * @return array<int,array{0:int,1:string}>
	 */
	public static function nodes( string $content ): array {
		$blocks = false !== strpos( $content, '<!-- wp:' );
		$open   = 0; // Allowed blocks we are inside.
		$skip   = array();
		$sc     = '';
		$out    = array();
		if ( ! preg_match_all( '/<!--.*?-->|<\/?[a-zA-Z][^>]*>|\[\/?[a-zA-Z][^\]\[]*\]|[^<\[]+|[<\[]/s', $content, $m, PREG_OFFSET_CAPTURE ) ) {
			return $out;
		}
		foreach ( $m[0] as $tok ) {
			list( $text, $at ) = $tok;
			$first             = $text[0];
			if ( '<' === $first && 0 === strpos( $text, '<!--' ) ) {
				if ( $blocks && preg_match( '#^<!--\s+(/?)wp:([a-z0-9/-]+)#', $text, $bm ) ) {
					$name = (string) preg_replace( '#^core/#', '', $bm[2] );
					if ( in_array( $name, self::BLOCKS, true ) && '/' !== substr( rtrim( substr( $text, 0, -3 ) ), -1 ) ) {
						$open = max( 0, $open + ( '/' === $bm[1] ? -1 : 1 ) );
					}
				}
				continue;
			}
			if ( '<' === $first && strlen( $text ) > 1 && '<' !== $text ) {
				if ( preg_match( '#^<(/?)([a-zA-Z][a-zA-Z0-9-]*)#', $text, $tm ) ) {
					$tag = strtolower( $tm[2] );
					if ( in_array( $tag, self::SKIP_TAGS, true ) ) {
						if ( '/' === $tm[1] ) {
							$i = array_search( $tag, array_reverse( $skip, true ), true );
							if ( false !== $i ) {
								$skip = array_slice( $skip, 0, (int) $i );
							}
						} elseif ( '/>' !== substr( $text, -2 ) ) {
							$skip[] = $tag;
						}
					}
				}
				continue;
			}
			if ( '[' === $first && strlen( $text ) > 1 && preg_match( '#^\[(/?)([a-zA-Z][\w-]*)#', $text, $sm ) && shortcode_exists( $sm[2] ) ) {
				if ( '' === $sc && '/' !== $sm[1] && ']' === substr( $text, -1 ) && '/]' !== substr( $text, -2 ) && false !== strpos( $content, '[/' . $sm[2] . ']', $at ) ) {
					$sc = $sm[2]; // Inside an enclosing shortcode: its words are its own.
				} elseif ( '/' === $sm[1] && $sm[2] === $sc ) {
					$sc = '';
				}
				continue;
			}
			if ( '' === $sc && ! $skip && ( ! $blocks || $open > 0 ) && '' !== trim( $text ) ) {
				$out[] = array( (int) $at, (string) $text );
			}
		}
		return $out;
	}

	/**
	 * The first place a keyword may become a link, with a few words either
	 * side that appear nowhere else on the page — so the exact spot can be
	 * found again to apply, check and undo it.
	 *
	 * @param string $content Post content.
	 * @param array  $nodes   From nodes().
	 * @param string $keyword Keyword.
	 * @param string $href    Address to link to.
	 * @param array  $avoid   Longer keywords of other pages that hold this one.
	 * @return array|null before, after, anchor, context, exact.
	 */
	public static function spot( string $content, array $nodes, string $keyword, string $href, array $avoid = array() ): ?array {
		$re   = self::phrase_regex( $keyword );
		$long = array_map( array( __CLASS__, 'phrase_regex' ), $avoid );
		foreach ( $nodes as $node ) {
			list( , $text ) = $node;
			if ( ! preg_match_all( $re, $text, $m, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			$taken = array();
			foreach ( $long as $lre ) {
				if ( preg_match_all( $lre, $text, $lm, PREG_OFFSET_CAPTURE ) ) {
					foreach ( $lm[0] as $l ) {
						$taken[] = array( $l[1], $l[1] + strlen( $l[0] ) );
					}
				}
			}
			foreach ( $m[0] as $hit ) {
				$a = (int) $hit[1];
				$b = $a + strlen( $hit[0] );
				foreach ( $taken as $t ) {
					if ( $a < $t[1] && $b > $t[0] ) {
						continue 2;
					}
				}
				$len = strlen( $text );
				$l   = max( 0, $a - 40 );
				if ( $l > 0 ) {
					$sp = strpos( $text, ' ', $l );
					$l  = ( false !== $sp && $sp < $a ) ? $sp + 1 : 0;
				}
				$r = min( $len, $b + 40 );
				if ( $r < $len ) {
					$sp = strrpos( substr( $text, 0, $r ), ' ' );
					$r  = ( false !== $sp && $sp >= $b ) ? $sp : $len;
				}
				foreach ( array( array( $l, $r ), array( 0, $len ) ) as $span ) {
					$before = substr( $text, $span[0], $span[1] - $span[0] );
					if ( 1 !== substr_count( $content, $before ) ) {
						continue;
					}
					$anchor = (string) $hit[0];
					$after  = substr( $text, $span[0], $a - $span[0] ) . '<a href="' . esc_url( $href ) . '">' . $anchor . '</a>' . substr( $text, $b, $span[1] - $b );
					$plain  = static function ( string $s ): string {
						return trim( (string) preg_replace( '/\s+/u', ' ', str_replace( "\u{00A0}", ' ', html_entity_decode( $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
					};
					return array(
						'before'  => $before,
						'after'   => $after,
						'anchor'  => $plain( $anchor ),
						'context' => ( $span[0] > 0 ? '…' : '' ) . $plain( $before ) . ( $span[1] < $len ? '…' : '' ),
						'exact'   => DFSEO_Analysis::normalise_text( $plain( $anchor ) ) === $keyword,
					);
				}
			}
		}
		return null;
	}

	/**
	 * A keyword as a pattern: whole words, any case, any spacing, the last
	 * word singular or plural.
	 *
	 * @param string $keyword Keyword.
	 * @return string
	 */
	public static function phrase_regex( string $keyword ): string {
		$words   = explode( ' ', $keyword );
		$last    = array_pop( $words );
		$stem    = DFSEO_Brain_Text::stem( $last );
		$parts   = array_map(
			static function ( $w ) {
				return preg_quote( $w, '/' );
			},
			$words
		);
		$parts[] = $stem === $last ? preg_quote( $last, '/' ) . 's?' : preg_quote( $stem, '/' ) . 's?';
		return '/(?<![\p{L}\p{N}&#])' . implode( '(?:\s|&nbsp;|&#160;|\x{00A0})+', $parts ) . '(?![\p{L}\p{N}])/iu';
	}

	/**
	 * Post content for some pages.
	 *
	 * @param int[] $ids Post IDs.
	 * @return array<int,string>
	 */
	private static function contents( array $ids ): array {
		global $wpdb;
		$out = array();
		if ( ! $ids ) {
			return $out;
		}
		$in = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one read of up to 100 pages per step of a background run; $in is only %d placeholders.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE ID IN ($in)", $ids ) );
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r->ID ] = (string) $r->post_content;
		}
		return $out;
	}

	/**
	 * Page-builder markers for some pages.
	 *
	 * @param int[] $ids Post IDs.
	 * @return array<int,array<string,string>>
	 */
	private static function builder_meta( array $ids ): array {
		global $wpdb;
		$out = array();
		if ( ! $ids ) {
			return $out;
		}
		$keys    = array_keys( self::BUILDER_META );
		$in_ids  = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		$in_keys = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- placeholders only; one read per 100 pages of a background run.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($in_ids) AND meta_key IN ($in_keys)", array_merge( $ids, $keys ) ) );
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r->post_id ][ (string) $r->meta_key ] = (string) $r->meta_value;
		}
		return $out;
	}

	/**
	 * Whether a page is laid out with a page builder.
	 *
	 * @param array  $meta    Its builder markers.
	 * @param string $content Its content.
	 * @return bool
	 */
	public static function is_builder( array $meta, string $content ): bool {
		foreach ( $meta as $key => $value ) {
			$on = self::BUILDER_META[ $key ] ?? null;
			if ( null !== $on && '' !== trim( (string) $value ) && ( '' === $on || $on === strtolower( trim( (string) $value ) ) ) ) {
				return true;
			}
		}
		foreach ( self::BUILDER_MARKS as $mark ) {
			if ( false !== strpos( $content, $mark ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a page is laid out with a page builder, by ID.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_builder_page( int $post_id ): bool {
		$meta = self::builder_meta( array( $post_id ) );
		return self::is_builder( $meta[ $post_id ] ?? array(), (string) get_post_field( 'post_content', $post_id, 'raw' ) );
	}
}
