<?php
/**
 * SEO Brain results — the Brain checks whether its own changes worked.
 *
 * About five weeks after the Brain changes what a page shows in search (its
 * meta description, its schema type, or the homepage title and description),
 * it compares that page's search results over the four weeks before the
 * change with four weeks after it, allowing for how the whole site moved in
 * the same weeks: a page that dropped while the whole site dropped did not
 * drop because of the change.
 *
 * What it then does:
 *  - A change that clearly helped makes the Brain more willing to make that
 *    kind of change, and teaches it which wording works on this site (does a
 *    description with a number in it, or one that speaks to "you", earn more
 *    clicks here?). New descriptions are written to suit.
 *  - A change that clearly hurt is changed back by itself on Autopilot, when
 *    the evidence is strong and the change was its own; otherwise the Brain
 *    offers to change it back, with the numbers. It then tries different
 *    wording once, and after a second miss leaves that page to Google.
 *  - Anything else that changed the page in those weeks (the page itself
 *    edited, another change on it) makes the numbers unreadable, so nothing
 *    is concluded from them.
 *
 * The numbers come from a results source, through the dfseo_search_metrics
 * filter: DadsFam SEO Pro supplies Google Search Console clicks, or its own
 * count of visits from search engines. With no source nothing is measured,
 * nothing is changed and nothing is sent anywhere.
 *
 * @package DadsFam_SEO
 * @since   2.14.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Measures the Brain's changes against real search results and learns.
 */
final class DFSEO_Brain_Results {

	/** Everything this class keeps. */
	const OPT = 'dfseo_brain_results';

	/** Days Google needs to re-read a page before the "after" weeks start. */
	const SETTLE_DAYS = 7;

	/** Length of the before and the after window, in days. */
	const WINDOW_DAYS = 28;

	/** Search data arrives a few days late. */
	const LAG_DAYS = 3;

	/** Changes to one page this close together are judged together. */
	const BUNDLE_DAYS = 3;

	/** Pages measured per background run (each takes four look-ups). */
	const PER_RUN = 3;

	/** Clicks or visits (before and after together) needed to judge. */
	const MIN_EVENTS = 20;

	/** Impressions needed for the "how often Google shows it" test. */
	const MIN_IMPRESSIONS = 200;

	/**
	 * Search traffic varies more than chance alone: rankings move day to day.
	 * The spread the tests allow for is widened by this factor, so a change
	 * is only called good or bad when the difference is well beyond that.
	 */
	const DISPERSION = 2.0;

	/** Stop waiting for numbers this many days after a change was due. */
	const GIVE_UP_DAYS = 30;

	/** Records kept. */
	const MAX_RECORDS = 600;

	/** Misses after which the Brain stops writing that kind of thing for a page. */
	const BLOCK_AFTER = 2;

	/** Change types that alter what a page shows in search. */
	const TYPES = array( 'description', 'title', 'schema', 'ai_title', 'ai_description' );

	/** Settings that change what the homepage shows in search. */
	const HOME_SETTINGS = array( 'dfseo_home_title', 'dfseo_home_description' );

	/** Set while the Brain changes something back itself. */
	private static bool $reverting = false;

	// ─── Storage ───────────────────────────────────────────────────────────

	/**
	 * Everything kept, with defaults.
	 *
	 * @return array
	 */
	public static function data(): array {
		$d = get_option( self::OPT, array() );
		$d = is_array( $d ) ? $d : array();
		return array_merge(
			array(
				'records'    => array(),
				'stats'      => array(),
				'style'      => array(),
				'blocked'    => array(),
				'offers'     => array(),
				'next'       => 0,
				'last_run'   => 0,
				'backfilled' => '',
			),
			$d
		);
	}

	/**
	 * Save, keeping the newest records when there are too many.
	 *
	 * @param array $data Data.
	 * @return void
	 */
	private static function save( array $data ): void {
		if ( count( $data['records'] ) > self::MAX_RECORDS ) {
			uasort(
				$data['records'],
				static function ( $a, $b ) {
					return (int) $a['time'] <=> (int) $b['time'];
				}
			);
			$data['records'] = array_slice( $data['records'], -self::MAX_RECORDS, null, true );
		}
		update_option( self::OPT, $data, false );
	}

	/**
	 * Forget everything measured and learned (used by "Start over").
	 *
	 * @return void
	 */
	public static function reset(): void {
		delete_option( self::OPT );
	}

	// ─── The results source ────────────────────────────────────────────────

	/**
	 * Where the numbers come from, or an empty array when nothing supplies
	 * them.
	 *
	 * @return array{id:string,label:string,unit:string,strong:bool}|array{}
	 */
	public static function source(): array {
		/**
		 * Describe the source of search results the SEO Brain measures its
		 * changes with. Return an empty array when there is none.
		 *
		 * @since 2.14.0
		 *
		 * @param array $source {
		 *     @type string $id     Short name, such as 'gsc'.
		 *     @type string $label  Name shown to people.
		 *     @type string $unit   'clicks' (from search results) or 'visits'.
		 *     @type bool   $strong True when the numbers are exact enough for
		 *                          the Brain to change things back by itself.
		 * }
		 */
		$s = apply_filters( 'dfseo_search_metrics_source', array() );
		if ( ! is_array( $s ) || empty( $s['id'] ) ) {
			return array();
		}
		$unit  = 'visits' === ( $s['unit'] ?? '' ) ? 'visits' : 'clicks';
		$since = (int) ( $s['since'] ?? 0 );
		return array(
			'id'          => sanitize_key( (string) $s['id'] ),
			'label'       => sanitize_text_field( (string) ( $s['label'] ?? $s['id'] ) ),
			'unit'        => $unit,
			'strong'      => ! empty( $s['strong'] ),
			// Visits counted as pages are built miss every page a cache serves
			// (2.18.0): on the fleet the counts fell by 80% when DadsFam Cache
			// went on. Such numbers are no measure of anything, so nothing is
			// judged from them until the source counts cached visits too, for
			// long enough to compare eight weeks with eight weeks.
			'cache_proof' => ! empty( $s['cache_proof'] ),
			'since'       => $since,
			'blind'       => 'visits' === $unit && self::page_cache_on() && ( empty( $s['cache_proof'] ) || $since <= 0 || $since > time() - 58 * DAY_IN_SECONDS ),
			// Whether the source counts cached visits: 'on', 'off' (it tried
			// and could not), or '' (it does not say, or there is no cache).
			'beacon'      => sanitize_key( (string) ( $s['beacon'] ?? '' ) ),
		);
	}

