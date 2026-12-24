<?php
/**
 * Arranque del tema.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

require_once get_theme_file_path( 'inc/setup.php' );
require_once get_theme_file_path( 'inc/assets.php' );
require_once get_theme_file_path( 'inc/color.php' );
require_once get_theme_file_path( 'inc/sucursal.php' );
require_once get_theme_file_path( 'inc/customizer.php' );

if ( class_exists( 'WooCommerce' ) ) {
	require_once get_theme_file_path( 'inc/woocommerce.php' );
}
