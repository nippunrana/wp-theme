/**
 * EgniTech One — the contact form: checks the fields, sends the message and shows what came of it.
 *
 * nginx keeps the page for everyone, so the sum to solve is fetched here. What counts as a good message is
 * decided in inc/contact/receiver.php.
 */
( () => {
	'use strict';

	const form = document.querySelector( '.egnitech-contact-form' );
	if ( ! form ) {
		return;
	}
	const done = document.querySelector( '.egnitech-contact-done' );
	const failure = form.querySelector( '.egnitech-contact-form__error' );
	const fields = [ ...form.querySelectorAll( '.egnitech-contact-field :is(input, textarea)' ) ];
	const { answer, sum } = form.elements;
	const sumField = form.querySelector( '.egnitech-contact-sum' ); // Hidden while Cloudflare Turnstile is on.

	/* focus() alone would leave it behind the sticky header, or out of sight in Safari. */
	const goTo = ( element ) => {
		element.focus( { preventScroll: true } );
		element.scrollIntoView( { block: 'center' } );
	};

	const say = ( line, text ) => {
		line.textContent = text;
		line.hidden = '' === text;
	};

	const mark = ( field, problem ) => {
		say( document.getElementById( `${ field.id }-error` ), problem );
		field.setAttribute( 'aria-invalid', String( '' !== problem ) );
	};

	const check = ( field ) => {
		const { valid, valueMissing } = field.validity;
		const problem = valueMissing ? field.dataset.empty : field.dataset.wrong;
		mark( field, valid ? '' : problem );
		return valid;
	};

	const showSum = ( { text, note } ) => {
		answer.labels[ 0 ].textContent = text;
		answer.value = '';
		answer.disabled = false;
		sum.value = note;
		sumField.hidden = false;
	};

	/* Without a sum the form can still be sent: the server then answers with one. */
	const fetchSum = () => {
		if ( ! sumField.hidden ) {
			fetch( sum.dataset.url, { method: 'POST' } )
				.then( ( response ) => ( response.ok ? response.json() : Promise.reject() ) )
				.then( showSum )
				.catch( () => {} );
		}
	};

	/* Nothing when the message has arrived, else what was wrong. */
	const send = async () => {
		try {
			const response = await fetch( form.action, { method: 'POST', body: new FormData( form ) } );
			if ( response.ok ) {
				return null;
			}
			const refusal = await response.json();
			if ( 'egnitech_one_message_refused' === refusal.code ) {
				return refusal;
			}
		} catch {} // No connection, or an answer that is not the form's own.
		return { message: failure.dataset.failed };
	};

	const showRefusal = ( { message, data } ) => {
		if ( data?.sum ) {
			showSum( data.sum );
		}
		const wrong = fields.filter( ( field ) => data?.fields?.[ field.name ] );
		wrong.forEach( ( field ) => mark( field, data.fields[ field.name ] ) );
		if ( wrong.length ) {
			goTo( wrong[ 0 ] );
		} else {
			say( failure, message );
		}
	};

	const showDone = () => {
		done.querySelector( '.egnitech-contact-done__email' ).textContent = form.elements.email.value;
		form.elements.message.value = '';
		form.hidden = true;
		done.hidden = false;
		goTo( done );
		fetchSum();
	};

	form.addEventListener( 'submit', async ( event ) => {
		event.preventDefault();
		if ( 'true' === form.getAttribute( 'aria-busy' ) ) {
			return;
		}
		say( failure, '' );
		const wrong = fields.filter( ( field ) => ! check( field ) );
		if ( wrong.length ) {
			goTo( wrong[ 0 ] );
			return;
		}

		form.setAttribute( 'aria-busy', 'true' );
		const refusal = await send();
		form.removeAttribute( 'aria-busy' );
		window.turnstile?.reset( form.querySelector( '.cf-turnstile' ) ); // Its answer is good for one try.
		if ( refusal ) {
			showRefusal( refusal );
		} else {
			showDone();
		}
	} );

	// A field once marked wrong is checked again with every key, so the note goes as soon as it is right.
	form.addEventListener( 'input', ( { target } ) => {
		if ( 'true' === target.getAttribute( 'aria-invalid' ) ) {
			check( target );
		}
	} );

	done.querySelector( '.egnitech-contact-again' ).addEventListener( 'click', () => {
		done.hidden = true;
		form.hidden = false;
		goTo( form.elements.message );
	} );

	fetchSum();
} )();
