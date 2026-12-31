<?php
/**
 * The [oxywait_waitlist] shortcode and the form markup.
 *
 * @package OxyWait
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the waiting list form.
 */
class OxyWait_Shortcode {

	/**
	 * Register the shortcode and the assets.
	 */
	public function __construct() {
		add_shortcode( 'oxywait_waitlist', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Register the assets without enqueueing them.
	 *
	 * They are only enqueued by a page that actually contains the shortcode, so
	 * a site with one waiting list page does not carry this plugin's CSS and
	 * JavaScript on every other page.
	 */
	public function register_assets() {
		wp_register_style( 'oxywait', OXYWAIT_URL . 'assets/css/style.css', array(), OXYWAIT_VERSION );
		wp_register_script( 'oxywait', OXYWAIT_URL . 'assets/js/waitlist.js', array( 'jquery' ), OXYWAIT_VERSION, true );

		wp_localize_script(
			'oxywait',
			'OXYWAIT',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'oxywait_nonce' ),
				'i18n'     => array(
					'select'   => __( '— Select —', 'oxywait-for-bookly' ),
					'loading'  => __( 'Loading…', 'oxywait-for-bookly' ),
					'error'    => __( 'Something went wrong. Please try again.', 'oxywait-for-bookly' ),
					'required' => __( 'Please fill in every required field.', 'oxywait-for-bookly' ),
				),
			)
		);

		wp_register_script( 'oxywait-inject', OXYWAIT_URL . 'assets/js/inject.js', array( 'jquery' ), OXYWAIT_VERSION, true );

		wp_localize_script(
			'oxywait-inject',
			'OXYWAIT_INJECT',
			array(
				'enabled'      => (int) oxywait_option( 'oxywait_inject_enabled' ),
				'selector'     => oxywait_option( 'oxywait_time_selector' ),

				/*
				 * Bookly prints this when a day has nothing free. It is the case
				 * the waiting list exists for, so it counts as "we are on the
				 * time step" even though there is not a single slot to find.
				 *
				 * The script recognises that case by the box Bookly draws
				 * (.bookly-not-time-screen), which is the same in every
				 * language. This sentence is the fallback, and it works only
				 * if it is Bookly's own, word for word: the English is the one
				 * in Bookly's template, and a translation has to say what
				 * Bookly says on that site.
				 */
				'no_slots'     => __( 'No time is available for selected criteria.', 'oxywait-for-bookly' ),
				'back_label'   => oxywait_option( 'oxywait_back_label' ),
				'button_label' => oxywait_option( 'oxywait_button_label' ),
			)
		);
	}

	/**
	 * The sentence shown above the form.
	 *
	 * @return string
	 */
	public static function intro_text() {
		return oxywait_option( 'oxywait_intro_text' );
	}

