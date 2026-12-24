<?php
/**
 * Apoyo para tests/pago.spec.js: crea el cliente de prueba y borra lo que dejan las pruebas.
 *
 * Uso: php tests/apoyo/pago-datos.php crear | nombre | pendiente [CLIENTE] | pedido NUMERO | borrar
 * Solo toca pedidos y usuarios con el correo de prueba.
 *
 * @package Zautoz
 */

// phpcs:disable
'cli' === PHP_SAPI || exit;
$_SERVER['HTTP_HOST'] = 'zzexpress.test';
$_SERVER['REQUEST_SCHEME'] = 'http';
require dirname( __DIR__, 5 ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
add_filter( 'pre_wp_mail', '__return_true' );
const CORREO = 'prueba-zautoz@example.com';

$accion = $argv[1] ?? '';
if ( 'crear' === $accion ) {
	$id = email_exists( CORREO ) ?: wp_insert_user( array( 'user_login' => 'prueba-zautoz', 'user_pass' => wp_generate_password( 32 ), 'user_email' => CORREO, 'role' => 'customer' ) );
	update_user_meta( $id, 'billing_first_name', 'Carmen' );
	update_user_meta( $id, 'billing_country', 'US' );
	update_user_meta( $id, 'wc_rewards_points', 500 );
	$fin = time() + HOUR_IN_SECONDS;
	echo wp_json_encode( array( 'name' => LOGGED_IN_COOKIE, 'value' => rawurlencode( wp_generate_auth_cookie( $id, $fin, 'logged_in' ) ), 'id' => $id ) );
} elseif ( 'nombre' === $accion ) {
	// WooCommerce limpia el nombre al guardar un pedido: se pone justo antes de probar el escape del tema.
	update_user_meta( email_exists( CORREO ), 'first_name', 'Carmen <img src=x>' );
} elseif ( 'pendiente' === $accion ) {
	$pedido = wc_create_order();
	$pedido->add_product( wc_get_product( 1216 ), 1 );
	$pedido->set_billing_email( CORREO );
	$pedido->set_customer_id( (int) ( $argv[2] ?? 0 ) );
	$pedido->calculate_totals();
	echo $pedido->get_checkout_payment_url();
} elseif ( 'pedido' === $accion ) {
	$pedido = wc_get_order( (int) $argv[2] );
	if ( ! $pedido || CORREO !== $pedido->get_billing_email() ) {
		exit( 1 );
	}
	echo wp_json_encode( array(
		'cedula' => $pedido->get_meta( '_billing_vat' ),
		'pais' => $pedido->get_billing_country(),
		'pago' => $pedido->get_payment_method(),
		'estado' => $pedido->get_status(),
		'total' => $pedido->get_total(),
		'cliente' => $pedido->get_customer_id(),
		'cedula_cliente' => get_user_meta( $pedido->get_customer_id(), 'billing_vat', true ),
		'nombres' => array_values( array_map( fn( $i ) => $i->get_name(), $pedido->get_items() ) ),
		'pagar' => $pedido->get_checkout_payment_url(),
	) );
} elseif ( 'borrar' === $accion ) {
	foreach ( wc_get_orders( array( 'billing_email' => CORREO, 'limit' => -1, 'status' => 'any' ) ) as $pedido ) {
		$pedido->update_status( 'cancelled' ); // Devuelve las existencias.
		$pedido->delete( true );
	}
	$id = email_exists( CORREO );
	if ( $id ) {
		if ( class_exists( 'WC_Rewards_DB' ) ) {
			$GLOBALS['wpdb']->delete( $GLOBALS['wpdb']->prefix . WC_Rewards_DB::TABLE_NAME, array( 'user_id' => $id ) );
		}
		wp_delete_user( $id );
	}
	global $wpdb;
	$wpdb->delete( "{$wpdb->prefix}wc_customer_lookup", array( 'email' => CORREO ) );
	echo 'borrado';
}
