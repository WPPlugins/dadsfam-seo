<?php
/**
 * Dashboard (2.11.0).
 *
 * Answers the owner's real question first: can people find this site on
 * Google and in AI answers? The ring is built from real site checks, and the
 * hero shows the homepage as Google shows it and as AI assistants read it.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'Permission denied.', 'dadsfam-seo' ) );
}

$dfseo_premium = dfseo_is_premium();
$dfseo_set_url = admin_url( 'admin.php?page=dfseo-settings' );

// Content: published content of every public post type that is meant to be
// found. Pages set to noindex and the shop's cart, checkout and account
// pages have nothing to rank, so they are not counted (2.13.0).
$dfseo_ids = array_map(
	'intval',
	( new WP_Query(
		array(
			'post_type'      => DFSEO_Content::query_post_types(),
			'post_status'    => 'publish',
			'post__not_in'   => DFSEO_Content::hidden_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- a short list: the shop's system pages and pages found hidden from search.
			'posts_per_page' => 500,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	) )->posts
);
if ( $dfseo_ids ) {
	update_meta_cache( 'post', $dfseo_ids );
	$dfseo_ids = array_values(
		array_filter(
			$dfseo_ids,
			static function ( $dfseo_pid ) {
				return '1' !== (string) get_post_meta( $dfseo_pid, '_dfseo_noindex', true );
			}
		)
	);
}

$dfseo_great   = 0;
$dfseo_ok      = 0;
$dfseo_poor    = 0;
$dfseo_no_kw   = 0;
$dfseo_improve = array();
$dfseo_missing = array();
foreach ( $dfseo_ids as $dfseo_id ) {
	$dfseo_pscore = (int) get_post_meta( $dfseo_id, '_dfseo_score', true );
	if ( ! get_post_meta( $dfseo_id, '_dfseo_focus_keyword', true ) ) {
		++$dfseo_no_kw;
		$dfseo_missing[] = $dfseo_id;
		continue;
	}
	if ( $dfseo_pscore >= 80 ) {
		++$dfseo_great;
		continue;
	}
	if ( $dfseo_pscore >= 50 ) {
		++$dfseo_ok;
	} else {
		++$dfseo_poor;
	}
	$dfseo_improve[] = array(
		'id'    => $dfseo_id,
		'score' => $dfseo_pscore,
	);
}
$dfseo_total = count( $dfseo_ids );
usort(
	$dfseo_improve,
	function ( $a, $b ) {
		return $a['score'] <=> $b['score'];
	}
);
$dfseo_improve = array_slice( $dfseo_improve, 0, 6 );

// Site checks.
$dfseo_visible = '1' === (string) get_option( 'blog_public', '1' );
$dfseo_https   = is_ssl() || 0 === strpos( home_url(), 'https://' );
$dfseo_robots  = true;
if ( file_exists( ABSPATH . 'robots.txt' ) ) {
	global $wp_filesystem;
	if ( ! $wp_filesystem ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
	}
	$dfseo_robots_body = $wp_filesystem ? (string) $wp_filesystem->get_contents( ABSPATH . 'robots.txt' ) : '';
	$dfseo_robots      = ! preg_match( '#^\s*disallow:\s*/\s*$#mi', $dfseo_robots_body );
}
$dfseo_home_title = trim( (string) get_option( 'dfseo_home_title', '' ) );
// The title the homepage really sends, and whether it says more than the
// site's name (2.13.0): a new install fills the box with the name alone.
$dfseo_home_state = DFSEO_Meta::home_title_state();
$dfseo_home_desc  = trim( (string) get_option( 'dfseo_home_description', '' ) );
// Search Console is also connected when DadsFam SEO Pro reads it with a key
// file (2.18.1). Until then this step asked those sites to connect a Search
// Console they had already connected.
$dfseo_gsc_other  = DFSEO_Brain_Results::search_console_connected();
$dfseo_verified   = $dfseo_gsc_other || '' !== (string) get_option( 'dfseo_google_verify', '' ) || '' !== (string) get_option( DFSEO_Meta::GOOGLE_FILE_OPTION, '' ) || '' !== (string) get_option( 'dfseo_bing_verify', '' );
$dfseo_llms_on    = '1' === (string) get_option( 'dfseo_geo_llms_enable', '1' );
$dfseo_summary    = trim( (string) get_option( 'dfseo_geo_llms_summary', '' ) );
$dfseo_ai_blocked = '1' === (string) get_option( 'dfseo_geo_ai_control', '1' ) && 'block' === (string) get_option( 'dfseo_geo_ai_mode', 'allow' );
$dfseo_org_ready  = '' !== trim( (string) get_option( 'dfseo_schema_org_name', '' ) ) && '' !== (string) get_option( 'dfseo_schema_org_logo', '' );
$dfseo_share_img  = '' !== (string) get_option( 'dfseo_og_default_image', '' );
$dfseo_coverage   = $dfseo_total ? ( $dfseo_total - $dfseo_no_kw ) / $dfseo_total : 0;
$dfseo_let_in     = $dfseo_visible && $dfseo_robots;
$dfseo_desc_set   = strlen( $dfseo_home_desc ) > 10;
$dfseo_ai_ready   = $dfseo_llms_on && '' !== $dfseo_summary && ! $dfseo_ai_blocked;

