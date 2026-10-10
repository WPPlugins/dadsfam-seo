<?php
/**
 * Setup Wizard view — 5 steps, fully self-contained, no WP admin chrome needed.
 * @package DadsFam_SEO
 */
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) wp_die();

$org_name  = get_option( 'dfseo_schema_org_name',  get_bloginfo( 'name' ) );
$org_type  = get_option( 'dfseo_schema_org_type',  'Organization' );
$home_desc = get_option( 'dfseo_home_description', get_bloginfo( 'description' ) );
$sitemap   = home_url( '/sitemap.xml' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php esc_html_e( 'DadsFam SEO — Setup Wizard', 'dadsfam-seo' ); ?></title>
<?php
// The front-end head on an admin screen: WordPress 6.4+ already prints its
// emoji and admin bar styles the new way, so the old printers (which log a
// deprecation notice) are taken off (2.17.1).
if ( function_exists( 'wp_enqueue_emoji_styles' ) ) {
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
}
if ( function_exists( 'wp_enqueue_admin_bar_header_styles' ) ) {
	remove_action( 'wp_head', 'wp_admin_bar_header' );
}
wp_head();
?>
</head>
<body class="wp-admin">
<div class="wz-body">
<div class="wz-card">

	<!-- Header -->
	<div class="wz-header">
		<div class="wz-header-top">
			<div class="wz-logo">
				<span class="wz-logo-icon">🏆</span>
				<span class="wz-logo-text">DadsFam SEO</span>
			</div>
			<button class="wz-skip" id="wz-skip"><?php esc_html_e( 'Skip setup →', 'dadsfam-seo' ); ?></button>
		</div>
		<div class="wz-progress" id="wz-progress">
			<div class="wz-progress-step active" data-step="1"></div>
			<div class="wz-progress-step" data-step="2"></div>
			<div class="wz-progress-step" data-step="3"></div>
			<div class="wz-progress-step" data-step="4"></div>
			<div class="wz-progress-step" data-step="5"></div>
		</div>
	</div>

	<!-- Steps -->
	<div class="wz-body-inner">

		<!-- Step 1: Welcome -->
		<div class="wz-step active" id="wz-step-1">
			<div class="wz-step-label"><?php esc_html_e( 'Step 1 of 5', 'dadsfam-seo' ); ?></div>
			<h2 class="wz-step-title">👋 <?php esc_html_e( 'Welcome to DadsFam SEO!', 'dadsfam-seo' ); ?></h2>
			<p class="wz-step-desc"><?php esc_html_e( "Let's get your site ranking in 5 quick steps. This only takes about 3 minutes and you can change everything later.", 'dadsfam-seo' ); ?></p>

			<div class="wz-welcome-features">
				<div class="wz-feature-card">
					<span class="wz-feature-icon">📊</span>
					<div class="wz-feature-text"><strong><?php esc_html_e( 'SEO Analysis', 'dadsfam-seo' ); ?></strong><span><?php esc_html_e( '23-point score on every post', 'dadsfam-seo' ); ?></span></div>
				</div>
				<div class="wz-feature-card">
					<span class="wz-feature-icon">🗺️</span>
					<div class="wz-feature-text"><strong><?php esc_html_e( 'XML Sitemap', 'dadsfam-seo' ); ?></strong><span><?php esc_html_e( 'Auto-submitted to Google & Bing', 'dadsfam-seo' ); ?></span></div>
				</div>
				<div class="wz-feature-card">
					<span class="wz-feature-icon">📋</span>
					<div class="wz-feature-text"><strong><?php esc_html_e( 'Schema Markup', 'dadsfam-seo' ); ?></strong><span><?php esc_html_e( 'Rich results in Google search', 'dadsfam-seo' ); ?></span></div>
				</div>
				<div class="wz-feature-card">
					<span class="wz-feature-icon">📣</span>
					<div class="wz-feature-text"><strong><?php esc_html_e( 'Social Sharing', 'dadsfam-seo' ); ?></strong><span><?php esc_html_e( 'OpenGraph & Twitter Cards', 'dadsfam-seo' ); ?></span></div>
				</div>
			</div>

			<div class="wz-tip">
				<span class="wz-tip-icon">💡</span>
				<span><?php esc_html_e( 'Your sitemap is already live at ', 'dadsfam-seo' ); ?><a href="<?php echo esc_url( $sitemap ); ?>" target="_blank"><strong><?php echo esc_html( $sitemap ); ?></strong></a><?php esc_html_e( ' — Google can already find your content!', 'dadsfam-seo' ); ?></span>
			</div>
		</div>

		<!-- Step 2: Your Site -->
		<div class="wz-step" id="wz-step-2">
			<div class="wz-step-label"><?php esc_html_e( 'Step 2 of 5', 'dadsfam-seo' ); ?></div>
			<h2 class="wz-step-title">🏢 <?php esc_html_e( 'Tell Google about your site', 'dadsfam-seo' ); ?></h2>
			<p class="wz-step-desc"><?php esc_html_e( "This goes into your site's structured data (JSON-LD), which helps Google understand who you are and what you do.", 'dadsfam-seo' ); ?></p>

			<div class="wz-field">
				<label class="wz-label" for="wz-org-name"><?php esc_html_e( 'Your Business / Site Name', 'dadsfam-seo' ); ?></label>
				<input type="text" id="wz-org-name" class="wz-input" value="<?php echo esc_attr( $org_name ); ?>" placeholder="<?php esc_attr_e( 'e.g. DadsFam', 'dadsfam-seo' ); ?>">
				<p class="wz-hint"><?php esc_html_e( 'This is the name Google will show for your business in search results and the Knowledge Panel.', 'dadsfam-seo' ); ?></p>
			</div>

			<div class="wz-field">
				<label class="wz-label" for="wz-org-type"><?php esc_html_e( 'What best describes your site?', 'dadsfam-seo' ); ?></label>
				<select id="wz-org-type" class="wz-select">
					<?php foreach ( [
						'Organization'   => '🏢 ' . __( 'Organisation / Business', 'dadsfam-seo' ),
						'Person'         => '👤 ' . __( 'Personal Blog or Portfolio', 'dadsfam-seo' ),
						'LocalBusiness'  => '📍 ' . __( 'Local Business (shop, restaurant, etc.)', 'dadsfam-seo' ),
						'Corporation'    => '🏗️ ' . __( 'Corporation / Company', 'dadsfam-seo' ),
						'NewsMediaOrganization' => '📰 ' . __( 'News / Media', 'dadsfam-seo' ),
					] as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $org_type, $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="wz-hint"><?php esc_html_e( 'Choosing the right type helps Google categorise your site correctly in search results.', 'dadsfam-seo' ); ?></p>
			</div>

			<div class="wz-field">
				<label class="wz-label" for="wz-home-desc"><?php esc_html_e( 'Homepage Meta Description', 'dadsfam-seo' ); ?> <span class="wz-optional"><?php esc_html_e( '(shown under your site name in Google)', 'dadsfam-seo' ); ?></span></label>
				<textarea id="wz-home-desc" class="wz-textarea" placeholder="<?php esc_attr_e( 'A short description of what your site is about — this appears in Google search results…', 'dadsfam-seo' ); ?>"><?php echo esc_textarea( $home_desc ); ?></textarea>
				<p class="wz-hint"><?php esc_html_e( 'Aim for 120–160 characters. Write for humans, not robots — make it compelling enough that people want to click.', 'dadsfam-seo' ); ?></p>
			</div>

			<div class="wz-tip">
				<span class="wz-tip-icon">💡</span>
				<span><?php esc_html_e( "A good meta description is like a mini advert for your site. It doesn't directly affect rankings but a great one gets more clicks.", 'dadsfam-seo' ); ?></span>
			</div>
		</div>

		<!-- Step 3: Social Profiles -->
		<div class="wz-step" id="wz-step-3">
			<div class="wz-step-label"><?php esc_html_e( 'Step 3 of 5', 'dadsfam-seo' ); ?></div>
			<h2 class="wz-step-title">📣 <?php esc_html_e( 'Your social profiles', 'dadsfam-seo' ); ?></h2>
			<p class="wz-step-desc"><?php esc_html_e( "Adding your social profiles links your website to your social presence in Google's eyes — this strengthens your brand's authority online.", 'dadsfam-seo' ); ?></p>

			<div class="wz-tip">
				<span class="wz-tip-icon">💡</span>
				<span><?php esc_html_e( "These go into your structured data as sameAs links. Google uses them to confirm your brand identity across the web. You can skip any you don't use.", 'dadsfam-seo' ); ?></span>
			</div>

			<div class="wz-social-grid">
				<?php $socials = [
					'wz-facebook'  => [ '📘 Facebook',  get_option('dfseo_social_facebook',''),  'https://facebook.com/yourpage' ],
					'wz-twitter'   => [ '𝕏 X/Twitter',  get_option('dfseo_social_twitter',''),   'https://twitter.com/yourhandle' ],
					'wz-instagram' => [ '📸 Instagram',  get_option('dfseo_social_instagram',''), 'https://instagram.com/yourpage' ],
					'wz-linkedin'  => [ '💼 LinkedIn',   get_option('dfseo_social_linkedin',''),  'https://linkedin.com/company/...' ],
					'wz-youtube'   => [ '▶️ YouTube',    get_option('dfseo_social_youtube',''),   'https://youtube.com/c/...' ],
					'wz-tiktok'    => [ '🎵 TikTok',     get_option('dfseo_social_tiktok',''),    'https://tiktok.com/@yourhandle' ],
				];
				foreach ( $socials as $id => [$label, $val, $ph] ) : ?>
				<div class="wz-field" style="margin-bottom:0">
					<label class="wz-label" for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
					<input type="url" id="<?php echo esc_attr($id); ?>" class="wz-input" value="<?php echo esc_attr($val); ?>" placeholder="<?php echo esc_attr($ph); ?>">
				</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Step 4: Search Engines -->
		<div class="wz-step" id="wz-step-4">
			<div class="wz-step-label"><?php esc_html_e( 'Step 4 of 5', 'dadsfam-seo' ); ?></div>
			<h2 class="wz-step-title">🔍 <?php esc_html_e( 'Connect to search engines', 'dadsfam-seo' ); ?></h2>
			<p class="wz-step-desc"><?php esc_html_e( "Verifying your site with Google and Bing gives you access to their free tools — see which queries bring visitors, fix crawl errors, and submit your sitemap directly.", 'dadsfam-seo' ); ?></p>

			<div class="wz-field">
				<label class="wz-label" for="wz-google-verify">
					🟢 <?php esc_html_e( 'Google Search Console', 'dadsfam-seo' ); ?>
					<span class="wz-optional"><?php esc_html_e( '(recommended)', 'dadsfam-seo' ); ?></span>
				</label>
				<input type="text" id="wz-google-verify" class="wz-input" value="<?php echo esc_attr( get_option('dfseo_google_verify','') ); ?>" placeholder="<?php esc_attr_e( 'Paste the HTML tag from Search Console, or just its code', 'dadsfam-seo' ); ?>">
				<p class="wz-hint">
					<?php esc_html_e( 'In Google Search Console → Settings → Ownership verification → HTML tag, copy the tag. The whole tag or just the code inside content="…" both work. Got a file name like google1a2b3c4d5e6f7a8b.html instead? Paste that: it is served for you.', 'dadsfam-seo' ); ?>
					<a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Google Search Console →', 'dadsfam-seo' ); ?></a>
				</p>
			</div>

			<div class="wz-field">
				<label class="wz-label" for="wz-bing-verify">
					🔵 <?php esc_html_e( 'Bing Webmaster Tools', 'dadsfam-seo' ); ?>
					<span class="wz-optional"><?php esc_html_e( '(optional)', 'dadsfam-seo' ); ?></span>
				</label>
				<input type="text" id="wz-bing-verify" class="wz-input" value="<?php echo esc_attr( get_option('dfseo_bing_verify','') ); ?>" placeholder="<?php esc_attr_e( 'Paste your msvalidate.01 content value here', 'dadsfam-seo' ); ?>">
				<p class="wz-hint"><?php esc_html_e( "Bing covers about 30% of desktop searches globally, and Microsoft's Copilot uses Bing's index. Worth connecting.", 'dadsfam-seo' ); ?></p>
			</div>

			<div class="wz-tip">
				<span class="wz-tip-icon">💡</span>
				<span><?php esc_html_e( "You can skip this for now and add verification codes later under Settings → General → Site Verification. Your sitemap works even without verification.", 'dadsfam-seo' ); ?></span>
			</div>
		</div>

		<!-- Step 5: All Done -->
		<div class="wz-step" id="wz-step-5">
			<div class="wz-step-label"><?php esc_html_e( '🎉 All done!', 'dadsfam-seo' ); ?></div>
			<h2 class="wz-step-title"><?php esc_html_e( "You're set up and ready to rank!", 'dadsfam-seo' ); ?></h2>
			<p class="wz-step-desc"><?php esc_html_e( "Here's what to do next to get the most out of DadsFam SEO:", 'dadsfam-seo' ); ?></p>

			<ul class="wz-checklist">
				<li><span class="wz-check-icon">✅</span><span><?php esc_html_e( 'Plugin configured — sitemap, schema, and OpenGraph are active', 'dadsfam-seo' ); ?></span></li>
				<li><span class="wz-check-icon">📝</span><span><?php printf( /* translators: 1: opening bold tag, 2: closing bold tag. */ esc_html__( 'Edit your first post and add a %1$sFocus Keyword%2$s to get your first SEO score', 'dadsfam-seo' ), '<strong>', '</strong>' ); ?></span></li>
				<li><span class="wz-check-icon">🗺️</span>
					<span><?php printf( /* translators: 1: opening link tag, 2: closing link tag, 3: sitemap address. */ esc_html__( 'Submit your sitemap to %1$sGoogle Search Console%2$s: %3$s', 'dadsfam-seo' ), '<a href="https://search.google.com/search-console" target="_blank">', '</a>', '<strong>' . esc_html( $sitemap ) . '</strong>' ); ?></span>
				</li>
				<li><span class="wz-check-icon">⚙️</span><span><?php printf( /* translators: 1: opening link tag, 2: closing link tag. */ esc_html__( 'Fine-tune everything in %1$sSettings%2$s — social profiles, schema, redirects and more', 'dadsfam-seo' ), '<a href="' . esc_url( admin_url('admin.php?page=dfseo-settings') ) . '">', '</a>' ); ?></span></li>
				<li><span class="wz-check-icon">⭐</span><span><?php printf( /* translators: 1: opening link tag, 2: closing link tag. */ esc_html__( 'Want AI-powered meta generation, redirect manager and analytics? %1$sUnlock Pro%2$s', 'dadsfam-seo' ), '<a href="' . esc_url( dfseo_upgrade_url() ) . '"' . ( dfseo_pro_active() ? '' : ' target="_blank" rel="noopener"' ) . '>', '</a>' ); ?></span></li>
			</ul>
		</div>

	</div><!-- .wz-body-inner -->

	<!-- Footer -->
	<div class="wz-footer">
		<span class="wz-step-count" id="wz-step-count">1 / 5</span>
		<div style="display:flex;gap:10px">
			<button class="wz-btn wz-btn-ghost" id="wz-back" style="display:none">← <?php esc_html_e( 'Back', 'dadsfam-seo' ); ?></button>
			<button class="wz-btn wz-btn-primary" id="wz-next"><?php esc_html_e( 'Get started', 'dadsfam-seo' ); ?> →</button>
			<a href="<?php echo esc_url( admin_url('admin.php?page=dfseo-dashboard') ); ?>" class="wz-btn wz-btn-secondary wz-btn-lg" id="wz-finish" style="display:none">
				🚀 <?php esc_html_e( 'Go to Dashboard', 'dadsfam-seo' ); ?>
			</a>
		</div>
	</div>

</div><!-- .wz-card -->
</div><!-- .wz-body -->

<?php wp_footer(); ?>
</body>
</html>
