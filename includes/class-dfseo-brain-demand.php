<?php
/**
 * SEO Brain demand — what people really search for, and where the site
 * stands for it.
 *
 * When a source of search queries is connected (DadsFam SEO Pro reads them
 * from Google Search Console), the Brain learns, page by page, the searches
 * Google already shows each page for: how often, how often it was clicked,
 * and at what position. With that it:
 *
 *  - picks focus keywords people actually type, instead of only phrases
 *    from the page's own text, for pages that have none;
 *  - works on the pages people see most first;
 *  - finds pages close to page one — shown for a search at position 4 to
 *    20 — and says what one or two changes would move them up, with the
 *    clicks a month that could bring;
 *  - spots two of your pages competing for the same search in Google;
 *  - finds pages losing search traffic faster than the rest of the site,
 *    says why (they slipped in the rankings, fewer people search, or fewer
 *    click) and what to do (2.15.0).
 *
 * With no source, nothing changes: the Brain works from your own pages, as
 * before. Nothing is sent anywhere from here.
 *
 * @package DadsFam_SEO
 * @since   2.14.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Search demand, per page.
 */
final class DFSEO_Brain_Demand {

	/** Everything kept. */
	const OPT = 'dfseo_brain_demand';

	/** Read the searches again after this many seconds (12 hours). */
	const TTL = 43200;

	/** After a failed read, try again after this many seconds (1 hour). */
	const RETRY = 3600;

	/** Searches kept per page, and in all. */
	const PER_PAGE = 12;
	const MAX_ROWS = 6000;

	/** Times shown in four weeks before a search is worth a keyword. */
	const MIN_IMPRESSIONS = 10;

	/** Times shown in four weeks before a "close to page one" is worth listing. */
	const OPP_IMPRESSIONS = 40;

	/** Clicks (or visits) in four weeks before a fall is worth a look. */
	const DECAY_MIN = 10;

	/** Share of clicks by position on page one (rounded industry averages). */
	const CTR = array(
		1  => 0.28,
		2  => 0.155,
		3  => 0.11,
		4  => 0.08,
		5  => 0.065,
		6  => 0.05,
		7  => 0.04,
		8  => 0.032,
		9  => 0.027,
		10 => 0.023,
	);

	/**
	 * What is kept, with defaults.
	 *
	 * @return array{pages:array,fetched:int,tried:int,source:string,rows:int}
	 */
	public static function data(): array {
		$d = get_option( self::OPT, array() );
		$d = is_array( $d ) ? $d : array();
		return array_merge(
			array(
				'pages'   => array(),
				'fetched' => 0,
				'tried'   => 0,
				'source'  => '',
				'rows'    => 0,
				'decay'   => array(),
				'decay_t' => 0,
				'decay_r' => 0,
				'decay_s' => array(),
			),
			$d
		);
	}

	/**
	 * Read each page's search totals for the last four weeks and the four
	 * before, and keep the pages losing traffic: down by more than 30%, by
	 * more than the whole site moved, and by more than chance would explain
	 * (2.15.0). Twice a day, in the background.
	 *
	 * @param bool $force Read now whatever the age.
	 * @return bool Whether new totals were read.
	 */
	public static function refresh_decay( bool $force = false ): bool {
		$d   = self::data();
		$now = time();
		if ( ! $force && ( $now - (int) $d['decay_t'] < self::TTL || $now - (int) $d['decay_r'] < self::RETRY ) ) {
			return false;
		}
		$d['decay_r'] = $now;
		// Visit counts a page cache hides fall for every page at once: no page
		// is losing visitors, the counter is (2.18.0).
		if ( ! empty( DFSEO_Brain_Results::source()['blind'] ) ) {
			$d['decay']   = array();
			$d['decay_s'] = array( 'blind' => true );
			$d['decay_t'] = $now;
			update_option( self::OPT, $d, false );
			return false;
		}
		// Search Console's numbers settle after about three days.
		$after  = self::page_totals( gmdate( 'Y-m-d', $now - 30 * DAY_IN_SECONDS ), gmdate( 'Y-m-d', $now - 3 * DAY_IN_SECONDS ) );
		$before = null === $after ? null : self::page_totals( gmdate( 'Y-m-d', $now - 58 * DAY_IN_SECONDS ), gmdate( 'Y-m-d', $now - 31 * DAY_IN_SECONDS ) );
		if ( null === $after || null === $before ) {
			if ( $now - (int) $d['decay_t'] > WEEK_IN_SECONDS ) {
				$d['decay']   = array();
				$d['decay_s'] = array();
			}
			update_option( self::OPT, $d, false );
			return false;
		}
		$d['decay']   = self::find_decay( $before, $after );
		$d['decay_s'] = array(
			'before' => (int) array_sum( array_column( $before, 0 ) ),
			'after'  => (int) array_sum( array_column( $after, 0 ) ),
			'unit'   => (string) ( DFSEO_Brain_Results::source()['unit'] ?? 'clicks' ),
		);
		$d['decay_t'] = $now;
		update_option( self::OPT, $d, false );
		return true;
	}

