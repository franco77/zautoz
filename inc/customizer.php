<?php
/**
 * Panel "Sucursal" en Apariencia > Personalizar.
 *
 * @package Zautoz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', 'zautoz_customize_register' );

/**
 * Registra los campos de la sucursal.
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

	$wp_customize->add_setting(
		'zautoz_sucursal[acento]',
		array(
			'type'              => 'option',
			'capability'        => 'edit_theme_options',
			'default'           => ZAUTOZ_ACENTO,
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'zautoz_sucursal[acento]',
			array(
				'section'     => 'zautoz_sucursal',
				'label'       => __( 'Color de la sucursal', 'zautoz' ),
				'description' => __( 'Acompaña al nombre de la sucursal. Si es muy oscuro, se aclara para que se vea sobre el negro. Evita rojo, amarillo y verde: se confunden con avisos y disponibilidad.', 'zautoz' ),
				'priority'    => 11,
			)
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
