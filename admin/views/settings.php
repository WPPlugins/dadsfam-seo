<?php
/**
 * Admin view: Settings (tabbed)
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Permission denied.', 'dadsfam-seo' ) );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab routing, changes nothing.
$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';

// Each tab: label + the view file that renders it. DadsFam SEO Pro filters
// this to register its own tabs (AI Tools, Local SEO, Import) served from
// the Pro plugin directory — one dashboard, two plugins.
$tabs = [
	'general'  => [ 'label' => __( 'General', 'dadsfam-seo' ),                'view' => DFSEO_PATH . 'admin/views/settings-general.php' ],
	'social'   => [ 'label' => __( 'Social', 'dadsfam-seo' ),                 'view' => DFSEO_PATH . 'admin/views/settings-social.php' ],
	'sitemap'  => [ 'label' => __( 'Sitemap', 'dadsfam-seo' ),                'view' => DFSEO_PATH . 'admin/views/settings-sitemap.php' ],
	'schema'   => [ 'label' => __( 'Schema', 'dadsfam-seo' ),                 'view' => DFSEO_PATH . 'admin/views/settings-schema.php' ],
	'advanced' => [ 'label' => __( 'Advanced', 'dadsfam-seo' ),               'view' => DFSEO_PATH . 'admin/views/settings-advanced.php' ],
	'geo'      => [ 'label' => '🤖 ' . __( 'AI / GEO', 'dadsfam-seo' ),        'view' => DFSEO_PATH . 'admin/views/settings-geo.php' ],
	'indexing' => [ 'label' => '📡 ' . __( 'Instant Indexing', 'dadsfam-seo' ), 'view' => DFSEO_PATH . 'admin/views/settings-indexing.php' ],
];

// Pro not installed → locked teaser tabs advertising the Pro add-on.
if ( ! dfseo_pro_active() ) {
	$tabs['ai']     = [ 'label' => __( 'AI Tools 🔒', 'dadsfam-seo' ),  'view' => DFSEO_PATH . 'admin/views/settings-pro-teaser.php', 'feature' => __( 'AI Tools', 'dadsfam-seo' ) ];
	$tabs['local']  = [ 'label' => __( 'Local SEO 🔒', 'dadsfam-seo' ), 'view' => DFSEO_PATH . 'admin/views/settings-pro-teaser.php', 'feature' => __( 'Local SEO', 'dadsfam-seo' ) ];
	$tabs['import'] = [ 'label' => __( 'Import 🔒', 'dadsfam-seo' ),    'view' => DFSEO_PATH . 'admin/views/settings-pro-teaser.php', 'feature' => __( 'Data Import', 'dadsfam-seo' ) ];
}

/**
 * Extension point — DadsFam SEO Pro registers its settings tabs here.
 *
 * @param array $tabs slug => [ 'label' => …, 'view' => absolute path ].
 */
$tabs    = (array) apply_filters( 'dfseo_settings_tabs', $tabs );
$premium = dfseo_is_premium();
$saved   = false;

// What each tab is about, so the search box can say "try the Schema tab" when
// nothing on the current tab matches. Plain words, the way someone types them.
$tab_words = [
	'general'  => 'title separator template homepage description og image default verification google bing yandex pinterest search console site name',
	'social'   => 'facebook twitter x instagram linkedin youtube tiktok pinterest threads whatsapp mastodon github telegram open graph opengraph cards share preview app id',
	'sitemap'  => 'sitemap xml post types taxonomies categories tags exclude ping search engines',
	'schema'   => 'schema structured data organisation organization logo knowledge graph search box rich results json-ld',
	'advanced' => 'noindex archives author tags paged breadcrumbs robots.txt 404 redirect attachments hreflang languages slug change',
	'geo'      => 'ai geo llms.txt chatgpt claude gemini perplexity crawlers block bots speakable answer engines citations',
	'indexing' => 'indexnow instant indexing bing yandex key submit publish',
];
$tab_words = (array) apply_filters( 'dfseo_settings_tab_words', $tab_words );

