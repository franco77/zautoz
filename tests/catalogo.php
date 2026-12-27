<?php
/**
 * Pruebas de títulos, medidas, filtros y consultas. Solo lee la base de datos.
 *
 * Uso: php tests/catalogo.php
 */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
$modo = $argv[1] ?? 'todo';
$_SERVER['HTTP_HOST']      = 'zzexpress.test';
$_SERVER['REQUEST_SCHEME'] = 'http';
$_SERVER['REQUEST_METHOD'] = 'GET';
if ( 'pagina' === $modo ) {
	parse_str( $argv[2], $_GET );
	$_SERVER['REQUEST_URI'] = '/?' . $argv[2];
}
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;

if ( 'pagina' === $modo ) {
	// Una página del catálogo en su propio proceso: resultados, consultas y puntos.
	add_filter( 'loop_shop_per_page', static fn() => (int) $argv[3], 99 );
	add_filter( 'pre_option_wc_rewards_show_loop_products', static fn() => $argv[4] ?? 'yes' );
	set_error_handler( static function ( $n, $m, $f ) use ( &$avisos ) { if ( str_contains( $f, 'zautoz' ) ) { $avisos[] = $m; } return false; } );
	wp( 'post_type=product&' . $argv[2] );
	$antes = $wpdb->num_queries;
	ob_start();
	wc_get_template( 'archive-product.php' );
	$html = ob_get_clean();
	echo wp_json_encode( array(
		'total' => (int) $GLOBALS['wp_query']->found_posts, 'consultas' => $wpdb->num_queries - $antes, 'error' => $wpdb->last_error,
		'puntos' => substr_count( $html, 'wc-rewards-points-text' ), 'tarjetas' => substr_count( $html, '<div class="tarjeta__pie"' ), 'ataque' => str_contains( $html, '<script>x' ),
		'marcas' => array_column( zautoz_brand_options(), 'total', 'slug' ), 'avisos' => $avisos ?? array(),
	) );
	exit;
}

$fallos = 0;
$ok     = static function ( string $que, $da, $espera ) use ( &$fallos ) {
	$bien    = $da === $espera;
	$fallos += $bien ? 0 : 1;
	echo ( $bien ? 'OK    ' : 'FALLA ' ) . $que . ( $bien ? '' : ': ' . wp_json_encode( $da ) . ' en vez de ' . wp_json_encode( $espera ) ) . "\n";
};

foreach ( array(
	'CAUCHO 90/90-18 TL DE PISTA TIMSUN' => 'Caucho 90/90-18 TL de Pista Timsun',
	'Ya está bien ABC'                   => 'Ya está bien ABC',
	'CONDENSADOR A/A &#8211; MUÑON'      => 'Condensador A/A &#8211; Muñon',
	'ACEITE SAE 20W-50 API SN DKIG'      => 'Aceite SAE 20W-50 API SN DKIG',
	'<SCRIPT>'                           => '<Script>',
	''                                   => '',
) as $de => $a ) {
	$ok( "título «{$de}»", zautoz_soften( $de ), $a );
}
foreach ( array(
	'CAUCHO 90-90-18 TT' => '90/90-18', 'CAUCHO 275-18 TT' => '2.75-18', 'TRIPA 130*70*13' => '130/70-13', 'CAUCHO 195/70R/14' => '195/70 R14',
	'CAUCHO 31X10.5R15' => '31x10.5 R15', 'Caucho 31x10.50 R15' => '31x10.50 R15', 'Caucho 90.90-18 TT' => '90/90-18', 'Caucho 110.90.16 TT' => '110/90-16', 'Caucho 90/90/-18 TT' => '90/90-18', 'Caucho Cross 80-100x21' => '80/100-21', 'Caucho 5-00-12TT' => '5.00-12', 'Caucho 4.10-18 TT DS-33' => '4.10-18', 'Caucho 3.50-10 TL' => '3.50-10', 'ACEITE 20W50' => '20W-50', 'FILTRO AIRE 01-04 7MA' => '', 'RADIADOR 90/90-18' => '', 'CAUCHO' => '',
) as $de => $a ) {
	$ok( "medida «{$de}»", zautoz_measure( $de ), $a );
}
$ok( 'icono según la primera palabra', zautoz_kind_icon( 'CONDENSADOR A/A CON FILTRO' ), 'radiador' );
foreach ( array( '12,50' => 12.5, '-1' => null, '1e9' => null, "1' OR 1" => null, '' => null ) as $de => $a ) {
	$ok( "precio «{$de}»", zautoz_price_value( (string) $de ), $a );
}

