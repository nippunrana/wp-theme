/**
 * EgniTech One — visitor journeys: tells the site which page was opened, and from where.
 *
 * It runs in the browser because nginx answers most page views without PHP. It decides nothing: what
 * counts as a new visit, and which ad platform it came from, is worked out in inc/journeys/.
 */
( () => {
	'use strict';

	const { url, page } = window.egnitechJourney;

	const readVisitor = () => document.cookie.match( /(?:^|; )egnitech_visitor=([0-9a-f]{32})(?:;|$)/ )?.[ 1 ];

	/* The id is made here so that a second page, opened before the first one's answer is back, still
	   belongs to the same visitor. The answer then sets the same cookie again, for longer. */
	const nameVisitor = () => {
		const id = Array.from( crypto.getRandomValues( new Uint8Array( 16 ) ), ( byte ) => byte.toString( 16 ).padStart( 2, '0' ) ).join( '' );
		const secure = 'https:' === location.protocol ? '; secure' : '';
		document.cookie = `egnitech_visitor=${ id }; path=/; max-age=604800; samesite=lax${ secure }`;
		return readVisitor(); // Nothing, when the browser refuses cookies.
	};

	/* Ad parameters that the theme itself put into this address are no click (inc/google-analytics.php).
	   Some apps' browsers have no such storage. */
	const isWrittenByTheme = () => {
		try {
			return sessionStorage.getItem( 'egnitechOneAdAddresses' ).split( '\n' ).includes( location.pathname + location.search );
		} catch {
			return false;
		}
	};

	/* A reload, Back or Forward, or a tab that the phone had put away and loads again. The page then still
	   names the ad or site of the first time, though nobody clicked anything. */
	const isOpenedAgain = [ 'reload', 'back_forward' ].includes( performance.getEntriesByType( 'navigation' )[ 0 ]?.type );

	const send = ( again ) => {
		const visitor = readVisitor() ?? nameVisitor();
		if ( ! visitor ) {
			return;
		}
		const address = isWrittenByTheme() ? location.origin + location.pathname : location.href;
		fetch( url, {
			method: 'POST',
			keepalive: true, // Still arrives when the visitor leaves at once.
			headers: { 'Content-Type': 'application/json' },
			// The id is in here too, because Chrome may send this before it has stored a new cookie.
			body: JSON.stringify( { visitor, address, referrer: document.referrer, page, again } ),
		} ).catch( () => {} );
	};

	// A page the browser loads ahead of a click is not a visit until it is shown.
	if ( document.prerendering ) {
		document.addEventListener( 'prerenderingchange', () => send( isOpenedAgain ), { once: true } );
	} else {
		send( isOpenedAgain );
	}

	// Back and Forward often show the page again without loading it.
	window.addEventListener( 'pageshow', ( event ) => {
		if ( event.persisted ) {
			send( true );
		}
	} );
} )();
