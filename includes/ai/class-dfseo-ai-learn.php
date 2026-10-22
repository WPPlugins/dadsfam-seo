<?php
/**
 * DadsFam AI — Learn: what works on THIS site, from its own search results.
 *
 * When a source of search data is connected (DadsFam SEO Pro with Google
 * Search Console), DadsFam AI stops relying on industry averages and learns
 * from the site itself:
 *
 *  - ITS CLICK CURVE: the share of people who click at each position in
 *    Google, for this site's own (non-brand) searches. Blended with the
 *    industry curve until there is enough data (a Bayesian prior), and kept
 *    falling with position (pool-adjacent-violators), so a few lucky clicks
 *    never teach it that position 9 beats position 3.
 *  - EACH PAGE'S PULL: how many more (or fewer) clicks a page gets than its
 *    positions would predict.
 *  - WHAT WORKS: which kinds of titles and descriptions earn more clicks
 *    here (a number, a question, the brand first…), tested with Welch's
 *    t-test; whether longer or better-linked pages rank higher (Spearman);
 *    and what its own past changes did (from the results loop).
 *
 * What it learns feeds straight back into what DadsFam AI writes: titles and
 * descriptions are scored by it. Nothing is sent anywhere.
 *
 * @package DadsFam_SEO
 * @since   2.17.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site-specific learning from search results.
 */
final class DFSEO_AI_Learn {

	/** Everything learned (not autoloaded). */
	const OPT = 'dfseo_ai_learn';

	/** Learn again after this many seconds. */
	const EVERY = 43200;

	/** Weight of the industry curve, in impressions; impressions before the curve is the site's own. */
	const CURVE_PRIOR = 300;
	const CURVE_MIN   = 1000;

	/** Impressions before a page's pull is measured; pages per group before a trait is judged. */
	const PAGE_MIN  = 100;
	const GROUP_MIN = 5;

	/** Pseudo-pages that pull an effect towards zero, and the largest effect believed. */
	const PRIOR = 3;
	const CAP   = 0.25;

