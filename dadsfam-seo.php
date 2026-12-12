<?php
/**
 * Plugin Name:       DadsFam SEO
 * Plugin URI:        https://plugins.dadsfam.co.za/
 * Description:       Enterprise-grade SEO + GEO plugin for WordPress. On-page analysis, XML sitemaps, structured data, OpenGraph, breadcrumbs, robots.txt, llms.txt, AI-crawler controls and IndexNow instant indexing. Extend with the DadsFam SEO Pro add-on for AI tools, redirects, analytics and more.
 * Version:           2.19.0
 * Author:            DadsFam
 * Author URI:        https://www.dadsfam.co.za
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dadsfam-seo
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 *
 * @package DadsFam_SEO
 * @copyright Copyright (c) 2024 DadsFam. All rights reserved.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─── Constants ──────────────────────────────────────────────────────────────
define( 'DFSEO_VERSION',      '2.19.0' );
define( 'DFSEO_FILE',         __FILE__ );
define( 'DFSEO_PATH',         plugin_dir_path( __FILE__ ) );
define( 'DFSEO_URL',          plugin_dir_url( __FILE__ ) );
define( 'DFSEO_BASENAME',     plugin_basename( __FILE__ ) );
define( 'DFSEO_SLUG',         'dadsfam-seo' );
define( 'DFSEO_PREFIX',       'dfseo_' );
define( 'DFSEO_STORE_URL',    'https://plugins.dadsfam.co.za/' );
define( 'DFSEO_BUY_URL',      'https://www.dadsfam.co.za/product/dadsfam-wordpress-pro-license-keys/' );
define( 'DFSEO_MIN_PHP',      '7.4' );
define( 'DFSEO_MIN_WP',       '5.8' );

// ─── PHP/WP Version Gate ────────────────────────────────────────────────────
if ( version_compare( PHP_VERSION, DFSEO_MIN_PHP, '<' ) ) {
	add_action( 'admin_notices', static function() {
		echo '<div class="notice notice-error"><p>' .
			sprintf(
				/* translators: 1: required PHP version 2: current PHP version */
				esc_html__( 'DadsFam SEO requires PHP %1$s or higher. Your server is running PHP %2$s.', 'dadsfam-seo' ),
				esc_html( DFSEO_MIN_PHP ),
				esc_html( PHP_VERSION )
			) .
		'</p></div>';
	} );
	return;
}

// ─── Compatibility Shims ────────────────────────────────────────────────────
// Defines any mb_* functions the plugin needs when the mbstring extension is
// missing (common on shared hosts). Loaded before everything else so no code
// path can hit an undefined multibyte function. No-op where mbstring exists.
require_once DFSEO_PATH . 'includes/dfseo-mbstring-compat.php';

// 2.11.0: the icon set. Loaded early, not left to the autoloader, because its
// dfseo_icon() helper is called straight from views and from DadsFam SEO PRO.
require_once DFSEO_PATH . 'includes/class-dfseo-icons.php';
require_once DFSEO_PATH . 'includes/dfseo-icon-functions.php';

// ─── Autoloader ─────────────────────────────────────────────────────────────
spl_autoload_register( static function( string $class ): void {
	$prefix = 'DFSEO_';
	if ( strpos( $class, $prefix ) !== 0 ) {
		return;
	}
	$suffix    = substr( $class, strlen( $prefix ) );
	$filename  = 'class-dfseo-' . strtolower( str_replace( '_', '-', $suffix ) ) . '.php';
	$locations = [
		DFSEO_PATH . 'includes/' . $filename,
		DFSEO_PATH . 'admin/'    . $filename,
		// 2.19.0: DadsFam AI loads only when something uses it.
		DFSEO_PATH . 'includes/ai/' . $filename,
	];
	foreach ( $locations as $file ) {
		if ( file_exists( $file ) ) {
			require_once $file;
			return;
		}
	}
} );

// ─── Lifecycle Hooks ────────────────────────────────────────────────────────
register_activation_hook(   DFSEO_FILE, [ 'DFSEO_Core', 'activate' ] );
register_deactivation_hook( DFSEO_FILE, [ 'DFSEO_Core', 'deactivate' ] );

// ─── Boot ───────────────────────────────────────────────────────────────────
// Translations load themselves. WordPress has loaded plugin textdomains just
// in time since 4.6, and calling load_plugin_textdomain() here would only add
// an early-loading path that trips the "called incorrectly" notice on modern
// WordPress without changing which strings get translated.
add_action( 'plugins_loaded', static function(): void {
	DFSEO_Core::instance();
}, 8 );

// 2.18.0: a page a page cache kept from while DadsFam SEO Pro 1.13 was on
// still sends its one-line visit count to the front door. Pro answers it
// first when it is there to count it; when it is not (switched off, or an
// older Pro), it is answered with nothing at once, not with the home page.
add_action(
	'plugins_loaded',
	static function (): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only answers with nothing; nothing is read or stored.
		if ( isset( $_GET['dfseo_v'] ) && ! isset( $_GET['rest_route'] ) && isset( $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'] ) && 'POST' === strtoupper( sanitize_key( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) ) ) && ! is_admin()
			&& trailingslashit( (string) wp_parse_url( esc_url_raw( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) ) === trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) ) {
			status_header( 204 );
			exit;
		}
	},
	20
);
