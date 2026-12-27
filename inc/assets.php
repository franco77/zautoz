<?php
/**
 * Estilos y scripts, solo donde hacen falta.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'zautoz_enqueue_styles' );
add_filter( 'wp_preload_resources', 'zautoz_preload_font' );
add_action( 'wp_enqueue_scripts', 'zautoz_enqueue_search' );
add_action( 'wp_enqueue_scripts', 'zautoz_enqueue_shop' );
add_action( 'wp_enqueue_scripts', 'zautoz_leave_pos_alone', 1000 );

/**
 * Carga los estilos según la página.
 */
function zautoz_enqueue_styles(): void {
	zautoz_enqueue_style( 'base' );
	if ( is_page_template( 'page-contacto.php' ) ) {
		zautoz_enqueue_style( 'contacto', array( 'zautoz-base' ) );
	}
	if ( is_page_template( 'page-cabecera.php' ) ) {
		zautoz_enqueue_style( 'informativa', array( 'zautoz-base' ) );
	}

	if ( is_404() ) {
		zautoz_enqueue_style( 'perdida', array( 'zautoz-base' ) );
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Las tarjetas, la vista rápida y el panel de deseos pueden salir en cualquier página menos en el pago.
	if ( ! is_checkout() ) {
		zautoz_enqueue_style( 'catalogo', array( 'zautoz-base' ) );
	}

	$page = is_checkout() ? 'pago' : ( is_cart() ? 'carrito' : ( is_account_page() ? 'cuenta' : '' ) );
	if ( '' !== $page ) {
		zautoz_enqueue_style( 'tienda', array( 'zautoz-base' ) );
		zautoz_enqueue_style( $page, array( 'zautoz-tienda' ) );
	}

	if ( is_front_page() && ! is_home() ) {
		zautoz_enqueue_style( 'portada', array( 'zautoz-catalogo' ) );
	}

	// Usa las categorías con foto de la portada.
	if ( is_404() ) {
		zautoz_enqueue_style( 'portada', array( 'zautoz-catalogo' ) );
	}

	if ( is_product() ) {
		zautoz_enqueue_style( 'ficha', array( 'zautoz-catalogo' ) );
	}
}

/**
 * Quita el tema de la caja de YITH POS: es una aplicación con su propio diseño.
 */
function zautoz_leave_pos_alone(): void {
	if ( ! is_page_template( 'yith-pos-page.php' ) ) {
		return;
	}

	wp_dequeue_style( 'global-styles' );
	foreach ( wp_styles()->queue as $handle ) {
		if ( str_starts_with( $handle, 'zautoz' ) ) {
			wp_dequeue_style( $handle );
		}
	}
	foreach ( wp_scripts()->queue as $handle ) {
		if ( str_starts_with( $handle, 'zautoz' ) ) {
			wp_dequeue_script( $handle );
		}
	}
}

/**
 * Pide la letra desde el principio, sin esperar a los estilos.
 *
 * @param array<int, array<string, string>> $resources Archivos que se piden antes.
 */
function zautoz_preload_font( $resources ) {
	$resources[] = array(
		'href'        => get_theme_file_uri( 'assets/fonts/archivo.woff2' ),
		'as'          => 'font',
		'type'        => 'font/woff2',
		'crossorigin' => 'anonymous',
	);

	return $resources;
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

/**
 * Carga la vista rápida, los avisos y el panel de deseos.
 */
function zautoz_enqueue_shop(): void {
	if ( ! class_exists( 'WooCommerce' ) || is_checkout() ) {
		return;
	}

	$file = 'assets/js/tienda.js';

	wp_enqueue_script(
		'zautoz-tienda',
		get_theme_file_uri( $file ),
		array( 'jquery' ),
		(string) filemtime( get_theme_file_path( $file ) ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	$data = array(
		'vista'    => WC_AJAX::get_endpoint( 'zautoz_vista' ),
		'agregar'  => WC_AJAX::get_endpoint( 'add_to_cart' ),
		'contador' => WC_AJAX::get_endpoint( 'get_refreshed_fragments' ),
		'carrito'  => wc_get_cart_url(),
		'textos'   => array(
			'agregado'     => __( 'Agregado al carrito', 'zautoz' ),
			'verCarrito'   => __( 'Ver carrito', 'zautoz' ),
			'vista'        => __( 'Vista rápida', 'zautoz' ),
			'deseos'       => __( 'Lista de deseos', 'zautoz' ),
			'cerrar'       => __( 'Cerrar', 'zautoz' ),
			'cargando'     => __( 'Cargando…', 'zautoz' ),
			'error'        => __( 'No se pudo completar. Revisa tu conexión e inténtalo otra vez.', 'zautoz' ),
			'menos'        => __( 'Quitar uno', 'zautoz' ),
			'carritoListo' => __( 'Carrito actualizado', 'zautoz' ),
			'mas'          => __( 'Agregar uno', 'zautoz' ),
			'anterior'     => __( 'Foto anterior', 'zautoz' ),
			'siguiente'    => __( 'Foto siguiente', 'zautoz' ),
			'foto'         => __( 'Foto ampliada', 'zautoz' ),
			'copiado'      => __( 'Enlace copiado', 'zautoz' ),
		),
	);
	wp_add_inline_script( 'zautoz-tienda', 'window.zautozTienda = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}
