<?php
/**
 * Banners de la portada: tipos de producto (radiadores, aceites...) con datos del inventario.
 *
 * El tipo es la primera palabra del título, como lo escriben las tiendas: "RADIADOR AVEO...".
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

// Entre cuántos tipos rotan los banners automáticos.
const ZAUTOZ_TIPOS_PROMO = 6;

/**
 * Dibuja los banners. Lo que no existe o está agotado no sale, y el editor lo avisa.
 *
 * @param string $custom Tipos o productos escritos en el editor, o vacío para elegir los tipos solo.
 * @param int    $count  Cantidad de banners automáticos. Los escritos salen todos.
 */
function zautoz_block_promos( string $custom, int $count ): string {
	$wanted = array_slice( array_filter( array_map( 'trim', explode( ',', sanitize_text_field( $custom ) ) ) ), 0, 12 );
	if ( ! $wanted ) {
		$wanted = zautoz_weekly_types( array_column( zautoz_cached( 'tipos', 'zautoz_common_types' ), 'tipo' ), $count, (int) current_time( 'W' ) );
	}

	$html    = '';
	$shown   = 0;
	$missing = array();
	foreach ( $wanted as $text ) {
		$data = zautoz_cached( 'banner_' . md5( $text ), static fn(): array => zautoz_promo_data( $text ) );
		if ( $data ) {
			$html .= zautoz_promo( $data, 0 === $shown % 2 );
			++$shown;
		} else {
			$missing[] = $text;
		}
	}

	$html = '' === $html ? '' : '<ul class="promos">' . $html . '</ul>';
	if ( $missing && wp_is_serving_rest_request() ) {
		/* translators: %s: textos que no se encontraron. */
		$html .= '<p><strong>' . esc_html( sprintf( __( 'No sale: %s. En esta tienda no hay productos disponibles con ese nombre o código.', 'zautoz' ), implode( ', ', $missing ) ) ) . '</strong></p>';
	}

	return $html;
}

/**
 * Un banner.
 *
 * @param array<string, mixed> $data Datos de zautoz_promo_data().
 * @param bool                 $dark Si va sobre negro.
 */
function zautoz_promo( array $data, bool $dark ): string {
	$html = '<li class="promo' . ( $dark ? ' promo--negro' : '' ) . '"><div class="promo__texto"><h2>' . esc_html( $data['nombre'] ) . '</h2>';
	if ( $data['marcas'] ) {
		$html .= '<p>' . esc_html( implode( ', ', $data['marcas'] ) ) . '</p>';
	}
	if ( $data['precio'] > 0 ) {
		$price = zautoz_plain_text( wc_price( $data['precio'] ) );
		/* translators: %s: precio más bajo. */
		$html .= '<p class="promo__precio">' . esc_html( $data['desde'] ? sprintf( __( 'Desde %s', 'zautoz' ), $price ) : $price ) . '</p>';
	}
	$html .= '<a class="promo__boton" href="' . esc_url( $data['url'] ) . '">' . esc_html( $data['boton'] ) . '</a></div>';
	if ( $data['foto'] ) {
		$html .= wp_get_attachment_image(
			$data['foto'],
			'woocommerce_single',
			false,
			array(
				'alt'     => '',
				'sizes'   => '(max-width: 48rem) 40vw, 20rem',
				'loading' => 'lazy',
			)
		);
	}

	return $html . '</li>';
}

/**
 * Datos del banner: un producto, si el texto es su nombre completo o su código; si no, un tipo.
 *
 * @param string $text Texto escrito.
 * @return array<string, mixed> Vacío si no hay nada disponible.
 */
