<?php
/**
 * Admin view: Health Check.
 *
 * One button. Plain English. Fix buttons only where a fix is safe and certain.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Permission denied.', 'dadsfam-seo' ) );

$dfseo_page = 'health';
require DFSEO_PATH . 'admin/views/partials/header.php';
?>

<div class="dfseo-wrap dfseo-health-wrap">

	<div class="dfseo-settings-section">
		<h2>🩺 <?php esc_html_e( 'Health Check', 'dadsfam-seo' ); ?></h2>
		<p class="dfseo-hint">
			💡 <?php esc_html_e( 'This does not just read your settings. It loads your real pages the way Google does and reads the HTML that comes back — so it catches things a settings screen cannot, like a caching plugin serving an old copy, or a setting that looks saved but never reaches your pages.', 'dadsfam-seo' ); ?>
		</p>

		<div class="dfseo-health-launch">
			<button type="button" class="dfseo-btn dfseo-health-run" id="dfseo-health-run">
				<span class="dashicons dashicons-search"></span>
				<?php esc_html_e( 'Check my site', 'dadsfam-seo' ); ?>
			</button>
			<span class="dfseo-health-last" id="dfseo-health-last" hidden></span>
			<span class="dfseo-health-launch-note"><?php esc_html_e( 'Takes a few seconds. Nothing is changed until you tell it to.', 'dadsfam-seo' ); ?></span>
		</div>
	</div>

	<div id="dfseo-health-results" class="dfseo-health-results" hidden>

		<div class="dfseo-settings-section dfseo-health-summary">
			<div class="dfseo-health-scorewrap">
				<div class="dfseo-health-score" id="dfseo-health-score"><span>—</span></div>
				<div class="dfseo-health-scoremeta">
					<strong id="dfseo-health-verdict"></strong>
					<span id="dfseo-health-counts"></span>
				</div>
			</div>
			<div class="dfseo-health-actions">
				<button type="button" class="dfseo-btn dfseo-health-fixall" id="dfseo-health-fixall" hidden>
					⚡ <?php esc_html_e( 'Fix everything you safely can', 'dadsfam-seo' ); ?>
				</button>
				<p class="dfseo-hint dfseo-health-fixall-note" id="dfseo-health-fixall-note" hidden>
					<?php esc_html_e( 'Anything that needs a decision from you — your keywords, your wording, your address — is left alone deliberately. Guessing those would do more harm than leaving them.', 'dadsfam-seo' ); ?>
				</p>
			</div>
		</div>

		<div id="dfseo-health-groups"></div>
	</div>
</div>


