<?php
/**
 * Mi cuenta, con los hooks de WooCommerce y sin sobrescribir sus plantillas.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_account_menu_items', 'zautoz_account_menu', 99 );
add_filter( 'the_title', 'zautoz_account_title', 20, 2 );
add_filter( 'woocommerce_endpoint_edit-account_title', 'zautoz_account_details_title' );
add_filter( 'gettext_woocommerce', 'zautoz_account_missing_texts', 10, 2 );
add_action( 'woocommerce_my_account_my_orders_column_order-status', 'zautoz_order_status' );
add_action( 'woocommerce_my_account_my_orders_column_order-total', 'zautoz_order_total_cell' );

// El menú lleva iconos y ayuda; el resumen sustituye al texto de bienvenida.
remove_action( 'woocommerce_account_navigation', 'woocommerce_account_navigation' );
add_action( 'woocommerce_account_navigation', 'zautoz_account_navigation' );
remove_action( 'woocommerce_account_content', 'woocommerce_account_content' );
add_action( 'woocommerce_account_content', 'zautoz_account_content' );

/**
 * Secciones del menú: primero las compras, luego los datos y al final salir.
 *
 * Quita las que esta tienda no usa: descargas, y direcciones si solo hay retiro.
 *
 * @param array<string, string> $items Secciones.
 */
function zautoz_account_menu( $items ) {
	unset( $items['downloads'] );
	if ( zautoz_pickup_only() ) {
		unset( $items['edit-address'] );
	}
	if ( isset( $items['dashboard'] ) ) {
		$items['dashboard'] = __( 'Resumen', 'zautoz' );
	}
	if ( isset( $items['edit-account'] ) ) {
		$items['edit-account'] = zautoz_account_details_title();
	}

	$last = array_flip( array( 'edit-address', 'edit-account', 'customer-logout' ) );

	return array_diff_key( $items, $last ) + array_intersect_key( $items, $last );
}

/**
 * Nombre de la sección con los datos del cliente.
 */
function zautoz_account_details_title(): string {
	return __( 'Mis datos', 'zautoz' );
}

/**
 * Título de las secciones que añaden los plugins. WooCommerce solo cambia el de las suyas.
 *
 * @param string $title   Título.
 * @param int    $post_id Página.
 */
function zautoz_account_title( $title, $post_id = 0 ) {
	if ( ! in_the_loop() || ! is_main_query() || ! is_account_page() || ! is_user_logged_in() || wc_get_page_id( 'myaccount' ) !== (int) $post_id || is_wc_endpoint_url() ) {
		return $title;
	}

	global $wp;
	foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
		if ( 'dashboard' !== $endpoint && isset( $wp->query_vars[ $endpoint ] ) ) {
			return esc_html( $label );
		}
	}

	return $title;
}

/**
 * Textos de Mi cuenta que WooCommerce todavía no trae en español.
 *
 * @param string $translation Texto traducido.
 * @param string $text        Texto original.
 */
function zautoz_account_missing_texts( $translation, $text ) {
	if ( $translation !== $text || ! str_starts_with( $text, 'Confirm' ) || ! str_starts_with( determine_locale(), 'es' ) ) {
		return $translation;
	}

	$missing = array(
		'Confirm email address' => __( 'Confirmar correo', 'zautoz' ),
		'Confirm your email address to check for past orders and link them to your account.' => __( 'Confirma tu correo para buscar tus compras anteriores y verlas en tu cuenta.', 'zautoz' ),
	);

	return $missing[ $text ] ?? $translation;
}

/**
 * Menú de la cuenta, con las mismas clases y hooks que el de WooCommerce.
 */
