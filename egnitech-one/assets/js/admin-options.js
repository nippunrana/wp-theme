/**
 * EgniTech One — the Theme Options page: which section shows, going to one setting, settings that
 * depend on another, and what is not saved yet. The fields are in admin-options-fields.js, the search
 * in admin-options-search.js.
 *
 * The address decides what shows: "#section-shop", or "#setting-buy-now" for the section around that
 * setting. CSS does the showing with :target (assets/css/admin-options.css), so change the address
 * with a link or location.hash; history.pushState() does not move :target.
 */
( () => {
	'use strict';

	const { i18n } = window.egnitechAdmin;
	const page = document.querySelector( '.egnitech-options' );
	const form = document.getElementById( 'egnitech-options-form' );
	const status = page.querySelector( '.egnitech-save__status' );
	const discard = page.querySelector( '.egnitech-save__discard' );
	const sections = [ ...page.querySelectorAll( '.egnitech-section' ) ];
	const linkTo = ( section ) => page.querySelector( `.egnitech-nav__link[href="#${ section.id }"]` );
	const titleOf = ( setting ) => setting.querySelector( '.egnitech-setting__title' ).textContent;

	const target = () => document.getElementById( decodeURIComponent( location.hash.slice( 1 ) ) );
	const currentSection = () => target()?.closest( '.egnitech-section' ) || sections[ 0 ];

	/* ----- Settings that depend on another ----- */

	const valueOf = ( name ) => {
		const field = form.elements[ name ];
		return 'checkbox' === field.type && ! field.checked ? '' : field.value;
	};
	const dependents = new Map( [ ...form.querySelectorAll( '[data-needs]' ) ].map( ( setting ) => [ setting, Object.entries( JSON.parse( setting.dataset.needs ) ) ] ) );

	/* The setting that keeps this one hidden now, if any. */
	const hiddenBy = ( setting ) => {
		const need = ( dependents.get( setting ) || [] ).find( ( [ name, values ] ) => ! values.includes( valueOf( name ) ) );
		if ( ! need ) {
			return null;
		}
		const field = form.elements[ need[ 0 ] ];
		return ( field.closest ? field : field[ 0 ] ).closest( '.egnitech-setting' );
	};

	/* ----- Going to a setting ----- */

	let wanted = null;
	const hint = document.createElement( 'p' );
	hint.className = 'egnitech-setting__hint';
	hint.id = 'egnitech-setting-hint';

	const clearMarks = () => {
		wanted = null;
		page.querySelector( '.is-found' )?.classList.remove( 'is-found' );
		hint.parentElement?.closest( '.egnitech-setting' ).removeAttribute( 'aria-describedby' );
		hint.remove();
	};

	const goTo = ( place ) => {
		let row = place;
		clearMarks();
		// A setting that another one hides cannot be shown: go to the one that decides, and say why.
		for ( let owner = hiddenBy( row ); owner; owner = hiddenBy( row ) ) {
			row = owner;
		}
		if ( row !== place ) {
			wanted = place;
			hint.textContent = i18n.needs.replace( '%1$s', titleOf( row ) ).replace( '%2$s', titleOf( place ) );
			row.querySelector( '.egnitech-setting__text' ).append( hint );
			row.setAttribute( 'aria-describedby', hint.id );
		}
		row.focus( { preventScroll: true } );
		row.scrollIntoView( { block: 'center' } );
		row.getBoundingClientRect(); // Lets the highlight start again on the same setting.
		row.classList.add( 'is-found' );
	};

	/* ----- Which section shows ----- */

	let isClick = false;
	let shown = null;

	/* How far each section was scrolled, for Back and Forward. The browser tries to go back there
	   itself, but before the section shows. */
	const scrolled = new Map();
	window.addEventListener( 'popstate', () => scrolled.set( shown, window.scrollY ) );

	const show = () => {
		const place = target();
		const section = currentSection();
		shown = section;
		sections.forEach( ( other ) => {
			linkTo( other ).setAttribute( 'aria-current', String( other === section ) );
		} );
		clearMarks();
		if ( place && place !== section ) {
			goTo( place );
		} else if ( isClick ) {
			window.scrollTo( 0, 0 );
			section.focus( { preventScroll: true } );
		} else if ( scrolled.has( section ) ) {
			window.scrollTo( 0, scrolled.get( section ) );
		}
		isClick = false;
	};
	window.addEventListener( 'hashchange', show );

	page.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( 'a[href^="#"]' );
		isClick = !! link;
		// The address stays the same, so the browser says nothing.
		if ( link && link.hash === location.hash ) {
			show();
		}
	} );

	/* WordPress's own skip links change the address too, which would show the overview instead. */
	document.querySelectorAll( '.screen-reader-shortcut[href^="#"]' ).forEach( ( link ) => {
		link.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			const place = document.querySelector( link.hash );
			place.tabIndex = -1;
			place.focus();
		} );
	} );

	/* ----- What is not saved yet ----- */

	const stateOf = ( section ) => JSON.stringify( [ ...section.querySelectorAll( '[name]' ) ].map( ( field ) => [ field.name, field.matches( '[type="checkbox"], [type="radio"]' ) ? field.checked : field.value ] ) );
	const saved = new Map( sections.map( ( section ) => [ section, stateOf( section ) ] ) );
	let isDirty = false;
	let isLeaving = false;
	let isChecking = false;

	const check = () => {
		isChecking = false;
		isDirty = false;
		sections.forEach( ( section ) => {
			const changed = stateOf( section ) !== saved.get( section );
			linkTo( section ).querySelector( '.egnitech-nav__unsaved' ).hidden = ! changed;
			isDirty ||= changed;
		} );
		page.classList.toggle( 'has-changes', isDirty );
		discard.hidden = ! isDirty;
		if ( isDirty ) {
			page.classList.remove( 'is-saved' );
		}
		const text = isDirty ? i18n.unsaved : page.classList.contains( 'is-saved' ) ? i18n.saved : '';
		if ( status.textContent !== text ) {
			status.textContent = text;
		}
	};
	const queueCheck = () => {
		if ( ! isChecking ) {
			isChecking = true;
			requestAnimationFrame( check );
		}
	};

	form.addEventListener( 'input', queueCheck );
	form.addEventListener( 'change', () => {
		dependents.forEach( ( needs, setting ) => {
			setting.hidden = !! hiddenBy( setting );
		} );
		// The setting someone came for has just appeared.
		if ( wanted && ! hiddenBy( wanted ) ) {
			goTo( wanted );
		}
		queueCheck();
	} );
	// Pictures and rows are changed by scripts: a hidden field's new value, or rows added and removed.
	new MutationObserver( queueCheck ).observe( form, { subtree: true, childList: true, attributes: true, attributeFilter: [ 'value' ] } );

	window.addEventListener( 'beforeunload', ( event ) => {
		if ( isDirty && ! isLeaving ) {
			event.preventDefault();
		}
	} );

	discard.addEventListener( 'click', () => {
		if ( window.confirm( i18n.discard ) ) {
			isLeaving = true;
			location.reload();
		}
	} );

	/* ----- Saving ----- */

	const SCROLL = 'egnitechOptionsScroll';

	page.querySelector( '.egnitech-save__button' ).addEventListener( 'click', ( event ) => {
		// The browser cannot point at a wrong value in a section that is not showing: open it first.
		const field = form.querySelector( 'input:invalid, textarea:invalid' );
		if ( field && ! field.checkVisibility() ) {
			event.preventDefault();
			const setting = field.closest( '.egnitech-setting' );
			setting.hidden = false;
			location.hash = setting.closest( '.egnitech-section' ).id;
			requestAnimationFrame( () => field.reportValidity() );
		}
	} );

	form.addEventListener( 'submit', () => {
		isLeaving = true;
		status.textContent = i18n.saving;
		// The browser carries this part of the address through the save, back to the same section.
		// The form has a field called "action", so form.action is that field.
		form.setAttribute( 'action', `options.php#${ currentSection().id }` );
		sessionStorage.setItem( SCROLL, String( window.scrollY ) );
	} );

	/* ----- Start ----- */

	show();
	if ( page.classList.contains( 'is-saved' ) ) {
		const place = Number( sessionStorage.getItem( SCROLL ) );
		window.scrollTo( 0, place );
		// Just before it is done loading, the browser itself goes to the top of the section.
		window.addEventListener( 'load', () => {
			if ( 0 === window.scrollY ) {
				window.scrollTo( 0, place );
			}
		} );
		status.textContent = '';
	}
	sessionStorage.removeItem( SCROLL );
	queueCheck();
} )();