function zautoz_promo_data( string $text ): array {
	$product = zautoz_promo_product( $text );
	if ( $product ) {
		$brands = get_the_terms( $product->get_id(), 'product_brand' );

		return array(
			'nombre' => zautoz_soften( zautoz_plain_text( $product->get_name() ) ),
			'marcas' => is_array( $brands ) ? array( zautoz_soften( zautoz_plain_text( $brands[0]->name ) ) ) : array(),
			'precio' => (float) wc_get_price_to_display( $product ),
			'desde'  => ! $product->is_type( 'simple' ),
			'foto'   => (int) $product->get_image_id(),
			'url'    => $product->get_permalink(),
			'boton'  => __( 'Ver producto', 'zautoz' ),
		);
	}

	$data = zautoz_type_data( $text );
	if ( ! $data ) {
		return array();
	}

	$name = zautoz_plural_type( $text );

	return $data + array(
		'nombre' => $name,
		'desde'  => true,
		'url'    => add_query_arg(
			array(
				's'         => rawurlencode( $text ),
				'post_type' => 'product',
			),
			home_url( '/' )
		),
		/* translators: %s: tipo de producto en plural. */
		'boton'  => sprintf( __( 'Ver %s', 'zautoz' ), mb_strtolower( $name ) ),
	);
}

/**
 * Producto disponible con ese nombre completo o ese código.
 *
 * @param string $text Nombre, sin importar las mayúsculas, o código.
 */
function zautoz_promo_product( string $text ): ?WC_Product {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- El resultado se guarda en zautoz_cached().
	$id      = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT productos.ID FROM {$wpdb->posts} AS productos
			INNER JOIN {$wpdb->prefix}wc_product_meta_lookup AS datos ON datos.product_id = productos.ID AND datos.stock_status = 'instock'
			WHERE productos.post_type = 'product' AND productos.post_status = 'publish' AND productos.post_password = ''
			AND ( productos.post_title IN ( %s, %s ) OR datos.sku = %s )
			ORDER BY productos.ID DESC LIMIT 1",
			$text,
			esc_html( $text ),
			$text
		)
	);
	$product = $id ? wc_get_product( $id ) : null;

	return $product && $product->is_visible() ? $product : null;
}

/**
 * Tipos que tocan esta semana. Avanza de grupo en grupo y vuelve a empezar.
 *
 * @param string[] $types Tipos, del más al menos vendido.
 * @param int      $count Cuántos se muestran.
 * @param int      $week  Número de semana.
 * @return string[]
 */
function zautoz_weekly_types( array $types, int $count, int $week ): array {
	$total = count( $types );
	if ( $total <= $count ) {
		return $types;
	}

	$start = ( $week * $count ) % $total;

	return array_slice( array_merge( $types, $types ), $start, $count );
}

/**
 * Tipos de producto más vendidos que tienen existencias y fotos. Sin ventas, los que más productos tienen.
 *
 * Los cauchos no entran: la portada ya empieza con ellos.
 *
 * @return array<int, array{tipo: string}>
 */
function zautoz_common_types(): array {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Una sola lectura; el resultado se guarda en zautoz_cached().
	$words = $wpdb->get_col(
		"SELECT LOWER( SUBSTRING_INDEX( TRIM( productos.post_title ), ' ', 1 ) ) AS tipo
		FROM {$wpdb->posts} AS productos
		INNER JOIN {$wpdb->prefix}wc_product_meta_lookup AS datos ON datos.product_id = productos.ID AND datos.stock_status = 'instock'
		LEFT JOIN {$wpdb->postmeta} AS fotos ON fotos.post_id = productos.ID AND fotos.meta_key = '_thumbnail_id' AND fotos.meta_value > 0
		WHERE productos.post_type = 'product' AND productos.post_status = 'publish' AND productos.post_password = ''
		GROUP BY tipo
		HAVING COUNT( DISTINCT productos.ID ) >= 5 AND COUNT( DISTINCT fotos.post_id ) >= 3
		ORDER BY SUM( datos.total_sales ) DESC, COUNT( DISTINCT productos.ID ) DESC
		LIMIT 30"
	);

	$types = array();
	foreach ( $words as $word ) {
		// "filtro" y "filtros" son el mismo tipo; una sigla o un código no es un tipo.
		$key = (string) preg_replace( '/s$/', '', remove_accents( $word ) );
		if ( preg_match( '/^\p{L}{5,}$/u', $word ) && 'caucho' !== $key ) {
			$types[ $key ] ??= array( 'tipo' => (string) preg_replace( '/(?<=[aeiouáéó])s$/u', '', $word ) );
		}
	}

	return array_slice( array_values( $types ), 0, ZAUTOZ_TIPOS_PROMO );
}

