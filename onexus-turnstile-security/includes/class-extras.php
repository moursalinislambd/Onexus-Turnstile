<?php
defined( 'ABSPATH' ) || exit;

/** Shortcode, block, Elementor field and WP-CLI commands. */
class Onexus_TS_Extras {

	private $ts;

	public function __construct( Onexus_Turnstile $ts ) {
		$this->ts = $ts;
		add_shortcode( 'onexus_turnstile', array( $this, 'render' ) );
		add_action( 'init', array( $this, 'block' ) );
		add_action( 'elementor_pro/forms/fields/register', array( $this, 'elementor_field' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once __DIR__ . '/class-cli.php';
			WP_CLI::add_command( 'onexus-turnstile', new Onexus_TS_CLI( $ts ) );
		}
	}

	public function render( $atts ) {
		$atts = shortcode_atts( array( 'form' => 'custom' ), $atts );
		return $this->ts->widget( substr( sanitize_key( $atts['form'] ), 0, 32 ) );
	}

	public function block() {
		wp_register_script( 'onexus-turnstile-block', plugins_url( 'assets/js/block.js', ONEXUS_TS_FILE ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components' ), ONEXUS_TS_VERSION, true );
		register_block_type( 'onexus-turnstile/widget', array(
			'api_version'     => 3,
			'editor_script'   => 'onexus-turnstile-block',
			'attributes'      => array( 'form' => array( 'type' => 'string', 'default' => 'custom' ) ),
			'render_callback' => array( $this, 'render' ),
		) );
	}

	public function elementor_field( $registrar ) {
		require_once __DIR__ . '/class-elementor-field.php';
		$registrar->register( new Onexus_TS_Elementor_Field() );
	}
}
