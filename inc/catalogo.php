<?php
/**
 * Página de catálogo: tienda, categorías, marcas y búsquedas.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_enqueue_styles', 'zautoz_catalog_styles' );
add_filter( 'woocommerce_catalog_orderby', 'zautoz_catalog_orderby' );
// El tema muestra la ruta, el título y la descripción en su propia cabecera.
add_action( 'woocommerce_before_main_content', 'zautoz_catalog_own_header', 1 );
remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 );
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
 * En el catálogo, la ruta va dentro de la cabecera.
 */
function zautoz_catalog_own_header(): void {
	if ( zautoz_is_catalog() ) {
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
	}
}

/**
 * Cabecera del catálogo: ruta, título, texto y la foto de la categoría o el logo de la marca; si no hay, la huella.
 */
function zautoz_catalog_header(): void {
	global $wp_query;

	$photo = zautoz_catalog_photo();

	ob_start();
	do_action( 'woocommerce_archive_description' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de WooCommerce: descripción de la categoría o de la tienda.
	$text = trim( (string) ob_get_clean() );

	$total = (int) $wp_query->found_posts;
	if ( '' === $text && $total ) {
		/* translators: %s: cantidad de productos. */
		$text = sprintf( _n( '%s producto', '%s productos', $total, 'zautoz' ), number_format_i18n( $total ) );
		$text = '<p>' . esc_html( zautoz_pickup_only() ? $text . '. ' . __( 'Compra aquí y retira en la tienda.', 'zautoz' ) : $text ) . '</p>';
	}

	echo '<header class="cabecera-pagina cabecera-pagina--catalogo' . ( '' === $photo ? ' con-huella' : '' ) . '"><div class="marco"><div>';
	woocommerce_breadcrumb();
	if ( apply_filters( 'woocommerce_show_page_title', true ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de WooCommerce.
		echo '<h1>' . esc_html( zautoz_plain_text( woocommerce_page_title( false ) ) ) . '</h1>';
	}
	if ( '' !== $text ) {
		echo '<div class="cabecera-pagina__texto">' . $text . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce limpia la descripción; el otro texto ya está escapado.
	}
	echo '</div>' . $photo . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Etiqueta creada por wp_get_attachment_image().
	if ( '' === $photo ) {
		echo '<div class="huella cabecera-pagina__huella--catalogo" aria-hidden="true"></div>';
	}
	echo '</header>';
}

/**
 * Foto de la categoría o logo de la marca que se está viendo, o una cadena vacía.
 */
function zautoz_catalog_photo(): string {
	$term = is_product_taxonomy() ? get_queried_object() : null;
	if ( ! $term instanceof WP_Term ) {
		return '';
	}

	$photo = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( ! $photo && 'product_cat' === $term->taxonomy ) {
		$photo = zautoz_category_photo( $term->term_id );
	}

	return $photo ? wp_get_attachment_image(
		$photo,
		'woocommerce_thumbnail',
		false,
		array(
			'class'   => 'cabecera-pagina__foto',
			'alt'     => '',
			'sizes'   => '(max-width: 48rem) 7rem, 13rem',
			'loading' => false,
		)
	) : '';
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
 * Banner de ayuda con las formas de contacto que la sucursal tenga: WhatsApp o teléfono, y el formulario.
 *
 * @param string $title Título, o vacío para el de siempre.
 * @param string $text  Texto, o vacío para el de siempre.
 */
function zautoz_help_section( string $title = '', string $text = '' ): string {
	$phone   = zautoz_sucursal( 'telefono' );
	$page    = zautoz_contact_page();
	$actions = array();

	if ( '' !== zautoz_whatsapp_url() ) {
		$actions[] = array( 'chat', zautoz_whatsapp_url( zautoz_help_message() ), __( 'Escríbenos por WhatsApp', 'zautoz' ) );
	} elseif ( '' !== $phone ) {
		/* translators: %s: teléfono. */
		$actions[] = array( 'telefono', zautoz_phone_url( $phone ), sprintf( __( 'Llamar al %s', 'zautoz' ), $phone ) );
	}
	if ( $page ) {
		$actions[] = array( 'sobre', (string) get_permalink( $page ), __( 'Formulario de contacto', 'zautoz' ) );
	}
	if ( ! $actions ) {
		return '';
	}

	ob_start();
	echo '<section class="ayuda"><div class="huella ayuda__huella" aria-hidden="true"></div><div class="ayuda__texto"><h2>' . esc_html( '' !== $title ? $title : zautoz_help_texts()['titulo'] ) . '</h2>';
	echo '<p>' . esc_html( '' !== $text ? $text : zautoz_help_texts()['texto'] ) . '</p></div><div class="ayuda__acciones">';
	foreach ( $actions as $index => list( $icon, $url, $label ) ) {
		echo '<a class="boton ' . ( $index ? 'boton--contorno' : 'boton--blanco' ) . '" href="' . esc_url( $url ) . '">';
		zautoz_icon( $icon );
		echo esc_html( $label ) . '</a>';
	}
	echo '</div></section>';

	return (string) ob_get_clean();
}

/**
 * Textos del banner de ayuda si la tienda no escribe otros.
 *
 * @return array{titulo: string, texto: string}
 */
function zautoz_help_texts(): array {
	return array(
		'titulo' => __( '¿No encuentras el repuesto que buscas?', 'zautoz' ),
		'texto'  => __( 'Escríbenos con la marca, el modelo y el año de tu vehículo, o el código de la pieza. Te decimos si lo tenemos o te lo conseguimos.', 'zautoz' ),
	);
}

/**
 * Página publicada que usa la plantilla Contacto, o cero.
 */
function zautoz_contact_page(): int {
	$pages = get_posts(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Pocas páginas.
			'meta_value'  => 'page-contacto.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	return $pages ? (int) $pages[0] : 0;
}

/**
 * Mensaje inicial de WhatsApp. Si hay una búsqueda, la incluye.
 */
function zautoz_help_message(): string {
	/* translators: %s: texto buscado. */
	return is_search() ? sprintf( __( 'Hola, estoy buscando: %s', 'zautoz' ), get_search_query( false ) ) : __( 'Hola, estoy buscando un repuesto:', 'zautoz' );
}

/**
 * Botón de WhatsApp para un listado sin resultados.
 */
function zautoz_help_button(): void {
	$url = zautoz_whatsapp_url( zautoz_help_message() );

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
