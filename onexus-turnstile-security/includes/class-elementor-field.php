<?php
defined( 'ABSPATH' ) || exit;

/** "Onexus Turnstile" field type for Elementor Pro forms. Validation is shared with all Elementor forms. */
class Onexus_TS_Elementor_Field extends \ElementorPro\Modules\Forms\Fields\Field_Base {

	public function get_type() {
		return 'onexus_turnstile';
	}

	public function get_name() {
		return 'Onexus Turnstile';
	}

	public function render( $item, $item_index, $form ) {
		echo $GLOBALS['onexus_turnstile']->widget( 'elementor' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
