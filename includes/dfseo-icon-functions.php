<?php
/**
 * Icon helpers for views (2.11.0). Kept apart from DFSEO_Icons so the class
 * file holds only the class.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print one icon.
 *
 * @param string $name  Icon name.
 * @param string $extra_class Extra class.
 */
function dfseo_icon( $name, $extra_class = '' ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG built only from the plugin's own icon set.
	echo DFSEO_Icons::svg( $name, $extra_class );
}

/**
 * One icon as a string.
 *
 * @param string $name  Icon name.
 * @param string $extra_class Extra class.
 * @return string
 */
function dfseo_get_icon( $name, $extra_class = '' ) {
	return DFSEO_Icons::svg( $name, $extra_class );
}
