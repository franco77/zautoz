<?php
/**
 * Slider de la portada: la sección "Slider" del panel y su bloque.
 *
 * Cada slide es un contenido de WordPress: queda en la base de datos aunque se cambie de tema.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

const ZAUTOZ_SLIDE      = 'zautoz_slide';
const ZAUTOZ_SLIDE_META = '_zautoz_slide';
const ZAUTOZ_SLIDES_MAX = 6;

add_action( 'init', 'zautoz_register_slides' );
add_action( 'add_meta_boxes_' . ZAUTOZ_SLIDE, 'zautoz_slide_boxes' );
add_action( 'save_post_' . ZAUTOZ_SLIDE, 'zautoz_save_slide' );
add_action( 'zautoz_slide_vence', 'zautoz_expire_slide' );
add_action( 'clean_post_cache', 'zautoz_refresh_front_page', 10, 2 );
add_action( 'admin_enqueue_scripts', 'zautoz_slide_admin_script' );
add_action( 'admin_notices', 'zautoz_slide_notice' );
add_action( 'pre_get_posts', 'zautoz_slide_admin_order' );
add_action( 'manage_' . ZAUTOZ_SLIDE . '_posts_custom_column', 'zautoz_slide_column', 10, 2 );
add_filter( 'manage_' . ZAUTOZ_SLIDE . '_posts_columns', 'zautoz_slide_columns' );
add_filter( 'post_updated_messages', 'zautoz_slide_messages' );
add_filter( 'wp_insert_post_data', 'zautoz_slide_goes_last' );
add_filter( 'enter_title_here', 'zautoz_slide_title_hint', 10, 2 );

/**
 * Registra la sección del panel. Los slides no tienen página propia.
 */
