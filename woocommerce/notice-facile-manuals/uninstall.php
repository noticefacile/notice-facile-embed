<?php
/**
 * Removes the plugin options on uninstall. Cached lookups are transients and expire on their own.
 *
 * @package NoticeFacileManuals
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'nfmanuals_settings' );
delete_option( 'nfmanuals_cache_version' );
