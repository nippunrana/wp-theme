/**
 * Product stories (inc/woocommerce-product-stories-display.php): a story circle opens the story
 * viewer, a <dialog> printed once at the end of the page, which plays the product's stories in
 * order from that one and loops back to the first. Loaded only on products with a story to show.
 *
 * An image shows for 5 seconds; a video plays to its end, muted until the shopper turns sound on.
 * Sound then stays on until the viewer closes. The ring shows the seconds left and is also the pause
 * button. Holding a finger or the mouse down pauses too, and so does hiding the tab (WCAG 2.2.2).
 * With prefers-reduced-motion nothing moves on by itself: the shopper taps Next.
 *
 * Buy Now has no cart logic of its own. Once the viewer has closed, it presses the page's real
 * button, as the sticky Buy Now bar does: the side cart is an ordinary page element, so it would
 * open underneath a modal dialog, out of reach.
 *
 * Every video plays in the one <video> element, whose source changes, so that on iPhone the sound
 * the shopper turned on stays allowed.
 *
 * YouTube and Instagram stories play in those sites' own players (product-stories-embeds.js), with
 * the bars, buttons, caption and Buy Now above and below the player, never over it (.is-embed).
 * A YouTube story has the ring and sound button as a video does. An Instagram one has neither and
 * waits for the shopper: no website can tell when an embedded post ends. A tap on either player is
 * that site's, so holding and swiping work only around it.
 *
 * Seen rings and shared links live only in the browser, never in the cached page: the stories this
 * browser has shown are kept in localStorage by key, and a link ending #story-{key} opens that
 * story. The key names its source and id, not its position, so reordering keeps old links working.
 *
 * What happens in the viewer is reported to product-stories-analytics.js, which sends it to Google
 * Analytics through the page's own Google tag, if it has one.
 */
