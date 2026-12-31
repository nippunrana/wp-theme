/**
 * EgniTech One — the Theme Options fields that need a script: the logo pickers, the font samples, the
 * sliders, the addresses that get contact messages, the suggested promises, the code snippets, the ad
 * platforms and the page cache buttons. The favicon and the palettes have scripts of their own
 * (admin-favicon.js, admin-palettes.js).
 */
( () => {
	'use strict';

	const { ajaxUrl, i18n } = window.egnitechAdmin;
	const byId = ( id ) => document.getElementById( id );

	/* ----- Logos ----- */

	/* The main and footer logos are saved as a Media Library ID, the dark one as an address. */
	const logoPicker = ( { select, remove, field, preview, title, saves } ) => {
		const input = byId( field );
		const image = byId( preview );
		let frame;

		const show = ( value, url ) => {
			input.value = value;
			image.src = url;
			image.parentElement.style.display = url ? '' : 'none';
			byId( remove ).style.display = url ? '' : 'none';
			// admin-palettes.js reads the new logo's colours.
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		};

		byId( select ).addEventListener( 'click', () => {
			if ( ! frame ) {
				frame = window.wp.media( { title, button: { text: i18n.useLogo }, library: { type: 'image' }, multiple: false } );
				frame.on( 'select', () => {
					const logo = frame.state().get( 'selection' ).first().toJSON();
					show( logo[ saves ], logo.url );
				} );
			}
			frame.open();
		} );
		byId( remove ).addEventListener( 'click', () => show( 'id' === saves ? '0' : '', '' ) );
	};

	logoPicker( { select: 'egnitech_select_light_logo', remove: 'egnitech_remove_light_logo', field: 'egnitech_one_light_logo_id', preview: 'egnitech-light-logo-preview', title: i18n.selectLogo, saves: 'id' } );
	logoPicker( { select: 'egnitech_select_logo', remove: 'egnitech_remove_logo', field: 'egnitech_one_dark_logo_url', preview: 'egnitech-dark-logo-preview', title: i18n.selectDarkLogo, saves: 'url' } );
	logoPicker( { select: 'egnitech_select_footer_logo', remove: 'egnitech_remove_footer_logo', field: 'egnitech-store-logo', preview: 'egnitech-footer-logo-preview', title: i18n.footerLogo, saves: 'id' } );

	/* ----- Fonts: a sample under each picker ----- */

	const typeOf = ( use ) => byId( `egnitech-type-${ use }` ).selectedOptions[ 0 ];
	const wordGaps = { normal: '0em', wide: '0.06em', wider: '0.12em' };
	const showType = () => {
		const text = document.querySelector( '.egnitech-font__sample--body' ).style;
		const heading = document.querySelector( '.egnitech-font__sample--heading' ).style;
		text.fontFamily = typeOf( 'body' ).dataset.family || '';
		heading.fontFamily = typeOf( 'heading' ).dataset.family || text.fontFamily;
		// "other" is no CSS value, so the browser leaves it out.
		text.letterSpacing = typeOf( 'letter_spacing' ).value;
		text.lineHeight = typeOf( 'line_height' ).value;
		text.wordSpacing = wordGaps[ byId( 'egnitech_one_word_gap' ).value ] || typeOf( 'body' ).dataset.gap || '0em';
	};
	document.querySelector( '.egnitech-fonts' ).closest( '.egnitech-card' ).addEventListener( 'change', showType );
	showType();

	/* ----- Sliders: the value beside them ----- */

	document.querySelectorAll( '.egnitech-range input' ).forEach( ( slider ) => {
		const shown = slider.nextElementSibling;
		slider.addEventListener( 'input', () => {
			shown.value = shown.value.replace( /\d+/, slider.value );
		} );
	} );

	/* ----- Who gets the contact messages by email: a field, and a list under it ----- */

	const emails = document.querySelector( '.egnitech-emails' );
	const emailField = byId( 'egnitech-emails-new' );
	const emailNote = byId( 'egnitech-emails-note' );
	const emailList = emails.querySelector( 'ul' );
	const isListFull = () => emailList.children.length > Number( emails.dataset.limit ); // The administrator's line does not count.

	/* The line under the field says what is wrong. While the list is full, it takes the field's place. */
	const noteEmail = ( text = '', isWrong = false ) => {
		emailField.parentElement.hidden = isListFull();
		emailField.setAttribute( 'aria-invalid', String( isWrong ) );
		emailNote.textContent = isListFull() ? emails.dataset.full : text;
	};

	/* Moves the addresses in a text to the top of the list. What is not an address goes back into the field. */
	const addEmails = ( text ) => {
		const wrong = [];
		const next = emailList.children[ 1 ] || null;
		let note = '';
		text.toLowerCase().split( /[\s,;]+/ ).filter( Boolean ).forEach( ( address ) => {
			const isKnown = [ ...emailList.querySelectorAll( '.egnitech-email__address' ) ].some( ( known ) => known.textContent.toLowerCase() === address );
			emailField.value = address; // The browser knows what an email address looks like.
			if ( ! emailField.validity.valid ) {
				wrong.push( address );
				note = i18n.wrongEmail.replace( '%s', () => address );
			} else if ( isKnown ) {
				note ||= i18n.knownEmail.replace( '%s', () => address );
			} else if ( ! isListFull() ) {
				const row = emails.querySelector( 'template' ).content.firstElementChild.cloneNode( true );
				row.querySelector( '.egnitech-email__letter' ).textContent = address[ 0 ];
				row.querySelector( '.egnitech-email__address' ).textContent = address;
				row.querySelector( 'button' ).setAttribute( 'aria-label', i18n.removeEmail.replace( '%s', () => address ) );
				row.querySelector( 'input' ).value = address;
				emailList.insertBefore( row, next );
			}
		} );
		// Empty when it is about to be hidden: with a wrong address in a hidden field the page cannot be saved.
		emailField.value = isListFull() ? '' : wrong.join( ' ' );
		noteEmail( note, wrong.length > 0 );
	};

	/* Adds them, and keeps the cursor where the next one is typed. */
	const addAndStay = ( text ) => {
		addEmails( text );
		( isListFull() ? emails.closest( '.egnitech-setting' ) : emailField ).focus();
	};

	emailField.addEventListener( 'keydown', ( event ) => {
		if ( 'Enter' === event.key ) {
			event.preventDefault(); // It would save the whole page.
			addAndStay( emailField.value );
		}
	} );
	emailField.addEventListener( 'input', ( event ) => {
		if ( /^[\s,;]$/.test( event.data ) ) {
			addAndStay( emailField.value );
		} else {
			noteEmail();
		}
	} );
	/* Also finds the addresses in "Ravi <ravi@example.com>", and in a column of a spreadsheet. */
	emailField.addEventListener( 'paste', ( event ) => {
		const found = event.clipboardData.getData( 'text' ).match( /[^\s,;:<>()"]+@[^\s,;:<>()"]+/g );
		if ( found && ! emailField.value ) {
			event.preventDefault();
			addAndStay( found.join( ' ' ) );
		}
	} );
	/* Typed and left without adding, for example on the way to the Save button. */
	emailField.addEventListener( 'change', () => emailField.value && addEmails( emailField.value ) );
	emailField.nextElementSibling.addEventListener( 'click', () => addAndStay( emailField.value ) );

	emailList.addEventListener( 'click', ( event ) => {
		const buttons = [ ...emailList.querySelectorAll( 'button' ) ];
		const at = buttons.indexOf( event.target.closest( 'button' ) );
		if ( at >= 0 ) {
			buttons[ at ].closest( 'li' ).remove();
			noteEmail();
			// Not the field: on a phone that would open the keyboard.
			( buttons[ at + 1 ] || buttons[ at - 1 ] || emailField.nextElementSibling ).focus();
		}
	} );

	/* ----- Promises ----- */

	document.querySelector( '.egnitech-fill-suggestions' ).addEventListener( 'click', ( event ) => {
		event.target.previousElementSibling.querySelectorAll( 'input' ).forEach( ( field ) => {
			field.value = field.value || field.placeholder;
		} );
		event.target.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	} );

	/* ----- Code snippets: a list on screen, saved as JSON in one hidden field ----- */

	const snippets = document.querySelector( '.egnitech-snippets' );
	const list = snippets.querySelector( '.egnitech-snippets__list' );
	let added = 0;

	const chosen = ( snippet, field ) => snippet.querySelector( `[data-field="${ field }"] input:checked` );

	const writeSnippets = () => {
		const rows = [ ...list.children ];
		snippets.classList.toggle( 'is-empty', 0 === rows.length );
		byId( 'egnitech_one_custom_scripts' ).value = JSON.stringify( rows.map( ( row ) => {
			const isActive = row.querySelector( '.egnitech-snippet__active' ).checked;
			row.classList.toggle( 'is-off', ! isActive );
			return {
				name: row.querySelector( '.egnitech-snippet__name-field' ).value.trim(),
				location: chosen( row, 'location' )?.value || 'header',
				load_type: chosen( row, 'load_type' )?.value || 'normal',
				code: row.querySelector( '.egnitech-snippet__code' ).value,
				is_active: isActive,
			};
		} ) );
	};

	/* Keep a closed snippet's name and labels true to what is inside it. */
	list.addEventListener( 'input', ( event ) => {
		const row = event.target.closest( '.egnitech-snippet' );
		row.querySelector( '.egnitech-snippet__name' ).textContent = row.querySelector( '.egnitech-snippet__name-field' ).value.trim() || i18n.newSnippet;
		row.querySelectorAll( '[data-shows]' ).forEach( ( tag ) => {
			const choice = chosen( row, tag.dataset.shows );
			tag.textContent = choice ? choice.closest( '.egnitech-choice' ).dataset.short : tag.textContent;
		} );
		writeSnippets();
	} );

	list.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '.egnitech-snippet__delete' );
		if ( button && window.confirm( i18n.deleteSnippet ) ) {
			button.closest( '.egnitech-snippet' ).remove();
			writeSnippets();
			snippets.querySelector( '.egnitech-snippets__add' ).focus();
		}
	} );

	snippets.querySelector( '.egnitech-snippets__add' ).addEventListener( 'click', () => {
		// Each snippet's radio buttons need a name of their own.
		added += 1;
		const html = snippets.querySelector( '.egnitech-snippets__template' ).innerHTML.replaceAll( '__INDEX__', `new${ added }` );
		list.insertAdjacentHTML( 'beforeend', html );
		writeSnippets();
		list.lastElementChild.querySelector( '.egnitech-snippet__name-field' ).focus();
	} );

	writeSnippets();

	/* ----- Ad platforms: rows with names of their own (WooCommerce only) ----- */

	const platforms = document.querySelector( '.egnitech-platforms' );

	platforms?.addEventListener( 'click', ( event ) => {
		event.target.closest( '.egnitech-platform__delete' )?.closest( '.egnitech-platform' ).remove();
		if ( event.target.closest( '.egnitech-platforms__add' ) ) {
			added += 1;
			const rows = platforms.querySelector( '.egnitech-platforms__list' );
			rows.insertAdjacentHTML( 'beforeend', platforms.querySelector( 'template' ).innerHTML.replaceAll( '__INDEX__', `new${ added }` ) );
			rows.lastElementChild.querySelector( 'input' ).focus();
		}
	} );

	/* ----- Page cache (nginx only) ----- */

	const cacheButton = ( id, action ) => {
		const button = byId( id );
		const status = button?.parentElement.querySelector( '.egnitech-line__status' );
		const say = ( text, isBad = false ) => {
			status.textContent = text;
			status.classList.toggle( 'is-bad', isBad );
		};

		button?.addEventListener( 'click', async () => {
			button.disabled = true;
			say( i18n.working );
			try {
				const body = new URLSearchParams( { action, security: button.dataset.nonce } );
				const { success, data } = await ( await fetch( ajaxUrl, { method: 'POST', body } ) ).json();
				say( data.message || '', ! success );
				if ( success ) {
					// The size also stands in the admin bar's cache menu.
					document.querySelectorAll( '#egnitech-fastcgi-cache-size-val, #wp-admin-bar-egnitech-fastcgi-cache-size-display .egnitech-ab-size' ).forEach( ( size ) => {
						size.textContent = data.formatted || '0 B';
					} );
				}
			} catch {
				say( i18n.failed, true );
			}
			button.disabled = false;
		} );
	};

	cacheButton( 'egnitech-clear-fastcgi-cache-btn', 'egnitech_one_clear_fastcgi_cache' );
	cacheButton( 'egnitech-recalculate-fastcgi-cache-size-btn', 'egnitech_one_recalculate_cache_size' );
} )();