if ( $dfseo_let_in ) {
	$dfseo_in_detail = __( 'Google and Bing are allowed to read your site.', 'dadsfam-seo' );
} elseif ( $dfseo_visible ) {
	$dfseo_in_detail = __( 'Your robots.txt file tells every search engine to stay away.', 'dadsfam-seo' );
} else {
	$dfseo_in_detail = __( 'WordPress is set to ask search engines not to show this site.', 'dadsfam-seo' );
}
if ( $dfseo_ai_blocked ) {
	$dfseo_ai_detail = __( 'AI assistants are blocked, so they cannot describe you.', 'dadsfam-seo' );
} elseif ( $dfseo_ai_ready ) {
	$dfseo_ai_detail = __( 'ChatGPT, Claude and others read your own summary.', 'dadsfam-seo' );
} else {
	$dfseo_ai_detail = __( 'A short summary lets ChatGPT, Claude and others describe you correctly.', 'dadsfam-seo' );
}

$dfseo_steps = array(
	array(
		'done'   => $dfseo_let_in,
		'bad'    => ! $dfseo_let_in,
		'weight' => 26,
		'title'  => __( 'Let search engines in', 'dadsfam-seo' ),
		'detail' => $dfseo_in_detail,
		'fix'    => $dfseo_visible ? admin_url( 'admin.php?page=dfseo-health' ) : admin_url( 'options-reading.php' ),
	),
	array(
		'done'   => ! $dfseo_home_state['is_site_name'],
		'weight' => 8,
		'title'  => __( 'Write your homepage title', 'dadsfam-seo' ),
		'detail' => ! $dfseo_home_state['is_site_name'] ? __( 'This is the blue headline Google shows for your site.', 'dadsfam-seo' ) : __( 'It is only your site name, so Google learns nothing about what you do from it.', 'dadsfam-seo' ),
		'fix'    => add_query_arg( 'tab', 'general', $dfseo_set_url ),
	),
	array(
		'done'   => $dfseo_desc_set,
		'weight' => 10,
		'title'  => __( 'Write your homepage description', 'dadsfam-seo' ),
		'detail' => $dfseo_desc_set ? __( 'Google shows it under your homepage headline.', 'dadsfam-seo' ) : __( 'Without one, Google picks a random bit of text from your page.', 'dadsfam-seo' ),
		'fix'    => add_query_arg( 'tab', 'general', $dfseo_set_url ),
	),
	array(
		'done'   => $dfseo_https,
		'weight' => 10,
		'title'  => __( 'Use a secure address (https)', 'dadsfam-seo' ),
		'detail' => $dfseo_https ? __( 'Browsers and Google trust your site.', 'dadsfam-seo' ) : __( 'Browsers mark this site "not secure". Ask your host to switch on SSL.', 'dadsfam-seo' ),
		'fix'    => admin_url( 'options-general.php' ),
	),
	array(
		'done'   => $dfseo_ai_ready,
		'weight' => 12,
		'title'  => __( 'Tell AI assistants who you are', 'dadsfam-seo' ),
		'detail' => $dfseo_ai_detail,
		'fix'    => add_query_arg( 'tab', 'geo', $dfseo_set_url ),
	),
	array(
		'done'   => $dfseo_verified,
		'weight' => 7,
		'title'  => __( 'Connect Google Search Console', 'dadsfam-seo' ),
		'detail' => $dfseo_gsc_other ? __( 'Connected through DadsFam SEO Pro. Your searches and clicks come straight from Google.', 'dadsfam-seo' ) : ( $dfseo_verified ? __( 'You can see which searches bring people to you.', 'dadsfam-seo' ) : __( 'Free from Google: see which searches find you, and any problems.', 'dadsfam-seo' ) ),
		'fix'    => add_query_arg( 'tab', 'general', $dfseo_set_url ),
	),
	array(
		'done'   => $dfseo_org_ready,
		'weight' => 6,
		'title'  => __( 'Add your business name and logo', 'dadsfam-seo' ),
		'detail' => __( 'Helps Google show your name and logo beside your results.', 'dadsfam-seo' ),
		'fix'    => add_query_arg( 'tab', 'schema', $dfseo_set_url ),
	),
	array(
		'done'   => $dfseo_share_img,
		'weight' => 5,
		'title'  => __( 'Choose a sharing picture', 'dadsfam-seo' ),
		'detail' => $dfseo_share_img ? __( 'Links shared on WhatsApp and Facebook show your picture.', 'dadsfam-seo' ) : __( 'Links shared on WhatsApp and Facebook show a blank box.', 'dadsfam-seo' ),
		'fix'    => add_query_arg( 'tab', 'social', $dfseo_set_url ),
	),
	array(
		'done'    => $dfseo_total > 0 && $dfseo_coverage >= .5,
		'weight'  => 16,
		'partial' => $dfseo_coverage,
		'title'   => __( 'Give your pages a focus keyword', 'dadsfam-seo' ),
		/* translators: 1: pages with a keyword, 2: all pages */
		'detail'  => sprintf( __( '%1$d of %2$d pages have one. It is the search you want each page to be found for.', 'dadsfam-seo' ), $dfseo_total - $dfseo_no_kw, $dfseo_total ),
		'fix'     => $dfseo_missing ? (string) get_edit_post_link( $dfseo_missing[0], 'raw' ) : admin_url( 'edit.php?post_type=page' ),
	),
);

