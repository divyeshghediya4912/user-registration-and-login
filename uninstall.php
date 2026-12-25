<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Removes the plugin's settings and any unconfirmed email changes started in the profile form.
 * Registered users and their profile data are never touched.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// user meta is shared by every site in a network, so one call covers it
delete_metadata( 'user', 0, '_dew_new_email', '', true );

$dew_options = array( 'dew_settings', 'dew_rl_installed_time', 'dew_rl_review_notice' );

if ( is_multisite() && function_exists( 'get_sites' ) ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $dew_site_id ) {
		switch_to_blog( $dew_site_id );
		array_map( 'delete_option', $dew_options );
		restore_current_blog();
	}
} else {
	array_map( 'delete_option', $dew_options );
}
