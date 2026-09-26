<?php
/**
 * Robots.txt manager.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Robots {

	public function __construct() {
		add_filter( 'robots_txt', [ $this, 'filter_robots_txt' ], 20, 2 );
	}

	public function filter_robots_txt( string $output, bool $public ): string {
		if ( ! $public ) {
			return "User-agent: *\nDisallow: /\n";
		}
		$sitemap = 'Sitemap: ' . home_url( '/sitemap.xml' );

		$custom = (string) get_option( 'dfseo_robots_txt_custom', '' );
		if ( $custom ) {
			// A custom robots.txt replaces the default block wholesale, which
			// previously also threw away the Sitemap directive — so the moment
			// someone customised robots.txt, crawlers lost the pointer to the
			// sitemap. Re-add it unless they wrote their own.
			if ( false === stripos( $custom, 'sitemap:' ) ) {
				$custom = rtrim( $custom ) . "\n\n" . $sitemap . "\n";
			}
			return $custom;
		}
		// Modern default. Deliberately does NOT block /wp-includes/,
		// /wp-content/plugins/ or /wp-content/cache/ — Google renders pages
		// and needs the CSS/JS served from those paths; blocking them hurts
		// mobile-friendliness and page-experience evaluation.
		$default  = "User-agent: *\n";
		$default .= "Disallow: /wp-admin/\n";
		$default .= "Allow: /wp-admin/admin-ajax.php\n";
		$default .= "Disallow: /?s=\n";
		$default .= "Disallow: /search/\n\n";
		$default .= $sitemap . "\n";
		return $default . "\n" . $output;
	}
}
