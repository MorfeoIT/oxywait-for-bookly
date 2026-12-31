<?php
/**
 * Everything this plugin reads out of Bookly.
 *
 * Bookly's own tables:
 *  - {prefix}bookly_categories      (id, name, position)
 *  - {prefix}bookly_services        (id, category_id, title, position, ...)
 *  - {prefix}bookly_staff           (id, full_name, email, phone, position, ...)
 *  - {prefix}bookly_staff_services  (staff_id, service_id, ...)
 *
 * Read only, and nothing else: OxyWait never writes into Bookly. It is the
 * whole reason installing it is a safe thing to do on a booking site that is
 * already taking real appointments.
 *
 * @package OxyWait
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only access to the Bookly tables.
 */
class OxyWait_Bookly {

	/**
	 * Is Bookly installed?
	 *
	 * @return bool
	 */
	public static function is_available() {
		global $wpdb;

		$table = $wpdb->prefix . 'bookly_services';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) )
		);
	}

	/**
	 * The categories, in Bookly's own order.
	 *
	 * @return array
	 */
	public static function get_categories() {
		global $wpdb;
		$table = $wpdb->prefix . 'bookly_categories';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
		return $wpdb->get_results( "SELECT id, name FROM {$table} ORDER BY position ASC, name ASC" );
	}

	/**
	 * The services, optionally of one category.
	 *
	 * @param int $category_id Category id (0 = all).
	 * @return array
	 */
	public static function get_services( $category_id = 0 ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bookly_services';

		if ( $category_id > 0 ) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, title FROM {$table} WHERE category_id = %d ORDER BY position ASC, title ASC",
					$category_id
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
		return $wpdb->get_results( "SELECT id, title FROM {$table} ORDER BY position ASC, title ASC" );
	}

	/**
	 * The staff members, optionally the ones who provide one service.
	 *
	 * @param int $service_id Service id (0 = all).
	 * @return array
	 */
	public static function get_staff( $service_id = 0 ) {
		global $wpdb;
		$staff         = $wpdb->prefix . 'bookly_staff';
		$staff_service = $wpdb->prefix . 'bookly_staff_services';

		if ( $service_id > 0 ) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT s.id, s.full_name
					 FROM {$staff} s
					 INNER JOIN {$staff_service} ss ON ss.staff_id = s.id
					 WHERE ss.service_id = %d
					 ORDER BY s.position ASC, s.full_name ASC",
					$service_id
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
		return $wpdb->get_results( "SELECT id, full_name FROM {$staff} ORDER BY position ASC, full_name ASC" );
	}

	/**
	 * Category name from its id.
	 *
	 * @param int $id Category id.
	 * @return string
	 */
	public static function category_name( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bookly_categories';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$table} WHERE id = %d", $id ) );
	}

	/**
	 * Service title from its id.
	 *
	 * @param int $id Service id.
	 * @return string
	 */
	public static function service_name( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bookly_services';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT title FROM {$table} WHERE id = %d", $id ) );
	}

	/**
	 * Staff name from its id.
	 *
	 * @param int $id Staff id.
	 * @return string
	 */
	public static function staff_name( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bookly_staff';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT full_name FROM {$table} WHERE id = %d", $id ) );
	}

	/**
	 * Staff email from its id. Empty when Bookly has none for that person.
	 *
	 * @param int $id Staff id.
	 * @return string
	 */
	public static function staff_email( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bookly_staff';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bookly's own tables, read directly because Bookly has no API for them: the name is the site prefix plus a literal, and every id is bound with %d.
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT email FROM {$table} WHERE id = %d", $id ) );
	}
}
