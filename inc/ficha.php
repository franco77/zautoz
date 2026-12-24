<?php
/**
 * Ficha de producto y vista rápida, construidas con los hooks de WooCommerce.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );

add_action( 'woocommerce_before_single_product_summary', 'zautoz_product_gallery', 20 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_reference', 4 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_price', 10 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_no_points', 14 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_unavailable', 30 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_whatsapp', 32 );
add_action( 'woocommerce_single_product_summary', 'zautoz_product_notes', 40 );
add_action( 'woocommerce_after_single_product_summary', 'zautoz_product_details', 10 );

add_filter( 'woocommerce_get_availability', 'zautoz_availability', 10, 2 );
add_filter( 'woocommerce_product_single_add_to_cart_text', 'zautoz_single_button_text', 10, 2 );
add_action( 'woocommerce_after_shop_loop_item', 'zautoz_quick_view_button', 21 );
add_action( 'wc_ajax_zautoz_vista', 'zautoz_quick_view' );

/**
 * Fotos del producto. Con varias, se deslizan y tienen miniaturas; funciona sin JavaScript.
 */
function zautoz_product_gallery(): void {
	global $product;

	// Al elegir una variación, WooCommerce cambia la foto de su propia galería.
	if ( $product->is_type( 'variable' ) ) {
		woocommerce_show_product_images();
		return;
	}

	$photos = array_values( array_filter( array_unique( array_map( 'absint', array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) ), 'wp_attachment_is_image' ) );
	$saving = zautoz_saving( $product );
	$title  = zautoz_soften( zautoz_plain_text( $product->get_name() ) );

	echo '<div class="ficha__galeria">';
	if ( $saving > 0 ) {
		/* translators: %s: importe rebajado. */
		echo '<span class="etiqueta">' . wp_kses_post( sprintf( __( 'Ahorra %s', 'zautoz' ), wc_price( $saving ) ) ) . '</span>';
	}

	if ( ! $photos ) {
		echo '<div class="ficha__foto">';
		zautoz_product_photo( $product );
		echo '</div></div>';
		return;
	}

	$several = count( $photos ) > 1;
	echo '<div class="ficha__fotos"' . ( $several ? ' tabindex="0" role="group" aria-label="' . esc_attr__( 'Fotos del producto', 'zautoz' ) . '"' : '' ) . '>';
	foreach ( $photos as $index => $photo ) {
		echo '<div class="ficha__foto" id="foto-' . absint( $index + 1 ) . '">' . wp_get_attachment_image(
			$photo,
			'woocommerce_single',
			false,
			array(
				/* translators: 1: producto, 2: número de foto. */
				'alt'           => $index ? sprintf( __( '%1$s, foto %2$d', 'zautoz' ), $title, $index + 1 ) : $title,
				'sizes'         => '(max-width: 48rem) 100vw, 41rem',
				'loading'       => $index ? 'lazy' : 'eager',
				'fetchpriority' => $index ? 'auto' : 'high',
			)
		) . '</div>';
	}
	echo '</div>';

	if ( $several ) {
		echo '<ul class="ficha__miniaturas">';
		foreach ( $photos as $index => $photo ) {
			/* translators: %d: número de foto. */
			$label = sprintf( __( 'Ver foto %d', 'zautoz' ), $index + 1 );
			echo '<li><a href="#foto-' . absint( $index + 1 ) . '" aria-label="' . esc_attr( $label ) . '">' . wp_get_attachment_image( $photo, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) ) . '</a></li>';
		}
		echo '</ul>';
	}
	echo '</div>';
}

/**
 * Marca, con enlace a sus productos, y código.
 */
function zautoz_product_reference(): void {
	global $product;

	$brands = get_the_terms( $product->get_id(), 'product_brand' );

	echo '<p class="ficha__ref">';
	foreach ( is_array( $brands ) ? $brands : array() as $brand ) {
		echo '<a href="' . esc_url( get_term_link( $brand ) ) . '">' . esc_html( $brand->name ) . '</a>';
	}
	if ( '' !== zautoz_code( $product ) ) {
		/* translators: %s: código del producto. */
		echo '<span>' . wp_kses_post( sprintf( __( 'Código %s', 'zautoz' ), '<span class="sku">' . esc_html( trim( $product->get_sku() ) ) . '</span>' ) ) . '</span>';
	}
	echo '</p>';
}

/**
 * Precio.
 */
function zautoz_product_price(): void {
	global $product;

	$price = $product->get_price_html();

	echo '<div class="precio price">';
	if ( '' === $price ) {
		echo '<span class="precio__consultar">' . esc_html__( 'Precio a consultar', 'zautoz' ) . '</span>';
	} else {
		echo $price; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de WooCommerce, igual que en su plantilla price.php.
	}
	echo '</div>';
}

