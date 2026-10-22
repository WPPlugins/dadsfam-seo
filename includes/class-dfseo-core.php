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

		if ( '' !== (string) $stored && version_compare( (string) $stored, '2.13.0', '<' ) ) {
			self::upgrade_to_2_13_0();
		}

		// 2.17.0 (with the work first meant for 2.16.0, never released):
		// - dates are written in the site's own time zone (they were hours
		//   off), a homepage that shows the latest posts is listed, and
		//   log-in and account pages leave the sitemap: sitemaps cached the
		//   old way are rebuilt now, not in 12 hours;
		// - DadsFam AI writes the Brain's keywords, descriptions and alt
		//   text, on this server. What the Brain learned about trusting the
		//   old way does not apply to the new, so those start again at 0.5,
		//   and the Brain reads the site again soon to learn it;
		// - the score reads keywords the way people write them (a slug
		//   without "an", "web design in Cape Town") and judges the title
		//   Google really shows, so scores on record are refreshed in the
		//   background.
		if ( '' !== (string) $stored && version_compare( (string) $stored, '2.17.0', '<' ) ) {
			if ( class_exists( 'DFSEO_Sitemap' ) ) {
				DFSEO_Sitemap::bust_cache();
			}
			if ( ! wp_next_scheduled( 'dfseo_rescore_scored_posts', array( 1 ) ) ) {
				wp_schedule_single_event( time() + 3 * MINUTE_IN_SECONDS, 'dfseo_rescore_scored_posts', array( 1 ) );
			}
			if ( class_exists( 'DFSEO_Brain' ) ) {
				DFSEO_Brain::reset_trust( array( 'keyword', 'description', 'alt' ) );
				if ( ! wp_next_scheduled( DFSEO_Brain::CRON, array( 'soon' ) ) ) {
					wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, DFSEO_Brain::CRON, array( 'soon' ) );
				}
			}
		}

		// 2.17.1: DadsFam AI reads real pages better (topics without your
		// contact or privacy page, whole-sentence descriptions, keywords
		// from your titles). Its map of the site is drawn again, and the
		// keywords, descriptions, titles and alt text it offered the old way
		// are taken off the list until the Brain thinks again, soon, so
		// Autopilot never applies one of them in between.
		if ( '' !== (string) $stored && version_compare( (string) $stored, '2.17.1', '<' ) ) {
			if ( class_exists( 'DFSEO_AI_Engine' ) ) {
				DFSEO_AI_Engine::relearn();
			}
			if ( class_exists( 'DFSEO_Brain' ) ) {
				$queue = array_values(
					array_filter(
						DFSEO_Brain::queue(),
						static function ( $p ) {
							return ! in_array( (string) ( $p['type'] ?? '' ), array( 'keyword', 'description', 'title', 'alt' ), true );
						}
					)
				);
				update_option( DFSEO_Brain::OPT_QUEUE, $queue, false );
				if ( ! wp_next_scheduled( DFSEO_Brain::CRON, array( 'soon' ) ) ) {
					wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, DFSEO_Brain::CRON, array( 'soon' ) );
				}
			}
			if ( class_exists( 'DFSEO_Content' ) ) {
				DFSEO_Content::forget_app_pages();
			}
		}

		// 2.17.4: what 2.17.2 and 2.17.3 offered that the Brain no longer
		// offers ("dadsfam forum forum", "part 2", titles that lose the
		// page's own words, links on half a sentence, redirects for scanner
		// probes, keywords made of your name) is taken off the list until the
		// Brain thinks again, soon, so Autopilot never applies one in
		// between. Alt text, schema and noindex suggestions stay: nothing
		// about them changed.
		if ( '' !== (string) $stored && version_compare( (string) $stored, '2.17.4', '<' ) && class_exists( 'DFSEO_Brain' ) ) {
			$queue = array_values(
				array_filter(
					DFSEO_Brain::queue(),
					static function ( $p ) {
						return in_array( (string) ( $p['type'] ?? '' ), array( 'alt', 'schema', 'noindex' ), true );
					}
				)
			);
			update_option( DFSEO_Brain::OPT_QUEUE, $queue, false );
			if ( ! wp_next_scheduled( DFSEO_Brain::CRON, array( 'soon' ) ) ) {
				wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, DFSEO_Brain::CRON, array( 'soon' ) );
			}
		}

		// 2.18.0: descriptions, keywords, titles and links are written with
		// stricter checks, so what was offered before is taken off the list
		// until the Brain thinks again, soon, and Autopilot starts its trust
		// in those fixes afresh (lessons about the old way no longer apply).
		// The Brain then reviews its own earlier changes on that run.
		if ( '' !== (string) $stored && version_compare( (string) $stored, '2.18.0', '<' ) && class_exists( 'DFSEO_Brain' ) ) {
			$queue = array_values(
				array_filter(
					DFSEO_Brain::queue(),
					static function ( $p ) {
						return ! in_array( (string) ( $p['type'] ?? '' ), array( 'keyword', 'description', 'title', 'interlink' ), true ) || '' !== (string) ( $p['source'] ?? '' );
					}
				)
			);
			update_option( DFSEO_Brain::OPT_QUEUE, $queue, false );
			DFSEO_Brain::reset_trust( array( 'keyword', 'description', 'interlink' ) );
			if ( class_exists( 'DFSEO_Content' ) ) {
				DFSEO_Content::forget_app_pages();
			}
			if ( ! wp_next_scheduled( DFSEO_Brain::CRON, array( 'soon' ) ) ) {
				wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, DFSEO_Brain::CRON, array( 'soon' ) );
			}
		}

		update_option( 'dfseo_version', DFSEO_VERSION );
	}

	/**
	 * One-off clean-up for 2.13.0.
	 *
	 *  - Scores stored for private records, drafts and binned pages are
	 *    deleted: only public, published content is scored now, so the site
	 *    average stops counting registrations, invoices and menu items.
	 *  - A Google HTML-file name saved as the meta tag code is moved to the
	 *    file it names (served at /google….html) and the invalid meta tag
	 *    stops printing.
	 *  - The sitemap cache is cleared, so tag sitemaps of noindexed tags and
	 *    empty sitemaps disappear straight away instead of in 12 hours.
	 *  - The front page is re-scored from what visitors see, and the SEO
	 *    Brain looks again soon.
	 *
	 * Nothing set by hand is changed: noindex settings, sitemap choices,
	 * titles, descriptions and schema types all stay exactly as they are.
	 *
	 * @return void
	 */
	private static function upgrade_to_2_13_0(): void {
		DFSEO_Analysis::purge_stray_scores();

		// A Google file name in the meta tag box never verified anything: the
		// tag it printed is not one Google can read. It is removed, not turned
		// into a served file — it is often this plugin's old example value,
		// copied in from the help text, and serving another account's file
		// would hand that account the site in Search Console.
		if ( '' !== DFSEO_Meta::google_file_from_input( (string) get_option( 'dfseo_google_verify', '' ) ) ) {
			update_option( 'dfseo_google_verify', '' );
		}

		DFSEO_Sitemap::bust_cache();
		DFSEO_Content::forget_front_page();
		// llms.txt titles and descriptions are plain text now.
		delete_transient( 'dfseo_llms_txt_cache' );
		delete_transient( 'dfseo_llms_full_txt_cache' );

		$front = DFSEO_Content::front_page_id();
		if ( $front && ! wp_next_scheduled( 'dfseo_rescore_post', array( $front ) ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'dfseo_rescore_post', array( $front ) );
		}
		if ( class_exists( 'DFSEO_Brain' ) && ! wp_next_scheduled( DFSEO_Brain::CRON, array( 'soon' ) ) ) {
			wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, DFSEO_Brain::CRON, array( 'soon' ) );
		}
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
		// 2.13.0: one answer, shared by every engine below, to "which content
		// is public, which pages are machinery, which archives are tags".
		require_once DFSEO_PATH . 'includes/class-dfseo-content.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-live-check.php';
		DFSEO_Content::init();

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
		require_once DFSEO_PATH . 'includes/class-dfseo-brain-results.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-brain-demand.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-brain-links.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-brain-report.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-brain-review.php';
		require_once DFSEO_PATH . 'includes/class-dfseo-brain-health.php';
		// DadsFam AI (2.17.0): runs on this server, learns from this site.
		require_once DFSEO_PATH . 'includes/ai/class-dfseo-ai-lang.php';
		require_once DFSEO_PATH . 'includes/ai/class-dfseo-ai-mind.php';
		require_once DFSEO_PATH . 'includes/ai/class-dfseo-ai-learn.php';
		require_once DFSEO_PATH . 'includes/ai/class-dfseo-ai-writer.php';
		require_once DFSEO_PATH . 'includes/ai/class-dfseo-ai-engine.php';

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
			// WordPress stores the tagline HTML-escaped; the setting holds plain text.
			'dfseo_home_description'       => wp_specialchars_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES ),
			'dfseo_og_default_image'       => '',
			'dfseo_sitemap_post_types'     => [ 'post', 'page' ],
			// Tags left out by default (2.13.0): mostly thin one-item pages.
			'dfseo_sitemap_taxonomies'     => DFSEO_Sitemap::default_taxonomies(),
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
		// The Brain's own events too: they come back on the next activation.
		if ( class_exists( 'DFSEO_Brain' ) ) {
			wp_unschedule_hook( DFSEO_Brain::CRON ); // Every one of them, whatever it was for.
		}
		if ( class_exists( 'DFSEO_Brain_Report' ) ) {
			wp_clear_scheduled_hook( DFSEO_Brain_Report::CRON );
		}
		// Same reason: rebuilt on the next load, once this plugin's rules are
		// no longer being added, so its addresses stop routing anywhere.
		delete_option( 'rewrite_rules' );
		// Cached pages carry this plugin's titles, descriptions and schema
		// (and, with Pro, its visit script): they go too (2.18.0).
		DFSEO_Content::purge_page_caches();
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

	/**
	 * A date WordPress stores in GMT (post_date_gmt, post_modified_gmt,
	 * comment_date_gmt), written for search engines in the site's own time
	 * zone with its offset: "2026-01-02T17:42:01+02:00".
	 *
	 * Until 2.17.0 these went through mysql2date( 'c', $gmt, false ), which
	 * reads the value as local time: the GMT clock time came out labelled
	 * with the site's offset, so on a site two hours ahead of GMT every
	 * published and modified date in the schema, social tags and sitemaps
	 * was two hours early.
	 *
	 * @since 2.17.0
	 *
	 * @param string $gmt    "Y-m-d H:i:s" in GMT.
	 * @param string $format PHP date format.
	 * @return string Empty when there is no date (a draft's zero date).
	 */
	public static function gmt_date( string $gmt, string $format = 'c' ): string {
		$gmt = trim( $gmt );
		if ( '' === $gmt || 0 === strpos( $gmt, '0000-00-00' ) ) {
			return '';
		}
		$date = date_create_immutable_from_format( 'Y-m-d H:i:s', $gmt, new DateTimeZone( 'UTC' ) );
		if ( false === $date ) {
			$date = date_create_immutable( $gmt, new DateTimeZone( 'UTC' ) );
		}
		return $date ? $date->setTimezone( wp_timezone() )->format( $format ) : '';
	}

	/**
	 * A post's published or last-modified date, for search engines. Uses
	 * the GMT copy, or the local one when the GMT copy was never set (a
	 * post saved by an importer, say).
	 *
	 * @since 2.17.0
	 *
	 * @param WP_Post $post   The post.
	 * @param string  $field  'date' or 'modified'.
	 * @param string  $format PHP date format.
	 * @return string
	 */
	public static function post_date( WP_Post $post, string $field = 'date', string $format = 'c' ): string {
		$gmt = 'modified' === $field ? (string) $post->post_modified_gmt : (string) $post->post_date_gmt;
		$out = self::gmt_date( $gmt, $format );
		if ( '' !== $out ) {
			return $out;
		}
		$raw = 'modified' === $field ? (string) $post->post_modified : (string) $post->post_date;
		if ( '' === $raw || 0 === strpos( $raw, '0000-00-00' ) ) {
			return '';
		}
		$local = date_create_immutable_from_format( 'Y-m-d H:i:s', $raw, wp_timezone() );
		return $local ? $local->format( $format ) : '';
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
