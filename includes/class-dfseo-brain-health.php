<?php
/**
 * SEO Brain health — the Brain notices when it breaks, and heals.
 *
 * A background run can die part-way: another plugin's error, the host's
 * memory or time limit, a process killed. Before 2.18.0 nothing noticed,
 * and the Brain quietly did nothing for days (Wacky Tones: nine days).
 *
 * Now every run leaves a note of the step it is on, the page and the fix.
 * If PHP stops the run, the record is written there and then — the step,
 * the page, the error and the memory in use. If the host kills the process
 * (PHP cannot say anything then), the next run finds the note left behind.
 * The note is also the run's own lock, claimed and kept in single database
 * writes that only succeed while it is still the run's own: one run at a
 * time, and a run that loses its place stops and writes nothing more.
 *
 * What the runs do about it is worked out afresh from the whole record each
 * time, so a later run can correct an earlier verdict:
 *
 *  - an error on one page, or while applying one fix, that the run works
 *    around leaves that page or fix out for a week once it came up there
 *    three runs in a row (a plugin that fails now and then never empties
 *    the site); one the run dies of, at once; the same error on most pages
 *    is the code's, not the pages'; a part of the run that keeps failing is
 *    skipped for a day (a week if it fails again); everything else carries
 *    on;
 *  - running out of memory or time is about the whole run, not the page it
 *    happened on, unless that page used most of it by itself, or failed the
 *    same way in a lean run too: the next runs are "lean" for a week
 *    instead — they stop in time, leave out the parts that need most, and
 *    still work through every page; and a loop with no room left for one
 *    page more does not start;
 *  - a run killed from outside is placed exactly from then on: a page that
 *    is killed on is left out; kills at about the same moment into the
 *    request on different pages are the host's time limit, unless runs on
 *    this site have gone on longer before (then those pages hang), and a
 *    page killed on twice hangs, whatever else the record says;
 *  - it shows you what happened, in plain words, on the SEO Brain screen,
 *    in the weekly email and to AI assistants, with one click to try
 *    everything again.
 *
 * It also notices when WordPress's scheduled tasks stop running, says so,
 * and runs a short Brain run from your browser when you open wp-admin.
 *
 * @package DadsFam_SEO
 * @since   2.18.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Crash records, lean runs and the scheduled-task check.
 */
final class DFSEO_Brain_Health {

	/** What is kept: crashes, steps skipped, pages and fixes left out. */
	const OPT = 'dfseo_brain_health';

	/** The note a run in progress leaves (and its lock). */
	const RUN = 'dfseo_brain_run';

	/** Seconds without a word from a run before it counts as dead. */
	const LOCK_TTL = 300;

	/**
	 * Crashes kept on record (what the runs do is worked out from them):
	 * more only while they are from this week (up to KEEP_MOST).
	 */
	const KEEP = 50;

	/** Crashes kept on record at most, whatever they leave out. */
	const KEEP_MOST = 300;

	/** Steps a run can skip when they keep failing. */
	const SKIPPABLE = array( 'live', 'results', 'demand', 'review', 'ai', 'settings', 'redirects', 'interlinks', 'decay', 'insights', 'act', 'report' );

	/**
	 * Steps the Brain cannot do without, skipped only when they fail twice
	 * in a week with nothing else to blame (a one-off is tried again), and
	 * the part each belongs to.
	 */
	const SKIP_ON_SECOND = array(
		'think'   => 'think',
		'pages'   => 'think',
		'queue'   => 'think',
		'learn'   => 'learn',
		'model'   => 'learn',
		'upgrade' => 'upgrade',
		'save'    => 'save',
	);

	/** Steps that work page by page: a page that keeps failing sits out. */
	const PAGE_STEPS = array( 'learn', 'pages', 'think' );

	/**
	 * Loops over pages, whose note names the page once a second unless
	 * every page is noted (for a week after a run was killed in them).
	 */
	const LOOPS = array( 'learn', 'pages' );

	/** The parts that need the most memory or time: lean runs leave them out. */
	const HEAVY = array( 'ai', 'interlinks', 'insights', 'live' );

	/**
	 * Memory thinking needs to hold the whole site, as a multiple of what the
	 * pages' fingerprints take in the database (2.19.0; about ten measured,
	 * with room for the fixes it works out).
	 */
	const SITE_FACTOR = 12;

