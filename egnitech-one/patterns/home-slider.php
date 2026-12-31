<?php
/**
 * Title: Homepage slider
 * Slug: egnitech-one/home-slider
 * Categories: egnitech-one
 * Description: Large slides with a headline, a line of text, a button and a picture. They start with your first products. Change any of it.
 * Keywords: slider, banner, hero, carousel, homepage
 */
?>
<!-- wp:group {"metadata":{"name":"Slider"},"align":"wide","className":"egnitech-slider","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide egnitech-slider">
	<!-- wp:group {"metadata":{"name":"Slides"},"className":"egnitech-slider__track","layout":{"type":"default"}} -->
	<div class="wp-block-group egnitech-slider__track">
		<?php foreach ( $egnitech_slides ?? egnitech_one_home_slides() as $egnitech_i => $egnitech_slide ) : ?>
			<?php
			$egnitech_level   = 0 === $egnitech_i ? 1 : 2;
			$egnitech_is_long = mb_strlen( $egnitech_slide['title'] ) > 40;
			?>
		<!-- wp:group {"metadata":{"name":"Slide"},"className":"egnitech-slide","layout":{"type":"default"}} -->
		<div class="wp-block-group egnitech-slide">
			<!-- wp:group {"className":"egnitech-slide__text","layout":{"type":"default"}} -->
			<div class="wp-block-group egnitech-slide__text">
				<?php if ( '' !== $egnitech_slide['label'] ) : ?>
				<!-- wp:paragraph {"className":"egnitech-slide__label"} -->
				<p class="egnitech-slide__label"><?php echo esc_html( $egnitech_slide['label'] ); ?></p>
				<!-- /wp:paragraph -->
				<?php endif; ?>

				<!-- wp:heading {"level":<?php echo (int) $egnitech_level . ( $egnitech_is_long ? ',"className":"is-long"' : '' ); ?>} -->
				<h<?php echo (int) $egnitech_level; ?> class="wp-block-heading<?php echo $egnitech_is_long ? ' is-long' : ''; ?>"><?php echo esc_html( $egnitech_slide['title'] ); ?></h<?php echo (int) $egnitech_level; ?>>
				<!-- /wp:heading -->

				<?php if ( '' !== $egnitech_slide['text'] ) : ?>
				<!-- wp:paragraph -->
				<p><?php echo esc_html( $egnitech_slide['text'] ); ?></p>
				<!-- /wp:paragraph -->
				<?php endif; ?>

				<!-- wp:buttons -->
				<div class="wp-block-buttons"><!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $egnitech_slide['url'] ); ?>"><?php echo esc_html( $egnitech_slide['button'] ); ?></a></div>
				<!-- /wp:button --></div>
				<!-- /wp:buttons -->
			</div>
			<!-- /wp:group -->

			<?php if ( $egnitech_slide['image_id'] ) : ?>
			<!-- wp:image {"id":<?php echo (int) $egnitech_slide['image_id']; ?>,"sizeSlug":"large","linkDestination":"none","className":"egnitech-slide__picture"} -->
			<figure class="wp-block-image size-large egnitech-slide__picture"><img src="<?php echo esc_url( $egnitech_slide['image'] ); ?>" alt="" class="wp-image-<?php echo (int) $egnitech_slide['image_id']; ?>"/></figure>
			<!-- /wp:image -->
			<?php else : ?>
			<!-- wp:image {"sizeSlug":"large","className":"egnitech-slide__picture"} -->
			<figure class="wp-block-image size-large egnitech-slide__picture"><img src="<?php echo esc_url( $egnitech_slide['image'] ); ?>" alt=""/></figure>
			<!-- /wp:image -->
			<?php endif; ?>
		</div>
		<!-- /wp:group -->
		<?php endforeach; ?>
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
