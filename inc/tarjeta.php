<?php
/**
 * Tarjeta de producto, construida con los hooks de WooCommerce.
 *
 * Se usa en el catálogo, en los relacionados y en las ventas cruzadas.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

const ZAUTOZ_POCAS_UNIDADES = 3;

remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );

add_action( 'woocommerce_before_shop_loop_item', 'zautoz_card_photo', 10 );
add_action( 'woocommerce_before_shop_loop_item_title', 'zautoz_card_reference', 10 );
add_action( 'woocommerce_shop_loop_item_title', 'zautoz_card_title', 10 );
add_action( 'woocommerce_after_shop_loop_item_title', 'zautoz_card_stock', 5 );
add_action( 'woocommerce_after_shop_loop_item', 'zautoz_card_buy', 10 );

add_filter( 'woocommerce_product_loop_start', 'zautoz_loop_start', 5 );
add_filter( 'woocommerce_product_add_to_cart_description', 'zautoz_add_to_cart_description', 10, 2 );

/**
 * Abre la rejilla. Las columnas dependen del ancho, no del ajuste de WooCommerce.
 *
 * @param string $html Apertura de la lista.
 */
function zautoz_loop_start( $html ): string {
	return (string) preg_replace( '/class="products[^"]*"/', 'class="products rejilla"', (string) $html, 1 );
}

/**
 * Foto del producto. Sin foto, muestra su medida en grande o un icono.
 */
function zautoz_card_photo(): void {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	// El título ya enlaza al producto: este enlace no se repite al teclado ni al lector de pantalla.
	echo '<a class="tarjeta__foto" href="' . esc_url( $product->get_permalink() ) . '" tabindex="-1" aria-hidden="true">';
	zautoz_product_photo( $product );
	echo '</a>';

	$saving = zautoz_saving( $product );
	if ( $saving > 0 ) {
		/* translators: %s: importe rebajado. */
		echo '<span class="etiqueta">' . wp_kses_post( sprintf( __( 'Ahorra %s', 'zautoz' ), wc_price( $saving ) ) ) . '</span>';
	}
}

/**
 * Imprime la foto, o la medida y el tipo de repuesto si no la tiene.
 *
 * @param WC_Product $product Producto.
 * @param string     $sizes   Ancho con el que se ve la foto.
 */
function zautoz_product_photo( WC_Product $product, string $sizes = '(max-width: 48rem) 50vw, 19rem' ): void {
	$title = $product->get_name();

	if ( $product->get_image_id() && wp_attachment_is_image( (int) $product->get_image_id() ) ) {
		echo wp_kses_post(
			$product->get_image(
				'woocommerce_thumbnail',
				array(
					'alt'   => zautoz_soften( $title ),
					'sizes' => $sizes,
				)
			)
		);
		return;
	}

	$measure = zautoz_measure( $title );

	echo '<span class="sin-foto">';
	if ( '' !== $measure ) {
		echo '<b>' . esc_html( $measure ) . '</b>';
	} else {
		zautoz_icon( zautoz_kind_icon( $title ) );
	}
	echo '<span>' . esc_html( zautoz_kind( $title ) ) . '</span></span>';
}

/**
 * Importe que se ahorra en un producto simple rebajado.
 *
 * @param WC_Product $product Producto.
 */
function zautoz_saving( WC_Product $product ): float {
	if ( ! $product->is_type( 'simple' ) || ! $product->is_on_sale() || '' === $product->get_price() ) {
		return 0.0;
	}

	return (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) - (float) wc_get_price_to_display( $product );
}

/**
 * Marca y código.
 */
function zautoz_card_reference(): void {
	global $product;

	zautoz_reference( $product );
}

/**
 * Código del producto, o una cadena vacía si solo repite el nombre ("caucho-110-90-16-sp329-speedway").
 *
 * Solo afecta a lo que se muestra: el buscador sigue encontrando el SKU completo.
 *
 * @param WC_Product $product Producto.
 */
function zautoz_code( WC_Product $product ): string {
	$sku   = trim( (string) $product->get_sku() );
	$plain = static fn( string $text ): string => str_replace( '-', '', sanitize_title( $text ) );

	// Un código real no empieza por una palabra en minúsculas y un guion ("cornetas-zz-h1").
	if ( mb_strlen( $sku ) > 24 || preg_match( '/^\p{Ll}{4,}-/u', $sku ) || ( mb_strlen( $sku ) > 9 && str_contains( $plain( $product->get_name() ), $plain( $sku ) ) ) ) {
		return '';
	}

	return $sku;
}

/**
 * Imprime la marca y el código de un producto. Lo que falta no deja un hueco.
 *
 * @param WC_Product $product Producto.
 */
