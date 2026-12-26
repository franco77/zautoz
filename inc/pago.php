<?php
/**
 * Página de pago y confirmación del pedido, con los hooks de WooCommerce.
 *
 * Los datos del pedido los guarda WooCommerce. La cédula usa el mismo campo que
 * Contigo POS (billing_vat), así que se conserva al cambiar de tema.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'body_class', 'zautoz_paying_body_class' );
add_action( 'wp_enqueue_scripts', 'zautoz_checkout_scripts', 20 );

// Datos del cliente.
add_filter( 'woocommerce_checkout_fields', 'zautoz_checkout_fields', 20 );
add_filter( 'woocommerce_checkout_get_value', 'zautoz_checkout_value', 10, 2 );
add_filter( 'woocommerce_process_checkout_field_billing_country', 'zautoz_checkout_country' );
add_filter( 'woocommerce_process_checkout_field_billing_vat', 'zautoz_normalize_document' );
add_action( 'woocommerce_after_checkout_validation', 'zautoz_validate_document', 10, 2 );
add_action( 'woocommerce_checkout_process', 'zautoz_plain_field_names' );
add_filter( 'woocommerce_cart_needs_shipping_address', 'zautoz_needs_shipping_address' );
add_filter( 'woocommerce_admin_billing_fields', 'zautoz_admin_document' );
add_filter( 'woocommerce_email_order_meta_fields', 'zautoz_email_document', 10, 3 );

// Dos columnas: a la izquierda, datos, retiro y pago; a la derecha, el pedido y el botón.
remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', 20 );
add_action( 'woocommerce_checkout_before_customer_details', 'zautoz_checkout_main_start', 5 );
add_action( 'woocommerce_checkout_after_customer_details', 'zautoz_checkout_main_end', 50 );
add_action( 'woocommerce_checkout_before_order_review_heading', 'zautoz_checkout_summary_start', 50 );
add_action( 'woocommerce_checkout_after_order_review', 'zautoz_checkout_summary_end', 5 );
add_filter( 'woocommerce_order_button_text', 'zautoz_order_button_text' );
add_filter( 'woocommerce_order_button_html', 'zautoz_keep_order_button', 999 );

// Resumen del pedido.
add_action( 'woocommerce_review_order_before_cart_contents', 'zautoz_review_items_start' );
add_action( 'woocommerce_review_order_after_cart_contents', 'zautoz_review_items_end' );
add_action( 'woocommerce_review_order_before_order_total', 'zautoz_review_pickup_row' );

// Confirmación.
add_filter( 'woocommerce_thankyou_order_received_text', 'zautoz_received_text', 10, 2 );
add_action( 'woocommerce_thankyou', 'zautoz_received_pickup', 5 );

// Detalle del pedido, en la confirmación y en Mi cuenta.
add_action( 'woocommerce_order_details_before_order_table', 'zautoz_order_details_start' );
add_action( 'woocommerce_order_details_after_order_table', 'zautoz_order_details_end' );
add_action( 'woocommerce_after_order_details', 'zautoz_customer_details_start' );
add_action( 'woocommerce_order_details_after_customer_details', 'zautoz_customer_details_end' );

/**
 * Indica si el cliente está pagando. La confirmación del pedido ya no cuenta.
 */
function zautoz_is_paying(): bool {
	return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' );
}

/**
 * Marca la página de pago, que no lleva pie, y el carrito de las tiendas que solo ofrecen retiro.
 *
 * @param string[] $classes Clases del body.
 */
function zautoz_paying_body_class( $classes ) {
	if ( zautoz_is_paying() ) {
		$classes[] = 'pagando';
	}
	if ( is_cart() && zautoz_pickup_only() ) {
		$classes[] = 'solo-retiro';
	}

	return $classes;
}

/**
 * Indica si la tienda solo ofrece retiro: no hay ningún otro método de envío activo.
 *
 * Si una sucursal activa un envío en WooCommerce, vuelven los campos de dirección.
 */
function zautoz_pickup_only(): bool {
	static $only = null;

	if ( null !== $only ) {
		return $only;
	}

	$only = true;
	if ( ! wc_shipping_enabled() || 0 === wc_get_shipping_method_count( true ) ) {
		return $only;
	}

	$zones   = array_column( WC_Shipping_Zones::get_zones(), 'zone_id' );
	$zones[] = 0;
	foreach ( $zones as $zone_id ) {
		foreach ( ( new WC_Shipping_Zone( $zone_id ) )->get_shipping_methods( true ) as $method ) {
			if ( ! in_array( $method->id, array( 'local_pickup', 'pickup_location' ), true ) ) {
				$only = false;
				return $only;
			}
		}
	}

	return $only;
}

