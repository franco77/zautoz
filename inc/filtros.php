<?php
/**
 * Filtros del catálogo por marca, precio y oferta.
 *
 * Son un formulario GET: funcionan sin JavaScript y sus enlaces se pueden compartir.
 * Parámetros: marca[], precio_min, precio_max y oferta=1.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'posts_clauses', 'zautoz_filter_clauses', 20, 2 );
add_filter( 'woocommerce_redirect_single_search_result', 'zautoz_keep_filtered_results' );
add_filter( 'wp_robots', 'zautoz_filtered_robots' );
add_filter( 'woocommerce_page_title', 'zautoz_sale_title' );

/**
 * Lee y valida los filtros de la dirección.
 *
 * @return array{marcas: array<string, WP_Term>, min: float|null, max: float|null, oferta: bool}
 */
function zautoz_filters(): array {
	static $filters = null;

	if ( null !== $filters ) {
		return $filters;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Solo lectura: filtra un listado público.
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Se sanea abajo, valor a valor.
	$slugs = isset( $_GET['marca'] ) ? array_slice( (array) wp_unslash( $_GET['marca'] ), 0, 30 ) : array();
	$min   = zautoz_price_value( isset( $_GET['precio_min'] ) ? wp_unslash( $_GET['precio_min'] ) : '' );
	$max   = zautoz_price_value( isset( $_GET['precio_max'] ) ? wp_unslash( $_GET['precio_max'] ) : '' );
	$sale  = isset( $_GET['oferta'] ) && '1' === $_GET['oferta'];
	// phpcs:enable

	$slugs  = array_filter( array_map( 'sanitize_title', array_filter( $slugs, 'is_string' ) ) );
	$brands = array();

	if ( $slugs && ! is_tax( 'product_brand' ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_brand',
				'slug'       => array_unique( $slugs ),
				'hide_empty' => false,
			)
		);
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$brands[ $term->slug ] = $term;
		}
	}

	if ( null !== $min && null !== $max && $min > $max ) {
		list( $min, $max ) = array( $max, $min );
	}

	$filters = array(
		'marcas' => $brands,
		'min'    => $min,
		'max'    => $max,
		'oferta' => $sale,
	);

	return $filters;
}

/**
 * Convierte un precio escrito por el cliente. Admite coma decimal.
 *
 * @param mixed $value Valor recibido.
 */
function zautoz_price_value( $value ): ?float {
	$value = is_string( $value ) ? str_replace( ',', '.', trim( $value ) ) : '';

	return preg_match( '/^\d{1,7}(\.\d{1,4})?$/', $value ) ? (float) $value : null;
}

/**
 * Indica si hay algún filtro activo.
 */
function zautoz_has_filters(): bool {
	$filters = zautoz_filters();

	return $filters['marcas'] || $filters['oferta'] || null !== $filters['min'] || null !== $filters['max'];
}

/**
 * Aplica los filtros a la consulta principal del catálogo.
 *
 * La marca se añade al final: la consulta sin ella sirve para contar los productos de cada marca.
 *
 * @param string[] $clauses Partes de la consulta.
 * @param WP_Query $query   Consulta.
 */
function zautoz_filter_clauses( $clauses, WP_Query $query ) {
	global $wpdb;

	if ( is_admin() || ! $query->is_main_query() || 'product_query' !== $query->get( 'wc_query' ) ) {
		return $clauses;
	}

	$filters = zautoz_filters();

	if ( null !== $filters['min'] || null !== $filters['max'] ) {
		$clauses['where'] .= $wpdb->prepare(
			" AND {$wpdb->posts}.ID IN ( SELECT precios.product_id FROM {$wpdb->prefix}wc_product_meta_lookup AS precios WHERE precios.max_price > 0 AND precios.max_price >= %f AND precios.min_price <= %f )",
			$filters['min'] ?? 0,
			$filters['max'] ?? 99999999
		);
	}

	if ( $filters['oferta'] ) {
		$ids = implode( ',', array_map( 'absint', wc_get_product_ids_on_sale() ) );

		$clauses['where'] .= " AND {$wpdb->posts}.ID IN ( " . ( '' === $ids ? '0' : $ids ) . ' )';
	}

	zautoz_brand_source( "SELECT {$wpdb->posts}.ID FROM {$wpdb->posts} {$clauses['join']} WHERE 1=1 {$clauses['where']}" );

	if ( $filters['marcas'] ) {
		$ids = implode( ',', array_map( 'absint', wp_list_pluck( $filters['marcas'], 'term_taxonomy_id' ) ) );

		$clauses['where'] .= " AND {$wpdb->posts}.ID IN ( SELECT marcas.object_id FROM {$wpdb->term_relationships} AS marcas WHERE marcas.term_taxonomy_id IN ( {$ids} ) )";
	}

	return $clauses;
}