$casos = array(
	'base'     => array( '', 12 ),
	'doble'    => array( '', 24 ),
	'sin'      => array( '', 12, 'no' ),
	'marca'    => array( 'marca[]=timsun', 12 ),
	'dos'      => array( 'marca[]=timsun&marca[]=valvoline', 12 ),
	'precio'   => array( 'precio_min=10&precio_max=20', 12 ),
	'reves'    => array( 'precio_min=20&precio_max=10', 12 ),
	'junto'    => array( 's=caucho&marca[]=timsun&precio_max=60&orderby=price', 12 ),
	'ataque'   => array( "marca[]=1')+OR+1=1--&marca[][x]=y&precio_min=1'+OR+1&precio_max[]=5&orderby=<script>x", 12 ),
	'busqueda' => array( 's=%22><script>x</script>', 12 ),
);
$procesos = array();
foreach ( $casos as $nombre => $caso ) {
	$procesos[ $nombre ] = proc_open( array_merge( array( PHP_BINARY, __FILE__, 'pagina' ), array_map( 'strval', $caso ) ), array( 1 => array( 'file', $tmp = tempnam( sys_get_temp_dir(), 'zau' ), 'w' ), 2 => array( 'file', 'NUL', 'w' ) ), $tubos );
	$salidas[ $nombre ]  = $tmp;
	if ( 0 === count( $procesos ) % 4 ) {
		array_map( 'proc_close', $procesos );
		$procesos = array();
	}
}
array_map( 'proc_close', $procesos );
foreach ( $salidas as $nombre => $tmp ) {
	$texto        = file_get_contents( $tmp );
	$r[ $nombre ] = json_decode( substr( $texto, (int) strpos( $texto, '{"total"' ) ), true );
	unlink( $tmp );
	$ok( "{$nombre}: sin errores", array( $r[ $nombre ]['error'] ?? 'no respondió', $r[ $nombre ]['avisos'] ?? null, $r[ $nombre ]['ataque'] ?? null ), array( '', array(), false ) );
}

// Se compara con una cuenta independiente, hecha con SQL directo.
$tabla  = $wpdb->prefix . 'wc_product_meta_lookup';
$cuenta = static fn( string $donde ): int => (int) $wpdb->get_var( "SELECT COUNT( DISTINCT l.product_id ) FROM {$tabla} l JOIN {$wpdb->posts} p ON p.ID = l.product_id AND p.post_status = 'publish' AND p.post_type = 'product' LEFT JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID LEFT JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy = 'product_brand' LEFT JOIN {$wpdb->terms} t ON t.term_id = x.term_id WHERE l.stock_status = 'instock' AND {$donde}" );
$ok( 'marca: total', $r['marca']['total'], $cuenta( "t.slug = 'timsun'" ) );
$ok( 'dos marcas: total', $r['dos']['total'], $cuenta( "t.slug IN ('timsun','valvoline')" ) );
$ok( 'precio: total', $r['precio']['total'], $cuenta( 'l.min_price BETWEEN 10 AND 20' ) );
$ok( 'precio al revés: mismo total', $r['reves']['total'], $r['precio']['total'] );
$ok( 'todo junto: total', $r['junto']['total'], $cuenta( "t.slug = 'timsun' AND l.min_price <= 60 AND p.post_title LIKE '%caucho%'" ) );
$ok( 'conteo de la marca igual a su total', (int) $r['base']['marcas']['timsun'], $r['marca']['total'] );
$ok( 'elegir una marca no oculta las demás', count( $r['marca']['marcas'] ), count( $r['base']['marcas'] ) );
$ok( 'filtros maliciosos ignorados', $r['ataque']['total'], $r['base']['total'] );
$ok( 'puntos visibles', $r['base']['puntos'], 12 );
$ok( 'puntos ocultos', array( $r['sin']['puntos'], $r['sin']['tarjetas'] ), array( 0, 12 ) );
echo "Consultas: {$r['base']['consultas']} con 12 productos, {$r['doble']['consultas']} con 24\n";
$ok( 'las consultas no crecen con los productos', $r['doble']['consultas'] - $r['base']['consultas'] <= 3, true );

// Un producto sin marca ni código no imprime renglones vacíos, que dejarían un hueco.
$GLOBALS['product'] = new WC_Product_Simple();
$GLOBALS['product']->set_name( 'Abrazadera de acero' );
ob_start();
zautoz_product_reference();
zautoz_card_reference();
$ok( 'sin marca ni código no hay renglón', ob_get_clean(), '' );
$GLOBALS['product']->set_sku( 'AB-12' );
ob_start();
zautoz_card_reference();
$ok( 'solo con código no hay marca vacía', ob_get_clean(), '<p class="tarjeta__datos"><span>Cód. AB-12</span></p>' );

echo $fallos ? "\n{$fallos} fallos\n" : "\nTodo correcto\n";
exit( $fallos ? 1 : 0 );
