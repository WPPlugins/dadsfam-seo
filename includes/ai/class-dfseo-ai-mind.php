<?php
/**
 * DadsFam AI — the Mind: what this site knows, as a map of ideas.
 *
 * Built from what the SEO Brain has already read of every page (no page is
 * loaded twice), it learns:
 *
 *  - CONCEPTS: the ideas the site writes about ("WordPress backups", "web
 *    hosting"), each one stemmed so "backup" and "backups" are one idea, with
 *    how many pages carry it and whether a title, address or heading shows it.
 *  - RELATED IDEAS: which concepts go together, from how often they share a
 *    page compared with chance (normalised pointwise mutual information).
 *  - SIMILAR PAGES: tf-idf concept vectors per page, compared by cosine.
 *  - TOPICS: groups of pages about one thing, found by label propagation on
 *    the similarity graph; each with a pillar page (the one the rest should
 *    point to) and the pages that do not link to it yet.
 *
 * Everything is learned and kept on this server. Rebuilt in the background
 * every few hours, or sooner when many pages were added or removed.
 *
 * @package DadsFam_SEO
 * @since   2.17.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The site's own knowledge graph.
 */
final class DFSEO_AI_Mind {

	/** Stored parts (never autoloaded). Page vectors are kept in parts of CHUNK pages. */
	const OPT          = 'dfseo_ai_mind';
	const OPT_CONCEPTS = 'dfseo_ai_mind_concepts';
	const OPT_RELATED  = 'dfseo_ai_mind_related';
	const OPT_PAGES    = 'dfseo_ai_mind_pages';
	const CHUNK        = 400;

	/** Format of what is stored; a change rebuilds it. */
	const VERSION = 3;

	/** Features kept per page, in the whole map, related per idea, similar pages per page. */
	const PER_PAGE     = 24;
	const MAX_CONCEPTS = 4000;
	const NEIGHBOURS   = 6;
	const SIMILAR      = 6;

	/** Pages kept per concept when comparing pages (the most about it). */
	const POSTINGS = 150;

	/** Words that never make an idea on their own. */
	const WEAK = array( 'page', 'pages', 'site', 'website', 'websites', 'click', 'here', 'read', 'more', 'post', 'posts', 'blog', 'home', 'menu', 'search', 'login', 'log', 'cart', 'checkout', 'account', 'copyright', 'rights', 'reserved', 'privacy', 'policy', 'terms', 'cookie', 'cookies', 'share', 'comment', 'comments', 'reply', 'skip', 'content', 'toggle', 'navigation', 'next', 'previous', 'older', 'newer', 'category', 'categories', 'tag', 'tags', 'admin', 'uncategorized', 'uncategorised', 'author', 'view', 'views', 'like', 'follow', 'subscribe', 'tweet', 'facebook', 'instagram', 'twitter', 'linkedin', 'whatsapp', 'pinterest', 'youtube', 'often', 'also', 'many', 'much', 'well', 'way', 'ways', 'thing', 'things', 'lot', 'lots', 'part', 'parts', 'first', 'new', 'best', 'good', 'great', 'top', 'make', 'get', 'use', 'used', 'using', 'need', 'needs', 'want', 'help', 'know', 'see', 'take', 'come', 'find', 'give', 'look', 'time', 'times', 'people', 'easy', 'simple', 'quick', 'every', 'everything', 'something', 'anything', 'nothing', 'always', 'never', 'sure', 'right', 'today', 'work', 'works', 'working', 'really', 'still', 'even', 'back', 'start', 'end', 'keep', 'thank', 'thanks', 'welcome', 'please', 'info', 'information', 'details', 'item', 'items', 'example', 'examples', 'list', 'step', 'steps', 'question', 'questions', 'answer', 'answers', 'ask', 'asked', 'common', 'tip', 'tips', 'beginner', 'beginners', 'guide', 'guides', 'basics', 'introduction', 'overview', 'mistake', 'mistakes', 'idea', 'ideas', 'complete', 'ultimate', 'started', 'starting', 'getting', 'faq', 'faqs', 'frequently', 'conclusion', 'summary', 'final', 'thoughts', 'related', 'explained' );

	/** Words that never end the name of a topic: "WordPress work", "backup tips" (2.17.1). */
	const TAIL_WEAK = array( 'work', 'works', 'working', 'way', 'ways', 'thing', 'things', 'stuff', 'lot', 'lots', 'part', 'parts', 'time', 'times', 'people', 'info', 'information', 'details', 'item', 'items', 'example', 'examples', 'list', 'step', 'steps', 'question', 'questions', 'answer', 'answers', 'tip', 'tips', 'idea', 'ideas', 'mistake', 'mistakes', 'basics', 'guide', 'guides', 'overview', 'introduction', 'summary', 'thoughts', 'here', 'more', 'today', 'use', 'uses', 'using', 'need', 'needs', 'help', 'look', 'start', 'end', 'click', 'read', 'version', 'versions', 'bits', 'others', 'one', 'ones', 'site', 'sites', 'website', 'websites', 'page', 'pages', 'post', 'posts' );

	/** Words that never name a topic on their own: "Pro", "features", "updates" (2.17.1). */
	const GENERIC_ONE = array( 'pro', 'premium', 'free', 'paid', 'version', 'versions', 'plugin', 'plugins', 'feature', 'features', 'setting', 'settings', 'option', 'options', 'tool', 'tools', 'update', 'updates', 'release', 'releases', 'support', 'download', 'downloads', 'help', 'price', 'prices', 'cost', 'costs', 'plan', 'plans', 'account', 'accounts', 'user', 'users', 'customer', 'customers', 'client', 'clients', 'site', 'sites', 'website', 'websites', 'page', 'pages', 'post', 'posts', 'content', 'data', 'file', 'files', 'code', 'app', 'apps', 'service', 'services', 'product', 'products', 'business', 'businesses', 'company', 'team', 'home', 'blog', 'news', 'info', 'review', 'reviews', 'system', 'systems', 'solution', 'solutions', 'problem', 'problems', 'issue', 'issues', 'fix', 'fixes', 'error', 'errors', 'change', 'changes', 'addon', 'addons', 'add-on', 'add-ons', 'extension', 'extensions', 'module', 'modules', 'dashboard', 'admin', 'setup', 'installation', 'online', 'digital', 'official', 'custom', 'basic', 'advanced', 'full', 'complete', 'real', 'honest', 'fast', 'simple', 'easy', 'quick', 'new', 'best', 'top', 'good', 'great', 'order', 'orders', 'item', 'items', 'list', 'type', 'types', 'model', 'models', 'test', 'tests', 'report', 'reports', 'message', 'messages', 'link', 'links', 'button', 'buttons', 'screen', 'screens', 'form', 'forms', 'text', 'name', 'names', 'number', 'numbers', 'year', 'years', 'month', 'months', 'today', 'world', 'life', 'actually', 'really', 'simply', 'finally', 'usually', 'already', 'always', 'never', 'often', 'just', 'only', 'still', 'even', 'very', 'quite', 'rather', 'almost', 'nearly', 'probably', 'definitely', 'certainly', 'honestly', 'genuinely', 'literally', 'basically', 'automatically', 'completely', 'totally', 'fully', 'worth', 'check', 'enough', 'other', 'others', 'many', 'much', 'more', 'most', 'every', 'each', 'another', 'same', 'different', 'own', 'whole', 'sure', 'need', 'needs', 'want', 'way', 'ways' );

	/** Words that frame a subject rather than name it: "best …", "… tips" (2.17.0). */
	const FRAME = array( 'best', 'top', 'complete', 'ultimate', 'common', 'easy', 'quick', 'simple', 'cheap', 'cheapest', 'free', 'pro', 'premium', 'paid', 'new', 'good', 'great', 'cost', 'costs', 'price', 'prices', 'pricing', 'tips', 'guide', 'mistakes', 'ideas', 'examples', 'basics', 'review', 'reviews', 'questions', 'steps', 'benefits', 'explained', 'beginners', 'checklist' );

	/**
	 * What has been loaded this request.
	 *
	 * @var array<string,array>
	 */
	private static $cache = array();

	// ─── Learning ───────────────────────────────────────────────────────────

