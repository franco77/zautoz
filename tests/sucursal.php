<?php
/**
 * Prueba los datos de la sucursal: php tests/sucursal.php
 *
 * Usa filtros en memoria; no escribe en la base de datos.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$_SERVER['HTTP_HOST']      = getenv( 'ZAUTOZ_HOST' ) ?: 'zzexpress.test';
$_SERVER['REQUEST_SCHEME'] = 'http';
require dirname( __DIR__, 4 ) . '/wp-load.php';

$fallos  = 0;
$probar  = static function ( string $que, bool $bien ) use ( &$fallos ): void {
	echo $bien ? 'OK    ' : 'FALLA ', $que, "\n";
	$fallos += $bien ? 0 : 1;
};
$con     = static function ( $datos, callable $hacer ) {
	$filtro = static fn() => $datos;
	add_filter( 'pre_option_zautoz_sucursal', $filtro );
	wp_clean_theme_json_cache();
	$resultado = $hacer();
	remove_filter( 'pre_option_zautoz_sucursal', $filtro );
	wp_clean_theme_json_cache();
	return $resultado;
};
$parte   = static function ( string $archivo ): string {
	ob_start();
	require get_theme_file_path( $archivo );
	return ob_get_clean();
};

$negro = array_column( wp_get_global_settings( array( 'color', 'palette', 'theme' ) ), 'color', 'slug' )['negro'];
$fondo = zautoz_luminance( array_map( 'hexdec', str_split( substr( $negro, 1 ), 2 ) ) );
foreach ( array( '#000000', '#0000ff', '#123', '#7a0000', '#19b5a5', '#ffffff', 'rojo', '' ) as $color ) {
	$final = $con( array( 'acento' => $color ), static fn() => zautoz_sucursal( 'acento' ) );
	$rgb   = array_map( 'hexdec', str_split( substr( $final, 1 ), 2 ) );
	$probar( "acento '{$color}' queda {$final}, visible sobre negro", ( zautoz_luminance( $rgb ) + 0.05 ) / ( $fondo + 0.05 ) >= 3 );
}
$probar( 'un color visible no se altera', '#a78bfa' === $con( array( 'acento' => '#a78bfa' ), static fn() => zautoz_sucursal( 'acento' ) ) );
$probar( 'el acento llega a la hoja de estilos', str_contains( $con( array( 'acento' => '#a78bfa' ), 'wp_get_global_stylesheet' ), '--wp--preset--color--acento: #a78bfa' ) );
$probar( 'el principal no cambia con el acento', str_contains( $con( array( 'acento' => '#a78bfa' ), 'wp_get_global_stylesheet' ), '--wp--preset--color--primario: #f47b20' ) );

$luz       = static fn( string $c ): float => zautoz_luminance( zautoz_rgb( $c ) ) + 0.05;
$contraste = static fn( string $a, string $b ): float => max( $luz( $a ), $luz( $b ) ) / min( $luz( $a ), $luz( $b ) );
// Una muestra de todo el espacio de color: cualquier elección debe dar botones legibles.
$peor   = array( 99, 99, 99, 99 );
$oscuro = array( 99, 99, 99 );
$tono = array( 0, 32, 64, 96, 112, 128, 144, 160, 192, 224, 255 );
foreach ( $tono as $r ) {
	foreach ( $tono as $g ) {
		foreach ( $tono as $b ) {
			$c     = zautoz_readable_button( sprintf( '#%02x%02x%02x', $r, $g, $b ) );
			$letra = zautoz_text_color( $c );
			$peor  = array_map( 'min', $peor, array( $contraste( $c, $letra ), $contraste( zautoz_hover_color( $c ), $letra ), $contraste( $c, '#ffffff' ), $contraste( zautoz_visible_on_black( $c ), $negro ) ) );
			$d      = zautoz_button_on_dark( $c );
			$letra  = zautoz_text_color( $d );
			$oscuro = array_map( 'min', $oscuro, array( $contraste( $d, $letra ), $contraste( zautoz_hover_color( $d ), $letra ), $contraste( $d, '#2a2e32' ) ) );
		}
	}
}
$probar( vsprintf( 'botón legible con 1331 colores: letra %.2f, ratón %.2f, sobre blanco %.2f, foco sobre negro %.2f', $peor ), $peor[0] >= 4.5 && $peor[1] >= 4.5 && $peor[2] >= 1.3 && $peor[3] >= 3 );
$probar( vsprintf( 'en modo oscuro con 1331 colores: letra %.2f, ratón %.2f, sobre el fondo %.2f', $oscuro ), $oscuro[0] >= 4.5 && $oscuro[1] >= 4.5 && $oscuro[2] >= 2.5 );
$probar( 'el naranja no cambia en modo oscuro', '#f47b20' === zautoz_button_on_dark( '#f47b20' ) );
$hoja = $con( array( 'primario' => '#1d4ed8' ), 'wp_get_global_stylesheet' );
$probar( 'el principal llega a la hoja de estilos con letra blanca', str_contains( $hoja, '--wp--preset--color--primario: #1d4ed8' ) && str_contains( $hoja, '--wp--custom--primario-texto: #ffffff' ) );
$hoja = $con( array(), 'wp_get_global_stylesheet' );
$probar( 'sin elegir nada: naranja con letra carbón', str_contains( $hoja, '--wp--preset--color--primario: #f47b20' ) && str_contains( $hoja, '--wp--custom--primario-texto: #16181a' ) );
$probar( 'un principal inválido vuelve al naranja', '#f47b20' === $con( array( 'primario' => 'red;}</style>' ), static fn() => zautoz_sucursal( 'primario' ) ) );

$probar( 'WhatsApp guarda solo dígitos', '584240000000' === zautoz_sanitize_whatsapp( '+58 (424) 000-0000' ) );
$probar( 'WhatsApp rechaza un número sin código de país', zautoz_validate_whatsapp( new WP_Error(), '0424 0000000' )->has_errors() );
$probar( 'WhatsApp acepta un número correcto', ! zautoz_validate_whatsapp( new WP_Error(), '58 424 0000000' )->has_errors() );
$probar( 'WhatsApp admite quedar vacío', ! zautoz_validate_whatsapp( new WP_Error(), '' )->has_errors() );
$probar( 'sin número no hay enlace', '' === $con( array(), 'zautoz_whatsapp_url' ) );

$oscuro = static function () use ( $parte ): string {
	ob_start();
	zautoz_dark_mode_script();
	return ob_get_clean() . $parte( 'header.php' ) . $parte( 'footer.php' );
};
$probar( 'modo oscuro apagado: ni botón ni script', ! preg_match( '/cambiar-tema|zautoz-tema/', $con( array(), $oscuro ) ) );
$probar( 'modo oscuro permitido: script y dos botones', 2 === substr_count( $con( array( 'oscuro' => '1' ), $oscuro ), 'class="cambiar-tema"' ) && str_contains( $con( array( 'oscuro' => '1' ), $oscuro ), 'zautoz-tema' ) );

$malo = '<script>alert(1)</script>" onx="';
$pie  = $con( array_fill_keys( array( 'nombre', 'telefono', 'telefono_2', 'horario', 'direccion', 'correo' ), $malo ), static fn() => $parte( 'footer.php' ) );
$cab  = $con( array( 'nombre' => $malo ), static fn() => $parte( 'header.php' ) );
$probar( 'encabezado y pie escapan los datos', ! str_contains( $pie . $cab, '<script>alert(1)' ) && str_contains( $cab, '&lt;script&gt;alert(1)' ) );
$tarjeta = static function (): string {
	ob_start();
	zautoz_contact_card();
	return ob_get_clean();
};
$salida = $con( array_fill_keys( array( 'nombre', 'telefono', 'horario', 'direccion', 'correo', 'mapa', 'whatsapp' ), $malo ), $tarjeta );
$probar( 'la tarjeta de contacto escapa los datos', ! str_contains( $salida, '<script>' ) && ! preg_match( '/<[^>]* onx=/', $salida ) );
$probar( 'la tarjeta sin datos no sale', '' === $con( array(), $tarjeta ) );
$salida = $con( array( 'correo' => 'tienda@example.com', 'direccion' => 'Calle 1', 'mapa' => 'https://maps.app.goo.gl/x' ), $tarjeta );
$probar( 'correo y mapa enlazan', str_contains( $salida, 'mailto:' ) && str_contains( $salida, 'https://maps.app.goo.gl/x' ) && ! str_contains( $salida, 'maps/search' ) );
$probar( 'sin enlace, el mapa busca la dirección', str_contains( $con( array( 'direccion' => 'Calle 1' ), 'zautoz_map_url' ), 'Calle%201' ) );
$probar( 'una opción dañada no rompe el tema', '' === $con( 'texto', static fn() => zautoz_sucursal( 'nombre' ) ) );

exit( $fallos ? 1 : 0 );
