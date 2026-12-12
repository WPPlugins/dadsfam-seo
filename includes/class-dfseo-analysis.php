<?php
/**
 * SEO & Readability Analysis Engine.
 *
 * Analyses a post against its focus keyword and returns a structured
 * score object used by both the meta-box live preview and REST API.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Analysis {

	// ─── Score boundaries ───────────────────────────────────────────────────
	const SCORE_GREAT = 80;
	const SCORE_OK    = 50;
	const SCORE_POOR  = 0;

	// ─── Check weights (total ≈ 100) ────────────────────────────────────────
	const WEIGHTS = [
		// Keyword checks
		'keyword_in_title'          => 9,
		'keyword_in_meta_desc'      => 8,
		'keyword_in_url'            => 6,
		'keyword_in_intro'          => 7,
		'keyword_density'           => 6,
		'keyword_in_h1'             => 5,
		'keyword_in_headings'       => 3,
		'keyword_in_alt'            => 3,

		// Technical
		'title_length'              => 5,
		'meta_desc_length'          => 5,
		'has_h1'                    => 4,
		'has_subheadings'           => 3,
		'content_length'            => 6,
		'has_images'                => 3,
		'all_images_have_alt'       => 3,
		'has_internal_links'        => 4,
		'has_external_links'        => 2,
		'no_keyword_stuffing'       => 3,

		// Readability
		'readability_sentence_len'  => 4,
		'readability_paragraph'     => 3,
		'readability_transition'    => 2,
		'readability_passive'       => 2,
		'readability_fleschkincaid' => 3,

		// GEO — citability in AI answer engines (ChatGPT, AI Overviews, Perplexity…)
		'geo_question_heading'      => 3,
		'geo_has_list_or_table'     => 2,
		'geo_direct_answer'         => 3,
		'geo_has_statistics'        => 3,
		'geo_faq_pairs'             => 3,
		'geo_tldr_summary'          => 2,
		'geo_chunkable'             => 2,
		'geo_entity_definition'     => 2,
	];

	/**
	 * The checks that judge the focus keyword (2.17.3). With no keyword each
	 * counts half its weight, so one analysis with a keyword also gives the
	 * page's score without one.
	 */
	const KEYWORD_CHECKS = array(
		'keyword_in_title',
		'keyword_in_meta_desc',
		'keyword_in_url',
		'keyword_in_intro',
		'keyword_density',
		'keyword_in_h1',
		'keyword_in_headings',
		'keyword_in_alt',
		'no_keyword_stuffing',
		'geo_entity_definition',
	);

	/**
	 * The subset of checks that make up the GEO (Generative Engine
	 * Optimisation) score — how likely an AI answer engine is to quote this
	 * page. Scored separately from the classic SEO score so a page can be
	 * strong for Google and weak for ChatGPT, and you can see which.
	 */
	const GEO_CHECKS = [
		'geo_question_heading',
		'geo_has_list_or_table',
		'geo_direct_answer',
		'geo_has_statistics',
		'geo_faq_pairs',
		'geo_tldr_summary',
		'geo_chunkable',
		'geo_entity_definition',
	];

	/**
	 * What each check is called in the editor's checklist, translatable
	 * (2.17.0). Five GEO checks had no name there and showed their code
	 * ("geo_tldr_summary") instead.
	 *
	 * @since 2.17.0
	 *
	 * @return array<string,string> Check ID => name.
	 */
	public static function check_labels(): array {
		return array(
			'keyword_in_title'          => __( 'Keyword in SEO title', 'dadsfam-seo' ),
			'keyword_in_meta_desc'      => __( 'Keyword in meta description', 'dadsfam-seo' ),
			'keyword_in_url'            => __( 'Keyword in URL/slug', 'dadsfam-seo' ),
			'keyword_in_intro'          => __( 'Keyword in first paragraph', 'dadsfam-seo' ),
			'keyword_density'           => __( 'Keyword density (0.5–2.5%)', 'dadsfam-seo' ),
			'keyword_in_h1'             => __( 'Keyword in H1 heading', 'dadsfam-seo' ),
			'keyword_in_headings'       => __( 'Keyword in subheadings', 'dadsfam-seo' ),
			'keyword_in_alt'            => __( 'Keyword in image alt text', 'dadsfam-seo' ),
			'title_length'              => __( 'SEO title length (40–60 chars)', 'dadsfam-seo' ),
			'meta_desc_length'          => __( 'Meta description length (120–160 chars)', 'dadsfam-seo' ),
			'has_h1'                    => __( 'Has an H1 heading', 'dadsfam-seo' ),
			'has_subheadings'           => __( 'Uses H2/H3 subheadings', 'dadsfam-seo' ),
			'content_length'            => __( 'Content length (600+ words)', 'dadsfam-seo' ),
			'has_images'                => __( 'Contains images', 'dadsfam-seo' ),
			'all_images_have_alt'       => __( 'All images have alt text', 'dadsfam-seo' ),
			'has_internal_links'        => __( 'Has internal links', 'dadsfam-seo' ),
			'has_external_links'        => __( 'Has outbound links', 'dadsfam-seo' ),
			'no_keyword_stuffing'       => __( 'No keyword stuffing', 'dadsfam-seo' ),
			'readability_sentence_len'  => __( 'Average sentence length', 'dadsfam-seo' ),
			'readability_paragraph'     => __( 'Paragraph length', 'dadsfam-seo' ),
			'readability_transition'    => __( 'Transition words used', 'dadsfam-seo' ),
			'readability_passive'       => __( 'Passive voice not overused', 'dadsfam-seo' ),
			'readability_fleschkincaid' => __( 'Flesch reading ease', 'dadsfam-seo' ),
			'geo_question_heading'      => '🤖 ' . __( 'Question-style heading (AI-friendly)', 'dadsfam-seo' ),
			'geo_has_list_or_table'     => '🤖 ' . __( 'Has list or table (AI-citable)', 'dadsfam-seo' ),
			'geo_direct_answer'         => '🤖 ' . __( 'Direct answer in opening', 'dadsfam-seo' ),
			'geo_has_statistics'        => '🤖 ' . __( 'Specific numbers and facts (AI-quotable)', 'dadsfam-seo' ),
			'geo_faq_pairs'             => '🤖 ' . __( 'Questions with short answers', 'dadsfam-seo' ),
			'geo_tldr_summary'          => '🤖 ' . __( 'Key takeaways or a short summary', 'dadsfam-seo' ),
			'geo_chunkable'             => '🤖 ' . __( 'Sections that stand on their own', 'dadsfam-seo' ),
			'geo_entity_definition'     => '🤖 ' . __( 'Says what its subject is', 'dadsfam-seo' ),
		);
	}

	/**
	 * Block-level tags. plain_text() turns each one into a paragraph break so
	 * block boundaries survive even when the markup sits on a single line.
	 */
	const BLOCK_TAGS = 'p|h[1-6]|li|ul|ol|dl|dt|dd|div|section|article|aside|header|footer|nav|main|blockquote|pre|figure|figcaption|table|thead|tbody|tfoot|tr|td|th|caption|details|summary|form|fieldset|address|hr';

	// Transition words (English) - improves readability score
	const TRANSITION_WORDS = [
		'because',
		'therefore',
		'furthermore',
		'however',
		'meanwhile',
		'additionally',
		'consequently',
		'nevertheless',
		'moreover',
		'accordingly',
		'alternatively',
		'similarly',
		'although',
		'despite',
		'whereas',
		'since',
		'while',
		'unless',
		'once',
		'whenever',
		'finally',
		'first',
		'second',
		'third',
		'also',
		'besides',
		'specifically',
		'notably',
		'especially',
		'indeed',
		'generally',
		'particularly',
		'essentially',
		'typically',
	];

	/**
	 * The post meta that makes up a stored score. A post either has all of
	 * it or none of it.
	 */
	const SCORE_KEYS = array( '_dfseo_score', '_dfseo_score_grade', '_dfseo_geo_score', '_dfseo_geo_grade', '_dfseo_word_count' );

	// ─── Boot ───────────────────────────────────────────────────────────────

	public function __construct() {
		add_action( 'save_post', [ $this, 'update_post_score' ], 20 );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_action( 'dfseo_rescore_scored_posts', array( $this, 'rescore_scored_posts' ) );
		add_action( 'dfseo_rescore_post', array( $this, 'rescore_post' ) );
		add_action( 'dfseo_purge_stray_scores', array( __CLASS__, 'purge_stray_scores' ) );
	}

	/**
	 * Re-score one post in the background (used for the front page, whose
	 * score may depend on loading the live page).
	 *
	 * @since 2.13.0
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function rescore_post( $post_id ): void {
		$this->update_post_score( (int) $post_id );
	}

	/**
	 * Delete the stored scores that should never have existed.
	 *
	 * Before 2.13.0 every save of every post type stored a score, so private
	 * records (registrations, invoices, menu items, Customizer drafts,
	 * product variations) all carried a "poor, 0 words" score that dragged
	 * the site average down, and drafts and binned pages kept theirs. Only
	 * published content of a public post type keeps one now. Works in
	 * batches; if a very large site has more left after ten of them, the
	 * rest is cleared in the background.
	 *
	 * @since 2.13.0
	 *
	 * @return int How many posts had a stray score removed.
	 */
	public static function purge_stray_scores(): int {
		global $wpdb;
		$types = DFSEO_Content::scorable_post_types();
		if ( ! $types ) {
			return 0; // Only a filter emptying the list could do this: touch nothing.
		}
		// The SEO Brain's notes on those posts go too: it only reads public,
		// published content, so they would never be used again.
		$keys = array_merge( self::SCORE_KEYS, array( '_dfseo_brain' ) );
		$done = 0;

		$in_keys   = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		$in_status = implode( ', ', array_fill( 0, count( DFSEO_Content::SCORABLE_STATUSES ), '%s' ) );
		$type_sql  = 'p.post_type NOT IN (' . implode( ', ', array_fill( 0, count( $types ), '%s' ) ) . ')';

		for ( $batch = 0; $batch < 10; $batch++ ) {
			$sql = "SELECT DISTINCT m.post_id FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ($in_keys) AND ( p.ID IS NULL OR $type_sql OR p.post_status NOT IN ($in_status) ) LIMIT 1000";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- one-off clean-up after an update; the IN lists are only placeholders, prepared here.
			$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( $sql, array_merge( $keys, $types, DFSEO_Content::SCORABLE_STATUSES ) ) ) );
			if ( ! $ids ) {
				return $done;
			}
			$in_ids = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
			$del    = "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ($in_keys) AND post_id IN ($in_ids)";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- as above; placeholders only, prepared here.
			$wpdb->query( $wpdb->prepare( $del, array_merge( $keys, $ids ) ) );
			foreach ( $ids as $id ) {
				wp_cache_delete( $id, 'post_meta' );
			}
			$done += count( $ids );
		}

		// Still more on a very large site: carry on in the background.
		if ( ! wp_next_scheduled( 'dfseo_purge_stray_scores' ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'dfseo_purge_stray_scores' );
		}
		return $done;
	}

	/**
	 * Delete one post's stored score.
	 *
	 * @since 2.13.0
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function forget_score( int $post_id ): void {
		foreach ( self::SCORE_KEYS as $key ) {
			delete_post_meta( $post_id, $key );
		}
	}

	/**
	 * Re-score, in the background, every post that already has a score.
	 *
	 * Runs after an update that changes how pages are scored, so the numbers
	 * on the dashboard and in the post lists follow the new rules straight
	 * away instead of waiting for each page to be saved again. It works
	 * through the site 25 posts at a time, one batch a minute, so no visitor
	 * or editor ever waits on it.
	 *
	 * @since 2.11.3
	 *
	 * @param int $page Which batch of 25 to score, counting from 1.
	 * @return void
	 */
	public function rescore_scored_posts( $page = 1 ): void {
		$page = max( 1, (int) $page );
		// 2.19.0: a batch that would run out of memory waits and tries again.
		if ( ! DFSEO_Memory::enough( 'score refresh', 8, 'dfseo_rescore_scored_posts', array( $page ) ) ) {
			return;
		}
		$types = DFSEO_Content::scorable_post_types();
		if ( ! $types ) {
			return;
		}
		// Public, published content only (2.13.0). This used to walk every
		// post type and status, re-scoring private records as well.
		$query = new WP_Query(
			array(
				'post_type'              => $types,
				'post_status'            => DFSEO_Content::SCORABLE_STATUSES,
				'posts_per_page'         => 25,
				'paged'                  => $page,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'meta_key'               => '_dfseo_score', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Background batch of 25, run once after an update.
				'update_post_term_cache' => false,
			)
		);

		foreach ( $query->posts as $scored_id ) {
			$this->update_post_score( (int) $scored_id );
		}

		if ( $page < (int) $query->max_num_pages ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'dfseo_rescore_scored_posts', array( $page + 1 ) );
		}
	}

	/**
	 * Both analysis endpoints report on one specific post, so the caller must
	 * be able to edit THAT post.
	 *
	 * `edit_posts` on its own only means "this user may write posts somewhere";
	 * a Contributor or a multi-author site's author would have passed it and
	 * been able to read back the title, description and content-derived
	 * findings of a private or someone else's draft. `edit_post` asks the
	 * question that actually matters, and it honours whatever any role or
	 * membership plugin has decided about that individual post.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return bool|WP_Error
	 */
	public static function rest_can_edit_requested_post( $request ) {
		$post_id = $request instanceof WP_REST_Request ? absint( $request->get_param( 'post_id' ) ) : 0;

		if ( ! $post_id || ! get_post( $post_id ) ) {
			return new WP_Error(
				'dfseo_no_post',
				__( 'That post could not be found.', 'dadsfam-seo' ),
				[ 'status' => 404 ]
			);
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error(
				'dfseo_cannot_edit',
				__( 'You are not allowed to analyse this post.', 'dadsfam-seo' ),
				[ 'status' => rest_authorization_required_code() ]
			);
		}

		return true;
	}

	public function register_rest_routes(): void {
		register_rest_route(
			'dfseo/v1',
			'/analyse',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'rest_analyse' ],
				'permission_callback' => [ __CLASS__, 'rest_can_edit_requested_post' ],
				'args'                => [
					'post_id'       => [
						'type'     => 'integer',
						'required' => true,
					],
					'focus_keyword' => [
						'type'    => 'string',
						'default' => '',
					],
					'title'         => [
						'type'    => 'string',
						'default' => '',
					],
					'meta_desc'     => [
						'type'    => 'string',
						'default' => '',
					],
					'content'       => array( 'type' => 'string' ),
					'post_title'    => array( 'type' => 'string' ),
					'featured_id'   => array( 'type' => 'integer' ),
					'gallery_ids'   => array( 'type' => 'string' ),
				],
			]
		);

		register_rest_route(
			'dfseo/v1',
			'/link-suggestions',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'rest_link_suggestions' ],
				'permission_callback' => [ __CLASS__, 'rest_can_edit_requested_post' ],
				'args'                => [
					'post_id' => [
						'type'     => 'integer',
						'required' => true,
					],
					'keyword' => [
						'type'    => 'string',
						'default' => '',
					],
					'title'   => [
						'type'    => 'string',
						'default' => '',
					],
				],
			]
		);
	}

	/**
	 * Suggest existing published posts/pages to link to from the current post.
	 * Relevance: focus keyword match > title-word overlap. Free feature.
	 */
	public function rest_link_suggestions( WP_REST_Request $request ): WP_REST_Response {
		$post_id = (int) $request['post_id'];
		$keyword = sanitize_text_field( (string) $request['keyword'] );
		$title   = sanitize_text_field( (string) $request['title'] );

		// Build search terms from the focus keyword and title words.
		$terms                          = [];
		if ( $keyword !== '' ) $terms[] = $keyword;
		if ( $title !== '' ) {
			// pull meaningful words (4+ chars) from the title
			$stop = [ 'the','and','for','with','your','from','that','this','have','how','what','why','when','will','best','are','you' ];
			foreach ( preg_split( '/\s+/', strtolower( $title ) ) as $w ) {
				$w = preg_replace( '/[^a-z0-9]/', '', $w );
				if ( strlen( $w ) >= 4 && ! in_array( $w, $stop, true ) ) $terms[] = $w;
			}
		}
		$terms = array_slice( array_unique( $terms ), 0, 6 );

		if ( empty( $terms ) ) {
			return new WP_REST_Response(
				[
					'suggestions' => [],
					'reason'      => 'no_terms',
				],
				200
			);
		}

		// Current post permalink so we can detect existing links.
		$current_content = (string) get_post_field( 'post_content', $post_id );

		$scored = [];
		// Public content only, and never the shop's machinery (cart,
		// checkout, account): nobody should be told to link to their cart.
		// The old list also kept attachments in by mistake (unset() by name
		// on a list that had already been renumbered).
		$types = DFSEO_Content::query_post_types();

		foreach ( $terms as $i => $term ) {
			$q = new WP_Query(
				[
					'post_type'           => $types,
					'post_status'         => 'publish',
					's'                   => $term,
					'posts_per_page'      => 8,
					'post__not_in'        => array_merge( [ $post_id ], DFSEO_Content::hidden_ids() ),
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
					'orderby'             => 'relevance',
				]
			);
			foreach ( $q->posts as $p ) {
				$url = get_permalink( $p->ID );
				if ( ! isset( $scored[ $p->ID ] ) ) {
					$already          = ( $url && strpos( $current_content, $url ) !== false );
					$scored[ $p->ID ] = [
						'id'             => $p->ID,
						'title'          => html_entity_decode( get_the_title( $p->ID ), ENT_QUOTES, 'UTF-8' ),
						'url'            => $url,
						'type'           => get_post_type( $p->ID ),
						'already_linked' => $already,
						'score'          => 0,
						'matched'        => [],
					];
				}
				// earlier terms (focus keyword first) weigh more
				$scored[ $p->ID ]['score']    += ( 10 - $i );
				$scored[ $p->ID ]['matched'][] = $term;
			}
			wp_reset_postdata();
		}

		// Sort: not-yet-linked first, then by score
		usort(
			$scored,
			static function ( $a, $b ) {
				if ( $a['already_linked'] !== $b['already_linked'] ) {
					return $a['already_linked'] ? 1 : -1;
				}
				return $b['score'] <=> $a['score'];
			}
		);

		$out = array_slice( array_values( $scored ), 0, 8 );
		foreach ( $out as &$o ) {
			$o['matched'] = array_values( array_unique( $o['matched'] ) );
		}

		return new WP_REST_Response(
			[
				'suggestions' => $out,
				'terms'       => $terms,
			],
			200
		);
	}

	public function rest_analyse( WP_REST_Request $request ): WP_REST_Response {
		$post_id   = (int) $request['post_id'];
		$overrides = array(
			'focus_keyword' => sanitize_text_field( $request['focus_keyword'] ),
			'title'         => sanitize_text_field( $request['title'] ),
			'meta_desc'     => sanitize_textarea_field( $request['meta_desc'] ),
		);
		// Anything not sent is read from the saved post. Content used to
		// default to an empty string, so a call without it scored a blank page.
		if ( null !== $request->get_param( 'content' ) ) {
			$overrides['content'] = wp_kses_post( $request->get_param( 'content' ) );
		}
		if ( null !== $request->get_param( 'post_title' ) ) {
			$overrides['post_title'] = sanitize_text_field( $request->get_param( 'post_title' ) );
		}
		if ( null !== $request->get_param( 'featured_id' ) ) {
			$overrides['featured_id'] = absint( $request->get_param( 'featured_id' ) );
		}
		if ( null !== $request->get_param( 'gallery_ids' ) ) {
			$overrides['gallery_ids'] = sanitize_text_field( $request->get_param( 'gallery_ids' ) );
		}
		$result = $this->analyse_post( $post_id, $overrides );
		return new WP_REST_Response( $result, 200 );
	}

	// ─── Main analysis method ───────────────────────────────────────────────

	/**
	 * Analyse a post and return the full result array.
	 *
	 * @param int   $post_id       Post ID.
	 * @param array $override_data Optional overrides (for live AJAX preview).
	 * @return array
	 */
	public function analyse_post( int $post_id, array $override_data = [] ): array {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return $this->empty_result();
		}

		// Gather data
		$focus_kw  = $override_data['focus_keyword'] ?? (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true );
		$seo_title = $override_data['title']         ?? (string) get_post_meta( $post_id, '_dfseo_title', true );
		$seo_desc  = $override_data['meta_desc']     ?? (string) get_post_meta( $post_id, '_dfseo_meta_desc', true );
		$content   = $override_data['content']       ?? $post->post_content;

		// 2.13.0: a front page laid out by the theme (front-page.php or a block
		// template) has little or nothing in the editor, so scoring the editor
		// scored an empty page: about 34 for a full landing page. When the
		// editor holds less than a short page's worth of words, the page is
		// judged by what visitors actually get, read from the live homepage.
		$source      = 'editor';
		$source_note = '';
		$rendered    = false;
		if ( DFSEO_Content::front_page_id() === $post_id && 'publish' === $post->post_status ) {
			$editor_words = $this->word_count( self::plain_text( (string) $content ) );
			if ( $editor_words < DFSEO_Content::FRONT_MIN_WORDS ) {
				$live = DFSEO_Content::front_page_html( empty( $override_data['no_fetch'] ) );
				if ( '' !== $live && $this->word_count( self::plain_text( $live ) ) > $editor_words ) {
					$content     = $live;
					$rendered    = true;
					$source      = 'rendered';
					$source_note = __( 'This page is built by your theme, so it is scored from the live page as visitors see it, not only from the editor.', 'dadsfam-seo' );
				} elseif ( DFSEO_Content::theme_builds_front_page() ) {
					$source_note = __( 'This page is built by your theme — scored from the editor only, because the live page could not be read just now. The real page probably scores higher.', 'dadsfam-seo' );
				}
			}
		}

		// The theme prints the page's H1, not the content. Nearly every theme
		// shows the post title as the H1 on a single post, page or product,
		// and WooCommerce always does on a product. Before 2.11.3 only the
		// content was searched for an H1, so a page laid out the right way
		// (title as the H1, H2s below it) failed both H1 checks, while one
		// with an extra H1 typed into the content was told it had "exactly
		// one H1" when the live page showed two.
		$post_title = $override_data['post_title'] ?? (string) $post->post_title;
		if ( 'auto-draft' === $post->post_status && ! isset( $override_data['post_title'] ) ) {
			$post_title = ''; // An unsaved post's stored title is the "Auto Draft" placeholder.
		}
		$title_is_h1 = '' !== trim( wp_strip_all_tags( $post_title ) )
			&& (int) get_option( 'page_on_front' ) !== $post_id;

		/**
		 * Whether the theme prints the post title as the page's H1 heading.
		 *
		 * True for nearly every theme on single posts, pages and products.
		 * The static front page is left out by default, because themes often
		 * hide its title and lead with a heading of their own.
		 *
		 * @since 2.11.3
		 *
		 * @param bool    $title_is_h1 Whether the title counts as the page's H1.
		 * @param WP_Post $post        The post being analysed.
		 */
		$title_is_h1 = (bool) apply_filters( 'dfseo_title_is_h1', $title_is_h1, $post );
		if ( $rendered ) {
			$title_is_h1 = false; // The live page already carries its real H1.
		}

		// Derived helpers. Everything a keyword is compared against goes
		// through the same normalise_text() as the keyword itself: WordPress
		// saves "&" as "&amp;" and pasted text carries curly apostrophes, so
		// comparing raw strings meant a keyword with "&" or "'" could never
		// match its own title.
		// The static front page lives at the bare domain — its slug never
		// appears in its address, so it must not be judged as if it did.
		$is_front_page = 'page' === get_option( 'show_on_front' )
			&& (int) get_option( 'page_on_front' ) === $post_id;

		// The title people see in Google: the page's own SEO title, or the
		// site's title template filled in, variables and all (2.17.0). The
		// length check measured the raw SEO title field, so a page with no
		// title of its own was "too short (0 chars)" while Google showed a
		// good one, and "Title %sep% %sitename%" counted its variables.
		$shown_title = $this->shown_title( $post, (string) $seo_title, (string) $post_title, $is_front_page );

		// The front page is judged by what Google shows for it (2.17.3): with
		// no title or description of its own, the Homepage Title and
		// Description settings. "Home" never shows, so a keyword in the
		// Homepage Title was told it was missing from the title.
		if ( $is_front_page && '' === trim( wp_strip_all_tags( (string) $seo_desc ) ) ) {
			$seo_desc = (string) get_option( 'dfseo_home_description', '' );
		}

		$kw          = self::normalise_text( trim( $focus_kw ) );
		$has_kw      = $kw !== '';
		$plain_title = self::normalise_text( wp_strip_all_tags( $is_front_page ? $shown_title : ( $seo_title ?: $post->post_title ) ) );
		$plain_desc  = self::normalise_text( wp_strip_all_tags( $seo_desc ) );
		$plain_url   = strtolower( urldecode( get_permalink( $post_id ) ) );
		// A draft's permalink is still ?p=123, which would fail the URL check
		// on every unpublished post. Judge the slug WordPress will use instead.
		$plain_slug = strtolower( urldecode( '' !== (string) $post->post_name ? (string) $post->post_name : sanitize_title( (string) $post->post_title ) ) );
		if ( '' !== $plain_slug && ! $is_front_page ) {
			$plain_url .= ' /' . $plain_slug . '/';
		}
		$plain_content_raw = $content;
		$plain_content     = self::normalise_text( self::plain_text( $content ) );
		$word_count        = $this->word_count( $plain_content );
		$sentences         = $this->get_sentences( $plain_content );
		$paragraphs        = $this->get_paragraphs( $plain_content );

		// DOM parse for heading/image checks
		$dom   = $this->get_dom( $content );
		$h1s   = $dom ? $dom->getElementsByTagName( 'h1' ) : null;
		$h2s   = $dom ? $dom->getElementsByTagName( 'h2' ) : null;
		$h3s   = $dom ? $dom->getElementsByTagName( 'h3' ) : null;
		$imgs  = $dom ? $dom->getElementsByTagName( 'img' ) : null;
		$links = $dom ? $dom->getElementsByTagName( 'a' )   : null;

		$page_h1s = array();
		if ( $title_is_h1 ) {
			$page_h1s[] = $post_title;
		}
		if ( $h1s ) {
			foreach ( $h1s as $h1_node ) {
				$page_h1s[] = $h1_node->nodeValue; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMNode property, named by PHP.
			}
		}

		// Every image the page shows: the content's own, plus the featured
		// image and a product's gallery. Only content images used to count,
		// so a product with a photo was told to "add images", and the alt
		// text on its photo was never checked at all.
		$page_imgs = self::page_images( $post, $imgs, $override_data );

		$first_para = $this->get_first_paragraph_text( $plain_content_raw );

		$checks  = [];
		$total_w = 0;
		$total_s = 0;

		foreach ( self::WEIGHTS as $id => $weight ) {
			$result        = $this->run_check(
				$id,
				$weight,
				compact(
					'kw',
					'has_kw',
					'plain_title',
					'plain_desc',
					'plain_url',
					'plain_content',
					'word_count',
					'sentences',
					'paragraphs',
					'h1s',
					'h2s',
					'h3s',
					'imgs',
					'links',
					'first_para',
					'seo_title',
					'seo_desc',
					'focus_kw',
					'dom',
					'page_h1s',
					'page_imgs',
					'title_is_h1',
					'is_front_page',
					'shown_title'
				)
			);
			$checks[ $id ] = $result;
			$total_w      += $weight;
			$total_s      += $result['score'];
		}

		$raw_score = $total_w > 0 ? (int) round( ( $total_s / $total_w ) * 100 ) : 0;
		$raw_score = max( 0, min( 100, $raw_score ) );

		// GEO score — how quotable this page is to an AI answer engine. Scored
		// from the geo_* checks only, so a page can be strong for Google and
		// weak for ChatGPT and you can see exactly which.
		$geo_w = 0;
		$geo_s = 0;
		foreach ( self::GEO_CHECKS as $geo_id ) {
			if ( ! isset( $checks[ $geo_id ] ) ) {
				continue;
			}
			$geo_w += (float) $checks[ $geo_id ]['weight'];
			$geo_s += (float) $checks[ $geo_id ]['score'];
		}
		$geo_score = $geo_w > 0 ? (int) round( ( $geo_s / $geo_w ) * 100 ) : 0;
		$geo_score = max( 0, min( 100, $geo_score ) );

		$readability = $this->compute_readability_score( $sentences, $plain_content );

		return [
			'has_keyword'       => $has_kw,
			'focus_keyword'     => $focus_kw,
			'seo_score'         => $raw_score,
			'seo_grade'         => $this->grade( $raw_score ),
			'geo_score'         => $geo_score,
			'geo_grade'         => $this->grade( $geo_score ),
			'readability_score' => $readability['score'],
			'readability_grade' => $this->grade( $readability['score'] ),
			'word_count'        => $word_count,
			'checks'            => $checks,
			'readability_data'  => $readability,
			// Where the page's text came from: 'editor', or 'rendered' for a
			// theme-built front page read from the live site (2.13.0).
			'source'            => $source,
			'source_note'       => $source_note,
		];
	}

	// ─── Individual check runner ────────────────────────────────────────────

	private function run_check( string $id, int $weight, array $d ): array {
		$kw     = $d['kw'];
		$has_kw = $d['has_kw'];
		$result = null;

		switch ( $id ) {

			case 'keyword_in_title':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				$found = self::kw_match( $d['plain_title'], $kw );
				if ( 1 === $found ) {
					// Every word that matters, not the phrase as typed ("SSL
					// Certificates Explained" for "what is an ssl certificate").
					$result = array(
						'id'      => $id,
						'score'   => 0.75 * $weight,
						'weight'  => $weight,
						'status'  => 'ok',
						/* translators: %s: the focus keyword. */
						'message' => sprintf( __( 'The SEO title has the words of "%s", not the phrase itself. That counts; the phrase as people type it, near the start, counts a little more.', 'dadsfam-seo' ), esc_html( $kw ) ),
					);
					break;
				}
				$ok     = 2 === $found;
				$result = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? sprintf( /* translators: %s: the focus keyword. */ __( 'Focus keyword "%s" found in SEO title.', 'dadsfam-seo' ), esc_html( $kw ) )
						: sprintf( /* translators: %s: the focus keyword. */ __( 'Add the focus keyword "%s" to the SEO title.', 'dadsfam-seo' ), esc_html( $kw ) )
				);
				break;

			case 'keyword_in_meta_desc':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				$ok     = ! empty( $d['plain_desc'] ) && self::kw_match( $d['plain_desc'], $kw ) > 0;
				$result = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? sprintf( __( 'Focus keyword found in meta description.', 'dadsfam-seo' ) )
						: sprintf( __( 'Add the focus keyword to the meta description.', 'dadsfam-seo' ) )
				);
				break;

			case 'keyword_in_url':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				// Compare against the keyword cleaned exactly the way WordPress
				// cleans a slug. Before, "WordPress 7.1.2" was looked for as
				// "wordpress-7.1.2" — but slugs never keep dots, so the real
				// slug "wordpress-7-1-2" could never match. The same went for
				// apostrophes, "&" and accented letters.
				$kw_slug = strtolower( urldecode( sanitize_title( $kw ) ) );
				$ok      = '' !== $kw_slug && false !== strpos( $d['plain_url'], $kw_slug );
				if ( ! $ok ) {
					$ok = false !== strpos( $d['plain_url'], rawurlencode( $kw ) ) || false !== strpos( $d['plain_url'], str_replace( ' ', '-', $kw ) );
				}
				if ( ! $ok ) {
					// Slugs drop the small words: what-is-ssl-certificate uses
					// "what is an ssl certificate" (2.17.0).
					$ok = self::kw_match( $d['plain_url'], $kw, 'order' ) > 0;
				}
				if ( ! $ok && ! empty( $d['is_front_page'] ) ) {
					// The home page's address is the domain itself. There is
					// no slug to change, so there is nothing to fix here.
					$result = array(
						'id'      => $id,
						'score'   => 0.5 * $weight,
						'weight'  => $weight,
						'status'  => 'na',
						'message' => __( 'This is your home page, so its address is just your domain name. There is no slug to change, so nothing to do here.', 'dadsfam-seo' ),
					);
					break;
				}
				$result = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? __( 'Focus keyword appears in the URL slug.', 'dadsfam-seo' )
						: __( 'Consider including the focus keyword in the URL/slug.', 'dadsfam-seo' )
				);
				break;

			case 'keyword_in_intro':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				// One sentence with every word that matters counts: "An SSL
				// certificate is…" opens a page for "what is an ssl certificate".
				$ok     = self::kw_match( (string) $d['first_para'], $kw, 'sentence' ) > 0;
				$result = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? __( 'Focus keyword used in the opening paragraph. Great!', 'dadsfam-seo' )
						: __( 'Use the focus keyword in the first paragraph of your content.', 'dadsfam-seo' )
				);
				break;

			case 'keyword_density':
				// A question keyword is not repeated word for word in good
				// writing ("what is an ssl certificate"); counting it would
				// only push people to stuff it in (2.17.0).
				if ( ! $has_kw || $d['word_count'] < 50 ) { return $this->na_check( $id, $weight ); }
				if ( self::is_question_kw( $kw ) ) {
					return $this->na_check( $id, $weight, __( 'Not counted for a question: good writing answers it rather than repeating it word for word.', 'dadsfam-seo' ) );
				}
				$content_words = $d['word_count'];
				// "web design in Cape Town" counts for "web design cape town",
				// and density is uses per hundred words, as every other SEO
				// tool counts it (2.17.0). Multiplying by the keyword's own
				// length called two uses of "business email" in 120 words
				// keyword stuffing.
				$kw_count = self::count_phrase( $d['plain_content'], $kw );
				$density  = $content_words > 0 ? ( $kw_count / $content_words ) * 100 : 0;
				if ( $density >= 0.5 && $density <= 2.5 ) {
					$msg   = sprintf( /* translators: %.1f: keyword density, in per cent. */ __( 'Keyword density is %.1f%% — perfect range (0.5–2.5%%).', 'dadsfam-seo' ), $density );
					$score = 1.0;
				} elseif ( $density < 0.5 ) {
					$msg   = sprintf( /* translators: %.1f: keyword density, in per cent. */ __( 'Keyword density is %.1f%% — use the keyword a bit more in your content.', 'dadsfam-seo' ), $density );
					$score = 0.5;
				} else {
					$msg   = sprintf( /* translators: %.1f: keyword density, in per cent. */ __( 'Keyword density is %.1f%% — you may be keyword stuffing. Aim for 0.5–2.5%%.', 'dadsfam-seo' ), $density );
					$score = 0.2;
				}
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'keyword_in_h1':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				$ok = false;
				foreach ( $d['page_h1s'] as $h1_text ) {
					if ( self::kw_match( wp_strip_all_tags( (string) $h1_text ), $kw ) > 0 ) {
						$ok = true;
						break;
					}
				}
				if ( $ok ) {
					$msg = __( 'Focus keyword found in the H1 heading.', 'dadsfam-seo' );
				} elseif ( $d['title_is_h1'] ) {
					$msg = __( 'Add the focus keyword to the title. Your theme shows the title as the page\'s H1 heading.', 'dadsfam-seo' );
				} else {
					$msg = __( 'Add the focus keyword to the H1 heading for better on-page relevance.', 'dadsfam-seo' );
				}
				$result = $this->check( $id, $weight, $ok, $msg );
				break;

			case 'keyword_in_headings':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				$found = false;
				foreach ( [ $d['h2s'], $d['h3s'] ] as $nodelist ) {
					if ( ! $nodelist ) continue;
					foreach ( $nodelist as $node ) {
						if ( self::kw_match( (string) $node->nodeValue, $kw ) > 0 ) {
							$found = true;
							break 2;
						}
					}
				}
				$result = $this->check(
					$id,
					$weight,
					$found,
					$found
						? __( 'Focus keyword found in a sub-heading (H2/H3).', 'dadsfam-seo' )
						: __( 'Use the focus keyword in at least one H2 or H3 sub-heading.', 'dadsfam-seo' )
				);
				break;

			case 'keyword_in_alt':
				if ( ! $has_kw || empty( $d['page_imgs'] ) ) {
					return $this->na_check( $id, $weight );
				}
				$found = false;
				foreach ( $d['page_imgs'] as $page_img ) {
					if ( self::kw_match( (string) $page_img['alt'], $kw ) > 0 ) {
						$found = true;
						break;
					}
				}
				$result = $this->check(
					$id,
					$weight,
					$found,
					$found
						? __( 'Focus keyword appears in at least one image alt text.', 'dadsfam-seo' )
						: __( 'Add the focus keyword to an image\'s alt text. The featured image counts.', 'dadsfam-seo' )
				);
				break;

			case 'title_length':
				// Google cuts titles by width, not by letters: about 580 pixels
				// of 20px Arial. "Up to 60 characters" is the rule of thumb for
				// that width, so a title of narrow letters that fits is fine at
				// 64, and one of wide capitals can be cut at 55 (2.17.0).
				$shown = wp_strip_all_tags( (string) $d['shown_title'] );
				$len   = mb_strlen( $shown );
				$fits  = class_exists( 'DFSEO_AI_Lang' ) ? DFSEO_AI_Lang::px( $shown ) <= DFSEO_AI_Lang::TITLE_PX : $len <= 60;
				$ok    = $len >= 40 && $fits;
				$mild  = $len > 0 && $len < 70;
				$score = $ok ? 1.0 : ( $mild ? 0.5 : 0.0 );
				if ( $ok ) {
					$msg = $len <= 60
						/* translators: %d: number of characters in the SEO title. */
						? sprintf( __( 'SEO title is %d characters — ideal length.', 'dadsfam-seo' ), $len )
						/* translators: %d: number of characters in the SEO title. */
						: sprintf( __( 'SEO title is %d characters and fits the width Google shows, so it appears in full.', 'dadsfam-seo' ), $len );
				} elseif ( $len < 40 ) {
					/* translators: %d: number of characters in the SEO title. */
					$msg = sprintf( __( 'SEO title is too short (%d chars). Aim for 40–60.', 'dadsfam-seo' ), $len );
				} elseif ( $len <= 60 ) {
					/* translators: %d: number of characters in the SEO title. */
					$msg = sprintf( __( 'SEO title is %d characters, but its letters are wide: Google may cut off the end. Shorten it by a word or two.', 'dadsfam-seo' ), $len );
				} else {
					/* translators: %d: number of characters in the SEO title. */
					$msg = sprintf( __( 'SEO title may be truncated in SERPs (%d chars). Keep it under 60.', 'dadsfam-seo' ), $len );
				}
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'meta_desc_length':
				$len    = mb_strlen( wp_strip_all_tags( $d['seo_desc'] ) );
				$ok     = $len >= 120 && $len <= 160;
				$mild   = $len > 0 && $len < 180;
				$score  = $ok ? 1.0 : ( $mild && $len >= 70 ? 0.5 : 0.0 );
				$msg    = $len === 0
					? __( 'No meta description set. Add one to improve SERP click-through rates.', 'dadsfam-seo' )
					: ( $ok
						? sprintf( /* translators: %d: number of characters in the meta description. */ __( 'Meta description is %d characters — perfect.', 'dadsfam-seo' ), $len )
						: sprintf( /* translators: %d: number of characters in the meta description. */ __( 'Meta description is %d characters. Aim for 120–160.', 'dadsfam-seo' ), $len ) );
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'has_h1':
				$h1_total   = count( $d['page_h1s'] );
				$h1_in_body = $d['h1s'] ? $d['h1s']->length : 0;
				$score      = 1 === $h1_total ? 1.0 : ( $h1_total > 1 ? 0.5 : 0.0 );
				if ( 0 === $h1_total ) {
					$msg = __( 'No H1 heading found. Add one that includes your focus keyword.', 'dadsfam-seo' );
				} elseif ( 1 === $h1_total && $d['title_is_h1'] ) {
					$msg = __( 'Your title is the page\'s only H1 heading — ideal.', 'dadsfam-seo' );
				} elseif ( 1 === $h1_total ) {
					$msg = __( 'Page has exactly one H1 heading — ideal.', 'dadsfam-seo' );
				} elseif ( $d['title_is_h1'] && $h1_in_body > 0 ) {
					$msg = __( 'Your theme already shows the title as the H1 heading, so the H1 in your content makes two. Change it to an H2.', 'dadsfam-seo' );
				} else {
					$msg = __( 'Page has multiple H1 headings. Use only one H1 per page.', 'dadsfam-seo' );
				}
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'has_subheadings':
				$count  = ( $d['h2s'] ? $d['h2s']->length : 0 ) + ( $d['h3s'] ? $d['h3s']->length : 0 );
				$ok     = $count > 0;
				$result = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? sprintf( /* translators: %d: number of sub-headings. */ _n( 'Found %d sub-heading — great structure.', 'Found %d sub-headings — great structure.', $count, 'dadsfam-seo' ), $count )
						: __( 'Add H2/H3 sub-headings to improve content structure and readability.', 'dadsfam-seo' )
				);
				break;

			case 'content_length':
				$wc = $d['word_count'];
				if ( $wc >= 900 )       { $score = 1.0; $msg = sprintf( /* translators: %d: number of words. */ __( 'Excellent content length: %d words.', 'dadsfam-seo' ), $wc ); }
				elseif ( $wc >= 600 )   { $score = 0.85; $msg = sprintf( /* translators: %d: number of words. */ __( 'Good content length: %d words.', 'dadsfam-seo' ), $wc ); }
				elseif ( $wc >= 300 )   { $score = 0.6; $msg = sprintf( /* translators: %d: number of words. */ __( 'Content is %d words — aim for 600+ for better rankings.', 'dadsfam-seo' ), $wc ); }
				else                    { $score = 0.2; $msg = sprintf( /* translators: %d: number of words. */ __( 'Content is too thin: %d words. Add more depth.', 'dadsfam-seo' ), $wc ); }
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'has_images':
				$count   = count( $d['page_imgs'] );
				$in_body = $d['imgs'] ? $d['imgs']->length : 0;
				$ok      = $count > 0;
				if ( ! $ok ) {
					$msg = __( 'Add images to make your content more engaging. A featured image counts.', 'dadsfam-seo' );
				} elseif ( $count === $in_body ) {
					$msg = sprintf( /* translators: %d: number of images. */ _n( 'Content includes %d image.', 'Content includes %d images.', $count, 'dadsfam-seo' ), $count );
				} elseif ( in_array( 'gallery', array_column( $d['page_imgs'], 'from' ), true ) ) {
					/* translators: %d: number of images the page shows, including the product photos. */
					$msg = sprintf( _n( 'The page shows %d image, counting the product photos.', 'The page shows %d images, counting the product photos.', $count, 'dadsfam-seo' ), $count );
				} else {
					/* translators: %d: number of images the page shows, including the featured image. */
					$msg = sprintf( _n( 'The page shows %d image, counting the featured image.', 'The page shows %d images, counting the featured image.', $count, 'dadsfam-seo' ), $count );
				}
				$result = $this->check( $id, $weight, $ok, $msg );
				break;

			case 'all_images_have_alt':
				if ( empty( $d['page_imgs'] ) ) {
					return $this->na_check( $id, $weight );
				}
				$missing = 0;
				foreach ( $d['page_imgs'] as $page_img ) {
					if ( '' === trim( $page_img['alt'] ) ) {
						++$missing;
					}
				}
				$ok     = 0 === $missing;
				$score  = $ok ? 1.0 : max( 0, 1 - ( $missing / count( $d['page_imgs'] ) ) ) * 0.5;
				$msg    = $ok
					? __( 'All images have alt text — great for accessibility and SEO.', 'dadsfam-seo' )
					: sprintf( /* translators: %d: number of images without alt text. */ _n( '%d image is missing alt text.', '%d images are missing alt text.', $missing, 'dadsfam-seo' ), $missing );
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'has_internal_links':
				$int = 0;
				if ( $d['links'] ) {
					foreach ( $d['links'] as $a ) {
						// Relative links (href="/shop/") and absolute links to
						// this site both count. "This site" is judged by host,
						// so www./non-www and http/https variants of the same
						// address are internal, and a look-alike domain such as
						// example.com.evil.net is not.
						if ( 'internal' === self::link_kind( (string) $a->getAttribute( 'href' ) ) ) $int++;
					}
				}
				$ok     = $int > 0;
				$result = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? sprintf( /* translators: %d: number of internal links. */ _n( 'Content has %d internal link.', 'Content has %d internal links.', $int, 'dadsfam-seo' ), $int )
						: __( 'Add internal links to related content to improve crawlability.', 'dadsfam-seo' )
				);
				break;

			case 'has_external_links':
				$ext = 0;
				if ( $d['links'] ) {
					foreach ( $d['links'] as $a ) {
						if ( 'external' === self::link_kind( (string) $a->getAttribute( 'href' ) ) ) $ext++;
					}
				}
				$ok     = $ext > 0;
				$result = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? sprintf( /* translators: %d: number of external links. */ _n( 'Content has %d external link.', 'Content has %d external outbound links.', $ext, 'dadsfam-seo' ), $ext )
						: __( 'Consider linking to authoritative external sources to add credibility.', 'dadsfam-seo' )
				);
				break;

			case 'no_keyword_stuffing':
				if ( ! $has_kw || $d['word_count'] < 50 ) { return $this->na_check( $id, $weight ); }
				$kw_count = self::count_kw( $d['plain_content'], $kw );
				$ok       = $kw_count <= 8 || ( $kw_count / $d['word_count'] ) < 0.03;
				$result   = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? __( 'Keyword usage looks natural, no stuffing detected.', 'dadsfam-seo' )
						: sprintf( /* translators: %d: number of times the keyword appears. */ __( 'Keyword appears %d times — reduce repetition to avoid a keyword-stuffing penalty.', 'dadsfam-seo' ), $kw_count )
				);
				break;

			case 'readability_sentence_len':
				if ( empty( $d['sentences'] ) ) { return $this->na_check( $id, $weight ); }
				$long   = array_filter( $d['sentences'], fn( $s ) => $this->word_count( $s ) > 20 );
				$pct    = count( $d['sentences'] ) > 0 ? count( $long ) / count( $d['sentences'] ) : 0;
				$ok     = $pct < 0.25;
				$score  = $ok ? 1.0 : ( $pct < 0.5 ? 0.5 : 0.0 );
				$msg    = $ok
					? __( 'Sentence length is good — most sentences are easy to read.', 'dadsfam-seo' )
					: sprintf( /* translators: %.0f: share of sentences that are too long, in per cent. */ __( '%.0f%% of sentences are too long. Aim to keep sentences under 20 words.', 'dadsfam-seo' ), $pct * 100 );
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'readability_paragraph':
				if ( empty( $d['paragraphs'] ) ) { return $this->na_check( $id, $weight ); }
				$long   = array_filter( $d['paragraphs'], fn( $p ) => $this->word_count( $p ) > 150 );
				$ok     = count( $long ) === 0;
				$result = $this->check(
					$id,
					$weight,
					$ok,
					$ok
						? __( 'Paragraph length is manageable — great for readability.', 'dadsfam-seo' )
						: sprintf( /* translators: %d: number of long paragraphs. */ _n( '%d paragraph is very long. Break it up for better readability.', '%d paragraphs are very long. Break them up.', count( $long ), 'dadsfam-seo' ), count( $long ) )
				);
				break;

			case 'readability_transition':
				if ( $d['word_count'] < 100 ) { return $this->na_check( $id, $weight ); }
				$sentence_count  = count( $d['sentences'] );
				$with_transition = 0;
				// Whole words only. A plain substring search counted "concept"
				// and "concern" as "once", "seconds" as "second" and
				// "third-party" as "third", flattering the score. The optional
				// "ly" keeps "firstly", "secondly" and "thirdly" counting.
				$transition_re = '/\b(?:' . implode( '|', array_map( 'preg_quote', self::TRANSITION_WORDS ) ) . ')(?:ly)?\b(?!-)/iu';
				foreach ( $d['sentences'] as $s ) {
					$first_words = implode( ' ', array_slice( (array) preg_split( '/\s+/u', trim( $s ) ), 0, 4 ) );
					if ( preg_match( $transition_re, $first_words ) ) { $with_transition++; }
				}
				$pct    = $sentence_count > 0 ? $with_transition / $sentence_count : 0;
				$ok     = $pct >= 0.3;
				$score  = $ok ? 1.0 : ( $pct >= 0.1 ? 0.5 : 0.0 );
				$msg    = $ok
					? sprintf( /* translators: %.0f: share of sentences that use transition words, in per cent. */ __( 'Good use of transition words (%.0f%% of sentences).', 'dadsfam-seo' ), $pct * 100 )
					: sprintf( /* translators: %.0f: share of sentences that use transition words, in per cent. */ __( 'Only %.0f%% of sentences use transition words. Aim for 30%% for better flow.', 'dadsfam-seo' ), $pct * 100 );
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'readability_passive':
				$passive_indicators = [ ' was ', ' were ', ' been ', ' being ', ' is being ', ' are being ', ' were being ', ' has been ', ' have been ', ' will be ' ];
				$passive_count      = 0;
				foreach ( $d['sentences'] as $s ) {
					foreach ( $passive_indicators as $pi ) {
						if ( stripos( $s, $pi ) !== false ) { $passive_count++; break; }
					}
				}
				$sentence_count = count( $d['sentences'] );
				$pct            = $sentence_count > 0 ? $passive_count / $sentence_count : 0;
				$ok             = $pct < 0.1;
				$score          = $ok ? 1.0 : ( $pct < 0.2 ? 0.6 : 0.2 );
				$msg            = $ok
					? __( 'Great — minimal passive voice detected.', 'dadsfam-seo' )
					: sprintf( /* translators: %.0f: share of sentences in the passive voice, in per cent. */ __( '%.0f%% passive voice sentences detected. Use active voice more often.', 'dadsfam-seo' ), $pct * 100 );
				$result         = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			case 'readability_fleschkincaid':
				$fk = $this->flesch_kincaid( $d['plain_content'] );
				if ( $fk >= 60 ) {
					$score = 1.0;
					/* translators: %.0f: Flesch Reading Ease score. */
					$msg = sprintf( __( 'Flesch Reading Ease: %.0f — easy to read.', 'dadsfam-seo' ), $fk );
				} elseif ( $fk >= 30 ) {
					$score = 0.6;
					/* translators: %.0f: Flesch Reading Ease score. */
					$msg = sprintf( __( 'Flesch Reading Ease: %.0f — moderately difficult. Simplify sentence structure.', 'dadsfam-seo' ), $fk );
				} else {
					$score = 0.2;
					/* translators: %.0f: Flesch Reading Ease score. */
					$msg = sprintf( __( 'Flesch Reading Ease: %.0f — very difficult to read. Shorten sentences and use simpler words.', 'dadsfam-seo' ), $fk );
				}
				$result = [
					'id'      => $id,
					'score'   => $score * $weight,
					'weight'  => $weight,
					'status'  => $this->score_to_status( $score ),
					'message' => $msg,
				];
				break;

			// ── GEO checks ──────────────────────────────────────────────────
			case 'geo_question_heading':
				$found = false;
				foreach ( [ $d['h2s'], $d['h3s'] ] as $nodelist ) {
					if ( ! $nodelist ) continue;
					foreach ( $nodelist as $h ) {
						$t = strtolower( trim( $h->textContent ) );
						if ( $t === '' ) continue;
						// question mark, or starts with an interrogative word
						if ( strpos( $t, '?' ) !== false
							|| preg_match( '/^(what|how|why|when|where|who|which|can|does|is|are|should|do)\b/', $t ) ) {
							$found = true; break 2;
						}
					}
				}
				$result = $this->check(
					$id,
					$weight,
					$found,
					$found
						? __( 'Has a question-style heading — AI answer engines love these.', 'dadsfam-seo' )
						: __( 'Add a question-style heading (e.g. "What is…?", "How do I…?"). AI engines pull answers from question-shaped sections.', 'dadsfam-seo' )
				);
				break;

			case 'geo_has_list_or_table':
				$has = false;
				if ( $d['dom'] instanceof DOMDocument ) {
					foreach ( [ 'ul', 'ol', 'table' ] as $tag ) {
						if ( $d['dom']->getElementsByTagName( $tag )->length > 0 ) { $has = true; break; }
					}
				}
				$result = $this->check(
					$id,
					$weight,
					$has,
					$has
						? __( 'Contains a list or table — structured data is highly citable by AI.', 'dadsfam-seo' )
						: __( 'Add a bulleted list, numbered steps, or a comparison table. AI Overviews and Perplexity frequently quote structured content.', 'dadsfam-seo' )
				);
				break;

			case 'geo_direct_answer':
				// First paragraph should be a concise, self-contained answer (≤ ~360 chars)
				$intro = trim( $d['first_para'] ?? '' );
				$len   = mb_strlen( $intro );
				if ( $len === 0 ) {
					$result = $this->check(
						$id,
						$weight,
						false,
						__( 'Open with a short, direct answer in the first paragraph — AI engines quote concise opening summaries.', 'dadsfam-seo' )
					);
				} elseif ( $len <= 360 ) {
					$result = $this->check(
						$id,
						$weight,
						true,
						__( 'Opens with a concise, quotable answer — ideal for AI citations.', 'dadsfam-seo' )
					);
				} else {
					$result = [
						'id'      => $id,
						'score'   => 0.5 * $weight,
						'weight'  => $weight,
						'status'  => 'ok',
						'message' => __( 'Your opening paragraph is long. A tight 2–3 sentence summary up top is easier for AI engines to quote.', 'dadsfam-seo' ),
					];
				}
				break;

			case 'geo_has_statistics':
				// AI answer engines disproportionately quote passages carrying a
				// concrete figure — a percentage, a currency amount, a measured
				// quantity or a year. Vague prose rarely gets cited.
				//
				// The text is lower-cased before it gets here, so the old
				// pattern's capital "R" never matched: R500 arrived as "r500"
				// and South African prices were never counted at all. Rand now
				// has its own pattern, on lower-case text, and must not follow
				// a letter or digit — so "for 2" is not read as "r 2".
				$stat_hits = 0;
				$patterns  = [
					'/\b\d+(?:[.,]\d+)?\s?%/u',                                   // 42%, 3.5 %
					'/[£$€¥₹]\s?\d+(?:[.,]\d+)?/u',                               // $25.50, €40
					'/(?<![\p{L}\p{N}])(?:r|zar)\s?\d+(?:[ .,]\d{3})*(?:[.,]\d+)?/u', // R500, R 1 000, ZAR 250
					'/\b\d+(?:[.,]\d+)?\s?(?:rand|dollars?|euros?|pounds?|usd|eur|gbp|zar)\b/u', // 500 rand, 35 USD
					'/\b(?:19|20)\d{2}\b/u',                                      // a year
					'/\b\d+(?:[.,]\d+)?\s?(?:x|times|per cent|percent|million|billion|thousand|k|kg|km|mb|gb|tb|ms|hours?|minutes?|seconds?|days?|weeks?|months?|years?)\b/iu',
					'/\b\d+\s+(?:out\s+of|in)\s+\d+\b/iu',            // 7 out of 10
				];
				foreach ( $patterns as $re ) {
					$stat_hits += (int) preg_match_all( $re, $d['plain_content'], $m );
				}
				if ( $stat_hits >= 3 ) {
					$result = $this->check(
						$id,
						$weight,
						true,
						__( 'Contains concrete figures — AI engines strongly favour quoting specific data.', 'dadsfam-seo' )
					);
				} elseif ( $stat_hits > 0 ) {
					$result = [
						'id'      => $id,
						'score'   => 0.5 * $weight,
						'weight'  => $weight,
						'status'  => 'ok',
						'message' => __( 'Only a couple of concrete figures found. Add specific numbers, percentages, prices or dates — these are the passages AI engines quote.', 'dadsfam-seo' ),
					];
				} else {
					$result = $this->check(
						$id,
						$weight,
						false,
						__( 'No concrete figures found. Add specific numbers, percentages, prices or dates — vague prose is rarely cited by AI engines.', 'dadsfam-seo' )
					);
				}
				break;

			case 'geo_faq_pairs':
				// A question heading immediately followed by a short answer is the
				// single most quotable structure there is, and it is what makes a
				// page eligible for FAQ rich results.
				$pairs = self::extract_qa_pairs( $d['dom'] );
				$n     = count( $pairs );
				if ( $n >= 2 ) {
					$result = $this->check(
						$id,
						$weight,
						true,
						sprintf(
							/* translators: %d: number of question-and-answer pairs found */
							_n( '%d question-and-answer pair found — highly citable and FAQ-rich-result eligible.', '%d question-and-answer pairs found — highly citable and FAQ-rich-result eligible.', $n, 'dadsfam-seo' ),
							$n
						)
					);
				} elseif ( 1 === $n ) {
					$result = [
						'id'      => $id,
						'score'   => 0.5 * $weight,
						'weight'  => $weight,
						'status'  => 'ok',
						'message' => __( 'One question-and-answer pair found. Two or more makes the page eligible for FAQ rich results and far easier for AI engines to quote.', 'dadsfam-seo' ),
					];
				} else {
					$result = $this->check(
						$id,
						$weight,
						false,
						__( 'No question-and-answer pairs. Add question headings, each followed by a short, self-contained answer — the format AI engines quote most.', 'dadsfam-seo' )
					);
				}
				break;

			case 'geo_tldr_summary':
				// A labelled summary block gives an answer engine a ready-made
				// extract instead of making it guess which sentences matter.
				//
				// Headings are checked through the DOM rather than the flattened
				// text: wp_strip_all_tags() removes tags without inserting a
				// space, so "<h2>Key takeaways</h2><p>Costs…" flattens to
				// "takeawaysCosts" and a trailing \b would never match.
				$summary_re = '/(tl;?dr|key takeaways?|in short|quick answer|summary|at a glance|the short version|bottom line)/iu';
				$has_tldr   = false;

				foreach ( [ $d['h2s'], $d['h3s'] ] as $nodelist ) {
					if ( ! $nodelist ) continue;
					foreach ( $nodelist as $h ) {
						if ( preg_match( $summary_re, (string) $h->textContent ) ) {
							$has_tldr = true;
							break 2;
						}
					}
				}

				if ( ! $has_tldr ) {
					$has_tldr = (bool) preg_match( $summary_re, $d['plain_content'] );
				}

				$result = $this->check(
					$id,
					$weight,
					$has_tldr,
					$has_tldr
						? __( 'Includes a summary or key-takeaways section — a ready-made extract for AI engines.', 'dadsfam-seo' )
						: __( 'Add a short "Key takeaways" or "In short" summary. It gives AI engines a block to lift verbatim instead of guessing.', 'dadsfam-seo' )
				);
				break;

			case 'geo_chunkable':
				// Retrieval systems split pages into chunks around headings. Very
				// long runs of text between headings get truncated mid-thought and
				// lose the context that made them worth citing.
				$section_words = self::section_word_counts( $d['dom'] );
				if ( empty( $section_words ) ) {
					// No headings at all. On anything longer than a short note
					// that is the worst case for retrieval: the whole page is a
					// single undifferentiated block.
					if ( $d['word_count'] >= 300 ) {
						$result = $this->check(
							$id,
							$weight,
							false,
							__( 'The page has no headings, so AI engines have no way to split it into quotable sections. Add subheadings.', 'dadsfam-seo' )
						);
					} else {
						$result = $this->na_check( $id, $weight );
					}
					break;
				}
				$longest = max( $section_words );
				if ( $longest <= 300 ) {
					$result = $this->check(
						$id,
						$weight,
						true,
						__( 'Sections are a good length — each one stands alone as a quotable chunk.', 'dadsfam-seo' )
					);
				} elseif ( $longest <= 500 ) {
					$result = [
						'id'      => $id,
						'score'   => 0.5 * $weight,
						'weight'  => $weight,
						'status'  => 'ok',
						'message' => sprintf(
							/* translators: %d: word count of the longest section */
							__( 'Your longest section runs to %d words. Breaking it with another subheading keeps each chunk self-contained for AI retrieval.', 'dadsfam-seo' ),
							$longest
						),
					];
				} else {
					$result = $this->check(
						$id,
						$weight,
						false,
						sprintf(
							/* translators: %d: word count of the longest section */
							__( 'Your longest section runs to %d words with no subheading. AI engines chunk pages by heading, so long runs get cut mid-thought. Add subheadings.', 'dadsfam-seo' ),
							$longest
						)
					);
				}
				break;

			case 'geo_entity_definition':
				// Answer engines resolve "what is X" by looking for a plain
				// definition close to the top. Without one they may answer about
				// the wrong entity entirely.
				if ( ! $d['has_kw'] ) {
					$result = $this->na_check( $id, $weight );
					break;
				}
				// What the keyword is about, not only the words as typed: "what
				// is an ssl certificate" is defined by "An SSL certificate is…",
				// "web design cape town" by "Web design is…" (2.17.0).
				$opening = self::match_form( mb_substr( $d['plain_content'], 0, 1200 ) );
				$words   = array_values(
					array_filter(
						explode( ' ', self::match_form( $d['kw'] ) ),
						static function ( $w ) {
							return '' !== $w && ! in_array( $w, self::SMALL_WORDS, true );
						}
					)
				);
				$cands   = array( explode( ' ', self::match_form( $d['kw'] ) ) );
				for ( $n = count( $words ); $n >= 1; $n-- ) {
					if ( $n < 2 && count( $words ) > 1 ) {
						break;
					}
					$cands[] = array_slice( $words, 0, $n );
				}
				$defined = false;
				foreach ( $cands as $cand ) {
					$parts = array();
					foreach ( $cand as $w ) {
						$parts[] = preg_quote( $w, '/' ) . '(?:s|es)?';
					}
					if ( $parts && preg_match( '/(?:^|\s)(?:an?\s+|the\s+)?' . implode( '\s+', $parts ) . '\s+(?:is|are|was|were|means|refers to|stands for|lets|lets you|helps you|gives you|asks for|allows|keeps|protects|proves)\b/u', $opening ) ) {
						$defined = true;
						break;
					}
				}
				$result = $this->check(
					$id,
					$weight,
					$defined,
					$defined
						? __( 'Defines its subject in plain terms up top — AI engines can resolve the entity confidently.', 'dadsfam-seo' )
						: __( 'Define your subject early, in plain terms ("X is a…"). AI engines need an explicit definition to answer about the right thing.', 'dadsfam-seo' )
				);
				break;

			default:
				$result = $this->na_check( $id, $weight );
		}

		return $result;
	}

	/**
	 * Every image a visitor sees on the page.
	 *
	 * The content's own images, then the featured image, then a product's
	 * gallery. Live values from the editor win over the saved ones, so adding
	 * a featured image and pressing Analyse counts it straight away.
	 *
	 * @since 2.11.3
	 *
	 * @param WP_Post          $post          The post being analysed.
	 * @param DOMNodeList|null $content_imgs  The img elements found in the content.
	 * @param array            $override_data Live values from the editor.
	 * @return array[] One entry per image: array( 'alt' => string, 'from' => 'content'|'featured'|'gallery' ).
	 */
	private static function page_images( WP_Post $post, $content_imgs, array $override_data ): array {
		$images = array();

		if ( $content_imgs ) {
			foreach ( $content_imgs as $img ) {
				$images[] = array(
					'alt'  => (string) $img->getAttribute( 'alt' ),
					'from' => 'content',
				);
			}
		}

		$attachments = array();

		$featured_id = isset( $override_data['featured_id'] )
			? absint( $override_data['featured_id'] )
			: (int) get_post_thumbnail_id( $post );

		/**
		 * Whether the featured image counts as an image on the page.
		 *
		 * True by default: themes show it on single views, and WooCommerce
		 * always shows it on a product.
		 *
		 * @since 2.11.3
		 *
		 * @param bool    $counts Whether the featured image counts.
		 * @param WP_Post $post   The post being analysed.
		 */
		if ( $featured_id && apply_filters( 'dfseo_count_featured_image', true, $post ) ) {
			$attachments[ $featured_id ] = 'featured';
		}

		if ( 'product' === $post->post_type ) {
			$gallery = isset( $override_data['gallery_ids'] )
				? (string) $override_data['gallery_ids']
				: (string) get_post_meta( $post->ID, '_product_image_gallery', true );
			foreach ( array_filter( array_map( 'absint', explode( ',', $gallery ) ) ) as $gallery_id ) {
				if ( ! isset( $attachments[ $gallery_id ] ) ) {
					$attachments[ $gallery_id ] = 'gallery';
				}
			}
		}

		foreach ( $attachments as $attachment_id => $from ) {
			if ( ! wp_attachment_is_image( $attachment_id ) ) {
				continue;
			}
			$images[] = array(
				'alt'  => (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ),
				'from' => $from,
			);
		}

		return $images;
	}

	/**
	 * Flatten HTML to plain text WITHOUT welding adjacent blocks together.
	 *
	 * wp_strip_all_tags() removes tags but inserts nothing in their place, so
	 * "<h2>Key takeaways</h2><p>Costs..." collapses to "takeawaysCosts" — one
	 * bogus token instead of two real words. Every tag is replaced with a
	 * space first, so words always stay apart.
	 *
	 * Block-level boundaries (paragraphs, headings, list items, table cells
	 * and the like) become a blank line, and a <br> a line break. Before
	 * 2.11.4 they became a single space, so a page whose markup sits on one
	 * line — page builders, content saved through the REST API, imported
	 * posts — read as ONE giant paragraph and failed the paragraph-length
	 * check however short its paragraphs really were.
	 *
	 * @param string $html Raw post content.
	 * @return string Plain text, with a blank line between blocks.
	 */
	public static function plain_text( string $html ): string {
		$html = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', ' ', $html );
		$html = (string) preg_replace( '@<br\s*/?>@i', "\n", $html );
		// A word a page builder split with inline tags ("a<span>ll</span>
		// a<span>ges</span>", "<b>R</b>500") stays one word, the way the
		// browser shows it (2.18.0): it read "for a ll a ges" before. Only
		// closing tags then opening ones between a letter and a small letter or
		// digit: an empty icon ("<i class='icon'></i>") still keeps two words
		// apart.
		$inline = 'a|abbr|b|bdi|bdo|big|cite|code|data|del|dfn|em|font|i|ins|kbd|mark|nobr|q|s|samp|small|span|strike|strong|sub|sup|time|tt|u|var|wbr';
		$html   = (string) preg_replace( '@(?<=[\p{L}\p{N}])(?:(?:</(?:' . $inline . ')\s*>)+(?:<(?:' . $inline . ')\b[^>]*>)*|(?:<(?:' . $inline . ')\b[^>]*>)+)(?=[\p{Ll}\p{N}])@iu', '', $html );
		$html   = (string) preg_replace( '@</?(?:' . self::BLOCK_TAGS . ')\b[^>]*>@i', "\n\n", $html );
		$html   = str_replace( array( '<', '>' ), array( ' <', '> ' ), $html );
		$text   = wp_strip_all_tags( $html );
		$text   = (string) preg_replace( '/[ \\t]+/u', ' ', $text );
		// A link or bold word just before a full stop or comma left a space
		// in front of it ("as <a>DadsFam SEO</a>." read "as DadsFam SEO .")
		// (2.17.1). A dot that starts a word (".deb") keeps its space.
		$text = (string) preg_replace( '/ ([.,;:!?](?=[\s"\'\x{2019}\x{201D})\]]|$)|[)\]}])/u', '$1', $text );
		$text = (string) preg_replace( '/([(\[{]) /u', '$1', $text );
		$text = (string) preg_replace( '/ ?\n ?/u', "\n", $text );
		$text = (string) preg_replace( '/\n{3,}/u', "\n\n", $text );

		return trim( $text );
	}

	/**
	 * Text the way the keyword checks compare it: HTML entities decoded,
	 * curly quotes and non-breaking spaces made plain, and lower case.
	 *
	 * WordPress saves "&" in a title as "&amp;", the editor and wptexturize()
	 * turn ' into ’, and a non-breaking space looks like a space but is not
	 * one. Comparing the raw strings meant a keyword containing "&" or an
	 * apostrophe could never match its own title, intro or content.
	 *
	 * @since 2.11.4
	 *
	 * @param string $text Text to normalise.
	 * @return string
	 */
	public static function normalise_text( string $text ): string {
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace(
			array( "\u{2018}", "\u{2019}", "\u{201A}", "\u{2032}", "\u{201C}", "\u{201D}", "\u{201E}", "\u{2033}", "\u{00A0}" ),
			array( "'", "'", "'", "'", '"', '"', '"', '"', ' ' ),
			$text
		);

		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * Text reduced to words for keyword matching. Punctuation becomes a
	 * space, the way search engines read it: "Super Slush - Red" contains
	 * "super slush red", "Dive & Discover" contains "dive discover", and
	 * version numbers such as 7.1.2 read the same on both sides.
	 * Apostrophes inside words stay ("teacher's").
	 *
	 * @since 2.12.5
	 * @param string $text Any text.
	 * @return string
	 */
	public static function match_form( string $text ): string {
		$text = (string) preg_replace( "/[^\\p{L}\\p{N}'\\s]+/u", ' ', self::normalise_text( $text ) );
		return trim( (string) preg_replace( '/\\s+/u', ' ', $text ) );
	}

	/**
	 * Whether the keyword appears in the text, punctuation aside.
	 *
	 * @since 2.12.5
	 * @param string $haystack Text to search.
	 * @param string $kw       Keyword.
	 * @return bool
	 */
	public static function contains_kw( string $haystack, string $kw ): bool {
		$k = self::match_form( $kw );
		return '' !== $k && false !== strpos( self::match_form( $haystack ), $k );
	}

	/**
	 * How many times the keyword appears in the text, punctuation aside.
	 *
	 * @since 2.12.5
	 * @param string $haystack Text to search.
	 * @param string $kw       Keyword.
	 * @return int
	 */
	public static function count_kw( string $haystack, string $kw ): int {
		$k = self::match_form( $kw );
		return '' === $k ? 0 : substr_count( self::match_form( $haystack ), $k );
	}

	/**
	 * Small words a keyword can lose in a slug, an opening sentence or a
	 * heading without changing what it is about (2.17.0). English, with the
	 * commonest Afrikaans and Dutch ones.
	 */
	const SMALL_WORDS = array(
		'a',
		'an',
		'the',
		'and',
		'or',
		'of',
		'for',
		'to',
		'in',
		'on',
		'at',
		'by',
		'with',
		'from',
		'into',
		'about',
		'as',
		'is',
		'are',
		'was',
		'were',
		'be',
		'been',
		'am',
		'do',
		'does',
		'did',
		'can',
		'could',
		'should',
		'would',
		'will',
		'may',
		'might',
		'must',
		'what',
		'which',
		'who',
		'how',
		'why',
		'when',
		'where',
		'that',
		'this',
		'these',
		'those',
		'it',
		'its',
		'you',
		'your',
		'i',
		'me',
		'my',
		'we',
		'our',
		'us',
		'they',
		'their',
		'them',
		'die',
		'de',
		'het',
		'een',
		"'n",
		'n',
		'en',
		'van',
		'vir',
		'voor',
		'op',
		'met',
		'om',
		'te',
		'hoe',
		'wat',
		'waarom',
		'wanneer',
		'waar',
		'jou',
		'je',
		'jy',
		'ons',
		'hulle',
		'dit',
	);

	/**
	 * The words of a keyword that carry its meaning, singular: "what is an
	 * ssl certificate" gives ssl, certificate (2.17.0).
	 *
	 * @since 2.17.0
	 * @param string $kw Keyword.
	 * @return string[]
	 */
	public static function kw_words( string $kw ): array {
		$out = array();
		foreach ( explode( ' ', self::match_form( $kw ) ) as $w ) {
			if ( '' !== $w && ! in_array( $w, self::SMALL_WORDS, true ) ) {
				$out[] = self::fold_word( $w );
			}
		}
		return $out;
	}

	/**
	 * One form for singular and plural ("certificates", "companies", "boxes")
	 * and for "-ing" ("restoring", "restore"), so either matches the other.
	 *
	 * @since 2.17.0
	 * @param string $w A word in match form.
	 * @return string
	 */
	public static function fold_word( string $w ): string {
		$w = str_replace( "'", '', $w );
		$n = strlen( $w );
		if ( $n > 4 && 'ies' === substr( $w, -3 ) ) {
			$w = substr( $w, 0, -3 ) . 'y';
		} elseif ( $n > 4 && preg_match( '/(?:ss|sh|ch|x|z)es$/', $w ) ) {
			$w = substr( $w, 0, -2 );
		} elseif ( $n > 3 && 's' === substr( $w, -1 ) && ! preg_match( '/(?:ss|us|is)$/', $w ) ) {
			$w = substr( $w, 0, -1 );
		}
		// "Restoring" and "restore", "going" and "go", "setting" and "set":
		// one word to a searcher.
		if ( strlen( $w ) >= 5 && 'ing' === substr( $w, -3 ) ) {
			$w = substr( $w, 0, -3 );
			if ( preg_match( '/([b-df-hj-km-npqrtv-z])\1$/', $w ) ) {
				$w = substr( $w, 0, -1 ); // Running is run, shopping is shop.
			}
		}
		if ( strlen( $w ) >= 5 && 'e' === substr( $w, -1 ) ) {
			$w = substr( $w, 0, -1 );
		}
		return $w;
	}

	/**
	 * Whether text uses a keyword: the phrase itself, or every word of it
	 * that matters, singular or plural, the way a reader (and Google) sees it.
	 * "An SSL certificate is a small data file" uses "what is an ssl
	 * certificate"; the slug what-is-ssl-certificate does too.
	 *
	 * @since 2.17.0
	 * @param string $haystack Text.
	 * @param string $kw       Keyword.
	 * @param string $how      'any': the words anywhere in it; 'order': in the
	 *                         keyword's order (a slug); 'sentence': all in
	 *                         one sentence.
	 * @return int 2 for the phrase itself, 1 for all its words, 0 for neither.
	 */
	public static function kw_match( string $haystack, string $kw, string $how = 'any' ): int {
		if ( self::contains_kw( $haystack, $kw ) ) {
			return 2;
		}
		$need = self::kw_words( $kw );
		if ( ! $need ) {
			return 0;
		}
		$found = 0;
		$units = 'sentence' === $how ? (array) preg_split( '/(?<=[.!?])\s+|\n+/u', $haystack ) : array( $haystack );
		foreach ( $units as $unit ) {
			$have = self::folded_words( (string) $unit );
			if ( self::phrase_hits( $have, $need, 1 ) ) {
				return 2;
			}
			if ( 'order' === $how ) {
				$i = 0;
				foreach ( $have as $w ) {
					if ( $need[ $i ] !== $w ) {
						continue;
					}
					++$i;
					if ( count( $need ) === $i ) {
						$found = 1;
						break;
					}
				}
			} elseif ( ! array_diff( $need, $have ) ) {
				$found = 1;
			}
		}
		return $found;
	}

	/**
	 * How many times a text uses a keyword as a phrase: as typed, or its
	 * meaningful words in order with at most two small words between them
	 * ("web design in Cape Town" for "web design cape town"), singular or
	 * plural (2.17.0).
	 *
	 * @since 2.17.0
	 * @param string $haystack Text.
	 * @param string $kw       Keyword.
	 * @return int
	 */
	public static function count_phrase( string $haystack, string $kw ): int {
		$need = self::kw_words( $kw );
		$hits = $need ? self::phrase_hits( self::folded_words( $haystack ), $need ) : 0;
		return max( $hits, self::count_kw( $haystack, $kw ) );
	}

	/**
	 * A text as its words in match form, singular.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	private static function folded_words( string $text ): array {
		$out = array();
		foreach ( explode( ' ', self::match_form( $text ) ) as $w ) {
			if ( '' !== $w ) {
				$out[] = self::fold_word( $w );
			}
		}
		return $out;
	}

	/**
	 * Where a run of words holds the keyword's words in order, each next
	 * one at most two small words on: "web design in cape town" holds web,
	 * design, cape, town.
	 *
	 * @param string[] $have  The text's words.
	 * @param string[] $need  The keyword's words.
	 * @param int      $limit Stop after this many (0: count them all).
	 * @return int How many times, not overlapping.
	 */
	private static function phrase_hits( array $have, array $need, int $limit = 0 ): int {
		$n    = count( $have );
		$k    = count( $need );
		$hits = 0;
		for ( $start = 0; $start < $n; $start++ ) {
			if ( $have[ $start ] !== $need[0] ) {
				continue;
			}
			$i = 1;
			$j = $start + 1;
			while ( $i < $k && $j < $n ) {
				$gap = 0;
				while ( $j < $n && $have[ $j ] !== $need[ $i ] && $gap < 2 && in_array( $have[ $j ], self::SMALL_WORDS, true ) ) {
					++$j;
					++$gap;
				}
				if ( $j >= $n || $have[ $j ] !== $need[ $i ] ) {
					break;
				}
				++$i;
				++$j;
			}
			if ( $i === $k ) {
				++$hits;
				if ( $limit && $hits >= $limit ) {
					break;
				}
				$start = $j - 1;
			}
		}
		return $hits;
	}

	/**
	 * Is the keyword a question people type ("what is an ssl certificate",
	 * "how to set up dkim")?
	 *
	 * @since 2.17.0
	 * @param string $kw Keyword, normalised.
	 * @return bool
	 */
	public static function is_question_kw( string $kw ): bool {
		return (bool) preg_match( '/^(what|how|why|when|where|who|which|can|do|does|is|are|should|will)\s+\S+\s+\S+/u', self::match_form( $kw ) );
	}

	/**
	 * The title Google shows for the page: its own SEO title, or the site's
	 * title template, with every variable filled in.
	 *
	 * @since 2.17.0
	 * @param WP_Post $post          The page.
	 * @param string  $seo_title     Its SEO title ('' for none).
	 * @param string  $post_title    Its title (the editor's, while typing).
	 * @param bool    $is_front_page Whether it is the static front page.
	 * @return string
	 */
	private function shown_title( WP_Post $post, string $seo_title, string $post_title, bool $is_front_page ): string {
		$tpl = trim( $seo_title );
		if ( '' === $tpl ) {
			$tpl = $is_front_page ? trim( (string) get_option( 'dfseo_home_title', '' ) ) : (string) get_option( 'dfseo_title_template', '%title% %sep% %sitename%' );
			$tpl = '' === $tpl ? '%sitename%' : $tpl;
		}
		if ( false === strpos( $tpl, '%' ) ) {
			return trim( wp_strip_all_tags( $tpl ) );
		}
		$p             = clone $post;
		$p->post_title = $post_title;
		if ( class_exists( 'DFSEO_Core' ) && isset( DFSEO_Core::instance()->meta ) ) {
			$out = DFSEO_Core::instance()->meta->parse_template( $tpl, $p );
		} else {
			$out = strtr(
				$tpl,
				array(
					'%title%'    => $post_title,
					'%sitename%' => (string) get_bloginfo( 'name' ),
					'%sep%'      => (string) get_option( 'dfseo_separator', '–' ),
					'%page%'     => '',
				)
			);
		}
		return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $out ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	/**
	 * Whether a link points at this site, somewhere else, or at nothing that
	 * counts (an anchor, mailto:, tel:, javascript:).
	 *
	 * Judged by host, ignoring "www." and http/https, so every variant of this
	 * site's own address is internal. The old check compared the start of the
	 * string with home_url(): the www. or http:// form of a site's own address
	 * counted as external, and a look-alike such as example.com.evil.net
	 * counted as internal.
	 *
	 * @since 2.11.4
	 *
	 * @param string $href The link's href attribute.
	 * @return string 'internal', 'external', or '' when it is neither.
	 */
	private static function link_kind( string $href ): string {
		$href = trim( $href );
		if ( '' === $href || '#' === $href[0] || '?' === $href[0] ) {
			return '';
		}
		// Relative to the site root ("/shop/"), but not protocol-relative ("//cdn…").
		if ( '/' === $href[0] && 0 !== strpos( $href, '//' ) ) {
			return 'internal';
		}
		if ( 0 === strpos( $href, '//' ) ) {
			$href = 'https:' . $href;
		}
		$scheme = strtolower( (string) wp_parse_url( $href, PHP_URL_SCHEME ) );
		if ( 'http' !== $scheme && 'https' !== $scheme ) {
			return ''; // mailto:, tel:, javascript: and paths without a leading slash.
		}
		$host = self::bare_host( (string) wp_parse_url( $href, PHP_URL_HOST ) );
		if ( '' === $host ) {
			return '';
		}

		return self::bare_host( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) === $host ? 'internal' : 'external';
	}

	/**
	 * A host name in lower case, without a leading "www.".
	 *
	 * @since 2.11.4
	 *
	 * @param string $host Host name.
	 * @return string
	 */
	private static function bare_host( string $host ): string {
		$host = strtolower( trim( $host, ". \t\n\r" ) );

		return 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
	}

	/**
	 * Pull question-and-answer pairs out of rendered content.
	 *
	 * A pair is a heading that reads as a question, followed by real text before
	 * the next heading of the same or higher level. Shared by the GEO check and
	 * by automatic FAQ schema, so the analysis and the markup can never disagree
	 * about what counts as an FAQ.
	 *
	 * @param DOMDocument|null $dom Parsed content.
	 * @param int              $max Maximum pairs to return.
	 * @return array<int,array{question:string,answer:string}>
	 */
	public static function extract_qa_pairs( $dom, int $max = 20 ): array {
		$sections = self::sections( $dom );
		$pairs    = [];
		$count    = count( $sections );

		for ( $i = 0; $i < $count; $i++ ) {
			$sec   = $sections[ $i ];
			$level = (int) $sec['level'];
			if ( $level < 2 || $level > 4 ) {
				continue;
			}
			$question = $sec['heading'];
			if ( '' === $question ) {
				continue;
			}
			$is_question = ( false !== strpos( $question, '?' ) )
				|| preg_match( '/^(what|how|why|when|where|who|which|can|does|do|is|are|should|will|must)\b/i', $question );
			if ( ! $is_question ) {
				continue;
			}

			// The answer: this section's text plus every deeper subsection
			// that follows, up to the next heading of the same or a higher level.
			$answer = $sec['text'];
			for ( $j = $i + 1; $j < $count; $j++ ) {
				if ( (int) $sections[ $j ]['level'] <= $level ) {
					break;
				}
				$answer .= ' ' . $sections[ $j ]['heading'] . ' ' . $sections[ $j ]['text'];
			}
			$answer = trim( preg_replace( '/\s+/u', ' ', $answer ) );
			if ( mb_strlen( $answer ) < 40 ) {
				continue; // Heading with no real answer under it.
			}

			$pairs[] = [
				'question' => $question,
				'answer'   => $answer,
			];
			if ( count( $pairs ) >= $max ) {
				break;
			}
		}

		return $pairs;
	}

	/**
	 * Word count of each section, where a section is the text following a
	 * heading up to the next heading. Used to judge how well the page will
	 * survive being chunked by a retrieval system.
	 *
	 * @param DOMDocument|null $dom Parsed content.
	 * @return int[]
	 */
	public static function section_word_counts( $dom ): array {
		$counts = [];
		foreach ( self::sections( $dom ) as $sec ) {
			if ( 0 === (int) $sec['level'] ) {
				continue; // Text before the first heading is the intro, not a section.
			}
			$counts[] = str_word_count( $sec['text'] );
		}
		return $counts;
	}

	/**
	 * Split the content into heading-delimited sections, in document order,
	 * regardless of how deeply the headings are nested.
	 *
	 * Earlier versions only looked at the direct children of <body>, so a
	 * page whose content sat inside a wrapper div, a Gutenberg group or
	 * columns block, or any page-builder container reported "no headings"
	 * and "no question-and-answer pairs" no matter how well it was
	 * structured — and Pro's automatic FAQ schema never fired on it.
	 *
	 * @param DOMDocument|null $dom Parsed content.
	 * @return array<int,array{level:int,heading:string,text:string}> Section 0 is the intro (level 0).
	 */
	public static function sections( $dom ): array {
		if ( ! $dom instanceof DOMDocument ) {
			return [];
		}
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $body ) {
			return [];
		}

		$xpath = new DOMXPath( $dom );
		$nodes = $xpath->query( '//body//text() | //body//h1 | //body//h2 | //body//h3 | //body//h4 | //body//h5 | //body//h6' );
		if ( ! $nodes ) {
			return [];
		}

		$sections = [
			[
				'level'   => 0,
				'heading' => '',
				'text'    => '',
			],
		];
		$current  = 0;

		foreach ( $nodes as $node ) {
			if ( $node instanceof DOMElement ) {
				$sections[] = [
					'level'   => (int) substr( $node->tagName, 1 ),
					'heading' => trim( preg_replace( '/\s+/u', ' ', $node->textContent ) ),
					'text'    => '',
				];
				++$current;
				continue;
			}
			// A text node: skip it if it lives inside a heading (already
			// captured above) or inside script/style.
			$inside = false;
			for ( $p = $node->parentNode; $p && $p !== $body; $p = $p->parentNode ) {
				if ( $p instanceof DOMElement && preg_match( '/^(h[1-6]|script|style)$/i', $p->tagName ) ) {
					$inside = true;
					break;
				}
			}
			if ( $inside ) {
				continue;
			}
			$text = trim( $node->textContent );
			if ( '' !== $text ) {
				$sections[ $current ]['text'] .= ( '' === $sections[ $current ]['text'] ? '' : ' ' ) . $text;
			}
		}

		return $sections;
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	private function check( string $id, int $weight, bool $pass, string $message ): array {
		return [
			'id'      => $id,
			'score'   => $pass ? $weight : 0,
			'weight'  => $weight,
			'status'  => $pass ? 'good' : 'bad',
			'message' => $message,
		];
	}

	private function na_check( string $id, int $weight, string $message = '' ): array {
		return [
			'id'      => $id,
			'score'   => $weight * 0.5,
			'weight'  => $weight,
			'status'  => 'na',
			'message' => $message,
		];
	}

	private function score_to_status( float $score ): string {
		if ( $score >= 0.85 ) return 'good';
		if ( $score >= 0.5  ) return 'ok';
		return 'bad';
	}

	private function grade( int $score ): string {
		if ( $score >= self::SCORE_GREAT ) return 'great';
		if ( $score >= self::SCORE_OK    ) return 'ok';
		return 'poor';
	}

	private function word_count( string $text ): int {
		$text = preg_replace( '/\s+/', ' ', trim( $text ) );
		return $text ? str_word_count( $text ) : 0;
	}

	/**
	 * Split plain text into sentences.
	 *
	 * A full stop only ends a sentence when a space or the end of the text
	 * follows it, so "WordPress.org", "7.1.2", "R1.50" and domain names stay
	 * whole. Before 2.11.4 every full stop was a break, which chopped those
	 * into fragments and skewed sentence length, the transition-word share
	 * and reading ease on exactly the kind of technical writing this plugin
	 * is used for. A blank line (a block boundary) ends a sentence too.
	 *
	 * A heading, label or short list item with no closing punctuation is not
	 * a sentence and is left out, as it always was; a longer passage that
	 * merely lacks its full stop is kept.
	 *
	 * @param string $text Plain text, as produced by plain_text().
	 * @return string[]
	 */
	private function get_sentences( string $text ): array {
		$text      = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$sentences = array();
		foreach ( (array) preg_split( '/\n\s*\n/u', $text ) as $block ) {
			foreach ( (array) preg_split( '/(?<=[.!?])\s+/u', trim( (string) $block ) ) as $part ) {
				$part = trim( (string) preg_replace( '/\s+/u', ' ', $part ) );
				if ( strlen( $part ) <= 5 ) {
					continue;
				}
				if ( ! preg_match( '/[.!?]["\')\]]*$/u', $part ) && $this->word_count( $part ) < 10 ) {
					continue;
				}
				$sentences[] = $part;
			}
		}
		return $sentences;
	}

	private function get_paragraphs( string $text ): array {
		$paras = preg_split( '/\n\s*\n/', $text, -1, PREG_SPLIT_NO_EMPTY );
		return array_filter( array_map( 'trim', $paras ?: [] ), fn( $p ) => strlen( $p ) > 20 );
	}

	private function get_first_paragraph_text( string $html ): string {
		if ( empty( $html ) ) return '';
		// The first <p> — and only <p>: the old pattern also matched <pre>
		// and <param>. Entities are decoded so "&amp;" counts as one
		// character and matches an "&" in the keyword.
		if ( preg_match( '/<p(?:\s[^>]*)?>(.*?)<\/p>/si', $html, $m ) ) {
			return html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		// Fallback: first 300 characters of plain text (mb_substr, so a
		// multi-byte character is never cut in half).
		return mb_substr( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 0, 300 );
	}

	private function get_dom( string $html ): ?DOMDocument {
		if ( empty( $html ) ) return null;
		$dom = new DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<html><meta charset="utf-8"/><body>' . $html . '</body></html>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		return $dom;
	}

	private function flesch_kincaid( string $text ): float {
		$words     = $this->word_count( $text );
		$sents     = count( $this->get_sentences( $text ) );
		$syllables = $this->count_syllables( $text );
		if ( $words < 5 || $sents < 1 ) return 50;
		return 206.835 - ( 1.015 * ( $words / $sents ) ) - ( 84.6 * ( $syllables / $words ) );
	}

	private function count_syllables( string $text ): int {
		// Line breaks become spaces first, or the words either side of every
		// block boundary were welded into one long "word".
		$words = explode( ' ', preg_replace( '/[^a-z ]/', '', strtolower( (string) preg_replace( '/\s+/u', ' ', $text ) ) ) );
		$total = 0;
		foreach ( $words as $w ) {
			if ( empty( $w ) ) continue;
			$w      = rtrim( $w, 'e' );
			$count  = preg_match_all( '/[aeiou]+/i', $w, $tmp );
			$total += max( 1, $count );
		}
		return $total;
	}

	private function compute_readability_score( array $sentences, string $plain ): array {
		$fk    = $this->flesch_kincaid( $plain );
		$score = (int) min( 100, max( 0, $fk ) );
		return [
			'score'          => $score,
			'flesch_kincaid' => round( $fk, 1 ),
		];
	}

	private function empty_result(): array {
		return [
			'has_keyword'       => false,
			'focus_keyword'     => '',
			'seo_score'         => 0,
			'seo_grade'         => 'poor',
			'readability_score' => 0,
			'readability_grade' => 'poor',
			'word_count'        => 0,
			'checks'            => [],
			'readability_data'  => [],
			'source'            => 'editor',
			'source_note'       => '',
		];
	}

	// ─── Save score to post meta ─────────────────────────────────────────────

	/**
	 * Score a post and store the result.
	 *
	 * Only public, published content keeps a score (2.13.0): a post type
	 * visitors can open (is_post_type_viewable()), published or scheduled.
	 * Revisions, autosaves, auto-drafts, private records and drafts are left
	 * alone, and a page that stops being public (unpublished, made private,
	 * binned) drops the score it had, so no site-wide number counts it.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function update_post_score( int $post_id ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! DFSEO_Content::is_scorable( $post_id ) ) {
			if ( '' !== (string) get_post_meta( $post_id, '_dfseo_score', true ) ) {
				self::forget_score( $post_id );
			}
			return;
		}
		$result = $this->analyse_post( $post_id );
		update_post_meta( $post_id, '_dfseo_score',         $result['seo_score'] );
		update_post_meta( $post_id, '_dfseo_score_grade',   $result['seo_grade'] );
		update_post_meta( $post_id, '_dfseo_geo_score',     $result['geo_score'] );
		update_post_meta( $post_id, '_dfseo_geo_grade',     $result['geo_grade'] );
		update_post_meta( $post_id, '_dfseo_word_count',    $result['word_count'] );
	}
}
