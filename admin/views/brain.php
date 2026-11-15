<?php
/**
 * SEO Brain screen (2.12.0).
 *
 * One question answered first, in plain English: what has the Brain learned
 * about this site, and what is it ready to fix? Everything below the hero is
 * the detail — the fixes, what it has changed (each one undoable), what it
 * has learned, and what you have taught it.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! current_user_can( DFSEO_Operations::capability() ) ) {
	wp_die( esc_html__( 'Permission denied.', 'dadsfam-seo' ) );
}

$dfseo_page      = 'brain';
$dfseo_b_snap    = DFSEO_Brain::snapshot();
$dfseo_b_queue   = DFSEO_Brain::queue();
$dfseo_b_journal = array_slice( array_reverse( DFSEO_Brain::journal() ), 0, 40 );
$dfseo_b_mode    = $dfseo_b_snap['settings']['mode'];
$dfseo_b_ready   = (int) $dfseo_b_snap['readiness'];
$dfseo_b_prog    = $dfseo_b_snap['progress'];
$dfseo_b_ins     = $dfseo_b_snap['insights'];
$dfseo_b_circ    = 2 * M_PI * 70;
$dfseo_b_types   = array(
	'keyword'        => array( __( 'Focus keyword', 'dadsfam-seo' ), 'target' ),
	'description'    => array( __( 'Meta description', 'dadsfam-seo' ), 'pencil' ),
	'title'          => array( __( 'SEO title', 'dadsfam-seo' ), 'news' ),
	'alt'            => array( __( 'Image alt text', 'dadsfam-seo' ), 'image' ),
	'schema'         => array( __( 'Schema type', 'dadsfam-seo' ), 'code' ),
	'setting'        => array( __( 'Site setting', 'dadsfam-seo' ), 'cog' ),
	'link'           => array( __( 'Broken link', 'dadsfam-seo' ), 'link' ),
	'redirect'       => array( __( 'Dead address', 'dadsfam-seo' ), 'shuffle' ),
	'interlink'      => array( __( 'Internal link', 'dadsfam-seo' ), 'link' ),
	'noindex'        => array( __( 'Keep out of Google', 'dadsfam-seo' ), 'ban' ),
	// Chosen by you from DadsFam AI's suggestions (editor, AI assistant).
	'ai_title'       => array( __( 'SEO title (DadsFam AI)', 'dadsfam-seo' ), 'sparkle' ),
	'ai_description' => array( __( 'Meta description (DadsFam AI)', 'dadsfam-seo' ), 'sparkle' ),
	'ai_keyword'     => array( __( 'Focus keyword (DadsFam AI)', 'dadsfam-seo' ), 'sparkle' ),
	'ai_alt'         => array( __( 'Image alt text (DadsFam AI)', 'dadsfam-seo' ), 'sparkle' ),
);
$dfseo_b_mind   = (array) ( $dfseo_b_ins['ai'] ?? array() );
$dfseo_b_made_n = array_sum( array_map( 'intval', (array) $dfseo_b_snap['made'] ) );

if ( ! $dfseo_b_snap['settings']['learning'] || 'off' === $dfseo_b_mode ) {
	$dfseo_b_head = __( 'The Brain is resting.', 'dadsfam-seo' );
	$dfseo_b_sub  = __( 'Nothing is being learned or changed. Switch it back on whenever you like — it picks up where it left off.', 'dadsfam-seo' );
} elseif ( ! $dfseo_b_prog['complete'] && $dfseo_b_prog['learned'] < $dfseo_b_prog['total'] ) {
	/* translators: 1: pages read so far, 2: pages in total. */
	$dfseo_b_head = sprintf( __( 'Learning your site… %1$d of %2$d pages read.', 'dadsfam-seo' ), $dfseo_b_prog['learned'], $dfseo_b_prog['total'] );
	$dfseo_b_sub  = __( 'I read a few dozen pages at a time in the background so your site never slows down. Tap "Learn now" to watch me do it.', 'dadsfam-seo' );
} elseif ( $dfseo_b_snap['waiting'] > 0 ) {
	/* translators: 1: pages learned, 2: fixes ready. */
	$dfseo_b_head = sprintf( _n( 'I have read %1$d pages and have %2$d fix ready.', 'I have read %1$d pages and have %2$d fixes ready.', $dfseo_b_snap['waiting'], 'dadsfam-seo' ), $dfseo_b_snap['model']['docs'], $dfseo_b_snap['waiting'] );
	$dfseo_b_sub  = 'autopilot' === $dfseo_b_mode
		? __( 'Autopilot is on: I apply the fixes I am sure of by myself and leave the rest here for you.', 'dadsfam-seo' )
		: __( 'Every fix fills in something that is missing — I never overwrite your own work — and each one can be undone.', 'dadsfam-seo' );
} else {
	/* translators: %d: pages learned. */
	$dfseo_b_head = sprintf( __( 'All caught up. I know your %d pages and nothing needs fixing.', 'dadsfam-seo' ), $dfseo_b_snap['model']['docs'] );
	$dfseo_b_sub  = __( 'I keep reading every page you publish or edit, and I will be back here the moment something needs you.', 'dadsfam-seo' );
}