function zautoz_reference( WC_Product $product ): void {
	$brands = get_the_terms( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id(), 'product_brand' );
	$brand  = is_array( $brands ) ? $brands[0]->name : '';
	$sku    = zautoz_code( $product );

	if ( '' === $brand . $sku ) {
		return;
	}

	echo '<p class="tarjeta__datos">';
	if ( '' !== $brand ) {
		echo '<b>' . esc_html( $brand ) . '</b>';
	}
	if ( '' !== $sku ) {
		/* translators: %s: código del producto. */
		echo '<span>' . esc_html( sprintf( __( 'Cód. %s', 'zautoz' ), $sku ) ) . '</span>';
	}
	echo '</p>';
}

/**
 * Título con enlace al producto.
 */
function zautoz_card_title(): void {
	global $product;

	// Una medida como 90/90-18 no debe partirse en dos líneas.
	$title = preg_replace( '~[^\s<>&;]*\d-\d[^\s<>&;]*~', '<span class="junto">$0</span>', esc_html( zautoz_soften( zautoz_plain_text( get_the_title( $product->get_id() ) ) ) ) );

	// En los recomendados, la sección ya tiene un título de nivel 2.
	$tag = in_array( wc_get_loop_prop( 'name' ), array( 'related', 'up-sells', 'cross-sells' ), true ) ? 'h3' : 'h2';

	echo '<' . esc_attr( $tag ) . ' class="tarjeta__titulo"><a href="' . esc_url( $product->get_permalink() ) . '">' . wp_kses_post( (string) $title ) . '</a></' . esc_attr( $tag ) . '>';
}

/**
 * Disponibilidad.
 */
function zautoz_card_stock(): void {
	global $product;

	echo '<p class="existencias' . ( $product->is_in_stock() ? '' : ' existencias--no' ) . '">' . esc_html( zautoz_stock_text( $product ) ) . '</p>';
}

/**
 * Disponibilidad en palabras. Solo dice la cantidad cuando quedan pocas unidades.
 *
 * @param WC_Product $product Producto.
 */
function zautoz_stock_text( WC_Product $product ): string {
	if ( ! $product->is_in_stock() ) {
		return __( 'Agotado', 'zautoz' );
	}
	if ( $product->is_on_backorder() ) {
		return __( 'Por encargo', 'zautoz' );
	}

	$units = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;
	if ( $units < 1 || $units > ZAUTOZ_POCAS_UNIDADES || 'no_amount' === get_option( 'woocommerce_stock_format' ) ) {
		return __( 'Disponible', 'zautoz' );
	}

	/* translators: %d: unidades disponibles. */
	return 1 === $units ? __( 'Última unidad', 'zautoz' ) : sprintf( __( 'Quedan %d', 'zautoz' ), $units );
}

/**
 * Precio y botón de compra.
 */
function zautoz_card_buy(): void {
	global $product;

	// Los plugins añaden aquí su texto, como los puntos de WC Rewards.
	$price = $product->get_price_html();

	echo '<div class="tarjeta__pie"><div class="precio">';
	if ( '' === $price ) {
		echo '<span class="precio__consultar">' . esc_html__( 'Precio a consultar', 'zautoz' ) . '</span>';
	} else {
		echo $price; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de WooCommerce, igual que en su plantilla price.php.
	}
	echo '</div>';

	if ( ! $product->is_type( 'simple' ) || ( $product->is_purchasable() && $product->is_in_stock() ) ) {
		add_filter( 'woocommerce_product_add_to_cart_text', 'zautoz_card_button_text', 10, 2 );
		woocommerce_template_loop_add_to_cart();
		remove_filter( 'woocommerce_product_add_to_cart_text', 'zautoz_card_button_text', 10 );
	} else {
		zautoz_card_ask( $product );
	}
	echo '</div>';
}

/**
 * Texto corto del botón: "Agregar".
 *
 * @param string     $text    Texto de WooCommerce.
 * @param WC_Product $product Producto.
 */
function zautoz_card_button_text( $text, $product ) {
	return $product->is_type( 'simple' ) ? __( 'Agregar', 'zautoz' ) : $text;
}

/**
 * Nombre completo del botón para lectores de pantalla. Empieza igual que el texto visible.
 *
 * @param string     $text    Texto de WooCommerce.
 * @param WC_Product $product Producto.
 */
function zautoz_add_to_cart_description( $text, $product ) {
	if ( ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return $text;
	}

	/* translators: %s: nombre del producto. */
	return sprintf( __( 'Agregar al carrito: %s', 'zautoz' ), zautoz_soften( $product->get_name() ) );
}

/**
 * Botón para un producto que no se puede comprar: consulta por WhatsApp o abre la ficha.
 *
 * @param WC_Product $product Producto.
 */
function zautoz_card_ask( WC_Product $product ): void {
	$name = zautoz_soften( zautoz_plain_text( $product->get_name() ) );
	$url  = zautoz_product_whatsapp_url( $product );
	$text = '' === $url ? __( 'Ver producto', 'zautoz' ) : __( 'Consultar', 'zautoz' );

	printf(
		'<a class="boton boton--borde" href="%1$s">%2$s<span class="screen-reader-text"> %3$s</span></a>',
		esc_url( '' === $url ? $product->get_permalink() : $url ),
		esc_html( $text ),
		esc_html( $name )
	);
}
