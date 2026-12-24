<?php
/**
 * Pruebas de los bloques de la portada. No modifica productos ni páginas.
 *
 * Uso: php tests/portada.php
 */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
$_SERVER['HTTP_HOST']      = 'zzexpress.test';
$_SERVER['REQUEST_SCHEME'] = 'http';
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;

$fallos = 0;
$ok     = static function ( $que, $da, $espera = true ) use ( &$fallos ) {
	$fallos += $da === $espera ? 0 : 1;
	echo ( $da === $espera ? 'OK    ' : 'FALLA ' ) . $que . ( $da === $espera ? '' : ' ' . wp_json_encode( $da ) ) . "\n";
};
$pinta  = static fn( string $bloque, array $datos = array() ): string => render_block( array( 'blockName' => "zautoz/{$bloque}", 'attrs' => $datos, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
$mal    = '"><script>x</script>';

$ok( 'el título y las medidas se escapan', str_contains( $pinta( 'medidas', array( 'medidas' => $mal ) ) . $pinta( 'marcas', array( 'titulo' => $mal ) ), '<script>' ), false );
$ok( 'medidas escritas a mano', substr_count( $pinta( 'medidas', array( 'medidas' => '90/90-18, ,2.75-18' ) ), '<li>' ), 2 );
$ok( 'una categoría que no existe no muestra nada', $pinta( 'productos', array( 'categoria' => 'no-existe' ) ), '' );
// La tienda local no tiene ventas: se simula un solo más vendido. El resto debe salir de los recientes.
$buenos  = static fn( array $mas ): array => wc_get_products( array( 'status' => 'publish', 'visibility' => 'catalog', 'stock_status' => 'instock', 'return' => 'ids' ) + $mas );
$fijos   = $buenos( array( 'featured' => true, 'limit' => -1 ) );
$vendido = $buenos( array( 'featured' => false, 'orderby' => 'date', 'order' => 'ASC', 'limit' => 1 ) )[0];
$simula  = static fn() => array( 'version' => WC_Cache_Helper::get_transient_version( 'product' ), 'datos' => array( (string) $vendido ) );
add_filter( 'pre_transient_zautoz_vendidos', $simula );
preg_match_all( '/data-vista="(\d+)"/', $pinta( 'productos', array( 'cantidad' => count( $fijos ) + 2 ) ), $vistos );
remove_filter( 'pre_transient_zautoz_vendidos', $simula );
$ok( 'destacados: los agotados se completan, sin repetir', count( array_unique( $vistos[1] ) ), count( $fijos ) + 2 );
$ok( 'destacados: primero completa con el más vendido', (int) $vistos[1][ count( $fijos ) ], $vendido );
$ok( 'cantidad con límite', substr_count( $pinta( 'productos', array( 'mostrar' => 'recientes', 'cantidad' => 9999 ) ), 'class="tarjeta__pie"' ), 24 );
$ofertas = $pinta( 'productos', array( 'mostrar' => 'ofertas', 'cantidad' => 24 ) );
$ok( 'ofertas: solo rebajados disponibles', substr_count( $ofertas, 'class="tarjeta__pie"' ), (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_product_meta_lookup l JOIN {$wpdb->posts} p ON p.ID = l.product_id AND p.post_status = 'publish' WHERE onsale = 1 AND stock_status = 'instock'" ) );
$ok( 'sin agotados', str_contains( $ofertas . $pinta( 'productos' ), 'Agotado' ), false );
$ok( 'ofertas se repiten aunque ya salieran', '' !== $pinta( 'productos', array( 'mostrar' => 'ofertas' ) ) );
$promos = $pinta( 'promos' );
$ok( 'banners automáticos', substr_count( $promos, 'class="promo__boton"' ), 2 );
$ok( 'banners con foto y precio', array( substr_count( $promos, '<img' ), substr_count( $promos, 'promo__precio' ) ), array( 2, 2 ) );
$ok( 'banners escritos: escapa y omite lo que no existe', substr_count( $pinta( 'promos', array( 'productos' => 'no-existe, radiador' ) ), 'promo__boton' ), 1 );
$ok( 'banners: comodines y SQL no coinciden con todo', $pinta( 'promos', array( 'productos' => "%, _, ' OR 1=1 --, {$mal}" ) ), '' );
$desde = (float) $wpdb->get_var( "SELECT MIN(min_price) FROM {$wpdb->prefix}wc_product_meta_lookup l JOIN {$wpdb->posts} p ON p.ID = l.product_id AND p.post_status = 'publish' WHERE p.post_title LIKE 'radiador%' AND stock_status = 'instock' AND min_price > 0" );
$ok( 'banner: el precio es el más bajo disponible', str_contains( $pinta( 'promos', array( 'productos' => 'radiador' ) ), zautoz_plain_text( wc_price( $desde ) ) ) );
$uno = wc_get_product( $buenos( array( 'featured' => true, 'limit' => 1 ) )[0] );
foreach ( array( 'nombre' => mb_strtolower( $uno->get_name() ), 'código' => $uno->get_sku() ) as $por => $texto ) {
	$html = $pinta( 'promos', array( 'productos' => $texto ) );
	$ok( "banner de un producto por su {$por}", array( str_contains( $html, esc_url( $uno->get_permalink() ) ), str_contains( $html, 'Desde' ) ), array( true, false ) );
}
$ok( 'el aviso de lo que falta no sale en la tienda', str_contains( $pinta( 'promos', array( 'productos' => 'radiador, no-existe' ) ), 'No sale' ), false );
$semanas = array_map( static fn( int $s ): array => zautoz_weekly_types( array( 'a', 'b', 'c', 'd', 'e' ), 2, $s ), array( 0, 1, 2, 53 ) );
$ok( 'banners: rotan y dan la vuelta', $semanas, array( array( 'a', 'b' ), array( 'c', 'd' ), array( 'e', 'a' ), array( 'b', 'c' ) ) );
$ok( 'plurales', array_map( 'zautoz_plural_type', array( 'radiador', 'filtro de aceite', 'luz', 'pastillas', 'tensión' ) ), array( 'Radiadores', 'Filtros de aceite', 'Luces', 'Pastillas', 'Tensiones' ) );
$sin_datos = static fn() => array();
add_filter( 'pre_option_zautoz_sucursal', $sin_datos );
$ok( 'ayuda sin teléfono ni WhatsApp: solo el formulario', array( substr_count( $pinta( 'ayuda' ), 'class="boton ' ), str_contains( $pinta( 'ayuda' ), (string) get_permalink( zautoz_contact_page() ) ) ), array( 1, true ) );
remove_filter( 'pre_option_zautoz_sucursal', $sin_datos );
$solo_tel = static fn() => array( 'telefono' => '0424-0000000' );
add_filter( 'pre_option_zautoz_sucursal', $solo_tel );
$ok( 'ayuda sin WhatsApp: llamar', str_contains( $pinta( 'ayuda' ), 'tel:04240000000' ) );
remove_filter( 'pre_option_zautoz_sucursal', $solo_tel );
$ok( 'ayuda: textos propios, escapados', array( str_contains( $pinta( 'ayuda', array( 'pregunta' => 'Hola', 'texto' => $mal ) ), '<h2>Hola</h2>' ), str_contains( $pinta( 'ayuda', array( 'texto' => $mal ) ), '<script>' ) ), array( true, false ) );
add_filter( 'pre_option_zautoz_sucursal', static fn() => array( 'whatsapp' => '584240000000' ) );
$ok( 'ayuda visible con WhatsApp', str_contains( $pinta( 'ayuda' ), 'https://wa.me/584240000000' ) );

$marcas = $pinta( 'marcas' );
$mayor  = zautoz_common_brands()[0];
$ok( 'marcas: dice cuántos productos disponibles hay', str_contains( $marcas, ">{$mayor['nombre']}</strong><span>" . number_format_i18n( (int) $mayor['total'] ) . ' productos' ) );
$foto = (int) wc_get_product( $fijos[0] )->get_image_id();
$logo = static fn( $valor, $id, $clave ) => 'thumbnail_id' === $clave && (int) $mayor['id'] === (int) $id ? $foto : $valor;
add_filter( 'get_term_metadata', $logo, 10, 3 );
$ok( 'marcas: con logo, sale el logo con su nombre', (bool) preg_match( '/<img[^>]*alt="' . preg_quote( $mayor['nombre'], '/' ) . '"/', $pinta( 'marcas' ) ) );
remove_filter( 'get_term_metadata', $logo, 10 );
$pinta( 'marcas' );
$pinta( 'medidas' );
$antes = $wpdb->num_queries;
$pinta( 'marcas' );
$pinta( 'medidas' );
$ok( 'marcas y medidas no repiten sus consultas', $wpdb->num_queries - $antes <= 2 );
exit( $fallos ? 1 : 0 );
