<?php
/**
 * Admin — registers menus, enqueues assets, shows notices.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Admin {

	public function __construct() {
		add_action( 'admin_menu',    [ $this, 'register_menus' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'admin_notices', [ $this, 'admin_notices' ] );
		add_filter( 'plugin_action_links_' . DFSEO_BASENAME, [ $this, 'plugin_action_links' ] );
		add_filter( 'plugin_row_meta', [ $this, 'plugin_row_meta' ], 10, 2 );
		add_filter( 'admin_body_class', [ $this, 'add_theme_body_class' ] );
		add_action( 'wp_ajax_dfseo_set_theme', [ $this, 'ajax_set_theme' ] );
	}

	/** The admin colour theme for the current user: auto | light | dark. */
	public static function current_theme(): string {
		$t = get_user_meta( get_current_user_id(), 'dfseo_admin_theme', true );
		return in_array( $t, [ 'auto', 'light', 'dark' ], true ) ? $t : 'auto';
	}

	/** True only on the plugin's own admin screens (never post.php etc). */
	public static function is_dfseo_screen(): bool {
		if ( ! function_exists( 'get_current_screen' ) ) return false;
		$screen = get_current_screen();
		return $screen && strpos( $screen->id, 'dfseo' ) !== false;
	}

	/**
	 * Add theme classes to the admin body — ONLY on the plugin's own screens.
	 *
	 * v2.0.0: previously this ran on EVERY admin page, which (combined with a
	 * CSS rule painting #wpcontent dark) forced dark mode onto the post editor
	 * and other plugins' panels. The theme system is now fully contained.
	 */
	public function add_theme_body_class( string $classes ): string {
		if ( ! self::is_dfseo_screen() ) return $classes;

		$mode = self::current_theme();          // auto | light | dark
		$classes .= ' dfseo-screen dfseo-mode-' . $mode; // dfseo-screen scopes the 2.11.0 page styles; the mode drives the toggle icon and gates the JS
		// For explicit choices we can also set the effective theme server-side
		// (avoids a flash); 'auto' is resolved by JS from the OS preference.
		if ( $mode === 'dark' )  $classes .= ' dfseo-theme-dark';
		if ( $mode === 'light' ) $classes .= ' dfseo-theme-light';
		return $classes;
	}

	/** Persist the user's theme choice. */
	public function ajax_set_theme(): void {
		if ( ! check_ajax_referer( 'dfseo_meta_box', 'nonce', false ) ) wp_send_json_error();
		$theme = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : 'auto';
		if ( ! in_array( $theme, [ 'auto', 'light', 'dark' ], true ) ) $theme = 'auto';
		update_user_meta( get_current_user_id(), 'dfseo_admin_theme', $theme );
		wp_send_json_success( [ 'theme' => $theme ] );
	}

	// ─── Menus ──────────────────────────────────────────────────────────────

	public function register_menus(): void {
		$premium = dfseo_is_premium();
		$icon    = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a0a5aa" d="M10 2a8 8 0 100 16A8 8 0 0010 2zm0 14.5A6.5 6.5 0 1110 3.5a6.5 6.5 0 010 13zm.75-9.25a.75.75 0 01-.75.75H8.5a.5.5 0 000 1h1.5a1.75 1.75 0 010 3.5H9v.75a.75.75 0 01-1.5 0V12.5a.75.75 0 01.75-.75H10a.25.25 0 000-.5H8.5A1.75 1.75 0 118.5 8h1.25a.75.75 0 01.75.75 .75.75 0 01-.75.75H8.5a.25.25 0 000 .5H10a1.75 1.75 0 011.75 1.75v.25h.25a.75.75 0 010 1.5h-.25v.75a.75.75 0 01-1.5 0"/></svg>' );

		add_menu_page(
			__( 'DadsFam SEO', 'dadsfam-seo' ),
			__( 'DadsFam SEO', 'dadsfam-seo' ),
			'manage_options',
			'dfseo-dashboard',
			[ $this, 'page_dashboard' ],
			$icon,
			90
		);

		add_submenu_page( 'dfseo-dashboard', __( 'Dashboard', 'dadsfam-seo' ), __( 'Dashboard', 'dadsfam-seo' ), 'manage_options', 'dfseo-dashboard', [ $this, 'page_dashboard' ] );
		add_submenu_page( 'dfseo-dashboard', __( 'Settings', 'dadsfam-seo' ),  __( 'Settings', 'dadsfam-seo' ),  'manage_options', 'dfseo-settings',  [ $this, 'page_settings' ] );
		add_submenu_page( 'dfseo-dashboard', __( 'Health Check', 'dadsfam-seo' ), __( 'Health Check', 'dadsfam-seo' ), 'manage_options', 'dfseo-health', [ $this, 'page_health' ] );
		add_submenu_page( 'dfseo-dashboard', __( 'SEO Brain', 'dadsfam-seo' ), __( 'SEO Brain', 'dadsfam-seo' ), 'manage_options', 'dfseo-brain', array( $this, 'page_brain' ) );

		/**
		 * Extension point — DadsFam SEO Pro registers its Redirects,
		 * Analytics, Bulk Editor and License pages here (same slugs as the
		 * free teasers below, so every link keeps working either way).
		 *
		 * @param string $parent Parent menu slug.
		 */
		do_action( 'dfseo_admin_menu', 'dfseo-dashboard' );

		// Pro not installed → register teaser pages that render the upgrade overlay.
		if ( ! dfseo_pro_active() ) {
			add_submenu_page( 'dfseo-dashboard', __( 'Redirects', 'dadsfam-seo' ), $this->maybe_lock( __( 'Redirects', 'dadsfam-seo' ), $premium ), 'manage_options', 'dfseo-redirects',  [ $this, 'page_redirects' ] );
			add_submenu_page( 'dfseo-dashboard', __( 'Analytics', 'dadsfam-seo' ), $this->maybe_lock( __( 'Analytics', 'dadsfam-seo' ), $premium ), 'manage_options', 'dfseo-analytics',  [ $this, 'page_analytics' ] );
			add_submenu_page( 'dfseo-dashboard', __( 'Bulk Editor', 'dadsfam-seo' ), $this->maybe_lock( __( 'Bulk Editor', 'dadsfam-seo' ), $premium ), 'manage_options', 'dfseo-bulk-edit', [ $this, 'page_bulk_edit' ] );
		}

		add_submenu_page( 'dfseo-dashboard', __( 'What\'s new', 'dadsfam-seo' ), __( 'What\'s new', 'dadsfam-seo' ), 'manage_options', 'dfseo-changelog', [ $this, 'page_changelog' ] );
		add_submenu_page( 'dfseo-dashboard', __( 'Support', 'dadsfam-seo' ), __( 'Support', 'dadsfam-seo' ), 'manage_options', 'dfseo-support', [ $this, 'page_support' ] );
	}

	private function maybe_lock( string $label, bool $active ): string {
		return $active ? $label : $label . ' <span class="dashicons dashicons-lock" style="font-size:14px;width:14px;height:14px;vertical-align:-2px;opacity:.7" aria-hidden="true"></span>';
	}

	// ─── Page renderers ─────────────────────────────────────────────────────

	// 2.11.0: every screen is drawn through DFSEO_Icons, which swaps the
	// emoji the views were written with for the plugin's own SVG icons.
	public function page_dashboard(): void {
		DFSEO_Icons::start();
		require DFSEO_PATH . 'admin/views/dashboard.php';
		DFSEO_Icons::end();
	}
	public function page_health(): void {
		DFSEO_Icons::start();
		require DFSEO_PATH . 'admin/views/health.php';
		DFSEO_Icons::end();
	}

	/**
	 * The self-learning SEO Brain (2.12.0).
	 */
	public function page_brain(): void {
		DFSEO_Icons::start();
		require DFSEO_PATH . 'admin/views/brain.php';
		DFSEO_Icons::end();
	}

	public function page_settings(): void {
		DFSEO_Icons::start();
		require DFSEO_PATH . 'admin/views/settings.php';
		DFSEO_Icons::end();
	}
	public function page_redirects(): void {
		DFSEO_Icons::start();
		DFSEO_Core::premium_overlay( 'Redirect Manager' );
		DFSEO_Icons::end();
	}
	public function page_analytics(): void {
		DFSEO_Icons::start();
		$dfseo_page = 'analytics'; include DFSEO_PATH . 'admin/views/partials/header.php';
		DFSEO_Core::premium_overlay( 'Analytics Dashboard' );
		DFSEO_Icons::end();
	}
	public function page_bulk_edit(): void {
		DFSEO_Icons::start();
		$dfseo_page = 'bulk-edit'; include DFSEO_PATH . 'admin/views/partials/header.php';
		DFSEO_Core::premium_overlay( 'Bulk SEO Editor' );
		DFSEO_Icons::end();
	}
	public function page_changelog(): void {
		DFSEO_Icons::start();
		require DFSEO_PATH . 'admin/views/changelog.php';
		DFSEO_Icons::end();
	}
	public function page_support(): void {
		DFSEO_Icons::start();
		require DFSEO_PATH . 'admin/views/support.php';
		DFSEO_Icons::end();
	}

	/**
	 * The last Health Check report, for showing straight away on the next visit.
	 *
	 * @return array|null
	 */
	public static function health_last() {
		$last = get_option( 'dfseo_health_last', array() );
		if ( ! is_array( $last ) || empty( $last['time'] ) || empty( $last['data'] ) ) {
			return null;
		}
		return array(
			'data' => $last['data'],
			'ago'  => human_time_diff( (int) $last['time'] ),
		);
	}

	// ─── Assets ─────────────────────────────────────────────────────────────

	public function enqueue_assets( string $hook ): void {
		$dfseo_pages = [
			'toplevel_page_dfseo-dashboard',
			'dadsfam-seo_page_dfseo-settings',
			'dadsfam-seo_page_dfseo-redirects',
			'dadsfam-seo_page_dfseo-analytics',
			'dadsfam-seo_page_dfseo-bulk-edit',
			'dadsfam-seo_page_dfseo-license',
		];
		$is_dfseo_page = in_array( $hook, $dfseo_pages, true )
			|| strpos( $hook, 'dfseo' ) !== false;
		$is_post_edit  = in_array( $hook, [ 'post.php', 'post-new.php' ], true );

		// The welcome notice lives on the Dashboard and Plugins screens, which
		// are not plugin screens — so its dismiss script is enqueued here,
		// before the early return below.
		if ( self::should_show_welcome() ) {
			wp_enqueue_script( 'dfseo-notice', DFSEO_URL . 'assets/js/dfseo-notice.js', [], DFSEO_VERSION, true );
			wp_localize_script(
				'dfseo-notice',
				'dfseoNotice',
				[
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'dfseo_meta_box' ),
				]
			);
		}

		if ( ! $is_dfseo_page && ! $is_post_edit ) return;

		wp_enqueue_style(
			'dfseo-admin',
			DFSEO_URL . 'assets/css/dfseo-admin.css',
			[],
			DFSEO_VERSION
		);
		// 2.11.0: the design layer and the icon set, on every plugin screen and the editor.
		wp_enqueue_style( 'dfseo-ui', DFSEO_URL . 'assets/css/dfseo-ui.css', array( 'dfseo-admin' ), DFSEO_VERSION );
		wp_enqueue_script( 'dfseo-icons', DFSEO_URL . 'assets/js/dfseo-icons.js', array(), DFSEO_VERSION, true );

		wp_enqueue_script(
			'dfseo-admin',
			DFSEO_URL . 'assets/js/dfseo-admin.js',
			[ 'jquery', 'wp-util' ],
			DFSEO_VERSION,
			true
		);

		// ── Per-screen bundles (2.9.0) ───────────────────────────────────────
		// These used to be printed inline at the bottom of their views. They
		// are separate files so nothing is inlined, and each is only loaded on
		// the screen that needs it.
		$screen_id = function_exists( 'get_current_screen' ) && get_current_screen() ? get_current_screen()->id : '';

		if ( false !== strpos( $screen_id, 'dfseo-brain' ) ) {
			wp_enqueue_style( 'dfseo-brain', DFSEO_URL . 'assets/css/dfseo-brain.css', array( 'dfseo-ui' ), DFSEO_VERSION );
			wp_enqueue_script( 'dfseo-brain', DFSEO_URL . 'assets/js/dfseo-brain.js', array(), DFSEO_VERSION, true );
			wp_localize_script(
				'dfseo-brain',
				'dfseoBrain',
				array(
					'ajax'  => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( 'dfseo_brain' ),
					'i18n'  => array(
						'failed'       => __( 'Something went wrong. Please try again.', 'dadsfam-seo' ),
						/* translators: 1: pages read, 2: pages in total. */
						'reading'      => __( '%1$d of %2$d pages read', 'dadsfam-seo' ),
						'thinking'     => __( 'Thinking about what I found…', 'dadsfam-seo' ),
						'waiting'      => __( 'Waiting for the run in progress to finish…', 'dadsfam-seo' ),
						'modeSaved'    => __( 'Got it.', 'dadsfam-seo' ),
						'dismissed'    => __( 'Noted — I will not suggest that again.', 'dadsfam-seo' ),
						'undone'       => __( 'Undone', 'dadsfam-seo' ),
						/* translators: %d: number of fixes. */
						'appliedAll'   => __( '%d fixes applied.', 'dadsfam-seo' ),
						/* translators: 1: fixes applied so far, 2: fixes in total. */
						'applying'     => __( 'Applying fixes… %1$d of %2$d', 'dadsfam-seo' ),
						/* translators: %d: number of changes. */
						'undoneAll'    => __( '%d changes undone.', 'dadsfam-seo' ),
						'fixOn'        => __( 'Switched on.', 'dadsfam-seo' ),
						'fixOff'       => __( 'Switched off — I will not make that kind of change.', 'dadsfam-seo' ),
						'spellSaved'   => __( 'Saved. What I write from now on is spelled this way.', 'dadsfam-seo' ),
						'xraying'      => __( 'Reading the page…', 'dadsfam-seo' ),
						'noPage'       => __( 'I cannot read that page.', 'dadsfam-seo' ),
						'keywordIdeas' => __( 'Keywords I would pick', 'dadsfam-seo' ),
						'current'      => __( 'Current keyword:', 'dadsfam-seo' ),
						'description'  => __( 'Description from your own words', 'dadsfam-seo' ),
						'none'         => __( 'Not enough full sentences on the page to write one.', 'dadsfam-seo' ),
						/* translators: 1: words, 2: links in, 3: importance 0-100. */
						'pageStats'    => __( '%1$d words · %2$d links in · importance %3$d/100', 'dadsfam-seo' ),
						'takeaways'    => __( 'Key takeaways (for AI answers)', 'dadsfam-seo' ),
						'questions'    => __( 'Question headings worth adding', 'dadsfam-seo' ),
						'related'      => __( 'Pages to link to', 'dadsfam-seo' ),
						'linked'       => __( 'already linked', 'dadsfam-seo' ),
						'notLinked'    => __( 'not linked yet', 'dadsfam-seo' ),
						'broken'       => __( 'Links on this page that lead nowhere:', 'dadsfam-seo' ),
						'copy'         => __( 'Copy', 'dadsfam-seo' ),
						'copied'       => __( 'Copied.', 'dadsfam-seo' ),
						// DadsFam AI in the X-ray (2.17.0).
						'aiBadge'      => __( 'DadsFam AI · on your server', 'dadsfam-seo' ),
						/* translators: %s: topic name. */
						'aiTopic'      => __( 'Topic: %s', 'dadsfam-seo' ),
						'aiPillar'     => __( 'the main page of this topic', 'dadsfam-seo' ),
						'aiNoTopic'    => __( 'Not part of a topic yet', 'dadsfam-seo' ),
						'aiTitles'     => __( 'SEO titles that fit Google', 'dadsfam-seo' ),
						'aiDescs'      => __( 'Meta descriptions from your own words', 'dadsfam-seo' ),
						'aiKeywords'   => __( 'Focus keywords people would type', 'dadsfam-seo' ),
						'aiFrom'       => array(
							'search'  => __( 'searched', 'dadsfam-seo' ),
							'title'   => __( 'your title', 'dadsfam-seo' ),
							'page'    => __( 'your page', 'dadsfam-seo' ),
							'topic'   => __( 'topic', 'dadsfam-seo' ),
							'product' => __( 'product', 'dadsfam-seo' ),
							'brand'   => __( 'your name', 'dadsfam-seo' ),
						),
						'aiTaken'      => __( 'another page uses it', 'dadsfam-seo' ),
						'aiAnswer'     => __( 'The answer AI engines would quote', 'dadsfam-seo' ),
						/* translators: %s: the question. */
						'aiAnswerFor'  => __( 'For: %s', 'dadsfam-seo' ),
						'aiNoAnswer'   => __( 'This page answers no single question, so there is nothing to quote. That is fine for a front page, a service page or a contact page.', 'dadsfam-seo' ),
						'aiFaq'        => __( 'FAQ from this page', 'dadsfam-seo' ),
						'aiFaqNone'    => __( 'No headings here ask a question or say what something is. Headings like "How much does it cost?" with a short answer under them become an FAQ.', 'dadsfam-seo' ),
						'aiQuestions'  => __( 'What people ask, and whether this page answers', 'dadsfam-seo' ),
						'aiAnswered'   => __( 'answered', 'dadsfam-seo' ),
						'aiOpen'       => __( 'not answered', 'dadsfam-seo' ),
						/* translators: %s: times shown in Google. */
						'aiSearched'   => __( 'searched · %s views', 'dadsfam-seo' ),
						'aiFromPage'   => __( 'your heading', 'dadsfam-seo' ),
						'aiFromIdea'   => __( 'often asked', 'dadsfam-seo' ),
						'aiReview'     => __( 'Fix first', 'dadsfam-seo' ),
						'aiReviewNone' => __( 'Nothing important to fix on this page.', 'dadsfam-seo' ),
						'aiCopyFaq'    => __( 'Copy the FAQ', 'dadsfam-seo' ),
					),
				)
			);
		}

		if ( false !== strpos( $screen_id, 'dfseo-health' ) ) {
			wp_enqueue_script( 'dfseo-health', DFSEO_URL . 'assets/js/dfseo-health.js', [], DFSEO_VERSION, true );
			wp_localize_script(
				'dfseo-health',
				'dfseoHealth',
				[
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'dfseo_health' ),
					'last'    => self::health_last(),
					'i18n'    => [
						'checking'    => __( 'Checking your site…', 'dadsfam-seo' ),
						/* translators: %s: how long ago, e.g. "2 hours" */
						'lastChecked' => __( 'Last checked %s ago', 'dadsfam-seo' ),
						'recheck'     => __( 'Check again', 'dadsfam-seo' ),
						'failed'      => __( 'Something went wrong running the check. Please try again.', 'dadsfam-seo' ),
						'needsYou'    => __( 'Needs you', 'dadsfam-seo' ),
						'verdictGood' => __( 'Looking good.', 'dadsfam-seo' ),
						'verdictWarn' => __( 'A few things to sort out.', 'dadsfam-seo' ),
						'verdictBad'  => __( 'Some real problems here.', 'dadsfam-seo' ),
						/* translators: 1: passing count, 2: warning count, 3: failing count */
						'counts'      => __( '%1$d passing · %2$d worth a look · %3$d need fixing', 'dadsfam-seo' ),
					],
				]
			);
		}

		// The Instant Indexing screen is a tab of the settings page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab name, decides which asset to load.
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'indexing' === $current_tab && false !== strpos( $screen_id, 'dfseo-settings' ) ) {
			wp_enqueue_script( 'dfseo-indexing', DFSEO_URL . 'assets/js/dfseo-indexing.js', [ 'jquery' ], DFSEO_VERSION, true );
			wp_localize_script(
				'dfseo-indexing',
				'dfseoIndexing',
				[
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'dfseo_meta_box' ),
					'i18n'    => [
						'confirmNewKey' => __( 'Generate a new key? The old verification file URL will stop working.', 'dadsfam-seo' ),
						'needUrl'       => __( 'Please enter at least one URL.', 'dadsfam-seo' ),
						'submitFailed'  => __( 'Submission failed.', 'dadsfam-seo' ),
						'confirmClear'  => __( 'Clear all history?', 'dadsfam-seo' ),
					],
				]
			);
		}

		if ( $is_post_edit ) {
			wp_enqueue_script(
				'dfseo-analysis',
				DFSEO_URL . 'assets/js/dfseo-analysis.js',
				[ 'jquery', 'dfseo-admin', 'wp-util' ],
				DFSEO_VERSION,
				true
			);
			wp_enqueue_script(
				'dfseo-serp-preview',
				DFSEO_URL . 'assets/js/dfseo-serp-preview.js',
				[ 'jquery', 'dfseo-admin' ],
				DFSEO_VERSION,
				true
			);
		}

		// Reading which post the editor is on so the meta box can be primed. Read
		// only, and the value is cast to an integer before use.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only editor context, no state change.
		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;

		wp_localize_script( 'dfseo-admin', 'dfseoAdmin', [
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'restUrl'     => rest_url( 'dfseo/v1/' ),
			'restNonce'   => wp_create_nonce( 'wp_rest' ),
			'nonce'       => wp_create_nonce( 'dfseo_meta_box' ),
			'postId'      => $post_id,
			'theme'       => self::current_theme(),
			'isPremium'   => dfseo_is_premium(),
			'siteName'    => get_bloginfo( 'name' ),
			'separator'   => get_option( 'dfseo_separator', '–' ),
			'checks'      => class_exists( 'DFSEO_Analysis' ) ? DFSEO_Analysis::check_labels() : array(),
			'i18n'        => [
				'nothingToJudge'    => __( 'Nothing to judge on this page yet.', 'dadsfam-seo' ),
				'needsWork'         => __( 'Needs improvement', 'dadsfam-seo' ),
				'couldBeBetter'     => __( 'Could be better', 'dadsfam-seo' ),
				'checksGood'        => __( 'Good', 'dadsfam-seo' ),
				'notApplicable'     => __( 'Does not apply here', 'dadsfam-seo' ),
				'noChecks'          => __( 'No checks returned.', 'dadsfam-seo' ),
				'loading'           => __( 'Analysing…', 'dadsfam-seo' ),
				'noMatch'           => __( 'Nothing on this tab matches that.', 'dadsfam-seo' ),
				'tryTab'            => __( 'Try:', 'dadsfam-seo' ),
				'unsaved'           => __( 'You have unsaved changes on this tab', 'dadsfam-seo' ),
				'premiumRequired'   => __( 'The DadsFam AI tools in the editor come with DadsFam SEO Pro.', 'dadsfam-seo' ),
				'aiFailed'          => __( 'DadsFam AI could not finish that. Please try again.', 'dadsfam-seo' ),
				'saved'             => __( 'Saved!', 'dadsfam-seo' ),
				'errorSaving'       => __( 'Error saving. Please try again.', 'dadsfam-seo' ),
				'confirmDelete'     => __( 'Are you sure you want to delete this?', 'dadsfam-seo' ),
				'noKeyword'         => __( 'Enter a focus keyword to run analysis.', 'dadsfam-seo' ),
				'good'              => __( 'Great', 'dadsfam-seo' ),
				'ok'                => __( 'Needs Work', 'dadsfam-seo' ),
				'poor'              => __( 'Poor', 'dadsfam-seo' ),
			],
		] );
	}

	// ─── Notices ─────────────────────────────────────────────────────────────

	public function admin_notices(): void {
		// Suppress on our own pages
		$screen = get_current_screen();
		if ( $screen && strpos( $screen->id, 'dfseo' ) !== false ) return;

		$user_id = get_current_user_id();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag, no state change.
		$notice  = isset( $_GET['dfseo_notice'] ) ? sanitize_key( wp_unslash( $_GET['dfseo_notice'] ) ) : '';

		// URL-based notice (after license action)
		if ( $notice === 'license_activated' ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'DadsFam SEO Pro activated! All Pro features are now unlocked.', 'dadsfam-seo' ) . '</p></div>';
		} elseif ( $notice === 'license_deactivated' ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'DadsFam SEO Pro licence deactivated.', 'dadsfam-seo' ) . '</p></div>';
		} elseif ( $notice === 'license_error' ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice text, escaped on output.
			$msg = isset( $_GET['dfseo_msg'] ) ? rawurldecode( sanitize_text_field( wp_unslash( $_GET['dfseo_msg'] ) ) ) : '';
			echo '<div class="notice notice-error"><p>' . esc_html__( 'DadsFam SEO: Licence error — ', 'dadsfam-seo' ) . esc_html( $msg ) . '</p></div>';
		}

		// Welcome notice.
		//
		// Guideline 11: this must not follow the user around the admin. It is
		// shown only on the Dashboard and the Plugins screen — the two places
		// somebody lands right after activating — and only until the plugin is
		// configured or the notice is dismissed. It never appears on anybody
		// else's screens.
		if ( ! self::should_show_welcome() ) {
			return;
		}

		echo '<div class="notice notice-info is-dismissible dfseo-notice" data-notice="welcome" id="dfseo-welcome-notice">';
		echo '<p>' . sprintf(
			/* translators: 1: opening link tag, 2: closing link tag. */
			esc_html__( 'Welcome to DadsFam SEO! Start by %1$sconfiguring your settings%2$s.', 'dadsfam-seo' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=dfseo-settings' ) ) . '">',
			'</a>'
		) . '</p>';
		echo '</div>';
	}

	/**
	 * Should the one-time welcome notice appear on this screen?
	 *
	 * Kept in one place because both the notice itself and the enqueue of its
	 * dismiss script have to agree.
	 *
	 * @return bool
	 */
	public static function should_show_welcome(): bool {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, [ 'dashboard', 'plugins' ], true ) ) {
			return false;
		}

		$done = get_user_meta( get_current_user_id(), 'dfseo_dismissed_welcome', true )
			|| get_option( 'dfseo_welcome_dismissed' )
			|| get_option( 'dfseo_setup_wizard_done' )
			|| get_option( 'dfseo_settings_saved_once' );

		return ! $done && (string) get_option( 'dfseo_version', '' ) === DFSEO_VERSION;
	}

	// ─── Plugin links ───────────────────────────────────────────────────────

	public function plugin_action_links( array $links ): array {
		$custom = [
			'<a href="' . esc_url( admin_url( 'admin.php?page=dfseo-settings' ) ) . '">' . esc_html__( 'Settings', 'dadsfam-seo' ) . '</a>',
		];
		if ( ! dfseo_is_premium() ) {
			$custom[] = '<a href="' . esc_url( dfseo_upgrade_url() ) . '"' . ( dfseo_pro_active() ? '' : ' target="_blank" rel="noopener"' ) . '>' . esc_html__( 'Go Pro', 'dadsfam-seo' ) . '</a>';
		}
		return array_merge( $custom, $links );
	}

	public function plugin_row_meta( array $links, string $file ): array {
		if ( $file !== DFSEO_BASENAME ) return $links;
		$links[] = '<a href="https://plugins.dadsfam.co.za/" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'dadsfam-seo' ) . '</a>';
		$links[] = '<a href="mailto:support@dadsfam.co.za">' . esc_html__( 'Support', 'dadsfam-seo' ) . '</a>';
		return $links;
	}
}
