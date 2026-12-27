<?php
/**
 * Title: Contact us
 * Slug: egnitech-one/contact
 * Categories: egnitech-one
 * Description: The Contact Us page, under its headline and text: ways to reach the business, a contact form and helpful pages.
 * Inserter: false
 */
?>
<!-- wp:group {"align":"wide","className":"egnitech-contact","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide egnitech-contact">
	<!-- wp:group {"className":"egnitech-contact__panel","layout":{"type":"default"}} -->
	<div class="wp-block-group egnitech-contact__panel">
		<!-- wp:group {"className":"egnitech-contact__intro","layout":{"type":"default"}} -->
		<div class="wp-block-group egnitech-contact__intro">
			<!-- wp:heading {"className":"egnitech-contact__lead"} -->
			<h2 class="wp-block-heading egnitech-contact__lead"><?php echo class_exists( 'WooCommerce' ) ? esc_html__( 'A question before you&nbsp;buy, or help with an order? We&nbsp;are here for both.', 'egnitech-one' ) : esc_html__( 'Tell us what you need, and we will get back to you.', 'egnitech-one' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:shortcode -->
			[egnitech_contact_ways]
			<!-- /wp:shortcode -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"egnitech-contact__card","layout":{"type":"default"}} -->
		<div class="wp-block-group egnitech-contact__card">
			<!-- wp:heading -->
			<h2 class="wp-block-heading"><?php esc_html_e( 'Send us a message', 'egnitech-one' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:shortcode -->
			[egnitech_contact_form]
			<!-- /wp:shortcode -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:shortcode -->
	[egnitech_contact_pages]
	<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
