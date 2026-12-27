<?php
/**
 * Apoyo para tests/tarjetas.spec.js: cliente mayorista de prueba.
 *
 * Uso: php tests/apoyo/mayorista.php crear | borrar
 * Solo toca el usuario con el correo de prueba.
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
const CORREO = 'prueba-mayorista@example.com';

$id = email_exists( CORREO );
if ( 'crear' === ( $argv[1] ?? '' ) ) {
	$id = $id ?: wp_insert_user( array( 'user_login' => 'prueba-mayorista', 'user_pass' => wp_generate_password( 32 ), 'user_email' => CORREO, 'role' => 'customer' ) );
	update_user_meta( $id, '_wholesale_customer', '1' );
	echo wp_json_encode( array( 'name' => LOGGED_IN_COOKIE, 'value' => rawurlencode( wp_generate_auth_cookie( $id, time() + HOUR_IN_SECONDS, 'logged_in' ) ) ) );
} elseif ( 'borrar' === ( $argv[1] ?? '' ) && $id ) {
	wp_delete_user( $id );
}