/**
 * Guarda, o devuelve, la consulta del listado sin el filtro de marca.
 *
 * @param string|null $sql Consulta que se guarda.
 */
function zautoz_brand_source( ?string $sql = null ): string {
	static $source = '';

	if ( null !== $sql ) {
		$source = $sql;
	}

	return $source;
}

/**
 * Marcas del listado actual con su cantidad de productos. Las elegidas van primero.
 *
 * @return array<int, object{name: string, slug: string, total: int}>
 */
function zautoz_brand_options(): array {
	global $wpdb;

	$source = zautoz_brand_source();
	if ( '' === $source || is_tax( 'product_brand' ) ) {
		return array();
	}

	// $source es la consulta que WordPress y WooCommerce ya prepararon para este listado.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	$brands = $wpdb->get_results(
		"SELECT terminos.name, terminos.slug, COUNT( DISTINCT relaciones.object_id ) AS total
		FROM {$wpdb->term_relationships} AS relaciones
		INNER JOIN {$wpdb->term_taxonomy} AS taxonomias ON taxonomias.term_taxonomy_id = relaciones.term_taxonomy_id AND taxonomias.taxonomy = 'product_brand'
		INNER JOIN {$wpdb->terms} AS terminos ON terminos.term_id = taxonomias.term_id
		WHERE relaciones.object_id IN ( {$source} )
		GROUP BY terminos.term_id, terminos.name, terminos.slug
		ORDER BY terminos.name"
	);
	// phpcs:enable

	$chosen  = zautoz_filters()['marcas'];
	$options = array();
	foreach ( $chosen as $slug => $term ) {
		$options[ $slug ] = (object) array(
			'name'  => $term->name,
			'slug'  => (string) $slug,
			'total' => 0,
		);
	}
	foreach ( (array) $brands as $brand ) {
		$options[ $brand->slug ] = $brand;
	}

	return array_values( $options );
}

/**
 * Dirección del listado actual y los parámetros que se conservan, sin los filtros.
 *
 * @return array{0: string, 1: array<string, string>}
 */
function zautoz_listing(): array {
	$object = get_queried_object();

	if ( is_search() ) {
		$url = home_url( '/' );
	} elseif ( $object instanceof WP_Term ) {
		$url = get_term_link( $object );
	} else {
		$url = wc_get_page_permalink( 'shop' );
	}

	$url  = is_string( $url ) ? $url : home_url( '/' );
	$args = array();

	// Sin enlaces permanentes, la propia dirección lleva parámetros.
	wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $args );
	$args = array_filter( $args, 'is_string' );

	if ( is_search() ) {
		$args['s']         = get_search_query( false );
		$args['post_type'] = 'product';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo conserva el orden elegido.
	$order = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : '';
	if ( '' !== $order ) {
		$args['orderby'] = $order;
	}

	return array( (string) strtok( $url, '?' ), $args );
}

/**
 * Dirección del listado con los filtros indicados.
 *
 * @param string[]   $brands Marcas.
 * @param float|null $min    Precio mínimo.
 * @param float|null $max    Precio máximo.
 * @param bool       $sale   Solo ofertas.
 */
function zautoz_filter_url( array $brands = array(), ?float $min = null, ?float $max = null, bool $sale = false ): string {
	list( $url, $args ) = zautoz_listing();

	$args = array_merge(
		$args,
		array_filter(
			array(
				'marca'      => array_values( $brands ),
				'precio_min' => null === $min ? '' : (string) $min,
				'precio_max' => null === $max ? '' : (string) $max,
				'oferta'     => $sale ? '1' : '',
			),
			static fn( $value ): bool => array() !== $value && '' !== $value
		)
	);

	return $args ? $url . '?' . http_build_query( $args ) : $url;
}

