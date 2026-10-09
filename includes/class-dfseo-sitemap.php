<?php
/**
 * XML Sitemap generator.
 * Produces sitemap index + individual sitemaps for posts, taxonomies, and (premium) news/video.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Sitemap {

	/** Posts per sitemap file (to stay under 50k URL limit) */
	const POSTS_PER_SITEMAP = 1000;

	/** Server-side cache: bumping the version option invalidates all cached files at once */
	const CACHE_VERSION_OPT = 'dfseo_sitemap_cache_v';

	/** The homepage's own sitemap, when no page in the sitemaps stands for it (2.17.0). */
	const HOME      = 'home';
	const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	public function __construct() {
		// Disable WordPress core sitemap — ours replaces it completely
		add_filter( 'wp_sitemaps_enabled', '__return_false' );

		add_action( 'init',      [ $this, 'register_rewrite_rules' ] );
		add_action( 'template_redirect', [ $this, 'handle_sitemap_request' ] );
		// WordPress's canonical redirect runs first on template_redirect and
		// sent /sitemap.xml to /sitemap.xml/ before it was served. robots.txt
		// points crawlers at /sitemap.xml, so serve it there.
		add_filter( 'redirect_canonical', array( $this, 'keep_sitemap_address' ) );
		// The robots.txt Sitemap line is written by DFSEO_Robots, which merges
		// it with everything else in robots.txt. This class used to add it
		// too, at the same priority; it ran first, so its "already there?"
		// check never saw the line DFSEO_Robots then wrote, and every site
		// served the Sitemap line twice.

		// Flush on settings save
		add_action( 'update_option_dfseo_sitemap_post_types',  [ $this, 'flush_rules' ] );
		add_action( 'update_option_dfseo_sitemap_taxonomies',  [ $this, 'flush_rules' ] );

		// Invalidate the cached sitemap whenever content changes
		add_action( 'save_post',              [ __CLASS__, 'bust_cache' ] );
		add_action( 'deleted_post',           [ __CLASS__, 'bust_cache' ] );
		add_action( 'transition_post_status', [ __CLASS__, 'bust_cache' ] );

		// 2.13.0: …and whenever a setting that changes what it lists is
		// saved. The index is cached for 12 hours, and changing which
		// taxonomies it lists, or switching tag pages to noindex, used to
		// leave the old sitemap being served for the rest of that time.
		foreach ( self::content_options() as $option ) {
			add_action( "update_option_{$option}", [ __CLASS__, 'bust_cache' ] );
			add_action( "add_option_{$option}", [ __CLASS__, 'bust_cache' ] );
			add_action( "delete_option_{$option}", [ __CLASS__, 'bust_cache' ] );
		}
		// Terms come and go, and a page or term set to noindex leaves the
		// sitemap — also when that is done outside the editor (the REST API,
		// an ability, the SEO Brain), where save_post never fires.
		add_action( 'created_term', [ __CLASS__, 'bust_cache' ] );
		add_action( 'edited_term', [ __CLASS__, 'bust_cache' ] );
		add_action( 'delete_term', [ __CLASS__, 'bust_cache' ] );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta', 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $meta_hook ) {
			add_action( $meta_hook, [ __CLASS__, 'bust_on_noindex_meta' ], 10, 3 );
		}

		// Ping search engines on publish — via transition_post_status, because
		// publish_post only ever fires for the built-in 'post' type. Hooked to
		// that, publishing a WooCommerce product or any custom post type never
		// triggered a ping at all.
		add_action( 'transition_post_status', [ $this, 'maybe_ping_on_publish' ], 20, 3 );
	}

	/**
	 * Ping when something actually becomes publicly visible: any public post
	 * type entering 'publish' from any other status. Re-saving an already
	 * published post does not re-ping.
	 *
	 * @param string  $new_status New post status.
	 * @param string  $old_status Old post status.
	 * @param WP_Post $post       The post.
	 */
	public function maybe_ping_on_publish( string $new_status, string $old_status, $post ): void {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) return;
		if ( ! $post instanceof WP_Post ) return;

		$obj = get_post_type_object( $post->post_type );
		if ( ! $obj || ! $obj->public || 'attachment' === $post->post_type ) return;

		$this->ping_search_engines( $post->ID );
	}

	/** Bump the cache version → every cached sitemap file is treated as stale. */
	public static function bust_cache(): void {
		$v = (int) get_option( self::CACHE_VERSION_OPT, 1 );
		update_option( self::CACHE_VERSION_OPT, $v + 1, false );
	}

	/**
	 * Settings that change what the sitemap lists.
	 *
	 * @since 2.13.0
	 *
	 * @return string[]
	 */
	public static function content_options(): array {
		return (array) apply_filters(
			'dfseo_sitemap_content_options',
			array(
				'dfseo_sitemap_post_types',
				'dfseo_sitemap_taxonomies',
				'dfseo_sitemap_exclude_ids',
				'dfseo_noindex_tags',
				'dfseo_sitemap_news',
				'permalink_structure',
				'category_base',
				'tag_base',
				'show_on_front',
				'page_on_front',
				'home',
				'woocommerce_cart_page_id',
				'woocommerce_checkout_page_id',
				'woocommerce_myaccount_page_id',
				'woocommerce_permalinks',
			)
		);
	}

	/**
	 * Bust the cache when a post or term is set to (or taken off) noindex.
	 *
	 * @param int|int[] $meta_id   Meta ID(s).
	 * @param int       $object_id Post or term ID.
	 * @param string    $meta_key  Meta key.
	 * @return void
	 */
	public static function bust_on_noindex_meta( $meta_id, $object_id, $meta_key = '' ): void {
		if ( '_dfseo_noindex' === $meta_key ) {
			self::bust_cache();
		}
	}

	/**
	 * Taxonomies a new install puts in its sitemap: categories and product
	 * categories. Tags are left out (2.13.0): a tag used once makes a page
	 * that only repeats one post, and listing thousands of them is what
	 * turned one shop's sitemap into 94% thin pages.
	 *
	 * @since 2.13.0
	 *
	 * @return string[]
	 */
	public static function default_taxonomies(): array {
		return array( 'category', 'product_cat' );
	}

	/**
	 * Post types that get a sitemap: the ones chosen in the settings that
	 * visitors can actually open.
	 *
	 * @since 2.13.0
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		$chosen = array_map( 'strval', (array) get_option( 'dfseo_sitemap_post_types', array( 'post', 'page' ) ) );
		return array_values( array_intersect( $chosen, DFSEO_Content::scorable_post_types() ) );
	}

	/**
	 * Taxonomies that get a sitemap: the ones chosen in the settings that
	 * exist and have public archives, minus any whose archives are kept out
	 * of search. A sitemap is the list of pages you ask Google to index;
	 * listing pages that answer "noindex" is the "Submitted URL marked
	 * noindex" error in Search Console (2.13.0).
	 *
	 * @since 2.13.0
	 *
	 * @return string[]
	 */
	public static function taxonomies(): array {
		$chosen = array_map( 'strval', (array) get_option( 'dfseo_sitemap_taxonomies', self::default_taxonomies() ) );
		$out    = array();
		foreach ( $chosen as $tax ) {
			if ( ! taxonomy_exists( $tax ) || ! is_taxonomy_viewable( $tax ) || DFSEO_Content::is_noindexed_taxonomy( $tax ) ) {
				continue;
			}
			$out[] = $tax;
		}
		return array_values( array_unique( $out ) );
	}

	private function cache_key( string $type, int $page ): string {
		$v = (int) get_option( self::CACHE_VERSION_OPT, 1 );
		// The type is validated against the allowed set before it ever reaches
		// here (see is_valid_type()), so it is already safe. It is hashed
		// anyway: stripping unexpected characters instead of rejecting them
		// would let two different requests share one key — "po\$st" stripped to
		// "post" and could overwrite the real post sitemap's cached copy.
		// The plugin's version is part of the key, so an update never serves
		// a sitemap cached by the version before it (2.17.0).
		return 'dfseo_sm_' . $v . '_' . md5( DFSEO_VERSION . '|' . $type ) . '_' . $page;
	}

	/**
	 * Is this a sitemap this site actually serves?
	 *
	 * Anything else is a 404. Checking membership rather than sanitising the
	 * input keeps one request from ever writing into another's cache entry.
	 *
	 * @param string $type Requested sitemap type.
	 * @return bool
	 */
	private function is_valid_type( string $type ): bool {
		if ( in_array( $type, [ 'index', 'news' ], true ) ) {
			return true;
		}
		if ( self::HOME === $type && '' === (string) get_query_var( 'dfseo_sitemap_page' ) && self::lists_home() ) {
			return true; // sitemap-home.xml. A post type named "home" has sitemap-home-1.xml.
		}
		if ( strpos( $type, 'tax-' ) === 0 ) {
			// A taxonomy whose archives are noindexed has no sitemap: its
			// address answers 404, so Google drops it (2.13.0).
			return in_array( substr( $type, 4 ), self::taxonomies(), true );
		}
		return in_array( $type, self::post_types(), true );
	}

	// ─── Rewrite rules ──────────────────────────────────────────────────────

	public function register_rewrite_rules(): void {
		add_rewrite_rule( '^sitemap\.xml$',                'index.php?dfseo_sitemap=index',       'top' );
		add_rewrite_rule( '^sitemap-index\.xml$',          'index.php?dfseo_sitemap=index',       'top' );
		add_rewrite_rule( '^sitemap-([a-z_-]+)-(\d+)\.xml$', 'index.php?dfseo_sitemap=$matches[1]&dfseo_sitemap_page=$matches[2]', 'top' );
		add_rewrite_rule( '^sitemap-([a-z_-]+)\.xml$',     'index.php?dfseo_sitemap=$matches[1]', 'top' );
		add_rewrite_tag( '%dfseo_sitemap%',      '([^&]+)' );
		add_rewrite_tag( '%dfseo_sitemap_page%', '(\d+)' );
	}

	public static function flush_rewrite_rules_on_activate(): void {
		// Rewrite rules flush happens in DFSEO_Core::activate() after this
	}

	public function flush_rules(): void {
		flush_rewrite_rules();
	}

	// ─── Request handler ────────────────────────────────────────────────────

	/**
	 * Stop WordPress redirecting a sitemap request to a trailing-slash address.
	 *
	 * @param string|false $redirect_url Where WordPress wants to redirect.
	 * @return string|false
	 */
	public function keep_sitemap_address( $redirect_url ) {
		return get_query_var( 'dfseo_sitemap' ) ? false : $redirect_url;
	}

	public function handle_sitemap_request(): void {
		$type = (string) get_query_var( 'dfseo_sitemap' );
		if ( empty( $type ) ) return;

		header( 'X-Robots-Tag: noindex, follow', true );
		if ( ! $this->is_valid_type( $type ) ) {
			header( 'Content-Type: text/xml; charset=' . get_bloginfo( 'charset' ) );
			$this->render_404();
			exit;
		}
		header( 'Content-Type: text/xml; charset=' . get_bloginfo( 'charset' ) );
		// Let CDNs and reverse proxies hold the file. A sitemap is rebuilt
		// from scratch on a cold cache, and on a large store that is a real
		// query; crawlers hit these URLs constantly.
		header( 'Cache-Control: public, max-age=3600, stale-while-revalidate=86400' );

		$page    = max( 1, (int) get_query_var( 'dfseo_sitemap_page' ) ?: 1 );
		$is_home = self::HOME === $type && '' === (string) get_query_var( 'dfseo_sitemap_page' );

		// News is time-sensitive (48h window, posts age out) — never cache it.
		$cacheable = ( $type !== 'news' );
		$cache_as  = $is_home ? '@home' : $type; // Never the cache of a post type called "home".

		if ( $cacheable ) {
			$cache_key = $this->cache_key( $cache_as, $page );
			$cached    = get_transient( $cache_key );
			if ( is_string( $cached ) && $cached !== '' ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-built, already-escaped XML
				echo $cached;
				exit;
			}
		}

		ob_start();
		switch ( $is_home ? '@home' : $type ) {
			case '@home':
				$this->render_home_sitemap();
				break;
			case 'index':
				$this->render_index();
				break;
			case 'news':
				// Rendered by DadsFam SEO Pro when installed + licensed.
				if ( has_action( 'dfseo_render_sitemap_news' ) ) {
					do_action( 'dfseo_render_sitemap_news', $this );
				} else {
					$this->render_404();
				}
				break;
			default:
				if ( strpos( $type, 'tax-' ) === 0 ) {
					$this->render_taxonomy_sitemap( substr( $type, 4 ), $page );
				} else {
					$this->render_post_type_sitemap( $type, $page );
				}
		}
		$output = ob_get_clean();

		if ( $cacheable && ! empty( $output ) ) {
			set_transient( $this->cache_key( $cache_as, $page ), $output, self::CACHE_TTL );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-built, already-escaped XML
		echo $output;
		exit;
	}

	// ─── Index ──────────────────────────────────────────────────────────────

	private function serve_xsl(): void {
		header( 'Content-Type: text/xsl; charset=UTF-8' );
		$file = DFSEO_PATH . 'assets/sitemap.xsl';
		if ( file_exists( $file ) ) {
			// A static stylesheet shipped inside this plugin, served verbatim as
			// text/xsl from a constant path — no user input reaches it, and
			// escaping would corrupt the markup it exists to provide.
			// readfile() streams it without the output-escaping question.
			readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		}
		exit;
	}

	private function render_index(): void {
		$sitemaps = $this->get_sitemap_list();
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<?xml-stylesheet type="text/xsl" href="' . esc_url( DFSEO_URL . 'assets/sitemap.xsl' ) . '"?>' . "\n";
		echo '<!-- Generated by DadsFam SEO ' . esc_html( DFSEO_VERSION ) . ' -->' . "\n";
		echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( $sitemaps as $sm ) {
			echo "\t<sitemap>\n";
			echo "\t\t<loc>" . esc_url( $sm['url'] ) . "</loc>\n";
			if ( ! empty( $sm['lastmod'] ) ) {
				echo "\t\t<lastmod>" . esc_html( $sm['lastmod'] ) . "</lastmod>\n";
			}
			echo "\t</sitemap>\n";
		}
		echo '</sitemapindex>';
	}

	private function get_sitemap_list(): array {
		$list = [];

		// The homepage, when it is the latest posts or a page the theme
		// builds, is no page in the page sitemap: it used to be in no sitemap
		// at all, and a site whose only page is its homepage served an empty
		// sitemap index (2.17.0).
		if ( self::lists_home() ) {
			$list[] = array(
				'url'     => home_url( '/sitemap-' . self::HOME . '.xml' ),
				'lastmod' => self::home_last_modified(),
			);
		}

		foreach ( self::post_types() as $pt ) {
			// A post type with nothing to list gets no sitemap at all (2.13.0).
			// It used to get an empty sitemap-{type}-1.xml anyway, which
			// Search Console reports as "Sitemap is empty".
			$count = $this->get_post_count( $pt );
			if ( $count < 1 ) {
				continue;
			}
			$pages   = (int) ceil( $count / self::POSTS_PER_SITEMAP );
			$lastmod = $this->last_modified_for_type( $pt );

			for ( $p = 1; $p <= $pages; $p++ ) {
				$list[] = [
					'url'     => home_url( "/sitemap-{$pt}-{$p}.xml" ),
					'lastmod' => $lastmod,
				];
			}
		}

		// Taxonomies
		foreach ( self::taxonomies() as $tax ) {
			// A taxonomy with no populated terms renders an empty <urlset>.
			// Advertising it in the index is how you collect "Sitemap is
			// empty" warnings in Search Console for no benefit.
			$term_count = $this->get_term_count( $tax );
			if ( $term_count < 1 ) continue;

			// More than one file's worth of terms: the rest used to be left
			// out of the sitemap altogether.
			$pages   = (int) ceil( $term_count / self::POSTS_PER_SITEMAP );
			$lastmod = $this->last_modified_for_taxonomy( $tax );
			for ( $p = 1; $p <= $pages; $p++ ) {
				$list[] = array(
					'url'     => home_url( 1 === $p ? "/sitemap-tax-{$tax}.xml" : "/sitemap-tax-{$tax}-{$p}.xml" ),
					'lastmod' => $lastmod,
				);
			}
		}

		/**
		 * Extension point — DadsFam SEO Pro appends its news sitemap entry here.
		 *
		 * @param array $list Sitemap-index entries: [ 'url' => …, 'lastmod' => … ].
		 */
		return (array) apply_filters( 'dfseo_sitemap_index_entries', $list );
	}

	// ─── Post type sitemap ──────────────────────────────────────────────────

	private function render_post_type_sitemap( string $post_type, int $page ): void {
		if ( ! post_type_exists( $post_type ) ) {
			$this->render_404();
			return;
		}

		// Hand-excluded pages, plus the shop's cart, checkout and account
		// pages: WooCommerce marks those noindex itself, so listing them was
		// a "Submitted URL marked noindex" error waiting to happen (2.13.0).
		$exclude = self::excluded_ids();

		$posts = get_posts( [
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => self::POSTS_PER_SITEMAP,
			'offset'         => ( $page - 1 ) * self::POSTS_PER_SITEMAP,
			'post__not_in'   => $exclude,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			// OR relation: include posts with no noindex meta at all, OR meta != '1'.
			// (Without 'relation' the clauses AND together and contradict each
			// other — a post can't simultaneously have no row and a row != 1 —
			// which could empty the sitemap on some WP/DB combinations.)
			'meta_query'     => [
				'relation' => 'OR',
				[ 'key' => '_dfseo_noindex', 'compare' => 'NOT EXISTS' ],
				[ 'key' => '_dfseo_noindex', 'value' => '1', 'compare' => '!=' ],
			],
		] );

		// Also exclude posts manually set to noindex, and anything behind a
		// password — a locked page has nothing for a crawler to read, so
		// listing it only spends crawl budget and invites soft-404 reports.
		$posts = array_filter( $posts, static function( $p ) {
			if ( get_post_meta( $p->ID, '_dfseo_noindex', true ) === '1' ) return false;
			if ( '' !== (string) $p->post_password ) return false;
			return true;
		} );

		/**
		 * Filters the posts included in a sitemap page.
		 *
		 * @param WP_Post[] $posts     Posts about to be written.
		 * @param string    $post_type The post type being rendered.
		 * @param int       $page      1-based sitemap page number.
		 */
		$posts = (array) apply_filters( 'dfseo_sitemap_posts', $posts, $post_type, $page );

		// Nothing to list: no file at all, not an empty one (2.13.0).
		if ( ! $posts ) {
			$this->render_404();
			return;
		}

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<?xml-stylesheet type="text/xsl" href="' . esc_url( DFSEO_URL . 'assets/sitemap.xsl' ) . '"?>' . "\n";
		echo '<!-- DadsFam SEO — ' . esc_html( $post_type ) . ' sitemap page ' . (int) $page . ' -->' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

		foreach ( $posts as $post ) {
			$priority   = $this->get_priority( $post );
			$changefreq = $this->get_changefreq( $post );
			$images     = $this->get_post_images( $post );

			echo "\t<url>\n";
			echo "\t\t<loc>" . esc_url( get_permalink( $post ) ) . "</loc>\n";
			echo "\t\t<lastmod>" . esc_html( DFSEO_Core::post_date( $post, 'modified' ) ) . "</lastmod>\n";
			echo "\t\t<changefreq>" . esc_html( $changefreq ) . "</changefreq>\n";
			echo "\t\t<priority>" . esc_html( $priority ) . "</priority>\n";
			foreach ( $images as $img ) {
				echo "\t\t<image:image>\n";
				echo "\t\t\t<image:loc>" . esc_url( $img['src'] ) . "</image:loc>\n";
				if ( $img['title'] ) echo "\t\t\t<image:title>" . esc_html( $img['title'] ) . "</image:title>\n";
				if ( $img['caption'] ) echo "\t\t\t<image:caption>" . esc_html( $img['caption'] ) . "</image:caption>\n";
				echo "\t\t</image:image>\n";
			}
			echo "\t</url>\n";
		}
		echo '</urlset>';
	}

	// ─── Taxonomy sitemap ───────────────────────────────────────────────────

	private function render_taxonomy_sitemap( string $taxonomy, int $page ): void {
		$terms = get_terms( [
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'number'     => self::POSTS_PER_SITEMAP,
			'offset'     => ( $page - 1 ) * self::POSTS_PER_SITEMAP,
			'orderby'    => 'term_id',
		] );

		// Nothing to list: no file at all, not an empty one (2.13.0).
		if ( is_wp_error( $terms ) || ! $terms ) {
			$this->render_404();
			return;
		}

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<?xml-stylesheet type="text/xsl" href="' . esc_url( DFSEO_URL . 'assets/sitemap.xsl' ) . '"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$noindex = (string) get_term_meta( $term->term_id, '_dfseo_noindex', true );
				if ( $noindex === '1' ) continue;

				$link = get_term_link( $term );
				if ( ! $link || is_wp_error( $link ) ) continue;

				$lastmod = self::term_last_modified( (int) $term->term_id, $taxonomy );

				echo "\t<url>\n";
				echo "\t\t<loc>" . esc_url( (string) $link ) . "</loc>\n";
				// A term's real lastmod is the newest post filed under it.
				// v2.3.x sent no lastmod at all here, and the sitemap index
				// stamped every taxonomy file with "now" on every request —
				// which told crawlers the whole taxonomy changed constantly
				// and then gave them nothing to act on.
				if ( $lastmod ) {
					echo "\t\t<lastmod>" . esc_html( $lastmod ) . "</lastmod>\n";
				}
				echo "\t\t<changefreq>weekly</changefreq>\n";
				echo "\t\t<priority>0.6</priority>\n";
				echo "\t</url>\n";
			}
		}
		echo '</urlset>';
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	private function get_priority( WP_Post $post ): string {
		if ( $post->post_type === 'page' && (int) get_option( 'page_on_front' ) === $post->ID ) return '1.0';
		if ( $post->post_type === 'page' ) return '0.8';
		// More recent = higher priority
		$age_days = ( time() - strtotime( $post->post_date ) ) / DAY_IN_SECONDS;
		if ( $age_days < 7  ) return '0.9';
		if ( $age_days < 30 ) return '0.7';
		return '0.6';
	}

	private function get_changefreq( WP_Post $post ): string {
		$age_days = ( time() - strtotime( $post->post_modified ) ) / DAY_IN_SECONDS;
		if ( $age_days < 1  ) return 'hourly';
		if ( $age_days < 7  ) return 'daily';
		if ( $age_days < 30 ) return 'weekly';
		if ( $age_days < 365 ) return 'monthly';
		return 'yearly';
	}

	/**
	 * Newest published post inside a term, as an ISO-8601 date.
	 *
	 * Cached for an hour: on a store with hundreds of categories this would
	 * otherwise be one query per term, every time the sitemap is rebuilt.
	 */
	public static function term_last_modified( int $term_id, string $taxonomy ): string {
		$key    = 'dfseo_tlm2_' . $taxonomy . '_' . $term_id; // tlm2: dates before 2.17.0 were two hours early.
		$cached = get_transient( $key );
		if ( is_string( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$date = $wpdb->get_var( $wpdb->prepare(
			"SELECT p.post_modified_gmt
			   FROM {$wpdb->posts} p
			   INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			   INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			  WHERE tt.term_id = %d
			    AND tt.taxonomy = %s
			    AND p.post_status = 'publish'
			  ORDER BY p.post_modified_gmt DESC
			  LIMIT 1",
			$term_id,
			$taxonomy
		) );

		$value = $date ? DFSEO_Core::gmt_date( (string) $date ) : '';
		set_transient( $key, $value, HOUR_IN_SECONDS );
		return $value;
	}

	/** Newest published post in an entire taxonomy, as an ISO-8601 date. */
	private function last_modified_for_taxonomy( string $taxonomy ): string {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$date  = $wpdb->get_var( $wpdb->prepare(
			"SELECT p.post_modified_gmt
			   FROM {$wpdb->posts} p
			   INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			   INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			  WHERE tt.taxonomy = %s
			    AND p.post_status = 'publish'
			  ORDER BY p.post_modified_gmt DESC
			  LIMIT 1",
			$taxonomy
		) );
		$value = $date ? DFSEO_Core::gmt_date( (string) $date ) : '';
		return '' !== $value ? $value : wp_date( 'c' );
	}

	/**
	 * Images to advertise for a post.
	 *
	 * v2.4.0 tightens this considerably. The old version listed every <img>
	 * src it found verbatim, which meant:
	 *  - the featured image was listed twice when it also appeared in content;
	 *  - relative and protocol-relative sources were emitted as-is, which
	 *    Google discards;
	 *  - hotlinked third-party images were advertised as this site's, which
	 *    is both wrong and useless — Google only indexes images you host;
	 *  - lazy-load placeholder data: URIs were listed as real images.
	 */
	private function get_post_images( WP_Post $post ): array {
		$images = [];
		$seen   = [];

		$normalise = static function ( string $url ): string {
			$url = strtok( $url, '#' );
			return untrailingslashit( strtolower( (string) $url ) );
		};

		// Featured image
		$thumb_id = (int) get_post_thumbnail_id( $post->ID );
		if ( $thumb_id ) {
			$src = wp_get_attachment_image_url( $thumb_id, 'full' );
			if ( $src ) {
				$thumb_post                          = get_post( $thumb_id );
				$images[]                            = [
					'src'     => (string) $src,
					'title'   => wp_strip_all_tags( (string) get_the_title( $thumb_id ) ),
					'caption' => $thumb_post ? (string) $thumb_post->post_excerpt : '',
				];
				$seen[ $normalise( (string) $src ) ] = true;
			}
		}

		$home_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		// In-content images (limit to 5 beyond the featured one)
		if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', (string) $post->post_content, $m ) ) {
			$count = 0;
			foreach ( $m[1] as $raw ) {
				if ( $count >= 5 ) break;

				$src = trim( $raw );
				if ( '' === $src || 0 === stripos( $src, 'data:' ) ) continue;

				if ( 0 === strpos( $src, '//' ) ) {
					$src = ( is_ssl() ? 'https:' : 'http:' ) . $src;
				} elseif ( 0 === strpos( $src, '/' ) ) {
					$src = home_url( $src );
				} elseif ( ! preg_match( '#^https?://#i', $src ) ) {
					continue;
				}

				// Only images this site actually serves.
				$host = (string) wp_parse_url( $src, PHP_URL_HOST );
				if ( $host && $home_host && 0 !== strcasecmp( $host, $home_host ) ) continue;

				$key = $normalise( $src );
				if ( isset( $seen[ $key ] ) ) continue;
				$seen[ $key ] = true;

				$images[] = [ 'src' => $src, 'title' => '', 'caption' => '' ];
				$count++;
			}
		}

		return $images;
	}

	private function get_post_count( string $post_type ): int {
		global $wpdb;
		// Count what the sitemap will actually contain — published, minus
		// anything noindexed, password-protected, manually excluded or one of
		// the shop's cart / checkout / account pages. wp_count_posts() counted
		// everything published, so with enough noindexed posts the index
		// advertised trailing sitemap pages that rendered empty, which Search
		// Console reports as errors.
		$exclude     = self::excluded_ids();
		$exclude_sql = $exclude ? ' AND p.ID NOT IN (' . implode( ',', array_map( 'intval', $exclude ) ) . ')' : '';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- IDs are intval()'d above.
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} m
			   ON m.post_id = p.ID AND m.meta_key = '_dfseo_noindex'
			 WHERE p.post_type = %s
			   AND p.post_status = 'publish'
			   AND p.post_password = ''
			   AND ( m.meta_id IS NULL OR m.meta_value != '1' )
			   {$exclude_sql}",
			$post_type
		) );
		// phpcs:enable
	}

	/**
	 * Pages never listed: excluded by hand, the shop's cart, checkout and
	 * account pages, and pages the live index check found answering
	 * noindex, moved or gone (2.13.0).
	 *
	 * @return int[]
	 */
	private static function excluded_ids(): array {
		$by_hand = array_filter( array_map( 'intval', (array) get_option( 'dfseo_sitemap_exclude_ids', array() ) ) );
		return array_values( array_unique( array_merge( $by_hand, DFSEO_Content::hidden_ids() ) ) );
	}

	/**
	 * Terms with something in them, as the taxonomy sitemap lists them.
	 *
	 * @since 2.13.0
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return int
	 */
	private function get_term_count( string $taxonomy ): int {
		$count = wp_count_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		return is_wp_error( $count ) ? 0 : (int) $count;
	}

	private function last_modified_for_type( string $post_type ): string {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$date  = $wpdb->get_var( $wpdb->prepare(
			"SELECT post_modified_gmt FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' ORDER BY post_modified_gmt DESC LIMIT 1",
			$post_type
		) );
		$value = $date ? DFSEO_Core::gmt_date( (string) $date ) : '';
		return '' !== $value ? $value : wp_date( 'c' );
	}

	/**
	 * Does the homepage need a sitemap of its own? Yes when no published
	 * page stands for it: the front page shows the latest posts, or a theme
	 * lays it out with no page chosen.
	 *
	 * @since 2.17.0
	 *
	 * @return bool
	 */
	public static function lists_home(): bool {
		$front = DFSEO_Content::front_page_id();
		$own   = $front > 0
			&& 'publish' === get_post_status( $front )
			&& in_array( (string) get_post_type( $front ), self::post_types(), true )
			&& ! in_array( $front, self::excluded_ids(), true );
		/**
		 * Whether the sitemap index lists sitemap-home.xml for the homepage.
		 *
		 * @since 2.17.0
		 *
		 * @param bool $list True when no page in the sitemaps stands for the homepage.
		 */
		return (bool) apply_filters( 'dfseo_sitemap_home', ! $own );
	}

	/**
	 * When the homepage last changed: the newest published content it can
	 * show. Empty when there is none.
	 *
	 * @since 2.17.0
	 *
	 * @return string ISO 8601, or ''.
	 */
	private static function home_last_modified(): string {
		global $wpdb;
		$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
		if ( ! $types ) {
			return '';
		}
		$in = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in is one %s placeholder per post type, nothing else.
		$date = $wpdb->get_var( $wpdb->prepare( "SELECT post_modified_gmt FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ({$in}) ORDER BY post_modified_gmt DESC LIMIT 1", $types ) );
		return $date ? DFSEO_Core::gmt_date( (string) $date ) : '';
	}

	/**
	 * sitemap-home.xml: the homepage alone (2.17.0).
	 *
	 * @return void
	 */
	private function render_home_sitemap(): void {
		$lastmod = self::home_last_modified();
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<?xml-stylesheet type="text/xsl" href="' . esc_url( DFSEO_URL . 'assets/sitemap.xsl' ) . '"?>' . "\n";
		echo '<!-- DadsFam SEO — homepage sitemap -->' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		echo "\t<url>\n";
		echo "\t\t<loc>" . esc_url( home_url( '/' ) ) . "</loc>\n";
		if ( '' !== $lastmod ) {
			echo "\t\t<lastmod>" . esc_html( $lastmod ) . "</lastmod>\n";
		}
		echo "\t\t<changefreq>daily</changefreq>\n";
		echo "\t\t<priority>1.0</priority>\n";
		echo "\t</url>\n";
		echo '</urlset>';
	}

	private function render_404(): void {
		status_header( 404 );
		echo '<?xml version="1.0"?><error>Not found</error>';
		exit;
	}

	// ─── Robots.txt ─────────────────────────────────────────────────────────

	/**
	 * Add the Sitemap line to robots.txt text.
	 *
	 * @deprecated 2.11.2 No longer hooked: DFSEO_Robots writes the Sitemap
	 *             line. Kept so code that calls it directly still works.
	 *
	 * @param string $output Robots.txt text.
	 * @param bool   $public Whether the site is visible to search engines.
	 * @return string
	 */
	public function add_sitemap_to_robots( string $output, bool $public ): string {
		if ( ! $public ) {
			return $output;
		}
		$line = 'Sitemap: ' . home_url( '/sitemap.xml' );
		// DFSEO_Robots also writes a Sitemap line into its default block, and
		// both filters run at priority 20 — so robots.txt shipped the same
		// Sitemap directive twice. Only add it if it isn't already there.
		if ( false !== stripos( $output, $line ) ) {
			return $output;
		}
		return $output . "\n" . $line . "\n";
	}

	// ─── Ping ───────────────────────────────────────────────────────────────

	/**
	 * Notify search engines that content changed.
	 *
	 * Google permanently shut down its sitemap ping endpoint
	 * (https://www.google.com/ping?sitemap=) in 2023, and Bing deprecated
	 * its equivalent in favour of IndexNow. So instead of pinging dead URLs,
	 * we submit the freshly published post through IndexNow — which instantly
	 * notifies Bing, Yandex, DuckDuckGo, Seznam and every other IndexNow
	 * participant. Google continues to discover the sitemap automatically via
	 * Search Console (and the IndexNow auto-submit in the Indexing module).
	 */
	public function ping_search_engines( $post_id = 0 ): void {
		if ( get_option( 'dfseo_ping_engines', '1' ) !== '1' ) return;
		if ( ! class_exists( 'DFSEO_Indexing' ) ) return;

		// The Indexing module already auto-submits every publish/update/delete
		// through IndexNow when auto-submit is on (its default). Submitting
		// here as well sent every URL twice. This ping is now purely the
		// fallback for sites that have switched auto-submit off.
		if ( get_option( DFSEO_Indexing::OPT_AUTO_SUBMIT, '1' ) === '1' ) return;

		$url = $post_id ? get_permalink( (int) $post_id ) : home_url( '/' );
		if ( ! $url || ! DFSEO_Indexing::public_site() ) return;

		$indexing = new DFSEO_Indexing();
		// IndexNow covers Bing + Yandex + DuckDuckGo + Seznam + Naver in one
		// call, sent in the background a minute later (2.17.0).
		$indexing->queue( $url, 'URL_UPDATED' );
	}
}