// Score, the next thing to do (a blocking problem always comes first), and the answer.
$dfseo_score = 0;
$dfseo_done  = 0;
$dfseo_next  = null;
foreach ( $dfseo_steps as $dfseo_step ) {
	if ( $dfseo_step['done'] ) {
		$dfseo_score += $dfseo_step['weight'];
		++$dfseo_done;
		continue;
	}
	if ( isset( $dfseo_step['partial'] ) ) {
		$dfseo_score += $dfseo_step['weight'] * min( 1, $dfseo_step['partial'] * 2 );
	}
	if ( null === $dfseo_next || ( ! empty( $dfseo_step['bad'] ) && empty( $dfseo_next['bad'] ) ) ) {
		$dfseo_next = $dfseo_step;
	}
}
$dfseo_score       = (int) round( min( 100, $dfseo_score ) );
$dfseo_steps_total = count( $dfseo_steps );

if ( ! $dfseo_let_in ) {
	$dfseo_answer = __( 'Not yet. Search engines are being told to stay away.', 'dadsfam-seo' );
} elseif ( $dfseo_score >= 85 ) {
	$dfseo_answer = __( 'Yes. Google and AI assistants can find you.', 'dadsfam-seo' );
} elseif ( $dfseo_score >= 60 ) {
	$dfseo_answer = __( 'Mostly. A few things would help people find you.', 'dadsfam-seo' );
} else {
	$dfseo_answer = __( 'Not yet. A few important things are missing.', 'dadsfam-seo' );
}

// How the homepage is seen.
$dfseo_name = trim( (string) get_option( 'dfseo_schema_org_name', '' ) );
$dfseo_name = '' !== $dfseo_name ? $dfseo_name : get_bloginfo( 'name' );
$dfseo_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
// The title the homepage really sends (its own SEO title, then the Homepage
// Title setting, then the site name), not just the setting (2.13.0).
$dfseo_g_title = $dfseo_home_state['title'];
$dfseo_g_desc  = $dfseo_desc_set ? $dfseo_home_desc : (string) get_bloginfo( 'description' );
$dfseo_t_len   = function_exists( 'mb_strlen' ) ? mb_strlen( $dfseo_g_title ) : strlen( $dfseo_g_title );
$dfseo_d_len   = function_exists( 'mb_strlen' ) ? mb_strlen( $dfseo_home_desc ) : strlen( $dfseo_home_desc );
$dfseo_fav     = get_site_icon_url( 64 );
$dfseo_last    = get_option( 'dfseo_health_last', array() );
$dfseo_last_ok = is_array( $dfseo_last ) && ! empty( $dfseo_last['time'] ) && isset( $dfseo_last['data']['score'] );

if ( $dfseo_t_len > 60 ) {
	$dfseo_g_chip = array( 'is-warn', __( 'Title gets cut off', 'dadsfam-seo' ) );
} elseif ( ! $dfseo_desc_set ) {
	$dfseo_g_chip = array( 'is-warn', __( 'No description yet', 'dadsfam-seo' ) );
} elseif ( $dfseo_d_len > 160 ) {
	$dfseo_g_chip = array( 'is-warn', __( 'Description gets cut off', 'dadsfam-seo' ) );
} else {
	$dfseo_g_chip = array( '', __( 'Looks right', 'dadsfam-seo' ) );
}
if ( $dfseo_ai_blocked ) {
	$dfseo_a_chip = array( 'is-bad', __( 'Blocked', 'dadsfam-seo' ) );
	$dfseo_a_text = __( 'AI assistants are blocked from reading this site, so they cannot describe it or send people to it. Change this under Settings, AI / GEO.', 'dadsfam-seo' );
} elseif ( $dfseo_ai_ready ) {
	$dfseo_a_chip = array( '', __( 'Your own words', 'dadsfam-seo' ) );
	$dfseo_a_text = wp_html_excerpt( $dfseo_summary, 300, '...' );
} else {
	$dfseo_a_chip = array( 'is-warn', __( 'Guessing', 'dadsfam-seo' ) );
	$dfseo_a_text = __( 'Nothing written yet, so AI assistants have to guess from your pages. Write two or three sentences about who you are and what you offer, and ChatGPT, Claude and others will describe you in your own words.', 'dadsfam-seo' );
}

$dfseo_circ   = 2 * M_PI * 70;
$dfseo_offset = $dfseo_circ * ( 1 - $dfseo_score / 100 );

