<?php
/**
 * Integración con WooCommerce.
 *
 * El tema no sobrescribe plantillas de WooCommerce: se integra con sus hooks.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'zautoz_woocommerce_setup' );

/**
 * Declara la compatibilidad.
 *
 * Los tamaños coinciden con los de ZZTheme. Cambiarlos hace que WooCommerce
 * regenere todas las imágenes de productos.
 */
function zautoz_woocommerce_setup(): void {
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 400,
			'single_image_width'    => 800,
		)
	);
}

// El tema no tiene barra lateral, y su contenedor sustituye al de WooCommerce.
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
add_action( 'woocommerce_before_main_content', 'zautoz_woocommerce_wrapper_start', 10 );
add_action( 'woocommerce_after_main_content', 'zautoz_woocommerce_wrapper_end', 10 );

/**
 * Abre el contenido principal.
 */
function zautoz_woocommerce_wrapper_start(): void {
	if ( zautoz_is_catalog() ) {
		echo '<main id="contenido">';
		zautoz_catalog_header();
		echo '<div class="marco contenido">';
		return;
	}

	echo '<main id="contenido" class="marco contenido">';
}

/**
 * Cierra el contenido principal.
 */
function zautoz_woocommerce_wrapper_end(): void {
	echo zautoz_is_catalog() ? '</div></main>' : '</main>';
}
