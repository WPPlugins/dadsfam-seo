<?php
/**
 * Plugin header partial — shared across all DadsFam SEO admin pages.
 *
 * ALL internal variables are prefixed $_h_ to avoid colliding with
 * variables already set by the calling page (e.g. $key, $is_active).
 *
 * Usage: set $dfseo_page = 'dashboard' then include this file.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Read-only admin routing: which of our own tabs to mark active. No state is
// changed, so a nonce would have nothing to protect.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab routing, changes nothing.
$_h_raw_page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'dashboard';
$_h_page      = isset( $dfseo_page ) ? $dfseo_page : sanitize_key( str_replace( 'dfseo-', '', $_h_raw_page ) );
$_h_premium   = dfseo_is_premium();
$_h_admin_url = admin_url( 'admin.php' );
$_h_host      = (string) wp_parse_url( home_url(), PHP_URL_HOST );

$_h_nav = array(
	'dashboard' => array(
		'label' => '🏠 Dashboard',
		'page'  => 'dfseo-dashboard',
		'pro'   => false,
	),
	'settings'  => array(
		'label' => '⚙️ Settings',
		'page'  => 'dfseo-settings',
		'pro'   => false,
	),
	'health'    => array(
		'label' => '🩺 Health Check',
		'page'  => 'dfseo-health',
		'pro'   => false,
	),
	'redirects' => array(
		'label' => '🔀 Redirects',
		'page'  => 'dfseo-redirects',
		'pro'   => true,
	),
	'analytics' => array(
		'label' => '📈 Analytics',
		'page'  => 'dfseo-analytics',
		'pro'   => true,
	),
	'bulk-edit' => array(
		'label' => '✏️ Bulk Editor',
		'page'  => 'dfseo-bulk-edit',
		'pro'   => true,
	),
	'changelog' => array(
		'label' => '📋 Changelog',
		'page'  => 'dfseo-changelog',
		'pro'   => false,
	),
);

/**
 * Extension point — DadsFam SEO Pro inserts its License tab here.
 *
 * @param array $_h_nav     slug => [ 'label', 'page', 'pro' ].
 * @param bool  $_h_premium Whether premium is unlocked.
 */
$_h_nav = (array) apply_filters( 'dfseo_header_nav', $_h_nav, $_h_premium );
?>
<div class="dfseo-header">
	<div class="dfseo-header-top">
		<div class="dfseo-header-identity">
			<span class="dfseo-header-icon">🏆</span>
			<div>
				<span class="dfseo-header-title">DadsFam SEO</span>
				<span class="dfseo-header-sep">/</span>
				<span class="dfseo-header-page-label">
					<?php echo esc_html( ucwords( str_replace( '-', ' ', $_h_page ) ) ); ?>
				</span>
				<div class="dfseo-header-url"><?php echo esc_html( $_h_host ); ?></div>
			</div>
		</div>
		<div class="dfseo-header-badges">
			<button type="button" class="dfseo-theme-toggle" id="dfseo-theme-toggle" title="<?php esc_attr_e( 'Switch theme (auto / light / dark)', 'dadsfam-seo' ); ?>" aria-label="<?php esc_attr_e( 'Switch colour theme', 'dadsfam-seo' ); ?>">
				<span class="dfseo-theme-ico dfseo-theme-ico-auto">🌗</span>
				<span class="dfseo-theme-ico dfseo-theme-ico-light">☀️</span>
				<span class="dfseo-theme-ico dfseo-theme-ico-dark">🌙</span>
			</button>
			<?php if ( $_h_premium ) : ?>
				<span class="dfseo-chip dfseo-chip-pro">⭐ PRO</span>
			<?php else : ?>
				<a href="<?php echo esc_url( dfseo_upgrade_url() ); ?>" class="dfseo-chip dfseo-chip-free"<?php echo dfseo_pro_active() ? '' : ' target="_blank" rel="noopener"'; ?>>
					Free — Upgrade ↗
				</a>
			<?php endif; ?>
			<span class="dfseo-chip dfseo-chip-version">v<?php echo esc_html( DFSEO_VERSION ); ?></span>
		</div>
	</div>

	<nav class="dfseo-header-nav" role="navigation">
		<?php
		foreach ( $_h_nav as $_h_slug => $_h_item ) :
			$_h_tab_active  = ( $_h_page === $_h_slug );
			$_h_tab_locked  = ( $_h_item['pro'] && ! $_h_premium );
			$_h_tab_href    = esc_url( add_query_arg( 'page', $_h_item['page'], $_h_admin_url ) );
			$_h_tab_classes = 'dfseo-header-tab'
				. ( $_h_tab_active ? ' active' : '' )
				. ( $_h_tab_locked ? ' locked' : '' );
			?>
			<a href="<?php echo esc_url( $_h_tab_href ); ?>" class="<?php echo esc_attr( $_h_tab_classes ); ?>">
				<?php echo esc_html( $_h_item['label'] ); ?>
				<?php
				if ( $_h_tab_locked ) :
					?>
					<span class="dfseo-tab-lock">🔒</span><?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>
</div>
<?php
// Clean up — unset all internal header variables so they can't leak into the calling page
unset(
	$_h_page,
	$_h_premium,
	$_h_admin_url,
	$_h_host,
	$_h_nav,
	$_h_slug,
	$_h_item,
	$_h_tab_active,
	$_h_tab_locked,
	$_h_tab_href,
	$_h_tab_classes
);
