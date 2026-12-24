<?php
/**
 * Bloques de la portada. Se escriben solo en PHP: WordPress genera sus controles en el editor.
 *
 * Los textos y las fotos se guardan en la página. Los productos, categorías y marcas salen de WooCommerce.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'zautoz_register_blocks' );
add_filter( 'block_categories_all', 'zautoz_block_category' );

/**
 * Registra los bloques.
 */
function zautoz_register_blocks(): void {
	$text   = static fn( string $label, string $value = '' ): array => array(
		'type'    => 'string',
		'label'   => $label,
		'default' => $value,
	);
	$number = static fn( string $label, int $value ): array => array(
		'type'    => 'integer',
		'label'   => $label,
		'default' => $value,
	);

	$blocks = array(
		'slider'     => array(
			'title'       => __( 'Slider', 'zautoz' ),
			'description' => __( 'Los slides del menú Slider del panel. Sin slides, muestra el buscador de cauchos por medida.', 'zautoz' ),
			'icon'        => 'slides',
			'attributes'  => array(
				'segundos' => $number( __( 'Segundos por slide, de 4 a 30. Con 0 no avanza solo', 'zautoz' ), 7 ),
			),
		),
		'medidas'    => array(
			'title'       => __( 'Medidas de cauchos', 'zautoz' ),
			'description' => __( 'Enlaces a las medidas con más cauchos disponibles, o a las que escribas.', 'zautoz' ),
			'icon'        => 'tag',
			'attributes'  => array(
				'medidas'  => $text( __( 'Medidas, separadas por comas. Vacío: automáticas', 'zautoz' ) ),
				'cantidad' => $number( __( 'Cantidad', 'zautoz' ), 6 ),
			),
		),
		'categorias' => array(
			'title'       => __( 'Categorías con foto', 'zautoz' ),
			'description' => __( 'Las categorías principales con productos. La foto se cambia en Productos > Categorías.', 'zautoz' ),
			'icon'        => 'category',
			'attributes'  => array(
				'titulo'   => $text( __( 'Título', 'zautoz' ), __( 'Compra por categoría', 'zautoz' ) ),
				'cantidad' => $number( __( 'Cantidad', 'zautoz' ), 5 ),
			),
		),
		'productos'  => array(
			'title'       => __( 'Grupo de productos', 'zautoz' ),
			'description' => __( 'Productos disponibles que se actualizan solos. Si no hay, la sección no se muestra.', 'zautoz' ),
			'icon'        => 'products',
			'attributes'  => array(
				'titulo'    => $text( __( 'Título', 'zautoz' ), __( 'Productos destacados', 'zautoz' ) ),
				'mostrar'   => $text( __( 'Mostrar', 'zautoz' ), 'destacados' ) + array( 'enum' => array( 'destacados', 'vendidos', 'ofertas', 'recientes' ) ),
				'categoria' => $text( __( 'Solo de esta categoría (su slug). Vacío: todas', 'zautoz' ) ),
				'cantidad'  => $number( __( 'Cantidad', 'zautoz' ), 8 ),
			),
		),
		'promos'     => array(
			'title'       => __( 'Banners de productos', 'zautoz' ),
			'description' => __( 'Tipos de producto o productos con su foto, marca y precio. Salen de los más vendidos y cambian cada semana, o son los que escribas.', 'zautoz' ),
			'icon'        => 'megaphone',
			'attributes'  => array(
				'productos' => $text( __( 'Tipos en singular (radiador, filtro de aceite), nombres completos de productos o códigos, separados por comas. Vacío: automáticos', 'zautoz' ) ),
				'cantidad'  => $number( __( 'Cantidad, si son automáticos', 'zautoz' ), 2 ),
			),
		),
		'marcas'     => array(
			'title'       => __( 'Marcas', 'zautoz' ),
			'description' => __( 'Las marcas con más productos disponibles. El logo se pone en Productos > Marcas.', 'zautoz' ),
			'icon'        => 'awards',
			'attributes'  => array(
				'titulo'   => $text( __( 'Título', 'zautoz' ), __( 'Marcas que trabajamos', 'zautoz' ) ),
				'cantidad' => $number( __( 'Cantidad', 'zautoz' ), 12 ),
			),
		),
		'ayuda'      => array(
			'title'       => __( 'Banner de ayuda', 'zautoz' ),
			'description' => __( 'Invita a escribir a la tienda. Usa el WhatsApp de Personalizar > Sucursal o, si no hay, el teléfono, y enlaza la página de contacto.', 'zautoz' ),
			'icon'        => 'format-chat',
			'attributes'  => array(
				'pregunta' => $text( __( 'Título. Vacío: el de siempre', 'zautoz' ) ),
				'texto'    => $text( __( 'Texto. Vacío: el de siempre', 'zautoz' ) ),
			),
		),
	);

	foreach ( $blocks as $name => $block ) {
		register_block_type(
			"zautoz/{$name}",
			array_merge(
				$block,
				array(
					'api_version'     => 3,
					'category'        => 'zautoz',
					'render_callback' => static fn( $attributes ): string => zautoz_render_block( $name, (array) $attributes ),
					'supports'        => array(
						'autoRegister' => true,
						'align'        => array( 'wide', 'full' ),
						'html'         => false,
					),
				)
			)
		);
	}
}