/**
 * Precio más bajo, foto y marcas de los productos disponibles de un tipo.
 *
 * @param string $type Comienzo del título.
 * @return array{precio: float, foto: int, marcas: string[]}|array{}
 */
function zautoz_type_data( string $type ): array {
	$ids = wc_get_products(
		array(
			'status'       => 'publish',
			'visibility'   => 'search',
			'stock_status' => 'instock',
			'has_password' => false,
			'include'      => zautoz_type_ids( $type ),
			'limit'        => -1,
			'orderby'      => 'include',
			'return'       => 'ids',
		)
	);
	if ( ! $ids ) {
		return array();
	}

	global $wpdb;
	$list = implode( ',', array_map( 'absint', $ids ) );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Solo números enteros; el resultado se guarda en zautoz_cached().
	$price  = (float) $wpdb->get_var( "SELECT MIN( min_price ) FROM {$wpdb->prefix}wc_product_meta_lookup WHERE min_price > 0 AND product_id IN ( {$list} )" );
	$photo  = (int) $wpdb->get_var( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value > 0 AND post_id IN ( {$list} ) ORDER BY FIELD( post_id, {$list} ) LIMIT 1" );
	$brands = $wpdb->get_col(
		"SELECT terminos.name FROM {$wpdb->term_relationships} AS relaciones
		INNER JOIN {$wpdb->term_taxonomy} AS taxonomias ON taxonomias.term_taxonomy_id = relaciones.term_taxonomy_id AND taxonomias.taxonomy = 'product_brand'
		INNER JOIN {$wpdb->terms} AS terminos ON terminos.term_id = taxonomias.term_id
		WHERE relaciones.object_id IN ( {$list} )
		GROUP BY terminos.term_id, terminos.name
		ORDER BY COUNT(*) DESC, terminos.name
		LIMIT 3"
	);
	// phpcs:enable

	return array(
		'precio' => $price,
		'foto'   => $photo,
		'marcas' => array_map( static fn( string $name ): string => zautoz_soften( zautoz_plain_text( $name ) ), $brands ),
	);
}

/**
 * Productos disponibles cuyo título empieza por el tipo, del más al menos vendido.
 *
 * @param string $type Comienzo del título.
 * @return int[] Si no hay ninguno, un cero: WooCommerce toma una lista vacía por "todos".
 */
function zautoz_type_ids( string $type ): array {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- El resultado se guarda en zautoz_cached().
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT productos.ID FROM {$wpdb->posts} AS productos
			INNER JOIN {$wpdb->prefix}wc_product_meta_lookup AS datos ON datos.product_id = productos.ID AND datos.stock_status = 'instock'
			WHERE productos.post_type = 'product' AND productos.post_status = 'publish' AND productos.post_title LIKE %s
			ORDER BY datos.total_sales DESC, productos.ID DESC",
			$wpdb->esc_like( $type ) . '%'
		)
	);

	return $ids ? array_map( 'absint', $ids ) : array( 0 );
}

/**
 * Pone en plural la primera palabra: "filtro de aceite" da "Filtros de aceite".
 *
 * @param string $type Tipo.
 */
function zautoz_plural_type( string $type ): string {
	list( $word, $rest ) = array_pad( explode( ' ', mb_strtolower( $type ), 2 ), 2, '' );

	if ( preg_match( '/[aeiouáéó]$/u', $word ) ) {
		$word .= 's';
	} elseif ( preg_match( '/z$/', $word ) ) {
		$word = substr( $word, 0, -1 ) . 'ces';
	} elseif ( preg_match( '/[^s]$/u', $word ) ) {
		// "Tensión" pierde la tilde en "tensiones".
		$word = strtr( $word, array( 'ión' => 'ion' ) ) . 'es';
	}

	$name = trim( "{$word} {$rest}" );

	return mb_strtoupper( mb_substr( $name, 0, 1 ) ) . mb_substr( $name, 1 );
}
