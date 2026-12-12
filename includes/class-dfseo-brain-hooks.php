<?php
/**
 * The SEO Brain's hooks, without the SEO Brain (2.19.0).
 *
 * The Brain and the DadsFam AI it uses are the biggest part of the plugin's
 * code. Until 2.18.1 they were loaded on every request just so their hooks
 * could be added, and a cron run on a server with 128 MB to spare could run
 * out of memory before doing anything at all.
 *
 * This class adds exactly the same hooks the Brain used to add for itself.
 * Each one loads the Brain only when it actually fires.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DFSEO_Brain_Hooks {

	/** Same as DFSEO_Brain::CRON. Kept here so reading it loads nothing. */
	const CRON = 'dfseo_brain_cycle';

	/** Same as DFSEO_Brain::OPT_SETTINGS. */
	const OPT_SETTINGS = 'dfseo_brain_settings';

	/** Same as DFSEO_Brain::OPT_FEEDBACK. */
	const OPT_FEEDBACK = 'dfseo_brain_feedback';

	/** Same as DFSEO_Brain_Report::CRON. */
	const REPORT_CRON = 'dfseo_brain_report';

	/** Same as DFSEO_Brain_Health::OPT. */
	const HEALTH_OPT = 'dfseo_brain_health';

	/**
	 * Memory, in megabytes, a Brain run needs free before it starts: its own
	 * code and the least it works with. The Brain keeps each heavy step
	 * within the memory that is left by itself (2.18.0); what it can't do
	 * this time it does in a later run.
	 */
	const CYCLE_MB = 8;

	/**
	 * Add the hooks. Called once, from DFSEO_Core.
	 */
	public static function init(): void {
		add_action( self::CRON, array( __CLASS__, 'cycle' ) );
		add_action( 'init', array( __CLASS__, 'ensure_schedule' ) );
		add_action( 'save_post', array( __CLASS__, 'mark_dirty' ), 30, 2 );
		add_action( 'wp_ajax_dfseo_brain', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_abilities_api_init', array( 'DFSEO_Brain', 'register_abilities' ) );
		add_action( self::REPORT_CRON, array( 'DFSEO_Brain_Report', 'run' ) );
		add_action( 'admin_init', array( 'DFSEO_Brain_Health', 'maybe_fallback' ), 99 );
		add_action( 'wp_ajax_dfseo_brain_fallback', array( 'DFSEO_Brain_Health', 'fallback_run' ) );
		foreach ( array( 'add_option_', 'update_option_', 'delete_option_' ) as $hook ) {
			add_action( $hook . self::HEALTH_OPT, array( __CLASS__, 'forget_health' ) );
		}
		// What was learned is read again whenever it changes (2.18.0).
		foreach ( array( 'add_option_', 'update_option_', 'delete_option_' ) as $hook ) {
			add_action( $hook . self::OPT_FEEDBACK, array( __CLASS__, 'forget_style' ) );
		}
	}

	/**
	 * The background run. Checks there is memory for it first: when there
	 * isn't, the run is skipped and booked again instead of stopping the
	 * whole cron request with a fatal error.
	 *
	 * @param mixed $why Why it is running ('soon', 'continue', or empty).
	 */
	public static function cycle( $why = '' ): void {
		$args = ( is_string( $why ) && '' !== $why ) ? array( $why ) : array();
		if ( ! DFSEO_Memory::enough( 'SEO Brain', self::CYCLE_MB, self::CRON, $args ) ) {
			return;
		}
		DFSEO_Brain::instance()->cycle( $why );
	}

	/**
	 * Keep the hourly run booked while learning is on. This runs on every
	 * request, so it answers from the stored settings and loads the Brain
	 * only when the run really has to be booked.
	 */
	public static function ensure_schedule(): void {
		$saved    = get_option( self::OPT_SETTINGS, array() );
		$saved    = is_array( $saved ) ? $saved : array();
		$learning = array_key_exists( 'learning', $saved ) ? $saved['learning'] : true;
		if ( ! $learning || wp_next_scheduled( self::CRON ) ) {
			return;
		}
		DFSEO_Brain::instance()->ensure_schedule();
	}

	/**
	 * A page was saved.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function mark_dirty( $post_id, $post ): void {
		DFSEO_Brain::instance()->mark_dirty( $post_id, $post );
	}

	/**
	 * The Brain screen's requests.
	 */
	public static function ajax(): void {
		DFSEO_Brain::instance()->ajax();
	}

	/**
	 * The Brain's notes changed. Only a loaded Brain holds a copy to drop.
	 */
	public static function forget_health(): void {
		if ( class_exists( 'DFSEO_Brain_Health', false ) ) {
			DFSEO_Brain_Health::forget();
		}
	}

	/**
	 * What was learned changed. Only a loaded Brain holds a copy to drop.
	 */
	public static function forget_style(): void {
		if ( class_exists( 'DFSEO_Brain', false ) ) {
			DFSEO_Brain::forget_style();
		}
	}
}
