<?php
/**
 * DadsFam SEO — Operations layer.
 *
 * A thin, UI-independent façade over the plugin. Every method takes a plain
 * array and returns a plain array (or WP_Error), with no echoing, no nonces and
 * no wp_die(), so it is safe to call from a machine context — in particular the
 * WordPress Abilities API, which is how an AI assistant connected through an MCP
 * plugin (such as WPVibe) discovers and runs these actions on the site.
 *
 * This is the layer that lets an assistant actually do SEO work: analyse a page,
 * see both its SEO and GEO scores with the specific failing checks, rewrite the
 * title and meta description, find the site's weakest content, run the site
 * health audit and manage the AI-crawler and llms.txt settings.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stateless operations façade. All methods are static.
 */
class DFSEO_Operations {

	/**
	 * Capability required to change anything.
	 *
	 * @return string
	 */
	public static function capability(): string {
		return (string) apply_filters( 'dfseo_manage_capability', 'manage_options' );
	}

	/**
	 * Analyse one post and return its scores plus every check, so an assistant
	 * can see exactly what is failing rather than guessing from a number.
	 *
	 * @param array $input { @type int $post_id @type string $focus_keyword Optional override to test a different keyword. }
	 * @return array|WP_Error
	 */
	public static function analyse_post( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			return new WP_Error( 'dfseo_not_found', 'A valid post id is required.', array( 'status' => 404 ) );
		}

		$override = array();
		if ( ! empty( $input['focus_keyword'] ) ) {
			$override['focus_keyword'] = sanitize_text_field( (string) $input['focus_keyword'] );
		}

		$analysis = ( new DFSEO_Analysis() )->analyse_post( $post_id, $override );

		// Split the checks so the assistant can act on what is wrong first.
		$failing = array();
		$passing = array();
		foreach ( (array) $analysis['checks'] as $id => $c ) {
			$row = array(
				'id'      => $id,
				'status'  => $c['status'] ?? '',
				'message' => $c['message'] ?? '',
				'weight'  => $c['weight'] ?? 0,
				'geo'     => in_array( $id, DFSEO_Analysis::GEO_CHECKS, true ),
			);
			if ( in_array( $row['status'], array( 'bad', 'ok' ), true ) ) {
				$failing[] = $row;
			} elseif ( 'good' === $row['status'] ) {
				$passing[] = $row;
			}
		}

		// Heaviest problems first — that is the order worth fixing in.
		usort( $failing, static fn( $a, $b ) => $b['weight'] <=> $a['weight'] );

