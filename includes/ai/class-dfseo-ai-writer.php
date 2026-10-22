<?php
/**
 * DadsFam AI — the Writer.
 *
 * Writes what search engines and answer engines read, from the page's own
 * words and what the site has learned, on this server:
 *
 *  - SEO titles that fit Google's width in pixels, lead with what people
 *    search, and are scored by what earned clicks on this site;
 *  - meta descriptions picked and tightened from the page's own sentences;
 *  - focus keywords people would really type;
 *  - the questions people ask (with the place, "… in South Africa"), FAQs
 *    answered from the page's own sections, a direct answer for answer
 *    engines, and key takeaways (TextRank);
 *  - a content brief for a page the site does not have yet;
 *  - alt text that says what a picture shows;
 *  - a review of any page: what to fix first, and why.
 *
 * It never invents facts: every sentence it offers comes from the page.
 *
 * @package DadsFam_SEO
 * @since   2.17.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writing from the site's own words.
 */
final class DFSEO_AI_Writer {

	/** Longest meta description Google shows in full on a phone, in characters. */
	const DESC_MAX = 160;

	/**
	 * Names written one way only, for what people type in small letters
	 * (2.17.1). Never a name that is also an everyday word ("Edge", "Word",
	 * "Slack", "Apple", "Stripe", "VAT").
	 */
	const KNOWN_NAMES = array( 'Google Search Console', 'Google Analytics', 'Google Drive', 'Google Ads', 'Google Maps', 'Google Business Profile', 'Search Console', 'Microsoft Edge', 'Microsoft Teams', 'REST API', 'WP-CLI', 'WordPress', 'WooCommerce', 'Gutenberg', 'Elementor', 'Yoast', 'Jetpack', 'Akismet', 'Wordfence', 'UpdraftPlus', 'Google', 'Gmail', 'YouTube', 'Facebook', 'Instagram', 'LinkedIn', 'TikTok', 'WhatsApp', 'PayPal', 'PayFast', 'Shopify', 'Mailchimp', 'Cloudflare', 'cPanel', 'Plesk', 'DirectAdmin', 'LiteSpeed', 'Nginx', 'MySQL', 'MariaDB', 'PostgreSQL', 'PHP', 'JavaScript', 'jQuery', 'TypeScript', 'HTML', 'CSS', 'JSON', 'XML', 'API', 'SMTP', 'IMAP', 'DNS', 'DKIM', 'SPF', 'DMARC', 'SSL', 'TLS', 'HTTPS', 'HTTP', 'CDN', 'VPS', 'SEO', 'AEO', 'FAQ', 'FAQs', 'URL', 'URLs', 'SaaS', 'CRM', 'VPN', 'iPhone', 'iPad', 'iOS', 'macOS', 'MacBook', 'Android', 'Linux', 'Ubuntu', 'Debian', 'CachyOS', 'AnyDesk', 'TeamViewer', 'ChatGPT', 'OpenAI', 'GitHub', 'GitLab', 'Hostinger', 'Bluehost', 'GoDaddy', 'SiteGround', 'Xneelo', 'Afrihost', 'Takealot', 'POPIA', 'PAIA', 'GDPR', 'SARS', 'eFiling', 'OneDrive', 'Dropbox', 'iCloud', 'HubSpot', 'Zapier', 'Figma', 'AWS', 'DigitalOcean', 'Hetzner', 'Netlify', 'Vercel', 'Kinsta', 'Eskom', 'Vodacom', 'Telkom', 'Samsung', 'Huawei' );

	/**
	 * Words that turn a sentence round: a cut never leaves off the part
	 * that starts with one (2.17.1).
	 */
	const TURNS = "\\b(?:not|no|none|never|nothing|nobody|neither|nor|but|yet|however|although|though|except|excluding|unless|until|without|instead(?!\\s+of)|only|cannot|whereas|while|apart\\s+from|other\\s+than)\\b|n't\\b";

	/**
	 * Words that make what follows them whole or exact: "every plugin
	 * except A, B and C", "you need A, B and C", "most hacks come through
	 * A, B and C". Leaving an item off would change what is said, so a
	 * sentence with one is never cut short and never says fewer items
	 * (2.17.1).
	 */
	const QUALIFIES = "\\b(?:if|unless|provided|requires?|required|needs?|needed|must|excludes?|excluded|excluding|not\\s+included|extra|additional|surcharge|pro\\s+(?:version|feature|plan|add-on)|premium|paid|beta|coming|soon|later|weekdays?|office\\s+hours|business\\s+hours|for\\s+sites?\\s+(?:under|over|with)|up\\s+to|at\\s+most|limited|subject\\s+to|while\\s+stocks?\\s+lasts?|valid|expires?|ends?|selected|eligible|qualifying|terms|conditions|(?:is|are)\\s+(?:only\\s+)?for)\\b";

	/** The strongest of them, for cuts inside a sentence: conditions, requirements, exclusions. */
	const REQUIRES = "\\b(?:if|unless|provided|requires?|required|needs?|needed|must|excludes?|excluded|excluding|not\\s+included)\\b";

	const LIMITS = "\\b(?:only|just|solely|exclusively|except|excluding|unless|until|without|must|need|needs|needed|require|requires|required|requirements?|mandatory|compulsory|necessary|essential|have\\s+to|has\\s+to|both|either|neither|whether|between|all|every|each|most|mostly|mainly|largely|majority|consists?|consisting|comprises?|made\\s+(?:up\\s+)?of|comes?\\s+(?:down\\s+)?to|boils?\\s+down|whole|entire|complete|full\\s+list)\\b";

	/** Question words. */
	const ASKS = array( 'what', 'how', 'why', 'when', 'where', 'who', 'which', 'can', 'does', 'do', 'is', 'are', 'should', 'will' );

	/** "-ing" verbs that start titles, and their plain form. */
	const GERUNDS = array(
		'moving'       => 'move',
		'choosing'     => 'choose',
		'restoring'    => 'restore',
		'securing'     => 'secure',
		'creating'     => 'create',
		'making'       => 'make',
		'using'        => 'use',
		'writing'      => 'write',
		'managing'     => 'manage',
		'comparing'    => 'compare',
		'updating'     => 'update',
		'configuring'  => 'configure',
		'saving'       => 'save',
		'removing'     => 'remove',
		'improving'    => 'improve',
		'changing'     => 'change',
		'deleting'     => 'delete',
		'preparing'    => 'prepare',
		'reducing'     => 'reduce',
		'storing'      => 'store',
		'migrating'    => 'migrate',
		'optimising'   => 'optimise',
		'optimizing'   => 'optimize',
		'setting'      => 'set',
		'getting'      => 'get',
		'running'      => 'run',
		'backing'      => 'back',
		'building'     => 'build',
		'adding'       => 'add',
		'installing'   => 'install',
		'protecting'   => 'protect',
		'fixing'       => 'fix',
		'starting'     => 'start',
		'selling'      => 'sell',
		'buying'       => 'buy',
		'finding'      => 'find',
		'registering'  => 'register',
		'testing'      => 'test',
		'speeding'     => 'speed',
		'cleaning'     => 'clean',
		'designing'    => 'design',
		'sending'      => 'send',
		'switching'    => 'switch',
		'transferring' => 'transfer',
		'upgrading'    => 'upgrade',
		'renewing'     => 'renew',
	);

	/** Pronouns that never belong in a keyword. */
	const PRONOUNS = array( 'we', 'our', 'us', 'you', 'your', 'it', 'its', 'they', 'their', 'them', 'this', 'that', 'these', 'those', 'he', 'she', 'his', 'her', 'i', 'me', 'my' );

	/**
	 * Context per page, for one request.
	 *
	 * @var array<int,array>
	 */
	private static $pages = array();

	/**
	 * Every page's title as Google shows it, for one request.
	 *
	 * @var array<int,string>|null
	 */
	private static $titles = null;

	/**
	 * A page as the editor holds it now, when that differs from what is
	 * saved: post_title, content, focus_keyword, title (the SEO title) and
	 * meta_desc, per page.
	 *
	 * @var array<int,array>
	 */
	private static $state = array();

	/**
	 * Work on a page as the editor holds it, unsaved changes and all (2.17.0,
	 * for DadsFam SEO Pro's editor tools). Pass the page this returns to the
	 * Writer, then call end_state().
	 *
	 * @param WP_Post $post  The page as saved.
	 * @param array   $state What the editor holds: post_title, content,
	 *                       focus_keyword, title, meta_desc (each optional).
	 * @return WP_Post
	 */
	public static function use_state( WP_Post $post, array $state ): WP_Post {
		$keep = array();
		foreach ( array( 'post_title', 'content', 'focus_keyword', 'title', 'meta_desc' ) as $k ) {
			if ( isset( $state[ $k ] ) && is_scalar( $state[ $k ] ) ) {
				$keep[ $k ] = (string) $state[ $k ];
			}
		}
		$copy = clone $post;
		if ( isset( $keep['post_title'] ) ) {
			$copy->post_title = $keep['post_title'];
		}
		if ( isset( $keep['content'] ) ) {
			$copy->post_content = $keep['content'];
		}
		self::$state[ (int) $post->ID ] = $keep;
		unset( self::$pages[ (int) $post->ID ] );
		return $copy;
	}

	/**
	 * Back to the page as saved.
	 *
	 * @param int $post_id Page.
	 * @return void
	 */
	public static function end_state( int $post_id ): void {
		unset( self::$state[ $post_id ], self::$pages[ $post_id ] );
	}

	// ─── Context ────────────────────────────────────────────────────────────

	/**
	 * Everything the Writer needs to know about a page.
	 *
	 * @param WP_Post $post The page.
	 * @return array
	 */
	public static function page( WP_Post $post ): array {
		$pid = (int) $post->ID;
		if ( isset( self::$pages[ $pid ] ) ) {
			return self::$pages[ $pid ];
		}
		if ( count( self::$pages ) > 40 ) {
			self::$pages = array();
		}
		$read     = class_exists( 'DFSEO_Brain' ) ? DFSEO_Brain::readable_post( $post ) : $post;
		$html     = (string) $read->post_content;
		$text     = DFSEO_Brain_Text::readable( $html );
		$title    = DFSEO_Brain_Text::clean_title( (string) $post->post_title );
		$kw       = DFSEO_Analysis::normalise_text( trim( isset( self::$state[ $pid ]['focus_keyword'] ) ? self::$state[ $pid ]['focus_keyword'] : (string) get_post_meta( $pid, '_dfseo_focus_keyword', true ) ) );
		$queries  = array();
		$sections = self::sections( $html );
		$headings = array();
		foreach ( (array) $sections['items'] as $s ) {
			$headings[] = (string) $s['heading'];
		}
		if ( class_exists( 'DFSEO_Brain_Demand' ) ) {
			foreach ( DFSEO_Brain_Demand::queries_for( $pid ) as $q ) {
				$q['intent'] = self::intent( (string) $q['query'] );
				$queries[]   = $q;
			}
		}
		$context = $title . ".\n" . $text;
		$english = DFSEO_AI_Lang::is_english( $text );
		$task    = $english ? DFSEO_AI_Lang::task_of( $title, $context ) : '';
		$ctx     = array(
			'id'       => $pid,
			'type'     => (string) $post->post_type,
			'title'    => $title,
			'html'     => $html,
			'text'     => $text,
			'context'  => $context,
			'lines'    => $title . "\n" . $text,
			'keyword'  => $kw,
			'queries'  => $queries,
			'task'     => $task,
			'kind'     => self::kind( $post, $title, $task, $headings ),
			'product'  => self::product( $post ),
			'facts'    => DFSEO_AI_Lang::facts( $text ),
			'concepts' => class_exists( 'DFSEO_AI_Mind' ) ? DFSEO_AI_Mind::concepts_of( $pid, 8 ) : array(),
			'sections' => $sections,
			'headings' => $headings,
			'prose'    => self::prose( $text, $headings, $english ),
			'words'    => str_word_count( $text ),
			'place'    => self::place(),
			'utility'  => self::is_utility( $pid ),
			// Contact, the privacy policy, the terms (2.17.1): pages about the
			// site, not its subject.
			'site'     => class_exists( 'DFSEO_Content' ) ? (string) ( DFSEO_Content::site_pages()[ $pid ] ?? '' ) : '',
			'english'  => $english,
			// A page that sells a service ("Our divorce lawyers help you…",
			// "We design fast websites…"): people ask what it costs and how
			// long it takes, not what it is.
			'service'  => (bool) preg_match( '/\b(?:we|our(?:\s+\w+){0,2})\s+(?:build|builds|design|designs|offer|offers|provide|provides|handle|handles|help|helps|make|makes|create|creates|install|installs|repair|repairs|fix|fixes|deliver|delivers|manage|manages|sell|sells|start|starts|cost|costs)\b/i', $text ),
		);
		self::$pages[ $pid ] = $ctx;
		return $ctx;
	}

	/**
	 * The real sentences of a page: each ends with a full stop, says
	 * something (has a verb) and is not a heading, a list item or a button.
	 * Descriptions, takeaways and answers are only ever made of these.
	 *
	 * @param string   $text     Page text.
	 * @param string[] $headings Its headings.
	 * @param bool     $english  Written in English (the verb test is English).
	 * @return string[]
	 */
	private static function prose( string $text, array $headings, bool $english = true ): array {
		$heads = array();
		foreach ( $headings as $h ) {
			$heads[ DFSEO_AI_Lang::key( $h ) ] = true;
		}
		$out = array();
		foreach ( DFSEO_AI_Lang::sentences( $text, 4 ) as $s ) {
			if ( ! preg_match( '/[.!?]["\')\]]*$/u', $s ) || isset( $heads[ DFSEO_AI_Lang::key( $s ) ] ) ) {
				continue;
			}
			if ( $english && str_word_count( $s ) < 12 && ! DFSEO_AI_Lang::has_verb( $s ) ) {
				continue; // "A once-off licence with free updates for life."
			}
			$out[] = $s;
			if ( count( $out ) >= 200 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Is a page part of the site's machinery (log in, account, cart, a
	 * contact form) rather than something people search for?
	 *
	 * @param int $post_id Page.
	 * @return bool
	 */
	private static function is_utility( int $post_id ): bool {
		if ( ! class_exists( 'DFSEO_Content' ) ) {
			return false;
		}
		$app = DFSEO_Content::app_pages()[ $post_id ] ?? null;
		return is_array( $app ) && (float) ( $app['confidence'] ?? 0 ) >= 0.75;
	}

	/**
	 * What a page is about, as a noun phrase that can stand in a question:
	 * "SSL certificate", "WordPress backups", "web design" (the place taken
	 * off), the product's name; '' for a page about nothing in particular
	 * (the front page, About, Contact) or one whose keyword is a question
	 * or a task.
	 *
	 * @param array $c Page context.
	 * @return string
	 */
	public static function topic_np( array $c ): string {
		$pid = (int) $c['id'];
		if ( isset( self::$pages[ $pid ]['topic_np'] ) ) {
			return (string) self::$pages[ $pid ]['topic_np'];
		}
		$np = '';
		if ( 'product' === $c['kind'] && ! empty( $c['product']['name'] ) ) {
			$np = (string) $c['product']['name'];
		} elseif ( ! $c['utility'] && 'home' !== $c['kind'] && '' === $c['site'] && ! preg_match( '/^about\b/i', $c['title'] ) ) {
			$cands   = array( $c['keyword'] => true );
			$derived = self::title_keyword( $c['title'] );
			if ( ! isset( $cands[ $derived ] ) ) {
				$cands[ $derived ] = false;
			}
			foreach ( array_slice( (array) $c['concepts'], 0, 3 ) as $k ) {
				// A concept only when the title is about it too.
				$name = (string) $k['name'];
				if ( DFSEO_AI_Lang::uses( $c['title'], $name ) && ! preg_match( '/\b(?:to|with|from|for|on|at|by)\b/i', $name ) && ! isset( $cands[ $name ] ) ) {
					$cands[ $name ] = false;
				}
			}
			foreach ( $cands as $p => $is_kw ) {
				$p = trim( (string) preg_replace( '/^(?:(?:what|who)\s+(?:is|are)\s+)?(?:(?:a|an|the)\s+)?/i', '', DFSEO_AI_Lang::normal( (string) $p ) ) );
				$p = self::plain_topic( $p, $c );
				$w = DFSEO_AI_Lang::words( $p );
				// The name the title leads with ("DadsFam Live Chat") is a thing
				// even where the grammar test reads "live" as a verb (2.17.1).
				$named = strtolower( $p ) === self::title_head( $c ) && ! preg_match( "/\\b(?:not|no|never|without|fix|fixed|error|errors|fails?|failing|broken|won't|can't|doesn't|isn't)\\b/i", $p );
				if ( ! $w || count( $w ) > 5 || ( 1 === count( $w ) && ! $is_kw && 'recipe' !== $c['kind'] ) || DFSEO_AI_Lang::is_question( $p ) || self::is_task( $w ) || ( ! $named && ! DFSEO_AI_Lang::is_thing( $p ) ) || self::is_place_only( $p, $c ) ) {
					continue;
				}
				$np = self::surface( $p, $c['title'] );
				$np = '' !== $np ? DFSEO_AI_Lang::sentence_case( $np, $c['context'], false ) : self::cased( $p, $c );
				break;
			}
		}
		if ( isset( self::$pages[ $pid ] ) ) {
			self::$pages[ $pid ]['topic_np'] = $np;
		}
		return $np;
	}

	/**
	 * A topic without the words that sell it: "7 Best Beaches in Cape Town"
	 * is about "beaches in Cape Town", "Easy Bobotie Recipe" about "bobotie",
	 * "web design cape town" about "web design".
	 *
	 * @param string $p Phrase.
	 * @param array  $c Page context.
	 * @return string
	 */
	private static function plain_topic( string $p, array $c ): string {
		$p = trim( (string) preg_replace( '/^\d+\s+/', '', $p ) );
		$p = trim( (string) preg_replace( '/^(?:(?:the\s+)?(?:best|top|easy|easiest|quick|simple|ultimate|complete|definitive|essential|perfect|great|amazing|awesome|classic|homemade|delicious|healthy|cheap|cheapest|free)\s+)+/i', '', $p ) );
		if ( 'recipe' === $c['kind'] ) {
			$p = trim( (string) preg_replace( '/^(?:how\s+to\s+make\s+(?:a\s+|an\s+|the\s+)?)|\s+recipes?$|^recipes?\s+(?:for\s+)?/i', '', $p ) );
		}
		// "Beaches in Cape Town" is the subject of a list; "web design cape
		// town" is a service in a place.
		return 'list' === $c['kind'] ? $p : self::strip_place( $p, $c );
	}

	/**
	 * Does a phrase start with something to do ("secure a WordPress login",
	 * "back up WordPress")?
	 *
	 * @param string[] $w Words, lower case.
	 * @return bool
	 */
	private static function is_task( array $w ): bool {
		if ( ! $w ) {
			return false;
		}
		if ( isset( self::GERUNDS[ $w[0] ] ) && isset( $w[1] ) && DFSEO_AI_Lang::is_closed( $w[1] ) ) {
			return true; // "moving your website".
		}
		list( $base, $form ) = DFSEO_AI_Lang::verb_form( $w[0] );
		if ( 'base' !== $form ) {
			return false;
		}
		$next = $w[1] ?? '';
		return ! DFSEO_AI_Lang::is_plain_verb( $w[0] ) ? ( '' !== $next && DFSEO_AI_Lang::is_closed( $next ) ) : true;
	}

	/**
	 * A phrase written the way the page writes it: "ssl certificate" becomes
	 * "SSL certificate", "google drive" becomes "Google Drive".
	 *
	 * @param string $phrase Phrase.
	 * @param array  $c      Page context.
	 * @return string
	 */
	public static function cased( string $phrase, array $c ): string {
		$out = DFSEO_AI_Lang::sentence_case( DFSEO_Brain_Text::title_case_from( $phrase, $c['lines'] ), $c['context'], false );
		foreach ( array( $c['place']['city'], (string) preg_replace( '/^the\s+/i', '', $c['place']['country'] ) ) as $pl ) {
			if ( '' !== $pl ) {
				$out = (string) preg_replace( '/(?<![\p{L}])' . preg_quote( $pl, '/' ) . '(?![\p{L}])/iu', $pl, $out );
			}
		}
		return $out;
	}

	/**
	 * The places a page is about: the business's city and country, and a
	 * place its own title names ("Web Design in Stellenbosch"), lower case.
	 *
	 * @param array $c Page context.
	 * @return string[]
	 */
	private static function places( array $c ): array {
		$out = array();
		foreach ( array( $c['place']['city'], $c['place']['country'] ) as $pl ) {
			$pl = strtolower( trim( (string) preg_replace( '/^the\s+/i', '', (string) $pl ) ) );
			if ( '' !== $pl ) {
				$out[] = $pl;
			}
		}
		if ( preg_match_all( '/\b(?:in|near)\s+(\p{Lu}[\p{Ll}\'-]+(?:\s+\p{Lu}[\p{Ll}\'-]+){0,2})/u', $c['title'], $m ) ) {
			foreach ( $m[1] as $name ) {
				$out[] = strtolower( (string) $name );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Words that only say where: "south", "africa", "african", "cape", "town".
	 *
	 * @param array $c Page context.
	 * @return array<string,bool>
	 */
	private static function place_words( array $c ): array {
		$demonyms = array(
			'south africa' => 'south african',
			'namibia'      => 'namibian',
			'botswana'     => 'botswanan',
			'zimbabwe'     => 'zimbabwean',
			'kenya'        => 'kenyan',
			'nigeria'      => 'nigerian',
			'uk'           => 'british',
			'ireland'      => 'irish',
			'australia'    => 'australian',
			'new zealand'  => 'new zealander',
			'us'           => 'american',
			'canada'       => 'canadian',
		);
		$out      = array();
		foreach ( self::places( $c ) as $pl ) {
			foreach ( DFSEO_AI_Lang::words( $pl . ' ' . ( $demonyms[ $pl ] ?? '' ) ) as $w ) {
				$out[ $w ] = true;
			}
		}
		return $out;
	}

	/**
	 * Does a phrase only say where ("south africa", "cape town")?
	 *
	 * @param string $phrase Phrase.
	 * @param array  $c      Page context.
	 * @return bool
	 */
	private static function is_place_only( string $phrase, array $c ): bool {
		$where = self::place_words( $c );
		$words = DFSEO_AI_Lang::words( $phrase );
		if ( ! $words ) {
			return false;
		}
		foreach ( $words as $w ) {
			if ( ! isset( $where[ $w ] ) && ! in_array( $w, array( 'in', 'near', 'the' ), true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * A phrase with the place taken off its end: "web design cape town" is
	 * "web design".
	 *
	 * @param string $phrase Phrase.
	 * @param array  $c      Page context.
	 * @return string
	 */
	private static function strip_place( string $phrase, array $c ): string {
		foreach ( self::places( $c ) as $pl ) {
			$phrase = (string) preg_replace( '/\s+(?:in\s+|near\s+)?' . preg_quote( $pl, '/' ) . '$/iu', '', $phrase );
		}
		return trim( $phrase );
	}

	/**
	 * Forget the per-request context (after a page changed).
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$pages  = array();
		self::$titles = null;
	}

	/**
	 * What kind of page it is.
	 *
	 * @param WP_Post  $post     The page.
	 * @param string   $title    Clean title.
	 * @param string   $task     The task a how-to teaches, or ''.
	 * @param string[] $headings Its headings.
	 * @return string home | product | news | recipe | howto | list | compare | question | article | page
	 */
	private static function kind( WP_Post $post, string $title, string $task, array $headings = array() ): string {
		if ( class_exists( 'DFSEO_Content' ) && DFSEO_Content::front_page_id() === (int) $post->ID ) {
			return 'home';
		}
		if ( 'product' === $post->post_type ) {
			return 'product';
		}
		$heads = strtolower( implode( ' | ', $headings ) );
		if ( 'post' === $post->post_type && preg_match( '/\b(?:announc\w*|launch(?:es|ed)?|breaking|this (?:week|weekend|month)|today|yesterday|unveil\w*|reports?|says)\b/i', $title ) ) {
			return 'news';
		}
		if ( preg_match( '/\brecipes?\b/i', $title ) || ( preg_match( '/(?:^|\|\s)ingredients\b/', $heads ) && preg_match( '/(?:^|\|\s)(?:method|instructions|directions|steps|how to make|preparation)\b/', $heads ) ) ) {
			return 'recipe';
		}
		if ( '' !== $task ) {
			return 'howto';
		}
		$low = strtolower( $title );
		if ( preg_match( '/^\d+\s+\w+/', $low ) ) {
			return 'list';
		}
		if ( preg_match( '/\s(vs\.?|versus)\s/', $low ) ) {
			return 'compare';
		}
		if ( DFSEO_AI_Lang::is_question( $title ) ) {
			return 'question';
		}
		return 'post' === $post->post_type ? 'article' : 'page';
	}

	/**
	 * What a search is after.
	 *
	 * @param string $query Search, lower case.
	 * @return string buy | compare | learn | local | other
	 */
	public static function intent( string $query ): string {
		$q = ' ' . strtolower( $query ) . ' ';
		if ( preg_match( '/\s(vs|versus|compare|comparison|alternatives?|review|reviews|best|top)\s/', $q ) ) {
			return 'compare';
		}
		if ( preg_match( '/\s(buy|price|prices|pricing|cost|costs|cheap|cheapest|deal|deals|sale|shop|order|discount|coupon|hire|quote|quotes|for sale|delivery|online)\s/', $q ) ) {
			return 'buy';
		}
		if ( preg_match( '/\snear me\s/', $q ) ) {
			return 'local';
		}
		if ( preg_match( '/^\s(what|how|why|when|who|which|where|can|does|do|is|are|should)\s|\s(guide|tutorial|tips|ideas|examples|meaning|definition|explained|steps)\s/', $q ) ) {
			return 'learn';
		}
		return 'other';
	}

	/**
	 * A WooCommerce product's facts.
	 *
	 * @param WP_Post $post The page.
	 * @return array
	 */
	private static function product( WP_Post $post ): array {
		if ( 'product' !== $post->post_type || ! function_exists( 'wc_get_product' ) ) {
			return array();
		}
		$p = wc_get_product( $post->ID );
		if ( ! $p ) {
			return array();
		}
		$cats = wp_get_post_terms( $post->ID, 'product_cat', array( 'fields' => 'names' ) );
		$cur  = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
		$min  = '';
		if ( '' !== (string) $p->get_price() ) {
			$price = (float) $p->get_price();
			$min   = $cur . number_format_i18n( $price, floor( $price ) === $price ? 0 : 2 );
		}
		return array(
			'name'     => DFSEO_Brain_Text::clean_title( (string) $post->post_title ),
			'price'    => $min,
			'variable' => $p->is_type( 'variable' ),
			'on_sale'  => $p->is_on_sale(),
			'in_stock' => $p->is_in_stock(),
			'sku'      => (string) $p->get_sku(),
			'brand'    => self::product_brand( $post->ID ),
			'category' => is_array( $cats ) && $cats ? (string) $cats[0] : '',
			'short'    => DFSEO_AI_Lang::normal( (string) $post->post_excerpt ),
		);
	}

	/**
	 * A product's brand, from a brand taxonomy or attribute.
	 *
	 * @param int $id Product.
	 * @return string
	 */
	private static function product_brand( int $id ): string {
		foreach ( array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$t = wp_get_post_terms( $id, $tax, array( 'fields' => 'names' ) );
				if ( is_array( $t ) && $t ) {
					return (string) $t[0];
				}
			}
		}
		return '';
	}

	/**
	 * Where the business is: its city (DadsFam SEO Pro's Local SEO) and its
	 * country (Local SEO, the shop's country, or the site's domain).
	 *
	 * @return array{city:string,country:string}
	 */
	public static function place(): array {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$names   = array(
			'ZA' => 'South Africa',
			'NA' => 'Namibia',
			'BW' => 'Botswana',
			'ZW' => 'Zimbabwe',
			'KE' => 'Kenya',
			'NG' => 'Nigeria',
			'GB' => 'the UK',
			'UK' => 'the UK',
			'IE' => 'Ireland',
			'AU' => 'Australia',
			'NZ' => 'New Zealand',
			'US' => 'the US',
			'CA' => 'Canada',
		);
		$country = trim( (string) get_option( 'dfseo_local_country', '' ) );
		if ( 2 === strlen( $country ) ) {
			$country = $names[ strtoupper( $country ) ] ?? '';
		}
		if ( '' === $country ) {
			$base = (string) get_option( 'woocommerce_default_country', '' );
			if ( '' !== $base && function_exists( 'WC' ) ) {
				$country = $names[ strtoupper( substr( $base, 0, 2 ) ) ] ?? '';
			}
		}
		if ( '' === $country ) {
			$host    = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
			$tld     = strtoupper( (string) substr( (string) strrchr( $host, '.' ), 1 ) );
			$country = $names[ $tld ] ?? '';
		}
		$memo = array(
			'city'    => trim( (string) get_option( 'dfseo_local_city', '' ) ),
			'country' => $country,
		);
		return $memo;
	}

	/**
	 * How the site writes its titles: the name and separator at the end
	 * (from the title template), and Title Case or sentence case (from the
	 * titles of its own pages).
	 *
	 * @return array{brand:string,sep:string,brand_on:bool,title_case:bool}
	 */
	public static function site_style(): array {
		$s = get_transient( 'dfseo_ai_style' );
		if ( is_array( $s ) && 2 === (int) ( $s['v'] ?? 0 ) ) {
			return $s;
		}
		global $wpdb;
		$titles = $wpdb->get_col( "SELECT post_title FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page','product') ORDER BY ID DESC LIMIT 80" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one small read, kept for half a day.
		$title  = 0;
		$seen   = 0;
		foreach ( (array) $titles as $t ) {
			$words = array_values(
				array_filter(
					(array) preg_split( '/\s+/u', DFSEO_AI_Lang::normal( (string) $t ) ),
					static function ( $w ) {
						return strlen( (string) $w ) > 3 && preg_match( '/^\p{L}/u', (string) $w );
					}
				)
			);
			if ( count( $words ) < 3 ) {
				continue;
			}
			++$seen;
			$caps = 0;
			foreach ( array_slice( $words, 1 ) as $w ) {
				$caps += preg_match( '/^\p{Lu}/u', (string) $w ) ? 1 : 0;
			}
			if ( $caps >= 0.7 * ( count( $words ) - 1 ) ) {
				++$title;
			}
		}
		$tpl = (string) get_option( 'dfseo_title_template', '%title% %sep% %sitename%' );
		$s   = array(
			'v'          => 2,
			'brand'      => html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'sep'        => (string) get_option( 'dfseo_separator', "\u{2013}" ),
			'brand_on'   => false !== strpos( $tpl, '%sitename%' ),
			'title_case' => $seen < 4 || $title * 2 >= $seen,
		);
		set_transient( 'dfseo_ai_style', $s, 12 * HOUR_IN_SECONDS );
		return $s;
	}

	/**
	 * How a text writes a phrase, punctuation and all: "spf dkim dmarc" in
	 * "SPF, DKIM and DMARC Explained" is "SPF, DKIM and DMARC". '' when the
	 * text does not have it.
	 *
	 * @param string $phrase Phrase.
	 * @param string $text   Text.
	 * @return string
	 */
	private static function surface( string $phrase, string $text ): string {
		$words = DFSEO_AI_Lang::words( $phrase );
		if ( ! $words ) {
			return '';
		}
		$re = '/(?<![\p{L}\p{N}])' . implode(
			'[\s,]+(?:(?:and|&)\s+)?',
			array_map(
				static function ( $w ) {
					return preg_quote( (string) $w, '/' );
				},
				$words
			)
		) . '(?![\p{L}\p{N}])/iu';
		return preg_match( $re, $text, $m ) ? trim( (string) $m[0] ) : '';
	}

	// ─── Titles ─────────────────────────────────────────────────────────────

	/**
	 * The title a page really has in Google's results: its own SEO title, or
	 * the site's title template filled in.
	 *
	 * @param WP_Post $post The page.
	 * @return string
	 */
	public static function effective_title( WP_Post $post ): string {
		$raw = trim( isset( self::$state[ (int) $post->ID ]['title'] ) ? self::$state[ (int) $post->ID ]['title'] : (string) get_post_meta( $post->ID, '_dfseo_title', true ) );
		if ( '' === $raw ) {
			$raw = class_exists( 'DFSEO_Content' ) && DFSEO_Content::front_page_id() === (int) $post->ID ? (string) get_option( 'dfseo_home_title', '' ) : (string) get_option( 'dfseo_title_template', '%title% %sep% %sitename%' );
			$raw = '' === $raw ? '%sitename%' : $raw;
		}
		return self::expand( $raw, $post );
	}

	/**
	 * A title template filled in.
	 *
	 * @param string  $raw  Template.
	 * @param WP_Post $post The page.
	 * @return string
	 */
	public static function expand( string $raw, WP_Post $post ): string {
		$style = self::site_style();
		$vars  = array(
			'%sitename%' => $style['brand'],
			'%sep%'      => $style['sep'],
			'%tagline%'  => html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'description' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'%page%'     => '',
			'%title%'    => html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'%year%'     => wp_date( 'Y' ),
		);
		if ( preg_match( '/%(?!title%|sitename%|sep%|tagline%|page%|year%)[a-z_]+%/', $raw ) && class_exists( 'DFSEO_Core' ) && isset( DFSEO_Core::instance()->meta ) ) {
			$out = DFSEO_Core::instance()->meta->parse_template( $raw, $post );
		} else {
			$out = strtr( $raw, $vars );
		}
		return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $out ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	/**
	 * Every indexable page's title as Google shows it (lower case), so a new
	 * title never repeats another page's.
	 *
	 * @return array<int,string>
	 */
	public static function all_titles(): array {
		if ( null !== self::$titles ) {
			return self::$titles;
		}
		global $wpdb;
		$types = class_exists( 'DFSEO_Brain' ) ? DFSEO_Brain::post_types() : array( 'post', 'page' );
		if ( ! $types ) {
			self::$titles = array();
			return self::$titles;
		}
		$in    = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$sql   = "SELECT p.ID, p.post_title, t.meta_value AS seo, n.meta_value AS noindex FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_dfseo_title' LEFT JOIN {$wpdb->postmeta} n ON n.post_id = p.ID AND n.meta_key = '_dfseo_noindex' WHERE p.post_status = 'publish' AND p.post_type IN ($in) ORDER BY p.ID DESC LIMIT 5000";
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql, $types ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one read per request; $in is only %s placeholders, prepared here.
		$style = self::site_style();
		$tpl   = (string) get_option( 'dfseo_title_template', '%title% %sep% %sitename%' );
		$out   = array();
		foreach ( (array) $rows as $r ) {
			if ( '1' === (string) $r->noindex ) {
				continue;
			}
			$raw                 = '' !== trim( (string) $r->seo ) ? (string) $r->seo : $tpl;
			$t                   = strtr(
				$raw,
				array(
					'%title%'    => html_entity_decode( wp_strip_all_tags( (string) $r->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
					'%sitename%' => $style['brand'],
					'%sep%'      => $style['sep'],
					'%page%'     => '',
				)
			);
			$out[ (int) $r->ID ] = DFSEO_Analysis::normalise_text( trim( (string) preg_replace( '/\s+/u', ' ', $t ) ) );
		}
		self::$titles = $out;
		return $out;
	}

	/**
	 * SEO title ideas for a page, best first. Each fits Google's width, is
	 * unique on the site, and is scored by what earns clicks here.
	 *
	 * @param WP_Post     $post    The page.
	 * @param int         $n       How many.
	 * @param string|null $keyword Focus keyword to write for (the page's own when null).
	 * @return array[] Each: title (as shown), value (to store), px, pattern, why, score.
	 */
	public static function titles( WP_Post $post, int $n = 3, ?string $keyword = null ): array {
		$c = self::page( $post );
		if ( $c['utility'] ) {
			return array(); // A log-in or account page needs no title work.
		}
		$style = self::site_style();
		$kw    = null === $keyword ? $c['keyword'] : DFSEO_Analysis::normalise_text( $keyword );
		$name  = $c['title'];
		$cands = array();
		$add   = static function ( string $main, string $pattern, string $why, float $prior ) use ( &$cands ) {
			$main = trim( (string) preg_replace( '/\s+/u', ' ', $main ) );
			if ( '' !== $main && ! isset( $cands[ strtolower( $main ) ] ) ) {
				$cands[ strtolower( $main ) ] = array( $main, $pattern, $why, $prior );
			}
		};
		$case  = static function ( string $phrase ) use ( $c, $style ): string {
			$phrase = DFSEO_Brain_Text::title_case_from( $phrase, $c['lines'] );
			return $style['title_case'] ? $phrase : DFSEO_AI_Lang::sentence_case( $phrase, $c['context'] );
		};

		if ( 'home' === $c['kind'] ) {
			// The front page: the name of the business and what it does,
			// never "Home".
			$tagline = trim( html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'description' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' !== $tagline && ! preg_match( '/^just another\b/i', $tagline ) && '' !== $style['brand'] ) {
				$add( $style['brand'] . ' ' . $style['sep'] . ' ' . $tagline, 'home', __( 'Your name, then what you do, in your own tagline.', 'dadsfam-seo' ), 0.1 );
			}
			$lead = (string) ( $c['headings'][0] ?? '' );
			if ( '' !== $lead && str_word_count( $lead ) >= 3 && ! DFSEO_AI_Lang::is_question( $lead ) && ! DFSEO_AI_Lang::is_imperative( $lead ) ) {
				$add( $case( $lead ), 'home', __( 'What your front page says you do.', 'dadsfam-seo' ), 0.08 );
			}
			if ( '' !== $kw && '' !== $style['brand'] && false === stripos( $kw, $style['brand'] ) ) {
				$add( $style['brand'] . ' ' . $style['sep'] . ' ' . $case( $kw ), 'home', __( 'Your name, then the words people search for what you do.', 'dadsfam-seo' ), 0.06 );
			}
			if ( ! $cands && '' !== $style['brand'] ) {
				$add( $style['brand'], 'home', __( 'Your name: what people search to find you.', 'dadsfam-seo' ), 0.0 );
			}
		} elseif ( '' !== $name ) {
			$add( $name, 'name', __( 'The page\'s own name, made to fit.', 'dadsfam-seo' ), 0.0 );
			// Too wide for Google: the same title, with what does not say
			// what the page is taken out.
			if ( DFSEO_AI_Lang::px( $name ) > DFSEO_AI_Lang::TITLE_PX - 60 ) {
				foreach ( self::shorter_titles( $name ) as $short ) {
					// Never a cut that loses the focus keyword the title says
					// ("Free job opportunities" out of "Free job opportunities
					// for youth — …") (2.17.4).
					if ( '' !== $kw && DFSEO_AI_Lang::uses( $name, $kw ) && ! DFSEO_AI_Lang::uses( $short, $kw ) ) {
						continue;
					}
					$add( $short, 'short', __( 'The page\'s own title, cut to what fits: the words that say what it is stay.', 'dadsfam-seo' ), 0.02 );
				}
			}
			// Another page goes out with the same title: say what is different.
			if ( self::same_title_pages( $c ) ) {
				foreach ( self::distinct_titles( $c ) as $d ) {
					$add( $d, 'distinct', __( 'Another page has this title too; this one says what is different about this page.', 'dadsfam-seo' ), 0.06 );
				}
			}
			// A short title leaves most of the line empty: say what the page
			// gives people, in its own terms (2.17.0).
			$shown = $style['brand_on'] && '' !== $style['brand'] ? $name . ' ' . $style['sep'] . ' ' . $style['brand'] : $name;
			if ( $c['english'] && DFSEO_AI_Lang::px( $shown ) < 430 && '' === self::nav_keyword( $c ) && '' === $c['site'] && ! in_array( $c['kind'], array( 'product', 'news', 'list' ), true ) ) {
				foreach ( self::fuller_titles( $post, $c, $name ) as $f ) {
					$add( $f[0], $f[1], $f[2], $f[3] );
				}
			}
		}
		if ( '' !== $kw && 'home' !== $c['kind'] ) {
			$k = $case( $kw ) . ( DFSEO_AI_Lang::is_question( $kw ) && '?' !== substr( $kw, -1 ) ? '?' : '' );
			// The keyword on its own only where the title does not already say
			// it (2.17.0): "Web Design Cape Town" is a worse "Web Design in
			// Cape Town", "Back Up WordPress to Google Drive" a worse "How to
			// Back Up…", and "Uptime" a worse "What Is Uptime?".
			$first = strtolower( (string) strtok( $kw, ' ' ) );
			$order = '' !== DFSEO_AI_Lang::verb_form( $first )[0] && 'base' === DFSEO_AI_Lang::verb_form( $first )[1] && ! DFSEO_AI_Lang::is_question( $kw );
			if ( '' === $name || ( ! DFSEO_AI_Lang::uses( $name, $kw ) && ! $order && '?' !== substr( $name, -1 ) ) ) {
				$add( $k, 'keyword', __( 'Leads with the focus keyword: the words people search, first.', 'dadsfam-seo' ), 0.05 );
			}
			if ( '' !== $name && ! DFSEO_AI_Lang::uses( $name, $kw ) ) {
				$add( $k . ': ' . $name, 'keyword_first', __( 'Puts the focus keyword first and keeps the page\'s own name after it.', 'dadsfam-seo' ), 0.1 );
			}
			// The place people search with, for a page that sells something
			// here: never on a "what is" page or twice.
			$sells = in_array( $c['kind'], array( 'page', 'product' ), true ) && ( self::has_intent( $c, 'buy' ) || self::has_intent( $c, 'local' ) || DFSEO_AI_Lang::answers( 'cost', $c['text'] ) );
			$here  = false;
			foreach ( self::places( $c ) as $pl ) {
				$here = $here || false !== stripos( $kw, $pl ) || self::says_place( $kw, $pl );
			}
			if ( $sells && ! $here ) {
				foreach ( array( $c['place']['city'], $c['place']['country'] ) as $where ) {
					if ( '' !== $where && 0 !== strpos( $where, 'the ' ) && false !== stripos( $c['text'], $where ) && self::place_fits( $kw, $where, $name ) ) {
						$local = self::local_title( $k, $kw, $where, $name, $c['text'] );
						if ( '' !== $local ) {
							$add( $local, 'local', __( 'Adds the place people search with: the page itself mentions it.', 'dadsfam-seo' ), 0.07 );
						}
						break;
					}
				}
			}
		}
		// The search the page is already shown for most, when the title does
		// not say it (2.17.0): matching the words people typed earns the click.
		$brand_stems = array();
		foreach ( DFSEO_AI_Lang::stems_of( $style['brand'] ) as $b ) {
			$brand_stems[ $b ] = true;
		}
		foreach ( $c['queries'] as $q ) {
			$words = DFSEO_AI_Lang::words( (string) $q['query'] );
			if ( 'home' === $c['kind'] || count( $words ) < 2 || (int) $q['impressions'] < 20 || DFSEO_AI_Learn::is_brand( (string) $q['query'], $brand_stems ) || ! self::on_page( (string) $q['query'], $c ) ) {
				continue;
			}
			if ( DFSEO_AI_Lang::uses( $name, (string) $q['query'] ) ) {
				break; // The title already answers its main search.
			}
			$asks = DFSEO_AI_Lang::is_question( (string) $q['query'] );
			$said = $asks ? (string) preg_replace( '/\?$/', '', self::query_question( (string) $q['query'], $c ) ) : $case( (string) $q['query'] );
			$said = $asks && $style['title_case'] ? DFSEO_Brain_Text::title_case_from( $said, $c['lines'] ) : $said;
			$said = $said . ( $asks ? '?' : '' );
			$why  = sprintf(
				/* translators: 1: search, 2: times shown. */
				__( 'People find this page by searching "%1$s" (shown %2$s times in four weeks), so the title says exactly that.', 'dadsfam-seo' ),
				(string) $q['query'],
				number_format_i18n( (int) $q['impressions'] )
			);
			$add( $said, $asks ? 'question' : 'search_first', $why, $asks ? 0.12 : 0.08 );
			if ( ! $asks && '' !== $name ) {
				$add( $said . ': ' . $name, 'search_first', $why, 0.12 ); // The search, then what the page is.
			}
			break;
		}
		if ( '' !== $c['task'] ) {
			$steps = self::step_count( $c );
			$how   = $case( 'how to ' . $c['task'] );
			if ( $steps >= 3 && $steps <= 12 ) {
				/* translators: 1: "How to …", 2: number of steps. */
				$add( sprintf( __( '%1$s in %2$d Steps', 'dadsfam-seo' ), $how, $steps ), 'steps', __( 'Says how many steps the page walks through: people click a clear promise.', 'dadsfam-seo' ), 0.08 );
			} elseif ( ! preg_match( '/[(\[][^)\]]*[)\]]/u', $name ) ) {
				// Never in place of the page's own promise: "(3 commands)",
				// "(read me first)" (2.17.4).
				/* translators: %s: "How to …". */
				$add( sprintf( __( '%s (Step-by-Step)', 'dadsfam-seo' ), $how ), 'howto', __( 'A "how to" title that promises the whole walk-through.', 'dadsfam-seo' ), 0.06 );
			}
		}
		// A list page whose title does not say how many it lists.
		if ( preg_match( '/^(ways|tips|ideas|reasons|things|mistakes|steps|examples|questions|signs|benefits|tools)\b/i', $name ) ) {
			$levels = array_column( (array) $c['sections']['items'], 'level' );
			$top    = $levels ? min( $levels ) : 2;
			$items  = count( array_keys( $levels, $top, true ) );
			if ( $items >= 3 && $items <= 40 ) {
				$add( $items . ' ' . $name, 'number', __( 'A number tells people exactly what they get.', 'dadsfam-seo' ), 0.06 );
			}
		}
		// The year, for pages people want current ("best", "guide", lists),
		// only when the page was updated this year.
		$year = wp_date( 'Y' );
		if ( in_array( $c['kind'], array( 'list', 'compare' ), true ) || preg_match( '/\b(best|top|guide|prices?|review)\b/i', $name ) ) {
			if ( ! preg_match( '/\b(19|20)\d{2}\b/', $name ) && get_post_modified_time( 'Y', false, $post ) === $year ) {
				$add( $name . ' (' . $year . ')', 'year', __( 'Shows the page is up to date: the year is in the title and the page was updated this year.', 'dadsfam-seo' ), 0.03 );
			}
		}
		if ( 'product' === $c['kind'] && ! empty( $c['product']['name'] ) ) {
			$where = '' !== $c['place']['country'] && 0 !== strpos( $c['place']['country'], 'the ' ) ? $c['place']['country'] : '';
			$add(
				'' !== $where
					/* translators: 1: product, 2: country. */
					? sprintf( __( '%1$s – Buy Online in %2$s', 'dadsfam-seo' ), $c['product']['name'], $where )
					/* translators: %s: product. */
					: sprintf( __( 'Buy %s Online', 'dadsfam-seo' ), $c['product']['name'] ),
				'buy',
				__( 'Says what people can do here: buy it, online.', 'dadsfam-seo' ),
				0.05
			);
		}

		// Score every idea as it would show, with the name at the end when the
		// site's titles carry it and there is room.
		$taken = self::other_titles( (int) $post->ID );
		$out   = array();
		foreach ( $cands as $cand ) {
			list( $main, $pattern, $why, $prior ) = $cand;
			$main                                 = DFSEO_AI_Lang::respell( $main );
			$shown                                = $main;
			$value                                = $main;
			if ( $style['brand_on'] && '' !== $style['brand'] && false === stripos( $main, $style['brand'] ) ) {
				$with = $main . ' ' . $style['sep'] . ' ' . $style['brand'];
				if ( DFSEO_AI_Lang::px( $with ) <= DFSEO_AI_Lang::TITLE_PX ) {
					$shown = $with;
					$value = $main . ' %sep% %sitename%';
					if ( 'home' === $pattern ) {
						$why .= ' ' . __( 'Your name follows it.', 'dadsfam-seo' );
					}
				}
			}
			$px = DFSEO_AI_Lang::px( $shown );
			if ( $px > DFSEO_AI_Lang::TITLE_PX || self::repeats( $shown ) ) {
				continue;
			}
			$key = DFSEO_Analysis::normalise_text( $shown );
			if ( in_array( $key, $taken, true ) ) {
				continue; // Another page already goes out with this title.
			}
			$score = $prior + DFSEO_AI_Learn::title_score( $shown, $kw, $style['brand'] );
			if ( '' !== $kw && DFSEO_AI_Lang::uses( $shown, $kw ) ) {
				$score += 0.3;
			}
			$top = self::top_query( $c );
			if ( '' !== $top && DFSEO_AI_Lang::uses( $shown, $top ) ) {
				$score += 0.15;
			}
			$out[] = array(
				'title'   => $shown,
				'value'   => $value,
				'px'      => $px,
				'pattern' => $pattern,
				'why'     => $why . ' ' . self::pattern_note( $px ),
				'score'   => round( $score, 3 ),
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);
		return array_slice( $out, 0, max( 1, $n ) );
	}

	/**
	 * Does a phrase name a place in any of the ways people write it ("SA",
	 * "ZA", "South African" for South Africa) (2.17.4)?
	 *
	 * @since 2.17.4
	 * @param string $phrase Phrase.
	 * @param string $place  Place, lower case ("south africa").
	 * @return bool
	 */
	private static function says_place( string $phrase, string $place ): bool {
		$other = array(
			'south africa' => array( 'sa', 'za', 'rsa', 'south african', 'mzansi' ),
			'namibia'      => array( 'namibian' ),
			'botswana'     => array( 'botswanan' ),
			'zimbabwe'     => array( 'zim', 'zimbabwean' ),
			'kenya'        => array( 'kenyan' ),
			'nigeria'      => array( 'nigerian' ),
			'ireland'      => array( 'irish' ),
			'australia'    => array( 'aus', 'australian' ),
			'new zealand'  => array( 'nz', 'new zealander' ),
			'canada'       => array( 'canadian' ),
		);
		$place = strtolower( trim( (string) preg_replace( '/^the\s+/i', '', $place ) ) );
		foreach ( array_merge( array( $place ), $other[ $place ] ?? array() ) as $name ) {
			if ( '' !== $name && preg_match( '/(?<![\p{L}\p{N}])' . str_replace( ' ', '\s+', preg_quote( $name, '/' ) ) . '(?![\p{L}\p{N}])/iu', $phrase ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * May a title be the keyword with the place after it ("Municipality Call
	 * Centre Numbers in South Africa") (2.17.4)? Only when the keyword is the
	 * name the title leads with, so nothing the title says is lost ("Missing
	 * Person in South Africa" was offered for "No, You Do NOT Wait 24 Hours
	 * - The Missing Person Myth…", "Centres and Opportunities in South
	 * Africa" for "Resource Centre: Youth Centres and Opportunities"); never
	 * when the title says the place already, unless word for word ("How to
	 * Complain About Government in South Africa" out of "How to complain
	 * about government in South Africa when it fails you"); and never for a
	 * company's name ("Brink Solutions in South Africa"): people search a
	 * name alone.
	 *
	 * @since 2.17.4
	 * @param string $kw    Focus keyword.
	 * @param string $where City or country.
	 * @param string $name  The page's own title.
	 * @return bool
	 */
	private static function place_fits( string $kw, string $where, string $name ): bool {
		$kw = DFSEO_Analysis::normalise_text( $kw );
		if ( '' === $kw ) {
			return false;
		}
		// The place by its own name: "SA Youth" in a title is a programme.
		if ( self::names_place( $name, $where ) ) {
			return false !== strpos( ' ' . DFSEO_Analysis::normalise_text( $name ) . ' ', ' ' . $kw . ' in ' . DFSEO_Analysis::normalise_text( $where ) . ' ' );
		}
		$lead = DFSEO_Analysis::normalise_text( self::title_parts( $name )[0] );
		// The keyword, or the keyword and a word that adds nothing ("Pest
		// Control Services" for "pest control").
		$rest = trim( 0 === strpos( $lead . ' ', $kw . ' ' ) ? (string) substr( $lead, strlen( $kw ) ) : $lead );
		if ( $lead !== $kw && ! preg_match( '/^(?:services?|company|companies|specialists?|experts?|professionals?|contractors?|providers?)$/', $rest ) ) {
			return false;
		}
		// A company's name ("Brink Solutions", "Acme Holdings"): people search
		// it without the place.
		return ! preg_match( '/\s(?:solutions|holdings|group|pty|ltd|inc|llc|cc|studios?|agency|consulting|consultants|enterprises|industries|labs|technologies|trading|ventures|partners|associates|corporation|corp)$/', $kw );
	}

	/**
	 * The page's title with the place people search with (2.17.4). The place
	 * goes right after the name the title leads with, and everything after
	 * that stays ("Plumber in Cape Town – 24/7 Call-Outs", "Plumber in Cape
	 * Town, Open Nights and Weekends"), or after a list of services
	 * ("Plumber, Electrician and Handyman in Cape Town"). Only a
	 * title too wide for Google anyway loses the rest ("Municipality Call
	 * Centre Numbers in South Africa"). '' for a title that names another
	 * place ("Emergency Plumber – Johannesburg & Pretoria", "Plumber
	 * Johannesburg") or this one already, and for a question.
	 *
	 * @since 2.17.4
	 * @param string $k     Focus keyword, cased for a title.
	 * @param string $kw    Focus keyword, lower case.
	 * @param string $where City or country.
	 * @param string $name  The page's own title.
	 * @param string $text  The page's text.
	 * @return string
	 */
	private static function local_title( string $k, string $kw, string $where, string $name, string $text ): string {
		$in = static function ( string $what ) use ( $where ): string {
			/* translators: 1: a keyword or topic, 2: a city or country. */
			return sprintf( __( '%1$s in %2$s', 'dadsfam-seo' ), $what, $where );
		};
		// The title says "keyword in place" word for word: those words.
		if ( self::names_place( $name, $where ) ) {
			return $in( $k );
		}
		list( $lead, $tail ) = self::title_parts( $name );
		if ( self::other_place( $kw, $tail, $text, $where ) ) {
			return '';
		}
		$lead = DFSEO_Analysis::normalise_text( $lead ) === $kw ? $k : $lead;
		$sep  = preg_match( '/^\s*(\S)/u', $tail, $sm ) ? $sm[1] : '';
		if ( '' === $sep ) {
			return $in( $lead );
		}
		if ( '?' === $sep || '!' === $sep ) {
			return '';
		}
		$full = '';
		if ( ! self::says_place( $tail, $where ) ) {
			$first = (string) ( DFSEO_AI_Lang::words( $tail )[0] ?? '' );
			$vf    = DFSEO_AI_Lang::verb_form( $first );
			// After a comma, what it is like ("Open Nights and Weekends",
			// "Licensed and Insured", "24/7") is said about the business; more
			// of what it does ("Electrician and Handyman") is not.
			$aside = '' === $first || preg_match( '/^\d|(?:able|ible|ful|ous|less)$/', $first ) || 'past' === $vf[1] || DFSEO_AI_Lang::is_describing( $first ) || DFSEO_AI_Lang::is_adverb( $first );
			if ( ',' !== $sep || $aside ) {
				$full = $in( $lead ) . $tail;
			} elseif ( preg_match( '/\s(?:and|&)\s/u', $tail ) && ! preg_match( '/[:|(\[?!]|\s[\x{2013}\x{2014}-]\s/u', $tail ) ) {
				// A list of what the business does: the place after all of it.
				$full = $in( $lead . $tail );
			}
		}
		if ( '' !== $full && DFSEO_AI_Lang::px( $full ) <= DFSEO_AI_Lang::TITLE_PX ) {
			return $full;
		}
		// No room for the rest, or it says the place already: only where the
		// title is cut anyway.
		return DFSEO_AI_Lang::px( $name ) > DFSEO_AI_Lang::TITLE_PX - 60 ? $in( $lead ) : '';
	}

	/**
	 * Does the page name another place where a title would put this one
	 * (2.17.4)? The end of the keyword ("plumber johannesburg"), or a rest of
	 * the title made only of names ("Johannesburg & Pretoria"), that the page
	 * says as a place ("in Johannesburg"). Never a product or a language:
	 * "set up in WordPress" says nothing about the first word of the keyword
	 * for WordPress Hosting, and "Built in WordPress" is no list of names.
	 *
	 * @since 2.17.4
	 * @param string $kw    Focus keyword, lower case.
	 * @param string $tail  What the title says after the name it leads with.
	 * @param string $text  The page's text.
	 * @param string $where The place a title would add.
	 * @return bool
	 */
	private static function other_place( string $kw, string $tail, string $text, string $where ): bool {
		$own  = array_flip( DFSEO_AI_Lang::words( $where ) );
		$said = static function ( string $phrase ) use ( $text ): bool {
			// Never a month, a day or a language ("in March", "in Afrikaans"),
			// nor the start of a longer name ("in Google Ads").
			if ( preg_match( '/^(?:january|february|march|april|may|june|july|august|september|october|november|december|monday|tuesday|wednesday|thursday|friday|saturday|sunday|afrikaans|english|(?:isi)?zulu|(?:isi)?xhosa|(?:se)?sotho|sepedi|(?:se)?tswana|(?:xi)?tsonga|(?:tshi)?venda|(?:isi)?ndebele|(?:si)?swati|french|german|spanish|portuguese|italian|dutch|mandarin|chinese|japanese|arabic|hindi|swahili)$/i', $phrase ) || ! preg_match_all( '/(?<![\p{L}\p{N}])(?:in|across|throughout|around|near|outside)\s+(' . str_replace( ' ', '\s+', preg_quote( $phrase, '/' ) ) . ')(?![\p{L}\p{N}])(?-i:(?!\s+\p{Lu}))/iu', $text, $m ) ) {
				return false;
			}
			foreach ( $m[1] as $form ) {
				if ( preg_match( '/^\p{Lu}/u', $form ) ) {
					return true;
				}
			}
			return false;
		};
		// The end of the keyword: "plumber johannesburg", "web design port
		// elizabeth".
		$w = DFSEO_AI_Lang::words( $kw );
		foreach ( array( 1, 2 ) as $len ) {
			$end = array_slice( $w, -$len );
			if ( count( $w ) > $len && ! array_intersect_key( array_flip( $end ), $own ) && $said( implode( ' ', $end ) ) ) {
				return true;
			}
		}
		// A rest of the title made only of names, one of them a place here.
		$names = array();
		foreach ( preg_split( '/[^\p{L}]+/u', $tail, -1, PREG_SPLIT_NO_EMPTY ) as $t ) {
			$low = strtolower( (string) $t );
			if ( in_array( $low, array( 'and', 'or', 'the', 'of' ), true ) ) {
				continue;
			}
			if ( isset( $own[ $low ] ) || ! DFSEO_AI_Lang::is_name( (string) $t, $text ) ) {
				return false;
			}
			$names[] = (string) $t;
		}
		foreach ( $names as $t ) {
			if ( $said( $t ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Does a text name a place by its own name ("South Africa", not "SA")
	 * (2.17.4)?
	 *
	 * @since 2.17.4
	 * @param string $text  Text.
	 * @param string $where City or country.
	 * @return bool
	 */
	private static function names_place( string $text, string $where ): bool {
		return '' !== $where && (bool) preg_match( '/(?<![\p{L}\p{N}])' . str_replace( ' ', '\s+', preg_quote( $where, '/' ) ) . '(?![\p{L}\p{N}])/iu', $text );
	}

	/**
	 * A title split into the name it leads with and the rest, separator and
	 * all: "Plumber – 24/7 Call-Outs" is "Plumber" and " – 24/7 Call-Outs"
	 * (2.17.4).
	 *
	 * @since 2.17.4
	 * @param string $name The page's own title.
	 * @return string[] Lead, then the rest ('' when there is none).
	 */
	private static function title_parts( string $name ): array {
		$name = DFSEO_AI_Lang::normal( $name );
		if ( ! preg_match( '/\s*(?::|\||\(|\[|\?|!|,|\s[\x{2013}\x{2014}-]\s)/u', $name, $m, PREG_OFFSET_CAPTURE ) ) {
			return array( $name, '' );
		}
		return array( trim( substr( $name, 0, $m[0][1] ) ), rtrim( substr( $name, $m[0][1] ) ) );
	}

	/**
	 * Titles that use the room Google gives (2.17.0). "What Is Uptime?" or
	 * "WordPress Backups" fills 25 characters of the 60 that show; the rest
	 * can say what the page gives people, in the page's own terms:
	 *
	 * - a question: "What Is an SSL Certificate? (And Do You Need One?)";
	 * - a subject: "WordPress Backups: What They Include and How Often to Back Up";
	 * - a comparison: "Shared Hosting vs VPS: Which Do You Need?";
	 * - a recipe: "Easy Bobotie Recipe (Ready in About an Hour)";
	 * - your own service: "Website Maintenance Plans from R350 a Month",
	 *   "Divorce Lawyers in Johannesburg – Free First Consultation".
	 *
	 * Every added word comes from a question the page answers, a price or an
	 * offer it states, or a time it gives. Nothing is made up.
	 *
	 * @param WP_Post $post The page.
	 * @param array   $c    Page context.
	 * @param string  $name The page's title.
	 * @return array[] Each: main title, pattern, why, prior.
	 */
	private static function fuller_titles( WP_Post $post, array $c, string $name ): array {
		$style = self::site_style();
		$tc    = (bool) $style['title_case'];
		$out   = array();
		$fits  = static function ( string $main ): bool {
			return DFSEO_AI_Lang::px( $main ) <= DFSEO_AI_Lang::TITLE_PX;
		};
		// A clause in the site's case: "How Often to Back Up" where titles
		// use Title Case, "how often to back up" after a colon where not.
		$cased = static function ( string $clause, bool $first_up = true ) use ( $c, $tc ): string {
			$clause = trim( $clause );
			if ( ! $tc ) {
				return DFSEO_AI_Lang::sentence_case( $clause, $c['context'], $first_up );
			}
			if ( $first_up ) {
				return DFSEO_Brain_Text::title_case_from( $clause, $c['lines'] );
			}
			// Inside a title the small words stay small, first one too ("a Month").
			return (string) substr( DFSEO_Brain_Text::title_case_from( 'x ' . $clause, $c['lines'] ), 2 );
		};
		$name  = trim( $name );
		$text  = (string) implode( ' ', $c['prose'] );

		// Your own service: the price it starts at, or what is free.
		if ( $c['service'] && in_array( $c['kind'], array( 'page', 'article' ), true ) ) {
			$cur = '(?:R|\$|€|£|USD\s?|ZAR\s?)';
			if ( preg_match( '/\b(?:from|start(?:s|ing)?\s+(?:at|from)|only|just)\s+(' . $cur . '\s?\d[\d,. ]*\d|' . $cur . '\s?\d)(?:\s+(?:a|per|\/)\s*(month|year|hour|night|day|week))?\b/iu', $text, $pm ) ) {
				$price = trim( (string) preg_replace( '/\s+/u', '', $pm[1] ) );
				$unit  = isset( $pm[2] ) && '' !== $pm[2] ? ' ' . $cased( 'a ' . strtolower( $pm[2] ), false ) : '';
				/* translators: 1: a service, 2: the price it starts at, 3: " a Month" or nothing. */
				$main = sprintf( __( '%1$s from %2$s%3$s', 'dadsfam-seo' ), $name, $price, $unit );
				if ( $fits( $main ) ) {
					$out[] = array( $main, 'offer', __( 'Says what it costs to start: a price in the title earns clicks from people ready to buy. The page itself gives it.', 'dadsfam-seo' ), 0.1 );
				}
			}
			if ( preg_match( '/\bfree\s+((?:first\s+|initial\s+|no-obligation\s+)?(?:consultation|quote|trial|delivery|shipping|migration|set-?up|assessment|estimate|audit|check-?up))\b/iu', $text, $fm ) ) {
				$main = $name . ' ' . $style['sep'] . ' ' . $cased( 'free ' . strtolower( $fm[1] ) );
				if ( $fits( $main ) ) {
					$out[] = array( $main, 'offer', __( 'Says what people get for free, as the page does: an offer in the title earns the click.', 'dadsfam-seo' ), 0.09 );
				}
			}
			return $out;
		}
		// A recipe: how long it takes, as the page says it.
		if ( 'recipe' === $c['kind'] ) {
			if ( preg_match( '/\b(?:takes|ready in|done in|in just|in under)\s+((?:about|around|just|under|less than)\s+)?(an hour(?: and a half)?|half an hour|\d+\s*(?:minutes|mins|hours?))\b/iu', $text, $tm ) ) {
				$time = trim( $tm[1] . $tm[2] );
				/* translators: 1: a recipe, 2: a time such as "About an Hour". */
				$main = sprintf( __( '%1$s (Ready in %2$s)', 'dadsfam-seo' ), $name, $cased( strtolower( $time ), false ) );
				if ( $fits( $main ) ) {
					$out[] = array( $main, 'recipe_time', __( 'Says how long it takes, as the recipe does: people choose a recipe by the time they have.', 'dadsfam-seo' ), 0.09 );
				}
			}
			return $out;
		}
		$topic = self::topic_np( $c );
		$asked = array();
		foreach ( self::questions( $post, 10 ) as $q ) {
			if ( $q['answered'] ) {
				$asked[] = $q;
			}
		}
		// A comparison: which one people need, when the page says so.
		if ( 'compare' === $c['kind'] ) {
			$which = false;
			foreach ( $asked as $q ) {
				$which = $which || in_array( DFSEO_AI_Lang::aspect( $q['question'] ), array( 'when', 'need', 'choose' ), true );
			}
			/* translators: Said after a comparison in a title: "Shared Hosting vs VPS: Which Do You Need?" */
			$tail = $which ? __( 'Which Do You Need?', 'dadsfam-seo' ) : __( 'What Is the Difference?', 'dadsfam-seo' );
			$main = $name . ': ' . ( $tc ? $tail : DFSEO_AI_Lang::sentence_case( $tail, $c['context'], false ) );
			if ( $fits( $main ) ) {
				$out[] = array( $main, 'compare', $which ? __( 'Asks what people comparing the two want to know, and the page answers it.', 'dadsfam-seo' ) : __( 'Says the page explains the difference, which is what people comparing the two want.', 'dadsfam-seo' ), 0.09 );
			}
			return $out;
		}
		if ( '' === $topic || ! in_array( $c['kind'], array( 'page', 'article', 'question' ), true ) ) {
			return $out;
		}
		// The question in the title, then one more the page answers.
		$is_q  = '?' === substr( $name, -1 );
		$asks  = DFSEO_AI_Lang::aspect( $name );
		$title = DFSEO_AI_Lang::question_key( $name );
		$seen  = array();
		$parts = array();
		usort(
			$asked,
			static function ( $a, $b ) {
				$order = array(
					'search' => 0,
					'page'   => 1,
					'idea'   => 2,
				);
				return array( $order[ $a['from'] ], -$a['impressions'] ) <=> array( $order[ $b['from'] ], -$b['impressions'] );
			}
		);
		foreach ( $asked as $q ) {
			if ( DFSEO_AI_Lang::question_key( $q['question'] ) === $title ) {
				continue; // The title asks it already.
			}
			$cl = self::title_clause( $q['question'], $topic, $is_q, $c );
			if ( ! $cl || isset( $seen[ $cl['aspect'] ] ) || ( 'other' !== $asks && $asks === $cl['aspect'] ) ) {
				continue; // One clause per kind of question, never the title's own.
			}
			$seen[ $cl['aspect'] ] = true;
			$cl['from']            = $q['from'];
			$parts[]               = $cl;
		}
		if ( ! $parts ) {
			return $out;
		}
		if ( $is_q ) {
			foreach ( $parts as $cl ) {
				$main = $name . ' (' . $cased( 'and ' . $cl['text'] . ( $cl['ask'] ? '?' : '' ) ) . ')';
				if ( $fits( $main ) ) {
					$out[] = array( $main, 'question_plus', __( 'The question in the title, and the next one the page answers: one title, two reasons to click.', 'dadsfam-seo' ), 0.1 );
					break;
				}
			}
			return $out;
		}
		// A subject: what the page covers, as the questions it answers. Only
		// when the title names the subject, so "it" and "they" are clear.
		$core = trim( (string) preg_replace( '/\s+(?:explained|guide|basics|101|overview)$/i', '', $name ) );
		foreach ( $c['queries'] as $q ) {
			if ( (int) $q['impressions'] >= 20 && $core !== $name && preg_match( '/\b(?:explained|guide|basics|101|overview)\b/i', (string) $q['query'] ) ) {
				$core = $name; // People search "… explained": the title keeps saying it.
				break;
			}
		}
		if ( preg_match( '/^(?:what|why|how|when|where|who|which)\b/i', $core ) || ! DFSEO_AI_Lang::uses( $core, $topic ) || count( DFSEO_AI_Lang::stems_of( $core ) ) > count( DFSEO_AI_Lang::stems_of( $topic ) ) + 3 ) {
			return $out;
		}
		// The title names it in the plural and the page in the singular
		// ("Off-site Backups" and "an off-site backup"): "Where to Keep It"
		// would not fit the title, so no clause says "it" or "they" (2.17.1).
		if ( DFSEO_AI_Lang::is_plural( $core ) !== DFSEO_AI_Lang::is_plural( $topic ) ) {
			$parts = array_values(
				array_filter(
					$parts,
					static function ( $p ) {
						return ! preg_match( '/\b(?:it|its|they|them|their|one)\b/i', (string) $p['text'] );
					}
				)
			);
			if ( ! $parts ) {
				return $out;
			}
		}
		// A list the page is built around ("The basics that stop most
		// attacks", five of them) is the best summary: "5 Basics That Stop
		// Most Attacks".
		foreach ( (array) $c['sections']['items'] as $sec ) {
			$n = count( (array) $sec['list'] );
			if ( $n >= 3 && $n <= 12 && preg_match( '/^(?:the\s+)?(?:\d+\s+)?((?:[\p{L}\-]+\s+){0,2}?(?:basics|essentials|steps|tips|ways|rules|signs|mistakes|things|reasons|checks|habits|features|benefits|tools|options|ideas|myths)\b.*)$/iu', (string) $sec['heading'], $lm ) && str_word_count( $lm[1] ) <= 7 ) {
				array_unshift(
					$parts,
					array(
						'text'   => $n . ' ' . DFSEO_AI_Lang::sentence_case( rtrim( $lm[1], ' :.' ), $c['context'], false ),
						'ask'    => false,
						'aspect' => 'items',
						'from'   => 'page',
					)
				);
				break;
			}
		}
		$define = array_values(
			array_filter(
				$parts,
				static function ( $p ) {
					return 'define' !== $p['aspect'];
				}
			)
		);
		$parts  = count( $define ) >= 2 || ( $core === $name && preg_match( '/\bexplained$/i', $name ) ) ? $define : $parts; // "What it is" only when little else is answered, never after "Explained".
		if ( ! $parts ) {
			return $out;
		}
		$parts = array_slice( $parts, 0, 3 );
		$tries = array();
		if ( count( $parts ) >= 3 ) {
			$tries[] = $parts;
		}
		if ( count( $parts ) >= 2 ) {
			$tries[] = array( $parts[0], $parts[1] );
			if ( count( $parts ) >= 3 ) {
				$tries[] = array( $parts[0], $parts[2] );
				$tries[] = array( $parts[1], $parts[2] );
			}
		}
		foreach ( $parts as $one_part ) {
			$tries[] = array( $one_part );
		}
		foreach ( $tries as $set ) {
			$said = array();
			foreach ( $set as $cl ) {
				$said[] = $cased( $cl['text'], false ) . ( $cl['ask'] ? '?' : '' );
			}
			$last = array_pop( $said );
			/* translators: "and" between the last two items of a list. */
			$list = $said ? implode( ', ', $said ) . ' ' . __( 'and', 'dadsfam-seo' ) . ' ' . $last : $last;
			$main = $core . ': ' . $list;
			if ( $fits( $main ) && ! self::repeats( $main ) && ( count( $set ) > 1 || DFSEO_AI_Lang::len( $main ) >= 35 ) ) {
				$out[] = array( $main, 'covers', __( 'Says what the page covers, as the questions it answers: people see it has what they came for.', 'dadsfam-seo' ), 0.1 );
				break;
			}
		}
		return $out;
	}

	/**
	 * A question the page answers, as a short clause for its title:
	 * "How much does business email cost?" is "what it costs", "How do you
	 * monitor uptime?" is "how to monitor it", "Do I need an SSL
	 * certificate?" is "do you need one?" (2.17.0).
	 *
	 * @param string $q     The question.
	 * @param string $topic What the title names (it, they and one stand for it).
	 * @param bool   $ask   Whether the title is a question (a clause may then ask too).
	 * @param array  $c     Page context.
	 * @return array|null text (lower case but names), ask, aspect.
	 */
	private static function title_clause( string $q, string $topic, bool $ask, array $c ): ?array {
		$q      = trim( (string) preg_replace( '/[?!.\s]+$/u', '', DFSEO_AI_Lang::normal( $q ) ) );
		$plural = DFSEO_AI_Lang::is_plural( $topic );
		$count  = ! $plural && DFSEO_AI_Lang::with_article( $topic ) !== $topic;
		$it     = $plural ? 'they' : 'it';
		$obj    = $plural ? 'them' : 'it';
		$one    = $plural ? 'them' : ( $count ? 'one' : 'it' );
		$s      = $plural ? '' : 's';
		$tkey   = explode( ' ', DFSEO_AI_Lang::key( $topic ) );
		$same   = static function ( string $x ) use ( $tkey ): bool {
			$k = DFSEO_AI_Lang::key( $x );
			if ( '' === $k ) {
				return false;
			}
			$k = explode( ' ', $k );
			return end( $k ) === end( $tkey ) && ! array_diff( $k, $tkey );
		};
		// The subject said out, without "a" or "the": "off-site backups".
		$bare = static function ( string $x ): string {
			return trim( (string) preg_replace( '/^(?:a|an|the|your)\s+/i', '', trim( $x ) ) );
		};
		// "monitor uptime" is "monitor it" when uptime is the subject.
		$vp         = static function ( string $x ) use ( $topic, $obj, $c ): string {
			$words = DFSEO_AI_Lang::words( $topic );
			$done  = 0;
			if ( $words ) {
				$last = array_pop( $words );
				$re   = '/\b(?:(?:a|an|the|your)\s+)?' . ( $words ? implode( '\s+', array_map( 'preg_quote', $words ) ) . '\s+' : '' ) . preg_quote( (string) DFSEO_AI_Lang::singular( $last ), '/' ) . 's?\b/iu';
				$x    = (string) preg_replace( $re, $obj, $x, 1, $done );
			}
			// A search leaves out "a" and "the": "secure WordPress site" is
			// "secure a WordPress site" in a title.
			return trim( $done ? $x : self::with_object_article( $x, $c ) );
		};
		$verb_first = static function ( string $x ): bool {
			$first               = strtolower( (string) strtok( trim( $x ), ' ' ) );
			list( $base, $form ) = DFSEO_AI_Lang::verb_form( $first );
			return '' !== $base && 'base' === $form;
		};
		$out        = static function ( string $text, string $aspect, bool $is_q = false ): array {
			return array(
				'text'   => trim( (string) preg_replace( '/\s+/u', ' ', $text ) ),
				'ask'    => $is_q,
				'aspect' => $aspect,
			);
		};
		if ( preg_match( '/^(?:do|does)\s+(?:i|you|we)\s+(?:really\s+)?need\s+(.+)$/i', $q, $m ) && $same( $m[1] ) ) {
			return $ask ? $out( 'do you need ' . $one, 'need', true ) : $out( 'whether you need ' . $one, 'need' );
		}
		if ( preg_match( '/^(?:how\s+much\s+(?:does|do|will)|what\s+(?:does|do))\s+(.+?)\s+cost$/i', $q, $m ) && $same( $m[1] ) ) {
			return $out( 'what ' . $it . ' cost' . $s, 'cost' );
		}
		if ( preg_match( '/^why\s+(?:does|do)\s+(.+?)\s+matter$|^why\s+(?:is|are)\s+(.+?)\s+important$/i', $q, $m ) ) {
			$x = '' !== (string) ( $m[2] ?? '' ) ? $m[2] : $m[1];
			if ( $same( $x ) ) {
				return $out( 'why ' . $it . ' matter' . $s, 'why' );
			}
			$x = $bare( $x );
			return $out( 'why ' . $x . ' matter' . ( DFSEO_AI_Lang::is_plural( $x ) ? '' : 's' ), 'why' );
		}
		if ( preg_match( '/^how\s+often\s+should\s+(?:you|i|we)\s+(.+)$/i', $q, $m ) && $verb_first( $m[1] ) ) {
			return $out( 'how often to ' . $vp( $m[1] ), 'often' );
		}
		if ( preg_match( '/^how\s+(?:do|can|should)\s+(?:you|i|we)\s+(.+)$|^how\s+to\s+(.+)$/i', $q, $m ) ) {
			$x = '' !== (string) ( $m[2] ?? '' ) ? $m[2] : $m[1];
			if ( $verb_first( $x ) && str_word_count( $x ) <= 6 ) {
				return $out( 'how to ' . $vp( $x ), 'steps' );
			}
			return null;
		}
		if ( preg_match( '/^what\s+(?:does|do)\s+(.+?)\s+(include|cover)$/i', $q, $m ) ) {
			if ( $same( $m[1] ) ) {
				return $out( 'what ' . $it . ' ' . strtolower( $m[2] ) . $s, 'list' );
			}
			$x = $bare( $m[1] );
			return $out( 'what ' . $x . ' ' . strtolower( $m[2] ) . ( DFSEO_AI_Lang::is_plural( $x ) ? '' : 's' ), 'list' );
		}
		if ( preg_match( '/^where\s+(?:can|should|do)\s+(?:you|i|we)\s+(.+)$/i', $q, $m ) && $verb_first( $m[1] ) ) {
			return $out( 'where to ' . $vp( $m[1] ), 'where' );
		}
		if ( preg_match( '/^who\s+should\s+(.+)$/i', $q, $m ) && $verb_first( $m[1] ) ) {
			return $out( 'who should ' . $vp( $m[1] ), 'who' );
		}
		if ( preg_match( '/^what\s+should\s+you\s+do\s+(when|if)\s+(.+)$/i', $q, $m ) && str_word_count( $m[2] ) <= 5 ) {
			return $out( 'what to do ' . strtolower( $m[1] ) . ' ' . $m[2], 'other' );
		}
		if ( preg_match( '/^what\s+should\s+(?:you|i|we)\s+(.+)$/i', $q, $m ) && $verb_first( $m[1] ) && str_word_count( $m[1] ) <= 6 ) {
			return $out( 'what to ' . $vp( $m[1] ), 'list' );
		}
		if ( preg_match( '/^when\s+do\s+you\s+need\s+(.+)$/i', $q, $m ) ) {
			return $out( 'when you need ' . ( $same( $m[1] ) ? $one : $m[1] ), 'when' );
		}
		if ( preg_match( '/^what\s+(?:is|are)\s+(.+)$/i', $q, $m ) && $same( $m[1] ) ) {
			return $out( 'what ' . $it . ' ' . ( $plural ? 'are' : 'is' ), 'define' );
		}
		if ( $ask && preg_match( '/^can\s+you\s+(.+)$/i', $q, $m ) && $verb_first( $m[1] ) ) {
			return $out( 'can you ' . $vp( $m[1] ), 'yesno', true );
		}
		return null;
	}

	/**
	 * A title too wide for Google, shorter: "The Complete and Ultimate Guide
	 * to Choosing, Buying, Setting Up and Securing Business Email for Small
	 * South African Companies in 2026" becomes "Choosing Business Email for
	 * Small South African Companies" and "Choosing Business Email".
	 *
	 * @param string $name Title.
	 * @return string[]
	 */
	private static function shorter_titles( string $name ): array {
		$t    = trim( $name );
		$core = trim( (string) preg_replace( '/^(?:the\s+|a\s+|an\s+|your\s+)?(?:(?:complete|ultimate|definitive|essential|comprehensive|beginner\'?s?|quick|simple|easy|full|only|best|step[\s-]by[\s-]step)\s+(?:and\s+|&\s+)?)*(?:guide|handbook|introduction|walkthrough|tutorial|overview)\s+(?:to|for|on|of)\s+/iu', '', $t ) );
		// "Choosing, Buying, Setting Up and Securing X": the first, with X.
		$core    = trim( (string) preg_replace( '/^(\p{L}+ing(?:\s+(?:up|out|in|on|off))?)(?:\s*,\s*\p{L}+ing(?:\s+(?:up|out|in|on|off))?)*,?\s+(?:and|&)\s+\p{L}+ing(?:\s+(?:up|out|in|on|off))?\s+/iu', '$1 ', $core ) );
		$no_year = trim( (string) preg_replace( '/\s*(?:\(|\b(?:in|for)\s+)?(?:19|20)\d{2}\)?$/', '', $core ) );
		$no_for  = trim( (string) preg_replace( '/\s+for\s+[^:]+$/iu', '', $no_year ) );
		// Never a cut inside the words after a dash: "Local government
		// contacts — add yours" says less than "Local government contacts"
		// (2.17.4).
		if ( $no_for !== $no_year && preg_match( '/\s[\x{2013}\x{2014}-]\s/u', $no_for ) ) {
			$no_for = '';
		}
		// The name before the colon, on its own ("Sonnet 5.5 for WordPress"),
		// when what follows cannot be cut and still say something (2.17.1).
		$head = preg_match( '/^(.{12,}?)\s*:\s+\S/u', $no_year, $hm ) && str_word_count( $hm[1] ) >= 3 ? trim( $hm[1] ) : '';
		// A short tail after the last comma that only says how ("SA DOMAINZ
		// - Domains and Hosting South Africa, done properly") (2.17.4).
		$no_tail = preg_match( '/^(.{12,}?),\s*(\p{Ll}[^,\d]{1,29})$/u', $no_year, $tm ) && str_word_count( $tm[2] ) <= 3 && ! preg_match( '/\b(?:and|or|not|no|only|except|but)\b/iu', $tm[2] ) && self::says_how( $tm[2] ) ? trim( $tm[1] ) : '';
		$out     = array();
		foreach ( array( $no_year, $no_for, $head, $no_tail ) as $c ) {
			// A subtitle cut to one or two words ("…: What Changes") says less
			// than none at all.
			if ( preg_match( '/:\s*([^:]+)$/u', $c, $sm ) && str_word_count( $sm[1] ) <= 2 ) {
				continue;
			}
			if ( '' !== $c && $c !== $t && str_word_count( $c ) >= 2 && DFSEO_AI_Lang::px( $c ) <= DFSEO_AI_Lang::TITLE_PX ) {
				$out[] = DFSEO_AI_Lang::upper_first( $c );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Does a short tail only say how or when ("done properly", "update today",
	 * "province by province"), not one more thing ("gas fitting", "Green
	 * Point") (2.17.4)?
	 *
	 * @since 2.17.4
	 * @param string $tail Words after the last comma.
	 * @return bool
	 */
	private static function says_how( string $tail ): bool {
		$w = DFSEO_AI_Lang::words( $tail );
		if ( ! $w ) {
			return false;
		}
		$vf = DFSEO_AI_Lang::verb_form( $w[0] );
		return ( '' !== $vf[0] && 'ing' !== $vf[1] ) || DFSEO_AI_Lang::is_adverb( $w[0] ) || ( 3 === count( $w ) && 'by' === $w[1] && $w[0] === $w[2] ) || in_array( $w[0], array( 'today', 'now', 'tonight', 'fast', 'properly' ), true );
	}

	/**
	 * Other pages with the same title as this one.
	 *
	 * @param array $c Page context.
	 * @return int[]
	 */
	private static function same_title_pages( array $c ): array {
		global $wpdb;
		$types = class_exists( 'DFSEO_Brain' ) ? DFSEO_Brain::post_types() : array( 'post', 'page' );
		if ( ! $types || '' === $c['title'] ) {
			return array();
		}
		$in  = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND ID <> %d AND post_status = 'publish' AND post_type IN ($in) LIMIT 5";
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( $sql, array_merge( array( $c['title'], (int) $c['id'] ), $types ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one small read; $in is only %s placeholders, prepared here.
	}

	/**
	 * Titles that tell a page from another one with the same title: the
	 * names only it has ("Online Shops with PayFast and Yoco"), or a name
	 * both use that the title does not say ("WooCommerce Online Shops").
	 *
	 * @param array $c Page context.
	 * @return string[]
	 */
	private static function distinct_titles( array $c ): array {
		$names = array();
		foreach ( array_slice( $c['prose'], 0, 4 ) as $sent ) {
			$words = preg_split( '/\s+/u', trim( (string) $sent ) );
			$run   = array();
			foreach ( (array) $words as $k => $w ) {
				$core = trim( (string) $w, '.,:;!?()"\'' );
				$cap  = $k > 0 && preg_match( '/^\p{Lu}/u', $core ) && ! DFSEO_AI_Lang::is_closed( $core );
				if ( $cap ) {
					$run[] = $core;
				}
				if ( ( ! $cap || preg_match( '/[,.;:!?)]$/', (string) $w ) ) && $run ) {
					$names[ implode( ' ', $run ) ] = true;
					$run                           = array();
				}
			}
			if ( $run ) {
				$names[ implode( ' ', $run ) ] = true;
			}
		}
		$where = self::place_words( $c );
		$title = strtolower( $c['title'] );
		$other = '';
		foreach ( self::same_title_pages( $c ) as $pid ) {
			$p      = get_post( $pid );
			$other .= ' ' . ( $p instanceof WP_Post ? strtolower( DFSEO_Brain_Text::readable( (string) $p->post_content ) ) : '' );
		}
		$only   = array();
		$shared = array();
		foreach ( array_keys( $names ) as $n ) {
			$low = strtolower( (string) $n );
			if ( false !== strpos( $title, $low ) || ! array_diff( DFSEO_AI_Lang::words( $low ), array_keys( $where ) ) ) {
				continue; // In the title already, or only a place.
			}
			if ( false === strpos( $other, $low ) ) {
				$only[] = (string) $n;
			} else {
				$shared[] = (string) $n;
			}
		}
		$out = array();
		if ( $only ) {
			$pick  = array_slice( $only, 0, 2 );
			$out[] = $c['title'] . ' ' . __( 'with', 'dadsfam-seo' ) . ' ' . implode( ' ' . __( 'and', 'dadsfam-seo' ) . ' ', $pick );
		}
		if ( $shared ) {
			$out[] = $shared[0] . ' ' . $c['title'];
		}
		return $out;
	}

	/**
	 * How the title will show, in a few words.
	 *
	 * @param int $px Width in pixels.
	 * @return string
	 */
	private static function pattern_note( int $px ): string {
		/* translators: %d: width in pixels. */
		return sprintf( __( '%d of 580 pixels: shows in full.', 'dadsfam-seo' ), $px );
	}

	/**
	 * Titles other pages go out with.
	 *
	 * @param int $post_id This page.
	 * @return string[]
	 */
	private static function other_titles( int $post_id ): array {
		$all = self::all_titles();
		unset( $all[ $post_id ] );
		return array_values( $all );
	}

	/**
	 * Does a title say the same word twice ("Backups Backups")?
	 *
	 * @param string $title Title.
	 * @return bool
	 */
	public static function repeats( string $title ): bool {
		$seen = array();
		foreach ( DFSEO_AI_Lang::words( $title ) as $w ) {
			if ( DFSEO_Brain_Text::is_stop( $w ) || strlen( $w ) < 4 ) {
				continue;
			}
			$s = DFSEO_AI_Lang::stem( $w );
			if ( isset( $seen[ $s ] ) && $seen[ $s ] + 3 >= count( $seen ) ) {
				return true; // The same word twice in a row or close together.
			}
			$seen[ $s ] = count( $seen );
		}
		return false;
	}

	/**
	 * Does a title start with a phrase?
	 *
	 * @param string $title  Title.
	 * @param string $phrase Phrase.
	 * @return bool
	 */
	public static function starts_with( string $title, string $phrase ): bool {
		return 0 === strpos( DFSEO_Analysis::normalise_text( $title ), DFSEO_Analysis::normalise_text( $phrase ) );
	}

	/**
	 * A title with a phrase taken out (to put it first).
	 *
	 * @param string $title  Title.
	 * @param string $phrase Phrase.
	 * @return string
	 */
	public static function without( string $title, string $phrase ): string {
		$out = (string) preg_replace( '/\s*' . preg_quote( $phrase, '/' ) . '\s*/iu', ' ', $title );
		return trim( (string) preg_replace( '/^[\s:|\-\x{2013}\x{2014}]+|[\s:|\-\x{2013}\x{2014}]+$/u', '', $out ) );
	}

	/**
	 * The search a page is shown for most (not the brand), or ''.
	 *
	 * @param array $c Page context.
	 * @return string
	 */
	private static function top_query( array $c ): string {
		foreach ( $c['queries'] as $q ) {
			if ( count( DFSEO_AI_Lang::words( (string) $q['query'] ) ) >= 2 && 'other' !== $q['intent'] ) {
				return (string) $q['query'];
			}
		}
		return isset( $c['queries'][0] ) ? (string) $c['queries'][0]['query'] : '';
	}

	/**
	 * A country or city mentioned in the searches a page is found by.
	 *
	 * @param array $c Page context.
	 * @return string
	 */
	public static function place_in_queries( array $c ): string {
		$place = $c['place'];
		foreach ( $c['queries'] as $q ) {
			foreach ( array( $place['city'], $place['country'] ) as $where ) {
				if ( '' !== $where && false !== stripos( (string) $q['query'], str_replace( 'the ', '', $where ) ) ) {
					return $where;
				}
			}
		}
		return '';
	}

	/**
	 * Is every meaningful word of a phrase on the page?
	 *
	 * @param string $phrase Phrase.
	 * @param array  $c      Page context.
	 * @return bool
	 */
	public static function on_page( string $phrase, array $c ): bool {
		static $stems = array();
		if ( ! isset( $stems[ $c['id'] ] ) ) {
			$stems[ $c['id'] ] = array_flip( DFSEO_AI_Lang::stems_of( $c['context'] ) );
		}
		foreach ( DFSEO_AI_Lang::stems_of( $phrase ) as $s ) {
			if ( ! isset( $stems[ $c['id'] ][ $s ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Steps a how-to walks through: numbered headings, or items of its first
	 * numbered list.
	 *
	 * @param array $c Page context.
	 * @return int
	 */
	private static function step_count( array $c ): int {
		$n = 0;
		foreach ( (array) $c['sections']['items'] as $s ) {
			if ( preg_match( '/^\s*(?:step\s*)?\d+[.):\s]/i', (string) $s['heading'] ) ) {
				++$n;
			}
		}
		if ( $n >= 3 ) {
			return $n;
		}
		if ( preg_match( '/<ol[^>]*>(.*?)<\/ol>/is', $c['html'], $m ) ) {
			return (int) preg_match_all( '/<li[\s>]/i', $m[1] );
		}
		return 0;
	}

	// ─── Descriptions ───────────────────────────────────────────────────────

	/**
	 * Meta description ideas, best first, each taken from the page's own
	 * sentences (or the summary you wrote) and fitted to what Google shows.
	 *
	 * @param WP_Post     $post    The page.
	 * @param int         $n       How many.
	 * @param string|null $keyword Focus keyword to write for (the page's own when null).
	 * @return array[] Each: text, len, why, score, source.
	 */
	public static function descriptions( WP_Post $post, int $n = 3, ?string $keyword = null ): array {
		$c       = self::page( $post );
		$kw      = null === $keyword ? $c['keyword'] : DFSEO_Analysis::normalise_text( $keyword );
		$excerpt = DFSEO_AI_Lang::normal( (string) $post->post_excerpt );
		$product = 'product' === $c['kind'];
		$cands   = array();
		$add     = static function ( string $text, string $source, int $pos ) use ( &$cands ) {
			// Spaces a page builder left before a full stop or inside
			// brackets are taken out ("skill levels ." → "skill levels.").
			$text = trim( self::tidy_spacing( $text ) );
			$len  = DFSEO_AI_Lang::len( $text );
			// Your own summary may be short ("WordPress 7.1.1 landed on 17
			// September 2026 with 11 security fixes.") (2.17.1).
			if ( $len < ( 0 === strpos( $source, 'excerpt' ) ? 50 : 70 ) || $len > self::DESC_MAX || isset( $cands[ $text ] ) ) {
				return;
			}
			$cands[ $text ] = array( $text, $source, $pos );
		};
		if ( '' !== $excerpt && ! $product ) {
			$add( self::clean_sentence( $excerpt ), 'excerpt', 0 );
			// Its first sentences, as many as fit: "DadsFam Backups is a free
			// WordPress backup plugin built to finish on big sites." without
			// "Here is what the free version does…", which says nothing in a
			// search result (2.17.1).
			// When what is left out limits what is kept ("…Big WooCommerce
			// shops need the PRO version."), it is a cut like any other.
			$lead = '';
			$all  = DFSEO_AI_Lang::sentences( $excerpt, 1 );
			$nall = count( $all );
			foreach ( $all as $ei => $es ) {
				if ( DFSEO_AI_Lang::len( trim( $lead . ' ' . $es ) ) > self::DESC_MAX ) {
					break;
				}
				$lead = trim( $lead . ' ' . $es );
				$rest = implode( ' ', array_slice( $all, $ei + 1 ) );
				$add( self::clean_sentence( $lead ), $ei + 1 >= $nall || ! preg_match( '/' . self::TURNS . '|' . self::REQUIRES . '|' . self::QUALIFIES . '/iu', $rest ) ? 'excerpt' : 'excerpt_cut', 0 );
			}
			// An excerpt too long for Google: the whole of it with the filler
			// taken out (2.17.1).
			if ( DFSEO_AI_Lang::len( $excerpt ) > self::DESC_MAX ) {
				$add( self::clean_sentence( self::tighten( $excerpt ) ), 'excerpt_cut', 0 );
				// Its first sentence alone too long ("DadsFam SMTP replaces
				// WordPress's unreliable mail() with a proper authenticated SMTP
				// connection, so contact form notifications…"): that sentence
				// with its aside, a tail that only adds, or its last list
				// items left out (2.17.1).
				$es1 = (string) ( $all[0] ?? '' );
				if ( DFSEO_AI_Lang::len( $es1 ) > self::DESC_MAX ) {
					$add( self::clean_sentence( self::fit( $es1, self::DESC_MAX ) ), 'excerpt_cut', 0 );
					$add( self::clean_sentence( self::trim_list( $es1, self::DESC_MAX ) ), 'excerpt_cut', 0 );
				}
			}
		}
		// A product's short description and bullet points may be written
		// without full stops; anything else is described by real sentences.
		$source = $product ? DFSEO_AI_Lang::sentences( ( '' !== $excerpt ? $excerpt . "\n" : '' ) . $c['text'], 5 ) : $c['prose'];
		// Which paragraph each sentence is in: two sentences make one
		// description only from the same paragraph (2.17.0). "Put the site in
		// maintenance mode." and "This brings back posts…" are two steps.
		$block_of = array();
		foreach ( (array) preg_split( '/\n\s*\n/u', $c['text'] ) as $bi => $block ) {
			foreach ( DFSEO_AI_Lang::sentences( (string) $block, 4 ) as $bs ) {
				$block_of[ $bs ] = $bi;
			}
		}
		$sents  = array();
		$blocks = array();
		$orig   = array(); // Each sentence as the page has it.
		$named  = array(); // Sentences whose "It" now says what it is.
		// A product's "It's a lightweight insect bite relief gel…" is about the
		// product: it says so by name (2.18.0), "Itchy Goo is a lightweight…".
		$pname = $product ? trim( (string) preg_replace( '/\s*(?:[(\[][^)\]]*[)\]]|[\x{2013}\x{2014}|:-]\s.*)$/u', '', DFSEO_AI_Lang::normal( (string) ( $c['product']['name'] ?? $c['title'] ) ) ) ) : '';
		// Any other page: "It's not in the official repos…" right after a
		// sentence that names what the page is about ("…Microsoft Edge on
		// CachyOS.") says what "it" is, as a suggestion for you to check: a
		// sentence of the page with one word changed (2.18.0).
		$subject = ! $product && $c['english'] ? self::subject_name( $c, $kw ) : '';
		$prev    = '';
		foreach ( $source as $s ) {
			$raw  = $s;
			$last = $prev;
			$prev = $raw;
			// A command or a file name written in small letters on purpose
			// ("makepkg -si fetches…", "wp-config.php holds…", "npm install…")
			// is no way to start a description, and a capital would change it
			// (2.18.0). A brand written in small letters ("adidas has…") or a
			// web address ("takealot.com is…") is fine.
			if ( ! $product && self::starts_with_code( $s ) ) {
				continue;
			}
			$is_named = false;
			// Only where "it" is the product and what follows says what it is
			// ("It's a lightweight insect bite relief gel that…"), never "It is
			// an offence to carry pepper spray…", "It's a good idea to…" or
			// "It's a myth that…". No longer the page's words, so it waits for
			// you.
			if ( '' !== $pname && str_word_count( $pname ) <= 6 && ! self::dummy_it( $s ) && self::says_what_product( $s, $pname ) && preg_match( '/^it(?:\'s|\x{2019}s|\s+is)\s+(an?\s+(?:[\p{L}-]+\s+){0,4}?[\p{L}-]+)(?=\s+(?:that|which|with|for|made|designed|from)\b|\s*[,.;:]|\s*$)/iu', ltrim( $s ), $im ) ) {
				$s        = $pname . ' is ' . substr( ltrim( $s ), strlen( $im[0] ) - strlen( $im[1] ) );
				$is_named = true;
			} elseif ( '' !== $subject && '' !== $last && false !== strpos( $last, $subject ) && ( $block_of[ $raw ] ?? -1 ) === ( $block_of[ $last ] ?? -2 ) ) {
				$said = self::name_it( $s, $subject );
				if ( '' !== $said ) {
					$s        = $said;
					$is_named = true;
				}
			}
			$s = self::clean_sentence( $s );
			if ( '' !== $s && ! self::weak_opening( $s ) && str_word_count( $s ) >= 5 && ( $product || ! self::is_furniture( $raw, $c ) ) ) {
				$sents[]  = $s;
				$blocks[] = $block_of[ $raw ] ?? -1;
				$orig[]   = $is_named ? self::clean_sentence( $raw ) : $s;
				if ( $is_named ) {
					$named[ count( $sents ) - 1 ] = true;
				}
			}
			if ( count( $sents ) >= 14 ) {
				break;
			}
		}
		$count = count( $sents );
		for ( $i = 0; $i < $count; $i++ ) {
			$s = $sents[ $i ];
			$add( $s, isset( $named[ $i ] ) ? 'named' : 'sentence', $i );
			$tight = self::tighten( $s );
			if ( $tight !== $s ) {
				$add( $tight, 'tight', $i );
			}
			if ( DFSEO_AI_Lang::len( $s ) > self::DESC_MAX ) {
				$add( self::fit( $s, self::DESC_MAX ), 'tight', $i );
				$add( self::trim_list( $s, self::DESC_MAX ), 'tight', $i );
			}
			// Never a pair that names its subject twice in a row (2.17.3).
			// The second sentence as the page has it: its "it" has the first
			// to lean on.
			$second = $orig[ $i + 1 ] ?? '';
			if ( $i + 1 < $count && ( $blocks[ $i ] === $blocks[ $i + 1 ] || -1 === $blocks[ $i ] || -1 === $blocks[ $i + 1 ] ) && ! self::names_again( $s, $second ) && ! self::repeats_sentence( $s, $second ) ) {
				$first = $product && ! preg_match( '/[.!?]$/', $s ) ? $s . '.' : $s;
				$pair  = $first . ' ' . $second;
				$snug  = self::tighten( $first ) . ' ' . self::tighten( $second );
				if ( DFSEO_AI_Lang::len( $pair ) <= self::DESC_MAX ) {
					$add( $pair, isset( $named[ $i ] ) ? 'named' : 'pair', $i );
				} elseif ( DFSEO_AI_Lang::len( $snug ) <= self::DESC_MAX ) {
					$add( $snug, 'tight', $i ); // A few filler words out, and the two fit.
				} else {
					// The second sentence cut to its first clause, when that
					// still says something. No longer word for word, so never
					// applied without you (2.17.1).
					$room = self::DESC_MAX - DFSEO_AI_Lang::len( $first ) - 1;
					$next = self::shorten( $second, $room );
					if ( '' !== $next ) {
						$add( $first . ' ' . $next, 'tight', $i );
					}
				}
			}
		}
		// What the page says its subject is, wherever on the page it says it
		// ("DadsFam Splash shows a clean, mobile-first welcome popup…"): the
		// line a search result needs most (2.17.1).
		$np = $c['english'] && ! $product ? self::topic_np( $c ) : '';
		if ( '' !== $np ) {
			$def  = self::best_answer( 'What ' . ( DFSEO_AI_Lang::is_plural( $np ) ? 'are ' : 'is ' ) . $np . '?', $c );
			$lead = $def && 'definition' === $def['from'] ? (string) ( DFSEO_AI_Lang::sentences( (string) $def['text'], 1 )[0] ?? '' ) : '';
			if ( '' !== $lead && ! self::is_furniture( $lead, $c ) ) {
				// Word for word it is the page's definition; cut to fit, it is
				// a sentence with the wordy bits out, offered for you to check.
				$add( $lead, 'definition', 0 );
				$add( self::fit( $lead, self::DESC_MAX ), DFSEO_AI_Lang::len( $lead ) > self::DESC_MAX ? 'tight' : 'definition', 0 );
				$add( self::trim_list( $lead, self::DESC_MAX ), 'tight', 0 );
				$pair = trim( (string) $def['text'] );
				if ( $pair !== $lead ) {
					$add( $pair, 'definition', 0 );
					$add( self::fit( $pair, self::DESC_MAX ), DFSEO_AI_Lang::len( $pair ) > self::DESC_MAX ? 'tight' : 'definition', 0 );
				}
			}
		}
		// A product: what it is, then the facts that sell it. Never its
		// price: a description is not updated when the price or a sale
		// changes, and Google shows the live price from the product's
		// schema anyway (2.17.1).
		if ( $product && ! empty( $c['product']['name'] ) ) {
			$p     = $c['product'];
			$facts = array();
			$lines = DFSEO_AI_Lang::sentences( (string) $c['text'], 2 );
			// An offer for a while ("Free delivery this weekend only", "… in
			// November") or a limit ("No free returns on opened items") is no
			// fact that sells it (2.17.1).
			$months = 'january|february|march|april|may|june|july|august|september|october|november|december';
			$days   = 'monday|tuesday|wednesday|thursday|friday|saturday|sunday';
			$passes = '/\b(?:not|never|cannot|unavailable|excluded|excludes|excluding|except|exceptions?|today|tonight|tomorrow|weekends?|limited|soon|special|offers?|promo|promotions?|deals?|sale|holidays?|festive|christmas|easter|' . $months . '|' . $days . ')\b|n\'t\b|\bno\s+(?:free|returns?|refunds?|delivery|shipping|exchanges?|warranty|guarantee)\b|\b(?:this|next)\s+(?:week|month|season|year)\b|\bcoming\s+back\b/iu';
			foreach ( $c['facts'] as $f ) {
				if ( ! preg_match( '/delivery|warranty|guarantee|shipping|returns|24\/7/i', $f ) || preg_match( '/\d[\d\s,.]*\s*(?:%|off\b)|\bsale\b|\buntil\b|\bends?\b/i', $f ) ) {
					continue;
				}
				// "Free delivery on orders over R500 in Cape Town only" is never
				// just "Free delivery" (2.17.1): the whole sentence, when short,
				// or nothing.
				$whole = '';
				foreach ( $lines as $ln ) {
					if ( false !== stripos( $ln, $f ) ) {
						$whole = rtrim( trim( $ln ), '.!' );
						break;
					}
				}
				if ( '' !== $whole && DFSEO_Analysis::normalise_text( $whole ) !== DFSEO_Analysis::normalise_text( $f ) ) {
					if ( DFSEO_AI_Lang::len( $whole ) > 70 || preg_match( '/[,;]/', $whole ) ) {
						continue;
					}
					$f = $whole;
				}
				if ( preg_match( $passes, $f ) || '' !== self::goes_stale( $f ) ) {
					continue;
				}
				$facts[] = rtrim( trim( $f ), '.!' );
			}
			// What it is, said without a price or an offer that ends ("…now
			// only R3,999 instead of R4,299 while stock lasts.") (2.17.1), nor
			// as a question. A lead whose "It" was swapped for the product's
			// name is no longer the page's words, so the whole waits for you
			// (2.18.0).
			$lead       = '';
			$lead_named = false;
			$leads      = '' !== $p['short'] ? array( array( self::first_sentence( $p['short'] ), false ) ) : array();
			foreach ( $sents as $si => $ss ) {
				$leads[] = array( $ss, isset( $named[ $si ] ) );
			}
			foreach ( $leads as $lc ) {
				if ( '' !== trim( $lc[0] ) && '' === self::goes_stale( $lc[0] ) && ! preg_match( '/\?["\x{201D}\')\]]*\s*$/u', $lc[0] ) ) {
					$lead       = $lc[0];
					$lead_named = $lc[1];
					break;
				}
			}
			if ( '' !== $lead ) {
				foreach ( array( 2, 1 ) as $k ) {
					if ( count( $facts ) >= $k ) {
						$items = array_slice( $facts, 0, $k );
						foreach ( $items as $fi => $item ) {
							// The first fact starts with a capital, the rest go on in small letters.
							$items[ $fi ] = 0 === $fi ? DFSEO_AI_Lang::upper_first( $item ) : DFSEO_AI_Lang::list_item( $item, $c['text'] );
						}
						$add( rtrim( $lead, '.!' ) . '. ' . implode( ', ', $items ) . '.', $lead_named ? 'named' : 'product', 0 );
					}
				}
			}
		}
		$taken = self::taken_descriptions( (int) $post->ID );
		// The page's title said again ("Governments Are Escaping Vendor
		// Lock-In. Your WordPress Site Has the Same Problem.") is no
		// description, nor is a line written like a heading (2.17.1).
		$title_key = DFSEO_AI_Lang::key( $c['title'] );
		// The versions a release page is about: "WordPress 7.1.1" is not
		// described by its note about 7.1.2.
		preg_match_all( '/\b\d+\.\d+(?:\.\d+)*\b/', $c['title'], $tv );
		$versions = array_flip( $tv[0] );
		$topic_st = array_flip( DFSEO_AI_Lang::stems_of( $c['title'] . ' ' . $kw ) );
		// A page that defines its topic ("what is …", "… explained") is best
		// described by its definition.
		$defines = 'question' === $c['kind'] || preg_match( '/\bexplained\b|^what\s/i', $c['title'] ) || preg_match( '/^what\s/', self::top_query( $c ) );
		$asks    = 'question' === $c['kind'];
		$topic   = array_flip( DFSEO_AI_Lang::stems_of( $c['title'] . ' ' . $kw ) );
		$out     = array();
		foreach ( $cands as $cand ) {
			list( $text, $source, $pos ) = $cand;
			if ( isset( $taken[ DFSEO_Analysis::normalise_text( $text ) ] ) ) {
				continue; // Another page already uses it word for word.
			}
			if ( DFSEO_AI_Lang::key( $text ) === $title_key || ( $c['english'] && self::title_cased( $text ) ) ) {
				continue;
			}
			// A product's description never names a price or an offer that
			// ends: Google shows the live price from the product itself
			// (2.17.1).
			if ( $product && '' !== self::goes_stale( $text ) ) {
				continue;
			}
			// Nothing that cannot stand alone in a search result (2.18.0):
			// sample text, a content note, the writer talking, a client's
			// praise, a sentence that needs the one before it, one said twice,
			// or words a page builder split.
			if ( '' !== self::description_flaw( $text ) ) {
				continue;
			}
			$parts  = DFSEO_AI_Lang::sentences( $text, 1 );
			$first  = (string) ( $parts[0] ?? $text );
			$second = (string) ( $parts[1] ?? '' );
			// Versions the page is not about, and none it is about.
			$off_version = false;
			if ( $versions && preg_match( '/\b\d+\.\d+(?:\.\d+)*\b/', $text, $cv ) ) {
				$off_version = ! isset( $versions[ $cv[0] ] ); // The first version it names is the one it is about.
			}
			// "A human never sees it", "the layer that closes that gap": leans
			// on something said before it.
			$leans = self::points_back( $first ) || self::leans_back( $first, $topic_st );
			$score = DFSEO_AI_Learn::description_score( $text, $kw )
				- 0.03 * $pos
				+ ( 0 === $pos ? 0.08 : 0.0 )
				+ ( 'excerpt' === $source ? 0.15 : ( 'excerpt_cut' === $source ? 0.12 : 0.0 ) )
				+ ( 'product' === $source ? 0.08 : 0.0 )
				+ ( preg_match( '/[.!?]["\')\]]*$/u', $text ) ? 0.05 : -0.2 )
				// Starts by pointing back at something the reader has not seen.
				// "There is no waiting period…" says what is so; it points nowhere
				// (2.17.4).
				- ( preg_match( '/^(together|they|it|its|this|these|those|that|both|then|also|but|and|so|however|instead|here|there(?!\s+(?:is|are|was|were|has|have|had|will|would|can|could|may|might|must|should)\b)|such|which|he|she|his|her)\b/i', $text ) || preg_match( '/^(?:\S+\s+){1,2}(?:one|it|them)\b[,.]/i', $text ) ? 0.3 : 0.0 )
				// Starts with half a sentence (fine for a product, not a page).
				- ( ! $product && str_word_count( $first ) <= 10 && ! DFSEO_AI_Lang::has_verb( $first ) ? 0.25 : 0.0 )
				// An instruction tacked on ("… Log in to your hosting control
				// panel."): it reads like the first step, not a summary.
				- ( ! $product && '' !== $second && DFSEO_AI_Lang::is_imperative( $second ) ? 0.15 : 0.0 )
				// A sentence that only announces what comes next ("A complete
				// backup has two parts.", "Here is how:") says nothing in a
				// search result, where what comes next is not shown (2.17.0).
				- ( self::announces( '' !== $second ? $second : $first ) || ( '' !== $second && self::announces( $first ) ) ? 0.35 : 0.0 )
				// A step ("Put the site in maintenance mode…") is no summary;
				// "Contact us for help with…" on the contact page is.
				- ( ! $product && '' === $c['site'] && DFSEO_AI_Lang::is_imperative( $first ) ? 0.2 : 0.0 )
				// The page's own definition of its subject.
				+ ( 'definition' === $source ? 0.1 : 0.0 )
				// Counts things it does not name ("one of the two", "both of them").
				- ( preg_match( '/\b(?:one|both|either|neither|each|none)\s+of\s+(?:the\s+)?(?:two|three|them|these|those)\b/i', $text ) ? 0.2 : 0.0 )
				// "With a recent backup that is a five-minute job": "that"
				// stands for something said before it.
				- ( preg_match( '/^(?:with|without|after|before|for)\b[^,]*\b(?:that|this)\s+(?:is|was|becomes|turns into|takes)\b/i', $first ) ? 0.3 : 0.0 )
				// Leans on what came before it, or is about another version.
				- ( $leans ? 0.3 : 0.0 )
				// "I build websites…", "Let me be straight with you": the
				// writer talking, not what the page is (2.17.1).
				- ( preg_match( "/^(?:i|i'm|i've|i'd|i'll|me|my|let me)\\b/i", $first ) ? 0.15 : 0.0 )
				- ( $off_version ? 0.45 : 0.0 )
				// The page's own definition of its topic, for a "what is" page.
				+ ( $defines && self::defines_topic( $text, $topic ) ? 0.12 : 0.0 )
				// A page that asks a question in its title answers it first.
				+ ( $asks && 0 === $pos ? 0.06 : 0.0 );
			$out[] = array(
				'text'   => $text,
				'len'    => DFSEO_AI_Lang::len( $text ),
				'why'    => self::description_why( $text, $source, $kw ),
				'score'  => round( $score, 3 ),
				'source' => $source,
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);
		// Only ideas close to the best: a weak third choice is no choice.
		$best = $out ? (float) $out[0]['score'] : 0.0;
		$out  = array_values(
			array_filter(
				$out,
				static function ( $d ) use ( $best ) {
					return (float) $d['score'] >= $best - 0.3;
				}
			)
		);
		return array_slice( $out, 0, max( 1, $n ) );
	}

	/**
	 * What in a text goes out of date by itself: an amount of money ("R3,999",
	 * "$20", "350 rand") or an offer that ends ("while stock lasts", "this
	 * weekend only", "sale ends Sunday", "20% off"). A description is not
	 * updated when a price or an offer changes, and Google keeps showing it
	 * (2.17.1).
	 *
	 * @param string $text Text.
	 * @return string The words that go out of date, or '' for none.
	 */
	public static function goes_stale( string $text ): string {
		$months = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sept?(?:ember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
		$days   = 'monday|tuesday|wednesday|thursday|friday|saturday|sunday';
		// A South African road ("the R44 from Stellenbosch", "the R62 wine
		// route") is no amount of Rand.
		$text  = (string) preg_replace( '/\bR\d{2,3}(?=\s+(?:(?:\p{L}+\s+){0,2}(?:road|route|highway|freeway|motorway)\b|(?:between|from|towards?|through|past|via|turn-?off|off-ramp|exit|interchange|north|south|east|west)\b))|(?<=\bthe\s)R\d{2,3}(?=\s+to\s+\p{Lu})/u', 'road', $text );
		$tests = array(
			'/(?<![\p{L}\d])(?:R|ZAR|N\$|US\$|A\$|NZ\$|C\$|\$|\x{20AC}|\x{00A3}|\x{00A5}|\x{20B9}|\x{20A6}|KSh)\s?\d(?:[\d,.\s]*\d)?/u',
			'/\b\d(?:[\d,.\s]*\d)?\s?(?:rand|dollars?|euros?|usd|eur|gbp|zar)\b/iu',
			'/\bwhile\s+stocks?\s+lasts?\b|\blimited[\s-]+(?:time|period|offer|stock)\b|\bfor\s+a\s+limited\b|\b(?:today|tonight|this\s+(?:week|weekend|month))\s+only\b|\bonly\s+(?:today|tonight|this\s+(?:week|weekend|month))\b|\bblack\s+friday\b|\bcyber\s+monday\b|\bboxing\s+day\b|\b\d+\s?%\s?off\b(?!-)|\bon\s+sale\b|\bsale\s+(?:price|ends?)\b|\bhalf[\s-]price\b|\b(?:coupon|promo|voucher|discount)\s+code\b|\b(?:offer|special|promotion|promo|deal|discount)s?\s+(?:ends?|ending|expires?|valid)\b|\bvalid\s+(?:until|till|through)\b/iu',
			'/\b(?:until|till|ends?|ending|expires?)\s+(?:on\s+)?(?:(?:the\s+)?end\s+of\b|midnight\b|today\b|tonight\b|tomorrow\b|(?:this|next)\s+(?:week|weekend|month)\b|(?:' . $days . ')\b|(?:' . $months . ')\b|\d{1,2}(?:st|nd|rd|th)?\s+(?:of\s+)?(?:' . $months . ')\b|\d{1,2}\/\d{1,2}\b)/iu',
		);
		foreach ( $tests as $re ) {
			if ( preg_match( $re, $text, $m ) ) {
				return trim( $m[0] );
			}
		}
		return '';
	}

	/**
	 * Does a sentence only announce what comes after it: "A complete backup
	 * has two parts.", "There are three ways to do it.", "Here is how:"?
	 *
	 * @param string $s Sentence.
	 * @return bool
	 */
	private static function announces( string $s ): bool {
		$s = trim( $s );
		return '' !== $s && (
			':' === substr( $s, -1 )
			|| (bool) preg_match( '/^(?:here(?:\s+is|\'s)\s+(?:how|what|why)|this\s+is\s+how|follow\s+these\s+steps|read\s+on|find\s+out\s+(?:how|what|why))\b/i', $s )
			|| ( str_word_count( $s ) <= 9 && (bool) preg_match( '/\b(?:has|have|is|are|comes\s+in|come\s+in|takes|take|needs|need|includes?|there\s+are)\s+(?:(?:just|only)\s+)?(?:two|three|four|five|six|seven|eight|nine|ten|several|a\s+few|\d+)\s+(?:main\s+|simple\s+|easy\s+|key\s+)?[\p{L}-]+\.?$/iu', $s ) )
		);
	}

	/**
	 * Does a text open by defining the page's topic ("SPF, DKIM and DMARC are
	 * three DNS records…", "Uptime is the share of time…")?
	 *
	 * @param string $text  Text.
	 * @param array  $topic Stems of the page's topic (stem => index).
	 * @return bool
	 */
	private static function defines_topic( string $text, array $topic ): bool {
		if ( ! preg_match( '/^(?:an?\s+|the\s+)?([\p{L}][\p{L}\s,&\'-]{1,45}?)\s+(?:is|are|means|refers to)\s+(\S+)/iu', $text, $m ) || str_word_count( $m[1] ) > 6 || in_array( strtolower( (string) $m[2] ), DFSEO_AI_Lang::NOT_WHAT, true ) ) {
			return false;
		}
		foreach ( DFSEO_AI_Lang::stems_of( $m[1] ) as $st ) {
			if ( isset( $topic[ $st ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The name of what a page is about, as the page writes it, when it is a
	 * name: "Microsoft Edge" for "How to install Microsoft Edge on CachyOS"
	 * (keyword "install microsoft edge"), "DadsFam Backups". '' when the page
	 * is about something that is no name ("web hosting") or about several
	 * things (2.18.0).
	 *
	 * @since 2.18.0
	 * @param array  $c  Page context.
	 * @param string $kw Focus keyword, normalised.
	 * @return string
	 */
	private static function subject_name( array $c, string $kw ): string {
		$cands = array();
		$np    = self::topic_np( $c );
		if ( '' !== $np ) {
			$cands[] = $np;
		}
		// What a task is done to: "install microsoft edge" is about
		// "microsoft edge".
		$w = DFSEO_AI_Lang::words( $kw );
		if ( count( $w ) >= 2 && self::is_task( $w ) ) {
			$rest = array_slice( $w, 1 );
			while ( $rest && in_array( $rest[0], array( 'a', 'an', 'the', 'your', 'my', 'our' ), true ) ) {
				array_shift( $rest );
			}
			if ( $rest ) {
				$cands[] = implode( ' ', $rest );
			}
		}
		foreach ( $cands as $p ) {
			$surf = self::surface( (string) $p, (string) $c['text'] );
			// Written as a name, every word with a capital ("it" says it is
			// one thing: "Microsoft Teams" is one).
			if ( '' !== $surf && preg_match( '/^\p{Lu}[\p{L}\p{N}\x{2019}\'.-]*(?:\s+\p{Lu}[\p{L}\p{N}\x{2019}\'.-]*){0,3}$/u', $surf ) ) {
				return $surf;
			}
		}
		return '';
	}

	/**
	 * A sentence that starts with "It" ("It's not in the official repos, so
	 * it comes from the AUR…") with what "it" is ("Microsoft Edge is not in
	 * the official repos…"), or '' when "it" does not stand for a thing
	 * there ("It is easy to…", "It's been a while…", "It's worth…") (2.18.0).
	 *
	 * @since 2.18.0
	 * @param string $s       Sentence.
	 * @param string $subject What the page is about, as a name.
	 * @return string
	 */
	public static function name_it( string $s, string $subject ): string {
		$s = ltrim( $s );
		// The "it" of "It is easy to install WordPress…", "It's worth knowing
		// that…", "It's a shame the AUR package lags…", "It's time…": it
		// stands for nothing said before.
		if ( ! preg_match( '/^it\b/iu', $s ) || self::dummy_it( $s ) || preg_match( '/^it(?:\'s|\x{2019}s|\s+(?:is|was))\s+(?:a|an|the)\s+(?:\p{L}+\s+){0,2}(?:shame|pity|fact|idea|must|mistake|crime|offence|offense|requirement)\b/iu', $s ) ) {
			return '';
		}
		if ( preg_match( '/^it(?:\'s|\x{2019}s)\s+(been|got|gotten)\b/iu', $s, $m ) ) {
			return $subject . ' has ' . substr( $s, strlen( $m[0] ) - strlen( $m[1] ) );
		}
		if ( preg_match( '/^it(?:\'s|\x{2019}s)\s+/iu', $s, $m ) ) {
			return $subject . ' is ' . substr( $s, strlen( $m[0] ) );
		}
		if ( preg_match( '/^it\s+(?=(?:is|isn\'t|was|wasn\'t|has|hasn\'t|does|doesn\'t|can|can\'t|cannot|will|won\'t|would|comes|works|runs|needs|lets|gives|keeps|takes|uses|helps|makes|offers|includes|supports|installs|updates|shows|sits|lives|costs|holds|fits)\b)/iu', $s, $m ) ) {
			return $subject . ' ' . substr( $s, strlen( $m[0] ) );
		}
		return '';
	}

	/**
	 * Why this description, in a sentence.
	 *
	 * @param string $text   Description.
	 * @param string $source Where it came from.
	 * @param string $kw     Focus keyword.
	 * @return string
	 */
	private static function description_why( string $text, string $source, string $kw ): string {
		$len   = DFSEO_AI_Lang::len( $text );
		$parts = array(
			'excerpt'     => __( 'The summary you wrote for this page.', 'dadsfam-seo' ),
			'excerpt_cut' => __( 'The summary you wrote for this page, cut to the length Google shows.', 'dadsfam-seo' ),
			'sentence'    => __( 'A sentence from your page, word for word.', 'dadsfam-seo' ),
			'pair'        => __( 'Two sentences from your page.', 'dadsfam-seo' ),
			'tight'       => __( 'A sentence from your page with the wordy bits taken out.', 'dadsfam-seo' ),
			'product'     => __( 'What the product is, and the facts that sell it.', 'dadsfam-seo' ),
			'definition'  => __( 'Where your page says what it is about, word for word.', 'dadsfam-seo' ),
			'named'       => __( 'A sentence from your page that starts with "It", with "It" swapped for what it is about, so it makes sense on its own in Google: check it reads right.', 'dadsfam-seo' ),
		);
		$why   = $parts[ $source ] ?? $parts['sentence'];
		/* translators: %d: characters. */
		$why .= ' ' . sprintf( __( '%d characters, so Google shows it in full.', 'dadsfam-seo' ), $len );
		if ( '' !== $kw && false !== strpos( DFSEO_Analysis::normalise_text( $text ), $kw ) ) {
			$why .= ' ' . __( 'It includes the focus keyword, which Google shows in bold.', 'dadsfam-seo' );
		}
		return $why;
	}

	/**
	 * A sentence cleaned for a description: example addresses and links
	 * out, "In this article, we …" turned into what it says.
	 *
	 * @param string $s Sentence.
	 * @return string
	 */
	public static function clean_sentence( string $s ): string {
		$s = (string) preg_replace( '/\s*\(?\b[\w.+-]+@(?:example|domain|yourdomain|email|test)\.[a-z.]+\)?/i', '', $s );
		$s = (string) preg_replace( '#\s*\(?https?://\S+\)?#i', '', $s );
		$s = (string) preg_replace( '/^in this (?:article|post|guide|tutorial|page|video),?\s+(?:you\'ll|you will)\s+learn\s+/i', 'Learn ', $s );
		$s = (string) preg_replace( '/^in this (?:article|post|guide|tutorial|page|video),?\s+/i', '', $s );
		$s = trim( (string) preg_replace( '/\s+/u', ' ', $s ) );
		return DFSEO_AI_Lang::upper_first( $s );
	}

	/**
	 * Is a sentence a list item written out: a short label with no verb,
	 * a dash, and what it is ("DadsFam SMTP — makes your site email
	 * arrive", "A full spam log — every block with its reason")?
	 *
	 * @param string $s Sentence.
	 * @return bool
	 */
	public static function is_label_item( string $s ): bool {
		if ( ! preg_match( '/^(.{2,80}?)\s+[\x{2013}\x{2014}-]\s+(.+)$/u', trim( $s ), $m ) ) {
			return false;
		}
		$label = trim( (string) preg_replace( '/^(?:a|an|the)\s+/i', '', $m[1] ) );
		return str_word_count( $m[1] ) <= 7 && ( ! DFSEO_AI_Lang::has_verb( $m[1] ) || DFSEO_AI_Lang::is_thing( $label ) ) && ! preg_match( '/[\x{2013}\x{2014}]/u', $m[2] );
	}

	/**
	 * Does a sentence lean on something said before it: a pronoun before
	 * anything the page is about has been named ("A human never sees it"),
	 * or "that gap", "this problem" for a gap or problem it never named?
	 *
	 * @param string $s     Sentence.
	 * @param array  $topic Stems of what the page is about (stem => any).
	 * @return bool
	 */
	public static function leans_back( string $s, array $topic ): bool {
		if ( preg_match( '/\b(?:that|this|these|those)\s+(gap|gaps|problem|problems|issue|issues|point|points|part|parts|step|steps|one|ones|way|ways|thing|things|question|reason|difference|change|changes|feature|features|bit|trap|mess|fact|idea|approach|setup|case|risk|cost|layer|job|list|rule|kind|sort|type|time|moment|stage|situation)\b/i', $s, $dm ) && substr_count( strtolower( $s ), strtolower( $dm[1] ) ) < 2 ) {
			return true;
		}
		// Something done to "it" or "them" before anything else is named
		// ("Government ZA put it out again…", "SAPS shared them on Monday"):
		// what it is was said before the sentence (2.17.4). Not "keep it
		// simple" or "makes it easy to…".
		$w = DFSEO_AI_Lang::words( $s );
		foreach ( array_slice( $w, 1, 4, true ) as $i => $word ) {
			if ( 'it' !== $word && 'them' !== $word ) {
				continue;
			}
			$prev = (string) $w[ $i - 1 ];
			$next = (string) ( $w[ $i + 1 ] ?? '' );
			$base = DFSEO_AI_Lang::verb_form( $prev )[0];
			if ( '' !== $base && ! in_array( $base, array( 'be', 'have', 'do' ), true ) && ! DFSEO_AI_Lang::is_closed( $prev ) && ! in_array( $next, array( 'to', 'that', 'as' ), true ) && ! DFSEO_AI_Lang::is_describing( $next ) ) {
				return true;
			}
			break;
		}
		if ( ! preg_match_all( '/\b(?:it|its|they|them|their|he|she|him|her)\b/i', $s, $pm, PREG_OFFSET_CAPTURE ) ) {
			return false;
		}
		// "It is easy to…", "makes it simple to…": that "it" stands for what
		// comes after it, not for something said before (2.17.4).
		$at = -1;
		foreach ( $pm[0] as $hit ) {
			if ( 'it' === strtolower( $hit[0] ) && preg_match( '/^it(?:\'s|\x{2019}s|\s+(?:is|was|isn\'t|wasn\'t|will\s+be|can\s+be|may\s+be|becomes))?\s+(\p{L}+)\s+(?:to|that|for)\b/iu', (string) substr( $s, (int) $hit[1] ), $am ) && DFSEO_AI_Lang::is_describing( $am[1] ) ) {
				continue;
			}
			$at = (int) $hit[1];
			break;
		}
		if ( $at < 0 ) {
			return false;
		}
		$before = substr( $s, 0, $at );
		return ! array_intersect_key( array_flip( DFSEO_AI_Lang::stems_of( $before ) ), $topic ) && ! preg_match( '/\p{Lu}\p{L}*\s/u', ltrim( (string) preg_replace( '/^\S+/u', '', $before ) ) );
	}

	/**
	 * Is a line written like a title ("Your WordPress Site Has the Same
	 * Problem."): most of its longer words start with a capital.
	 *
	 * @param string $s Text.
	 * @return bool
	 */
	private static function title_cased( string $s ): bool {
		if ( ! preg_match_all( '/(?<![\p{L}\p{N}\'\x{2019}-])\p{L}[\p{L}\'\x{2019}-]{3,}/u', $s, $m ) || count( $m[0] ) < 4 ) {
			return false;
		}
		$caps = 0;
		foreach ( $m[0] as $w ) {
			$caps += preg_match( '/^\p{Lu}/u', $w ) ? 1 : 0;
		}
		return $caps / count( $m[0] ) >= 0.7;
	}

	/**
	 * Does a sentence open the way no description should ("Click here",
	 * "Welcome to our website", "Posted on …")?
	 *
	 * @param string $s Sentence.
	 * @return bool
	 */
	private static function weak_opening( string $s ): bool {
		return (bool) preg_match( '/^(click|tap|welcome to|posted (on|in|by)|written by|last updated|share this|read more|see also|this (page|post|article)|here (is|are) (a|the|some)|hi\b|hello\b|hey\b|note:|disclaimer|copyright|(?![\x{2019}\x{2018}\'"(\[])\W)/iu', $s );
	}

	/**
	 * Why a text cannot stand alone as a page's description, or '' when it
	 * can (2.18.0). The same test decides what the Brain offers and what its
	 * self-review takes back from what it wrote before:
	 *
	 *  - placeholder: sample or test text ("It's different from a blog post
	 *    because it will stay in one place…", "Lorem ipsum…", "This short
	 *    story is only being used to test…");
	 *  - note: a content or trigger warning ("Content note: …");
	 *  - meta: the writer talking about the post, not what it is ("Updating
	 *    this because…", "Excited to share…", "Quick one for anyone…", "I told
	 *    Claude to…", "Our support team will check in here…");
	 *  - testimonial: a client's words ("I can sure say she knows what she is
	 *    doing", "highly recommend");
	 *  - dangling: it starts with a word that needs the sentence before it
	 *    ("They were then transferred…", "It is also the project behind…",
	 *    "That is local knowledge…", "This adds the parts…");
	 *  - repeat: its second sentence says the first again;
	 *  - broken: words a page builder's markup split ("for a ll a ges").
	 *
	 * @since 2.18.0
	 * @param string $text Description.
	 * @return string Reason, or ''.
	 */
	public static function description_flaw( string $text ): string {
		$text = trim( DFSEO_AI_Lang::normal( wp_strip_all_tags( $text ) ) );
		if ( '' === $text ) {
			return '';
		}
		$parts = DFSEO_AI_Lang::sentences( $text, 1 );
		$first = trim( (string) ( $parts[0] ?? $text ) );
		// Sample text (sure), or a line that says it is a test or a stand-in
		// (likely: "This text will be replaced later.") (2.18.0).
		$kind = DFSEO_Brain::placeholder_kind( $text, false );
		if ( 'sample' === $kind ) {
			return 'placeholder';
		}
		if ( 'test' === $kind || DFSEO_Brain::is_test_line( $first ) ) {
			return 'test_text';
		}
		if ( self::is_content_note( $text ) ) {
			return 'note';
		}
		if ( self::opens_with_meta( $first ) ) {
			return 'meta';
		}
		foreach ( $parts ? $parts : array( $text ) as $s ) {
			if ( self::is_testimonial( (string) $s ) ) {
				return 'testimonial';
			}
		}
		if ( self::dangles( $first ) ) {
			return 'dangling';
		}
		if ( count( $parts ) > 1 && self::repeats_sentence( (string) $parts[0], (string) $parts[1] ) ) {
			return 'repeat';
		}
		// Words split by a page builder: sure where two are ("for a ll a
		// ges"), likely where one is (2.18.0).
		$split = self::broken_count( $text );
		if ( $split ) {
			return $split > 1 ? 'broken' : 'split';
		}
		return '';
	}

	/**
	 * Does a text open with a content note or a trigger warning (2.18.0):
	 * "Content warning: suicide.", "TW: death, grief", "CW - violence",
	 * "Content note: this story mentions self-harm."? Only a note that says
	 * what it warns of: topics, "this … mentions …", or a few words. Never
	 * a headline or an article about them ("Trigger warnings: UCT lecturers
	 * split over new guidelines…", "Content notes: a practical guide for
	 * teachers", "Trigger warnings: do they help students?"), a model name
	 * ("TW-200 tactical torch"), a name after a dash ("TW - The Workshop")
	 * or a playful "Spoiler alert:".
	 *
	 * @since 2.18.0
	 * @param string $text Text.
	 * @return bool
	 */
	public static function is_content_note( string $text ): bool {
		if ( ! preg_match( '/^\W*(?:(?:content|trigger)\s+(note|warning)s?\s*[:\x{2013}\x{2014}-]|(?:cw|tw)\s*(?::|[\x{2013}\x{2014}-]\s+(?=(?-i:\p{Ll}))))\s*/iu', $text, $m ) ) {
			return false;
		}
		// "Content notes:" is also how study notes start ("Content notes:
		// Accounting. Download the Grade 10 summary…"): only a warning is one
		// by its few words alone (2.18.0).
		$warns = 'note' !== strtolower( (string) ( $m[1] ?? '' ) );
		// The note: up to the end of its sentence.
		if ( ! preg_match( '/^([^.!?]{0,300})([.!?]?)/u', (string) substr( $text, strlen( $m[0] ) ), $c ) || '?' === $c[2] ) {
			return false;
		}
		$clause = strtolower( trim( (string) $c[1] ) );
		$w      = preg_split( '/[^\p{L}\p{N}\'-]+/u', $clause, -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $w || in_array( $w[0], array( 'how', 'what', 'why', 'do', 'does', 'are', 'is', 'can', 'should', 'when', 'where', 'who', 'which' ), true ) ) {
			return false;
		}
		// A note that says what it warns of: this story mentions it, the
		// following article contains it.
		if ( preg_match( '/^(?:this|the)\s+(?:\p{L}+\s+)?(?:post|story|episode|article|video|chapter|book|page|thread|piece|film|show|podcast|series|content|section|blog|interview|report|text|reading|lesson|talk|clip|photo|photos|image|images|footage)\s+(?:mentions|contains|discusses|includes|deals\s+with|references|describes|depicts|covers|talks\s+about|touches\s+on|explores|features|refers\s+to|shows|portrays|involves|has\s+scenes\s+of)\b/u', $clause ) ) {
			return true;
		}
		// Study notes name what they cover, war and drugs too ("Content notes:
		// drugs and alcohol, Life Orientation Grade 9"): only a warning names
		// what it warns of (2.18.0).
		if ( ! $warns && preg_match( '/\b(?:grade|graad|term|kwartaal|paper|papers|exam|exams|revision|summary|summaries|worksheet|worksheets|download|pdf|syllabus|caps|nsc|matric|learners?|lessons?|module|subject|subjects|study|studies|textbook|unit\s+\d|chapter\s+\d)\b/iu', $text ) ) {
			return false;
		}
		// What it warns of.
		static $topics = null;
		if ( null === $topics ) {
			$topics = array_flip( explode( ' ', 'graphic disturbing distressing upsetting explicit mature peril spoiler spoilers triggering wound wounds burn burns bloody suicide suicidal self-harm selfharm harm death deaths dying grief bereavement loss violence violent abuse abusive assault rape sexual sex drugs drug alcohol addiction eating disorder disorders anorexia bulimia gore blood injury injuries war guns gun weapons weapon racism racist homophobia transphobia slurs slur language swearing profanity miscarriage pregnancy infertility cancer illness disease mental depression anxiety trauma ptsd murder kidnapping torture cruelty domestic bullying harassment hate crime terrorism bombing shooting accident accidents crash fire flood flashing needles medical surgery spiders snakes vomit vomiting nudity smoking gambling poverty homelessness xenophobia gbv femicide slavery panic phobia police brutality discrimination' ) );
		}
		foreach ( array_slice( $w, 0, 6 ) as $x ) {
			if ( isset( $topics[ $x ] ) ) {
				return true;
			}
		}
		// A few words of its own ("Mild peril."), never a headline, an
		// article ("a practical guide…") or words about notes themselves; nor
		// a subject's name with its grade ("Content notes: Grade 11 Life
		// Sciences." are study notes) (2.18.0).
		$caps = (int) preg_match_all( '/(?<![\p{L}\p{N}])(?-i:\p{Lu})\p{Ll}{2,}/u', trim( (string) $c[1] ) );
		return $warns && count( $w ) <= 4 && ! preg_match( '/\d/', $clause ) && $caps < 2 && ! in_array( $w[0], array( 'a', 'an', 'the' ), true ) && ! array_intersect( $w, array( 'guide', 'guides', 'guidelines', 'examples', 'example', 'tips', 'templates', 'template', 'policy', 'policies', 'debate', 'research', 'study', 'studies', 'explained', 'history', 'help', 'work', 'matter', 'why', 'how', 'grade', 'graad', 'term', 'kwartaal', 'paper', 'papers', 'notes', 'summary', 'summaries' ) );
	}

	/**
	 * Does a sentence open with the writer talking about the post rather
	 * than saying what it is (2.18.0)? Forum posts and updates start that way:
	 * "Updating this because two things have changed…", "Excited to share our
	 * domains and hosting side of the family…", "Quick one for anyone wanting
	 * Microsoft Edge…", "A short simple and direct guide at…", "⚠️ Update, 24
	 * September:", "Listeners, share your favourite shows…", "I gave Claude a
	 * blank cheque…", "Our support team will check in here…". Never a page
	 * saying what it offers: "Our team will check your gate motor…", "Quick
	 * one-pot curry…", "A quick guide on…", "Updating this plugin…", "Edit,
	 * crop and share photos…", "Not sure if your battery is dying?".
	 *
	 * @since 2.18.0
	 * @param string $s Sentence.
	 * @return bool
	 */
	public static function opens_with_meta( string $s ): bool {
		$months = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
		return (bool) preg_match(
			'/^\W*(?:'
			. '(?:updating|bumping|reposting|re-?sharing|posting|sharing)\s+(?:this|it)(?=\s*(?:[.,:;!?\x{2013}\x{2014}]|$)|\s+(?:because|as|since|again|here|for\s+(?:anyone|those|you|everyone|all|the\s+next))\b)|(?:posting|sharing)\s+(?:here|again)\b'
			. '|(?:update|edit|edited|eta)(?:\s+\d+)?\s*(?:[:(\x{2013}\x{2014}]|-\s|,\s*(?:\d|on\b|today\b|yesterday\b|(?:' . $months . ')\b))|edit\s+to\s+add\b'
			. '|(?:(?:we(?:\'re|\x{2019}re|\s+are)|i(?:\'m|\x{2019}m|\s+am)|so)\s+)?(?:super\s+|very\s+|really\s+)?(?:excited|happy|thrilled|pleased|proud|glad|delighted|stoked)\s+to\s+(?:finally\s+)?(?:share|announce|introduce|present|welcome|say|report|let\s+you\s+know|be\s+(?:sharing|announcing)|bring\s+you|show\s+(?:off|you))\b'
			. '|(?:just\s+)?(?:a\s+)?quick\s+(?:one|note|reminder|update|heads[\s-]?up|tip|post|word|question|psa)(?![\w-])(?=\s*(?:[:,.!\x{2013}\x{2014}]|$)|\s+(?:for|on|about|from|to|that|here|re)\b)'
			. '|(?:just\s+)?(?:a\s+)?(?:short|brief|small)\s+(?:note|reminder|update|heads[\s-]?up|post)(?![\w-])(?=\s*(?:[:,.!\x{2013}\x{2014}]|$)|\s+(?:for|on|about|from|to|that|here|re)\b)'
			. '|(?:just\s+)?a\s+heads[\s-]?up\b'
			. '|a\s+(?:short|quick|brief)(?:,?\s+(?:simple|easy|direct|and|step[\s-]by[\s-]step))*\s+(?:guide|tutorial|walkthrough|how-?to)\s+at\b'
			. '|(?:quick\s+)?reminder\s+(?:of|that|to|about|for)\b'
			. '|(?:(?:i|we)\s+)?just\s+(?:wanted|thought)\s+(?:to|i\'d|we\'d)\b|(?:i|we)\s+(?:wanted|thought)\s+(?:to|i\'d|we\'d)\s+(?:share|post|let|say|give|put|write|mention|update|show)\b'
			. '|(?:hey|hi|hello|howzit|greetings|good\s+(?:morning|day|afternoon|evening))(?:\s+(?:all|everyone|everybody|guys|folks|there|team|friends|fam|dads|parents))?\s*[,!]'
			. '|(?:morning|evening|afternoon)\s+(?:all|everyone|everybody|guys|folks|team|friends|fam|dads)\s*[,!]|(?:hey|hi|hello|good\s+morning)\s+(?:all|everyone|everybody|guys|folks|there)\b'
			. '|as\s+(?:promised|requested)\b|by\s+popular\s+(?:request|demand)\b|as\s+mentioned\s+(?:before|earlier|last)'
			. '|(?:psa|fyi|icymi|tl;?dr|p\.?s\.?)\s*[:,!\x{2013}\x{2014}-]'
			. '|(?:we(?:\'re|\x{2019}re|\s+are)|i(?:\'m|\x{2019}m|\s+am))\s+(?:putting|posting|sharing|writing|pinning|starting|opening)\s+(?:(?:this|a|an)\s+(?:new\s+)?(?:thread|topic|post)\b|(?:this|it)(?=\s*(?:[.,:;!?\x{2013}\x{2014}]|$)|\s+(?:here|because|so|for\s+(?:anyone|those|you|everyone|all))\b))'
			. '|(?:our|the)\s+(?:support\s+|admin\s+|moderation\s+)?team\s+will\s+(?:check\s+in|pop\s+in|keep\s+an\s+eye)\b|(?:our|the)\s+(?:\p{L}+\s+)?team\s+will\s+(?:reply|respond|answer|post|update|share|comment|check|look|follow\s+up|get\s+back|keep\s+you\s+posted|let\s+you\s+know)\b[^.!?]{0,40}\b(?:here(?!\s+(?:in|at|on|for)\b)|in\s+this\s+(?:thread|topic))\b'
			. '|(?:i|we)\s+(?:told|asked|gave|let|had|got)\s+(?:claude|chatgpt|gemini|copilot|grok|deepseek|the\s+ai|an\s+ai|ai)\b'
			. '|in\s+this\s+(?:thread|topic|update)\b'
			. '|(?:following\s+(?:up\s+on|on\s+from)|further\s+to)\s+(?:my|our|the\s+last|last)\b'
			. '|(?:sorry\s+if|apologies\s+(?:if|for)|ran\s+into\s+this|long\s+time\s+(?:lurker|reader)|not\s+sure\s+if\s+this\s+is\s+the\s+right\s+(?:place|forum|board|section|thread|spot))\b'
			. '|(?:listeners|readers|parents|dads|moms|mums|members|everyone|folks|guys|friends|fam|team|all)\s*,\s+(?:share|post|tell|let\s+us|feel\s+free|please|join|check|read|remember)\b'
			. ')/iu',
			$s
		);
	}

	/**
	 * Is a sentence a client's words about the business (2.18.0): "Hope you
	 * will find joy with Wacky Tones Music Studios.", "I can sure say she
	 * knows what she is doing…", "Highly recommend!", "I would recommend
	 * Wacky Tones to any parent", "My son loves his lessons.", "Thanks Debra
	 * for…". On the page it is praise; as the page's description it is
	 * someone else talking. Never the business's own advice: "Booking is
	 * highly recommended.", "We recommend them for babies from six months",
	 * "We cannot recommend this gel for children under two", "We hope you
	 * enjoy browsing".
	 *
	 * @since 2.18.0
	 * @param string $s Sentence.
	 * @return bool
	 */
	public static function is_testimonial( string $s ): bool {
		// A sentence's length at most: a page of "5 stars 5 stars…" is slow
		// to read without PCRE's JIT (2.18.0).
		$s = trim( strlen( $s ) > 2000 && function_exists( 'mb_substr' ) ? mb_substr( $s, 0, 2000 ) : $s );
		// Most sentences have none of the words praise needs: a quick look
		// first, the full test only then (it runs on every sentence of every
		// page the Brain reads).
		$cue = (bool) preg_match( '/\b(?:my|our)\s+(?:sons?|daughters?|kids?|child|children|boys?|girls?|husband|wife|family|mom|mum|dad|little)\b/i', $s );
		foreach ( array( 'recommend', 'know what', 'knows what', 'thank', "\u{2605}", 'star', '10/10', ' say', 'hope you', 'best ', 'amazing', 'excellent', 'outstanding', 'fantastic', 'brilliant', '"', "\u{201C}" ) as $c ) {
			if ( $cue || false !== stripos( $s, $c ) ) {
				$cue = true;
				break;
			}
		}
		if ( ! $cue ) {
			return false;
		}
		$boost = '(?:highly|strongly|definitely|totally|really|thoroughly|wholeheartedly)';
		return (bool) preg_match(
			'/\b(?:i|we)\s+(?:would\s+)?(?:' . $boost . '\s+)?recommend\s+(?:her|him|them|this\s+(?:teacher|tutor|studio|shop|store|company|service|place|team|business|school|coach))(?=\s*(?:[!.,]|$)|\s+(?:to\s+(?:any|every|all|other)|enough|highly|100))'
			. '|\b(?:(?:i|we)\s+(?:would\s+(?:' . $boost . '\s+)?|' . $boost . '\s+)|' . $boost . '\s+)recommend\s+(?-i:\p{Lu})[\p{L}\'\x{2019}-]*(?:\s+(?-i:\p{Lu})[\p{L}\'\x{2019}-]*){0,3}(?=[^.!?]{0,40}(?:\bto\s+(?:anyone|everyone|any|all|every|other)\b|!))'
			. '|^\W*(?:(?:i|we)\s+)?(?:would\s+)?(?:highly|strongly|definitely)\s+recommend(?:ed)?\b(?=[^.?]*(?:!|\bto\s+(?:anyone|everyone|any|all|every|other)\b)|\W*$)'
			. '|(?<!\bis\s)(?<!\bare\s)(?<!\bbe\s)(?<!\bwas\s)(?<!\bis\salso\s)\b(?:highly|strongly)\s+recommended?\s*[!.]*\s*$'
			. '|\bcan(?:\'|\x{2019})?(?:no)?t\s+recommend\s+(?:(?:her|him|them|it|this\s+\p{L}+|(?-i:\p{Lu})\p{L}+)\s+)?(?:highly\s+)?enough\b'
			. '|\bknows?\s+what\s+(?:s?he|they)\s+(?:is|are|was|were|\'s|\'re)\s+doing\b'
			. '|\b(?:my|our)\s+(?:son|sons|daughter|daughters|kids?|child|children|boy|boys|girl|girls|husband|wife|family|mom|mum|dad|little\s+one)\s+(?:loves?|loved|enjoys?|enjoyed|adores?|adored|learned|learnt|has\s+(?:learned|learnt|grown|improved)|can\'t\s+wait)\b'
			. '|\b(?:thank\s+you|thanks)\s+(?:so\s+much|for\s+(?:everything|your\s+(?:help|patience|kindness|service|hard\s+work)|the\s+(?:amazing|great|wonderful|lovely)))\b|^\W*(?:thank\s+you|thanks)\s+(?!gifts?\b|cards?\b|notes?\b|giving\b)(?-i:\p{Lu})\p{L}+\b'
			. '|\x{2605}{3,}|\b(?:five|5)[\s-]stars?\b(?=[^.]{0,200}!)|\b10\/10\b'
			. '|\bi\s+can\s+(?:sure(?:ly)?|honestly|truly|definitely|certainly)\s+say\b'
			. '|^\W*hope\s+you\s+(?:will\s+)?(?:find|enjoy|love)\b'
			. '|\bbest\s+(?:teacher|tutor|coach|service|experience|decision|money|purchase|shop|store|instructor)\b[^.!?]{0,30}\bever\b'
			. '|^\W*(?:absolutely\s+)?(?:amazing|excellent|outstanding|fantastic|brilliant)\s+(?:service|experience|job|work)\b[^.?]*!\W*$'
			. '|^["\x{201C}][^\x{201D}"]{20,}["\x{201D}]\W*$/iu',
			$s
		);
	}

	/**
	 * Does a sentence start with a word that needs the sentence before it
	 * (2.18.0): "They were then transferred to…", "It is also the project
	 * behind…", "That is local knowledge…", "This adds the parts specific to
	 * a child…", "However, …", "Also, …", "Both are…", "The latter…". Not
	 * "There is no waiting period…", "It is easy to…", "It's a good idea
	 * to…", "These tablets dissolve…", "This step-by-step guide…", "This is
	 * Cape Town's oldest bookshop", "His & Hers Gift Set", "That's Amore",
	 * "However you take your coffee", "Instead of…" or "Those who…".
	 *
	 * @since 2.18.0
	 * @param string $s Sentence.
	 * @return bool
	 */
	public static function dangles( string $s ): bool {
		$s = trim( $s );
		// Never a name or a saying: His and Hers gift sets, the saying that
		// starts with They say, or a film called They Might Be Giants.
		if ( preg_match( '/^(?:they(?!\s+say\b)|them|their|theirs|he|him|his|she|her|hers|its)\b(?!\s*[\x{2013}\x{2014}:-])(?!\s+(?-i:\p{Lu}))/iu', $s ) && ! preg_match( '/^(?:his|hers?|their|theirs)\s*(?:&|&amp;|and)\s+(?:hers|his|theirs)\b/iu', $s ) ) {
			return true;
		}
		// "It" standing for something named before, not the "it" of "It is
		// easy to…" or "It takes about 15 minutes to…".
		if ( preg_match( '/^it(?:\'s|\x{2019}s|\s+(?:is|was|has|had|will|would|can|could|does|did|also|then|still|only|just|really|may|might|must|should|comes|works|helps|makes|uses|runs|lets|keeps|takes|gives|means|needs|offers|includes|holds|fits|measures))\b/iu', $s ) && ! self::dummy_it( $s ) ) {
			return true;
		}
		// "This is a free backup plugin…" and "This is Cape Town's oldest
		// bookshop" point at the page itself, and read well in a search
		// result; "That is local knowledge…", "This adds the parts…" and
		// "These are…" point back. "That's Amore" is a name.
		if ( ! preg_match( '/^this\s+is\s+(?:(?:a|an|our|the\s+(?:only|best|first|official|complete|free|easiest|simplest|fastest|home|place|go-to|largest|biggest|oldest|original|ultimate|leading|number\s+one))\b|(?-i:\p{Lu})|\d)/iu', $s )
			&& ! preg_match( '/^that(?:\'s|\x{2019}s)\s+(?-i:\p{Lu})/iu', $s )
			&& preg_match( '/^(?:that|this|these|those)(?:\'s|\x{2019}s)\b|^(?:that|this|these|those)\s+(?:is|was|are|were|has|had|have|will|would|can|could|should|does|did|do|means|meant|makes|made|adds|added|shows|showed|gives|gave|includes|included|explains|covers|lets|helps|keeps|leaves|says|said|also|then|way|one|ones|bit|point|step|alone|too|again|happened|happens|changed|changes|matters)(?![\w-])/iu', $s ) ) {
			return true;
		}
		if ( preg_match( '/^(?:also|additionally|furthermore|moreover|besides|plus|similarly|likewise|lastly|finally|first(?:ly)?|secondly|next|still|in\s+addition|for\s+(?:example|instance|this\s+reason))\s*,|^also\s+(?!known\b)\p{L}|^then\s+(?:you|we|they|i|it)\b|^(?:both|neither|either)\s+(?:of\s+(?:them|these|those|us)|are|is|have|has|were|come|comes|offer|offers|contain|contains|work|works|need|needs|use|uses|can|will|do|does)\b|^(?:the\s+)?(?:latter|former)(?=\s*(?:,|(?:is|was|are|were|has|had|can|will|would|offers?|works?)\b))|^together\s+(?:they|we|these|those)\b/iu', $s ) ) {
			return true;
		}
		return (bool) preg_match( '/^(?:however|but|yet|so|thus|hence|therefore|consequently|then|instead|otherwise|meanwhile|again|anyway|and|or|nor|as\s+a\s+result|as\s+such|that\'s\s+why|this\s+is\s+why|which\s+is\s+why|after\s+that|before\s+that|on\s+the\s+other\s+hand|even\s+so|that\s+said)\b(?!\s+(?:many|much|few|far|long|often|soon|that|well|called|you|maak|kry|werk|lyk|doen|gaan|het|of|and\s+now|&\s+now)\b)(?!-)/iu', $s );
	}

	/**
	 * Does "It's a …" go on to say what the product is (2.18.0)? Only when
	 * the words before "that", "with", "for"… share one with the product's
	 * name: "It's a lightweight insect bite relief gel" for Itchy Goo Insect
	 * Bite Gel, never "It's a myth that pepper spray…", "It's a family
	 * business, run from…" or "It's a question we hear every day".
	 *
	 * @param string $s    Sentence.
	 * @param string $name The product's name.
	 * @return bool
	 */
	private static function says_what_product( string $s, string $name ): bool {
		if ( ! preg_match( '/^\W*it(?:\'s|\x{2019}s|\s+is)\s+an?\s+([^.!?:;(]*)/iu', $s, $m ) ) {
			return false;
		}
		$zone = (string) ( preg_split( '/\s+(?:that|which|who|whom|whose|with|for|made|designed|from|in|on|at|to|by|where|when|while|because|but|so|than|we|you|they|i)\b/iu', $m[1] )[0] ?? '' );
		$have = array_flip( DFSEO_AI_Lang::stems_of( $zone ) );
		foreach ( DFSEO_AI_Lang::stems_of( $name ) as $st ) {
			if ( isset( $have[ $st ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Does a sentence's "It" stand for nothing named before it (2.18.0): "It
	 * is easy to install WordPress on…", "It's a good idea to…", "It is a
	 * criminal offence to…", "It's never too late to…", "It takes about 15
	 * minutes to…", "It's been a while…", "It's worth…", "It's raining"?
	 * Then the sentence stands alone, and "it" is no name to fill in. Not
	 * "It's easy to use and clean", "It's a great way to keep drinks cold"
	 * or "It is designed to…": there "it" is the thing.
	 *
	 * @since 2.18.0
	 * @param string $s Sentence.
	 * @return bool
	 */
	public static function dummy_it( string $s ): bool {
		$s = ltrim( $s );
		if ( ! preg_match( '/^it\b/iu', $s ) ) {
			return false;
		}
		// What the thing is like to use: "It's easy to use and clean", "It
		// is easy to install on any phone".
		if ( preg_match( '/^it(?:\'s|\x{2019}s|\s+(?:is|was))\s+(?:(?:very|really|so|quite|super|extremely)\s+)?(?:easy|simple|quick|hard|difficult|safe|comfortable|light|fun|nice|great|lovely)\s+to\s+\p{L}+(?:\s+(?:up|in|on|off|out|away))?\s*(?:[,.;:!?]|$|\s+(?:and|or|with|in|on|at|for|by|even|thanks|because|as|so|while|but)\b)/iu', $s ) ) {
			return false;
		}
		// Made for something, or ready for it, as in "It is designed to keep
		// drinks cold" or "It's ready to use".
		if ( preg_match( '/^it(?:\'s|\x{2019}s|\s+(?:is|was))\s+(?:(?:specially|specifically|also|now|already|fully)\s+)?(?:designed|made|built|meant|intended|engineered|crafted|created|developed|formulated|tested|certified|rated|approved|known|used|able|(?:ready|available|free|compatible|guaranteed|set|sure|bound|due)\s+(?:to|for)\b)/iu', $s ) ) {
			return false;
		}
		return (bool) preg_match(
			'/^it(?:\'s|\x{2019}s|\s+(?:is|was|will\s+be|can\s+be|may\s+be|becomes))\s+(?:(?:very|really|so|quite|not|never|always|often|usually|also|now|just)\s+)?(?!(?:\p{L}+ed|thought|said|known|seen|found|told|shown|made|given|taken|held|kept|sold|built|meant|bought|brought|sent|left|lost)\b)\p{L}+\s+(?:to|that|for\s+(?:you|anyone|everyone|people|us|kids|children|parents|dads|families)\s+to|when|how|why|whether|if)\b'
			. '|^it(?:\'s|\x{2019}s|\s+(?:is|was|has))\s+(?:not\s+|never\s+)?(?:been\s+(?:a\s+(?:while|long|few|couple)|ages|years|months|weeks|days|too\s+long)|(?:about\s+)?time\b|no\s+(?:secret|wonder|surprise|longer\s+\p{L}+\s+to)|official\b|worth\b|true\s+that|likely|possible|important|essential|christmas|summer|winter|spring|autumn|that\s+time|(?:never|not)\s+too\s+\p{L}+\s+to|raining|sunny|cold|hot|freezing|dark|late|early)'
			. '|^it(?:\'s|\x{2019}s|\s+(?:is|was))\s+(?:not\s+)?(?:a|an|the)\s+(?:\p{L}+\s+){0,2}(?:idea|requirement|offence|offense|must|shame|pity|fact|matter|question|pleasure|privilege|mistake|crime|time|day|week|year|season|good\s+time)\s+(?:to|that|when|if|for)\b'
			. '|^it(?:\'s|\x{2019}s|\s+is)\s+(?:\p{L}+,\s+)+(?:\p{L}+\s+)?(?:and|or)\s+\p{L}+\s+to\b'
			. '|^it\s+(?:takes|took|costs?|pays)\s+(?:\S+\s+){0,4}to\b'
			// A report: it was reported on Monday that, it is believed the fire
			// started, it was decided to (2.18.0). Not "It was reported to the
			// police" or "It is expected to open in May": there "it" is the
			// thing.
			. '|^it\s+(?:is|was|has\s+been|had\s+been|will\s+be)\s+(?:widely\s+|now\s+|also\s+|generally\s+|commonly\s+)?(?:(?:reported|said|announced|claimed|confirmed|alleged|expected|believed|understood|thought|estimated|rumou?red|feared|hoped|predicted|forecast)(?:\s+(?:on|in|by|at|during|over|yesterday|today|earlier|last|this)\b[^.!?,]{0,40}?)?,?\s+(?:that|the|a|an|some|many|most|more|there)\b|(?:recommended|advised|agreed|decided|suggested)\s+(?:that|to)\b)'
			// "It was found on Monday that the dam was at 45%" (2.18.0); not
			// "It was found on the beach", where "it" is the thing.
			. '|^it\s+(?:is|was|has\s+been|had\s+been)\s+(?:(?:later|now|also|since)\s+)?(?:found|discovered|revealed|shown|proven|established|learnt|learned|noted|recorded)\b[^.!?]{0,40}?\bthat\b'
			// A holiday, the weather or the power: "It's Heritage Day on
			// Wednesday, so…", "It's load shedding again tonight" (2.18.0).
			. '|^it(?:\'s|\x{2019}s|\s+(?:is|was|will\s+be))\s+(?:(?:a|the)\s+)?(?:(?-i:\p{Lu})[\p{L}\'\x{2019}]+\s+){1,3}(?:day|eve)\b|^it(?:\'s|\x{2019}s|\s+(?:is|was|will\s+be))\s+(?:black\s+friday|cyber\s+monday|good\s+friday|ramadan|diwali|eid|pesach|hanukkah|valentine\W?s|new\s+year)\b'
			. '|^it(?:\'s|\x{2019}s|\s+(?:is|was|will\s+be))\s+(?:(?:still|also)\s+)?(?:load\s*-?\s*shedding|raining|snowing|pouring|hailing|drizzling|storming|windy|misty|foggy|cloudy|humid)\b'
			// A time, a day or a person: "It's 2026 and…", "It's Friday, so…",
			// "It's me again", "It's not you, it's Microsoft"; and a saying:
			// "It's a myth that…", "It is a well-known fact that…".
			. '|^it(?:\'s|\x{2019}s|\s+(?:is|was))\s+(?:not\s+)?(?:(?:19|20)\d\d\b|\d{1,2}(?:[:h]\d\d)?\s*(?:am|pm)\b|\d{1,2}\s+o\W?clock\b|(?:me|you|us|them|him|her|mine|yours|ours|today|tonight|tomorrow|yesterday|late|early|monday|tuesday|wednesday|thursday|friday|saturday|sunday|weekend|morning|afternoon|evening|night|midnight|noon|summer|winter|spring|autumn|christmas|easter|january|february|march|april|may|june|july|august|september|october|november|december)\b)'
			. '|^it(?:\'s|\x{2019}s|\s+(?:is|was))\s+(?:not\s+)?(?:a|an)\s+(?:(?:common|popular|widespread|old|well-known|known|urban)\s+)?(?:myth|misconception|fact|truth|secret|saying)\s+that\b'
			. '|^it(?:\'s|\x{2019}s|\s+(?:is|was|has|had))\s+(?:been\s+)?(?:almost\s+|nearly\s+|over\s+|more\s+than\s+|just\s+|exactly\s+)?(?:a|an|one|two|three|four|five|six|seven|eight|nine|ten|\d+|many|several|a\s+few|a\s+couple\s+of)\s+(?:\p{L}+\s+)?(?:years?|months?|weeks?|days?|decades?|hours?|minutes?)\s+(?:since|ago|until|till|before|after|of)\b'
			. '|^it\s+(?:will\s+|can\s+|may\s+|might\s+|should\s+)?(?:takes?|took)\s+(?:a\s+(?:few|couple)|about|around|roughly|up\s+to|less\s+than|over|\d+)\b'
			. '|^it\s+(?:seems|appears|turns\s+out|goes\s+without\s+saying|helps\s+to|pays\s+to|makes?\s+(?:sense|no\s+sense|a\s+(?:big\s+)?difference)|(?:does\s*n[o\'\x{2019}]?t|doesn\'t|didn\'t|did\s+not|does)\s+matter|matters\b|(?:has|had)\s+to\s+be\s+(?:said|noted|admitted|asked))\b'
			. '|^it(?:\'s|\x{2019}s|\s+(?:is|was|has))\s+(?:been\s+(?:said|reported|known|suggested|argued|noted|claimed|shown|proven)|what\s+it\s+is|all\s+about|getting\s+\p{L}+\s+to|(?:the\s+|a\s+)?(?:first|second|third|last|only|\d+(?:st|nd|rd|th))\s+time\b|(?:a|an|the)\s+(?:long|short|busy|great|good|bad|rough|tough|hard)\s+(?:night|day|week|year|month|road|journey|ride))/iu',
			$s
		);
	}

	/**
	 * Does a second sentence say the first again (2.18.0)? "A gentle
	 * mineral-based SPF 50+ sunscreen lotion made to protect, nourish & care
	 * for delicate skin. A gentle mineral-based sunscreen lotion made to
	 * protect." A product's short description and its long one often start
	 * the same.
	 *
	 * @since 2.18.0
	 * @param string $a First sentence.
	 * @param string $b Second sentence.
	 * @return bool
	 */
	public static function repeats_sentence( string $a, string $b ): bool {
		$na = DFSEO_Analysis::normalise_text( $a );
		if ( '' !== $na && DFSEO_Analysis::normalise_text( $b ) === $na ) {
			return true; // "Braai tongs. Braai tongs."
		}
		$la = DFSEO_AI_Lang::stems_of( $a );
		$wa = array_flip( $la );
		$lb = DFSEO_AI_Lang::stems_of( $b );
		$wb = array_flip( $lb );
		if ( ! $la || ! $lb ) {
			return false;
		}
		$same = 0;
		foreach ( $lb as $w ) {
			$same += isset( $wa[ $w ] ) ? 1 : 0;
		}
		// The second is mostly the first again.
		if ( count( $lb ) >= 3 && $same >= 0.7 * count( $lb ) ) {
			return true;
		}
		// The first said again with more added: "Gentle sunscreen for babies
		// and toddlers. Gentle sunscreen for babies and toddlers in a 100 ml
		// tube."
		$kept = 0;
		foreach ( $la as $w ) {
			$kept += isset( $wb[ $w ] ) ? 1 : 0;
		}
		if ( count( $la ) >= 3 && $kept >= 0.8 * count( $la ) && array_slice( $la, 0, 2 ) === array_slice( $lb, 0, 2 ) ) {
			return true;
		}
		// A name, then a sentence that starts with it again: "Hinged
		// handcuffs. Hinged handcuffs limit wrist movement…".
		return count( $la ) >= 2 && count( $lb ) > count( $la ) && array_slice( $lb, 0, count( $la ) ) === $la;
	}

	/**
	 * Is a text broken in the way a page builder's markup breaks it (2.18.0):
	 * a word split in two ("for a ll a ges"). Never a short word that is
	 * whole: "a png file", "npm install", "the www address", "a mm or two".
	 * A space before a full stop or comma ("skill levels .") is tidied in
	 * what the Brain writes (tidy_spacing()), and is no reason to take a
	 * description back.
	 *
	 * @since 2.18.0
	 * @param string $text Text.
	 * @return bool
	 */
	public static function broken_text( string $text ): bool {
		return self::broken_count( $text ) > 0;
	}

	/**
	 * How sure it is that a page builder's markup split a word in a text
	 * (2.18.0): 2 sure (a word split before its "ll", "for a ll a ges", or
	 * two words split), 1 likely (one word: "i nt o"), 0 not.
	 *
	 * @since 2.18.0
	 * @param string $text Text.
	 * @return int 0, 1 or 2.
	 */
	public static function broken_count( string $text ): int {
		// One space between words, and a page's length at most: a long run of
		// spaces is too slow to match (2.18.0).
		$text = (string) preg_replace( '/\s+/u', ' ', function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 20000 ) : substr( $text, 0, 20000 ) );
		// "a ll", "wi ll", "Ca ll": a word split before its "ll". Only where
		// the two halves make a word, and never on a page about the command
		// line: "the ll alias", "Do ll and ls show…" (2.18.0).
		static $ll = null;
		if ( null === $ll ) {
			$ll = array_flip( explode( ' ', 'all ball bell bill bull call cell dell dill doll dull fall fell fill full gall gill gull hall hell hill hull ill kill mall mill null pall pill poll pull sell sill tall tell till toll wall well will yell shall small spell still stall skill spill smell shell drill grill chill troll swell dwell quill skull krill frill twill trill knoll scroll stroll thrill shrill' ) );
		}
		if ( preg_match_all( '/(?<![\p{L}\p{N}\'\x{2019}])(\p{L}{1,4})\s+ll(?![\p{L}\p{N}\'\x{2019}])/u', $text, $mm ) && ! preg_match( '/\b(?:ls|alias|bash|zsh|terminal|shell|command|linux|unix|ubuntu|macos)\b|\s-[a-z]{1,4}\b/i', $text ) ) {
			foreach ( $mm[1] as $part ) {
				if ( isset( $ll[ strtolower( (string) $part ) . 'll' ] ) ) {
					return 2;
				}
			}
		}
		// A word, put back together, has a vowel: "a ll a ges" does, music's
		// "f ff fff" does not; and "the n th term" is how maths writes it
		// (2.18.0).
		$n = 0;
		// A double letter on its own is never a word, so after two letters too:
		// "fi tt ed" (2.18.0).
		if ( preg_match_all( '/(?<![\p{L}\p{N}\'\x{2019}])(?:\p{Ll}\s+(?:ll|ss|tt|rr|ff|pp|nn|dd|gg|zz|ck|ng|nt|nd|st|th|ch|sh)|\p{Ll}{2}\s+(?:ss|tt|rr|ff|pp|nn|dd|gg|zz))\s+(?!(?:or|and|of|to|in|on|at|by|per|is|it|the)\b)\p{Ll}{1,4}(?![\p{L}\p{N}])/u', $text, $m ) ) {
			foreach ( $m[0] as $hit ) {
				// A word, a short form and a word, not one word split: "made of
				// ss mesh, with handles in ss tube" (stainless steel) (2.18.0).
				$bits = preg_split( '/\s+/u', trim( (string) $hit ) );
				if ( DFSEO_AI_Lang::is_closed( (string) $bits[0] ) && strlen( (string) end( $bits ) ) >= 3 ) {
					continue;
				}
				if ( preg_match( '/[aeiouy]/u', (string) $hit ) && ! preg_match( '/^[nk]\s+th\b/u', (string) $hit ) && ++$n >= 2 ) {
					break;
				}
			}
		}
		return $n;
	}

	/**
	 * Does a sentence start with a command or a file name, written in small
	 * letters on purpose ("makepkg -si fetches…", "wp-config.php holds…",
	 * "npm install…") (2.18.0)? Not a brand in small letters ("adidas has
	 * launched…") or a web address ("takealot.com is…").
	 *
	 * @since 2.18.0
	 * @param string $s Sentence.
	 * @return bool
	 */
	public static function starts_with_code( string $s ): bool {
		$first = (string) strtok( ltrim( $s ), " \t\n" );
		if ( '' === $first || ! preg_match( '/^\p{Ll}[^\s\p{Lu}]*$/u', $first ) ) {
			return false;
		}
		// A web address is a name: "takealot.com is South Africa's…".
		if ( preg_match( '/^[a-z0-9][a-z0-9-]*(?:\.[a-z0-9-]+)*\.(?:com|net|org|io|co|za|africa|shop|store|app|dev|info|biz|uk|au|de|nl|us)[,:;]?$/', $first ) ) {
			return false;
		}
		$next = (string) strtok( " \t\n" );
		return (bool) preg_match( '/[._\/\\\\=-]|\(\)$/', $first )
			|| 0 === strpos( $next, '-' )
			|| in_array( rtrim( $first, ',:;' ), array( 'npm', 'npx', 'git', 'sudo', 'yay', 'paru', 'pacman', 'apt', 'apt-get', 'dnf', 'yum', 'brew', 'pip', 'pip3', 'composer', 'php', 'wp', 'curl', 'wget', 'cd', 'ls', 'mkdir', 'chmod', 'chown', 'ssh', 'scp', 'rsync', 'tar', 'docker', 'kubectl', 'systemctl', 'makepkg', 'flatpak', 'snap', 'node', 'yarn', 'pnpm', 'python', 'python3', 'cargo', 'go', 'grep', 'sed', 'awk', 'cat', 'echo', 'nano', 'vim' ), true );
	}

	/**
	 * A text with the spaces a page builder's markup leaves taken out: before
	 * a full stop or comma ("skill levels ." → "skill levels."), and inside
	 * brackets ("( www.example.co.za )"). Spaces before "!", "?", ";" and
	 * ":" stay: French writes them (2.18.0).
	 *
	 * @since 2.18.0
	 * @param string $text Text.
	 * @return string
	 */
	public static function tidy_spacing( string $text ): string {
		$text = (string) preg_replace( '/(?<=[\p{L}\p{N}"\x{201D})\]])\s+(?=[.,](?:\s|$))/u', '', $text );
		return (string) preg_replace( array( '/\(\s+(?=\S)/u', '/(?<=\S)\s+\)/u' ), array( '(', ')' ), $text );
	}

	/**
	 * A sentence with the wordy phrases and filler taken out, long ones split.
	 *
	 * @param string $s Sentence.
	 * @return string
	 */
	public static function tighten( string $s ): string {
		return DFSEO_AI_Lang::split_long( DFSEO_AI_Lang::plain_english( $s, true ), 22 );
	}

	/**
	 * A sentence cut to its first clause, ending in a full stop, when that
	 * fits and still says something; '' otherwise.
	 *
	 * @param string $s   Sentence.
	 * @param int    $max Characters.
	 * @return string
	 */
	public static function shorten( string $s, int $max ): string {
		if ( DFSEO_AI_Lang::len( $s ) <= $max ) {
			return $s;
		}
		// Never at a semicolon: what follows one qualifies what came before
		// it ("WordPress itself is secure; most hacks come through weak
		// passwords…").
		$parts = preg_split( '/,\s+|\s+[\x{2013}\x{2014}]\s+/u', $s );
		$first = trim( (string) ( $parts[0] ?? '' ) );
		$rest  = trim( (string) mb_substr( $s, mb_strlen( $first ) ) );
		// The clause a cut ends is the last sentence kept: "…from the server
		// that runs it. If the server dies" ends on "If the server dies",
		// which says nothing on its own.
		$last = (string) preg_replace( '/^.*[.!?]["\')\]]*\s+/su', '', $first );
		// Only where the sentence can really stop (2.17.1): "WordPress 7.1.2
		// was released to fix a critical, unauthenticated flaw" does not end
		// at "critical"; "You can harden the site behind a firewall — and
		// none of it touches the domain" never loses the part that turns it
		// round; and "every plugin except the backup plugins" or "you must
		// bring your ID document" never loses the rest of the list.
		// Nor in the middle of a list: "You can pay by EFT, credit card,
		// PayFast or SnapScan" is not "You can pay by EFT."
		$next  = (string) ( $parts[1] ?? '' );
		$list  = str_word_count( $next ) <= 3 || ( preg_match( '/^(?:and|or)\s/i', $next ) && str_word_count( $next ) <= 5 && ! preg_match( '/^(?:and|or)\s+(?:i|we|you|they|it|he|she|this|that|there|every|each)\b/i', $next ) );
		$opens = self::opens_aside( $last );
		if ( ! $list && ! $opens && str_word_count( $first ) >= 5 && DFSEO_AI_Lang::len( $first ) + 1 <= $max && false === strpos( $first, ';' ) && substr_count( $first, '(' ) === substr_count( $first, ')' ) && DFSEO_AI_Lang::clause_ends( $last, $next ) && ! preg_match( '/' . self::TURNS . '|' . self::REQUIRES . '/iu', $rest ) && ! preg_match( '/' . self::LIMITS . '/iu', $first ) ) {
			return rtrim( $first, '.!?' ) . '.';
		}
		return '';
	}

	/**
	 * Does a clause only lead in to the sentence, before it says anything
	 * (2.17.4)? "From trusted cleaning products to café beverage powders, …,
	 * we deliver quality" is not "From trusted cleaning products to café
	 * beverage powders.", nor is "If you run CachyOS, this is the fix" "If
	 * you run CachyOS.".
	 *
	 * @since 2.17.4
	 * @param string $clause The words before the comma or dash.
	 * @return bool
	 */
	private static function opens_aside( string $clause ): bool {
		return (bool) preg_match( '/^(?:from|with|without|for|in|on|at|by|after|before|during|since|until|till|through|across|among|between|of|to|into|about|over|under|like|unlike|despite|besides|including|beyond|within|along|around|thanks\s+to|due\s+to|apart\s+from|if|when|whenever|because|as|although|though|while|once|unless|whether|where|wherever|whatever|whoever)\b/iu', trim( $clause ) );
	}

	/**
	 * Sentences a page shares with the pages most like it, the names taken
	 * out: a notice every product post carries ("DadsFam Cache is in the
	 * official WordPress plugin directory, so you can install it…"), a
	 * line every service page ends with. They say nothing about this page
	 * in particular, so no description, takeaway or answer is made of them
	 * (2.17.1).
	 *
	 * @param array $c Page context.
	 * @return array<string,bool> Sentence key (furniture_key()) => true.
	 */
	public static function furniture( array $c ): array {
		$pid = (int) $c['id'];
		if ( isset( self::$pages[ $pid ]['furniture'] ) ) {
			return (array) self::$pages[ $pid ]['furniture'];
		}
		$out = array();
		if ( class_exists( 'DFSEO_AI_Mind' ) ) {
			$mine = array();
			foreach ( $c['prose'] as $sent ) {
				$k = self::furniture_key( $sent );
				if ( '' !== $k ) {
					$mine[ $k ] = 0;
				}
			}
			if ( $mine ) {
				foreach ( array_keys( DFSEO_AI_Mind::similar_pages( $pid, 6 ) ) as $other ) {
					$seen = array();
					foreach ( self::plain_sentences( (int) $other ) as $sent ) {
						$k = self::furniture_key( $sent );
						if ( '' !== $k && isset( $mine[ $k ] ) && ! isset( $seen[ $k ] ) ) {
							++$mine[ $k ];
							$seen[ $k ] = true;
						}
					}
				}
				foreach ( $mine as $k => $n ) {
					if ( $n >= 2 ) {
						$out[ $k ] = true;
					}
				}
			}
		}
		if ( isset( self::$pages[ $pid ] ) ) {
			self::$pages[ $pid ]['furniture'] = $out;
		}
		return $out;
	}

	/**
	 * A sentence as furniture is compared: without its names and numbers,
	 * in small letters, '' when too little is left to tell.
	 *
	 * @param string $s Sentence.
	 * @return string
	 */
	public static function furniture_key( string $s ): string {
		$s     = (string) preg_replace( '/(?<![\p{L}\p{N}])\p{Lu}[\p{L}\p{N}\-.\'\x{2019}]*|\p{N}+/u', ' ', $s );
		$words = DFSEO_AI_Lang::words( $s );
		return count( $words ) >= 8 ? md5( implode( ' ', $words ) ) : '';
	}

	/**
	 * Is a sentence of this page furniture (furniture())?
	 *
	 * @param string $s Sentence.
	 * @param array  $c Page context.
	 * @return bool
	 */
	public static function is_furniture( string $s, array $c ): bool {
		static $site = null;
		if ( null === $site ) {
			$site = (array) get_option( 'dfseo_ai_furniture', array() );
		}
		$k = self::furniture_key( $s );
		return '' !== $k && ( isset( $site[ $k ] ) || isset( self::furniture( $c )[ $k ] ) );
	}

	/**
	 * Does a phrase appear on the page outside the sentences many pages
	 * share? True when it is not on the page at all, so other checks decide
	 * (2.17.1).
	 *
	 * @param string $phrase Lower-case phrase.
	 * @param array  $c      Page context.
	 * @return bool
	 */
	private static function outside_furniture( string $phrase, array $c ): bool {
		static $memo = array();
		$pid         = (int) $c['id'];
		if ( ! isset( $memo[ $pid ] ) ) {
			if ( count( $memo ) > 50 ) {
				$memo = array();
			}
			$own = array();
			$all = array();
			foreach ( $c['prose'] as $sent ) {
				$plain = ' ' . DFSEO_Analysis::normalise_text( (string) $sent ) . ' ';
				$all[] = $plain;
				if ( ! self::is_furniture( (string) $sent, $c ) ) {
					$own[] = $plain;
				}
			}
			$memo[ $pid ] = array( implode( '|', $own ), implode( '|', $all ) );
		}
		$needle = ' ' . DFSEO_Analysis::normalise_text( $phrase ) . ' ';
		return false !== strpos( $memo[ $pid ][0], $needle ) || false === strpos( $memo[ $pid ][1], $needle );
	}

	/**
	 * The sentences of another page, read lightly (no full page context).
	 *
	 * @param int $pid Page.
	 * @return string[]
	 */
	private static function plain_sentences( int $pid ): array {
		static $memo = array();
		if ( isset( $memo[ $pid ] ) ) {
			return $memo[ $pid ];
		}
		if ( count( $memo ) > 200 ) {
			$memo = array();
		}
		$post = get_post( $pid );
		$out  = array();
		if ( $post instanceof WP_Post ) {
			$read = class_exists( 'DFSEO_Brain' ) ? DFSEO_Brain::readable_post( $post ) : $post;
			$out  = DFSEO_AI_Lang::sentences( DFSEO_Brain_Text::readable( (string) $read->post_content ), 4 );
		}
		$memo[ $pid ] = array_slice( $out, 0, 300 );
		return $memo[ $pid ];
	}

	/**
	 * A sentence made to fit, saying the same thing: an aside between two
	 * dashes or in brackets taken out ("DadsFam Cache is a free caching
	 * plugin — now on WordPress.org — that saves…"), or a tail that adds
	 * rather than turns ("…your theme's colours, so it looks like part of
	 * the site") left off. '' when it cannot fit without changing what it
	 * says (2.17.1).
	 *
	 * @param string $s   Sentence (or two).
	 * @param int    $max Characters.
	 * @return string
	 */
	public static function fit( string $s, int $max ): string {
		$s = trim( $s );
		if ( DFSEO_AI_Lang::len( $s ) <= $max ) {
			return $s;
		}
		// An aside that limits or turns what the sentence says stays: "—
		// except on the free plan —", "(but not PHP 8.4 yet)", "— for
		// personal sites only —" (2.17.1).
		$limits = '/' . self::TURNS . '|' . self::LIMITS . '|' . self::QUALIFIES . '/iu';
		// Only where the sentence reads on without it: "a free caching plugin
		// — now on WordPress.org — that saves…", never "daily backups — R50
		// a month extra — free SSL" in the middle of a list.
		$reads = '/^\s*(?:that|which|who|whose|where|when|and|so|with|for|to|in|on|at|by|from|into|as|is|are|was|were|has|have|had|can|could|will|would|should|may|might|does|do|did|keeps?|saves?|makes?|gives?|lets?|runs?|works?|stops?|blocks?|sends?|adds?|helps?)\b/iu';
		$aside = (string) preg_replace_callback(
			'/\s[\x{2013}\x{2014}]\s[^\x{2013}\x{2014}.!?]{2,90}?\s[\x{2013}\x{2014}]\s(?=(\S+))/u',
			static function ( $m ) use ( $limits, $reads ) {
				return preg_match( $limits, $m[0] ) || ! preg_match( $reads, (string) $m[1] ) ? $m[0] : ' ';
			},
			$s
		);
		$aside = trim(
			(string) preg_replace_callback(
				'/\s*\([^()]{2,80}\)(?=\s*(\S*))/u',
				static function ( $m ) use ( $limits, $reads ) {
					return preg_match( $limits, $m[0] ) || ( '' !== (string) $m[1] && ! preg_match( '/^[.,;:!?]/u', (string) $m[1] ) && ! preg_match( $reads, (string) $m[1] ) ) ? $m[0] : '';
				},
				$aside
			)
		);
		$tries = array( $aside );
		foreach ( array_unique( array( $aside, $s ) ) as $base ) {
			if ( preg_match( '/^(.+?)(?:\s[\x{2013}\x{2014}]\s|,\s+(?=(?:so|which|because|since|while|meaning|making|so\s+that|and\s+so)\b))(.+)$/u', $base, $m ) ) {
				$head = rtrim( trim( $m[1] ), ' ,;:' );
				// Never a tail that turns the sentence round ("— and none of
				// it touches the domain"): only one that adds to it.
				if ( ! self::turns_head( trim( $m[2] ) ) && str_word_count( $head ) >= 6 && ! ( self::opens_aside( (string) preg_replace( '/^.*[.!?]\s+/u', '', $head ) ) && false === strpos( (string) preg_replace( '/^.*[.!?]\s+/u', '', $head ), ',' ) ) && DFSEO_AI_Lang::clause_ends( (string) preg_replace( '/^.*[.!?]\s+/u', '', $head ) ) ) {
					$tries[] = $head;
				}
			}
		}
		foreach ( $tries as $t ) {
			$t = rtrim( trim( $t ), ' .' ) . '.';
			if ( DFSEO_AI_Lang::len( $t ) <= $max && str_word_count( $t ) >= 8 ) {
				return $t;
			}
		}
		return self::shorten( $s, $max );
	}

	/**
	 * Does a tail turn round or limit what came before it ("— except on the
	 * free plan", "— but not PHP 8.4", "— only for personal sites",
	 * "— without the PRO features")? Judged by how it starts: a tail that
	 * adds something of its own ("— with a whitelist so you can never lock
	 * yourself out", "— without asking a visitor to solve a puzzle") may
	 * go, along with whatever it says inside it (2.17.1).
	 *
	 * @param string $tail The words after the dash or comma.
	 * @return bool
	 */
	private static function turns_head( string $tail ): bool {
		$tail = trim( (string) preg_replace( '/^[\s\x{2013}\x{2014},;:-]+/u', '', $tail ) );
		// A limit anywhere in its first part: "— for personal and non-profit
		// sites only —", "— on sites under 1,000 pages, unless…".
		$part = (string) preg_split( '/\s[\x{2013}\x{2014}]\s|,\s|;\s/u', $tail, 2 )[0];
		if ( preg_match( '/\b(?:only|solely|exclusively|except|excluding|unless|until|limited|restricted|apart\s+from|other\s+than)\b|' . self::QUALIFIES . '/iu', $part ) ) {
			return true;
		}
		$w = array_slice( preg_split( '/\s+/u', strtolower( $tail ) ), 0, 4 );
		foreach ( array_slice( $w, 0, 3 ) as $i => $word ) {
			$word = trim( $word, ",.;:!?\"'()" );
			if ( preg_match( "/n't$/", $word ) || in_array( $word, array( 'but', 'yet', 'however', 'except', 'excluding', 'unless', 'until', 'not', 'never', 'none', 'nothing', 'nobody', 'neither', 'nor', 'only', 'though', 'although', 'no', 'cannot', 'whereas', 'while', 'apart', 'instead', 'just', 'solely', 'limited' ), true ) ) {
				return ! ( 'instead' === $word && 'of' === ( $w[ $i + 1 ] ?? '' ) );
			}
			if ( 'without' === $word ) {
				// "without asking…" says how; "without the PRO features" limits.
				return ! preg_match( '/^\p{L}+ing$/u', (string) ( $w[ $i + 1 ] ?? '' ) );
			}
		}
		return false;
	}

	/**
	 * A sentence that ends in a list, said with fewer of its items until it
	 * fits: "The forum is live — report bugs, ask for features, get help, and
	 * download all nine plugins from one post." is "The forum is live —
	 * report bugs, ask for features and get help." What is left is still
	 * true. '' when the sentence ends in no list, or when leaving an item
	 * out could change what it says: a count ("three fixes", "both"),
	 * "only", "except", "either" or "between", a list that is the subject
	 * ("A, B and C are…"), or a last item that turns it round ("…, and
	 * nothing else") (2.17.1).
	 *
	 * @param string $s   Sentence.
	 * @param int    $max Characters.
	 * @return string
	 */
	public static function trim_list( string $s, int $max ): string {
		$s = trim( $s );
		if ( DFSEO_AI_Lang::len( $s ) <= $max ) {
			return $s;
		}
		if ( ! preg_match( '/^(.+?)([.!])$/su', $s, $m ) || preg_match( '/[.!?;]\s+\p{Lu}/u', $m[1] ) ) {
			return ''; // One sentence, ending in a full stop.
		}
		$parts  = preg_split( '/,\s+/u', $m[1] );
		$last   = (string) array_pop( $parts );
		$oxford = false;
		if ( preg_match( '/^(and|or)\s+(.+)$/iu', $last, $lm ) ) {
			$conj   = strtolower( $lm[1] );
			$drop   = $lm[2];
			$oxford = true;
		} elseif ( count( $parts ) >= 2 && preg_match( '/^(.+?)\s+(and|or)\s+(.+)$/iu', $last, $lm ) ) {
			// "A, B, C and D": at least two commas before the "and", so
			// "…a proper SMTP connection, so contact forms and receipts stop
			// landing in spam" is no list.
			$parts[] = $lm[1];
			$conj    = strtolower( $lm[2] );
			$drop    = $lm[3];
		} else {
			return '';
		}
		if ( count( $parts ) < 2 || preg_match( '/^(?:when|whenever|if|because|since|as|although|though|while|after|before|once|unless|until|whether)\b/i', trim( $parts[0] ) ) ) {
			return '';
		}
		// The items are short phrases, not clauses of their own: none
		// starts with "so", "which" or "then", none has a dash or a colon,
		// and none is a list inside the list ("page, audience and device
		// targeting" is three kinds of targeting, so "page" alone says
		// nothing).
		$single = false;
		foreach ( array_merge( array_slice( $parts, 1 ), array( $drop ) ) as $k => $item ) {
			$kept = $k < count( $parts ) - 1;
			if ( preg_match( '/^(?:so|then|thus|hence|therefore|which|who|whom|whose|where|when|while|because|since|as|that|if|unless|until|though|although|yet|but|plus|also)\b/i', trim( $item ) ) || ( $kept && ( str_word_count( $item ) > 10 || preg_match( '/[:;\x{2013}\x{2014}]|\s-\s|\s(?:and|or|nor|&)\s/u', $item ) ) ) ) {
				return '';
			}
			if ( $kept && 1 === count( DFSEO_AI_Lang::words( $item ) ) ) {
				$single = true;
			}
		}
		if ( $single && count( DFSEO_AI_Lang::words( $drop ) ) >= 2 ) {
			return '';
		}
		// The list is the subject ("A, B and C are supported"), the last item
		// turns it round ("…, and nothing else"), or it is the one the page
		// says matters most ("…, and — the part that actually matters —
		// finishes on big sites").
		if ( preg_match( "/\\b(?:is|are|was|were|has|have|had|will|would|can|could|should|may|might|must|does|did|but|yet|however|except|unless|not|never|nothing|none|nobody|neither|nor|only|though|although|else|matters?|importantly|crucially|critically|above\\s+all|best\\s+of\\s+all|most\\s+of\\s+all|especially|above\\s+everything)\\b|n't\\b|^\\s*[\\x{2013}\\x{2014}]/iu", $drop ) ) {
			return '';
		}
		// Fewer items than it counts or than "only", "except", "you need" or
		// "most … come through" mean: what is left would no longer be true.
		// Nor a list of what is not allowed: "not suitable for A, B or C"
		// without C says C is fine.
		$kept = implode( ', ', $parts );
		if ( preg_match( '/' . self::LIMITS . '|' . self::TURNS . '|' . self::REQUIRES . '|\b(?:avoid|prohibited|banned|forbidden|unsuitable|submit|bring|provide|attach|include\s+(?:your|a|an|the)|covers?\s+(?:only)|warranty|guarantee|refunds?)\b|\b(?:two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|dozen|couple|pair|apart\s+from|other\s+than)\b/iu', $kept ) || preg_match( '/(?<![\d.,])\d+(?![\d.,%])\s+(?:[\p{L}-]+\s+)?[\p{L}-]+s\b/u', $kept ) ) {
			return '';
		}
		for ( $left = count( $parts ); $left >= 2; $left-- ) {
			$keep = (string) array_pop( $parts );
			$out  = implode( ', ', $parts ) . ( $oxford ? ',' : '' ) . ' ' . $conj . ' ' . $keep . $m[2];
			if ( DFSEO_AI_Lang::len( $out ) > $max ) {
				// That item goes too: never one that turns the sentence round.
				if ( preg_match( '/' . self::TURNS . '/iu', $keep ) ) {
					return '';
				}
				continue;
			}
			// Never an item that stops on a small word ("… and the").
			$w = DFSEO_AI_Lang::words( $keep );
			if ( ! $w || preg_match( '/^(?:a|an|the|of|to|for|with|in|on|at|by|from|into|onto|about|as|and|or|but|nor|so|than|that|which|who|your|our|their|its|my|his|her|this|these|those|some|any|no|very|more|most)$/i', (string) end( $w ) ) || str_word_count( $out ) < 8 ) {
				return '';
			}
			return $out;
		}
		return '';
	}

	/**
	 * A list item said briefly inside a sentence, never cut off mid-phrase
	 * (2.17.1): the item's first sentence when it is short enough, else the
	 * words before its dash or colon ("From the AUR — search anydesk-bin…"
	 * is "From the AUR"), else its first clause when that stands on its
	 * own. '' when none of those fits.
	 *
	 * @param string $item Item text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	private static function item_short( string $item, int $max ): string {
		$item  = trim( DFSEO_AI_Lang::normal( $item ) );
		$first = rtrim( trim( (string) preg_split( '/(?<=[.!?;])\s/u', $item )[0] ), '.!;: ' );
		if ( '' === $first ) {
			return '';
		}
		// "Upload your own PDFs — already invoicing through accounting
		// software?": the name before the dash, never the aside (2.17.1).
		$asks = '?' === substr( $first, -1 );
		if ( ! $asks && DFSEO_AI_Lang::len( $first ) <= $max ) {
			return $first;
		}
		if ( preg_match( '/^(.+?)(?:\s[\x{2013}\x{2014}-]\s|:\s)/u', $first, $m ) && str_word_count( $m[1] ) >= 2 && DFSEO_AI_Lang::len( trim( $m[1] ) ) <= $max ) {
			return trim( $m[1] );
		}
		if ( $asks ) {
			return '';
		}
		$cut = self::shorten( $first . '.', $max + 1 );
		return '' !== $cut ? rtrim( $cut, '.' ) : '';
	}

	/**
	 * The first sentence of a text.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function first_sentence( string $text ): string {
		$s = DFSEO_AI_Lang::sentences( $text, 3 );
		return $s ? (string) $s[0] : '';
	}

	/**
	 * Descriptions other pages use (normalised => page).
	 *
	 * @param int $post_id This page.
	 * @return array<string,int>
	 */
	private static function taken_descriptions( int $post_id ): array {
		static $all = null;
		if ( null === $all ) {
			global $wpdb;
			$all  = array();
			$rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_dfseo_meta_desc' AND meta_value <> '' LIMIT 5000" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one read per request.
			foreach ( (array) $rows as $r ) {
				$all[ DFSEO_Analysis::normalise_text( (string) $r->meta_value ) ] = (int) $r->post_id;
			}
		}
		return array_filter(
			$all,
			static function ( $pid ) use ( $post_id ) {
				return $pid !== $post_id;
			}
		);
	}

	// ─── Keywords and questions ─────────────────────────────────────────────

	/**
	 * Focus keyword ideas, best first: searches the page is found by, its
	 * title as people would search it, the topic it leads, and phrases the
	 * page uses as a real thing (in its title or a heading, or more than
	 * once) — never half a sentence ("uptime allows"), a describing word on
	 * its own ("south african"), a piece of a longer name ("hosting vs") or
	 * only a place.
	 *
	 * @param WP_Post $post The page.
	 * @param int     $n    How many.
	 * @return array[] Each: phrase, why, score, from (search|title|topic|page|product|brand), taken.
	 */
	public static function keywords( WP_Post $post, int $n = 5 ): array {
		$c = self::page( $post );
		if ( $c['utility'] ) {
			return array();
		}
		$clauses = self::clauses( $c['lines'] );
		$taken   = self::taken_keywords( (int) $post->ID );
		$style   = self::site_style();
		$brand   = strtolower( trim( DFSEO_AI_Lang::normal( (string) $style['brand'] ) ) );
		$heads   = strtolower( DFSEO_AI_Lang::normal( $c['title'] . ' | ' . implode( ' | ', $c['headings'] ) ) );
		$cands   = array();
		$add     = static function ( string $phrase, float $score, string $why, string $from ) use ( &$cands ) {
			$phrase = trim( strtolower( $phrase ) );
			if ( '' !== $phrase && ( ! isset( $cands[ $phrase ] ) || $cands[ $phrase ]['score'] < $score ) ) {
				$cands[ $phrase ] = array(
					'score' => $score,
					'why'   => $why,
					'from'  => $from,
				);
			}
		};
		$fp      = class_exists( 'DFSEO_Brain' ) ? get_post_meta( $post->ID, DFSEO_Brain::META, true ) : array();
		if ( is_array( $fp ) && ! empty( $fp['p'] ) ) {
			$model = DFSEO_Brain::model();
			foreach ( array_slice( DFSEO_Brain_Text::rank_keyphrases( $fp, (array) $model['df'], (int) $model['docs'], $taken ), 0, 40 ) as $i => $r ) {
				$phrase  = (string) $r['phrase'];
				$pw      = DFSEO_AI_Lang::words( $phrase );
				$in_head = (bool) preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $phrase, '/' ) . '(?![\p{L}\p{N}])/u', $heads );
				if ( ! self::keyword_ok( $phrase, $c ) ) {
					continue;
				}
				$add( $phrase, 1.0 - 0.02 * $i + (float) $r['confidence'] * 0.5 + ( $in_head ? 0.1 : 0.0 ) - ( in_array( 'and', $pw, true ) ? 0.2 : 0.0 ), (string) $r['reason'], 'page' );
			}
		}
		foreach ( $c['queries'] as $q ) {
			$phrase = (string) $q['query'];
			if ( (int) $q['impressions'] < 10 || ! self::on_page( $phrase, $c ) ) {
				continue;
			}
			// A question the page does not answer is no keyword for it: that
			// search wants another page (2.17.0).
			if ( self::is_question_query( $phrase ) && null === self::best_answer( self::query_question( $phrase, $c ), $c ) ) {
				continue;
			}
			$add(
				$phrase,
				1.2 + log10( 1 + (int) $q['impressions'] ) / 2,
				/* translators: 1: times shown, 2: position. */
				sprintf( __( 'People search it: Google showed this page for it %1$s times in four weeks, at position %2$s.', 'dadsfam-seo' ), number_format_i18n( (int) $q['impressions'] ), number_format_i18n( (float) $q['position'], 1 ) ),
				'search'
			);
		}
		$derived = self::title_keyword( $c['title'] );
		if ( '' !== $derived && self::on_page( $derived, $c ) ) {
			$add( $derived, 1.15, __( 'The page\'s own title, in the words people type into Google.', 'dadsfam-seo' ), 'title' );
		}
		$topic = class_exists( 'DFSEO_AI_Mind' ) ? DFSEO_AI_Mind::topic_of( (int) $post->ID ) : null;
		if ( $topic && (int) $topic['pillar'] === (int) $post->ID ) {
			/* translators: 1: topic, 2: pages. */
			$add( (string) $topic['name'], 1.3, sprintf( __( 'This page is the main page of your "%1$s" topic (%2$d pages).', 'dadsfam-seo' ), (string) $topic['label'], (int) $topic['size'] ), 'topic' );
		}
		if ( 'product' === $c['kind'] && ! empty( $c['product']['name'] ) ) {
			$add( DFSEO_AI_Lang::normal( (string) $c['product']['name'] ), 1.25, __( 'The product\'s own name: people who know what they want search for it by name.', 'dadsfam-seo' ), 'product' );
		}
		// Your name, or your name with the page ("dadsfam contact"), only when
		// the page itself uses it: otherwise it fails every keyword check and
		// lowers the page's score (2.17.3).
		if ( 'home' === $c['kind'] && '' !== $brand && self::name_keyword_fits( $post, $brand ) ) {
			$add( $brand, 1.2, __( 'Your name: the front page is where people who search for you should land.', 'dadsfam-seo' ), 'brand' );
		}
		$nav = self::nav_keyword( $c );
		if ( '' !== $nav && self::name_keyword_fits( $post, $nav ) ) {
			$add( $nav, 1.1, __( 'People who already know you search your name with the page they want ("contact", "forum").', 'dadsfam-seo' ), 'brand' );
		}
		$out = array();
		foreach ( $cands as $phrase => $r ) {
			$phrase = (string) $phrase;
			if ( '' !== $c['keyword'] && ( $phrase === $c['keyword'] || DFSEO_AI_Lang::key( $phrase ) === DFSEO_AI_Lang::key( $c['keyword'] ) ) ) {
				continue; // The keyword it has, or the same one in the singular.
			}
			if ( 'brand' !== $r['from'] && ! self::is_search_like( $phrase, 'page' === $r['from'] ? $clauses : array(), 'search' === $r['from'] ? 8 : 6 ) ) {
				continue;
			}
			$is_taken = isset( $taken[ $phrase ] );
			$out[]    = array(
				'phrase' => $phrase,
				'why'    => $r['why'],
				'score'  => round( $r['score'] - ( $is_taken ? 0.8 : 0.0 ) - ( preg_match( '/\s(?:a|an|the)\s/', ' ' . $phrase . ' ' ) && 'page' === $r['from'] ? 0.15 : 0.0 ), 3 ),
				'from'   => $r['from'],
				'taken'  => $is_taken,
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);
		return array_slice( $out, 0, max( 1, $n ) );
	}

	/**
	 * Can a phrase from a page be its focus keyword? It must be a thing the
	 * page names (in its title or a heading, or more than once), used as a
	 * whole ("off-site backups"), not half a sentence ("uptime allows"), a
	 * describing word ("south african"), a piece of a name ("hosting vs"),
	 * something to do ("limit login attempts"), only a place, your name
	 * inside something else, or off the page's subject.
	 *
	 * @param string $phrase Lower-case phrase.
	 * @param array  $c      Page context.
	 * @return bool
	 */
	public static function keyword_ok( string $phrase, array $c ): bool {
		$phrase = strtolower( trim( $phrase ) );
		$pw     = DFSEO_AI_Lang::words( $phrase );
		if ( ! $pw || $c['utility'] ) {
			return false;
		}
		$slots   = DFSEO_AI_Lang::slots( $phrase, $c['lines'] );
		$heads   = strtolower( DFSEO_AI_Lang::normal( $c['title'] . ' | ' . implode( ' | ', $c['headings'] ) ) );
		$in_head = (bool) preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $phrase, '/' ) . '(?![\p{L}\p{N}])/u', $heads );
		// A year goes stale; "ultimate guide" says nothing; nor does "part 2"
		// (2.17.4).
		if ( preg_match( '/\b(?:19|20)\d{2}\b/', $phrase ) || ! array_diff( $pw, array( 'complete', 'ultimate', 'definitive', 'essential', 'comprehensive', 'guide', 'best', 'top', 'easy', 'simple', 'quick', 'and', 'the', 'a' ) ) || self::is_sequence_label( $phrase ) ) {
			return false;
		}
		// Only in a notice many pages share ("…in the official WordPress
		// plugin directory, so you can install it…"): it says nothing about
		// this page (2.17.1).
		if ( ! $in_head && ! self::outside_furniture( $phrase, $c ) ) {
			return false;
		}
		if ( ! $c['english'] ) {
			// Another language: the grammar here is English, so only a phrase
			// the page uses more than once, with no small word at either end.
			return $slots['n'] >= 2 && ! DFSEO_AI_Lang::is_small_word( $pw[0] ) && ! DFSEO_AI_Lang::is_small_word( (string) end( $pw ) ) && ! self::is_place_only( $phrase, $c );
		}
		// An idiom, a word that says how ("wpvibe on your radar", "customer
		// actually"), or only words every page of this site uses or that say
		// nothing on their own ("free version", "WordPress sites", "free
		// self-hosted") (2.17.1).
		if ( array_intersect( $pw, array( 'you', 'your', 'yours', 'we', 'our', 'us', 'i', 'my', 'me', 'they', 'their', 'them', 'it', 'its' ) ) ) {
			return false;
		}
		foreach ( $pw as $w ) {
			if ( DFSEO_AI_Lang::is_adverb( $w ) ) {
				return false;
			}
		}
		if ( class_exists( 'DFSEO_AI_Mind' ) ) {
			$generic = 0;
			foreach ( $pw as $w ) {
				$generic += in_array( $w, DFSEO_AI_Mind::GENERIC_ONE, true ) || in_array( $w, DFSEO_AI_Mind::TAIL_WEAK, true ) || in_array( $w, DFSEO_AI_Mind::FRAME, true ) || DFSEO_AI_Mind::is_context( DFSEO_AI_Lang::stem( $w ) ) ? 1 : 0;
			}
			if ( $generic === count( $pw ) ) {
				return false;
			}
		}
		if ( count( $pw ) > 1 && preg_match( '/-(?:hosted|based|powered|driven|made|built|managed|friendly|ready|free|only|first|style)$/', (string) end( $pw ) ) ) {
			return false;
		}
		// Who it is for, not what it is ("small South African companies").
		$where = self::place_words( $c );
		$aside = 0;
		foreach ( $pw as $w ) {
			$aside += isset( $where[ $w ] ) || in_array( $w, array( 'small', 'big', 'large', 'local', 'new', 'busy' ), true ) ? 1 : 0;
		}
		if ( count( $pw ) >= 3 && $aside >= 0.5 * count( $pw ) ) {
			return false;
		}
		if ( $slots['whole'] < 1 || ( ! $in_head && $slots['n'] < 2 ) || ( 1 === count( $pw ) && $slots['n'] < 3 ) || ! DFSEO_AI_Lang::is_thing( $phrase ) || self::is_place_only( $phrase, $c ) ) {
			return false; // One word is the page's subject only when the page keeps saying it ("WPVibe", not "radar").
		}
		// Something to do, such as creating the mailbox or trusting the host.
		if ( self::is_task( $pw ) || ( isset( $pw[1] ) && 'ing' === DFSEO_AI_Lang::verb_form( $pw[0] )[1] && DFSEO_AI_Lang::is_closed( $pw[1] ) ) ) {
			return false;
		}
		// "Limit login attempts", "how to monitor uptime": used only as
		// something to do. "website to a new host": where something goes.
		if ( ( 'base' === DFSEO_AI_Lang::verb_form( $pw[0] )[1] && $slots['verb'] >= $slots['n'] ) || in_array( 'to', $pw, true ) ) {
			return false;
		}
		// A piece of "step by step", or a clause ("speed matters").
		if ( preg_match( '/\bstep(?:\s+by)?$/', $phrase ) || false !== strpos( $phrase, 'step by step' ) || preg_match( '/\s(?:matters?|works?|explained|happens?|helps?)$/', $phrase ) ) {
			return false;
		}
		// "DKIM and DMARC" out of "SPF, DKIM and DMARC".
		if ( in_array( 'and', $pw, true ) && preg_match( '/,\s*' . preg_quote( $phrase, '/' ) . '(?![\p{L}\p{N}])/iu', $c['lines'] ) ) {
			return false;
		}
		$style = self::site_style();
		$brand = strtolower( trim( DFSEO_AI_Lang::normal( (string) $style['brand'] ) ) );
		if ( '' !== $brand && false !== strpos( ' ' . $phrase . ' ', ' ' . $brand . ' ' ) && ! in_array( $c['kind'], array( 'product', 'home' ), true ) ) {
			return false; // Your name inside a phrase about something else.
		}
		// About what the page is about, not what it mentions on the way.
		if ( 'home' !== $c['kind'] ) {
			$about = array_flip( DFSEO_AI_Lang::stems_of( $c['title'] . ' ' . $c['keyword'] . ' ' . $c['task'] ) );
			if ( ! array_intersect_key( array_flip( DFSEO_AI_Lang::stems_of( $phrase ) ), $about ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * A keyword as people type it (2.18.0): no quotes, no "&", dashes or bars
	 * ("dark & evening – men's perfume" was offered as a keyword).
	 *
	 * @since 2.18.0
	 * @param string $phrase Keyword.
	 * @return string
	 */
	public static function clean_keyword( string $phrase ): string {
		// One space between words first: a long run of spaces is slow to
		// match without PCRE's JIT.
		$p = (string) preg_replace( '/\s+/u', ' ', html_entity_decode( $phrase, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$p = str_replace( array( "\u{2019}", "\u{2018}" ), "'", $p );
		$p = (string) preg_replace( '/["\x{201C}\x{201D}\x{00AB}\x{00BB}]|(?<![\p{L}\p{N}])\'|\'(?![\p{L}\p{N}])/u', ' ', $p );
		// A separator between words goes; one inside a name stays: "24/7",
		// "b&b", "h&m", "c++".
		$p = (string) preg_replace( '/\s+(?:&|\+|\||\/)\s+|\s*[|\x{2013}\x{2014}]\s*|\s-\s|(?<=\s)[&\/+](?=\s)/u', ' ', $p );
		return trim( (string) preg_replace( '/\s+/u', ' ', strtolower( $p ) ) );
	}

	/**
	 * Why a phrase is no keyword for this page, or '' (2.18.0):
	 *  - fragment: it ends half-way through a name ("acorn kids surf's") or on
	 *    a small word ("days hospitals and");
	 *  - no_type: on a product, only the words of its line name, not what it
	 *    is ("roar explore" for "Acorn Kids Roar & Explore - 210 Piece Dinosaur
	 *    Puzzle", "chill feet" for a "Teacher's Day Gift Set - Achey Goo &
	 *    Chill Feet").
	 *
	 * @since 2.18.0
	 * @param string       $phrase Keyword.
	 * @param WP_Post|null $post   The page.
	 * @return string
	 */
	public static function keyword_flaw( string $phrase, ?WP_Post $post = null ): string {
		$p = self::clean_keyword( $phrase );
		$w = DFSEO_AI_Lang::words( $p );
		if ( ! $w ) {
			return 'cut_off';
		}
		$n    = count( $w );
		$last = (string) end( $w );
		$prev = (string) ( $w[ $n - 2 ] ?? '' );
		// Words no search starts or ends with, in English. Not "first",
		// "after", "under", "near", "me", "today" or "later": "first aid kit",
		// "plumber near me", "load shedding today", "buy now pay later" are
		// what people type, and so are "being a dad" and "gifts for her".
		// Afrikaans small words ("van", "die", "word") only count on a page
		// written in Afrikaans: "van hire cape town" (2.18.0).
		$never_start = array( 'a', 'an', 'and', 'or', 'nor', 'but', 'so', 'yet', 'of', 'to', 'with', 'by', 'for', 'in', 'on', 'at', 'from', 'into', 'onto', 'as', 'than', 'that', 'this', 'these', 'those', 'be', 'been', 'not', 'also', 'too' );
		$never_end   = array( 'a', 'an', 'the', 'and', 'or', 'nor', 'but', 'of', 'to', 'with', 'by', 'for', 'from', 'at', 'as', 'than', 'into', 'onto', 'via', 'per', 'your', 'my', 'our', 'their', 'his', 'its', 'this', 'that', 'these', 'those', 'which', 'who', 'is', 'are', 'was', 'were', 'be', 'very', 'really', 'just', 'in', 'on' );
		// A particle after any word, as in kids dress up, car tune up and
		// drop off; "in" and "on" only after a verb, as in sign in, add on,
		// kids ride on and iphone trade in.
		$particle = '' !== $prev && in_array( $last, array( 'in', 'on' ), true ) && DFSEO_AI_Lang::is_phrasal( $prev, $last );
		// Compounds people type: at home workouts, on page seo, on grid
		// inverters, in ear headphones, in vitro fertilisation, a la carte
		// menus, a cappella choirs, his and hers.
		$compound = $n > 1 && preg_match( '/^(?:(?:at|in|on)\s+(?:home|house|store|site|page|demand|line|call|person|depth|ground|board|stock|time|the\s+go|grid|ear|vitro|vivo|situ)|to\s+do|for\s+(?:sale|rent|hire)|his\s+(?:and\s+)?hers|a\s+la\s+\p{L}{3,}|a\s+cappella|ad\s+hoc|not\s+for\s+profit|per\s+se|pro\s+bono)\b/u', $p );
		// A name in the page's title: "Die Bakkery", "In The Pink Boutique",
		// "A Taste of Home", "Doctor Who" before a colon, "Die Strandloper"
		// after a dash. The whole name, a name with more after it ("die
		// strandloper langebaan"), or its start where the name goes on with a
		// word of its own or with "by" or "in" and a name ("To Kill a
		// Mockingbird by Harper Lee", "A Level Tutors in Cape Town"): never
		// "a taste" of "A Taste of Home", nor "a guide" of "A Guide to Load
		// Shedding" (2.18.0).
		$name = $n > 1 && $post instanceof WP_Post && self::title_names( $w, (string) $post->post_title );
		// A question people type ends on a small word: "what is pepper
		// spray used for", "who is it for", "who do i report a pothole to".
		// Not one that stops before what it asks about: "how to apply for",
		// "where to stay in" (2.18.0).
		$question = (bool) preg_match( '/^(?:what|how|why|where|which|who|whom|when|is|are|can|do|does|did|should|will)\b/', $p );
		$cut_q    = $question && preg_match( '/\bto\s+\p{L}+\s+(?:for|with|from|to|of|in|on|at|by|into)$/u', $p );
		$asks     = $n > 2 && $question && in_array( $last, array( 'for', 'with', 'from', 'to', 'of', 'in', 'on', 'at', 'by', 'into' ), true ) && ! $cut_q;
		// "Near me" in Afrikaans: "loodgieter naby my".
		$naby  = (bool) preg_match( '/\bnaby\s+my$/', $p );
		$start = in_array( $w[0], $never_start, true ) && ! $compound && ! $name;
		$end   = in_array( $last, $never_end, true ) && ! $particle && ! $asks && ! $naby && ! $name;
		if ( self::page_is_afrikaans( $post ) ) {
			// Afrikaans searches start with a question word as English ones
			// do ("hoe om n geyser te vervang", "wat kos n testament"), and
			// places with "De" ("de rust gastehuis"); "die …" is half.
			$asks_af = in_array( $w[0], array( 'hoe', 'wat', 'waar', 'wanneer', 'hoekom', 'waarom', 'watter', 'wie', 'kan', 'moet', 'is', 'de' ), true );
			$start   = $start || ( DFSEO_AI_Lang::is_other_small_word( $w[0] ) && ! $name && ! $asks_af );
			$end     = $end || ( DFSEO_AI_Lang::is_other_small_word( $last ) && ! $naby && ! $name );
		}
		if ( $n > 1 && ( $start || $end ) ) {
			// Sure: it stops half-way, on "the", "and" or "your" ("plumbing
			// services in the", "days hospitals and"), on "of" or "for" when
			// it asks nothing ("gifts for"), or before what it asks about ("how
			// to apply for"). Never for how it starts: "OR Tambo", the "AND
			// gate" and "NOR flash" start on those words (2.18.0).
			$cut = $cut_q
				|| ( $end && in_array( $last, array( 'the', 'an', 'and', 'or', 'nor', 'but', 'your', 'my', 'our', 'their', 'his', 'its', 'these', 'those', 'very', 'really', 'than' ), true ) )
				|| ( $end && ! $question && in_array( $last, array( 'of', 'from', 'with', 'for', 'into', 'onto', 'via', 'per', 'at', 'to', 'as' ), true ) )
				|| ( $start && 'than' === $w[0] );
			// Starting on "and", "or" or "nor": sure only where the page writes
			// it as the joining word and never as a name ("we fix leaks and
			// burst pipes", "call or WhatsApp us"). Where it writes it as a name
			// anywhere, in a heading, a list or a table too ("OR Tambo
			// International", "The AND Gate", "NAND and NOR Gates", "we sing And
			// Can It Be"), it is one; where it cannot tell (only with the capital
			// a heading or a sentence's start gives every word), it is offered
			// (2.18.0).
			$conj = $start && in_array( $w[0], array( 'and', 'or', 'nor' ), true );
			$use  = $conj ? ( $post instanceof WP_Post ? self::conjunction_use( $w, $post ) : 'cut' ) : '';
			if ( ! $cut && $conj ) {
				$cut = 'cut' === $use;
			}
			// Nor where it ends on a name the page writes in capitals ("TUT
			// ITS", the university's student system).
			if ( $cut && ! $cut_q && $end && $post instanceof WP_Post && self::used_as_unit( $w, $post, false, true ) ) {
				$cut = false;
			}
			if ( $cut ) {
				return 'cut_off';
			}
			// Likely: it starts or ends on a small word that may be part of a
			// name or a thing ("a level tutors", "on tap plumbing", "kids ride
			// on"), unless the page itself shows it is ("A-Level", "Our A Level
			// tutors", "Call In Touch Electrical", "On Tap Plumbing is…", the
			// site's own name).
			$unit = $post instanceof WP_Post && ( $conj
				? 'name' === $use && ( ! $end || self::used_as_unit( $w, $post, false, true ) || self::written_as_title( $w, $post ) )
				: self::used_as_unit( $w, $post, $start, $end ) );
			if ( ! $unit ) {
				return 'fragment';
			}
		}
		// One word that says nothing ("the", "of").
		if ( 1 === $n && ( in_array( $last, $never_start, true ) || in_array( $last, $never_end, true ) ) ) {
			return 'cut_off';
		}
		// Half a name: "acorn kids surf's", where the title goes on ("Acorn
		// Kids "Surf's Up" Bubble Bath"). One word ("nando's") is a name, and
		// so is one the title ends with or does not have ("st john's"), and
		// one the page goes on from in many ways ("Mama Rosa's has…", "at
		// Mama Rosa's on Friday", "Mama Rosa's in Bellville") (2.18.0).
		if ( $n > 1 && preg_match( "/'s$/", $last ) ) {
			if ( ! $post instanceof WP_Post ) {
				return 'cut_off';
			}
			// Where the page has it: what comes next, or the end of a line.
			$q    = preg_quote( $p, '/' );
			$next = array();
			$ends = 0;
			foreach ( array( (string) $post->post_title, (string) $post->post_content ) as $where ) {
				$plain = ' ' . self::clean_keyword( wp_strip_all_tags( $where ) ) . ' ';
				// The whole word that follows: "back-to-school" is no "back"
				// (2.18.0).
				if ( preg_match_all( '/ ' . $q . ' (\p{L}[\p{L}\p{N}\'-]*)/u', $plain, $mm ) ) {
					foreach ( $mm[1] as $x ) {
						$next[ (string) $x ] = ( $next[ (string) $x ] ?? 0 ) + 1;
					}
				}
				$ends += (int) preg_match_all( '/ ' . $q . '(?:[.,;:!?)]| *$)/u', $plain );
			}
			$on = array_sum( $next );
			// It goes on, and mostly the same way: sure where that cuts a
			// saying in two ("surf's up"); likely where a name goes on ("st
			// mary's" of "St Mary's Church").
			if ( $on > $ends && max( $next ) >= 0.6 * $on ) {
				$top = (string) array_search( max( $next ), $next, true );
				return in_array( $top, array( 'up', 'out', 'off', 'down', 'over', 'back', 'away' ), true ) ? 'cut_off' : 'fragment';
			}
		}
		// A book's title is what people search for it (2.18.0): "long walk to
		// freedom", "born a crime".
		$book = $post instanceof WP_Post && ( preg_match( '/\b(?:paperback|hardcover|hardback|softcover|novel|autobiography|memoir|biography|isbn|ebook)\b|\bby (?-i:\p{Lu})/iu', (string) $post->post_title ) || preg_match( '/\b(?:paperback|hardcover|hardback|novel|autobiography|memoir|biography|isbn|set\s+work|bestseller)\b/iu', function_exists( 'mb_substr' ) ? mb_substr( wp_strip_all_tags( (string) $post->post_excerpt . ' ' . (string) $post->post_content ), 0, 600 ) : '' ) );
		if ( $post instanceof WP_Post && 'product' === $post->post_type && ! $book ) {
			$title = self::clean_keyword( wp_strip_all_tags( (string) $post->post_title ) );
			$tw    = array_flip( DFSEO_AI_Lang::words( $title ) );
			$heads = self::product_heads( (string) $post->post_title );
			// Only kinds the page itself names in small letters ("a 12V
			// electric ride on car"): a name after a dash ("In Cold Blood –
			// Truman Capote") is no kind of thing (2.18.0).
			$body = wp_strip_all_tags( (string) $post->post_excerpt . ' ' . (string) $post->post_content );
			if ( '' !== trim( $body ) ) {
				$body  = function_exists( 'mb_substr' ) ? mb_substr( $body, 0, 20000 ) : substr( $body, 0, 20000 );
				$heads = array_values(
					array_filter(
						$heads,
						static function ( $h ) use ( $body ) {
							return (bool) preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( (string) $h, '/' ) . '/u', $body );
						}
					)
				);
			}
			if ( $heads && count( $tw ) >= 3 ) {
				$inside = true;
				foreach ( $w as $x ) {
					$inside = $inside && isset( $tw[ $x ] );
				}
				// A model ("cudy wr3000", "weber spirit e-325") is what people
				// search for it.
				$has_type = (bool) preg_match( '/\p{L}-?\d|\d-?\p{L}/u', $p );
				$kinds    = array_flip( array_map( array( 'DFSEO_AI_Lang', 'stem' ), $heads ) );
				foreach ( $w as $x ) {
					$has_type = $has_type || isset( $kinds[ DFSEO_AI_Lang::stem( $x ) ] );
				}

				if ( $inside && ! $has_type ) {
					return 'no_type';
				}
			}
		}
		return '';
	}

	/**
	 * Is a phrase a name in a page's title (2.18.0): one of its parts (between
	 * dashes, colons and brackets) whole, that part with more after it ("die
	 * strandloper langebaan" for "Spyskaart – Die Strandloper"), or the start
	 * of one that goes on with a word of its own ("In The Pink" of "In The
	 * Pink Boutique") or with "by" or "in" and a name ("To Kill a Mockingbird
	 * by Harper Lee", "A Level Tutors in Cape Town")? Never "a taste" of "A
	 * Taste of Home", nor "a guide" of "A Guide to Load Shedding".
	 *
	 * @since 2.18.0
	 * @param string[] $w     The phrase's words.
	 * @param string   $title The page's title.
	 * @return bool
	 */
	private static function title_names( array $w, string $title ): bool {
		$t = html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// One space between words, and a title's length at most: a long run
		// of spaces is slow to split without PCRE's JIT.
		$t = (string) preg_replace( '/\s+/u', ' ', function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 300 ) : substr( $t, 0, 300 ) );
		$n = count( $w );
		foreach ( (array) preg_split( '/ [\x{2013}\x{2014}|-] | ?[:|] ?| ?[(\[\])] ?/u', $t ) as $part ) {
			$tw = DFSEO_AI_Lang::words( self::clean_keyword( (string) $part ) );
			$k  = count( $tw );
			if ( $k < 2 ) {
				continue;
			}
			// Never a phrase that stops on a small word past the name, or
			// inside it: "plumbing services in the" of "Plumbing Services in
			// the Northern Suburbs", "gifts for" of "Gifts for Every Occasion"
			// (2.18.0).
			$small = DFSEO_AI_Lang::is_closed( (string) end( $w ) );
			if ( $k <= $n && array_slice( $w, 0, $k ) === $tw && ( $k === $n || ! $small ) ) {
				return true;
			}
			if ( array_slice( $tw, 0, $n ) !== $w ) {
				continue;
			}
			$next = (string) $tw[ $n ];
			// A song's or a book's name before who made it, even where it ends
			// on a small word: "Let It Be by The Beatles", "Stand By Me by Ben
			// E. King" (2.18.0).
			if ( $small ) {
				if ( 'by' === $next && preg_match( '/\b' . preg_quote( (string) end( $w ), '/' ) . ' by (?-i:\p{Lu})/iu', (string) $part ) ) {
					return true;
				}
				continue;
			}
			if ( ( ! DFSEO_AI_Lang::is_closed( $next ) && strlen( (string) end( $w ) ) > 2 ) || ( in_array( $next, array( 'by', 'in', 'at', 'near' ), true ) && preg_match( '/\b' . $next . ' (?-i:\p{Lu})/iu', (string) $part ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Does the page show that a phrase which starts or ends on a small word
	 * is one thing (2.18.0)? The site's own name ("On Tap Plumbing"); the two
	 * words joined by a hyphen ("on-grid", "In-Ear", "trade-in"); the small
	 * word with a capital in the middle of a sentence ("Our A Level tutors",
	 * "at A Cut Above Hair Salon", "Call In Touch Electrical", "Vitamin A",
	 * "Doctor Who"), not in a heading where every word has one ("Plumbers In
	 * Cape Town"); or a sentence that starts with it as a name that does
	 * something ("On Tap Plumbing is a family business", "Die Strandloper
	 * se spyskaart"), which a place ("In Cape Town, …") never does.
	 *
	 * @since 2.18.0
	 * @param string[] $w     The phrase's words.
	 * @param WP_Post  $post  The page.
	 * @param bool     $start It starts on a small word.
	 * @param bool     $end   It ends on one.
	 * @return bool
	 */
	private static function used_as_unit( array $w, WP_Post $post, bool $start, bool $end ): bool {
		$n = count( $w );
		if ( $n < 2 ) {
			return false;
		}
		$site = DFSEO_AI_Lang::words( self::clean_keyword( DFSEO_AI_Lang::without_legal_form( (string) get_bloginfo( 'name' ) ) ) );
		$k    = count( $site );
		if ( $k >= 2 && ( ( $k <= $n && array_slice( $w, 0, $k ) === $site ) || array_slice( $site, 0, $n ) === $w ) ) {
			return true;
		}
		list( $title, $text, $prose ) = self::unit_text( $post );
		$q                            = static function ( string $x ): string {
			return preg_quote( $x, '/' );
		};
		$up                           = static function ( string $x ): string {
			return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $x, 0, 1 ) ) . mb_substr( $x, 1 ) : ucfirst( $x );
		};
		// With a capital, or all in capitals: "OR Tambo", "the AND gate",
		// "NOR flash" (2.18.0).
		$cap   = static function ( string $x ) use ( $q, $up ): string {
			$all = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $x ) : strtoupper( $x );
			return '(?:' . $q( $up( $x ) ) . ( $all !== $up( $x ) ? '|' . $q( $all ) : '' ) . ')';
		};
		$pairs = array();
		if ( $start ) {
			$pairs[] = array( $w[0], $w[1] );
		}
		if ( $end ) {
			$pairs[] = array( $w[ $n - 2 ], $w[ $n - 1 ] );
		}
		foreach ( $pairs as $pair ) {
			if ( preg_match( '/(?<![\p{L}\p{N}])' . $q( $pair[0] ) . '-' . $q( $pair[1] ) . '(?![\p{L}\p{N}])/iu', $title . "\n" . $text ) ) {
				return true;
			}
		}
		if ( $start && preg_match( '/[\p{Ll}\p{N},;)] ' . $cap( $w[0] ) . ' (?i:' . $q( $w[1] ) . ')(?![\p{L}\p{N}])/u', $prose ) ) {
			return true;
		}
		if ( $start && preg_match( '/(?:^|[.!?] |\n)' . $cap( $w[0] ) . ' ' . $q( $up( $w[1] ) ) . '(?: (?-i:\p{Lu})[\p{L}\'\x{2019}-]*){0,3} (?:is|are|was|were|has|have|had|does|did|will|can|offers?|provides?|sells?|makes?|serves?|opened|started|se|het|bied|verkoop)\b/u', $prose ) ) {
			return true;
		}
		// All in capitals, before a name or a thing ("OR Tambo International",
		// "A NOR gate is…"): lines all in capitals are left out of the prose,
		// and so is a title all in capitals.
		$caps = '/(?<![\p{L}\p{N}])' . $q( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $w[0] ) : strtoupper( $w[0] ) ) . ' (?i:' . $q( $w[1] ) . ')(?![\p{L}\p{N}])/u';
		if ( $start && strlen( $w[0] ) >= 2 && ( preg_match( $caps, $prose ) || ( preg_match( '/\p{Ll}/u', $title ) && preg_match( $caps, $title ) ) ) ) {
			return true;
		}
		// A small word all in capitals after the word before it: a name ("TUT
		// ITS"), in the words or in a title not all in capitals (2.18.0).
		if ( $end && strlen( $w[ $n - 1 ] ) >= 2 ) {
			$caps = '/(?<![\p{L}\p{N}])(?i:' . $q( $w[ $n - 2 ] ) . ') ' . $q( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $w[ $n - 1 ] ) : strtoupper( $w[ $n - 1 ] ) ) . '(?![\p{L}\p{N}])/u';
			if ( preg_match( $caps, $prose ) || ( preg_match( '/\p{Ll}/u', $title ) && preg_match( $caps, $title ) ) ) {
				return true;
			}
		}
		// A small word with a capital after a name: Vitamin A, Plan A and
		// Doctor Who.
		return $end && in_array( $w[ $n - 1 ], array( 'a', 'who' ), true ) && (bool) preg_match( '/(?<![\p{L}\p{N}])(?i:' . $q( $w[ $n - 2 ] ) . ') ' . $q( $up( $w[ $n - 1 ] ) ) . '(?![\p{L}\p{N}])/u', $prose );
	}

	/**
	 * How a page writes a phrase that starts on "and", "or" or "nor"
	 * (2.18.0), read in its title and every line of it, headings, lists and
	 * tables too:
	 *  - 'name': as a name, somewhere: in capitals where the line is not all
	 *    in capitals, at a line's or sentence's start or after a small word
	 *    ("OR Tambo International", "The AND Gate", "NAND and NOR Gates", "fly
	 *    into OR Tambo"); with a capital after a word in small letters ("we
	 *    sing And Can It Be"); joined by a hyphen; or the site's own name.
	 *    Never in capitals after a word with a capital ("EFT OR cash",
	 *    "Bellville AND Durbanville", "Salt AND Pepper"): that is emphasis,
	 *    or the middle of a longer name.
	 *  - 'cut': only as the joining word, in small letters ("we fix leaks
	 *    and burst pipes", "call or WhatsApp us"), or not at all: nothing
	 *    says it is a name.
	 *  - '': it cannot tell: only with the capital a heading's words or a
	 *    sentence's start all get ("Shuttle To Or Tambo", "Or Tambo trips
	 *    leave daily").
	 *
	 * @since 2.18.0
	 * @param string[] $w    The phrase's words.
	 * @param WP_Post  $post The page.
	 * @return string 'name', 'cut' or ''.
	 */
	private static function conjunction_use( array $w, WP_Post $post ): string {
		$n    = count( $w );
		$site = DFSEO_AI_Lang::words( self::clean_keyword( DFSEO_AI_Lang::without_legal_form( (string) get_bloginfo( 'name' ) ) ) );
		$k    = count( $site );
		if ( $k >= 2 && ( ( $k <= $n && array_slice( $w, 0, $k ) === $site ) || array_slice( $site, 0, $n ) === $w ) ) {
			return 'name';
		}
		list( $title, $text ) = self::unit_text( $post );
		// The small word and the word after it, as the page has them ("OR
		// Tambo" for "or tambo car hire"), with a plural where that is the
		// phrase's end ("NOR Gates" for "nor gate").
		$find   = '/(?<![\p{L}\p{N}])(' . preg_quote( (string) $w[0], '/' ) . ')( +|-)' . preg_quote( (string) $w[1], '/' ) . ( 2 === $n ? '(?:s|es)?' : '' ) . '(?![\p{L}\p{N}])/iu';
		$lead   = array( 'the', 'a', 'an', 'to', 'from', 'at', 'in', 'into', 'on', 'via', 'near', 'our', 'your', 'this', 'that', 'with', 'and', 'or', 'of', 'for', 'by', 'die', 'na', 'van', 'en' );
		$lower  = 0;
		$strong = 0;
		$seen   = 0;
		// "O.R. Tambo": a name, written with its full stops.
		if ( 'or' === $w[0] && preg_match( '/(?<![\p{L}\p{N}])O\.\s?R\.?\s+' . preg_quote( (string) $w[1], '/' ) . '(?![\p{L}\p{N}])/iu', $title . "\n" . $text ) ) {
			return 'name';
		}
		foreach ( array_merge( array( $title ), (array) preg_split( '/\n+/u', $text ) ) as $line ) {
			$line = str_replace( array( "\u{2019}", "\u{2018}" ), "'", (string) $line );
			if ( '' === trim( $line ) || ! preg_match_all( $find, $line, $mm, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			$seen += count( $mm[1] );
			// A line all in capitals says nothing of how a word is written.
			$shout = ! preg_match( '/\p{Ll}/u', $line );
			foreach ( $mm[1] as $i => $hit ) {
				$c = (string) $hit[0];
				if ( '-' === (string) $mm[2][ $i ][0] ) {
					++$strong; // "OR-Tambo": one thing.
					continue;
				}
				if ( strtolower( $c ) === $c ) {
					++$lower;
					continue;
				}
				if ( $shout ) {
					continue;
				}
				// The word before it on the line, '' at the start of the line or
				// of a sentence.
				$before = rtrim( (string) substr( $line, 0, (int) $hit[1] ) );
				if ( strlen( $before ) > 120 ) {
					$before = function_exists( 'mb_strcut' ) ? (string) mb_strcut( $before, strlen( $before ) - 120, 120, 'UTF-8' ) : (string) substr( $before, -120 );
				}
				$prev = '';
				if ( '' !== $before && ! preg_match( '/[.!?:;\x{2013}\x{2014}|(\[]$/u', $before ) && preg_match( '/([\p{L}\p{N}\'-]+)\W*$/u', $before, $pm ) ) {
					$prev = (string) $pm[1];
				}
				$small = '' !== $prev && preg_match( '/^[\p{Ll}\p{N}]/u', $prev );
				if ( strlen( $c ) >= 2 && strtoupper( $c ) === $c ) {
					// In capitals: a name, unless it follows a word with a capital
					// (emphasis, or inside a longer name).
					if ( '' === $prev || $small || in_array( strtolower( $prev ), $lead, true ) ) {
						++$strong;
					}
				} elseif ( $small ) {
					++$strong; // "we sing And Can It Be".
				}
			}
		}
		if ( $strong > 0 ) {
			return 'name';
		}
		// Only ever the joining word, or not on the page at all: nothing there
		// says it is a name.
		return $lower > 0 || 0 === $seen ? 'cut' : '';
	}

	/**
	 * Does the page write a phrase as a title, every word with a capital,
	 * after a word in small letters ("we sing And Can It Be, Amazing Grace…")
	 * (2.18.0)? Then a phrase that ends on a small word is a name.
	 *
	 * @since 2.18.0
	 * @param string[] $w    The phrase's words.
	 * @param WP_Post  $post The page.
	 * @return bool
	 */
	private static function written_as_title( array $w, WP_Post $post ): bool {
		$up = array();
		foreach ( $w as $x ) {
			$x    = (string) $x;
			$up[] = preg_quote( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $x, 0, 1 ) ) . mb_substr( $x, 1 ) : ucfirst( $x ), '/' );
		}
		list( , $text ) = self::unit_text( $post );
		// The whole name: not the start of a longer one ("our Where To Stay In
		// Cape Town guide").
		return (bool) preg_match( '/(?<![\p{L}\p{N}])\p{Ll}[\p{Ll}\p{N}\'-]* ' . implode( ' ', $up ) . '(?![\p{L}\p{N}])(?![ \t]+(?-i:\p{Lu}))/u', str_replace( array( "\u{2019}", "\u{2018}" ), "'", $text ) );
	}

	/**
	 * Is a phrase a name on its page (2.18.0): a part of the page's title
	 * (title_names()), or a title the page writes with a capital on every
	 * word in a sentence ("we sing And Can It Be")? Then that it ends on a
	 * small word says nothing.
	 *
	 * @since 2.18.0
	 * @param string       $phrase Keyword.
	 * @param WP_Post|null $post   The page.
	 * @return bool
	 */
	public static function is_named( string $phrase, ?WP_Post $post ): bool {
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		$w = DFSEO_AI_Lang::words( self::clean_keyword( $phrase ) );
		return count( $w ) > 1 && ( self::title_names( $w, (string) $post->post_title ) || self::written_as_title( $w, $post ) );
	}

	/**
	 * A page's title, words and sentences (the words without headings where
	 * every word has a capital), as used_as_unit() reads them. Read once per
	 * page and version of its text.
	 *
	 * @since 2.18.0
	 * @param WP_Post $post The page.
	 * @return string[] Title, words, sentences.
	 */
	private static function unit_text( WP_Post $post ): array {
		static $memo = array();
		$key         = (int) $post->ID . ':' . md5( (string) $post->post_title . (string) $post->post_excerpt . (string) $post->post_content );
		if ( isset( $memo[ $key ] ) ) {
			return $memo[ $key ];
		}
		if ( count( $memo ) > 50 ) {
			$memo = array();
		}
		$cut   = static function ( string $s ): string {
			return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, 20000 ) : substr( $s, 0, 20000 );
		};
		$title = (string) preg_replace( '/\s+/u', ' ', $cut( html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		$text  = (string) preg_replace( '/[ \t]+/u', ' ', $cut( DFSEO_Brain_Text::readable( (string) $post->post_excerpt . "\n\n" . (string) $post->post_content ) ) );
		$lines = array();
		foreach ( (array) preg_split( '/\n+|(?<=[.!?])\s+/u', $text ) as $line ) {
			$long = array_filter(
				(array) preg_split( '/[^\p{L}]+/u', (string) $line, -1, PREG_SPLIT_NO_EMPTY ),
				static function ( $x ) {
					return strlen( (string) $x ) >= 3;
				}
			);
			$caps = count( (array) preg_grep( '/^\p{Lu}/u', $long ) );
			if ( $long && $caps >= 0.8 * count( $long ) && ( count( $long ) >= 4 || ! preg_match( '/[.!?]\s*$/u', (string) $line ) ) ) {
				continue;
			}
			$lines[] = (string) $line;
		}
		$memo[ $key ] = array( $title, $text, implode( "\n", $lines ) );
		return $memo[ $key ];
	}

	/**
	 * Is a page written in Afrikaans or Dutch (no page: no)? Read once per
	 * page and version of its text.
	 *
	 * @since 2.18.0
	 * @param WP_Post|null $post The page.
	 * @return bool
	 */
	private static function page_is_afrikaans( ?WP_Post $post ): bool {
		static $memo = array();
		if ( ! $post instanceof WP_Post || '' === trim( (string) $post->post_content ) ) {
			return false;
		}
		$key = (int) $post->ID . ':' . strlen( (string) $post->post_content );
		if ( ! isset( $memo[ $key ] ) ) {
			if ( count( $memo ) > 200 ) {
				$memo = array();
			}
			$memo[ $key ] = DFSEO_AI_Lang::is_afrikaans( wp_strip_all_tags( (string) $post->post_content ) );
		}
		return $memo[ $key ];
	}

	/**
	 * Is one word the name of what the page is about (2.18.0): a name its
	 * title leads with, written as a name ("WPVibe", "OneDrive", "SEO",
	 * "CachyOS")? Then it is a keyword on its own; "netflix" in "YouTube is
	 * paying creators millions to stay off Netflix", or "cartels" in "Cartels
	 * are learning drone warfare…", is not.
	 *
	 * @since 2.18.0
	 * @param string  $word One word.
	 * @param WP_Post $post The page.
	 * @return bool
	 */
	public static function names_subject( string $word, WP_Post $post ): bool {
		return 2 === self::name_level( $word, $post );
	}

	/**
	 * How the title names one word (2.18.0): 2 when the title leads with it
	 * written as a name, 1 when it is written as a name elsewhere in the
	 * title ("…put WPVibe on your radar"), 0 when it is an everyday word
	 * there or not there at all.
	 *
	 * @since 2.18.0
	 * @param string  $word One word.
	 * @param WP_Post $post The page.
	 * @return int
	 */
	public static function name_level( string $word, WP_Post $post ): int {
		$title = html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$title = trim( (string) preg_replace( '/^\s*[\[(][^\])]*[\])]\s*/u', '', $title ) );
		if ( ! preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}\'\x{2019}.-]*/u', $title, $m ) ) {
			return 0;
		}
		$cased = self::title_cased( $title );
		foreach ( $m[0] as $i => $w ) {
			if ( strtolower( $w ) !== strtolower( trim( $word ) ) ) {
				continue;
			}
			// A capital inside it ("WPVibe", "SEO"), or a capital where the title
			// does not need one.
			$name = (bool) preg_match( '/^.+\p{Lu}/u', $w ) || ( $i > 0 && preg_match( '/^\p{Lu}/u', $w ) && ! $cased );
			return $name ? ( $i < 3 ? 2 : 1 ) : 0;
		}
		return 0;
	}

	/**
	 * What a product is, from its name (2.18.0): the last word of the part of
	 * its name that is not a size, a colour, a flavour, a model number or a
	 * list of what is inside. "puzzle" from "Acorn Kids Roar & Explore - 210
	 * Piece Dinosaur Puzzle", "slush" from "Super Slush - Red", "bath" from
	 * "Acorn Kids "Surf's Up" Bubble Bath (Grape) - 500ml", "set" from
	 * "Teacher's Day Gift Set - Achey Goo & Chill Feet", "torch" from
	 * "Tactical Torch TW-200 1200 Lumens". '' when the name does not say.
	 *
	 * @since 2.18.0
	 * @param string $title Product name.
	 * @return string
	 */
	public static function product_type( string $title ): string {
		return (string) ( self::product_heads( $title )[0] ?? '' );
	}

	/**
	 * What a product is, and the words of its name that say so with it
	 * (2.18.0): "gel" and "spray" for "Pepper Spray Gel 40ml", "kit", "motor"
	 * and "gate" for "Centurion D5 Evo Gate Motor Kit", "shampoo" and "wash"
	 * for "No Tears Shampoo & Body Wash". The words before it only when it
	 * is the form the product comes in (a gel, a kit, a book): "Police Chain
	 * Handcuffs" are handcuffs, never a "police chain", and a "Leather Belt
	 * Holster" no "leather belt". Never the name's first word, where a brand
	 * goes ("Guardian Pepper Spray"). A keyword with any of them says what
	 * the product is.
	 *
	 * @since 2.18.0
	 * @param string $title Product name.
	 * @return string[] What it is first; none when the name does not say.
	 */
	public static function product_heads( string $title ): array {
		static $memo = array();
		if ( isset( $memo[ $title ] ) ) {
			return $memo[ $title ];
		}
		if ( count( $memo ) > 200 ) {
			$memo = array();
		}
		$t = html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// One space between words first: a long run of spaces makes the
		// patterns below slow.
		$t = trim( (string) preg_replace( '/\s+/u', ' ', function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 300 ) : substr( $t, 0, 300 ) ) );
		// A book: its author's name, after a dash, is no kind of thing.
		$book = (bool) preg_match( '/\b(?:paperback|hardcover|hardback|softcover|novel|autobiography|memoir|biography|isbn|ebook)\b|\bby (?-i:\p{Lu})/iu', $t );
		$t    = trim( (string) preg_replace( '/\s*[(\[][^)\]]*[)\]]/u', ' ', $t ) );
		// A line's own name in quotes ("Surf's Up") is part of the name.
		$t     = trim( (string) preg_replace( '/["\x{201C}\x{201D}]/u', '', $t ) );
		$parts = array_values( array_filter( array_map( 'trim', (array) preg_split( '/\s+[\x{2013}\x{2014}|-]\s+|\s*:\s+/u', $t ) ) ) );
		// A size or an amount ("500ml", "12V", "7Ah", "1200 Lumens", "21
		// inch", "Size 9", "SPF 50"), a colour or what it is made of ("Black",
		// "Stainless Steel", "Leather"): never what the product is.
		$size = '/^(?:\d[\d.,]*\+?\s*(?:x\s*\d+\s*)?(?:ml|l|lt|ltr|g|gr|kg|mg|cm|mm|m|oz|lb|pack|pk|pcs?|pieces?|pce|sheets?|rolls?|ply|inch|inches|in|ft|ah|mah|v|w|kw|kva|lm|lumens?|gb|tb|mb|mbps|ghz|hz|watts?|volts?|amps?|litres?|liters?|metres?|meters?|pairs?|ct|years?|yrs?)?|x\s*\d+|(?:small|medium|large|xl|xxl|xs|mini|maxi|jumbo|single|double|twin|family|regular|size|inch|inches|lumens?|watts?|volts?|litres?|liters?|ml|kg|spf|pack|piece|pieces|black|white|red|blue|green|yellow|pink|purple|orange|grey|gray|brown|navy|khaki|olive|tan|coyote|camo|multicam|silver|gold|beige|cream|titanium|graphite|midnight|starlight|charcoal|ivory|platinum|leather|nylon|steel|stainless|cotton|wood|wooden|plastic|metal|aluminium|aluminum|canvas|silicone|rubber|polyester|wool|denim|bamboo|glass|ceramic))$/iu';
		// Which one, never what it is: a flavour or scent, a pattern, a finish,
		// a roast, an edition or a licence ("Grape", "Grey Elephant", "Black
		// Chrome", "Medium Roast", "Soprano", "Lifetime Licence"). Taken off
		// the end of a part after a dash, and off the name itself only where
		// at least two words are left ("Organic Rooibos" is rooibos).
		$variant = '/^(?:grape|strawberry|vanilla|chocolate|rooibos|lavender|bubblegum|chamomile|mint|peppermint|coconut|citrus|lemon|honey|berry|apple|watermelon|elephant|dinosaur|unicorn|giraffe|chrome|matte|gloss|glossy|satin|roast|dark|stream|edition|version|lifetime|licence|license|subscription|pro|plus|lite|kids|adults?|soprano|alto|tenor|bass|niv|kjv|esv|grade|ages?|max|ultra|natural|buttermilk|original|recipe|classic|plain|salted|unsalted|spicy|mild|smoked|sweet|bbq|barbecue|cheddar|chilli|dcp|co2|abc|led|lcd|oled|hd|fhd|uhd)$/iu';
		// A model number ("TW-200", "YRS-24B", "WR3000"): a name, not a kind.
		$model = '/^(?=.*\d)(?=.*\p{L})[\p{L}\p{N}-]+$/u';
		$heads = array();
		for ( $i = count( $parts ) - 1; $i >= 0; $i-- ) {
			$raw = (string) $parts[ $i ];
			// Which one, or how it comes: ages 7 to 12, size 9, a 4 button
			// remote, a 2 pack, a full kit. Or the rule it meets ("First Aid
			// Kit – Regulation 7 Factory"), or the brand it fits ("Gate
			// Remote 4 Button – Centurion Nova").
			if ( $i > 0 && preg_match( '/^(?:(?:ages?|for\s+ages|size|grade)\b|\d+\s*(?:pack|pk|pcs|pieces?|buttons?|pairs?|seater)$|(?:full|complete|starter|basic|deluxe|value|combo)?\s*(?:kit|set|combo|bundle|pack)$|(?:regulation|reg\.?|sabs|sans|nrcs|iso|class|grade)\s*\d)/iu', $raw ) ) {
				continue;
			}
			if ( $i > 0 && class_exists( 'DFSEO_Brain' ) && isset( DFSEO_Brain::KNOWN_CASE[ strtolower( (string) strtok( $raw, ' ' ) ) ] ) ) {
				continue;
			}
			// What it is like, after a dash: "Sealed Lead Acid", "SABS
			// Approved", "Natural Titanium"; or a book's author ("Long Walk to
			// Freedom – Nelson Mandela") (2.18.0).
			if ( $i > 0 && ( preg_match( '/^(?:sealed|approved|certified|genuine|original|refurbished|natural|used|boxed|official|imported|local|proudly)\b|\b(?:approved|certified|compliant|rated|registered|tested|guaranteed)$/iu', $raw ) || ( $book && preg_match( '/^(?-i:\p{Lu}\p{Ll}+)(?: (?:van|de|du|le|la|von|der) )?(?: (?-i:\p{Lu})[\p{Ll}\'\x{2019}-]+){1,2}$/u', $raw ) ) ) ) {
				continue;
			}
			// What it is comes before "for", "with", "in"…: "Bubble Bath for
			// Kids", "Hand Cuffs with Two Keys", "Holster for Glock 17".
			$chunks = (array) preg_split( '/\s+(for|with|in|by|from|of|to|and|&|\+)\s+/iu', $raw, -1, PREG_SPLIT_DELIM_CAPTURE );
			$part   = trim( (string) $chunks[0] );
			$cut    = count( $chunks ) > 1;
			$words  = DFSEO_AI_Lang::words( strtolower( $part ) );
			// A size ("500ml"), one word after the name ("Red", "Cherry"), or a
			// list of what is in it ("Achey Goo & Chill Feet", "Soprano, Pink").
			if ( ! $words || preg_match( $size, $part ) || ( $i > 0 && 1 === count( $words ) ) || ( $i > 0 && preg_match( '/&|,|\band\b|\+/u', $raw ) ) ) {
				continue;
			}
			$words = self::product_words( $words, $size, $variant, $model, $i > 0 );
			// One word before "for" says what it is ("Holster for Glock 17"),
			// and so does a name of one word ("Handcuffs Chain Type").
			if ( ! $words || ( count( $words ) < 2 && $i > 0 && ! $cut ) ) {
				continue;
			}
			$n       = count( $words );
			$heads[] = (string) $words[ $n - 1 ];
			// A thing named with a verb and its particle: "ride on" in "Kids
			// Electric Ride On Car", "roll on" in "Roll On Deodorant" (2.18.0).
			$heads = array_merge( $heads, self::phrasal_heads( $raw, (string) $words[ $n - 1 ] ) );
			// The words before the form it comes in say what it is too: "bite"
			// and "insect" in "Insect Bite Gel", "motor" and "gate" in "Gate
			// Motor Kit". Not a word before another form: in "Pepper Spray
			// Gel" the spray is what the pepper names ("guardian pepper" is
			// no kind of thing).
			$form = '/^(?:gels?|lotions?|creams?|sprays?|sticks?|kits?|sets?|system|books?|box|boxes|packs?|bundles?|refills?|capsules|tablets|powder|oils?|foam|liquid|wash|bars?|tubes?|bottles?|bags|sachets|drops|serum|balm|wipes|pods|combo)$/';
			if ( preg_match( $form, (string) $words[ $n - 1 ] ) ) {
				for ( $k = $n - 2; $k >= 1 && $k >= $n - 3; $k-- ) {
					if ( $k < $n - 2 && preg_match( $form, (string) $words[ $k + 1 ] ) ) {
						continue;
					}
					$heads[] = (string) $words[ $k ];
				}
			}
			// "Shampoo & Body Wash": two things, each what it is.
			if ( $cut && in_array( strtolower( (string) $chunks[1] ), array( '&', 'and', '+' ), true ) ) {
				$more = self::product_words( DFSEO_AI_Lang::words( strtolower( (string) ( $chunks[2] ?? '' ) ) ), $size, $variant, $model, false );
				if ( $more && count( $more ) <= 3 ) {
					$heads[] = (string) end( $more );
					$heads   = array_merge( $heads, self::phrasal_heads( (string) ( $chunks[2] ?? '' ), (string) end( $more ) ) );
				}
			}
			break;
		}
		$memo[ $title ] = array_values( array_unique( $heads ) );
		return $memo[ $title ];
	}

	/**
	 * The verb of a thing named with a verb and its particle, right before
	 * what it is (2.18.0): "ride" for "Ride On Car", "roll" for "Roll On
	 * Deodorant", "plug" for "Plug In Air Freshener".
	 *
	 * @since 2.18.0
	 * @param string $text Part of a product's name.
	 * @param string $head What it is.
	 * @return string[]
	 */
	private static function phrasal_heads( string $text, string $head ): array {
		if ( preg_match( '/(?<![\p{L}\p{N}])(\p{L}+)\s+(on|in|up|off)\s+' . preg_quote( $head, '/' ) . '(?![\p{L}\p{N}])/iu', $text, $m ) && DFSEO_AI_Lang::is_phrasal( strtolower( $m[1] ), strtolower( $m[2] ) ) ) {
			return array( strtolower( $m[1] ) );
		}
		return array();
	}

	/**
	 * A product name's words without what comes after what it is: sizes,
	 * model numbers and small words, which one ("Grape"), and "Chain Type".
	 *
	 * @param string[] $words   Words.
	 * @param string   $size    Pattern of sizes and colours.
	 * @param string   $variant Pattern of variants.
	 * @param string   $model   Pattern of model numbers.
	 * @param bool     $after   A part after a dash.
	 * @return string[]
	 */
	private static function product_words( array $words, string $size, string $variant, string $model, bool $after ): array {
		while ( $words ) {
			$e    = (string) end( $words );
			$prev = (string) ( $words[ count( $words ) - 2 ] ?? '' );
			if ( preg_match( $size, $e ) || preg_match( $model, $e ) || DFSEO_AI_Lang::is_closed( $e ) || ( ( $after || count( $words ) > 2 ) && preg_match( $variant, $e ) ) ) {
				array_pop( $words );
				// "Starter Pack", "Value Pack": which pack, not what it is.
				if ( 'pack' === $e && count( $words ) > 1 && preg_match( '/^(?:starter|full|complete|basic|deluxe|value|combo|gift|family|party|mega|super|bulk|trial|travel|twin|triple|multi)$/', (string) end( $words ) ) ) {
					array_pop( $words );
				}
				continue;
			}
			// How it comes, after an amount: "Lotion SPF 50 Pump", "Gel 500ml
			// Tube"; how many it has: "Gate Remote 4 Button"; a phone's "Dual
			// SIM"; a book's "Large Print Hardcover".
			if ( '' !== $prev && preg_match( $size, $prev ) && preg_match( '/^(?:pump|dispenser|tube|tub|jar|bottle|sachet|pouch|refill|buttons?|channels?|ports?|pieces?|pcs|seater|burners?|gang|way|pin|bays?|slots?)$/', $e ) ) {
				array_pop( $words );
				continue;
			}
			if ( preg_match( '/^(?:dual|single|triple|twin)$/', $prev ) && preg_match( '/^(?:sim|esim|sims)$/', $e ) ) {
				array_pop( $words );
				array_pop( $words );
				continue;
			}
			if ( count( $words ) > 1 && ( preg_match( '/^(?:hardcover|hardback|paperback|softcover|ebook|e-book|audiobook)$/', $e ) || ( 'print' === $e && preg_match( '/^(?:large|giant|big|standard)$/', $prev ) ) ) ) {
				array_pop( $words );
				continue;
			}
			// "Chain Type", "Classic Style": which kind.
			if ( count( $words ) > 2 && preg_match( '/^(?:type|style|series|model|range|collection|design)$/', $e ) ) {
				array_pop( $words );
				array_pop( $words );
				continue;
			}
			break;
		}
		// Never a size, a model number or a small word inside what it is.
		return array_values(
			array_filter(
				$words,
				static function ( $w ) use ( $size, $model ) {
					return ! preg_match( $size, (string) $w ) && ! preg_match( $model, (string) $w ) && ! DFSEO_AI_Lang::is_closed( (string) $w );
				}
			)
		);
	}

	/**
	 * The name a title leads with, as people search it: "dadsfam live chat"
	 * from "DadsFam Live Chat: Free Self-Hosted Live Chat…", "anydesk not
	 * working on cachyos" from "AnyDesk Not Working on CachyOS? The Wayland
	 * Error Fix [SOLVED]", "install microsoft edge on cachyos" from "How to
	 * Install Microsoft Edge on CachyOS (The Easy Way)". '' when the title
	 * leads with no such name: a clause ("WordPress 7.1 Is Out"), one long
	 * sentence, or words the page itself never says again (2.17.1).
	 *
	 * @param array $c Page context.
	 * @return string
	 */
	public static function title_head( array $c ): string {
		if ( ! $c['english'] || $c['utility'] || '' !== $c['site'] || 'home' === $c['kind'] ) {
			return '';
		}
		$t     = trim( (string) preg_replace( '/\s*[(\[][^)\]]*[)\]]\s*/u', ' ', DFSEO_AI_Lang::normal( $c['title'] ) ) );
		$howto = (bool) preg_match( '/^how\s+to\s+/i', $t );
		$parts = preg_split( '/\s*(?::|\?|\||!|\s[\x{2013}\x{2014}-]\s)\s*/u', $t, 2 );
		$head  = trim( (string) ( $parts[0] ?? '' ) );
		// "What Is a CDN?" leads with "CDN", not "a cdn"; "What Are the Signs
		// of a Hacked Site?" with "signs of a hacked site" (2.17.1).
		$head = trim( (string) preg_replace( '/^(?:(?:how\s+to|how\s+do\s+(?:i|you)|what\s+(?:is|are|was|were)|who\s+(?:is|are)|why\s+(?:is|are))\s+)?(?:(?:the|a|an)\s+)?/i', '', $head ) );
		if ( count( (array) $parts ) < 2 && ! $howto && str_word_count( $head ) > 4 ) {
			return ''; // One long sentence, not a name.
		}
		$low = strtolower( $head );
		$w   = DFSEO_AI_Lang::words( $low );
		if ( count( $w ) < 2 || count( $w ) > 6 || preg_match( '/[&,;]/', $low ) || preg_match( '/\b(?:is|are|was|were|has|have|had|will|can|could|should|would|does|do|did|be|been)\b/', $low ) ) {
			return '';
		}
		// Where the page sits in a series ("Part 2 — How Did I Become a
		// Doormat?"), not what it is about (2.17.4).
		if ( self::is_sequence_label( $low ) ) {
			return '';
		}
		if ( array_intersect( $w, array( 'you', 'your', 'yours', 'we', 'our', 'us', 'i', 'my', 'me', 'they', 'their', 'them', 'it', 'its' ) ) || DFSEO_AI_Lang::is_closed( (string) end( $w ) ) ) {
			return '';
		}
		$slots = DFSEO_AI_Lang::slots( $low, $c['lines'] );
		return $slots['n'] >= 2 ? $low : '';
	}

	/**
	 * Is a piece of a title only where the page sits in a series: "Part 2",
	 * "Episode 14", "Step 1", "Day 3", "Vol. II" (2.17.4)? Not a name that
	 * people search: "Stage 6", "Level 4", "Section 12J", "Chapter 11".
	 *
	 * @since 2.17.4
	 * @param string $s Words.
	 * @return bool
	 */
	public static function is_sequence_label( string $s ): bool {
		return (bool) preg_match( '/^\s*(?:part|episode|ep|step|day|week|month|volume|vol|lesson|module|session|round|book|season|edition|instalment|installment)\.?\s*(?:\d+[a-z]?|[ivx]{1,6}|one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve)(?:\s+of\s+(?:\d+|[ivx]{1,6}|one|two|three|four|five|six|seven|eight|nine|ten))?\s*$/iu', $s );
	}

	/**
	 * The keyword for a page people find by your name (Contact, About, the
	 * forum): "dadsfam contact", "about dadsfam". '' for any other page.
	 *
	 * @param array $c Page context.
	 * @return string
	 */
	public static function nav_keyword( array $c ): string {
		$brand = strtolower( trim( DFSEO_AI_Lang::normal( (string) self::site_style()['brand'] ) ) );
		$title = strtolower( trim( DFSEO_AI_Lang::normal( $c['title'] ) ) );
		if ( '' === $brand || $c['utility'] || 'page' !== $c['type'] || false !== strpos( $title, $brand ) ) {
			return '';
		}
		$word = '';
		if ( preg_match( '/^about(?:\s+us)?$/', $title ) ) {
			$word = 'about';
		} elseif ( preg_match( '/^(contact(?:\s+us)?|get in touch)$/', $title ) ) {
			$word = 'contact';
		} elseif ( preg_match( '/^(forum|community|faqs?|help|support|help centre|help center|blog|news|shop|store|services|pricing|prices|our team|team|careers|jobs|portfolio|our work|testimonials|reviews|gallery|events|locations|find us|downloads|docs|documentation)$/', $title ) ) {
			$word = (string) preg_replace( '/^our\s+/', '', $title );
		}
		if ( '' === $word ) {
			return '';
		}
		// A name that already says it ("DadsFam Forum" on its page "Forum"):
		// "dadsfam forum forum" says nothing more. The name alone is the
		// front page's to have (2.17.4).
		$own = DFSEO_AI_Lang::stems_of( $word );
		if ( $own && ! array_diff_key( array_flip( $own ), array_flip( DFSEO_AI_Lang::stems_of( $brand ) ) ) ) {
			return '';
		}
		return 'about' === $word ? 'about ' . $brand : $brand . ' ' . $word;
	}

	/**
	 * The page's own SEO score with a focus keyword and with none (2.17.3).
	 * A keyword the page never uses fails every keyword check, where no
	 * keyword at all counts half: "ray tac contact" on a Contact page that
	 * never says it took 11 points off.
	 *
	 * @since 2.17.3
	 * @param WP_Post $post   The page.
	 * @param string  $phrase The keyword.
	 * @return array{with:int,without:int}|null Null when the checks are not loaded.
	 */
	public static function keyword_score( WP_Post $post, string $phrase ): ?array {
		$an = class_exists( 'DFSEO_Core' ) && isset( DFSEO_Core::instance()->analysis ) ? DFSEO_Core::instance()->analysis : null;
		if ( ! $an || '' === trim( $phrase ) ) {
			return null;
		}
		$over = array( 'no_fetch' => true );
		foreach ( self::$state[ (int) $post->ID ] ?? array() as $k => $v ) {
			$over[ $k ] = $v; // The editor's unsaved fields, named as the analysis takes them.
		}
		$with = $an->analyse_post( (int) $post->ID, array_merge( $over, array( 'focus_keyword' => $phrase ) ) );
		// Without it, every keyword check counts half: the same sum the
		// analysis makes, from the one run.
		$weights = 0.0;
		$scores  = 0.0;
		foreach ( (array) ( $with['checks'] ?? array() ) as $id => $chk ) {
			$weights += (float) ( $chk['weight'] ?? 0 );
			$scores  += in_array( (string) $id, DFSEO_Analysis::KEYWORD_CHECKS, true ) ? 0.5 * (float) ( $chk['weight'] ?? 0 ) : (float) ( $chk['score'] ?? 0 );
		}
		return array(
			'with'    => (int) ( $with['seo_score'] ?? 0 ),
			'without' => $weights > 0 ? max( 0, min( 100, (int) round( ( $scores / $weights ) * 100 ) ) ) : 0,
		);
	}

	/**
	 * Whether a keyword made from your name ("dadsfam contact", or your name
	 * on the front page) is one the page itself uses (2.17.3): setting it
	 * keeps the page's score where it is or raises it. Contact and Shop
	 * pages that never say "Ray Tac contact" or "Ray Tac shop" lost 11
	 * points each to it.
	 *
	 * @since 2.17.3
	 * @param WP_Post $post   The page.
	 * @param string  $phrase The keyword.
	 * @return bool
	 */
	public static function name_keyword_fits( WP_Post $post, string $phrase ): bool {
		$s = self::keyword_score( $post, $phrase );
		if ( null !== $s ) {
			return $s['with'] >= $s['without'];
		}
		// Without the checks: the page's title and its text both use it.
		if ( ! class_exists( 'DFSEO_Analysis' ) ) {
			return false;
		}
		$c = self::page( $post );
		return DFSEO_Analysis::kw_match( $c['title'], $phrase ) > 0 && DFSEO_Analysis::kw_match( $c['text'], $phrase ) > 0;
	}

	/**
	 * A title as people would search it: its main clause, without "your",
	 * "a" or "the", a leading "-ing" verb in its plain form, and without the
	 * words titles add that searches leave out ("explained", "matters",
	 * "step by step"). "Moving Your Website to a New Host" becomes "move
	 * website to new host"; "Off-site Backups Explained", "off-site
	 * backups". '' when that is not two to six words.
	 *
	 * @param string $title     Title.
	 * @param bool    $task_only Only for a title that starts with an "-ing" verb.
	 * @return string
	 */
	public static function title_keyword( string $title, bool $task_only = false ): string {
		$main = (string) preg_split( '/\s*(?::|\||\(|\?|!|\s[\x{2013}\x{2014}-]\s)\s*/u', DFSEO_AI_Lang::normal( $title ), 2 )[0];
		$main = (string) preg_replace( '/^(?:how\s+to|how\s+do\s+(?:i|you)|what\s+(?:is|are)|why|when|where)\s+/i', '', $main );
		$main = (string) preg_replace( '/\s+(?:in|for)\s+(?:19|20)\d{2}$/', '', $main );
		$main = (string) preg_replace( '/\s+(?:explained|matters?|is important|are important|made easy|step[\s-]by[\s-]step|for beginners|in a nutshell|101)$/i', '', $main );
		if ( preg_match( '/^(?:do|does|did|is|are|was|were|can|could|should|will|would|has|have)\s/i', $main ) ) {
			return ''; // "Why Do My Emails Go to Spam?": a question, not a keyword.
		}
		$raw   = DFSEO_AI_Lang::words( $main );
		$small = array( 'your', 'our', 'my', 'their', 'his', 'her', 'its', 'a', 'an', 'the' );
		// "Moving your website": a verb with its object, said as people search.
		$verb = isset( $raw[0], $raw[1], self::GERUNDS[ $raw[0] ] ) && ( in_array( $raw[1], $small, true ) || in_array( $raw[1], array( 'up', 'with', 'out' ), true ) );
		if ( $task_only && ! $verb ) {
			return '';
		}
		$keep = array();
		foreach ( $raw as $i => $w ) {
			if ( in_array( $w, $small, true ) ) {
				continue;
			}
			$keep[] = 0 === $i && $verb ? self::GERUNDS[ $w ] : $w;
		}
		$n = count( $keep );
		if ( $n < 2 || $n > 6 || DFSEO_Brain_Text::is_stop( (string) end( $keep ) ) || self::is_sequence_label( implode( ' ', $keep ) ) ) {
			return ''; // Nor "part 2" out of "Part 2 — How Did I…" (2.17.4).
		}
		return implode( ' ', $keep );
	}

	/**
	 * The clauses of a text (split at punctuation), lower case, as words.
	 *
	 * @param string $text Text.
	 * @return string[] Space-padded clauses.
	 */
	private static function clauses( string $text ): array {
		$out = array();
		foreach ( preg_split( '/[.!?;:,()\n\x{2013}\x{2014}|]+/u', $text ) as $part ) {
			$w = DFSEO_AI_Lang::words( (string) $part );
			if ( $w ) {
				$out[] = ' ' . implode( ' ', $w ) . ' ';
			}
		}
		return $out;
	}

	/**
	 * Would a person type this into Google? Two to five words, a thing (not
	 * half a sentence), no "we" or "your", inside one clause of the page.
	 *
	 * @param string   $phrase  Lower-case phrase.
	 * @param string[] $clauses Clauses of the page.
	 * @param int      $max     Most words (a real search can be longer).
	 * @return bool
	 */
	public static function is_search_like( string $phrase, array $clauses = array(), int $max = 6 ): bool {
		$w = DFSEO_AI_Lang::words( $phrase );
		$n = count( $w );
		if ( $n < 2 || $n > $max ) {
			return false;
		}
		if ( DFSEO_Brain_Text::is_stop( $w[0] ) && ! in_array( $w[0], self::ASKS, true ) ) {
			return false;
		}
		if ( DFSEO_Brain_Text::is_stop( $w[ $n - 1 ] ) ) {
			return false;
		}
		foreach ( $w as $word ) {
			if ( in_array( $word, self::PRONOUNS, true ) ) {
				return false;
			}
		}
		$weak = 0;
		foreach ( $w as $word ) {
			if ( DFSEO_AI_Mind::weak_phrase( $word ) ) {
				++$weak;
			}
		}
		if ( $weak >= $n ) {
			return false;
		}
		// Half a sentence: a verb in the middle that is not a task ("plugin
		// keeps copies", "site is backed").
		for ( $i = 1; $i < $n - 1; $i++ ) {
			if ( in_array( $w[ $i ], array( 'is', 'are', 'was', 'were', 'has', 'have', 'had', 'will', 'can', 'keeps', 'makes', 'gets', 'means', 'lets' ), true ) ) {
				return false;
			}
		}
		if ( $clauses ) {
			$needle = ' ' . implode( ' ', $w ) . ' ';
			foreach ( $clauses as $cl ) {
				if ( false !== strpos( $cl, $needle ) ) {
					return true;
				}
			}
			// Searches can join words the page keeps apart ("hosting cape town").
			return false;
		}
		return true;
	}

	/**
	 * Focus keywords other pages use.
	 *
	 * @param int $post_id This page.
	 * @return array<string,int>
	 */
	private static function taken_keywords( int $post_id ): array {
		static $all = null;
		if ( null === $all ) {
			global $wpdb;
			$all  = array();
			$rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_dfseo_focus_keyword' AND meta_value <> '' LIMIT 5000" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one read per request.
			foreach ( (array) $rows as $r ) {
				$all[ DFSEO_Analysis::normalise_text( (string) $r->meta_value ) ] = (int) $r->post_id;
			}
			// What another page's title is about is that page's, too (2.17.0):
			// "off-site backups" belongs to "Off-site Backups Explained", not
			// to the page on WordPress backups that mentions it.
			$types = class_exists( 'DFSEO_Brain' ) ? DFSEO_Brain::post_types() : array( 'post', 'page' );
			if ( $types ) {
				$in     = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
				$sql    = "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) ORDER BY ID DESC LIMIT 2000";
				$titles = $wpdb->get_results( $wpdb->prepare( $sql, $types ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- one read per request; $in is only %s placeholders, prepared here.
				foreach ( (array) $titles as $r ) {
					$k = self::title_keyword( html_entity_decode( wp_strip_all_tags( (string) $r->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					if ( '' !== $k && ! isset( $all[ $k ] ) ) {
						$all[ $k ] = (int) $r->ID;
					}
				}
			}
		}
		return array_filter(
			$all,
			static function ( $pid ) use ( $post_id ) {
				return $pid !== $post_id;
			}
		);
	}

	/**
	 * The questions people ask that this page could answer: ones Google
	 * already shows it for, its own headings asked as questions, and the
	 * questions people usually ask about its topic, only where the page
	 * gives the kind of answer each needs. Each says whether the page
	 * answers it, and with what.
	 *
	 * @param WP_Post $post The page.
	 * @param int     $n    How many.
	 * @return array[] Each: question, from (search|page|idea), answered, impressions, answer.
	 */
	public static function questions( WP_Post $post, int $n = 6 ): array {
		$c = self::page( $post );
		if ( $c['utility'] || 'home' === $c['kind'] ) {
			return array();
		}
		$topic = self::topic_np( $c );
		$out   = array();
		$seen  = array();
		$push  = static function ( string $q, string $from, int $impr = 0, string $answer = '' ) use ( &$out, &$seen, $c ) {
			$q   = DFSEO_AI_Lang::respell( trim( $q ) );
			$key = DFSEO_AI_Lang::question_key( $q );
			if ( '' === $q || '' === $key || isset( $seen[ $key ] ) ) {
				return;
			}
			$aspect = DFSEO_AI_Lang::aspect( $q );
			if ( '' === $answer ) {
				$a      = self::best_answer( $q, $c );
				$answer = $a && ( 'idea' !== $from || 'define' !== $aspect || 'definition' === $a['from'] || 'product' === $c['kind'] ) ? $a['text'] : '';
			}
			if ( 'idea' === $from ) {
				if ( '' === $answer && 'define' !== $aspect ) {
					return; // An idea the page has no answer for is a guess, not a gap.
				}
				$mine = array_flip( DFSEO_AI_Lang::stems_of( $q ) );
				foreach ( $out as $o ) {
					if ( DFSEO_AI_Lang::aspect( $o['question'] ) === $aspect && array_intersect_key( array_flip( DFSEO_AI_Lang::stems_of( $o['question'] ) ), $mine ) ) {
						return; // The page already asks it ("How much does a website cost?").
					}
				}
			}
			$seen[ $key ] = true;
			$out[]        = array(
				'question'    => $q,
				'from'        => $from,
				'answered'    => '' !== $answer,
				'impressions' => $impr,
				'answer'      => $answer,
			);
		};
		foreach ( $c['queries'] as $q ) {
			if ( self::is_question_query( (string) $q['query'] ) ) {
				$push( self::query_question( (string) $q['query'], $c ), 'search', (int) $q['impressions'] );
			}
		}
		foreach ( (array) $c['sections']['items'] as $s ) {
			$q = self::section_question( $s, $c, $topic );
			if ( '' !== $q ) {
				$push( $q, 'page', 0, self::answer_from( $s ) );
			}
		}
		foreach ( self::idea_questions( $c, $topic ) as $q ) {
			$push( $q, 'idea' );
		}
		// Searches it does not answer first (they are the work to do), then
		// the rest of the searches, its own headings, and ideas.
		usort(
			$out,
			static function ( $a, $b ) {
				$order = array(
					'search' => 0,
					'page'   => 1,
					'idea'   => 2,
				);
				$ka    = array( 'search' === $a['from'] && ! $a['answered'] ? 0 : 1, $order[ $a['from'] ], -$a['impressions'] );
				$kb    = array( 'search' === $b['from'] && ! $b['answered'] ? 0 : 1, $order[ $b['from'] ], -$b['impressions'] );
				return $ka <=> $kb;
			}
		);
		return array_slice( $out, 0, max( 1, $n ) );
	}

	/**
	 * A section's heading as a question that stands on its own, or '' (2.17.0).
	 * "Why choose us?" asks "Why choose DadsFam?"; a question about "we" or
	 * "our", or one that needs the page around it ("What should you do
	 * next?"), is no question for an FAQ or an answer engine.
	 *
	 * @param array  $s     Section (heading, text, list).
	 * @param array  $c     Page context.
	 * @param string $topic What the page is about.
	 * @return string
	 */
	private static function section_question( array $s, array $c, string $topic ): string {
		if ( ! $c['english'] ) {
			$h = trim( (string) $s['heading'] );
			return '?' === substr( $h, -1 ) ? $h : '';
		}
		$q = DFSEO_AI_Lang::to_question( (string) $s['heading'], $c['context'], $topic, (string) $s['text'] );
		// "Where does this fit…?", "What problem does this solve?": "this"
		// is the page, and the question means nothing without it (2.17.1).
		if ( '' === $q || preg_match( '/\b(?:we|our|ours)\b/i', $q ) || preg_match( '/\b(?:next|then|now|after that|first|instead)\?$/i', $q ) || preg_match( '/\b(?:does|do|is|was|can|will|did)\s+(?:this|that)\b(?!\s+(?:\p{L}+\s+)?(?:plugin|page|site|post|product|service|tool|feature|setting|option|one|kind|type))/iu', $q ) ) {
			return '';
		}
		if ( preg_match( '/\bus\?$/i', $q ) ) {
			$brand = (string) self::site_style()['brand'];
			return '' !== $brand ? (string) preg_replace( '/\bus\?$/i', $brand . '?', $q ) : '';
		}
		return $q;
	}

	/**
	 * Is a search a question ("how do i set up dkim", "what is dmarc")?
	 *
	 * @param string $query Search.
	 * @return bool
	 */
	private static function is_question_query( string $query ): bool {
		$words = DFSEO_AI_Lang::words( $query );
		return count( $words ) >= 3 && in_array( $words[0], self::ASKS, true );
	}

	/**
	 * A search written as the question it is: "how do i set up dkim for my
	 * domain" becomes "How do I set up DKIM for my domain?".
	 *
	 * @param string $query Search.
	 * @param array  $c     Page context.
	 * @return string
	 */
	public static function query_question( string $query, array $c ): string {
		$q = self::cased( rtrim( trim( $query ), '?' ), $c );
		$q = (string) preg_replace( '/(?<![\p{L}])i(?![\p{L}\'])/u', 'I', $q );
		return DFSEO_AI_Lang::upper_first( $q ) . '?';
	}

	/**
	 * The questions people usually ask about what a page covers, chosen by
	 * what kind of page it is and what it says: "How much does it cost?"
	 * only where there is a price, "How long does it take?" only where
	 * there is a time, "What is it?" never for a service you sell or a page
	 * of questions. Only for pages in English.
	 *
	 * @param array  $c     Page context.
	 * @param string $topic What the page is about (topic_np()).
	 * @return string[]
	 */
	private static function idea_questions( array $c, string $topic ): array {
		if ( ! $c['english'] || $c['utility'] || '' !== $c['site'] || in_array( $c['kind'], array( 'home', 'news' ), true ) ) {
			return array();
		}
		$text  = ' ' . strtolower( $c['text'] ) . ' ';
		$price = (bool) array_filter(
			$c['facts'],
			static function ( $f ) {
				return (bool) preg_match( '/^(?:R|ZAR|US\$|\$|€|£)\s?\d/u', (string) $f );
			}
		);
		// A time for the thing itself: "Setting up business email takes about
		// fifteen minutes", not "a host that takes two days to answer".
		$timed = static function ( string $what ) use ( $c ): bool {
			$want = array_flip( array_slice( DFSEO_AI_Lang::stems_of( $what ), 0, 2 ) );
			foreach ( $c['prose'] as $sent ) {
				if ( DFSEO_AI_Lang::answers( 'time', $sent ) && array_intersect_key( array_flip( DFSEO_AI_Lang::stems_of( $sent ) ), $want ) ) {
					return true;
				}
			}
			return false;
		};
		$q     = array();
		if ( 'product' === $c['kind'] && '' !== $topic ) {
			$does = DFSEO_AI_Lang::is_plural( $topic ) ? 'do' : 'does';
			$q[]  = 'What ' . ( 'do' === $does ? 'are ' : 'is ' ) . $topic . '?';
			if ( '' !== (string) ( $c['product']['price'] ?? '' ) || $price ) {
				$q[] = 'How much ' . $does . ' ' . $topic . ' cost?';
			}
			if ( preg_match( '/\b(warranty|guarantee)\b/', $text ) ) {
				$q[] = ucfirst( $does ) . ' ' . $topic . ' come with a warranty?';
			}
			if ( preg_match( '/\bfree (delivery|shipping)\b/', $text ) ) {
				$q[] = ucfirst( $does ) . ' ' . $topic . ' come with free delivery?';
			}
			return $q;
		}
		if ( 'recipe' === $c['kind'] && '' !== $topic ) {
			// A dish: how to make it, how long it takes.
			$q[] = 'How do you make ' . $topic . '?';
			if ( $timed( $topic ) || preg_match( '/\b(?:takes?|bake|cook|roast|simmer)\b[^.]*\b\d+\s*(?:minutes?|hours?)\b/i', $c['text'] ) ) {
				$q[] = 'How long does it take to make ' . $topic . '?';
			}
			return $q;
		}
		if ( '' !== $c['task'] ) {
			$q[] = 'How do you ' . $c['task'] . '?';
			if ( $timed( $c['task'] ) ) {
				$q[] = 'How long does it take to ' . $c['task'] . '?';
			}
			if ( preg_match( '/\bfree\b/', $text ) ) {
				$q[] = 'Can you ' . $c['task'] . ' for free?';
			}
			if ( preg_match( '/\b(?:you(?:\'ll| will)? need (?:a|an|to|your|the)\b|before you (?:start|begin)\b|requirements?\b|what you need\b)/', $text ) ) {
				$q[] = 'What do you need to ' . $c['task'] . '?';
			}
			return $q;
		}
		if ( 'compare' === $c['kind'] && preg_match( '/^(.+?)\s+(?:vs\.?|versus)\s+(.+?)(?:[:?(]|$)/iu', $c['title'], $m ) ) {
			$a   = self::cased( trim( $m[1] ), $c );
			$b   = self::cased( trim( $m[2] ), $c );
			$q[] = 'What is the difference between ' . $a . ' and ' . $b . '?';
			$q[] = 'Which is better: ' . $a . ' or ' . $b . '?';
			return $q;
		}
		if ( '' === $topic ) {
			return $q;
		}
		$plural = DFSEO_AI_Lang::is_plural( $topic );
		$does   = $plural ? 'do' : 'does';
		$tw     = DFSEO_AI_Lang::words( $topic );
		$head   = (string) end( $tw );
		// A list page ("7 Best Beaches in Cape Town"): which ones.
		if ( 'list' === $c['kind'] ) {
			return array( 'What are the best ' . $topic . '?' );
		}
		// A list of things: "backup mistakes" asks for the most common ones.
		if ( in_array( $head, array( 'mistakes', 'errors', 'problems', 'issues', 'myths' ), true ) ) {
			return array( 'What are the most common ' . $topic . '?' );
		}
		// A page of questions or a guide is not a thing to define.
		$meta = in_array( $head, array( 'faq', 'faqs', 'questions', 'guide', 'guides', 'tips', 'ideas', 'ways', 'checklist', 'glossary', 'resources', 'overview', 'introduction', 'basics', 'news', 'update', 'updates' ), true );
		// A service in a place, or a service at all: what people ask before
		// they buy.
		$where = '';
		foreach ( self::places( $c ) as $pl ) {
			if ( false !== stripos( $c['title'] . ' ' . $c['keyword'], $pl ) ) {
				$where = self::cased( $pl, $c );
				break;
			}
		}
		if ( '' !== $where || $c['service'] ) {
			$in = '' !== $where ? ' in ' . $where : '';
			if ( $price ) {
				$q[] = 'How much ' . $does . ' ' . $topic . ' cost' . $in . '?';
			}
			if ( $timed( $topic ) ) {
				$q[] = 'How long ' . $does . ' ' . $topic . ' take?';
			}
			return $q;
		}
		if ( $meta ) {
			return $q;
		}
		$q[] = 'What ' . ( $plural ? 'are ' : 'is ' ) . self::with_page_article( $topic, $c ) . '?';
		$q[] = 'Why ' . $does . ' ' . self::with_page_article( $topic, $c ) . ' matter?';
		if ( $price ) {
			$q[] = 'How much ' . $does . ' ' . self::with_page_article( $topic, $c ) . ' cost?';
		}
		if ( preg_match( '/\b(benefits?|advantages?)\b/', $text ) ) {
			$q[] = 'What are the benefits of ' . $topic . '?';
		}
		return array_map( array( 'DFSEO_AI_Lang', 'tidy' ), $q );
	}

	/**
	 * A topic with the article the page itself uses for it: "Bobotie is a
	 * South African dish" asks "What is bobotie?", "An off-site backup is a
	 * copy…" asks "What is an off-site backup?".
	 *
	 * @param string $topic Topic (cased).
	 * @param array  $c     Page context.
	 * @return string
	 */
	private static function with_page_article( string $topic, array $c ): string {
		$words = DFSEO_AI_Lang::words( $topic );
		if ( ! $words || DFSEO_AI_Lang::is_plural( $topic ) ) {
			return $topic;
		}
		$np  = implode(
			'\s+',
			array_map(
				static function ( $w ) {
					return preg_quote( (string) $w, '/' );
				},
				$words
			)
		);
		$art = null;
		foreach ( array_slice( $c['prose'], 0, 40 ) as $sent ) {
			// "Bobotie is…": the page names it bare, as its subject.
			if ( preg_match( '/^' . $np . '\b/iu', $sent ) ) {
				return $topic;
			}
			if ( null === $art && preg_match( '/\b(a|an|the)\s+' . $np . '\b/iu', $sent, $m ) ) {
				$art = strtolower( (string) $m[1] );
			}
		}
		return 'the' === $art ? 'the ' . $topic : DFSEO_AI_Lang::with_article( $topic );
	}

	/**
	 * Does any search the page is found by have this intent?
	 *
	 * @param array  $c      Page context.
	 * @param string $intent Intent.
	 * @return bool
	 */
	private static function has_intent( array $c, string $intent ): bool {
		foreach ( $c['queries'] as $q ) {
			if ( $intent === $q['intent'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The topic a page is about, in a few words.
	 *
	 * @param array $c Page context.
	 * @return string
	 */
	public static function topic_of( array $c ): string {
		if ( '' !== $c['keyword'] ) {
			return $c['keyword'];
		}
		if ( '' !== $c['task'] ) {
			return $c['task'];
		}
		return ! empty( $c['concepts'][0]['name'] ) ? (string) $c['concepts'][0]['name'] : strtolower( $c['title'] );
	}

	// ─── Answers ────────────────────────────────────────────────────────────

	/**
	 * Questions and answers for an FAQ: each heading that asks something,
	 * answered by its own section (when the section gives that kind of
	 * answer); the page's own definition of what it is about; and questions
	 * people search that the page answers.
	 *
	 * @param WP_Post $post The page.
	 * @param int     $n    How many.
	 * @return array[] Each: question, answer, from (section|definition|search|idea).
	 */
	public static function faqs( WP_Post $post, int $n = 6 ): array {
		$c = self::page( $post );
		if ( $c['utility'] || 'home' === $c['kind'] ) {
			return array();
		}
		$topic = self::topic_np( $c );
		$out   = array();
		$seen  = array();
		$push  = static function ( string $q, string $a, string $from ) use ( &$out, &$seen ) {
			$key = DFSEO_AI_Lang::question_key( $q );
			$a   = trim( $a );
			if ( '' === $q || '' === $a || '' === $key || isset( $seen[ $key ] ) || str_word_count( $a ) < ( 'idea' === $from ? 3 : 8 ) ) {
				return;
			}
			$seen[ $key ] = true;
			$out[]        = array(
				'question' => $q,
				'answer'   => $a,
				'from'     => $from,
			);
		};
		foreach ( (array) $c['sections']['items'] as $s ) {
			if ( ! $c['english'] ) {
				// Another language: only headings that already ask.
				if ( '?' === substr( trim( (string) $s['heading'] ), -1 ) ) {
					$push( trim( (string) $s['heading'] ), self::answer_from( $s ), 'section' );
				}
				continue;
			}
			$q = self::section_question( $s, $c, $topic );
			if ( '' === $q || ! DFSEO_AI_Lang::answers( DFSEO_AI_Lang::aspect( $q ), $s['text'] . ' ' . implode( '. ', (array) $s['list'] ), count( (array) $s['list'] ) ) ) {
				continue;
			}
			$push( $q, self::answer_from( $s ), 'section' );
		}
		if ( ! $c['english'] ) {
			return array_slice( $out, 0, max( 1, $n ) );
		}
		// What the page is about, in its own words.
		if ( '' !== $topic && ! in_array( $c['kind'], array( 'product', 'howto' ), true ) ) {
			$q = 'What ' . ( DFSEO_AI_Lang::is_plural( $topic ) ? 'are ' : 'is ' ) . self::with_page_article( $topic, $c ) . '?';
			$a = self::best_answer( $q, $c );
			if ( $a && 'definition' === $a['from'] ) {
				$push( $q, $a['text'], 'definition' );
			}
		}
		// Other things the opening defines ("Hosting backups are a safety
		// net for the host…").
		foreach ( array_slice( $c['prose'], 0, 12 ) as $sent ) {
			$def = self::definition_in( $sent );
			if ( $def && DFSEO_AI_Lang::key( $def[0] ) !== DFSEO_AI_Lang::key( $topic ) ) {
				$x = self::cased( $def[0], $c );
				$x = 'the' === $def[2] ? 'the ' . $x : ( '' !== $def[2] ? DFSEO_AI_Lang::with_article( $x ) : $x );
				$push( 'What ' . $def[1] . ' ' . $x . '?', $sent, 'definition' );
			}
		}
		foreach ( $c['queries'] as $q ) {
			if ( ! self::is_question_query( (string) $q['query'] ) ) {
				continue;
			}
			$question = self::query_question( (string) $q['query'], $c );
			$a        = self::best_answer( $question, $c );
			if ( $a ) {
				$push( $question, $a['text'], 'search' );
			}
		}
		// What people ask before they buy (price, time, warranty), where the
		// page answers it.
		foreach ( self::idea_questions( $c, $topic ) as $q ) {
			$aspect = DFSEO_AI_Lang::aspect( $q );
			if ( ! in_array( $aspect, array( 'cost', 'time', 'yesno', 'need', 'steps' ), true ) ) {
				continue;
			}
			// Never a question the page already asks in other words.
			$mine = array_flip( DFSEO_AI_Lang::stems_of( $q ) );
			foreach ( $out as $o ) {
				if ( DFSEO_AI_Lang::aspect( $o['question'] ) === $aspect && array_intersect_key( array_flip( DFSEO_AI_Lang::stems_of( $o['question'] ) ), $mine ) ) {
					continue 2;
				}
			}
			$a = self::best_answer( $q, $c );
			if ( $a ) {
				$push( $q, $a['text'], 'idea' );
			}
		}
		return array_slice( $out, 0, max( 1, $n ) );
	}

	/**
	 * What a sentence defines, when it opens by saying what something is
	 * ("Hosting backups are a safety net…"): [the thing, "is" or "are"].
	 *
	 * @param string $s Sentence.
	 * @return array{0:string,1:string,2:string}|null [thing, "is" or "are", "the" or ''].
	 */
	private static function definition_in( string $s ): ?array {
		if ( ! preg_match( '/^(?:(an?|the)\s+)?([\p{L}][\p{L}\s\'-]{1,40}?)\s+(is|are)\s+(?:an?|the|one|when|how|what)\b/iu', DFSEO_AI_Lang::normal( $s ), $m ) ) {
			return null;
		}
		$thing = trim( (string) $m[2] );
		$words = DFSEO_AI_Lang::words( $thing );
		if ( ! $words || count( $words ) > 4 || ! DFSEO_AI_Lang::is_thing( $thing ) || 'ing' === DFSEO_AI_Lang::verb_form( $words[0] )[1] || in_array( $words[0], self::PRONOUNS, true ) ) {
			return null;
		}
		return array( $thing, strtolower( (string) $m[3] ), strtolower( (string) $m[1] ) );
	}

	/**
	 * The answer a section gives: its opening sentences (25–60 words), or
	 * its list, said in one go. A short "Yes." or "No." that opens the
	 * section stays: it is the answer.
	 *
	 * @param array $s Section.
	 * @return string
	 */
	public static function answer_from( array $s ): string {
		$text  = (string) $s['text'];
		$sents = DFSEO_AI_Lang::sentences( $text, 4 );
		$items = array_values( array_filter( array_map( 'trim', (array) $s['list'] ) ) );
		$out   = '';
		if ( preg_match( '/^\s*((?:yes|no|usually|sometimes|not always|always|it depends|rarely|never)\b[^.!?]{0,20}[.!?])/i', $text, $m ) ) {
			$out = trim( (string) $m[1] );
		}
		foreach ( $sents as $sent ) {
			$sent = self::clean_sentence( $sent );
			if ( '' !== $out && 0 === strpos( $sent, $out ) ) {
				$sent = trim( substr( $sent, strlen( $out ) ) );
			}
			if ( '' === $sent || ( '' === $out && str_word_count( $sent ) < 5 ) ) {
				continue;
			}
			// After "…which one you are dealing with:" comes a list; what
			// follows the list ("Those are treated separately below", "That
			// last point…") needs it, so the answer stops (2.17.1).
			if ( '' !== $out && ( ':' === substr( $out, -1 ) || self::points_back( $sent ) || preg_match( '/\b(?:below|above|that last|this last|the last point|those points|these points)\b/i', $sent ) ) ) {
				break;
			}
			$try = '' === $out ? $sent : $out . ' ' . $sent;
			if ( str_word_count( $try ) > 60 && '' !== $out ) {
				break;
			}
			$out = $try;
			if ( str_word_count( $out ) >= 25 ) {
				break;
			}
		}
		if ( count( $items ) >= 2 && ( str_word_count( $out ) < 20 || ':' === substr( trim( $out ), -1 ) ) ) {
			$short = array();
			foreach ( array_slice( $items, 0, 6 ) as $it ) {
				// Each item whole, or by its name before the dash: never cut
				// off ("… and grab the Linux.") (2.17.1).
				$one = self::item_short( (string) $it, 70 );
				if ( '' !== $one ) {
					$short[] = DFSEO_AI_Lang::lower_first( $one, $s['text'] );
				}
			}
			if ( count( $short ) >= 2 ) {
				$last = array_pop( $short );
				$list = implode( ', ', $short ) . ' ' . __( 'and', 'dadsfam-seo' ) . ' ' . $last;
				$out  = trim( ( '' !== $out ? rtrim( $out, ':' ) . ( preg_match( '/[.!?]$/', $out ) ? ' ' : ': ' ) : '' ) . DFSEO_AI_Lang::upper_first( $list ) . '.' );
			}
		}
		// An answer that only announces what follows ("Two easy routes:")
		// answers nothing.
		$out = trim( $out );
		while ( '' !== $out && ':' === substr( $out, -1 ) ) {
			$cut = (array) preg_split( '/(?<=[.!?])\s+(?=[^.!?]*$)/u', $out );
			$out = count( $cut ) > 1 ? trim( (string) $cut[0] ) : '';
		}
		return $out;
	}

	/**
	 * The best answer the page gives to a question, of the kind the question
	 * wants: the section that asks it, the steps of a how-to, the page's own
	 * definition, one case after another ("shops every day, blogs…"), or the
	 * passage that says it best. Null when the page does not answer it.
	 *
	 * @param string $q Question.
	 * @param array  $c Page context.
	 * @return array{text:string,from:string,score:float}|null
	 */
	public static function best_answer( string $q, array $c ): ?array {
		$aspect = DFSEO_AI_Lang::aspect( $q );
		// Where is the page's to say ("… in Cape Town"): not a word the
		// answer has to repeat.
		$where = array();
		foreach ( array_keys( self::place_words( $c ) ) as $w ) {
			$where[ DFSEO_AI_Lang::stem( $w ) ] = true;
		}
		$need = array_values(
			array_filter(
				self::question_stems( $q ),
				static function ( $st ) use ( $where ) {
					return ! isset( $where[ $st ] );
				}
			)
		);
		if ( ! $need ) {
			return null;
		}
		// "How long does it take to choose a web host?" wants the time it
		// takes to choose, so the answer must say "choose".
		$must = '';
		if ( 'time' === $aspect && preg_match( '/\btake\s+to\s+([\p{L}]+)/iu', $q, $tm ) && ! in_array( strtolower( $tm[1] ), array( 'make', 'do', 'get', 'have', 'go', 'be', 'see' ), true ) ) {
			$must = DFSEO_AI_Lang::stem( $tm[1] );
		}
		$share = static function ( array $have ) use ( $need ): float {
			$hit = 0;
			foreach ( $need as $st ) {
				$hit += isset( $have[ $st ] ) ? 1 : 0;
			}
			return $hit / count( $need );
		};
		$topic = self::topic_np( $c );
		$best  = null;
		$offer = static function ( string $text, string $from, float $score, int $min = 6 ) use ( &$best, $must, $aspect ) {
			$text = trim( $text );
			if ( '' !== $must && ! in_array( $must, DFSEO_AI_Lang::stems_of( $text ), true ) ) {
				return;
			}
			// What it costs is answered with a price, how long with a time,
			// how often with how often: never with what the thing does (2.17.1).
			if ( in_array( $aspect, array( 'cost', 'time', 'often' ), true ) && ! DFSEO_AI_Lang::answers( $aspect, $text ) ) {
				return;
			}
			if ( str_word_count( $text ) >= $min && ( null === $best || $score > $best['score'] ) ) {
				$best = array(
					'text'  => $text,
					'from'  => $from,
					'score' => round( $score, 3 ),
				);
			}
		};
		$cues  = array(
			'need'     => 'befor|need|requir|prepar|start|readi',
			'cost'     => 'cost|price|pric|fee|pay',
			'time'     => 'long|time|take|minut|hour',
			'often'    => 'often|schedul|frequenc|daili|week',
			'list'     => 'sign|symptom|warn|type|kind|exampl|look',
			'why'      => 'whi|reason|benefit|matter|import',
			'benefits' => 'benefit|advantag|whi|pro',
			'choose'   => 'choos|pick|look|compar|best|tip',
			'steps'    => 'step|setup|instal|start',
		);
		// The page's own headings, when they are the items asked for ("What
		// are the most common backup mistakes?" on "Backup Mistakes Small
		// Businesses Make").
		if ( 'list' === $aspect || ( 'choose' === $aspect && 'list' === $c['kind'] ) ) {
			$levels = array_column( (array) $c['sections']['items'], 'level' );
			$top    = $levels ? min( $levels ) : 2;
			$heads  = array();
			foreach ( (array) $c['sections']['items'] as $s ) {
				$h = trim( (string) preg_replace( '/^\s*\d+[.):]\s*/', '', (string) $s['heading'] ) );
				if ( (int) $s['level'] === $top && '' !== $h && ! DFSEO_AI_Lang::is_question( $h ) && '' === DFSEO_AI_Lang::to_question( $h ) ) {
					$heads[] = DFSEO_AI_Lang::list_item( $h, $c['context'] );
				}
			}
			if ( count( $heads ) >= 3 && ! array_diff( $need, DFSEO_AI_Lang::stems_of( $c['title'] ) ) ) {
				$last = array_pop( $heads );
				$offer( DFSEO_AI_Lang::upper_first( implode( ', ', array_slice( $heads, 0, 7 ) ) . ' ' . __( 'and', 'dadsfam-seo' ) . ' ' . $last . '.' ), 'headings', 2.4 );
			}
		}
		// 1. A section that asks it.
		foreach ( (array) $c['sections']['items'] as $s ) {
			$hq      = DFSEO_AI_Lang::to_question( (string) $s['heading'], $c['context'], $topic, (string) $s['text'] );
			$hs      = array_flip( DFSEO_AI_Lang::stems_of( '' !== $hq ? $hq : (string) $s['heading'] ) );
			$on_head = $share( $hs );
			$body    = (string) $s['text'] . ' ' . implode( '. ', (array) $s['list'] );
			$on_text = $share( array_flip( DFSEO_AI_Lang::stems_of( $body ) ) );
			$cue     = isset( $cues[ $aspect ] ) && preg_match( '/\b(?:' . $cues[ $aspect ] . ')/', implode( ' ', array_keys( $hs ) ) );
			$same    = '' !== $hq && DFSEO_AI_Lang::aspect( $hq ) === $aspect;
			if ( $on_head < ( 'list' === $aspect && ! $cue && ! $same ? 0.75 : 0.5 ) && ! ( ( $cue || $same ) && $on_text >= 0.5 ) ) {
				continue;
			}
			$items = count( (array) $s['list'] );
			if ( 'steps' === $aspect && ! $same ) {
				// Steps are things to do: a list of what a backup holds is not.
				$items = 0;
				foreach ( array_merge( (array) $s['list'], DFSEO_AI_Lang::sentences( (string) $s['text'], 3 ) ) as $line ) {
					$items += DFSEO_AI_Lang::is_imperative( (string) $line ) ? 1 : 0;
				}
				if ( $items < 2 ) {
					continue;
				}
			}
			if ( ! DFSEO_AI_Lang::answers( $aspect, $body, $items ) ) {
				continue;
			}
			$offer( self::answer_from( $s ), 'section', 1.0 + $on_head + ( $same ? 0.5 : 0.0 ) + ( $cue ? 0.3 : 0.0 ) );
		}
		// A product's price, from the shop itself.
		if ( 'cost' === $aspect && 'product' === $c['kind'] && '' !== (string) ( $c['product']['price'] ?? '' ) ) {
			$name = (string) $c['product']['name'];
			if ( ! array_diff( $need, DFSEO_AI_Lang::stems_of( $name ) ) ) {
				$offer(
					! empty( $c['product']['variable'] )
						/* translators: 1: product, 2: price. */
						? sprintf( __( '%1$s costs from %2$s, depending on the option you choose.', 'dadsfam-seo' ), $name, $c['product']['price'] )
						/* translators: 1: product, 2: price. */
						: sprintf( __( '%1$s costs %2$s.', 'dadsfam-seo' ), $name, $c['product']['price'] ),
					'product',
					3.0,
					3
				);
			}
		}
		// The page as a whole asks it ("Why Website Speed Matters" answers
		// "Why is website speed important?" from its first lines).
		$tq = DFSEO_AI_Lang::is_question( $c['title'] ) ? $c['title'] : DFSEO_AI_Lang::to_question( $c['title'] );
		if ( '' !== $tq && DFSEO_AI_Lang::aspect( $tq ) === $aspect && in_array( $aspect, array( 'why', 'explain', 'benefits', 'list', 'often', 'cost' ), true ) && ! array_diff( $need, DFSEO_AI_Lang::stems_of( $c['title'] ) ) ) {
			$lead = '';
			foreach ( array_slice( $c['prose'], 0, 3 ) as $sent ) {
				if ( '' !== $lead && str_word_count( $lead . ' ' . $sent ) > 55 ) {
					break;
				}
				$lead = trim( $lead . ' ' . $sent );
			}
			if ( '' !== $lead && DFSEO_AI_Lang::answers( $aspect, $lead ) ) {
				$offer( $lead, 'lead', 1.7 );
			}
		}
		// Both sides of a comparison, in one passage.
		if ( 'compare' === $aspect && count( $need ) >= 2 ) {
			$prose = $c['prose'];
			$count = count( $prose );
			for ( $i = 0; $i < $count && $i < 40; $i++ ) {
				$win  = $prose[ $i ] . ( isset( $prose[ $i + 1 ] ) && str_word_count( $prose[ $i ] ) < 30 ? ' ' . $prose[ $i + 1 ] : '' );
				$have = array_flip( DFSEO_AI_Lang::stems_of( $win ) );
				if ( 1.0 === $share( $have ) ) {
					$offer( $win, 'passage', 2.3 );
					break;
				}
			}
		}
		// 2. The steps of a how-to.
		if ( in_array( $aspect, array( 'steps', 'choose' ), true ) && 'list' !== $c['kind'] ) {
			$steps = self::steps_of( $c );
			$about = $share( array_flip( DFSEO_AI_Lang::stems_of( $c['title'] . ' ' . $c['task'] . ' ' . $c['keyword'] ) ) );
			if ( count( $steps ) >= 2 && $about >= 0.5 ) {
				$offer( self::steps_answer( $steps, '' !== $c['task'] ? $c['task'] : self::with_object_article( self::cased( self::task_in( $q ), $c ), $c ), $c ), 'steps', 2.2 + $about );
			}
		}
		// 3. The page's own definition.
		if ( 'define' === $aspect ) {
			$thing = trim( (string) preg_replace( '/^(?:what|who)\s+(?:is|are)\s+(?:(?:a|an|the)\s+)?/i', '', rtrim( trim( $q ), '?' ) ) );
			$prose = $c['prose'];
			foreach ( array_slice( $prose, 0, 40 ) as $i => $s ) {
				if ( ! DFSEO_AI_Lang::defines( $s, $thing ) ) {
					continue;
				}
				$text = $s;
				$next = (string) ( $prose[ $i + 1 ] ?? '' );
				if ( str_word_count( $text ) < 25 && '' !== $next && str_word_count( $text . ' ' . $next ) <= 60 && ! preg_match( '/^(?:but|and|so|however|also)\b/i', $next ) ) {
					$text .= ' ' . $next;
				}
				$offer( $text, 'definition', 2.5 );
				break;
			}
		}
		// 4. One case after another: "Back up a shop every day… A blog…".
		if ( in_array( $aspect, array( 'often', 'cost', 'time' ), true ) ) {
			$parts = array();
			foreach ( (array) $c['sections']['items'] as $s ) {
				$first = (string) ( DFSEO_AI_Lang::sentences( (string) $s['text'], 5 )[0] ?? '' );
				if ( '' !== $first && preg_match( '/[.!?]$/', $first ) && DFSEO_AI_Lang::answers( $aspect, $first ) ) {
					$parts[] = $first;
				}
			}
			if ( count( $parts ) >= 2 ) {
				$lead = (string) ( $c['prose'][0] ?? '' );
				$text = '' !== $lead && $share( array_flip( DFSEO_AI_Lang::stems_of( $lead ) ) ) > 0 ? $lead : '';
				foreach ( $parts as $p ) {
					if ( str_word_count( $text . ' ' . $p ) > 70 ) {
						break;
					}
					$text = trim( $text . ' ' . $p );
				}
				$offer( $text, 'cases', 1.9 );
			}
		}
		// 5. The passage that says it best.
		$p = self::best_passage( $q, $c, 0.5, $aspect );
		if ( $p ) {
			$offer( $p['text'], 'passage', 1.0 + min( 1.0, (float) $p['score'] / 10 ) );
		}
		return $best;
	}

	/**
	 * The words of a question that say what it is about (not "how much",
	 * "does", "cost"), stemmed.
	 *
	 * @param string $q Question.
	 * @return string[]
	 */
	private static function question_stems( string $q ): array {
		static $noise = null;
		if ( null === $noise ) {
			$noise = array();
			foreach ( array( 'what', 'how', 'why', 'when', 'where', 'who', 'which', 'do', 'does', 'did', 'is', 'are', 'can', 'should', 'will', 'much', 'many', 'long', 'often', 'cost', 'costs', 'price', 'best', 'way', 'difference', 'between', 'better', 'need', 'take', 'takes', 'get', 'one', 'know', 'tell', 'mean', 'means', 'work', 'works', 'matter', 'matters', 'important', 'benefit', 'benefits', 'free', 'worth', 'choose', 'look', 'happen', 'common', 'most', 'type', 'types', 'kind', 'kinds', 'sign', 'signs', 'include', 'come', 'warranty' ) as $w ) {
				$noise[ DFSEO_AI_Lang::stem( $w ) ] = true;
			}
		}
		$out = array();
		foreach ( DFSEO_AI_Lang::stems_of( $q ) as $s ) {
			if ( ! isset( $noise[ $s ] ) ) {
				$out[ $s ] = true;
			}
		}
		return array_keys( $out );
	}

	/**
	 * The steps of a how-to: numbered headings ("1. Install a backup
	 * plugin"), headings that are instructions ("Restore the database"), or
	 * the items of its first numbered list.
	 *
	 * @param array $c Page context.
	 * @return string[]
	 */
	public static function steps_of( array $c ): array {
		$numbered = array();
		$orders   = array();
		foreach ( (array) $c['sections']['items'] as $s ) {
			$h = trim( (string) $s['heading'] );
			if ( preg_match( '/^\s*(?:step\s*)?\d+[.):]\s*(.+)$/iu', $h, $m ) ) {
				$numbered[] = trim( (string) $m[1] );
			} elseif ( DFSEO_AI_Lang::is_imperative( $h, (string) ( DFSEO_AI_Lang::sentences( (string) $s['text'], 3 )[0] ?? '' ) ) ) {
				$orders[] = $h;
			}
		}
		if ( count( $numbered ) >= 2 ) {
			return array_slice( $numbered, 0, 10 );
		}
		if ( count( $orders ) >= 2 ) {
			return array_slice( $orders, 0, 10 );
		}
		$lists = array();
		if ( preg_match( '/<ol[^>]*>(.*?)<\/ol>/is', $c['html'], $m ) ) {
			$lists[] = array( $m[1], false );
		}
		// A bullet list counts when most of it says what to do ("Keep
		// WordPress updated", "Limit login attempts").
		if ( preg_match_all( '/<ul[^>]*>(.*?)<\/ul>/is', $c['html'], $um ) ) {
			foreach ( $um[1] as $ul ) {
				$lists[] = array( $ul, true );
			}
		}
		foreach ( $lists as $list ) {
			if ( ! preg_match_all( '/<li\b[^>]*>(.*?)<\/li>/is', $list[0], $li ) ) {
				continue;
			}
			$steps = array();
			$doing = 0;
			foreach ( $li[1] as $item ) {
				$first = trim( (string) preg_split( '/(?<=[.!?:;])\s/u', DFSEO_AI_Lang::normal( (string) $item ) )[0] );
				if ( '' !== $first ) {
					$steps[] = rtrim( $first, '.:;' );
					$doing  += DFSEO_AI_Lang::is_imperative( $first ) ? 1 : 0;
				}
			}
			if ( count( $steps ) >= 2 && ( ! $list[1] || ( count( $steps ) >= 3 && $doing >= 0.6 * count( $steps ) ) ) ) {
				return array_slice( $steps, 0, 10 );
			}
		}
		return array();
	}

	/**
	 * Steps said in one go, the way answer engines quote them: "To back up
	 * WordPress to Google Drive: install a backup plugin, connect your
	 * Google account, choose a schedule and run your first backup."
	 *
	 * @param string[] $steps Steps.
	 * @param string   $task  The task, or ''.
	 * @param array    $c     Page context.
	 * @return string
	 */
	private static function steps_answer( array $steps, string $task, array $c ): string {
		$items = array();
		foreach ( array_slice( $steps, 0, 8 ) as $st ) {
			// Whole, or by the words before its dash: a step is never cut off
			// mid-phrase (2.17.1).
			$one     = self::item_short( (string) $st, 90 );
			$items[] = DFSEO_AI_Lang::list_item( '' !== $one ? $one : rtrim( trim( DFSEO_AI_Lang::normal( (string) $st ) ), '.;: ' ), $c['context'] );
		}
		$last = (string) array_pop( $items );
		$list = $items ? implode( ', ', $items ) . ' ' . __( 'and', 'dadsfam-seo' ) . ' ' . $last : $last;
		/* translators: %s: a task, such as "back up WordPress". */
		$lead = '' !== $task ? sprintf( __( 'To %s:', 'dadsfam-seo' ), DFSEO_AI_Lang::lower_first( $task, $c['context'] ) ) . ' ' : '';
		return DFSEO_AI_Lang::upper_first( $lead . $list . '.' );
	}

	/**
	 * The task a "how do I …" question asks about, or ''.
	 *
	 * @param string $q Question.
	 * @return string
	 */
	private static function task_in( string $q ): string {
		if ( preg_match( '/^how\s+(?:to|do\s+(?:i|you|we)|can\s+(?:i|you|we)|should\s+(?:i|you|we))\s+(.+?)\??$/i', trim( $q ), $m ) ) {
			return trim( (string) $m[1] );
		}
		return '';
	}

	/**
	 * A task as people say it: "secure WordPress site", typed into Google,
	 * reads "secure a WordPress site".
	 *
	 * @param string $task Task: a verb and what it is done to.
	 * @param array  $c    Page context.
	 * @return string
	 */
	private static function with_object_article( string $task, array $c ): string {
		if ( ! preg_match( '/^(\p{L}+(?:\s+(?:up|out|off|in|down))?)\s+(.+)$/u', trim( $task ), $m ) || preg_match( '/^(?:a|an|the|your|my|our|their|it|them)\b/i', $m[2] ) ) {
			return $task;
		}
		// "look for in a host": what follows the verb is no thing to name.
		if ( DFSEO_AI_Lang::is_closed( (string) strtok( $m[2], ' ' ) ) ) {
			return $task;
		}
		return $m[1] . ' ' . self::with_page_article( $m[2], $c );
	}

	/**
	 * The passage of a page that best answers a question (BM25 over windows
	 * of one or two real sentences), or null when nothing answers it well.
	 * With an aspect, only passages that give that kind of answer count.
	 *
	 * @param string $query  Question or search.
	 * @param array  $c      Page context.
	 * @param float  $share  Share of the question's words the passage must hold.
	 * @param string $aspect Kind of answer wanted (DFSEO_AI_Lang::aspect()), or ''.
	 * @return array{text:string,score:float}|null
	 */
	public static function best_passage( string $query, array $c, float $share = 0.5, string $aspect = '' ): ?array {
		static $windows = array();
		$pid            = (int) $c['id'];
		if ( ! isset( $windows[ $pid ] ) ) {
			if ( count( $windows ) > 20 ) {
				$windows = array();
			}
			$sents = array_slice( $c['prose'], 0, 120 );
			$wins  = array();
			$count = count( $sents );
			for ( $i = 0; $i < $count; $i++ ) {
				$wins[] = $sents[ $i ];
				if ( $i + 1 < $count && str_word_count( $sents[ $i ] . ' ' . $sents[ $i + 1 ] ) <= 70 ) {
					$wins[] = $sents[ $i ] . ' ' . $sents[ $i + 1 ];
				}
			}
			$docs = array();
			$df   = array();
			foreach ( $wins as $w ) {
				$stems  = DFSEO_AI_Lang::stems_of( $w );
				$docs[] = array( $w, array_count_values( $stems ), count( $stems ) );
				foreach ( array_unique( $stems ) as $s ) {
					$df[ $s ] = ( $df[ $s ] ?? 0 ) + 1;
				}
			}
			$windows[ $pid ] = array( $docs, $df );
		}
		list( $docs, $df ) = $windows[ $pid ];
		$q                 = self::question_stems( $query );
		$nd                = count( $docs );
		if ( ! $q || ! $nd ) {
			return null;
		}
		$strict = '' !== $aspect && ! in_array( $aspect, array( 'other', 'yesno', 'explain', 'define', 'where', 'when' ), true );
		$avg    = 0.0;
		foreach ( $docs as $d ) {
			$avg += $d[2];
		}
		$avg  = max( 1.0, $avg / $nd );
		$best = null;
		foreach ( $docs as $d ) {
			$score = 0.0;
			$hits  = 0;
			foreach ( $q as $s ) {
				$tf = (int) ( $d[1][ $s ] ?? 0 );
				if ( ! $tf ) {
					continue;
				}
				++$hits;
				$idf    = log( 1 + ( $nd - $df[ $s ] + 0.5 ) / ( $df[ $s ] + 0.5 ) );
				$score += $idf * ( $tf * 2.2 ) / ( $tf + 1.2 * ( 0.25 + 0.75 * $d[2] / $avg ) );
			}
			if ( $hits < $share * count( $q ) || ( $strict && ! DFSEO_AI_Lang::answers( $aspect, $d[0] ) ) ) {
				continue;
			}
			$words  = str_word_count( $d[0] );
			$score *= ( $words >= 20 && $words <= 60 ) ? 1.15 : 1.0;
			if ( null === $best || $score > $best['score'] ) {
				$best = array(
					'text'  => $d[0],
					'score' => round( $score, 3 ),
				);
			}
		}
		return $best;
	}

	/**
	 * Key takeaways: the page's most central sentences (TextRank), in the
	 * order the page has them, each one that makes sense on its own.
	 *
	 * @param WP_Post $post The page.
	 * @param int     $n    How many.
	 * @return string[]
	 */
	public static function takeaways( WP_Post $post, int $n = 3 ): array {
		$c = self::page( $post );
		if ( $c['utility'] ) {
			return array();
		}
		// The page's own "Key takeaways" or "In short" list says it best:
		// the writer chose those points (2.17.1).
		$own = self::own_takeaways( $c, $n );
		if ( $own ) {
			return $own;
		}
		// A step under "When you are hacked" is said with its moment: "When
		// you are hacked, take the site offline…" stands on its own (2.17.0).
		$when = array();
		foreach ( (array) $c['sections']['items'] as $sec ) {
			$h = trim( (string) $sec['heading'], " \t:.?" );
			if ( $c['english'] && preg_match( '/^(?:when|if|before|after)\s+\S+/i', $h ) && str_word_count( $h ) <= 8 ) {
				foreach ( DFSEO_AI_Lang::sentences( (string) $sec['text'], 4 ) as $ss ) {
					$when[ $ss ] = DFSEO_AI_Lang::sentence_case( $h, $c['context'] );
				}
			}
		}
		$sents = array();
		$about = array_flip( DFSEO_AI_Lang::stems_of( $c['title'] . ' ' . $c['keyword'] ) );
		foreach ( $c['prose'] as $s ) {
			$wc = str_word_count( $s );
			if ( $wc < 7 || $wc > 40 ) {
				continue;
			}
			if ( isset( $when[ $s ] ) && DFSEO_AI_Lang::is_imperative( $s ) && ! preg_match( '/\b(?:when|if|once|before|after|until|unless)\b/i', $s ) ) {
				$s = $when[ $s ] . ', ' . DFSEO_AI_Lang::lower_first( $s, $c['context'] );
			}
			// Ends on something said before it ("A reputable host watches
			// for this."), or counts things not named ("one of the two", "six
			// of them").
			if ( preg_match( '/\b(?:this|that|these|those|it|them|has|have|had|is|are|was|were|does|do|did|will|can|could|would|should)[.!?]$/i', $s ) || preg_match( '/\b(?:one|two|three|four|five|six|seven|eight|nine|ten|some|many|most|all|both|either|neither|each|none|several|few)\s+of\s+(?:the\s+)?(?:two|three|them|these|those)\b/i', $s ) ) {
				continue;
			}
			// Points back at something the reader has not seen ("They…",
			// "Together they…", "Many keep only…", "Besides…", "All six…"),
			// or at the page itself.
			if ( preg_match( '/^(this|it|its|they|these|those|that|he|she|together|both|also|then|but|and|so|however|instead|such|here|there(?!\s+(?:is|are|was|were|has|have|had|will|would|can|could|may|might|must|should)\b)|click|subscribe|share|read|see)\b/i', $s ) || self::points_back( $s ) ) {
				continue;
			}
			// A question, or an invitation rather than a point ("See what
			// DadsFam SEO can do", "Read more about…") (2.17.1).
			if ( preg_match( '/\?["\')\]]*$/u', $s ) || self::is_call_to_action( $s ) ) {
				continue;
			}
			// A list item written out ("DadsFam SMTP — makes your email
			// arrive", "Customers with credit — a filterable table"), or one
			// that leans on what came before ("From 1.3.0 it split in two").
			if ( self::is_label_item( $s ) || self::leans_back( $s, $about ) || self::is_furniture( $s, $c ) ) {
				continue;
			}
			// A step done to "it" ("Spoon it into a baking dish and press it
			// flat") needs the step before it to make sense.
			if ( preg_match( '/^[\p{L}\']+\s+(?:it|them)\b/iu', $s ) ) {
				continue;
			}
			if ( preg_match( '/^(?:many|most|some|few|several|all|others|each)\s+([\p{L}\']+)/iu', $s, $m ) && ( DFSEO_AI_Lang::is_plain_verb( $m[1] ) || DFSEO_AI_Lang::is_closed( $m[1] ) ) ) {
				continue;
			}
			if ( preg_match( '/\b(here is how|here\'s how|in this (guide|post|article)|below|read on|as follows)\b/i', $s ) ) {
				continue;
			}
			$sents[] = $s;
			if ( count( $sents ) >= 80 ) {
				break;
			}
		}
		$m = count( $sents );
		if ( $m <= $n ) {
			return $sents;
		}
		$bags = array();
		foreach ( $sents as $i => $s ) {
			$bags[ $i ] = array_flip( DFSEO_AI_Lang::stems_of( $s ) );
		}
		$w = array();
		for ( $i = 0; $i < $m; $i++ ) {
			for ( $j = $i + 1; $j < $m; $j++ ) {
				$common = count( array_intersect_key( $bags[ $i ], $bags[ $j ] ) );
				if ( $common < 1 ) {
					continue;
				}
				$den = log( max( 2, count( $bags[ $i ] ) ) ) + log( max( 2, count( $bags[ $j ] ) ) );
				$sim = $den > 0 ? $common / $den : 0.0;
				if ( $sim > 0 ) {
					$w[ $i ][ $j ] = $sim;
					$w[ $j ][ $i ] = $sim;
				}
			}
		}
		$rank = array_fill( 0, $m, 1.0 );
		$out  = array();
		foreach ( $w as $i => $row ) {
			$out[ $i ] = array_sum( $row );
		}
		for ( $iter = 0; $iter < 30; $iter++ ) {
			$next = array();
			for ( $i = 0; $i < $m; $i++ ) {
				$sum = 0.0;
				foreach ( $w[ $i ] ?? array() as $j => $sim ) {
					$sum += $sim / max( 1e-9, $out[ $j ] ) * $rank[ $j ];
				}
				$next[ $i ] = 0.15 + 0.85 * $sum;
			}
			$rank = $next;
		}
		// A small lead bonus: openings carry the point more often.
		foreach ( $rank as $i => $r ) {
			$rank[ $i ] = $r * ( 1 + 0.2 / ( 1 + $i ) );
		}
		arsort( $rank );
		$pick = array_slice( array_keys( $rank ), 0, $n );
		sort( $pick );
		$res = array();
		foreach ( $pick as $i ) {
			$res[] = $sents[ $i ];
		}
		return $res;
	}

	/**
	 * The page's own key points: the list (or the sentences) under a
	 * "Key takeaways", "In short", "TL;DR", "Summary", "At a glance" or
	 * "Quick recap" heading or label. Empty unless it gives two or more.
	 *
	 * @param array $c Page context.
	 * @param int   $n How many.
	 * @return string[]
	 */
	private static function own_takeaways( array $c, int $n ): array {
		$label = '(?:key\s+takeaways?|takeaways?|key\s+points|main\s+points|in\s+short|tl;?\s*dr|summary|in\s+summary|at\s+a\s+glance|(?:a\s+)?quick\s+recap|recap|the\s+short\s+version|in\s+a\s+nutshell|(?:the\s+)?bottom\s+line)';
		$items = array();
		foreach ( (array) $c['sections']['items'] as $sec ) {
			if ( preg_match( '/^' . $label . '$/iu', (string) preg_replace( '/^[\s:.!?\x{2013}\x{2014}-]+|[\s:.!?\x{2013}\x{2014}-]+$/u', '', (string) $sec['heading'] ) ) ) {
				$items = $sec['list'] ? (array) $sec['list'] : DFSEO_AI_Lang::sentences( (string) $sec['text'], 4 );
				break;
			}
		}
		// A label in bold above a list, with no heading: "<p><strong>Key
		// takeaways</strong></p><ul>…</ul>".
		if ( ! $items && preg_match( '/<(p|div)\b[^>]*>\s*(?:<(?:strong|b|em)\b[^>]*>\s*)?' . $label . '\s*:?\s*(?:<\/(?:strong|b|em)>\s*)?:?\s*<\/\1>\s*(?:<!--[^>]*-->\s*)*<(ul|ol)\b[^>]*>(.*?)<\/\2>/isu', (string) $c['html'], $m ) && preg_match_all( '/<li\b[^>]*>(.*?)<\/li>/is', $m[3], $lm ) ) {
			foreach ( $lm[1] as $li ) {
				$items[] = DFSEO_AI_Lang::normal( (string) $li );
			}
		}
		$out = array();
		foreach ( $items as $it ) {
			$it = trim( (string) preg_replace( '/\s+/u', ' ', (string) $it ) );
			$wc = str_word_count( $it );
			if ( $wc < 4 || $wc > 45 || preg_match( '/\?["\')\]]*$/u', $it ) || self::is_call_to_action( $it ) || self::points_back( $it ) || preg_match( '/\b(?:one|two|three|four|five|six|seven|eight|nine|ten|some|many|most|all|both|each|none|several|few)\s+of\s+(?:them|these|those)\b/i', $it ) ) {
				continue;
			}
			if ( ! preg_match( '/[.!?]["\')\]]*$/u', $it ) ) {
				$it = rtrim( $it, ' ;:,' ) . '.';
			}
			$out[] = DFSEO_AI_Lang::upper_first( $it );
			if ( count( $out ) >= $n ) {
				break;
			}
		}
		return count( $out ) >= 2 ? $out : array();
	}

	/**
	 * Does a sentence bring in again, with "a", "the" or "our", the very
	 * thing the sentence before it opened with (2.17.3)? "Portable sensory
	 * play tray, 58cm x 43.5cm. A portable sensory play tray made for little
	 * hands…" says the name twice in a row, which reads like a mistake in a
	 * search result. "DadsFam Backups is free. DadsFam Backups PRO adds…"
	 * names something else, and "…It keeps…" goes on about it: both fine.
	 *
	 * @param string $first  A sentence.
	 * @param string $second The sentence after it.
	 * @return bool
	 */
	public static function names_again( string $first, string $second ): bool {
		$intro = array( 'a', 'an', 'the', 'this', 'our', 'your' );
		$a     = DFSEO_AI_Lang::words( $first );
		$b     = DFSEO_AI_Lang::words( $second );
		if ( count( $b ) < 3 || ! in_array( $b[0], $intro, true ) ) {
			return false;
		}
		array_shift( $b );
		if ( $a && in_array( $a[0], $intro, true ) ) {
			array_shift( $a );
		}
		$same = 0;
		$most = min( count( $a ), count( $b ) );
		while ( $same < $most && DFSEO_AI_Lang::stem( $a[ $same ] ) === DFSEO_AI_Lang::stem( $b[ $same ] ) ) {
			++$same;
		}
		if ( $same < 2 ) {
			return false;
		}
		// The whole name, not the start of a longer one ("Cape Town" is not
		// "Cape Town International Airport"): after it the second sentence
		// says something about it ("made for", "is", "with").
		$next = (string) ( $b[ $same ] ?? '' );
		return '' === $next || DFSEO_AI_Lang::is_small_word( $next ) || '' !== DFSEO_AI_Lang::verb_form( $next )[0];
	}

	/**
	 * Does a sentence lean on what came before it: "Besides backups…", "In
	 * addition…", "All six…", "the steps above"?
	 *
	 * @param string $s Sentence.
	 * @return bool
	 */
	public static function points_back( string $s ): bool {
		$s = trim( $s );
		if ( preg_match( '/^(?:besides|additionally|furthermore|moreover|likewise|similarly|otherwise|meanwhile|in\s+addition|on\s+top\s+of\s+(?:that|this)|apart\s+from\s+(?:that|this)|other\s+than\s+(?:that|this)|as\s+(?:mentioned|noted|discussed|explained|shown|we\s+saw|you\s+saw|above|before)|that\s+said|even\s+so|in\s+(?:that|this|which)\s+case|for\s+(?:that|this)\s+reason|because\s+of\s+(?:that|this))(?=[\s,])/iu', $s ) ) {
			return true;
		}
		// "Second, …", "Finally, …", "Also, …": one of a run of points.
		if ( preg_match( '/^(?:first|firstly|secondly|thirdly|second|third|next|then|finally|lastly|again|still|yet|plus|anyway|also|for\s+example|for\s+instance|e\.g\.)\s*,/iu', $s ) ) {
			return true;
		}
		return (bool) preg_match( '/\b(?:all|both|each)\s+(?:of\s+)?(?:the\s+|these\s+|those\s+)?(?:two|three|four|five|six|seven|eight|nine|ten)\b(?!\s+(?:years?|months?|weeks?|days?|hours?|minutes?|seconds?|times?|percent|per\s+cent))|\b(?:mentioned|listed|shown|described|covered|explained|discussed)\s+(?:above|earlier|before)\b|\bthe\s+above\b|\bas\s+above\b/iu', $s );
	}

	/**
	 * Is a sentence an invitation rather than a point: "See what DadsFam SEO
	 * can do", "Read more about…", "Click here", "Contact us today"? Advice
	 * that starts with a verb ("Email your host first", "Book a domain for
	 * two years") is a point, not an invitation.
	 *
	 * @param string $s Sentence.
	 * @return bool
	 */
	public static function is_call_to_action( string $s ): bool {
		$s = trim( $s );
		if ( preg_match( '/^(?:see\s+(?:what|how|why|our|for\s+yourself|it\s+in\s+action|more|the\s+full)|read\s+(?:our|the\s+full|more|on)|click|tap\s+(?:here|the|below)|subscribe|share\s+(?:this|it|your\s+thoughts)|download\s+(?:our|the\s+free|your\s+free|it|now|free)|(?:buy|order|shop)\s+(?:now|today|yours|online)|book\s+(?:now|today|online|your\s+(?:free|spot|place|seat))|(?:call|email|e-mail|contact|phone|whatsapp)\s+us|join\s+(?:us|our|now|today)|sign\s+up|register\s+(?:now|today|for\s+free|here)|try\s+(?:it|us|our|now|for\s+free)|discover\s+(?:how|what|why|our|more)|explore\s+(?:our|more|the\s+full)|check\s+out|find\s+out\s+(?:how|what|why|more)|learn\s+more|get\s+(?:in\s+touch|started|a\s+(?:free\s+)?quote|yours|it\s+now|your\s+free)|start\s+(?:your|a)\s+free|don\'t\s+(?:miss|wait)|let\s+us\s+(?:help|know|show)|let\'s\s+(?:talk|chat|get\s+started))\b/iu', $s ) ) {
			return true;
		}
		return (bool) preg_match( '/\b(?:read|learn|find\s+out)\s+more\b|\bclick\s+(?:here|below|the\s+button)\b|\b(?:contact|call|email)\s+us\s+(?:today|now)\b/iu', $s );
	}

	/**
	 * A direct answer to the question the page is for, 40–60 words, the way
	 * answer engines quote one: the steps of a how-to, the page's own
	 * definition, or the section or passage that answers the main question
	 * best. The questions people search come first; one the page does not
	 * answer passes to the next (2.17.0: a page found for "how to back up
	 * WordPress" that only explains backups answers "What are WordPress
	 * backups?"). Null for a page that answers no question (the front page,
	 * a service page nobody asks about yet, a log-in page).
	 *
	 * @param WP_Post $post The page.
	 * @return array{text:string,words:int,for:string,shape:string}|null
	 */
	public static function direct_answer( WP_Post $post ): ?array {
		$c = self::page( $post );
		if ( $c['utility'] || '' !== $c['site'] || 'home' === $c['kind'] || ! $c['english'] ) {
			return null;
		}
		// Each: the question, and whether only the page's own definition may
		// answer it (a local page, a "what is" question).
		$asks = array();
		foreach ( $c['queries'] as $row ) {
			if ( self::is_question_query( (string) $row['query'] ) && 3 > count( $asks ) ) {
				$q      = self::query_question( (string) $row['query'], $c );
				$asks[] = array( $q, ( 'define' === DFSEO_AI_Lang::aspect( $q ) && 'product' !== $c['kind'] ) );
			}
		}
		$topic = self::topic_np( $c );
		$local = false;
		foreach ( self::places( $c ) as $pl ) {
			$local = $local || false !== stripos( $c['title'] . ' ' . $c['keyword'], $pl );
		}
		$q     = '';
		$later = array();
		if ( '' !== $c['task'] ) {
			$q = 'How do you ' . $c['task'] . '?';
		} elseif ( DFSEO_AI_Lang::is_question( $c['title'] ) ) {
			// A title that asks is asked as people ask it: "What Is Uptime?"
			// is "What is uptime?", "Why Website Speed Matters" is "Why does
			// website speed matter?".
			$asked = '?' === substr( trim( $c['title'] ), -1 ) ? '' : DFSEO_AI_Lang::to_question( $c['title'], $c['context'], $topic );
			$q     = '' !== $asked ? $asked : DFSEO_AI_Lang::sentence_case( rtrim( $c['title'], '?' ), $c['context'] ) . '?';
		} elseif ( 'compare' === $c['kind'] || preg_match( '/\b(?:mistakes|errors|problems|issues|myths)$/i', $topic ) ) {
			$ideas = self::idea_questions( $c, $topic );
			$q     = (string) ( $ideas[0] ?? '' );
		} elseif ( preg_match( '/\b(?:faqs?|questions|guide|guides|tips|news|glossary|resources)$/i', $topic ) ) {
			$q = ''; // A page of questions or news has no one thing to answer.
		} elseif ( $c['service'] || in_array( $c['kind'], array( 'list', 'recipe' ), true ) ) {
			// Each question people ask about it, in turn, until the page
			// answers one; then what it is, from its own definition (2.17.1).
			$ideas = self::idea_questions( $c, $topic );
			$q     = (string) ( $ideas[0] ?? '' );
			$local = false;
			foreach ( array_slice( $ideas, 1, 3 ) as $more ) {
				$later[] = array( (string) $more, false );
			}
			if ( '' !== $topic && 'list' !== $c['kind'] && ! preg_match( '/^(?:what|who)\s/i', $q ) ) {
				$later[] = array( 'What ' . ( DFSEO_AI_Lang::is_plural( $topic ) ? 'are ' : 'is ' ) . self::with_page_article( $topic, $c ) . '?', true );
			}
		} elseif ( '' !== $topic ) {
			$q = 'What ' . ( DFSEO_AI_Lang::is_plural( $topic ) ? 'are ' : 'is ' ) . self::with_page_article( $topic, $c ) . '?';
		}
		if ( '' !== $q ) {
			$own = array( $q, $local || ( 'define' === DFSEO_AI_Lang::aspect( $q ) && 'product' !== $c['kind'] ) );
			// A how-to, a recipe or a title that asks: the page's own question
			// is what it is for, before a side question people search.
			if ( '' !== $c['task'] || 'recipe' === $c['kind'] || DFSEO_AI_Lang::is_question( $c['title'] ) ) {
				array_unshift( $asks, $own );
			} else {
				$asks[] = $own;
			}
		}
		$asks = array_merge( $asks, $later );
		foreach ( $asks as $ask ) {
			list( $q, $own ) = $ask;
			$a               = self::best_answer( $q, $c );
			// "What is it?" is answered by the page's own definition or not at
			// all (a news story that mentions load shedding does not define it).
			if ( ! $a || ( $own && 'definition' !== $a['from'] ) ) {
				continue;
			}
			$text = $a['text'];
			if ( str_word_count( $text ) > 70 ) {
				$keep = '';
				foreach ( DFSEO_AI_Lang::sentences( $text, 1 ) as $s ) {
					if ( '' !== $keep && str_word_count( $keep . ' ' . $s ) > 60 ) {
						break;
					}
					$keep = trim( $keep . ' ' . $s );
				}
				$text = '' !== $keep ? $keep : $text;
			}
			return array(
				'text'  => $text,
				'words' => str_word_count( $text ),
				'for'   => $q,
				'shape' => $a['from'],
			);
		}
		// No searches to go by and no question the page is plainly for: the
		// page's own question that says most of what its title says ("Why Is
		// AnyDesk Not Working on CachyOS?" on "AnyDesk Not Working on
		// CachyOS? The Wayland Error Fix") (2.17.1).
		$want = array_flip( DFSEO_AI_Lang::stems_of( (string) preg_replace( '/\s*[(\[][^)\]]*[)\]]/u', '', $c['title'] ) ) );
		$best = null;
		foreach ( (array) $c['sections']['items'] as $sec ) {
			$sq = self::section_question( $sec, $c, $topic );
			if ( '' === $sq ) {
				continue;
			}
			$st   = array_unique( DFSEO_AI_Lang::stems_of( $sq ) );
			$hits = count( array_intersect_key( array_flip( $st ), $want ) );
			if ( $hits >= 2 && $hits >= 0.5 * count( $st ) && ( null === $best || $hits > $best[0] ) ) {
				$best = array( $hits, $sq, $sec );
			}
		}
		if ( $best ) {
			$text = self::answer_from( $best[2] );
			$keep = '';
			foreach ( DFSEO_AI_Lang::sentences( $text, 1 ) as $s ) {
				if ( '' !== $keep && str_word_count( $keep . ' ' . $s ) > 60 ) {
					break;
				}
				$keep = trim( $keep . ' ' . $s );
			}
			$aspect = DFSEO_AI_Lang::aspect( $best[1] );
			if ( str_word_count( $keep ) >= 12 && ( ! in_array( $aspect, array( 'cost', 'time', 'often' ), true ) || DFSEO_AI_Lang::answers( $aspect, $keep ) ) ) {
				return array(
					'text'  => $keep,
					'words' => str_word_count( $keep ),
					'for'   => $best[1],
					'shape' => 'section',
				);
			}
		}
		return null;
	}

	/**
	 * A page's sections: the text before the first heading, and each H2–H4
	 * with the text, list items and HTML under it.
	 *
	 * @param string $html Page HTML.
	 * @return array{lead:string,items:array}
	 */
	public static function sections( string $html ): array {
		$parts = preg_split( '/(<h([2-4])\b[^>]*>.*?<\/h\2>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		$lead  = '';
		$items = array();
		$parts = (array) $parts;
		$count = count( $parts );
		$i     = 0;
		if ( $count ) {
			$lead = DFSEO_Brain_Text::readable( (string) $parts[0] );
			$i    = 1;
		}
		while ( $i < $count ) {
			$heading_html = (string) $parts[ $i ];
			$level        = (int) ( $parts[ $i + 1 ] ?? 2 );
			$body         = (string) ( $parts[ $i + 2 ] ?? '' );
			$list         = array();
			if ( preg_match_all( '/<li\b[^>]*>(.*?)<\/li>/is', $body, $lm ) ) {
				foreach ( $lm[1] as $li ) {
					$list[] = DFSEO_AI_Lang::normal( (string) $li );
				}
			}
			$items[] = array(
				'heading' => DFSEO_AI_Lang::normal( $heading_html ),
				'level'   => $level,
				// Lists are kept apart, and tables left out: their cells read
				// as one run-on line (2.17.1).
				'text'    => DFSEO_Brain_Text::readable( (string) preg_replace( '/<(ul|ol|table)\b.*?<\/\1>/is', '', $body ) ),
				'list'    => array_slice( $list, 0, 20 ),
				'words'   => str_word_count( wp_strip_all_tags( $body ) ),
			);
			$i      += 3;
			if ( count( $items ) >= 60 ) {
				break;
			}
		}
		return array(
			'lead'  => $lead,
			'items' => $items,
		);
	}

	// ─── Briefs ─────────────────────────────────────────────────────────────

	/**
	 * A brief for a page the site does not have yet: the questions it should
	 * answer, sections, related ideas the site already covers, the pages to
	 * link to and from, a length to aim for, title ideas and the schema.
	 *
	 * @param string $topic   What the page is about.
	 * @param int    $words   Words to aim for (0 = work it out).
	 * @param int    $exclude A page left out of the links and the "already
	 *                        covered" check: the page being planned itself.
	 * @return array
	 */
	public static function outline( string $topic, int $words = 0, int $exclude = 0 ): array {
		$topic = trim( DFSEO_AI_Lang::normal( $topic ) );
		if ( DFSEO_AI_Lang::is_question( $topic ) ) {
			return self::question_outline( $topic, $words, $exclude );
		}
		$site   = self::site_text();
		$rest   = trim( (string) preg_replace( '/^how\s+to\s+/i', '', $topic ), " \t?.!" );
		$task   = DFSEO_AI_Lang::task_of( 'how to ' . $rest, $site );
		$first  = strtolower( (string) strtok( $topic, ' ' ) );
		$is_how = (bool) preg_match( '/^how\s+to\s/i', $topic ) || in_array( $first, DFSEO_AI_Lang::TASK_VERBS, true ) || DFSEO_AI_Lang::is_plain_verb( $first );
		$task   = $is_how ? $task : '';
		// A longer task typed for a brief ("set up DKIM on cPanel for a Cape
		// Town business"): the sections are about the task itself, the title
		// keeps who it is for, and it is never an empty "How to" (2.17.2).
		$whole = '';
		if ( $is_how && '' === $task && '' !== $rest ) {
			$whole = DFSEO_AI_Lang::sentence_case( $rest, $site, false );
			foreach ( array( '/\s+for\s+(?:(?!\sfor\s).)+$/iu', '/\s+in\s+(?:(?!\sin\s).)+$/iu' ) as $tail ) {
				$task = DFSEO_AI_Lang::task_of( 'how to ' . (string) preg_replace( $tail, '', $rest ), $site );
				if ( '' !== $task ) {
					break;
				}
			}
			$task = '' !== $task ? $task : $whole;
		}
		$cost  = ! $is_how && preg_match( '/\b(prices?|pricing|costs?|rates?|fees?|quotes?)$/i', $topic );
		$plain = $is_how ? $task : ( $cost ? trim( (string) preg_replace( '/\s+(?:prices?|pricing|costs?|rates?|fees?|quotes?)$/i', '', $topic ) ) : $topic );
		$known = DFSEO_AI_Mind::knows( $plain );
		$place = self::place();
		$kind  = $is_how ? 'task' : ( $cost || preg_match( '/\b(buy|hire|service|services|company|companies|near me|cheap|best)\b/i', $topic ) ? 'commercial' : ( preg_match( '/\s(vs\.?|versus)\s/i', $topic ) ? 'compare' : 'thing' ) );
		// "Best braai spots in Durbanville": a round-up of the best ones, not
		// something to buy, unless it says so (2.17.1).
		if ( ! $is_how && ! $cost && preg_match( '/^(?:the\s+)?(?:\d+\s+)?(?:best|top|greatest|favourite|favorite|most\s+\w+)\s+\w/i', $topic ) && ! preg_match( '/\b(buy|hire|price|prices|pricing|cost|costs|service|services|company|companies|near me|cheap)\b/i', $topic ) ) {
			$kind  = 'roundup';
			$plain = (string) preg_replace( '/^the\s+/i', '', $plain );
		}
		// Spelled as typed: "Durbanville", not "durbanville" (2.17.2).
		$cased     = self::keep_typed( self::site_cased( $plain, $site ), $topic );
		$questions = DFSEO_AI_Lang::questions_about( $cased, $kind, $site, 'commercial' === $kind ? (string) preg_replace( '/^the\s+/i', 'the ', $place['country'] ) : '' );
		// Ideas the site already writes about alongside it: things, not
		// pieces of sentences ("keep off-site", "backups explained").
		$related = array();
		if ( in_array( $known, array( 'known', 'wider' ), true ) ) {
			$mine = array_flip( DFSEO_AI_Lang::stems_of( $plain ) );
			foreach ( DFSEO_AI_Mind::related( $plain, 16 ) as $r ) {
				$name    = (string) $r['name'];
				$words_r = DFSEO_AI_Lang::words( $name );
				$extra   = array_diff_key( array_flip( DFSEO_AI_Lang::stems_of( $name ) ), $mine );
				// An idea one page mentions in passing is not a section of
				// its own ("phone and computer", "real limits"): two pages or
				// more, and a thing, not a piece of a sentence (2.17.0).
				if ( ! $words_r || ! $extra || (int) $r['pages'] < 2 || ! DFSEO_AI_Lang::is_thing( $name ) || self::is_task( $words_r ) || preg_match( '/\b(?:explained|matters?|works?)$/i', $name ) || DFSEO_AI_Lang::is_small_word( (string) end( $words_r ) ) || DFSEO_AI_Lang::is_small_word( (string) $words_r[0] ) ) {
					continue;
				}
				$r['name'] = self::site_cased( $name, $site );
				$related[] = $r;
				if ( count( $related ) >= 8 ) {
					break;
				}
			}
		}
		$sections = array_slice( $questions, 0, 4 );
		foreach ( array_slice( $related, 0, 4 ) as $r ) {
			$sections[] = DFSEO_AI_Lang::upper_first( (string) $r['name'] );
		}
		list( $links, $exists, $words ) = self::outline_pages( $plain, $cost, $words, $exclude );
		$style                          = self::site_style();
		$caser                          = static function ( string $phrase ) use ( $style, $site, $topic ): string {
			$t = DFSEO_Brain_Text::title_case_from( $phrase, $site );
			return self::keep_typed( $style['title_case'] ? $t : DFSEO_AI_Lang::sentence_case( $t, $site ), $topic );
		};
		$plural                         = DFSEO_AI_Lang::is_plural( $cased );
		$art                            = trim( DFSEO_AI_Lang::with_article( $cased ) ) !== trim( $cased ) ? trim( DFSEO_AI_Lang::article( $cased ) ) . ' ' : '';
		if ( $is_how ) {
			$titles = array(
				/* translators: %s: the task. */
				sprintf( __( 'How to %s', 'dadsfam-seo' ), $caser( '' !== $whole ? $whole : $task ) ),
				/* translators: %s: the task. */
				sprintf( __( 'How to %s (Step-by-Step)', 'dadsfam-seo' ), $caser( '' !== $whole ? $whole : $task ) ),
			);
		} elseif ( 'roundup' === $kind || ( 'commercial' === $kind && preg_match( '/^(?:the\s+)?(?:best|top)\s/i', $plain ) ) ) {
			$titles = array(
				/* translators: %s: a round-up, such as "Best Braai Spots in Durbanville". */
				sprintf( __( 'The %s', 'dadsfam-seo' ), $caser( $plain ) ),
				/* translators: %s: a round-up, such as "Best Braai Spots in Durbanville". */
				sprintf( __( 'The %s, and How to Choose', 'dadsfam-seo' ), $caser( $plain ) ),
			);
		} elseif ( 'compare' === $kind ) {
			$titles = array(
				/* translators: %s: two things compared, such as "Shared Hosting vs VPS". */
				sprintf( __( '%s: Which Do You Need?', 'dadsfam-seo' ), $caser( $plain ) ),
				/* translators: %s: two things compared, such as "Shared Hosting vs VPS". */
				sprintf( __( '%s: The Real Differences', 'dadsfam-seo' ), $caser( $plain ) ),
			);
		} elseif ( $cost ) {
			$titles = array(
				/* translators: %s: the topic. */
				sprintf( __( '%s Prices: What You Pay and What You Get', 'dadsfam-seo' ), $caser( $plain ) ),
				/* translators: %s: the topic. */
				sprintf( $plural ? __( 'How Much Do %s Cost?', 'dadsfam-seo' ) : __( 'How Much Does %s Cost?', 'dadsfam-seo' ), $art . $caser( $plain ) ),
			);
		} else {
			$titles = array(
				/* translators: %s: the topic. */
				sprintf( $plural ? __( 'What Are %s? A Plain-English Guide', 'dadsfam-seo' ) : __( 'What Is %s? A Plain-English Guide', 'dadsfam-seo' ), $art . $caser( $plain ) ),
				/* translators: %s: the topic. */
				sprintf( __( '%s: What It Is and Why It Matters', 'dadsfam-seo' ), $caser( $plain ) ),
			);
			if ( $plural ) {
				/* translators: %s: the topic. */
				$titles[1] = sprintf( __( '%s: What They Are and Why They Matter', 'dadsfam-seo' ), $caser( $plain ) );
			}
		}
		if ( 'commercial' === $kind && '' !== $place['country'] && 0 !== strpos( $place['country'], 'the ' ) ) {
			/* translators: 1: a keyword or topic, 2: a city or country. */
			$titles[] = sprintf( __( '%1$s in %2$s', 'dadsfam-seo' ), $caser( $plain ), $place['country'] );
		}
		// Never the title another page already has.
		$have   = array_values( self::all_titles() );
		$titles = array_values(
			array_filter(
				$titles,
				static function ( $t ) use ( $have ) {
					$t = DFSEO_Analysis::normalise_text( $t );
					foreach ( $have as $h ) {
						if ( $h === $t || 0 === strpos( $h, $t . ' ' ) ) {
							return false;
						}
					}
					return true;
				}
			)
		);
		return array(
			'topic'     => $cased,
			'known'     => $known,
			'kind'      => $kind,
			'questions' => $questions,
			'related'   => $related,
			// Names spelled right in every heading too ("Google Drive", not
			// "google drive") (2.17.1).
			'sections'  => array_map(
				static function ( $h ) use ( $topic ) {
					return self::keep_typed( (string) $h, $topic );
				},
				$sections
			),
			'words'     => $words,
			'links'     => $links,
			'exists'    => $exists,
			'titles'    => array_map( array( 'DFSEO_AI_Lang', 'respell' ), $titles ),
			'schema'    => $is_how ? 'HowTo' : 'Article',
		);
	}

	/**
	 * For a brief: the site's pages to link to (content, not Contact or a
	 * log-in page), the one that already covers the subject (if any), and
	 * how long the new page should be: a little more than its neighbours.
	 *
	 * @param string $plain   The subject.
	 * @param bool   $cost    The brief is about prices.
	 * @param int    $words   Length asked for, or 0.
	 * @param int    $exclude A page to leave out (the one being planned).
	 * @return array{0:array,1:array|null,2:int}
	 */
	private static function outline_pages( string $plain, bool $cost, int $words, int $exclude = 0 ): array {
		// Pages it should link to (content, not Contact or a log-in page),
		// and whether one already covers the topic.
		$skip = array_flip( array_filter( array( class_exists( 'DFSEO_Content' ) ? DFSEO_Content::front_page_id() : 0, (int) get_option( 'page_for_posts' ), $exclude ) ) );
		$apps = class_exists( 'DFSEO_Content' ) ? DFSEO_Content::app_pages() + DFSEO_Content::site_pages() : array();
		$near = array();
		// Found by what it is, not where: "divorce in South Africa" is near
		// the divorce page, not the hosting page that also says South Africa.
		$core = trim( (string) preg_replace( '/\s+(?:in|near|around)\s+(?:the\s+)?[\p{L}\'-]+(?:\s+[\p{L}\'-]+){0,2}$/iu', '', $plain ) );
		foreach ( DFSEO_AI_Mind::nearest( '' !== $core ? $core : $plain, 12 ) as $pid => $sim ) {
			$p = get_post( (int) $pid );
			if ( ! $p instanceof WP_Post || isset( $skip[ $pid ] ) || isset( $apps[ $pid ] ) || '' !== self::nav_keyword( self::page( $p ) ) ) {
				continue;
			}
			$near[ $pid ] = $sim;
			if ( count( $near ) >= 6 ) {
				break;
			}
		}
		$links  = array();
		$exists = null;
		$want   = DFSEO_AI_Lang::key( $plain );
		foreach ( $near as $pid => $sim ) {
			$t = html_entity_decode( wp_strip_all_tags( get_the_title( $pid ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( null === $exists ) {
				// A page about exactly this, or a section of one that asks it
				// ("What hosting costs" on the hosting page, for "hosting prices").
				$g    = self::page( get_post( (int) $pid ) );
				$same = $sim >= 0.6 || DFSEO_AI_Lang::key( self::strip_place( $g['keyword'], $g ) ) === $want || DFSEO_AI_Lang::key( self::strip_place( self::title_keyword( $g['title'] ), $g ) ) === $want || DFSEO_AI_Lang::key( self::strip_place( $t, $g ) ) === $want;
				$part = '';
				if ( ! $same ) {
					foreach ( (array) $g['sections']['items'] as $s ) {
						$hq = DFSEO_AI_Lang::to_question( (string) $s['heading'], $g['context'], self::topic_np( $g ), (string) $s['text'] );
						if ( '' !== $hq && ( $cost ? 'cost' === DFSEO_AI_Lang::aspect( $hq ) : true ) && ! array_diff( DFSEO_AI_Lang::stems_of( $plain ), DFSEO_AI_Lang::stems_of( $hq . ' ' . $g['title'] ) ) && array_intersect( DFSEO_AI_Lang::stems_of( $plain ), DFSEO_AI_Lang::stems_of( $hq ) ) ) {
							$part = (string) $s['heading'];
							break;
						}
					}
				}
				if ( $same || '' !== $part ) {
					$exists = array(
						'id'      => (int) $pid,
						'title'   => $t,
						'url'     => (string) get_permalink( $pid ),
						'section' => $part,
					);
				}
			}
			$links[] = array(
				'id'     => (int) $pid,
				'title'  => $t,
				'url'    => (string) get_permalink( $pid ),
				'anchor' => self::anchor_for( (int) $pid ),
				'sim'    => $sim,
			);
		}
		// Length: a little more than the site's similar pages.
		if ( $words <= 0 ) {
			$counts = array();
			foreach ( array_keys( $near ) as $pid ) {
				$fp = get_post_meta( (int) $pid, DFSEO_Brain::META, true );
				if ( is_array( $fp ) && (int) ( $fp['w'] ?? 0 ) > 100 ) {
					$counts[] = (int) $fp['w'];
				}
			}
			sort( $counts );
			$median = $counts ? $counts[ (int) floor( count( $counts ) / 2 ) ] : 900;
			$words  = (int) ( round( max( 600, min( 2500, 1.2 * $median ) ) / 50 ) * 50 );
		}
		return array( $links, $exists, $words );
	}

	/**
	 * A brief for a page that answers one question people search ("How much
	 * does a divorce cost in South Africa?"): the question is the title, the
	 * page opens with its answer, and the sections are what a full answer to
	 * that kind of question covers, then the questions people search next to
	 * it (2.17.0).
	 *
	 * @param string $topic   The question.
	 * @param int    $words   Length asked for, or 0.
	 * @param int    $exclude A page to leave out (the one being planned).
	 * @return array Same shape as outline(), with kind 'question'.
	 */
	private static function question_outline( string $topic, int $words, int $exclude = 0 ): array {
		$site                           = self::site_text();
		$style                          = self::site_style();
		$q                              = rtrim( trim( $topic ), "? \t" );
		$q                              = (string) preg_replace( '/(?<![\p{L}])i(?![\p{L}\'])/u', 'I', self::site_cased( $q, $site ) );
		$question                       = DFSEO_AI_Lang::respell( DFSEO_AI_Lang::upper_first( $q ) . '?' );
		$aspect                         = DFSEO_AI_Lang::aspect( $question );
		$subject                        = self::question_subject( $question );
		$plain                          = '' !== $subject ? $subject : strtolower( $q );
		$known                          = DFSEO_AI_Mind::knows( $plain );
		list( $links, $exists, $words ) = self::outline_pages( $plain, 'cost' === $aspect, $words, $exclude );

		// What a full answer to this kind of question covers.
		$plan     = array(
			'cost'     => array( __( 'What changes the price', 'dadsfam-seo' ), __( 'What you get for the money', 'dadsfam-seo' ), __( 'How to pay less', 'dadsfam-seo' ) ),
			'time'     => array( __( 'What makes it take longer', 'dadsfam-seo' ), __( 'How to speed it up', 'dadsfam-seo' ) ),
			'often'    => array( __( 'How often, case by case', 'dadsfam-seo' ), __( 'Signs it is time', 'dadsfam-seo' ) ),
			'compare'  => array( __( 'The main differences', 'dadsfam-seo' ), __( 'What each costs', 'dadsfam-seo' ), __( 'Which one to choose', 'dadsfam-seo' ) ),
			'need'     => array( __( 'What you need', 'dadsfam-seo' ), __( 'What helps but is not essential', 'dadsfam-seo' ) ),
			'list'     => array( __( 'The full list', 'dadsfam-seo' ), __( 'Which ones matter most', 'dadsfam-seo' ), __( 'What to do next', 'dadsfam-seo' ) ),
			'choose'   => array( __( 'What to look for', 'dadsfam-seo' ), __( 'Mistakes to avoid', 'dadsfam-seo' ), __( 'Questions to ask first', 'dadsfam-seo' ) ),
			'steps'    => array( __( 'What you need first', 'dadsfam-seo' ), __( 'Step by step', 'dadsfam-seo' ), __( 'Common mistakes', 'dadsfam-seo' ) ),
			'explain'  => array( __( 'How it works, step by step', 'dadsfam-seo' ), __( 'An example', 'dadsfam-seo' ) ),
			'benefits' => array( __( 'The main benefits', 'dadsfam-seo' ), __( 'The downsides', 'dadsfam-seo' ) ),
			'why'      => array( __( 'The main reasons', 'dadsfam-seo' ), __( 'What happens if you ignore it', 'dadsfam-seo' ), __( 'What to do about it', 'dadsfam-seo' ) ),
			'define'   => array( __( 'How it works', 'dadsfam-seo' ), __( 'Why it matters', 'dadsfam-seo' ), __( 'An example', 'dadsfam-seo' ) ),
			'yesno'    => array( __( 'When the answer is different', 'dadsfam-seo' ), __( 'What to do next', 'dadsfam-seo' ) ),
		);
		$sections = $plan[ $aspect ] ?? array( __( 'The details', 'dadsfam-seo' ), __( 'What to do next', 'dadsfam-seo' ) );
		array_unshift( $sections, __( 'The short answer', 'dadsfam-seo' ) );

		// The questions people search next to it, from the site's own data.
		$questions = array();
		$seen      = array( DFSEO_AI_Lang::question_key( $question ) => true );
		$mine      = array_flip( DFSEO_AI_Lang::stems_of( $plain ) );
		$pages     = array_keys( DFSEO_AI_Mind::nearest( $plain, 6 ) );
		if ( $exists ) {
			array_unshift( $pages, (int) $exists['id'] );
		}
		foreach ( array_unique( $pages ) as $pid ) {
			$post = get_post( (int) $pid );
			if ( ! $post instanceof WP_Post || ! class_exists( 'DFSEO_Brain_Demand' ) ) {
				continue;
			}
			foreach ( DFSEO_Brain_Demand::queries_for( (int) $pid ) as $r ) {
				$query = (string) $r['query'];
				if ( ! self::is_question_query( $query ) || ! array_intersect_key( array_flip( DFSEO_AI_Lang::stems_of( $query ) ), $mine ) ) {
					continue;
				}
				$ask = self::query_question( $query, self::page( $post ) );
				$key = DFSEO_AI_Lang::question_key( $ask );
				if ( '' !== $key && ! isset( $seen[ $key ] ) ) {
					$seen[ $key ] = true;
					$questions[]  = $ask;
				}
			}
			if ( count( $questions ) >= 4 ) {
				break;
			}
		}

		$title  = self::keep_typed( $style['title_case'] ? DFSEO_Brain_Text::title_case_from( $question, $site ) : $question, $topic );
		$have   = array_values( self::all_titles() );
		$titles = in_array( DFSEO_Analysis::normalise_text( $title ), $have, true ) ? array() : array( $title );
		return array(
			'topic'     => DFSEO_Analysis::normalise_text( rtrim( $question, '?' ) ),
			'question'  => $question,
			'subject'   => $plain,
			'aspect'    => $aspect,
			'known'     => $known,
			'kind'      => 'question',
			'questions' => array_slice( $questions, 0, 4 ),
			'related'   => array(),
			'sections'  => $sections,
			'words'     => $words,
			'links'     => $links,
			'exists'    => $exists,
			'titles'    => array_map( array( 'DFSEO_AI_Lang', 'respell' ), $titles ),
			'schema'    => 'steps' === $aspect ? 'HowTo' : 'Article',
		);
	}

	/**
	 * What a question asks about, without the asking: "How much does a
	 * divorce cost in South Africa?" is about "divorce in south africa",
	 * "Why is website speed important?" about "website speed".
	 *
	 * @param string $question Question.
	 * @return string Lower case; '' when nothing is left.
	 */
	public static function question_subject( string $question ): string {
		$q = strtolower( trim( rtrim( trim( DFSEO_AI_Lang::normal( $question ) ), '?' ) ) );
		// "How much does a divorce cost in South Africa?", "How long does a
		// transfer take in winter?": the asking is around the subject.
		if ( preg_match( '/^how (much|long) (?:does|do|is|are|will|would|should|did)\s+(?:it (?:cost|take) to\s+)?(.+)$/', $q, $m ) ) {
			$rest = 'much' === $m[1] ? '(?:cost|costs|charge|charges|be)' : '(?:take|takes|last|lasts)';
			$q    = trim( (string) preg_replace( '/\s+' . $rest . '\b/', '', $m[2], 1 ) );
			return trim( (string) preg_replace( '/^(?:a|an|the|my|your|our)\s+/', '', $q ) );
		}
		$frames = array(
			'/^how much (?:does|do|is|are|will|would|should|did)\s+(?:it cost to\s+)?(.+?)(?:\s+(?:cost|costs|charge|charges|be))?$/',
			'/^how long (?:does|do|will|would|should)\s+(?:it take to\s+)?(.+?)(?:\s+(?:take|last|takes|lasts))?$/',
			'/^how often (?:should|do|does|must|can)\s+(?:i|you|we)\s+(.+)$/',
			'/^what (?:is|are|\x27s) the (?:difference|differences) between (.+)$/',
			'/^what does (.+?) mean$/',
			'/^what (?:is|are|was|were|\x27s)\s+(.+)$/',
			'/^why (?:is|are|does|do|should|would|did)\s+(.+?)(?:\s+(?:important|matter|matters|needed|necessary|happen|happening))?$/',
			'/^how (?:do|does|can|should|would|could)\s+(?:i|you|we|they)\s+(.+)$/',
			'/^how (?:does|do|is|are)\s+(.+?)(?:\s+(?:work|works|happen|done))?$/',
			'/^(?:which|who|where|when)\s+(?:is|are|does|do|should|can|will)\s+(.+)$/',
			'/^(?:is|are|can|does|do|should|will|could|would)\s+(.+)$/',
		);
		foreach ( $frames as $re ) {
			if ( preg_match( $re, $q, $m ) ) {
				$q = trim( (string) $m[1] );
				break;
			}
		}
		$q = (string) preg_replace( '/^(?:i|you|we|they)\s+/', '', $q );
		$q = (string) preg_replace( '/^(?:a|an|the|my|your|our)\s+/', '', $q );
		$q = (string) preg_replace( '/\s+(?:important|worth it)$/', '', $q );
		return trim( $q );
	}

	/**
	 * The site's own words, the way it writes them (WordPress, SEO, Cape
	 * Town): its titles and the ideas it knows, for casing new text.
	 *
	 * @return string
	 */
	private static function site_text(): string {
		static $text = null;
		if ( null !== $text ) {
			return $text;
		}
		global $wpdb;
		$titles = $wpdb->get_col( "SELECT post_title FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page','product') ORDER BY ID DESC LIMIT 300" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one small read per request.
		$lines  = array();
		foreach ( (array) $titles as $t ) {
			$lines[] = html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		// A few real sentences, so names are learned the way prose writes them.
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') ORDER BY ID DESC LIMIT 20" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one small read per request.
		foreach ( (array) $ids as $id ) {
			$p = get_post( (int) $id );
			if ( $p instanceof WP_Post ) {
				$lines[] = DFSEO_AI_Lang::clip( DFSEO_Brain_Text::readable( (string) $p->post_content ), 1500 );
			}
		}
		$text = implode( "\n", $lines );
		return $text;
	}

	/**
	 * A phrase written the way the site writes it ("dkim" is "DKIM"), in
	 * sentence case.
	 *
	 * @param string $phrase Phrase.
	 * @param string $site   Site text (site_text()).
	 * @return string
	 */
	private static function site_cased( string $phrase, string $site ): string {
		$t = DFSEO_Brain_Text::title_case_from( $phrase, $site );
		return self::keep_typed( DFSEO_AI_Lang::sentence_case( $t, $site, false ), $phrase );
	}

	/**
	 * Words typed with capitals inside them stay that way: "DNS", "SEO",
	 * "WordPress" and "iPhone", as the person wrote them, even where the
	 * site has never used them yet (2.17.0).
	 *
	 * @param string $text  Text made from what was typed.
	 * @param string $typed What was typed.
	 * @return string
	 */
	private static function keep_typed( string $text, string $typed ): string {
		// Names everyone writes one way, typed in small letters ("dkim on
		// cpanel", "seo for woocommerce"): "DKIM on cPanel" (2.17.1).
		foreach ( self::KNOWN_NAMES as $name ) {
			if ( false !== stripos( $text, $name ) ) {
				$text = (string) preg_replace( '/(?<![\p{L}\p{N}])' . preg_quote( $name, '/' ) . '(?![\p{L}\p{N}])/iu', $name, $text );
			}
		}
		// A name typed with a capital after the first word ("best braai
		// spots in Durbanville", "for a Cape Town business") keeps it too,
		// unless every word was typed with one (2.17.2).
		$upper = ! preg_match( '/(?:^|[^\p{L}\p{N}\'-])\p{Ll}\p{L}{3}/u', $typed );
		foreach ( (array) preg_split( '/[^\p{L}\p{N}\'-]+/u', trim( $typed ), -1, PREG_SPLIT_NO_EMPTY ) as $i => $w ) {
			$w = trim( (string) $w, "'-" );
			if ( function_exists( 'mb_strlen' ) ? mb_strlen( $w ) < 2 : strlen( $w ) < 2 ) {
				continue;
			}
			if ( ( preg_match( '/^.\X*\p{Lu}/u', $w ) || ( ! $upper && $i > 0 && preg_match( '/^\p{Lu}\p{Ll}/u', $w ) ) ) && preg_match( '/\p{L}/u', $w ) ) {
				$text = (string) preg_replace( '/(?<![\p{L}\p{N}])' . preg_quote( $w, '/' ) . '(?![\p{L}\p{N}])/iu', $w, $text );
			}
		}
		return $text;
	}

	/**
	 * The words to link to a page with: its focus keyword, or its title.
	 *
	 * @param int $post_id Page.
	 * @return string
	 */
	public static function anchor_for( int $post_id ): string {
		$k = trim( (string) get_post_meta( $post_id, '_dfseo_focus_keyword', true ) );
		if ( '' !== $k ) {
			return $k;
		}
		return DFSEO_Brain_Text::clean_title( (string) get_the_title( $post_id ) );
	}

	// ─── Rewriting ──────────────────────────────────────────────────────────

	/**
	 * A text rewritten for a goal, by rules only: plainer, shorter, or
	 * fitted to a description or a title.
	 *
	 * @param string $text Text.
	 * @param string $goal plain | shorter | description | title.
	 * @return string
	 */
	public static function rewrite( string $text, string $goal = 'plain' ): string {
		$text = DFSEO_AI_Lang::normal( $text );
		switch ( $goal ) {
			case 'title':
				$t = DFSEO_AI_Lang::plain_english( $text, true );
				while ( DFSEO_AI_Lang::px( $t ) > DFSEO_AI_Lang::TITLE_PX && str_word_count( $t ) > 3 ) {
					$t = DFSEO_AI_Lang::clip( $t, max( 10, DFSEO_AI_Lang::len( $t ) - 6 ) );
				}
				return $t;
			case 'description':
				$t = self::tighten( $text );
				if ( DFSEO_AI_Lang::len( $t ) <= self::DESC_MAX ) {
					return $t;
				}
				$out = '';
				foreach ( DFSEO_AI_Lang::sentences( $t, 3 ) as $s ) {
					if ( DFSEO_AI_Lang::len( trim( $out . ' ' . $s ) ) > self::DESC_MAX ) {
						break;
					}
					$out = trim( $out . ' ' . $s );
				}
				return '' !== $out ? $out : DFSEO_AI_Lang::clip( $t, self::DESC_MAX - 1 ) . "\u{2026}";
			case 'shorter':
				$out = array();
				foreach ( DFSEO_AI_Lang::sentences( $text, 1 ) as $s ) {
					$out[] = self::tighten( $s );
				}
				return implode( ' ', $out );
			default:
				$out = array();
				foreach ( DFSEO_AI_Lang::sentences( $text, 1 ) as $s ) {
					$out[] = DFSEO_AI_Lang::split_long( DFSEO_AI_Lang::plain_english( $s, false ) );
				}
				return implode( ' ', $out );
		}
	}

	// ─── Alt text ───────────────────────────────────────────────────────────

	/**
	 * Alt text for a picture on a page, and where it came from: the logo, a
	 * decoration (no alt text is right), its caption, the words the camera
	 * or photographer saved in it, the product (and its variation), the
	 * page it leads, the caption under it, its file name (only when every
	 * word is on the page), the heading above it, or the page title.
	 *
	 * @param int          $att  Attachment.
	 * @param WP_Post|null $post Page it is on.
	 * @return array{text:string,confidence:float,why:string,from:string,decorative:bool}|null
	 */
	public static function alt( int $att, ?WP_Post $post = null ): ?array {
		$a = get_post( $att );
		if ( ! $a instanceof WP_Post || ! wp_attachment_is_image( $att ) ) {
			return null;
		}
		$site = html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$res  = static function ( string $text, float $conf, string $from, string $why, bool $decorative = false ): array {
			return array(
				'text'       => $decorative ? '' : DFSEO_AI_Lang::clip( DFSEO_AI_Lang::upper_first( trim( $text ) ), 125 ),
				'confidence' => $conf,
				'why'        => $why,
				'from'       => $from,
				'decorative' => $decorative,
			);
		};
		// The site's logo or icon.
		if ( (int) get_theme_mod( 'custom_logo' ) === $att || (int) get_option( 'site_icon' ) === $att ) {
			/* translators: %s: site name. */
			return $res( sprintf( __( '%s logo', 'dadsfam-seo' ), $site ), 0.95, 'logo', __( 'This is your site\'s logo, so its alt text is your name and "logo".', 'dadsfam-seo' ) );
		}
		$meta = wp_get_attachment_metadata( $att );
		$file = (string) get_post_meta( $att, '_wp_attached_file', true );
		$base = strtolower( pathinfo( $file, PATHINFO_FILENAME ) );
		$wid  = (int) ( $meta['width'] ?? 0 );
		$hei  = (int) ( $meta['height'] ?? 0 );
		// Decoration: tiny images, dividers, spacers, backgrounds, patterns.
		if ( ( $wid > 0 && $wid <= 40 && $hei > 0 && $hei <= 40 ) || preg_match( '/(^|[-_ ])(divider|spacer|separator|bg|background|pattern|texture|ornament|shape|blob|wave|gradient|line)([-_ \d]|$)/', $base ) ) {
			return $res( '', 0.85, 'decorative', __( 'A decoration (a divider, background or tiny shape): screen readers should skip it, so it is best left without alt text.', 'dadsfam-seo' ), true );
		}
		// A caption without its photo credit: "Photo: Jane Doe on Unsplash"
		// says who took the picture, not what it shows (2.17.1).
		$caption = self::unlabel( DFSEO_Brain_Text::strip_credit( (string) $a->post_excerpt ) );
		if ( '' !== $caption && str_word_count( $caption ) >= 2 ) {
			return $res( $caption, 0.86, 'caption', __( 'Taken from the caption you wrote for this picture.', 'dadsfam-seo' ) );
		}
		// What the photographer or camera saved in the picture (IPTC/EXIF).
		$im = (array) ( $meta['image_meta'] ?? array() );
		foreach ( array( 'caption', 'title' ) as $k ) {
			$v = DFSEO_Brain_Text::strip_credit( (string) ( $im[ $k ] ?? '' ) );
			if ( '' !== $v && str_word_count( $v ) >= 3 && ! preg_match( '/^(img|dsc|untitled|photo|image)[\s_-]*\d*$/i', $v ) && ! preg_match( '/[a-f0-9]{8,}/i', $v ) ) {
				return $res( $v, 0.8, 'embedded', __( 'Taken from the description saved inside the picture by the photographer or camera.', 'dadsfam-seo' ) );
			}
		}
		if ( ! $post instanceof WP_Post ) {
			$parent = (int) $a->post_parent;
			$post   = $parent > 0 ? get_post( $parent ) : null;
		}
		if ( ! $post instanceof WP_Post ) {
			return null;
		}
		$title = DFSEO_Brain_Text::clean_title( (string) $post->post_title );
		$html  = (string) $post->post_content;
		$page  = DFSEO_AI_Lang::normal( $html );
		// The picture's own name, when it says what the picture shows
		// ("Opus 5.5 for WordPress - developer working late at night",
		// "padlock beside a laptop") (2.17.1). Spelled the way the page
		// spells it when it was all one case.
		$name  = DFSEO_Brain_Text::picture_name( $att );
		$named = '';
		$known = 0.0;
		if ( $name ) {
			$named = $name['cased'] ? $name['text'] : DFSEO_AI_Lang::sentence_case( DFSEO_Brain_Text::title_case_from( self::join_names( strtolower( $name['text'] ), $page ), $page ), $page );
			$vocab = DFSEO_Brain_Text::stems( DFSEO_Brain_Text::unique_words( $post ) );
			$hits  = 0;
			foreach ( $name['words'] as $w ) {
				$hits += isset( $vocab[ DFSEO_Brain_Text::stem( $w ) ] ) ? 1 : 0;
			}
			$known = $hits / count( $name['words'] ); // How much of it the page itself says.
		}
		$name_why = __( 'Taken from the picture\'s own name, which says what it shows.', 'dadsfam-seo' );
		if ( 'product' === $post->post_type ) {
			$variation = self::variation_for( $att, (int) $post->ID );
			if ( '' !== $variation ) {
				/* translators: 1: product, 2: the variation, such as "Red, Large". */
				return $res( sprintf( __( '%1$s – %2$s', 'dadsfam-seo' ), $title, $variation ), 0.9, 'variation', __( 'This photo shows one variation of the product, so its alt text names the product and the variation.', 'dadsfam-seo' ) );
			}
			if ( '' !== $title ) {
				return $res( $title, 0.88, 'product', __( 'This is a photo of the product, so its alt text is the product\'s own name — what screen readers and image search need.', 'dadsfam-seo' ) );
			}
		}
		if ( (int) get_post_thumbnail_id( $post ) === $att && '' !== $title ) {
			$one_word = str_word_count( $title ) < 2;
			// Its own name, when it says what the picture shows (2.17.1): one
			// you typed for it in the media library ("WordPress 7.1 update
			// checklist"), or one that says more than the title ("Opus 5.5 for
			// WordPress – developer working late at night").
			if ( $name && ! $name['stuffed'] && $known >= 0.5 && ( ( $name['phrase'] && self::adds_words( $name['words'], $title ) ) || ( $name['cased'] && count( $name['words'] ) >= 3 ) ) ) {
				return $res( $named, 0.8, 'name', $name_why );
			}
			// "Home" says nothing about the picture: its name instead, for you
			// to check.
			if ( $one_word ) {
				return $name && ! $name['stuffed'] ? $res( $named, 0.62, 'name', $name_why . ' ' . __( 'Worth a quick look before you apply it.', 'dadsfam-seo' ) ) : $res( $title, 0.55, 'featured', __( 'This is the page\'s main picture, so its alt text is the page\'s own title.', 'dadsfam-seo' ) );
			}
			return $res( self::alt_title( $title ), 0.78, 'featured', __( 'This is the page\'s main picture, so its alt text is the page\'s own title.', 'dadsfam-seo' ) );
		}
		// The caption under it on the page.
		if ( preg_match( '/<figure\b[^>]*>(?:(?!<\/figure>).)*wp-image-' . $att . '\b(?:(?!<\/figure>).)*<figcaption[^>]*>(.*?)<\/figcaption>/is', $html, $fm ) ) {
			$fc = self::unlabel( DFSEO_Brain_Text::strip_credit( DFSEO_AI_Lang::normal( (string) $fm[1] ) ) );
			if ( str_word_count( $fc ) >= 2 ) {
				return $res( $fc, 0.84, 'figcaption', __( 'Taken from the caption shown under the picture on your page.', 'dadsfam-seo' ) );
			}
		}
		// Its own name, when it describes the picture and the page says
		// most of it (2.17.1).
		if ( $name && $name['phrase'] && $known >= 0.5 ) {
			return $res( $named, 0.78, 'name', $name_why );
		}
		// Its own name, when every word of it is on the page: spelled the way
		// you typed it, or the way the page spells it (2.17.1).
		if ( $name && ! $name['stuffed'] && $known >= 1.0 ) {
			return $res( $named, 0.74, 'file', __( 'Built from the picture\'s file name. Every word of it also appears on your page, so it is spelled right and on topic.', 'dadsfam-seo' ) );
		}
		// Its file name, when every word of it is on the page.
		$alt = DFSEO_Brain_Text::alt_for_image( $att, $title, 'content', DFSEO_Brain_Text::stems( DFSEO_Brain_Text::unique_words( $post ) ) );
		if ( $alt && 'file' === $alt['from'] ) {
			// Spelled the way the page spells it: "DadsFam Backups Google
			// Drive", not "Dadsfam backups google drive" (2.17.1).
			return $res( DFSEO_AI_Lang::sentence_case( DFSEO_Brain_Text::title_case_from( $alt['text'], $page ), $page ), 0.74, 'file', __( 'Built from the picture\'s file name. Every word of it also appears on your page, so it is spelled right and on topic.', 'dadsfam-seo' ) );
		}
		// The heading of the section it sits in: a screenshot of a step shows
		// that step; any other picture under a heading that names something
		// most likely shows that thing.
		$pos = strpos( $html, 'wp-image-' . $att );
		if ( false !== $pos && preg_match_all( '/<h[2-4][^>]*>(.*?)<\/h[2-4]>/is', substr( $html, 0, $pos ), $hm ) ) {
			$h = trim( (string) preg_replace( '/^\s*(?:step\s*)?\d+[.):]?\s*/i', '', DFSEO_AI_Lang::normal( (string) end( $hm[1] ) ) ) );
			// "Add it to your phone": "it" is what the step before made ("Create
			// the mailbox"), so the alt text says "add the mailbox to your phone".
			$count = count( $hm[1] );
			if ( $count >= 2 && preg_match( '/\b(?:it|them)\b/i', $h ) ) {
				$prev = trim( (string) preg_replace( '/^\s*(?:step\s*)?\d+[.):]?\s*/i', '', DFSEO_AI_Lang::normal( (string) $hm[1][ $count - 2 ] ) ) );
				if ( DFSEO_AI_Lang::is_imperative( $prev ) && preg_match( '/^\p{L}+(?:\s+(?:up|out|in|on|off|down))?\s+((?:the|a|an|your)\s+[\p{L}\s-]{2,40})$/iu', $prev, $pm ) ) {
					$h = (string) preg_replace( '/\b(?:it|them)\b/i', strtolower( (string) $pm[1] ), $h, 1 );
				}
			}
			$words = DFSEO_AI_Lang::words( $h );
			// A screenshot by its name ("Screenshot 2026-…", "screen-grab-3"),
			// not a photo of a screen ("code-on-a-laptop-screen") (2.17.1).
			$shot = (bool) preg_match( '/screen[-_ ]?(?:shot|grab|capture)|^(?:capture|screen)[-_ ]?\d/', $base );
			if ( $shot && count( $words ) >= 2 && count( $words ) <= 12 ) {
				/* translators: %s: the step the screenshot shows. */
				return $res( sprintf( __( 'Screenshot: %s', 'dadsfam-seo' ), DFSEO_AI_Lang::lower_first( $h, $html ) ), 0.66, 'heading', __( 'A screenshot under this step, so it shows the step. Worth a quick look before you apply it.', 'dadsfam-seo' ) );
			}
			if ( count( $words ) >= 3 && count( $words ) <= 10 && ! in_array( $words[0], DFSEO_AI_Lang::TASK_VERBS, true ) && ! in_array( $words[0], self::ASKS, true ) && ! DFSEO_AI_Lang::is_question( $h ) && ! $name ) {
				return $res( $h, 0.6, 'heading', __( 'The picture sits under this heading, so it most likely shows what the heading names. Worth a quick look before you apply it.', 'dadsfam-seo' ) );
			}
		}
		// Its own name, offered for you to check: closer to what the picture
		// shows than the page title (2.17.1).
		if ( $name && ! $name['stuffed'] ) {
			return $res( $named, 0.62, 'name', $name_why . ' ' . __( 'Worth a quick look before you apply it.', 'dadsfam-seo' ) );
		}
		if ( '' !== $title ) {
			return $res( $title, 0.55, 'title', __( 'The picture\'s file name does not match your page, so this uses the page title. Worth a quick look before you apply it.', 'dadsfam-seo' ) );
		}
		return null;
	}

	/**
	 * A caption without the label in front of it: "Photo: The view over
	 * Table Mountain" is "The view over Table Mountain". A screen reader
	 * already says it is a picture (2.17.1).
	 *
	 * @param string $caption Caption.
	 * @return string
	 */
	private static function unlabel( string $caption ): string {
		$c = trim( (string) preg_replace( '/^(?:photo(?:graph)?|image|picture|pic|screenshot|illustration|graphic)\s*[:\x{2013}\x{2014}-]\s*/iu', '', trim( $caption ) ) );
		return str_word_count( $c ) >= 2 ? DFSEO_AI_Lang::upper_first( $c ) : trim( $caption );
	}

	/**
	 * A page title said as alt text (2.17.1): without "[SOLVED]" or "(The
	 * Easy Way)", and only its first part when it is a long headline
	 * ("WordPress 7.1.2: A Critical Fix, and How to Check Your Fleet for…"
	 * is "WordPress 7.1.2: A Critical Fix").
	 *
	 * @param string $title Page title.
	 * @return string
	 */
	private static function alt_title( string $title ): string {
		$t = trim( (string) preg_replace( '/\s+/u', ' ', (string) preg_replace( '/\s*[(\[][^)\]]*[)\]]\s*/u', ' ', $title ) ) );
		if ( DFSEO_AI_Lang::len( $t ) > 80 && preg_match( '/^(.{8,}?)(?:,\s|\s[\x{2013}\x{2014}|]\s|\?\s|:\s(?=.{40,}))/u', $t, $m ) ) {
			$head = rtrim( trim( $m[1] ), ' ,;:' );
			$t    = count( DFSEO_AI_Lang::words( $head ) ) >= 3 ? $head : $t;
		}
		return '' !== $t ? $t : $title;
	}

	/**
	 * Two words of a file name that the page writes as one ("dads fam" is
	 * "DadsFam", "any desk" is "AnyDesk"), joined (2.17.1).
	 *
	 * @param string $text Lower-case name.
	 * @param string $page The page's text.
	 * @return string
	 */
	private static function join_names( string $text, string $page ): string {
		$w   = preg_split( '/\s+/u', trim( $text ) );
		$out = array();
		$n   = count( $w );
		for ( $i = 0; $i < $n; $i++ ) {
			$a = (string) $w[ $i ];
			$b = (string) ( $w[ $i + 1 ] ?? '' );
			if ( '' !== $b && preg_match( '/^\p{L}{3,}$/u', $a ) && preg_match( '/^\p{L}{3,}$/u', $b ) && preg_match( '/(?<![\p{L}\p{N}])(' . preg_quote( $a . $b, '/' ) . ')(?![\p{L}\p{N}])/iu', $page ) ) {
				$out[] = $a . $b;
				++$i;
				continue;
			}
			$out[] = $a;
		}
		return implode( ' ', $out );
	}

	/**
	 * Does a picture's name say something the title does not: two words or
	 * more it has and the title lacks (2.17.1)?
	 *
	 * @param string[] $words The name's words, lower case.
	 * @param string   $title The page title.
	 * @return bool
	 */
	private static function adds_words( array $words, string $title ): bool {
		$have = DFSEO_Brain_Text::stems( DFSEO_Brain_Text::words( DFSEO_Analysis::normalise_text( $title ) ) );
		$new  = 0;
		foreach ( $words as $w ) {
			$new += isset( $have[ DFSEO_Brain_Text::stem( $w ) ] ) ? 0 : 1;
		}
		return $new >= 2;
	}

	/**
	 * The variation a product photo belongs to ("Red, Large"), or ''.
	 *
	 * @param int $att        Attachment.
	 * @param int $product_id Product.
	 * @return string
	 */
	public static function variation_for( int $att, int $product_id ): string {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one indexed look-up per picture.
		$vid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_thumbnail_id' AND m.meta_value = %s WHERE p.post_parent = %d AND p.post_type = 'product_variation' LIMIT 1", (string) $att, $product_id ) );
		if ( $vid <= 0 || ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$v = wc_get_product( $vid );
		if ( ! $v || ! is_callable( array( $v, 'get_variation_attributes' ) ) ) {
			return '';
		}
		$vals = array();
		foreach ( (array) $v->get_variation_attributes() as $key => $val ) {
			if ( '' === (string) $val ) {
				continue;
			}
			$tax    = str_replace( 'attribute_', '', (string) $key );
			$term   = taxonomy_exists( $tax ) ? get_term_by( 'slug', (string) $val, $tax ) : false;
			$vals[] = $term ? $term->name : ucwords( str_replace( '-', ' ', (string) $val ) );
		}
		return implode( ', ', $vals );
	}

	// ─── Everything for one page ────────────────────────────────────────────

	/**
	 * Every suggestion for a page, or one kind of them: what the AI ability,
	 * the editor and the AI assistant show.
	 *
	 * @param WP_Post $post The page.
	 * @param string  $what all | titles | descriptions | keywords | questions | faqs | answer | takeaways | alt | review.
	 * @return array
	 */
	public static function suggest( WP_Post $post, string $what = 'all' ): array {
		$all = 'all' === $what;
		$out = array(
			'post_id' => (int) $post->ID,
			'title'   => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'now'     => array(
				'title'       => self::effective_title( $post ),
				'description' => (string) get_post_meta( $post->ID, '_dfseo_meta_desc', true ),
				'keyword'     => (string) get_post_meta( $post->ID, '_dfseo_focus_keyword', true ),
			),
		);
		if ( $all || 'titles' === $what ) {
			$out['titles'] = self::titles( $post, 4 );
		}
		if ( $all || 'descriptions' === $what ) {
			$out['descriptions'] = self::descriptions( $post, 4 );
		}
		if ( $all || 'keywords' === $what ) {
			$out['keywords'] = self::keywords( $post, 6 );
		}
		if ( $all || 'questions' === $what ) {
			$out['questions'] = self::questions( $post, 8 );
		}
		if ( $all || 'faqs' === $what ) {
			$out['faqs'] = self::faqs( $post, 6 );
		}
		if ( $all || 'answer' === $what ) {
			$out['answer'] = self::direct_answer( $post );
		}
		if ( $all || 'takeaways' === $what ) {
			$out['takeaways'] = self::takeaways( $post, 3 );
		}
		if ( $all || 'alt' === $what ) {
			$out['alt'] = array();
			$ids        = array( (int) get_post_thumbnail_id( $post ) );
			if ( preg_match_all( '/wp-image-(\d+)/', (string) $post->post_content, $m ) ) {
				$ids = array_merge( $ids, array_map( 'intval', $m[1] ) );
			}
			if ( 'product' === $post->post_type ) {
				$ids = array_merge( $ids, array_map( 'intval', array_filter( explode( ',', (string) get_post_meta( $post->ID, '_product_image_gallery', true ) ) ) ) );
			}
			foreach ( array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, 12 ) as $att ) {
				$a = self::alt( (int) $att, $post );
				if ( $a ) {
					$out['alt'][] = array_merge(
						array(
							'id'   => (int) $att,
							'now'  => (string) get_post_meta( (int) $att, '_wp_attachment_image_alt', true ),
							'file' => wp_basename( (string) get_post_meta( (int) $att, '_wp_attached_file', true ) ),
						),
						$a
					);
				}
			}
		}
		if ( $all || 'review' === $what ) {
			$out['review'] = self::review( $post );
		}
		return $out;
	}

	// ─── Review ─────────────────────────────────────────────────────────────

	/**
	 * Review a page: the plugin's own checks that cost the most points, then
	 * what DadsFam AI sees (searches it nearly ranks for, questions it does
	 * not answer, a mismatch with what people want, ideas its similar pages
	 * cover, links it should have), each with an example from the page.
	 *
	 * A log-in, account or form page gets one line: keep it out of Google.
	 *
	 * @param WP_Post $post The page.
	 * @return array{score:int,geo:int,items:array}
	 */
	public static function review( WP_Post $post ): array {
		$c     = self::page( $post );
		$items = array();
		$an    = class_exists( 'DFSEO_Core' ) && isset( DFSEO_Core::instance()->analysis ) ? DFSEO_Core::instance()->analysis : null;
		$over  = array( 'no_fetch' => true );
		foreach ( self::$state[ (int) $post->ID ] ?? array() as $k => $v ) {
			$over[ $k ] = $v; // The editor's unsaved fields, named as the analysis takes them.
		}
		$res = $an ? $an->analyse_post( (int) $post->ID, $over ) : array( 'checks' => array() );
		if ( $c['utility'] ) {
			$noindex = '1' === (string) get_post_meta( (int) $post->ID, '_dfseo_noindex', true );
			return array(
				'score' => (int) ( $res['seo_score'] ?? 0 ),
				'geo'   => (int) ( $res['geo_score'] ?? 0 ),
				'items' => array(
					array(
						'id'      => 'utility_page',
						'weight'  => $noindex ? 0.0 : 9.0,
						'text'    => $noindex
							? __( 'This page is part of how your site works (logging in, an account, a form), and it is already kept out of Google. Its SEO needs nothing else.', 'dadsfam-seo' )
							: __( 'This page is part of how your site works (logging in, an account, a form), not something people search for. Keep it out of Google; its keyword, title and length do not matter.', 'dadsfam-seo' ),
						'example' => $noindex ? '' : __( 'Tick "Keep out of search results" for it, or apply the fix the Brain has ready.', 'dadsfam-seo' ),
						'from'    => 'ai',
					),
				),
			);
		}
		$checks  = (array) $res['checks'];
		$no_desc = '' === trim( (string) get_post_meta( (int) $post->ID, '_dfseo_meta_desc', true ) );
		// Contact, About, the forum: people find them by your name. Length,
		// headings, pictures and answers for AI engines do not matter there;
		// a title and a description do (2.17.0).
		// The privacy policy and the terms (2.17.1): the same, and the
		// keyword's density with them; they are read, not searched.
		$nav_page = '' !== self::nav_keyword( $c ) || '' !== $c['site'];
		foreach ( $checks as $id => $chk ) {
			if ( ! in_array( (string) ( $chk['status'] ?? '' ), array( 'bad', 'ok' ), true ) || '' === (string) ( $chk['message'] ?? '' ) ) {
				continue;
			}
			if ( $nav_page && ( 0 === strpos( (string) $id, 'geo_' ) || 0 === strpos( (string) $id, 'readability_' ) || in_array( (string) $id, array( 'content_length', 'has_subheadings', 'has_images', 'keyword_density', 'has_external_links', 'title_length', 'keyword_in_subheadings', 'keyword_in_url', 'keyword_in_first_para', 'image_alt_keyword' ), true ) ) ) {
				continue;
			}
			// The H1 check says the same as the SEO title check when both fail.
			if ( 'keyword_in_h1' === $id && 'good' !== (string) ( $checks['keyword_in_title']['status'] ?? 'good' ) ) {
				continue;
			}
			// With no description at all, "add the keyword to it" is part of
			// "write one": one line, with a ready description (2.17.0).
			if ( 'keyword_in_meta_desc' === $id && $no_desc && isset( $checks['meta_desc_length'] ) ) {
				continue;
			}
			$text = wp_strip_all_tags( (string) $chk['message'] );
			if ( 'title_length' === $id ) {
				$now = self::effective_title( $post );
				if ( DFSEO_AI_Lang::px( $now ) > DFSEO_AI_Lang::TITLE_PX ) {
					$text = sprintf(
						/* translators: 1: the title Google shows now, 2: its width in pixels. */
						__( 'Google cuts "%1$s" off: it is %2$d pixels wide and only about 580 fit, so people see "…" instead of the end.', 'dadsfam-seo' ),
						$now,
						DFSEO_AI_Lang::px( $now )
					);
				} elseif ( DFSEO_AI_Lang::len( $now ) < 40 ) {
					$text = sprintf(
						/* translators: 1: the title Google shows now, 2: its length in characters. */
						__( 'Google shows "%1$s": %2$d characters where about 60 fit. The rest of the line can say what the page gives people.', 'dadsfam-seo' ),
						$now,
						DFSEO_AI_Lang::len( $now )
					);
				}
			}
			$items[] = array(
				'id'      => (string) $id,
				'weight'  => round( (float) $chk['weight'] - (float) $chk['score'], 2 ),
				'text'    => $text,
				'example' => self::example_for( (string) $id, $post ),
				'from'    => 'check',
			);
		}
		// The same title as another page: Google shows one of them.
		$twins = self::same_title_pages( $c );
		if ( $twins ) {
			$alt     = self::distinct_titles( $c );
			$items[] = array(
				'id'      => 'same_title',
				'weight'  => 7.0,
				/* translators: %s: the title. */
				'text'    => sprintf( __( 'Another page is also called "%s". In Google the two look like one page, and it may show the wrong one.', 'dadsfam-seo' ), $c['title'] ),
				/* translators: %s: an example: a title, a description or questions people ask. */
				'example' => $alt ? sprintf( __( 'For example: %s', 'dadsfam-seo' ), $alt[0] ) : __( 'Give each a title that says what is different about it, or merge them into one page.', 'dadsfam-seo' ),
				'from'    => 'ai',
			);
		}
		// Close to the top for a search.
		if ( class_exists( 'DFSEO_Brain_Demand' ) ) {
			$near = DFSEO_Brain_Demand::near_page_one()[ (int) $post->ID ] ?? null;
			if ( $near ) {
				$pos     = (float) $near['position'];
				$items[] = array(
					'id'      => 'near_page_one',
					'weight'  => 9.0,
					'text'    => $pos <= 10.5
						/* translators: 1: search, 2: position. */
						? sprintf( __( 'Google shows this page at position %2$s for "%1$s": page one, below the top three that get most of the clicks. A few changes could lift it.', 'dadsfam-seo' ), (string) $near['query'], number_format_i18n( $pos, 1 ) )
						/* translators: 1: search, 2: position. */
						: sprintf( __( 'Google shows this page at position %2$s for "%1$s", just past page one. A few changes could put it there.', 'dadsfam-seo' ), (string) $near['query'], number_format_i18n( $pos, 1 ) ),
					'example' => self::near_advice( $post, (string) $near['query'], $items ),
					'from'    => 'ai',
				);
			}
		}
		// People search "how to …" and the page gives no steps: point them
		// to the page that does.
		$guided = array();
		foreach ( $c['queries'] as $q ) {
			if ( (int) $q['impressions'] < 50 || 'steps' !== DFSEO_AI_Lang::aspect( (string) $q['query'] ) || count( self::steps_of( $c ) ) >= 2 ) {
				continue;
			}
			$guide = self::guide_for( (string) $q['query'], (int) $post->ID );
			if ( $guide ) {
				$guided[ DFSEO_AI_Lang::question_key( self::query_question( (string) $q['query'], $c ) ) ] = true;
				$items[] = array(
					'id'      => 'intent_steps',
					'weight'  => 6.0,
					/* translators: 1: search, 2: page title. */
					'text'    => sprintf( __( 'People find this page searching "%1$s", but it gives no steps. Your page "%2$s" does.', 'dadsfam-seo' ), (string) $q['query'], $guide['title'] ),
					'example' => __( 'Add a short numbered list near the top, or link to that guide where the page talks about it.', 'dadsfam-seo' ),
					'from'    => 'ai',
				);
			}
			break;
		}
		// Questions people search that it does not answer.
		$open = array();
		foreach ( self::questions( $post, 8 ) as $q ) {
			if ( ! $q['answered'] && 'search' === $q['from'] && ! isset( $guided[ DFSEO_AI_Lang::question_key( $q['question'] ) ] ) ) {
				$open[] = $q['question'];
			}
		}
		if ( $open ) {
			$items[] = array(
				'id'      => 'unanswered_questions',
				'weight'  => 6.0,
				/* translators: %s: questions. */
				'text'    => sprintf( _n( 'People ask Google this and find your page, but the page does not answer it: %s', 'People ask Google these and find your page, but the page does not answer them: %s', count( $open ), 'dadsfam-seo' ), implode( ' ', array_slice( $open, 0, 3 ) ) ),
				'example' => __( 'Add each as a heading, with two or three plain sentences under it that answer it directly.', 'dadsfam-seo' ),
				'from'    => 'ai',
			);
		}
		// What people want against what the page offers.
		$buy   = 0;
		$learn = 0;
		$total = 0;
		foreach ( $c['queries'] as $q ) {
			$total += (int) $q['impressions'];
			$buy   += 'buy' === $q['intent'] ? (int) $q['impressions'] : 0;
			$learn += 'learn' === $q['intent'] ? (int) $q['impressions'] : 0;
		}
		$sells = 'product' === $c['kind'] || preg_match( '/\b(price|buy|order|add to cart|R\s?\d|\$\s?\d|quote|book now|contact us)\b/i', $c['text'] );
		if ( $total >= 50 && $buy >= 0.4 * $total && ! $sells ) {
			$items[] = array(
				'id'      => 'intent_buy',
				'weight'  => 6.0,
				'text'    => __( 'Most people who find this page want to buy or ask a price, but the page shows no price, no way to order and no call to action.', 'dadsfam-seo' ),
				'example' => __( 'Add the price (or "from R…"), what is included, and a clear button to order or ask for a quote near the top.', 'dadsfam-seo' ),
				'from'    => 'ai',
			);
		}
		if ( $total >= 50 && $learn >= 0.5 * $total && 'product' === $c['kind'] && $c['words'] < 300 ) {
			$items[] = array(
				'id'      => 'intent_learn',
				'weight'  => 5.0,
				'text'    => __( 'Most people who find this product are looking for information, not to buy yet, and the page says little.', 'dadsfam-seo' ),
				'example' => __( 'Answer what they ask (how it works, what it is for, how to choose) in a few short paragraphs, or link to a guide that does.', 'dadsfam-seo' ),
				'from'    => 'ai',
			);
		}
		// An old year in the title.
		if ( preg_match( '/\b(20\d{2})\b/', $c['title'], $ym ) && (int) $ym[1] < (int) wp_date( 'Y' ) ) {
			$items[] = array(
				'id'      => 'old_year',
				'weight'  => 4.0,
				/* translators: %s: the year in the title. */
				'text'    => sprintf( __( 'The title still says %s: people skip results that look out of date.', 'dadsfam-seo' ), $ym[1] ),
				'example' => __( 'Update the page and the year, or take the year out of the title.', 'dadsfam-seo' ),
				'from'    => 'ai',
			);
		}
		// Ideas its similar pages cover and it does not (not for the front
		// page, which is about everything).
		if ( class_exists( 'DFSEO_AI_Mind' ) && 'home' !== $c['kind'] ) {
			$in_topic = null !== DFSEO_AI_Mind::topic_of( (int) $post->ID );
			$similar  = self::similar_content( (int) $post->ID, 4 );
			$mine     = array();
			foreach ( DFSEO_AI_Mind::concepts_of( (int) $post->ID, 12 ) as $k ) {
				$mine[ $k['key'] ] = true;
			}
			$missing = array();
			// Not another page's own subject ("invoice manager" is that page's
			// to cover; a link does it), not the site's own name ("DadsFam
			// Anti-Spam") and not a version or a filler ("7.0.4", "pro
			// add-on") (2.17.1).
			$others  = self::taken_keywords( (int) $post->ID );
			$context = DFSEO_AI_Mind::context_keys();
			$theirs  = static function ( string $name ) use ( $others ): bool {
				$n = ' ' . DFSEO_Analysis::normalise_text( $name ) . ' ';
				foreach ( array_keys( $others ) as $k ) {
					if ( false !== strpos( ' ' . $k . ' ', $n ) ) {
						return true;
					}
				}
				return false;
			};
			foreach ( array_keys( $similar ) as $sid ) {
				foreach ( DFSEO_AI_Mind::concepts_of( (int) $sid, 6 ) as $k ) {
					if ( isset( $mine[ $k['key'] ] ) || self::on_page( (string) $k['name'], $c ) || ! DFSEO_AI_Lang::is_thing( (string) $k['name'] ) || ! DFSEO_AI_Mind::nameable( (string) $k['name'] ) ) {
						continue;
					}
					$brand = false;
					foreach ( explode( ' ', (string) $k['key'] ) as $st ) {
						$brand = $brand || isset( $context[ $st ] );
					}
					$parts = explode( ' ', (string) $k['key'] );
					if ( $brand || in_array( $parts[0], array( 'pro', 'premium', 'free', 'paid' ), true ) || $theirs( (string) $k['name'] ) ) {
						continue;
					}
					$missing[ $k['name'] ] = ( $missing[ $k['name'] ] ?? 0 ) + 1;
				}
			}
			arsort( $missing );
			$missing = array_keys(
				array_filter(
					$missing,
					static function ( $n ) {
						return $n >= 2;
					}
				)
			);
			if ( $missing ) {
				$items[] = array(
					'id'      => 'related_topics',
					'weight'  => 3.0,
					/* translators: %s: ideas. */
					'text'    => sprintf( __( 'Your pages on the same subject also cover %s; this one does not mention them.', 'dadsfam-seo' ), implode( ', ', array_slice( $missing, 0, 4 ) ) ),
					'example' => __( 'A short section on each makes the page the fuller answer.', 'dadsfam-seo' ),
					'from'    => 'ai',
				);
			}
			$fp      = get_post_meta( (int) $post->ID, DFSEO_Brain::META, true );
			$links   = array_flip( array_map( 'intval', is_array( $fp ) ? (array) ( $fp['l'] ?? array() ) : array() ) );
			$suggest = array();
			foreach ( $similar as $sid => $sim ) {
				if ( ! isset( $links[ $sid ] ) && ! in_array( (int) $sid, $twins, true ) && $sim >= ( $in_topic ? 0.2 : 0.35 ) ) {
					$suggest[] = '"' . html_entity_decode( wp_strip_all_tags( get_the_title( $sid ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) . '"';
				}
			}
			if ( $suggest ) {
				$items[] = array(
					'id'      => 'related_links',
					'weight'  => 3.5,
					/* translators: %s: page titles. */
					'text'    => sprintf( __( 'It does not link to your closest pages on the same subject: %s.', 'dadsfam-seo' ), implode( ', ', array_slice( $suggest, 0, 3 ) ) ),
					'example' => __( 'Link to them where the text mentions what they are about.', 'dadsfam-seo' ),
					'from'    => 'ai',
				);
			}
		}
		// Plain English: long sentences and the passive voice.
		$sents   = $c['prose'];
		$long    = 0;
		$passive = 0;
		$example = '';
		foreach ( $sents as $s ) {
			if ( str_word_count( $s ) > 25 ) {
				++$long;
				if ( '' === $example ) {
					$split = DFSEO_AI_Lang::split_long( $s );
					if ( $split !== $s ) {
						$example = $split;
					}
				}
			}
			$passive += DFSEO_AI_Lang::passive( $s ) ? 1 : 0;
		}
		if ( count( $sents ) >= 8 && $long > 0.25 * count( $sents ) ) {
			$items[] = array(
				'id'      => 'long_sentences',
				'weight'  => 2.5,
				/* translators: 1: long sentences, 2: all sentences. */
				'text'    => sprintf( __( '%1$d of %2$d sentences are longer than 25 words. Short sentences are easier to read and easier for answer engines to quote.', 'dadsfam-seo' ), $long, count( $sents ) ),
				'example' => $example,
				'from'    => 'ai',
			);
		}
		if ( count( $sents ) >= 8 && $passive > 0.2 * count( $sents ) ) {
			$items[] = array(
				'id'      => 'passive_voice',
				'weight'  => 1.5,
				/* translators: %d: sentences. */
				'text'    => sprintf( __( '%d sentences are in the passive voice ("is done by"). Say who does what.', 'dadsfam-seo' ), $passive ),
				'example' => '',
				'from'    => 'ai',
			);
		}
		// One item for links: the plugin's check, with the pages to link to.
		$ids = array_column( $items, 'id' );
		$rel = array_search( 'related_links', $ids, true );
		$int = array_search( 'has_internal_links', $ids, true );
		if ( false !== $rel && false !== $int ) {
			$items[ $int ]['example'] = $items[ $rel ]['text'];
			unset( $items[ $rel ] );
		}
		usort(
			$items,
			static function ( $a, $b ) {
				return $b['weight'] <=> $a['weight'];
			}
		);
		return array(
			'score' => (int) ( $res['seo_score'] ?? 0 ),
			'geo'   => (int) ( $res['geo_score'] ?? 0 ),
			'items' => $items,
		);
	}

	/**
	 * The pages most like this one that are content: not the front page, the
	 * blog page or a log-in or account page.
	 *
	 * @param int $post_id Page.
	 * @param int $n       How many.
	 * @return array<int,float> Page => similarity.
	 */
	public static function similar_content( int $post_id, int $n = 5 ): array {
		if ( ! class_exists( 'DFSEO_AI_Mind' ) ) {
			return array();
		}
		$skip = array_flip(
			array_filter(
				array(
					class_exists( 'DFSEO_Content' ) ? DFSEO_Content::front_page_id() : 0,
					(int) get_option( 'page_for_posts' ),
				)
			)
		);
		$apps = class_exists( 'DFSEO_Content' ) ? DFSEO_Content::app_pages() + DFSEO_Content::site_pages() : array();
		$out  = array();
		foreach ( DFSEO_AI_Mind::similar_pages( $post_id, $n + 4 ) as $pid => $sim ) {
			if ( isset( $skip[ $pid ] ) || isset( $apps[ $pid ] ) ) {
				continue;
			}
			$out[ $pid ] = $sim;
			if ( count( $out ) >= $n ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Another page of the site that walks through a search's steps, or null.
	 *
	 * @param string $query   Search ("how to set up dkim").
	 * @param int    $exclude This page.
	 * @return array{id:int,title:string}|null
	 */
	private static function guide_for( string $query, int $exclude ): ?array {
		if ( ! class_exists( 'DFSEO_AI_Mind' ) ) {
			return null;
		}
		$need = self::question_stems( $query );
		foreach ( array_keys( DFSEO_AI_Mind::nearest( $query, 6 ) ) as $pid ) {
			$p = get_post( (int) $pid );
			if ( ! $p instanceof WP_Post || (int) $pid === $exclude ) {
				continue;
			}
			$g = self::page( $p );
			if ( count( self::steps_of( $g ) ) < 2 ) {
				continue;
			}
			$have = array_flip( DFSEO_AI_Lang::stems_of( $g['title'] . ' ' . $g['task'] . ' ' . $g['keyword'] ) );
			$hit  = 0;
			foreach ( $need as $st ) {
				$hit += isset( $have[ $st ] ) ? 1 : 0;
			}
			if ( $need && $hit / count( $need ) >= 0.5 ) {
				return array(
					'id'    => (int) $pid,
					'title' => html_entity_decode( wp_strip_all_tags( get_the_title( (int) $pid ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				);
			}
		}
		return null;
	}

	/**
	 * What would lift a page for a search it nearly ranks for, as sentences,
	 * leaving out what the review already says in a line of its own (a
	 * missing description, a thin page).
	 *
	 * @param WP_Post $post  The page.
	 * @param string  $query The search.
	 * @param array[] $items Review lines so far.
	 * @return string
	 */
	private static function near_advice( WP_Post $post, string $query, array $items ): string {
		$ids  = array_column( $items, 'id' );
		$tips = DFSEO_Brain_Demand::advice( $post, $query, true );
		if ( array_intersect( $ids, array( 'meta_desc_length', 'keyword_in_meta_desc' ) ) ) {
			unset( $tips['meta'] );
		}
		if ( in_array( 'content_length', $ids, true ) ) {
			unset( $tips['depth'] );
		}
		if ( in_array( 'keyword_in_title', $ids, true ) ) {
			unset( $tips['title'] );
		}
		return $tips ? implode( '. ', $tips ) . '.' : __( 'The other lines here are what it is missing: start with those.', 'dadsfam-seo' );
	}

	/**
	 * A ready example for a failed check, from the page itself.
	 *
	 * @param string  $id   Check ID.
	 * @param WP_Post $post The page.
	 * @return string
	 */
	private static function example_for( string $id, WP_Post $post ): string {
		switch ( $id ) {
			case 'keyword_in_title':
			case 'title_length':
				$now = DFSEO_Analysis::normalise_text( self::effective_title( $post ) );
				foreach ( self::titles( $post, 4 ) as $t ) {
					if ( DFSEO_Analysis::normalise_text( $t['title'] ) !== $now ) {
						/* translators: %s: an example: a title, a description or questions people ask. */
						return sprintf( __( 'For example: %s', 'dadsfam-seo' ), $t['title'] );
					}
				}
				return '';
			case 'keyword_in_headings':
				// A heading that already asks about the subject with "one" or
				// "it" says it out: "Do I need one?" on the SSL page becomes
				// "Do I need an SSL certificate?" (2.17.0).
				$c  = self::page( $post );
				$kw = (string) $c['keyword'];
				if ( '' === $kw || ! $c['english'] ) {
					return '';
				}
				$topic = self::topic_np( $c );
				foreach ( (array) $c['sections']['items'] as $sec ) {
					$h = trim( (string) $sec['heading'] );
					$q = DFSEO_AI_Lang::to_question( $h, $c['context'], $topic, (string) $sec['text'] );
					if ( '' !== $q && $q !== $h && DFSEO_Analysis::kw_match( $q, $kw ) > 0 && 0 === DFSEO_Analysis::kw_match( $h, $kw ) ) {
						/* translators: 1: a heading on the page, 2: the same heading with the subject said out. */
						return sprintf( __( 'For example, the heading "%1$s" could say "%2$s".', 'dadsfam-seo' ), $h, $q );
					}
				}
				// Or a question it answers, other than the one its title asks
				// (a how-to's title already promises the steps).
				$main = DFSEO_AI_Lang::question_key( $c['title'] );
				foreach ( self::questions( $post, 8 ) as $q ) {
					if ( DFSEO_AI_Lang::question_key( $q['question'] ) === $main || ( '' !== $c['task'] && 'steps' === DFSEO_AI_Lang::aspect( $q['question'] ) ) || ( DFSEO_AI_Lang::is_question( $c['title'] ) && DFSEO_AI_Lang::aspect( $q['question'] ) === DFSEO_AI_Lang::aspect( $c['title'] ) ) ) {
						continue;
					}
					if ( 'page' !== $q['from'] && $q['answered'] && DFSEO_Analysis::kw_match( $q['question'], $kw ) > 0 ) {
						/* translators: %s: a question. */
						return sprintf( __( 'For example, a heading "%s" over the part of the page that answers it.', 'dadsfam-seo' ), $q['question'] );
					}
				}
				return '';
			case 'keyword_in_meta_desc':
			case 'meta_desc_length':
				// One that would pass the check, and never the description the
				// page already has (2.17.1).
				$now = DFSEO_Analysis::normalise_text( (string) get_post_meta( $post->ID, '_dfseo_meta_desc', true ) );
				$kw  = DFSEO_Analysis::normalise_text( (string) get_post_meta( $post->ID, '_dfseo_focus_keyword', true ) );
				foreach ( self::descriptions( $post, 4 ) as $d ) {
					$norm = DFSEO_Analysis::normalise_text( $d['text'] );
					$len  = DFSEO_AI_Lang::len( $d['text'] );
					if ( $norm === $now || ( 'meta_desc_length' === $id && ( $len < 120 || $len > 160 ) ) || ( 'keyword_in_meta_desc' === $id && '' !== $kw && DFSEO_Analysis::kw_match( $d['text'], $kw ) <= 0 ) ) {
						continue;
					}
					/* translators: %s: an example: a title, a description or questions people ask. */
					return sprintf( __( 'For example: %s', 'dadsfam-seo' ), $d['text'] );
				}
				return '';
			case 'geo_question_heading':
			case 'geo_faq_pairs':
				$q = array_slice(
					array_filter(
						self::questions( $post, 8 ),
						static function ( $q ) {
							return 'page' !== $q['from'];
						}
					),
					0,
					2
				);
				/* translators: %s: an example: a title, a description or questions people ask. */
				return $q ? sprintf( __( 'For example: %s', 'dadsfam-seo' ), implode( ' ', array_column( $q, 'question' ) ) ) : '';
			case 'geo_direct_answer':
			case 'geo_entity_definition':
				$a = self::direct_answer( $post );
				/* translators: %s: a passage. */
				return $a ? sprintf( __( 'Move this near the top: %s', 'dadsfam-seo' ), $a['text'] ) : '';
			case 'geo_tldr_summary':
				$k = self::takeaways( $post, 3 );
				/* translators: %s: sentences. */
				return $k ? sprintf( __( 'A short summary could say: %s', 'dadsfam-seo' ), implode( ' ', $k ) ) : '';
			case 'content_length':
				if ( class_exists( 'DFSEO_Content' ) && DFSEO_Content::front_page_id() === (int) $post->ID ) {
					return __( 'Say what you do, for whom and where, with a short section for each main service that links to its own page.', 'dadsfam-seo' );
				}
				$sim    = self::similar_content( (int) $post->ID, 5 );
				$counts = array();
				foreach ( array_keys( $sim ) as $sid ) {
					$fp = get_post_meta( (int) $sid, DFSEO_Brain::META, true );
					if ( is_array( $fp ) && (int) ( $fp['w'] ?? 0 ) > 0 ) {
						$counts[] = (int) $fp['w'];
					}
				}
				if ( count( $counts ) >= 2 ) {
					sort( $counts );
					$median = $counts[ (int) floor( count( $counts ) / 2 ) ];
					$fp     = get_post_meta( (int) $post->ID, DFSEO_Brain::META, true );
					$mine   = is_array( $fp ) ? (int) ( $fp['w'] ?? 0 ) : 0;
					if ( $median > $mine * 1.15 ) {
						/* translators: 1: words on similar pages, 2: words on this page. */
						return sprintf( __( 'Your similar pages have about %1$d words; this one has %2$d.', 'dadsfam-seo' ), $median, $mine );
					}
				}
				return __( 'Answer the questions people ask about it, each in a short section of its own.', 'dadsfam-seo' );
		}
		return '';
	}
}
