<?php
/**
 * Server-side lookup of the manual matching a product, with caching.
 *
 * @package NoticeFacileManuals
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the "brand model" reference of a product and asks notice-facile.com for the matching manual.
 * Results are cached per product in a transient: 7 days when a manual is found, 1 day when none exists,
 * 1 hour when the service could not be reached.
 */
class NFMANUALS_Matcher {

	const CACHE_VERSION_OPTION = 'nfmanuals_cache_version';

	/**
	 * Invalidates every cached lookup (settings change, admin request).
	 */
	public static function flush_cache() {
		update_option( self::CACHE_VERSION_OPTION, (int) get_option( self::CACHE_VERSION_OPTION, 1 ) + 1, true );
	}

	/**
	 * First non-empty value of a product attribute (taxonomy or local attribute).
	 *
	 * @param WC_Product $product Product.
	 * @param string     $name    Attribute name, for example pa_brand.
	 * @return string
	 */
	private static function attribute( $product, $name ) {
		if ( '' === $name ) {
			return '';
		}
		$value = (string) $product->get_attribute( $name );
		if ( '' === $value && 0 !== strpos( $name, 'pa_' ) ) {
			$value = (string) $product->get_attribute( 'pa_' . $name );
		}
		$parts = array_map( 'trim', explode( ',', $value ) );
		return (string) reset( $parts );
	}

	/**
	 * Brand of the product according to the settings.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $s       Settings.
	 * @return string
	 */
	private static function brand( $product, $s ) {
		switch ( $s['brand_source'] ) {
			case 'taxonomy':
				if ( ! taxonomy_exists( 'product_brand' ) ) {
					return '';
				}
				$terms = get_the_terms( $product->get_id(), 'product_brand' );
				return ( is_array( $terms ) && $terms ) ? $terms[0]->name : '';
			case 'attribute':
				return self::attribute( $product, $s['brand_attribute'] );
			case 'meta':
				return '' !== $s['brand_meta'] ? (string) $product->get_meta( $s['brand_meta'], true ) : '';
			case 'fixed':
				return $s['brand_fixed'];
		}
		return '';
	}

	/**
	 * Model of the product according to the settings.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $s       Settings.
	 * @return string
	 */
	private static function model( $product, $s ) {
		switch ( $s['model_source'] ) {
			case 'sku':
				return (string) $product->get_sku();
			case 'attribute':
				return self::attribute( $product, $s['model_attribute'] );
			case 'meta':
				return '' !== $s['model_meta'] ? (string) $product->get_meta( $s['model_meta'], true ) : '';
			case 'title':
				return wp_strip_all_tags( $product->get_name() );
		}
		return '';
	}

	/**
	 * "Brand Model" reference sent to the service, or an empty string.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function reference( $product ) {
		$s     = NFMANUALS_Settings::get();
		$brand = trim( self::brand( $product, $s ) );
		$model = trim( self::model( $product, $s ) );
		if ( '' === $model ) {
			return '';
		}
		$ref = ( '' !== $brand && false === stripos( $model, $brand ) ) ? $brand . ' ' . $model : $model;
		/**
		 * Filters the "brand model" reference used to find the manual of a product.
		 *
		 * @param string     $ref     Reference.
		 * @param WC_Product $product Product.
		 */
		$ref = (string) apply_filters( 'nfmanuals_product_reference', $ref, $product );
		return trim( mb_substr( preg_replace( '/\s+/u', ' ', $ref ), 0, 120 ) );
	}

	/**
	 * Manual of a product: array( 'url' => ..., 'title' => ... ) or null.
	 *
	 * @param WC_Product $product Product.
	 * @return array|null
	 */
	public static function manual( $product ) {
		static $memo = array();

		$s = NFMANUALS_Settings::get();
		if ( ! $product instanceof WC_Product || '' === $s['token'] ) {
			return null;
		}
		$id = $product->get_id();
		if ( array_key_exists( $id, $memo ) ) {
			return $memo[ $id ];
		}
		$ref = self::reference( $product );
		if ( '' === $ref ) {
			$memo[ $id ] = null;
			return null;
		}
		$lang  = NFMANUALS_Settings::language();
		$key   = 'nfmanuals_' . md5( get_option( self::CACHE_VERSION_OPTION, 1 ) . '|' . $id );
		$sig   = md5( $ref . '|' . $lang . '|' . $s['token'] );
		$entry = get_transient( $key );

		if ( ! is_array( $entry ) || ! isset( $entry['sig'] ) || $entry['sig'] !== $sig ) {
			$entry = self::fetch( $ref, $lang, $s['token'], get_permalink( $id ) );
			$ttl   = HOUR_IN_SECONDS;
			if ( 'found' === $entry['status'] ) {
				$ttl = WEEK_IN_SECONDS;
			} elseif ( 'none' === $entry['status'] ) {
				$ttl = DAY_IN_SECONDS;
			}
			$entry['sig'] = $sig;
			set_transient( $key, $entry, $ttl );
		}
		$memo[ $id ] = ( 'found' === $entry['status'] ) ? array(
			'url'   => $entry['url'],
			'title' => $entry['title'],
		) : null;
		return $memo[ $id ];
	}

	/**
	 * Calls the notice-facile.com matching service.
	 *
	 * @param string $ref       Brand and model.
	 * @param string $lang      Two-letter language.
	 * @param string $token     Shop token.
	 * @param string $permalink Product page URL (sent as Referer for the coverage dashboard).
	 * @return array
	 */
	private static function fetch( $ref, $lang, $token, $permalink ) {
		$url      = NFMANUALS_SERVICE . '/embed_match.php?' . http_build_query(
			array(
				'token' => $token,
				'lang'  => $lang,
				'ref'   => $ref,
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 4,
				'redirection' => 1,
				'user-agent'  => 'NoticeFacileManuals/' . NFMANUALS_VERSION . '; ' . home_url( '/' ),
				'headers'     => array(
					'Accept'  => 'application/json',
					'Referer' => (string) $permalink,
				),
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return array( 'status' => 'error' );
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return array( 'status' => 'error' );
		}
		if ( empty( $data['found'] ) ) {
			return array( 'status' => isset( $data['error'] ) ? 'error' : 'none' );
		}
		$link = isset( $data['url'] ) ? (string) $data['url'] : '';
		if ( 'https' !== wp_parse_url( $link, PHP_URL_SCHEME ) || 'www.notice-facile.com' !== wp_parse_url( $link, PHP_URL_HOST ) ) {
			return array( 'status' => 'error' );
		}
		return array(
			'status' => 'found',
			'url'    => esc_url_raw( $link ),
			'title'  => sanitize_text_field( isset( $data['title'] ) ? (string) $data['title'] : '' ),
		);
	}
}
