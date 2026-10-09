<?php
/**
 * DadsFam SEO — GEO (Generative Engine Optimization)
 *
 * Helps your content get discovered, understood, and cited by AI answer
 * engines: ChatGPT / OpenAI, Google AI Overviews & Gemini, Perplexity,
 * Claude, Bing Copilot, and others.
 *
 * Provides:
 *   1. llms.txt — an emerging standard (llmstxt.org) that gives AI models a
 *      clean, curated markdown map of your most important content, served at
 *      /llms.txt. Like robots.txt, but for large language models.
 *   2. AI crawler controls — allow or block individual AI bots (GPTBot,
 *      ClaudeBot, Google-Extended, PerplexityBot, CCBot, Bytespider, …) right
 *      from your robots.txt, with sensible defaults.
 *   3. Speakable schema — marks the parts of a page best suited to voice
 *      assistants and AI read-aloud.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DFSEO_GEO {

	const CACHE_KEY = 'dfseo_llms_txt_cache';
	const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	/**
	 * Known AI crawler user-agents (verified against vendor docs, mid-2026).
	 * key => [ label, purpose, type ]
	 *
	 * type:
	 *   'training' — bulk crawlers building model-training corpora. Blocking
	 *                these is a content-rights choice with NO citation cost.
	 *   'search'   — retrieval crawlers that build the indexes AI engines
	 *                cite from. Blocking these removes you from AI answers.
	 *   'fetch'    — user-triggered fetchers acting on a human's request.
	 *                Blocking these breaks links users explicitly asked for.
	 */
	const AI_BOTS = [
		// OpenAI
		'GPTBot'               => [ 'OpenAI GPTBot',          'Trains ChatGPT / OpenAI foundation models',                    'training' ],
		'OAI-SearchBot'        => [ 'OpenAI SearchBot',       'Indexes pages so ChatGPT Search can cite them',                'search' ],
		'ChatGPT-User'         => [ 'ChatGPT-User',           'Fetches a page when a ChatGPT user asks about it',             'fetch' ],
		// Anthropic (Claude-Web and anthropic-ai are deprecated — compat rules are emitted automatically)
		'ClaudeBot'            => [ 'ClaudeBot (Anthropic)',  'Trains Claude foundation models',                              'training' ],
		'Claude-SearchBot'     => [ 'Claude-SearchBot',       'Indexes pages so Claude search can cite them',                 'search' ],
		'Claude-User'          => [ 'Claude-User',            'Fetches a page when a Claude user asks about it',              'fetch' ],
		// Google & Apple training opt-out tokens (no crawler behind them — regular search is unaffected)
		'Google-Extended'      => [ 'Google-Extended',        'Opt-out token for Gemini training & AI grounding',             'training' ],
		'Applebot-Extended'    => [ 'Applebot-Extended',      'Opt-out token for Apple Intelligence training',                'training' ],
		// Perplexity
		'PerplexityBot'        => [ 'PerplexityBot',          'Builds the index Perplexity cites answers from',               'search' ],
		'Perplexity-User'      => [ 'Perplexity-User',        'Fetches a page for a Perplexity user (may ignore robots.txt)', 'fetch' ],
		// Meta
		'Meta-ExternalAgent'   => [ 'Meta AI (training)',     'Trains Meta / Llama models',                                   'training' ],
		'Meta-ExternalFetcher' => [ 'Meta AI (fetcher)',      'Fetches a page for a Meta AI user',                            'fetch' ],
		// Others
		'Amazonbot'            => [ 'Amazonbot',              'Powers Alexa answers & Amazon AI',                             'training' ],
		'CCBot'                => [ 'CCBot (Common Crawl)',   'Open dataset used to train many AI models',                    'training' ],
		'Bytespider'           => [ 'Bytespider (TikTok)',    'Trains ByteDance AI (often ignores robots.txt)',               'training' ],
		'DuckAssistBot'        => [ 'DuckAssistBot',          'Indexes pages for DuckDuckGo DuckAssist answers',              'search' ],
		'MistralAI-User'       => [ 'MistralAI-User',         'Fetches a page for a Mistral Le Chat user',                    'fetch' ],
		'cohere-ai'            => [ 'Cohere AI',              'Trains Cohere models',                                         'training' ],
	];

	/** Deprecated Anthropic tokens — mirrored to ClaudeBot's rule for compat. */
	const AI_BOTS_DEPRECATED = [ 'Claude-Web', 'anthropic-ai' ];

	public function __construct() {
		add_action( 'init',              [ $this, 'register_rewrite' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve_llms_txt' ] );
		add_filter( 'redirect_canonical', array( $this, 'keep_llms_address' ) );
		add_filter( 'robots_txt',        [ $this, 'add_ai_directives' ], 30, 2 );

		// Refresh the llms.txt cache when content changes
		add_action( 'save_post',    [ $this, 'bust_cache' ] );
		add_action( 'deleted_post', [ $this, 'bust_cache' ] );
	}

	// ─── llms.txt ─────────────────────────────────────────────────────────────

	public function register_rewrite(): void {
		add_rewrite_rule( '^llms\.txt$', 'index.php?dfseo_llms=1', 'top' );
		add_rewrite_tag( '%dfseo_llms%', '([0-1])' );
		// llms-full.txt — the llmstxt.org companion file: not a map, the
		// content itself, as clean markdown. This is what an AI engine ingests
		// to actually cite you rather than merely know you exist.
		add_rewrite_rule( '^llms-full\.txt$', 'index.php?dfseo_llms_full=1', 'top' );
		add_rewrite_tag( '%dfseo_llms_full%', '([0-1])' );
	}

	/**
	 * Serve /llms.txt and /llms-full.txt at their own address instead of
	 * letting WordPress's canonical redirect add a trailing slash first.
	 *
	 * @param string|false $redirect_url Where WordPress wants to redirect.
	 * @return string|false
	 */
	public function keep_llms_address( $redirect_url ) {
		return ( get_query_var( 'dfseo_llms' ) || get_query_var( 'dfseo_llms_full' ) ) ? false : $redirect_url;
	}

	public function bust_cache(): void {
		delete_transient( self::CACHE_KEY );
		delete_transient( self::CACHE_KEY_FULL );
	}

	const CACHE_KEY_FULL = 'dfseo_llms_full_txt_cache';

	public function maybe_serve_llms_txt(): void {
		if ( (string) get_query_var( 'dfseo_llms_full' ) === '1' ) {
			$this->serve_llms_full();
			return;
		}
		if ( (string) get_query_var( 'dfseo_llms' ) !== '1' ) return;
		if ( get_option( 'dfseo_geo_llms_enable', '1' ) !== '1' ) {
			status_header( 404 );
			exit;
		}

		header( 'Content-Type: text/markdown; charset=' . get_bloginfo( 'charset' ) );
		header( 'X-Robots-Tag: noindex, follow', true );
		header( 'Cache-Control: public, max-age=3600' );

		$cached = get_transient( self::CACHE_KEY );
		if ( is_string( $cached ) && $cached !== '' ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated markdown
			echo $cached;
			exit;
		}

		$out = $this->build_llms_txt();
		set_transient( self::CACHE_KEY, $out, self::CACHE_TTL );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated markdown
		echo $out;
		exit;
	}

	/**
	 * Build the llms.txt markdown document.
	 */
	private function build_llms_txt(): string {
		// Plain text (2.13.0): WordPress hands the name and tagline over
		// HTML-encoded, and llms.txt is not HTML ("Backups &amp; Install").
		$site_name = self::plain( (string) get_bloginfo( 'name' ) );
		$tagline   = self::plain( (string) get_bloginfo( 'description' ) );
		$home      = home_url( '/' );

		// Optional owner-supplied summary
		$summary = trim( (string) get_option( 'dfseo_geo_llms_summary', '' ) );

		$lines   = [];
		$lines[] = '# ' . $site_name;
		$lines[] = '';
		if ( $tagline ) {
			$lines[] = '> ' . $tagline;
			$lines[] = '';
		}
		if ( $summary ) {
			$lines[] = $summary;
			$lines[] = '';
		}
		$lines[] = sprintf( 'Website: %s', $home );
		$lines[] = '';

		// ── Key pages ────────────────────────────────────────────────────────
		// Never the shop's cart, checkout or account pages (2.13.0): they are
		// machinery, not content, and WooCommerce keeps them out of search.
		$pages = get_posts( [
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'post__not_in'   => DFSEO_Content::hidden_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- a short list: the shop's system pages and pages found hidden from search.
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		] );
		if ( $pages ) {
			$lines[] = '## Key Pages';
			$lines[] = '';
			foreach ( $pages as $p ) {
				if ( get_post_meta( $p->ID, '_dfseo_noindex', true ) === '1' ) continue;
				if ( '' !== (string) $p->post_password ) continue; // Behind a password: not for AI either.
				$lines[] = $this->llms_line( $p );
			}
			$lines[] = '';
		}

		// ── Recent posts (and any public CPTs) ─────────────────────────────────
		// Post types visitors can open (2.13.0), so a type registered public
		// with no pages of its own never lists links that lead nowhere.
		$types = array_values( array_diff( DFSEO_Content::scorable_post_types(), array( 'page' ) ) );
		$types = $types ? $types : array( 'post' );

		$posts = get_posts( [
			'post_type'      => $types,
			'post_status'    => 'publish',
			'posts_per_page' => (int) get_option( 'dfseo_geo_llms_post_count', 50 ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		] );
		if ( $posts ) {
			$lines[] = '## Articles';
			$lines[] = '';
			foreach ( $posts as $p ) {
				if ( get_post_meta( $p->ID, '_dfseo_noindex', true ) === '1' ) continue;
				if ( '' !== (string) $p->post_password ) continue;
				$lines[] = $this->llms_line( $p );
			}
			$lines[] = '';
		}

		$lines[] = '---';
		$lines[] = sprintf( 'Generated by DadsFam SEO on %s · Sitemap: %s', gmdate( 'Y-m-d' ), home_url( '/sitemap.xml' ) );

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * One markdown link line: - [Title](url): description
	 */
	private function llms_line( WP_Post $p ): string {
		$title = self::plain( (string) get_the_title( $p ) );
		$url   = get_permalink( $p );

		// Prefer the SEO meta description, fall back to the excerpt, then to
		// the opening words — with every block kept apart (2.13.0: stripping
		// the tags alone ran a heading into the paragraph after it).
		$desc = (string) get_post_meta( $p->ID, '_dfseo_meta_desc', true );
		if ( '' === $desc && DFSEO_Content::front_page_id() === (int) $p->ID ) {
			// The homepage's own description, as Google is given it.
			$desc = (string) get_option( 'dfseo_home_description', '' );
			if ( '' === trim( $desc ) && str_word_count( wp_strip_all_tags( (string) $p->post_content ) ) < DFSEO_Content::FRONT_MIN_WORDS ) {
				$desc = wp_trim_words( DFSEO_Schema::description_text( DFSEO_Content::front_page_html( false ), 600 ), 25, '…' );
			}
		}
		if ( $desc === '' ) {
			$desc = has_excerpt( $p ) ? get_the_excerpt( $p ) : wp_trim_words( DFSEO_Schema::description_text( (string) $p->post_content, 600 ), 25, '…' );
		}
		$desc = self::plain( $desc );

		$line = sprintf( '- [%s](%s)', $title, $url );
		if ( $desc !== '' ) {
			$line .= ': ' . $desc;
		}
		// Answer engines weigh recency. The date is appended inside the
		// description, which keeps the line valid llmstxt.org markdown.
		$modified = DFSEO_Core::post_date( $p, 'modified', 'Y-m-d' );
		if ( $modified ) {
			$line .= ' (updated ' . $modified . ')';
		}
		return $line;
	}

	// ─── llms-full.txt ────────────────────────────────────────────────────────

	/**
	 * Serve the full-content companion file. Same enable switch as llms.txt —
	 * they are one feature to the person configuring it.
	 */
	private function serve_llms_full(): void {
		if ( get_option( 'dfseo_geo_llms_enable', '1' ) !== '1' ) {
			status_header( 404 );
			exit;
		}

		header( 'Content-Type: text/markdown; charset=' . get_bloginfo( 'charset' ) );
		header( 'X-Robots-Tag: noindex, follow', true );
		header( 'Cache-Control: public, max-age=3600' );

		$cached = get_transient( self::CACHE_KEY_FULL );
		if ( is_string( $cached ) && $cached !== '' ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated markdown
			echo $cached;
			exit;
		}

		$out = $this->build_llms_full_txt();
		set_transient( self::CACHE_KEY_FULL, $out, self::CACHE_TTL );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated markdown
		echo $out;
		exit;
	}

	/**
	 * Full content as markdown: pages first, then recent posts and public
	 * CPTs (products included). Capped per-document and overall so a big
	 * store cannot balloon this into megabytes.
	 */
	private function build_llms_full_txt(): string {
		$lines   = [];
		$lines[] = '# ' . self::plain( (string) get_bloginfo( 'name' ) ) . ' — Full Content';
		$lines[] = '';
		$lines[] = '> ' . sprintf( 'Complete text of this site\'s key pages for AI systems. Structure map: %s', home_url( '/llms.txt' ) );
		$lines[] = '';

		$items = get_posts( [
			'post_type'      => DFSEO_Content::query_post_types(),
			'post_status'    => 'publish',
			'post__not_in'   => DFSEO_Content::hidden_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- a short list: the shop's system pages and pages found hidden from search.
			'posts_per_page' => (int) get_option( 'dfseo_geo_llms_full_count', 100 ),
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		] );

		$front  = DFSEO_Content::front_page_id();
		$budget = 400000; // ~400 KB hard ceiling for the whole file.
		foreach ( $items as $p ) {
			if ( get_post_meta( $p->ID, '_dfseo_noindex', true ) === '1' ) continue;
			// A password-protected page's text was printed here in full, for
			// anyone to read (fixed in 2.13.0).
			if ( '' !== (string) $p->post_password ) continue;

			$html = (string) $p->post_content;
			// A front page laid out by the theme has its words in the theme,
			// not the editor: use the live page as last read (2.13.0).
			if ( (int) $p->ID === $front && str_word_count( wp_strip_all_tags( $html ) ) < DFSEO_Content::FRONT_MIN_WORDS ) {
				$live = DFSEO_Content::front_page_html( false );
				if ( '' !== $live ) {
					$html = $live;
				}
			}
			$body = $this->content_to_markdown( $html );
			if ( '' === $body ) continue;
			if ( mb_strlen( $body ) > 8000 ) {
				$body = mb_substr( $body, 0, 8000 ) . "\n\n*(truncated — full text at the URL above)*";
			}

			$block               = '## ' . self::plain( (string) get_the_title( $p ) ) . "\n\n";
			$block              .= 'URL: ' . get_permalink( $p ) . "\n\n";
			$desc                = self::plain( (string) get_post_meta( $p->ID, '_dfseo_meta_desc', true ) );
			if ( $desc ) $block .= '> ' . $desc . "\n\n";
			$block              .= $body . "\n\n---\n\n";

			if ( $budget - mb_strlen( $block ) < 0 ) break;
			$budget -= mb_strlen( $block );
			$lines[] = $block;
		}

		$lines[] = sprintf( 'Generated by DadsFam SEO on %s', gmdate( 'Y-m-d' ) );
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Text for a plain-text file: no tags, no HTML entities, one line.
	 *
	 * @since 2.13.0
	 *
	 * @param string $text Text, possibly HTML-encoded.
	 * @return string
	 */
	private static function plain( string $text ): string {
		return class_exists( 'DFSEO_Schema' ) ? DFSEO_Schema::plain_text( $text ) : trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/**
	 * HTML → readable markdown-ish text. Headings and list items keep their
	 * structure; everything presentational is stripped. Kept dependency-free
	 * on purpose — a real HTML-to-markdown library is overkill for what an
	 * LLM needs, which is clean structured text.
	 */
	private function content_to_markdown( string $html ): string {
		// Gutenberg comments, scripts, styles, forms carry no content, and
		// neither does a shortcode left behind by an inactive plugin.
		$html = preg_replace( '/<!--.*?-->/s', '', $html );
		$html = preg_replace( '/\[\/?[a-z][a-z0-9_-]*(?:\s[^\]]*)?\]/i', ' ', strip_shortcodes( (string) $html ) );
		$html = preg_replace( '#<(script|style|form|iframe|svg)[^>]*>.*?</\1>#is', '', $html );

		// Structure → markdown.
		$html = preg_replace_callback( '#<h([1-6])[^>]*>(.*?)</h\1>#is', static function ( $m ) {
			return "\n\n" . str_repeat( '#', min( 6, (int) $m[1] + 1 ) ) . ' ' . trim( wp_strip_all_tags( $m[2] ) ) . "\n\n";
		}, $html );
		$html = preg_replace( '#<li[^>]*>#i', "\n- ", $html );
		$html = preg_replace( '#</(p|div|ul|ol|table|tr|blockquote|figure)>#i', "\n", $html );
		$html = preg_replace( '#<br\s*/?>#i', "\n", $html );
		// Keep link targets — citations need URLs.
		$html = preg_replace( '#<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', '$2 ($1)', $html );

		$html = preg_replace( '#<p\b[^>]*>#i', "\n", $html );
		$text = wp_strip_all_tags( $html );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// Collapse whitespace but keep paragraph breaks.
		$text = preg_replace( "/[ \t]+/", ' ', $text );
		$text = preg_replace( "/\n{3,}/", "\n\n", $text );
		return trim( $text );
	}

	// ─── AI crawler controls in robots.txt ─────────────────────────────────────

	/**
	 * Append the AI crawler section to robots.txt.
	 *
	 * Bots that share a rule are listed together in one group. A crawler
	 * with a group of its own never reads "User-agent: *", so before 2.11.2
	 * an AI bot that was let in could crawl the admin area, search results
	 * and add-to-cart links the site's own rules keep everyone else out of.
	 * Every group that lets bots in now repeats those rules.
	 *
	 * @param string $output Robots.txt built so far.
	 * @param bool   $public Whether the site is visible to search engines.
	 * @return string
	 */
	public function add_ai_directives( $output, $public ) {
		$output = is_string( $output ) ? $output : '';
		if ( ! $public ) return $output;                          // whole site blocked already
		if ( get_option( 'dfseo_geo_ai_control', '1' ) !== '1' ) return $output;

		$mode       = (string) get_option( 'dfseo_geo_ai_mode', 'allow' ); // allow | block | custom
		$blocked    = (array) get_option( 'dfseo_geo_ai_blocked', [] );
		$site_rules = DFSEO_Robots::shared_rules( $output );

		$rules = "\n# AI crawler directives — managed by DadsFam SEO (GEO)\n";

		$labels = [
			'training' => '── AI training crawlers (blocking these has no effect on citations)',
			'search'   => '── AI search / retrieval crawlers (blocking these removes you from AI answers)',
			'fetch'    => '── User-triggered AI fetchers (blocking these breaks links users asked for)',
		];

		if ( $mode === 'allow' ) {
			$rules .= "# Policy: all major AI crawlers are welcome (maximises AI-answer citations).\n";
		} elseif ( $mode === 'block' ) {
			$rules .= "# Policy: all major AI crawlers are blocked.\n";
			$rules .= "# Note: Bytespider and Perplexity-User are known to ignore robots.txt —\n";
			$rules .= "# enforce at the server/WAF level if blocking them truly matters.\n";
		}
		$groups = '';
		$let_in = false;
		foreach ( [ 'training', 'search', 'fetch' ] as $type ) {
			$allowed = [];
			$denied  = [];
			foreach ( self::AI_BOTS as $bot => $meta ) {
				if ( ( $meta[2] ?? 'training' ) !== $type ) continue;
				$deny = ( $mode === 'block' ) || ( $mode === 'custom' && in_array( $bot, $blocked, true ) );
				if ( $deny ) {
					$denied[] = $bot;
				} else {
					$allowed[] = $bot;
				}
			}
			$let_in  = $let_in || $allowed;
			$groups .= '# ' . $labels[ $type ] . "\n";
			$groups .= self::ai_group( $allowed, false, $site_rules );
			$groups .= self::ai_group( $denied, true, $site_rules );
		}

		// Deprecated Anthropic tokens follow ClaudeBot's rule (harmless compat).
		$claude_denied = ( $mode === 'block' ) || ( $mode === 'custom' && in_array( 'ClaudeBot', $blocked, true ) );
		$groups       .= "# ── Deprecated tokens kept for compatibility\n";
		$groups       .= self::ai_group( self::AI_BOTS_DEPRECATED, $claude_denied, $site_rules );

		if ( $let_in && $site_rules ) {
			$rules .= "# Bots let in below also get the site rules above: a bot with its own group skips the * group.\n";
		}
		$rules .= $groups;

		// Advertise llms.txt to agents that look for it
		if ( get_option( 'dfseo_geo_llms_enable', '1' ) === '1' ) {
			$rules .= '# LLM content map: ' . home_url( '/llms.txt' ) . "\n";
			$rules .= '# LLM full content: ' . home_url( '/llms-full.txt' ) . "\n";
		}

		return $output . $rules;
	}

	/**
	 * One robots.txt group for a list of AI bots.
	 *
	 * @param string[] $bots       User-agent tokens.
	 * @param bool     $deny       True to block them from the whole site.
	 * @param string[] $site_rules Rules every other crawler gets from "User-agent: *".
	 * @return string The group followed by a blank line, or '' for no bots.
	 */
	private static function ai_group( array $bots, bool $deny, array $site_rules ): string {
		if ( ! $bots ) {
			return '';
		}
		$group = '';
		foreach ( $bots as $bot ) {
			$group .= "User-agent: {$bot}\n";
		}
		if ( $deny ) {
			return $group . "Disallow: /\n\n";
		}
		$group .= "Allow: /\n";
		foreach ( $site_rules as $rule ) {
			$group .= $rule . "\n";
		}
		return $group . "\n";
	}

	// ─── Speakable schema fragment (used by the schema module) ──────────────────

	/**
	 * Returns a SpeakableSpecification node for the current singular post,
	 * or null if disabled. Targets the title and meta description / first para.
	 */
	public static function speakable_node(): ?array {
		if ( get_option( 'dfseo_geo_speakable', '1' ) !== '1' ) return null;
		if ( ! is_singular() ) return null;

		return [
			'@type'       => 'SpeakableSpecification',
			'cssSelector' => [ 'h1', '.entry-content p:first-of-type' ],
		];
	}
}
