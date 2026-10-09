<?php
/**
 * Live index check — the SEO Brain reads every page in the sitemap the way
 * Google does, a few at a time, and keeps the sitemap honest.
 *
 * A sitemap is the list of pages you ask Google to index. Search Console
 * reports every page in it that answers "noindex" (from a theme, WooCommerce,
 * a membership or forum plugin — anything), that has moved, or that is
 * missing. DadsFam SEO can only see its own settings, so before 2.13.0 those
 * pages stayed in the sitemap and the errors piled up.
 *
 * Each background run loads up to three pages from the sitemap, the way a
 * search engine does: no login, no cookies, past any page cache. A page that
 * answers "noindex", redirects elsewhere, or is gone (404/410) is left out of
 * the sitemap, the keyword counts and the Brain's fixes — and goes straight
 * back in when a later check finds it indexable again. A page that could not
 * be read (server error, firewall, timeout) is never left out on that alone.
 *
 * Guard rail: if the homepage itself, or half or more of the pages checked
 * in a pass, answer "noindex" or the same redirect, that is a site-wide
 * condition (a coming-soon mode, an http/https or www mismatch) — nothing is
 * left out, and the Brain raises an alert instead.
 *
 * @package DadsFam_SEO
 * @since   2.13.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stateless runner over one stored record.
 */
final class DFSEO_Live_Check {

	/** Stored state (not autoloaded). */
	const OPT = 'dfseo_live_check';

	/** Pages read per background run, at most. */
	const PER_RUN = 5;

	/** Seconds to wait for one page. */
	const TIMEOUT = 6;

	/**
	 * What the page doctor reports (2.15.0), most serious first: conflicts in
	 * the HTML a page really sends, which no settings screen can see.
	 */
	const DOCTOR_CODES = array( 'other_seo', 'canonical_other', 'canonical_many', 'canonical_none', 'title_many', 'title_none', 'robots_many', 'desc_many', 'schema_dupe', 'og_many' );

	/** Schema types a page should describe once. */
	const ONCE_TYPES = array( 'Product', 'Organization', 'LocalBusiness', 'WebSite', 'BreadcrumbList', 'FAQPage', 'Article', 'BlogPosting', 'NewsArticle', 'Recipe', 'Event', 'HowTo' );

	/** Other SEO tools, by the comment they leave in a page's head. */
	const OTHER_SEO = array(
		'Yoast SEO'         => '/<!--[^>]*Yoast SEO/i',
		'Rank Math'         => '/<!--[^>]*Rank Math/i',
		'All in One SEO'    => '/<!--[^>]*All in One SEO/i',
		'The SEO Framework' => '/<!--[^>]*The SEO Framework/i',
		'SEOPress'          => '/<!--[^>]*SEOPress/i',
		'Squirrly SEO'      => '/<!--[^>]*Squirrly/i',
	);

	/** Memo for this request. */
	private static ?array $memo = null;

	/**
	 * The stored record.
	 *
	 * @return array{cursor:int,results:array,pass:array,passes:int,sitewide:string,checked:int,last:int}
	 */
	public static function data(): array {
		if ( null !== self::$memo ) {
			return self::$memo;
		}
		$d          = get_option( self::OPT, array() );
		$d          = is_array( $d ) ? $d : array();
		self::$memo = array_merge(
			array(
				'cursor'   => 0,          // Last post ID checked in this pass.
				'results'  => array(),    // Problems only, by post ID: status code, reason, redirect target, time.
				'pass'     => array(      // Running totals for the current pass.
					'checked'  => 0,
					'noindex'  => 0,
					'redirect' => 0,
				),
				'passes'   => 0,
				'recheck'  => array(),    // Post IDs to read first (saved since their last check).
				'sitewide' => '',         // Empty, or the site-wide finding: noindex or redirect.
				'home'     => '',         // Homepage verdict at its last check.
				'doctor'   => array(),    // Page doctor (2.15.0): post ID (0 = homepage) => code => detail.
				'checked'  => 0,          // Pages read, ever.
				'last'     => 0,          // Time of the last check.
			),
			$d
		);
		return self::$memo;
	}

	/**
	 * Save the record.
	 *
	 * @param array $d Record.
	 * @return void
	 */
	private static function save( array $d ): void {
		self::$memo = $d;
		update_option( self::OPT, $d, false );
	}