	/**
	 * Pages that lost search traffic, from two windows of totals.
	 *
	 * @param array $before Post ID => [clicks, impressions, position].
	 * @param array $after  The same, four weeks later.
	 * @return array Post ID => [before, after, expected, impressions before, after, position before, after].
	 */
	public static function find_decay( array $before, array $after ): array {
		$tb   = (int) array_sum( array_column( $before, 0 ) );
		$ta   = (int) array_sum( array_column( $after, 0 ) );
		$site = $tb >= 30 ? $ta / $tb : 1.0; // How the whole site moved.
		$out  = array();
		foreach ( $before as $pid => $b ) {
			if ( (int) $b[0] < self::DECAY_MIN || ! self::eligible( (int) $pid ) ) {
				continue;
			}
			$a        = $after[ $pid ] ?? array( 0, 0, 0.0 );
			$expected = (float) $b[0] * $site;
			if ( $expected <= 0 || (float) $a[0] > 0.7 * $expected || $expected - (float) $a[0] < 5 ) {
				continue;
			}
			// More than chance: the same allowance for noise as the results loop.
			$z = ( (float) $a[0] - $expected ) / sqrt( $expected * DFSEO_Brain_Results::DISPERSION );
			if ( $z > -2.0 ) {
				continue;
			}
			$out[ (int) $pid ] = array( (int) $b[0], (int) $a[0], (int) round( $expected ), (int) $b[1], (int) $a[1], round( (float) $b[2], 1 ), round( (float) $a[2], 1 ) );
		}
		uasort(
			$out,
			static function ( $x, $y ) {
				return ( $y[2] - $y[1] ) <=> ( $x[2] - $x[1] );
			}
		);
		return array_slice( $out, 0, 20, true );
	}

	/**
	 * One window of page totals from the connected source.
	 *
	 * @param string $start First day, Y-m-d.
	 * @param string $end   Last day, Y-m-d.
	 * @return array|null Post ID => [clicks, impressions, position].
	 */
	private static function page_totals( string $start, string $end ): ?array {
		/**
		 * Supply every page's search totals for some days.
		 *
		 * @since 2.15.0
		 *
		 * @param array|null $rows Null when there is nothing to supply.
		 * @param array      $req  { @type string $start Y-m-d. @type string $end Y-m-d. }
		 * @return array|null Rows of { url: string, post_id: int (0 if unknown),
		 *                    clicks: int, impressions: int, position: float }.
		 */
		$rows = apply_filters(
			'dfseo_search_pages',
			null,
			array(
				'start' => $start,
				'end'   => $end,
			)
		);
		if ( ! is_array( $rows ) ) {
			return null;
		}
		$out = array();
		foreach ( $rows as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$pid = (int) ( $r['post_id'] ?? 0 );
			if ( $pid <= 0 ) {
				$pid = self::post_id_for( (string) ( $r['url'] ?? '' ) );
			}
			if ( $pid <= 0 ) {
				continue;
			}
			$c = max( 0, (int) ( $r['clicks'] ?? 0 ) );
			$i = max( 0, (int) ( $r['impressions'] ?? 0 ) );
			$p = (float) ( $r['position'] ?? 0 );
			if ( isset( $out[ $pid ] ) ) {
				// One page under two addresses (with and without "www").
				$o           = $out[ $pid ];
				$ti          = $o[1] + $i;
				$out[ $pid ] = array( $o[0] + $c, $ti, $ti > 0 ? ( $o[2] * $o[1] + $p * $i ) / $ti : $p );
			} else {
				$out[ $pid ] = array( $c, $i, $p );
			}
		}
		return $out;
	}

