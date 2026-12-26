<?php
/**
 * Página no encontrada: buscador, salidas y categorías. El cero del 404 es un caucho sobre su huella.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

$zautoz_tienda     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
$zautoz_chat       = zautoz_whatsapp_url( __( 'Hola, estoy buscando un repuesto:', 'zautoz' ) );
$zautoz_categorias = function_exists( 'zautoz_block_categories' ) ? zautoz_block_categories( 5 ) : '';

get_header();
?>
<main id="contenido">
	<section class="perdida">
		<div class="marco">
			<div class="perdida__texto">
				<h1><?php esc_html_e( 'Esta página no existe', 'zautoz' ); ?></h1>
				<p><?php esc_html_e( 'El enlace cambió o está mal escrito. Busca la pieza y te llevamos a ella.', 'zautoz' ); ?></p>
				<?php
				if ( function_exists( 'zautoz_search_form' ) ) {
					echo zautoz_search_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función.
				} else {
					get_search_form();
				}
				?>
				<div class="perdida__acciones">
					<?php if ( $zautoz_tienda ) : ?>
						<a class="boton boton--negro" href="<?php echo esc_url( $zautoz_tienda ); ?>"><?php esc_html_e( 'Ver catálogo', 'zautoz' ); ?></a>
					<?php endif; ?>
					<?php if ( '' !== $zautoz_chat ) : ?>
						<a class="boton boton--borde" href="<?php echo esc_url( $zautoz_chat ); ?>"><?php zautoz_icon( 'chat' ); ?><?php esc_html_e( 'Preguntar por WhatsApp', 'zautoz' ); ?></a>
					<?php endif; ?>
					<a class="perdida__inicio" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ir al inicio', 'zautoz' ); ?></a>
				</div>
			</div>
			<svg class="perdida__numero" viewBox="0 0 784 240" aria-hidden="true" focusable="false">
				<text x="0" y="238">4</text>
				<text x="784" y="238" text-anchor="end">4</text>
				<g class="perdida__caucho" fill="none" stroke="currentColor">
					<circle cx="392" cy="120" r="113" stroke-width="12" stroke-dasharray="17.75 11.83"/>
					<circle cx="392" cy="120" r="91" stroke-width="38"/>
					<circle class="perdida__flanco" cx="392" cy="120" r="93" stroke-width="2.5" stroke-dasharray="110 36.08"/>
					<circle class="perdida__aro" cx="392" cy="120" r="66" stroke-width="7"/>
					<path stroke-width="3" d="M392 120V54M392 120V186M392 120H326M392 120H458M392 120L345.3 73.3M392 120L438.7 166.7M392 120L438.7 73.3M392 120L345.3 166.7"/>
					<circle cx="392" cy="120" r="14" fill="currentColor" stroke="none"/>
				</g>
			</svg>
		</div>
		<div class="huella perdida__huella" aria-hidden="true"></div>
	</section>
	<?php if ( '' !== $zautoz_categorias ) : ?>
		<section class="marco contenido perdida__categorias" aria-labelledby="perdida-categorias">
			<h2 id="perdida-categorias"><?php esc_html_e( 'O entra por una categoría', 'zautoz' ); ?></h2>
			<?php echo $zautoz_categorias; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función. ?>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
