<?php
/**
 * Portada: el contenido de la página elegida en Ajustes > Lectura.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

// Si la portada muestra las entradas, WordPress también llega aquí.
if ( 'page' !== get_option( 'show_on_front' ) ) {
	require get_theme_file_path( 'index.php' );
	return;
}

get_header();
the_post();

$zautoz_contenido = apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de WordPress.

// La primera foto suele ser lo más grande de la pantalla: se pide antes que las demás.
$zautoz_html = new WP_HTML_Tag_Processor( $zautoz_contenido );
if ( $zautoz_html->next_tag( array( 'class_name' => 'apertura' ) ) && $zautoz_html->next_tag( 'img' ) ) {
	$zautoz_html->set_attribute( 'fetchpriority', 'high' );
	$zautoz_html->set_attribute( 'sizes', '(max-width: 48rem) 27rem, 46rem' );
	$zautoz_html->remove_attribute( 'loading' );
	$zautoz_contenido = $zautoz_html->get_updated_html();
}
?>
<main id="contenido" class="portada">
	<?php if ( ! str_contains( $zautoz_contenido, '<h1' ) ) : ?>
		<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
	<?php endif; ?>
	<?php echo $zautoz_contenido; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contenido ya filtrado por WordPress. ?>
</main>
<?php
get_footer();
