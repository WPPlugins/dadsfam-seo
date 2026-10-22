<?php
/**
 * DadsFam AI — the Engine.
 *
 * Runs DadsFam AI inside the SEO Brain's background cycle: it rebuilds the
 * Mind (the site's map of ideas) when it is stale or the site changed, learns
 * from search results when there are new ones, and answers the Brain's
 * questions about the whole site — which topics have no page of their own,
 * which pages do not link to their topic's main page, and which pages say
 * nearly the same thing as another.
 *
 * Everything runs on this server. DadsFam AI makes no outside calls, needs
 * no key or account, and costs nothing to run.
 *
 * @package DadsFam_SEO
 * @since   2.17.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs and reports on DadsFam AI.
 */
final class DFSEO_AI_Engine {

	/** Rebuild the Mind after this many seconds, or sooner when pages change. */
	const MIND_EVERY = 21600;

	/** Pages that share this many of 64 sampled phrases are compared closely. */
	const DUPE_SHARED = 24;

	/** Overlap (Jaccard) from which two pages count as saying nearly the same. */
	const DUPE_OVERLAP = 0.8;

	/** Phrases sampled per page for the near-duplicate check. */
	const SKETCH = 64;

	/**
	 * Learn: rebuild the Mind when needed, and learn from search results.
	 * Called by the Brain at the end of a full pass.
	 *
	 * @param array $pages Brain pages.
	 * @param array $graph Brain graph.
	 * @param array $model Brain model.
	 * @param bool  $force Rebuild now.
	 * @return array What was done.
	 */
	public static function learn( array $pages, array $graph = array(), array $model = array(), bool $force = false ): array {
		$out = array(
			'mind'  => false,
			'learn' => false,
		);
		// WordPress's own sample posts say nothing about the site, and nor do
		// pages kept out of search, the pages of a web app (log in, cart) or
		// the site's own pages: Contact is never a topic's main page (2.17.1).
		$skip = array_flip( array_merge( DFSEO_Content::hidden_ids(), array_keys( DFSEO_Content::app_pages() ), DFSEO_Content::site_page_ids() ) );
		foreach ( $pages as $pid => $p ) {
			if ( isset( $skip[ (int) $pid ] ) ) {
				unset( $pages[ $pid ] );
				continue;
			}
			if ( in_array( (string) ( $p['slug'] ?? '' ), array( 'hello-world', 'sample-page' ), true ) ) {
				$post = get_post( (int) $pid );
				if ( $post instanceof WP_Post && DFSEO_Brain::is_demo_content( $post ) ) {
					unset( $pages[ $pid ] );
				}
			}
		}
		if ( $pages ) {
			$noindex = self::noindexed( array_keys( $pages ) );
			foreach ( $noindex as $pid ) {
				unset( $pages[ $pid ] );
			}
			// Each page's focus keyword: what its owner says it is about.
			foreach ( self::meta_values( array_keys( $pages ), '_dfseo_focus_keyword' ) as $pid => $kw ) {
				$pages[ $pid ]['kw'] = DFSEO_Analysis::normalise_text( (string) $kw );
			}
		}
		$stats = DFSEO_AI_Mind::stats();
		$was   = (int) $stats['pages'];
		$now   = count( $pages );
		$moved = $was > 0 ? abs( $now - $was ) / $was : 1.0;
		if ( $force || (int) $stats['built'] < time() - self::MIND_EVERY || $moved >= 0.1 ) {
			DFSEO_AI_Mind::learn( $pages, $graph, $model );
			self::learn_furniture( array_keys( $pages ) );
			$out['mind'] = true;
		}
		$out['learn'] = DFSEO_AI_Learn::maybe_learn( $graph, $force );
		DFSEO_AI_Writer::reset();
		return $out;
	}

	/** Option holding the sentences many pages share (furniture). */
	const FURNITURE = 'dfseo_ai_furniture';

