<?php
/**
 * Open Graph & Twitter Card meta tags.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Opengraph {

	/**
	 * Memoised image lookup.
	 *
	 * get_og_image() was called twice per page — once building the OG tags,
	 * once building the Twitter tags — and each call could run a content
	 * regex over the whole post body plus two attachment queries. Resolved
	 * once now. `false` means "not looked up yet"; `null` means "looked up,
	 * there isn't one".
	 */
	private $image_cache = false;

	public function __construct() {
		add_action( 'wp_head', [ $this, 'output_og_tags' ], 3 );
		// Jetpack prints its own Open Graph and Twitter tags unless told not
		// to; with ours on, pages got two sets and shares showed the wrong
		// title or picture (2.15.0).
		add_filter( 'jetpack_enable_open_graph', array( __CLASS__, 'jetpack_open_graph' ), 99 );
	}

	/**
	 * Let Jetpack print social tags only while DadsFam SEO's are off.
	 *
	 * @param bool $enabled Jetpack's own choice.
	 * @return bool
	 */
	public static function jetpack_open_graph( $enabled ) {
		$ours = '1' === (string) get_option( 'dfseo_og_enable', '1' ) || '1' === (string) get_option( 'dfseo_twitter_enable', '1' );
		return $ours ? false : $enabled;
	}

	public function output_og_tags(): void {
		$og      = get_option( 'dfseo_og_enable', '1' ) === '1';
		$twitter = get_option( 'dfseo_twitter_enable', '1' ) === '1';

		if ( ! $og && ! $twitter ) {
			return;
		}

		$repeated = [];
		$tags     = [];

		if ( $og ) {
			$tags = $this->get_og_tags( $repeated );
		}
		if ( $twitter ) {
			$tags = array_merge( $tags, $this->get_twitter_tags() );
		}

		/**
		 * Filters the full social tag map before output.
		 *
		 * @param array $tags Property/name => content.
		 */
		$tags = (array) apply_filters( 'dfseo_social_meta_tags', $tags );

		foreach ( $tags as $name => $content ) {
			if ( '' === (string) $content ) continue;
			$attr = strpos( $name, 'twitter:' ) === 0 ? 'name' : 'property';
			printf(
				'<meta %s="%s" content="%s" />' . "\n",
				esc_attr( $attr ),
				esc_attr( $name ),
				esc_attr( $content )
			);
		}

		// Properties that legitimately repeat (article:tag, product categories)
		// can't live in an associative array, so they're emitted afterwards —
		// in v2.3.x they were echoed mid-build and landed ABOVE og:type in the
		// <head>, which read as a broken block to anyone viewing source.
		foreach ( $repeated as $property => $values ) {
			foreach ( (array) $values as $value ) {
				if ( '' === (string) $value ) continue;
				printf(
					'<meta property="%s" content="%s" />' . "\n",
					esc_attr( $property ),
					esc_attr( $value )
				);
			}
		}
	}

	// ─── OG ─────────────────────────────────────────────────────────────────

	/**
	 * @param array $repeated Filled with properties that may repeat.
	 */
	private function get_og_tags( array &$repeated ): array {
		$meta   = dfseo()->meta;
		$title  = $meta->get_page_title();
		$desc   = $meta->get_meta_description();
		$url    = $meta->get_canonical_url() ?: ( is_singular() ? (string) get_permalink() : home_url( '/' ) );
		$image  = $this->get_og_image();
		$type   = $this->get_og_type();
		$site   = get_bloginfo( 'name' );
		$locale = str_replace( '-', '_', get_locale() );

		$tags = [
			'og:type'        => $type,
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:site_name'   => $site,
			'og:locale'      => $locale,
		];

		if ( $image ) {
			$tags['og:image'] = $image['url'];
			// Facebook still reads og:image:secure_url on mixed-content pages,
			// and it costs nothing to state it when the URL is already HTTPS.
			if ( 0 === strpos( $image['url'], 'https://' ) ) {
				$tags['og:image:secure_url'] = $image['url'];
			}
			if ( $image['width'] )  $tags['og:image:width']  = (string) $image['width'];
			if ( $image['height'] ) $tags['og:image:height'] = (string) $image['height'];
			if ( $image['alt'] )    $tags['og:image:alt']    = $image['alt'];
			// Never guess. This used to fall back to 'image/jpeg' whenever the
			// mime was unknown — which is every image scraped from content or
			// set as the default OG image — so PNGs and WebPs were all
			// announced as JPEGs. og:image:type is optional, so omitting it is
			// strictly better than declaring it wrong.
			if ( $image['mime'] ) $tags['og:image:type'] = $image['mime'];
		}

		// Article-specific
		if ( 'article' === $type && is_singular() ) {
			$post = get_post();
			if ( $post ) {
				$tags['article:published_time'] = DFSEO_Core::post_date( $post, 'date' );
				$tags['article:modified_time']  = DFSEO_Core::post_date( $post, 'modified' );
				if ( (int) $post->post_author > 0 && get_userdata( (int) $post->post_author ) ) {
					// A post with no author (imported, or its user deleted) would
					// point at "/author/", a page that does not exist (2.17.0).
					$tags['article:author'] = get_author_posts_url( (int) $post->post_author );
				}

				$cats = wp_get_post_categories( $post->ID, [ 'fields' => 'names' ] );
				if ( is_array( $cats ) && $cats ) $tags['article:section'] = $cats[0];

				$post_tags = wp_get_post_tags( $post->ID, [ 'fields' => 'names' ] );
				if ( is_array( $post_tags ) && $post_tags ) {
					$repeated['article:tag'] = $post_tags;
				}
			}

			// article:publisher — the site's Facebook page (helps FB attribute shares)
			$fb_page                                   = (string) get_option( 'dfseo_social_facebook', '' );
			if ( $fb_page ) $tags['article:publisher'] = $fb_page;
		}

		// Author archives declare a profile — first/last name are the two
		// properties the og:profile type actually defines.
		if ( 'profile' === $type ) {
			$author = get_queried_object();
			if ( $author instanceof WP_User ) {
				if ( $author->first_name ) $tags['profile:first_name'] = $author->first_name;
				if ( $author->last_name )  $tags['profile:last_name']  = $author->last_name;
				$tags['profile:username']                              = $author->user_nicename;
			}
		}

		// WooCommerce products — price, currency and availability, which is
		// what Facebook/Pinterest shopping surfaces read. Previously the plugin
		// declared og:type=product and then said nothing about the product.
		if ( 'product' === $type ) {
			$tags = array_merge( $tags, $this->get_product_tags( $repeated ) );
		}

		// Facebook App ID
		$fb_app                           = (string) get_option( 'dfseo_social_fb_app_id', '' );
		if ( $fb_app ) $tags['fb:app_id'] = $fb_app;

		return $tags;
	}

	/**
	 * OG product properties for a WooCommerce product page.
	 *
	 * @param array $repeated Filled with product:category values.
	 */
	private function get_product_tags( array &$repeated ): array {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return [];
		}
		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) {
			return [];
		}

		$tags = [];

		$price = $product->get_price();
		if ( '' !== (string) $price ) {
			$tags['product:price:amount']   = (string) wc_format_decimal( $price, wc_get_price_decimals() );
			$tags['product:price:currency'] = get_woocommerce_currency();
			// og:price:* is the older spelling; Pinterest and several
			// aggregators still read it, and duplicating costs two lines.
			$tags['og:price:amount']   = $tags['product:price:amount'];
			$tags['og:price:currency'] = $tags['product:price:currency'];
		}

		if ( $product->is_on_backorder() ) {
			$availability = 'backorder';
		} elseif ( $product->is_in_stock() ) {
			$availability = 'instock';
		} else {
			$availability = 'outofstock';
		}
		$tags['product:availability'] = $availability;
		$tags['og:availability']      = $availability;

		$sku = (string) $product->get_sku();
		if ( '' !== $sku ) {
			$tags['product:retailer_item_id'] = $sku;
		}

		$cats = wp_get_post_terms( $product->get_id(), 'product_cat', [ 'fields' => 'names' ] );
		if ( is_array( $cats ) && $cats ) {
			$repeated['product:category'] = $cats;
		}

		return $tags;
	}

	private function get_og_type(): string {
		$type = 'website';

		if ( is_singular( 'product' ) ) {
			$type = 'product'; // WooCommerce
		} elseif ( is_author() ) {
			$type = 'profile';
		} elseif ( is_singular() ) {
			$post = get_post();
			// Any dated, authored content behaves like an article for
			// scrapers — not just the built-in 'post' type. Pages stay
			// 'website' because they're rarely time-anchored.
			$article_types = (array) apply_filters( 'dfseo_og_article_post_types', [ 'post' ], $post );
			if ( $post && in_array( $post->post_type, $article_types, true ) ) {
				$type = 'article';
			}
		}

		/**
		 * Filters the og:type for the current request.
		 *
		 * @param string $type The resolved og:type.
		 */
		return (string) apply_filters( 'dfseo_og_type', $type );
	}

	private function get_og_image(): ?array {
		if ( false !== $this->image_cache ) {
			return $this->image_cache;
		}
		$this->image_cache = $this->resolve_og_image();
		return $this->image_cache;
	}

	private function resolve_og_image(): ?array {
		if ( is_singular() ) {
			$post = get_post();
			if ( $post ) {
				// 1. Custom OG image from meta box
				$custom_id = (int) get_post_meta( $post->ID, '_dfseo_og_image_id', true );
				if ( $custom_id ) {
					$data = $this->image_data( $custom_id );
					if ( $data['url'] ) return $data;
				}
				// 2. Featured image
				$thumb_id = (int) get_post_thumbnail_id( $post->ID );
				if ( $thumb_id ) {
					$data = $this->image_data( $thumb_id );
					if ( $data['url'] ) return $data;
				}
				// 3. First content image — never from behind a password.
				$scraped = '' === (string) $post->post_password ? $this->first_content_image( (string) $post->post_content ) : null;
				if ( $scraped ) return $scraped;
			}
		}

		// Term archives can now carry their own social image from the term
		// SEO editor — a category banner is usually a far better share card
		// than the site logo.
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$term_image = (int) get_term_meta( $term->term_id, '_dfseo_og_image_id', true );
				// WooCommerce category thumbnails are the obvious fallback.
				if ( ! $term_image ) {
					$term_image = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
				}
				if ( $term_image ) {
					$data = $this->image_data( $term_image );
					if ( $data['url'] ) return $data;
				}
			}
		}

		// 4. Default OG image
		$default_url = (string) get_option( 'dfseo_og_default_image', '' );
		if ( $default_url ) {
			$default_id = attachment_url_to_postid( $default_url );
			if ( $default_id ) {
				$data = $this->image_data( $default_id );
				if ( $data['url'] ) return $data;
			}
			return [
				'url'    => $default_url,
				'width'  => null,
				'height' => null,
				'alt'    => '',
				'mime'   => $this->mime_from_url( $default_url ),
			];
		}

		// 5. Site logo. Better than shipping no image at all — a link with no
		// preview picture gets markedly less engagement, and a branded card is
		// a reasonable default for pages that genuinely have no imagery.
		$logo_url = (string) get_option( 'dfseo_schema_org_logo', '' );
		if ( '' === $logo_url && function_exists( 'get_theme_mod' ) ) {
			$custom_logo_id = (int) get_theme_mod( 'custom_logo' );
			if ( $custom_logo_id ) {
				$data = $this->image_data( $custom_logo_id );
				if ( $data['url'] ) return $data;
			}
		}
		if ( $logo_url ) {
			$logo_id = attachment_url_to_postid( $logo_url );
			if ( $logo_id ) {
				$data = $this->image_data( $logo_id );
				if ( $data['url'] ) return $data;
			}
			return [
				'url'    => $logo_url,
				'width'  => null,
				'height' => null,
				'alt'    => get_bloginfo( 'name' ),
				'mime'   => $this->mime_from_url( $logo_url ),
			];
		}

		return null;
	}

	/**
	 * First usable image in post content.
	 *
	 * Improvements over the v2.3.x one-line regex:
	 *  - relative and protocol-relative src values are made absolute, so
	 *    Facebook stops rejecting them outright;
	 *  - the URL is mapped back to its attachment where possible, which
	 *    recovers real width/height/alt instead of shipping an image with no
	 *    dimensions (scrapers routinely skip those);
	 *  - lazy-loading placeholders (data: URIs) are ignored rather than being
	 *    handed over as the share image.
	 */
	private function first_content_image( string $content ): ?array {
		if ( '' === $content || false === stripos( $content, '<img' ) ) {
			return null;
		}

		if ( ! preg_match_all( '/<img[^>]+>/i', $content, $imgs ) ) {
			return null;
		}

		foreach ( $imgs[0] as $img ) {
			if ( ! preg_match( '/\ssrc=["\']([^"\']+)["\']/i', $img, $m ) ) {
				continue;
			}
			$src = trim( $m[1] );
			if ( '' === $src || 0 === stripos( $src, 'data:' ) ) {
				continue;
			}

			// Protocol-relative and root-relative sources.
			if ( 0 === strpos( $src, '//' ) ) {
				$src = ( is_ssl() ? 'https:' : 'http:' ) . $src;
			} elseif ( 0 === strpos( $src, '/' ) ) {
				$src = home_url( $src );
			} elseif ( ! preg_match( '#^https?://#i', $src ) ) {
				continue;
			}

			// Recover real metadata when this is one of our own attachments.
			$attachment_id = attachment_url_to_postid( $src );
			if ( $attachment_id ) {
				$data = $this->image_data( $attachment_id );
				if ( $data['url'] ) {
					return $data;
				}
			}

			$alt = '';
			if ( preg_match( '/\salt=["\']([^"\']*)["\']/i', $img, $am ) ) {
				$alt = trim( $am[1] );
			}

			return [
				'url'    => $src,
				'width'  => null,
				'height' => null,
				'alt'    => $alt,
				'mime'   => $this->mime_from_url( $src ),
			];
		}

		return null;
	}

	/**
	 * Best-effort mime type from a URL's file extension.
	 *
	 * Images that aren't attachments — one scraped out of post content, or the
	 * default OG image stored as a plain URL — have no attachment ID to ask,
	 * so the extension is all there is. Deliberately cheap: no HTTP request,
	 * since this runs on every page load.
	 *
	 * @return string A real image mime, or '' when it can't be determined.
	 */
	private function mime_from_url( string $url ): string {
		$path = (string) ( wp_parse_url( $url, PHP_URL_PATH ) ?: $url );
		$type = wp_check_filetype( $path );
		$mime = isset( $type['type'] ) ? (string) $type['type'] : '';
		return ( $mime && 0 === strpos( $mime, 'image/' ) ) ? $mime : '';
	}

	private function image_data( int $id ): array {
		// URL + dimensions from the SAME rendition — v1.x mixed the 'large'
		// URL with the full-size dimensions, giving scrapers wrong og:image
		// sizes. Prefer 'full' (Facebook/LinkedIn want ≥1200px wide).
		$src = wp_get_attachment_image_src( $id, 'full' );
		$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		// Same rule as mime_from_url(): report what it is, or say nothing. The
		// old 'image/jpeg' fallback fired whenever the attachment had gone
		// missing, which announced a mime for an image that wasn't there.
		$mime = (string) get_post_mime_type( $id );
		if ( 0 !== strpos( $mime, 'image/' ) ) {
			$mime = '';
		}
		return [
			'url'    => $src ? (string) $src[0] : '',
			'width'  => $src ? (int) $src[1] : null,
			'height' => $src ? (int) $src[2] : null,
			'alt'    => $alt,
			'mime'   => $mime,
		];
	}

	// ─── Twitter ──────────────────────────────────────────────────────────

	private function get_twitter_tags(): array {
		$card  = (string) get_option( 'dfseo_twitter_card_type', 'summary_large_image' );
		$site  = (string) get_option( 'dfseo_twitter_site', '' );
		$title = dfseo()->meta->get_page_title();
		$desc  = dfseo()->meta->get_meta_description();
		$image = $this->get_og_image();

		// A large-image card with no image renders as a bare text link on X —
		// worse than the small card it should have fallen back to. Declare
		// what we can actually deliver.
		if ( 'summary_large_image' === $card && ! $image ) {
			$card = 'summary';
		}

		$tags                                = [
			'twitter:card'        => $card,
			'twitter:title'       => $title,
			'twitter:description' => $desc,
		];
		if ( $site )  $tags['twitter:site']  = '@' . ltrim( $site, '@' );
		if ( $image ) $tags['twitter:image'] = $image['url'];
		if ( $image && $image['alt'] ) $tags['twitter:image:alt'] = $image['alt'];

		// Creator
		if ( is_singular() ) {
			$post = get_post();
			if ( $post ) {
				$creator                                 = (string) get_the_author_meta( 'twitter', (int) $post->post_author );
				if ( $creator ) $tags['twitter:creator'] = '@' . ltrim( $creator, '@' );
			}
		}

		return $tags;
	}
}