	/**
	 * Is Google Search Console connected through an add-on (2.18.1)?
	 * DadsFam SEO Pro connects it with a key file on the Instant Indexing
	 * tab, and then supplies Search Console as the source of search results.
	 *
	 * @since 2.18.1
	 * @return bool
	 */
	public static function search_console_connected(): bool {
		/**
		 * Whether Google Search Console is connected through an add-on, so
		 * the dashboard and the SEO Brain do not ask to connect it again.
		 *
		 * @since 2.18.1
		 *
		 * @param bool $connected True when Search Console supplies the search results.
		 */
		return (bool) apply_filters( 'dfseo_search_console_connected', 'gsc' === ( self::source()['id'] ?? '' ) );
	}

	/**
	 * Does a page cache answer visitors before WordPress runs (2.18.0)?
	 *
	 * @since 2.18.0
	 * @return bool
	 */
	public static function page_cache_on(): bool {
		$on = ( defined( 'WP_CACHE' ) && WP_CACHE && file_exists( WP_CONTENT_DIR . '/advanced-cache.php' ) )
			|| class_exists( 'DadsFam_Cache_Manager' )
			|| defined( 'LSCWP_V' )
			|| class_exists( 'WpFastestCache' )
			|| defined( 'NGINX_HELPER_BASEPATH' )
			|| defined( 'KINSTAMU_VERSION' )
			|| function_exists( 'is_wpe' )
			|| class_exists( 'SiteGround_Optimizer\Supercacher\Supercacher' );
		/**
		 * Whether a page cache answers visitors before WordPress runs (a
		 * server or CDN cache the plugin cannot see, say). DadsFam SEO Pro
		 * asks the same question.
		 *
		 * @since 2.18.0
		 *
		 * @param bool $on Whether one was found.
		 */
		return (bool) apply_filters( 'dfseo_page_cache_on', $on );
	}

	/**
	 * Search results for one page, or the whole site, over some days.
	 *
	 * @param string $url   Page address, or '' for the whole site.
	 * @param string $start First day, Y-m-d (UTC).
	 * @param string $end   Last day, Y-m-d (UTC).
	 * @return array{clicks:int,impressions:int,position:float,ai:int}|null Null when the numbers could not be had.
	 */
	public static function metrics( string $url, string $start, string $end ): ?array {
		/**
		 * Supply search results for one page or the whole site.
		 *
		 * @since 2.14.0
		 *
		 * @param array|null $metrics Null when there is nothing to supply.
		 * @param array      $request {
		 *     @type string $url   Page address, or '' for the whole site.
		 *     @type string $start First day, Y-m-d (UTC).
		 *     @type string $end   Last day, Y-m-d (UTC).
		 * }
		 * @return array|null {
		 *     @type int   $clicks      Clicks from search results (or visits
		 *                              from search engines).
		 *     @type int   $impressions Times shown in search results; -1
		 *                              when unknown.
		 *     @type float $position    Average position; 0 when unknown.
		 *     @type int   $ai          Visits from AI assistants; -1 when
		 *                              unknown.
		 * }
		 */
		$m = apply_filters(
			'dfseo_search_metrics',
			null,
			array(
				'url'   => $url,
				'start' => $start,
				'end'   => $end,
			)
		);
		if ( ! is_array( $m ) || ! isset( $m['clicks'] ) ) {
			return null;
		}
		return array(
			'clicks'      => max( 0, (int) $m['clicks'] ),
			'impressions' => isset( $m['impressions'] ) ? (int) $m['impressions'] : -1,
			'position'    => isset( $m['position'] ) ? round( (float) $m['position'], 1 ) : 0.0,
			'ai'          => isset( $m['ai'] ) ? (int) $m['ai'] : -1,
		);
	}

	// ─── Which changes are watched ─────────────────────────────────────────

	/**
	 * The page a journal entry changed what search shows for, or -1 when the
	 * entry is not one that is measured. 0 is a homepage that lists posts.
	 *
	 * @param array $e Journal entry.
	 * @return int
	 */
	public static function page_for( array $e ): int {
		if ( ! empty( $e['undone'] ) || 'results' === (string) ( $e['origin'] ?? '' ) ) {
			return -1;
		}
		$type = (string) ( $e['type'] ?? '' );
		if ( in_array( $type, self::TYPES, true ) && 'post' === (string) ( $e['target'] ?? '' ) && (int) ( $e['page'] ?? 0 ) > 0 ) {
			return (int) $e['page'];
		}
		if ( 'setting' === $type && 'option' === (string) ( $e['target'] ?? '' ) && in_array( (string) ( $e['key'] ?? '' ), self::HOME_SETTINGS, true ) ) {
			return DFSEO_Content::front_page_id();
		}
		return -1;
	}