/**
 * Agrupa los bloques del tema en el editor.
 *
 * @param array<int, array<string, mixed>> $categories Grupos.
 */
function zautoz_block_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'zautoz',
			'title' => __( 'Tienda Zautoz', 'zautoz' ),
		)
	);

	return $categories;
}

/**
 * Dibuja un bloque. Sin contenido no imprime nada en la tienda, y en el editor explica por qué.
 *
 * @param string               $name       Bloque.
 * @param array<string, mixed> $attributes Ajustes.
 */
function zautoz_render_block( string $name, array $attributes ): string {
	$count = min( 24, max( 1, (int) ( $attributes['cantidad'] ?? 1 ) ) );
	$class = "bloque-{$name}";

	switch ( $name ) {
		case 'slider':
			$content = zautoz_block_slider( (int) $attributes['segundos'] );
			break;
		case 'medidas':
			$content = zautoz_block_measures( (string) $attributes['medidas'], $count );
			break;
		case 'categorias':
			$content = zautoz_block_categories( $count );
			break;
		case 'productos':
			$content = zautoz_block_products( (string) $attributes['mostrar'], (string) $attributes['categoria'], $count );
			$class  .= ' bloque-productos--' . sanitize_html_class( (string) $attributes['mostrar'] );
			break;
		case 'promos':
			$content = zautoz_block_promos( (string) $attributes['productos'], $count );
			break;
		case 'marcas':
			$content = zautoz_block_brands( $count );
			break;
		default:
			$content = zautoz_help_section( trim( (string) $attributes['pregunta'] ), trim( (string) $attributes['texto'] ) );
	}

	if ( '' === $content ) {
		if ( ! wp_is_serving_rest_request() ) {
			return '';
		}
		$content = '<p>' . esc_html__( 'Esta sección no tiene contenido todavía, así que no se ve en la tienda.', 'zautoz' ) . '</p>';
	}

	$title = trim( (string) ( $attributes['titulo'] ?? '' ) );
	if ( '' !== $title ) {
		$content = '<h2>' . esc_html( $title ) . '</h2>' . $content;
	}

	return '<div ' . get_block_wrapper_attributes( array( 'class' => $class ) ) . '>' . $content . '</div>';
}

/**
 * Guarda un resultado hasta que cambie algún producto, o una hora como máximo.
 *
 * @param string   $key   Nombre.
 * @param callable $build Función que lo calcula.
 * @return array<int|string, mixed>
 */
function zautoz_cached( string $key, callable $build ): array {
	$version = WC_Cache_Helper::get_transient_version( 'product' );
	$cached  = get_transient( "zautoz_{$key}" );

	if ( is_array( $cached ) && ( $cached['version'] ?? '' ) === $version ) {
		return $cached['datos'];
	}

	$data = $build();
	set_transient(
		"zautoz_{$key}",
		array(
			'version' => $version,
			'datos'   => $data,
		),
		HOUR_IN_SECONDS
	);

	return $data;
}

/**
 * Enlaces a medidas de cauchos.
 *
 * @param string $written Medidas escritas en el bloque.
 * @param int    $count   Cantidad.
 */
