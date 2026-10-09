<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="dfseo-settings-section">
	<h2><?php esc_html_e( 'Indexing Controls', 'dadsfam-seo' ); ?></h2>
	<p class="dfseo-hint">💡 <?php esc_html_e( '"Noindex" tells Google to exclude a page from search results. Archive pages are often thin or duplicate content — noindexing them focuses Google\'s attention on your important posts and pages instead.', 'dadsfam-seo' ); ?></p>
	<table class="dfseo-settings-table">
		<?php
		$noindex_opts = [
			'dfseo_noindex_archives' => [ __( 'Noindex date archive pages', 'dadsfam-seo' ),   __( 'Pages like /2024/03/ — these are rarely useful in search results. Recommended: on.', 'dadsfam-seo' ) ],
			'dfseo_noindex_author'   => [ __( 'Noindex author archive pages', 'dadsfam-seo' ),  __( 'Pages like /author/admin/ — hide these if you have only one author (they duplicate your homepage). Recommended: on for single-author sites.', 'dadsfam-seo' ) ],
			'dfseo_noindex_tags'     => [ __( 'Noindex tag archive pages', 'dadsfam-seo' ),     __( 'Post tags and WooCommerce product tags. A tag used once makes a page that only repeats one post or product, and a shop that tags every product makes thousands of them. When on, tag pages tell Google "noindex, follow" and are left out of your sitemap; visitors can still use them. Recommended: on, unless your tag pages are real landing pages.', 'dadsfam-seo' ) ],
			'dfseo_noindex_paged'    => [ __( 'Noindex paginated pages', 'dadsfam-seo' ),       __( 'Pages 2, 3, 4… of archives. Recommended: on — the canonical first page handles the SEO value.', 'dadsfam-seo' ) ],
		];
		foreach ( $noindex_opts as $key => [$label, $tip] ) : ?>
		<tr>
			<th><?php echo esc_html( $label ); ?></th>
			<td>
				<label class="dfseo-check-label"><input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( get_option( $key ), '1' ); ?>><?php esc_html_e( 'Enable', 'dadsfam-seo' ); ?></label>
				<p class="dfseo-hint">💡 <?php echo esc_html( $tip ); ?></p>
			</td>
		</tr>
		<?php endforeach; ?>
	</table>

	<h2><?php esc_html_e( 'Breadcrumbs', 'dadsfam-seo' ); ?></h2>
	<p class="dfseo-hint">💡 <?php esc_html_e( 'Breadcrumbs show visitors where they are on your site (e.g. Home › Blog › Post Title) and help Google understand your site structure. Google also shows them in search results instead of the plain URL.', 'dadsfam-seo' ); ?></p>
	<table class="dfseo-settings-table">
		<tr>
			<th><?php esc_html_e( 'Enable Breadcrumbs', 'dadsfam-seo' ); ?></th>
			<td>
				<label class="dfseo-check-label"><input type="checkbox" name="dfseo_breadcrumbs_enable" value="1" <?php checked( get_option( 'dfseo_breadcrumbs_enable', '1' ), '1' ); ?>>
				<?php esc_html_e( 'Enable breadcrumbs shortcode', 'dadsfam-seo' ); ?></label>
				<p class="dfseo-hint">💡 <?php esc_html_e( 'Once enabled, place the shortcode [dfseo_breadcrumbs] anywhere in your theme or page templates to output breadcrumbs. Schema markup is included automatically.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="dfseo_breadcrumbs_separator"><?php esc_html_e( 'Separator Character', 'dadsfam-seo' ); ?></label></th>
			<td>
				<input type="text" name="dfseo_breadcrumbs_separator" id="dfseo_breadcrumbs_separator" value="<?php echo esc_attr( get_option( 'dfseo_breadcrumbs_separator', '›' ) ); ?>" class="dfseo-input dfseo-input-sm">
				<p class="dfseo-hint">💡 <?php esc_html_e( 'Character shown between crumbs. The › arrow (›) and » double-arrow are popular choices. You can use any character or emoji.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="dfseo_breadcrumbs_home_label"><?php esc_html_e( 'Home Label', 'dadsfam-seo' ); ?></label></th>
			<td>
				<input type="text" name="dfseo_breadcrumbs_home_label" id="dfseo_breadcrumbs_home_label" value="<?php echo esc_attr( get_option( 'dfseo_breadcrumbs_home_label', 'Home' ) ); ?>" class="dfseo-input dfseo-input-sm">
				<p class="dfseo-hint">💡 <?php esc_html_e( 'Text for the first crumb that links to your homepage. "Home" is standard. You could use your site name or a 🏠 emoji if your design supports it.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'Redirects & 404 Tracking', 'dadsfam-seo' ); ?></h2>
	<p class="dfseo-hint">💡 <?php esc_html_e( 'Broken links (404 errors) hurt your SEO because Google wastes crawl budget on pages that don\'t exist, and visitors hit a dead end. These settings help you catch and fix them.', 'dadsfam-seo' ); ?></p>
	<table class="dfseo-settings-table">
		<tr>
			<th><?php esc_html_e( 'Enable Redirect Processing', 'dadsfam-seo' ); ?></th>
			<td>
				<label class="dfseo-check-label"><input type="checkbox" name="dfseo_redirect_enable" value="1" <?php checked( get_option( 'dfseo_redirect_enable', '1' ), '1' ); ?>>
				<?php esc_html_e( 'Process redirect rules on 404 pages', 'dadsfam-seo' ); ?></label>
				<p class="dfseo-hint">💡 <?php esc_html_e( 'When on, any redirect rules you create under the Redirects tab are applied automatically. A visitor hitting a removed page gets sent to the right place instead of a dead end. Recommended: on.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Log 404 Errors', 'dadsfam-seo' ); ?></th>
			<td>
				<label class="dfseo-check-label"><input type="checkbox" name="dfseo_track_404" value="1" <?php checked( get_option( 'dfseo_track_404', '1' ), '1' ); ?>>
				<?php esc_html_e( 'Record every 404 error to the database', 'dadsfam-seo' ); ?></label>
				<p class="dfseo-hint">💡 <?php esc_html_e( 'Keeps a log of all broken URLs visitors and Google hit. View them under Redirects → 404 Log (Pro) and create redirects with one click. Recommended: on.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Multilingual', 'dadsfam-seo' ); ?></th>
			<td>
				<label class="dfseo-check-label"><input type="checkbox" name="dfseo_hreflang_enable" value="1" <?php checked( get_option( 'dfseo_hreflang_enable', '1' ), '1' ); ?>>
				<?php esc_html_e( 'Output hreflang tags', 'dadsfam-seo' ); ?></label>
				<p class="description"><?php esc_html_e( 'Tells Google which language each version of a page is for. Detects Polylang, WPML and TranslatePress automatically, and does nothing at all on single-language sites — so it is safe to leave on.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
		<?php
		$dfseo_ed      = DFSEO_Hreflang::editions();
		$dfseo_ed_rows = $dfseo_ed['editions'];
		$dfseo_ed_n    = max( 4, count( $dfseo_ed_rows ) + 2 );
		$dfseo_twins   = DFSEO_Hreflang::twin_report_cached();
		?>
		<tr id="dfseo-regional-editions">
			<th><?php esc_html_e( 'Regional editions', 'dadsfam-seo' ); ?></th>
			<td>
				<input type="hidden" name="dfseo_regional_present" value="1">
				<p class="description" style="margin-top:0"><?php esc_html_e( 'The same business on separate sites per country, such as example.com and example.co.za. List every edition, this site included, and choose one as the x-default (the one for everyone else). Save exactly the same list on every site in the set: Google ignores hreflang unless all of them agree. The tags go on each front page.', 'dadsfam-seo' ); ?></p>
				<table class="dfseo-mini-table" style="margin:8px 0">
					<thead>
						<tr>
							<th style="text-align:left;padding:4px 8px 4px 0"><?php esc_html_e( 'Language-region', 'dadsfam-seo' ); ?></th>
							<th style="text-align:left;padding:4px 8px 4px 0"><?php esc_html_e( 'Site address', 'dadsfam-seo' ); ?></th>
							<th style="text-align:left;padding:4px 0"><?php esc_html_e( 'x-default', 'dadsfam-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php for ( $dfseo_i = 0; $dfseo_i < $dfseo_ed_n; $dfseo_i++ ) : ?>
						<?php $dfseo_row = $dfseo_ed_rows[ $dfseo_i ] ?? array( 'lang' => '', 'url' => '' ); ?>
						<tr>
							<td style="padding:2px 8px 2px 0"><input type="text" name="dfseo_regional_lang[<?php echo esc_attr( (string) $dfseo_i ); ?>]" value="<?php echo esc_attr( $dfseo_row['lang'] ); ?>" class="dfseo-input dfseo-input-sm" placeholder="<?php echo esc_attr( 0 === $dfseo_i ? 'en' : ( 1 === $dfseo_i ? 'en-za' : '' ) ); ?>" aria-label="<?php esc_attr_e( 'Language-region', 'dadsfam-seo' ); ?>"></td>
							<td style="padding:2px 8px 2px 0"><input type="url" name="dfseo_regional_url[<?php echo esc_attr( (string) $dfseo_i ); ?>]" value="<?php echo esc_attr( $dfseo_row['url'] ); ?>" class="dfseo-input" placeholder="<?php echo esc_attr( 1 === $dfseo_i ? home_url( '/' ) : 'https://' ); ?>" aria-label="<?php esc_attr_e( 'Site address', 'dadsfam-seo' ); ?>"></td>
							<td style="padding:2px 0"><input type="radio" name="dfseo_regional_x_default" value="<?php echo esc_attr( (string) $dfseo_i ); ?>" <?php checked( '' !== $dfseo_row['url'] && $dfseo_row['url'] === $dfseo_ed['x_default'] ); ?> aria-label="<?php esc_attr_e( 'Use as x-default', 'dadsfam-seo' ); ?>"></td>
						</tr>
					<?php endfor; ?>
					</tbody>
				</table>
				<label class="dfseo-check-label"><input type="radio" name="dfseo_regional_x_default" value="" <?php checked( '' === $dfseo_ed['x_default'] ); ?>> <?php esc_html_e( 'No x-default', 'dadsfam-seo' ); ?></label><br>
				<label class="dfseo-check-label"><input type="checkbox" name="dfseo_regional_paths" value="1" <?php checked( $dfseo_ed['same_path'] ); ?>> <?php esc_html_e( 'Also tag other pages that have the same address on every edition (for example /pricing/ on each site)', 'dadsfam-seo' ); ?></label>
				<p class="dfseo-hint">💡 <?php esc_html_e( 'Use "en" for English for everyone, and a country after the dash for one country: "en-za" South Africa, "en-gb" United Kingdom, "en-us" United States, "af-za" Afrikaans in South Africa. Clear every row and save to switch regional editions off.', 'dadsfam-seo' ); ?></p>
				<?php if ( count( $dfseo_ed_rows ) > 1 ) : ?>
					<p class="dfseo-hint">
						<?php
						if ( null === $dfseo_twins ) {
							esc_html_e( 'The SEO Brain checks the other editions carry the same list within the hour, and the Health Check shows the result.', 'dadsfam-seo' );
						} else {
							foreach ( $dfseo_twins as $dfseo_tw ) {
								$dfseo_tw_msg = array(
									'match'       => __( 'lists the same set. ✓', 'dadsfam-seo' ),
									'different'   => __( 'lists a different set — save the same list there.', 'dadsfam-seo' ),
									'missing'     => __( 'has no hreflang tags yet — save the same list there.', 'dadsfam-seo' ),
									'unreachable' => __( 'could not be read just now.', 'dadsfam-seo' ),
								);
								echo esc_html( $dfseo_tw['url'] . ' ' . ( $dfseo_tw_msg[ $dfseo_tw['status'] ] ?? '' ) ) . '<br>';
							}
						}
						?>
					</p>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Attachment Pages', 'dadsfam-seo' ); ?></th>
			<td>
				<label class="dfseo-check-label"><input type="checkbox" name="dfseo_redirect_attachments" value="1" <?php checked( get_option( 'dfseo_redirect_attachments', '1' ), '1' ); ?>>
				<?php esc_html_e( 'Redirect attachment pages to the post they belong to', 'dadsfam-seo' ); ?></label>
				<p class="description"><?php esc_html_e( 'WordPress creates a near-empty page for every file you upload. These waste crawl budget and occasionally outrank the real content. Leave this on unless you run a gallery site that genuinely uses them.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Auto-Redirect on URL Change', 'dadsfam-seo' ); ?> <span class="dfseo-badge-pro" style="background:#fef3c7;color:#d97706;padding:1px 8px;border-radius:99px;font-size:10px;font-weight:700">⭐ PREMIUM</span></th>
			<td>
				<label class="dfseo-check-label"><input type="checkbox" name="dfseo_auto_redirect_slug" value="1" <?php checked( get_option( 'dfseo_auto_redirect_slug', '1' ), '1' ); ?>>
				<?php esc_html_e( 'Automatically create a 301 redirect when a published post or page URL changes', 'dadsfam-seo' ); ?> <small class="dfseo-muted">(<?php esc_html_e( 'applies with Pro', 'dadsfam-seo' ); ?>)</small></label>
				<p class="dfseo-hint">💡 <?php esc_html_e( 'If you edit the slug of a live post, the old URL would normally 404 and lose its Google ranking. With this on, DadsFam SEO instantly creates a 301 redirect from the old URL to the new one — so visitors and search engines never hit a dead link, and your ranking transfers. This is the same feature Yoast and Rank Math charge premium for. Recommended: on.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'Custom robots.txt', 'dadsfam-seo' ); ?></h2>
	<p class="dfseo-hint">💡 <?php esc_html_e( 'robots.txt is a plain-text file that tells search engine crawlers which pages they are and aren\'t allowed to crawl. DadsFam SEO manages this file for you automatically — only edit the field below if you have specific rules to add. Leave empty for sensible defaults.', 'dadsfam-seo' ); ?></p>
	<textarea name="dfseo_robots_txt_custom" rows="10" class="dfseo-textarea dfseo-textarea-code"><?php echo esc_textarea( get_option( 'dfseo_robots_txt_custom', '' ) ); ?></textarea>
	<p><a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank"><?php esc_html_e( 'View your current robots.txt →', 'dadsfam-seo' ); ?></a></p>
</div>