	/**
	 * Pages losing search traffic, with why and what to do.
	 *
	 * @param int $limit How many.
	 * @return array[]
	 */
	public static function decay( int $limit = 8 ): array {
		$d    = self::data();
		$unit = (string) ( $d['decay_s']['unit'] ?? 'clicks' );
		$out  = array();
		foreach ( (array) $d['decay'] as $pid => $r ) {
			if ( count( $out ) >= $limit ) {
				break;
			}
			$post = get_post( (int) $pid );
			if ( ! $post instanceof WP_Post || ! self::eligible( (int) $pid ) ) {
				continue;
			}
			list( $b, $a, $exp, $ib, $ia, $pb, $pa ) = array_map( 'floatval', array_values( $r ) );
			$advice                                  = array();
			if ( $pb > 0 && $pa > 0 && $pa - $pb >= 1.5 ) {
				$kind = 'slipped';
				/* translators: 1: position before, 2: position now. */
				$why      = sprintf( __( 'It slipped from position %1$s to %2$s in Google: other pages now look like the better answer.', 'dadsfam-seo' ), number_format_i18n( $pb, 1 ), number_format_i18n( $pa, 1 ) );
				$advice[] = __( 'Bring it up to date: facts, prices, screenshots and the year', 'dadsfam-seo' );
				$advice[] = __( 'Answer what people search for today near the top, in two or three plain sentences', 'dadsfam-seo' );
				$advice[] = __( 'Link to it from your newer pages', 'dadsfam-seo' );
			} elseif ( $ib > 0 && $ia <= 0.75 * $ib ) {
				$kind     = 'demand';
				$why      = __( 'Google shows it less often: fewer people search for this right now (a season or a trend), or it is shown for fewer searches.', 'dadsfam-seo' );
				$advice[] = __( 'Check it still covers what people search for now, and add the newer searches as headings', 'dadsfam-seo' );
				$advice[] = __( 'If it is seasonal, refresh it a few weeks before the season starts', 'dadsfam-seo' );
			} elseif ( $ib > 0 ) {
				$kind     = 'clicks';
				$why      = __( 'Google shows it as often as before, but fewer people click: something new may sit above it (an AI answer, ads or videos), or the title and description no longer stand out.', 'dadsfam-seo' );
				$advice[] = __( 'Give it a title and description that promise a clear answer, or a number', 'dadsfam-seo' );
				$advice[] = __( 'Add short, direct answers to the questions it covers, so AI answers quote it and link to it', 'dadsfam-seo' );
			} else {
				$kind     = 'visits';
				$why      = __( 'Fewer visits from search engines than in the four weeks before, and more of a fall than the rest of your site had.', 'dadsfam-seo' );
				$advice[] = __( 'Bring it up to date and answer what people search for today near the top', 'dadsfam-seo' );
				$advice[] = __( 'Connect Google Search Console (PRO, Instant Indexing tab) to see why: rankings, searches and clicks', 'dadsfam-seo' );
			}
			$months = (int) floor( ( time() - (int) get_post_modified_time( 'U', true, $post ) ) / ( 30 * DAY_IN_SECONDS ) );
			$top    = array();
			foreach ( self::queries_for( (int) $pid ) as $q ) {
				$top[] = (string) $q['query'];
				if ( count( $top ) >= 3 ) {
					break;
				}
			}
			$out[] = array(
				'post_id'  => (int) $pid,
				'title'    => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'before'   => (int) $b,
				'after'    => (int) $a,
				'expected' => (int) $exp,
				'change'   => $b > 0 ? (int) round( 100 * ( $a - $b ) / $b ) : 0,
				'position' => array( $pb, $pa ),
				'shown'    => array( (int) $ib, (int) $ia ),
				'unit'     => $unit,
				'kind'     => $kind,
				'why'      => $why,
				'advice'   => $advice,
				'months'   => $months,
				'searches' => $top,
			);
		}
		return $out;
	}

