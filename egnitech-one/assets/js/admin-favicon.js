/**
 * EgniTech One — Favicon field on Theme Options > Header > Branding & Logo.
 * Takes the same steps as WordPress's own Site Icon field (Settings > General): any picture but a 512px square is
 * cropped to one first. The crop also makes the small sizes that browsers ask for.
 */
( () => {
	'use strict';

	const SIZE = 512;
	const selectButton = document.getElementById( 'egnitech_select_favicon' );
	const removeButton = document.getElementById( 'egnitech_remove_favicon' );
	const input = document.getElementById( 'egnitech_favicon' );
	const preview = document.getElementById( 'egnitech-favicon-preview' );

	const show = ( id, url ) => {
		input.value = id;
		preview.src = url;
		preview.parentElement.style.display = id ? '' : 'none';
		removeButton.style.display = id ? '' : 'none';
	};

	/* The crop starts as the largest square in the middle of the picture. */
	const middleSquare = ( image ) => {
		const width = image.get( 'width' );
		const height = image.get( 'height' );
		const side = Math.min( width, height );
		const x1 = ( width - side ) / 2;
		const y1 = ( height - side ) / 2;
		return {
			aspectRatio: '1:1',
			handles: true,
			keys: true,
			instance: true,
			persistent: true,
			imageWidth: width,
			imageHeight: height,
			minWidth: Math.min( side, SIZE ),
			minHeight: Math.min( side, SIZE ),
			x1,
			y1,
			x2: x1 + side,
			y2: y1 + side,
		};
	};

	selectButton.addEventListener( 'click', () => {
		const media = window.wp.media;
		// A new window each time: after a crop, the old one would open on the crop step.
		const frame = media( {
			button: { text: selectButton.dataset.use, close: false },
			states: [
				new media.controller.Library( {
					title: selectButton.dataset.title,
					library: media.query( { type: 'image' } ),
					date: false,
					suggestedWidth: SIZE,
					suggestedHeight: SIZE,
				} ),
				new media.controller.SiteIconCropper( {
					control: { params: { width: SIZE, height: SIZE } },
					imgSelectOptions: middleSquare,
				} ),
			],
		} );

		frame.on( 'select', () => {
			const image = frame.state().get( 'selection' ).first().toJSON();
			if ( image.width === SIZE && image.height === SIZE ) {
				show( image.id, image.url );
				frame.close();
			} else {
				frame.setState( 'cropper' );
			}
		} );
		frame.on( 'cropped', ( icon ) => show( icon.id, icon.url ) );
		frame.open();
	} );

	removeButton.addEventListener( 'click', () => show( 0, '' ) );
} )();
