<?php
/**
 * The admin screens: the list of requests, and the settings.
 *
 * @package OxyWait
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything OxyWait adds to the dashboard.
 */
class OxyWait_Admin {

	/**
	 * Hook the screens and the two actions.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_oxywait_update_status', array( $this, 'handle_update_status' ) );
		add_action( 'admin_post_oxywait_delete', array( $this, 'handle_delete' ) );
	}

	/**
	 * The menu entries.
	 */
	public function menu() {
		add_menu_page(
			__( 'Waiting List', 'oxywait-for-bookly' ),
			__( 'Waiting List', 'oxywait-for-bookly' ),
			'manage_options',
			'oxywait-list',
			array( $this, 'page_list' ),
			'dashicons-clipboard',
			26
		);

		add_submenu_page(
			'oxywait-list',
			__( 'Settings', 'oxywait-for-bookly' ),
			__( 'Settings', 'oxywait-for-bookly' ),
			'manage_options',
			'oxywait-settings',
			array( $this, 'page_settings' )
		);
	}

	/**
	 * Register the options.
	 */
	public function register_settings() {
		register_setting( 'oxywait_settings', 'oxywait_notify_email', array( 'sanitize_callback' => array( $this, 'sanitize_emails' ) ) );
		register_setting( 'oxywait_settings', 'oxywait_email_subject', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'oxywait_settings', 'oxywait_inject_enabled', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'oxywait_settings', 'oxywait_intro_text', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
		register_setting( 'oxywait_settings', 'oxywait_time_selector', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'oxywait_settings', 'oxywait_button_label', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'oxywait_settings', 'oxywait_back_label', array( 'sanitize_callback' => 'sanitize_text_field' ) );
	}

	/**
	 * Keep only the addresses that are actually addresses.
	 *
	 * @param string $value Comma separated list.
	 * @return string
	 */
	public function sanitize_emails( $value ) {
		$parts = array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
		$valid = array();

		foreach ( $parts as $part ) {
			if ( is_email( $part ) ) {
				$valid[] = $part;
			}
		}

		return implode( ', ', $valid );
	}

	/**
	 * The list of requests.
	 */
	public function page_list() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only filter on a screen only administrators reach.
		$filter = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';

		if ( ! in_array( $filter, array( '', 'new', 'contacted' ), true ) ) {
			$filter = '';
		}

		$rows = OxyWait_DB::get_all( $filter );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Waiting List', 'oxywait-for-bookly' ); ?></h1>

			<ul class="subsubsub">
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=oxywait-list' ) ); ?>" <?php echo '' === $filter ? 'class="current"' : ''; ?>><?php esc_html_e( 'All', 'oxywait-for-bookly' ); ?></a> | </li>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=oxywait-list&status=new' ) ); ?>" <?php echo 'new' === $filter ? 'class="current"' : ''; ?>><?php esc_html_e( 'To contact', 'oxywait-for-bookly' ); ?></a> | </li>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=oxywait-list&status=contacted' ) ); ?>" <?php echo 'contacted' === $filter ? 'class="current"' : ''; ?>><?php esc_html_e( 'Contacted', 'oxywait-for-bookly' ); ?></a></li>
			</ul>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date', 'oxywait-for-bookly' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'oxywait-for-bookly' ); ?></th>
						<th><?php esc_html_e( 'Phone', 'oxywait-for-bookly' ); ?></th>
						<th><?php esc_html_e( 'Category', 'oxywait-for-bookly' ); ?></th>
						<th><?php esc_html_e( 'Service', 'oxywait-for-bookly' ); ?></th>
						<th><?php esc_html_e( 'Staff', 'oxywait-for-bookly' ); ?></th>
						<th><?php esc_html_e( 'Notes', 'oxywait-for-bookly' ); ?></th>
						<th><?php esc_html_e( 'Status', 'oxywait-for-bookly' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'oxywait-for-bookly' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="9"><?php esc_html_e( 'Nobody is waiting.', 'oxywait-for-bookly' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $row ) : ?>
							<tr>
								<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row->created_at ) ); ?></td>
								<td><?php echo esc_html( $row->first_name . ' ' . $row->last_name ); ?></td>
								<td><a href="tel:<?php echo esc_attr( $row->phone ); ?>"><?php echo esc_html( $row->phone ); ?></a></td>
								<td><?php echo esc_html( $row->category_name ); ?></td>
								<td><?php echo esc_html( $row->service_name ); ?></td>
								<td><?php echo esc_html( $row->staff_name ); ?></td>
								<td><?php echo esc_html( $row->notes ); ?></td>
								<td>
									<?php if ( 'contacted' === $row->status ) : ?>
										<span style="color:#2271b1;">● <?php esc_html_e( 'Contacted', 'oxywait-for-bookly' ); ?></span>
									<?php else : ?>
										<span style="color:#d63638;">● <?php esc_html_e( 'To contact', 'oxywait-for-bookly' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php
									$new_status = ( 'contacted' === $row->status ) ? 'new' : 'contacted';
									$label      = ( 'contacted' === $row->status )
										? __( 'Mark as to contact', 'oxywait-for-bookly' )
										: __( 'Mark as contacted', 'oxywait-for-bookly' );

									$status_url = wp_nonce_url(
										admin_url( 'admin-post.php?action=oxywait_update_status&id=' . $row->id . '&status=' . $new_status ),
										'oxywait_status_' . $row->id
									);
									$delete_url = wp_nonce_url(
										admin_url( 'admin-post.php?action=oxywait_delete&id=' . $row->id ),
										'oxywait_delete_' . $row->id
									);
									?>
									<a class="button button-small" href="<?php echo esc_url( $status_url ); ?>"><?php echo esc_html( $label ); ?></a>
									<a class="button button-small button-link-delete" href="<?php echo esc_url( $delete_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this request?', 'oxywait-for-bookly' ) ); ?>');"><?php esc_html_e( 'Delete', 'oxywait-for-bookly' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * The settings screen.
	 */
	public function page_settings() {
		$defaults = oxywait_defaults();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Waiting List Settings', 'oxywait-for-bookly' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( 'oxywait_settings' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="oxywait_notify_email"><?php esc_html_e( 'Fallback email address', 'oxywait-for-bookly' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="oxywait_notify_email" name="oxywait_notify_email" value="<?php echo esc_attr( get_option( 'oxywait_notify_email' ) ); ?>">
							<p class="description"><?php esc_html_e( 'The notification goes to the staff member the visitor picked. This address is used ONLY when that person has no email address in Bookly. Several addresses, separated by commas.', 'oxywait-for-bookly' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oxywait_email_subject"><?php esc_html_e( 'Email subject', 'oxywait-for-bookly' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="oxywait_email_subject" name="oxywait_email_subject" value="<?php echo esc_attr( get_option( 'oxywait_email_subject' ) ); ?>">
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'How it appears inside Bookly', 'oxywait-for-bookly' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Only on the time step', 'oxywait-for-bookly' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="oxywait_inject_enabled" value="1" <?php checked( 1, (int) get_option( 'oxywait_inject_enabled', 1 ) ); ?>>
								<?php esc_html_e( 'When the page also contains a Bookly form, show the waiting list button only once Bookly has reached the date and time screen — not on the first step. On a page without Bookly the form is always visible.', 'oxywait-for-bookly' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oxywait_button_label"><?php esc_html_e( 'Button text', 'oxywait-for-bookly' ); ?></label></th>
						<td>
							<input type="text" class="large-text" id="oxywait_button_label" name="oxywait_button_label" value="<?php echo esc_attr( oxywait_option( 'oxywait_button_label' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Shown under Bookly\'s "Back" button on the time step. Clicking it opens the form.', 'oxywait-for-bookly' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oxywait_intro_text"><?php esc_html_e( 'Intro sentence', 'oxywait-for-bookly' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="3" id="oxywait_intro_text" name="oxywait_intro_text"><?php echo esc_textarea( oxywait_option( 'oxywait_intro_text' ) ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Shown above the form once the button has been clicked.', 'oxywait-for-bookly' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oxywait_time_selector"><?php esc_html_e( 'Time slot CSS selector', 'oxywait-for-bookly' ); ?></label></th>
						<td>
							<input type="text" class="large-text code" id="oxywait_time_selector" name="oxywait_time_selector" value="<?php echo esc_attr( oxywait_option( 'oxywait_time_selector' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Advanced. This is how OxyWait recognises Bookly\'s time slots: when they appear, the button appears. Change it only if the button never shows up on the time step — inspect one time slot and put its class here, several separated by commas.', 'oxywait-for-bookly' ); ?></p>
							<p class="description"><code><?php echo esc_html( $defaults['oxywait_time_selector'] ); ?></code></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oxywait_back_label"><?php esc_html_e( 'Bookly\'s "Back" button text', 'oxywait-for-bookly' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="oxywait_back_label" name="oxywait_back_label" value="<?php echo esc_attr( oxywait_option( 'oxywait_back_label' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Advanced. The exact wording of Bookly\'s "Back" button, which is how OxyWait finds where to put its own button. Set it to match the language your Bookly form is in.', 'oxywait-for-bookly' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<hr>

			<h2><?php esc_html_e( 'How to use it', 'oxywait-for-bookly' ); ?></h2>
			<p><?php esc_html_e( 'Put this shortcode on the page that holds your Bookly form:', 'oxywait-for-bookly' ); ?></p>
			<p><code>[oxywait_waitlist]</code></p>
			<p>
				<?php esc_html_e( 'With your own heading:', 'oxywait-for-bookly' ); ?>
				<code>[oxywait_waitlist title="Tell me when a slot opens"]</code>
			</p>
			<p class="description">
				<?php esc_html_e( 'The email is sent with wp_mail(). If your site does not deliver email reliably, install an SMTP plugin — a waiting list request nobody receives is worse than no waiting list.', 'oxywait-for-bookly' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Mark a request contacted, or not contacted.
	 */
	public function handle_update_status() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'oxywait-for-bookly' ) );
		}

		$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'new';

		check_admin_referer( 'oxywait_status_' . $id );

		if ( ! in_array( $status, array( 'new', 'contacted' ), true ) ) {
			$status = 'new';
		}

		OxyWait_DB::update_status( $id, $status );

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=oxywait-list' ) );
		exit;
	}

	/**
	 * Delete a request.
	 */
	public function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'oxywait-for-bookly' ) );
		}

		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

		check_admin_referer( 'oxywait_delete_' . $id );

		OxyWait_DB::delete( $id );

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=oxywait-list' ) );
		exit;
	}
}
