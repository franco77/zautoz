<?php
/**
 * Carrito, con los hooks de WooCommerce.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

const ZAUTOZ_RECOMENDADOS = 4;

// Dos columnas: productos y totales. Las recomendaciones van debajo, a todo el ancho.
remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
add_action( 'woocommerce_before_cart', 'zautoz_cart_start', 50 );
add_action( 'woocommerce_after_cart', 'zautoz_cart_end', 5 );
add_action( 'woocommerce_after_cart', 'zautoz_cart_recommended', 20 );

// Líneas.
add_action( 'woocommerce_before_cart_contents', 'zautoz_cart_items_start' );
add_action( 'woocommerce_cart_contents', 'zautoz_cart_items_end', 1 );
add_action( 'woocommerce_after_cart_item_name', 'zautoz_cart_item_reference' );
add_filter( 'woocommerce_cart_item_removed_title', 'zautoz_soften' );

// Totales.
add_action( 'woocommerce_cart_totals_before_order_total', 'zautoz_review_pickup_row' );

// Avisos y carrito vacío.
add_filter( 'woocommerce_add_success', 'zautoz_quiet_cart_update' );
remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
add_action( 'woocommerce_cart_is_empty', 'zautoz_empty_cart', 10 );

/**
 * Abre las dos columnas.
 */
function zautoz_cart_start(): void {
	echo '<div class="compra">';
}

/**
 * Cierra las dos columnas.
 */
function zautoz_cart_end(): void {
	echo '</div>';
}

/**
 * Los cambios de cada línea se aplican solo a la lista del carrito.
 */
function zautoz_cart_items_start(): void {
	add_filter( 'woocommerce_cart_item_name', 'zautoz_soften_link' );
	add_filter( 'woocommerce_cart_item_thumbnail', 'zautoz_cart_photo', 10, 2 );
	add_filter( 'woocommerce_cart_item_price', 'zautoz_cart_unit_price', 10, 2 );
	add_filter( 'woocommerce_cart_item_remove_link', 'zautoz_cart_remove_link', 10, 2 );
	add_filter( 'woocommerce_quantity_input_args', 'zautoz_cart_quantity' );
}

/**
 * Deja de aplicarlos.
 */
function zautoz_cart_items_end(): void {
	remove_filter( 'woocommerce_cart_item_name', 'zautoz_soften_link' );
	remove_filter( 'woocommerce_cart_item_thumbnail', 'zautoz_cart_photo', 10 );
	remove_filter( 'woocommerce_cart_item_price', 'zautoz_cart_unit_price', 10 );
	remove_filter( 'woocommerce_cart_item_remove_link', 'zautoz_cart_remove_link', 10 );
	remove_filter( 'woocommerce_quantity_input_args', 'zautoz_cart_quantity' );
}

/**
 * Foto del producto, o su medida o icono.
 *
 * @param string               $html Foto de WooCommerce.
 * @param array<string, mixed> $item Línea del carrito.
 */
function zautoz_cart_photo( $html, $item ): string {
	ob_start();
	zautoz_product_photo( $item['data'], '6.5rem' );

	return (string) ob_get_clean();
}

/**
 * Precio por unidad. Con una sola unidad repetiría el total de la línea.
 *
 * @param string               $price Precio.
 * @param array<string, mixed> $item  Línea del carrito.
 */
function zautoz_cart_unit_price( $price, $item ): string {
	/* translators: %s: precio de una unidad. */
	return 1 < $item['quantity'] ? sprintf( __( '%s cada uno', 'zautoz' ), $price ) : '';
}

/**
 * Cambia el aspa por la palabra "Quitar".
 *
 * @param string $html Enlace de WooCommerce.
 * @param string $key  Línea del carrito.
 */
function zautoz_cart_remove_link( $html, $key ): string {
	$item = WC()->cart->get_cart_item( $key );
	if ( ! $item ) {
		return $html;
	}

	return sprintf(
		'<a role="button" href="%1$s" class="remove" rel="nofollow" data-product_id="%2$d" data-product_sku="%3$s">%4$s<span class="screen-reader-text"> %5$s</span></a>',
		esc_url( wc_get_cart_remove_url( $key ) ),
		absint( $item['product_id'] ),
		esc_attr( $item['data']->get_sku() ),
		esc_html__( 'Quitar', 'zautoz' ),
		esc_html( zautoz_soften( zautoz_plain_text( $item['data']->get_name() ) ) )
	);
}

/**
 * El botón "Quitar uno" no baja de una unidad: para borrar la línea está "Quitar", que se puede deshacer.
 *
 * @param array<string, mixed> $args Opciones del campo.
 */