	/**
	 * Start watching a change the Brain just made.
	 *
	 * @param array $entry Journal entry.
	 * @return void
	 */
	public static function track( array $entry ): void {
		$page = self::page_for( $entry );
		if ( $page < 0 || empty( $entry['id'] ) ) {
			return;
		}
		$data = self::data();
		if ( isset( $data['records'][ $entry['id'] ] ) ) {
			return;
		}
		$data['records'][ (string) $entry['id'] ] = self::record_from( $entry, $page );
		$data['next']                             = min( (int) $data['next'] > 0 ? (int) $data['next'] : PHP_INT_MAX, self::windows( (int) $entry['time'], (int) $entry['time'] )['due'] );
		self::save( $data );
	}

	/**
	 * A new record from a journal entry.
	 *
	 * @param array $e    Journal entry.
	 * @param int   $page Page it is measured on.
	 * @return array
	 */
	private static function record_from( array $e, int $page ): array {
		return array(
			'id'      => (string) $e['id'],
			'time'    => (int) $e['time'],
			'type'    => (string) $e['type'],
			'target'  => (string) $e['target'],
			'object'  => (int) $e['object'],
			'page'    => $page,
			'key'     => (string) $e['key'],
			'label'   => (string) ( $e['label'] ?? '' ),
			'before'  => (string) $e['before'],
			'after'   => (string) $e['after'],
			'by'      => (string) ( $e['by'] ?? 'you' ),
			'sig'     => self::page_signature( $page ),
			'status'  => 'waiting',
			'verdict' => '',
			'action'  => '',
			'tries'   => 0,
		);
	}

	/**
	 * Changes made before this version: pick up the ones from the last few
	 * months, so the Brain can judge work it has already done.
	 *
	 * @param array $data Data (changed in place).
	 * @return void
	 */
	private static function backfill( array &$data ): void {
		$since = time() - 120 * DAY_IN_SECONDS;
		$next  = PHP_INT_MAX;
		foreach ( DFSEO_Brain::journal() as $e ) {
			if ( empty( $e['id'] ) || (int) ( $e['time'] ?? 0 ) < $since || isset( $data['records'][ $e['id'] ] ) ) {
				continue;
			}
			$page = self::page_for( $e );
			if ( $page < 0 ) {
				continue;
			}
			$r = self::record_from( $e, $page );
			// What the page was at the time is not known any more; what it is
			// now is the best stand-in (a later edit makes the result "mixed").
			$data['records'][ $r['id'] ] = $r;
			$next                        = min( $next, self::windows( $r['time'], $r['time'] )['due'] );
		}
		$data['backfilled'] = DFSEO_VERSION;
		if ( PHP_INT_MAX !== $next ) {
			$data['next'] = (int) $data['next'] > 0 ? min( (int) $data['next'], $next ) : $next;
		}
	}

	/**
	 * A change was undone (by you or by the Brain): nothing more to learn
	 * from it.
	 *
	 * @param string $entry_id Journal entry ID.
	 * @return void
	 */
	public static function forget( string $entry_id ): void {
		if ( self::$reverting ) {
			return;
		}
		$data = self::data();
		if ( ! isset( $data['records'][ $entry_id ] ) || 'waiting' !== $data['records'][ $entry_id ]['status'] ) {
			return;
		}
		$data['records'][ $entry_id ]['status']  = 'gone';
		$data['records'][ $entry_id ]['checked'] = time();
		unset( $data['offers'][ $entry_id ] );
		self::save( $data );
	}

	// ─── Measuring ─────────────────────────────────────────────────────────

	/**
	 * The before and after windows for changes made between two times.
	 *
	 * @param int $first Time of the first change.
	 * @param int $last  Time of the last change judged with it.
	 * @return array{b0:string,b1:string,a0:string,a1:string,due:int}
	 */
	public static function windows( int $first, int $last ): array {
		$d0 = (int) strtotime( gmdate( 'Y-m-d', $first ) . ' 00:00:00 UTC' );
		$dl = (int) strtotime( gmdate( 'Y-m-d', max( $first, $last ) ) . ' 00:00:00 UTC' );
		$a0 = $dl + self::SETTLE_DAYS * DAY_IN_SECONDS;
		$a1 = $a0 + ( self::WINDOW_DAYS - 1 ) * DAY_IN_SECONDS;
		return array(
			'b0'  => gmdate( 'Y-m-d', $d0 - self::WINDOW_DAYS * DAY_IN_SECONDS ),
			'b1'  => gmdate( 'Y-m-d', $d0 - DAY_IN_SECONDS ),
			'a0'  => gmdate( 'Y-m-d', $a0 ),
			'a1'  => gmdate( 'Y-m-d', $a1 ),
			'due' => $a1 + ( self::LAG_DAYS + 1 ) * DAY_IN_SECONDS,
		);
	}

