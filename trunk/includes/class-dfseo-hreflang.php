<?php
/**
 * hreflang — tells search engines which language and region each version of a
 * page is for.
 *
 * Without it, a site running Polylang, WPML or TranslatePress serves several
 * near-identical URLs per page and search engines have to guess which one to
 * show to whom. They frequently guess wrong, or treat the set as duplicate
 * content and pick one arbitrarily. Every serious competitor emits these tags;
 * DadsFam SEO did not, which was the single biggest gap for any site serving
 * more than one language.
 *
 * Detects Polylang, WPML and TranslatePress automatically. Sites using
 * anything else — or hand-managed regional domains — can supply their own
 * alternates through the `dfseo_hreflang_alternates` filter.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_Hreflang {

	public function __construct() {
		// After the canonical (wp_head @1) so the two read together in source.
		add_action( 'wp_head', [ $this, 'output' ], 2 );
	}

	public function output(): void {
		if ( get_option( 'dfseo_hreflang_enable', '1' ) !== '1' ) {
			return;
		}
		if ( is_404() || is_search() ) {
			return;
		}

		$alternates = $this->collect();
		if ( count( $alternates ) < 2 ) {
			// One language is not a language set. Emitting a lone hreflang
			// pointing at itself is noise, and Google reports it as an error.
			return;
		}

		foreach ( $alternates as $lang => $url ) {
			printf(
				'<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
				esc_attr( $lang ),
				esc_url( $url )
			);
		}

		// x-default marks the fallback for visitors whose language matches
		// nothing in the set. The site's own default language is the honest
		// answer; without it, search engines pick one for you.
		$default = $this->default_language();
		if ( $default && isset( $alternates[ $default ] ) ) {
			printf(
				'<link rel="alternate" hreflang="x-default" href="%s" />' . "\n",
				esc_url( $alternates[ $default ] )
			);
		}
	}

	/**
	 * Build the language => URL map for the current page.
	 *
	 * @return array<string, string>
	 */
	private function collect(): array {
		$alternates = [];

		// ── Polylang ────────────────────────────────────────────────────
		if ( function_exists( 'pll_the_languages' ) && function_exists( 'pll_home_url' ) ) {
			$languages = pll_the_languages( [ 'raw' => 1, 'hide_if_no_translation' => 1 ] );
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
			$languages = (array) get_option( 'trp_settings', [] );
			$published = (array) ( $languages['publish-languages'] ?? [] );
			if ( count( $published ) > 1 && function_exists( 'trp_get_url_for_language' ) ) {
				foreach ( $published as $language ) {
					$url = trp_get_url_for_language( $language );
					if ( $url ) {
						$alternates[ $this->normalise( (string) $language ) ] = (string) $url;
					}
				}
			}
		}

		/**
		 * Filters the hreflang alternates for the current page.
		 *
		 * The hook for regional domains, a headless setup, or any multilingual
		 * plugin not detected above. Keys are language tags (en, en-za,
		 * af-za); values are absolute URLs.
		 *
		 * @param array $alternates Language tag => URL.
		 */
		$alternates = (array) apply_filters( 'dfseo_hreflang_alternates', $alternates );

		// Clean the set: valid-looking tags, absolute URLs, no duplicates.
		$clean = [];
		foreach ( $alternates as $lang => $url ) {
			$lang = $this->normalise( (string) $lang );
			$url  = trim( (string) $url );
			if ( '' === $lang || '' === $url ) continue;
			if ( ! preg_match( '/^[a-z]{2,3}(-[a-z0-9]{2,8})?$/i', $lang ) ) continue;
			if ( ! preg_match( '#^https?://#i', $url ) ) continue;
			$clean[ $lang ] = $url;
		}

		return $clean;
	}

	/**
	 * WordPress locales are en_ZA; hreflang wants en-ZA.
	 *
	 * Also drops the script subtag WordPress sometimes carries but hreflang
	 * has no use for, and lowercases throughout — hreflang is case-insensitive
	 * but mixed casing across a set looks like a mistake in Search Console.
	 */
	private function normalise( string $locale ): string {
		$locale = str_replace( '_', '-', trim( $locale ) );
		$parts  = array_slice( explode( '-', $locale ), 0, 2 );
		return strtolower( implode( '-', array_filter( $parts ) ) );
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
}
