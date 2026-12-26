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
		'ampliar'   => '<path d="M9 4H4v5M15 4h5v5M9 20H4v-5M15 20h5v-5"/>',
		'anterior'  => '<path d="m15 5-7 7 7 7"/>',
		'bateria'   => '<path d="M3 8h18v11H3zM6 8V5.500h3V8M15 8V5.500h3V8M6.500 13h3M14.500 13h3M16 11.500v3"/>',
		'buscar'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'carro'     => '<path d="M3 4h2.5l2.2 11h10.6L20.5 7.5H6.2"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
		'caucho'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.500"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.600 5.600 7 7M17 17l1.400 1.400M18.400 5.600 17 7M7 17l-1.400 1.400"/>',
		'cerrar'    => '<path d="m6 6 12 12M18 6 6 18"/>',
		'chat'      => '<path d="M4 20l1.300-4A8 8 0 1 1 8.300 19Z"/>',
		'corazon'   => '<path d="M12 20s-7.500-4.600-7.500-10.200A4.300 4.300 0 0 1 12 7a4.300 4.300 0 0 1 7.500 2.800C19.500 15.400 12 20 12 20Z"/>',
		'cuenta'    => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c1-4 4-5.500 7.500-5.500s6.500 1.500 7.500 5.500"/>',
		'escudo'    => '<path d="M12 3.500 5 6v5.500c0 4.500 3 7.500 7 9 4-1.500 7-4.500 7-9V6Z"/><path d="m9 12 2.200 2.200L15.200 10"/>',
		'filtrar'   => '<path d="M4 7h16M7 12h10M10 17h4"/>',
		'filtro'    => '<path d="M4 7h16v11H4zM8 7v11M12 7v11M16 7v11M4 4.500h16"/>',
		'freno'     => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 5.500v.01M17.600 8.800v.01M17.600 15.200v.01M12 18.500v.01M6.400 15.200v.01M6.400 8.800v.01"/>',
		'inicio'    => '<path d="m4 11 8-7 8 7v9h-5.500v-6h-5v6H4Z"/>',
		'liquido'   => '<path d="M12 3.500c3.500 4.200 5.500 7 5.500 10a5.500 5.500 0 0 1-11 0c0-3 2-5.800 5.500-10ZM9.500 14a2.500 2.500 0 0 0 2.500 2.500"/>',
		'lugar'     => '<path d="M12 21s-7-6.200-7-11.500a7 7 0 0 1 14 0C19 14.800 12 21 12 21Z"/><circle cx="12" cy="9.500" r="2.500"/>',
		'luna'      => '<path d="M20 14.500A8.500 8.500 0 0 1 9.500 4a8.500 8.500 0 1 0 10.500 10.500Z"/>',
		'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'ojo'       => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12Z"/><circle cx="12" cy="12" r="3"/>',
		'pago'      => '<path d="M3 6h18v12H3z"/><circle cx="12" cy="12" r="2.800"/><path d="M6 9v.01M18 15v.01"/>',
		'pausa'     => '<path d="M9 6v12M15 6v12"/>',
		'pedidos'   => '<path d="M4 8h16v12H4zM4 8l2.500-4h11L20 8M9.500 12h5"/>',
		'puntos'    => '<circle cx="12" cy="12" r="8.500"/><path d="m12 7.500 1.400 2.900 3.100.4-2.300 2.200.6 3.100-2.800-1.500-2.800 1.500.6-3.100-2.300-2.200 3.100-.4Z"/>',
		'radiador'  => '<path d="M4 6h16v12H4zM8 6v12M12 6v12M16 6v12M7 3.500V6M17 18v2.500"/>',
		'reloj'     => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7v5l3.500 2"/>',
		'salir'     => '<path d="M10 4H4.500v16H10M9 12h11M16 8l4 4-4 4"/>',
		'seguir'    => '<path d="M8 5.500v13l10-6.500Z"/>',
		'siguiente' => '<path d="m9 5 7 7-7 7"/>',
		'sobre'     => '<path d="M3 5.500h18v13H3zM3.500 6l8.500 7 8.500-7"/>',
		'sol'       => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.600 5.600 7 7M17 17l1.400 1.400M18.400 5.600 17 7M7 17l-1.400 1.400"/>',
		'spray'     => '<path d="M8 10h8v10.500H8zM9.500 10V7h5v3M11 7V4.500h2V7M17 4v.01M19.500 3v.01M19.500 5.500v.01M8 14h8"/>',
		'telefono'  => '<path d="M5 3.500h4l1.500 4.500-2.300 1.700a12 12 0 0 0 6.100 6.100L16 13.500l4.500 1.500v4a1.500 1.500 0 0 1-1.600 1.500C10.500 20 4 13.500 3.500 5.100A1.500 1.500 0 0 1 5 3.500Z"/>',
		'tienda'    => '<path d="M4 10v10h16V10M3 9l2-5h14l2 5c0 3-4.500 3-4.500 0 0 3-4.500 3-4.500 0 0 3-4.500 3-4.500 0C7.500 12 3 12 3 9Z"/>',
		'volver'    => '<path d="M20 12H4M10 6l-6 6 6 6"/>',
		'tuerca'    => '<path d="m12 3 7.800 4.500v9L12 21l-7.800-4.500v-9Z"/><circle cx="12" cy="12" r="3.500"/>',
	);

	if ( isset( $paths[ $name ] ) ) {
		// Los trazos son constantes de este archivo.
		echo '<svg class="icono" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
