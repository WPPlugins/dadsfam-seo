<?php
/**
 * Robots.txt manager.
 *
 * WordPress builds robots.txt as a single "User-agent: *" group and passes
 * it through the robots_txt filter, where other plugins add their lines to
 * that same group (WooCommerce adds its shop rules there). DadsFam SEO
 * merges its own lines into that group instead of writing a second one, so
 * a crawler that only reads the first "User-agent: *" group still sees every
 * rule, and the Sitemap line appears once.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the robots.txt WordPress serves.
 */
class DFSEO_Robots {

	/**
	 * DadsFam SEO's own lines for the catch-all group: keep internal search
	 * results out of the index. Custom rules replace these, as they always
	 * have, so a site that customised robots.txt to drop them keeps that.
	 *
	 * @var string[]
	 */
	const DEFAULT_RULES = array(
		'Disallow: /?s=',
		'Disallow: /search/',
	);

	/**
	 * Hook the filter. Priority 20 runs after WordPress and after plugins on
	 * the default priority, such as WooCommerce, have written their lines.
	 */
	public function __construct() {
		add_filter( 'robots_txt', array( $this, 'filter_robots_txt' ), 20, 2 );
	}

	/**
	 * Merge DadsFam SEO's rules into the robots.txt WordPress is building.
	 *
	 * Before 2.11.2 this put a complete group of its own in front of
	 * $output, so every site served two "User-agent: *" groups, and crawlers
	 * that stop at the first one never saw WooCommerce's rules.
	 *
	 * @param string $output Robots.txt built so far by WordPress and other plugins.
	 * @param bool   $public Whether the site is visible to search engines.
	 * @return string
	 */
	public function filter_robots_txt( $output, $public ) {
		if ( ! $public ) {
			return "User-agent: *\nDisallow: /\n";
		}

		$custom = trim( (string) get_option( 'dfseo_robots_txt_custom', '' ) );
		$ours   = '' === $custom ? self::DEFAULT_RULES : array();

		return self::compose(
			is_string( $output ) ? $output : '',
			$custom,
			$ours,
			'Sitemap: ' . home_url( '/sitemap.xml' )
		);
	}

	/**
	 * Merge robots.txt text into one catch-all group.
	 *
	 * Every "User-agent: *" group in $output and in $custom becomes one
	 * group, followed by $ours; no rule is repeated. Groups for named
	 * crawlers are kept as they are. Rules written before any User-agent
	 * line apply to every crawler, so they join the catch-all group. Each
	 * Sitemap line appears once. $sitemap is added unless $custom has a
	 * Sitemap line of its own, which then takes its place.
	 *
	 * @param string   $output  Robots.txt from WordPress and other plugins.
	 * @param string   $custom  The site's custom rules, or ''.
	 * @param string[] $ours    Extra lines for the catch-all group.
	 * @param string   $sitemap This site's Sitemap line.
	 * @return string
	 */
	public static function compose( $output, $custom, array $ours, $sitemap ) {
		$sources = array( self::parse( $output ), self::parse( $custom ) );

		$lead   = array();
		$star   = array();
		$keys   = array();
		$others = array();

		foreach ( $sources as $source ) {
			self::add_rules( $star, $keys, $source['loose'] );

			foreach ( $source['groups'] as $group ) {
				$named   = array();
				$is_star = false;
				foreach ( $group['agents'] as $agent ) {
					if ( '*' === $agent['token'] ) {
						$is_star = true;
					} else {
						$named[] = $agent;
					}
				}

				if ( ! $is_star ) {
					$others[] = $group;
					continue;
				}

				$lead = array_merge( $lead, $group['lead'] );
				self::add_rules( $star, $keys, $group['body'] );

				// The group also named other crawlers. They keep a group of
				// their own with the same rules, so what they are told does
				// not change.
				if ( $named ) {
					$others[] = array(
						'lead'   => array(),
						'agents' => $named,
						'body'   => $group['body'],
					);
				}
			}
		}

		self::add_rules( $star, $keys, $ours );

		$sitemaps = array_merge( $sources[0]['sitemaps'], $sources[1]['sitemaps'] );
		if ( ! $sources[1]['sitemaps'] ) {
			$sitemaps[] = $sitemap;
		}

		$lines = array();
		$tail  = array_merge( $sources[0]['tail'], $sources[1]['tail'] );
		if ( $star ) {
			$lines = array_merge( $lead, array( 'User-agent: *' ), $star );
		} else {
			$tail = array_merge( $lead, $tail );
		}

		foreach ( $others as $group ) {
			$block = $group['lead'];
			foreach ( $group['agents'] as $agent ) {
				$block[] = $agent['line'];
			}
			self::append_block( $lines, array_merge( $block, $group['body'] ) );
		}

		self::append_block( $lines, $tail );
		self::append_block( $lines, self::unique_sitemaps( $sitemaps ) );

		return $lines ? implode( "\n", $lines ) . "\n" : '';
	}

	/**
	 * The rules every crawler is given through "User-agent: *".
	 *
	 * A crawler that has a group of its own reads only that group and skips
	 * "User-agent: *" entirely, so an AI group that lets a bot in has to
	 * repeat these or the bot ignores them. A rule for the whole site ("/")
	 * and an empty Disallow are left out: they would cancel the group's own
	 * Allow or Disallow for everything.
	 *
	 * @param string $text Robots.txt text.
	 * @return string[]
	 */
	public static function shared_rules( $text ) {
		$parsed = self::parse( is_string( $text ) ? $text : '' );
		$lines  = $parsed['loose'];
		foreach ( $parsed['groups'] as $group ) {
			foreach ( $group['agents'] as $agent ) {
				if ( '*' === $agent['token'] ) {
					$lines = array_merge( $lines, $group['body'] );
					break;
				}
			}
		}

		$rules = array();
		$keys  = array();
		foreach ( $lines as $line ) {
			if ( self::is_comment( $line ) ) {
				continue;
			}
			$field = self::field( $line );
			if ( $field && in_array( $field[0], array( 'allow', 'disallow' ), true ) && in_array( $field[1], array( '', '/' ), true ) ) {
				continue;
			}
			self::add_rules( $rules, $keys, array( $line ) );
		}
		return $rules;
	}

