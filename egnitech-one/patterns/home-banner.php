<?php
/**
 * Title: Homepage banner
 * Slug: egnitech-one/home-banner
 * Categories: egnitech-one
 * Description: One picture across the whole screen, with a second one for phones if you like. Visitors see nothing until you choose a picture.
 * Keywords: banner, hero, header, picture, image, homepage
 */
?>
<!-- wp:group {"metadata":{"name":"Banner"},"align":"full","className":"egnitech-banner","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull egnitech-banner">
	<!-- wp:image {"metadata":{"name":"Banner picture"},"sizeSlug":"full","className":"egnitech-banner__main"} -->
	<figure class="wp-block-image size-full egnitech-banner__main"><img alt=""/></figure>
	<!-- /wp:image -->

	<!-- wp:image {"metadata":{"name":"Banner picture for phones"},"sizeSlug":"full","className":"egnitech-banner__phone"} -->
	<figure class="wp-block-image size-full egnitech-banner__phone"><img alt=""/></figure>
	<!-- /wp:image -->
</div>
<!-- /wp:group -->
