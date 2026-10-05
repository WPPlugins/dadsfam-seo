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

$dfseo_page  = 'brain';
$dfb_snap    = DFSEO_Brain::snapshot();
$dfb_queue   = DFSEO_Brain::queue();
$dfb_journal = array_slice( array_reverse( DFSEO_Brain::journal() ), 0, 40 );
$dfb_mode    = $dfb_snap['settings']['mode'];
$dfb_ready   = (int) $dfb_snap['readiness'];
$dfb_prog    = $dfb_snap['progress'];
$dfb_ins     = $dfb_snap['insights'];
$dfb_circ    = 2 * M_PI * 70;
$dfb_types   = array(
	'keyword'     => array( __( 'Focus keyword', 'dadsfam-seo' ), 'target' ),
	'description' => array( __( 'Meta description', 'dadsfam-seo' ), 'pencil' ),
	'alt'         => array( __( 'Image alt text', 'dadsfam-seo' ), 'image' ),
	'schema'      => array( __( 'Schema type', 'dadsfam-seo' ), 'code' ),
	'setting'     => array( __( 'Site setting', 'dadsfam-seo' ), 'cog' ),
	'link'        => array( __( 'Broken link', 'dadsfam-seo' ), 'link' ),
);
$dfb_made_n  = array_sum( array_map( 'intval', (array) $dfb_snap['made'] ) );

