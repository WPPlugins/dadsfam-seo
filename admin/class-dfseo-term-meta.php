<?php
/**
 * Term SEO editor — SEO fields on every public taxonomy.
 *
 * The output engine has read `_dfseo_title`, `_dfseo_meta_desc` and
 * `_dfseo_noindex` from term meta since v1.0 — in the title builder, the
 * description resolver, the robots directives and the sitemap — but nothing
 * ever wrote them. There was no editor anywhere, and the keys weren't
 * registered with WordPress either, so REST and WP-CLI couldn't set them.
 *
 * Every category, tag, product category and custom taxonomy term on the site
 * was therefore stuck with whatever the automatic fallbacks produced. On a
 * store this is a lot of pages: product category archives are frequently the
 * highest-value landing pages a shop has.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Term_Meta {

	/**
	 * The term meta this screen edits, with the sanitiser used for each.
	 *
	 * Mirrors DFSEO_Meta::editable_meta_fields() in shape so the two can
	 * never drift apart in how they treat the same value.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function editable_term_fields(): array {
		return [
			'_dfseo_title'         => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
			'_dfseo_meta_desc'     => [ 'type' => 'string',  'sanitize' => 'sanitize_textarea_field' ],
			'_dfseo_focus_keyword' => [ 'type' => 'string',  'sanitize' => 'sanitize_text_field' ],
			'_dfseo_canonical'     => [ 'type' => 'string',  'sanitize' => 'sanitize_url' ],
			'_dfseo_noindex'       => [ 'type' => 'string',  'sanitize' => [ 'DFSEO_Meta', 'sanitize_flag' ] ],
			'_dfseo_og_image_id'   => [ 'type' => 'integer', 'sanitize' => 'absint' ],
		];
	}

	public function __construct() {
		add_action( 'init',       [ $this, 'register_term_meta_fields' ], 11 );
		add_action( 'admin_init', [ $this, 'hook_taxonomies' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_term_assets' ] );
	}

	/**
	 * Taxonomies that get an SEO panel.
	 *
	 * Public taxonomies only — a private taxonomy has no archive to optimise.
	 */
	public static function taxonomies(): array {
		$taxonomies = get_taxonomies( [ 'public' => true, 'show_ui' => true ], 'names' );

		/**
		 * Filters which taxonomies show the SEO panel.
		 *
		 * @param array $taxonomies Taxonomy slugs.
		 */
		return (array) apply_filters( 'dfseo_term_meta_taxonomies', array_values( (array) $taxonomies ) );
	}

	/**
	 * Register every term SEO key with WordPress.
	 *
	 * Same reasoning as the post meta registration: keys prefixed with `_`
	 * are protected, so an unregistered key sent to /wp/v2/categories/<id>
	 * is silently discarded while the request still returns 200 — the worst
	 * possible failure mode for anything automating this plugin.
	 */
	public function register_term_meta_fields(): void {
		$can_edit = static function ( $allowed, $meta_key, $term_id ) {
			$term = get_term( (int) $term_id );
			if ( ! $term instanceof WP_Term ) {
				return false;
			}
			$tax = get_taxonomy( $term->taxonomy );
			return $tax ? current_user_can( $tax->cap->edit_terms ) : false;
		};

		foreach ( self::taxonomies() as $taxonomy ) {
			foreach ( self::editable_term_fields() as $key => $args ) {
				register_term_meta( $taxonomy, $key, [
					'type'              => $args['type'],
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => $args['sanitize'],
					'auth_callback'     => $can_edit,
				] );
			}
		}
	}

	/** Attach the editor to every eligible taxonomy screen. */
	public function hook_taxonomies(): void {
		foreach ( self::taxonomies() as $taxonomy ) {
			add_action( "{$taxonomy}_add_form_fields",  [ $this, 'render_add_fields' ], 20 );
			add_action( "{$taxonomy}_edit_form_fields", [ $this, 'render_edit_fields' ], 20, 2 );
			add_action( "created_{$taxonomy}",          [ $this, 'save_fields' ] );
			add_action( "edited_{$taxonomy}",           [ $this, 'save_fields' ] );

			add_filter( "manage_edit-{$taxonomy}_columns",  [ $this, 'add_column' ] );
			add_filter( "manage_{$taxonomy}_custom_column", [ $this, 'render_column' ], 10, 3 );
		}
	}

	// ─── Fields ──────────────────────────────────────────────────────────────

	/** Fields on the "Add New Term" form (single-column layout). */
	public function render_add_fields( string $taxonomy ): void {
		DFSEO_Icons::start();
		$this->render_add_fields_markup( $taxonomy );
		DFSEO_Icons::end();
	}

	/**
	 * The fields on the Add screen. Wrapped since 2.11.0 so emoji become icons.
	 */
	public function render_add_fields_markup( string $taxonomy ): void {
		wp_nonce_field( 'dfseo_term_meta_save', 'dfseo_term_meta_nonce' );
		?>
		<div class="form-field dfseo-term-seo">
			<h2 style="margin:1.2em 0 .4em;font-size:14px;"><?php esc_html_e( 'Search Engine Optimisation', 'dadsfam-seo' ); ?></h2>

			<label for="dfseo_term_title"><?php esc_html_e( 'SEO Title', 'dadsfam-seo' ); ?></label>
			<input type="text" name="_dfseo_title" id="dfseo_term_title" value="" data-dfseo-count="60">
			<p><?php esc_html_e( 'The title shown in Google. Leave blank to use the term name. Around 60 characters works best.', 'dadsfam-seo' ); ?></p>

			<label for="dfseo_term_desc"><?php esc_html_e( 'Meta Description', 'dadsfam-seo' ); ?></label>
			<textarea name="_dfseo_meta_desc" id="dfseo_term_desc" rows="3" data-dfseo-count="160"></textarea>
			<p><?php esc_html_e( 'The grey summary text under your link in Google. Leave blank to use the term description. Around 155 characters works best.', 'dadsfam-seo' ); ?></p>

			<label for="dfseo_term_kw"><?php esc_html_e( 'Focus Keyword', 'dadsfam-seo' ); ?></label>
			<input type="text" name="_dfseo_focus_keyword" id="dfseo_term_kw" value="">

			<label for="dfseo_term_noindex">
				<input type="checkbox" name="_dfseo_noindex" id="dfseo_term_noindex" value="1">
				<?php esc_html_e( 'Hide this archive from search engines (noindex)', 'dadsfam-seo' ); ?>
			</label>
		</div>
		<?php
	}

	/** Fields on the "Edit Term" form (two-column table layout). */
	public function render_edit_fields( $term, string $taxonomy ): void {
		DFSEO_Icons::start();
		$this->render_edit_fields_markup( $term, $taxonomy );
		DFSEO_Icons::end();
	}

	/**
	 * The fields on the Edit screen. Wrapped since 2.11.0 so emoji become icons.
	 */
	public function render_edit_fields_markup( $term, string $taxonomy ): void {
		if ( ! $term instanceof WP_Term ) {
			return;
		}

		$title     = (string) get_term_meta( $term->term_id, '_dfseo_title', true );
		$desc      = (string) get_term_meta( $term->term_id, '_dfseo_meta_desc', true );
		$keyword   = (string) get_term_meta( $term->term_id, '_dfseo_focus_keyword', true );
		$canonical = (string) get_term_meta( $term->term_id, '_dfseo_canonical', true );
		$noindex   = (string) get_term_meta( $term->term_id, '_dfseo_noindex', true );

		$link         = get_term_link( $term );
		$preview_url  = ( $link && ! is_wp_error( $link ) ) ? (string) $link : home_url( '/' );
		$auto_title   = $term->name . ' ' . (string) get_option( 'dfseo_separator', '–' ) . ' ' . get_bloginfo( 'name' );
		$auto_desc    = wp_strip_all_tags( (string) $term->description );

		wp_nonce_field( 'dfseo_term_meta_save', 'dfseo_term_meta_nonce' );
		?>
		<tr class="form-field">
			<th colspan="2" style="padding-bottom:0;">
				<h2 style="margin:1.4em 0 .2em;font-size:15px;">
					<span aria-hidden="true">🏆</span> <?php esc_html_e( 'Search Engine Optimisation', 'dadsfam-seo' ); ?>
				</h2>
				<p style="font-weight:400;color:#646970;margin:.2em 0 0;">
					<?php esc_html_e( 'Control exactly how this archive appears in Google. Every field is optional — leave one blank and DadsFam SEO works it out for you.', 'dadsfam-seo' ); ?>
				</p>
			</th>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dfseo_term_title"><?php esc_html_e( 'SEO Title', 'dadsfam-seo' ); ?></label></th>
			<td>
				<input type="text" name="_dfseo_title" id="dfseo_term_title" class="regular-text"
					value="<?php echo esc_attr( $title ); ?>"
					placeholder="<?php echo esc_attr( $auto_title ); ?>"
					data-dfseo-count="60" style="width:100%;max-width:640px;">
				<p class="description">
					<?php esc_html_e( 'The clickable blue headline in Google. Around 60 characters fits without being cut off.', 'dadsfam-seo' ); ?>
				</p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dfseo_term_desc"><?php esc_html_e( 'Meta Description', 'dadsfam-seo' ); ?></label></th>
			<td>
				<textarea name="_dfseo_meta_desc" id="dfseo_term_desc" rows="3"
					placeholder="<?php echo esc_attr( $auto_desc ); ?>"
					data-dfseo-count="160" style="width:100%;max-width:640px;"><?php echo esc_textarea( $desc ); ?></textarea>
				<p class="description">
					<?php esc_html_e( 'The grey summary underneath. Around 155 characters. Write it like an advert for the page, not a description of it.', 'dadsfam-seo' ); ?>
				</p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dfseo_term_kw"><?php esc_html_e( 'Focus Keyword', 'dadsfam-seo' ); ?></label></th>
			<td>
				<input type="text" name="_dfseo_focus_keyword" id="dfseo_term_kw" class="regular-text"
					value="<?php echo esc_attr( $keyword ); ?>" style="width:100%;max-width:640px;">
				<p class="description"><?php esc_html_e( 'The phrase you want this archive to rank for. Used for your own reference and reporting.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dfseo_term_canonical"><?php esc_html_e( 'Canonical URL', 'dadsfam-seo' ); ?></label></th>
			<td>
				<input type="url" name="_dfseo_canonical" id="dfseo_term_canonical" class="regular-text"
					value="<?php echo esc_attr( $canonical ); ?>"
					placeholder="<?php echo esc_attr( $preview_url ); ?>" style="width:100%;max-width:640px;">
				<p class="description"><?php esc_html_e( 'Only fill this in if this archive duplicates another page and you want Google to credit that one instead. Otherwise leave it blank.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Search Visibility', 'dadsfam-seo' ); ?></th>
			<td>
				<label for="dfseo_term_noindex">
					<input type="checkbox" name="_dfseo_noindex" id="dfseo_term_noindex" value="1" <?php checked( $noindex, '1' ); ?>>
					<?php esc_html_e( 'Hide this archive from search engines (noindex)', 'dadsfam-seo' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Also removes it from your XML sitemap. Useful for thin tag archives that add nothing a visitor would search for.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Google Preview', 'dadsfam-seo' ); ?></th>
			<td>
				<div id="dfseo-term-preview" style="max-width:640px;border:1px solid #dcdcde;border-radius:8px;padding:14px 16px;background:#fff;">
					<div style="font-size:12px;color:#202124;line-height:1.4;"><?php echo esc_html( $preview_url ); ?></div>
					<div id="dfseo-tp-title" style="font-size:19px;color:#1a0dab;line-height:1.3;margin:2px 0 3px;"><?php echo esc_html( $title ? $title : $auto_title ); ?></div>
					<div id="dfseo-tp-desc" style="font-size:13px;color:#4d5156;line-height:1.5;"><?php echo esc_html( $desc ? $desc : $auto_desc ); ?></div>
				</div>
				<p class="description"><?php esc_html_e( 'Roughly how this archive will look in search results. Google sometimes rewrites these, but this is what you are asking for.', 'dadsfam-seo' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Character counters on the term add/edit screens.
	 *
	 * Until 2.9.0 this JavaScript was printed inline inside the term form.
	 * It is now a registered file, with the auto-generated title and
	 * description handed over via wp_localize_script().
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function enqueue_term_assets( string $hook ): void {
		if ( ! in_array( $hook, [ 'edit-tags.php', 'term.php' ], true ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->taxonomy, self::taxonomies(), true ) ) {
			return;
		}

		$auto_title = '';
		$auto_desc  = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen context; the id is cast to an integer.
		$term_id = isset( $_GET['tag_ID'] ) ? absint( wp_unslash( $_GET['tag_ID'] ) ) : 0;
		if ( $term_id ) {
			$term = get_term( $term_id, $screen->taxonomy );
			if ( $term instanceof WP_Term ) {
				$auto_title = $term->name . ' ' . (string) get_option( 'dfseo_separator', '–' ) . ' ' . get_bloginfo( 'name' );
				$auto_desc  = wp_strip_all_tags( (string) $term->description );
			}
		}

		wp_enqueue_script( 'dfseo-term-meta', DFSEO_URL . 'assets/js/dfseo-term-meta.js', [], DFSEO_VERSION, true );
		wp_localize_script(
			'dfseo-term-meta',
			'dfseoTermMeta',
			[
				'autoTitle' => $auto_title,
				'autoDesc'  => $auto_desc,
			]
		);
	}

	// ─── Save ────────────────────────────────────────────────────────────────

	public function save_fields( int $term_id ): void {
		if ( ! isset( $_POST['dfseo_term_meta_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dfseo_term_meta_nonce'] ) ), 'dfseo_term_meta_save' ) ) {
			return;
		}

		$term = get_term( $term_id );
		if ( ! $term instanceof WP_Term ) {
			return;
		}
		$tax = get_taxonomy( $term->taxonomy );
		if ( ! $tax || ! current_user_can( $tax->cap->edit_terms ) ) {
			return;
		}

		foreach ( self::editable_term_fields() as $key => $args ) {
			// The checkbox is the one field a browser omits when it's off, so
			// "not present" has to mean "clear it" rather than "leave as is".
			if ( '_dfseo_noindex' === $key ) {
				if ( ! empty( $_POST[ $key ] ) ) {
					update_term_meta( $term_id, $key, '1' );
				} else {
					delete_term_meta( $term_id, $key );
				}
				continue;
			}

			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised on the next line.
			$raw   = wp_unslash( $_POST[ $key ] );
			$value = call_user_func( $args['sanitize'], $raw );

			if ( '' === $value || null === $value || 0 === $value ) {
				delete_term_meta( $term_id, $key );
			} else {
				update_term_meta( $term_id, $key, $value );
			}
		}

		// A term's SEO affects its archive URL, which lives in the sitemap.
		if ( class_exists( 'DFSEO_Sitemap' ) ) {
			DFSEO_Sitemap::bust_cache();
		}
	}

	// ─── List table column ───────────────────────────────────────────────────

	public function add_column( array $columns ): array {
		$columns['dfseo_term_seo'] = '<span title="' . esc_attr__( 'SEO', 'dadsfam-seo' ) . '">🏆 ' . esc_html__( 'SEO', 'dadsfam-seo' ) . '</span>';
		return $columns;
	}

	/**
	 * @param string $content Existing column HTML.
	 * @param string $column  Column key.
	 * @param int    $term_id Term ID.
	 */
	public function render_column( $content, string $column, int $term_id ): string {
		if ( 'dfseo_term_seo' !== $column ) {
			return (string) $content;
		}

		if ( '1' === (string) get_term_meta( $term_id, '_dfseo_noindex', true ) ) {
			return '<span style="background:#dc2626;color:#fff;padding:2px 8px;border-radius:99px;font-size:11px;font-weight:600;" title="'
				. esc_attr__( 'Hidden from search engines', 'dadsfam-seo' ) . '">' . esc_html__( 'Hidden', 'dadsfam-seo' ) . '</span>';
		}

		$has_title = '' !== (string) get_term_meta( $term_id, '_dfseo_title', true );
		$has_desc  = '' !== (string) get_term_meta( $term_id, '_dfseo_meta_desc', true );
		$filled    = (int) $has_title + (int) $has_desc;

		if ( 2 === $filled ) {
			return '<span style="background:#16a34a;color:#fff;padding:2px 8px;border-radius:99px;font-size:11px;font-weight:600;" title="'
				. esc_attr__( 'Custom title and description set', 'dadsfam-seo' ) . '">' . esc_html__( 'Set', 'dadsfam-seo' ) . '</span>';
		}
		if ( 1 === $filled ) {
			return '<span style="background:#d97706;color:#fff;padding:2px 8px;border-radius:99px;font-size:11px;font-weight:600;" title="'
				. esc_attr__( 'Half filled in', 'dadsfam-seo' ) . '">' . esc_html__( 'Partial', 'dadsfam-seo' ) . '</span>';
		}
		return '<span style="color:#a7aaad;" title="' . esc_attr__( 'Using automatic title and description', 'dadsfam-seo' ) . '">' . esc_html__( 'Auto', 'dadsfam-seo' ) . '</span>';
	}
}
