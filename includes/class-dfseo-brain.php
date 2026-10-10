<?php
/**
 * SEO Brain — the self-learning, self-setting, self-fixing part of DadsFam SEO.
 *
 * What it does, in the order it does it:
 *
 *  1. LEARNS. In the background it reads every page, a few dozen at a time,
 *     and builds a model of the site: which phrases each page is about, how
 *     rare each phrase is across the whole site, and how the pages link to
 *     each other (from which it works out which pages matter most).
 *  2. THINKS. From that model it finds what is missing or wrong — no focus
 *     keyword, no meta description, images without alt text, a contact page
 *     without contact-page schema, broken links between your own pages,
 *     pages nothing links to, two pages chasing the same keyword, and site
 *     settings left empty — and prepares a fix for each, with the reason in
 *     plain English.
 *  3. ACTS. In "Ask me first" mode it waits for one tap. In Autopilot it
 *     applies the safe fixes itself. Either way it only ever fills in what is
 *     EMPTY — it never overwrites anything you wrote — and every change goes
 *     into a journal with the value before, so any fix, or all of them, can
 *     be undone.
 *  4. LEARNS FROM YOU. Every fix you apply, dismiss or undo teaches it. Undo
 *     its descriptions a few times and Autopilot stops writing them and asks
 *     instead; turn down a keyword and it never suggests that phrase for that
 *     page again; it even learns whether you like two- or three-word keywords.
 *
 * Everything runs on this server, on this site's own content. Nothing is sent
 * anywhere, and nothing here is locked behind PRO.
 *
 * @package DadsFam_SEO
 * @since   2.12.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The SEO Brain.
 */
class DFSEO_Brain {

	const OPT_SETTINGS = 'dfseo_brain_settings';
	const OPT_MODEL    = 'dfseo_brain_model';
	const OPT_BUILD    = 'dfseo_brain_build';
	const OPT_GRAPH    = 'dfseo_brain_graph';
	const OPT_QUEUE    = 'dfseo_brain_queue';
	const OPT_JOURNAL  = 'dfseo_brain_journal';
	const OPT_FEEDBACK = 'dfseo_brain_feedback';
	const OPT_STATE    = 'dfseo_brain_state';
	const OPT_DIRTY    = 'dfseo_brain_dirty';
	const META         = '_dfseo_brain';
	const CRON         = 'dfseo_brain_cycle';
	const LOCK         = 'dfseo_brain_lock';

	/** Pages read per batch, and seconds a background run may take. */
	const BATCH  = 40;
	const BUDGET = 6.0;

	/**
	 * Seconds a full think may spend writing fixes page by page, at most
	 * (2.17.1). DadsFam AI takes about 25 ms a page, so a site of 1,000
	 * pages would need 25 seconds and could hit PHP's time limit on shared
	 * hosting. Pages it does not reach keep the fixes found for them before,
	 * and go first next time.
	 */
	const THINK_BUDGET = 15.0;

	/** Fix types worked out page by page (the rest are for the whole site). */
	const PAGE_TYPES = array( 'keyword', 'description', 'title', 'alt', 'schema', 'noindex', 'link' );

	/** Caps that keep every stored structure small on any size of site. */
	const MAX_VOCAB   = 20000;
	const MAX_NODES   = 3000;
	const MAX_QUEUE   = 400;
	const MAX_JOURNAL = 800;

	/** Fix types the Brain can apply, and the ones Autopilot may apply alone. */
	const FIX_TYPES  = array( 'keyword', 'description', 'title', 'alt', 'schema', 'setting', 'link', 'redirect', 'interlink', 'noindex' );
	const AUTO_TYPES = array( 'keyword', 'description', 'title', 'alt', 'schema', 'setting', 'redirect', 'interlink', 'noindex' );

	/**
	 * Fix types Autopilot leaves to you until you switch them on (2.17.0):
	 * an SEO title is what people see in Google, so changing it is your call.
	 */
	const AUTO_OFF = array( 'title' );

	/** Minimum confidence before Autopilot applies a fix of each type. */
	const AUTO_CONFIDENCE = array(
		'keyword'     => 0.6,
		'description' => 0.75,
		'alt'         => 0.7,
		'schema'      => 0.8,
		'setting'     => 0.7,
		'redirect'    => 0.9, // Only when every word of the dead address is in one page.
		'interlink'   => 0.9, // The exact keyword, in a related page or three words long.
		'title'       => 0.85,
		'noindex'     => 0.9, // A log-in, account or messages page a plugin put there.
	);

	/**
	 * Singleton.
	 *
	 * @var DFSEO_Brain|null
	 */
	private static $instance = null;

	/**
	 * Lookup cache for internal URL → post ID within one run.
	 *
	 * @var array<string,int>
	 */
	private $url_cache = array();

	/**
	 * Slug → post ID for every published page, loaded once per run.
	 *
	 * @var array<string,int>|null
	 */
	private $slug_index = null;

	/**
	 * Slug → its words, and word → how many slugs have it, with the slug
	 * index (2.17.3).
	 *
	 * @var array{words:array<string,array<string,bool>>,df:array<string,int>}
	 */
	private $slug_stats = array(
		'words' => array(),
		'df'    => array(),
	);

	/**
	 * What a number in an address can count or measure: "24-rolls",
	 * "300-sheets", "reed-diffuser-50ml" (2.17.3).
	 */
	const AMOUNT_UNITS = array( 'ply', 'roll', 'sheet', 'pack', 'packet', 'pk', 'piece', 'pc', 'pce', 'carton', 'pair', 'refill', 'box', 'boxe', 'bag', 'bottle', 'can', 'tin', 'tub', 'jar', 'tablet', 'capsule', 'sachet', 'ml', 'l', 'lt', 'ltr', 'litre', 'liter', 'kg', 'g', 'gram', 'gr', 'mg', 'mm', 'cm', 'm', 'metre', 'meter', 'inch', 'inche', 'oz', 'lb', 'gb', 'tb', 'mb', 'kb', 'w', 'watt', 'v', 'volt', 'mah', 'hz', 'ghz', 'mhz' );

	/**
	 * Words in an address that say how much, what size or how it is packed,
	 * not what the page is about, as slug_words() gives them (2.17.3). The
	 * old address "1-x-2-ply-24-rolls-300-sheets-pack" names only these, and
	 * matched a kitchen towel that has the same four words.
	 */
	const AMOUNT_WORDS = array( 'ply', 'roll', 'sheet', 'pack', 'packet', 'pk', 'piece', 'pc', 'pce', 'pcs', 'bulk', 'carton', 'pair', 'refill', 'variant', 'variation', 'option', 'size', 'mini', 'small', 'medium', 'large', 'xl', 'xxl', 'xxxl', 'xs', 'xxs', 'extra', 'standard', 'regular', 'value', 'mega', 'jumbo', 'single', 'double', 'triple', 'twin', 'per', 'each', 'qty', 'quantity', 'unit', 'count', 'ml', 'lt', 'ltr', 'litre', 'liter', 'kg', 'gram', 'gr', 'mg', 'mm', 'cm', 'metre', 'meter', 'inch', 'inche', 'oz', 'lb', 'gb', 'tb', 'mb', 'kb', 'watt', 'volt', 'mah', 'hz', 'ghz', 'mhz' );

	/**
	 * DadsFam AI's context per page, for one think (2.17.0).
	 *
	 * @var array<int,array>
	 */
	private $ai_pages = array();

	/**
	 * Every page's title as Google shows it, for one think (2.17.0).
	 *
	 * @var array<int,string>|null
	 */
	private $title_index = null;

	/**
	 * The one Brain.
	 *
	 * @return DFSEO_Brain
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks.
	 */
	private function __construct() {
		add_action( self::CRON, array( $this, 'cycle' ) );
		add_action( 'init', array( $this, 'ensure_schedule' ) );
		add_action( 'save_post', array( $this, 'mark_dirty' ), 30, 2 );
		add_action( 'wp_ajax_dfseo_brain', array( $this, 'ajax' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
		if ( class_exists( 'DFSEO_Brain_Report' ) ) {
			DFSEO_Brain_Report::init();
		}
	}

	/**
	 * What each kind of fix is called, for people.
	 *
	 * @return array<string,string>
	 */
	public static function type_labels(): array {
		return array(
			'keyword'        => __( 'Focus keyword', 'dadsfam-seo' ),
			'description'    => __( 'Meta description', 'dadsfam-seo' ),
			'title'          => __( 'SEO title', 'dadsfam-seo' ),
			'alt'            => __( 'Image alt text', 'dadsfam-seo' ),
			'schema'         => __( 'Schema type', 'dadsfam-seo' ),
			'setting'        => __( 'Site setting', 'dadsfam-seo' ),
			'link'           => __( 'Broken link', 'dadsfam-seo' ),
			'redirect'       => __( 'Dead address', 'dadsfam-seo' ),
			'interlink'      => __( 'Internal link', 'dadsfam-seo' ),
			'noindex'        => __( 'Keep out of Google', 'dadsfam-seo' ),
			// Chosen by you from DadsFam AI's suggestions in the editor or the
			// AI assistant (DadsFam SEO Pro).
			'ai_title'       => __( 'SEO title (DadsFam AI)', 'dadsfam-seo' ),
			'ai_description' => __( 'Meta description (DadsFam AI)', 'dadsfam-seo' ),
			'ai_keyword'     => __( 'Focus keyword (DadsFam AI)', 'dadsfam-seo' ),
			'ai_alt'         => __( 'Image alt text (DadsFam AI)', 'dadsfam-seo' ),
		);
	}

	// ─── Settings ──────────────────────────────────────────────────────────

	/**
	 * Settings with defaults. Learning is on everywhere (it only reads);
	 * fixes wait for you ("ask") until you switch Autopilot on — so a site
	 * that updates sees nothing change on its own.
	 *
	 * @return array
	 */
	public static function settings(): array {
		$saved        = get_option( self::OPT_SETTINGS, array() );
		$saved        = is_array( $saved ) ? $saved : array();
		$defaults     = array(
			'learning' => true,
			'mode'     => 'ask',
			'fixes'    => array_merge( array_fill_keys( self::FIX_TYPES, true ), array_fill_keys( self::AUTO_OFF, false ) ),
		);
		$out          = array_merge( $defaults, $saved );
		$out['fixes'] = array_merge( $defaults['fixes'], is_array( $saved['fixes'] ?? null ) ? $saved['fixes'] : array() );
		$out['mode']  = in_array( $out['mode'], array( 'ask', 'autopilot', 'off' ), true ) ? $out['mode'] : 'ask';
		return $out;
	}

	/**
	 * Change settings. Only known keys are accepted.
	 *
	 * @param array $changes learning (bool), mode (ask|autopilot|off), fixes (type => bool).
	 * @return array The settings now in force.
	 */
	public static function update_settings( array $changes ): array {
		$s = self::settings();
		if ( array_key_exists( 'learning', $changes ) ) {
			$s['learning'] = (bool) $changes['learning'];
		}
		if ( isset( $changes['mode'] ) && in_array( $changes['mode'], array( 'ask', 'autopilot', 'off' ), true ) ) {
			$s['mode'] = $changes['mode'];
		}
		if ( isset( $changes['fixes'] ) && is_array( $changes['fixes'] ) ) {
			foreach ( $changes['fixes'] as $type => $on ) {
				if ( in_array( $type, self::FIX_TYPES, true ) ) {
					$s['fixes'][ $type ] = (bool) $on;
				}
			}
		}
		update_option( self::OPT_SETTINGS, $s, false );
		if ( $s['learning'] ) {
			self::instance()->ensure_schedule();
		} else {
			wp_clear_scheduled_hook( self::CRON );
		}
		return $s;
	}

	/**
	 * Post types the Brain reads: the same public types the rest of the
	 * plugin scores (2.13.0), so a type registered "public" but with no pages
	 * anyone can open is no longer learned from or "fixed".
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		$types = DFSEO_Content::scorable_post_types();
		/**
		 * Filter the post types the SEO Brain learns from and fixes.
		 *
		 * @since 2.12.0
		 *
		 * @param string[] $types Post type names.
		 */
		return array_values( array_filter( (array) apply_filters( 'dfseo_brain_post_types', $types ), 'post_type_exists' ) );
	}

	// ─── Scheduling ────────────────────────────────────────────────────────

	/**
	 * Keep the hourly learning run booked while learning is on.
	 */
	public function ensure_schedule(): void {
		$s = self::settings();
		if ( ! $s['learning'] ) {
			return;
		}
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', self::CRON );
		}
	}

	/**
	 * A page was saved: re-read it soon. On Autopilot a new or edited page
	 * is looked after within a couple of minutes, not at the next hourly run.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public function mark_dirty( $post_id, $post ): void {
		if ( ! $post instanceof WP_Post || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( 'publish' !== $post->post_status || ! in_array( $post->post_type, self::post_types(), true ) ) {
			return;
		}
		$s = self::settings();
		if ( ! $s['learning'] ) {
			return;
		}
		$dirty                   = get_option( self::OPT_DIRTY, array() );
		$dirty                   = is_array( $dirty ) ? $dirty : array();
		$dirty[ (int) $post_id ] = time();
		update_option( self::OPT_DIRTY, array_slice( $dirty, -200, null, true ), false );
		if ( ! wp_next_scheduled( self::CRON, array( 'soon' ) ) ) {
			wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, self::CRON, array( 'soon' ) );
		}
	}

	// ─── The cycle: learn → think → act ───────────────────────────────────

	/**
	 * One background run. Reads pages until the time budget is spent; when a
	 * full pass of the site is finished it thinks, then (on Autopilot) acts.
	 *
	 * @param mixed $why    Why it is running ('soon' after a save, or empty).
	 * @param float $budget Seconds allowed.
	 * @return array Progress: learned, total, complete.
	 */
	public function cycle( $why = '', float $budget = self::BUDGET ): array {
		// Sites nobody logs into still get their upgrade steps (score
		// refresh, Brain trust reset): normally they run on the first visit
		// to wp-admin, so also run them from here when the version changed.
		if ( class_exists( 'DFSEO_Core' ) && get_option( 'dfseo_version', '' ) !== DFSEO_VERSION ) {
			DFSEO_Core::instance()->maybe_upgrade();
		}
		$s = self::settings();
		if ( ! $s['learning'] ) {
			return array(
				'learned'  => 0,
				'total'    => 0,
				'complete' => true,
			);
		}
		if ( get_transient( self::LOCK ) ) {
			return $this->progress();
		}
		// Thinking about every page at once needs more memory on a big site
		// than a page view does (about 140 MB for 1,600 pages): ask for what
		// WordPress allows its own heavy work, WP_MAX_MEMORY_LIMIT (2.17.0).
		wp_raise_memory_limit( 'dfseo_brain' );
		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );

		$deadline = microtime( true ) + max( 1.0, $budget );
		// Someone is waiting on "Learn now": use the front page as last read
		// rather than loading it now.
		if ( 'now' === $why ) {
			DFSEO_Content::pause_fetch( true );
		}
		$touched  = $this->learn_dirty( $deadline );
		$complete = $this->learn_batch( $deadline );

		// Read a few sitemap pages the way Google does (2.13.0). Background
		// runs only: a click on "Learn now" should not wait on page loads.
		if ( 'now' !== $why && class_exists( 'DFSEO_Live_Check' ) ) {
			DFSEO_Live_Check::run( max( $deadline, microtime( true ) + 4.0 ) );
		}
		// Judge earlier changes against real search results, and read what
		// people search for (2.14.0). Background runs only, not while paused.
		if ( 'now' !== $why && 'off' !== $s['mode'] && class_exists( 'DFSEO_Brain_Results' ) ) {
			DFSEO_Brain_Results::run( microtime( true ) + 8.0 );
			DFSEO_Brain_Demand::refresh();
			DFSEO_Brain_Demand::refresh_decay();
		}

		if ( $complete ) {
			$this->think();
		} elseif ( $touched ) {
			$this->think( $touched );
		}
		if ( 'autopilot' === $s['mode'] ) {
			$this->act();
		}
		if ( class_exists( 'DFSEO_Brain_Report' ) ) {
			DFSEO_Brain_Report::schedule(); // Back after a deactivation.
		}

		$state               = self::state();
		$state['last_cycle'] = time();
		$state['cycles']     = (int) ( $state['cycles'] ?? 0 ) + 1;
		update_option( self::OPT_STATE, $state, false );

		delete_transient( self::LOCK );
		if ( 'now' === $why ) {
			DFSEO_Content::pause_fetch( false );
		}

