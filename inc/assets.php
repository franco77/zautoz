<?php
/**
 * Hojas de estilo, solo donde hacen falta.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'zautoz_enqueue_styles' );

/**
 * Carga los estilos según la página.
 */
function zautoz_enqueue_styles(): void {
	zautoz_enqueue_style( 'base' );

	if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		zautoz_enqueue_style( 'tienda', array( 'zautoz-base' ) );
	}
}

/**
 * Encola una hoja de assets/css. La versión cambia sola al modificar el archivo.
 *
 * @param string   $name Nombre del archivo sin extensión.
 * @param string[] $deps Hojas de las que depende.
 */
function zautoz_enqueue_style( string $name, array $deps = array() ): void {
	$file = "assets/css/{$name}.css";

	wp_enqueue_style( "zautoz-{$name}", get_theme_file_uri( $file ), $deps, (string) filemtime( get_theme_file_path( $file ) ) );
	wp_style_add_data( "zautoz-{$name}", 'path', get_theme_file_path( $file ) );
}