	/**
	 * Forget everything (settings changed in a way that makes old verdicts
	 * meaningless, or on request).
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$memo = null;
		delete_option( self::OPT );
	}

	/**
	 * Read the next few pages of the sitemap.
	 *
	 * @param float $deadline microtime() to stop at.
	 * @return int Pages read.
	 */
	public static function run( float $deadline ): int {
		if ( '1' !== (string) get_option( 'blog_public', '1' ) ) {
			return 0; // The whole site already asks search engines to stay away.
		}
		$d      = self::data();
		$done   = 0;
		$before = self::excluded_ids();

		// The homepage first in every pass: it decides whether a "noindex"
		// is the page's or the whole site's.
		if ( 0 === (int) $d['cursor'] ) {
			$home      = self::read( home_url( '/' ), DFSEO_Content::front_page_id() );
			$d['home'] = $home['noindex'] ? 'noindex' : ( $home['redirect'] ? 'redirect' : ( 200 === $home['code'] ? 'ok' : 'unreachable' ) );
			self::file_doctor( $d, 0, $home );
			$d['pass'] = array(
				'checked'  => 0,
				'noindex'  => 0,
				'redirect' => 0,
			);
			++$done;
		}

		while ( $done < self::PER_RUN && microtime( true ) + 1.0 < $deadline ) {
			// Pages saved since they were last read go first, so a page that
			// was fixed is back in the sitemap within the hour, not a pass later.
			$recheck = (array) $d['recheck'];
			if ( $recheck ) {
				$rid          = (int) array_shift( $recheck );
				$d['recheck'] = $recheck;
				$d['results'] = self::check_one( $rid, $d['results'], $d );
				++$done;
				continue;
			}
			$ids = self::next_ids( (int) $d['cursor'], 1 );
			if ( ! $ids ) {
				// A full pass: decide whether what was found is site-wide.
				$d['sitewide'] = self::sitewide_verdict( $d );
				$d['cursor']   = 0;
				++$d['passes'];
				break;
			}
			$id           = (int) $ids[0];
			$d['results'] = self::check_one( $id, $d['results'], $d );
			++$done;
			$d['cursor'] = $id;
			$d['last']   = time();
		}

		// Results for pages that are gone, or no longer in the sitemap, go.
		if ( $d['results'] ) {
			$alive = array_flip( self::candidate_ids( array_keys( $d['results'] ) ) );
			foreach ( array_keys( $d['results'] ) as $id ) {
				if ( ! isset( $alive[ (int) $id ] ) ) {
					unset( $d['results'][ $id ] );
				}
			}
		}
		$doc = array_filter( array_map( 'intval', array_keys( (array) $d['doctor'] ) ) );
		if ( $doc ) {
			$alive = array_flip( self::candidate_ids( $doc ) );
			foreach ( $doc as $id ) {
				if ( ! isset( $alive[ $id ] ) ) {
					unset( $d['doctor'][ $id ] );
				}
			}
		}
		// Mid-pass, the homepage alone can already show a site-wide problem,
		// and its recovery can clear one.
		if ( 'noindex' === $d['home'] || 'redirect' === $d['home'] ) {
			$d['sitewide'] = $d['home'];
		} elseif ( 'ok' === $d['home'] && '' !== $d['sitewide'] && $d['pass']['checked'] >= 5
			&& ( $d['pass']['noindex'] + $d['pass']['redirect'] ) * 2 < $d['pass']['checked'] ) {
			$d['sitewide'] = ''; // The homepage is back and most pages are fine.
		}

		self::save( $d );
		// The sitemap only needs rebuilding when what it leaves out changed.
		$after = self::excluded_ids();
		sort( $before );
		sort( $after );
		if ( $before !== $after ) {
			DFSEO_Sitemap::bust_cache();
		}
		return $done;
	}

	/**
	 * Read one page and file the verdict.
	 *
	 * @param int   $id      Post ID.
	 * @param array $results Verdicts so far (problems only).
	 * @param array $d       Record (pass totals are updated).
	 * @return array Verdicts.
	 */
	private static function check_one( int $id, array $results, array &$d ): array {
		$url = (string) get_permalink( $id );
		if ( '' === $url || ! self::candidate_ids( array( $id ) ) ) {
			unset( $results[ $id ] );
			return $results;
		}
		$r = self::read( $url, $id );
		++$d['pass']['checked'];
		++$d['checked'];
		self::file_doctor( $d, $id, $r );
		$why = '';
		if ( $r['noindex'] ) {
			$why = 'noindex';
			++$d['pass']['noindex'];
		} elseif ( $r['redirect'] ) {
			$why = 'redirect';
			++$d['pass']['redirect'];
		} elseif ( in_array( $r['code'], array( 404, 410 ), true ) ) {
			$why = 'gone';
		} elseif ( 200 !== $r['code'] ) {
			$why = 'unreachable';
		}
		if ( '' === $why ) {
			unset( $results[ $id ] );
		} else {
			$results[ $id ] = array(
				'code' => (int) $r['code'],
				'why'  => $why,
				'to'   => (string) $r['location'],
				'time' => time(),
			);
		}
		return $results;
	}

