<?php
defined( 'ABSPATH' ) || exit;

define( 'SWWC_VERSION', '0.7.0' );

require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/events-cpt.php';
require_once get_template_directory() . '/inc/contact-form.php';
require_once get_template_directory() . '/inc/payments.php';
require_once get_template_directory() . '/inc/stripe-webhook.php';
require_once get_template_directory() . '/inc/customizer-content.php';
require_once get_template_directory() . '/inc/hardening.php';
if ( is_admin() ) {
	require_once get_template_directory() . '/inc/launch-check.php';
	require_once get_template_directory() . '/inc/club-guide.php';
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_post_type_support( 'page', 'excerpt' ); // The page excerpt becomes its search-result description.
	register_nav_menus( array(
		'primary' => __( 'Primary menu', 'swwc' ),
		'footer'  => __( 'Footer menu', 'swwc' ),
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'swwc-fonts', 'https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;900&family=Work+Sans:wght@400;500;700&display=swap', array(), null );
	wp_enqueue_style( 'swwc-style', get_stylesheet_uri(), array(), SWWC_VERSION );
	wp_enqueue_style( 'swwc-main', get_template_directory_uri() . '/assets/css/main.css', array( 'swwc-style' ), SWWC_VERSION );
	wp_enqueue_style( 'swwc-pages', get_template_directory_uri() . '/assets/css/pages.css', array( 'swwc-main' ), SWWC_VERSION );
	wp_enqueue_style( 'swwc-payments', get_template_directory_uri() . '/assets/css/payments.css', array( 'swwc-pages' ), SWWC_VERSION );
	wp_enqueue_style( 'swwc-site', get_template_directory_uri() . '/assets/css/site.css', array( 'swwc-payments' ), SWWC_VERSION );
	wp_enqueue_style( 'swwc-a11y', get_template_directory_uri() . '/assets/css/a11y.css', array( 'swwc-site' ), SWWC_VERSION );
	wp_enqueue_script( 'swwc-main', get_template_directory_uri() . '/assets/js/main.js', array(), SWWC_VERSION, true );
} );

/* Speed: drop scripts the site does not use, and connect to Google Fonts early. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'preconnect' === $relation ) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous' );
	}
	return $urls;
}, 10, 2 );

/* Menu shown until one is assigned under Appearance > Menus. Also used as the footer fallback. */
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
