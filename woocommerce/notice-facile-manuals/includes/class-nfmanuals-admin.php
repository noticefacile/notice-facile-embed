<?php
/**
 * Administration: settings, token request, coverage page.
 *
 * @package NoticeFacileManuals
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screens. No external request is made here unless the administrator clicks "Get my token".
 */
class NFMANUALS_Admin {

	const PAGE = 'notice-facile-manuals';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_nfmanuals_get_token', array( __CLASS__, 'get_token' ) );
		add_action( 'admin_post_nfmanuals_flush_cache', array( __CLASS__, 'flush_cache' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( NFMANUALS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Capability required to manage the plugin.
	 *
	 * @return string
	 */
	private static function capability() {
		return 'manage_woocommerce';
	}

	/**
	 * Admin page URL.
	 *
	 * @param string $tab  Tab (settings or coverage).
	 * @param array  $args Extra query arguments.
	 * @return string
	 */
	private static function url( $tab = 'settings', $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page' => self::PAGE,
					'tab'  => $tab,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Menu entry under WooCommerce.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Notice Facile manuals', 'notice-facile-manuals' ),
			__( 'Product manuals', 'notice-facile-manuals' ),
			self::capability(),
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'notice-facile-manuals' ) . '</a>' );
		return $links;
	}

	/**
	 * Settings API registration.
	 */
	public static function register() {
		register_setting(
			'nfmanuals_settings_group',
			NFMANUALS_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'NFMANUALS_Settings', 'sanitize' ),
				'default'           => NFMANUALS_Settings::defaults(),
			)
		);
	}

	/**
	 * "Get my token" handler: registers the shop on notice-facile.com (only on the administrator's request).
	 */
	public static function get_token() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'notice-facile-manuals' ), 403 );
		}
		check_admin_referer( 'nfmanuals_get_token' );

		$shop    = isset( $_POST['nfmanuals_shop_url'] ) ? esc_url_raw( wp_unslash( $_POST['nfmanuals_shop_url'] ) ) : '';
		$contact = isset( $_POST['nfmanuals_contact'] ) ? sanitize_email( wp_unslash( $_POST['nfmanuals_contact'] ) ) : '';
		$consent = ! empty( $_POST['nfmanuals_consent'] );

		$result = array( 'type' => 'error' );
		if ( ! $consent ) {
			$result['message'] = __( 'Please accept that your shop address and contact email are sent to notice-facile.com.', 'notice-facile-manuals' );
		} elseif ( '' === $shop || ! is_email( $contact ) ) {
			$result['message'] = __( 'Please enter the address of your shop and a valid email address.', 'notice-facile-manuals' );
		} else {
			$response = wp_safe_remote_post(
				NFMANUALS_SERVICE . '/embed_inscription.php',
				array(
					'timeout'    => 10,
					'user-agent' => 'NoticeFacileManuals/' . NFMANUALS_VERSION . '; ' . home_url( '/' ),
					'body'       => array(
						'url'        => $shop,
						'contact'    => $contact,
						'plateforme' => 'woocommerce',
						'version'    => NFMANUALS_VERSION,
					),
				)
			);
			$data = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $data ) && ! empty( $data['ok'] ) && isset( $data['jeton'] ) && preg_match( '/^[A-Za-z0-9]{8}$/', (string) $data['jeton'] ) ) {
				$settings          = NFMANUALS_Settings::get();
				$settings['token'] = (string) $data['jeton'];
				update_option( NFMANUALS_Settings::OPTION, $settings );
				$result = array(
					'type'    => 'success',
					'message' => __( 'Your token has been created and saved. Manual links will now appear on your product pages.', 'notice-facile-manuals' ),
				);
			} elseif ( is_array( $data ) && isset( $data['message'] ) ) {
				$result['message'] = sanitize_text_field( (string) $data['message'] );
			} else {
				$result['message'] = __( 'notice-facile.com could not be reached. Please try again in a few minutes.', 'notice-facile-manuals' );
			}
		}
		set_transient( 'nfmanuals_notice_' . get_current_user_id(), $result, 60 );
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * "Clear the cache" handler.
	 */
	public static function flush_cache() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'notice-facile-manuals' ), 403 );
		}
		check_admin_referer( 'nfmanuals_flush_cache' );
		NFMANUALS_Matcher::flush_cache();
		set_transient(
			'nfmanuals_notice_' . get_current_user_id(),
			array(
				'type'    => 'success',
				'message' => __( 'Cache cleared: manuals will be looked up again on the next visit of each product page.', 'notice-facile-manuals' ),
			),
			60
		);
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Page.
	 */
	public static function render() {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab selection only, no action.
		$tab = isset( $_GET['tab'] ) && 'coverage' === $_GET['tab'] ? 'coverage' : 'settings';
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Notice Facile manuals', 'notice-facile-manuals' ) . '</h1>';

		$notice = get_transient( 'nfmanuals_notice_' . get_current_user_id() );
		if ( is_array( $notice ) && isset( $notice['message'] ) ) {
			delete_transient( 'nfmanuals_notice_' . get_current_user_id() );
			printf(
				'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
				'success' === $notice['type'] ? 'success' : 'error',
				esc_html( $notice['message'] )
			);
		}
		settings_errors( NFMANUALS_Settings::OPTION );

		echo '<nav class="nav-tab-wrapper">';
		printf( '<a href="%1$s" class="nav-tab%2$s">%3$s</a>', esc_url( self::url() ), 'settings' === $tab ? ' nav-tab-active' : '', esc_html__( 'Settings', 'notice-facile-manuals' ) );
		printf( '<a href="%1$s" class="nav-tab%2$s">%3$s</a>', esc_url( self::url( 'coverage' ) ), 'coverage' === $tab ? ' nav-tab-active' : '', esc_html__( 'Coverage', 'notice-facile-manuals' ) );
		echo '</nav>';

		if ( 'coverage' === $tab ) {
			self::render_coverage();
		} else {
			self::render_settings();
		}
		echo '</div>';
	}

	/**
	 * Select field.
	 *
	 * @param string $key     Setting key.
	 * @param array  $choices Choices.
	 * @param string $value   Current value.
	 */
	private static function select( $key, $choices, $value ) {
		printf( '<select id="nfmanuals_%1$s" name="%2$s[%1$s]">', esc_attr( $key ), esc_attr( NFMANUALS_Settings::OPTION ) );
		foreach ( $choices as $k => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $k ), selected( $value, $k, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Text field.
	 *
	 * @param string $key         Setting key.
	 * @param string $value       Current value.
	 * @param string $placeholder Placeholder.
	 */
	private static function text( $key, $value, $placeholder = '' ) {
		printf(
			'<input type="text" class="regular-text" id="nfmanuals_%1$s" name="%2$s[%1$s]" value="%3$s" placeholder="%4$s">',
			esc_attr( $key ),
			esc_attr( NFMANUALS_Settings::OPTION ),
			esc_attr( $value ),
			esc_attr( $placeholder )
		);
	}

	/**
	 * Settings tab.
	 */
	private static function render_settings() {
		$s       = NFMANUALS_Settings::get();
		$choices = NFMANUALS_Settings::choices();

		echo '<p>' . esc_html__( 'This plugin adds to each product page a link to the free user manual of the same model on notice-facile.com, when it exists. Products without a manual show nothing.', 'notice-facile-manuals' ) . '</p>';

		if ( '' === $s['token'] ) {
			echo '<div class="card" style="max-width:720px">';
			echo '<h2>' . esc_html__( '1. Get your free token', 'notice-facile-manuals' ) . '</h2>';
			echo '<p>' . esc_html__( 'The token identifies your shop. Clicking the button sends the address of your shop and the email below to notice-facile.com, which creates your token. Nothing is sent before you click.', 'notice-facile-manuals' ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'nfmanuals_get_token' );
			echo '<input type="hidden" name="action" value="nfmanuals_get_token">';
			echo '<p><label for="nfmanuals_shop_url">' . esc_html__( 'Shop address', 'notice-facile-manuals' ) . '</label><br>';
			echo '<input type="url" class="regular-text" id="nfmanuals_shop_url" name="nfmanuals_shop_url" value="' . esc_attr( home_url( '/' ) ) . '" required></p>';
			echo '<p><label for="nfmanuals_contact">' . esc_html__( 'Contact email', 'notice-facile-manuals' ) . '</label><br>';
			echo '<input type="email" class="regular-text" id="nfmanuals_contact" name="nfmanuals_contact" value="' . esc_attr( get_option( 'admin_email' ) ) . '" required></p>';
			echo '<p><label><input type="checkbox" name="nfmanuals_consent" value="1" required> ';
			printf(
				/* translators: 1: terms URL, 2: privacy policy URL. */
				wp_kses( __( 'I agree that this information is sent to notice-facile.com (<a href="%1$s" target="_blank">terms of use</a>, <a href="%2$s" target="_blank">privacy policy</a>).', 'notice-facile-manuals' ), array( 'a' => array( 'href' => array(), 'target' => array() ) ) ),
				esc_url( NFMANUALS_SERVICE . '/cgu' ),
				esc_url( NFMANUALS_SERVICE . '/confidentialite' )
			);
			echo '</label></p>';
			submit_button( __( 'Get my token', 'notice-facile-manuals' ), 'primary', 'submit', false );
			echo '</form></div>';
			echo '<h2>' . esc_html__( '2. Settings', 'notice-facile-manuals' ) . '</h2>';
		}

		echo '<form method="post" action="options.php">';
		settings_fields( 'nfmanuals_settings_group' );
		echo '<table class="form-table" role="presentation"><tbody>';

		echo '<tr><th scope="row"><label for="nfmanuals_token">' . esc_html__( 'Token', 'notice-facile-manuals' ) . '</label></th><td>';
		self::text( 'token', $s['token'], 'AbC123xY' );
		echo '<p class="description">' . esc_html__( '8 letters or digits. Leave empty to disable the links.', 'notice-facile-manuals' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="nfmanuals_brand_source">' . esc_html__( 'Brand', 'notice-facile-manuals' ) . '</label></th><td>';
		self::select( 'brand_source', $choices['brand_source'], $s['brand_source'] );
		echo '<p>' . esc_html__( 'Attribute:', 'notice-facile-manuals' ) . ' ';
		self::text( 'brand_attribute', $s['brand_attribute'], 'pa_brand' );
		echo '</p><p>' . esc_html__( 'Custom field key:', 'notice-facile-manuals' ) . ' ';
		self::text( 'brand_meta', $s['brand_meta'], '_brand' );
		echo '</p><p>' . esc_html__( 'Fixed brand:', 'notice-facile-manuals' ) . ' ';
		self::text( 'brand_fixed', $s['brand_fixed'], 'Bosch' );
		echo '</p><p class="description">' . esc_html__( 'Only the field matching the chosen source is used. Common attributes: pa_brand, pa_marque.', 'notice-facile-manuals' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="nfmanuals_model_source">' . esc_html__( 'Model', 'notice-facile-manuals' ) . '</label></th><td>';
		self::select( 'model_source', $choices['model_source'], $s['model_source'] );
		echo '<p>' . esc_html__( 'Attribute:', 'notice-facile-manuals' ) . ' ';
		self::text( 'model_attribute', $s['model_attribute'], 'pa_model' );
		echo '</p><p>' . esc_html__( 'Custom field key:', 'notice-facile-manuals' ) . ' ';
		self::text( 'model_meta', $s['model_meta'], '_mpn' );
		echo '</p><p class="description">' . esc_html__( 'Manuals are found by model reference (for example "GSB 18V-55"). Choose the field that holds the manufacturer model reference rather than your own internal code.', 'notice-facile-manuals' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="nfmanuals_placement">' . esc_html__( 'Placement', 'notice-facile-manuals' ) . '</label></th><td>';
		self::select( 'placement', $choices['placement'], $s['placement'] );
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="nfmanuals_label">' . esc_html__( 'Label', 'notice-facile-manuals' ) . '</label></th><td>';
		self::text( 'label', $s['label'], __( 'User manual', 'notice-facile-manuals' ) );
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="nfmanuals_language">' . esc_html__( 'Language of the manuals', 'notice-facile-manuals' ) . '</label></th><td>';
		self::select( 'language', $choices['language'], $s['language'] );
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Credit', 'notice-facile-manuals' ) . '</th><td>';
		printf(
			'<label><input type="checkbox" name="%1$s[credit]" value="1"%2$s> %3$s</label>',
			esc_attr( NFMANUALS_Settings::OPTION ),
			checked( ! empty( $s['credit'] ), true, false ),
			esc_html__( 'Show a small visible credit "Manuals by Notice Facile" next to the link (off by default).', 'notice-facile-manuals' )
		);
		echo '</td></tr>';

		echo '</tbody></table>';
		submit_button();
		echo '</form>';

		echo '<h2>' . esc_html__( 'Cache', 'notice-facile-manuals' ) . '</h2>';
		echo '<p>' . esc_html__( 'Each product is looked up once, then kept for 7 days (1 day when no manual was found, 1 hour when notice-facile.com could not be reached).', 'notice-facile-manuals' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'nfmanuals_flush_cache' );
		echo '<input type="hidden" name="action" value="nfmanuals_flush_cache">';
		submit_button( __( 'Clear the cache', 'notice-facile-manuals' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * Coverage tab: link to the coverage dashboard of the token (no request from the admin).
	 */
	private static function render_coverage() {
		$token = NFMANUALS_Settings::get()['token'];
		echo '<p>' . esc_html__( 'The coverage dashboard shows how many of your products have a manual on notice-facile.com, and lists those that do not, so you can ask for them to be added.', 'notice-facile-manuals' ) . '</p>';
		if ( '' === $token ) {
			echo '<p>' . esc_html__( 'Get your token in the Settings tab first.', 'notice-facile-manuals' ) . '</p>';
			return;
		}
		printf(
			'<p><a class="button button-primary" href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
			esc_url( NFMANUALS_SERVICE . '/embed_couverture.php?t=' . rawurlencode( $token ) ),
			esc_html__( 'Open my coverage dashboard', 'notice-facile-manuals' )
		);
		echo '<p class="description">' . esc_html__( 'Products appear in the dashboard after their page has been visited at least once.', 'notice-facile-manuals' ) . '</p>';
	}
}