	/**
	 * Background run: judge the changes whose after weeks are over. Called
	 * from the Brain's hourly run.
	 *
	 * @param float $deadline microtime() to stop by.
	 * @return array{measured:int,source:string}
	 */
	public static function run( float $deadline ): array {
		$data = self::data();
		if ( DFSEO_VERSION !== $data['backfilled'] ) {
			self::backfill( $data );
			self::save( $data );
		}
		$now = time();
		$src = self::source();
		$out = array(
			'measured' => 0,
			'source'   => $src['id'] ?? '',
		);
		if ( (int) $data['next'] > $now ) {
			return $out;
		}
		if ( ! $src || ! empty( $src['blind'] ) ) {
			// Nothing to measure with, or visit counts a page cache hides
			// (2.18.0): look again tomorrow. Changes keep waiting.
			$data['next'] = $now + DAY_IN_SECONDS;
			self::save( $data );
			$out['blind'] = ! empty( $src['blind'] );
			return $out;
		}

		$due = array();
		foreach ( $data['records'] as $id => $r ) {
			if ( 'waiting' === $r['status'] && self::windows( (int) $r['time'], (int) $r['time'] )['due'] <= $now ) {
				$due[ $id ] = (int) $r['time'];
			}
		}
		asort( $due );
		$cache = array();
		foreach ( array_keys( $due ) as $id ) {
			if ( $out['measured'] >= self::PER_RUN || microtime( true ) > $deadline ) {
				break;
			}
			if ( 'waiting' !== ( $data['records'][ $id ]['status'] ?? '' ) ) {
				continue; // Judged with an earlier change to the same page.
			}
			self::measure( $data, (string) $id, $src, $cache );
			++$out['measured'];
		}

		// When to look again: soon if more are due, else when the next one is.
		$next = PHP_INT_MAX;
		foreach ( $data['records'] as $r ) {
			if ( 'waiting' === $r['status'] ) {
				$next = min( $next, self::windows( (int) $r['time'], (int) $r['time'] )['due'] );
			}
		}
		$data['next']     = PHP_INT_MAX === $next ? $now + DAY_IN_SECONDS : max( $now + HOUR_IN_SECONDS, $next );
		$data['last_run'] = $now;
		self::save( $data );
		return $out;
	}

	/**
	 * Judge one change, together with any other change to the same page made
	 * within a few days of it.
	 *
	 * @param array  $data  Data (changed in place).
	 * @param string $id    Record ID.
	 * @param array  $src   Results source.
	 * @param array  $cache Site-wide numbers already fetched in this run.
	 * @return void
	 */
	private static function measure( array &$data, string $id, array $src, array &$cache ): void {
		$now = time();
		$r   = $data['records'][ $id ];
		if ( ! self::still_there( $r ) ) {
			$data['records'][ $id ]['status']  = 'gone';
			$data['records'][ $id ]['checked'] = $now;
			return;
		}

		$bundle = array( $id );
		$first  = (int) $r['time'];
		$last   = (int) $r['time'];
		foreach ( $data['records'] as $oid => $o ) {
			if ( (string) $oid === $id || 'waiting' !== $o['status'] || (int) $o['page'] !== (int) $r['page'] ) {
				continue;
			}
			if ( abs( (int) $o['time'] - (int) $r['time'] ) <= self::BUNDLE_DAYS * DAY_IN_SECONDS && self::still_there( $o ) ) {
				$bundle[] = (string) $oid;
				$first    = min( $first, (int) $o['time'] );
				$last     = max( $last, (int) $o['time'] );
			}
		}
		$w = self::windows( $first, $last );
		if ( $w['due'] > $now ) {
			return; // A later change in the group pushed the after weeks back.
		}

		$url = self::url_for( (int) $r['page'] );
		$pb  = self::metrics( $url, $w['b0'], $w['b1'] );
		$pa  = null === $pb ? null : self::metrics( $url, $w['a0'], $w['a1'] );
		$kb  = $w['b0'] . '|' . $w['b1'];
		$ka  = $w['a0'] . '|' . $w['a1'];
		if ( null !== $pa ) {
			$cache[ $kb ] = $cache[ $kb ] ?? self::metrics( '', $w['b0'], $w['b1'] );
			$cache[ $ka ] = $cache[ $ka ] ?? self::metrics( '', $w['a0'], $w['a1'] );
		}
		$sb = $cache[ $kb ] ?? null;
		$sa = $cache[ $ka ] ?? null;
		if ( null === $pb || null === $pa || null === $sb || null === $sa ) {
			foreach ( $bundle as $bid ) {
				$data['records'][ $bid ]['tries'] = (int) ( $data['records'][ $bid ]['tries'] ?? 0 ) + 1;
				if ( $now > $w['due'] + self::GIVE_UP_DAYS * DAY_IN_SECONDS ) {
					$data['records'][ $bid ]['status']  = 'no_data';
					$data['records'][ $bid ]['checked'] = $now;
				}
			}
			return;
		}

		$v = self::is_mixed( $data, $bundle, $first, $w ) ? array_merge( self::judge( $pb, $pa, $sb, $sa ), array( 'verdict' => 'mixed' ) ) : self::judge( $pb, $pa, $sb, $sa );
		foreach ( $bundle as $bid ) {
			$data['records'][ $bid ] = array_merge(
				$data['records'][ $bid ],
				array(
					'status'  => 'done',
					'verdict' => $v['verdict'],
					'basis'   => $v['basis'],
					'lift'    => $v['lift'],
					'z'       => $v['z'],
					'excess'  => $v['excess'],
					'strong'  => $v['strong'],
					'pb'      => $pb,
					'pa'      => $pa,
					'source'  => $src['id'],
					'unit'    => $src['unit'],
					'windows' => array( $w['b0'], $w['b1'], $w['a0'], $w['a1'] ),
					'group'   => count( $bundle ),
					'checked' => $now,
				)
			);
		}
		if ( in_array( $v['verdict'], array( 'helped', 'neutral', 'hurt' ), true ) ) {
			self::learn( $data, $bundle, $v['verdict'], $src );
		}
		if ( 'hurt' === $v['verdict'] ) {
			self::act( $data, $bundle, $v, $src );
		}
	}

