<?php
/**
 * Product page output: tab, block below the summary, or shortcode.
 *
 * @package NoticeFacileManuals
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the manual link in the HTML of the product page. Nothing is rendered when the shop has no token
 * or when no manual exists for the product.
 */
class NFMANUALS_Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'notice_facile_manual', array( __CLASS__, 'shortcode' ) );
		if ( is_admin() ) {
			return;
		}
		$placement = NFMANUALS_Settings::get()['placement'];
		if ( 'tab' === $placement ) {
			add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'tab' ), 40 );
		} elseif ( 'summary' === $placement ) {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'summary' ), 25 );
		}
	}

	/**
	 * Product currently displayed.
	 *
	 * @return WC_Product|null
	 */
	private static function current_product() {
		global $product;
		if ( $product instanceof WC_Product ) {
			return $product;
		}
		$p = is_singular( 'product' ) ? wc_get_product( get_the_ID() ) : null;
		return $p instanceof WC_Product ? $p : null;
	}

	/**
	 * Link markup.
	 *
	 * @param array $manual Manual (url, title).
	 * @return string
	 */
	private static function link( $manual ) {
		$title = '' !== $manual['title'] ? $manual['title'] : NFMANUALS_Settings::label();
		return sprintf(
			'<a class="nfmanuals-manual-link" href="%1$s" target="_blank" rel="nofollow noopener">%2$s</a>',
			esc_url( $manual['url'] ),
			esc_html( $title )
		);
	}

	/**
	 * Optional visible credit, shown only when the administrator ticked the option. The anchor is the brand
	 * name only, the link is visible and keeps rel="nofollow".
	 *
	 * @return string
	 */
	private static function credit() {
		if ( empty( NFMANUALS_Settings::get()['credit'] ) ) {
			return '';
		}
		return sprintf(
			' <small class="nfmanuals-credit">%s</small>',
			sprintf(
				/* translators: %s: link to the Notice Facile website (brand name). */
				esc_html__( 'Manuals by %s', 'notice-facile-manuals' ),
				'<a href="' . esc_url( NFMANUALS_SERVICE . '/' ) . '" target="_blank" rel="nofollow noopener">Notice Facile</a>'
			)
		);
	}

	/**
	 * Adds the "User manual" tab when a manual exists.
	 *
	 * @param array $tabs Product tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$product = self::current_product();
		if ( $product && NFMANUALS_Matcher::manual( $product ) ) {
			$tabs['nfmanuals_manual'] = array(
				'title'    => NFMANUALS_Settings::label(),
				'priority' => 35,
				'callback' => array( __CLASS__, 'tab_content' ),
			);
		}
		return $tabs;
	}

	/**
	 * Tab content.
	 */
	public static function tab_content() {
		$product = self::current_product();
		$manual  = $product ? NFMANUALS_Matcher::manual( $product ) : null;
		if ( ! $manual ) {
			return;
		}
		echo '<div class="nfmanuals-manual nfmanuals-manual--tab">';
		echo '<h2>' . esc_html( NFMANUALS_Settings::label() ) . '</h2>';
		echo '<p>' . self::link( $manual ) . self::credit() . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link() and credit().
		echo '</div>';
	}

	/**
	 * Block below the short description.
	 */
	public static function summary() {
		echo self::block(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in block().
	}

	/**
	 * Inline block: "Label: link".
	 *
	 * @param WC_Product|null $product Product (current one when null).
	 * @return string
	 */
	private static function block( $product = null ) {
		$product = $product ? $product : self::current_product();
		$manual  = $product ? NFMANUALS_Matcher::manual( $product ) : null;
		if ( ! $manual ) {
			return '';
		}
		return sprintf(
			'<p class="nfmanuals-manual nfmanuals-manual--inline"><span class="nfmanuals-manual-label">%1$s</span> %2$s%3$s</p>',
			esc_html(
				sprintf(
					/* translators: %s: label, for example "User manual". */
					_x( '%s:', 'label before the link', 'notice-facile-manuals' ),
					NFMANUALS_Settings::label()
				)
			),
			self::link( $manual ),
			self::credit()
		);
	}

	/**
	 * [notice_facile_manual id="123"] shortcode (id optional on a product page).
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		if ( is_admin() ) {
			return '';
		}
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'notice_facile_manual' );
		$id      = absint( $atts['id'] );
		$product = $id ? wc_get_product( $id ) : self::current_product();
		return $product instanceof WC_Product ? self::block( $product ) : '';
	}
}
