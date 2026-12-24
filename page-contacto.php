<?php
/**
 * Template Name: Contacto
 *
 * El texto de la cabecera es el extracto de la página, y el formulario va en su contenido; los datos de la tienda, en Personalizar > Sucursal.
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
		zautoz_contact_header();
		?>
		<div class="marco contenido">
			<article <?php post_class( 'contacto' ); ?>>
				<div class="contacto__formulario">
					<?php the_content(); ?>
				</div>
				<?php zautoz_contact_card(); ?>
			</article>
		</div>
	<?php endwhile; ?>
</main>
<?php
get_footer();
