<?php
defined( 'ABSPATH' ) || exit;

/** Blocked-request log, daily statistics and retention. */
class Onexus_TS_Log {

	const CRON = 'onexus_ts_purge';

	public function __construct() {
		add_action( self::CRON, array( __CLASS__, 'purge' ) );
		add_action( 'init', function () {
			if ( get_option( 'onexus_ts_db' ) !== '1' ) {
				self::install();
			}
		} );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'onexus_ts_log';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( 'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created datetime NOT NULL,
			form varchar(32) NOT NULL,
			ip varchar(45) NOT NULL,
			reason varchar(32) NOT NULL,
			PRIMARY KEY  (id),
			KEY created (created)
		) " . $wpdb->get_charset_collate() . ';' );
		update_option( 'onexus_ts_db', '1' );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
	}

	public static function record( $passed, $form, $ip, $reason ) {
		global $wpdb;
		// Daily counters; small concurrent undercounts are acceptable for a dashboard.
		$stats = (array) get_option( 'onexus_ts_stats', array() );
		$day   = gmdate( 'Y-m-d' );
		if ( ! isset( $stats[ $day ] ) ) {
			$stats[ $day ] = array( 'passed' => 0, 'blocked' => 0 );
			$stats         = array_slice( $stats, -30, 30, true );
		}
		$stats[ $day ][ $passed ? 'passed' : 'blocked' ]++;
		update_option( 'onexus_ts_stats', $stats, false );

		if ( ! $passed && Onexus_TS_Settings::get( 'log_enabled' ) ) {
			$wpdb->insert( self::table(), array(
				'created' => current_time( 'mysql', true ),
				'form'    => substr( $form, 0, 32 ),
				'ip'      => substr( $ip, 0, 45 ),
				'reason'  => substr( $reason, 0, 32 ),
			) );
		}
	}

	public static function totals( $days = 30 ) {
		$out   = array( 'passed' => 0, 'blocked' => 0 );
		$since = gmdate( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		foreach ( (array) get_option( 'onexus_ts_stats', array() ) as $day => $row ) {
			if ( $day >= $since ) {
				$out['passed']  += $row['passed'];
				$out['blocked'] += $row['blocked'];
			}
		}
		return $out;
	}

	public static function rows( $limit = 100 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC LIMIT %d', $limit ), ARRAY_A );
	}

	public static function clear() {
		global $wpdb;
		$wpdb->query( 'DELETE FROM ' . self::table() );
	}

	public static function purge() {
		global $wpdb;
		$days = max( 1, (int) Onexus_TS_Settings::get( 'log_days' ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE created < %s', gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
	}

	public static function csv() {
		$lines = array( 'time_utc,form,ip,reason' );
		foreach ( self::rows( 10000 ) as $r ) {
			$cells = array();
			foreach ( array( $r['created'], $r['form'], $r['ip'], $r['reason'] ) as $c ) {
				// Neutralise spreadsheet formula injection.
				if ( preg_match( '/^[=+\-@]/', $c ) ) {
					$c = "'" . $c;
				}
				$cells[] = '"' . str_replace( '"', '""', $c ) . '"';
			}
			$lines[] = implode( ',', $cells );
		}
		return implode( "\n", $lines ) . "\n";
	}
}
