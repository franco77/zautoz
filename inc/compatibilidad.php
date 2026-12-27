<?php
/**
 * Ajustes para plugins que dibujan partes de la página por su cuenta.
 *
 * No cambia ninguno de esos plugins ni sus datos: al usar otro tema, vuelven a su aspecto de siempre.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

// Cabeceras de Elementor: la cabecera y el pie son los del tema.
add_filter( 'hfe_header_enabled', '__return_false' );
add_filter( 'hfe_footer_enabled', '__return_false' );
add_filter( 'hfe_before_footer_enabled', '__return_false' );

// WPC: el tema trae su vista rápida; el botón de deseos es un corazón sobre la foto.
add_filter( 'woosq_button_position', '__return_empty_string' );
add_filter( 'woosc_button_position_archive', '__return_empty_string' );
add_filter( 'woosc_button_position_single', '__return_empty_string' );
add_filter( 'woocommerce_account_menu_items', 'zautoz_account_without_compare', 100 );

add_filter( 'woocommerce_available_payment_gateways', 'zautoz_web_gateways' );

add_action( 'init', 'zautoz_replace_bcv_boxes', 20 );
add_action( 'wp_enqueue_scripts', 'zautoz_enqueue_compatibility', 20 );

/**
 * Quita la comparación del menú de la cuenta: en la tienda no hay botones para comparar.
 *
 * @param array<string, string> $items Secciones de la cuenta.
 */
function zautoz_account_without_compare( $items ) {
	if ( class_exists( 'WPCleverWoosc' ) ) {
		unset( $items['compare'] );
	}

	return $items;
}

/**
 * Deja fuera del pago por internet los cobros de la caja de YITH POS. En la caja no cambia nada.
 *
 * @param array<string, WC_Payment_Gateway> $gateways Formas de pago.
 */
function zautoz_web_gateways( $gateways ) {
	if ( is_checkout() && ! wp_is_serving_rest_request() ) {
		unset( $gateways['yith_pos_cash_gateway'], $gateways['yith_pos_chip_pin_gateway'] );
	}

	return $gateways;
}

/**
 * Cambia los recuadros del conversor de bolívares, que repiten los totales, por una línea con la tasa.
 */
function zautoz_replace_bcv_boxes(): void {
	global $wp_filter;

	if ( ! class_exists( 'WC_BCV_Converter' ) || ! function_exists( 'bcv_get_current_rate' ) || ! function_exists( 'bcv_format_ves_price' ) ) {
		return;
	}

	$boxes = array(
		'woocommerce_cart_totals_after_order_total'  => 'add_conversion_summary',
		'woocommerce_review_order_after_order_total' => 'add_conversion_summary',
		'woocommerce_checkout_order_review'          => 'add_checkout_conversion_info',
		'woocommerce_checkout_after_order_review'    => 'add_checkout_conversion_summary',
	);

	foreach ( $boxes as $hook => $method ) {
		// El plugin no guarda su objeto en ningún sitio público: hay que buscarlo entre los enganchados.
		foreach ( isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ]->callbacks : array() as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'];
				if ( is_array( $function ) && $function[0] instanceof WC_BCV_Converter && $method === $function[1] ) {
					remove_action( $hook, $function, $priority );
				}
			}
		}
	}

	add_action( 'woocommerce_cart_totals_after_order_total', 'zautoz_bcv_rate_row' );
	add_action( 'woocommerce_review_order_after_order_total', 'zautoz_bcv_rate_row' );
}

/**
 * Línea con la tasa usada, debajo del total.
 */
function zautoz_bcv_rate_row(): void {
	$rate = bcv_is_conversion_enabled() ? (float) bcv_get_current_rate() : 0.0;

	if ( $rate > 0 ) {
		echo '<tr class="tasa-bcv"><th>' . esc_html__( 'Tasa del BCV', 'zautoz' ) . '</th><td>' . esc_html( bcv_format_ves_price( $rate ) ) . '</td></tr>';
	}
}

/**
 * Dirección de la lista de deseos de WPC, o vacío si el plugin no está.
 */
function zautoz_wpc_wishlist_url(): string {
	return is_callable( array( 'WPCleverWoosw', 'get_url' ) ) ? (string) WPCleverWoosw::get_url() : '';
}

/**
 * Carga los estilos de estos plugins solo si alguno está activo.
 */
function zautoz_enqueue_compatibility(): void {
	if ( class_exists( 'WC_BCV_Converter' ) || class_exists( 'WPCleverWoosw' ) ) {
		zautoz_enqueue_style( 'compatibilidad', array( 'zautoz-base' ) );
	}
}