function zautoz_block_measures( string $written, int $count ): string {
	$measures = array_filter( array_map( 'trim', explode( ',', $written ) ) );

	if ( ! $measures ) {
		$measures = array_map( 'strval', array_keys( zautoz_cached( 'medidas', 'zautoz_common_measures' ) ) );
	}

	$html = '';
	foreach ( array_slice( $measures, 0, $count ) as $measure ) {
		$url   = add_query_arg(
			array(
				's'         => rawurlencode( $measure ),
				'post_type' => 'product',
			),
			home_url( '/' )
		);
		$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $measure ) . '</a></li>';
	}

	return '' === $html ? '' : '<ul class="medidas">' . $html . '</ul>';
}

/**
 * Medidas con más cauchos disponibles.
 *
 * @return array<string, int>
 */
function zautoz_common_measures(): array {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Una sola lectura; el resultado se guarda en zautoz_cached().
	$titles = $wpdb->get_col(
		"SELECT productos.post_title FROM {$wpdb->posts} AS productos
		INNER JOIN {$wpdb->prefix}wc_product_meta_lookup AS datos ON datos.product_id = productos.ID AND datos.stock_status = 'instock'
		WHERE productos.post_type = 'product' AND productos.post_status = 'publish' AND productos.post_title LIKE '%caucho%'"
	);
	$totals = array_count_values( array_filter( array_map( 'zautoz_measure', $titles ) ) );
	arsort( $totals );

	return array_slice( $totals, 0, 24, true );
}

/**
 * Categorías principales con productos, de más a menos.
 *
 * @param int $count Cantidad.
 * @return WP_Term[]
 */
function zautoz_main_categories( int $count ): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => $count,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);

	return is_array( $terms ) ? $terms : array();
}

/**
 * Categorías principales con su foto.
 *
 * @param int $count Cantidad.
 */
function zautoz_block_categories( int $count ): string {
	$html = '';

	foreach ( zautoz_main_categories( $count ) as $term ) {
		$photo = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$photo = $photo ? $photo : zautoz_category_photo( $term->term_id );
		$html .= '<li><a class="categoria" href="' . esc_url( get_term_link( $term ) ) . '"><strong>' . esc_html( zautoz_soften( $term->name ) ) . '</strong>';
		if ( $photo ) {
			$html .= wp_get_attachment_image(
				$photo,
				'woocommerce_thumbnail',
				false,
				array(
					'alt'     => '',
					'sizes'   => '(max-width: 48rem) 45vw, 18rem',
					'loading' => 'lazy',
				)
			);
		}
		$html .= '</a></li>';
	}

	return '' === $html ? '' : '<ul class="categorias">' . $html . '</ul>';
}

/**
 * Tarjetas de productos disponibles. Lo ya mostrado en la página no se repite, salvo en las ofertas.
 *
 * Se prefieren los que tienen foto; si no alcanzan, se completa con los demás.
 * Si hay destacados agotados, su lugar lo toman los más vendidos o, sin ventas, los recientes.
 *
 * @param string $show     destacados, vendidos, ofertas o recientes.
 * @param string $category Slug de la categoría, o vacío.
 * @param int    $count    Cantidad.
 */
