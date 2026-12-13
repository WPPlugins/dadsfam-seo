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

		// 2.18.2: a draft (or any post whose score is not stored) used to read as
		// 0/0. Now it gets the analyser's real score, and says where it came from.
		return array_merge(
			array(
				'post_id'       => $post_id,
				'title'         => get_the_title( $post_id ),
				'permalink'     => (string) get_permalink( $post_id ),
				'status'        => (string) get_post_status( $post_id ),
				'seo_title'     => (string) get_post_meta( $post_id, '_dfseo_title', true ),
				'meta_desc'     => (string) get_post_meta( $post_id, '_dfseo_meta_desc', true ),
				'focus_keyword' => (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true ),
				'schema_type'   => (string) get_post_meta( $post_id, '_dfseo_schema_type', true ),
				'noindex'       => (bool) get_post_meta( $post_id, '_dfseo_noindex', true ),
				'nofollow'      => (bool) get_post_meta( $post_id, '_dfseo_nofollow', true ),
				'canonical'     => (string) get_post_meta( $post_id, '_dfseo_canonical', true ),
			),
			self::post_scores( $post_id )
		);
	}

	/**
	 * A post's SEO and GEO scores. Published public content keeps a stored
	 * score (2.13.0); anything else (a draft, pending, private or scheduled post
	 * not yet scored) gets the analyser's score right now, the same checks as
	 * analyse-post, so it never reads as 0/0. If the analyser truly cannot run,
	 * the answer is scored: false with one plain sentence and no numbers.
	 *
	 * @since 2.18.2
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private static function post_scores( int $post_id ): array {
		if ( metadata_exists( 'post', $post_id, '_dfseo_score' ) && '' !== (string) get_post_meta( $post_id, '_dfseo_score', true ) ) {
			$out = array(
				'scored'       => true,
				'score_source' => 'stored',
				'seo_score'    => (int) get_post_meta( $post_id, '_dfseo_score', true ),
				'seo_grade'    => (string) get_post_meta( $post_id, '_dfseo_score_grade', true ),
				'geo_score'    => (int) get_post_meta( $post_id, '_dfseo_geo_score', true ),
				'geo_grade'    => (string) get_post_meta( $post_id, '_dfseo_geo_grade', true ),
			);
			return array_filter( $out, static fn( $v ) => '' !== $v );
		}
		$analysis = array();
		try {
			$analysis = ( new DFSEO_Analysis() )->analyse_post( $post_id );
		} catch ( \Throwable $e ) {
			$analysis = array();
		}
		if ( empty( $analysis['checks'] ) || ! isset( $analysis['seo_score'], $analysis['geo_score'] ) ) {
			return array(
				'scored' => false,
				'note'   => 'The SEO analyser could not score this post just now, so no score is given (try analyse-post).',
			);
		}
		$status = (string) get_post_status( $post_id );
		$label  = get_post_status_object( $status );
		$label  = $label ? strtolower( (string) $label->label ) : $status;
		return array(
			'scored'       => true,
			'score_source' => 'live',
			'seo_score'    => (int) $analysis['seo_score'],
			'seo_grade'    => (string) $analysis['seo_grade'],
			'geo_score'    => (int) $analysis['geo_score'],
			'geo_grade'    => (string) $analysis['geo_grade'],
			'note'         => 'publish' === $status
				? 'This post had no stored score, so these are the analyser\'s scores right now (the same checks as analyse-post).'
				: sprintf( 'Scores are stored once a post is published; this one is %s, so these are the analyser\'s scores right now (the same checks as analyse-post).', $label ),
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

		// 2.18.2: read every field back, so the caller knows it really saved. The
		// value is compared with what WordPress's own sanitisers make of the input
		// (update_post_meta() unslashes it and runs the registered sanitiser),
		// and a non-empty value that ended up empty counts as not saved.
		$saved   = array();
		$subtype = (string) get_post_type( $post_id );
		$keys    = array(
			'noindex'  => array( '_dfseo_noindex', null ),
			'nofollow' => array( '_dfseo_nofollow', null ),
		);
		foreach ( array_merge( $map, $keys ) as $field => $spec ) {
			if ( ! array_key_exists( $field, $input ) ) {
				continue;
			}
			$asked           = null === $spec[1] ? ( $input[ $field ] ? 1 : 0 ) : call_user_func( $spec[1], $input[ $field ] );
			$expect          = (string) sanitize_meta( $spec[0], wp_unslash( $asked ), 'post', $subtype );
			$stored          = (string) get_post_meta( $post_id, $spec[0], true );
			$sent            = null !== $spec[1] && is_scalar( $input[ $field ] ) && '' !== trim( (string) $input[ $field ] );
			$saved[ $field ] = $stored === $expect && ! ( '' === $stored && $sent );
		}

		// Re-score so the caller sees the effect of what it just wrote.
		( new DFSEO_Analysis() )->update_post_score( $post_id );

		$out = array(
			'post_id'   => $post_id,
			'updated'   => $changed,
			'saved'     => $saved,
			'all_saved' => ! in_array( false, $saved, true ),
		);
		if ( ! $out['all_saved'] ) {
			$out['not_saved'] = 'These fields did not keep the value sent (the plugin\'s checks refused or changed it): ' . implode( ', ', array_keys( array_filter( $saved, static fn( $ok ) => ! $ok ) ) ) . '. get-post-seo shows what is stored.';
		}
		return array_merge( $out, self::post_scores( $post_id ) );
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
		$threshold = isset( $input['threshold'] ) ? max( 0, min( 101, absint( $input['threshold'] ) ) ) : 50;
		$limit     = isset( $input['limit'] ) ? max( 1, min( 100, absint( $input['limit'] ) ) ) : 20;
		$post_type = isset( $input['post_type'] ) ? sanitize_key( (string) $input['post_type'] ) : 'any';
		$hidden    = ! empty( $input['include_hidden'] );

		// Public content only (2.13.0): 'any' used to take in every post type
		// that had ever been saved, private records included. Pages kept out
		// of search on purpose (noindex, cart, checkout, account) are left
		// out too unless asked for: there is nothing to rank there.
		$public = DFSEO_Content::scorable_post_types();
		$types  = 'any' === $post_type ? $public : array_values( array_intersect( array( $post_type ), $public ) );
		if ( ! $types ) {
			return array(
				'metric'    => $metric,
				'threshold' => $threshold,
				'count'     => 0,
				'rows'      => array(),
			);
		}

		$meta_query = array(
			'relation' => 'AND',
			'score'    => array(
				'key'     => $meta_key,
				'value'   => $threshold,
				'compare' => '<',
				'type'    => 'NUMERIC',
			),
		);
		if ( ! $hidden ) {
			$meta_query['indexed'] = array(
				'relation' => 'OR',
				array(
					'key'     => '_dfseo_noindex',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_dfseo_noindex',
					'value'   => '1',
					'compare' => '!=',
				),
			);
		}

		$q = new WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => 'publish',
				'post__not_in'   => $hidden ? array() : DFSEO_Content::hidden_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- a short list: the shop's system pages and pages found hidden from search.
				'posts_per_page' => $limit,
				'orderby'        => array( 'score' => 'ASC' ),
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- bounded query on the plugin's own meta.
				'meta_query'     => $meta_query,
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

		// Public, published content that is meant to be found (2.13.0). This
		// used to count every post type that had ever been saved, so private
		// records with a "0 words" score dragged the average down: 716 items
		// averaging 50 on a site whose 246 real pages average about 78.
		$types  = DFSEO_Content::scorable_post_types();
		$system = DFSEO_Content::hidden_ids();
		$out    = array();
		if ( ! $types ) {
			$types = array( 'post', 'page' );
		}
		$in_types  = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$in_system = $system ? implode( ', ', array_fill( 0, count( $system ), '%d' ) ) : '0';
		$hidden    = 0;
		foreach ( array(
			'seo' => '_dfseo_score',
			'geo' => '_dfseo_geo_score',
		) as $label => $key ) {
			$sql = "SELECT pm.meta_value FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 LEFT JOIN {$wpdb->postmeta} ni ON ni.post_id = p.ID AND ni.meta_key = '_dfseo_noindex'
				 WHERE pm.meta_key = %s AND p.post_status = 'publish' AND p.post_type IN ($in_types)
				   AND p.ID NOT IN ($in_system) AND ( ni.meta_id IS NULL OR ni.meta_value != '1' )";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- one aggregate read; the IN lists are only placeholders, prepared here.
			$rows = $wpdb->get_col( $wpdb->prepare( $sql, array_merge( array( $key ), $types, $system ) ) );
			if ( 'seo' === $label ) {
				$all_sql = "SELECT COUNT(*) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish' AND p.post_type IN ($in_types)";
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- as above.
				$hidden = max( 0, (int) $wpdb->get_var( $wpdb->prepare( $all_sql, array_merge( array( $key ), $types ) ) ) - count( $rows ) );
			}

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

		$out['counted'] = array(
			'post_types'          => $types,
			'left_out_on_purpose' => $hidden,
			'why'                 => 'Only published content of public post types is scored. Pages kept out of search on purpose (noindex, cart, checkout, my account) are left out of these numbers.',
		);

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
			// 2.13.0: site verification. A Google HTML-file name is turned
			// into the file it names, never a meta tag (see update_settings()).
			'google_verify'       => static fn( $v ) => DFSEO_Meta::sanitize_verification( (string) $v, 'dfseo_google_verify' ),
			'bing_verify'         => static fn( $v ) => DFSEO_Meta::sanitize_verification( (string) $v, 'dfseo_bing_verify' ),
		);
	}

	/**
	 * Settings that are only ever true for one site. get_settings() reports
	 * whether they are set, never their values, so copying one site's
	 * settings onto another cannot carry them across: that is how one
	 * site's Google verification ended up on another (2.13.0).
	 *
	 * @return string[]
	 */
	private static function site_specific_settings(): array {
		return array( 'google_verify', 'bing_verify' );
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
			if ( in_array( $name, self::site_specific_settings(), true ) ) {
				continue;
			}
			$default      = in_array( $name, $on_by_default, true ) ? '1' : '';
			$out[ $name ] = get_option( 'dfseo_' . $name, $default );
		}
		$out['ai_bots_blocked'] = (array) get_option( 'dfseo_geo_ai_blocked', array() );

		$verification = array();
		foreach ( DFSEO_Meta::verification_services() as $option => $service ) {
			$verification[ $service['label'] ] = '' !== (string) get_option( $option, '' ) ? 'set' : 'not set';
		}
		$google_file = (string) get_option( DFSEO_Meta::GOOGLE_FILE_OPTION, '' );

		return array(
			'settings'          => $out,
			// Whether each code is set, never the code: codes belong to one
			// site and must not be copied to another.
			'site_verification' => array(
				'meta_tags'   => $verification,
				'google_file' => '' !== $google_file ? home_url( '/' . $google_file . '.html' ) : '',
			),
			'regional_editions' => DFSEO_Hreflang::editions(),
			'sitemap_lists'     => array(
				'post_types' => DFSEO_Sitemap::post_types(),
				'taxonomies' => DFSEO_Sitemap::taxonomies(),
			),
			'llms_txt'          => home_url( '/llms.txt' ),
			'sitemap'           => home_url( '/sitemap.xml' ),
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
		$notes   = array();
		foreach ( self::writable_settings() as $name => $sanitize ) {
			if ( array_key_exists( $name, $input ) ) {
				$file = 'google_verify' === $name ? DFSEO_Meta::google_file_from_input( (string) $input[ $name ] ) : '';
				if ( '' !== $file ) {
					$notes[] = in_array( $file, DFSEO_Meta::RETIRED_TOKENS, true )
						? sprintf( '"%s" is the example DadsFam SEO used to show in this field, not this site\'s code, so it was rejected and nothing was saved. Use the code from Search Console\'s "HTML tag" verification method.', $file )
						: sprintf( '"%1$s" is the name of Google\'s HTML verification file, not a meta tag code, so it was not put in a meta tag. The site now serves that file at %2$s; press Verify in Search Console. For the meta tag method, send the code from Google\'s "HTML tag" option instead.', $file, home_url( '/' . $file . '.html' ) );
				}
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

		$out = array(
			'updated'  => $changed,
			'settings' => self::get_settings()['settings'],
		);
		if ( $notes ) {
			$out['notes'] = $notes;
		}
		return $out;
	}

	/**
	 * Regional editions (hreflang between country sites), and whether the
	 * other editions agree.
	 *
	 * @since 2.13.0
	 *
	 * @param array $input { @type bool $check Read the other editions now. }
	 * @return array
	 */
	public static function get_regional_editions( array $input = array() ): array {
		$set   = DFSEO_Hreflang::editions();
		$twins = count( $set['editions'] ) > 1
			? ( ! empty( $input['check'] ) ? DFSEO_Hreflang::twin_report( true ) : DFSEO_Hreflang::twin_report_cached() )
			: array();
		return array(
			'regional_editions' => $set,
			'front_page_tags'   => count( $set['editions'] ) > 1 ? DFSEO_Hreflang::expected_front_set( $set ) : array(),
			'hreflang_enabled'  => '1' === (string) get_option( 'dfseo_hreflang_enable', '1' ),
			'other_editions'    => null === $twins ? 'not checked yet: call again with check=true' : $twins,
		);
	}

	/**
	 * Set the regional editions. Every site in the set must be given the same
	 * list; this site has to be one of the editions.
	 *
	 * @since 2.13.0
	 *
	 * @param array $input editions (lang + url rows), x_default (URL or language), same_path (bool).
	 * @return array|WP_Error
	 */
	public static function set_regional_editions( array $input ) {
		if ( ! current_user_can( self::capability() ) ) {
			return new WP_Error( 'dfseo_forbidden', 'You do not have permission to change SEO settings.', array( 'status' => 403 ) );
		}
		$saved = DFSEO_Hreflang::save_editions( $input );
		if ( is_wp_error( $saved ) ) {
			$saved->add_data( array( 'status' => 400 ) );
			return $saved;
		}
		$out         = self::get_regional_editions( array( 'check' => ! empty( $saved['editions'] ) ) );
		$out['note'] = $saved['editions']
			? 'Saved. The front page now carries these tags. Save the identical list on every other edition; other_editions shows whether each one already agrees.'
			: 'Regional editions switched off.';
		return $out;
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
			$public    = DFSEO_Content::scorable_post_types();
			$types     = 'any' === $post_type ? $public : array_values( array_intersect( array( $post_type ), $public ) );
			if ( $types ) {
				$q   = new WP_Query(
					array(
						'post_type'      => $types,
						'post_status'    => 'publish',
						'posts_per_page' => $limit,
						'fields'         => 'ids',
						'orderby'        => 'modified',
						'order'          => 'DESC',
					)
				);
				$ids = array_map( 'absint', $q->posts );
			}
		}

		$done    = array();
		$skipped = array();
		foreach ( $ids as $id ) {
			// Only public, published content is scored (2.13.0). Asking for
			// anything else clears whatever stray score it had and says so.
			if ( ! DFSEO_Content::is_scorable( $id ) ) {
				$analysis->update_post_score( $id );
				$skipped[] = $id;
				continue;
			}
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
			'skipped'  => $skipped,
			'note'     => $skipped ? 'Skipped: not public, published content, so it is not scored.' : '',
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

		// Public content meant to be found (2.13.0), not every post type and
		// not the noindexed or cart/checkout pages.
		$public = DFSEO_Content::scorable_post_types();
		$types  = 'any' === $post_type ? $public : array_values( array_intersect( array( $post_type ), $public ) );
		$q      = new WP_Query(
			array(
				'post_type'           => $types ? $types : array( '__dfseo_none__' ),
				'post_status'         => 'publish',
				'post__not_in'        => DFSEO_Content::hidden_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- a short list: the shop's system pages and pages found hidden from search.
				'posts_per_page'      => $limit,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- bounded sample, the plugin's own flag.
				'meta_query'          => array(
					'relation' => 'OR',
					array(
						'key'     => '_dfseo_noindex',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_dfseo_noindex',
						'value'   => '1',
						'compare' => '!=',
					),
				),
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
			// On unless switched off, as the Instant Indexing tab treats it: a
			// site that never saved the tab submits, so say so (2.18.1).
			'auto_submit'         => '1' === (string) get_option( DFSEO_Indexing::OPT_AUTO_SUBMIT, '1' ),
			'recent_count'        => count( $log ),
			'recent'              => array_slice( $log, 0, $limit ),
		);
	}
}