	/**
	 * Did the change move results, beyond what the whole site did?
	 *
	 * Under "no effect" this page's share of before-and-after clicks follows
	 * the rest of the site's. The test asks how far the after weeks sit from
	 * that, in widened standard deviations (see DISPERSION). Clicks are judged
	 * first; when there are too few, how often Google showed the page.
	 *
	 * @param array $pb Page before.
	 * @param array $pa Page after.
	 * @param array $sb Whole site before.
	 * @param array $sa Whole site after.
	 * @return array{verdict:string,basis:string,lift:float,z:float,excess:float,strong:bool}
	 */
	public static function judge( array $pb, array $pa, array $sb, array $sa ): array {
		$out  = array(
			'verdict' => 'unknown',
			'basis'   => 'clicks',
			'lift'    => 0.0,
			'z'       => 0.0,
			'excess'  => 0.0,
			'strong'  => false,
		);
		$test = static function ( float $x0, float $x1, float $s0, float $s1 ): array {
			// The rest of the site: the whole site less this page.
			$rest0 = max( 1.0, $s0 - $x0 );
			$rest1 = max( 1.0, $s1 - $x1 );
			$n     = $x0 + $x1;
			$p     = $rest1 / ( $rest0 + $rest1 );
			$exp   = $n * $p;
			$sd    = sqrt( max( 1e-9, $n * $p * ( 1 - $p ) * self::DISPERSION ) );
			return array(
				'z'      => round( ( $x1 - $exp ) / $sd, 2 ),
				'lift'   => $exp > 0 ? round( $x1 / $exp - 1, 3 ) : 0.0,
				'excess' => round( $x1 - $exp, 1 ),
			);
		};

		$c0 = (float) $pb['clicks'];
		$c1 = (float) $pa['clicks'];
		if ( $c0 + $c1 >= self::MIN_EVENTS ) {
			$t = $test( $c0, $c1, (float) $sb['clicks'], (float) $sa['clicks'] );
			$v = 'neutral';
			if ( $t['z'] >= 1.96 && $t['lift'] >= 0.10 ) {
				$v = 'helped';
			} elseif ( $t['z'] <= -1.96 && $t['lift'] <= -0.10 ) {
				$v = 'hurt';
			}
			return array(
				'verdict' => $v,
				'basis'   => 'clicks',
				'lift'    => $t['lift'],
				'z'       => $t['z'],
				'excess'  => $t['excess'],
				'strong'  => 'hurt' === $v && $t['z'] <= -2.33 && $t['lift'] <= -0.15,
			);
		}

		$i0 = (float) $pb['impressions'];
		$i1 = (float) $pa['impressions'];
		if ( $i0 >= 0 && $i1 >= 0 && (float) $sb['impressions'] >= 0 && (float) $sa['impressions'] >= 0 && $i0 + $i1 >= self::MIN_IMPRESSIONS ) {
			$t = $test( $i0, $i1, (float) $sb['impressions'], (float) $sa['impressions'] );
			$v = 'neutral';
			if ( $t['z'] >= 1.96 && $t['lift'] >= 0.15 ) {
				$v = 'helped';
			} elseif ( $t['z'] <= -1.96 && $t['lift'] <= -0.15 ) {
				$v = 'hurt';
			}
			// Never changed back on how often it was shown alone: that moves
			// with rankings far more than with a description.
			return array(
				'verdict' => $v,
				'basis'   => 'impressions',
				'lift'    => $t['lift'],
				'z'       => $t['z'],
				'excess'  => 0.0,
				'strong'  => false,
			);
		}
		return $out;
	}

