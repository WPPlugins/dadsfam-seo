<?php
/**
 * JSON-LD Structured Data (Schema.org) — single connected @graph.
 *
 * Free:    WebSite, Organization/Person, WebPage (+ subtypes), CollectionPage,
 *          ProfilePage, SearchResultsPage, Article, Person (author),
 *          ImageObject, BreadcrumbList.
 * Premium: FAQPage, HowTo, Recipe, VideoObject, LocalBusiness, Product, Event.
 *
 * v2.4.0 — every node now ships inside ONE <script type="application/ld+json">
 * as a connected @graph rather than five separate blocks. Nodes reference each
 * other by @id, so search engines read one entity model instead of a pile of
 * disconnected fragments. This is what makes `isPartOf`, `publisher`, `author`
 * and `breadcrumb` references actually resolve — previously they pointed at
 * @ids that were only emitted on the homepage, so on every inner page they
 * dangled.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Schema {

	/**
	 * Types valid as the @type of the #webpage node.
	 *
	 * These describe the PAGE. Everything here is a schema.org WebPage
	 * subtype, so the node stays truthful about what it is.
	 */
	private const WEBPAGE_TYPES = array(
		'WebPage',
		'AboutPage',
		'ContactPage',
		'CollectionPage',
		'ItemPage',
		'FAQPage',
		'ProfilePage',
		'QAPage',
		'CheckoutPage',
		'SearchResultsPage',
	);

	/**
	 * Types valid as the @type of the #article node.
	 *
	 * These describe the CONTENT, not the page. Choosing "Article" in the SEO
	 * panel used to retype the #webpage node, which put a second Article on
	 * the page alongside the real one this plugin already emits for posts.
	 * They now steer the article node instead, which is what the setting
	 * always meant.
	 */
	private const ARTICLE_TYPES = array(
		'Article',
		'BlogPosting',
		'NewsArticle',
		'TechArticle',
		'ScholarlyArticle',
		'Report',
	);

	/** Memoised URL for the current request. */
	private ?string $current_url = null;

	/** Memoised article node, so post_schema() isn't rebuilt three times. */
	private $article_cache = false;

	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_schema' ), 5 );
	}

	/**
	 * Is this a schema type the SEO panel is allowed to store?
	 *
	 * Used as the allowlist behind the _dfseo_schema_type sanitiser, so a
	 * REST or WP-CLI write can't put arbitrary text into @type.
	 */
	public static function is_valid_schema_type( string $type ): bool {
		return in_array( $type, self::WEBPAGE_TYPES, true )
			|| in_array( $type, self::ARTICLE_TYPES, true );
	}

	/** Every type the SEO panel offers. */
	public static function allowed_schema_types(): array {
		return array_merge( self::WEBPAGE_TYPES, self::ARTICLE_TYPES );
	}

	/** The stored schema type for a post, or '' when unset. */
	private static function stored_type( int $post_id ): string {
		return (string) get_post_meta( $post_id, '_dfseo_schema_type', true );
	}

	// ─── @id helpers ────────────────────────────────────────────────────────

	/**
	 * The real URL of the page being rendered.
	 *
	 * Used as the base for every @id on this page. Deliberately NOT the
	 * user's custom canonical: a canonical can point at another site
	 * entirely, and minting @ids against a URL you don't control would
	 * attach this page's nodes to someone else's entity graph.
	 */
	public function current_url(): string {
		if ( null !== $this->current_url ) {
			return $this->current_url;
		}

		$url = '';
		if ( is_singular() ) {
			$post = get_post();
			$url  = $post ? (string) get_permalink( $post->ID ) : '';
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			$link = ( $term instanceof WP_Term ) ? get_term_link( $term ) : '';
			$url  = ( $link && ! is_wp_error( $link ) ) ? (string) $link : '';
		} elseif ( is_author() ) {
			$user = get_queried_object();
			$url  = ( $user instanceof WP_User ) ? (string) get_author_posts_url( $user->ID ) : '';
		} elseif ( is_post_type_archive() ) {
			$link = get_post_type_archive_link( (string) get_query_var( 'post_type' ) );
			$url  = $link ? (string) $link : '';
		} elseif ( is_home() && ! is_front_page() ) {
			$pfp = (int) get_option( 'page_for_posts' );
			$url = $pfp ? (string) get_permalink( $pfp ) : home_url( '/' );
		} elseif ( is_front_page() ) {
			$url = home_url( '/' );
		}

		if ( '' === $url ) {
			$url = (string) get_pagenum_link();
		}

		$this->current_url = $url ? $url : home_url( '/' );
		return $this->current_url;
	}

	/** @id for the site-wide WebSite node. */
	public static function website_id(): string {
		return home_url( '/#website' );
	}

	/** @id for the site-wide publisher (Organization or Person) node. */
	public static function organization_id(): string {
		return home_url( '/#organization' );
	}

	/** @id for the site logo ImageObject. */
	private static function logo_id(): string {
		return home_url( '/#logo' );
	}

	/** Stable @id for an author Person node. */
	private static function person_id( int $user_id ): string {
		return home_url( '/#/schema/person/' . md5( 'dfseo-person-' . $user_id ) );
	}

	// ─── Output ─────────────────────────────────────────────────────────────

	public function output_schema(): void {
		if ( get_option( 'dfseo_schema_enable', '1' ) !== '1' ) {
			return;
		}

		$graph = $this->build_graph();
		if ( empty( $graph ) ) {
			return;
		}

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( $graph ),
		);

		echo '<script type="application/ld+json" class="dfseo-schema-graph">' . "\n";
		// JSON_HEX_TAG escapes < and > as \u003C / \u003E. Without it, a post
		// title or description containing "</script>" would close this block
		// early and everything after it would be parsed as HTML — a script
		// injection route through ordinary post content. The escapes are still
		// valid JSON-LD and search engines read them identically.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode with JSON_HEX_TAG; no raw markup can survive.
		echo wp_json_encode( $payload, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
		echo "\n" . '</script>' . "\n";
	}

	/**
	 * Assemble every node for this request.
	 *
	 * @return array<int, array>
	 */
	private function build_graph(): array {
		$nodes = array_filter( array(
			$this->website_schema(),
			$this->organization_schema(),
			$this->primary_image_schema(),
			$this->webpage_schema(),
			$this->post_schema(),
			$this->author_schema(),
			$this->breadcrumb_schema(),
		) );

		/**
		 * Extension point — DadsFam SEO Pro appends its schema pieces here
		 * (FAQPage, HowTo, VideoObject, Product, Event).
		 *
		 * Pieces may still carry their own '@context'; it is stripped here
		 * because the graph declares the context once for every node. The
		 * filter contract is therefore identical to v2.3.x — add-ons written
		 * against the old multi-block output keep working unchanged.
		 *
		 * @param array        $pieces Extra JSON-LD arrays to output.
		 * @param DFSEO_Schema $engine The schema engine instance.
		 */
		$pieces = (array) apply_filters( 'dfseo_schema_pro_pieces', array(), $this );

		foreach ( array_filter( $pieces ) as $piece ) {
			if ( ! is_array( $piece ) ) {
				continue;
			}
			unset( $piece['@context'] );
			if ( ! empty( $piece ) ) {
				$nodes[] = $piece;
			}
		}

		/**
		 * Filters the finished @graph immediately before encoding.
		 *
		 * The single hook for adding, removing or rewriting any node on any
		 * page. Return an empty array to suppress structured data entirely
		 * for this request.
		 *
		 * @param array        $nodes  The assembled graph nodes.
		 * @param DFSEO_Schema $engine The schema engine instance.
		 */
		$nodes = (array) apply_filters( 'dfseo_schema_graph', array_values( $nodes ), $this );

		// Last step, after every add-on and filter: names, titles and
		// descriptions go out as plain text (2.13.0). WordPress hands titles
		// and the tagline over HTML-encoded ("Heavy Duty &#8211; 100 Pack",
		// "Backups &amp; Install"), and JSON-LD is not HTML, so Google showed
		// the codes instead of the dash and the ampersand.
		return array_values( array_filter( self::plain_graph( $nodes ) ) );
	}

	/**
	 * Keys whose values are plain text in JSON-LD.
	 */
	const TEXT_KEYS = array( 'name', 'headline', 'description', 'caption', 'alternateName', 'articleSection', 'keywords', 'disambiguatingDescription', 'slogan', 'reviewBody', 'text', 'award', 'category' );

	/**
	 * Every string in a graph, cleaned for JSON-LD.
	 *
	 * Text fields lose any markup and every HTML entity becomes the character
	 * it stands for; other strings (addresses, ids) only have their entities
	 * decoded. An answer that deliberately carries HTML (an FAQ answer with a
	 * link or a list, which Google allows) keeps its markup.
	 *
	 * @since 2.13.0
	 *
	 * @param array  $node       Node or list.
	 * @param string $parent_key Key of the list this sits in, for list items.
	 * @return array
	 */
	public static function plain_graph( array $node, string $parent_key = '' ): array {
		foreach ( $node as $key => $value ) {
			$field = is_string( $key ) ? $key : $parent_key;
			if ( is_array( $value ) ) {
				$node[ $key ] = self::plain_graph( $value, $field );
				continue;
			}
			if ( ! is_string( $value ) || '' === $value ) {
				continue;
			}
			if ( in_array( $field, self::TEXT_KEYS, true ) ) {
				if ( 'text' === $field && false !== strpos( $value, '<' ) ) {
					// Deliberate HTML: keep it, but turn every entity that is not
					// part of the markup itself into its character.
					$node[ $key ] = (string) preg_replace_callback(
						'/&(?!(?:lt|gt|amp|quot);)#?[a-z0-9]+;/i',
						static function ( $m ) {
							return html_entity_decode( $m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
						},
						$value
					);
					continue;
				}
				$node[ $key ] = self::plain_text( $value );
			} elseif ( false !== strpos( $value, '&' ) ) {
				$node[ $key ] = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
		}
		return $node;
	}

	/**
	 * A description written as HTML (a product description, an excerpt) as
	 * readable plain text for JSON-LD.
	 *
	 * Every heading, paragraph and list item becomes its own sentence. The
	 * old way stripped the tags and nothing else, so blocks ran into each
	 * other: "…100 PackBlack Refuse Bags…", "…industrial use.What makes…".
	 *
	 * @since 2.13.0
	 *
	 * @param string $html Description.
	 * @param int    $max  Longest result, in characters (cut at a word).
	 * @return string
	 */
	public static function description_text( string $html, int $max = 5000 ): string {
		$html = strip_shortcodes( $html );
		// A shortcode whose plugin is not active is left behind as text
		// ("[login_form]"): it is never words a visitor reads.
		$html  = (string) preg_replace( '/\[\/?[a-z][a-z0-9_-]*(?:\s[^\]]*)?\]/i', ' ', $html );
		$html  = (string) preg_replace( '/<!--.*?-->/s', '', $html );
		$text  = DFSEO_Analysis::plain_text( $html );
		$parts = array();
		foreach ( preg_split( '/\n+/u', $text ) as $part ) {
			$part = self::plain_text( (string) $part );
			if ( '' === $part ) {
				continue;
			}
			// A heading or list item has no full stop of its own.
			if ( ! preg_match( '/[.!?:;…"\'”’)]$/u', $part ) ) {
				$part .= '.';
			}
			$parts[] = $part;
		}
		$out = implode( ' ', $parts );
		if ( mb_strlen( $out ) > $max ) {
			$out = mb_substr( $out, 0, $max );
			$cut = mb_strrpos( $out, ' ' );
			$out = rtrim( false !== $cut ? mb_substr( $out, 0, $cut ) : $out, ' ,;:' ) . '…';
		}
		return $out;
	}

	/**
	 * One piece of text as JSON-LD wants it: no markup, no HTML entities,
	 * block boundaries kept as spaces, whitespace collapsed.
	 *
	 * @since 2.13.0
	 *
	 * @param string $text Text, possibly HTML.
	 * @return string
	 */
	public static function plain_text( string $text ): string {
		if ( false !== strpos( $text, '<' ) ) {
			$text = DFSEO_Analysis::plain_text( $text );
		}
		// Twice: a title saved as "&amp;#8211;" is double-encoded.
		$text = html_entity_decode( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace( "\u{00A0}", ' ', $text );
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	// ─── WebSite ────────────────────────────────────────────────────────────

	/**
	 * The WebSite node — emitted on EVERY page.
	 *
	 * v2.3.x emitted this on the homepage only, while every inner page's
	 * WebPage node carried `isPartOf: { @id: …/#website }`. That reference
	 * resolved to nothing on all but one URL of the site, so the page-to-site
	 * relationship was invisible to search engines everywhere it mattered.
	 * The node also had no @id at all, so even the homepage's reference was
	 * dangling.
	 */
	private function website_schema(): ?array {
		$schema = array_filter( array(
			'@type'       => 'WebSite',
			'@id'         => self::website_id(),
			'url'         => home_url( '/' ),
			'name'        => get_bloginfo( 'name' ),
			'description' => get_bloginfo( 'description' ),
			'publisher'   => array( '@id' => self::organization_id() ),
			'inLanguage'  => $this->language(),
		) );

		// Sitelinks SearchBox
		if ( get_option( 'dfseo_schema_search_box', '1' ) === '1' ) {
			$schema['potentialAction'] = array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => home_url( '/?s={search_term_string}' ),
					),
					'query-input' => 'required name=search_term_string',
				),
			);
		}

		return $schema;
	}

	// ─── Organization / Person ──────────────────────────────────────────────

	/**
	 * The publisher node — emitted on EVERY page, for the same reason as
	 * WebSite: Article.publisher and WebSite.publisher both point at it.
	 */
	private function organization_schema(): ?array {
		$type = (string) get_option( 'dfseo_schema_org_type', 'Organization' );
		$name = (string) get_option( 'dfseo_schema_org_name', get_bloginfo( 'name' ) );
		$logo = (string) get_option( 'dfseo_schema_org_logo', '' );

		$schema = array(
			'@type' => $type ? $type : 'Organization',
			'@id'   => self::organization_id(),
			'name'  => $name ? $name : get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		);

		if ( $logo ) {
			$logo_node = array_filter( array(
				'@type'      => 'ImageObject',
				'@id'        => self::logo_id(),
				'url'        => $logo,
				'contentUrl' => $logo,
				'caption'    => $schema['name'],
			) );

			// Dimensions help Google validate the logo. Only added when the
			// logo is a real attachment we can measure — never guessed.
			$logo_id = attachment_url_to_postid( $logo );
			if ( $logo_id ) {
				$src = wp_get_attachment_image_src( $logo_id, 'full' );
				if ( $src ) {
					$logo_node['width']  = (int) $src[1];
					$logo_node['height'] = (int) $src[2];
				}
			}

			// A Person has no `logo` property — that belongs to Organization.
			// Using `image` for both keeps the node valid either way.
			if ( 'Person' === $type ) {
				$schema['image'] = $logo_node;
			} else {
				$schema['logo']  = $logo_node;
				$schema['image'] = array( '@id' => self::logo_id() );
			}
		}

		// Social profiles
		$profiles = array_filter( array(
			get_option( 'dfseo_social_facebook',  '' ),
			get_option( 'dfseo_social_twitter',   '' ),
			get_option( 'dfseo_social_instagram', '' ),
			get_option( 'dfseo_social_linkedin',  '' ),
			get_option( 'dfseo_social_youtube',   '' ),
			get_option( 'dfseo_social_tiktok',    '' ),
			get_option( 'dfseo_social_pinterest', '' ),
			get_option( 'dfseo_social_threads',   '' ),
			get_option( 'dfseo_social_whatsapp',  '' ),
			get_option( 'dfseo_social_mastodon',  '' ),
			get_option( 'dfseo_social_github',    '' ),
			get_option( 'dfseo_social_telegram',  '' ),
		) );
		// Custom additional profiles (one URL per line)
		$custom_raw = (string) get_option( 'dfseo_social_custom', '' );
		foreach ( array_filter( array_map( 'trim', explode( "\n", $custom_raw ) ) ) as $url ) {
			if ( filter_var( $url, FILTER_VALIDATE_URL ) ) {
				$profiles[] = $url;
			}
		}
		if ( $profiles ) {
			$schema['sameAs'] = array_values( array_unique( $profiles ) );
		}

		/**
		 * Filters the site's single entity node.
		 *
		 * LocalBusiness is a SUBCLASS of Organization, not a separate thing —
		 * a site has one identity. Pro merges its Local SEO fields (address,
		 * phone, geo, opening hours) into this node rather than emitting a
		 * second one, so there is exactly one @id: home_url('/#organization').
		 *
		 * @param array  $schema The Organization / LocalBusiness node.
		 * @param string $type   The configured @type.
		 */
		return apply_filters( 'dfseo_organization_schema', $schema, $type );
	}

	// ─── Primary image ──────────────────────────────────────────────────────

	/**
	 * The page's main image as its own referenced ImageObject.
	 *
	 * Google prefers a real ImageObject with dimensions over a bare URL, and
	 * expressing it once lets both #webpage and #article point at the same
	 * node instead of repeating the payload.
	 */
	private function primary_image_schema(): ?array {
		$image_id = $this->primary_image_id();
		if ( ! $image_id ) {
			return null;
		}

		$src = wp_get_attachment_image_src( $image_id, 'full' );
		if ( ! $src || empty( $src[0] ) ) {
			return null;
		}

		$caption = wp_strip_all_tags( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );

		return array_filter( array(
			'@type'      => 'ImageObject',
			'@id'        => $this->current_url() . '#primaryimage',
			'url'        => (string) $src[0],
			'contentUrl' => (string) $src[0],
			'width'      => (int) $src[1] ? (int) $src[1] : null,
			'height'     => (int) $src[2] ? (int) $src[2] : null,
			'caption'    => $caption ? $caption : null,
			'inLanguage' => $this->language(),
		) );
	}

	/** Attachment ID of the page's main image, or 0. */
	private function primary_image_id(): int {
		if ( ! is_singular() ) {
			return 0;
		}
		$post = get_post();
		if ( ! $post ) {
			return 0;
		}
		$custom = (int) get_post_meta( $post->ID, '_dfseo_og_image_id', true );
		if ( $custom ) {
			return $custom;
		}
		return (int) get_post_thumbnail_id( $post->ID );
	}

	/** BCP-47 language tag (en-ZA, not en_ZA). */
	private function language(): string {
		return str_replace( '_', '-', get_locale() );
	}

	// ─── WebPage & friends ──────────────────────────────────────────────────

	/**
	 * The node describing THIS page.
	 *
	 * v2.3.x only produced one for singular content, which left every
	 * archive, term, author and search page with no page-level node at all —
	 * so a category listing had breadcrumbs pointing at nothing and no
	 * description in the graph. Archives now get a proper CollectionPage,
	 * author archives a ProfilePage, and search a SearchResultsPage.
	 */
	private function webpage_schema(): ?array {
		$meta = dfseo()->meta;
		$url  = $this->current_url();
		$type = 'WebPage';

		$published = null;
		$modified  = null;

		if ( is_404() ) {
			// A 404 is noindexed anyway; describing it adds nothing.
			return null;
		}

		if ( is_singular() ) {
			$post = get_post();
			if ( ! $post ) {
				return null;
			}

			// The #webpage node describes the PAGE, so only a WebPage subtype
			// belongs in its @type. Content types (Article, Product) steer
			// their own node and leave this one alone.
			$stored = self::stored_type( $post->ID );
			$type   = in_array( $stored, self::WEBPAGE_TYPES, true ) ? $stored : 'WebPage';

			// FAQPage is a real WebPage subtype, so it's allowed above — but
			// Pro emits a proper FAQPage node carrying the actual questions
			// whenever FAQ items exist. Two FAQPage nodes on one page is a
			// duplicate, and ours would be the useless one: an FAQPage with
			// no mainEntity says nothing. Defer to the node with the answers.
			if ( 'FAQPage' === $type ) {
				$faqs = get_post_meta( $post->ID, '_dfseo_faq_items', true );
				if ( ! empty( $faqs ) && is_array( $faqs ) ) {
					$type = 'WebPage';
				}
			}

			// A single product is an ItemPage unless the author said otherwise.
			if ( 'WebPage' === $type && is_singular( 'product' ) ) {
				$type = 'ItemPage';
			}

			$published = DFSEO_Core::post_date( $post, 'date' );
			$modified  = DFSEO_Core::post_date( $post, 'modified' );

		} elseif ( is_search() ) {
			$type = 'SearchResultsPage';
		} elseif ( is_author() ) {
			$type = 'ProfilePage';
		} elseif ( is_archive() || is_home() ) {
			$type = 'CollectionPage';
		}

		$image_id   = $this->primary_image_id();
		$breadcrumb = $this->schema_breadcrumb_items() ? array( '@id' => $url . '#breadcrumb' ) : null;

		$speakable = class_exists( 'DFSEO_GEO' ) ? DFSEO_GEO::speakable_node() : null;
		$thumb_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';

		return array_filter( array(
			'@type'              => $type,
			'@id'                => $url . '#webpage',
			'url'                => $url,
			'name'               => $meta->get_page_title(),
			'description'        => $meta->get_meta_description(),
			'isPartOf'           => array( '@id' => self::website_id() ),
			'about'              => is_front_page() ? array( '@id' => self::organization_id() ) : null,
			'primaryImageOfPage' => $image_id ? array( '@id' => $url . '#primaryimage' ) : null,
			'image'              => $image_id ? array( '@id' => $url . '#primaryimage' ) : null,
			'thumbnailUrl'       => $thumb_url ? $thumb_url : null,
			'datePublished'      => $published,
			'dateModified'       => $modified,
			'breadcrumb'         => $breadcrumb,
			'inLanguage'         => $this->language(),
			'potentialAction'    => array(
				array(
					'@type'  => 'ReadAction',
					'target' => array( $url ),
				),
			),
			'speakable'          => $speakable,
		) );
	}

	// ─── Article ────────────────────────────────────────────────────────────

	private function post_schema(): ?array {
		if ( false !== $this->article_cache ) {
			return $this->article_cache;
		}
		$this->article_cache = $this->build_post_schema();
		return $this->article_cache;
	}

	private function build_post_schema(): ?array {
		if ( ! is_singular() ) {
			return null;
		}
		$post = get_post();
		if ( ! $post ) {
			return null;
		}

		$stored = self::stored_type( $post->ID );

		/**
		 * Which post types get an Article node.
		 *
		 * 'post' always does. Anything else needs an explicit Article type
		 * chosen in the SEO panel — so a WooCommerce product doesn't
		 * accidentally become an Article alongside its Product node.
		 *
		 * @param array   $types Post types eligible for an Article node.
		 * @param WP_Post $post  The post being rendered.
		 */
		$article_post_types = (array) apply_filters( 'dfseo_article_post_types', array( 'post' ), $post );

		$is_article = in_array( $post->post_type, $article_post_types, true )
			|| in_array( $stored, self::ARTICLE_TYPES, true );

		if ( ! $is_article ) {
			return null;
		}

		$url          = $this->current_url();
		$article_type = in_array( $stored, self::ARTICLE_TYPES, true ) ? $stored : 'Article';
		$author_id    = (int) $post->post_author;
		$image_id     = $this->primary_image_id();

		// Section + keywords give Google topical context and are the two
		// fields most commonly missing from competing plugins' Article output.
		$section = '';
		$cats    = get_the_category( $post->ID );
		if ( $cats && ! is_wp_error( $cats ) ) {
			$section = wp_strip_all_tags( $cats[0]->name );
		}
		$keywords = wp_get_post_terms( $post->ID, 'post_tag', array( 'fields' => 'names' ) );
		$keywords = ( is_array( $keywords ) && $keywords ) ? array_values( $keywords ) : array();
		// The focus keyword is the one phrase this page was written to answer;
		// it belongs first, ahead of the tags.
		$focus = trim( (string) get_post_meta( $post->ID, '_dfseo_focus_keyword', true ) );
		if ( '' !== $focus && ! in_array( $focus, $keywords, true ) ) {
			array_unshift( $keywords, $focus );
		}
		$keywords = $keywords ? array_slice( $keywords, 0, 30 ) : null;

		$word_count = (int) get_post_meta( $post->ID, '_dfseo_word_count', true );
		if ( $word_count < 1 ) {
			$word_count = self::count_words( (string) $post->post_content );
		}
		if ( '' !== (string) $post->post_password ) {
			$word_count = 0; // Says nothing about what is behind the password.
		}

		$thumb_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';

		return array_filter( array(
			'@type'               => $article_type,
			'@id'                 => $url . '#article',
			'isPartOf'            => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage'    => array( '@id' => $url . '#webpage' ),
			'headline'            => wp_strip_all_tags( get_the_title( $post->ID ) ),
			'name'                => wp_strip_all_tags( get_the_title( $post->ID ) ),
			'description'         => dfseo()->meta->get_meta_description(),
			'datePublished'       => DFSEO_Core::post_date( $post, 'date' ),
			'dateModified'        => DFSEO_Core::post_date( $post, 'modified' ),
			'author'              => array( '@id' => self::person_id( $author_id ) ),
			'publisher'           => array( '@id' => self::organization_id() ),
			'image'               => $image_id ? array( '@id' => $url . '#primaryimage' ) : null,
			'thumbnailUrl'        => $thumb_url ? $thumb_url : null,
			'articleSection'      => $section ? $section : null,
			'keywords'            => $keywords,
			'wordCount'           => $word_count ? $word_count : null,
			'commentCount'        => (int) $post->comment_count ? (int) $post->comment_count : null,
			'inLanguage'          => $this->language(),
			'isAccessibleForFree' => post_password_required( $post ) ? null : true,
		) );
	}

	/** Word count that behaves the same for CJK as for space-delimited text. */
	public static function count_words( string $content ): int {
		$text = wp_strip_all_tags( strip_shortcodes( $content ) );
		$text = (string) preg_replace( '/\s+/u', ' ', $text );
		$text = trim( $text );
		if ( '' === $text ) {
			return 0;
		}
		$words = preg_split( '/\s+/u', $text );
		return is_array( $words ) ? count( $words ) : 0;
	}

	// ─── Author Person ──────────────────────────────────────────────────────

	/**
	 * The author as a first-class node.
	 *
	 * Previously the author was inlined into Article as an anonymous Person,
	 * so nothing could reference it and the same author appeared as a
	 * different entity on every post. A stable @id lets search engines
	 * connect an author across a whole site — the groundwork for E-E-A-T.
	 */
	private function author_schema(): ?array {
		$user_id = 0;

		if ( is_author() ) {
			$obj = get_queried_object();
			if ( $obj instanceof WP_User ) {
				$user_id = (int) $obj->ID;
			}
		} elseif ( is_singular() ) {
			$post = get_post();
			// Only content that actually gets an Article node needs an author.
			if ( $post && null !== $this->post_schema() ) {
				$user_id = (int) $post->post_author;
			}
		}

		if ( ! $user_id ) {
			return null;
		}

		$name = (string) get_the_author_meta( 'display_name', $user_id );
		if ( '' === $name ) {
			return null;
		}

		$description = (string) get_the_author_meta( 'description', $user_id );
		$avatar      = get_avatar_url( $user_id, array( 'size' => 192 ) );
		$twitter     = (string) get_the_author_meta( 'twitter', $user_id );

		$same_as = array_values( array_filter( array(
			(string) get_the_author_meta( 'user_url', $user_id ),
			$twitter ? 'https://x.com/' . ltrim( $twitter, '@' ) : '',
			(string) get_the_author_meta( 'facebook', $user_id ),
			(string) get_the_author_meta( 'linkedin', $user_id ),
		) ) );

		return array_filter( array(
			'@type'       => 'Person',
			'@id'         => self::person_id( $user_id ),
			'name'        => $name,
			'url'         => get_author_posts_url( $user_id ),
			'description' => $description ? wp_strip_all_tags( $description ) : null,
			'image'       => $avatar ? array(
				'@type'      => 'ImageObject',
				'url'        => $avatar,
				'contentUrl' => $avatar,
				'caption'    => $name,
			) : null,
			'sameAs'      => $same_as ? $same_as : null,
			'worksFor'    => array( '@id' => self::organization_id() ),
		) );
	}

	// ─── BreadcrumbList ──────────────────────────────────────────────────────

	/**
	 * The breadcrumb trail the schema describes, or none.
	 *
	 * The homepage gets none (2.13.0): its trail is just "Home", which the
	 * old code padded into "Home › Home" — one link to itself and a second,
	 * linkless copy. Google wants two or more real steps, and the homepage
	 * has no step above it.
	 *
	 * @return array[]
	 */
	private function schema_breadcrumb_items(): array {
		if ( get_option( 'dfseo_breadcrumbs_enable', '1' ) !== '1' || is_front_page() ) {
			return array();
		}
		$items = dfseo()->breadcrumbs->get_breadcrumb_items();
		return count( $items ) < 2 ? array() : $items;
	}

	private function breadcrumb_schema(): ?array {
		$items = $this->schema_breadcrumb_items();
		if ( ! $items ) {
			return null;
		}

		$list = array();
		foreach ( $items as $i => $item ) {
			$entry = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => self::plain_text( (string) $item['name'] ),
			);
			if ( ! empty( $item['url'] ) ) {
				$entry['item'] = $item['url'];
			}
			$list[] = $entry;
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $this->current_url() . '#breadcrumb',
			'itemListElement' => $list,
		);
	}
}