	/**
	 * A page was saved: read it again first on the next run.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function queue_recheck( $post_id ): void {
		$post_id = (int) $post_id;
		if ( $post_id < 1 || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$d = self::data();
		if ( ! isset( $d['results'][ $post_id ] ) || in_array( $post_id, (array) $d['recheck'], true ) ) {
			return; // Only pages with a problem on file need an early look.
		}
		$d['recheck'][] = $post_id;
		$d['recheck']   = array_slice( array_values( array_unique( array_map( 'intval', (array) $d['recheck'] ) ) ), -50 );
		self::save( $d );
	}

	/**
	 * A whole pass looked at: is a problem the pages' or the site's?
	 *
	 * @param array $d Record.
	 * @return string '', 'noindex' or 'redirect'.
	 */
	private static function sitewide_verdict( array $d ): string {
		$p = (array) $d['pass'];
		if ( 'noindex' === $d['home'] || ( $p['checked'] >= 4 && $p['noindex'] * 2 >= $p['checked'] ) ) {
			return 'noindex';
		}
		if ( 'redirect' === $d['home'] || ( $p['checked'] >= 4 && $p['redirect'] * 2 >= $p['checked'] ) ) {
			return 'redirect';
		}
		return '';
	}

	/**
	 * Keep what the page doctor found on a page (only problems are kept).
	 *
	 * @param array $d  Record (changed in place).
	 * @param int   $id Post ID, or 0 for the homepage.
	 * @param array $r  What read() returned.
	 * @return void
	 */
	private static function file_doctor( array &$d, int $id, array $r ): void {
		$d['doctor'] = (array) ( $d['doctor'] ?? array() );
		if ( 200 !== (int) $r['code'] || ! empty( $r['noindex'] ) ) {
			return; // Nothing new learned; a page that does not load keeps its old findings.
		}
		if ( empty( $r['issues'] ) ) {
			unset( $d['doctor'][ $id ] );
			return;
		}
		$d['doctor'][ $id ] = array_merge( (array) $r['issues'], array( '_time' => time() ) );
	}

	/**
	 * What the page doctor found, by problem: the pages (0 = homepage) and
	 * one example of what was seen.
	 *
	 * @return array<string,array{pages:int[],example:string}>
	 */
	public static function doctor(): array {
		$out = array();
		foreach ( (array) ( self::data()['doctor'] ?? array() ) as $id => $issues ) {
			foreach ( (array) $issues as $code => $detail ) {
				if ( '_time' === $code || ! in_array( $code, self::DOCTOR_CODES, true ) ) {
					continue;
				}
				if ( ! isset( $out[ $code ] ) ) {
					$out[ $code ] = array(
						'pages'   => array(),
						'example' => (string) $detail,
					);
				}
				$out[ $code ]['pages'][] = (int) $id;
			}
		}
		uksort(
			$out,
			static function ( $a, $b ) {
				return array_search( $a, self::DOCTOR_CODES, true ) <=> array_search( $b, self::DOCTOR_CODES, true );
			}
		);
		return $out;
	}

