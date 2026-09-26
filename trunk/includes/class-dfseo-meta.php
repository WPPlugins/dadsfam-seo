<?php
/**
 * Meta tag management — title, description, robots, canonical, verification.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Meta {

	/**
	 * Per-request memoisation.
	 *
	 * v2.4.0 — the title, description and canonical are each asked for
	 * between four and seven times while a single page renders: once for the
	 * tag itself, again by OpenGraph, again by Twitter cards, and again by
	 * every schema node that carries a name or description. Each call was
	 * re-running the full resolution chain, including get_post_meta() lookups
	 * and wp_trim_words() over the entire post body. Resolved once now.
	 */
	private ?string $title_cache     = null;
	private ?array  $desc_cache      = null;
	private ?string $canonical_cache = null;

	public function __construct() {
		// v2.2.1 — register our post meta with WordPress. Without this the
		// REST API cannot see it: a `meta` payload sent to /wp/v2/<type>/<id>
		// is discarded and the request still returns 200, so anything
		// automating this plugin over REST fails silently.
		add_action( 'init', [ $this, 'register_post_meta_fields' ] );

		// v2.0.0 — standards-correct head output:
		// One <title>, supplied through core's own pipeline (no duplicates,
		// works with every theme + other plugins' filters).
		add_action( 'after_setup_theme', [ $this, 'remove_default_title_tag' ], 100 );
		add_filter( 'pre_get_document_title', [ $this, 'filter_document_title' ], 20 );

		// One canonical — core's rel_canonical is replaced by ours.
		remove_action( 'wp_head', 'rel_canonical' );

		// One robots meta — merged through core's wp_robots API instead of
		// echoing a second competing <meta name="robots"> tag.
		add_filter( 'wp_robots', [ $this, 'filter_wp_robots' ], 20 );

		// Our tags
		add_action( 'wp_head', [ $this, 'output_head_tags' ], 1 );

		// Post list columns — specific hooks so we don't bleed into WooCommerce
		add_filter( 'manage_post_posts_columns',        [ $this, 'add_seo_column' ] );
		add_filter( 'manage_page_posts_columns',        [ $this, 'add_seo_column' ] );
		add_action( 'manage_post_posts_custom_column',  [ $this, 'render_seo_column' ], 10, 2 );
		add_action( 'manage_page_posts_custom_column',  [ $this, 'render_seo_column' ], 10, 2 );
		add_filter( 'manage_edit-post_sortable_columns',[ $this, 'seo_column_sortable' ] );
		add_filter( 'manage_edit-page_sortable_columns',[ $this, 'seo_column_sortable' ] );
		add_action( 'pre_get_posts',                    [ $this, 'seo_column_orderby' ] );

		// WooCommerce — proper column hooks with contained layout
		if ( class_exists( 'WooCommerce' ) ) {
			add_filter( 'manage_product_posts_columns',        [ $this, 'add_seo_column_wc' ] );
			add_action( 'manage_product_posts_custom_column',  [ $this, 'render_seo_column' ], 10, 2 );
			add_action( 'admin_enqueue_scripts',                [ $this, 'wc_column_css' ] );
		}
	}

	public function remove_default_title_tag(): void {
		add_theme_support( 'title-tag' );
	}

	// ─── Meta registration ──────────────────────────────────────────────────

	/**
	 * The SEO meta a user can edit, with the sanitiser used for each.
	 *
	 * Deliberately mirrors DFSEO_Post_Meta_Box::save_meta_box() so the admin
	 * form and the REST API can never disagree about what a valid value is.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function editable_meta_fields(): array {
		return [
			'_dfseo_title'         => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
			'_dfseo_meta_desc'     => [ 'type' => 'string',  'sanitize' => 'sanitize_textarea_field' ],
			'_dfseo_focus_keyword' => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
			'_dfseo_canonical'     => [ 'type' => 'string',  'sanitize' => 'sanitize_url' ],
			'_dfseo_schema_type'   => [ 'type' => 'string',  'sanitize' => [ __CLASS__, 'sanitize_schema_type' ] ],
			'_dfseo_noindex'       => [ 'type' => 'string',  'sanitize' => [ __CLASS__, 'sanitize_flag' ] ],
			'_dfseo_nofollow'      => [ 'type' => 'string',  'sanitize' => [ __CLASS__, 'sanitize_flag' ] ],
			'_dfseo_noarchive'     => [ 'type' => 'string',  'sanitize' => [ __CLASS__, 'sanitize_flag' ] ],
			'_dfseo_nosnippet'     => [ 'type' => 'string',  'sanitize' => [ __CLASS__, 'sanitize_flag' ] ],
			'_dfseo_og_image_id'   => [ 'type' => 'integer', 'sanitize' => 'absint' ],
		];
	}

	/**
	 * Meta the analyser computes on save. Exposed to REST so dashboards and
	 * editors can read the score, but never writable — a score is earned by
	 * the content, not set by the caller.
	 *
	 * @return array<string, string>
	 */
	public static function computed_meta_fields(): array {
		return [
			'_dfseo_score'       => 'integer',
			'_dfseo_score_grade' => 'string',
			'_dfseo_word_count'  => 'integer',
		];
	}

	/**
	 * Register every SEO meta key with WordPress.
	 *
	 * Two things depend on this that are easy to miss:
	 *
	 * 1. REST visibility. Keys prefixed with `_` are protected. Left
	 *    unregistered, a `meta` payload sent to /wp/v2/<type>/<id> is dropped
	 *    without an error — the request returns 200 and the value simply never
	 *    lands, which is the worst possible failure mode for an integration.
	 * 2. Sanitisation everywhere. Writes made outside the meta box (REST,
	 *    WP-CLI, other plugins) now run through the same sanitiser the admin
	 *    form uses, instead of storing raw input.
	 */
	public function register_post_meta_fields(): void {
		$post_types = array_filter(
			get_post_types( [ 'public' => true ] ),
			static fn( $pt ) => $pt !== 'attachment'
		);

		$can_edit = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', (int) $post_id );
		};

		foreach ( $post_types as $post_type ) {
			foreach ( self::editable_meta_fields() as $key => $args ) {
				register_post_meta( $post_type, $key, [
					'type'              => $args['type'],
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => $args['sanitize'],
					'auth_callback'     => $can_edit,
				] );
			}

			foreach ( self::computed_meta_fields() as $key => $type ) {
				register_post_meta( $post_type, $key, [
					'type'          => $type,
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => '__return_false',
				] );
			}
		}
	}

	/** Robots flags are a stored '1', or the key is absent. Nothing else. */
	public static function sanitize_flag( $value ): string {
		return ( '1' === $value || 1 === $value || true === $value ) ? '1' : '';
	}

	/**
	 * Schema types are an allowlist, not free text.
	 *
	 * sanitize_text_field() stored whatever it was given, so `@type` could end
	 * up as anything — including a type this plugin already emits as its own
	 * node (Product, Article), which put a second duplicate node of that type
	 * on the page. Unknown values now fall back to the default.
	 */
	public static function sanitize_schema_type( $value ): string {
		$value = sanitize_text_field( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( ! class_exists( 'DFSEO_Schema' ) ) {
			return $value;
		}
		return DFSEO_Schema::is_valid_schema_type( $value ) ? $value : '';
	}

	/**
	 * ID of the page backing the homepage, if there is one.
	 *
	 * Static front page  → page_on_front.
	 * Separate blog page → page_for_posts.
	 * Blog index at root → 0; no page sits behind it.
	 */
	private function get_home_page_id(): int {
		if ( is_front_page() && ! is_home() ) {
			return (int) get_option( 'page_on_front' );
		}
		if ( is_home() && ! is_front_page() ) {
			return (int) get_option( 'page_for_posts' );
		}
		return 0;
	}

	// ─── <title> ────────────────────────────────────────────────────────────

	/**
	 * Feed our title into core's document title pipeline.
	 * Core renders exactly one <title> tag; we just decide what's in it.
	 */
	public function filter_document_title( $title ): string {
		$ours = $this->get_page_title();
		return $ours !== '' ? $ours : (string) $title;
	}

	/**
	 * The single source of truth for the page title used by the <title> tag,
	 * og:title, twitter:title and the WebPage schema. GUARANTEED plain text:
	 * whatever any branch below returns is stripped of all HTML here, so no
	 * markup — including core's archive-title <span> (WP 5.5+), a term name,
	 * or a post title containing stray tags — can ever reach an output tag.
	 */
	public function get_page_title(): string {
		if ( null !== $this->title_cache ) {
			return $this->title_cache;
		}

		$title = wp_strip_all_tags( $this->build_page_title() );

		// Paginated views say which page they are, so page 2 of an archive
		// isn't a byte-for-byte duplicate title of page 1. Skipped when the
		// user's own template already places %page% itself.
		$paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		if ( $paged > 1 && $title !== '' && ! is_singular() ) {
			$sep    = (string) get_option( 'dfseo_separator', '–' );
			/* translators: %d: page number */
			$suffix = sprintf( __( 'Page %d', 'dadsfam-seo' ), $paged );
			if ( false === strpos( $title, $suffix ) ) {
				$title = $title . " {$sep} " . $suffix;
			}
		}

		/**
		 * Filters the final page title used by <title>, og:title,
		 * twitter:title and the schema graph.
		 *
		 * @param string $title The resolved title.
		 */
		$this->title_cache = (string) apply_filters( 'dfseo_title', $title );
		return $this->title_cache;
	}

	private function build_page_title(): string {
		$sep      = (string) get_option( 'dfseo_separator', '–' );
		$sitename = get_bloginfo( 'name' );

		// The home branch MUST be tested before is_singular(). A static front
		// page IS singular — it's a page — so is_singular() matched it first
		// and returned, leaving dfseo_home_title unreachable on every site
		// using a static homepage (i.e. most of them). The homepage silently
		// fell through to the generic '%title% %sep% %sitename%' template and
		// rendered as "Home – Site Name".
		//
		// Precedence, most specific first:
		//   1. the homepage's own SEO title (set on the page itself)
		//   2. the Home Title setting
		//   3. the site name
		if ( is_front_page() || is_home() ) {
			$home_id = $this->get_home_page_id();
			if ( $home_id ) {
				$custom = (string) get_post_meta( $home_id, '_dfseo_title', true );
				if ( $custom ) return $this->parse_template( $custom, get_post( $home_id ) );
			}
			$title = (string) get_option( 'dfseo_home_title', '' );
			if ( '' !== $title ) {
				return $this->parse_template( $title, $home_id ? get_post( $home_id ) : null );
			}
			return $sitename;
		}

		if ( is_singular() ) {
			global $post;
			$custom = (string) get_post_meta( $post->ID, '_dfseo_title', true );
			if ( $custom ) return $this->parse_template( $custom, $post );
			$tpl = (string) get_option( 'dfseo_title_template', '%title% %sep% %sitename%' );
			return $this->parse_template( $tpl, $post );
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			$custom = $term ? (string) get_term_meta( $term->term_id, '_dfseo_title', true ) : '';
			if ( $custom ) return $custom;
			return ( $term ? $term->name : '' ) . " {$sep} {$sitename}";
		}

		if ( is_author() ) {
			$author = get_queried_object();
			return ( $author ? $author->display_name : '' ) . " {$sep} {$sitename}";
		}

		if ( is_search() ) {
			return sprintf( __( 'Search results for "%s"', 'dadsfam-seo' ), get_search_query() ) . " {$sep} {$sitename}";
		}

		if ( is_404() ) {
			return __( 'Page not found', 'dadsfam-seo' ) . " {$sep} {$sitename}";
		}

		if ( is_archive() ) {
			// A post type archive may be backed by a real page holding SEO meta
			// (the WooCommerce shop page is the common case). Honour that page's
			// custom title before falling back to the archive label.
			$archive_page_id = $this->get_archive_page_id();
			if ( $archive_page_id ) {
				$custom = (string) get_post_meta( $archive_page_id, '_dfseo_title', true );
				if ( $custom ) {
					return $this->parse_template( $custom, get_post( $archive_page_id ) );
				}
			}

			// Post type archives (e.g. the WooCommerce shop) use their own clean
			// title with NO "Archives:" prefix — so the tab reads "Shop", not
			// "Archives: Shop". Date archives keep core's descriptive label.
			// Everything is stripped to plain text so no markup — including core's
			// title <span> (WP 5.5+) — reaches the <title>, og/twitter title, or schema.
			$archive_title = is_post_type_archive()
				? post_type_archive_title( '', false )
				: get_the_archive_title();
			return wp_strip_all_tags( $archive_title ) . " {$sep} {$sitename}";
		}

		return $sitename;
	}

	// ─── <head> tags ────────────────────────────────────────────────────────

	public function output_head_tags(): void {
		// Charset already output by WP — we add SEO tags.
		// Robots is handled via the wp_robots filter (single merged tag).
		$this->output_meta_description();
		$this->output_canonical();
		$this->output_verification_tags();
	}

	private function output_meta_description(): void {
		$resolved = $this->resolve_meta_description();
		$desc     = $resolved['text'];
		if ( '' === $desc ) {
			return;
		}

		// Only trim what WE generated. A description you wrote by hand goes out
		// exactly as you wrote it — this used to silently truncate your own copy
		// and bolt an ellipsis on the end, which is not the plugin's call to make.
		if ( ! $resolved['custom'] && mb_strlen( $desc ) > 160 ) {
			$desc = mb_substr( $desc, 0, 157 );
			$cut  = mb_strrpos( $desc, ' ' );
			if ( $cut !== false && $cut > 100 ) $desc = mb_substr( $desc, 0, $cut );
			$desc = rtrim( $desc, " \t\n\r.,;:–-" ) . '…';
		}

		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $desc ) );
	}

	/**
	 * Public API — the description text alone. Used by schema, OpenGraph and
	 * Twitter cards, all of which want the same string this tag carries.
	 */
	public function get_meta_description(): string {
		return $this->resolve_meta_description()['text'];
	}

	/**
	 * Resolve the description AND report whether a human wrote it.
	 *
	 * @return array{text:string, custom:bool}
	 */
	private function resolve_meta_description(): array {
		if ( null !== $this->desc_cache ) {
			return $this->desc_cache;
		}

		$resolved = $this->build_meta_description();

		// Collapse whitespace. sanitize_textarea_field() keeps newlines, and a
		// raw newline inside a content="" attribute is legal but makes the
		// rendered <head> a mess and trips up some scrapers.
		$resolved['text'] = trim( (string) preg_replace( '/\s+/u', ' ', (string) $resolved['text'] ) );

		/**
		 * Filters the resolved meta description.
		 *
		 * @param string $text   The description text.
		 * @param bool   $custom Whether a human wrote it (vs auto-generated).
		 */
		$resolved['text'] = (string) apply_filters( 'dfseo_description', $resolved['text'], $resolved['custom'] );

		$this->desc_cache = $resolved;
		return $this->desc_cache;
	}

	/**
	 * Build an automatic description from a post's own words.
	 *
	 * strip_shortcodes() is the important part. Page builders (Elementor,
	 * WPBakery, Divi, Fusion) store their entire layout as nested shortcodes,
	 * and block themes store attribute JSON in HTML comments. wp_strip_all_tags()
	 * removes neither cleanly, so auto-descriptions on builder-made pages used
	 * to read like "[vc_row][vc_column width=1/2][vc_column_text]" — shipped
	 * straight into the meta description tag and the social preview.
	 */
	private function auto_description_from_post( WP_Post $post ): string {
		if ( '' !== trim( (string) $post->post_excerpt ) ) {
			return wp_strip_all_tags( $post->post_excerpt );
		}

		$content = (string) $post->post_content;

		// Gutenberg block delimiters first, then shortcodes, then tags.
		if ( function_exists( 'excerpt_remove_blocks' ) ) {
			$content = excerpt_remove_blocks( $content );
		}
		$content = strip_shortcodes( $content );
		$content = (string) preg_replace( '/<!--.*?-->/s', '', $content );
		$content = wp_strip_all_tags( $content );

		return (string) wp_trim_words( $content, 30, '…' );
	}

	/**
	 * @return array{text:string, custom:bool}
	 */
	private function build_meta_description(): array {
		// Home before is_singular() — same reason as build_page_title(). A
		// static front page is singular, so this branch never ran and the
		// homepage shipped an auto-trimmed description scraped from its own
		// content while the Home Description setting sat there doing nothing.
		if ( is_front_page() || is_home() ) {
			$home_id = $this->get_home_page_id();
			if ( $home_id ) {
				$custom = (string) get_post_meta( $home_id, '_dfseo_meta_desc', true );
				if ( $custom ) return [ 'text' => $custom, 'custom' => true ];
			}
			$desc = (string) get_option( 'dfseo_home_description', '' );
			if ( '' !== $desc ) return [ 'text' => $desc, 'custom' => true ];
			if ( $home_id ) {
				$home_post = get_post( $home_id );
				if ( $home_post ) {
					return [ 'text' => $this->auto_description_from_post( $home_post ), 'custom' => false ];
				}
			}
			return [ 'text' => (string) get_bloginfo( 'description' ), 'custom' => true ];
		}

		if ( is_singular() ) {
			global $post;
			$custom = (string) get_post_meta( $post->ID, '_dfseo_meta_desc', true );
			if ( $custom ) return [ 'text' => $custom, 'custom' => true ];
			// Auto-generate from excerpt or content
			return [ 'text' => $this->auto_description_from_post( $post ), 'custom' => false ];
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			$custom = $term ? (string) get_term_meta( $term->term_id, '_dfseo_meta_desc', true ) : '';
			if ( $custom ) return [ 'text' => $custom, 'custom' => true ];
			return [ 'text' => $term ? wp_strip_all_tags( $term->description ) : '', 'custom' => false ];
		}

		// A post type archive may be backed by a real page holding SEO meta (the
		// WooCommerce shop page is the common case). Without this, /shop/ matches
		// no branch and ships with no description at all.
		$archive_page_id = $this->get_archive_page_id();
		if ( $archive_page_id ) {
			$custom = (string) get_post_meta( $archive_page_id, '_dfseo_meta_desc', true );
			if ( $custom ) return [ 'text' => $custom, 'custom' => true ];
			$archive_page = get_post( $archive_page_id );
			if ( $archive_page ) {
				return [ 'text' => $this->auto_description_from_post( $archive_page ), 'custom' => false ];
			}
		}

		// An author archive's best description is the author's own bio. Left
		// empty, these pages shipped with no description at all and Google
		// invented one from whatever text it found first.
		if ( is_author() ) {
			$author = get_queried_object();
			if ( $author instanceof WP_User ) {
				$bio = (string) get_the_author_meta( 'description', $author->ID );
				if ( '' !== trim( $bio ) ) {
					return [ 'text' => wp_strip_all_tags( $bio ), 'custom' => true ];
				}
				return [
					'text'   => sprintf(
						/* translators: 1: author name 2: site name */
						__( 'Articles written by %1$s on %2$s.', 'dadsfam-seo' ),
						$author->display_name,
						get_bloginfo( 'name' )
					),
					'custom' => false,
				];
			}
		}

		// Post type archives with no backing page fall back to the post type's
		// own registered description.
		if ( is_post_type_archive() ) {
			$obj = get_queried_object();
			if ( $obj instanceof WP_Post_Type && '' !== trim( (string) $obj->description ) ) {
				return [ 'text' => wp_strip_all_tags( $obj->description ), 'custom' => true ];
			}
		}

		return [ 'text' => '', 'custom' => false ];
	}

	/**
	 * ID of the page backing the current post type archive, if any.
	 *
	 * WooCommerce renders /shop/ as a product archive rather than a page, so
	 * is_singular() is false there and the shop page's own SEO meta is never
	 * read. This maps the archive back to the page the user actually edits.
	 *
	 * @return int Page ID, or 0 when the archive has no backing page.
	 */
	private function get_archive_page_id(): int {
		if ( ! is_post_type_archive() ) {
			return 0;
		}

		if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() ) {
			$shop_id = (int) wc_get_page_id( 'shop' );
			if ( $shop_id > 0 && 'publish' === get_post_status( $shop_id ) ) {
				return $shop_id;
			}
		}

		/**
		 * Filters the page ID backing the current post type archive.
		 *
		 * Lets other post type archives (portfolios, listings, etc.) point at a
		 * page whose SEO meta should drive the archive's title and description.
		 *
		 * @param int $page_id Resolved page ID, or 0 if none.
		 */
		return (int) apply_filters( 'dfseo_archive_page_id', 0 );
	}

	private function output_canonical(): void {
		$url = $this->get_canonical_url();
		if ( $url ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $url ) );
		}
	}

	public function get_canonical_url(): string {
		if ( null !== $this->canonical_cache ) {
			return $this->canonical_cache;
		}

		/**
		 * Filters the canonical URL for the current request.
		 *
		 * Return an empty string to suppress the canonical tag entirely.
		 *
		 * @param string $url The resolved canonical URL.
		 */
		$this->canonical_cache = (string) apply_filters( 'dfseo_canonical', $this->build_canonical_url() );
		return $this->canonical_cache;
	}

	private function build_canonical_url(): string {
		if ( is_singular() ) {
			global $post;
			$custom = (string) get_post_meta( $post->ID, '_dfseo_canonical', true );
			if ( $custom ) return $custom;
			return (string) get_permalink( $post->ID );
		}
		if ( is_front_page() )    return $this->maybe_paged( home_url( '/' ) );
		if ( is_home() ) {
			// Separate posts page (Settings → Reading) gets its own permalink.
			$page_for_posts = (int) get_option( 'page_for_posts' );
			$url = $page_for_posts ? (string) get_permalink( $page_for_posts ) : home_url( '/' );
			return $this->maybe_paged( $url );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				// A term can now carry its own canonical from the term SEO
				// editor, same as a post can.
				$custom = (string) get_term_meta( $term->term_id, '_dfseo_canonical', true );
				if ( '' !== $custom ) {
					return $custom;
				}
			}
			$link = $term ? get_term_link( $term ) : '';
			return ( $link && ! is_wp_error( $link ) ) ? $this->maybe_paged( (string) $link ) : '';
		}
		if ( is_author() ) {
			$user = get_queried_object();
			return $user ? $this->maybe_paged( get_author_posts_url( $user->ID ) ) : '';
		}
		if ( is_post_type_archive() ) {
			$link = get_post_type_archive_link( get_query_var( 'post_type' ) );
			return $link ? $this->maybe_paged( (string) $link ) : '';
		}
		return (string) get_pagenum_link();
	}

	/**
	 * Paginated archives canonical to THEMSELVES (Google guideline), not to
	 * page 1 — canonicalising page 2+ to page 1 hides deep content.
	 */
	private function maybe_paged( string $url ): string {
		$paged = (int) get_query_var( 'paged' );
		if ( $paged < 2 || ! $url ) return $url;
		if ( get_option( 'permalink_structure' ) ) {
			return trailingslashit( $url ) . user_trailingslashit( 'page/' . $paged, 'paged' );
		}
		return add_query_arg( 'paged', $paged, $url );
	}

	/**
	 * Merge our directives into core's single robots meta tag (WP 5.7+ API).
	 * This replaces the old second <meta name="robots"> tag which competed
	 * with core's own output.
	 */
	public function filter_wp_robots( array $robots ): array {
		$ours = $this->get_robots_directives();

		if ( in_array( 'noindex', $ours, true ) ) {
			$robots['noindex'] = true;
			unset( $robots['index'], $robots['max-image-preview'], $robots['max-snippet'], $robots['max-video-preview'] );
		} else {
			// Indexable page — grant search engines full rich-result access.
			$robots['max-image-preview'] = 'large';
			$robots['max-snippet']       = '-1';
			$robots['max-video-preview'] = '-1';
		}

		if ( in_array( 'nofollow', $ours, true ) )  { $robots['nofollow']  = true; unset( $robots['follow'] ); }
		elseif ( in_array( 'follow', $ours, true ) ) { $robots['follow']   = true; }
		if ( in_array( 'noarchive', $ours, true ) )  { $robots['noarchive'] = true; }
		if ( in_array( 'nosnippet', $ours, true ) )  { $robots['nosnippet'] = true; unset( $robots['max-snippet'] ); }

		return $robots;
	}

	public function get_robots_directives(): array {
		$directives = [];

		if ( is_singular() ) {
			global $post;
			$noindex   = (string) get_post_meta( $post->ID, '_dfseo_noindex',   true );
			$nofollow  = (string) get_post_meta( $post->ID, '_dfseo_nofollow',  true );
			$noarchive = (string) get_post_meta( $post->ID, '_dfseo_noarchive', true );
			$nosnippet = (string) get_post_meta( $post->ID, '_dfseo_nosnippet', true );

			if ( $noindex   === '1' ) $directives[] = 'noindex';
			if ( $nofollow  === '1' ) $directives[] = 'nofollow';
			if ( $noarchive === '1' ) $directives[] = 'noarchive';
			if ( $nosnippet === '1' ) $directives[] = 'nosnippet';
		}

		if ( is_author()   && get_option( 'dfseo_noindex_author',   '0' ) === '1' ) $directives[] = 'noindex';
		if ( is_date()     && get_option( 'dfseo_noindex_archives', '0' ) === '1' ) $directives[] = 'noindex';
		if ( is_tag()      && get_option( 'dfseo_noindex_tags',     '0' ) === '1' ) $directives[] = 'noindex';
		if ( is_404()      ) { $directives[] = 'noindex'; $directives[] = 'follow'; }
		if ( is_search()   ) { $directives[] = 'noindex'; $directives[] = 'follow'; }
		if ( is_paged()    && get_option( 'dfseo_noindex_paged',    '0' ) === '1' ) $directives[] = 'noindex';

		// Attachment pages are near-empty by definition. They're normally
		// 301'd away by the Image SEO module, but a site that has switched
		// that off shouldn't be left feeding thin pages to the index.
		if ( is_attachment() && get_option( 'dfseo_redirect_attachments', '1' ) !== '1' ) {
			$directives[] = 'noindex';
			$directives[] = 'follow';
		}

		// A term set to noindex in the SEO panel.
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term
				&& '1' === (string) get_term_meta( $term->term_id, '_dfseo_noindex', true ) ) {
				$directives[] = 'noindex';
			}
		}

		// Password-protected content should never be summarised in results.
		if ( is_singular() && post_password_required() ) {
			$directives[] = 'noindex';
		}

		if ( empty( $directives ) ) {
			$directives = [ 'index', 'follow' ];
		} else {
			// Ensure we have index or noindex
			if ( ! in_array( 'noindex', $directives, true ) )  $directives[] = 'index';
			if ( ! in_array( 'nofollow', $directives, true ) ) $directives[] = 'follow';
		}

		/**
		 * Filters the robots directives for the current request.
		 *
		 * @param array $directives e.g. [ 'index', 'follow' ].
		 */
		return array_values( array_unique( (array) apply_filters( 'dfseo_robots_directives', $directives ) ) );
	}

	private function output_verification_tags(): void {
		$tags = [
			'google'    => [ 'name' => 'google-site-verification',    'option' => 'dfseo_google_verify' ],
			'bing'      => [ 'name' => 'msvalidate.01',               'option' => 'dfseo_bing_verify' ],
			'yandex'    => [ 'name' => 'yandex-verification',         'option' => 'dfseo_yandex_verify' ],
			'pinterest' => [ 'name' => 'p:domain_verify',             'option' => 'dfseo_pinterest_verify' ],
			'norton'    => [ 'name' => 'norton-safeweb-site-verification', 'option' => 'dfseo_norton_verify' ],
		];
		foreach ( $tags as $tag ) {
			$val = (string) get_option( $tag['option'], '' );
			if ( $val ) {
				printf( '<meta name="%s" content="%s" />' . "\n", esc_attr( $tag['name'] ), esc_attr( $val ) );
			}
		}
	}

	// ─── Template parser ────────────────────────────────────────────────────

	/**
	 * Every template variable, with a short human description.
	 *
	 * Exposed so the settings screen can render an accurate cheat-sheet
	 * instead of a hand-maintained list that drifts out of step with the code.
	 *
	 * @return array<string, string>
	 */
	public static function template_variables(): array {
		return [
			'%title%'         => __( 'Post or page title', 'dadsfam-seo' ),
			'%sitename%'      => __( 'Site name', 'dadsfam-seo' ),
			'%tagline%'       => __( 'Site tagline', 'dadsfam-seo' ),
			'%sep%'           => __( 'Title separator', 'dadsfam-seo' ),
			'%page%'          => __( '"Page 2" on paginated views', 'dadsfam-seo' ),
			'%pagenumber%'    => __( 'Current page number', 'dadsfam-seo' ),
			'%pagetotal%'     => __( 'Total number of pages', 'dadsfam-seo' ),
			'%excerpt%'       => __( 'Post excerpt (or first 30 words)', 'dadsfam-seo' ),
			'%category%'      => __( 'All categories, comma separated', 'dadsfam-seo' ),
			'%primary_category%' => __( 'First category only', 'dadsfam-seo' ),
			'%tag%'           => __( 'All tags, comma separated', 'dadsfam-seo' ),
			'%author%'        => __( 'Author display name', 'dadsfam-seo' ),
			'%post_type%'     => __( 'Post type label (singular)', 'dadsfam-seo' ),
			'%parent_title%'  => __( 'Parent page title', 'dadsfam-seo' ),
			'%id%'            => __( 'Post ID', 'dadsfam-seo' ),
			'%date%'          => __( 'Publish date', 'dadsfam-seo' ),
			'%modified%'      => __( 'Last modified date', 'dadsfam-seo' ),
			'%year%'          => __( 'Current year', 'dadsfam-seo' ),
			'%month%'         => __( 'Current month name', 'dadsfam-seo' ),
			'%day%'           => __( 'Current day of the month', 'dadsfam-seo' ),
			'%currentdate%'   => __( 'Today’s date', 'dadsfam-seo' ),
			'%term_title%'    => __( 'Current term or archive name', 'dadsfam-seo' ),
			'%term_description%' => __( 'Current term description', 'dadsfam-seo' ),
			'%searchphrase%'  => __( 'What the visitor searched for', 'dadsfam-seo' ),
			'%currency%'      => __( 'WooCommerce currency symbol', 'dadsfam-seo' ),
			'%price%'         => __( 'WooCommerce product price', 'dadsfam-seo' ),
			'%sku%'           => __( 'WooCommerce product SKU', 'dadsfam-seo' ),
		];
	}

	/**
	 * Replace template variables in a title or description template.
	 *
	 * v2.4.0 — grown from seven variables to the full set below, so a title
	 * template can express things like "%title% %sep% %primary_category% %sep%
	 * %sitename%" or, on a shop, "%title% — %price% %sep% %sitename%". Unknown
	 * %tokens% are left untouched rather than blanked, so a literal percent
	 * sign in your copy survives.
	 */
	public function parse_template( string $tpl, ?WP_Post $post = null ): string {
		// Cheap exit — most templates are plain text with two or three tokens,
		// and this runs on every page load.
		if ( false === strpos( $tpl, '%' ) ) {
			return trim( $tpl );
		}

		$sep      = (string) get_option( 'dfseo_separator', '–' );
		$sitename = get_bloginfo( 'name' );
		$paged    = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ), 1 );

		global $wp_query;
		$total_pages = ( $wp_query && isset( $wp_query->max_num_pages ) ) ? max( 1, (int) $wp_query->max_num_pages ) : 1;

		$vars = [
			'%sitename%'   => $sitename,
			'%tagline%'    => get_bloginfo( 'description' ),
			'%sep%'        => $sep,
			'%page%'       => $paged > 1
				/* translators: %d: page number */
				? sprintf( __( 'Page %d', 'dadsfam-seo' ), $paged )
				: '',
			'%pagenumber%' => (string) $paged,
			'%pagetotal%'  => (string) $total_pages,
			'%year%'       => wp_date( 'Y' ),
			'%month%'      => wp_date( 'F' ),
			'%day%'        => wp_date( 'j' ),
			'%currentdate%'=> wp_date( (string) get_option( 'date_format', 'Y-m-d' ) ),
			'%searchphrase%' => is_search() ? get_search_query() : '',
		];

		// Archive / term context
		$vars['%term_title%']       = '';
		$vars['%term_description%'] = '';
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$vars['%term_title%']       = $term->name;
				$vars['%term_description%'] = wp_strip_all_tags( (string) $term->description );
			}
		} elseif ( is_archive() ) {
			$vars['%term_title%'] = wp_strip_all_tags( (string) get_the_archive_title() );
		}

		if ( $post instanceof WP_Post ) {
			$cats = wp_get_post_terms( $post->ID, 'category', [ 'fields' => 'names' ] );
			$cats = ( is_array( $cats ) ) ? $cats : [];
			$tags = wp_get_post_terms( $post->ID, 'post_tag', [ 'fields' => 'names' ] );
			$tags = ( is_array( $tags ) ) ? $tags : [];

			$pt_obj = get_post_type_object( $post->post_type );

			$vars['%title%']            = get_the_title( $post );
			$vars['%excerpt%']          = $this->auto_description_from_post( $post );
			$vars['%category%']         = implode( ', ', $cats );
			$vars['%primary_category%'] = $cats ? (string) $cats[0] : '';
			$vars['%tag%']              = implode( ', ', $tags );
			$vars['%author%']           = (string) get_the_author_meta( 'display_name', (int) $post->post_author );
			$vars['%post_type%']        = $pt_obj ? (string) $pt_obj->labels->singular_name : '';
			$vars['%parent_title%']     = $post->post_parent ? (string) get_the_title( $post->post_parent ) : '';
			$vars['%id%']               = (string) $post->ID;
			$vars['%date%']             = (string) get_the_date( '', $post );
			$vars['%modified%']         = (string) get_the_modified_date( '', $post );

			// WooCommerce extras — handy for product title templates, and a
			// no-op on sites without Woo.
			$vars['%currency%'] = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '';
			$vars['%price%']    = '';
			$vars['%sku%']      = '';
			if ( function_exists( 'wc_get_product' ) && 'product' === $post->post_type ) {
				$product = wc_get_product( $post->ID );
				if ( $product ) {
					$vars['%price%'] = wp_strip_all_tags( (string) $product->get_price_html() );
					$vars['%sku%']   = (string) $product->get_sku();
				}
			}
		} else {
			$vars['%title%']            = $vars['%term_title%'] ? $vars['%term_title%'] : $sitename;
			$vars['%excerpt%']          = '';
			$vars['%category%']         = '';
			$vars['%primary_category%'] = '';
			$vars['%tag%']              = '';
			$vars['%author%']           = '';
			$vars['%post_type%']        = '';
			$vars['%parent_title%']     = '';
			$vars['%id%']               = '';
			$vars['%date%']             = '';
			$vars['%modified%']         = '';
			$vars['%currency%']         = '';
			$vars['%price%']            = '';
			$vars['%sku%']              = '';
		}

		/**
		 * Filters the template variable map before substitution.
		 *
		 * @param array         $vars Token => replacement.
		 * @param string        $tpl  The raw template.
		 * @param WP_Post|null  $post The post in context, if any.
		 */
		$vars = (array) apply_filters( 'dfseo_template_variables', $vars, $tpl, $post );

		$result = str_replace( array_keys( $vars ), array_values( $vars ), $tpl );

		// Tidy up: collapse whitespace, then drop a separator left stranded at
		// either end because the token beside it resolved to nothing.
		$result = trim( (string) preg_replace( '/\s+/u', ' ', $result ) );
		$quoted = preg_quote( $sep, '/' );
		$result = (string) preg_replace( "/^(?:{$quoted}\s*)+|(?:\s*{$quoted})+$/u", '', $result );
		$result = (string) preg_replace( "/(?:\s*{$quoted}\s*){2,}/u", " {$sep} ", $result );

		return trim( $result );
	}

	// ─── Post list columns ───────────────────────────────────────────────────

	public function add_seo_column( array $columns ): array {
		$columns['dfseo_score'] = '<span title="' . esc_attr__( 'SEO Score', 'dadsfam-seo' ) . '">🏆 SEO</span>';
		return $columns;
	}

	/** WooCommerce version — abbreviated header to keep the table tidy */
	public function add_seo_column_wc( array $columns ): array {
		// Insert before 'date' so it sits neatly at the right of the table
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );
		$columns['dfseo_score'] = '<span title="' . esc_attr__( 'SEO Score', 'dadsfam-seo' ) . '">🏆</span>';
		if ( $date ) $columns['date'] = $date;
		return $columns;
	}

	/**
	 * Narrow the SEO score column on the product list table.
	 *
	 * Two rules, so rather than shipping a stylesheet they are attached to a
	 * registered handle with wp_add_inline_style() — enqueued, never printed
	 * inline into the page.
	 *
	 * @return void
	 */
	public function wc_column_css(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-product' !== $screen->id ) {
			return;
		}
		wp_register_style( 'dfseo-list-table', false, [], DFSEO_VERSION );
		wp_enqueue_style( 'dfseo-list-table' );
		wp_add_inline_style(
			'dfseo-list-table',
			'.column-dfseo_score{width:54px !important;text-align:center !important}'
			. '.column-dfseo_score .dfseo-col-na{color:#aaa}'
		);
	}

	public function render_seo_column( string $column, int $post_id ): void {
		if ( $column !== 'dfseo_score' ) return;
		$score = (int) get_post_meta( $post_id, '_dfseo_score', true );
		$kw    = (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true );
		if ( ! $kw ) {
			echo '<span class="dfseo-col-na" title="' . esc_attr__( 'No focus keyword set', 'dadsfam-seo' ) . '">—</span>';
			return;
		}
		$color = $score >= 80 ? '#16a34a' : ( $score >= 50 ? '#d97706' : '#dc2626' );
		$label = $score >= 80 ? 'Great' : ( $score >= 50 ? 'OK' : 'Poor' );
		printf(
			'<span class="dfseo-score-badge" style="background:%s;color:#fff;padding:2px 8px;border-radius:99px;font-size:12px;font-weight:600" title="%s / 100">%d</span>',
			esc_attr( $color ),
			esc_attr( $label ),
			(int) $score
		);
	}

	public function seo_column_sortable( array $columns ): array {
		$columns['dfseo_score'] = 'dfseo_score';
		return $columns;
	}

	public function seo_column_orderby( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) return;
		if ( $query->get( 'orderby' ) === 'dfseo_score' ) {
			$query->set( 'meta_key', '_dfseo_score' );
			$query->set( 'orderby',  'meta_value_num' );
		}
	}
}