$dfseo_tips = array(
	array( __( 'Focus keyword first', 'dadsfam-seo' ), __( 'Your focus keyword should appear in the first 100 words, title, H2 headings, and meta description. This is the core signal Google uses for topic relevance.', 'dadsfam-seo' ) ),
	array( __( 'Meta descriptions drive clicks', 'dadsfam-seo' ), __( 'Google does not use meta descriptions for ranking but humans do. A compelling 150-160 character description is your ad copy in search results.', 'dadsfam-seo' ) ),
	array( __( 'Internal links spread authority', 'dadsfam-seo' ), __( 'Whenever you publish a new post, link to it from 2-3 existing related posts. This spreads link equity and helps Google discover content faster.', 'dadsfam-seo' ) ),
	array( __( 'Image alt text matters', 'dadsfam-seo' ), __( 'Every image should have descriptive alt text including your focus keyword naturally. It helps with image search and accessibility.', 'dadsfam-seo' ) ),
	array( __( 'Page speed is a ranking factor', 'dadsfam-seo' ), __( 'Google confirmed Core Web Vitals affect rankings. Compress images, use caching, and minimise plugins to keep your site fast.', 'dadsfam-seo' ) ),
	array( __( 'Mobile-first indexing', 'dadsfam-seo' ), __( 'Google indexes your mobile version first. Check your site on a phone regularly and fix anything hard to read or tap.', 'dadsfam-seo' ) ),
	array( __( 'Update old posts', 'dadsfam-seo' ), __( 'Refreshing a post with new information and re-publishing tells Google the content is current, often leading to quick ranking improvements.', 'dadsfam-seo' ) ),
	array( __( 'Length vs quality', 'dadsfam-seo' ), __( 'Longer posts often rank better but only if the extra length adds value. Aim for comprehensive coverage, not word padding.', 'dadsfam-seo' ) ),
);
$dfseo_tip  = $dfseo_tips[ (int) gmdate( 'N' ) % count( $dfseo_tips ) ];

