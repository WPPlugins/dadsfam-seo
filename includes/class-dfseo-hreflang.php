<?php
/**
 * hreflang — tells search engines which language and region each version of a
 * page is for.
 *
 * Without it, a site running Polylang, WPML or TranslatePress serves several
 * near-identical URLs per page and search engines have to guess which one to
 * show to whom. They frequently guess wrong, or treat the set as duplicate
 * content and pick one arbitrarily.
 *
 * Two sources:
 *
 *  1. Multilingual plugins — Polylang, WPML and TranslatePress are detected
 *     automatically.
 *  2. Regional editions (2.13.0) — the same business on separate sites per
 *     country, such as a .com and a .co.za. Set once under Settings →
 *     Advanced (or with the set-regional-editions ability) and every site in
 *     the set prints the same reciprocal tags on its front page, with one of
 *     them as x-default. No theme code: a set that lived in a theme was lost
 *     the day the theme changed, and nothing checked the other site agreed.
 *
 * Anything else can supply its own alternates, x-default included, through
 * the `dfseo_hreflang_alternates` filter.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Hreflang {

	/** Option holding the regional editions. */
	const OPTION = 'dfseo_regional_editions';

	/** Transient caching what the other editions' front pages say. */
	const TWINS_KEY = 'dfseo_hreflang_twins';

	/** Whether the tags have been printed on this request. */
	private static bool $printed = false;

	public function __construct() {
		// After the canonical (wp_head @1) so the two read together in source.
		add_action( 'wp_head', array( $this, 'output' ), 2 );
	}

	public function output(): void {
		// Once per page, however many times a theme fires wp_head.
		if ( self::$printed ) {
			return;
		}
		$alternates = $this->alternates_for_request();
		if ( ! $alternates ) {
			return;
		}
		self::$printed = true;

		$default = $alternates['x-default'] ?? '';
		unset( $alternates['x-default'] );
		foreach ( $alternates as $lang => $url ) {
			printf(
				'<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
				esc_attr( $lang ),
				esc_url( $url )
			);
		}
		// x-default marks the fallback for visitors whose language and region
		// match nothing in the set.
		if ( '' !== $default ) {
			printf(
				'<link rel="alternate" hreflang="x-default" href="%s" />' . "\n",
				esc_url( $default )
			);
		}
	}

	/**
	 * The language => URL set for the current request, x-default included,
	 * or an empty array when this page carries no hreflang.
	 *
	 * @since 2.13.0
	 *
	 * @param bool $any_request Build the set even outside a normal front-end
	 *                          page view (treated as the front page). For
	 *                          checks, tools and tests.
	 * @return array<string,string>
	 */
	public function alternates_for_request( bool $any_request = false ): array {
		if ( get_option( 'dfseo_hreflang_enable', '1' ) !== '1' && ! $any_request ) {
			return array();
		}
		if ( ! $any_request && ( is_404() || is_search() ) ) {
			return array();
		}

		$alternates = $this->collect( $any_request );
		$languages  = array_diff_key( $alternates, array( 'x-default' => true ) );
		if ( count( $languages ) < 2 ) {
			// One language is not a language set. Emitting a lone hreflang
			// pointing at itself is noise, and Google reports it as an error.
			return array();
		}
		return $alternates;
	}

	/**
	 * Build the language => URL map for the current page.
	 *
	 * @param bool $any_request See alternates_for_request().
	 * @return array<string, string>
	 */
	private function collect( bool $any_request = false ): array {
		$alternates = array();
		$from_ml    = false;

		// ── Polylang ────────────────────────────────────────────────────
		if ( function_exists( 'pll_the_languages' ) && function_exists( 'pll_home_url' ) ) {
			$languages = pll_the_languages( array( 'raw' => 1, 'hide_if_no_translation' => 1 ) );
			if ( is_array( $languages ) ) {
				foreach ( $languages as $language ) {
					$slug = (string) ( $language['locale'] ?? $language['slug'] ?? '' );
					$url  = (string) ( $language['url'] ?? '' );
					if ( $slug && $url ) {
						$alternates[ $this->normalise( $slug ) ] = $url;
					}
				}
			}
		}

		// ── WPML ────────────────────────────────────────────────────────
		if ( ! $alternates && function_exists( 'icl_get_languages' ) ) {
			$languages = icl_get_languages( 'skip_missing=1' );
			if ( is_array( $languages ) ) {
				foreach ( $languages as $language ) {
					$slug = (string) ( $language['default_locale'] ?? $language['language_code'] ?? '' );
					$url  = (string) ( $language['url'] ?? '' );
					if ( $slug && $url ) {
						$alternates[ $this->normalise( $slug ) ] = $url;
					}
				}
			}
		}

		// ── TranslatePress ──────────────────────────────────────────────
		if ( ! $alternates && class_exists( 'TRP_Translate_Press' ) ) {
			$languages = (array) get_option( 'trp_settings', array() );
			$published = (array) ( $languages['publish-languages'] ?? array() );
			if ( count( $published ) > 1 && function_exists( 'trp_get_url_for_language' ) ) {
				foreach ( $published as $language ) {
					$url = trp_get_url_for_language( $language );
					if ( $url ) {
						$alternates[ $this->normalise( (string) $language ) ] = (string) $url;
					}
				}
			}
		}

		if ( count( $alternates ) > 1 ) {
			$from_ml = true;
			// The multilingual plugin's default language is the fallback.
			$default = $this->default_language();
			if ( $default && isset( $alternates[ $default ] ) ) {
				$alternates['x-default'] = $alternates[ $default ];
			}
		}

		// ── Regional editions (2.13.0) ──────────────────────────────────
		// Only where no multilingual plugin already describes the page: the
		// two do not mix.
		$from_regional = false;
		if ( ! $from_ml ) {
			$regional = $this->regional_alternates( $any_request );
			if ( $regional ) {
				$alternates    = $regional;
				$from_regional = true;
			}
		}

		/**
		 * Filters the hreflang alternates for the current page.
		 *
		 * The hook for a headless setup, or any multilingual plugin not
		 * detected above. Keys are language tags (en, en-za, af-za) and
		 * "x-default"; values are absolute URLs. Since 2.13.0 an x-default
		 * set here is kept (it used to be thrown away).
		 *
		 * @param array $alternates Language tag => URL.
		 */
		$alternates = (array) apply_filters( 'dfseo_hreflang_alternates', $alternates );

		// Clean the set: valid-looking tags, absolute URLs, no duplicates,
		// x-default last.
		$clean   = array();
		$default = '';
		foreach ( $alternates as $lang => $url ) {
			$url = trim( (string) $url );
			if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
				continue;
			}
			if ( 'x-default' === strtolower( trim( (string) $lang ) ) ) {
				$default = $url;
				continue;
			}
			$lang = $this->normalise( (string) $lang );
			if ( ! self::valid_lang( $lang ) ) {
				continue;
			}
			$clean[ $lang ] = $url;
		}
		// A set supplied through the filter, with no x-default of its own,
		// gets the site's own language as the fallback, as before 2.13.0.
		// Regional editions say for themselves whether they want one.
		if ( '' === $default && ! $from_regional ) {
			$own = $this->default_language();
			if ( '' !== $own && isset( $clean[ $own ] ) ) {
				$default = $clean[ $own ];
			}
		}
		if ( '' !== $default ) {
			$clean['x-default'] = $default;
		}

		return $clean;
	}

	/**
	 * Regional editions for this request: the front page always, other pages
	 * only when "same address on every edition" is switched on.
	 *
	 * @param bool $any_request Treat the request as the front page.
	 * @return array<string,string>
	 */
	private function regional_alternates( bool $any_request ): array {
		$set = self::editions();
		if ( count( $set['editions'] ) < 2 ) {
			return array();
		}

		$path = '';
		if ( ! $any_request ) {
			if ( is_front_page() && ! is_paged() ) {
				$path = '';
			} elseif ( $set['same_path'] && ! is_front_page() ) {
				$path = $this->current_relative_path();
				if ( '' === $path ) {
					return array();
				}
			} else {
				return array();
			}
		}

		$out = array();
		foreach ( $set['editions'] as $edition ) {
			$out[ $edition['lang'] ] = '' === $path ? $edition['url'] : trailingslashit( $edition['url'] ) . ltrim( $path, '/' );
		}
		if ( '' !== $set['x_default'] ) {
			$out['x-default'] = '' === $path ? $set['x_default'] : trailingslashit( $set['x_default'] ) . ltrim( $path, '/' );
		}
		return $out;
	}

	/**
	 * This page's canonical address relative to the site's home, e.g.
	 * "pricing/". '' when there is none to share.
	 *
	 * @return string
	 */
	private function current_relative_path(): string {
		$canonical = function_exists( 'dfseo' ) && isset( dfseo()->meta ) ? dfseo()->meta->get_canonical_url() : '';
		if ( '' === $canonical || ! self::under_site( $canonical, home_url( '/' ) ) ) {
			return '';
		}
		$path = (string) wp_parse_url( $canonical, PHP_URL_PATH );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $home && '/' !== $home && 0 === strpos( $path, rtrim( $home, '/' ) ) ) {
			$path = (string) substr( $path, strlen( rtrim( $home, '/' ) ) );
		}
		return ltrim( $path, '/' );
	}

	/**
	 * WordPress locales are en_ZA; hreflang wants en-ZA.
	 *
	 * Also drops the script subtag WordPress sometimes carries but hreflang
	 * has no use for, and lowercases throughout — hreflang is case-insensitive
	 * but mixed casing across a set looks like a mistake in Search Console.
	 */
	private function normalise( string $locale ): string {
		return self::normalise_lang( $locale );
	}

	/**
	 * See normalise().
	 *
	 * @since 2.13.0
	 *
	 * @param string $locale Locale or language tag.
	 * @return string
	 */
	public static function normalise_lang( string $locale ): string {
		$locale = str_replace( '_', '-', trim( $locale ) );
		$parts  = array_slice( explode( '-', $locale ), 0, 2 );
		return strtolower( implode( '-', array_filter( $parts ) ) );
	}

	/**
	 * A language ("en"), or a language and region ("en-za"), as hreflang
	 * accepts them.
	 *
	 * @since 2.13.0
	 *
	 * @param string $lang Normalised tag.
	 * @return bool
	 */
	public static function valid_lang( string $lang ): bool {
		return (bool) preg_match( '/^[a-z]{2,3}(-([a-z]{2}|[0-9]{3}|[a-z]{4}))?$/', $lang );
	}

	/** The site's own language, as an hreflang tag. */
	private function default_language(): string {
		if ( function_exists( 'pll_default_language' ) ) {
			$default = pll_default_language( 'locale' );
			if ( $default ) {
				return $this->normalise( (string) $default );
			}
		}
		if ( defined( 'ICL_LANGUAGE_CODE' ) && function_exists( 'apply_filters' ) ) {
			$default = apply_filters( 'wpml_default_language', null );
			if ( $default ) {
				return $this->normalise( (string) $default );
			}
		}
		return $this->normalise( (string) get_locale() );
	}

	// ─── Regional editions ─────────────────────────────────────────────────

	/**
	 * The regional editions as saved.
	 *
	 * @since 2.13.0
	 *
	 * @return array{editions:array<int,array{lang:string,url:string}>,x_default:string,same_path:bool}
	 */
	public static function editions(): array {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$list  = array();
		foreach ( (array) ( $saved['editions'] ?? array() ) as $row ) {
			if ( is_array( $row ) && ! empty( $row['lang'] ) && ! empty( $row['url'] ) ) {
				$list[] = array(
					'lang' => (string) $row['lang'],
					'url'  => (string) $row['url'],
				);
			}
		}
		return array(
			'editions'  => $list,
			'x_default' => (string) ( $saved['x_default'] ?? '' ),
			'same_path' => ! empty( $saved['same_path'] ),
		);
	}

	/**
	 * Validate and save the regional editions.
	 *
	 * Every site in a set must carry the same list, so the same input can be
	 * saved on each of them: this site has to be one of the editions (each
	 * edition must list itself), and its address is stored exactly as this
	 * site's own home address. An empty list switches regional editions off.
	 *
	 * @since 2.13.0
	 *
	 * @param array $input {
	 *     @type array       $editions  Rows of lang + url, or a lang => url map.
	 *     @type string|int  $x_default The URL or language tag of the fallback
	 *                                  edition ('' for none).
	 *     @type bool        $same_path Also tag pages at the same address on
	 *                                  every edition, not only the front page.
	 * }
	 * @return array|WP_Error The saved set, or what is wrong with it.
	 */
	public static function save_editions( array $input ) {
		$rows = (array) ( $input['editions'] ?? array() );
		$list = array();
		foreach ( $rows as $key => $row ) {
			if ( is_array( $row ) ) {
				$lang = (string) ( $row['lang'] ?? $row['hreflang'] ?? '' );
				$url  = (string) ( $row['url'] ?? $row['href'] ?? '' );
			} else {
				$lang = (string) $key;
				$url  = (string) $row;
			}
			$lang = trim( sanitize_text_field( $lang ) );
			$url  = trim( (string) esc_url_raw( trim( $url ), array( 'http', 'https' ) ) );
			if ( '' === $lang && '' === $url ) {
				continue; // A blank row on the settings screen.
			}
			$list[] = array(
				'lang' => $lang,
				'url'  => $url,
			);
		}

		if ( ! $list ) {
			if ( false !== get_option( self::OPTION, false ) ) {
				delete_option( self::OPTION );
				delete_transient( self::TWINS_KEY );
				DFSEO_Content::purge_page_caches_soon();
			}
			return self::editions();
		}

		$clean = array();
		$seen  = array();
		$self  = false;
		$home  = home_url( '/' );
		foreach ( $list as $row ) {
			$lang = self::normalise_lang( $row['lang'] );
			if ( 'x-default' === $lang ) {
				return new WP_Error( 'dfseo_editions_lang', __( 'x-default is not an edition of its own. List the editions by language and region, then choose which one is the x-default.', 'dadsfam-seo' ) );
			}
			if ( ! self::valid_lang( $lang ) ) {
				return new WP_Error(
					'dfseo_editions_lang',
					/* translators: %s: the language tag as typed. */
					sprintf( __( '"%s" is not a language tag hreflang understands. Use a language ("en"), or a language and country ("en-za").', 'dadsfam-seo' ), $row['lang'] )
				);
			}
			if ( isset( $seen[ $lang ] ) ) {
				return new WP_Error(
					'dfseo_editions_dupe',
					/* translators: %s: language tag. */
					sprintf( __( '"%s" is listed twice. Each language and country can point to one edition only.', 'dadsfam-seo' ), $lang )
				);
			}
			$url = $row['url'];
			if ( '' === $url || ! preg_match( '#^https?://[^/]+#i', $url ) ) {
				return new WP_Error(
					'dfseo_editions_url',
					/* translators: %s: language tag. */
					sprintf( __( 'The edition for "%s" needs a full web address, starting with https://.', 'dadsfam-seo' ), $lang )
				);
			}
			if ( self::same_site( $url, $home ) ) {
				$url  = $home; // This site, exactly as it states its own address.
				$self = true;
			} else {
				$url = self::root_url( $url );
			}
			$seen[ $lang ] = true;
			$clean[]       = array(
				'lang' => $lang,
				'url'  => $url,
			);
		}

		if ( count( $clean ) < 2 ) {
			return new WP_Error( 'dfseo_editions_too_few', __( 'Regional editions need at least two sites: this one and at least one other.', 'dadsfam-seo' ) );
		}
		if ( ! $self ) {
			return new WP_Error(
				'dfseo_editions_self',
				/* translators: %s: this site's address. */
				sprintf( __( 'This site (%s) has to be one of the editions. Google only trusts hreflang when every site in the set lists itself as well as the others.', 'dadsfam-seo' ), $home )
			);
		}

		// x-default: an edition's address (http/https and www aside) or an
		// edition's language tag.
		$x_in = isset( $input['x_default'] ) ? trim( (string) $input['x_default'] ) : '';
		$x    = '';
		if ( '' !== $x_in ) {
			foreach ( $clean as $row ) {
				if ( self::normalise_lang( $x_in ) === $row['lang'] || self::same_site( $x_in, $row['url'] ) ) {
					$x = $row['url'];
					break;
				}
			}
			if ( '' === $x ) {
				return new WP_Error( 'dfseo_editions_x_default', __( 'The x-default has to be one of the editions listed.', 'dadsfam-seo' ) );
			}
		}

		$saved = array(
			'editions'  => $clean,
			'x_default' => $x,
			'same_path' => ! empty( $input['same_path'] ),
		);
		// update_option() only does anything, and so only purges the page
		// cache (see DFSEO_Content::head_options()), when the set changed.
		if ( update_option( self::OPTION, $saved ) ) {
			delete_transient( self::TWINS_KEY );
		}
		// Regional editions are hreflang: make sure it is switched on.
		if ( '1' !== (string) get_option( 'dfseo_hreflang_enable', '1' ) ) {
			update_option( 'dfseo_hreflang_enable', '1' );
		}
		return self::editions();
	}

	/**
	 * Two addresses for the same site: the same host (www. aside) and the
	 * same home path, http or https.
	 *
	 * @param string $a URL.
	 * @param string $b URL.
	 * @return bool
	 */
	public static function same_site( string $a, string $b ): bool {
		return '' !== self::bare_host( $a ) && self::bare_host( $a ) === self::bare_host( $b ) && self::url_path( $a ) === self::url_path( $b );
	}

	/**
	 * Is this address on the site whose home is $home (the home itself, or
	 * any page under it)?
	 *
	 * @param string $url  URL.
	 * @param string $home The site's home URL.
	 * @return bool
	 */
	public static function under_site( string $url, string $home ): bool {
		if ( '' === self::bare_host( $url ) || self::bare_host( $url ) !== self::bare_host( $home ) ) {
			return false;
		}
		$base = self::url_path( $home );
		return '' === $base || self::url_path( $url ) === $base || 0 === strpos( self::url_path( $url ) . '/', $base . '/' );
	}

	/**
	 * Host in lower case, without "www.".
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function bare_host( string $url ): string {
		$h = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return 0 === strpos( $h, 'www.' ) ? substr( $h, 4 ) : $h;
	}

	/**
	 * Path without slashes at either end.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function url_path( string $url ): string {
		return trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	}

	/**
	 * Two addresses for the same page (scheme, case of the host and a
	 * trailing slash aside).
	 *
	 * @param string $a URL.
	 * @param string $b URL.
	 * @return bool
	 */
	public static function same_url( string $a, string $b ): bool {
		$norm = static function ( string $u ): string {
			$h = strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) );
			$p = trim( (string) wp_parse_url( $u, PHP_URL_PATH ), '/' );
			return $h . '/' . $p;
		};
		return '' !== $norm( $a ) && $norm( $a ) === $norm( $b );
	}

	/**
	 * An edition's address: scheme, host and path, ending in a slash.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function root_url( string $url ): string {
		$parts  = wp_parse_url( $url );
		$scheme = strtolower( (string) ( $parts['scheme'] ?? 'https' ) );
		$host   = strtolower( (string) ( $parts['host'] ?? '' ) );
		$port   = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
		$path   = trim( (string) ( $parts['path'] ?? '' ), '/' );
		return $scheme . '://' . $host . $port . '/' . ( '' !== $path ? $path . '/' : '' );
	}

	// ─── Do the other editions agree? ──────────────────────────────────────

	/**
	 * Read each other edition's front page and compare its hreflang tags with
	 * this site's. Google ignores the whole set unless every site carries the
	 * same one, and nothing else would notice when one side drifts.
	 *
	 * @since 2.13.0
	 *
	 * @param bool $refresh Read the other sites now instead of using the
	 *                      result kept from the last check (12 hours).
	 * @return array<int,array{url:string,status:string,theirs:array<string,string>}>
	 *         status: match, different, missing (no hreflang there), unreachable.
	 */
	public static function twin_report( bool $refresh = false ): array {
		$set = self::editions();
		if ( count( $set['editions'] ) < 2 ) {
			return array();
		}
		$ours = self::expected_front_set( $set );
		$sig  = md5( (string) wp_json_encode( $ours ) );

		$cached = get_transient( self::TWINS_KEY );
		if ( ! $refresh && is_array( $cached ) && ( $cached['sig'] ?? '' ) === $sig ) {
			return (array) $cached['report'];
		}

		$report = array();
		$home   = home_url( '/' );
		foreach ( $set['editions'] as $edition ) {
			if ( self::same_site( $edition['url'], $home ) ) {
				continue;
			}
			// A throwaway query argument and no-cache headers get past page
			// caches and CDNs: a copy cached before that site's editions were
			// saved showed no tags, and the check reported "missing" for an
			// hour after both sites were right (2.17.0).
			$response = wp_remote_get(
				add_query_arg( 'dfseo_twin', (string) time(), $edition['url'] ),
				array(
					'timeout'     => 10,
					'redirection' => 3,
					'headers'     => array(
						'Cache-Control' => 'no-cache',
						'Pragma'        => 'no-cache',
					),
					'user-agent'  => 'DadsFam SEO/' . DFSEO_VERSION . ' (regional editions check)',
				)
			);
			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				$report[] = array(
					'url'    => $edition['url'],
					'status' => 'unreachable',
					'theirs' => array(),
				);
				continue;
			}
			$theirs   = self::parse_hreflang( (string) wp_remote_retrieve_body( $response ) );
			$report[] = array(
				'url'    => $edition['url'],
				'status' => ! $theirs ? 'missing' : ( self::sets_match( $ours, $theirs ) ? 'match' : 'different' ),
				'theirs' => $theirs,
			);
		}

		// Agreement is re-checked twice a day; a problem every 15 minutes, so
		// the warning clears soon after the other site is put right (it was
		// an hour until 2.17.0).
		$all_match = ! array_filter(
			$report,
			static function ( $r ) {
				return 'match' !== $r['status'];
			}
		);
		set_transient(
			self::TWINS_KEY,
			array(
				'sig'    => $sig,
				'time'   => time(),
				'report' => $report,
			),
			$all_match ? 12 * HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS
		);
		return $report;
	}

	/**
	 * The last check of the other editions, without reading them again.
	 *
	 * @since 2.13.0
	 *
	 * @return array|null The report, or null when they have not been checked
	 *                    since the editions were last saved.
	 */
	public static function twin_report_cached(): ?array {
		$set = self::editions();
		if ( count( $set['editions'] ) < 2 ) {
			return null;
		}
		$cached = get_transient( self::TWINS_KEY );
		$sig    = md5( (string) wp_json_encode( self::expected_front_set( $set ) ) );
		return is_array( $cached ) && ( $cached['sig'] ?? '' ) === $sig ? (array) $cached['report'] : null;
	}

	/**
	 * The tags this site's front page should carry, language => URL.
	 *
	 * @param array $set Regional editions.
	 * @return array<string,string>
	 */
	public static function expected_front_set( array $set ): array {
		$out = array();
		foreach ( $set['editions'] as $edition ) {
			$out[ $edition['lang'] ] = $edition['url'];
		}
		if ( '' !== $set['x_default'] ) {
			$out['x-default'] = $set['x_default'];
		}
		return $out;
	}

	/**
	 * Every hreflang link in a page's head, language => URL.
	 *
	 * @param string $html Page.
	 * @return array<string,string>
	 */
	public static function parse_hreflang( string $html ): array {
		$head = false !== stripos( $html, '</head>' ) ? substr( $html, 0, (int) stripos( $html, '</head>' ) ) : $html;
		$out  = array();
		if ( preg_match_all( '#<link\b[^>]*>#i', $head, $links ) ) {
			foreach ( $links[0] as $tag ) {
				if ( ! preg_match( '#\brel\s*=\s*["\']?alternate#i', $tag )
					|| ! preg_match( '#\bhreflang\s*=\s*["\']([^"\']+)["\']#i', $tag, $l )
					|| ! preg_match( '#\bhref\s*=\s*["\']([^"\']+)["\']#i', $tag, $h ) ) {
					continue;
				}
				$lang         = 'x-default' === strtolower( $l[1] ) ? 'x-default' : self::normalise_lang( $l[1] );
				$out[ $lang ] = html_entity_decode( $h[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
		}
		return $out;
	}

	/**
	 * Same languages, pointing at the same addresses.
	 *
	 * @param array $a Set.
	 * @param array $b Set.
	 * @return bool
	 */
	public static function sets_match( array $a, array $b ): bool {
		if ( count( $a ) !== count( $b ) ) {
			return false;
		}
		foreach ( $a as $lang => $url ) {
			if ( ! isset( $b[ $lang ] ) || ! self::same_url( (string) $url, (string) $b[ $lang ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * A set written out for people: "en → https://…, x-default → https://…".
	 *
	 * @param array $set Language => URL.
	 * @return string
	 */
	public static function describe( array $set ): string {
		$parts = array();
		foreach ( $set as $lang => $url ) {
			$parts[] = $lang . ' → ' . $url;
		}
		return implode( ', ', $parts );
	}
}
