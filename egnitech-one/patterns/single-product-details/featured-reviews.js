/**
 * Featured reviews slider (inc/woocommerce-featured-reviews.php): lights the dot of the review in
 * view, moves to a review when its dot is pressed, and slides by itself when Theme Options turns
 * Auto-slide on. Swiping is the browser's own (scroll-snap in featured-reviews.css). Loaded only
 * on products with two or more reviews to show.
 *
 * Slides move only by scrolling the slider's own track. The page sets scroll-behavior: smooth, so
 * scrollIntoView() or focus() on a slide would scroll the whole page to the reviews.
 *
 * Auto-slide pauses while the pointer or keyboard focus is on the slider, and while it is off
 * screen or hidden (the other screen size's copy). It stops for good once the shopper swipes or
 * scrolls the slider or presses a dot, and never runs when the device asks for reduced motion.
 */
document.addEventListener( 'DOMContentLoaded', () => {
	if ( window.frameElement ) {
		return;
	}

	const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	document.querySelectorAll( '.egnitech-featured-reviews.is-slider' ).forEach( ( slider ) => {
		const track = slider.querySelector( '.egnitech-featured-reviews__track' );
		const slides = [ ...track.children ];
		const dots = [ ...slider.querySelectorAll( '.egnitech-featured-reviews__dot' ) ];
		const seconds = Number( slider.dataset.autoslide );

		// Where the track is scrolled to when a review sits at its start.
		const offset = ( slide ) => slide.offsetLeft - slides[ 0 ].offsetLeft;

		// The review in view. The last one cannot reach the start while the one before it still
		// shows, so the end of the track counts as the last.
		const current = () => {
			if ( track.scrollLeft >= track.scrollWidth - track.clientWidth - 2 ) {
				return slides.length - 1;
			}
			let nearest = 0;
			slides.forEach( ( slide, i ) => {
				if ( Math.abs( offset( slide ) - track.scrollLeft ) < Math.abs( offset( slides[ nearest ] ) - track.scrollLeft ) ) {
					nearest = i;
				}
			} );
			return nearest;
		};

		// 'auto' jumps: the track sets no scroll-behavior of its own (the page's smooth is not inherited).
		const go = ( index ) => {
			track.scrollTo( {
				left: offset( slides[ index ] ),
				behavior: reduceMotion.matches ? 'auto' : 'smooth',
			} );
		};

		let frame = 0;
		const lightDot = () => {
			frame = 0;
			const index = current();
			dots.forEach( ( dot, i ) => {
				if ( i === index ) {
					dot.setAttribute( 'aria-current', 'true' );
				} else {
					dot.removeAttribute( 'aria-current' );
				}
			} );
		};

		track.addEventListener( 'scroll', () => {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( lightDot );
			}
		}, { passive: true } );

		// Auto-slide.
		let stopped = ! seconds || reduceMotion.matches;
		let paused = false;
		let visible = false;
		let timer = 0;

		const schedule = () => {
			window.clearInterval( timer );
			timer = 0;
			if ( ! stopped && ! paused && visible && ! document.hidden ) {
				timer = window.setInterval( () => go( ( current() + 1 ) % slides.length ), seconds * 1000 );
			}
		};

		const stop = () => {
			stopped = true;
			schedule();
		};

		dots.forEach( ( dot, i ) => {
			dot.addEventListener( 'click', () => {
				stop();
				go( i );
			} );
		} );

		if ( stopped ) {
			return;
		}

		slider.addEventListener( 'pointerenter', () => {
			paused = true;
			schedule();
		} );
		slider.addEventListener( 'pointerleave', () => {
			paused = false;
			schedule();
		} );
		slider.addEventListener( 'focusin', () => {
			paused = true;
			schedule();
		} );
		slider.addEventListener( 'focusout', ( event ) => {
			if ( ! slider.contains( event.relatedTarget ) ) {
				paused = false;
				schedule();
			}
		} );

		// A swipe, a sideways wheel or trackpad scroll, or a key that scrolls the focused track.
		track.addEventListener( 'pointerdown', stop, { passive: true } );
		track.addEventListener( 'wheel', ( event ) => {
			if ( Math.abs( event.deltaX ) > Math.abs( event.deltaY ) ) {
				stop();
			}
		}, { passive: true } );
		track.addEventListener( 'keydown', ( event ) => {
			if ( 'Tab' !== event.key ) {
				stop();
			}
		} );

		new window.IntersectionObserver( ( entries ) => {
			visible = entries[ 0 ].isIntersecting;
			schedule();
		} ).observe( slider );

		document.addEventListener( 'visibilitychange', schedule );
	} );
} );