function zautoz_account_navigation(): void {
	$icons = array(
		'dashboard'       => 'inicio',
		'orders'          => 'pedidos',
		'rewards-points'  => 'puntos',
		'zz-deseos'       => 'corazon',
		'wishlist'        => 'corazon',
		'edit-address'    => 'lugar',
		'edit-account'    => 'cuenta',
		'customer-logout' => 'salir',
	);

	echo '<div class="cuenta__lado">';
	do_action( 'woocommerce_before_account_navigation' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de WooCommerce.
	echo '<nav class="woocommerce-MyAccount-navigation" aria-label="' . esc_attr__( 'Páginas de tu cuenta', 'zautoz' ) . '"><ul>';
	foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
		echo '<li class="' . esc_attr( wc_get_account_menu_item_classes( $endpoint ) ) . '"><a href="' . esc_url( wc_get_account_endpoint_url( $endpoint ) ) . '"' . ( wc_is_current_account_menu_item( $endpoint ) ? ' aria-current="page"' : '' ) . '>';
		zautoz_icon( $icons[ $endpoint ] ?? 'escudo' );
		echo '<span>' . esc_html( $label ) . '</span></a></li>';
	}
	echo '</ul></nav>';
	do_action( 'woocommerce_after_account_navigation' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de WooCommerce.
	zautoz_account_help();
	echo '</div>';
}

/**
 * Ayuda bajo el menú: WhatsApp o, si no hay, el teléfono.
 */
function zautoz_account_help(): void {
	$chat  = zautoz_whatsapp_url( __( 'Hola, tengo una consulta sobre mi pedido:', 'zautoz' ) );
	$phone = zautoz_sucursal( 'telefono' );
	if ( '' === $chat && '' === $phone ) {
		return;
	}

	echo '<div class="cuenta__ayuda"><p>' . esc_html__( '¿Dudas con un pedido?', 'zautoz' ) . '</p><a href="' . esc_url( '' !== $chat ? $chat : zautoz_phone_url( $phone ) ) . '">';
	zautoz_icon( '' !== $chat ? 'chat' : 'telefono' );
	/* translators: %s: teléfono. */
	echo esc_html( '' !== $chat ? __( 'Escríbenos por WhatsApp', 'zautoz' ) : sprintf( __( 'Llama al %s', 'zautoz' ), $phone ) ) . '</a></div>';
}

/**
 * Contenido de la cuenta: el resumen del tema en la primera página y lo de siempre en las demás.
 */
function zautoz_account_content(): void {
	global $wp;

	foreach ( array_keys( $wp->query_vars ) as $key ) {
		if ( 'pagename' !== $key && has_action( "woocommerce_account_{$key}_endpoint" ) ) {
			woocommerce_account_content();
			return;
		}
	}

	$orders = wc_get_orders(
		array(
			'customer_id' => get_current_user_id(),
			'limit'       => 1,
			'type'        => 'shop_order',
			'status'      => array_keys( wc_get_order_statuses() ),
		)
	);

	zautoz_account_welcome();
	zautoz_account_figures();
	echo '<div class="cuenta__fila">';
	zautoz_account_last_order( $orders[0] ?? null );
	zautoz_account_pickup();
	echo '</div>';

	// El resumen de puntos ya sale en las cifras.
	remove_action( 'woocommerce_account_dashboard', array( 'WC_Rewards_My_Account', 'display_points_dashboard' ), 5 );
	do_action( 'woocommerce_account_dashboard' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de WooCommerce.
}

/**
 * Saludo.
 */
function zautoz_account_welcome(): void {
	$user = wp_get_current_user();
	$name = '' !== $user->first_name ? $user->first_name : $user->display_name;

	echo '<section class="cuenta__saludo"><div class="huella cuenta__huella" aria-hidden="true"></div><div>';
	/* translators: %s: nombre del cliente. */
	echo '<h2>' . esc_html( sprintf( __( 'Hola, %s', 'zautoz' ), $name ) ) . '</h2>';
	/* translators: %s: mes y año. */
	echo '<p>' . esc_html( sprintf( __( 'Cliente desde %s', 'zautoz' ), wp_date( 'F \d\e Y', (int) strtotime( $user->user_registered . ' UTC' ) ) ) ) . '</p></div>';
	echo '<a class="boton boton--blanco" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Seguir comprando', 'zautoz' ) . '</a></section>';
}

/**
 * Cifras que llevan a su sección. Solo salen las de los plugins activos.
 */
function zautoz_account_figures(): void {
	$user  = get_current_user_id();
	$items = wc_get_account_menu_items();
	$tiles = array();

	if ( isset( $items['orders'] ) ) {
		$open    = count(
			wc_get_orders(
				array(
					'customer_id' => $user,
					'status'      => array( 'pending', 'on-hold', 'processing' ),
					'type'        => 'shop_order',
					'limit'       => -1,
					'return'      => 'ids',
				)
			)
		);
		$tiles[] = array( 'orders', 'pedidos', $open, _n( 'pedido en curso', 'pedidos en curso', $open, 'zautoz' ), '' );
	}
	if ( isset( $items['rewards-points'] ) && is_callable( array( 'WC_Rewards_DB', 'get_user_points' ) ) ) {
		$points = (int) WC_Rewards_DB::get_user_points( $user );
		$value  = $points * (float) get_option( 'wc_rewards_point_value', 0.01 );
		/* translators: %s: importe. */
		$tiles[] = array( 'rewards-points', 'puntos', $points, _n( 'punto disponible', 'puntos disponibles', $points, 'zautoz' ), $value > 0 ? sprintf( __( 'Equivalen a %s', 'zautoz' ), zautoz_plain_text( wc_price( $value ) ) ) : '' );
	}
	if ( isset( $items['zz-deseos'] ) && function_exists( 'zz_deseos_list' ) ) {
		$saved   = count( zz_deseos_list( $user ) );
		$tiles[] = array( 'zz-deseos', 'corazon', $saved, _n( 'producto en tu lista de deseos', 'productos en tu lista de deseos', $saved, 'zautoz' ), '' );
	}
	if ( ! $tiles ) {
		return;
	}

	echo '<ul class="cuenta__cifras">';
	foreach ( $tiles as list( $endpoint, $icon, $number, $label, $note ) ) {
		echo '<li><a href="' . esc_url( wc_get_account_endpoint_url( $endpoint ) ) . '">';
		zautoz_icon( $icon );
		echo '<span><strong>' . esc_html( number_format_i18n( $number ) ) . '</strong> ' . esc_html( $label ) . ( '' === $note ? '' : ' <small>' . esc_html( $note ) . '</small>' ) . '</span></a></li>';
	}
	echo '</ul>';
}

/**
 * Último pedido del cliente.
 *
 * @param WC_Order|null $order Pedido, o nada si todavía no ha comprado.
 */
function zautoz_account_last_order( ?WC_Order $order ): void {
	echo '<section class="cuenta__caja ultimo-pedido"><h2>' . esc_html__( 'Tu último pedido', 'zautoz' ) . '</h2>';
	if ( ! $order ) {
		echo '<p>' . esc_html__( 'Todavía no has hecho ninguno. Cuando compres, verás aquí cómo va.', 'zautoz' ) . '</p>';
		echo '<p class="cuenta__acciones"><a class="button" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Ver el catálogo', 'zautoz' ) . '</a></p></section>';
		return;
	}

	echo '<p class="ultimo-pedido__datos"><strong>';
	/* translators: %s: número de pedido. */
	echo esc_html( sprintf( __( 'Pedido %s', 'zautoz' ), $order->get_order_number() ) ) . '</strong> ';
	zautoz_order_status( $order );
	echo ' <span>' . esc_html( wc_format_datetime( $order->get_date_created() ) ) . '</span></p>';

	$items = array_values( $order->get_items() );
	echo '<ul class="ultimo-pedido__productos">';
	foreach ( array_slice( $items, 0, 3 ) as $item ) {
		$product = $item->get_product();
		echo '<li>' . wp_kses_post( $product ? $product->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '' ) ) : wc_placeholder_img( 'woocommerce_gallery_thumbnail' ) );
		echo '<span>' . esc_html( zautoz_soften( zautoz_plain_text( $item->get_name() ) ) ) . '</span><span>× ' . esc_html( (string) $item->get_quantity() ) . '</span></li>';
	}
	echo '</ul>';
	$rest = count( $items ) - 3;
	if ( $rest > 0 ) {
		/* translators: %d: cantidad de productos. */
		echo '<p class="ultimo-pedido__resto">' . esc_html( sprintf( _n( 'y %d producto más', 'y %d productos más', $rest, 'zautoz' ), $rest ) ) . '</p>';
	}

	echo '<p class="ultimo-pedido__total"><span>' . esc_html__( 'Total', 'zautoz' ) . '</span> <strong>' . wp_kses_post( $order->get_formatted_order_total() ) . '</strong></p><p class="cuenta__acciones">';
	if ( $order->needs_payment() ) {
		echo '<a class="button pay" href="' . esc_url( $order->get_checkout_payment_url() ) . '">' . esc_html__( 'Pagar', 'zautoz' ) . '</a>';
	}
	echo '<a class="button" href="' . esc_url( $order->get_view_order_url() ) . '">' . esc_html__( 'Ver pedido', 'zautoz' ) . '</a>';
	echo '<a href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">' . esc_html__( 'Todos los pedidos', 'zautoz' ) . '</a></p></section>';
}

