<?php
/**
 * Title: Shop homepage: small range (5–10 products)
 * Slug: egnitech-one/shop-home-small-range
 * Categories: egnitech-one
 * Block Types: core/post-content
 * Post Types: page
 * Description: Room for a banner and a slider to make your own, then your promises, every product and the latest good reviews, which fill themselves. Use it with the page template of the same name.
 * Keywords: home, homepage, shop, store, slider, banner
 */

// Not wp:pattern blocks: WordPress would lock the slides, and the owner could not add or remove one.
require __DIR__ . '/home-banner.php';
require __DIR__ . '/home-slider.php';
?>

<!-- wp:egnitech-one/store-promises {"align":"wide"} /-->

<!-- wp:egnitech-one/product-range {"align":"wide"} /-->

<!-- wp:egnitech-one/product-reviews {"align":"wide"} /-->

<!-- wp:group {"metadata":{"name":"About the shop"},"align":"wide","className":"egnitech-home-story","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide egnitech-home-story">
	<!-- wp:heading -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'Why the range is small', 'egnitech-one' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'Fewer products means we know each one well. If you are not sure which one fits, ask us first and buy second.', 'egnitech-one' ); ?></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
