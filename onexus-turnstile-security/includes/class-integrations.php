<?php
defined( 'ABSPATH' ) || exit;

/** Third-party plugins. Each hook only fires when its plugin is active. */
class Onexus_TS_Integrations {

	private $ts;

	public function __construct( Onexus_Turnstile $ts ) {
		$this->ts = $ts;

		if ( $ts->enabled( 'wc_block' ) ) {
			if ( did_action( 'woocommerce_blocks_loaded' ) ) {
				$this->register_block_data();
			} else {
				add_action( 'woocommerce_blocks_loaded', array( $this, 'register_block_data' ) );
			}
			add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'block_checkout' ), 10, 2 );
			add_action( 'wp_enqueue_scripts', function () {
				if ( function_exists( 'is_checkout' ) && is_checkout() && ! $this->ts->bypass( 'wc_block' ) ) {
					$this->ts->enqueue();
				}
			} );
		}

		if ( $ts->enabled( 'wpforms' ) ) {
			add_action( 'wpforms_display_submit_before', function () { $this->show( 'wpforms' ); } );
			add_action( 'wpforms_process', array( $this, 'wpforms' ), 10, 3 );
		}

		if ( $ts->enabled( 'gravity' ) ) {
			add_filter( 'gform_submit_button', function ( $button ) { return $this->ts->widget( 'gravity' ) . $button; } );
			add_filter( 'gform_validation', array( $this, 'gravity' ) );
		}

		if ( $ts->enabled( 'fluent' ) ) {
			add_action( 'fluentform/render_item_submit_button', function () { $this->show( 'fluent' ); }, 5 );
			add_filter( 'fluentform/validation_errors', array( $this, 'fluent' ) );
		}

		if ( $ts->enabled( 'forminator' ) ) {
			add_filter( 'forminator_render_form_submit_markup', function ( $html ) { return $this->ts->widget( 'forminator' ) . $html; } );
			add_filter( 'forminator_custom_form_submit_errors', array( $this, 'forminator' ) );
		}

		if ( $ts->enabled( 'bbpress' ) ) {
			foreach ( array( 'topic', 'reply' ) as $type ) {
				add_action( "bbp_theme_before_{$type}_form_submit_wrapper", function () { $this->show( 'bbpress' ); } );
				add_action( "bbp_new_{$type}_pre_extras", array( $this, 'bbpress' ) );
			}
		}

		if ( $ts->enabled( 'buddypress' ) ) {
			add_action( 'bp_before_registration_submit_buttons', array( $this, 'buddypress_widget' ) );
			add_action( 'bp_signup_validate', array( $this, 'buddypress' ) );
		}

		if ( $ts->enabled( 'um' ) ) {
			add_action( 'um_after_form_fields', function ( $args ) {
				if ( isset( $args['mode'] ) && in_array( $args['mode'], array( 'login', 'register' ), true ) ) {
					$this->show( 'um' );
				}
			} );
			add_action( 'um_after_password_reset_fields', function () { $this->show( 'um' ); } );
			add_action( 'um_submit_form_errors_hook', function ( $post, $form ) {
				if ( isset( $form['mode'] ) && in_array( $form['mode'], array( 'login', 'register' ), true ) ) {
					$this->um();
				}
			}, 20, 2 );
			add_action( 'um_reset_password_errors_hook', array( $this, 'um' ), 20 );
		}
	}

	private function show( $form ) {
		echo $this->ts->widget( $form ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in widget().
	}

	public function register_block_data() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data( array(
			'endpoint'        => 'checkout',
			'namespace'       => 'onexus-turnstile',
			'schema_callback' => function () {
				$field = array( 'type' => 'string', 'context' => array( 'view', 'edit' ), 'optional' => true );
				return array( 'token' => $field, 'hp' => $field );
			},
		) );
	}

	public function block_checkout( $order, $request ) {
		if ( 'POST' !== $request->get_method() ) {
			return;
		}
		$ext  = $request->get_param( 'extensions' );
		$data = isset( $ext['onexus-turnstile'] ) ? (array) $ext['onexus-turnstile'] : array();
		$ok   = $this->ts->verify( 'wc_block', array(
			'cf-turnstile-response' => isset( $data['token'] ) ? $data['token'] : '',
			'onexus_hp'             => isset( $data['hp'] ) ? $data['hp'] : '',
		) );
		if ( ! $ok ) {
			$class = 'Automattic\WooCommerce\StoreApi\Exceptions\RouteException';
			throw new $class( 'onexus_turnstile', esc_html( $this->ts->message() ), 403 );
		}
	}

	public function wpforms( $fields, $entry, $form_data ) {
		if ( ! $this->ts->verify( 'wpforms' ) ) {
			$process = method_exists( wpforms(), 'obj' ) ? wpforms()->obj( 'process' ) : wpforms()->process;
			$process->errors[ $form_data['id'] ]['header'] = $this->ts->message();
		}
	}

	public function gravity( $result ) {
		$id = isset( $result['form']['id'] ) ? (int) $result['form']['id'] : 0;
		// Skip API submissions and the earlier pages of a multi-page form.
		if ( ! isset( $_POST['gform_submit'] ) || ! empty( $_POST[ "gform_target_page_number_$id" ] ) ) {
			return $result;
		}
		if ( ! $this->ts->verify( 'gravity' ) ) {
			$result['is_valid'] = false;
			add_filter( 'gform_validation_message', function () {
				return '<div class="validation_error">' . esc_html( $this->ts->message() ) . '</div>';
			} );
		}
		return $result;
	}

	/** Fluent Forms posts its fields URL-encoded inside $_POST['data']. */
	public function fluent( $errors ) {
		$data = array();
		if ( isset( $_POST['data'] ) && is_string( $_POST['data'] ) ) {
			parse_str( wp_unslash( $_POST['data'] ), $data );
		}
		if ( ! $this->ts->verify( 'fluent', $data ) ) {
			$errors['onexus_turnstile'] = array( $this->ts->message() );
		}
		return $errors;
	}

	public function forminator( $errors ) {
		if ( ! $this->ts->verify( 'forminator' ) ) {
			$errors[] = array( 'onexus_turnstile' => $this->ts->message() );
		}
		return $errors;
	}

	public function bbpress() {
		if ( ! $this->ts->verify( 'bbpress' ) ) {
			bbp_add_error( 'onexus_turnstile', esc_html( $this->ts->message() ) );
		}
	}

	public function buddypress_widget() {
		if ( isset( buddypress()->signup->errors['onexus_turnstile'] ) ) {
			echo '<div class="error">' . esc_html( buddypress()->signup->errors['onexus_turnstile'] ) . '</div>';
		}
		$this->show( 'buddypress' );
	}

	public function buddypress() {
		if ( ! $this->ts->verify( 'buddypress' ) ) {
			buddypress()->signup->errors['onexus_turnstile'] = $this->ts->message();
		}
	}

	public function um() {
		if ( ! $this->ts->verify( 'um' ) ) {
			UM()->form()->add_error( 'onexus_turnstile', $this->ts->message() );
		}
	}
}
