<?php
// Premium overlay partial
if ( ! defined( 'ABSPATH' ) ) exit;
$feature = $feature ?? 'this feature';
?>
<div class="wrap dfseo-wrap dfseo-wrap--with-header">
	<div class="dfseo-premium-overlay">
		<div class="dfseo-premium-overlay-inner">
			<div class="dfseo-premium-icon">🔒</div>
			<h2><?php printf( /* translators: %s: name of the Pro feature. */ esc_html__( '%s — Pro Feature', 'dadsfam-seo' ), esc_html( $feature ) ); ?></h2>
			<p><?php echo dfseo_pro_active()
				? esc_html__( 'Activate your DadsFam SEO Pro licence to unlock this feature and more.', 'dadsfam-seo' )
				: esc_html__( 'Install the DadsFam SEO Pro add-on to unlock this feature and more.', 'dadsfam-seo' ); ?></p>
			<a href="<?php echo esc_url( dfseo_upgrade_url() ); ?>" class="dfseo-btn dfseo-btn-primary dfseo-btn-lg"<?php echo dfseo_pro_active() ? '' : ' target="_blank" rel="noopener"'; ?>>
				⭐ <?php echo dfseo_pro_active() ? esc_html__( 'Activate Licence', 'dadsfam-seo' ) : esc_html__( 'Get DadsFam SEO Pro', 'dadsfam-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( DFSEO_STORE_URL ); ?>" class="dfseo-btn dfseo-btn-ghost" target="_blank">
				<?php esc_html_e( 'Learn More →', 'dadsfam-seo' ); ?>
			</a>
		</div>
	</div>
</div>
