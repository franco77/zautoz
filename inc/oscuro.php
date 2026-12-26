<?php
/**
 * Modo oscuro opcional. La tienda abre en claro y cada cliente decide si lo cambia.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', 'zautoz_dark_mode_script', 1 );
add_action( 'wp_enqueue_scripts', 'zautoz_enqueue_dark_mode', 20 );

/**
 * Indica si la tienda permite el modo oscuro.
 */
function zautoz_dark_mode(): bool {
	return '1' === zautoz_sucursal( 'oscuro' );
}

/**
 * Pone el modo guardado antes de pintar la página, para que no se vea un destello blanco.
 */
function zautoz_dark_mode_script(): void {
	if ( ! zautoz_dark_mode() ) {
		return;
	}

	wp_print_inline_script_tag(
		"(function(){var t='claro';try{if('oscuro'===localStorage.getItem('zautoz-tema'))t='oscuro'}catch(e){}document.documentElement.dataset.tema=t})()",
		// LiteSpeed Cache no debe retrasarlo.
		array(
			'data-no-optimize' => '1',
			'data-no-defer'    => '1',
		)
	);
}

/**
 * Carga los estilos y el botón. Va después de las demás hojas.
 */
function zautoz_enqueue_dark_mode(): void {
	if ( ! zautoz_dark_mode() ) {
		return;
	}

	zautoz_enqueue_style( 'oscuro', array( 'zautoz-base' ) );
	$primary = zautoz_button_on_dark( zautoz_sucursal( 'primario' ) );
	wp_add_inline_style(
		'zautoz-oscuro',
		sprintf(
			':root[data-tema="oscuro"]{--wp--preset--color--primario:%1$s;--wp--custom--primario-activo:%2$s;--wp--custom--primario-texto:%3$s}',
			$primary,
			zautoz_hover_color( $primary ),
			zautoz_text_color( $primary )
		)
	);
	$file = 'assets/js/oscuro.js';
	wp_enqueue_script(
		'zautoz-oscuro',
		get_theme_file_uri( $file ),
		array(),
		(string) filemtime( get_theme_file_path( $file ) ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}

/**
 * Botón para cambiar de modo.
 *
 * @param bool $with_text Muestra el nombre y el estado, para el menú del teléfono.
 */
function zautoz_dark_mode_button( bool $with_text = false ): void {
	if ( ! zautoz_dark_mode() ) {
		return;
	}

	$name = __( 'Modo oscuro', 'zautoz' );
	echo '<button class="cambiar-tema" type="button" aria-pressed="false"' . ( $with_text ? '' : ' aria-label="' . esc_attr( $name ) . '" title="' . esc_attr( $name ) . '"' ) . '>';
	zautoz_icon( 'luna' );
	zautoz_icon( 'sol' );
	if ( $with_text ) {
		echo '<span>' . esc_html( $name ) . '</span><span class="cambiar-tema__estado" aria-hidden="true" data-si="' . esc_attr__( 'Activado', 'zautoz' ) . '" data-no="' . esc_attr__( 'Desactivado', 'zautoz' ) . '"></span>';
	}
	echo '</button>';
}
