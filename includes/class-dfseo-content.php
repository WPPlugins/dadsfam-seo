<?php
/**
 * Content rules shared by scoring, sitemaps, robots, the audit and the Brain.
 *
 * Before 2.13.0 each of those decided for itself which content counted, and
 * they disagreed. The scorer scored every post type there is, so private
 * records (registrations, invoices, menu items, Customizer drafts) dragged
 * the site average down; the sitemap listed WooCommerce's cart and checkout,
 * which WooCommerce itself tells Google not to index; "noindex tag archives"
 * knew about post tags but not product tags. One class now answers each of
 * those questions once, so every part of the plugin gives the same answer.
 *
 * @package DadsFam_SEO
 * @since   2.13.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stateless helpers. All methods are static.
 */
final class DFSEO_Content {

	/** Statuses whose pages the public can see now or soon. */
	const SCORABLE_STATUSES = array( 'publish', 'future' );

	/** Transient holding the theme-built front page as visitors see it. */
	const FRONT_HTML_KEY = 'dfseo_front_render';

	/**
	 * A static front page with fewer words than this in the editor is
	 * probably laid out by the theme, so it is judged by what it renders.
	 */
	const FRONT_MIN_WORDS = 80;

	/** Memoised scorable post types for this request. */
	private static ?array $types = null;