	/**
	 * The sentences three or more pages share, their names taken out: a
	 * notice every product post carries, a line every service page ends
	 * with (2.17.1). Read in batches, and only for as long as it takes:
	 * what was counted by then is kept.
	 *
	 * @param int[] $ids Pages.
	 * @return void
	 */
	public static function learn_furniture( array $ids ): void {
		global $wpdb;
		$count = array();
		$until = microtime( true ) + 4.0;
		foreach ( array_chunk( array_slice( array_map( 'intval', $ids ), 0, 3000 ), 100 ) as $chunk ) {
			if ( microtime( true ) > $until ) {
				break;
			}
			$in   = implode( ', ', array_fill( 0, count( $chunk ), '%d' ) );
			$sql  = "SELECT ID, post_content FROM {$wpdb->posts} WHERE ID IN ($in)";
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $chunk ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one read per 100 pages; $in is only %d placeholders, prepared here.
			foreach ( (array) $rows as $r ) {
				$seen = array();
				foreach ( array_slice( DFSEO_AI_Lang::sentences( DFSEO_Brain_Text::readable( (string) $r->post_content ), 4 ), 0, 300 ) as $sent ) {
					$k = DFSEO_AI_Writer::furniture_key( (string) $sent );
					if ( '' !== $k && ! isset( $seen[ $k ] ) ) {
						$seen[ $k ]  = true;
						$count[ $k ] = ( $count[ $k ] ?? 0 ) + 1;
					}
				}
			}
		}
		$keep = array_filter(
			$count,
			static function ( $n ) {
				return $n >= 3;
			}
		);
		arsort( $keep );
		if ( class_exists( 'DFSEO_Brain_Health' ) && ! DFSEO_Brain_Health::owns() ) {
			return; // A run that lost its place writes nothing (2.18.0).
		}
		update_option( self::FURNITURE, array_slice( $keep, 0, 500, true ), false );
	}

	/**
	 * One field of many pages, in a few queries.
	 *
	 * @param int[]  $ids Pages.
	 * @param string $key Field.
	 * @return array<int,string>
	 */
	private static function meta_values( array $ids, string $key ): array {
		global $wpdb;
		$out = array();
		foreach ( array_chunk( array_map( 'intval', $ids ), 500 ) as $chunk ) {
			$in   = implode( ', ', array_fill( 0, count( $chunk ), '%d' ) );
			$sql  = "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id IN ($in)";
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( $key ), $chunk ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one indexed read per 500 pages; $in is only %d placeholders, prepared here.
			foreach ( (array) $rows as $r ) {
				$out[ (int) $r->post_id ] = (string) $r->meta_value;
			}
		}
		return $out;
	}

