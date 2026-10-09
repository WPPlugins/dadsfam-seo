<?php
/**
 * DadsFam SEO — WordPress Abilities API integration.
 *
 * Registers the plugin's operations as WordPress abilities (WordPress 6.9+), so
 * an AI assistant connected through an MCP plugin such as WPVibe can do real SEO
 * work on the site: analyse a page and see both its SEO and GEO scores with the
 * exact failing checks, rewrite titles and meta descriptions, find the weakest
 * content, run the site audit, and manage AI-crawler and llms.txt settings.
 *
 * Registration is fully gated behind function_exists( 'wp_register_ability' ), so
 * on WordPress versions without the Abilities API nothing is registered and the
 * plugin behaves exactly as before.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers DadsFam SEO abilities and their category.
 */
class DFSEO_Abilities {

	const CATEGORY = 'dadsfam-seo';

	/**
	 * Hook registration onto the Abilities API actions.
	 */
	public static function init(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/**
	 * Register the shared category.
	 */
	public static function register_category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'DadsFam SEO', 'dadsfam-seo' ),
				'description' => __( 'Analyse pages for SEO and GEO (AI answer engines), rewrite meta, find weak content, audit the site and manage AI-crawler settings.', 'dadsfam-seo' ),
			)
		);
	}

	/**
	 * Permission gate.
	 *
	 * @return bool
	 */
	public static function can_manage(): bool {
		return current_user_can( DFSEO_Operations::capability() );
	}

	/**
	 * Register one ability with shared defaults.
	 *
	 * @param string $name Ability suffix.
	 * @param array  $args Ability arguments plus hint flags.
	 */
	private static function add( string $name, array $args ): void {
		$readonly    = ! empty( $args['_readonly'] );
		$destructive = ! empty( $args['_destructive'] );
		$idempotent  = ! empty( $args['_idempotent'] );
		$instr       = $args['_instructions'] ?? '';
		unset( $args['_readonly'], $args['_destructive'], $args['_idempotent'], $args['_instructions'] );

		$defaults = array(
			'category'            => self::CATEGORY,
			'permission_callback' => array( __CLASS__, 'can_manage' ),
			'output_schema'       => array( 'type' => 'object' ),
			'meta'                => array(
				'show_in_rest' => true,
				'mcp'          => array( 'public' => true ),
				'annotations'  => array(
					'readonly'     => $readonly,
					'destructive'  => $destructive,
					'idempotent'   => $idempotent,
					'instructions' => $instr,
				),
			),
		);

		wp_register_ability( 'dadsfam-seo/' . $name, array_merge( $defaults, $args ) );
	}

	/**
	 * Register every ability.
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		self::add(
			'analyse-post',
			array(
				'label'            => __( 'Analyse a page for SEO and GEO', 'dadsfam-seo' ),
				'description'      => __( 'Analyse a post or page and return its SEO score, its GEO score (how likely AI answer engines are to quote it), and every check — with the failing ones listed heaviest-first so you know what to fix. Optionally test a different focus keyword without saving it.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'       => array( 'type' => 'integer' ),
						'focus_keyword' => array(
							'type'        => 'string',
							'description' => 'Optional keyword to test against instead of the saved one. Nothing is written.',
						),
					),
					'required'   => array( 'post_id' ),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::analyse_post( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'get-post-seo',
			array(
				'label'            => __( 'Get a page\'s SEO settings', 'dadsfam-seo' ),
				'description'      => __( 'Return the SEO title, meta description, focus keyword, schema type, canonical URL, index settings and current scores for one post or page.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer' ),
					),
					'required'   => array( 'post_id' ),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::get_post_seo( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'update-post-seo',
			array(
				'label'            => __( 'Update a page\'s SEO settings', 'dadsfam-seo' ),
				'description'      => __( 'Set the SEO title, meta description, focus keyword, schema type, canonical URL or index settings for a post. Only the fields you pass are changed, and the page is re-scored immediately so the returned scores reflect your edit.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'       => array( 'type' => 'integer' ),
						'seo_title'     => array( 'type' => 'string' ),
						'meta_desc'     => array( 'type' => 'string' ),
						'focus_keyword' => array( 'type' => 'string' ),
						'schema_type'   => array( 'type' => 'string' ),
						'canonical'     => array( 'type' => 'string' ),
						'noindex'       => array( 'type' => 'boolean' ),
						'nofollow'      => array( 'type' => 'boolean' ),
					),
					'required'   => array( 'post_id' ),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::update_post_seo( is_array( $input ) ? $input : array() ),
				'_idempotent'      => true,
				'_instructions'    => 'Show the user the proposed title and description before writing them.',
			)
		);

		self::add(
			'find-weak-content',
			array(
				'label'            => __( 'Find content that needs work', 'dadsfam-seo' ),
				'description'      => __( 'List published content scoring below a threshold, worst first. Choose the "seo" metric for classic search, or "geo" to find pages that AI answer engines are unlikely to quote. Only public content is listed, and pages kept out of search on purpose (noindex, cart, checkout, my account) are left out unless include_hidden is true.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'metric'         => array(
							'type' => 'string',
							'enum' => array( 'seo', 'geo' ),
						),
						'threshold'      => array( 'type' => 'integer' ),
						'limit'          => array( 'type' => 'integer' ),
						'post_type'      => array( 'type' => 'string' ),
						'include_hidden' => array(
							'type'        => 'boolean',
							'description' => 'Also list noindexed pages and the shop\'s cart, checkout and account pages.',
						),
					),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::find_weak_content( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'get-site-overview',
			array(
				'label'            => __( 'Get site SEO and GEO overview', 'dadsfam-seo' ),
				'description'      => __( 'Return how much published content is great, ok or poor, with the site average, for both the SEO score and the GEO score. Counts public content meant to be found: private records, drafts, noindexed pages and the shop\'s cart, checkout and account pages are not in these numbers.', 'dadsfam-seo' ),
				'execute_callback' => static fn() => DFSEO_Operations::get_site_overview(),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'run-site-audit',
			array(
				'label'            => __( 'Run the site SEO audit', 'dadsfam-seo' ),
				'description'      => __( 'Run the built-in site health audit: search visibility, permalinks, what the live homepage sends, a homepage title that says more than the site name, organisation logo, social image, thin tag pages, regional editions, llms.txt and focus keywords.', 'dadsfam-seo' ),
				'execute_callback' => static fn() => DFSEO_Operations::run_site_audit(),
				'_readonly'        => true,
			)
		);

		self::add(
			'get-settings',
			array(
				'label'            => __( 'Get SEO and GEO settings', 'dadsfam-seo' ),
				'description'      => __( 'Return the site-wide SEO settings plus the GEO settings: llms.txt, speakable markup, AI-crawler controls and which AI bots are blocked.', 'dadsfam-seo' ),
				'execute_callback' => static fn() => DFSEO_Operations::get_settings(),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'update-settings',
			array(
				'label'            => __( 'Update SEO and GEO settings', 'dadsfam-seo' ),
				'description'      => __( 'Change site-wide SEO or GEO settings — homepage title and description, schema, Open Graph, breadcrumbs, indexing rules, llms.txt, speakable markup and AI-crawler controls. Only the fields you pass are changed.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'home_title'          => array( 'type' => 'string' ),
						'home_description'    => array( 'type' => 'string' ),
						'separator'           => array( 'type' => 'string' ),
						'schema_org_name'     => array( 'type' => 'string' ),
						'schema_org_type'     => array( 'type' => 'string' ),
						'schema_enable'       => array( 'type' => 'boolean' ),
						'og_enable'           => array( 'type' => 'boolean' ),
						'breadcrumbs_enable'  => array( 'type' => 'boolean' ),
						'noindex_archives'    => array( 'type' => 'boolean' ),
						'noindex_tags'        => array( 'type' => 'boolean' ),
						'noindex_author'      => array( 'type' => 'boolean' ),
						'noindex_paged'       => array( 'type' => 'boolean' ),
						'geo_llms_enable'     => array( 'type' => 'boolean' ),
						'geo_llms_summary'    => array( 'type' => 'string' ),
						'geo_llms_post_count' => array( 'type' => 'integer' ),
						'geo_speakable'       => array( 'type' => 'boolean' ),
						'geo_ai_control'      => array( 'type' => 'boolean' ),
						'geo_ai_mode'         => array(
							'type' => 'string',
							'enum' => array( 'allow', 'block', 'custom' ),
						),
						'ping_engines'        => array( 'type' => 'boolean' ),
						'google_verify'       => array(
							'type'        => 'string',
							'description' => 'Google Search Console HTML-tag code (or the whole tag). A Google HTML-file name (google….html) is served as that file instead.',
						),
						'bing_verify'         => array( 'type' => 'string' ),
						'ai_bots_blocked'     => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::update_settings( is_array( $input ) ? $input : array() ),
				'_idempotent'      => true,
				'_instructions'    => 'Blocking AI crawlers stops your content appearing in AI answers. Confirm with the user before changing the AI-crawler settings.',
			)
		);

		self::add(
			'rescore-content',
			array(
				'label'            => __( 'Re-score content', 'dadsfam-seo' ),
				'description'      => __( 'Recalculate SEO and GEO scores for specific posts, or for the most recently modified content. Use this to fill in GEO scores across a site for the first time. Only public, published content is scored; anything else is skipped and any stray score it had is removed.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'post_ids'  => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
						'limit'     => array( 'type' => 'integer' ),
						'post_type' => array( 'type' => 'string' ),
					),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::rescore( is_array( $input ) ? $input : array() ),
				'_idempotent'      => true,
			)
		);

		self::add(
			'analyse-draft',
			array(
				'label'            => __( 'Test a draft title, description or body before saving', 'dadsfam-seo' ),
				'description'      => __( 'Score a hypothetical version of a page and return the SEO score, GEO score and every failing check, without saving anything. Use this to try a title, meta description, focus keyword or rewritten body first, then write once it scores well.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'       => array(
							'type'        => 'integer',
							'description' => 'Existing post, used for permalink and URL context.',
						),
						'title'         => array( 'type' => 'string' ),
						'meta_desc'     => array( 'type' => 'string' ),
						'focus_keyword' => array( 'type' => 'string' ),
						'content'       => array(
							'type'        => 'string',
							'description' => 'Replacement body HTML to test. Not saved.',
						),
					),
					'required'   => array( 'post_id' ),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::analyse_draft( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
				'_idempotent'      => true,
				'_instructions'    => 'Nothing is written. Follow up with update-post-seo to save a version that scores well.',
			)
		);

		self::add(
			'compare-keywords',
			array(
				'label'            => __( 'Compare candidate focus keywords', 'dadsfam-seo' ),
				'description'      => __( 'Score one page against several candidate focus keywords and rank them best-first, showing which keyword checks each one passes. Nothing is saved and the current keyword is left alone.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'  => array( 'type' => 'integer' ),
						'keywords' => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string' ),
							'description' => 'Two to ten candidates to test.',
						),
					),
					'required'   => array( 'post_id', 'keywords' ),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::compare_keywords( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'get-geo-report',
			array(
				'label'            => __( 'Site-wide GEO report', 'dadsfam-seo' ),
				'description'      => __( 'Sample published content and report which GEO checks the site fails most often, the average GEO score, and the weakest pages. Answers "what should I fix across the whole site" rather than "how is this one page doing".', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'limit'     => array(
							'type'        => 'integer',
							'description' => 'How many recent posts to sample (default 50, max 200).',
						),
						'post_type' => array( 'type' => 'string' ),
					),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::get_geo_report( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'suggest-internal-links',
			array(
				'label'            => __( 'Suggest internal links', 'dadsfam-seo' ),
				'description'      => __( 'Find related published content this page could link to, ranked by relevance to its focus keyword and title, flagging what it already links to.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer' ),
						'keyword' => array( 'type' => 'string' ),
						'title'   => array( 'type' => 'string' ),
					),
					'required'   => array( 'post_id' ),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::suggest_internal_links( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'bulk-update-seo',
			array(
				'label'            => __( 'Update SEO fields on several posts', 'dadsfam-seo' ),
				'description'      => __( 'Apply SEO titles, meta descriptions, focus keywords, schema types or robots flags to many posts in one call, re-scoring each. Rows are applied independently, so one bad post id fails that row rather than the batch.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'posts' => array(
							'type'        => 'array',
							'description' => 'Up to 50 rows, each with post_id plus any fields accepted by update-post-seo.',
							'items'       => array(
								'type'       => 'object',
								'properties' => array(
									'post_id'       => array( 'type' => 'integer' ),
									'seo_title'     => array( 'type' => 'string' ),
									'meta_desc'     => array( 'type' => 'string' ),
									'focus_keyword' => array( 'type' => 'string' ),
									'schema_type'   => array( 'type' => 'string' ),
									'canonical'     => array( 'type' => 'string' ),
									'noindex'       => array( 'type' => 'boolean' ),
									'nofollow'      => array( 'type' => 'boolean' ),
								),
								'required'   => array( 'post_id' ),
							),
						),
					),
					'required'   => array( 'posts' ),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::bulk_update_seo( is_array( $input ) ? $input : array() ),
				'_instructions'    => 'Writes to every listed post. Confirm the list with the user before running it across many pages.',
			)
		);

		self::add(
			'get-indexing-status',
			array(
				'label'            => __( 'Instant indexing status', 'dadsfam-seo' ),
				'description'      => __( 'Report whether IndexNow instant indexing is configured, whether it submits automatically on publish, and what it recently sent to search engines.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'limit' => array( 'type' => 'integer' ),
					),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::get_indexing_status( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
				'_idempotent'      => true,
			)
		);

		self::add(
			'get-regional-editions',
			array(
				'label'            => __( 'Get regional editions (hreflang)', 'dadsfam-seo' ),
				'description'      => __( 'Return the regional editions of this site — the same business on separate country sites, such as a .com and a .co.za — with the hreflang tags its front page carries, and whether each other edition lists the same set. Pass check=true to read the other editions now instead of using the last check.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'check' => array( 'type' => 'boolean' ),
					),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::get_regional_editions( is_array( $input ) ? $input : array() ),
				'_readonly'        => true,
			)
		);

		self::add(
			'set-regional-editions',
			array(
				'label'            => __( 'Set regional editions (hreflang)', 'dadsfam-seo' ),
				'description'      => __( 'Set the regional editions: every country site of the same business, each with its language-region tag (en, en-za, en-gb…) and address, and which one is the x-default. This site must be one of them. The front page then prints the reciprocal hreflang tags, x-default included, with no theme code. Save the identical list on every edition — Google ignores hreflang unless all of them agree. An empty editions list switches it off.', 'dadsfam-seo' ),
				'input_schema'     => array(
					'type'       => 'object',
					'properties' => array(
						'editions'  => array(
							'type'        => 'array',
							'description' => 'Every edition, this site included.',
							'items'       => array(
								'type'       => 'object',
								'properties' => array(
									'lang' => array(
										'type'        => 'string',
										'description' => 'Language, or language-region: en, en-za, af-za.',
									),
									'url'  => array(
										'type'        => 'string',
										'description' => 'The edition\'s home address, e.g. https://example.co.za/',
									),
								),
								'required'   => array( 'lang', 'url' ),
							),
						),
						'x_default' => array(
							'type'        => 'string',
							'description' => 'Address or language tag of the edition shown to everyone else. Empty for none.',
						),
						'same_path' => array(
							'type'        => 'boolean',
							'description' => 'Also tag other pages that have the same address on every edition. Default false: front page only.',
						),
					),
					'required'   => array( 'editions' ),
				),
				'execute_callback' => static fn( $input ) => DFSEO_Operations::set_regional_editions( is_array( $input ) ? $input : array() ),
				'_idempotent'      => true,
				'_instructions'    => 'Use the same editions and x_default on every site in the set. Confirm the list with the user first.',
			)
		);

		/**
		 * Fires after the free SEO abilities are registered, so the PRO add-on
		 * can register its own abilities in the same category.
		 */
		do_action( 'dfseo_register_abilities', self::CATEGORY );
	}
}
