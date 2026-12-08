<?php
/**
 * Removes plugin options and transients when the plugin is deleted.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'flodesk_api_key' );
delete_transient( 'flodesk_segments_options' );
