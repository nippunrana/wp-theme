<?php
/**
 * Title: Shop questions
 * Slug: egnitech-one/shop-questions
 * Categories: egnitech-one
 * Description: Questions and answers for the bottom of the Shop page. Check every answer is true for your store.
 * Keywords: faq, questions, delivery, returns
 */

$egnitech_questions = array(
	__( 'Is delivery free?', 'egnitech-one' )                 => __( 'Yes. We deliver free to every state in India.', 'egnitech-one' ),
	__( 'When will my order arrive?', 'egnitech-one' )        => __( 'Each product page shows the day you can expect it. You see the exact date at checkout, once you enter your PIN code.', 'egnitech-one' ),
	__( 'Can I pay when it arrives?', 'egnitech-one' )        => __( 'Yes. Choose cash on delivery at checkout and pay when your order reaches you.', 'egnitech-one' ),
	__( 'What if I want to send it back?', 'egnitech-one' )   => __( 'You have 7 days to return it. Message or call us and we will tell you what to do next.', 'egnitech-one' ),
	__( 'How do I reach you?', 'egnitech-one' )               => __( 'On WhatsApp or by phone. You will find both at the bottom of every page.', 'egnitech-one' ),
);
?>
<!-- wp:group {"className":"egnitech-questions","layout":{"type":"default"}} -->
<div class="wp-block-group egnitech-questions">
	<!-- wp:heading -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'Good to know before you buy', 'egnitech-one' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:group {"layout":{"type":"default"}} -->
	<div class="wp-block-group">
		<?php foreach ( $egnitech_questions as $egnitech_question => $egnitech_answer ) : ?>
		<!-- wp:details -->
		<details class="wp-block-details"><summary><?php echo esc_html( $egnitech_question ); ?></summary>
			<!-- wp:paragraph -->
			<p><?php echo esc_html( $egnitech_answer ); ?></p>
			<!-- /wp:paragraph -->
		</details>
		<!-- /wp:details -->
		<?php endforeach; ?>
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
