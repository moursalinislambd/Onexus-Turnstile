<?php
defined( 'ABSPATH' ) || exit;

/** Widget markup, assets and the single verification gate. */
class Onexus_Turnstile {

	const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

	private $results = array();

	public function get( $key ) {
		return Onexus_TS_Settings::get( $key );
	}

	public function site_key() {
		return defined( 'ONEXUS_TURNSTILE_SITE_KEY' ) ? ONEXUS_TURNSTILE_SITE_KEY : $this->get( 'site_key' );
	}

	public function secret_key() {
		return defined( 'ONEXUS_TURNSTILE_SECRET_KEY' ) ? ONEXUS_TURNSTILE_SECRET_KEY : $this->get( 'secret_key' );
	}

	public function is_disabled() {
		return ( defined( 'ONEXUS_TURNSTILE_DISABLE' ) && ONEXUS_TURNSTILE_DISABLE ) || get_option( 'onexus_ts_disabled' );
	}

	public function is_ready() {
		return ! $this->is_disabled() && $this->site_key() && $this->secret_key();
	}

	public function enabled( $form ) {
		return $this->is_ready() && in_array( $form, $this->get( 'forms' ), true );
	}

	public function message() {
		$custom = $this->get( 'message' );
		return $custom ? $custom : __( 'Please complete the security check and try again.', 'onexus-turnstile' );
	}

