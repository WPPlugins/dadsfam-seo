<?php
/**
 * WP-CLI commands for DadsFam SEO.
 *
 * Only loaded when WP-CLI is running, so it costs a normal page load nothing.
 *
 * Everything here exists because the admin screens can't reasonably do it:
 * rescoring ten thousand products, auditing a whole site's meta from a
 * deploy script, or checking a site's SEO health over SSH without opening a
 * browser. Bulk work through a browser tab times out; through WP-CLI it just
 * runs.
 *
 *   wp dfseo doctor
 *   wp dfseo audit --post_type=product --format=csv
 *   wp dfseo rescore --post_type=post
 *   wp dfseo sitemap flush
 *   wp dfseo sitemap list
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Manage DadsFam SEO from the command line.
 */
class DFSEO_CLI {

	/**
	 * Check a site's SEO setup and report anything that will hurt it.
	 *
	 * Runs the same checks as the Site Health integration, plus a few that
	 * only make sense in bulk.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dfseo doctor
	 *
	 * @when after_wp_load
	 */
	public function doctor( $args, $assoc_args ) {
		$rows     = [];
		$problems = 0;

		$add = static function ( string $check, bool $ok, string $detail ) use ( &$rows, &$problems ) {
			$rows[] = [
				'check'  => $check,
				'status' => $ok ? 'OK' : 'PROBLEM',
				'detail' => $detail,
			];
			if ( ! $ok ) {
				$problems++;
			}
		};

		$public = '0' !== (string) get_option( 'blog_public' );
		$add(
			'Search engine visibility',
			$public,
			$public ? 'Indexing allowed' : 'Settings > Reading is blocking all search engines'
		);

		$permalinks = '' !== (string) get_option( 'permalink_structure' );
		$add(
			'Permalinks',
			$permalinks,
			$permalinks ? get_option( 'permalink_structure' ) : 'Plain permalinks break sitemap.xml and llms.txt'
		);

		$robots_file = file_exists( untrailingslashit( ABSPATH ) . '/robots.txt' );
		$add(
			'robots.txt',
			! $robots_file,
			$robots_file ? 'A physical robots.txt is overriding the plugin' : 'Managed by DadsFam SEO'
		);

		$home_title = '' !== trim( (string) get_option( 'dfseo_home_title', '' ) );
		$add( 'Homepage title', $home_title, $home_title ? 'Set' : 'No custom homepage SEO title' );

		$home_desc = '' !== trim( (string) get_option( 'dfseo_home_description', '' ) );
		$add( 'Homepage description', $home_desc, $home_desc ? 'Set' : 'No custom homepage meta description' );

		$logo = '' !== trim( (string) get_option( 'dfseo_schema_org_logo', '' ) );
		$add( 'Organisation logo', $logo, $logo ? 'Set' : 'Missing — required for Article rich results' );

		$sitemap_types = (array) get_option( 'dfseo_sitemap_post_types', [] );
		$add(
			'Sitemap content',
			! empty( $sitemap_types ),
			$sitemap_types ? implode( ', ', $sitemap_types ) : 'No post types selected for the sitemap'
		);

		// How much content is missing a description — the single biggest
		// bulk win on most sites.
		global $wpdb;
		$missing_desc = (int) $wpdb->get_var(
			"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
			  LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_dfseo_meta_desc'
			 WHERE p.post_status = 'publish'
			   AND p.post_type IN ('post','page')
			   AND ( m.meta_id IS NULL OR m.meta_value = '' )"
		);
		$add(
			'Meta descriptions',
			0 === $missing_desc,
			$missing_desc ? "{$missing_desc} published posts/pages have no hand-written description" : 'All filled in'
		);

		WP_CLI\Utils\format_items( 'table', $rows, [ 'check', 'status', 'detail' ] );

		if ( $problems ) {
			WP_CLI::warning( sprintf( '%d issue(s) found.', $problems ) );
		} else {
			WP_CLI::success( 'No problems found.' );
		}
	}

