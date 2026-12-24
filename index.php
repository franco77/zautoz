<?php
/**
 * Entradas, archivos y resultados de búsqueda.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="contenido" class="marco contenido">
	<?php if ( is_singular() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class(); ?>>
				<h1><?php the_title(); ?></h1>
				<?php the_content(); ?>
				<?php wp_link_pages(); ?>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<h1>
			<?php
			if ( is_search() ) {
				/* translators: %s: texto buscado. */
				echo esc_html( sprintf( __( 'Resultados para “%s”', 'zautoz' ), get_search_query( false ) ) );
			} elseif ( is_archive() ) {
				echo wp_kses_post( get_the_archive_title() );
			} elseif ( is_home() && ! is_front_page() ) {
				echo esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) );
			} else {
				bloginfo( 'name' );
			}
			?>
		</h1>
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class(); ?>>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php the_excerpt(); ?>
				</article>
			<?php endwhile; ?>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'No encontramos nada aquí. Prueba con otra búsqueda.', 'zautoz' ); ?></p>
			<?php get_search_form(); ?>
		<?php endif; ?>
	<?php endif; ?>
</main>
<?php
get_footer();