	/**
	 * The page doctor: what a page's HTML really says to search engines,
	 * beyond noindex — two titles or canonical tags, a canonical tag that
	 * points somewhere else, another SEO tool's tags, the same schema twice.
	 * Themes and other plugins cause these, and no settings screen shows them.
	 *
	 * @param string $html    The page.
	 * @param string $url     Its address.
	 * @param int    $post_id Its post, for a canonical set on purpose.
	 * @return array<string,string> Problem code => what was seen.
	 */
	public static function inspect( string $html, string $url, int $post_id = 0 ): array {
		$out  = array();
		$end  = stripos( $html, '</head>' );
		$head = false !== $end ? substr( $html, 0, (int) $end ) : substr( $html, 0, 200000 );
		// Comments in the head are where other SEO tools sign their work.
		foreach ( self::OTHER_SEO as $name => $pattern ) {
			if ( preg_match( $pattern, $head ) ) {
				$out['other_seo'] = isset( $out['other_seo'] ) ? $out['other_seo'] . ', ' . $name : $name;
			}
		}
		$head = (string) preg_replace( '/<!--.*?-->/s', '', $head ); // Commented-out tags do not count.

		// Canonical.
		$hrefs = array();
		if ( preg_match_all( '#<link\b[^>]*\brel\s*=\s*["\']?canonical\b[^>]*>#i', $head, $m ) ) {
			foreach ( $m[0] as $tag ) {
				if ( preg_match( '#\bhref\s*=\s*["\']([^"\']+)["\']#i', $tag, $h ) ) {
					$hrefs[] = html_entity_decode( $h[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				}
			}
		}
		if ( ! $hrefs ) {
			$out['canonical_none'] = '';
		} else {
			$distinct = array();
			foreach ( $hrefs as $href ) {
				$distinct[ untrailingslashit( strtolower( (string) preg_replace( '/[?#].*$/', '', $href ) ) ) ] = $href;
			}
			if ( count( $distinct ) > 1 ) {
				$out['canonical_many'] = implode( ' | ', array_slice( array_values( $distinct ), 0, 3 ) );
			} elseif ( ! self::same_page( $hrefs[0], $url ) && ( $post_id <= 0 || '' === (string) get_post_meta( $post_id, '_dfseo_canonical', true ) ) ) {
				$out['canonical_other'] = $hrefs[0];
			}
		}

		// <title>.
		$titles = preg_match_all( '#<title\b[^>]*>#i', (string) preg_replace( '#<svg\b.*?</svg>#is', '', $head ) );
		if ( 0 === $titles ) {
			$out['title_none'] = '';
		} elseif ( $titles > 1 ) {
			$out['title_many'] = (string) $titles;
		}

		// Meta tags that must appear once.
		$metas = array(
			'robots'      => array(),
			'description' => array(),
			'og:title'    => array(),
		);
		if ( preg_match_all( '#<meta\b[^>]*>#i', $head, $tags ) ) {
			foreach ( $tags[0] as $tag ) {
				if ( ! preg_match( '#\b(?:name|property)\s*=\s*["\']?(robots|description|og:title)["\'\s>/]#i', $tag, $n ) ) {
					continue;
				}
				$content                                  = preg_match( '#\bcontent\s*=\s*["\']([^"\']*)["\']#i', $tag, $c ) ? trim( $c[1] ) : '';
				$metas[ strtolower( $n[1] ) ][ $content ] = true;
			}
		}
		if ( count( $metas['robots'] ) > 1 ) {
			$out['robots_many'] = implode( ' | ', array_keys( $metas['robots'] ) );
		}
		if ( count( $metas['description'] ) > 1 ) {
			$out['desc_many'] = (string) count( $metas['description'] );
		}
		if ( count( $metas['og:title'] ) > 1 ) {
			$out['og_many'] = (string) count( $metas['og:title'] );
		}

		// The same thing described twice in structured data (anywhere on the
		// page: some plugins print theirs in the footer). Only top-level
		// nodes count — a brand or seller inside a product is not a second
		// organisation.
		$seen = array();
		if ( preg_match_all( '#<script\b[^>]*type\s*=\s*["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', substr( $html, 0, 2000000 ), $blocks ) ) {
			foreach ( $blocks[1] as $json ) {
				$data = json_decode( html_entity_decode( trim( $json ), ENT_NOQUOTES, 'UTF-8' ), true );
				if ( ! is_array( $data ) ) {
					$data = json_decode( trim( $json ), true );
				}
				if ( ! is_array( $data ) ) {
					continue;
				}
				$nodes = isset( $data['@graph'] ) && is_array( $data['@graph'] ) ? $data['@graph'] : ( array_keys( $data ) === range( 0, count( $data ) - 1 ) ? $data : array( $data ) );
				foreach ( $nodes as $node ) {
					foreach ( (array) ( is_array( $node ) ? ( $node['@type'] ?? array() ) : array() ) as $type ) {
						if ( in_array( (string) $type, self::ONCE_TYPES, true ) ) {
							$seen[ (string) $type ] = ( $seen[ (string) $type ] ?? 0 ) + 1;
						}
					}
				}
			}
		}
		$dupes = array_keys(
			array_filter(
				$seen,
				static function ( $n ) {
					return $n > 1;
				}
			)
		);
		if ( $dupes ) {
			$out['schema_dupe'] = implode( ', ', $dupes );
		}
		return $out;
	}

	/**
	 * Load one page as a search engine would and read what it says.
	 *
	 * @param string $url     Page.
	 * @param int    $post_id Its post (0 when not known), for the page doctor.
	 * @return array{code:int,noindex:bool,redirect:bool,location:string,issues:array}
	 */
	public static function read( string $url, int $post_id = 0 ): array {
		$response = wp_remote_get(
			add_query_arg( 'dfseo_check', (string) time(), $url ),
			array(
				'timeout'     => self::TIMEOUT,
				'redirection' => 0,
				'sslverify'   => false, // Our own page; staging sites often have self-signed certificates.
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
				'user-agent'  => 'DadsFam SEO/' . DFSEO_VERSION . ' (index check)',
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'code'     => 0,
				'noindex'  => false,
				'redirect' => false,
				'location' => '',
				'issues'   => array(),
			);
		}
		$code     = (int) wp_remote_retrieve_response_code( $response );
		$location = (string) wp_remote_retrieve_header( $response, 'location' );
		$header   = wp_remote_retrieve_header( $response, 'x-robots-tag' );
		$header   = is_array( $header ) ? implode( ',', $header ) : (string) $header;
		$noindex  = self::says_noindex( $header );
		$issues   = array();
		if ( ! $noindex && 200 === $code ) {
			$body    = (string) wp_remote_retrieve_body( $response );
			$noindex = self::page_says_noindex( $body );
			if ( ! $noindex ) {
				$issues = self::inspect( $body, $url, $post_id );
			}
		}
		// A redirect to the very same page (only the cache-busting query
		// string differs, or a trailing slash) is not a move.
		$moved = $code >= 300 && $code < 400 && '' !== $location && ! self::same_page( $location, $url );
		return array(
			'code'     => $code,
			'noindex'  => $noindex,
			'redirect' => $moved,
			'location' => $moved ? $location : '',
			'issues'   => $issues,
		);
	}

	/**
	 * Does a robots value say noindex (for every crawler, or for Google)?
	 *
	 * "googlebot: noindex" counts; a rule for another named bot does not.
	 *
	 * @param string $value Header or meta content.
	 * @return bool
	 */
	public static function says_noindex( string $value ): bool {
		$value = strtolower( $value );
		if ( false === strpos( $value, 'noindex' ) && false === strpos( $value, 'none' ) ) {
			return false;
		}
		foreach ( preg_split( '/\s*,\s*(?=[a-z-]+\s*:)|\s*;\s*/', $value ) as $part ) {
			$part = trim( (string) $part );
			$bot  = '';
			if ( preg_match( '/^([a-z0-9_-]+)\s*:\s*(.*)$/', $part, $m ) && ! in_array( $m[1], array( 'unavailable_after', 'max-snippet', 'max-image-preview', 'max-video-preview' ), true ) ) {
				$bot  = $m[1];
				$part = $m[2];
			}
			if ( '' !== $bot && 'googlebot' !== $bot ) {
				continue;
			}
			if ( preg_match( '/(^|[\s,])(noindex|none)([\s,]|$)/', $part ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Does a page's head carry a robots or googlebot meta tag with noindex?
	 *
	 * @param string $html Page.
	 * @return bool
	 */
	public static function page_says_noindex( string $html ): bool {
		$head = false !== stripos( $html, '</head>' ) ? substr( $html, 0, (int) stripos( $html, '</head>' ) ) : substr( $html, 0, 200000 );
		if ( ! preg_match_all( '#<meta\b[^>]*>#i', $head, $tags ) ) {
			return false;
		}
		foreach ( $tags[0] as $tag ) {
			if ( ! preg_match( '#\bname\s*=\s*["\']?(robots|googlebot)["\'\s>/]#i', $tag ) ) {
				continue;
			}
			if ( preg_match( '#\bcontent\s*=\s*["\']([^"\']*)["\']#i', $tag, $c ) && self::says_noindex( $c[1] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Two addresses for the same page: same host (www. aside), same path
	 * (trailing slash aside), query strings ignored.
	 *
	 * @param string $a URL.
	 * @param string $b URL.
	 * @return bool
	 */
	private static function same_page( string $a, string $b ): bool {
		// Scheme and host count: a redirect from http to https, or to or
		// from www, means the site's own address is wrong — a real finding.
		$norm = static function ( string $u ): string {
			return strtolower( (string) wp_parse_url( $u, PHP_URL_SCHEME ) . '://' . (string) wp_parse_url( $u, PHP_URL_HOST ) ) . '/' . trim( (string) wp_parse_url( $u, PHP_URL_PATH ), '/' );
		};
		$pa   = wp_parse_url( $a );
		if ( empty( $pa['host'] ) ) {
			$a = home_url( '/' . ltrim( $a, '/' ) ); // A relative Location header.
		}
		return $norm( $a ) === $norm( $b );
	}

	// ─── What gets checked, and what is left out ───────────────────────────

	/**
	 * The pages the sitemap would list, before this check's own verdicts:
	 * published content of the sitemap's post types, not set to noindex
	 * here, not password-protected, not hand-excluded, not cart/checkout.
	 *
	 * @param int[] $only Limit to these IDs ([] for no limit).
	 * @param int   $after Only IDs above this.
	 * @param int   $limit Most IDs to return (0 for all).
	 * @return int[]
	 */
	public static function candidate_ids( array $only = array(), int $after = 0, int $limit = 0 ): array {
		global $wpdb;
		$types = DFSEO_Sitemap::post_types();
		if ( ! $types ) {
			return array();
		}
		$skip = array_values(
			array_unique(
				array_merge(
					array_filter( array_map( 'intval', (array) get_option( 'dfseo_sitemap_exclude_ids', array() ) ) ),
					DFSEO_Content::system_page_ids()
				)
			)
		);
		$skip = $skip ? $skip : array( 0 );
		$in_t = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$in_s = implode( ', ', array_fill( 0, count( $skip ), '%d' ) );
		$sql  = "SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_dfseo_noindex'
			WHERE p.post_status = 'publish' AND p.post_password = '' AND p.post_type IN ($in_t) AND p.ID NOT IN ($in_s) AND p.ID > %d
			AND ( m.meta_id IS NULL OR m.meta_value != '1' )";
		$args = array_merge( $types, $skip, array( $after ) );
		if ( $only ) {
			$only = array_values( array_filter( array_map( 'intval', $only ) ) );
			$sql .= ' AND p.ID IN (' . implode( ', ', array_fill( 0, count( $only ), '%d' ) ) . ')';
			$args = array_merge( $args, $only );
		}
		$sql .= ' ORDER BY p.ID ASC';
		if ( $limit > 0 ) {
			$sql   .= ' LIMIT %d';
			$args[] = $limit;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- background walk; every list is placeholders, prepared here.
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( $sql, $args ) ) );
	}

	/**
	 * The next pages to read.
	 *
	 * @param int $after Last ID read.
	 * @param int $n     How many.
	 * @return int[]
	 */
	private static function next_ids( int $after, int $n ): array {
		return self::candidate_ids( array(), $after, $n );
	}

	/**
	 * Pages to leave out of the sitemap and the counts: the live page says
	 * noindex, has moved, or is gone. None while a site-wide condition holds.
	 *
	 * @return int[]
	 */
	public static function excluded_ids(): array {
		$d = self::data();
		// Nothing is left out during a site-wide condition, or while the
		// Brain is not learning (nothing would re-check the pages, and a
		// verdict must never outlive the checks that keep it true).
		if ( '' !== $d['sitewide'] || ( class_exists( 'DFSEO_Brain' ) && empty( DFSEO_Brain::settings()['learning'] ) ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) $d['results'] as $id => $r ) {
			if ( in_array( $r['why'] ?? '', array( 'noindex', 'redirect', 'gone' ), true ) ) {
				$out[] = (int) $id;
			}
		}
		/**
		 * Filters the pages the live index check leaves out of the sitemap.
		 *
		 * @since 2.13.0
		 *
		 * @param int[] $out Post IDs.
		 */
		return array_values( array_filter( array_map( 'intval', (array) apply_filters( 'dfseo_live_check_excluded', $out ) ) ) );
	}

	/**
	 * Pages found with each kind of problem, for the audit and the Brain.
	 *
	 * @return array{noindex:int[],redirect:int[],gone:int[],unreachable:int[]}
	 */
	public static function problems(): array {
		$out = array(
			'noindex'     => array(),
			'redirect'    => array(),
			'gone'        => array(),
			'unreachable' => array(),
		);
		foreach ( (array) self::data()['results'] as $id => $r ) {
			$why = (string) ( $r['why'] ?? '' );
			if ( isset( $out[ $why ] ) ) {
				$out[ $why ][] = (int) $id;
			}
		}
		return $out;
	}
}
