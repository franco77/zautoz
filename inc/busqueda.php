<?php
/**
 * Búsqueda de productos por nombre, medida y código, con sugerencias.
 *
 * Las medidas se escriben de muchas formas (90/90-18, 90-90-18, 185/65R14, 20W50).
 * Aquí se tratan como iguales. El código se busca en el SKU de WooCommerce.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

const ZAUTOZ_SUGERENCIAS = 6;

add_filter( 'posts_search', 'zautoz_search_sql', 20, 2 );
add_filter( 'posts_search_orderby', 'zautoz_search_orderby', 20, 2 );
add_action( 'rest_api_init', 'zautoz_register_search_route' );
add_filter( 'get_product_search_form', 'zautoz_search_form' );

/**
 * Indica si la consulta es una búsqueda de productos de la tienda.
 *
 * @param WP_Query $query Consulta.
 */
function zautoz_is_product_search( WP_Query $query ): bool {
	if ( '' === trim( (string) $query->get( 's' ) ) || 'product' !== $query->get( 'post_type' ) ) {
		return false;
	}

	return (bool) $query->get( 'zautoz_busqueda' ) || ( ! is_admin() && $query->is_main_query() );
}

/**
 * Separa la búsqueda en palabras y une las medidas escritas con espacios.
 *
 * @param string $text Texto buscado.
 * @return string[]
 */
function zautoz_search_words( string $text ): array {
	$text  = (string) preg_replace( '/(?<=\d)\s*([-\/])\s*(?=\d)/', '$1', $text );
	$text  = (string) preg_replace( '/(?<=\d)\s+(R\d)/i', '$1', $text );
	$words = preg_split( '/[\s,;"]+/', $text, -1, PREG_SPLIT_NO_EMPTY );

	return array_slice( array_unique( $words ? $words : array() ), 0, 8 );
}

/**
 * Expresión regular para una medida, o una cadena vacía si la palabra no lo es.
 *
 * Solo contiene cifras, letras y separadores fijos, nunca texto libre.
 *
 * @param string $word Palabra buscada.
 */
function zautoz_measure_pattern( string $word ): string {
	if ( ctype_digit( $word ) || ! preg_match( '/^\d+(?:[-\/.]*[WR]?[-\/.]*\d+)+$/i', $word ) ) {
		return '';
	}

	preg_match_all( '/\d+|W/i', $word, $parts );

	return '(^|[^0-9])' . implode( '[-/. ]*R?[-/. ]*', $parts[0] ) . '([^0-9]|$)';
}

/**
 * Condición SQL: todas las palabras deben aparecer en el título, la descripción o el SKU.
 *
 * @param string   $search SQL de WordPress.
 * @param WP_Query $query  Consulta.
 */
function zautoz_search_sql( $search, WP_Query $query ) {
	global $wpdb;

	if ( ! zautoz_is_product_search( $query ) ) {
		return $search;
	}

	$sql = '';
	foreach ( zautoz_search_words( (string) $query->get( 's' ) ) as $word ) {
		$like    = '%' . $wpdb->esc_like( $word ) . '%';
		$measure = zautoz_measure_pattern( $word );

		$sql .= $wpdb->prepare(
			" AND ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s OR {$wpdb->posts}.post_content LIKE %s
				OR {$wpdb->posts}.ID IN (
					SELECT IF( con_sku.post_parent > 0, con_sku.post_parent, con_sku.ID )
					FROM {$wpdb->prefix}wc_product_meta_lookup AS tabla
					INNER JOIN {$wpdb->posts} AS con_sku ON con_sku.ID = tabla.product_id
					WHERE tabla.sku LIKE %s AND con_sku.post_status = 'publish'
				)",
			$like,
			$like,
			$like,
			$like
		);
		$sql .= '' === $measure ? ' )' : $wpdb->prepare( " OR {$wpdb->posts}.post_title REGEXP %s )", $measure );
	}

	if ( '' === $sql ) {
		return $search;
	}

	if ( ! is_user_logged_in() ) {
		$sql .= " AND {$wpdb->posts}.post_password = ''";
	}

	return $sql;
}

/**
 * Orden: código exacto, disponibles, coincidencias en el título y nombre.
 *
 * @param string   $orderby SQL de WordPress.
 * @param WP_Query $query   Consulta.
 */
