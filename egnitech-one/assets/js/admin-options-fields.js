/**
 * EgniTech One — the Theme Options fields that need a script: the logo pickers, the sliders, the
 * suggested promises, the code snippets, the ad platforms and the page cache buttons. The favicon and
 * the palettes have scripts of their own (admin-favicon.js, admin-palettes.js).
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

	/* ----- Sliders: the value beside them ----- */

	document.querySelectorAll( '.egnitech-range input' ).forEach( ( slider ) => {
		const shown = slider.nextElementSibling;
		slider.addEventListener( 'input', () => {
			shown.value = shown.value.replace( /\d+/, slider.value );
		} );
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
