<?php
defined( 'ABSPATH' ) || exit;

/** Login limits, custom login URL, XML-RPC/REST hardening, email checks and alerts. */
class Onexus_TS_Security {

	const DOMAINS = 'mailinator.com guerrillamail.com 10minutemail.com tempmail.com temp-mail.org yopmail.com throwawaymail.com getnada.com trashmail.com sharklasers.com maildrop.cc dispostable.com fakeinbox.com mintemail.com mohmal.com emailondeck.com';

	private $ts;

	public function __construct( Onexus_Turnstile $ts ) {
		$this->ts = $ts;
		if ( $ts->is_disabled() ) {
			return;
		}

		if ( $ts->get( 'limit_attempts' ) ) {
			add_filter( 'authenticate', array( $this, 'locked' ), 99 );
			add_action( 'wp_login_failed', array( $this, 'failed' ), 10, 2 );
			add_action( 'wp_login', function () { delete_transient( $this->key() ); } );
		}
		if ( $ts->get( 'disposable' ) ) {
			add_filter( 'registration_errors', function ( $errors, $login, $email ) { return $this->check_email( $errors, $email ); }, 20, 3 );
			add_filter( 'woocommerce_registration_errors', function ( $errors, $login, $email ) { return $this->check_email( $errors, $email ); }, 20, 3 );
			add_action( 'bp_signup_validate', array( $this, 'buddypress_email' ), 20 );
			add_action( 'um_submit_form_errors_hook', array( $this, 'um_email' ), 20, 2 );
		}
		if ( $ts->get( 'login_alert' ) ) {
			add_action( 'wp_login', array( $this, 'alert' ), 10, 2 );
		}
		if ( $ts->get( 'disable_xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_action( 'init', function () {
				if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
					status_header( 403 );
					exit( 'XML-RPC is disabled.' );
				}
			} );
		}
		if ( $ts->get( 'protect_users' ) ) {
			add_filter( 'rest_endpoints', function ( $routes ) {
				if ( ! is_user_logged_in() ) {
					unset( $routes['/wp/v2/users'], $routes['/wp/v2/users/(?P<id>[\d]+)'] );
				}
				return $routes;
			} );
		}
		if ( $ts->get( 'login_slug' ) ) {
			add_filter( 'site_url', array( $this, 'rewrite_login' ) );
			add_filter( 'network_site_url', array( $this, 'rewrite_login' ) );
			add_filter( 'wp_redirect', array( $this, 'rewrite_login' ) );
			add_action( 'wp_loaded', array( $this, 'route_login' ), 1 );
		}
	}

	private function key() {
		return 'onexus_ts_fail_' . md5( $this->ts->ip() );
	}

	public function locked( $user ) {
		if ( ! $this->ts->bypass( 'login' ) && get_transient( $this->key() ) >= $this->ts->get( 'limit_attempts' ) ) {
			return new WP_Error( 'onexus_locked', __( 'Too many failed logins. Please try again later.', 'onexus-turnstile' ) );
		}
		return $user;
	}

	public function failed( $username, $error = null ) {
		// Attempts made while locked out don't extend the lockout.
		if ( is_wp_error( $error ) && 'onexus_locked' === $error->get_error_code() ) {
			return;
		}
		set_transient( $this->key(), (int) get_transient( $this->key() ) + 1, max( 1, (int) $this->ts->get( 'lock_minutes' ) ) * MINUTE_IN_SECONDS );
	}

	public function is_disposable( $email ) {
		$domain = strtolower( (string) substr( strrchr( (string) $email, '@' ), 1 ) );
		$list   = preg_split( '/[\s,]+/', strtolower( self::DOMAINS . ' ' . $this->ts->get( 'disposable_list' ) ), -1, PREG_SPLIT_NO_EMPTY );
		foreach ( $list as $bad ) {
			if ( $domain === $bad || substr( $domain, -strlen( $bad ) - 1 ) === ".$bad" ) {
				return true;
			}
		}
		return false;
	}

	private function email_message() {
		return __( 'Disposable email addresses are not allowed.', 'onexus-turnstile' );
	}

	public function check_email( $errors, $email ) {
		if ( $this->is_disposable( $email ) ) {
			$errors->add( 'onexus_disposable', $this->email_message() );
		}
		return $errors;
	}

	public function buddypress_email() {
		if ( isset( $_POST['signup_email'] ) && $this->is_disposable( sanitize_email( wp_unslash( $_POST['signup_email'] ) ) ) ) {
			buddypress()->signup->errors['signup_email'] = $this->email_message();
		}
	}

	public function um_email( $post, $form ) {
		if ( isset( $form['mode'], $post['user_email'] ) && 'register' === $form['mode'] && $this->is_disposable( $post['user_email'] ) ) {
			UM()->form()->add_error( 'user_email', $this->email_message() );
		}
	}

	public function alert( $login, $user ) {
		$ip    = $this->ts->ip();
		$known = (array) get_user_meta( $user->ID, 'onexus_ts_ips', true );
		$known = array_filter( $known );
		if ( ! $ip || in_array( $ip, $known, true ) ) {
			return;
		}
		if ( $known ) {
			wp_mail(
				$user->user_email,
				/* translators: %s: site name */
				sprintf( __( 'New login to your account on %s', 'onexus-turnstile' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
				/* translators: 1: username, 2: IP address */
				sprintf( __( 'The account %1$s was just used to log in from a new IP address: %2$s. If this was not you, change your password now.', 'onexus-turnstile' ), $login, $ip )
			);
		}
		$known[] = $ip;
		update_user_meta( $user->ID, 'onexus_ts_ips', array_slice( $known, -10 ) );
	}

	public function login_address() {
		$slug = $this->ts->get( 'login_slug' );
		return get_option( 'permalink_structure' ) ? home_url( "/$slug/" ) : home_url( "/?$slug" );
	}

	public function rewrite_login( $url ) {
		if ( false === strpos( $url, 'wp-login.php' ) ) {
			return $url;
		}
		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		$new   = $this->login_address();
		return $query ? $new . ( false === strpos( $new, '?' ) ? '?' : '&' ) . $query : $new;
	}

	public function route_login() {
		$slug = $this->ts->get( 'login_slug' );
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
		$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( $home && 0 === strpos( $path, $home ) ) {
			$path = trim( substr( $path, strlen( $home ) ), '/' );
		}

		if ( $path === $slug || ( '' === $path && isset( $_GET[ $slug ] ) ) ) {
			global $pagenow, $error, $interim_login, $action, $user_login, $errors, $user;
			$pagenow = 'wp-login.php';
			require ABSPATH . 'wp-login.php';
			exit;
		}

		$direct = isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow']
			&& ! ( isset( $_GET['action'] ) && 'postpass' === $_GET['action'] );
		$admin  = is_admin() && ! is_user_logged_in() && ! wp_doing_ajax()
			&& ! ( isset( $GLOBALS['pagenow'] ) && 'admin-post.php' === $GLOBALS['pagenow'] );
		if ( $direct || $admin ) {
			wp_die( esc_html__( 'Page not found.', 'onexus-turnstile' ), '', array( 'response' => 404 ) );
		}
	}
}
