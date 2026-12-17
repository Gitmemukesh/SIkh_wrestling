<?php
/* Home page. Copy in [brackets] is placeholder until the client supplies content. */
get_header();

$ready      = function_exists( 'swwc_payments_ready' ) && swwc_payments_ready();
$cta_url    = home_url( $ready ? '/join/' : '/contact/' );
$cta_label  = $ready ? 'Join the club' : 'Book a trial session';
$events     = swwc_events_query( 'upcoming', 3 );
$has_events = $events->have_posts();
$schedule   = swwc_schedule_rows();
?>
<main id="main">

<section class="hero">
	<div class="mat" aria-hidden="true"></div>
	<div class="wrap">
		<h1>Wrestling built on discipline, seva and heart</h1>
		<p>A community wrestling club for kids, juniors and adults. Come along to a trial session and see how we train.</p>
		<div class="actions">
			<a class="btn btn-primary" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
			<?php if ( $schedule ) : ?><a class="btn btn-ghost" href="#schedule">See training times</a><?php endif; ?>
		</div>
	</div>
</section>

<section id="about" class="section">
	<div class="wrap about">
		<div>
			<h2>A club rooted in Sikh values</h2>
			<p>Sikh Warriors Wrestling Club brings the Punjabi tradition of kushti to Australia. We train with respect for our coaches, our partners and the mat.</p>
			<p><a class="more" href="<?php echo esc_url( home_url( '/about/' ) ); ?>">Read our story</a></p>
		</div>
		<ul class="values">
			<li><strong>Discipline</strong> Show up, work hard, keep improving.</li>
			<li><strong>Respect</strong> Every training partner makes you better.</li>
			<li><strong>Seva</strong> We give back to the community that raised us.</li>
		</ul>
	</div>
</section>

<section id="programs" class="section section--chalk">
	<div class="wrap">
		<div class="section-head">
			<h2>Programs</h2>
			<a class="more" href="<?php echo esc_url( home_url( '/programs/' ) ); ?>">See all programs</a>
		</div>
		<!-- TODO: confirm age groups with client -->
		<div class="program"><div class="age">6–11</div><div><h3>Kids</h3><p>Balance, movement and basic technique in a fun, supervised class.</p></div></div>
		<div class="program"><div class="age">12–17</div><div><h3>Juniors</h3><p>Technical training and fitness for beginners through to competitors.</p></div></div>
		<div class="program"><div class="age">18+</div><div><h3>Adults</h3><p>Strength, conditioning and live wrestling for all experience levels.</p></div></div>
	</div>
</section>

<?php if ( $has_events ) : ?>
<section class="section">
	<div class="wrap">
		<div class="section-head">
			<h2>Upcoming events</h2>
			<a class="more" href="<?php echo esc_url( home_url( '/events/' ) ); ?>">All events and results</a>
		</div>
		<?php swwc_render_events( $events, '' ); ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $schedule ) : ?>
<section id="schedule" class="section<?php echo $has_events ? ' section--chalk' : ''; ?>">
	<div class="wrap">
		<h2>Training schedule</h2>
		<div class="table-scroll" tabindex="0" role="region" aria-label="Weekly training schedule">
			<table>
				<caption class="screen-reader-text">Weekly training schedule</caption>
				<thead><tr><th scope="col">Day</th><th scope="col">Time</th><th scope="col">Group</th><th scope="col">Venue</th></tr></thead>
				<tbody>
					<?php foreach ( $schedule as $row ) : ?>
					<tr><td><?php echo esc_html( $row[0] ); ?></td><td><?php echo esc_html( $row[1] ); ?></td><td><?php echo esc_html( $row[2] ); ?></td><td><?php echo esc_html( $row[3] ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
<?php endif; ?>

<section id="join" class="section section--navy">
	<div class="wrap join">
		<div>
			<h2>Come and train with us</h2>
			<p>New to wrestling? Tell us who is joining and we will help you pick a class.</p>
			<div class="actions">
				<a class="btn btn-primary" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
				<?php if ( $ready ) : ?><a class="btn btn-ghost" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Ask a question</a><?php endif; ?>
			</div>
		</div>
		<dl>
			<dt>Email</dt><dd><a href="mailto:<?php echo antispambot( swwc_contact_email() ); ?>"><?php echo antispambot( swwc_contact_email() ); ?></a></dd>
			<?php if ( swwc_opt( 'phone' ) ) : ?><dt>Phone</dt><dd><a href="<?php echo esc_url( swwc_phone_href() ); ?>"><?php echo esc_html( swwc_opt( 'phone' ) ); ?></a></dd><?php endif; ?>
			<?php if ( swwc_address_line() ) : ?><dt>Location</dt><dd><?php echo esc_html( swwc_address_line() ); ?></dd><?php endif; ?>
		</dl>
	</div>
</section>

</main>
<?php get_footer(); ?>
