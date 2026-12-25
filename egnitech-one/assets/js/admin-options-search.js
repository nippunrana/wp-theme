/**
 * EgniTech One — the search field on Theme Options. It finds settings as you type, by name, by other
 * words for them ("captcha", "night mode"), by their help text and through a typing mistake, and
 * takes you to the one you choose.
 *
 * The list is built from the page itself, so a new setting is found without any work here, provided
 * egnitech_one_setting() prints it (inc/theme-options/fields.php). Its other words are "words" there.
 *
 * Every result is a link; admin-options.js does the going. Keys follow the ARIA combobox pattern:
 * focus stays in the field and aria-activedescendant names the result chosen now.
 */
( () => {
	'use strict';

	const { i18n } = window.egnitechAdmin;
	const search = document.querySelector( '.egnitech-search' );
	const input = search.querySelector( '.egnitech-search__input' );
	const panel = search.querySelector( '.egnitech-search__panel' );
	const list = search.querySelector( '.egnitech-search__list' );
	const empty = search.querySelector( '.egnitech-search__empty' );
	const clear = search.querySelector( '.egnitech-search__clear' );
	const count = search.querySelector( '.egnitech-search__count' );

	const RECENT = 'egnitechOptionsRecent';
	const SUGGESTED = [ 'setting-logo', 'setting-palettes', 'setting-store-whatsapp', 'setting-buy-now', 'setting-google-tags', 'setting-webp-uploads' ];

	const plain = ( text ) => text.toLowerCase().normalize( 'NFD' ).replace( /\p{M}/gu, '' );
	const wordsIn = ( text ) => plain( text ).match( /[\p{L}\p{N}]+/gu ) || [];
	const smallWords = new Set( wordsIn( i18n.smallWords ) );
	const text = ( root, selector ) => root.querySelector( selector )?.textContent.trim().replace( /\s+/g, ' ' ) || '';

	/* ----- What can be found: sections, settings, and features without a setting ----- */

	const entries = [];
	const add = ( node, title, path, help, icon ) => entries.push( {
		node,
		title,
		path,
		icon,
		titleWords: wordsIn( title ),
		otherWords: wordsIn( node.dataset.words || '' ),
		weakWords: wordsIn( `${ path } ${ help }` ),
	} );

	document.querySelectorAll( '.egnitech-section' ).forEach( ( section ) => {
		const link = document.querySelector( `.egnitech-nav__link[href="#${ section.id }"]` );
		const icon = link.querySelector( 'svg' );
		const name = link.querySelector( 'span' ).textContent;
		add( section, name, '', text( section, '.egnitech-section__lead' ), icon );
		section.querySelectorAll( '.egnitech-setting' ).forEach( ( setting ) => {
			const card = text( setting.closest( '.egnitech-card' ), '.egnitech-card__title' );
			add( setting, text( setting, '.egnitech-setting__title' ), `${ name } › ${ card }`, text( setting, '.egnitech-setting__help' ), icon );
		} );
	} );
	document.querySelectorAll( '.egnitech-feature[id]' ).forEach( ( feature ) => {
		const link = document.querySelector( `.egnitech-nav__link[href="#${ feature.closest( '.egnitech-section' ).id }"]` );
		add( feature, text( feature, '.egnitech-feature__name' ), link.querySelector( 'span' ).textContent, text( feature, '.egnitech-feature__text' ), link.querySelector( 'svg' ) );
	} );

	/* What a setting is set to now, unsaved changes included. Never what is in a password field. */
	const valueOf = ( node ) => {
		const control = node.querySelector( '.egnitech-setting__control' );
		const field = control?.querySelector( 'input:not([type="hidden"]), select, textarea' );
		if ( node.hidden || ! node.matches( '.egnitech-setting' ) || control.querySelector( '.egnitech-snippets, .egnitech-palette-replace, li, [type="password"]' ) ) {
			return '';
		}
		if ( control.querySelector( '.egnitech-picture' ) ) {
			return control.querySelector( 'img' ).getAttribute( 'src' ) ? i18n.set : i18n.notSet;
		}
		if ( ! field ) {
			return '';
		}
		if ( control.querySelector( '.egnitech-range' ) ) {
			return text( control, 'output' );
		}
		if ( control.querySelector( '.egnitech-size' ) ) {
			return `${ [ ...control.querySelectorAll( 'input' ) ].map( ( size ) => size.value ).join( ' / ' ) } px`;
		}
		if ( field.matches( '.egnitech-switch' ) ) {
			return field.checked ? i18n.on : i18n.off;
		}
		if ( field.matches( '[type="radio"]' ) ) {
			return text( control, '.egnitech-choice:has(:checked) .egnitech-choice__label' );
		}
		if ( field.matches( '[type="checkbox"]' ) ) {
			return [ ...control.querySelectorAll( ':checked' ) ].map( ( box ) => box.parentElement.textContent.trim() ).join( ', ' ) || i18n.off;
		}
		if ( field.matches( 'select' ) ) {
			return field.selectedOptions[ 0 ].text;
		}
		return field.value.trim() || i18n.notSet;
	};

	/* ----- Matching ----- */

	/* One wrong, missing, extra or swapped letter; two in a long word. */
	const isTypo = ( typed, word ) => {
		const allowed = typed.length > 7 ? 2 : 1;
		if ( typed.length < 4 || typed[ 0 ] !== word[ 0 ] || Math.abs( typed.length - word.length ) > allowed ) {
			return false;
		}
		let before = [];
		let row = Array.from( { length: word.length + 1 }, ( _, i ) => i );
		for ( let i = 1; i <= typed.length; i++ ) {
			const next = [ i ];
			for ( let j = 1; j <= word.length; j++ ) {
				next[ j ] = Math.min( row[ j ] + 1, next[ j - 1 ] + 1, row[ j - 1 ] + ( typed[ i - 1 ] === word[ j - 1 ] ? 0 : 1 ) );
				if ( i > 1 && j > 1 && typed[ i - 1 ] === word[ j - 2 ] && typed[ i - 2 ] === word[ j - 1 ] ) {
					next[ j ] = Math.min( next[ j ], before[ j - 2 ] + 1 );
				}
			}
			before = row;
			row = next;
		}
		return row[ word.length ] <= allowed;
	};

	/* How well one typed word fits an entry; 0 when it does not. */
	const fit = ( typed, { titleWords, otherWords, weakWords } ) => {
		const has = ( words, test ) => words.some( test );
		const starts = ( word ) => word.startsWith( typed );
		if ( has( titleWords, ( word ) => word === typed ) ) {
			return 100;
		}
		if ( has( titleWords, starts ) ) {
			return 80;
		}
		if ( has( otherWords, ( word ) => word === typed ) ) {
			return 60;
		}
		if ( has( otherWords, starts ) ) {
			return 45;
		}
		if ( has( titleWords, ( word ) => isTypo( typed, word ) ) ) {
			return 40;
		}
		if ( has( weakWords, starts ) ) {
			return 20;
		}
		return has( otherWords, ( word ) => isTypo( typed, word ) ) ? 15 : 0;
	};

	/* The entries that fit the most typed words, best first: the whole name, then part of it, then the rest. */
	const find = ( query ) => {
		const all = wordsIn( query );
		const typed = all.filter( ( word ) => ! smallWords.has( word ) );
		const words = typed.length ? typed : all;
		const phrase = all.join( ' ' );
		const scored = entries.map( ( entry ) => {
			const fits = words.map( ( word ) => fit( word, entry ) );
			const title = entry.titleWords.join( ' ' );
			const phraseScore = title === phrase ? 100 : ` ${ title }`.includes( ` ${ phrase }` ) ? 50 : 0;
			return { entry, hits: fits.filter( Boolean ).length, score: fits.reduce( ( sum, value ) => sum + value, 0 ) / fits.length + phraseScore };
		} );
		const most = Math.max( ...scored.map( ( { hits } ) => hits ) );
		return scored
			.filter( ( { hits } ) => hits > 0 && hits === most )
			.sort( ( a, b ) => b.score - a.score )
			.map( ( { entry } ) => entry );
	};

	/* ----- Showing ----- */

	const el = ( tag, className, content ) => {
		const node = document.createElement( tag );
		node.className = className;
		node.append( content );
		return node;
	};

	/* The name, with the part that was typed marked. */
	const marked = ( title, query ) => {
		const name = el( 'span', 'egnitech-result__title', '' );
		const typed = wordsIn( query ).filter( ( word ) => ! smallWords.has( word ) );
		title.split( /(?<=[^\p{L}\p{N}])|(?=[^\p{L}\p{N}])/u ).forEach( ( word ) => {
			const match = typed.find( ( part ) => plain( word ).startsWith( part ) );
			if ( match ) {
				name.append( el( 'mark', '', word.slice( 0, match.length ) ), word.slice( match.length ) );
			} else {
				name.append( word );
			}
		} );
		return name;
	};

	const resultFor = ( entry, query, index ) => {
		const link = el( 'a', 'egnitech-result', '' );
		link.href = `#${ entry.node.id }`;
		link.id = `egnitech-result-${ index }`;
		link.tabIndex = -1;
		link.setAttribute( 'role', 'option' );
		const names = el( 'span', 'egnitech-result__names', marked( entry.title, query ) );
		if ( entry.path ) {
			names.append( el( 'span', 'egnitech-result__path', entry.path ) );
		}
		link.append( el( 'span', 'egnitech-result__icon', entry.icon.cloneNode( true ) ), names, el( 'span', 'egnitech-result__value', valueOf( entry.node ) ) );
		return link;
	};

	const options = () => [ ...list.querySelectorAll( '[role="option"]' ) ];
	const active = () => list.querySelector( '[aria-selected="true"]' );

	const choose = ( option ) => {
		options().forEach( ( other ) => other.setAttribute( 'aria-selected', String( other === option ) ) );
		if ( option ) {
			input.setAttribute( 'aria-activedescendant', option.id );
			option.scrollIntoView( { block: 'nearest' } );
		} else {
			input.removeAttribute( 'aria-activedescendant' );
		}
	};

	const open = () => {
		panel.hidden = false;
		input.setAttribute( 'aria-expanded', 'true' );
	};
	const close = () => {
		panel.hidden = true;
		input.setAttribute( 'aria-expanded', 'false' );
		choose( null );
	};

	const recent = () => {
		try {
			return JSON.parse( localStorage.getItem( RECENT ) ) || [];
		} catch {
			return [];
		}
	};

	const group = ( title, ids ) => {
		const found = ids.map( ( id ) => entries.find( ( { node } ) => node.id === id ) ).filter( Boolean );
		if ( found.length ) {
			const heading = el( 'div', 'egnitech-search__heading', title );
			heading.setAttribute( 'role', 'presentation' );
			list.append( heading, ...found.map( ( entry, index ) => resultFor( entry, '', `${ list.childElementCount }-${ index }` ) ) );
		}
	};

	const update = () => {
		const query = input.value.trim();
		list.textContent = '';
		clear.hidden = '' === input.value;
		if ( '' === query ) {
			const opened = recent();
			group( i18n.recent, opened );
			group( i18n.suggested, SUGGESTED.filter( ( id ) => ! opened.includes( id ) ) );
			count.textContent = '';
		} else {
			const found = find( query );
			list.append( ...found.map( ( entry, index ) => resultFor( entry, query, index ) ) );
			count.textContent = 1 === found.length ? i18n.oneResult : i18n.results.replace( '%d', found.length );
			empty.querySelector( '.egnitech-search__empty-title' ).textContent = i18n.noResults.replace( '%s', query );
		}
		const isEmpty = 0 === list.childElementCount;
		list.hidden = isEmpty;
		empty.hidden = ! isEmpty;
		open();
		choose( '' === query ? null : options()[ 0 ] );
		list.scrollTop = 0;
	};

	/* ----- Keys and clicks ----- */

	input.addEventListener( 'input', update );
	input.addEventListener( 'focus', update );
	input.addEventListener( 'click', () => panel.hidden && update() );

	input.addEventListener( 'keydown', ( event ) => {
		const all = options();
		const at = all.indexOf( active() );
		if ( 'ArrowDown' === event.key || 'ArrowUp' === event.key ) {
			event.preventDefault();
			if ( panel.hidden ) {
				update();
			} else if ( all.length ) {
				const last = all.length - 1;
				choose( 'ArrowDown' === event.key ? all[ at < last ? at + 1 : 0 ] : all[ at > 0 ? at - 1 : last ] );
			}
		} else if ( 'Enter' === event.key ) {
			event.preventDefault();
			active()?.click();
		} else if ( 'Escape' === event.key && ( ! panel.hidden || input.value ) ) {
			event.preventDefault();
			if ( panel.hidden ) {
				input.value = '';
				clear.hidden = true;
			}
			close();
		} else if ( 'Tab' === event.key ) {
			close();
		}
	} );

	list.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( 'a' );
		if ( link ) {
			const id = link.hash.slice( 1 );
			localStorage.setItem( RECENT, JSON.stringify( [ id, ...recent().filter( ( other ) => other !== id ) ].slice( 0, 4 ) ) );
			input.value = '';
			clear.hidden = true;
			close();
			input.blur();
		}
	} );

	clear.addEventListener( 'click', () => {
		input.value = '';
		input.focus();
		update();
	} );

	document.addEventListener( 'pointerdown', ( event ) => {
		if ( ! search.contains( event.target ) ) {
			close();
		}
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( '/' === event.key && ! event.ctrlKey && ! event.metaKey && ! event.altKey && ! event.target.closest( 'input, textarea, select, [contenteditable="true"], .media-modal' ) ) {
			event.preventDefault();
			input.focus();
		}
	} );
} )();
