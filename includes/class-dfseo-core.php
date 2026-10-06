<?php
/**
 * Core bootstrap class for DadsFam SEO.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DFSEO_Core
 *
 * Single entry point for the plugin.
 * Instantiates every subsystem and coordinates hooks.
 */
final class DFSEO_Core {

	// ─── Singleton ──────────────────────────────────────────────────────────

	/** @var DFSEO_Core|null */
	private static ?DFSEO_Core $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->includes();
		$this->init_hooks();
		add_action( 'admin_init', [ $this, 'maybe_upgrade' ] );
	}

	/**
	 * Runs on admin_init. When the stored version differs from the running
	 * version (i.e. just after a plugin update), flush rewrite rules once so
	 * new endpoints like /llms.txt start working without the user having to
	 * manually re-save permalinks.
	 */
	public function maybe_upgrade(): void {
		$stored = get_option( 'dfseo_version', '' );
		if ( $stored === DFSEO_VERSION ) return;

		flush_rewrite_rules();
		self::stop_autoloading_admin_only_options();

		// 2.11.3 changed what the score can see: the title the theme shows as
		// the H1, and the featured image and a product's gallery as images.
		// 2.12.1 changed how text is read: Rand prices, keywords with dots,
		// "&" or apostrophes, sentence and paragraph splitting, transition
		// words and link sorting. Scores already on record were worked out
		// the old way, so refresh them in the background rather than leave
		// every page showing a stale number until somebody happens to save it.
		if ( '' !== (string) $stored && version_compare( (string) $stored, '2.12.5', '<' )
			&& ! wp_next_scheduled( 'dfseo_rescore_scored_posts', array( 1 ) ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'dfseo_rescore_scored_posts', array( 1 ) );
		}

		// 2.12.2 rebuilt how alt text and Autopilot keywords are chosen. What
		// the Brain learned about trusting the old way no longer applies, so
		// those two start again at 0.5 rather than staying switched off.
		if ( '' !== (string) $stored && version_compare( (string) $stored, '2.12.2', '<' ) && class_exists( 'DFSEO_Brain' ) ) {
			DFSEO_Brain::reset_trust( array( 'alt', 'keyword' ) );
		} elseif ( '' !== (string) $stored && version_compare( (string) $stored, '2.12.5', '<' ) && class_exists( 'DFSEO_Brain' ) ) {
			// 2.12.5 changed how keywords are picked and matched.
			DFSEO_Brain::reset_trust( array( 'keyword' ) );
		}

		update_option( 'dfseo_version', DFSEO_VERSION );
	}

	/**
	 * Take the options only the admin screens ever read out of the autoload
	 * set.
	 *
	 * WordPress loads every autoloaded option into memory on every request,
	 * including front-end ones. The Instant Indexing log alone reaches about
	 * 19 KB at its 100-entry cap, and it is only ever displayed on its own
	 * settings screen — so it was being unserialised on every page view of
	 * every site for nothing.
	 *
	 * update_option() cannot be relied on to change the autoload flag when
	 * the value itself has not changed, so the option is removed and written
	 * back. Runs once per version change and is a cheap no-op afterwards.
	 *
	 * @since 2.8.0
	 * @return void
	 */
	private static function stop_autoloading_admin_only_options(): void {
		$admin_only = array(
			'dfseo_indexing_log',
			'dfseo_license_status_data',
		);

		$missing = '__dfseo_absent__';
		foreach ( $admin_only as $key ) {
			$value = get_option( $key, $missing );
			if ( $missing === $value ) {
				continue;
			}
			if ( 'dfseo_indexing_log' === $key ) {
				$value = self::correct_indexing_log_times( $value );
			}
			delete_option( $key );
			add_option( $key, $value, '', false );
		}
	}

	/**
	 * Undo the timezone double-shift in Instant Indexing log entries written
	 * before 2.8.1.
	 *
	 * Those entries were stored with current_time( 'timestamp' ), which is a
	 * UTC timestamp already offset by the site's timezone. The screen then
	 * renders them with wp_date(), which applies the offset a second time, so
	 * every row read as offset hours into the future. Subtracting the offset
	 * once puts the stored value back to true UTC, which is what the display
	 * expects. Entries are only corrected when they actually look shifted, so
	 * running this twice cannot walk them backwards.
	 *
	 * @param mixed $log Stored log value.
	 * @return mixed Corrected log.
	 */
	private static function correct_indexing_log_times( $log ) {
		$offset = (int) ( (float) get_option( 'gmt_offset', 0 ) * HOUR_IN_SECONDS );
		if ( 0 === $offset || ! is_array( $log ) ) {
			return $log;
		}
		$now = time();
		foreach ( $log as $i => $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['time'] ) ) {
				continue;
			}
			$time = (int) $entry['time'];
			// A correctly-stored entry can never be in the future. Only the
			// double-shifted ones are, and only by the offset.
			if ( $time > $now ) {
				$log[ $i ]['time'] = $time - $offset;
			}
		}
		return $log;
	}

	private function __clone() {}

	// ─── Subsystem Instances ────────────────────────────────────────────────

	public DFSEO_Meta     $meta;
	public DFSEO_Sitemap  $sitemap;
	public DFSEO_Schema   $schema;
	public DFSEO_Opengraph $opengraph;
	public DFSEO_Robots   $robots;
	public DFSEO_GEO      $geo;
	public DFSEO_Breadcrumbs $breadcrumbs;
	public DFSEO_Analysis $analysis;
	public DFSEO_Ajax     $ajax;
	public DFSEO_Image_Seo $image_seo;
	public DFSEO_Hreflang $hreflang;
	public DFSEO_Health   $health;
	public DFSEO_Term_Meta $term_meta;

	// ─── Includes ───────────────────────────────────────────────────────────

	private function includes(): void {
		// SEO engines
		require_once DFSEO_PATH . 'includes/class-dfseo-meta.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-analysis.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-sitemap.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-schema.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-opengraph.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-robots.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-geo.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-breadcrumbs.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-image-seo.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-hreflang.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-operations.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-abilities.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-brain-text.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-brain.php';

		// Expose the plugin to the WordPress Abilities API so AI assistants
		// connected through an MCP plugin (e.g. WPVibe) can do real SEO work.
		// No-op on WordPress versions without the Abilities API.
		DFSEO_Abilities::init();

		// Term SEO editor. Loaded unconditionally, not inside the is_admin()
		// block below: a REST request is NOT is_admin(), and the term meta
		// keys have to be registered there or /wp/v2/categories/<id> silently
		// discards any `meta` payload it is sent.
		require_once DFSEO_PATH . 'admin/class-dfseo-term-meta.php';

		// Setup wizard
		require_once DFSEO_PATH . 'includes/class-dfseo-setup.php';

		// Instant Indexing
		require_once DFSEO_PATH . 'includes/class-dfseo-indexing.php';

		// RSS Feed SEO
		require_once DFSEO_PATH . 'includes/class-dfseo-rss.php';

		// Health Check — diagnoses the setup by reading real page output.
		require_once DFSEO_PATH . 'includes/class-dfseo-health.php';

		// AJAX
		require_once DFSEO_PATH . 'includes/class-dfseo-ajax.php';

		// WordPress Site Health tests (Tools -> Site Health).
		require_once DFSEO_PATH . 'includes/class-dfseo-site-health.php';

		// WP-CLI. The file returns early unless WP-CLI is actually running,
		// so this costs a normal page load nothing.
		require_once DFSEO_PATH . 'includes/class-dfseo-cli.php';

		// Admin
		if ( is_admin() ) {
			require_once DFSEO_PATH . 'admin/class-dfseo-admin.php';
			require_once DFSEO_PATH . 'admin/class-dfseo-post-meta-box.php';
			require_once DFSEO_PATH . 'admin/class-dfseo-settings.php';
			require_once DFSEO_PATH . 'admin/class-dfseo-dashboard-widget.php';
		}
	}

	private function init_hooks(): void {
		// Boot subsystems
		$this->meta        = new DFSEO_Meta();
		$this->sitemap     = new DFSEO_Sitemap();
		$this->schema      = new DFSEO_Schema();
		$this->opengraph   = new DFSEO_Opengraph();
		$this->robots      = new DFSEO_Robots();
		$this->geo         = new DFSEO_GEO();
		$this->breadcrumbs = new DFSEO_Breadcrumbs();
		$this->analysis    = new DFSEO_Analysis();
		$this->image_seo   = new DFSEO_Image_Seo();
		$this->hreflang    = new DFSEO_Hreflang();
		$this->ajax        = new DFSEO_Ajax();
		$this->health      = new DFSEO_Health();
		$this->term_meta   = new DFSEO_Term_Meta();
		// 2.12.0: the self-learning SEO Brain (learns in the background,
		// prepares fixes, applies them on Autopilot, keeps an undo journal).
		DFSEO_Brain::instance();
		new DFSEO_Indexing();
		new DFSEO_RSS();

		// Admin
		if ( is_admin() ) {
			new DFSEO_Site_Health();
			new DFSEO_Setup();
			new DFSEO_Admin();
			new DFSEO_Post_Meta_Box();
			new DFSEO_Settings();
			new DFSEO_Dashboard_Widget();
		}

		/**
		 * Extension point — DadsFam SEO Pro (and other add-ons) boot here,
		 * after every free subsystem is instantiated and hooked.
		 *
		 * @param DFSEO_Core $this The core instance.
		 */
		do_action( 'dfseo_loaded', $this );
	}

	// ─── Lifecycle ──────────────────────────────────────────────────────────

	public static function activate(): void {
		DFSEO_Sitemap::flush_rewrite_rules_on_activate();

		// Default options
		$defaults = [
			'dfseo_separator'              => '–',
			'dfseo_title_template'         => '%title% %sep% %sitename%',
			'dfseo_home_title'             => get_bloginfo( 'name' ),
			'dfseo_home_description'       => get_bloginfo( 'description' ),
			'dfseo_og_default_image'       => '',
			'dfseo_sitemap_post_types'     => [ 'post', 'page' ],
			'dfseo_sitemap_taxonomies'     => [ 'category', 'post_tag' ],
			'dfseo_sitemap_exclude_ids'    => [],
			'dfseo_noindex_archives'       => '0',
			'dfseo_noindex_author'         => '0',
			'dfseo_breadcrumbs_enable'     => '1',
			'dfseo_hreflang_enable'        => '1',
			'dfseo_breadcrumbs_separator'  => '›',
			'dfseo_breadcrumbs_home_label' => __( 'Home', 'dadsfam-seo' ),
			'dfseo_schema_org_type'        => 'Organization',
			'dfseo_schema_org_name'        => get_bloginfo( 'name' ),
			'dfseo_schema_org_logo'        => '',
			'dfseo_twitter_site'           => '',
			'dfseo_twitter_card_type'      => 'summary_large_image',
			'dfseo_google_verify'          => '',
			'dfseo_bing_verify'            => '',
			'dfseo_yandex_verify'          => '',
			'dfseo_pinterest_verify'       => '',
			'dfseo_redirect_enable'        => '1',
			'dfseo_track_404'              => '1',
			'dfseo_installed_at'           => current_time( 'mysql' ),
			'dfseo_version'                => DFSEO_VERSION,
		];
		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key ) ) {
				add_option( $key, $value );
			}
		}

		// Daily maintenance (extension point — Pro hooks its cleanup tasks here)
		if ( ! wp_next_scheduled( 'dfseo_daily_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'dfseo_daily_cron' );
		}

		// Trigger the setup wizard on first activation
		DFSEO_Setup::trigger();

		// Rebuild WordPress's address rules on the next page load. Flushing
		// here did not work: the plugin's own rules (sitemap.xml, llms.txt)
		// are added on init, which has already run by the time a plugin is
		// activated, so a new install saved the rules without them and
		// /sitemap.xml fell through to WordPress's own sitemap redirect
		// (switched off, so a 404) until the permalinks were saved by hand.
		delete_option( 'rewrite_rules' );
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'dfseo_daily_cron' );
		// Same reason: rebuilt on the next load, once this plugin's rules are
		// no longer being added, so its addresses stop routing anywhere.
		delete_option( 'rewrite_rules' );
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	/**
	 * Whether premium features are unlocked.
	 *
	 * Free core always returns false; the DadsFam SEO Pro add-on filters
	 * this to true when a valid licence is active.
	 */
	public static function is_premium(): bool {
		return (bool) apply_filters( 'dfseo_is_premium', false );
	}

	/**
	 * Render a premium-required overlay for gated admin sections.
	 *
	 * @param string $feature Short feature name for the CTA.
	 */
	public static function premium_overlay( string $feature = '' ): void {
		require DFSEO_PATH . 'admin/views/premium-overlay.php';
	}
}

// ─── Global helper ──────────────────────────────────────────────────────────

/**
 * True when a valid DadsFam SEO premium licence is active.
 */
function dfseo_is_premium(): bool {
	return DFSEO_Core::is_premium();
}

/**
 * Return the plugin core instance.
 */
function dfseo(): DFSEO_Core {
	return DFSEO_Core::instance();
}

/**
 * True when the DadsFam SEO Pro add-on plugin is installed and active
 * (regardless of licence state).
 */
function dfseo_pro_active(): bool {
	return defined( 'DFSEO_PRO_VERSION' );
}

/**
 * Best upgrade destination: the in-dashboard License page when Pro is
 * installed, otherwise the DadsFam store page.
 */
function dfseo_upgrade_url(): string {
	return dfseo_pro_active()
		? admin_url( 'admin.php?page=dfseo-license' )
		: DFSEO_STORE_URL;
}