( () => {
	const viewer = document.querySelector( '.egnitech-story-viewer' );
	if ( ! viewer || 'function' !== typeof viewer.showModal ) {
		return;
	}

	const IMAGE_SECONDS = 5;
	const HOLD_MS = 250;
	const SWIPE_PX = 50;
	const SEEN_STORE = 'egnitech-one-stories-seen';
	const SEEN_LIMIT = 200; // Keys kept, newest last, so the list never grows without end.

	const stories = JSON.parse( viewer.dataset.stories );
	const i18n = JSON.parse( viewer.dataset.i18n );
	const count = stories.length;
	const root = document.documentElement;
	const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	const circles = [ ...document.querySelectorAll( '.egnitech-product-story' ) ];
	const bars = [ ...viewer.querySelectorAll( '.egnitech-story-viewer__bar > span' ) ];
	const label = viewer.querySelector( '.egnitech-story-viewer__label' );
	const caption = viewer.querySelector( '.egnitech-story-viewer__caption' );
	const status = viewer.querySelector( '.egnitech-story-viewer__status' );
	const timer = viewer.querySelector( '.egnitech-story-viewer__timer' );
	const ringFill = timer.querySelector( '.egnitech-story-viewer__ring-fill' );
	const secondsLeft = timer.querySelector( '.egnitech-story-viewer__seconds' );
	const sound = viewer.querySelector( '.egnitech-story-viewer__sound' );
	const image = viewer.querySelector( '.egnitech-story-viewer__image' );
	const video = viewer.querySelector( '.egnitech-story-viewer__video' );
	const embedBox = viewer.querySelector( '.egnitech-story-viewer__embed' );
	const embeds = window.egnitechOneStoryEmbeds; // Only on a product with a YouTube or Instagram story.
	const analytics = window.egnitechOneStoryAnalytics; // Missing if a content blocker stopped its file.
	const prevButton = viewer.querySelector( '.egnitech-story-viewer__nav.is-prev' );
	const nextButton = viewer.querySelector( '.egnitech-story-viewer__nav.is-next' );
	const buy = viewer.querySelector( '.egnitech-story-viewer__buy' );
	const closeButton = viewer.querySelector( '.egnitech-story-viewer__close' );
	const ringLength = 2 * Math.PI * ringFill.r.baseVal.value;
	ringFill.style.strokeDasharray = String( ringLength );

	// The page's main button, found as the sticky Buy Now bar finds it: Buy Now when it is on,
	// otherwise Add to Cart. None when the product cannot be bought, and none for a grouped
	// product, whose button needs quantities chosen first.
	const form = document.querySelector( 'form.cart' );
	const realButton = form && ! form.classList.contains( 'grouped_form' )
		? form.querySelector( '.egnitech-buy-now-button' ) || form.querySelector( '.single_add_to_cart_button' )
		: null;
	buy.hidden = ! realButton;

	let index = 0;
	let story = stories[ 0 ];
	let opener = null;
	let duration = 0; // Seconds the story lasts; a video's is known once its metadata loads.
	let elapsed = 0; // An image's seconds shown so far, while its clock is stopped.
	let startedAt = 0; // When an image's clock last started (performance.now()).
	let clock = false; // An image's clock is running.
	let imageReady = false;
	let userPaused = false;
	let holding = false;
	let soundOn = false;
	let buyAfterClose = false;
	let failures = 0;
	let frame = 0;
	let shownSeconds = null;

	// Fills a translated string's %1$d and %2$s.
	const fill = ( format, ...values ) => values.reduce( ( text, value, i ) => text.replace( new RegExp( `%${ i + 1 }\\$[ds]` ), value ), format );

	const running = () => viewer.open && ! userPaused && ! holding && ! document.hidden;

	// The seen list. Storage can be blocked (private modes, strict privacy settings), and then
	// every read and write throws: the rings simply stay unseen.
	const readSeen = () => {
		try {
			const seen = JSON.parse( window.localStorage.getItem( SEEN_STORE ) || '[]' );
			return Array.isArray( seen ) ? seen : [];
		} catch {
			return [];
		}
	};

	// Both copies of the row (one per screen size) show the same rings.
	const markSeen = ( key ) => {
		circles.filter( ( circle ) => circle.dataset.key === key ).forEach( ( circle ) => {
			circle.classList.add( 'is-seen' );
			circle.querySelector( '.egnitech-product-story__seen' ).hidden = false;
		} );
	};

	const remember = ( key ) => {
		markSeen( key );
		const seen = readSeen().filter( ( item ) => item !== key );
		seen.push( key );
		try {
			window.localStorage.setItem( SEEN_STORE, JSON.stringify( seen.slice( -SEEN_LIMIT ) ) );
		} catch {}
	};

	// Seconds into the current story.
	const position = () => {
		if ( 'video' === story.type ) {
			return video.currentTime || 0;
		}
		if ( 'youtube' === story.type ) {
			return embeds.time();
		}
		return clock ? elapsed + ( performance.now() - startedAt ) / 1000 : elapsed;
	};

	const setSound = ( on ) => {
		soundOn = on;
		video.muted = ! on;
		sound.setAttribute( 'aria-pressed', String( on ) );
		if ( 'youtube' === story.type ) {
			embeds.mute( ! on );
		}
	};

	// Draws the bar and the ring, and moves an image on when its time is up.
	const paint = () => {
		frame = 0;
		if ( 'youtube' === story.type ) {
			duration = embeds.duration(); // Known once YouTube has loaded the video.
		}
		const done = duration ? Math.min( 1, position() / duration ) : 0;
		bars[ index ].style.transform = `scaleX(${ done })`;
		ringFill.style.strokeDashoffset = String( ringLength * done );
		const left = duration ? String( Math.max( 0, Math.ceil( duration - position() ) ) ) : '';
		if ( left !== shownSeconds ) {
			secondsLeft.textContent = left;
			shownSeconds = left;
		}
		if ( clock && done >= 1 ) {
			analytics?.completed( story, index );
			next();
			return;
		}
		if ( running() && 'instagram' !== story.type ) {
			frame = window.requestAnimationFrame( paint );
		}
	};

	// Plays the video, muted where the browser refuses sound, and leaves it paused (the ring
	// then offers Play) where the browser refuses to start it by itself at all.
	const play = () => {
		video.play().catch( ( error ) => {
			// Only NotAllowedError is a refusal. AbortError: a newer source or a pause() came
			// first. NotSupportedError: the file cannot play, and its error event skips it.
			if ( 'NotAllowedError' !== error.name ) {
				return;
			}
			if ( ! video.muted ) {
				setSound( false );
				play();
				return;
			}
			userPaused = true;
			sync();
		} );
	};

	// Starts or stops the current story to match the reasons to pause, then repaints.
	const sync = () => {
		const run = running();
		analytics?.playing( run );
		timer.classList.toggle( 'is-paused', userPaused );
		timer.setAttribute( 'aria-label', userPaused ? i18n.play : i18n.pause );
		if ( 'video' === story.type ) {
			if ( run && video.paused && ! video.ended ) {
				play();
			} else if ( ! run && ! video.paused ) {
				video.pause();
			}
		} else if ( 'youtube' === story.type ) {
			if ( run ) {
				embeds.play();
			} else {
				embeds.pause();
			}
		} else if ( run && imageReady && ! clock && ! reduceMotion.matches ) {
			startedAt = performance.now();
			clock = true;
		} else if ( ! run && clock ) {
			elapsed = position();
			clock = false;
		}
		window.cancelAnimationFrame( frame );
		paint();
	};

	const show = ( i ) => {
		window.cancelAnimationFrame( frame );
		index = ( i + count ) % count;
		story = stories[ index ];
		duration = 'image' === story.type ? IMAGE_SECONDS : 0;
		elapsed = 0;
		clock = false;
		imageReady = false;
		shownSeconds = null;

		bars.forEach( ( bar, b ) => {
			bar.style.transform = `scaleX(${ b < index ? 1 : 0 })`;
		} );
		label.textContent = story.label;
		label.hidden = '' === story.label;
		caption.textContent = story.caption;
		caption.hidden = '' === story.caption;
		remember( story.key );
		status.textContent = fill( i18n.position, index + 1, count ) + ( story.label ? `: ${ story.label }` : '' );
		// Under reduced motion an image never moves on, so it has no countdown; an Instagram post
		// never has one. A button hidden here cannot keep the focus: it goes to Close, which is
		// always there. Read before hiding: the browser drops the focus as soon as the button hides.
		const focused = document.activeElement;
		timer.hidden = ( 'image' === story.type && reduceMotion.matches ) || 'instagram' === story.type;
		sound.hidden = 'video' !== story.type && 'youtube' !== story.type;
		if ( ( timer === focused && timer.hidden ) || ( sound === focused && sound.hidden ) ) {
			closeButton.focus();
		}

		const embedded = 'youtube' === story.type || 'instagram' === story.type;
		viewer.classList.toggle( 'is-embed', embedded );
		embedBox.hidden = ! embedded;
		if ( ! embedded ) {
			embeds?.stop();
		}
		if ( 'video' !== story.type ) {
			video.pause();
			video.removeAttribute( 'src' );
			video.load();
			video.hidden = true;
		}
		image.hidden = 'image' !== story.type;

		if ( 'video' === story.type ) {
			video.hidden = false;
			video.poster = story.poster;
			video.src = story.src;
		} else if ( embedded ) {
			embeds.show( story, embedBox, fromEmbed );
		} else {
			image.alt = story.alt;
			if ( story.srcset ) {
				image.srcset = story.srcset;
			} else {
				image.removeAttribute( 'srcset' );
			}
			image.src = story.src;
			// A picture the browser already holds (shown before, or the same one again) may fire
			// no load event, so check now as well.
			imageReady = image.complete && image.naturalWidth > 0;
			if ( imageReady ) {
				started();
			}
		}
		sync();
	};

	const next = () => show( index + 1 );
	const prev = () => show( index - 1 );

	// A story that cannot load is skipped, unless every story has failed in a row: then stop.
	const failed = () => {
		failures++;
		if ( failures < count ) {
			next();
		} else {
			userPaused = true;
			sync();
		}
	};

	// The story has loaded or started playing: the failures in a row are over, and it counts as seen.
	const started = () => {
		failures = 0;
		analytics?.shown( story, index );
	};

	// A video, or a YouTube video, has played to its end.
	const ended = () => {
		analytics?.completed( story, index );
		if ( reduceMotion.matches ) {
			paint();
		} else {
			next();
		}
	};

	// What the YouTube and Instagram players tell the viewer (product-stories-embeds.js).
	const fromEmbed = {
		wantsSound: () => soundOn,
		loaded: () => {
			started();
			window.cancelAnimationFrame( frame );
			paint();
		},
		// Paused or played with YouTube's own buttons, or not started because the browser would
		// not let it start by itself: the ring follows.
		pausedThere: () => {
			userPaused = true;
			sync();
		},
		playedThere: () => {
			userPaused = false;
			sync();
		},
		ended,
		failed,
	};

	image.addEventListener( 'load', () => {
		if ( 'image' === story.type && viewer.open ) {
			imageReady = true;
			started();
			sync();
		}
	} );
	image.addEventListener( 'error', () => {
		if ( 'image' === story.type && viewer.open ) {
			failed();
		}
	} );

	video.addEventListener( 'loadedmetadata', () => {
		duration = Number.isFinite( video.duration ) ? video.duration : 0;
	} );
	video.addEventListener( 'playing', () => {
		started();
		window.cancelAnimationFrame( frame );
		paint();
	} );
	video.addEventListener( 'ended', ended );
	video.addEventListener( 'error', () => {
		if ( 'video' === story.type && viewer.open && video.getAttribute( 'src' ) ) {
			failed();
		}
	} );

	const open = ( i, from ) => {
		opener = from;
		userPaused = false;
		holding = false;
		failures = 0;
		setSound( false );
		if ( realButton ) {
			buy.textContent = realButton.textContent.trim();
		}
		viewer.showModal();
		root.classList.add( 'egnitech-story-viewer-open' );
		analytics?.opened( stories[ i ], i );
		show( i );
	};

	// As the sticky Buy Now bar does: nothing while an add is on its way, the option choices when
	// none is chosen yet, otherwise the real button.
	const pressBuy = () => {
		if ( realButton.classList.contains( 'loading' ) ) {
			return;
		}
		if ( realButton.disabled || realButton.classList.contains( 'disabled' ) ) {
			( form.querySelector( '.variations' ) || form ).scrollIntoView( { behavior: 'smooth', block: 'center' } );
			return;
		}
		realButton.click();
	};

	viewer.addEventListener( 'close', () => {
		analytics?.closed( story, index );
		window.cancelAnimationFrame( frame );
		clock = false;
		video.pause();
		video.removeAttribute( 'src' );
		video.load();
		embeds?.stop();
		embedBox.hidden = true;
		root.classList.remove( 'egnitech-story-viewer-open' );
		opener?.focus( { preventScroll: true } );
		if ( buyAfterClose ) {
			buyAfterClose = false;
			pressBuy();
		}
	} );

	document.addEventListener( 'click', ( event ) => {
		const circle = event.target.closest( '.egnitech-product-story' );
		if ( circle ) {
			open( Number( circle.dataset.story ), circle );
		}
	} );

	buy.addEventListener( 'click', () => {
		analytics?.buyPressed( story, index );
		buyAfterClose = true;
		viewer.close();
	} );

	closeButton.addEventListener( 'click', () => viewer.close() );

	// From 992px the dialog's own area is the dimmed page around the panel.
	viewer.addEventListener( 'click', ( event ) => {
		if ( event.target === viewer ) {
			viewer.close();
		}
	} );

	timer.addEventListener( 'click', () => {
		if ( 'video' === story.type && video.ended ) {
			userPaused = false;
			video.currentTime = 0;
		} else if ( 'youtube' === story.type && embeds.ended() ) {
			userPaused = false;
			embeds.restart();
		} else {
			userPaused = ! userPaused;
		}
		sync();
	} );

	// YouTube's own mute button may have changed the sound since: go by what its player says.
	sound.addEventListener( 'click', () => {
		setSound( 'youtube' === story.type ? embeds.muted() : ! soundOn );
		if ( soundOn ) {
			analytics?.soundTurnedOn( story, index );
		}
	} );

	// Holding pauses; a sideways swipe moves to the next or previous story. Either way the click
	// that follows does nothing. Both start on the story or the Previous and Next buttons, never
	// on the other buttons (they act on click) or on the dimmed page around the panel (closes).
	let pointer = null;
	let gesture = false;

	viewer.addEventListener( 'pointerdown', ( event ) => {
		if ( event.target === viewer || event.target.closest( 'button:not(.egnitech-story-viewer__nav)' ) ) {
			return;
		}
		gesture = false;
		pointer = {
			x: event.clientX,
			y: event.clientY,
			hold: window.setTimeout( () => {
				holding = true;
				gesture = true;
				sync();
			}, HOLD_MS ),
		};
	} );

	[ prevButton, nextButton ].forEach( ( zone ) => {
		// detail 0 is a key press, which no hold or swipe came before.
		zone.addEventListener( 'click', ( event ) => {
			if ( gesture && event.detail ) {
				gesture = false;
			} else if ( zone === nextButton ) {
				next();
			} else {
				prev();
			}
		} );
	} );

	viewer.addEventListener( 'pointermove', ( event ) => {
		if ( pointer && Math.hypot( event.clientX - pointer.x, event.clientY - pointer.y ) > 10 ) {
			window.clearTimeout( pointer.hold );
		}
	} );

	const release = ( event ) => {
		if ( ! pointer ) {
			return;
		}
		window.clearTimeout( pointer.hold );
		const dx = event.clientX - pointer.x;
		const dy = event.clientY - pointer.y;
		pointer = null;
		if ( holding ) {
			holding = false;
			sync();
		}
		// A cancelled touch is no swipe: on a YouTube or Instagram story the browser cancels one to
		// scroll, and may give it no position.
		if ( 'pointerup' === event.type && Math.abs( dx ) > SWIPE_PX && Math.abs( dx ) > Math.abs( dy ) ) {
			gesture = true;
			if ( dx < 0 ) {
				next();
			} else {
				prev();
			}
		}
	};
	viewer.addEventListener( 'pointerup', release );
	viewer.addEventListener( 'pointercancel', release );

	// Left and Right move. Space pauses, unless it is pressing a focused button. Escape closes
	// (the dialog's own cancel). Heard on the whole page: a click on the story itself leaves the
	// focus on no element, and the keys then go to the page's body.
	document.addEventListener( 'keydown', ( event ) => {
		if ( ! viewer.open ) {
			return;
		}
		if ( 'ArrowRight' === event.key ) {
			event.preventDefault();
			next();
		} else if ( 'ArrowLeft' === event.key ) {
			event.preventDefault();
			prev();
		} else if ( ' ' === event.key && ! event.target.closest( 'button' ) ) {
			event.preventDefault();
			userPaused = ! userPaused;
			sync();
		}
	} );

	document.addEventListener( 'visibilitychange', () => {
		if ( viewer.open ) {
			sync();
		}
	} );

	// A shared link opens its story when the page loads, or when the address changes to one (a
	// link on the page itself). The fragment is removed first, so a reload, or Back from the
	// checkout, does not open it again. A story not on this page opens nothing.
	const openFromLink = () => {
		const match = /^#story-([A-Za-z0-9_-]+)$/.exec( window.location.hash );
		const i = match ? stories.findIndex( ( item ) => item.key === match[ 1 ] ) : -1;
		if ( -1 === i || viewer.open ) {
			return;
		}
		window.history.replaceState( window.history.state, '', window.location.pathname + window.location.search );
		// Closing returns the focus to the copy of the circle that is showing.
		open( i, circles.find( ( circle ) => Number( circle.dataset.story ) === i && null !== circle.offsetParent ) || null );
	};

	readSeen().forEach( markSeen );
	openFromLink();
	window.addEventListener( 'hashchange', openFromLink );
} )();
