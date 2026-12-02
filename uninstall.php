<?php
/**
 * Pulizia alla disinstallazione: opzioni del plugin (anche le password applicazione salvate).
 *
 * @package lu3g-sync-multisito
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$opzioni = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'lu3g\\_sm\\_%'" );
foreach ( (array) $opzioni as $o ) {
	delete_option( $o );
}
