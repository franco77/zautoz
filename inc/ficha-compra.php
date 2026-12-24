<?php
/**
 * Columna de compra de la ficha: datos bajo el título, consultas, ventajas, retiro y compartir.
 *
 * Todo sale de WooCommerce y de los datos de la sucursal. No se afirma nada que la tienda no tenga activo.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );

add_action( 'woocommerce_single_product_summary', 'zautoz_product_meta', 6 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_question', 32 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_benefits', 38 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_notes', 40 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_share', 50 );
add_filter( 'woocommerce_get_stock_html', 'zautoz_single_stock_html', 10, 2 );

/**
 * Valoración, marca, código y disponibilidad en una línea.
 */
function zautoz_product_meta(): void {
	global $product;

	echo '<div class="ficha__meta">';
	woocommerce_template_single_rating();
	zautoz_product_reference();
	echo '<span class="existencias' . ( $product->is_in_stock() ? '' : ' existencias--no' ) . '">' . esc_html( zautoz_stock_text( $product ) ) . '</span></div>';
}

/**
 * La disponibilidad ya sale bajo el título: no se repite junto al botón.
 *
 * Las variaciones y los productos agrupados conservan la suya.
 *
 * @param string     $html    HTML de WooCommerce.
 * @param WC_Product $product Producto.
 */
function zautoz_single_stock_html( $html, $product ) {
	return is_product() && $product->is_type( 'simple' ) && get_queried_object_id() === $product->get_id() ? '' : $html;
}

/**
 * Teléfonos y WhatsApp de la sucursal para preguntar por el producto.
 */
function zautoz_product_question(): void {
	global $product;

	$phones   = array_filter( array( zautoz_sucursal( 'telefono' ), zautoz_sucursal( 'telefono_2' ) ) );
	$whatsapp = zautoz_product_whatsapp_url( $product );
	if ( ! $phones && '' === $whatsapp ) {
		return;
	}

	echo '<div class="ficha__consulta">';
	zautoz_icon( 'chat' );
	echo '<div><p>' . esc_html__( '¿Tienes dudas con esta pieza? Pregúntanos', 'zautoz' ) . '</p><p class="ficha__contactos">';
	foreach ( $phones as $phone ) {
		echo '<a href="' . esc_url( zautoz_phone_url( $phone ) ) . '">' . esc_html( $phone ) . '</a>';
	}
	if ( '' !== $whatsapp ) {
		echo '<a href="' . esc_url( $whatsapp ) . '">' . esc_html__( 'Escribir por WhatsApp', 'zautoz' ) . '</a>';
	}
	echo '</p></div></div>';
}

/**
 * Ventajas de comprar, según lo que la tienda tiene activo.
 */
function zautoz_product_benefits(): void {
	global $product;

	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}

	$pickup   = zautoz_pickup_only();
	$gateways = array_keys( array_filter( WC()->payment_gateways()->payment_gateways(), static fn( $gateway ): bool => 'yes' === $gateway->enabled ) );
	$others   = array_filter(
		array(
			in_array( 'bacs', $gateways, true ) ? __( 'transferencia', 'zautoz' ) : '',
			in_array( 'cheque', $gateways, true ) ? __( 'cheque', 'zautoz' ) : '',
		)
	);
	$items    = array();

	if ( $pickup ) {
		$items[] = array( 'tienda', __( 'Retira en tienda', 'zautoz' ), __( 'Sin costo de envío', 'zautoz' ) );
	}
	if ( in_array( 'cod', $gateways, true ) ) {
		$items[] = array(
			'pago',
			$pickup ? __( 'Paga al retirar', 'zautoz' ) : __( 'Paga al recibir', 'zautoz' ),
			/* translators: %s: otras formas de pago, por ejemplo "transferencia o cheque". */
			$others ? sprintf( __( 'También por %s', 'zautoz' ), implode( __( ' o ', 'zautoz' ), $others ) ) : __( 'Sin pagar por adelantado', 'zautoz' ),
		);
	}
	if ( 'yes' === get_option( 'woocommerce_enable_guest_checkout' ) ) {
		$items[] = array( 'cuenta', __( 'Compra sin registrarte', 'zautoz' ), __( 'La cuenta es opcional', 'zautoz' ) );
	}
	$items[] = array( 'tuerca', __( 'Te asesoramos', 'zautoz' ), __( 'Te ayudamos a elegir la pieza', 'zautoz' ) );

	echo '<ul class="ficha__ventajas">';
	foreach ( $items as list( $icon, $title, $text ) ) {
		echo '<li>';
		zautoz_icon( $icon );
		echo '<span><strong>' . esc_html( $title ) . '</strong>' . esc_html( $text ) . '</span></li>';
	}
	echo '</ul>';
}

/**
 * Dónde se retira y garantía.
 */
function zautoz_product_notes(): void {
	global $product;

	$branch = zautoz_sucursal( 'nombre' );
	$pickup = '' === $branch ? __( 'Retiro en tienda', 'zautoz' ) : sprintf(
		/* translators: %s: nombre de la sucursal. */
		__( 'Retiro en la sucursal %s', 'zautoz' ),
		$branch
	);
	$lines = array( $pickup => implode( '. ', array_filter( array( zautoz_sucursal( 'direccion' ), zautoz_sucursal( 'horario' ) ) ) ) );

	$months = zautoz_warranty_months( $product->get_id() );
	if ( $months ) {
		/* translators: %d: meses de garantía. */
		$lines[ sprintf( _n( 'Garantía de %d mes', 'Garantía de %d meses', $months, 'zautoz' ), $months ) ] = __( 'Regístrala desde tu cuenta', 'zautoz' );
	}

	echo '<ul class="ficha__notas">';
	foreach ( $lines as $title => $text ) {
		echo '<li><strong>' . esc_html( $title ) . '</strong>' . esc_html( $text ) . '</li>';
	}
	echo '</ul>';
}

/**
 * Compartir. Son enlaces normales: no se carga nada de otras redes.
 */
function zautoz_product_share(): void {
	global $product;

	$url  = $product->get_permalink();
	$text = zautoz_soften( zautoz_plain_text( $product->get_name() ) ) . ' ' . $url;

	echo '<p class="ficha__compartir"><span>' . esc_html__( 'Compartir:', 'zautoz' ) . '</span>';
	foreach ( array(
		'WhatsApp' => 'https://wa.me/?text=' . rawurlencode( $text ),
		'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ),
	) as $name => $link ) {
		echo '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $name ) . '</a>';
	}
	echo '<button type="button" data-copiar="' . esc_url( $url ) . '" hidden>' . esc_html__( 'Copiar enlace', 'zautoz' ) . '</button></p>';
}
