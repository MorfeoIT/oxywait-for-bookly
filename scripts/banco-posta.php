<?php
/**
 * Plugin Name: Banco OxyWait: posta trattenuta (solo sul banco)
 * Description: Nessuna email esce dal banco. Quelle che WordPress vorrebbe mandare finiscono in un file, una riga JSON ciascuna, dove la prova le legge.
 *
 * Si copia in wp-content/mu-plugins/ del sito di prova. Mai su un sito vero.
 *
 * @package OxyWait
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'pre_wp_mail',
	static function ( $esito, $posta ) {
		$dir = '/home/webtest/tmp/banco-oxywait';

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Banco di prova.
		file_put_contents(
			$dir . '/posta.log',
			wp_json_encode(
				array(
					'a'       => $posta['to'],
					'oggetto' => $posta['subject'],
					'testo'   => $posta['message'],
				)
			) . "\n",
			FILE_APPEND | LOCK_EX
		);

		return true;
	},
	10,
	2
);
