<?php
/**
 * Menús, enlaces de la cuenta y contador del carrito.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_add_to_cart_fragments', 'zautoz_cart_fragments' );

/**
 * Imprime un menú. Si no hay ninguno asignado, muestra las categorías con más productos.
 *
 * @param string $location Ubicación del menú.
 * @param int    $depth    Niveles.
 */
function zautoz_menu( string $location, int $depth = 1 ): void {
	wp_nav_menu(
		array(
			'theme_location' => $location,
			'container'      => false,
			'depth'          => $depth,
			'menu_class'     => 'menu-lista',
			'menu_id'        => wp_unique_id( "menu-{$location}-" ),
			'fallback_cb'    => 'zautoz_categories_list',
		)
	);
}

/**
 * Botón al final del panel del menú: WhatsApp o, si no hay, el teléfono.
 */
function zautoz_menu_contact(): void {
	$chat  = zautoz_whatsapp_url( __( 'Hola, estoy buscando un repuesto:', 'zautoz' ) );
	$phone = zautoz_sucursal( 'telefono' );
	if ( '' === $chat && '' === $phone ) {
		return;
	}

	echo '<a class="panel-menu__contacto" href="' . esc_url( '' !== $chat ? $chat : zautoz_phone_url( $phone ) ) . '">';
	zautoz_icon( '' !== $chat ? 'chat' : 'telefono' );
	/* translators: %s: teléfono. */
	echo esc_html( '' !== $chat ? __( 'Escríbenos por WhatsApp', 'zautoz' ) : sprintf( __( 'Llamar al %s', 'zautoz' ), $phone ) ) . '</a>';
}

/**
 * Categorías con productos, agrupadas por su categoría superior y de más a menos productos.
 *
 * Se leen una vez por página. No incluye la que WooCommerce pone a los productos sin clasificar.
 *
 * @return array<int, WP_Term[]>
 */
function zautoz_categories(): array {
	static $groups = null;

	if ( null !== $groups ) {
		return $groups;
	}

	$groups = array();
	$terms  = taxonomy_exists( 'product_cat' ) ? get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
		)
	) : array();
	$terms  = array_filter(
		is_array( $terms ) ? $terms : array(),
		static fn( WP_Term $term ): bool => (int) get_option( 'default_product_cat' ) !== $term->term_id && ! preg_match( '/^(sin-categor|uncategorized)/', $term->slug )
	);

	// WooCommerce cuenta solo lo que se ve en la tienda: una categoría en cero abriría una página vacía.
	$visible = array_filter( $terms, static fn( WP_Term $term ): bool => $term->count > 0 );
	$terms   = $visible ? $visible : $terms;
	usort( $terms, static fn( WP_Term $a, WP_Term $b ): int => $b->count <=> $a->count );

	foreach ( $terms as $term ) {
		$groups[ $term->parent ][] = $term;
	}

	return $groups;
}

/**
 * Enlace a una categoría.
 *
 * @param WP_Term $category Categoría.
 */
function zautoz_category_link( WP_Term $category ): string {
	return sprintf(
		'<a href="%s"%s>%s</a>',
		esc_url( get_term_link( $category ) ),
		is_tax( 'product_cat', $category->term_id ) ? ' aria-current="page"' : '',
		esc_html( zautoz_soften( $category->name ) )
	);
}

/**
 * Lista las categorías principales con más productos.
 *
 * @param bool $all Si las demás quedan detrás de "Ver todas las categorías".
 */
function zautoz_categories_list( $all = false ): void {
	$categories = zautoz_categories()[0] ?? array();
	if ( ! $categories ) {
		return;
	}

	$items = array_map( static fn( WP_Term $category ): string => '<li>' . zautoz_category_link( $category ) . '</li>', $categories );
	$rest  = true === $all ? array_slice( $items, 5 ) : array();

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en zautoz_category_link().
	echo '<ul>' . implode( '', array_slice( $items, 0, 5 ) ) . '</ul>';
	if ( $rest ) {
		echo '<details class="mas-categorias"><summary>' . esc_html__( 'Ver todas las categorías', 'zautoz' ) . '</summary><ul>' . implode( '', $rest ) . '</ul></details>';
	}
	// phpcs:enable
}

/**
 * Botón "Categorías" del encabezado. Al pasar el ratón o tocarlo muestra todas, con sus subcategorías.
 */
function zautoz_categories_menu(): void {
	$groups = zautoz_categories();
	if ( empty( $groups[0] ) ) {
		return;
	}
	?>
	<div class="menu-categorias" data-menu-categorias>
		<button type="button" aria-expanded="false" aria-controls="todas-las-categorias"><?php zautoz_icon( 'menu' ); ?><?php esc_html_e( 'Categorías', 'zautoz' ); ?></button>
		<div class="menu-categorias__panel" id="todas-las-categorias">
			<ul>
				<?php
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en zautoz_category_link().
				foreach ( $groups[0] as $category ) {
					echo '<li>' . zautoz_category_link( $category );
					if ( isset( $groups[ $category->term_id ] ) ) {
						echo '<ul><li>' . implode( '</li><li>', array_map( 'zautoz_category_link', $groups[ $category->term_id ] ) ) . '</li></ul>';
					}
					echo '</li>';
				}
				// phpcs:enable
				?>
			</ul>
			<a class="menu-categorias__todo" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Ver todos los productos', 'zautoz' ); ?></a>
		</div>
	</div>
	<?php
}

/**
 * Lista las secciones de Mi cuenta. Incluye las que añadan los plugins (garantías, puntos).
 */
