<?php
/**
 * Memory check for heavy background jobs (2.19.0).
 *
 * PHP stops a request with a fatal error the moment it runs out of memory,
 * and nothing can catch that. So before a heavy job starts, ask for the
 * memory WordPress allows its own heavy work, see what is left, and skip the
 * job when it would not fit. A skipped job is booked again and leaves one
 * plain line in the PHP error log. It never stops the rest of the cron run.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DFSEO_Memory {

	/** Minutes before a skipped job tries again. */
	const RETRY_MINUTES = 15;

	/**
	 * Is there memory for a job?
	 *
	 * @param string $job   The job, for people ("SEO Brain").
	 * @param int    $need  Megabytes the job may need on top of what is in use.
	 * @param string $hook  Cron hook to book again when the job is skipped.
	 * @param array  $args  That hook's arguments.
	 * @return bool True when the job can run.
	 */
	public static function enough( string $job, int $need, string $hook = '', array $args = array() ): bool {
		wp_raise_memory_limit( 'dfseo_cron' );

		$limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		if ( $limit <= 0 ) {
			return true; // No limit.
		}

		/**
		 * Filter the memory, in megabytes, a heavy background job may need.
		 *
		 * @since 2.19.0
		 *
		 * @param int    $need Megabytes.
		 * @param string $job  The job.
		 */
		$need = (int) apply_filters( 'dfseo_job_memory_need', $need, $job );
		$free = $limit - memory_get_usage();
		if ( $free >= $need * MB_IN_BYTES ) {
			return true;
		}

		$when = '';
		if ( '' !== $hook ) {
			$retry = time() + self::RETRY_MINUTES * MINUTE_IN_SECONDS;
			$next  = (int) wp_next_scheduled( $hook, $args );
			if ( ( ! $next || $next > $retry ) && true === wp_schedule_single_event( $retry, $hook, $args ) ) {
				$next = $retry;
			}
			$when = $next > 0 ? ' It will try again in ' . max( 1, (int) ceil( ( $next - time() ) / MINUTE_IN_SECONDS ) ) . ' minutes.' : '';
		}

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- One plain line when a background job is skipped, so the site owner can see why.
		error_log(
			sprintf(
				'DadsFam SEO: skipped the %1$s job because only %2$d MB of memory was free and it needs about %3$d MB.%4$s',
				$job,
				(int) floor( max( 0, $free ) / MB_IN_BYTES ),
				$need,
				$when
			)
		);
		return false;
	}
}