	/**
	 * Build the map from the pages the Brain has read.
	 *
	 * Each page is described by two kinds of feature: the stems of the words
	 * it uses most (so pages that say the same thing in different words still
	 * match), and the phrases the Brain found on it (so ideas have names).
	 * Both are weighted by tf-idf: a word every page uses says nothing about
	 * any of them.
	 *
	 * @param array $pages Brain pages: ID => [type, title, slug, fp].
	 * @param array $graph Brain graph: ID => [rank 0–100, links in].
	 * @param array $model Brain model (unused, kept for the signature).
	 * @return array Stats.
	 */
	public static function learn( array $pages, array $graph = array(), array $model = array() ): array {
		unset( $model );
		$t0   = microtime( true );
		$docs = count( $pages );

		// 1. The features of each page, weighted by where they appear.
		$bags   = array();
		$df     = array();
		$shown  = array();
		$heads  = array();
		$forms  = array();
		$weight = array();
		foreach ( $pages as $pid => $pg ) {
			$bag   = array();
			$on    = array();
			$hd    = array();
			$words = (array) ( $pg['fp']['v'] ?? array() );
			foreach ( $words as $word => $count ) {
				$word = (string) $word;
				$st   = DFSEO_AI_Lang::stem( $word );
				if ( strlen( $st ) < 3 ) {
					continue;
				}
				$bag[ $st ]            = max( $bag[ $st ] ?? 0.0, 1 + log( max( 1, (int) $count ) ) );
				$forms[ $st ][ $word ] = ( $forms[ $st ][ $word ] ?? 0 ) + (int) $count;
			}
			foreach ( (array) ( $pg['fp']['p'] ?? array() ) as $phrase => $row ) {
				$phrase = (string) $phrase;
				if ( self::weak_phrase( $phrase ) ) {
					continue;
				}
				$key = DFSEO_AI_Lang::key( $phrase );
				if ( '' === $key || strlen( $key ) < 3 ) {
					continue;
				}
				$count = max( 1, (int) ( $row[0] ?? 1 ) );
				$flags = (string) ( $row[1] ?? '' );
				$multi = false !== strpos( $key, ' ' );
				$w     = ( 1 + log( $count ) ) * ( 1 + 0.6 * ( ( false !== strpos( $flags, 't' ) ? 1 : 0 ) + ( false !== strpos( $flags, 's' ) ? 1 : 0 ) + ( false !== strpos( $flags, 'h' ) ? 1 : 0 ) ) + ( false !== strpos( $flags, 'i' ) ? 0.3 : 0 ) );
				if ( $multi ) {
					$bag[ $key ] = max( $bag[ $key ] ?? 0.0, 1.2 * $w );
				} elseif ( ! $words ) {
					$bag[ $key ] = max( $bag[ $key ] ?? 0.0, 0.75 * $w ); // A page read before 2.17.0.
				}
				$forms[ $key ][ $phrase ] = ( $forms[ $key ][ $phrase ] ?? 0 ) + $count;
				if ( strpbrk( $flags, 'tsh' ) ) {
					$on[ $key ] = true;
				}
				if ( false !== strpos( $flags, 'h' ) ) {
					$hd[ $key ] = true;
				}
			}
			$bags[ (int) $pid ] = $bag;
			foreach ( $bag as $key => $w ) {
				$df[ $key ]     = ( $df[ $key ] ?? 0 ) + 1;
				$weight[ $key ] = ( $weight[ $key ] ?? 0.0 ) + $w;
			}
			foreach ( array_keys( $on ) as $key ) {
				$shown[ $key ] = ( $shown[ $key ] ?? 0 ) + 1;
			}
			foreach ( array_keys( $hd ) as $key ) {
				$heads[ $key ] = ( $heads[ $key ] ?? 0 ) + 1;
			}
		}

		// 2. The features worth keeping: on two pages or more, or shown in a
		// title, address or heading. Most telling first.
		$score = array();
		foreach ( $df as $key => $n ) {
			if ( $n < 2 && empty( $shown[ $key ] ) ) {
				continue;
			}
			$score[ $key ] = ( $weight[ $key ] / $n ) * log( 1 + $n ) * ( empty( $shown[ $key ] ) ? 1.0 : 1.6 ) * ( 0.3 + self::idf( $docs, $n ) );
		}
		arsort( $score );
		$score = array_slice( $score, 0, self::MAX_CONCEPTS, true );
		$keys  = array_keys( $score );
		$index = array_flip( $keys );

		$c_keys  = array();
		$c_names = array();
		$c_df    = array();
		$c_shown = array();
		$c_heads = array();
		foreach ( $keys as $i => $key ) {
			arsort( $forms[ $key ] );
			// Its name: the most used way of writing it that names a thing
			// ("chakalaka", not "started with chakalaka") (2.17.0).
			$name = '';
			foreach ( array_slice( array_keys( $forms[ $key ] ), 0, 6 ) as $form ) {
				if ( DFSEO_AI_Lang::is_thing( (string) $form ) ) {
					$name = (string) $form;
					break;
				}
			}
			$c_keys[ $i ]  = (string) $key;
			$c_names[ $i ] = '' !== $name ? $name : (string) array_key_first( $forms[ $key ] );
			$c_df[ $i ]    = (int) $df[ $key ];
			$c_shown[ $i ] = (int) ( $shown[ $key ] ?? 0 );
			$c_heads[ $i ] = (int) ( $heads[ $key ] ?? 0 );
		}

		// 3. Each page as a vector (tf-idf, unit length).
		$vectors = array();
		foreach ( $bags as $pid => $bag ) {
			$v = array();
			foreach ( $bag as $key => $w ) {
				if ( isset( $index[ $key ] ) ) {
					$i       = $index[ $key ];
					$v[ $i ] = $w * self::idf( $docs, $c_df[ $i ] );
				}
			}
			arsort( $v );
			$vectors[ $pid ] = self::unit( array_slice( $v, 0, self::PER_PAGE, true ) );
		}

		// 4. Pages alike, through the features they share. Only features two
		// pages or more have can connect pages, so only those count here; and
		// features on more than half the site (a brand, the platform on a
		// WordPress site) say nothing about which pages belong together.
		$common   = $docs >= 20 ? 0.5 * $docs : PHP_INT_MAX;
		$sims     = array();
		$postings = array();
		// Words that say where, who or when ("Cape Town", "South African",
		// the business's own name, "hours", "small") are on pages about
		// anything: a recipe and a divorce page are not alike because both
		// say "South African" (2.17.0).
		$context = self::context_keys();
		foreach ( $bags as $pid => $bag ) {
			$v = array();
			foreach ( $bag as $key => $w ) {
				if ( isset( $index[ $key ] ) && ! self::is_context( (string) $key ) ) {
					$i = $index[ $key ];
					if ( $c_df[ $i ] > 1 && $c_df[ $i ] <= $common ) {
						$v[ $i ] = $w * self::idf( $docs, $c_df[ $i ] );
					}
				}
			}
			arsort( $v );
			$sims[ $pid ] = self::unit( array_slice( $v, 0, 30, true ) );
			foreach ( $sims[ $pid ] as $i => $w ) {
				$postings[ $i ][ $pid ] = $w;
			}
		}
		foreach ( $postings as $i => $list ) {
			if ( count( $list ) > self::POSTINGS ) {
				arsort( $list );
				$postings[ $i ] = array_slice( $list, 0, self::POSTINGS, true );
			}
		}
		$similar = array();
		$need    = $docs >= 40 ? 3 : 2;
		foreach ( $sims as $pid => $v ) {
			$acc = array();
			$hit = array();
			foreach ( $v as $i => $w ) {
				foreach ( $postings[ $i ] ?? array() as $other => $ow ) {
					if ( $other !== $pid ) {
						$acc[ $other ] = ( $acc[ $other ] ?? 0.0 ) + $w * $ow;
						$hit[ $other ] = ( $hit[ $other ] ?? 0 ) + 1;
					}
				}
			}
			arsort( $acc );
			$keep = array();
			foreach ( $acc as $other => $sim ) {
				if ( $sim < 0.08 || count( $keep ) >= self::SIMILAR ) {
					break;
				}
				// One shared idea is a coincidence; alike pages share several.
				if ( $hit[ $other ] < $need ) {
					continue;
				}
				$keep[] = array( (int) $other, round( $sim, 3 ) );
			}
			$similar[ $pid ] = $keep;
		}

		// 5. Ideas that go together: how much more often two share a page than
		// chance would have it (NPMI), over each page's strongest features.
		$top_df = array();
		$pairs  = array();
		foreach ( $vectors as $v ) {
			$top = array_keys( array_slice( $v, 0, 10, true ) );
			sort( $top );
			$n = count( $top );
			for ( $a = 0; $a < $n; $a++ ) {
				$top_df[ $top[ $a ] ] = ( $top_df[ $top[ $a ] ] ?? 0 ) + 1;
				for ( $b = $a + 1; $b < $n; $b++ ) {
					$pk           = $top[ $a ] . ':' . $top[ $b ];
					$pairs[ $pk ] = ( $pairs[ $pk ] ?? 0 ) + 1;
				}
			}
		}
		$min_pair = $docs >= 200 ? 2 : 1;
		$related  = array();
		foreach ( $pairs as $pk => $both ) {
			if ( $both < $min_pair ) {
				continue;
			}
			list( $a, $b ) = array_map( 'intval', explode( ':', (string) $pk ) );
			$pab           = $both / max( 1, $docs );
			$pa            = $top_df[ $a ] / max( 1, $docs );
			$pb            = $top_df[ $b ] / max( 1, $docs );
			$npmi          = $pab >= 1.0 ? 1.0 : log( $pab / ( $pa * $pb ) ) / -log( $pab );
			if ( $npmi < 0.1 ) {
				continue;
			}
			$s               = round( $npmi * min( 1.0, 0.4 + 0.15 * $both ), 3 );
			$related[ $a ][] = array( $b, $s );
			$related[ $b ][] = array( $a, $s );
		}
		foreach ( $related as $i => $list ) {
			usort(
				$list,
				static function ( $x, $y ) {
					return $y[1] <=> $x[1];
				}
			);
			$related[ $i ] = array_slice( $list, 0, self::NEIGHBOURS );
		}

		// 6. Topics: pages that belong together.
		$topics     = self::find_topics( $pages, $graph, $sims, $similar, $bags, $c_keys, $c_names, $c_df, $c_shown, $docs );
		$page_topic = array();
		foreach ( $topics as $tid => $t ) {
			foreach ( $t['members'] as $m ) {
				$page_topic[ (int) $m ] = (int) $tid;
			}
		}

		// 7. Keep it, in parts small enough for any database.
		$page_store = array();
		foreach ( $vectors as $pid => $v ) {
			$page_store[ $pid ] = array(
				'v' => array_map(
					static function ( $w ) {
						return round( $w, 3 );
					},
					$v
				),
				's' => $similar[ $pid ] ?? array(),
			);
		}
		// A Brain run that lost its place (you asked it to start afresh while
		// it built this map) leaves the map to the run that took over
		// (2.18.0).
		if ( class_exists( 'DFSEO_Brain_Health' ) && ! DFSEO_Brain_Health::owns() ) {
			return self::stats();
		}
		$chunks = array_chunk( $page_store, self::CHUNK, true );
		$old    = (int) ( self::part( 'meta' )['chunks'] ?? 0 );
		foreach ( $chunks as $n => $chunk ) {
			update_option( self::OPT_PAGES . '_' . $n, $chunk, false );
		}
		for ( $n = count( $chunks ); $n < $old; $n++ ) {
			delete_option( self::OPT_PAGES . '_' . $n );
		}
		$meta = array(
			'v'          => self::VERSION,
			'built'      => time(),
			'pages'      => $docs,
			'concepts'   => count( $c_keys ),
			'took'       => round( microtime( true ) - $t0, 2 ),
			'chunks'     => count( $chunks ),
			'topics'     => $topics,
			'page_topic' => $page_topic,
		);
		update_option(
			self::OPT_CONCEPTS,
			array(
				'keys'  => $c_keys,
				'names' => $c_names,
				'df'    => $c_df,
				'shown' => $c_shown,
				'heads' => $c_heads,
			),
			false
		);
		update_option( self::OPT_RELATED, $related, false );
		update_option( self::OPT, $meta, false );
		self::reset_cache();
		return self::stats();
	}

