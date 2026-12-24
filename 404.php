<?php
/**
 * Página no encontrada.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="contenido" class="marco contenido">
	<h1><?php esc_html_e( 'Esta página no existe', 'zautoz' ); ?></h1>
	<p><?php esc_html_e( 'Puede que el enlace haya cambiado. Busca el repuesto por nombre, medida o código.', 'zautoz' ); ?></p>
	<?php
	if ( function_exists( 'get_product_search_form' ) ) {
		get_product_search_form();
	} else {
		get_search_form();
	}
	?>
</main>
<?php
get_footer();
