<?php
/**
 * DadsFam SEO — First-Run Setup Wizard
 *
 * Fires once after activation. Guides the user through 5 quick steps:
 * 1. Welcome
 * 2. Your Site (org name, type, homepage description)
 * 3. Social Profiles (the big three)
 * 4. Search Engines (Google Search Console verification)
 * 5. All done — next steps
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Setup {

	const OPTION_DONE    = 'dfseo_setup_wizard_done';
	const OPTION_PENDING = 'dfseo_setup_wizard_pending';

	public function __construct() {
		add_action( 'admin_menu',       [ $this, 'register_page' ] );
		add_action( 'admin_init',       [ $this, 'maybe_redirect' ] );
		add_action( 'wp_ajax_dfseo_wizard_save', [ $this, 'ajax_save_step' ] );
		add_action( 'wp_ajax_dfseo_wizard_skip', [ $this, 'ajax_skip' ] );
	}

	// ── Register hidden wizard page ──────────────────────────────────────────

	public function register_page(): void {
		$hook = add_submenu_page(
			'',                                 // hidden — no parent
			__( 'Setup Wizard', 'dadsfam-seo' ),
			__( 'Setup Wizard', 'dadsfam-seo' ),
			'manage_options',
			'dfseo-setup-wizard',
			[ $this, 'render' ]
		);
		if ( $hook ) {
			// A page with no menu entry has no title WordPress can look up,
			// which left the browser tab blank and logged a PHP 8.1+
			// "passing null to strip_tags()" notice (2.13.0).
			add_action( 'load-' . $hook, array( $this, 'set_screen_title' ) );
		}
	}

	/**
	 * Give the hidden wizard screen its title before the admin header prints.
	 *
	 * @return void
	 */
	public function set_screen_title(): void {
		$GLOBALS['title'] = __( 'Setup Wizard', 'dadsfam-seo' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the admin screen title WordPress could not find for a page without a menu entry.
	}

	// ── Redirect to wizard on first activation ────────────────────────────────

	public static function trigger(): void {
		update_option( self::OPTION_PENDING, '1' );
	}

	public function maybe_redirect(): void {
		if ( ! get_option( self::OPTION_PENDING ) ) return;
		if ( get_option( self::OPTION_DONE ) )      return;
		if ( ! current_user_can( 'manage_options' ) ) return;
		if ( wp_doing_ajax() || wp_doing_cron() )   return;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check, no state change.
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( $current_page === 'dfseo-setup-wizard' ) return;

		delete_option( self::OPTION_PENDING );
		wp_safe_redirect( admin_url( 'admin.php?page=dfseo-setup-wizard' ) );
		exit;
	}

	// ── AJAX: save a wizard step ─────────────────────────────────────────────

	public function ajax_save_step(): void {
		check_ajax_referer( 'dfseo_meta_box', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

		$step = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';

		// The wizard posts a bag of fields whose shape depends on the step, so it
		// cannot be sanitised as one value here. Every field is sanitised at the
		// point it is read below -- sanitize_text_field, sanitize_textarea_field or
		// sanitize_url -- and nothing else touches this array.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is sanitised individually where it is used.
		$data = isset( $_POST['data'] ) ? (array) wp_unslash( $_POST['data'] ) : [];

		switch ( $step ) {
			case 'site':
				if ( ! empty( $data['org_name'] ) )      update_option( 'dfseo_schema_org_name',   sanitize_text_field( $data['org_name'] ) );
				if ( ! empty( $data['org_type'] ) ) {
					// Allowlist, not free text — this option types the site's
					// schema entity and gates the whole Local SEO output.
					$org_type = sanitize_text_field( $data['org_type'] );
					if ( in_array( $org_type, [ 'Organization', 'LocalBusiness', 'Person' ], true ) ) {
						update_option( 'dfseo_schema_org_type', $org_type );
					}
				}
				if ( ! empty( $data['home_title'] ) )    update_option( 'dfseo_home_title',         sanitize_text_field( $data['home_title'] ) );
				if ( ! empty( $data['home_desc'] ) )     update_option( 'dfseo_home_description',   sanitize_textarea_field( $data['home_desc'] ) );
				break;

			case 'social':
				$map = [
					'facebook'  => 'dfseo_social_facebook',
					'twitter'   => 'dfseo_social_twitter',
					'instagram' => 'dfseo_social_instagram',
					'linkedin'  => 'dfseo_social_linkedin',
					'youtube'   => 'dfseo_social_youtube',
					'tiktok'    => 'dfseo_social_tiktok',
				];
				foreach ( $map as $field => $option ) {
					if ( ! empty( $data[ $field ] ) ) {
						update_option( $option, sanitize_url( $data[ $field ] ) );
					}
				}
				break;

			case 'search':
				// A whole pasted <meta> tag keeps its code, and a Google file
				// name is served as that file (2.13.0).
				if ( ! empty( $data['google_verify'] ) ) update_option( 'dfseo_google_verify', DFSEO_Meta::sanitize_verification( (string) $data['google_verify'], 'dfseo_google_verify' ) );
				if ( ! empty( $data['bing_verify'] ) )   update_option( 'dfseo_bing_verify',   DFSEO_Meta::sanitize_verification( (string) $data['bing_verify'], 'dfseo_bing_verify' ) );
				break;
		}

		wp_send_json_success();
	}

	public function ajax_skip(): void {
		check_ajax_referer( 'dfseo_meta_box', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
		update_option( self::OPTION_DONE, '1' );
		wp_send_json_success( [ 'redirect' => admin_url( 'admin.php?page=dfseo-dashboard' ) ] );
	}

	public static function complete(): void {
		update_option( self::OPTION_DONE, '1' );
	}

	public static function is_done(): bool {
		return (bool) get_option( self::OPTION_DONE );
	}

	// ── Render ────────────────────────────────────────────────────────────────

	public function render(): void {
		DFSEO_Icons::start();
		$this->render_markup();
		DFSEO_Icons::end();
	}

	/**
	 * The wizard itself. Wrapped since 2.11.0 so emoji become icons.
	 */
	public function render_markup(): void {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Permission denied.', 'dadsfam-seo' ) );
		// The wizard is a standalone full-page screen with its own stylesheet
		// and script. Enqueued (not inlined) and printed by wp_head()/wp_footer().
		wp_enqueue_style( 'dfseo-wizard', DFSEO_URL . 'assets/css/dfseo-wizard.css', [], DFSEO_VERSION );
		wp_enqueue_script( 'dfseo-wizard', DFSEO_URL . 'assets/js/dfseo-wizard.js', [], DFSEO_VERSION, true );
		wp_localize_script(
			'dfseo-wizard',
			'dfseoWizard',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dfseo_meta_box' ),
				'i18n'    => [
					'confirmSkip' => __( 'Skip setup? You can always run it again from the Dashboard.', 'dadsfam-seo' ),
				],
			]
		);

		require DFSEO_PATH . 'admin/views/setup-wizard.php';
	}
}
