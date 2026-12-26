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

const ZAUTOZ_PRIMARIO = '#f47b20';
const ZAUTOZ_ACENTO   = '#19b5a5';

add_filter( 'wp_theme_json_data_theme', 'zautoz_colors_theme_json' );
add_action( 'add_option_zautoz_sucursal', 'zautoz_refresh_pages', 10, 0 );
add_action( 'update_option_zautoz_sucursal', 'zautoz_refresh_pages', 10, 0 );

/**
 * Devuelve un dato de la sucursal, o una cadena vacía si no se ha configurado.
 *
 * @param string $key nombre, primario, acento, telefono, telefono_2, whatsapp, correo, horario, direccion, mapa u oscuro.
 */
function zautoz_sucursal( string $key ): string {
	$data  = get_option( 'zautoz_sucursal', array() );
	$value = is_array( $data ) && isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';

	if ( 'primario' === $key || 'acento' === $key ) {
		$color = sanitize_hex_color( $value );
		// Un color de tres cifras (#abc) se expande a seis.
		if ( $color && 4 === strlen( $color ) ) {
			$color = '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3];
		}
		return 'primario' === $key
			? zautoz_readable_button( $color ? $color : ZAUTOZ_PRIMARIO )
			: zautoz_visible_on_black( $color ? $color : ZAUTOZ_ACENTO );
	}

	return $value;
}

/**
 * Pone los dos colores de la tienda en la paleta: así coinciden en la tienda y en el editor.
 *
 * Del principal salen además la letra que va encima, el tono al pasar el ratón y su versión visible sobre negro.
 *
 * @param WP_Theme_JSON_Data $theme_json Datos de theme.json.
 */
function zautoz_colors_theme_json( $theme_json ) {
	$data    = $theme_json->get_data();
	$palette = $data['settings']['color']['palette']['theme'] ?? array();
	$primary = zautoz_sucursal( 'primario' );

	foreach ( $palette as &$color ) {
		if ( 'primario' === $color['slug'] ) {
			$color['color'] = $primary;
		} elseif ( 'acento' === $color['slug'] ) {
			$color['color'] = zautoz_sucursal( 'acento' );
		}
	}
	unset( $color );

	return $theme_json->update_with(
		array(
			'version'  => 3,
			'settings' => array(
				'color'  => array( 'palette' => $palette ),
				'custom' => array(
					'primario-activo'      => zautoz_hover_color( $primary ),
					'primario-texto'       => zautoz_text_color( $primary ),
					'primario-sobre-negro' => zautoz_visible_on_black( $primary ),
				),
			),
		)
	);
}

/**
 * Pide a LiteSpeed Cache que renueve las páginas: los datos y los colores de la sucursal salen en todas.
 */
function zautoz_refresh_pages(): void {
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de LiteSpeed Cache.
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
