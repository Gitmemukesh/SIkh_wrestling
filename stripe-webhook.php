<?php
/*
 * Stripe webhook: confirms payments server-side and saves each paid order.
 * Endpoint: https://YOUR-DOMAIN/wp-json/swwc/v1/stripe-webhook
 * Stripe events to send: checkout.session.completed, checkout.session.async_payment_succeeded
 */
defined( 'ABSPATH' ) || exit;

/* Orders: visible in wp-admin to administrators only. Created by the webhook, not by hand. */
add_action( 'init', function () {
	register_post_type( 'swwc_order', array(
		'labels'        => array( 'name' => 'Orders', 'singular_name' => 'Order', 'all_items' => 'All orders', 'edit_item' => 'View order' ),
		'public'        => false,
		'show_ui'       => true,
		'menu_icon'     => 'dashicons-money-alt',
		'menu_position' => 6,
		'supports'      => array( 'title', 'editor' ),
		'map_meta_cap'  => true,
		'capabilities'  => array(
			'edit_posts'             => 'manage_options',
			'edit_others_posts'      => 'manage_options',
			'edit_private_posts'     => 'manage_options',
			'edit_published_posts'   => 'manage_options',
			'publish_posts'          => 'manage_options',
			'read_private_posts'     => 'manage_options',
			'delete_posts'           => 'manage_options',
			'delete_private_posts'   => 'manage_options',
			'delete_published_posts' => 'manage_options',
			'delete_others_posts'    => 'manage_options',
			'create_posts'           => 'do_not_allow',
		),
	) );
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'swwc/v1', '/stripe-webhook', array(
		'methods'             => 'POST',
		'callback'            => 'swwc_stripe_webhook',
		'permission_callback' => '__return_true', // Access is controlled by the Stripe signature check below.
	) );
} );

/* Header format: t=<unix time>,v1=<HMAC-SHA256 of "t.payload">. Rejects anything older than 5 minutes. */
function swwc_verify_stripe_signature( $payload, $header, $secret, $tolerance = 300 ) {
	$timestamp = 0;
	$sigs      = array();
	foreach ( explode( ',', $header ) as $part ) {
		$kv = explode( '=', trim( $part ), 2 );
		if ( 2 !== count( $kv ) ) {
			continue;
		}
		if ( 't' === $kv[0] ) {
			$timestamp = (int) $kv[1];
		} elseif ( 'v1' === $kv[0] ) {
			$sigs[] = $kv[1];
		}
	}
	if ( ! $timestamp || ! $sigs || abs( time() - $timestamp ) > $tolerance ) {
		return false;
	}
	$expected = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
	foreach ( $sigs as $sig ) {
		if ( hash_equals( $expected, $sig ) ) {
			return true;
		}
	}
	return false;
}

function swwc_stripe_webhook( WP_REST_Request $request ) {
	$secret  = defined( 'SWWC_STRIPE_WEBHOOK_SECRET' ) ? SWWC_STRIPE_WEBHOOK_SECRET : '';
	$payload = $request->get_body();
	$header  = (string) $request->get_header( 'stripe_signature' );

	if ( ! $secret || ! swwc_verify_stripe_signature( $payload, $header, $secret ) ) {
		return new WP_REST_Response( array( 'error' => 'Invalid signature' ), 400 );
	}

	$event = json_decode( $payload, true );
	if ( ! is_array( $event ) || empty( $event['type'] ) ) {
		return new WP_REST_Response( array( 'error' => 'Bad payload' ), 400 );
	}

	$session = isset( $event['data']['object'] ) ? $event['data']['object'] : array();
	if ( 'checkout.session.completed' === $event['type'] && isset( $session['payment_status'] ) && 'paid' === $session['payment_status'] ) {
		swwc_record_order( $session );
	} elseif ( 'checkout.session.async_payment_succeeded' === $event['type'] ) {
		swwc_record_order( $session );
	}

	return new WP_REST_Response( array( 'received' => true ), 200 );
}

function swwc_record_order( $s ) {
	if ( empty( $s['id'] ) ) {
		return;
	}
	// Stripe can send the same event more than once: skip sessions already saved.
	$existing = get_posts( array(
		'post_type'      => 'swwc_order',
		'post_status'    => 'any',
		'meta_key'       => '_swwc_session_id',
		'meta_value'     => $s['id'],
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'no_found_rows'  => true,
	) );
	if ( $existing ) {
		return;
	}

	$meta        = ( isset( $s['metadata'] ) && is_array( $s['metadata'] ) ) ? $s['metadata'] : array();
	$plan        = sanitize_text_field( isset( $meta['plan_name'] ) ? $meta['plan_name'] : 'Order' );
	$participant = sanitize_text_field( isset( $meta['participant'] ) ? $meta['participant'] : '' );
	$payer       = sanitize_text_field( isset( $meta['payer_name'] ) ? $meta['payer_name'] : '' );
	$email       = sanitize_email( isset( $s['customer_details']['email'] ) ? $s['customer_details']['email'] : ( isset( $s['customer_email'] ) ? $s['customer_email'] : '' ) );
	$total       = strtoupper( sanitize_text_field( isset( $s['currency'] ) ? $s['currency'] : 'aud' ) ) . ' ' . number_format( ( isset( $s['amount_total'] ) ? (int) $s['amount_total'] : 0 ) / 100, 2 );
	$type        = ( isset( $s['mode'] ) && 'subscription' === $s['mode'] ) ? 'Monthly subscription (first payment)' : 'One-off payment';

	$title = sprintf( '%s – %s (%s)', $plan, $participant ? $participant : 'Unknown', $total );
	$body  = "Plan: $plan\nType: $type\nParticipant: $participant\nPaid by: $payer <$email>\nAmount: $total\nStripe session: " . sanitize_text_field( $s['id'] );

	wp_insert_post( wp_slash( array(
		'post_type'    => 'swwc_order',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_content' => $body,
		'meta_input'   => array( '_swwc_session_id' => sanitize_text_field( $s['id'] ) ),
	) ) );

	wp_mail( get_option( 'admin_email' ), 'New payment: ' . $title, $body . "\n\nView all orders in WordPress admin > Orders.\nRenewals of monthly plans appear in the Stripe Dashboard." );
}
