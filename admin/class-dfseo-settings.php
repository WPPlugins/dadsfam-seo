<?php
/**
 * Settings — registers all plugin options via WordPress Settings API.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Settings {

	const GROUPS = [
		'dfseo_general'  => [ 'dfseo_separator', 'dfseo_title_template', 'dfseo_home_title', 'dfseo_home_description', 'dfseo_og_default_image', 'dfseo_google_verify', 'dfseo_google_verify_file', 'dfseo_bing_verify', 'dfseo_yandex_verify', 'dfseo_pinterest_verify', 'dfseo_norton_verify' ],
		'dfseo_social'   => [ 'dfseo_social_facebook', 'dfseo_social_twitter', 'dfseo_social_instagram', 'dfseo_social_linkedin', 'dfseo_social_youtube', 'dfseo_social_tiktok', 'dfseo_social_pinterest', 'dfseo_social_threads', 'dfseo_social_whatsapp', 'dfseo_social_mastodon', 'dfseo_social_github', 'dfseo_social_telegram', 'dfseo_social_custom', 'dfseo_social_fb_app_id', 'dfseo_twitter_site', 'dfseo_twitter_card_type', 'dfseo_og_enable', 'dfseo_twitter_enable' ],
		'dfseo_sitemap'  => [ 'dfseo_sitemap_post_types', 'dfseo_sitemap_taxonomies', 'dfseo_sitemap_exclude_ids', 'dfseo_ping_engines' ],
		'dfseo_schema'   => [ 'dfseo_schema_org_type', 'dfseo_schema_org_name', 'dfseo_schema_org_logo', 'dfseo_schema_search_box', 'dfseo_schema_enable' ],
		'dfseo_advanced' => [ 'dfseo_noindex_archives', 'dfseo_noindex_author', 'dfseo_noindex_tags', 'dfseo_noindex_paged', 'dfseo_breadcrumbs_enable', 'dfseo_breadcrumbs_separator', 'dfseo_breadcrumbs_home_label', 'dfseo_robots_txt_custom', 'dfseo_track_404', 'dfseo_redirect_enable', 'dfseo_auto_redirect_slug', 'dfseo_hreflang_enable', 'dfseo_redirect_attachments' ],
		'dfseo_geo'      => [ 'dfseo_geo_llms_enable', 'dfseo_geo_llms_summary', 'dfseo_geo_llms_post_count', 'dfseo_geo_ai_control', 'dfseo_geo_ai_mode', 'dfseo_geo_ai_blocked', 'dfseo_geo_speakable' ],
		// The IndexNow key is not here (2.18.1): the tab shows it read-only and
		// changes it with its own button, so this form never sends it.
		'dfseo_indexing' => [ 'dfseo_indexing_auto_submit' ],
	];

	/**
	 * Settings a form shows but never sends (2.18.1): the IndexNow key is
	 * changed only by its own button, and DadsFam SEO Pro's Google key only by
	 * its Connect button. A form with no field for one leaves it alone, even
	 * if an add-on lists it in a group. Until 2.18.1 every press of Save
	 * Settings on the Instant Indexing tab deleted the IndexNow key, and a new
	 * one was made on the next page load.
	 */
	const NEVER_CLEARED = array( 'dfseo_indexnow_key', 'dfseo_google_indexing_key', 'dfseo_google_indexing_json' );

	/**
	 * All settings groups, filterable so DadsFam SEO Pro can register its
	 * own groups (AI Tools, Local SEO) and extend free ones (e.g. the
	 * Google Indexing API keys on the Instant Indexing tab).
	 */
	public static function groups(): array {
		return (array) apply_filters( 'dfseo_settings_groups', self::GROUPS );
	}

	/**
	 * Option keys rendered as checkboxes. Browsers omit unchecked boxes
	 * from POST, so these save an explicit '0' instead of being deleted.
	 * Filterable so Pro can register its own checkbox options.
	 */
	public static function checkbox_keys(): array {
		return (array) apply_filters( 'dfseo_settings_checkbox_keys', [
			'dfseo_noindex_archives', 'dfseo_noindex_author', 'dfseo_noindex_tags',
			'dfseo_noindex_paged', 'dfseo_breadcrumbs_enable', 'dfseo_track_404',
			'dfseo_redirect_enable', 'dfseo_auto_redirect_slug',
			'dfseo_hreflang_enable', 'dfseo_redirect_attachments',
			'dfseo_indexing_auto_submit', 'dfseo_sitemap_news', 'dfseo_og_enable',
			'dfseo_schema_search_box', 'dfseo_ping_engines',
			'dfseo_twitter_enable', 'dfseo_schema_enable',
			'dfseo_geo_llms_enable', 'dfseo_geo_ai_control', 'dfseo_geo_speakable',
		] );
	}

	public function __construct() {
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	public function register_settings(): void {
		foreach ( self::groups() as $group => $options ) {
			foreach ( $options as $option ) {
				register_setting(
					$group,
					$option,
					[ 'sanitize_callback' => [ $this, 'sanitize_option' ] ]
				);
			}
		}
	}

	public function sanitize_option( $value ) {
		if ( is_array( $value ) ) {
			return array_map( 'sanitize_text_field', $value );
		}
		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * Settings that keep their line breaks when saved.
	 *
	 * @since 2.17.0
	 *
	 * @return string[]
	 */
	public static function textarea_keys(): array {
		/**
		 * Settings saved as multi-line text (their line breaks kept).
		 *
		 * @since 2.17.0
		 *
		 * @param string[] $keys Option names.
		 */
		return (array) apply_filters( 'dfseo_settings_textarea_keys', array( 'dfseo_robots_txt_custom', 'dfseo_geo_llms_summary' ) );
	}

	/**
	 * Save settings from a POST.
	 * Handles the custom settings form (not the Settings API form).
	 */
	public static function handle_save( string $group ): bool {
		// Derive the tab name (strip leading 'dfseo_' if present) so the nonce key
		// matches what the settings form generates from $tab (e.g. 'sitemap', not 'dfseo_sitemap').
		$tab = preg_replace( '/^dfseo_/', '', $group );
		if ( ! isset( $_POST["dfseo_settings_nonce_{$tab}"] ) ) return false;
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST["dfseo_settings_nonce_{$tab}"] ) ), "dfseo_save_{$tab}" ) ) return false;
		if ( ! current_user_can( 'manage_options' ) ) return false;

		$checkbox_keys = self::checkbox_keys();
		$groups        = self::groups();
		$options       = $groups[ $group ] ?? [];
		// A Google file name typed into the meta tag box becomes the file to
		// serve; the file box on the same form must not then blank it.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only tested against a fixed pattern.
		$file_in_meta = isset( $_POST['dfseo_google_verify'] ) && '' !== DFSEO_Meta::google_file_from_input( (string) wp_unslash( $_POST['dfseo_google_verify'] ) );
		foreach ( $options as $key ) {
			if ( DFSEO_Meta::GOOGLE_FILE_OPTION === $key && $file_in_meta ) {
				continue;
			}
			if ( ! isset( $_POST[ $key ] ) ) {
				if ( in_array( $key, self::NEVER_CLEARED, true ) ) {
					continue;                       // no field for it on this form
				}
				if ( in_array( $key, $checkbox_keys, true ) ) {
					update_option( $key, '0' );   // explicit "off"
				} else {
					delete_option( $key );          // array / text field cleared
				}
				continue;
			}
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw = wp_unslash( $_POST[ $key ] );
			if ( 'dfseo_ai_api_key' === $key && '' === trim( (string) $raw ) ) {
				// DadsFam SEO Pro 1.10.0 and older (until it is updated): its
				// key box is left empty on the screen, so an empty box keeps
				// the saved key. Pro 1.12.0 has no key and deletes it.
				continue;
			}
			if ( is_array( $raw ) ) {
				$val = array_map( 'sanitize_text_field', $raw );
			} elseif ( in_array( $key, self::textarea_keys(), true ) ) {
				$val = sanitize_textarea_field( $raw );
			} elseif ( in_array( $key, [ 'dfseo_og_default_image', 'dfseo_schema_org_logo' ], true ) ) {
				$val = sanitize_url( $raw );
			} elseif ( isset( DFSEO_Meta::verification_services()[ $key ] ) ) {
				// A whole pasted <meta> tag is fine: its code is kept, and a
				// Google file name is served as that file (2.13.0).
				$val = DFSEO_Meta::sanitize_verification( $raw, $key );
			} else {
				$val = sanitize_text_field( $raw );
			}
			update_option( $key, $val );
		}
		// Regional editions (2.13.0): one structured setting from rows of the
		// Advanced tab, validated as a whole. Problems are reported on the
		// screen and the saved set is left as it was.
		if ( 'dfseo_advanced' === $group && isset( $_POST['dfseo_regional_present'] ) ) {
			$langs    = isset( $_POST['dfseo_regional_lang'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['dfseo_regional_lang'] ) ) : array();
			$urls     = isset( $_POST['dfseo_regional_url'] ) ? array_map( 'esc_url_raw', (array) wp_unslash( $_POST['dfseo_regional_url'] ) ) : array();
			$editions = array();
			foreach ( $langs as $i => $lang ) {
				$editions[] = array(
					'lang' => (string) $lang,
					'url'  => (string) ( $urls[ $i ] ?? '' ),
				);
			}
			// The x-default radio carries its row number on the screen; the
			// address in that row is what it means (blank rows are dropped
			// before saving, so the number alone would point at the wrong row).
			$x_row  = isset( $_POST['dfseo_regional_x_default'] ) ? sanitize_text_field( wp_unslash( $_POST['dfseo_regional_x_default'] ) ) : '';
			$x_url  = ( '' !== $x_row && ctype_digit( $x_row ) ) ? (string) ( $urls[ (int) $x_row ] ?? '' ) : '';
			$result = DFSEO_Hreflang::save_editions(
				array(
					'editions'  => $editions,
					'x_default' => $x_url,
					'same_path' => ! empty( $_POST['dfseo_regional_paths'] ),
				)
			);
			if ( is_wp_error( $result ) ) {
				add_settings_error( 'dfseo_settings', $result->get_error_code(), __( 'Regional editions were not saved:', 'dadsfam-seo' ) . ' ' . $result->get_error_message(), 'error' );
			}
		}

		// Mark that the user has configured the plugin at least once — this
		// permanently suppresses the "Welcome / configure your settings" notice.
		update_option( 'dfseo_settings_saved_once', 1, false );
		return true;
	}
}