/**
 * Disponibilidad con las mismas palabras que las tarjetas.
 *
 * @param array<string, string> $availability Texto y clase.
 * @param WC_Product            $product      Producto.
 */
function zautoz_availability( $availability, $product ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $availability;
	}

	return array(
		'availability' => zautoz_stock_text( $product ),
		'class'        => ( $availability['class'] ?? '' ) . ' existencias' . ( $product->is_in_stock() ? '' : ' existencias--no' ),
	);
}

/**
 * Texto del botón de compra.
 *
 * @param string     $text    Texto de WooCommerce.
 * @param WC_Product $product Producto.
 */
function zautoz_single_button_text( $text, $product ) {
	return $product->is_type( array( 'simple', 'variable' ) ) ? __( 'Agregar al carrito', 'zautoz' ) : $text;
}

/**
 * Mensaje de WhatsApp sobre un producto.
 *
 * @param WC_Product $product Producto.
 */
function zautoz_product_whatsapp_url( WC_Product $product ): string {
	/* translators: 1: nombre del producto, 2: enlace. */
	return zautoz_whatsapp_url( sprintf( __( 'Hola, quiero consultar por: %1$s %2$s', 'zautoz' ), zautoz_soften( zautoz_plain_text( $product->get_name() ) ), $product->get_permalink() ) );
}

/**
 * No promete puntos por un producto que no se puede comprar. WC Rewards los muestra con prioridad 15.
 */
function zautoz_product_no_points(): void {
	global $product;

	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		remove_action( 'woocommerce_single_product_summary', array( 'WC_Rewards_Product_Display', 'display_single_product_points' ), 15 );
	}
}

/**
 * Si el producto no se puede comprar, ofrece ver otros de su categoría.
 */
function zautoz_product_unavailable(): void {
	global $product;

	if ( ! $product->is_type( 'simple' ) || ( $product->is_purchasable() && $product->is_in_stock() ) ) {
		return;
	}

	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( is_array( $terms ) ) {
		/* translators: %s: categoría. */
		echo '<p class="ficha__alternativa"><a class="boton boton--borde" href="' . esc_url( get_term_link( $terms[0] ) ) . '">' . esc_html( sprintf( __( 'Ver más en %s', 'zautoz' ), zautoz_soften( $terms[0]->name ) ) ) . '</a></p>';
	}
}

/**
 * Enlace para preguntar por el producto.
 */
function zautoz_product_whatsapp(): void {
	global $product;

	$url = zautoz_product_whatsapp_url( $product );
	if ( '' !== $url ) {
		echo '<a class="ficha__whatsapp" href="' . esc_url( $url ) . '">';
		zautoz_icon( 'chat' );
		echo esc_html__( 'Preguntar por WhatsApp', 'zautoz' ) . '</a>';
	}
}

/**
 * Retiro en tienda y garantía.
 */
function zautoz_product_notes(): void {
	global $product;

	$branch = zautoz_sucursal( 'nombre' );
	$pickup = '' === $branch ? __( 'Retiro en tienda', 'zautoz' ) : sprintf(
		/* translators: %s: nombre de la sucursal. */
		__( 'Retiro en la sucursal %s', 'zautoz' ),
		$branch
	);
	$pickup = implode( '. ', array_filter( array( $pickup, zautoz_sucursal( 'direccion' ), zautoz_sucursal( 'horario' ) ) ) );

	echo '<ul class="ficha__notas"><li>';
	zautoz_icon( 'tienda' );
	echo '<span>' . esc_html( $pickup ) . '</span></li>';

	$months = zautoz_warranty_months( $product->get_id() );
	if ( $months ) {
		echo '<li>';
		zautoz_icon( 'escudo' );
		/* translators: %d: meses de garantía. */
		echo '<span>' . esc_html( sprintf( _n( 'Garantía de %d mes. Regístrala desde tu cuenta', 'Garantía de %d meses. Regístrala desde tu cuenta', $months, 'zautoz' ), $months ) ) . '</span></li>';
	}
	echo '</ul>';
}

/**
 * Meses de garantía según el plugin WC Garantías, o cero.
 *
 * @param int $product_id Producto.
 */
function zautoz_warranty_months( int $product_id ): int {
	if ( ! function_exists( 'wc_garantias_product_has_warranty' ) || ! wc_garantias_product_has_warranty( $product_id ) ) {
		return 0;
	}

	return (int) wc_garantias_get_product_warranty_months( $product_id );
}

/**
 * Separa la descripción en texto útil y referencias del fabricante.
 *
 * Muchas repiten el título y el código, que ya se ven en la ficha. No modifica el producto.
 *
 * @param WC_Product $product Producto.
 * @return array{texto: string[], referencias: string[]}|null Nada si la descripción tiene formato propio.
 */