		// Mid-pass: come back in a minute rather than wait an hour.
		if ( ! $complete && ! wp_next_scheduled( self::CRON, array( 'continue' ) ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON, array( 'continue' ) );
		}
		return $this->progress();
	}

	/**
	 * How far the current pass has got.
	 *
	 * @return array{learned:int,total:int,complete:bool}
	 */
	public function progress(): array {
		$build = get_option( self::OPT_BUILD, array() );
		$total = $this->count_published();
		if ( ! is_array( $build ) || empty( $build ) ) {
			$model = get_option( self::OPT_MODEL, array() );
			return array(
				'learned'  => is_array( $model ) ? min( $total, (int) ( $model['docs'] ?? 0 ) ) : 0,
				'total'    => $total,
				'complete' => is_array( $model ) && ! empty( $model['built'] ),
			);
		}
		return array(
			'learned'  => min( $total, (int) ( $build['docs'] ?? 0 ) ),
			'total'    => $total,
			'complete' => false,
		);
	}

	/**
	 * Published pages of the learned types.
	 *
	 * @return int
	 */
	private function count_published(): int {
		$n = 0;
		foreach ( self::post_types() as $type ) {
			$c  = wp_count_posts( $type );
			$n += isset( $c->publish ) ? (int) $c->publish : 0;
		}
		return $n;
	}

	/**
	 * Re-read pages saved since the last run.
	 *
	 * @param float $deadline microtime() to stop at.
	 * @return int[] Post IDs re-read.
	 */
	private function learn_dirty( float $deadline ): array {
		$dirty = get_option( self::OPT_DIRTY, array() );
		if ( ! is_array( $dirty ) || ! $dirty ) {
			return array();
		}
		$done = array();
		foreach ( array_keys( $dirty ) as $id ) {
			if ( microtime( true ) > $deadline ) {
				break;
			}
			$this->learn_post( (int) $id );
			unset( $dirty[ $id ] );
			$done[] = (int) $id;
		}
		update_option( self::OPT_DIRTY, $dirty, false );
		return $done;
	}

	/**
	 * Read the next batch of the current pass. A pass walks every published
	 * page once, building fresh phrase statistics as it goes; the finished
	 * statistics replace the old ones in one step, so the model in use is
	 * always a complete one.
	 *
	 * @param float $deadline microtime() to stop at.
	 * @return bool Whether the pass finished.
	 */
	private function learn_batch( float $deadline ): bool {
		global $wpdb;
		$build = get_option( self::OPT_BUILD, array() );
		if ( ! is_array( $build ) || empty( $build ) ) {
			$build = array(
				'cursor'  => 0,
				'docs'    => 0,
				'df'      => array(),
				'started' => time(),
			);
		}
		$types = self::post_types();
		if ( ! $types ) {
			return true;
		}
		while ( microtime( true ) < $deadline ) {
			$in  = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
			$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) AND ID > %d ORDER BY ID ASC LIMIT %d";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- a keyset walk over posts; $in is only %s placeholders, prepared here.
			$ids = $wpdb->get_col( $wpdb->prepare( $sql, array_merge( $types, array( (int) $build['cursor'], self::BATCH ) ) ) );
			if ( ! $ids ) {
				$this->finish_pass( $build );
				return true;
			}
			foreach ( $ids as $id ) {
				if ( microtime( true ) > $deadline ) {
					break;
				}
				$fp = $this->learn_post( (int) $id );
				if ( $fp ) {
					// The page's phrases, plus every single word on it — so how
					// common a word is across the site is known exactly, not
					// guessed from the pages it happened to top.
					foreach ( array_keys( (array) $fp['p'] ) as $phrase ) {
						if ( false !== strpos( (string) $phrase, ' ' ) ) {
							$build['df'][ $phrase ] = ( $build['df'][ $phrase ] ?? 0 ) + 1;
						}
					}
					$post = get_post( (int) $id );
					if ( $post instanceof WP_Post ) {
						foreach ( DFSEO_Brain_Text::unique_words( self::readable_post( $post ) ) as $w ) {
							$build['df'][ $w ] = ( $build['df'][ $w ] ?? 0 ) + 1;
						}
					}
				}
				$build['cursor'] = (int) $id;
				++$build['docs'];
			}
			// Keep the half-built statistics small between runs.
			if ( count( $build['df'] ) > self::MAX_VOCAB * 6 ) {
				$build['df'] = array_filter(
					$build['df'],
					static function ( $n ) {
						return $n > 1;
					}
				);
			}
		}
		update_option( self::OPT_BUILD, $build, false );
		return false;
	}

	/**
	 * A pass is finished: keep the useful statistics and swap them in.
	 *
	 * @param array $build The finished pass.
	 */
	private function finish_pass( array $build ): void {
		$df = array_filter(
			(array) $build['df'],
			static function ( $n ) {
				return $n > 1;
			}
		);
		arsort( $df );
		$df    = array_slice( $df, 0, self::MAX_VOCAB, true );
		$model = get_option( self::OPT_MODEL, array() );
		update_option(
			self::OPT_MODEL,
			array(
				'df'     => $df,
				'docs'   => (int) $build['docs'],
				'built'  => time(),
				'passes' => ( is_array( $model ) ? (int) ( $model['passes'] ?? 0 ) : 0 ) + 1,
				'took'   => time() - (int) ( $build['started'] ?? time() ),
			),
			false
		);
		delete_option( self::OPT_BUILD );
	}

	/**
	 * Read one page: its phrase fingerprint, word count and links.
	 * Unchanged pages are recognised by a hash and not re-read.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null The fingerprint, or null if the page is not one the Brain reads.
	 */
	public function learn_post( int $post_id ): ?array {
		$post = get_post( $post_id );
		// Never a password-protected page (2.13.0): a description or keyword
		// written from its words would publish what the password guards.
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || '' !== (string) $post->post_password || ! in_array( $post->post_type, self::post_types(), true ) ) {
			delete_post_meta( $post_id, self::META );
			return null;
		}
		$read = self::readable_post( $post );
		$hash = md5( $read->post_title . "\n" . $read->post_name . "\n" . $read->post_content . "\n" . $read->post_excerpt . "\n" . 'v5' );
		$old  = get_post_meta( $post_id, self::META, true );
		if ( is_array( $old ) && ( $old['h'] ?? '' ) === $hash && isset( $old['p'] ) ) {
			return $old;
		}
		$fp      = DFSEO_Brain_Text::fingerprint( $read );
		$links   = $this->read_links( (string) $read->post_content, $post_id );
		$fp['h'] = $hash;
		$fp['l'] = $links['to'];
		// Broken links are only ever the ones in the editor: those are the
		// ones the Brain can fix. A theme's own links are the theme's.
		$fp['b'] = $read === $post ? $links['broken'] : $this->read_links( (string) $post->post_content, $post_id )['broken'];
		// A sample of its five-word phrases, so DadsFam AI can tell when two
		// pages say nearly the same thing (2.17.0). From the editor's text: a
		// theme-built front page is the theme's, not the owner's words.
		if ( class_exists( 'DFSEO_AI_Engine' ) ) {
			list( $fp['k'], $fp['n'] ) = DFSEO_AI_Engine::sketch( (string) $post->post_content );
			// And its most used words, so DadsFam AI can tell which pages are
			// about the same thing even when they phrase it differently.
			$fp['v'] = DFSEO_AI_Engine::word_bag( $read );
		}
		$fp['t'] = time();
		update_post_meta( $post_id, self::META, $fp );
		return $fp;
	}

	/**
	 * The page as the Brain should read it.
	 *
	 * A front page laid out by the theme has little or nothing in the
	 * editor, so the Brain learned nothing from the most important page on
	 * the site: no phrases, no links to the pages it features, no keyword or
	 * description ideas. It now reads the live front page instead (2.13.0),
	 * the same way the score does. Every other page is read as stored.
	 *
	 * @param WP_Post $post The page.
	 * @return WP_Post The same post, or a copy holding the live page's text.
	 */
	public static function readable_post( WP_Post $post ): WP_Post {
		if ( DFSEO_Content::front_page_id() !== (int) $post->ID ) {
			return $post;
		}
		if ( str_word_count( wp_strip_all_tags( (string) $post->post_content ) ) >= DFSEO_Content::FRONT_MIN_WORDS ) {
			return $post;
		}
		$html = DFSEO_Content::front_page_html( true );
		if ( '' === $html || str_word_count( wp_strip_all_tags( $html ) ) <= str_word_count( wp_strip_all_tags( (string) $post->post_content ) ) ) {
			return $post;
		}
		$copy               = clone $post;
		$copy->post_content = $html;
		return $copy;
	}

	/**
	 * Links from a page to other pages on this site, and links that lead
	 * nowhere.
	 *
	 * @param string $html    Page content.
	 * @param int    $self_id The page itself (self-links are ignored).
	 * @return array{to:int[],broken:string[]}
	 */
	private function read_links( string $html, int $self_id ): array {
		$to     = array();
		$broken = array();
		if ( ! preg_match_all( '/<a\s[^>]*href\s*=\s*(["\'])(.*?)\1/is', $html, $m ) ) {
			return array(
				'to'     => array(),
				'broken' => array(),
			);
		}
		foreach ( array_slice( array_unique( $m[2] ), 0, 80 ) as $href ) {
			$href = html_entity_decode( trim( (string) $href ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$url  = self::internal_url( $href );
			if ( '' === $url ) {
				continue;
			}
			$id = $this->url_to_id( $url );
			if ( $id > 0 ) {
				if ( $id !== $self_id ) {
					$to[] = $id;
				}
			} elseif ( self::looks_broken( $url ) ) {
				$broken[] = $href;
			}
		}
		return array(
			'to'     => array_values( array_unique( $to ) ),
			'broken' => array_slice( array_values( array_unique( $broken ) ), 0, 10 ),
		);
	}

	/**
	 * The absolute URL if a link points at this site, otherwise ''.
	 * Judged by host, ignoring www. and http/https.
	 *
	 * @param string $href Link target.
	 * @return string
	 */
	public static function internal_url( string $href ): string {
		if ( '' === $href || '#' === $href[0] || '?' === $href[0] ) {
			return '';
		}
		$home = home_url( '/' );
		if ( '/' === $href[0] && 0 !== strpos( $href, '//' ) ) {
			return rtrim( $home, '/' ) . $href;
		}
		if ( 0 === strpos( $href, '//' ) ) {
			$href = 'https:' . $href;
		}
		$scheme = strtolower( (string) wp_parse_url( $href, PHP_URL_SCHEME ) );
		if ( 'http' !== $scheme && 'https' !== $scheme ) {
			return '';
		}
		$bare = static function ( string $h ): string {
			$h = strtolower( $h );
			return 0 === strpos( $h, 'www.' ) ? substr( $h, 4 ) : $h;
		};
		return $bare( (string) wp_parse_url( $href, PHP_URL_HOST ) ) === $bare( (string) wp_parse_url( $home, PHP_URL_HOST ) ) ? $href : '';
	}

	/**
	 * Post ID behind an internal URL (0 if none), memoised per run.
	 *
	 * @param string $url Absolute URL on this site.
	 * @return int
	 */
	private function url_to_id( string $url ): int {
		$key = strtok( $url, '#' );
		$key = is_string( $key ) ? $key : $url;
		if ( isset( $this->url_cache[ $key ] ) ) {
			return $this->url_cache[ $key ];
		}
		$path = trim( (string) wp_parse_url( $key, PHP_URL_PATH ), '/' );
		$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$id   = 0;
		if ( $path === $home ) {
			$id = (int) get_option( 'page_on_front' );
		}
		if ( ! $id ) {
			$id = (int) url_to_postid( $key );
		}
		if ( count( $this->url_cache ) > 2000 ) {
			$this->url_cache = array();
		}
		$this->url_cache[ $key ] = $id;
		return $id;
	}

	/**
	 * Whether an internal URL that matched no page really leads nowhere.
	 * Archives, feeds, files, admin and query URLs are never called broken.
	 *
	 * @param string $url Absolute URL on this site.
	 * @return bool
	 */
	private static function looks_broken( string $url ): bool {
		$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		if ( '' === $path || '' !== (string) wp_parse_url( $url, PHP_URL_QUERY ) ) {
			return false;
		}
		if ( preg_match( '#(^|/)(wp-admin|wp-content|wp-includes|wp-json|feed|page|category|tag|author|cart|checkout|my-account|shop|product-category|product-tag)(/|$)#', $path ) ) {
			return false;
		}
		if ( preg_match( '/\.[a-z0-9]{2,5}$/i', $path ) ) {
			return false; // A file, not a page.
		}
		$slug = basename( $path );
		if ( get_page_by_path( $path, OBJECT, self::post_types() ) || term_exists( $slug ) ) {
			return false;
		}
		if ( function_exists( 'get_post_type_archive_link' ) ) {
			foreach ( get_post_types( array( 'has_archive' => true ) ) as $type ) {
				$link = get_post_type_archive_link( $type );
				if ( $link && trim( (string) wp_parse_url( $link, PHP_URL_PATH ), '/' ) === $path ) {
					return false;
				}
			}
		}
		return true;
	}

	// ─── Thinking ──────────────────────────────────────────────────────────

	/**
	 * Turn the model into insights, alerts and a queue of fixes.
	 *
	 * @param int[] $only When given, only re-think these pages (after a save).
	 */
	public function think( array $only = array() ): void {
		$this->slug_index  = null; // Pages may have been added since the last think.
		$this->slug_stats  = array(
			'words' => array(),
			'df'    => array(),
		);
		$this->ai_pages    = array();
		$this->title_index = null;
		if ( class_exists( 'DFSEO_AI_Writer' ) ) {
			DFSEO_AI_Writer::reset();
		}
		$model = self::model();
		$pages = $this->load_pages();
		$graph = $only ? self::graph() : $this->build_graph( $pages );
		$seo   = $this->load_seo_meta( array_keys( $pages ) );
		$fb    = self::feedback();
		// DadsFam AI learns from the whole site after each full pass: its map
		// of ideas and topics, and what earns clicks here (2.17.0).
		if ( ! $only && class_exists( 'DFSEO_AI_Engine' ) ) {
			DFSEO_AI_Engine::learn( $pages, $graph, $model );
		}

		$taken = array();
		foreach ( $seo as $pid => $m ) {
			$k = DFSEO_Analysis::normalise_text( trim( (string) ( $m['_dfseo_focus_keyword'] ?? '' ) ) );
			if ( '' !== $k ) {
				$taken[ $k ] = (int) $pid;
			}
		}

		$queue = $only ? self::queue() : array();
		// A full think is time-boxed (2.17.1): pages it does not reach keep
		// what was found for them before.
		$old      = $only ? array() : self::queue();
		$deadline = $only ? 0.0 : microtime( true ) + self::think_budget();
		$thought  = (array) ( self::state()['thought'] ?? array() );
		if ( $only ) {
			$queue = array_values(
				array_filter(
					$queue,
					static function ( $p ) use ( $only ) {
						return empty( $p['post'] ) || ! in_array( (int) $p['post'], $only, true );
					}
				)
			);
		}
		$ids = $only ? array_values( array_intersect( $only, array_keys( $pages ) ) ) : array_keys( $pages );
		// The page your site treats as most important gets first claim on a
		// phrase; every keyword proposed is then "taken", so the Brain never
		// proposes the same keyword for two pages and creates the very
		// keyword clash it warns about.
		usort(
			$ids,
			static function ( $a, $b ) use ( $graph ) {
				return ( (int) ( $graph[ $b ][0] ?? 0 ) ) <=> ( (int) ( $graph[ $a ][0] ?? 0 ) );
			}
		);
		// Brand names: the same first two words at the start of many titles
		// ("Acorn Kids …", "Ray Tac …"). A keyword led by them is usually
		// the brand, not the product.
		$prefix = array();
		foreach ( $pages as $pg ) {
			$w = explode( ' ', trim( (string) ( $pg['fp']['m'] ?? '' ) ) );
			// Two real words ("acorn kids"), not "how to" or "what is".
			if ( count( $w ) >= 3 && ! DFSEO_Brain_Text::is_stop( $w[0] ) && ! DFSEO_Brain_Text::is_stop( $w[1] ) && ! DFSEO_Brain_Text::is_dateish( $w[0] ) && ! DFSEO_Brain_Text::is_dateish( $w[1] ) ) {
				$k            = $w[0] . ' ' . $w[1];
				$prefix[ $k ] = ( $prefix[ $k ] ?? 0 ) + 1;
			}
		}
		$brands = array();
		foreach ( $prefix as $k => $n ) {
			if ( $n >= 5 && $n >= 0.03 * count( $pages ) ) {
				$brands[] = (string) $k;
			}
		}
		$blocked = array();
		foreach ( array_keys( $taken ) as $k ) {
			$blocked += self::subphrases( (string) $k );
		}
		// The pages thought about longest ago go first, then the most
		// important, so on a big site every page gets its turn.
		if ( ! $only ) {
			$order = array_flip( $ids );
			usort(
				$ids,
				static function ( $a, $b ) use ( $thought, $order ) {
					return array( (int) ( $thought[ $a ] ?? 0 ), $order[ $a ] ) <=> array( (int) ( $thought[ $b ] ?? 0 ), $order[ $b ] );
				}
			);
		}
		$done = array();
		// Descriptions other pages have, or are offered here: two pages never
		// get the same one from Autopilot (2.17.1).
		$descs = array();
		foreach ( $seo as $spid => $m ) {
			$d = DFSEO_Analysis::normalise_text( (string) ( $m['_dfseo_meta_desc'] ?? '' ) );
			if ( '' !== $d ) {
				$descs[ $d ] = (int) $spid;
			}
		}
		foreach ( $ids as $pid ) {
			if ( $deadline > 0 && count( $done ) >= 25 && microtime( true ) > $deadline ) {
				break;
			}
			foreach ( $this->proposals_for( (int) $pid, $pages[ $pid ], $seo[ $pid ] ?? array(), $model, $taken, $fb, $graph, $blocked, $brands ) as $p ) {
				if ( 'description' === $p['type'] ) {
					$d = DFSEO_Analysis::normalise_text( (string) $p['after'] );
					if ( isset( $descs[ $d ] ) && (int) $descs[ $d ] !== (int) $pid ) {
						$p['confidence'] = min( (float) $p['confidence'], 0.6 );
						/* translators: %s: page title. */
						$p['reason'] = trim( (string) $p['reason'] . ' ' . sprintf( __( 'The same words are offered for "%s" too: give each page a description of its own.', 'dadsfam-seo' ), html_entity_decode( wp_strip_all_tags( get_the_title( (int) $descs[ $d ] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
					}
					$descs[ $d ] = $descs[ $d ] ?? (int) $pid;
				}
				$queue[] = $p;
				if ( 'keyword' === $p['type'] ) {
					$taken[ (string) $p['after'] ] = (int) $pid;
					$blocked                      += self::subphrases( (string) $p['after'] );
				}
			}
			$done[ (int) $pid ] = true;
		}
		if ( ! $only ) {
			// Pages not reached this time keep their earlier fixes, unless a
			// page thought about just now has claimed the same keyword.
			$now = time();
			foreach ( array_keys( $done ) as $pid ) {
				$thought[ $pid ] = $now;
			}
			$thought = array_intersect_key( $thought, $pages );
			foreach ( $old as $p ) {
				$owner = (int) ( $p['page'] ?? $p['post'] ?? 0 );
				if ( $owner <= 0 || ! isset( $pages[ $owner ] ) || isset( $done[ $owner ] ) || ! in_array( (string) ( $p['type'] ?? '' ), self::PAGE_TYPES, true ) ) {
					continue;
				}
				if ( 'keyword' === $p['type'] && isset( $taken[ (string) $p['after'] ] ) && (int) $taken[ (string) $p['after'] ] !== $owner ) {
					continue;
				}
				$queue[] = $p;
			}
		}
		if ( ! $only ) {
			foreach ( $this->setting_proposals( $pages, $graph, $model, $taken ) as $p ) {
				$queue[] = $p;
			}
			// Dead addresses people still visit, sent to the right page (2.15.0).
			foreach ( $this->redirect_proposals() as $p ) {
				$queue[] = $p;
			}
			// Links to the pages that need them, from pages that mention
			// their keyword (2.15.0).
			foreach ( $this->interlink_proposals( $pages, $graph, $seo ) as $p ) {
				$queue[] = $p;
			}
			// Pages Google shows as often but fewer people click: a fresh
			// description for what people search now (2.15.0). It replaces
			// a plain "fill in the empty description" idea for the same page.
			$decay = $this->decay_proposals( $seo );
			if ( $decay ) {
				$fresh = array_flip( array_map( 'intval', array_column( $decay, 'post' ) ) );
				$queue = array_values(
					array_filter(
						$queue,
						static function ( $p ) use ( $fresh ) {
							return ! ( 'description' === $p['type'] && isset( $fresh[ (int) $p['post'] ] ) );
						}
					)
				);
				foreach ( $decay as $p ) {
					$queue[] = $p;
				}
			}
		}
		// Changes real search results showed did harm, waiting for you to
		// change them back (2.14.0).
		if ( class_exists( 'DFSEO_Brain_Results' ) ) {
			foreach ( DFSEO_Brain_Results::offers() as $p ) {
				$queue[] = $p;
			}
		}

		// Never suggest what you already turned down.
		$dismissed = array_flip( (array) ( $fb['dismissed'] ?? array() ) );
		$seen      = array();
		$queue     = array_values(
			array_filter(
				$queue,
				static function ( $p ) use ( $dismissed, &$seen ) {
					// One picture has one alt text, however many pages show it:
					// the first suggestion wins, and pages are read most
					// important first. Two suggestions for one photo would
					// contradict each other, and the second could never apply.
					$key = 'alt' === $p['type'] ? 'alt:' . (int) $p['post'] : (string) $p['id'];
					if ( isset( $dismissed[ $p['id'] ] ) || isset( $seen[ $key ] ) ) {
						return false;
					}
					$seen[ $key ] = true;
					return true;
				}
			)
		);
		usort(
			$queue,
			static function ( $a, $b ) {
				return ( $b['priority'] <=> $a['priority'] );
			}
		);
		update_option( self::OPT_QUEUE, self::fair_cap( $queue ), false );

		$state = self::state();
		if ( ! $only ) {
			$state['insights'] = $this->insights( $pages, $graph, $seo, $model );
			$state['alerts']   = $this->watchdog( $pages, $graph, $seo );
			$state['thought']  = $thought;
		}
		$state['last_think'] = time();
		update_option( self::OPT_STATE, $state, false );
	}

	/**
	 * Seconds this full think may spend page by page (2.17.1): up to
	 * THINK_BUDGET, and never past PHP's time limit for this request, with
	 * room left to save. With no limit (WP-CLI) the whole site in one go.
	 *
	 * @return float
	 */
	private static function think_budget(): float {
		$limit = (int) ini_get( 'max_execution_time' );
		if ( $limit <= 0 ) {
			return 120.0;
		}
		$start = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true );
		$left  = $limit - ( microtime( true ) - $start );
		return (float) max( 2.0, min( self::THINK_BUDGET, $left - 8.0 ) );
	}

	/**
	 * Every learned page, for DadsFam AI outside the Brain's own cycle.
	 *
	 * @since 2.17.0
	 *
	 * @return array<int,array>
	 */
	public function learned_pages(): array {
		return $this->load_pages();
	}

	/**
	 * Every learned page: post fields plus its fingerprint.
	 *
	 * @return array<int,array>
	 */
	private function load_pages(): array {
		global $wpdb;
		$types = self::post_types();
		if ( ! $types ) {
			return array();
		}
		$in  = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$sql = "SELECT p.ID, p.post_type, p.post_title, p.post_name, m.meta_value FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s WHERE p.post_status = 'publish' AND p.post_type IN ($in) ORDER BY p.ID DESC LIMIT %d";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one read of every fingerprint; $in is only %s placeholders, prepared here.
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( self::META ), $types, array( self::MAX_NODES ) ) ) );
		$pages = array();
		foreach ( (array) $rows as $r ) {
			$fp = maybe_unserialize( $r->meta_value );
			if ( ! is_array( $fp ) ) {
				continue;
			}
			$pages[ (int) $r->ID ] = array(
				'type'  => (string) $r->post_type,
				'title' => (string) $r->post_title,
				'slug'  => (string) $r->post_name,
				'fp'    => $fp,
			);
		}
		return $pages;
	}

	/**
	 * The SEO fields the Brain reads, for many pages in one query.
	 *
	 * @param int[] $ids Post IDs.
	 * @return array<int,array<string,string>>
	 */
	private function load_seo_meta( array $ids ): array {
		global $wpdb;
		$out = array();
		if ( ! $ids ) {
			return $out;
		}
		$keys = array( '_dfseo_focus_keyword', '_dfseo_meta_desc', '_dfseo_title', '_dfseo_schema_type', '_dfseo_noindex', '_dfseo_score', '_thumbnail_id', '_product_image_gallery' );
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			$in_ids  = implode( ', ', array_fill( 0, count( $chunk ), '%d' ) );
			$in_keys = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
			$sql     = "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($in_ids) AND meta_key IN ($in_keys)";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- bulk read of SEO fields; placeholders only, prepared here.
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $chunk, $keys ) ) );
			foreach ( (array) $rows as $r ) {
				$out[ (int) $r->post_id ][ (string) $r->meta_key ] = (string) $r->meta_value;
			}
		}
		return $out;
	}

	/**
	 * Inbound links and PageRank for every page — which pages your own site
	 * treats as the important ones.
	 *
	 * @param array $pages Learned pages.
	 * @return array<int,array{0:int,1:int}> post ID => [rank 0–100, inbound links].
	 */
	private function build_graph( array $pages ): array {
		$n = count( $pages );
		if ( ! $n ) {
			update_option( self::OPT_GRAPH, array(), false );
			return array();
		}
		$ids = array_keys( $pages );
		$in  = array_fill_keys( $ids, array() );
		$out = array();
		foreach ( $pages as $id => $p ) {
			$targets    = array_values( array_intersect( (array) ( $p['fp']['l'] ?? array() ), $ids ) );
			$out[ $id ] = $targets;
			foreach ( $targets as $t ) {
				$in[ $t ][] = $id;
			}
		}
		$d    = 0.85;
		$rank = array_fill_keys( $ids, 1 / $n );
		for ( $iter = 0; $iter < 30; $iter++ ) {
			$sink = 0.0;
			foreach ( $ids as $id ) {
				if ( ! $out[ $id ] ) {
					$sink += $rank[ $id ];
				}
			}
			$next = array();
			foreach ( $ids as $id ) {
				$sum = 0.0;
				foreach ( $in[ $id ] as $src ) {
					$sum += $rank[ $src ] / count( $out[ $src ] );
				}
				$next[ $id ] = ( 1 - $d ) / $n + $d * ( $sum + $sink / $n );
			}
			$rank = $next;
		}
		$front = (int) get_option( 'page_on_front' );
		$max   = max( $rank );
		$graph = array();
		foreach ( $ids as $id ) {
			$graph[ $id ] = array(
				(int) round( 100 * $rank[ $id ] / ( $max > 0 ? $max : 1 ) ),
				count( $in[ $id ] ) + ( $id === $front ? 1 : 0 ),
			);
		}
		update_option( self::OPT_GRAPH, $graph, false );
		return $graph;
	}

	/**
	 * Fixes for one page.
	 *
	 * @param int   $pid   Post ID.
	 * @param array $page  Learned page.
	 * @param array $meta  Its SEO fields.
	 * @param array $model The model.
	 * @param array $taken Focus keywords in use.
	 * @param array $fb    Feedback.
	 * @param array $graph Rank and inbound links.
	 * @return array[]
	 */
	private function proposals_for( int $pid, array $page, array $meta, array $model, array $taken, array $fb, array $graph, array $blocked = array(), array $brands = array() ): array {
		$out   = array();
		$post  = get_post( $pid );
		$rank  = (int) ( $graph[ $pid ][0] ?? 0 );
		$title = '' !== $page['title'] ? $page['title'] : __( '(no title)', 'dadsfam-seo' );
		if ( ! $post instanceof WP_Post ) {
			return $out;
		}
		// Pages people see most in Google come first (2.14.0).
		$weight = 1 + $rank / 100 + ( class_exists( 'DFSEO_Brain_Demand' ) ? log10( 1 + DFSEO_Brain_Demand::impressions_for( $pid ) ) / 2 : 0 );
		if ( self::is_demo_content( $post ) ) {
			return array(); // WordPress's own sample text: to delete, not to optimise.
		}
		// A log-in, account or messages page (2.17.0): offered to be kept out
		// of Google, and given no keyword or description.
		$app = 'page' === $post->post_type && class_exists( 'DFSEO_Content' ) ? ( DFSEO_Content::app_pages()[ $pid ] ?? null ) : null;
		if ( $app && '1' !== (string) ( $meta['_dfseo_noindex'] ?? '' ) && ! self::noindexed_elsewhere( $pid ) ) {
			$out[] = self::proposal(
				'noindex',
				$pid,
				$title,
				'_dfseo_noindex',
				'',
				'1',
				(float) $app['confidence'],
				(string) $app['why'],
				5 * $weight,
				array(
					'show_before' => __( 'Shown in Google', 'dadsfam-seo' ),
					'show_after'  => __( 'Kept out of Google (noindex); people can still open it', 'dadsfam-seo' ),
				)
			);
		}
		$seo_ok = ! self::is_utility_page( $post, $meta ) && ! $app && (int) ( $page['fp']['w'] ?? 0 ) >= 20;

		// 1. Focus keyword. A short page people find by your name (Contact,
		// the forum) still gets one, "dadsfam contact" (2.17.0), but only when
		// the page itself uses it: a Contact page that never says "ray tac
		// contact" lost 11 points to that keyword (2.17.3).
		$keyword  = DFSEO_Analysis::normalise_text( trim( (string) ( $meta['_dfseo_focus_keyword'] ?? '' ) ) );
		$nav_kw   = '';
		$nav_page = false;
		if ( '' === $keyword && ! $seo_ok && ! $app && ! self::is_utility_page( $post, $meta ) && class_exists( 'DFSEO_AI_Writer' ) ) {
			$nav_kw   = DFSEO_AI_Writer::nav_keyword( DFSEO_AI_Writer::page( $post ) );
			$nav_page = '' !== $nav_kw && DFSEO_AI_Writer::name_keyword_fits( $post, $nav_kw );
		}
		if ( '' === $keyword && ( $seo_ok || $nav_page ) ) {
			// What people really search for, when a source of searches is
			// connected, beats a phrase picked from the text (2.14.0).
			$rejected = (array) ( $fb['rejected'][ $pid ] ?? array() );
			$demand   = class_exists( 'DFSEO_Brain_Demand' ) ? DFSEO_Brain_Demand::keyword_for( $pid, $post, $taken, $blocked, $rejected ) : null;
			$ranked   = DFSEO_Brain_Text::rank_keyphrases( (array) $page['fp'], (array) $model['df'], (int) $model['docs'], $taken, (array) ( $fb['len_pref'] ?? array() ), $rejected, $brands );
			// Never a keyword another page already targets, nor a piece of
			// one ("south africa" when "south africa news today" is taken):
			// two pages chasing one keyword both rank lower.
			$free = array_values(
				array_filter(
					$ranked,
					static function ( $r ) use ( $blocked ) {
						return ! isset( $blocked[ $r['phrase'] ] );
					}
				)
			);
			// Never an everyday word on its own ("home", "page"), and only a
			// real thing the page is about: not half a sentence ("uptime
			// allows"), a describing word ("south african"), a piece of a
			// name ("hosting vs") or something to do (2.17.0).
			$ctx  = class_exists( 'DFSEO_AI_Writer' ) ? DFSEO_AI_Writer::page( $post ) : null;
			$free = array_values(
				array_filter(
					$free,
					static function ( $r ) use ( $ctx ) {
						if ( class_exists( 'DFSEO_AI_Mind' ) && DFSEO_AI_Mind::weak_phrase( (string) $r['phrase'] ) ) {
							return false;
						}
						return null === $ctx || DFSEO_AI_Writer::keyword_ok( (string) $r['phrase'], $ctx );
					}
				)
			);
			// The name the title leads with ("DadsFam Live Chat: …", "AnyDesk
			// Not Working on CachyOS? …"): what people search for this page,
			// in the words the page itself uses (2.17.1).
			$head = $ctx ? DFSEO_AI_Writer::title_head( $ctx ) : '';
			if ( '' !== $head && ! isset( $blocked[ $head ] ) && ! isset( $taken[ $head ] ) && ! in_array( $head, $rejected, true ) && ( ! $free || $free[0]['phrase'] !== $head ) ) {
				$free = array_values(
					array_filter(
						$free,
						static function ( $r ) use ( $head ) {
							return $r['phrase'] !== $head;
						}
					)
				);
				array_unshift(
					$free,
					array(
						'phrase'     => $head,
						'score'      => 1.0,
						'confidence' => 0.9,
						/* translators: %s: the keyword. */
						'reason'     => sprintf( __( 'Your title leads with "%s": the name of what the page is about, and the words the page itself uses for it.', 'dadsfam-seo' ), $head ),
					)
				);
			}
			// A page people find by your name ("dadsfam contact") or your
			// front page (your name), when the page itself offers nothing
			// better than one everyday word.
			$weak = ! $free || (float) $free[0]['confidence'] < 0.45 || false === strpos( (string) $free[0]['phrase'], ' ' );
			if ( $weak && $ctx && ! $demand ) {
				$nav = DFSEO_AI_Writer::nav_keyword( $ctx );
				if ( '' === $nav && 'home' === $ctx['kind'] ) {
					$nav = strtolower( trim( DFSEO_AI_Lang::normal( (string) DFSEO_AI_Writer::site_style()['brand'] ) ) );
				}
				// Only the exact phrase can be taken: "dadsfam" stays free for the
				// front page when a product is called "DadsFam Backups PRO".
				// And only when the page uses it, so it never lowers the page's
				// score (2.17.3).
				if ( '' !== $nav && ! isset( $taken[ $nav ] ) && ! in_array( $nav, $rejected, true ) && ( ( $nav_page && $nav === $nav_kw ) || DFSEO_AI_Writer::name_keyword_fits( $post, $nav ) ) ) {
					array_unshift(
						$free,
						array(
							'phrase'     => $nav,
							'score'      => 1.0,
							'confidence' => 0.72,
							'reason'     => 'home' === $ctx['kind']
								? __( 'Your name: the front page is where people who search for you should land.', 'dadsfam-seo' )
								/* translators: %s: the keyword. */
								: sprintf( __( 'People who already know you search your name with the page they want, like "%s".', 'dadsfam-seo' ), $nav ),
						)
					);
				}
			}
			// A piece of a title that tells you to do something ("website to
			// a new host" from "Moving Your Website to a New Host"): the whole
			// task, the way people search it (2.17.0).
			if ( $free && class_exists( 'DFSEO_AI_Writer' ) ) {
				$task = DFSEO_AI_Writer::title_keyword( (string) $post->post_title, true );
				if ( '' !== $task && $task !== $free[0]['phrase'] && ! isset( $blocked[ $task ] ) && ! isset( $taken[ $task ] ) && ! in_array( $task, $rejected, true ) && DFSEO_AI_Lang::uses( $task, $free[0]['phrase'] ) ) {
					/* translators: %s: the keyword. */
					$free[0] = array_merge(
						$free[0],
						array(
							'phrase' => $task,
							/* translators: %s: the keyword. */
							'reason' => sprintf( __( 'The title says what the page helps people do, and people search for that as "%s".', 'dadsfam-seo' ), $task ),
						)
					);
				}
			}
			// A single word only wins when no phrase from the page's own title
			// that contains it comes close: "returns policy", not "policy".
			if ( $free && false === strpos( $free[0]['phrase'], ' ' ) ) {
				foreach ( array_slice( $free, 1, 12 ) as $alt_kw ) {
					if ( false !== strpos( $alt_kw['phrase'], ' ' )
						&& false !== strpos( ' ' . $alt_kw['phrase'] . ' ', ' ' . $free[0]['phrase'] . ' ' )
						&& $alt_kw['score'] >= 0.5 * $free[0]['score']
						&& $alt_kw['confidence'] >= 0.45 ) {
						$free = array_merge(
							array( $alt_kw ),
							array_values(
								array_filter(
									$free,
									static function ( $r ) use ( $alt_kw ) {
										return $r['phrase'] !== $alt_kw['phrase'];
									}
								)
							)
						);
						break;
					}
				}
			}
			if ( $demand ) {
				$keyword = $demand['phrase'];
				$alts    = array_slice( array_values( array_diff( array_column( $free, 'phrase' ), array( $keyword ) ) ), 0, 3 );
				$costs   = self::keyword_cost( $post, $keyword, (float) $demand['confidence'], (string) $demand['reason'] );
				$out[]   = self::proposal(
					'keyword',
					$pid,
					$title,
					'_dfseo_focus_keyword',
					'',
					$keyword,
					$costs[0],
					$costs[1],
					9 * $weight,
					array(
						'alternatives' => $alts,
						'from'         => 'search',
					)
				);
			} elseif ( $free && $free[0]['confidence'] >= 0.45 ) {
				$best    = $free[0];
				$keyword = $best['phrase'];
				// Another page's keyword inside it ("dadsfam anti-spam 2.12"
				// when the product page has "dadsfam anti-spam"): the two may
				// compete, so it waits for you (2.17.1).
				foreach ( $taken as $tk => $tpid ) {
					if ( (int) $tpid !== $pid && (string) $tk !== $keyword && false !== strpos( (string) $tk, ' ' ) && false !== strpos( ' ' . $keyword . ' ', ' ' . $tk . ' ' ) ) {
						$best['confidence'] = min( (float) $best['confidence'], 0.55 );
						/* translators: 1: a focus keyword, 2: page title. */
						$best['reason'] .= ' ' . sprintf( __( 'It contains "%1$s", the keyword of "%2$s", so the two pages may compete: check before you apply it.', 'dadsfam-seo' ), $tk, html_entity_decode( wp_strip_all_tags( get_the_title( (int) $tpid ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
						break;
					}
				}
				$costs = self::keyword_cost( $post, $best['phrase'], (float) $best['confidence'], (string) $best['reason'] );
				$out[] = self::proposal( 'keyword', $pid, $title, '_dfseo_focus_keyword', '', $best['phrase'], $costs[0], $costs[1], 9 * $weight, array( 'alternatives' => array_slice( array_column( $free, 'phrase' ), 1, 3 ) ) );
			}
		}

		// 2. Meta description. Not for the front page when the Homepage
		// Description setting is filled in: a description on the page itself
		// would replace the one written for the homepage (2.13.0).
		$home_desc_set = DFSEO_Content::front_page_id() === $pid && '' !== trim( (string) get_option( 'dfseo_home_description', '' ) );
		// A page where the Brain's descriptions twice cost clicks is left to
		// Google's own snippet (2.14.0).
		$desc_missed = class_exists( 'DFSEO_Brain_Results' ) && DFSEO_Brain_Results::is_blocked( $pid, 'description' );
		if ( '' === trim( (string) ( $meta['_dfseo_meta_desc'] ?? '' ) ) && $seo_ok && ! $home_desc_set && ! $desc_missed ) {
			// DadsFam AI writes it from the page's own sentences, scored by
			// what earned clicks on this site (2.17.0). A developer's own
			// writer (the dfseo_brain_ai_text filter) comes first.
			$ai   = self::ai_text( 'description', $pid, $pid, $keyword, '' );
			$own  = $ai ? null : $this->ai_description( $post, $keyword );
			// With DadsFam AI there is no older, plainer guess (it cut text off
			// with "…") (2.17.1).
			$desc = $ai || $own || false === $own || class_exists( 'DFSEO_AI_Writer' ) ? null : DFSEO_Brain_Text::write_description( self::readable_post( $post ), $keyword, class_exists( 'DFSEO_Brain_Results' ) ? DFSEO_Brain_Results::style_weights() : array() );
			if ( $ai ) {
				$out[] = self::proposal( 'description', $pid, $title, '_dfseo_meta_desc', '', $ai['text'], $ai['confidence'], $ai['reason'], 8 * $weight, array( 'origin' => 'ai' ) );
			} elseif ( $own ) {
				$out[] = self::proposal( 'description', $pid, $title, '_dfseo_meta_desc', '', $own['text'], $own['confidence'], $own['why'], 8 * $weight, array( 'origin' => 'ai' ) );
			} elseif ( $desc ) {
				$len = function_exists( 'mb_strlen' ) ? mb_strlen( $desc['text'] ) : strlen( $desc['text'] );
				$why = '' !== $keyword && false !== strpos( DFSEO_Analysis::normalise_text( $desc['text'] ), $keyword )
					/* translators: %d: number of characters. */
					? sprintf( __( 'Taken word for word from your own page, %d characters long, and it includes the keyword.', 'dadsfam-seo' ), $len )
					/* translators: %d: number of characters. */
					: sprintf( __( 'Taken word for word from your own page and %d characters long — the length Google shows in full.', 'dadsfam-seo' ), $len );
				$out[] = self::proposal( 'description', $pid, $title, '_dfseo_meta_desc', '', $desc['text'], $desc['confidence'], $why, 8 * $weight );
			}
		}

		// 2b. SEO title (2.17.0): only where the title is a problem — cut off
		// in Google, the same as another page's, missing the focus keyword,
		// or not saying what people search — and never one you wrote.
		if ( $seo_ok ) {
			$t = $this->title_proposal( $post, $pid, $title, DFSEO_Analysis::normalise_text( trim( (string) ( $meta['_dfseo_focus_keyword'] ?? '' ) ) ), $meta, $graph, $weight );
			if ( $t ) {
				$out[] = $t;
			}
		}

		// 3. Schema type for pages that are obviously one kind of page.
		// Schema does not depend on how much text a page has: a contact page
		// is often little more than a form.
		if ( 'page' === $post->post_type && ! self::is_utility_page( $post, $meta ) && '' === trim( (string) ( $meta['_dfseo_schema_type'] ?? '' ) ) ) {
			$schema = self::guess_schema( $post );
			if ( $schema ) {
				$out[] = self::proposal( 'schema', $pid, $title, '_dfseo_schema_type', '', $schema[0], $schema[1], $schema[2], 4 * $weight );
			}
		}

		// 4. Alt text on the pictures the page shows. A product's photos show
		// the product and a featured image shows what the page is about, so
		// their alt text is the page's own name. A picture inside the text is
		// named from its file only when every word of that name also appears
		// on the page, which throws out camera numbers, random codes and typos
		// in file names; otherwise the page title is offered for you to check.
		$is_product = 'product' === $post->post_type;
		$images     = array();
		if ( ! empty( $meta['_thumbnail_id'] ) ) {
			$images[ (int) $meta['_thumbnail_id'] ] = $is_product ? 'product' : 'featured';
		}
		if ( $is_product && ! empty( $meta['_product_image_gallery'] ) ) {
			foreach ( array_filter( array_map( 'intval', explode( ',', (string) $meta['_product_image_gallery'] ) ) ) as $gallery_id ) {
				$images += array( $gallery_id => 'product' );
			}
		}
		if ( preg_match_all( '/wp-image-(\d+)/', (string) $post->post_content, $im ) ) {
			foreach ( array_map( 'intval', $im[1] ) as $content_id ) {
				$images += array( $content_id => $is_product ? 'product' : 'content' );
			}
		}
		$vocab = null;
		// Alt text the page's pictures already have, and what is proposed
		// for them: two pictures never get the same words (2.17.1).
		$used = array();
		foreach ( array_keys( array_slice( $images, 0, 12, true ) ) as $other ) {
			$have = DFSEO_Analysis::normalise_text( (string) get_post_meta( (int) $other, '_wp_attachment_image_alt', true ) );
			if ( '' !== $have ) {
				$used[ $have ] = (int) $other;
			}
		}
		$same = __( 'Another picture on this page has the same alt text: say what this one shows that the other does not.', 'dadsfam-seo' );
		foreach ( array_slice( $images, 0, 12, true ) as $att => $context ) {
			if ( $att <= 0 || ! wp_attachment_is_image( $att ) ) {
				continue;
			}
			// Alt text you wrote is never touched. Alt text that was only ever
			// the file name, filled in automatically at upload, is not your
			// work: it may be improved, and Undo puts it back.
			$current = trim( (string) get_post_meta( $att, '_wp_attachment_image_alt', true ) );
			$machine = '' !== $current && self::is_machine_alt( (int) $att, $current );
			if ( '' !== $current && ! $machine ) {
				continue;
			}
			// DadsFam AI (2.17.0): the logo, a decoration, the caption, what
			// the camera saved in the picture, the product and its variation,
			// the caption under it, the heading above it. A developer's own
			// writer (the dfseo_brain_ai_text filter) comes first.
			$ai = self::ai_text( 'alt', (int) $att, $pid, '', '' );
			if ( ! $ai && class_exists( 'DFSEO_AI_Writer' ) ) {
				$w = DFSEO_AI_Writer::alt( (int) $att, $post );
				if ( $w && ! ( $machine && 'file' === $w['from'] ) ) {
					$ai = array(
						'text'       => (string) $w['text'],
						'confidence' => (float) $w['confidence'],
						'reason'     => (string) $w['why'],
						'decorative' => ! empty( $w['decorative'] ),
					);
				}
			}
			if ( $ai && ! empty( $ai['decorative'] ) ) {
				continue; // Decoration only: no alt text is right for it.
			}
			if ( $ai && '' !== $ai['text'] && ( ! $machine || 0 !== strcasecmp( $ai['text'], $current ) ) ) {
				$why_ai = $machine
					/* translators: %s: the current alt text, made from the file name. */
					? sprintf( __( 'The current alt text was filled in automatically from the file name ("%s").', 'dadsfam-seo' ), $current ) . ' ' . $ai['reason']
					: $ai['reason'];
				$norm = DFSEO_Analysis::normalise_text( $ai['text'] );
				if ( isset( $used[ $norm ] ) && (int) $used[ $norm ] !== (int) $att ) {
					$ai['confidence'] = min( (float) $ai['confidence'], 0.6 );
					$why_ai          .= ' ' . $same;
				}
				$used[ $norm ] = (int) $att;
				$p             = self::proposal( 'alt', (int) $att, $title, '_wp_attachment_image_alt', $machine ? $current : '', $ai['text'], $ai['confidence'], $why_ai, 3 * $weight, array( 'origin' => 'ai' ) );
				$p['target'] = 'attachment';
				$p['page']   = $pid;
				$out[]       = $p;
				continue;
			}
			// DadsFam AI found nothing better than what is there (often the
			// alt text it wrote itself): no older, plainer guess replaces it
			// with the page's headline (2.17.1).
			if ( class_exists( 'DFSEO_AI_Writer' ) ) {
				continue;
			}
			if ( 'content' === $context && null === $vocab ) {
				$vocab = DFSEO_Brain_Text::stems( DFSEO_Brain_Text::unique_words( $post ) );
			}
			$alt = DFSEO_Brain_Text::alt_for_image( (int) $att, (string) $post->post_title, $context, (array) $vocab );
			if ( ! $alt || ( $machine && ( 'file' === $alt['from'] || 0 === strcasecmp( $alt['text'], $current ) ) ) ) {
				continue; // Nothing better than what is there.
			}
			$why    = array(
				'product'  => __( 'This is a photo of the product, so its alt text is the product\'s own name — what screen readers and image search need.', 'dadsfam-seo' ),
				'featured' => __( 'This is the page\'s main picture, so its alt text is the page\'s own title.', 'dadsfam-seo' ),
				'file'     => __( 'Built from the picture\'s file name. Every word of it also appears on your page, so it is spelled right and on topic.', 'dadsfam-seo' ),
				'caption'  => __( 'Taken from the caption you wrote for this picture.', 'dadsfam-seo' ),
				'title'    => __( 'The picture\'s file name does not match your page, so this uses the page title. Worth a quick look before you apply it.', 'dadsfam-seo' ),
			);
			$reason = $why[ $alt['from'] ] ?? $why['title'];
			if ( $machine ) {
				/* translators: %s: the current alt text, made from the file name. */
				$reason = sprintf( __( 'The current alt text was filled in automatically from the file name ("%s").', 'dadsfam-seo' ), $current ) . ' ' . $reason;
			}
			$norm = DFSEO_Analysis::normalise_text( $alt['text'] );
			if ( isset( $used[ $norm ] ) && (int) $used[ $norm ] !== (int) $att ) {
				$alt['confidence'] = min( (float) $alt['confidence'], 0.6 );
				$reason           .= ' ' . $same;
			}
			$used[ $norm ] = (int) $att;
			$p           = self::proposal( 'alt', (int) $att, $title, '_wp_attachment_image_alt', $machine ? $current : '', $alt['text'], $alt['confidence'], $reason, 3 * $weight );
			$p['target'] = 'attachment';
			$p['page']   = $pid;
			$out[]       = $p;
		}

		// 5. Links to your own pages that lead nowhere.
		foreach ( (array) ( $page['fp']['b'] ?? array() ) as $bad ) {
			$fix = $this->closest_page_for( (string) $bad );
			if ( $fix ) {
				$out[] = self::proposal(
					'link',
					$pid,
					$title,
					'post_content',
					(string) $bad,
					$fix[0],
					$fix[1],
					/* translators: 1: broken address, 2: page title it should point to. */
					trim( sprintf( __( '%1$s leads nowhere. The closest page on your site is "%2$s".', 'dadsfam-seo' ), (string) $bad, $fix[2] ) . ' ' . (string) ( $fix[3] ?? '' ) ),
					7 * $weight
				);
			}
		}
		return $out;
	}

	/**
	 * Cut the fix list to its size limit without starving any kind of fix.
	 * Every kind keeps up to 60 of its best first, then the rest of the room
	 * goes by priority, so on a big site with hundreds of missing keywords
	 * the image and schema fixes still show up — and Autopilot works on all
	 * of them at once instead of one kind at a time.
	 *
	 * @param array $queue Proposals, best first.
	 * @return array
	 */
	private static function fair_cap( array $queue ): array {
		if ( count( $queue ) <= self::MAX_QUEUE ) {
			return $queue;
		}
		$keep  = array();
		$count = array();
		foreach ( $queue as $i => $p ) {
			$t = (string) $p['type'];
			if ( ( $count[ $t ] ?? 0 ) < 60 ) {
				$keep[ $i ]  = true;
				$count[ $t ] = ( $count[ $t ] ?? 0 ) + 1;
			}
		}
		foreach ( $queue as $i => $p ) {
			if ( count( $keep ) >= self::MAX_QUEUE ) {
				break;
			}
			$keep[ $i ] = true;
		}
		$out = array();
		foreach ( $queue as $i => $p ) {
			if ( isset( $keep[ $i ] ) ) {
				$out[] = $p;
			}
		}
		return array_slice( $out, 0, self::MAX_QUEUE );
	}

	/**
	 * Whether alt text is just the image's file name, as filled in
	 * automatically at upload ("Toilet Bowel Cleaner" from
	 * toilet-bowel-cleaner.jpg) rather than written by a person.
	 *
	 * @param int    $att Attachment ID.
	 * @param string $alt Current alt text.
	 * @return bool
	 */
	private static function is_machine_alt( int $att, string $alt ): bool {
		// Only an exact match with what the upload filler writes counts —
		// capitals included. Alt text a person typed, even when it repeats
		// the file name or the picture's title ("DadsFam Recurring Billing
		// free WooCommerce monthly invoicing plugin"), is never mistaken for
		// it, so it is never replaced.
		if ( ! class_exists( 'DFSEO_Image_Seo' ) ) {
			return false;
		}
		$file = pathinfo( (string) get_post_meta( $att, '_wp_attached_file', true ), PATHINFO_FILENAME );
		if ( '' === $file ) {
			return false;
		}
		$filled = DFSEO_Image_Seo::humanise_filename( $file );
		return '' !== $filled && trim( $alt ) === $filled;
	}

	/**
	 * Every run of whole words inside a phrase, the phrase itself included:
	 * "south africa news" covers "south africa", "africa news", "south",
	 * "africa" and "news".
	 *
	 * @param string $phrase Lower-case phrase.
	 * @return array<string,bool>
	 */
	private static function subphrases( string $phrase ): array {
		$w   = explode( ' ', trim( $phrase ) );
		$n   = count( $w );
		$out = array();
		for ( $i = 0; $i < $n; $i++ ) {
			for ( $len = 1; $i + $len <= $n; $len++ ) {
				$out[ implode( ' ', array_slice( $w, $i, $len ) ) ] = true;
			}
		}
		return $out;
	}

	/**
	 * WordPress's own sample content — the "Sample Page" and the "Hello
	 * world!" post every new site starts with — still published.
	 *
	 * @param WP_Post $post The page.
	 * @return bool
	 */
	public static function is_demo_content( WP_Post $post ): bool {
		$c = (string) $post->post_content;
		return false !== strpos( $c, 'This is an example page. It' )
			|| false !== strpos( $c, 'Welcome to WordPress. This is your first post.' )
			|| ( 'sample-page' === $post->post_name && false !== stripos( $c, 'example page' ) );
	}

	/**
	 * Pages where a keyword or description does nothing: pages hidden from
	 * search, and the shop's own machinery (cart, checkout, account).
	 *
	 * @param WP_Post $post The page.
	 * @param array   $meta Its SEO fields.
	 * @return bool
	 */
	public static function is_utility_page( WP_Post $post, array $meta = array() ): bool {
		if ( '1' === (string) ( $meta['_dfseo_noindex'] ?? get_post_meta( $post->ID, '_dfseo_noindex', true ) ) ) {
			return true;
		}
		// The shop's cart, checkout and account pages, and (2.13.0) pages the
		// live index check found telling Google "noindex" from somewhere else
		// (a theme, a membership or forum plugin), or moved, or gone.
		return in_array( (int) $post->ID, DFSEO_Content::hidden_ids(), true );
	}

	/**
	 * Is a page already kept out of Google by something else: WooCommerce
	 * (its cart, checkout and account pages), or a noindex the live check
	 * found on the page?
	 *
	 * @param int $pid Page.
	 * @return bool
	 */
	private static function noindexed_elsewhere( int $pid ): bool {
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'cart', 'checkout', 'myaccount' ) as $wc ) {
				if ( (int) wc_get_page_id( $wc ) === $pid ) {
					return true;
				}
			}
		}
		return class_exists( 'DFSEO_Live_Check' ) && in_array( $pid, array_map( 'intval', DFSEO_Live_Check::excluded_ids() ), true );
	}

	/**
	 * DadsFam AI's description for a page, with how sure it is (2.17.0).
	 *
	 * @param WP_Post $post    The page.
	 * @param string  $keyword Focus keyword (saved, or the one being proposed).
	 * @return array{text:string,confidence:float,why:string}|false|null False when the page has nothing good enough.
	 */
	private function ai_description( WP_Post $post, string $keyword ) {
		if ( ! class_exists( 'DFSEO_AI_Writer' ) ) {
			return null;
		}
		$list = DFSEO_AI_Writer::descriptions( $post, 1, $keyword );
		if ( ! $list ) {
			return null;
		}
		$d = $list[0];
		// The best the page offers is weak ("Then I cleaned it up…", "A
		// human never sees it…"): Google's own snippet beats it, so nothing
		// is offered (2.17.1).
		if ( (float) $d['score'] < -0.1 ) {
			return false;
		}
		$has_kw = '' === $keyword || false !== strpos( DFSEO_Analysis::normalise_text( $d['text'] ), $keyword );
		switch ( $d['source'] ) {
			case 'excerpt':
				$conf = 0.9;
				break;
			case 'excerpt_cut':
				// Your summary, cut to fit: no longer word for word, so it waits
				// for you like any cut (2.17.1).
				$conf = 0.72;
				break;
			case 'tight':
				$conf = 0.72;
				break;
			case 'product':
				$conf = 0.82;
				break;
			default:
				$conf = $d['len'] >= 120 ? ( $has_kw ? 0.88 : 0.8 ) : 0.7;
		}
		if ( ! preg_match( '/[.!?]["\')\]]*$/u', $d['text'] ) ) {
			$conf = min( $conf, 0.65 );
		}
		// Not quite good enough to go live on its own: offered, for you to
		// decide. Nor one shorter than the description check passes (70
		// characters), so Autopilot never writes what the checklist flags
		// (2.17.1).
		if ( (float) $d['score'] < 0.05 || (int) $d['len'] < 70 ) {
			$conf = min( $conf, 0.7 );
		}
		// Nor one that never says what the page is: none of the title's
		// words ("Web Design in Stellenbosch" described by its prices), or,
		// for a page titled only "About Us", not even your name (2.17.1).
		if ( 'product' !== $d['source'] ) {
			$brand = DFSEO_Brain_Text::stems( DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( (string) get_bloginfo( 'name' ) ) ) );
			$tst   = array();
			foreach ( DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( wp_strip_all_tags( (string) $post->post_title ) ) ) as $w ) {
				if ( ! DFSEO_Brain_Text::is_stop( $w ) && ! in_array( $w, array( 'about', 'us', 'contact', 'home', 'page', 'welcome' ), true ) ) {
					$tst[ DFSEO_Brain_Text::stem( $w ) ] = true;
				}
			}
			$dst  = DFSEO_Brain_Text::stems( DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( (string) $d['text'] ) ) );
			$says = $tst ? (bool) array_intersect_key( $tst, $dst ) : (bool) array_intersect_key( $brand, $dst );
			if ( ! $says ) {
				$conf = min( $conf, 0.7 );
			}
		}
		// A price, or an offer that ends ("Our plans start at R350 a month",
		// "while stock lasts"): Google keeps showing it after it changes, so
		// it waits for you (2.17.1).
		$why   = (string) $d['why'];
		$stale = DFSEO_AI_Writer::goes_stale( (string) $d['text'] );
		if ( '' !== $stale ) {
			$conf = min( $conf, 0.7 );
			/* translators: %s: words from the description, such as "R350" or "while stock lasts". */
			$why .= ' ' . sprintf( __( 'It says "%s", which goes out of date when the price or the offer changes, so it waits for you to check it.', 'dadsfam-seo' ), $stale );
		}
		return array(
			'text'       => (string) $d['text'],
			'confidence' => $conf,
			'why'        => $why,
		);
	}

	/**
	 * Every page's title as Google shows it, for this think.
	 *
	 * @return array<int,string>
	 */
	private function title_index(): array {
		if ( null === $this->title_index ) {
			$this->title_index = class_exists( 'DFSEO_AI_Writer' ) ? DFSEO_AI_Writer::all_titles() : array();
		}
		return $this->title_index;
	}

	/**
	 * Is a value one the Brain itself wrote (and nobody changed since)?
	 *
	 * @param int    $pid   Page.
	 * @param string $key   Field.
	 * @param string $value Value now.
	 * @return bool
	 */
	private function is_own_change( int $pid, string $key, string $value ): bool {
		foreach ( array_reverse( self::journal() ) as $e ) {
			if ( (int) $e['object'] !== $pid || (string) $e['key'] !== $key ) {
				continue;
			}
			// The latest change to the field decides: one of the Brain's own
			// fixes, still exactly as it made it. A value you chose in the AI
			// assistant (ai_title, ai_description) is yours.
			return empty( $e['undone'] ) && (string) $e['after'] === $value && in_array( (string) $e['type'], array( 'title', 'description' ), true );
		}
		return false;
	}

	/**
	 * An SEO title for a page whose title is a problem (2.17.0): cut off in
	 * Google, the same as another page's, missing the focus keyword the page
	 * is about, not saying what people search to find it, or so short that
	 * most of the line Google gives it stays empty. Never one you wrote,
	 * never the homepage (it has its own setting).
	 *
	 * @param WP_Post $post    The page.
	 * @param int     $pid     Page ID.
	 * @param string  $label   Page title, for people.
	 * @param string  $keyword Saved focus keyword, normalised.
	 * @param array   $meta    SEO fields.
	 * @param array   $graph   Brain graph.
	 * @param float   $weight  Priority weight.
	 * @return array|null
	 */
	private function title_proposal( WP_Post $post, int $pid, string $label, string $keyword, array $meta, array $graph, float $weight ): ?array {
		if ( ! class_exists( 'DFSEO_AI_Writer' ) || DFSEO_Content::front_page_id() === $pid ) {
			return null;
		}
		if ( class_exists( 'DFSEO_Brain_Results' ) && DFSEO_Brain_Results::is_blocked( $pid, 'title' ) ) {
			return null; // Twice it cost clicks here: Google's own choice stays.
		}
		$raw = trim( (string) ( $meta['_dfseo_title'] ?? '' ) );
		if ( '' !== $raw && ! $this->is_own_change( $pid, '_dfseo_title', $raw ) ) {
			return null; // Yours.
		}
		$now     = DFSEO_AI_Writer::effective_title( $post );
		$px      = DFSEO_AI_Lang::px( $now );
		$key     = DFSEO_Analysis::normalise_text( $now );
		$problem = '';
		$detail  = '';
		$query   = '';
		if ( $px > 600 ) {
			$problem = 'long';
			/* translators: %d: width in pixels. */
			$detail = sprintf( __( 'Google cuts this title off: it is %d pixels wide and only about 580 fit, so people see "…" where it should say what the page is.', 'dadsfam-seo' ), $px );
		}
		if ( '' === $problem ) {
			foreach ( $this->title_index() as $other => $t ) {
				if ( (int) $other !== $pid && $t === $key ) {
					if ( (int) ( $graph[ $pid ][0] ?? 0 ) <= (int) ( $graph[ $other ][0] ?? 0 ) ) {
						$problem = 'duplicate';
						/* translators: %s: the other page's title. */
						$detail = sprintf( __( 'Another page, "%s", goes out with exactly the same title, so in Google the two look like one page and neither shows well.', 'dadsfam-seo' ), html_entity_decode( wp_strip_all_tags( get_the_title( (int) $other ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					}
					break;
				}
			}
		}
		$ctx = DFSEO_AI_Writer::page( $post );
		if ( '' === $problem && '' !== $keyword && ! DFSEO_AI_Lang::uses( $now, $keyword ) && DFSEO_AI_Writer::on_page( $keyword, $ctx ) ) {
			$problem = 'keyword';
			/* translators: %s: focus keyword. */
			$detail = sprintf( __( 'The title does not say "%s", the focus keyword this page is about — the first place Google and people look for it.', 'dadsfam-seo' ), $keyword );
		}
		if ( '' === $problem && $ctx['queries'] ) {
			$pull  = DFSEO_AI_Learn::data()['pages'][ $pid ][0] ?? null;
			$brand = array();
			foreach ( DFSEO_AI_Lang::stems_of( (string) get_bloginfo( 'name' ) ) as $b ) {
				$brand[ $b ] = true;
			}
			foreach ( $ctx['queries'] as $q ) {
				if ( (int) $q['impressions'] < 100 || (float) $q['position'] > 15 || count( DFSEO_AI_Lang::words( (string) $q['query'] ) ) < 2 || DFSEO_AI_Learn::is_brand( (string) $q['query'], $brand ) ) {
					continue;
				}
				if ( ! DFSEO_AI_Lang::uses( $now, (string) $q['query'] ) && ( null === $pull || (float) $pull < 0 ) && DFSEO_AI_Writer::on_page( (string) $q['query'], $ctx ) ) {
					$problem = 'search';
					$query   = (string) $q['query'];
					$detail  = sprintf(
						/* translators: 1: search, 2: times shown, 3: position. */
						__( 'People find this page by searching "%1$s" (shown %2$s times in four weeks, at position %3$s), but the title does not say it, so fewer of them click.', 'dadsfam-seo' ),
						$query,
						number_format_i18n( (int) $q['impressions'] ),
						number_format_i18n( (float) $q['position'], 1 )
					);
				}
				break;
			}
		}
		// A short title: Google shows 60 characters, it fills 25. Only when
		// DadsFam AI can say more from the page itself (2.17.0).
		if ( '' === $problem && DFSEO_AI_Lang::len( $now ) < 40 && '' === DFSEO_AI_Writer::nav_keyword( $ctx ) ) {
			$problem = 'short';
			$detail  = sprintf(
				/* translators: 1: the title Google shows now, 2: its length in characters. */
				__( 'Google shows "%1$s": %2$d characters where about 60 fit. The rest of the line can say what the page gives people.', 'dadsfam-seo' ),
				$now,
				DFSEO_AI_Lang::len( $now )
			);
		}
		if ( '' === $problem ) {
			return null;
		}
		foreach ( DFSEO_AI_Writer::titles( $post, 5, $keyword ) as $c ) {
			if ( DFSEO_Analysis::normalise_text( $c['title'] ) === $key ) {
				continue;
			}
			if ( ( 'keyword' === $problem && ! DFSEO_AI_Lang::uses( $c['title'], $keyword ) ) || ( 'search' === $problem && ! DFSEO_AI_Lang::uses( $c['title'], $query ) ) ) {
				continue;
			}
			if ( 'short' === $problem && ! in_array( $c['pattern'], array( 'covers', 'question_plus', 'offer', 'recipe_time', 'compare' ), true ) ) {
				continue; // Only a title that says more than the page's name.
			}
			if ( 'short' === $problem && $this->loses_search( $ctx, $now, (string) $c['title'] ) ) {
				continue; // Never lose the words people already find it by.
			}
			$strong = in_array( $c['pattern'], array( 'keyword', 'keyword_first', 'search_first', 'question', 'local', 'steps', 'howto' ), true );
			$conf   = in_array( $problem, array( 'keyword', 'search' ), true ) ? ( $strong ? 0.86 : 0.8 ) : ( 'short' === $problem ? 0.74 : 0.82 );
			return self::proposal(
				'title',
				$pid,
				$label,
				'_dfseo_title',
				$raw,
				(string) $c['value'],
				$conf,
				$detail . ' ' . $c['why'],
				( 'search' === $problem ? 8.5 : ( 'short' === $problem ? 4.0 : 6.5 ) ) * $weight,
				array(
					'origin'      => 'ai',
					'problem'     => $problem,
					'show_before' => $now,
					'show_after'  => (string) $c['title'],
				)
			);
		}
		return null;
	}

	/**
	 * Would a new title drop the words of the search people find the page by
	 * most ("spf dkim dmarc explained")?
	 *
	 * @param array  $ctx   Page context.
	 * @param string $now   The title now.
	 * @param string $fresh The new title.
	 * @return bool
	 */
	private function loses_search( array $ctx, string $now, string $fresh ): bool {
		foreach ( (array) $ctx['queries'] as $q ) {
			if ( (int) $q['impressions'] < 20 ) {
				continue;
			}
			return DFSEO_AI_Lang::uses( $now, (string) $q['query'] ) && ! DFSEO_AI_Lang::uses( $fresh, (string) $q['query'] );
		}
		return false;
	}

	/**
	 * The Brain's ideas for this page, in the SEO box under the editor —
	 * where people actually write. One tap fills the field; nothing is saved
	 * until the page is. Shown only for fields that are still empty.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function editor_hint( int $post_id ): void {
		$rows = array();
		foreach ( self::queue() as $p ) {
			if ( (int) $p['post'] !== $post_id || ! in_array( $p['type'], array( 'keyword', 'description', 'title' ), true ) ) {
				continue;
			}
			$rows[ $p['type'] ] = $p;
		}
		if ( ! $rows ) {
			return;
		}
		$targets = array(
			'keyword'     => array( '#dfseo_focus_keyword', __( 'Focus keyword', 'dadsfam-seo' ) ),
			'title'       => array( '#dfseo_title', __( 'SEO title', 'dadsfam-seo' ) ),
			'description' => array( '#dfseo_meta_desc', __( 'Meta description', 'dadsfam-seo' ) ),
		);
		echo '<div class="dfb-hint" role="note"><div class="dfb-hint-head"><span class="dfb-hint-dot" aria-hidden="true"></span><strong>' . esc_html__( 'The SEO Brain suggests', 'dadsfam-seo' ) . '</strong><a href="' . esc_url( admin_url( 'admin.php?page=dfseo-brain' ) ) . '">' . esc_html__( 'Why?', 'dadsfam-seo' ) . '</a></div>';
		foreach ( $targets as $type => $t ) {
			if ( empty( $rows[ $type ] ) ) {
				continue;
			}
			$p     = $rows[ $type ];
			$shown = 'title' === $type && ! empty( $p['show_after'] ) ? (string) $p['show_after'] : (string) $p['after'];
			echo '<div class="dfb-hint-row"><span class="dfb-hint-label">' . esc_html( $t[1] ) . '</span><span class="dfb-hint-value">' . esc_html( $shown ) . '</span>';
			echo '<button type="button" class="button button-small dfb-use" data-target="' . esc_attr( $t[0] ) . '" data-value="' . esc_attr( $p['after'] ) . '">' . esc_html__( 'Use it', 'dadsfam-seo' ) . '</button></div>';
		}
		echo '<p class="dfb-hint-note">' . esc_html__( 'Fills the field for you to check. Nothing changes until you save the page.', 'dadsfam-seo' ) . '</p></div>';
	}

	/**
	 * Schema type a page obviously is, from its address, title and content.
	 *
	 * @param WP_Post $post Page.
	 * @return array{0:string,1:float,2:string}|null Type, confidence, reason.
	 */
	public static function guess_schema( WP_Post $post ): ?array {
		// Only types the free plugin outputs completely. FAQPage needs its
		// questions in the markup (PRO adds them), and the blog page is
		// already marked up as a CollectionPage, so neither is proposed.
		$hay = ' ' . preg_replace( '/[^a-z0-9]+/', ' ', strtolower( $post->post_name . ' ' . wp_strip_all_tags( $post->post_title ) ) ) . ' ';
		if ( preg_match( '/ (contact|contact us|get in touch|kontak|kontak ons) /', $hay ) ) {
			return array( 'ContactPage', 0.9, __( 'The page is clearly your contact page, and ContactPage schema tells Google exactly that.', 'dadsfam-seo' ) );
		}
		if ( preg_match( '/ (about|about us|our story|who we are|oor ons) /', $hay ) ) {
			return array( 'AboutPage', 0.85, __( 'The page is clearly your about page, and AboutPage schema tells Google exactly that.', 'dadsfam-seo' ) );
		}
		return null;
	}

	/**
	 * The live page a broken internal link most likely meant.
	 *
	 * @param string $href Broken link.
	 * @return array{0:string,1:float,2:string,3?:string}|null New URL, confidence, title, and how it was found when that needs saying.
	 */
	private function closest_page_for( string $href ): ?array {
		$slug = sanitize_title( basename( trim( (string) wp_parse_url( $href, PHP_URL_PATH ), '/' ) ) );
		if ( '' === $slug ) {
			return null;
		}
		if ( null === $this->slug_index ) {
			global $wpdb;
			$types            = self::post_types();
			$this->slug_index = array();
			$this->slug_stats = array(
				'words' => array(),
				'df'    => array(),
				'type'  => array(),
			);
			if ( $types ) {
				$in  = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
				$sql = "SELECT ID, post_name, post_type FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) AND post_name <> '' ORDER BY ID DESC LIMIT 5000";
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one read of every slug per run; $in is only %s placeholders, prepared here.
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( $sql, $types ) ) as $row ) {
					$this->slug_index[ (string) $row->post_name ]         = (int) $row->ID;
					$this->slug_stats['type'][ (string) $row->post_name ] = (string) $row->post_type;
				}
			}
			foreach ( array_keys( $this->slug_index ) as $name ) {
				$words                                       = self::slug_words( (string) $name );
				$this->slug_stats['words'][ (string) $name ] = $words;
				foreach ( array_keys( $words ) as $w ) {
					$this->slug_stats['df'][ (string) $w ] = (int) ( $this->slug_stats['df'][ (string) $w ] ?? 0 ) + 1;
				}
			}
		}
		// Match by words, not letters: "tactical-vest-pocketbook" is the
		// page "pocketbook-tactical-vest" (same words, new order), never
		// "tactical-vest-shotgun" (more letters in common, wrong product).
		// A typo still matches ("backup-gide" → "backup-guide").
		$want = self::slug_words( $slug );
		if ( ! $want ) {
			return null;
		}
		// An address of nothing but amounts, sizes and packing ("1-x-2-ply-
		// 24-rolls-300-sheets-pack"), or words most of your pages share,
		// says nothing about which page it was: the first page with the
		// same words is a guess. The amounts it names can still find the
		// page that lists them (2.17.3).
		if ( ! $this->has_telling_word( $want ) ) {
			return $this->closest_by_amounts( $href, $slug, $want );
		}
		// Its numbers (2.17.3): "toilet-paper-24-rolls" is not the 12-roll
		// pack, "iphone-13-case" not the iPhone 14 case, "size-7-school-shoes"
		// not size 10. A product with other numbers is another product. An
		// article with other numbers ("best-laptops-2025", "10-tips-…") may
		// be the same one updated: that waits for you.
		$nums   = self::slug_numbers( $slug );
		$sells  = 'product' === self::type_of_address( $href );
		$best   = null;
		$second = 0.0;
		foreach ( $this->slug_index as $name => $id ) {
			$have = $this->slug_stats['words'][ (string) $name ] ?? self::slug_words( (string) $name );
			if ( ! $have ) {
				continue;
			}
			$its = self::slug_numbers( (string) $name );
			if ( $nums && $its && ! self::numbers_within( $nums, $its ) && ( $sells || in_array( (string) ( $this->slug_stats['type'][ (string) $name ] ?? '' ), array( 'product', 'product_variation', 'download' ), true ) ) ) {
				continue;
			}
			// The same numbers decide between two pages with the same words:
			// "online-shops" and its twin "online-shops-2".
			$same = self::numbers_within( $nums, $its ) && self::numbers_within( $its, $nums );

			$hit   = 0;
			$exact = 0;
			foreach ( array_keys( $want ) as $w ) {
				if ( isset( $have[ $w ] ) ) {
					++$hit;
					++$exact;
					continue;
				}
				$tol = strlen( (string) $w ) >= 8 ? 2 : 1;
				foreach ( array_keys( $have ) as $h ) {
					if ( strlen( (string) $w ) >= 4 && abs( strlen( (string) $w ) - strlen( (string) $h ) ) <= $tol && levenshtein( (string) $w, (string) $h ) <= $tol ) {
						++$hit;
						break;
					}
				}
			}
			// A typo only counts next to a word that matches exactly:
			// "backup-gide" is "backup-guide", but "vest" is never "test".
			if ( 0 === $exact ) {
				continue;
			}
			$score = $hit / max( 1, count( $want ) + count( $have ) - $hit );
			$key   = $score + ( $same ? 0.0005 : 0.0 );
			similar_text( $slug, (string) $name, $pct );
			$rank = $key + $pct / 1000000; // Words first, then numbers; letters only break a tie.
			if ( null === $best || $rank > $best['rank'] ) {
				if ( $best ) {
					$second = max( $second, $best['key'] );
				}
				$best = array(
					'id'    => $id,
					'rank'  => $rank,
					'key'   => $key,
					'score' => $score,
					'all'   => $hit >= count( $want ),
					'nums'  => $its,
					'same'  => $same,
				);
			} else {
				$second = max( $second, $key );
			}
		}
		// Every word of the dead address must be on the page it points to,
		// and if two pages fit equally well it is not a guess the Brain makes:
		// not even two that fit perfectly, such as the iPhone 13 and 14 cases
		// for "iphone-case" (2.17.3).
		if ( ! $best || ! $best['all'] || $second >= $best['key'] ) {
			return null;
		}
		$conf = $best['score'] >= 0.999 ? 0.95 : round( 0.6 + 0.3 * $best['score'], 2 );
		// Other numbers, or numbers on one side only ("toilet-paper-24-rolls"
		// and "toilet-paper-rolls"): likely the same thing, but you check it.
		$same = $best['same'];
		if ( ! $same ) {
			$conf = min( $conf, 0.8 );
		}
		$title = (string) get_the_title( $best['id'] );
		return array(
			(string) get_permalink( $best['id'] ),
			$conf,
			$title,
			$same ? '' : sprintf(
				/* translators: 1: numbers in the old address, such as "24", 2: numbers in the page's address, or "none". */
				__( 'The numbers in the two addresses differ (%1$s, and %2$s on that page), so check it is the same thing before you apply it.', 'dadsfam-seo' ),
				$nums ? implode( ', ', $nums ) : __( 'none', 'dadsfam-seo' ),
				$best['nums'] ? implode( ', ', $best['nums'] ) : __( 'none', 'dadsfam-seo' )
			),
		);
	}

	/**
	 * The numbers in an address, in order: "1-x-2-ply-24-rolls" has 1, 2
	 * and 24 (2.17.3).
	 *
	 * @param string $slug Address part.
	 * @return string[]
	 */
	private static function slug_numbers( string $slug ): array {
		$out = array();
		foreach ( (array) preg_split( '/[-_\s]+/', strtolower( urldecode( $slug ) ) ) as $w ) {
			if ( preg_match( '/^\d+$/', (string) $w ) ) {
				$n     = ltrim( (string) $w, '0' );
				$out[] = '' === $n ? '0' : $n;
			}
		}
		return $out;
	}

	/**
	 * Whether every number of one address is in another, each as often:
	 * "wordpress-7-1-1" is not within "wordpress-7-1-2" (2.17.3).
	 *
	 * @param string[] $some  Numbers.
	 * @param string[] $within Numbers.
	 * @return bool
	 */
	private static function numbers_within( array $some, array $within ): bool {
		foreach ( $some as $n ) {
			$at = array_search( $n, $within, true );
			if ( false === $at ) {
				return false;
			}
			unset( $within[ $at ] );
		}
		return true;
	}

	/**
	 * The words of an address, small words and numbers left out, lightly
	 * stemmed ("contact-us" → contact).
	 *
	 * @param string $slug Address part.
	 * @return array<string,bool>
	 */
	private static function slug_words( string $slug ): array {
		$out = array();
		foreach ( (array) preg_split( '/[-_\s]+/', strtolower( urldecode( $slug ) ) ) as $w ) {
			$w = (string) $w;
			if ( '' === $w || is_numeric( $w ) || DFSEO_Brain_Text::is_stop( $w ) ) {
				continue;
			}
			$out[ DFSEO_Brain_Text::stem( $w ) ] = true;
		}
		return $out;
	}

	/**
	 * Whether a word of an address only says how much, what size or how it
	 * is packed: "rolls", "sheets", "500ml", "xl" (2.17.3).
	 *
	 * @param string $w A word as slug_words() gives it.
	 * @return bool
	 */
	private static function is_amount_word( string $w ): bool {
		static $set = null;
		if ( null === $set ) {
			$set = array_flip( self::AMOUNT_WORDS );
		}
		return isset( $set[ $w ] ) || (bool) preg_match( '/^\d/', $w );
	}

	/**
	 * Whether an address has a word that tells its page apart (2.17.3): not
	 * an amount, a size or packing, and not a word most of your addresses
	 * share (your name, "bulk" on a shop where most things come in bulk).
	 *
	 * @param array<string,bool> $want The address's words.
	 * @return bool
	 */
	private function has_telling_word( array $want ): bool {
		$common = max( 5, (int) ceil( 0.1 * count( (array) $this->slug_index ) ) );
		foreach ( array_keys( $want ) as $w ) {
			if ( ! self::is_amount_word( (string) $w ) && (int) ( $this->slug_stats['df'][ (string) $w ] ?? 0 ) <= $common ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The amounts an address names: "1-x-2-ply-24-rolls-300-sheets-pack"
	 * names 2 ply, 24 rolls and 300 sheets; "reed-diffuser-50ml", 50 ml
	 * (2.17.3).
	 *
	 * @param string $slug Address part.
	 * @return array<int,array{label:string,num:string,root:string,re:string}>
	 */
	private static function slug_amounts( string $slug ): array {
		$parts = array_values( array_filter( array_map( 'strval', (array) preg_split( '/[-_\s]+/', strtolower( urldecode( $slug ) ) ) ), 'strlen' ) );
		$out   = array();
		$n     = count( $parts );
		for ( $i = 0; $i < $n; $i++ ) {
			$num  = '';
			$unit = '';
			if ( preg_match( '/^(\d+(?:\.\d+)?)([a-z]+)$/', $parts[ $i ], $m ) ) {
				$num  = $m[1];
				$unit = $m[2];
			} elseif ( preg_match( '/^\d+(?:\.\d+)?$/', $parts[ $i ] ) && $i + 1 < $n && preg_match( '/^[a-z]+$/', $parts[ $i + 1 ] ) ) {
				$num  = $parts[ $i ];
				$unit = $parts[ $i + 1 ];
			}
			$stem = DFSEO_Brain_Text::stem( $unit );
			if ( '' === $num || ! in_array( $stem, self::AMOUNT_UNITS, true ) ) {
				continue;
			}
			// The number and its unit with a space, a dash or nothing between
			// them, singular or plural: 24 rolls, a 24-roll pack, 5 inch.
			$root          = rtrim( $stem, 'e' );
			$label         = $num . ' ' . $unit;
			$out[ $label ] = array(
				'label' => $label,
				'num'   => $num,
				'root'  => '' !== $root ? $root : $stem,
				're'    => '/(?<![\d.,])' . preg_quote( $num, '/' ) . '\s?[-\x{2010}-\x{2015}]?\s?(?:' . preg_quote( $stem, '/' ) . '(?:e?s)?|' . preg_quote( '' !== $root ? $root : $stem, '/' ) . '(?:es)?)(?![\p{L}\p{N}])/iu',
			);
		}
		return array_values( $out );
	}

	/**
	 * The page an address of only amounts and packing meant, found by the
	 * amounts it names (2.17.3): "1-x-2-ply-24-rolls-300-sheets-pack" is
	 * the toilet paper page that lists 24 rolls and 300 sheets, not the
	 * kitchen towel whose address has the words "ply", "rolls", "sheets"
	 * and "pack" too. It needs two amounts or more, all but one of them on
	 * the page, a page of the same kind (a product for a /product/ address),
	 * and no other page that lists as many. Always for you to check.
	 *
	 * @param string             $href Dead address.
	 * @param string             $slug Its last part.
	 * @param array<string,bool> $want Its words.
	 * @return array{0:string,1:float,2:string,3:string}|null New URL, confidence, title, why.
	 */
	private function closest_by_amounts( string $href, string $slug, array $want ): ?array {
		global $wpdb;
		$amounts = self::slug_amounts( $slug );
		if ( count( $amounts ) < 2 ) {
			return null;
		}
		// A /product/ address was a product, not a blog post about the same
		// sizes.
		$kind = self::type_of_address( $href );
		// The pages whose address shares a word with it: the ones whose
		// address names its amounts too first ("2-ply-toilet-paper-24-rolls"
		// before seventy kitchen towels with "2-rolls" and "50-sheets").
		$cands = array();
		foreach ( $this->slug_stats['words'] as $name => $words ) {
			$name   = (string) $name;
			$shared = count( array_intersect_key( $want, (array) $words ) );
			if ( 0 === $shared || ! isset( $this->slug_index[ $name ] ) || ( '' !== $kind && ( $this->slug_stats['type'][ $name ] ?? '' ) !== $kind ) ) {
				continue;
			}
			$in_name = 0;
			foreach ( $amounts as $a ) {
				$in_name += preg_match( $a['re'], str_replace( '-', ' ', $name ) ) ? 1 : 0;
			}
			$cands[ (int) $this->slug_index[ $name ] ] = 100 * $in_name + $shared;
		}
		arsort( $cands );
		$ids = array_map( 'intval', array_keys( array_slice( $cands, 0, 150, true ) ) );
		// And every page whose own text names its most exact amount ("300
		// sheets"), however many look-alikes there are.
		$most = '';
		foreach ( $amounts as $a ) {
			$most = strlen( $a['num'] ) > strlen( $most ) ? $a['num'] : $most;
		}
		foreach ( $amounts as $a ) {
			if ( $a['num'] !== $most ) {
				continue;
			}
			$like  = '%' . $wpdb->esc_like( $a['num'] ) . '%' . $wpdb->esc_like( $a['root'] ) . '%';
			$types = '' !== $kind ? array( $kind ) : self::post_types();
			if ( ! $types ) {
				break;
			}
			$tin = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
			$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($tin) AND ( post_title LIKE %s OR post_excerpt LIKE %s OR post_content LIKE %s ) ORDER BY ID DESC LIMIT 400";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- only for an address that names nothing but amounts; $tin is only %s placeholders, prepared here.
			$found = (array) $wpdb->get_col( $wpdb->prepare( $sql, array_merge( $types, array( $like, $like, $like ) ) ) );
			$ids   = array_values( array_unique( array_merge( $ids, array_map( 'intval', $found ) ) ) );
			break;
		}
		if ( ! $ids ) {
			return null;
		}
		$in  = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		$sql = "SELECT ID, post_title, post_excerpt, post_content FROM {$wpdb->posts} WHERE ID IN ($in)";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one read of the candidates' text, only when an address names nothing but amounts; $in is only %d placeholders, prepared here.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( $sql, $ids ) );
		update_meta_cache( 'post', $ids );
		$best   = null;
		$second = 0;
		foreach ( $rows as $row ) {
			$text = self::amount_text( $row );
			$hits = array();
			foreach ( $amounts as $a ) {
				if ( preg_match( $a['re'], $text ) ) {
					$hits[] = $a['label'];
				}
			}
			if ( null === $best || count( $hits ) > count( $best['hits'] ) ) {
				$second = $best ? max( $second, count( $best['hits'] ) ) : $second;
				$best   = array(
					'id'   => (int) $row->ID,
					'hits' => $hits,
				);
			} else {
				$second = max( $second, count( $hits ) );
			}
		}
		$all = count( $amounts );
		$got = $best ? count( $best['hits'] ) : 0;
		if ( $got < 2 || $got < $all - 1 || $second >= $got ) {
			return null;
		}
		$title = html_entity_decode( wp_strip_all_tags( (string) get_the_title( $best['id'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$words = array();
		foreach ( (array) preg_split( '/[-_\s]+/', strtolower( urldecode( $slug ) ) ) as $w ) {
			if ( preg_match( '/^[a-z]{2,}$/', (string) $w ) && ! DFSEO_Brain_Text::is_stop( (string) $w ) ) {
				$words[ (string) $w ] = true;
			}
		}
		$last = (string) array_pop( $best['hits'] );
		$list = $best['hits'] ? implode( ', ', $best['hits'] ) . ' ' . __( 'and', 'dadsfam-seo' ) . ' ' . $last : $last;
		return array(
			(string) get_permalink( $best['id'] ),
			$got >= $all ? 0.7 : 0.65,
			$title,
			sprintf(
				/* translators: 1: words of the old address, 2: amounts, such as "2 ply, 24 rolls and 300 sheets". */
				__( 'Its words (%1$s) only say how much or how it is packed, and other pages have them too, so the Brain went by the amounts it names: that page lists the same %2$s. Check it is the same thing before you apply it.', 'dadsfam-seo' ),
				implode( ', ', array_keys( $words ) ),
				$list
			),
		);
	}

	/**
	 * The post type an address belongs to, by the base in front of it
	 * ("/product/…" is a product), or '' when it has none (2.17.3).
	 *
	 * @param string $href Address.
	 * @return string
	 */
	private static function type_of_address( string $href ): string {
		$parts = array_values( array_filter( explode( '/', trim( (string) wp_parse_url( $href, PHP_URL_PATH ), '/' ) ), 'strlen' ) );
		if ( count( $parts ) < 2 ) {
			return '';
		}
		foreach ( self::post_types() as $type ) {
			$obj  = get_post_type_object( $type );
			$base = $obj && is_array( $obj->rewrite ) ? trim( (string) ( $obj->rewrite['slug'] ?? '' ), '/' ) : '';
			if ( '' !== $base && 0 === strpos( implode( '/', $parts ) . '/', $base . '/' ) ) {
				return (string) $type;
			}
		}
		return '';
	}

	/**
	 * A page's title, excerpt, text and product details, for finding the
	 * amounts it lists (2.17.3).
	 *
	 * @param object $row A row with ID, post_title, post_excerpt and post_content.
	 * @return string
	 */
	private static function amount_text( $row ): string {
		$text = (string) $row->post_title . "\n" . (string) $row->post_excerpt . "\n" . (string) $row->post_content;
		foreach ( (array) get_post_meta( (int) $row->ID, '_product_attributes', true ) as $attr ) {
			if ( is_array( $attr ) && empty( $attr['is_taxonomy'] ) ) {
				$text .= "\n" . (string) ( $attr['name'] ?? '' ) . ': ' . (string) ( $attr['value'] ?? '' );
			}
		}
		$text = html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return (string) preg_replace( '/\s+/u', ' ', $text );
	}

	/**
	 * Site settings left empty that the Brain can fill from what it knows.
	 *
	 * @param array $pages Learned pages.
	 * @param array $graph Graph.
	 * @param array $model Model.
	 * @return array[]
	 */
	private function setting_proposals( array $pages, array $graph, array $model, array $taken = array() ): array {
		$out  = array();
		$name = trim( html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$logo = '';
		$cl   = (int) get_theme_mod( 'custom_logo' );
		if ( $cl ) {
			$logo = (string) wp_get_attachment_image_url( $cl, 'full' );
		}
		if ( '' === $logo && function_exists( 'get_site_icon_url' ) ) {
			$logo = (string) get_site_icon_url( 512 );
		}

		if ( '' === trim( (string) get_option( 'dfseo_schema_org_name', '' ) ) && '' !== $name ) {
			$out[] = self::proposal( 'setting', 0, __( 'Business name for Google', 'dadsfam-seo' ), 'dfseo_schema_org_name', '', $name, 0.9, __( 'Google shows your business name in results and the knowledge panel. Your site title is the best guess.', 'dadsfam-seo' ), 6 );
		}
		if ( '' === (string) get_option( 'dfseo_schema_org_logo', '' ) && '' !== $logo ) {
			$out[] = self::proposal( 'setting', 0, __( 'Logo for Google', 'dadsfam-seo' ), 'dfseo_schema_org_logo', '', $logo, 0.8, __( 'Your theme already has a logo (or site icon). Telling Google about it lets it show next to your name.', 'dadsfam-seo' ), 5 );
		}
		if ( '' === (string) get_option( 'dfseo_og_default_image', '' ) && '' !== $logo ) {
			$out[] = self::proposal( 'setting', 0, __( 'Picture when shared', 'dadsfam-seo' ), 'dfseo_og_default_image', '', $logo, 0.7, __( 'Pages without their own picture show this one when shared on WhatsApp, Facebook or LinkedIn, instead of a blank box.', 'dadsfam-seo' ), 4 );
		}
		if ( '1' === (string) get_option( 'dfseo_geo_llms_enable', '1' ) && '' === trim( (string) get_option( 'dfseo_geo_llms_summary', '' ) ) && '' !== $name ) {
			// Topics are the keywords of the pages your own links treat as most
			// important, never dates ("september 2026") or loose word pairs.
			$kw_of = array();
			foreach ( $taken as $kw => $kw_pid ) {
				$kw_of[ (int) $kw_pid ] = (string) $kw;
			}
			$by_rank = $graph;
			uasort(
				$by_rank,
				static function ( $a, $b ) {
					return $b[0] <=> $a[0];
				}
			);
			$topics = array();
			// DadsFam AI's topics first: the groups of pages the site is
			// really about, as the pages themselves write them (2.17.0).
			foreach ( class_exists( 'DFSEO_AI_Mind' ) ? DFSEO_AI_Mind::topics() : array() as $t ) {
				// Lower case in the middle of a sentence, except a name its own
				// pages write with a capital ("CachyOS", "Opus") (2.17.1).
				$label = DFSEO_AI_Lang::lower_first( (string) $t['label'], DFSEO_AI_Lang::normal( (string) get_post_field( 'post_content', (int) $t['pillar'], 'raw' ) ) . ' ' . $name );
				if ( (int) $t['size'] < 2 || in_array( $label, $topics, true ) || DFSEO_AI_Mind::weak_phrase( strtolower( $label ) ) ) {
					continue;
				}
				$topics[] = $label;
				if ( count( $topics ) >= 4 ) {
					break;
				}
			}
			foreach ( $topics ? array() : array_keys( $by_rank ) as $rank_pid ) {
				$kw = $kw_of[ (int) $rank_pid ] ?? '';
				if ( '' === $kw || false === strpos( $kw, ' ' ) || in_array( $kw, $topics, true ) ) {
					continue;
				}
				$words = explode( ' ', $kw );
				if ( count( array_filter( $words, array( 'DFSEO_Brain_Text', 'is_dateish' ) ) ) * 2 >= count( $words ) ) {
					continue;
				}
				$topics[] = $kw;
				if ( count( $topics ) >= 4 ) {
					break;
				}
			}
			$tag = trim( html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'description' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			// A tagline that only says the name again ("DadsFam WordPress
			// Plugins: DadsFam WordPress Plugins.") is left out (2.17.1).
			if ( 0 === strcasecmp( rtrim( $tag, '.' ), rtrim( $name, '.' ) ) || preg_match( '/^just another\b/i', $tag ) ) {
				$tag = '';
			}
			$summary = $name . ( '' !== $tag ? ': ' . rtrim( $tag, '.' ) . '.' : '.' );
			if ( $topics ) {
				/* translators: %s: comma-separated topics the site covers. */
				$summary .= ' ' . sprintf( __( 'Topics covered include %s.', 'dadsfam-seo' ), implode( ', ', $topics ) );
			}
			// 0.65: below Autopilot's bar on purpose. What AI assistants are told
			// your site is about is yours to approve.
			$out[] = self::proposal( 'setting', 0, __( 'Site summary for AI assistants (llms.txt)', 'dadsfam-seo' ), 'dfseo_geo_llms_summary', '', $summary, 0.65, __( 'AI assistants read llms.txt to learn what your site is. This summary is built from your site title, tagline and the topics DadsFam AI found your pages are about, biggest first.', 'dadsfam-seo' ), 5 );
		}

		// Thin tag pages (2.13.0). When tags holding one item or none outnumber
		// the real pages, keeping them out of search is the fix: they also
		// leave the sitemap, and visitors can still use them. Reversible, and
		// confident enough for Autopilot.
		if ( ! DFSEO_Content::tags_noindexed() && DFSEO_Content::tag_taxonomies() ) {
			$tags = DFSEO_Content::thin_tag_counts();
			$real = DFSEO_Content::real_content_count();
			if ( $tags['thin'] >= 10 && $tags['thin'] > $real ) {
				$out[] = self::proposal(
					'setting',
					0,
					__( 'Keep thin tag pages out of Google', 'dadsfam-seo' ),
					'dfseo_noindex_tags',
					(string) get_option( 'dfseo_noindex_tags', '' ),
					'1',
					$tags['thin'] > 2 * max( 1, $real ) ? 0.85 : 0.75,
					sprintf(
						/* translators: 1: tag pages with one item or none, 2: real pages. */
						__( '%1$s of your tag pages hold one item or none — more than your %2$s real pages — so most of what Google finds here is near-empty. This tells Google "noindex, follow" on tag pages and takes them out of your sitemap. Visitors can still use them, and Undo puts it back.', 'dadsfam-seo' ),
						number_format_i18n( (int) $tags['thin'] ),
						number_format_i18n( $real )
					),
					8
				);
			}
		}

		// A homepage title that is only the site's name (2.13.0). It is your
		// most valuable title, so the suggestion waits for you (0.65).
		$home = DFSEO_Meta::home_title_state();
		if ( $home['is_site_name'] && 'page' !== $home['source'] && '' !== $name ) {
			$suggest = $this->home_title_suggestion( $name, $taken );
			if ( '' !== $suggest ) {
				$out[] = self::proposal(
					'setting',
					0,
					__( 'Homepage title in Google', 'dadsfam-seo' ),
					'dfseo_home_title',
					(string) get_option( 'dfseo_home_title', '' ),
					$suggest,
					0.65,
					__( 'Your homepage title is only your name, so Google learns nothing from it about what you do. This puts what your homepage is about first and your name last — the shape that ranks.', 'dadsfam-seo' ),
					7
				);
			}
		}
		return $out;
	}

	/**
	 * A homepage title: what the homepage is about first, the name last.
	 *
	 * Built from the front page's focus keyword (or the keyword the Brain is
	 * proposing for it), written the way the page itself writes those words;
	 * failing that, from the site's tagline. Never longer than 60 characters.
	 *
	 * @param string $name  Site name.
	 * @param array  $taken Keyword => post ID, proposals included.
	 * @return string '' when there is nothing good to suggest.
	 */
	private function home_title_suggestion( string $name, array $taken ): string {
		$front = DFSEO_Content::front_page_id();
		$kw    = $front ? DFSEO_Analysis::normalise_text( trim( (string) get_post_meta( $front, '_dfseo_focus_keyword', true ) ) ) : '';
		if ( '' === $kw && $front ) {
			$found = array_search( $front, $taken, true );
			$kw    = false !== $found ? (string) $found : '';
		}
		$sep = ' | ';
		if ( '' !== $kw && ! DFSEO_Meta::says_only_site_name( $kw, $name ) ) {
			$post = $front ? get_post( $front ) : null;
			$text = $post instanceof WP_Post ? self::readable_post( $post )->post_content . ' ' . $post->post_title : '';
			$lead = DFSEO_Brain_Text::title_case_from( $kw, $text );
			$full = $lead . $sep . $name;
			if ( mb_strlen( $full ) <= 60 ) {
				return $full;
			}
			return mb_strlen( $lead ) <= 60 ? $lead : '';
		}
		$tag = trim( html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'description' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( '' !== $tag && false === stripos( $tag, 'Just another WordPress site' ) && ! DFSEO_Meta::says_only_site_name( $tag, $name ) ) {
			$full = rtrim( $tag, '. ' ) . $sep . $name;
			return mb_strlen( $full ) <= 60 ? $full : '';
		}
		return '';
	}

	/**
	 * What the Brain has learned, for the dashboard.
	 *
	 * @param array $pages Learned pages.
	 * @param array $graph Graph.
	 * @param array $seo   SEO fields.
	 * @param array $model Model.
	 * @return array
	 */
	private function insights( array $pages, array $graph, array $seo, array $model ): array {
		// The site's topics as DadsFam AI grouped its pages (2.17.0); the
		// commonest phrases before it has.
		$topics = array();
		foreach ( class_exists( 'DFSEO_AI_Mind' ) ? array_slice( DFSEO_AI_Mind::topics(), 0, 12 ) : array() as $t ) {
			$topics[] = array( (string) $t['label'], (int) $t['size'] );
		}
		if ( ! $topics ) {
			foreach ( (array) $model['df'] as $phrase => $n ) {
				if ( false !== strpos( (string) $phrase, ' ' ) ) {
					$topics[] = array( (string) $phrase, (int) $n );
					if ( count( $topics ) >= 12 ) {
						break;
					}
				}
			}
		}
		$ranked = $graph;
		uasort(
			$ranked,
			static function ( $a, $b ) {
				return $b[0] <=> $a[0];
			}
		);
		$top = array();
		foreach ( array_slice( $ranked, 0, 6, true ) as $id => $g ) {
			$top[] = array( (int) $id, (int) $g[0], (int) $g[1] );
		}

		$front   = (int) get_option( 'page_on_front' );
		$blog    = (int) get_option( 'page_for_posts' );
		$orphans = array();
		// Contact and the policies are linked from the menu or the footer,
		// and are no place to link from (2.17.1).
		$hidden = array_flip( array_merge( DFSEO_Content::hidden_ids(), array_keys( DFSEO_Content::app_pages() ), DFSEO_Content::site_page_ids() ) );
		foreach ( $pages as $id => $p ) {
			if ( $id === $front || $id === $blog || '1' === ( $seo[ $id ]['_dfseo_noindex'] ?? '' ) || isset( $hidden[ (int) $id ] ) ) {
				continue;
			}
			if ( 0 === (int) ( $graph[ $id ][1] ?? 0 ) ) {
				$orphans[] = $id;
			}
		}
		$orphan_rows = array();
		foreach ( array_slice( $orphans, 0, 8 ) as $id ) {
			$sources = array();
			// The pages most like it, by DadsFam AI's map of ideas (2.17.0).
			$near = class_exists( 'DFSEO_AI_Mind' ) ? DFSEO_AI_Mind::similar_pages( (int) $id, 6 ) : array();
			foreach ( $near as $other => $sim ) {
				// Pages that are really alike: a page that shares one idea in
				// passing is no place to link from (2.17.1).
				if ( (int) $other !== (int) $id && $sim >= 0.15 && isset( $pages[ $other ] ) && ! isset( $hidden[ (int) $other ] ) && '1' !== ( $seo[ $other ]['_dfseo_noindex'] ?? '' ) ) {
					$sources[ (int) $other ] = $sim * ( 1 + (int) ( $graph[ $other ][0] ?? 0 ) / 100 );
				}
			}
			if ( ! $sources ) {
				foreach ( $pages as $other => $p ) {
					if ( $other === $id || isset( $hidden[ (int) $other ] ) || '1' === ( $seo[ $other ]['_dfseo_noindex'] ?? '' ) ) {
						continue;
					}
					$sim = DFSEO_Brain_Text::similarity( (array) $pages[ $id ]['fp']['p'], (array) $p['fp']['p'] );
					if ( $sim > 0.02 ) {
						$sources[ $other ] = $sim * ( 1 + (int) ( $graph[ $other ][0] ?? 0 ) / 100 );
					}
				}
			}
			arsort( $sources );
			$orphan_rows[] = array(
				'id'      => $id,
				'from'    => array_map( 'intval', array_slice( array_keys( $sources ), 0, 3 ) ),
				'keyword' => (string) ( $seo[ $id ]['_dfseo_focus_keyword'] ?? '' ),
			);
		}

		$by_kw = array();
		foreach ( $seo as $id => $m ) {
			$k = DFSEO_Analysis::normalise_text( trim( (string) ( $m['_dfseo_focus_keyword'] ?? '' ) ) );
			if ( '' !== $k && isset( $pages[ $id ] ) ) {
				$by_kw[ $k ][] = (int) $id;
			}
		}
		$cannibal = array();
		foreach ( $by_kw as $k => $ids ) {
			if ( count( $ids ) > 1 ) {
				// Which page keeps the keyword (the one Google shows most, then
				// the one your links say matters most), and a keyword of its
				// own for each of the others, from DadsFam AI (2.17.0).
				usort(
					$ids,
					static function ( $a, $b ) use ( $graph ) {
						$ia = class_exists( 'DFSEO_Brain_Demand' ) ? DFSEO_Brain_Demand::impressions_for( (int) $a ) : 0;
						$ib = class_exists( 'DFSEO_Brain_Demand' ) ? DFSEO_Brain_Demand::impressions_for( (int) $b ) : 0;
						return array( $ib, (int) ( $graph[ $b ][0] ?? 0 ) ) <=> array( $ia, (int) ( $graph[ $a ][0] ?? 0 ) );
					}
				);
				$instead = array();
				if ( class_exists( 'DFSEO_AI_Writer' ) && count( $cannibal ) < 8 ) {
					foreach ( array_slice( $ids, 1, 4 ) as $other ) {
						$post = get_post( (int) $other );
						if ( ! $post instanceof WP_Post ) {
							continue;
						}
						foreach ( DFSEO_AI_Writer::keywords( $post, 4 ) as $idea ) {
							if ( empty( $idea['taken'] ) && $idea['phrase'] !== $k ) {
								$instead[] = array(
									'id'      => (int) $other,
									'keyword' => (string) $idea['phrase'],
								);
								break;
							}
						}
					}
				}
				$cannibal[] = array(
					'keyword' => $k,
					'ids'     => array_slice( $ids, 0, 6 ),
					'keep'    => (int) $ids[0],
					'instead' => $instead,
				);
			}
		}

		$by_desc = array();
		foreach ( $seo as $id => $m ) {
			$d = trim( (string) ( $m['_dfseo_meta_desc'] ?? '' ) );
			if ( '' !== $d && isset( $pages[ $id ] ) ) {
				$by_desc[ md5( strtolower( $d ) ) ][] = (int) $id;
			}
		}
		$dupes = array_values(
			array_filter(
				$by_desc,
				static function ( $ids ) {
					return count( $ids ) > 1;
				}
			)
		);

		return array(
			'topics'      => $topics,
			'top_pages'   => $top,
			'orphans'     => $orphan_rows,
			'orphan_n'    => count( $orphans ),
			'cannibal'    => array_slice( $cannibal, 0, 8 ),
			'dupe_descs'  => array_slice( $dupes, 0, 8 ),
			'dupe_titles' => $this->duplicate_titles( $pages, $seo ),
			'near_dupes'  => class_exists( 'DFSEO_AI_Engine' ) ? DFSEO_AI_Engine::near_duplicates( 6, $pages, $graph ) : array(),
			'ai'          => $this->ai_insights(),
			'pages'       => count( $pages ),
			'vocab'       => count( (array) $model['df'] ),
			'words'       => array_sum(
				array_map(
					static function ( $p ) {
						return (int) ( $p['fp']['w'] ?? 0 );
					},
					$pages
				)
			),
		);
	}

	/**
	 * What DadsFam AI knows about the whole site, for the Brain's screen
	 * (2.17.0): its map of ideas, topics and how well each links to its
	 * main page, what works on this site, and the gaps.
	 *
	 * @return array
	 */
	private function ai_insights(): array {
		if ( ! class_exists( 'DFSEO_AI_Engine' ) ) {
			return array();
		}
		$status = DFSEO_AI_Engine::status();
		return array(
			'mind'   => $status['mind'],
			'topics' => array_slice( $status['topics'], 0, 8 ),
			'works'  => DFSEO_AI_Learn::what_works( 3 ),
			'learn'  => array(
				'ready'       => (bool) $status['learn']['ready'],
				'impressions' => (int) $status['learn']['impressions'],
				'pages'       => (int) $status['learn']['pages'],
				'factor'      => (float) $status['learn']['factor'],
			),
			'gaps'   => DFSEO_AI_Engine::gaps( 5 ),
		);
	}

	/**
	 * Things that can quietly wreck a site's search traffic.
	 *
	 * @param array $pages Learned pages.
	 * @param array $graph Graph.
	 * @param array $seo   SEO fields.
	 * @return array[] Each: id, level (critical|warning), title, detail, action.
	 */
	public function watchdog( array $pages = array(), array $graph = array(), array $seo = array() ): array {
		$alerts = array();
		if ( '0' === (string) get_option( 'blog_public', '1' ) ) {
			$alerts[] = array(
				'id'     => 'search_blocked',
				'level'  => 'critical',
				'title'  => __( 'Search engines are being told to stay away', 'dadsfam-seo' ),
				'detail' => __( '"Discourage search engines" is ticked in Settings → Reading, so Google is asked not to list this site at all. That is right for a test site, and a disaster for a live one.', 'dadsfam-seo' ),
				'action' => 'unblock_search',
			);
		}
		if ( '' === (string) get_option( 'permalink_structure', '' ) ) {
			$alerts[] = array(
				'id'     => 'plain_permalinks',
				'level'  => 'warning',
				'title'  => __( 'Your web addresses are plain numbers', 'dadsfam-seo' ),
				'detail' => __( 'Addresses like ?p=123 say nothing to Google or to people. Choose "Post name" in Settings → Permalinks.', 'dadsfam-seo' ),
				'action' => '',
			);
		}
		$others = array(
			'wordpress-seo/wp-seo.php'                    => 'Yoast SEO',
			'seo-by-rank-math/rank-math.php'              => 'Rank Math',
			'all-in-one-seo-pack/all_in_one_seo_pack.php' => 'All in One SEO',
			'autodescription/autodescription.php'         => 'The SEO Framework',
			'wp-seopress/seopress.php'                    => 'SEOPress',
		);
		$active = (array) get_option( 'active_plugins', array() );
		foreach ( $others as $file => $label ) {
			if ( in_array( $file, $active, true ) ) {
				$alerts[] = array(
					'id'     => 'other_seo_' . sanitize_key( $label ),
					'level'  => 'warning',
					/* translators: %s: name of another SEO plugin. */
					'title'  => sprintf( __( '%s is also running', 'dadsfam-seo' ), $label ),
					'detail' => __( 'Two SEO plugins both write titles, descriptions and schema, so pages end up with two of each and Google has to guess. Keep one.', 'dadsfam-seo' ),
					'action' => '',
				);
			}
		}
		// Regional editions (2.13.0): Google ignores the whole hreflang set
		// unless every country site lists the same one, and nothing on this
		// site would otherwise notice when the other one drifts.
		foreach ( DFSEO_Hreflang::twin_report( false ) as $twin ) {
			if ( 'match' === $twin['status'] || 'unreachable' === $twin['status'] ) {
				continue;
			}
			$host     = (string) wp_parse_url( $twin['url'], PHP_URL_HOST );
			$alerts[] = array(
				'id'     => 'hreflang_twin_' . md5( $twin['url'] ),
				'level'  => 'warning',
				/* translators: %s: the other site's name. */
				'title'  => sprintf( __( '%s does not list the same regional editions', 'dadsfam-seo' ), $host ),
				'detail' => 'missing' === $twin['status']
					/* translators: %s: the tags this site shows. */
					? sprintf( __( 'Its homepage has no hreflang tags, so Google ignores the set on both sites. Save the same list there: %s.', 'dadsfam-seo' ), DFSEO_Hreflang::describe( DFSEO_Hreflang::expected_front_set( DFSEO_Hreflang::editions() ) ) )
					/* translators: 1: the tags the other site shows, 2: the tags this site shows. */
					: sprintf( __( 'It shows %1$s; this site shows %2$s. Google ignores the set unless both sites match. Save the same list on both.', 'dadsfam-seo' ), DFSEO_Hreflang::describe( (array) $twin['theirs'] ), DFSEO_Hreflang::describe( DFSEO_Hreflang::expected_front_set( DFSEO_Hreflang::editions() ) ) ),
				'action' => '',
				'url'    => admin_url( 'admin.php?page=dfseo-settings&tab=advanced#dfseo-regional-editions' ),
			);
		}
		// What the live index check found (2.13.0).
		if ( class_exists( 'DFSEO_Live_Check' ) && '1' === (string) get_option( 'blog_public', '1' ) ) {
			$live = DFSEO_Live_Check::data();
			if ( 'noindex' === $live['sitewide'] ) {
				$alerts[] = array(
					'id'     => 'live_sitewide_noindex',
					'level'  => 'critical',
					'title'  => __( 'Your pages are telling Google not to index them', 'dadsfam-seo' ),
					'detail' => __( 'The homepage, or most pages checked, answer "noindex" — and not because of a DadsFam SEO setting. A coming-soon or maintenance mode, a privacy plugin or a theme setting is hiding the site from Google. Switch it off and the Brain will see the change on its next check.', 'dadsfam-seo' ),
					'action' => '',
				);
			} elseif ( 'redirect' === $live['sitewide'] ) {
				$alerts[] = array(
					'id'     => 'live_sitewide_redirect',
					'level'  => 'warning',
					'title'  => __( 'Your pages redirect away from their own addresses', 'dadsfam-seo' ),
					'detail' => __( 'Pages load at a different address than the one WordPress uses for them (http instead of https, or with or without www), so every address in your sitemap and every link redirects first. Make the WordPress Address and Site Address in Settings → General match the address the site really uses.', 'dadsfam-seo' ),
					'action' => '',
					'url'    => admin_url( 'options-general.php' ),
				);
			} else {
				$gone = DFSEO_Live_Check::problems()['gone'];
				if ( $gone ) {
					$alerts[] = array(
						'id'     => 'live_gone',
						'level'  => 'warning',
						'title'  => sprintf(
							/* translators: %d: number of pages. */
							_n( '%d published page does not load', '%d published pages do not load', count( $gone ), 'dadsfam-seo' ),
							count( $gone )
						),
						'detail' => sprintf(
							/* translators: %s: page titles. */
							__( 'Visitors and Google get "not found" at: %s. They are kept out of your sitemap until they load again. Something (a plugin or a redirect rule) is hiding them.', 'dadsfam-seo' ),
							implode( ', ', array_map( 'get_the_title', array_slice( $gone, 0, 5 ) ) )
						),
						'action' => '',
						'post'   => (int) $gone[0],
					);
				}
			}
		}
		// The page doctor (2.15.0): conflicts in the HTML pages really send.
		if ( class_exists( 'DFSEO_Live_Check' ) && '1' === (string) get_option( 'blog_public', '1' ) ) {
			foreach ( self::doctor_alerts( DFSEO_Live_Check::doctor() ) as $alert ) {
				$alerts[] = $alert;
			}
		}
		foreach ( $pages as $id => $p ) {
			if ( '1' === ( $seo[ $id ]['_dfseo_noindex'] ?? '' ) && (int) ( $graph[ $id ][0] ?? 0 ) >= 60 ) {
				$alerts[] = array(
					'id'     => 'noindex_' . $id,
					'level'  => 'warning',
					/* translators: %s: page title. */
					'title'  => sprintf( __( '"%s" is hidden from Google', 'dadsfam-seo' ), $p['title'] ),
					'detail' => __( 'It is one of the pages your own site links to most, but it is set to "noindex". If that is a mistake, untick it on the page.', 'dadsfam-seo' ),
					'action' => '',
					'post'   => (int) $id,
				);
			}
		}
		return $alerts;
	}

	/**
	 * Self-healing 404s (2.15.0): addresses on this site that do not exist
	 * but that people (and Google) keep visiting — old links, bookmarks, a
	 * renamed page — each sent with a 301 to the page it most likely meant.
	 * Needs a log of "not found" visits, such as DadsFam SEO Pro's.
	 *
	 * @return array[]
	 */
	private function redirect_proposals(): array {
		/**
		 * Supply the addresses that answered "not found" lately and have no
		 * redirect yet.
		 *
		 * @since 2.15.0
		 *
		 * @param array|null $rows Null when there is nothing to supply.
		 * @param array      $req  { @type int $days Days to cover. @type int $min_hits Fewest visits. }
		 * @return array|null Rows of { url: string path, hits: int, last: string date }.
		 */
		$rows = apply_filters(
			'dfseo_broken_urls',
			null,
			array(
				'days'     => 30,
				'min_hits' => 2,
			)
		);
		if ( ! is_array( $rows ) ) {
			return array();
		}
		$out = array();
		foreach ( array_slice( $rows, 0, 200 ) as $r ) {
			$path = '/' . ltrim( (string) ( $r['url'] ?? '' ), '/' );
			$hits = (int) ( $r['hits'] ?? 0 );
			if ( $hits < 2 || strlen( $path ) > 200 || ! self::looks_broken( home_url( $path ) ) ) {
				continue; // Not a page address (files, admin, feeds, probes), or one that exists.
			}
			$fix = self::old_slug_target( $path );
			if ( ! $fix ) {
				$fix = $this->closest_page_for( $path );
			}
			if ( ! $fix || untrailingslashit( (string) wp_parse_url( $fix[0], PHP_URL_PATH ) ) === untrailingslashit( $path ) ) {
				continue;
			}
			$out[] = self::proposal(
				'redirect',
				0,
				$path,
				$path,
				'',
				$fix[0],
				$fix[1],
				sprintf(
					/* translators: 1: dead address, 2: visits, 3: page title. */
					_n( '%1$s does not exist, but it was visited %2$d time in the last 30 days (an old link, a bookmark or Google). "%3$s" is the page it most likely meant. A permanent redirect sends visitors, and the old address\'s ranking, there.', '%1$s does not exist, but it was visited %2$d times in the last 30 days (old links, bookmarks or Google). "%3$s" is the page it most likely meant. A permanent redirect sends visitors, and the old address\'s ranking, there.', $hits, 'dadsfam-seo' ),
					$path,
					$hits,
					html_entity_decode( wp_strip_all_tags( (string) $fix[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' )
				) . ( empty( $fix[3] ) ? '' : ' ' . (string) $fix[3] ),
				5 + min( 10.0, 2 * log( 1 + $hits ) ),
				array(
					'target'      => 'redirect',
					'hits'        => $hits,
					'show_before' => __( 'Page not found', 'dadsfam-seo' ),
					'show_after'  => html_entity_decode( wp_strip_all_tags( (string) $fix[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				)
			);
		}
		return $out;
	}

	/**
	 * Internal links for the pages that need them (2.15.0): a page no other
	 * page links to, or only a few do, or one close to page one in Google
	 * gets a link from a page that already mentions its focus keyword —
	 * those words become the link. Each pair of pages is tried once: a link
	 * you undo, turn down or delete is never put back.
	 *
	 * @param array $pages Learned pages.
	 * @param array $graph Rank and links in.
	 * @param array $seo   SEO fields.
	 * @return array[]
	 */
	private function interlink_proposals( array $pages, array $graph, array $seo ): array {
		if ( ! class_exists( 'DFSEO_Brain_Links' ) ) {
			return array();
		}
		$made = array();
		$done = array();
		foreach ( self::journal() as $e ) {
			if ( 'interlink' !== $e['type'] ) {
				continue;
			}
			$done[ (int) $e['object'] . ':' . (int) ( $e['to'] ?? 0 ) ] = true;
			if ( empty( $e['undone'] ) ) {
				$made[ (int) $e['object'] ] = ( $made[ (int) $e['object'] ] ?? 0 ) + 1;
			}
		}
		$out = array();
		foreach ( DFSEO_Brain_Links::find( $pages, $graph, $seo, $made, $done, microtime( true ) + DFSEO_Brain_Links::BUDGET ) as $f ) {
			$out[] = self::proposal(
				'interlink',
				(int) $f['source'],
				html_entity_decode( wp_strip_all_tags( (string) $pages[ $f['source'] ]['title'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'post_content',
				(string) $f['before'],
				(string) $f['after'],
				(float) $f['confidence'],
				(string) $f['reason'],
				(float) $f['impact'],
				array(
					// One idea per pair of pages, whatever words it uses, so
					// "Not this one" means never this link.
					'id'          => substr( md5( 'interlink|' . (int) $f['source'] . '|' . (int) $f['target'] ), 0, 12 ),
					'target'      => 'interlink',
					'to'          => (int) $f['target'],
					'to_url'      => (string) $f['url'],
					'show_before' => (string) $f['context'],
					/* translators: 1: the words that become a link, 2: page they link to. */
					'show_after'  => sprintf( __( '"%1$s" links to "%2$s"', 'dadsfam-seo' ), (string) $f['anchor'], (string) $f['title'] ),
				)
			);
		}
		return $out;
	}

	/**
	 * Pages that go out with the same title (2.15.0): the title each page
	 * really has in Google's results — its own SEO title or the site's title
	 * template filled in — not just its name. Two results with one title
	 * look like the same page, and Google often shows neither well.
	 *
	 * @param array $pages Learned pages.
	 * @param array $seo   SEO fields.
	 * @return array[] Each: title, ids, n.
	 */
	private function duplicate_titles( array $pages, array $seo ): array {
		$tpl    = (string) get_option( 'dfseo_title_template', '%title% %sep% %sitename%' );
		$front  = (int) get_option( 'page_on_front' );
		$vars   = array(
			'%sitename%' => (string) get_bloginfo( 'name' ),
			'%sep%'      => (string) get_option( 'dfseo_separator', '–' ),
			'%tagline%'  => (string) get_bloginfo( 'description' ),
			'%page%'     => '',
		);
		$meta   = class_exists( 'DFSEO_Core' ) && isset( DFSEO_Core::instance()->meta ) ? DFSEO_Core::instance()->meta : null;
		$groups = array();
		$shown  = array();
		foreach ( $pages as $id => $pg ) {
			if ( '1' === (string) ( $seo[ $id ]['_dfseo_noindex'] ?? '' ) ) {
				continue;
			}
			$raw = trim( (string) ( $seo[ $id ]['_dfseo_title'] ?? '' ) );
			if ( '' === $raw ) {
				$raw = (int) $id === $front ? (string) get_option( 'dfseo_home_title', '' ) : $tpl;
				$raw = '' === $raw ? '%sitename%' : $raw;
			}
			if ( ! preg_match( '/%(?!title%|sitename%|sep%|tagline%|page%)[a-z_]+%/', $raw ) ) {
				$title = strtr( $raw, array_merge( $vars, array( '%title%' => (string) $pg['title'] ) ) );
			} elseif ( $meta ) {
				$post = get_post( (int) $id );
				if ( ! $post instanceof WP_Post ) {
					continue;
				}
				$title = $meta->parse_template( $raw, $post ); // Other tokens: the real thing.
			} else {
				continue;
			}
			$title = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
			$key   = DFSEO_Analysis::normalise_text( $title );
			if ( '' === $key ) {
				continue;
			}
			$groups[ $key ][] = (int) $id;
			$shown[ $key ]    = $shown[ $key ] ?? $title;
		}
		$out = array();
		foreach ( $groups as $key => $ids ) {
			if ( count( $ids ) > 1 ) {
				$out[] = array(
					'title' => (string) $shown[ $key ],
					'ids'   => array_slice( $ids, 0, 6 ),
					'n'     => count( $ids ),
				);
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['n'] <=> $a['n'];
			}
		);
		return array_slice( $out, 0, 8 );
	}

	/**
	 * A fresh meta description for pages losing clicks while Google shows
	 * them about as often as before (2.15.0) — the one kind of fall a
	 * description can fix. Written from the page's own words for the search
	 * it is shown for most. The results loop judges it five weeks later and
	 * changes it back if it did not help. A description you wrote yourself
	 * is only ever replaced when you say so.
	 *
	 * @param array $seo SEO fields.
	 * @return array[]
	 */
	private function decay_proposals( array $seo ): array {
		if ( ! class_exists( 'DFSEO_Brain_Demand' ) || ! class_exists( 'DFSEO_Brain_Results' ) ) {
			return array();
		}
		$busy = array();
		$mine = array();
		foreach ( self::journal() as $e ) {
			if ( ! empty( $e['undone'] ) || (int) $e['object'] <= 0 ) {
				continue;
			}
			if ( (int) $e['time'] > time() - 60 * DAY_IN_SECONDS ) {
				$busy[ (int) $e['page'] ] = true; // Still being measured: one change at a time.
			}
			if ( 'description' === $e['type'] ) {
				$mine[ (int) $e['object'] ] = (string) $e['after'];
			}
		}
		$out = array();
		foreach ( DFSEO_Brain_Demand::decay( 20 ) as $row ) {
			$pid = (int) $row['post_id'];
			if ( 'clicks' !== $row['kind'] || isset( $busy[ $pid ] ) || DFSEO_Brain_Results::is_blocked( $pid, 'description' ) ) {
				continue;
			}
			$post = get_post( $pid );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$current = (string) ( $seo[ $pid ]['_dfseo_meta_desc'] ?? get_post_meta( $pid, '_dfseo_meta_desc', true ) );
			$search  = (string) ( $row['searches'][0] ?? '' );
			$keyword = '' !== $search ? $search : DFSEO_Analysis::normalise_text( (string) ( $seo[ $pid ]['_dfseo_focus_keyword'] ?? '' ) );
			$ai      = self::ai_text( 'description', $pid, $pid, $keyword, '' );
			$own     = $ai ? null : $this->ai_description( $post, $keyword );
			if ( $ai ) {
				$desc = array( 'text' => $ai['text'] );
			} elseif ( $own ) {
				$desc = array( 'text' => $own['text'] );
			} elseif ( false === $own ) {
				continue; // Nothing on the page is better than what Google shows now.
			} else {
				$desc = DFSEO_Brain_Text::write_description( self::readable_post( $post ), $keyword, DFSEO_Brain_Results::style_weights() );
			}
			$by_ai = $ai || $own;
			if ( ! $desc || DFSEO_Analysis::normalise_text( $desc['text'] ) === DFSEO_Analysis::normalise_text( $current ) ) {
				continue;
			}
			// Yours: Autopilot leaves it to you. Empty or the Brain's own: it may,
			// unless DadsFam AI itself would wait for you (a cut, a price)
			// (2.17.1).
			$theirs = '' === trim( $current ) || ( $mine[ $pid ] ?? null ) === $current;
			$out[]  = self::proposal(
				'description',
				$pid,
				html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'_dfseo_meta_desc',
				$current,
				$desc['text'],
				$theirs ? ( $own ? min( 0.8, (float) $own['confidence'] ) : 0.8 ) : 0.65,
				sprintf(
					$by_ai
						/* translators: 1: clicks before, 2: clicks now, 3: times shown before, 4: times shown now, 5: the search. */
						? __( 'Clicks fell from %1$d to %2$d in four weeks while Google showed the page about as often (%3$d times, then %4$d). A description written for what people search now can win them back: DadsFam AI wrote this one from your page for "%5$s". The Brain checks the result five weeks later and changes it back if it did not help.', 'dadsfam-seo' )
						/* translators: 1: clicks before, 2: clicks now, 3: times shown before, 4: times shown now, 5: the search. */
						: __( 'Clicks fell from %1$d to %2$d in four weeks while Google showed the page about as often (%3$d times, then %4$d). A description written for what people search now can win them back: this one is taken from your page and answers "%5$s". The Brain checks the result five weeks later and changes it back if it did not help.', 'dadsfam-seo' ),
					(int) $row['before'],
					(int) $row['after'],
					(int) $row['shown'][0],
					(int) $row['shown'][1],
					'' !== $keyword ? $keyword : html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' )
				),
				10,
				$by_ai ? array(
					'from'   => 'search',
					'origin' => 'ai',
				) : array( 'from' => 'search' )
			);
		}
		return $out;
	}

	/**
	 * A page that used to live at this address: WordPress keeps a page's old
	 * slugs when it is renamed.
	 *
	 * @param string $path Dead address.
	 * @return array|null [ url, confidence, title ]
	 */
	private static function old_slug_target( string $path ): ?array {
		global $wpdb;
		$slug = sanitize_title( basename( trim( $path, '/' ) ) );
		if ( '' === $slug ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one indexed look-up per dead address, in a background run.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_old_slug' AND meta_value = %s", $slug ) );
		foreach ( array_map( 'intval', (array) $ids ) as $id ) {
			if ( 'publish' === get_post_status( $id ) && in_array( get_post_type( $id ), self::post_types(), true ) ) {
				return array( (string) get_permalink( $id ), 0.97, (string) get_the_title( $id ) );
			}
		}
		return null;
	}

	/**
	 * The page doctor's findings as alerts, in plain English, with the fix.
	 *
	 * @param array $found From DFSEO_Live_Check::doctor().
	 * @return array[]
	 */
	public static function doctor_alerts( array $found ): array {
		$alerts = array();
		foreach ( $found as $code => $f ) {
			$ids   = array_values( array_unique( array_map( 'intval', (array) $f['pages'] ) ) );
			$n     = count( $ids );
			$names = implode(
				', ',
				array_map(
					static function ( $id ) {
						return 0 === $id ? __( 'your homepage', 'dadsfam-seo' ) : '"' . html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) . '"';
					},
					array_slice( $ids, 0, 3 )
				)
			);
			$ex    = (string) ( $f['example'] ?? '' );
			switch ( $code ) {
				case 'other_seo':
					/* translators: %s: name of the other SEO tool. */
					$title = sprintf( __( '%s is also writing SEO tags on your pages', 'dadsfam-seo' ), $ex );
					/* translators: 1: name of the other SEO tool, 2: pages. */
					$detail = sprintf( __( 'Seen on %2$s. Two SEO tools both write titles, descriptions and schema, so Google gets two of each and has to guess. Switch %1$s off — it may be built into your theme or another plugin.', 'dadsfam-seo' ), $ex, $names );
					$level  = 'critical';
					break;
				case 'canonical_other':
					/* translators: %d: number of pages. */
					$title = sprintf( _n( '%d page tells Google another address is the real one', '%d pages tell Google another address is the real one', $n, 'dadsfam-seo' ), $n );
					/* translators: 1: pages, 2: the address the canonical tag points to. */
					$detail = sprintf( __( 'The canonical tag on %1$s points to %2$s, so Google indexes that address instead. DadsFam SEO did not set it: another plugin or the theme did. If it is a mistake, switch that off; if it is on purpose, set it in the page\'s SEO box so I know.', 'dadsfam-seo' ), $names, $ex );
					$level  = 'critical';
					break;
				case 'canonical_many':
					/* translators: %d: number of pages. */
					$title = sprintf( _n( '%d page has two different canonical tags', '%d pages have two different canonical tags', $n, 'dadsfam-seo' ), $n );
					/* translators: 1: pages, 2: the addresses seen. */
					$detail = sprintf( __( 'On %1$s (%2$s). Google ignores canonical tags that disagree. Another plugin or the theme adds its own: switch that one off.', 'dadsfam-seo' ), $names, $ex );
					$level  = 'warning';
					break;
				case 'canonical_none':
					/* translators: %d: number of pages. */
					$title = sprintf( _n( '%d page has no canonical tag', '%d pages have no canonical tag', $n, 'dadsfam-seo' ), $n );
					/* translators: %s: pages. */
					$detail = sprintf( __( 'On %s. DadsFam SEO prints one, so something removes it: a cache or "optimise HTML" plugin, or another SEO tool. Without it Google may treat an address with tracking tags (?utm=…) as a separate page.', 'dadsfam-seo' ), $names );
					$level  = 'warning';
					break;
				case 'title_many':
					/* translators: %d: number of pages. */
					$title = sprintf( _n( '%d page has two <title> tags', '%d pages have two <title> tags', $n, 'dadsfam-seo' ), $n );
					/* translators: %s: pages. */
					$detail = sprintf( __( 'On %s. Your theme writes its own title as well as the one WordPress prints, and Google often shows the wrong one. Remove the <title> line from the theme\'s header.php, or ask its developer to use WordPress\'s title-tag support.', 'dadsfam-seo' ), $names );
					$level  = 'warning';
					break;
				case 'title_none':
					/* translators: %d: number of pages. */
					$title = sprintf( _n( '%d page has no <title> tag', '%d pages have no <title> tag', $n, 'dadsfam-seo' ), $n );
					/* translators: %s: pages. */
					$detail = sprintf( __( 'On %s. Your theme does not let WordPress print a title, so Google makes one up. Ask its developer to add title-tag support (one line: add_theme_support( \'title-tag\' )).', 'dadsfam-seo' ), $names );
					$level  = 'critical';
					break;
				case 'robots_many':
					/* translators: %d: number of pages. */
					$title = sprintf( _n( '%d page has conflicting robots tags', '%d pages have conflicting robots tags', $n, 'dadsfam-seo' ), $n );
					/* translators: 1: pages, 2: the robots values seen. */
					$detail = sprintf( __( 'On %1$s (%2$s). Google obeys the strictest one. Another plugin or the theme adds its own robots tag: switch it off and set noindex in DadsFam SEO instead.', 'dadsfam-seo' ), $names, $ex );
					$level  = 'warning';
					break;
				case 'desc_many':
					/* translators: %d: number of pages. */
					$title = sprintf( _n( '%d page has two meta descriptions', '%d pages have two meta descriptions', $n, 'dadsfam-seo' ), $n );
					/* translators: %s: pages. */
					$detail = sprintf( __( 'On %s. Another plugin or the theme writes its own description, so Google may show the wrong one. Switch that one off.', 'dadsfam-seo' ), $names );
					$level  = 'warning';
					break;
				case 'schema_dupe':
					/* translators: 1: number of pages, 2: schema types. */
					$title = sprintf( _n( '%1$d page describes the same %2$s twice in its schema', '%1$d pages describe the same %2$s twice in their schema', $n, 'dadsfam-seo' ), $n, $ex );
					/* translators: %s: pages. */
					$detail = sprintf( __( 'On %s. Two descriptions of one product or business can contradict each other (price, rating, address), and Google may drop the rich result. Another plugin or the theme prints its own structured data: switch that off.', 'dadsfam-seo' ), $names );
					$level  = 'warning';
					break;
				case 'og_many':
					/* translators: %d: number of pages. */
					$title = sprintf( _n( '%d page has two sets of social sharing tags', '%d pages have two sets of social sharing tags', $n, 'dadsfam-seo' ), $n );
					/* translators: %s: pages. */
					$detail = sprintf( __( 'On %s. Facebook, WhatsApp and LinkedIn may show the wrong title or picture when the page is shared. Another plugin or the theme adds its own Open Graph tags: switch those off.', 'dadsfam-seo' ), $names );
					$level  = 'info';
					break;
				default:
					continue 2;
			}
			$alerts[] = array(
				'id'     => 'doctor_' . $code,
				'level'  => $level,
				'title'  => $title,
				'detail' => $detail,
				'action' => '',
				'post'   => $ids[0] > 0 ? $ids[0] : 0,
				'pages'  => $ids,
			);
		}
		return $alerts;
	}

	// ─── Acting ────────────────────────────────────────────────────────────

	/**
	 * Autopilot: apply the safe fixes the Brain is sure of and you trust it
	 * with. Never more than 50 in one run.
	 *
	 * @return int Fixes applied.
	 */
	public function act(): int {
		$held    = (array) ( self::feedback()['held'] ?? array() );
		$s       = self::settings();
		$applied = 0;
		foreach ( self::queue() as $p ) {
			if ( $applied >= 50 ) {
				break;
			}
			$type = (string) $p['type'];
			if ( ! in_array( $type, self::AUTO_TYPES, true ) || empty( $s['fixes'][ $type ] ) ) {
				continue;
			}
			if ( '' !== (string) ( $p['source'] ?? '' ) ) {
				continue; // "Change it back" offers are yours to decide.
			}
			if ( (float) $p['confidence'] < ( self::AUTO_CONFIDENCE[ $type ] ?? 0.8 ) || self::trust( $type ) < 0.45 ) {
				continue;
			}
			if ( 'keyword' === $type && false === strpos( trim( (string) $p['after'] ), ' ' ) ) {
				continue; // One word ("policy") is too broad to set without you.
			}
			if ( in_array( (string) $p['id'], $held, true ) ) {
				continue; // Tried before and it would have lowered the score.
			}
			$r = $this->apply( (string) $p['id'], 'autopilot' );
			if ( ! empty( $r['ok'] ) ) {
				++$applied;
			}
		}
		return $applied;
	}

	/**
	 * Apply one queued fix.
	 *
	 * @param string $proposal_id Fix ID.
	 * @param string $by          'you' or 'autopilot'.
	 * @param string $override    Optional replacement value chosen by you.
	 * @return array{ok:bool,message:string,entry?:array}
	 */
	public function apply( string $proposal_id, string $by = 'you', string $override = '' ): array {
		$queue = self::queue();
		$found = null;
		foreach ( $queue as $i => $p ) {
			if ( $p['id'] === $proposal_id ) {
				$found = $p;
				unset( $queue[ $i ] );
				break;
			}
		}
		if ( ! $found ) {
			return array(
				'ok'      => false,
				'message' => __( 'That fix is no longer waiting — it may already be done.', 'dadsfam-seo' ),
			);
		}
		$typed = in_array( $found['type'], array( 'keyword', 'description', 'title', 'alt', 'schema', 'setting' ), true );
		$after = '' !== $override && $typed ? sanitize_text_field( $override ) : (string) $found['after'];
		$cur   = $this->read_value( $found );
		$pre   = 'link' === $found['type'] ? self::href_count( $cur, $after ) : 0;
		if ( 'interlink' === $found['type'] ) {
			// The words must still be there exactly once, and the page must
			// not have a link to that page by now (yours wins).
			$changed = 1 !== substr_count( $cur, (string) $found['before'] ) || DFSEO_Brain_Links::links_to( $cur, (string) ( $found['to_url'] ?? '' ), (int) ( $found['to'] ?? 0 ) );
		} elseif ( 'link' === $found['type'] ) {
			$changed = 0 === self::href_count( $cur, (string) $found['before'] );
		} else {
			$changed = (string) $cur !== (string) $found['before'];
		}
		if ( $changed ) {
			update_option( self::OPT_QUEUE, array_values( $queue ), false );
			return array(
				'ok'      => false,
				'message' => __( 'Left alone: this was changed since the Brain looked at it, and it never overwrites your own work.', 'dadsfam-seo' ),
			);
		}
		$before_score = $found['post'] ? (int) get_post_meta( (int) ( $found['page'] ?? $found['post'] ), '_dfseo_score', true ) : 0;
		$this->write_value( $found, (string) $found['before'], $after );
		$delta = $this->rescore( $found, $before_score );

		// Autopilot never leaves a page worse off. If this change lowered the
		// page's score, the old value goes straight back and the fix waits
		// for you instead — Autopilot will not try it again. A "change it
		// back" offer is exempt: real search results already showed the
		// change did harm, and they outrank the score (2.14.0).
		$from_results = 'results' === (string) ( $found['source'] ?? '' );
		if ( in_array( $by, array( 'autopilot', 'all' ), true ) && $delta < 0 && 'link' !== $found['type'] && ! $from_results ) {
			$this->write_value( $found, $after, (string) $found['before'] );
			$this->rescore( $found, $before_score );
			$fb         = self::feedback();
			$fb['held'] = array_slice( array_values( array_unique( array_merge( (array) ( $fb['held'] ?? array() ), array( (string) $proposal_id ) ) ) ), -500 );
			update_option( self::OPT_FEEDBACK, $fb, false );
			$queue[] = $found;
			update_option( self::OPT_QUEUE, array_values( $queue ), false );
			return array(
				'ok'      => false,
				'message' => __( 'Kept for you: this would have lowered the page\'s score.', 'dadsfam-seo' ),
			);
		}

		$entry = array(
			'id'     => 'j' . substr( md5( $proposal_id . microtime() ), 0, 10 ),
			'time'   => time(),
			'type'   => (string) $found['type'],
			'target' => (string) $found['target'],
			'object' => (int) $found['post'],
			'page'   => (int) ( $found['page'] ?? $found['post'] ),
			'key'    => (string) $found['key'],
			'label'  => (string) ( $found['label'] ?? '' ),
			'before' => (string) $found['before'],
			'after'  => $after,
			'by'     => 'all' === $by ? 'you' : $by,
			'delta'  => $delta,
			'pre'    => $pre,
			'undone' => false,
			'origin' => $from_results ? 'results' : ( 'ai' === (string) ( $found['origin'] ?? '' ) ? 'ai' : '' ),
		);
		// What a person reads in the list, where the raw value is code (2.15.0).
		foreach ( array( 'to', 'show_before', 'show_after' ) as $extra ) {
			if ( isset( $found[ $extra ] ) ) {
				$entry[ $extra ] = $found[ $extra ];
			}
		}
		$journal   = self::journal();
		$journal[] = $entry;
		update_option( self::OPT_JOURNAL, array_slice( $journal, -self::MAX_JOURNAL ), false );
		update_option( self::OPT_QUEUE, array_values( $queue ), false );
		if ( 'interlink' === $found['type'] ) {
			self::never_again( (string) $found['id'] ); // One try per pair of pages.
		}
		if ( in_array( $found['target'], array( 'interlink', 'post' ), true ) && 'post_content' === $found['key'] ) {
			$this->learn_post( (int) $found['post'] ); // Its links changed: the graph should know.
		}
		self::purge( $found );

		if ( class_exists( 'DFSEO_Brain_Results' ) ) {
			if ( $from_results ) {
				DFSEO_Brain_Results::offer_done( $found, 'applied' );
			} else {
				DFSEO_Brain_Results::track( $entry );
			}
		}
		if ( $from_results ) {
			// Changing back is not a vote on this kind of fix: the results
			// already counted against it.
			return array(
				'ok'      => true,
				'message' => __( 'Changed back.', 'dadsfam-seo' ),
				'entry'   => $entry,
			);
		}

		$this->learn_from( 'applied', $found, 'all' === $by ? 'you' : $by, $after );
		$state                           = self::state();
		$state['made'][ $found['type'] ] = (int) ( $state['made'][ $found['type'] ] ?? 0 ) + 1;
		$state['points']                 = (int) ( $state['points'] ?? 0 ) + max( 0, $delta );
		update_option( self::OPT_STATE, $state, false );

		return array(
			'ok'      => true,
			'message' => $delta > 0
				/* translators: %d: score points gained. */
				? sprintf( __( 'Done. The page gained %d points.', 'dadsfam-seo' ), $delta )
				: __( 'Done.', 'dadsfam-seo' ),
			'entry'   => $entry,
		);
	}

	/**
	 * Make a site-setting change you asked for directly (not from the queue)
	 * and put it in the journal, so it can be undone like any other change.
	 *
	 * @param string $type  Fix type for the journal.
	 * @param string $key   Option name.
	 * @param string $value New value.
	 * @param string $label What it is, for people.
	 * @return array{ok:bool,message:string,entry:array}
	 */
	public function record_change( string $type, string $key, string $value, string $label, string $target = 'option' ): array {
		$target = 'option_json' === $target ? 'option_json' : 'option';
		$p      = array(
			'target' => $target,
			'key'    => $key,
			'post'   => 0,
		);
		$before = $this->read_value( $p );
		$this->write_value( $p, $before, $value );
		self::purge( $p );
		$value     = $this->read_value( $p ); // As stored, so undo compares like with like.
		$entry     = array(
			'id'     => 'j' . substr( md5( $key . microtime() ), 0, 10 ),
			'time'   => time(),
			'type'   => $type,
			'target' => $target,
			'object' => 0,
			'page'   => 0,
			'key'    => $key,
			'label'  => $label,
			'before' => $before,
			'after'  => $value,
			'by'     => 'you',
			'delta'  => 0,
			'pre'    => 0,
			'undone' => false,
		);
		$journal   = self::journal();
		$journal[] = $entry;
		update_option( self::OPT_JOURNAL, array_slice( $journal, -self::MAX_JOURNAL ), false );
		if ( class_exists( 'DFSEO_Brain_Results' ) ) {
			DFSEO_Brain_Results::track( $entry );
		}
		return array(
			'ok'      => true,
			'message' => __( 'Done.', 'dadsfam-seo' ),
			'entry'   => $entry,
		);
	}

	/**
	 * Change one field of a page (or a picture's alt text) on your say-so,
	 * from outside the Brain's own suggestions: the AI assistant's "Apply"
	 * (2.17.0). It goes in the journal like any fix, so it can be undone,
	 * the page is re-scored and cleared from the page cache, and real search
	 * results judge it later (kept apart from the Brain's own fixes by its
	 * type, so they never change how far the Brain is trusted).
	 *
	 * @since 2.17.0
	 *
	 * @param string $type    Journal type: ai_title, ai_description,
	 *                        ai_keyword or ai_alt.
	 * @param int    $post_id Page (or picture, for alt text).
	 * @param string $value   New value.
	 * @param array  $extra   { @type string $by 'you' (default). @type int $page The page a picture is on. }
	 * @return array{ok:bool,message:string,entry?:array}
	 */
	public function record_post_change( string $type, int $post_id, string $value, array $extra = array() ): array {
		$keys = array(
			'ai_title'       => '_dfseo_title',
			'ai_description' => '_dfseo_meta_desc',
			'ai_keyword'     => '_dfseo_focus_keyword',
			'ai_alt'         => '_wp_attachment_image_alt',
		);
		$post = get_post( $post_id );
		if ( ! isset( $keys[ $type ] ) || ! $post instanceof WP_Post ) {
			return array(
				'ok'      => false,
				'message' => __( 'That page could not be found.', 'dadsfam-seo' ),
			);
		}
		$value  = 'ai_description' === $type ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		$value  = trim( $value );
		$page   = 'ai_alt' === $type ? (int) ( $extra['page'] ?? 0 ) : $post_id;
		$p      = array(
			'type'   => $type,
			'target' => 'ai_alt' === $type ? 'attachment' : 'post',
			'post'   => $post_id,
			'page'   => $page,
			'key'    => $keys[ $type ],
		);
		$before = $this->read_value( $p );
		if ( $before === $value ) {
			return array(
				'ok'      => false,
				'message' => __( 'It already says exactly that.', 'dadsfam-seo' ),
			);
		}
		$before_score = $page > 0 ? (int) get_post_meta( $page, '_dfseo_score', true ) : 0;
		$this->write_value( $p, $before, $value );
		$delta     = $page > 0 ? $this->rescore( $p, $before_score ) : 0;
		$entry     = array(
			'id'     => 'j' . substr( md5( $type . $post_id . $value . microtime() ), 0, 10 ),
			'time'   => time(),
			'type'   => $type,
			'target' => $p['target'],
			'object' => $post_id,
			'page'   => $page,
			'key'    => $p['key'],
			'label'  => html_entity_decode( wp_strip_all_tags( get_the_title( $page > 0 ? $page : $post_id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'before' => $before,
			'after'  => $value,
			'by'     => 'you',
			'delta'  => $delta,
			'pre'    => 0,
			'undone' => false,
			'origin' => 'ai',
		);
		$journal   = self::journal();
		$journal[] = $entry;
		update_option( self::OPT_JOURNAL, array_slice( $journal, -self::MAX_JOURNAL ), false );
		self::purge( $p );
		if ( class_exists( 'DFSEO_Brain_Results' ) && $page > 0 ) {
			DFSEO_Brain_Results::track( $entry );
		}
		return array(
			'ok'      => true,
			'message' => $delta > 0
				/* translators: %d: score points gained. */
				? sprintf( __( 'Done. The page gained %d points.', 'dadsfam-seo' ), $delta )
				: __( 'Done.', 'dadsfam-seo' ),
			'entry'   => $entry,
		);
	}

	/**
	 * Apply every waiting fix (optionally of one type), in time-boxed
	 * batches so no request can run into the server's time limit: call it
	 * again while 'remaining' is above zero.
	 *
	 * @param string $type   Fix type, or '' for all.
	 * @param float  $budget Seconds to spend; 0 for no limit (command line).
	 * @return array{applied:int,skipped:int,remaining:int}
	 */
	public function apply_all( string $type = '', float $budget = 0.0 ): array {
		$applied  = 0;
		$skipped  = 0;
		$deadline = $budget > 0 ? microtime( true ) + $budget : 0;
		foreach ( self::queue() as $p ) {
			if ( '' !== $type && $p['type'] !== $type ) {
				continue;
			}
			if ( $deadline && microtime( true ) > $deadline ) {
				break;
			}
			$r = $this->apply( (string) $p['id'], 'all' );
			if ( ! empty( $r['ok'] ) ) {
				++$applied;
			} else {
				++$skipped;
			}
		}
		$remaining = 0;
		foreach ( self::queue() as $p ) {
			if ( '' === $type || $p['type'] === $type ) {
				++$remaining;
			}
		}
		return array(
			'applied'   => $applied,
			'skipped'   => $skipped,
			'remaining' => $remaining,
		);
	}

	/**
	 * Turn a fix down. The Brain remembers and does not suggest it again.
	 *
	 * @param string $proposal_id Fix ID.
	 * @return bool
	 */
	public function dismiss( string $proposal_id ): bool {
		$queue = self::queue();
		foreach ( $queue as $i => $p ) {
			if ( $p['id'] === $proposal_id ) {
				unset( $queue[ $i ] );
				update_option( self::OPT_QUEUE, array_values( $queue ), false );
				if ( 'results' === (string) ( $p['source'] ?? '' ) ) {
					// You chose to keep the Brain's change: not a fix turned down.
					if ( class_exists( 'DFSEO_Brain_Results' ) ) {
						DFSEO_Brain_Results::offer_done( $p, 'dismissed' );
					}
					return true;
				}
				$this->learn_from( 'dismissed', $p, 'you', (string) $p['after'] );
				return true;
			}
		}
		return false;
	}

	/**
	 * Never propose this exact fix again (a change real search results
	 * showed did harm, 2.14.0).
	 *
	 * @param string $proposal_id Fix ID.
	 * @return void
	 */
	public static function never_again( string $proposal_id ): void {
		$fb              = self::feedback();
		$fb['dismissed'] = array_slice( array_values( array_unique( array_merge( (array) ( $fb['dismissed'] ?? array() ), array( $proposal_id ) ) ) ), -2000 );
		update_option( self::OPT_FEEDBACK, $fb, false );
		$queue = array_values(
			array_filter(
				self::queue(),
				static function ( $p ) use ( $proposal_id ) {
					return (string) $p['id'] !== $proposal_id;
				}
			)
		);
		update_option( self::OPT_QUEUE, $queue, false );
	}

	/**
	 * Put a fix straight into the queue, without waiting for the next
	 * think (2.14.0: "change it back" offers).
	 *
	 * @param array $p Fix.
	 * @return void
	 */
	public static function enqueue( array $p ): void {
		$queue = self::queue();
		foreach ( $queue as $q ) {
			if ( (string) $q['id'] === (string) $p['id'] ) {
				return;
			}
		}
		array_unshift( $queue, $p );
		update_option( self::OPT_QUEUE, array_slice( $queue, 0, self::MAX_QUEUE ), false );
	}

	/**
	 * Undo one change from the journal. If the value was changed again since,
	 * it is left alone — your later edit wins.
	 *
	 * @param string $entry_id Journal entry ID.
	 * @param bool   $learn    Count it as you undoing the fix (false when the
	 *                         Brain changes something back on real results).
	 * @return array{ok:bool,message:string}
	 */
	public function undo( string $entry_id, bool $learn = true ): array {
		$journal = self::journal();
		foreach ( $journal as $i => $e ) {
			if ( $e['id'] !== $entry_id || ! empty( $e['undone'] ) ) {
				continue;
			}
			$p   = array(
				'type'   => $e['type'],
				'target' => $e['target'],
				'post'   => $e['object'],
				'page'   => $e['page'],
				'key'    => $e['key'],
				'before' => $e['before'],
				'after'  => $e['after'],
			);
			$cur = $this->read_value( $p );
			if ( 'link' === $e['type'] && ! empty( $e['pre'] ) ) {
				// The page already linked to the new address before the fix, so
				// an undo could not tell its own links from yours.
				return array(
					'ok'      => false,
					'message' => __( 'Not undone automatically: this page already linked to that address before the fix. Edit the link on the page if you want it back.', 'dadsfam-seo' ),
				);
			}
			if ( 'interlink' === $e['type'] ) {
				$ok = 1 === substr_count( $cur, (string) $e['after'] );
			} elseif ( 'link' === $e['type'] ) {
				$ok = self::href_count( $cur, (string) $e['after'] ) > 0;
			} else {
				$ok = (string) $cur === (string) $e['after'];
			}
			if ( ! $ok ) {
				return array(
					'ok'      => false,
					'message' => __( 'Not undone: it has been changed again since, and your later change wins.', 'dadsfam-seo' ),
				);
			}
			$this->write_value( $p, (string) $e['after'], (string) $e['before'] );
			$this->rescore( $p, 0 );
			if ( 'post_content' === $p['key'] && in_array( $p['target'], array( 'interlink', 'post' ), true ) ) {
				$this->learn_post( (int) $p['post'] );
			}
			self::purge( $p );
			$journal[ $i ]['undone'] = true;
			update_option( self::OPT_JOURNAL, $journal, false );
			if ( class_exists( 'DFSEO_Brain_Results' ) ) {
				DFSEO_Brain_Results::forget( $entry_id );
			}
			if ( $learn ) {
				$this->learn_from( 'undone', $p, (string) $e['by'], (string) $e['after'] );
			}
			$state                       = self::state();
			$state['made'][ $e['type'] ] = max( 0, (int) ( $state['made'][ $e['type'] ] ?? 0 ) - 1 );
			$state['points']             = max( 0, (int) ( $state['points'] ?? 0 ) - max( 0, (int) $e['delta'] ) );
			update_option( self::OPT_STATE, $state, false );
			return array(
				'ok'      => true,
				'message' => __( 'Undone — put back exactly as it was.', 'dadsfam-seo' ),
			);
		}
		return array(
			'ok'      => false,
			'message' => __( 'Nothing to undo there.', 'dadsfam-seo' ),
		);
	}

	/**
	 * Undo everything the Brain has done, newest first.
	 *
	 * @return array{undone:int,kept:int}
	 */
	public function undo_all(): array {
		$undone = 0;
		$kept   = 0;
		foreach ( array_reverse( self::journal() ) as $e ) {
			if ( ! empty( $e['undone'] ) ) {
				continue;
			}
			$r = $this->undo( (string) $e['id'] );
			if ( $r['ok'] ) {
				++$undone;
			} else {
				++$kept;
			}
		}
		return array(
			'undone' => $undone,
			'kept'   => $kept,
		);
	}

	/**
	 * Current value a fix would change.
	 *
	 * @param array $p Fix.
	 * @return string
	 */
	private function read_value( array $p ): string {
		switch ( $p['target'] ) {
			case 'redirect':
				/**
				 * Where an address redirects to now ('' for nowhere).
				 *
				 * @since 2.15.0
				 *
				 * @param string $target Target address.
				 * @param string $source Address (a path on this site).
				 */
				return (string) apply_filters( 'dfseo_redirect_target', '', (string) $p['key'] );
			case 'interlink':
				return (string) get_post_field( 'post_content', (int) $p['post'], 'raw' );
			case 'option':
				return (string) get_option( $p['key'], '' );
			case 'option_json':
				// A list setting (such as the sitemap's taxonomies), kept in
				// the journal as JSON so it can be put back exactly (2.13.0).
				return (string) wp_json_encode( array_values( array_map( 'strval', (array) get_option( $p['key'], array() ) ) ) );
			case 'attachment':
			case 'post':
				if ( 'post_content' === $p['key'] ) {
					return (string) get_post_field( 'post_content', (int) $p['post'], 'raw' );
				}
				return (string) get_post_meta( (int) $p['post'], (string) $p['key'], true );
		}
		return '';
	}

	/**
	 * Write a fix (or its undo). Content is changed with an exact
	 * find-and-replace written straight to the database: going through
	 * wp_update_post() from a background run would pass the page through
	 * the HTML filter for users without unfiltered_html and could strip
	 * embeds the owner put there.
	 *
	 * @param array  $p    Fix.
	 * @param string $from Value now.
	 * @param string $to   Value to write.
	 */
	private function write_value( array $p, string $from, string $to ): void {
		global $wpdb;
		switch ( $p['target'] ) {
			case 'redirect':
				if ( '' === $to ) {
					/**
					 * Remove the redirect the SEO Brain made for an address.
					 *
					 * @since 2.15.0
					 *
					 * @param string $source Address (a path on this site).
					 * @param string $target Where it redirected to.
					 */
					do_action( 'dfseo_delete_redirect', (string) $p['key'], $from );
				} else {
					/**
					 * Make a permanent redirect for an address.
					 *
					 * @since 2.15.0
					 *
					 * @param string $source Address (a path on this site).
					 * @param string $target Where to send it.
					 * @param string $note   Why, for the redirects list.
					 */
					do_action( 'dfseo_create_redirect', (string) $p['key'], $to, __( 'Added by the SEO Brain', 'dadsfam-seo' ) );
				}
				break;
			case 'interlink':
				// The few words around the link, swapped exactly once.
				$content = (string) get_post_field( 'post_content', (int) $p['post'], 'raw' );
				if ( '' !== $from && 1 === substr_count( $content, $from ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- exact replacement; see the method comment for why not wp_update_post().
					$wpdb->update( $wpdb->posts, array( 'post_content' => str_replace( $from, $to, $content ) ), array( 'ID' => (int) $p['post'] ) );
					clean_post_cache( (int) $p['post'] );
				}
				break;
			case 'option':
				update_option( (string) $p['key'], $to );
				break;
			case 'option_json':
				$list = json_decode( $to, true );
				update_option( (string) $p['key'], is_array( $list ) ? array_values( array_map( 'strval', $list ) ) : array() );
				break;
			case 'attachment':
			case 'post':
				if ( 'post_content' === $p['key'] ) {
					$content = (string) get_post_field( 'post_content', (int) $p['post'], 'raw' );
					$new     = str_replace(
						array( 'href="' . $from . '"', "href='" . $from . "'" ),
						array( 'href="' . $to . '"', "href='" . $to . "'" ),
						$content
					);
					if ( $new !== $content ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- exact link replacement; see the method comment for why not wp_update_post().
						$wpdb->update( $wpdb->posts, array( 'post_content' => $new ), array( 'ID' => (int) $p['post'] ) );
						clean_post_cache( (int) $p['post'] );
					}
				} elseif ( '' === $to ) {
					delete_post_meta( (int) $p['post'], (string) $p['key'] );
				} else {
					update_post_meta( (int) $p['post'], (string) $p['key'], $to );
				}
				break;
		}
	}

	/**
	 * Clear a page the Brain just changed from the page cache, so visitors
	 * and Google see the change now rather than when the cached copy runs
	 * out (2.15.0). Works with DadsFam Cache and the common caching
	 * plugins; anything else can listen for 'dfseo_page_changed'.
	 *
	 * @param array $p The fix, or the journal entry being undone.
	 * @return void
	 */
	private static function purge( array $p ): void {
		$id = (int) ( $p['page'] ?? $p['post'] ?? 0 );
		if ( 'redirect' === (string) ( $p['target'] ?? '' ) ) {
			$url = home_url( (string) $p['key'] ); // A cached "not found" page would hide the new redirect.
		} elseif ( $id > 0 ) {
			$url = (string) get_permalink( $id );
		} elseif ( in_array( (string) ( $p['key'] ?? '' ), array( 'dfseo_home_title', 'dfseo_home_description' ), true ) ) {
			$url = home_url( '/' );
		} else {
			return; // A site-wide setting: cached pages catch up on their own.
		}
		if ( '' === $url ) {
			return;
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( class_exists( 'DadsFam_Cache_Manager' ) && is_callable( array( 'DadsFam_Cache_Manager', 'purge_url' ) ) ) {
			DadsFam_Cache_Manager::purge_url( '' === $path ? '/' : $path );
		}
		if ( $id > 0 ) {
			if ( function_exists( 'rocket_clean_post' ) ) {
				rocket_clean_post( $id );
			}
			if ( function_exists( 'w3tc_flush_post' ) ) {
				w3tc_flush_post( $id );
			}
			if ( function_exists( 'wpsc_delete_post_cache' ) ) {
				wpsc_delete_post_cache( $id );
			}
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own purge hook.
			do_action( 'litespeed_purge_post', $id );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Cache Enabler's own purge hook.
			do_action( 'cache_enabler_clear_page_cache_by_post', $id );
		} else {
			if ( function_exists( 'rocket_clean_files' ) ) {
				rocket_clean_files( array( $url ) );
			}
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own purge hook.
			do_action( 'litespeed_purge_url', $url );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Cache Enabler's own purge hook.
			do_action( 'cache_enabler_clear_page_cache_by_url', $url );
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache( $url );
		}
		/**
		 * A page changed by the SEO Brain (or put back by an undo), for
		 * caches and tools that keep a copy of it.
		 *
		 * @since 2.15.0
		 *
		 * @param int    $post_id The page, or 0 for an address that is not a post.
		 * @param string $url     Its address.
		 */
		do_action( 'dfseo_page_changed', $id, $url );
	}

	/**
	 * How many links in some HTML point at exactly this address.
	 *
	 * @param string $html HTML.
	 * @param string $href Link target.
	 * @return int
	 */
	private static function href_count( string $html, string $href ): int {
		return substr_count( $html, 'href="' . $href . '"' ) + substr_count( $html, "href='" . $href . "'" );
	}

	/**
	 * Re-score the page a fix touched and return the change in score.
	 *
	 * @param array $p      Fix.
	 * @param int   $before Score before.
	 * @return int
	 */
	private function rescore( array $p, int $before ): int {
		$page = (int) ( $p['page'] ?? $p['post'] ?? 0 );
		if ( $page <= 0 || ! class_exists( 'DFSEO_Analysis' ) ) {
			return 0;
		}
		( new DFSEO_Analysis() )->update_post_score( $page );
		return (int) get_post_meta( $page, '_dfseo_score', true ) - $before;
	}

	// ─── Learning from you ─────────────────────────────────────────────────

	/**
	 * Record a decision. Applied fixes build trust in their type; dismissed
	 * and undone ones lower it (an undo of something Autopilot did counts
	 * double). A dismissed keyword is never suggested for that page again,
	 * and accepted keywords teach the Brain which phrase lengths you like.
	 *
	 * @param string $what  applied|dismissed|undone.
	 * @param array  $p     The fix.
	 * @param string $by    you|autopilot.
	 * @param string $value The value involved.
	 */
	private function learn_from( string $what, array $p, string $by, string $value ): void {
		$fb   = self::feedback();
		$type = (string) $p['type'];
		if ( ! isset( $fb['types'][ $type ] ) ) {
			$fb['types'][ $type ] = array(
				'applied'   => 0,
				'dismissed' => 0,
				'undone'    => 0,
			);
		}
		if ( 'applied' === $what && 'you' === $by ) {
			++$fb['types'][ $type ]['applied'];
		} elseif ( 'dismissed' === $what ) {
			++$fb['types'][ $type ]['dismissed'];
			$fb['dismissed'][] = (string) $p['id'];
			$fb['dismissed']   = array_slice( array_unique( $fb['dismissed'] ), -2000 );
		} elseif ( 'undone' === $what ) {
			$fb['types'][ $type ]['undone'] += ( 'autopilot' === $by ? 2 : 1 );
		}
		if ( 'keyword' === $type ) {
			$len = min( 4, substr_count( trim( $value ), ' ' ) + 1 );
			$cur = (float) ( $fb['len_pref'][ $len ] ?? 1.0 );
			if ( 'applied' === $what && 'you' === $by ) {
				$fb['len_pref'][ $len ] = min( 1.3, $cur + 0.05 );
			} elseif ( 'applied' !== $what ) {
				$fb['len_pref'][ $len ] = max( 0.7, $cur - 0.05 );
				$pid                    = (int) $p['post'];
				$fb['rejected'][ $pid ] = array_slice( array_unique( array_merge( (array) ( $fb['rejected'][ $pid ] ?? array() ), array( $value ) ) ), -10 );
			}
		}
		$fb['decisions'] = (int) ( $fb['decisions'] ?? 0 ) + ( 'you' === $by || 'applied' !== $what ? 1 : 0 );
		update_option( self::OPT_FEEDBACK, $fb, false );
	}

	/**
	 * Forget what was learned about how much you trust some fix types, so
	 * they start again at 0.5. Used when a release changes how those fixes
	 * are made: lessons learned from the old way no longer apply.
	 *
	 * @param string[] $types Fix types.
	 */
	public static function reset_trust( array $types ): void {
		$fb = self::feedback();
		foreach ( $types as $type ) {
			unset( $fb['types'][ $type ] );
		}
		update_option( self::OPT_FEEDBACK, $fb, false );
	}

	/**
	 * How much the Brain is trusted with a type of fix, 0–1 (starts at 0.5).
	 *
	 * Built from what you did with its fixes (applied, turned down, undone)
	 * and, since 2.14.0, from what real search results showed: a change that
	 * earned more clicks counts like one you applied, one that cost clicks
	 * like one you undid.
	 *
	 * @param string $type Fix type.
	 * @return float
	 */
	public static function trust( string $type ): float {
		$fb = self::feedback();
		$t  = (array) ( $fb['types'][ $type ] ?? array() );
		$a  = (float) ( $t['applied'] ?? 0 );
		$d  = (float) ( $t['dismissed'] ?? 0 );
		$u  = (float) ( $t['undone'] ?? 0 );
		$o  = class_exists( 'DFSEO_Brain_Results' ) ? DFSEO_Brain_Results::outcomes( $type ) : array(
			'helped' => 0.0,
			'hurt'   => 0.0,
		);
		return round( ( $a + $o['helped'] + 1 ) / ( $a + $o['helped'] + $d + 2 * $u + 2 * $o['hurt'] + 2 ), 2 );
	}

	// ─── Read helpers ──────────────────────────────────────────────────────

	/**
	 * Text a developer's own writer supplies for a fix the Brain is about to
	 * suggest, used in place of DadsFam AI's (2.17.0). Nothing in DadsFam SEO
	 * uses it: it is a hook for sites that want their own wording.
	 *
	 * @param string $field   'description' or 'alt'.
	 * @param int    $subject Page, or the picture for alt text.
	 * @param int    $page    The page.
	 * @param string $keyword What the page is found for, normalised.
	 * @param string $own     The Brain's own text, or ''.
	 * @return array|null { text, confidence, reason, decorative }
	 */
	private static function ai_text( string $field, int $subject, int $page, string $keyword, string $own ): ?array {
		/**
		 * Text the AI wrote for one of the Brain's fixes.
		 *
		 * @since 2.17.0
		 *
		 * @param array|null $text   Null, or { text: string, confidence: float, reason: string, decorative?: bool }.
		 * @param string     $field  'description' or 'alt'.
		 * @param int        $subject Post ID, or the attachment ID for alt text.
		 * @param int        $page   The page.
		 * @param array      $ctx    { keyword: string, own: string }.
		 */
		$ai = apply_filters(
			'dfseo_brain_ai_text',
			null,
			$field,
			$subject,
			$page,
			array(
				'keyword' => $keyword,
				'own'     => $own,
			)
		);
		if ( ! is_array( $ai ) ) {
			return null;
		}
		$text = trim( sanitize_text_field( (string) ( $ai['text'] ?? '' ) ) );
		if ( 'alt' === $field && ! empty( $ai['decorative'] ) ) {
			return array(
				'text'       => '',
				'confidence' => 0.0,
				'reason'     => '',
				'decorative' => true,
			);
		}
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
		if ( '' === $text || ( 'description' === $field && ( $len < 70 || $len > 170 ) ) || ( 'alt' === $field && $len > 140 ) ) {
			return null;
		}
		return array(
			'text'       => $text,
			'confidence' => max( 0.0, min( 0.95, (float) ( $ai['confidence'] ?? 0.8 ) ) ),
			'reason'     => sanitize_text_field( (string) ( $ai['reason'] ?? '' ) ),
			'decorative' => false,
		);
	}

	/**
	 * A focus keyword that would lower the page's own score waits for you
	 * (2.17.3). A keyword the page does not use yet fails the keyword checks
	 * that no keyword at all counts half, so Autopilot would make the page
	 * score worse. Once the description or title uses it, it goes ahead.
	 * Only keywords Autopilot would apply are checked: one more run of the
	 * page's checks each.
	 *
	 * @param WP_Post $post       The page.
	 * @param string  $phrase     The keyword.
	 * @param float   $confidence Its confidence.
	 * @param string  $reason     Why it was picked.
	 * @return array{0:float,1:string} The confidence and the reason.
	 */
	private static function keyword_cost( WP_Post $post, string $phrase, float $confidence, string $reason ): array {
		if ( $confidence < self::AUTO_CONFIDENCE['keyword'] || ! class_exists( 'DFSEO_AI_Writer' ) ) {
			return array( $confidence, $reason );
		}
		$score = DFSEO_AI_Writer::keyword_score( $post, $phrase );
		if ( null === $score || $score['with'] >= $score['without'] ) {
			return array( $confidence, $reason );
		}
		return array(
			min( $confidence, 0.55 ),
			/* translators: 1: the page's score now, 2: its score with the keyword. */
			trim( $reason . ' ' . sprintf( __( 'The page does not use it enough yet: setting it would take its score from %1$d to %2$d, so it waits until the title or description uses it.', 'dadsfam-seo' ), $score['without'], $score['with'] ) ),
		);
	}

	/**
	 * A fix, ready for the queue.
	 *
	 * @param string $type       Fix type.
	 * @param int    $post       Object ID (post, attachment, or 0 for a setting).
	 * @param string $label      What it is about, for people.
	 * @param string $key        Meta key / option name / post_content.
	 * @param string $before     Value now.
	 * @param string $after      Value to write.
	 * @param float  $confidence 0–1.
	 * @param string $reason     Why, in plain English.
	 * @param float  $impact     Rough score impact, for ordering.
	 * @param array  $extra      Anything else to keep.
	 * @return array
	 */
	private static function proposal( string $type, int $post, string $label, string $key, string $before, string $after, float $confidence, string $reason, float $impact, array $extra = array() ): array {
		return array_merge(
			array(
				'id'         => substr( md5( $type . '|' . $post . '|' . $key . '|' . $before . '|' . $after ), 0, 12 ),
				'type'       => $type,
				'target'     => 0 === $post ? 'option' : 'post',
				'post'       => $post,
				'label'      => $label,
				'key'        => $key,
				'before'     => $before,
				'after'      => $after,
				'confidence' => round( $confidence, 2 ),
				'reason'     => $reason,
				'priority'   => round( $impact * ( 0.5 + $confidence ) * ( 0.5 + self::trust( $type ) ), 3 ),
				'found'      => time(),
			),
			$extra
		);
	}

	/**
	 * The learned model (always a complete one).
	 *
	 * @return array{df:array,docs:int,built:int,passes:int}
	 */
	public static function model(): array {
		$m = get_option( self::OPT_MODEL, array() );
		$m = is_array( $m ) ? $m : array();
		return array_merge(
			array(
				'df'     => array(),
				'docs'   => 0,
				'built'  => 0,
				'passes' => 0,
			),
			$m
		);
	}

	/**
	 * Rank and inbound links per page.
	 *
	 * @return array
	 */
	public static function graph(): array {
		$g = get_option( self::OPT_GRAPH, array() );
		return is_array( $g ) ? $g : array();
	}

	/**
	 * Fixes waiting.
	 *
	 * @return array[]
	 */
	public static function queue(): array {
		$q = get_option( self::OPT_QUEUE, array() );
		return is_array( $q ) ? array_values( $q ) : array();
	}

	/**
	 * Changes made, oldest first.
	 *
	 * @return array[]
	 */
	public static function journal(): array {
		$j = get_option( self::OPT_JOURNAL, array() );
		return is_array( $j ) ? array_values( $j ) : array();
	}

	/**
	 * What the Brain has learned from you.
	 *
	 * @return array
	 */
	public static function feedback(): array {
		$f = get_option( self::OPT_FEEDBACK, array() );
		return is_array( $f ) ? $f : array();
	}

	/**
	 * Stats, insights and alerts.
	 *
	 * @return array
	 */
	public static function state(): array {
		$s = get_option( self::OPT_STATE, array() );
		return is_array( $s ) ? $s : array();
	}

	/**
	 * How well the Brain knows the site, 0–100: pages read, vocabulary
	 * learned, and how much you have taught it.
	 *
	 * @return int
	 */
	public static function readiness(): int {
		$p     = self::instance()->progress();
		$model = self::model();
		$fb    = self::feedback();
		$read  = $p['total'] > 0 ? min( 1, $p['learned'] / $p['total'] ) : 0;
		$vocab = min( 1, count( (array) $model['df'] ) / 600 );
		$teach = min( 1, (int) ( $fb['decisions'] ?? 0 ) / 15 );
		$done  = $model['built'] ? 1 : 0.6;
		return (int) round( 100 * ( 0.6 * $read * $done + 0.25 * $vocab + 0.15 * $teach ) );
	}

	/**
	 * Everything the dashboard and the abilities show, in one structure.
	 *
	 * @return array
	 */
	public static function snapshot(): array {
		$queue  = self::queue();
		$counts = array_fill_keys( self::FIX_TYPES, 0 );
		foreach ( $queue as $p ) {
			$counts[ $p['type'] ] = ( $counts[ $p['type'] ] ?? 0 ) + 1;
		}
		$trust = array();
		foreach ( self::FIX_TYPES as $t ) {
			$trust[ $t ] = self::trust( $t );
		}
		$state = self::state();
		$model = self::model();
		return array(
			'settings'   => self::settings(),
			'readiness'  => self::readiness(),
			'progress'   => self::instance()->progress(),
			'model'      => array(
				'docs'   => (int) $model['docs'],
				'vocab'  => count( (array) $model['df'] ),
				'built'  => (int) $model['built'],
				'passes' => (int) $model['passes'],
			),
			'waiting'    => count( $queue ),
			'counts'     => $counts,
			'trust'      => $trust,
			'made'       => (array) ( $state['made'] ?? array() ),
			'points'     => (int) ( $state['points'] ?? 0 ),
			'alerts'     => (array) ( $state['alerts'] ?? array() ),
			'insights'   => (array) ( $state['insights'] ?? array() ),
			'last_cycle' => (int) ( $state['last_cycle'] ?? 0 ),
			'last_think' => (int) ( $state['last_think'] ?? 0 ),
			'live_check' => self::live_summary(),
			'results'    => class_exists( 'DFSEO_Brain_Results' ) ? DFSEO_Brain_Results::summary() : array(),
			'demand'     => class_exists( 'DFSEO_Brain_Demand' ) ? DFSEO_Brain_Demand::summary() : array(),
		);
	}

	/**
	 * What the live index check has found, in short (2.13.0).
	 *
	 * @return array
	 */
	public static function live_summary(): array {
		if ( ! class_exists( 'DFSEO_Live_Check' ) ) {
			return array();
		}
		$d   = DFSEO_Live_Check::data();
		$out = array(
			'pages_read'     => (int) $d['checked'],
			'full_passes'    => (int) $d['passes'],
			'sitewide'       => (string) $d['sitewide'],
			'left_out'       => array(),
			'could_not_read' => count( DFSEO_Live_Check::problems()['unreachable'] ),
		);
		foreach ( DFSEO_Live_Check::problems() as $why => $ids ) {
			if ( 'unreachable' === $why ) {
				continue;
			}
			foreach ( $ids as $id ) {
				$out['left_out'][] = array(
					'post_id' => (int) $id,
					'title'   => html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
					'why'     => $why,
				);
			}
		}
		return $out;
	}

	/**
	 * Everything the Brain knows about one page — for the page view and AI
	 * assistants: its phrases, the keyword it would pick and why, a ready
	 * description, key takeaways, question headings worth adding, and the
	 * pages it should link to.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	public function page_insight( int $post_id ): ?array {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return null;
		}
		$fp = $this->learn_post( $post_id );
		if ( ! $fp ) {
			return null;
		}
		$model  = self::model();
		$fb     = self::feedback();
		$ranked = DFSEO_Brain_Text::rank_keyphrases( $fp, (array) $model['df'], (int) $model['docs'], array(), (array) ( $fb['len_pref'] ?? array() ) );
		$kw     = DFSEO_Analysis::normalise_text( (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true ) );
		$ai     = $this->ai_page_insight( $post );
		$post   = self::readable_post( $post );
		$desc   = $ai ? null : DFSEO_Brain_Text::write_description( $post, '' !== $kw ? $kw : (string) ( $ranked[0]['phrase'] ?? '' ), class_exists( 'DFSEO_Brain_Results' ) ? DFSEO_Brain_Results::style_weights() : array() );
		$graph  = self::graph();

		// The pages most like it, by DadsFam AI's map of ideas (2.17.0).
		$related = class_exists( 'DFSEO_AI_Mind' ) ? DFSEO_AI_Mind::similar_pages( $post_id, 5 ) : array();
		if ( ! $related ) {
			foreach ( $this->load_pages() as $id => $p ) {
				if ( $id === $post_id ) {
					continue;
				}
				$sim = DFSEO_Brain_Text::similarity( (array) $fp['p'], (array) $p['fp']['p'] );
				if ( $sim > 0.02 ) {
					$related[ $id ] = $sim;
				}
			}
		}
		arsort( $related );
		$links = array();
		foreach ( array_slice( $related, 0, 5, true ) as $id => $sim ) {
			$links[] = array(
				'id'      => (int) $id,
				'title'   => get_the_title( $id ),
				'url'     => get_permalink( $id ),
				'similar' => round( $sim, 2 ),
				'linked'  => in_array( (int) $id, (array) ( $fp['l'] ?? array() ), true ),
			);
		}
		return array(
			'post_id'     => $post_id,
			'title'       => get_the_title( $post_id ),
			'keyword'     => $kw,
			'suggested'   => array_slice( $ranked, 0, 5 ),
			'description' => $ai ? (string) ( $ai['descriptions'][0]['text'] ?? '' ) : ( $desc ? $desc['text'] : '' ),
			'takeaways'   => $ai ? (array) $ai['takeaways'] : DFSEO_Brain_Text::summarise( $post, (array) $model['df'], (int) $model['docs'] ),
			'questions'   => $ai ? array_column( (array) $ai['questions'], 'question' ) : DFSEO_Brain_Text::question_ideas( array_column( $ranked, 'phrase' ), (string) $post->post_content ),
			'ai'          => $ai,
			'related'     => $links,
			'rank'        => (int) ( $graph[ $post_id ][0] ?? 0 ),
			'inbound'     => (int) ( $graph[ $post_id ][1] ?? 0 ),
			'words'       => (int) ( $fp['w'] ?? 0 ),
			'broken'      => array_values( (array) ( $fp['b'] ?? array() ) ),
			'schema'      => self::guess_schema( $post ),
		);
	}

	/**
	 * Everything DadsFam AI writes and sees for one page (2.17.0).
	 *
	 * @param WP_Post $post The page.
	 * @return array Empty when DadsFam AI is not loaded.
	 */
	private function ai_page_insight( WP_Post $post ): array {
		if ( ! class_exists( 'DFSEO_AI_Writer' ) ) {
			return array();
		}
		$topic = DFSEO_AI_Mind::topic_of( (int) $post->ID );
		return array(
			'topic'        => $topic ? (string) $topic['label'] : '',
			'pillar'       => $topic && (int) $topic['pillar'] === (int) $post->ID,
			'pillar_id'    => $topic ? (int) $topic['pillar'] : 0,
			'titles'       => DFSEO_AI_Writer::titles( $post, 3 ),
			'descriptions' => DFSEO_AI_Writer::descriptions( $post, 3 ),
			'keywords'     => DFSEO_AI_Writer::keywords( $post, 5 ),
			'faqs'         => DFSEO_AI_Writer::faqs( $post, 4 ),
			'questions'    => DFSEO_AI_Writer::questions( $post, 6 ),
			'direct'       => DFSEO_AI_Writer::direct_answer( $post ),
			'takeaways'    => DFSEO_AI_Writer::takeaways( $post, 3 ),
			'review'       => array_slice( DFSEO_AI_Writer::review( $post )['items'], 0, 6 ),
			'concepts'     => DFSEO_AI_Mind::concepts_of( (int) $post->ID, 8 ),
		);
	}

	/**
	 * Forget everything learned (settings, journal and your teaching stay).
	 */
	public function relearn(): void {
		delete_option( self::OPT_BUILD );
		delete_option( self::OPT_MODEL );
		delete_option( self::OPT_GRAPH );
		delete_option( self::OPT_QUEUE );
		delete_option( self::OPT_DIRTY );
		delete_post_meta_by_key( self::META );
		if ( class_exists( 'DFSEO_AI_Engine' ) ) {
			DFSEO_AI_Engine::forget(); // DadsFam AI learns the site again with it.
		}
	}

	// ─── Admin AJAX ────────────────────────────────────────────────────────

	/**
	 * Every action on the SEO Brain screen.
	 */
	public function ajax(): void {
		check_ajax_referer( 'dfseo_brain', 'nonce' );
		if ( ! current_user_can( DFSEO_Operations::capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dadsfam-seo' ) ), 403 );
		}
		$op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$id  = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		$val = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';
		$out = array();
		switch ( $op ) {
			case 'learn':
				$out = $this->cycle( 'now', 4.0 );
				break;
			case 'apply':
				$out = $this->apply( $id, 'you', $val );
				break;
			case 'apply_all':
				$out = $this->apply_all( sanitize_key( $val ), 8.0 );
				break;
			case 'dismiss':
				$out = array( 'ok' => $this->dismiss( $id ) );
				break;
			case 'undo':
				$out = $this->undo( $id );
				break;
			case 'undo_all':
				$out = $this->undo_all();
				break;
			case 'mode':
				$out = self::update_settings( array( 'mode' => sanitize_key( $val ) ) );
				break;
			case 'learning':
				$out = self::update_settings( array( 'learning' => '1' === $val ) );
				break;
			case 'fix':
				$out = self::update_settings( array( 'fixes' => array( sanitize_key( $id ) => '1' === $val ) ) );
				break;
			case 'spelling':
				// How DadsFam AI spells what it writes (2.17.0).
				$val = in_array( $val, array( 'auto', 'uk', 'us' ), true ) ? $val : 'auto';
				update_option( 'dfseo_ai_spelling', $val, false );
				$out = array( 'spelling' => $val );
				break;
			case 'page':
				$out = $this->page_insight( absint( $id ) );
				break;
			case 'unblock_search':
				$out = $this->record_change( 'setting', 'blog_public', '1', __( 'Search engines allowed', 'dadsfam-seo' ) );
				$this->think();
				break;
			case 'relearn':
				$this->relearn();
				$out = $this->cycle( 'now', 4.0 );
				break;
			case 'report':
				$email          = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
				$out            = DFSEO_Brain_Report::update(
					array(
						'on' => '1' === $val,
						'to' => $email,
					)
				);
				$out['message'] = $out['on']
					/* translators: %s: email address. */
					? sprintf( __( 'Weekly email on: every Monday morning, to %s.', 'dadsfam-seo' ), DFSEO_Brain_Report::recipient() )
					: __( 'Weekly email off.', 'dadsfam-seo' );
				break;
			case 'report_test':
				$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
				if ( '' !== $email ) {
					DFSEO_Brain_Report::update( array( 'to' => $email ) );
				}
				$to   = DFSEO_Brain_Report::recipient();
				$sent = DFSEO_Brain_Report::send( $to, true );
				$out  = array(
					'ok'      => $sent,
					'message' => $sent
						/* translators: %s: email address. */
						? sprintf( __( 'Sent to %s. It can take a minute to arrive.', 'dadsfam-seo' ), $to )
						: __( 'Your site could not send the email. Check that WordPress can send email: an SMTP plugin such as DadsFam SMTP fixes most cases.', 'dadsfam-seo' ),
				);
				break;
			default:
				wp_send_json_error( array( 'message' => __( 'Unknown action.', 'dadsfam-seo' ) ), 400 );
		}
		$out          = is_array( $out ) ? $out : array();
		$out['brain'] = self::snapshot();
		wp_send_json_success( $out );
	}

	// ─── Abilities (WordPress Abilities API) ──────────────────────────────

	/**
	 * Every part of the Brain, reachable by AI assistants.
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		$brain = self::instance();
		$add   = static function ( string $name, string $label, string $desc, array $props, callable $run, bool $read_only, bool $destructive = false, string $instructions = '' ) {
			wp_register_ability(
				'dadsfam-seo/' . $name,
				array(
					'label'               => $label,
					'description'         => $desc,
					'category'            => DFSEO_Abilities::CATEGORY,
					'permission_callback' => array( 'DFSEO_Abilities', 'can_manage' ),
					// Properties stay an array: WordPress validates ability input
					// with rest_validate_value_from_schema(), which indexes them.
					'input_schema'        => array(
						'type'       => 'object',
						'properties' => $props,
					),
					'output_schema'       => array( 'type' => 'object' ),
					'execute_callback'    => static function ( $input ) use ( $run ) {
						return $run( is_array( $input ) ? $input : array() );
					},
					'meta'                => array(
						'show_in_rest' => true,
						'mcp'          => array( 'public' => true ),
						'annotations'  => array(
							'readonly'     => $read_only,
							'destructive'  => $destructive,
							'idempotent'   => $read_only,
							'instructions' => $instructions,
						),
					),
				)
			);
		};

		$add(
			'brain-status',
			__( 'SEO Brain: status', 'dadsfam-seo' ),
			__( 'What the self-learning SEO Brain knows and is doing: its mode (ask / autopilot / off), how much of the site it has learned, fixes waiting by type, fixes made, score points gained, how much the owner trusts each fix type, alerts that could hurt search traffic, and insights (main topics, most important pages, orphan pages, keyword cannibalisation).', 'dadsfam-seo' ),
			array(),
			static function () {
				return DFSEO_Brain::snapshot();
			},
			true
		);
		$add(
			'brain-results',
			__( 'SEO Brain: did its changes work?', 'dadsfam-seo' ),
			__( 'What real search results showed about the SEO Brain\'s own changes. About five weeks after each change to a meta description, SEO title, schema type or the homepage title or description, clicks from Google (or visits from search engines) in the four weeks before and four weeks after are compared, allowing for how the whole site moved. Returns where the numbers come from (empty when no results source is connected), how many changes worked, made no clear difference or cost clicks, which were changed back, how many are still being measured, extra clicks gained every four weeks, the description wording the Brain learned works on this site, and the most recent results with their numbers.', 'dadsfam-seo' ),
			array(
				'limit' => array( 'type' => 'integer' ),
			),
			static function ( $in ) {
				return DFSEO_Brain_Results::summary( max( 1, min( 100, (int) ( $in['limit'] ?? 20 ) ) ) );
			},
			true
		);
		$add(
			'brain-opportunities',
			__( 'SEO Brain: what people search for', 'dadsfam-seo' ),
			__( 'What people really search for in Google, page by page (needs a source of search queries, such as DadsFam SEO Pro with Google Search Console). Returns the pages close to page one — shown for a search at position 4 to 20 — with the search, how often Google showed the page for it in four weeks, its average position, the extra clicks a month it could bring at position 3, and what is missing on the page; searches two or more of the site\'s pages compete for; pages losing search traffic (the last four weeks against the four before, allowing for how the whole site moved) with why each fell and what to do; and, for one page (post_id), every search it is shown for.', 'dadsfam-seo' ),
			array(
				'post_id' => array( 'type' => 'integer' ),
			),
			static function ( $in ) {
				$out = DFSEO_Brain_Demand::summary();
				if ( ! empty( $in['post_id'] ) ) {
					$out['page_searches'] = DFSEO_Brain_Demand::queries_for( (int) $in['post_id'] );
				}
				return $out;
			},
			true
		);
		$add(
			'brain-weekly',
			__( 'SEO Brain: the week in review', 'dadsfam-seo' ),
			__( 'What the weekly SEO Brain email would say now: changes made in the last seven days by type, whether earlier changes earned more clicks, fixes waiting, alerts, pages close to page one, pages losing traffic, visits from AI assistants and the average SEO score.', 'dadsfam-seo' ),
			array(),
			static function () {
				return DFSEO_Brain_Report::build();
			},
			true
		);
		$add(
			'brain-suggestions',
			__( 'SEO Brain: fixes waiting', 'dadsfam-seo' ),
			__( 'List the fixes the SEO Brain has prepared, highest impact first. Each has an id, type (keyword, description, title for an SEO title DadsFam AI wrote where the old one was cut off, repeated, missing the keyword or not saying what people search, alt, schema, setting, link, redirect for a dead address people still visit, interlink for a new internal link, noindex to keep a log-in, account or messages page out of Google), the page, the value before and after, a confidence and a plain-English reason. Descriptions, titles and alt text are written by DadsFam AI, on this server, from the page\'s own words.', 'dadsfam-seo' ),
			array(
				'type'  => array(
					'type' => 'string',
					'enum' => self::FIX_TYPES,
				),
				'limit' => array( 'type' => 'integer' ),
			),
			static function ( $in ) {
				$q = DFSEO_Brain::queue();
				if ( ! empty( $in['type'] ) ) {
					$q = array_values(
						array_filter(
							$q,
							static function ( $p ) use ( $in ) {
								return $p['type'] === $in['type'];
							}
						)
					);
				}
				return array(
					'total' => count( $q ),
					'fixes' => array_slice( $q, 0, max( 1, min( 200, (int) ( $in['limit'] ?? 50 ) ) ) ),
				);
			},
			true
		);
		$add(
			'brain-apply',
			__( 'SEO Brain: apply fixes', 'dadsfam-seo' ),
			__( 'Apply waiting fixes by id, or all of them (optionally of one type). With all=true it works for up to 20 seconds and reports how many remain; call again until remaining is 0. The Brain only fills in empty fields and never overwrites the owner\'s work; every change can be undone with brain-undo.', 'dadsfam-seo' ),
			array(
				'ids'  => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'all'  => array( 'type' => 'boolean' ),
				'type' => array(
					'type' => 'string',
					'enum' => self::FIX_TYPES,
				),
			),
			static function ( $in ) use ( $brain ) {
				if ( ! empty( $in['all'] ) ) {
					return $brain->apply_all( (string) ( $in['type'] ?? '' ), 20.0 );
				}
				$res = array();
				foreach ( (array) ( $in['ids'] ?? array() ) as $id ) {
					$res[ (string) $id ] = $brain->apply( (string) $id, 'you' );
				}
				return array( 'results' => $res );
			},
			false
		);
		$add(
			'brain-dismiss',
			__( 'SEO Brain: turn fixes down', 'dadsfam-seo' ),
			__( 'Turn down waiting fixes by id. The Brain learns from it and will not suggest them again.', 'dadsfam-seo' ),
			array(
				'ids' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			static function ( $in ) use ( $brain ) {
				$n = 0;
				foreach ( (array) ( $in['ids'] ?? array() ) as $id ) {
					$n += $brain->dismiss( (string) $id ) ? 1 : 0;
				}
				return array( 'dismissed' => $n );
			},
			false
		);
		$add(
			'brain-undo',
			__( 'SEO Brain: undo changes', 'dadsfam-seo' ),
			__( 'Undo changes the Brain made, by journal entry id, or all of them. A value changed again since is left alone. Also returns the journal when called with no ids and all=false.', 'dadsfam-seo' ),
			array(
				'ids' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'all' => array( 'type' => 'boolean' ),
			),
			static function ( $in ) use ( $brain ) {
				if ( ! empty( $in['all'] ) ) {
					return $brain->undo_all();
				}
				if ( empty( $in['ids'] ) ) {
					return array( 'journal' => array_slice( array_reverse( DFSEO_Brain::journal() ), 0, 100 ) );
				}
				$res = array();
				foreach ( (array) $in['ids'] as $id ) {
					$res[ (string) $id ] = $brain->undo( (string) $id );
				}
				return array( 'results' => $res );
			},
			false,
			false,
			__( 'Undo restores the exact previous value. Ask the owner before undoing everything.', 'dadsfam-seo' )
		);
		$add(
			'brain-learn',
			__( 'SEO Brain: learn now', 'dadsfam-seo' ),
			__( 'Run a learning cycle now instead of waiting for the background run: read more pages, rebuild the model when a full pass completes, refresh the fixes and (on Autopilot) apply the safe ones. Set relearn=true to forget the model and start fresh.', 'dadsfam-seo' ),
			array(
				'seconds' => array( 'type' => 'integer' ),
				'relearn' => array( 'type' => 'boolean' ),
			),
			static function ( $in ) use ( $brain ) {
				if ( ! empty( $in['relearn'] ) ) {
					$brain->relearn();
				}
				$p = $brain->cycle( 'ability', (float) max( 2, min( 25, (int) ( $in['seconds'] ?? 10 ) ) ) );
				return array(
					'progress' => $p,
					'status'   => DFSEO_Brain::snapshot(),
				);
			},
			false
		);
		$add(
			'brain-settings',
			__( 'SEO Brain: settings', 'dadsfam-seo' ),
			__( 'Change how the Brain works: mode "ask" (prepares fixes, waits for approval), "autopilot" (applies safe fixes itself) or "off"; learning on/off; and which fix types it may make (keyword, description, title, alt, schema, setting, link, redirect, interlink, noindex). Autopilot leaves SEO titles to the owner until "title" is switched on.', 'dadsfam-seo' ),
			array(
				'mode'     => array(
					'type' => 'string',
					'enum' => array( 'ask', 'autopilot', 'off' ),
				),
				'learning' => array( 'type' => 'boolean' ),
				'fixes'    => array( 'type' => 'object' ),
			),
			static function ( $in ) {
				return DFSEO_Brain::update_settings( $in );
			},
			false
		);
		$add(
			'brain-page',
			__( 'SEO Brain: what it knows about a page', 'dadsfam-seo' ),
			__( 'For one post or page: the phrases it is about, the focus keyword the Brain would pick and why, a meta description written from the page\'s own sentences, three key takeaways, question headings worth adding for AI answers, related pages to link to, how important the page is in the site\'s own link structure, and any broken links on it.', 'dadsfam-seo' ),
			array( 'post_id' => array( 'type' => 'integer' ) ),
			static function ( $in ) use ( $brain ) {
				$r = $brain->page_insight( (int) ( $in['post_id'] ?? 0 ) );
				return $r ? $r : array( 'error' => __( 'No such page, or not a type the Brain reads.', 'dadsfam-seo' ) );
			},
			true
		);
		if ( ! class_exists( 'DFSEO_AI_Engine' ) ) {
			return;
		}
		$add(
			'ai-knowledge',
			__( 'DadsFam AI: what the site knows', 'dadsfam-seo' ),
			__( 'DadsFam AI runs on this server and learns from this site alone: no outside service, no key, nothing sent anywhere. Returns its map of the site: how many pages and ideas it knows, the topics the pages group into (each with its main page and how many of its pages link to it), what earns clicks on this site (learned from Search Console when DadsFam SEO Pro connects it), ideas headed on several pages with no page of their own, and groups of pages that say nearly the same thing. Give a phrase to also get how well the site knows it (known, wider, partial or new), the ideas that go with it on this site, the pages most about it, and a brief for a new page on it: questions to answer, sections, length to aim for, title ideas, schema, pages to link to, and whether a page already covers it.', 'dadsfam-seo' ),
			array(
				'phrase' => array( 'type' => 'string' ),
			),
			static function ( $in ) {
				$out    = array(
					'status'     => DFSEO_AI_Engine::status(),
					'gaps'       => DFSEO_AI_Engine::gaps( 8 ),
					'near_dupes' => DFSEO_AI_Engine::near_duplicates( 8 ),
				);
				$phrase = trim( sanitize_text_field( (string) ( $in['phrase'] ?? '' ) ) );
				if ( '' !== $phrase ) {
					$pages = array();
					foreach ( DFSEO_AI_Mind::pages_about( $phrase, 8 ) as $pid => $w ) {
						$pages[] = array(
							'id'     => (int) $pid,
							'title'  => html_entity_decode( wp_strip_all_tags( get_the_title( (int) $pid ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
							'url'    => (string) get_permalink( (int) $pid ),
							'weight' => $w,
						);
					}
					$out['phrase'] = array(
						'phrase'  => $phrase,
						'knows'   => DFSEO_AI_Mind::knows( $phrase ),
						'related' => DFSEO_AI_Mind::related( $phrase, 10 ),
						'pages'   => $pages,
						'brief'   => DFSEO_AI_Writer::outline( $phrase ),
					);
				}
				return $out;
			},
			true
		);
		$add(
			'ai-suggest',
			__( 'DadsFam AI: suggestions for a page', 'dadsfam-seo' ),
			__( 'DadsFam AI\'s suggestions for one post or page, written on this server from the page\'s own words and what the site has learned: SEO titles that fit Google\'s width in pixels (with why each one), meta descriptions from the page\'s own sentences, focus keywords people would type, the questions people ask about it and whether the page answers them, FAQs answered from its own sections, a direct answer for answer engines, key takeaways, alt text for its pictures, and a review of what to fix first. Nothing is changed: save a title, description or keyword with update-post-seo, or apply the SEO Brain\'s fixes.', 'dadsfam-seo' ),
			array(
				'post_id' => array( 'type' => 'integer' ),
				'what'    => array(
					'type' => 'string',
					'enum' => array( 'all', 'titles', 'descriptions', 'keywords', 'questions', 'faqs', 'answer', 'takeaways', 'alt', 'review' ),
				),
			),
			static function ( $in ) {
				$post = get_post( (int) ( $in['post_id'] ?? 0 ) );
				if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, DFSEO_Brain::post_types(), true ) ) {
					return array( 'error' => __( 'No such page, or not a type the Brain reads.', 'dadsfam-seo' ) );
				}
				return DFSEO_AI_Writer::suggest( $post, (string) ( $in['what'] ?? 'all' ) );
			},
			true
		);
	}
}