/**
 * Quita el selector de países, que sin direcciones no se usa.
 */
function zautoz_checkout_scripts(): void {
	if ( zautoz_is_paying() && zautoz_pickup_only() ) {
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
	}
}

/**
 * Pide solo lo necesario. Para retirar en tienda no hace falta la dirección.
 *
 * @param array<string, array<string, array<string, mixed>>> $fields Campos por grupo.
 */
function zautoz_checkout_fields( $fields ) {
	$fields['billing']['billing_vat'] = array(
		'label'             => __( 'Cédula o RIF', 'zautoz' ),
		'placeholder'       => 'V12345678',
		'required'          => true,
		'class'             => array( 'form-row-first' ),
		'priority'          => 22,
		'custom_attributes' => array( 'maxlength' => 20 ),
	);
	if ( isset( $fields['billing']['billing_phone'] ) ) {
		$fields['billing']['billing_phone'] = array_merge(
			$fields['billing']['billing_phone'],
			array(
				'required' => true,
				'class'    => array( 'form-row-last' ),
				'priority' => 24,
			)
		);
	}
	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['label']    = __( 'Correo electrónico', 'zautoz' );
		$fields['billing']['billing_email']['priority'] = 26;
	}

	if ( zautoz_pickup_only() ) {
		foreach ( array( 'company', 'address_1', 'address_2', 'city', 'state', 'postcode' ) as $name ) {
			unset( $fields['billing'][ "billing_{$name}" ] );
		}
		unset( $fields['order']['order_comments'] );

		// WooCommerce necesita el país para calcular el pedido.
		$fields['billing']['billing_country'] = array(
			'type'     => 'hidden',
			'required' => true,
			'class'    => array( 'campo-oculto' ),
			'priority' => 100,
		);
	}

	uasort( $fields['billing'], 'wc_checkout_fields_uasort_comparison' );

	return $fields;
}

/**
 * Valores iniciales que WooCommerce no resuelve bien en este formulario.
 *
 * @param mixed  $value Valor, o null para dejarlo en manos de WooCommerce.
 * @param string $name  Campo.
 */
function zautoz_checkout_value( $value, $name ) {
	if ( 'billing_country' === $name && zautoz_pickup_only() ) {
		return zautoz_checkout_country( WC()->customer ? WC()->customer->get_billing_country() : '' );
	}

	// A los clientes sin correo, Contigo POS les pone uno que no existe: aquí deben escribir el suyo.
	if ( 'billing_email' === $name && is_user_logged_in() ) {
		$user_id = get_current_user_id();
		if ( 'yes' === get_user_meta( $user_id, '_cpos_placeholder_email', true ) && '' === get_user_meta( $user_id, 'billing_email', true ) ) {
			return '';
		}
	}

	return $value;
}

/**
 * Sin campo visible, un país vacío o no admitido bloquearía el pedido: se usa el de la tienda.
 *
 * @param mixed $country País.
 */
function zautoz_checkout_country( $country ) {
	if ( ! zautoz_pickup_only() || ( is_string( $country ) && isset( WC()->countries->get_allowed_countries()[ $country ] ) ) ) {
		return $country;
	}

	return WC()->countries->get_base_country();
}

/**
 * Escribe la cédula como Contigo POS: "v-12.345.678" y "12345678" dan "V12345678".
 *
 * @param mixed $document Cédula o RIF.
 */
function zautoz_normalize_document( $document ): string {
	$document = strtoupper( (string) preg_replace( '/[^A-Za-z0-9]/', '', is_string( $document ) ? $document : '' ) );

	return ctype_digit( $document ) ? 'V' . $document : $document;
}

/**
 * Comprueba que la cédula tenga un formato posible. Admite RIF y pasaporte.
 *
 * @param array<string, mixed> $data   Datos ya limpios.
 * @param WP_Error             $errors Errores del formulario.
 */
function zautoz_validate_document( $data, $errors ): void {
	$document = (string) ( $data['billing_vat'] ?? '' );

	// Si está vacía, WooCommerce ya avisa.
	if ( '' !== $document && ! preg_match( '/^(?=(?:[A-Z]*\d){5})[A-Z0-9]{5,15}$/', $document ) ) {
		$errors->add( 'billing_vat_validation', __( '<strong>Cédula o RIF</strong> no es válido. Escríbelo como V12345678 o J123456789.', 'zautoz' ), array( 'id' => 'billing_vat' ) );
	}
}

/**
 * En los errores, los campos se llaman igual que en el formulario: "Nombre" y no "Facturación Nombre".
 */
