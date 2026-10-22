<?php
/**
 * SEO Brain self-review — the Brain checks its own earlier work.
 *
 * Everything Autopilot ever wrote that is still on the site exactly as it
 * wrote it is read again with the Brain's checks of today. What those
 * checks would never write now is taken back, or offered back:
 *
 *  - a description that cannot stand alone in a search result (sample or
 *    test text, a content note, the writer talking, a client's praise, a
 *    sentence that needs the one before it, one said twice, words a page
 *    builder split);
 *  - a keyword that is half a name ("acorn kids surf's"), half a sentence
 *    ("board works"), about you and me ("post your business"), only
 *    words like "free" and "pro", or a product line without what the
 *    product is;
 *  - a link on the start of a longer name ("Hand cuff" in "Hand cuff
 *    pouch"), on a sentence every page repeats, or on the site's own name;
 *  - a redirect to a page that is gone;
 *  - anything on a page that turned out to be sample or test text.
 *
 * On Autopilot the Brain takes back by itself only what it is sure of
 * (sample and test text, split words, half a name, the wrong link, a dead
 * redirect), then thinks about that page again at once, so a better value
 * replaces it when there is one. Everything else it offers back, with the
 * reason, for you to decide; in "Ask me first", all of it. Your own work
 * is never touched: only values the Brain wrote, unchanged since. A value
 * you changed is a lesson instead: the Brain learns from your edit. A value
 * on a page that is gone teaches nothing.
 *
 * It learns from you here too: a value it took back that you put back
 * stays, and once you have put back two for one reason it asks before
 * taking back anything for that reason again; once you have turned down
 * three offers for one reason, and taken none, it stops offering that
 * reason.
 *
 * Runs on this server, a few values per run.
 *
 * @package DadsFam_SEO
 * @since   2.18.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Brain's review of its own changes.
 */
final class DFSEO_Brain_Review {

	/** What the review keeps. */
	const OPT = 'dfseo_brain_review';

	/** Values taken back (or offered back) per run, at most. */
	const PER_RUN = 12;

	/** The kinds of change it reviews. */
	const TYPES = array( 'keyword', 'description', 'title', 'alt', 'interlink', 'redirect' );

	/** Days a change must stay untouched before it counts as one you kept. */
	const KEPT_DAYS = 14;

	/** Values checked again per run to see whether they were kept. */
	const CONFIRM_PER_RUN = 40;

	/** Offers waiting at most: the rest wait their turn. */
	const MAX_OFFERS = 40;

	/**
	 * Reasons sure enough for Autopilot to take a value back by itself: only
	 * where the proof cannot be read two ways (2.18.0). Sample text a theme,
	 * a page builder or WordPress wrote, on the value or its page; a page of
	 * nothing but "Coming soon!"; words a page builder split; a content note;
	 * a keyword that stops half-way ("plumbing in the") or says nothing ("free
	 * and pro"); a link that cuts another page's name in two, or names the
	 * site on a link to one of its products; a redirect to a page that is
	 * gone. Every other reason, and every judgment call ("This text will be
	 * replaced later", "a level tutors", one split word, the site's name on a
	 * link to its team), is offered, for you to decide.
	 */
	const SURE = array( 'placeholder_page', 'placeholder', 'broken', 'note', 'cut_off', 'generic', 'longer_name', 'brand', 'target_gone' );

	/**
	 * Reasons about the page, not the value: a value taken back for one is
	 * never refused for that page, so once the page has real words the Brain
	 * may write it again (2.18.0).
	 */
	const PAGE_REASONS = array( 'placeholder_page', 'test_page' );

	/**
	 * Reasons that may pass: a redirect taken back because the page it sent
	 * people to is gone is never refused, as that page may be published
	 * again (2.18.0).
	 */
	const PASSING = array( 'target_gone' );

	/** Values you put back, for one reason, before Autopilot asks you first about that reason. */
	const PUT_BACK_LIMIT = 2;

	/** Offers you turned down, for one reason (and took none), before that reason is no longer offered. */
	const TURNED_DOWN_LIMIT = 3;

	/**
	 * The version of the review's checks. Each value taken back keeps the
	 * reason and this version, so a later release that finds a check was
	 * wrong can let those values be offered again (release()).
	 */
	const RULES = 1;

	/**
	 * Changes kept, by type, for this request.
	 *
	 * @var array<string,int>|null
	 */
	private static $kept_n = null;

	/**
	 * The data as a review run last read or saved it (2.18.0): what you do
	 * while a run goes on (a value put back, an offer answered) is kept
	 * when the run saves, never overwritten by its older copy.
	 *
	 * @var array|null
	 */
	private static $base = null;

	/**
	 * Everything kept, with defaults.
	 *
	 * @return array
	 */
	public static function data( bool $fresh = false ): array {
		if ( $fresh ) {
			wp_cache_delete( self::OPT, 'options' );
		}
		$d = get_option( self::OPT, array() );
		$d = is_array( $d ) ? $d : array();
		$d = array_merge(
			array(
				'done'        => array(), // Journal entry ID => version that reviewed it, or 'edited'.
				'kept'        => array(), // Journal entry ID => true: yours to keep (offer turned down, or put back).
				'ok'          => array(), // Type => entry ID => time made: reviewed and fine.
				'stayed'      => array(), // Type => entry ID => time made: fine, and still as made KEPT_DAYS later.
				'no'          => array(), // "type|post|hash" => [t: time, r: reason, v: RULES, k: keyword]: taken back, never offered again.
				'offers'      => array(), // Fix ID => offer, waiting for you.
				'recent'      => array(), // The latest values taken back.
				'counts'      => array(), // Reason => how many were taken back.
				'days'        => array(), // Y-m-d => how many were taken back that day.
				'put_back'    => array(), // Reason => values you put back.
				'real'        => array(), // Page => time: you said it is a real page, not a test.
				'turned_down' => array(), // Reason => offers you turned down.
				'agreed'      => array(), // Reason => offers you took.
				'cursor'      => 0,       // Where the look at kept values goes on from.
				'rcursor'     => 0,       // Where the look at redirects that passed goes on from.
				'last'        => 0,
			),
			$d
		);
		foreach ( array( 'done', 'kept', 'ok', 'stayed', 'no', 'offers', 'recent', 'counts', 'days', 'put_back', 'turned_down', 'agreed', 'real' ) as $k ) {
			$d[ $k ] = is_array( $d[ $k ] ) ? $d[ $k ] : array();
		}
		return $d;
	}

	/**
	 * Save. During a review run, with what you did meanwhile kept.
	 *
	 * @param array $d Data (as saved, after).
	 * @return void
	 */
	private static function save( array &$d ): void {
		if ( null !== self::$base ) {
			$d = self::merge_yours( $d, self::$base, self::data( true ) );
		}
		$d['recent'] = array_slice( (array) $d['recent'], -20 );
		$d['no']     = array_slice( (array) $d['no'], -500, null, true );
		$d['days']   = array_slice( (array) $d['days'], -60, null, true );
		update_option( self::OPT, $d, false );
		if ( null !== self::$base ) {
			self::$base = $d;
		}
		self::$kept_n = null;
	}

	/**
	 * A run's data with what you did since it last read or saved it (2.18.0):
	 * the counts you moved, the values you put back or kept, the offers you
	 * answered and the refusals that went with them.
	 *
	 * @param array $d    The run's data.
	 * @param array $base The data as the run last read or saved it.
	 * @param array $now  The data as it is now.
	 * @return array
	 */
	private static function merge_yours( array $d, array $base, array $now ): array {
		foreach ( array( 'put_back', 'turned_down', 'agreed', 'counts', 'days' ) as $k ) {
			foreach ( array_keys( (array) $base[ $k ] + (array) $now[ $k ] ) as $sub ) {
				$delta = (int) ( $now[ $k ][ $sub ] ?? 0 ) - (int) ( $base[ $k ][ $sub ] ?? 0 );
				if ( 0 !== $delta ) {
					$d[ $k ][ $sub ] = max( 0, (int) ( $d[ $k ][ $sub ] ?? 0 ) + $delta );
				}
			}
		}
		foreach ( array( 'kept', 'no', 'offers', 'done', 'real' ) as $k ) {
			foreach ( array_keys( (array) $base[ $k ] + (array) $now[ $k ] ) as $sub ) {
				$was = $base[ $k ][ $sub ] ?? null;
				$is  = $now[ $k ][ $sub ] ?? null;
				if ( $was === $is ) {
					continue;
				}
				if ( null === $is ) {
					unset( $d[ $k ][ $sub ] );
				} else {
					$d[ $k ][ $sub ] = $is;
				}
			}
		}
		$key  = static function ( $r ): string {
			return (string) ( $r['entry'] ?? '' ) . '|' . (int) ( $r['time'] ?? 0 );
		};
		$had  = array_flip( array_map( $key, (array) $base['recent'] ) );
		$has  = array_flip( array_map( $key, (array) $now['recent'] ) );
		$mine = array();
		foreach ( (array) $d['recent'] as $r ) {
			$k = $key( $r );
			if ( ! isset( $had[ $k ] ) || isset( $has[ $k ] ) ) {
				$mine[ $k ] = $r; // Not one you took out since.
			}
		}
		foreach ( (array) $now['recent'] as $r ) {
			$k = $key( $r );
			if ( ! isset( $had[ $k ] ) && ! isset( $mine[ $k ] ) ) {
				$mine[ $k ] = $r; // One you added since.
			}
		}
		uasort(
			$mine,
			static function ( $a, $b ) {
				return (int) ( $a['time'] ?? 0 ) <=> (int) ( $b['time'] ?? 0 );
			}
		);
		$d['recent'] = array_values( $mine );
		return $d;
	}

