<?php
/**
 * Apoyo para tests/ficha.spec.js: crea o borra tres valoraciones de prueba en el producto 593.
 *
 * Uso: php tests/apoyo/valoraciones.php crear | borrar. Solo borra las del correo de prueba.
 *
 * @package Zautoz
 */

// phpcs:disable
'cli' === PHP_SAPI || exit;
$_SERVER['HTTP_HOST'] = 'zzexpress.test';
$_SERVER['REQUEST_SCHEME'] = 'http';
require dirname( __DIR__, 5 ) . '/wp-load.php';
const CORREO = 'prueba-valoraciones@example.com';

foreach ( get_comments( array( 'author_email' => CORREO, 'status' => 'any', 'type' => 'review' ) ) as $una ) {
	wp_delete_comment( $una, true );
}
if ( 'crear' === ( $argv[1] ?? '' ) ) {
	foreach ( array( 'Carmen' => array( 5, 'Buen agarre en mojado y llegó a la medida exacta. Lo monté en un Aveo y sin problema.' ), 'José Luis' => array( 4, 'Buen caucho por el precio.' ), 'Ana' => array( 5, 'Lo retiré el mismo día. <script>x</script>' ) ) as $nombre => list( $nota, $texto ) ) {
		// Como el formulario: WordPress limpia el texto antes de guardarlo.
		$id = wp_insert_comment( wp_filter_comment( array( 'user_id' => 0, 'comment_agent' => '', 'comment_author_IP' => '127.0.0.1', 'comment_author_url' => '', 'comment_post_ID' => 593, 'comment_author' => $nombre, 'comment_author_email' => CORREO, 'comment_content' => $texto, 'comment_type' => 'review', 'comment_approved' => 1 ) ) );
		update_comment_meta( $id, 'rating', $nota );
	}
}
WC_Comments::clear_transients( 593 );