	/**
	 * List content and its SEO state.
	 *
	 * ## OPTIONS
	 *
	 * [--post_type=<type>]
	 * : Post type to audit. Default: post.
	 *
	 * [--missing=<field>]
	 * : Only show items missing this field. One of: title, description, keyword, image.
	 *
	 * [--limit=<number>]
	 * : Maximum rows. Default 200. Use 0 for everything.
	 *
	 * [--format=<format>]
	 * : Output format. table, csv, json, yaml. Default: table.
	 *
	 * ## EXAMPLES
	 *
	 *     wp dfseo audit --post_type=product --missing=description --format=csv > todo.csv
	 *
	 * @when after_wp_load
	 */
	public function audit( $args, $assoc_args ) {
		$post_type = (string) ( $assoc_args['post_type'] ?? 'post' );
		$missing   = (string) ( $assoc_args['missing'] ?? '' );
		$limit     = isset( $assoc_args['limit'] ) ? (int) $assoc_args['limit'] : 200;
		$format    = (string) ( $assoc_args['format'] ?? 'table' );

		if ( ! post_type_exists( $post_type ) ) {
			WP_CLI::error( "Post type '{$post_type}' does not exist." );
		}

		$posts = get_posts( [
			'post_type'        => $post_type,
			'post_status'      => 'publish',
			'posts_per_page'   => $limit > 0 ? $limit : -1,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => true,
		] );

		$rows = [];
		foreach ( $posts as $post ) {
			$title   = (string) get_post_meta( $post->ID, '_dfseo_title', true );
			$desc    = (string) get_post_meta( $post->ID, '_dfseo_meta_desc', true );
			$keyword = (string) get_post_meta( $post->ID, '_dfseo_focus_keyword', true );
			$image   = (int) get_post_meta( $post->ID, '_dfseo_og_image_id', true ) ?: (int) get_post_thumbnail_id( $post->ID );
			$score   = (int) get_post_meta( $post->ID, '_dfseo_score', true );

			if ( 'title' === $missing && '' !== $title )       continue;
			if ( 'description' === $missing && '' !== $desc )  continue;
			if ( 'keyword' === $missing && '' !== $keyword )   continue;
			if ( 'image' === $missing && $image )              continue;

			$rows[] = [
				'ID'          => $post->ID,
				'title'       => mb_substr( wp_strip_all_tags( get_the_title( $post ) ), 0, 45 ),
				'score'       => $keyword ? $score : '-',
				'seo_title'   => '' !== $title ? 'yes' : 'NO',
				'description' => '' !== $desc ? 'yes' : 'NO',
				'keyword'     => '' !== $keyword ? 'yes' : 'NO',
				'image'       => $image ? 'yes' : 'NO',
				'url'         => get_permalink( $post ),
			];
		}

		if ( ! $rows ) {
			WP_CLI::success( 'Nothing to report — everything checked is filled in.' );
			return;
		}

		WP_CLI\Utils\format_items(
			$format,
			$rows,
			[ 'ID', 'title', 'score', 'seo_title', 'description', 'keyword', 'image', 'url' ]
		);
	}