// Handle save
if ( isset( $_POST['dfseo_save'] ) && isset( $_POST["dfseo_settings_nonce_{$tab}"] ) ) {
	if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST["dfseo_settings_nonce_{$tab}"] ) ), "dfseo_save_{$tab}" ) ) {
		if ( current_user_can( 'manage_options' ) ) {
			DFSEO_Settings::handle_save( "dfseo_{$tab}" );
			$saved = true;
		}
	}
}
?>
<?php $dfseo_page = 'settings'; include DFSEO_PATH . 'admin/views/partials/header.php'; ?>
<div class="wrap dfseo-wrap dfseo-wrap--with-header">

	<?php if ( $saved ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'dadsfam-seo' ); ?></p></div>
	<?php endif; ?>
	<?php settings_errors( 'dfseo_settings' ); ?>

	<div class="dfseo-settings-search">
		<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 2a8 8 0 105.3 14l5.4 5.4 1.4-1.4-5.4-5.4A8 8 0 0010 2zm0 2a6 6 0 110 12 6 6 0 010-12z"/></svg>
		<input type="search" id="dfseo-settings-search" placeholder="<?php esc_attr_e( 'Find a setting… e.g. sitemap, noindex, Facebook', 'dadsfam-seo' ); ?>" autocomplete="off"
			data-tabs="<?php echo esc_attr( wp_json_encode( array_map( static function ( $t, $def ) use ( $tab_words ) {
				return [
					'slug'  => $t,
					'label' => wp_strip_all_tags( is_array( $def ) ? (string) $def['label'] : (string) $def ),
					'url'   => add_query_arg( [ 'page' => 'dfseo-settings', 'tab' => $t ], admin_url( 'admin.php' ) ),
					'words' => strtolower( ( $tab_words[ $t ] ?? '' ) . ' ' . wp_strip_all_tags( is_array( $def ) ? (string) $def['label'] : (string) $def ) ),
				];
			}, array_keys( $tabs ), $tabs ) ) ); ?>" />
	</div>
	<div class="dfseo-settings-search-empty" id="dfseo-settings-search-empty" hidden></div>

	<nav class="dfseo-settings-tabs">
		<?php foreach ( $tabs as $t => $tab_def ) : ?>
			<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'dfseo-settings', 'tab' => $t ], admin_url( 'admin.php' ) ) ); ?>"
			   class="dfseo-settings-tab <?php echo $t === $tab ? 'active' : ''; ?>">
				<?php echo esc_html( is_array( $tab_def ) ? $tab_def['label'] : $tab_def ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<form method="post" class="dfseo-settings-form" action="">
		<?php wp_nonce_field( "dfseo_save_{$tab}", "dfseo_settings_nonce_{$tab}" ); ?>

		<?php
		$tab_def   = $tabs[ $tab ] ?? null;
		$view_file = is_array( $tab_def ) ? ( $tab_def['view'] ?? '' ) : DFSEO_PATH . "admin/views/settings-{$tab}.php";
		$feature   = is_array( $tab_def ) ? ( $tab_def['feature'] ?? '' ) : '';
		if ( $view_file && file_exists( $view_file ) ) {
			include $view_file;
		}
		?>

		<div class="dfseo-settings-footer" id="dfseo-settings-footer">
			<span class="dfseo-settings-footer__msg" id="dfseo-settings-footer-msg"><?php esc_html_e( 'Changes on this tab are only applied when you save.', 'dadsfam-seo' ); ?></span>
			<button type="submit" name="dfseo_save" value="1" class="dfseo-btn dfseo-btn-primary dfseo-btn-lg">
				<?php esc_html_e( 'Save Settings', 'dadsfam-seo' ); ?>
			</button>
		</div>
	</form>
</div>
