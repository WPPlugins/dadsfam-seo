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

	/** Caps that keep every stored structure small on any size of site. */
	const MAX_VOCAB   = 20000;
	const MAX_NODES   = 3000;
	const MAX_QUEUE   = 400;
	const MAX_JOURNAL = 800;

	/** Fix types the Brain can apply, and the ones Autopilot may apply alone. */
	const FIX_TYPES  = array( 'keyword', 'description', 'alt', 'schema', 'setting', 'link' );
	const AUTO_TYPES = array( 'keyword', 'description', 'alt', 'schema', 'setting' );

	/** Minimum confidence before Autopilot applies a fix of each type. */
	const AUTO_CONFIDENCE = array(
		'keyword'     => 0.6,
		'description' => 0.75,
		'alt'         => 0.7,
		'schema'      => 0.8,
		'setting'     => 0.7,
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
			'fixes'    => array_fill_keys( self::FIX_TYPES, true ),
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
	 * Post types the Brain reads: every public type that is not an attachment.
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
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
		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );

		$deadline = microtime( true ) + max( 1.0, $budget );
		$touched  = $this->learn_dirty( $deadline );
		$complete = $this->learn_batch( $deadline );

		if ( $complete ) {
			$this->think();
		} elseif ( $touched ) {
			$this->think( $touched );
		}
		if ( 'autopilot' === $s['mode'] ) {
			$this->act();
		}

		$state               = self::state();
		$state['last_cycle'] = time();
		$state['cycles']     = (int) ( $state['cycles'] ?? 0 ) + 1;
		update_option( self::OPT_STATE, $state, false );

		delete_transient( self::LOCK );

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
						foreach ( DFSEO_Brain_Text::unique_words( $post ) as $w ) {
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
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || ! in_array( $post->post_type, self::post_types(), true ) ) {
			delete_post_meta( $post_id, self::META );
			return null;
		}
		$hash = md5( $post->post_title . "\n" . $post->post_name . "\n" . $post->post_content . "\n" . $post->post_excerpt . "\n" . 'v3' );
		$old  = get_post_meta( $post_id, self::META, true );
		if ( is_array( $old ) && ( $old['h'] ?? '' ) === $hash && isset( $old['p'] ) ) {
			return $old;
		}
		$fp      = DFSEO_Brain_Text::fingerprint( $post );
		$links   = $this->read_links( (string) $post->post_content, $post_id );
		$fp['h'] = $hash;
		$fp['l'] = $links['to'];
		$fp['b'] = $links['broken'];
		$fp['t'] = time();
		update_post_meta( $post_id, self::META, $fp );
		return $fp;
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
		$this->slug_index = null; // Pages may have been added since the last think.
		$model            = self::model();
		$pages            = $this->load_pages();
		$graph            = $only ? self::graph() : $this->build_graph( $pages );
		$seo              = $this->load_seo_meta( array_keys( $pages ) );
		$fb               = self::feedback();

		$taken = array();
		foreach ( $seo as $pid => $m ) {
			$k = DFSEO_Analysis::normalise_text( trim( (string) ( $m['_dfseo_focus_keyword'] ?? '' ) ) );
			if ( '' !== $k ) {
				$taken[ $k ] = (int) $pid;
			}
		}

		$queue = $only ? self::queue() : array();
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
		foreach ( $ids as $pid ) {
			foreach ( $this->proposals_for( (int) $pid, $pages[ $pid ], $seo[ $pid ] ?? array(), $model, $taken, $fb, $graph, $blocked, $brands ) as $p ) {
				$queue[] = $p;
				if ( 'keyword' === $p['type'] ) {
					$taken[ (string) $p['after'] ] = (int) $pid;
					$blocked                      += self::subphrases( (string) $p['after'] );
				}
			}
		}
		if ( ! $only ) {
			foreach ( $this->setting_proposals( $pages, $graph, $model, $taken ) as $p ) {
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
		}
		$state['last_think'] = time();
		update_option( self::OPT_STATE, $state, false );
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
		$weight = 1 + $rank / 100;
		if ( self::is_demo_content( $post ) ) {
			return array(); // WordPress's own sample text: to delete, not to optimise.
		}
		$seo_ok = ! self::is_utility_page( $post, $meta ) && (int) ( $page['fp']['w'] ?? 0 ) >= 20;

		// 1. Focus keyword.
		$keyword = DFSEO_Analysis::normalise_text( trim( (string) ( $meta['_dfseo_focus_keyword'] ?? '' ) ) );
		if ( '' === $keyword && $seo_ok ) {
			$rejected = (array) ( $fb['rejected'][ $pid ] ?? array() );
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
			if ( $free && $free[0]['confidence'] >= 0.45 ) {
				$best    = $free[0];
				$keyword = $best['phrase'];
				$out[]   = self::proposal( 'keyword', $pid, $title, '_dfseo_focus_keyword', '', $best['phrase'], $best['confidence'], $best['reason'], 9 * $weight, array( 'alternatives' => array_slice( array_column( $free, 'phrase' ), 1, 3 ) ) );
			}
		}

		// 2. Meta description.
		if ( '' === trim( (string) ( $meta['_dfseo_meta_desc'] ?? '' ) ) && $seo_ok ) {
			$desc = DFSEO_Brain_Text::write_description( $post, $keyword );
			if ( $desc ) {
				$len = function_exists( 'mb_strlen' ) ? mb_strlen( $desc['text'] ) : strlen( $desc['text'] );
				$why = '' !== $keyword && false !== strpos( DFSEO_Analysis::normalise_text( $desc['text'] ), $keyword )
					/* translators: %d: number of characters. */
					? sprintf( __( 'Taken word for word from your own page, %d characters long, and it includes the keyword.', 'dadsfam-seo' ), $len )
					/* translators: %d: number of characters. */
					: sprintf( __( 'Taken word for word from your own page and %d characters long — the length Google shows in full.', 'dadsfam-seo' ), $len );
				$out[] = self::proposal( 'description', $pid, $title, '_dfseo_meta_desc', '', $desc['text'], $desc['confidence'], $why, 8 * $weight );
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
					sprintf( __( '%1$s leads nowhere. The closest page on your site is "%2$s".', 'dadsfam-seo' ), (string) $bad, $fix[2] ),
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
		if ( 'page' === $post->post_type && function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'cart', 'checkout', 'myaccount' ) as $wc_page ) {
				if ( (int) wc_get_page_id( $wc_page ) === (int) $post->ID ) {
					return true;
				}
			}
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
			if ( (int) $p['post'] !== $post_id || ! in_array( $p['type'], array( 'keyword', 'description' ), true ) ) {
				continue;
			}
			$rows[ $p['type'] ] = $p;
		}
		if ( ! $rows ) {
			return;
		}
		$targets = array(
			'keyword'     => array( '#dfseo_focus_keyword', __( 'Focus keyword', 'dadsfam-seo' ) ),
			'description' => array( '#dfseo_meta_desc', __( 'Meta description', 'dadsfam-seo' ) ),
		);
		echo '<div class="dfb-hint" role="note"><div class="dfb-hint-head"><span class="dfb-hint-dot" aria-hidden="true"></span><strong>' . esc_html__( 'The SEO Brain suggests', 'dadsfam-seo' ) . '</strong><a href="' . esc_url( admin_url( 'admin.php?page=dfseo-brain' ) ) . '">' . esc_html__( 'Why?', 'dadsfam-seo' ) . '</a></div>';
		foreach ( $targets as $type => $t ) {
			if ( empty( $rows[ $type ] ) ) {
				continue;
			}
			$p = $rows[ $type ];
			echo '<div class="dfb-hint-row"><span class="dfb-hint-label">' . esc_html( $t[1] ) . '</span><span class="dfb-hint-value">' . esc_html( $p['after'] ) . '</span>';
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
	 * @return array{0:string,1:float,2:string}|null New URL, confidence, title.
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
			if ( $types ) {
				$in  = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
				$sql = "SELECT ID, post_name FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) AND post_name <> '' ORDER BY ID DESC LIMIT 5000";
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one read of every slug per run; $in is only %s placeholders, prepared here.
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( $sql, $types ) ) as $row ) {
					$this->slug_index[ (string) $row->post_name ] = (int) $row->ID;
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
		$best   = null;
		$second = 0.0;
		foreach ( $this->slug_index as $name => $id ) {
			$have = self::slug_words( (string) $name );
			if ( ! $have ) {
				continue;
			}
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
			similar_text( $slug, (string) $name, $pct );
			$rank = $score + $pct / 10000; // Letters only break a tie.
			if ( null === $best || $rank > $best['rank'] ) {
				if ( $best ) {
					$second = max( $second, $best['score'] );
				}
				$best = array(
					'id'    => $id,
					'rank'  => $rank,
					'score' => $score,
					'all'   => $hit >= count( $want ),
				);
			} else {
				$second = max( $second, $score );
			}
		}
		// Every word of the dead address must be on the page it points to,
		// and if two pages fit equally well it is not a guess the Brain makes.
		if ( ! $best || ! $best['all'] || ( $best['score'] < 0.999 && $second >= $best['score'] ) ) {
			return null;
		}
		$conf = $best['score'] >= 0.999 ? 0.95 : round( 0.6 + 0.3 * $best['score'], 2 );
		return array( (string) get_permalink( $best['id'] ), $conf, (string) get_the_title( $best['id'] ) );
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
	 * Site settings left empty that the Brain can fill from what it knows.
	 *
	 * @param array $pages Learned pages.
	 * @param array $graph Graph.
	 * @param array $model Model.
	 * @return array[]
	 */
	private function setting_proposals( array $pages, array $graph, array $model, array $taken = array() ): array {
		$out  = array();
		$name = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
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
			foreach ( array_keys( $by_rank ) as $rank_pid ) {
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
			$tag     = trim( wp_strip_all_tags( (string) get_bloginfo( 'description' ) ) );
			$summary = $name . ( '' !== $tag ? ': ' . rtrim( $tag, '.' ) . '.' : '.' );
			if ( $topics ) {
				/* translators: %s: comma-separated topics the site covers. */
				$summary .= ' ' . sprintf( __( 'Topics covered include %s.', 'dadsfam-seo' ), implode( ', ', $topics ) );
			}
			// 0.65: below Autopilot's bar on purpose. What AI assistants are told
			// your site is about is yours to approve.
			$out[] = self::proposal( 'setting', 0, __( 'Site summary for AI assistants (llms.txt)', 'dadsfam-seo' ), 'dfseo_geo_llms_summary', '', $summary, 0.65, __( 'AI assistants read llms.txt to learn what your site is. This summary is built from your site title, tagline and the topics your pages cover most.', 'dadsfam-seo' ), 5 );
		}
		return $out;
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
		$topics = array();
		foreach ( (array) $model['df'] as $phrase => $n ) {
			if ( false !== strpos( (string) $phrase, ' ' ) ) {
				$topics[] = array( (string) $phrase, (int) $n );
				if ( count( $topics ) >= 12 ) {
					break;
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
		foreach ( $pages as $id => $p ) {
			if ( $id === $front || $id === $blog || '1' === ( $seo[ $id ]['_dfseo_noindex'] ?? '' ) ) {
				continue;
			}
			if ( 0 === (int) ( $graph[ $id ][1] ?? 0 ) ) {
				$orphans[] = $id;
			}
		}
		$orphan_rows = array();
		foreach ( array_slice( $orphans, 0, 8 ) as $id ) {
			$sources = array();
			foreach ( $pages as $other => $p ) {
				if ( $other === $id ) {
					continue;
				}
				$sim = DFSEO_Brain_Text::similarity( (array) $pages[ $id ]['fp']['p'], (array) $p['fp']['p'] );
				if ( $sim > 0.02 ) {
					$sources[ $other ] = $sim * ( 1 + (int) ( $graph[ $other ][0] ?? 0 ) / 100 );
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
				$cannibal[] = array(
					'keyword' => $k,
					'ids'     => array_slice( $ids, 0, 6 ),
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
			'topics'     => $topics,
			'top_pages'  => $top,
			'orphans'    => $orphan_rows,
			'orphan_n'   => count( $orphans ),
			'cannibal'   => array_slice( $cannibal, 0, 8 ),
			'dupe_descs' => array_slice( $dupes, 0, 8 ),
			'pages'      => count( $pages ),
			'vocab'      => count( (array) $model['df'] ),
			'words'      => array_sum(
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
		$after = '' !== $override ? sanitize_text_field( $override ) : (string) $found['after'];
		$cur   = $this->read_value( $found );
		$pre   = 'link' === $found['type'] ? self::href_count( $cur, $after ) : 0;
		if ( 'link' === $found['type'] ? 0 === self::href_count( $cur, (string) $found['before'] ) : (string) $cur !== (string) $found['before'] ) {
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
		// for you instead — Autopilot will not try it again.
		if ( in_array( $by, array( 'autopilot', 'all' ), true ) && $delta < 0 && 'link' !== $found['type'] ) {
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

		$entry     = array(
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
		);
		$journal   = self::journal();
		$journal[] = $entry;
		update_option( self::OPT_JOURNAL, array_slice( $journal, -self::MAX_JOURNAL ), false );
		update_option( self::OPT_QUEUE, array_values( $queue ), false );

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
	public function record_change( string $type, string $key, string $value, string $label ): array {
		$before = (string) get_option( $key, '' );
		update_option( $key, $value );
		$entry     = array(
			'id'     => 'j' . substr( md5( $key . microtime() ), 0, 10 ),
			'time'   => time(),
			'type'   => $type,
			'target' => 'option',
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
		return array(
			'ok'      => true,
			'message' => __( 'Done.', 'dadsfam-seo' ),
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
				$this->learn_from( 'dismissed', $p, 'you', (string) $p['after'] );
				return true;
			}
		}
		return false;
	}

	/**
	 * Undo one change from the journal. If the value was changed again since,
	 * it is left alone — your later edit wins.
	 *
	 * @param string $entry_id Journal entry ID.
	 * @return array{ok:bool,message:string}
	 */
	public function undo( string $entry_id ): array {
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
			$ok = 'link' === $e['type'] ? self::href_count( $cur, (string) $e['after'] ) > 0 : (string) $cur === (string) $e['after'];
			if ( ! $ok ) {
				return array(
					'ok'      => false,
					'message' => __( 'Not undone: it has been changed again since, and your later change wins.', 'dadsfam-seo' ),
				);
			}
			$this->write_value( $p, (string) $e['after'], (string) $e['before'] );
			$this->rescore( $p, 0 );
			$journal[ $i ]['undone'] = true;
			update_option( self::OPT_JOURNAL, $journal, false );
			$this->learn_from( 'undone', $p, (string) $e['by'], (string) $e['after'] );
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
			case 'option':
				return (string) get_option( $p['key'], '' );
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
			case 'option':
				update_option( (string) $p['key'], $to );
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
	 * How much you trust the Brain with a type of fix, 0–1 (starts at 0.5).
	 *
	 * @param string $type Fix type.
	 * @return float
	 */
	public static function trust( string $type ): float {
		$fb = self::feedback();
		$t  = (array) ( $fb['types'][ $type ] ?? array() );
		$a  = (int) ( $t['applied'] ?? 0 );
		$d  = (int) ( $t['dismissed'] ?? 0 );
		$u  = (int) ( $t['undone'] ?? 0 );
		return round( ( $a + 1 ) / ( $a + $d + 2 * $u + 2 ), 2 );
	}

	// ─── Read helpers ──────────────────────────────────────────────────────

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
		);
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
		$desc   = DFSEO_Brain_Text::write_description( $post, '' !== $kw ? $kw : (string) ( $ranked[0]['phrase'] ?? '' ) );
		$graph  = self::graph();

		$related = array();
		foreach ( $this->load_pages() as $id => $p ) {
			if ( $id === $post_id ) {
				continue;
			}
			$sim = DFSEO_Brain_Text::similarity( (array) $fp['p'], (array) $p['fp']['p'] );
			if ( $sim > 0.02 ) {
				$related[ $id ] = $sim;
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
			'description' => $desc ? $desc['text'] : '',
			'takeaways'   => DFSEO_Brain_Text::summarise( $post, (array) $model['df'], (int) $model['docs'] ),
			'questions'   => DFSEO_Brain_Text::question_ideas( array_column( $ranked, 'phrase' ), (string) $post->post_content ),
			'related'     => $links,
			'rank'        => (int) ( $graph[ $post_id ][0] ?? 0 ),
			'inbound'     => (int) ( $graph[ $post_id ][1] ?? 0 ),
			'words'       => (int) ( $fp['w'] ?? 0 ),
			'broken'      => array_values( (array) ( $fp['b'] ?? array() ) ),
			'schema'      => self::guess_schema( $post ),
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
			'brain-suggestions',
			__( 'SEO Brain: fixes waiting', 'dadsfam-seo' ),
			__( 'List the fixes the SEO Brain has prepared, highest impact first. Each has an id, type (keyword, description, alt, schema, setting, link), the page, the value before and after, a confidence and a plain-English reason.', 'dadsfam-seo' ),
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
			__( 'Change how the Brain works: mode "ask" (prepares fixes, waits for approval), "autopilot" (applies safe fixes itself) or "off"; learning on/off; and which fix types it may make (keyword, description, alt, schema, setting, link).', 'dadsfam-seo' ),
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
	}
}
