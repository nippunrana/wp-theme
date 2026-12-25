/**
 * Featured Reviews rows (inc/woocommerce-featured-reviews-admin.php), in the product's Featured
 * Reviews box and in Theme Options > Reviews & stories: add, remove and reorder reviews, count each
 * review's characters, and pick the reviewer's photo from the Media Library.
 *
 * The rows are ordinary fields of the surrounding form, named {field}[n][…]. The form posts them in
 * on-screen order, which is the order the product page shows. A new row is a clone of the editor's
 * <template> with "__INDEX__" replaced by a number no other row uses.
 */
( () => {
	const editors = document.querySelectorAll( '.egnitech-featured-reviews-editor' );
	if ( ! editors.length ) {
		return;
	}

	// Fills a translated string's %1$d and %2$d.
	const fill = ( format, ...values ) => values.reduce( ( text, value, i ) => text.replace( `%${ i + 1 }$d`, value ), format );

	const announce = ( message ) => window.wp?.a11y?.speak( message );

	// Characters as PHP counts them (mb_strlen): by code point, so an emoji counts once there and here.
	const length = ( text ) => Array.from( text ).length;

	// Up to two initials, as egnitech_one_featured_review_initials() makes them: "Ravi Kumar" gives "RK".
	const initials = ( name ) => {
		const words = name.trim().split( /\s+/u ).filter( Boolean );
		if ( ! words.length ) {
			return '';
		}
		const first = ( word ) => Array.from( word )[ 0 ];
		return ( first( words[ 0 ] ) + ( words.length > 1 ? first( words.at( -1 ) ) : '' ) ).toUpperCase();
	};

	let frame = null; // One Media Library picker, shared by every row.
	let picking = null; // The row whose photo it is choosing.

	// Stores a photo (or none, with id 0) on a row and shows it, or the initials.
	const setPhoto = ( row, id, url ) => {
		const img = row.querySelector( '.egnitech-featured-review-item__photo img' );
		row.querySelector( 'input[name$="[image]"]' ).value = String( id );
		if ( id ) {
			img.src = url;
		} else {
			img.removeAttribute( 'src' );
		}
		img.hidden = ! id;
		row.querySelector( '.egnitech-featured-review-item__initials' ).hidden = !! id;
		row.querySelector( '[data-action="remove-photo"]' ).hidden = ! id;
	};

	const choosePhoto = ( row, i18n ) => {
		if ( ! window.wp?.media ) {
			return;
		}
		picking = row;
		if ( ! frame ) {
			frame = window.wp.media( {
				title: i18n.choosePhoto,
				button: { text: i18n.usePhoto },
				library: { type: 'image' },
				multiple: false,
			} );
			frame.on( 'select', () => {
				const image = frame.state().get( 'selection' ).first().toJSON();
				setPhoto( picking, image.id, image.sizes?.thumbnail?.url || image.url );
				picking.querySelector( '[data-action="photo"]' ).focus();
				announce( i18n.photoSet );
			} );
		}
		frame.open();
	};

	editors.forEach( ( editor ) => {
		const list = editor.querySelector( '.egnitech-featured-reviews-editor__list' );
		const addButton = editor.querySelector( '.egnitech-featured-reviews-editor__add' );
		const counter = editor.querySelector( '.egnitech-featured-reviews-editor__count' );
		const template = editor.querySelector( '.egnitech-featured-reviews-editor__template' );
		const limit = Number( editor.dataset.limit );
		const textLimit = Number( editor.dataset.textLimit );
		const i18n = JSON.parse( editor.dataset.i18n );
		let nextIndex = Number( editor.dataset.nextIndex );

		const rows = () => [ ...list.children ];

		// Counter, Add button, empty state, and the move buttons at either end.
		const refresh = () => {
			const all = rows();
			counter.textContent = fill( i18n.count, all.length, limit );
			addButton.disabled = all.length >= limit;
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

		const updateChars = ( row ) => {
			const chars = row.querySelector( '.egnitech-featured-review-item__chars' );
			const count = length( row.querySelector( '.egnitech-featured-review-item__text' ).value );
			chars.textContent = fill( i18n.chars, count, textLimit );
			chars.classList.toggle( 'is-over', count > textLimit );
		};

		addButton.addEventListener( 'click', () => {
			if ( rows().length >= limit ) {
				return;
			}
			const row = template.content.firstElementChild.cloneNode( true );
			row.querySelectorAll( '[name]' ).forEach( ( field ) => {
				field.name = field.name.replace( '__INDEX__', String( nextIndex ) );
			} );
			nextIndex++;
			list.append( row );
			refresh();
			row.querySelector( '.egnitech-featured-review-item__name' ).focus();
			announce( fill( i18n.added, rows().length, rows().length ) );
		} );

		list.addEventListener( 'click', ( event ) => {
			const button = event.target.closest( 'button[data-action]' );
			if ( ! button || button.disabled ) {
				return;
			}
			const row = button.closest( '.egnitech-featured-review-item' );

			if ( 'photo' === button.dataset.action ) {
				choosePhoto( row, i18n );
			} else if ( 'remove-photo' === button.dataset.action ) {
				setPhoto( row, 0, '' );
				row.querySelector( '[data-action="photo"]' ).focus();
				announce( i18n.photoRemoved );
			} else if ( 'up' === button.dataset.action ) {
				list.insertBefore( row, row.previousElementSibling );
				afterMove( row, button );
			} else if ( 'down' === button.dataset.action ) {
				list.insertBefore( row.nextElementSibling, row );
				afterMove( row, button );
			} else if ( 'remove' === button.dataset.action ) {
				const next = row.nextElementSibling || row.previousElementSibling;
				row.remove();
				refresh();
				( next?.querySelector( '[data-action="remove"]' ) || addButton ).focus();
				announce( i18n.removed );
			}
		} );

		list.addEventListener( 'input', ( event ) => {
			const row = event.target.closest( '.egnitech-featured-review-item' );
			if ( event.target.matches( '.egnitech-featured-review-item__text' ) ) {
				updateChars( row );
			} else if ( event.target.matches( '.egnitech-featured-review-item__name' ) ) {
				row.querySelector( '.egnitech-featured-review-item__initials' ).textContent = initials( event.target.value );
			}
		} );

		refresh();
	} );
} )();
