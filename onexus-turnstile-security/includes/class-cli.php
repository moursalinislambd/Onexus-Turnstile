<?php
defined( 'ABSPATH' ) || exit;

/** Manage Onexus Turnstile. */
class Onexus_TS_CLI {

	private $ts;

	public function __construct( Onexus_Turnstile $ts ) {
		$this->ts = $ts;
	}

	/** Show whether protection is active. */
	public function status() {
		WP_CLI::line( 'protection: ' . ( $this->ts->is_ready() ? 'active' : 'inactive' ) );
		WP_CLI::line( 'forms: ' . implode( ',', $this->ts->get( 'forms' ) ) );
		$t = Onexus_TS_Log::totals();
		WP_CLI::line( "last 30 days: {$t['passed']} passed, {$t['blocked']} blocked" );
	}

	/** Turn protection and security features back on. */
	public function enable() {
		delete_option( 'onexus_ts_disabled' );
		WP_CLI::success( 'Enabled.' );
	}

	/** Emergency switch: turn everything off. */
	public function disable() {
		update_option( 'onexus_ts_disabled', 1 );
		WP_CLI::success( 'Disabled.' );
	}

	/**
	 * Change a setting.
	 *
	 * ## OPTIONS
	 *
	 * <key>
	 * : Setting name, e.g. theme or login_slug.
	 *
	 * <value>
	 * : New value. Comma-separated for forms and allow_roles.
	 */
	public function set( $args ) {
		list( $key, $value ) = $args;
		$schema = Onexus_TS_Settings::schema();
		if ( ! isset( $schema[ $key ] ) ) {
			WP_CLI::error( 'Unknown setting.' );
		}
		if ( in_array( $schema[ $key ][1], array( 'forms', 'roles' ), true ) ) {
			$value = explode( ',', $value );
		}
		update_option( "onexus_turnstile_$key", Onexus_TS_Settings::sanitize( $key, $value ) );
		WP_CLI::success( 'Saved.' );
	}

	/** Print the blocked-request log as CSV. */
	public function log() {
		WP_CLI::line( trim( Onexus_TS_Log::csv() ) );
	}

	/** Print settings as JSON (without the secret key). */
	public function export() {
		WP_CLI::line( wp_json_encode( Onexus_TS_Admin::export_data() ) );
	}
}
