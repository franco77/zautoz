<?php
/**
 * Funciones de WordPress que usa el tema.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'zautoz_setup' );

/**
 * Declara las funciones compatibles y los menús.
 */
function zautoz_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/base.css', 'assets/css/catalogo.css', 'assets/css/portada.css', 'assets/css/informativa.css' ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-logo',
		array(
			'width'       => 368,
			'height'      => 178,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	// "primary" conserva el nombre de ZZTheme: WordPress mantiene el menú al cambiar de tema.
	register_nav_menus(
		array(
			'primary' => __( 'Menú principal', 'zautoz' ),
			'footer'  => __( 'Pie: Comprar', 'zautoz' ),
		)
	);
}
