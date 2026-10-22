<?php
/**
 * SEO Brain: the weekly email (2.15.0).
 *
 * Off until you switch it on. Every Monday morning it sends one short email:
 * what the Brain changed that week, whether earlier changes earned more
 * clicks, what is waiting for you, pages close to page one and pages losing
 * traffic, with one button to the Brain. It is sent by your own site with
 * wp_mail(), to the address you choose; nothing goes anywhere else.
 *
 * @package DadsFam_SEO
 * @since   2.15.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The weekly SEO Brain email.
 */
final class DFSEO_Brain_Report {

	/** Settings: on, to, sent (time), avg (score at the last send). */
	const OPT = 'dfseo_brain_report';

	/** The weekly event. */
	const CRON = 'dfseo_brain_report';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( self::CRON, array( __CLASS__, 'run' ) );
	}

	/**
	 * Settings, with defaults.
	 *
	 * @return array{on:bool,to:string,sent:int,avg:float}
	 */
	public static function settings(): array {
		$s         = get_option( self::OPT, array() );
		$s         = is_array( $s ) ? $s : array();
		$s         = array_merge(
			array(
				'on'   => false,
				'to'   => '',
				'sent' => 0,
				'avg'  => -1.0,
			),
			$s
		);
		$s['on']   = (bool) $s['on'];
		$s['to']   = (string) $s['to'];
		$s['sent'] = (int) $s['sent'];
		$s['avg']  = (float) $s['avg'];
		return $s;
	}

	/**
	 * Change settings: on (bool), to (an email address, '' for the site's).
	 *
	 * @param array $changes Changes.
	 * @return array Settings now.
	 */
	public static function update( array $changes ): array {
		$s = self::settings();
		if ( array_key_exists( 'on', $changes ) ) {
			$s['on'] = (bool) $changes['on'];
		}
		if ( array_key_exists( 'to', $changes ) ) {
			$to      = sanitize_email( (string) $changes['to'] );
			$s['to'] = is_email( $to ) ? $to : '';
		}
		update_option( self::OPT, $s, false );
		self::schedule();
		return $s;
	}

	/**
	 * Who gets it: the address chosen, or the site's admin address.
	 *
	 * @return string
	 */
	public static function recipient(): string {
		$to = self::settings()['to'];
		return '' !== $to ? $to : (string) get_option( 'admin_email', '' );
	}

	/**
	 * Keep the weekly event in step with the setting: Mondays at 7 in the
	 * morning, site time.
	 *
	 * @return void
	 */
	public static function schedule(): void {
		$next = wp_next_scheduled( self::CRON );
		if ( self::settings()['on'] ) {
			if ( ! $next ) {
				$when = new DateTimeImmutable( 'next monday 07:00', wp_timezone() );
				wp_schedule_event( $when->getTimestamp(), 'weekly', self::CRON );
			}
		} elseif ( $next ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/**
	 * The weekly event: send, once a week at most.
	 *
	 * @return void
	 */
	public static function run(): void {
		$s = self::settings();
		if ( ! $s['on'] ) {
			wp_clear_scheduled_hook( self::CRON );
			return;
		}
		if ( time() - $s['sent'] < 6 * DAY_IN_SECONDS ) {
			return;
		}
		if ( self::send( self::recipient() ) ) {
			$s         = self::settings();
			$s['sent'] = time();
			$s['avg']  = self::average_score();
			update_option( self::OPT, $s, false );
		}
	}

	/**
	 * Send the report now.
	 *
	 * @param string $to   Address.
	 * @param bool   $test A test from the settings: says so at the top.
	 * @return bool Whether WordPress accepted it for sending.
	 */
	public static function send( string $to, bool $test = false ): bool {
		if ( ! is_email( $to ) ) {
			return false;
		}
		$data = self::build();
		return (bool) wp_mail( $to, self::subject( $data ), self::html( $data, $test ), array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/**
	 * The week in numbers.
	 *
	 * @param int $days Days covered.
	 * @return array
	 */
	public static function build( int $days = 7 ): array {
		$since  = time() - $days * DAY_IN_SECONDS;
		$labels = DFSEO_Brain::type_labels();
		$made   = array();
		$auto   = 0;
		$recent = array();
		foreach ( array_reverse( DFSEO_Brain::journal() ) as $e ) {
			if ( (int) $e['time'] < $since ) {
				break;
			}
			if ( ! empty( $e['undone'] ) ) {
				continue;
			}
			$type          = (string) $e['type'];
			$made[ $type ] = ( $made[ $type ] ?? 0 ) + 1;
			if ( 'autopilot' === (string) $e['by'] ) {
				++$auto;
			}
			if ( count( $recent ) < 5 ) {
				$recent[] = array(
					'type'  => $labels[ $type ] ?? $type,
					'label' => (string) $e['label'],
					'after' => DFSEO_Brain_Text::clip( wp_strip_all_tags( (string) ( $e['show_after'] ?? $e['after'] ) ), 90 ),
				);
			}
		}
		$judged = array();
		$counts = array(
			'helped' => 0,
			'hurt'   => 0,
		);
		$gain   = 0;
		if ( class_exists( 'DFSEO_Brain_Results' ) ) {
			$res = DFSEO_Brain_Results::summary( 40 );
			foreach ( (array) ( $res['recent'] ?? array() ) as $r ) {
				if ( (int) $r['checked'] < $since || ! in_array( $r['verdict'], array( 'helped', 'hurt', 'neutral' ), true ) ) {
					continue;
				}
				if ( isset( $counts[ $r['verdict'] ] ) ) {
					++$counts[ $r['verdict'] ];
				}
				if ( 'helped' === $r['verdict'] ) {
					$gain += max( 0, (int) $r['after_n'] - (int) $r['before_n'] );
				}
				if ( count( $judged ) < 3 ) {
					$judged[] = $r;
				}
			}
		}
		$queue = DFSEO_Brain::queue();
		$wait  = array();
		foreach ( array_slice( $queue, 0, 3 ) as $p ) {
			$wait[] = array(
				'type'  => $labels[ (string) $p['type'] ] ?? (string) $p['type'],
				'label' => (string) $p['label'],
			);
		}
		$alerts = array();
		// A run that died part-way (2.18.0) comes first. Not the "scheduled
		// tasks are late" note: a weekly email that arrives was sent by them.
		$health = array();
		if ( class_exists( 'DFSEO_Brain_Health' ) ) {
			// Only while it is news: three good runs since, and it is not
			// repeated week after week while a page sits out.
			foreach ( DFSEO_Brain_Health::alerts( true ) as $a ) {
				if ( 'cron_late' !== (string) ( $a['id'] ?? '' ) ) {
					$health[] = $a;
				}
			}
		}
		foreach ( array_merge( $health, (array) ( DFSEO_Brain::state()['alerts'] ?? array() ) ) as $a ) {
			if ( in_array( (string) ( $a['level'] ?? '' ), array( 'critical', 'warning' ), true ) && count( $alerts ) < 4 ) {
				$alerts[] = array(
					'level' => (string) $a['level'],
					'title' => (string) $a['title'],
				);
			}
		}
		$opps  = array();
		$decay = array();
		$ai    = 0;
		if ( class_exists( 'DFSEO_Brain_Demand' ) ) {
			$opps  = DFSEO_Brain_Demand::opportunities( 3 );
			$decay = DFSEO_Brain_Demand::decay( 3 );
			$act   = DFSEO_Brain_Demand::ai_activity();
			$ai    = (int) ( $act['sent'] ?? 0 );
		}
		// What the Brain took back of its own earlier work (2.18.0).
		$taken = array();
		if ( class_exists( 'DFSEO_Brain_Review' ) ) {
			foreach ( (array) DFSEO_Brain_Review::summary()['recent'] as $r ) {
				if ( (int) $r['time'] >= $since ) {
					$taken[] = array(
						'type'  => $labels[ (string) $r['type'] ] ?? (string) $r['type'],
						'label' => (string) $r['label'],
						'value' => (string) $r['value'],
						'why'   => (string) $r['why'],
					);
				}
			}
		}
		$avg   = self::average_score();
		$prev  = self::settings()['avg'];
		$works = array();
		$gaps  = array();
		if ( class_exists( 'DFSEO_AI_Learn' ) ) {
			// What DadsFam AI learned works on this site (2.17.0).
			foreach ( DFSEO_AI_Learn::what_works( 3 ) as $w ) {
				$works[] = (string) $w['text'];
			}
			foreach ( DFSEO_AI_Engine::gaps( 2 )['missing'] as $g ) {
				$gaps[] = (string) $g['name'];
			}
		}
		return array(
			'site'    => html_entity_decode( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'url'     => home_url( '/' ),
			'brain'   => admin_url( 'admin.php?page=dfseo-brain' ),
			'days'    => $days,
			'made'    => $made,
			'total'   => (int) array_sum( $made ),
			'auto'    => $auto,
			'recent'  => $recent,
			'judged'  => $judged,
			'counts'  => $counts,
			'gain'    => $gain,
			'waiting' => count( $queue ),
			'wait'    => $wait,
			'alerts'  => $alerts,
			'taken'   => $taken,
			'taken_n' => class_exists( 'DFSEO_Brain_Review' ) ? DFSEO_Brain_Review::taken_since( $since ) : count( $taken ),
			'opps'    => $opps,
			'decay'   => $decay,
			'ai'      => $ai,
			'works'   => $works,
			'gaps'    => $gaps,
			'score'   => $avg,
			'delta'   => $prev >= 0 && $avg >= 0 ? (int) round( $avg - $prev ) : null,
			'mode'    => (string) DFSEO_Brain::settings()['mode'],
		);
	}

	/**
	 * The average SEO score of the pages Google may list.
	 *
	 * @return float -1 when nothing is scored yet.
	 */
	public static function average_score(): float {
		global $wpdb;
		$types = class_exists( 'DFSEO_Content' ) ? DFSEO_Content::scorable_post_types() : array( 'post', 'page' );
		if ( ! $types ) {
			return -1.0;
		}
		$in = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one aggregate once a week; $in is only %s placeholders.
		$avg = $wpdb->get_var( $wpdb->prepare( "SELECT AVG(s.meta_value + 0) FROM {$wpdb->postmeta} s INNER JOIN {$wpdb->posts} p ON p.ID = s.post_id LEFT JOIN {$wpdb->postmeta} n ON n.post_id = p.ID AND n.meta_key = '_dfseo_noindex' WHERE s.meta_key = '_dfseo_score' AND p.post_status = 'publish' AND p.post_type IN ($in) AND ( n.meta_value IS NULL OR n.meta_value <> '1' )", $types ) );
		return null === $avg ? -1.0 : round( (float) $avg, 1 );
	}

	/**
	 * The subject line.
	 *
	 * @param array $d The week.
	 * @return string
	 */
	public static function subject( array $d ): string {
		$bits = array();
		if ( $d['total'] > 0 ) {
			/* translators: %d: number of changes. */
			$bits[] = sprintf( _n( '%d change', '%d changes', (int) $d['total'], 'dadsfam-seo' ), (int) $d['total'] );
		}
		if ( $d['waiting'] > 0 ) {
			/* translators: %d: number of fixes waiting. */
			$bits[] = sprintf( _n( '%d fix waiting', '%d fixes waiting', (int) $d['waiting'], 'dadsfam-seo' ), (int) $d['waiting'] );
		}
		if ( $d['score'] >= 0 ) {
			/* translators: %s: average SEO score. */
			$bits[] = sprintf( __( 'score %s', 'dadsfam-seo' ), number_format_i18n( (float) $d['score'], 0 ) );
		}
		/* translators: 1: site name, 2: the week in a few words. */
		return sprintf( __( 'SEO Brain weekly for %1$s: %2$s', 'dadsfam-seo' ), $d['site'], $bits ? implode( ', ', $bits ) : __( 'all quiet', 'dadsfam-seo' ) );
	}

	/**
	 * The email, as HTML that reads well in every mail app (tables and
	 * inline styles only).
	 *
	 * @param array $d    The week.
	 * @param bool  $test Whether this is a test.
	 * @return string
	 */
	public static function html( array $d, bool $test = false ): string {
		$h   = static function ( $s ): string {
			return esc_html( (string) $s );
		};
		$row = static function ( string $inner ): string {
			return '<tr><td style="padding:0 28px 22px;">' . $inner . '</td></tr>';
		};
		$h2  = static function ( string $title ) use ( $h ): string {
			return '<p style="margin:0 0 10px;font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#6d63ff;">' . $h( $title ) . '</p>';
		};
		$li  = static function ( string $html ): string {
			return '<tr><td style="padding:7px 0;border-bottom:1px solid #eef1f8;font-size:14px;line-height:1.5;color:#1d2440;">' . $html . '</td></tr>';
		};
		$ul  = static function ( array $items ) use ( $li ): string {
			return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">' . implode( '', array_map( $li, $items ) ) . '</table>';
		};

		if ( $d['total'] > 0 ) {
			/* translators: %d: number of changes. */
			$head = sprintf( _n( 'This week I made %d change to your site.', 'This week I made %d changes to your site.', (int) $d['total'], 'dadsfam-seo' ), (int) $d['total'] );
		} elseif ( $d['waiting'] > 0 ) {
			$head = __( 'This week I made no changes: the fixes I found are waiting for you.', 'dadsfam-seo' );
		} else {
			$head = __( 'All quiet this week: nothing needed fixing.', 'dadsfam-seo' );
		}
		$sub = 'autopilot' === $d['mode']
			? __( 'Autopilot is on: I apply the fixes I am sure of and leave the rest for you.', 'dadsfam-seo' )
			: __( 'I suggest fixes and you decide. Switch Autopilot on and I apply the ones I am sure of.', 'dadsfam-seo' );

		$tiles     = array(
			array( number_format_i18n( (int) $d['total'] ), __( 'changes made', 'dadsfam-seo' ) ),
			array( number_format_i18n( (int) $d['waiting'] ), __( 'fixes waiting', 'dadsfam-seo' ) ),
			array( $d['score'] >= 0 ? number_format_i18n( (float) $d['score'], 0 ) . ( null !== $d['delta'] && 0 !== $d['delta'] ? ' <span style="font-size:13px;color:' . ( $d['delta'] > 0 ? '#0f9f7a' : '#d1304f' ) . ';">' . ( $d['delta'] > 0 ? '+' : '' ) . (int) $d['delta'] . '</span>' : '' ) : '–', __( 'average SEO score', 'dadsfam-seo' ) ),
		);
		$tile_html = '';
		foreach ( $tiles as $t ) {
			$tile_html .= '<td width="33%" style="padding:0 5px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:14px 10px;border-radius:14px;background:#f4f5ff;text-align:center;"><div style="font-size:26px;font-weight:800;color:#1d2440;line-height:1.1;">' . wp_kses( $t[0], array( 'span' => array( 'style' => array() ) ) ) . '</div><div style="margin-top:4px;font-size:12px;color:#5b6483;">' . $h( $t[1] ) . '</div></td></tr></table></td>';
		}

		$body = '';
		if ( $test ) {
			$body .= $row( '<p style="margin:0;padding:10px 14px;border-radius:10px;background:#fff7e0;color:#7a5600;font-size:13px;">' . $h( __( 'This is a test of your weekly SEO Brain email. The real one comes every Monday morning.', 'dadsfam-seo' ) ) . '</p>' );
		}
		$body .= $row( '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>' . $tile_html . '</tr></table>' );

		if ( $d['alerts'] ) {
			$items = array();
			foreach ( $d['alerts'] as $a ) {
				$items[] = '<span style="display:inline-block;width:8px;height:8px;margin-right:8px;border-radius:50%;background:' . ( 'critical' === $a['level'] ? '#d1304f' : '#f2a33a' ) . ';"></span>' . $h( $a['title'] );
			}
			$body .= $row( $h2( __( 'Needs your attention', 'dadsfam-seo' ) ) . $ul( $items ) );
		}
		if ( $d['recent'] ) {
			$items = array();
			foreach ( $d['recent'] as $r ) {
				$items[] = '<strong>' . $h( $r['type'] ) . '</strong> · ' . $h( $r['label'] ) . '<br><span style="color:#5b6483;">' . $h( $r['after'] ) . '</span>';
			}
			if ( $d['total'] > count( $d['recent'] ) ) {
				/* translators: %d: how many more there are. */
				$items[] = '<span style="color:#5b6483;">' . $h( sprintf( _n( 'and %d more', 'and %d more', (int) $d['total'] - count( $d['recent'] ), 'dadsfam-seo' ), (int) $d['total'] - count( $d['recent'] ) ) ) . '</span>';
			}
			$body .= $row( $h2( __( 'What I changed', 'dadsfam-seo' ) ) . $ul( $items ) );
		}
		if ( ! empty( $d['taken'] ) ) {
			$items = array();
			foreach ( array_slice( (array) $d['taken'], 0, 3 ) as $t ) {
				$items[] = '<strong>' . $h( $t['type'] ) . '</strong> · ' . $h( $t['label'] ) . '<br><span style="color:#5b6483;">&ldquo;' . $h( $t['value'] ) . '&rdquo; ' . $h( $t['why'] ) . '</span>';
			}
			$more = max( count( (array) $d['taken'] ), (int) ( $d['taken_n'] ?? 0 ) ) - min( 3, count( (array) $d['taken'] ) );
			if ( $more > 0 ) {
				/* translators: %d: how many more there are. */
				$items[] = '<span style="color:#5b6483;">' . $h( sprintf( _n( 'and %d more', 'and %d more', $more, 'dadsfam-seo' ), $more ) ) . '</span>';
			}
			$body .= $row( $h2( __( 'I checked my own earlier work', 'dadsfam-seo' ) ) . '<p style="margin:0 0 8px;font-size:14px;line-height:1.5;color:#1d2440;">' . $h( __( 'I read everything I wrote by myself again with my checks of today, and took back what they would not write now:', 'dadsfam-seo' ) ) . '</p>' . $ul( $items ) );
		}
		if ( $d['judged'] ) {
			$items = array();
			$verd  = array(
				'helped'  => array( __( 'Worked', 'dadsfam-seo' ), '#0f9f7a' ),
				'hurt'    => array( __( 'Cost clicks', 'dadsfam-seo' ), '#d1304f' ),
				'neutral' => array( __( 'No clear change', 'dadsfam-seo' ), '#5b6483' ),
			);
			foreach ( $d['judged'] as $r ) {
				$v       = $verd[ $r['verdict'] ] ?? $verd['neutral'];
				$items[] = '<strong style="color:' . $v[1] . ';">' . $h( $v[0] ) . '</strong> · ' . $h( $r['title'] ) . ' <span style="color:#5b6483;">(' . $h( number_format_i18n( (int) $r['before_n'] ) . ' → ' . number_format_i18n( (int) $r['after_n'] ) ) . ')</span>';
			}
			$body .= $row( $h2( __( 'Did my earlier changes work?', 'dadsfam-seo' ) ) . $ul( $items ) );
		}
		if ( $d['wait'] ) {
			$items = array();
			foreach ( $d['wait'] as $w ) {
				$items[] = '<strong>' . $h( $w['type'] ) . '</strong> · ' . $h( $w['label'] );
			}
			if ( $d['waiting'] > count( $d['wait'] ) ) {
				/* translators: %d: how many more there are. */
				$items[] = '<span style="color:#5b6483;">' . $h( sprintf( _n( 'and %d more', 'and %d more', (int) $d['waiting'] - count( $d['wait'] ), 'dadsfam-seo' ), (int) $d['waiting'] - count( $d['wait'] ) ) ) . '</span>';
			}
			$body .= $row( $h2( __( 'Waiting for you', 'dadsfam-seo' ) ) . $ul( $items ) );
		}
		if ( $d['opps'] ) {
			$items = array();
			foreach ( $d['opps'] as $o ) {
				/* translators: 1: search, 2: page, 3: position, 4: extra clicks a month. */
				$items[] = $h( sprintf( __( '"%1$s" — %2$s is at position %3$s; about %4$s more clicks a month in the top three.', 'dadsfam-seo' ), $o['query'], $o['title'], number_format_i18n( (float) $o['position'], 1 ), number_format_i18n( (int) $o['gain'] ) ) );
			}
			$body .= $row( $h2( __( 'Close to page one in Google', 'dadsfam-seo' ) ) . $ul( $items ) );
		}
		if ( $d['decay'] ) {
			$items = array();
			foreach ( $d['decay'] as $x ) {
				/* translators: 1: page, 2: before, 3: now, 4: change in percent. */
				$items[] = $h( sprintf( __( '%1$s: %2$s → %3$s (%4$s%%)', 'dadsfam-seo' ), $x['title'], number_format_i18n( (int) $x['before'] ), number_format_i18n( (int) $x['after'] ), number_format_i18n( (int) $x['change'] ) ) ) . '<br><span style="color:#5b6483;">' . $h( $x['why'] ) . '</span>';
			}
			$body .= $row( $h2( __( 'Pages losing search traffic', 'dadsfam-seo' ) ) . $ul( $items ) );
		}
		if ( ! empty( $d['works'] ) ) {
			$items = array();
			foreach ( (array) $d['works'] as $w ) {
				$items[] = $h( $w );
			}
			$body .= $row( $h2( __( 'What works on your site', 'dadsfam-seo' ) ) . $ul( $items ) );
		}
		if ( ! empty( $d['gaps'] ) ) {
			// Inside a sentence: "web hosting", but "DNS records" and "Cape Town".
			$gaps  = array_map( array( 'DFSEO_AI_Lang', 'lower_first' ), array_map( 'strval', (array) $d['gaps'] ) );
			$body .= $row(
				$h2( __( 'Worth a page of its own', 'dadsfam-seo' ) ) . '<p style="margin:0;font-size:14px;line-height:1.5;color:#1d2440;">' . $h(
					sprintf(
						/* translators: %s: one subject, or several separated by commas. */
						_n( 'Several of your pages have headings about %s, but no page is about it. A page of its own could rank for it.', 'Subjects that are headings on several of your pages but have no page of their own: %s. Each could rank as a page of its own.', count( $gaps ), 'dadsfam-seo' ),
						implode( ', ', $gaps )
					)
				) . '</p>'
			);
		}
		if ( $d['ai'] > 0 ) {
			/* translators: %s: number of visits. */
			$body .= $row( $h2( __( 'Answer engines', 'dadsfam-seo' ) ) . '<p style="margin:0;font-size:14px;color:#1d2440;">' . $h( sprintf( __( '%s visits from ChatGPT, Perplexity, Claude and other AI assistants in the last four weeks.', 'dadsfam-seo' ), number_format_i18n( (int) $d['ai'] ) ) ) . '</p>' );
		}
		$body .= $row( '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px auto 0;"><tr><td style="border-radius:12px;background:#6d63ff;background-image:linear-gradient(120deg,#2f6bff 0%,#6d63ff 50%,#b25cff 100%);"><a href="' . esc_url( $d['brain'] ) . '" style="display:inline-block;padding:13px 26px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">' . $h( __( 'Open the SEO Brain', 'dadsfam-seo' ) ) . '</a></td></tr></table>' );

		$out  = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $h( self::subject( $d ) ) . '</title></head>';
		$out .= '<body style="margin:0;padding:0;background:#eef1f8;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;">';
		$out .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f8;"><tr><td align="center" style="padding:24px 12px;">';
		$out .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:18px;overflow:hidden;">';
		$out .= '<tr><td style="padding:26px 28px 24px;background:#6d63ff;background-image:linear-gradient(120deg,#2f6bff 0%,#6d63ff 50%,#b25cff 100%);color:#ffffff;">';
		$out .= '<p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;opacity:.85;">' . $h( __( 'SEO Brain · weekly', 'dadsfam-seo' ) ) . ' · ' . $h( $d['site'] ) . '</p>';
		$out .= '<p style="margin:0;font-size:22px;font-weight:800;line-height:1.3;">' . $h( $head ) . '</p>';
		$out .= '<p style="margin:8px 0 0;font-size:14px;line-height:1.5;opacity:.92;">' . $h( $sub ) . '</p>';
		$out .= '</td></tr><tr><td style="height:22px;line-height:22px;">&nbsp;</td></tr>';
		$out .= $body;
		$out .= '<tr><td style="padding:18px 28px 24px;border-top:1px solid #eef1f8;font-size:12px;line-height:1.6;color:#7a83a3;">';
		/* translators: %s: site address. */
		$out .= $h( sprintf( __( 'Sent by DadsFam SEO on %s because the weekly email is switched on. Switch it off on the SEO Brain screen.', 'dadsfam-seo' ), wp_parse_url( $d['url'], PHP_URL_HOST ) ) );
		$out .= '</td></tr></table></td></tr></table></body></html>';
		return $out;
	}
}