	/**
	 * Did anything else change the page in the weeks being compared?
	 *
	 * @param array  $data   Data.
	 * @param array  $bundle Records judged together.
	 * @param int    $first  Time of the first change in the group.
	 * @param array  $w      Windows.
	 * @return bool
	 */
	private static function is_mixed( array $data, array $bundle, int $first, array $w ): bool {
		$r     = $data['records'][ $bundle[0] ];
		$start = (int) strtotime( $w['b0'] . ' 00:00:00 UTC' );
		$end   = (int) strtotime( $w['a1'] . ' 23:59:59 UTC' );
		foreach ( $data['records'] as $oid => $o ) {
			if ( in_array( (string) $oid, $bundle, true ) || (int) $o['page'] !== (int) $r['page'] ) {
				continue;
			}
			if ( (int) $o['time'] >= $start && (int) $o['time'] <= $end ) {
				return true; // Another change on this page in those weeks.
			}
		}
		// The page itself (its title, text or SEO title) edited since.
		foreach ( $bundle as $bid ) {
			$sig = (string) ( $data['records'][ $bid ]['sig'] ?? '' );
			if ( '' !== $sig && self::page_signature( (int) $r['page'] ) !== $sig ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A fingerprint of what someone (not the Brain) controls on a page: its
	 * title, text, excerpt and SEO title. When it differs from the one taken
	 * at the time of the change, the page was edited.
	 *
	 * @param int $page Page ID (0 = homepage listing posts).
	 * @return string
	 */
	public static function page_signature( int $page ): string {
		if ( $page <= 0 ) {
			return '';
		}
		$post = get_post( $page );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		return md5( $post->post_title . "\n" . $post->post_content . "\n" . $post->post_excerpt . "\n" . (string) get_post_meta( $page, '_dfseo_title', true ) );
	}

	/**
	 * Is the change still in place, exactly as the Brain made it?
	 *
	 * @param array $r Record.
	 * @return bool
	 */
	private static function still_there( array $r ): bool {
		if ( 'option' === $r['target'] ) {
			return (string) get_option( $r['key'], '' ) === (string) $r['after'];
		}
		if ( 'post' === $r['target'] && get_post( (int) $r['object'] ) ) {
			return (string) get_post_meta( (int) $r['object'], $r['key'], true ) === (string) $r['after'];
		}
		return false;
	}

	/**
	 * The address search engines know a page by.
	 *
	 * @param int $page Page ID (0 = homepage listing posts).
	 * @return string
	 */
	private static function url_for( int $page ): string {
		return $page > 0 ? (string) get_permalink( $page ) : home_url( '/' );
	}

	// ─── Learning ──────────────────────────────────────────────────────────

	/**
	 * Count the result towards each kind of change in the group, and towards
	 * the wording a description used. Changes judged together share the
	 * credit; numbers that are not exact count half.
	 *
	 * @param array  $data    Data (changed in place).
	 * @param array  $bundle  Records judged together.
	 * @param string $verdict helped|neutral|hurt.
	 * @param array  $src     Results source.
	 * @return void
	 */
	private static function learn( array &$data, array $bundle, string $verdict, array $src ): void {
		$weight = ( empty( $src['strong'] ) ? 0.5 : 1.0 ) / max( 1, count( $bundle ) );
		foreach ( $bundle as $bid ) {
			$r    = $data['records'][ $bid ];
			$type = (string) $r['type'];
			if ( ! isset( $data['stats'][ $type ] ) ) {
				$data['stats'][ $type ] = array(
					'helped'  => 0.0,
					'neutral' => 0.0,
					'hurt'    => 0.0,
				);
			}
			$data['stats'][ $type ][ $verdict ] = round( (float) $data['stats'][ $type ][ $verdict ] + $weight, 3 );

			$is_desc = in_array( $type, array( 'description', 'ai_description' ), true ) || ( 'setting' === $type && 'dfseo_home_description' === $r['key'] );
			if ( $is_desc && 'neutral' !== $verdict && '' !== trim( (string) $r['after'] ) ) {
				$page    = (int) $r['page'];
				$keyword = $page > 0 ? DFSEO_Analysis::normalise_text( (string) get_post_meta( $page, '_dfseo_focus_keyword', true ) ) : '';
				foreach ( self::features( (string) $r['after'], $keyword, self::is_opening( $page, (string) $r['after'] ) ) as $f ) {
					if ( ! isset( $data['style'][ $f ] ) ) {
						$data['style'][ $f ] = array(
							'helped' => 0.0,
							'hurt'   => 0.0,
						);
					}
					$data['style'][ $f ][ $verdict ] = round( (float) $data['style'][ $f ][ $verdict ] + $weight, 3 );
				}
			}
		}
	}

	/**
	 * Traits of a description the Brain learns about.
	 *
	 * @param string $text    Description.
	 * @param string $keyword Focus keyword, normalised, or ''.
	 * @param bool   $opening Taken from the start of the page.
	 * @return string[]
	 */
	public static function features( string $text, string $keyword = '', bool $opening = false ): array {
		$f   = array();
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
		if ( '' !== $keyword && false !== strpos( DFSEO_Analysis::normalise_text( $text ), $keyword ) ) {
			$f[] = 'keyword';
		}
		if ( preg_match( '/\d/', $text ) ) {
			$f[] = 'number';
		}
		$f[] = $len >= 140 ? 'long' : 'short';
		if ( preg_match_all( '/[.!?](?:["\')\]]*)(?:\s|$)/u', $text ) >= 2 ) {
			$f[] = 'two_sentences';
		}
		if ( preg_match( '/\byou(?:r|rs|\'ll|\'re)?\b/iu', $text ) ) {
			$f[] = 'you';
		}
		if ( $opening ) {
			$f[] = 'opening';
		}
		return $f;
	}

	/**
	 * Does a description start with the page's first sentence?
	 *
	 * @param int    $page Page ID.
	 * @param string $text Description.
	 * @return bool
	 */
	private static function is_opening( int $page, string $text ): bool {
		$post = $page > 0 ? get_post( $page ) : null;
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		$source = '' !== trim( (string) $post->post_excerpt ) ? (string) $post->post_excerpt : (string) $post->post_content;
		$first  = DFSEO_Brain_Text::sentences( DFSEO_Brain_Text::readable( $source ), 1 );
		return ! empty( $first[0] ) && 0 === strpos( $text, (string) $first[0] );
	}

	/**
	 * What the Brain has learned about wording on this site: a small bonus or
	 * penalty per trait, once each trait has been judged a few times.
	 *
	 * @return array<string,float>
	 */
	public static function style_weights(): array {
		$out = array();
		foreach ( (array) self::data()['style'] as $f => $c ) {
			$h = (float) ( $c['helped'] ?? 0 );
			$u = (float) ( $c['hurt'] ?? 0 );
			if ( $h + $u < 3 ) {
				continue;
			}
			$out[ (string) $f ] = round( ( ( $h + 1 ) / ( $h + $u + 2 ) - 0.5 ) * 0.5, 3 );
		}
		return $out;
	}

	/**
	 * Results for one kind of change, for the Brain's trust in it.
	 *
	 * @param string $type Fix type.
	 * @return array{helped:float,hurt:float}
	 */
	public static function outcomes( string $type ): array {
		$s = (array) ( self::data()['stats'][ $type ] ?? array() );
		return array(
			'helped' => (float) ( $s['helped'] ?? 0 ),
			'hurt'   => (float) ( $s['hurt'] ?? 0 ),
		);
	}

	/**
	 * Has this kind of change missed on this page too often to try again?
	 *
	 * @param int    $page Page ID.
	 * @param string $type Fix type.
	 * @return bool
	 */
	public static function is_blocked( int $page, string $type ): bool {
		return (int) ( self::data()['blocked'][ $type . ':' . $page ] ?? 0 ) >= self::BLOCK_AFTER;
	}

	// ─── Acting on a change that hurt ──────────────────────────────────────

	/**
	 * Change back what hurt: by itself on Autopilot when the numbers are
	 * exact, the evidence is strong and the change was its own; otherwise
	 * offer it to you.
	 *
	 * @param array $data   Data (changed in place).
	 * @param array $bundle Records judged together.
	 * @param array $v      Verdict.
	 * @param array $src    Results source.
	 * @return void
	 */
	private static function act( array &$data, array $bundle, array $v, array $src ): void {
		$auto = 'autopilot' === DFSEO_Brain::settings()['mode'] && ! empty( $src['strong'] ) && ! empty( $v['strong'] );
		foreach ( $bundle as $bid ) {
			$r = $data['records'][ $bid ];
			if ( ! self::still_there( $r ) ) {
				continue;
			}
			if ( $auto && 'autopilot' === $r['by'] ) {
				self::$reverting = true;
				$res             = DFSEO_Brain::instance()->undo( $bid, false );
				self::$reverting = false;
				if ( ! empty( $res['ok'] ) ) {
					$data['records'][ $bid ]['action'] = 'reverted';
					self::after_revert( $data, $data['records'][ $bid ] );
					continue;
				}
			}
			$data['offers'][ $bid ]            = self::offer_for( $data['records'][ $bid ] );
			$data['records'][ $bid ]['action'] = 'offered';
			DFSEO_Brain::enqueue( $data['offers'][ $bid ] );
		}
	}

	/**
	 * After a change is put back: do not make that exact change again, and
	 * after repeated misses stop writing that kind of thing for the page.
	 *
	 * @param array $data Data (changed in place).
	 * @param array $r    Record.
	 * @return void
	 */
	private static function after_revert( array &$data, array $r ): void {
		$key                     = $r['type'] . ':' . (int) $r['page'];
		$data['blocked'][ $key ] = (int) ( $data['blocked'][ $key ] ?? 0 ) + 1;
		DFSEO_Brain::never_again( substr( md5( $r['type'] . '|' . ( 'option' === $r['target'] ? 0 : (int) $r['object'] ) . '|' . $r['key'] . '|' . $r['before'] . '|' . $r['after'] ), 0, 12 ) );
	}

	/**
	 * A "change it back" fix for the queue.
	 *
	 * @param array $r Record.
	 * @return array
	 */
	private static function offer_for( array $r ): array {
		$empty = array(
			'description'    => __( '(empty — Google writes its own snippet again)', 'dadsfam-seo' ),
			'ai_description' => __( '(empty — Google writes its own snippet again)', 'dadsfam-seo' ),
			'title'          => __( '(empty — the site\'s usual title for this page)', 'dadsfam-seo' ),
			'ai_title'       => __( '(empty — the site\'s usual title for this page)', 'dadsfam-seo' ),
			'schema'         => __( '(empty — the usual schema for this kind of page)', 'dadsfam-seo' ),
			'setting'        => __( '(empty — the plugin works it out again)', 'dadsfam-seo' ),
		);
		return array(
			'id'          => 'r' . substr( md5( (string) $r['id'] ), 0, 11 ),
			'type'        => (string) $r['type'],
			'target'      => (string) $r['target'],
			'post'        => (int) $r['object'],
			'page'        => (int) $r['page'],
			'label'       => (string) $r['label'],
			'key'         => (string) $r['key'],
			'before'      => (string) $r['after'],
			'after'       => (string) $r['before'],
			'after_label' => '' === (string) $r['before'] ? (string) ( $empty[ $r['type'] ] ?? __( '(empty)', 'dadsfam-seo' ) ) : '',
			'confidence'  => 0.9,
			'reason'      => self::explain( $r ),
			'priority'    => 100.0,
			'found'       => time(),
			'source'      => 'results',
			'entry'       => (string) $r['id'],
		);
	}

	/**
	 * The result in one plain sentence.
	 *
	 * @param array $r Record (done).
	 * @return string
	 */
	public static function explain( array $r ): string {
		$basis = (string) ( $r['basis'] ?? 'clicks' );
		$b     = (int) ( $r['pb'][ $basis ] ?? 0 );
		$a     = (int) ( $r['pa'][ $basis ] ?? 0 );
		$pct   = (int) round( abs( (float) ( $r['lift'] ?? 0 ) ) * 100 );
		$what  = 'impressions' === $basis
			? __( 'times Google showed this page', 'dadsfam-seo' )
			: ( 'visits' === ( $r['unit'] ?? 'clicks' ) ? __( 'visits from search engines', 'dadsfam-seo' ) : __( 'clicks from Google', 'dadsfam-seo' ) );
		switch ( (string) ( $r['verdict'] ?? '' ) ) {
			case 'helped':
				/* translators: 1: percentage, 2: what was counted, 3: count in the 4 weeks before, 4: count in the 4 weeks after. */
				$text = sprintf( __( 'Worked: %1$d%% more %2$s than the rest of your site would suggest (%3$s in the four weeks before, %4$s after).', 'dadsfam-seo' ), $pct, $what, number_format_i18n( $b ), number_format_i18n( $a ) );
				break;
			case 'hurt':
				/* translators: 1: percentage, 2: what was counted, 3: count in the 4 weeks before, 4: count in the 4 weeks after. */
				$text = sprintf( __( 'Since this change, %1$d%% fewer %2$s than the rest of your site would suggest (%3$s in the four weeks before, %4$s after).', 'dadsfam-seo' ), $pct, $what, number_format_i18n( $b ), number_format_i18n( $a ) );
				break;
			case 'neutral':
				/* translators: 1: what was counted, 2: count before, 3: count after. */
				$text = sprintf( __( 'No clear change in %1$s (%2$s before, %3$s after).', 'dadsfam-seo' ), $what, number_format_i18n( $b ), number_format_i18n( $a ) );
				break;
			case 'mixed':
				return __( 'The page was also changed in other ways in those weeks, so this change cannot be judged on its own.', 'dadsfam-seo' );
			case 'unknown':
				/* translators: 1: count before, 2: count after. */
				$text = sprintf( __( 'Too little search traffic to judge (%1$s before, %2$s after).', 'dadsfam-seo' ), number_format_i18n( $b ), number_format_i18n( $a ) );
				break;
			default:
				return '';
		}
		// Answer engines (GEO): visits from ChatGPT, Perplexity, Claude and
		// the like, when the source counts them.
		$ai0 = (int) ( $r['pb']['ai'] ?? -1 );
		$ai1 = (int) ( $r['pa']['ai'] ?? -1 );
		if ( $ai0 >= 0 && $ai1 >= 0 && $ai0 + $ai1 > 0 ) {
			/* translators: 1: visits before, 2: visits after. */
			$text .= ' ' . sprintf( __( 'Visits from AI assistants: %1$s before, %2$s after.', 'dadsfam-seo' ), number_format_i18n( $ai0 ), number_format_i18n( $ai1 ) );
		}
		return $text;
	}

	/**
	 * "Change it back" fixes waiting for you, for the Brain's queue.
	 *
	 * @return array[]
	 */
	public static function offers(): array {
		return array_values( (array) self::data()['offers'] );
	}

	/**
	 * You applied or turned down a "change it back" fix.
	 *
	 * @param array  $p    The fix.
	 * @param string $what applied|dismissed.
	 * @return void
	 */
	public static function offer_done( array $p, string $what ): void {
		$data = self::data();
		$id   = (string) ( $p['entry'] ?? '' );
		unset( $data['offers'][ $id ] );
		if ( isset( $data['records'][ $id ] ) ) {
			$data['records'][ $id ]['action'] = 'applied' === $what ? 'reverted' : 'kept';
			if ( 'applied' === $what ) {
				self::after_revert( $data, $data['records'][ $id ] );
			}
		}
		self::save( $data );
	}

	// ─── Reporting ─────────────────────────────────────────────────────────

	/**
	 * What has been measured, in short.
	 *
	 * @param int $recent How many recent results to include.
	 * @return array
	 */
	public static function summary( int $recent = 10 ): array {
		$data   = self::data();
		$counts = array_fill_keys( array( 'helped', 'neutral', 'hurt', 'unknown', 'mixed' ), 0 );
		$wait   = 0;
		$next   = 0;
		$gain   = 0.0;
		$back   = 0;
		$done   = array();
		foreach ( $data['records'] as $r ) {
			if ( 'waiting' === $r['status'] ) {
				++$wait;
				$due  = self::windows( (int) $r['time'], (int) $r['time'] )['due'];
				$next = $next ? min( $next, $due ) : $due;
				continue;
			}
			if ( 'done' !== $r['status'] ) {
				continue;
			}
			$counts[ $r['verdict'] ] = ( $counts[ $r['verdict'] ] ?? 0 ) + 1;
			if ( 'helped' === $r['verdict'] && 'clicks' === ( $r['basis'] ?? '' ) ) {
				$gain += (float) ( $r['excess'] ?? 0 ) / max( 1, (int) ( $r['group'] ?? 1 ) );
			}
			if ( 'reverted' === ( $r['action'] ?? '' ) ) {
				++$back;
			}
			$done[] = $r;
		}
		usort(
			$done,
			static function ( $a, $b ) {
				return (int) ( $b['checked'] ?? 0 ) <=> (int) ( $a['checked'] ?? 0 );
			}
		);
		$list = array();
		foreach ( array_slice( $done, 0, max( 0, $recent ) ) as $r ) {
			$basis  = (string) ( $r['basis'] ?? 'clicks' );
			$list[] = array(
				'entry'    => (string) $r['id'],
				'page'     => (int) $r['page'],
				'title'    => (int) $r['page'] > 0 ? html_entity_decode( wp_strip_all_tags( get_the_title( (int) $r['page'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : __( 'Homepage', 'dadsfam-seo' ),
				'type'     => (string) $r['type'],
				'key'      => (string) $r['key'],
				'after'    => (string) $r['after'],
				'verdict'  => (string) $r['verdict'],
				'basis'    => $basis,
				'before_n' => (int) ( $r['pb'][ $basis ] ?? 0 ),
				'after_n'  => (int) ( $r['pa'][ $basis ] ?? 0 ),
				'lift'     => (float) ( $r['lift'] ?? 0 ),
				'position' => array( (float) ( $r['pb']['position'] ?? 0 ), (float) ( $r['pa']['position'] ?? 0 ) ),
				'action'   => (string) ( $r['action'] ?? '' ),
				'why'      => self::explain( $r ),
				'checked'  => (int) ( $r['checked'] ?? 0 ),
			);
		}
		return array(
			'source'   => self::source(),
			'measured' => array_sum( $counts ),
			'counts'   => $counts,
			'waiting'  => $wait,
			'next_due' => $next,
			'gain'     => (int) round( $gain ),
			'reverted' => $back,
			'offered'  => count( (array) $data['offers'] ),
			'style'    => self::style_weights(),
			'recent'   => $list,
		);
	}
}
