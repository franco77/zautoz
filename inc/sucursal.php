<?php
/**
 * Datos de la sucursal.
 *
 * Se guardan en la opción "zautoz_sucursal" de WordPress y no en los ajustes del tema,
 * para que no se pierdan al cambiar de tema.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

const ZAUTOZ_ACENTO = '#19b5a5';

add_filter( 'wp_theme_json_data_theme', 'zautoz_accent_theme_json' );

/**
 * Devuelve un dato de la sucursal, o una cadena vacía si no se ha configurado.
 *
 * @param string $key nombre, acento, telefono, telefono_2, whatsapp, correo, horario, direccion o mapa.
 */
function zautoz_sucursal( string $key ): string {
	$data  = get_option( 'zautoz_sucursal', array() );
	$value = is_array( $data ) && isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';

	if ( 'acento' === $key ) {
		$color = sanitize_hex_color( $value );
		// Un color de tres cifras (#abc) se expande a seis.
		if ( $color && 4 === strlen( $color ) ) {
			$color = '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3];
		}
		return zautoz_visible_on_black( $color ? $color : ZAUTOZ_ACENTO );
	}

	return $value;
}

/**
 * Pone el color de la sucursal en la paleta: así coincide en la tienda y en el editor.
 *
 * @param WP_Theme_JSON_Data $theme_json Datos de theme.json.
 */
function zautoz_accent_theme_json( $theme_json ) {
	$data    = $theme_json->get_data();
	$palette = $data['settings']['color']['palette']['theme'] ?? array();

	foreach ( $palette as &$color ) {
		if ( 'acento' === $color['slug'] ) {
			$color['color'] = zautoz_sucursal( 'acento' );
		}
	}
	unset( $color );

	return $theme_json->update_with(
		array(
			'version'  => 3,
			'settings' => array( 'color' => array( 'palette' => $palette ) ),
		)
	);
}

/**
 * Enlace para escribir por WhatsApp, o una cadena vacía si no hay número.
 *
 * @param string $message Mensaje inicial.
 */
function zautoz_whatsapp_url( string $message = '' ): string {
	$number = zautoz_sucursal( 'whatsapp' );

	if ( '' === $number ) {
		return '';
	}

	return 'https://wa.me/' . $number . ( '' === $message ? '' : '?text=' . rawurlencode( $message ) );
}

/**
 * Enlace para llamar a un número escrito con cualquier formato.
 *
 * @param string $phone Número.
 */
function zautoz_phone_url( string $phone ): string {
	return 'tel:' . preg_replace( '/[^\d+]/', '', $phone );
}
