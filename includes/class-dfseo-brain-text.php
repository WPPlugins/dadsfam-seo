<?php
/**
 * SEO Brain — language engine.
 *
 * Everything the Brain knows about words lives here: breaking text into words
 * and phrases, deciding which phrases a page is really about, writing a meta
 * description out of the page's own sentences, picking key takeaways, turning
 * an image's file name into alt text. It runs entirely on this server, on this
 * site's own content — nothing is sent anywhere and no outside service is used.
 *
 * "Self-learning" here is literal: phrases are scored against statistics the
 * Brain builds from every page on the site (how many pages use a phrase), so
 * the same words score differently on a cooking blog and on a plugin shop.
 *
 * @package DadsFam_SEO
 * @since   2.12.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stateless text helpers used by DFSEO_Brain.
 */
class DFSEO_Brain_Text {

	/**
	 * Words that never start or end a keyphrase. English, plus the commonest
	 * Afrikaans function words so South African sites get sensible phrases.
	 */
	const STOPWORDS = array(
		'a',
		'about',
		'above',
		'after',
		'again',
		'against',
		'all',
		'also',
		'am',
		'an',
		'and',
		'any',
		'are',
		'as',
		'at',
		'be',
		'because',
		'been',
		'before',
		'being',
		'below',
		'between',
		'both',
		'but',
		'by',
		'can',
		'could',
		'did',
		'do',
		'does',
		'doing',
		'done',
		'down',
		'during',
		'each',
		'even',
		'every',
		'few',
		'for',
		'from',
		'further',
		'get',
		'gets',
		'got',
		'had',
		'has',
		'have',
		'having',
		'he',
		'her',
		'here',
		'hers',
		'him',
		'his',
		'how',
		'i',
		'if',
		'in',
		'into',
		'is',
		'it',
		'its',
		'itself',
		'just',
		'let',
		'like',
		'll',
		'make',
		'many',
		'may',
		'me',
		'might',
		'more',
		'most',
		'much',
		'must',
		'my',
		'need',
		'new',
		'no',
		'nor',
		'not',
		'now',
		'of',
		'off',
		'on',
		'once',
		'one',
		'only',
		'or',
		'other',
		'our',
		'ours',
		'out',
		'over',
		'own',
		'per',
		'really',
		're',
		'same',
		'see',
		'she',
		'should',
		'so',
		'some',
		'still',
		'such',
		'than',
		'that',
		'the',
		'their',
		'theirs',
		'them',
		'then',
		'there',
		'these',
		'they',
		'thing',
		'things',
		'this',
		'those',
		'through',
		'to',
		'too',
		'under',
		'until',
		'up',
		'us',
		'use',
		'used',
		'using',
		've',
		'very',
		'via',
		'was',
		'way',
		'we',
		'well',
		'were',
		'what',
		'when',
		'where',
		'which',
		'while',
		'who',
		'whom',
		'why',
		'will',
		'with',
		'within',
		'without',
		'would',
		'yes',
		'yet',
		'you',
		'your',
		'yours',
		'yourself',
		'don\'t',
		'it\'s',
		'you\'re',
		'we\'re',
		'that\'s',
		'there\'s',
		'can\'t',
		'won\'t',
		'isn\'t',
		'here\'s',
		'what\'s',
		'let\'s',
		'etc',
		'inside',
		'outside',
		'onto',
		'near',
		'across',
		'around',
		'along',
		'among',
		'behind',
		'beyond',
		'toward',
		'towards',
		'upon',
		'whether',
		'ever',
		'always',
		'never',
		'almost',
		'already',
		'though',
		'variant',
		'variants',
		'options',
		'edition',
		'die',
		'en',
		'van',
		'het',
		'nie',
		'vir',
		'op',
		'met',
		'om',
		'te',
		'is',
		'sy',
		'hy',
		'ek',
		'jy',
		'ons',
		'hulle',
		'dit',
		'maar',
		'ook',
		'as',
		'aan',
		'na',
		'by',
		'uit',
		'wat',
		'wie',
		'jou',
		'my',
		'n',
	);