	/** Errors that end a PHP run. */
	const FATAL = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR );

	/**
	 * A run is in progress in this request.
	 *
	 * @var bool
	 */
	private static $active = false;

	/**
	 * This run's own mark on its note: no run touches another's.
	 *
	 * @var string
	 */
	private static $token = '';

	/**
	 * When the run started (Unix time) and why.
	 *
	 * @var array{0:int,1:string}
	 */
	private static $started = array( 0, '' );

	/**
	 * When this request started (microtime): the host's limits count from
	 * then, not from when the Brain's turn came (WordPress runs every task
	 * that is due in one request).
	 *
	 * @var float
	 */
	private static $rt = 0.0;

	/**
	 * The step the run is on.
	 *
	 * @var string
	 */
	private static $step = '';

	/**
	 * The page the step is on, 0 for none.
	 *
	 * @var int
	 */
	private static $page = 0;

	/**
	 * When the run reached this page (or step), and the memory it held then
	 * (bytes).
	 *
	 * @var array{0:float,1:int}
	 */
	private static $page_at = array( 0.0, 0 );

	/**
	 * The fix being applied, '' for none.
	 *
	 * @var string
	 */
	private static $fix = '';

	/**
	 * Whether the shutdown hooks are added.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Memory held back while a run is going, freed first when it dies, so
	 * there is room to record a run that ran out of memory.
	 *
	 * @var string
	 */
	private static $reserve = '';

	/**
	 * When the run's note was last written.
	 *
	 * @var float
	 */
	private static $noted = 0.0;

	/**
	 * The page and fix the note last named.
	 *
	 * @var array{0:int,1:string}
	 */
	private static $named = array( 0, '' );

	/**
	 * When the Brain's lock was last renewed.
	 *
	 * @var float
	 */
	private static $locked = 0.0;

	/**
	 * The loops whose every page is noted (for a week after a kill there).
	 *
	 * @var array<string,int>
	 */
	private static $exact = array();

	/**
	 * A lean run: when it must stop (microtime, 0 for no time limit), or
	 * null for a normal run.
	 *
	 * @var float|null
	 */
	private static $lean = null;

	/**
	 * The run lost its place (another run took over while this one was
	 * silent for minutes, or the Brain was told to start afresh): it stops
	 * as soon as it can and writes nothing more.
	 *
	 * @var bool
	 */
	private static $lost = false;

	/**
	 * What is kept, read once per request (pages are checked one by one).
	 *
	 * @var array|null
	 */
	private static $memo = null;

	/**
	 * The note exactly as this run last wrote it: every later write, and
	 * the note's removal, succeed only while it is still there.
	 *
	 * @var string
	 */
	private static $last = '';

	/**
	 * How many notes this run has written (each one differs from the last).
	 *
	 * @var int
	 */
	private static $seq = 0;

	/**
	 * Memory in use when the run started (bytes): other plugins' share.
	 *
	 * @var int
	 */
	private static $mem0 = 0;

	/**
	 * Where the run stopped early to stay inside PHP's memory limit: step,
	 * MB in use, MB allowed. Empty when it did not.
	 *
	 * @var array
	 */
	private static $short = array();

	/**
	 * Pages (and fixes) each step reached in this run, by step: the same
	 * error on most of the pages a step tries is that step's code at fault,
	 * not the pages (2.18.0).
	 *
	 * @var array<string,int>
	 */
	private static $tries = array();

	/**
	 * Of those, the ones tried again after an earlier run failed on them, by
	 * step: no fresh sign of whether the step's code is at fault, as most of
	 * what a later run tries can be those.
	 *
	 * @var array<string,int>
	 */
	private static $retries = array();

	/**
	 * Pages and fixes on record from earlier runs, by step ("p:12", "f:id").
	 *
	 * @var array<string,array<string,bool>>
	 */
	private static $prior = array();

	/**
	 * Errors caught on single pages or fixes in this run, by step and kind
	 * of error, with the pages and fixes each came up on: written to the
	 * record together now and then, not one by one (2.18.0).
	 *
	 * @var array<string,array>
	 */
	private static $caught = array();

	/**
	 * When the errors caught were last written (microtime), and how many
	 * came up since.
	 *
	 * @var array{0:float,1:int}
	 */
	private static $unsaved = array( 0.0, 0 );

	/**
	 * A lean run whose turn came after its own stop (other scheduled tasks
	 * ran first in its request): it reads a page and stops (2.18.0).
	 *
	 * @var bool
	 */
	private static $late_turn = false;

	/** Pages (or fixes) one record of an error names at most. */
	const MAX_PLACES = 1000;

	/** Pages a step must have tried for the first time before its code is blamed. */
	const CODE_TRIES = 10;

	/**
	 * Runs in a row an error the Brain works around must come up on a page
	 * (or fix) before that page is left out (2.18.0): a page at fault fails
	 * every time; code that fails now and then (a flaky plugin) does not, and
	 * leaving pages out for it would empty the site a page at a time.
	 */
	const STRIKES = 3;

	/** Pages and fixes kept on the strike list at most. */
	const MAX_STRIKES = 3000;

	/**
	 * The pages (and fixes) each step of this run tried: "p:12" or "f:id"
	 * (2.18.0). One that was tried and did not fail starts its count of
	 * failures in a row afresh.
	 *
	 * @var array<string,array<string,bool>>
	 */
	private static $tried_at = array();

	/**
	 * Hooks: the scheduled-task check when someone opens wp-admin, and the
	 * short run their browser starts.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'maybe_fallback' ), 99 );
		add_action( 'wp_ajax_dfseo_brain_fallback', array( __CLASS__, 'fallback_run' ) );
		foreach ( array( 'add_option_', 'update_option_', 'delete_option_' ) as $hook ) {
			add_action( $hook . self::OPT, array( __CLASS__, 'forget' ) );
		}
	}

	/**
	 * Read what is kept afresh next time (it was changed).
	 *
	 * @return void
	 */
	public static function forget(): void {
		self::$memo = null;
	}

	/**
	 * Drop this request's copies of an option: another process may have
	 * written it since (a long WP-CLI run keeps old copies, even of an
	 * option it saw missing).
	 *
	 * @param string $name Option.
	 * @return void
	 */
	private static function uncache( string $name ): void {
		wp_cache_delete( $name, 'options' );
		$not = wp_cache_get( 'notoptions', 'options' );
		if ( is_array( $not ) && isset( $not[ $name ] ) ) {
			unset( $not[ $name ] );
			wp_cache_set( 'notoptions', $not, 'options' );
		}
	}

	/**
	 * An option exactly as the database has it now, past every cache.
	 *
	 * @param string $name Option.
	 * @return string|null Null when there is none.
	 */
	private static function raw( string $name ): ?string {
		global $wpdb;
		self::uncache( $name );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the run's note and record must be read as they are now, by any process.
		$raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $name ) );
		return null === $raw ? null : (string) $raw;
	}

	/**
	 * An option as the database has it now, past every cache.
	 *
	 * @param string $name Option.
	 * @return mixed Null when there is none.
	 */
	private static function stored( string $name ) {
		$raw = self::raw( $name );
		return null === $raw ? null : maybe_unserialize( $raw );
	}

	/**
	 * Everything kept, with defaults.
	 *
	 * @param bool $fresh Read it from the database, not this request's copy
	 *                    (another process may have changed it).
	 * @return array
	 */
	public static function data( bool $fresh = false ): array {
		if ( ! $fresh && null !== self::$memo ) {
			return self::$memo;
		}
		$d = $fresh ? self::stored( self::OPT ) : get_option( self::OPT, array() );
		$d = is_array( $d ) ? $d : array();
		$d = array_merge(
			array(
				'crashes'  => array(), // Newest last.
				'skip'     => array(), // Part => until.
				'pages'    => array(), // Page => until.
				'fixes'    => array(), // Fix ID => until.
				'lean'     => array(), // Web or command line => until, why (memory|time), secs, since.
				'exact'    => array(), // Loop => until: note every page there.
				'long'     => array(), // Web or command line => the longest run that finished: secs, t.
				'short'    => array(), // Runs in a row cut short for memory: runs, t, step, used, limit, base (MB in use at the start).
				'late'     => array(), // Lean runs in a row that read the whole site but had no time left to save it: n, t.
				'strikes'  => array(), // "step|p:12" => runs in a row an error the Brain worked around came up there, when last.
				'last_ok'  => 0,
				'ok_runs'  => 0,
				'fallback' => 0,
			),
			$d
		);
		foreach ( array( 'crashes', 'skip', 'pages', 'fixes', 'lean', 'exact', 'long', 'short', 'late', 'strikes' ) as $k ) {
			$d[ $k ] = is_array( $d[ $k ] ) ? $d[ $k ] : array();
		}
		self::$memo = $d;
		return $d;
	}

	/**
	 * Save.
	 *
	 * @param array $d Data.
	 * @return void
	 */
	private static function save( array $d ): void {
		$d['crashes'] = self::trim( (array) $d['crashes'] );
		update_option( self::OPT, $d, false );
		self::$memo = null;
	}

	/**
	 * The record cut to size, oldest first: records more than a week old,
	 * then those you asked to try again. Every other record of the week is
	 * kept, up to KEEP_MOST: it may still leave a page out, or be what the
	 * next verdict is worked out from (two kills at the same moment are the
	 * host's limit only while both are on record), so a page that keeps
	 * failing never comes back because others failed since (2.18.0).
	 *
	 * @param array $crashes Crashes, newest last.
	 * @return array
	 */
	private static function trim( array $crashes ): array {
		$crashes = array_values( array_filter( $crashes, 'is_array' ) );
		$week    = time() - 7 * DAY_IN_SECONDS;
		$day     = time() - DAY_IN_SECONDS;
		// Then errors the runs worked around that left nothing out (a page
		// tried again, a change saved all the same), a day old: the count of
		// failures in a row is kept apart (2.18.0).
		foreach ( array( 'old', 'retried', 'quiet' ) as $pass ) {
			foreach ( $crashes as $i => $c ) {
				if ( count( $crashes ) <= self::KEEP ) {
					break 2;
				}
				if ( 'old' === $pass ? (int) ( $c['t'] ?? 0 ) <= $week : ( 'retried' === $pass ? ! empty( $c['retried'] ) : ! empty( $c['caught'] ) && ( 'again' === ( $c['held'] ?? '' ) || ! empty( $c['after'] ) ) && (int) ( $c['t'] ?? 0 ) <= $day ) ) {
					unset( $crashes[ $i ] );
				}
			}
			$crashes = array_values( $crashes );
		}
		return array_values( array_slice( $crashes, -self::KEEP_MOST ) );
	}

	/**
	 * Web request or command line: the host's limits differ between them.
	 *
	 * @return string
	 */
	private static function sapi(): string {
		return 'cli' === PHP_SAPI ? 'cli' : 'web';
	}

	/**
	 * When this request (or command-line process) started (microtime): the
	 * host's limits count from then, on the command line too, where a cron
	 * job runs every task that is due in one process.
	 *
	 * @return float
	 */
	private static function request_start(): float {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- a number PHP sets, read as a number.
		$t   = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : 0.0;
		$now = microtime( true );
		return $t > 0 && $t <= $now ? $t : $now;
	}

	/**
	 * A run wants to start (the Brain's lock is held). The note is claimed
	 * in one database write that succeeds for one run only. A run before it
	 * that never finished and was never recorded was killed from outside
	 * PHP: that is recorded now, from the note it left. A run whose note is
	 * still fresh is still going, even if its lock was lost (a cache
	 * flush): this one does not start.
	 *
	 * @param string $why Why the run started.
	 * @return bool Whether the run may go ahead.
	 */
	public static function begin( string $why ): bool {
		global $wpdb;
		if ( self::$active ) {
			return false; // A run is going in this request already.
		}
		$raw  = self::raw( self::RUN );
		$prev = array();
		$beat = 0;
		if ( null !== $raw ) {
			$prev = maybe_unserialize( $raw );
			$prev = is_array( $prev ) ? $prev : array();
			$beat = max( (int) ( $prev['t'] ?? 0 ), (int) ( $prev['hb'] ?? 0 ) );
			if ( $beat >= time() - self::LOCK_TTL ) {
				return false;
			}
		}
		$d             = self::data( true );
		self::$lost    = false;
		self::$token   = function_exists( 'wp_generate_password' ) ? wp_generate_password( 12, false ) : uniqid( '', true );
		self::$rt      = self::request_start();
		self::$started = array( time(), sanitize_key( $why ) );
		self::$step    = 'start';
		self::$page    = 0;
		self::$page_at = array( microtime( true ), memory_get_usage( true ) );
		self::$fix     = '';
		self::$named   = array( 0, '' );
		self::$noted   = microtime( true );
		self::$locked  = microtime( true );
		self::$seq     = 0;
		self::$mem0    = memory_get_usage();
		self::$short   = array();
		self::settle( $d );
		self::$late_turn = null !== self::$lean && self::$lean > 0 && microtime( true ) >= self::$lean;
		self::$tries     = array();
		self::$retries   = array();
		self::$prior     = array();
		self::$caught    = array();
		self::$tried_at  = array();
		self::$unsaved   = array( microtime( true ), 0 );
		// Ready to record a run that dies before the note is claimed: the
		// hooks and the memory held back come first (2.18.0).
		self::$reserve = str_repeat( ' ', 512 * 1024 );
		if ( ! self::$hooked ) {
			// WordPress's own fatal error handler runs first and ends PHP with
			// its "critical error" page, before any shutdown function added
			// later: the record is written from inside it. Where it shows no
			// page (the request was already sent, as wp-cron.php does on
			// PHP-FPM), WordPress's shutdown hook runs next: the record is
			// written first thing there, before other plugins' shutdown code
			// can replace PHP's last error. PHP's own shutdown function is the
			// last resort. (A php-error.php drop-in that ends PHP itself leaves
			// only the note: the next run records it as stopped from outside.)
			add_filter( 'wp_php_error_message', array( __CLASS__, 'on_fatal' ), 1 );
			add_action( 'shutdown', array( __CLASS__, 'shutdown' ), PHP_INT_MIN );
			register_shutdown_function( array( __CLASS__, 'shutdown' ) );
			self::$hooked = true;
		}
		$mine = self::serialized_note();
		if ( null === $raw ) {
			$auto = function_exists( 'wp_determine_option_autoload_value' ) ? 'off' : 'no';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one write that only one run can win: the run's lock.
			$won = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, %s)", self::RUN, $mine, $auto ) );
		} else {
			// The run before died: take its place, in one write that succeeds
			// for one run only (another may be starting at the same moment).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one write that only one run can win: the run's lock.
			$won = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $mine, self::RUN, $raw ) );
		}
		self::uncache( self::RUN );
		// A reply lost on the way can make the database say no to a write it
		// made (the write is sent again and matches nothing), or answer with
		// an error: the note says whose it is (2.18.0).
		if ( 1 !== (int) $won && self::raw( self::RUN ) === $mine ) {
			$won = 1;
		}
		if ( 1 !== (int) $won ) {
			self::$lean    = null;
			self::$reserve = '';
			return false;
		}
		self::$last   = $mine;
		self::$active = true;
		if ( ! empty( $prev['t'] ) ) {
			$step = (string) ( $prev['step'] ?? '' );
			self::record(
				array(
					'kind'  => 'killed',
					'run'   => (string) ( $prev['id'] ?? '' ),
					'step'  => $step,
					'page'  => (int) ( $prev['page'] ?? 0 ),
					'fix'   => (string) ( $prev['fix'] ?? '' ),
					// Where it was is known exactly outside a loop over pages
					// (every step and fix is noted), and in one while every
					// page there is noted.
					'exact' => ! empty( $prev['exact'] ) || ! in_array( $step, self::LOOPS, true ),
					'lean'  => ! empty( $prev['lean'] ),
					'sapi'  => (string) ( $prev['sapi'] ?? '' ),
					'why'   => (string) ( $prev['why'] ?? '' ),
					'msg'   => '',
					'file'  => '',
					'line'  => 0,
					'mem'   => (int) ( $prev['mem'] ?? 0 ),
					'v'     => (string) ( $prev['v'] ?? '' ),
					// How far into its request it was when the page (or step)
					// it died in started.
					'el'    => max( 0, (int) ( ! empty( $prev['pt'] ) ? $prev['pt'] : $beat ) - (int) ( ! empty( $prev['rt'] ) ? $prev['rt'] : $prev['t'] ) ),
					't'     => $beat,
				)
			);
			// What this run does may have changed with it.
			self::settle( self::data( true ) );
			self::note();
		}
		return true;
	}

	/**
	 * How this run works, from what is kept: the loops noted page by page,
	 * and whether it is lean (only where the limits were reached: a web
	 * request's limits are not the command line's).
	 *
	 * @param array $d Data.
	 * @return void
	 */
	private static function settle( array $d ): void {
		self::$exact = array();
		foreach ( (array) $d['exact'] as $loop => $until ) {
			if ( (int) $until > time() ) {
				self::$exact[ (string) $loop ] = (int) $until;
			}
		}
		self::$lean = null;
		$lean       = (array) ( $d['lean'][ self::sapi() ] ?? array() );
		if ( (int) ( $lean['until'] ?? 0 ) > time() ) {
			// "wp dfseo brain learn", started by hand, is no scheduled run the
			// host stops on time: smaller steps, and no stop (2.18.0).
			$secs       = 'cli' === self::$started[1] ? 0.0 : (float) ( $lean['secs'] ?? 0 );
			self::$lean = $secs > 0 ? self::$rt + 0.75 * $secs : 0.0;
		}
	}

	/**
	 * WordPress is about to show its "critical error" page for a fatal
	 * error: if a Brain run was going, record it now (WordPress ends PHP
	 * right after).
	 *
	 * @param mixed $message The message WordPress shows.
	 * @return mixed The same message.
	 */
	public static function on_fatal( $message ) {
		self::shutdown();
		return $message;
	}

	/**
	 * The run moves on to a step.
	 *
	 * @param string $step Step.
	 * @param int    $page Page, 0 for none.
	 * @return void
	 */
	public static function step( string $step, int $page = 0 ): void {
		if ( ! self::$active ) {
			return;
		}
		$changed = self::$step !== $step;
		if ( $changed ) {
			// The step before is done: what its errors say about its code can
			// be worked out now, from every page it tried (2.18.0).
			self::flush( self::$step );
		}
		self::$step = $step;
		if ( $changed ) {
			// A step's own start: how far into the request it began, and the
			// memory it had then.
			self::$page    = $page;
			self::$page_at = array( microtime( true ), memory_get_usage( true ) );
		} else {
			self::at_page( $page );
		}
		self::$fix = '';
		if ( $changed ) {
			self::note();
		}
	}

	/**
	 * The page (and fix) the current step is on. The run's note says so too:
	 * if the host kills the run, PHP cannot say where it was, and the note
	 * can. Once a second at most; on every page in a loop where a run was
	 * killed this week, so the next kill there names the page exactly. A fix
	 * being applied is always noted (applying it writes far more than the
	 * note).
	 *
	 * @param int    $page Page, 0 when a loop over pages is done.
	 * @param string $fix  Fix being applied, '' for none.
	 * @return void
	 */
	public static function at( int $page, string $fix = '' ): void {
		if ( self::$active && ( $page > 0 || '' !== $fix ) && array( $page, $fix ) !== array( self::$page, self::$fix ) ) {
			$where                      = '' !== $fix ? 'f:' . $fix : 'p:' . $page;
			self::$tries[ self::$step ] = (int) ( self::$tries[ self::$step ] ?? 0 ) + 1;
			if ( isset( self::prior( self::$step )[ $where ] ) ) {
				self::$retries[ self::$step ] = (int) ( self::$retries[ self::$step ] ?? 0 ) + 1;
			}
			// Only where an error came up before: the only counts it can start
			// afresh (2.18.0).
			if ( isset( self::data()['strikes'][ self::$step . '|' . $where ] ) ) {
				self::$tried_at[ self::$step ][ $where ] = true;
			}
		}
		self::at_page( $page );
		self::$fix = $fix;
		if ( ! self::$active || array( $page, $fix ) === self::$named ) {
			return;
		}
		if ( isset( self::$exact[ self::$step ] ) || '' !== $fix || 0 === $page || microtime( true ) - self::$noted >= 1.0 ) {
			self::note();
		}
	}

	/**
	 * A new page: when the run reached it, and the memory it held then, so
	 * a crash can tell what that page took by itself.
	 *
	 * @param int $page Page.
	 * @return void
	 */
	private static function at_page( int $page ): void {
		if ( $page !== self::$page ) {
			self::$page_at = array( microtime( true ), memory_get_usage( true ) );
		}
		self::$page = $page;
	}

	/**
	 * The note as it stands now.
	 *
	 * @return string Serialized.
	 */
	private static function serialized_note(): string {
		++self::$seq;
		return maybe_serialize(
			array(
				'id'    => self::$token,
				'n'     => self::$seq,
				't'     => self::$started[0],
				'rt'    => (int) self::$rt,
				'hb'    => time(),
				'why'   => self::$started[1],
				'step'  => self::$step,
				'page'  => self::$page,
				'pt'    => (int) self::$page_at[0],
				'fix'   => self::$fix,
				'exact' => ( ! in_array( self::$step, self::LOOPS, true ) || isset( self::$exact[ self::$step ] ) ) ? 1 : 0,
				'lean'  => null !== self::$lean ? 1 : 0,
				'sapi'  => self::sapi(),
				'v'     => defined( 'DFSEO_VERSION' ) ? DFSEO_VERSION : '',
				'mem'   => (int) round( memory_get_usage( true ) / 1048576 ),
			)
		);
	}

	/**
	 * Write the run's note: its step, page, fix, memory and heartbeat. The
	 * write only succeeds while the note is still this run's own: a run
	 * that finds it replaced (it was silent for minutes, and another run
	 * counted it dead) or gone (the Brain was told to start afresh) stops,
	 * and writes nothing more. The Brain's lock is renewed with it, so a
	 * run that is still going keeps it, however long it takes.
	 *
	 * @return void
	 */
	private static function note(): void {
		if ( self::$lost || ! self::$active ) {
			return;
		}
		global $wpdb;
		$raw = self::serialized_note();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the note is written only while it is still this run's own, in one write.
		$n = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $raw, self::RUN, self::$last ) );
		if ( 1 !== (int) $n ) {
			// No, or no answer, from the database: the note as it is now says
			// whose it is (2.18.0). This one, written all the same (its reply
			// was lost), is this run's. The one before, or none read for an
			// error, means nothing was written: the next note tries again.
			// Another run's, or none at all, means this run lost its place.
			$now = self::raw( self::RUN );
			if ( $now === $raw ) {
				$n = 1;
			} elseif ( false === $n && ( $now === self::$last || ( null === $now && '' !== (string) $wpdb->last_error ) ) ) {
				return;
			}
		}
		if ( 1 !== (int) $n ) {
			self::$lost   = true;
			self::$active = false;
			self::$lean   = null;
			self::was_slow();
			return;
		}
		self::$last  = $raw;
		self::$noted = microtime( true );
		self::$named = array( self::$page, self::$fix );
		if ( microtime( true ) - self::$locked >= 30.0 ) {
			self::$locked = microtime( true );
			set_transient( DFSEO_Brain::LOCK, 1, self::LOCK_TTL );
		}
	}

	/**
	 * Is the run still the Brain's run? Asked before it saves what it found:
	 * a run that lost its place leaves the other run's work alone. True
	 * outside a run.
	 *
	 * @return bool
	 */
	public static function owns(): bool {
		if ( self::$lost ) {
			return false;
		}
		if ( self::$active ) {
			self::note();
		}
		return ! self::$lost;
	}

	/**
	 * The Brain starts afresh (Relearn): a run still going loses its place
	 * at its next note and saves nothing, and the next run starts at once.
	 *
	 * @return void
	 */
	public static function takeover(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the run's note is its lock: removed in one write.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", self::RUN ) );
		self::uncache( self::RUN );
		delete_transient( DFSEO_Brain::LOCK );
	}

	/**
	 * This run was silent for minutes in one step, and the next run counted
	 * it as killed: it was only slow. The record says so, and what was left
	 * out because of it is worked out again without it.
	 *
	 * @return void
	 */
	private static function was_slow(): void {
		$d = self::data( true );
		$n = 0;
		foreach ( $d['crashes'] as $i => $c ) {
			if ( 'killed' === ( $c['kind'] ?? '' ) && '' !== self::$token && (string) ( $c['run'] ?? '' ) === self::$token ) {
				$d['crashes'][ $i ]['kind'] = 'slow';
				++$n;
			}
		}
		if ( $n ) {
			self::decide( $d );
			self::save( $d );
		}
	}

	/**
	 * Take this run's note away (never another run's).
	 *
	 * @return void
	 */
	private static function drop_note(): void {
		global $wpdb;
		if ( '' !== self::$last ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- only this run's own note is removed, in one write.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::RUN, self::$last ) );
			self::uncache( self::RUN );
		}
		self::$last = '';
	}

	/**
	 * The run finished.
	 *
	 * @return void
	 */
	public static function end(): void {
		if ( ! self::$active ) {
			return;
		}
		self::flush( '' );
		self::$active  = false;
		self::$reserve = '';
		self::$lean    = null;
		$short         = self::$short;
		self::$short   = array();
		self::drop_note();
		$d            = self::data( true );
		$d['last_ok'] = time();
		$d['ok_runs'] = (int) $d['ok_runs'] + 1;
		// The longest background run that finished this week, as a web
		// request or on the command line: the host lets a run go on at least
		// that long. Not one you started by hand ("wp dfseo brain learn" can
		// go on for minutes where a scheduled run cannot).
		$sapi = self::sapi();
		$secs = round( microtime( true ) - self::$rt, 1 );
		$was  = (array) ( $d['long'][ $sapi ] ?? array() );
		if ( in_array( self::$started[1], array( 'cli', 'now', 'ability' ), true ) ) {
			$secs = 0.0;
		}
		if ( $secs > 0 && ( (int) ( $was['t'] ?? 0 ) <= time() - 7 * DAY_IN_SECONDS || $secs > (float) ( $was['secs'] ?? 0 ) ) ) {
			$d['long'][ $sapi ] = array(
				'secs' => $secs,
				't'    => time(),
			);
		}
		// Runs in a row that stopped early to stay inside PHP's memory limit.
		$d['short'] = $short ? array(
			'runs'  => (int) ( $d['short']['runs'] ?? 0 ) + 1,
			't'     => time(),
			'step'  => (string) $short[0],
			'used'  => (int) $short[1],
			'limit' => (int) $short[2],
			'base'  => (int) ( $short[3] ?? 0 ),
		) : array();
		// A lean run whose turn came too late to read more than a page counts
		// as late too, so the screen can say why reading takes longer
		// (2.18.0).
		if ( self::$late_turn ) {
			$d['late'] = array(
				'n' => (int) ( $d['late']['n'] ?? 0 ) + 1,
				't' => time(),
			);
		}
		self::$late_turn = false;
		// What ran out is forgotten (a step skipped for a day is tried again
		// after it). Then each page's count of failures in a row, and what it
		// leaves out (2.18.0).
		self::decide( $d );
		self::strike( $d );
		self::decide( $d );
		self::save( $d );
	}

	/**
	 * Count, for each page and fix, the runs in a row an error the Brain
	 * worked around came up there (2.18.0): one more where it came up in
	 * this run, none where this run tried it without one. A page at fault
	 * fails every time it is tried, and is left out once it has STRIKES
	 * times in a row; a plugin that fails now and then never gets there.
	 * Errors after a save hold nothing, and count for nothing.
	 *
	 * @param array $d Data, changed in place.
	 * @return void
	 */
	private static function strike( array &$d ): void {
		// This run's errors, as judged: where the code is blamed, the pages
		// were not at fault, and count as tried without one.
		$code = array();
		foreach ( (array) $d['crashes'] as $c ) {
			if ( is_array( $c ) && ! empty( $c['code'] ) ) {
				$code[ (string) ( $c['run'] ?? '' ) ] = true;
			}
		}
		$failed = array();
		foreach ( self::$caught as $g ) {
			if ( empty( $g['c']['after'] ) && ! isset( $code[ (string) $g['c']['run'] ] ) ) {
				foreach ( array_keys( (array) $g['all'] ) as $p ) {
					$failed[ (string) $g['c']['step'] . '|' . $p ] = true;
				}
			}
		}
		$s = (array) $d['strikes'];
		foreach ( self::$tried_at as $step => $places ) {
			foreach ( array_keys( (array) $places ) as $p ) {
				$k = (string) $step . '|' . (string) $p;
				if ( ! isset( $failed[ $k ] ) ) {
					unset( $s[ $k ] );
				}
			}
		}
		foreach ( array_keys( $failed ) as $k ) {
			$s[ $k ] = array( (int) ( $s[ $k ][0] ?? 0 ) + 1, time() );
		}
		// What is a week old is forgotten; the newest are kept.
		$week = time() - 8 * DAY_IN_SECONDS;
		$s    = array_filter(
			$s,
			static function ( $x ) use ( $week ) {
				return is_array( $x ) && (int) ( $x[1] ?? 0 ) > $week;
			}
		);
		if ( count( $s ) > self::MAX_STRIKES ) {
			uasort(
				$s,
				static function ( $a, $b ) {
					return (int) $b[1] <=> (int) $a[1];
				}
			);
			$s = array_slice( $s, 0, self::MAX_STRIKES, true );
		}
		$d['strikes'] = $s;
	}

	/**
	 * Did this run lose its place (another run took over, or the Brain was
	 * told to start afresh)?
	 *
	 * @return bool
	 */
	public static function lost(): bool {
		return self::$lost;
	}

	/**
	 * PHP is shutting down: a run still active here died.
	 *
	 * @return void
	 */
	public static function shutdown(): void {
		if ( ! self::$active ) {
			return;
		}
		self::$active  = false;
		self::$reserve = ''; // Room to write the record, after running out of memory.
		$lean          = null !== self::$lean;
		self::$lean    = null;
		$err           = error_get_last();
		$fatal         = is_array( $err ) && in_array( (int) ( $err['type'] ?? 0 ), self::FATAL, true );
		self::record(
			array(
				'kind'  => $fatal ? 'fatal' : 'stopped',
				'run'   => self::$token,
				'step'  => self::$step,
				'page'  => self::$page,
				'fix'   => self::$fix,
				'exact' => true,
				'lean'  => $lean,
				'sapi'  => self::sapi(),
				'why'   => '',
				'msg'   => $fatal ? self::clean_message( (string) $err['message'] ) : '',
				'file'  => $fatal ? self::short_path( (string) ( $err['file'] ?? '' ) ) : '',
				'line'  => $fatal ? (int) ( $err['line'] ?? 0 ) : 0,
				'mem'   => (int) round( memory_get_peak_usage( true ) / 1048576 ),
				'v'     => defined( 'DFSEO_VERSION' ) ? DFSEO_VERSION : '',
				'el'    => max( 0, (int) self::$page_at[0] - (int) self::$rt ),
				'took'  => self::took(),
				'max'   => (int) ini_get( 'max_execution_time' ),
				't'     => time(),
			)
		);
		// The errors it worked around before it died, after the death itself
		// (memory may be short).
		self::flush( '' );
		self::drop_note();
		// The next run need not wait for the lock to run out.
		delete_transient( DFSEO_Brain::LOCK );
	}

	/**
	 * The run threw an error that something above it will catch (WordPress's
	 * Abilities API catches everything): record it with its real message
	 * now, and free the lock; the error goes on as it was.
	 *
	 * @param Throwable $t The error.
	 * @return void
	 */
	public static function caught( Throwable $t ): void {
		if ( ! self::$active ) {
			return;
		}
		self::$active  = false;
		self::$reserve = '';
		$lean          = null !== self::$lean;
		self::$lean    = null;
		self::record(
			array(
				'kind'  => 'fatal',
				'run'   => self::$token,
				'step'  => self::$step,
				'page'  => self::$page,
				'fix'   => self::$fix,
				'exact' => true,
				'lean'  => $lean,
				'sapi'  => self::sapi(),
				'why'   => '',
				'msg'   => self::clean_message( get_class( $t ) . ': ' . $t->getMessage() ),
				'file'  => self::short_path( $t->getFile() ),
				'line'  => (int) $t->getLine(),
				'mem'   => (int) round( memory_get_peak_usage( true ) / 1048576 ),
				'v'     => defined( 'DFSEO_VERSION' ) ? DFSEO_VERSION : '',
				'el'    => max( 0, (int) self::$page_at[0] - (int) self::$rt ),
				'took'  => self::took(),
				'max'   => (int) ini_get( 'max_execution_time' ),
				't'     => time(),
			)
		);
		self::flush( '' );
		self::drop_note();
		delete_transient( DFSEO_Brain::LOCK );
	}

	/**
	 * An error on one page, or applying one fix, that the Brain caught in a
	 * loop over pages (2.18.0): the run carries on with the others at once,
	 * and that page or fix is left out for a week once the error came up
	 * there STRIKES runs in a row (strike()). The same error on most of the
	 * pages a part of the run tries for the first time, three or more, is
	 * that part's code at fault (often another plugin's filter), not the
	 * pages: the part sits out a day once it is done, and the pages are let
	 * go. One error on many pages is one record, written now and then and
	 * when the step is done, not once a page.
	 *
	 * @param Throwable $t     The error.
	 * @param bool      $after It came after the change was saved (late()).
	 * @return void
	 */
	public static function failed( Throwable $t, bool $after = false ): void {
		if ( ! self::$active ) {
			return;
		}
		$msg  = self::clean_message( get_class( $t ) . ': ' . $t->getMessage() );
		$file = self::short_path( $t->getFile() );
		$line = (int) $t->getLine();
		// One error is one place in the code: the same line, the same kind
		// of error, whatever its message says of the page ("Cannot read About
		// Us") (2.18.0).
		$key = self::$step . '|' . md5( get_class( $t ) . '|' . $file . ':' . $line ) . ( $after ? '|after' : '' );
		if ( ! isset( self::$caught[ $key ] ) ) {
			// Thrown in WordPress's own code (its hook runner, often): the
			// plugin or theme it was running, where the trace shows one.
			$from = '';
			if ( ! self::wp_content( $file ) ) {
				foreach ( $t->getTrace() as $f ) {
					$sf = isset( $f['file'] ) ? self::short_path( (string) $f['file'] ) : '';
					if ( self::wp_content( $sf ) ) {
						$from = $sf;
						break;
					}
				}
			}
			self::$caught[ $key ] = array(
				'c'     => array(
					'kind'   => 'fatal',
					'run'    => self::$token . '#' . $key,
					'step'   => self::$step,
					'page'   => self::$page,
					'fix'    => self::$fix,
					'exact'  => true,
					'lean'   => null !== self::$lean,
					'sapi'   => self::sapi(),
					'why'    => '',
					'msg'    => $msg,
					'cls'    => get_class( $t ),
					'file'   => $file,
					'line'   => $line,
					'from'   => $from,
					'mem'    => (int) round( memory_get_peak_usage( true ) / 1048576 ),
					'v'      => defined( 'DFSEO_VERSION' ) ? DFSEO_VERSION : '',
					'el'     => max( 0, (int) self::$page_at[0] - (int) self::$rt ),
					'took'   => self::took(),
					'max'    => (int) ini_get( 'max_execution_time' ),
					't'      => time(),
					'caught' => 1,
					'after'  => $after ? 1 : 0,
				),
				'pages' => array(),
				'fixes' => array(),
				'all'   => array(), // Every place it came up on, uncounted by the cap (2.18.0).
				'fresh' => 0,       // Of those, places no run failed on before.
				'n'     => 0,
				'done'  => false,
			);
		}
		$g     = &self::$caught[ $key ];
		$where = '' !== self::$fix ? 'f:' . self::$fix : ( self::$page > 0 ? 'p:' . self::$page : '' );
		if ( '' !== $where && ! isset( $g['all'][ $where ] ) ) {
			$g['all'][ $where ] = true;
			$g['fresh']        += isset( self::prior( self::$step )[ $where ] ) ? 0 : 1;
			// Only the first ones are written down, but all of them count.
			if ( '' !== self::$fix ) {
				if ( count( $g['fixes'] ) < self::MAX_PLACES ) {
					$g['fixes'][ self::$fix ] = true;
				}
			} elseif ( count( $g['pages'] ) < self::MAX_PLACES ) {
				$g['pages'][ self::$page ] = true;
			}
		}
		++$g['n'];
		$g['c']['t'] = time();
		unset( $g );
		++self::$unsaved[1];
		// On record soon enough that a run killed later still left them out.
		if ( self::$unsaved[1] >= 100 || microtime( true ) - self::$unsaved[0] >= 20.0 ) {
			self::flush( null );
		}
	}

	/**
	 * Code hooked to a save threw an error after the Brain's change was saved
	 * (2.18.0): the change stands, in the journal like any other. Applying
	 * fixes on Autopilot, it is on record, for the screen to name the file,
	 * and nothing is left out for it: the Brain's own work was done.
	 *
	 * @param Throwable $t The error.
	 * @return void
	 */
	public static function late( Throwable $t ): void {
		// Applying fixes on Autopilot, or taking one back in the review.
		if ( self::$active && in_array( self::$step, array( 'act', 'review' ), true ) && '' !== self::$fix ) {
			self::failed( $t, true );
		}
	}

	/**
	 * Write the errors caught on single pages or fixes to the record, in one
	 * write (2.18.0). Whether the same error on most of a step's pages is
	 * that step's code at fault is only worked out once the step is done: a
	 * few failures at its start say nothing yet of the rest.
	 *
	 * @param string|null $done The step that is done ('' for every step, at
	 *                          the end of the run; null for none).
	 * @return void
	 */
	private static function flush( ?string $done ): void {
		$todo = false;
		foreach ( self::$caught as $key => $g ) {
			if ( null !== $done && ! $g['done'] && ( '' === $done || $done === (string) $g['c']['step'] ) ) {
				self::$caught[ $key ]['done'] = true;
				$todo                         = true;
			}
		}
		if ( ! $todo && 0 === self::$unsaved[1] ) {
			return;
		}
		self::$unsaved = array( microtime( true ), 0 );
		$d             = self::data( true );
		$index         = array();
		foreach ( (array) $d['crashes'] as $i => $c ) {
			if ( is_array( $c ) && ! empty( $c['caught'] ) ) {
				$index[ (string) ( $c['run'] ?? '' ) ] = $i;
			}
		}
		foreach ( self::$caught as $g ) {
			$c          = $g['c'];
			$step       = (string) $c['step'];
			$c['pages'] = array_map( 'intval', array_keys( $g['pages'] ) );
			$c['fixes'] = array_map( 'strval', array_keys( $g['fixes'] ) );
			// Every page and fix it came up on, past the ones written down.
			$c['count'] = max( count( $g['all'] ), (int) $g['n'] > 0 ? 1 : 0 );
			// Fresh: pages and fixes no run failed on before, counted as they
			// came up (2.18.0). Only those say whether the step's code is at
			// fault.
			$fresh      = (int) $g['fresh'];
			$c['fresh'] = $fresh;
			$c['tries'] = max( $fresh, (int) ( self::$tries[ $step ] ?? 0 ) - (int) ( self::$retries[ $step ] ?? 0 ) );
			$c['done']  = $g['done'] ? 1 : 0;
			$c['limit'] = (int) round( self::memory_limit() / 1048576 );
			$c['held']  = '';
			if ( isset( $index[ (string) $c['run'] ] ) ) {
				$i                  = $index[ (string) $c['run'] ];
				$c['held']          = (string) ( $d['crashes'][ $i ]['held'] ?? '' );
				$d['crashes'][ $i ] = $c;
			} else {
				$d['crashes'][]              = $c;
				$index[ (string) $c['run'] ] = count( $d['crashes'] ) - 1;
			}
		}
		$d['crashes'] = array_values( $d['crashes'] );
		$d['ok_runs'] = 0;
		self::decide( $d );
		self::save( $d );
	}

	/**
	 * Pages and fixes earlier runs failed on in a step, as "p:12" and
	 * "f:id": read once a run.
	 *
	 * @param string $step Step.
	 * @return array<string,bool>
	 */
	private static function prior( string $step ): array {
		if ( ! isset( self::$prior[ $step ] ) ) {
			$set  = array();
			$week = time() - 7 * DAY_IN_SECONDS;
			foreach ( (array) self::data()['crashes'] as $c ) {
				// This week's pages and fixes that failed there (left out, or on
				// their way to it); not this run's own, not where the code was at
				// fault, and not what you asked to try again: those were let go,
				// and trying them again is fresh (2.18.0).
				if ( ! is_array( $c ) || (string) ( $c['step'] ?? '' ) !== $step || (int) ( $c['t'] ?? 0 ) <= $week || ( '' !== self::$token && 0 === strpos( (string) ( $c['run'] ?? '' ), self::$token . '#' ) ) || ! empty( $c['code'] ) || ! empty( $c['retried'] ) || ! in_array( (string) ( $c['held'] ?? '' ), array( 'page', 'fix', 'again' ), true ) ) {
					continue;
				}
				foreach ( self::places( $c ) as $p ) {
					$set[ $p ] = true;
				}
			}
			self::$prior[ $step ] = $set;
		}
		return self::$prior[ $step ];
	}

	/**
	 * Every page and fix a record names: one, or for an error caught on
	 * many pages, all of them.
	 *
	 * @param array $c Crash.
	 * @return string[] "p:12", "f:id" or "s:step".
	 */
	private static function places( array $c ): array {
		if ( empty( $c['caught'] ) || ( ! isset( $c['pages'] ) && ! isset( $c['fixes'] ) ) ) {
			return array( self::place( $c ) );
		}
		$out = array();
		foreach ( (array) ( $c['pages'] ?? array() ) as $p ) {
			$out[] = 'p:' . (int) $p;
		}
		foreach ( (array) ( $c['fixes'] ?? array() ) as $f ) {
			$out[] = 'f:' . (string) $f;
		}
		return $out ? $out : array( self::place( $c ) );
	}

	/**
	 * Is a file another plugin's or a theme's (under wp-content, not DadsFam
	 * SEO's own)?
	 *
	 * @param string $file File, from WordPress's folder down.
	 * @return bool
	 */
	private static function wp_content( string $file ): bool {
		return 0 === strpos( $file, 'wp-content/' ) && 0 !== strpos( $file, 'wp-content/plugins/dadsfam-seo/' ) && 0 !== strpos( $file, 'wp-content/plugins/dadsfam-seo-pro/' );
	}

	/**
	 * An error message without what changes from page to page (numbers,
	 * quoted names, codes): the same error on many pages is one error, even
	 * where its message names the page (2.18.0).
	 *
	 * @param string $msg Message.
	 * @return string
	 */
	private static function shape( string $msg ): string {
		$msg = (string) preg_replace( '/"[^"]{0,200}"|\'[^\']{0,200}\'|\x{201C}[^\x{201D}]{0,200}\x{201D}/u', '"…"', $msg );
		return (string) preg_replace( '/\b(?:0x)?[0-9a-f]*\d[0-9a-f]*\b/i', '#', $msg );
	}

	/**
	 * What the page (or fix, or step) the run died on took by itself:
	 * seconds, and memory in bytes.
	 *
	 * @return array{0:float,1:int}
	 */
	private static function took(): array {
		return array(
			round( microtime( true ) - (float) self::$page_at[0], 1 ),
			max( 0, memory_get_peak_usage( true ) - (int) self::$page_at[1] ),
		);
	}

	/**
	 * PHP's memory limit in bytes, 0 for none.
	 *
	 * @return int
	 */
	public static function memory_limit(): int {
		$raw = (string) ini_get( 'memory_limit' );
		if ( '' === $raw || '-1' === $raw ) {
			return 0;
		}
		return function_exists( 'wp_convert_hr_to_bytes' ) ? (int) wp_convert_hr_to_bytes( $raw ) : (int) $raw;
	}

	/**
	 * An error message on one line, without the server's paths.
	 *
	 * @param string $msg Message.
	 * @return string
	 */
	private static function clean_message( string $msg ): string {
		foreach ( self::roots() as $root => $as ) {
			$msg = str_replace( $root . '/', ( '' !== $as ? $as . '/' : '' ), $msg );
			$msg = str_replace( $root . '\\', ( '' !== $as ? $as . '/' : '' ), $msg );
		}
		$msg = (string) preg_replace( '/\s+/', ' ', (string) strtok( $msg, "\n" ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $msg, 0, 300 ) : substr( $msg, 0, 300 );
	}

	/**
	 * Where an error happened, from WordPress's folder down: never the
	 * server's own paths, even where a plugin folder is a link elsewhere.
	 * A folder counts only as a whole: "dadsfam-seo-pro" is not in
	 * "dadsfam-seo".
	 *
	 * @param string $file File.
	 * @return string
	 */
	private static function short_path( string $file ): string {
		foreach ( self::roots() as $root => $as ) {
			if ( '' !== $file && 0 === strpos( $file, $root ) && in_array( substr( $file, strlen( $root ), 1 ), array( '/', '\\' ), true ) ) {
				return ltrim( ( '' !== $as ? $as . '/' : '' ) . ltrim( substr( $file, strlen( $root ) ), '/\\' ), '/' );
			}
		}
		return basename( $file );
	}

	/**
	 * The server's folders an error can name, longest first, and what they
	 * are called instead.
	 *
	 * @return array<string,string>
	 */
	private static function roots(): array {
		$roots = array();
		$dirs  = array(
			defined( 'DFSEO_PATH' ) ? (string) DFSEO_PATH : dirname( __DIR__ ) => 'wp-content/plugins/dadsfam-seo',
			(string) WP_CONTENT_DIR => 'wp-content',
			(string) ABSPATH        => '',
		);
		foreach ( $dirs as $dir => $as ) {
			foreach ( array_unique( array( untrailingslashit( $dir ), untrailingslashit( (string) realpath( $dir ) ) ) ) as $d ) {
				if ( '' !== $d ) {
					$roots[ $d ] = $as;
				}
			}
		}
		uksort(
			$roots,
			static function ( $a, $b ) {
				return strlen( $b ) <=> strlen( $a );
			}
		);
		return $roots;
	}

	/**
	 * Did PHP run out of memory?
	 *
	 * @param string $msg Error message.
	 * @return bool
	 */
	private static function out_of_memory( string $msg ): bool {
		return (bool) preg_match( '/allowed memory size|out of memory/i', $msg );
	}

	/**
	 * Did PHP run out of time?
	 *
	 * @param string $msg Error message.
	 * @return bool
	 */
	private static function out_of_time( string $msg ): bool {
		return (bool) preg_match( '/maximum execution time/i', $msg );
	}

	/**
	 * Where a run died: a page ("p:12"), a fix ("f:id") or a step ("s:act").
	 *
	 * @param array $c Crash.
	 * @return string
	 */
	private static function place( array $c ): string {
		$step = (string) ( $c['step'] ?? '' );
		$page = (int) ( $c['page'] ?? 0 );
		$fix  = (string) ( $c['fix'] ?? '' );
		// A fix being applied, or a change being taken back (2.18.0).
		if ( in_array( $step, array( 'act', 'review' ), true ) && '' !== $fix ) {
			return 'f:' . $fix;
		}
		if ( $page > 0 && in_array( $step, self::PAGE_STEPS, true ) ) {
			return 'p:' . $page;
		}
		return 's:' . $step;
	}

	/**
	 * A death the place itself may have caused, not only an error in code:
	 * killed from outside (known exactly where), out of memory, out of time.
	 *
	 * @param array $c Crash.
	 * @return bool
	 */
	private static function costly( array $c ): bool {
		$msg = (string) ( $c['msg'] ?? '' );
		return ( 'killed' === ( $c['kind'] ?? '' ) && ! empty( $c['exact'] ) ) || self::out_of_memory( $msg ) || self::out_of_time( $msg );
	}

	/**
	 * Record a run that died, and work out again what the next runs do.
	 *
	 * @param array $c Crash.
	 * @return void
	 */
	private static function record( array $c ): void {
		$d   = self::data( true );
		$run = (string) ( $c['run'] ?? '' );
		if ( '' !== $run ) {
			foreach ( (array) $d['crashes'] as $old ) {
				if ( (string) ( $old['run'] ?? '' ) === $run ) {
					return; // On record already.
				}
			}
		}
		// Memory a page took by itself counts what it asked for and could not
		// get: PHP's peak never includes the request that failed.
		if ( preg_match( '/tried to allocate (\d+) bytes/i', (string) ( $c['msg'] ?? '' ), $m ) ) {
			$c['took']    = (array) ( $c['took'] ?? array( 0, 0 ) );
			$c['took'][1] = (int) ( $c['took'][1] ?? 0 ) + (int) $m[1];
			$c['tried']   = (int) round( (int) $m[1] / 1048576 );
		}
		$c['exact']     = ! empty( $c['exact'] ) ? 1 : 0;
		$c['lean']      = ! empty( $c['lean'] ) ? 1 : 0;
		$c['limit']     = (int) round( self::memory_limit() / 1048576 );
		$c['held']      = '';
		$d['ok_runs']   = 0;
		$d['crashes'][] = $c;
		$was            = (int) ( $d['skip']['learn'] ?? 0 ) > time();
		self::decide( $d );
		if ( ! $was && (int) ( $d['skip']['learn'] ?? 0 ) > time() ) {
			foreach ( $d['crashes'] as $old ) {
				if ( 'step' === ( $old['held'] ?? '' ) && 'model' === ( $old['step'] ?? '' ) ) {
					// The pass that would not save is dropped: the Brain keeps
					// what it learned before, and reads the site afresh later.
					delete_option( DFSEO_Brain::OPT_BUILD );
					break;
				}
			}
		}
		self::save( $d );
	}

	/**
	 * Work out, from the record of runs that died this week, what the runs
	 * do about it: the pages and fixes left out, the parts skipped, lean
	 * runs, and the loops noted page by page. Worked out afresh from the
	 * whole record every time, so a later run can correct an earlier
	 * verdict: two pages that hang are not the host's time limit, and a run
	 * that was only slow was never killed.
	 *
	 * @param array $d Data, changed in place.
	 * @return void
	 */
	private static function decide( array &$d ): void {
		$now  = time();
		$week = $now - 7 * DAY_IN_SECONDS;
		$live = array();
		foreach ( (array) $d['crashes'] as $i => $c ) {
			if ( ! is_array( $c ) || (int) ( $c['t'] ?? 0 ) <= $week ) {
				continue; // Its week is over: what it left out is back in.
			}
			if ( 'slow' === ( $c['kind'] ?? '' ) ) {
				$d['crashes'][ $i ]['held'] = '';
			} elseif ( ! empty( $c['retried'] ) ) {
				$d['crashes'][ $i ]['held'] = 'retried';
			} else {
				$live[ $i ] = $c;
			}
		}
		// A place that died twice in a way it can cause itself (killed there,
		// out of memory, out of time) is to blame, whatever else the record
		// says: a page that hangs, or that needs more than PHP allows. A
		// step only when one of the two was in a lean run, which stops in
		// time: the same step at the same moment in two full runs can be
		// the host's time limit.
		$tally  = array();
		$leant  = array();
		$killed = array();
		foreach ( $live as $c ) {
			if ( self::costly( $c ) ) {
				$p           = self::place( $c );
				$tally[ $p ] = ( $tally[ $p ] ?? 0 ) + 1;
				if ( ! empty( $c['lean'] ) ) {
					$leant[ $p ] = true;
				}
				if ( 'killed' === ( $c['kind'] ?? '' ) ) {
					$killed[ $p ] = true;
				}
			}
		}
		// A page killed there twice hangs. Out of memory or time twice at the
		// same page is that page's own only when a lean run, smaller and
		// stopping in time, met it there too: two full runs that ran out at
		// the same spot are the run's size, as at the first page a step works
		// on after loading the site (2.18.0).
		$repeat = array();
		foreach ( $tally as $p => $n ) {
			if ( $n > 1 && ( isset( $leant[ $p ] ) || ( 0 !== strpos( (string) $p, 's:' ) && isset( $killed[ $p ] ) ) ) ) {
				$repeat[ $p ] = true;
			}
		}
		// The same error on most of the pages a part of the run tried for the
		// first time, three or more of at least ten, is that part's code at
		// fault, not the pages (2.18.0): those pages are let go, and the part
		// sits out a day once the step is done. Only pages and fixes no run
		// had failed on before count: those tried again after an error are
		// most of what a later run tries, and say nothing new. The newest run
		// that tried enough pages afresh says most (a plugin fixed since: few
		// fail); otherwise the week's runs together. Each record is judged by
		// what was known when it was made: a later run never turns pages an
		// earlier verdict let go into pages left out. With nothing fresh to
		// go on, the verdict before stands.
		$sig  = static function ( array $c ): string {
			// One place in the code: the kind of error and its file and line
			// (2.18.0); the message's shape for a record made before.
			return ( isset( $c['cls'] ) ? (string) $c['cls'] : self::shape( (string) ( $c['msg'] ?? '' ) ) ) . '|' . (string) ( $c['file'] ?? '' ) . ':' . (int) ( $c['line'] ?? 0 ) . '|' . (string) ( $c['step'] ?? '' );
		};
		$code = array(); // Record => that code at fault.
		$kind = array(); // Error => fresh, tries, newest run with enough tries, verdict.
		foreach ( (array) $d['crashes'] as $i => $c ) {
			if ( ! is_array( $c ) || empty( $c['caught'] ) || ! empty( $c['after'] ) ) {
				continue;
			}
			$k = $sig( $c );
			$r = (array) ( $kind[ $k ] ?? array( 0, 0, null, null ) );
			if ( ! isset( $live[ $i ] ) ) {
				// Its week is over: only its verdict is remembered. Not one you
				// asked to try again: that starts afresh (2.18.0).
				if ( empty( $c['retried'] ) ) {
					$r[3] = isset( $c['code'] ) ? ! empty( $c['code'] ) : $r[3];
				}
				$kind[ $k ] = $r;
				continue;
			}
			if ( ! empty( $c['done'] ) ) {
				$f    = (int) ( $c['fresh'] ?? 0 );
				$t    = (int) ( $c['tries'] ?? 0 );
				$r[0] = $r[0] + $f;
				$r[1] = $r[1] + $t;
				$r[2] = $t >= self::CODE_TRIES ? array( $f, $t ) : $r[2];
			}
			list( $fresh, $tries ) = is_array( $r[2] ) ? $r[2] : array( $r[0], $r[1] );
			$r[3]                  = $fresh > 0 || $tries > 0 ? ( $fresh >= 3 && $tries >= self::CODE_TRIES && $fresh >= 0.5 * $tries ) : ! empty( $r[3] );
			$code[ $i ]            = $r[3];
			$kind[ $k ]            = $r;
		}
		// A record of a step its run never finished (the run was stopped) said
		// too little when it was made: once a finished one blames that code,
		// its pages are let go too (2.18.0).
		foreach ( $code as $i => $is ) {
			if ( ! $is && empty( $d['crashes'][ $i ]['done'] ) && ! empty( $kind[ $sig( (array) $d['crashes'][ $i ] ) ][3] ) ) {
				$code[ $i ] = true;
			}
		}
		$verdict = array();
		$why     = array();
		$secs    = array();
		$part    = array();
		$for     = array();
		$seen    = array();
		foreach ( $live as $i => $c ) {
			$place = self::place( $c );
			$own   = 0 !== strpos( $place, 's:' );
			$msg   = (string) ( $c['msg'] ?? '' );
			$took  = (array) ( $c['took'] ?? array( 0, 0 ) );
			$v     = 'hold';
			if ( ! empty( $c['after'] ) ) {
				$v = ''; // After the change was saved: nothing to leave out (2.18.0).
			} elseif ( ! empty( $c['caught'] ) ? ! empty( $code[ $i ] ) : 'fatal' === ( $c['kind'] ?? '' ) && ! empty( $kind[ $sig( $c ) ][3] ) ) {
				// That code at fault: as judged when this record was made, or,
				// for an error the run died of, as judged now.
				$v = 'code';
			} elseif ( isset( $repeat[ $place ] ) ) {
				$v = 'hold';
			} elseif ( self::out_of_memory( $msg ) ) {
				// The page (or fix) only when it took at least half the limit
				// by itself; otherwise the run as a whole grew too big.
				$limit = 1048576 * (int) ( $c['limit'] ?? 0 );
				if ( ! ( $own && $limit > 0 && (float) ( $took[1] ?? 0 ) >= 0.5 * $limit ) ) {
					$v         = 'lean';
					$why[ $i ] = 'memory';
				}
			} elseif ( self::out_of_time( $msg ) ) {
				$max = (int) ( $c['max'] ?? 0 );
				if ( ! ( $own && $max > 0 && (float) ( $took[0] ?? 0 ) >= 0.5 * $max ) ) {
					$v          = 'lean';
					$why[ $i ]  = 'time';
					$secs[ $i ] = (float) $max;
				}
			} elseif ( 'killed' === ( $c['kind'] ?? '' ) ) {
				if ( empty( $c['exact'] ) ) {
					$v = ''; // Not known exactly where: the next time it will be.
				} else {
					// Killed at about the same moment into the request as before,
					// somewhere else: the host's time limit. Unless runs here
					// have gone on well past that moment this week: then the
					// two places hang (one did not leave out the other, it took
					// its turn). Three places at the same moment are a limit
					// whatever came before (the host may have lowered it).
					$pair = self::pairs( $c, $seen, $repeat );
					$el   = (int) ( $c['el'] ?? 0 );
					$ran  = (array) ( $d['long'][ (string) ( $c['sapi'] ?? '' ) ] ?? array() );
					$past = (int) ( $ran['t'] ?? 0 ) > $week && (float) ( $ran['secs'] ?? 0 ) >= $el + max( 5, 0.25 * $el );
					if ( count( $pair ) > 1 || ( 1 === count( $pair ) && ! $past ) ) {
						$v         = 'lean';
						$why[ $i ] = 'time';
						$min       = (float) $el;
						foreach ( $pair as $j ) {
							$min = min( $min, (float) ( $live[ $j ]['el'] ?? $min ) );
							if ( in_array( $verdict[ $j ] ?? '', array( 'page', 'fix', 'step' ), true ) ) {
								$verdict[ $j ] = 'freed';
							}
						}
						$secs[ $i ] = $min;
					}
				}
			}
			if ( 'hold' === $v ) {
				if ( 0 === strpos( $place, 'p:' ) ) {
					$v = 'page';
				} elseif ( 0 === strpos( $place, 'f:' ) ) {
					$v = 'fix';
				} else {
					// Nothing on a page or fix to blame: the part of the run it
					// was in (a step always has a note of its own, so a kill
					// names it too). Failed before means failed there with
					// nothing else to blame: never a page or fix left out, nor
					// the run as a whole (2.18.0).
					$step  = (string) ( $c['step'] ?? '' );
					$again = 0;
					foreach ( $seen as $j => $o ) {
						if ( (string) ( $o['step'] ?? '' ) === $step && empty( $o['after'] ) && in_array( (string) ( $verdict[ $j ] ?? '' ), array( '', 'step' ), true ) ) {
							++$again;
						}
					}
					if ( in_array( $step, self::SKIPPABLE, true ) ) {
						$v          = 'step';
						$part[ $i ] = $step;
						$for[ $i ]  = $again > 0 ? 7 : 1;
					} elseif ( isset( self::SKIP_ON_SECOND[ $step ] ) && $again > 0 ) {
						$v          = 'step';
						$part[ $i ] = self::SKIP_ON_SECOND[ $step ];
						$for[ $i ]  = $again > 1 ? 7 : 1;
					} else {
						$v = '';
					}
				}
			}
			$verdict[ $i ] = $v;
			$seen[ $i ]    = $c;
		}
		$pages = array();
		$fixes = array();
		$skip  = array();
		$lean  = array();
		foreach ( $live as $i => $c ) {
			$v = $verdict[ $i ];
			$t = (int) $c['t'];
			unset( $d['crashes'][ $i ]['part'] );
			$d['crashes'][ $i ]['held'] = $v;
			if ( ! empty( $c['caught'] ) ) {
				$d['crashes'][ $i ]['code'] = 'code' === $v ? 1 : 0;
			}
			if ( 'page' === $v || 'fix' === $v ) {
				// Every page and fix the error came up on (one record for an
				// error caught on many). One the run worked around only once it
				// came up there runs in a row: until then it is tried again at
				// the next run (2.18.0).
				$out = 0;
				foreach ( self::places( $c ) as $p ) {
					if ( ! empty( $c['caught'] ) && (int) ( $d['strikes'][ (string) ( $c['step'] ?? '' ) . '|' . $p ][0] ?? 0 ) < self::STRIKES ) {
						continue;
					}
					++$out;
					if ( 0 === strpos( $p, 'p:' ) ) {
						$pages[ (int) substr( $p, 2 ) ] = max( (int) ( $pages[ (int) substr( $p, 2 ) ] ?? 0 ), $t + 7 * DAY_IN_SECONDS );
					} elseif ( 0 === strpos( $p, 'f:' ) ) {
						$fixes[ (string) substr( $p, 2 ) ] = max( (int) ( $fixes[ (string) substr( $p, 2 ) ] ?? 0 ), $t + 7 * DAY_IN_SECONDS );
					}
				}
				if ( ! empty( $c['caught'] ) ) {
					$d['crashes'][ $i ]['out'] = $out;
					if ( 0 === $out ) {
						$d['crashes'][ $i ]['held'] = 'again';
					}
				}
			} elseif ( 'step' === $v ) {
				$d['crashes'][ $i ]['part'] = $part[ $i ];
				$skip[ $part[ $i ] ]        = max( (int) ( $skip[ $part[ $i ] ] ?? 0 ), $t + $for[ $i ] * DAY_IN_SECONDS );
			} elseif ( 'code' === $v ) {
				// That part sits out a day from the last time, where it can:
				// once the step that met it is done, never part-way through it
				// (the rest of its pages still get their turn).
				$step = (string) ( $c['step'] ?? '' );
				$to   = self::SKIP_ON_SECOND[ $step ] ?? ( in_array( $step, self::SKIPPABLE, true ) ? $step : '' );
				if ( '' !== $to ) {
					$d['crashes'][ $i ]['part'] = $to;
					if ( empty( $c['caught'] ) || ! empty( $c['done'] ) ) {
						$skip[ $to ] = max( (int) ( $skip[ $to ] ?? 0 ), $t + DAY_IN_SECONDS );
					}
				}
			} elseif ( 'lean' === $v ) {
				// Smaller runs that stop in time, for a week from the last time,
				// where it happened: a web request's limits are not the command
				// line's (2.18.0).
				$k                   = '' !== (string) ( $c['sapi'] ?? '' ) ? (string) $c['sapi'] : self::sapi();
				$lean[ $k ]          = (array) ( $lean[ $k ] ?? array() );
				$lean[ $k ]['until'] = max( (int) ( $lean[ $k ]['until'] ?? 0 ), $t + 7 * DAY_IN_SECONDS );
				$lean[ $k ]['since'] = min( (int) ( $lean[ $k ]['since'] ?? $t ), $t );
				if ( 'time' === ( $why[ $i ] ?? '' ) ) {
					$lean[ $k ]['why'] = 'time';
					if ( (float) ( $secs[ $i ] ?? 0 ) > 0 ) {
						$lean[ $k ]['secs'] = (float) ( $lean[ $k ]['secs'] ?? 0 ) > 0 ? min( (float) $lean[ $k ]['secs'], (float) $secs[ $i ] ) : (float) $secs[ $i ];
					}
				} elseif ( empty( $lean[ $k ]['why'] ) ) {
					$lean[ $k ]['why'] = 'memory';
				}
			}
		}
		$current    = static function ( $until ) use ( $now ) {
			return (int) $until > $now;
		};
		$d['pages'] = array_filter( $pages, $current );
		$d['fixes'] = array_filter( $fixes, $current );
		$d['skip']  = array_filter( $skip, $current );
		$d['lean']  = array();
		foreach ( $lean as $k => $l ) {
			if ( (int) ( $l['until'] ?? 0 ) > $now ) {
				$d['lean'][ $k ] = $l + array(
					'secs' => 0.0,
					'why'  => 'memory',
				);
			}
		}
		// After a kill every page is noted for a week in the loop it was in
		// (both loops when it was elsewhere), so the next one names its page
		// exactly. Kills the owner asked to try again count; slow runs that
		// were never killed do not.
		$exact = array();
		foreach ( (array) $d['crashes'] as $c ) {
			if ( ! is_array( $c ) || 'killed' !== ( $c['kind'] ?? '' ) || (int) ( $c['t'] ?? 0 ) <= $week ) {
				continue;
			}
			$loops = in_array( (string) ( $c['step'] ?? '' ), self::LOOPS, true ) ? array( (string) $c['step'] ) : self::LOOPS;
			foreach ( $loops as $l ) {
				$exact[ $l ] = max( (int) ( $exact[ $l ] ?? 0 ), (int) $c['t'] + 7 * DAY_IN_SECONDS );
			}
		}
		$d['exact'] = $exact;
	}

	/**
	 * Earlier kills that, with this one, look like the host's time limit:
	 * known exactly, in the same kind of request, at about the same moment
	 * into it (at least five seconds), somewhere else — or at the same step
	 * in two full runs (a step has no page to leave out, so the limit can
	 * land on it each time) — and not at a place known to be to blame.
	 *
	 * @param array $c      Crash.
	 * @param array $seen   Earlier crashes, by index.
	 * @param array $repeat Places to blame.
	 * @return int[] Their indexes.
	 */
	private static function pairs( array $c, array $seen, array $repeat ): array {
		$el = (int) ( $c['el'] ?? 0 );
		if ( $el < 5 ) {
			return array();
		}
		$place = self::place( $c );
		$out   = array();
		foreach ( $seen as $j => $o ) {
			$oel = (int) ( $o['el'] ?? 0 );
			$op  = self::place( $o );
			if ( 'killed' !== ( $o['kind'] ?? '' ) || empty( $o['exact'] ) || $oel < 5 || isset( $repeat[ $op ] ) || (string) ( $o['sapi'] ?? '' ) !== (string) ( $c['sapi'] ?? '' ) ) {
				continue;
			}
			if ( abs( $el - $oel ) > max( 5, 0.25 * max( $el, $oel ) ) ) {
				continue;
			}
			if ( $op === $place && ( 0 !== strpos( $place, 's:' ) || ! empty( $o['lean'] ) || ! empty( $c['lean'] ) ) ) {
				continue;
			}
			$out[] = (int) $j;
		}
		return $out;
	}

	/**
	 * May the run do this step now? Not one that keeps failing, nor, in a
	 * lean run, one that needs the most memory or time.
	 *
	 * @param string $step Step.
	 * @return bool
	 */
	public static function allowed( string $step ): bool {
		if ( self::$lost || ( null !== self::$lean && in_array( $step, self::HEAVY, true ) ) ) {
			return false;
		}
		// A part that needs much memory, with almost none of it left (other
		// plugins hold nearly all of it): left out of this run, which counts
		// as cut short for memory, rather than started to run out (2.18.0).
		if ( self::$active && in_array( $step, self::HEAVY, true ) ) {
			$limit = self::memory_limit();
			if ( $limit > 0 && memory_get_usage( true ) + max( 8 * 1048576, 0.05 * $limit ) > 0.95 * $limit ) {
				if ( ! self::$short ) {
					self::$short = array( $step, (int) round( memory_get_usage() / 1048576 ), (int) round( $limit / 1048576 ), (int) round( self::$mem0 / 1048576 ) );
				}
				return false;
			}
		}
		$until = (int) ( self::data()['skip'][ $step ] ?? 0 );
		return $until <= time();
	}

	/**
	 * Is a part of the run sitting out for now, after errors (2.18.0)?
	 *
	 * @param string $step Part.
	 * @return bool
	 */
	public static function sitting_out( string $step ): bool {
		return (int) ( self::data()['skip'][ $step ] ?? 0 ) > time();
	}

	/**
	 * Is this a lean run?
	 *
	 * @return bool
	 */
	public static function lean(): bool {
		return null !== self::$lean;
	}

	/**
	 * Seconds a part of the run may take: as asked, or in a lean run its
	 * share of what the host allows a request (half of it with no known
	 * limit).
	 *
	 * @param float $secs  Seconds asked for.
	 * @param float $share Share of a lean run's time.
	 * @return float
	 */
	public static function budget( float $secs, float $share = 0.3 ): float {
		if ( null === self::$lean ) {
			return $secs;
		}
		if ( self::$lean > 0 ) {
			return max( 0.5, min( $secs, $share * max( 0.0, self::$lean - microtime( true ) ) ) );
		}
		return max( 0.5, $secs / 2 );
	}

	/**
	 * Should the run stop where it is (and go on next time)? It lost its
	 * place, a lean run is out of time, or memory is nearly gone.
	 *
	 * @return bool
	 */
	public static function over(): bool {
		if ( self::$lost || ( null !== self::$lean && self::$lean > 0 && microtime( true ) > self::$lean ) ) {
			return true;
		}
		$limit = self::memory_limit();
		if ( $limit <= 0 || ! self::tight( $limit ) ) {
			return false;
		}
		// Close to the limit: PHP may be keeping memory it no longer uses for
		// later. Hand it back, then look again.
		if ( function_exists( 'gc_mem_caches' ) ) {
			gc_mem_caches();
		}
		if ( ! self::tight( $limit ) ) {
			return false;
		}
		if ( ! self::$short ) {
			self::$short = array( self::$step, (int) round( memory_get_usage() / 1048576 ), (int) round( $limit / 1048576 ), (int) round( self::$mem0 / 1048576 ) );
		}
		return true;
	}

	/**
	 * Is there no room for even one page more (2.18.0)? What the run holds
	 * already (thinking loads every page first) leaves less than 8 MB, or 5%
	 * of the limit, under 95% of it. Then a loop does not start: its first
	 * page would run out of memory, and the run would die there every time.
	 * It counts as a run cut short for memory.
	 *
	 * @since 2.18.0
	 * @return bool
	 */
	public static function no_room(): bool {
		$limit = self::memory_limit();
		if ( ! self::$active || $limit <= 0 ) {
			return false;
		}
		$room = static function () use ( $limit ): bool {
			return memory_get_usage( true ) + max( 8 * 1048576, 0.05 * $limit ) <= 0.95 * $limit;
		};
		if ( $room() ) {
			return false;
		}
		if ( function_exists( 'gc_mem_caches' ) ) {
			gc_mem_caches();
		}
		if ( $room() ) {
			return false;
		}
		if ( ! self::$short ) {
			self::$short = array( self::$step, (int) round( memory_get_usage() / 1048576 ), (int) round( $limit / 1048576 ), (int) round( self::$mem0 / 1048576 ) );
		}
		return true;
	}

	/**
	 * Is there room to load the whole site for thinking (2.19.0)? Thinking
	 * holds every learned page at once, about SITE_FACTOR times what their
	 * fingerprints take in the database. Where that, with the margin
	 * no_room() keeps, would pass 95% of PHP's limit, thinking is left out
	 * of this run, which counts as cut short for memory, rather than started
	 * to run out. Outside a Brain run, or with no limit, there is room.
	 *
	 * @param int $bytes What the fingerprints take in the database.
	 * @return bool
	 */
	public static function room_for_site( int $bytes ): bool {
		$limit = self::memory_limit();
		if ( ! self::$active || $limit <= 0 || $bytes <= 0 ) {
			return true;
		}
		$need = self::SITE_FACTOR * $bytes + max( 8 * 1048576, 0.05 * $limit );
		$room = static function () use ( $limit, $need ): bool {
			return memory_get_usage( true ) + $need <= 0.95 * $limit;
		};
		if ( $room() ) {
			return true;
		}
		if ( function_exists( 'gc_mem_caches' ) ) {
			gc_mem_caches();
		}
		if ( $room() ) {
			return true;
		}
		if ( ! self::$short ) {
			self::$short = array( 'think', (int) round( memory_get_usage() / 1048576 ), (int) round( $limit / 1048576 ), (int) round( self::$mem0 / 1048576 ) );
		}
		return false;
	}

	/**
	 * Is memory nearly gone? What PHP's values really take (not what it
	 * keeps for later) against 85% of the limit, 70% in a lean run. Where
	 * other plugins already use more than that before the run starts, the
	 * run may use half of what is left (a third in a lean run). And never
	 * past 95% of the limit, counting what PHP keeps.
	 *
	 * @param int $limit PHP's memory limit, bytes.
	 * @return bool
	 */
	private static function tight( int $limit ): bool {
		$lean = null !== self::$lean;
		$cap  = max( ( $lean ? 0.7 : 0.85 ) * $limit, self::$mem0 + ( $lean ? 0.35 : 0.5 ) * max( 0, $limit - self::$mem0 ) );
		return memory_get_usage() >= $cap || memory_get_usage( true ) >= 0.95 * $limit;
	}

	/**
	 * Has a lean run enough of its time left to save what it learned from a
	 * whole pass? Counted in seconds left, not in the share of the request
	 * gone: a run whose turn came late (other scheduled tasks ran first in
	 * the same request) still saves a pass when there is time for it, before
	 * the host's limit if not before its own stop (2.18.0).
	 *
	 * @param float $need Seconds saving takes (as long as last time, and a
	 *                    half again).
	 * @return bool
	 */
	public static function early( float $need = 2.0 ): bool {
		if ( null === self::$lean || self::$lean <= 0 ) {
			return true;
		}
		$now = microtime( true );
		if ( self::$lean - $now >= max( 1.0, $need ) ) {
			return true;
		}
		// A lean run stops at three quarters of the host's time limit, and
		// keeps the last quarter to be safe. A pass already read is saved in
		// it when saving fits with two seconds to spare (a tenth of the limit
		// on a long one): otherwise a site whose Brain always gets its turn
		// late in its request would never save one (2.18.0).
		$end = self::$rt + ( self::$lean - self::$rt ) / 0.75;
		return $end - $now >= $need + max( 2.0, 0.1 * ( $end - self::$rt ) );
	}

	/**
	 * A lean run read the whole site but had no time left to save it: its
	 * turn came late in its request (2.18.0). Counted, so the screen can say
	 * why reading takes longer, and forgotten once a pass is saved.
	 *
	 * @param bool $saved A pass was saved (true), or could not be (false).
	 * @return void
	 */
	public static function pass_end( bool $saved ): void {
		if ( ! self::$active ) {
			return;
		}
		$d               = self::data( true );
		self::$late_turn = false; // Counted here, once a run.
		if ( $saved && ! $d['late'] ) {
			return;
		}
		$d['late'] = $saved ? array() : array(
			'n' => (int) ( $d['late']['n'] ?? 0 ) + 1,
			't' => time(),
		);
		self::save( $d );
	}

	/**
	 * Memory this run started with, against which its share is counted.
	 *
	 * @return int Bytes.
	 */
	public static function base(): int {
		return self::$mem0;
	}

	/**
	 * Count this run's share of memory from what is in use now (2.18.0): a
	 * step that must load every page before it starts (thinking about the
	 * whole site) gets its share of what is left after that, never none. PHP's
	 * own limit, less a twentieth, still holds.
	 *
	 * @return void
	 */
	public static function rebase(): void {
		self::$mem0 = max( self::$mem0, memory_get_usage() );
	}

	/**
	 * Count from what the run started with again, after such a step.
	 *
	 * @param int $base Bytes, from base().
	 * @return void
	 */
	public static function restore_base( int $base ): void {
		self::$mem0 = $base;
	}

	/**
	 * Is this page sitting out after a run died on it?
	 *
	 * @param int $page Page.
	 * @return bool
	 */
	public static function left_out( int $page ): bool {
		return (int) ( self::data()['pages'][ $page ] ?? 0 ) > time();
	}

	/**
	 * Is this fix waiting after a run died applying it?
	 *
	 * @param string $fix Fix ID.
	 * @return bool
	 */
	public static function fix_held( string $fix ): bool {
		return (int) ( self::data()['fixes'][ $fix ] ?? 0 ) > time();
	}

	/**
	 * Let everything left out try again now: the pages, the fixes, the
	 * parts skipped and lean runs (you asked, or the Brain starts afresh).
	 * What happened stays on record.
	 *
	 * @return void
	 */
	public static function release(): void {
		$d = self::data( true );
		foreach ( $d['crashes'] as $i => $c ) {
			if ( is_array( $c ) ) {
				$d['crashes'][ $i ]['retried'] = 1;
			}
		}
		$d['strikes'] = array(); // Every page starts its count afresh (2.18.0).
		self::decide( $d );
		self::save( $d );
	}

	/**
	 * Hours the Brain's scheduled run is late: WordPress's scheduled tasks
	 * are not running. 0 when on time.
	 *
	 * @return int
	 */
	public static function cron_late(): int {
		$next = wp_next_scheduled( DFSEO_Brain::CRON );
		if ( ! $next ) {
			return 0;
		}
		$late = time() - (int) $next;
		return $late > 2 * HOUR_IN_SECONDS ? (int) floor( $late / HOUR_IN_SECONDS ) : 0;
	}

	/**
	 * Is the scheduled run more than an hour late, with no run going?
	 *
	 * @return bool
	 */
	private static function overdue(): bool {
		$next = wp_next_scheduled( DFSEO_Brain::CRON );
		return $next && (int) $next <= time() - HOUR_IN_SECONDS && ! get_transient( DFSEO_Brain::LOCK );
	}

	/**
	 * Someone who manages the site opened wp-admin while the scheduled run is
	 * more than an hour late: once their page has loaded, their browser asks
	 * for a short Brain run in a request of its own, so they never wait for
	 * it, and a run that breaks there is recorded like any other. Once every
	 * fifteen minutes at most, counted from when a page really asked.
	 *
	 * @return void
	 */
	public static function maybe_fallback(): void {
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! self::overdue() || get_transient( 'dfseo_brain_fallback' ) ) {
			return;
		}
		add_action( 'admin_print_footer_scripts', array( __CLASS__, 'fallback_script' ), 99 );
	}

	/**
	 * The one line that asks for the short run, after the page has loaded.
	 *
	 * @return void
	 */
	public static function fallback_script(): void {
		if ( get_transient( 'dfseo_brain_fallback' ) ) {
			return;
		}
		set_transient( 'dfseo_brain_fallback', 1, 15 * MINUTE_IN_SECONDS );
		$url  = admin_url( 'admin-ajax.php' );
		$body = 'action=dfseo_brain_fallback&_ajax_nonce=' . rawurlencode( wp_create_nonce( 'dfseo_brain_fallback' ) );
		wp_print_inline_script_tag(
			'(function(){try{var go=function(){fetch(' . wp_json_encode( $url ) . ',{method:"POST",credentials:"same-origin",keepalive:true,headers:{"Content-Type":"application/x-www-form-urlencoded"},body:' . wp_json_encode( $body ) . '}).catch(function(){});};if(document.readyState==="complete"){go();}else{window.addEventListener("load",go);}}catch(e){}})();',
			array( 'id' => 'dfseo-brain-fallback' )
		);
	}

	/**
	 * The short run the browser asked for: a normal request, so an error in
	 * it is caught and recorded like any other run's. It goes on if the
	 * person leaves the page.
	 *
	 * @return void
	 */
	public static function fallback_run(): void {
		check_ajax_referer( 'dfseo_brain_fallback' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( ! self::overdue() ) {
			wp_send_json_success( array( 'ran' => false ) );
		}
		ignore_user_abort( true );
		$before = (int) ( DFSEO_Brain::state()['cycles'] ?? 0 );
		$p      = DFSEO_Brain::instance()->cycle( 'fallback', 10.0 );
		$ran    = (int) ( DFSEO_Brain::state()['cycles'] ?? 0 ) > $before;
		if ( $ran ) {
			$d             = self::data( true );
			$d['fallback'] = time();
			self::save( $d );
		}
		wp_send_json_success(
			array(
				'ran'      => $ran,
				'complete' => ! empty( $p['complete'] ),
			)
		);
	}

	/**
	 * What to tell you, for the SEO Brain screen and its alerts.
	 *
	 * @param bool $email For the weekly email: only a crash that is still
	 *                    news (runs since have not gone through three times).
	 * @return array[] Alerts.
	 */
	public static function alerts( bool $email = false ): array {
		$out  = array();
		$d    = self::data();
		$c    = $d['crashes'] ? (array) end( $d['crashes'] ) : array();
		$now  = self::snapshot();
		$held = $now['skipping'] || $now['left_out'] || $now['fixes_held'] || $now['lean'];
		// The record behind what is in force now goes before a newer one about
		// less (2.18.0): a part of the run sitting out, then lean runs.
		$week = time() - 7 * DAY_IN_SECONDS;
		foreach ( array( 'skip', 'lean' ) as $want ) {
			if ( ( 'skip' === $want && ! $now['skipping'] ) || ( 'lean' === $want && '' === $now['lean'] ) ) {
				continue;
			}
			foreach ( array_reverse( (array) $d['crashes'] ) as $x ) {
				if ( ! is_array( $x ) || (int) ( $x['t'] ?? 0 ) <= $week ) {
					continue;
				}
				$h = (string) ( $x['held'] ?? '' );
				if ( 'skip' === $want ? in_array( $h, array( 'code', 'step' ), true ) && in_array( (string) ( $x['part'] ?? '' ), $now['skipping'], true ) : 'lean' === $h ) {
					$c = $x;
					break 2;
				}
			}
		}
		// Shown for a week, until three runs in a row finish, or (on the
		// screen) as long as something is still left out because of it.
		if ( $c && (int) $c['t'] > time() - 7 * DAY_IN_SECONDS && ( (int) $d['ok_runs'] < 3 || ( $held && ! $email ) ) ) {
			// A page only where the run left that page (or a fix on it) out:
			// never one that was not to blame.
			$pid = in_array( (string) ( $c['held'] ?? '' ), array( 'page', 'fix', 'again' ), true ) ? (int) $c['page'] : 0;
			if ( $pid > 0 && ! get_post( $pid ) ) {
				// An error on many pages: the first of them that is still there.
				$pid = 0;
				foreach ( array_slice( (array) ( $c['pages'] ?? array() ), 0, 20 ) as $p ) {
					if ( get_post( (int) $p ) ) {
						$pid = (int) $p;
						break;
					}
				}
			}
			$page  = $pid > 0 ? html_entity_decode( wp_strip_all_tags( get_the_title( $pid ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
			$where = self::step_name( (string) $c['step'], $page );
			// One error caught on many pages or fixes is one record (2.18.0):
			// every place it came up on, past the ones written down, but not a
			// page deleted since.
			$places = self::places( $c );
			$more   = max( count( $places ), ! empty( $c['caught'] ) ? (int) ( $c['count'] ?? 0 ) : 0 ) - 1;
			if ( empty( $c['fixes'] ) && count( $places ) > 1 && count( $places ) <= 300 ) {
				$ids = array();
				foreach ( $places as $p ) {
					if ( 0 === strpos( $p, 'p:' ) ) {
						$ids[] = (int) substr( $p, 2 );
					}
				}
				_prime_post_caches( $ids, false, false );
				foreach ( $ids as $p ) {
					$more -= get_post( $p ) ? 0 : 1;
				}
			}
			if ( $more > 0 && '' !== $page ) {
				$where .= ' ' . ( ! empty( $c['fixes'] )
					/* translators: %d: number of other fixes. */
					? sprintf( _n( 'and %d other fix', 'and %d other fixes', $more, 'dadsfam-seo' ), $more )
					/* translators: %d: number of other pages. */
					: sprintf( _n( 'and %d other page', 'and %d other pages', $more, 'dadsfam-seo' ), $more ) );
			}
			if ( 'fatal' === $c['kind'] && ! empty( $c['caught'] ) ) {
				/* translators: 1: the error PHP gave, 2: file and line. */
				$what = sprintf( __( 'PHP gave this error: "%1$s" (%2$s).', 'dadsfam-seo' ), (string) $c['msg'], (string) $c['file'] . ( (int) $c['line'] ? ':' . (int) $c['line'] : '' ) );
			} elseif ( 'fatal' === $c['kind'] ) {
				/* translators: 1: the error PHP gave, 2: file and line. */
				$what = sprintf( __( 'PHP stopped it with this error: "%1$s" (%2$s).', 'dadsfam-seo' ), (string) $c['msg'], (string) $c['file'] . ( (int) $c['line'] ? ':' . (int) $c['line'] : '' ) );
			} elseif ( 'killed' === $c['kind'] ) {
				$what = __( 'The run was stopped from outside PHP, usually by the host for using too much time or memory.', 'dadsfam-seo' );
			} elseif ( 'slow' === $c['kind'] ) {
				$what = __( 'One part of the run went quiet for over five minutes, so the next run started without it; the slow one then stopped by itself.', 'dadsfam-seo' );
			} else {
				$what = __( 'The run ended without finishing, and PHP gave no error: a plugin may have stopped the page, or the host ended it.', 'dadsfam-seo' );
			}
			$limit = (int) ( $c['limit'] ?? 0 );
			if ( self::out_of_memory( (string) $c['msg'] ) ) {
				$what .= ' ' . ( $limit > 0 && $limit < 256
					? __( 'It ran out of memory: ask your host to raise PHP\'s memory limit (256 MB is usual for WordPress).', 'dadsfam-seo' )
					: __( 'It ran out of memory.', 'dadsfam-seo' ) );
			} elseif ( self::out_of_time( (string) $c['msg'] ) ) {
				$what .= ' ' . __( 'It ran out of time: the host stops PHP after a set number of seconds.', 'dadsfam-seo' );
			}
			$mem = $limit > 0
				/* translators: 1: memory in MB, 2: PHP's memory limit in MB. */
				? sprintf( __( 'Memory in use: %1$d MB of %2$d MB.', 'dadsfam-seo' ), (int) $c['mem'], $limit )
				/* translators: %d: memory in MB. */
				: sprintf( __( 'Memory in use: %d MB.', 'dadsfam-seo' ), (int) $c['mem'] );
			if ( (int) ( $c['tried'] ?? 0 ) > 0 ) {
				/* translators: %d: memory in MB. */
				$mem .= ' ' . sprintf( __( 'It asked for %d MB more at once.', 'dadsfam-seo' ), (int) $c['tried'] );
			}
			$out[] = array(
				'id'     => 'brain_crash',
				'level'  => 'warning',
				'title'  => ! empty( $c['caught'] ) ? __( 'The SEO Brain met an error and worked around it', 'dadsfam-seo' ) : __( 'The SEO Brain stopped part-way through a run', 'dadsfam-seo' ),
				'detail' => trim(
					sprintf(
						/* translators: 1: the step, 2: what happened, 3: memory in use, 4: what the Brain does about it. */
						__( 'It was %1$s. %2$s %3$s %4$s', 'dadsfam-seo' ),
						$where,
						$what,
						$mem,
						self::what_next( $c, $page )
					)
				),
				'action' => '',
				'post'   => $pid,
			);
		}
		// Runs that keep stopping early to stay inside PHP's memory limit (a
		// lean run does that by design, and says so above).
		$s = (array) $d['short'];
		if ( ! $now['lean'] && (int) ( $s['runs'] ?? 0 ) >= 3 && (int) ( $s['t'] ?? 0 ) > time() - 2 * DAY_IN_SECONDS ) {
			$limit = (int) ( $s['limit'] ?? 0 );
			$out[] = array(
				'id'     => 'brain_memory',
				'level'  => 'info',
				'title'  => __( 'The SEO Brain is short of memory', 'dadsfam-seo' ),
				'detail' => sprintf(
					/* translators: 1: number of runs, 2: memory in MB, 3: PHP's memory limit in MB. */
					__( 'Its last %1$d runs stopped early, or left out a part that needs much memory, at %2$d MB of the %3$d MB PHP allows, so they never run out. It still gets through every page, a little at a time.', 'dadsfam-seo' ),
					(int) $s['runs'],
					(int) ( $s['used'] ?? 0 ),
					$limit
				) . ' ' . ( $limit > 0 && $limit < 256
					? __( 'More memory lets it work faster: ask your host to raise PHP\'s memory limit (256 MB is usual for WordPress).', 'dadsfam-seo' )
					: ( (int) ( $s['base'] ?? 0 ) >= 0.5 * $limit
						? __( 'Other plugins already use much of that memory before the Brain starts: more memory would let it work faster.', 'dadsfam-seo' )
						: __( 'Your site is big for the memory PHP has: more memory would let it work faster.', 'dadsfam-seo' ) ) ),
				'action' => '',
			);
		}
		$late = self::cron_late();
		if ( $late >= 3 ) {
			$out[] = array(
				'id'     => 'cron_late',
				'level'  => 'warning',
				/* translators: %d: hours. */
				'title'  => sprintf( _n( 'WordPress\'s scheduled tasks have not run for %d hour', 'WordPress\'s scheduled tasks have not run for %d hours', $late, 'dadsfam-seo' ), $late ),
				'detail' => ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON )
					? __( 'This site switches WordPress\'s own task runner off (DISABLE_WP_CRON), so a cron job on the server has to run wp-cron.php, and it is not running. Until it does, WordPress\'s scheduled tasks do not run at all: backups and other plugins\' tasks too. The SEO Brain runs a short run when you open wp-admin; the rest wait. Ask your host to add a cron job every 15 minutes, or take DISABLE_WP_CRON out of wp-config.php.', 'dadsfam-seo' )
					: __( 'WordPress runs its tasks when a visitor loads a page, and few visits reach WordPress here (a page cache answers most of them, or the site is quiet), or the server stops WordPress from calling itself. Until that changes, the SEO Brain, backups and other plugins\' tasks run late, when someone opens wp-admin. A cron job on the server every 15 minutes fixes it: ask your host.', 'dadsfam-seo' ),
				'action' => '',
			);
		}
		return $out;
	}

	/**
	 * What the Brain does about a crash, in a sentence: only what it really
	 * did.
	 *
	 * @param array  $c    Crash.
	 * @param string $page The page's title, '' for none.
	 * @return string
	 */
	private static function what_next( array $c, string $page ): string {
		$help  = __( 'If you see this again, send this message to DadsFam support.', 'dadsfam-seo' );
		$whose = ! empty( $c['caught'] ) ? ' ' . self::whose( $c ) : '';
		// Every page or fix it came up on, past the ones written down (2.18.0).
		$many = max( count( self::places( $c ) ), ! empty( $c['caught'] ) ? (int) ( $c['count'] ?? 0 ) : 0 );
		if ( ! empty( $c['after'] ) ) {
			return ( $many > 1
				/* translators: %d: number of fixes. */
				? sprintf( _n( '%d change was saved all the same: the error came from code that runs when a value is saved.', 'All %d changes were saved all the same: the error came from code that runs when a value is saved.', $many, 'dadsfam-seo' ), $many )
				: __( 'The change was saved all the same: the error came from code that runs when a value is saved.', 'dadsfam-seo' ) ) . $whose . ' ' . $help;
		}
		// Of them, the ones left out (2.18.0).
		$out = ! empty( $c['caught'] ) && isset( $c['out'] ) ? min( $many, (int) $c['out'] ) : $many;
		switch ( (string) ( $c['held'] ?? '' ) ) {
			case 'again':
				if ( ! empty( $c['fixes'] ) ) {
					return ( $many > 1
						/* translators: %d: number of fixes. */
						? sprintf( _n( 'It carries on with the other fixes and tries that %d fix again at its next run: a fix is left out for a week only once the error comes up on it three runs in a row.', 'It carries on with the other fixes and tries those %d fixes again at its next run: a fix is left out for a week only once the error comes up on it three runs in a row.', $many, 'dadsfam-seo' ), $many )
						: __( 'It carries on with the other fixes and tries that fix again at its next run: a fix is left out for a week only once the error comes up on it three runs in a row.', 'dadsfam-seo' ) ) . $whose . ' ' . $help;
				}
				return ( $many > 1
					/* translators: %d: number of pages. */
					? sprintf( _n( 'It carries on with every other page and tries that %d page again at its next run: a page is left out for a week only once the error comes up on it three runs in a row.', 'It carries on with every other page and tries those %d pages again at its next run: a page is left out for a week only once the error comes up on it three runs in a row.', $many, 'dadsfam-seo' ), $many )
					/* translators: %s: page title. */
					: sprintf( __( 'It carries on with every other page and tries "%s" again at its next run: a page is left out for a week only once the error comes up on it three runs in a row.', 'dadsfam-seo' ), '' !== $page ? $page : __( 'that page', 'dadsfam-seo' ) ) ) . $whose . ' ' . $help;
			case 'page':
				if ( $out < $many ) {
					/* translators: %d: number of pages left out. */
					return sprintf( _n( 'It now leaves %d of them out for a week, where the error came up three runs in a row (no reading, fixes or Autopilot there), tries the others again at its next run, and carries on with every other page.', 'It now leaves %d of them out for a week, where the error came up three runs in a row (no reading, fixes or Autopilot there), tries the others again at its next run, and carries on with every other page.', $out, 'dadsfam-seo' ), $out ) . $whose . ' ' . $help;
				}
				if ( $many > 1 ) {
					/* translators: %d: number of pages. */
					return sprintf( _n( 'It now leaves %d page out for a week (no reading, fixes or Autopilot there) and carries on with every other page.', 'It now leaves those %d pages out for a week (no reading, fixes or Autopilot there) and carries on with every other page.', $many, 'dadsfam-seo' ), $many ) . $whose . ' ' . $help;
				}
				/* translators: %s: page title. */
				return sprintf( __( 'It now leaves "%s" out for a week (no reading, fixes or Autopilot there) and carries on with every other page.', 'dadsfam-seo' ), '' !== $page ? $page : __( 'that page', 'dadsfam-seo' ) ) . $whose . ' ' . $help;
			case 'fix':
				if ( $out < $many ) {
					/* translators: %d: number of fixes left out. */
					return sprintf( _n( 'It now leaves %d of them out for a week, where the error came up three runs in a row, tries the others again at its next run, and carries on with the other fixes.', 'It now leaves %d of them out for a week, where the error came up three runs in a row, tries the others again at its next run, and carries on with the other fixes.', $out, 'dadsfam-seo' ), $out ) . $whose . ' ' . $help;
				}
				if ( $many > 1 ) {
					/* translators: %d: number of fixes. */
					return sprintf( _n( 'It now leaves %d fix out for a week and carries on with the others.', 'It now leaves those %d fixes out for a week and carries on with the others.', $many, 'dadsfam-seo' ), $many ) . $whose . ' ' . $help;
				}
				return __( 'It now leaves that fix out for a week and carries on with the others.', 'dadsfam-seo' ) . $whose . ' ' . $help;
			case 'lean':
				$where = '' !== (string) ( $c['sapi'] ?? '' ) ? (string) $c['sapi'] : self::sapi();
				return ( 'memory' === ( self::data()['lean'][ $where ]['why'] ?? '' )
					? __( 'That is about the run as a whole, not one page: for a week it now runs in smaller steps that stop before memory runs out, leaves out the parts that need the most of it (DadsFam AI\'s map of your site, the link finder, the summing up and the live page check), and still works through every page.', 'dadsfam-seo' )
					: __( 'That is about the run as a whole, not one page: for a week it now runs in smaller steps that stop in time, leaves out the parts that take longest (DadsFam AI\'s map of your site, the link finder, the summing up and the live page check), and still works through every page.', 'dadsfam-seo' ) ) . ' ' . $help;
			case 'step':
				$part = (string) ( $c['part'] ?? $c['step'] );
				$long = (int) ( self::data()['skip'][ $part ] ?? 0 ) > time() + 2 * DAY_IN_SECONDS;
				if ( 'think' === $part ) {
					$text = $long
						? __( 'It failed there before, so it now skips working out new fixes for a week, still applies the ones it has, and tries again after that.', 'dadsfam-seo' )
						: __( 'It failed there before, so it now skips working out new fixes for a day, still applies the ones it has, and tries again after that.', 'dadsfam-seo' );
				} elseif ( 'learn' === $part ) {
					$text = $long
						? __( 'It failed there before, so for a week it reads no pages and works with what it learned before.', 'dadsfam-seo' )
						: __( 'It failed there before, so for a day it reads no pages and works with what it learned before.', 'dadsfam-seo' );
				} else {
					$text = $long
						? __( 'It now skips that part for a week and carries on with everything else.', 'dadsfam-seo' )
						: __( 'It now skips that part for a day (a week if it happens again) and carries on with everything else.', 'dadsfam-seo' );
				}
				return $text . ' ' . $help;
			case 'code':
				$part = (string) ( $c['part'] ?? '' );
				$n    = max( 1, $many );
				$text = ! empty( $c['fixes'] )
					/* translators: %d: number of fixes. */
					? sprintf( _n( 'The same error came up on %d fix, so the fault is in that code, not in your pages.', 'The same error came up on %d fixes, so the fault is in that code, not in your pages.', $n, 'dadsfam-seo' ), $n )
					/* translators: %d: number of pages. */
					: sprintf( _n( 'The same error came up on %d page, so the fault is in that code, not in your pages.', 'The same error came up on %d pages, so the fault is in that code, not in your pages.', $n, 'dadsfam-seo' ), $n );
				// Only a skip that is really in force (a step is skipped once it
				// is done with every page).
				$part = (int) ( self::data()['skip'][ $part ] ?? 0 ) > time() ? $part : '';
				if ( 'think' === $part ) {
					$text .= ' ' . __( 'It skips working out new fixes for a day, still applies the ones it has, and tries again after that.', 'dadsfam-seo' );
				} elseif ( 'learn' === $part ) {
					$text .= ' ' . __( 'For a day it reads no pages and works with what it learned before, then tries again.', 'dadsfam-seo' );
				} elseif ( '' !== $part ) {
					$text .= ' ' . __( 'It skips that part for a day and carries on with everything else.', 'dadsfam-seo' );
				}
				$who = self::whose( $c );
				return $text . ( '' !== $who ? ' ' . $who : '' ) . ' ' . $help;
			case 'freed':
				return __( 'What it left out because of this is back in: the host\'s limit for the whole run was to blame, not that spot.', 'dadsfam-seo' ) . ' ' . $help;
			case 'retried':
				return __( 'You asked it to try everything again, so nothing is left out now.', 'dadsfam-seo' ) . ' ' . $help;
		}
		if ( 'killed' === (string) $c['kind'] ) {
			return __( 'For a week it notes every page it works on, so if it happens again it knows exactly where.', 'dadsfam-seo' ) . ' ' . $help;
		}
		return __( 'It tries again at its next run.', 'dadsfam-seo' ) . ' ' . $help;
	}

	/**
	 * Who can fix an error, in a sentence: the plugin or theme its file
	 * belongs to; for an error in WordPress's own code, the one whose code
	 * WordPress was running (named by the trace, or by the error). Nothing
	 * for DadsFam SEO's own: the line after it says to tell DadsFam.
	 *
	 * @param array $c Crash.
	 * @return string
	 */
	private static function whose( array $c ): string {
		$from = (string) ( $c['from'] ?? '' );
		$file = '' !== $from ? $from : (string) ( $c['file'] ?? '' );
		if ( '' === $file || 0 === strpos( $file, 'wp-content/plugins/dadsfam-seo/' ) || 0 === strpos( $file, 'wp-content/plugins/dadsfam-seo-pro/' ) ) {
			return '';
		}
		if ( 0 === strpos( $file, 'wp-includes/' ) || 0 === strpos( $file, 'wp-admin/' ) || preg_match( '/^wp-[a-z-]+\.php$/', $file ) ) {
			/* translators: %s: file. */
			return sprintf( __( 'The error came up in WordPress\'s own %s while it ran code a plugin or your theme added: whoever made that code can fix it.', 'dadsfam-seo' ), $file );
		}
		/* translators: %s: file. */
		return sprintf( __( 'The error is in %s: the plugin or theme that file belongs to can fix it.', 'dadsfam-seo' ), $file );
	}

	/**
	 * A step, for people.
	 *
	 * @param string $step Step.
	 * @param string $page The page it was on, '' for none.
	 * @return string
	 */
	public static function step_name( string $step, string $page = '' ): string {
		if ( '' !== $page ) {
			$on = array(
				/* translators: %s: page title. */
				'learn' => __( 'reading "%s"', 'dadsfam-seo' ),
				/* translators: %s: page title. */
				'pages' => __( 'working out fixes for "%s"', 'dadsfam-seo' ),
				/* translators: %s: page title. */
				'think' => __( 'working out fixes for "%s"', 'dadsfam-seo' ),
				/* translators: %s: page title. */
				'act'   => __( 'applying a fix to "%s"', 'dadsfam-seo' ),
			);
			if ( isset( $on[ $step ] ) ) {
				return sprintf( $on[ $step ], $page );
			}
		}
		$names = array(
			'start'      => __( 'starting up', 'dadsfam-seo' ),
			'upgrade'    => __( 'finishing an update of DadsFam SEO', 'dadsfam-seo' ),
			'learn'      => __( 'reading your pages', 'dadsfam-seo' ),
			'model'      => __( 'saving what it learned from your pages', 'dadsfam-seo' ),
			'live'       => __( 'checking your pages the way Google loads them', 'dadsfam-seo' ),
			'results'    => __( 'checking how its earlier changes did', 'dadsfam-seo' ),
			'demand'     => __( 'reading what people search for', 'dadsfam-seo' ),
			'review'     => __( 'checking its own earlier changes', 'dadsfam-seo' ),
			'think'      => __( 'working out fixes', 'dadsfam-seo' ),
			'ai'         => __( 'building DadsFam AI\'s map of your site', 'dadsfam-seo' ),
			'pages'      => __( 'working out fixes for a page', 'dadsfam-seo' ),
			'settings'   => __( 'checking site settings', 'dadsfam-seo' ),
			'redirects'  => __( 'matching addresses that no longer exist', 'dadsfam-seo' ),
			'interlinks' => __( 'finding links between your pages', 'dadsfam-seo' ),
			'decay'      => __( 'looking for pages losing visitors', 'dadsfam-seo' ),
			'queue'      => __( 'saving its list of fixes', 'dadsfam-seo' ),
			'insights'   => __( 'summing up what it found', 'dadsfam-seo' ),
			'save'       => __( 'saving what it found', 'dadsfam-seo' ),
			'act'        => __( 'applying fixes on Autopilot', 'dadsfam-seo' ),
			'report'     => __( 'planning the weekly report', 'dadsfam-seo' ),
		);
		return $names[ $step ] ?? $step;
	}

	/**
	 * Health for the Brain's status (screen, WP-CLI, AI assistants).
	 *
	 * @return array
	 */
	public static function snapshot(): array {
		$d       = self::data();
		$current = static function ( $until ) {
			return (int) $until > time();
		};
		// Lean where this request runs first (the screen: web requests), else
		// where it is lean at all.
		$lean = '';
		foreach ( array( self::sapi(), 'cli' === self::sapi() ? 'web' : 'cli' ) as $k ) {
			if ( '' === $lean && (int) ( $d['lean'][ $k ]['until'] ?? 0 ) > time() ) {
				$lean = (string) ( $d['lean'][ $k ]['why'] ?? 'memory' );
			}
		}
		// The last three records, an error caught on many pages counted
		// rather than listed.
		$last = array();
		foreach ( array_reverse( array_slice( (array) $d['crashes'], -3 ) ) as $c ) {
			if ( is_array( $c ) && ( isset( $c['pages'] ) || isset( $c['fixes'] ) ) ) {
				$c['pages'] = count( (array) ( $c['pages'] ?? array() ) );
				$c['fixes'] = count( (array) ( $c['fixes'] ?? array() ) );
			}
			$last[] = $c;
		}
		return array(
			'last_ok'    => (int) $d['last_ok'],
			'crashes'    => $last,
			'skipping'   => array_keys( array_filter( (array) $d['skip'], $current ) ),
			'left_out'   => array_map( 'intval', array_keys( array_filter( (array) $d['pages'], $current ) ) ),
			'fixes_held' => count( array_filter( (array) $d['fixes'], $current ) ),
			'lean'       => $lean,
			'watching'   => (bool) array_filter( (array) $d['exact'], $current ),
			'short'      => (int) ( $d['short']['runs'] ?? 0 ),
			'late'       => (int) ( $d['late']['t'] ?? 0 ) > time() - 2 * DAY_IN_SECONDS ? (int) ( $d['late']['n'] ?? 0 ) : 0,
			'cron_late'  => self::cron_late(),
			'fallback'   => (int) $d['fallback'],
		);
	}

	/**
	 * Forget everything (uninstall, reset).
	 *
	 * @return void
	 */
	public static function reset(): void {
		delete_option( self::OPT );
		delete_option( self::RUN );
		self::$memo = null;
	}
}