function zautoz_cart_quantity( $args ) {
	$args['min_value'] = max( 1, (int) $args['min_value'] );

	return $args;
}

/**
 * Marca y código debajo del nombre.
 *
 * @param array<string, mixed> $item Línea del carrito.
 */
function zautoz_cart_item_reference( $item ): void {
	zautoz_reference( $item['data'] );
}

/**
 * Al cambiar una cantidad sin recargar, el aviso lo da tienda.js: el de WooCommerce sube la página.
 *
 * @param string $message Aviso.
 */
function zautoz_quiet_cart_update( $message ) {
	$ajax = isset( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && 'xmlhttprequest' === strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) );

	return $ajax && __( 'Cart updated.', 'woocommerce' ) === $message ? '' : $message; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- Se compara con el texto de WooCommerce.
}

/**
 * Carrito vacío: buscador, catálogo, ofertas y categorías.
 *
 * La clase wc-empty-cart-message la usa cart.js al quitar el último producto sin recargar.
 * El botón de la plantilla de WooCommerce, que no tiene hook, se oculta en carrito.css: aquí ya está el del catálogo.
 */
function zautoz_empty_cart(): void {
	$title = zautoz_plain_text( (string) apply_filters( 'wc_empty_cart_message', __( 'Tu carrito está vacío', 'zautoz' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Filtro de WooCommerce.
	$shop  = wc_get_page_permalink( 'shop' );
	$sale  = wc_get_product_ids_on_sale();
	$sale  = $sale ? wc_get_products(
		array(
			'status'       => 'publish',
			'visibility'   => 'catalog',
			'stock_status' => 'instock',
			'include'      => $sale,
			'limit'        => 1,
			'return'       => 'ids',
		)
	) : array();
	$terms = zautoz_main_categories( 4 );
	?>
	<section class="carrito-vacio wc-empty-cart-message" aria-labelledby="carrito-vacio-titulo">
		<div class="carrito-vacio__fondo" aria-hidden="true"><div class="huella carrito-vacio__huella"></div></div>
		<div class="carrito-vacio__texto">
			<h2 id="carrito-vacio-titulo"><?php zautoz_icon( 'carro' ); ?><?php echo esc_html( $title ); ?></h2>
			<p><?php esc_html_e( 'Dinos qué pieza buscas o entra por una categoría.', 'zautoz' ); ?></p>
			<?php echo zautoz_search_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función. ?>
			<div class="carrito-vacio__acciones">
				<a class="boton boton--blanco" href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'Ver catálogo', 'zautoz' ); ?></a>
				<?php if ( $sale ) : ?>
					<a class="boton boton--contorno" href="<?php echo esc_url( add_query_arg( 'oferta', '1', $shop ) ); ?>"><?php esc_html_e( 'Ver ofertas', 'zautoz' ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( $terms ) : ?>
				<nav aria-label="<?php esc_attr_e( 'Categorías', 'zautoz' ); ?>">
					<ul class="carrito-vacio__categorias">
						<?php foreach ( $terms as $term ) : ?>
							<li><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( zautoz_soften( zautoz_plain_text( $term->name ) ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * Productos para completar la compra: las ventas cruzadas o, si no hay, los relacionados.
 */
function zautoz_cart_recommended(): void {
	$in_cart = array_values( array_unique( wp_list_pluck( WC()->cart->get_cart(), 'product_id' ) ) );
	$ids     = array_diff( WC()->cart->get_cross_sells(), $in_cart );

	foreach ( array_slice( $in_cart, 0, 3 ) as $product_id ) {
		if ( count( $ids ) >= ZAUTOZ_RECOMENDADOS * 2 ) {
			break;
		}
		$ids = array_merge( $ids, wc_get_related_products( $product_id, ZAUTOZ_RECOMENDADOS * 2, $in_cart ) );
	}

	$ids = array_values( array_unique( array_map( 'absint', $ids ) ) );
	if ( ! $ids ) {
		return;
	}

	$ids = wc_get_products(
		array(
			'include'      => $ids,
			'status'       => 'publish',
			'visibility'   => 'catalog',
			'stock_status' => 'instock',
			'has_password' => false,
			'limit'        => ZAUTOZ_RECOMENDADOS,
			'orderby'      => 'include',
			'return'       => 'ids',
		)
	);
	if ( ! $ids ) {
		return;
	}

	echo '<section class="recomendados"><h2>' . esc_html__( 'Completa tu compra', 'zautoz' ) . '</h2>';
	echo zautoz_products_list( $ids, 'cross-sells' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tarjetas escapadas en tarjeta.php.
	echo '</section>';
}