	/**
	 * Inverse document frequency, never quite zero.
	 *
	 * @param int $docs  Pages.
	 * @param int $pages Pages with the idea.
	 * @return float
	 */
	public static function idf( int $docs, int $pages ): float {
		return max( 0.05, log( ( $docs + 1 ) / ( $pages + 0.5 ) ) );
	}

	/**
	 * A vector scaled to length one.
	 *
	 * @param array $v Index => weight.
	 * @return array
	 */
	private static function unit( array $v ): array {
		$norm = 0.0;
		foreach ( $v as $w ) {
			$norm += $w * $w;
		}
		$norm = sqrt( $norm );
		if ( $norm <= 0 ) {
			return array();
		}
		foreach ( $v as $i => $w ) {
			$v[ $i ] = $w / $norm;
		}
		return $v;
	}

	/**
	 * Keys of the words that say where, who or when, not what: the
	 * business's places ("cape town", "south african"), its name, and
	 * everyday measures of time and size.
	 *
	 * @return array<string,bool>
	 */
	public static function context_keys(): array {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$memo  = array();
		$names = array( (string) get_bloginfo( 'name' ) );
		$place = class_exists( 'DFSEO_AI_Writer' ) ? DFSEO_AI_Writer::place() : array();
		foreach ( $place as $pl ) {
			$pl = trim( (string) preg_replace( '/^the\s+/i', '', (string) $pl ) );
			if ( '' !== $pl ) {
				$names[] = $pl;
				$names[] = $pl . 'n'; // "South Africa" says "South African" too.
			}
		}
		foreach ( $names as $n ) {
			$key = DFSEO_AI_Lang::key( $n );
			if ( '' === $key ) {
				continue;
			}
			$memo[ $key ] = true;
			foreach ( explode( ' ', $key ) as $st ) {
				$memo[ $st ] = true;
			}
		}
		foreach ( array( 'minute', 'hour', 'day', 'week', 'month', 'year', 'time', 'second', 'today', 'small', 'big', 'large', 'long', 'short', 'new', 'good', 'great', 'best', 'easy', 'free', 'first', 'last', 'every', 'people', 'thing', 'way', 'lot', 'cost', 'price', 'pay', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'twenty', 'thirty', 'hundred', 'thousand' ) as $w ) {
			$memo[ DFSEO_AI_Lang::stem( $w ) ] = true;
		}
		return $memo;
	}

	/**
	 * Is a key made only of context words: the site's own name in any order
	 * or part ("dadsfam plugin" on "DadsFam WordPress Plugins"), a place, or
	 * a measure of time? Every page of the site says those, so they never
	 * make pages alike or name a topic (2.17.1).
	 *
	 * @param string $key Key (stems).
	 * @return bool
	 */
	public static function is_context( string $key ): bool {
		$context = self::context_keys();
		if ( isset( $context[ $key ] ) ) {
			return true;
		}
		foreach ( explode( ' ', $key ) as $st ) {
			if ( '' !== $st && ! isset( $context[ $st ] ) ) {
				return false;
			}
		}
		return '' !== $key;
	}

	/**
	 * Is a phrase too weak to be an idea: dates, sizes, numbers, or only
	 * everyday words ("click here", "read more")?
	 *
	 * @param string $phrase Lower-case phrase.
	 * @return bool
	 */
	public static function weak_phrase( string $phrase ): bool {
		static $weak = null;
		if ( null === $weak ) {
			$weak = array_flip( self::WEAK );
		}
		$strong = 0;
		foreach ( explode( ' ', strtolower( $phrase ) ) as $w ) {
			if ( '' === $w || DFSEO_Brain_Text::is_stop( $w ) || isset( $weak[ $w ] ) || DFSEO_Brain_Text::is_dateish( $w ) || DFSEO_Brain_Text::is_measure( $w ) || is_numeric( $w ) || strlen( $w ) < 3 ) {
				continue;
			}
			++$strong;
		}
		return 0 === $strong;
	}

