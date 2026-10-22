<?php
/**
 * DadsFam AI — language toolkit.
 *
 * Everything DadsFam AI needs to read and write English on this server, with
 * no service anywhere else: a full Porter2 stemmer (so "backups", "backing up"
 * and "backup" are one idea), sentence splitting that knows "e.g." and "Pty
 * Ltd" are not the end of a sentence, headings turned into the questions
 * people ask, plain-English rewriting, British or American spelling learned
 * from the site itself, and title widths measured the way Google cuts them
 * (in pixels, not characters).
 *
 * @package DadsFam_SEO
 * @since   2.17.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Language helpers. Stateless apart from small per-request caches.
 */
final class DFSEO_AI_Lang {

	/** Abbreviations a full stop does not end a sentence after. */
	const ABBREVIATIONS = array( 'e.g', 'i.e', 'etc', 'vs', 'v', 'mr', 'mrs', 'ms', 'dr', 'prof', 'inc', 'ltd', 'pty', 'co', 'no', 'nr', 'approx', 'incl', 'excl', 'est', 'st', 'ave', 'rd', 'jan', 'feb', 'mar', 'apr', 'jun', 'jul', 'aug', 'sep', 'sept', 'oct', 'nov', 'dec', 'u.s', 'u.k', 'a.m', 'p.m', 'fig', 'vol', 'ref', 'tel', 'min', 'max', 'dept', 'gov', 'jr', 'sr', 'ca', 'cf', 'al' );

	/** Wordy phrases and the plain word that does the same job. */
	const PLAIN = array(
		'it is important to note that' => '',
		'it should be noted that'      => '',
		'please note that'             => '',
		'needless to say'              => '',
		'at this point in time'        => 'now',
		'at the present time'          => 'now',
		'in the event that'            => 'if',
		'due to the fact that'         => 'because',
		'owing to the fact that'       => 'because',
		'in spite of the fact that'    => 'although',
		'despite the fact that'        => 'although',
		'for the purpose of'           => 'for',
		'in close proximity to'        => 'near',
		'in the near future'           => 'soon',
		'a large number of'            => 'many',
		'a significant number of'      => 'many',
		'the majority of'              => 'most',
		'on a daily basis'             => 'daily',
		'on a regular basis'           => 'regularly',
		'on a monthly basis'           => 'monthly',
		'with regard to'               => 'about',
		'with regards to'              => 'about',
		'with reference to'            => 'about',
		'in relation to'               => 'about',
		'in order to'                  => 'to',
		'has the ability to'           => 'can',
		'have the ability to'          => 'can',
		'is able to'                   => 'can',
		'are able to'                  => 'can',
		'prior to'                     => 'before',
		'subsequent to'                => 'after',
		'a number of'                  => 'some',
		'utilisation'                  => 'use',
		'utilization'                  => 'use',
		'utilise'                      => 'use',
		'utilize'                      => 'use',
		'utilised'                     => 'used',
		'utilized'                     => 'used',
		'utilising'                    => 'using',
		'utilizing'                    => 'using',
		'commence'                     => 'start',
		'commences'                    => 'starts',
		'commenced'                    => 'started',
		'facilitate'                   => 'help',
		'facilitates'                  => 'helps',
		'approximately'                => 'about',
		'numerous'                     => 'many',
		'sufficient'                   => 'enough',
		'assistance'                   => 'help',
		'demonstrate'                  => 'show',
		'demonstrates'                 => 'shows',
		'obtain'                       => 'get',
		'obtained'                     => 'got',
		'individuals'                  => 'people',
		'whilst'                       => 'while',
		'amongst'                      => 'among',
		'additionally'                 => 'also',
		'furthermore'                  => 'also',
		'in addition to'               => 'as well as',
		'in addition'                  => 'also',
		'regarding'                    => 'about',
		'ascertain'                    => 'find out',
		'terminate'                    => 'end',
		'remuneration'                 => 'pay',
	);

	/** Words that add nothing in a description or a title. */
	const FILLER = array( 'very', 'really', 'basically', 'actually', 'literally', 'simply', 'truly', 'extremely', 'totally', 'definitely', 'certainly', 'honestly', 'incredibly' );

	/** American spelling => British spelling (whole words). */
	const US_UK = array(
		'color'        => 'colour',
		'colors'       => 'colours',
		'colored'      => 'coloured',
		'favorite'     => 'favourite',
		'favorites'    => 'favourites',
		'behavior'     => 'behaviour',
		'neighbor'     => 'neighbour',
		'neighborhood' => 'neighbourhood',
		'labor'        => 'labour',
		'humor'        => 'humour',
		'honor'        => 'honour',
		'flavor'       => 'flavour',
		'harbor'       => 'harbour',
		'rumor'        => 'rumour',
		'center'       => 'centre',
		'centers'      => 'centres',
		'theater'      => 'theatre',
		'fiber'        => 'fibre',
		'liter'        => 'litre',
		'liters'       => 'litres',
		'catalog'      => 'catalogue',
		'dialog'       => 'dialogue',
		'gray'         => 'grey',
		'defense'      => 'defence',
		'offense'      => 'offence',
		'jewelry'      => 'jewellery',
		'aluminum'     => 'aluminium',
		'traveling'    => 'travelling',
		'traveled'     => 'travelled',
		'canceled'     => 'cancelled',
		'canceling'    => 'cancelling',
		'labeled'      => 'labelled',
		'modeling'     => 'modelling',
		'enrollment'   => 'enrolment',
		'fulfill'      => 'fulfil',
		'skillful'     => 'skilful',
		'cozy'         => 'cosy',
		'pajamas'      => 'pyjamas',
		'mold'         => 'mould',
		'plow'         => 'plough',
		'analyze'      => 'analyse',
		'analyzed'     => 'analysed',
		'analyzing'    => 'analysing',
		'paralyze'     => 'paralyse',
	);

	/** Word beginnings that take -ize in American and -ise in British spelling. */
	const IZE_STEMS = array( 'optim', 'organ', 'real', 'recogn', 'apolog', 'minim', 'maxim', 'priorit', 'summar', 'personal', 'categor', 'special', 'standard', 'author', 'final', 'emphas', 'modern', 'custom', 'visual', 'critic', 'memor', 'stabil', 'normal', 'central', 'local', 'global', 'monet', 'synchron', 'sanit', 'util', 'familiar', 'general', 'social', 'symbol', 'harmon', 'mobil', 'neutral', 'capital', 'commercial', 'digit', 'person', 'character', 'hospital', 'industrial', 'internal', 'legal', 'motor', 'pressur', 'revital', 'scrutin', 'subsid', 'theor', 'vandal', 'patron', 'fertil', 'steril', 'tranquil', 'equal' );

	/** Words that end in -ise in every kind of English (never folded). */
	const ISE_ALWAYS = array( 'rise', 'arise', 'wise', 'otherwise', 'likewise', 'clockwise', 'precise', 'concise', 'promise', 'compromise', 'exercise', 'surprise', 'expertise', 'enterprise', 'franchise', 'merchandise', 'devise', 'revise', 'supervise', 'televise', 'improvise', 'advise', 'premise', 'paradise', 'raise', 'praise', 'cruise', 'bruise', 'noise', 'poise', 'treatise', 'demise', 'disguise', 'despise', 'comprise', 'circumcise', 'incise', 'excise', 'chastise', 'apprise', 'reprise', 'advertise', 'guise', 'chaise', 'mortise', 'anise', 'valise', 'porpoise', 'tortoise', 'vise', 'mise', 'rise', 'wise' );

	/** Verbs that start a task ("back up WordPress", "choose a host"). */
	const TASK_VERBS = array( 'add', 'back', 'backup', 'build', 'buy', 'calculate', 'cancel', 'change', 'check', 'choose', 'clean', 'compare', 'configure', 'connect', 'convert', 'cook', 'create', 'delete', 'design', 'disable', 'download', 'edit', 'enable', 'find', 'fix', 'get', 'grow', 'improve', 'install', 'learn', 'make', 'manage', 'migrate', 'move', 'open', 'pay', 'plan', 'prepare', 'protect', 'register', 'remove', 'renew', 'repair', 'replace', 'reset', 'restore', 'run', 'save', 'secure', 'sell', 'send', 'set', 'setup', 'speed', 'start', 'stop', 'store', 'switch', 'teach', 'test', 'train', 'transfer', 'update', 'upgrade', 'use', 'write' );

	/** Nouns that are never plural however they end. */
	const MASS = array( 'news', 'business', 'analysis', 'series', 'species', 'physics', 'mathematics', 'economics', 'electronics', 'politics', 'ethics', 'logistics', 'gymnastics', 'athletics', 'basics', 'status', 'bus', 'gas', 'glass', 'grass', 'class', 'process', 'access', 'success', 'address', 'express', 'press', 'stress', 'loss', 'boss', 'canvas', 'bonus', 'campus', 'virus', 'focus', 'census', 'thesis', 'crisis', 'basis', 'diagnosis', 'axis', 'chassis', 'lens', 'yes', 'this', 'its', 'his', 'us', 'plus', 'bias', 'atlas', 'iris', 'tennis', 'measles', 'wellness', 'fitness', 'happiness', 'awareness', 'kindness', 'illness', 'darkness', 'sickness', 'witness', 'dress', 'mattress', 'fortress', 'compass', 'harness', 'progress', 'congress', 'wireless', 'less', 'mess', 'chess', 'kiss', 'miss', 'moss', 'toss', 'cross', 'dos', 'kudos', 'ethos', 'chaos', 'cosmos', 'pathos', 'thermos', 'logos', 'wordpress', 'woocommerce', 'aws', 'dns', 'cms', 'sms', 'gps', 'os', 'ios', 'macos', 'windows', 'https', 'ssl', 'tls', 'vps', 'seo' );

	/** Irregular plurals: plural => singular. */
	const IRREGULAR = array(
		'people'    => 'person',
		'children'  => 'child',
		'men'       => 'man',
		'women'     => 'woman',
		'feet'      => 'foot',
		'teeth'     => 'tooth',
		'mice'      => 'mouse',
		'geese'     => 'goose',
		'knives'    => 'knife',
		'wives'     => 'wife',
		'lives'     => 'life',
		'leaves'    => 'leaf',
		'shelves'   => 'shelf',
		'wolves'    => 'wolf',
		'halves'    => 'half',
		'loaves'    => 'loaf',
		'thieves'   => 'thief',
		'calves'    => 'calf',
		'criteria'  => 'criterion',
		'phenomena' => 'phenomenon',
		'data'      => 'data',
		'media'     => 'media',
	);

	/** Arial at 20 px, in em, for the characters titles are made of (Google's desktop title font). */
	const ARIAL = array(
		' '  => 0.278,
		'!'  => 0.278,
		'"'  => 0.355,
		'#'  => 0.556,
		'$'  => 0.556,
		'%'  => 0.889,
		'&'  => 0.667,
		"'"  => 0.191,
		'('  => 0.333,
		')'  => 0.333,
		'*'  => 0.389,
		'+'  => 0.584,
		','  => 0.278,
		'-'  => 0.333,
		'.'  => 0.278,
		'/'  => 0.278,
		'0'  => 0.556,
		'1'  => 0.556,
		'2'  => 0.556,
		'3'  => 0.556,
		'4'  => 0.556,
		'5'  => 0.556,
		'6'  => 0.556,
		'7'  => 0.556,
		'8'  => 0.556,
		'9'  => 0.556,
		':'  => 0.278,
		';'  => 0.278,
		'<'  => 0.584,
		'='  => 0.584,
		'>'  => 0.584,
		'?'  => 0.556,
		'@'  => 1.015,
		'A'  => 0.667,
		'B'  => 0.667,
		'C'  => 0.722,
		'D'  => 0.722,
		'E'  => 0.667,
		'F'  => 0.611,
		'G'  => 0.778,
		'H'  => 0.722,
		'I'  => 0.278,
		'J'  => 0.5,
		'K'  => 0.667,
		'L'  => 0.556,
		'M'  => 0.833,
		'N'  => 0.722,
		'O'  => 0.778,
		'P'  => 0.667,
		'Q'  => 0.778,
		'R'  => 0.722,
		'S'  => 0.667,
		'T'  => 0.611,
		'U'  => 0.722,
		'V'  => 0.667,
		'W'  => 0.944,
		'X'  => 0.667,
		'Y'  => 0.667,
		'Z'  => 0.611,
		'['  => 0.278,
		'\\' => 0.278,
		']'  => 0.278,
		'^'  => 0.469,
		'_'  => 0.556,
		'`'  => 0.333,
		'a'  => 0.556,
		'b'  => 0.556,
		'c'  => 0.5,
		'd'  => 0.556,
		'e'  => 0.556,
		'f'  => 0.278,
		'g'  => 0.556,
		'h'  => 0.556,
		'i'  => 0.222,
		'j'  => 0.222,
		'k'  => 0.5,
		'l'  => 0.222,
		'm'  => 0.833,
		'n'  => 0.556,
		'o'  => 0.556,
		'p'  => 0.556,
		'q'  => 0.556,
		'r'  => 0.333,
		's'  => 0.5,
		't'  => 0.278,
		'u'  => 0.556,
		'v'  => 0.5,
		'w'  => 0.722,
		'x'  => 0.5,
		'y'  => 0.5,
		'z'  => 0.5,
		'{'  => 0.334,
		'|'  => 0.26,
		'}'  => 0.334,
		'~'  => 0.584,
	);

	/** Google cuts a desktop title at about this width, in pixels. */
	const TITLE_PX = 580;

	/** Font size of a desktop result title, in pixels. */
	const TITLE_FONT = 20;

	/**
	 * Names learned from a text (word => true), per text, for one request.
	 *
	 * @var array<string,array<string,bool>>
	 */
	private static $names = array();

	// ─── Words ──────────────────────────────────────────────────────────────

