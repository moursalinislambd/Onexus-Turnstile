<?php
defined( 'ABSPATH' ) || exit;

/** Settings tabs, setup wizard, log, tools, dashboard widget and network keys. */
class Onexus_TS_Admin {

	const PAGE = 'onexus-turnstile';

	private $ts;

	public function __construct( Onexus_Turnstile $ts ) {
		$this->ts = $ts;
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_onexus_ts_test', array( $this, 'ajax_test' ) );
		foreach ( array( 'wizard', 'import', 'export', 'csv', 'clear', 'network' ) as $action ) {
			add_action( "admin_post_onexus_ts_$action", array( $this, "do_$action" ) );
		}
		add_action( 'wp_dashboard_setup', array( $this, 'dashboard' ) );
		add_action( 'network_admin_menu', array( $this, 'network_menu' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ONEXUS_TS_FILE ), array( $this, 'links' ) );
	}

	private static function url( $tab = 'general', $done = '' ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE . '&tab=' . $tab );
		return $done ? add_query_arg( 'done', $done, $url ) : $url;
	}

	private static function tabs() {
		return array(
			'general'  => __( 'General', 'onexus-turnstile' ),
			'forms'    => __( 'Forms', 'onexus-turnstile' ),
			'security' => __( 'Security', 'onexus-turnstile' ),
			'advanced' => __( 'Advanced', 'onexus-turnstile' ),
			'log'      => __( 'Log', 'onexus-turnstile' ),
			'tools'    => __( 'Tools', 'onexus-turnstile' ),
			'wizard'   => __( 'Setup wizard', 'onexus-turnstile' ),
		);
	}

	public function menu() {
		add_options_page( 'Onexus Turnstile', 'Onexus Turnstile', 'manage_options', self::PAGE, array( $this, 'page' ) );
	}

	public function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'onexus-turnstile' ) . '</a>' );
		return $links;
	}

	public function notice() {
		if ( current_user_can( 'manage_options' ) && ( ! $this->ts->site_key() || ! $this->ts->secret_key() ) ) {
			printf(
				'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Onexus Turnstile is not protecting your site yet.', 'onexus-turnstile' ),
				esc_url( self::url( 'wizard' ) ),
				esc_html__( 'Run the setup wizard', 'onexus-turnstile' )
			);
		}
	}

	/** One option group per tab, so saving a tab never clears another. */
	public function register() {
		foreach ( Onexus_TS_Settings::schema() as $key => $field ) {
			register_setting( "onexus_ts_{$field[0]}", "onexus_turnstile_$key", array(
				'sanitize_callback' => function ( $value ) use ( $key ) {
					return Onexus_TS_Settings::sanitize( $key, $value );
				},
			) );
		}
	}

	/** Admin styles load only on this plugin's screens and the dashboard widget. */
	public function assets( $hook ) {
		$own = false !== strpos( (string) $hook, self::PAGE );
		if ( ! $own && 'index.php' !== $hook ) {
			return;
		}
		$url = plugin_dir_url( ONEXUS_TS_FILE );
		wp_enqueue_style( 'onexus-turnstile-admin', $url . 'assets/css/onexus-admin.css', array( 'dashicons' ), ONEXUS_TS_VERSION );
		if ( $own ) {
			wp_enqueue_script( 'onexus-turnstile-admin', $url . 'assets/js/onexus-admin.js', array(), ONEXUS_TS_VERSION, true );
		}
	}

	private static function tab_icons() {
		return array(
			'general'  => 'admin-settings',
			'forms'    => 'feedback',
			'security' => 'shield',
			'advanced' => 'admin-tools',
			'log'      => 'list-view',
			'tools'    => 'database-export',
			'wizard'   => 'admin-network',
		);
	}

	private function field( $key ) {
		$f     = Onexus_TS_Settings::schema()[ $key ];
		$name  = "onexus_turnstile_$key";
		$value = Onexus_TS_Settings::get( $key );
		if ( in_array( $key, array( 'site_key', 'secret_key' ), true ) ) {
			if ( defined( strtoupper( $name ) ) ) {
				echo '<span class="ox-pill ox-pill--muted"><span class="dashicons dashicons-lock" aria-hidden="true"></span>' . esc_html__( 'Set in wp-config.php', 'onexus-turnstile' ) . '</span>';
				return;
			}
			$value = get_option( $name, '' );
		}
		switch ( $f[1] ) {
			case 'bool':
				printf( '<span class="ox-switch"><input type="hidden" name="%1$s" value="0"><input type="checkbox" id="%1$s" name="%1$s" value="1" %2$s><span class="ox-switch__track" aria-hidden="true"></span></span>', esc_attr( $name ), checked( $value, 1, false ) );
				break;
			case 'select':
				echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $f[4] as $v => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $v ), selected( $value, $v, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'textarea':
				printf( '<textarea id="%1$s" name="%1$s" rows="4" class="large-text code">%2$s</textarea>', esc_attr( $name ), esc_textarea( $value ) );
				break;
			case 'forms':
			case 'roles':
				$choices = 'forms' === $f[1] ? Onexus_TS_Settings::forms() : array_map( 'translate_user_role', wp_roles()->get_names() );
				echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value=""><div class="ox-choices">';
				foreach ( $choices as $v => $label ) {
					printf( '<label class="ox-choice"><input type="checkbox" name="%s[]" value="%s" %s><span>%s</span></label>', esc_attr( $name ), esc_attr( $v ), checked( in_array( $v, (array) $value, true ), true, false ), esc_html( $label ) );
				}
				echo '</div>';
				break;
			case 'password':
				printf(
					'<span class="ox-secret"><input type="password" id="%1$s" name="%1$s" value="%2$s" class="regular-text" autocomplete="off"><button type="button" class="ox-reveal" aria-label="%3$s" aria-pressed="false"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button></span>',
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr__( 'Show or hide the key', 'onexus-turnstile' )
				);
				break;
			default:
				printf( '<input type="%s" id="%2$s" name="%2$s" value="%3$s" class="regular-text" autocomplete="off">', esc_attr( $f[1] ), esc_attr( $name ), esc_attr( $value ) );
		}
	}

	/** Setting rows: label beside the control, or above it for lists and text areas. */
	private function table( $keys ) {
		$schema = Onexus_TS_Settings::schema();
		echo '<div class="ox-fields">';
		foreach ( $keys as $key ) {
			$type  = $schema[ $key ][1];
			$group = in_array( $type, array( 'forms', 'roles' ), true );
			$class = 'bool' === $type ? 'ox-field--switch' : ( $group || 'textarea' === $type ? 'ox-field--stack' : '' );
			echo '<div class="ox-field ' . esc_attr( $class ) . '"><div class="ox-field__label">';
			if ( $group ) {
				echo '<span>' . esc_html( $schema[ $key ][3] ) . '</span>';
			} else {
				echo '<label for="' . esc_attr( "onexus_turnstile_$key" ) . '">' . esc_html( $schema[ $key ][3] ) . '</label>';
			}
			echo '</div><div class="ox-field__control">';
			$this->field( $key );
			echo '</div></div>';
		}
		echo '</div>';
	}

	private function post_form( $action, $upload = false, $class = '' ) {
		echo '<form method="post" class="' . esc_attr( $class ) . '" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $upload ? ' enctype="multipart/form-data"' : '' ) . '>';
		echo '<input type="hidden" name="action" value="' . esc_attr( "onexus_ts_$action" ) . '">';
		wp_nonce_field( "onexus_ts_$action" );
	}

	private function card_head( $title, $icon, $text = '' ) {
		echo '<div class="ox-card__head"><span class="ox-card__icon dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span><div><h2>' . esc_html( $title ) . '</h2>';
		if ( $text ) {
			echo '<p>' . esc_html( $text ) . '</p>';
		}
		echo '</div></div>';
	}

	/** Branded page header with the version and the protection status. */
	private function shell_open( $status = true ) {
		$ready = $this->ts->is_ready();
		echo '<div class="wrap onexus-admin"><h1 class="screen-reader-text">Onexus Turnstile</h1><header class="ox-header"><div class="ox-brand">';
		echo '<span class="ox-brand__mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.5 4 5.5v6c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10v-6l-8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg></span>';
		echo '<div><p class="ox-brand__name">Onexus Turnstile</p><p class="ox-brand__text">' . esc_html__( 'Cloudflare Turnstile protection and login security for WordPress and popular form plugins.', 'onexus-turnstile' ) . '</p></div></div><div class="ox-header__meta">';
		/* translators: %s: plugin version number */
		echo '<span class="ox-chip">' . esc_html( sprintf( __( 'Version %s', 'onexus-turnstile' ), ONEXUS_TS_VERSION ) ) . '</span>';
		if ( $status ) {
			printf( '<span class="ox-pill %s"><span class="ox-pill__dot" aria-hidden="true"></span>%s</span>', $ready ? 'ox-pill--ok' : 'ox-pill--warn', esc_html( $ready ? __( 'Protected', 'onexus-turnstile' ) : __( 'Setup needed', 'onexus-turnstile' ) ) );
		}
		echo '</div></header>';
	}

	private function stat( $label, $totals ) {
		printf(
			'<div class="ox-stat"><p class="ox-stat__label">%s</p><div class="ox-stat__row"><div><span class="ox-stat__num ox-stat__num--ok">%s</span><span class="ox-stat__cap">%s</span></div><div><span class="ox-stat__num ox-stat__num--bad">%s</span><span class="ox-stat__cap">%s</span></div></div></div>',
			esc_html( $label ),
			esc_html( number_format_i18n( (int) $totals['passed'] ) ),
			esc_html__( 'Passed', 'onexus-turnstile' ),
			esc_html( number_format_i18n( (int) $totals['blocked'] ) ),
			esc_html__( 'Blocked', 'onexus-turnstile' )
		);
	}

	private function status_card() {
		$ready = $this->ts->is_ready();
		echo '<section class="ox-card ox-card--side">';
		$this->card_head( __( 'Protection status', 'onexus-turnstile' ), 'shield-alt' );
		echo '<div class="ox-card__body">';
		printf( '<p><span class="ox-pill %s"><span class="ox-pill__dot" aria-hidden="true"></span>%s</span></p>', $ready ? 'ox-pill--ok' : 'ox-pill--warn', esc_html( $ready ? __( 'Protected', 'onexus-turnstile' ) : __( 'Setup needed', 'onexus-turnstile' ) ) );
		$this->stat( __( '30 days', 'onexus-turnstile' ), Onexus_TS_Log::totals() );
		if ( $ready ) {
			echo '<p class="ox-card__link"><a href="' . esc_url( self::url( 'log' ) ) . '">' . esc_html__( 'View log', 'onexus-turnstile' ) . ' &rarr;</a></p>';
		} else {
			echo '<p class="ox-card__link"><a class="button button-primary" href="' . esc_url( self::url( 'wizard' ) ) . '">' . esc_html__( 'Run the setup wizard', 'onexus-turnstile' ) . '</a></p>';
		}
		echo '</div></section>';
	}

	public function page() {
		$tabs  = self::tabs();
		$icons = self::tab_icons();
		$tab   = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
		$tab   = isset( $tabs[ $tab ] ) ? $tab : 'general';
		$this->shell_open();
		echo '<nav class="ox-tabs">';
		foreach ( $tabs as $slug => $label ) {
			printf(
				'<a class="ox-tab %s" href="%s"%s><span class="dashicons dashicons-%s" aria-hidden="true"></span>%s</a>',
				$slug === $tab ? 'is-active' : '',
				esc_url( self::url( $slug ) ),
				$slug === $tab ? ' aria-current="page"' : '',
				esc_attr( $icons[ $slug ] ),
				esc_html( $label )
			);
		}
		echo '</nav><hr class="wp-header-end">';
		if ( isset( $_GET['done'] ) ) {
			$ok = 'error' !== $_GET['done'];
			printf( '<div class="notice notice-%s"><p>%s</p></div>', $ok ? 'success' : 'error', esc_html( $ok ? __( 'Done.', 'onexus-turnstile' ) : __( 'That file could not be imported.', 'onexus-turnstile' ) ) );
		}

		echo '<div class="ox-layout"><div class="ox-main">';
		if ( 'log' === $tab ) {
			$this->log_tab();
		} elseif ( 'tools' === $tab ) {
			$this->tools_tab();
		} elseif ( 'wizard' === $tab ) {
			$this->wizard_tab();
		} else {
			if ( 'advanced' === $tab ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Note the custom login address before saving. To recover, add define( \'ONEXUS_TURNSTILE_DISABLE\', true ); to wp-config.php.', 'onexus-turnstile' ) . '</p></div>';
			}
			echo '<form method="post" action="options.php" class="ox-card">';
			settings_fields( "onexus_ts_$tab" );
			$keys = array();
			foreach ( Onexus_TS_Settings::schema() as $key => $f ) {
				if ( $f[0] === $tab ) {
					$keys[] = $key;
				}
			}
			$this->card_head( $tabs[ $tab ], $icons[ $tab ] );
			$this->table( $keys );
			echo '<div class="ox-card__foot">';
			submit_button( null, 'primary', 'submit', false );
			echo '</div></form>';
			if ( 'general' === $tab ) {
				$this->tester();
			}
		}
		echo '</div><aside class="ox-side">';
		$this->status_card();
		$this->contact();
		echo '</aside></div></div>';
	}

	/** Live widget whose token is verified with the saved secret: this tests both keys. */
	private function tester( $card = true ) {
		if ( ! $this->ts->site_key() || ! $this->ts->secret_key() ) {
			return;
		}
		$this->ts->enqueue();
		if ( $card ) {
			echo '<section class="ox-card">';
			$this->card_head( __( 'Test your keys', 'onexus-turnstile' ), 'yes-alt' );
		}
		?>
		<div class="ox-card__body">
			<div id="onexus-tester"><div class="onexus-turnstile" data-action="test"></div></div>
			<p class="ox-actions"><button type="button" class="button button-primary" id="onexus-test"><?php esc_html_e( 'Test keys', 'onexus-turnstile' ); ?></button> <span id="onexus-result" class="ox-result" role="status"></span></p>
		</div>
		<script>
		document.getElementById( 'onexus-test' ).addEventListener( 'click', function () {
			var out = document.getElementById( 'onexus-result' );
			var input = document.querySelector( '#onexus-tester [name="cf-turnstile-response"]' );
			out.className = 'ox-result';
			out.textContent = '…';
			fetch( ajaxurl, { method: 'POST', body: new URLSearchParams( {
				action: 'onexus_ts_test',
				token: input ? input.value : '',
				_ajax_nonce: <?php echo wp_json_encode( wp_create_nonce( 'onexus_ts_test' ) ); ?>
			} ) } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( d ) {
					out.className = 'ox-result ' + ( d.success ? 'is-ok' : 'is-bad' );
					out.textContent = ( d.success ? '✅ ' : '❌ ' ) + d.data;
					if ( window.turnstile ) { window.turnstile.reset( '#onexus-tester .onexus-turnstile' ); }
				} )
				.catch( function () { out.className = 'ox-result is-bad'; out.textContent = '❌'; } );
		} );
		</script>
		<?php
		if ( $card ) {
			echo '</section>';
		}
	}

	public function ajax_test() {
		check_ajax_referer( 'onexus_ts_test' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if ( ! $token ) {
			wp_send_json_error( __( 'Wait for the widget to finish, then try again. A widget error means the site key or domain is wrong.', 'onexus-turnstile' ) );
		}
		$response = wp_remote_post( Onexus_Turnstile::VERIFY_URL, array(
			'body'    => array( 'secret' => $this->ts->secret_key(), 'response' => $token ),
			'timeout' => 10,
		) );
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( $response->get_error_message() );
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $data['success'] ) ) {
			wp_send_json_success( __( 'Both keys work.', 'onexus-turnstile' ) );
		}
		wp_send_json_error( implode( ', ', isset( $data['error-codes'] ) ? (array) $data['error-codes'] : array( 'unknown-error' ) ) );
	}

	private function wizard_tab() {
		$this->post_form( 'wizard', false, 'ox-stack' );
		echo '<section class="ox-card">';
		$this->card_head( __( '1. Create a widget in Cloudflare and paste its keys', 'onexus-turnstile' ), 'admin-network' );
		echo '<div class="ox-card__body"><a class="button" href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener">' . esc_html__( 'Open Cloudflare Turnstile', 'onexus-turnstile' ) . ' <span class="dashicons dashicons-external" aria-hidden="true"></span></a></div>';
		$this->table( array( 'site_key', 'secret_key' ) );
		echo '</section><section class="ox-card">';
		$this->card_head( __( '2. Choose what to protect', 'onexus-turnstile' ), 'feedback' );
		$this->table( array( 'forms' ) );
		echo '<div class="ox-card__foot">';
		submit_button( __( 'Save and continue', 'onexus-turnstile' ), 'primary', 'submit', false );
		echo '</div></section></form><section class="ox-card">';
		$this->card_head( __( '3. Test before you log out', 'onexus-turnstile' ), 'yes-alt' );
		if ( $this->ts->site_key() && $this->ts->secret_key() ) {
			$this->tester( false );
		} else {
			echo '<div class="ox-card__body"><p class="ox-empty">' . esc_html__( 'Save your keys first.', 'onexus-turnstile' ) . '</p></div>';
		}
		echo '</section>';
	}

	private function log_tab() {
		echo '<div class="ox-stats">';
		foreach ( array( 1 => __( 'Today', 'onexus-turnstile' ), 7 => __( '7 days', 'onexus-turnstile' ), 30 => __( '30 days', 'onexus-turnstile' ) ) as $days => $label ) {
			$this->stat( $label, Onexus_TS_Log::totals( $days ) );
		}
		echo '</div><section class="ox-card"><div class="ox-card__bar">';
		$t = Onexus_TS_Log::totals();
		/* translators: 1: passed count, 2: blocked count */
		$this->card_head( __( 'Blocked requests', 'onexus-turnstile' ), 'list-view', sprintf( __( 'Last 30 days: %1$d passed, %2$d blocked.', 'onexus-turnstile' ), $t['passed'], $t['blocked'] ) );
		echo '<div class="ox-actions">';
		foreach ( array( 'csv' => __( 'Export CSV', 'onexus-turnstile' ), 'clear' => __( 'Clear log', 'onexus-turnstile' ) ) as $action => $label ) {
			$this->post_form( $action );
			submit_button( $label, 'clear' === $action ? 'secondary ox-danger' : 'secondary', 'submit', false );
			echo '</form> ';
		}
		echo '</div></div>';
		$rows = Onexus_TS_Log::rows();
		if ( ! $rows ) {
			echo '<div class="ox-card__body"><p class="ox-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html__( 'No blocked requests yet.', 'onexus-turnstile' ) . '</p></div></section>';
			return;
		}
		echo '<div class="ox-table-wrap"><table class="ox-table"><thead><tr><th>' . esc_html__( 'Time (UTC)', 'onexus-turnstile' ) . '</th><th>' . esc_html__( 'Form', 'onexus-turnstile' ) . '</th><th>IP</th><th>' . esc_html__( 'Reason', 'onexus-turnstile' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			printf( '<tr><td>%s</td><td><span class="ox-tag">%s</span></td><td><code>%s</code></td><td><span class="ox-tag ox-tag--bad">%s</span></td></tr>', esc_html( $r['created'] ), esc_html( $r['form'] ), esc_html( $r['ip'] ), esc_html( $r['reason'] ) );
		}
		echo '</tbody></table></div></section>';
	}

	private function tools_tab() {
		echo '<div class="ox-grid"><section class="ox-card">';
		$this->card_head( __( 'Export settings', 'onexus-turnstile' ), 'download', __( 'The secret key is not included.', 'onexus-turnstile' ) );
		$this->post_form( 'export', false, 'ox-card__body' );
		submit_button( __( 'Download JSON', 'onexus-turnstile' ), 'secondary', 'submit', false );
		echo '</form></section><section class="ox-card">';
		$this->card_head( __( 'Import settings', 'onexus-turnstile' ), 'upload' );
		$this->post_form( 'import', true, 'ox-card__body' );
		echo '<input type="file" class="ox-file" name="settings" accept=".json" required>';
		submit_button( __( 'Import', 'onexus-turnstile' ), 'secondary', 'submit', false );
		echo '</form></section></div>';
	}

	private function contact() {
		$links = array(
			array( 'admin-site-alt3', 'https://onexusdev.xyz/', 'Website', true ),
			array( 'editor-code', 'https://github.com/moursalinislambd/', 'GitHub', true ),
			array( 'email', 'mailto:onexusdev@gmail.com', 'onexusdev@gmail.com', false ),
			array( 'whatsapp', 'https://api.whatsapp.com/send/?phone=8801346752141&text&type=phone_number&app_absent=0', 'WhatsApp', true ),
			array( 'instagram', 'https://www.instagram.com/onexusdev/', 'Instagram', true ),
			array( 'phone', 'tel:+8801346752141', '+880 1346-752141', false ),
		);
		echo '<section class="ox-card ox-card--side">';
		$this->card_head( __( 'Developer Contact', 'onexus-turnstile' ), 'businessperson', 'Moursalin Islam × OnexusDev' );
		echo '<ul class="ox-links">';
		foreach ( $links as $link ) {
			printf(
				'<li><a href="%s"%s><span class="dashicons dashicons-%s" aria-hidden="true"></span>%s</a></li>',
				esc_url( $link[1] ),
				$link[3] ? ' target="_blank" rel="noopener"' : '',
				esc_attr( $link[0] ),
				esc_html( $link[2] )
			);
		}
		echo '</ul></section>';
	}

	private function guard( $action, $cap = 'manage_options' ) {
		if ( ! current_user_can( $cap ) ) {
			wp_die( 'Unauthorized', '', array( 'response' => 403 ) );
		}
		check_admin_referer( "onexus_ts_$action" );
	}

	private static function save( $key, $value ) {
		update_option( "onexus_turnstile_$key", Onexus_TS_Settings::sanitize( $key, $value ) );
	}

	public function do_wizard() {
		$this->guard( 'wizard' );
		foreach ( array( 'site_key', 'secret_key', 'forms' ) as $key ) {
			if ( isset( $_POST[ "onexus_turnstile_$key" ] ) ) {
				self::save( $key, wp_unslash( $_POST[ "onexus_turnstile_$key" ] ) );
			}
		}
		wp_safe_redirect( self::url( 'wizard', 'saved' ) );
		exit;
	}

	public static function export_data() {
		$out = array();
		foreach ( array_keys( Onexus_TS_Settings::schema() ) as $key ) {
			if ( 'secret_key' !== $key ) {
				$out[ $key ] = Onexus_TS_Settings::get( $key );
			}
		}
		return $out;
	}

	/** Unknown keys are ignored and every value is sanitized. */
	public static function import_data( $json ) {
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data ) ) {
			return 0;
		}
		$schema = Onexus_TS_Settings::schema();
		$count  = 0;
		foreach ( $data as $key => $value ) {
			if ( ! isset( $schema[ $key ] ) ) {
				continue;
			}
			$list = in_array( $schema[ $key ][1], array( 'forms', 'roles' ), true );
			if ( $list !== is_array( $value ) ) {
				continue;
			}
			self::save( $key, $value );
			$count++;
		}
		return $count;
	}

	private function download( $name, $type, $body ) {
		nocache_headers();
		header( "Content-Type: $type; charset=utf-8" );
		header( "Content-Disposition: attachment; filename=$name" );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- file download.
		exit;
	}

	public function do_export() {
		$this->guard( 'export' );
		$this->download( 'onexus-turnstile-settings.json', 'application/json', wp_json_encode( self::export_data(), JSON_PRETTY_PRINT ) );
	}

	public function do_import() {
		$this->guard( 'import' );
		$file  = isset( $_FILES['settings'] ) ? $_FILES['settings'] : null;
		$count = 0;
		if ( $file && ! $file['error'] && $file['size'] < 100000 && is_uploaded_file( $file['tmp_name'] ) ) {
			$count = self::import_data( file_get_contents( $file['tmp_name'] ) );
		}
		wp_safe_redirect( self::url( 'tools', $count ? 'imported' : 'error' ) );
		exit;
	}

	public function do_csv() {
		$this->guard( 'csv' );
		$this->download( 'onexus-turnstile-log.csv', 'text/csv', Onexus_TS_Log::csv() );
	}

	public function do_clear() {
		$this->guard( 'clear' );
		Onexus_TS_Log::clear();
		wp_safe_redirect( self::url( 'log', 'cleared' ) );
		exit;
	}

	public function dashboard() {
		if ( current_user_can( 'manage_options' ) ) {
			wp_add_dashboard_widget( 'onexus_ts', 'Onexus Turnstile', array( $this, 'dashboard_body' ) );
		}
	}

	public function dashboard_body() {
		echo '<div class="onexus-admin onexus-dash"><div class="ox-stats">';
		foreach ( array( 1 => __( 'Today', 'onexus-turnstile' ), 7 => __( '7 days', 'onexus-turnstile' ), 30 => __( '30 days', 'onexus-turnstile' ) ) as $days => $label ) {
			$this->stat( $label, Onexus_TS_Log::totals( $days ) );
		}
		echo '</div><p class="ox-card__link"><a href="' . esc_url( self::url( 'log' ) ) . '">' . esc_html__( 'View log', 'onexus-turnstile' ) . ' &rarr;</a></p></div>';
	}

	public function network_menu() {
		add_submenu_page( 'settings.php', 'Onexus Turnstile', 'Onexus Turnstile', 'manage_network_options', self::PAGE, array( $this, 'network_page' ) );
	}

	public function network_page() {
		$this->shell_open( false );
		echo '<hr class="wp-header-end"><div class="ox-layout"><div class="ox-main">';
		$this->post_form( 'network', false, 'ox-card' );
		$this->card_head( __( 'Settings', 'onexus-turnstile' ), 'admin-network', __( 'These keys apply to every site that has no keys of its own.', 'onexus-turnstile' ) );
		echo '<div class="ox-fields">';
		foreach ( array( 'site_key' => 'text', 'secret_key' => 'password' ) as $key => $type ) {
			printf(
				'<div class="ox-field"><div class="ox-field__label"><label for="onexus-net-%2$s">%1$s</label></div><div class="ox-field__control"><input type="%3$s" id="onexus-net-%2$s" name="%2$s" value="%4$s" class="regular-text" autocomplete="off"></div></div>',
				esc_html( Onexus_TS_Settings::schema()[ $key ][3] ),
				esc_attr( $key ),
				esc_attr( $type ),
				esc_attr( get_site_option( "onexus_turnstile_network_$key", '' ) )
			);
		}
		echo '</div><div class="ox-card__foot">';
		submit_button( null, 'primary', 'submit', false );
		echo '</div></form></div><aside class="ox-side">';
		$this->contact();
		echo '</aside></div></div>';
	}

	public function do_network() {
		$this->guard( 'network', 'manage_network_options' );
		foreach ( array( 'site_key', 'secret_key' ) as $key ) {
			update_site_option( "onexus_turnstile_network_$key", isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '' );
		}
		wp_safe_redirect( network_admin_url( 'settings.php?page=' . self::PAGE ) );
		exit;
	}
}