	/**
	 * Topics by label propagation: every page starts as its own group and,
	 * round after round, joins the group its most similar pages are in.
	 *
	 * @param array $pages   Brain pages.
	 * @param array $graph   Brain graph.
	 * @param array $vectors Page vectors.
	 * @param array $similar Similar pages per page.
	 * @param array $bags    Features per page (key => weight).
	 * @param array $keys    Concept keys.
	 * @param array $names   Concept names.
	 * @param array $df      Concept page counts.
	 * @param array $shown   Concept shown counts.
	 * @param int   $docs    Pages.
	 * @return array[]
	 */
	private static function find_topics( array $pages, array $graph, array $vectors, array $similar, array $bags, array $keys, array $names, array $df, array $shown, int $docs ): array {
		if ( $docs < 4 ) {
			return array();
		}
		// Edges: each page and its closest pages, a little stronger when one
		// links to the other. The homepage and the blog page point at every
		// topic: hubs, not members.
		$hubs  = array_flip( array_filter( array( DFSEO_Content::front_page_id(), (int) get_option( 'page_for_posts' ) ) ) );
		$edges = array();
		foreach ( $similar as $pid => $list ) {
			if ( isset( $hubs[ (int) $pid ] ) ) {
				continue;
			}
			foreach ( $list as $row ) {
				list( $other, $sim ) = $row;
				if ( isset( $hubs[ (int) $other ] ) || $sim < 0.1 ) {
					continue;
				}
				$links                   = in_array( $other, (array) ( $pages[ $pid ]['fp']['l'] ?? array() ), true ) || in_array( $pid, (array) ( $pages[ $other ]['fp']['l'] ?? array() ), true ) ? 0.05 : 0.0;
				$edges[ $pid ][ $other ] = max( $edges[ $pid ][ $other ] ?? 0.0, $sim + $links );
				$edges[ $other ][ $pid ] = max( $edges[ $other ][ $pid ] ?? 0.0, $sim + $links );
			}
		}
		$comm = self::louvain( $edges );
		// Each page then sits with the group it is most tied to, and stays in
		// it only when the ties are real: two close pages there, or one very
		// close one. Pages with almost no text of their own (a shop page, a
		// contact form) join no group.
		foreach ( $comm as $pid => $c ) {
			$ties = array();
			foreach ( $edges[ $pid ] ?? array() as $other => $w ) {
				$ties[ $comm[ $other ] ] = ( $ties[ $comm[ $other ] ] ?? 0.0 ) + $w;
			}
			if ( $ties ) {
				arsort( $ties );
				$top = (int) array_key_first( $ties );
				if ( $ties[ $top ] > ( $ties[ $c ] ?? 0.0 ) + 1e-9 ) {
					$comm[ $pid ] = $top;
				}
			}
		}
		$groups = array();
		foreach ( $comm as $pid => $c ) {
			if ( (int) ( $pages[ $pid ]['fp']['w'] ?? 0 ) < 50 ) {
				continue;
			}
			$strong = 0;
			$max    = 0.0;
			foreach ( $edges[ $pid ] ?? array() as $other => $w ) {
				if ( $comm[ $other ] === $c && (int) ( $pages[ $other ]['fp']['w'] ?? 0 ) >= 50 ) {
					$strong += $w >= 0.15 ? 1 : 0;
					$max     = max( $max, $w );
				}
			}
			if ( $strong >= 2 || $max >= 0.2 ) {
				$groups[ $c ][] = (int) $pid;
			}
		}
		$min_size = $docs < 40 ? 2 : 3;
		$groups   = array_filter(
			$groups,
			static function ( $g ) use ( $min_size ) {
				return count( $g ) >= $min_size;
			}
		);
		uasort(
			$groups,
			static function ( $a, $b ) {
				return count( $b ) <=> count( $a );
			}
		);
		$index  = array_flip( $keys );
		$topics = array();
		$used   = array();
		$tid    = 0;
		// The pillar: the page the others should point to — central to the
		// group, important in the site's own links, already linked to by the
		// group, a page rather than a post, and broad (a short title). Once
		// the topic has a name, the page whose title or focus keyword says it
		// is the one ("Invoice manager" is the invoice manager's page, not
		// the quotation creator's), and the front page and the blog page are
		// every topic's home already, never one topic's main page (2.17.1).
		$homes       = array_flip( array_filter( array( class_exists( 'DFSEO_Content' ) ? DFSEO_Content::front_page_id() : (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ) ) );
		$pick_pillar = static function ( array $members, array $want = array() ) use ( $vectors, $pages, $graph, $homes ): int {
			$best   = 0;
			$best_s = -1000.0;
			foreach ( $members as $m ) {
				$central = 0.0;
				$from_in = 0;
				foreach ( $members as $o ) {
					if ( $o !== $m ) {
						$central += self::dot( $vectors[ $m ] ?? array(), $vectors[ $o ] ?? array() );
						$from_in += in_array( $m, array_map( 'intval', (array) ( $pages[ $o ]['fp']['l'] ?? array() ) ), true ) ? 1 : 0;
					}
				}
				$central /= max( 1, count( $members ) - 1 );
				$words    = count( DFSEO_AI_Lang::words( (string) ( $pages[ $m ]['title'] ?? '' ) ) );
				$seen     = class_exists( 'DFSEO_Brain_Demand' ) ? DFSEO_Brain_Demand::impressions_for( (int) $m ) : 0;
				$says     = 0.0;
				if ( $want ) {
					$own  = array_flip( array_merge( DFSEO_AI_Lang::stems_of( (string) ( $pages[ $m ]['title'] ?? '' ) ), DFSEO_AI_Lang::stems_of( (string) ( $pages[ $m ]['kw'] ?? '' ) ) ) );
					$hits = 0;
					foreach ( $want as $st ) {
						$hits += isset( $own[ $st ] ) ? 1 : 0;
					}
					$says = $hits / count( $want );
				}
				$s = (float) ( $graph[ $m ][0] ?? 0 ) / 100
					+ 0.1 * log10( 1 + $seen )
					+ 0.8 * $central
					+ 0.15 * min( 4, $from_in )
					+ ( 'page' === ( $pages[ $m ]['type'] ?? '' ) ? 0.3 : 0.0 )
					+ 0.25 * max( 0.0, 1 - $words / 8 )
					+ 0.2 * min( 1.0, (int) ( $pages[ $m ]['fp']['w'] ?? 0 ) / 1500 )
					+ ( $says >= 1.0 ? 0.9 : 0.4 * $says )
					- ( isset( $homes[ (int) $m ] ) ? 1.0 : 0.0 );
				if ( $s > $best_s ) {
					$best_s = $s;
					$best   = (int) $m;
				}
			}
			return $best;
		};
		$placed      = array();
		foreach ( $groups as $members ) {
			// Pages that only brushed against the group (one shared word) are
			// left out: each member must be close to the group as a whole.
			$members = self::tighten( $members, $vectors );
			if ( count( $members ) < $min_size ) {
				continue;
			}
			$pillar = $pick_pillar( $members );
			$named  = self::name_topic( $members, $bags, $vectors, $index, $keys, $df, $shown, $docs, $used, $pages[ $pillar ] ?? array(), $names, $pages );
			if ( null === $named ) {
				continue;
			}
			list( $name_i, $surface ) = $named;
			// Every page of a topic talks about it: a divorce page and a
			// maintenance plan joined only by the word "maintenance" are no
			// "Load shedding" topic (2.17.0).
			// A page that does not say it stays only when it is close to two
			// pages that do ("Signs Your WordPress Site Was Hacked" belongs
			// with "WordPress Security" and "What Is an SSL Certificate?").
			$head = (string) substr( strrchr( ' ' . $keys[ $name_i ], ' ' ), 1 );
			$core = array();
			foreach ( $members as $m ) {
				if ( isset( $bags[ $m ][ $head ] ) || isset( $bags[ $m ][ $keys[ $name_i ] ] ) ) {
					$core[ $m ] = true;
				}
			}
			$members = array_values(
				array_filter(
					$members,
					static function ( $m ) use ( $core, $edges ) {
						if ( isset( $core[ $m ] ) ) {
							return true;
						}
						$ties = 0;
						foreach ( $edges[ $m ] ?? array() as $other => $w ) {
							$ties += isset( $core[ $other ] ) && $w >= 0.15 ? 1 : 0;
						}
						return $ties >= 2;
					}
				)
			);
			if ( count( $members ) < $min_size ) {
				continue;
			}
			$pillar = $pick_pillar( $members, explode( ' ', (string) $keys[ $name_i ] ) );
			foreach ( $members as $m ) {
				$placed[ $m ] = true;
			}
			$used[ $keys[ $name_i ] ] = true;
			$to                       = array();
			$from                     = array();
			$unlinked                 = array();
			$out_of                   = array_map( 'intval', (array) ( $pages[ $pillar ]['fp']['l'] ?? array() ) );
			foreach ( $members as $m ) {
				if ( $m === $pillar ) {
					continue;
				}
				if ( in_array( $pillar, array_map( 'intval', (array) ( $pages[ $m ]['fp']['l'] ?? array() ) ), true ) ) {
					$to[] = $m;
				} else {
					$unlinked[] = $m;
				}
				if ( in_array( $m, $out_of, true ) ) {
					$from[] = $m;
				}
			}
			// The topic's other ideas: what its members share, phrases first.
			$share = array();
			foreach ( $members as $m ) {
				foreach ( $vectors[ $m ] ?? array() as $i => $w ) {
					if ( $i !== $name_i ) {
						$share[ $i ] = ( $share[ $i ] ?? 0.0 ) + $w * ( false !== strpos( $keys[ $i ], ' ' ) ? 1.3 : 1.0 );
					}
				}
			}
			arsort( $share );
			$topics[ $tid ] = array(
				'key'      => (string) $keys[ $name_i ],
				'name'     => '' !== $surface ? $surface : (string) $names[ $name_i ],
				'label'    => self::label_for( '' !== $surface ? $surface : (string) $names[ $name_i ], $pillar, $members, $pages ),
				'concept'  => $name_i,
				'pillar'   => $pillar,
				'members'  => array_slice( $members, 0, 200 ),
				'size'     => count( $members ),
				'to'       => array_slice( $to, 0, 200 ),
				'from'     => array_slice( $from, 0, 200 ),
				'unlinked' => array_slice( $unlinked, 0, 50 ),
				'concepts' => array_map( 'intval', array_slice( array_keys( $share ), 0, 5 ) ),
			);
			++$tid;
			if ( $tid >= 60 ) {
				break;
			}
		}
		// Pages the word-by-word likeness missed but that are plainly about a
		// topic: its main word in their title ("Moving Your Website to a New
		// Host" is about hosting), its idea in their text, and close to a
		// page of the topic.
		// Every word of each page counts here (not only its top ideas), so a
		// page that says "host" ten times is seen to be about hosting.
		$context = self::context_keys();
		$full    = array();
		foreach ( $bags as $pid => $bag ) {
			$v = array();
			foreach ( $bag as $key => $w ) {
				$i = $index[ $key ] ?? null;
				if ( null !== $i && ! isset( $context[ $key ] ) && (int) $df[ $i ] > 1 ) {
					$v[ $i ] = $w * self::idf( $docs, (int) $df[ $i ] );
				}
			}
			$full[ (int) $pid ] = self::unit( $v );
		}
		$centres = array();
		foreach ( $topics as $t => $topic ) {
			$sum = array();
			foreach ( $topic['members'] as $m ) {
				foreach ( $full[ $m ] ?? array() as $i => $w ) {
					$sum[ $i ] = ( $sum[ $i ] ?? 0.0 ) + $w;
				}
			}
			$centres[ $t ] = self::unit( $sum );
		}
		foreach ( $pages as $pid => $pg ) {
			$pid = (int) $pid;
			if ( isset( $placed[ $pid ] ) || isset( $hubs[ $pid ] ) || (int) ( $pg['fp']['w'] ?? 0 ) < 50 ) {
				continue;
			}
			$title = ' ' . implode( ' ', DFSEO_AI_Lang::stems_of( (string) ( $pg['title'] ?? '' ) ) ) . ' ';
			$best  = null;
			$score = 0.0;
			foreach ( $topics as $t => $topic ) {
				$parts = explode( ' ', (string) $topic['key'] );
				$head  = (string) end( $parts );
				if ( ! isset( $bags[ $pid ][ $head ] ) ) {
					continue;
				}
				// Its main word in the title and a little alike, or much alike.
				$close = self::dot( $full[ $pid ] ?? array(), $centres[ $t ] );
				$named = false !== strpos( $title, ' ' . $head . ' ' );
				if ( ( $named ? $close >= 0.05 : $close >= 0.2 ) && $close > $score ) {
					$score = $close;
					$best  = $t;
				}
			}
			if ( null !== $best ) {
				$topics[ $best ]['members'][] = $pid;
				$topics[ $best ]['size']      = count( $topics[ $best ]['members'] );
				$out_of                       = array_map( 'intval', (array) ( $pages[ $topics[ $best ]['pillar'] ]['fp']['l'] ?? array() ) );
				if ( in_array( (int) $topics[ $best ]['pillar'], array_map( 'intval', (array) ( $pg['fp']['l'] ?? array() ) ), true ) ) {
					$topics[ $best ]['to'][] = $pid;
				} else {
					$topics[ $best ]['unlinked'][] = $pid;
				}
				if ( in_array( $pid, $out_of, true ) ) {
					$topics[ $best ]['from'][] = $pid;
				}
				$placed[ $pid ] = true;
			}
		}
		uasort(
			$topics,
			static function ( $a, $b ) {
				return $b['size'] <=> $a['size'];
			}
		);
		return array_values( $topics );
	}

	/**
	 * The name of a group of pages: the idea most of its pages share, shown
	 * in their titles or headings, two words preferred, not one the whole
	 * site uses, and not another topic's name.
	 *
	 * @param int[] $members Pages.
	 * @param array $bags    Features per page.
	 * @param array $vectors Page vectors.
	 * @param array $index   Key => concept index.
	 * @param array $keys    Concept keys.
	 * @param array $df      Concept page counts.
	 * @param array $shown   Concept shown counts.
	 * @param int   $docs    Pages.
	 * @param array $used    Names taken.
	 * @param array $pillar  The pillar page (its title names the topic best).
	 * @param array $names   Concept names, as the pages write them.
	 * @param array $pages   Brain pages (titles).
	 * @return array|null [ concept index, how the pillar's keyword says it ('' if not from it) ].
	 */
	private static function name_topic( array $members, array $bags, array $vectors, array $index, array $keys, array $df, array $shown, int $docs, array $used, array $pillar = array(), array $names = array(), array $pages = array() ): ?array {
		$size   = count( $members );
		$named  = ' ' . DFSEO_AI_Lang::key( (string) ( $pillar['title'] ?? '' ) ) . ' ';
		$covers = static function ( string $key ) use ( $members, $bags ): float {
			$stems = explode( ' ', $key );
			$n     = 0;
			foreach ( $members as $m ) {
				$bag = $bags[ $m ] ?? array();
				$all = true;
				foreach ( $stems as $st ) {
					if ( ! isset( $bag[ $st ] ) && ! isset( $bag[ $key ] ) ) {
						$all = false;
						break;
					}
				}
				$n += $all ? 1 : 0;
			}
			return $n / max( 1, count( $members ) );
		};
		// What the main page is about, when much of the group shares it: its
		// focus keyword, or the longest start of it the group shares ("web
		// hosting" from "web hosting south africa", never "south africa").
		$said  = array_values(
			array_filter(
				DFSEO_AI_Lang::words( DFSEO_AI_Lang::compounds( (string) ( $pillar['kw'] ?? '' ) ) ),
				static function ( $w ) {
					return ! DFSEO_Brain_Text::is_stop( $w );
				}
			)
		);
		$kw    = array_map( array( 'DFSEO_AI_Lang', 'stem' ), $said );
		$count = count( $kw );
		for ( $len = min( 4, $count ); $len >= 2; $len-- ) {
			$key   = implode( ' ', array_slice( $kw, 0, $len ) );
			$share = $covers( $key );
			if ( isset( $index[ $key ] ) && ! isset( $used[ $key ] ) && ! self::is_context( $key ) && self::nameable( implode( ' ', array_slice( $said, 0, $len ) ) ) && $share >= 0.4 && $share * $size >= 2 - 1e-9 ) {
				return array( (int) $index[ $key ], implode( ' ', array_slice( $said, 0, $len ) ) );
			}
		}
		$cands = array();
		foreach ( $members as $m ) {
			foreach ( array_keys( $vectors[ $m ] ?? array() ) as $i ) {
				$cands[ $i ] = true;
			}
		}
		$best   = null;
		$best_s = 0.0;
		// A place ("South Africa", "Cape Town") is where, not what.
		$where = array();
		foreach ( DFSEO_AI_Writer::place() as $p ) {
			if ( '' !== $p ) {
				$where[ DFSEO_AI_Lang::key( (string) $p ) ] = true;
			}
		}
		$frame = array_flip( array_map( array( 'DFSEO_AI_Lang', 'stem' ), self::FRAME ) );
		foreach ( array_keys( $cands ) as $i ) {
			$key = (string) $keys[ $i ];
			if ( isset( $used[ $key ] ) || isset( $where[ $key ] ) || (int) $shown[ $i ] < 1 || self::weak_phrase( $key ) || self::is_context( $key ) ) {
				continue;
			}
			$stems = explode( ' ', $key );
			// A name is a thing ("shared hosting"), not a piece of a heading
			// ("started with Kirstenbosch") or of a title template ("best
			// malva", "melktert cost") (2.17.0).
			$framed = isset( $frame[ $stems[0] ] ) || isset( $frame[ (string) end( $stems ) ] );
			if ( ! self::nameable( (string) ( $names[ $i ] ?? $key ) ) ) {
				continue;
			}
			$cover = 0;
			$sum   = 0.0;
			foreach ( $members as $m ) {
				$bag = $bags[ $m ] ?? array();
				if ( isset( $bag[ $key ] ) ) {
					++$cover;
					$sum += (float) $bag[ $key ];
					continue;
				}
				// A page covers a phrase when it uses every word of it.
				$all = count( $stems ) > 1;
				foreach ( $stems as $st ) {
					if ( ! isset( $bag[ $st ] ) ) {
						$all = false;
						break;
					}
				}
				if ( $all ) {
					++$cover;
					$sum += 1.0;
				}
			}
			if ( $cover < min( 2, $size ) ) {
				continue;
			}
			// How much the idea is this group's own: of the pages that use it,
			// the share in this group. A word the whole site uses ("actually",
			// "check") names no group; "CachyOS" on two pages, both here, does.
			$own = $cover / max( $cover, (int) $df[ $i ] );
			if ( 1 === count( $stems ) && ( $own < 0.6 || (int) $df[ $i ] > max( 3, 0.3 * $docs ) || ! self::names_one( (string) ( $names[ $i ] ?? $key ), $key, $members, $pages ) ) ) {
				continue;
			}
			$share = $cover / $size;
			$s     = $share ** 1.5
				* ( count( $stems ) > 1 ? 1.4 : 1.0 )
				* ( 0.5 + min( 1.0, (int) $shown[ $i ] / $size ) )
				* ( (int) $df[ $i ] > 0.4 * $docs ? 0.4 : 1.0 )
				* ( 0.3 + 0.7 * $own )
				* ( 1 + log( 1 + $sum / $cover ) )
				// What the main page's own title calls it.
				* ( false !== strpos( $named, ' ' . $key . ' ' ) ? 1.8 : 1.0 )
				* ( $framed ? 0.35 : 1.0 );
			if ( $s > $best_s ) {
				$best_s = $s;
				$best   = (int) $i;
			}
		}
		// One word ("backups") when a phrase holding it covers half the group
		// or more ("WordPress backups"): the phrase says more.
		if ( null !== $best && false === strpos( (string) $keys[ $best ], ' ' ) ) {
			$wider = null;
			$wide  = 0.0;
			foreach ( array_keys( $cands ) as $i ) {
				$key   = (string) $keys[ $i ];
				$parts = explode( ' ', $key );
				if ( isset( $used[ $key ] ) || false === strpos( $key, ' ' ) || substr_count( $key, ' ' ) > 2 || ! in_array( (string) $keys[ $best ], $parts, true ) || (int) $shown[ $i ] < 1 || isset( $frame[ $parts[0] ] ) || isset( $frame[ (string) end( $parts ) ] ) || self::is_context( $key ) || ! self::nameable( (string) ( $names[ $i ] ?? $key ) ) ) {
					continue;
				}
				$c = $covers( $key );
				if ( $c >= 0.5 && $c > $wide ) {
					$wide  = $c;
					$wider = (int) $i;
				}
			}
			if ( null !== $wider ) {
				$best = $wider;
			}
		}
		return null === $best ? null : array( $best, '' );
	}

	/**
	 * Can one word name a group of pages: a name ("CachyOS", "Opus", "SEO",
	 * written with a capital in the middle of sentences), or a subject in
	 * the titles of half the group or more ("Divorce Lawyers…", "Uncontested
	 * Divorce…"). "Patch" or "key", used in passing, cannot (2.17.1).
	 *
	 * @param string $word    The word as the pages write it.
	 * @param string $key     Its stem.
	 * @param int[]  $members Pages.
	 * @param array  $pages   Brain pages.
	 * @return bool
	 */
	private static function names_one( string $word, string $key, array $members, array $pages ): bool {
		$titled = 0;
		foreach ( $members as $m ) {
			$titled += in_array( $key, DFSEO_AI_Lang::stems_of( (string) ( $pages[ $m ]['title'] ?? '' ) ), true ) ? 1 : 0;
		}
		if ( $titled >= max( 2, (int) ceil( 0.5 * count( $members ) ) ) && ! DFSEO_AI_Lang::is_plain_verb( $word ) ) {
			return true;
		}
		// A name: written with a capital where a sentence does not start.
		$caps = 0;
		$all  = 0;
		foreach ( array_slice( $members, 0, 8 ) as $m ) {
			$text = DFSEO_Brain_Text::readable( (string) get_post_field( 'post_content', (int) $m, 'raw' ) );
			if ( ! preg_match_all( '/(?<=[^\p{L}\p{N}\-])(' . preg_quote( $word, '/' ) . ')(?=[^\p{L}\p{N}]|$)/iu', ' ' . $text, $mm, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $mm[1] as $hit ) {
				$before = rtrim( substr( ' ' . $text, 0, (int) $hit[1] ) );
				if ( '' === $before || preg_match( '/[.!?:\x{2014}\x{2013}|"\(]$|\n$/u', $before ) ) {
					continue; // A sentence or a line starts here.
				}
				++$all;
				$caps += preg_match( '/^\p{Lu}/u', (string) $hit[0] ) ? 1 : 0;
			}
		}
		return $all >= 2 && $caps / $all >= 0.6;
	}

	/**
	 * Can a phrase name a topic: a thing ("shared hosting"), not a piece of
	 * a sentence ("started with …"), an instruction ("choose disaster") or a
	 * dated title ("… in 2026")?
	 *
	 * @param string $name Phrase as the pages write it.
	 * @return bool
	 */
	public static function nameable( string $name ): bool {
		$w = DFSEO_AI_Lang::words( $name );
		if ( ! $w || ! DFSEO_AI_Lang::is_thing( $name ) || preg_match( '/\b(?:19|20)\d{2}\b|\d$/', $name ) ) {
			return false;
		}
		// Not a version or a count ("5.5 for WordPress", "10 plugins"), and
		// not ending in a filler word ("WordPress work", "backup tips") (2.17.1).
		if ( preg_match( '/^\d/', trim( $name ) ) || in_array( (string) end( $w ), self::TAIL_WEAK, true ) ) {
			return false;
		}
		// One word names a subject ("backups", "CachyOS", "SEO"), not a word
		// every product page has ("Pro", "features") or an action ("install").
		if ( 1 === count( $w ) && ( in_array( $w[0], self::GENERIC_ONE, true ) || DFSEO_AI_Lang::is_plain_verb( $w[0] ) || strlen( $w[0] ) < 3 ) ) {
			return false;
		}
		return ! ( count( $w ) > 1 && DFSEO_AI_Lang::is_plain_verb( $w[0] ) );
	}

	/**
	 * Communities in a weighted graph: the Louvain method (Blondel et al.,
	 * 2008). Pages move to the group of neighbours that raises modularity
	 * most, groups are folded into single nodes, and it repeats until nothing
	 * moves. Deterministic: nodes are visited in ID order.
	 *
	 * @param array $adj Node => [ node => weight ], symmetric.
	 * @return array<int,int> Node => community.
	 */
	public static function louvain( array $adj ): array {
		$member = array();
		foreach ( array_keys( $adj ) as $n ) {
			$member[ (int) $n ] = (int) $n;
		}
		$left = count( $adj );
		for ( $level = 0; $level < 6 && $left > 1; $level++ ) {
			$k  = array();
			$m2 = 0.0;
			foreach ( $adj as $i => $row ) {
				$k[ $i ] = array_sum( $row );
				$m2     += $k[ $i ];
			}
			if ( $m2 <= 0 ) {
				break;
			}
			$comm = array();
			$tot  = array();
			foreach ( array_keys( $adj ) as $i ) {
				$comm[ $i ] = $i;
				$tot[ $i ]  = $k[ $i ];
			}
			$nodes = array_keys( $adj );
			sort( $nodes );
			$moved_any = false;
			for ( $pass = 0; $pass < 25; $pass++ ) {
				$moved = false;
				foreach ( $nodes as $i ) {
					$ci = $comm[ $i ];
					$wc = array();
					foreach ( $adj[ $i ] as $j => $w ) {
						if ( $j !== $i ) {
							$wc[ $comm[ $j ] ] = ( $wc[ $comm[ $j ] ] ?? 0.0 ) + $w;
						}
					}
					$tot[ $ci ] -= $k[ $i ];
					$best        = $ci;
					$gain        = ( $wc[ $ci ] ?? 0.0 ) - $tot[ $ci ] * $k[ $i ] / $m2;
					foreach ( $wc as $c => $w_ic ) {
						$g = $w_ic - $tot[ $c ] * $k[ $i ] / $m2;
						if ( $g > $gain + 1e-12 ) {
							$gain = $g;
							$best = $c;
						}
					}
					$comm[ $i ]    = $best;
					$tot[ $best ] += $k[ $i ];
					if ( $best !== $ci ) {
						$moved     = true;
						$moved_any = true;
					}
				}
				if ( ! $moved ) {
					break;
				}
			}
			if ( ! $moved_any ) {
				break;
			}
			// Fold each community into one node.
			$next = array();
			foreach ( $adj as $i => $row ) {
				$ci = $comm[ $i ];
				foreach ( $row as $j => $w ) {
					$cj                 = $comm[ $j ];
					$next[ $ci ][ $cj ] = ( $next[ $ci ][ $cj ] ?? 0.0 ) + $w;
				}
				if ( ! isset( $next[ $ci ] ) ) {
					$next[ $ci ] = array();
				}
			}
			foreach ( $member as $n => $c ) {
				$member[ $n ] = $comm[ $c ] ?? $c;
			}
			$adj  = $next;
			$left = count( $adj );
		}
		return $member;
	}

	/**
	 * A group without the pages that are not close to the group as a whole
	 * (cosine to its centre below 0.2).
	 *
	 * @param int[] $members Pages.
	 * @param array $vectors Page vectors.
	 * @return int[]
	 */
	private static function tighten( array $members, array $vectors ): array {
		$centre = array();
		foreach ( $members as $m ) {
			foreach ( $vectors[ $m ] ?? array() as $i => $w ) {
				$centre[ $i ] = ( $centre[ $i ] ?? 0.0 ) + $w;
			}
		}
		$centre = self::unit( $centre );
		$keep   = array();
		foreach ( $members as $m ) {
			if ( self::dot( $vectors[ $m ] ?? array(), $centre ) >= 0.2 ) {
				$keep[] = $m;
			}
		}
		return $keep;
	}

	/**
	 * A topic's name as people read it: written the way the pages write it
	 * ("WordPress backups", "Cape Town hosting").
	 *
	 * @param string $name    Lower-case name.
	 * @param int    $pillar  Pillar page.
	 * @param int[]  $members Member pages.
	 * @param array  $pages   Brain pages.
	 * @return string
	 */
	private static function label_for( string $name, int $pillar, array $members, array $pages ): string {
		$titles = array();
		foreach ( array_slice( $members, 0, 30 ) as $m ) {
			$titles[] = (string) ( $pages[ $m ]['title'] ?? '' );
		}
		$post    = get_post( $pillar );
		$context = $post instanceof WP_Post ? DFSEO_AI_Lang::normal( (string) $post->post_content ) : '';
		$cased   = DFSEO_Brain_Text::title_case_from( $name, implode( ' . ', $titles ) . ' ' . $context );
		return DFSEO_AI_Lang::sentence_case( $cased, $context );
	}

	/**
	 * Dot product of two sparse vectors.
	 *
	 * @param array $a Vector.
	 * @param array $b Vector.
	 * @return float
	 */
	private static function dot( array $a, array $b ): float {
		if ( count( $a ) > count( $b ) ) {
			list( $a, $b ) = array( $b, $a );
		}
		$s = 0.0;
		foreach ( $a as $i => $w ) {
			if ( isset( $b[ $i ] ) ) {
				$s += $w * $b[ $i ];
			}
		}
		return $s;
	}

	// ─── Reading ────────────────────────────────────────────────────────────

	/**
	 * One stored part, loaded once per request.
	 *
	 * @param string $which meta | concepts | pages.
	 * @return array
	 */
	public static function part( string $which ): array {
		if ( isset( self::$cache[ $which ] ) ) {
			return self::$cache[ $which ];
		}
		if ( 'pages' === $which ) {
			$all = array();
			$n   = (int) ( self::part( 'meta' )['chunks'] ?? 0 );
			for ( $i = 0; $i < $n; $i++ ) {
				$chunk = get_option( self::OPT_PAGES . '_' . $i, array() );
				if ( is_array( $chunk ) ) {
					$all += $chunk;
				}
			}
			self::$cache['pages'] = $all;
			return $all;
		}
		$opt                   = array(
			'meta'     => self::OPT,
			'concepts' => self::OPT_CONCEPTS,
			'related'  => self::OPT_RELATED,
		)[ $which ] ?? '';
		$val                   = '' !== $opt ? get_option( $opt, array() ) : array();
		self::$cache[ $which ] = is_array( $val ) ? $val : array();
		if ( 'meta' === $which && (int) ( self::$cache['meta']['v'] ?? 0 ) !== self::VERSION ) {
			self::$cache['meta'] = array(); // Kept by an older version: rebuilt on the next pass.
		}
		return self::$cache[ $which ];
	}

	/**
	 * Forget what was loaded this request.
	 *
	 * @return void
	 */
	public static function reset_cache(): void {
		self::$cache = array();
	}

	/**
	 * How much is known.
	 *
	 * @return array{built:int,pages:int,concepts:int,topics:int,took:float}
	 */
	public static function stats(): array {
		$m = self::part( 'meta' );
		return array(
			'built'    => (int) ( $m['built'] ?? 0 ),
			'pages'    => (int) ( $m['pages'] ?? 0 ),
			'concepts' => (int) ( $m['concepts'] ?? 0 ),
			'topics'   => count( (array) ( $m['topics'] ?? array() ) ),
			'took'     => (float) ( $m['took'] ?? 0 ),
		);
	}

	/**
	 * The index of a concept by its key, or -1.
	 *
	 * @param string $key Concept key.
	 * @return int
	 */
	private static function index_of( string $key ): int {
		if ( ! isset( self::$cache['flip'] ) ) {
			self::$cache['flip'] = array_flip( (array) ( self::part( 'concepts' )['keys'] ?? array() ) );
		}
		return isset( self::$cache['flip'][ $key ] ) ? (int) self::$cache['flip'][ $key ] : -1;
	}

	/**
	 * Concepts whose key holds every stem of a phrase ("backup" finds
	 * "site backup" and "backup plugin"), most widely used first.
	 *
	 * @param string $key Phrase key.
	 * @param int    $n   How many.
	 * @return int[]
	 */
	private static function containing( string $key, int $n = 8 ): array {
		$c    = self::part( 'concepts' );
		$need = array_filter( explode( ' ', $key ) );
		if ( ! $need ) {
			return array();
		}
		$out = array();
		foreach ( (array) ( $c['keys'] ?? array() ) as $i => $k ) {
			$have = array_flip( explode( ' ', (string) $k ) );
			$all  = true;
			foreach ( $need as $s ) {
				if ( ! isset( $have[ $s ] ) ) {
					$all = false;
					break;
				}
			}
			if ( $all ) {
				$out[ $i ] = (int) ( $c['df'][ $i ] ?? 0 ) + 2 * (int) ( $c['shown'][ $i ] ?? 0 );
			}
		}
		arsort( $out );
		return array_map( 'intval', array_slice( array_keys( $out ), 0, $n ) );
	}

	/**
	 * Ideas that go with a phrase on this site, shown somewhere as a title,
	 * address or heading (so each is something the site already names), one
	 * form per idea.
	 *
	 * @param string $phrase Phrase.
	 * @param int    $n      How many.
	 * @return array[] Each: name, key, score, pages.
	 */
	public static function related( string $phrase, int $n = 8 ): array {
		$c    = self::part( 'concepts' );
		$rel  = self::part( 'related' );
		$key  = DFSEO_AI_Lang::key( $phrase );
		$seed = self::seeds( $key );
		if ( ! $seed ) {
			return array();
		}
		$acc = array();
		foreach ( $seed as $s => $weight ) {
			foreach ( (array) ( $rel[ $s ] ?? array() ) as $row ) {
				$i = (int) $row[0];
				if ( isset( $seed[ $i ] ) || (int) ( $c['shown'][ $i ] ?? 0 ) < 1 ) {
					continue;
				}
				$acc[ $i ] = max( $acc[ $i ] ?? 0.0, (float) $row[1] * $weight );
			}
		}
		arsort( $acc );
		$out  = array();
		$seen = array( $key => true );
		foreach ( $acc as $i => $s ) {
			$k = (string) $c['keys'][ $i ];
			// "backup plugin" and "backup plugins" are one idea; and an idea
			// that is only the phrase itself plus a word adds little.
			if ( isset( $seen[ $k ] ) ) {
				continue;
			}
			$seen[ $k ] = true;
			$out[]      = array(
				'name'  => (string) $c['names'][ $i ],
				'key'   => $k,
				'score' => round( $s, 3 ),
				'pages' => (int) $c['df'][ $i ],
			);
			if ( count( $out ) >= $n ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * The concepts a phrase stands for: itself when known, otherwise the
	 * concepts that contain it, with a weight each.
	 *
	 * @param string $key Phrase key.
	 * @return array<int,float>
	 */
	private static function seeds( string $key ): array {
		if ( '' === $key ) {
			return array();
		}
		$i = self::index_of( $key );
		if ( $i >= 0 ) {
			return array( $i => 1.0 );
		}
		$out = array();
		foreach ( self::containing( $key, 4 ) as $j ) {
			$out[ $j ] = 0.7;
		}
		return $out;
	}

	/**
	 * How well the site knows a topic.
	 *
	 * @param string $phrase Phrase.
	 * @return string known | wider | partial | new
	 */
	public static function knows( string $phrase ): string {
		$key = DFSEO_AI_Lang::key( $phrase );
		if ( '' === $key ) {
			return 'new';
		}
		$c = self::part( 'concepts' );
		$i = self::index_of( $key );
		if ( $i >= 0 && ( (int) $c['df'][ $i ] >= 2 || (int) $c['shown'][ $i ] >= 1 ) ) {
			return 'known';
		}
		foreach ( (array) ( self::part( 'meta' )['topics'] ?? array() ) as $t ) {
			if ( (string) $t['key'] === $key ) {
				return 'known';
			}
		}
		if ( self::containing( $key, 1 ) ) {
			return 'wider'; // The site writes about something that holds it.
		}
		$stems = array_filter( explode( ' ', $key ) );
		foreach ( (array) ( $c['keys'] ?? array() ) as $k ) {
			foreach ( $stems as $s ) {
				if ( in_array( $s, explode( ' ', (string) $k ), true ) ) {
					return 'partial';
				}
			}
		}
		return 'new';
	}

	/**
	 * The pages most like a page.
	 *
	 * @param int $post_id Page.
	 * @param int $n       How many.
	 * @return array<int,float> Page => similarity.
	 */
	public static function similar_pages( int $post_id, int $n = 5 ): array {
		$p   = self::part( 'pages' );
		$out = array();
		foreach ( (array) ( $p[ $post_id ]['s'] ?? array() ) as $row ) {
			$out[ (int) $row[0] ] = (float) $row[1];
			if ( count( $out ) >= $n ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * How alike two pages are (cosine of their idea vectors, 0–1).
	 *
	 * @param int $a Page.
	 * @param int $b Page.
	 * @return float
	 */
	public static function similarity( int $a, int $b ): float {
		$p = self::part( 'pages' );
		return round( self::dot( (array) ( $p[ $a ]['v'] ?? array() ), (array) ( $p[ $b ]['v'] ?? array() ) ), 3 );
	}

	/**
	 * A text as an idea vector, using the site's own idea weights.
	 *
	 * @param string $text Text.
	 * @return array<int,float>
	 */
	public static function vector( string $text ): array {
		$c    = self::part( 'concepts' );
		$m    = self::part( 'meta' );
		$docs = max( 1, (int) ( $m['pages'] ?? 1 ) );
		if ( empty( $c['keys'] ) ) {
			return array();
		}
		$stems = self::stem_list( $text );
		$hay   = ' ' . implode( ' ', $stems ) . ' ';
		$v     = array();
		foreach ( self::candidate_keys( $stems ) as $key ) {
			$i = self::index_of( $key );
			if ( $i < 0 ) {
				continue;
			}
			$n       = substr_count( $hay, ' ' . $key . ' ' );
			$v[ $i ] = ( 1 + log( max( 1, $n ) ) ) * self::idf( $docs, (int) $c['df'][ $i ] ) * ( false === strpos( $key, ' ' ) ? 0.75 : 1.0 );
		}
		return self::unit( $v );
	}

	/**
	 * Stems of every word of a text, small words dropped.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	private static function stem_list( string $text ): array {
		return DFSEO_AI_Lang::stems_of( DFSEO_AI_Lang::normal( $text ) );
	}

	/**
	 * Every one-, two- and three-word key in a list of stems.
	 *
	 * @param string[] $stems Stems.
	 * @return string[]
	 */
	private static function candidate_keys( array $stems ): array {
		$out = array();
		$n   = count( $stems );
		for ( $i = 0; $i < $n; $i++ ) {
			for ( $len = 1; $len <= 3 && $i + $len <= $n; $len++ ) {
				$out[ implode( ' ', array_slice( $stems, $i, $len ) ) ] = true;
			}
		}
		return array_keys( $out );
	}

	/**
	 * The pages closest to a text or a topic.
	 *
	 * @param string $text    Text.
	 * @param int    $n       How many.
	 * @param int[]  $exclude Pages to leave out.
	 * @return array<int,float> Page => similarity.
	 */
	public static function nearest( string $text, int $n = 5, array $exclude = array() ): array {
		$q = self::vector( $text );
		if ( ! $q ) {
			return array();
		}
		$skip = array_flip( array_map( 'intval', $exclude ) );
		$out  = array();
		foreach ( self::part( 'pages' ) as $pid => $row ) {
			if ( isset( $skip[ (int) $pid ] ) ) {
				continue;
			}
			$s = self::dot( $q, (array) ( $row['v'] ?? array() ) );
			if ( $s > 0.05 ) {
				$out[ (int) $pid ] = round( $s, 3 );
			}
		}
		arsort( $out );
		return array_slice( $out, 0, $n, true );
	}

	/**
	 * Pages about an idea, most about it first.
	 *
	 * @param string $phrase Phrase.
	 * @param int    $n      How many.
	 * @return array<int,float> Page => weight.
	 */
	public static function pages_about( string $phrase, int $n = 10 ): array {
		$key  = DFSEO_AI_Lang::key( $phrase );
		$seed = self::seeds( $key );
		$out  = array();
		$rows = self::part( 'pages' );
		foreach ( $seed ? $rows : array() as $pid => $row ) {
			$s = 0.0;
			foreach ( $seed as $i => $w ) {
				$s += (float) ( $row['v'][ $i ] ?? 0 ) * $w;
			}
			if ( $s > 0 ) {
				$out[ (int) $pid ] = round( $s, 3 );
			}
		}
		// "WordPress security" on a site where every page is about WordPress:
		// the pages about security too, after the ones that say it all
		// (2.17.1).
		$words = explode( ' ', $key );
		if ( count( $out ) < 3 && count( $words ) > 1 ) {
			$best = $out ? (float) min( $out ) : 1.0;
			foreach ( $words as $word ) {
				if ( '' === $word || self::is_context( $word ) ) {
					continue;
				}
				$ws = self::seeds( $word );
				foreach ( $ws ? $rows : array() as $pid => $row ) {
					if ( isset( $out[ (int) $pid ] ) ) {
						continue;
					}
					$s = 0.0;
					foreach ( $ws as $i => $w ) {
						$s += (float) ( $row['v'][ $i ] ?? 0 ) * $w;
					}
					if ( $s > 0.05 ) {
						$out[ (int) $pid ] = round( min( $best * 0.99, $s * 0.5 ), 3 );
					}
				}
			}
		}
		// The home and blog pages mention everything, and are about nothing
		// in particular.
		unset( $out[ (int) get_option( 'page_on_front' ) ], $out[ (int) get_option( 'page_for_posts' ) ] );
		arsort( $out );
		return array_slice( $out, 0, $n, true );
	}

	/**
	 * Every topic, biggest first.
	 *
	 * @return array[]
	 */
	public static function topics(): array {
		return array_values( (array) ( self::part( 'meta' )['topics'] ?? array() ) );
	}

	/**
	 * The topic a page belongs to, or null.
	 *
	 * @param int $post_id Page.
	 * @return array|null
	 */
	public static function topic_of( int $post_id ): ?array {
		$m   = self::part( 'meta' );
		$tid = $m['page_topic'][ $post_id ] ?? null;
		return null === $tid ? null : ( $m['topics'][ $tid ] ?? null );
	}

	/**
	 * A topic's ID by its name, or -1.
	 *
	 * @param string $name Name.
	 * @return int
	 */
	public static function topic_id( string $name ): int {
		$key = DFSEO_AI_Lang::key( $name );
		foreach ( (array) ( self::part( 'meta' )['topics'] ?? array() ) as $tid => $t ) {
			if ( (string) $t['key'] === $key ) {
				return (int) $tid;
			}
		}
		return -1;
	}

	/**
	 * The ideas a page is about, strongest first.
	 *
	 * @param int $post_id Page.
	 * @param int $n       How many.
	 * @return array[] Each: name, key, weight.
	 */
	public static function concepts_of( int $post_id, int $n = 8 ): array {
		$c   = self::part( 'concepts' );
		$p   = self::part( 'pages' );
		$out = array();
		foreach ( (array) ( $p[ $post_id ]['v'] ?? array() ) as $i => $w ) {
			if ( ! isset( $c['keys'][ $i ] ) ) {
				continue;
			}
			$out[] = array(
				'name'   => (string) $c['names'][ $i ],
				'key'    => (string) $c['keys'][ $i ],
				'weight' => round( (float) $w, 3 ),
			);
			if ( count( $out ) >= $n ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Every concept headed somewhere on the site: name, pages and headings.
	 *
	 * @return array[] Each: name, key, pages, shown, heads.
	 */
	public static function headed(): array {
		$c   = self::part( 'concepts' );
		$out = array();
		foreach ( (array) ( $c['keys'] ?? array() ) as $i => $k ) {
			if ( (int) ( $c['heads'][ $i ] ?? 0 ) < 1 ) {
				continue;
			}
			$out[] = array(
				'name'  => (string) $c['names'][ $i ],
				'key'   => (string) $k,
				'pages' => (int) $c['df'][ $i ],
				'shown' => (int) $c['shown'][ $i ],
				'heads' => (int) $c['heads'][ $i ],
			);
		}
		return $out;
	}

	/**
	 * Forget the map.
	 *
	 * @return void
	 */
	public static function forget(): void {
		$n = max( 50, (int) ( self::part( 'meta' )['chunks'] ?? 0 ) );
		for ( $i = 0; $i < $n; $i++ ) {
			delete_option( self::OPT_PAGES . '_' . $i );
		}
		delete_option( self::OPT );
		delete_option( self::OPT_CONCEPTS );
		delete_option( self::OPT_RELATED );
		self::reset_cache();
	}
}
