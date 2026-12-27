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
require_once get_theme_file_path( 'inc/iconos.php' );
require_once get_theme_file_path( 'inc/oscuro.php' );
require_once get_theme_file_path( 'inc/navegacion.php' );
require_once get_theme_file_path( 'inc/contacto.php' );

if ( class_exists( 'WooCommerce' ) ) {
	require_once get_theme_file_path( 'inc/woocommerce.php' );
	require_once get_theme_file_path( 'inc/busqueda.php' );
	require_once get_theme_file_path( 'inc/titulos.php' );
	require_once get_theme_file_path( 'inc/tarjeta.php' );
	require_once get_theme_file_path( 'inc/ficha.php' );
	require_once get_theme_file_path( 'inc/ficha-compra.php' );
	require_once get_theme_file_path( 'inc/valoraciones.php' );
	require_once get_theme_file_path( 'inc/filtros.php' );
	require_once get_theme_file_path( 'inc/catalogo.php' );
	require_once get_theme_file_path( 'inc/bloques.php' );
	require_once get_theme_file_path( 'inc/promos.php' );
	require_once get_theme_file_path( 'inc/slider.php' );
	require_once get_theme_file_path( 'inc/pago.php' );
	require_once get_theme_file_path( 'inc/carrito.php' );
	require_once get_theme_file_path( 'inc/cuenta.php' );
	require_once get_theme_file_path( 'inc/compatibilidad.php' );
}
