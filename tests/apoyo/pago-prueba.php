<?php
/**
 * Apoyo para tests/pago.spec.js. No es parte del tema.
 *
 * Se copia a wp-content/mu-plugins solo mientras duran las pruebas y luego se borra.
 * Con la cookie zautoz_prueba activa las tres formas de pago, sin tocar los ajustes.
 * Mientras está instalado no sale ningún correo.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'pre_wp_mail', '__return_true' );

if ( isset( $_COOKIE['zautoz_prueba'] ) ) {
	$zautoz_formas = array(
		'cod'    => array( 'Pago en tienda', 'Pagas al retirar tu pedido.' ),
		'bacs'   => array( 'Transferencia bancaria', 'Verás los datos de la cuenta al confirmar.' ),
		'cheque' => array( 'Cheque', 'Verás las instrucciones al confirmar.' ),
	);
	foreach ( $zautoz_formas as $zautoz_id => $zautoz_textos ) {
		$zautoz_ajustes = static fn() => array(
			'enabled'      => 'yes',
			'title'        => $zautoz_textos[0],
			'description'  => $zautoz_textos[1],
			'instructions' => $zautoz_textos[1],
		);
		add_filter( "pre_option_woocommerce_{$zautoz_id}_settings", $zautoz_ajustes );
	}

}
