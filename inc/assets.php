<?php
/**
 * Estilos y scripts, solo donde hacen falta.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'zautoz_enqueue_styles' );
add_action( 'wp_enqueue_scripts', 'zautoz_enqueue_search' );

/**
 * Carga los estilos según la página.
 */
function zautoz_enqueue_styles(): void {
	zautoz_enqueue_style( 'base' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	if ( is_product() || is_cart() || is_checkout() || is_account_page() ) {
		zautoz_enqueue_style( 'tienda', array( 'zautoz-base' ) );
	}

	// La ficha y el carrito también muestran tarjetas de productos recomendados.
	if ( zautoz_is_catalog() || is_product() || is_cart() ) {
		zautoz_enqueue_style( 'catalogo', array( 'zautoz-base' ) );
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

/**
 * Carga las sugerencias del buscador, sin bloquear la página.
 */
function zautoz_enqueue_search(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	$file = 'assets/js/buscador.js';

	wp_enqueue_script(
		'zautoz-buscador',
		get_theme_file_uri( $file ),
		array(),
		(string) filemtime( get_theme_file_path( $file ) ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	$data = array(
		'url'    => rest_url( 'zautoz/v1/buscar' ),
		// Con sesión iniciada, los precios deben ser los de ese cliente.
		'nonce'  => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'textos' => array(
			'sugerencias' => __( 'Productos sugeridos', 'zautoz' ),
			'codigo'      => __( 'Cód.', 'zautoz' ),
			'agotado'     => __( 'agotado', 'zautoz' ),
			/* translators: %d: cantidad de resultados. */
			'todos'       => __( 'Ver los %d resultados', 'zautoz' ),
			/* translators: %d: cantidad de resultados. */
			'cantidad'    => __( 'Resultados: %d', 'zautoz' ),
			'nada'        => __( 'Sin resultados', 'zautoz' ),
		),
	);
	wp_add_inline_script( 'zautoz-buscador', 'window.zautozBuscador = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}
