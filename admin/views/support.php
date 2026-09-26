<?php
/**
 * Support (2.11.0): the ways to get help, the one line to paste into a
 * message, and the other DadsFam plugins.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'Permission denied.', 'dadsfam-seo' ) );
}

$dfseo_theme = wp_get_theme();
$dfseo_env   = array(
	'DadsFam SEO ' . DFSEO_VERSION,
	defined( 'DFSEO_PRO_VERSION' ) ? 'PRO ' . DFSEO_PRO_VERSION . ( dfseo_is_premium() ? ' (licence active)' : ' (no licence)' ) : 'PRO not installed',
	'WordPress ' . get_bloginfo( 'version' ),
	'PHP ' . PHP_VERSION,
	'theme ' . $dfseo_theme->get( 'Name' ) . ' ' . $dfseo_theme->get( 'Version' ),
	'site ' . (string) wp_parse_url( home_url(), PHP_URL_HOST ),
);
$dfseo_env_line = implode( '; ', $dfseo_env );

$dfseo_routes = array(
	array( 'chat', __( 'Ask on the WordPress.org forum', 'dadsfam-seo' ), __( 'Free support for everyone, answered by the person who wrote the plugin.', 'dadsfam-seo' ), 'https://wordpress.org/support/plugin/dadsfam-seo/' ),
	array( 'mail', __( 'Email DadsFam', 'dadsfam-seo' ), __( 'support@dadsfam.co.za. PRO customers get a reply first.', 'dadsfam-seo' ), 'mailto:support@dadsfam.co.za' ),
	array( 'users', __( 'The DadsFam community forum', 'dadsfam-seo' ), __( 'Questions, ideas and how other site owners set things up.', 'dadsfam-seo' ), 'https://forum.dadsfam.co.za/' ),
);
$dfseo_more = array(
	array( 'box', __( 'DadsFam Backups', 'dadsfam-seo' ), __( 'Automatic backups, kept safe off your server.', 'dadsfam-seo' ), 'https://wordpress.org/plugins/dadsfam-backups/' ),
	array( 'mail', __( 'DadsFam SMTP', 'dadsfam-seo' ), __( 'Makes sure your site\'s emails actually arrive.', 'dadsfam-seo' ), 'https://wordpress.org/plugins/dadsfam-email-smtp/' ),
	array( 'star', __( 'Every DadsFam plugin', 'dadsfam-seo' ), __( 'Cache, Login Security, Invoice Manager and more, all free on WordPress.org.', 'dadsfam-seo' ), 'https://profiles.wordpress.org/dadsfam/' ),
	array( 'key', __( 'PRO add-ons', 'dadsfam-seo' ), __( 'A once-off licence per plugin, no subscriptions.', 'dadsfam-seo' ), 'https://plugins.dadsfam.co.za/' ),
);

$dfseo_page = 'support';
require DFSEO_PATH . 'admin/views/partials/header.php';
?>
<div class="wrap dfseo-wrap dfseo-wrap--with-header">
	<h1 class="screen-reader-text"><?php esc_html_e( 'DadsFam SEO support', 'dadsfam-seo' ); ?></h1>
	<div class="dfseo-support-grid">
		<div class="dfseo-dash-col">
			<section class="dfseo-ui-card">
				<h2 class="dfseo-ui-title"><?php dfseo_icon( 'lifebuoy' ); ?><?php esc_html_e( 'Get help', 'dadsfam-seo' ); ?></h2>
				<div class="dfseo-routes">
					<?php foreach ( $dfseo_routes as $dfseo_route ) : ?>
						<a class="dfseo-route" href="<?php echo esc_url( $dfseo_route[3] ); ?>"<?php echo 0 === strpos( $dfseo_route[3], 'http' ) ? ' target="_blank" rel="noopener"' : ''; ?>>
							<?php dfseo_icon( $dfseo_route[0] ); ?>
							<span><strong><?php echo esc_html( $dfseo_route[1] ); ?></strong><span class="dfseo-route-note"><?php echo esc_html( $dfseo_route[2] ); ?></span></span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>

			<section class="dfseo-ui-card">
				<h2 class="dfseo-ui-title"><?php dfseo_icon( 'note' ); ?><?php esc_html_e( 'Paste this into your message', 'dadsfam-seo' ); ?></h2>
				<p class="dfseo-ui-note dfseo-ui-lead"><?php esc_html_e( 'It tells us your versions and setup in one go, so we can help without a back-and-forth. It contains nothing private.', 'dadsfam-seo' ); ?></p>
				<div class="dfseo-envline"><?php dfseo_icon( 'info' ); ?><code id="dfseo-envline"><?php echo esc_html( $dfseo_env_line ); ?></code></div>
				<p class="dfseo-ui-foot">
					<button type="button" class="dfseo-ui-btn dfseo-btn-sm" data-dfseo-copy="dfseo-envline" data-dfseo-copied="<?php esc_attr_e( 'Copied', 'dadsfam-seo' ); ?>"><?php dfseo_icon( 'list' ); ?><span><?php esc_html_e( 'Copy', 'dadsfam-seo' ); ?></span></button>
				</p>
			</section>

			<section class="dfseo-ui-card">
				<h2 class="dfseo-ui-title"><?php dfseo_icon( 'bulb' ); ?><?php esc_html_e( 'Before you write', 'dadsfam-seo' ); ?></h2>
				<ul class="dfseo-steps">
					<li class="is-todo"><span class="dfseo-step-ico"><?php dfseo_icon( 'pulse' ); ?></span><span><strong><?php esc_html_e( 'Run a health check', 'dadsfam-seo' ); ?></strong><span class="dfseo-step-detail"><?php esc_html_e( 'It reads your real pages and often names the problem and the fix.', 'dadsfam-seo' ); ?></span></span><a class="dfseo-ui-btn dfseo-btn-sm" href="<?php echo esc_url( admin_url( 'admin.php?page=dfseo-health' ) ); ?>"><?php esc_html_e( 'Open', 'dadsfam-seo' ); ?></a></li>
					<li class="is-todo"><span class="dfseo-step-ico"><?php dfseo_icon( 'refresh' ); ?></span><span><strong><?php esc_html_e( 'Clear your cache', 'dadsfam-seo' ); ?></strong><span class="dfseo-step-detail"><?php esc_html_e( 'A caching plugin can keep showing old titles and descriptions after you change them.', 'dadsfam-seo' ); ?></span></span><span></span></li>
					<li class="is-todo"><span class="dfseo-step-ico"><?php dfseo_icon( 'eye' ); ?></span><span><strong><?php esc_html_e( 'Say what you expected to see', 'dadsfam-seo' ); ?></strong><span class="dfseo-step-detail"><?php esc_html_e( 'And what you saw instead, with the page address. A screenshot helps.', 'dadsfam-seo' ); ?></span></span><span></span></li>
				</ul>
			</section>
		</div>

		<div class="dfseo-dash-col">
			<section class="dfseo-ui-card">
				<h2 class="dfseo-ui-title"><?php dfseo_icon( 'heart' ); ?><?php esc_html_e( 'More from DadsFam', 'dadsfam-seo' ); ?></h2>
				<p class="dfseo-ui-note dfseo-ui-lead"><?php esc_html_e( 'Made in Cape Town by a dad who builds websites. Every plugin works fully for free.', 'dadsfam-seo' ); ?></p>
				<div class="dfseo-more">
					<?php foreach ( $dfseo_more as $dfseo_m ) : ?>
						<a href="<?php echo esc_url( $dfseo_m[3] ); ?>" target="_blank" rel="noopener">
							<span class="dfseo-more-ico"><?php dfseo_icon( $dfseo_m[0] ); ?></span>
							<span><strong><?php echo esc_html( $dfseo_m[1] ); ?></strong><span class="dfseo-more-note"><?php echo esc_html( $dfseo_m[2] ); ?></span></span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		</div>
	</div>
</div>
