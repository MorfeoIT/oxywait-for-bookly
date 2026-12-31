<?php
/**
 * The waiting list table.
 *
 * @package OxyWait
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the waiting list requests.
 */
class OxyWait_DB {

	/**
	 * Full table name, with the site prefix.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . OXYWAIT_TABLE;
	}

	/**
	 * Create the table on activation.
	 *
	 * The category, service and staff names are stored next to their ids on
	 * purpose. Bookly lets you rename or delete a service, and a request that
	 * only kept the id would turn into a row nobody can read months later.
	 */
	public static function create_table() {
		global $wpdb;

		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			category_id BIGINT(20) UNSIGNED DEFAULT NULL,
			category_name VARCHAR(255) DEFAULT NULL,
			service_id BIGINT(20) UNSIGNED DEFAULT NULL,
			service_name VARCHAR(255) DEFAULT NULL,
			staff_id BIGINT(20) UNSIGNED DEFAULT NULL,
			staff_name VARCHAR(255) DEFAULT NULL,
			first_name VARCHAR(255) NOT NULL,
			last_name VARCHAR(255) NOT NULL,
			phone VARCHAR(50) NOT NULL,
			notes TEXT DEFAULT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Store a request.
	 *
	 * @param array $data Already sanitised values.
	 * @return int|false Inserted id, or false.
	 */
	public static function insert( $data ) {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery -- The plugin's own table, which no core API reaches: the name is the site prefix plus a constant, and every value is bound.
		$ok = $wpdb->insert(
			self::table_name(),
			array(
				'category_id'   => $data['category_id'],
				'category_name' => $data['category_name'],
				'service_id'    => $data['service_id'],
				'service_name'  => $data['service_name'],
				'staff_id'      => $data['staff_id'],
				'staff_name'    => $data['staff_name'],
				'first_name'    => $data['first_name'],
				'last_name'     => $data['last_name'],
				'phone'         => $data['phone'],
				'notes'         => $data['notes'],
				'status'        => 'new',
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery

		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Every request, newest first.
	 *
	 * @param string $status Optional status filter.
	 * @return array
	 */
	public static function get_all( $status = '' ) {
		global $wpdb;
		$table = self::table_name();

		if ( $status ) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table, which no core API reaches: the name is the site prefix plus a constant, and every value is bound.
			return $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC", $status )
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table, which no core API reaches: the name is the site prefix plus a constant, and every value is bound.
		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC" );
	}

	/**
	 * Change the status of a request.
	 *
	 * @param int    $id     Row id.
	 * @param string $status New status.
	 * @return int|false
	 */
	public static function update_status( $id, $status ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table, which no core API reaches: the name is the site prefix plus a constant, and every value is bound.
		return $wpdb->update(
			self::table_name(),
			array( 'status' => $status ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Delete a request.
	 *
	 * @param int $id Row id.
	 * @return int|false
	 */
	public static function delete( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table, which no core API reaches: the name is the site prefix plus a constant, and every value is bound.
		return $wpdb->delete( self::table_name(), array( 'id' => $id ), array( '%d' ) );
	}
}
