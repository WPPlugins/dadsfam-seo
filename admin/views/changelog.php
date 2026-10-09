<?php
/**
 * Admin view: Changelog
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Permission denied.', 'dadsfam-seo' ) );
?>
<?php $dfseo_page = 'changelog'; include DFSEO_PATH . 'admin/views/partials/header.php'; ?>
<div class="wrap dfseo-wrap dfseo-wrap--with-header">

	<div class="dfseo-cl-hero">
		<div class="dfseo-cl-hero-left">
			<div class="dfseo-cl-hero-icon">📋</div>
			<div>
				<h2><?php esc_html_e( "What's New in DadsFam SEO", 'dadsfam-seo' ); ?></h2>
				<p><?php esc_html_e( 'Every improvement, fix, and new feature — newest first.', 'dadsfam-seo' ); ?></p>
			</div>
		</div>
		<div class="dfseo-cl-hero-right">
			<span class="dfseo-cl-hero-version">v<?php echo esc_html( DFSEO_VERSION ); ?></span>
			<span class="dfseo-cl-hero-label"><?php esc_html_e( 'Currently installed', 'dadsfam-seo' ); ?></span>
		</div>
	</div>

	<div class="dfseo-box">
		<div class="dfseo-changelog-body">
			<?php include DFSEO_PATH . 'admin/views/changelog-content.php'; ?>
		</div>
	</div>

	<div class="dfseo-box dfseo-support-card">
		<div class="dfseo-support-icon">💬</div>
		<div class="dfseo-support-body">
			<strong><?php esc_html_e( 'Spotted a bug or have an idea?', 'dadsfam-seo' ); ?></strong>
			<p><?php printf( /* translators: %s: support email address, as a link. */ esc_html__( 'We read every message — free and Pro users alike. Email %s', 'dadsfam-seo' ), '<a href="mailto:support@dadsfam.co.za"><strong>support@dadsfam.co.za</strong></a>' ); ?></p>
		</div>
	</div>
</div>

