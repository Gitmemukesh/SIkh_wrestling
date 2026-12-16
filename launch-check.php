<?php
/* Tools > Launch checklist: checks the site is ready to go live and creates any missing pages. Admins only. */
defined( 'ABSPATH' ) || exit;

function swwc_required_pages() {
	return array(
		'about'           => 'About',
		'programs'        => 'Programs',
		'gallery'         => 'Gallery',
		'events'          => 'Events',
		'join'            => 'Join',
		'contact'         => 'Contact',
		'payment-success' => 'Payment success',
	);
}

add_action( 'admin_menu', function () {
	add_management_page( 'Launch checklist', 'Launch checklist', 'manage_options', 'swwc-launch', 'swwc_launch_page' );
} );

/* Each check is array( label, state, hint ). State is ok, warn (check it) or todo. */
function swwc_launch_checks() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$checks = array();
	$add    = function ( $label, $state, $hint = '' ) use ( &$checks ) {
		$checks[] = array( $label, $state, $hint );
	};

	foreach ( swwc_required_pages() as $slug => $title ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$add( "Page: $title (/$slug/)", 'ok' );
		} elseif ( $page ) {
			$add( "Page: $title (/$slug/)", 'warn', 'The page exists but is not published.' );
		} else {
			$add( "Page: $title (/$slug/)", 'todo', 'Missing. Use the Create missing pages button.' );
		}
	}

	$add( 'Permalinks use pretty URLs', get_option( 'permalink_structure' ) ? 'ok' : 'todo', 'Settings > Permalinks: choose Post name and save. Needed for the Stripe webhook URL.' );
	$tagline = get_bloginfo( 'description' );
	$add( 'Site tagline is set', ( $tagline && 'Just another WordPress site' !== $tagline ) ? 'ok' : 'todo', 'Settings > General > Tagline. It is used as the home page description in search results.' );
	$add( 'Site icon is set', has_site_icon() ? 'ok' : 'todo', 'Settings > General > Site Icon.' );
	$add( 'Logo is uploaded', get_theme_mod( 'custom_logo' ) ? 'ok' : 'todo', 'Appearance > Customize > Site Identity.' );
	$add( 'Privacy policy page is set', get_privacy_policy_url() ? 'ok' : 'todo', 'Settings > Privacy. The footer link appears once a policy page is chosen.' );
	$add( 'Phone number is set', swwc_opt( 'phone' ) ? 'ok' : 'todo', 'Appearance > Customize > Club details.' );
	$add( 'Training address is set', swwc_address_line() ? 'ok' : 'todo', 'Appearance > Customize > Club details.' );
	$add( 'Social links are set', swwc_social_links() ? 'ok' : 'warn', 'Appearance > Customize > Club details.' );
	$add( 'Training schedule is entered', swwc_schedule_rows() ? 'ok' : 'todo', 'Appearance > Customize > Training schedule. The home page section stays hidden until you add sessions.' );
	$add( 'Primary menu is assigned', has_nav_menu( 'primary' ) ? 'ok' : 'warn', 'Optional: Appearance > Menus. An automatic menu is shown until then.' );
	$add( 'Footer menu is assigned', has_nav_menu( 'footer' ) ? 'ok' : 'warn', 'Optional: Appearance > Menus. An automatic menu is shown until then.' );

	// Payments
	$key = defined( 'SWWC_STRIPE_SECRET_KEY' ) ? (string) SWWC_STRIPE_SECRET_KEY : '';
	if ( '' === $key ) {
		$add( 'Stripe secret key', 'todo', 'Add SWWC_STRIPE_SECRET_KEY to wp-config.php, or skip online payments for launch.' );
	} elseif ( 0 === strpos( $key, 'sk_live_' ) ) {
		$add( 'Stripe secret key', 'ok', 'Live mode.' );
	} else {
		$add( 'Stripe secret key', 'warn', 'Test mode. Switch to the live key (sk_live_) and a live webhook at launch.' );
	}
	$add( 'Stripe webhook secret', defined( 'SWWC_STRIPE_WEBHOOK_SECRET' ) && SWWC_STRIPE_WEBHOOK_SECRET ? 'ok' : 'todo', 'Add SWWC_STRIPE_WEBHOOK_SECRET to wp-config.php.' );
	$add( 'At least one plan has a fee', swwc_products() ? 'ok' : 'todo', 'Appearance > Customize > Fees and payments.' );

	// Email
	$smtp = false;
	foreach ( array( 'wp-mail-smtp/wp_mail_smtp.php', 'wp-mail-smtp-pro/wp_mail_smtp.php', 'fluent-smtp/fluent-smtp.php', 'post-smtp/postman-smtp.php' ) as $plugin ) {
		if ( is_plugin_active( $plugin ) ) {
			$smtp = true;
		}
	}
	$add( 'SMTP plugin is active', $smtp ? 'ok' : 'warn', 'Install an SMTP plugin so contact form and order emails are not sent to spam.' );

	// Go-live settings
	$under_construction = false;
	foreach ( (array) get_option( 'active_plugins', array() ) as $plugin ) {
		if ( false !== stripos( $plugin, 'under-construction' ) ) {
			$under_construction = true;
		}
	}
	$add( 'Under Construction plugin is off', $under_construction ? 'warn' : 'ok', 'Deactivate it at launch so visitors see the real site.' );
	$add( 'Search engines are allowed', get_option( 'blog_public' ) ? 'ok' : 'warn', 'Settings > Reading: untick "Discourage search engines" at launch.' );
	$add( 'Site uses HTTPS', 0 === strpos( home_url(), 'https://' ) ? 'ok' : 'todo', 'Needed for payments and Stripe webhooks.' );
	$add( 'Debug mode is off', ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? 'warn' : 'ok', 'Set WP_DEBUG to false in wp-config.php on the live site.' );

	// Basic security
	$backup = false;
	foreach ( (array) get_option( 'active_plugins', array() ) as $plugin ) {
		foreach ( array( 'updraftplus', 'backwpup', 'duplicator', 'blogvault', 'wpvivid' ) as $name ) {
			if ( false !== stripos( $plugin, $name ) ) {
				$backup = true;
			}
		}
	}
	$add( 'A backup plugin is active', $backup ? 'ok' : 'warn', 'Install a backup plugin, or confirm the host takes daily backups.' );
	$add( 'No user is named "admin"', username_exists( 'admin' ) ? 'todo' : 'ok', 'Create a new administrator with a different name, then delete the "admin" user.' );

	return $checks;
}

