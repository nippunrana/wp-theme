/**
 * Product Stories rows (inc/woocommerce-product-stories-admin.php), in the product's Product
 * Stories box and the site-wide list in Theme Options: add stories from the Media Library or from a
 * pasted YouTube or Instagram address, remove and reorder them, choose a cover, warn about files
 * that will play badly, and copy a saved story's shared link.
 *
 * A pasted address is read here, and only the story it names is kept: the source, its id and, for
 * Instagram, post or reel. The ids must fit the patterns the server checks them against
 * (egnitech_one_product_story_id_patterns()).
 *
 * The rows are ordinary fields of the product form, named {field}[n][…]. The form posts them in
 * on-screen order, which is the order the product page shows. A new row is a clone of the editor's
 * <template> with "__INDEX__" replaced by a number no other row uses.
 *
 * A video added without a cover gets one made here, in the owner's browser: a frame about a second
 * in, drawn to a canvas and uploaded to the Media Library as a JPEG. Only when a video is added,
 * never when the page loads; the server needs no video tools.
 */
( () => {
	const editors = document.querySelectorAll( '.egnitech-product-stories-editor' );
	if ( ! editors.length ) {
		return;
	}

	const COVER_EDGE = 1280; // Longest side of a made cover in pixels: sharp on a phone, small to upload.
	const COVER_WAIT = 20000; // Give up making a cover after this many milliseconds.

	// Fills a translated string's %1$d and %2$d.
	const fill = ( format, ...values ) => values.reduce( ( text, value, i ) => text.replace( `%${ i + 1 }$d`, value ), format );

	const announce = ( message ) => window.wp?.a11y?.speak( message );

	// The Media Library gives a video's length as text: "0:06", "1:05" or "1:02:03".
	const toSeconds = ( length ) => String( length || '' ).split( ':' ).reduce( ( total, part ) => total * 60 + ( Number( part ) || 0 ), 0 );

	// A frame about a second in (or halfway through a shorter video) as a JPEG, with the size the
	// browser shows the video at. That size, not the file's, tells a sideways video: phones often
	// store an upright video sideways with a note to turn it, which only playback applies.
	const makeCover = ( url ) => new Promise( ( resolve, reject ) => {
		const video = document.createElement( 'video' );
		let timer = 0;
		// Stops the download too, which would otherwise carry on after giving up.
		const done = () => {
			window.clearTimeout( timer );
			video.removeAttribute( 'src' );
			video.load();
		};
		timer = window.setTimeout( () => {
			done();
			reject( new Error( 'timeout' ) );
		}, COVER_WAIT );

		// Lets a file served from another address (a media CDN) be drawn, if that server allows it.
		video.crossOrigin = 'anonymous';
		video.muted = true;
		video.playsInline = true;
		video.preload = 'auto';
		video.addEventListener( 'loadedmetadata', () => {
			video.currentTime = Number.isFinite( video.duration ) ? Math.min( 1, video.duration / 2 ) : 0;
		}, { once: true } );
		video.addEventListener( 'seeked', () => {
			const width = video.videoWidth;
			const height = video.videoHeight;
			const scale = Math.min( 1, COVER_EDGE / Math.max( width, height, 1 ) );
			const canvas = document.createElement( 'canvas' );
			canvas.width = Math.round( width * scale );
			canvas.height = Math.round( height * scale );
			try {
				canvas.getContext( '2d' ).drawImage( video, 0, 0, canvas.width, canvas.height );
				canvas.toBlob( ( blob ) => ( blob ? resolve( { blob, width, height } ) : reject( new Error( 'empty' ) ) ), 'image/jpeg', 0.82 );
			} catch ( error ) {
				reject( error ); // Another server's file without permission to draw it.
			}
			done();
		}, { once: true } );
		video.addEventListener( 'error', () => {
			done();
			reject( new Error( 'load' ) );
		}, { once: true } );
		video.src = url;
	} );

	// Into the Media Library, attached to the product when there is one.
	const uploadCover = ( blob, name, post ) => {
		const body = new FormData();
		body.append( 'file', blob, name );
		if ( post ) {
			body.append( 'post', String( post ) );
		}
		return window.wp.apiFetch( { path: '/wp/v2/media', method: 'POST', body } );
	};

	// One Media Library window for stories and one for covers, shared by every row. The choice
	// goes to whichever button opened the window last.
	const frames = {};
	let onPick = null;
	const pick = ( kind, options, callback ) => {
		if ( ! window.wp?.media ) {
			return;
		}
		onPick = callback;
		if ( ! frames[ kind ] ) {
			const frame = window.wp.media( { ...options, multiple: false } );
			frame.on( 'select', () => onPick( frame.state().get( 'selection' ).first().toJSON() ) );
			frames[ kind ] = frame;
		}
		frames[ kind ].open();
	};

	editors.forEach( ( editor ) => {
		const list = editor.querySelector( '.egnitech-product-stories-editor__list' );
		const addButton = editor.querySelector( '.egnitech-product-stories-editor__add' );
		const counter = editor.querySelector( '.egnitech-product-stories-editor__count' );
		const template = editor.querySelector( '.egnitech-product-stories-editor__template' );
		const limit = Number( editor.dataset.limit );
		const post = Number( editor.dataset.post );
		const warnBytes = Number( editor.dataset.warnBytes );
		const warnSeconds = Number( editor.dataset.warnSeconds );
		const i18n = JSON.parse( editor.dataset.i18n );
		const patterns = JSON.parse( editor.dataset.idPatterns );
		const linkInput = editor.querySelector( '.egnitech-product-stories-editor__url' );
		const linkButton = editor.querySelector( '.egnitech-product-stories-editor__add-link' );
		const linkError = editor.querySelector( '.egnitech-product-stories-editor__link-error' );
		let nextIndex = Number( editor.dataset.nextIndex );

		const rows = () => [ ...list.children ];
		const coverInput = ( row ) => row.querySelector( 'input[name$="[cover]"]' );
		const status = ( row, message ) => {
			row.querySelector( '.egnitech-product-story-item__status' ).textContent = message;
		};

		// Counter, Add button, empty state, and the move buttons at either end.
		const refresh = () => {
			const all = rows();
			counter.textContent = fill( i18n.count, all.length, limit );
			addButton.disabled = all.length >= limit;
			linkInput.disabled = all.length >= limit;
			linkButton.disabled = all.length >= limit;
			editor.classList.toggle( 'is-empty', 0 === all.length );
			all.forEach( ( row, i ) => {
				row.querySelector( '[data-action="up"]' ).disabled = 0 === i;
				row.querySelector( '[data-action="down"]' ).disabled = i === all.length - 1;
			} );
		};

		// Keeps focus on a moved row: on the same button, or its partner once the row reaches an end.
		const afterMove = ( row, button ) => {
			refresh();
			const partner = row.querySelector( 'up' === button.dataset.action ? '[data-action="down"]' : '[data-action="up"]' );
			( button.disabled ? partner : button ).focus();
			announce( fill( i18n.moved, rows().indexOf( row ) + 1, rows().length ) );
		};

		// The warnings under a row, from what is known about its file. Whether it is sideways is
		// known only for a story added on this visit (see makeCover).
		const warn = ( row ) => {
			const { type, bytes, seconds, mime, sideways } = row.dataset;
			const messages = [];
			if ( 'video' === type && Number( bytes ) > warnBytes ) {
				messages.push( i18n.big );
			}
			if ( 'video' === type && Number( seconds ) > warnSeconds ) {
				messages.push( i18n.long );
			}
			if ( sideways ) {
				messages.push( i18n.sideways );
			}
			if ( 'video/quicktime' === mime ) {
				messages.push( i18n.mov );
			}
			if ( ( 'youtube' === type || 'instagram' === type ) && '0' === coverInput( row ).value ) {
				messages.push( i18n.noCover );
			}
			const box = row.querySelector( '.egnitech-product-story-item__warnings' );
			box.replaceChildren( ...messages.map( ( message ) => Object.assign( document.createElement( 'li' ), { textContent: message } ) ) );
			box.hidden = ! messages.length;
		};

		// Stores a cover (or none, with id 0) and shows it; with none, a picture shows itself.
		const setCover = ( row, id, url ) => {
			const shown = url || row.dataset.ownCover;
			const img = row.querySelector( '.egnitech-product-story-item__cover img' );
			coverInput( row ).value = String( id );
			if ( shown ) {
				img.src = shown;
			} else {
				img.removeAttribute( 'src' );
			}
			img.hidden = ! shown;
			row.querySelector( '.egnitech-product-story-item__cover .dashicons' ).hidden = !! shown;
			row.querySelector( '[data-action="remove-cover"]' ).hidden = ! id;
		};

		const coverFromVideo = ( row, media ) => {
			status( row, i18n.making );
			makeCover( media.url )
				.then( ( { blob, width, height } ) => {
					if ( width > height ) {
						row.dataset.sideways = '1';
						warn( row );
					}
					// Removed meanwhile, or the owner chose a cover first: keep theirs, upload nothing.
					if ( ! row.isConnected || '0' !== coverInput( row ).value ) {
						return null;
					}
					return uploadCover( blob, media.filename.replace( /\.[^.]+$/, '' ) + '-cover.jpg', post );
				} )
				.then( ( image ) => {
					if ( ! image || ! row.isConnected || '0' !== coverInput( row ).value ) {
						status( row, '' );
						return;
					}
					setCover( row, image.id, image.media_details?.sizes?.thumbnail?.source_url || image.source_url );
					status( row, i18n.made );
					announce( i18n.made );
				} )
				.catch( () => {
					status( row, i18n.notMade );
					announce( i18n.notMade );
				} );
		};

		// A new row from the template, numbered so that no other row shares its fields.
		const clone = () => {
			const row = template.content.firstElementChild.cloneNode( true );
			row.querySelectorAll( '[name]' ).forEach( ( field ) => {
				field.name = field.name.replace( '__INDEX__', String( nextIndex ) );
			} );
			nextIndex++;
			return row;
		};

		// Puts a new row at the end and moves the focus to its label.
		const insert = ( row ) => {
			list.append( row );
			warn( row );
			refresh();
			row.querySelector( '.egnitech-product-story-item__label' ).focus();
			announce( fill( i18n.added, rows().length, rows().length ) );
		};

		const addStory = ( media ) => {
			if ( rows().length >= limit || ! [ 'image', 'video' ].includes( media.type ) ) {
				return;
			}
			const isVideo = 'video' === media.type;
			const row = clone();

			row.querySelector( 'input[name$="[id]"]' ).value = String( media.id );
			Object.assign( row.dataset, {
				type: media.type,
				bytes: String( media.filesizeInBytes || 0 ),
				seconds: String( isVideo ? toSeconds( media.fileLength ) : 0 ),
				mime: media.mime || '',
				ownCover: isVideo ? '' : media.sizes?.thumbnail?.url || media.url,
			} );
			if ( ! isVideo && media.width > media.height ) {
				row.dataset.sideways = '1';
			}
			row.querySelector( '.egnitech-product-story-item__name' ).textContent = media.filename;
			row.querySelector( '.egnitech-product-story-item__facts' ).textContent = [ isVideo ? i18n.video : i18n.picture, isVideo ? media.fileLength : '', media.filesizeHumanReadable ].filter( Boolean ).join( ' · ' );
			setCover( row, 0, '' );
			insert( row );
			if ( isVideo ) {
				coverFromVideo( row, media );
			}
		};

		// The story a pasted address names, as { source, id, kind }, or { error } to show the owner.
		// Takes the addresses YouTube's and Instagram's Share and Copy link buttons give, with or
		// without www., m. or https://, and ignores what follows the id (?si=, ?igsh=, &t=).
		const parseLink = ( text ) => {
			let url = null;
			try {
				url = new URL( /^https?:\/\//i.test( text ) ? text : `https://${ text }` );
			} catch {
				return { error: i18n.notLink };
			}
			const host = url.hostname.replace( /^(www|m)\./, '' );
			const path = url.pathname.split( '/' ).filter( Boolean );
			const story = { source: '', id: '', kind: '' };
			if ( 'youtu.be' === host ) {
				Object.assign( story, { source: 'youtube', id: path[ 0 ] } );
			} else if ( 'youtube.com' === host || 'youtube-nocookie.com' === host ) {
				const id = 'watch' === path[ 0 ] ? url.searchParams.get( 'v' ) : [ 'shorts', 'embed', 'live' ].includes( path[ 0 ] ) && path[ 1 ];
				Object.assign( story, { source: 'youtube', id } );
			} else if ( 'instagram.com' === host ) {
				// A share link names no post (it only forwards to one), and a story is gone in a day.
				if ( 'share' === path[ 0 ] || 'stories' === path[ 0 ] ) {
					return { error: i18n[ path[ 0 ] ] };
				}
				// The address may start with the account's name: instagram.com/{name}/reel/{code}/.
				const at = [ 'p', 'reel', 'reels' ].includes( path[ 0 ] ) ? 0 : 1;
				if ( [ 'p', 'reel', 'reels' ].includes( path[ at ] ) ) {
					Object.assign( story, { source: 'instagram', id: path[ at + 1 ], kind: 'p' === path[ at ] ? 'p' : 'reel' } );
				}
			}
			return story.source && new RegExp( `^(?:${ patterns[ story.source ] })$` ).test( story.id || '' ) ? story : { error: i18n.notLink };
		};

		const addLink = () => {
			const text = linkInput.value.trim();
			if ( ! text || rows().length >= limit ) {
				return;
			}
			const story = parseLink( text );
			linkError.textContent = story.error || '';
			linkError.hidden = ! story.error;
			if ( story.error ) {
				announce( story.error );
				return;
			}
			const row = clone();
			row.querySelector( 'input[name$="[source]"]' ).value = story.source;
			row.querySelector( 'input[name$="[id]"]' ).value = story.id;
			row.querySelector( 'input[name$="[kind]"]' ).value = story.kind;
			row.dataset.type = story.source;
			row.querySelector( '.egnitech-product-story-item__name' ).textContent = i18n.linkNames[ 'youtube' === story.source ? 'youtube' : story.kind ];
			row.querySelector( '.egnitech-product-story-item__facts' ).textContent = 'youtube' === story.source ? `youtu.be/${ story.id }` : `instagram.com/${ story.kind }/${ story.id }/`;
			row.querySelector( '.egnitech-product-story-item__cover .dashicons' ).classList.replace( 'dashicons-format-video', `dashicons-${ story.source }` );
			setCover( row, 0, '' );
			linkInput.value = '';
			insert( row );
		};

		addButton.addEventListener( 'click', () => {
			if ( rows().length < limit ) {
				pick( 'story', { title: i18n.chooseStory, button: { text: i18n.useStory }, library: { type: [ 'image', 'video' ] } }, addStory );
			}
		} );

		linkButton.addEventListener( 'click', addLink );
		// Enter in a field would send the whole form, saving the product: here it adds the link.
		linkInput.addEventListener( 'keydown', ( event ) => {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				addLink();
			}
		} );
		linkInput.addEventListener( 'input', () => {
			linkError.hidden = true;
		} );

		list.addEventListener( 'click', ( event ) => {
			const button = event.target.closest( 'button[data-action]' );
			if ( ! button || button.disabled ) {
				return;
			}
			const row = button.closest( '.egnitech-product-story-item' );

			if ( 'cover' === button.dataset.action ) {
				pick( 'cover', { title: i18n.chooseCover, button: { text: i18n.useCover }, library: { type: 'image' } }, ( image ) => {
					// The window can upload any file, so check that this one is a picture.
					if ( 'image' !== image.type ) {
						return;
					}
					setCover( row, image.id, image.sizes?.thumbnail?.url || image.url );
					warn( row );
					status( row, '' );
					button.focus();
					announce( i18n.coverSet );
				} );
			} else if ( 'remove-cover' === button.dataset.action ) {
				setCover( row, 0, '' );
				warn( row );
				status( row, '' );
				row.querySelector( '[data-action="cover"]' ).focus();
				announce( i18n.coverRemoved );
			} else if ( 'up' === button.dataset.action ) {
				list.insertBefore( row, row.previousElementSibling );
				afterMove( row, button );
			} else if ( 'down' === button.dataset.action ) {
				list.insertBefore( row.nextElementSibling, row );
				afterMove( row, button );
			} else if ( 'copy-link' === button.dataset.action ) {
				// Without a secure page the browser offers no clipboard: show the link to copy by hand.
				const { link } = button.dataset;
				( navigator.clipboard ? navigator.clipboard.writeText( link ) : Promise.reject( new Error( 'no clipboard' ) ) ).then( () => {
					status( row, i18n.copied );
					announce( i18n.copied );
				}, () => status( row, `${ i18n.copyThis } ${ link }` ) );
			} else if ( 'remove' === button.dataset.action ) {
				const next = row.nextElementSibling || row.previousElementSibling;
				row.remove();
				refresh();
				( next?.querySelector( '[data-action="remove"]' ) || addButton ).focus();
				announce( i18n.removed );
			}
		} );

		rows().forEach( warn );
		refresh();
	} );
} )();
