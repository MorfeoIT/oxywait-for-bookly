<?php
/**
 * The AJAX endpoints: the dependent dropdowns, and the submission.
 *
 * @package OxyWait
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the three front-end requests.
 */
class OxyWait_Ajax {

	/**
	 * Register the endpoints for logged-in and anonymous visitors alike.
	 */
	public function __construct() {
		add_action( 'wp_ajax_oxywait_get_services', array( $this, 'get_services' ) );
		add_action( 'wp_ajax_nopriv_oxywait_get_services', array( $this, 'get_services' ) );

		add_action( 'wp_ajax_oxywait_get_staff', array( $this, 'get_staff' ) );
		add_action( 'wp_ajax_nopriv_oxywait_get_staff', array( $this, 'get_staff' ) );

		add_action( 'wp_ajax_oxywait_submit', array( $this, 'submit' ) );
		add_action( 'wp_ajax_nopriv_oxywait_submit', array( $this, 'submit' ) );
	}

	/**
	 * Same nonce check on all three.
	 */
	private function check_nonce() {
		if ( ! check_ajax_referer( 'oxywait_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Your session has expired. Please reload the page.', 'oxywait-for-bookly' ) ),
				403
			);
		}
	}

	/**
	 * Whether this address may still leave a request, counting this one.
	 *
	 * The address itself is never stored: the counter lives under a salted hash
	 * of it, and for ten minutes.
	 *
	 * @return bool
	 */
	private function within_limit() {
		/**
		 * Filters how many requests one address may leave in ten minutes.
		 *
		 * A site behind a proxy that hides its visitors sees them all coming
		 * from one address, and may want a higher number.
		 *
		 * @param int $limit Requests per ten minutes. 0 switches the ceiling off.
		 */
		$limit = (int) apply_filters( 'oxywait_submit_limit', 10 );

		if ( $limit <= 0 ) {
			return true;
		}

		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( '' === $address ) {
			return true;
		}

		global $wpdb;

		$key = 'oxywait_rl_' . md5( wp_salt( 'nonce' ) . $address );

		/*
		 * Reading the counter and writing it back are two steps, and requests
		 * that arrive together would all read the same number: thirty at once
		 * would count as one. A named lock in the database makes them take
		 * turns. If the lock cannot be had (three seconds, or a database that
		 * has no such thing) the count goes ahead without it: a ceiling that
		 * leaks under a burst is still better than a form that refuses.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A lock, not a read: caching it would defeat it.
		$locked = '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $key, 3 ) );

		$count   = (int) get_transient( $key );
		$allowed = $count < $limit;

		if ( $allowed ) {
			set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
		}

		if ( $locked ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Releasing the lock taken above.
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
		}

		return $allowed;
	}

	/*
	 * The three handlers below each start with check_nonce(), which verifies the
	 * nonce with check_ajax_referer() and ends the request when it is wrong. The
	 * sniff looks for the check inside the handler itself and does not follow
	 * the call.
	 */
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by check_nonce() on the first line of each handler; see above.

	/**
	 * The services of one category.
	 */
	public function get_services() {
		$this->check_nonce();

		$category_id = isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : 0;
		$services    = OxyWait_Bookly::get_services( $category_id );

		$out = array();
		foreach ( $services as $service ) {
			$out[] = array(
				'id'   => (int) $service->id,
				'name' => $service->title,
			);
		}

		wp_send_json_success( $out );
	}

	/**
	 * The staff members who provide one service.
	 */
	public function get_staff() {
		$this->check_nonce();

		$service_id = isset( $_POST['service_id'] ) ? absint( $_POST['service_id'] ) : 0;
		$staff      = OxyWait_Bookly::get_staff( $service_id );

		$out = array();
		foreach ( $staff as $member ) {
			$out[] = array(
				'id'   => (int) $member->id,
				'name' => $member->full_name,
			);
		}

		wp_send_json_success( $out );
	}

	/**
	 * Store the request and email the staff member.
	 */
	public function submit() {
		$this->check_nonce();

		/*
		 * Honeypot. A bot that filled it in is told the same thing a person is
		 * told, and nothing is stored: an error message is how a bot learns it
		 * has been spotted.
		 */
		if ( ! empty( $_POST['oxywait_hp'] ) ) {
			wp_send_json_success(
				array( 'message' => __( 'Thank you. You are on the waiting list and we will be in touch.', 'oxywait-for-bookly' ) )
			);
		}

		$category_id = isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : 0;
		$service_id  = isset( $_POST['service_id'] ) ? absint( $_POST['service_id'] ) : 0;
		$staff_id    = isset( $_POST['staff_id'] ) ? absint( $_POST['staff_id'] ) : 0;
		$first_name  = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name   = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$phone       = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$notes       = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( ! $category_id || ! $service_id || ! $staff_id || '' === $first_name || '' === $last_name || '' === $phone ) {
			wp_send_json_error(
				array( 'message' => __( 'Please fill in every required field.', 'oxywait-for-bookly' ) ),
				400
			);
		}

		/*
		 * A ceiling on how many requests one address may leave in ten minutes.
		 * The form is open to anybody and every stored request is an email to a
		 * member of staff: without a ceiling, one script fills an inbox. Counted
		 * after the checks above, so a visitor who missed a field has not used
		 * up a turn.
		 */
		if ( ! $this->within_limit() ) {
			wp_send_json_error(
				array( 'message' => __( 'Too many requests have arrived from this connection. Please try again in a few minutes.', 'oxywait-for-bookly' ) ),
				429
			);
		}

		/*
		 * The names are resolved here, from the ids, and never taken from the
		 * browser: what a visitor sends is a suggestion, not a fact.
		 */
		$data = array(
			'category_id'   => $category_id,
			'category_name' => OxyWait_Bookly::category_name( $category_id ),
			'service_id'    => $service_id,
			'service_name'  => OxyWait_Bookly::service_name( $service_id ),
			'staff_id'      => $staff_id,
			'staff_name'    => OxyWait_Bookly::staff_name( $staff_id ),
			'staff_email'   => OxyWait_Bookly::staff_email( $staff_id ),
			'first_name'    => $first_name,
			'last_name'     => $last_name,
			'phone'         => $phone,
			'notes'         => $notes,
		);

		$id = OxyWait_DB::insert( $data );

		if ( ! $id ) {
			wp_send_json_error(
				array( 'message' => __( 'The request could not be saved. Please try again.', 'oxywait-for-bookly' ) ),
				500
			);
		}

		/**
		 * Fires once a waiting list request has been stored.
		 *
		 * @param int   $id   Row id.
		 * @param array $data The request.
		 */
		do_action( 'oxywait_request_stored', $id, $data );

		/*
		 * The email is sent after the row exists. If the site cannot send mail,
		 * the request is already safe in the table — losing a customer's request
		 * because of an SMTP problem would be the worst possible failure here.
		 */
		OxyWait_Mailer::notify( $data );

		wp_send_json_success(
			array(
				'message' => __( 'Thank you. You are on the waiting list and we will be in touch as soon as a slot comes up.', 'oxywait-for-bookly' ),
			)
		);
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}
