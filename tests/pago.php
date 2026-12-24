<?php
/**
 * Pruebas del pago sin navegador. Uso: php tests/pago.php
 *
 * El caso con envío crea una zona dentro de una transacción que se deshace.
 *
 * @package Zautoz
 */

// phpcs:disable
'cli' === PHP_SAPI || exit;
$modo = $argv[1] ?? '';
if ( '' === $modo ) {
	$fallos = 0;
	foreach ( array( 'ninguno', 'local_pickup', 'flat_rate' ) as $caso ) {
		passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . $caso, $codigo );
		$fallos += $codigo;
	}
	exit( $fallos ? 1 : 0 );
}

$_SERVER['HTTP_HOST'] = 'zzexpress.test';
$_SERVER['REQUEST_SCHEME'] = 'http';
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
$mal = 0;
$ver = static function ( string $que, $da, $espera ) use ( &$mal, $modo ) {
	if ( $da !== $espera ) {
		++$mal;
		echo "MAL [$modo] $que: ", var_export( $da, true ), "\n";
	}
};

$wpdb->query( 'START TRANSACTION' );
register_shutdown_function( static fn() => $GLOBALS['wpdb']->query( 'ROLLBACK' ) );
if ( 'ninguno' !== $modo ) {
	( new WC_Shipping_Zone( 0 ) )->add_shipping_method( $modo );
}
WC()->frontend_includes();
wc_load_cart();

$retiro = 'flat_rate' !== $modo;
$campos = WC()->checkout()->get_checkout_fields();
$ver( 'solo retiro', zautoz_pickup_only(), $retiro );
$ver( 'cédula obligatoria', $campos['billing']['billing_vat']['required'], true );
$ver( 'teléfono obligatorio', $campos['billing']['billing_phone']['required'], true );
$ver( 'dirección', isset( $campos['billing']['billing_address_1'] ), ! $retiro );
$ver( 'notas', isset( $campos['order']['order_comments'] ), ! $retiro );
$ver( 'otra dirección', zautoz_needs_shipping_address( true ), ! $retiro );
if ( $retiro ) {
	$ver( 'campos', array_keys( $campos['billing'] ), array( 'billing_first_name', 'billing_last_name', 'billing_vat', 'billing_phone', 'billing_email', 'billing_country' ) );
	$ver( 'país vacío', zautoz_checkout_country( '' ), WC()->countries->get_base_country() );
	$ver( 'país no admitido', zautoz_checkout_country( 'US' ), WC()->countries->get_base_country() );
	$ver( 'país en lista', zautoz_checkout_country( array( 'VE' ) ), WC()->countries->get_base_country() );
	$ver( 'país admitido', zautoz_checkout_country( 'VE' ), 'VE' );
}

if ( 'ninguno' === $modo ) {
	foreach ( array( '12345678' => 'V12345678', 'v-12.345.678' => 'V12345678', ' J-12345678-9 ' => 'J123456789', '<script>' => 'SCRIPT' ) as $de => $a ) {
		$ver( "cédula $de", zautoz_normalize_document( (string) $de ), $a );
		if ( class_exists( 'ContigoPOS\Customers\CustomerService' ) ) {
			$ver( "igual que Contigo POS $de", ContigoPOS\Customers\CustomerService::with_letter( ContigoPOS\Customers\CustomerService::normalize_document( (string) $de ) ), $a );
		}
	}
	$ver( 'cédula en lista', zautoz_normalize_document( array( 'x' ) ), '' );
	foreach ( array( 'V12345678' => true, 'J123456789' => true, 'E8123456' => true, 'AB1234567' => true, 'V12' => false, 'SCRIPT' => false, 'V1234567890123456' => false, '' => true ) as $cedula => $vale ) {
		$errores = new WP_Error();
		zautoz_validate_document( array( 'billing_vat' => (string) $cedula ), $errores );
		$ver( "formato $cedula", ! $errores->has_errors(), $vale );
	}
	$pedido = new WC_Order();
	$pedido->set_billing_first_name( '<img src=x onerror=alert(1)>' );
	$pedido->update_meta_data( '_billing_vat', 'V12345678' );
	$ver( 'saludo escapado', str_contains( zautoz_received_text( 'x', $pedido ), '<img' ), false );
	$ver( 'correo de la tienda', zautoz_email_document( array(), true, $pedido )['billing_vat']['value'], 'V12345678' );
	$ver( 'correo del cliente', zautoz_email_document( array(), false, $pedido ), array() );
	$ver( 'nombre con enlace', zautoz_soften_link( '<a href="/FILTRO-X">FILTRO DE AIRE</a>' ), '<a href="/FILTRO-X">Filtro de Aire</a>' );
	$ver( 'nombre sin enlace', zautoz_soften_link( 'FILTRO DE AIRE' ), 'Filtro de Aire' );
}
echo $mal ? "$mal fallos [$modo]\n" : "OK [$modo]\n";
exit( $mal ? 1 : 0 );
