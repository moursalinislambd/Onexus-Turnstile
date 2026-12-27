<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-settings.php';

function onexus_ts_uninstall_site() {
	global $wpdb;
	foreach ( array_keys( Onexus_TS_Settings::schema() ) as $key ) {
		delete_option( "onexus_turnstile_$key" );
	}
	foreach ( array( 'onexus_ts_db', 'onexus_ts_stats', 'onexus_ts_disabled' ) as $option ) {
		delete_option( $option );
	}
	delete_metadata( 'user', 0, 'onexus_ts_ips', '', true );
	wp_clear_scheduled_hook( 'onexus_ts_purge' );
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}onexus_ts_log" );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $onexus_ts_site ) {
		switch_to_blog( $onexus_ts_site );
		onexus_ts_uninstall_site();
		restore_current_blog();
	}
	delete_site_option( 'onexus_turnstile_network_site_key' );
	delete_site_option( 'onexus_turnstile_network_secret_key' );
} else {
	onexus_ts_uninstall_site();
}
