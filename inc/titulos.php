<?php
/**
 * Títulos en mayúsculas más legibles, y medida y tipo de repuesto sacados del título.
 *
 * Solo cambia lo que se muestra. Los productos no se modifican, y los pedidos
 * guardan el nombre original.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_title', 'zautoz_filter_product_title', 5, 2 );
add_filter( 'single_post_title', 'zautoz_filter_single_title', 5, 2 );
add_filter( 'single_term_title', 'zautoz_filter_term_title' );
add_filter( 'nav_menu_item_title', 'zautoz_filter_menu_title', 10, 2 );
add_filter( 'woocommerce_get_breadcrumb', 'zautoz_filter_breadcrumb' );

/**
 * Suaviza un texto escrito por completo en mayúsculas. Los demás quedan igual.
 *
 * "CAUCHO 90/90-18 TL DE PISTA TIMSUN" pasa a "Caucho 90/90-18 TL de Pista Timsun".
 *
 * @param string $text Texto original.
 */
function zautoz_soften( string $text ): string {
	$plain = (string) preg_replace( '/&[#\w]+;/', '', $text );
	$lower = (int) preg_match_all( '/\p{Ll}/u', $plain );

	// Se admite alguna minúscula suelta, como en "FILTRO GASOLINA 1.6l".
	if ( $lower * 5 > (int) preg_match_all( '/\p{Lu}/u', $plain ) || ! preg_match( '/\p{Lu}{3}/u', $plain ) ) {
		return $text;
	}

	$first = true;

	return (string) preg_replace_callback(
		'~(?:&[#\w]+;|\bA/A\b)(*SKIP)(*F)|[\p{L}\p{N}]+~u',
		static function ( array $found ) use ( &$first ): string {
			$word    = $found[0];
			$upper   = mb_strtoupper( $word );
			$start   = $first;
			$first   = false;
			$small   = array( 'A', 'AL', 'CON', 'DE', 'DEL', 'E', 'EL', 'EN', 'LA', 'LAS', 'LOS', 'O', 'PARA', 'POR', 'SIN', 'UND', 'Y' );
			$initial = array( 'API', 'ATF', 'DKIG', 'DOHC', 'ECA', 'EP', 'FE', 'GLI', 'II', 'III', 'IV', 'SAE', 'SOHC', 'TDCI', 'TDI', 'TVA', 'VI' );

			if ( in_array( $upper, $small, true ) ) {
				return $start && 1 < mb_strlen( $word ) ? mb_convert_case( $word, MB_CASE_TITLE ) : mb_strtolower( $word );
			}

			// Códigos y siglas: tienen cifras, no tienen vocales o están en la lista.
			if ( preg_match( '/\p{N}/u', $word ) || ! preg_match( '/[AEIOUÁÉÍÓÚÜ]/u', $upper ) || in_array( $upper, $initial, true ) ) {
				return $word;
			}

			return mb_convert_case( $word, MB_CASE_TITLE );
		},
		$text
	);
}

/**
 * Medida principal del producto, o una cadena vacía.
 *
 * Caucho y tripa: 90/90-18, 2.75-18, 185/65 R14, 31x10.5 R15. Aceite: 20W-50.
 * Las distintas formas de escribirla (90-90-18, 90.90-18, 275-18, 130*70*13) dan el mismo texto.
 *
 * @param string $title Título del producto.
 */
function zautoz_measure( string $title ): string {
	if ( preg_match( '/\b(CAUCHOS?|TRIPAS?|LLANTAS?|NEUM[AÁ]TICOS?|C[AÁ]MARAS?)\b/iu', $title ) ) {
		// El aro va de 8 a 24: así no se confunde con otras cifras.
		$rim = '(0?[89]|1\d|2[0-4])(?!\d)';

		if ( preg_match( "~(?<![\d.xX])(\d{2,3})\s*[-/*.]\s*(\d{2,3})(?:\s*[-/*.x]{1,2}\s*|[-/ ]*(R)[-/ ]*|\s+){$rim}~i", $title, $m ) ) {
			return "{$m[1]}/{$m[2]}" . ( '' !== $m[3] ? ' R' : '-' ) . $m[4];
		}
		if ( preg_match( "~(?<!\d)(\d{2})\s*X\s*(\d{1,2}(?:[.,]\d{1,2})?)\s*R\s*{$rim}~i", $title, $m ) ) {
			return "{$m[1]}x{$m[2]} R{$m[3]}";
		}
		if ( preg_match( "~(?<![\d.,/])(\d)[-.,]?(\d{2})\s*[-/ ]\s*{$rim}~", $title, $m ) ) {
			return "{$m[1]}.{$m[2]}-{$m[3]}";
		}
		return '';
	}

	if ( preg_match( '~(?<!\d)(\d{1,2})\s?W\s?-?\s?(\d{2})(?!\d)~i', $title, $m ) ) {
		return "{$m[1]}W-{$m[2]}";
	}

	return '';
}