function zautoz_account_list(): void {
	if ( ! function_exists( 'wc_get_account_menu_items' ) ) {
		return;
	}

	$items = array_diff_key( wc_get_account_menu_items(), array_flip( array( 'dashboard', 'downloads', 'edit-address', 'edit-account', 'customer-logout' ) ) );

	echo '<ul>';
	printf( '<li><a href="%s">%s</a></li>', esc_url( wc_get_page_permalink( 'myaccount' ) ), esc_html__( 'Mi cuenta', 'zautoz' ) );
	foreach ( $items as $endpoint => $label ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( wc_get_account_endpoint_url( $endpoint ) ), esc_html( $label ) );
	}
	echo '</ul>';
}

/**
 * Enlace a la lista de deseos, si hay un plugin que la lleve. El script de ZZ Deseos llena el contador.
 */
function zautoz_wishlist_link(): void {
	$own = function_exists( 'zz_deseos_url' );
	$url = '';

	if ( $own ) {
		$url = zz_deseos_url();
	} elseif ( function_exists( 'zautoz_wpc_wishlist_url' ) ) {
		$url = zautoz_wpc_wishlist_url();
	}

	if ( '' === $url ) {
		return;
	}

	echo '<a class="acceso" href="' . esc_url( $url ) . '"' . ( $own ? ' data-abrir-deseos' : '' ) . '>';
	zautoz_icon( 'corazon' );
	echo '<span class="acceso__texto">' . esc_html__( 'Deseos', 'zautoz' ) . '</span>' . ( $own ? '<span class="acceso__cuenta" data-zz-deseos-total hidden></span>' : '' ) . '</a>';
}

/**
 * Enlace al carrito con su contador.
 *
 * @param string $place cabecera o barra.
 */
function zautoz_cart_link( string $place ): string {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	/* translators: %d: cantidad de productos en el carrito. */
	$label = sprintf( _n( 'Carrito, %d producto', 'Carrito, %d productos', $count, 'zautoz' ), $count );

	ob_start();
	?>
	<a class="acceso carrito-<?php echo esc_attr( $place ); ?>" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
		<?php zautoz_icon( 'carro' ); ?>
		<span class="acceso__texto"><?php esc_html_e( 'Carrito', 'zautoz' ); ?></span>
		<?php if ( $count ) : ?>
			<span class="acceso__cuenta"><?php echo esc_html( $count > 99 ? '99+' : (string) $count ); ?></span>
		<?php endif; ?>
	</a>
	<?php
	return trim( (string) ob_get_clean() );
}

/**
 * Actualiza el contador cuando WooCommerce agrega un producto sin recargar la página.
 *
 * @param array<string,string> $fragments HTML por selector.
 */
function zautoz_cart_fragments( $fragments ) {
	$fragments['a.carrito-cabecera'] = zautoz_cart_link( 'cabecera' );
	$fragments['a.carrito-barra']    = zautoz_cart_link( 'barra' );

	return $fragments;
}

/**
 * Imprime el logotipo, o el nombre de la tienda si no hay.
 */
function zautoz_logo(): void {
	if ( has_custom_logo() ) {
		echo '<div class="placa">';
		the_custom_logo();
		echo '</div>';
		return;
	}

	printf( '<a class="nombre-tienda" href="%s" rel="home">%s</a>', esc_url( home_url( '/' ) ), esc_html( get_bloginfo( 'name' ) ) );
}

/**
 * Imprime el nombre de la sucursal, si se ha configurado.
 */
function zautoz_branch_label(): void {
	$name = zautoz_sucursal( 'nombre' );

	if ( '' !== $name ) {
		/* translators: %s: nombre de la sucursal. */
		printf( '<p class="sucursal">%s</p>', esc_html( sprintf( __( 'Sucursal %s', 'zautoz' ), $name ) ) );
	}
}

/**
 * Cabecera de página: ruta, título, texto y una foto; si no hay foto, la huella.
 *
 * @param string $title Título, o vacío para no mostrarlo.
 * @param string $text  Texto en HTML ya limpio, o vacío.
 * @param string $photo Etiqueta de zautoz_header_photo(), o vacío.
 */
function zautoz_page_header( string $title, string $text, string $photo ): void {
	echo '<header class="cabecera-pagina cabecera-pagina--catalogo' . ( '' === $photo ? ' con-huella' : '' ) . '"><div class="marco"><div>';
	if ( function_exists( 'woocommerce_breadcrumb' ) ) {
		woocommerce_breadcrumb();
	}
	if ( '' !== $title ) {
		echo '<h1>' . esc_html( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ) ) . '</h1>';
	}
	if ( '' !== $text ) {
		echo '<div class="cabecera-pagina__texto">' . wp_kses_post( $text ) . '</div>';
	}
	echo '</div>' . $photo . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Etiqueta creada por wp_get_attachment_image().
	if ( '' === $photo ) {
		echo '<div class="huella cabecera-pagina__huella--catalogo" aria-hidden="true"></div>';
	}
	echo '</header>';
}

/**
 * Foto para la cabecera de página, o una cadena vacía.
 *
 * @param int $photo Imagen.
 */
function zautoz_header_photo( int $photo ): string {
	return $photo ? wp_get_attachment_image(
		$photo,
		class_exists( 'WooCommerce' ) ? 'woocommerce_thumbnail' : 'medium',
		false,
		array(
			'class'   => 'cabecera-pagina__foto',
			'alt'     => '',
			'sizes'   => '(max-width: 48rem) 7rem, 13rem',
			'loading' => false,
		)
	) : '';
}
