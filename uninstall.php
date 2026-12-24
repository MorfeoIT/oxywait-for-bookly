<?php
/**
 * Uninstall: drop the table and remove every option.
 *
 * WARNING: this deletes every waiting list request, permanently. Removing the
 * plugin from the Plugins screen with "Delete" runs this file. Updating the
 * plugin by overwriting its files does not.
 *
 * @package OxyWait
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$oxywait_table = $wpdb->prefix . 'oxywait_entries';

// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name, built from the site prefix.
$wpdb->query( "DROP TABLE IF EXISTS {$oxywait_table}" );

/*
 * Every option, not just the two that were easy to remember. A leftover option
 * is invisible: the plugin looks uninstalled and the next install inherits the
 * previous site's settings.
 */
$oxywait_options = array(
	'oxywait_notify_email',
	'oxywait_email_subject',
	'oxywait_inject_enabled',
	'oxywait_intro_text',
	'oxywait_button_label',
	'oxywait_back_label',
	'oxywait_time_selector',
);

foreach ( $oxywait_options as $oxywait_option ) {
	delete_option( $oxywait_option );
}
