<?php
/**
 * DadsFam SEO — Instant Indexing
 *
 * FREE:
 *   IndexNow — instantly notifies Bing, Yandex, DuckDuckGo, Seznam, Naver…
 *   Auto-submit on publish/update/delete.
 *   Manual bulk URL submission.
 *
 * PREMIUM:
 *   Google Indexing API (service-account JSON) for direct Google notification.
 *   A simple Google API key can also be stored for future use.
 *
 * History stores { url, time, google_response, bing_response } per entry.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Indexing {

	const OPT_INDEXNOW_KEY  = 'dfseo_indexnow_key';
	const OPT_GOOGLE_KEY    = 'dfseo_google_indexing_key';   // simple API key
	const OPT_GOOGLE_JSON   = 'dfseo_google_indexing_json';  // service account JSON (premium)
	const OPT_AUTO_SUBMIT   = 'dfseo_indexing_auto_submit';
	const OPT_LOG           = 'dfseo_indexing_log';
	const LOG_LIMIT         = 100;
	const INDEXNOW_ENDPOINT = 'https://api.indexnow.org/indexnow';

	/** Addresses waiting to be sent, and the run that sends them (2.17.0). */
	const OPT_QUEUE  = 'dfseo_indexing_queue';
	const CRON_FLUSH = 'dfseo_indexing_flush';

	public function __construct() {
		add_action( 'template_redirect', array( $this, 'serve_verification_file' ) );
		add_action( 'transition_post_status', array( $this, 'on_status_change' ), 10, 3 );
		add_action( 'before_delete_post', array( $this, 'on_delete_post' ) );
		add_action( self::CRON_FLUSH, array( $this, 'flush_queue' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest' ) );
		add_action( 'wp_ajax_dfseo_generate_indexnow_key', array( $this, 'ajax_generate_key' ) );
		add_action( 'wp_ajax_dfseo_bulk_index_submit', array( $this, 'ajax_bulk_submit' ) );
		add_action( 'wp_ajax_dfseo_clear_indexing_log', array( $this, 'ajax_clear_log' ) );

		if ( ! get_option( self::OPT_INDEXNOW_KEY ) ) {
			update_option( self::OPT_INDEXNOW_KEY, $this->generate_key() );
		}
	}

	// ─── Key helpers ─────────────────────────────────────────────────────────

	public function generate_key(): string {
		return substr( bin2hex( random_bytes( 32 ) ), 0, 32 );
	}

	public function get_key(): string {
		return (string) get_option( self::OPT_INDEXNOW_KEY, '' );
	}

	/**
	 * Serve the key file IndexNow checks before it accepts a submission, at
	 * the address every submission names: home_url( '/<key>.txt' ).
	 *
	 * Until 2.18.1 the file was only found at the root of the domain, so on a
	 * site installed in a folder (example.com/blog) the address the
	 * submissions named answered "not found", and IndexNow refused them all.
	 *
	 * @return void
	 */
	public function serve_verification_file(): void {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path        = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		// Cheap test first, so ordinary page views never read the key.
		if ( '.txt' !== substr( $path, -4 ) ) {
			return;
		}
		$key  = $this->get_key();
		$home = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
		if ( '' === $key || $home . '/' . $key . '.txt' !== $path ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex' );
		echo esc_html( $key );
		exit;
	}

	// ─── Auto-submit on publish / delete ──────────────────────────────────────

	public function on_status_change( string $new, string $old, WP_Post $post ): void {
		if ( get_option( self::OPT_AUTO_SUBMIT, '1' ) !== '1' ) {
			return;
		}
		if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, $this->watched_types(), true ) ) {
			return;
		}
		$url = get_permalink( $post );
		if ( ! $url ) {
			return;
		}
		if ( $new === 'publish' ) {
			$this->queue( $url, 'URL_UPDATED' );
		} elseif ( $old === 'publish' && $new !== 'publish' ) {
			$this->queue( $url, 'URL_DELETED' );
		}
	}

	public function on_delete_post( int $post_id ): void {
		if ( get_option( self::OPT_AUTO_SUBMIT, '1' ) !== '1' ) {
			return;
		}
		$post = get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, $this->watched_types(), true ) ) {
			return;
		}
		if ( $post->post_status !== 'publish' ) {
			return;
		}
		$url = get_permalink( $post );
		if ( $url ) {
			$this->queue( $url, 'URL_DELETED' );
		}
	}

	/**
	 * Send an address in the background, a minute later, with any others
	 * changed meanwhile (2.17.0). Publishing never waits on a search engine,
	 * and an import of a thousand posts sends one request, not a thousand.
	 * A local or staging copy of the site sends nothing: search engines
	 * cannot reach it, and must not index it.
	 *
	 * @param string $url  Address.
	 * @param string $type URL_UPDATED or URL_DELETED.
	 * @return void
	 */
	public function queue( string $url, string $type ): void {
		if ( ! self::public_site() ) {
			return;
		}
		$q = get_option( self::OPT_QUEUE, array() );
		$q = is_array( $q ) ? $q : array();
		unset( $q[ $url ] );
		$q[ $url ] = 'URL_DELETED' === $type ? 'URL_DELETED' : 'URL_UPDATED';
		update_option( self::OPT_QUEUE, array_slice( $q, -1000, null, true ), false );
		if ( ! wp_next_scheduled( self::CRON_FLUSH ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON_FLUSH );
		}
	}

	/**
	 * Send every waiting address: one IndexNow request for all of them, and
	 * each to Google when DadsFam SEO Pro is set up for it.
	 *
	 * @return void
	 */
	public function flush_queue(): void {
		$q = get_option( self::OPT_QUEUE, array() );
		delete_option( self::OPT_QUEUE );
		if ( ! is_array( $q ) || ! $q ) {
			return;
		}
		$code = $this->submit_batch_to_indexnow( array_map( 'strval', array_keys( $q ) ) );
		foreach ( $q as $url => $type ) {
			/** This filter is documented in includes/class-dfseo-indexing.php (submit()). */
			$google = (string) apply_filters( 'dfseo_indexing_google_submit', 'N/A', (string) $url, (string) $type );
			$this->log( (string) $url, $google, (string) $code );
		}
	}

	/**
	 * Is this the live, public site: not a local or staging copy, and not
	 * set to discourage search engines?
	 *
	 * @return bool
	 */
	public static function public_site(): bool {
		$host  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$local = '' === $host || 'localhost' === $host || (bool) preg_match( '/^(?:127\.|10\.|192\.168\.|172\.(?:1[6-9]|2\d|3[01])\.|0\.0\.0\.0$|\[?::1\]?$)/', $host ) || (bool) preg_match( '/\.(?:local|localhost|test|invalid|example|internal)$/', $host );
		$env   = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
		/**
		 * Whether search engines are told about changes to this site.
		 *
		 * @since 2.17.0
		 *
		 * @param bool $public True on a live site that allows search engines.
		 */
		return (bool) apply_filters( 'dfseo_indexing_public_site', ! $local && 'production' === $env && '0' !== (string) get_option( 'blog_public', '1' ) );
	}

	private function watched_types(): array {
		return array_filter( get_post_types( array( 'public' => true ) ), fn( $t ) => $t !== 'attachment' );
	}

	// ─── Core submission (handles both engines, logs per-URL) ─────────────────

	/**
	 * Submit one or more URLs to selected engines.
	 * Returns array of results per URL.
	 *
	 * @param string[] $urls
	 * @param string   $type  'URL_UPDATED' or 'URL_DELETED'
	 * @param bool     $do_google  submit to Google API
	 * @param bool     $do_bing    submit to Bing/IndexNow
	 */
	public function submit( array $urls, string $type = 'URL_UPDATED', bool $do_google = true, bool $do_bing = true ): array {
		$results = array();
		foreach ( $urls as $url ) {
			$url = esc_url_raw( trim( $url ) );
			if ( ! $url ) {
				continue;
			}

			$g_result = 'N/A';
			$b_result = 'N/A';

			if ( $do_google ) {
				/**
				 * Extension point — DadsFam SEO Pro submits the URL to the
				 * Google Indexing API and returns the response code string.
				 * Free returns 'N/A' (IndexNow below covers Bing, Yandex,
				 * DuckDuckGo, Seznam and Naver).
				 *
				 * @param string $g_result Result label ('N/A' when unhandled).
				 * @param string $url      URL being submitted.
				 * @param string $type     'URL_UPDATED' or 'URL_DELETED'.
				 */
				$g_result = (string) apply_filters( 'dfseo_indexing_google_submit', 'N/A', $url, $type );
			}

			if ( $do_bing ) {
				$br       = $this->submit_to_indexnow( $url );
				$b_result = isset( $br['code'] ) ? (string) $br['code'] : 'error';
			}

			$this->log( $url, $g_result, $b_result );
			$results[] = compact( 'url', 'g_result', 'b_result' );
		}
		return $results;
	}

	// ─── IndexNow (Bing + network) ────────────────────────────────────────────

	/**
	 * Many addresses in one IndexNow request (up to 10,000 by the protocol):
	 * Bing, Yandex, Seznam, Naver and the other IndexNow engines share it.
	 *
	 * @param string[] $urls Addresses on this site.
	 * @return int HTTP status (0 when it could not be sent).
	 */
	public function submit_batch_to_indexnow( array $urls ): int {
		$urls = array_values( array_filter( array_map( 'esc_url_raw', $urls ) ) );
		if ( ! $urls ) {
			return 0;
		}
		$key      = $this->get_key();
		$response = wp_remote_post(
			self::INDEXNOW_ENDPOINT,
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'    => (string) wp_json_encode(
					array(
						'host'        => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
						'key'         => $key,
						'keyLocation' => home_url( '/' . $key . '.txt' ),
						'urlList'     => array_slice( $urls, 0, 10000 ),
					)
				),
			)
		);
		return is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
	}

	public function submit_to_indexnow( string $url ): array {
		$key     = $this->get_key();
		$key_url = home_url( '/' . $key . '.txt' );

		$response = wp_remote_get(
			add_query_arg(
				array(
					'url'         => rawurlencode( $url ),
					'key'         => $key,
					'keyLocation' => rawurlencode( $key_url ),
				),
				self::INDEXNOW_ENDPOINT
			),
			array( 'timeout' => 8 )
		);

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );

		// Also ping Bing directly (non-blocking)
		wp_remote_get(
			add_query_arg(
				array(
					'url'         => rawurlencode( $url ),
					'key'         => $key,
					'keyLocation' => rawurlencode( $key_url ),
				),
				'https://www.bing.com/indexnow'
			),
			array(
				'timeout'  => 5,
				'blocking' => false,
			)
		);

		return array(
			'code'    => $code,
			'success' => ( $code === 200 || $code === 202 ),
		);
	}

	// ─── Log ─────────────────────────────────────────────────────────────────

	private function log( string $url, string $google_response, string $bing_response ): void {
		$log = (array) get_option( self::OPT_LOG, array() );
		array_unshift(
			$log,
			array(
				'url'             => $url,
				// A true UTC timestamp. current_time( 'timestamp' ) returns one
				// already shifted by the site's offset, which wp_date() then
				// shifted again — so on a UTC+2 site every entry displayed two
				// hours in the future.
				'time'            => time(),
				'google_response' => $google_response,
				'bing_response'   => $bing_response,
			)
		);
		// Explicitly not autoloaded. This log is only ever read by the
		// Instant Indexing admin screen, but at 100 entries it runs to
		// roughly 19 KB — which, autoloaded, was unserialised on every
		// single request on the site, front end included.
		update_option( self::OPT_LOG, array_slice( $log, 0, self::LOG_LIMIT ), false );
	}

	public function get_log(): array {
		return (array) get_option( self::OPT_LOG, array() );
	}

	// ─── AJAX handlers ───────────────────────────────────────────────────────

	public function ajax_generate_key(): void {
		check_ajax_referer( 'dfseo_meta_box', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}
		$key = $this->generate_key();
		update_option( self::OPT_INDEXNOW_KEY, $key );
		wp_send_json_success(
			array(
				'key'      => $key,
				'file_url' => home_url( '/' . $key . '.txt' ),
			)
		);
	}

	public function ajax_bulk_submit(): void {
		check_ajax_referer( 'dfseo_meta_box', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}

		$raw       = sanitize_textarea_field( wp_unslash( $_POST['urls'] ?? '' ) );
		$urls      = array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", $raw ) ) ) );
		$type      = isset( $_POST['action_type'] ) ? sanitize_text_field( wp_unslash( $_POST['action_type'] ) ) : 'URL_UPDATED';
		$do_google = ! empty( $_POST['do_google'] );
		$do_bing   = ! empty( $_POST['do_bing'] );

		if ( empty( $urls ) ) {
			wp_send_json_error( array( 'message' => __( 'No valid URLs provided.', 'dadsfam-seo' ) ) );
		}

		$results = $this->submit( $urls, $type, $do_google, $do_bing );
		wp_send_json_success(
			array(
				'results' => $results,
				'count'   => count( $results ),
			)
		);
	}

	public function ajax_clear_log(): void {
		check_ajax_referer( 'dfseo_meta_box', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}
		delete_option( self::OPT_LOG );
		wp_send_json_success();
	}

	// ─── REST ────────────────────────────────────────────────────────────────

	public function register_rest(): void {
		register_rest_route(
			'dfseo/v1',
			'/indexing/log',
			array(
				'methods'             => 'GET',
				'callback'            => fn() => new WP_REST_Response( $this->get_log(), 200 ),
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
			)
		);
	}
}
