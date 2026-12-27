<?php
/**
 * Plugin Name: Onexus Turnstile
 * Plugin URI: https://github.com/moursalinislambd/Onexus-Turnstile/
 * Description: Cloudflare Turnstile protection and login security for WordPress and popular form plugins.
 * Version: 3.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Moursalin Islam (OnexusDev)
 * Author URI: https://onexusdev.xyz/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: onexus-turnstile
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'ONEXUS_TS_VERSION', '3.1.0' );
define( 'ONEXUS_TS_FILE', __FILE__ );

foreach ( array( 'settings', 'log', 'turnstile', 'forms', 'integrations', 'security', 'extras', 'admin' ) as $onexus_ts_part ) {
	require_once __DIR__ . "/includes/class-$onexus_ts_part.php";
}

register_activation_hook( __FILE__, array( 'Onexus_TS_Log', 'install' ) );
register_deactivation_hook( __FILE__, array( 'Onexus_TS_Log', 'deactivate' ) );

add_action( 'plugins_loaded', function () {
	$core = new Onexus_Turnstile();
	$GLOBALS['onexus_turnstile'] = $core;
	new Onexus_TS_Security( $core );
	new Onexus_TS_Forms( $core );
	new Onexus_TS_Integrations( $core );
	new Onexus_TS_Extras( $core );
	new Onexus_TS_Log();
	if ( is_admin() ) {
		new Onexus_TS_Admin( $core );
	}
} );

add_action( 'init', function () {
	load_plugin_textdomain( 'onexus-turnstile', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}, 1 );

/**
 * Verify the Turnstile response of the current request, for custom forms.
 * Pair it with the [onexus_turnstile form="name"] shortcode.
 */
function onexus_turnstile_verify( $form = 'custom' ) {
	$core = isset( $GLOBALS['onexus_turnstile'] ) ? $GLOBALS['onexus_turnstile'] : null;
	return ! $core || ! $core->is_ready() || $core->verify( $form );
}
