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
		'label' => __( 'Dashboard', 'dadsfam-seo' ),
		'page'  => 'dfseo-dashboard',
		'pro'   => false,
		'icon'  => 'home',
	),
	'settings'  => array(
		'label' => __( 'Settings', 'dadsfam-seo' ),
		'page'  => 'dfseo-settings',
		'pro'   => false,
		'icon'  => 'cog',
	),
	'health'    => array(
		'label' => __( 'Health Check', 'dadsfam-seo' ),
		'page'  => 'dfseo-health',
		'pro'   => false,
		'icon'  => 'pulse',
	),
	'brain'     => array(
		'label' => __( 'SEO Brain', 'dadsfam-seo' ),
		'page'  => 'dfseo-brain',
		'pro'   => false,
		'icon'  => 'bot',
	),
	'redirects' => array(
		'label' => __( 'Redirects', 'dadsfam-seo' ),
		'page'  => 'dfseo-redirects',
		'pro'   => true,
		'icon'  => 'shuffle',
	),
	'analytics' => array(
		'label' => __( 'Analytics', 'dadsfam-seo' ),
		'page'  => 'dfseo-analytics',
		'pro'   => true,
		'icon'  => 'chart',
	),
	'bulk-edit' => array(
		'label' => __( 'Bulk Editor', 'dadsfam-seo' ),
		'page'  => 'dfseo-bulk-edit',
		'pro'   => true,
		'icon'  => 'table',
	),
	'changelog' => array(
		'label' => __( 'What\'s new', 'dadsfam-seo' ),
		'page'  => 'dfseo-changelog',
		'pro'   => false,
		'icon'  => 'spark',
	),
	'support'   => array(
		'label' => __( 'Support', 'dadsfam-seo' ),
		'page'  => 'dfseo-support',
		'pro'   => false,
		'icon'  => 'lifebuoy',
	),
);

/**
 * Extension point — DadsFam SEO Pro inserts its License tab here.
 *
 * @param array $_h_nav     slug => [ 'label', 'page', 'pro', 'icon' ].
 * @param bool  $_h_premium Whether premium is unlocked.
 */
$_h_nav = (array) apply_filters( 'dfseo_header_nav', $_h_nav, $_h_premium );

// Support always comes last, after anything PRO adds.
if ( isset( $_h_nav['support'] ) ) {
	$_h_support = $_h_nav['support'];
	unset( $_h_nav['support'] );
	$_h_nav['support'] = $_h_support;
	unset( $_h_support );
}

$_h_page_label = isset( $_h_nav[ $_h_page ]['label'] ) ? wp_strip_all_tags( (string) $_h_nav[ $_h_page ]['label'] ) : ucwords( str_replace( '-', ' ', $_h_page ) );
?>
<div class="dfseo-header">
	<div class="dfseo-header-top">
		<div class="dfseo-header-identity">
			<span class="dfseo-header-icon"><?php dfseo_icon( 'search' ); ?></span>
			<div>
				<span class="dfseo-header-title">DadsFam SEO</span>
				<span class="dfseo-header-sep">/</span>
				<span class="dfseo-header-page-label"><?php echo esc_html( $_h_page_label ); ?></span>
				<div class="dfseo-header-url"><?php echo esc_html( $_h_host ); ?></div>
			</div>
		</div>
		<div class="dfseo-header-badges">
			<button type="button" class="dfseo-theme-toggle" id="dfseo-theme-toggle" title="<?php esc_attr_e( 'Switch theme (auto / light / dark)', 'dadsfam-seo' ); ?>" aria-label="<?php esc_attr_e( 'Switch colour theme', 'dadsfam-seo' ); ?>">
				<span class="dfseo-theme-ico dfseo-theme-ico-auto"><?php dfseo_icon( 'contrast' ); ?></span>
				<span class="dfseo-theme-ico dfseo-theme-ico-light"><?php dfseo_icon( 'sun' ); ?></span>
				<span class="dfseo-theme-ico dfseo-theme-ico-dark"><?php dfseo_icon( 'moon' ); ?></span>
			</button>
			<?php if ( $_h_premium ) : ?>
				<span class="dfseo-chip dfseo-chip-pro"><?php dfseo_icon( 'star' ); ?><?php esc_html_e( 'PRO', 'dadsfam-seo' ); ?></span>
			<?php else : ?>
				<a href="<?php echo esc_url( dfseo_upgrade_url() ); ?>" class="dfseo-chip dfseo-chip-free"<?php echo dfseo_pro_active() ? '' : ' target="_blank" rel="noopener"'; ?>>
					<?php esc_html_e( 'Free: get PRO', 'dadsfam-seo' ); ?>
					<?php
					if ( ! dfseo_pro_active() ) {
						dfseo_icon( 'external' );
					}
					?>
				</a>
			<?php endif; ?>
			<span class="dfseo-chip dfseo-chip-version">v<?php echo esc_html( DFSEO_VERSION ); ?></span>
		</div>
	</div>

	<nav class="dfseo-header-nav" aria-label="<?php esc_attr_e( 'DadsFam SEO', 'dadsfam-seo' ); ?>">
		<?php
		foreach ( $_h_nav as $_h_slug => $_h_item ) :
			$_h_tab_active  = ( $_h_page === $_h_slug );
			$_h_tab_locked  = ( ! empty( $_h_item['pro'] ) && ! $_h_premium );
			$_h_tab_href    = add_query_arg( 'page', $_h_item['page'], $_h_admin_url );
			$_h_tab_classes = 'dfseo-header-tab'
				. ( $_h_tab_active ? ' active' : '' )
				. ( $_h_tab_locked ? ' locked' : '' );
			?>
			<a href="<?php echo esc_url( $_h_tab_href ); ?>" class="<?php echo esc_attr( $_h_tab_classes ); ?>"<?php echo $_h_tab_active ? ' aria-current="page"' : ''; ?>>
				<?php
				if ( ! empty( $_h_item['icon'] ) ) {
					dfseo_icon( (string) $_h_item['icon'] );
				}
				echo esc_html( (string) $_h_item['label'] );
				if ( $_h_tab_locked ) {
					echo '<span class="dfseo-tab-lock">';
					dfseo_icon( 'lock' );
					echo '</span>';
				}
				?>
			</a>
		<?php endforeach; ?>
	</nav>
</div>
<?php
// Clean up — unset all internal header variables so they can't leak into the calling page.
unset(
	$_h_raw_page,
	$_h_page,
	$_h_premium,
	$_h_admin_url,
	$_h_host,
	$_h_nav,
	$_h_page_label,
	$_h_slug,
	$_h_item,
	$_h_tab_active,
	$_h_tab_locked,
	$_h_tab_href,
	$_h_tab_classes
);
