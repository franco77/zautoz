<?php
/**
 * Title: Portada de la tienda
 * Slug: zautoz/portada
 * Description: Apertura, categorías, beneficios, productos, promociones y marcas.
 * Categories: featured
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1280
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

$zautoz_tienda = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<!-- wp:media-text {"align":"full","mediaPosition":"right","mediaWidth":46,"className":"apertura"} -->
<div class="wp-block-media-text alignfull has-media-on-the-right is-stacked-on-mobile apertura" style="grid-template-columns:auto 46%"><div class="wp-block-media-text__content"><!-- wp:heading {"level":1,"fontSize":"portada"} -->
<h1 class="wp-block-heading has-portada-font-size"><?php esc_html_e( 'Tu caucho, por medida', 'zautoz' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Mira la medida en el costado de tu caucho y elígela aquí. Tenemos para moto y para carro.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:zautoz/medidas /-->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $zautoz_tienda ); ?>"><?php esc_html_e( 'Ver todos los productos', 'zautoz' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div><figure class="wp-block-media-text__media"></figure></div>
<!-- /wp:media-text -->

<!-- wp:zautoz/categorias {"align":"wide"} /-->

<!-- wp:columns {"align":"wide","className":"beneficios"} -->
<div class="wp-block-columns alignwide beneficios"><!-- wp:column {"className":"con-icono con-icono--tienda"} -->
<div class="wp-block-column con-icono con-icono--tienda"><!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'Retira en tienda', 'zautoz' ); ?></strong><br><?php esc_html_e( 'Compra aquí y pasa a buscarlo', 'zautoz' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"con-icono con-icono--escudo"} -->
<div class="wp-block-column con-icono con-icono--escudo"><!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'Garantía', 'zautoz' ); ?></strong><br><?php esc_html_e( 'En productos seleccionados. Regístrala desde tu cuenta', 'zautoz' ); ?></p>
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

<!-- wp:columns {"align":"wide","className":"promos"} -->
<div class="wp-block-columns alignwide promos"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:media-text {"mediaPosition":"right","isStackedOnMobile":false,"className":"promo","backgroundColor":"negro","textColor":"blanco"} -->
<div class="wp-block-media-text has-media-on-the-right promo has-blanco-color has-negro-background-color has-text-color has-background"><div class="wp-block-media-text__content"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Radiadores para tu carro', 'zautoz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Aveo, Optra, Spark, Civic y más.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/?s=radiador&post_type=product' ) ); ?>"><?php esc_html_e( 'Ver radiadores', 'zautoz' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div><figure class="wp-block-media-text__media"></figure></div>
<!-- /wp:media-text --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:media-text {"mediaPosition":"right","isStackedOnMobile":false,"className":"promo","backgroundColor":"fondo"} -->
<div class="wp-block-media-text has-media-on-the-right promo has-fondo-background-color has-background"><div class="wp-block-media-text__content"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Aceite para cada motor', 'zautoz' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Mineral, semisintético y sintético.', 'zautoz' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/?s=aceite&post_type=product' ) ); ?>"><?php esc_html_e( 'Ver aceites', 'zautoz' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div><figure class="wp-block-media-text__media"></figure></div>
<!-- /wp:media-text --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:zautoz/productos {"titulo":"<?php esc_html_e( 'Ofertas', 'zautoz' ); ?>","mostrar":"ofertas","cantidad":6,"align":"wide"} /-->

<!-- wp:zautoz/productos {"titulo":"<?php esc_html_e( 'Recién llegados', 'zautoz' ); ?>","mostrar":"recientes","cantidad":4,"align":"wide"} /-->

<!-- wp:zautoz/marcas {"align":"wide"} /-->

<!-- wp:zautoz/ayuda {"align":"wide"} /-->
