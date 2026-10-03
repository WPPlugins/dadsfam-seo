<?php
/**
 * AJAX handlers — nonce-verified admin-ajax endpoints.
 * @package DadsFam_SEO
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class DFSEO_Ajax {

	public function __construct() {
		add_action( 'wp_ajax_dfseo_save_meta',      [ $this, 'save_meta' ] );
		add_action( 'wp_ajax_dfseo_get_post_data',  [ $this, 'get_post_data' ] );
		add_action( 'wp_ajax_dfseo_dismiss_notice', [ $this, 'dismiss_notice' ] );
		add_action( 'wp_ajax_dfseo_run_analysis',   [ $this, 'run_analysis' ] );
	}

	public function save_meta(): void {
		check_ajax_referer( 'dfseo_meta_box', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) wp_send_json_error( 'Permission denied' );

		$string_fields = [
			'_dfseo_focus_keyword' => 'sanitize_text_field',
			'_dfseo_title'         => 'sanitize_text_field',
			'_dfseo_meta_desc'     => 'sanitize_textarea_field',
			'_dfseo_canonical'     => 'sanitize_url',
		];
		foreach ( $string_fields as $key => $fn ) {
			if ( isset( $_POST[ $key ] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				update_post_meta( $post_id, $key, call_user_func( $fn, wp_unslash( $_POST[ $key ] ) ) );
			}
		}
		foreach ( [ '_dfseo_noindex', '_dfseo_nofollow', '_dfseo_noarchive', '_dfseo_nosnippet' ] as $key ) {
			$val = ! empty( $_POST[ $key ] ) && $_POST[ $key ] === '1' ? '1' : '';
			if ( $val ) update_post_meta( $post_id, $key, '1' );
			else        delete_post_meta( $post_id, $key );
		}
		if ( isset( $_POST['_dfseo_og_image_id'] ) ) {
			$img_id = isset( $_POST['_dfseo_og_image_id'] ) ? absint( wp_unslash( $_POST['_dfseo_og_image_id'] ) ) : 0;
			if ( $img_id ) update_post_meta( $post_id, '_dfseo_og_image_id', $img_id );
			else           delete_post_meta( $post_id, '_dfseo_og_image_id' );
		}
		/**
		 * Extension point — DadsFam SEO Pro persists its extra fields here
		 * (e.g. FAQ schema items). Nonce + capability already verified above.
		 *
		 * @param int $post_id Post being saved.
		 */
		do_action( 'dfseo_ajax_save_meta_pro', $post_id );

		dfseo()->analysis->update_post_score( $post_id );
		wp_send_json_success( [ 'score' => (int) get_post_meta( $post_id, '_dfseo_score', true ) ] );
	}

	public function get_post_data(): void {
		check_ajax_referer( 'dfseo_meta_box', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) wp_send_json_error();
		wp_send_json_success( [
			'focus_keyword' => get_post_meta( $post_id, '_dfseo_focus_keyword', true ),
			'title'         => get_post_meta( $post_id, '_dfseo_title',         true ),
			'meta_desc'     => get_post_meta( $post_id, '_dfseo_meta_desc',     true ),
			'seo_score'     => (int) get_post_meta( $post_id, '_dfseo_score',   true ),
		] );
	}

	public function dismiss_notice(): void {
		if ( ! check_ajax_referer( 'dfseo_meta_box', 'nonce', false ) ) wp_send_json_error();
		$notice = isset( $_POST['notice'] ) ? sanitize_key( wp_unslash( $_POST['notice'] ) ) : '';
		update_user_meta( get_current_user_id(), "dfseo_dismissed_{$notice}", 1 );
		// The welcome notice is global (shows on every admin page), so also store
		// a site-wide flag — this guarantees it never reappears for anyone.
		if ( $notice === 'welcome' ) {
			update_option( 'dfseo_welcome_dismissed', 1, false );
		}
		wp_send_json_success();
	}

	public function run_analysis(): void {
		check_ajax_referer( 'dfseo_meta_box', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) wp_send_json_error();
		$overrides = [
			'focus_keyword' => sanitize_text_field( wp_unslash( $_POST['focus_keyword'] ?? '' ) ),
			'title'         => sanitize_text_field( wp_unslash( $_POST['title']         ?? '' ) ),
			'meta_desc'     => sanitize_textarea_field( wp_unslash( $_POST['meta_desc'] ?? '' ) ),
		];
		// Only what the editor actually sent overrides the saved post. Before
		// 2.11.3 a missing content field became an empty string, so the block
		// editor, which never sent one, was scored as a blank page.
		if ( isset( $_POST['content'] ) ) {
			$overrides['content'] = wp_kses_post( wp_unslash( $_POST['content'] ) );
		}
		if ( isset( $_POST['post_title'] ) ) {
			$overrides['post_title'] = sanitize_text_field( wp_unslash( $_POST['post_title'] ) );
		}
		if ( isset( $_POST['featured_id'] ) ) {
			$overrides['featured_id'] = absint( wp_unslash( $_POST['featured_id'] ) );
		}
		if ( isset( $_POST['gallery_ids'] ) ) {
			$overrides['gallery_ids'] = sanitize_text_field( wp_unslash( $_POST['gallery_ids'] ) );
		}
		$result = dfseo()->analysis->analyse_post( $post_id, $overrides );
		wp_send_json_success( $result );
	}
}