	/**
	 * Read the searches again when the copy on file is old. Background runs
	 * only (the Brain's hourly run): it can take a few seconds.
	 *
	 * @param bool $force Read now whatever the age.
	 * @return bool Whether new searches were read.
	 */
	public static function refresh( bool $force = false ): bool {
		$d   = self::data();
		$now = time();
		if ( ! $force && ( $now - (int) $d['fetched'] < self::TTL || $now - (int) $d['tried'] < self::RETRY ) ) {
			return false;
		}
		/**
		 * Supply the searches Google showed this site's pages for over the
		 * last four weeks.
		 *
		 * @since 2.14.0
		 *
		 * @param array|null $rows Null when there is nothing to supply.
		 * @param array      $req  { @type int $days Days to cover. }
		 * @return array|null Rows of { page: string URL, query: string,
		 *                    clicks: int, impressions: int, position: float }.
		 */
		$rows       = apply_filters( 'dfseo_search_queries', null, array( 'days' => 28 ) );
		$d['tried'] = $now;
		if ( ! is_array( $rows ) ) {
			// Nothing to read with, or the read failed. Old searches are kept
			// for a week, then dropped rather than go on guiding the Brain.
			if ( $now - (int) $d['fetched'] > WEEK_IN_SECONDS ) {
				$d['pages']  = array();
				$d['rows']   = 0;
				$d['source'] = '';
			}
			update_option( self::OPT, $d, false );
			return false;
		}

		$by_url = array();
		foreach ( $rows as $r ) {
			if ( ! is_array( $r ) || empty( $r['page'] ) || ! isset( $r['query'] ) ) {
				continue;
			}
			$q = trim( DFSEO_Analysis::normalise_text( (string) $r['query'] ) );
			if ( '' === $q || strlen( $q ) > 120 ) {
				continue;
			}
			$by_url[ (string) $r['page'] ][] = array(
				$q,
				max( 0, (int) ( $r['clicks'] ?? 0 ) ),
				max( 0, (int) ( $r['impressions'] ?? 0 ) ),
				round( (float) ( $r['position'] ?? 0 ), 1 ),
			);
		}
		$pages = array();
		$kept  = 0;
		foreach ( $by_url as $url => $list ) {
			$pid = self::post_id_for( (string) $url );
			if ( $pid <= 0 ) {
				continue;
			}
			foreach ( $list as $row ) {
				// One page can be listed under two addresses (with and without
				// "www", say): add them up rather than keep two rows.
				$k = $row[0];
				if ( isset( $pages[ $pid ][ $k ] ) ) {
					$old                 = $pages[ $pid ][ $k ];
					$impr                = $old[2] + $row[2];
					$pages[ $pid ][ $k ] = array( $k, $old[1] + $row[1], $impr, $impr > 0 ? round( ( $old[3] * $old[2] + $row[3] * $row[2] ) / $impr, 1 ) : $row[3] );
				} else {
					$pages[ $pid ][ $k ] = $row;
				}
			}
		}
		foreach ( $pages as $pid => $list ) {
			$list = array_values( $list );
			usort(
				$list,
				static function ( $a, $b ) {
					return $b[2] <=> $a[2];
				}
			);
			$pages[ $pid ] = array_slice( $list, 0, self::PER_PAGE );
			$kept         += count( $pages[ $pid ] );
			if ( $kept >= self::MAX_ROWS ) {
				break;
			}
		}
		$src          = DFSEO_Brain_Results::source();
		$d['pages']   = $pages;
		$d['rows']    = $kept;
		$d['fetched'] = $now;
		$d['source']  = (string) ( $src['label'] ?? '' );
		update_option( self::OPT, $d, false );
		return true;
	}

	/**
	 * The post an address belongs to, on this site.
	 *
	 * @param string $url Address as Google lists it.
	 * @return int Post ID, or 0.
	 */
	public static function post_id_for( string $url ): int {
		$url  = (string) preg_replace( '/[#?].*$/', '', $url );
		$home = wp_parse_url( home_url( '/' ) );
		$part = wp_parse_url( $url );
		if ( empty( $part['host'] ) || empty( $home['host'] ) ) {
			return 0;
		}
		// Google may list the www. or the plain form of the address.
		if ( preg_replace( '/^www\./', '', strtolower( (string) $part['host'] ) ) !== preg_replace( '/^www\./', '', strtolower( (string) $home['host'] ) ) ) {
			return 0;
		}
		$path = (string) ( $part['path'] ?? '/' );
		$url  = home_url( $path );
		if ( untrailingslashit( $url ) === untrailingslashit( home_url( '/' ) ) ) {
			return DFSEO_Content::front_page_id();
		}
		return (int) url_to_postid( $url );
	}

	/**
	 * The searches a page is shown for, most seen first.
	 *
	 * @param int $pid Post ID.
	 * @return array[] Each: query, clicks, impressions, position.
	 */
	public static function queries_for( int $pid ): array {
		$out = array();
		foreach ( (array) ( self::data()['pages'][ $pid ] ?? array() ) as $r ) {
			$out[] = array(
				'query'       => (string) $r[0],
				'clicks'      => (int) $r[1],
				'impressions' => (int) $r[2],
				'position'    => (float) $r[3],
			);
		}
		return $out;
	}

	/**
	 * Is a page one to work on: published, public, and not kept out of search
	 * on purpose (noindex, or the shop's cart, checkout and account pages)?
	 *
	 * @param int $pid Post ID.
	 * @return bool
	 */
	private static function eligible( int $pid ): bool {
		return $pid > 0
			&& 'publish' === get_post_status( $pid )
			&& DFSEO_Content::is_scorable( $pid )
			&& ! DFSEO_Content::is_hidden_from_search( $pid );
	}

	/**
	 * How often Google showed a page in four weeks, for ordering work.
	 *
	 * @param int $pid Post ID.
	 * @return int
	 */
	public static function impressions_for( int $pid ): int {
		$n = 0;
		foreach ( (array) ( self::data()['pages'][ $pid ] ?? array() ) as $r ) {
			$n += (int) $r[2];
		}
		return $n;
	}

