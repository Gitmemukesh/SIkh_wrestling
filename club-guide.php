<?php
/* "Club guide" in wp-admin: plain-English steps for the people running the club, plus a dashboard box with shortcuts. */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_menu_page( 'Club guide', 'Club guide', 'edit_pages', 'swwc-guide', 'swwc_guide_page', 'dashicons-sos', 3 );
} );

// label, url, capability needed to see it
function swwc_guide_links() {
	$customize = admin_url( 'customize.php' );
	$links     = array(
		'event'    => array( 'Add an event or result', admin_url( 'post-new.php?post_type=swwc_event' ), 'edit_posts' ),
		'schedule' => array( 'Edit the training schedule', add_query_arg( 'autofocus[section]', 'swwc_schedule', $customize ), 'customize' ),
		'fees'     => array( 'Change fees', add_query_arg( 'autofocus[section]', 'swwc_fees', $customize ), 'customize' ),
		'details'  => array( 'Update contact details', add_query_arg( 'autofocus[section]', 'swwc_club', $customize ), 'customize' ),
		'orders'   => array( 'See paid sign-ups', admin_url( 'edit.php?post_type=swwc_order' ), 'manage_options' ),
	);
	$gallery = get_page_by_path( 'gallery' );
	if ( $gallery ) {
		$links['gallery'] = array( 'Edit the gallery page', get_edit_post_link( $gallery->ID, 'raw' ), 'edit_pages' );
	}
	return $links;
}

function swwc_guide_button( $links, $key ) {
	if ( isset( $links[ $key ] ) && current_user_can( $links[ $key ][2] ) ) {
		printf( '<p><a class="button button-primary" href="%s">%s</a></p>', esc_url( $links[ $key ][1] ), esc_html( $links[ $key ][0] ) );
	}
}

add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'swwc_quick_links', 'Club quick links', function () {
		echo '<ul>';
		foreach ( swwc_guide_links() as $link ) {
			if ( current_user_can( $link[2] ) ) {
				printf( '<li><a href="%s">%s</a></li>', esc_url( $link[1] ), esc_html( $link[0] ) );
			}
		}
		echo '</ul><p><a href="' . esc_url( admin_url( 'admin.php?page=swwc-guide' ) ) . '">Open the full club guide</a></p>';
	} );
} );

function swwc_guide_page() {
	$links = swwc_guide_links();
	?>
	<div class="wrap" style="max-width:760px">
		<h1>Club guide</h1>
		<p>This covers the things you'll do most often. None of it needs any code.</p>

		<h2>Add an event or result</h2>
		<ol>
			<li>Go to <strong>Events</strong> and click <strong>Add new</strong>.</li>
			<li>Type the event name. Add details underneath if you like.</li>
			<li>In the box on the right, set the <strong>date</strong> and <strong>location</strong>. An event without a date won't show up.</li>
			<li>Click <strong>Publish</strong>.</li>
		</ol>
		<p>Events show under "Upcoming" until their date passes, then move to "Past events and results" by themselves. After the event, edit it and add the results to the description.</p>
		<?php swwc_guide_button( $links, 'event' ); ?>

		<h2>Add photos to the gallery</h2>
		<ol>
			<li>Open the Gallery page for editing.</li>
			<li>Click the <strong>+</strong> button and choose <strong>Gallery</strong>.</li>
			<li>Upload your photos. Keep "Crop images" switched on so they line up neatly.</li>
			<li>Click <strong>Update</strong>.</li>
		</ol>
		<p>Photos straight off a phone can be big, so it helps to keep each one under about 2 MB. That keeps the page quick to load.</p>
		<?php swwc_guide_button( $links, 'gallery' ); ?>

		<h2>Change the training schedule</h2>
		<p>Type one session per line, with the parts separated by a vertical bar: <code>Day | Time | Group | Venue</code>. For example: <code>Tuesday | 6:00 pm to 7:30 pm | Kids | Main hall</code>. The table on the home page updates straight away.</p>
		<?php swwc_guide_button( $links, 'schedule' ); ?>

		<h2>Change fees</h2>
		<p>Enter the price for each plan in Australian dollars. A fee of 0 hides that plan from the Join page. New prices apply to new sign-ups only. People already on a monthly plan keep the price they signed up at, and any change for them is made in your Stripe account.</p>
		<?php swwc_guide_button( $links, 'fees' ); ?>

		<h2>Update phone, address and social links</h2>
		<p>These show in the footer, on the Contact page and on the home page.</p>
		<?php swwc_guide_button( $links, 'details' ); ?>

		<h2>See payments and enquiries</h2>
		<p>Every paid sign-up is listed under <strong>Orders</strong>. Receipts, refunds and monthly renewals are handled in your Stripe account. Messages from the Contact form arrive by email at <strong><?php echo esc_html( get_option( 'admin_email' ) ); ?></strong>, and you can reply straight from that email.</p>
		<?php swwc_guide_button( $links, 'orders' ); ?>

		<h2>If something looks wrong</h2>
		<p>
			<?php
			if ( defined( 'SWWC_SUPPORT_EMAIL' ) && is_email( SWWC_SUPPORT_EMAIL ) ) {
				echo 'Email <a href="mailto:' . esc_attr( antispambot( SWWC_SUPPORT_EMAIL ) ) . '">' . esc_html( SWWC_SUPPORT_EMAIL ) . '</a> and say what you were doing when it happened.';
			} else {
				echo 'Get in touch with the person who built the site and tell them what you were doing when it happened.';
			}
			?>
		</p>
	</div>
	<?php
}