function zautoz_plain_field_names(): void {
	add_filter(
		'gettext_with_context_woocommerce',
		static fn( $translation, $text, $context ) => 'checkout-validation' === $context && 'Billing %s' === $text ? '%s' : $translation,
		10,
		3
	);
}

/**
 * Sin envíos, no se pide otra dirección.
 *
 * @param bool $needs Si WooCommerce la pediría.
 */
function zautoz_needs_shipping_address( $needs ) {
	return $needs && ! zautoz_pickup_only();
}

/**
 * Muestra la cédula en la pantalla del pedido, donde también se puede corregir.
 *
 * @param array<string, array<string, mixed>> $fields Campos de facturación.
 */
function zautoz_admin_document( $fields ) {
	$fields['vat'] ??= array( 'label' => __( 'Cédula o RIF', 'zautoz' ) );

	return $fields;
}

/**
 * Añade la cédula al correo que recibe la tienda.
 *
 * @param array<string, array<string, string>> $fields        Datos del correo.
 * @param bool                                 $sent_to_admin Si el correo es para la tienda.
 * @param mixed                                $order         Pedido.
 */
function zautoz_email_document( $fields, $sent_to_admin, $order ) {
	$document = $sent_to_admin && $order instanceof WC_Order ? (string) $order->get_meta( '_billing_vat' ) : '';

	if ( '' !== $document ) {
		$fields['billing_vat'] = array(
			'label' => __( 'Cédula o RIF', 'zautoz' ),
			'value' => $document,
		);
	}

	return $fields;
}

/**
 * Abre la columna izquierda.
 */
function zautoz_checkout_main_start(): void {
	echo '<div class="pago__datos"><h2>' . esc_html__( 'Tus datos', 'zautoz' ) . '</h2>';
}

/**
 * Termina la columna izquierda: retiro en tienda y formas de pago.
 */
function zautoz_checkout_main_end(): void {
	if ( zautoz_pickup_only() ) {
		zautoz_pickup_box();
	}

	echo '<section class="pago__formas"><h2>' . esc_html__( 'Pago', 'zautoz' ) . '</h2>';
	woocommerce_checkout_payment();
	echo '</section></div>';
}

/**
 * Dónde y cuándo se retira el pedido, con los datos de la sucursal.
 */
function zautoz_pickup_box(): void {
	$name  = zautoz_sucursal( 'nombre' );
	$lines = array_filter( array( zautoz_sucursal( 'direccion' ), zautoz_sucursal( 'horario' ) ) );
	/* translators: %s: nombre de la sucursal. */
	$name = '' === $name ? get_bloginfo( 'name' ) : sprintf( __( 'Sucursal %s', 'zautoz' ), $name );

	echo '<section class="retiro"><h2>' . esc_html__( 'Retiro en tienda', 'zautoz' ) . '</h2><div class="retiro__caja">';
	zautoz_icon( 'tienda' );
	echo '<div><p><strong>' . esc_html( $name ) . '</strong></p>';
	foreach ( $lines as $line ) {
		echo '<p>' . esc_html( $line ) . '</p>';
	}
	echo '<p>' . esc_html__( 'Trae tu cédula y el número de pedido.', 'zautoz' ) . '</p></div></div></section>';
}

/**
 * Abre el resumen.
 */
function zautoz_checkout_summary_start(): void {
	echo '<aside class="resumen" aria-labelledby="resumen-titulo"><h2 id="resumen-titulo">' . esc_html__( 'Tu pedido', 'zautoz' ) . '</h2>';
}

/**
 * Cierra el resumen con el botón y el aviso de privacidad de la tienda.
 */
function zautoz_checkout_summary_end(): void {
	echo zautoz_order_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Botón de WooCommerce, igual que en su plantilla payment.php.
	wc_checkout_privacy_policy_text();
	echo '</aside>';
}

/**
 * Texto del botón.
 */
function zautoz_order_button_text(): string {
	return __( 'Confirmar pedido', 'zautoz' );
}

/**
 * Saca el botón de las formas de pago para ponerlo al final del resumen.
 *
 * @param string $html Botón de WooCommerce.
 */
function zautoz_keep_order_button( $html ): string {
	zautoz_order_button( (string) $html );

	return '';
}

/**
 * Guarda el botón, o lo devuelve si no recibe nada.
 *
 * @param string|null $html Botón.
 */
function zautoz_order_button( ?string $html = null ): string {
	static $button = '';

	if ( null !== $html ) {
		$button = $html;
	}

	return $button;
}

/**
 * Los nombres suavizados y las fotos se aplican solo a la lista del resumen.
 */