/**
 * Categorías de la barra lateral: las de este nivel, con el camino para volver.
 *
 * No sale en las búsquedas: elegir una categoría perdería lo buscado.
 */
function zautoz_category_filter(): void {
	$groups = zautoz_categories();
	if ( is_search() || empty( $groups[0] ) ) {
		return;
	}

	$current = is_tax( 'product_cat' ) ? get_queried_object() : null;
	$level   = 0;
	if ( $current instanceof WP_Term ) {
		// Una categoría sin subcategorías muestra las de su mismo nivel.
		$level = isset( $groups[ $current->term_id ] ) ? $current->term_id : $current->parent;
	}
	$parent = $level ? get_term( $level, 'product_cat' ) : null;
	$list   = $groups[ $level ] ?? array();
	?>
	<nav class="filtros__categorias" aria-labelledby="filtros-categorias">
		<h2 id="filtros-categorias"><?php esc_html_e( 'Categorías', 'zautoz' ); ?></h2>
		<?php if ( $current ) : ?>
			<a class="opcion filtros__volver" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php zautoz_icon( 'anterior' ); ?><?php esc_html_e( 'Todas las categorías', 'zautoz' ); ?></a>
		<?php endif; ?>
		<?php if ( $parent instanceof WP_Term ) : ?>
			<a class="opcion filtros__superior" href="<?php echo esc_url( get_term_link( $parent ) ); ?>"<?php echo is_tax( 'product_cat', $parent->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( zautoz_soften( $parent->name ) ); ?></a>
		<?php endif; ?>
		<ul>
			<?php foreach ( $list as $category ) : ?>
				<li><a class="opcion" href="<?php echo esc_url( get_term_link( $category ) ); ?>"<?php echo is_tax( 'product_cat', $category->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( zautoz_soften( $category->name ) ); ?><span class="opcion__total"><?php echo esc_html( number_format_i18n( $category->count ) ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php
}

/**
 * Panel de filtros. En escritorio es una columna; en móvil, un panel que abre un botón.
 */
function zautoz_filters_panel(): void {
	list( $url, $args ) = zautoz_listing();
	$filters            = zautoz_filters();
	$brands             = zautoz_brand_options();
	?>
	<aside class="filtros" id="filtros" popover aria-labelledby="filtros-titulo">
		<div class="filtros__titulo">
			<h2 id="filtros-titulo"><?php esc_html_e( 'Filtros', 'zautoz' ); ?></h2>
			<button type="button" popovertarget="filtros" popovertargetaction="hide" aria-label="<?php esc_attr_e( 'Cerrar', 'zautoz' ); ?>"><?php zautoz_icon( 'cerrar' ); ?></button>
		</div>
		<?php zautoz_category_filter(); ?>
		<form action="<?php echo esc_url( $url ); ?>">
			<?php foreach ( $args as $name => $value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endforeach; ?>
			<?php if ( $filters['oferta'] || wc_get_product_ids_on_sale() ) : ?>
				<label class="opcion filtros__oferta">
					<input type="checkbox" name="oferta" value="1" <?php checked( $filters['oferta'] ); ?>>
					<span><?php esc_html_e( 'Solo ofertas', 'zautoz' ); ?></span>
				</label>
			<?php endif; ?>
			<?php if ( $brands ) : ?>
				<fieldset>
					<legend><?php esc_html_e( 'Marca', 'zautoz' ); ?></legend>
					<div class="filtros__marcas">
						<?php foreach ( $brands as $brand ) : ?>
							<label class="opcion">
								<input type="checkbox" name="marca[]" value="<?php echo esc_attr( $brand->slug ); ?>" <?php checked( isset( $filters['marcas'][ $brand->slug ] ) ); ?>>
								<span><?php echo esc_html( $brand->name ); ?></span>
								<span class="opcion__total"><?php echo esc_html( number_format_i18n( (int) $brand->total ) ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>
			<fieldset>
				<legend>
					<?php
					/* translators: %s: símbolo de la moneda. */
					echo esc_html( sprintf( __( 'Precio (%s)', 'zautoz' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) );
					?>
				</legend>
				<div class="filtros__precios">
					<label><span><?php esc_html_e( 'Desde', 'zautoz' ); ?></span><input type="number" name="precio_min" min="0" max="9999999" step="any" inputmode="decimal" value="<?php echo esc_attr( (string) $filters['min'] ); ?>"></label>
					<label><span><?php esc_html_e( 'Hasta', 'zautoz' ); ?></span><input type="number" name="precio_max" min="0" max="9999999" step="any" inputmode="decimal" value="<?php echo esc_attr( (string) $filters['max'] ); ?>"></label>
				</div>
			</fieldset>
			<button class="boton boton--negro" type="submit"><?php esc_html_e( 'Aplicar filtros', 'zautoz' ); ?></button>
		</form>
	</aside>
	<?php
}

/**
 * Botón que abre los filtros en móvil y filtros activos, cada uno con su enlace para quitarlo.
 */
function zautoz_active_filters(): void {
	$filters = zautoz_filters();
	$slugs   = array_map( 'strval', array_keys( $filters['marcas'] ) );
	$min     = $filters['min'];
	$max     = $filters['max'];
	$sale    = $filters['oferta'];
	$active  = array();

	if ( $sale ) {
		$active[] = array( __( 'Solo ofertas', 'zautoz' ), zautoz_filter_url( $slugs, $min, $max ) );
	}

	foreach ( $filters['marcas'] as $slug => $brand ) {
		$active[] = array( $brand->name, zautoz_filter_url( array_diff( $slugs, array( (string) $slug ) ), $min, $max, $sale ) );
	}
	if ( null !== $min ) {
		/* translators: %s: precio. */
		$active[] = array( sprintf( __( 'Desde %s', 'zautoz' ), zautoz_plain_text( wc_price( $min ) ) ), zautoz_filter_url( $slugs, null, $max, $sale ) );
	}
	if ( null !== $max ) {
		/* translators: %s: precio. */
		$active[] = array( sprintf( __( 'Hasta %s', 'zautoz' ), zautoz_plain_text( wc_price( $max ) ) ), zautoz_filter_url( $slugs, $min, null, $sale ) );
	}
	?>
	<button class="boton boton--borde abrir-filtros" type="button" popovertarget="filtros">
		<?php
		zautoz_icon( 'filtrar' );
		echo esc_html( is_search() ? __( 'Filtrar por marca o precio', 'zautoz' ) : __( 'Categorías y filtros', 'zautoz' ) );
		?>
	</button>
	<?php if ( $active ) : ?>
		<ul class="activos" aria-label="<?php esc_attr_e( 'Filtros activos', 'zautoz' ); ?>">
			<?php foreach ( $active as list( $text, $url ) ) : ?>
				<li><a href="<?php echo esc_url( $url ); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Quitar:', 'zautoz' ); ?> </span><?php echo esc_html( $text ); ?><?php zautoz_icon( 'cerrar' ); ?></a></li>
			<?php endforeach; ?>
			<li><a class="activos__todos" href="<?php echo esc_url( zautoz_filter_url() ); ?>"><?php esc_html_e( 'Quitar todos', 'zautoz' ); ?></a></li>
		</ul>
		<?php
	endif;
}

/**
 * Con filtros activos, una búsqueda de un solo resultado no salta a la ficha.
 *
 * @param bool $redirect Si WooCommerce debe redirigir.
 */
function zautoz_keep_filtered_results( $redirect ) {
	return zautoz_has_filters() ? false : $redirect;
}

/**
 * La tienda filtrada por ofertas se titula "Ofertas".
 *
 * @param string $title Título del listado.
 */
function zautoz_sale_title( $title ) {
	return is_shop() && ! is_search() && zautoz_filters()['oferta'] ? __( 'Ofertas', 'zautoz' ) : $title;
}

/**
 * Pide a los buscadores que no indexen las combinaciones de filtros.
 *
 * @param array<string, bool|string> $robots Directivas.
 */
function zautoz_filtered_robots( $robots ) {
	if ( zautoz_is_catalog() && zautoz_has_filters() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}

	return $robots;
}
