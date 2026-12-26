<?php
/**
 * Title: Nosotros
 * Slug: zautoz/nosotros
 * Description: Historia con foto y datos, visión y misión, y banner de ayuda. Para la plantilla Con cabecera.
 * Categories: about
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1280
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:columns {"align":"wide","className":"historia"} -->
<div class="wp-block-columns alignwide historia"><!-- wp:column {"width":"58%"} -->
<div class="wp-block-column" style="flex-basis:58%"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Quiénes somos', 'zautoz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Cuenta aquí cómo empezó la tienda: el año, la ciudad y qué vendían.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Explica qué ofrecen hoy y por qué los clientes confían en ustedes.', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%"><!-- wp:image -->
<figure class="wp-block-image"><img alt=""/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"cifras"} -->
<div class="wp-block-group cifras"><!-- wp:paragraph -->
<p><strong>2005</strong> <?php esc_html_e( 'Año en que empezó la tienda', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>+60</strong> <?php esc_html_e( 'Años de experiencia del equipo', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"align":"wide","className":"principios"} -->
<div class="wp-block-columns alignwide principios"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:image -->
<figure class="wp-block-image"><img alt=""/></figure>
<!-- /wp:image -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Nuestra visión', 'zautoz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Escribe aquí a dónde quiere llegar la tienda.', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:image -->
<figure class="wp-block-image"><img alt=""/></figure>
<!-- /wp:image -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Nuestra misión', 'zautoz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Escribe aquí qué hace la tienda por sus clientes.', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:zautoz/ayuda {"align":"wide"} /-->
