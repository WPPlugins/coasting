<?php
/**
 * Removes the plugin's one setting when the plugin is deleted.
 *
 * @package coasting
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'coasting_settings' );