	public function ip() {
		$key = $this->get( 'behind_cf' ) && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? 'HTTP_CF_CONNECTING_IP' : 'REMOTE_ADDR';
		$ip  = isset( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	public static function ip_in_list( $ip, $list ) {
		$bin = $ip ? inet_pton( $ip ) : false;
		if ( false === $bin ) {
			return false;
		}
		foreach ( preg_split( '/[\s,]+/', (string) $list, -1, PREG_SPLIT_NO_EMPTY ) as $entry ) {
			$parts = explode( '/', $entry, 2 );
			$net   = filter_var( $parts[0], FILTER_VALIDATE_IP ) ? inet_pton( $parts[0] ) : false;
			if ( false === $net || strlen( $net ) !== strlen( $bin ) ) {
				continue;
			}
			$max  = strlen( $net ) * 8;
			$bits = isset( $parts[1] ) ? $parts[1] : (string) $max;
			if ( ! ctype_digit( $bits ) || $bits > $max ) {
				continue;
			}
			$bytes = intdiv( (int) $bits, 8 );
			$rest  = (int) $bits % 8;
			if ( substr( $net, 0, $bytes ) !== substr( $bin, 0, $bytes ) ) {
				continue;
			}
			$mask = $rest ? 0xFF << ( 8 - $rest ) & 0xFF : 0;
			if ( ! $rest || ( ord( $net[ $bytes ] ) & $mask ) === ( ord( $bin[ $bytes ] ) & $mask ) ) {
				return true;
			}
		}
		return false;
	}

	/** Whitelisted visitors see no widget and are not checked. */
	public function bypass( $form ) {
		$skip = self::ip_in_list( $this->ip(), $this->get( 'allow_ips' ) );
		if ( ! $skip && function_exists( 'is_user_logged_in' ) && is_user_logged_in() ) {
			$skip = (bool) array_intersect( (array) wp_get_current_user()->roles, (array) $this->get( 'allow_roles' ) );
		}
		return (bool) apply_filters( 'onexus_turnstile_bypass', $skip, $form );
	}

	private function deny_reason() {
		if ( self::ip_in_list( $this->ip(), $this->get( 'block_ips' ) ) ) {
			return 'blocked-ip';
		}
		if ( $this->get( 'behind_cf' ) && ! empty( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) {
			$country = strtoupper( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) );
			$list    = preg_split( '/[\s,]+/', strtoupper( $this->get( 'block_countries' ) ), -1, PREG_SPLIT_NO_EMPTY );
			if ( in_array( $country, $list, true ) ) {
				return 'blocked-country';
			}
		}
		return '';
	}

	public function widget( $form ) {
		if ( ! $this->is_ready() || $this->bypass( $form ) ) {
			return '';
		}
		$this->enqueue();
		$trap = $this->get( 'honeypot' )
			? '<div class="onexus-hp" aria-hidden="true"><input type="text" name="onexus_hp" value="" tabindex="-1" autocomplete="off"></div>'
			: '';
		return sprintf(
			'<div class="onexus-turnstile" data-action="%s"></div>%s<noscript>%s</noscript>',
			esc_attr( $form ),
			$trap,
			esc_html__( 'Please enable JavaScript to pass the security check.', 'onexus-turnstile' )
		);
	}

	public function enqueue() {
		if ( wp_script_is( 'onexus-turnstile', 'enqueued' ) ) {
			return;
		}
		$url = plugin_dir_url( ONEXUS_TS_FILE );
		wp_enqueue_style( 'onexus-turnstile', $url . 'assets/css/onexus-turnstile.css', array(), ONEXUS_TS_VERSION );
		wp_enqueue_script( 'onexus-turnstile', $url . 'assets/js/onexus-turnstile.js', array(), ONEXUS_TS_VERSION, true );
		wp_localize_script( 'onexus-turnstile', 'onexusTurnstile', array(
			'sitekey'    => $this->site_key(),
			'theme'      => $this->get( 'theme' ),
			'size'       => $this->get( 'size' ),
			'appearance' => $this->get( 'appearance' ),
			'language'   => $this->get( 'language' ),
			'block'      => $this->enabled( 'wc_block' ) && ! $this->bypass( 'wc_block' ),
		) );
		wp_enqueue_script(
			'cf-turnstile',
			'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onexusTurnstileLoad',
			array( 'onexus-turnstile' ),
			null,
			true
		);
	}

	/**
	 * @param string     $form Form key, also used as the Turnstile action.
	 * @param array|null $data Submitted fields, when a plugin does not post them in $_POST.
	 */
	public function verify( $form, $data = null ) {
		if ( $this->bypass( $form ) ) {
			return true;
		}
		$data  = null === $data ? wp_unslash( $_POST ) : $data;
		$token = isset( $data['cf-turnstile-response'] ) && is_string( $data['cf-turnstile-response'] )
			? sanitize_text_field( $data['cf-turnstile-response'] ) : '';
		$key   = $form . '|' . $token;
		if ( isset( $this->results[ $key ] ) ) {
			return $this->results[ $key ];
		}

		$reason = $this->deny_reason();
		if ( ! $reason && $this->get( 'honeypot' ) && ! empty( $data['onexus_hp'] ) ) {
			$reason = 'honeypot';
		}
		if ( ! $reason && ( '' === $token || strlen( $token ) > 2048 ) ) {
			$reason = 'no-token';
		}
		if ( ! $reason ) {
			$reason = $this->ask_cloudflare( $token, $form );
		}

		$ok = (bool) apply_filters( 'onexus_turnstile_result', '' === $reason, $form, $reason );
		Onexus_TS_Log::record( $ok, $form, $this->ip(), $reason ? $reason : 'filter' );
		do_action( 'onexus_turnstile_checked', $ok, $form, $reason );
		return $this->results[ $key ] = $ok;
	}

	/** @return string Empty when accepted, otherwise the reason. */
	private function ask_cloudflare( $token, $form ) {
		$body = array( 'secret' => $this->secret_key(), 'response' => $token );
		if ( $this->ip() ) {
			$body['remoteip'] = $this->ip();
		}
		$response = wp_remote_post( self::VERIFY_URL, array( 'body' => $body, 'timeout' => 8 ) );
		$data     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || ! isset( $data['success'] ) ) {
			return $this->get( 'fail_open' ) ? '' : 'unreachable';
		}
		if ( true !== $data['success'] ) {
			return 'rejected';
		}
		return ! empty( $data['action'] ) && $data['action'] !== $form ? 'wrong-form' : '';
	}
}
