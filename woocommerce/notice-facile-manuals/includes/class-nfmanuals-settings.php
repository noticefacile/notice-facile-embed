<?php
/**
 * Settings storage and sanitization.
 *
 * @package NoticeFacileManuals
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and sanitizes the plugin settings (one option, an array).
 */
class NFMANUALS_Settings {

	const OPTION = 'nfmanuals_settings';

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'token'           => '',
			'brand_source'    => 'taxonomy',
			'brand_attribute' => 'pa_brand',
			'brand_meta'      => '',
			'brand_fixed'     => '',
			'model_source'    => 'sku',
			'model_attribute' => '',
			'model_meta'      => '',
			'placement'       => 'tab',
			'label'           => '',
			'language'        => '',
			'credit'          => 0,
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Allowed choices for select fields.
	 *
	 * @return array
	 */
	public static function choices() {
		return array(
			'brand_source' => array(
				'taxonomy'  => __( 'Brands (product_brand taxonomy)', 'notice-facile-manuals' ),
				'attribute' => __( 'Product attribute', 'notice-facile-manuals' ),
				'meta'      => __( 'Custom field', 'notice-facile-manuals' ),
				'fixed'     => __( 'Same brand for every product', 'notice-facile-manuals' ),
				'none'      => __( 'None (the model field already contains the brand)', 'notice-facile-manuals' ),
			),
			'model_source' => array(
				'sku'       => __( 'SKU', 'notice-facile-manuals' ),
				'attribute' => __( 'Product attribute', 'notice-facile-manuals' ),
				'meta'      => __( 'Custom field (for example an MPN field)', 'notice-facile-manuals' ),
				'title'     => __( 'Product title', 'notice-facile-manuals' ),
			),
			'placement'    => array(
				'tab'       => __( '"User manual" tab', 'notice-facile-manuals' ),
				'summary'   => __( 'Below the short description', 'notice-facile-manuals' ),
				'shortcode' => __( 'Only where I place the [notice_facile_manual] shortcode', 'notice-facile-manuals' ),
			),
			'language'     => array(
				''   => __( 'Same as the site language', 'notice-facile-manuals' ),
				'fr' => 'Français',
				'en' => 'English',
				'de' => 'Deutsch',
				'es' => 'Español',
				'it' => 'Italiano',
				'nl' => 'Nederlands',
				'pt' => 'Português',
				'pl' => 'Polski',
			),
		);
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$current = self::get();
		$out     = self::defaults();
		$choices = self::choices();

		$token        = isset( $input['token'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) $input['token'] ) : $current['token'];
		$out['token'] = substr( $token, 0, 24 );
		if ( '' !== $out['token'] && 8 !== strlen( $out['token'] ) ) {
			add_settings_error( self::OPTION, 'nfmanuals_token', __( 'The token must contain 8 letters or digits.', 'notice-facile-manuals' ) );
			$out['token'] = $current['token'];
		}

		foreach ( array( 'brand_source', 'model_source', 'placement', 'language' ) as $key ) {
			$value       = isset( $input[ $key ] ) ? (string) $input[ $key ] : $current[ $key ];
			$out[ $key ] = array_key_exists( $value, $choices[ $key ] ) ? $value : self::defaults()[ $key ];
		}
		foreach ( array( 'brand_attribute', 'model_attribute', 'brand_meta', 'model_meta' ) as $key ) {
			$out[ $key ] = isset( $input[ $key ] ) ? substr( sanitize_key( $input[ $key ] ), 0, 64 ) : $current[ $key ];
		}
		$out['brand_fixed'] = isset( $input['brand_fixed'] ) ? substr( sanitize_text_field( $input['brand_fixed'] ), 0, 60 ) : $current['brand_fixed'];
		$out['credit']      = ! empty( $input['credit'] ) ? 1 : 0;
		$out['label']       = isset( $input['label'] ) ? substr( sanitize_text_field( $input['label'] ), 0, 60 ) : $current['label'];

		// No cache flush here: each cached lookup is signed with its brand, model, language and token,
		// so a change of source, language or token is looked up again on its own.
		return $out;
	}

	/**
	 * Label shown on the product page.
	 *
	 * @return string
	 */
	public static function label() {
		$label = self::get()['label'];
		return '' !== $label ? $label : __( 'User manual', 'notice-facile-manuals' );
	}

	/**
	 * Two-letter language of the manuals to look for.
	 *
	 * @return string
	 */
	public static function language() {
		$lang = self::get()['language'];
		if ( '' === $lang ) {
			$lang = strtolower( substr( determine_locale(), 0, 2 ) );
		}
		return preg_match( '/^[a-z]{2}$/', $lang ) ? $lang : 'en';
	}
}