	/**
	 * Keep the memo honest when post types change, and drop the cached front
	 * page when the theme or its settings change.
	 */
	public static function init(): void {
		add_action( 'registered_post_type', array( __CLASS__, 'forget_types' ) );
		add_action( 'unregistered_post_type', array( __CLASS__, 'forget_types' ) );
		// A different theme or a different homepage: the copy on file is of
		// something else. Customizer changes and updates: it is probably close,
		// so it is kept until it has been read again.
		foreach ( array( 'after_switch_theme', 'update_option_page_on_front', 'update_option_show_on_front' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'forget_front_page' ) );
		}
		foreach ( array( 'customize_save_after', 'upgrader_process_complete' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'expire_front_page' ) );
		}
		// The front page itself was saved: read it afresh soon, never during
		// the save (paused for the save_post hooks only).
		add_action( 'save_post', array( __CLASS__, 'forget_front_page_on_save' ), 5 );
		// A page was added, changed or removed: look for app pages again (2.17.0).
		add_action( 'save_post_page', array( __CLASS__, 'forget_app_pages' ) );
		add_action( 'deleted_post', array( __CLASS__, 'forget_app_pages' ) );
		add_action( 'activated_plugin', array( __CLASS__, 'forget_app_pages' ) );
		add_action( 'deactivated_plugin', array( __CLASS__, 'forget_app_pages' ) );
		add_action( 'save_post', array( __CLASS__, 'resume_fetch' ), 999 );
		add_action( 'dfseo_refresh_front_page', array( __CLASS__, 'refresh_front_page' ) );
		// A page with a problem on file was saved: the live check reads it first.
		add_action( 'save_post', array( 'DFSEO_Live_Check', 'queue_recheck' ), 40 );
		// A setting that changes what every page's head says: cached pages
		// must not go on saying the old thing.
		foreach ( self::head_options() as $option ) {
			add_action( "update_option_{$option}", array( __CLASS__, 'purge_page_caches_soon' ) );
		}
	}

	/**
	 * Settings whose change alters the head of every page (robots, hreflang,
	 * site verification).
	 *
	 * @return string[]
	 */
	public static function head_options(): array {
		return array(
			'dfseo_noindex_tags',
			'dfseo_noindex_archives',
			'dfseo_noindex_author',
			'dfseo_noindex_paged',
			'dfseo_hreflang_enable',
			'dfseo_regional_editions',
			'dfseo_google_verify',
			'dfseo_bing_verify',
			'dfseo_yandex_verify',
			'dfseo_pinterest_verify',
			'dfseo_norton_verify',
		);
	}

	/** Whether a page-cache purge is already booked for the end of this request. */
	private static bool $purge_booked = false;

	/**
	 * Purge page caches once, at the end of the request, however many
	 * settings changed in it.
	 *
	 * @return void
	 */
	public static function purge_page_caches_soon(): void {
		if ( self::$purge_booked ) {
			return;
		}
		self::$purge_booked = true;
		add_action( 'shutdown', array( __CLASS__, 'purge_page_caches' ) );
	}

	/** Forget the memoised post type list. */
	public static function forget_types(): void {
		self::$types = null;
	}

	// ─── Which content is public ───────────────────────────────────────────

	/**
	 * Post types whose single pages visitors and search engines can see.
	 *
	 * WordPress's own test, is_post_type_viewable(), decides: publicly
	 * queryable custom types and the public built-in ones. Media is left
	 * out, because attachment pages are redirected to the content they
	 * belong to.
	 *
	 * @return string[]
	 */
	public static function scorable_post_types(): array {
		if ( null !== self::$types ) {
			return self::$types;
		}
		$types = array();
		foreach ( get_post_types() as $type ) {
			if ( 'attachment' === $type || ! is_post_type_viewable( $type ) ) {
				continue;
			}
			$types[] = (string) $type;
		}

		/**
		 * Filters the post types DadsFam SEO scores, lists and learns from.
		 *
		 * @since 2.13.0
		 *
		 * @param string[] $types Post type names.
		 */
		$types = (array) apply_filters( 'dfseo_scorable_post_types', $types );
		$types = array_values( array_unique( array_filter( array_map( 'strval', $types ), 'post_type_exists' ) ) );

		// Post types registered after init would be missed by an early memo.
		if ( did_action( 'init' ) ) {
			self::$types = $types;
		}
		return $types;
	}

	/**
	 * The scorable post types for a WP_Query: never an empty list, which
	 * WP_Query would quietly read as "posts".
	 *
	 * @return string[]
	 */
	public static function query_post_types(): array {
		$types = self::scorable_post_types();
		return $types ? $types : array( 'dfseo_none' );
	}

	/**
	 * Is this a post type worth scoring?
	 *
	 * @param string $type Post type.
	 * @return bool
	 */
	public static function is_scorable_type( string $type ): bool {
		return in_array( $type, self::scorable_post_types(), true );
	}

	/**
	 * Should this post have a stored SEO score?
	 *
	 * Only published (or scheduled) content of a public post type. Never a
	 * revision, an autosave, an auto-draft or anything in the bin.
	 *
	 * @param int|WP_Post $post Post or ID.
	 * @return bool
	 */
	public static function is_scorable( $post ): bool {
		$post = get_post( $post );
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		if ( 'revision' === $post->post_type || wp_is_post_autosave( $post->ID ) ) {
			return false;
		}
		$ok = in_array( $post->post_status, self::SCORABLE_STATUSES, true ) && self::is_scorable_type( $post->post_type );

		/**
		 * Filters whether a post gets a stored SEO score.
		 *
		 * @since 2.13.0
		 *
		 * @param bool    $ok   Whether to score it.
		 * @param WP_Post $post The post.
		 */
		return (bool) apply_filters( 'dfseo_is_scorable', $ok, $post );
	}

	// ─── Pages kept out of search on purpose ───────────────────────────────

	/**
	 * WooCommerce's machinery pages: cart, checkout and my account.
	 *
	 * WooCommerce tells search engines not to index them, so they never
	 * belong in a sitemap, a keyword count or the Brain's fix list.
	 *
	 * @return int[]
	 */
	public static function system_page_ids(): array {
		$ids = array();
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
				$id = (int) wc_get_page_id( $page );
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}
		// Pages of a web app that DadsFam AI is sure of (2.17.0): log in,
		// register, account, messages and the like, from any plugin.
		$ids = array_merge( $ids, self::app_page_ids( 0.9 ) );

		/**
		 * Filters the IDs of pages that are site machinery, not content.
		 *
		 * @since 2.13.0
		 *
		 * @param int[] $ids Page IDs.
		 */
		$ids = (array) apply_filters( 'dfseo_system_page_ids', $ids );
		return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	}

	/**
	 * Is this page site machinery (cart, checkout, account)?
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_system_page( int $post_id ): bool {
		return in_array( $post_id, self::system_page_ids(), true );
	}

	/** Transient holding the app pages found. */
	const APP_KEY = 'dfseo_app_pages';

	/** What app pages are called, by kind (titles and web addresses). */
	const APP_NAMES = array(
		'login'    => '/^(?:log ?in|sign ?in|login page|member log ?in|members log ?in|client log ?in|customer log ?in|teken in|aanmeld)$/',
		'register' => '/^(?:register|registration|sign ?up|create (?:an )?account|registreer)$/',
		'password' => '/^(?:(?:lost|forgot(?:ten)?|reset) (?:your )?password|password reset|reset password)$/',
		'logout'   => '/^(?:log ?out|sign ?out)$/',
		'account'  => '/^(?:my )?(?:account|profile|dashboard|settings|preferences|member area|members area|member dashboard|members dashboard|edit profile|user profile|my details|account details)$/',
		'messages' => '/^(?:my )?(?:messages|inbox|notifications|private messages|conversations|chats?)$/',
		'cart'     => '/^(?:my )?(?:cart|basket|shopping cart|shopping basket|wishlist|wish list|compare|product compare)$/',
		'checkout' => '/^(?:checkout|check out|order received|order confirmation|order complete|thank ?you|thanks|payment|payment complete|payment successful)$/',
		'tracking' => '/^(?:track (?:your |my )?order|order tracking)$/',
		'search'   => '/^(?:search|search results)$/',
	);

	/**
	 * Pages that are part of a web app rather than content: log in,
	 * register, lost password, account, dashboard, messages, cart, checkout,
	 * order received and the like, from any plugin (a forum, a membership
	 * plugin, a shop). Nobody searches Google for them, so they are left out
	 * of keyword lists and the Brain's fixes, and the Brain offers to keep
	 * them out of Google (2.17.0).
	 *
	 * Sure (0.9 and up): a log-in or account form put there by a plugin, or
	 * a page named like one ("Log in", "Messages") with almost no text of its
	 * own. A page named like one but with real text is only 0.75: the Brain
	 * asks rather than acts. A page with a focus keyword you set is never
	 * sure: you want it found.
	 *
	 * @return array<int,array{kind:string,confidence:float,why:string}>
	 */
	public static function app_pages(): array {
		$cached = get_transient( self::APP_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$out  = array();
		$skip = array_filter( array( self::front_page_id(), (int) get_option( 'page_for_posts' ), (int) get_option( 'wp_page_for_privacy_policy' ) ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one read of the site's pages, kept for 12 hours.
		$rows = $wpdb->get_results( "SELECT p.ID, p.post_title, p.post_name, p.post_content, m.meta_value AS kw FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_dfseo_focus_keyword' WHERE p.post_type = 'page' AND p.post_status = 'publish' ORDER BY p.ID ASC LIMIT 2000" );
		foreach ( (array) $rows as $r ) {
			$id = (int) $r->ID;
			if ( in_array( $id, $skip, true ) ) {
				continue;
			}
			$found = self::app_page_kind( (string) $r->post_title, (string) $r->post_name, (string) $r->post_content, ( '' !== trim( (string) $r->kw ) ) );
			if ( $found ) {
				$out[ $id ] = $found;
			}
		}
		/**
		 * Filters the pages DadsFam SEO treats as part of a web app (log in,
		 * account, messages…) rather than content.
		 *
		 * @since 2.17.0
		 *
		 * @param array $pages Page ID => { kind: string, confidence: float, why: string }.
		 */
		$out = (array) apply_filters( 'dfseo_app_pages', $out );
		set_transient( self::APP_KEY, $out, 12 * HOUR_IN_SECONDS );
		return $out;
	}

	/**
	 * Is a page an app page, and how sure is that?
	 *
	 * @param string $title   Title.
	 * @param string $slug    Web address part.
	 * @param string $content Content.
	 * @param bool   $has_kw  It has a focus keyword.
	 * @return array{kind:string,confidence:float,why:string}|null
	 */
	public static function app_page_kind( string $title, string $slug, string $content, bool $has_kw = false ): ?array {
		$name = trim( (string) preg_replace( '/[^a-z0-9 ]+/', ' ', strtolower( remove_accents( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) ) );
		$name = trim( (string) preg_replace( '/\s+/', ' ', $name ) );
		$addr = trim( (string) preg_replace( '/\s+/', ' ', str_replace( array( '-', '_' ), ' ', strtolower( urldecode( $slug ) ) ) ) );
		$kind = '';
		foreach ( self::APP_NAMES as $k => $re ) {
			if ( ( '' !== $name && preg_match( $re, $name ) ) || ( '' !== $addr && preg_match( $re, $addr ) ) ) {
				$kind = $k;
				break;
			}
		}
		// A plugin's own app form, by its shortcode or block name.
		$tool  = (bool) preg_match( '/\[[\w-]*(?:login|log_in|log-in|register|registration|signup|sign_up|account|profile|password|logout|messages|inbox|dashboard|cart|checkout|wishlist|order_tracking)[\w-]*[\s\]]|<!-- wp:[\w\/-]*(?:login|register|account|cart|checkout|password)[\w-]*/i', $content );
		$text  = trim( wp_strip_all_tags( strip_shortcodes( (string) preg_replace( '/<!--.*?-->/s', '', $content ) ) ) );
		$words = str_word_count( $text );
		$form  = $tool || (bool) preg_match( '/<form\b|type=["\']password["\']|\[[a-z0-9_-]+/i', $content );
		if ( '' === $kind && ! $tool ) {
			return null;
		}
		if ( '' === $kind && $tool ) {
			if ( $words > 150 || $has_kw ) {
				return null; // A real page that also holds a form.
			}
			$kind = 'account';
		}
		$labels = array(
			'login'    => __( 'a log-in page', 'dadsfam-seo' ),
			'register' => __( 'a sign-up page', 'dadsfam-seo' ),
			'password' => __( 'a lost-password page', 'dadsfam-seo' ),
			'logout'   => __( 'a log-out page', 'dadsfam-seo' ),
			'account'  => __( 'an account page', 'dadsfam-seo' ),
			'messages' => __( 'a private messages page', 'dadsfam-seo' ),
			'cart'     => __( 'a cart or wishlist page', 'dadsfam-seo' ),
			'checkout' => __( 'a checkout or thank-you page', 'dadsfam-seo' ),
			'tracking' => __( 'an order-tracking page', 'dadsfam-seo' ),
			'search'   => __( 'a search page', 'dadsfam-seo' ),
		);
		/* translators: %s: kind of page, such as "a log-in page". */
		$why = sprintf( __( 'This is %s: a form or a screen for people who are already here, not something anyone searches Google for. Keeping it out of Google (noindex) keeps your real pages in front, and it leaves your sitemap. People can still open it.', 'dadsfam-seo' ), $labels[ $kind ] ?? $labels['account'] );
		if ( ( $tool || ( $form && $words <= 60 ) || $words <= 15 ) && ! $has_kw ) {
			$conf = $tool ? 0.95 : 0.92;
		} elseif ( $words <= 150 ) {
			$conf = 0.75;
		} else {
			return null; // Named like one, but a real page.
		}
		return array(
			'kind'       => $kind,
			'confidence' => $conf,
			'why'        => $why,
		);
	}

	/**
	 * App pages DadsFam AI is at least this sure of.
	 *
	 * @param float $min Confidence.
	 * @return int[]
	 */
	public static function app_page_ids( float $min = 0.9 ): array {
		$ids = array();
		foreach ( self::app_pages() as $id => $a ) {
			if ( (float) $a['confidence'] >= $min ) {
				$ids[] = (int) $id;
			}
		}
		return $ids;
	}

	/**
	 * Look for app pages again.
	 *
	 * @return void
	 */
	public static function forget_app_pages(): void {
		delete_transient( self::APP_KEY );
		delete_transient( self::SITE_KEY );
	}

	/** Transient holding the site's own pages (contact, policies). */
	const SITE_KEY = 'dfseo_site_pages';

	/** What a site's own pages are called (plain lower-case words, "&" read as "and"). */
	const SITE_NAMES = array(
		'contact'  => '/^(?:contact(?: us| me| page| details| info| information)?|get in touch|reach us|kontak(?: ons)?)$/',
		'privacy'  => '/^(?:privacy(?: and cookies?)?(?: policy| notice| statement)?|(?:popi|popia|paia|gdpr)(?: act)? (?:manual|policy|notice|statement)|data protection(?: policy| notice)?|privaatheid(?:sbeleid)?)$/',
		'cookies'  => '/^cookies?(?: policy| notice| statement| settings| preferences| consent)$/',
		'terms'    => '/^(?:(?:website |legal )?terms(?: and conditions| of (?:service|use|sale|business))?|terms conditions|ts? and cs?|t s and c s|user agreement|(?:bepalings|terme) en voorwaardes)$/',
		'legal'    => '/^(?:legal(?: notice| information| info| disclaimer)?|disclaimer|impressum|copyright (?:notice|policy)|dmca(?: policy| notice)?)$/',
		'refunds'  => '/^(?:refunds?(?: policy)?|(?:refunds?|returns?|cancellations?|exchanges?)(?: (?:and )?(?:refunds?|returns?|cancellations?|exchanges?))+(?: policy)?|(?:returns?|cancellations?|exchanges?) policy)$/',
		'shipping' => '/^(?:(?:shipping|delivery)(?: and (?:shipping|delivery|returns?))*(?: policy| information| info| details)|(?:shipping|delivery) and (?:shipping|delivery|returns?))$/',
		'access'   => '/^(?:web )?accessibility (?:statement|policy|notice)$/',
		'sitemap'  => '/^(?:html )?site ?map$/',
	);

	/**
	 * The site's own pages: contact, privacy, cookies, terms, disclaimer,
	 * refunds, shipping, POPIA/PAIA, accessibility and the HTML sitemap.
	 * They belong in Google, but they are about the site, not its subject:
	 * DadsFam AI leaves them out of its map of ideas (a topic's main page is
	 * never Contact), out of link ideas both ways, and out of related pages
	 * (2.17.1).
	 *
	 * @return array<int,string> Page ID => kind ("contact", "privacy"…).
	 */
	public static function site_pages(): array {
		$cached = get_transient( self::SITE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$out = array();
		foreach (
			array(
				'privacy'  => (int) get_option( 'wp_page_for_privacy_policy' ),
				'terms'    => (int) get_option( 'woocommerce_terms_page_id' ),
				'refunds'  => (int) get_option( 'woocommerce_refund_returns_page_id' ),
			) as $kind => $id
		) {
			if ( $id > 0 ) {
				$out[ $id ] = $kind;
			}
		}
		$own = self::own_words();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one read of the site's page titles, kept for 12 hours.
		$rows = $wpdb->get_results( "SELECT ID, post_title, post_name FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' ORDER BY ID ASC LIMIT 3000" );
		foreach ( (array) $rows as $r ) {
			$id = (int) $r->ID;
			if ( isset( $out[ $id ] ) || self::front_page_id() === $id ) {
				continue;
			}
			$kind = self::site_page_kind( (string) $r->post_title, (string) $r->post_name, $own );
			if ( '' !== $kind ) {
				$out[ $id ] = $kind;
			}
		}
		/**
		 * Filters the site's own pages (contact, policies, terms): kept in
		 * Google, but left out of DadsFam AI's topics, link ideas and related
		 * pages.
		 *
		 * @since 2.17.1
		 *
		 * @param array<int,string> $pages Page ID => kind.
		 */
		$out = (array) apply_filters( 'dfseo_site_pages', $out );
		set_transient( self::SITE_KEY, $out, 12 * HOUR_IN_SECONDS );
		return $out;
	}

	/**
	 * IDs of the site's own pages.
	 *
	 * @return int[]
	 */
	public static function site_page_ids(): array {
		return array_map( 'intval', array_keys( self::site_pages() ) );
	}

	/**
	 * What kind of site page a title (or, for a title of three words or
	 * fewer, its web address) names: "contact", "privacy"… or ''.
	 * "Privacy Policy", "Contact Us", "T&Cs", "DadsFam Privacy Policy" and
	 * "Terms of Use for this website" are; "Cookies" (a bakery's page),
	 * "Shipping" and "Privacy policy for apps: a guide" are not.
	 *
	 * @param string   $title Title.
	 * @param string   $slug  Web address part.
	 * @param string[] $own   Words of the site's own name (from own_words()).
	 * @return string
	 */
	public static function site_page_kind( string $title, string $slug = '', array $own = array() ): string {
		$name  = self::plain_name( $title );
		$tries = array( $name, self::without_own( $name, $own ) );
		if ( '' !== $slug && count( explode( ' ', $name ) ) <= 3 ) {
			$tries[] = self::plain_name( str_replace( array( '-', '_' ), ' ', urldecode( $slug ) ) );
		}
		foreach ( array_unique( array_filter( $tries ) ) as $try ) {
			foreach ( self::SITE_NAMES as $kind => $re ) {
				if ( preg_match( $re, $try ) ) {
					return $kind;
				}
			}
		}
		return '';
	}

	/**
	 * The words of the site's name and web address, plus the words a title
	 * adds around a policy's name ("our", "this website", "Pty Ltd").
	 *
	 * @return string[]
	 */
	public static function own_words(): array {
		$host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$words = explode( ' ', self::plain_name( get_bloginfo( 'name' ) . ' ' . str_replace( '.', ' ', $host ) ) );
		return array_values( array_unique( array_filter( array_merge( $words, array( 'our', 'the', 'this', 'website', 'site', 'web', 'us', 'pty', 'ltd', 'llc', 'inc', 'cc', 'co', 'za', 'com', 'net', 'org', 'www' ) ) ) ) );
	}

	/**
	 * A title as plain lower-case words, "&" read as "and".
	 *
	 * @param string $s Title.
	 * @return string
	 */
	private static function plain_name( string $s ): string {
		$s = html_entity_decode( wp_strip_all_tags( $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$s = strtolower( remove_accents( str_replace( '&', ' and ', $s ) ) );
		$s = (string) preg_replace( '/[^a-z0-9 ]+/', ' ', $s );
		return trim( (string) preg_replace( '/\s+/', ' ', $s ) );
	}

	/**
	 * A title without the site's own name around it: "dadsfam privacy
	 * policy" and "privacy policy for dadsfam" become "privacy policy".
	 *
	 * @param string   $name Plain title.
	 * @param string[] $own  Own words.
	 * @return string
	 */
	private static function without_own( string $name, array $own ): string {
		if ( ! $own ) {
			return $name;
		}
		$own   = array_flip( $own );
		$words = explode( ' ', $name );
		while ( $words && isset( $own[ $words[0] ] ) ) {
			array_shift( $words );
		}
		$cut = false;
		while ( $words && isset( $own[ (string) end( $words ) ] ) ) {
			array_pop( $words );
			$cut = true;
		}
		if ( $cut && $words && in_array( (string) end( $words ), array( 'for', 'of', 'at', 'on' ), true ) ) {
			array_pop( $words );
		}
		return implode( ' ', $words );
	}

	/**
	 * Pages to leave out of the sitemap and every count, by ID: the shop's
	 * machinery, plus pages the live index check found answering "noindex",
	 * moved or gone (DFSEO_Live_Check). Pages set to noindex in DadsFam SEO
	 * are excluded separately, by their own setting.
	 *
	 * @return int[]
	 */
	public static function hidden_ids(): array {
		$ids = self::system_page_ids();
		if ( class_exists( 'DFSEO_Live_Check' ) ) {
			$ids = array_merge( $ids, DFSEO_Live_Check::excluded_ids() );
		}
		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	/**
	 * Is this content kept out of search on purpose: set to noindex, or a
	 * system page?
	 *
	 * @param int|WP_Post $post Post or ID.
	 * @return bool
	 */
	public static function is_hidden_from_search( $post ): bool {
		$post = get_post( $post );
		if ( ! $post instanceof WP_Post ) {
			return true;
		}
		if ( '1' === (string) get_post_meta( $post->ID, '_dfseo_noindex', true ) ) {
			return true;
		}
		return in_array( (int) $post->ID, self::hidden_ids(), true );
	}

	// ─── Tags ──────────────────────────────────────────────────────────────

	/**
	 * Tag-type taxonomies: the ones "Noindex tag archive pages" covers.
	 *
	 * Post tags and WooCommerce product tags by default. A store tags each
	 * product many times over, so its tag archives are where thin pages
	 * multiply fastest.
	 *
	 * @param bool $registered_only Only taxonomies that exist on this site.
	 * @return string[]
	 */
	public static function tag_taxonomies( bool $registered_only = true ): array {
		/**
		 * Filters the taxonomies treated as tags.
		 *
		 * @since 2.13.0
		 *
		 * @param string[] $taxonomies Taxonomy names.
		 */
		$list = (array) apply_filters( 'dfseo_tag_taxonomies', array( 'post_tag', 'product_tag' ) );
		$list = array_values( array_unique( array_filter( array_map( 'strval', $list ) ) ) );
		return $registered_only ? array_values( array_filter( $list, 'taxonomy_exists' ) ) : $list;
	}

	/**
	 * Is "Noindex tag archive pages" switched on?
	 *
	 * @return bool
	 */
	public static function tags_noindexed(): bool {
		return '1' === (string) get_option( 'dfseo_noindex_tags', '0' );
	}

	/**
	 * Are this taxonomy's archives kept out of search by the tag setting?
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return bool
	 */
	public static function is_noindexed_taxonomy( string $taxonomy ): bool {
		return self::tags_noindexed() && in_array( $taxonomy, self::tag_taxonomies( false ), true );
	}

	/**
	 * Is the current request a tag-type archive?
	 *
	 * @return bool
	 */
	public static function is_tag_archive(): bool {
		$list   = self::tag_taxonomies();
		$custom = array_values( array_diff( $list, array( 'post_tag' ) ) );
		return ( in_array( 'post_tag', $list, true ) && is_tag() ) || ( $custom && is_tax( $custom ) );
	}

	/**
	 * Tag archives holding at most one item, per tag taxonomy, with totals.
	 *
	 * @return array{thin:int,total:int,by_taxonomy:array<string,array{thin:int,total:int}>}
	 */
	public static function thin_tag_counts(): array {
		global $wpdb;
		$out = array(
			'thin'        => 0,
			'total'       => 0,
			'by_taxonomy' => array(),
		);
		foreach ( self::tag_taxonomies() as $tax ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- two counts, read only by the audit and the Brain.
			$row                        = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS total, SUM( CASE WHEN count <= 1 THEN 1 ELSE 0 END ) AS thin FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $tax ) );
			$total                      = $row ? (int) $row->total : 0;
			$thin                       = $row ? (int) $row->thin : 0;
			$out['by_taxonomy'][ $tax ] = array(
				'thin'  => $thin,
				'total' => $total,
			);
			$out['thin']               += $thin;
			$out['total']              += $total;
		}
		return $out;
	}

	/**
	 * Published, indexable pages of every public post type: the site's real
	 * content, the yardstick for thin archives.
	 *
	 * @return int
	 */
	public static function real_content_count(): int {
		global $wpdb;
		$types = self::scorable_post_types();
		if ( ! $types ) {
			return 0;
		}
		$in  = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$sql = "SELECT COUNT(p.ID) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_dfseo_noindex' WHERE p.post_status = 'publish' AND p.post_type IN ($in) AND ( m.meta_id IS NULL OR m.meta_value != '1' )";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- $in is only %s placeholders, prepared here.
		$count = (int) $wpdb->get_var( $wpdb->prepare( $sql, $types ) );
		return max( 0, $count - count( self::hidden_ids() ) );
	}

	// ─── Page caches ───────────────────────────────────────────────────────

	/**
	 * Ask the page cache to forget its copies after a change to what every
	 * page's head says (regional editions, verification, tag robots).
	 *
	 * Caching plugins clear a page when that page is edited, but not when an
	 * SEO setting changes, so a homepage could go on showing the old tags for
	 * hours. Uses each common cache's own public "purge everything" call when
	 * it is installed, and fires dfseo_purge_page_cache for any other.
	 *
	 * @since 2.13.0
	 *
	 * @return void
	 */
	public static function purge_page_caches(): void {
		// DadsFam Cache (2.18.0: it does not listen for the hook below).
		if ( class_exists( 'DadsFam_Cache_Manager' ) && method_exists( 'DadsFam_Cache_Manager', 'purge_all' ) ) {
			DadsFam_Cache_Manager::purge_all();
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		if ( has_action( 'litespeed_purge_all' ) ) {
			do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own public purge hook.
		}
		// 2.18.0: WP Fastest Cache, Cache Enabler, WP-Optimize, Hummingbird,
		// Breeze, Nginx Helper and WP Engine, each through its own public way.
		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			wpfc_clear_all_cache();
		}
		if ( class_exists( 'WPO_Page_Cache' ) && method_exists( 'WPO_Page_Cache', 'instance' ) ) {
			$wpo = WPO_Page_Cache::instance();
			if ( is_object( $wpo ) && method_exists( $wpo, 'purge' ) ) {
				$wpo->purge();
			}
		}
		if ( class_exists( 'WpeCommon' ) ) {
			if ( method_exists( 'WpeCommon', 'purge_memcached' ) ) {
				WpeCommon::purge_memcached();
			}
			if ( method_exists( 'WpeCommon', 'purge_varnish_cache' ) ) {
				WpeCommon::purge_varnish_cache();
			}
		}
		foreach ( array( 'cache_enabler_clear_complete_cache', 'wphb_clear_page_cache', 'breeze_clear_all_cache', 'rt_nginx_helper_purge_all' ) as $hook ) {
			if ( has_action( $hook ) ) {
				do_action( $hook ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- each cache plugin's own public purge hook.
			}
		}

		/**
		 * Fires when DadsFam SEO has changed something every page shows, so a
		 * page cache can clear its copies.
		 *
		 * @since 2.13.0
		 */
		do_action( 'dfseo_purge_page_cache' );
	}

	// ─── The front page as visitors see it ─────────────────────────────────

	/**
	 * The static front page's ID, or 0 when the homepage lists posts.
	 *
	 * @return int
	 */
	public static function front_page_id(): int {
		return 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	}

	/**
	 * Does the active theme lay out the front page itself?
	 *
	 * @return bool
	 */
	public static function theme_builds_front_page(): bool {
		if ( '' !== locate_template( array( 'front-page.php' ) ) ) {
			return true;
		}
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() && function_exists( 'get_block_template' ) ) {
			return null !== get_block_template( get_stylesheet() . '//front-page' );
		}
		return false;
	}

	/**
	 * The front page's main content as visitors see it.
	 *
	 * For a homepage built by the theme (front-page.php or a block template)
	 * the editor holds little or nothing, so scoring the editor scored an
	 * empty page. This loads the real homepage, the way the audit's live
	 * check does, keeps its main content and drops the site header, menus,
	 * footer and scripts.
	 *
	 * A copy is fresh for six hours and is then read again. Until a new read
	 * succeeds, the last good copy (up to a week old) goes on being used, so
	 * a host that blocks the site from loading its own pages now and then,
	 * or a save that must not wait for a page load, never drops the
	 * homepage back to being scored from its empty editor. A failed read is
	 * tried again after fifteen minutes.
	 *
	 * @param bool $fetch Load the page when the copy on file is not fresh.
	 * @return string HTML, or '' when it has never been read.
	 */
	public static function front_page_html( bool $fetch = true ): string {
		$cached = get_transient( self::FRONT_HTML_KEY );
		$cached = is_array( $cached ) ? $cached : array();
		$html   = (string) ( $cached['html'] ?? '' );
		$read   = (int) ( $cached['time'] ?? 0 );      // When $html was read.
		$tried  = (int) ( $cached['tried'] ?? $read ); // Last attempt, good or not.
		$now    = time();
		$fresh  = ( '' !== $html && $read > 0 && $now - $read < 6 * HOUR_IN_SECONDS )
			|| ( $tried > 0 && $now - $tried < 15 * MINUTE_IN_SECONDS );
		if ( $fresh || ! $fetch || self::$fetch_paused ) {
			return $html;
		}
		$new = self::fetch_main_html( home_url( '/' ) );
		if ( '' !== $new ) {
			$html = $new;
			$read = $now;
			// llms.txt and llms-full.txt quote the homepage from this copy.
			delete_transient( 'dfseo_llms_txt_cache' );
			delete_transient( 'dfseo_llms_full_txt_cache' );
		}
		set_transient(
			self::FRONT_HTML_KEY,
			array(
				'html'  => $html,
				'time'  => $read,
				'tried' => $now,
			),
			WEEK_IN_SECONDS
		);
		return $html;
	}

	/** Drop the cached front page (theme switched, or a different page is the homepage). */
	public static function forget_front_page(): void {
		delete_transient( self::FRONT_HTML_KEY );
	}

	/**
	 * Read the front page again at the next chance, keeping the copy on file
	 * until a new read succeeds (Customizer saved, theme or plugin updated,
	 * homepage saved).
	 *
	 * @return void
	 */
	public static function expire_front_page(): void {
		$cached = get_transient( self::FRONT_HTML_KEY );
		if ( ! is_array( $cached ) ) {
			return;
		}
		$cached['time']  = 0;
		$cached['tried'] = 0;
		set_transient( self::FRONT_HTML_KEY, $cached, WEEK_IN_SECONDS );
	}

	/**
	 * The front page was saved: read it again in the background, a few
	 * seconds from now, and re-score it then.
	 *
	 * Nothing is loaded during the save itself: on a host that blocks a site
	 * from loading its own pages, every save of the homepage would otherwise
	 * wait for a timeout. Until the background read, the copy already on
	 * file is used.
	 *
	 * @param int $post_id Post saved.
	 * @return void
	 */
	public static function forget_front_page_on_save( $post_id ): void {
		if ( (int) $post_id > 0 && self::front_page_id() === (int) $post_id && ! wp_is_post_revision( (int) $post_id ) && ! wp_is_post_autosave( (int) $post_id ) ) {
			self::pause_fetch( true );
			if ( ! wp_next_scheduled( 'dfseo_refresh_front_page' ) ) {
				wp_schedule_single_event( time() + 10, 'dfseo_refresh_front_page' );
			}
		}
	}

	/**
	 * Background job: read the front page afresh and re-score it.
	 *
	 * @return void
	 */
	public static function refresh_front_page(): void {
		$front = self::front_page_id();
		if ( ! $front ) {
			return;
		}
		self::pause_fetch( false );
		self::expire_front_page();
		if ( class_exists( 'DFSEO_Analysis' ) ) {
			( new DFSEO_Analysis() )->update_post_score( $front );
		}
	}

	/** Whether loading the live front page is paused for this request. */
	private static bool $fetch_paused = false;

	/**
	 * Pause (or resume) loading the live front page for the rest of this
	 * request: while a page is being saved, or while someone waits on a
	 * button. The copy on file is still used.
	 *
	 * @param bool $paused Pause.
	 * @return void
	 */
	public static function pause_fetch( bool $paused ): void {
		self::$fetch_paused = $paused;
	}

	/** End of the save_post hooks: loading is allowed again. */
	public static function resume_fetch(): void {
		self::$fetch_paused = false;
	}

	/**
	 * Load a page of this site and return its main content's HTML.
	 *
	 * @param string $url Address on this site.
	 * @return string HTML, or '' on any failure.
	 */
	public static function fetch_main_html( string $url ): string {
		$response = wp_remote_get(
			add_query_arg( 'dfseo_render', (string) time(), $url ),
			array(
				'timeout'     => 12,
				'redirection' => 3,
				'sslverify'   => false, // Our own page; staging sites often have self-signed certificates.
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
				'user-agent'  => 'DadsFam SEO/' . DFSEO_VERSION . ' (page reader)',
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return '';
		}
		return self::main_html( (string) wp_remote_retrieve_body( $response ) );
	}

	/**
	 * Reduce a whole HTML page to its main content.
	 *
	 * Uses the page's <main> (or role="main") when it has one, otherwise the
	 * body. Scripts, styles, menus, sidebars, forms and the site-wide header
	 * and footer are removed; a header or footer inside an article or
	 * section is the content's own and stays.
	 *
	 * @param string $page Full HTML page.
	 * @return string
	 */
	public static function main_html( string $page ): string {
		if ( '' === trim( $page ) || ! class_exists( 'DOMDocument' ) ) {
			return '';
		}
		$prev = libxml_use_internal_errors( true );
		$dom  = new DOMDocument();
		$ok   = $dom->loadHTML( '<?xml encoding="UTF-8">' . $page, LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		if ( ! $ok ) {
			return '';
		}
		$xpath = new DOMXPath( $dom );
		$main  = $xpath->query( '//main | //*[@role="main"]' );
		$root  = ( $main && $main->length ) ? $main->item( 0 ) : $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $root ) {
			return '';
		}

		$drop = $xpath->query(
			'.//script | .//style | .//noscript | .//template | .//svg | .//iframe | .//form | .//nav | .//aside'
			. ' | .//*[@role="navigation" or @role="banner" or @role="contentinfo" or @role="complementary" or @role="search"]'
			. ' | .//*[@id="wpadminbar"]',
			$root
		);
		foreach ( $drop ? iterator_to_array( $drop ) : array() as $node ) {
			if ( $node->parentNode ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMNode property.
				$node->parentNode->removeChild( $node ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMNode property.
			}
		}
		$chrome = $xpath->query( './/header[not(ancestor::article) and not(ancestor::section) and not(ancestor::main)] | .//footer[not(ancestor::article) and not(ancestor::section) and not(ancestor::main)]', $root );
		foreach ( $chrome ? iterator_to_array( $chrome ) : array() as $node ) {
			if ( $node->parentNode ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMNode property.
				$node->parentNode->removeChild( $node ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMNode property.
			}
		}

		$html = '';
		foreach ( $root->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMNode property.
			$html .= (string) $dom->saveHTML( $child );
		}
		$html = trim( $html );
		// Cut whole characters only, never half of one.
		return function_exists( 'mb_strcut' ) ? mb_strcut( $html, 0, 400000, 'UTF-8' ) : substr( $html, 0, 400000 );
	}
}
