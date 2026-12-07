<?php
/**
 * Plugin Name:       Notice Facile Manuals for WooCommerce
 * Plugin URI:        https://www.notice-facile.com/extension-manuals.html
 * Description:       Adds a "User manual" link to your product pages, pointing to the free manual of the exact model on notice-facile.com. Nothing is shown when no manual exists.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Notice Facile
 * Author URI:        https://www.notice-facile.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       notice-facile-manuals
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package NoticeFacileManuals
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NFMANUALS_VERSION', '1.1.0' );
define( 'NFMANUALS_FILE', __FILE__ );
define( 'NFMANUALS_DIR', plugin_dir_path( __FILE__ ) );
define( 'NFMANUALS_SERVICE', 'https://www.notice-facile.com' );

require_once NFMANUALS_DIR . 'includes/class-nfmanuals-settings.php';
require_once NFMANUALS_DIR . 'includes/class-nfmanuals-matcher.php';
require_once NFMANUALS_DIR . 'includes/class-nfmanuals-frontend.php';
require_once NFMANUALS_DIR . 'includes/class-nfmanuals-admin.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', NFMANUALS_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		NFMANUALS_Frontend::init();
		if ( is_admin() ) {
			NFMANUALS_Admin::init();
		}
	}
);
