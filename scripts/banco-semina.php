<?php
/**
 * Mette in Bookly il minimo che serve a OxyWait: una categoria, un servizio e
 * una persona dello staff con la sua email. Da lanciare con
 * `wp eval-file scripts/banco-semina.php` sul sito di prova.
 *
 * @package OxyWait
 */

global $wpdb;

$p = $wpdb->prefix . 'bookly_';

// phpcs:disable WordPress.DB -- Banco di prova.
if ( 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}categories" ) ) {
	$wpdb->insert(
		$p . 'categories',
		array(
			'name'     => 'Visite',
			'position' => 1,
		)
	);
	$categoria = (int) $wpdb->insert_id;

	$wpdb->insert(
		$p . 'services',
		array(
			'category_id' => $categoria,
			'title'       => 'Prima visita',
			'duration'    => 1800,
			'price'       => 50,
			'position'    => 1,
		)
	);
	$servizio = (int) $wpdb->insert_id;

	$wpdb->insert(
		$p . 'staff',
		array(
			'full_name' => 'Operatore di prova',
			'email'     => 'staff@test.44123.it',
			'position'  => 1,
		)
	);
	$persona = (int) $wpdb->insert_id;

	$wpdb->insert(
		$p . 'staff_services',
		array(
			'staff_id'   => $persona,
			'service_id' => $servizio,
			'price'      => 50,
		)
	);
}

echo wp_json_encode(
	array(
		'categoria' => (int) $wpdb->get_var( "SELECT id FROM {$p}categories ORDER BY id LIMIT 1" ),
		'servizio'  => (int) $wpdb->get_var( "SELECT id FROM {$p}services ORDER BY id LIMIT 1" ),
		'persona'   => (int) $wpdb->get_var( "SELECT id FROM {$p}staff ORDER BY id LIMIT 1" ),
		'legami'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}staff_services" ),
		'errore'    => (string) $wpdb->last_error,
	)
) . "\n";
