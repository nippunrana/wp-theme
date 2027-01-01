/**
 * Cart drawer: puts each product's starred trust badges in a line of their own under it.
 *
 * The badges arrive as the theme's own escaped markup with each cart item
 * (inc/woocommerce-cart-drawer-content.php). WooCommerce fills in the short description itself;
 * assets/css/trust-badges.css hides it while this element is not empty.
 */
import { store, getContext, getElement } from '@wordpress/interactivity';

store( 'egnitech-one/cart-drawer', {
	callbacks: {
		showBadges() {
			const { ref } = getElement();
			const { cartItem } = getContext( 'woocommerce' );
			ref.innerHTML = cartItem.extensions?.[ 'egnitech-one' ]?.badges ?? '';
		},
	},
} );