function zautoz_description_parts( WC_Product $product ): ?array {
	$raw = $product->get_short_description( 'edit' ) . "\n" . $product->get_description( 'edit' );

	// Tablas, imágenes, enlaces, bloques o shortcodes: se muestra tal como se escribió.
	if ( preg_match( '~<(?!/?(?:ul|ol|li|p|br|strong|b|em|i|span)\b)|\[\w~i', $raw ) ) {
		return null;
	}

	$same     = static fn( string $text ): string => (string) preg_replace( '/[^a-z0-9]+/', '', strtolower( remove_accents( $text ) ) );
	$skip     = array( '', $same( $product->get_name() ), $same( 'COD' . $product->get_sku() ), $same( $product->get_sku() ) );
	$warranty = zautoz_warranty_months( $product->get_id() ) > 0;
	$parts    = array(
		'texto'       => array(),
		'referencias' => array(),
	);

	foreach ( (array) preg_split( '~\R|<br\s*/?>|</(?:li|p)>~i', $raw ) as $line ) {
		$line = trim( (string) preg_replace( '/\s+/u', ' ', zautoz_plain_text( (string) $line ) ) );
		$key  = $same( $line );
		if ( in_array( $key, $skip, true ) ) {
			continue;
		}
		$skip[] = $key;
		// El código oficial es el SKU, y la garantía la dice su plugin.
		if ( preg_match( '/^COD\b[\s.:]*\S+$/i', $line ) || ( $warranty && preg_match( '/^\d+ MES(ES)? DE GARANT[IÍ]A$/iu', $line ) ) ) {
			continue;
		}
		if ( preg_match( '~^(?:(?=[^,]*\d)[A-Z0-9][A-Z0-9./-]{2,}(?:, ?|$))+$~i', $line ) ) {
			array_push( $parts['referencias'], ...array_map( 'trim', array_filter( explode( ',', $line ) ) ) );
		} else {
			$parts['texto'][] = zautoz_soften( $line );
		}
	}

	$parts['referencias'] = array_values( array_unique( $parts['referencias'] ) );

	return $parts;
}

/**
 * Pestañas: descripción con los datos, valoraciones y las que añadan los plugins.
 *
 * Usa las clases de WooCommerce, cuyo script las maneja. Sin JavaScript se ven todas seguidas.
 */