	/**
	 * Build the form.
	 *
	 * @param array $args title, intro (bool: show the intro sentence).
	 * @return string
	 */
	public static function form_html( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'title' => '',
				'intro' => true,
			)
		);

		$categories = OxyWait_Bookly::get_categories();

		ob_start();
		?>
		<div class="oxywait-wrap">
			<?php if ( $args['intro'] ) : ?>
				<div class="oxywait-callout"><?php echo esc_html( self::intro_text() ); ?></div>
			<?php endif; ?>

			<form class="oxywait-form" id="oxywait-form" novalidate>
				<?php if ( $args['title'] ) : ?>
					<h3 class="oxywait-title"><?php echo esc_html( $args['title'] ); ?></h3>
				<?php endif; ?>

				<div class="oxywait-row">
					<label for="oxywait-category"><?php esc_html_e( 'Category', 'oxywait-for-bookly' ); ?> <span class="oxywait-req">*</span></label>
					<select id="oxywait-category" name="category_id" required>
						<option value=""><?php esc_html_e( '— Select —', 'oxywait-for-bookly' ); ?></option>
						<?php foreach ( $categories as $category ) : ?>
							<option value="<?php echo esc_attr( $category->id ); ?>"><?php echo esc_html( $category->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="oxywait-row">
					<label for="oxywait-service"><?php esc_html_e( 'Service', 'oxywait-for-bookly' ); ?> <span class="oxywait-req">*</span></label>
					<select id="oxywait-service" name="service_id" required disabled>
						<option value=""><?php esc_html_e( '— Pick a category first —', 'oxywait-for-bookly' ); ?></option>
					</select>
				</div>

				<div class="oxywait-row">
					<label for="oxywait-staff"><?php esc_html_e( 'Staff member', 'oxywait-for-bookly' ); ?> <span class="oxywait-req">*</span></label>
					<select id="oxywait-staff" name="staff_id" required disabled>
						<option value=""><?php esc_html_e( '— Pick a service first —', 'oxywait-for-bookly' ); ?></option>
					</select>
				</div>

				<div class="oxywait-row oxywait-half">
					<div>
						<label for="oxywait-first"><?php esc_html_e( 'First name', 'oxywait-for-bookly' ); ?> <span class="oxywait-req">*</span></label>
						<input type="text" id="oxywait-first" name="first_name" autocomplete="given-name" required>
					</div>
					<div>
						<label for="oxywait-last"><?php esc_html_e( 'Last name', 'oxywait-for-bookly' ); ?> <span class="oxywait-req">*</span></label>
						<input type="text" id="oxywait-last" name="last_name" autocomplete="family-name" required>
					</div>
				</div>

				<div class="oxywait-row">
					<label for="oxywait-phone"><?php esc_html_e( 'Phone', 'oxywait-for-bookly' ); ?> <span class="oxywait-req">*</span></label>
					<input type="tel" id="oxywait-phone" name="phone" autocomplete="tel" required>
				</div>

				<div class="oxywait-row">
					<label for="oxywait-notes"><?php esc_html_e( 'Notes (optional)', 'oxywait-for-bookly' ); ?></label>
					<textarea id="oxywait-notes" name="notes" rows="3" placeholder="<?php esc_attr_e( 'For example: which days or times would suit you', 'oxywait-for-bookly' ); ?>"></textarea>
				</div>

				<?php // Honeypot: off screen, never shown to a person, ignored by screen readers. ?>
				<div class="oxywait-hp" aria-hidden="true">
					<label><?php esc_html_e( 'Leave this field empty', 'oxywait-for-bookly' ); ?>
						<input type="text" name="oxywait_hp" tabindex="-1" autocomplete="off">
					</label>
				</div>

				<div class="oxywait-row">
					<button type="submit" class="oxywait-submit"><?php esc_html_e( 'Add me to the waiting list', 'oxywait-for-bookly' ); ?></button>
				</div>

				<div class="oxywait-message" id="oxywait-message" role="status" aria-live="polite"></div>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render [oxywait_waitlist].
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts ) {
		if ( ! OxyWait_Bookly::is_available() ) {
			/*
			 * Said plainly, and only where an editor will see it: a visitor
			 * should never meet a plugin's internal problem.
			 */
			if ( ! current_user_can( 'manage_options' ) ) {
				return '';
			}

			return '<p>' . esc_html__( 'OxyWait cannot find Bookly on this site, so the waiting list is not available. Only administrators see this message.', 'oxywait-for-bookly' ) . '</p>';
		}

		wp_enqueue_style( 'oxywait' );
		wp_enqueue_script( 'oxywait' );
		wp_enqueue_script( 'oxywait-inject' );

		$atts = shortcode_atts(
			array(
				'title' => '',
				'intro' => '1',
			),
			$atts,
			'oxywait_waitlist'
		);

		return self::form_html(
			array(
				'title' => $atts['title'],
				'intro' => '0' !== (string) $atts['intro'],
			)
		);
	}
}
