<?php
/**
 * Image SEO — auto alt-text injection, title optimisation (premium).
 *
 * Free:    Injects focus keyword into missing alt attributes on the frontend.
 * Premium: Auto alt-text for media library images, bulk image audit.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Image_Seo {

	public function __construct() {
		// Frontend: inject alt attribute if missing and there's a focus keyword
		add_filter( 'the_content', [ $this, 'inject_alt_attributes' ], 20 );

		// On media upload: auto-set alt from filename if empty
		add_action( 'add_attachment', [ $this, 'auto_set_attachment_alt' ] );

		// Kill thin attachment pages. WordPress mints a near-empty page for
		// every uploaded file; they waste crawl budget and can outrank the
		// real content the image belongs to. Redirect them to the parent post
		// when there is one, else to the file itself.
		add_action( 'template_redirect', [ $this, 'redirect_attachment_pages' ], 1 );
	}

	/**
	 * 301 attachment pages away. Default on — this is the correct behaviour
	 * for virtually every site; the option exists for the rare gallery site
	 * that genuinely uses attachment pages.
	 */
	public function redirect_attachment_pages(): void {
		if ( ! is_attachment() ) return;
		if ( get_option( 'dfseo_redirect_attachments', '1' ) !== '1' ) return;

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) return;

		// Parent post is the best destination: it keeps the visitor (and any
		// link equity) on real content.
		$target = '';
		if ( $post->post_parent && 'publish' === get_post_status( $post->post_parent ) ) {
			$target = (string) get_permalink( $post->post_parent );
		}
		// Orphaned attachment → the file itself.
		if ( '' === $target ) {
			$target = (string) wp_get_attachment_url( $post->ID );
		}
		if ( '' === $target ) return;

		wp_safe_redirect( $target, 301 );
		exit;
	}

	/**
	 * Inject alt attributes into content images that are missing them.
	 * Uses the post's focus keyword as fallback alt text.
	 */
	public function inject_alt_attributes( string $content ): string {
		if ( empty( $content ) ) return $content;
		if ( ! is_singular() || is_admin() || is_feed() ) return $content;
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return $content;
		if ( false === stripos( $content, '<img' ) ) return $content;

		$post = get_post();
		if ( ! $post ) return $content;

		$kw = (string) get_post_meta( $post->ID, '_dfseo_focus_keyword', true );

		// One image on the page may carry the focus keyword as a last resort.
		// v2.3.x gave the SAME keyword to every image missing an alt, which is
		// textbook keyword stuffing and tells a screen-reader user that eight
		// different pictures are all the same thing. Everything else now falls
		// back to the image's own alt, title, caption or tidied filename.
		$keyword_used = false;

		$result = preg_replace_callback(
			'/<img([^>]*)>/i',
			function ( array $matches ) use ( $kw, &$keyword_used ): string {
				$attrs = $matches[1];

				// Already has a non-empty alt — leave it alone.
				if ( preg_match( '/\salt=["\'][^"\']+["\']/i', $attrs ) ) {
					return $matches[0];
				}

				$alt = $this->alt_for_img_tag( $attrs );

				if ( '' === $alt && $kw && ! $keyword_used ) {
					$alt          = $kw;
					$keyword_used = true;
				}
				if ( '' === $alt ) {
					return $matches[0];
				}

				if ( preg_match( '/\salt=["\']["\']/i', $attrs ) ) {
					$attrs = (string) preg_replace( '/\salt=["\']["\']/i', ' alt="' . esc_attr( $alt ) . '"', $attrs );
				} else {
					$attrs .= ' alt="' . esc_attr( $alt ) . '"';
				}
				return '<img' . $attrs . '>';
			},
			$content
		);

		return null === $result ? $content : $result;
	}

	/**
	 * Work out honest alt text for one <img> tag from what is already there.
	 *
	 * Order of preference: the attachment's own alt, then its title, then its
	 * caption, then a tidied filename. Returns '' when nothing describes it.
	 */
	private function alt_for_img_tag( string $attrs ): string {
		$attachment_id = 0;

		// WordPress stamps wp-image-123 onto editor-inserted images.
		if ( preg_match( '/wp-image-(\d+)/i', $attrs, $m ) ) {
			$attachment_id = (int) $m[1];
		}

		$src = '';
		if ( preg_match( '/\ssrc=["\']([^"\']+)["\']/i', $attrs, $sm ) ) {
			$src = trim( $sm[1] );
		}

		if ( ! $attachment_id && $src && 0 !== stripos( $src, 'data:' ) ) {
			$attachment_id = (int) attachment_url_to_postid( $src );
		}

		if ( $attachment_id ) {
			$alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
			if ( '' !== trim( $alt ) ) return $alt;

			$attachment = get_post( $attachment_id );
			if ( $attachment ) {
				if ( '' !== trim( (string) $attachment->post_title ) ) {
					return wp_strip_all_tags( $attachment->post_title );
				}
				if ( '' !== trim( (string) $attachment->post_excerpt ) ) {
					return wp_strip_all_tags( $attachment->post_excerpt );
				}
			}
		}

		if ( $src && 0 !== stripos( $src, 'data:' ) ) {
			$path = (string) ( wp_parse_url( $src, PHP_URL_PATH ) ? wp_parse_url( $src, PHP_URL_PATH ) : $src );
			return self::humanise_filename( (string) pathinfo( $path, PATHINFO_FILENAME ) );
		}

		return '';
	}

	/**
	 * Turn an upload filename into something a human would actually write.
	 *
	 * Strips the noise WordPress and cameras add — the -1024x768 size suffix,
	 * -scaled, -e1699999999 edit stamps, duplicate -1 counters, and bare
	 * camera serials like IMG_4821 or DSC00194 that describe nothing at all.
	 */
	public static function humanise_filename( string $name ): string {
		if ( '' === $name ) return '';

		$name = (string) preg_replace( '/-\d{3,4}x\d{3,4}$/', '', $name );   // -1024x768
		$name = (string) preg_replace( '/-scaled$/i', '', $name );            // -scaled
		$name = (string) preg_replace( '/-e\d{10,}$/i', '', $name );          // -e1699999999
		$name = (string) preg_replace( '/-\d{1,2}$/', '', $name );            // -1 duplicate counter
		$name = str_replace( [ '-', '_', '.', '+' ], ' ', $name );
		$name = (string) preg_replace( '/\s+/', ' ', $name );
		$name = trim( $name );

		// Pure camera/serial noise describes nothing — better to say nothing.
		if ( preg_match( '/^(img|dsc|dscn|pxl|photo|image|screenshot|untitled|final|copy)[\s\d]*$/i', $name ) ) {
			return '';
		}
		// A bare hash or number is equally useless.
		if ( preg_match( '/^[0-9a-f\s]{6,}$/i', $name ) && ! preg_match( '/[g-z]/i', $name ) ) {
			return '';
		}

		return ucwords( $name );
	}

	/**
	 * When a new image is uploaded, auto-populate alt text from filename.
	 */
	public function auto_set_attachment_alt( int $attachment_id ): void {
		if ( ! wp_attachment_is_image( $attachment_id ) ) return;
		$alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		if ( $alt ) return; // Already has alt
		$file    = (string) get_attached_file( $attachment_id );
		$name    = (string) pathinfo( $file, PATHINFO_FILENAME );
		$cleaned = self::humanise_filename( $name );

		// Fall back to the attachment title rather than storing "Img 4821" as
		// alt text — a meaningless alt is worse than none, because auditing
		// tools then report the image as described when it isn't.
		if ( '' === $cleaned ) {
			$attachment = get_post( $attachment_id );
			$cleaned    = $attachment ? wp_strip_all_tags( (string) $attachment->post_title ) : '';
			$cleaned    = self::humanise_filename( $cleaned ) ? $cleaned : '';
		}
		if ( '' === $cleaned ) return;

		update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $cleaned ) );
	}
}