	/**
	 * Recalculate SEO scores in bulk.
	 *
	 * The editor scores one post at a time as you type. After a bulk import,
	 * a migration from another plugin, or a change to your title templates,
	 * every stored score is stale and there is no way to refresh them all
	 * from the dashboard.
	 *
	 * ## OPTIONS
	 *
	 * [--post_type=<type>]
	 * : Post type to rescore. Default: post.
	 *
	 * [--limit=<number>]
	 * : Maximum posts to process. Default 0 (all).
	 *
	 * ## EXAMPLES
	 *
	 *     wp dfseo rescore --post_type=product
	 *
	 * @when after_wp_load
	 */
	public function rescore( $args, $assoc_args ) {
		$post_type = (string) ( $assoc_args['post_type'] ?? 'post' );
		$limit     = isset( $assoc_args['limit'] ) ? (int) $assoc_args['limit'] : 0;

		if ( ! post_type_exists( $post_type ) ) {
			WP_CLI::error( "Post type '{$post_type}' does not exist." );
		}
		if ( ! class_exists( 'DFSEO_Analysis' ) ) {
			WP_CLI::error( 'The analysis engine is unavailable.' );
		}

		$ids = get_posts( [
			'post_type'        => $post_type,
			'post_status'      => 'publish',
			'posts_per_page'   => $limit > 0 ? $limit : -1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		] );

		if ( ! $ids ) {
			WP_CLI::success( 'No published content of that type.' );
			return;
		}

		$analysis = dfseo()->analysis;
		$bar      = WP_CLI\Utils\make_progress_bar( 'Rescoring', count( $ids ) );
		$done     = 0;
		$skipped  = 0;

		foreach ( $ids as $id ) {
			$keyword = (string) get_post_meta( $id, '_dfseo_focus_keyword', true );
			if ( '' === $keyword ) {
				$skipped++;
				$bar->tick();
				continue;
			}

			if ( method_exists( $analysis, 'update_post_score' ) ) {
				$analysis->update_post_score( (int) $id );
			} else {
				// Last resort: a normal save triggers whatever the analysis
				// engine hooks, without changing any content.
				wp_update_post( [ 'ID' => (int) $id ] );
			}

			$done++;
			$bar->tick();

			// Keep memory flat on very large catalogues.
			if ( 0 === $done % 200 ) {
				self::flush_caches();
			}
		}
		$bar->finish();

		WP_CLI::success( sprintf( 'Rescored %d item(s). Skipped %d with no focus keyword.', $done, $skipped ) );
	}

	/**
	 * Sitemap tools.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : flush (clear the cache and rewrite rules) or list (show sitemap URLs).
	 *
	 * ## EXAMPLES
	 *
	 *     wp dfseo sitemap flush
	 *     wp dfseo sitemap list
	 *
	 * @when after_wp_load
	 */
	public function sitemap( $args, $assoc_args ) {
		$action = strtolower( (string) ( $args[0] ?? '' ) );

		if ( 'flush' === $action ) {
			if ( class_exists( 'DFSEO_Sitemap' ) ) {
				DFSEO_Sitemap::bust_cache();
			}
			flush_rewrite_rules();
			WP_CLI::success( 'Sitemap cache cleared and rewrite rules flushed.' );
			return;
		}

		if ( 'list' === $action ) {
			$rows  = [ [ 'sitemap' => 'index', 'url' => home_url( '/sitemap.xml' ) ] ];
			foreach ( (array) get_option( 'dfseo_sitemap_post_types', [] ) as $pt ) {
				$rows[] = [ 'sitemap' => $pt, 'url' => home_url( "/sitemap-{$pt}-1.xml" ) ];
			}
			foreach ( (array) get_option( 'dfseo_sitemap_taxonomies', [] ) as $tax ) {
				$rows[] = [ 'sitemap' => "tax-{$tax}", 'url' => home_url( "/sitemap-tax-{$tax}.xml" ) ];
			}
			if ( function_exists( 'dfseo_is_premium' ) && dfseo_is_premium() ) {
				$rows[] = [ 'sitemap' => 'news', 'url' => home_url( '/sitemap-news.xml' ) ];
			}
			WP_CLI\Utils\format_items( 'table', $rows, [ 'sitemap', 'url' ] );
			return;
		}

		WP_CLI::error( "Unknown action '{$action}'. Use flush or list." );
	}

