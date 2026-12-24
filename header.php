<?php
/**
 * Encabezado. Versión básica: el buscador y los accesos llegan en la fase 3.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

$zautoz_nombre = zautoz_sucursal( 'nombre' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="saltar" href="#contenido"><?php esc_html_e( 'Ir al contenido', 'zautoz' ); ?></a>
<header class="cabecera">
	<div class="marco cabecera__marco">
		<?php if ( has_custom_logo() ) : ?>
			<div class="placa"><?php the_custom_logo(); ?></div>
		<?php else : ?>
			<a class="cabecera__nombre" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a>
		<?php endif; ?>
		<?php if ( has_nav_menu( 'primary' ) ) : ?>
			<nav class="menu" aria-label="<?php esc_attr_e( 'Principal', 'zautoz' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'depth'          => 1,
					)
				);
				?>
			</nav>
		<?php endif; ?>
		<?php if ( '' !== $zautoz_nombre ) : ?>
			<p class="sucursal">
				<?php
				/* translators: %s: nombre de la sucursal. */
				echo esc_html( sprintf( __( 'Sucursal %s', 'zautoz' ), $zautoz_nombre ) );
				?>
			</p>
		<?php endif; ?>
	</div>
</header>