function zautoz_block_products( string $show, string $category, int $count ): string {
	static $shown = array();

	$args = array(
		'status'       => 'publish',
		'visibility'   => 'catalog',
		'stock_status' => 'instock',
		'has_password' => false,
		'limit'        => $count,
		'orderby'      => 'date',
		'order'        => 'DESC',
		'return'       => 'ids',
		'exclude'      => $shown,
	);

	if ( '' !== $category ) {
		$args['category'] = array( sanitize_title( $category ) );
	}
	if ( 'destacados' === $show ) {
		$args['featured'] = true;
	} elseif ( 'vendidos' === $show ) {
		$args['include'] = array_diff( array_map( 'intval', zautoz_cached( 'vendidos', 'zautoz_best_sellers' ) ), $shown );
		$args['orderby'] = 'include';
		$args['order']   = 'ASC';
		unset( $args['exclude'] );
		if ( ! $args['include'] ) {
			return '';
		}
	} elseif ( 'ofertas' === $show ) {
		$args['include'] = wc_get_product_ids_on_sale();
		unset( $args['exclude'] );
		if ( ! $args['include'] ) {
			return '';
		}
	}

	$with_photo = array(
		'meta_key'     => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Pocas filas, y solo en la portada.
		'meta_value'   => 0, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		'meta_compare' => '>',
		'meta_type'    => 'NUMERIC',
	);

	$ids = wc_get_products( $args + $with_photo );
	if ( count( $ids ) < $count ) {
		$ids = array_slice( array_unique( array_merge( $ids, wc_get_products( $args ) ) ), 0, $count );
	}
	if ( ! $ids ) {
		return '';
	}
	if ( 'destacados' === $show && count( $ids ) < $count ) {
		unset( $args['featured'] );
		$best = array_diff( array_map( 'intval', zautoz_cached( 'vendidos', 'zautoz_best_sellers' ) ), $shown, $ids );
		if ( $best ) {
			$ids = array_merge(
				$ids,
				wc_get_products(
					array_merge(
						$args,
						array(
							'include' => $best,
							'exclude' => array(),
							'orderby' => 'include',
							'order'   => 'ASC',
							'limit'   => $count - count( $ids ),
						)
					)
				)
			);
		}
		// Una tienda nueva todavía no tiene ventas.
		if ( count( $ids ) < $count ) {
			$args['exclude'] = array_merge( $shown, $ids );
			$args['limit']   = $count - count( $ids );
			$ids             = array_merge( $ids, wc_get_products( $args + $with_photo ) );
		}
	}
	$shown = array_values( array_unique( array_merge( $shown, $ids ) ) );

	return zautoz_products_list( $ids, 'zautoz' );
}

/**
 * Productos disponibles más vendidos, con foto. Cuenta todas las ventas que registra WooCommerce.
 *
 * @return string[]
 */
function zautoz_best_sellers(): array {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Una sola lectura; el resultado se guarda en zautoz_cached().
	return (array) $wpdb->get_col(
		"SELECT datos.product_id FROM {$wpdb->prefix}wc_product_meta_lookup AS datos
		INNER JOIN {$wpdb->posts} AS productos ON productos.ID = datos.product_id AND productos.post_type = 'product' AND productos.post_status = 'publish'
		INNER JOIN {$wpdb->postmeta} AS fotos ON fotos.post_id = datos.product_id AND fotos.meta_key = '_thumbnail_id' AND fotos.meta_value > 0
		WHERE datos.stock_status = 'instock' AND datos.total_sales > 0
		ORDER BY datos.total_sales DESC, datos.product_id DESC
		LIMIT 60"
	);
}

/**
 * Foto para una categoría que no tiene: la de su producto más vendido.
 *
 * @param int $category ID de la categoría.
 */
