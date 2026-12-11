<?php
/* "Club details" in Appearance > Customize: phone, address and social links, editable without code. */
defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'swwc_club', array( 'title' => 'Club details', 'priority' => 30 ) );

	$fields = array(
		'phone'     => array( 'Phone number', 'text', 'sanitize_text_field' ),
		'email'     => array( 'Public email (blank = use the admin email)', 'email', 'sanitize_email' ),
		'venue'     => array( 'Training venue name', 'text', 'sanitize_text_field' ),
		'street'    => array( 'Street address', 'text', 'sanitize_text_field' ),
		'suburb'    => array( 'Suburb', 'text', 'sanitize_text_field' ),
		'state'     => array( 'State (for example VIC)', 'text', 'sanitize_text_field' ),
		'postcode'  => array( 'Postcode', 'text', 'sanitize_text_field' ),
		'instagram' => array( 'Instagram link', 'url', 'esc_url_raw' ),
		'facebook'  => array( 'Facebook link', 'url', 'esc_url_raw' ),
		'youtube'   => array( 'YouTube link', 'url', 'esc_url_raw' ),
	);
	foreach ( $fields as $key => $f ) {
		$wp_customize->add_setting( 'swwc_' . $key, array( 'default' => '', 'sanitize_callback' => $f[2] ) );
		$wp_customize->add_control( 'swwc_' . $key, array( 'label' => $f[0], 'section' => 'swwc_club', 'type' => $f[1] ) );
	}
} );

function swwc_opt( $key ) {
	return (string) get_theme_mod( 'swwc_' . $key, '' );
}

function swwc_contact_email() {
	$email = swwc_opt( 'email' );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}

function swwc_phone_href() {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', swwc_opt( 'phone' ) );
}

function swwc_address_line() {
	$locality = trim( swwc_opt( 'suburb' ) . ' ' . swwc_opt( 'state' ) . ' ' . swwc_opt( 'postcode' ) );
	return implode( ', ', array_filter( array( swwc_opt( 'venue' ), swwc_opt( 'street' ), $locality ) ) );
}

function swwc_social_links() {
	return array_filter( array(
		'Instagram' => swwc_opt( 'instagram' ),
		'Facebook'  => swwc_opt( 'facebook' ),
		'YouTube'   => swwc_opt( 'youtube' ),
	) );
}

/* Ready-to-print links (already escaped). */
function swwc_social_html( $separator = '' ) {
	$out = array();
	foreach ( swwc_social_links() as $label => $url ) {
		$out[] = sprintf( '<a href="%s" rel="noopener" target="_blank">%s</a>', esc_url( $url ), esc_html( $label ) );
	}
	return implode( $separator, $out );
}
