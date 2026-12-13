/**
 * Google Analytics events for the story viewer (product-stories.js), which reports what happens in
 * it through window.egnitechOneStoryAnalytics. Loaded with the viewer, on every product with a story.
 *
 * Events go to the Google tag the page already has: through gtag() when there is one (the GA4 field
 * in Theme Options, or Google's snippet put on the page another way), otherwise as a dataLayer push
 * for Google Tag Manager, otherwise nowhere. Never load Google's tag from here. An event names its
 * story; GA4 records the page with every event by itself, and the page names the product.
 *
 * Never rename an event or a parameter: the owner's GA4 reports, and the custom definitions they
 * register for these parameters, are kept by name. A renamed one starts again from nothing.
 */
window.egnitechOneStoryAnalytics = ( () => {
	const sent = new Set(); // The views and ends sent in this opening, by event and story key.
	let watched = 0; // Seconds the stories have played in this opening.
	let playingSince = 0; // When they last started playing (performance.now()); 0 while stopped.

	const send = ( name, story, index, seconds ) => {
		// Every event carries every parameter, set or not: Tag Manager keeps a parameter's last
		// value until it is pushed again, and would give one event another's seconds.
		const params = {
			story_key: story.key,
			story_label: story.label || undefined,
			story_type: story.type,
			story_position: index + 1,
			story_seconds_watched: seconds,
		};
		if ( 'function' === typeof window.gtag ) {
			window.gtag( 'event', name, params );
		} else if ( Array.isArray( window.dataLayer ) ) {
			window.dataLayer.push( { event: name, ...params } );
		}
	};

	// The loop shows every story again and again: its view and its end count once per opening.
	const once = ( name, story, index ) => {
		const id = `${ name } ${ story.key }`;
		if ( ! sent.has( id ) ) {
			sent.add( id );
			send( name, story, index );
		}
	};

	// Adds the seconds played since the last call, then starts or stops the count.
	const playing = ( run ) => {
		const now = performance.now();
		if ( playingSince ) {
			watched += ( now - playingSince ) / 1000;
		}
		playingSince = run ? now : 0;
	};

	return {
		opened: ( story, index ) => {
			sent.clear();
			watched = 0;
			playingSince = 0;
			send( 'story_viewer_open', story, index );
		},
		// Loaded or started: a picture once its file is in, a video once it plays, an Instagram post
		// once Instagram's script has run. A story skipped because it cannot load never counts.
		shown: ( story, index ) => once( 'story_view', story, index ),
		// Played to its end: a picture's 5 seconds, a video or a YouTube video. Never an Instagram
		// post: no website can tell when one ends.
		completed: ( story, index ) => once( 'story_complete', story, index ),
		soundTurnedOn: ( story, index ) => send( 'story_sound_on', story, index ),
		buyPressed: ( story, index ) => send( 'story_buy_click', story, index ),
		// The viewer says whenever it starts or stops the stories (paused, held, hidden), so only
		// the seconds they play are counted.
		playing,
		closed: ( story, index ) => {
			playing( false );
			send( 'story_viewer_close', story, index, Math.round( watched ) );
		},
	};
} )();
