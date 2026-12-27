<?php
/**
 * Title: Nosotros
 * Slug: zautoz/nosotros
 * Description: Historia con foto y datos, franja con visión y misión, y banner de ayuda. Para la plantilla Con cabecera.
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
<div class="wp-block-column" style="flex-basis:58%"><!-- wp:paragraph {"className":"historia__lugar"} -->
<p class="historia__lugar"><?php esc_html_e( 'Ciudad · Desde 2005', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Quiénes somos', 'zautoz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"historia__inicio"} -->
<p class="historia__inicio"><?php esc_html_e( 'Cuenta aquí cómo empezó la tienda: el año, la ciudad y qué vendían.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Explica qué ofrecen hoy y por qué los clientes confían en ustedes.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"historia__lista"} -->
<p class="historia__lista"><?php esc_html_e( 'Qué repuestos ofrecemos:', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"etiquetas"} -->
<ul class="wp-block-list etiquetas"><!-- wp:list-item -->
<li><?php esc_html_e( 'Frenos', 'zautoz' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Suspensión', 'zautoz' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Motor', 'zautoz' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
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

<!-- wp:group {"align":"full","className":"proposito"} -->
<div class="wp-block-group alignfull proposito"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Nuestro propósito y compromiso', 'zautoz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Resume en una frase cómo atienden a sus clientes.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:columns {"className":"principios"} -->
<div class="wp-block-columns principios"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:image -->
<figure class="wp-block-image"><img alt=""/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Nuestra visión', 'zautoz' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Escribe aquí a dónde quiere llegar la tienda.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"detalle detalle--equipo"} -->
<p class="detalle detalle--equipo"><strong><?php esc_html_e( 'Equipo competente', 'zautoz' ); ?></strong><br><?php esc_html_e( 'Explica por qué su equipo da confianza.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"detalle"} -->
<p class="detalle"><strong><?php esc_html_e( 'Soluciones oportunas', 'zautoz' ); ?></strong><br><?php esc_html_e( 'Explica qué tan rápido responden.', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:image -->
<figure class="wp-block-image"><img alt=""/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Nuestra misión', 'zautoz' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Escribe aquí qué hace la tienda por sus clientes.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"detalle detalle--envio"} -->
<p class="detalle detalle--envio"><strong><?php esc_html_e( 'Entregas confiables', 'zautoz' ); ?></strong><br><?php esc_html_e( 'Explica cómo entregan los repuestos.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"detalle detalle--asesor"} -->
<p class="detalle detalle--asesor"><strong><?php esc_html_e( 'Asesoramiento personalizado', 'zautoz' ); ?></strong><br><?php esc_html_e( 'Explica cómo ayudan a elegir la pieza.', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:zautoz/ayuda {"align":"wide"} /-->