function zautoz_register_slides(): void {
	register_post_type(
		ZAUTOZ_SLIDE,
		array(
			'labels'          => array(
				'name'                  => __( 'Slider', 'zautoz' ),
				'singular_name'         => __( 'Slide', 'zautoz' ),
				'menu_name'             => __( 'Slider', 'zautoz' ),
				'all_items'             => __( 'Todos los slides', 'zautoz' ),
				'add_new'               => __( 'Añadir slide', 'zautoz' ),
				'add_new_item'          => __( 'Añadir slide', 'zautoz' ),
				'edit_item'             => __( 'Editar slide', 'zautoz' ),
				'new_item'              => __( 'Slide nuevo', 'zautoz' ),
				'search_items'          => __( 'Buscar slides', 'zautoz' ),
				'not_found'             => __( 'Todavía no hay slides. La portada muestra el buscador de cauchos por medida.', 'zautoz' ),
				'not_found_in_trash'    => __( 'No hay slides en la papelera.', 'zautoz' ),
				'featured_image'        => __( 'Imagen', 'zautoz' ),
				'set_featured_image'    => __( 'Elegir imagen', 'zautoz' ),
				'remove_featured_image' => __( 'Quitar imagen', 'zautoz' ),
				'use_featured_image'    => __( 'Usar en el slide', 'zautoz' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_rest'    => false,
			'menu_icon'       => 'dashicons-slides',
			'menu_position'   => 21,
			// Lo gestiona quien ya puede editar las páginas: administrador y gestor de la tienda.
			'capability_type' => 'page',
			'map_meta_cap'    => true,
			'supports'        => array( 'title', 'thumbnail', 'page-attributes' ),
		)
	);
}

/**
 * Formas de presentar un slide.
 *
 * @return array<string, string>
 */
function zautoz_slide_designs(): array {
	return array(
		'claro'  => __( 'Texto y producto, fondo gris claro (foto con fondo blanco o transparente)', 'zautoz' ),
		'oscuro' => __( 'Texto y producto, fondo negro (foto PNG transparente)', 'zautoz' ),
		'foto'   => __( 'Foto a todo lo ancho, con el texto encima (1920 × 700 px)', 'zautoz' ),
		'arte'   => __( 'Imagen ya diseñada con su texto, se muestra tal cual (1920 × 700 px)', 'zautoz' ),
	);
}

/**
 * Datos guardados de un slide, completos.
 *
 * @param int $id Slide.
 * @return array{diseno: string, texto: string, boton: string, enlace: string, medidas: bool, movil: int, hasta: string}
 */
function zautoz_slide_data( int $id ): array {
	$saved = get_post_meta( $id, ZAUTOZ_SLIDE_META, true );

	return zautoz_sanitize_slide( is_array( $saved ) ? $saved : array() );
}

/**
 * Limpia los datos de un slide. Lo que no es válido queda vacío.
 *
 * @param array<string, mixed> $raw Datos recibidos.
 * @return array{diseno: string, texto: string, boton: string, enlace: string, medidas: bool, movil: int, hasta: string}
 */
function zautoz_sanitize_slide( array $raw ): array {
	$text   = static fn( string $key ): string => is_scalar( $raw[ $key ] ?? '' ) ? (string) ( $raw[ $key ] ?? '' ) : '';
	$design = $text( 'diseno' );
	$date   = $text( 'hasta' );
	$mobile = absint( $text( 'movil' ) );
	$parts  = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $found ) ? array_map( 'intval', $found ) : array();

	return array(
		'diseno'  => isset( zautoz_slide_designs()[ $design ] ) ? $design : 'claro',
		'texto'   => mb_substr( sanitize_textarea_field( $text( 'texto' ) ), 0, 300 ),
		'boton'   => mb_substr( sanitize_text_field( $text( 'boton' ) ), 0, 40 ),
		'enlace'  => sanitize_url( trim( $text( 'enlace' ) ), array( 'http', 'https', 'tel', 'mailto' ) ),
		'medidas' => (bool) $text( 'medidas' ),
		'movil'   => $mobile && wp_attachment_is_image( $mobile ) ? $mobile : 0,
		'hasta'   => $parts && checkdate( $parts[2], $parts[3], $parts[1] ) ? $date : '',
	);
}

/**
 * Cuadro con los campos del slide.
 */
function zautoz_slide_boxes(): void {
	add_meta_box( 'zautoz-slide', __( 'Contenido del slide', 'zautoz' ), 'zautoz_slide_form', ZAUTOZ_SLIDE, 'normal', 'high' );
}

/**
 * Imprime los campos.
 *
 * @param WP_Post $post Slide.
 */
function zautoz_slide_form( WP_Post $post ): void {
	$data  = zautoz_slide_data( $post->ID );
	$links = array( wc_get_page_permalink( 'shop' ) => __( 'Tienda: todos los productos', 'zautoz' ) );
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
		)
	);
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$links[ (string) get_term_link( $term ) ] = zautoz_plain_text( $term->name );
	}

	wp_nonce_field( 'zautoz_slide_' . $post->ID, 'zautoz_slide_nonce' );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Diseño', 'zautoz' ); ?></th>
			<td><fieldset><legend class="screen-reader-text"><?php esc_html_e( 'Diseño', 'zautoz' ); ?></legend>
				<?php foreach ( zautoz_slide_designs() as $key => $label ) : ?>
					<p><label><input type="radio" name="zautoz_slide[diseno]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $data['diseno'], $key ); ?>> <?php echo esc_html( $label ); ?></label></p>
				<?php endforeach; ?>
				<p class="description"><?php esc_html_e( 'La imagen se elige en el cuadro "Imagen", a la derecha.', 'zautoz' ); ?></p>
			</fieldset></td>
		</tr>
		<tr>
			<th scope="row"><label for="zautoz-slide-texto"><?php esc_html_e( 'Texto', 'zautoz' ); ?></label></th>
			<td><textarea class="large-text" id="zautoz-slide-texto" name="zautoz_slide[texto]" rows="2" maxlength="300"><?php echo esc_textarea( $data['texto'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Una o dos frases cortas. En una imagen ya diseñada no se muestra.', 'zautoz' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><label for="zautoz-slide-enlace"><?php esc_html_e( 'Enlace', 'zautoz' ); ?></label></th>
			<td><input class="large-text" type="text" id="zautoz-slide-enlace" name="zautoz_slide[enlace]" list="zautoz-slide-enlaces" value="<?php echo esc_attr( $data['enlace'] ); ?>">
				<datalist id="zautoz-slide-enlaces">
					<?php foreach ( $links as $url => $label ) : ?>
						<option value="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</datalist>
				<p class="description"><?php esc_html_e( 'Pulsa dos veces en el campo para elegir una categoría, o pega la dirección de un producto o página.', 'zautoz' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><label for="zautoz-slide-boton"><?php esc_html_e( 'Texto del botón', 'zautoz' ); ?></label></th>
			<td><input class="regular-text" type="text" id="zautoz-slide-boton" name="zautoz_slide[boton]" maxlength="40" value="<?php echo esc_attr( $data['boton'] ); ?>" placeholder="<?php esc_attr_e( 'Ver productos', 'zautoz' ); ?>">
				<p class="description"><?php esc_html_e( 'El botón sale solo si hay enlace.', 'zautoz' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Medidas de cauchos', 'zautoz' ); ?></th>
			<td><label><input type="checkbox" name="zautoz_slide[medidas]" value="1" <?php checked( $data['medidas'] ); ?>> <?php esc_html_e( 'Mostrar las medidas con más cauchos disponibles', 'zautoz' ); ?></label></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Imagen para teléfono', 'zautoz' ); ?></th>
			<td data-zautoz-movil>
				<input type="hidden" name="zautoz_slide[movil]" value="<?php echo esc_attr( (string) $data['movil'] ); ?>">
				<p><img alt="" style="max-width:10rem;height:auto" src="<?php echo $data['movil'] ? esc_url( (string) wp_get_attachment_image_url( $data['movil'], 'medium' ) ) : ''; ?>" <?php echo $data['movil'] ? '' : 'hidden'; ?>></p>
				<button type="button" class="button" data-elegir><?php esc_html_e( 'Elegir imagen', 'zautoz' ); ?></button>
				<button type="button" class="button-link-delete" data-quitar <?php echo $data['movil'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Quitar', 'zautoz' ); ?></button>
				<p class="description"><?php esc_html_e( 'Opcional, 800 × 1000 px. Muy recomendable en la imagen ya diseñada: a lo ancho, su texto no se lee en un teléfono.', 'zautoz' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="zautoz-slide-hasta"><?php esc_html_e( 'Mostrar hasta', 'zautoz' ); ?></label></th>
			<td><input type="date" id="zautoz-slide-hasta" name="zautoz_slide[hasta]" value="<?php echo esc_attr( $data['hasta'] ); ?>">
				<p class="description"><?php esc_html_e( 'Opcional. Al terminar ese día pasa solo a borrador. Para que empiece en una fecha, cámbiala en "Publicar inmediatamente".', 'zautoz' ); ?></p></td>
		</tr>
	</table>
	<?php
}

/**
 * Guarda los campos y programa el fin del slide.
 *
 * @param int $id Slide.
 */
function zautoz_save_slide( int $id ): void {
	$nonce = isset( $_POST['zautoz_slide_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['zautoz_slide_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'zautoz_slide_' . $id ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Se limpia campo por campo en zautoz_sanitize_slide().
	$data = zautoz_sanitize_slide( isset( $_POST['zautoz_slide'] ) && is_array( $_POST['zautoz_slide'] ) ? wp_unslash( $_POST['zautoz_slide'] ) : array() );
	update_post_meta( $id, ZAUTOZ_SLIDE_META, wp_slash( $data ) );

	wp_clear_scheduled_hook( 'zautoz_slide_vence', array( $id ) );
	if ( '' !== $data['hasta'] ) {
		$end = new DateTimeImmutable( $data['hasta'] . ' 23:59:59', wp_timezone() );
		wp_schedule_single_event( $end->getTimestamp() + 1, 'zautoz_slide_vence', array( $id ) );
	}
}

/**
 * Indica si ya pasó el último día de un slide, en la hora de la tienda.
 *
 * @param string $until Fecha AAAA-MM-DD, o vacío.
 */
function zautoz_slide_expired( string $until ): bool {
	return '' !== $until && current_time( 'Y-m-d' ) > $until;
}

/**
 * Pasa a borrador un slide vencido.
 *
 * @param int $id Slide.
 */
function zautoz_expire_slide( $id ): void {
	$id = (int) $id;
	if ( ZAUTOZ_SLIDE === get_post_type( $id ) && 'publish' === get_post_status( $id ) && zautoz_slide_expired( zautoz_slide_data( $id )['hasta'] ) ) {
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'draft',
			)
		);
	}
}

/**
 * Al cambiar un slide, pide a LiteSpeed Cache que renueve la portada. Sin ese plugin no hace nada.
 *
 * @param int     $id   Contenido.
 * @param WP_Post $post Contenido.
 */
function zautoz_refresh_front_page( $id, $post ): void {
	if ( ZAUTOZ_SLIDE === $post->post_type ) {
		do_action( 'litespeed_purge_post', (int) get_option( 'page_on_front' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook de LiteSpeed Cache.
	}
}

/**
 * Selector de la imagen para teléfono.
 */
function zautoz_slide_admin_script(): void {
	$screen = get_current_screen();
	if ( ! $screen || ZAUTOZ_SLIDE !== $screen->id ) {
		return;
	}

	$file = 'assets/js/admin-slider.js';
	wp_enqueue_media();
	wp_enqueue_script( 'zautoz-admin-slider', get_theme_file_uri( $file ), array( 'media-editor' ), (string) filemtime( get_theme_file_path( $file ) ), true );
}

/**
 * Avisa si la portada no tiene el bloque: sin él, los slides no se ven.
 */
function zautoz_slide_notice(): void {
	$screen = get_current_screen();
	$front  = (int) get_option( 'page_on_front' );
	if ( ! $screen || ZAUTOZ_SLIDE !== $screen->post_type || ( $front && has_block( 'zautoz/slider', $front ) ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>' . esc_html__( 'La portada no tiene el bloque "Slider", así que los slides no se ven. Edita la página de inicio y agrégalo al principio.', 'zautoz' );
	if ( $front && current_user_can( 'edit_post', $front ) ) {
		echo ' <a href="' . esc_url( (string) get_edit_post_link( $front ) ) . '">' . esc_html__( 'Editar la portada', 'zautoz' ) . '</a>';
	}
	echo '</p></div>';
}

/**
 * En el panel, los slides salen en el orden de la portada.
 *
 * @param WP_Query $query Consulta.
 */
function zautoz_slide_admin_order( WP_Query $query ): void {
	if ( is_admin() && $query->is_main_query() && ZAUTOZ_SLIDE === $query->get( 'post_type' ) && ! $query->get( 'orderby' ) ) {
		$query->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			)
		);
	}
}

/**
 * Columnas de la lista.
 *
 * @param array<string, string> $columns Columnas.
 */
function zautoz_slide_columns( $columns ) {
	return array(
		'cb'     => $columns['cb'] ?? '',
		'imagen' => __( 'Imagen', 'zautoz' ),
		'title'  => __( 'Título', 'zautoz' ),
		'orden'  => __( 'Orden', 'zautoz' ),
		'hasta'  => __( 'Mostrar hasta', 'zautoz' ),
		'date'   => __( 'Fecha', 'zautoz' ),
	);
}

/**
 * Contenido de las columnas.
 *
 * @param string $column Columna.
 * @param int    $id     Slide.
 */
function zautoz_slide_column( $column, $id ): void {
	if ( 'imagen' === $column ) {
		echo get_the_post_thumbnail( $id, array( 80, 80 ), array( 'style' => 'width:80px;height:50px;object-fit:contain' ) );
	} elseif ( 'orden' === $column ) {
		echo esc_html( (string) get_post_field( 'menu_order', $id ) );
	} elseif ( 'hasta' === $column ) {
		$until = zautoz_slide_data( $id )['hasta'];
		echo esc_html( '' === $until ? '—' : (string) wp_date( (string) get_option( 'date_format' ), ( new DateTimeImmutable( $until, wp_timezone() ) )->getTimestamp() ) );
		if ( zautoz_slide_expired( $until ) ) {
			echo ' <strong>' . esc_html__( 'Vencido', 'zautoz' ) . '</strong>';
		}
	}
}

/**
 * Mensajes al guardar.
 *
 * @param array<string, array<int, string>> $messages Mensajes.
 */
function zautoz_slide_messages( $messages ) {
	$link = ' <a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Ver la portada', 'zautoz' ) . '</a>';

	$messages[ ZAUTOZ_SLIDE ] = array(
		1  => esc_html__( 'Slide actualizado.', 'zautoz' ) . $link,
		4  => esc_html__( 'Slide actualizado.', 'zautoz' ) . $link,
		6  => esc_html__( 'Slide publicado.', 'zautoz' ) . $link,
		7  => esc_html__( 'Slide guardado.', 'zautoz' ),
		9  => esc_html__( 'Slide programado.', 'zautoz' ),
		10 => esc_html__( 'Borrador actualizado.', 'zautoz' ),
	);

	return $messages;
}

/**
 * Un slide nuevo empieza al final de la lista.
 *
 * @param array<string, mixed> $data Datos que se van a guardar.
 */
function zautoz_slide_goes_last( $data ) {
	if ( ZAUTOZ_SLIDE === $data['post_type'] && 'auto-draft' === $data['post_status'] ) {
		$last = get_posts(
			array(
				'post_type'   => ZAUTOZ_SLIDE,
				'post_status' => array( 'publish', 'draft', 'future', 'pending', 'private' ),
				'numberposts' => 1,
				'orderby'     => 'menu_order',
				'order'       => 'DESC',
			)
		);

		$data['menu_order'] = $last ? $last[0]->menu_order + 1 : 1;
	}

	return $data;
}

/**
 * Ayuda del campo del título.
 *
 * @param string  $hint Texto.
 * @param WP_Post $post Contenido.
 */
function zautoz_slide_title_hint( $hint, $post ) {
	return ZAUTOZ_SLIDE === $post->post_type ? __( 'Título del slide, corto', 'zautoz' ) : $hint;
}

/**
 * Slides que se ven ahora. Si no hay ninguno, el buscador de cauchos por medida.
 *
 * @return array<int, array<string, mixed>>
 */
function zautoz_slides(): array {
	$slides = array();
	$posts  = get_posts(
		array(
			'post_type'   => ZAUTOZ_SLIDE,
			'post_status' => 'publish',
			'numberposts' => 50,
			'orderby'     => array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			),
		)
	);

	foreach ( $posts as $post ) {
		$data = zautoz_slide_data( $post->ID );
		if ( zautoz_slide_expired( $data['hasta'] ) ) {
			continue;
		}

		$slides[] = $data + array(
			'titulo' => get_the_title( $post ),
			'imagen' => (int) get_post_thumbnail_id( $post ),
		);
	}

	return $slides ? array_slice( $slides, 0, ZAUTOZ_SLIDES_MAX ) : array(
		array(
			'diseno'  => 'claro',
			'titulo'  => __( 'Tu caucho, por medida', 'zautoz' ),
			'texto'   => __( 'Mira la medida en el costado de tu caucho y elígela aquí. Tenemos para moto y para carro.', 'zautoz' ),
			'boton'   => __( 'Ver todos los productos', 'zautoz' ),
			'enlace'  => wc_get_page_permalink( 'shop' ),
			'medidas' => true,
			'imagen'  => 0,
			'movil'   => 0,
		),
	);
}

/**
 * Dibuja el slider. Con un solo slide no hay controles.
 *
 * @param int $seconds Segundos por slide; 0 para que no avance solo.
 */
function zautoz_block_slider( int $seconds ): string {
	$slides = zautoz_slides();
	$total  = count( $slides );

	ob_start();
	?>
	<section class="slider" aria-roledescription="<?php esc_attr_e( 'carrusel', 'zautoz' ); ?>" aria-label="<?php esc_attr_e( 'Destacados de la tienda', 'zautoz' ); ?>" data-segundos="<?php echo esc_attr( (string) ( $seconds > 0 ? min( 30, max( 4, $seconds ) ) : 0 ) ); ?>">
		<ul class="slider__pista">
			<?php
			foreach ( $slides as $index => $slide ) {
				zautoz_slide( $slide, 0 === $index );
			}
			?>
		</ul>
		<?php if ( $total > 1 ) : ?>
			<div class="slider__mando" hidden>
				<button type="button" data-mover="-1" aria-label="<?php esc_attr_e( 'Slide anterior', 'zautoz' ); ?>"><?php zautoz_icon( 'anterior' ); ?></button>
				<?php foreach ( $slides as $index => $slide ) : ?>
					<?php /* translators: 1: número del slide, 2: total, 3: título. */ ?>
					<button type="button" class="slider__punto" data-ir="<?php echo esc_attr( (string) $index ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Slide %1$d de %2$d: %3$s', 'zautoz' ), $index + 1, $total, zautoz_plain_text( $slide['titulo'] ) ) ); ?>"></button>
				<?php endforeach; ?>
				<button type="button" data-mover="1" aria-label="<?php esc_attr_e( 'Slide siguiente', 'zautoz' ); ?>"><?php zautoz_icon( 'siguiente' ); ?></button>
				<?php if ( $seconds > 0 ) : ?>
					<button type="button" class="slider__pausa" data-pausar="<?php esc_attr_e( 'Detener el avance', 'zautoz' ); ?>" data-seguir="<?php esc_attr_e( 'Avanzar solo', 'zautoz' ); ?>" aria-label="<?php esc_attr_e( 'Detener el avance', 'zautoz' ); ?>"><?php zautoz_icon( 'pausa' ); ?><?php zautoz_icon( 'seguir' ); ?></button>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
	$html = (string) ob_get_clean();

	if ( $total > 1 ) {
		$file = 'assets/js/slider.js';
		wp_enqueue_script(
			'zautoz-slider',
			get_theme_file_uri( $file ),
			array(),
			(string) filemtime( get_theme_file_path( $file ) ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	return $html;
}

/**
 * Imprime un slide.
 *
 * @param array<string, mixed> $slide Datos.
 * @param bool                 $first Si es el primero: su foto se pide antes que las demás.
 */
function zautoz_slide( array $slide, bool $first ): void {
	$design = $slide['diseno'];
	$title  = zautoz_plain_text( $slide['titulo'] );
	$photo  = zautoz_slide_photo( $slide, $first );

	if ( 'arte' === $design && '' !== $photo ) {
		echo '<li class="slide slide--arte">';
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Etiqueta creada por zautoz_slide_photo().
		if ( '' !== $slide['enlace'] ) {
			echo '<a href="' . esc_url( $slide['enlace'] ) . '">' . $photo . '</a>';
		} else {
			echo $photo;
		}
		// phpcs:enable
		echo '</li>';
		return;
	}

	echo '<li class="' . esc_attr( "slide slide--{$design}" . ( $slide['medidas'] ? ' slide--medidas' : '' ) ) . '"><div class="slide__texto"><h2>' . esc_html( $title ) . '</h2>';
	if ( '' !== $slide['texto'] ) {
		echo '<p>' . nl2br( esc_html( $slide['texto'] ) ) . '</p>';
	}
	if ( $slide['medidas'] ) {
		echo zautoz_block_measures( '', 6 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- La función escapa cada medida.
	}
	if ( '' !== $slide['enlace'] ) {
		echo '<a class="wp-element-button" href="' . esc_url( $slide['enlace'] ) . '">' . esc_html( '' !== $slide['boton'] ? $slide['boton'] : __( 'Ver productos', 'zautoz' ) ) . '</a>';
	}
	echo '</div>';
	if ( '' !== $photo ) {
		echo '<div class="slide__foto">' . $photo . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Etiqueta creada por zautoz_slide_photo().
	}
	echo '</li>';
}

/**
 * Foto de un slide, con otra versión para teléfonos si la tiene.
 *
 * @param array<string, mixed> $slide Datos.
 * @param bool                 $first Si es el primero.
 */
function zautoz_slide_photo( array $slide, bool $first ): string {
	$wide = in_array( $slide['diseno'], array( 'foto', 'arte' ), true );
	$main = $slide['imagen'] ? $slide['imagen'] : $slide['movil'];
	$html = $main ? wp_get_attachment_image(
		$main,
		'full',
		false,
		array(
			// El texto de la imagen diseñada es su título; en las demás, el título ya está escrito al lado.
			'alt'           => 'arte' === $slide['diseno'] ? zautoz_plain_text( $slide['titulo'] ) : '',
			'sizes'         => $wide ? '100vw' : ( $slide['medidas'] ? '(max-width: 48rem) 27rem, 46rem' : '(max-width: 48rem) 80vw, 36rem' ),
			'loading'       => $first ? false : 'lazy',
			'fetchpriority' => $first ? 'high' : 'low',
		)
	) : '';

	if ( '' === $html || ! $slide['movil'] || $slide['movil'] === $main ) {
		return $html;
	}

	$file = wp_get_attachment_image_src( $slide['movil'], 'full' );
	if ( ! $file ) {
		return $html;
	}
	$srcset = wp_get_attachment_image_srcset( $slide['movil'], 'full' );

	return sprintf(
		'<picture><source media="(max-width: 48rem)" srcset="%s" sizes="100vw" width="%d" height="%d">%s</picture>',
		esc_attr( $srcset ? $srcset : $file[0] ),
		$file[1],
		$file[2],
		$html
	);
}
