<?php
/**
 * Iconos SVG del tema.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

/**
 * Imprime un icono decorativo.
 *
 * @param string $name Nombre del icono.
 */
function zautoz_icon( string $name ): void {
	$paths = array(
		'buscar' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'carro'  => '<path d="M3 4h2.5l2.2 11h10.6L20.5 7.5H6.2"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
		'cerrar' => '<path d="m6 6 12 12M18 6 6 18"/>',
		'cuenta' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c1-4 4-5.500 7.500-5.500s6.500 1.500 7.500 5.500"/>',
		'inicio' => '<path d="m4 11 8-7 8 7v9h-5.500v-6h-5v6H4Z"/>',
		'menu'   => '<path d="M4 6h16M4 12h16M4 18h10"/>',
	);

	if ( isset( $paths[ $name ] ) ) {
		// Los trazos son constantes de este archivo.
		echo '<svg class="icono" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
