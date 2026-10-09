<?php
/**
 * Breadcrumbs — generates semantic HTML breadcrumb trail + schema data.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Breadcrumbs {

	/** Memoised trail for this request. */
	private ?array $items_cache = null;

	public function __construct() {
		// Shortcode
		add_shortcode( 'dfseo_breadcrumbs', [ $this, 'shortcode' ] );

		// Block-theme friendly: the same trail available as a block pattern
		// target via a plain filter hook, so a theme can drop it in a template.
		add_action( 'dfseo_breadcrumbs', [ $this, 'render' ] );
	}

	/** Shortcode handler. */
	public function shortcode( $atts = [] ): string {
		return $this->render_html( is_array( $atts ) ? $atts : [] );
	}

	/** Echo the trail. */
	public function render( array $args = [] ): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value escaped in render_html().
		echo $this->render_html( $args );
	}

	/**
	 * Render breadcrumb HTML.
	 *
	 * @param array $args Optional. 'separator', 'home_label', 'class'.
	 */
	public function render_html( array $args = [] ): string {
		if ( get_option( 'dfseo_breadcrumbs_enable', '1' ) !== '1' ) return '';
		$items = $this->get_breadcrumb_items();
		if ( count( $items ) < 2 ) return '';

		$sep   = esc_html( (string) ( $args['separator'] ?? get_option( 'dfseo_breadcrumbs_separator', '›' ) ) );
		$class = sanitize_html_class( (string) ( $args['class'] ?? '' ) );
		$total = count( $items );

		$html  = '<nav class="dfseo-breadcrumbs' . ( $class ? ' ' . $class : '' ) . '" aria-label="' . esc_attr__( 'Breadcrumbs', 'dadsfam-seo' ) . '">';
		$html .= '<ol itemscope itemtype="https://schema.org/BreadcrumbList">';

		foreach ( $items as $i => $item ) {
			$is_last = ( $i === $total - 1 );
			$html   .= sprintf(
				'<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">%s<meta itemprop="position" content="%d"/>',
				$is_last || empty( $item['url'] )
					? '<span itemprop="name"' . ( $is_last ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['name'] ) . '</span>'
					: '<a href="' . esc_url( $item['url'] ) . '" itemprop="item"><span itemprop="name">' . esc_html( $item['name'] ) . '</span></a>',
				$i + 1
			);
			$html .= '</li>';
			if ( ! $is_last ) $html .= ' <span class="dfseo-bc-sep" aria-hidden="true">' . $sep . '</span> ';
		}
		$html .= '</ol></nav>';
		return $html;
	}

	/**
	 * Get array of breadcrumb items [name, url].
	 *
	 * @return array<int, array{name:string, url:string}>
	 */
	public function get_breadcrumb_items(): array {
		if ( null !== $this->items_cache ) {
			return $this->items_cache;
		}

		$items    = [];
		$home_lbl = (string) get_option( 'dfseo_breadcrumbs_home_label', __( 'Home', 'dadsfam-seo' ) );
		$items[]  = [ 'name' => $home_lbl, 'url' => home_url( '/' ) ];

		// A separate posts page belongs above every blog post and above the
		// blog archive itself.
		$posts_page_id = (int) get_option( 'page_for_posts' );

		// The homepage is the top of the trail, so its trail is just "Home".
		// A static front page used to fall into the page branch below and get
		// its own title added after it: "Home › Home" (2.13.0).
		if ( is_front_page() ) {
			$this->items_cache = $items;
			return $items;
		}

		if ( is_singular() ) {
			$post = get_post();
			if ( ! $post ) {
				$this->items_cache = $items;
				return $items;
			}

			if ( 'post' === $post->post_type ) {
				if ( $posts_page_id && (int) get_option( 'page_on_front' ) !== $posts_page_id ) {
					$items[] = [ 'name' => get_the_title( $posts_page_id ), 'url' => (string) get_permalink( $posts_page_id ) ];
				}
				$items = array_merge( $items, $this->term_trail( $post->ID, 'category' ) );

			} elseif ( 'page' === $post->post_type ) {
				if ( $post->post_parent ) {
					$parents = array_reverse( get_post_ancestors( $post->ID ) );
					foreach ( $parents as $parent_id ) {
						$items[] = [ 'name' => get_the_title( $parent_id ), 'url' => (string) get_permalink( $parent_id ) ];
					}
				}

			} else {
				// Custom post types: the archive that lists them, then the
				// primary taxonomy trail. On WooCommerce this is what finally
				// puts "Shop › Category › Product" in the trail instead of the
				// bare "Home › Product" v2.3.x produced.
				$archive = $this->post_type_archive_crumb( $post->post_type );
				if ( $archive ) {
					$items[] = $archive;
				}
				$taxonomy = $this->primary_taxonomy_for( $post->post_type );
				if ( $taxonomy ) {
					$items = array_merge( $items, $this->term_trail( $post->ID, $taxonomy ) );
				}
				// Hierarchical CPTs still respect their parent chain.
				if ( $post->post_parent && is_post_type_hierarchical( $post->post_type ) ) {
					$parents = array_reverse( get_post_ancestors( $post->ID ) );
					foreach ( $parents as $parent_id ) {
						$items[] = [ 'name' => get_the_title( $parent_id ), 'url' => (string) get_permalink( $parent_id ) ];
					}
				}
			}

			$items[] = [ 'name' => get_the_title( $post->ID ), 'url' => '' ];

		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				// The post type archive a product/CPT taxonomy hangs off.
				$tax_obj = get_taxonomy( $term->taxonomy );
				if ( $tax_obj && ! empty( $tax_obj->object_type ) ) {
					$archive = $this->post_type_archive_crumb( (string) $tax_obj->object_type[0] );
					if ( $archive ) {
						$items[] = $archive;
					}
				}

				foreach ( array_reverse( (array) get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
					$ancestor = get_term( $ancestor_id, $term->taxonomy );
					if ( $ancestor instanceof WP_Term ) {
						$items[] = [ 'name' => $ancestor->name, 'url' => $this->term_url( $ancestor ) ];
					}
				}
				$items[] = [ 'name' => $term->name, 'url' => '' ];
			}

		} elseif ( is_post_type_archive() ) {
			$obj = get_queried_object();
			$items[] = [
				'name' => $obj instanceof WP_Post_Type ? $obj->labels->name : wp_strip_all_tags( (string) post_type_archive_title( '', false ) ),
				'url'  => '',
			];

		} elseif ( is_author() ) {
			$user = get_queried_object();
			if ( $user instanceof WP_User ) {
				$items[] = [ 'name' => $user->display_name, 'url' => '' ];
			}

		} elseif ( is_search() ) {
			$items[] = [
				/* translators: %s: search term */
				'name' => sprintf( __( 'Search: %s', 'dadsfam-seo' ), get_search_query() ),
				'url'  => '',
			];

		} elseif ( is_404() ) {
			$items[] = [ 'name' => __( '404 – Page Not Found', 'dadsfam-seo' ), 'url' => '' ];

		} elseif ( is_home() && ! is_front_page() ) {
			$items[] = [
				'name' => $posts_page_id ? get_the_title( $posts_page_id ) : __( 'Blog', 'dadsfam-seo' ),
				'url'  => '',
			];

		} elseif ( is_archive() ) {
			$items[] = [ 'name' => (string) get_the_archive_title(), 'url' => '' ];
		}

		// Guarantee every breadcrumb name is plain text. No term name, post
		// title, or core archive-title <span> (WP 5.5+) can leak into the
		// visible trail (esc_html'd on render) or the BreadcrumbList schema.
		foreach ( $items as &$item ) {
			$item['name'] = wp_strip_all_tags( (string) $item['name'] );
			$item['url']  = (string) ( $item['url'] ?? '' );
		}
		unset( $item );

		// Drop anything that ended up nameless rather than rendering a gap.
		$items = array_values( array_filter( $items, static fn( $i ) => '' !== trim( (string) $i['name'] ) ) );

		/**
		 * Filters the breadcrumb trail.
		 *
		 * @param array $items Each item: [ 'name' => string, 'url' => string ].
		 */
		$this->items_cache = (array) apply_filters( 'dfseo_breadcrumb_items', $items );
		return $this->items_cache;
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	/**
	 * The deepest term of a taxonomy for a post, plus its ancestors.
	 *
	 * Picks the term with the longest ancestor chain rather than simply the
	 * first one returned, so a product filed under both "Gear" and
	 * "Gear › Holsters › Kydex" produces the specific trail a shopper expects.
	 *
	 * @return array<int, array{name:string, url:string}>
	 */
	private function term_trail( int $post_id, string $taxonomy ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return [];
		}
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return [];
		}

		$best       = null;
		$best_depth = -1;
		foreach ( $terms as $term ) {
			if ( ! $term instanceof WP_Term ) continue;
			$depth = count( (array) get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) );
			if ( $depth > $best_depth ) {
				$best       = $term;
				$best_depth = $depth;
			}
		}
		if ( ! $best ) {
			return [];
		}

		$trail = [];
		foreach ( array_reverse( (array) get_ancestors( $best->term_id, $taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, $taxonomy );
			if ( $ancestor instanceof WP_Term ) {
				$trail[] = [ 'name' => $ancestor->name, 'url' => $this->term_url( $ancestor ) ];
			}
		}
		$trail[] = [ 'name' => $best->name, 'url' => $this->term_url( $best ) ];

		return $trail;
	}

	/**
	 * Term permalink, or '' when WordPress can't build one.
	 *
	 * get_term_link() returns a WP_Error for a term whose taxonomy has been
	 * unregistered — a stringified WP_Error object was previously handed
	 * straight to esc_url(), producing an href of "Array" in the trail.
	 */
	private function term_url( WP_Term $term ): string {
		$link = get_term_link( $term );
		return ( $link && ! is_wp_error( $link ) ) ? (string) $link : '';
	}

	/**
	 * Crumb pointing at a post type's archive, or null when it has none.
	 *
	 * WooCommerce is special-cased because /shop/ is a real page whose title
	 * the store owner controls; using the post type label would say "Products"
	 * when the menu everywhere else says "Shop".
	 */
	private function post_type_archive_crumb( string $post_type ): ?array {
		if ( 'product' === $post_type && function_exists( 'wc_get_page_id' ) ) {
			$shop_id = (int) wc_get_page_id( 'shop' );
			if ( $shop_id > 0 && 'publish' === get_post_status( $shop_id ) ) {
				return [ 'name' => get_the_title( $shop_id ), 'url' => (string) get_permalink( $shop_id ) ];
			}
		}

		$obj = get_post_type_object( $post_type );
		if ( ! $obj || empty( $obj->has_archive ) ) {
			return null;
		}
		$link = get_post_type_archive_link( $post_type );
		if ( ! $link ) {
			return null;
		}
		return [ 'name' => (string) $obj->labels->name, 'url' => (string) $link ];
	}

	/**
	 * The taxonomy that best describes a post type in a breadcrumb trail.
	 *
	 * @param string $post_type Post type slug.
	 */
	private function primary_taxonomy_for( string $post_type ): string {
		$preferred = 'product' === $post_type ? 'product_cat' : '';

		if ( '' === $preferred ) {
			foreach ( get_object_taxonomies( $post_type, 'objects' ) as $tax ) {
				if ( $tax->hierarchical && $tax->public ) {
					$preferred = $tax->name;
					break;
				}
			}
		}

		/**
		 * Filters the taxonomy used to build a CPT's breadcrumb trail.
		 *
		 * @param string $taxonomy  Taxonomy slug, or '' for none.
		 * @param string $post_type The post type being rendered.
		 */
		$preferred = (string) apply_filters( 'dfseo_breadcrumb_taxonomy', $preferred, $post_type );

		return taxonomy_exists( $preferred ) ? $preferred : '';
	}
}

// ─── Template tag ───────────────────────────────────────────────────────────

if ( ! function_exists( 'dfseo_breadcrumbs' ) ) {
	/**
	 * Output (or return) the breadcrumb trail from a theme template.
	 *
	 * The class has advertised "template function support" since v1.0 without
	 * ever defining one, so themes had no way to place the trail except by
	 * running the shortcode through do_shortcode().
	 *
	 * @param bool  $echo Whether to print. Pass false to get the markup back.
	 * @param array $args Optional. 'separator', 'home_label', 'class'.
	 */
	function dfseo_breadcrumbs( bool $echo = true, array $args = [] ) {
		if ( ! function_exists( 'dfseo' ) ) {
			return $echo ? null : '';
		}
		$html = dfseo()->breadcrumbs->render_html( $args );
		if ( ! $echo ) {
			return $html;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render_html().
		echo $html;
		return null;
	}
}
