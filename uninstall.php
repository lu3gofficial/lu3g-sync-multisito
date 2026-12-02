<?php
/**
 * Pulizia alla disinstallazione: opzioni del plugin (anche le password applicazione salvate).
 *
 * @package lu3g-sync-multisito
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// Tabella del registro modifiche (su un multisite: una per sottosito).
$siti = is_multisite() ? get_sites( array( 'fields' => 'ids', 'number' => 1000 ) ) : array( 0 );
foreach ( $siti as $blog_id ) {
	if ( $blog_id ) {
		switch_to_blog( $blog_id );
	}
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}lu3g_sm_registro" ); // phpcs:ignore WordPress.DB
	delete_option( 'lu3g_sm_db' );
	if ( $blog_id ) {
		restore_current_blog();
	}
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$opzioni = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'lu3g\\_sm\\_%'" );
foreach ( (array) $opzioni as $o ) {
	delete_option( $o );
}