/**
 * Tipo de repuesto: las primeras palabras del título, hasta dos con significado.
 *
 * "FILTRO DE AIRE MOTOR CHERY" da "Filtro de Aire".
 *
 * @param string $title Título del producto.
 * @param int    $words Palabras con significado.
 */
function zautoz_kind( string $title, int $words = 2 ): string {
	$kind = array();

	foreach ( (array) preg_split( '/[\s]+/u', zautoz_soften( $title ), -1, PREG_SPLIT_NO_EMPTY ) as $word ) {
		$connector = in_array( mb_strtolower( $word ), array( 'de', 'del', 'para', 'y', 'en', 'con' ), true );
		if ( ( $kind && ! $connector && 0 === $words ) || ! preg_match( '/^\p{L}+[.,]?$/u', $word ) ) {
			break;
		}
		$kind[] = $word;
		$words -= $connector ? 0 : 1;
		if ( 0 === $words ) {
			break;
		}
	}

	while ( $kind && in_array( mb_strtolower( end( $kind ) ), array( 'de', 'del', 'para', 'y', 'en', 'con' ), true ) ) {
		array_pop( $kind );
	}

	return rtrim( implode( ' ', $kind ), '.,' );
}

/**
 * Icono que representa el repuesto, según la primera palabra conocida del título.
 *
 * @param string $text Título.
 */
function zautoz_kind_icon( string $text ): string {
	$text  = remove_accents( mb_strtolower( $text ) );
	$words = array(
		'caucho'   => 'caucho|tripa|llanta|neumatico',
		'filtro'   => 'filtro',
		'freno'    => 'freno|pastilla|disco|tambor|banda|croche|embrague|clutch',
		'radiador' => 'radiador|condensador|evaporador',
		'liquido'  => 'aceite|lubricante|refrigerante|liga|liquido|grasa|coolant|valvulina',
		'spray'    => 'spray|pintura|aerosol|limpia|desengrasante|silicon',
		'bateria'  => 'bateria',
	);

	$found = 'tuerca';
	$first = PHP_INT_MAX;
	foreach ( $words as $icon => $pattern ) {
		if ( preg_match( "/\b({$pattern})/", $text, $match, PREG_OFFSET_CAPTURE ) && $match[0][1] < $first ) {
			$found = $icon;
			$first = $match[0][1];
		}
	}

	return $found;
}

/**
 * Suaviza el título de un producto en la tienda.
 *
 * @param string $title   Título.
 * @param int    $post_id ID de la entrada.
 */
function zautoz_filter_product_title( $title, $post_id = 0 ) {
	if ( is_admin() || wp_is_serving_rest_request() || is_feed() || 'product' !== get_post_type( $post_id ) ) {
		return $title;
	}

	return zautoz_soften( (string) $title );
}

/**
 * Suaviza el título del producto en la pestaña del navegador.
 *
 * @param string  $title Título.
 * @param WP_Post $post  Entrada.
 */
function zautoz_filter_single_title( $title, $post = null ) {
	return $post instanceof WP_Post && 'product' === $post->post_type ? zautoz_soften( (string) $title ) : $title;
}

/**
 * Suaviza el nombre de una categoría, marca o etiqueta de productos.
 *
 * @param string $title Nombre.
 */
function zautoz_filter_term_title( $title ) {
	return is_tax( array( 'product_cat', 'product_brand', 'product_tag' ) ) ? zautoz_soften( (string) $title ) : $title;
}

/**
 * Suaviza las categorías de productos en los menús.
 *
 * @param string  $title Texto del enlace.
 * @param WP_Post $item  Elemento del menú.
 */
function zautoz_filter_menu_title( $title, $item ) {
	return 'taxonomy' === $item->type ? zautoz_soften( (string) $title ) : $title;
}

/**
 * Suaviza la ruta de navegación.
 *
 * @param array<int,array<int,string>> $crumbs Nombre y enlace de cada nivel.
 */
function zautoz_filter_breadcrumb( $crumbs ) {
	foreach ( $crumbs as &$crumb ) {
		$crumb[0] = zautoz_soften( (string) $crumb[0] );
	}

	return $crumbs;
}
