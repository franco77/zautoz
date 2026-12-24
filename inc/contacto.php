<?php
/**
 * Datos de la tienda para la plantilla Contacto.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'zautoz_page_excerpt' );
add_action( 'wp_head', 'zautoz_contact_schema' );

/**
 * Permite escribir el extracto de las páginas: es el texto de la cabecera de Contacto.
 */
function zautoz_page_excerpt(): void {
	add_post_type_support( 'page', 'excerpt' );
}

/**
 * Enlace al mapa: el que escribió la tienda o, si no, una búsqueda de su dirección.
 */
function zautoz_map_url(): string {
	$url     = zautoz_sucursal( 'mapa' );
	$address = zautoz_sucursal( 'direccion' );

	if ( '' !== $url || '' === $address ) {
		return $url;
	}

	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( get_bloginfo( 'name' ) . ', ' . $address );
}

/**
 * Cabecera: ruta, título, texto y las formas rápidas de contacto que la sucursal tenga.
 */
function zautoz_contact_header(): void {
	$phone   = zautoz_sucursal( 'telefono' );
	$email   = zautoz_sucursal( 'correo' );
	$actions = array_filter(
		array(
			array( 'chat', zautoz_whatsapp_url( __( 'Hola, tengo una consulta:', 'zautoz' ) ), __( 'Escribir por WhatsApp', 'zautoz' ) ),
			/* translators: %s: teléfono. */
			array( 'telefono', '' === $phone ? '' : zautoz_phone_url( $phone ), sprintf( __( 'Llamar al %s', 'zautoz' ), $phone ) ),
			array( 'sobre', is_email( $email ) ? 'mailto:' . $email : '', __( 'Enviar un correo', 'zautoz' ) ),
		),
		static fn( array $action ): bool => '' !== $action[1]
	);

	echo '<header class="cabecera-pagina cabecera-pagina--contacto"><div class="marco">';
	if ( function_exists( 'woocommerce_breadcrumb' ) ) {
		woocommerce_breadcrumb();
	}
	echo '<h1>' . esc_html( get_the_title() ) . '</h1>';
	if ( has_excerpt() ) {
		echo '<p class="cabecera-pagina__texto">' . esc_html( get_the_excerpt() ) . '</p>';
	}
	if ( $actions ) {
		echo '<ul class="cabecera-pagina__acciones">';
		foreach ( array_values( $actions ) as $index => list( $icon, $url, $text ) ) {
			echo '<li><a class="boton ' . ( $index ? 'boton--borde' : 'boton--negro' ) . '" href="' . esc_url( $url ) . '">';
			zautoz_icon( $icon );
			echo esc_html( $text ) . '</a></li>';
		}
		echo '</ul>';
	}
	echo '</div><div class="huella cabecera-pagina__huella--contacto" aria-hidden="true"></div></header>';
}

/**
 * Tarjeta con los datos de la sucursal. Un dato vacío no sale; sin ninguno, no hay tarjeta.
 */
function zautoz_contact_card(): void {
	$link  = static fn( string $url, string $text ): string => '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	$rows  = array();
	$phone = array_filter( array( zautoz_sucursal( 'telefono' ), zautoz_sucursal( 'telefono_2' ) ) );
	$email = zautoz_sucursal( 'correo' );
	$place = zautoz_sucursal( 'direccion' );
	$hours = zautoz_sucursal( 'horario' );

	if ( $phone ) {
		$rows[] = array( 'telefono', __( 'Teléfono', 'zautoz' ), implode( '', array_map( static fn( string $number ): string => $link( zautoz_phone_url( $number ), $number ), $phone ) ) );
	}
	if ( is_email( $email ) ) {
		$rows[] = array( 'sobre', __( 'Correo', 'zautoz' ), '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( antispambot( $email ) ) . '</a>' );
	}
	if ( '' !== $place ) {
		$rows[] = array( 'lugar', __( 'Dirección', 'zautoz' ), '<span>' . esc_html( $place ) . '</span>' . $link( zautoz_map_url(), __( 'Cómo llegar', 'zautoz' ) ) );
	}
	if ( '' !== $hours ) {
		$rows[] = array( 'reloj', __( 'Horario', 'zautoz' ), '<span>' . esc_html( $hours ) . '</span>' );
	}
	if ( ! $rows ) {
		return;
	}
	if ( class_exists( 'WooCommerce' ) ) {
		$rows[] = array( 'cuenta', __( '¿Ya compraste?', 'zautoz' ), $link( wc_get_account_endpoint_url( 'orders' ), __( 'Consulta tu pedido', 'zautoz' ) ) );
	}

	$branch = zautoz_sucursal( 'nombre' );
	/* translators: %s: nombre de la sucursal. */
	$title = '' === $branch ? get_bloginfo( 'name' ) : sprintf( __( 'Sucursal %s', 'zautoz' ), $branch );

	echo '<aside class="contacto__datos" aria-labelledby="contacto-titulo"><h2 id="contacto-titulo">' . esc_html( $title ) . '</h2>';
	echo '<ul>';
	foreach ( $rows as list( $icon, $label, $html ) ) {
		echo '<li>';
		zautoz_icon( $icon );
		echo '<div><h3>' . esc_html( $label ) . '</h3>' . wp_kses_post( $html ) . '</div></li>';
	}
	echo '</ul></aside>';
}

/**
 * Datos de la tienda para los buscadores, solo en la página de contacto.
 */
function zautoz_contact_schema(): void {
	if ( ! is_page_template( 'page-contacto.php' ) || '' === zautoz_sucursal( 'direccion' ) ) {
		return;
	}

	$logo = (int) get_theme_mod( 'custom_logo' );
	$data = array_filter(
		array(
			'@context'  => 'https://schema.org',
			'@type'     => 'AutoPartsStore',
			'name'      => get_bloginfo( 'name' ),
			'url'       => home_url( '/' ),
			'image'     => $logo ? wp_get_attachment_image_url( $logo, 'full' ) : '',
			'telephone' => zautoz_sucursal( 'telefono' ),
			'email'     => zautoz_sucursal( 'correo' ),
			'hasMap'    => zautoz_sucursal( 'mapa' ),
			'address'   => array(
				'@type'          => 'PostalAddress',
				'streetAddress'  => zautoz_sucursal( 'direccion' ),
				'addressCountry' => class_exists( 'WooCommerce' ) ? WC()->countries->get_base_country() : '',
			),
		)
	);

	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}