	/**
	 * Text made plain: tags and shortcodes out, entities decoded, one space.
	 *
	 * @param string $text Text or HTML.
	 * @return string
	 */
	public static function normal( string $text ): string {
		$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace( array( "\u{00A0}", "\u{2019}", "\u{2018}", "\u{201C}", "\u{201D}" ), array( ' ', "'", "'", '"', '"' ), $text );
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Lower-case words of a text, in order. Prices, versions and contractions
	 * stay one word ("r500", "7.1", "don't").
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function words( string $text ): array {
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$text = str_replace( "\u{2019}", "'", $text );
		if ( ! preg_match_all( '/[\p{L}\p{N}]+(?:[\'.\-][\p{L}\p{N}]+)*/u', $text, $m ) ) {
			return array();
		}
		return $m[0];
	}

	/**
	 * Stems of the meaningful words of a text (stopwords left out).
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function stems_of( string $text ): array {
		$out = array();
		foreach ( self::words( self::compounds( $text ) ) as $w ) {
			if ( false !== strpos( $w, '-' ) ) {
				$w = str_replace( '-', '', $w ); // "off-site" is "offsite", "e-mail" is "email".
			}
			if ( ! DFSEO_Brain_Text::is_stop( $w ) ) {
				$out[] = self::stem( $w );
			}
		}
		return $out;
	}

	/**
	 * Words people write both apart and together, written together: "back
	 * up" is "backup", "log in" is "login", "web site" is "website".
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function compounds( string $text ): string {
		return (string) preg_replace_callback(
			'/\b(back|log|sign|set|check|clean|start|roll|off|on|web|e|wi|two|check)\s+(up|in|out|site|mail|fi|factor|back)\b/i',
			static function ( $m ) {
				$pair = strtolower( $m[1] . ' ' . $m[2] );
				$join = array( 'back up', 'log in', 'sign in', 'sign up', 'set up', 'check out', 'log out', 'clean up', 'start up', 'roll back', 'off site', 'on site', 'web site', 'e mail', 'wi fi', 'two factor' );
				return in_array( $pair, $join, true ) ? $m[1] . $m[2] : $m[0];
			},
			$text
		);
	}

	/**
	 * The key a phrase is known by: its words stemmed, small words dropped.
	 * "Off-site Backups" and "off-site backup" are one key; "backing up
	 * off-site" is another.
	 *
	 * @param string $phrase Phrase.
	 * @return string
	 */
	public static function key( string $phrase ): string {
		return implode( ' ', self::stems_of( $phrase ) );
	}

	/**
	 * The key a question is known by: every word but "a" and "the", stemmed,
	 * so "Do I need an SSL certificate?" and "What is an SSL certificate?"
	 * stay two questions.
	 *
	 * @param string $q Question.
	 * @return string
	 */
	public static function question_key( string $q ): string {
		$out = array();
		foreach ( self::words( self::compounds( $q ) ) as $w ) {
			if ( ! in_array( $w, array( 'a', 'an', 'the' ), true ) ) {
				$out[] = self::stem( str_replace( '-', '', $w ) );
			}
		}
		return implode( ' ', $out );
	}

	/**
	 * Length in characters.
	 *
	 * @param string $s Text.
	 * @return int
	 */
	public static function len( string $s ): int {
		return function_exists( 'mb_strlen' ) ? (int) mb_strlen( $s, 'UTF-8' ) : strlen( $s );
	}

	/**
	 * Capital first letter, except for a name written with a small one and
	 * a capital inside ("iPhone", "eThekwini", "macOS", "cPanel"), which is
	 * spelled the same at the start of a sentence (2.17.1).
	 *
	 * @param string $s Text.
	 * @return string
	 */
	public static function upper_first( string $s ): string {
		if ( '' === $s || preg_match( '/^\p{Ll}+\p{Lu}/u', $s ) ) {
			return $s;
		}
		if ( function_exists( 'mb_substr' ) ) {
			return mb_strtoupper( mb_substr( $s, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $s, 1, null, 'UTF-8' );
		}
		return ucfirst( $s );
	}

	/**
	 * Small first letter, unless the first word is a name or an acronym.
	 *
	 * @param string $s       Text.
	 * @param string $context Text names are learned from.
	 * @return string
	 */
	public static function lower_first( string $s, string $context = '' ): string {
		$parts = preg_split( '/\s+/u', trim( $s ) );
		$first = (string) ( $parts[0] ?? '' );
		$next  = (string) ( $parts[1] ?? '' );
		$rest  = function_exists( 'mb_substr' ) ? (string) mb_substr( $first, 1, null, 'UTF-8' ) : (string) substr( $first, 1 );
		$verb  = 'base' === self::verb_form( $first )[1] && ! self::is_name( $first, $context );
		if ( '' === $first || self::is_name( $first, $context ) || self::is_acronym( $first ) || preg_match( '/\p{Lu}/u', $rest ) || ( ! $verb && preg_match( '/^\p{Lu}/u', $next ) ) ) {
			return $s; // "WordPress", "SEO", and "Cape" in "Cape Town" stay as they are; "Keep" in "Keep WordPress updated" does not.
		}
		if ( function_exists( 'mb_substr' ) ) {
			return mb_strtolower( mb_substr( $s, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $s, 1, null, 'UTF-8' );
		}
		return lcfirst( $s );
	}

	/**
	 * An item of a list said inside a sentence: "Fry the onions" becomes
	 * "fry the onions"; a name ("Muizenberg", "Camps Bay") stays as it is.
	 *
	 * @param string $item    Item.
	 * @param string $context Text names are learned from.
	 * @return string
	 */
	public static function list_item( string $item, string $context = '' ): string {
		$parts = (array) preg_split( '/\s+/u', trim( $item ) );
		$first = (string) ( $parts[0] ?? '' );
		// "Switch the DNS", "Fry the onions": an instruction, said in small letters.
		if ( 'base' === self::verb_form( $first )[1] && ! self::is_name( $first, $context ) ) {
			return self::lower_first( trim( $item ), $context );
		}
		$named = (bool) preg_match( '/^[\p{Lu}\p{N}]/u', $first );
		foreach ( $parts as $k => $w ) {
			if ( $k > 0 && preg_match( '/^\p{Ll}/u', (string) $w ) && ! in_array( strtolower( (string) $w ), array( 'of', 'and', 'de', 'van', 'du', 'da', 'la', 'le', 'del', 'von' ), true ) ) {
				$named = false;
				break;
			}
		}
		// "Muizenberg", "Camps Bay", "Clifton 4th Beach": a name stays a name.
		return $named ? trim( $item ) : self::lower_first( trim( $item ), $context );
	}

	// ─── Stemming (Porter2) ─────────────────────────────────────────────────

	/**
	 * The stem of a word: Porter2, the standard English stemmer, with British
	 * -ise folded onto -ize first so "optimise" and "optimize" are one word.
	 *
	 * @param string $word Word.
	 * @return string
	 */
	public static function stem( string $word ): string {
		static $cache = array();
		$word         = strtolower( trim( $word ) );
		if ( isset( $cache[ $word ] ) ) {
			return $cache[ $word ];
		}
		if ( count( $cache ) > 20000 ) {
			$cache = array();
		}
		$w = $word;
		// Only plain English letters are stemmed; names, numbers and other
		// languages are kept as they are.
		if ( ! preg_match( '/^[a-z\']+$/', $w ) ) {
			$cache[ $word ] = $w;
			return $w;
		}
		$w              = self::fold_ise( $w );
		$cache[ $word ] = self::porter2( $w );
		return $cache[ $word ];
	}

	/**
	 * British -ise, -isation and friends written the American way.
	 *
	 * @param string $w Lower-case word.
	 * @return string
	 */
	private static function fold_ise( string $w ): string {
		if ( strlen( $w ) < 6 || false === strpos( $w, 'is' ) ) {
			return $w;
		}
		if ( preg_match( '/^(.+)is(e|es|ed|ing|er|ers|ation|ations|ational)$/', $w, $m ) ) {
			$base = $m[1] . 'ise';
			$bare = (string) preg_replace( '/^(?:un|re|pre|mis|over|under|self)/', '', $base );
			if ( strlen( $m[1] ) < 3 || in_array( $base, self::ISE_ALWAYS, true ) || in_array( $bare, self::ISE_ALWAYS, true ) ) {
				return $w; // Words such as exercise, unsupervised and comprised.
			}
			return $m[1] . 'iz' . $m[2];
		}
		return $w;
	}

	/**
	 * Porter2 ("English") stemmer, as specified by Martin Porter.
	 *
	 * @param string $w Lower-case word, letters and apostrophes only.
	 * @return string
	 */
	public static function porter2( string $w ): string {
		if ( strlen( $w ) <= 2 ) {
			return $w;
		}
		$special = array(
			'skis'   => 'ski',
			'skies'  => 'sky',
			'dying'  => 'die',
			'lying'  => 'lie',
			'tying'  => 'tie',
			'idly'   => 'idl',
			'gently' => 'gentl',
			'ugly'   => 'ugli',
			'early'  => 'earli',
			'only'   => 'onli',
			'singly' => 'singl',
			'sky'    => 'sky',
			'news'   => 'news',
			'howe'   => 'howe',
			'atlas'  => 'atlas',
			'cosmos' => 'cosmos',
			'bias'   => 'bias',
			'andes'  => 'andes',
		);
		if ( isset( $special[ $w ] ) ) {
			return $special[ $w ];
		}
		// Apostrophes: a leading one goes; the possessive endings go in step 0.
		$w = ltrim( $w, "'" );
		if ( '' === $w ) {
			return '';
		}
		// Y as a consonant: at the start, or after a vowel.
		if ( 'y' === $w[0] ) {
			$w[0] = 'Y';
		}
		$len = strlen( $w );
		for ( $i = 1; $i < $len; $i++ ) {
			if ( 'y' === $w[ $i ] && self::vowel( $w[ $i - 1 ] ) ) {
				$w[ $i ] = 'Y';
			}
		}
		list( $r1, $r2 ) = self::regions( $w );

		// Step 0.
		foreach ( array( "'s'", "'s", "'" ) as $suf ) {
			if ( self::ends( $w, $suf ) ) {
				$w = substr( $w, 0, -strlen( $suf ) );
				break;
			}
		}

		// Step 1a.
		if ( self::ends( $w, 'sses' ) ) {
			$w = substr( $w, 0, -2 );
		} elseif ( self::ends( $w, 'ied' ) || self::ends( $w, 'ies' ) ) {
			$w = strlen( $w ) > 4 ? substr( $w, 0, -2 ) : substr( $w, 0, -1 );
		} elseif ( self::ends( $w, 's' ) && ! self::ends( $w, 'us' ) && ! self::ends( $w, 'ss' ) ) {
			// Delete when the part before holds a vowel that is not just before the s.
			if ( preg_match( '/[aeiouy]/', substr( $w, 0, -2 ) ) ) {
				$w = substr( $w, 0, -1 );
			}
		}
		if ( in_array( $w, array( 'inning', 'outing', 'canning', 'herring', 'earring', 'proceed', 'exceed', 'succeed' ), true ) ) {
			return str_replace( 'Y', 'y', $w );
		}

		// Step 1b.
		$s1b = array( 'eedly', 'ingly', 'edly', 'eed', 'ing', 'ed' );
		foreach ( $s1b as $suf ) {
			if ( ! self::ends( $w, $suf ) ) {
				continue;
			}
			if ( 'eed' === $suf || 'eedly' === $suf ) {
				if ( strlen( $w ) - strlen( $suf ) >= $r1 ) {
					$w = substr( $w, 0, -strlen( $suf ) ) . 'ee';
				}
			} else {
				$stem = substr( $w, 0, -strlen( $suf ) );
				if ( preg_match( '/[aeiouy]/', $stem ) ) {
					$w = $stem;
					if ( self::ends( $w, 'at' ) || self::ends( $w, 'bl' ) || self::ends( $w, 'iz' ) ) {
						$w .= 'e';
					} elseif ( preg_match( '/(bb|dd|ff|gg|mm|nn|pp|rr|tt)$/', $w ) ) {
						$w = substr( $w, 0, -1 );
					} elseif ( self::is_short( $w, $r1 ) ) {
						$w .= 'e';
					}
				}
			}
			break;
		}

		// Step 1c: y after a consonant (not the first letter) becomes i.
		$len = strlen( $w );
		if ( $len > 2 && ( 'y' === $w[ $len - 1 ] || 'Y' === $w[ $len - 1 ] ) && ! self::vowel( $w[ $len - 2 ] ) ) {
			$w[ $len - 1 ] = 'i';
		}

		// Step 2.
		$s2 = array(
			'ization' => 'ize',
			'ational' => 'ate',
			'fulness' => 'ful',
			'ousness' => 'ous',
			'iveness' => 'ive',
			'tional'  => 'tion',
			'biliti'  => 'ble',
			'lessli'  => 'less',
			'entli'   => 'ent',
			'ation'   => 'ate',
			'alism'   => 'al',
			'aliti'   => 'al',
			'ousli'   => 'ous',
			'iviti'   => 'ive',
			'fulli'   => 'ful',
			'enci'    => 'ence',
			'anci'    => 'ance',
			'abli'    => 'able',
			'izer'    => 'ize',
			'ator'    => 'ate',
			'alli'    => 'al',
			'bli'     => 'ble',
			'ogi'     => 'og',
			'li'      => '',
		);
		foreach ( $s2 as $suf => $rep ) {
			if ( ! self::ends( $w, $suf ) ) {
				continue;
			}
			$at = strlen( $w ) - strlen( $suf );
			if ( $at >= $r1 ) {
				if ( 'ogi' === $suf ) {
					if ( $at > 0 && 'l' === $w[ $at - 1 ] ) {
						$w = substr( $w, 0, $at ) . $rep;
					}
				} elseif ( 'li' === $suf ) {
					if ( $at > 0 && false !== strpos( 'cdeghkmnrt', $w[ $at - 1 ] ) ) {
						$w = substr( $w, 0, $at );
					}
				} else {
					$w = substr( $w, 0, $at ) . $rep;
				}
			}
			break;
		}

		// Step 3.
		$s3 = array(
			'ational' => 'ate',
			'tional'  => 'tion',
			'alize'   => 'al',
			'icate'   => 'ic',
			'iciti'   => 'ic',
			'ative'   => '',
			'ical'    => 'ic',
			'ness'    => '',
			'ful'     => '',
		);
		foreach ( $s3 as $suf => $rep ) {
			if ( ! self::ends( $w, $suf ) ) {
				continue;
			}
			$at = strlen( $w ) - strlen( $suf );
			if ( $at >= $r1 && ( 'ative' !== $suf || $at >= $r2 ) ) {
				$w = substr( $w, 0, $at ) . $rep;
			}
			break;
		}

		// Step 4.
		$s4 = array( 'ement', 'ance', 'ence', 'able', 'ible', 'ment', 'ant', 'ent', 'ism', 'ate', 'iti', 'ous', 'ive', 'ize', 'ion', 'al', 'er', 'ic' );
		foreach ( $s4 as $suf ) {
			if ( ! self::ends( $w, $suf ) ) {
				continue;
			}
			$at = strlen( $w ) - strlen( $suf );
			if ( $at >= $r2 ) {
				if ( 'ion' === $suf ) {
					if ( $at > 0 && ( 's' === $w[ $at - 1 ] || 't' === $w[ $at - 1 ] ) ) {
						$w = substr( $w, 0, $at );
					}
				} else {
					$w = substr( $w, 0, $at );
				}
			}
			break;
		}

		// Step 5.
		$len = strlen( $w );
		if ( $len > 0 && 'e' === $w[ $len - 1 ] ) {
			$at = $len - 1;
			if ( $at >= $r2 || ( $at >= $r1 && ! self::short_syllable_end( substr( $w, 0, $at ) ) ) ) {
				$w = substr( $w, 0, $at );
			}
		} elseif ( $len > 1 && 'l' === $w[ $len - 1 ] && $len - 1 >= $r2 && 'l' === $w[ $len - 2 ] ) {
			$w = substr( $w, 0, -1 );
		}
		return str_replace( 'Y', 'y', $w );
	}

	/**
	 * Porter2's regions R1 and R2, as offsets.
	 *
	 * @param string $w Word.
	 * @return int[] [ r1, r2 ]
	 */
	private static function regions( string $w ): array {
		$len = strlen( $w );
		$r1  = $len;
		foreach ( array( 'gener', 'commun', 'arsen' ) as $pre ) {
			if ( 0 === strpos( $w, $pre ) ) {
				$r1 = strlen( $pre );
				break;
			}
		}
		if ( $r1 === $len ) {
			for ( $i = 1; $i < $len; $i++ ) {
				if ( ! self::vowel( $w[ $i ] ) && self::vowel( $w[ $i - 1 ] ) ) {
					$r1 = $i + 1;
					break;
				}
			}
		}
		$r2 = $len;
		for ( $i = $r1 + 1; $i < $len; $i++ ) {
			if ( ! self::vowel( $w[ $i ] ) && self::vowel( $w[ $i - 1 ] ) ) {
				$r2 = $i + 1;
				break;
			}
		}
		return array( min( $r1, $len ), min( $r2, $len ) );
	}

	/**
	 * Is a letter a vowel (Y, a consonant here, is not)?
	 *
	 * @param string $c Letter.
	 * @return bool
	 */
	private static function vowel( string $c ): bool {
		return false !== strpos( 'aeiouy', $c );
	}

	/**
	 * Does a word end with a suffix?
	 *
	 * @param string $w   Word.
	 * @param string $suf Suffix.
	 * @return bool
	 */
	private static function ends( string $w, string $suf ): bool {
		$n = strlen( $suf );
		return strlen( $w ) >= $n && substr( $w, -$n ) === $suf;
	}

	/**
	 * Does a word end in a short syllable?
	 *
	 * @param string $w Word.
	 * @return bool
	 */
	private static function short_syllable_end( string $w ): bool {
		$len = strlen( $w );
		if ( 2 === $len ) {
			return self::vowel( $w[0] ) && ! self::vowel( $w[1] );
		}
		if ( $len < 3 ) {
			return false;
		}
		$a = $w[ $len - 3 ];
		$b = $w[ $len - 2 ];
		$c = $w[ $len - 1 ];
		return ! self::vowel( $a ) && self::vowel( $b ) && ! self::vowel( $c ) && false === strpos( 'wxY', $c );
	}

	/**
	 * Is a word "short" in Porter2's sense?
	 *
	 * @param string $w  Word.
	 * @param int    $r1 R1 of the original word.
	 * @return bool
	 */
	private static function is_short( string $w, int $r1 ): bool {
		return $r1 >= strlen( $w ) && self::short_syllable_end( $w );
	}

	// ─── Sentences and questions ────────────────────────────────────────────

	/**
	 * The sentences of a text, in order. A full stop after "e.g.", "Pty",
	 * "No." or a number ("R1.5 million") does not end one.
	 *
	 * @param string $text      Plain text (block breaks as new lines).
	 * @param int    $min_words Shortest sentence kept.
	 * @return string[]
	 */
	public static function sentences( string $text, int $min_words = 4 ): array {
		$out = array();
		foreach ( preg_split( '/\n+/u', $text ) as $block ) {
			$block = trim( (string) preg_replace( '/\s+/u', ' ', (string) $block ) );
			if ( '' === $block ) {
				continue;
			}
			$parts = (array) preg_split( '/(?<=[.!?]|[.!?]["\')\]])\s+(?=["\'(\[]?[\p{Lu}\p{N}])/u', $block );
			$buf   = '';
			$count = count( $parts );
			foreach ( $parts as $i => $piece ) {
				$piece = trim( (string) $piece );
				$buf   = '' === $buf ? $piece : $buf . ' ' . $piece;
				if ( $i + 1 < $count && preg_match( '/(?:^|\s)([\p{L}.]+)\.$/u', $buf, $m ) ) {
					$abbr = rtrim( strtolower( $m[1] ), '.' );
					// "No. 5", "Fig. 2": only before a number. "e.g.", "Pty": always.
					$numbered = in_array( $abbr, array( 'no', 'nr', 'fig', 'vol', 'ref', 'tel' ), true );
					if ( in_array( $abbr, self::ABBREVIATIONS, true ) && ( ! $numbered || preg_match( '/^\d/', trim( (string) $parts[ $i + 1 ] ) ) ) ) {
						continue; // The sentence goes on.
					}
				}
				if ( str_word_count( $buf ) >= $min_words ) {
					$out[] = $buf;
				}
				$buf = '';
			}
			if ( '' !== $buf && str_word_count( $buf ) >= $min_words ) {
				$out[] = $buf;
			}
		}
		return $out;
	}

	/**
	 * Is a text written in English? Questions, definitions and keywords are
	 * built with English grammar, so a page in Afrikaans or isiZulu gets
	 * only what works in any language (2.17.0).
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function is_english( string $text ): bool {
		static $memo   = array();
		static $common = null;
		$key           = md5( $text );
		if ( isset( $memo[ $key ] ) ) {
			return $memo[ $key ];
		}
		if ( null === $common ) {
			$common = array_flip( array( 'the', 'and', 'of', 'to', 'a', 'in', 'is', 'you', 'that', 'it', 'for', 'on', 'with', 'as', 'are', 'this', 'be', 'your', 'at', 'or', 'have', 'from', 'by', 'not', 'can', 'will', 'an', 'we', 'they', 'if', 'our', 'more', 'all', 'so', 'do', 'what', 'about', 'when', 'which', 'there', 'how', 'was', 'were', 'has', 'one', 'but', 'their', 'its', 'also', "it's", 'than', 'into', 'out', 'up' ) );
		}
		$words = array_slice( self::words( $text ), 0, 800 );
		if ( count( $memo ) > 60 ) {
			$memo = array();
		}
		if ( count( $words ) < 12 ) {
			$memo[ $key ] = true; // Too little to tell.
			return true;
		}
		$hit = 0;
		foreach ( $words as $w ) {
			$hit += isset( $common[ $w ] ) ? 1 : 0;
		}
		$memo[ $key ] = $hit / count( $words ) >= 0.15;
		return $memo[ $key ];
	}

	/**
	 * Is a text written in Afrikaans or Dutch (2.18.0): their own small words
	 * ("die", "en", "nie", "jy") common in it, and far more than English
	 * ones? A product page of bullet points has few small words of any
	 * language, so it is neither. Words English has too ("van", "word",
	 * "die", "op") count only alongside at least three that only Afrikaans
	 * or Dutch has: "Delivery van, panel van, van hire in Bellville" is
	 * English; "is" and "in" are both, and count for neither.
	 *
	 * @since 2.18.0
	 * @param string $text Text.
	 * @return bool
	 */
	public static function is_afrikaans( string $text ): bool {
		static $memo = array();
		static $own  = null;
		static $both = null;
		static $eng  = null;
		$key         = md5( $text );
		if ( isset( $memo[ $key ] ) ) {
			return $memo[ $key ];
		}
		if ( null === $own ) {
			$own  = array_flip( array( 'het', 'nie', 'jy', 'jou', 'julle', 'ek', 'dit', 'om', 'te', 'wat', 'vir', 'kan', 'sal', 'ook', 'moet', 'waar', 'wanneer', 'hoekom', 'ons', 'hulle', 'sy', 'hy', 'uit', 'aan', 'oor', 'maar', 'meer', 'baie', 'elke', 'daar', 'hier', 'nou', 'nog', 'een', 'sonder', 'saam', 'tussen', 'asseblief', 'ik', 'niet', 'zijn', 'voor', 'dat', 'hun', 'wordt', 'ze', 'ook' ) );
			$both = array_flip( array( 'die', 'en', 'van', 'met', 'op', 'hoe', 'na', 'n', 'dan', 'je', 'er', 'word', 'de' ) );
			$eng  = array_flip( array( 'the', 'and', 'of', 'to', 'a', 'you', 'that', 'it', 'for', 'with', 'are', 'this', 'your', 'from', 'by', 'or', 'we', 'our' ) );
		}
		if ( count( $memo ) > 60 ) {
			$memo = array();
		}
		$words = array_slice( self::words( $text ), 0, 800 );
		if ( count( $words ) < 12 ) {
			$memo[ $key ] = false;
			return false;
		}
		$sure = 0;
		$hit  = 0;
		$en   = 0;
		foreach ( $words as $w ) {
			$sure += isset( $own[ $w ] ) ? 1 : 0;
			$hit  += isset( $own[ $w ] ) || isset( $both[ $w ] ) ? 1 : 0;
			$en   += isset( $eng[ $w ] ) ? 1 : 0;
		}
		$memo[ $key ] = $sure >= 3 && $hit / count( $words ) >= 0.12 && $hit > 2 * $en;
		return $memo[ $key ];
	}

	/**
	 * Is it a question?
	 *
	 * @param string $s Text.
	 * @return bool
	 */
	public static function is_question( string $s ): bool {
		$s = trim( $s );
		if ( '' === $s ) {
			return false;
		}
		if ( '?' === substr( $s, -1 ) ) {
			return true;
		}
		$first = strtolower( (string) strtok( $s, ' ' ) );
		return in_array( $first, array( 'what', 'how', 'why', 'when', 'where', 'who', 'which', 'can', 'does', 'do', 'is', 'are', 'should', 'will', 'could', 'would' ), true )
			&& str_word_count( $s ) >= 3
			&& ! preg_match( '/^how\s+to\s/i', $s )
			&& ! preg_match( '/^(what|how|why|when|where|who)\s+(we|you|i)\s/i', $s ); // "What we do" is a heading, not a question.
	}

	/**
	 * A section heading as the question a person would ask, or '' when the
	 * heading is not one: "Introduction", "Our team", a step or a tip ("Limit
	 * login attempts"), or a plain topic its section does not define.
	 *
	 * "What a WordPress backup includes" asks "What does a WordPress backup
	 * include?", "What it costs" on the business email page asks "How much
	 * does business email cost?" and "Do I need one" on the SSL page asks
	 * "Do I need an SSL certificate?": every question stands on its own.
	 *
	 * @param string $heading Heading text.
	 * @param string $context Text of the page, for names.
	 * @param string $topic   What the page is about, to say out "it" and "one".
	 * @param string $section Text under the heading.
	 * @return string
	 */
	public static function to_question( string $heading, string $context = '', string $topic = '', string $section = '' ): string {
		$h = trim( (string) preg_replace( '/^\s*(?:\d+[.)]|step\s+\d+[:.)]?|[ivx]+\.)\s*/iu', '', self::normal( $heading ) ) );
		$h = rtrim( $h, " :.-\u{2013}\u{2014}" );
		if ( '' === $h || str_word_count( $h ) > 14 ) {
			return '';
		}
		$low = strtolower( $h );
		if ( preg_match( '/^(introduction|intro|overview|summary|conclusion|final thoughts|in conclusion|wrapping up|contents|table of contents|related( posts| articles| products)?|share( this)?|comments?|leave a (reply|comment)|about( us)?|contact( us)?|get in touch|our (team|story|services|products|clients|partners|work)|meet the team|testimonials?|reviews?|references|sources|disclaimer|updates?|changelog|newsletter|subscribe|follow us|you may also like|read more|next steps|tl;?dr|key takeaways?|faqs?|frequently asked questions|what we do|who we are)$/', $low ) ) {
			return '';
		}
		if ( preg_match( '/^(our|my|we|us|i)\b/', $low ) ) {
			return '';
		}
		$first = (string) ( self::sentences( $section, 3 )[0] ?? '' );
		if ( '?' === substr( $h, -1 ) ) {
			// Already the question; "What Does WordPress 7.0.4 Actually Fix?"
			// is asked "What does WordPress 7.0.4 actually fix?" (2.17.1).
			$asked = self::is_title_case( $h ) ? self::sentence_case( $h, $context ) : self::upper_first( $h );
			return str_word_count( $h ) >= 2 ? self::resolve( $asked, $topic ) : '';
		}
		if ( self::is_imperative( $h, $first ) ) {
			return ''; // A step or a tip ("Limit login attempts"), not a question.
		}
		$tidy  = static function ( string $s ) use ( $context ): string {
			return self::sentence_case( trim( $s ), $context, false );
		};
		$does  = static function ( string $x ): string {
			return self::is_plural( $x ) ? 'do' : 'does';
		};
		$rules = array(
			'/^how\s+often\s+(?:to|should\s+you|do\s+you)\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'How often should you ' . $tidy( $m[1] ) . '?';
			},
			'/^how\s+long\s+(?:to|does\s+it\s+take\s+to)\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'How long does it take to ' . $tidy( $m[1] ) . '?';
			},
			'/^how\s+to\s+(.+)$/i'                         => static function ( $m ) use ( $tidy ) {
				return 'How do you ' . $tidy( $m[1] ) . '?';
			},
			'/^what\s+to\s+(.+)$/i'                        => static function ( $m ) use ( $tidy ) {
				return 'What should you ' . $tidy( $m[1] ) . '?';
			},
			'/^which\s+(.+?)\s+to\s+(.+)$/i'               => static function ( $m ) use ( $tidy ) {
				return 'Which ' . $tidy( $m[1] ) . ' should you ' . $tidy( $m[2] ) . '?';
			},
			'/^why\s+to\s+(.+)$/i'                         => static function ( $m ) use ( $tidy ) {
				return 'Why should you ' . $tidy( $m[1] ) . '?';
			},
			'/^what\s+(.+?)\s+costs?$/i'                   => static function ( $m ) use ( $tidy, $does ) {
				$x = $tidy( $m[1] );
				return 'How much ' . $does( $x ) . ' ' . $x . ' cost?';
			},
			'/^(?:the\s+)?(?:benefits|advantages|pros)\s+of\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What are the benefits of ' . $tidy( $m[1] ) . '?';
			},
			'/^(?:the\s+)?(?:disadvantages|cons|drawbacks|risks|dangers)\s+of\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What are the risks of ' . $tidy( $m[1] ) . '?';
			},
			'/^(?:the\s+)?(?:different\s+)?(?:types|kinds|forms)\s+of\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What types of ' . $tidy( $m[1] ) . ' are there?';
			},
			'/^(?:the\s+)?(?:cost|price|prices|pricing)\s+(?:of|for)\s+(.+)$/i' => static function ( $m ) use ( $tidy, $does ) {
				$x = $tidy( $m[1] );
				return 'How much ' . $does( $x ) . ' ' . $x . ' cost?';
			},
			'/^(.+?)\s+(?:costs?|prices?|pricing|fees?)$/i' => static function ( $m ) use ( $tidy, $does ) {
				$x = $tidy( $m[1] );
				return 'How much ' . $does( $x ) . ' ' . $x . ' cost?';
			},
			'/^(?:the\s+)?differences?\s+between\s+(.+?)\s+and\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What is the difference between ' . $tidy( $m[1] ) . ' and ' . $tidy( $m[2] ) . '?';
			},
			'/^(.+?)\s+(?:vs\.?|versus)\s+(.+)$/i'         => static function ( $m ) use ( $tidy ) {
				return 'What is the difference between ' . $tidy( $m[1] ) . ' and ' . $tidy( $m[2] ) . '?';
			},
			'/^why\s+(.+?)\s+(?:matters?|is important|are important|counts?)$/i' => static function ( $m ) use ( $tidy, $does ) {
				$x = $tidy( $m[1] );
				return 'Why ' . $does( $x ) . ' ' . $x . ' matter?';
			},
			'/^why\s+you\s+(?:should|need\s+to|must)\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'Why should you ' . $tidy( $m[1] ) . '?';
			},
			'/^when\s+(you|we)\s+(need|want|should|must|have\s+to)\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'When do ' . strtolower( $m[1] ) . ' ' . strtolower( (string) preg_replace( '/\s+/', ' ', $m[2] ) ) . ' ' . $tidy( $m[3] ) . '?';
			},
			'/^(?:when|if)\s+((?:you|your\s+[\p{L}\s]+?|it|they|we)\s+(?:are|is|get|gets|got|were|was|have\s+been|has\s+been)\s+[^,;?!]+)(?:[,;?!].*)?$/iu' => static function ( $m ) use ( $tidy ) {
				return 'What should you do when ' . $tidy( trim( $m[1] ) ) . '?';
			},
			'/^why\s+(.+?)\s+(is|are)\s+(not\s+|never\s+)?(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'Why ' . strtolower( $m[2] ) . ' ' . $tidy( $m[1] ) . ' ' . strtolower( (string) $m[3] ) . $tidy( $m[4] ) . '?';
			},
			'/^when\s+(.+?)\s+(is|are)\s+(not\s+)?(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'When ' . strtolower( $m[2] ) . ' ' . $tidy( $m[1] ) . ' ' . strtolower( (string) $m[3] ) . $tidy( $m[4] ) . '?';
			},
			'/^(?:the\s+)?(?:\d+\s+)?(?:most\s+)?common\s+(.+?)\s+(?:mistakes|errors|problems|issues)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What are the most common ' . $tidy( $m[1] ) . ' mistakes?';
			},
			'/^(?:\d+\s+)?(?:common\s+)?(?:mistakes|errors|problems|issues)\s+(?:with|when|in|to avoid (?:with|when|in))\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What mistakes should you avoid with ' . $tidy( $m[1] ) . '?';
			},
			'/^(?:the\s+)?(?:key\s+|main\s+)?features\s+of\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What are the main features of ' . $tidy( $m[1] ) . '?';
			},
			'/^(?:the\s+)?requirements\s+(?:for|of)\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What do you need for ' . $tidy( $m[1] ) . '?';
			},
			'/^what\s+you\s+need\s+(?:to\s+|for\s+)(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What do you need to ' . $tidy( $m[1] ) . '?';
			},
			'/^(?:a\s+|the\s+)?(?:beginner\'?s?\s+|complete\s+|quick\s+|ultimate\s+)?guide\s+to\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What should you know about ' . $tidy( $m[1] ) . '?';
			},
			'/^(.+?)\s+explained$/i'                       => static function ( $m ) use ( $tidy ) {
				$x = $tidy( $m[1] );
				return 'What ' . ( self::is_plural( $x ) ? 'are ' : 'is ' ) . $x . '?';
			},
			'/^getting\s+started\s+with\s+(.+)$/i'         => static function ( $m ) use ( $tidy ) {
				return 'How do you get started with ' . $tidy( $m[1] ) . '?';
			},
			'/^(?:\d+\s+)?(?:top\s+|best\s+|quick\s+|useful\s+)?tips\s+(?:for|on)\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What are the best tips for ' . $tidy( $m[1] ) . '?';
			},
			'/^(.+?)\s+tips$/i'                            => static function ( $m ) use ( $tidy ) {
				return 'What are the best ' . $tidy( $m[1] ) . ' tips?';
			},
			'/^when\s+to\s+(.+)$/i'                        => static function ( $m ) use ( $tidy ) {
				return 'When should you ' . $tidy( $m[1] ) . '?';
			},
			'/^where\s+to\s+(.+)$/i'                       => static function ( $m ) use ( $tidy ) {
				return 'Where can you ' . $tidy( $m[1] ) . '?';
			},
			'/^who\s+(?:is|are)\s+(.+?)\s+for$/i'          => static function ( $m ) use ( $tidy ) {
				$x = $tidy( $m[1] );
				return 'Who ' . ( self::is_plural( $x ) ? 'are ' : 'is ' ) . $x . ' for?';
			},
			'/^(?:\d+\s+)?(?:easy\s+|simple\s+)?steps\s+to\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What are the steps to ' . $tidy( $m[1] ) . '?';
			},
			'/^(?:the\s+)?best\s+(?:way|ways)\s+to\s+(.+)$/i' => static function ( $m ) use ( $tidy ) {
				return 'What is the best way to ' . $tidy( $m[1] ) . '?';
			},
			'/^(?:the\s+)?best\s+(.+)$/i'                  => static function ( $m ) use ( $tidy ) {
				$x = $tidy( $m[1] );
				return self::is_plural( $x ) ? 'What are the best ' . $x . '?' : 'What is the best ' . $x . '?';
			},
			'/^how\s+(.+?)\s+works?$/i'                    => static function ( $m ) use ( $tidy, $does ) {
				$x = $tidy( $m[1] );
				return 'How ' . $does( $x ) . ' ' . $x . ' work?';
			},
			'/^how\s+long\s+(.+)$/i'                       => static function ( $m ) use ( $tidy ) {
				return 'How long ' . $tidy( $m[1] ) . '?';
			},
		);
		foreach ( $rules as $re => $make ) {
			if ( preg_match( $re, $h, $m ) ) {
				$q = (string) $make( $m );
				return str_word_count( $q ) >= 3 ? self::resolve( self::tidy( $q ), $topic ) : '';
			}
		}
		// "What a WordPress backup includes", "What each plugin stores on
		// your site", "Where the limits actually show up": a clause that
		// needs "does" or "do" (or its own "can", "is") to ask (2.17.1).
		$asked = self::clause_question( $h, $topic, $tidy );
		if ( null !== $asked ) {
			return $asked;
		}
		// Written as a question without the question mark ("Why choose us").
		if ( self::is_question( $h ) ) {
			return self::resolve( self::upper_first( $h ) . '?', $topic );
		}
		// A plain topic ("Uptime", "Hosting backups"): "What is …?" only when
		// the section under it says what it is.
		$words = self::words( $h );
		$n     = count( $words );
		if ( ! $n || $n > 5 || '' === $first || DFSEO_Brain_Text::is_stop( (string) end( $words ) ) || DFSEO_Brain_Text::is_stop( $words[0] ) || ! self::defines( $first, $h ) ) {
			return '';
		}
		$x = $tidy( $h );
		return ( self::is_plural( $x ) ? 'What are ' : 'What is ' ) . $x . '?';
	}

	/**
	 * A heading written as a clause ("What each plugin stores on your
	 * site", "Where the limits actually show up", "What the customer
	 * actually sees", "Where you can download it") asked as a question:
	 * "What does each plugin store on your site?", "Where do the limits
	 * actually show up?". Null when the heading is no such clause; '' when
	 * it is one that asks nothing anyone searches ("What we do", "What your
	 * message says").
	 *
	 * @param string   $h     Heading.
	 * @param string   $topic What the page is about.
	 * @param callable $tidy  Cases a phrase from the page.
	 * @return string|null
	 */
	private static function clause_question( string $h, string $topic, callable $tidy ): ?string {
		if ( ! preg_match( '/^(what|where|when|why|how)\s+(.+)$/iu', $h, $m ) || preg_match( '/^(?:is|are|was|were|do|does|did|can|could|should|will|would|has|have|to|much|many|long|often|about|if|else)\b/i', $m[2] ) ) {
			return null;
		}
		$wh     = self::upper_first( strtolower( $m[1] ) );
		$tokens = preg_split( '/\s+/u', trim( $m[2] ) );
		$lows   = array_map( 'strtolower', (array) $tokens );
		$n      = count( $lows );
		$adverb = '/^(?:actually|really|always|never|usually|often|still|just|also|exactly|truly|quietly|automatically|sometimes|already|only|even)$/';
		$dets   = array( 'the', 'a', 'an', 'each', 'every', 'your', 'my', 'our', 'their', 'its', 'his', 'her', 'this', 'that', 'these', 'those', 'most', 'many', 'some', 'all', 'any', 'no' );
		$modal  = array( 'can', 'could', 'should', 'will', 'would', 'may', 'might', 'must', 'is', 'are', 'was', 'were' );
		$verb   = -1;
		$kind   = '';
		// The verb: a modal or "is", a verb ending in -s after a word that
		// is not "the" or "a", else a plain verb after a plural.
		for ( $k = 0; $k < $n && -1 === $verb; $k++ ) {
			if ( in_array( $lows[ $k ], $modal, true ) ) {
				$verb = $k;
				$kind = 'modal';
			}
		}
		if ( -1 === $verb ) {
			for ( $k = 0; $k < $n; $k++ ) {
				list( $base, $form ) = self::verb_form( $lows[ $k ] );
				$prev                = $k > 0 ? $lows[ $k - 1 ] : '';
				if ( '' !== $base && 's' === $form && ( ! in_array( $prev, $dets, true ) || in_array( $prev, array( 'this', 'that' ), true ) ) && ! preg_match( '/^\d/', $prev ) ) {
					$verb = $k;
					$kind = 's';
					break;
				}
			}
		}
		if ( -1 === $verb ) {
			for ( $k = 1; $k < $n; $k++ ) {
				list( $base, $form ) = self::verb_form( $lows[ $k ] );
				$j                   = $k - 1;
				while ( $j > 0 && preg_match( $adverb, $lows[ $j ] ) ) {
					--$j;
				}
				// A word the lexicon does not know is a verb here when a plural
				// comes before it and "on", "up", "the"… or nothing after it:
				// "most backup plugins choke on big sites".
				$next    = $lows[ $k + 1 ] ?? '';
				$unknown = '' === $base && strlen( $lows[ $k ] ) >= 3 && ! preg_match( '/s$/', $lows[ $k ] ) && ! self::is_closed( $lows[ $k ] ) && ! isset( self::lexicon( 'ADJ' )[ $lows[ $k ] ] ) && ( '' === $next || in_array( $next, array( 'on', 'in', 'at', 'to', 'for', 'with', 'up', 'down', 'out', 'off', 'about', 'over', 'into', 'from', 'the', 'a', 'an', 'your', 'their', 'when', 'if', 'so', 'like' ), true ) );
				if ( ( ( '' !== $base && 'base' === $form ) || $unknown ) && preg_match( '/[^s]s$|^(?:you|they|we|people)$/', $lows[ $j ] ) && ! in_array( $lows[ $j ], $dets, true ) ) {
					$base = '' !== $base ? $base : $lows[ $k ];
					$verb = $k;
					$kind = 'base';
					break;
				}
			}
		}
		if ( -1 === $verb ) {
			return null;
		}
		// Words between the subject and the verb that say how ("actually").
		$sub_end = $verb - 1;
		while ( $sub_end >= 0 && preg_match( $adverb, $lows[ $sub_end ] ) ) {
			--$sub_end;
		}
		if ( $sub_end < 0 ) {
			// "What makes DadsFam Splash different", "What actually reaches
			// you": the question word is the subject; it asks as it is.
			return 'what' === strtolower( $m[1] ) || 'how' === strtolower( $m[1] ) ? self::resolve( self::tidy( $wh . ' ' . $tidy( implode( ' ', (array) $tokens ) ) . '?' ), $topic ) : null;
		}
		$subject = implode( ' ', array_slice( (array) $tokens, 0, $sub_end + 1 ) );
		$first   = $lows[0];
		if ( in_array( $first, array( 'we', 'i', 'us', 'our', 'my' ), true ) ) {
			return ''; // "What we do" is a heading about the business, not a question.
		}
		$about = '' !== $topic && array_intersect( self::stems_of( $subject ), self::stems_of( $topic ) );
		if ( 'your' === $first && ! $about ) {
			return ''; // "What your message says" asks nothing anyone searches.
		}
		$how  = implode( ' ', array_slice( (array) $tokens, $sub_end + 1, $verb - $sub_end - 1 ) );
		$rest = implode( ' ', array_slice( (array) $tokens, $verb + 1 ) );
		if ( 'modal' === $kind ) {
			$aux  = $lows[ $verb ];
			$main = '';
		} else {
			list( $base ) = self::verb_form( $lows[ $verb ] );
			$aux          = 's' === $kind ? 'does' : 'do';
			$main         = '' !== $base ? $base : $lows[ $verb ];
		}
		$x = $tidy( $subject );
		// "What the numbers mean" on the uptime page asks about "the uptime
		// numbers"; on a page about a named product, "… in DadsFam Store
		// Credit".
		$tail = '';
		if ( 'the' === $first && ! $about && '' !== $topic ) {
			if ( preg_match( '/\p{Lu}/u', $topic ) ) {
				$tail = ' in ' . $topic;
			} elseif ( count( self::words( $topic ) ) <= 3 ) {
				$x = 'the ' . $topic . ' ' . (string) preg_replace( '/^the\s+/i', '', $x );
			}
		}
		$q = $wh . ' ' . $aux . ' ' . $x . ( '' !== $how ? ' ' . strtolower( $how ) : '' ) . ( '' !== $main ? ' ' . $main : '' ) . ( '' !== $rest ? ' ' . $tidy( $rest ) : '' ) . $tail . '?';
		return str_word_count( $q ) >= 3 ? self::resolve( self::tidy( $q ), $topic ) : '';
	}

	/**
	 * Does a sentence say what something is ("Uptime is the share of time…",
	 * "An off-site backup is a copy…")?
	 *
	 * @param string $sentence Sentence.
	 * @param string $thing    What it should define.
	 * @return bool
	 */
	/** Words after "is" that say where or how something is, not what it is. */
	const NOT_WHAT = array( 'in', 'on', 'at', 'out', 'now', 'also', 'still', 'currently', 'already', 'not', 'no', 'available', 'live', 'here', 'there', 'back', 'ready', 'open', 'built', 'included', 'listed', 'part', 'up', 'down', 'off', 'over', 'done', 'gone', 'coming', 'going', 'getting', 'being', 'run', 'running', 'installed', 'active', 'inactive', 'enabled', 'disabled', 'shown', 'set', 'where', 'why', 'how', 'what', 'when', 'just', 'only', 'always', 'never', 'often', 'usually', 'very', 'so', 'too', 'more', 'less', 'much', 'yours', 'mine', 'ours', 'theirs', 'worth', 'like', 'about', 'from', 'by', 'for', 'with', 'without', 'under', 'behind', 'between', 'inside', 'outside', 'near', 'safe', 'fine', 'easy', 'hard', 'important', 'different', 'better', 'worse', 'best', 'worst', 'right', 'wrong', 'true', 'false' );

	public static function defines( string $sentence, string $thing ): bool {
		// What it does, said of exactly that thing: "Two-factor
		// authentication asks for a second proof of who you are".
		// ("DadsFam Splash shows a welcome popup…": "shows" is a verb here, though
		// "show" can be a noun too.)
		if ( preg_match( '/^(?:(?:a|an|the)\s+)?(.{1,60}?)\s+(\p{L}+s)\s/iu', self::normal( $sentence ), $v ) && 's' === self::verb_form( $v[2] )[1] ) {
			$have = array_values( array_unique( self::stems_of( $v[1] ) ) );
			$need = array_values( array_unique( self::stems_of( $thing ) ) );
			sort( $have );
			sort( $need );
			if ( $have && $have === $need ) {
				return true;
			}
		}
		if ( ! preg_match( '/^(?:(?:a|an|the)\s+)?(.{1,60}?)\s+(?:is|are|means|refers to|stands for)\s+(\S+)/iu', self::normal( $sentence ), $m ) ) {
			return false;
		}
		// Where it is or how it is doing, not what it is: "DadsFam Cache is
		// in the official plugin directory", "… is now part of …" (2.17.1).
		if ( in_array( strtolower( (string) $m[2] ), self::NOT_WHAT, true ) ) {
			return false;
		}
		$words = self::words( $m[1] );
		if ( ! $words || self::is_closed( $words[0] ) || ( in_array( self::verb_form( $words[0] )[1], array( 'ing', 'base' ), true ) && ! in_array( self::stem( $words[0] ), self::stems_of( $thing ), true ) ) ) {
			return false; // "Choosing a web host is…" is not what a web host is.
		}
		$have = array_values( array_unique( self::stems_of( $m[1] ) ) );
		$need = array_values( array_unique( self::stems_of( $thing ) ) );
		if ( ! $need || ! $have || count( $have ) > count( $need ) + 1 || end( $have ) !== end( $need ) ) {
			return false; // "The WordPress login page" is not "the WordPress login".
		}
		return ! array_diff( $need, $have );
	}

	/**
	 * A phrase in sentence case: small letters, except names the context
	 * writes with a capital (WordPress, Cape Town), acronyms (SEO, SSL) and,
	 * optionally, the first word.
	 *
	 * Names are learned only from real sentences in the context (six or more
	 * words ending in a full stop), never from headings written In Title Case.
	 *
	 * @param string $phrase   Phrase.
	 * @param string $context  Text the names are learned from.
	 * @param bool   $first_up Capital on the first word.
	 * @return string
	 */
	public static function sentence_case( string $phrase, string $context = '', bool $first_up = true ): string {
		$out   = array();
		$parts = preg_split( '/(\s+)/u', trim( $phrase ), -1, PREG_SPLIT_DELIM_CAPTURE );
		$i     = 0;
		// A name of several words, written that way in the middle of the
		// page's own sentences, keeps every capital: "DadsFam Login Security",
		// not "DadsFam login Security" (2.17.1).
		$keep = '' !== $context ? self::names_in( trim( $phrase ), $context ) : array();
		foreach ( (array) $parts as $part ) {
			if ( '' === trim( (string) $part ) ) {
				$out[] = $part;
				continue;
			}
			$word  = (string) $part;
			$core  = trim( $word, ".,:;!?()\"'" );
			$rest  = function_exists( 'mb_substr' ) ? (string) mb_substr( $core, 1, null, 'UTF-8' ) : (string) substr( $core, 1 );
			$inner = preg_match( '/\p{Ll}\p{Lu}/u', $core ) && ( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $core, 'UTF-8' ) : strtoupper( $core ) ) !== $core;
			if ( isset( $keep[ $i ] ) || self::is_acronym( $core ) || self::is_name( $core, $context ) || $inner ) {
				$out[] = $word; // "SEO", "Cape", "WordPress" (a capital inside), never a SHOUTED word.
			} else {
				$word  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $word, 'UTF-8' ) : strtolower( $word );
				$out[] = 0 === $i && $first_up ? self::upper_first( $word ) : $word;
			}
			++$i;
		}
		return implode( '', $out );
	}

	/**
	 * Which words of a phrase belong to a name of two words or more that the
	 * context writes with its capitals in the middle of a sentence.
	 *
	 * @param string $phrase  Phrase.
	 * @param string $context Text.
	 * @return array<int,bool> Word index => true.
	 */
	private static function names_in( string $phrase, string $context ): array {
		// Only the context's real sentences: a title or a heading written In
		// Title Case says nothing about which words are names.
		static $prose = array();
		$ck           = md5( $context );
		if ( ! isset( $prose[ $ck ] ) ) {
			if ( count( $prose ) > 30 ) {
				$prose = array();
			}
			$keep = array();
			// Sentence by sentence: a heading run into its paragraph ("Your
			// WordPress Site Has the Same Problem. China, France and…") is
			// still a heading (2.17.2).
			foreach ( preg_split( '/\n+|(?<=[.!?])\s+(?=\p{Lu})/u', $context ) as $line ) {
				$line = trim( (string) $line );
				if ( str_word_count( $line ) < 6 ) {
					continue;
				}
				$caps = 0;
				$long = 0;
				if ( preg_match_all( '/(?<![\p{L}\p{N}])\p{L}[\p{L}\'\x{2019}-]*/u', $line, $lw ) ) {
					foreach ( $lw[0] as $w ) {
						if ( in_array( strtolower( $w ), array( 'a', 'an', 'the', 'of', 'in', 'on', 'or', 'and', 'to', 'for', 'at', 'by', 'with', 'vs', 'is' ), true ) ) {
							continue;
						}
						++$long;
						$caps += preg_match( '/^\p{Lu}/u', $w ) ? 1 : 0;
					}
				}
				if ( $long >= 3 && $caps / $long >= 0.6 ) {
					continue; // A title or a heading In Title Case.
				}
				$keep[] = $line;
			}
			$prose[ $ck ] = implode( "\n", $keep );
		}
		$context = $prose[ $ck ];
		if ( '' === $context ) {
			return array();
		}
		$words = preg_split( '/\s+/u', $phrase );
		$n     = count( (array) $words );
		$cores = array();
		foreach ( (array) $words as $k => $w ) {
			$cores[ $k ] = trim( (string) $w, ".,:;!?()\"'" );
		}
		$keep = array();
		for ( $a = 0; $a < $n; $a++ ) {
			if ( ! preg_match( '/^\p{Lu}/u', $cores[ $a ] ) ) {
				continue;
			}
			$b = $a;
			while ( $b + 1 < $n && preg_match( '/^[\p{Lu}\p{N}]/u', $cores[ $b + 1 ] ) ) {
				++$b;
			}
			for ( $end = $b; $end > $a; $end-- ) {
				$run = implode( ' ', array_slice( $cores, $a, $end - $a + 1 ) );
				if ( preg_match( '/(?<=[\p{Ll}\p{N},;]\s)' . preg_quote( $run, '/' ) . '(?![\p{L}\p{N}])/u', $context ) ) {
					for ( $k = $a; $k <= $end; $k++ ) {
						$keep[ $k ] = true;
					}
					$a = $end;
					break;
				}
			}
		}
		return $keep;
	}

	/**
	 * Is a word an adverb ("actually", "quickly", "automatically")? Words
	 * like "monthly", "family" or "early" are not.
	 *
	 * @param string $w Word.
	 * @return bool
	 */
	public static function is_adverb( string $w ): bool {
		$w = strtolower( trim( $w ) );
		if ( in_array( $w, array( 'actually', 'really', 'simply', 'quickly', 'easily', 'finally', 'usually', 'already', 'nearly', 'mostly', 'mainly', 'fully', 'truly', 'highly', 'slightly', 'rarely', 'barely', 'hardly', 'merely', 'largely', 'partly', 'quietly', 'properly', 'directly', 'exactly', 'entirely', 'clearly', 'freely', 'safely', 'securely', 'likely', 'only', 'even', 'just', 'very', 'quite', 'rather', 'almost', 'always', 'never', 'often', 'sometimes', 'still', 'also', 'too', 'instead', 'anyway', 'yet', 'again', 'perhaps', 'maybe', 'probably', 'definitely', 'certainly', 'honestly', 'genuinely', 'literally', 'basically', 'seriously', 'obviously', 'apparently', 'eventually', 'currently', 'recently', 'previously', 'originally', 'officially', 'specifically', 'separately', 'manually', 'automatically', 'instantly', 'immediately', 'constantly', 'typically', 'normally', 'slowly', 'regularly', 'completely', 'totally', 'absolutely', 'especially', 'particularly' ), true ) ) {
			return true;
		}
		return strlen( $w ) > 5 && (bool) preg_match( '/(?:ally|ously|ively|ently|antly|ably|ibly|fully|lessly|edly|ingly|arily|ately|ctly)$/', $w ) && ! in_array( $w, array( 'ally', 'rally', 'tally', 'bully', 'gully', 'reply', 'supply', 'assembly', 'anomaly', 'italy', 'family' ), true );
	}

	/**
	 * Is a word an acronym (SEO, SSL, FAQ, B2B), not a shouted word?
	 *
	 * @param string $w Word.
	 * @return bool
	 */
	public static function is_acronym( string $w ): bool {
		return (bool) preg_match( '/^[A-Z][A-Z0-9&]{1,5}s?$/', $w ) && ! in_array( $w, array( 'A', 'I' ), true );
	}

	/**
	 * Is a word a name in this context: written with a capital in the middle
	 * of real sentences far more often than without?
	 *
	 * @param string $word    Word as written.
	 * @param string $context Text.
	 * @return bool
	 */
	public static function is_name( string $word, string $context ): bool {
		if ( '' === $word || '' === $context || ! preg_match( '/^\p{Lu}/u', $word ) ) {
			return false;
		}
		$key = md5( $context );
		if ( ! isset( self::$names[ $key ] ) ) {
			if ( count( self::$names ) > 50 ) {
				self::$names = array();
			}
			self::$names[ $key ] = self::learn_names( $context );
		}
		$low = function_exists( 'mb_strtolower' ) ? mb_strtolower( $word, 'UTF-8' ) : strtolower( $word );
		return isset( self::$names[ $key ][ $low ] );
	}

	/**
	 * Names in a text: words capitalised mid-sentence at least twice and at
	 * least twice as often as they appear in small letters.
	 *
	 * @param string $text Text.
	 * @return array<string,bool>
	 */
	private static function learn_names( string $text ): array {
		$up     = array();
		$down   = array();
		$joined = array();
		foreach ( preg_split( '/\n+|(?<=[.!?])\s+/u', $text ) as $line ) {
			$line = trim( (string) $line );
			if ( str_word_count( $line ) < 6 || ! preg_match( '/[.!?]["\')\]]*$/u', $line ) || self::is_title_case( $line ) ) {
				continue; // Not a sentence: headings, titles and menus capitalise everything.
			}
			$words = (array) preg_split( '/\s+/u', $line );
			$prev  = '';
			foreach ( $words as $i => $w ) {
				$w = trim( (string) $w, ".,:;!?()\"'\u{201C}\u{201D}" );
				if ( '' === $w ) {
					continue;
				}
				$cap = (bool) preg_match( '/^\p{Lu}/u', $w );
				// The word before is a name too ("Cape Town", "DadsFam Backups"):
				// capitalised mid-sentence, or a word with a capital inside it.
				$after_name = '' !== $prev && ( preg_match( '/^\p{Lu}/u', $prev ) && ( $i > 1 || preg_match( '/^.\p{Ll}*\p{Lu}/u', $prev ) ) );
				$words_prev = $prev;
				$prev       = $w;
				if ( 0 === $i ) {
					continue;
				}
				$low = function_exists( 'mb_strtolower' ) ? mb_strtolower( $w, 'UTF-8' ) : strtolower( $w );
				if ( $cap ) {
					$up[ $low ] = ( $up[ $low ] ?? 0 ) + 1;
					if ( $after_name ) {
						$joined[ $low ] = ( $joined[ $low ] ?? 0 ) + 1;
						// Both words of "South Africa", "Cape Town".
						$p_low            = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $words_prev, 'UTF-8' ) : strtolower( (string) $words_prev );
						$joined[ $p_low ] = ( $joined[ $p_low ] ?? 0 ) + 1;
					}
				} else {
					$down[ $low ] = ( $down[ $low ] ?? 0 ) + 1;
				}
			}
		}
		$out = array();
		foreach ( $up as $w => $n ) {
			$lower = $down[ $w ] ?? 0;
			// Twice or more and mostly with a capital, part of a longer name,
			// or once and never in small letters ("in Johannesburg").
			if ( ( $n >= 2 && $n >= 2 * $lower ) || ( ! empty( $joined[ $w ] ) && $n > $lower ) || ( 0 === $lower && strlen( (string) $w ) >= 4 && '' === self::verb_form( (string) $w )[0] && ! self::is_closed( (string) $w ) ) ) {
				$out[ (string) $w ] = true;
			}
		}
		return $out;
	}

	/**
	 * Questions people ask about a topic (the "People also ask" kind).
	 *
	 * @param string $topic   Topic phrase.
	 * @param string $kind    thing | commercial | compare | task.
	 * @param string $context Text names are learned from.
	 * @param string $place   A place to ask about ("South Africa"), or ''.
	 * @return string[]
	 */
	public static function questions_about( string $topic, string $kind = 'thing', string $context = '', string $place = '' ): array {
		$x = self::sentence_case( trim( $topic ), $context, false );
		if ( '' === $x ) {
			return array();
		}
		$plural = self::is_plural( $x );
		$is     = $plural ? 'are' : 'is';
		$does   = $plural ? 'do' : 'does';
		$in     = '' !== $place && false === stripos( $x, (string) preg_replace( '/^the\s+/i', '', $place ) ) ? ' in ' . $place : '';
		if ( 'commercial' === $kind ) {
			// "best web hosting companies": what is asked about is the companies.
			$x      = (string) preg_replace( '/^(?:the\s+)?(?:\d+\s+)?(?:best|top|cheapest)\s+(?:\d+\s+)?/i', '', $x );
			$plural = self::is_plural( $x );
			$does   = $plural ? 'do' : 'does';
		}
		switch ( $kind ) {
			case 'task':
				$q = array(
					'How do you ' . $x . '?',
					'How long does it take to ' . $x . '?',
					'What do you need to ' . $x . '?',
					'Can you ' . $x . ' for free?',
				);
				break;
			case 'commercial':
				$q = array(
					'How much ' . $does . ' ' . $x . ' cost' . $in . '?',
					'How do you choose ' . self::with_article( $x ) . $in . '?',
					'What should you look for in ' . self::with_article( $x ) . '?',
					( $plural ? 'Are ' : 'Is ' ) . $x . ' worth it?',
				);
				break;
			case 'roundup':
				// "best braai spots in Durbanville": the best ones, and how to
				// choose one (2.17.1).
				$one  = (string) preg_replace( '/^(?:the\s+)?(?:\d+\s+)?(?:best|top|greatest|favourite|favorite)\s+(?:\d+\s+)?/i', '', $x );
				$core = (string) preg_split( '/\s+(?=(?:in|for|of|on|near|at|around|under)\s)/i', $one, 2 )[0];
				$tail = trim( (string) mb_substr( $one, mb_strlen( $core ) ) );
				$sing = self::is_plural( $core ) ? trim( (string) preg_replace( '/(\S+)$/u', self::singular( (string) preg_replace( '/^.*\s/u', '', $core ) ), $core ) ) : $core;
				$q    = array(
					'What ' . $is . ' the ' . preg_replace( '/^the\s+/i', '', $x ) . '?',
					'How do you choose ' . self::with_article( $sing ) . ( '' !== $tail ? ' ' . $tail : '' ) . '?',
					'What makes ' . self::with_article( $sing ) . ' worth it?',
				);
				break;
			case 'compare':
				$pair = str_replace( array( ' vs ', ' versus ', ' vs. ' ), ' and ', $x );
				$q    = array(
					'What is the difference between ' . $pair . '?',
					'Which is better: ' . str_replace( ' and ', ' or ', $pair ) . '?',
				);
				break;
			default:
				$a = self::with_article( $x );
				$q = array(
					'What ' . $is . ' ' . $a . '?',
					'How ' . $does . ' ' . $a . ' work?',
					'Why ' . $does . ' ' . $a . ' matter?',
					'What are the benefits of ' . $a . '?',
				);
		}
		return array_map( array( __CLASS__, 'tidy' ), $q );
	}

	/**
	 * Does a noun phrase name more than one thing ("backups", "people")?
	 *
	 * @param string $phrase Phrase.
	 * @return bool
	 */
	public static function is_plural( string $phrase ): bool {
		$words = self::words( $phrase );
		if ( ! $words ) {
			return false;
		}
		// "SPF, DKIM and DMARC", "hosting and plugins": more than one thing.
		if ( in_array( 'and', $words, true ) && ! in_array( $words[0], array( 'and' ), true ) && ! preg_match( '/\b(?:of|for|in|with)\b/i', $phrase ) ) {
			return true;
		}
		// The head of "types of backup" is "types"; of "backups for shops", "backups".
		$head = (string) end( $words );
		foreach ( $words as $i => $w ) {
			if ( $i > 0 && in_array( $w, array( 'of', 'for', 'in', 'on', 'with', 'from', 'to', 'at', 'by' ), true ) ) {
				$head = (string) $words[ $i - 1 ];
				break;
			}
		}
		if ( isset( self::IRREGULAR[ $head ] ) ) {
			return ! in_array( $head, array( 'data', 'media' ), true );
		}
		if ( in_array( $head, self::MASS, true ) || strlen( $head ) < 3 ) {
			return false;
		}
		return 's' === substr( $head, -1 ) && ! preg_match( '/(ss|us|is|ous|ics|ness|less|ws)$/', $head );
	}

	/**
	 * The singular of a word.
	 *
	 * @param string $w Word.
	 * @return string
	 */
	public static function singular( string $w ): string {
		$low = strtolower( $w );
		if ( isset( self::IRREGULAR[ $low ] ) ) {
			return self::IRREGULAR[ $low ];
		}
		if ( in_array( $low, self::MASS, true ) || ! self::is_plural( $low ) ) {
			return $w;
		}
		if ( preg_match( '/[^aeiou]ies$/', $low ) ) {
			return substr( $w, 0, -3 ) . 'y';
		}
		if ( preg_match( '/(sses|xes|ches|shes|zzes)$/', $low ) ) {
			return substr( $w, 0, -2 );
		}
		return substr( $w, 0, -1 );
	}

	/**
	 * "a " or "an " for a phrase, by how it sounds ("an SEO plugin", "a
	 * user", "an hour"). Empty for plurals and names when asked.
	 *
	 * @param string $phrase      Phrase.
	 * @param bool   $skip_plural '' for a plural.
	 * @return string
	 */
	public static function article( string $phrase, bool $skip_plural = false ): string {
		$phrase = trim( $phrase );
		if ( '' === $phrase || ( $skip_plural && self::is_plural( $phrase ) ) ) {
			return '';
		}
		$first = (string) strtok( $phrase, ' ' );
		if ( self::is_acronym( $first ) ) {
			return false !== strpos( 'AEFHILMNORSX', $first[0] ) ? 'an ' : 'a ';
		}
		$low = strtolower( $first );
		if ( preg_match( '/^(hour|honest|honou?r|heir)/', $low ) ) {
			return 'an ';
		}
		if ( preg_match( '/^(uni|use|usu|ur[aeiou]|eu|one\b|once)/', $low ) ) {
			return 'a ';
		}
		if ( preg_match( '/^[0-9]/', $low ) ) {
			return preg_match( '/^(8|11|18)(\D|$)/', $low ) ? 'an ' : 'a ';
		}
		return preg_match( '/^[aeiou]/', $low ) ? 'an ' : 'a ';
	}

	/**
	 * The task a "How to …" title teaches ("back up WordPress"), or ''.
	 *
	 * @param string $title   Title.
	 * @param string $context Text names are learned from.
	 * @return string
	 */
	public static function task_of( string $title, string $context = '' ): string {
		// "(The Easy Way)", "[SOLVED]" say how the page sells itself, not
		// the task (2.17.1).
		$t = trim( (string) preg_replace( '/\s*[(\[][^)\]]*[)\]]/u', '', self::normal( $title ) ) );
		// "Restoring a WordPress Backup Step by Step", "Moving Your Website
		// to a New Host": an "-ing" verb and what it is done to.
		if ( preg_match( '/^(\p{L}+ing)\s+((?:a|an|the|your|my|our)\s+.+?)(?:\s+step[\s-]by[\s-]step)?(?:\s*[:?|(\x{2013}\x{2014}-]\s.*)?\??$/iu', $t, $m ) ) {
			list( $base, $form ) = self::verb_form( $m[1] );
			if ( 'ing' === $form && str_word_count( $m[2] ) <= 8 ) {
				return self::sentence_case( $base . ' ' . trim( (string) $m[2] ), $context, false );
			}
		}
		if ( preg_match( '/^(?:\d+\s+ways\s+to|how\s+(?:to|do\s+(?:i|you))|a\s+guide\s+to|guide:\s*how\s+to)\s+(.+?)(?:\s*[:?|(\x{2013}\x{2014}-]\s.*)?\??$/iu', $t, $m ) ) {
			$task = trim( (string) $m[1] );
			$task = (string) preg_replace( '/\s+(?:in|for)\s+(?:19|20)\d{2}$/', '', $task );
			if ( str_word_count( $task ) >= 1 && str_word_count( $task ) <= 9 ) {
				return self::sentence_case( $task, $context, false );
			}
		}
		return '';
	}

	/**
	 * Does a text say a phrase: every meaningful word of it, in any form
	 * ("restoring a backup" says "restore backups")?
	 * Small words and question words are not needed.
	 *
	 * @param string $text   Text.
	 * @param string $phrase Phrase or search.
	 * @return bool
	 */
	public static function uses( string $text, string $phrase ): bool {
		$need = array_diff( array_unique( self::stems_of( $phrase ) ), array( 'what', 'how', 'whi', 'why', 'when', 'where', 'who', 'which', 'doe', 'do', 'can', 'much', 'mani' ) );
		if ( ! $need ) {
			return false;
		}
		$have = array_flip( self::stems_of( self::normal( $text ) ) );
		foreach ( $need as $s ) {
			if ( ! isset( $have[ $s ] ) ) {
				return false;
			}
		}
		return true;
	}

	// ─── Grammar: what each word is doing ─────────────────────────────────────
	//
	// A light, rule-based part-of-speech guess, so DadsFam AI can tell a thing
	// people search for ("off-site backups") from half a sentence ("uptime
	// allows"), an order ("Limit login attempts") from a topic ("Load
	// shedding and uptime"), and a word that describes ("South African
	// businesses") from the thing described. Everything is local: a small
	// lexicon of English verbs and function words, and the page's own text.

	/** Function words: they hold a sentence together and never start or end a keyword. */
	const CLOSED = 'a an the this that these those each every either neither no some any many much more most few fewer less least several all both half another other such what which whose whatever whichever i me my mine myself you your yours yourself yourselves he him his himself she her hers herself it its itself we us our ours ourselves they them their theirs themselves someone anyone everyone nobody somebody anybody everybody something anything everything nothing who whom about above across after against along amid among around as at before behind below beneath beside besides between beyond by despite down during except for from in inside into like near of off on onto out outside over past per since than through throughout till to toward towards under underneath unlike until up upon via with within without vs versus and or nor but so yet because although though while whereas if unless whether once then when where why how am is are was were be been being have has had having do does did done can could will would shall should may might must not never always often usually sometimes also too only just even still already almost very really quite rather there here now soon later sooner today tonight again ever twice instead however therefore thus hence else perhaps maybe probably simply easily quickly slowly fully mostly mainly first';

	/** Function words of Afrikaans and Dutch: a keyword never starts or ends with one. */
	const CLOSED_OTHER = 'die en van het is n jy jou nie dit om te wat met op vir kan sal word ook as hoe moet waar wanneer hoekom my ons hulle sy hy by uit na aan oor al maar of so meer baie elke daar hier toe dan de een in ik je niet zijn er voor dat met hun wordt';

	/** Common describing words: what comes before a noun without being part of its name. */
	const ADJ = 'new old good bad best better worst great big small large little long short high low fast slow quick easy hard simple free cheap expensive secure safe strong weak full whole complete main real true false same different own busy right wrong common popular local online offline daily weekly monthly yearly hourly regular private public special extra clean extra additional important useful helpful key major minor single double multiple various certain open live static custom default standard official original modern top latest recent current fresh early late basic advanced premium total unique typical proper perfect ideal quick-start';

	/** English verbs, in their plain form. */
	const VERBS = 'accept access achieve act add adjust advise affect agree aim allow analyse analyze answer appear apply approve argue arrange arrive ask assess assign assume attach attack attempt attend attract avoid back bake base be bear beat become begin believe belong benefit bet bill bind bite block blow boost borrow bother break bring browse build burn buy calculate call cancel care carry catch cause change charge chat check choose claim clean clear click climb close collect combine come comment compare compete complain complete compress concern confirm connect consider consist contact contain continue contribute control convert cook copy correct cost count cover crash create cross cry cut deal decide declare decrease define delay delete deliver demand deny depend describe deserve design destroy detect determine develop die differ disable disappear discover discuss display divide do download drag draw drink drive drop earn eat edit eliminate email embed enable encourage encrypt end enjoy ensure enter escape establish estimate evaluate examine exist expand expect experience explain explore export express extend fail fall feel fetch fight figure fill filter find finish fit fix flag flow fly focus follow force forget form forward freeze gain gather generate get give go grab grant grow guarantee guess guide hack handle hang happen hate have head hear help hide hire hit hold hope host hurt identify ignore imagine implement import improve include increase indicate inform insist install integrate intend invest invite involve join judge jump keep kill knock know land last launch lead learn leave lend let lie lift like limit link list listen live load lock log look lose love maintain make manage mark match matter mean measure meet mention migrate mind miss mix monitor move need notice notify obtain occur offer open operate optimise optimize order organise organize own pack paint pass pay perform pick place plan play point post prefer prepare present preserve press prevent print process produce promise protect prove provide publish pull purchase push put qualify raise rank reach read realise realize receive recognise recognize recommend record recover reduce refer refresh refuse register reject relate release rely remain remember remind remove renew rent repair repeat replace reply report represent request require reset resolve respond rest restore retain return reveal review ride ring rise risk roll run save say scan schedule search secure see seek seem select sell send serve set settle shake share ship shop show shut sign sit sleep slow smile solve sort sound speak speed spend split spread stand start state stay steal stick stop store strike struggle study submit succeed suffer suggest suit supply support suppose survive suspect switch sync take talk target teach tell tend test thank think throw tick track trade train transfer translate travel treat trigger trust try turn type understand undo unlock update upgrade upload use validate value verify view visit wait wake walk want warn wash waste watch wear win wish wonder work worry wrap write';

	/** Verbs that are as often things ("backups", "updates", "plans"): their -s form is no proof of a verb. */
	const NOUNY = 'access answer attack attempt back base benefit bet cause cross drive estimate guarantee monitor present sound suit bill block book break call care change charge chat check claim click comment contact control copy cost count cover crash cut deal demand design display download drop email end experience export fall feature figure file fill filter fix flag flow focus form guide hack head help hit hold hope host import increase judge kick land last launch lead limit link list load lock log look love mark match matter measure mind miss mix need notice offer open order pack paint pass pay pick place plan play point post press print process promise purchase push race rank record release rent repair report request reply rest result return review ride ring rise risk roll run save scan schedule search share ship shop show sign sleep sort speed spread stand start state stop store strike study supply support switch talk target test thank tick track trade train transfer travel treat trigger trust turn type update upgrade upload use value view visit wait walk want watch wish work wrap film tour shape stage phone picture message camp garden light site fire frame house text program name code brand force sale park market mail paper water page line table field power plant stock face step';

	/** Irregular past forms and the verb they belong to. */
	const PAST = array(
		'was'        => 'be',
		'were'       => 'be',
		'been'       => 'be',
		'had'        => 'have',
		'did'        => 'do',
		'done'       => 'do',
		'went'       => 'go',
		'gone'       => 'go',
		'got'        => 'get',
		'gotten'     => 'get',
		'made'       => 'make',
		'took'       => 'take',
		'taken'      => 'take',
		'gave'       => 'give',
		'given'      => 'give',
		'kept'       => 'keep',
		'sent'       => 'send',
		'built'      => 'build',
		'bought'     => 'buy',
		'sold'       => 'sell',
		'told'       => 'tell',
		'found'      => 'find',
		'held'       => 'hold',
		'lost'       => 'lose',
		'paid'       => 'pay',
		'ran'        => 'run',
		'meant'      => 'mean',
		'left'       => 'leave',
		'felt'       => 'feel',
		'brought'    => 'bring',
		'thought'    => 'think',
		'caught'     => 'catch',
		'taught'     => 'teach',
		'chose'      => 'choose',
		'chosen'     => 'choose',
		'wrote'      => 'write',
		'written'    => 'write',
		'drove'      => 'drive',
		'driven'     => 'drive',
		'broke'      => 'break',
		'broken'     => 'break',
		'spoke'      => 'speak',
		'spoken'     => 'speak',
		'stole'      => 'steal',
		'stolen'     => 'steal',
		'hid'        => 'hide',
		'hidden'     => 'hide',
		'shown'      => 'show',
		'knew'       => 'know',
		'known'      => 'know',
		'grew'       => 'grow',
		'grown'      => 'grow',
		'threw'      => 'throw',
		'thrown'     => 'throw',
		'saw'        => 'see',
		'seen'       => 'see',
		'came'       => 'come',
		'became'     => 'become',
		'began'      => 'begin',
		'begun'      => 'begin',
		'fell'       => 'fall',
		'fallen'     => 'fall',
		'forgot'     => 'forget',
		'forgotten'  => 'forget',
		'understood' => 'understand',
		'stood'      => 'stand',
		'won'        => 'win',
		'spent'      => 'spend',
		'led'        => 'lead',
		'met'        => 'meet',
		'sat'        => 'sit',
		'stuck'      => 'stick',
		'struck'     => 'strike',
		'wore'       => 'wear',
		'worn'       => 'wear',
		'froze'      => 'freeze',
		'frozen'     => 'freeze',
		'rose'       => 'rise',
		'risen'      => 'rise',
		'shook'      => 'shake',
		'slept'      => 'sleep',
		'dealt'      => 'deal',
		'drew'       => 'draw',
		'drawn'      => 'draw',
		'flew'       => 'fly',
		'flown'      => 'fly',
		'heard'      => 'hear',
		'rode'       => 'ride',
		'ridden'     => 'ride',
		'sought'     => 'seek',
		'woke'       => 'wake',
		'woken'      => 'wake',
		'lent'       => 'lend',
		'ate'        => 'eat',
		'eaten'      => 'eat',
	);

	/** Things you count without "a": "What does business email cost?", not "a business email". */
	const UNCOUNTED = array( 'security', 'software', 'hosting', 'email', 'data', 'information', 'advice', 'support', 'uptime', 'downtime', 'storage', 'traffic', 'content', 'research', 'equipment', 'feedback', 'insurance', 'maintenance', 'money', 'music', 'news', 'privacy', 'protection', 'spam', 'speed', 'weather', 'work', 'design', 'marketing', 'seo', 'wifi', 'bandwidth', 'access', 'encryption', 'authentication', 'performance', 'furniture', 'luggage', 'electricity', 'power', 'water', 'food', 'help', 'training', 'shipping', 'delivery', 'pricing', 'insurance', 'health', 'safety', 'evidence', 'knowledge', 'progress', 'transport', 'accommodation', 'cloud', 'ecommerce', 'e-commerce' );

	/**
	 * A word list as a set, built once.
	 *
	 * @param string $name CLOSED | ADJ | VERBS | NOUNY.
	 * @return array<string,int>
	 */
	private static function lexicon( string $name ): array {
		static $sets = array();
		if ( ! isset( $sets[ $name ] ) ) {
			$sets[ $name ] = array_flip( (array) preg_split( '/\s+/', (string) constant( 'self::' . $name ) ) );
		}
		return $sets[ $name ];
	}

	/**
	 * Is it a function word ("the", "of", "is", "you")?
	 *
	 * @param string $w Word.
	 * @return bool
	 */
	public static function is_closed( string $w ): bool {
		return isset( self::lexicon( 'CLOSED' )[ strtolower( $w ) ] );
	}

	/**
	 * Is it a describing word ("simple", "easy", "free") (2.17.4)?
	 *
	 * @since 2.17.4
	 * @param string $w Word.
	 * @return bool
	 */
	public static function is_describing( string $w ): bool {
		return isset( self::lexicon( 'ADJ' )[ strtolower( $w ) ] );
	}

	/**
	 * Is it a function word of Afrikaans or Dutch ("die", "van", "nie")?
	 *
	 * @since 2.18.0
	 * @param string $w Word.
	 * @return bool
	 */
	public static function is_other_small_word( string $w ): bool {
		return isset( self::lexicon( 'CLOSED_OTHER' )[ strtolower( trim( $w, "'\u{2019}" ) ) ] );
	}

	/**
	 * A verb and its particle, as people search them (2.18.0): "sign in",
	 * "top up", "drop off", "kids dress up".
	 *
	 * @since 2.18.0
	 * @param string $verb     The word before.
	 * @param string $particle The last word.
	 * @return bool
	 */
	public static function is_phrasal( string $verb, string $particle ): bool {
		if ( ! in_array( $particle, array( 'in', 'on', 'up', 'out', 'off', 'down', 'over', 'away', 'back', 'around', 'through' ), true ) ) {
			return false;
		}
		$verb = strtolower( $verb );
		$form = self::verb_form( $verb );
		// "In" and "on" are mostly where and when: only after the verbs people
		// search with them ("sign in", "check in", "add on", "dine in", "ride
		// on", "roll on", "trade in", "press on"), and never after a noun
		// ("coffee shops in", "best deals on", "where to stay in").
		if ( in_array( $particle, array( 'in', 'on' ), true ) ) {
			$base = '' !== $form[0] ? $form[0] : $verb;
			return 's' !== $form[1] && in_array( $base, array( 'sign', 'log', 'check', 'plug', 'drop', 'fill', 'cash', 'opt', 'tune', 'phase', 'settle', 'move', 'break', 'give', 'hand', 'dive', 'chip', 'kick', 'pitch', 'zero', 'sleep', 'lock', 'tuck', 'turn', 'switch', 'carry', 'hold', 'try', 'take', 'catch', 'hang', 'pass', 'put', 'click', 'tap', 'snap', 'clip', 'bolt', 'slip', 'pull', 'jump', 'hop', 'keep', 'go', 'get', 'add', 'work', 'count', 'rely', 'build', 'focus', 'dine', 'walk', 'drive', 'pop', 'top', 'log', 'ride', 'roll', 'trade', 'stick', 'press', 'screw', 'glue', 'iron', 'sew', 'pin', 'zip', 'lace', 'tie', 'slide', 'cut', 'buy', 'stand', 'sit', 'lie', 'phone', 'call', 'pay' ), true );
		}
		return '' !== $form[0] || in_array( $verb, array( 'top', 'dress', 'tune', 'plug', 'warm', 'pop', 'opt', 'dish', 'kick', 'cool', 'hang', 'line', 'sold', 'wind', 'chill', 'freshen', 'touch', 'rub', 'clock', 'cash', 'max', 'log', 'sign' ), true );
	}

	/**
	 * A business's name as people write it, without its legal form (2.18.0):
	 * "Botha Electrical (Pty) Ltd" is "Botha Electrical". Only where two
	 * words or more are left: "Botha (Pty) Ltd" stays as it is.
	 *
	 * @since 2.18.0
	 * @param string $name Name.
	 * @return string
	 */
	public static function without_legal_form( string $name ): string {
		$name = trim( html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$cut  = $name;
		for ( $i = 0; $i < 3; $i++ ) {
			$less = trim( (string) preg_replace( '/[\s,]+(?:\(\s*pty\.?\s*\)\s*(?:ltd|limited)?|pty\.?\s*(?:ltd|limited)|ltd|limited|inc|llc|npc|plc|gmbh|\(\s*rf\s*\))\.?$/iu', '', $cut ) );
			if ( $less === $cut ) {
				break;
			}
			$cut = $less;
		}
		return $cut !== $name && count( (array) preg_split( '/[^\p{L}\p{N}]+/u', $cut, -1, PREG_SPLIT_NO_EMPTY ) ) >= 2 ? $cut : $name;
	}

	/**
	 * Is it a function word in English, Afrikaans or Dutch ("the", "die",
	 * "hoe")?
	 *
	 * @param string $w Word.
	 * @return bool
	 */
	public static function is_small_word( string $w ): bool {
		$w = strtolower( trim( $w, "'\u{2019}" ) );
		return self::is_closed( $w ) || isset( self::lexicon( 'CLOSED_OTHER' )[ $w ] );
	}

	/**
	 * Which verb a word is a form of, and which form: base ("keep"), s
	 * ("keeps"), past ("kept", "allowed") or ing ("keeping").
	 *
	 * @param string $w Word.
	 * @return array{0:string,1:string} [verb, form], or ['', ''] for no verb.
	 */
	public static function verb_form( string $w ): array {
		static $memo = array();
		$w           = strtolower( $w );
		if ( isset( $memo[ $w ] ) ) {
			return $memo[ $w ];
		}
		$verbs = self::lexicon( 'VERBS' );
		$out   = array( '', '' );
		if ( isset( self::PAST[ $w ] ) ) {
			$out = array( self::PAST[ $w ], 'past' );
		} elseif ( isset( $verbs[ $w ] ) ) {
			$out = array( $w, 'base' );
		} else {
			$tries = array();
			if ( preg_match( '/^(.+)ies$/', $w, $m ) ) {
				$tries[] = array( $m[1] . 'y', 's' );
			}
			if ( preg_match( '/^(.+(?:s|x|z|ch|sh|o))es$/', $w, $m ) ) {
				$tries[] = array( $m[1], 's' );
			}
			if ( preg_match( '/^(.+[^s])s$/', $w, $m ) ) {
				$tries[] = array( $m[1], 's' );
			}
			if ( preg_match( '/^(.+)ied$/', $w, $m ) ) {
				$tries[] = array( $m[1] . 'y', 'past' );
			}
			if ( preg_match( '/^(.+)ed$/', $w, $m ) ) {
				$tries[] = array( $m[1], 'past' );
				$tries[] = array( $m[1] . 'e', 'past' );
				if ( preg_match( '/(.)\1$/', $m[1] ) ) {
					$tries[] = array( substr( $m[1], 0, -1 ), 'past' );
				}
			}
			if ( preg_match( '/^(.{2,})ing$/', $w, $m ) ) {
				$tries[] = array( $m[1], 'ing' );
				$tries[] = array( $m[1] . 'e', 'ing' );
				if ( preg_match( '/(.)\1$/', $m[1] ) ) {
					$tries[] = array( substr( $m[1], 0, -1 ), 'ing' );
				}
			}
			foreach ( $tries as $t ) {
				if ( isset( $verbs[ $t[0] ] ) ) {
					$out = $t;
					break;
				}
			}
		}
		if ( count( $memo ) > 5000 ) {
			$memo = array();
		}
		$memo[ $w ] = $out;
		return $out;
	}

	/**
	 * Is it a verb that is rarely a thing ("allows", "keeps", "tells"), so a
	 * phrase holding it is half a sentence?
	 *
	 * @param string $w Word.
	 * @return bool
	 */
	public static function is_plain_verb( string $w ): bool {
		list( $base, $form ) = self::verb_form( $w );
		return '' !== $base && in_array( $form, array( 'base', 's' ), true ) && ! isset( self::lexicon( 'NOUNY' )[ $base ] );
	}

	/**
	 * The words and punctuation of a text, lower case, with every line break
	 * kept as "|" (a heading or list item ends there).
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function tokens( string $text ): array {
		static $memo = array();
		$key         = md5( $text );
		if ( isset( $memo[ $key ] ) ) {
			return $memo[ $key ];
		}
		$low = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$low = str_replace( array( "\u{2019}", "\u{2018}" ), "'", $low );
		$out = array();
		if ( preg_match_all( '/[\p{L}\p{N}]+(?:[\'.\-][\p{L}\p{N}]+)*|\n|[^\s\p{L}\p{N}]/u', $low, $m ) ) {
			foreach ( $m[0] as $t ) {
				$out[] = "\n" === $t ? '|' : $t;
			}
		}
		if ( count( $memo ) > 30 ) {
			$memo = array();
		}
		$memo[ $key ] = $out;
		return $out;
	}

	/**
	 * Can a noun phrase start right after this token: the start of a line,
	 * punctuation, a function word, a number, a describing word or a verb?
	 *
	 * @param string $t Token before.
	 * @return bool
	 */
	private static function opens( string $t ): bool {
		if ( '|' === $t || ! preg_match( '/[\p{L}\p{N}]/u', $t ) || preg_match( '/^\d/', $t ) || self::is_closed( $t ) || isset( self::lexicon( 'ADJ' )[ $t ] ) ) {
			return true;
		}
		if ( in_array( $t, array( 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'twenty', 'hundred' ), true ) ) {
			return true;
		}
		list( $base, $form ) = self::verb_form( $t );
		// "keep shared hosting", "using shared hosting"; never "shared" in
		// "shared hosting vs VPS", which is part of the name, nor a word that
		// is as often a thing ("load" in "load shedding").
		if ( '' === $base || ( isset( self::lexicon( 'NOUNY' )[ $base ] ) && 'ing' !== $form ) ) {
			return false;
		}
		return in_array( $form, array( 'base', 's', 'ing' ), true );
	}

	/**
	 * Can a noun phrase end right before this token: the end of a line,
	 * punctuation, a function word or a verb?
	 *
	 * @param string $t Token after.
	 * @return bool
	 */
	private static function closes( string $t ): bool {
		if ( '|' === $t || ! preg_match( '/[\p{L}\p{N}]/u', $t ) || self::is_closed( $t ) ) {
			return true;
		}
		list( $base, $form ) = self::verb_form( $t );
		// A verb ends it ("backups live"); a word that is as often a thing
		// does not ("web host", "DNS records").
		return '' !== $base && 'ing' !== $form && ! isset( self::lexicon( 'NOUNY' )[ $base ] );
	}

	/**
	 * How a phrase is used in a text: how often, and how often it stands as a
	 * whole thing ("Off-site backups live somewhere else"), not as a
	 * describing word ("South African businesses") or a piece of a longer
	 * name ("hosting vs VPS" in "shared hosting vs VPS").
	 *
	 * @param string $phrase Phrase.
	 * @param string $text   Text.
	 * @return array{n:int,whole:int,verb:int} Uses; uses as a whole thing; uses where it could be an order.
	 */
	public static function slots( string $phrase, string $text ): array {
		$need = self::words( $phrase );
		$k    = count( $need );
		$out  = array(
			'n'     => 0,
			'whole' => 0,
			'verb'  => 0,
		);
		if ( ! $k ) {
			return $out;
		}
		$toks = self::tokens( $text );
		$n    = count( $toks );
		for ( $i = 0; $i + $k <= $n; $i++ ) {
			if ( $toks[ $i ] !== $need[0] ) {
				continue;
			}
			for ( $j = 1; $j < $k; $j++ ) {
				if ( $toks[ $i + $j ] !== $need[ $j ] ) {
					continue 2;
				}
			}
			++$out['n'];
			$before = $i > 0 ? $toks[ $i - 1 ] : '|';
			if ( self::opens( $before ) && self::closes( $i + $k < $n ? $toks[ $i + $k ] : '|' ) ) {
				++$out['whole'];
			}
			// "to monitor uptime", "you limit login attempts", or an order
			// at the start of a line: the first word is doing, not naming.
			if ( in_array( $before, array( '|', 'to', 'you', 'we', 'i', 'they', 'can', 'will', 'should', 'must', 'and', 'then', 'please', 'never', 'always' ), true ) || ( '.' === $before ) ) {
				++$out['verb'];
			}
		}
		return $out;
	}

	/**
	 * Is a phrase a thing, not half a sentence: no verb in it that is not a
	 * task at its start ("restore a backup") or a describing "-ed" word
	 * before a noun ("shared hosting", "encrypted backups")?
	 *
	 * @param string $phrase Phrase.
	 * @return bool
	 */
	public static function is_thing( string $phrase ): bool {
		$w = self::words( $phrase );
		$k = count( $w );
		if ( ! $k || self::is_closed( $w[0] ) || self::is_closed( $w[ $k - 1 ] ) ) {
			return false;
		}
		$preps = array( 'of', 'for', 'in', 'to', 'on', 'with', 'from', 'at', 'by', 'about', 'into', 'over', 'under' );
		foreach ( $w as $i => $word ) {
			$prev     = $i > 0 ? $w[ $i - 1 ] : '';
			$particle = $i > 0 && in_array( $word, array( 'up', 'out', 'off', 'down', 'in', 'on', 'over', 'away', 'back' ), true ) && '' !== self::verb_form( $prev )[0];
			if ( self::is_closed( $word ) && ! $particle && ! in_array( $word, array( 'of', 'and', 'for', 'in', 'to', 'on', 'with', 'vs', 'versus', 'a', 'an', 'the', 'your', 'from', 'at', 'by', 'or' ), true ) ) {
				return false; // A clause word inside (is, can, this, which).
			}
			// "a", "the", "your" start a new thing: fine after "of" or a verb
			// ("choose a web host"), not after a noun ("signs your site").
			if ( $i > 0 && in_array( $word, array( 'a', 'an', 'the', 'your' ), true ) && ! in_array( $prev, $preps, true ) && ! in_array( $prev, array( 'up', 'out', 'off', 'down', 'away', 'back' ), true ) ) {
				list( $pb ) = self::verb_form( $prev );
				if ( '' === $pb || isset( self::lexicon( 'NOUNY' )[ $pb ] ) ) {
					return false;
				}
			}
			// A describing word after a noun starts another thing ("backup
			// mistakes small businesses").
			if ( $i > 0 && isset( self::lexicon( 'ADJ' )[ $word ] ) && ! self::is_closed( $prev ) && ! isset( self::lexicon( 'ADJ' )[ $prev ] ) && ! preg_match( '/^\d/', $prev ) ) {
				return false;
			}
			list( $base, $form ) = self::verb_form( $word );
			if ( '' === $base ) {
				continue;
			}
			if ( 'ing' === $form ) {
				// "emails going to spam" is a clause; "web hosting in South
				// Africa" and "booking sites" are things.
				$next = $w[ $i + 1 ] ?? '';
				if ( $i > 0 && '' !== $next && self::is_closed( $next ) && ! in_array( $next, array( 'and', 'or' ), true ) && ! isset( self::lexicon( 'NOUNY' )[ $base ] ) ) {
					return false;
				}
				continue;
			}
			$nouny = isset( self::lexicon( 'NOUNY' )[ $base ] );
			if ( 'past' === $form ) {
				// Shared hosting, yes; backups explained or kept somewhere, no.
				$next       = $w[ $i + 1 ] ?? '';
				$adjectival = ! isset( self::PAST[ $word ] ) || in_array( $word, array( 'broken', 'hidden', 'built', 'paid', 'lost', 'sold', 'known', 'given', 'chosen', 'stolen' ), true );
				if ( '' === $next || self::is_closed( $next ) || ! $adjectival ) {
					return false;
				}
				continue;
			}
			if ( 's' === $form && ! $nouny ) {
				return false; // Half a sentence, such as uptime allows.
			}
			if ( 'base' === $form && $i > 0 && ! $nouny && ! in_array( $w[ $i - 1 ], array( 'to', 'and', 'or' ), true ) ) {
				return false; // Half a sentence, such as numbers mean.
			}
			if ( 'base' === $form && $i > 0 && ! $nouny && 'to' === $w[ $i - 1 ] && $i > 1 ) {
				return false; // "prefer to stay".
			}
		}
		return true;
	}

	/**
	 * Is a heading or sentence an instruction ("Limit login attempts", "Do
	 * not use admin", "Ask about backups")? A word that is also a thing
	 * ("Update schedule", "Design tips") counts only when the section under
	 * it starts with an instruction too.
	 *
	 * @param string $s         Heading or sentence.
	 * @param string $follow_up First sentence under a heading, when known.
	 * @return bool
	 */
	public static function is_imperative( string $s, string $follow_up = '' ): bool {
		$w = self::words( $s );
		if ( ! $w ) {
			return false;
		}
		$i = 0;
		if ( in_array( $w[0], array( "don't", 'dont', 'never', 'always', 'please', 'just' ), true ) ) {
			$i = 1;
		} elseif ( 'do' === $w[0] ) {
			if ( ! isset( $w[1] ) || 'not' !== $w[1] ) {
				return false; // "Do I need one?" asks.
			}
			$i = 2;
		}
		if ( ! isset( $w[ $i ] ) ) {
			return false;
		}
		list( $base, $form ) = self::verb_form( $w[ $i ] );
		if ( 'base' !== $form || in_array( $base, array( 'be', 'have', 'do' ), true ) ) {
			return false;
		}
		if ( $i > 0 ) {
			return true; // "Never share passwords".
		}
		$next = $w[1] ?? '';
		// "Cost of a website", "Review of the plans": a noun with "of" after
		// it names something; it tells nobody to do anything (2.17.0).
		if ( 'of' === $next && isset( self::lexicon( 'NOUNY' )[ $base ] ) ) {
			return false;
		}
		if ( isset( self::lexicon( 'NOUNY' )[ $base ] ) && '' !== $next && ! self::is_closed( $next ) && ! preg_match( '/^\d/', $next ) ) {
			return '' !== $follow_up && self::is_imperative( $follow_up );
		}
		return true;
	}

	/**
	 * Is a line written In Title Case (most longer words capitalised)?
	 *
	 * @param string $line Line.
	 * @return bool
	 */
	public static function is_title_case( string $line ): bool {
		$words = array_values(
			array_filter(
				(array) preg_split( '/\s+/u', trim( $line ) ),
				static function ( $w ) {
					return strlen( (string) $w ) > 3 && preg_match( '/^\p{L}/u', (string) $w );
				}
			)
		);
		if ( count( $words ) < 2 ) {
			return false;
		}
		$caps = 0;
		foreach ( $words as $w ) {
			$caps += preg_match( '/^\p{Lu}/u', (string) $w ) ? 1 : 0;
		}
		return $caps >= 0.7 * count( $words );
	}

	/**
	 * A noun phrase ready to stand in a question: "an SSL certificate",
	 * "business email", "WordPress backups".
	 *
	 * @param string $np Noun phrase, cased.
	 * @return string
	 */
	public static function with_article( string $np ): string {
		$np = trim( $np );
		if ( '' === $np || self::is_plural( $np ) || preg_match( '/^(a|an|the|your|my|our|their|this|that)\s/i', $np ) ) {
			return $np;
		}
		// The thing itself is what comes before "for", "of" or "to": "SEO
		// for WooCommerce stores" is SEO, with no "an" (2.17.1).
		$core  = (string) preg_split( '/\s+(?:for|of|in|on|to|with|from|about|without|vs\.?|versus|at|by)\s+/iu', $np, 2 )[0];
		$words = self::words( '' !== trim( $core ) ? $core : $np );
		$head  = (string) end( $words );
		$names = 0;
		$big   = 0;
		foreach ( (array) preg_split( '/\s+/u', '' !== trim( $core ) && $core !== $np && preg_match( '/^\p{Lu}/u', $np ) ? $np : $core ) as $part ) {
			// A name keeps its small joining words: "Sonnet 5.5 for WordPress"
			// is a name, so no "a" (2.17.1).
			if ( preg_match( '/^(?:of|for|and|in|on|to|with|the|a|an|de|van|von|du|la|le)$/u', (string) $part ) ) {
				continue;
			}
			++$big;
			$names += preg_match( '/^[\p{Lu}\p{N}]/u', (string) $part ) ? 1 : 0;
		}
		// Business email, load shedding, Google Drive: no "a" or "an".
		if ( in_array( $head, self::UNCOUNTED, true ) || preg_match( '/ing$/', $head ) || ( $big > 0 && $big === $names ) ) {
			return $np;
		}
		return self::article( $np ) . $np;
	}

	/**
	 * A question with "it", "one" or "they" said out: "What does it cost?"
	 * on the SSL page asks "What does an SSL certificate cost?".
	 *
	 * @param string $q     Question.
	 * @param string $topic What the page is about (cased noun phrase).
	 * @return string
	 */
	public static function resolve( string $q, string $topic ): string {
		if ( '' === $topic ) {
			return $q;
		}
		// A name is one thing, even when it ends in "s" ("DadsFam Backups").
		$plural = self::is_plural( $topic ) && ! preg_match( '/^(?:[\p{Lu}\p{N}][^\s]*\s*)+$/u', trim( $topic ) );
		$np     = self::with_article( $topic );
		$bare   = (string) preg_replace( '/^(?:a|an)\s+/i', '', $np );
		$map    = $plural
			? array(
				'/\b(do|are|can|should|will)\s+they\b/i' => '$1 ' . $bare,
				'/\bneed\s+them\b/i'                     => 'need ' . $bare,
				'/\bthey\b/i'                            => $bare,
			)
			: array(
				'/\b(does|is|can|should|will|did)\s+it\b(?!\s+(?:safe|possible|worth|hard|easy|necessary|legal|true|okay|ok|better|best|important|normal|wise|smart|risky|too|really|actually|still|a\s+good\s+idea|time)\b)/i' => '$1 ' . $np,
				'/\bneed\s+(?:one|it)\b/i'               => 'need ' . $np,
				'/\b(get|buy|use|choose|have)\s+one\b/i' => '$1 ' . $np,
				'/\b(use|get|buy|choose|install|enable|set up|turn on|switch on|renew|download|update|try|find)\s+it\b/i' => '$1 ' . $bare,
				'/\bcost\s+of\s+it\b/i'                  => 'cost of ' . $np,
			);
		foreach ( $map as $re => $to ) {
			$q = (string) preg_replace( $re, $to, $q, 1 );
		}
		if ( preg_match( '/^(what\s+is|what\'s)\s+included\??$/i', trim( $q ) ) ) {
			$q = 'What is included with ' . $np . '?';
		}
		return $q;
	}

	/**
	 * What kind of answer a question wants.
	 *
	 * @param string $q Question.
	 * @return string cost | time | often | steps | why | define | compare | choose | list | need | who | explain | benefits | yesno | where | when | other
	 */
	public static function aspect( string $q ): string {
		$q     = ' ' . strtolower( trim( (string) preg_replace( '/[?!.,:;"]+/u', ' ', self::normal( $q ) ) ) ) . ' ';
		$q     = (string) preg_replace( '/\s+/u', ' ', $q );
		$rules = array(
			'cost'     => '/\s(how much|costs?|price|prices|pricing|fees?|cheap|cheapest|expensive|afford|for free)\s/',
			'often'    => '/^\s(how often|how frequently)\s/',
			'time'     => '/^\s(how long|how fast|how quickly)\s/',
			'compare'  => '/\s(difference|differences|vs|versus|better)\s|^\swhich is\s/',
			'need'     => '/^\s(what (do|will|would) (i|you|we) need|what is needed|what does it take)\s/',
			'list'     => '/^\s(what (types|kinds|signs)|what are the (signs|types|kinds|steps|parts|most common|common|main)|how (do|can) (i|you) (know|tell)|what (should|to) (you )?look for|what does .+ (include|cover)|what is included|what\'s included|what do you get)\s/',
			'who'      => '/^\swho (is|are|should) .+\s/',
			'choose'   => '/^\s(which|what is the best|how (do|can|should|to) (i |you )?(choose|pick|select))\s|\sbest\s/',
			'steps'    => '/^\s(how to|how (do|can|should) (i|you|we)|what are the steps)\s/',
			'explain'  => '/^\show (does|do|did|is|are)\s.+\s(work|happen|affect|help|protect)\s/',
			'benefits' => '/\s(benefits?|advantages?|pros)\s/',
			'why'      => '/^\swhy\s/',
			'define'   => '/^\s(what (is|are)|what does .+ mean|who (is|are))\s/',
			'yesno'    => '/^\s(is|are|can|does|do|should|will|did)\s/',
			'where'    => '/^\swhere\s/',
			'when'     => '/^\swhen\s/',
		);
		foreach ( $rules as $aspect => $re ) {
			if ( preg_match( $re, $q ) ) {
				return $aspect;
			}
		}
		return 'other';
	}

	/**
	 * Does a text give the kind of answer a question wants: a price for "how
	 * much", a time for "how long", steps for "how to", a reason for "why"?
	 *
	 * @param string $aspect From aspect().
	 * @param string $text   Answer text.
	 * @param int    $items  List items that go with it.
	 * @return bool
	 */
	public static function answers( string $aspect, string $text, int $items = 0 ): bool {
		$t = ' ' . strtolower( self::normal( $text ) ) . ' ';
		switch ( $aspect ) {
			case 'cost':
				// "Free" as a price ("it is free", "a free SSL certificate"), not
				// as the name of a tier ("the free version is on WordPress.org")
				// (2.17.1).
				return (bool) preg_match( '/(?:\br|zar|\$|€|£|us\$)\s?\d|\b\d+[\d,.]*\s?(?:rand|dollars?|euros?|pounds?)\b|\bfree\b(?!\s+(?:version|versions|plugin|plugins|plan|plans|tier|tiers|trial|trials|edition|editions|download|downloads|account|accounts|one|ones|side|part|parts)\b)|\bno (?:extra )?(?:cost|charge)\b|\bincluded\b|\bcosts? (?:about|around|from|between|less|more|nothing)\b/u', $t );
			case 'time':
				$n = '(?:\d+|a few|a couple of|an?|one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|fifteen|eighteen|twenty|thirty|sixty|several|half an?)';
				return (bool) preg_match( '/\b(?:takes?|took|taking|lasts?|within|in(?:\s+(?:about|under|less than|just))?)\s+(?:about\s+|around\s+|roughly\s+|under\s+|less than\s+|up to\s+|only\s+|just\s+)?' . $n . '(?:\s*(?:to|-|–|or)\s*' . $n . ')?\s+(?:seconds?|minutes?|hours?|days?|weeks?|months?|years?)\b|\b(?:instantly|immediately|same day|overnight)\b/u', $t );
			case 'often':
				return (bool) preg_match( '/\b(every|daily|weekly|monthly|hourly|yearly|once a|twice a|times a|each (day|week|month))\b/', $t );
			case 'steps':
				return $items >= 2 || preg_match_all( '/(?:^|[.!?]\s+)(?:first|then|next|finally|now)?,?\s*(?:open|go|click|log|install|add|create|choose|select|enter|copy|paste|upload|download|set|turn|connect|run|save|check|use|type|press|sign|scan|update|activate|follow)\b/', $t ) >= 2;
			case 'why':
			case 'benefits':
				return (bool) preg_match( '/\b(because|so that|so your|so you|so a|so they|since|which means|this means|means|otherwise|without (it|them|one)|protects?|prevents?|keeps?|helps?|stops?|saves?|reasons?|lose|loses|losing|lost|risks?|costs? you|hurts?|drops?|falls?|gives? up|leaves?|ranks?|ranking|when|if)\b/', $t );
			case 'define':
				return (bool) preg_match( '/\b(is|are|means|refers to|stands for)\b/', $t );
			case 'compare':
				return (bool) preg_match( '/\b(than|whereas|while|but|instead|unlike|cheaper|faster|slower|better|bigger|smaller|difference|both|either)\b/', $t );
			case 'choose':
				return $items >= 2 || (bool) preg_match( '/\b(look for|choose|check|compare|make sure|ask|avoid|pick|best|should)\b/', $t );
			case 'need':
				return $items >= 2 || (bool) preg_match( '/\b(you need|you\'ll need|before you|first|make sure|have ready|requires?)\b/', $t );
			case 'list':
				return $items >= 2 || preg_match_all( '/[.!?;,]\s/', $t ) >= 2;
			default:
				return true;
		}
	}

	// ─── Rewriting ──────────────────────────────────────────────────────────

	/**
	 * Plain English: wordy phrases swapped for plain words, and (optionally)
	 * filler words taken out. Nothing else about the sentence changes.
	 *
	 * @param string $text   Text.
	 * @param bool   $filler Take out filler words too.
	 * @return string
	 */
	public static function plain_english( string $text, bool $filler = true ): string {
		static $plain = null;
		if ( null === $plain ) {
			$plain = self::PLAIN;
			uksort(
				$plain,
				static function ( $a, $b ) {
					return strlen( $b ) <=> strlen( $a ); // Longest first: "in addition to" before "in addition".
				}
			);
		}
		$before = $text;
		foreach ( $plain as $from => $to ) {
			$text = (string) preg_replace_callback(
				'/(?<![\p{L}])' . preg_quote( $from, '/' ) . '(?![\p{L}])/iu',
				static function ( $m ) use ( $to ) {
					return self::match_case( $m[0], $to );
				},
				$text
			);
		}
		if ( $filler ) {
			$text = (string) preg_replace( '/(?<![\p{L}])(?:' . implode( '|', self::FILLER ) . ')\s+(?=[\p{L}])/iu', '', $text );
		}
		if ( $text === $before ) {
			return $before;
		}
		// "a" or "an" before a word that was swapped in.
		$text = (string) preg_replace_callback(
			'/(?<![\p{L}])(a|an)\s+([a-z][a-z\-]*)/u',
			static function ( $m ) {
				return rtrim( self::article( $m[2] ) ) . ' ' . $m[2];
			},
			$text
		);
		return self::tidy( $text );
	}

	/**
	 * A replacement written with the case of what it replaces.
	 *
	 * @param string $was Original.
	 * @param string $now Replacement.
	 * @return string
	 */
	public static function match_case( string $was, string $now ): string {
		if ( '' === $now ) {
			return '';
		}
		if ( strtoupper( $was ) === $was && strlen( $was ) > 1 ) {
			return strtoupper( $now );
		}
		if ( preg_match( '/^\p{Lu}/u', $was ) ) {
			return self::upper_first( $now );
		}
		return $now;
	}

	/**
	 * Spaces and punctuation tidied after a rewrite; a sentence that lost its
	 * first word gets its capital back.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function tidy( string $text ): string {
		$text = (string) preg_replace( '/\s+/u', ' ', $text );
		$text = (string) preg_replace( '/\s+([,.;:!?])/u', '$1', $text );
		$text = (string) preg_replace( '/([,;:])(?=[\p{L}])/u', '$1 ', $text );
		$text = (string) preg_replace( '/,\s*,/u', ',', $text );
		$text = (string) preg_replace( '/^[,;:\s]+/u', '', $text );
		$text = (string) preg_replace_callback(
			'/(^|[.!?]\s+)(\p{Ll})/u',
			static function ( $m ) {
				return $m[1] . self::upper_first( $m[2] );
			},
			$text
		);
		return trim( $text );
	}

	/**
	 * British ('uk') or American ('us') spelling for what DadsFam AI writes.
	 *
	 * The setting wins; then the site's language when it is a British-
	 * spelling English (South Africa, the UK, Australia, New Zealand,
	 * Ireland); then how the site's own pages spell ("colour" or "color"),
	 * learned and kept for a week; then the site's country domain.
	 *
	 * @return string uk | us
	 */
	public static function spelling(): string {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$set = (string) get_option( 'dfseo_ai_spelling', 'auto' );
		if ( in_array( $set, array( 'uk', 'us' ), true ) ) {
			$memo = $set;
			return $memo;
		}
		$locale = (string) get_locale();
		if ( in_array( $locale, array( 'en_GB', 'en_ZA', 'en_AU', 'en_NZ', 'en_IE' ), true ) ) {
			$memo = 'uk';
			return $memo;
		}
		$learned = get_transient( 'dfseo_ai_spelling_learned' );
		if ( ! is_array( $learned ) ) {
			$learned = self::learn_spelling();
			set_transient( 'dfseo_ai_spelling_learned', $learned, WEEK_IN_SECONDS );
		}
		if ( $learned['uk'] >= 3 && $learned['uk'] >= 2 * $learned['us'] ) {
			$memo = 'uk';
			return $memo;
		}
		if ( $learned['us'] >= 3 && $learned['us'] >= 2 * $learned['uk'] ) {
			$memo = 'us';
			return $memo;
		}
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( preg_match( '/\.(za|uk|au|nz|ie|na|bw|zw|ke|ng|in)$/', $host ) ) {
			$memo = 'uk';
			return $memo;
		}
		$memo = 'us';
		return $memo;
	}

	/**
	 * Count British and American spellings in the site's newest pages.
	 *
	 * @return array{uk:int,us:int}
	 */
	private static function learn_spelling(): array {
		global $wpdb;
		$out  = array(
			'uk' => 0,
			'us' => 0,
		);
		$rows = $wpdb->get_col( "SELECT post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page','product') ORDER BY post_modified_gmt DESC LIMIT 60" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one small read, cached for a week.
		$text = strtolower( wp_strip_all_tags( implode( ' ', (array) $rows ) ) );
		foreach ( self::US_UK as $us => $uk ) {
			$out['us'] += preg_match_all( '/\b' . preg_quote( $us, '/' ) . '\b/', $text );
			$out['uk'] += preg_match_all( '/\b' . preg_quote( $uk, '/' ) . '\b/', $text );
		}
		foreach ( self::IZE_STEMS as $stem ) {
			$out['us'] += preg_match_all( '/\b' . $stem . 'iz(?:e|es|ed|ing|ation)\b/', $text );
			$out['uk'] += preg_match_all( '/\b' . $stem . 'is(?:e|es|ed|ing|ation)\b/', $text );
		}
		return $out;
	}

	/**
	 * Text written in the site's spelling.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function respell( string $text ): string {
		$uk  = 'uk' === self::spelling();
		$map = $uk ? self::US_UK : array_flip( self::US_UK );
		foreach ( $map as $from => $to ) {
			$text = (string) preg_replace_callback(
				'/\b' . preg_quote( $from, '/' ) . '\b/i',
				static function ( $m ) use ( $to ) {
					return self::match_case( $m[0], $to );
				},
				$text
			);
		}
		$from_z = $uk ? 'iz' : 'is';
		$to_z   = $uk ? 'is' : 'iz';
		foreach ( self::IZE_STEMS as $stem ) {
			$text = (string) preg_replace_callback(
				'/\b(' . $stem . ')' . $from_z . '(e|es|ed|ing|ation|ations|er|ers)\b/i',
				static function ( $m ) use ( $to_z ) {
					$z = ctype_upper( substr( $m[1], -1 ) ) ? strtoupper( $to_z ) : $to_z;
					return $m[1] . $z . $m[2];
				},
				$text
			);
		}
		return $text;
	}

	/**
	 * A long sentence split in two where it can be done cleanly: at ", which"
	 * (the second part starts "This …") or at a semicolon.
	 *
	 * @param string $sentence Sentence.
	 * @param int    $max      Words before a sentence counts as long.
	 * @return string
	 */
	public static function split_long( string $sentence, int $max = 25 ): string {
		if ( str_word_count( $sentence ) <= $max ) {
			return $sentence;
		}
		if ( preg_match( '/^(.{40,}?),\s+which\s+(.{20,})$/u', $sentence, $m ) ) {
			// "…thirty copies, which are stored…" is "These are stored", never
			// "This are" (2.17.1).
			$next = strtolower( (string) strtok( $m[2], ' ' ) );
			$many = in_array( $next, array( 'are', 'were', 'have', 'do', "don't", "aren't", "weren't", "haven't" ), true ) || 'base' === self::verb_form( $next )[1];
			return rtrim( $m[1], ' ,' ) . ( $many ? '. These ' : '. This ' ) . $m[2];
		}
		if ( preg_match( '/^(.{40,}?);\s+(.{20,})$/u', $sentence, $m ) ) {
			return rtrim( $m[1] ) . '. ' . self::upper_first( $m[2] );
		}
		return $sentence;
	}

	/**
	 * Does a sentence have a verb (or is it a fragment, "A once-off licence
	 * with free updates for life.")? A rough test, for choosing what a
	 * description starts with.
	 *
	 * @param string $sentence Sentence.
	 * @return bool
	 */
	public static function has_verb( string $sentence ): bool {
		static $verbs = null;
		if ( null === $verbs ) {
			$verbs = array_flip( array( 'is', 'are', 'was', 'were', 'be', 'been', 'has', 'have', 'had', 'do', 'does', 'did', 'can', 'could', 'will', 'would', 'should', 'may', 'might', 'must', 'get', 'gets', 'make', 'makes', 'keep', 'keeps', 'give', 'gives', 'take', 'takes', 'send', 'sends', 'run', 'runs', 'use', 'uses', 'need', 'needs', 'help', 'helps', 'let', 'lets', 'add', 'adds', 'set', 'sets', 'put', 'puts', 'stop', 'stops', 'start', 'starts', 'show', 'shows', 'protect', 'protects', 'save', 'saves', 'offer', 'offers', 'include', 'includes', 'back', 'backs', 'build', 'builds', 'design', 'designs', 'host', 'hosts', 'sell', 'sells', 'buy', 'pay', 'pays', 'learn', 'find', 'finds', 'see', 'go', 'goes', 'come', 'comes', 'look', 'looks', 'know', 'want', 'try', 'call', 'ask', 'answer', 'work', 'works', 'move', 'moves', 'check', 'choose', 'install', 'create', 'creates', 'lose', 'loses', 'means', 'mean', 'say', 'says', 'tell', 'tells', 'stay', 'stays', 'load', 'loads', 'cost', 'costs' ) );
		}
		foreach ( self::words( $sentence ) as $w ) {
			if ( isset( $verbs[ $w ] ) || isset( self::SIMPLE_PAST[ $w ] ) || ( strlen( $w ) > 4 && preg_match( '/(?:ed|ing)$/', $w ) ) || preg_match( "/'(?:s|re|ve|ll|d)$/", $w ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Irregular past forms that are only ever a verb doing something ("came",
	 * "went", "said"), not a describing word ("lost", "built", "made") (2.17.4):
	 * "WordPress 7.1.2 came out on 22 September." is a sentence.
	 */
	const SIMPLE_PAST = array(
		'went'       => 1,
		'came'       => 1,
		'became'     => 1,
		'began'      => 1,
		'took'       => 1,
		'gave'       => 1,
		'wrote'      => 1,
		'drove'      => 1,
		'knew'       => 1,
		'grew'       => 1,
		'threw'      => 1,
		'fell'       => 1,
		'flew'       => 1,
		'rode'       => 1,
		'ate'        => 1,
		'wore'       => 1,
		'froze'      => 1,
		'shook'      => 1,
		'chose'      => 1,
		'forgot'     => 1,
		'ran'        => 1,
		'said'       => 1,
		'told'       => 1,
		'stood'      => 1,
		'spent'      => 1,
		'heard'      => 1,
		'meant'      => 1,
		'brought'    => 1,
		'bought'     => 1,
		'caught'     => 1,
		'taught'     => 1,
		'slept'      => 1,
		'dealt'      => 1,
		'won'        => 1,
		'understood' => 1,
		'got'        => 1,
	);

	/**
	 * Could a sentence stop here, before a comma or a dash, and still say
	 * something whole (2.17.1)? Not on a small word ("… and the"), not
	 * without a verb, and not between two describing words: "to fix a
	 * critical, unauthenticated flaw" cannot stop at "critical".
	 *
	 * @param string $clause The words before the comma or dash.
	 * @param string $next   The words after it.
	 * @return bool
	 */
	public static function clause_ends( string $clause, string $next = '' ): bool {
		$w = self::words( $clause );
		if ( ! $w ) {
			return false;
		}
		$last = (string) end( $w );
		// A name doing something ("DadsFam Anti-Spam blocks spam…",
		// "WordPress hands your mail…") has its verb, even one the short
		// list does not know.
		$named = (bool) preg_match( '/^(?:\p{Lu}[\p{L}\p{N}\-.]*\s+){1,4}(\p{Ll}+s)\s/u', trim( $clause ), $nv ) && 's' === self::verb_form( $nv[1] )[1];
		if ( self::is_closed( $last ) || ( ! $named && ! self::has_verb( $clause ) ) ) {
			return false;
		}
		// A clause that hangs on another one ("When there's a new plugin",
		// "Since we are a small business", "For anyone using Opus 5.5") never
		// stands on its own.
		if ( preg_match( '/^(?:when|whenever|if|since|because|as|although|though|while|whilst|unless|until|till|after|before|once|whereas|whether|for|even|so\s+that|in\s+case|provided|now\s+that|given\s+that|rather\s+than|by|with|without|which|who|where)\b/i', trim( $clause ) ) ) {
			return false;
		}
		$n = self::words( $next );
		return ! ( $n && self::describes( $last ) && self::describes( (string) $n[0], true ) );
	}

	/**
	 * Does a word describe a thing, the way "critical", "fast" and
	 * "reliable" do? By the word list and the usual endings; an "-ed" or
	 * "-ing" form counts only after a comma, where it stands before a noun
	 * ("a long, winding road") (2.17.1).
	 *
	 * @param string $w     Word.
	 * @param bool   $after The word right after a comma.
	 * @return bool
	 */
	public static function describes( string $w, bool $after = false ): bool {
		$w = strtolower( $w );
		if ( isset( self::lexicon( 'ADJ' )[ $w ] ) ) {
			return true;
		}
		if ( strlen( $w ) < 5 || self::is_closed( $w ) ) {
			return false;
		}
		if ( preg_match( '/(?:al|ic|ive|ous|ful|less|able|ible|ary|ant|ent|ish)$/', $w ) ) {
			return true;
		}
		return $after && (bool) preg_match( '/^[a-z]+(?:ed|ing)$/', $w );
	}

	/**
	 * Is a sentence in the passive voice ("was written by", "are sent")?
	 *
	 * @param string $sentence Sentence.
	 * @return bool
	 */
	public static function passive( string $sentence ): bool {
		return (bool) preg_match( '/\b(?:is|are|was|were|be|been|being)\s+(?:\w+ly\s+)?(?:\w+ed|built|done|made|known|given|taken|written|sent|shown|seen|found|kept|held|paid|sold|told|brought|bought|caught|chosen|driven|eaten|fallen|forgotten|frozen|gotten|hidden|left|lost|meant|run|spent|stolen|thrown|understood|won|worn)\b/i', $sentence );
	}

	// ─── Measuring ──────────────────────────────────────────────────────────

	/**
	 * How wide a title is in Google's desktop results, in pixels (Arial 20 px).
	 *
	 * @param string $text Title.
	 * @return int
	 */
	public static function px( string $text ): int {
		$em    = 0.0;
		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		foreach ( (array) $chars as $c ) {
			if ( isset( self::ARIAL[ $c ] ) ) {
				$em += self::ARIAL[ $c ];
			} elseif ( in_array( $c, array( "\u{2013}", "\u{00B7}" ), true ) ) {
				$em += 0.556;
			} elseif ( in_array( $c, array( "\u{2014}", "\u{2026}" ), true ) ) {
				$em += 1.0;
			} elseif ( in_array( $c, array( "\u{2018}", "\u{2019}" ), true ) ) {
				$em += 0.222;
			} elseif ( in_array( $c, array( "\u{201C}", "\u{201D}" ), true ) ) {
				$em += 0.333;
			} elseif ( preg_match( '/[\x{3000}-\x{9FFF}\x{AC00}-\x{D7AF}]/u', $c ) ) {
				$em += 1.0;
			} else {
				$base = remove_accents( $c );
				$em  += isset( self::ARIAL[ $base ] ) ? self::ARIAL[ $base ] : 0.556;
			}
		}
		return (int) round( $em * self::TITLE_FONT );
	}

	/**
	 * Hard facts in a text: prices, percentages, durations, counts and
	 * guarantees ("R499", "30 days", "24/7", "2-year warranty").
	 *
	 * @param string $text Text.
	 * @param int    $max  How many.
	 * @return string[]
	 */
	public static function facts( string $text, int $max = 6 ): array {
		$text = self::normal( $text );
		$out  = array();
		$res  = array(
			'/(?<![\p{L}\p{N}])(?:R|ZAR|US\$|\$|€|£)\s?(?:\d{1,3}(?:[,\s]\d{3})+|\d+)(?:\.\d{2})?(?:\s?(?:per|\/)\s?(?:month|year|mo|yr|day|hour))?(?![\p{L}\p{N}])/u',
			'/\b\d+(?:\.\d+)?\s?%/u',
			'/\b\d+(?:\s?-\s?|\s)(?:year|month|day|hour|minute|week)s?\s+(?:warranty|guarantee|trial|support|delivery|turnaround)\b/iu',
			'/\b(?:free|same-day|next-day|overnight)\s+(?:delivery|shipping|installation|setup|returns?)\b/iu',
			'/\b24\/7\b/u',
			'/\b(?:over|more than|\d+\+)\s?\d*[\d,]*\s+(?:years|customers|clients|sites|users|reviews|products)\b/iu',
			'/\b\d+\s?(?:GB|TB|MB|Mbps|Gbps|mAh|W|kW|kWh|V)\b/u',
		);
		foreach ( $res as $re ) {
			if ( preg_match_all( $re, $text, $m ) ) {
				foreach ( $m[0] as $f ) {
					$f = trim( (string) preg_replace( '/\s+/u', ' ', $f ), ' ,.' );
					if ( '' !== $f && ! in_array( $f, $out, true ) ) {
						$out[] = $f;
					}
				}
			}
			if ( count( $out ) >= $max ) {
				break;
			}
		}
		return array_slice( $out, 0, $max );
	}

	/**
	 * Cut text at a word boundary, without a dangling small word or comma.
	 *
	 * @param string $text Text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	public static function clip( string $text, int $max ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		if ( self::len( $text ) <= $max ) {
			return $text;
		}
		$cut = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max + 1, 'UTF-8' ) : substr( $text, 0, $max + 1 );
		$cut = (string) preg_replace( '/\s+\S*$/u', '', (string) $cut );
		do {
			$before = $cut;
			$cut    = rtrim( $cut, " ,;:-\u{2013}\u{2014}(" );
			$cut    = (string) preg_replace( '/\s+(?:and|or|of|the|a|an|to|in|for|with|on|at|by|from|your|our|its|&)$/iu', '', $cut );
		} while ( $cut !== $before );
		return $cut;
	}
}
