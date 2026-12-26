/* global obmAdmin */
( function () {
	'use strict';

	const form = document.getElementById( 'obm-export' );
	let sending = false;

	if ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			const button = event.submitter;
			if ( ! button || 'bogportalen' !== button.value ) {
				return;
			}
			const chosen = Array.from( form.querySelectorAll( 'input[name="ids[]"]:checked' ) );
			if ( ! chosen.length ) {
				// The server explains that no book was chosen.
				return;
			}
			const unpublished = chosen.filter( ( box ) => '1' === box.dataset.unpublished ).length;
			let question = obmAdmin.confirm.replace( '%d', chosen.length );
			if ( unpublished ) {
				question += '\n\n' + obmAdmin.unpublished.replace( '%d', unpublished );
			}
			if ( sending || ! window.confirm( question ) ) { // eslint-disable-line no-alert
				event.preventDefault();
				return;
			}
			sending = true;
			button.textContent = obmAdmin.sending;
			button.setAttribute( 'aria-disabled', 'true' );
			button.classList.add( 'disabled' );
		} );
	}

	if ( obmAdmin.plugin ) {
		const link = document.querySelector( 'tr[data-plugin="' + obmAdmin.plugin + '"] .deactivate a' );
		if ( link ) {
			link.addEventListener( 'click', function ( event ) {
				if ( ! window.confirm( obmAdmin.deactivate ) ) { // eslint-disable-line no-alert
					event.preventDefault();
				}
			} );
		}
	}
}() );