	/**
	 * A focus keyword for a page that has none, chosen from what people
	 * really search: the search it is shown for most, as long as the page
	 * is about it (every word of it is on the page), no other page targets
	 * it, you have not turned it down, and it is not just your brand name.
	 *
	 * @param int     $pid      Post ID.
	 * @param WP_Post $post     The page.
	 * @param array   $taken    Keywords in use (keyword => post ID).
	 * @param array   $blocked  Phrases that are pieces of keywords in use.
	 * @param array   $rejected Keywords you turned down for this page.
	 * @return array{phrase:string,confidence:float,reason:string,impressions:int}|null
	 */
	public static function keyword_for( int $pid, WP_Post $post, array $taken, array $blocked, array $rejected ): ?array {
		$queries = self::queries_for( $pid );
		if ( ! $queries || ! self::eligible( $pid ) ) {
			return null;
		}
		$text  = DFSEO_Analysis::normalise_text( wp_strip_all_tags( (string) $post->post_title . ' ' . (string) $post->post_excerpt . ' ' . (string) $post->post_content ) );
		$stems = DFSEO_Brain_Text::stems( DFSEO_Brain_Text::words( $text ) );
		$brand = DFSEO_Brain_Text::stems( DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) ) ) );
		$best  = null;
		foreach ( $queries as $q ) {
			$words = DFSEO_Brain_Text::words( $q['query'] );
			$n     = count( $words );
			if ( $n < 2 || $n > 5 || $q['impressions'] < self::MIN_IMPRESSIONS ) {
				continue;
			}
			if ( ( isset( $taken[ $q['query'] ] ) && (int) $taken[ $q['query'] ] !== $pid ) || isset( $blocked[ $q['query'] ] ) || in_array( $q['query'], $rejected, true ) ) {
				continue;
			}
			$topic = array_values(
				array_filter(
					$words,
					static function ( $w ) {
						return ! DFSEO_Brain_Text::is_stop( $w );
					}
				)
			);
			if ( ! $topic ) {
				continue;
			}
			$on_page = 0;
			$branded = 0;
			$need    = array_keys( DFSEO_Brain_Text::stems( $topic ) );
			foreach ( $need as $s ) {
				$on_page += isset( $stems[ $s ] ) ? 1 : 0;
				$branded += isset( $brand[ $s ] ) ? 1 : 0;
			}
			if ( $on_page < count( $need ) || $branded * 2 >= count( $need ) ) {
				continue; // Not about this page, or mostly the brand name.
			}
			$score = $q['impressions'] * ( $q['position'] <= 20 ? 1.0 : 0.5 );
			if ( null === $best || $score > $best[0] ) {
				$best = array( $score, $q );
			}
		}
		if ( null === $best ) {
			return null;
		}
		$q = $best[1];
		return array(
			'phrase'      => $q['query'],
			'confidence'  => $q['impressions'] >= 50 ? 0.9 : 0.8,
			'impressions' => $q['impressions'],
			'reason'      => sprintf(
				/* translators: 1: search phrase, 2: times shown in Google, 3: average position. */
				__( 'People really search for "%1$s": Google showed this page for it %2$s times in the last four weeks, at position %3$s on average. Making it the focus keyword lines the page up with that search.', 'dadsfam-seo' ),
				$q['query'],
				number_format_i18n( $q['impressions'] ),
				number_format_i18n( $q['position'], 1 )
			),
		);
	}

	/**
	 * Expected share of clicks at an average position: this site's own, once
	 * DadsFam AI has learned it from enough searches (2.17.0), otherwise the
	 * industry average.
	 *
	 * @param float $pos Average position.
	 * @return float
	 */
	public static function ctr( float $pos ): float {
		$own = class_exists( 'DFSEO_AI_Learn' ) ? DFSEO_AI_Learn::ctr_at( $pos ) : null;
		if ( null !== $own ) {
			return $own;
		}
		if ( $pos <= 1 ) {
			return self::CTR[1];
		}
		if ( $pos <= 10 ) {
			$lo = (int) floor( $pos );
			$hi = min( 10, $lo + 1 );
			return self::CTR[ $lo ] + ( self::CTR[ $hi ] - self::CTR[ $lo ] ) * ( $pos - $lo );
		}
		if ( $pos <= 20 ) {
			return 0.012 - ( $pos - 10 ) * 0.0006;
		}
		return 0.004;
	}

	/**
	 * Pages shown in Google at position 4 to 20 for a search of two or more
	 * words, often enough to matter: the pages a few more links could move
	 * onto the first screen (2.15.0).
	 *
	 * @return array<int,array{query:string,position:float,impressions:int}>
	 */
	public static function near_page_one(): array {
		$out = array();
		foreach ( (array) self::data()['pages'] as $pid => $rows ) {
			foreach ( $rows as $r ) {
				$pos = (float) $r[3];
				if ( $pos >= 4 && $pos <= 20 && (int) $r[2] >= self::OPP_IMPRESSIONS && count( DFSEO_Brain_Text::words( (string) $r[0] ) ) >= 2 ) {
					$out[ (int) $pid ] = array(
						'query'       => (string) $r[0],
						'position'    => $pos,
						'impressions' => (int) $r[2],
					);
					break; // Its most-seen search in range.
				}
			}
		}
		return $out;
	}

	/**
	 * Pages close to page one: shown for a search at position 4 to 20,
	 * often enough to matter. For each, what is missing on the page and the
	 * clicks a month it could bring at position 3.
	 *
	 * @param int $limit How many.
	 * @return array[]
	 */
	public static function opportunities( int $limit = 12 ): array {
		$cands = array();
		foreach ( (array) self::data()['pages'] as $pid => $rows ) {
			foreach ( $rows as $r ) {
				$pos = (float) $r[3];
				if ( $pos < 4 || $pos > 20 || (int) $r[2] < self::OPP_IMPRESSIONS || count( DFSEO_Brain_Text::words( (string) $r[0] ) ) < 2 ) {
					continue;
				}
				$gain = (int) round( (int) $r[2] * ( self::ctr( 3.0 ) - self::ctr( $pos ) ) );
				if ( $gain < 1 ) {
					continue;
				}
				$cands[] = array( (int) $pid, $r, $gain );
				break; // The page's most-seen search in range only.
			}
		}
		usort(
			$cands,
			static function ( $a, $b ) {
				return $b[2] <=> $a[2];
			}
		);
		$out = array();
		foreach ( $cands as $c ) {
			if ( count( $out ) >= $limit ) {
				break;
			}
			$post = get_post( $c[0] );
			if ( ! $post instanceof WP_Post || ! self::eligible( $c[0] ) ) {
				continue;
			}
			$out[] = array(
				'post_id'     => $c[0],
				'title'       => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'query'       => (string) $c[1][0],
				'clicks'      => (int) $c[1][1],
				'impressions' => (int) $c[1][2],
				'position'    => (float) $c[1][3],
				'gain'        => $c[2],
				'advice'      => self::advice( $post, (string) $c[1][0] ),
			);
		}
		return $out;
	}

	/**
	 * What a page could change to rank better for a search: only what is
	 * missing, most useful first.
	 *
	 * @param WP_Post $post  The page.
	 * @param string  $query The search, normalised.
	 * @return string[]
	 */
	public static function advice( WP_Post $post, string $query, bool $keyed = false ): array {
		$has     = static function ( string $hay ) use ( $query ): bool {
			return self::uses( $hay, $query );
		};
		$out     = array();
		$keyword = DFSEO_Analysis::normalise_text( (string) get_post_meta( $post->ID, '_dfseo_focus_keyword', true ) );
		$title   = (string) get_post_meta( $post->ID, '_dfseo_title', true );
		// A keyword the title already carries is the page's, and a search
		// for one part of the page is no reason to swap it ("what is dmarc"
		// on the SPF, DKIM and DMARC page) (2.17.0).
		$settled = '' !== $keyword && self::uses( $title . ' ' . (string) $post->post_title, $keyword );
		if ( $keyword !== $query && ! $settled && ( '' === $keyword || ! self::uses( $keyword, $query ) || ! self::uses( $query, $keyword ) ) ) {
			$out['keyword'] = '' === $keyword
				? __( 'Make it the focus keyword', 'dadsfam-seo' )
				/* translators: %s: the current focus keyword. */
				: sprintf( __( 'Consider it as the focus keyword (now "%s")', 'dadsfam-seo' ), $keyword );
		}
		$in_title = $has( $title . ' ' . (string) $post->post_title );
		if ( ! $in_title ) {
			$out['title'] = __( 'Put it in the title', 'dadsfam-seo' );
		}
		// A heading for it only when the title does not already say it: the
		// title is the page's main heading (2.17.0).
		$heads = preg_match_all( '/<h[2-6][^>]*>(.*?)<\/h[2-6]>/si', (string) $post->post_content, $m ) ? implode( ' . ', array_map( 'wp_strip_all_tags', $m[1] ) ) : '';
		if ( ! $in_title && ! $has( $heads ) ) {
			$out['heading'] = __( 'Add a heading that uses it, with a short paragraph that answers it', 'dadsfam-seo' );
		}
		if ( ! $has( (string) get_post_meta( $post->ID, '_dfseo_meta_desc', true ) ) ) {
			$out['meta'] = __( 'Use it in the meta description', 'dadsfam-seo' );
		}
		// Pages laid out by a template (a shop page, a theme-built homepage)
		// have no words in the editor to judge: say nothing about depth.
		$words = str_word_count( wp_strip_all_tags( (string) $post->post_content ) );
		if ( $words > 0 && $words < 600 ) {
			/* translators: %d: number of words. */
			$out['depth'] = sprintf( __( 'Add more depth (%d words now; pages that rank usually cover the topic fully)', 'dadsfam-seo' ), $words );
		}
		if ( ! $out ) {
			$out['linked'] = __( 'The page is set up for it: link to it from your other pages that mention it', 'dadsfam-seo' );
		}
		return $keyed ? $out : array_values( $out );
	}

	/**
	 * Does some text use a search the way a reader (and Google) would
	 * recognise it? Its topic words, in order, with at most two small words
	 * between them: "laptop repairs in Cape Town" uses "laptop repairs cape
	 * town"; plurals count too.
	 *
	 * @param string $text  Text.
	 * @param string $query Search, normalised.
	 * @return bool
	 */
	public static function uses( string $text, string $query ): bool {
		// "backup" and "back up", "login" and "log in" are one word to a
		// searcher (2.17.0).
		if ( class_exists( 'DFSEO_AI_Lang' ) ) {
			$text  = DFSEO_AI_Lang::compounds( $text );
			$query = DFSEO_AI_Lang::compounds( $query );
		}
		$need = array();
		foreach ( DFSEO_Brain_Text::words( $query ) as $w ) {
			if ( ! DFSEO_Brain_Text::is_stop( $w ) ) {
				$need[] = DFSEO_Analysis::fold_word( DFSEO_Brain_Text::stem( $w ) );
			}
		}
		if ( ! $need ) {
			return false;
		}
		$have = array();
		foreach ( DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( wp_strip_all_tags( $text ) ) ) as $w ) {
			$have[] = DFSEO_Analysis::fold_word( DFSEO_Brain_Text::stem( $w ) ); // "restoring" uses "restore" (2.17.0).
		}
		$n = count( $have );
		for ( $i = 0; $i < $n; $i++ ) {
			if ( $have[ $i ] !== $need[0] ) {
				continue;
			}
			$at = $i;
			$ok = true;
			for ( $k = 1, $m = count( $need ); $k < $m; $k++ ) {
				$found = false;
				$limit = min( $n - 1, $at + 3 );
				for ( $j = $at + 1; $j <= $limit; $j++ ) {
					if ( $have[ $j ] === $need[ $k ] ) {
						$at    = $j;
						$found = true;
						break;
					}
				}
				if ( ! $found ) {
					$ok = false;
					break;
				}
			}
			if ( $ok ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Searches two or more of your pages are each shown for, splitting
	 * Google's attention between them.
	 *
	 * @param int $limit How many.
	 * @return array[]
	 */
	public static function competing( int $limit = 8 ): array {
		$by_q = array();
		foreach ( (array) self::data()['pages'] as $pid => $rows ) {
			if ( ! self::eligible( (int) $pid ) ) {
				continue;
			}
			foreach ( $rows as $r ) {
				if ( count( DFSEO_Brain_Text::words( (string) $r[0] ) ) < 2 ) {
					continue;
				}
				$by_q[ (string) $r[0] ][ (int) $pid ] = (int) $r[2];
			}
		}
		$out = array();
		foreach ( $by_q as $q => $pages ) {
			$total = array_sum( $pages );
			if ( count( $pages ) < 2 || $total < 100 ) {
				continue;
			}
			arsort( $pages );
			$strong = array_filter(
				$pages,
				static function ( $n ) use ( $total ) {
					return $n >= 0.2 * $total;
				}
			);
			if ( count( $strong ) < 2 ) {
				continue;
			}
			$out[] = array(
				'query'       => (string) $q,
				'impressions' => $total,
				'pages'       => array_map( 'intval', array_keys( $strong ) ),
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['impressions'] <=> $a['impressions'];
			}
		);
		return array_slice( $out, 0, max( 0, $limit ) );
	}

	/**
	 * Questions people ask Google that a page is shown for but does not
	 * answer under a heading of its own (answer engines, AEO): the question
	 * as a heading with a short, direct answer below it is what answer boxes
	 * and AI assistants quote.
	 *
	 * @param int $limit How many.
	 * @return array[]
	 */
	public static function questions( int $limit = 10 ): array {
		$starts = array( 'what', 'how', 'why', 'when', 'where', 'who', 'which', 'can', 'does', 'do', 'is', 'are', 'should', 'will' );
		$cands  = array();
		foreach ( (array) self::data()['pages'] as $pid => $rows ) {
			foreach ( $rows as $r ) {
				$words = DFSEO_Brain_Text::words( (string) $r[0] );
				if ( count( $words ) < 3 || ! in_array( $words[0], $starts, true ) || (int) $r[2] < 20 ) {
					continue;
				}
				$cands[] = array( (int) $pid, $r );
			}
		}
		usort(
			$cands,
			static function ( $a, $b ) {
				return (int) $b[1][2] <=> (int) $a[1][2];
			}
		);
		$out = array();
		foreach ( $cands as $c ) {
			if ( count( $out ) >= $limit ) {
				break;
			}
			$post = get_post( $c[0] );
			if ( ! $post instanceof WP_Post || ! self::eligible( $c[0] ) ) {
				continue;
			}
			$heads = preg_match_all( '/<h[2-6][^>]*>(.*?)<\/h[2-6]>/si', (string) $post->post_content, $m ) ? implode( ' . ', array_map( 'wp_strip_all_tags', $m[1] ) ) : '';
			// The title is the page's main heading: a page called "What Is an
			// SSL Certificate?" answers that question with all of it (2.17.0).
			if ( self::uses( $heads . ' . ' . (string) $post->post_title, (string) $c[1][0] ) ) {
				continue; // Answered under its own heading already.
			}
			$out[] = array(
				'post_id'     => $c[0],
				'title'       => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'question'    => (string) $c[1][0],
				'impressions' => (int) $c[1][2],
				'position'    => (float) $c[1][3],
			);
		}
		return $out;
	}

	/**
	 * What AI answer engines do with the site (GEO): visitors AI assistants
	 * sent, and the pages AI crawlers read most, flagging the ones that are
	 * hard for them to quote (a low GEO score). Needs a source of visit
	 * counts, such as DadsFam SEO Pro's.
	 *
	 * @return array
	 */
	public static function ai_activity(): array {
		/**
		 * Supply what AI answer engines did on the site over the last weeks.
		 *
		 * @since 2.14.0
		 *
		 * @param array|null $activity Null when there is nothing to supply.
		 * @param array      $req      { @type int $days Days to cover. }
		 * @return array|null {
		 *     @type int   $days       Days covered.
		 *     @type array $referrals  Post ID => visits sent by AI assistants.
		 *     @type array $assistants Assistant name => visits.
		 *     @type array $crawled    Post ID => AI crawler visits.
		 *     @type array $bots       Crawler name => visits.
		 * }
		 */
		$a = apply_filters( 'dfseo_ai_activity', null, array( 'days' => 28 ) );
		if ( ! is_array( $a ) ) {
			return array();
		}
		$pages = static function ( array $map, bool $advise ): array {
			arsort( $map );
			$out = array();
			foreach ( $map as $pid => $n ) {
				if ( count( $out ) >= 8 ) {
					break;
				}
				$pid = (int) $pid;
				if ( (int) $n <= 0 || ! self::eligible( $pid ) ) {
					continue;
				}
				$geo   = get_post_meta( $pid, '_dfseo_geo_score', true );
				$out[] = array(
					'post_id' => $pid,
					'title'   => html_entity_decode( wp_strip_all_tags( get_the_title( $pid ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
					'visits'  => (int) $n,
					'geo'     => '' === (string) $geo ? null : (int) $geo,
					'weak'    => $advise && '' !== (string) $geo && (int) $geo < 60,
				);
			}
			return $out;
		};
		$bots  = array_map( 'intval', (array) ( $a['bots'] ?? array() ) );
		$asst  = array_map( 'intval', (array) ( $a['assistants'] ?? array() ) );
		arsort( $bots );
		arsort( $asst );
		return array(
			'days'       => (int) ( $a['days'] ?? 28 ),
			'sent'       => array_sum( array_map( 'intval', (array) ( $a['referrals'] ?? array() ) ) ),
			'assistants' => $asst,
			'bots'       => $bots,
			'referred'   => $pages( (array) ( $a['referrals'] ?? array() ), false ),
			'crawled'    => $pages( (array) ( $a['crawled'] ?? array() ), true ),
		);
	}

	/**
	 * In short, for the Brain's screen and AI assistants.
	 *
	 * @return array
	 */
	public static function summary(): array {
		$d = self::data();
		return array(
			'source'        => (string) $d['source'],
			'read'          => (int) $d['fetched'],
			'pages'         => count( (array) $d['pages'] ),
			'searches'      => (int) $d['rows'],
			'opportunities' => $d['pages'] ? self::opportunities() : array(),
			'competing'     => $d['pages'] ? self::competing() : array(),
			'questions'     => $d['pages'] ? self::questions() : array(),
			'ai'            => self::ai_activity(),
			'decay'         => self::decay(),
			'decay_ready'   => (int) $d['decay_t'] > 0,
			'decay_site'    => (array) $d['decay_s'],
		);
	}
}
