<?php
/**
 * Contraste de los colores que elige cada tienda.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

/**
 * Luminancia relativa según WCAG.
 *
 * @param int[] $rgb Rojo, verde y azul de 0 a 255.
 */
function zautoz_luminance( array $rgb ): float {
	$linear = array_map(
		static function ( int $channel ): float {
			$value = $channel / 255;
			return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		},
		$rgb
	);

	return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

/**
 * Separa un color #rrggbb en rojo, verde y azul.
 *
 * @param string $hex Color ya saneado.
 * @return int[]
 */
function zautoz_rgb( string $hex ): array {
	return array_map( 'hexdec', str_split( ltrim( $hex, '#' ), 2 ) );
}

/**
 * Mezcla un color con blanco (255) o negro (0).
 *
 * @param int[] $rgb    Color.
 * @param int   $toward 255 o 0.
 * @param float $amount Parte de la mezcla, de 0 a 1.
 * @return int[]
 */
function zautoz_mix( array $rgb, int $toward, float $amount ): array {
	return array_map(
		static function ( int $channel ) use ( $toward, $amount ): int {
			$value = $channel + ( $toward - $channel ) * $amount;
			// Se redondea hacia el destino para avanzar siempre.
			return (int) ( $toward ? ceil( $value ) : floor( $value ) );
		},
		$rgb
	);
}

/**
 * Letra que mejor se lee sobre un color: el negro del tema o blanco.
 *
 * @param string $hex Color de fondo.
 */
function zautoz_text_color( string $hex ): string {
	// 0,0591 es la luminancia de #16181a más 0,05.
	$light = zautoz_luminance( zautoz_rgb( $hex ) ) + 0.05;

	return $light / 0.0591 >= 1.05 / $light ? '#16181a' : '#ffffff';
}

/**
 * Oscurece lo justo un color de botón: que se distinga del blanco de la página y que su letra se lea (4,5:1).
 *
 * @param string $hex Color #rrggbb ya saneado.
 */
function zautoz_readable_button( string $hex ): string {
	$rgb   = zautoz_rgb( $hex );
	$light = zautoz_luminance( $rgb );

	// 1,3:1 con el blanco equivale a L <= 0,757. Entre 0,183 y 0,217 ninguna letra llega a 4,5:1.
	while ( $light > 0.757 || ( $light > 0.183 && $light < 0.217 ) ) {
		$rgb   = zautoz_mix( $rgb, 0, 0.02 );
		$light = zautoz_luminance( $rgb );
	}

	return vsprintf( '#%02x%02x%02x', $rgb );
}

/**
 * Tono al pasar el ratón. Se aleja del color de la letra, así que no pierde contraste.
 *
 * @param string $hex Color del botón.
 */
function zautoz_hover_color( string $hex ): string {
	$rgb = zautoz_rgb( $hex );
	// Un color casi negro no se puede oscurecer más: se aclara.
	$lighten = '#ffffff' !== zautoz_text_color( $hex ) || zautoz_luminance( $rgb ) < 0.02;

	return vsprintf( '#%02x%02x%02x', zautoz_mix( $rgb, $lighten ? 255 : 0, 0.15 ) );
}

/**
 * Aclara un color hasta que se distinga sobre el negro del tema, #16181a (contraste de 3:1 o más).
 *
 * @param string $hex Color #rrggbb ya saneado.
 */
function zautoz_visible_on_black( string $hex ): string {
	$rgb = zautoz_rgb( $hex );

	// Contraste: (L + 0,05) / (0,009 + 0,05), donde 0,009 es la luminancia de #16181a. 3:1 equivale a L >= 0,1275.
	while ( zautoz_luminance( $rgb ) < 0.1275 ) {
		$rgb = zautoz_mix( $rgb, 255, 0.08 );
	}

	return vsprintf( '#%02x%02x%02x', $rgb );
}

/**
 * Aclara lo justo un color de botón para el modo oscuro: que se distinga de la página y que su letra se lea (4,5:1).
 *
 * @param string $hex Color #rrggbb ya saneado.
 */
function zautoz_button_on_dark( string $hex ): string {
	$rgb   = zautoz_rgb( $hex );
	$light = zautoz_luminance( $rgb );

	// L >= 0,15 da más de 2,5:1 sobre los fondos oscuros. Entre 0,183 y 0,217 ninguna letra llega a 4,5:1.
	while ( $light < 0.15 || ( $light > 0.183 && $light < 0.217 ) ) {
		$rgb   = zautoz_mix( $rgb, 255, 0.04 );
		$light = zautoz_luminance( $rgb );
	}

	return vsprintf( '#%02x%02x%02x', $rgb );
}
