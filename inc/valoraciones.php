<?php
/**
 * Valoraciones de la ficha, con los hooks de WooCommerce.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

// La foto de Gravatar se pide a otro servidor y casi ningún cliente tiene.
remove_action( 'woocommerce_review_before', 'woocommerce_review_display_gravatar', 10 );

add_filter( 'woocommerce_product_tabs', 'zautoz_reviews_tab', 99 );
add_filter( 'woocommerce_product_review_comment_form_args', 'zautoz_review_form' );

/**
 * Añade el resumen encima de las valoraciones.
 *
 * @param array<string, array<string, mixed>> $tabs Pestañas.
 */
function zautoz_reviews_tab( $tabs ) {
	if ( isset( $tabs['reviews']['callback'] ) && 'comments_template' === $tabs['reviews']['callback'] ) {
		$tabs['reviews']['callback'] = 'zautoz_reviews';
	}

	return $tabs;
}

/**
 * Resumen, opiniones y formulario.
 */
function zautoz_reviews(): void {
	zautoz_reviews_summary();
	comments_template();
}

/**
 * Nota media y cantidad de opiniones de cada puntuación.
 */
function zautoz_reviews_summary(): void {
	global $product;

	$total = $product->get_rating_count();
	if ( ! $total || ! wc_review_ratings_enabled() ) {
		return;
	}

	$average = (float) $product->get_average_rating();
	/* translators: %s: cantidad de valoraciones. */
	$label = sprintf( _n( '%s valoración', '%s valoraciones', $total, 'zautoz' ), number_format_i18n( $total ) );

	echo '<div class="opiniones"><div class="opiniones__media"><strong>' . esc_html( number_format_i18n( $average, 1 ) ) . '</strong><div>';
	echo wp_kses_post( wc_get_rating_html( $average ) );
	echo '<span>' . esc_html( $label ) . '</span></div></div><ul class="opiniones__notas">';
	for ( $stars = 5; $stars > 0; $stars-- ) {
		$count = $product->get_rating_count( $stars );
		printf(
			'<li><span>%1$s</span><span class="opiniones__barra" aria-hidden="true"><span style="width:%2$d%%"></span></span><span>%3$s</span></li>',
			/* translators: %d: estrellas. */
			esc_html( sprintf( _n( '%d estrella', '%d estrellas', $stars, 'zautoz' ), $stars ) ),
			absint( round( 100 * $count / $total ) ),
			esc_html( number_format_i18n( $count ) )
		);
	}
	echo '</ul></div>';
}

/**
 * Textos del formulario. El nombre del producto ya está en la página.
 *
 * @param array<string, mixed> $args Opciones del formulario.
 */
function zautoz_review_form( $args ) {
	$args['title_reply']  = __( 'Escribe tu valoración', 'zautoz' );
	$args['label_submit'] = __( 'Publicar valoración', 'zautoz' );

	return $args;
}
