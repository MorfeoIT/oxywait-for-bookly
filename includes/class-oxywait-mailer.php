<?php
/**
 * The notification email.
 *
 * @package OxyWait
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells the right person that somebody is waiting.
 */
class OxyWait_Mailer {

	/**
	 * Email a new waiting list request.
	 *
	 * It goes to the staff member the visitor picked, because they are the one
	 * who knows when they will have a slot. The reception address is only a
	 * fallback, for when that person has no email in Bookly: an unread request
	 * is the same as no request at all.
	 *
	 * @param array $data The request.
	 * @return bool Whether wp_mail() accepted it.
	 */
	public static function notify( $data ) {
		$recipients = array();

		if ( ! empty( $data['staff_email'] ) && is_email( $data['staff_email'] ) ) {
			$recipients[] = $data['staff_email'];
		} else {
			$fallback   = oxywait_option( 'oxywait_notify_email' );
			$recipients = array_filter( array_map( 'trim', explode( ',', (string) $fallback ) ) );

			if ( empty( $recipients ) ) {
				$recipients = array( get_option( 'admin_email' ) );
			}
		}

		$recipients = array_values( array_unique( $recipients ) );

		/**
		 * Filters the final recipients.
		 *
		 * @param array $recipients Email addresses.
		 * @param array $data       The request.
		 */
		$recipients = apply_filters( 'oxywait_email_recipients', $recipients, $data );

		$subject = oxywait_option( 'oxywait_email_subject' );

		$lines = array();

		if ( ! empty( $data['staff_name'] ) ) {
			/* translators: %s: staff member's name. */
			$lines[] = sprintf( __( 'Hello %s,', 'oxywait-for-bookly' ), $data['staff_name'] );
			$lines[] = '';
		}

		$lines[] = __( 'Somebody has asked to be put on the waiting list for you.', 'oxywait-for-bookly' );
		$lines[] = '';
		$lines[] = sprintf( '%s: %s', __( 'Customer', 'oxywait-for-bookly' ), $data['first_name'] . ' ' . $data['last_name'] );
		$lines[] = sprintf( '%s: %s', __( 'Phone', 'oxywait-for-bookly' ), $data['phone'] );
		$lines[] = '';
		$lines[] = sprintf( '%s: %s', __( 'Category', 'oxywait-for-bookly' ), $data['category_name'] );
		$lines[] = sprintf( '%s: %s', __( 'Service', 'oxywait-for-bookly' ), $data['service_name'] );
		$lines[] = sprintf( '%s: %s', __( 'Staff member', 'oxywait-for-bookly' ), $data['staff_name'] );

		if ( ! empty( $data['notes'] ) ) {
			$lines[] = '';
			$lines[] = sprintf( '%s: %s', __( 'Notes', 'oxywait-for-bookly' ), $data['notes'] );
		}

		$lines[] = '';
		$lines[] = sprintf(
			'%s: %s',
			__( 'Received', 'oxywait-for-bookly' ),
			// The site's own date and time format, not one this plugin invents.
			current_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) )
		);

		$message = implode( "\n", $lines );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		/**
		 * Filters the subject.
		 *
		 * @param string $subject The subject line.
		 * @param array  $data    The request.
		 */
		$subject = apply_filters( 'oxywait_email_subject', $subject, $data );

		/**
		 * Filters the body.
		 *
		 * @param string $message The plain text body.
		 * @param array  $data    The request.
		 */
		$message = apply_filters( 'oxywait_email_message', $message, $data );

		/**
		 * Filters the headers.
		 *
		 * @param array $headers Mail headers.
		 * @param array $data    The request.
		 */
		$headers = apply_filters( 'oxywait_email_headers', $headers, $data );

		return wp_mail( $recipients, $subject, $message, $headers );
	}
}
