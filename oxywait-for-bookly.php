<?php
/**
 * Plugin Name: OxyWait – Waiting List for Bookly
 * Plugin URI:  https://oxywp.com/plugins/oxywait-for-bookly/
 * Update URI:  https://oxywp.com/plugins/oxywait-for-bookly/
 * Description: A waiting list for the customers who cannot find a free slot. When Bookly shows no suitable time, a button offers the waiting list: category, service and staff member are read from Bookly, the request is stored and emailed to the staff member who was picked.
 * Version:     1.0.1
 * Author:      Oxysoft
 * Author URI:  https://oxywp.com/
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: oxywait-for-bookly
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * OxyWait is not affiliated with, endorsed by or sponsored by Bookly or its
 * authors. "Bookly" is a trademark of its respective owner and is used here
 * only to say which plugin this one works with.
 *
 * @package OxyWait
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

// Updates come from the product site, because this plugin is not in the
// WordPress.org directory. The file is left out of a build made for the
// directory, where updating from anywhere else is not allowed. It is loaded
// before everything else and whatever the requirements below say: a site
// this version cannot run on is exactly the one that needs the next.
if ( is_readable( __DIR__ . '/self-update.php' ) ) {
	require_once __DIR__ . '/self-update.php';
	\OxyWait\SelfUpdate\register();
}

define( 'OXYWAIT_VERSION', '1.0.1' );
define( 'OXYWAIT_FILE', __FILE__ );
define( 'OXYWAIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'OXYWAIT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Table name without the WordPress prefix.
 *
 * Kept as a constant because uninstall.php has to know it without loading the
 * plugin: if the two ever disagree, uninstalling drops nothing and leaves a
 * table behind forever.
 */
define( 'OXYWAIT_TABLE', 'oxywait_entries' );

require_once OXYWAIT_DIR . 'includes/class-oxywait-db.php';
require_once OXYWAIT_DIR . 'includes/class-oxywait-bookly.php';
require_once OXYWAIT_DIR . 'includes/class-oxywait-ajax.php';
require_once OXYWAIT_DIR . 'includes/class-oxywait-shortcode.php';
require_once OXYWAIT_DIR . 'includes/class-oxywait-admin.php';
require_once OXYWAIT_DIR . 'includes/class-oxywait-mailer.php';

/**
 * The default options, in one place.
 *
 * Activation seeds them and the settings screen falls back to them, so a value
 * never has to be written twice — two copies of a default drift apart, and the
 * one you did not change is the one that ends up on the site.
 *
 * @return array
 */
function oxywait_defaults() {
	return array(
		'oxywait_notify_email'   => get_option( 'admin_email' ),
		'oxywait_email_subject'  => __( 'New waiting list request', 'oxywait-for-bookly' ),
		'oxywait_inject_enabled' => 1,
		'oxywait_intro_text'     => __( 'No suitable date available? Join the waiting list and we will get back to you as soon as a slot that works for you comes up.', 'oxywait-for-bookly' ),
		'oxywait_button_label'   => __( 'Cannot find a suitable date? Join the waiting list', 'oxywait-for-bookly' ),
		'oxywait_back_label'     => __( 'Back', 'oxywait-for-bookly' ),

		/*
		 * The CSS that identifies Bookly's time slots. It is a setting and not a
		 * constant because Bookly's markup changes between versions and themes:
		 * when the button does not appear, this is the one thing to change, and
		 * changing it must not mean editing the plugin.
		 */
		'oxywait_time_selector'  => '.bookly-slot, .bookly-slots, .bookly-columnizer, .bookly-column, .bookly-time-step, .bookly-time-screen',
	);
}

/**
 * Read an option, falling back to the shared default.
 *
 * @param string $name Option name.
 * @return mixed
 */
function oxywait_option( $name ) {
	$defaults = oxywait_defaults();
	$default  = isset( $defaults[ $name ] ) ? $defaults[ $name ] : '';
	$value    = get_option( $name, $default );

	// An option emptied by hand should not blank the screen it feeds.
	return ( '' === $value || null === $value ) ? $default : $value;
}

/**
 * Activation: create the table and seed the options that are missing.
 */
function oxywait_activate() {
	OxyWait_DB::create_table();

	foreach ( oxywait_defaults() as $name => $value ) {
		if ( false === get_option( $name ) ) {
			update_option( $name, $value );
		}
	}
}
register_activation_hook( __FILE__, 'oxywait_activate' );

/**
 * Boot the components.
 */
function oxywait_init() {
	load_plugin_textdomain( 'oxywait-for-bookly', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	new OxyWait_Shortcode();
	new OxyWait_Ajax();

	if ( is_admin() ) {
		new OxyWait_Admin();
	}
}
add_action( 'plugins_loaded', 'oxywait_init' );
