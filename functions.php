<?php
defined( 'ABSPATH' ) || exit;

define( 'SWWC_VERSION', '0.3.0' );

require_once get_template_directory() . '/inc/events-cpt.php';
require_once get_template_directory() . '/inc/contact-form.php';
require_once get_template_directory() . '/inc/payments.php';
require_once get_template_directory() . '/inc/stripe-webhook.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus( array( 'primary' => __( 'Primary menu', 'swwc' ) ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'swwc-fonts', 'https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;900&family=Work+Sans:wght@400;500;700&display=swap', array(), null );
	wp_enqueue_style( 'swwc-style', get_stylesheet_uri(), array(), SWWC_VERSION );
	wp_enqueue_style( 'swwc-main', get_template_directory_uri() . '/assets/css/main.css', array( 'swwc-style' ), SWWC_VERSION );
	wp_enqueue_style( 'swwc-pages', get_template_directory_uri() . '/assets/css/pages.css', array( 'swwc-main' ), SWWC_VERSION );
	wp_enqueue_style( 'swwc-payments', get_template_directory_uri() . '/assets/css/payments.css', array( 'swwc-pages' ), SWWC_VERSION );
	wp_enqueue_script( 'swwc-main', get_template_directory_uri() . '/assets/js/main.js', array(), SWWC_VERSION, true );
} );

/* Shown until a menu is assigned under Appearance > Menus. */
function swwc_fallback_menu() {
	$items = array(
		'Home'     => '/',
		'About'    => '/about/',
		'Programs' => '/programs/',
		'Gallery'  => '/gallery/',
		'Events'   => '/events/',
		'Join'     => '/join/',
		'Contact'  => '/contact/',
	);
	echo '<ul class="menu">';
	foreach ( $items as $label => $path ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( $path ) ), esc_html( $label ) );
	}
	echo '</ul>';
}
