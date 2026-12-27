<?php
defined( 'ABSPATH' ) || exit;

/** Adds the widget to each form and validates only that form's submissions. */
class Onexus_TS_Forms {

	private $ts;

	public function __construct( Onexus_Turnstile $ts ) {
		$this->ts = $ts;
		if ( ! $ts->is_ready() ) {
			return;
		}

		if ( $ts->enabled( 'login' ) ) {
			add_action( 'login_form', function () { $this->show( 'login' ); } );
			add_filter( 'login_form_middle', function ( $html ) { return $html . $this->ts->widget( 'login' ); } );
			add_filter( 'authenticate', array( $this, 'login' ), 30 );
		}
		if ( $ts->enabled( 'register' ) ) {
			add_action( 'register_form', function () { $this->show( 'register' ); } );
			add_filter( 'registration_errors', array( $this, 'register' ) );
		}
		if ( $ts->enabled( 'lostpassword' ) ) {
			add_action( 'lostpassword_form', function () { $this->show( 'lostpassword' ); } );
		}
		if ( $ts->enabled( 'lostpassword' ) || $ts->enabled( 'wc_lostpass' ) ) {
			add_action( 'lostpassword_post', array( $this, 'lostpassword' ) );
		}
		if ( $ts->enabled( 'comment' ) ) {
			// The submit field is shown to guests and logged-in users alike.
			add_filter( 'comment_form_submit_field', array( $this, 'comment_widget' ) );
			add_filter( 'preprocess_comment', array( $this, 'comment' ) );
		}

		// These hooks never fire unless WooCommerce is active.
		if ( $ts->enabled( 'wc_login' ) ) {
			add_action( 'woocommerce_login_form', function () { $this->show( 'wc_login' ); } );
			add_filter( 'woocommerce_process_login_errors', function ( $e ) { return $this->check( $e, 'wc_login' ); } );
		}
		if ( $ts->enabled( 'wc_register' ) ) {
			add_action( 'woocommerce_register_form', function () { $this->show( 'wc_register' ); } );
			add_filter( 'woocommerce_process_registration_errors', function ( $e ) { return $this->check( $e, 'wc_register' ); } );
		}
		if ( $ts->enabled( 'wc_lostpass' ) ) {
			add_action( 'woocommerce_lostpassword_form', function () { $this->show( 'wc_lostpass' ); } );
		}
		if ( $ts->enabled( 'wc_checkout' ) ) {
			add_action( 'woocommerce_review_order_before_submit', function () { $this->show( 'wc_checkout' ); } );
			add_action( 'woocommerce_after_checkout_validation', array( $this, 'checkout' ), 10, 2 );
			add_action( 'wp_enqueue_scripts', function () {
				if ( function_exists( 'is_checkout' ) && is_checkout() ) {
					$this->ts->enqueue();
				}
			} );
		}

		if ( $ts->enabled( 'cf7' ) ) {
			add_filter( 'wpcf7_form_elements', array( $this, 'cf7_widget' ) );
			add_filter( 'wpcf7_spam', array( $this, 'cf7_spam' ), 9 );
		}
		if ( $ts->enabled( 'elementor' ) ) {
			add_filter( 'elementor/widget/render_content', array( $this, 'elementor_widget' ), 10, 2 );
			add_action( 'elementor_pro/forms/validation', array( $this, 'elementor' ), 10, 2 );
		}
	}

	private function show( $form ) {
		echo $this->ts->widget( $form ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in widget().
	}

	private function check( $errors, $form ) {
		if ( ! $this->ts->verify( $form ) ) {
			$errors->add( 'onexus_turnstile', $this->ts->message() );
		}
		return $errors;
	}

	private function on_wp_login_page() {
		return isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'];
	}

	/** Only the wp-login.php form; REST, XML-RPC and programmatic logins are left alone. */
	public function login( $user ) {
		if ( ! $this->on_wp_login_page() || ! isset( $_POST['log'], $_POST['pwd'] ) ) {
			return $user;
		}
		if ( ! $this->ts->verify( 'login' ) ) {
			return new WP_Error( 'onexus_turnstile', $this->ts->message() );
		}
		return $user;
	}

	public function register( $errors ) {
		return $this->on_wp_login_page() ? $this->check( $errors, 'register' ) : $errors;
	}

	/** Skips admin-triggered password reset emails. */
	public function lostpassword( $errors ) {
		if ( isset( $_POST['wc_reset_password'] ) ) {
			if ( $this->ts->enabled( 'wc_lostpass' ) ) {
				$this->check( $errors, 'wc_lostpass' );
			}
		} elseif ( $this->on_wp_login_page() && $this->ts->enabled( 'lostpassword' ) ) {
			$this->check( $errors, 'lostpassword' );
		}
	}

	private function skip_comment_check() {
		return is_user_logged_in() && $this->ts->get( 'skip_logged_in' );
	}

	public function comment_widget( $field ) {
		return $this->skip_comment_check() ? $field : $this->ts->widget( 'comment' ) . $field;
	}

	public function comment( $data ) {
		$type = isset( $data['comment_type'] ) ? $data['comment_type'] : '';
		if ( $this->skip_comment_check()
			|| in_array( $type, array( 'pingback', 'trackback' ), true )
			|| is_admin()
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return $data;
		}
		if ( ! $this->ts->verify( 'comment' ) ) {
			wp_die( esc_html( $this->ts->message() ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		return $data;
	}

	public function checkout( $data, $errors ) {
		// Don't spend the single-use token while other fields are still invalid.
		if ( ! $errors->has_errors() ) {
			$this->check( $errors, 'wc_checkout' );
		}
	}

	/** Contact Form 7: place the widget before the submit button. */
	public function cf7_widget( $html ) {
		// Leave the form alone if it already has a Turnstile (e.g. CF7's own integration).
		if ( false !== strpos( $html, 'cf-turnstile' ) ) {
			return $html;
		}
		$widget = $this->ts->widget( 'cf7' );
		$count  = 0;
		$html   = preg_replace_callback(
			'/<(input|button)\b[^>]*type=["\']submit["\']/i',
			function ( $m ) use ( $widget ) { return $widget . $m[0]; },
			$html,
			1,
			$count
		);
		return $count ? $html : $html . $widget;
	}

	public function cf7_spam( $spam ) {
		if ( $spam || ! class_exists( 'WPCF7_ContactForm' ) ) {
			return $spam;
		}
		$form = WPCF7_ContactForm::get_current();
		// Validate only forms that actually got our widget.
		if ( $form && false === strpos( $form->form_elements(), 'onexus-turnstile' ) ) {
			return $spam;
		}
		return ! $this->ts->verify( 'cf7' );
	}

	public function elementor_widget( $content, $widget ) {
		if ( 'form' !== $widget->get_name() || false !== strpos( $content, 'cf-turnstile' ) || false !== strpos( $content, 'onexus-turnstile' ) ) {
			return $content;
		}
		$html = '<div class="elementor-field-group elementor-column elementor-col-100">' . $this->ts->widget( 'elementor' ) . '</div>';
		return preg_replace_callback(
			'/<div[^>]*class=["\'][^"\']*elementor-field-type-submit/i',
			function ( $m ) use ( $html ) { return $html . $m[0]; },
			$content,
			1
		);
	}

	public function elementor( $record, $handler ) {
		if ( ! $this->ts->verify( 'elementor' ) ) {
			$handler->add_error_message( $this->ts->message() );
			$handler->add_error( 'onexus_turnstile', $this->ts->message() );
		}
	}
}