		return array(
			'post_id'           => $post_id,
			'title'             => get_the_title( $post_id ),
			'permalink'         => (string) get_permalink( $post_id ),
			'focus_keyword'     => $analysis['focus_keyword'],
			'seo_score'         => $analysis['seo_score'],
			'seo_grade'         => $analysis['seo_grade'],
			'geo_score'         => $analysis['geo_score'],
			'geo_grade'         => $analysis['geo_grade'],
			'readability_score' => $analysis['readability_score'],
			'word_count'        => $analysis['word_count'],
			'needs_work'        => $failing,
			'passing'           => $passing,
		);
	}

	/**
	 * The SEO meta currently stored against a post.
	 *
	 * @param array $input { @type int $post_id }
	 * @return array|WP_Error
	 */
	public static function get_post_seo( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			return new WP_Error( 'dfseo_not_found', 'A valid post id is required.', array( 'status' => 404 ) );
		}

		return array(
			'post_id'       => $post_id,
			'title'         => get_the_title( $post_id ),
			'permalink'     => (string) get_permalink( $post_id ),
			'seo_title'     => (string) get_post_meta( $post_id, '_dfseo_title', true ),
			'meta_desc'     => (string) get_post_meta( $post_id, '_dfseo_meta_desc', true ),
			'focus_keyword' => (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true ),
			'schema_type'   => (string) get_post_meta( $post_id, '_dfseo_schema_type', true ),
			'noindex'       => (bool) get_post_meta( $post_id, '_dfseo_noindex', true ),
			'nofollow'      => (bool) get_post_meta( $post_id, '_dfseo_nofollow', true ),
			'canonical'     => (string) get_post_meta( $post_id, '_dfseo_canonical', true ),
			'seo_score'     => (int) get_post_meta( $post_id, '_dfseo_score', true ),
			'geo_score'     => (int) get_post_meta( $post_id, '_dfseo_geo_score', true ),
		);
	}

	/**
	 * Write SEO meta for a post and re-score it immediately, so the returned
	 * score already reflects the change.
	 *
	 * @param array $input Fields to set; only the ones supplied are changed.
	 * @return array|WP_Error
	 */
	public static function update_post_seo( array $input ) {
		if ( ! current_user_can( self::capability() ) ) {
			return new WP_Error( 'dfseo_forbidden', 'You do not have permission to change SEO settings.', array( 'status' => 403 ) );
		}
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			return new WP_Error( 'dfseo_not_found', 'A valid post id is required.', array( 'status' => 404 ) );
		}

		$map = array(
			'seo_title'     => array( '_dfseo_title', 'sanitize_text_field' ),
			'meta_desc'     => array( '_dfseo_meta_desc', 'sanitize_textarea_field' ),
			'focus_keyword' => array( '_dfseo_focus_keyword', 'sanitize_text_field' ),
			'schema_type'   => array( '_dfseo_schema_type', 'sanitize_text_field' ),
			'canonical'     => array( '_dfseo_canonical', 'esc_url_raw' ),
		);

		$changed = array();
		foreach ( $map as $field => $spec ) {
			if ( array_key_exists( $field, $input ) ) {
				update_post_meta( $post_id, $spec[0], call_user_func( $spec[1], $input[ $field ] ) );
				$changed[] = $field;
			}
		}
		foreach ( array(
			'noindex'  => '_dfseo_noindex',
			'nofollow' => '_dfseo_nofollow',
		) as $field => $key ) {
			if ( array_key_exists( $field, $input ) ) {
				update_post_meta( $post_id, $key, $input[ $field ] ? 1 : 0 );
				$changed[] = $field;
			}
		}

		if ( empty( $changed ) ) {
			return new WP_Error( 'dfseo_no_changes', 'No recognised SEO fields were supplied to update.', array( 'status' => 400 ) );
		}

		// Re-score so the caller sees the effect of what it just wrote.
		( new DFSEO_Analysis() )->update_post_score( $post_id );

		return array(
			'post_id'   => $post_id,
			'updated'   => $changed,
			'seo_score' => (int) get_post_meta( $post_id, '_dfseo_score', true ),
			'geo_score' => (int) get_post_meta( $post_id, '_dfseo_geo_score', true ),
		);
	}

	/**
	 * Find the content that most needs attention, worst first. This is the
	 * "where do I start?" query.
	 *
	 * @param array $input { @type string $metric seo|geo @type int $threshold @type int $limit @type string $post_type }
	 * @return array
	 */
	public static function find_weak_content( array $input = array() ): array {
		$metric    = ( isset( $input['metric'] ) && 'geo' === $input['metric'] ) ? 'geo' : 'seo';
		$meta_key  = ( 'geo' === $metric ) ? '_dfseo_geo_score' : '_dfseo_score';
		$threshold = isset( $input['threshold'] ) ? max( 0, min( 100, absint( $input['threshold'] ) ) ) : 50;
		$limit     = isset( $input['limit'] ) ? max( 1, min( 100, absint( $input['limit'] ) ) ) : 20;
		$post_type = isset( $input['post_type'] ) ? sanitize_key( (string) $input['post_type'] ) : 'any';

		$q = new WP_Query(
			array(
				'post_type'      => 'any' === $post_type ? 'any' : $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'meta_value_num',
				'meta_key'       => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- ordering by the plugin's own score.
				'order'          => 'ASC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- bounded query on the plugin's own meta.
				'meta_query'     => array(
					array(
						'key'     => $meta_key,
						'value'   => $threshold,
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		$rows = array();
		foreach ( $q->posts as $p ) {
			$rows[] = array(
				'post_id'       => $p->ID,
				'title'         => get_the_title( $p ),
				'permalink'     => (string) get_permalink( $p ),
				'post_type'     => $p->post_type,
				'seo_score'     => (int) get_post_meta( $p->ID, '_dfseo_score', true ),
				'geo_score'     => (int) get_post_meta( $p->ID, '_dfseo_geo_score', true ),
				'focus_keyword' => (string) get_post_meta( $p->ID, '_dfseo_focus_keyword', true ),
			);
		}

		return array(
			'metric'    => $metric,
			'threshold' => $threshold,
			'count'     => count( $rows ),
			'rows'      => $rows,
		);
	}

	/**
	 * Site-wide score summary: how much content is great, ok or poor, for both
	 * SEO and GEO.
	 *
	 * @return array
	 */
	public static function get_site_overview(): array {
		global $wpdb;

		$out = array();
		foreach ( array(
			'seo' => '_dfseo_score',
			'geo' => '_dfseo_geo_score',
		) as $label => $key ) {
			$rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT pm.meta_value FROM {$wpdb->postmeta} pm
					 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					 WHERE pm.meta_key = %s AND p.post_status = 'publish'",
					$key
				)
			);

			$great = 0;
			$ok    = 0;
			$poor  = 0;
			$sum   = 0;
			foreach ( $rows as $v ) {
				$v    = (int) $v;
				$sum += $v;
				if ( $v >= 80 ) {
					++$great;
				} elseif ( $v >= 50 ) {
					++$ok;
				} else {
					++$poor;
				}
			}
			$n = count( $rows );

			$out[ $label ] = array(
				'scored'  => $n,
				'average' => $n > 0 ? (int) round( $sum / $n ) : 0,
				'great'   => $great,
				'ok'      => $ok,
				'poor'    => $poor,
			);
		}

		return $out;
	}

	/**
	 * Run the built-in site health audit.
	 *
	 * @return array
	 */
	public static function run_site_audit(): array {
		if ( ! class_exists( 'DFSEO_Health' ) ) {
			return array( 'checks' => array() );
		}
		$health = new DFSEO_Health();
		return array( 'audit' => $health->run() );
	}

	/**
	 * Settings the operations layer may read or write, with their sanitisers.
	 * Focused on the SEO/GEO knobs an assistant would sensibly adjust — not the
	 * whole option table.
	 *
	 * @return array<string,callable>
	 */
	private static function writable_settings(): array {
		return array(
			'home_title'          => static fn( $v ) => sanitize_text_field( (string) $v ),
			'home_description'    => static fn( $v ) => sanitize_textarea_field( (string) $v ),
			'separator'           => static fn( $v ) => sanitize_text_field( (string) $v ),
			'schema_org_name'     => static fn( $v ) => sanitize_text_field( (string) $v ),
			'schema_org_type'     => static fn( $v ) => sanitize_text_field( (string) $v ),
			'schema_enable'       => static fn( $v ) => $v ? 1 : 0,
			'og_enable'           => static fn( $v ) => $v ? 1 : 0,
			'breadcrumbs_enable'  => static fn( $v ) => $v ? 1 : 0,
			'noindex_archives'    => static fn( $v ) => $v ? 1 : 0,
			'noindex_tags'        => static fn( $v ) => $v ? 1 : 0,
			'noindex_author'      => static fn( $v ) => $v ? 1 : 0,
			'noindex_paged'       => static fn( $v ) => $v ? 1 : 0,
			'geo_llms_enable'     => static fn( $v ) => $v ? 1 : 0,
			'geo_llms_summary'    => static fn( $v ) => sanitize_textarea_field( (string) $v ),
			'geo_llms_post_count' => static fn( $v ) => max( 1, min( 500, absint( $v ) ) ),
			'geo_speakable'       => static fn( $v ) => $v ? 1 : 0,
			'geo_ai_control'      => static fn( $v ) => $v ? 1 : 0,
			'geo_ai_mode'         => static function ( $v ) {
				$v = sanitize_key( (string) $v );
				return in_array( $v, array( 'allow', 'block', 'custom' ), true ) ? $v : 'allow';
			},
			'ping_engines'        => static fn( $v ) => $v ? 1 : 0,
		);
	}

	/**
	 * Read the SEO and GEO settings.
	 *
	 * @return array
	 */
	public static function get_settings(): array {
		// Toggles that the front end treats as ON when the option has never
		// been saved. Reporting them as "" here made schema and Open Graph
		// look switched off to any assistant reading this — when they were
		// live the whole time. Report what the site actually does.
		$on_by_default = array( 'schema_enable', 'og_enable', 'breadcrumbs_enable', 'geo_speakable', 'ping_engines' );

		$out = array();
		foreach ( array_keys( self::writable_settings() ) as $name ) {
			$default      = in_array( $name, $on_by_default, true ) ? '1' : '';
			$out[ $name ] = get_option( 'dfseo_' . $name, $default );
		}
		$out['ai_bots_blocked'] = (array) get_option( 'dfseo_geo_ai_blocked', array() );

		return array(
			'settings' => $out,
			'llms_txt' => home_url( '/llms.txt' ),
			'sitemap'  => home_url( '/sitemap.xml' ),
		);
	}

	/**
	 * Change one or more SEO/GEO settings. Only the keys supplied are touched.
	 *
	 * @param array $input Partial settings.
	 * @return array|WP_Error
	 */
	public static function update_settings( array $input ) {
		if ( ! current_user_can( self::capability() ) ) {
			return new WP_Error( 'dfseo_forbidden', 'You do not have permission to change SEO settings.', array( 'status' => 403 ) );
		}

		$changed = array();
		foreach ( self::writable_settings() as $name => $sanitize ) {
			if ( array_key_exists( $name, $input ) ) {
				update_option( 'dfseo_' . $name, $sanitize( $input[ $name ] ) );
				$changed[] = $name;
			}
		}

		// The AI-crawler blocklist is a list of bot names.
		if ( isset( $input['ai_bots_blocked'] ) && is_array( $input['ai_bots_blocked'] ) ) {
			$known   = class_exists( 'DFSEO_GEO' ) ? array_keys( DFSEO_GEO::AI_BOTS ) : array();
			$blocked = array();
			foreach ( $input['ai_bots_blocked'] as $bot ) {
				$bot = sanitize_text_field( (string) $bot );
				if ( '' === $bot ) {
					continue;
				}
				// Accept known bots by key or by label; ignore anything else so a
				// typo cannot silently block nothing.
				if ( empty( $known ) || in_array( $bot, $known, true ) ) {
					$blocked[] = $bot;
				}
			}
			update_option( 'dfseo_geo_ai_blocked', $blocked );
			$changed[] = 'ai_bots_blocked';
		}

		if ( empty( $changed ) ) {
			return new WP_Error( 'dfseo_no_changes', 'No recognised settings were supplied to update.', array( 'status' => 400 ) );
		}

		// llms.txt is cached; a settings change must be reflected immediately.
		delete_transient( 'dfseo_llms_txt_cache' );
		delete_transient( 'dfseo_llms_full_txt_cache' );

		return array(
			'updated'  => $changed,
			'settings' => self::get_settings()['settings'],
		);
	}

	/**
	 * Re-score a batch of posts. Useful after a bulk content change, or to
	 * populate GEO scores across a site for the first time.
	 *
	 * @param array $input { @type int[] $post_ids @type int $limit @type string $post_type }
	 * @return array|WP_Error
	 */
	public static function rescore( array $input = array() ) {
		if ( ! current_user_can( self::capability() ) ) {
			return new WP_Error( 'dfseo_forbidden', 'You do not have permission to re-score content.', array( 'status' => 403 ) );
		}

		$analysis = new DFSEO_Analysis();
		$ids      = array();

		if ( ! empty( $input['post_ids'] ) && is_array( $input['post_ids'] ) ) {
			$ids = array_slice( array_filter( array_map( 'absint', $input['post_ids'] ) ), 0, 100 );
		} else {
			$limit     = isset( $input['limit'] ) ? max( 1, min( 100, absint( $input['limit'] ) ) ) : 25;
			$post_type = isset( $input['post_type'] ) ? sanitize_key( (string) $input['post_type'] ) : 'any';
			$q         = new WP_Query(
				array(
					'post_type'      => 'any' === $post_type ? 'any' : $post_type,
					'post_status'    => 'publish',
					'posts_per_page' => $limit,
					'fields'         => 'ids',
					'orderby'        => 'modified',
					'order'          => 'DESC',
				)
			);
			$ids       = array_map( 'absint', $q->posts );
		}

		$done = array();
		foreach ( $ids as $id ) {
			$analysis->update_post_score( $id );
			$done[] = array(
				'post_id'   => $id,
				'seo_score' => (int) get_post_meta( $id, '_dfseo_score', true ),
				'geo_score' => (int) get_post_meta( $id, '_dfseo_geo_score', true ),
			);
		}

		return array(
			'rescored' => count( $done ),
			'results'  => $done,
		);
	}

	/**
	 * Score a hypothetical version of a page without saving anything.
	 *
	 * This is the "try before you commit" call. An assistant drafting a title,
	 * meta description or body can see the resulting SEO and GEO scores first,
	 * then write once it has something that actually scores well, instead of
	 * saving a guess and re-scoring afterwards.
	 *
	 * @param array $input { @type int $post_id @type string $title @type string $meta_desc @type string $focus_keyword @type string $content }
	 * @return array|WP_Error
	 */
	public static function analyse_draft( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			return new WP_Error( 'dfseo_not_found', 'A valid post id is required for URL and permalink context.', array( 'status' => 404 ) );
		}

		$override = array();
		if ( isset( $input['title'] ) ) {
			$override['title'] = sanitize_text_field( (string) $input['title'] );
		}
		if ( isset( $input['meta_desc'] ) ) {
			$override['meta_desc'] = sanitize_textarea_field( (string) $input['meta_desc'] );
		}
		if ( isset( $input['focus_keyword'] ) ) {
			$override['focus_keyword'] = sanitize_text_field( (string) $input['focus_keyword'] );
		}
		if ( isset( $input['content'] ) ) {
			$override['content'] = wp_kses_post( (string) $input['content'] );
		}

		if ( empty( $override ) ) {
			return new WP_Error( 'dfseo_no_draft', 'Supply at least one of title, meta_desc, focus_keyword or content to test.', array( 'status' => 400 ) );
		}

		$analysis = ( new DFSEO_Analysis() )->analyse_post( $post_id, $override );

		$failing = array();
		foreach ( (array) $analysis['checks'] as $id => $c ) {
			if ( in_array( $c['status'], array( 'bad', 'ok' ), true ) ) {
				$failing[] = array(
					'id'      => $id,
					'status'  => $c['status'],
					'weight'  => (float) $c['weight'],
					'message' => (string) $c['message'],
				);
			}
		}
		usort(
			$failing,
			static function ( $a, $b ) {
				return $b['weight'] <=> $a['weight'];
			}
		);

		return array(
			'post_id'    => $post_id,
			'saved'      => false,
			'tested'     => array_keys( $override ),
			'seo_score'  => (int) $analysis['seo_score'],
			'geo_score'  => (int) $analysis['geo_score'],
			'word_count' => (int) $analysis['word_count'],
			'failing'    => $failing,
		);
	}

	/**
	 * Score one page against several candidate focus keywords and rank them.
	 *
	 * Picking a focus keyword is guesswork otherwise: the keyword has to appear
	 * in the title, the opening, a heading and the URL, and which candidate
	 * does that best is not obvious by eye. Nothing is written — the saved
	 * keyword is left exactly as it was.
	 *
	 * @param array $input { @type int $post_id @type array $keywords }
	 * @return array|WP_Error
	 */
	public static function compare_keywords( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			return new WP_Error( 'dfseo_not_found', 'A valid post id is required.', array( 'status' => 404 ) );
		}

		$keywords = isset( $input['keywords'] ) ? (array) $input['keywords'] : array();
		$keywords = array_values(
			array_unique(
				array_filter(
					array_map(
						static function ( $k ) {
							return sanitize_text_field( (string) $k );
						},
						$keywords
					)
				)
			)
		);

		if ( count( $keywords ) < 2 ) {
			return new WP_Error( 'dfseo_need_keywords', 'Supply at least two candidate keywords to compare.', array( 'status' => 400 ) );
		}
		$keywords = array_slice( $keywords, 0, 10 );

		$analysis = new DFSEO_Analysis();
		$rows     = array();

		foreach ( $keywords as $kw ) {
			$r              = $analysis->analyse_post( $post_id, array( 'focus_keyword' => $kw ) );
			$keyword_checks = array();
			foreach ( (array) $r['checks'] as $id => $c ) {
				if ( 0 === strpos( $id, 'keyword_' ) ) {
					$keyword_checks[ $id ] = (string) $c['status'];
				}
			}
			$rows[] = array(
				'keyword'        => $kw,
				'seo_score'      => (int) $r['seo_score'],
				'geo_score'      => (int) $r['geo_score'],
				'keyword_checks' => $keyword_checks,
			);
		}

		usort(
			$rows,
			static function ( $a, $b ) {
				return $b['seo_score'] <=> $a['seo_score'];
			}
		);

		return array(
			'post_id'    => $post_id,
			'saved'      => false,
			'current'    => (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true ),
			'best'       => $rows ? $rows[0]['keyword'] : '',
			'candidates' => $rows,
		);
	}

	/**
	 * Which GEO checks the site fails most often, across published content.
	 *
	 * A per-page GEO score says a page is weak; this says the whole site keeps
	 * failing the same two checks, which is the thing actually worth fixing.
	 *
	 * @param array $input { @type int $limit How many posts to sample. @type string $post_type }
	 * @return array
	 */
	public static function get_geo_report( array $input = array() ): array {
		$limit     = isset( $input['limit'] ) ? max( 1, min( 200, absint( $input['limit'] ) ) ) : 50;
		$post_type = isset( $input['post_type'] ) ? sanitize_key( (string) $input['post_type'] ) : 'any';

		$q = new WP_Query(
			array(
				'post_type'           => 'any' === $post_type ? 'any' : $post_type,
				'post_status'         => 'publish',
				'posts_per_page'      => $limit,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		$analysis = new DFSEO_Analysis();
		$tally    = array();
		$scores   = array();
		$worst    = array();

		foreach ( DFSEO_Analysis::GEO_CHECKS as $check_id ) {
			$tally[ $check_id ] = array(
				'check'   => $check_id,
				'failing' => 0,
				'passing' => 0,
			);
		}

		foreach ( $q->posts as $p ) {
			$r        = $analysis->analyse_post( $p->ID );
			$scores[] = (int) $r['geo_score'];

			foreach ( DFSEO_Analysis::GEO_CHECKS as $check_id ) {
				if ( ! isset( $r['checks'][ $check_id ] ) ) {
					continue;
				}
				$status = (string) $r['checks'][ $check_id ]['status'];
				if ( 'good' === $status ) {
					++$tally[ $check_id ]['passing'];
				} elseif ( 'na' !== $status ) {
					++$tally[ $check_id ]['failing'];
				}
			}

			$worst[] = array(
				'post_id'   => $p->ID,
				'title'     => get_the_title( $p ),
				'geo_score' => (int) $r['geo_score'],
			);
		}

		usort(
			$tally,
			static function ( $a, $b ) {
				return $b['failing'] <=> $a['failing'];
			}
		);
		usort(
			$worst,
			static function ( $a, $b ) {
				return $a['geo_score'] <=> $b['geo_score'];
			}
		);

		return array(
			'sampled'         => count( $scores ),
			'average_geo'     => $scores ? (int) round( array_sum( $scores ) / count( $scores ) ) : 0,
			'weakest_checks'  => array_values( $tally ),
			'weakest_content' => array_slice( $worst, 0, 10 ),
		);
	}

	/**
	 * Related published content this page could link to, and what it already
	 * links to. Wraps the same engine the editor sidebar uses.
	 *
	 * @param array $input { @type int $post_id @type string $keyword @type string $title }
	 * @return array|WP_Error
	 */
	public static function suggest_internal_links( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( ! $post ) {
			return new WP_Error( 'dfseo_not_found', 'A valid post id is required.', array( 'status' => 404 ) );
		}

		$keyword = isset( $input['keyword'] )
			? sanitize_text_field( (string) $input['keyword'] )
			: (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true );
		$title   = isset( $input['title'] ) ? sanitize_text_field( (string) $input['title'] ) : (string) $post->post_title;

		$request = new WP_REST_Request( 'GET', '/dfseo/v1/link-suggestions' );
		$request->set_param( 'post_id', $post_id );
		$request->set_param( 'keyword', $keyword );
		$request->set_param( 'title', $title );

		$response = ( new DFSEO_Analysis() )->rest_link_suggestions( $request );
		$data     = $response instanceof WP_REST_Response ? (array) $response->get_data() : array();

		return array(
			'post_id'     => $post_id,
			'keyword'     => $keyword,
			'suggestions' => $data['suggestions'] ?? array(),
		);
	}

	/**
	 * Apply SEO fields to several posts in one call, each re-scored.
	 *
	 * Every row is validated and applied independently, so one bad post id
	 * fails that row instead of the batch.
	 *
	 * @param array $input { @type array $posts List of rows, each with post_id plus any updatable field. }
	 * @return array|WP_Error
	 */
	public static function bulk_update_seo( array $input ) {
		if ( ! current_user_can( self::capability() ) ) {
			return new WP_Error( 'dfseo_forbidden', 'You do not have permission to change SEO settings.', array( 'status' => 403 ) );
		}

		$rows = isset( $input['posts'] ) ? (array) $input['posts'] : array();
		if ( empty( $rows ) ) {
			return new WP_Error( 'dfseo_no_rows', 'Supply a posts array, each row with a post_id.', array( 'status' => 400 ) );
		}
		$rows = array_slice( $rows, 0, 50 );

		$updated = array();
		$failed  = array();

		foreach ( $rows as $row ) {
			$result = self::update_post_seo( (array) $row );
			if ( is_wp_error( $result ) ) {
				$failed[] = array(
					'post_id' => isset( $row['post_id'] ) ? absint( $row['post_id'] ) : 0,
					'error'   => $result->get_error_message(),
				);
				continue;
			}
			$updated[] = $result;
		}

		return array(
			'updated' => count( $updated ),
			'failed'  => count( $failed ),
			'results' => $updated,
			'errors'  => $failed,
		);
	}

	/**
	 * IndexNow instant-indexing status: whether it is configured, whether it
	 * fires automatically, and what it recently submitted.
	 *
	 * @param array $input { @type int $limit Recent log entries to return. }
	 * @return array
	 */
	public static function get_indexing_status( array $input = array() ): array {
		$limit = isset( $input['limit'] ) ? max( 1, min( 100, absint( $input['limit'] ) ) ) : 20;
		$key   = (string) get_option( DFSEO_Indexing::OPT_INDEXNOW_KEY, '' );
		$log   = (array) get_option( DFSEO_Indexing::OPT_LOG, array() );

		return array(
			'indexnow_configured' => '' !== $key,
			'key_file_url'        => '' !== $key ? home_url( '/' . $key . '.txt' ) : '',
			'auto_submit'         => (bool) get_option( DFSEO_Indexing::OPT_AUTO_SUBMIT, false ),
			'recent_count'        => count( $log ),
			'recent'              => array_slice( $log, 0, $limit ),
		);
	}
}
