<?php
/*
 * Online payments with Stripe Checkout (Stripe's hosted payment page).
 * Card details are entered on Stripe, never on this site.
 * Keys live in wp-config.php: SWWC_STRIPE_SECRET_KEY and SWWC_STRIPE_WEBHOOK_SECRET.
 */
defined( 'ABSPATH' ) || exit;

/*
 * Fees the club sells online. Prices are set here on the server, never taken from the form.
 * TODO: replace with the club's real fees. Amounts are AUD in dollars. An amount of 0 hides the item.
 */
function swwc_products() {
	$items = array(
		'trial'          => array( 'name' => 'Trial session',             'amount' => 0, 'recurring' => false, 'desc' => 'One session to try wrestling.' ),
		'kids-monthly'   => array( 'name' => 'Kids membership (monthly)',   'amount' => 0, 'recurring' => true,  'desc' => 'Ages 6–11, billed every month.' ),
		'junior-monthly' => array( 'name' => 'Junior membership (monthly)', 'amount' => 0, 'recurring' => true,  'desc' => 'Ages 12–17, billed every month.' ),
		'adult-monthly'  => array( 'name' => 'Adult membership (monthly)',  'amount' => 0, 'recurring' => true,  'desc' => 'Ages 18+, billed every month.' ),
	);
	return array_filter( $items, function ( $p ) {
		return $p['amount'] > 0;
	} );
}

function swwc_payments_ready() {
	return defined( 'SWWC_STRIPE_SECRET_KEY' ) && SWWC_STRIPE_SECRET_KEY && swwc_products();
}

/* Keep the thank-you page out of search results. */
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_page( 'payment-success' ) ) {
		$robots['noindex'] = true;
	}
	return $robots;
} );

function swwc_render_payment_form() {
	$code  = isset( $_GET['payment'] ) ? sanitize_key( wp_unslash( $_GET['payment'] ) ) : '';
	$notes = array(
		'cancelled'   => array( 'status', 'Payment cancelled. You have not been charged.' ),
		'invalid'     => array( 'alert', 'Please choose a plan, fill in every field and accept the terms.' ),
		'error'       => array( 'alert', 'We could not start your payment. Please try again or contact us.' ),
		'unavailable' => array( 'alert', 'Online payments are not available right now. Please contact us.' ),
	);
	echo '<div id="pay">';
	if ( isset( $notes[ $code ] ) ) {
		printf( '<p class="notice notice--%1$s" role="%2$s">%3$s</p>', esc_attr( 'status' === $notes[ $code ][0] ? 'ok' : 'error' ), esc_attr( $notes[ $code ][0] ), esc_html( $notes[ $code ][1] ) );
	}
	if ( ! swwc_payments_ready() ) {
		echo '<p>Online payments will open soon. In the meantime, <a href="' . esc_url( home_url( '/contact/' ) ) . '">contact us</a> to book.</p></div>';
		return;
	}
	?>
	<form class="pay-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="swwc_checkout">
		<?php wp_nonce_field( 'swwc_checkout', 'swwc_checkout_nonce' ); ?>

		<fieldset>
			<legend>Choose a plan</legend>
			<?php $first = true; foreach ( swwc_products() as $slug => $p ) : ?>
				<label class="plan">
					<input type="radio" name="plan" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $first ); ?> required>
					<span class="plan-name"><?php echo esc_html( $p['name'] ); ?></span>
					<span class="plan-desc"><?php echo esc_html( $p['desc'] ); ?></span>
					<span class="plan-price">A$<?php echo esc_html( number_format( $p['amount'], 2 ) ); ?><?php echo $p['recurring'] ? ' / month' : ''; ?></span>
				</label>
				<?php $first = false; ?>
			<?php endforeach; ?>
		</fieldset>

		<p class="field"><label for="swwc-payer">Your name</label><input id="swwc-payer" name="payer_name" type="text" autocomplete="name" required></p>
		<p class="field"><label for="swwc-pemail">Your email (your receipt is sent here)</label><input id="swwc-pemail" name="email" type="email" autocomplete="email" required></p>
		<p class="field"><label for="swwc-participant">Name of the person who will train</label><input id="swwc-participant" name="participant" type="text" required></p>
		<!-- TODO: link to the club's real terms, waiver and refund policy -->
		<p class="agree"><label><input type="checkbox" name="agree" value="1" required> <span>I agree to the club's terms, waiver and refund policy.</span></label></p>

		<button class="btn btn-primary" type="submit">Continue to secure payment</button>
		<p class="secure-note">You will pay on Stripe's secure page. We never see or store your card details.</p>
	</form>
	</div>
	<?php
}