/**
 * Dónde se retiran los pedidos. No sale si la tienda hace envíos o no ha escrito su dirección.
 */
function zautoz_account_pickup(): void {
	$address = zautoz_sucursal( 'direccion' );
	if ( '' === $address || ! zautoz_pickup_only() ) {
		return;
	}

	$branch = zautoz_sucursal( 'nombre' );
	$hours  = zautoz_sucursal( 'horario' );

	echo '<section class="cuenta__caja cuenta__retiro"><h2>' . esc_html__( 'Retira en la tienda', 'zautoz' ) . '</h2>';
	/* translators: %s: nombre de la sucursal. */
	echo '<p>' . ( '' === $branch ? '' : '<strong>' . esc_html( sprintf( __( 'Sucursal %s', 'zautoz' ), $branch ) ) . '</strong><br>' ) . esc_html( $address ) . '</p>';
	if ( '' !== $hours ) {
		echo '<p>' . esc_html( $hours ) . '</p>';
	}
	echo '<p class="cuenta__acciones"><a class="button" href="' . esc_url( zautoz_map_url() ) . '">' . esc_html__( 'Cómo llegar', 'zautoz' ) . '</a></p></section>';
}

/**
 * Estado de un pedido, con su color.
 *
 * @param WC_Order $order Pedido.
 */
function zautoz_order_status( $order ): void {
	echo '<span class="estado estado--' . esc_attr( $order->get_status() ) . '">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</span>';
}

/**
 * Total y cantidad de productos en la lista de pedidos.
 *
 * @param WC_Order $order Pedido.
 */
function zautoz_order_total_cell( $order ): void {
	$count = $order->get_item_count() - $order->get_item_count_refunded();
	/* translators: %d: cantidad de productos. */
	echo '<strong>' . wp_kses_post( $order->get_formatted_order_total() ) . '</strong> <small>' . esc_html( sprintf( _n( '%d producto', '%d productos', $count, 'zautoz' ), $count ) ) . '</small>';
}