function zautoz_product_details(): void {
	global $product;

	$parts = zautoz_description_parts( $product );
	$tabs  = apply_filters( 'woocommerce_product_tabs', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de WooCommerce.
	$text  = null === $parts || $parts['texto'];

	unset( $tabs['description'], $tabs['additional_information'] );
	$tabs = array_filter( $tabs, static fn( $tab ): bool => ! empty( $tab['title'] ) && is_callable( $tab['callback'] ?? null ) );
	$tabs = array(
		'description' => array(
			'title'    => $text ? __( 'Descripción', 'zautoz' ) : __( 'Datos del producto', 'zautoz' ),
			'callback' => static fn() => zautoz_product_description( $parts ),
		),
	) + $tabs;

	echo '<div class="woocommerce-tabs wc-tabs-wrapper pestanas"><ul class="tabs wc-tabs" role="tablist">';
	foreach ( $tabs as $key => $tab ) {
		$first = 'description' === $key;
		printf(
			'<li role="presentation" class="%1$s_tab%2$s" id="tab-title-%1$s"><a href="#tab-%1$s" role="tab" aria-controls="tab-%1$s" aria-selected="%3$s">%4$s</a></li>',
			esc_attr( $key ),
			$first ? ' active' : '',
			$first ? 'true' : 'false',
			wp_kses_post( $tab['title'] )
		);
	}
	echo '</ul>';
	foreach ( $tabs as $key => $tab ) {
		printf( '<div class="panel wc-tab" id="tab-%1$s" role="tabpanel" aria-labelledby="tab-title-%1$s">', esc_attr( $key ) );
		call_user_func( $tab['callback'], $key, $tab );
		echo '</div>';
	}
	do_action( 'woocommerce_product_after_tabs' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de WooCommerce.
	echo '</div>';
}

/**
 * Contenido de la primera pestaña: el texto, si lo hay, y la tabla de datos.
 *
 * @param array{texto: string[], referencias: string[]}|null $parts Partes de la descripción, o nada si tiene formato propio.
 */
function zautoz_product_description( ?array $parts ): void {
	global $product;

	$text = null === $parts || $parts['texto'];

	echo '<div class="detalles' . ( $text ? '' : ' detalles--datos' ) . '">';
	if ( $text ) {
		echo '<section><h2 class="screen-reader-text">' . esc_html__( 'Descripción', 'zautoz' ) . '</h2>';
		if ( null === $parts ) {
			the_content();
		} else {
			foreach ( $parts['texto'] as $line ) {
				echo '<p>' . esc_html( $line ) . '</p>';
			}
		}
		echo '</section>';
	}

	echo '<section><h2' . ( $text ? '' : ' class="screen-reader-text"' ) . '>' . esc_html__( 'Datos del producto', 'zautoz' ) . '</h2><table class="datos"><tbody>';
	foreach ( zautoz_product_data( $product, $parts['referencias'] ?? array() ) as $label => $value ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . wp_kses_post( $value ) . '</td></tr>';
	}
	echo '</tbody></table></section></div>';
}

/**
 * Filas de la tabla de datos: nombre y valor en HTML ya escapado.
 *
 * @param WC_Product $product    Producto.
 * @param string[]   $references Referencias del fabricante.
 * @return array<string, string>
 */
function zautoz_product_data( WC_Product $product, array $references ): array {
	$id   = $product->get_id();
	$rows = array(
		__( 'Medida', 'zautoz' )      => esc_html( zautoz_measure( $product->get_name() ) ),
		__( 'Marca', 'zautoz' )       => (string) get_the_term_list( $id, 'product_brand', '', ', ' ),
		__( 'Código', 'zautoz' )      => esc_html( zautoz_code( $product ) ),
		__( 'Referencias', 'zautoz' ) => esc_html( implode( ', ', $references ) ),
	);

	$links = array();
	$terms = get_the_terms( $id, 'product_cat' );
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$links[] = '<a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( zautoz_soften( $term->name ) ) . '</a>';
	}
	$rows[ __( 'Categoría', 'zautoz' ) ] = implode( ', ', $links );

	if ( $product->has_weight() ) {
		$rows[ __( 'Peso', 'zautoz' ) ] = esc_html( wc_format_weight( $product->get_weight() ) );
	}
	if ( $product->has_dimensions() ) {
		$rows[ __( 'Dimensiones', 'zautoz' ) ] = esc_html( zautoz_plain_text( wc_format_dimensions( $product->get_dimensions( false ) ) ) );
	}
	foreach ( $product->get_attributes() as $attribute ) {
		if ( $attribute instanceof WC_Product_Attribute && $attribute->get_visible() ) {
			$rows[ wc_attribute_label( $attribute->get_name(), $product ) ] = esc_html( $product->get_attribute( $attribute->get_name() ) );
		}
	}

	return array_filter( $rows, static fn( string $value ): bool => '' !== $value );
}

/**
 * Botón de vista rápida en las tarjetas.
 */
function zautoz_quick_view_button(): void {
	global $product;

	/* translators: %s: nombre del producto. */
	echo '<button type="button" class="ver-rapido" data-vista="' . absint( $product->get_id() ) . '" aria-label="' . esc_attr( sprintf( __( 'Vista rápida: %s', 'zautoz' ), zautoz_soften( zautoz_plain_text( $product->get_name() ) ) ) ) . '">';
	zautoz_icon( 'ojo' );
	echo '</button>';
}

/**
 * Contenido de la vista rápida. Es público y de solo lectura.
 */
function zautoz_quick_view(): void {
	global $post, $product;

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No cambia nada: muestra un producto publicado.
	$id      = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$product = wc_get_product( $id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Global de WooCommerce.

	if ( ! $product || 'publish' !== $product->get_status() || $product->is_type( 'variation' ) || post_password_required( $product->get_id() ) ) {
		wp_die( '', '', array( 'response' => 404 ) );
	}

	$post = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Las plantillas de WooCommerce lo necesitan.
	setup_postdata( $post );
	$title = get_the_title( $post );

	echo '<div class="rapida__foto">';
	if ( $product->get_image_id() ) {
		echo wp_get_attachment_image( (int) $product->get_image_id(), 'woocommerce_single', false, array( 'alt' => zautoz_plain_text( $title ) ) );
	} else {
		zautoz_product_photo( $product );
	}
	echo '</div><div class="rapida__datos">';
	zautoz_product_reference();
	echo '<h2>' . wp_kses_post( $title ) . '</h2>';
	zautoz_product_price();
	if ( $product->is_type( 'simple' ) ) {
		woocommerce_template_single_add_to_cart();
	} else {
		woocommerce_template_loop_add_to_cart();
	}
	if ( function_exists( 'zz_deseos_button' ) ) {
		zz_deseos_button( $product->get_id(), $title, true );
	}
	zautoz_product_whatsapp();
	echo '<p><a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'Ver todos los detalles', 'zautoz' ) . '</a></p></div>';
	wp_die();
}
