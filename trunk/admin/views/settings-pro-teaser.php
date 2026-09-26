<?php
/**
 * Settings tab teaser — shown for Pro-only tabs when the DadsFam SEO Pro
 * add-on is not installed. $feature is set by the tab definition in
 * admin/views/settings.php.
 *
 * @package DadsFam_SEO
 */
if ( ! defined( 'ABSPATH' ) ) exit;
DFSEO_Core::premium_overlay( $feature ?: __( 'This feature', 'dadsfam-seo' ) );
