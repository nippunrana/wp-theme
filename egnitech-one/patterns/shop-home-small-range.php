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