	/** Words that make a phrase a date rather than a topic. */
	const DATE_WORDS = array( 'january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december', 'jan', 'feb', 'mar', 'apr', 'jun', 'jul', 'aug', 'sep', 'sept', 'oct', 'nov', 'dec', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday', 'today', 'yesterday', 'tomorrow', 'week', 'weekend', 'month', 'year', 'morning', 'evening', 'night' );

	/** Words allowed inside (never at the ends of) a three- or four-word phrase. */
	const CONNECTORS = array( 'of', 'and', 'for', 'to', 'in', 'on', 'with', 'the', 'a', 'van', 'vir', 'en' );

	/** File-name noise that says nothing about what is in a picture. */
	const FILENAME_NOISE = array(
		'img',
		'image',
		'dsc',
		'dscn',
		'dcim',
		'pxl',
		'photo',
		'pic',
		'screenshot',
		'screen',
		'shot',
		'scaled',
		'copy',
		'final',
		'edited',
		'edit',
		'untitled',
		'unsplash',
		'pexels',
		'pixabay',
		'shutterstock',
		'stock',
		'whatsapp',
		'web',
		'min',
		'large',
		'small',
		'thumb',
		'thumbnail',
		'jpg',
		'jpeg',
		'png',
		'webp',
		'gif',
		'avif',
		'cropped',
	);

	/**
	 * Lower-case, entity-free plain text from post HTML, block breaks kept.
	 *
	 * @param string $html Post content.
	 * @return string
	 */
	public static function plain( string $html ): string {
		$html = strip_shortcodes( $html );
		return DFSEO_Analysis::normalise_text( DFSEO_Analysis::plain_text( $html ) );
	}

	/**
	 * Same text, original case kept — for writing descriptions and summaries.
	 *
	 * @param string $html Post content.
	 * @return string
	 */
	public static function readable( string $html ): string {
		$text = DFSEO_Analysis::plain_text( self::strip_unknown_shortcodes( strip_shortcodes( $html ) ) );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return str_replace( "\u{00A0}", ' ', $text );
	}

	/**
	 * Shortcodes of plugins that are not active ([contact-form-7 id="12"],
	 * [vc_row], [dfforum_login]) taken out, so their names never read as
	 * words of the page. "[sic]" and "[1]" stay: a shortcode has a hyphen or
	 * an underscore in its name, settings after it, or a closing tag.
	 *
	 * @since 2.17.0
	 *
	 * @param string $html Content.
	 * @return string
	 */
	public static function strip_unknown_shortcodes( string $html ): string {
		if ( false === strpos( $html, '[' ) ) {
			return $html;
		}
		return (string) preg_replace_callback(
			'/\[(\/?)([a-zA-Z][\w-]*)((?:\s[^\[\]]*)?)\]/u',
			static function ( $m ) {
				$named = false !== strpbrk( $m[2], '-_' );
				$attrs = false !== strpos( $m[3], '=' );
				$known = in_array( strtolower( $m[2] ), array( 'gallery', 'caption', 'audio', 'video', 'embed', 'playlist', 'products', 'product', 'product_page', 'gravityform', 'wpforms', 'ninja_form', 'contact-form', 'mc4wp_form', 'shortcode', 'login', 'register', 'members', 'restrict' ), true );
				return ( '/' === $m[1] || $named || $attrs || $known ) ? ' ' : $m[0];
			},
			$html
		);
	}

	/**
	 * Words in a piece of lower-case text, in order. Version numbers, prices
	 * and contractions survive as one word ("7.1.2", "r500", "don't").
	 *
	 * @param string $text Lower-case text.
	 * @return string[]
	 */
	public static function words( string $text ): array {
		if ( ! preg_match_all( '/[\p{L}\p{N}]+(?:[\'.\-][\p{L}\p{N}]+)*/u', $text, $m ) ) {
			return array();
		}
		return $m[0];
	}

	/**
	 * Whether a word is a stopword (or too short to mean anything).
	 *
	 * @param string $word Lower-case word.
	 * @return bool
	 */
	public static function is_stop( string $word ): bool {
		static $set = null;
		if ( null === $set ) {
			$set = array_flip( self::STOPWORDS );
		}
		return isset( $set[ $word ] ) || ( function_exists( 'mb_strlen' ) ? mb_strlen( $word ) : strlen( $word ) ) < 2;
	}

	/**
	 * Every candidate keyphrase (1–4 words) in a text with its count.
	 *
	 * A phrase never crosses a sentence or block boundary, never starts or
	 * ends with a stopword, and a single word must be 3+ letters and not a
	 * bare number.
	 *
	 * @param string $text Lower-case plain text.
	 * @return array<string,int> phrase => count.
	 */
	public static function phrases( string $text ): array {
		$counts    = array();
		$sentences = preg_split( '/(?<=[.!?;:])\s+|\n+/u', $text );
		$connect   = array_flip( self::CONNECTORS );
		foreach ( (array) $sentences as $sentence ) {
			$w = self::words( (string) $sentence );
			$n = count( $w );
			for ( $i = 0; $i < $n; $i++ ) {
				if ( self::is_stop( $w[ $i ] ) ) {
					continue;
				}
				for ( $len = 1; $len <= 4 && $i + $len <= $n; $len++ ) {
					$last = $w[ $i + $len - 1 ];
					if ( $len > 1 ) {
						$inner_ok = true;
						for ( $k = $i + 1; $k < $i + $len - 1; $k++ ) {
							if ( self::is_stop( $w[ $k ] ) && ! isset( $connect[ $w[ $k ] ] ) ) {
								$inner_ok = false;
								break;
							}
						}
						if ( ! $inner_ok ) {
							break;
						}
					}
					if ( self::is_stop( $last ) ) {
						continue;
					}
					if ( 1 === $len && ( is_numeric( $last ) || strlen( $last ) < 3 ) ) {
						continue;
					}
					$phrase            = implode( ' ', array_slice( $w, $i, $len ) );
					$counts[ $phrase ] = ( $counts[ $phrase ] ?? 0 ) + 1;
				}
			}
		}
		return $counts;
	}

	/**
	 * A page's fingerprint: its strongest phrases with where they appear.
	 *
	 * Flags: t = title, s = web address, h = a heading, i = opening paragraph.
	 *
	 * @param WP_Post $post The page.
	 * @param int     $keep How many phrases to keep.
	 * @return array{p:array<string,array{0:int,1:string}>,w:int}
	 */
	public static function fingerprint( WP_Post $post, int $keep = 30 ): array {
		$content = (string) $post->post_content;
		$plain   = self::plain( $content );
		$title   = DFSEO_Analysis::normalise_text( wp_strip_all_tags( (string) $post->post_title ) );
		$heads   = '';
		if ( preg_match_all( '/<h[1-6][^>]*>(.*?)<\/h[1-6]>/si', $content, $hm ) ) {
			$heads = DFSEO_Analysis::normalise_text( wp_strip_all_tags( implode( ' . ', $hm[1] ) ) );
		}
		$intro = '';
		if ( preg_match( '/<p(?:\s[^>]*)?>(.*?)<\/p>/si', $content, $pm ) ) {
			$intro = DFSEO_Analysis::normalise_text( wp_strip_all_tags( $pm[1] ) );
		}
		// Each place as space-separated words, so a phrase only counts as
		// "in the title" when the whole words are there ("back" is not in
		// "backup").
		$title_w = ' ' . implode( ' ', self::words( $title ) ) . ' ';
		$slug_w  = ' ' . implode( ' ', self::words( str_replace( '-', ' ', strtolower( urldecode( (string) $post->post_name ) ) ) ) ) . ' ';
		$heads_w = ' ' . implode( ' ', self::words( $heads ) ) . ' ';
		$intro_w = ' ' . implode( ' ', self::words( $intro ) ) . ' ';

		// The title counts as text too: its phrases are the strongest signal.
		$counts = self::phrases( $title . ".\n" . $plain );
		$scored = array();
		foreach ( $counts as $phrase => $count ) {
			$len    = substr_count( $phrase, ' ' ) + 1;
			$flags  = '';
			$needle = ' ' . $phrase . ' ';
			if ( false !== strpos( $title_w, $needle ) ) {
				$flags .= 't';
			}
			// Web addresses turn "7.1" into "7-1", so compare without the dots.
			if ( false !== strpos( $slug_w, ' ' . str_replace( '.', ' ', $phrase ) . ' ' ) ) {
				$flags .= 's';
			}
			if ( false !== strpos( $heads_w, $needle ) ) {
				$flags .= 'h';
			}
			if ( false !== strpos( $intro_w, $needle ) ) {
				$flags .= 'i';
			}
			$scored[ $phrase ] = array( $count, $flags, ( 1 + log( $count ) ) * ( 1 + strlen( $flags ) ) * ( 1 === $len ? 0.7 : 1.0 ) );
		}
		uasort(
			$scored,
			static function ( $a, $b ) {
				return $b[2] <=> $a[2];
			}
		);
		$out = array();
		foreach ( array_slice( $scored, 0, $keep, true ) as $phrase => $row ) {
			$out[ $phrase ] = array( $row[0], $row[1] );
		}
		$main = self::title_main( $title );
		if ( '' !== $main['q'] ) {
			$out[ $main['q'] ] = array( max( 1, (int) ( $counts[ $main['q'] ] ?? 1 ) ), 'tq' );
		}
		// The name as written in the title, small words and all: "surf's up
		// bubble bath", "back up WordPress". The phrase builder above skips
		// these because of the small word in the middle.
		$all_w = ' ' . implode( ' ', self::words( $title . ' ' . $plain ) ) . ' ';
		$mw    = array_values( array_filter( explode( ' ', trim( $main['m'] ) ), 'strlen' ) );
		$mn    = count( $mw );
		for ( $len = 3; $len <= 5; $len++ ) {
			for ( $i = 0; $i + $len <= $mn; $i++ ) {
				$g = array_slice( $mw, $i, $len );
				if ( self::is_stop( $g[0] ) || self::is_stop( $g[ $len - 1 ] ) ) {
					continue;
				}
				if ( ! array_filter( array_slice( $g, 1, -1 ), array( __CLASS__, 'is_stop' ) ) ) {
					continue; // No small word inside: the phrase builder has it already.
				}
				$name = implode( ' ', $g );
				if ( ! isset( $out[ $name ] ) ) {
					$needle       = ' ' . $name . ' ';
					$flags        = 't'
						. ( false !== strpos( $slug_w, ' ' . str_replace( array( '.', "'" ), array( ' ', '' ), $name ) . ' ' ) ? 's' : '' )
						. ( false !== strpos( $heads_w, $needle ) ? 'h' : '' )
						. ( false !== strpos( $intro_w, $needle ) ? 'i' : '' );
					$out[ $name ] = array( max( 1, substr_count( $all_w, $needle ) ), $flags );
				}
			}
		}
		return array(
			'p' => $out,
			'w' => str_word_count( $plain ),
			'm' => $main['m'],
			'f' => $main['f'],
			'e' => $main['e'],
		);
	}

	/**
	 * Every different word on a page (stopwords and bare numbers left out).
	 * Used to learn how common each word is across the whole site, so an
	 * everyday word such as "fixes" or "official" is never mistaken for a
	 * rare, telling one.
	 *
	 * @param WP_Post $post The page.
	 * @return string[]
	 */
	public static function unique_words( WP_Post $post ): array {
		$text  = DFSEO_Analysis::normalise_text( wp_strip_all_tags( (string) $post->post_title ) ) . ' ' . self::plain( (string) $post->post_content );
		$words = array();
		foreach ( self::words( $text ) as $w ) {
			if ( ! self::is_stop( $w ) && ! is_numeric( $w ) ) {
				$words[ $w ] = true;
			}
		}
		return array_keys( $words );
	}

	/**
	 * The title's main clause: the part before ":", "|", "?", "(" or a
	 * spaced dash. That is where a page says what it is — "Ray Tac Single
	 * Point Rifle Sling – Bungee" is about a rifle sling, and "South Africa
	 * News Today: Monday, 27 July" is South Africa news today, not a date.
	 *
	 * @param string $title Lower-case title.
	 * @return array{m:string,f:string,e:string,q:string} The clause (space-padded),
	 *         its first and last topic words, and a question-form keyword when
	 *         the title asks one ("what is signal").
	 */
	public static function title_main( string $title ): array {
		$parts = preg_split( '/\s*(?::|\||\(|\?|!|\s[\x{2013}\x{2014}-]\s)\s*/u', $title, 2 );
		$words = self::words( (string) ( $parts[0] ?? '' ) );
		$topic = array();
		foreach ( $words as $w ) {
			if ( ! self::is_stop( $w ) && ! self::is_dateish( $w ) && ! self::is_measure( $w ) ) {
				$topic[] = $w;
			}
		}
		$qwords = $words;
		while ( $qwords && ( preg_match( '/^(19|20)\d{2}$/', (string) end( $qwords ) ) || in_array( end( $qwords ), array( 'in', 'for', 'of' ), true ) ) ) {
			array_pop( $qwords );
		}
		$q = '';
		if ( $qwords && in_array( $qwords[0], array( 'what', 'how', 'why', 'when', 'where', 'who', 'which', 'is', 'are', 'can', 'does', 'do', 'should' ), true ) && count( $qwords ) >= 2 && count( $qwords ) <= 5 ) {
			$q = implode( ' ', $qwords );
		}
		return array(
			'm' => ' ' . implode( ' ', $words ) . ' ',
			'f' => (string) ( $topic[0] ?? '' ),
			'e' => (string) ( $topic ? end( $topic ) : '' ),
			'q' => $q,
		);
	}

	/**
	 * Whether a word is part of a date: a month, a weekday, "today", a year
	 * or a day number.
	 *
	 * @param string $w Lower-case word.
	 * @return bool
	 */
	public static function is_dateish( string $w ): bool {
		static $set = null;
		if ( null === $set ) {
			$set = array_flip( self::DATE_WORDS );
		}
		return isset( $set[ $w ] ) || (bool) preg_match( '/^(19|20)\d{2}$/', $w ) || (bool) preg_match( '/^\d{1,2}(st|nd|rd|th)?$/', $w );
	}

	/**
	 * Whether a word is a quantity or a size: "5l", "300mm", "1000", "bulk".
	 *
	 * @param string $w Lower-case word.
	 * @return bool
	 */
	public static function is_measure( string $w ): bool {
		return (bool) preg_match( '/^\d+([.,]\d+)?(mm|cm|m|km|ml|l|g|kg|gb|tb|mb|w|v|mah|x|pack|pk)?$/', $w )
			|| in_array( $w, array( 'bulk', 'sheets', 'pack', 'pcs', 'pieces', 'litre', 'litres', 'liter', 'ply' ), true );
	}

	/**
	 * Rank a page's phrases the way the Brain picks a focus keyword.
	 *
	 * @param array $fp       Fingerprint from fingerprint().
	 * @param array $df       Learned document frequencies: phrase => pages.
	 * @param int   $docs     Pages the Brain has learned.
	 * @param array $taken    Focus keywords other pages already use (lower case => post ID).
	 * @param array $len_pref Learned preference per phrase length: 1..4 => weight.
	 * @param array $rejected Phrases the owner turned down for this page.
	 * @return array[] Each: phrase, score, confidence, reason.
	 */
	public static function rank_keyphrases( array $fp, array $df, int $docs, array $taken = array(), array $len_pref = array(), array $rejected = array(), array $brands = array() ): array {
		$out  = array();
		$docs = max( 1, $docs );
		foreach ( (array) ( $fp['p'] ?? array() ) as $phrase => $row ) {
			$phrase = (string) $phrase;
			if ( in_array( $phrase, $rejected, true ) ) {
				continue;
			}
			$count = (int) $row[0];
			$flags = (string) $row[1];
			$len   = substr_count( $phrase, ' ' ) + 1;
			$parts = explode( ' ', $phrase );
			// How rare the phrase is across the site — but never rarer than
			// its rarest topic word: "ray tac" is on every product, so "ray
			// tac belt" is only as telling as "belt", while "WordPress 7.1
			// beta" is as telling as "beta".
			$pages = max( 1, (int) ( $df[ $phrase ] ?? 1 ) );
			$idf   = log( ( $docs + 1 ) / ( $pages + 1 ) ) + 1;
			if ( $len > 1 ) {
				$word_idf = array();
				foreach ( $parts as $w ) {
					if ( ! self::is_stop( $w ) ) {
						$word_idf[] = log( ( $docs + 1 ) / ( max( 1, (int) ( $df[ $w ] ?? 1 ) ) + 1 ) ) + 1;
					}
				}
				if ( $word_idf ) {
					$idf = min( $idf, 1.1 * max( $word_idf ) );
				}
			}
			$score = ( 1 + log( max( 1, $count ) ) ) * $idf;

			// Where the title says what the page is.
			$main    = (string) ( $fp['m'] ?? '' );
			$in_main = '' !== $main && false !== strpos( $main, ' ' . $phrase . ' ' );
			if ( $in_main ) {
				$score *= 1.5;
				if ( '' !== (string) ( $fp['e'] ?? '' ) && end( $parts ) === $fp['e'] ) {
					$score *= 1.35; // Ends on the thing itself: "rifle sling", "toilet bowl cleaner".
				}
				if ( '' !== (string) ( $fp['f'] ?? '' ) && $parts[0] === $fp['f'] ) {
					$score *= 1.12;
				}
			}
			if ( false !== strpos( $flags, 'q' ) ) {
				$score *= 1.6; // The title asks what people search: "what is signal".
			}
			// Led by the brand that starts many titles ("acorn kids …",
			// "ray tac …"): the product is what comes after it.
			foreach ( $brands as $brand ) {
				if ( $phrase === $brand ) {
					$score *= 0.3;
					break;
				}
				if ( 0 === strpos( $phrase . ' ', $brand . ' ' ) ) {
					$score *= 0.5;
					break;
				}
			}
			// Half a name ("day gift set" from "Teacher's Day Gift Set",
			// "heads bedtime combo" from "Sleepy Heads Bedtime Combo"): the
			// title carries on to the left with a word that belongs to it.
			if ( $in_main ) {
				$left_str = trim( (string) substr( $main, 0, (int) strpos( $main, ' ' . $phrase . ' ' ) ) );
				$left     = explode( ' ', $left_str );
				$prev     = (string) end( $left );
				// Starting straight after the brand is the product name, not
				// half of it ("dive discover" after "acorn kids").
				if ( in_array( $left_str, $brands, true ) ) {
					$prev = '';
				}
				if ( '' !== $prev && ! self::is_stop( $prev ) && ! self::is_dateish( $prev ) && ! self::is_measure( $prev ) && (int) ( $df[ $prev ] ?? 0 ) <= 0.3 * max( 1, $docs ) ) {
					$score *= 0.5;
				}
			}
			$dates    = count( array_filter( $parts, array( __CLASS__, 'is_dateish' ) ) );
			$measures = count( array_filter( $parts, array( __CLASS__, 'is_measure' ) ) );
			$is_date  = $dates * 2 >= count( $parts );
			if ( $is_date ) {
				$score *= 0.25; // "27 july 2026" says when, not what.
			} elseif ( self::is_dateish( $parts[0] ) || self::is_dateish( (string) end( $parts ) ) ) {
				$score *= 0.5; // "2026 top headlines": a date hanging off one end.
			}
			if ( $measures * 2 >= count( $parts ) ) {
				$score *= 0.4; // "5kg bulk", "1000 sheets": sizes, not topics.
			}

			$score *= ( false !== strpos( $flags, 't' ) ) ? 2.2 : 1.0;
			$score *= ( false !== strpos( $flags, 's' ) ) ? 1.6 : 1.0;
			$score *= ( false !== strpos( $flags, 'h' ) ) ? 1.4 : 1.0;
			$score *= ( false !== strpos( $flags, 'i' ) ) ? 1.3 : 1.0;
			$score *= array(
				1 => 0.55,
				2 => 1.15,
				3 => 1.2,
				4 => 1.0,
				5 => 1.0,
			)[ min( 5, $len ) ];
			$score *= isset( $len_pref[ $len ] ) ? (float) $len_pref[ $len ] : 1.0;
			if ( isset( $taken[ $phrase ] ) ) {
				$score *= 0.35; // Another page already targets it — avoid two pages competing.
			}

			$confidence = 0.3
				+ ( false !== strpos( $flags, 't' ) ? 0.3 : 0 )
				+ ( false !== strpos( $flags, 's' ) ? 0.12 : 0 )
				+ ( false !== strpos( $flags, 'i' ) ? 0.1 : 0 )
				+ ( false !== strpos( $flags, 'h' ) ? 0.06 : 0 )
				+ min( 0.12, 0.04 * ( $count - 1 ) )
				- ( isset( $taken[ $phrase ] ) ? 0.35 : 0 )
				- ( 1 === $len ? 0.1 : 0 )
				- ( $is_date ? 0.3 : 0 )
				+ ( $in_main ? 0.05 : 0 );

			$out[] = array(
				'phrase'     => $phrase,
				'score'      => round( $score, 4 ),
				'confidence' => round( max( 0.05, min( 0.95, $confidence ) ), 2 ),
				'reason'     => self::keyphrase_reason( $flags, $count, $pages, $docs, isset( $taken[ $phrase ] ) ),
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);
		return $out;
	}

	/**
	 * Plain-English reason for a keyphrase pick.
	 *
	 * @param string $flags Where it appears.
	 * @param int    $count Times on the page.
	 * @param int    $pages Pages using it.
	 * @param int    $docs  Pages learned.
	 * @param bool   $taken Whether another page already targets it.
	 * @return string
	 */
	public static function keyphrase_reason( string $flags, int $count, int $pages, int $docs, bool $taken ): string {
		$where = array();
		if ( false !== strpos( $flags, 't' ) ) {
			$where[] = __( 'your title', 'dadsfam-seo' );
		}
		if ( false !== strpos( $flags, 's' ) ) {
			$where[] = __( 'the web address', 'dadsfam-seo' );
		}
		if ( false !== strpos( $flags, 'i' ) ) {
			$where[] = __( 'the opening paragraph', 'dadsfam-seo' );
		}
		if ( false !== strpos( $flags, 'h' ) ) {
			$where[] = __( 'a heading', 'dadsfam-seo' );
		}
		$parts = array();
		if ( $where ) {
			/* translators: %s: list of places on the page, e.g. "your title, the web address". */
			$parts[] = sprintf( __( 'It is in %s.', 'dadsfam-seo' ), implode( ', ', $where ) );
		}
		/* translators: %d: how many times the phrase appears on the page. */
		$parts[] = sprintf( _n( 'Used %d time on the page.', 'Used %d times on the page.', $count, 'dadsfam-seo' ), $count );
		if ( $pages <= 1 ) {
			$parts[] = __( 'No other page on your site is about it, so this page can own it.', 'dadsfam-seo' );
		} elseif ( $pages * 4 < $docs ) {
			/* translators: %d: number of pages that use the phrase. */
			$parts[] = sprintf( __( 'Only %d of your pages use it, so it stands out.', 'dadsfam-seo' ), $pages );
		}
		if ( $taken ) {
			$parts[] = __( 'Careful: another page already targets it.', 'dadsfam-seo' );
		}
		return implode( ' ', $parts );
	}

	/**
	 * Sentences of readable text, cleaned, in order.
	 *
	 * @param string $text Readable text with block breaks.
	 * @param int    $max  Stop after this many.
	 * @return string[]
	 */
	public static function sentences( string $text, int $max = 60 ): array {
		$out = array();
		foreach ( preg_split( '/\n\s*\n/u', $text ) as $block ) {
			$block = trim( (string) preg_replace( '/\s+/u', ' ', (string) $block ) );
			if ( '' === $block ) {
				continue;
			}
			foreach ( preg_split( '/(?<=[.!?])\s+/u', $block ) as $s ) {
				$s = trim( (string) $s );
				// A real sentence: closing punctuation and at least six words.
				if ( str_word_count( $s ) >= 6 && preg_match( '/[.!?]["\')\]]*$/u', $s ) ) {
					$out[] = $s;
					if ( count( $out ) >= $max ) {
						return $out;
					}
				}
			}
		}
		return $out;
	}

	/**
	 * Write a meta description from the page's own sentences.
	 *
	 * Never invents anything: it picks whole sentences from the opening of the
	 * page (or the excerpt the owner wrote), preferring ones that contain the
	 * focus keyword, and lands them in Google's 120–160 character window.
	 *
	 * Since 2.14.0 the choice between candidates also follows what real search
	 * results taught the Brain about this site: traits of descriptions that
	 * earned more clicks here (a number, two sentences, "you"…) score a little
	 * higher, traits of ones that cost clicks a little lower.
	 *
	 * @param WP_Post $post    The page.
	 * @param string  $keyword Focus keyword (lower case) or ''.
	 * @param array   $style   Learned weight per trait (see DFSEO_Brain_Results::features()).
	 * @return array{text:string,confidence:float}|null
	 */
	public static function write_description( WP_Post $post, string $keyword = '', array $style = array() ): ?array {
		$source = '' !== trim( (string) $post->post_excerpt ) ? (string) $post->post_excerpt : (string) $post->post_content;
		$sents  = self::sentences( self::readable( $source ), 12 );
		if ( ! $sents ) {
			return null;
		}
		$len = static function ( string $s ): int {
			return function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s );
		};
		$has = static function ( string $s ) use ( $keyword ): bool {
			return '' !== $keyword && false !== strpos( DFSEO_Analysis::normalise_text( $s ), $keyword );
		};

		// Candidates: each sentence alone, and each pair of neighbours.
		$cands = array();
		$count = count( $sents );
		for ( $i = 0; $i < $count; $i++ ) {
			$cands[] = array( $sents[ $i ], $i );
			if ( $i + 1 < $count ) {
				$cands[] = array( $sents[ $i ] . ' ' . $sents[ $i + 1 ], $i );
			}
		}
		$best = null;
		foreach ( $cands as $c ) {
			$l = $len( $c[0] );
			if ( $l < 70 || $l > 160 ) {
				continue;
			}
			$fit   = ( $l >= 120 ) ? 1.0 : 0.55 + ( $l - 70 ) / 110;
			$score = $fit + ( $has( $c[0] ) ? 0.6 : 0 ) - 0.06 * $c[1];
			if ( $style && class_exists( 'DFSEO_Brain_Results' ) ) {
				foreach ( DFSEO_Brain_Results::features( $c[0], $keyword, 0 === $c[1] ) as $trait ) {
					$score += (float) ( $style[ $trait ] ?? 0 );
				}
			}
			if ( null === $best || $score > $best[1] ) {
				$best = array( $c[0], $score, $l );
			}
		}
		if ( null !== $best ) {
			return array(
				'text'       => $best[0],
				'confidence' => $best[2] >= 120 ? ( $has( $best[0] ) || '' === $keyword ? 0.9 : 0.8 ) : 0.65,
			);
		}

		// Nothing fits whole: trim the best opening sentence at a word boundary.
		$first = $sents[0];
		foreach ( $sents as $s ) {
			if ( $has( $s ) ) {
				$first = $s;
				break;
			}
		}
		if ( $len( $first ) < 70 ) {
			return null;
		}
		$cut = function_exists( 'mb_substr' ) ? mb_substr( $first, 0, 156 ) : substr( $first, 0, 156 );
		$cut = preg_replace( '/\s+\S*$/u', '', (string) $cut );
		$cut = rtrim( (string) $cut, " ,;:-\u{2013}\u{2014}" ) . "\u{2026}";
		return array(
			'text'       => $cut,
			'confidence' => 0.6,
		);
	}

	/**
	 * Key takeaways: the page's most informative sentences, in page order.
	 *
	 * Each sentence is scored by how much of the page's distinctive vocabulary
	 * it carries (learned rarity across the site), with a small lead bonus and
	 * a penalty for very long sentences — a classic extractive summary.
	 *
	 * @param WP_Post $post The page.
	 * @param array   $df   Learned document frequencies.
	 * @param int     $docs Pages learned.
	 * @param int     $n    How many sentences.
	 * @return string[]
	 */
	public static function summarise( WP_Post $post, array $df, int $docs, int $n = 3 ): array {
		$sents = self::sentences( self::readable( (string) $post->post_content ), 80 );
		if ( count( $sents ) <= $n ) {
			return $sents;
		}
		$tf = array();
		foreach ( $sents as $s ) {
			foreach ( self::words( DFSEO_Analysis::normalise_text( $s ) ) as $w ) {
				if ( ! self::is_stop( $w ) ) {
					$tf[ $w ] = ( $tf[ $w ] ?? 0 ) + 1;
				}
			}
		}
		$docs   = max( 1, $docs );
		$scored = array();
		foreach ( $sents as $i => $s ) {
			$words = array_filter(
				self::words( DFSEO_Analysis::normalise_text( $s ) ),
				static function ( $w ) {
					return ! DFSEO_Brain_Text::is_stop( $w );
				}
			);
			if ( ! $words ) {
				continue;
			}
			$sum = 0.0;
			foreach ( array_unique( $words ) as $w ) {
				$sum += ( 1 + log( $tf[ $w ] ) ) * ( log( ( $docs + 1 ) / ( (int) ( $df[ $w ] ?? 1 ) + 1 ) ) + 1 );
			}
			$length_fit   = str_word_count( $s ) > 32 ? 0.7 : 1.0;
			$scored[ $i ] = ( $sum / sqrt( count( $words ) ) ) * $length_fit * ( 1 + 0.15 / ( 1 + $i ) );
		}
		arsort( $scored );
		$pick = array_slice( array_keys( $scored ), 0, $n );
		sort( $pick );
		$out = array();
		foreach ( $pick as $i ) {
			$out[] = $sents[ $i ];
		}
		return $out;
	}

	/**
	 * Question-style headings worth adding (AEO/GEO): answer engines quote a
	 * question heading followed by a direct answer more than anything else.
	 *
	 * @param array  $phrases Top phrases for the page, best first.
	 * @param string $content Page HTML, to skip questions it already asks.
	 * @return string[]
	 */
	public static function question_ideas( array $phrases, string $content ): array {
		$existing = DFSEO_Analysis::normalise_text( wp_strip_all_tags( $content ) );
		$ideas    = array();
		foreach ( array_slice( $phrases, 0, 4 ) as $phrase ) {
			$phrase = (string) $phrase;
			if ( '' === $phrase || false !== strpos( $existing, 'what is ' . $phrase ) ) {
				continue;
			}
			$label = ucfirst( $phrase );
			/* translators: %s: a topic phrase from the page. */
			$ideas[] = sprintf( __( 'What is %s?', 'dadsfam-seo' ), $label );
			/* translators: %s: a topic phrase from the page. */
			$ideas[] = sprintf( __( 'How does %s work?', 'dadsfam-seo' ), $phrase );
			if ( count( $ideas ) >= 4 ) {
				break;
			}
		}
		return array_slice( $ideas, 0, 4 );
	}

	/**
	 * Alt text for a picture, and where it came from.
	 *
	 * - Its caption, when you wrote one (without a photo credit).
	 * - A product's photo, or a page's featured image: the page's own name
	 *   ("2 Ply Kitchen Towel — Single & Bulk"), with the site name taken off
	 *   the end. That is the standard for product and featured images, and it
	 *   can never carry a typo or a camera code.
	 * - A picture inside the text: its file name, but only when every word of
	 *   it also appears on the page — "dadsfam-backups-google-drive.jpg" on a
	 *   page about Google Drive backups passes, "toilet-bowel-cleaner.jpg" or
	 *   "5ea0-4eea-ba80.jpg" does not. Otherwise the page title is offered
	 *   with low confidence, so Autopilot leaves it for you.
	 *
	 * @param int    $attachment_id Image attachment.
	 * @param string $page_title    Title of the page it appears on.
	 * @param string $context       product | featured | content.
	 * @param array  $vocab         Stems of every word on the page (for content images).
	 * @return array{text:string,confidence:float,from:string}|null
	 */
	public static function alt_for_image( int $attachment_id, string $page_title = '', string $context = 'content', array $vocab = array() ): ?array {
		$att = get_post( $attachment_id );
		if ( ! $att instanceof WP_Post ) {
			return null;
		}
		// A photo credit ("Photo: Jane Doe on Unsplash") says who took it, not
		// what it shows (2.17.1).
		$caption = self::strip_credit( (string) $att->post_excerpt );
		if ( '' !== $caption && str_word_count( $caption ) >= 2 ) {
			return array(
				'text'       => self::clip( $caption, 125 ),
				'confidence' => 0.85,
				'from'       => 'caption',
			);
		}
		$title = self::clean_title( $page_title );
		if ( '' !== $title && ( 'product' === $context || 'featured' === $context ) ) {
			// A one-word page name ("Shop", "Home") says nothing about the
			// picture: offered for you to check, never applied on its own.
			$one_word = 'featured' === $context && str_word_count( $title ) < 2;
			return array(
				'text'       => self::clip( $title, 125 ),
				'confidence' => $one_word ? 0.55 : ( 'product' === $context ? 0.88 : 0.78 ),
				'from'       => $context,
			);
		}

		$file  = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
		$base  = '' !== $file ? pathinfo( $file, PATHINFO_FILENAME ) : '';
		$own   = trim( (string) $att->post_title );
		$raw   = ( '' !== $own && strtolower( $own ) !== strtolower( $base ) ) ? $own : $base;
		$raw   = (string) preg_replace( '/-?\d{2,5}x\d{2,5}$/', '', $raw );
		// A full stop between two digits is a version ("WordPress-7.1.2-…"),
		// kept (2.17.1); anywhere else it parts words.
		$raw   = (string) preg_replace( '/[_\-+]+|(?<!\d)\.+|\.+(?!\d)/', ' ', $raw );
		$noise = array_flip( self::FILENAME_NOISE );
		$keep  = array();
		foreach ( preg_split( '/\s+/', strtolower( $raw ) ) as $w ) {
			if ( '' === $w || isset( $noise[ $w ] ) || preg_match( '/^\d+$/', $w ) || preg_match( '/^(img|dsc|dscn|pxl|vid|screenshot)\d*$/', $w ) || preg_match( '/^[a-f0-9]{8,}$/', $w ) ) {
				continue;
			}
			$keep[] = $w;
		}
		$meaningful = array_filter(
			$keep,
			static function ( $w ) {
				return strlen( $w ) >= 3 && ! DFSEO_Brain_Text::is_stop( $w ) && preg_match( '/[a-z]/', $w );
			}
		);
		if ( count( $meaningful ) >= 2 && $vocab ) {
			$on_page = true;
			foreach ( $meaningful as $w ) {
				if ( ! isset( $vocab[ self::stem( $w ) ] ) ) {
					$on_page = false;
					break;
				}
			}
			if ( $on_page ) {
				return array(
					'text'       => self::clip( ucfirst( implode( ' ', $keep ) ), 125 ),
					'confidence' => 0.74,
					'from'       => 'file',
				);
			}
		}
		if ( '' !== $title ) {
			return array(
				'text'       => self::clip( $title, 125 ),
				'confidence' => 0.55,
				'from'       => 'title',
			);
		}
		return null;
	}

	/**
	 * What a picture's own name says it shows (2.17.1): its title in the
	 * media library, else its file name, with camera codes, stock-site
	 * names, dates, sizes, copy numbers and "image of" taken out and version
	 * numbers ("7.1.2") kept. "Opus-5.5-for-WordPress-code-on-a-laptop-
	 * screen.jpg" is "Opus 5.5 for WordPress code on a laptop screen".
	 *
	 * 'phrase' says whether it reads as a description: words joined the way
	 * people describe a picture ("padlock beside a laptop", "two monitors
	 * showing code", "WordPress plugin news - DadsFam blog desk"), not a run
	 * of keywords ("best running shoes buy online cheap"). 'cased' says the
	 * name was typed with its own capitals, so they are kept.
	 *
	 * @param int $attachment_id Image attachment.
	 * @return array{text:string,phrase:bool,stuffed:bool,cased:bool,words:string[]}|null Null when fewer than two real words are left.
	 */
	public static function picture_name( int $attachment_id ): ?array {
		$att = get_post( $attachment_id );
		if ( ! $att instanceof WP_Post ) {
			return null;
		}
		$file = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
		$raw  = trim( html_entity_decode( wp_strip_all_tags( (string) $att->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( '' === $raw ) {
			$raw = '' !== $file ? (string) pathinfo( $file, PATHINFO_FILENAME ) : '';
		}
		$raw = (string) preg_replace( '/\.(?:jpe?g|png|webp|gif|avif|svg|heic|tiff?|bmp)$/i', '', $raw );
		// Emoji: a screen reader says "party popper" (2.17.1).
		$raw = (string) preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{20E3}]/u', ' ', $raw );
		// Who took it says nothing about what it shows: "Our team, taken by
		// Jane Doe", "Table Mountain - Photo: Jaco Pretorius" (2.17.1).
		$raw = self::strip_credit( (string) preg_replace( '/,?\s+(?:taken|shot|photographed|captured|photo(?:graph)?|image|picture)\s+by\s+.+$/iu', '', $raw ) );
		// Clock times and dates, as screenshots and phones name pictures
		// ("at 10.00.00", "2 p.m."); sizes; a picture's place in a set ("1 of
		// 4"); copy numbers in brackets.
		$raw = (string) preg_replace( '/(?:\bat\s+)?\b\d{1,2}(?:[.:]\d{2})?\s*[ap]\.?\s?m\b\.?|(?:\bat\s+\d{1,2}[.:]\d{2}(?:[.:]\d{2})?|\b\d{1,2}[.:]\d{2}[.:]\d{2})|\b\d{4}[-_.]\d{1,2}[-_.]\d{1,2}\b|(?<!\d)\d{8}(?:[-_]\d{4,6})?(?!\d)|\b\d{2,5}x\d{2,5}\b|@\dx\b|\b\d+[-_\s]*(?:of|\/)[-_\s]*\d+\b|[()\[\]{}]/iu', ' ', $raw );
		// What the picture is about, then what it shows: "Opus 5.5 for
		// WordPress - developer working late at night".
		$raw    = (string) preg_replace( '/\s+[-\x{2013}\x{2014}|]+\s+|:\s+/u', " \u{2013} ", $raw );
		$spaced = (bool) preg_match( '/\p{L}\s+\p{L}/u', $raw );
		// A file name's hyphens part its words; a typed name's hyphens are
		// part of them ("self-learning anti-spam plugin").
		$raw    = (string) preg_replace( $spaced ? '/[_+]+/u' : '/[_+\-]+/u', ' ', $raw );
		$raw    = (string) preg_replace( '/(?<!\d)\.+|\.+(?!\d)/u', ' ', $raw );
		$always = array_flip( array( 'jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg', 'heic', 'unsplash', 'pexels', 'pixabay', 'shutterstock', 'istock', 'istockphoto', 'adobestock', 'gettyimages', 'getty', 'freepik', 'canva', 'dreamstime', 'depositphotos', '123rf', 'envato', 'rawpixel', 'vecteezy', 'whatsapp', 'screenshot', 'screenshots', 'untitled', 'dsc', 'dscn', 'dcim', 'pxl', 'img', 'mvimg', 'vid' ) );
		$head   = array_flip( array( 'image', 'images', 'photo', 'photos', 'pic', 'pics', 'picture', 'pictures', 'copy', 'of', 'hero', 'banner', 'header', 'featured', 'bg', 'background', "\u{2013}" ) );
		$tail   = array_flip( array( 'copy', 'final', 'edited', 'edit', 'scaled', 'cropped', 'rotated', 'min', 'large', 'small', 'medium', 'thumb', 'thumbnail', 'web', 'hd', '4k', 'hq', 'hires', 'image', 'photo', 'pic', 'picture', 'design', 'hero', 'banner', 'header', 'featured', 'bg', 'background', "\u{2013}" ) );
		// A stock photo's file name is the photographer's name and a code
		// ("christopher-gower-m_HRfLhgABo-unsplash"): a credit, not what it
		// shows. Only names that are nothing but a stock library ("Burst of
		// colour" is a picture of colour).
		if ( preg_match( '/(?:^|[\s_-])(?:unsplash|pexels|pixabay|shutterstock|getty(?:images)?|istock(?:photo)?|adobe[\s_-]?stock|depositphotos|dreamstime|freepik|123rf|rawpixel|vecteezy|stocksy|envato|alamy|bigstock(?:photo)?|fotolia|pond5|storyblocks|pikwizard|stockvault|picjumbo|gratisography|kaboompics|wocintech)(?:$|[\s_-])/iu', $raw ) ) {
			return null;
		}
		$tokens = array();
		$prev   = '';
		foreach ( preg_split( '/\s+/u', trim( $raw ) ) as $t ) {
			$l    = function_exists( 'mb_strtolower' ) ? mb_strtolower( $t, 'UTF-8' ) : strtolower( $t );
			$was  = $prev;
			$prev = $l;
			if ( 'design' === $l && in_array( $was, array( 'canva', 'untitled' ), true ) ) {
				continue;
			}
			// Camera codes and hashes: "IMG_1234", "5ea0", "e1700000000000",
			// "HRfLhgABo" (a name keeps its few capitals: "WooCommerce").
			if ( '' === $t || isset( $always[ $l ] ) || preg_match( '/^(?:img|dsc|dscn|pxl|vid|mvimg)\d+$/', $l ) || ( preg_match( '/\d/', $l ) && preg_match( '/[a-z]/', $l ) && preg_match( '/^[a-f0-9]{4,}$/', $l ) ) || preg_match( '/^[a-z]?\d{6,}$/', $l ) || preg_match_all( '/\p{Lu}\p{Ll}|\p{Ll}\p{Lu}/u', $t ) >= 4 ) {
				continue;
			}
			$tokens[] = $t;
		}
		// "Screen shot" is a screenshot, "laptop screen" is a screen.
		$clean = array();
		foreach ( $tokens as $t ) {
			if ( $clean && 'screen' === strtolower( (string) end( $clean ) ) && in_array( strtolower( $t ), array( 'shot', 'shots', 'grab', 'capture' ), true ) ) {
				array_pop( $clean );
				continue;
			}
			$clean[] = $t;
		}
		$tokens = $clean;
		// Copy numbers, sizes and "image of" at the ends: "dads fam main logo
		// 2 - Copy" is "dads fam main logo". And the "cropped" WordPress puts
		// in front of a logo, site icon or header cropped in the Customizer,
		// once for each crop: "cropped-cropped-dads-fam-main-logo-2"
		// (2.17.3). Not a cropped hoodie.
		$crop    = '' !== (string) get_post_meta( $attachment_id, '_wp_attachment_context', true )
			|| in_array( $attachment_id, array( (int) get_theme_mod( 'custom_logo' ), (int) get_option( 'site_icon' ) ), true )
			|| (bool) preg_match( '/^cropped[-_\s]+cropped[-_\s]/i', $raw );
		$changed = true;
		while ( $changed && $tokens ) {
			$changed = false;
			$last    = strtolower( (string) end( $tokens ) );
			if ( isset( $tail[ $last ] ) || ctype_digit( $last ) || preg_match( '/^v\d+$/', $last ) ) {
				array_pop( $tokens );
				$changed = true;
			}
			$first = strtolower( (string) ( $tokens[0] ?? '' ) );
			if ( $tokens && ( isset( $head[ $first ] ) || ( $crop && 'cropped' === $first ) || preg_match( '/^v\d+$/', $first ) ) ) {
				array_shift( $tokens );
				$changed = true;
			}
		}
		// Nor a small word left hanging at the end ("… office for the").
		while ( $tokens && preg_match( '/^(?:a|an|the|of|and|or|for|with|in|on|at|to|by|from|your|our|its|&|\x{2013})$/iu', (string) end( $tokens ) ) ) {
			array_pop( $tokens );
		}
		// Which of your logo files it is ("main", "transparent", "footer")
		// means nothing to someone who cannot see it: "DadsFam main logo" is
		// the DadsFam logo (2.17.3). Never a word that ends a name ("New
		// Balance", "Westridge Primary", "T-Mobile", "Construction Site").
		$which = array_flip( array( 'main', 'default', 'alt', 'alternate', 'alternative', 'transparent', 'horizontal', 'vertical', 'stacked', 'retina', 'header', 'footer' ) );
		for ( $i = 1, $nt = count( $tokens ); $i < $nt; $i++ ) {
			if ( in_array( strtolower( (string) $tokens[ $i ] ), array( 'logo', 'logos' ), true ) ) {
				while ( $i > 0 && isset( $which[ strtolower( (string) $tokens[ $i - 1 ] ) ] ) ) {
					array_splice( $tokens, $i - 1, 1 );
					--$i;
					--$nt;
				}
				// And after it, when nothing else follows: "DadsFam logo
				// transparent".
				$after = array_map( 'strtolower', array_slice( $tokens, $i + 1 ) );
				if ( $after && ! array_diff( $after, array_keys( $which ) ) ) {
					$tokens = array_slice( $tokens, 0, $i + 1 );
					$nt     = $i + 1;
				}
			}
		}
		$words = array();
		foreach ( $tokens as $t ) {
			$l = strtolower( $t );
			if ( preg_match( '/\p{L}.*\p{L}.*\p{L}/u', $l ) && ! self::is_stop( $l ) ) {
				$words[] = $l;
			}
		}
		// Only words for a part of any page ("home page", "main banner"):
		// nothing about the picture.
		$generic = array( 'home', 'homepage', 'page', 'main', 'site', 'website', 'section', 'footer', 'top', 'bottom', 'left', 'right', 'default', 'placeholder', 'sample', 'test', 'temp', 'logo' );
		if ( count( $words ) < 2 || ! array_diff( $words, $generic ) || ( count( array_diff( $words, $generic ) ) < 2 && ! in_array( 'logo', $words, true ) ) ) {
			return null;
		}
		// Keywords piled up for search engines ("SEO SEO WordPress plugin best
		// SEO", "best running shoes buy online cheap"): never a description.
		// Or a pair of words said twice in small letters ("cheap flights Cape
		// Town cheap flights Johannesburg"); a name said again as what it is
		// ("DadsFam Store Credit – … store credit plugin") is not.
		$pairs = array();
		$named = array();
		$plain = array();
		foreach ( $tokens as $t ) {
			if ( preg_match( '/\p{L}{3}/u', $t ) && ! self::is_stop( strtolower( $t ) ) ) {
				$plain[] = $t;
			}
		}
		$np = count( $plain );
		for ( $i = 0; $i + 1 < $np; $i++ ) {
			$k           = self::stem( strtolower( $plain[ $i ] ) ) . ' ' . self::stem( strtolower( $plain[ $i + 1 ] ) );
			$pairs[ $k ] = ( $pairs[ $k ] ?? 0 ) + 1;
			if ( preg_match( '/^\p{Lu}/u', $plain[ $i ] ) && preg_match( '/^\p{Lu}/u', $plain[ $i + 1 ] ) && $i > 0 ) {
				$named[ $k ] = true;
			}
		}
		$twice = false;
		foreach ( $pairs as $k => $n ) {
			$twice = $twice || ( $n >= 2 && ! isset( $named[ $k ] ) );
		}
		$most    = $words ? max( array_count_values( $words ) ) : 0;
		$sales   = count( array_intersect( $words, array( 'best', 'cheap', 'cheapest', 'affordable', 'buy', 'top', 'discount', 'deals', 'sale' ) ) );
		$stuffed = $twice || $most >= 3 || ( $most >= 2 && $sales >= 1 ) || count( array_intersect( $words, array( 'best', 'cheap', 'cheapest', 'buy', 'top', 'discount', 'deals', 'sale', 'online', 'free', 'affordable' ) ) ) >= 3;
		$link   = array_flip( array( 'of', 'on', 'in', 'at', 'with', 'by', 'for', 'and', 'beside', 'behind', 'under', 'over', 'near', 'next', 'from', 'into', 'onto', 'inside', 'outside', 'above', 'below', 'between', 'through', 'during', 'while', 'without', 'against', 'across', 'around', 'showing', 'holding', 'using', 'working', 'sitting', 'standing', 'wearing', 'looking', 'reading', 'writing', 'typing', 'playing', 'walking', 'smiling', 'pointing', 'displaying', 'featuring' ) );
		// One word said twice with other words between and nothing joining
		// them ("Durban plumbers emergency plumbers Umhlanga"): keywords in a
		// row. Not "Cape Town to Cape Point", "side by side" or "New York New
		// York" (2.17.1).
		$joins = $link + array_flip( array( 'to', 'or', 'vs', 'versus', 'than', 'then', 'after', 'before', 'upon', '&', "\u{2013}" ) );
		$upper = ! preg_match( '/(?:^|\s)\p{Ll}\p{L}{3}/u', implode( ' ', $plain ) );
		$seen  = array();
		$nt    = count( $tokens );
		for ( $i = 0; $i < $nt && ! $stuffed; $i++ ) {
			$low = strtolower( $tokens[ $i ] );
			if ( ! preg_match( '/^\p{L}{4,}$/u', $low ) || self::is_stop( $low ) || ( ! $upper && preg_match( '/^\p{Lu}/u', $tokens[ $i ] ) ) ) {
				continue;
			}
			$st = self::stem( $low );
			if ( isset( $seen[ $st ] ) ) {
				$j       = $seen[ $st ];
				$between = array_map( 'strtolower', array_slice( $tokens, $j + 1, $i - $j - 1 ) );
				$same    = ( isset( $tokens[ $i + 1 ] ) && strtolower( $tokens[ $i + 1 ] ) === strtolower( $tokens[ $j + 1 ] ) ) || ( $j > 0 && strtolower( $tokens[ $i - 1 ] ) === strtolower( $tokens[ $j - 1 ] ) );
				$stuffed = $between && ! array_intersect_key( array_flip( $between ), $joins ) && ! $same;
			}
			$seen[ $st ] = $i;
		}
		$phrase = false;
		$n      = count( $tokens );
		$dash   = array_search( "\u{2013}", $tokens, true );
		for ( $i = 1; $i < $n - 1; $i++ ) {
			if ( isset( $link[ strtolower( $tokens[ $i ] ) ] ) && "\u{2013}" !== $tokens[ $i - 1 ] && "\u{2013}" !== $tokens[ $i + 1 ] ) {
				$phrase = true;
				break;
			}
		}
		// Or what it is about, a dash, and two or more words for what it shows.
		if ( false !== $dash && $dash >= 2 && $n - $dash - 1 >= 2 ) {
			$phrase = true;
		}
		$text = trim( (string) preg_replace( '/\s+/u', ' ', implode( ' ', $tokens ) ) );
		$text = self::clip( $text, 125 );
		while ( preg_match( '/\s(?:a|an|the|of|and|or|for|with|in|on|at|to|by|from|your|our|its|&|\x{2013})$/iu', $text ) ) {
			$text = trim( (string) preg_replace( '/\s+\S+$/u', '', $text ) );
		}
		return array(
			'text'    => $text,
			'phrase'  => $phrase && ! $stuffed,
			'stuffed' => $stuffed,
			// Typed with its own capitals ("Opus 5.5 for WordPress"), not all
			// one case like a file name.
			'cased'  => $spaced && (bool) preg_match( '/\p{Lu}/u', $text ) && (bool) preg_match( '/\p{Ll}/u', $text ),
			'words'  => $words,
		);
	}

	/**
	 * A page title without the site name tacked on the end ("Kitchen Combo 1
	 * - DadsFam" becomes "Kitchen Combo 1"), entities decoded.
	 *
	 * @param string $title Page title.
	 * @return string
	 */
	public static function clean_title( string $title ): string {
		$t      = trim( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$site   = trim( html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$brands = array_filter( array_unique( array( $site, str_replace( ' ', '', $site ), (string) strtok( $site, ' ' ) ) ) );
		foreach ( $brands as $brand ) {
			if ( strlen( $brand ) < 3 ) {
				continue;
			}
			$t = (string) preg_replace( '/\s*[|:\-\x{2013}\x{2014}]\s*' . preg_quote( $brand, '/' ) . '\s*$/iu', '', $t );
		}
		return trim( (string) preg_replace( '/\s+/u', ' ', $t ) );
	}

	/**
	 * A phrase written the way the page itself writes it, for a title.
	 *
	 * Keywords are stored in lower case. A title needs "WordPress Backups in
	 * South Africa", with the brand's inner capital and a small "in": each word takes
	 * the capitalised form the page's own text uses most (so brand names keep
	 * their inner capitals), small joining words stay lower case, and the
	 * first word always starts with a capital.
	 *
	 * @since 2.13.0
	 *
	 * @param string $phrase Lower-case phrase.
	 * @param string $text   The page's text (plain or HTML).
	 * @return string
	 */
	public static function title_case_from( string $phrase, string $text ): string {
		$small = array( 'a', 'an', 'and', 'as', 'at', 'by', 'for', 'from', 'in', 'into', 'of', 'on', 'or', 'the', 'to', 'with', 'vs', 'via' );
		$text  = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$out   = array();
		foreach ( preg_split( '/\s+/u', trim( $phrase ) ) as $i => $word ) {
			if ( '' === $word ) {
				continue;
			}
			$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $word, 'UTF-8' ) : strtolower( $word );
			if ( $i > 0 && in_array( $lower, $small, true ) ) {
				$out[] = $lower;
				continue;
			}
			// The page's own capitalised spellings of this word, most used first.
			$forms = array();
			if ( preg_match_all( '/(?<![\p{L}\p{N}])(' . preg_quote( $word, '/' ) . ')(?![\p{L}\p{N}])/iu', $text, $m ) ) {
				foreach ( $m[1] as $form ) {
					if ( $form !== $lower ) {
						$forms[ $form ] = ( $forms[ $form ] ?? 0 ) + 1;
					}
				}
			}
			if ( $forms ) {
				arsort( $forms );
				$best = (string) array_key_first( $forms );
				// All capitals only for a real acronym (SEO, SSL, DMARC): one the
				// text also writes in capitals inside an ordinary line, not a
				// word only a SHOUTED heading has.
				if ( strlen( $best ) > 4 && strtoupper( $best ) === $best && ( strlen( $best ) > 6 || ! preg_match( '/^(?=[^\n]*\p{Ll})[^\n]*(?<![\p{L}\p{N}])' . preg_quote( $best, '/' ) . '(?![\p{L}\p{N}])/mu', $text ) ) ) {
					$best = ucfirst( $lower );
				}
				$out[] = $best;
				continue;
			}
			$out[] = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $lower, 0, 1 ), 'UTF-8' ) . mb_substr( $lower, 1 ) : ucfirst( $lower );
		}
		return implode( ' ', $out );
	}

	/**
	 * Light stemming so "settings" matches "setting" and "towels" "towel".
	 * Words ending in -ss, -us or -is keep their s ("business", "status").
	 *
	 * @param string $w Lower-case word.
	 * @return string
	 */
	public static function stem( string $w ): string {
		$w = strtolower( $w );
		if ( strlen( $w ) > 3 && 's' === substr( $w, -1 ) && ! in_array( substr( $w, -2 ), array( 'ss', 'us', 'is' ), true ) ) {
			return substr( $w, 0, -1 );
		}
		return $w;
	}

	/**
	 * A set of stems for a list of words.
	 *
	 * @param string[] $words Words.
	 * @return array<string,bool>
	 */
	public static function stems( array $words ): array {
		$out = array();
		foreach ( $words as $w ) {
			$out[ self::stem( (string) $w ) ] = true;
		}
		return $out;
	}

	/** Stock photo libraries, named in photo credits. */
	const STOCK = 'unsplash|pexels|pixabay|shutterstock|getty(?:\s+images)?|istock(?:photo)?|adobe\s+stock|depositphotos|dreamstime|freepik|canva|alamy|123rf|wikimedia(?:\s+commons)?|flickr|stocksy|envato(?:\s+elements)?|vecteezy|rawpixel|burst|pikwizard|stockvault|reshot|picjumbo|gratisography|kaboompics|storyblocks|bigstock(?:photo)?|fotolia|pond5|nappy|wocintech';

	/**
	 * A caption without its photo credit: "A developer at work. Photo:
	 * Christopher Gower on Unsplash" is "A developer at work"; "Photo by
	 * Jane Doe on Pexels", "Image: Freepik" and "© 2024 Getty Images" are
	 * credits only, so ''. A credit names who took the picture, not what it
	 * shows, so it is never alt text (2.17.1).
	 *
	 * @param string $caption Caption.
	 * @return string
	 */
	public static function strip_credit( string $caption ): string {
		$c     = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $caption ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		$stock = self::STOCK;
		$label = '(?:photo(?:graph)?s?|images?|pictures?|pics?|img|credits?|sources?|courtesy|illustrations?|graphics?|header\s+image|featured\s+image|cover\s+image)';
		$lead  = '(?:^|(?<=[.;!?|\x{2013}\x{2014}])\s*|\s*[(\[]\s*|\s+[\x{2013}\x{2014}-]\s+)';
		$name  = '(?-i:\p{Lu}[\p{L}\'\x{2019}.&-]*(?:,?\s+(?:(?:van|de|der|den|du|von|la|le|da|di|of|and|&)\s+)?\p{Lu}[\p{L}\'\x{2019}.&-]*){0,4})';
		$rules = array(
			// A credit label with a stock photo site after it, such as Photo by Jane Doe via Pexels.
			'/' . $lead . $label . '\s*(?:(?:by|from|via|courtesy\s+of|credit)\b\s*[:\x{2013}\x{2014}-]?|[:\x{2013}\x{2014}-])\s*[^.;|()\[\]]*?\b(?:' . $stock . ')\b[^.;|()\[\]]*[)\]]?\.?/iu',
			// A credit label followed by by, courtesy of or credit, at the end of the caption.
			'/' . $lead . $label . '\s*(?:by|courtesy\s+of|credit)\b\s*:?\s*[^.;|()\[\]]+[)\]]?\.?\s*$/iu',
			// A credit label and then a name at the end of the caption, such as Photo: Jane Doe.
			// Only a name: a description after the label stays.
			'/' . $lead . $label . '\s*(?:from\b|[:\x{2013}\x{2014}-])\s*' . $name . '\s*[)\]]?\.?\s*$/iu',
			// Credit or source with a colon at the end of the caption, such as Photo credit: Jane.
			'/' . $lead . '(?:(?:photo|image|picture)\s+)?(?:credits?|sources?)\s*:\s*[^.;|()\[\]]+[)\]]?\.?\s*$/iu',
			// A credit after the description, such as Cape Town, photo by Jane Doe.
			'/,?\s+(?:photo(?:graph)?|image|picture)s?\s+(?:by|courtesy\s+of)\s+[^.;|()\[\]]+[)\]]?\.?\s*$/iu',
			// Courtesy of, shot by, taken by or photographed by someone.
			'/(?:^|(?<=[.;!?|])\s*|\s*[(\[]\s*)(?:courtesy\s+of|shot\s+by|taken\s+by|photographed\s+by)\s+[^.;|()\[\]]+[)\]]?\.?\s*$/iu',
			// A stock photo site on its own, or after via, on or from.
			'/(?:\s*[(\[]\s*|\s*\b)(?:via|on|from)\s+(?:' . $stock . ')\b[)\]]?\.?/iu',
			// A stock library's name alone, or with who took it ("Getty Images
			// / Jane Doe"); never a caption that only starts with the word
			// ("Burst of colour at the office").
			'/^\s*(?:' . $stock . ')\b(?:\s*(?:\/|\||:|\x{2013}|\x{2014}|-|by|via)\s*\p{Lu}[^.;|]*)?\.?\s*$/iu',
			// A copyright line, with the copyright sign or the word copyright.
			'/\s*[(\[]?\s*(?:\x{00A9}|\(c\)|copyright\b)[^.;|()\[\]]*[)\]]?\.?/iu',
		);
		foreach ( $rules as $re ) {
			$c = (string) preg_replace( $re, '', $c );
		}
		$c = (string) preg_replace( '/^[\s.,;:|\x{2013}\x{2014}-]+|[\s,;:|\x{2013}\x{2014}-]+$/u', '', $c );
		return trim( (string) preg_replace( '/\s+/u', ' ', $c ) );
	}

	/**
	 * Cut text to a length at a word boundary.
	 *
	 * @param string $text Text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	public static function clip( string $text, int $max ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
		if ( $len <= $max ) {
			return $text;
		}
		$cut = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
		return trim( (string) preg_replace( '/\s+\S*$/u', '', (string) $cut ) );
	}

	/**
	 * How alike two pages are, from their fingerprints (0–1, weighted Jaccard).
	 *
	 * @param array $a Fingerprint phrases.
	 * @param array $b Fingerprint phrases.
	 * @return float
	 */
	public static function similarity( array $a, array $b ): float {
		if ( ! $a || ! $b ) {
			return 0.0;
		}
		$min = 0.0;
		$max = 0.0;
		foreach ( array_unique( array_merge( array_keys( $a ), array_keys( $b ) ) ) as $k ) {
			$x    = isset( $a[ $k ] ) ? (float) $a[ $k ][0] : 0.0;
			$y    = isset( $b[ $k ] ) ? (float) $b[ $k ][0] : 0.0;
			$min += min( $x, $y );
			$max += max( $x, $y );
		}
		return $max > 0 ? $min / $max : 0.0;
	}
}
