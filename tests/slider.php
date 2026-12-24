<?php
/**
 * Pruebas del slider. Crea slides temporales al final de la lista y los borra.
 *
 * Uso: php tests/slider.php
 */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
$_SERVER['HTTP_HOST']      = 'zzexpress.test';
$_SERVER['REQUEST_SCHEME'] = 'http';
require dirname( __DIR__, 4 ) . '/wp-load.php';

$fallos = 0;
$ok     = static function ( $que, $da, $espera = true ) use ( &$fallos ) {
	$fallos += $da === $espera ? 0 : 1;
	echo ( $da === $espera ? 'OK    ' : 'FALLA ' ) . $que . ( $da === $espera ? '' : ' ' . wp_json_encode( $da ) ) . "\n";
};
$pinta  = static function ( array $slide ): string {
	ob_start();
	zautoz_slide( $slide, true );
	return ob_get_clean();
};
$dia    = static fn( string $cuando ): string => current_datetime()->modify( $cuando )->format( 'Y-m-d' );
$mal    = '"><script>x</script>';

// Datos.
$limpio = zautoz_sanitize_slide( array( 'diseno' => 'otro', 'texto' => $mal, 'boton' => array( 'x' ), 'enlace' => 'javascript:alert(1)', 'movil' => '-1 OR 1=1', 'hasta' => '2026-02-31' ) );
$ok( 'lo que no es válido queda vacío', array( $limpio['diseno'], $limpio['boton'], $limpio['enlace'], $limpio['movil'], $limpio['hasta'] ), array( 'claro', '', '', 0, '' ) );
$ok( 'admite enlaces internos y teléfonos', array( zautoz_sanitize_slide( array( 'enlace' => '/tienda/' ) )['enlace'], zautoz_sanitize_slide( array( 'enlace' => 'tel:+584240000000' ) )['enlace'] ), array( '/tienda/', 'tel:+584240000000' ) );
$html = $pinta( array( 'titulo' => $mal, 'texto' => $mal, 'boton' => $mal, 'enlace' => 'javascript:alert(1)', 'diseno' => 'claro', 'medidas' => false, 'movil' => 0, 'imagen' => 0 ) );
$ok( 'todo se escapa al mostrarlo', (bool) preg_match( '/<script|javascript:/', $html ), false );
$ok( 'sin enlace no hay botón', str_contains( $pinta( array( 'enlace' => '', 'titulo' => 'x', 'texto' => '', 'boton' => 'Ver', 'diseno' => 'claro', 'medidas' => false, 'movil' => 0, 'imagen' => 0 ) ), '<a' ), false );

// Fechas y orden, con slides de verdad.
$creados = array();
$crear   = static function ( string $titulo, array $datos, string $estado = 'publish' ) use ( &$creados ): int {
	$id        = wp_insert_post( array( 'post_type' => 'zautoz_slide', 'post_status' => $estado, 'post_title' => $titulo, 'menu_order' => 900 + count( $creados ) ) );
	$creados[] = $id;
	update_post_meta( $id, '_zautoz_slide', zautoz_sanitize_slide( $datos ) );
	return $id;
};
$todos   = static fn(): array => array_column( zautoz_slides(), 'titulo' );
try {
	$vence = $crear( 'zz vencido', array( 'hasta' => $dia( '-1 day' ) ) );
	$hoy   = $crear( 'zz hoy', array( 'hasta' => $dia( 'now' ) ) );
	$crear( 'zz borrador', array(), 'draft' );
	$ok( 'se ve hasta el último día; ni vencidos ni borradores', array_values( array_filter( $todos(), static fn( $t ) => str_starts_with( $t, 'zz' ) ) ), array( 'zz hoy' ) );
	zautoz_expire_slide( $vence );
	zautoz_expire_slide( $hoy );
	$ok( 'el vencido pasa a borrador y el de hoy sigue', array( get_post_status( $vence ), get_post_status( $hoy ) ), array( 'draft', 'publish' ) );

	// Guardado: permiso y nonce.
	$envia = static function ( int $usuario, string $nonce, array $datos ) use ( $hoy ): string {
		wp_set_current_user( $usuario );
		$_POST = array( 'zautoz_slide_nonce' => '' === $nonce ? 'malo' : wp_create_nonce( $nonce ), 'zautoz_slide' => wp_slash( $datos ) );
		zautoz_save_slide( $hoy );
		$_POST = array();
		return zautoz_slide_data( $hoy )['boton'];
	};
	$jefe  = (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
	$ok( 'sin nonce no guarda', $envia( $jefe, '', array( 'boton' => 'No' ) ), '' );
	$ok( 'sin permiso no guarda', $envia( 0, 'zautoz_slide_' . $hoy, array( 'boton' => 'No' ) ), '' );
	$ok( 'guarda comillas y barras tal cual', $envia( $jefe, 'zautoz_slide_' . $hoy, array( 'boton' => "D'Aceite \\ \"5W\"", 'hasta' => $dia( '+3 days' ) ) ), "D'Aceite \\ \"5W\"" );
	$ok( 'programa el final a medianoche', wp_date( 'Y-m-d H:i', (int) wp_next_scheduled( 'zautoz_slide_vence', array( $hoy ) ) ), $dia( '+4 days' ) . ' 00:00' );
	$envia( $jefe, 'zautoz_slide_' . $hoy, array( 'boton' => 'x' ) );
	$ok( 'sin fecha, quita el final', wp_next_scheduled( 'zautoz_slide_vence', array( $hoy ) ), false );

	$nuevo     = wp_insert_post( array( 'post_type' => 'zautoz_slide', 'post_status' => 'auto-draft', 'post_title' => 'zz nuevo' ) );
	$creados[] = $nuevo;
	$ok( 'el nuevo va al final', get_post_field( 'menu_order', $nuevo ) > get_post_field( 'menu_order', $hoy ) );

	$tipo = get_post_type_object( 'zautoz_slide' );
	$ok( 'no tiene página pública ni sale en la API', array( $tipo->publicly_queryable, $tipo->show_in_rest ), array( false, false ) );
	for ( $i = 0; $i < 8; $i++ ) {
		$crear( "zz {$i}", array() );
	}
	$ok( 'como mucho seis', count( $todos() ), ZAUTOZ_SLIDES_MAX );
} finally {
	foreach ( $creados as $id ) {
		wp_clear_scheduled_hook( 'zautoz_slide_vence', array( $id ) );
		wp_delete_post( $id, true );
	}
}

add_filter( 'posts_pre_query', '__return_empty_array' );
$sin = static function () {
	add_action( 'pre_get_posts', $quita = static fn( $q ) => $q->set( 'suppress_filters', false ) );
	$html = zautoz_block_slider( 7 );
	remove_action( 'pre_get_posts', $quita );
	return $html;
};
$html = $sin();
$ok( 'sin slides sale el buscador por medida, sin controles', array( str_contains( $html, 'class="medidas"' ), str_contains( $html, 'slider__mando' ) ), array( true, false ) );

exit( $fallos ? 1 : 0 );
