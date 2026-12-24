<?php
/**
 * Contraste del color de la sucursal.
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
 * Aclara un color hasta que se distinga sobre el negro del tema, #16181a (contraste de 3:1 o más).
 *
 * @param string $hex Color #rrggbb ya saneado.
 */
function zautoz_visible_on_black( string $hex ): string {
	$rgb = array_map( 'hexdec', str_split( ltrim( $hex, '#' ), 2 ) );

	// Contraste: (L + 0,05) / (0,009 + 0,05), donde 0,009 es la luminancia de #16181a. 3:1 equivale a L >= 0,1275.
	while ( zautoz_luminance( $rgb ) < 0.1275 ) {
		$rgb = array_map( static fn( int $channel ): int => (int) ceil( $channel + ( 255 - $channel ) * 0.08 ), $rgb );
	}

	return vsprintf( '#%02x%02x%02x', $rgb );
}
