<?php
/**
 * Encabezado.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

$zautoz_tienda  = class_exists( 'WooCommerce' );
$zautoz_pagando = $zautoz_tienda && zautoz_is_paying();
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
<header class="cabecera<?php echo $zautoz_pagando ? ' cabecera--pago' : ''; ?>">
	<div class="marco cabecera__marco">
		<?php zautoz_logo(); ?>
		<?php if ( $zautoz_pagando ) : ?>
			<a class="acceso" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php zautoz_icon( 'volver' ); ?><?php esc_html_e( 'Volver al carrito', 'zautoz' ); ?></a>
		<?php elseif ( $zautoz_tienda ) : ?>
			<?php echo zautoz_search_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función. ?>
			<div class="accesos">
				<a class="acceso" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'Mi cuenta', 'zautoz' ); ?>">
					<?php zautoz_icon( 'cuenta' ); ?>
					<span class="acceso__texto"><?php esc_html_e( 'Mi cuenta', 'zautoz' ); ?></span>
				</a>
				<?php zautoz_wishlist_link(); ?>
				<?php echo zautoz_cart_link( 'cabecera' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función. ?>
			</div>
		<?php endif; ?>
		<?php if ( ! $zautoz_pagando ) : ?>
		<nav class="menu" aria-label="<?php esc_attr_e( 'Principal', 'zautoz' ); ?>"><?php zautoz_menu( 'primary' ); ?></nav>
			<?php zautoz_branch_label(); ?>
		<?php endif; ?>
	</div>
</header>
