<?php
/* Template Name: Payment success */
get_header();
?>
<main id="main">
<?php get_template_part( 'template-parts/hero-small', null, array( 'title' => 'Thank you', 'intro' => 'Your payment was submitted.' ) ); ?>

<section class="section">
	<div class="wrap prose">
		<h2>What happens next</h2>
		<p>Stripe will email your receipt shortly. We will contact you to confirm your first session.</p>
		<p>If you do not hear from us within [X] days, please <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">contact us</a>.</p>
	</div>
</section>
</main>
<?php get_footer(); ?>
