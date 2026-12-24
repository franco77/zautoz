<?php
/**
 * Title: Portada de la tienda
 * Slug: zautoz/portada
 * Description: Slider, categorías, beneficios, productos, promociones y marcas.
 * Categories: featured
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1280
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:zautoz/slider {"align":"full"} /-->

<!-- wp:zautoz/categorias {"align":"wide"} /-->

<!-- wp:columns {"align":"wide","className":"beneficios"} -->
<div class="wp-block-columns alignwide beneficios"><!-- wp:column {"className":"con-icono con-icono--tienda"} -->
<div class="wp-block-column con-icono con-icono--tienda"><!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'Retira en tienda', 'zautoz' ); ?></strong><br><?php esc_html_e( 'Compra aquí y pasa a buscarlo', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"con-icono con-icono--escudo"} -->
<div class="wp-block-column con-icono con-icono--escudo"><!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'Paga al retirar', 'zautoz' ); ?></strong><br><?php esc_html_e( 'También por transferencia o cheque', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"con-icono con-icono--punto"} -->
<div class="wp-block-column con-icono con-icono--punto"><!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'Suma puntos', 'zautoz' ); ?></strong><br><?php esc_html_e( 'Úsalos en otra compra', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"con-icono con-icono--chat"} -->
<div class="wp-block-column con-icono con-icono--chat"><!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'Te asesoramos', 'zautoz' ); ?></strong><br><?php esc_html_e( 'Te ayudamos a elegir la pieza correcta', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:zautoz/productos {"align":"wide"} /-->

<!-- wp:zautoz/promos {"align":"wide"} /-->

<!-- wp:zautoz/productos {"titulo":"<?php esc_html_e( 'Ofertas', 'zautoz' ); ?>","mostrar":"ofertas","cantidad":6,"align":"wide"} /-->

<!-- wp:zautoz/productos {"titulo":"<?php esc_html_e( 'Recién llegados', 'zautoz' ); ?>","mostrar":"recientes","cantidad":4,"align":"wide"} /-->

<!-- wp:zautoz/marcas {"align":"wide"} /-->

<!-- wp:zautoz/ayuda {"align":"wide"} /-->