if ( ! $dfb_snap['settings']['learning'] || 'off' === $dfb_mode ) {
	$dfb_head = __( 'The Brain is resting.', 'dadsfam-seo' );
	$dfb_sub  = __( 'Nothing is being learned or changed. Switch it back on whenever you like — it picks up where it left off.', 'dadsfam-seo' );
} elseif ( ! $dfb_prog['complete'] && $dfb_prog['learned'] < $dfb_prog['total'] ) {
	/* translators: 1: pages read so far, 2: pages in total. */
	$dfb_head = sprintf( __( 'Learning your site… %1$d of %2$d pages read.', 'dadsfam-seo' ), $dfb_prog['learned'], $dfb_prog['total'] );
	$dfb_sub  = __( 'I read a few dozen pages at a time in the background so your site never slows down. Tap "Learn now" to watch me do it.', 'dadsfam-seo' );
} elseif ( $dfb_snap['waiting'] > 0 ) {
	/* translators: 1: pages learned, 2: fixes ready. */
	$dfb_head = sprintf( _n( 'I have read %1$d pages and have %2$d fix ready.', 'I have read %1$d pages and have %2$d fixes ready.', $dfb_snap['waiting'], 'dadsfam-seo' ), $dfb_snap['model']['docs'], $dfb_snap['waiting'] );
	$dfb_sub  = 'autopilot' === $dfb_mode
		? __( 'Autopilot is on: I apply the fixes I am sure of by myself and leave the rest here for you.', 'dadsfam-seo' )
		: __( 'Every fix fills in something that is missing — I never overwrite your own work — and each one can be undone.', 'dadsfam-seo' );
} else {
	/* translators: %d: pages learned. */
	$dfb_head = sprintf( __( 'All caught up. I know your %d pages and nothing needs fixing.', 'dadsfam-seo' ), $dfb_snap['model']['docs'] );
	$dfb_sub  = __( 'I keep reading every page you publish or edit, and I will be back here the moment something needs you.', 'dadsfam-seo' );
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
			<div class="dfb-ring" style="--circ: <?php echo esc_attr( round( $dfb_circ, 3 ) ); ?>; --pct: <?php echo esc_attr( $dfb_ready ); ?>;" data-pct="<?php echo esc_attr( $dfb_ready ); ?>">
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
					<span class="dfb-ring-num"><span class="dfb-count" data-to="<?php echo esc_attr( $dfb_ready ); ?>"><?php echo esc_html( $dfb_ready ); ?></span><small>%</small></span>
					<span class="dfb-ring-cap"><?php esc_html_e( 'knows your site', 'dadsfam-seo' ); ?></span>
				</div>
			</div>

			<div class="dfb-hero-copy">
				<span class="dfb-kicker"><?php dfseo_icon( 'bot' ); ?><?php esc_html_e( 'SEO · AEO · GEO Brain', 'dadsfam-seo' ); ?></span>
				<h1 class="dfb-title" id="dfb-title"><?php echo esc_html( $dfb_head ); ?></h1>
				<p class="dfb-sub"><?php echo esc_html( $dfb_sub ); ?></p>

				<div class="dfb-actions">
					<?php if ( $dfb_snap['waiting'] > 0 ) : ?>
						<button type="button" class="dfb-btn dfb-btn-glow" data-op="apply_all">
							<?php dfseo_icon( 'wand' ); ?>
							<?php
							/* translators: %d: number of fixes. */
							echo esc_html( sprintf( _n( 'Fix it for me (%d)', 'Fix all %d for me', $dfb_snap['waiting'], 'dadsfam-seo' ), $dfb_snap['waiting'] ) );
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
					$dfb_modes = array(
						'ask'       => array( __( 'Ask me first', 'dadsfam-seo' ), 'chat' ),
						'autopilot' => array( __( 'Autopilot', 'dadsfam-seo' ), 'rocket' ),
						'off'       => array( __( 'Paused', 'dadsfam-seo' ), 'clock' ),
					);
					foreach ( $dfb_modes as $dfb_key => $dfb_m ) :
						?>
						<button type="button" role="radio" class="dfb-mode-opt<?php echo $dfb_key === $dfb_mode ? ' is-on' : ''; ?>" aria-checked="<?php echo $dfb_key === $dfb_mode ? 'true' : 'false'; ?>" data-op="mode" data-value="<?php echo esc_attr( $dfb_key ); ?>">
							<?php dfseo_icon( $dfb_m[1] ); ?><?php echo esc_html( $dfb_m[0] ); ?>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="dfb-mode-note">
					<?php
					if ( 'autopilot' === $dfb_mode ) {
						esc_html_e( 'Autopilot: I fill in missing keywords, descriptions, alt text, schema and settings by myself — only where I am sure, only where it is empty, and every change is listed below with an Undo.', 'dadsfam-seo' );
					} elseif ( 'off' === $dfb_mode ) {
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
			$dfb_tiles = array(
				array( 'book', $dfb_snap['model']['docs'], __( 'Pages learned', 'dadsfam-seo' ), sprintf( /* translators: %d: total pages. */ __( 'of %d published', 'dadsfam-seo' ), $dfb_prog['total'] ) ),
				array( 'sparkle', $dfb_snap['model']['vocab'], __( 'Phrases known', 'dadsfam-seo' ), __( 'learned from your own pages', 'dadsfam-seo' ) ),
				array( 'check-circle', $dfb_made_n, __( 'Fixes made', 'dadsfam-seo' ), __( 'every one undoable', 'dadsfam-seo' ) ),
				array( 'trophy', $dfb_snap['points'], __( 'Points gained', 'dadsfam-seo' ), __( 'on your SEO scores', 'dadsfam-seo' ) ),
			);
			foreach ( $dfb_tiles as $dfb_t ) :
				?>
				<div class="dfb-stat">
					<span class="dfb-stat-ico"><?php dfseo_icon( $dfb_t[0] ); ?></span>
					<span class="dfb-stat-num dfb-count" data-to="<?php echo esc_attr( (int) $dfb_t[1] ); ?>"><?php echo esc_html( number_format_i18n( (int) $dfb_t[1] ) ); ?></span>
					<span class="dfb-stat-label"><?php echo esc_html( $dfb_t[2] ); ?></span>
					<span class="dfb-stat-hint"><?php echo esc_html( $dfb_t[3] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<?php if ( ! empty( $dfb_snap['alerts'] ) ) : ?>
		<section class="dfb-card dfb-alerts" aria-labelledby="dfb-alerts-h">
			<h2 id="dfb-alerts-h"><?php dfseo_icon( 'alert' ); ?><?php esc_html_e( 'Needs you', 'dadsfam-seo' ); ?></h2>
			<?php foreach ( $dfb_snap['alerts'] as $dfb_a ) : ?>
				<div class="dfb-alert dfb-alert-<?php echo esc_attr( $dfb_a['level'] ); ?>">
					<div>
						<strong><?php echo esc_html( $dfb_a['title'] ); ?></strong>
						<p><?php echo esc_html( $dfb_a['detail'] ); ?></p>
					</div>
					<?php if ( 'unblock_search' === $dfb_a['action'] ) : ?>
						<button type="button" class="dfb-btn dfb-btn-glow dfb-btn-sm" data-op="unblock_search" data-confirm="<?php esc_attr_e( 'Let Google and other search engines list this site?', 'dadsfam-seo' ); ?>"><?php esc_html_e( 'Let search engines in', 'dadsfam-seo' ); ?></button>
					<?php elseif ( ! empty( $dfb_a['post'] ) ) : ?>
						<a class="dfb-btn dfb-btn-ghost dfb-btn-sm" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfb_a['post'] ) ); ?>"><?php esc_html_e( 'Open page', 'dadsfam-seo' ); ?></a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<section class="dfb-card dfb-queue" aria-labelledby="dfb-queue-h">
		<div class="dfb-card-head">
			<h2 id="dfb-queue-h"><?php dfseo_icon( 'wand' ); ?><?php esc_html_e( 'Fixes ready', 'dadsfam-seo' ); ?> <span class="dfb-pill"><?php echo esc_html( number_format_i18n( count( $dfb_queue ) ) ); ?></span></h2>
			<div class="dfb-chips" role="tablist" aria-label="<?php esc_attr_e( 'Show fixes of one kind', 'dadsfam-seo' ); ?>">
				<button type="button" class="dfb-chip is-on" data-filter=""><?php esc_html_e( 'All', 'dadsfam-seo' ); ?></button>
				<?php foreach ( $dfb_types as $dfb_k => $dfb_t ) : ?>
					<?php if ( ! empty( $dfb_snap['counts'][ $dfb_k ] ) ) : ?>
						<button type="button" class="dfb-chip" data-filter="<?php echo esc_attr( $dfb_k ); ?>"><?php dfseo_icon( $dfb_t[1] ); ?><?php echo esc_html( $dfb_t[0] ); ?> <b><?php echo esc_html( number_format_i18n( (int) $dfb_snap['counts'][ $dfb_k ] ) ); ?></b></button>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( ! $dfb_queue ) : ?>
			<div class="dfb-empty">
				<span class="dfb-empty-ico"><?php dfseo_icon( 'check-circle' ); ?></span>
				<strong><?php esc_html_e( 'Nothing waiting.', 'dadsfam-seo' ); ?></strong>
				<p><?php esc_html_e( 'I will keep watching every page you publish or edit.', 'dadsfam-seo' ); ?></p>
			</div>
		<?php else : ?>
			<?php if ( count( $dfb_queue ) > 150 ) : ?>
				<p class="dfb-muted dfb-small">
					<?php
					/* translators: %d: total number of fixes waiting. */
					echo esc_html( sprintf( __( 'Showing the 150 that matter most of %d. "Fix all for me" applies every one.', 'dadsfam-seo' ), count( $dfb_queue ) ) );
					?>
				</p>
			<?php endif; ?>
			<ul class="dfb-list">
				<?php
				foreach ( array_slice( $dfb_queue, 0, 150 ) as $dfb_p ) :
					$dfb_t    = $dfb_types[ $dfb_p['type'] ] ?? array( $dfb_p['type'], 'spark' );
					$dfb_conf = (int) round( 100 * (float) $dfb_p['confidence'] );
					$dfb_pid  = (int) ( $dfb_p['page'] ?? $dfb_p['post'] );
					?>
					<li class="dfb-item" data-id="<?php echo esc_attr( $dfb_p['id'] ); ?>" data-type="<?php echo esc_attr( $dfb_p['type'] ); ?>">
						<span class="dfb-item-ico dfb-t-<?php echo esc_attr( $dfb_p['type'] ); ?>"><?php dfseo_icon( $dfb_t[1] ); ?></span>
						<div class="dfb-item-body">
							<div class="dfb-item-top">
								<span class="dfb-item-type"><?php echo esc_html( $dfb_t[0] ); ?></span>
								<?php if ( $dfb_pid > 0 && 'setting' !== $dfb_p['type'] ) : ?>
									<a class="dfb-item-page" href="<?php echo esc_url( (string) get_edit_post_link( $dfb_pid ) ); ?>"><?php echo esc_html( $dfb_p['label'] ); ?></a>
								<?php else : ?>
									<span class="dfb-item-page"><?php echo esc_html( $dfb_p['label'] ); ?></span>
								<?php endif; ?>
							</div>
							<div class="dfb-item-change">
								<?php if ( '' !== (string) $dfb_p['before'] ) : ?>
									<span class="dfb-before"><?php echo esc_html( $dfb_p['before'] ); ?></span><span class="dfb-arrow" aria-hidden="true">→</span>
								<?php endif; ?>
								<span class="dfb-after"><?php echo esc_html( $dfb_p['after'] ); ?></span>
							</div>
							<p class="dfb-item-why"><?php echo esc_html( $dfb_p['reason'] ); ?></p>
							<?php if ( ! empty( $dfb_p['alternatives'] ) ) : ?>
								<div class="dfb-alts">
									<span><?php esc_html_e( 'Or pick:', 'dadsfam-seo' ); ?></span>
									<?php foreach ( (array) $dfb_p['alternatives'] as $dfb_alt ) : ?>
										<button type="button" class="dfb-alt" data-op="apply" data-value="<?php echo esc_attr( $dfb_alt ); ?>"><?php echo esc_html( $dfb_alt ); ?></button>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
						<div class="dfb-item-side">
							<span class="dfb-sure" title="<?php esc_attr_e( 'How sure the Brain is', 'dadsfam-seo' ); ?>"><span class="dfb-sure-bar"><i style="width: <?php echo esc_attr( $dfb_conf ); ?>%"></i></span><?php echo esc_html( $dfb_conf ); ?>%</span>
							<button type="button" class="dfb-btn dfb-btn-glow dfb-btn-sm" data-op="apply"><?php esc_html_e( 'Apply', 'dadsfam-seo' ); ?></button>
							<button type="button" class="dfb-btn dfb-btn-text dfb-btn-sm" data-op="dismiss"><?php esc_html_e( 'Not this one', 'dadsfam-seo' ); ?></button>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<div class="dfb-grid">
		<section class="dfb-card" aria-labelledby="dfb-learned-h">
			<h2 id="dfb-learned-h"><?php dfseo_icon( 'book' ); ?><?php esc_html_e( 'What I have learned about your site', 'dadsfam-seo' ); ?></h2>
			<?php if ( empty( $dfb_ins['topics'] ) && empty( $dfb_ins['top_pages'] ) ) : ?>
				<p class="dfb-muted"><?php esc_html_e( 'Give me a moment — this fills in once I have read your pages. Tap "Learn now" to speed it up.', 'dadsfam-seo' ); ?></p>
			<?php else : ?>
				<?php if ( ! empty( $dfb_ins['topics'] ) ) : ?>
					<h3><?php esc_html_e( 'Your main topics', 'dadsfam-seo' ); ?></h3>
					<div class="dfb-topics">
						<?php foreach ( (array) $dfb_ins['topics'] as $dfb_topic ) : ?>
							<span class="dfb-topic"><?php echo esc_html( $dfb_topic[0] ); ?> <b><?php echo esc_html( (int) $dfb_topic[1] ); ?></b></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $dfb_ins['top_pages'] ) ) : ?>
					<h3><?php esc_html_e( 'The pages your site treats as most important', 'dadsfam-seo' ); ?></h3>
					<ul class="dfb-ranks">
						<?php foreach ( (array) $dfb_ins['top_pages'] as $dfb_tp ) : ?>
							<li>
								<a href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfb_tp[0] ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfb_tp[0] ) ); ?></a>
								<span class="dfb-rank"><i style="width: <?php echo esc_attr( max( 4, (int) $dfb_tp[1] ) ); ?>%"></i></span>
								<span class="dfb-muted">
									<?php
									/* translators: %d: number of links pointing at the page. */
									echo esc_html( sprintf( _n( '%d link in', '%d links in', (int) $dfb_tp[2], 'dadsfam-seo' ), (int) $dfb_tp[2] ) );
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
			$dfb_any = ! empty( $dfb_ins['orphans'] ) || ! empty( $dfb_ins['cannibal'] ) || ! empty( $dfb_ins['dupe_descs'] );
			if ( ! $dfb_any ) :
				?>
				<p class="dfb-muted"><?php esc_html_e( 'No orphan pages, no pages fighting over a keyword, no repeated descriptions. Lovely.', 'dadsfam-seo' ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $dfb_ins['orphans'] ) ) : ?>
				<h3>
					<?php
					/* translators: %d: number of pages. */
					echo esc_html( sprintf( _n( '%d page nothing links to', '%d pages nothing links to', (int) $dfb_ins['orphan_n'], 'dadsfam-seo' ), (int) $dfb_ins['orphan_n'] ) );
					?>
				</h3>
				<p class="dfb-muted dfb-small"><?php esc_html_e( 'Google finds pages by following links. Add a link to each from the pages suggested — they are your closest matches.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfb_ins['orphans'] as $dfb_o ) : ?>
						<li>
							<a href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfb_o['id'] ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfb_o['id'] ) ); ?></a>
							<?php if ( ! empty( $dfb_o['from'] ) ) : ?>
								<span class="dfb-muted"><?php esc_html_e( 'link it from', 'dadsfam-seo' ); ?></span>
								<?php foreach ( (array) $dfb_o['from'] as $dfb_from ) : ?>
									<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfb_from ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfb_from ) ); ?></a>
								<?php endforeach; ?>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $dfb_ins['cannibal'] ) ) : ?>
				<h3><?php esc_html_e( 'Pages chasing the same keyword', 'dadsfam-seo' ); ?></h3>
				<p class="dfb-muted dfb-small"><?php esc_html_e( 'When two of your pages target one keyword, they compete and both rank lower. Give each its own.', 'dadsfam-seo' ); ?></p>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfb_ins['cannibal'] as $dfb_c ) : ?>
						<li>
							<strong>“<?php echo esc_html( $dfb_c['keyword'] ); ?>”</strong>
							<?php foreach ( (array) $dfb_c['ids'] as $dfb_cid ) : ?>
								<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfb_cid ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfb_cid ) ); ?></a>
							<?php endforeach; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $dfb_ins['dupe_descs'] ) ) : ?>
				<h3><?php esc_html_e( 'The same description on several pages', 'dadsfam-seo' ); ?></h3>
				<ul class="dfb-plain">
					<?php foreach ( (array) $dfb_ins['dupe_descs'] as $dfb_ids ) : ?>
						<li>
							<?php foreach ( (array) $dfb_ids as $dfb_did ) : ?>
								<a class="dfb-tag" href="<?php echo esc_url( (string) get_edit_post_link( (int) $dfb_did ) ); ?>"><?php echo esc_html( get_the_title( (int) $dfb_did ) ); ?></a>
							<?php endforeach; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	</div>

	<section class="dfb-card dfb-xray" aria-labelledby="dfb-xray-h">
		<h2 id="dfb-xray-h"><?php dfseo_icon( 'search' ); ?><?php esc_html_e( 'X-ray one page', 'dadsfam-seo' ); ?></h2>
		<p class="dfb-muted"><?php esc_html_e( 'See what the Brain sees: the keyword it would pick and why, a description from your own words, key takeaways and question headings that AI answer engines love to quote, and the pages it should link to.', 'dadsfam-seo' ); ?></p>
		<div class="dfb-xray-pick">
			<select id="dfb-xray-select" aria-label="<?php esc_attr_e( 'Choose a page', 'dadsfam-seo' ); ?>">
				<option value=""><?php esc_html_e( 'Choose a page…', 'dadsfam-seo' ); ?></option>
				<?php
				$dfb_recent = get_posts(
					array(
						'post_type'      => DFSEO_Brain::post_types(),
						'post_status'    => 'publish',
						'posts_per_page' => 150, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only, to fill one drop-down on an admin screen.
						'orderby'        => 'modified',
						'order'          => 'DESC',
						'fields'         => 'ids',
					)
				);
				foreach ( $dfb_recent as $dfb_rid ) :
					?>
					<option value="<?php echo esc_attr( (int) $dfb_rid ); ?>"><?php echo esc_html( get_the_title( (int) $dfb_rid ) ? get_the_title( (int) $dfb_rid ) : __( '(no title)', 'dadsfam-seo' ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="dfb-xray-out" id="dfb-xray-out" aria-live="polite"></div>
	</section>

	<section class="dfb-card dfb-teach" aria-labelledby="dfb-teach-h">
		<h2 id="dfb-teach-h"><?php dfseo_icon( 'heart' ); ?><?php esc_html_e( 'What you have taught me', 'dadsfam-seo' ); ?></h2>
		<p class="dfb-muted"><?php esc_html_e( 'Every Apply, "Not this one" and Undo teaches me. If you keep undoing one kind of fix, Autopilot stops doing it and asks you instead. Switch any kind off completely here.', 'dadsfam-seo' ); ?></p>
		<div class="dfb-teach-grid">
			<?php foreach ( $dfb_types as $dfb_k => $dfb_t ) : ?>
				<?php
				$dfb_tr = (int) round( 100 * (float) ( $dfb_snap['trust'][ $dfb_k ] ?? 0.5 ) );
				$dfb_on = ! empty( $dfb_snap['settings']['fixes'][ $dfb_k ] );
				?>
				<div class="dfb-teach-item">
					<div class="dfb-teach-top">
						<span class="dfb-item-ico dfb-t-<?php echo esc_attr( $dfb_k ); ?>"><?php dfseo_icon( $dfb_t[1] ); ?></span>
						<strong><?php echo esc_html( $dfb_t[0] ); ?></strong>
						<label class="dfb-switch">
							<input type="checkbox" data-op="fix" data-id="<?php echo esc_attr( $dfb_k ); ?>" <?php checked( $dfb_on ); ?> />
							<span aria-hidden="true"></span>
							<span class="screen-reader-text"><?php echo esc_html( $dfb_t[0] ); ?></span>
						</label>
					</div>
					<div class="dfb-trust"><i style="width: <?php echo esc_attr( $dfb_tr ); ?>%"></i></div>
					<span class="dfb-muted dfb-small">
						<?php
						if ( $dfb_tr >= 60 ) {
							/* translators: %d: percentage. */
							echo esc_html( sprintf( __( '%d%% sure you like me doing this.', 'dadsfam-seo' ), $dfb_tr ) );
						} elseif ( $dfb_tr < 45 ) {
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

	<section class="dfb-card dfb-journal" aria-labelledby="dfb-journal-h">
		<div class="dfb-card-head">
			<h2 id="dfb-journal-h"><?php dfseo_icon( 'clock' ); ?><?php esc_html_e( 'What I have changed', 'dadsfam-seo' ); ?></h2>
			<?php if ( $dfb_journal ) : ?>
				<button type="button" class="dfb-btn dfb-btn-text dfb-btn-sm" data-op="undo_all" data-confirm="<?php esc_attr_e( 'Put back everything the Brain has changed? Anything you have edited since stays as you left it.', 'dadsfam-seo' ); ?>"><?php dfseo_icon( 'refresh' ); ?><?php esc_html_e( 'Undo everything', 'dadsfam-seo' ); ?></button>
			<?php endif; ?>
		</div>
		<?php if ( ! $dfb_journal ) : ?>
			<p class="dfb-muted"><?php esc_html_e( 'Nothing yet. Every change I make will be listed here with the value it replaced, and an Undo button.', 'dadsfam-seo' ); ?></p>
		<?php else : ?>
			<ul class="dfb-list dfb-list-journal">
				<?php
				foreach ( $dfb_journal as $dfb_e ) :
					$dfb_t = $dfb_types[ $dfb_e['type'] ] ?? array( $dfb_e['type'], 'spark' );
					?>
					<li class="dfb-item<?php echo ! empty( $dfb_e['undone'] ) ? ' is-undone' : ''; ?>" data-id="<?php echo esc_attr( $dfb_e['id'] ); ?>">
						<span class="dfb-item-ico dfb-t-<?php echo esc_attr( $dfb_e['type'] ); ?>"><?php dfseo_icon( $dfb_t[1] ); ?></span>
						<div class="dfb-item-body">
							<div class="dfb-item-top">
								<span class="dfb-item-type"><?php echo esc_html( $dfb_t[0] ); ?></span>
								<span class="dfb-item-page"><?php echo esc_html( $dfb_e['label'] ); ?></span>
								<span class="dfb-by dfb-by-<?php echo esc_attr( $dfb_e['by'] ); ?>"><?php echo 'autopilot' === $dfb_e['by'] ? esc_html__( 'Autopilot', 'dadsfam-seo' ) : esc_html__( 'You', 'dadsfam-seo' ); ?></span>
								<span class="dfb-muted dfb-small">
									<?php
									/* translators: %s: time since, e.g. "5 mins". */
									echo esc_html( sprintf( __( '%s ago', 'dadsfam-seo' ), human_time_diff( (int) $dfb_e['time'] ) ) );
									?>
								</span>
								<?php if ( (int) $dfb_e['delta'] > 0 ) : ?>
									<span class="dfb-delta">+<?php echo esc_html( (int) $dfb_e['delta'] ); ?></span>
								<?php endif; ?>
							</div>
							<div class="dfb-item-change">
								<span class="dfb-before"><?php echo '' === (string) $dfb_e['before'] ? esc_html__( '(empty)', 'dadsfam-seo' ) : esc_html( $dfb_e['before'] ); ?></span><span class="dfb-arrow" aria-hidden="true">→</span><span class="dfb-after"><?php echo esc_html( $dfb_e['after'] ); ?></span>
							</div>
						</div>
						<div class="dfb-item-side">
							<?php if ( empty( $dfb_e['undone'] ) ) : ?>
								<button type="button" class="dfb-btn dfb-btn-ghost dfb-btn-sm" data-op="undo"><?php esc_html_e( 'Undo', 'dadsfam-seo' ); ?></button>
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
		<?php esc_html_e( 'The Brain runs entirely on your own server and learns only from your own site. Nothing is sent anywhere, and nothing here needs PRO.', 'dadsfam-seo' ); ?>
		<button type="button" class="dfb-btn dfb-btn-text dfb-btn-sm" data-op="relearn" data-confirm="<?php esc_attr_e( 'Forget what the Brain has learned about your pages and read them all again? Your settings, its changes and what you taught it stay.', 'dadsfam-seo' ); ?>"><?php esc_html_e( 'Start learning afresh', 'dadsfam-seo' ); ?></button>
	</p>
	<div class="dfb-toast" role="status" aria-live="polite" hidden></div>
</div>
