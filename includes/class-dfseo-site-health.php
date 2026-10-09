<?php
/**
 * WordPress Site Health integration.
 *
 * Adds SEO tests to Tools → Site Health, and a DadsFam SEO panel to the Site
 * Health → Info tab.
 *
 * The plugin already has a far more detailed Health screen of its own. This
 * exists because of where people look: when a site "goes quiet" in Google, the
 * first place most owners and every support agent checks is Site Health — and
 * the single most destructive SEO mistake in WordPress (Settings → Reading →
 * Discourage search engines) is invisible from there unless something puts it
 * there. A site can sit deindexed for months behind one ticked box.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Site_Health {

	public function __construct() {
		add_filter( 'site_status_tests',            [ $this, 'register_tests' ] );
		add_filter( 'debug_information',            [ $this, 'debug_panel' ] );
	}

	public function register_tests( array $tests ): array {
		$tests['direct']['dfseo_search_visibility'] = [
			'label' => __( 'Search engine visibility', 'dadsfam-seo' ),
			'test'  => [ $this, 'test_search_visibility' ],
		];
		$tests['direct']['dfseo_homepage_meta'] = [
			'label' => __( 'Homepage SEO settings', 'dadsfam-seo' ),
			'test'  => [ $this, 'test_homepage_meta' ],
		];
		$tests['direct']['dfseo_robots_conflict'] = [
			'label' => __( 'robots.txt conflicts', 'dadsfam-seo' ),
			'test'  => [ $this, 'test_robots_conflict' ],
		];
		$tests['direct']['dfseo_permalinks'] = [
			'label' => __( 'Permalink structure', 'dadsfam-seo' ),
			'test'  => [ $this, 'test_permalinks' ],
		];
		$tests['direct']['dfseo_plugin_conflict'] = [
			'label' => __( 'Competing SEO plugins', 'dadsfam-seo' ),
			'test'  => [ $this, 'test_plugin_conflict' ],
		];

		return $tests;
	}

	/** Shared result skeleton. */
	private function result( string $label, string $status, string $colour, string $body, string $action = '', string $action_label = '' ): array {
		$out = [
			'label'       => $label,
			'status'      => $status,
			'badge'       => [
				'label' => __( 'SEO', 'dadsfam-seo' ),
				'color' => $colour,
			],
			'description' => '<p>' . $body . '</p>',
			'test'        => 'dfseo',
		];
		if ( $action ) {
			$out['actions'] = sprintf(
				'<p><a href="%s" class="button button-primary">%s</a></p>',
				esc_url( $action ),
				esc_html( $action_label )
			);
		}
		return $out;
	}

	// ─── Tests ───────────────────────────────────────────────────────────────

	/**
	 * The big one. `blog_public = 0` adds a site-wide noindex and there is no
	 * warning anywhere in core that this is switched on.
	 */
	public function test_search_visibility(): array {
		if ( '0' === (string) get_option( 'blog_public' ) ) {
			return $this->result(
				__( 'Your site is hidden from search engines', 'dadsfam-seo' ),
				'critical',
				'red',
				esc_html__( 'Settings → Reading has "Discourage search engines from indexing this site" ticked. Every page on this site is telling Google not to list it, and no amount of SEO work will show results while that box is ticked. This is normally left on by accident after building a site on a staging server.', 'dadsfam-seo' ),
				admin_url( 'options-reading.php' ),
				__( 'Fix this in Reading Settings', 'dadsfam-seo' )
			);
		}

		return $this->result(
			__( 'Your site is visible to search engines', 'dadsfam-seo' ),
			'good',
			'blue',
			esc_html__( 'Search engines are allowed to index this site. DadsFam SEO is generating titles, descriptions, structured data and an XML sitemap.', 'dadsfam-seo' )
		);
	}

	/** Homepage title/description are the highest-leverage two fields on a site. */
	public function test_homepage_meta(): array {
		// The title the homepage really sends; one that is only the site's
		// name counts as missing (2.13.0).
		$title = DFSEO_Meta::home_title_state()['is_site_name'] ? '' : 'set';
		$desc  = trim( (string) get_option( 'dfseo_home_description', '' ) );

		$front_id = (int) get_option( 'page_on_front' );
		if ( $front_id && '' === $desc ) {
			$desc = trim( (string) get_post_meta( $front_id, '_dfseo_meta_desc', true ) );
		}

		$missing = [];
		if ( '' === $title ) $missing[] = __( 'title', 'dadsfam-seo' );
		if ( '' === $desc )  $missing[] = __( 'description', 'dadsfam-seo' );

		if ( $missing ) {
			return $this->result(
				__( 'Your homepage is missing SEO details', 'dadsfam-seo' ),
				'recommended',
				'orange',
				sprintf(
					/* translators: %s: comma separated list of missing fields */
					esc_html__( 'Your homepage has no custom SEO %s. The homepage is usually the single most-linked page on a site, so it is worth writing these by hand rather than letting them be worked out automatically.', 'dadsfam-seo' ),
					esc_html( implode( ' ' . __( 'or', 'dadsfam-seo' ) . ' ', $missing ) )
				),
				admin_url( 'admin.php?page=dfseo-settings&tab=general' ),
				__( 'Write them now', 'dadsfam-seo' )
			);
		}

		return $this->result(
			__( 'Your homepage SEO is filled in', 'dadsfam-seo' ),
			'good',
			'blue',
			esc_html__( 'Your homepage has both a custom SEO title and a custom meta description.', 'dadsfam-seo' )
		);
	}

	/**
	 * A physical robots.txt on disk wins over WordPress entirely.
	 *
	 * When one exists, the `robots_txt` filter never runs — so every AI
	 * crawler rule and the sitemap line this plugin generates are silently
	 * discarded, with nothing anywhere to say so.
	 */
	public function test_robots_conflict(): array {
		$path = untrailingslashit( ABSPATH ) . '/robots.txt';

		if ( file_exists( $path ) ) {
			return $this->result(
				__( 'A robots.txt file is overriding DadsFam SEO', 'dadsfam-seo' ),
				'recommended',
				'orange',
				esc_html__( 'There is a real robots.txt file in your site root. When that file exists, WordPress stops generating robots.txt entirely — so your sitemap line and your AI crawler settings are never served. Either delete the file and let DadsFam SEO manage it, or copy your settings into the file by hand.', 'dadsfam-seo' ),
				admin_url( 'admin.php?page=dfseo-settings&tab=advanced' ),
				__( 'View robots.txt settings', 'dadsfam-seo' )
			);
		}

		return $this->result(
			__( 'robots.txt is managed by DadsFam SEO', 'dadsfam-seo' ),
			'good',
			'blue',
			esc_html__( 'No conflicting robots.txt file exists on disk, so your sitemap line and AI crawler rules are being served correctly.', 'dadsfam-seo' )
		);
	}

	/** Plain permalinks break the sitemap and llms.txt endpoints outright. */
	public function test_permalinks(): array {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return $this->result(
				__( 'Your permalinks are set to Plain', 'dadsfam-seo' ),
				'critical',
				'red',
				esc_html__( 'Your URLs look like ?p=123. Beyond being poor for SEO in their own right, plain permalinks stop /sitemap.xml and /llms.txt from working at all, because both rely on rewrite rules. Switching to Post name fixes both.', 'dadsfam-seo' ),
				admin_url( 'options-permalink.php' ),
				__( 'Change permalink settings', 'dadsfam-seo' )
			);
		}

		return $this->result(
			__( 'Your permalinks are search-friendly', 'dadsfam-seo' ),
			'good',
			'blue',
			esc_html__( 'Your URLs use a readable permalink structure, so the sitemap and llms.txt endpoints work as expected.', 'dadsfam-seo' )
		);
	}

	/**
	 * Two SEO plugins running at once is the most common cause of duplicate
	 * titles, duplicate canonicals and conflicting structured data.
	 */
	public function test_plugin_conflict(): array {
		$rivals = [
			'wordpress-seo/wp-seo.php'                   => 'Yoast SEO',
			'wordpress-seo-premium/wp-seo-premium.php'   => 'Yoast SEO Premium',
			'seo-by-rank-math/rank-math.php'             => 'Rank Math',
			'all-in-one-seo-pack/all_in_one_seo_pack.php'=> 'All in One SEO',
			'wp-seopress/seopress.php'                   => 'SEOPress',
			'autodescription/autodescription.php'        => 'The SEO Framework',
			'squirrly-seo/squirrly.php'                  => 'Squirrly SEO',
			'slim-seo/slim-seo.php'                      => 'Slim SEO',
		];

		$active = [];
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( $rivals as $file => $name ) {
			if ( is_plugin_active( $file ) ) {
				$active[] = $name;
			}
		}

		if ( $active ) {
			return $this->result(
				__( 'Another SEO plugin is active alongside DadsFam SEO', 'dadsfam-seo' ),
				'critical',
				'red',
				sprintf(
					/* translators: %s: list of plugin names */
					esc_html__( '%s is running at the same time as DadsFam SEO. Two SEO plugins will both write titles, canonicals and structured data into the same page, which gives search engines two different answers about the same URL. Pick one and deactivate the other — DadsFam SEO Pro can import your existing settings first so nothing is lost.', 'dadsfam-seo' ),
					esc_html( implode( ', ', $active ) )
				),
				admin_url( 'plugins.php' ),
				__( 'Review active plugins', 'dadsfam-seo' )
			);
		}

		return $this->result(
			__( 'No competing SEO plugins detected', 'dadsfam-seo' ),
			'good',
			'blue',
			esc_html__( 'DadsFam SEO is the only SEO plugin active, so nothing is competing to write the same tags.', 'dadsfam-seo' )
		);
	}

	// ─── Debug info panel ────────────────────────────────────────────────────

	/**
	 * Everything a support request needs, in one copyable block.
	 */
	public function debug_panel( array $info ): array {
		$sitemap_types = (array) get_option( 'dfseo_sitemap_post_types', [] );
		$ai_mode       = (string) get_option( 'dfseo_geo_ai_mode', 'default' );

		$info['dfseo'] = [
			'label'       => __( 'DadsFam SEO', 'dadsfam-seo' ),
			'description' => __( 'Configuration DadsFam SEO is running with. Handy to paste into a support request.', 'dadsfam-seo' ),
			'fields'      => [
				'version'        => [ 'label' => __( 'Version', 'dadsfam-seo' ),            'value' => DFSEO_VERSION ],
				'pro'            => [ 'label' => __( 'Pro add-on', 'dadsfam-seo' ),         'value' => defined( 'DFSEO_PRO_VERSION' ) ? DFSEO_PRO_VERSION : __( 'Not installed', 'dadsfam-seo' ) ],
				'licensed'       => [ 'label' => __( 'Premium active', 'dadsfam-seo' ),     'value' => dfseo_is_premium() ? __( 'Yes', 'dadsfam-seo' ) : __( 'No', 'dadsfam-seo' ) ],
				'blog_public'    => [ 'label' => __( 'Search engines allowed', 'dadsfam-seo' ), 'value' => '0' === (string) get_option( 'blog_public' ) ? __( 'NO — site is hidden', 'dadsfam-seo' ) : __( 'Yes', 'dadsfam-seo' ) ],
				'permalinks'     => [ 'label' => __( 'Permalink structure', 'dadsfam-seo' ), 'value' => get_option( 'permalink_structure' ) ?: __( 'Plain', 'dadsfam-seo' ) ],
				'robots_file'    => [ 'label' => __( 'Physical robots.txt', 'dadsfam-seo' ), 'value' => file_exists( untrailingslashit( ABSPATH ) . '/robots.txt' ) ? __( 'Present — overrides plugin', 'dadsfam-seo' ) : __( 'None', 'dadsfam-seo' ) ],
				'sitemap_url'    => [ 'label' => __( 'Sitemap', 'dadsfam-seo' ),            'value' => home_url( '/sitemap.xml' ) ],
				'sitemap_types'  => [ 'label' => __( 'Sitemap post types', 'dadsfam-seo' ), 'value' => $sitemap_types ? implode( ', ', $sitemap_types ) : __( 'None', 'dadsfam-seo' ) ],
				'schema'         => [ 'label' => __( 'Structured data', 'dadsfam-seo' ),    'value' => get_option( 'dfseo_schema_enable', '1' ) === '1' ? __( 'On', 'dadsfam-seo' ) : __( 'Off', 'dadsfam-seo' ) ],
				'og'             => [ 'label' => __( 'Open Graph', 'dadsfam-seo' ),         'value' => get_option( 'dfseo_og_enable', '1' ) === '1' ? __( 'On', 'dadsfam-seo' ) : __( 'Off', 'dadsfam-seo' ) ],
				'breadcrumbs'    => [ 'label' => __( 'Breadcrumbs', 'dadsfam-seo' ),        'value' => get_option( 'dfseo_breadcrumbs_enable', '1' ) === '1' ? __( 'On', 'dadsfam-seo' ) : __( 'Off', 'dadsfam-seo' ) ],
				'llms'           => [ 'label' => __( 'llms.txt', 'dadsfam-seo' ),           'value' => get_option( 'dfseo_geo_llms_enable', '1' ) === '1' ? home_url( '/llms.txt' ) : __( 'Off', 'dadsfam-seo' ) ],
				'ai_mode'        => [ 'label' => __( 'AI crawler policy', 'dadsfam-seo' ),  'value' => $ai_mode ],
				'woocommerce'    => [ 'label' => __( 'WooCommerce', 'dadsfam-seo' ),        'value' => class_exists( 'WooCommerce' ) ? __( 'Active', 'dadsfam-seo' ) : __( 'Not active', 'dadsfam-seo' ) ],
			],
		];

		return $info;
	}
}
