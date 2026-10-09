<?php
/**
 * Health Check — diagnose the setup, fix what can be fixed safely.
 *
 * The failure mode this exists to kill is silence: a setting that accepts
 * input and quietly outputs nothing, or output that looks fine in the editor
 * and is wrong in the served page. Every "silent" bug fixed in 2.2.1 was
 * invisible until somebody read the actual HTML, so that is what this does —
 * it fetches your real pages and reports what a search engine really sees,
 * rather than trusting what the database says ought to be there.
 *
 * Fix policy, deliberately conservative:
 *   - Auto-fix only what is deterministic and reversible (a wrong toggle, an
 *     empty image URL with an obvious source, invalid stored data).
 *   - Never auto-fix anything requiring judgement or knowledge we don't have:
 *     your focus keyword, what your title should say, your street address.
 *     A plugin that guesses those confidently is worse than one that asks.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Health {

	const STATUS_GOOD = 'good';
	const STATUS_WARN = 'warn';
	const STATUS_BAD  = 'bad';

	/** Cached live-fetch results, keyed by URL, for the life of the request. */
	private array $fetched = array();

	public function __construct() {
		add_action( 'wp_ajax_dfseo_health_run', array( $this, 'ajax_run' ) );
		add_action( 'wp_ajax_dfseo_health_fix', array( $this, 'ajax_fix' ) );
	}

	// ─── AJAX ───────────────────────────────────────────────────────────────

	public function ajax_run(): void {
		check_ajax_referer( 'dfseo_health', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dadsfam-seo' ) ) );
		}
		$report = $this->run();
		$this->remember( $report );
		wp_send_json_success( $report );
	}

	/**
	 * Keep the latest report so the Health Check and Dashboard can show it
	 * straight away next time (2.11.0). Not autoloaded: only these screens read it.
	 *
	 * @param array $report Report from run().
	 */
	private function remember( array $report ): void {
		update_option(
			'dfseo_health_last',
			array(
				'time' => time(),
				'data' => $report,
			),
			false
		);
	}

	public function ajax_fix(): void {
		check_ajax_referer( 'dfseo_health', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dadsfam-seo' ) ) );
		}

		$ids    = isset( $_POST['ids'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['ids'] ) ) : array();
		$checks = $this->checks();
		$done   = array();

		foreach ( $ids as $id ) {
			if ( empty( $checks[ $id ]['fix'] ) || ! is_callable( $checks[ $id ]['fix'] ) ) {
				continue;
			}
			// Only ever fix something that is currently broken. Guards against
			// a stale page re-applying a fix to an already-healthy setting.
			$state = $this->evaluate( $id, $checks[ $id ] );
			if ( self::STATUS_GOOD === $state['status'] ) {
				continue;
			}
			$result = call_user_func( $checks[ $id ]['fix'] );
			if ( $result ) {
				$done[ $id ] = is_string( $result ) ? $result : __( 'Fixed.', 'dadsfam-seo' );
			}
		}

		$report = $this->run();
		$this->remember( $report );
		wp_send_json_success( array(
			'fixed'   => $done,
			'results' => $report,
		) );
	}

	// ─── Runner ─────────────────────────────────────────────────────────────

	/**
	 * Evaluate every check and return a report.
	 *
	 * @return array{score:int, counts:array, checks:array}
	 */
	public function run(): array {
		$this->fetched = array();
		$out           = array();
		$counts        = array( self::STATUS_GOOD => 0, self::STATUS_WARN => 0, self::STATUS_BAD => 0 );

		foreach ( $this->checks() as $id => $check ) {
			$state = $this->evaluate( $id, $check );
			$counts[ $state['status'] ]++;

			$out[] = array(
				'id'          => $id,
				'label'       => $check['label'],
				'group'       => $check['group'],
				'status'      => $state['status'],
				'message'     => $state['message'],
				'why'         => $check['why'] ?? '',
				// A check is only offered as fixable when it is actually
				// broken AND a fix exists. No "Fix" button on healthy rows.
				'fixable'     => self::STATUS_GOOD !== $state['status'] && ! empty( $check['fix'] ),
				'fix_label'   => $check['fix_label'] ?? __( 'Fix this', 'dadsfam-seo' ),
				'manual'      => empty( $check['fix'] ) && self::STATUS_GOOD !== $state['status'],
				'action_url'  => $check['action_url'] ?? '',
				'action_text' => $check['action_text'] ?? '',
			);
		}

		$total = max( 1, count( $out ) );
		$score = (int) round( ( $counts[ self::STATUS_GOOD ] + ( $counts[ self::STATUS_WARN ] * 0.5 ) ) / $total * 100 );

		return array( 'score' => $score, 'counts' => $counts, 'checks' => $out );
	}

	/** Run one check's test callback, normalising whatever it returns. */
	private function evaluate( string $id, array $check ): array {
		if ( empty( $check['test'] ) || ! is_callable( $check['test'] ) ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => '' );
		}
		$result = call_user_func( $check['test'] );
		if ( ! is_array( $result ) ) {
			$result = array( 'status' => self::STATUS_GOOD, 'message' => '' );
		}
		return array(
			'status'  => $result['status'] ?? self::STATUS_GOOD,
			'message' => $result['message'] ?? '',
		);
	}

	// ─── The register ───────────────────────────────────────────────────────

	/**
	 * Every check, keyed by id.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function checks(): array {
		$settings = admin_url( 'admin.php?page=dfseo-settings' );

		$checks = array(

			// ── Blocking ────────────────────────────────────────────────────
			'search_visible'    => array(
				'group'     => __( 'Blocking', 'dadsfam-seo' ),
				'label'     => __( 'Search engines can see this site', 'dadsfam-seo' ),
				'why'       => __( 'WordPress has a checkbox that asks search engines to stay away. It is meant for sites still being built. If it is on, nothing else on this page matters — you can have perfect SEO and still rank nowhere.', 'dadsfam-seo' ),
				'test'      => array( $this, 'test_search_visible' ),
				'fix'       => array( $this, 'fix_search_visible' ),
				'fix_label' => __( 'Let search engines in', 'dadsfam-seo' ),
			),
			'permalinks'        => array(
				'group'       => __( 'Blocking', 'dadsfam-seo' ),
				'label'       => __( 'Permalinks are readable', 'dadsfam-seo' ),
				'why'         => __( 'Plain permalinks look like /?p=123. Search engines strongly prefer words in the URL, and your focus keyword can never appear in one. Changing this alters every URL on the site, so it is your call, not ours.', 'dadsfam-seo' ),
				'test'        => array( $this, 'test_permalinks' ),
				'action_url'  => admin_url( 'options-permalink.php' ),
				'action_text' => __( 'Open Permalink settings', 'dadsfam-seo' ),
			),

			// ── What Google actually sees ───────────────────────────────────
			'live_home'         => array(
				'group' => __( 'What Google actually sees', 'dadsfam-seo' ),
				'label' => __( 'Your homepage sends a real title and description', 'dadsfam-seo' ),
				'why'   => __( 'This does not read your settings — it loads your homepage the way Google does and reads the HTML that comes back. That catches problems settings screens cannot: a caching plugin serving an old copy, a theme fighting the plugin, or a title that was never set.', 'dadsfam-seo' ),
				'test'  => array( $this, 'test_live_home' ),
			),
			'regional_editions' => array(
				'group'       => __( 'What Google actually sees', 'dadsfam-seo' ),
				'label'       => __( 'Your regional editions agree with each other', 'dadsfam-seo' ),
				'why'         => __( 'hreflang tells Google which country site to show to whom. Google only trusts it when every site in the set lists exactly the same editions, itself included, and ignores the lot when one site disagrees. This reads your live homepage and the other editions\' homepages and compares them.', 'dadsfam-seo' ),
				'test'        => array( $this, 'test_regional_editions' ),
				'action_url'  => $settings . '&tab=advanced#dfseo-regional-editions',
				'action_text' => __( 'Open Regional editions', 'dadsfam-seo' ),
			),
			'live_shop'         => array(
				'group' => __( 'What Google actually sees', 'dadsfam-seo' ),
				'label' => __( 'Your shop page sends a real title and description', 'dadsfam-seo' ),
				'why'   => __( 'WooCommerce renders /shop/ as a product archive, not a page, which historically meant its SEO meta was skipped entirely. This loads the real page and checks.', 'dadsfam-seo' ),
				'test'  => array( $this, 'test_live_shop' ),
			),

			// ── Identity ────────────────────────────────────────────────────
			'org_logo'          => array(
				'group'     => __( 'Your site identity', 'dadsfam-seo' ),
				'label'     => __( 'Your logo is in your schema', 'dadsfam-seo' ),
				'why'       => __( 'Google uses this for your Knowledge Panel, and it is required for Article rich results. If your site already has a logo or site icon, we can use that.', 'dadsfam-seo' ),
				'test'      => array( $this, 'test_org_logo' ),
				'fix'       => array( $this, 'fix_org_logo' ),
				'fix_label' => __( 'Use my site logo', 'dadsfam-seo' ),
			),
			'og_image'          => array(
				'group'     => __( 'Your site identity', 'dadsfam-seo' ),
				'label'     => __( 'Shared links have a preview image', 'dadsfam-seo' ),
				'why'       => __( 'When someone drops a link to your site into WhatsApp, Facebook or LinkedIn, this is the picture that shows. Without it, pages with no image of their own share as a bare grey box.', 'dadsfam-seo' ),
				'test'      => array( $this, 'test_og_image' ),
				'fix'       => array( $this, 'fix_og_image' ),
				'fix_label' => __( 'Use my site logo', 'dadsfam-seo' ),
			),
			'home_title'        => array(
				'group'       => __( 'Your site identity', 'dadsfam-seo' ),
				'label'       => __( 'Your homepage has its own title', 'dadsfam-seo' ),
				'why'         => __( 'The homepage title is the most valuable one you own. Left empty it falls back to your site name alone, which says nothing about what you sell. We cannot write this for you — only you know what you want to rank for.', 'dadsfam-seo' ),
				'test'        => array( $this, 'test_home_title' ),
				'action_url'  => $settings . '&tab=general',
				'action_text' => __( 'Set a homepage title', 'dadsfam-seo' ),
			),

			// ── Local ───────────────────────────────────────────────────────
			'local_mismatch'    => array(
				'group'     => __( 'Local business', 'dadsfam-seo' ),
				'label'     => __( 'Your Local SEO details are actually being used', 'dadsfam-seo' ),
				'why'       => __( 'Your address and phone are only added to your pages when Site Type is set to "Local Business". Filled-in Local SEO fields with any other Site Type means you typed all that in for nothing.', 'dadsfam-seo' ),
				'test'      => array( $this, 'test_local_mismatch' ),
				'fix'       => array( $this, 'fix_local_mismatch' ),
				'fix_label' => __( 'Switch Site Type to Local Business', 'dadsfam-seo' ),
			),
			'local_empty'       => array(
				'group'       => __( 'Local business', 'dadsfam-seo' ),
				'label'       => __( 'Local Business details are complete', 'dadsfam-seo' ),
				'why'         => __( 'You have told us this site is a local business, but there is no address to show. We will not invent one: a wrong address is far worse than none, because Google cross-checks it against your Google Business Profile.', 'dadsfam-seo' ),
				'test'        => array( $this, 'test_local_empty' ),
				'action_url'  => $settings . '&tab=local',
				'action_text' => __( 'Fill in Local SEO', 'dadsfam-seo' ),
			),

			// ── Data hygiene ────────────────────────────────────────────────
			'schema_types'      => array(
				'group'     => __( 'Data hygiene', 'dadsfam-seo' ),
				'label'     => __( 'No invalid schema types stored', 'dadsfam-seo' ),
				'why'       => __( 'Older versions let any text be saved as a schema type, including types that put a second, duplicate node on the page. Those values are already ignored when your pages are built; this clears them out so the editor shows you the truth.', 'dadsfam-seo' ),
				'test'      => array( $this, 'test_schema_types' ),
				'fix'       => array( $this, 'fix_schema_types' ),
				'fix_label' => __( 'Clear invalid values', 'dadsfam-seo' ),
			),
			'sitemap_products'  => array(
				'group'     => __( 'Data hygiene', 'dadsfam-seo' ),
				'label'     => __( 'Your products are in the sitemap', 'dadsfam-seo' ),
				'why'       => __( 'Your sitemap is the list of pages you hand to Google. With WooCommerce running and products left out of it, you are asking Google not to bother with the pages that make you money.', 'dadsfam-seo' ),
				'test'      => array( $this, 'test_sitemap_products' ),
				'fix'       => array( $this, 'fix_sitemap_products' ),
				'fix_label' => __( 'Add products to the sitemap', 'dadsfam-seo' ),
			),

			'sitemap_live'      => array(
				'group' => __( 'What Google actually sees', 'dadsfam-seo' ),
				'label' => __( 'Every page in your sitemap can be indexed', 'dadsfam-seo' ),
				'why'   => __( 'Your sitemap asks Google to index every page in it. A page that answers "noindex" (set by a theme or another plugin), redirects, or is gone shows up in Search Console as an error. The SEO Brain loads your sitemap pages the way Google does, a few at a time, and keeps those out of the sitemap until they are fixed.', 'dadsfam-seo' ),
				'test'  => array( $this, 'test_sitemap_live' ),
			),
			'tag_bloat'         => array(
				'group'     => __( 'Data hygiene', 'dadsfam-seo' ),
				'label'     => __( 'Tag pages are not flooding Google', 'dadsfam-seo' ),
				'why'       => __( 'Every tag gets its own page. A tag used once makes a page that only repeats one post or product, and a shop that tags each product several times makes thousands of them. When near-empty tag pages outnumber your real pages, Google judges the whole site by them. Keeping them out of search and out of your sitemap fixes that; visitors can still click them.', 'dadsfam-seo' ),
				'test'      => array( $this, 'test_tag_bloat' ),
				'fix'       => array( $this, 'fix_tag_bloat' ),
				'fix_label' => __( 'Keep tag pages out of Google', 'dadsfam-seo' ),
			),
			'attachment_pages'  => array(
				'group'     => __( 'Data hygiene', 'dadsfam-seo' ),
				'label'     => __( 'Thin attachment pages are redirected', 'dadsfam-seo' ),
				'why'       => __( 'WordPress creates a near-empty page for every image you upload. Google crawls them, and they can even rank instead of the real page the image belongs to. Redirecting them costs nothing and cleans up your crawl.', 'dadsfam-seo' ),
				'test'      => array( $this, 'test_attachment_pages' ),
				'fix'       => array( $this, 'fix_attachment_pages' ),
				'fix_label' => __( 'Redirect them', 'dadsfam-seo' ),
			),
			'llms_txt'          => array(
				'group' => __( 'AI search (GEO)', 'dadsfam-seo' ),
				'label' => __( 'AI engines can read your content map', 'dadsfam-seo' ),
				'why'   => __( 'llms.txt and llms-full.txt are how AI answer engines like ChatGPT, Claude and Perplexity discover and cite your content. This loads the real file and checks it is being served.', 'dadsfam-seo' ),
				'test'  => array( $this, 'test_llms_txt' ),
			),

			// ── Content ─────────────────────────────────────────────────────
			'missing_keywords'  => array(
				'group'       => __( 'Your content', 'dadsfam-seo' ),
				'label'       => __( 'Published content has focus keywords', 'dadsfam-seo' ),
				'why'         => __( 'A focus keyword is the phrase you want a page to rank for. Without one there is nothing to score a page against. This is a judgement call about your business, so it is yours to make — we will not guess it.', 'dadsfam-seo' ),
				'test'        => array( $this, 'test_missing_keywords' ),
				'action_url'  => admin_url( 'admin.php?page=dfseo-bulk-edit' ),
				'action_text' => __( 'Open the Bulk Editor', 'dadsfam-seo' ),
			),
		);

		// WooCommerce-only checks drop out entirely on a non-shop site rather
		// than sitting there permanently green and meaningless.
		if ( ! class_exists( 'WooCommerce' ) ) {
			unset( $checks['live_shop'], $checks['sitemap_products'] );
		}
		// Regional editions are only checked on sites that have them.
		if ( count( DFSEO_Hreflang::editions()['editions'] ) < 2 ) {
			unset( $checks['regional_editions'] );
		}

		/**
		 * Filters the health check register.
		 *
		 * Add a check with: label, group, why, test (callable returning
		 * [ 'status' => good|warn|bad, 'message' => string ]) and optionally
		 * fix (callable returning true or a message string) plus fix_label.
		 * Omit fix for anything that needs a human decision.
		 *
		 * @param array       $checks Check register, keyed by id.
		 * @param DFSEO_Health $health Engine instance.
		 */
		return (array) apply_filters( 'dfseo_health_checks', $checks, $this );
	}

	// ─── Tests ──────────────────────────────────────────────────────────────

	public function test_search_visible(): array {
		if ( '1' !== (string) get_option( 'blog_public', '1' ) ) {
			return array(
				'status'  => self::STATUS_BAD,
				'message' => __( 'This site is asking search engines to stay away. Nothing you do here will help until that is switched off.', 'dadsfam-seo' ),
			);
		}
		return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Search engines are welcome.', 'dadsfam-seo' ) );
	}

	public function fix_search_visible() {
		update_option( 'blog_public', '1' );
		return __( 'Search engines can now index this site.', 'dadsfam-seo' );
	}

	public function test_permalinks(): array {
		if ( ! get_option( 'permalink_structure' ) ) {
			return array(
				'status'  => self::STATUS_BAD,
				'message' => __( 'Your URLs look like /?p=123. Your keyword can never appear in a URL like that.', 'dadsfam-seo' ),
			);
		}
		return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Your URLs are readable.', 'dadsfam-seo' ) );
	}

	public function test_live_home(): array {
		return $this->test_live_url( home_url( '/' ), __( 'homepage', 'dadsfam-seo' ) );
	}

	public function test_live_shop(): array {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => '' );
		}
		$shop_id = (int) wc_get_page_id( 'shop' );
		if ( $shop_id < 1 || 'publish' !== get_post_status( $shop_id ) ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => __( 'No published shop page to check.', 'dadsfam-seo' ) );
		}
		return $this->test_live_url( (string) get_permalink( $shop_id ), __( 'shop page', 'dadsfam-seo' ) );
	}

	/** Load a real URL and judge the head that comes back. */
	private function test_live_url( string $url, string $label ): array {
		$head = $this->fetch_head( $url );

		if ( isset( $head['error'] ) ) {
			return array(
				'status'  => self::STATUS_WARN,
				/* translators: 1: page label, 2: error detail */
				'message' => sprintf( __( 'Could not load your %1$s to check it (%2$s). This is usually a server blocking the site from calling itself — it does not mean your SEO is broken.', 'dadsfam-seo' ), $label, $head['error'] ),
			);
		}

		$problems = array();
		if ( '' === $head['title'] ) {
			/* translators: %s: page label */
			$problems[] = sprintf( __( 'no title tag at all', 'dadsfam-seo' ) );
		}
		if ( '' === $head['description'] ) {
			$problems[] = __( 'no meta description — Google will invent its own snippet', 'dadsfam-seo' );
		}

		if ( $problems ) {
			return array(
				'status'  => self::STATUS_BAD,
				/* translators: 1: page label, 2: comma separated problems */
				'message' => sprintf( __( 'Your live %1$s has %2$s.', 'dadsfam-seo' ), $label, implode( __( ', and ', 'dadsfam-seo' ), $problems ) ),
			);
		}

		return array(
			'status'  => self::STATUS_GOOD,
			/* translators: 1: page label, 2: the live title */
			'message' => sprintf( __( 'Your live %1$s sends: "%2$s"', 'dadsfam-seo' ), $label, $head['title'] ),
		);
	}

	/**
	 * The live homepage carries the regional editions, and every other
	 * edition carries the same set (2.13.0).
	 *
	 * @return array
	 */
	public function test_regional_editions(): array {
		$set = DFSEO_Hreflang::editions();
		if ( count( $set['editions'] ) < 2 ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => '' );
		}
		$expected = DFSEO_Hreflang::expected_front_set( $set );
		$head     = $this->fetch_head( home_url( '/' ) );
		if ( isset( $head['error'] ) ) {
			return array(
				'status'  => self::STATUS_WARN,
				/* translators: %s: error detail. */
				'message' => sprintf( __( 'Could not load your homepage to check its hreflang tags (%s).', 'dadsfam-seo' ), $head['error'] ),
			);
		}
		if ( ! DFSEO_Hreflang::sets_match( $expected, (array) $head['hreflang'] ) ) {
			return array(
				'status'  => self::STATUS_BAD,
				'message' => sprintf(
					/* translators: 1: tags found, 2: tags expected. */
					__( 'Your live homepage shows %1$s, but should show %2$s. If you just saved the editions, clear your page cache and check again.', 'dadsfam-seo' ),
					$head['hreflang'] ? DFSEO_Hreflang::describe( (array) $head['hreflang'] ) : __( 'no hreflang tags', 'dadsfam-seo' ),
					DFSEO_Hreflang::describe( $expected )
				),
			);
		}

		$problems = array();
		$ok       = array();
		foreach ( DFSEO_Hreflang::twin_report( false ) as $twin ) {
			switch ( $twin['status'] ) {
				case 'match':
					$ok[] = $twin['url'];
					break;
				case 'unreachable':
					/* translators: %s: site address. */
					$problems[] = sprintf( __( '%s could not be read just now', 'dadsfam-seo' ), $twin['url'] );
					break;
				case 'missing':
					/* translators: %s: site address. */
					$problems[] = sprintf( __( '%s has no hreflang tags — save the same list there', 'dadsfam-seo' ), $twin['url'] );
					break;
				default:
					/* translators: 1: site address, 2: the tags it shows. */
					$problems[] = sprintf( __( '%1$s shows a different set (%2$s) — save the same list there', 'dadsfam-seo' ), $twin['url'], DFSEO_Hreflang::describe( (array) $twin['theirs'] ) );
			}
		}
		if ( $problems ) {
			return array(
				'status'  => self::STATUS_WARN,
				'message' => implode( '; ', $problems ) . '.',
			);
		}
		return array(
			'status'  => self::STATUS_GOOD,
			'message' => sprintf(
				/* translators: 1: the tags, 2: the other sites. */
				__( 'Your homepage shows %1$s, and %2$s shows the same.', 'dadsfam-seo' ),
				DFSEO_Hreflang::describe( $expected ),
				implode( ', ', $ok )
			),
		);
	}

	/**
	 * What the live index check found (2.13.0).
	 *
	 * @return array
	 */
	public function test_sitemap_live(): array {
		$d = DFSEO_Live_Check::data();
		if ( (int) $d['checked'] < 1 ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Not checked yet: the SEO Brain reads your sitemap pages in the background, a few each hour.', 'dadsfam-seo' ) );
		}
		if ( 'noindex' === $d['sitewide'] ) {
			return array( 'status' => self::STATUS_BAD, 'message' => __( 'Your homepage or most of your pages answer "noindex" because of something other than DadsFam SEO — a coming-soon or maintenance mode, a privacy plugin or a theme setting. Google is being told not to list the site.', 'dadsfam-seo' ) );
		}
		if ( 'redirect' === $d['sitewide'] ) {
			return array( 'status' => self::STATUS_WARN, 'message' => __( 'Your pages redirect away from the addresses WordPress gives them (http/https or www). Make the WordPress Address and Site Address in Settings → General match the address the site really uses.', 'dadsfam-seo' ) );
		}
		$p     = DFSEO_Live_Check::problems();
		$names = static function ( array $ids ): string {
			$t = array();
			foreach ( array_slice( $ids, 0, 4 ) as $id ) {
				$t[] = html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
			return implode( ', ', $t ) . ( count( $ids ) > 4 ? '…' : '' );
		};
		$parts = array();
		if ( $p['noindex'] ) {
			/* translators: 1: number of pages, 2: their titles. */
			$parts[] = sprintf( _n( '%1$d page answers "noindex" from another plugin or the theme (%2$s)', '%1$d pages answer "noindex" from another plugin or the theme (%2$s)', count( $p['noindex'] ), 'dadsfam-seo' ), count( $p['noindex'] ), $names( $p['noindex'] ) );
		}
		if ( $p['redirect'] ) {
			/* translators: 1: number of pages, 2: their titles. */
			$parts[] = sprintf( _n( '%1$d page redirects elsewhere (%2$s)', '%1$d pages redirect elsewhere (%2$s)', count( $p['redirect'] ), 'dadsfam-seo' ), count( $p['redirect'] ), $names( $p['redirect'] ) );
		}
		if ( $p['gone'] ) {
			/* translators: 1: number of pages, 2: their titles. */
			$parts[] = sprintf( _n( '%1$d published page does not load (%2$s)', '%1$d published pages do not load (%2$s)', count( $p['gone'] ), 'dadsfam-seo' ), count( $p['gone'] ), $names( $p['gone'] ) );
		}
		$unread = count( $p['unreachable'] );
		if ( ! $parts ) {
			return array(
				'status'  => self::STATUS_GOOD,
				'message' => $unread
					/* translators: 1: number of page loads, 2: pages that could not be loaded. */
					? sprintf( _n( 'Every page read so far can be indexed (%1$s page loads); %2$d page could not be loaded just now and will be read again.', 'Every page read so far can be indexed (%1$s page loads); %2$d pages could not be loaded just now and will be read again.', $unread, 'dadsfam-seo' ), number_format_i18n( (int) $d['checked'] ), $unread )
					/* translators: %s: number of page loads. */
					: sprintf( __( 'Every page checked so far can be indexed (%s page loads).', 'dadsfam-seo' ), number_format_i18n( (int) $d['checked'] ) ),
			);
		}
		return array(
			'status'  => $p['gone'] ? self::STATUS_WARN : self::STATUS_GOOD,
			'message' => implode( '; ', $parts ) . '. ' . __( 'They are kept out of your sitemap automatically until that changes.', 'dadsfam-seo' ),
		);
	}

	public function test_org_logo(): array {
		if ( '' === (string) get_option( 'dfseo_schema_org_logo', '' ) ) {
			return array( 'status' => self::STATUS_WARN, 'message' => __( 'No logo set for your Knowledge Panel or Article results.', 'dadsfam-seo' ) );
		}
		return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Logo is set.', 'dadsfam-seo' ) );
	}

	public function fix_org_logo() {
		$url = $this->guess_site_logo();
		if ( '' === $url ) return false;
		update_option( 'dfseo_schema_org_logo', $url );
		return __( 'Your site logo is now in your schema.', 'dadsfam-seo' );
	}

	public function test_og_image(): array {
		if ( '' === (string) get_option( 'dfseo_og_default_image', '' ) ) {
			return array( 'status' => self::STATUS_WARN, 'message' => __( 'Pages with no image of their own will share as a blank box.', 'dadsfam-seo' ) );
		}
		return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Shared links have a fallback image.', 'dadsfam-seo' ) );
	}

	public function fix_og_image() {
		$url = $this->guess_site_logo();
		if ( '' === $url ) return false;
		update_option( 'dfseo_og_default_image', $url );
		return __( 'Shared links will now use your site logo.', 'dadsfam-seo' );
	}

	/**
	 * The homepage title must say what the site does, not only its name.
	 *
	 * Before 2.13.0 this passed whenever the Homepage Title box had anything
	 * in it, and a new install fills that box with the site name, so a
	 * homepage that told Google nothing but "Web Host ZA" passed.
	 *
	 * @return array
	 */
	public function test_home_title(): array {
		$state = DFSEO_Meta::home_title_state();
		if ( $state['is_site_name'] ) {
			return array(
				'status'  => self::STATUS_WARN,
				/* translators: %s: the homepage title as Google sees it. */
				'message' => sprintf( __( 'Your homepage title is just "%s" — your name, and nothing about what you do. Put your main keyword first and your name last.', 'dadsfam-seo' ), $state['title'] ),
			);
		}
		return array(
			'status'  => self::STATUS_GOOD,
			/* translators: %s: the homepage title. */
			'message' => sprintf( __( 'Your homepage title: "%s"', 'dadsfam-seo' ), $state['title'] ),
		);
	}

	public function test_local_mismatch(): array {
		$org_type = (string) get_option( 'dfseo_schema_org_type', 'Organization' );
		if ( 'LocalBusiness' === $org_type ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Local details are being published.', 'dadsfam-seo' ) );
		}
		if ( ! $this->has_local_data() ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Not a local business — nothing to do.', 'dadsfam-seo' ) );
		}
		return array(
			'status'  => self::STATUS_BAD,
			/* translators: %s: current site type */
			'message' => sprintf( __( 'You have filled in Local SEO details, but Site Type is "%s" — so none of it reaches your pages.', 'dadsfam-seo' ), $org_type ),
		);
	}

	public function fix_local_mismatch() {
		update_option( 'dfseo_schema_org_type', 'LocalBusiness' );
		return __( 'Your address and contact details are now published in your schema.', 'dadsfam-seo' );
	}

	public function test_local_empty(): array {
		if ( 'LocalBusiness' !== (string) get_option( 'dfseo_schema_org_type', 'Organization' ) ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => '' );
		}
		if ( ! $this->has_local_data() ) {
			return array( 'status' => self::STATUS_WARN, 'message' => __( 'Site Type is Local Business but there is no address filled in, so no location is published.', 'dadsfam-seo' ) );
		}
		return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Local details are filled in.', 'dadsfam-seo' ) );
	}

	public function test_schema_types(): array {
		$bad = $this->invalid_schema_type_ids();
		if ( $bad ) {
			return array(
				'status'  => self::STATUS_WARN,
				/* translators: %d: number of items */
				'message' => sprintf( _n( '%d item has a schema type that is no longer valid and is being ignored.', '%d items have a schema type that is no longer valid and are being ignored.', count( $bad ), 'dadsfam-seo' ), count( $bad ) ),
			);
		}
		return array( 'status' => self::STATUS_GOOD, 'message' => __( 'All stored schema types are valid.', 'dadsfam-seo' ) );
	}

	public function fix_schema_types() {
		$bad = $this->invalid_schema_type_ids();
		foreach ( $bad as $post_id ) {
			delete_post_meta( (int) $post_id, '_dfseo_schema_type' );
		}
		/* translators: %d: number of items cleaned */
		return sprintf( __( 'Cleared %d invalid schema type(s).', 'dadsfam-seo' ), count( $bad ) );
	}

	public function test_sitemap_products(): array {
		$types = (array) get_option( 'dfseo_sitemap_post_types', array() );
		if ( in_array( 'product', $types, true ) ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Products are in your sitemap.', 'dadsfam-seo' ) );
		}
		return array( 'status' => self::STATUS_BAD, 'message' => __( 'Your products are missing from the sitemap you give Google.', 'dadsfam-seo' ) );
	}

	public function fix_sitemap_products() {
		$types = (array) get_option( 'dfseo_sitemap_post_types', array() );
		if ( ! in_array( 'product', $types, true ) ) {
			$types[] = 'product';
			update_option( 'dfseo_sitemap_post_types', array_values( array_unique( $types ) ) );
		}
		return __( 'Products added to your sitemap.', 'dadsfam-seo' );
	}

	public function test_attachment_pages(): array {
		if ( '1' === (string) get_option( 'dfseo_redirect_attachments', '1' ) ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Attachment pages redirect to real content.', 'dadsfam-seo' ) );
		}
		return array( 'status' => self::STATUS_WARN, 'message' => __( 'Every uploaded image has its own thin page that Google can crawl and rank.', 'dadsfam-seo' ) );
	}

	public function fix_attachment_pages() {
		update_option( 'dfseo_redirect_attachments', '1' );
		return __( 'Attachment pages now redirect to the content they belong to.', 'dadsfam-seo' );
	}

	/**
	 * Tag bloat: more one-item tag pages than real pages (2.13.0).
	 *
	 * A site can score well on every other check while most of what it hands
	 * Google is near-empty tag pages: one shop had about 4,300 URLs in its
	 * sitemap and only 246 real pages. This counts, per tag taxonomy, the tags
	 * holding one item or none, and compares them with the real content.
	 *
	 * @return array
	 */
	public function test_tag_bloat(): array {
		$taxes = DFSEO_Content::tag_taxonomies();
		if ( ! $taxes ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => __( 'This site has no tags.', 'dadsfam-seo' ) );
		}
		$counts = DFSEO_Content::thin_tag_counts();
		$real   = DFSEO_Content::real_content_count();
		$thin   = (int) $counts['thin'];

		if ( DFSEO_Content::tags_noindexed() ) {
			return array(
				'status'  => self::STATUS_GOOD,
				'message' => $thin > 0
					/* translators: %s: number of tag pages. */
					? sprintf( _n( 'Tag pages are kept out of search and out of your sitemap, including the %s that holds only one item.', 'Tag pages are kept out of search and out of your sitemap, including the %s that hold only one item.', $thin, 'dadsfam-seo' ), number_format_i18n( $thin ) )
					: __( 'Tag pages are kept out of search and out of your sitemap.', 'dadsfam-seo' ),
			);
		}
		if ( $thin < 10 || $thin <= $real ) {
			return array(
				'status'  => self::STATUS_GOOD,
				'message' => sprintf(
					/* translators: 1: tag pages holding one item, 2: real pages. */
					__( '%1$s tag pages hold one item or none, against %2$s real pages. That is fine.', 'dadsfam-seo' ),
					number_format_i18n( $thin ),
					number_format_i18n( $real )
				),
			);
		}

		$parts = array();
		foreach ( $counts['by_taxonomy'] as $tax => $c ) {
			if ( $c['thin'] < 1 ) {
				continue;
			}
			$tax_obj = get_taxonomy( $tax );
			$parts[] = sprintf( '%s %s', number_format_i18n( $c['thin'] ), $tax_obj ? strtolower( (string) $tax_obj->labels->name ) : $tax );
		}
		return array(
			'status'  => $thin > 3 * max( 1, $real ) ? self::STATUS_BAD : self::STATUS_WARN,
			'message' => sprintf(
				/* translators: 1: number of thin tag pages, 2: breakdown by taxonomy, 3: number of real pages. */
				__( '%1$s tag pages hold one item or none (%2$s) — more than your %3$s real pages. Google sees a site made mostly of near-empty pages.', 'dadsfam-seo' ),
				number_format_i18n( $thin ),
				implode( ', ', $parts ),
				number_format_i18n( $real )
			),
		);
	}

	/**
	 * Keep every tag-type archive out of search, and out of the sitemap.
	 * Goes through the SEO Brain's journal when it is there, so it can be
	 * undone from the SEO Brain screen like any other change.
	 *
	 * @return string
	 */
	public function fix_tag_bloat() {
		$taxes = DFSEO_Content::tag_taxonomies( false );
		$now   = array_values( array_filter( array_map( 'strval', (array) get_option( 'dfseo_sitemap_taxonomies', array() ) ) ) );
		$keep  = array_values( array_diff( $now, $taxes ) );
		$brain = class_exists( 'DFSEO_Brain' ) ? DFSEO_Brain::instance() : null;

		if ( '1' !== (string) get_option( 'dfseo_noindex_tags', '0' ) ) {
			if ( $brain ) {
				$brain->record_change( 'setting', 'dfseo_noindex_tags', '1', __( 'Tag pages kept out of search', 'dadsfam-seo' ) );
			} else {
				update_option( 'dfseo_noindex_tags', '1' );
			}
		}
		if ( $keep !== $now ) {
			if ( $brain ) {
				$brain->record_change( 'setting', 'dfseo_sitemap_taxonomies', (string) wp_json_encode( $keep ), __( 'Tag pages taken out of the sitemap', 'dadsfam-seo' ), 'option_json' );
			} else {
				update_option( 'dfseo_sitemap_taxonomies', $keep );
			}
		}
		$thin = (int) DFSEO_Content::thin_tag_counts()['thin'];
		return sprintf(
			/* translators: %s: number of tag pages. */
			__( 'Done. Tag pages (%s of them with one item or none) are now kept out of search and out of your sitemap. Visitors can still use them, and you can undo this on the SEO Brain screen.', 'dadsfam-seo' ),
			number_format_i18n( $thin )
		);
	}

	public function test_llms_txt(): array {
		if ( '1' !== (string) get_option( 'dfseo_geo_llms_enable', '1' ) ) {
			return array( 'status' => self::STATUS_WARN, 'message' => __( 'llms.txt is switched off, so AI engines get no curated map of your content.', 'dadsfam-seo' ) );
		}
		$head = $this->fetch_head( home_url( '/llms.txt' ) );
		if ( isset( $head['error'] ) ) {
			return array(
				'status'  => self::STATUS_WARN,
				/* translators: %s: error detail */
				'message' => sprintf( __( 'llms.txt is enabled but could not be loaded (%s). If you just updated the plugin, re-save Permalinks once and check again.', 'dadsfam-seo' ), $head['error'] ),
			);
		}
		return array( 'status' => self::STATUS_GOOD, 'message' => __( 'llms.txt is live for AI engines.', 'dadsfam-seo' ) );
	}

	/**
	 * Published content without a focus keyword.
	 *
	 * Counts only pages meant to be found (2.13.0): public post types, and
	 * not pages set to noindex, the shop's cart, checkout and account pages,
	 * or the blog page (a list of posts, with no text of its own to score).
	 * Those used to inflate the count with pages nobody should optimise.
	 *
	 * @return array
	 */
	public function test_missing_keywords(): array {
		global $wpdb;

		$types = DFSEO_Content::scorable_post_types();
		if ( ! $types ) {
			return array( 'status' => self::STATUS_GOOD, 'message' => '' );
		}
		$skip = DFSEO_Content::hidden_ids();
		$blog = (int) get_option( 'page_for_posts' );
		if ( $blog > 0 ) {
			$skip[] = $blog;
		}
		$skip = $skip ? $skip : array( 0 );

		$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$skip_in      = implode( ',', array_fill( 0, count( $skip ), '%d' ) );
		// $placeholders and $skip_in are runs of %s / %d built above, so the
		// query IS prepared -- the sniff simply cannot see placeholders that
		// were interpolated rather than written literally.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$missing = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
				 LEFT JOIN {$wpdb->postmeta} m
				   ON m.post_id = p.ID AND m.meta_key = '_dfseo_focus_keyword'
				 LEFT JOIN {$wpdb->postmeta} ni
				   ON ni.post_id = p.ID AND ni.meta_key = '_dfseo_noindex'
				 WHERE p.post_status = 'publish'
				   AND p.post_type IN ($placeholders)
				   AND p.ID NOT IN ($skip_in)
				   AND ( ni.meta_id IS NULL OR ni.meta_value != '1' )
				   AND ( m.meta_id IS NULL OR m.meta_value = '' )",
				array_merge( array_values( $types ), $skip )
			)
		);
		// phpcs:enable

		if ( $missing > 0 ) {
			return array(
				'status'  => self::STATUS_WARN,
				/* translators: %d: number of items */
				'message' => sprintf( _n( '%d published item has no focus keyword, so it is not being scored.', '%d published items have no focus keyword, so they are not being scored.', $missing, 'dadsfam-seo' ), $missing ),
			);
		}
		return array( 'status' => self::STATUS_GOOD, 'message' => __( 'Everything published has a focus keyword.', 'dadsfam-seo' ) );
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	/**
	 * Load a URL from this site and pull the interesting bits out of its head.
	 *
	 * A cache-busting query arg is added deliberately: page caches serve the
	 * copy they already have, so without it this would happily report a stale
	 * page as healthy — or a fixed page as broken.
	 *
	 * @return array{title:string, description:string, has_schema:bool, error?:string}
	 */
	private function fetch_head( string $url ): array {
		if ( isset( $this->fetched[ $url ] ) ) {
			return $this->fetched[ $url ];
		}

		$response = wp_remote_get(
			add_query_arg( 'dfseo_health', (string) time(), $url ),
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'sslverify'   => false, // Self-signed certs on staging are common; we're only reading our own HTML.
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
				'user-agent'  => 'DadsFam SEO Health Check/' . DFSEO_VERSION,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->fetched[ $url ] = array(
				'title'       => '',
				'description' => '',
				'has_schema'  => false,
				'hreflang'    => array(),
				'error'       => $response->get_error_message(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 400 ) {
			return $this->fetched[ $url ] = array(
				'title'       => '',
				'description' => '',
				'has_schema'  => false,
				'hreflang'    => array(),
				/* translators: %d: HTTP status code */
				'error'       => sprintf( __( 'HTTP %d', 'dadsfam-seo' ), $code ),
			);
		}

		$body = (string) wp_remote_retrieve_body( $response );
		$head = false !== stripos( $body, '</head>' ) ? substr( $body, 0, stripos( $body, '</head>' ) ) : $body;

		$title = '';
		if ( preg_match( '#<title[^>]*>(.*?)</title>#is', $head, $m ) ) {
			$title = trim( html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' ) );
		}

		$desc = '';
		if ( preg_match( '#<meta[^>]+name=["\']description["\'][^>]*content=["\']([^"\']*)["\']#is', $head, $m ) ) {
			$desc = trim( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) );
		}

		return $this->fetched[ $url ] = array(
			'title'       => $title,
			'description' => $desc,
			'has_schema'  => false !== stripos( $head, 'application/ld+json' ),
			'hreflang'    => DFSEO_Hreflang::parse_hreflang( $head ),
		);
	}

	/** A logo URL already on this site, or '' if there isn't an obvious one. */
	private function guess_site_logo(): string {
		// The theme's Customizer logo is the most deliberate choice available.
		$custom_logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( $custom_logo_id ) {
			$url = wp_get_attachment_image_url( $custom_logo_id, 'full' );
			if ( $url ) return (string) $url;
		}
		// Then the site icon (Settings → General), which is at least on-brand.
		$icon_id = (int) get_option( 'site_icon' );
		if ( $icon_id ) {
			$url = wp_get_attachment_image_url( $icon_id, 'full' );
			if ( $url ) return (string) $url;
		}
		return '';
	}

	/** Has the user actually filled in any Local SEO location data? */
	private function has_local_data(): bool {
		foreach ( array( 'dfseo_local_address', 'dfseo_local_city', 'dfseo_local_zip', 'dfseo_local_phone' ) as $key ) {
			if ( '' !== (string) get_option( $key, '' ) ) return true;
		}
		return false;
	}

	/** Post IDs holding a _dfseo_schema_type value that is no longer allowed. */
	private function invalid_schema_type_ids(): array {
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT post_id, meta_value FROM {$wpdb->postmeta}
			 WHERE meta_key = '_dfseo_schema_type' AND meta_value != ''",
			ARRAY_A
		);
		if ( ! $rows ) return array();

		$bad = array();
		foreach ( $rows as $row ) {
			if ( ! DFSEO_Schema::is_valid_schema_type( (string) $row['meta_value'] ) ) {
				$bad[] = (int) $row['post_id'];
			}
		}
		return $bad;
	}
}