$dfseo_page = 'dashboard';
require DFSEO_PATH . 'admin/views/partials/header.php';
?>
<div class="wrap dfseo-wrap dfseo-wrap--with-header">
	<h1 class="screen-reader-text"><?php esc_html_e( 'DadsFam SEO dashboard', 'dadsfam-seo' ); ?></h1>
	<div class="dfseo-dash">

		<section class="dfseo-dash-hero" aria-labelledby="dfseo-dash-answer">
			<div class="dfseo-dash-ring dfseo-gauge" style="--circ: <?php echo esc_attr( round( $dfseo_circ, 3 ) ); ?>; --dfseo-accent: #6d63ff;">
				<svg viewBox="0 0 168 168" aria-hidden="true" focusable="false">
					<defs>
						<linearGradient id="dfseo-dash-grad" x1="0" y1="0" x2="1" y2="1">
							<stop offset="0%" stop-color="#2f6bff"/>
							<stop offset="100%" stop-color="#8a5cff"/>
						</linearGradient>
					</defs>
					<circle class="track" cx="84" cy="84" r="70" fill="none" stroke-width="13"/>
					<circle class="bar" cx="84" cy="84" r="70" fill="none" stroke-width="13" stroke-linecap="round" stroke-dasharray="<?php echo esc_attr( round( $dfseo_circ, 3 ) ); ?>" stroke-dashoffset="<?php echo esc_attr( round( $dfseo_circ, 3 ) ); ?>" data-offset="<?php echo esc_attr( round( $dfseo_offset, 3 ) ); ?>"/>
				</svg>
				<div class="dfseo-dash-ring-center">
					<span class="dfseo-gauge-num" data-count="<?php echo esc_attr( $dfseo_score ); ?>"><?php echo esc_html( $dfseo_score ); ?></span>
					<span class="dfseo-dash-ring-cap"><?php esc_html_e( 'out of 100', 'dadsfam-seo' ); ?></span>
				</div>
			</div>

			<div class="dfseo-dash-copy">
				<p class="dfseo-dash-q"><?php esc_html_e( 'Can people find you on Google and in AI answers?', 'dadsfam-seo' ); ?></p>
				<h2 class="dfseo-dash-answer" id="dfseo-dash-answer"><?php echo esc_html( $dfseo_answer ); ?></h2>
				<p class="dfseo-dash-sub">
					<?php
					/* translators: 1: steps done, 2: all steps */
					echo esc_html( sprintf( __( '%1$d of %2$d setup steps done.', 'dadsfam-seo' ), $dfseo_done, $dfseo_steps_total ) );
					echo ' ';
					if ( $dfseo_next ) {
						/* translators: %s: the next step */
						echo esc_html( sprintf( __( 'Next: %s.', 'dadsfam-seo' ), $dfseo_next['title'] ) );
					} else {
						esc_html_e( 'Everything that helps people find you is in place.', 'dadsfam-seo' );
					}
					if ( $dfseo_last_ok ) {
						echo ' ';
						/* translators: 1: health score, 2: time ago */
						echo esc_html( sprintf( __( 'Last health check: %1$d out of 100, %2$s ago.', 'dadsfam-seo' ), (int) $dfseo_last['data']['score'], human_time_diff( (int) $dfseo_last['time'] ) ) );
					}
					?>
				</p>
				<div class="dfseo-dash-actions">
					<?php if ( $dfseo_next ) : ?>
						<a class="dfseo-ui-btn is-main" href="<?php echo esc_url( $dfseo_next['fix'] ); ?>"><?php dfseo_icon( 'wand' ); ?><?php echo esc_html( $dfseo_next['title'] ); ?></a>
					<?php endif; ?>
					<a class="dfseo-ui-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=dfseo-health' ) ); ?>"><?php dfseo_icon( 'pulse' ); ?><?php esc_html_e( 'Run a health check', 'dadsfam-seo' ); ?></a>
					<a class="dfseo-ui-btn" href="<?php echo esc_url( home_url( '/sitemap.xml' ) ); ?>" target="_blank" rel="noopener"><?php dfseo_icon( 'sitemap' ); ?><?php esc_html_e( 'See your sitemap', 'dadsfam-seo' ); ?></a>
				</div>
			</div>

			<div class="dfseo-dash-seen">
				<div>
					<p class="dfseo-dash-seen-label">
						<?php dfseo_icon( 'search' ); ?><?php esc_html_e( 'How Google shows your homepage', 'dadsfam-seo' ); ?>
						<span class="dfseo-ui-chip <?php echo esc_attr( $dfseo_g_chip[0] ); ?>"><?php echo esc_html( $dfseo_g_chip[1] ); ?></span>
					</p>
					<div class="dfseo-serp-card">
						<div class="dfseo-serp-site">
							<span class="dfseo-serp-fav">
								<?php if ( $dfseo_fav ) : ?>
									<img src="<?php echo esc_url( $dfseo_fav ); ?>" alt="">
								<?php else : ?>
									<?php dfseo_icon( 'globe' ); ?>
								<?php endif; ?>
							</span>
							<span>
								<span class="dfseo-serp-name"><?php echo esc_html( $dfseo_name ); ?></span>
								<span class="dfseo-serp-url"><?php echo esc_html( untrailingslashit( home_url() ) ); ?></span>
							</span>
						</div>
						<div class="dfseo-serp-title"><?php echo esc_html( wp_html_excerpt( $dfseo_g_title, 60, '...' ) ); ?></div>
						<div class="dfseo-serp-desc"><?php echo esc_html( '' !== $dfseo_g_desc ? wp_html_excerpt( $dfseo_g_desc, 158, '...' ) : __( 'No description yet. Google will pick some text from your page.', 'dadsfam-seo' ) ); ?></div>
					</div>
				</div>
				<div>
					<p class="dfseo-dash-seen-label">
						<?php dfseo_icon( 'sparkle' ); ?><?php esc_html_e( 'What AI assistants read about you', 'dadsfam-seo' ); ?>
						<span class="dfseo-ui-chip <?php echo esc_attr( $dfseo_a_chip[0] ); ?>"><?php echo esc_html( $dfseo_a_chip[1] ); ?></span>
					</p>
					<div class="dfseo-aiseen<?php echo $dfseo_ai_blocked ? ' is-off' : ''; ?>">
						<div class="dfseo-aiseen-inner">
							<p class="dfseo-aiseen-q">
								<?php dfseo_icon( 'sparkle' ); ?>
								<?php
								/* translators: %s: site name */
								echo esc_html( sprintf( __( 'Who is %s?', 'dadsfam-seo' ), $dfseo_name ) );
								?>
							</p>
							<p class="dfseo-aiseen-a"><?php echo esc_html( $dfseo_a_text ); ?></p>
						</div>
					</div>
				</div>
			</div>
		</section>

		<div class="dfseo-dash-tiles">
			<?php
			$dfseo_tiles = array(
				array( '#0fa874', 'check-circle', $dfseo_great, __( 'Great', 'dadsfam-seo' ), __( 'Scoring 80 or more', 'dadsfam-seo' ) ),
				array( '#d98a05', 'bulb', $dfseo_ok, __( 'Nearly there', 'dadsfam-seo' ), __( 'Scoring 50 to 79', 'dadsfam-seo' ) ),
				array( '#e2445c', 'alert', $dfseo_poor, __( 'Need work', 'dadsfam-seo' ), __( 'Scoring under 50', 'dadsfam-seo' ) ),
				array( '#2f6bff', 'target', $dfseo_no_kw, __( 'No focus keyword', 'dadsfam-seo' ), __( 'Not scored yet', 'dadsfam-seo' ) ),
			);
			foreach ( $dfseo_tiles as $dfseo_tile ) :
				$dfseo_pct = $dfseo_total ? round( $dfseo_tile[2] / $dfseo_total * 100 ) : 0;
				?>
				<div class="dfseo-dash-tile" style="--tile: <?php echo esc_attr( $dfseo_tile[0] ); ?>">
					<?php dfseo_icon( $dfseo_tile[1] ); ?>
					<span class="dfseo-dash-tile-num"><?php echo esc_html( number_format_i18n( $dfseo_tile[2] ) ); ?></span>
					<span class="dfseo-dash-tile-label"><?php echo esc_html( $dfseo_tile[3] ); ?></span>
					<span class="dfseo-dash-tile-note"><?php echo esc_html( $dfseo_tile[4] ); ?></span>
					<span class="dfseo-dash-tile-bar"><i style="width: <?php echo esc_attr( $dfseo_pct ); ?>%"></i></span>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="dfseo-dash-cols">
			<div class="dfseo-dash-col">
				<section class="dfseo-ui-card">
					<h2 class="dfseo-ui-title"><?php dfseo_icon( 'list' ); ?><?php esc_html_e( 'Your setup', 'dadsfam-seo' ); ?><span class="dfseo-ui-count"><?php echo esc_html( $dfseo_done . ' / ' . $dfseo_steps_total ); ?></span></h2>
					<div class="dfseo-progress" aria-hidden="true"><i style="width: <?php echo esc_attr( round( $dfseo_done / $dfseo_steps_total * 100 ) ); ?>%"></i></div>
					<ul class="dfseo-steps">
						<?php
						foreach ( $dfseo_steps as $dfseo_step ) :
							if ( $dfseo_step['done'] ) {
								$dfseo_state = array( 'is-done', 'check' );
							} elseif ( ! empty( $dfseo_step['bad'] ) ) {
								$dfseo_state = array( 'is-bad', 'alert' );
							} else {
								$dfseo_state = array( 'is-todo', 'circle' );
							}
							?>
							<li class="<?php echo esc_attr( $dfseo_state[0] ); ?>">
								<span class="dfseo-step-ico"><?php dfseo_icon( $dfseo_state[1] ); ?></span>
								<span>
									<strong><?php echo esc_html( $dfseo_step['title'] ); ?></strong>
									<span class="dfseo-step-detail"><?php echo esc_html( $dfseo_step['detail'] ); ?></span>
								</span>
								<?php if ( $dfseo_step['done'] ) : ?>
									<span class="dfseo-ui-chip"><?php esc_html_e( 'Done', 'dadsfam-seo' ); ?></span>
								<?php else : ?>
									<a class="dfseo-ui-btn dfseo-btn-sm" href="<?php echo esc_url( $dfseo_step['fix'] ); ?>"><?php esc_html_e( 'Do it', 'dadsfam-seo' ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>

				<section class="dfseo-ui-card">
					<h2 class="dfseo-ui-title"><?php dfseo_icon( 'rocket' ); ?><?php esc_html_e( 'Pages to improve', 'dadsfam-seo' ); ?></h2>
					<?php if ( $dfseo_improve ) : ?>
						<p class="dfseo-ui-note dfseo-ui-lead"><?php esc_html_e( 'Open a page and the checklist under the editor shows exactly what to change. Lowest scores first.', 'dadsfam-seo' ); ?></p>
						<ul class="dfseo-pages">
							<?php foreach ( $dfseo_improve as $dfseo_p ) : ?>
								<li>
									<a class="dfseo-pg-link" href="<?php echo esc_url( (string) get_edit_post_link( $dfseo_p['id'] ) ); ?>"><?php echo esc_html( get_the_title( $dfseo_p['id'] ) ? get_the_title( $dfseo_p['id'] ) : __( '(no title)', 'dadsfam-seo' ) ); ?></a>
									<span class="dfseo-score-badge <?php echo esc_attr( $dfseo_p['score'] >= 50 ? 'ok' : 'poor' ); ?>"><?php echo esc_html( $dfseo_p['score'] ); ?></span>
									<a class="dfseo-ui-btn dfseo-btn-sm" href="<?php echo esc_url( (string) get_edit_post_link( $dfseo_p['id'] ) ); ?>"><?php esc_html_e( 'Improve', 'dadsfam-seo' ); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<div class="dfseo-ui-empty"><?php dfseo_icon( 'check' ); ?><?php esc_html_e( 'Every page with a focus keyword scores 80 or more.', 'dadsfam-seo' ); ?></div>
					<?php endif; ?>
				</section>

				<section class="dfseo-ui-card">
					<h2 class="dfseo-ui-title"><?php dfseo_icon( 'target' ); ?><?php esc_html_e( 'Pages without a focus keyword', 'dadsfam-seo' ); ?><?php if ( $dfseo_no_kw ) : ?><span class="dfseo-ui-count"><?php echo esc_html( number_format_i18n( $dfseo_no_kw ) ); ?></span><?php endif; ?></h2>
					<?php if ( $dfseo_missing ) : ?>
						<p class="dfseo-ui-note dfseo-ui-lead"><?php esc_html_e( 'A focus keyword is the search you want a page to be found for, like "piano lessons in Cape Town". Add one and the page gets scored.', 'dadsfam-seo' ); ?></p>
						<ul class="dfseo-pages">
							<?php foreach ( array_slice( $dfseo_missing, 0, 8 ) as $dfseo_pid ) : ?>
								<li>
									<a class="dfseo-pg-link" href="<?php echo esc_url( (string) get_edit_post_link( $dfseo_pid ) ); ?>"><?php echo esc_html( get_the_title( $dfseo_pid ) ? get_the_title( $dfseo_pid ) : __( '(no title)', 'dadsfam-seo' ) ); ?></a>
									<span class="dfseo-page-type"><?php echo esc_html( 'page' === get_post_type( $dfseo_pid ) ? __( 'Page', 'dadsfam-seo' ) : __( 'Post', 'dadsfam-seo' ) ); ?></span>
									<a class="dfseo-ui-btn dfseo-btn-sm" href="<?php echo esc_url( (string) get_edit_post_link( $dfseo_pid ) ); ?>"><?php dfseo_icon( 'plus' ); ?><?php esc_html_e( 'Add keyword', 'dadsfam-seo' ); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php if ( $dfseo_no_kw > 8 ) : ?>
							<p class="dfseo-ui-note dfseo-ui-foot">
								<?php
								/* translators: %d: number of pages */
								echo esc_html( sprintf( __( 'Showing 8 of %d.', 'dadsfam-seo' ), $dfseo_no_kw ) );
								if ( $dfseo_premium ) {
									echo ' <a href="' . esc_url( admin_url( 'admin.php?page=dfseo-bulk-edit' ) ) . '">' . esc_html__( 'Add keywords to many pages at once in the Bulk Editor.', 'dadsfam-seo' ) . '</a>';
								}
								?>
							</p>
						<?php endif; ?>
					<?php else : ?>
						<div class="dfseo-ui-empty"><?php dfseo_icon( 'check' ); ?><?php esc_html_e( 'Every published page and post has a focus keyword.', 'dadsfam-seo' ); ?></div>
					<?php endif; ?>
				</section>
			</div>

			<div class="dfseo-dash-col">
				<section class="dfseo-ui-card">
					<h2 class="dfseo-ui-title"><?php dfseo_icon( 'shield' ); ?><?php esc_html_e( 'Site checks', 'dadsfam-seo' ); ?></h2>
					<ul class="dfseo-sitechecks">
						<?php
						$dfseo_checks = array(
							array( $dfseo_visible ? '' : 'is-bad', __( 'Visible to search engines', 'dadsfam-seo' ), $dfseo_visible ? __( 'Yes', 'dadsfam-seo' ) : __( 'Hidden', 'dadsfam-seo' ) ),
							array( $dfseo_robots ? '' : 'is-bad', __( 'robots.txt lets them in', 'dadsfam-seo' ), $dfseo_robots ? __( 'Yes', 'dadsfam-seo' ) : __( 'Blocked', 'dadsfam-seo' ) ),
							array( '', __( 'XML sitemap', 'dadsfam-seo' ), __( 'Live', 'dadsfam-seo' ) ),
							array( $dfseo_https ? '' : 'is-warn', __( 'Secure address (https)', 'dadsfam-seo' ), $dfseo_https ? __( 'Yes', 'dadsfam-seo' ) : __( 'Not secure', 'dadsfam-seo' ) ),
							array( $dfseo_ai_blocked ? 'is-warn' : '', __( 'AI assistants can read it', 'dadsfam-seo' ), $dfseo_ai_blocked ? __( 'Blocked', 'dadsfam-seo' ) : __( 'Yes', 'dadsfam-seo' ) ),
						);
						foreach ( $dfseo_checks as $dfseo_check ) :
							$dfseo_icon_name = 'is-bad' === $dfseo_check[0] ? 'x-circle' : ( 'is-warn' === $dfseo_check[0] ? 'alert' : 'check-circle' );
							?>
							<li class="<?php echo esc_attr( $dfseo_check[0] ); ?>"><?php dfseo_icon( $dfseo_icon_name ); ?><?php echo esc_html( $dfseo_check[1] ); ?><span class="dfseo-ui-chip <?php echo esc_attr( $dfseo_check[0] ); ?>"><?php echo esc_html( $dfseo_check[2] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				</section>

				<section class="dfseo-ui-card">
					<h2 class="dfseo-ui-title"><?php dfseo_icon( 'bolt' ); ?><?php esc_html_e( 'Everyday jobs', 'dadsfam-seo' ); ?></h2>
					<div class="dfseo-jobs">
						<?php
						$dfseo_jobs = array(
							array( add_query_arg( 'tab', 'general', $dfseo_set_url ), 'home', __( 'Homepage in Google', 'dadsfam-seo' ), __( 'Title and description', 'dadsfam-seo' ) ),
							array( add_query_arg( 'tab', 'geo', $dfseo_set_url ), 'sparkle', __( 'AI answers', 'dadsfam-seo' ), __( 'Summary and AI crawlers', 'dadsfam-seo' ) ),
							array( add_query_arg( 'tab', 'social', $dfseo_set_url ), 'share', __( 'Sharing', 'dadsfam-seo' ), __( 'Picture and social profiles', 'dadsfam-seo' ) ),
							array( add_query_arg( 'tab', 'indexing', $dfseo_set_url ), 'signal', __( 'Instant indexing', 'dadsfam-seo' ), __( 'Tell Bing about new pages', 'dadsfam-seo' ) ),
							array( admin_url( 'admin.php?page=dfseo-health' ), 'pulse', __( 'Health check', 'dadsfam-seo' ), __( 'Reads your real pages', 'dadsfam-seo' ) ),
							array( admin_url( 'admin.php?page=dfseo-setup-wizard' ), 'wand', __( 'Setup wizard', 'dadsfam-seo' ), __( 'The basics in five minutes', 'dadsfam-seo' ) ),
						);
						foreach ( $dfseo_jobs as $dfseo_job ) :
							?>
							<a class="dfseo-job" href="<?php echo esc_url( $dfseo_job[0] ); ?>"><?php dfseo_icon( $dfseo_job[1] ); ?><strong><?php echo esc_html( $dfseo_job[2] ); ?></strong><span class="dfseo-job-note"><?php echo esc_html( $dfseo_job[3] ); ?></span></a>
						<?php endforeach; ?>
					</div>
				</section>

				<section class="dfseo-ui-card">
					<h2 class="dfseo-ui-title"><?php dfseo_icon( 'bulb' ); ?><?php esc_html_e( 'Tip of the day', 'dadsfam-seo' ); ?></h2>
					<div class="dfseo-daytip">
						<span><strong><?php echo esc_html( $dfseo_tip[0] ); ?></strong><span class="dfseo-ui-note"><?php echo esc_html( $dfseo_tip[1] ); ?></span></span>
					</div>
				</section>

				<?php if ( ! $dfseo_premium ) : ?>
					<section class="dfseo-pro-card">
						<h3><?php dfseo_icon( 'star' ); ?><?php esc_html_e( 'DadsFam SEO PRO', 'dadsfam-seo' ); ?></h3>
						<p><?php esc_html_e( 'Adds redirects, visitor analytics that count AI assistants, a bulk editor, AI writing help, local business details and importing from other SEO plugins. Nothing in the free plugin is held back.', 'dadsfam-seo' ); ?></p>
						<?php if ( dfseo_pro_active() ) : ?>
							<a class="dfseo-ui-btn is-main" href="<?php echo esc_url( dfseo_upgrade_url() ); ?>"><?php dfseo_icon( 'key' ); ?><?php esc_html_e( 'Activate your licence', 'dadsfam-seo' ); ?></a>
						<?php else : ?>
							<a class="dfseo-ui-btn is-main" href="<?php echo esc_url( DFSEO_BUY_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See what PRO adds', 'dadsfam-seo' ); ?><?php dfseo_icon( 'external' ); ?></a>
						<?php endif; ?>
					</section>
				<?php endif; ?>
			</div>
		</div>

		<section class="dfseo-ui-card dfseo-trouble">
			<h2 class="dfseo-ui-title"><?php dfseo_icon( 'lifebuoy' ); ?><?php esc_html_e( 'If something goes wrong', 'dadsfam-seo' ); ?></h2>
			<?php
			$dfseo_trouble = array(
				array(
					__( 'My site does not show up on Google', 'dadsfam-seo' ),
					__( 'A new site can take a few weeks to appear. Check the first step in Your setup above: if search engines are being told to stay away, nothing else matters until that is fixed. Then connect Google Search Console (Settings, General) and submit your sitemap there. It is free and tells you exactly what Google has found.', 'dadsfam-seo' ),
				),
				array(
					__( 'Google shows the wrong title or description', 'dadsfam-seo' ),
					__( 'Google updates what it shows each time it visits, which can take days. Make sure your homepage title and description are filled in under Settings, General, then run a health check: it reads your real homepage and warns you if a caching plugin is still serving an old copy.', 'dadsfam-seo' ),
				),
				array(
					__( 'My sitemap shows an error or an old list', 'dadsfam-seo' ),
					__( 'Clear your caching plugin, then open the sitemap again. If another SEO plugin is still switched on, it may be showing its own sitemap: keep only one SEO plugin active.', 'dadsfam-seo' ),
				),
				array(
					__( 'AI assistants do not mention my business', 'dadsfam-seo' ),
					__( 'Write your AI summary under Settings, AI / GEO and make sure AI crawlers are allowed. Pages that answer a question directly in their first paragraph are the ones AI assistants quote.', 'dadsfam-seo' ),
				),
			);
			foreach ( $dfseo_trouble as $dfseo_t ) :
				?>
				<details>
					<summary><?php echo esc_html( $dfseo_t[0] ); ?><?php dfseo_icon( 'chevron-down' ); ?></summary>
					<div class="dfseo-trouble-body"><p><?php echo esc_html( $dfseo_t[1] ); ?></p></div>
				</details>
			<?php endforeach; ?>
			<details>
				<summary><?php esc_html_e( 'Something else', 'dadsfam-seo' ); ?><?php dfseo_icon( 'chevron-down' ); ?></summary>
				<div class="dfseo-trouble-body">
					<p>
						<?php esc_html_e( 'The Support tab has the ways to get help and the one line to copy into your message, so we can see your setup straight away.', 'dadsfam-seo' ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfseo-support' ) ); ?>"><?php esc_html_e( 'Open Support', 'dadsfam-seo' ); ?></a>
					</p>
				</div>
			</details>
		</section>

	</div>
</div>
