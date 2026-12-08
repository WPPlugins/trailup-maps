<?php
/**
 * Remove plugin preferences. Remote maps and local media are retained.
 *
 * @package TrailUpMaps
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}


$trailup_cleanup = static function (): void {
	wp_clear_scheduled_hook( 'trailup_maps_upgrade' );
	foreach ( array( 'trailup_maps_external_service', 'trailup_maps_capabilities_version', 'trailup_maps_connection', 'trailup_maps_pairing', 'trailup_maps_site_id', 'trailup_maps_data_version', 'trailup_maps_upgrade_lock', 'trailup_maps_refresh_lock' ) as $trailup_option ) {
		delete_option( $trailup_option );
	}
	foreach ( array( 'administrator', 'editor', 'author' ) as $trailup_role_name ) {
		$trailup_role = get_role( $trailup_role_name );
		if ( $trailup_role ) {
			$trailup_role->remove_cap( 'trailup_create_maps' );
			$trailup_role->remove_cap( 'trailup_edit_others_maps' );
		}
	}
};
if ( is_multisite() ) {
	$trailup_offset = 0;
	do {
		$trailup_sites = get_sites(
			array(
				'fields'  => 'ids',
				'number'  => 100,
				'offset'  => $trailup_offset,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);
		foreach ( $trailup_sites as $trailup_site ) {
			switch_to_blog( (int) $trailup_site );
			try {
				$trailup_cleanup();
			} finally {
				restore_current_blog();
			}
		}
		$trailup_count   = count( $trailup_sites );
		$trailup_offset += $trailup_count;
	} while ( 100 === $trailup_count );
} else {
	$trailup_cleanup();
}
