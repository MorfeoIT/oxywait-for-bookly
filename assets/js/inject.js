/* global OXYWAIT_INJECT, jQuery */
/**
 * Puts the waiting list where it belongs: on Bookly's time step, and nowhere
 * else.
 *
 * The whole point of this file is timing. Somebody who has just landed on the
 * booking page has not failed to find a date yet — offering them a waiting list
 * there is noise, and it makes the booking form look broken. The offer only
 * makes sense at the moment Bookly shows the times and none of them work.
 *
 * So: on the time step a button appears under Bookly's "Back" button, and the
 * form itself stays hidden until that button is clicked. Leave the time step
 * and everything is put back the way it was.
 *
 * On a page with no Bookly form at all, the form is simply always visible —
 * that is the standalone use, and it needs no cleverness.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.OXYWAIT_INJECT || {};

	if ( 0 === parseInt( cfg.enabled, 10 ) ) {
		return;
	}

	var slotSelector = cfg.selector || '.bookly-slot, .bookly-slots, .bookly-columnizer, .bookly-column';
	var noSlotsText  = ( cfg.no_slots || '' ).trim();

	/*
	 * What Bookly draws in place of the slots when a day has nothing free. The
	 * class says so in every language; the sentence above is kept for a Bookly
	 * that names the box differently.
	 */
	var NO_SLOTS_BOX = '.bookly-not-time-screen';
	var backLabel    = ( cfg.back_label || 'Back' ).trim().toLowerCase();
	var buttonLabel  = cfg.button_label || 'Join the waiting list';

	var BTN_ID = 'oxywait-open-btn';

	var $wraps = $( '.oxywait-wrap' );

	if ( ! $wraps.length ) {
		return;
	}

	var revealed = false;

	function booklyForms() {
		return document.querySelectorAll( '.bookly-form, .bookly-form-container, [id^="bookly-form-container"]' );
	}

	/**
	 * Are we on the time step?
	 *
	 * Either there are time slots on screen, or Bookly is saying there are
	 * none — and the second case is exactly the one a waiting list is for, so
	 * it counts just as much as the first.
	 */
	function onTimeStep() {
		var forms = booklyForms();

		for ( var i = 0; i < forms.length; i++ ) {
			var form = forms[ i ];

			if ( form.querySelector( slotSelector ) || form.querySelector( NO_SLOTS_BOX ) ) {
				return true;
			}

			if ( noSlotsText && form.textContent && form.textContent.indexOf( noSlotsText ) !== -1 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Find Bookly's "Back" button, so the new one can sit under it.
	 */
	function findBackButton() {
		var forms = booklyForms();

		for ( var i = 0; i < forms.length; i++ ) {
			// Bookly's own class, when it is there.
			var byClass = forms[ i ].querySelector( '.bookly-back-step' );

			if ( byClass && isVisible( byClass ) ) {
				return byClass;
			}

			// Otherwise: a clickable thing whose label is the "Back" wording.
			var candidates = forms[ i ].querySelectorAll( 'button, a, input[type="button"]' );

			for ( var j = 0; j < candidates.length; j++ ) {
				var el   = candidates[ j ];
				var text = ( el.value || el.textContent || '' ).trim().toLowerCase();

				if ( text === backLabel && isVisible( el ) ) {
					return el;
				}
			}
		}

		return null;
	}

	function isVisible( el ) {
		return !! ( el && ( el.offsetWidth || el.offsetHeight || el.getClientRects().length ) );
	}

	function buildButton() {
		var btn = document.createElement( 'button' );

		btn.type        = 'button';
		btn.id          = BTN_ID;
		btn.className   = 'oxywait-open-btn';
		btn.textContent = buttonLabel;

		btn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			revealed = true;
			showForm();
			btn.style.display = 'none';

			var el = $wraps.get( 0 );

			if ( el && el.scrollIntoView ) {
				el.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		} );

		return btn;
	}

	function showForm() {
		$wraps.css( 'display', '' );
	}

	function hideForm() {
		$wraps.css( 'display', 'none' );
	}

	function removeButton() {
		var btn = document.getElementById( BTN_ID );

		if ( btn && btn.parentNode ) {
			btn.parentNode.removeChild( btn );
		}
	}

	function apply() {
		// No Bookly on this page: standalone, always visible.
		if ( ! booklyForms().length ) {
			showForm();
			return;
		}

		if ( onTimeStep() ) {
			if ( revealed ) {
				// Already opened by the visitor: leave it open, and do not put
				// the button back — it would sit above a form that is already
				// there.
				showForm();
				removeButton();
				return;
			}

			hideForm();

			if ( ! document.getElementById( BTN_ID ) ) {
				var back = findBackButton();
				var btn  = buildButton();

				if ( back && back.parentNode ) {
					back.parentNode.insertBefore( btn, back.nextSibling );
				} else {
					// No "Back" button found — the end of the Bookly form is
					// still a sensible place, and a button in a slightly odd
					// spot beats no button at all.
					var forms = booklyForms();
					forms[ forms.length - 1 ].appendChild( btn );
				}
			}
		} else {
			// Off the time step: put everything back.
			revealed = false;
			hideForm();
			removeButton();
		}
	}

	$( function () {
		apply();

		/*
		 * Bookly redraws its form in place, without changing the URL, so there
		 * is no event to listen for. Watching the DOM catches the step change
		 * immediately; the slow interval underneath is the safety net for the
		 * redraws MutationObserver does not report (and it costs nothing).
		 */
		if ( 'undefined' !== typeof MutationObserver ) {
			var scheduled = false;
			var observer  = new MutationObserver( function () {
				if ( scheduled ) {
					return;
				}

				scheduled = true;

				window.requestAnimationFrame( function () {
					scheduled = false;
					apply();
				} );
			} );

			observer.observe( document.body, { childList: true, subtree: true } );
		}

		window.setInterval( apply, 1000 );
	} );

} )( jQuery );