	/** Free memory between batches on large sites. */
	private static function flush_caches(): void {
		global $wpdb, $wp_object_cache;
		$wpdb->queries = [];
		if ( is_object( $wp_object_cache ) ) {
			foreach ( [ 'group_ops', 'stats', 'memcache_debug', 'cache' ] as $prop ) {
				if ( property_exists( $wp_object_cache, $prop ) ) {
					$wp_object_cache->$prop = [];
				}
			}
			if ( method_exists( $wp_object_cache, '__remoteset' ) ) {
				$wp_object_cache->__remoteset();
			}
		}
	}
	/**
	 * The self-learning SEO Brain: see what it knows, run it, apply or undo its fixes.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : status | learn | fixes | apply | undo | mode
	 *
	 * [<value>]
	 * : apply: a fix ID or "all". undo: a journal ID or "all". mode: ask, autopilot or off.
	 *
	 * [--type=<type>]
	 * : Only fixes of this type: keyword, description, alt, schema, setting or link.
	 *
	 * [--format=<format>]
	 * : table or json.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp dfseo brain status
	 *     wp dfseo brain learn
	 *     wp dfseo brain fixes --type=description
	 *     wp dfseo brain apply all
	 *     wp dfseo brain undo all
	 *     wp dfseo brain mode autopilot
	 *
	 * @when after_wp_load
	 */
	public function brain( $args, $assoc_args ) {
		$brain  = DFSEO_Brain::instance();
		$action = $args[0] ?? 'status';
		$value  = $args[1] ?? '';
		$type   = isset( $assoc_args['type'] ) ? sanitize_key( $assoc_args['type'] ) : '';
		$format = $assoc_args['format'] ?? 'table';

		switch ( $action ) {
			case 'status':
				$s = DFSEO_Brain::snapshot();
				if ( 'json' === $format ) {
					WP_CLI::line( (string) wp_json_encode( $s ) );
					return;
				}
				WP_CLI::line( sprintf( 'Mode: %s · learning %s · knows the site: %d%%', $s['settings']['mode'], $s['settings']['learning'] ? 'on' : 'off', $s['readiness'] ) );
				WP_CLI::line( sprintf( 'Pages learned: %d of %d · phrases known: %d · passes: %d', $s['model']['docs'], $s['progress']['total'], $s['model']['vocab'], $s['model']['passes'] ) );
				WP_CLI::line( sprintf( 'Fixes waiting: %d (%s) · fixes made: %d · points gained: %d', $s['waiting'], http_build_query( array_filter( $s['counts'] ), '', ', ' ), array_sum( (array) $s['made'] ), $s['points'] ) );
				foreach ( (array) $s['alerts'] as $a ) {
					WP_CLI::warning( $a['title'] );
				}
				return;
			case 'learn':
				$rounds = 0;
				do {
					$p = $brain->cycle( 'cli', 10.0 );
					WP_CLI::line( sprintf( 'Read %d of %d pages…', $p['learned'], $p['total'] ) );
					++$rounds;
				} while ( ! $p['complete'] && $rounds < 200 );
				WP_CLI::success( sprintf( 'Learned. %d fixes waiting.', count( DFSEO_Brain::queue() ) ) );
				return;
			case 'fixes':
				$rows = array();
				foreach ( DFSEO_Brain::queue() as $f ) {
					if ( '' !== $type && $f['type'] !== $type ) {
						continue;
					}
					$rows[] = array(
						'id'         => $f['id'],
						'type'       => $f['type'],
						'page'       => $f['label'],
						'after'      => $f['after'],
						'confidence' => $f['confidence'],
					);
				}
				WP_CLI\Utils\format_items( $format, $rows, array( 'id', 'type', 'page', 'after', 'confidence' ) );
				return;
			case 'apply':
				if ( 'all' === $value ) {
					$r = $brain->apply_all( $type );
					WP_CLI::success( sprintf( 'Applied %d, skipped %d.', $r['applied'], $r['skipped'] ) );
					return;
				}
				$r = $brain->apply( (string) $value, 'you' );
				$r['ok'] ? WP_CLI::success( $r['message'] ) : WP_CLI::error( $r['message'] );
				return;
			case 'undo':
				if ( 'all' === $value ) {
					$r = $brain->undo_all();
					WP_CLI::success( sprintf( 'Undone %d, kept %d.', $r['undone'], $r['kept'] ) );
					return;
				}
				$r = $brain->undo( (string) $value );
				$r['ok'] ? WP_CLI::success( $r['message'] ) : WP_CLI::error( $r['message'] );
				return;
			case 'mode':
				if ( ! in_array( $value, array( 'ask', 'autopilot', 'off' ), true ) ) {
					WP_CLI::error( 'Mode must be ask, autopilot or off.' );
				}
				DFSEO_Brain::update_settings( array( 'mode' => $value ) );
				WP_CLI::success( 'Mode set to ' . $value . '.' );
				return;
		}
		WP_CLI::error( 'Unknown action. Use status, learn, fixes, apply, undo or mode.' );
	}
}

WP_CLI::add_command( 'dfseo', 'DFSEO_CLI' );
