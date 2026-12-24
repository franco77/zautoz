<?php
/**
 * Pie de página. Versión básica: se completa en la fase 3.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

$zautoz_telefonos = array_filter( array( zautoz_sucursal( 'telefono' ), zautoz_sucursal( 'telefono_2' ) ) );
$zautoz_textos    = array_filter( array( zautoz_sucursal( 'horario' ), zautoz_sucursal( 'direccion' ) ) );
$zautoz_whatsapp  = zautoz_whatsapp_url();
?>
<footer class="pie">
	<div class="marco pie__marco">
		<?php if ( $zautoz_telefonos || $zautoz_textos || $zautoz_whatsapp ) : ?>
			<div>
				<h2><?php esc_html_e( 'Contacto', 'zautoz' ); ?></h2>
				<ul>
					<?php foreach ( $zautoz_telefonos as $zautoz_telefono ) : ?>
						<li><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $zautoz_telefono ) ); ?>"><?php echo esc_html( $zautoz_telefono ); ?></a></li>
					<?php endforeach; ?>
					<?php if ( $zautoz_whatsapp ) : ?>
						<li><a href="<?php echo esc_url( $zautoz_whatsapp ); ?>"><?php esc_html_e( 'Escribir por WhatsApp', 'zautoz' ); ?></a></li>
					<?php endif; ?>
					<?php foreach ( $zautoz_textos as $zautoz_texto ) : ?>
						<li><?php echo esc_html( $zautoz_texto ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<?php if ( has_nav_menu( 'footer' ) ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Pie de página', 'zautoz' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'depth'          => 1,
					)
				);
				?>
			</nav>
		<?php endif; ?>
		<p class="pie__firma"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
