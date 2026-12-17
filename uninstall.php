<?php
/**
 * Uninstall: remove plugin settings, the statistics table and page options. WooCommerce orders are never deleted.
 *
 * @package Cartok
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove everything for the current site.
 */
function cartok_uninstall_site() {
	global $wpdb;
	foreach ( array( 'cartok_settings', 'cartok_db_version', 'cartok_db_lock' ) as $opt ) {
		delete_option( $opt );
	}
	delete_post_meta_by_key( '_cartok_override' );
	delete_post_meta_by_key( '_cartok_float' );
	delete_post_meta_by_key( '_cartok_phone' );
	delete_post_meta_by_key( '_cartok_message' );
	wp_clear_scheduled_hook( 'cartok_purge' );
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}cartok_events" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
		switch_to_blog( $site_id );
		cartok_uninstall_site();
		restore_current_blog();
	}
} else {
	cartok_uninstall_site();
}
