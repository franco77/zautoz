<?php
/**
 * Paneles "Sucursal" y "Colores de la tienda" en Apariencia > Personalizar.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', 'zautoz_customize_register' );

/**
 * Registra los campos de la sucursal y sus colores.
 *
 * @param WP_Customize_Manager $wp_customize Gestor del personalizador.
 */
function zautoz_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'zautoz_sucursal',
		array(
			'title'       => __( 'Sucursal', 'zautoz' ),
			'description' => __( 'Datos propios de esta tienda. El logotipo se cambia en "Identidad del sitio".', 'zautoz' ),
			'priority'    => 25,
		)
	);

	$fields = array(
		'nombre'     => array( __( 'Nombre de la sucursal', 'zautoz' ), __( 'Por ejemplo: Tumeremo', 'zautoz' ) ),
		'telefono'   => array( __( 'Teléfono', 'zautoz' ), '' ),
		'telefono_2' => array( __( 'Segundo teléfono', 'zautoz' ), '' ),
		'whatsapp'   => array( __( 'WhatsApp', 'zautoz' ), __( 'Con código de país. Por ejemplo: 58 424 0000000', 'zautoz' ) ),
		'correo'     => array( __( 'Correo de atención', 'zautoz' ), __( 'Se muestra en la tienda. No tiene que ser el del administrador.', 'zautoz' ) ),
		'horario'    => array( __( 'Horario', 'zautoz' ), __( 'Por ejemplo: 7:30 AM a 7:00 PM', 'zautoz' ) ),
		'direccion'  => array( __( 'Dirección', 'zautoz' ), __( 'Donde el cliente retira su pedido.', 'zautoz' ) ),
		'mapa'       => array( __( 'Enlace de Google Maps', 'zautoz' ), __( 'En Google Maps: Compartir > Copiar enlace. Vacío: busca la dirección.', 'zautoz' ) ),
	);

	foreach ( $fields as $key => list( $label, $description ) ) {
		$setting = array(
			'type'              => 'option',
			'capability'        => 'edit_theme_options',
			'sanitize_callback' => 'sanitize_text_field',
		);

		if ( 'correo' === $key ) {
			$setting['sanitize_callback'] = 'sanitize_email';
		} elseif ( 'mapa' === $key ) {
			$setting['sanitize_callback'] = static fn( $value ): string => is_string( $value ) ? esc_url_raw( $value, array( 'https' ) ) : '';
		} elseif ( 'whatsapp' === $key ) {
			$setting['sanitize_callback'] = 'zautoz_sanitize_whatsapp';
			$setting['validate_callback'] = 'zautoz_validate_whatsapp';
		}

		$wp_customize->add_setting( "zautoz_sucursal[{$key}]", $setting );
		$wp_customize->add_control(
			"zautoz_sucursal[{$key}]",
			array(
				'section'     => 'zautoz_sucursal',
				'label'       => $label,
				'description' => $description,
			)
		);
	}

	$wp_customize->add_section(
		'zautoz_colores',
		array(
			'title'       => __( 'Colores de la tienda', 'zautoz' ),
			'description' => __( 'Elige un color y mira el resultado al lado. Nada cambia en la tienda hasta que pulses «Publicar». Para volver al color original, abre el selector y pulsa «Predeterminado».', 'zautoz' ),
			'priority'    => 26,
		)
	);

	$colors = array(
		'primario' => array( ZAUTOZ_PRIMARIO, __( 'Color principal', 'zautoz' ), __( 'Botones de comprar y buscar. Usa el mismo en todas las sucursales. La letra del botón se ajusta sola para que se lea.', 'zautoz' ) ),
		'acento'   => array( ZAUTOZ_ACENTO, __( 'Color de la sucursal', 'zautoz' ), __( 'Distingue a esta sucursal: la línea de la cabecera, la huella de caucho y el punto junto al nombre. Elige uno diferente del principal.', 'zautoz' ) ),
	);

	foreach ( $colors as $key => list( $default, $label, $description ) ) {
		$wp_customize->add_setting(
			"zautoz_sucursal[{$key}]",
			array(
				'type'              => 'option',
				'capability'        => 'edit_theme_options',
				'default'           => $default,
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				"zautoz_sucursal[{$key}]",
				array(
					'section'     => 'zautoz_colores',
					'label'       => $label,
					'description' => $description,
				)
			)
		);
	}

	$wp_customize->add_setting(
		'zautoz_sucursal[oscuro]',
		array(
			'type'              => 'option',
			'capability'        => 'edit_theme_options',
			'default'           => '',
			'sanitize_callback' => static fn( $value ): string => $value ? '1' : '',
		)
	);
	$wp_customize->add_control(
		'zautoz_sucursal[oscuro]',
		array(
			'type'        => 'checkbox',
			'section'     => 'zautoz_colores',
			'label'       => __( 'Permitir modo oscuro', 'zautoz' ),
			'description' => __( 'Añade un botón con una luna. La tienda abre siempre en claro y cada cliente decide si la oscurece.', 'zautoz' ),
		)
	);
}

/**
 * Deja solo los dígitos del número.
 *
 * @param mixed $value Valor escrito.
 */
function zautoz_sanitize_whatsapp( $value ): string {
	return is_scalar( $value ) ? (string) preg_replace( '/\D/', '', (string) $value ) : '';
}

/**
 * Comprueba que el número lleve código de país.
 *
 * @param WP_Error $validity Errores encontrados.
 * @param mixed    $value    Valor escrito.
 */
function zautoz_validate_whatsapp( WP_Error $validity, $value ): WP_Error {
	$digits = zautoz_sanitize_whatsapp( $value );

	if ( '' !== $digits && ! preg_match( '/^[1-9]\d{9,14}$/', $digits ) ) {
		$validity->add( 'whatsapp', __( 'Escribe el número con código de país y sin el cero inicial. Por ejemplo: 58 424 0000000', 'zautoz' ) );
	}

	return $validity;
}
