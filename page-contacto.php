<?php
/**
 * Template Name: Contacto
 *
 * El texto y el formulario se escriben en la página; los datos de la tienda, en Personalizar > Sucursal.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="contenido" class="marco contenido">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'contacto' ); ?>>
			<div class="contacto__formulario">
				<h1><?php the_title(); ?></h1>
				<?php the_content(); ?>
			</div>
			<?php zautoz_contact_card(); ?>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
