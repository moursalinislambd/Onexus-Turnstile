<?php
defined( 'ABSPATH' ) || exit;

/** One schema drives defaults, the settings screens, import/export and uninstall. */
class Onexus_TS_Settings {

	/* Untranslated copies, so early reads don't load translations before "init". */
	const FORM_KEYS = array( 'login', 'register', 'lostpassword', 'comment', 'wc_login', 'wc_register', 'wc_lostpass', 'wc_checkout', 'wc_block', 'cf7', 'elementor', 'wpforms', 'gravity', 'fluent', 'forminator', 'bbpress', 'buddypress', 'um' );
	const DEFAULTS  = array(
		'theme' => 'auto', 'size' => 'normal', 'appearance' => 'always', 'language' => 'auto',
		'skip_logged_in' => 1, 'honeypot' => 1, 'fail_open' => 0, 'behind_cf' => 0, 'limit_attempts' => 0, 'lock_minutes' => 15,
		'allow_roles' => array(), 'disposable' => 0, 'login_alert' => 0, 'disable_xmlrpc' => 0, 'protect_users' => 0, 'log_enabled' => 1, 'log_days' => 30,
	);

	public static function forms() {
		return array(
			'login'        => __( 'WordPress login', 'onexus-turnstile' ),
			'register'     => __( 'WordPress registration', 'onexus-turnstile' ),
			'lostpassword' => __( 'WordPress lost password', 'onexus-turnstile' ),
			'comment'      => __( 'Comments', 'onexus-turnstile' ),
			'wc_login'     => __( 'WooCommerce login', 'onexus-turnstile' ),
			'wc_register'  => __( 'WooCommerce registration', 'onexus-turnstile' ),
			'wc_lostpass'  => __( 'WooCommerce lost password', 'onexus-turnstile' ),
			'wc_checkout'  => __( 'WooCommerce classic checkout', 'onexus-turnstile' ),
			'wc_block'     => __( 'WooCommerce block checkout', 'onexus-turnstile' ),
			'cf7'          => 'Contact Form 7',
			'elementor'    => __( 'Elementor Pro forms', 'onexus-turnstile' ),
			'wpforms'      => 'WPForms',
			'gravity'      => 'Gravity Forms',
			'fluent'       => 'Fluent Forms',
			'forminator'   => 'Forminator',
			'bbpress'      => __( 'bbPress topics and replies', 'onexus-turnstile' ),
			'buddypress'   => __( 'BuddyPress registration', 'onexus-turnstile' ),
			'um'           => __( 'Ultimate Member login, registration and password reset', 'onexus-turnstile' ),
		);
	}