	/**
	 * Split robots.txt text into groups, Sitemap lines and comments.
	 *
	 * Follows RFC 9309: consecutive User-agent lines open one group, the rules
	 * after them belong to it until the next User-agent line, blank lines
	 * carry no meaning, and Sitemap lines belong to no group. Comments stay
	 * next to the lines they were written beside.
	 *
	 * @param string $text Robots.txt text.
	 * @return array Keys: groups (each with lead, agents and body), loose
	 *               (rules before any User-agent line), sitemaps and tail
	 *               (comments after the last line).
	 */
	public static function parse( $text ) {
		$result  = array(
			'groups'   => array(),
			'loose'    => array(),
			'sitemaps' => array(),
			'tail'     => array(),
		);
		$pending = array();
		$current = -1;
		$agents  = false;

		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $raw ) {
			$line = trim( $raw );
			if ( '' === $line ) {
				continue;
			}
			if ( self::is_comment( $line ) ) {
				$pending[] = $line;
				continue;
			}

			$field = self::field( $line );
			$key   = $field ? $field[0] : '';

			if ( 'useragent' === $key ) {
				if ( $current < 0 || ! $agents ) {
					$result['groups'][] = array(
						'lead'   => $pending,
						'agents' => array(),
						'body'   => array(),
					);
					$current            = count( $result['groups'] ) - 1;
				} else {
					$result['groups'][ $current ]['lead'] = array_merge( $result['groups'][ $current ]['lead'], $pending );
				}
				$pending = array();
				$agents  = true;

				$result['groups'][ $current ]['agents'][] = array(
					'line'  => $line,
					'token' => strtolower( $field[1] ),
				);
				continue;
			}

			if ( 'sitemap' === $key ) {
				$result['sitemaps'][] = $line;
				continue;
			}

			$lines   = array_merge( $pending, array( $line ) );
			$pending = array();
			$agents  = false;
			if ( $current < 0 ) {
				$result['loose'] = array_merge( $result['loose'], $lines );
			} else {
				$result['groups'][ $current ]['body'] = array_merge( $result['groups'][ $current ]['body'], $lines );
			}
		}

		$result['tail'] = $pending;
		return $result;
	}

	/**
	 * Append rules that are not already in the list. Comments are kept as
	 * written; a rule is matched on its field name, case-insensitively, and
	 * its value, which robots.txt treats as case-sensitive.
	 *
	 * @param string[] $collected Lines collected so far.
	 * @param bool[]     $keys      Keys of the rules already in $collected.
	 * @param string[] $lines     Lines to add.
	 * @return void
	 */
	private static function add_rules( array &$collected, array &$keys, array $lines ) {
		foreach ( $lines as $line ) {
			if ( self::is_comment( $line ) ) {
				$collected[] = $line;
				continue;
			}
			$field = self::field( $line );
			$key   = $field ? $field[0] . ':' . $field[1] : $line;
			if ( isset( $keys[ $key ] ) ) {
				continue;
			}
			$keys[ $key ] = true;
			$collected[]  = $line;
		}
	}

	/**
	 * Sitemap lines with repeats removed, in their original order.
	 *
	 * @param string[] $lines Sitemap lines.
	 * @return string[]
	 */
	private static function unique_sitemaps( array $lines ) {
		$unique = array();
		foreach ( $lines as $line ) {
			$field = self::field( $line );
			$key   = strtolower( $field ? $field[1] : $line );
			if ( ! isset( $unique[ $key ] ) ) {
				$unique[ $key ] = $line;
			}
		}
		return array_values( $unique );
	}

	/**
	 * Add a block of lines after a blank line.
	 *
	 * @param string[] $lines Output so far.
	 * @param string[] $block Lines to append.
	 * @return void
	 */
	private static function append_block( array &$lines, array $block ) {
		if ( ! $block ) {
			return;
		}
		if ( $lines ) {
			$lines[] = '';
		}
		foreach ( $block as $line ) {
			$lines[] = $line;
		}
	}

	/**
	 * Whether a trimmed line is a comment.
	 *
	 * @param string $line Trimmed line.
	 * @return bool
	 */
	private static function is_comment( $line ) {
		return '#' === substr( $line, 0, 1 );
	}

	/**
	 * Split "Field: value" into a normalised field name and its value.
	 *
	 * The name is lower-cased with spaces, hyphens and underscores removed,
	 * so "User-agent", "user-agent" and "User agent" all read "useragent". A
	 * trailing "# comment" is not part of the value.
	 *
	 * @param string $line Trimmed line.
	 * @return array|null The name and the value, or null when the line has no colon.
	 */
	private static function field( $line ) {
		$colon = strpos( $line, ':' );
		if ( false === $colon ) {
			return null;
		}
		$name  = strtolower( str_replace( array( ' ', '-', '_' ), '', substr( $line, 0, $colon ) ) );
		$value = trim( substr( $line, $colon + 1 ) );
		$hash  = strpos( $value, '#' );
		if ( false !== $hash ) {
			$value = rtrim( substr( $value, 0, $hash ) );
		}
		return array( $name, $value );
	}
}
