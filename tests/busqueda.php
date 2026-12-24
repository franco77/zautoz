<?php
/**
 * Prueba la búsqueda con el catálogo real: php tests/busqueda.php
 *
 * Solo lee.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$_SERVER['HTTP_HOST']      = getenv( 'ZAUTOZ_HOST' ) ?: 'zzexpress.test';
$_SERVER['REQUEST_SCHEME'] = 'http';
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;

$fallos = 0;
$probar = static function ( string $que, bool $bien, string $extra = '' ) use ( &$fallos ): void {
	echo $bien ? 'OK    ' : 'FALLA ', $que, $extra ? "  [{$extra}]" : '', "\n";
	$fallos += $bien ? 0 : 1;
};
$buscar = static function ( string $texto ): array {
	$q = new WP_Query( array( 'post_type' => 'product', 'post_status' => 'publish', 's' => $texto, 'posts_per_page' => -1, 'fields' => 'ids', 'zautoz_busqueda' => true ) );
	return $q->posts;
};

$iguales = array(
	array( '90/90-18', '90-90-18', '90/90/18', '90 / 90 - 18' ),
	array( '2.75-18', '2.75/18', '2.75 - 18' ),
	array( '185/65R14', '185/65/14', '185/65 R14', '185/65-14' ),
	array( '20W-50', '20W50', '20w50' ),
);
foreach ( $iguales as $formas ) {
	// Los títulos que contienen la medida deben ser los mismos con cualquier forma de escribirla.
	$listas = array_map(
		static function ( string $forma ) use ( $buscar ): array {
			$patron = '/' . zautoz_measure_pattern( zautoz_search_words( $forma )[0] ) . '/i';
			$patron = str_replace( '[-/. ]', '[-\/. ]', $patron );
			$ids    = array_filter( $buscar( $forma ), static fn( $id ) => 1 === preg_match( $patron, get_post_field( 'post_title', $id, 'raw' ) ) );
			sort( $ids );
			return $ids;
		},
		$formas
	);
	$probar( implode( ' = ', $formas ), $listas[0] && 1 === count( array_unique( array_map( 'wp_json_encode', $listas ) ) ), implode( '/', array_map( 'count', $listas ) ) );
}

$fallidos = 0;
$muestra  = $wpdb->get_results( "SELECT product_id, sku FROM {$wpdb->prefix}wc_product_meta_lookup l JOIN {$wpdb->posts} p ON p.ID = l.product_id AND p.post_status = 'publish' WHERE sku <> '' AND product_id % 9 = 0" );
foreach ( $muestra as $fila ) {
	$ids       = $buscar( $fila->sku );
	$fallidos += isset( $ids[0] ) && wc_get_product( $ids[0] )->get_sku() === $fila->sku ? 0 : 1;
}
$probar( 'el código exacto sale primero', 0 === $fallidos, count( $muestra ) . ' códigos' );
$probar( 'exige todas las palabras', count( $buscar( 'tripa megazuki' ) ) < count( $buscar( 'megazuki' ) ) );
$probar( '110/90-16 no trae 110/90-160 ni otra medida', array() === array_filter( $buscar( '110/90-16' ), static fn( $id ) => ! preg_match( '~110\W*90\W*16(?!\d)~', get_post_field( 'post_title', $id, 'raw' ) . get_post_field( 'post_content', $id, 'raw' ) . get_post_field( 'post_excerpt', $id, 'raw' ) ) ) );

$total = (int) wp_count_posts( 'product' )->publish;
foreach ( array( "' OR 1=1 -- ", '%', '_', '\\', "x') UNION SELECT 1#", '90/90-18[' ) as $malo ) {
	// WordPress descarta una barra invertida suelta: equivale a no buscar nada.
	$wpdb->last_error = '';
	$cuantos          = count( $buscar( $malo ) );
	$probar( "entrada rara: {$malo}", '' === $wpdb->last_error && ( $cuantos < $total || '\\' === $malo ), (string) $cuantos );
}

$pedir = static function ( string $q ): WP_REST_Response {
	$r = new WP_REST_Request( 'GET', '/zautoz/v1/buscar' );
	$r->set_param( 'q', $q );
	return rest_do_request( $r );
};
$pedir( 'aceite' );
wp_cache_flush_runtime();
$antes  = $wpdb->num_queries;
$inicio = microtime( true );
$datos  = $pedir( 'caucho' )->get_data();
$probar( 'sugerencias sin consultas por producto', $wpdb->num_queries - $antes <= 16, ( $wpdb->num_queries - $antes ) . ' consultas, ' . round( ( microtime( true ) - $inicio ) * 1000 ) . ' ms' );
$probar( 'devuelve 6 como máximo', 6 === count( $datos['productos'] ) );
$probar( 'no expone datos internos', array( 'nombre', 'url', 'codigo', 'precio', 'imagen', 'disponible' ) === array_keys( $datos['productos'][0] ) );
$probar( 'rechaza textos muy cortos y muy largos', 400 === $pedir( 'a' )->get_status() && 400 === $pedir( str_repeat( 'a', 81 ) )->get_status() );
if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
	$probar( 'respeta ocultar agotados', ! in_array( false, array_column( $datos['productos'], 'disponible' ), true ) );
}

exit( $fallos ? 1 : 0 );