	/** key => array( tab, type, default, label, choices ) */
	public static function schema() {
		return array(
			'site_key'       => array( 'general', 'text', '', __( 'Site Key', 'onexus-turnstile' ) ),
			'secret_key'     => array( 'general', 'password', '', __( 'Secret Key', 'onexus-turnstile' ) ),
			'theme'          => array( 'general', 'select', 'auto', __( 'Theme', 'onexus-turnstile' ), array( 'auto' => 'Auto', 'light' => 'Light', 'dark' => 'Dark' ) ),
			'size'           => array( 'general', 'select', 'normal', __( 'Size', 'onexus-turnstile' ), array( 'normal' => 'Normal', 'flexible' => 'Flexible', 'compact' => 'Compact' ) ),
			'appearance'     => array( 'general', 'select', 'always', __( 'Appearance', 'onexus-turnstile' ), array( 'always' => __( 'Always visible', 'onexus-turnstile' ), 'interaction-only' => __( 'Only when needed', 'onexus-turnstile' ) ) ),
			'language'       => array( 'general', 'select', 'auto', __( 'Widget language', 'onexus-turnstile' ), array( 'auto' => 'Auto', 'bn' => 'বাংলা', 'en' => 'English', 'ar' => 'العربية' ) ),
			'message'        => array( 'general', 'text', '', __( 'Error message', 'onexus-turnstile' ) ),
			'forms'          => array( 'forms', 'forms', null, __( 'Protect these forms', 'onexus-turnstile' ) ),
			'skip_logged_in' => array( 'forms', 'bool', 1, __( 'Skip the comment check for logged-in users', 'onexus-turnstile' ) ),
			'honeypot'       => array( 'security', 'bool', 1, __( 'Honeypot field', 'onexus-turnstile' ) ),
			'fail_open'      => array( 'security', 'bool', 0, __( 'Allow submissions if Cloudflare cannot be reached (less secure)', 'onexus-turnstile' ) ),
			'behind_cf'      => array( 'security', 'bool', 0, __( 'This site is behind the Cloudflare proxy (trust its visitor IP and country headers)', 'onexus-turnstile' ) ),
			'limit_attempts' => array( 'security', 'number', 0, __( 'Failed logins before lockout (0 = off)', 'onexus-turnstile' ) ),
			'lock_minutes'   => array( 'security', 'number', 15, __( 'Lockout minutes', 'onexus-turnstile' ) ),
			'allow_ips'      => array( 'security', 'textarea', '', __( 'Whitelisted IPs or CIDR ranges (one per line)', 'onexus-turnstile' ) ),
			'block_ips'      => array( 'security', 'textarea', '', __( 'Blocked IPs or CIDR ranges (one per line)', 'onexus-turnstile' ) ),
			'block_countries' => array( 'security', 'text', '', __( 'Blocked country codes, e.g. XX,YY (needs Cloudflare proxy)', 'onexus-turnstile' ) ),
			'allow_roles'    => array( 'security', 'roles', array(), __( 'Logged-in roles that skip the check', 'onexus-turnstile' ) ),
			'disposable'     => array( 'security', 'bool', 0, __( 'Block disposable email addresses at registration', 'onexus-turnstile' ) ),
			'disposable_list' => array( 'security', 'textarea', '', __( 'Extra blocked email domains (one per line)', 'onexus-turnstile' ) ),
			'login_alert'    => array( 'security', 'bool', 0, __( 'Email the user after a login from a new IP', 'onexus-turnstile' ) ),
			'login_slug'     => array( 'advanced', 'text', '', __( 'Custom login URL slug (empty = off)', 'onexus-turnstile' ) ),
			'disable_xmlrpc' => array( 'advanced', 'bool', 0, __( 'Disable XML-RPC', 'onexus-turnstile' ) ),
			'protect_users'  => array( 'advanced', 'bool', 0, __( 'Hide the REST user list from visitors', 'onexus-turnstile' ) ),
			'log_enabled'    => array( 'advanced', 'bool', 1, __( 'Keep a log of blocked requests', 'onexus-turnstile' ) ),
			'log_days'       => array( 'advanced', 'number', 30, __( 'Delete log entries after (days)', 'onexus-turnstile' ) ),
		);
	}

	public static function get( $key ) {
		$default = isset( self::DEFAULTS[ $key ] ) ? self::DEFAULTS[ $key ] : '';
		if ( 'forms' === $key ) {
			$v = get_option( 'onexus_turnstile_forms', false );
			return false === $v ? self::FORM_KEYS : (array) $v;
		}
		$v = get_option( "onexus_turnstile_$key", null );
		if ( ( null === $v || '' === $v ) && in_array( $key, array( 'site_key', 'secret_key' ), true ) && is_multisite() ) {
			$v = get_site_option( "onexus_turnstile_network_$key", '' );
		}
		return null === $v ? $default : $v;
	}

	public static function sanitize( $key, $value ) {
		$f = self::schema()[ $key ];
		switch ( $f[1] ) {
			case 'bool':
				return empty( $value ) ? 0 : 1;
			case 'number':
				return min( 100000, absint( $value ) );
			case 'select':
				return isset( $f[4][ $value ] ) ? $value : $f[2];
			case 'forms':
				return array_values( array_intersect( array_keys( self::forms() ), (array) $value ) );
			case 'roles':
				return array_values( array_filter( array_map( 'sanitize_key', (array) $value ) ) );
			case 'textarea':
				return sanitize_textarea_field( (string) $value );
			default:
				$value = sanitize_text_field( (string) $value );
				if ( 'login_slug' === $key ) {
					$value = sanitize_title( $value );
					if ( in_array( $value, array( 'wp-admin', 'wp-login', 'login', 'admin', 'wp-content', 'wp-includes', 'wp-json' ), true ) ) {
						$value = '';
					}
				}
				return $value;
		}
	}
}
