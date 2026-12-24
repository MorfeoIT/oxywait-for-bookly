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
}
