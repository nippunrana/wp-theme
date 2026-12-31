/**
 * Homepage slider (patterns/home-slider.php): adds the bar under the slides, with a tab for each one that
 * carries its headline, the arrows and a pause button. Swiping is the browser's own (scroll-snap in
 * style.css). With one slide there is nothing to add.
 *
 * On a wide screen with a mouse the slides also move by themselves. The active tab's line fills in 7 seconds
 * (style.css), and its end is what moves on, so a held line and a held slider are the same thing. It holds
 * while the pointer or the keyboard is on the slider and while it is out of view. It stops for good once the
 * visitor moves a slide. It never runs on phones or when the device asks for less motion.
 *
 * Slides move only by scrolling their own track: scrollIntoView() would scroll the whole page.
 */
document.addEventListener( 'DOMContentLoaded', () => {
	if ( window.frameElement ) {
		return;
	}

	const words = window.egnitechSlider;
	const canPlay = window.matchMedia( '(min-width: 900px) and (hover: hover) and (prefers-reduced-motion: no-preference)' );
	const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	const icon = ( path, name = '' ) => `<svg class="${ name }" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="${ path }"/></svg>`;

	document.querySelectorAll( '.egnitech-slider' ).forEach( ( slider ) => {
		const track = slider.querySelector( '.egnitech-slider__track' );
		const slides = track ? [ ...track.querySelectorAll( ':scope > .egnitech-slide' ) ] : [];
		if ( slides.length < 2 ) {
			return;
		}

		const button = ( className, label, html ) => {
			const element = document.createElement( 'button' );
			element.type = 'button';
			element.className = className;
			element.innerHTML = html;
			if ( label ) {
				element.setAttribute( 'aria-label', label );
			}
			return element;
		};

		slider.setAttribute( 'role', 'region' );
		slider.setAttribute( 'aria-roledescription', words.carousel );
		slider.setAttribute( 'aria-label', words.label );

		const tabs = slides.map( ( slide, i ) => {
			const name = slide.querySelector( 'h1, h2, h3, h4' )?.textContent.trim() || `${ i + 1 }`;
			slide.setAttribute( 'role', 'group' );
			slide.setAttribute( 'aria-label', name );

			const tab = button( 'egnitech-slider__tab', name, '<span class="egnitech-slider__line"></span><span class="egnitech-slider__name"></span>' );
			tab.lastElementChild.textContent = name;
			return tab;
		} );
		const list = document.createElement( 'div' );
		list.className = 'egnitech-slider__tabs';
		list.append( ...tabs );

		const previous = button( 'egnitech-slider__button', words.previous, icon( 'm15 18-6-6 6-6' ) );
		const next = button( 'egnitech-slider__button', words.next, icon( 'm9 18 6-6-6-6' ) );
		const play = button( 'egnitech-slider__button egnitech-slider__play', '', icon( 'M8 5v14M16 5v14', 'is-pause' ) + icon( 'M7 4.5v15l12-7.5z', 'is-play' ) );

		const bar = document.createElement( 'div' );
		bar.className = 'egnitech-slider__bar';
		bar.append( list, previous, next, play );
		slider.append( bar );
		slider.classList.add( 'is-ready' );

		// Where the track is scrolled to when a slide is in view.
		const offset = ( slide ) => slide.offsetLeft - slides[ 0 ].offsetLeft;
		const distance = ( slide ) => Math.abs( offset( slide ) - track.scrollLeft );
		const nearest = () => slides.reduce( ( best, slide, i ) => ( distance( slide ) < distance( slides[ best ] ) ? i : best ), 0 );

		let active = -1;
		const mark = () => {
			const index = nearest();
			if ( index === active ) {
				return;
			}
			active = index;
			tabs.forEach( ( tab, i ) => {
				if ( i === index ) {
					tab.setAttribute( 'aria-current', 'true' );
				} else {
					tab.removeAttribute( 'aria-current' );
				}
			} );
		};

		const go = ( index ) => {
			track.scrollTo( {
				left: offset( slides[ ( index + slides.length ) % slides.length ] ),
				behavior: reduceMotion.matches ? 'auto' : 'smooth',
			} );
		};

		let frame = 0;
		track.addEventListener( 'scroll', () => {
			frame = frame || window.requestAnimationFrame( () => {
				frame = 0;
				mark();
			} );
		}, { passive: true } );
		mark();

		// Moving by itself.
		const setPlaying = ( isPlaying ) => {
			slider.classList.toggle( 'is-playing', isPlaying );
			play.setAttribute( 'aria-label', isPlaying ? words.pause : words.play );
		};
		const stop = () => setPlaying( false );
		const holds = { pointer: false, focus: false, away: true, hidden: document.hidden };
		const hold = ( why, isHeld ) => {
			holds[ why ] = isHeld;
			slider.classList.toggle( 'is-held', Object.values( holds ).includes( true ) );
		};

		setPlaying( canPlay.matches );
		canPlay.addEventListener( 'change', stop );
		list.addEventListener( 'animationend', () => go( active + 1 ) );

		tabs.forEach( ( tab, i ) => tab.addEventListener( 'click', () => {
			stop();
			go( i );
		} ) );
		previous.addEventListener( 'click', () => {
			stop();
			go( active - 1 );
		} );
		next.addEventListener( 'click', () => {
			stop();
			go( active + 1 );
		} );
		play.addEventListener( 'click', () => {
			const isPlaying = ! slider.classList.contains( 'is-playing' );
			setPlaying( isPlaying );
			if ( isPlaying ) {
				// The visitor asked for it, with the pointer or the keyboard still on the button.
				hold( 'pointer', false );
				hold( 'focus', false );
			}
		} );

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

		slider.addEventListener( 'pointerenter', () => hold( 'pointer', true ) );
		slider.addEventListener( 'pointerleave', () => hold( 'pointer', false ) );
		slider.addEventListener( 'focusin', () => hold( 'focus', slider.matches( ':has(:focus-visible)' ) ) );
		slider.addEventListener( 'focusout', () => hold( 'focus', false ) );
		document.addEventListener( 'visibilitychange', () => hold( 'hidden', document.hidden ) );
		new window.IntersectionObserver( ( entries ) => hold( 'away', ! entries[ 0 ].isIntersecting ), { threshold: 0.4 } ).observe( slider );

		// Fetch the other slides' pictures once the page itself is done, before anyone gets to them.
		const fetchPictures = () => track.querySelectorAll( 'img[loading="lazy"]' ).forEach( ( img ) => {
			img.loading = 'eager';
		} );
		if ( 'complete' === document.readyState ) {
			fetchPictures();
		} else {
			window.addEventListener( 'load', fetchPictures );
		}
	} );
} );
