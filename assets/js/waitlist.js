/* global OXYWAIT, jQuery */
/**
 * The form itself: category → service → staff, then submit.
 *
 * Each dropdown is filled from the one above it, because Bookly's services
 * belong to a category and its staff members belong to a service. Showing all
 * of them at once and letting people pick an impossible combination is how you
 * collect requests nobody can honour.
 */
( function ( $ ) {
	'use strict';

	var $form = $( '#oxywait-form' );

	if ( ! $form.length ) {
		return;
	}

	var $category = $( '#oxywait-category' );
	var $service  = $( '#oxywait-service' );
	var $staff    = $( '#oxywait-staff' );
	var $message  = $( '#oxywait-message' );
	var $submit   = $form.find( '.oxywait-submit' );

	/**
	 * Fill a <select> from a list of {id, name}.
	 */
	function fillSelect( $el, items, placeholder ) {
		$el.empty();
		$el.append( $( '<option>', { value: '', text: placeholder } ) );
		$.each( items, function ( i, item ) {
			$el.append( $( '<option>', { value: item.id, text: item.name } ) );
		} );
	}

	function setLoading( $el ) {
		$el.prop( 'disabled', true ).empty().append(
			$( '<option>', { value: '', text: OXYWAIT.i18n.loading } )
		);
	}

	function reset( $el ) {
		$el.prop( 'disabled', true ).empty().append(
			$( '<option>', { value: '', text: OXYWAIT.i18n.select } )
		);
	}

	function showMessage( text, type ) {
		$message.removeClass( 'oxywait-ok oxywait-err' )
			.addClass( 'success' === type ? 'oxywait-ok' : 'oxywait-err' )
			.text( text );
	}

	// Category chosen → load its services.
	$category.on( 'change', function () {
		var categoryId = $( this ).val();

		// Reset everything downstream, not just the next one: a stale staff
		// list under a new category is worse than an empty one.
		reset( $service );
		reset( $staff );

		if ( ! categoryId ) {
			return;
		}

		setLoading( $service );

		$.post( OXYWAIT.ajax_url, {
			action: 'oxywait_get_services',
			nonce: OXYWAIT.nonce,
			category_id: categoryId
		} ).done( function ( res ) {
			if ( res && res.success ) {
				fillSelect( $service, res.data, OXYWAIT.i18n.select );
				$service.prop( 'disabled', false );
			} else {
				showMessage( OXYWAIT.i18n.error, 'error' );
			}
		} ).fail( function () {
			showMessage( OXYWAIT.i18n.error, 'error' );
		} );
	} );

	// Service chosen → load the staff who provide it.
	$service.on( 'change', function () {
		var serviceId = $( this ).val();

		reset( $staff );

		if ( ! serviceId ) {
			return;
		}

		setLoading( $staff );

		$.post( OXYWAIT.ajax_url, {
			action: 'oxywait_get_staff',
			nonce: OXYWAIT.nonce,
			service_id: serviceId
		} ).done( function ( res ) {
			if ( res && res.success ) {
				fillSelect( $staff, res.data, OXYWAIT.i18n.select );
				$staff.prop( 'disabled', false );
			} else {
				showMessage( OXYWAIT.i18n.error, 'error' );
			}
		} ).fail( function () {
			showMessage( OXYWAIT.i18n.error, 'error' );
		} );
	} );

	// Submit.
	$form.on( 'submit', function ( e ) {
		e.preventDefault();
		$message.removeClass( 'oxywait-ok oxywait-err' ).text( '' );

		var required = [
			'#oxywait-category',
			'#oxywait-service',
			'#oxywait-staff',
			'#oxywait-first',
			'#oxywait-last',
			'#oxywait-phone'
		];
		var valid = true;

		$.each( required, function ( i, selector ) {
			var $field = $( selector );
			if ( ! $.trim( $field.val() ) ) {
				valid = false;
				$field.addClass( 'oxywait-invalid' );
			} else {
				$field.removeClass( 'oxywait-invalid' );
			}
		} );

		if ( ! valid ) {
			showMessage( OXYWAIT.i18n.required, 'error' );
			return;
		}

		$submit.prop( 'disabled', true );

		$.post( OXYWAIT.ajax_url, {
			action: 'oxywait_submit',
			nonce: OXYWAIT.nonce,
			category_id: $category.val(),
			service_id: $service.val(),
			staff_id: $staff.val(),
			first_name: $( '#oxywait-first' ).val(),
			last_name: $( '#oxywait-last' ).val(),
			phone: $( '#oxywait-phone' ).val(),
			notes: $( '#oxywait-notes' ).val(),
			oxywait_hp: $form.find( 'input[name="oxywait_hp"]' ).val()
		} ).done( function ( res ) {
			if ( res && res.success ) {
				showMessage( res.data.message, 'success' );
				$form[ 0 ].reset();
				reset( $service );
				reset( $staff );
			} else {
				var msg = ( res && res.data && res.data.message ) ? res.data.message : OXYWAIT.i18n.error;
				showMessage( msg, 'error' );
			}
		} ).fail( function ( xhr ) {
			var msg = OXYWAIT.i18n.error;
			if ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
				msg = xhr.responseJSON.data.message;
			}
			showMessage( msg, 'error' );
		} ).always( function () {
			$submit.prop( 'disabled', false );
		} );
	} );

} )( jQuery );