require DFSEO_PATH . 'admin/views/partials/header.php';
?>
<div class="dfseo-wrap dfb-wrap" id="dfb">

	<section class="dfb-hero" aria-labelledby="dfb-title">
		<div class="dfb-aurora" aria-hidden="true"><span></span><span></span><span></span></div>
		<svg class="dfb-neural" viewBox="0 0 600 220" preserveAspectRatio="none" aria-hidden="true" focusable="false">
			<g class="dfb-neural-links">
				<path d="M20 160 C 120 40, 220 200, 320 90 S 520 60, 590 140" />
				<path d="M10 60 C 140 120, 260 20, 360 150 S 520 190, 595 40" />
				<path d="M40 200 C 160 150, 300 210, 420 120 S 560 90, 600 180" />
			</g>
			<g class="dfb-neural-nodes">
				<circle cx="120" cy="88" r="3" /><circle cx="320" cy="90" r="3.5" /><circle cx="460" cy="70" r="3" />
				<circle cx="210" cy="150" r="2.5" /><circle cx="360" cy="150" r="3" /><circle cx="540" cy="160" r="2.5" />
			</g>
		</svg>

		<div class="dfb-hero-main">
			<div class="dfb-ring" style="--circ: <?php echo esc_attr( round( $dfseo_b_circ, 3 ) ); ?>; --pct: <?php echo esc_attr( $dfseo_b_ready ); ?>;" data-pct="<?php echo esc_attr( $dfseo_b_ready ); ?>">
				<svg viewBox="0 0 168 168" aria-hidden="true" focusable="false">
					<defs>
						<linearGradient id="dfb-ring-grad" x1="0" y1="0" x2="1" y2="1">
							<stop offset="0%" stop-color="#5ef1c6" />
							<stop offset="50%" stop-color="#6d63ff" />
							<stop offset="100%" stop-color="#ff6fd8" />
						</linearGradient>
					</defs>
					<circle class="dfb-ring-track" cx="84" cy="84" r="70" />
					<circle class="dfb-ring-fill" cx="84" cy="84" r="70" stroke="url(#dfb-ring-grad)" />
				</svg>
				<div class="dfb-orbit" aria-hidden="true"><i></i><i></i><i></i></div>
				<div class="dfb-ring-center">
					<span class="dfb-ring-num"><span class="dfb-count" data-to="<?php echo esc_attr( $dfseo_b_ready ); ?>"><?php echo esc_html( $dfseo_b_ready ); ?></span><small>%</small></span>
					<span class="dfb-ring-cap"><?php esc_html_e( 'knows your site', 'dadsfam-seo' ); ?></span>
				</div>
			</div>

			<div class="dfb-hero-copy">
				<span class="dfb-kicker"><?php dfseo_icon( 'bot' ); ?><?php esc_html_e( 'SEO · AEO · GEO Brain', 'dadsfam-seo' ); ?></span>
				<h1 class="dfb-title" id="dfb-title"><?php echo esc_html( $dfseo_b_head ); ?></h1>
				<p class="dfb-sub"><?php echo esc_html( $dfseo_b_sub ); ?></p>

				<div class="dfb-actions">
					<?php if ( $dfseo_b_snap['waiting'] > 0 ) : ?>
						<button type="button" class="dfb-btn dfb-btn-glow" data-op="apply_all">
							<?php dfseo_icon( 'wand' ); ?>
							<?php
							/* translators: %d: number of fixes. */
							echo esc_html( sprintf( _n( 'Fix it for me (%d)', 'Fix all %d for me', $dfseo_b_snap['waiting'], 'dadsfam-seo' ), $dfseo_b_snap['waiting'] ) );
							?>
						</button>
					<?php endif; ?>
					<button type="button" class="dfb-btn dfb-btn-ghost" data-op="learn">
						<?php dfseo_icon( 'refresh' ); ?><?php esc_html_e( 'Learn now', 'dadsfam-seo' ); ?>
					</button>
				</div>
				<div class="dfb-learnbar" hidden>
					<div class="dfb-learnbar-track"><span class="dfb-learnbar-fill"></span></div>
					<span class="dfb-learnbar-text" aria-live="polite"></span>
				</div>

				<div class="dfb-mode" role="radiogroup" aria-label="<?php esc_attr_e( 'How the Brain works', 'dadsfam-seo' ); ?>">
					<?php
					$dfseo_b_modes = array(
						'ask'       => array( __( 'Ask me first', 'dadsfam-seo' ), 'chat' ),
						'autopilot' => array( __( 'Autopilot', 'dadsfam-seo' ), 'rocket' ),
						'off'       => array( __( 'Paused', 'dadsfam-seo' ), 'clock' ),
					);
					foreach ( $dfseo_b_modes as $dfseo_b_key => $dfseo_b_m ) :
						?>
						<button type="button" role="radio" class="dfb-mode-opt<?php echo $dfseo_b_key === $dfseo_b_mode ? ' is-on' : ''; ?>" aria-checked="<?php echo $dfseo_b_key === $dfseo_b_mode ? 'true' : 'false'; ?>" data-op="mode" data-value="<?php echo esc_attr( $dfseo_b_key ); ?>">
							<?php dfseo_icon( $dfseo_b_m[1] ); ?><?php echo esc_html( $dfseo_b_m[0] ); ?>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="dfb-mode-note">
					<?php
					if ( 'autopilot' === $dfseo_b_mode ) {
						esc_html_e( 'Autopilot: I fill in missing keywords, descriptions, alt text, schema and settings, add internal links and keep log-in and account pages out of Google by myself — only where I am sure, never over your own work, and every change is listed below with an Undo.', 'dadsfam-seo' );
					} elseif ( 'off' === $dfseo_b_mode ) {
						esc_html_e( 'Paused: I keep what I have learned but make no changes.', 'dadsfam-seo' );
					} else {
						esc_html_e( 'Ask me first: I learn, prepare every fix and explain it — nothing changes until you tap Apply.', 'dadsfam-seo' );
					}
					?>
				</p>
			</div>
		</div>

		<div class="dfb-stats">
			<?php
			$dfseo_b_tiles = array(
				array( 'book', $dfseo_b_snap['model']['docs'], __( 'Pages learned', 'dadsfam-seo' ), sprintf( /* translators: %d: total pages. */ __( 'of %d published', 'dadsfam-seo' ), $dfseo_b_prog['total'] ) ),
				array( 'sparkle', $dfseo_b_snap['model']['vocab'], __( 'Phrases known', 'dadsfam-seo' ), __( 'learned from your own pages', 'dadsfam-seo' ) ),
				array( 'check-circle', $dfseo_b_made_n, __( 'Fixes made', 'dadsfam-seo' ), __( 'every one undoable', 'dadsfam-seo' ) ),
				array( 'trophy', $dfseo_b_snap['points'], __( 'Points gained', 'dadsfam-seo' ), __( 'on your SEO scores', 'dadsfam-seo' ) ),
			);
			foreach ( $dfseo_b_tiles as $dfseo_b_t ) :
				?>
				<div class="dfb-stat">
					<span class="dfb-stat-ico"><?php dfseo_icon( $dfseo_b_t[0] ); ?></span>
					<span class="dfb-stat-num dfb-count" data-to="<?php echo esc_attr( (int) $dfseo_b_t[1] ); ?>"><?php echo esc_html( number_format_i18n( (int) $dfseo_b_t[1] ) ); ?></span>
					<span class="dfb-stat-label"><?php echo esc_html( $dfseo_b_t[2] ); ?></span>
					<span class="dfb-stat-hint"><?php echo esc_html( $dfseo_b_t[3] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<?php
	// ── DadsFam AI (2.17.0) ─────────────────────────────────────────────────
	$dfseo_b_mstat = (array) ( $dfseo_b_mind['mind'] ?? array() );
	$dfseo_b_mlrn  = (array) ( $dfseo_b_mind['learn'] ?? array() );
	$dfseo_b_mtop  = (array) ( $dfseo_b_mind['topics'] ?? array() );
	$dfseo_b_mgap  = (array) ( $dfseo_b_mind['gaps']['missing'] ?? array() );
	$dfseo_b_mwork = (array) ( $dfseo_b_mind['works'] ?? array() );
	// Connected, but Google has not shown the pages often enough yet to learn
	// from (2.18.1): say that, instead of asking to connect it.
	$dfseo_b_gsc  = DFSEO_Brain_Results::search_console_connected();
	$dfseo_b_lmin = number_format_i18n( DFSEO_AI_Learn::CURVE_MIN );
	?>
	<section class="dfb-card dfb-mind" aria-labelledby="dfb-mind-h">
		<div class="dfb-card-head">
			<h2 id="dfb-mind-h"><?php dfseo_icon( 'sparkle' ); ?><?php esc_html_e( 'DadsFam AI', 'dadsfam-seo' ); ?></h2>
			<span class="dfb-mind-badge"><?php dfseo_icon( 'shield' ); ?><?php esc_html_e( 'Runs on your own server · no outside service · nothing sent anywhere', 'dadsfam-seo' ); ?></span>
		</div>
		<p class="dfb-muted"><?php esc_html_e( 'I read every page and build a map of what your site knows: the topics it covers, which pages belong together and which page should lead each topic. With Search Console connected I also learn what earns clicks on your site. Every title, description, answer and alt text I suggest is written from your own pages.', 'dadsfam-seo' ); ?></p>
		<?php if ( empty( $dfseo_b_mstat['built'] ) ) : ?>
			<p class="dfb-muted"><?php esc_html_e( 'I build the map after my first full read of your site. Tap "Learn now" to speed it up.', 'dadsfam-seo' ); ?></p>
		<?php else : ?>
			<div class="dfb-mind-tiles">
				<?php
				$dfseo_b_mtiles = array(
					array( 'book', (int) $dfseo_b_mstat['pages'], __( 'pages understood', 'dadsfam-seo' ) ),
					array( 'bulb', (int) $dfseo_b_mstat['concepts'], __( 'ideas learned', 'dadsfam-seo' ) ),
					array( 'sitemap', (int) $dfseo_b_mstat['topics'], __( 'topics found', 'dadsfam-seo' ) ),
					array(
						'search',
						! empty( $dfseo_b_mlrn['ready'] ) || $dfseo_b_gsc ? (int) ( $dfseo_b_mlrn['impressions'] ?? 0 ) : 0,
						! empty( $dfseo_b_mlrn['ready'] ) ? __( 'search views learned from', 'dadsfam-seo' ) : (
							$dfseo_b_gsc
								/* translators: %s: number of times Google must show the pages, e.g. "1,000". */
								? sprintf( __( 'search views in four weeks (I learn from %s)', 'dadsfam-seo' ), $dfseo_b_lmin )
								: __( 'connect Search Console to learn from searches', 'dadsfam-seo' )
						),
					),
				);
				foreach ( $dfseo_b_mtiles as $dfseo_b_mt ) :
					?>
					<div class="dfb-mind-tile">
						<span class="dfb-mind-ico"><?php dfseo_icon( $dfseo_b_mt[0] ); ?></span>
						<b class="dfb-count" data-to="<?php echo esc_attr( (int) $dfseo_b_mt[1] ); ?>"><?php echo esc_html( number_format_i18n( (int) $dfseo_b_mt[1] ) ); ?></b>
						<span><?php echo esc_html( $dfseo_b_mt[2] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( $dfseo_b_mtop ) : ?>
				<h3><?php esc_html_e( 'Your topics, and whether their pages point to the main one', 'dadsfam-seo' ); ?></h3>
				<ul class="dfb-mind-topics">
					<?php
					foreach ( $dfseo_b_mtop as $dfseo_b_mt ) :
						$dfseo_b_pct  = (int) round( 100 * (float) $dfseo_b_mt['share'] );
						$dfseo_b_blab = sprintf(
							/* translators: 1: pages linking to the main page, 2: pages on the topic besides it. */
							__( '%1$d of %2$d pages link to the main page', 'dadsfam-seo' ),
							(int) $dfseo_b_mt['linked'],
							(int) $dfseo_b_mt['others']
						);
						?>
						<li class="dfb-mind-topic<?php echo $dfseo_b_pct >= 80 ? ' is-good' : ''; ?>">
							<div class="dfb-mind-topic-top">
								<strong><?php echo esc_html( $dfseo_b_mt['label'] ); ?></strong>
								<span class="dfb-muted">
									<?php
									/* translators: %d: number of pages. */
									echo esc_html( sprintf( _n( '%d page', '%d pages', (int) $dfseo_b_mt['size'], 'dadsfam-seo' ), (int) $dfseo_b_mt['size'] ) );
									?>
								</span>
								<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_mt['pillar'] ) ); ?>" title="<?php esc_attr_e( 'The main page of this topic', 'dadsfam-seo' ); ?>"><?php dfseo_icon( 'star' ); ?><?php echo esc_html( $dfseo_b_mt['title'] ); ?></a>
							</div>
							<div class="dfb-mind-bar" role="img" aria-label="<?php echo esc_attr( $dfseo_b_blab ); ?>"><i style="width: <?php echo esc_attr( (string) max( 3, $dfseo_b_pct ) ); ?>%"></i></div>
							<span class="dfb-small dfb-muted">
								<?php
								if ( $dfseo_b_pct >= 100 ) {
									esc_html_e( 'Every page on it links to the main page. Google can see which one leads.', 'dadsfam-seo' );
								} else {
									echo esc_html( $dfseo_b_blab . '. ' . __( 'I suggest the missing links under Fixes ready, where the text already talks about it.', 'dadsfam-seo' ) );
								}
								?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="dfb-grid dfb-mind-grid">
				<div>
					<h3><?php esc_html_e( 'What works on your site', 'dadsfam-seo' ); ?></h3>
					<?php if ( $dfseo_b_mwork ) : ?>
						<ul class="dfb-plain dfb-mind-works">
							<?php foreach ( $dfseo_b_mwork as $dfseo_b_w ) : ?>
								<li class="<?php echo (float) $dfseo_b_w['effect'] >= 0 ? 'is-up' : 'is-down'; ?>"><?php dfseo_icon( (float) $dfseo_b_w['effect'] >= 0 ? 'chart' : 'trend-down' ); ?><span><?php echo esc_html( $dfseo_b_w['text'] ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php elseif ( ! empty( $dfseo_b_mlrn['ready'] ) ) : ?>
						<p class="dfb-muted dfb-small"><?php esc_html_e( 'Nothing clear yet: no kind of title or description stands out from the rest on your site. I look again twice a day as more searches come in.', 'dadsfam-seo' ); ?></p>
					<?php elseif ( $dfseo_b_gsc ) : ?>
						<p class="dfb-muted dfb-small">
							<?php
							/* translators: %s: number of times Google must show the pages, e.g. "1,000". */
							echo esc_html( sprintf( __( 'Search Console is connected. Once Google shows your pages %s times in four weeks, I learn your own click rate at every position in Google, which pages get more clicks than their position predicts, and which kinds of titles and descriptions earn clicks here — then I write that way. Until then I follow what works on most sites.', 'dadsfam-seo' ), $dfseo_b_lmin ) );
							?>
						</p>
					<?php else : ?>
						<p class="dfb-muted dfb-small"><?php esc_html_e( 'With Google Search Console connected (DadsFam SEO Pro) I learn your own click rate at every position in Google, which pages get more clicks than their position predicts, and which kinds of titles and descriptions earn clicks here — then I write that way. Until then I follow what works on most sites.', 'dadsfam-seo' ); ?></p>
					<?php endif; ?>
				</div>
				<div>
					<h3><?php esc_html_e( 'Worth a page of its own', 'dadsfam-seo' ); ?></h3>
					<?php if ( $dfseo_b_mgap ) : ?>
						<ul class="dfb-plain">
							<?php foreach ( $dfseo_b_mgap as $dfseo_b_g ) : ?>
								<li>
									<strong><?php echo esc_html( $dfseo_b_g['name'] ); ?></strong>
									<span class="dfb-muted dfb-small">
										<?php
										/* translators: %d: number of headings. */
										echo esc_html( sprintf( _n( 'a heading on %d page, but no page is about it', 'headings on %d pages, but no page is about it', (int) $dfseo_b_g['heads'], 'dadsfam-seo' ), (int) $dfseo_b_g['heads'] ) );
										?>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="dfb-muted dfb-small"><?php esc_html_e( 'Every subject your headings cover has a page of its own.', 'dadsfam-seo' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
		<?php
		$dfseo_b_spell = (string) get_option( 'dfseo_ai_spelling', 'auto' );
		$dfseo_b_spell = in_array( $dfseo_b_spell, array( 'auto', 'uk', 'us' ), true ) ? $dfseo_b_spell : 'auto';
		$dfseo_b_now   = class_exists( 'DFSEO_AI_Lang' ) ? DFSEO_AI_Lang::spelling() : 'uk';
		?>
		<div class="dfb-mind-spell">
			<label for="dfb-spelling"><?php esc_html_e( 'Spelling I write in', 'dadsfam-seo' ); ?></label>
			<select id="dfb-spelling" data-op="spelling">
				<option value="auto" <?php selected( 'auto', $dfseo_b_spell ); ?>>
					<?php
					echo esc_html(
						'us' === $dfseo_b_now
							? __( 'As your pages spell: American now', 'dadsfam-seo' )
							: __( 'As your pages spell: British now', 'dadsfam-seo' )
					);
					?>
				</option>
				<option value="uk" <?php selected( 'uk', $dfseo_b_spell ); ?>><?php esc_html_e( 'British and South African (optimise, colour)', 'dadsfam-seo' ); ?></option>
				<option value="us" <?php selected( 'us', $dfseo_b_spell ); ?>><?php esc_html_e( 'American (optimize, color)', 'dadsfam-seo' ); ?></option>
			</select>
		</div>
	</section>

	<?php if ( ! empty( $dfseo_b_snap['alerts'] ) ) : ?>
		<section class="dfb-card dfb-alerts" aria-labelledby="dfb-alerts-h">
			<h2 id="dfb-alerts-h"><?php dfseo_icon( 'alert' ); ?><?php esc_html_e( 'Needs you', 'dadsfam-seo' ); ?></h2>
			<?php foreach ( $dfseo_b_snap['alerts'] as $dfseo_b_a ) : ?>
				<div class="dfb-alert dfb-alert-<?php echo esc_attr( $dfseo_b_a['level'] ); ?>">
					<div>
						<strong><?php echo esc_html( $dfseo_b_a['title'] ); ?></strong>
						<p><?php echo esc_html( $dfseo_b_a['detail'] ); ?></p>
						<?php if ( 'real_pages' === $dfseo_b_a['action'] && ! empty( $dfseo_b_a['pages'] ) ) : ?>
							<ul class="dfb-alert-pages">
								<?php foreach ( (array) $dfseo_b_a['pages'] as $dfseo_b_ap ) : ?>
									<li>
										<a href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_ap['id'] ) ); ?>"><?php echo esc_html( '' !== (string) $dfseo_b_ap['title'] ? (string) $dfseo_b_ap['title'] : __( '(no title)', 'dadsfam-seo' ) ); ?></a>
										<button type="button" class="dfb-btn dfb-btn-ghost dfb-btn-sm" data-op="real_page" data-id="<?php echo esc_attr( (string) (int) $dfseo_b_ap['id'] ); ?>" data-confirm="<?php esc_attr_e( 'This page shows your own words, not sample or test text? The Brain will work on it again.', 'dadsfam-seo' ); ?>"><?php esc_html_e( 'It is a real page', 'dadsfam-seo' ); ?></button>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
					<?php if ( 'unblock_search' === $dfseo_b_a['action'] ) : ?>
						<button type="button" class="dfb-btn dfb-btn-glow dfb-btn-sm" data-op="unblock_search" data-confirm="<?php esc_attr_e( 'Let Google and other search engines list this site?', 'dadsfam-seo' ); ?>"><?php esc_html_e( 'Let search engines in', 'dadsfam-seo' ); ?></button>
					<?php elseif ( ! empty( $dfseo_b_a['post'] ) ) : ?>
						<a class="dfb-btn dfb-btn-ghost dfb-btn-sm" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_a['post'] ) ); ?>"><?php esc_html_e( 'Open page', 'dadsfam-seo' ); ?></a>
					<?php elseif ( ! empty( $dfseo_b_a['url'] ) ) : ?>
						<a class="dfb-btn dfb-btn-ghost dfb-btn-sm" href="<?php echo esc_url( (string) $dfseo_b_a['url'] ); ?>"><?php esc_html_e( 'Open settings', 'dadsfam-seo' ); ?></a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<section class="dfb-card dfb-queue" aria-labelledby="dfb-queue-h">
		<div class="dfb-card-head">
			<h2 id="dfb-queue-h"><?php dfseo_icon( 'wand' ); ?><?php esc_html_e( 'Fixes ready', 'dadsfam-seo' ); ?> <span class="dfb-pill"><?php echo esc_html( number_format_i18n( count( $dfseo_b_queue ) ) ); ?></span></h2>
			<div class="dfb-chips" role="tablist" aria-label="<?php esc_attr_e( 'Show fixes of one kind', 'dadsfam-seo' ); ?>">
				<button type="button" class="dfb-chip is-on" data-filter=""><?php esc_html_e( 'All', 'dadsfam-seo' ); ?></button>
				<?php foreach ( $dfseo_b_types as $dfseo_b_k => $dfseo_b_t ) : ?>
					<?php if ( ! empty( $dfseo_b_snap['counts'][ $dfseo_b_k ] ) ) : ?>
						<button type="button" class="dfb-chip" data-filter="<?php echo esc_attr( $dfseo_b_k ); ?>"><?php dfseo_icon( $dfseo_b_t[1] ); ?><?php echo esc_html( $dfseo_b_t[0] ); ?> <b><?php echo esc_html( number_format_i18n( (int) $dfseo_b_snap['counts'][ $dfseo_b_k ] ) ); ?></b></button>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( ! $dfseo_b_queue ) : ?>
			<div class="dfb-empty">
				<span class="dfb-empty-ico"><?php dfseo_icon( 'check-circle' ); ?></span>
				<strong><?php esc_html_e( 'Nothing waiting.', 'dadsfam-seo' ); ?></strong>
				<p><?php esc_html_e( 'I will keep watching every page you publish or edit.', 'dadsfam-seo' ); ?></p>
			</div>
		<?php else : ?>
			<?php if ( count( $dfseo_b_queue ) > 150 ) : ?>
				<p class="dfb-muted dfb-small">
					<?php
					/* translators: %d: total number of fixes waiting. */
					echo esc_html( sprintf( __( 'Showing the 150 that matter most of %d. "Fix all for me" applies every one.', 'dadsfam-seo' ), count( $dfseo_b_queue ) ) );
					?>
				</p>
			<?php endif; ?>
			<ul class="dfb-list">
				<?php
				foreach ( array_slice( $dfseo_b_queue, 0, 150 ) as $dfseo_b_p ) :
					$dfseo_b_t    = $dfseo_b_types[ $dfseo_b_p['type'] ] ?? array( $dfseo_b_p['type'], 'spark' );
					$dfseo_b_conf = (int) round( 100 * (float) $dfseo_b_p['confidence'] );
					$dfseo_b_pid  = (int) ( $dfseo_b_p['page'] ?? $dfseo_b_p['post'] );
					?>
					<li class="dfb-item" data-id="<?php echo esc_attr( $dfseo_b_p['id'] ); ?>" data-type="<?php echo esc_attr( $dfseo_b_p['type'] ); ?>">
						<span class="dfb-item-ico dfb-t-<?php echo esc_attr( $dfseo_b_p['type'] ); ?>"><?php dfseo_icon( $dfseo_b_t[1] ); ?></span>
						<div class="dfb-item-body">
							<div class="dfb-item-top">
								<span class="dfb-item-type"><?php echo esc_html( $dfseo_b_t[0] ); ?></span>
								<?php if ( 'results' === (string) ( $dfseo_b_p['source'] ?? '' ) ) : ?>
									<span class="dfb-badge dfb-badge-back"><?php dfseo_icon( 'refresh' ); ?><?php esc_html_e( 'Change back', 'dadsfam-seo' ); ?></span>
								<?php elseif ( 'review' === (string) ( $dfseo_b_p['source'] ?? '' ) ) : ?>
									<span class="dfb-badge dfb-badge-back"><?php dfseo_icon( 'shield' ); ?><?php esc_html_e( 'Take back my earlier change', 'dadsfam-seo' ); ?></span>
								<?php elseif ( 'search' === (string) ( $dfseo_b_p['from'] ?? '' ) ) : ?>
									<span class="dfb-badge dfb-badge-search"><?php dfseo_icon( 'search' ); ?><?php esc_html_e( 'Real Google searches', 'dadsfam-seo' ); ?></span>
								<?php endif; ?>
								<?php if ( $dfseo_b_pid > 0 && 'setting' !== $dfseo_b_p['type'] ) : ?>
									<a class="dfb-item-page" href="<?php echo esc_url( (string) get_edit_post_link( $dfseo_b_pid ) ); ?>"><?php echo esc_html( $dfseo_b_p['label'] ); ?></a>
								<?php else : ?>
									<span class="dfb-item-page"><?php echo esc_html( $dfseo_b_p['label'] ); ?></span>
								<?php endif; ?>
							</div>
							<?php
							// Links and redirects say in words what changes, not in code (2.15.0).
							$dfseo_b_show_b = (string) ( $dfseo_b_p['show_before'] ?? $dfseo_b_p['before'] );
							$dfseo_b_show_a = (string) ( $dfseo_b_p['show_after'] ?? ( '' === (string) $dfseo_b_p['after'] && ! empty( $dfseo_b_p['after_label'] ) ? $dfseo_b_p['after_label'] : $dfseo_b_p['after'] ) );
							?>
							<div class="dfb-item-change">
								<?php if ( '' !== $dfseo_b_show_b ) : ?>
									<span class="dfb-before<?php echo 'interlink' === $dfseo_b_p['type'] ? ' dfb-context' : ''; ?>"><?php echo esc_html( $dfseo_b_show_b ); ?></span><span class="dfb-arrow" aria-hidden="true">→</span>
								<?php endif; ?>
								<span class="dfb-after"><?php echo esc_html( $dfseo_b_show_a ); ?></span>
							</div>
							<p class="dfb-item-why"><?php echo esc_html( $dfseo_b_p['reason'] ); ?></p>
							<?php if ( ! empty( $dfseo_b_p['alternatives'] ) ) : ?>
								<div class="dfb-alts">
									<span><?php esc_html_e( 'Or pick:', 'dadsfam-seo' ); ?></span>
									<?php foreach ( (array) $dfseo_b_p['alternatives'] as $dfseo_b_alt ) : ?>
										<button type="button" class="dfb-alt" data-op="apply" data-value="<?php echo esc_attr( $dfseo_b_alt ); ?>"><?php echo esc_html( $dfseo_b_alt ); ?></button>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
						<div class="dfb-item-side">
							<span class="dfb-sure" title="<?php esc_attr_e( 'How sure the Brain is', 'dadsfam-seo' ); ?>"><span class="dfb-sure-bar"><i style="width: <?php echo esc_attr( $dfseo_b_conf ); ?>%"></i></span><?php echo esc_html( $dfseo_b_conf ); ?>%</span>
							<button type="button" class="dfb-btn dfb-btn-glow dfb-btn-sm" data-op="apply"><?php esc_html_e( 'Apply', 'dadsfam-seo' ); ?></button>
							<button type="button" class="dfb-btn dfb-btn-text dfb-btn-sm" data-op="dismiss"><?php esc_html_e( 'Not this one', 'dadsfam-seo' ); ?></button>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<?php
	// ── Did it work? (2.14.0) ─────────────────────────────────────────────
	$dfseo_b_res    = (array) ( $dfseo_b_snap['results'] ?? array() );
	$dfseo_b_src    = (array) ( $dfseo_b_res['source'] ?? array() );
	$dfseo_b_rc     = (array) ( $dfseo_b_res['counts'] ?? array() );
	$dfseo_b_unit   = 'visits' === ( $dfseo_b_src['unit'] ?? 'clicks' ) ? __( 'visits from search', 'dadsfam-seo' ) : __( 'clicks from Google', 'dadsfam-seo' );
	$dfseo_b_rtypes = array(
		'description'    => __( 'Meta description', 'dadsfam-seo' ),
		'schema'         => __( 'Schema type', 'dadsfam-seo' ),
		'setting'        => __( 'Homepage title or description', 'dadsfam-seo' ),
		'ai_title'       => __( 'SEO title (AI)', 'dadsfam-seo' ),
		'ai_description' => __( 'Meta description (AI)', 'dadsfam-seo' ),
	);
	$dfseo_b_rverd  = array(
		'helped'  => array( __( 'Worked', 'dadsfam-seo' ), 'check' ),
		'neutral' => array( __( 'No clear change', 'dadsfam-seo' ), 'minus' ),
		'hurt'    => array( __( 'Cost clicks', 'dadsfam-seo' ), 'alert' ),
		'unknown' => array( __( 'Too little traffic', 'dadsfam-seo' ), 'minus' ),
		'mixed'   => array( __( 'Page also edited', 'dadsfam-seo' ), 'minus' ),
	);
	$dfseo_b_ract   = array(
		'reverted' => __( 'Changed back', 'dadsfam-seo' ),
		'offered'  => __( 'Waiting for you above', 'dadsfam-seo' ),
		'kept'     => __( 'You kept it', 'dadsfam-seo' ),
	);
	?>
	<section class="dfb-card dfb-results" aria-labelledby="dfb-results-h">
		<div class="dfb-card-head">
			<h2 id="dfb-results-h"><?php dfseo_icon( 'chart' ); ?><?php esc_html_e( 'Did it work? Real search results', 'dadsfam-seo' ); ?></h2>
			<?php if ( $dfseo_b_src ) : ?>
				<span class="dfb-res-source">
					<?php
					/* translators: %s: where the numbers come from, such as "Google Search Console". */
					echo esc_html( sprintf( __( 'Measured with %s', 'dadsfam-seo' ), (string) $dfseo_b_src['label'] ) );
					?>
				</span>
			<?php endif; ?>
		</div>
		<?php if ( ! $dfseo_b_src ) : ?>
			<p class="dfb-muted"><?php esc_html_e( 'About five weeks after each change to a description, schema type or homepage title, I can check whether it earned more clicks or fewer — allowing for how your whole site moved — keep doing what works on your site, and change back what did not. That needs real search numbers: DadsFam SEO Pro supplies them from Google Search Console or its own visitor counts. Until then I judge my work by the SEO score, as before.', 'dadsfam-seo' ); ?></p>
		<?php else : ?>
			<p class="dfb-muted"><?php esc_html_e( 'About five weeks after each change, I compare the four weeks before it with four weeks after, allowing for how your whole site moved. What worked teaches me to do more of it; what cost clicks is changed back.', 'dadsfam-seo' ); ?></p>
			<div class="dfb-res-tiles">
				<div class="dfb-res-tile is-good"><b class="dfb-count" data-to="<?php echo esc_attr( (int) ( $dfseo_b_rc['helped'] ?? 0 ) ); ?>"><?php echo esc_html( number_format_i18n( (int) ( $dfseo_b_rc['helped'] ?? 0 ) ) ); ?></b><span><?php esc_html_e( 'worked', 'dadsfam-seo' ); ?></span></div>
				<div class="dfb-res-tile"><b><?php echo esc_html( number_format_i18n( (int) ( $dfseo_b_rc['neutral'] ?? 0 ) ) ); ?></b><span><?php esc_html_e( 'no clear change', 'dadsfam-seo' ); ?></span></div>
				<div class="dfb-res-tile is-bad"><b><?php echo esc_html( number_format_i18n( (int) ( $dfseo_b_rc['hurt'] ?? 0 ) ) ); ?></b><span><?php esc_html_e( 'cost clicks', 'dadsfam-seo' ); ?></span></div>
				<div class="dfb-res-tile is-wait"><b><?php echo esc_html( number_format_i18n( (int) ( $dfseo_b_res['waiting'] ?? 0 ) ) ); ?></b><span><?php esc_html_e( 'still being measured', 'dadsfam-seo' ); ?></span></div>
			</div>
			<?php if ( (int) ( $dfseo_b_res['gain'] ?? 0 ) > 0 ) : ?>
				<p class="dfb-res-gain">
					<?php dfseo_icon( 'trophy' ); ?>
					<?php
					/* translators: 1: number gained, 2: what was counted, such as "clicks from Google". */
					echo esc_html( sprintf( __( '+%1$s extra %2$s every four weeks from the changes that worked.', 'dadsfam-seo' ), number_format_i18n( (int) $dfseo_b_res['gain'] ), $dfseo_b_unit ) );
					?>
				</p>
			<?php endif; ?>
			<?php if ( empty( $dfseo_b_res['recent'] ) ) : ?>
				<p class="dfb-small dfb-muted">
					<?php
					if ( ! empty( $dfseo_b_res['next_due'] ) ) {
						/* translators: %s: date. */
						echo esc_html( sprintf( __( 'Nothing judged yet. The first result is due around %s.', 'dadsfam-seo' ), wp_date( get_option( 'date_format' ), (int) $dfseo_b_res['next_due'] ) ) );
					} else {
						esc_html_e( 'Nothing judged yet: the first result comes about five weeks after my first change.', 'dadsfam-seo' );
					}
					?>
				</p>
			<?php else : ?>
				<ul class="dfb-list dfb-res-list">
					<?php foreach ( (array) $dfseo_b_res['recent'] as $dfseo_b_r ) : ?>
						<?php $dfseo_b_v = $dfseo_b_rverd[ $dfseo_b_r['verdict'] ] ?? array( $dfseo_b_r['verdict'], 'minus' ); ?>
						<li class="dfb-item dfb-res-<?php echo esc_attr( $dfseo_b_r['verdict'] ); ?>">
							<span class="dfb-item-ico dfb-res-ico"><?php dfseo_icon( $dfseo_b_v[1] ); ?></span>
							<div class="dfb-item-body">
								<div class="dfb-item-top">
									<span class="dfb-item-type"><?php echo esc_html( $dfseo_b_rtypes[ $dfseo_b_r['type'] ] ?? $dfseo_b_r['type'] ); ?></span>
									<?php if ( (int) $dfseo_b_r['page'] > 0 ) : ?>
										<a class="dfb-item-page" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_r['page'] ) ); ?>"><?php echo esc_html( $dfseo_b_r['title'] ); ?></a>
									<?php else : ?>
										<span class="dfb-item-page"><?php echo esc_html( $dfseo_b_r['title'] ); ?></span>
									<?php endif; ?>
									<span class="dfb-res-verdict"><?php echo esc_html( $dfseo_b_v[0] ); ?></span>
									<?php if ( isset( $dfseo_b_ract[ $dfseo_b_r['action'] ] ) ) : ?>
										<span class="dfb-badge"><?php echo esc_html( $dfseo_b_ract[ $dfseo_b_r['action'] ] ); ?></span>
									<?php endif; ?>
								</div>
								<p class="dfb-item-why"><?php echo esc_html( $dfseo_b_r['why'] ); ?></p>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		<?php endif; ?>
	</section>

	<?php
	// ── The Brain checks its own work (2.18.0) ────────────────────────────
	$dfseo_b_rev   = (array) ( $dfseo_b_snap['review'] ?? array() );
	$dfseo_b_hlth  = (array) ( $dfseo_b_snap['health'] ?? array() );
	$dfseo_b_fb    = DFSEO_Brain::feedback();
	$dfseo_b_edits = count( (array) ( $dfseo_b_fb['edits'] ?? array() ) );
	$dfseo_b_kept  = 0;
	foreach ( array( 'keyword', 'description', 'title', 'alt', 'interlink' ) as $dfseo_b_kt ) {
		$dfseo_b_kept += class_exists( 'DFSEO_Brain_Review' ) ? DFSEO_Brain_Review::kept( $dfseo_b_kt ) : 0;
	}
	$dfseo_b_dlen = DFSEO_Brain::preferred_description_length();
	?>
	<section class="dfb-card dfb-self" aria-labelledby="dfb-self-h">
		<div class="dfb-card-head">
			<h2 id="dfb-self-h"><?php dfseo_icon( 'shield' ); ?><?php esc_html_e( 'I check my own work', 'dadsfam-seo' ); ?></h2>
			<?php if ( ! empty( $dfseo_b_hlth['last_ok'] ) ) : ?>
				<span class="dfb-res-source">
					<?php
					/* translators: %s: time since, e.g. "5 mins". */
					echo esc_html( sprintf( __( 'Last full run %s ago', 'dadsfam-seo' ), human_time_diff( (int) $dfseo_b_hlth['last_ok'] ) ) );
					?>
				</span>
			<?php endif; ?>
		</div>
		<p class="dfb-muted"><?php esc_html_e( 'I read everything I wrote by myself again with my checks of today. What I am sure is wrong (sample text, split words, the wrong link) I take back on Autopilot; anything else I offer to take back, above, for you to decide. Your own words are never touched: when you rewrite something of mine, I learn how you like it from your version instead. Put back anything I took back by mistake, below, and I learn from that too.', 'dadsfam-seo' ); ?></p>
		<div class="dfb-res-tiles">
			<div class="dfb-res-tile"><b><?php echo esc_html( number_format_i18n( (int) ( $dfseo_b_rev['taken_back'] ?? 0 ) ) ); ?></b><span><?php esc_html_e( 'taken back', 'dadsfam-seo' ); ?></span></div>
			<div class="dfb-res-tile is-wait"><b><?php echo esc_html( number_format_i18n( (int) ( $dfseo_b_rev['waiting'] ?? 0 ) ) ); ?></b><span><?php esc_html_e( 'waiting for you above', 'dadsfam-seo' ); ?></span></div>
			<div class="dfb-res-tile is-good"><b><?php echo esc_html( number_format_i18n( $dfseo_b_kept ) ); ?></b><span><?php esc_html_e( 'kept by you for two weeks', 'dadsfam-seo' ); ?></span></div>
			<div class="dfb-res-tile"><b><?php echo esc_html( number_format_i18n( $dfseo_b_edits ) ); ?></b><span><?php esc_html_e( 'of your rewrites learned from', 'dadsfam-seo' ); ?></span></div>
		</div>
		<?php if ( $dfseo_b_dlen > 0 ) : ?>
			<p class="dfb-small dfb-muted">
				<?php
				/* translators: %d: number of characters. */
				echo esc_html( sprintf( __( 'From your rewrites: you like descriptions of about %d characters, so I lean towards that length.', 'dadsfam-seo' ), $dfseo_b_dlen ) );
				?>
			</p>
		<?php endif; ?>
		<?php if ( ! empty( $dfseo_b_rev['recent'] ) ) : ?>
			<ul class="dfb-list dfb-res-list">
				<?php foreach ( array_slice( (array) $dfseo_b_rev['recent'], 0, 5 ) as $dfseo_b_r ) : ?>
					<?php $dfseo_b_t = $dfseo_b_types[ (string) $dfseo_b_r['type'] ] ?? array( (string) $dfseo_b_r['type'], 'spark' ); ?>
					<li class="dfb-item">
						<span class="dfb-item-ico dfb-t-<?php echo esc_attr( (string) $dfseo_b_r['type'] ); ?>"><?php dfseo_icon( $dfseo_b_t[1] ); ?></span>
						<div class="dfb-item-body">
							<div class="dfb-item-top">
								<span class="dfb-item-type"><?php echo esc_html( $dfseo_b_t[0] ); ?></span>
								<?php if ( (int) $dfseo_b_r['page'] > 0 ) : ?>
									<a class="dfb-item-page" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_r['page'] ) ); ?>"><?php echo esc_html( (string) $dfseo_b_r['label'] ); ?></a>
								<?php else : ?>
									<span class="dfb-item-page"><?php echo esc_html( (string) $dfseo_b_r['label'] ); ?></span>
								<?php endif; ?>
								<span class="dfb-muted dfb-small">
									<?php
									/* translators: %s: time since, e.g. "5 mins". */
									echo esc_html( sprintf( __( '%s ago', 'dadsfam-seo' ), human_time_diff( (int) $dfseo_b_r['time'] ) ) );
									?>
								</span>
							</div>
							<div class="dfb-item-change"><span class="dfb-before"><?php echo esc_html( (string) $dfseo_b_r['value'] ); ?></span></div>
							<p class="dfb-item-why"><?php echo esc_html( (string) $dfseo_b_r['why'] ); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php elseif ( ! empty( $dfseo_b_rev['last'] ) && empty( $dfseo_b_rev['waiting'] ) ) : ?>
			<p class="dfb-small dfb-muted"><?php esc_html_e( 'Everything I wrote by myself still passes my checks.', 'dadsfam-seo' ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $dfseo_b_hlth['left_out'] ) || ! empty( $dfseo_b_hlth['skipping'] ) || ! empty( $dfseo_b_hlth['fixes_held'] ) || ! empty( $dfseo_b_hlth['lean'] ) ) : ?>
			<p class="dfb-small dfb-muted">
				<?php
				$dfseo_b_held = array();
				foreach ( (array) $dfseo_b_hlth['skipping'] as $dfseo_b_step ) {
					$dfseo_b_held[] = DFSEO_Brain_Health::step_name( (string) $dfseo_b_step );
				}
				$dfseo_b_lo = count( (array) $dfseo_b_hlth['left_out'] );
				if ( $dfseo_b_lo ) {
					/* translators: %d: number of pages. */
					$dfseo_b_held[] = sprintf( _n( '%d page', '%d pages', $dfseo_b_lo, 'dadsfam-seo' ), $dfseo_b_lo );
				}
				$dfseo_b_fh = (int) ( $dfseo_b_hlth['fixes_held'] ?? 0 );
				if ( $dfseo_b_fh ) {
					/* translators: %d: number of fixes. */
					$dfseo_b_held[] = sprintf( _n( '%d fix', '%d fixes', $dfseo_b_fh, 'dadsfam-seo' ), $dfseo_b_fh );
				}
				if ( $dfseo_b_held ) {
					/* translators: %s: what is left out, separated by commas. */
					echo esc_html( sprintf( __( 'Left out for now, after an error or a run that stopped part-way: %s. I try again by myself later.', 'dadsfam-seo' ), implode( ', ', $dfseo_b_held ) ) ) . ' ';
				}
				if ( ! empty( $dfseo_b_hlth['lean'] ) && (int) ( $dfseo_b_hlth['late'] ?? 0 ) >= 3 ) {
					esc_html_e( 'Runs are smaller for now, so they finish within your host\'s time limit. Other scheduled tasks often run first and leave them little time, so reading your whole site takes longer than usual.', 'dadsfam-seo' );
				} elseif ( ! empty( $dfseo_b_hlth['lean'] ) ) {
					echo esc_html( 'time' === $dfseo_b_hlth['lean'] ? __( 'Runs are smaller for now, so they finish within your host\'s time limit: every page still gets its turn.', 'dadsfam-seo' ) : __( 'Runs are smaller for now, so they fit in your host\'s memory limit: every page still gets its turn.', 'dadsfam-seo' ) );
				}
				?>
				<button type="button" class="dfb-btn dfb-btn-text dfb-btn-sm" data-op="health_retry"><?php esc_html_e( 'Try everything again now', 'dadsfam-seo' ); ?></button>
			</p>
		<?php endif; ?>
	</section>

	<?php
	// ── What people search for (2.14.0) ──────────────────────────────────
	$dfseo_b_dem = (array) ( $dfseo_b_snap['demand'] ?? array() );
	?>
	<?php if ( ! empty( $dfseo_b_dem['pages'] ) ) : ?>
		<section class="dfb-card dfb-opps" aria-labelledby="dfb-opps-h">
			<div class="dfb-card-head">
				<h2 id="dfb-opps-h"><?php dfseo_icon( 'rocket' ); ?><?php esc_html_e( 'Close to page one in Google', 'dadsfam-seo' ); ?></h2>
				<span class="dfb-res-source">
					<?php
					/* translators: 1: number of searches, 2: number of pages. */
					echo esc_html( sprintf( __( '%1$s real searches across %2$s pages, last four weeks', 'dadsfam-seo' ), number_format_i18n( (int) $dfseo_b_dem['searches'] ), number_format_i18n( (int) $dfseo_b_dem['pages'] ) ) );
					?>
				</span>
			</div>
			<?php if ( empty( $dfseo_b_dem['opportunities'] ) ) : ?>
				<p class="dfb-muted"><?php esc_html_e( 'No page is sitting just below the top three for a search worth chasing right now. I check again twice a day.', 'dadsfam-seo' ); ?></p>
			<?php else : ?>
				<p class="dfb-muted"><?php esc_html_e( 'Google already shows these pages for these searches, just not high enough to get many clicks. One or two changes on the page are usually what moves them up. The number is the extra clicks a month at position 3.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-list dfb-opp-list">
					<?php foreach ( (array) $dfseo_b_dem['opportunities'] as $dfseo_b_o ) : ?>
						<li class="dfb-item">
							<span class="dfb-opp-gain" title="<?php esc_attr_e( 'Extra clicks a month at position 3', 'dadsfam-seo' ); ?>">+<?php echo esc_html( number_format_i18n( (int) $dfseo_b_o['gain'] ) ); ?></span>
							<div class="dfb-item-body">
								<div class="dfb-item-top">
									<span class="dfb-opp-query">&ldquo;<?php echo esc_html( $dfseo_b_o['query'] ); ?>&rdquo;</span>
									<a class="dfb-item-page" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_o['post_id'] ) ); ?>"><?php echo esc_html( $dfseo_b_o['title'] ); ?></a>
								</div>
								<p class="dfb-item-why">
									<?php
									/* translators: 1: average position, 2: times shown, 3: clicks. */
									echo esc_html( sprintf( __( 'Position %1$s · shown %2$s times · %3$s clicks', 'dadsfam-seo' ), number_format_i18n( (float) $dfseo_b_o['position'], 1 ), number_format_i18n( (int) $dfseo_b_o['impressions'] ), number_format_i18n( (int) $dfseo_b_o['clicks'] ) ) );
									?>
								</p>
								<ul class="dfb-opp-advice">
									<?php foreach ( (array) $dfseo_b_o['advice'] as $dfseo_b_adv ) : ?>
										<li><?php dfseo_icon( 'arrow-right' ); ?><?php echo esc_html( $dfseo_b_adv ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $dfseo_b_dem['competing'] ) ) : ?>
				<h3><?php esc_html_e( 'Your pages competing for the same search', 'dadsfam-seo' ); ?></h3>
				<p class="dfb-muted dfb-small"><?php esc_html_e( 'Google splits its attention between these pages, so neither ranks as well as one would. Make one the clear answer (and link to it from the other), or merge them.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfseo_b_dem['competing'] as $dfseo_b_c ) : ?>
						<li>
							<strong>&ldquo;<?php echo esc_html( $dfseo_b_c['query'] ); ?>&rdquo;</strong> —
							<?php
							$dfseo_b_links = array();
							foreach ( (array) $dfseo_b_c['pages'] as $dfseo_b_cp ) {
								$dfseo_b_links[] = '<a href="' . esc_url( (string) get_edit_post_link( (int) $dfseo_b_cp ) ) . '">' . esc_html( html_entity_decode( wp_strip_all_tags( get_the_title( (int) $dfseo_b_cp ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) . '</a>';
							}
							echo wp_kses( implode( ', ', $dfseo_b_links ), array( 'a' => array( 'href' => array() ) ) );
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $dfseo_b_dem['questions'] ) ) : ?>
				<h3><?php esc_html_e( 'Questions people ask Google that your pages could answer', 'dadsfam-seo' ); ?></h3>
				<p class="dfb-muted dfb-small"><?php esc_html_e( 'Google already shows these pages for these questions. Put the question on the page as a heading, with a short, direct answer of two or three sentences below it: that is what answer boxes and AI assistants quote.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfseo_b_dem['questions'] as $dfseo_b_q ) : ?>
						<li>
							<strong>&ldquo;<?php echo esc_html( $dfseo_b_q['question'] ); ?>&rdquo;</strong> —
							<a href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_q['post_id'] ) ); ?>"><?php echo esc_html( $dfseo_b_q['title'] ); ?></a>
							<span class="dfb-muted">
								<?php
								/* translators: %s: times shown in Google. */
								echo esc_html( sprintf( __( '(shown %s times)', 'dadsfam-seo' ), number_format_i18n( (int) $dfseo_b_q['impressions'] ) ) );
								?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $dfseo_b_dem['decay_ready'] ) ) : ?>
		<?php
		$dfseo_b_ds   = (array) ( $dfseo_b_dem['decay_site'] ?? array() );
		$dfseo_b_dsb  = (int) ( $dfseo_b_ds['before'] ?? 0 );
		$dfseo_b_dsa  = (int) ( $dfseo_b_ds['after'] ?? 0 );
		$dfseo_b_dsu  = 'visits' === ( $dfseo_b_ds['unit'] ?? 'clicks' ) ? __( 'visits from search', 'dadsfam-seo' ) : __( 'clicks from Google', 'dadsfam-seo' );
		$dfseo_b_dsch = $dfseo_b_dsb > 0 ? (int) round( 100 * ( $dfseo_b_dsa - $dfseo_b_dsb ) / $dfseo_b_dsb ) : 0;
		$dfseo_b_dsx  = ! empty( $dfseo_b_ds['blind'] );
		?>
		<section class="dfb-card dfb-decay" aria-labelledby="dfb-decay-h">
			<div class="dfb-card-head">
				<h2 id="dfb-decay-h"><?php dfseo_icon( 'trend-down' ); ?><?php esc_html_e( 'Pages losing search traffic', 'dadsfam-seo' ); ?></h2>
				<?php if ( ! $dfseo_b_dsx ) : ?>
				<span class="dfb-res-source">
					<?php
					/* translators: 1: total before, 2: total now, 3: what is counted, 4: change in percent. */
					echo esc_html( sprintf( __( 'Whole site: %1$s → %2$s %3$s (%4$s%%), last four weeks against the four before', 'dadsfam-seo' ), number_format_i18n( $dfseo_b_dsb ), number_format_i18n( $dfseo_b_dsa ), $dfseo_b_dsu, ( $dfseo_b_dsch > 0 ? '+' : '' ) . number_format_i18n( $dfseo_b_dsch ) ) );
					?>
				</span>
				<?php endif; ?>
			</div>
			<?php if ( $dfseo_b_dsx ) : ?>
				<?php
				$dfseo_b_rsrc  = DFSEO_Brain_Results::source();
				$dfseo_b_since = (int) ( $dfseo_b_rsrc['since'] ?? 0 );
				$dfseo_b_bcn   = (string) ( $dfseo_b_rsrc['beacon'] ?? '' );
				?>
				<?php if ( $dfseo_b_since > 0 ) : ?>
					<p class="dfb-muted">
						<?php
						/* translators: 1: date counting started, 2: date the comparison starts. */
						echo esc_html( sprintf( __( 'Cached visits are counted since %1$s. Pages are compared eight weeks against eight weeks, so this starts around %2$s; until then the Brain judges nothing by visits.', 'dadsfam-seo' ), date_i18n( get_option( 'date_format' ), $dfseo_b_since ), date_i18n( get_option( 'date_format' ), $dfseo_b_since + 60 * DAY_IN_SECONDS ) ) );
						?>
					</p>
				<?php elseif ( 'on' === $dfseo_b_bcn ) : ?>
					<p class="dfb-muted"><?php esc_html_e( 'Cached visits are counted from the next visit on. Pages are compared eight weeks against eight weeks, so until then the Brain judges nothing by visits.', 'dadsfam-seo' ); ?></p>
				<?php elseif ( 'off' === $dfseo_b_bcn ) : ?>
					<p class="dfb-muted"><?php esc_html_e( 'Not measured for now: a page cache answers most visitors before WordPress can count them, and the small script that counts cached visits never arrived on this site (a strict security setting or a script blocker can stop it). DadsFam SEO Pro tries again by itself every three weeks; until then the Brain judges nothing by visits.', 'dadsfam-seo' ); ?></p>
				<?php else : ?>
					<p class="dfb-muted"><?php esc_html_e( 'Not measured for now: a page cache answers most visitors before WordPress can count them, so the visit counts would show every page falling at once. DadsFam SEO Pro 1.13.0 and later count cached visits too; until then the Brain judges nothing by them.', 'dadsfam-seo' ); ?></p>
				<?php endif; ?>
			<?php elseif ( empty( $dfseo_b_dem['decay'] ) ) : ?>
				<p class="dfb-muted"><?php esc_html_e( 'No page is losing search traffic faster than the rest of your site. I compare the last four weeks with the four before, twice a day.', 'dadsfam-seo' ); ?></p>
			<?php else : ?>
				<p class="dfb-muted"><?php esc_html_e( 'These pages lost more than the rest of your site and more than chance explains. Pages fade when others publish fresher answers: a refresh usually brings them back. Here is why each one fell and what to do.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-list dfb-decay-list">
					<?php foreach ( (array) $dfseo_b_dem['decay'] as $dfseo_b_dc ) : ?>
						<li class="dfb-item">
							<span class="dfb-decay-drop"><?php echo esc_html( number_format_i18n( (int) $dfseo_b_dc['change'] ) ); ?>%</span>
							<div class="dfb-item-body">
								<div class="dfb-item-top">
									<a class="dfb-item-page" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_dc['post_id'] ) ); ?>"><?php echo esc_html( $dfseo_b_dc['title'] ); ?></a>
								</div>
								<p class="dfb-item-why">
									<?php
									$dfseo_b_bits = array(
										/* translators: 1: before, 2: now, 3: what is counted. */
										sprintf( __( '%1$s → %2$s %3$s', 'dadsfam-seo' ), number_format_i18n( (int) $dfseo_b_dc['before'] ), number_format_i18n( (int) $dfseo_b_dc['after'] ), 'visits' === $dfseo_b_dc['unit'] ? __( 'visits', 'dadsfam-seo' ) : __( 'clicks', 'dadsfam-seo' ) ),
									);
									if ( (float) $dfseo_b_dc['position'][0] > 0 && (float) $dfseo_b_dc['position'][1] > 0 ) {
										/* translators: 1: position before, 2: position now. */
										$dfseo_b_bits[] = sprintf( __( 'position %1$s → %2$s', 'dadsfam-seo' ), number_format_i18n( (float) $dfseo_b_dc['position'][0], 1 ), number_format_i18n( (float) $dfseo_b_dc['position'][1], 1 ) );
									}
									if ( (int) $dfseo_b_dc['months'] >= 12 ) {
										/* translators: %d: months since the page was last edited. */
										$dfseo_b_bits[] = sprintf( _n( 'last updated %d month ago', 'last updated %d months ago', (int) $dfseo_b_dc['months'], 'dadsfam-seo' ), (int) $dfseo_b_dc['months'] );
									}
									echo esc_html( implode( ' · ', $dfseo_b_bits ) );
									?>
								</p>
								<p class="dfb-item-why"><?php echo esc_html( $dfseo_b_dc['why'] ); ?></p>
								<ul class="dfb-opp-advice">
									<?php foreach ( (array) $dfseo_b_dc['advice'] as $dfseo_b_adv ) : ?>
										<li><?php dfseo_icon( 'arrow-right' ); ?><?php echo esc_html( $dfseo_b_adv ); ?></li>
									<?php endforeach; ?>
									<?php if ( ! empty( $dfseo_b_dc['searches'] ) ) : ?>
										<li><?php dfseo_icon( 'search' ); ?>
											<?php
											/* translators: %s: searches, separated by commas. */
											echo esc_html( sprintf( __( 'Searches it is shown for now: %s', 'dadsfam-seo' ), '"' . implode( '", "', (array) $dfseo_b_dc['searches'] ) . '"' ) );
											?>
										</li>
									<?php endif; ?>
								</ul>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php $dfseo_b_ai = (array) ( $dfseo_b_dem['ai'] ?? array() ); ?>
	<?php if ( ! empty( $dfseo_b_ai ) && ( ! empty( $dfseo_b_ai['bots'] ) || ! empty( $dfseo_b_ai['sent'] ) ) ) : ?>
		<section class="dfb-card dfb-ai" aria-labelledby="dfb-ai-h">
			<div class="dfb-card-head">
				<h2 id="dfb-ai-h"><?php dfseo_icon( 'bot' ); ?><?php esc_html_e( 'Answer engines: ChatGPT, Perplexity, Claude and more', 'dadsfam-seo' ); ?></h2>
				<span class="dfb-res-source">
					<?php
					/* translators: %d: number of days. */
					echo esc_html( sprintf( __( 'Last %d days', 'dadsfam-seo' ), (int) $dfseo_b_ai['days'] ) );
					?>
				</span>
			</div>
			<div class="dfb-res-tiles">
				<div class="dfb-res-tile is-good"><b><?php echo esc_html( number_format_i18n( (int) $dfseo_b_ai['sent'] ) ); ?></b><span><?php esc_html_e( 'visitors sent by AI assistants', 'dadsfam-seo' ); ?></span></div>
				<div class="dfb-res-tile is-wait"><b><?php echo esc_html( number_format_i18n( array_sum( (array) $dfseo_b_ai['bots'] ) ) ); ?></b><span><?php esc_html_e( 'page reads by AI crawlers', 'dadsfam-seo' ); ?></span></div>
				<?php foreach ( array_slice( (array) $dfseo_b_ai['bots'], 0, 2, true ) as $dfseo_b_bot => $dfseo_b_n ) : ?>
					<div class="dfb-res-tile"><b><?php echo esc_html( number_format_i18n( (int) $dfseo_b_n ) ); ?></b><span><?php echo esc_html( (string) $dfseo_b_bot ); ?></span></div>
				<?php endforeach; ?>
			</div>
			<div class="dfb-grid dfb-ai-grid">
				<div>
					<h3><?php esc_html_e( 'Pages AI assistants send people to', 'dadsfam-seo' ); ?></h3>
					<?php if ( empty( $dfseo_b_ai['referred'] ) ) : ?>
						<p class="dfb-muted dfb-small"><?php esc_html_e( 'None yet. Pages that answer one question clearly, with facts and figures, are the ones they quote.', 'dadsfam-seo' ); ?></p>
					<?php else : ?>
						<ul class="dfb-plain">
							<?php foreach ( (array) $dfseo_b_ai['referred'] as $dfseo_b_r ) : ?>
								<li><a href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_r['post_id'] ) ); ?>"><?php echo esc_html( $dfseo_b_r['title'] ); ?></a> <span class="dfb-muted"><?php echo esc_html( number_format_i18n( (int) $dfseo_b_r['visits'] ) ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
				<div>
					<h3><?php esc_html_e( 'Pages AI crawlers read most', 'dadsfam-seo' ); ?></h3>
					<ul class="dfb-plain">
						<?php foreach ( (array) $dfseo_b_ai['crawled'] as $dfseo_b_r ) : ?>
							<li>
								<a href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_r['post_id'] ) ); ?>"><?php echo esc_html( $dfseo_b_r['title'] ); ?></a>
								<span class="dfb-muted"><?php echo esc_html( number_format_i18n( (int) $dfseo_b_r['visits'] ) ); ?></span>
								<?php if ( ! empty( $dfseo_b_r['weak'] ) ) : ?>
									<span class="dfb-badge dfb-badge-back">
										<?php
										/* translators: %d: GEO score. */
										echo esc_html( sprintf( __( 'GEO %d: hard for AI to quote', 'dadsfam-seo' ), (int) $dfseo_b_r['geo'] ) );
										?>
									</span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="dfb-muted dfb-small"><?php esc_html_e( 'A page AI crawlers read often but score low for GEO is the best one to improve: open it and follow the GEO checks in the SEO box (a direct answer at the top, a list or table, figures, and sources).', 'dadsfam-seo' ); ?></p>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<div class="dfb-grid">
		<section class="dfb-card" aria-labelledby="dfb-learned-h">
			<h2 id="dfb-learned-h"><?php dfseo_icon( 'book' ); ?><?php esc_html_e( 'What I have learned about your site', 'dadsfam-seo' ); ?></h2>
			<?php if ( empty( $dfseo_b_ins['topics'] ) && empty( $dfseo_b_ins['top_pages'] ) ) : ?>
				<p class="dfb-muted"><?php esc_html_e( 'Give me a moment — this fills in once I have read your pages. Tap "Learn now" to speed it up.', 'dadsfam-seo' ); ?></p>
			<?php else : ?>
				<?php if ( ! empty( $dfseo_b_ins['topics'] ) ) : ?>
					<h3><?php esc_html_e( 'Your main topics', 'dadsfam-seo' ); ?></h3>
					<div class="dfb-topics">
						<?php foreach ( (array) $dfseo_b_ins['topics'] as $dfseo_b_topic ) : ?>
							<span class="dfb-topic"><?php echo esc_html( $dfseo_b_topic[0] ); ?> <b><?php echo esc_html( (int) $dfseo_b_topic[1] ); ?></b></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $dfseo_b_ins['top_pages'] ) ) : ?>
					<h3><?php esc_html_e( 'The pages your site treats as most important', 'dadsfam-seo' ); ?></h3>
					<ul class="dfb-ranks">
						<?php foreach ( (array) $dfseo_b_ins['top_pages'] as $dfseo_b_tp ) : ?>
							<li>
								<a href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_tp[0] ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfseo_b_tp[0] ) ); ?></a>
								<span class="dfb-rank"><i style="width: <?php echo esc_attr( max( 4, (int) $dfseo_b_tp[1] ) ); ?>%"></i></span>
								<span class="dfb-muted">
									<?php
									/* translators: %d: number of links pointing at the page. */
									echo esc_html( sprintf( _n( '%d link in', '%d links in', (int) $dfseo_b_tp[2], 'dadsfam-seo' ), (int) $dfseo_b_tp[2] ) );
									?>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="dfb-muted dfb-small"><?php esc_html_e( 'Worked out from how your own pages link to each other — the same idea Google started with.', 'dadsfam-seo' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</section>

		<section class="dfb-card" aria-labelledby="dfb-watch-h">
			<h2 id="dfb-watch-h"><?php dfseo_icon( 'eye' ); ?><?php esc_html_e( 'Worth a look', 'dadsfam-seo' ); ?></h2>
			<?php
			$dfseo_b_any = ! empty( $dfseo_b_ins['orphans'] ) || ! empty( $dfseo_b_ins['cannibal'] ) || ! empty( $dfseo_b_ins['dupe_descs'] ) || ! empty( $dfseo_b_ins['dupe_titles'] ) || ! empty( $dfseo_b_ins['near_dupes'] );
			if ( ! $dfseo_b_any ) :
				?>
				<p class="dfb-muted"><?php esc_html_e( 'No orphan pages, no pages fighting over a keyword, no pages saying the same thing, no repeated titles or descriptions. Lovely.', 'dadsfam-seo' ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $dfseo_b_ins['near_dupes'] ) ) : ?>
				<h3><?php esc_html_e( 'Pages that say nearly the same thing', 'dadsfam-seo' ); ?></h3>
				<p class="dfb-muted dfb-small"><?php esc_html_e( 'Google tends to show only one page of a group like this, and it may pick the wrong one. Make each page say something of its own (its own place, product or details), or merge them into the first one and redirect the others to it.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfseo_b_ins['near_dupes'] as $dfseo_b_nd ) : ?>
						<li>
							<strong>
								<?php
								/* translators: %d: percentage of the text that is the same. */
								echo esc_html( sprintf( __( '%d%% the same:', 'dadsfam-seo' ), (int) round( 100 * (float) $dfseo_b_nd['overlap'] ) ) );
								?>
							</strong>
							<?php foreach ( array_slice( (array) $dfseo_b_nd['ids'], 0, 5 ) as $dfseo_b_ndi => $dfseo_b_ndid ) : ?>
								<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_ndid ) ); ?>"<?php echo 0 === $dfseo_b_ndi ? ' title="' . esc_attr__( 'Keep this one', 'dadsfam-seo' ) . '"' : ''; ?>>
									<?php
									if ( 0 === $dfseo_b_ndi ) {
										dfseo_icon( 'star' );
									}
									echo esc_html( get_the_title( (int) $dfseo_b_ndid ) );
									?>
								</a>
							<?php endforeach; ?>
							<?php if ( count( (array) $dfseo_b_nd['ids'] ) > 5 ) : ?>
								<span class="dfb-muted">
									<?php
									/* translators: %d: how many more there are. */
									echo esc_html( sprintf( _n( 'and %d more', 'and %d more', count( (array) $dfseo_b_nd['ids'] ) - 5, 'dadsfam-seo' ), count( (array) $dfseo_b_nd['ids'] ) - 5 ) );
									?>
								</span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $dfseo_b_ins['orphans'] ) ) : ?>
				<h3>
					<?php
					/* translators: %d: number of pages. */
					echo esc_html( sprintf( _n( '%d page nothing links to', '%d pages nothing links to', (int) $dfseo_b_ins['orphan_n'], 'dadsfam-seo' ), (int) $dfseo_b_ins['orphan_n'] ) );
					?>
				</h3>
				<p class="dfb-muted dfb-small"><?php esc_html_e( 'Google finds pages by following links. Where another page already mentions a page\'s focus keyword, I add the link for you (under Fixes ready). For the rest, add a link from the pages suggested — they are your closest matches.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfseo_b_ins['orphans'] as $dfseo_b_o ) : ?>
						<li>
							<a href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_o['id'] ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfseo_b_o['id'] ) ); ?></a>
							<?php if ( ! empty( $dfseo_b_o['from'] ) ) : ?>
								<span class="dfb-muted"><?php esc_html_e( 'link it from', 'dadsfam-seo' ); ?></span>
								<?php foreach ( (array) $dfseo_b_o['from'] as $dfseo_b_from ) : ?>
									<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_from ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfseo_b_from ) ); ?></a>
								<?php endforeach; ?>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $dfseo_b_ins['cannibal'] ) ) : ?>
				<h3><?php esc_html_e( 'Pages chasing the same keyword', 'dadsfam-seo' ); ?></h3>
				<p class="dfb-muted dfb-small"><?php esc_html_e( 'When two of your pages target one keyword, they compete and both rank lower. Give each its own.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfseo_b_ins['cannibal'] as $dfseo_b_c ) : ?>
						<li>
							<strong>“<?php echo esc_html( $dfseo_b_c['keyword'] ); ?>”</strong>
							<?php foreach ( (array) $dfseo_b_c['ids'] as $dfseo_b_cid ) : ?>
								<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_cid ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfseo_b_cid ) ); ?></a>
							<?php endforeach; ?>
							<?php if ( ! empty( $dfseo_b_c['keep'] ) ) : ?>
								<span class="dfb-cannibal-fix">
									<?php
									/* translators: %s: page title. */
									echo esc_html( sprintf( __( 'Keep it on "%s".', 'dadsfam-seo' ), get_the_title( (int) $dfseo_b_c['keep'] ) ) );
									foreach ( (array) ( $dfseo_b_c['instead'] ?? array() ) as $dfseo_b_ci ) {
										/* translators: 1: page title, 2: a keyword. */
										echo ' ' . esc_html( sprintf( __( 'Give "%1$s" its own: "%2$s".', 'dadsfam-seo' ), get_the_title( (int) $dfseo_b_ci['id'] ), $dfseo_b_ci['keyword'] ) );
									}
									?>
								</span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $dfseo_b_ins['dupe_titles'] ) ) : ?>
				<h3><?php esc_html_e( 'The same title in Google on several pages', 'dadsfam-seo' ); ?></h3>
				<p class="dfb-muted dfb-small"><?php esc_html_e( 'Two results with one title look like the same page, to people and to Google. Give each page its own SEO title that says what is different about it.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfseo_b_ins['dupe_titles'] as $dfseo_b_dt ) : ?>
						<li>
							<strong>&ldquo;<?php echo esc_html( $dfseo_b_dt['title'] ); ?>&rdquo;</strong>
							<?php foreach ( (array) $dfseo_b_dt['ids'] as $dfseo_b_dtid ) : ?>
								<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_dtid ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfseo_b_dtid ) ); ?></a>
							<?php endforeach; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $dfseo_b_ins['dupe_descs'] ) ) : ?>
				<h3><?php esc_html_e( 'The same description on several pages', 'dadsfam-seo' ); ?></h3>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfseo_b_ins['dupe_descs'] as $dfseo_b_ids ) : ?>
						<li>
							<?php foreach ( (array) $dfseo_b_ids as $dfseo_b_did ) : ?>
								<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfseo_b_did ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfseo_b_did ) ); ?></a>
							<?php endforeach; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	</div>

	<section class="dfb-card dfb-xray" aria-labelledby="dfb-xray-h">
		<h2 id="dfb-xray-h"><?php dfseo_icon( 'search' ); ?><?php esc_html_e( 'X-ray one page', 'dadsfam-seo' ); ?></h2>
		<p class="dfb-muted"><?php esc_html_e( 'See what DadsFam AI sees: its topic, SEO titles that fit Google and descriptions from your own words, the questions people ask and whether the page answers them, a direct answer and FAQs for answer engines, key takeaways, and the pages it should link to.', 'dadsfam-seo' ); ?></p>
		<div class="dfb-xray-pick">
			<select id="dfb-xray-select" aria-label="<?php esc_attr_e( 'Choose a page', 'dadsfam-seo' ); ?>">
				<option value=""><?php esc_html_e( 'Choose a page…', 'dadsfam-seo' ); ?></option>
				<?php
				$dfseo_b_recent = get_posts(
					array(
						'post_type'      => DFSEO_Brain::post_types(),
						'post_status'    => 'publish',
						'posts_per_page' => 150, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only, to fill one drop-down on an admin screen.
						'orderby'        => 'modified',
						'order'          => 'DESC',
						'fields'         => 'ids',
					)
				);
				foreach ( $dfseo_b_recent as $dfseo_b_rid ) :
					?>
					<option value="<?php echo esc_attr( (int) $dfseo_b_rid ); ?>"><?php echo esc_html( get_the_title( (int) $dfseo_b_rid ) ? get_the_title( (int) $dfseo_b_rid ) : __( '(no title)', 'dadsfam-seo' ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="dfb-xray-out" id="dfb-xray-out" aria-live="polite"></div>
	</section>

	<section class="dfb-card dfb-teach" aria-labelledby="dfb-teach-h">
		<h2 id="dfb-teach-h"><?php dfseo_icon( 'heart' ); ?><?php esc_html_e( 'What you have taught me', 'dadsfam-seo' ); ?></h2>
		<p class="dfb-muted"><?php esc_html_e( 'Every Apply, "Not this one" and Undo teaches me, and so does every value of mine you rewrite. If you keep undoing or rewriting one kind of fix, Autopilot stops doing it and asks you instead. Switch any kind off completely here.', 'dadsfam-seo' ); ?></p>
		<div class="dfb-teach-grid">
			<?php foreach ( $dfseo_b_types as $dfseo_b_k => $dfseo_b_t ) : ?>
				<?php
				if ( 'redirect' === $dfseo_b_k && ! has_filter( 'dfseo_broken_urls' ) ) {
					continue; // Needs a log of "not found" visits, such as PRO's.
				}
				$dfseo_b_tr = (int) round( 100 * (float) ( $dfseo_b_snap['trust'][ $dfseo_b_k ] ?? 0.5 ) );
				$dfseo_b_on = ! empty( $dfseo_b_snap['settings']['fixes'][ $dfseo_b_k ] );
				?>
				<div class="dfb-teach-item">
					<div class="dfb-teach-top">
						<span class="dfb-item-ico dfb-t-<?php echo esc_attr( $dfseo_b_k ); ?>"><?php dfseo_icon( $dfseo_b_t[1] ); ?></span>
						<strong><?php echo esc_html( $dfseo_b_t[0] ); ?></strong>
						<label class="dfb-switch">
							<input type="checkbox" data-op="fix" data-id="<?php echo esc_attr( $dfseo_b_k ); ?>" <?php checked( $dfseo_b_on ); ?> />
							<span aria-hidden="true"></span>
							<span class="screen-reader-text"><?php echo esc_html( $dfseo_b_t[0] ); ?></span>
						</label>
					</div>
					<div class="dfb-trust"><i style="width: <?php echo esc_attr( $dfseo_b_tr ); ?>%"></i></div>
					<span class="dfb-muted dfb-small">
						<?php
						if ( $dfseo_b_tr >= 60 ) {
							/* translators: %d: percentage. */
							echo esc_html( sprintf( __( '%d%% sure you like me doing this.', 'dadsfam-seo' ), $dfseo_b_tr ) );
						} elseif ( $dfseo_b_tr < 45 ) {
							esc_html_e( 'You often undo or turn these down, so I ask first.', 'dadsfam-seo' );
						} else {
							esc_html_e( 'Still learning what you like here.', 'dadsfam-seo' );
						}
						?>
					</span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<?php $dfseo_b_rep = DFSEO_Brain_Report::settings(); ?>
	<section class="dfb-card dfb-report" aria-labelledby="dfb-report-h">
		<h2 id="dfb-report-h"><?php dfseo_icon( 'mail' ); ?><?php esc_html_e( 'Weekly email', 'dadsfam-seo' ); ?></h2>
		<p class="dfb-muted"><?php esc_html_e( 'Every Monday morning: what I changed, whether it worked, what is waiting for you, pages close to page one and pages losing traffic. Sent by your own site, and off until you switch it on.', 'dadsfam-seo' ); ?></p>
		<div class="dfb-report-row">
			<label class="dfb-switch">
				<input type="checkbox" data-op="report" <?php checked( $dfseo_b_rep['on'] ); ?> />
				<span aria-hidden="true"></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Weekly email', 'dadsfam-seo' ); ?></span>
			</label>
			<label for="dfb-report-to" class="dfb-report-on"><?php esc_html_e( 'Send it to', 'dadsfam-seo' ); ?></label>
			<input type="email" id="dfb-report-to" value="<?php echo esc_attr( $dfseo_b_rep['to'] ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email', '' ) ); ?>" />
			<button type="button" class="dfb-btn dfb-btn-ghost dfb-btn-sm" data-op="report_test"><?php dfseo_icon( 'send' ); ?><?php esc_html_e( 'Send a test now', 'dadsfam-seo' ); ?></button>
		</div>
	</section>

	<section class="dfb-card dfb-journal" aria-labelledby="dfb-journal-h">
		<div class="dfb-card-head">
			<h2 id="dfb-journal-h"><?php dfseo_icon( 'clock' ); ?><?php esc_html_e( 'What I have changed', 'dadsfam-seo' ); ?></h2>
			<?php if ( $dfseo_b_journal ) : ?>
				<button type="button" class="dfb-btn dfb-btn-text dfb-btn-sm" data-op="undo_all" data-confirm="<?php esc_attr_e( 'Put back everything the Brain has changed? Anything you have edited since stays as you left it.', 'dadsfam-seo' ); ?>"><?php dfseo_icon( 'refresh' ); ?><?php esc_html_e( 'Undo everything', 'dadsfam-seo' ); ?></button>
			<?php endif; ?>
		</div>
		<?php if ( ! $dfseo_b_journal ) : ?>
			<p class="dfb-muted"><?php esc_html_e( 'Nothing yet. Every change I make will be listed here with the value it replaced, and an Undo button.', 'dadsfam-seo' ); ?></p>
		<?php else : ?>
			<ul class="dfb-list dfb-list-journal">
				<?php
				foreach ( $dfseo_b_journal as $dfseo_b_e ) :
					$dfseo_b_t = $dfseo_b_types[ $dfseo_b_e['type'] ] ?? array( $dfseo_b_e['type'], 'spark' );
					?>
					<li class="dfb-item<?php echo ! empty( $dfseo_b_e['undone'] ) ? ' is-undone' : ''; ?>" data-id="<?php echo esc_attr( $dfseo_b_e['id'] ); ?>">
						<span class="dfb-item-ico dfb-t-<?php echo esc_attr( $dfseo_b_e['type'] ); ?>"><?php dfseo_icon( $dfseo_b_t[1] ); ?></span>
						<div class="dfb-item-body">
							<div class="dfb-item-top">
								<span class="dfb-item-type"><?php echo esc_html( $dfseo_b_t[0] ); ?></span>
								<span class="dfb-item-page"><?php echo esc_html( $dfseo_b_e['label'] ); ?></span>
								<span class="dfb-by dfb-by-<?php echo esc_attr( $dfseo_b_e['by'] ); ?>"><?php echo 'autopilot' === $dfseo_b_e['by'] ? esc_html__( 'Autopilot', 'dadsfam-seo' ) : esc_html__( 'You', 'dadsfam-seo' ); ?></span>
								<span class="dfb-muted dfb-small">
									<?php
									/* translators: %s: time since, e.g. "5 mins". */
									echo esc_html( sprintf( __( '%s ago', 'dadsfam-seo' ), human_time_diff( (int) $dfseo_b_e['time'] ) ) );
									?>
								</span>
								<?php if ( (int) $dfseo_b_e['delta'] > 0 ) : ?>
									<span class="dfb-delta">+<?php echo esc_html( (int) $dfseo_b_e['delta'] ); ?></span>
								<?php endif; ?>
							</div>
							<div class="dfb-item-change">
								<?php
								$dfseo_b_show_b = (string) ( $dfseo_b_e['show_before'] ?? $dfseo_b_e['before'] );
								$dfseo_b_show_a = (string) ( $dfseo_b_e['show_after'] ?? $dfseo_b_e['after'] );
								?>
								<span class="dfb-before<?php echo 'interlink' === $dfseo_b_e['type'] ? ' dfb-context' : ''; ?>"><?php echo '' === $dfseo_b_show_b ? esc_html__( '(empty)', 'dadsfam-seo' ) : esc_html( $dfseo_b_show_b ); ?></span><span class="dfb-arrow" aria-hidden="true">→</span><span class="dfb-after"><?php echo esc_html( $dfseo_b_show_a ); ?></span>
							</div>
							<?php if ( ! empty( $dfseo_b_e['undone'] ) && ! empty( $dfseo_b_e['review_why'] ) ) : ?>
								<p class="dfb-item-why">
									<?php
									/* translators: %s: why the Brain took its own change back. */
									echo esc_html( sprintf( __( 'Taken back when I checked my own work: %s', 'dadsfam-seo' ), (string) $dfseo_b_e['review_why'] ) );
									?>
								</p>
							<?php endif; ?>
						</div>
						<div class="dfb-item-side">
							<?php if ( empty( $dfseo_b_e['undone'] ) ) : ?>
								<button type="button" class="dfb-btn dfb-btn-ghost dfb-btn-sm" data-op="undo"><?php esc_html_e( 'Undo', 'dadsfam-seo' ); ?></button>
							<?php elseif ( ! empty( $dfseo_b_e['review'] ) ) : ?>
								<button type="button" class="dfb-btn dfb-btn-ghost dfb-btn-sm" data-op="restore" title="<?php esc_attr_e( 'The Brain took this back when it checked its own work. Put it back if it was right: it stays, and the Brain learns from it.', 'dadsfam-seo' ); ?>"><?php esc_html_e( 'Put it back', 'dadsfam-seo' ); ?></button>
							<?php else : ?>
								<span class="dfb-muted dfb-small"><?php esc_html_e( 'Undone', 'dadsfam-seo' ); ?></span>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<p class="dfb-foot">
		<?php dfseo_icon( 'shield' ); ?>
		<?php esc_html_e( 'The Brain and DadsFam AI run entirely on your own server and learn only from your own site. No outside AI service, no key, nothing sent anywhere — and nothing here needs PRO.', 'dadsfam-seo' ); ?>
		<button type="button" class="dfb-btn dfb-btn-text dfb-btn-sm" data-op="relearn" data-confirm="<?php esc_attr_e( 'Forget what the Brain has learned about your pages and read them all again? Your settings, its changes and what you taught it stay.', 'dadsfam-seo' ); ?>"><?php esc_html_e( 'Start learning afresh', 'dadsfam-seo' ); ?></button>
	</p>
	<div class="dfb-toast" role="status" aria-live="polite" hidden></div>
</div>
