<?php
/**
 * Página de catálogo: tienda, categorías, marcas y búsquedas.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_enqueue_styles', 'zautoz_catalog_styles' );
add_filter( 'woocommerce_catalog_orderby', 'zautoz_catalog_orderby' );
add_action( 'woocommerce_shop_loop_header', 'zautoz_catalog_start', 20 );
add_action( 'woocommerce_before_shop_loop', 'zautoz_catalog_bar_start', 15 );
add_action( 'woocommerce_before_shop_loop', 'zautoz_catalog_bar_end', 35 );
add_action( 'woocommerce_after_main_content', 'zautoz_catalog_end', 5 );
add_action( 'customize_register', 'zautoz_customize_points' );

remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );
add_action( 'woocommerce_no_products_found', 'zautoz_no_products', 10 );

/**
 * Indica si la página es un listado de productos.
 */
function zautoz_is_catalog(): bool {
	return is_shop() || is_product_taxonomy();
}

/**
 * En la portada, el catálogo, la ficha, el carrito, el pago y la cuenta el tema trae todos sus estilos: los de WooCommerce sobran.
 *
 * @param array<string, array<string, string>> $styles Hojas de WooCommerce.
 */
function zautoz_catalog_styles( $styles ) {
	return zautoz_is_catalog() || is_product() || is_front_page() || is_checkout() || is_cart() || is_account_page() ? array() : $styles;
}

/**
 * Quita el orden por valoración, que las tarjetas no muestran.
 *
 * @param array<string, string> $options Órdenes disponibles.
 */
function zautoz_catalog_orderby( $options ) {
	unset( $options['rating'] );

	return $options;
}

/**
 * Abre el catálogo: filtros a un lado y listado al otro.
 */
function zautoz_catalog_start(): void {
	global $wp_query;

	// Carga todas las fotos en una sola consulta.
	update_post_thumbnail_cache( $wp_query );

	echo '<div class="catalogo">';
	zautoz_filters_panel();
	echo '<div class="catalogo__lista">';
	zautoz_active_filters();
}

/**
 * Abre la barra con la cantidad de resultados y el orden.
 */
function zautoz_catalog_bar_start(): void {
	echo '<div class="catalogo__barra">';
}

/**
 * Cierra la barra.
 */
function zautoz_catalog_bar_end(): void {
	echo '</div>';
}

/**
 * Cierra el catálogo y ofrece ayuda por WhatsApp.
 */
function zautoz_catalog_end(): void {
	if ( ! did_action( 'woocommerce_shop_loop_header' ) ) {
		return;
	}

	echo '</div></div>';

	if ( ! did_action( 'woocommerce_no_products_found' ) ) {
		echo zautoz_help_section(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función.
	}
}

/**
 * Franja de ayuda, o nada si la sucursal no tiene WhatsApp.
 */
function zautoz_help_section(): string {
	if ( '' === zautoz_whatsapp_url() ) {
		return '';
	}

	ob_start();
	echo '<section class="ayuda"><div><h2>' . esc_html__( '¿No encuentras tu repuesto?', 'zautoz' ) . '</h2><p>' . esc_html__( 'Escríbenos el nombre, la medida o el código y te decimos si lo tenemos.', 'zautoz' ) . '</p></div>';
	zautoz_help_button();
	echo '</section>';

	return (string) ob_get_clean();
}

/**
 * Botón de WhatsApp. Si hay una búsqueda, la incluye en el mensaje.
 */
function zautoz_help_button(): void {
	/* translators: %s: texto buscado. */
	$message = is_search() ? sprintf( __( 'Hola, estoy buscando: %s', 'zautoz' ), get_search_query( false ) ) : __( 'Hola, estoy buscando un repuesto:', 'zautoz' );
	$url     = zautoz_whatsapp_url( $message );

	if ( '' !== $url ) {
		echo '<a class="boton boton--borde" href="' . esc_url( $url ) . '">' . esc_html__( 'Consultar por WhatsApp', 'zautoz' ) . '</a>';
	}
}

/**
 * Listado sin resultados.
 */
function zautoz_no_products(): void {
	woocommerce_output_all_notices();

	echo '<div class="vacio"><h2>' . esc_html__( 'No hay productos disponibles con esa búsqueda', 'zautoz' ) . '</h2><p>';
	if ( zautoz_has_filters() ) {
		esc_html_e( 'Quita algún filtro para ver más productos.', 'zautoz' );
	} elseif ( is_search() ) {
		esc_html_e( 'Revisa el nombre, la medida o el código. También puedes probar con menos palabras.', 'zautoz' );
	} else {
		esc_html_e( 'Prueba con otra categoría o usa el buscador.', 'zautoz' );
	}
	echo '</p><div class="vacio__acciones">';

	if ( zautoz_has_filters() ) {
		echo '<a class="boton boton--negro" href="' . esc_url( zautoz_filter_url() ) . '">' . esc_html__( 'Quitar filtros', 'zautoz' ) . '</a>';
	} else {
		echo '<a class="boton boton--negro" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Ver todos los productos', 'zautoz' ) . '</a>';
	}
	zautoz_help_button();
	echo '</div></div>';
}

/**
 * Permite mostrar u ocultar los puntos en las tarjetas desde el personalizador.
 *
 * Es la misma opción de los ajustes de WC Rewards: el tema no guarda una copia.
 *
 * @param WP_Customize_Manager $wp_customize Gestor del personalizador.
 */
function zautoz_customize_points( WP_Customize_Manager $wp_customize ): void {
	if ( ! class_exists( 'WC_Rewards_Product_Display' ) ) {
		return;
	}

	$wp_customize->add_setting(
		'wc_rewards_show_loop_products',
		array(
			'type'              => 'option',
			'capability'        => 'manage_woocommerce',
			'default'           => 'yes',
			'sanitize_callback' => static fn( $value ): string => 'no' === $value ? 'no' : 'yes',
		)
	);
	$wp_customize->add_control(
		'wc_rewards_show_loop_products',
		array(
			'section' => 'woocommerce_product_catalog',
			'type'    => 'radio',
			'label'   => __( 'Puntos en las tarjetas de productos', 'zautoz' ),
			'choices' => array(
				'yes' => __( 'Mostrar "Gana N puntos"', 'zautoz' ),
				'no'  => __( 'No mostrar', 'zautoz' ),
			),
		)
	);
}