function zautoz_category_photo( int $category ): int {
	$found = zautoz_cached(
		"foto_{$category}",
		static function () use ( $category ): array {
			global $wpdb;

			$children = get_term_children( $category, 'product_cat' );
			$terms    = implode( ',', array_map( 'absint', array_merge( array( $category ), is_array( $children ) ? $children : array() ) ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Una sola lectura; el resultado se guarda en zautoz_cached().
			return (array) $wpdb->get_col(
				"SELECT fotos.meta_value FROM {$wpdb->prefix}wc_product_meta_lookup AS datos
				INNER JOIN {$wpdb->posts} AS productos ON productos.ID = datos.product_id AND productos.post_type = 'product' AND productos.post_status = 'publish'
				INNER JOIN {$wpdb->postmeta} AS fotos ON fotos.post_id = datos.product_id AND fotos.meta_key = '_thumbnail_id' AND fotos.meta_value > 0
				INNER JOIN {$wpdb->term_relationships} AS relaciones ON relaciones.object_id = datos.product_id
				INNER JOIN {$wpdb->term_taxonomy} AS taxonomias ON taxonomias.term_taxonomy_id = relaciones.term_taxonomy_id AND taxonomias.term_id IN ( {$terms} )" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Solo números enteros.
				. ' ORDER BY datos.total_sales DESC, datos.product_id DESC LIMIT 1'
			);
		}
	);

	return (int) ( $found[0] ?? 0 );
}

/**
 * Rejilla de tarjetas con los productos indicados, en ese orden.
 *
 * @param int[]  $ids  Productos.
 * @param string $name Nombre de la lista para WooCommerce.
 */
function zautoz_products_list( array $ids, string $name ): string {
	$query = new WP_Query(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'post__in'            => $ids,
			'orderby'             => 'post__in',
			'posts_per_page'      => count( $ids ),
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);
	update_post_thumbnail_cache( $query );

	ob_start();
	wc_set_loop_prop( 'name', $name );
	woocommerce_product_loop_start();
	while ( $query->have_posts() ) {
		$query->the_post();
		wc_get_template_part( 'content', 'product' );
	}
	woocommerce_product_loop_end();
	wc_reset_loop();
	wp_reset_postdata();

	return (string) ob_get_clean();
}

/**
 * Marcas con más productos disponibles, por orden alfabético. Con logo, si la marca lo tiene en WooCommerce.
 *
 * @param int $count Cantidad.
 */
function zautoz_block_brands( int $count ): string {
	$brands = array_slice( zautoz_cached( 'marcas_total', 'zautoz_common_brands' ), 0, $count );
	if ( ! $brands ) {
		return '';
	}

	// Carga las marcas y sus logos en una sola vez.
	get_terms(
		array(
			'taxonomy' => 'product_brand',
			'include'  => array_map( 'absint', array_column( $brands, 'id' ) ),
		)
	);
	$logos = array();
	foreach ( $brands as $brand ) {
		$logos[ $brand['id'] ] = (int) get_term_meta( (int) $brand['id'], 'thumbnail_id', true );
	}
	_prime_post_caches( array_filter( $logos ), false );

	$html = '';
	usort( $brands, static fn( array $a, array $b ): int => strcasecmp( $a['nombre'], $b['nombre'] ) );
	foreach ( $brands as $brand ) {
		$url = get_term_link( (int) $brand['id'], 'product_brand' );
		if ( ! is_string( $url ) ) {
			continue;
		}

		$name = zautoz_plain_text( $brand['nombre'] );
		$logo = $logos[ $brand['id'] ] ? wp_get_attachment_image(
			$logos[ $brand['id'] ],
			'medium',
			false,
			array(
				'alt'     => $name,
				'sizes'   => '10rem',
				'loading' => 'lazy',
			)
		) : '';
		// El nombre se ajusta al ancho de la casilla según sus letras.
		$html .= '<li><a href="' . esc_url( $url ) . '">' . ( $logo ? $logo : '<strong style="--letras:' . max( 1, mb_strlen( $name ) ) . '">' . esc_html( $name ) . '</strong>' );
		/* translators: %s: cantidad de productos disponibles. */
		$html .= '<span>' . esc_html( sprintf( _n( '%s producto', '%s productos', (int) $brand['total'], 'zautoz' ), number_format_i18n( (int) $brand['total'] ) ) ) . '</span></a></li>';
	}

	return '' === $html ? '' : '<ul class="marcas">' . $html . '</ul>';
}

/**
 * Marcas ordenadas por cantidad de productos disponibles.
 *
 * @return array<int, array{id: string, nombre: string, total: string}>
 */
function zautoz_common_brands(): array {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Una sola lectura; el resultado se guarda en zautoz_cached().
	return (array) $wpdb->get_results(
		"SELECT terminos.term_id AS id, terminos.name AS nombre, COUNT( DISTINCT productos.ID ) AS total
		FROM {$wpdb->terms} AS terminos
		INNER JOIN {$wpdb->term_taxonomy} AS taxonomias ON taxonomias.term_id = terminos.term_id AND taxonomias.taxonomy = 'product_brand'
		INNER JOIN {$wpdb->term_relationships} AS relaciones ON relaciones.term_taxonomy_id = taxonomias.term_taxonomy_id
		INNER JOIN {$wpdb->posts} AS productos ON productos.ID = relaciones.object_id AND productos.post_type = 'product' AND productos.post_status = 'publish'
		INNER JOIN {$wpdb->prefix}wc_product_meta_lookup AS datos ON datos.product_id = productos.ID AND datos.stock_status = 'instock'
		GROUP BY terminos.term_id, terminos.name
		ORDER BY total DESC
		LIMIT 24",
		ARRAY_A
	);
}
