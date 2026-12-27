<?php
/**
 * Pie de página y barra inferior del móvil.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

$zautoz_telefonos = array_filter( array( zautoz_sucursal( 'telefono' ), zautoz_sucursal( 'telefono_2' ) ) );
$zautoz_textos    = array_filter( array( zautoz_sucursal( 'horario' ), zautoz_sucursal( 'direccion' ) ) );
$zautoz_whatsapp  = zautoz_whatsapp_url();
$zautoz_tienda    = class_exists( 'WooCommerce' );

// Al pagar no hay pie: la página termina en el formulario.
if ( ! $zautoz_tienda || ! zautoz_is_paying() ) :
	?>
<footer class="pie">
	<div class="marco">
		<div class="pie__columnas">
			<div class="pie__marca">
				<?php zautoz_logo(); ?>
				<?php zautoz_branch_label(); ?>
			</div>
			<?php if ( $zautoz_telefonos || $zautoz_textos || $zautoz_whatsapp || zautoz_sucursal( 'correo' ) ) : ?>
				<div>
					<h2><?php esc_html_e( 'Contacto', 'zautoz' ); ?></h2>
					<ul>
						<?php foreach ( $zautoz_telefonos as $zautoz_telefono ) : ?>
							<li><a href="<?php echo esc_url( zautoz_phone_url( $zautoz_telefono ) ); ?>"><?php echo esc_html( $zautoz_telefono ); ?></a></li>
						<?php endforeach; ?>
						<?php if ( $zautoz_whatsapp ) : ?>
							<li><a href="<?php echo esc_url( $zautoz_whatsapp ); ?>"><?php esc_html_e( 'Escribir por WhatsApp', 'zautoz' ); ?></a></li>
						<?php endif; ?>
						<?php if ( is_email( zautoz_sucursal( 'correo' ) ) ) : ?>
							<li><a href="<?php echo esc_url( 'mailto:' . zautoz_sucursal( 'correo' ) ); ?>"><?php echo esc_html( antispambot( zautoz_sucursal( 'correo' ) ) ); ?></a></li>
						<?php endif; ?>
						<?php foreach ( $zautoz_textos as $zautoz_texto ) : ?>
							<li><?php echo esc_html( $zautoz_texto ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<nav aria-labelledby="pie-comprar">
				<h2 id="pie-comprar"><?php esc_html_e( 'Comprar', 'zautoz' ); ?></h2>
				<?php zautoz_menu( 'footer' ); ?>
			</nav>
			<?php if ( $zautoz_tienda ) : ?>
				<nav aria-labelledby="pie-cuenta">
					<h2 id="pie-cuenta"><?php esc_html_e( 'Tu cuenta', 'zautoz' ); ?></h2>
					<?php zautoz_account_list(); ?>
				</nav>
			<?php endif; ?>
		</div>
		<p class="pie__firma"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
	</div>
</footer>
<?php endif; ?>

<div class="panel-menu" id="panel-menu" popover>
	<div class="panel-menu__titulo">
		<h2><?php esc_html_e( 'Menú', 'zautoz' ); ?></h2>
		<button type="button" popovertarget="panel-menu" popovertargetaction="hide" aria-label="<?php esc_attr_e( 'Cerrar', 'zautoz' ); ?>"><?php zautoz_icon( 'cerrar' ); ?></button>
	</div>
	<nav aria-label="<?php esc_attr_e( 'Menú móvil', 'zautoz' ); ?>"><?php zautoz_menu( 'primary', 2 ); ?></nav>
	<?php if ( $zautoz_tienda && has_nav_menu( 'primary' ) ) : // Sin menú asignado, la lista de arriba ya son las categorías. ?>
		<nav aria-labelledby="panel-categorias">
			<h3 id="panel-categorias"><?php esc_html_e( 'Categorías', 'zautoz' ); ?></h3>
			<?php zautoz_categories_list( true ); ?>
		</nav>
	<?php endif; ?>
	<?php zautoz_dark_mode_button( true ); ?>
	<?php zautoz_menu_contact(); ?>
</div>
<nav class="barra-movil" aria-label="<?php esc_attr_e( 'Accesos rápidos', 'zautoz' ); ?>">
	<a class="acceso" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php zautoz_icon( 'inicio' ); ?><span class="acceso__texto"><?php esc_html_e( 'Inicio', 'zautoz' ); ?></span></a>
	<?php if ( $zautoz_tienda ) : ?>
		<a class="acceso" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php zautoz_icon( 'tienda' ); ?><span class="acceso__texto"><?php esc_html_e( 'Tienda', 'zautoz' ); ?></span></a>
		<a class="acceso" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php zautoz_icon( 'cuenta' ); ?><span class="acceso__texto"><?php esc_html_e( 'Cuenta', 'zautoz' ); ?></span></a>
		<?php zautoz_wishlist_link(); ?>
		<?php echo zautoz_cart_link( 'barra' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función. ?>
	<?php endif; ?>
</nav>
<?php wp_footer(); ?>
</body>
</html>