function swwc_handle_checkout() {
	$fail = function ( $code ) {
		wp_safe_redirect( add_query_arg( 'payment', $code, home_url( '/join/' ) ) . '#pay' );
		exit;
	};

	if ( ! isset( $_POST['swwc_checkout_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['swwc_checkout_nonce'] ) ), 'swwc_checkout' ) ) {
		$fail( 'error' );
	}
	if ( ! swwc_payments_ready() ) {
		$fail( 'unavailable' );
	}

	$products    = swwc_products();
	$slug        = sanitize_key( wp_unslash( $_POST['plan'] ?? '' ) );
	$payer       = mb_substr( sanitize_text_field( wp_unslash( $_POST['payer_name'] ?? '' ) ), 0, 100 );
	$participant = mb_substr( sanitize_text_field( wp_unslash( $_POST['participant'] ?? '' ) ), 0, 100 );
	$email       = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );

	if ( ! isset( $products[ $slug ] ) || '' === $payer || '' === $participant || ! is_email( $email ) || empty( $_POST['agree'] ) ) {
		$fail( 'invalid' );
	}

	$p        = $products[ $slug ];
	$metadata = array( 'plan' => $slug, 'plan_name' => $p['name'], 'payer_name' => $payer, 'participant' => $participant );
	$params   = array(
		'mode'           => $p['recurring'] ? 'subscription' : 'payment',
		'success_url'    => home_url( '/payment-success/' ),
		'cancel_url'     => add_query_arg( 'payment', 'cancelled', home_url( '/join/' ) ),
		'customer_email' => $email,
		'line_items'     => array( array(
			'quantity'   => 1,
			'price_data' => array(
				'currency'     => 'aud',
				'unit_amount'  => (int) round( $p['amount'] * 100 ),
				'product_data' => array( 'name' => $p['name'] ),
			),
		) ),
		'metadata'       => $metadata,
	);
	if ( '' !== $p['desc'] ) {
		$params['line_items'][0]['price_data']['product_data']['description'] = $p['desc'];
	}
	if ( $p['recurring'] ) {
		$params['line_items'][0]['price_data']['recurring'] = array( 'interval' => 'month' );
		$params['subscription_data']                        = array( 'metadata' => $metadata );
	}

	$res = wp_remote_post( 'https://api.stripe.com/v1/checkout/sessions', array(
		'timeout' => 20,
		'headers' => array( 'Authorization' => 'Bearer ' . SWWC_STRIPE_SECRET_KEY ),
		'body'    => $params,
	) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		error_log( 'SWWC Stripe checkout failed: ' . ( is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_body( $res ) ) );
		$fail( 'error' );
	}

	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	$host = ! empty( $data['url'] ) ? wp_parse_url( $data['url'], PHP_URL_HOST ) : '';
	if ( ! $host || ! preg_match( '/(^|\.)stripe\.com$/', $host ) ) {
		$fail( 'error' );
	}

	wp_redirect( esc_url_raw( $data['url'] ), 303 ); // phpcs:ignore WordPress.Security.SafeRedirect -- Stripe-hosted page, host checked above.
	exit;
}
add_action( 'admin_post_nopriv_swwc_checkout', 'swwc_handle_checkout' );
add_action( 'admin_post_swwc_checkout', 'swwc_handle_checkout' );
