/**
 * EgniTech One — wp-admin > Order emails: previews that follow what is typed, the switches of the
 * journey, test emails and the logo picker. Saving works without it.
 */
( () => {
	'use strict';

	const { i18n } = window.egnitechEmails;
	const page = document.querySelector( '.egnitech-report' );

	/* Send a form in the background. "action" is also the name of a field, so form.action would be that field. */
	const send = async ( form, fields, signal ) => {
		const body = new FormData( form );
		Object.entries( fields ).forEach( ( [ name, value ] ) => body.set( name, value ) );
		const answer = await fetch( form.getAttribute( 'action' ), { method: 'POST', body, signal, headers: { Accept: 'application/json' } } );
		if ( ! answer.ok ) {
			throw new Error( answer.statusText );
		}
		return answer.json();
	};

	/* Put an email into a frame without loading the frame anew: it neither blinks nor jumps to the top. */
	const show = ( frame, html ) => {
		const { contentDocument, contentWindow } = frame;
		const top = contentWindow.scrollY;
		const email = new DOMParser().parseFromString( html, 'text/html' ).documentElement;
		contentDocument.replaceChild( contentDocument.adoptNode( email ), contentDocument.documentElement );
		contentWindow.scrollTo( 0, top );
	};

	/* Run something once typing has paused. */
	const afterPause = ( work ) => {
		let timer;
		return () => {
			clearTimeout( timer );
			timer = setTimeout( work, 300 );
		};
	};

	/* ----- Buttons that ask first. Before all other listeners: the editor's needs to know the answer. ----- */

	page.addEventListener( 'submit', ( event ) => {
		const question = event.submitter?.dataset.confirm;
		if ( question && ! window.confirm( question ) ) {
			event.preventDefault();
		}
	}, true );

	/* ----- Switches of the journey ----- */

	const toast = document.createElement( 'p' );
	toast.className = 'egnitech-toast';
	toast.setAttribute( 'role', 'status' );
	page.append( toast );

	let toastTimer;
	const say = ( words ) => {
		clearTimeout( toastTimer );
		toast.textContent = words;
		toastTimer = setTimeout( () => {
			toast.textContent = '';
		}, 4000 );
	};

	/* One after the other: each request reads the journey, changes it and saves all of it. */
	let last = Promise.resolve();
	page.addEventListener( 'change', ( { target } ) => {
		const form = target.closest( '.egnitech-mail__switch' );
		if ( ! form ) {
			return;
		}
		const isOn = target.checked;
		form.closest( '.egnitech-mail' ).classList.toggle( 'is-off', ! isOn );
		last = last.then( async () => {
			try {
				await send( form, { on: isOn ? '1' : '' } );
				say( i18n.saved );
			} catch {
				target.checked = ! isOn;
				form.closest( '.egnitech-mail' ).classList.toggle( 'is-off', isOn );
				say( i18n.failed );
			}
		} );
	} );

	/* ----- The page of one email ----- */

	const editor = page.querySelector( '.egnitech-editor' );
	if ( editor ) {
		const frame = editor.querySelector( '.egnitech-editor__frame' );
		const status = editor.querySelector( '.egnitech-editor__test [role="status"]' );
		let field = editor.querySelector( '#email-text' );
		let hasChanges = false;
		let request;

		const refresh = async () => {
			request?.abort();
			request = new AbortController();
			const { signal } = request;
			frame.classList.add( 'is-old' );
			try {
				const email = await send( editor, { do: 'preview' }, signal );
				show( frame, email.html );
				editor.querySelector( '.egnitech-inbox__subject' ).textContent = email.subject;
				editor.querySelector( '.egnitech-inbox__preview' ).textContent = email.preview;
				frame.classList.remove( 'is-old' );
			} catch {
				if ( ! signal.aborted ) {
					say( i18n.failed );
				}
			}
		};
		const refreshSoon = afterPause( refresh );

		editor.addEventListener( 'input', ( { target } ) => {
			if ( target.name.startsWith( 'fields[' ) ) {
				hasChanges = true;
				refreshSoon();
			}
		} );

		editor.addEventListener( 'focusin', ( { target } ) => {
			if ( target.matches( '[data-words]' ) ) {
				field = target;
			}
		} );
		editor.addEventListener( 'click', ( { target } ) => {
			const words = target.closest( '[data-insert]' )?.dataset.insert;
			if ( words ) {
				field.setRangeText( words, field.selectionStart, field.selectionEnd, 'end' );
				field.focus();
				field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			}
		} );

		editor.addEventListener( 'submit', async ( event ) => {
			const button = event.submitter;
			if ( 'test' !== button?.value ) {
				hasChanges = event.defaultPrevented && hasChanges;
				return;
			}
			event.preventDefault();
			button.disabled = true;
			status.textContent = i18n.sending;
			try {
				const { done, words } = await send( editor, { do: 'test' } );
				status.textContent = words;
				status.classList.toggle( 'egnitech-note--good', 'tested' === done );
				status.classList.toggle( 'egnitech-note--bad', 'tested' !== done );
			} catch {
				status.textContent = i18n.failed;
			}
			button.disabled = false;
		} );

		/* Enter in the address for the test would press the form's first button, which saves. */
		editor.querySelector( '#email-test' ).addEventListener( 'keydown', ( event ) => {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				editor.querySelector( '[value="test"]' ).click();
			}
		} );

		window.addEventListener( 'beforeunload', ( event ) => {
			if ( hasChanges ) {
				event.preventDefault();
			}
		} );
	}

	/* ----- The Design tab ----- */

	const look = page.querySelector( '.egnitech-look__form' );
	if ( look ) {
		const frames = [ ...page.querySelectorAll( '.egnitech-small iframe' ) ];
		const seen = new Set();
		const drawn = new Map( frames.map( ( frame ) => [ frame, 0 ] ) );
		let version = 0;
		let isDrawing = false;

		/* Draw the emails in view with the settings as they are now, three at a time to go easy on the server. */
		const draw = async () => {
			if ( isDrawing ) {
				return;
			}
			isDrawing = true;
			const next = () => [ ...seen ].find( ( frame ) => drawn.get( frame ) !== version );
			const work = async () => {
				for ( let frame = next(); frame; frame = next() ) {
					const mine = version;
					drawn.set( frame, mine );
					try {
						const { html } = await send( look, { do: 'preview', email: frame.dataset.email } );
						if ( mine === version ) {
							show( frame, html );
						}
					} catch {
						say( i18n.failed );
						return;
					}
				}
			};
			await Promise.all( [ work(), work(), work() ] );
			isDrawing = false;
		};
		const drawSoon = afterPause( () => {
			version++;
			draw();
		} );

		/* A frame counts as seen once it is near the window and has loaded: loading would undo the drawing. */
		const observer = new IntersectionObserver( ( entries ) => {
			entries.forEach( ( { target, isIntersecting } ) => {
				if ( isIntersecting && 'yes' === target.dataset.loaded ) {
					seen.add( target );
				} else {
					seen.delete( target );
				}
			} );
			draw();
		}, { rootMargin: '200px' } );
		frames.forEach( ( frame ) => {
			frame.addEventListener( 'load', () => {
				frame.dataset.loaded = 'yes';
				observer.unobserve( frame );
				observer.observe( frame );
			} );
		} );

		look.addEventListener( 'input', drawSoon );

		look.querySelector( '[data-site-color]' ).addEventListener( 'click', ( { target } ) => {
			look.querySelector( '#look-color-value' ).value = target.dataset.siteColor;
			drawSoon();
		} );

		/* ----- Logo ----- */

		const logo = look.querySelector( '#look-logo-id' );
		const picture = look.querySelector( '#look-logo-preview' );
		const remove = look.querySelector( '#look-logo-remove' );
		const useLogo = ( id, url ) => {
			logo.value = id;
			picture.src = url;
			picture.parentElement.style.display = url ? '' : 'none';
			remove.style.display = url ? '' : 'none';
			drawSoon();
		};
		let library;
		look.querySelector( '#look-logo-select' ).addEventListener( 'click', () => {
			if ( ! library ) {
				library = window.wp.media( { title: i18n.chooseLogo, button: { text: i18n.useLogo }, library: { type: [ 'image/png', 'image/jpeg', 'image/webp' ] }, multiple: false } );
				library.on( 'select', () => {
					const { id, url, sizes } = library.state().get( 'selection' ).first().toJSON();
					useLogo( id, sizes?.medium?.url || url );
				} );
			}
			library.open();
		} );
		remove.addEventListener( 'click', () => useLogo( '', '' ) );
	}
} )();