function swwc_launch_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$checks = swwc_launch_checks();
	$ok     = count( array_filter( $checks, function ( $c ) {
		return 'ok' === $c[1];
	} ) );
	$labels = array( 'ok' => '✔ OK', 'warn' => '! Check', 'todo' => '✖ To do' );
	?>
	<div class="wrap">
		<h1>Launch checklist</h1>
		<?php if ( isset( $_GET['created'] ) ) : ?>
			<div class="notice notice-success"><p>Created <?php echo (int) absint( wp_unslash( $_GET['created'] ) ); ?> page(s).</p></div>
		<?php endif; ?>
		<p><strong><?php echo (int) $ok; ?> of <?php echo count( $checks ); ?></strong> checks are OK. Fix the items marked To do or Check, then reload this page.</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="swwc_create_pages">
			<?php wp_nonce_field( 'swwc_create_pages' ); ?>
			<?php submit_button( 'Create missing pages', 'secondary', 'submit', false ); ?>
		</form>

		<table class="widefat striped" style="max-width:960px;margin-top:1rem">
			<thead><tr><th>Check</th><th>Status</th><th>What to do</th></tr></thead>
			<tbody>
			<?php foreach ( $checks as $c ) : ?>
				<tr>
					<td><?php echo esc_html( $c[0] ); ?></td>
					<td><strong><?php echo esc_html( $labels[ $c[1] ] ); ?></strong></td>
					<td><?php echo esc_html( $c[2] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/* Creates any required page that does not exist yet. Templates apply automatically by page slug. */
function swwc_create_pages() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You are not allowed to do this.', 403 );
	}
	check_admin_referer( 'swwc_create_pages' );

	$created = 0;
	foreach ( swwc_required_pages() as $slug => $title ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => $title,
			'post_name'   => $slug,
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			$created++;
		}
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'swwc-launch', 'created' => $created ), admin_url( 'tools.php' ) ) );
	exit;
}
add_action( 'admin_post_swwc_create_pages', 'swwc_create_pages' );
