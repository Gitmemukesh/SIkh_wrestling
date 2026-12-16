<?php
/* Basic security tidy-up. Nothing fancy, just switching off things this site doesn't use. */
defined( 'ABSPATH' ) || exit;

// Stops anyone editing theme and plugin code from inside wp-admin.
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

// We don't use XML-RPC anywhere, so turn it off.
add_filter( 'xmlrpc_enabled', '__return_false' );

// Hide the WordPress version from feeds as well as the page head.
add_filter( 'the_generator', '__return_empty_string' );

// Logged-out visitors shouldn't be able to pull a list of usernames from the REST API.
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );

// Same idea for author pages (and ?author=1), which show the login name. No blog here, so just go home.
add_action( 'template_redirect', function () {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

// Don't tell people whether it was the username or the password that was wrong.
add_filter( 'login_errors', function () {
	return 'The username or password is incorrect.';
} );

// A few standard headers. No CSP on purpose, it would need testing against Stripe and the fonts first.
add_action( 'send_headers', function () {
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
} );
