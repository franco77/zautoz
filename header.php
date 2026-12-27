<?php
/**
 * Encabezado.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

$zautoz_tienda = class_exists( 'WooCommerce' );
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
		<?php zautoz_logo(); ?>
		<?php if ( $zautoz_tienda ) : ?>
			<?php echo zautoz_search_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función. ?>
			<div class="accesos">
				<?php zautoz_dark_mode_button(); ?>
				<a class="acceso" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'Mi cuenta', 'zautoz' ); ?>">
					<?php zautoz_icon( 'cuenta' ); ?>
					<span class="acceso__texto"><?php esc_html_e( 'Mi cuenta', 'zautoz' ); ?></span>
				</a>
				<?php zautoz_wishlist_link(); ?>
				<?php echo zautoz_cart_link( 'cabecera' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función. ?>
			</div>
		<?php endif; ?>
		<nav class="menu" aria-label="<?php esc_attr_e( 'Principal', 'zautoz' ); ?>">
			<?php
			zautoz_categories_menu();
			zautoz_menu( 'primary' );
			?>
		</nav>
		<?php zautoz_branch_label(); ?>
		<button class="abrir-menu" type="button" popovertarget="panel-menu" aria-label="<?php esc_attr_e( 'Menú', 'zautoz' ); ?>"><?php zautoz_icon( 'menu' ); ?></button>
	</div>
</header>
