<?php
/**
 * Template Name: Con cabecera
 *
 * Para páginas informativas. El texto de la cabecera es el extracto de la página; con imagen destacada, sale en lugar de la huella.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="contenido">
	<?php
	while ( have_posts() ) :
		the_post();
		zautoz_page_header(
			get_the_title(),
			has_excerpt() ? '<p>' . esc_html( get_the_excerpt() ) . '</p>' : '',
			zautoz_header_photo( (int) get_post_thumbnail_id() )
		);
		?>
		<div class="marco contenido">
			<article <?php post_class( 'lectura' ); ?>>
				<?php the_content(); ?>
				<?php wp_link_pages(); ?>
			</article>
		</div>
	<?php endwhile; ?>
</main>
<?php
get_footer();