	/**
	 * Forget everything (uninstall, reset).
	 *
	 * @return void
	 */
	public static function reset(): void {
		delete_option( self::OPT );
		self::$kept_n = null;
	}

	/**
	 * One review run.
	 *
	 * @param float $deadline microtime() to stop at.
	 * @return int[] Pages whose fields were taken back, to think about again now.
	 */
	public static function run( float $deadline ): array {
		$s = DFSEO_Brain::settings();
		if ( 'off' === $s['mode'] ) {
			return array();
		}
		try {
			return self::review( $s, $deadline );
		} finally {
			self::$base = null;
		}
	}

	/**
	 * The run itself.
	 *
	 * @param array $s        Brain settings.
	 * @param float $deadline microtime() to stop at.
	 * @return int[]
	 */
	private static function review( array $s, float $deadline ): array {
		$auto       = 'autopilot' === $s['mode'];
		$brain      = DFSEO_Brain::instance();
		$journal    = DFSEO_Brain::journal();
		$d          = self::data( true );
		self::$base = $d;
		// The newest entry for each field: an older one was changed since.
		$latest = array();
		$ids    = array();
		foreach ( $journal as $i => $e ) {
			$latest[ self::field( $e ) ] = $i;
			$ids[ (string) $e['id'] ]    = $i;
		}
		// Entries gone from the journal need no record.
		$d['done'] = array_intersect_key( $d['done'], $ids );
		$d['kept'] = array_intersect_key( $d['kept'], $ids );
		foreach ( array( 'ok', 'stayed' ) as $k ) {
			foreach ( $d[ $k ] as $type => $list ) {
				$d[ $k ][ $type ] = array_intersect_key( (array) $list, $ids );
			}
		}
		$touched = array();
		$acted   = 0;

		// Offers waiting: one whose change is gone or replaced has nothing
		// left to take back; one you changed since is a lesson; one sure
		// enough is taken back now that Autopilot is on.
		foreach ( $d['offers'] as $oid => $p ) {
			$i = $ids[ (string) ( $p['undo'] ?? '' ) ] ?? null;
			if ( null === $i || ! empty( $journal[ $i ]['undone'] ) || ( $latest[ self::field( $journal[ $i ] ) ] ?? -1 ) !== $i || self::muted( (string) ( $p['review'] ?? '' ), $d ) ) {
				unset( $d['offers'][ $oid ] );
				continue;
			}
			$e      = $journal[ $i ];
			$change = self::changed( $brain, $e );
			if ( 'gone' === $change ) {
				unset( $d['offers'][ $oid ] );
				continue;
			}
			if ( '' !== $change ) {
				unset( $d['offers'][ $oid ] );
				self::learn_once( $d, $e, $change, $brain );
				continue;
			}
			if ( $auto && $acted < self::PER_RUN && ! DFSEO_Brain_Health::lost() && self::sure( (string) ( $p['review'] ?? '' ), $d ) && self::switched_on( $e, $s ) ) {
				unset( $d['offers'][ $oid ] );
				if ( self::take_back( $d, $e, (string) $p['review'], $brain ) ) {
					$touched[] = (int) ( $e['page'] ?? $e['object'] ?? 0 );
					++$acted;
				}
			}
		}

		foreach ( $journal as $i => $e ) {
			// A run that lost its place (another took over) stops here.
			if ( $acted >= self::PER_RUN || microtime( true ) > $deadline || DFSEO_Brain_Health::lost() ) {
				break;
			}
			$id   = (string) $e['id'];
			$type = (string) ( $e['type'] ?? '' );
			if ( ! empty( $e['undone'] ) || 'autopilot' !== (string) ( $e['by'] ?? '' ) || ! in_array( $type, self::TYPES, true ) || ( $latest[ self::field( $e ) ] ?? -1 ) !== $i ) {
				continue;
			}
			// Redirects live in DadsFam SEO Pro: without it they cannot be
			// read, which is no sign that you changed them.
			if ( 'redirect' === $type && ! has_filter( 'dfseo_redirect_target' ) ) {
				continue;
			}
			$done = (string) ( $d['done'][ $id ] ?? '' );
			if ( DFSEO_VERSION === $done || 'edited' === $done || isset( $d['kept'][ $id ] ) || self::offered( $d, $id ) ) {
				continue;
			}
			$d['done'][ $id ] = DFSEO_VERSION;
			$change           = self::changed( $brain, $e );
			if ( 'gone' === $change ) {
				// The page was deleted or unpublished: nothing to judge, and no
				// lesson in it (looked at again after the next update).
				unset( $d['ok'][ $type ][ $id ], $d['stayed'][ $type ][ $id ] );
				continue;
			}
			if ( '' !== $change ) {
				// You changed what the Brain wrote: that is a lesson in what you
				// want, not a mistake to take back. Learned once.
				self::learn_once( $d, $e, $change, $brain );
				continue;
			}
			$flaw = self::flaw( $e );
			if ( '' === $flaw || self::muted( $flaw, $d ) ) {
				$d['ok'][ $type ][ $id ] = (int) ( $e['time'] ?? time() );
				continue;
			}
			if ( ! self::switched_on( $e, $s ) ) {
				continue; // You switched this kind of fix off: the Brain leaves it be.
			}
			unset( $d['ok'][ $type ][ $id ], $d['stayed'][ $type ][ $id ] );
			if ( $auto && self::sure( $flaw, $d ) ) {
				if ( self::take_back( $d, $e, $flaw, $brain ) ) {
					$page = (int) ( $e['page'] ?? $e['object'] ?? 0 );
					if ( $page > 0 ) {
						$touched[] = $page;
					}
					++$acted;
				} else {
					// Not taken back this time: looked at again later (2.18.0).
					$d['ok'][ $type ][ $id ] = (int) ( $e['time'] ?? time() );
				}
				continue;
			}
			if ( count( $d['offers'] ) >= self::MAX_OFFERS ) {
				unset( $d['done'][ $id ] ); // Looked at again once you have answered some.
				continue;
			}
			$p                       = self::offer_for( $e, $flaw, self::why( $flaw, $e, false ) );
			$d['offers'][ $p['id'] ] = $p;
			++$acted;
		}
		self::confirm( $d, $journal, $ids, $latest, $brain, $deadline );
		self::recheck( $d, $journal, $ids, $latest, $brain, $deadline );
		if ( $acted < self::PER_RUN && ! DFSEO_Brain_Health::lost() ) {
			$acted += self::recheck_redirects( $d, $journal, $ids, $latest, $brain, $deadline, $auto, $s, self::PER_RUN - $acted );
		}
		$d['last'] = time();
		if ( DFSEO_Brain_Health::owns() ) {
			self::save( $d );
		}
		return array_values( array_filter( array_unique( $touched ) ) );
	}

