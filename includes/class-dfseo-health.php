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
	private array $fetched = [];

	public function __construct() {
		add_action( 'wp_ajax_dfseo_health_run', [ $this, 'ajax_run' ] );
		add_action( 'wp_ajax_dfseo_health_fix', [ $this, 'ajax_fix' ] );
	}

	// ─── AJAX ───────────────────────────────────────────────────────────────

	public function ajax_run(): void {
		check_ajax_referer( 'dfseo_health', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'dadsfam-seo' ) ] );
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
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'dadsfam-seo' ) ] );
		}

		$ids    = isset( $_POST['ids'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['ids'] ) ) : [];
		$checks = $this->checks();
		$done   = [];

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
		wp_send_json_success( [
			'fixed'   => $done,
			'results' => $report,
		] );
	}

	// ─── Runner ─────────────────────────────────────────────────────────────

	/**
	 * Evaluate every check and return a report.
	 *
	 * @return array{score:int, counts:array, checks:array}
	 */
	public function run(): array {
		$this->fetched = [];
		$out           = [];
		$counts        = [ self::STATUS_GOOD => 0, self::STATUS_WARN => 0, self::STATUS_BAD => 0 ];

		foreach ( $this->checks() as $id => $check ) {
			$state = $this->evaluate( $id, $check );
			$counts[ $state['status'] ]++;

			$out[] = [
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
			];
		}

		$total = max( 1, count( $out ) );
		$score = (int) round( ( $counts[ self::STATUS_GOOD ] + ( $counts[ self::STATUS_WARN ] * 0.5 ) ) / $total * 100 );

		return [ 'score' => $score, 'counts' => $counts, 'checks' => $out ];
	}

	/** Run one check's test callback, normalising whatever it returns. */
	private function evaluate( string $id, array $check ): array {
		if ( empty( $check['test'] ) || ! is_callable( $check['test'] ) ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => '' ];
		}
		$result = call_user_func( $check['test'] );
		if ( ! is_array( $result ) ) {
			$result = [ 'status' => self::STATUS_GOOD, 'message' => '' ];
		}
		return [
			'status'  => $result['status'] ?? self::STATUS_GOOD,
			'message' => $result['message'] ?? '',
		];
	}

	// ─── The register ───────────────────────────────────────────────────────

	/**
	 * Every check, keyed by id.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function checks(): array {
		$settings = admin_url( 'admin.php?page=dfseo-settings' );

		$checks = [

			// ── Blocking ────────────────────────────────────────────────────
			'search_visible' => [
				'group'     => __( 'Blocking', 'dadsfam-seo' ),
				'label'     => __( 'Search engines can see this site', 'dadsfam-seo' ),
				'why'       => __( 'WordPress has a checkbox that asks search engines to stay away. It is meant for sites still being built. If it is on, nothing else on this page matters — you can have perfect SEO and still rank nowhere.', 'dadsfam-seo' ),
				'test'      => [ $this, 'test_search_visible' ],
				'fix'       => [ $this, 'fix_search_visible' ],
				'fix_label' => __( 'Let search engines in', 'dadsfam-seo' ),
			],
			'permalinks' => [
				'group'       => __( 'Blocking', 'dadsfam-seo' ),
				'label'       => __( 'Permalinks are readable', 'dadsfam-seo' ),
				'why'         => __( 'Plain permalinks look like /?p=123. Search engines strongly prefer words in the URL, and your focus keyword can never appear in one. Changing this alters every URL on the site, so it is your call, not ours.', 'dadsfam-seo' ),
				'test'        => [ $this, 'test_permalinks' ],
				'action_url'  => admin_url( 'options-permalink.php' ),
				'action_text' => __( 'Open Permalink settings', 'dadsfam-seo' ),
			],

			// ── What Google actually sees ───────────────────────────────────
			'live_home' => [
				'group' => __( 'What Google actually sees', 'dadsfam-seo' ),
				'label' => __( 'Your homepage sends a real title and description', 'dadsfam-seo' ),
				'why'   => __( 'This does not read your settings — it loads your homepage the way Google does and reads the HTML that comes back. That catches problems settings screens cannot: a caching plugin serving an old copy, a theme fighting the plugin, or a title that was never set.', 'dadsfam-seo' ),
				'test'  => [ $this, 'test_live_home' ],
			],
			'live_shop' => [
				'group' => __( 'What Google actually sees', 'dadsfam-seo' ),
				'label' => __( 'Your shop page sends a real title and description', 'dadsfam-seo' ),
				'why'   => __( 'WooCommerce renders /shop/ as a product archive, not a page, which historically meant its SEO meta was skipped entirely. This loads the real page and checks.', 'dadsfam-seo' ),
				'test'  => [ $this, 'test_live_shop' ],
			],

			// ── Identity ────────────────────────────────────────────────────
			'org_logo' => [
				'group'     => __( 'Your site identity', 'dadsfam-seo' ),
				'label'     => __( 'Your logo is in your schema', 'dadsfam-seo' ),
				'why'       => __( 'Google uses this for your Knowledge Panel, and it is required for Article rich results. If your site already has a logo or site icon, we can use that.', 'dadsfam-seo' ),
				'test'      => [ $this, 'test_org_logo' ],
				'fix'       => [ $this, 'fix_org_logo' ],
				'fix_label' => __( 'Use my site logo', 'dadsfam-seo' ),
			],
			'og_image' => [
				'group'     => __( 'Your site identity', 'dadsfam-seo' ),
				'label'     => __( 'Shared links have a preview image', 'dadsfam-seo' ),
				'why'       => __( 'When someone drops a link to your site into WhatsApp, Facebook or LinkedIn, this is the picture that shows. Without it, pages with no image of their own share as a bare grey box.', 'dadsfam-seo' ),
				'test'      => [ $this, 'test_og_image' ],
				'fix'       => [ $this, 'fix_og_image' ],
				'fix_label' => __( 'Use my site logo', 'dadsfam-seo' ),
			],
			'home_title' => [
				'group'       => __( 'Your site identity', 'dadsfam-seo' ),
				'label'       => __( 'Your homepage has its own title', 'dadsfam-seo' ),
				'why'         => __( 'The homepage title is the most valuable one you own. Left empty it falls back to your site name alone, which says nothing about what you sell. We cannot write this for you — only you know what you want to rank for.', 'dadsfam-seo' ),
				'test'        => [ $this, 'test_home_title' ],
				'action_url'  => $settings . '&tab=general',
				'action_text' => __( 'Set a homepage title', 'dadsfam-seo' ),
			],

			// ── Local ───────────────────────────────────────────────────────
			'local_mismatch' => [
				'group'     => __( 'Local business', 'dadsfam-seo' ),
				'label'     => __( 'Your Local SEO details are actually being used', 'dadsfam-seo' ),
				'why'       => __( 'Your address and phone are only added to your pages when Site Type is set to "Local Business". Filled-in Local SEO fields with any other Site Type means you typed all that in for nothing.', 'dadsfam-seo' ),
				'test'      => [ $this, 'test_local_mismatch' ],
				'fix'       => [ $this, 'fix_local_mismatch' ],
				'fix_label' => __( 'Switch Site Type to Local Business', 'dadsfam-seo' ),
			],
			'local_empty' => [
				'group'       => __( 'Local business', 'dadsfam-seo' ),
				'label'       => __( 'Local Business details are complete', 'dadsfam-seo' ),
				'why'         => __( 'You have told us this site is a local business, but there is no address to show. We will not invent one: a wrong address is far worse than none, because Google cross-checks it against your Google Business Profile.', 'dadsfam-seo' ),
				'test'        => [ $this, 'test_local_empty' ],
				'action_url'  => $settings . '&tab=local',
				'action_text' => __( 'Fill in Local SEO', 'dadsfam-seo' ),
			],

			// ── Data hygiene ────────────────────────────────────────────────
			'schema_types' => [
				'group'     => __( 'Data hygiene', 'dadsfam-seo' ),
				'label'     => __( 'No invalid schema types stored', 'dadsfam-seo' ),
				'why'       => __( 'Older versions let any text be saved as a schema type, including types that put a second, duplicate node on the page. Those values are already ignored when your pages are built; this clears them out so the editor shows you the truth.', 'dadsfam-seo' ),
				'test'      => [ $this, 'test_schema_types' ],
				'fix'       => [ $this, 'fix_schema_types' ],
				'fix_label' => __( 'Clear invalid values', 'dadsfam-seo' ),
			],
			'sitemap_products' => [
				'group'     => __( 'Data hygiene', 'dadsfam-seo' ),
				'label'     => __( 'Your products are in the sitemap', 'dadsfam-seo' ),
				'why'       => __( 'Your sitemap is the list of pages you hand to Google. With WooCommerce running and products left out of it, you are asking Google not to bother with the pages that make you money.', 'dadsfam-seo' ),
				'test'      => [ $this, 'test_sitemap_products' ],
				'fix'       => [ $this, 'fix_sitemap_products' ],
				'fix_label' => __( 'Add products to the sitemap', 'dadsfam-seo' ),
			],

			'attachment_pages' => [
				'group'     => __( 'Data hygiene', 'dadsfam-seo' ),
				'label'     => __( 'Thin attachment pages are redirected', 'dadsfam-seo' ),
				'why'       => __( 'WordPress creates a near-empty page for every image you upload. Google crawls them, and they can even rank instead of the real page the image belongs to. Redirecting them costs nothing and cleans up your crawl.', 'dadsfam-seo' ),
				'test'      => [ $this, 'test_attachment_pages' ],
				'fix'       => [ $this, 'fix_attachment_pages' ],
				'fix_label' => __( 'Redirect them', 'dadsfam-seo' ),
			],
			'llms_txt' => [
				'group' => __( 'AI search (GEO)', 'dadsfam-seo' ),
				'label' => __( 'AI engines can read your content map', 'dadsfam-seo' ),
				'why'   => __( 'llms.txt and llms-full.txt are how AI answer engines like ChatGPT, Claude and Perplexity discover and cite your content. This loads the real file and checks it is being served.', 'dadsfam-seo' ),
				'test'  => [ $this, 'test_llms_txt' ],
			],

			// ── Content ─────────────────────────────────────────────────────
			'missing_keywords' => [
				'group'       => __( 'Your content', 'dadsfam-seo' ),
				'label'       => __( 'Published content has focus keywords', 'dadsfam-seo' ),
				'why'         => __( 'A focus keyword is the phrase you want a page to rank for. Without one there is nothing to score a page against. This is a judgement call about your business, so it is yours to make — we will not guess it.', 'dadsfam-seo' ),
				'test'        => [ $this, 'test_missing_keywords' ],
				'action_url'  => admin_url( 'admin.php?page=dfseo-bulk-edit' ),
				'action_text' => __( 'Open the Bulk Editor', 'dadsfam-seo' ),
			],
		];

		// WooCommerce-only checks drop out entirely on a non-shop site rather
		// than sitting there permanently green and meaningless.
		if ( ! class_exists( 'WooCommerce' ) ) {
			unset( $checks['live_shop'], $checks['sitemap_products'] );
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
			return [
				'status'  => self::STATUS_BAD,
				'message' => __( 'This site is asking search engines to stay away. Nothing you do here will help until that is switched off.', 'dadsfam-seo' ),
			];
		}
		return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Search engines are welcome.', 'dadsfam-seo' ) ];
	}

	public function fix_search_visible() {
		update_option( 'blog_public', '1' );
		return __( 'Search engines can now index this site.', 'dadsfam-seo' );
	}

	public function test_permalinks(): array {
		if ( ! get_option( 'permalink_structure' ) ) {
			return [
				'status'  => self::STATUS_BAD,
				'message' => __( 'Your URLs look like /?p=123. Your keyword can never appear in a URL like that.', 'dadsfam-seo' ),
			];
		}
		return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Your URLs are readable.', 'dadsfam-seo' ) ];
	}

	public function test_live_home(): array {
		return $this->test_live_url( home_url( '/' ), __( 'homepage', 'dadsfam-seo' ) );
	}

	public function test_live_shop(): array {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => '' ];
		}
		$shop_id = (int) wc_get_page_id( 'shop' );
		if ( $shop_id < 1 || 'publish' !== get_post_status( $shop_id ) ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => __( 'No published shop page to check.', 'dadsfam-seo' ) ];
		}
		return $this->test_live_url( (string) get_permalink( $shop_id ), __( 'shop page', 'dadsfam-seo' ) );
	}

	/** Load a real URL and judge the head that comes back. */
	private function test_live_url( string $url, string $label ): array {
		$head = $this->fetch_head( $url );

		if ( isset( $head['error'] ) ) {
			return [
				'status'  => self::STATUS_WARN,
				/* translators: 1: page label, 2: error detail */
				'message' => sprintf( __( 'Could not load your %1$s to check it (%2$s). This is usually a server blocking the site from calling itself — it does not mean your SEO is broken.', 'dadsfam-seo' ), $label, $head['error'] ),
			];
		}

		$problems = [];
		if ( '' === $head['title'] ) {
			/* translators: %s: page label */
			$problems[] = sprintf( __( 'no title tag at all', 'dadsfam-seo' ) );
		}
		if ( '' === $head['description'] ) {
			$problems[] = __( 'no meta description — Google will invent its own snippet', 'dadsfam-seo' );
		}

		if ( $problems ) {
			return [
				'status'  => self::STATUS_BAD,
				/* translators: 1: page label, 2: comma separated problems */
				'message' => sprintf( __( 'Your live %1$s has %2$s.', 'dadsfam-seo' ), $label, implode( __( ', and ', 'dadsfam-seo' ), $problems ) ),
			];
		}

		return [
			'status'  => self::STATUS_GOOD,
			/* translators: 1: page label, 2: the live title */
			'message' => sprintf( __( 'Your live %1$s sends: "%2$s"', 'dadsfam-seo' ), $label, $head['title'] ),
		];
	}

	public function test_org_logo(): array {
		if ( '' === (string) get_option( 'dfseo_schema_org_logo', '' ) ) {
			return [ 'status' => self::STATUS_WARN, 'message' => __( 'No logo set for your Knowledge Panel or Article results.', 'dadsfam-seo' ) ];
		}
		return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Logo is set.', 'dadsfam-seo' ) ];
	}

	public function fix_org_logo() {
		$url = $this->guess_site_logo();
		if ( '' === $url ) return false;
		update_option( 'dfseo_schema_org_logo', $url );
		return __( 'Your site logo is now in your schema.', 'dadsfam-seo' );
	}

	public function test_og_image(): array {
		if ( '' === (string) get_option( 'dfseo_og_default_image', '' ) ) {
			return [ 'status' => self::STATUS_WARN, 'message' => __( 'Pages with no image of their own will share as a blank box.', 'dadsfam-seo' ) ];
		}
		return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Shared links have a fallback image.', 'dadsfam-seo' ) ];
	}

	public function fix_og_image() {
		$url = $this->guess_site_logo();
		if ( '' === $url ) return false;
		update_option( 'dfseo_og_default_image', $url );
		return __( 'Shared links will now use your site logo.', 'dadsfam-seo' );
	}

	public function test_home_title(): array {
		$front = (int) get_option( 'page_on_front' );
		if ( $front && '' !== (string) get_post_meta( $front, '_dfseo_title', true ) ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Your homepage has its own SEO title.', 'dadsfam-seo' ) ];
		}
		if ( '' !== (string) get_option( 'dfseo_home_title', '' ) ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Homepage title is set.', 'dadsfam-seo' ) ];
		}
		return [ 'status' => self::STATUS_WARN, 'message' => __( 'Your homepage is falling back to just your site name.', 'dadsfam-seo' ) ];
	}

	public function test_local_mismatch(): array {
		$org_type = (string) get_option( 'dfseo_schema_org_type', 'Organization' );
		if ( 'LocalBusiness' === $org_type ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Local details are being published.', 'dadsfam-seo' ) ];
		}
		if ( ! $this->has_local_data() ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Not a local business — nothing to do.', 'dadsfam-seo' ) ];
		}
		return [
			'status'  => self::STATUS_BAD,
			/* translators: %s: current site type */
			'message' => sprintf( __( 'You have filled in Local SEO details, but Site Type is "%s" — so none of it reaches your pages.', 'dadsfam-seo' ), $org_type ),
		];
	}

	public function fix_local_mismatch() {
		update_option( 'dfseo_schema_org_type', 'LocalBusiness' );
		return __( 'Your address and contact details are now published in your schema.', 'dadsfam-seo' );
	}

	public function test_local_empty(): array {
		if ( 'LocalBusiness' !== (string) get_option( 'dfseo_schema_org_type', 'Organization' ) ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => '' ];
		}
		if ( ! $this->has_local_data() ) {
			return [ 'status' => self::STATUS_WARN, 'message' => __( 'Site Type is Local Business but there is no address filled in, so no location is published.', 'dadsfam-seo' ) ];
		}
		return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Local details are filled in.', 'dadsfam-seo' ) ];
	}

	public function test_schema_types(): array {
		$bad = $this->invalid_schema_type_ids();
		if ( $bad ) {
			return [
				'status'  => self::STATUS_WARN,
				/* translators: %d: number of items */
				'message' => sprintf( _n( '%d item has a schema type that is no longer valid and is being ignored.', '%d items have a schema type that is no longer valid and are being ignored.', count( $bad ), 'dadsfam-seo' ), count( $bad ) ),
			];
		}
		return [ 'status' => self::STATUS_GOOD, 'message' => __( 'All stored schema types are valid.', 'dadsfam-seo' ) ];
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
		$types = (array) get_option( 'dfseo_sitemap_post_types', [] );
		if ( in_array( 'product', $types, true ) ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Products are in your sitemap.', 'dadsfam-seo' ) ];
		}
		return [ 'status' => self::STATUS_BAD, 'message' => __( 'Your products are missing from the sitemap you give Google.', 'dadsfam-seo' ) ];
	}

	public function fix_sitemap_products() {
		$types = (array) get_option( 'dfseo_sitemap_post_types', [] );
		if ( ! in_array( 'product', $types, true ) ) {
			$types[] = 'product';
			update_option( 'dfseo_sitemap_post_types', array_values( array_unique( $types ) ) );
		}
		return __( 'Products added to your sitemap.', 'dadsfam-seo' );
	}

	public function test_attachment_pages(): array {
		if ( '1' === (string) get_option( 'dfseo_redirect_attachments', '1' ) ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Attachment pages redirect to real content.', 'dadsfam-seo' ) ];
		}
		return [ 'status' => self::STATUS_WARN, 'message' => __( 'Every uploaded image has its own thin page that Google can crawl and rank.', 'dadsfam-seo' ) ];
	}

	public function fix_attachment_pages() {
		update_option( 'dfseo_redirect_attachments', '1' );
		return __( 'Attachment pages now redirect to the content they belong to.', 'dadsfam-seo' );
	}

	public function test_llms_txt(): array {
		if ( '1' !== (string) get_option( 'dfseo_geo_llms_enable', '1' ) ) {
			return [ 'status' => self::STATUS_WARN, 'message' => __( 'llms.txt is switched off, so AI engines get no curated map of your content.', 'dadsfam-seo' ) ];
		}
		$head = $this->fetch_head( home_url( '/llms.txt' ) );
		if ( isset( $head['error'] ) ) {
			return [
				'status'  => self::STATUS_WARN,
				/* translators: %s: error detail */
				'message' => sprintf( __( 'llms.txt is enabled but could not be loaded (%s). If you just updated the plugin, re-save Permalinks once and check again.', 'dadsfam-seo' ), $head['error'] ),
			];
		}
		return [ 'status' => self::STATUS_GOOD, 'message' => __( 'llms.txt is live for AI engines.', 'dadsfam-seo' ) ];
	}

	public function test_missing_keywords(): array {
		global $wpdb;

		$types = array_filter(
			get_post_types( [ 'public' => true ] ),
			static function ( $pt ) { return 'attachment' !== $pt; }
		);
		if ( ! $types ) {
			return [ 'status' => self::STATUS_GOOD, 'message' => '' ];
		}

		$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		// $placeholders is built above as a run of %s, one per post type, so the
		// query IS prepared -- the sniff simply cannot see placeholders that were
		// interpolated rather than written literally.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$missing = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
				 LEFT JOIN {$wpdb->postmeta} m
				   ON m.post_id = p.ID AND m.meta_key = '_dfseo_focus_keyword'
				 WHERE p.post_status = 'publish'
				   AND p.post_type IN ($placeholders)
				   AND ( m.meta_id IS NULL OR m.meta_value = '' )",
				array_values( $types )
			)
		);
		// phpcs:enable

		if ( $missing > 0 ) {
			return [
				'status'  => self::STATUS_WARN,
				/* translators: %d: number of items */
				'message' => sprintf( _n( '%d published item has no focus keyword, so it is not being scored.', '%d published items have no focus keyword, so they are not being scored.', $missing, 'dadsfam-seo' ), $missing ),
			];
		}
		return [ 'status' => self::STATUS_GOOD, 'message' => __( 'Everything published has a focus keyword.', 'dadsfam-seo' ) ];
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
			[
				'timeout'     => 15,
				'redirection' => 3,
				'sslverify'   => false, // Self-signed certs on staging are common; we're only reading our own HTML.
				'headers'     => [ 'Cache-Control' => 'no-cache' ],
				'user-agent'  => 'DadsFam SEO Health Check/' . DFSEO_VERSION,
			]
		);

		if ( is_wp_error( $response ) ) {
			return $this->fetched[ $url ] = [
				'title' => '', 'description' => '', 'has_schema' => false,
				'error' => $response->get_error_message(),
			];
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 400 ) {
			return $this->fetched[ $url ] = [
				'title' => '', 'description' => '', 'has_schema' => false,
				/* translators: %d: HTTP status code */
				'error' => sprintf( __( 'HTTP %d', 'dadsfam-seo' ), $code ),
			];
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

		return $this->fetched[ $url ] = [
			'title'       => $title,
			'description' => $desc,
			'has_schema'  => false !== stripos( $head, 'application/ld+json' ),
		];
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
		foreach ( [ 'dfseo_local_address', 'dfseo_local_city', 'dfseo_local_zip', 'dfseo_local_phone' ] as $key ) {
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
		if ( ! $rows ) return [];

		$bad = [];
		foreach ( $rows as $row ) {
			if ( ! DFSEO_Schema::is_valid_schema_type( (string) $row['meta_value'] ) ) {
				$bad[] = (int) $row['post_id'];
			}
		}
		return $bad;
	}
}
