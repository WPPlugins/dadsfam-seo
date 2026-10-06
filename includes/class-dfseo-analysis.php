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
	const SCORE_GREAT       = 80;
	const SCORE_OK          = 50;
	const SCORE_POOR        = 0;

	// ─── Check weights (total ≈ 100) ────────────────────────────────────────
	const WEIGHTS = [
		// Keyword checks
		'keyword_in_title'         => 9,
		'keyword_in_meta_desc'     => 8,
		'keyword_in_url'           => 6,
		'keyword_in_intro'         => 7,
		'keyword_density'          => 6,
		'keyword_in_h1'            => 5,
		'keyword_in_headings'      => 3,
		'keyword_in_alt'           => 3,

		// Technical
		'title_length'             => 5,
		'meta_desc_length'         => 5,
		'has_h1'                   => 4,
		'has_subheadings'          => 3,
		'content_length'           => 6,
		'has_images'               => 3,
		'all_images_have_alt'      => 3,
		'has_internal_links'       => 4,
		'has_external_links'       => 2,
		'no_keyword_stuffing'      => 3,

		// Readability
		'readability_sentence_len' => 4,
		'readability_paragraph'    => 3,
		'readability_transition'   => 2,
		'readability_passive'      => 2,
		'readability_fleschkincaid'=> 3,

		// GEO — citability in AI answer engines (ChatGPT, AI Overviews, Perplexity…)
		'geo_question_heading'     => 3,
		'geo_has_list_or_table'    => 2,
		'geo_direct_answer'        => 3,
		'geo_has_statistics'       => 3,
		'geo_faq_pairs'            => 3,
		'geo_tldr_summary'         => 2,
		'geo_chunkable'            => 2,
		'geo_entity_definition'    => 2,
	];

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
	 * Block-level tags. plain_text() turns each one into a paragraph break so
	 * block boundaries survive even when the markup sits on a single line.
	 */
	const BLOCK_TAGS = 'p|h[1-6]|li|ul|ol|dl|dt|dd|div|section|article|aside|header|footer|nav|main|blockquote|pre|figure|figcaption|table|thead|tbody|tfoot|tr|td|th|caption|details|summary|form|fieldset|address|hr';

	// Transition words (English) - improves readability score
	const TRANSITION_WORDS = [
		'because', 'therefore', 'furthermore', 'however', 'meanwhile',
		'additionally', 'consequently', 'nevertheless', 'moreover',
		'accordingly', 'alternatively', 'similarly', 'although',
		'despite', 'whereas', 'since', 'while', 'unless', 'once',
		'whenever', 'finally', 'first', 'second', 'third', 'also',
		'besides', 'specifically', 'notably', 'especially', 'indeed',
		'generally', 'particularly', 'essentially', 'typically',
	];

	// ─── Boot ───────────────────────────────────────────────────────────────

	public function __construct() {
		add_action( 'save_post', [ $this, 'update_post_score' ], 20 );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_action( 'dfseo_rescore_scored_posts', array( $this, 'rescore_scored_posts' ) );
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
		$page  = max( 1, (int) $page );
		$query = new WP_Query(
			array(
				'post_type'              => 'any',
				'post_status'            => 'any',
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
		register_rest_route( 'dfseo/v1', '/analyse', [
			'methods'             => 'POST',
			'callback'            => [ $this, 'rest_analyse' ],
			'permission_callback' => [ __CLASS__, 'rest_can_edit_requested_post' ],
			'args'                => [
				'post_id'       => [ 'type' => 'integer', 'required' => true ],
				'focus_keyword' => [ 'type' => 'string',  'default'  => '' ],
				'title'         => [ 'type' => 'string',  'default'  => '' ],
				'meta_desc'     => [ 'type' => 'string',  'default'  => '' ],
				'content'       => array( 'type' => 'string' ),
				'post_title'    => array( 'type' => 'string' ),
				'featured_id'   => array( 'type' => 'integer' ),
				'gallery_ids'   => array( 'type' => 'string' ),
			],
		] );

		register_rest_route( 'dfseo/v1', '/link-suggestions', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'rest_link_suggestions' ],
			'permission_callback' => [ __CLASS__, 'rest_can_edit_requested_post' ],
			'args'                => [
				'post_id' => [ 'type' => 'integer', 'required' => true ],
				'keyword' => [ 'type' => 'string',  'default'  => '' ],
				'title'   => [ 'type' => 'string',  'default'  => '' ],
			],
		] );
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
		$terms = [];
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
			return new WP_REST_Response( [ 'suggestions' => [], 'reason' => 'no_terms' ], 200 );
		}

		// Current post permalink so we can detect existing links.
		$current_content = (string) get_post_field( 'post_content', $post_id );

		$scored = [];
		$types  = array_values( get_post_types( [ 'public' => true ] ) );
		unset( $types['attachment'] );

		foreach ( $terms as $i => $term ) {
			$q = new WP_Query( [
				'post_type'           => $types,
				'post_status'         => 'publish',
				's'                   => $term,
				'posts_per_page'      => 8,
				'post__not_in'        => [ $post_id ],
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'orderby'             => 'relevance',
			] );
			foreach ( $q->posts as $p ) {
				$url = get_permalink( $p->ID );
				if ( ! isset( $scored[ $p->ID ] ) ) {
					$already = ( $url && strpos( $current_content, $url ) !== false );
					$scored[ $p->ID ] = [
						'id'            => $p->ID,
						'title'         => html_entity_decode( get_the_title( $p->ID ), ENT_QUOTES, 'UTF-8' ),
						'url'           => $url,
						'type'          => get_post_type( $p->ID ),
						'already_linked'=> $already,
						'score'         => 0,
						'matched'       => [],
					];
				}
				// earlier terms (focus keyword first) weigh more
				$scored[ $p->ID ]['score'] += ( 10 - $i );
				$scored[ $p->ID ]['matched'][] = $term;
			}
			wp_reset_postdata();
		}

		// Sort: not-yet-linked first, then by score
		usort( $scored, static function ( $a, $b ) {
			if ( $a['already_linked'] !== $b['already_linked'] ) {
				return $a['already_linked'] ? 1 : -1;
			}
			return $b['score'] <=> $a['score'];
		} );

		$out = array_slice( array_values( $scored ), 0, 8 );
		foreach ( $out as &$o ) {
			$o['matched'] = array_values( array_unique( $o['matched'] ) );
		}

		return new WP_REST_Response( [
			'suggestions' => $out,
			'terms'       => $terms,
		], 200 );
	}

	public function rest_analyse( WP_REST_Request $request ): WP_REST_Response {
		$post_id = (int) $request['post_id'];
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
		$focus_kw   = $override_data['focus_keyword'] ?? (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true );
		$seo_title  = $override_data['title']         ?? (string) get_post_meta( $post_id, '_dfseo_title', true );
		$seo_desc   = $override_data['meta_desc']     ?? (string) get_post_meta( $post_id, '_dfseo_meta_desc', true );
		$content    = $override_data['content']       ?? $post->post_content;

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

		// Derived helpers. Everything a keyword is compared against goes
		// through the same normalise_text() as the keyword itself: WordPress
		// saves "&" as "&amp;" and pasted text carries curly apostrophes, so
		// comparing raw strings meant a keyword with "&" or "'" could never
		// match its own title.
		$kw          = self::normalise_text( trim( $focus_kw ) );
		$has_kw      = $kw !== '';
		$plain_title = self::normalise_text( wp_strip_all_tags( $seo_title ?: $post->post_title ) );
		$plain_desc  = self::normalise_text( wp_strip_all_tags( $seo_desc ) );
		$plain_url   = strtolower( urldecode( get_permalink( $post_id ) ) );
		// The static front page lives at the bare domain — its slug never
		// appears in its address, so it must not be judged as if it did.
		$is_front_page = 'page' === get_option( 'show_on_front' )
			&& (int) get_option( 'page_on_front' ) === $post_id;
		// A draft's permalink is still ?p=123, which would fail the URL check
		// on every unpublished post. Judge the slug WordPress will use instead.
		$plain_slug  = strtolower( urldecode( '' !== (string) $post->post_name ? (string) $post->post_name : sanitize_title( (string) $post->post_title ) ) );
		if ( '' !== $plain_slug && ! $is_front_page ) {
			$plain_url .= ' /' . $plain_slug . '/';
		}
		$plain_content_raw = $content;
		$plain_content = self::normalise_text( self::plain_text( $content ) );
		$word_count  = $this->word_count( $plain_content );
		$sentences   = $this->get_sentences( $plain_content );
		$paragraphs  = $this->get_paragraphs( $plain_content );

		// DOM parse for heading/image checks
		$dom    = $this->get_dom( $content );
		$h1s    = $dom ? $dom->getElementsByTagName( 'h1' ) : null;
		$h2s    = $dom ? $dom->getElementsByTagName( 'h2' ) : null;
		$h3s    = $dom ? $dom->getElementsByTagName( 'h3' ) : null;
		$imgs   = $dom ? $dom->getElementsByTagName( 'img' ) : null;
		$links  = $dom ? $dom->getElementsByTagName( 'a' )   : null;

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
			$result = $this->run_check( $id, $weight, compact(
				'kw', 'has_kw', 'plain_title', 'plain_desc', 'plain_url',
				'plain_content', 'word_count', 'sentences', 'paragraphs',
				'h1s', 'h2s', 'h3s', 'imgs', 'links',
				'first_para', 'seo_title', 'seo_desc', 'focus_kw', 'dom',
				'page_h1s', 'page_imgs', 'title_is_h1',
				'is_front_page'
			) );
			$checks[ $id ] = $result;
			$total_w += $weight;
			$total_s += $result['score'];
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
		];
	}

	// ─── Individual check runner ────────────────────────────────────────────

	private function run_check( string $id, int $weight, array $d ): array {
		$kw       = $d['kw'];
		$has_kw   = $d['has_kw'];
		$result   = null;

		switch ( $id ) {

			case 'keyword_in_title':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				$ok = self::contains_kw( $d['plain_title'], $kw );
				$result = $this->check( $id, $weight, $ok,
					$ok
						? sprintf( __( 'Focus keyword "%s" found in SEO title.', 'dadsfam-seo' ), esc_html( $kw ) )
						: sprintf( __( 'Add the focus keyword "%s" to the SEO title.', 'dadsfam-seo' ), esc_html( $kw ) )
				);
				break;

			case 'keyword_in_meta_desc':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				$ok = ! empty( $d['plain_desc'] ) && self::contains_kw( $d['plain_desc'], $kw );
				$result = $this->check( $id, $weight, $ok,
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
				$result = $this->check( $id, $weight, $ok,
					$ok
						? __( 'Focus keyword appears in the URL slug.', 'dadsfam-seo' )
						: __( 'Consider including the focus keyword in the URL/slug.', 'dadsfam-seo' )
				);
				break;

			case 'keyword_in_intro':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				$ok = self::contains_kw( (string) $d['first_para'], $kw );
				$result = $this->check( $id, $weight, $ok,
					$ok
						? __( 'Focus keyword used in the opening paragraph. Great!', 'dadsfam-seo' )
						: __( 'Use the focus keyword in the first paragraph of your content.', 'dadsfam-seo' )
				);
				break;

			case 'keyword_density':
				if ( ! $has_kw || $d['word_count'] < 50 ) { return $this->na_check( $id, $weight ); }
				$kw_words = count( explode( ' ', $kw ) );
				$content_words = $d['word_count'];
				$kw_count = self::count_kw( $d['plain_content'], $kw );
				$density  = $content_words > 0 ? ( $kw_count * $kw_words / $content_words ) * 100 : 0;
				if ( $density >= 0.5 && $density <= 2.5 ) {
					$msg = sprintf( __( 'Keyword density is %.1f%% — perfect range (0.5–2.5%%).', 'dadsfam-seo' ), $density );
					$score = 1.0;
				} elseif ( $density < 0.5 ) {
					$msg = sprintf( __( 'Keyword density is %.1f%% — use the keyword a bit more in your content.', 'dadsfam-seo' ), $density );
					$score = 0.5;
				} else {
					$msg = sprintf( __( 'Keyword density is %.1f%% — you may be keyword stuffing. Aim for 0.5–2.5%%.', 'dadsfam-seo' ), $density );
					$score = 0.2;
				}
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
				break;

			case 'keyword_in_h1':
				if ( ! $has_kw ) { return $this->na_check( $id, $weight ); }
				$ok = false;
				foreach ( $d['page_h1s'] as $h1_text ) {
					if ( self::contains_kw( wp_strip_all_tags( (string) $h1_text ), $kw ) ) {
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
						if ( self::contains_kw( (string) $node->nodeValue, $kw ) ) {
							$found = true;
							break 2;
						}
					}
				}
				$result = $this->check( $id, $weight, $found,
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
					if ( self::contains_kw( (string) $page_img['alt'], $kw ) ) {
						$found = true;
						break;
					}
				}
				$result = $this->check( $id, $weight, $found,
					$found
						? __( 'Focus keyword appears in at least one image alt text.', 'dadsfam-seo' )
						: __( 'Add the focus keyword to an image\'s alt text. The featured image counts.', 'dadsfam-seo' )
				);
				break;

			case 'title_length':
				$len  = mb_strlen( wp_strip_all_tags( $d['seo_title'] ) );
				$ok   = $len >= 40 && $len <= 60;
				$mild = $len > 0 && $len < 70;
				$score = $ok ? 1.0 : ( $mild ? 0.5 : 0.0 );
				$msg  = $ok
					? sprintf( __( 'SEO title is %d characters — ideal length.', 'dadsfam-seo' ), $len )
					: ( $len < 40 ? sprintf( __( 'SEO title is too short (%d chars). Aim for 40–60.', 'dadsfam-seo' ), $len )
						: sprintf( __( 'SEO title may be truncated in SERPs (%d chars). Keep it under 60.', 'dadsfam-seo' ), $len ) );
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
				break;

			case 'meta_desc_length':
				$len  = mb_strlen( wp_strip_all_tags( $d['seo_desc'] ) );
				$ok   = $len >= 120 && $len <= 160;
				$mild = $len > 0 && $len < 180;
				$score = $ok ? 1.0 : ( $mild && $len >= 70 ? 0.5 : 0.0 );
				$msg  = $len === 0
					? __( 'No meta description set. Add one to improve SERP click-through rates.', 'dadsfam-seo' )
					: ( $ok
						? sprintf( __( 'Meta description is %d characters — perfect.', 'dadsfam-seo' ), $len )
						: sprintf( __( 'Meta description is %d characters. Aim for 120–160.', 'dadsfam-seo' ), $len ) );
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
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
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
				break;

			case 'has_subheadings':
				$count = ( $d['h2s'] ? $d['h2s']->length : 0 ) + ( $d['h3s'] ? $d['h3s']->length : 0 );
				$ok    = $count > 0;
				$result = $this->check( $id, $weight, $ok,
					$ok
						? sprintf( _n( 'Found %d sub-heading — great structure.', 'Found %d sub-headings — great structure.', $count, 'dadsfam-seo' ), $count )
						: __( 'Add H2/H3 sub-headings to improve content structure and readability.', 'dadsfam-seo' )
				);
				break;

			case 'content_length':
				$wc = $d['word_count'];
				if ( $wc >= 900 )       { $score = 1.0; $msg = sprintf( __( 'Excellent content length: %d words.', 'dadsfam-seo' ), $wc ); }
				elseif ( $wc >= 600 )   { $score = 0.85; $msg = sprintf( __( 'Good content length: %d words.', 'dadsfam-seo' ), $wc ); }
				elseif ( $wc >= 300 )   { $score = 0.6; $msg = sprintf( __( 'Content is %d words — aim for 600+ for better rankings.', 'dadsfam-seo' ), $wc ); }
				else                    { $score = 0.2; $msg = sprintf( __( 'Content is too thin: %d words. Add more depth.', 'dadsfam-seo' ), $wc ); }
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
				break;

			case 'has_images':
				$count   = count( $d['page_imgs'] );
				$in_body = $d['imgs'] ? $d['imgs']->length : 0;
				$ok      = $count > 0;
				if ( ! $ok ) {
					$msg = __( 'Add images to make your content more engaging. A featured image counts.', 'dadsfam-seo' );
				} elseif ( $count === $in_body ) {
					$msg = sprintf( _n( 'Content includes %d image.', 'Content includes %d images.', $count, 'dadsfam-seo' ), $count );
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
				$ok    = 0 === $missing;
				$score = $ok ? 1.0 : max( 0, 1 - ( $missing / count( $d['page_imgs'] ) ) ) * 0.5;
				$msg   = $ok
					? __( 'All images have alt text — great for accessibility and SEO.', 'dadsfam-seo' )
					: sprintf( _n( '%d image is missing alt text.', '%d images are missing alt text.', $missing, 'dadsfam-seo' ), $missing );
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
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
				$ok = $int > 0;
				$result = $this->check( $id, $weight, $ok,
					$ok
						? sprintf( _n( 'Content has %d internal link.', 'Content has %d internal links.', $int, 'dadsfam-seo' ), $int )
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
				$ok = $ext > 0;
				$result = $this->check( $id, $weight, $ok,
					$ok
						? sprintf( _n( 'Content has %d external link.', 'Content has %d external outbound links.', $ext, 'dadsfam-seo' ), $ext )
						: __( 'Consider linking to authoritative external sources to add credibility.', 'dadsfam-seo' )
				);
				break;

			case 'no_keyword_stuffing':
				if ( ! $has_kw || $d['word_count'] < 50 ) { return $this->na_check( $id, $weight ); }
				$kw_count = self::count_kw( $d['plain_content'], $kw );
				$ok = $kw_count <= 8 || ( $kw_count / $d['word_count'] ) < 0.03;
				$result = $this->check( $id, $weight, $ok,
					$ok
						? __( 'Keyword usage looks natural, no stuffing detected.', 'dadsfam-seo' )
						: sprintf( __( 'Keyword appears %d times — reduce repetition to avoid a keyword-stuffing penalty.', 'dadsfam-seo' ), $kw_count )
				);
				break;

			case 'readability_sentence_len':
				if ( empty( $d['sentences'] ) ) { return $this->na_check( $id, $weight ); }
				$long  = array_filter( $d['sentences'], fn( $s ) => $this->word_count( $s ) > 20 );
				$pct   = count( $d['sentences'] ) > 0 ? count( $long ) / count( $d['sentences'] ) : 0;
				$ok    = $pct < 0.25;
				$score = $ok ? 1.0 : ( $pct < 0.5 ? 0.5 : 0.0 );
				$msg   = $ok
					? __( 'Sentence length is good — most sentences are easy to read.', 'dadsfam-seo' )
					: sprintf( __( '%.0f%% of sentences are too long. Aim to keep sentences under 20 words.', 'dadsfam-seo' ), $pct * 100 );
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
				break;

			case 'readability_paragraph':
				if ( empty( $d['paragraphs'] ) ) { return $this->na_check( $id, $weight ); }
				$long  = array_filter( $d['paragraphs'], fn( $p ) => $this->word_count( $p ) > 150 );
				$ok    = count( $long ) === 0;
				$result = $this->check( $id, $weight, $ok,
					$ok
						? __( 'Paragraph length is manageable — great for readability.', 'dadsfam-seo' )
						: sprintf( _n( '%d paragraph is very long. Break it up for better readability.', '%d paragraphs are very long. Break them up.', count( $long ), 'dadsfam-seo' ), count( $long ) )
				);
				break;

			case 'readability_transition':
				if ( $d['word_count'] < 100 ) { return $this->na_check( $id, $weight ); }
				$sentence_count = count( $d['sentences'] );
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
				$pct  = $sentence_count > 0 ? $with_transition / $sentence_count : 0;
				$ok   = $pct >= 0.3;
				$score = $ok ? 1.0 : ( $pct >= 0.1 ? 0.5 : 0.0 );
				$msg  = $ok
					? sprintf( __( 'Good use of transition words (%.0f%% of sentences).', 'dadsfam-seo' ), $pct * 100 )
					: sprintf( __( 'Only %.0f%% of sentences use transition words. Aim for 30%% for better flow.', 'dadsfam-seo' ), $pct * 100 );
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
				break;

			case 'readability_passive':
				$passive_indicators = [ ' was ', ' were ', ' been ', ' being ', ' is being ', ' are being ', ' were being ', ' has been ', ' have been ', ' will be ' ];
				$passive_count = 0;
				foreach ( $d['sentences'] as $s ) {
					foreach ( $passive_indicators as $pi ) {
						if ( stripos( $s, $pi ) !== false ) { $passive_count++; break; }
					}
				}
				$sentence_count = count( $d['sentences'] );
				$pct   = $sentence_count > 0 ? $passive_count / $sentence_count : 0;
				$ok    = $pct < 0.1;
				$score = $ok ? 1.0 : ( $pct < 0.2 ? 0.6 : 0.2 );
				$msg   = $ok
					? __( 'Great — minimal passive voice detected.', 'dadsfam-seo' )
					: sprintf( __( '%.0f%% passive voice sentences detected. Use active voice more often.', 'dadsfam-seo' ), $pct * 100 );
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
				break;

			case 'readability_fleschkincaid':
				$fk   = $this->flesch_kincaid( $d['plain_content'] );
				if ( $fk >= 60 )      { $score = 1.0; $msg = sprintf( __( 'Flesch Reading Ease: %.0f — easy to read.', 'dadsfam-seo' ), $fk ); }
				elseif ( $fk >= 30 )  { $score = 0.6; $msg = sprintf( __( 'Flesch Reading Ease: %.0f — moderately difficult. Simplify sentence structure.', 'dadsfam-seo' ), $fk ); }
				else                  { $score = 0.2; $msg = sprintf( __( 'Flesch Reading Ease: %.0f — very difficult to read. Shorten sentences and use simpler words.', 'dadsfam-seo' ), $fk ); }
				$result = [ 'id' => $id, 'score' => $score * $weight, 'weight' => $weight, 'status' => $this->score_to_status( $score ), 'message' => $msg ];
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
				$result = $this->check( $id, $weight, $found,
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
				$result = $this->check( $id, $weight, $has,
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
					$result = $this->check( $id, $weight, false,
						__( 'Open with a short, direct answer in the first paragraph — AI engines quote concise opening summaries.', 'dadsfam-seo' ) );
				} elseif ( $len <= 360 ) {
					$result = $this->check( $id, $weight, true,
						__( 'Opens with a concise, quotable answer — ideal for AI citations.', 'dadsfam-seo' ) );
				} else {
					$result = [ 'id' => $id, 'score' => 0.5 * $weight, 'weight' => $weight, 'status' => 'ok',
						'message' => __( 'Your opening paragraph is long. A tight 2–3 sentence summary up top is easier for AI engines to quote.', 'dadsfam-seo' ) ];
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
					$result = $this->check( $id, $weight, true,
						__( 'Contains concrete figures — AI engines strongly favour quoting specific data.', 'dadsfam-seo' ) );
				} elseif ( $stat_hits > 0 ) {
					$result = [ 'id' => $id, 'score' => 0.5 * $weight, 'weight' => $weight, 'status' => 'ok',
						'message' => __( 'Only a couple of concrete figures found. Add specific numbers, percentages, prices or dates — these are the passages AI engines quote.', 'dadsfam-seo' ) ];
				} else {
					$result = $this->check( $id, $weight, false,
						__( 'No concrete figures found. Add specific numbers, percentages, prices or dates — vague prose is rarely cited by AI engines.', 'dadsfam-seo' ) );
				}
				break;

			case 'geo_faq_pairs':
				// A question heading immediately followed by a short answer is the
				// single most quotable structure there is, and it is what makes a
				// page eligible for FAQ rich results.
				$pairs = self::extract_qa_pairs( $d['dom'] );
				$n     = count( $pairs );
				if ( $n >= 2 ) {
					$result = $this->check( $id, $weight, true,
						sprintf(
							/* translators: %d: number of question-and-answer pairs found */
							_n( '%d question-and-answer pair found — highly citable and FAQ-rich-result eligible.', '%d question-and-answer pairs found — highly citable and FAQ-rich-result eligible.', $n, 'dadsfam-seo' ),
							$n
						) );
				} elseif ( 1 === $n ) {
					$result = [ 'id' => $id, 'score' => 0.5 * $weight, 'weight' => $weight, 'status' => 'ok',
						'message' => __( 'One question-and-answer pair found. Two or more makes the page eligible for FAQ rich results and far easier for AI engines to quote.', 'dadsfam-seo' ) ];
				} else {
					$result = $this->check( $id, $weight, false,
						__( 'No question-and-answer pairs. Add question headings, each followed by a short, self-contained answer — the format AI engines quote most.', 'dadsfam-seo' ) );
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

				$result = $this->check( $id, $weight, $has_tldr,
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
						$result = $this->check( $id, $weight, false,
							__( 'The page has no headings, so AI engines have no way to split it into quotable sections. Add subheadings.', 'dadsfam-seo' ) );
					} else {
						$result = $this->na_check( $id, $weight );
					}
					break;
				}
				$longest = max( $section_words );
				if ( $longest <= 300 ) {
					$result = $this->check( $id, $weight, true,
						__( 'Sections are a good length — each one stands alone as a quotable chunk.', 'dadsfam-seo' ) );
				} elseif ( $longest <= 500 ) {
					$result = [ 'id' => $id, 'score' => 0.5 * $weight, 'weight' => $weight, 'status' => 'ok',
						'message' => sprintf(
							/* translators: %d: word count of the longest section */
							__( 'Your longest section runs to %d words. Breaking it with another subheading keeps each chunk self-contained for AI retrieval.', 'dadsfam-seo' ),
							$longest
						) ];
				} else {
					$result = $this->check( $id, $weight, false,
						sprintf(
							/* translators: %d: word count of the longest section */
							__( 'Your longest section runs to %d words with no subheading. AI engines chunk pages by heading, so long runs get cut mid-thought. Add subheadings.', 'dadsfam-seo' ),
							$longest
						) );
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
				$kw_q  = preg_quote( $d['kw'], '/' );
				$opening = mb_substr( $d['plain_content'], 0, 1200 );
				$defined = (bool) preg_match(
					'/\b' . $kw_q . '\b\s+(?:is|are|was|were|means|refers to|stands for|lets you|helps you|gives you)\b/iu',
					$opening
				);
				$result = $this->check( $id, $weight, $defined,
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
		$html = (string) preg_replace( '@</?(?:' . self::BLOCK_TAGS . ')\b[^>]*>@i', "\n\n", $html );
		$html = str_replace( array( '<', '>' ), array( ' <', '> ' ), $html );
		$text = wp_strip_all_tags( $html );
		$text = (string) preg_replace( '/[ \\t]+/u', ' ', $text );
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

		$sections = [ [ 'level' => 0, 'heading' => '', 'text' => '' ] ];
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

	private function na_check( string $id, int $weight ): array {
		return [ 'id' => $id, 'score' => $weight * 0.5, 'weight' => $weight, 'status' => 'na', 'message' => '' ];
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
		$words    = $this->word_count( $text );
		$sents    = count( $this->get_sentences( $text ) );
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
		$fk     = $this->flesch_kincaid( $plain );
		$score  = (int) min( 100, max( 0, $fk ) );
		return [ 'score' => $score, 'flesch_kincaid' => round( $fk, 1 ) ];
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
		];
	}

	// ─── Save score to post meta ─────────────────────────────────────────────

	public function update_post_score( int $post_id ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;
		$result = $this->analyse_post( $post_id );
		update_post_meta( $post_id, '_dfseo_score',         $result['seo_score'] );
		update_post_meta( $post_id, '_dfseo_score_grade',   $result['seo_grade'] );
		update_post_meta( $post_id, '_dfseo_geo_score',     $result['geo_score'] );
		update_post_meta( $post_id, '_dfseo_geo_grade',     $result['geo_grade'] );
		update_post_meta( $post_id, '_dfseo_word_count',    $result['word_count'] );
	}
}
