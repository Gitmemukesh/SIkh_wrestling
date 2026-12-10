<?php
/* Template Name: Join */
get_header();
?>
<main id="main">
<?php get_template_part( 'template-parts/hero-small', null, array( 'title' => 'Join the club', 'intro' => 'Choose a plan and pay securely online.' ) ); ?>

<section class="section">
	<div class="wrap pay-layout">
		<div>
			<?php swwc_render_payment_form(); ?>
		</div>
		<aside class="pay-info">
			<h2>How it works</h2>
			<ol>
				<li>Pick a plan and tell us who will be training.</li>
				<li>Pay on Stripe's secure page. Stripe emails you a receipt.</li>
				<li>We contact you to confirm your first session.</li>
			</ol>
			<p>[Add refund policy and what is included in each plan.]</p>
		</aside>
	</div>
</section>
</main>
<?php get_footer(); ?>
