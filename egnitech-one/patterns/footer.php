<?php
/**
 * Title: Footer
 * Slug: egnitech-one/footer
 * Categories: egnitech-one
 * Block Types: core/template-part/footer
 * Description: Site footer with logo, promises, links, contact details, copyright and credits.
 * Inserter: false
 */

$footer_copyright = egnitech_one_get_footer_copyright();
$footer_credits   = egnitech_one_get_footer_credits();
?>
<!-- wp:group {"className":"egnitech-footer","layout":{"type":"constrained"},"lock":{"move":true,"remove":true}} -->
<div class="wp-block-group egnitech-footer">
	<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:shortcode -->
		[egnitech_footer]
		<!-- /wp:shortcode -->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"wide","className":"egnitech-footer__end","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
	<div class="wp-block-group alignwide egnitech-footer__end">
		<!-- wp:paragraph {"fontSize":"small"} -->
		<p class="has-small-font-size"><?php echo wp_kses_post( $footer_copyright ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"fontSize":"small"} -->
		<p class="has-small-font-size"><?php echo wp_kses_post( $footer_credits ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
