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

// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.SchemaChange -- The plugin's own table, dropped on uninstall: the name is the site prefix plus a literal.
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

/*
 * The counters behind the ceiling on requests. They expire by themselves after
 * ten minutes; they are removed here so that nothing of the plugin is left.
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own transients, removed by prefix: no core API deletes by pattern, and both patterns are bound.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_oxywait_rl_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_oxywait_rl_' ) . '%'
	)
);
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/*
 * What the update check remembers of the product site's last answer. It
 * expires by itself; it is removed here so that nothing of the plugin is left.
 */
delete_transient( 'oxywait_self_update' );