	/** Position buckets: 1–10 one each, then 11–15, 16–20, 21 and lower. */
	const BUCKETS = array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13 );

	/** Title words that promise something. */
	const POWER = array( 'best', 'free', 'guide', 'easy', 'ultimate', 'complete', 'top', 'new', 'proven', 'fast', 'cheap', 'affordable', 'simple', 'quick', 'expert', 'official', 'save', 'now', 'today' );

	/**
	 * What is stored.
	 *
	 * @return array
	 */
	public static function data(): array {
		$d = get_option( self::OPT, array() );
		return is_array( $d ) ? $d : array();
	}

	// ─── Learning ───────────────────────────────────────────────────────────

	/**
	 * Learn again when it is time.
	 *
	 * @param array $graph Brain graph (links in, for the link correlation).
	 * @param bool  $force Learn now.
	 * @return bool Whether it learned.
	 */
	public static function maybe_learn( array $graph = array(), bool $force = false ): bool {
		$d = self::data();
		if ( ! $force && time() - (int) ( $d['built'] ?? 0 ) < self::EVERY ) {
			return false;
		}
		self::learn( $graph );
		return true;
	}

	/**
	 * Learn everything from the searches on file.
	 *
	 * @param array $graph Brain graph.
	 * @return array What was learned.
	 */
	public static function learn( array $graph = array() ): array {
		$pages = class_exists( 'DFSEO_Brain_Demand' ) ? (array) DFSEO_Brain_Demand::data()['pages'] : array();
		$brand = self::brand_stems();
		$curve = self::build_curve( $pages, $brand );
		$out   = array(
			'built'       => time(),
			'curve'       => $curve['curve'],
			'curve_n'     => $curve['n'],
			'impressions' => $curve['impressions'],
			'clicks'      => $curve['clicks'],
			'ready'       => $curve['impressions'] >= self::CURVE_MIN,
			'factor'      => $curve['factor'],
			'pages'       => array(),
			'traits'      => array(),
			'corr'        => array(),
			'experiments' => self::experiments(),
		);
		if ( $out['ready'] ) {
			$out['pages']  = self::observe( $pages, $brand, $curve['curve'] );
			$out['traits'] = self::compare( $out['pages'] );
			$out['corr']   = self::correlations( $pages, $out['pages'], $graph );
		}
		// Never over a fresh start a newer run made (2.18.0).
		if ( class_exists( 'DFSEO_Brain_Health' ) && ! DFSEO_Brain_Health::owns() ) {
			return $out;
		}
		update_option( self::OPT, $out, false );
		return $out;
	}

	/**
	 * Stems of the site's name: searches made of them are people looking for
	 * the site itself, and they click far more than anyone else.
	 *
	 * @return array<string,bool>
	 */
	private static function brand_stems(): array {
		$name = html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$out  = array();
		foreach ( DFSEO_AI_Lang::stems_of( $name ) as $s ) {
			$out[ $s ] = true;
		}
		// "DadsFam" is also searched as "dads fam".
		$squashed = strtolower( (string) preg_replace( '/[^a-z0-9]/i', '', $name ) );
		if ( strlen( $squashed ) >= 4 ) {
			$out[ $squashed ] = true;
		}
		return $out;
	}

	/**
	 * Is a search someone looking for the site by name?
	 *
	 * @param string $query Search.
	 * @param array  $brand Brand stems.
	 * @return bool
	 */
	public static function is_brand( string $query, array $brand ): bool {
		if ( ! $brand ) {
			return false;
		}
		$stems = DFSEO_AI_Lang::stems_of( $query );
		if ( ! $stems ) {
			return false;
		}
		$hit = 0;
		foreach ( $stems as $s ) {
			$hit += isset( $brand[ $s ] ) ? 1 : 0;
		}
		$squashed = strtolower( (string) preg_replace( '/[^a-z0-9]/i', '', $query ) );
		foreach ( array_keys( $brand ) as $b ) {
			if ( strlen( (string) $b ) >= 5 && false !== strpos( $squashed, (string) $b ) ) {
				return true;
			}
		}
		return $hit * 2 >= count( $stems );
	}

	/**
	 * The bucket a position falls in.
	 *
	 * @param float $pos Average position.
	 * @return int
	 */
	private static function bucket( float $pos ): int {
		if ( $pos < 10.5 ) {
			return max( 1, (int) round( $pos ) );
		}
		if ( $pos < 15.5 ) {
			return 11;
		}
		return $pos < 20.5 ? 12 : 13;
	}

	/**
	 * The industry curve for a bucket.
	 *
	 * @param int $b Bucket.
	 * @return float
	 */
	private static function prior( int $b ): float {
		if ( $b <= 10 ) {
			return self::industry( (float) $b );
		}
		return 11 === $b ? self::industry( 13.0 ) : ( 12 === $b ? self::industry( 18.0 ) : self::industry( 25.0 ) );
	}

	/**
	 * The site's click curve: clicks over impressions per position bucket,
	 * blended with the industry curve and kept falling with position.
	 *
	 * @param array $pages Searches per page.
	 * @param array $brand Brand stems.
	 * @return array{curve:array,n:array,impressions:int,clicks:int,factor:float}
	 */
	public static function build_curve( array $pages, array $brand ): array {
		$clicks = array_fill_keys( self::BUCKETS, 0 );
		$impr   = array_fill_keys( self::BUCKETS, 0 );
		foreach ( $pages as $rows ) {
			foreach ( (array) $rows as $r ) {
				$pos = (float) ( $r[3] ?? 0 );
				if ( $pos <= 0 || (int) ( $r[2] ?? 0 ) <= 0 || self::is_brand( (string) $r[0], $brand ) ) {
					continue;
				}
				$b             = self::bucket( $pos );
				$clicks[ $b ] += max( 0, (int) $r[1] );
				$impr[ $b ]   += (int) $r[2];
			}
		}
		$rate   = array();
		$weight = array();
		foreach ( self::BUCKETS as $b ) {
			$rate[ $b ]   = ( $clicks[ $b ] + self::CURVE_PRIOR * self::prior( $b ) ) / ( $impr[ $b ] + self::CURVE_PRIOR );
			$weight[ $b ] = $impr[ $b ] + self::CURVE_PRIOR;
		}
		$rate = self::pava( $rate, $weight );
		// How this site compares with the industry at the same positions.
		$exp = 0.0;
		foreach ( self::BUCKETS as $b ) {
			$exp += $impr[ $b ] * self::prior( $b );
		}
		$total = array_sum( $impr );
		return array(
			'curve'       => array_map(
				static function ( $x ) {
					return round( $x, 5 );
				},
				$rate
			),
			'n'           => $impr,
			'impressions' => (int) $total,
			'clicks'      => (int) array_sum( $clicks ),
			'factor'      => $exp > 0 ? round( array_sum( $clicks ) / $exp, 2 ) : 1.0,
		);
	}

	/**
	 * Pool-adjacent-violators: the closest non-increasing sequence (weighted
	 * least squares), so the curve never rises with position.
	 *
	 * @param array $y Values by bucket, in order.
	 * @param array $w Weights.
	 * @return array
	 */
	public static function pava( array $y, array $w ): array {
		$keys   = array_keys( $y );
		$blocks = array();
		foreach ( $keys as $k ) {
			$blocks[] = array(
				'v' => (float) $y[ $k ],
				'w' => max( 1e-9, (float) $w[ $k ] ),
				'n' => 1,
			);
			// Merge while the newest block is above the one before it.
			$c = count( $blocks );
			while ( $c > 1 && $blocks[ $c - 1 ]['v'] > $blocks[ $c - 2 ]['v'] ) {
				$a        = array_pop( $blocks );
				$b        = array_pop( $blocks );
				$tw       = $a['w'] + $b['w'];
				$blocks[] = array(
					'v' => ( $a['v'] * $a['w'] + $b['v'] * $b['w'] ) / $tw,
					'w' => $tw,
					'n' => $a['n'] + $b['n'],
				);
				$c        = count( $blocks );
			}
		}
		$out = array();
		$i   = 0;
		foreach ( $blocks as $blk ) {
			for ( $j = 0; $j < $blk['n']; $j++ ) {
				$out[ $keys[ $i ] ] = $blk['v'];
				++$i;
			}
		}
		return $out;
	}

	/**
	 * Each page's pull: clicks against what its positions predict, as a log
	 * ratio (0 = as expected, +0.2 ≈ 22% more clicks).
	 *
	 * @param array $pages Searches per page.
	 * @param array $brand Brand stems.
	 * @param array $curve The site's curve.
	 * @return array<int,array{0:float,1:int,2:float}> Page => [pull, impressions, average position].
	 */
	private static function observe( array $pages, array $brand, array $curve ): array {
		$out = array();
		foreach ( $pages as $pid => $rows ) {
			$imp = 0;
			$clk = 0;
			$exp = 0.0;
			$pw  = 0.0;
			foreach ( (array) $rows as $r ) {
				$pos = (float) ( $r[3] ?? 0 );
				if ( $pos <= 0 || self::is_brand( (string) $r[0], $brand ) ) {
					continue;
				}
				$imp += (int) $r[2];
				$clk += (int) $r[1];
				$exp += (int) $r[2] * self::curve_at( $curve, $pos );
				$pw  += (int) $r[2] * $pos;
			}
			if ( $imp < self::PAGE_MIN ) {
				continue;
			}
			$out[ (int) $pid ] = array( round( log( ( $clk + 1 ) / ( $exp + 1 ) ), 4 ), $imp, round( $pw / $imp, 1 ) );
			if ( count( $out ) >= 2000 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Which traits of titles and descriptions go with more clicks here.
	 *
	 * @param array $observed Page => [pull, impressions, position].
	 * @return array{title:array,description:array}
	 */
	private static function compare( array $observed ): array {
		$sets  = array(
			'title'       => array(),
			'description' => array(),
		);
		$brand = html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		foreach ( $observed as $pid => $o ) {
			$post = get_post( (int) $pid );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$kw    = DFSEO_Analysis::normalise_text( (string) get_post_meta( $pid, '_dfseo_focus_keyword', true ) );
			$title = DFSEO_AI_Writer::effective_title( $post );
			$desc  = trim( (string) get_post_meta( $pid, '_dfseo_meta_desc', true ) );
			foreach ( self::title_traits( $title, $kw, $brand ) as $t ) {
				$sets['title'][ $t ][] = (float) $o[0];
			}
			$sets['title']['_all'][] = (float) $o[0];
			foreach ( self::description_traits( $desc, $kw ) as $t ) {
				$sets['description'][ $t ][] = (float) $o[0];
			}
			$sets['description']['_all'][] = (float) $o[0];
		}
		$out = array(
			'title'       => array(),
			'description' => array(),
		);
		foreach ( $sets as $kind => $by ) {
			$all = (array) ( $by['_all'] ?? array() );
			unset( $by['_all'] );
			foreach ( $by as $trait => $with ) {
				// Those without the trait: everything else.
				$without = self::without( $all, $with );
				if ( count( $with ) < self::GROUP_MIN || count( $without ) < self::GROUP_MIN ) {
					continue;
				}
				$w = self::welch( $with, $without );
				// Shrunk towards zero for small groups, and capped.
				$n                      = min( count( $with ), count( $without ) );
				$effect                 = max( -self::CAP, min( self::CAP, $w['diff'] * $n / ( $n + self::PRIOR ) ) );
				$out[ $kind ][ $trait ] = array(
					'effect'  => round( $effect, 4 ),
					'with'    => count( $with ),
					'without' => count( $without ),
					't'       => round( $w['t'], 2 ),
					'sure'    => abs( $w['t'] ) >= 2.0,
				);
			}
		}
		return $out;
	}

	/**
	 * The values of a whole list that are not in a part of it (by count).
	 *
	 * @param float[] $all  Everything.
	 * @param float[] $part A part of it.
	 * @return float[]
	 */
	private static function without( array $all, array $part ): array {
		$count = array();
		foreach ( $part as $v ) {
			$k           = (string) $v;
			$count[ $k ] = ( $count[ $k ] ?? 0 ) + 1;
		}
		$out = array();
		foreach ( $all as $v ) {
			$k = (string) $v;
			if ( ! empty( $count[ $k ] ) ) {
				--$count[ $k ];
				continue;
			}
			$out[] = $v;
		}
		return $out;
	}

	/**
	 * Welch's t-test: difference of means and t.
	 *
	 * @param float[] $a Group with the trait.
	 * @param float[] $b Group without.
	 * @return array{diff:float,t:float}
	 */
	public static function welch( array $a, array $b ): array {
		$na = count( $a );
		$nb = count( $b );
		if ( $na < 2 || $nb < 2 ) {
			return array(
				'diff' => 0.0,
				't'    => 0.0,
			);
		}
		$ma = array_sum( $a ) / $na;
		$mb = array_sum( $b ) / $nb;
		$va = 0.0;
		$vb = 0.0;
		foreach ( $a as $x ) {
			$va += ( $x - $ma ) ** 2;
		}
		foreach ( $b as $x ) {
			$vb += ( $x - $mb ) ** 2;
		}
		$va /= ( $na - 1 );
		$vb /= ( $nb - 1 );
		$se  = sqrt( $va / $na + $vb / $nb );
		return array(
			'diff' => $ma - $mb,
			't'    => $se > 0 ? ( $ma - $mb ) / $se : 0.0,
		);
	}

	/**
	 * Spearman's rank correlation.
	 *
	 * @param float[] $x Values.
	 * @param float[] $y Values, same order.
	 * @return float
	 */
	public static function spearman( array $x, array $y ): float {
		$n = count( $x );
		if ( $n < 3 || count( $y ) !== $n ) {
			return 0.0;
		}
		$rx  = self::ranks( array_values( $x ) );
		$ry  = self::ranks( array_values( $y ) );
		$mx  = array_sum( $rx ) / $n;
		$my  = array_sum( $ry ) / $n;
		$sxy = 0.0;
		$sxx = 0.0;
		$syy = 0.0;
		for ( $i = 0; $i < $n; $i++ ) {
			$sxy += ( $rx[ $i ] - $mx ) * ( $ry[ $i ] - $my );
			$sxx += ( $rx[ $i ] - $mx ) ** 2;
			$syy += ( $ry[ $i ] - $my ) ** 2;
		}
		return $sxx > 0 && $syy > 0 ? $sxy / sqrt( $sxx * $syy ) : 0.0;
	}

	/**
	 * Ranks, ties sharing the average rank.
	 *
	 * @param float[] $v Values.
	 * @return float[]
	 */
	private static function ranks( array $v ): array {
		$idx = array_keys( $v );
		usort(
			$idx,
			static function ( $a, $b ) use ( $v ) {
				return $v[ $a ] <=> $v[ $b ];
			}
		);
		$r = array();
		$n = count( $idx );
		for ( $i = 0; $i < $n; ) {
			$j = $i;
			while ( $j + 1 < $n && $v[ $idx[ $j + 1 ] ] === $v[ $idx[ $i ] ] ) {
				++$j;
			}
			$avg = ( $i + $j ) / 2 + 1;
			for ( $k = $i; $k <= $j; $k++ ) {
				$r[ $idx[ $k ] ] = $avg;
			}
			$i = $j + 1;
		}
		ksort( $r );
		return array_values( $r );
	}

	/**
	 * Do longer pages, better-linked pages and fresher pages rank higher here?
	 *
	 * @param array $pages    Searches per page.
	 * @param array $observed Page => [pull, impressions, position].
	 * @param array $graph    Brain graph.
	 * @return array
	 */
	private static function correlations( array $pages, array $observed, array $graph ): array {
		unset( $pages );
		$pos   = array();
		$words = array();
		$links = array();
		$fresh = array();
		$pull  = array();
		foreach ( $observed as $pid => $o ) {
			$fp = get_post_meta( (int) $pid, DFSEO_Brain::META, true );
			if ( ! is_array( $fp ) ) {
				continue;
			}
			$pos[]   = - (float) $o[2]; // Higher is better.
			$words[] = (float) ( $fp['w'] ?? 0 );
			$links[] = (float) ( $graph[ $pid ][1] ?? 0 );
			$fresh[] = - (float) ( time() - (int) get_post_modified_time( 'U', true, (int) $pid ) );
			$pull[]  = (float) $o[0];
		}
		$n = count( $pos );
		if ( $n < 12 ) {
			return array();
		}
		return array(
			'words' => array( round( self::spearman( $words, $pos ), 3 ), $n ),
			'links' => array( round( self::spearman( $links, $pos ), 3 ), $n ),
			'fresh' => array( round( self::spearman( $fresh, $pull ), 3 ), $n ),
		);
	}

	/**
	 * What the Brain's own changes did, measured by the results loop, per
	 * kind of change.
	 *
	 * @return array<string,array{n:int,lift:float,helped:int,hurt:int}>
	 */
	public static function experiments(): array {
		if ( ! class_exists( 'DFSEO_Brain_Results' ) ) {
			return array();
		}
		$by = array();
		foreach ( (array) DFSEO_Brain_Results::data()['records'] as $r ) {
			if ( 'done' !== ( $r['status'] ?? '' ) || ! in_array( (string) ( $r['verdict'] ?? '' ), array( 'helped', 'neutral', 'hurt' ), true ) || 'clicks' !== ( $r['basis'] ?? '' ) ) {
				continue;
			}
			$t = (string) $r['type'];
			if ( ! isset( $by[ $t ] ) ) {
				$by[ $t ] = array(
					'n'      => 0,
					'sum'    => 0.0,
					'helped' => 0,
					'hurt'   => 0,
				);
			}
			$group = max( 1, (int) ( $r['group'] ?? 1 ) );
			++$by[ $t ]['n'];
			$by[ $t ]['sum']    += max( -1.0, min( 2.0, (float) ( $r['lift'] ?? 0 ) ) ) / $group;
			$by[ $t ]['helped'] += 'helped' === $r['verdict'] ? 1 : 0;
			$by[ $t ]['hurt']   += 'hurt' === $r['verdict'] ? 1 : 0;
		}
		$out = array();
		foreach ( $by as $t => $s ) {
			$out[ $t ] = array(
				'n'      => $s['n'],
				// Pulled towards zero until several changes are measured.
				'lift'   => round( $s['sum'] / ( $s['n'] + self::PRIOR ), 3 ),
				'helped' => $s['helped'],
				'hurt'   => $s['hurt'],
			);
		}
		return $out;
	}

	// ─── Using what was learned ─────────────────────────────────────────────

	/**
	 * The site's own share of clicks at a position, or null until it has
	 * enough searches of its own to say.
	 *
	 * @param float $pos Average position.
	 * @return float|null
	 */
	public static function ctr_at( float $pos ): ?float {
		$d = self::data();
		if ( empty( $d['ready'] ) || empty( $d['curve'] ) ) {
			return null;
		}
		return self::curve_at( (array) $d['curve'], $pos );
	}

	/**
	 * Share of clicks at a position: the site's own when known, else the
	 * industry's.
	 *
	 * @param float $pos Average position.
	 * @return float
	 */
	public static function ctr( float $pos ): float {
		$own = self::ctr_at( $pos );
		return null === $own ? self::industry( $pos ) : $own;
	}

	/**
	 * The industry's share of clicks at a position.
	 *
	 * @param float $pos Average position.
	 * @return float
	 */
	public static function industry( float $pos ): float {
		$ctr = array(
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
		if ( $pos <= 1 ) {
			return $ctr[1];
		}
		if ( $pos <= 10 ) {
			$lo = (int) floor( $pos );
			$hi = min( 10, $lo + 1 );
			return $ctr[ $lo ] + ( $ctr[ $hi ] - $ctr[ $lo ] ) * ( $pos - $lo );
		}
		if ( $pos <= 20 ) {
			return 0.012 - ( $pos - 10 ) * 0.0006;
		}
		return 0.004;
	}

	/**
	 * A curve read at a position, between bucket centres.
	 *
	 * @param array $curve Bucket => share.
	 * @param float $pos   Position.
	 * @return float
	 */
	private static function curve_at( array $curve, float $pos ): float {
		if ( $pos <= 1 ) {
			return (float) ( $curve[1] ?? self::industry( 1.0 ) );
		}
		if ( $pos < 10 ) {
			$lo = (int) floor( $pos );
			$a  = (float) ( $curve[ $lo ] ?? self::industry( (float) $lo ) );
			$b  = (float) ( $curve[ $lo + 1 ] ?? self::industry( (float) $lo + 1 ) );
			return $a + ( $b - $a ) * ( $pos - $lo );
		}
		return (float) ( $curve[ self::bucket( $pos ) ] ?? self::industry( $pos ) );
	}

	/**
	 * The traits of a title.
	 *
	 * @param string $title   Title as shown.
	 * @param string $keyword Focus keyword, normalised.
	 * @param string $brand   Site name.
	 * @return string[]
	 */
	public static function title_traits( string $title, string $keyword = '', string $brand = '' ): array {
		$t   = array();
		$low = DFSEO_Analysis::normalise_text( $title );
		if ( preg_match( '/^how\s+to\b/', $low ) ) {
			$t[] = 'howto';
		} elseif ( '?' === substr( trim( $title ), -1 ) || preg_match( '/^(what|why|when|where|who|which|can|does|do|is|are|should)\b/', $low ) ) {
			$t[] = 'question';
		}
		if ( preg_match( '/\b(?!(19|20)\d{2}\b)\d+\b/', $low ) ) {
			$t[] = 'number';
		}
		if ( preg_match( '/\b(19|20)\d{2}\b/', $low ) ) {
			$t[] = 'year';
		}
		$b = DFSEO_Analysis::normalise_text( $brand );
		if ( '' !== $b && false !== strpos( $low, $b ) ) {
			$t[] = 0 === strpos( $low, $b ) ? 'brand_first' : 'brand';
		}
		if ( preg_match( '/[:]|\s[\x{2013}\x{2014}-]\s/u', $title ) && ! preg_match( '/\s[|\x{2013}\x{2014}-]\s*' . preg_quote( $brand, '/' ) . '\s*$/u', $title ) ) {
			$t[] = 'subtitle';
		}
		if ( preg_match( '/[(\[]/', $title ) ) {
			$t[] = 'brackets';
		}
		$px = DFSEO_AI_Lang::px( $title );
		if ( $px > DFSEO_AI_Lang::TITLE_PX ) {
			$t[] = 'long';
		} elseif ( $px < 300 ) {
			$t[] = 'short';
		}
		if ( '' !== $keyword && 0 === strpos( $low, $keyword ) ) {
			$t[] = 'keyword_first';
		}
		foreach ( DFSEO_AI_Lang::words( $title ) as $w ) {
			if ( in_array( $w, self::POWER, true ) ) {
				$t[] = 'power';
				break;
			}
		}
		return $t;
	}

	/**
	 * The traits of a meta description ('empty' when there is none and
	 * Google writes its own snippet).
	 *
	 * @param string $text    Description.
	 * @param string $keyword Focus keyword, normalised.
	 * @return string[]
	 */
	public static function description_traits( string $text, string $keyword = '' ): array {
		$text = trim( $text );
		if ( '' === $text ) {
			return array( 'empty' );
		}
		$t = class_exists( 'DFSEO_Brain_Results' ) ? DFSEO_Brain_Results::features( $text, $keyword ) : array();
		if ( false !== strpos( $text, '?' ) ) {
			$t[] = 'question';
		}
		if ( preg_match( '/\b(learn|find out|discover|shop|buy|get|book|call|try|see|order|compare|download|start)\b/i', $text ) ) {
			$t[] = 'cta';
		}
		return $t;
	}

	/**
	 * How well a title should do here: what the site's own results taught
	 * (when there is enough), plus what holds everywhere (fits on one line,
	 * the topic first).
	 *
	 * @param string $title   Title as shown.
	 * @param string $keyword Focus keyword, normalised.
	 * @param string $brand   Site name.
	 * @return float
	 */
	public static function title_score( string $title, string $keyword = '', string $brand = '' ): float {
		$d      = self::data();
		$traits = self::title_traits( $title, $keyword, $brand );
		$score  = 0.0;
		foreach ( $traits as $t ) {
			$score += (float) ( $d['traits']['title'][ $t ]['effect'] ?? 0 );
		}
		$px     = DFSEO_AI_Lang::px( $title );
		$score += $px > DFSEO_AI_Lang::TITLE_PX ? -0.4 : ( $px < 250 ? -0.12 : 0.0 );
		$score += in_array( 'keyword_first', $traits, true ) ? 0.06 : 0.0;
		// How you write them, from the ones you rewrote (2.18.0).
		if ( class_exists( 'DFSEO_Brain' ) ) {
			$you = DFSEO_Brain::owner_style( 'title' );
			foreach ( $you ? array_unique( $traits ) : array() as $t ) {
				$score += (float) ( $you[ $t ] ?? 0 );
			}
		}
		return round( $score, 4 );
	}

	/**
	 * How well a description should do here.
	 *
	 * @param string $text    Description.
	 * @param string $keyword Focus keyword, normalised.
	 * @return float
	 */
	public static function description_score( string $text, string $keyword = '' ): float {
		$d     = self::data();
		$score = 0.0;
		$style = class_exists( 'DFSEO_Brain_Results' ) ? DFSEO_Brain_Results::style_weights() : array();
		foreach ( self::description_traits( $text, $keyword ) as $t ) {
			$score += (float) ( $d['traits']['description'][ $t ]['effect'] ?? 0 ) + (float) ( $style[ $t ] ?? 0 ) * 0.5;
		}
		$len = DFSEO_AI_Lang::len( $text );
		if ( $len > 160 ) {
			$score -= 0.3; // Cut off by Google.
		} elseif ( $len >= 120 ) {
			$score += 0.1;
		} elseif ( $len >= 100 ) {
			$score += 0.04;
		} elseif ( $len >= 80 ) {
			$score -= 0.02;
		} else {
			$score -= 0.06;
		}
		$score += ( '' !== $keyword && false !== strpos( DFSEO_Analysis::normalise_text( $text ), $keyword ) ) ? 0.08 : 0.0;
		// How you write them, from the ones you rewrote (2.18.0): the traits
		// you add or take out, and the length you like.
		if ( class_exists( 'DFSEO_Brain' ) ) {
			$you = DFSEO_Brain::owner_style( 'description' );
			if ( $you ) {
				foreach ( array_unique( self::description_traits( $text, $keyword ) ) as $t ) {
					$score += (float) ( $you[ $t ] ?? 0 );
				}
			}
			$pref = (float) ( DFSEO_Brain::owner_style( 'description_len' )['chars'] ?? 0 );
			if ( $pref > 0 && $len <= 160 ) {
				$score += 0.08 * max( 0.0, 1.0 - abs( $len - $pref ) / 40.0 );
			}
		}
		return round( $score, 4 );
	}

	/**
	 * What works on this site, in plain sentences, most certain first.
	 *
	 * @param int $n How many.
	 * @return array[] Each: text, kind, effect, pages.
	 */
	public static function what_works( int $n = 5 ): array {
		$d     = self::data();
		$out   = array();
		$label = array(
			'title'       => array(
				'question'      => __( 'Titles asked as a question', 'dadsfam-seo' ),
				'howto'         => __( '"How to" titles', 'dadsfam-seo' ),
				'number'        => __( 'Titles with a number', 'dadsfam-seo' ),
				'year'          => __( 'Titles with the year', 'dadsfam-seo' ),
				'brand'         => __( 'Titles that end with your name', 'dadsfam-seo' ),
				'brand_first'   => __( 'Titles that start with your name', 'dadsfam-seo' ),
				'subtitle'      => __( 'Titles with a subtitle after a colon or dash', 'dadsfam-seo' ),
				'brackets'      => __( 'Titles with something in brackets', 'dadsfam-seo' ),
				'long'          => __( 'Titles too long to show in full', 'dadsfam-seo' ),
				'short'         => __( 'Very short titles', 'dadsfam-seo' ),
				'keyword_first' => __( 'Titles that start with the focus keyword', 'dadsfam-seo' ),
				'power'         => __( 'Titles with a promise ("free", "best", "guide")', 'dadsfam-seo' ),
			),
			'description' => array(
				'empty'         => __( 'Pages with no meta description (Google writes its own)', 'dadsfam-seo' ),
				'keyword'       => __( 'Descriptions with the focus keyword', 'dadsfam-seo' ),
				'number'        => __( 'Descriptions with a number', 'dadsfam-seo' ),
				'long'          => __( 'Long descriptions (140+ characters)', 'dadsfam-seo' ),
				'short'         => __( 'Short descriptions', 'dadsfam-seo' ),
				'two_sentences' => __( 'Two-sentence descriptions', 'dadsfam-seo' ),
				'you'           => __( 'Descriptions that speak to "you"', 'dadsfam-seo' ),
				'question'      => __( 'Descriptions that ask a question', 'dadsfam-seo' ),
				'cta'           => __( 'Descriptions that invite a click ("find out", "shop")', 'dadsfam-seo' ),
			),
		);
		foreach ( array( 'title', 'description' ) as $kind ) {
			foreach ( (array) ( $d['traits'][ $kind ] ?? array() ) as $trait => $r ) {
				if ( empty( $r['sure'] ) || abs( (float) $r['effect'] ) < 0.03 || ! isset( $label[ $kind ][ $trait ] ) ) {
					continue;
				}
				$pct   = (int) round( 100 * ( exp( (float) $r['effect'] ) - 1 ) );
				$out[] = array(
					'text'   => sprintf(
						/* translators: 1: kind of title or description, 2: percentage, 3: pages. */
						$pct > 0 ? __( '%1$s get %2$d%% more clicks here than their positions predict (%3$d pages).', 'dadsfam-seo' ) : __( '%1$s get %2$d%% fewer clicks here than their positions predict (%3$d pages).', 'dadsfam-seo' ),
						$label[ $kind ][ $trait ],
						abs( $pct ),
						(int) $r['with']
					),
					'kind'   => $kind,
					'trait'  => (string) $trait,
					'effect' => (float) $r['effect'],
					'pages'  => (int) $r['with'],
					'weight' => abs( (float) $r['t'] ),
				);
			}
		}
		$names = array(
			'description'    => __( 'Meta descriptions the Brain wrote', 'dadsfam-seo' ),
			'ai_description' => __( 'Meta descriptions written with DadsFam AI', 'dadsfam-seo' ),
			'title'          => __( 'SEO titles the Brain wrote', 'dadsfam-seo' ),
			'ai_title'       => __( 'SEO titles written with DadsFam AI', 'dadsfam-seo' ),
			'schema'         => __( 'Schema types the Brain set', 'dadsfam-seo' ),
		);
		foreach ( (array) ( $d['experiments'] ?? array() ) as $type => $e ) {
			if ( (int) $e['n'] < 3 || ! isset( $names[ $type ] ) || abs( (float) $e['lift'] ) < 0.03 ) {
				continue;
			}
			$pct   = (int) round( 100 * (float) $e['lift'] );
			$out[] = array(
				'text'   => sprintf(
					/* translators: 1: kind of change, 2: percentage, 3: changes measured. */
					$pct > 0 ? __( '%1$s: %2$d%% more clicks on average, from %3$d changes measured before and after.', 'dadsfam-seo' ) : __( '%1$s: %2$d%% fewer clicks on average, from %3$d changes measured before and after.', 'dadsfam-seo' ),
					$names[ $type ],
					abs( $pct ),
					(int) $e['n']
				),
				'kind'   => 'experiment',
				'trait'  => (string) $type,
				'effect' => (float) $e['lift'],
				'pages'  => (int) $e['n'],
				'weight' => 2.0 + (int) $e['n'] / 5,
			);
		}
		$corr = array_filter(
			(array) ( $d['corr'] ?? array() ),
			array( __CLASS__, 'significant' )
		);
		if ( isset( $corr['words'] ) && abs( (float) $corr['words'][0] ) >= 0.3 ) {
			$out[] = array(
				'text'   => (float) $corr['words'][0] > 0
					/* translators: %d: pages. */
					? sprintf( __( 'Pages with more words rank higher on your site (%d pages compared).', 'dadsfam-seo' ), (int) $corr['words'][1] )
					/* translators: %d: pages. */
					: sprintf( __( 'Shorter pages rank higher on your site: say it plainly rather than at length (%d pages compared).', 'dadsfam-seo' ), (int) $corr['words'][1] ),
				'kind'   => 'pages',
				'trait'  => 'words',
				'effect' => (float) $corr['words'][0],
				'pages'  => (int) $corr['words'][1],
				'weight' => 1.5,
			);
		}
		if ( isset( $corr['links'] ) && (float) $corr['links'][0] >= 0.3 ) {
			$out[] = array(
				/* translators: %d: pages. */
				'text'   => sprintf( __( 'Pages more of your own pages link to rank higher (%d pages compared): internal links pay here.', 'dadsfam-seo' ), (int) $corr['links'][1] ),
				'kind'   => 'pages',
				'trait'  => 'links',
				'effect' => (float) $corr['links'][0],
				'pages'  => (int) $corr['links'][1],
				'weight' => 1.5,
			);
		}
		if ( isset( $corr['fresh'] ) && (float) $corr['fresh'][0] >= 0.3 ) {
			$out[] = array(
				/* translators: %d: pages. */
				'text'   => sprintf( __( 'Recently updated pages earn more clicks than older ones (%d pages compared): keep your best pages fresh.', 'dadsfam-seo' ), (int) $corr['fresh'][1] ),
				'kind'   => 'pages',
				'trait'  => 'fresh',
				'effect' => (float) $corr['fresh'][0],
				'pages'  => (int) $corr['fresh'][1],
				'weight' => 1.2,
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['weight'] <=> $a['weight'];
			}
		);
		return array_slice( $out, 0, max( 0, $n ) );
	}

	/**
	 * Is a correlation more than chance: [rho, pages] with t = rho·√((n−2)/(1−rho²))
	 * of at least 2 (about 95% sure), on 15 pages or more.
	 *
	 * @param array $r [ rho, pages ].
	 * @return bool
	 */
	public static function significant( array $r ): bool {
		$rho = (float) ( $r[0] ?? 0 );
		$n   = (int) ( $r[1] ?? 0 );
		if ( $n < 15 || abs( $rho ) >= 1.0 ) {
			return $n >= 15;
		}
		return abs( $rho ) * sqrt( ( $n - 2 ) / ( 1 - $rho * $rho ) ) >= 2.0;
	}

	/**
	 * In short, for status screens and AI assistants.
	 *
	 * @return array
	 */
	public static function summary(): array {
		$d = self::data();
		return array(
			'built'       => (int) ( $d['built'] ?? 0 ),
			'ready'       => ! empty( $d['ready'] ),
			'impressions' => (int) ( $d['impressions'] ?? 0 ),
			'clicks'      => (int) ( $d['clicks'] ?? 0 ),
			'pages'       => count( (array) ( $d['pages'] ?? array() ) ),
			'factor'      => (float) ( $d['factor'] ?? 1.0 ),
			'curve'       => (array) ( $d['curve'] ?? array() ),
			'works'       => self::what_works( 5 ),
			'experiments' => (array) ( $d['experiments'] ?? array() ),
		);
	}
}
