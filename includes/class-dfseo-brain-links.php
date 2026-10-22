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
		$front = (int) get_option( 'page_on_front' );
		$skip  = array_flip(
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
			// Half a sentence is no link (2.17.4): "board works" (from "How
			// this board works") linked "the numbers on this board work
			// everywhere", and "missing right" would link "missing right now".
			if ( self::half_sentence( $k, (string) ( $pages[ $pid ]['title'] ?? '' ) ) ) {
				continue;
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
		// Every page's name as people write it in a sentence ("hand cuff
		// pouch" from "Hand Cuff Pouch (Belt)"), and the names many titles
		// start with ("acorn kids"): a brand, not a subject (2.18.0).
		$names  = array();
		$starts = array();
		foreach ( $pages as $opid => $pg ) {
			$name = self::page_name( (string) ( $pg['title'] ?? '' ) );
			if ( '' !== $name ) {
				$names[ (int) $opid ] = $name;
				$w                    = explode( ' ', $name );
				if ( count( $w ) >= 3 ) {
					$starts[ $w[0] . ' ' . $w[1] ] = ( $starts[ $w[0] . ' ' . $w[1] ] ?? 0 ) + 1;
				}
			}
		}
		$brand = self::page_name( class_exists( 'DFSEO_AI_Lang' ) ? DFSEO_AI_Lang::without_legal_form( (string) get_bloginfo( 'name' ) ) : (string) get_bloginfo( 'name' ) );
		foreach ( $targets as $pid => $t ) {
			// The site's own name, or a brand most products start with: a link
			// on every "Acorn Kids" to the shop says nothing (2.18.0). A page
			// named just that is its main page ("Web Hosting", with "Web
			// Hosting for Small Business" and four more), and a page whose
			// title says it is about it ("Is Pepper Spray Legal in South
			// Africa?", with five "Pepper Spray…" products) is its guide:
			// links to them are what they need.
			if ( $t['kw'] === $brand || ( ( $starts[ $t['kw'] ] ?? 0 ) >= 5 && ! in_array( $t['kw'], $names, true ) && ! self::in_title( $t['kw'], (string) ( $pages[ $pid ]['title'] ?? '' ) ) ) ) {
				unset( $targets[ $pid ] );
				continue;
			}
			$targets[ $pid ]['url']   = (string) get_permalink( $pid );
			$targets[ $pid ]['title'] = html_entity_decode( wp_strip_all_tags( (string) $pages[ $pid ]['title'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			// A longer keyword of another page that holds this one ("web
			// hosting" in "web hosting south africa") is that page's, and so
			// is another page's longer name ("hand cuff" in "Hand cuff pouch",
			// when "Hand Cuff Pouch (Belt)" is a page) (2.18.0).
			$avoid = array();
			foreach ( $all_kw as $other => $ok ) {
				if ( $other !== $pid && $ok !== $t['kw'] && false !== strpos( ' ' . $ok . ' ', ' ' . $t['kw'] . ' ' ) ) {
					$avoid[] = $ok;
				}
			}
			foreach ( $names as $other => $name ) {
				if ( $other !== $pid && $name !== $t['kw'] && strlen( $name ) > strlen( $t['kw'] ) && ( false !== strpos( ' ' . $name . ' ', ' ' . $t['kw'] . ' ' ) || false !== strpos( ' ' . $name . ' ', ' ' . $t['alt'] . ' ' ) ) ) {
					$avoid[] = $name;
				}
			}
			$targets[ $pid ]['avoid'] = array_slice( array_values( array_unique( $avoid ) ), 0, 30 );
		}
		if ( ! $targets ) {
			return array();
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
	 * Is a keyword half a sentence, not the name of a thing (2.17.4)? It ends
	 * on a small word, or on the start of a saying in the page's own title
	 * ("missing right" out of "Someone is missing right now"), or its title
	 * uses it as something doing something: "board works" in "How this
	 * board works", "speed matters" in "Why speed matters for SEO". "Remote
	 * work", "debt help", "subject matter" and "the public works department"
	 * are things; so is a whole question ("how WordPress works").
	 *
	 * @since 2.17.4
	 * @param string $k     Keyword, lower case.
	 * @param string $title The page's own title, where the keyword was taken
	 *                      from.
	 * @return bool
	 */
	public static function half_sentence( string $k, string $title = '' ): bool {
		$w = explode( ' ', trim( $k ) );
		// No keyword is that long: never built into a pattern.
		if ( ! class_exists( 'DFSEO_AI_Lang' ) || count( $w ) < 2 || strlen( $k ) > 200 ) {
			return false;
		}
		// A name the title gives whole, before a colon or a dash: "Doctor
		// Who" of "Doctor Who: The Essential Guide" (2.18.0).
		if ( '' !== $title ) {
			$tl = strtolower( trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 300 ) : substr( $title, 0, 300 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
			if ( preg_match( '/(?:^|[:|\x{2013}\x{2014}] ?|\s-\s)' . preg_quote( $k, '/' ) . '\s*(?:[:|(\x{2013}\x{2014}]|\s-\s|$)/u', $tl ) ) {
				return false;
			}
		}
		// Ending on a small word, unless people type it that way: "plumber
		// near me", "load shedding today", "google sign in", "data top up",
		// "what is pepper spray used for" (2.18.0).
		$last = (string) end( $w );
		$prev = (string) $w[ count( $w ) - 2 ];
		$fine = in_array( $prev . ' ' . $last, array( 'near me', 'naby my' ), true )
			|| in_array( $last, array( 'today', 'tonight', 'tomorrow', 'now', 'later', 'again' ), true )
			|| DFSEO_AI_Lang::is_phrasal( $prev, $last )
			|| ( count( $w ) > 2 && preg_match( '/^(?:what|how|why|where|which|who|whom|when|is|are|can|do|does|did|should|will)\b/', $k ) && in_array( $last, array( 'for', 'with', 'from', 'to', 'of', 'in', 'on', 'at', 'by', 'into' ), true ) && ! preg_match( '/\bto\s+\p{L}+\s+(?:for|with|from|to|of|in|on|at|by|into)$/u', $k ) );
		if ( DFSEO_AI_Lang::is_closed( $last ) && ! $fine ) {
			return true;
		}
		if ( '' === $title || in_array( $w[0], array( 'how', 'why', 'what', 'when', 'where', 'who', 'which' ), true ) ) {
			return false;
		}
		// The words either side of it in the title; punctuation is a stop.
		$raw = function_exists( 'mb_strtolower' ) ? mb_strtolower( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'UTF-8' ) : strtolower( $title );
		if ( ! preg_match( '/(?:^|[^\p{L}\p{N}])(?:([\p{L}\x{2019}\']+)\s+)?' . str_replace( ' ', '[\s\-]+', preg_quote( $k, '/' ) ) . '(?![\p{L}\p{N}])\s*(\p{L}+)?/u', $raw, $tm ) ) {
			return false;
		}
		$before = (string) ( $tm[1] ?? '' );
		$after  = (string) ( $tm[2] ?? '' );
		// The start of a saying: "missing right" + "now".
		if ( '' !== $after && in_array( (string) end( $w ) . ' ' . $after, array( 'right now', 'right away', 'right here', 'right there', 'just now', 'so far', 'at least', 'at all', 'of course', 'for now', 'for good', 'out loud', 'all over', 'once more', 'any more', 'no longer', 'as well', 'ever since', 'even so', 'for sure', 'in time', 'on time' ), true ) ) {
			return true;
		}
		// Something doing something: a verb that says it ("works", "helps",
		// "matters", "happens"), after "this", "the", "your", "how" or "why",
		// and nothing after it that would make it a name ("the public works
		// department").
		$doing = (bool) preg_match( '/^(?:works|helps|matters|happens|explained)$/', (string) end( $w ) );
		$leads = in_array( $before, array( 'this', 'that', 'these', 'those', 'the', 'a', 'an', 'my', 'your', 'our', 'their', 'his', 'her', 'its', 'how', 'why', 'what', 'when', 'where' ), true );
		return $doing && $leads && ( '' === $after || DFSEO_AI_Lang::is_closed( $after ) );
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
				// The last word doing, not naming (2.17.4): "the numbers on
				// this board work everywhere", "the plugin works fine".
				if ( self::verb_here( (string) $hit[0], substr( $text, $b, 40 ) ) ) {
					continue;
				}
				// The start of a longer name (2.18.0): "Pieter Lourens" in
				// "Pieter Lourens Ministry brings…", "DadsFam SEO" in "DadsFam
				// SEO Pro".
				if ( self::names_more( (string) $hit[0], substr( $text, $b, 40 ), substr( $text, max( 0, $a - 60 ), $a - max( 0, $a - 60 ) ) ) ) {
					continue;
				}
				// A sentence many pages repeat word for word ("Additionally,
				// we use quality essential oils in each bottle."): a link
				// there is the same link on every page (2.18.0).
				if ( self::in_furniture( $text, $a ) ) {
					continue;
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
	 * What is wrong with a link the Brain made, by today's checks, or ''
	 * (2.18.0, for the Brain's review of its own work): the start of a longer
	 * name ("Hand cuff" in "Hand cuff pouch" linked to "Hand Cuffs"), a
	 * sentence many pages repeat, or the site's own name.
	 *
	 * @since 2.18.0
	 * @param array $e Journal entry of the link.
	 * @return string longer_name|boilerplate|brand|''
	 */
	public static function link_flaw( array $e ): string {
		if ( ! preg_match( '#<a\s+href="([^"]*)">(.*?)</a>((?:[^<]){0,60})#su', (string) $e['after'], $m ) ) {
			return '';
		}
		$anchor = html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// The words after it on the same line: a new paragraph starts afresh.
		// Only another page's whole name says the link cut a name in two: a
		// capital alone is how much of the web writes ("Buy Hand Cuffs Online",
		// "Gate Motors & Remotes"), so the link finder avoids it, and the
		// review never takes a link back for it (2.18.0).
		$after         = (string) preg_replace( '/[\r\n].*$/s', '', (string) $m[3] );
		static $names  = null;
		static $starts = array();
		if ( null === $names ) {
			global $wpdb;
			$names = array();
			$types = class_exists( 'DFSEO_Brain' ) ? DFSEO_Brain::post_types() : array( 'post', 'page' );
			if ( $types ) {
				$in = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one read of page names per review; $in is only %s placeholders, prepared here.
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) LIMIT 5000", $types ) );
				foreach ( (array) $rows as $r ) {
					$n = self::page_name( (string) $r->post_title );
					if ( '' !== $n ) {
						$names[ (int) $r->ID ] = $n;
						$w                     = explode( ' ', $n );
						if ( count( $w ) >= 3 ) {
							$starts[ $w[0] . ' ' . $w[1] ] = ( $starts[ $w[0] . ' ' . $w[1] ] ?? 0 ) + 1;
						}
					}
				}
			}
		}
		$a    = implode( ' ', DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( $anchor ) ) );
		$to   = (int) ( $e['to'] ?? 0 );
		$next = DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( (string) preg_replace( '/^[^\p{L}\p{N}]*/u', '', html_entity_decode( $after, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
		// The words after the link run on into another page's whole name
		// ("Hand cuff" + "pouch" = "Hand Cuff Pouch"), as the link finder
		// avoids it. Not the start of one: "web hosting for your shop" with a
		// page "Web Hosting for Small Business".
		if ( '' !== $a && $next && preg_match( '/^(?:[ \t]|\x{00A0})+[\p{L}\p{N}]/u', html_entity_decode( $after, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) {
			$most = min( 5, count( $next ) );
			for ( $k = 1; $k <= $most; $k++ ) {
				// One of a list the link names all of: "music lessons for adults
				// and children", with a page "Music Lessons for Adults".
				if ( in_array( (string) ( $next[ $k ] ?? '' ), array( 'and', 'or', '&' ), true ) && in_array( (string) $next[0], array( 'for', 'with', 'in', 'of', 'to', 'from', 'at', 'on', 'by' ), true ) ) {
					continue;
				}
				$longer = $a . ' ' . implode( ' ', array_slice( $next, 0, $k ) );
				foreach ( $names as $id => $name ) {
					if ( $id !== $to && $name === $longer ) {
						return 'longer_name';
					}
				}
			}
		}
		// The site's own name, written as a name, on a link to one of its
		// products (sure: "Every Gate Pro battery" to one battery); to another
		// page, offered, as that page may be about the business ("Meet
		// Debra", "Ons Geskiedenis"). Never to a page of that very name
		// ("Bellville Plumbers" to "Bellville Plumbers"), the front page or
		// the page about the business ("Our Story"), and never the words of a
		// name that only says what the business does ("we fix gate motors"
		// for "Gate Motors") (2.18.0).
		$brand = self::page_name( class_exists( 'DFSEO_AI_Lang' ) ? DFSEO_AI_Lang::without_legal_form( (string) get_bloginfo( 'name' ) ) : (string) get_bloginfo( 'name' ) );
		$title = (string) get_the_title( $to );
		// The page about the business: where its name, or its brand's, may go:
		// one that says so, or has the business's name in it.
		$about = (int) get_option( 'page_on_front' ) === $to || preg_match( '/\b(?:about|our\s+story|who\s+we\s+are|who\s+are\s+we|our\s+team|the\s+team|meet\s+(?!and\b|greet\b)\p{L}+|our\s+history|company\s+profile|mission|vision|welcome|over\s+ons|oor\s+ons|ons\s+storie|ons\s+geskiedenis|wie\s+ons\s+is)\b/i', $title . ' ' . str_replace( '-', ' ', (string) get_post_field( 'post_name', $to ) ) )
			|| ( '' !== $brand && false !== strpos( ' ' . self::page_name( $title ) . ' ', ' ' . $brand . ' ' ) );
		if ( '' !== $a && $a === $brand ) {
			if ( self::as_name( $anchor ) && self::page_name( $title ) !== $a && ! $about ) {
				return in_array( (string) get_post_type( $to ), array( 'product', 'download', 'product_variation' ), true ) ? 'brand' : 'own_name';
			}
		} elseif ( '' !== $a && ! $about && ( $starts[ $a ] ?? 0 ) >= 5 && ! in_array( $a, $names, true ) && self::as_name( $anchor ) && self::brand_link( $a, $title, in_array( (string) get_post_type( $to ), array( 'product', 'download', 'product_variation' ), true ) ) && ! self::kind_of_thing( $a, array( (int) ( $e['object'] ?? 0 ), $to ) ) ) {
			// A brand many titles start with ("Acorn Kids"), written as a
			// name, on a link to one of its own products ("Every Acorn Kids
			// product" to "Acorn Kids Bubble Bath Grape") or to a page about
			// something else: likely, offered. Never a kind of thing, which
			// the pages also write in small letters ("Need Gate Motor
			// Repairs?" with "we repair gate motors"), nor a link to a page
			// about it ("Is Acorn Kids Safe for Babies?") (2.18.0).
			return 'line_name';
		}
		// A sentence many pages have word for word.
		$content = (string) get_post_field( 'post_content', (int) ( $e['object'] ?? 0 ), 'raw' );
		$at      = '' !== $content ? strpos( $content, (string) $e['after'] ) : false;
		if ( false !== $at ) {
			$from  = max( 0, $at - 300 );
			$chunk = wp_strip_all_tags( substr( $content, $from, $at - $from ) . (string) $e['before'] . substr( $content, $at + strlen( (string) $e['after'] ), 300 ) );
			$pos   = strlen( wp_strip_all_tags( substr( $content, $from, $at - $from ) ) ) + (int) strpos( (string) $e['before'], (string) preg_replace( '/^\s+/u', '', $anchor ) );
			if ( self::in_furniture( $chunk, $pos ) ) {
				return 'boilerplate';
			}
		}
		return '';
	}

	/**
	 * Are the words written as a name (2.18.0): every word with a capital
	 * ("Acorn Kids", "RAY TAC")?
	 *
	 * @since 2.18.0
	 * @param string $words Words as written.
	 * @return bool
	 */
	private static function as_name( string $words ): bool {
		$w = preg_split( '/\s+/u', trim( $words ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $w ) {
			return false;
		}
		foreach ( $w as $x ) {
			if ( preg_match( '/^\p{L}/u', $x ) && ! preg_match( '/^\p{Lu}/u', $x ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Is a link with a brand's name on it one that says nothing (2.18.0): to
	 * one of the brand's own products (its name starts with the brand), or
	 * to a page that neither names the brand nor shares a word with it? A
	 * page about it ("Is Acorn Kids Safe?"), a page of its own ("Sunday
	 * School Lessons" for "Sunday School") or one about the kind of thing it
	 * names ("Self-Defence Sprays" for "Pepper Spray") is where such a link
	 * should go.
	 *
	 * @since 2.18.0
	 * @param string $brand   The brand, as page_name() writes it.
	 * @param string $title   The linked page's title.
	 * @param bool   $product The linked page is a product.
	 * @return bool
	 */
	private static function brand_link( string $brand, string $title, bool $product = true ): bool {
		if ( 0 === strpos( self::page_name( $title ) . ' ', $brand . ' ' ) ) {
			return $product;
		}
		if ( self::in_title( $brand, $title ) ) {
			return false;
		}
		$stem  = class_exists( 'DFSEO_AI_Lang' ) ? array( 'DFSEO_AI_Lang', 'stem' ) : 'strval';
		$stems = array();
		foreach ( DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) as $t ) {
			$stems[ (string) call_user_func( $stem, $t ) ] = true;
		}
		foreach ( explode( ' ', $brand ) as $b ) {
			if ( isset( $stems[ (string) call_user_func( $stem, $b ) ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Are words a kind of thing rather than a name (2.18.0): written in small
	 * letters on the page the link is on or the page it goes to ("we repair
	 * gate motors", "a gate motor battery")? A brand ("Acorn Kids") always
	 * has its capitals.
	 *
	 * @since 2.18.0
	 * @param string $words Words, as page_name() writes them.
	 * @param int[]  $posts Pages to look on.
	 * @return bool
	 */
	private static function kind_of_thing( string $words, array $posts ): bool {
		$w = explode( ' ', $words );
		if ( ! $w ) {
			return false;
		}
		$last = array_pop( $w );
		$re   = '/(?<![\p{L}\p{N}])' . implode(
			'',
			array_map(
				static function ( $x ) {
					return preg_quote( $x, '/' ) . '[ \t\x{00A0}-]+';
				},
				$w
			)
		) . preg_quote( (string) $last, '/' ) . '(?:s|es)?(?![\p{L}\p{N}])/u';
		foreach ( array_unique( array_filter( $posts ) ) as $id ) {
			$text = wp_strip_all_tags( (string) get_post_field( 'post_content', (int) $id, 'raw' ) . ' ' . (string) get_post_field( 'post_excerpt', (int) $id, 'raw' ) );
			if ( preg_match( $re, function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 50000 ) : substr( $text, 0, 50000 ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Does a page's title say these words, in this order (2.18.0)? "pepper
	 * spray" in "Is Pepper Spray Legal in South Africa?".
	 *
	 * @since 2.18.0
	 * @param string $words Words, as page_name() writes them.
	 * @param string $title Title.
	 * @return bool
	 */
	private static function in_title( string $words, string $title ): bool {
		$t = implode( ' ', DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
		return '' !== $words && false !== strpos( ' ' . $t . ' ', ' ' . $words . ' ' );
	}

	/**
	 * A page's name the way a sentence would say it (2.18.0): lower case,
	 * without what is in brackets or after a dash or colon. "hand cuff
	 * pouch" from "Hand Cuff Pouch (Belt)". '' for a name of one word or of
	 * more than six.
	 *
	 * @since 2.18.0
	 * @param string $title Title.
	 * @return string
	 */
	public static function page_name( string $title ): string {
		$t = html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// One space between words first: a long run of spaces makes the
		// patterns below slow.
		$t = (string) preg_replace( '/\s+/u', ' ', function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 300 ) : substr( $t, 0, 300 ) );
		$t = (string) preg_replace( '/\s*[(\[][^)\]]*[)\]]/u', ' ', $t );
		$t = (string) preg_split( '/\s+[\x{2013}\x{2014}|-]\s+|\s*:\s+|\s*\|\s*/u', $t )[0];
		$w = DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( $t ) );
		return count( $w ) >= 2 && count( $w ) <= 6 ? implode( ' ', $w ) : '';
	}

	/**
	 * Are the words matched the start of a longer name (2.18.0): written as a
	 * name, with the next word a name too ("Pieter Lourens" + "Ministry",
	 * "DadsFam SEO" + "Pro")?
	 *
	 * Not when the capital says nothing: a small word ("And", "Of", "Is"),
	 * an acronym ("Hand Cuffs SAPS approved"), or a heading where every word
	 * has one ("Shop Our Range Of Gate Motors Today").
	 *
	 * @since 2.18.0
	 * @param string $hit    The words matched.
	 * @param string $after  The text right after them.
	 * @param string $before The text right before them.
	 * @return bool
	 */
	private static function names_more( string $hit, string $after, string $before = '' ): bool {
		$words = preg_split( '/(?:\s|&nbsp;|&#160;|\x{00A0})+/u', trim( $hit ), -1, PREG_SPLIT_NO_EMPTY );
		foreach ( (array) $words as $w ) {
			if ( ! preg_match( '/^\p{Lu}/u', (string) $w ) ) {
				return false;
			}
		}
		// The same line only: a new paragraph is no longer name (2.18.0).
		if ( ! preg_match( '/^(?:[ \t]|&nbsp;|&#160;|\x{00A0})+(?:&amp;[ \t]+|&[ \t]+)?(\p{Lu}[\p{L}\p{N}]*)/u', $after, $m ) || 1 === strlen( $m[1] ) ) {
			return false;
		}
		if ( preg_match( '/^\p{Lu}{2,5}$/u', $m[1] ) || ( class_exists( 'DFSEO_AI_Lang' ) && DFSEO_AI_Lang::is_closed( strtolower( $m[1] ) ) ) ) {
			return false;
		}
		$before = html_entity_decode( str_replace( array( '&nbsp;', '&#160;' ), ' ', $before ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return ! preg_match( '/(?:^|[\s\x{00A0}])(?:\p{Lu}[\p{L}\p{N}\'\x{2019}-]*[\s\x{00A0}]+){2,}$/u', $before );
	}

	/**
	 * Is a spot in a sentence that three or more pages have word for word
	 * (DadsFam AI's furniture, 2.18.0)?
	 *
	 * @since 2.18.0
	 * @param string $text Text the spot is in.
	 * @param int    $at   Where the spot starts.
	 * @return bool
	 */
	private static function in_furniture( string $text, int $at ): bool {
		static $furniture = null;
		if ( null === $furniture ) {
			$furniture = class_exists( 'DFSEO_AI_Engine' ) ? (array) get_option( DFSEO_AI_Engine::FURNITURE, array() ) : array();
		}
		if ( ! $furniture || ! class_exists( 'DFSEO_AI_Writer' ) ) {
			return false;
		}
		$start = 0;
		if ( preg_match_all( '/[.!?](?=\s)/u', substr( $text, 0, $at ), $m, PREG_OFFSET_CAPTURE ) ) {
			$last  = end( $m[0] );
			$start = (int) $last[1] + 1;
		}
		$end = preg_match( '/[.!?](?=\s|$)/u', $text, $e, PREG_OFFSET_CAPTURE, $at ) ? (int) $e[0][1] + 1 : strlen( $text );
		$key = DFSEO_AI_Writer::furniture_key( html_entity_decode( trim( substr( $text, $start, $end - $start ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		return '' !== $key && ( (int) ( $furniture[ $key ] ?? 0 ) ) >= 3;
	}

	/**
	 * Is the last word of a match a verb here, followed by a word that says
	 * how or where it does it ("board work everywhere", "site works fine")
	 * (2.17.4)?
	 *
	 * @since 2.17.4
	 * @param string $hit   The words matched.
	 * @param string $after The text right after them.
	 * @return bool
	 */
	private static function verb_here( string $hit, string $after ): bool {
		if ( ! class_exists( 'DFSEO_AI_Lang' ) || ! preg_match( '/^(?:\s|&nbsp;|&#160;|\x{00A0})+([\p{L}]+)/u', $after, $nw ) ) {
			return false;
		}
		$words = preg_split( '/[^\p{L}\p{N}]+/u', strtolower( trim( $hit ) ), -1, PREG_SPLIT_NO_EMPTY );
		$form  = DFSEO_AI_Lang::verb_form( (string) end( $words ) );
		$next  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $nw[1], 'UTF-8' ) : strtolower( $nw[1] );
		// Only a verb as it is said of something doing it ("work", "works"),
		// never "shipping" or "washed", and only before a word that says how
		// well or where it does it: "the car wash again" is a car wash.
		return in_array( $form[1], array( 'base', 's' ), true ) && in_array( $next, array( 'everywhere', 'anywhere', 'fine', 'perfectly', 'properly', 'correctly', 'flawlessly', 'seamlessly', 'reliably', 'smoothly' ), true );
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