	/**
	 * Pages set to noindex in DadsFam SEO.
	 *
	 * @param int[] $ids Pages.
	 * @return int[]
	 */
	private static function noindexed( array $ids ): array {
		global $wpdb;
		$out = array();
		foreach ( array_chunk( array_map( 'intval', $ids ), 500 ) as $chunk ) {
			$in  = implode( ', ', array_fill( 0, count( $chunk ), '%d' ) );
			$sql = "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_dfseo_noindex' AND meta_value = '1' AND post_id IN ($in)";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one indexed read per 500 pages; $in is only %d placeholders, prepared here.
			$out = array_merge( $out, array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( $sql, $chunk ) ) ) );
		}
		return $out;
	}

	/**
	 * Rebuild everything on the next full pass.
	 *
	 * @return void
	 */
	public static function relearn(): void {
		self::forget();
	}

	/**
	 * Forget the Mind and what was learned from search results.
	 *
	 * @return void
	 */
	public static function forget(): void {
		DFSEO_AI_Mind::forget();
		delete_option( self::FURNITURE );
		delete_option( DFSEO_AI_Learn::OPT );
		delete_transient( 'dfseo_ai_style' );
		delete_transient( 'dfseo_ai_spelling_learned' );
	}

	/**
	 * The Brain's pages, for calls made outside its cycle.
	 *
	 * @return array
	 */
	public static function brain_pages(): array {
		return DFSEO_Brain::instance()->learned_pages();
	}

	/**
	 * What DadsFam AI knows and how it runs, for the Brain's screen and AI
	 * assistants.
	 *
	 * @return array
	 */
	public static function status(): array {
		$topics = array();
		foreach ( array_slice( DFSEO_AI_Mind::topics(), 0, 12 ) as $t ) {
			$others   = max( 0, (int) $t['size'] - 1 );
			$linked   = count( (array) $t['to'] );
			$topics[] = array(
				'name'     => (string) $t['name'],
				'label'    => (string) $t['label'],
				'size'     => (int) $t['size'],
				'pillar'   => (int) $t['pillar'],
				'title'    => html_entity_decode( wp_strip_all_tags( get_the_title( (int) $t['pillar'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'url'      => (string) get_permalink( (int) $t['pillar'] ),
				'linked'   => $linked,
				'others'   => $others,
				'unlinked' => count( (array) $t['unlinked'] ),
				'share'    => $others > 0 ? round( $linked / $others, 2 ) : 1.0,
			);
		}
		$learn = DFSEO_AI_Learn::summary();
		unset( $learn['curve'] );
		return array(
			'runs_on'  => 'server',
			'outside'  => false,
			'mind'     => DFSEO_AI_Mind::stats(),
			'topics'   => $topics,
			'learn'    => $learn,
			'spelling' => DFSEO_AI_Lang::spelling(),
			'style'    => DFSEO_AI_Writer::site_style(),
		);
	}

	/**
	 * Gaps in the site: topics whose pages do not link to their main page,
	 * and ideas the site writes about under headings on several pages with no
	 * page of their own.
	 *
	 * @param int $n How many of each.
	 * @return array{links:array,missing:array}
	 */
	public static function gaps( int $n = 6 ): array {
		$links = array();
		foreach ( DFSEO_AI_Mind::topics() as $t ) {
			$un = (array) $t['unlinked'];
			if ( ! $un || (int) $t['size'] < 3 ) {
				continue;
			}
			$links[] = array(
				'topic'    => (string) $t['label'],
				'pillar'   => (int) $t['pillar'],
				'title'    => html_entity_decode( wp_strip_all_tags( get_the_title( (int) $t['pillar'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'unlinked' => array_slice( array_map( 'intval', $un ), 0, 8 ),
				'missing'  => count( $un ),
				'size'     => (int) $t['size'],
			);
			if ( count( $links ) >= $n ) {
				break;
			}
		}
		// Ideas headed on two or more pages that no page is about: not in any
		// title and not anyone's focus keyword.
		$covered = self::covered_keys();
		$missing = array();
		$docs    = (int) ( DFSEO_AI_Mind::stats()['pages'] ?? 0 );
		$frame   = array_flip( array_map( array( 'DFSEO_AI_Lang', 'stem' ), DFSEO_AI_Mind::FRAME ) );
		foreach ( DFSEO_AI_Mind::headed() as $c ) {
			if ( (int) $c['heads'] < 2 || isset( $covered[ $c['key'] ] ) || false === strpos( (string) $c['key'], ' ' ) || DFSEO_AI_Mind::weak_phrase( (string) $c['name'] ) ) {
				continue;
			}
			// A subject, not a heading every page has ("Common questions",
			// "How to get started with …") or a template word ("best …",
			// "… tips") (2.17.0).
			$stems = explode( ' ', (string) $c['key'] );
			if ( ! DFSEO_AI_Mind::nameable( (string) $c['name'] ) || ( $docs >= 20 && (int) $c['heads'] > 0.25 * $docs ) || isset( $frame[ $stems[0] ] ) || isset( $frame[ (string) end( $stems ) ] ) ) {
				continue;
			}
			$on      = array_map( 'intval', array_keys( DFSEO_AI_Mind::pages_about( (string) $c['name'], 3 ) ) );
			$context = '';
			foreach ( $on as $pid ) {
				$context .= ' ' . DFSEO_AI_Lang::normal( (string) get_post_field( 'post_content', $pid, 'raw' ) );
			}
			$missing[] = array(
				'name'  => DFSEO_AI_Lang::sentence_case( DFSEO_Brain_Text::title_case_from( (string) $c['name'], $context ), $context ),
				'key'   => (string) $c['key'],
				'heads' => (int) $c['heads'],
				'pages' => (int) $c['pages'],
				'on'    => $on,
			);
		}
		usort(
			$missing,
			static function ( $a, $b ) {
				return array( $b['heads'], $b['pages'] ) <=> array( $a['heads'], $a['pages'] );
			}
		);
		return array(
			'links'   => $links,
			'missing' => array_slice( $missing, 0, $n ),
		);
	}

	/**
	 * Every idea some page is about: the one-, two- and three-word keys in
	 * any title or focus keyword.
	 *
	 * @return array<string,bool>
	 */
	private static function covered_keys(): array {
		global $wpdb;
		$out   = array();
		$types = DFSEO_Brain::post_types();
		if ( ! $types ) {
			return $out;
		}
		$in   = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$sql  = "SELECT p.post_title, m.meta_value AS kw FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_dfseo_focus_keyword' WHERE p.post_status = 'publish' AND p.post_type IN ($in) LIMIT 5000";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $types ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one read; $in is only %s placeholders, prepared here.
		foreach ( (array) $rows as $r ) {
			foreach ( array( (string) $r->post_title, (string) $r->kw ) as $text ) {
				$s = DFSEO_AI_Lang::stems_of( $text );
				$c = count( $s );
				for ( $i = 0; $i < $c; $i++ ) {
					for ( $len = 1; $len <= 3 && $i + $len <= $c; $len++ ) {
						$out[ implode( ' ', array_slice( $s, $i, $len ) ) ] = true;
					}
				}
			}
		}
		return $out;
	}

	/**
	 * A page's most used words (stopwords, numbers and everyday web words
	 * left out), with how often each is used; title words count extra. Kept
	 * with the Brain's fingerprint of the page.
	 *
	 * @param WP_Post $post The page (as the Brain reads it).
	 * @param int     $keep How many words.
	 * @return array<string,int>
	 */
	public static function word_bag( WP_Post $post, int $keep = 40 ): array {
		$count = array();
		foreach ( DFSEO_Brain_Text::words( DFSEO_Brain_Text::plain( (string) $post->post_content ) ) as $w ) {
			if ( strlen( $w ) < 3 || is_numeric( $w ) || DFSEO_Brain_Text::is_stop( $w ) || DFSEO_AI_Mind::weak_phrase( $w ) ) {
				continue;
			}
			$count[ $w ] = ( $count[ $w ] ?? 0 ) + 1;
		}
		foreach ( DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( wp_strip_all_tags( (string) $post->post_title ) ) ) as $w ) {
			if ( strlen( $w ) >= 3 && ! is_numeric( $w ) && ! DFSEO_Brain_Text::is_stop( $w ) && ! DFSEO_AI_Mind::weak_phrase( $w ) ) {
				$count[ $w ] = ( $count[ $w ] ?? 0 ) + 3;
			}
		}
		arsort( $count );
		return array_slice( $count, 0, $keep, true );
	}

	/**
	 * A sample of a page's five-word phrases (the 64 smallest hashes), for
	 * finding pages that say nearly the same thing. Kept with the Brain's
	 * fingerprint of the page.
	 *
	 * @param string $html Page content.
	 * @return array{0:int[],1:int} [ sample, phrases on the page ]
	 */
	public static function sketch( string $html ): array {
		$words = DFSEO_Brain_Text::words( DFSEO_Brain_Text::plain( $html ) );
		$n     = count( $words );
		if ( $n < 34 ) {
			return array( array(), 0 );
		}
		$set = array();
		for ( $i = 0; $i + 5 <= $n; $i++ ) {
			$set[ crc32( implode( ' ', array_slice( $words, $i, 5 ) ) ) ] = true;
		}
		$hashes = array_keys( $set );
		sort( $hashes );
		return array( array_slice( $hashes, 0, self::SKETCH ), count( $hashes ) );
	}

	/**
	 * Pages that say nearly the same thing: groups of pages whose five-word
	 * phrases overlap by 80% or more. Google tends to show only one of them,
	 * and may choose the wrong one. The first page in each group is the one
	 * the site treats as most important — the one to keep.
	 *
	 * @param int   $n     Groups.
	 * @param array $pages Brain pages (loaded when empty).
	 * @param array $graph Brain graph.
	 * @return array[] Each: ids, size, overlap, keep.
	 */
	public static function near_duplicates( int $n = 6, array $pages = array(), array $graph = array() ): array {
		if ( ! $pages ) {
			$pages = self::brain_pages();
			$graph = DFSEO_Brain::graph();
		}
		$hidden = array_flip( class_exists( 'DFSEO_Content' ) ? DFSEO_Content::hidden_ids() : array() );
		$sk     = array();
		foreach ( $pages as $pid => $p ) {
			$k = (array) ( $p['fp']['k'] ?? array() );
			if ( count( $k ) < 16 || isset( $hidden[ (int) $pid ] ) ) {
				continue;
			}
			$sk[ (int) $pid ] = array_map( 'intval', $k );
		}
		if ( count( $sk ) < 2 ) {
			return array();
		}
		// Sampled phrases that many pages share are the site's own furniture
		// (a footer line, a standard paragraph): they say nothing.
		$index = array();
		foreach ( $sk as $pid => $k ) {
			foreach ( $k as $h ) {
				$index[ $h ][] = $pid;
			}
		}
		$cap   = max( 20, (int) ceil( 0.2 * count( $sk ) ) );
		$pairs = array();
		foreach ( $sk as $pid => $k ) {
			$cnt = array();
			foreach ( $k as $h ) {
				$list = $index[ $h ];
				if ( count( $list ) > $cap ) {
					continue;
				}
				foreach ( $list as $other ) {
					if ( $other > $pid ) {
						$cnt[ $other ] = ( $cnt[ $other ] ?? 0 ) + 1;
					}
				}
			}
			foreach ( $cnt as $other => $shared ) {
				if ( $shared < min( self::DUPE_SHARED, (int) floor( 0.375 * min( count( $k ), count( $sk[ $other ] ) ) ) ) ) {
					continue;
				}
				$j = self::overlap( $k, $sk[ $other ] );
				if ( $j >= self::DUPE_OVERLAP ) {
					$pairs[] = array( $pid, (int) $other, $j );
				}
			}
		}
		if ( ! $pairs ) {
			return array();
		}
		// Group them (union–find).
		$parent = array();
		$find   = static function ( int $x ) use ( &$parent ): int {
			while ( isset( $parent[ $x ] ) && $parent[ $x ] !== $x ) {
				$parent[ $x ] = $parent[ $parent[ $x ] ] ?? $parent[ $x ];
				$x            = $parent[ $x ];
			}
			return $x;
		};
		foreach ( $pairs as $p ) {
			$parent[ $p[0] ] = $parent[ $p[0] ] ?? $p[0];
			$parent[ $p[1] ] = $parent[ $p[1] ] ?? $p[1];
			$a               = $find( $p[0] );
			$b               = $find( $p[1] );
			if ( $a !== $b ) {
				$parent[ max( $a, $b ) ] = min( $a, $b );
			}
		}
		$groups = array();
		$sum    = array();
		foreach ( $pairs as $p ) {
			$root                     = $find( $p[0] );
			$groups[ $root ][ $p[0] ] = true;
			$groups[ $root ][ $p[1] ] = true;
			$sum[ $root ]             = array( ( $sum[ $root ][0] ?? 0.0 ) + $p[2], ( $sum[ $root ][1] ?? 0 ) + 1 );
		}
		$out = array();
		foreach ( $groups as $root => $members ) {
			$ids = array_map( 'intval', array_keys( $members ) );
			usort(
				$ids,
				static function ( $x, $y ) use ( $graph ) {
					return array( (int) ( $graph[ $y ][0] ?? 0 ), (int) ( $graph[ $y ][1] ?? 0 ), $x ) <=> array( (int) ( $graph[ $x ][0] ?? 0 ), (int) ( $graph[ $x ][1] ?? 0 ), $y );
				}
			);
			$out[] = array(
				'ids'     => $ids,
				'size'    => count( $ids ),
				'overlap' => round( $sum[ $root ][0] / max( 1, $sum[ $root ][1] ), 2 ),
				'keep'    => $ids[0],
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return array( $b['size'], $b['overlap'] ) <=> array( $a['size'], $a['overlap'] );
			}
		);
		return array_slice( $out, 0, $n );
	}

	/**
	 * How much two pages' phrases overlap (Jaccard), estimated from their
	 * samples: of the smallest hashes of both together, the share both have.
	 *
	 * @param int[] $a Sample, sorted.
	 * @param int[] $b Sample, sorted.
	 * @return float
	 */
	public static function overlap( array $a, array $b ): float {
		$k     = min( count( $a ), count( $b ) );
		$union = array_unique( array_merge( $a, $b ) );
		sort( $union );
		$union = array_slice( $union, 0, $k );
		if ( ! $union ) {
			return 0.0;
		}
		$fa   = array_flip( $a );
		$fb   = array_flip( $b );
		$both = 0;
		foreach ( $union as $h ) {
			if ( isset( $fa[ $h ], $fb[ $h ] ) ) {
				++$both;
			}
		}
		return round( $both / count( $union ), 3 );
	}
}