	/**
	 * Is an entry's change waiting as an offer already?
	 *
	 * @param array  $d  Review data.
	 * @param string $id Journal entry ID.
	 * @return bool
	 */
	private static function offered( array $d, string $id ): bool {
		foreach ( $d['offers'] as $p ) {
			if ( (string) ( $p['undo'] ?? '' ) === $id ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Is a reason sure enough for Autopilot to act on by itself here? Not
	 * once you have put back values it took back for that reason.
	 *
	 * @param string $flaw Reason code.
	 * @param array  $d    Review data.
	 * @return bool
	 */
	private static function sure( string $flaw, array $d ): bool {
		return in_array( $flaw, self::SURE, true ) && (int) ( $d['put_back'][ $flaw ] ?? 0 ) < self::PUT_BACK_LIMIT;
	}

	/**
	 * Has a reason been turned down often enough that it is no longer
	 * offered (three offers turned down, none taken)?
	 *
	 * @param string $flaw Reason code.
	 * @param array  $d    Review data.
	 * @return bool
	 */
	private static function muted( string $flaw, array $d ): bool {
		return '' !== $flaw && (int) ( $d['turned_down'][ $flaw ] ?? 0 ) >= self::TURNED_DOWN_LIMIT && 0 === (int) ( $d['agreed'][ $flaw ] ?? 0 );
	}

	/**
	 * Is this kind of fix switched on? One you switched off is left as it is.
	 *
	 * @param array $e Journal entry.
	 * @param array $s Brain settings.
	 * @return bool
	 */
	private static function switched_on( array $e, array $s ): bool {
		return ! empty( $s['fixes'][ (string) ( $e['type'] ?? '' ) ] );
	}

	/**
	 * Take back one of Autopilot's changes, and remember why.
	 *
	 * @param array       $d     Review data (changed in place, and saved).
	 * @param array       $e     Journal entry.
	 * @param string      $flaw  Reason code.
	 * @param DFSEO_Brain $brain The Brain.
	 * @return bool Taken back.
	 */
	private static function take_back( array &$d, array $e, string $flaw, DFSEO_Brain $brain ): bool {
		$id = (string) $e['id'];
		// One that failed three runs in a row waits a week (2.18.0).
		if ( DFSEO_Brain_Health::fix_held( $id ) ) {
			return false;
		}
		// Noted like a fix being applied: an error taking this one back
		// (another plugin's code on the save, often) is worked around, and
		// the review goes on with the others (2.18.0).
		DFSEO_Brain_Health::at( (int) ( $e['page'] ?? $e['object'] ?? 0 ), $id );
		try {
			$r = $brain->undo( $id, false );
		} catch ( Throwable $t ) {
			DFSEO_Brain_Health::failed( $t );
			DFSEO_Brain_Health::at( 0 );
			return false;
		}
		DFSEO_Brain_Health::at( 0 );
		if ( empty( $r['ok'] ) ) {
			return false;
		}
		$type = (string) $e['type'];
		$why  = self::why( $flaw, $e );
		self::note( $id, $flaw, $why );
		// Never offered for that page (or that dead address) again: a
		// redirect the review was wrong about is put back with "Put it back",
		// never made and taken back in a loop (2.18.0). Not for a reason about
		// the page: the Brain writes nothing for it while it shows sample
		// text, and may write the value again once it has real words.
		if ( ! in_array( $flaw, self::PAGE_REASONS, true ) && ! in_array( $flaw, self::PASSING, true ) ) {
			self::refuse( $d, $e, $flaw );
			if ( 'keyword' === $type ) {
				DFSEO_Brain::never_keyword( (int) $e['object'], (string) $e['after'] );
			}
		}
		self::count( $d, $e, $flaw, $why, (string) ( $e['show_after'] ?? $e['after'] ) );
		self::save( $d );
		return true;
	}

	/**
	 * Count a value taken back, for the screen and the weekly email.
	 *
	 * @param array  $d     Review data (changed in place).
	 * @param array  $e     Journal entry (or offer).
	 * @param string $flaw  Reason code.
	 * @param string $why   Reason, for people.
	 * @param string $value What was taken back, as shown.
	 * @return void
	 */
	private static function count( array &$d, array $e, string $flaw, string $why, string $value ): void {
		$d['recent'][]        = array(
			'time'   => time(),
			'entry'  => (string) ( $e['id'] ?? $e['undo'] ?? '' ),
			'type'   => (string) $e['type'],
			'page'   => (int) ( $e['page'] ?? $e['object'] ?? $e['post'] ?? 0 ),
			'label'  => (string) ( $e['label'] ?? '' ),
			'value'  => self::short( $value ),
			'reason' => $flaw,
			'why'    => $why,
		);
		$d['counts'][ $flaw ] = (int) ( $d['counts'][ $flaw ] ?? 0 ) + 1;
		$today                = gmdate( 'Y-m-d' );
		$d['days'][ $today ]  = (int) ( $d['days'][ $today ] ?? 0 ) + 1;
	}

	/**
	 * Learn from a value you changed, once (saved before the lesson, so a
	 * run that dies part-way never learns it twice).
	 *
	 * @param array       $d      Review data (changed in place, and saved).
	 * @param array       $e      Journal entry.
	 * @param string      $change 'edited' or 'moved'.
	 * @param DFSEO_Brain $brain  The Brain.
	 * @return void
	 */
	private static function learn_once( array &$d, array $e, string $change, DFSEO_Brain $brain ): void {
		$id   = (string) $e['id'];
		$type = (string) $e['type'];
		unset( $d['ok'][ $type ][ $id ], $d['stayed'][ $type ][ $id ] );
		$d['done'][ $id ] = 'edited';
		self::save( $d );
		if ( 'edited' === $change ) {
			DFSEO_Brain::learn_edit( $e, $brain->value_now( $e ) );
		}
	}

	/**
	 * Is the page (or picture) a change was made on gone: deleted, or no
	 * longer published? Then there is nothing to judge, and no lesson.
	 *
	 * @param array $e Journal entry.
	 * @return bool
	 */
	private static function gone( array $e ): bool {
		if ( 'redirect' === (string) ( $e['type'] ?? '' ) ) {
			return false;
		}
		$obj = (int) ( $e['object'] ?? 0 );
		if ( $obj <= 0 ) {
			return false;
		}
		$post = get_post( $obj );
		if ( ! $post instanceof WP_Post ) {
			return true;
		}
		// A picture's alt text belongs to the picture, wherever it is shown.
		return 'attachment' !== $post->post_type && 'publish' !== $post->post_status;
	}

	/**
	 * Has a field changed since the Brain wrote it, and how (2.18.0)?
	 *
	 * @param DFSEO_Brain $brain The Brain.
	 * @param array       $e     Journal entry.
	 * @return string '' unchanged; 'edited' changed by you; 'moved' changed
	 *                in a way that teaches nothing (a link you kept while
	 *                rewriting the words around it); 'gone' the page is.
	 */
	private static function changed( DFSEO_Brain $brain, array $e ): string {
		if ( self::gone( $e ) ) {
			return 'gone';
		}
		$now = $brain->value_now( $e );
		if ( 'interlink' === (string) ( $e['type'] ?? '' ) ) {
			if ( 1 === substr_count( $now, (string) $e['after'] ) ) {
				return '';
			}
			$to = (int) ( $e['to'] ?? 0 );
			return $to > 0 && class_exists( 'DFSEO_Brain_Links' ) && DFSEO_Brain_Links::links_to( $now, (string) get_permalink( $to ), $to ) ? 'moved' : 'edited';
		}
		// A redirect sent on to the same page at its new address (Pro does
		// that when a page is renamed) is no change of yours (2.18.0).
		if ( self::sent_on( $e, $now ) ) {
			return '';
		}
		return DFSEO_Brain::same_value( $now, (string) $e['after'] ) ? '' : 'edited';
	}

	/**
	 * Was a redirect the Brain made sent on to its page's new address (Pro
	 * does that when a page is renamed) (2.18.0)? Whatever the page is now,
	 * unpublished since too: its address, or one with its name. Then it is
	 * still the Brain's: the review judges where it sends people, and an
	 * undo takes it away.
	 *
	 * @since 2.18.0
	 * @param array  $e   Journal entry.
	 * @param string $now Where it sends people now.
	 * @return bool
	 */
	public static function sent_on( array $e, string $now ): bool {
		if ( 'redirect' !== (string) ( $e['type'] ?? '' ) || (int) ( $e['to_page'] ?? 0 ) <= 0 || '' === $now || DFSEO_Brain::same_value( $now, (string) ( $e['after'] ?? '' ) ) ) {
			return false;
		}
		$page = (int) $e['to_page'];
		$p    = get_post( $page );
		if ( ! $p instanceof WP_Post ) {
			return false;
		}
		$path = static function ( string $url ): string {
			return '/' . trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		};
		$slug = (string) preg_replace( '/__trashed$/', '', (string) $p->post_name );
		return $path( $now ) === $path( (string) get_permalink( $page ) ) || url_to_postid( $now ) === $page || ( '' !== $slug && basename( $path( $now ) ) === $slug );
	}

	/**
	 * Changes that passed the review, looked at again once they are
	 * KEPT_DAYS old: still as the Brain made them, you kept them; changed,
	 * the Brain learns from your edit instead (2.18.0).
	 *
	 * @param array       $d        Review data (changed in place).
	 * @param array       $journal  The journal.
	 * @param array       $ids      Entry ID => index in the journal.
	 * @param array       $latest   Field => index of its newest entry.
	 * @param DFSEO_Brain $brain    The Brain.
	 * @param float       $deadline microtime() to stop at.
	 * @return void
	 */
	private static function confirm( array &$d, array $journal, array $ids, array $latest, DFSEO_Brain $brain, float $deadline ): void {
		$before = time() - self::KEPT_DAYS * DAY_IN_SECONDS;
		$checks = 0;
		foreach ( $d['ok'] as $type => $list ) {
			foreach ( (array) $list as $id => $made ) {
				if ( isset( $d['stayed'][ $type ][ $id ] ) || (int) $made > $before || ( 'redirect' === $type && ! has_filter( 'dfseo_redirect_target' ) ) ) {
					continue;
				}
				if ( $checks >= self::CONFIRM_PER_RUN || microtime( true ) > $deadline ) {
					return;
				}
				++$checks;
				$i = $ids[ (string) $id ] ?? null;
				if ( null === $i || ! empty( $journal[ $i ]['undone'] ) || ( $latest[ self::field( $journal[ $i ] ) ] ?? -1 ) !== $i ) {
					// Undone (that lesson is already learned) or replaced by a
					// newer change of the Brain's: no longer a change you kept.
					unset( $d['ok'][ $type ][ $id ] );
					continue;
				}
				$change = self::changed( $brain, $journal[ $i ] );
				if ( '' === $change ) {
					$d['stayed'][ $type ][ $id ] = (int) $made;
					continue;
				}
				unset( $d['ok'][ $type ][ $id ] );
				if ( 'gone' !== $change ) {
					self::learn_once( $d, $journal[ $i ], $change, $brain );
				}
			}
		}
	}

	/**
	 * Kept changes, looked at again a few at a time: one you changed later
	 * is a lesson and no longer counts as kept, nor one undone, replaced or
	 * on a page that is gone (2.18.0).
	 *
	 * @param array       $d        Review data (changed in place).
	 * @param array       $journal  The journal.
	 * @param array       $ids      Entry ID => index in the journal.
	 * @param array       $latest   Field => index of its newest entry.
	 * @param DFSEO_Brain $brain    The Brain.
	 * @param float       $deadline microtime() to stop at.
	 * @return void
	 */
	private static function recheck( array &$d, array $journal, array $ids, array $latest, DFSEO_Brain $brain, float $deadline ): void {
		$all = array();
		foreach ( $d['stayed'] as $type => $list ) {
			foreach ( array_keys( (array) $list ) as $id ) {
				$all[] = array( (string) $type, (string) $id );
			}
		}
		$n = count( $all );
		if ( ! $n ) {
			$d['cursor'] = 0;
			return;
		}
		$at   = (int) $d['cursor'] % $n;
		$most = min( 20, $n );
		for ( $k = 0; $k < $most; $k++ ) {
			if ( microtime( true ) > $deadline ) {
				break;
			}
			list( $type, $id ) = $all[ ( $at + $k ) % $n ];
			$i                 = $ids[ $id ] ?? null;
			if ( null === $i || ! empty( $journal[ $i ]['undone'] ) || ( $latest[ self::field( $journal[ $i ] ) ] ?? -1 ) !== $i ) {
				unset( $d['stayed'][ $type ][ $id ] );
				continue;
			}
			if ( 'redirect' === $type && ! has_filter( 'dfseo_redirect_target' ) ) {
				continue;
			}
			$change = self::changed( $brain, $journal[ $i ] );
			if ( '' === $change ) {
				continue;
			}
			unset( $d['stayed'][ $type ][ $id ] );
			if ( 'gone' !== $change ) {
				self::learn_once( $d, $journal[ $i ], $change, $brain );
			}
		}
		$d['cursor'] = $at + $most;
	}

	/**
	 * Redirects that passed, looked at again a few at a time: the page one
	 * sends people to can be unpublished or deleted any day, long after the
	 * redirect was made and checked (2.18.0). One whose page is gone is taken
	 * back on Autopilot (or offered); one whose page cannot be found is
	 * offered, for you to check.
	 *
	 * @param array       $d        Review data (changed in place).
	 * @param array       $journal  The journal.
	 * @param array       $ids      Entry ID => index in the journal.
	 * @param array       $latest   Field => index of its newest entry.
	 * @param DFSEO_Brain $brain    The Brain.
	 * @param float       $deadline microtime() to stop at.
	 * @param bool        $auto     Autopilot is on.
	 * @param array       $s        Brain settings.
	 * @param int         $room     Take-backs and offers this run may still make.
	 * @return int Take-backs and offers made.
	 */
	private static function recheck_redirects( array &$d, array $journal, array $ids, array $latest, DFSEO_Brain $brain, float $deadline, bool $auto, array $s, int $room ): int {
		if ( ! has_filter( 'dfseo_redirect_target' ) ) {
			return 0; // Redirects live in DadsFam SEO Pro: without it they cannot be read.
		}
		$all = array_keys( (array) ( $d['ok']['redirect'] ?? array() ) );
		$n   = count( $all );
		if ( ! $n ) {
			$d['rcursor'] = 0;
			return 0;
		}
		$at    = (int) ( $d['rcursor'] ?? 0 ) % $n;
		$most  = min( 10, $n );
		$acted = 0;
		for ( $k = 0; $k < $most && $acted < $room; $k++ ) {
			if ( microtime( true ) > $deadline || DFSEO_Brain_Health::lost() ) {
				break;
			}
			$id = (string) $all[ ( $at + $k ) % $n ];
			$i  = $ids[ $id ] ?? null;
			if ( null === $i || ! empty( $journal[ $i ]['undone'] ) || ( $latest[ self::field( $journal[ $i ] ) ] ?? -1 ) !== $i ) {
				unset( $d['ok']['redirect'][ $id ], $d['stayed']['redirect'][ $id ] );
				continue;
			}
			$e = $journal[ $i ];
			if ( '' !== self::changed( $brain, $e ) || self::offered( $d, $id ) ) {
				continue; // Yours now, or waiting for you already: the other checks see to it.
			}
			$flaw = self::flaw( $e );
			if ( '' === $flaw || self::muted( $flaw, $d ) || ! self::switched_on( $e, $s ) ) {
				continue;
			}
			// Out of the list only once it is taken back or offered: one that
			// could not be taken back this time is looked at again (2.18.0).
			if ( $auto && self::sure( $flaw, $d ) ) {
				if ( self::take_back( $d, $e, $flaw, $brain ) ) {
					unset( $d['ok']['redirect'][ $id ], $d['stayed']['redirect'][ $id ] );
					++$acted;
				}
				continue;
			}
			if ( count( $d['offers'] ) < self::MAX_OFFERS ) {
				unset( $d['ok']['redirect'][ $id ], $d['stayed']['redirect'][ $id ] );
				$p                       = self::offer_for( $e, $flaw, self::why( $flaw, $e, false ) );
				$d['offers'][ $p['id'] ] = $p;
				++$acted;
			}
		}
		$d['rcursor'] = $at + $most;
		return $acted;
	}

	/**
	 * Remember a value the review took back, so it is never offered for that
	 * page again: without this the Brain could write it again at its next
	 * think, take it back again, and so on (2.18.0).
	 *
	 * @param array  $d    Review data (changed in place).
	 * @param array  $e    Journal entry.
	 * @param string $flaw Reason code.
	 * @return void
	 */
	private static function refuse( array &$d, array $e, string $flaw = '' ): void {
		$type = (string) $e['type'];
		$key  = self::refusal_key( $type, (int) ( $e['object'] ?? 0 ), self::refused_value( $e ) );
		unset( $d['no'][ $key ] );
		$d['no'][ $key ] = array(
			't' => time(),
			'r' => $flaw,
			'v' => self::RULES,
			// The keyword itself, so a release can let it be offered again.
			'k' => 'keyword' === $type ? substr( strtolower( trim( (string) $e['after'] ) ), 0, 120 ) : '',
		);
	}

	/**
	 * Let values taken back for these reasons be offered again (2.18.0, for
	 * a later release that finds one of the review's checks was wrong):
	 * their refusals are dropped and their keywords no longer turned down.
	 * The values themselves stay as they are now; the Brain may offer them
	 * again where they are still the best.
	 *
	 * @param string[] $reasons Reason codes.
	 * @param int      $before  Only refusals made with checks older than this
	 *                          version (0: all).
	 * @return int Refusals dropped.
	 */
	public static function release( array $reasons, int $before = 0 ): int {
		$d = self::data();
		$n = 0;
		foreach ( $d['no'] as $key => $r ) {
			if ( ! is_array( $r ) || ! in_array( (string) ( $r['r'] ?? '' ), $reasons, true ) || ( $before > 0 && (int) ( $r['v'] ?? 0 ) >= $before ) ) {
				continue;
			}
			unset( $d['no'][ $key ] );
			++$n;
			$parts = explode( '|', (string) $key );
			if ( 'keyword' === ( $parts[0] ?? '' ) && '' !== (string) ( $r['k'] ?? '' ) ) {
				DFSEO_Brain::unreject_keyword( (int) ( $parts[1] ?? 0 ), (string) $r['k'] );
			}
		}
		if ( $n ) {
			self::save( $d );
		}
		return $n;
	}

	/**
	 * The key a refused value is kept under.
	 *
	 * @param string $type  Fix type.
	 * @param int    $post  Post (or picture) the value is on.
	 * @param string $value Value.
	 * @return string
	 */
	private static function refusal_key( string $type, int $post, string $value ): string {
		return $type . '|' . $post . '|' . md5( DFSEO_Analysis::normalise_text( wp_strip_all_tags( $value ) ) );
	}

	/**
	 * Was this value taken back by the review before (2.18.0)? Then the
	 * Brain never offers it for that page again.
	 *
	 * @param array      $p  A fix.
	 * @param array|null $no The values taken back, from refusals(), when
	 *                       testing many fixes.
	 * @return bool
	 */
	public static function refused( array $p, ?array $no = null ): bool {
		$no   = null === $no ? self::refusals() : $no;
		$type = (string) ( $p['type'] ?? '' );
		if ( ! $no || ! in_array( $type, self::TYPES, true ) ) {
			return false;
		}
		return isset( $no[ self::refusal_key( $type, (int) ( $p['post'] ?? 0 ), self::refused_value( $p ) ) ] );
	}

	/**
	 * What a refusal is kept for: the value, or for a redirect the dead
	 * address and where it went, so one redirect taken back never stops
	 * another to the same page (2.18.0).
	 *
	 * @param array $e Journal entry or fix.
	 * @return string
	 */
	private static function refused_value( array $e ): string {
		$after = (string) ( $e['after'] ?? '' );
		return 'redirect' === (string) ( $e['type'] ?? '' ) ? (string) ( $e['key'] ?? '' ) . ' > ' . $after : $after;
	}

	/**
	 * Every value the review took back, to test many fixes in one go.
	 *
	 * @return array<string,array> Refusal key => what is kept about it.
	 */
	public static function refusals(): array {
		return (array) self::data()['no'];
	}

	/**
	 * The field an entry changed: one per page and key (one per link pair).
	 *
	 * @param array $e Journal entry.
	 * @return string
	 */
	private static function field( array $e ): string {
		if ( 'interlink' === (string) ( $e['type'] ?? '' ) ) {
			return 'interlink:' . (int) ( $e['object'] ?? 0 ) . ':' . (int) ( $e['to'] ?? 0 );
		}
		return (string) ( $e['target'] ?? '' ) . ':' . (int) ( $e['object'] ?? 0 ) . ':' . (string) ( $e['key'] ?? '' );
	}

	/**
	 * What is wrong with an earlier change by today's checks, or ''.
	 *
	 * @param array $e Journal entry.
	 * @return string Reason code.
	 */
	public static function flaw( array $e ): string {
		$type  = (string) $e['type'];
		$after = (string) $e['after'];
		$page  = (int) ( $e['page'] ?? $e['object'] ?? 0 );
		$post  = $page > 0 ? get_post( $page ) : null;
		// A page that still shows sample text gets nothing from the Brain: a
		// theme's, page builder's or WordPress's own (sure), or a page that
		// says it is a test or a stand-in (likely, offered). A picture's alt
		// text belongs to the picture, wherever else it shows.
		if ( $post instanceof WP_Post && ! in_array( $type, array( 'interlink', 'alt', 'redirect' ), true ) ) {
			$kind = DFSEO_Brain::sample_kind( $post );
			if ( '' !== $kind ) {
				return 'sample' === $kind ? 'placeholder_page' : 'test_page';
			}
		}
		switch ( $type ) {
			case 'description':
				return class_exists( 'DFSEO_AI_Writer' ) ? DFSEO_AI_Writer::description_flaw( $after ) : '';
			case 'title':
				// The words of it, without "%sep% %sitename%".
				$words = trim( (string) preg_replace( '/%[a-z_]+%/i', ' ', $after ) );
				$kind  = DFSEO_Brain::placeholder_kind( $words, false );
				if ( 'sample' === $kind ) {
					return 'placeholder';
				}
				return 'test' === $kind || DFSEO_Brain::is_test_line( $words ) ? 'test_text' : '';
			case 'keyword':
				return DFSEO_Brain::keyword_problem( $after, $post instanceof WP_Post ? $post : null, self::searched( $e, $page ) );
			case 'interlink':
				return class_exists( 'DFSEO_Brain_Links' ) ? DFSEO_Brain_Links::link_flaw( $e ) : '';
			case 'redirect':
				// Judged by where it sends people now: Pro sends a redirect on
				// to a page's new address when the page is renamed (2.18.0).
				$now = DFSEO_Brain::instance()->value_now( $e );
				return self::target_flaw( '' !== $now ? $now : $after, (int) ( $e['to_page'] ?? 0 ), (string) ( $e['show_after'] ?? '' ) );
		}
		return '';
	}

	/**
	 * Did a keyword come from real searches (2.18.0)? Then it is what people
	 * type, whatever its words ("plumber near me"), and never taken back for
	 * them: set from real searches, or one Google shows the page for.
	 *
	 * @param array $e    Journal entry.
	 * @param int   $page The page.
	 * @return bool
	 */
	private static function searched( array $e, int $page ): bool {
		if ( 'search' === (string) ( $e['from'] ?? '' ) ) {
			return true;
		}
		if ( $page <= 0 || ! class_exists( 'DFSEO_Brain_Demand' ) ) {
			return false;
		}
		$k = DFSEO_Analysis::normalise_text( (string) $e['after'] );
		foreach ( DFSEO_Brain_Demand::queries_for( $page ) as $q ) {
			if ( DFSEO_Analysis::normalise_text( (string) $q['query'] ) === $k ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Is the page a redirect sends people to gone (deleted, unpublished or
	 * moved)? Then the redirect leads to "page not found" again (2.18.0).
	 * Judged by the page itself where the redirect remembers which it is,
	 * and otherwise by its address: a page whose own address it is (a
	 * plugin may give pages addresses of its own), a page at that path, a
	 * category or an archive, or a published page of the name the redirect
	 * showed. Only a published page is there.
	 *
	 * "target_gone" when a page was found and is not published, and no page
	 * was put at its address since (sure: taken back on Autopilot);
	 * "target_lost" when no page could be found at all, or the page moved to
	 * another address, or a file is missing (a page whose address another
	 * plugin sets, renamed since, looks the same: offered back, for you to
	 * check); '' when it is there: a page, a page rebuilt or re-imported at
	 * the same address, an archive ("/forums/"), a category, or a file such
	 * as a PDF price list.
	 *
	 * @param string $target Where the redirect goes.
	 * @param int    $page   The page it was made for, when known.
	 * @param string $name   The page's name, as the redirect showed it.
	 * @return string
	 */
	private static function target_flaw( string $target, int $page = 0, string $name = '' ): string {
		$home = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = (string) wp_parse_url( $target, PHP_URL_HOST );
		$path = trim( (string) wp_parse_url( $target, PHP_URL_PATH ), '/' );
		if ( '' === $target || ( '' !== $host && strtolower( $host ) !== strtolower( $home ) ) ) {
			return ''; // Another site: not ours to judge.
		}
		$same  = static function ( string $url ) use ( $target ): bool {
			$norm = static function ( string $u ): string {
				return strtolower( untrailingslashit( (string) preg_replace( '#^https?://#i', '', (string) preg_replace( '/[#?].*$/', '', $u ) ) ) );
			};
			return $norm( $url ) === $norm( $target );
		};
		$types = DFSEO_Brain::post_types();
		// A file, such as a PDF price list: there while it is on the server
		// (2.18.0).
		if ( preg_match( '/\.(?:pdf|jpe?g|png|gif|webp|svg|docx?|xlsx?|pptx?|odt|ods|zip|mp3|mp4|txt|csv)$/i', $path ) ) {
			return self::file_there( $path ) ? '' : 'target_lost';
		}
		if ( $page > 0 ) {
			if ( 'publish' === get_post_status( $page ) ) {
				// Moved since, to an address of its own: the redirect still
				// sends people to the old one, which WordPress may not know
				// (2.18.0). Offered, for you to check.
				return $same( (string) get_permalink( $page ) ) || self::published_at( $target, $path, $same, $types ) || in_array( basename( $path ), (array) get_post_meta( $page, '_wp_old_slug', false ), true ) ? '' : 'target_lost';
			}
			// Unpublished or deleted, unless a page was put at its address
			// since (rebuilt, or re-imported), or WordPress sends people on to
			// the page made again: then the redirect still works (2.18.0).
			return self::no_page_at( $target, $path, $same, $types );
		}
		$gone = static function ( $id ) use ( $target, $path, $same, $types ): string {
			return 'publish' === get_post_status( $id ) ? '' : self::no_page_at( $target, $path, $same, $types );
		};
		// A page's address, pretty or plain ("/?page_id=12").
		$id = url_to_postid( $target );
		if ( $id > 0 ) {
			return $gone( $id );
		}
		if ( '' === $path ) {
			return ''; // The front page.
		}
		// The archive of a kind of page ("/forums/", "/events/") (2.18.0).
		foreach ( get_post_types(
			array(
				'public'      => true,
				'has_archive' => true,
			)
		) as $kind ) {
			$link = get_post_type_archive_link( $kind );
			if ( $link && $same( (string) $link ) ) {
				return '';
			}
		}
		// A published page of that name is there; one at that address that
		// is not, or in the bin ("__trashed" after its name), is gone.
		$slug = sanitize_title( basename( $path ) );
		$lost = 0;
		foreach ( get_posts(
			array(
				'post_name__in'    => array( $slug, $slug . '__trashed' ),
				'post_type'        => $types,
				'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ),
				'numberposts'      => 10,
				'suppress_filters' => false,
			)
		) as $p ) {
			if ( 'publish' === $p->post_status ) {
				return '';
			}
			if ( $same( (string) get_permalink( $p ) ) || $slug . '__trashed' === $p->post_name ) {
				$lost = (int) $p->ID;
			}
		}
		if ( $lost > 0 ) {
			return self::no_page_at( $target, $path, $same, $types );
		}
		$found = get_page_by_path( $path, OBJECT, $types );
		if ( $found instanceof WP_Post ) {
			return $gone( $found->ID );
		}
		if ( term_exists( basename( $path ) ) || preg_match( '#(?:^|/)(?:page|category|tag|author|shop|product-category|product-tag|feed)(?:/|$)#', $path ) ) {
			return '';
		}
		// A redirect made before it remembered its page: a published page of
		// the name it showed is there, at an address of its own.
		if ( '' !== $name && $types ) {
			global $wpdb;
			$in = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one look-up per old redirect in a background review; $in is only %s placeholders, prepared here.
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_status = 'publish' AND post_type IN ($in) LIMIT 1", array_merge( array( $name ), $types ) ) ) ) {
				return '';
			}
		}
		return 'target_lost';
	}

	/**
	 * A redirect's page is not published (2.18.0). Is another one there for
	 * it now?
	 *  - '': a published page is at its address (put there since), or
	 *    WordPress itself sends people on to the page made again while the
	 *    old one was there ("our-story" to "our-story-2"): it still works.
	 *  - 'target_lost': WordPress sends people on to another page whose name
	 *    starts the same way: offered, for you to check.
	 *  - 'target_gone': people get "page not found" (sure).
	 *
	 * @since 2.18.0
	 * @param string   $target Address.
	 * @param string   $path   Its path.
	 * @param callable $same   Is a URL that address?
	 * @param string[] $types  Kinds of page.
	 * @return string
	 */
	private static function no_page_at( string $target, string $path, callable $same, array $types ): string {
		if ( '' === $path ) {
			return 'target_gone';
		}
		if ( self::published_at( $target, $path, $same, $types ) ) {
			return '';
		}
		$guess = self::guessed( $path, $types );
		if ( ! $guess ) {
			return 'target_gone';
		}
		$slug = sanitize_title( basename( $path ) );
		return 1 === count( $guess ) && preg_match( '/^' . preg_quote( $slug, '/' ) . '-\d+$/', (string) get_post_field( 'post_name', (int) $guess[0] ) ) ? '' : 'target_lost';
	}

	/**
	 * The published pages WordPress may send a "page not found" address on
	 * to, as it guesses (redirect_guess_404_permalink()): a name that starts
	 * with the address's last part, in the same year and month where the
	 * address has them (2.18.0). None where a plugin turned the guessing off
	 * or made it exact.
	 *
	 * @since 2.18.0
	 * @param string   $path  Path.
	 * @param string[] $types Kinds of page.
	 * @return int[] Up to three.
	 */
	private static function guessed( string $path, array $types ): array {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filters, read as it reads them.
		if ( ! $types || false === apply_filters( 'do_redirect_guess_404_permalink', true ) || apply_filters( 'strict_redirect_guess_404_permalink', false ) ) {
			return array();
		}
		$slug = sanitize_title( basename( $path ) );
		if ( '' === $slug ) {
			return array();
		}
		global $wpdb;
		$in   = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$sql  = "SELECT ID FROM {$wpdb->posts} WHERE post_name LIKE %s AND post_status = 'publish' AND post_type IN ($in)";
		$args = array_merge( array( $wpdb->esc_like( $slug ) . '%' ), $types );
		// A dated address ("/2026/10/our-story/"): that month (or day) only.
		if ( preg_match( '#(?:^|/)(\d{4})/(\d{1,2})(?:/(\d{1,2}))?/[^/]+$#', trim( $path, '/' ), $d ) && (int) $d[2] >= 1 && (int) $d[2] <= 12 ) {
			$from   = sprintf( '%04d-%02d-%02d 00:00:00', (int) $d[1], (int) $d[2], ! empty( $d[3] ) ? (int) $d[3] : 1 );
			$to     = ! empty( $d[3] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $from . ' +1 day' ) ) : gmdate( 'Y-m-d H:i:s', strtotime( $from . ' +1 month' ) );
			$sql   .= ' AND post_date >= %s AND post_date < %s';
			$args[] = $from;
			$args[] = $to;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- one look-up per redirect whose page is gone; $sql holds only %s placeholders, prepared here.
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( $sql . ' ORDER BY ID LIMIT 3', $args ) ) );
	}

	/**
	 * Is a published page at an address now (2.18.0): the page that was
	 * there, or one put there since, a page rebuilt or a product imported
	 * again at the same address?
	 *
	 * @param string   $target Address.
	 * @param string   $path   Its path.
	 * @param callable $same   Is a URL that address?
	 * @param string[] $types  Kinds of page.
	 * @return bool
	 */
	private static function published_at( string $target, string $path, callable $same, array $types ): bool {
		$id = url_to_postid( $target );
		if ( $id > 0 && 'publish' === get_post_status( $id ) ) {
			return true;
		}
		if ( '' === $path || ! $types ) {
			return false;
		}
		$found = get_page_by_path( $path, OBJECT, $types );
		if ( $found instanceof WP_Post && 'publish' === $found->post_status ) {
			return true;
		}
		// By its name, at that very address (a product's "/product/…/"), or
		// a page rebuilt while the old one was there, which WordPress named
		// "…-2" and a permalink plugin put at the old address (2.18.0).
		$slug = sanitize_title( basename( $path ) );
		foreach ( get_posts(
			array(
				'post_name__in'    => array( $slug, $slug . '-2', $slug . '-3', $slug . '-4' ),
				'post_type'        => $types,
				'post_status'      => 'publish',
				'numberposts'      => 10,
				'suppress_filters' => false,
			)
		) as $p ) {
			if ( $same( (string) get_permalink( $p ) ) ) {
				return true;
			}
		}
		// Given that address by a permalink plugin (Custom Permalinks,
		// Permalink Manager), whatever its own name (2.18.0).
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one look-up per old redirect in a background review.
		$ids  = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'custom_permalink' AND meta_value IN (%s, %s) LIMIT 5", $path, $path . '/' ) ) );
		$uris = get_option( 'permalink-manager-uris' );
		if ( is_array( $uris ) ) {
			foreach ( array_merge( array_keys( $uris, $path, true ), array_keys( $uris, $path . '/', true ) ) as $i ) {
				$ids[] = (int) $i;
			}
		}
		foreach ( $ids as $i ) {
			if ( $i > 0 && 'publish' === get_post_status( $i ) && $same( (string) get_permalink( $i ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Is a file on this site's server at a path (2.18.0)? Only the site's own
	 * files: uploads, and what sits in WordPress's folder.
	 *
	 * @param string $path Path, without the domain.
	 * @return bool
	 */
	private static function file_there( string $path ): bool {
		$path = '/' . ltrim( rawurldecode( $path ), '/' );
		if ( false !== strpos( $path, '..' ) || false !== strpos( $path, "\0" ) ) {
			return false;
		}
		$up   = wp_upload_dir( null, false );
		$base = '/' . trim( (string) wp_parse_url( (string) ( $up['baseurl'] ?? '' ), PHP_URL_PATH ), '/' );
		if ( '/' !== $base && 0 === strpos( $path, $base . '/' ) ) {
			return file_exists( rtrim( (string) $up['basedir'], '/\\' ) . substr( $path, strlen( $base ) ) );
		}
		$home = '/' . trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		$rel  = '/' !== $home && 0 === strpos( $path, $home . '/' ) ? substr( $path, strlen( $home ) ) : $path;
		return file_exists( rtrim( ABSPATH, '/\\' ) . $rel );
	}

	/**
	 * Why something was taken back, for people.
	 *
	 * @param string $flaw  Reason code.
	 * @param array  $e     Journal entry.
	 * @param bool   $taken It was taken back (false: offered back).
	 * @return string
	 */
	public static function why( string $flaw, array $e = array(), bool $taken = true ): string {
		$texts = array(
			'placeholder_page' => __( 'The page still shows sample text (what WordPress, a theme or a page builder put there, or only "Coming soon!"), so it gets nothing from the Brain until it has real words. If it is a real page, put this back: the Brain then treats it as one.', 'dadsfam-seo' ),
			'test_page'        => __( 'The page reads like a test or a stand-in ("This is a test post", "This page will be replaced"), so it gets nothing from the Brain. If it is a real page, keep it: the Brain then treats it as one.', 'dadsfam-seo' ),
			'placeholder'      => __( 'It was sample text (what WordPress, a theme or a page builder put there), not words about this page.', 'dadsfam-seo' ),
			'test_text'        => __( 'It reads like a test or a stand-in ("This is a test", "This text will be replaced later"), not words about this page. If it is right for the page, keep it.', 'dadsfam-seo' ),
			'note'             => __( 'It was a content note, not a description of the page.', 'dadsfam-seo' ),
			'meta'             => __( 'It reads like the writer talking about the post ("Updating this…", "Quick one…"), not what the page is.', 'dadsfam-seo' ),
			'testimonial'      => __( 'It reads like a client\'s praise, not what the page is about.', 'dadsfam-seo' ),
			'dangling'         => __( 'It starts with a word that needs the sentence before it ("They…", "It is also…"), so alone in Google it may not make sense.', 'dadsfam-seo' ),
			'repeat'           => __( 'Its second sentence says the first one again.', 'dadsfam-seo' ),
			'broken'           => __( 'The page\'s layout had split its words ("for a ll a ges").', 'dadsfam-seo' ),
			'split'            => __( 'A word in it may have been split by the page\'s layout ("i nt o"). If it is written that way on purpose, keep it.', 'dadsfam-seo' ),
			'cut_off'          => __( 'It stopped half-way ("plumbing services in the", "how to apply for"), so it is not a phrase people search.', 'dadsfam-seo' ),
			'fragment'         => __( 'It starts or ends on a small word ("in", "on", "a"), so it may be half a phrase. Keep it if people search it as it is ("a level tutors", "kids ride on").', 'dadsfam-seo' ),
			'no_type'          => __( 'It names the product line, not what the product is.', 'dadsfam-seo' ),
			'pronoun'          => __( 'It is about "you" or "my", not a thing people search for.', 'dadsfam-seo' ),
			'half'             => __( 'It is half a sentence from the title, not the name of a thing.', 'dadsfam-seo' ),
			'generic'          => __( 'Its words say nothing on their own ("free and pro").', 'dadsfam-seo' ),
			'longer_name'      => __( 'The linked words were the start of a longer name ("Hand cuff" in "Hand cuff pouch"), so the link went to the wrong page.', 'dadsfam-seo' ),
			'boilerplate'      => __( 'The link sits in a sentence many pages repeat word for word, so it says nothing.', 'dadsfam-seo' ),
			'brand'            => __( 'It linked the site\'s own name to one product, which says nothing about where the link goes.', 'dadsfam-seo' ),
			'own_name'         => __( 'It links the site\'s own name to one of its pages. Keep it if that page is about you (your story, your team, your welcome).', 'dadsfam-seo' ),
			'line_name'        => __( 'The linked words are a name many of your pages start with ("Acorn Kids"), so the link may say little about the one page it goes to.', 'dadsfam-seo' ),
			'target_gone'      => __( 'The page it sent people to is gone, so they landed on "page not found" again.', 'dadsfam-seo' ),
			'target_lost'      => __( 'No page could be found at the address it sends people to any more: check it, and keep it if the page is there.', 'dadsfam-seo' ),
		);
		$text  = $texts[ $flaw ] ?? __( 'The Brain\'s checks of today would not write it.', 'dadsfam-seo' );
		// Half a name or a saying, not a phrase that runs out of words.
		if ( 'cut_off' === $flaw && preg_match( "/'s$/", trim( (string) ( $e['after'] ?? '' ) ) ) ) {
			$text = __( 'It stopped half-way through a name or a saying the page has ("surf\'s" of "Surf\'s Up"), so it is not a phrase people search.', 'dadsfam-seo' );
		}
		$type = (string) ( $e['type'] ?? '' );
		// What happened next, once it is taken back (not in an offer).
		if ( $taken && in_array( $type, array( 'keyword', 'description' ), true ) && ! in_array( $flaw, self::PAGE_REASONS, true ) ) {
			$text .= ' ' . __( 'The Brain looked at the page again at once, and offers a better one when there is one.', 'dadsfam-seo' );
		} elseif ( $taken && 'redirect' === $type ) {
			$text .= ' ' . __( 'The Brain looks for the right page anew.', 'dadsfam-seo' );
		}
		return $text;
	}

	/**
	 * Mark a journal entry as taken back by the review.
	 *
	 * @param string $id   Entry ID.
	 * @param string $flaw Reason code.
	 * @param string $why  Reason.
	 * @return void
	 */
	private static function note( string $id, string $flaw, string $why ): void {
		DFSEO_Brain::mark_entry(
			$id,
			array(
				'review'     => $flaw,
				'review_why' => $why,
				'review_t'   => time(),
			)
		);
	}

	/**
	 * An offer to take an earlier change back.
	 *
	 * @param array  $e    Journal entry.
	 * @param string $flaw Reason code.
	 * @param string $why  Reason.
	 * @return array Fix.
	 */
	private static function offer_for( array $e, string $flaw, string $why ): array {
		$type = (string) $e['type'];
		return array(
			'id'          => substr( md5( 'review|' . (string) $e['id'] ), 0, 12 ),
			'type'        => $type,
			'target'      => (string) $e['target'],
			'post'        => (int) $e['object'],
			'page'        => (int) ( $e['page'] ?? $e['object'] ),
			'label'       => (string) ( $e['label'] ?? '' ),
			'key'         => (string) $e['key'],
			'before'      => (string) $e['after'],
			'after'       => (string) $e['before'],
			'confidence'  => 0.9,
			/* translators: %s: why the change is taken back. */
			'reason'      => sprintf( __( 'Take back what the Brain wrote here earlier: %s', 'dadsfam-seo' ), $why ),
			'priority'    => 6.0,
			'found'       => time(),
			'source'      => 'review',
			'undo'        => (string) $e['id'],
			'review'      => $flaw,
			'show_before' => self::short( (string) ( $e['show_after'] ?? $e['after'] ), 160 ),
			'show_after'  => 'interlink' === $type ? __( 'The same words, without the link', 'dadsfam-seo' ) : ( 'redirect' === $type ? __( 'No redirect, until the Brain finds the right page', 'dadsfam-seo' ) : ( '' === (string) $e['before'] ? __( 'Empty again, until the Brain finds a better one', 'dadsfam-seo' ) : self::short( (string) $e['before'], 160 ) ) ),
		);
	}

	/**
	 * Did you say a page is a real one, not a test (2.18.0)? You kept what
	 * the Brain wrote for it when asked, or put it back.
	 *
	 * @param int $page Page.
	 * @return bool
	 */
	public static function is_real( int $page ): bool {
		return $page > 0 && isset( self::data()['real'][ $page ] );
	}

	/**
	 * You said a page is a real one, not sample or test text (2.18.0): the
	 * Brain works on it again.
	 *
	 * @since 2.18.0
	 * @param int $page Page.
	 * @return void
	 */
	public static function mark_real( int $page ): void {
		if ( $page <= 0 ) {
			return;
		}
		$d                  = self::data( true );
		$d['real'][ $page ] = time();
		self::save( $d );
	}

	/**
	 * Offers waiting for you, put back in the list after every think.
	 *
	 * @return array[]
	 */
	public static function offers(): array {
		return array_values( (array) self::data()['offers'] );
	}

	/**
	 * You answered an offer.
	 *
	 * @param array  $p    The offer.
	 * @param string $what applied|dismissed|gone.
	 * @return void
	 */
	public static function offer_done( array $p, string $what ): void {
		$d    = self::data();
		$flaw = (string) ( $p['review'] ?? '' );
		$id   = (string) ( $p['undo'] ?? '' );
		unset( $d['offers'][ (string) $p['id'] ] );
		if ( 'dismissed' === $what ) {
			$d['kept'][ $id ]          = true; // You keep it: never offered again.
			$d['turned_down'][ $flaw ] = (int) ( $d['turned_down'][ $flaw ] ?? 0 ) + 1;
			// A page you keep values on is a real page, not a test (2.18.0).
			if ( in_array( $flaw, self::PAGE_REASONS, true ) && (int) ( $p['page'] ?? 0 ) > 0 ) {
				$d['real'][ (int) $p['page'] ] = time();
			}
		} elseif ( 'applied' === $what ) {
			$why = self::why( $flaw, $p );
			self::note( $id, $flaw, $why );
			if ( ! in_array( $flaw, self::PAGE_REASONS, true ) && ! in_array( $flaw, self::PASSING, true ) ) {
				self::refuse(
					$d,
					array(
						'type'   => (string) $p['type'],
						'object' => (int) $p['post'],
						'key'    => (string) ( $p['key'] ?? '' ),
						'after'  => (string) $p['before'],
					),
					$flaw
				);
				if ( 'keyword' === (string) $p['type'] ) {
					DFSEO_Brain::never_keyword( (int) $p['post'], (string) $p['before'] );
				}
			}
			$d['agreed'][ $flaw ] = (int) ( $d['agreed'][ $flaw ] ?? 0 ) + 1;
			self::count(
				$d,
				array(
					'id'    => $id,
					'type'  => (string) $p['type'],
					'page'  => (int) ( $p['page'] ?? 0 ),
					'label' => (string) ( $p['label'] ?? '' ),
				),
				$flaw,
				$why,
				(string) ( $p['show_before'] ?? '' )
			);
		}
		self::save( $d );
	}

	/**
	 * Put back a value the review took back (2.18.0): you know better. It
	 * stays, it is never reviewed again, the Brain may offer it again, and
	 * after two put back for one reason, Autopilot asks you before taking
	 * back anything for that reason.
	 *
	 * @param string $entry_id Journal entry ID.
	 * @return array{ok:bool,message:string}
	 */
	public static function restore( string $entry_id ): array {
		$entry = array();
		foreach ( DFSEO_Brain::journal() as $e ) {
			if ( (string) $e['id'] === $entry_id ) {
				$entry = $e;
				break;
			}
		}
		if ( ! $entry || empty( $entry['undone'] ) || empty( $entry['review'] ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Nothing to put back there.', 'dadsfam-seo' ),
			);
		}
		// On Autopilot the Brain may have filled the field again since, often
		// in the same run: that newer value is its own, so it goes first,
		// as no lesson (2.18.0). A value you wrote since always stays.
		$brain = DFSEO_Brain::instance();
		$field = self::field( $entry );
		$taken = (int) ( $entry['review_t'] ?? 0 );
		foreach ( array_reverse( DFSEO_Brain::journal() ) as $e ) {
			if ( (string) $e['id'] === $entry_id ) {
				break;
			}
			if ( ! empty( $e['undone'] ) || 'autopilot' !== (string) ( $e['by'] ?? '' ) || self::field( $e ) !== $field || (int) ( $e['time'] ?? 0 ) < $taken ) {
				continue;
			}
			$u = $brain->undo( (string) $e['id'], false );
			if ( empty( $u['ok'] ) ) {
				return array(
					'ok'      => false,
					'message' => __( 'Not put back: it has been changed since, and your later change wins.', 'dadsfam-seo' ),
				);
			}
		}
		$r = $brain->redo( $entry_id );
		if ( empty( $r['ok'] ) ) {
			return $r;
		}
		$flaw                   = (string) $entry['review'];
		$d                      = self::data();
		$d['kept'][ $entry_id ] = true;
		// A page you put a value back on is a real page, whatever it looked
		// like to the Brain (2.18.0).
		if ( in_array( $flaw, self::PAGE_REASONS, true ) && (int) ( $entry['page'] ?? $entry['object'] ?? 0 ) > 0 ) {
			$d['real'][ (int) ( $entry['page'] ?? $entry['object'] ) ] = time();
		}
		$d['put_back'][ $flaw ] = (int) ( $d['put_back'][ $flaw ] ?? 0 ) + 1;
		$d['counts'][ $flaw ]   = max( 0, (int) ( $d['counts'][ $flaw ] ?? 0 ) - 1 );
		$day                    = gmdate( 'Y-m-d', (int) ( $entry['review_t'] ?? time() ) );
		if ( isset( $d['days'][ $day ] ) ) {
			$d['days'][ $day ] = max( 0, (int) $d['days'][ $day ] - 1 );
		}
		unset( $d['no'][ self::refusal_key( (string) $entry['type'], (int) ( $entry['object'] ?? 0 ), self::refused_value( $entry ) ) ] );
		$d['recent'] = array_values(
			array_filter(
				$d['recent'],
				static function ( $x ) use ( $entry_id ) {
					return (string) ( $x['entry'] ?? '' ) !== $entry_id;
				}
			)
		);
		self::save( $d );
		if ( 'keyword' === (string) $entry['type'] ) {
			DFSEO_Brain::unreject_keyword( (int) ( $entry['object'] ?? 0 ), (string) $entry['after'] );
		}
		$message = __( 'Put back, and it stays: the Brain will not take it back again.', 'dadsfam-seo' );
		if ( ! self::sure( $flaw, $d ) && in_array( $flaw, self::SURE, true ) ) {
			$message .= ' ' . __( 'From now on it asks you before taking back anything for the same reason.', 'dadsfam-seo' );
		}
		return array(
			'ok'      => true,
			'message' => $message,
		);
	}

	/**
	 * Changes of one type that passed the Brain's review and were still as
	 * it made them KEPT_DAYS later: you kept them. Each counts a little
	 * towards how far Autopilot is trusted with that type. Only changes made
	 * since that trust last started afresh count.
	 *
	 * @param string $type Fix type.
	 * @return int
	 */
	public static function kept( string $type ): int {
		if ( null === self::$kept_n ) {
			self::$kept_n = array();
			foreach ( self::data()['stayed'] as $t => $list ) {
				$since = DFSEO_Brain::trust_since( (string) $t );
				$n     = 0;
				foreach ( (array) $list as $made ) {
					$n += (int) $made >= $since ? 1 : 0;
				}
				self::$kept_n[ (string) $t ] = $n;
			}
		}
		return (int) ( self::$kept_n[ $type ] ?? 0 );
	}

	/**
	 * Forget what was counted for this request (the trust started afresh).
	 *
	 * @return void
	 */
	public static function forget_counts(): void {
		self::$kept_n = null;
	}

	/**
	 * How many values were taken back since a time, for the weekly email.
	 *
	 * @param int $since Time.
	 * @return int
	 */
	public static function taken_since( int $since ): int {
		$from = gmdate( 'Y-m-d', $since );
		$n    = 0;
		foreach ( self::data()['days'] as $day => $count ) {
			$n += (string) $day >= $from ? (int) $count : 0;
		}
		return $n;
	}

	/**
	 * What the review has done, for the Brain's screen and the weekly report.
	 *
	 * @return array{last:int,taken_back:int,counts:array,recent:array,waiting:int}
	 */
	public static function summary(): array {
		$d = self::data();
		return array(
			'last'       => (int) $d['last'],
			'taken_back' => (int) array_sum( $d['counts'] ),
			'counts'     => $d['counts'],
			'recent'     => array_reverse( array_slice( $d['recent'], -10 ) ),
			'waiting'    => count( $d['offers'] ),
		);
	}

	/**
	 * Text cut short for a list.
	 *
	 * @param string $s   Text.
	 * @param int    $max Characters.
	 * @return string
	 */
	private static function short( string $s, int $max = 120 ): string {
		$s = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $s ) ) );
		return function_exists( 'mb_strlen' ) && mb_strlen( $s ) > $max ? rtrim( mb_substr( $s, 0, $max - 1 ) ) . '…' : $s;
	}
}
