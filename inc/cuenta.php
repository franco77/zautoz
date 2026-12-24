<?php
/**
 * Mi cuenta, con los hooks de WooCommerce.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_account_menu_items', 'zautoz_account_menu', 99 );
add_action( 'woocommerce_account_content', 'zautoz_account_texts', 1 );
add_action( 'woocommerce_account_dashboard', 'zautoz_account_last_order', 3 );

/**
 * Quita las secciones que esta tienda no usa: descargas, y direcciones si solo hay retiro.
 *
 * @param array<string, string> $items Secciones.
 */
function zautoz_account_menu( $items ) {
	unset( $items['downloads'] );
	if ( zautoz_pickup_only() ) {
		unset( $items['edit-address'] );
	}

	return $items;
}

/**
 * Cambia la presentación del escritorio, que habla de direcciones de envío.
 */
function zautoz_account_texts(): void {
	if ( ! is_wc_endpoint_url() ) {
		add_filter( 'gettext_woocommerce', 'zautoz_account_intro', 10, 2 );
	}
}

/**
 * Texto del escritorio.
 *
 * @param string $translation Texto traducido.
 * @param string $text        Texto original.
 */
function zautoz_account_intro( $translation, $text ) {
	if ( ! str_starts_with( $text, 'From your account dashboard' ) ) {
		return $translation;
	}

	// Solo se nombra lo que la tienda tiene.
	$parts = array( __( 'tus pedidos', 'zautoz' ) );
	if ( class_exists( 'WC_Rewards_DB' ) ) {
		$parts[] = __( 'tus puntos', 'zautoz' );
	}
	if ( function_exists( 'wc_garantias_product_has_warranty' ) ) {
		$parts[] = __( 'tus garantías', 'zautoz' );
	}

	/* translators: %s: lista de secciones, por ejemplo "tus pedidos y tus puntos". */
	return sprintf( __( 'Aquí tienes %s.', 'zautoz' ), wp_sprintf( '%l', $parts ) );
}

/**
 * Último pedido del cliente.
 */
function zautoz_account_last_order(): void {
	$orders = wc_get_orders(
		array(
			'customer_id' => get_current_user_id(),
			'limit'       => 1,
			'type'        => 'shop_order',
			'status'      => array_keys( wc_get_order_statuses() ),
		)
	);

	echo '<section class="ultimo-pedido"><h2>' . esc_html__( 'Tu último pedido', 'zautoz' ) . '</h2>';
	if ( $orders ) {
		$order = $orders[0];
		printf(
			'<p><strong>%1$s</strong> <span class="estado">%2$s</span></p><p>%3$s, %4$s</p><p><a class="button" href="%5$s">%6$s</a></p>',
			/* translators: %s: número de pedido. */
			esc_html( sprintf( __( 'Pedido %s', 'zautoz' ), $order->get_order_number() ) ),
			esc_html( wc_get_order_status_name( $order->get_status() ) ),
			esc_html( wc_format_datetime( $order->get_date_created() ) ),
			wp_kses_post( $order->get_formatted_order_total() ),
			esc_url( $order->get_view_order_url() ),
			esc_html__( 'Ver pedido', 'zautoz' )
		);
	} else {
		printf(
			'<p>%1$s</p><p><a class="button" href="%2$s">%3$s</a></p>',
			esc_html__( 'Todavía no has hecho ninguno.', 'zautoz' ),
			esc_url( wc_get_page_permalink( 'shop' ) ),
			esc_html__( 'Ver el catálogo', 'zautoz' )
		);
	}
	echo '</section>';
}