function zautoz_review_items_start(): void {
	add_filter( 'woocommerce_cart_item_name', 'zautoz_soften' );
	add_filter( 'woocommerce_checkout_cart_item_quantity', 'zautoz_review_quantity', 10, 2 );
}

/**
 * Deja de aplicarlos.
 */
function zautoz_review_items_end(): void {
	remove_filter( 'woocommerce_cart_item_name', 'zautoz_soften' );
	remove_filter( 'woocommerce_checkout_cart_item_quantity', 'zautoz_review_quantity', 10 );
}

/**
 * Cantidad en palabras y foto del producto.
 *
 * @param string               $html Cantidad de WooCommerce.
 * @param array<string, mixed> $item Línea del carrito.
 */
function zautoz_review_quantity( $html, $item ): string {
	ob_start();
	echo '<span class="pedido__foto" aria-hidden="true">';
	zautoz_product_photo( $item['data'], '4rem' );
	/* translators: %s: cantidad. */
	echo '</span><span class="pedido__cantidad">' . esc_html( sprintf( __( 'Cantidad: %s', 'zautoz' ), $item['quantity'] ) ) . '</span>';

	return (string) ob_get_clean();
}

/**
 * Dice que el retiro es gratis cuando WooCommerce no tiene envíos que mostrar.
 */
function zautoz_review_pickup_row(): void {
	if ( zautoz_pickup_only() && ! ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) ) {
		echo '<tr class="retiro-gratis"><th>' . esc_html__( 'Retiro en tienda', 'zautoz' ) . '</th><td>' . esc_html__( 'Gratis', 'zautoz' ) . '</td></tr>';
	}
}

/**
 * Mensaje de pedido recibido.
 *
 * @param string $text  Mensaje de WooCommerce, ya escapado.
 * @param mixed  $order Pedido, o false si no se puede mostrar.
 */
function zautoz_received_text( $text, $order ) {
	if ( ! $order instanceof WC_Order || '' === $order->get_billing_first_name() ) {
		return $text;
	}

	/* translators: %s: nombre del cliente. */
	return esc_html( sprintf( __( 'Gracias, %s. Guarda tu número de pedido.', 'zautoz' ), $order->get_billing_first_name() ) );
}

/**
 * Recuerda dónde retirar el pedido.
 *
 * @param int $order_id Pedido.
 */
function zautoz_received_pickup( $order_id ): void {
	$order = wc_get_order( $order_id );

	if ( $order instanceof WC_Order && ! $order->has_status( array( 'failed', 'cancelled' ) ) && zautoz_pickup_only() ) {
		zautoz_pickup_box();
	}
}

/**
 * Los cambios del detalle se aplican solo a su tabla: los correos y el pedido guardado no cambian.
 */
function zautoz_order_details_start(): void {
	add_filter( 'woocommerce_order_item_name', 'zautoz_soften_link' );
	add_filter( 'woocommerce_get_order_item_totals', 'zautoz_received_totals' );
}

/**
 * Deja de aplicarlos.
 */
function zautoz_order_details_end(): void {
	remove_filter( 'woocommerce_order_item_name', 'zautoz_soften_link' );
	remove_filter( 'woocommerce_get_order_item_totals', 'zautoz_received_totals' );
}

/**
 * Suaviza un nombre que puede venir dentro de un enlace.
 *
 * @param string $html Nombre del producto.
 */
function zautoz_soften_link( $html ): string {
	return (string) preg_replace_callback( '/(?:^|(?<=>))[^<>]+/', static fn( $part ) => zautoz_soften( $part[0] ), (string) $html );
}

/**
 * En la confirmación, la forma de pago ya está arriba.
 *
 * @param array<string, array<string, string>> $rows Totales.
 */
function zautoz_received_totals( $rows ) {
	if ( is_wc_endpoint_url( 'order-received' ) ) {
		unset( $rows['payment_method'] );
	}

	return $rows;
}

/**
 * Sin direcciones, el apartado del cliente se titula "Tus datos".
 */
function zautoz_customer_details_start(): void {
	if ( zautoz_pickup_only() ) {
		add_filter( 'gettext_woocommerce', 'zautoz_customer_details_title', 10, 2 );
	}
}

/**
 * Deja de aplicarlo.
 */
function zautoz_customer_details_end(): void {
	remove_filter( 'gettext_woocommerce', 'zautoz_customer_details_title', 10 );
}

/**
 * Cambia el título del apartado.
 *
 * @param string $translation Texto traducido.
 * @param string $text        Texto original.
 */
function zautoz_customer_details_title( $translation, $text ) {
	return 'Billing address' === $text ? __( 'Tus datos', 'zautoz' ) : $translation;
}