function zautoz_search_orderby( $orderby, WP_Query $query ) {
	global $wpdb;

	if ( ! zautoz_is_product_search( $query ) ) {
		return $orderby;
	}

	$text  = trim( (string) $query->get( 's' ) );
	$words = zautoz_search_words( $text );
	$first = $words[0] ?? $text;

	return $wpdb->prepare(
		"( SELECT MAX( ( tabla.sku = %s ) * 2 + ( tabla.stock_status <> 'outofstock' ) ) FROM {$wpdb->prefix}wc_product_meta_lookup AS tabla WHERE tabla.product_id = {$wpdb->posts}.ID ) DESC,
		{$wpdb->posts}.post_title LIKE %s DESC, {$wpdb->posts}.post_title ASC",
		$text,
		'%' . $wpdb->esc_like( $first ) . '%'
	);
}

/**
 * Registra la ruta de sugerencias: /wp-json/zautoz/v1/buscar?q=
 */
function zautoz_register_search_route(): void {
	register_rest_route(
		'zautoz/v1',
		'/buscar',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'zautoz_search_suggestions',
			// Pública: solo devuelve productos que ya se ven en el catálogo.
			'permission_callback' => '__return_true',
			'args'                => array(
				'q' => array(
					'type'              => 'string',
					'required'          => true,
					'minLength'         => 2,
					'maxLength'         => 80,
					'sanitize_callback' => 'sanitize_text_field',
					'validate_callback' => 'rest_validate_request_arg',
				),
			),
		)
	);
}

/**
 * Devuelve los primeros productos que coinciden.
 *
 * @param WP_REST_Request $request Petición.
 */
function zautoz_search_suggestions( WP_REST_Request $request ): WP_REST_Response {
	$terms  = wc_get_product_visibility_term_ids();
	$hidden = array( $terms['exclude-from-search'] );

	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$hidden[] = $terms['outofstock'];
	}

	$query = new WP_Query(
		array(
			'post_type'       => 'product',
			'post_status'     => 'publish',
			's'               => $request['q'],
			'posts_per_page'  => ZAUTOZ_SUGERENCIAS,
			'zautoz_busqueda' => true,
			'tax_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Es la visibilidad del catálogo.
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => array_filter( $hidden ),
					'operator' => 'NOT IN',
				),
			),
		)
	);

	// Carga todas las fotos en una sola consulta.
	update_post_thumbnail_cache( $query );

	$products = array();
	foreach ( $query->posts as $post ) {
		$product = wc_get_product( $post );
		if ( ! $product ) {
			continue;
		}

		$image      = $product->get_image_id() ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_gallery_thumbnail' ) : '';
		$products[] = array(
			'nombre'     => zautoz_soften( zautoz_plain_text( $product->get_name() ) ),
			'url'        => $product->get_permalink(),
			'codigo'     => zautoz_code( $product ),
			'precio'     => zautoz_plain_price( $product ),
			'imagen'     => $image ? $image : '',
			'disponible' => $product->is_in_stock(),
		);
	}

	$response = rest_ensure_response(
		array(
			'productos' => $products,
			'total'     => (int) $query->found_posts,
		)
	);

	if ( ! is_user_logged_in() ) {
		$response->header( 'Cache-Control', 'public, max-age=60' );
	}

	return $response;
}

/**
 * Quita el HTML y las entidades. El navegador lo inserta como texto, no como HTML.
 *
 * @param string $html Texto con HTML.
 */
function zautoz_plain_text( string $html ): string {
	return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Precio en texto simple.
 *
 * @param WC_Product $product Producto.
 */
function zautoz_plain_price( WC_Product $product ): string {
	if ( '' === $product->get_price() ) {
		return __( 'Precio a consultar', 'zautoz' );
	}

	$price = zautoz_plain_text( wc_price( wc_get_price_to_display( $product ) ) );

	/* translators: %s: precio más bajo de un producto con variaciones. */
	return $product->is_type( array( 'variable', 'grouped' ) ) ? sprintf( __( 'Desde %s', 'zautoz' ), $price ) : $price;
}

/**
 * Formulario de búsqueda de productos. Sustituye también al de WooCommerce.
 */
function zautoz_search_form(): string {
	$id = wp_unique_id( 'buscar-' );

	ob_start();
	?>
	<form class="buscador" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search" data-buscador>
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Buscar repuestos', 'zautoz' ); ?></label>
		<input id="<?php echo esc_attr( $id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'Busca por nombre, medida o código', 'zautoz' ); ?>" maxlength="80" autocomplete="off" required>
		<input type="hidden" name="post_type" value="product">
		<button type="submit" aria-label="<?php esc_attr_e( 'Buscar', 'zautoz' ); ?>"><?php zautoz_icon( 'buscar' ); ?></button>
	</form>
	<?php
	return (string) ob_get_clean();
}
