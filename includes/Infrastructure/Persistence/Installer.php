<?php
/**
 * Site-local activation, capabilities and resumable metadata upgrades.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Persistence;

use TrailUp\Maps\Infrastructure\Security\OptionLease;

/** Updates run on ordinary requests too, because plugin updates do not fire activation. */
final class Installer {
	/** Scalar metadata schema version. */
	public const DATA_VERSION = '2';
	/** Attach bounded upgrades and new multisite initialization. */
	public function register(): void {
		add_action( 'init', array( $this, 'upgrade' ), 11 );
		add_action( 'trailup_maps_upgrade', array( $this, 'upgrade' ) );
		add_action( 'wp_initialize_site', array( $this, 'initialize_site' ), 200 );
	}
	/** Activate each site, restoring context even if an upgrade fails.
	 *
	 * @param bool $network_wide Network activation.
	 */
	public static function activate( bool $network_wide = false ): void {
		$installer = new self();
		if ( ! is_multisite() || ! $network_wide ) {
			$installer->upgrade();
			return;
		}
		$offset = 0;
		do {
			$sites = get_sites(
				array(
					'fields'  => 'ids',
					'number'  => 100,
					'offset'  => $offset,
					'orderby' => 'id',
					'order'   => 'ASC',
				)
			);
			foreach ( $sites as $id ) {
				switch_to_blog( (int) $id );
				try {
					$installer->upgrade();
				} finally {

					restore_current_blog();
				}
			}
			$count   = count( $sites );
			$offset += $count;
		} while ( 100 === $count );
	}
	/** Initialize only when the plugin is network active.
	 *
	 * @param \WP_Site $site Initialized site.
	 */
	public function initialize_site( \WP_Site $site ): void {
		$active = get_site_option( 'active_sitewide_plugins', array() );
		if ( ! is_array( $active ) || ! isset( $active[ plugin_basename( TRAILUP_MAPS_FILE ) ] ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		try {
			$this->upgrade();
		} finally {

			restore_current_blog();
		}
	}
	/** Install roles once and migrate at most 100 records of each kind per request. */
	public function upgrade(): void {
		if ( '2' !== get_option( 'trailup_maps_capabilities_version' ) ) {
			foreach ( array( 'administrator', 'editor', 'author' ) as $name ) {
				$role = get_role( $name );
				if ( $role ) {
					$role->add_cap( 'trailup_create_maps' );
					if ( 'author' !== $name ) {
						$role->add_cap( 'trailup_edit_others_maps' );
					}
				}
			}
			update_option( 'trailup_maps_capabilities_version', '2', false );
		}
		if ( self::DATA_VERSION === get_option( 'trailup_maps_data_version' ) ) {
			return;
		}
		$lease = new OptionLease( 'trailup_maps_upgrade_lock' );
		if ( ! $lease->acquire() ) {
			return;
		}
		try {
			$maps = get_posts(
				array(
					'post_type'      => 'trailup_map',
					'post_status'    => 'any',
					'posts_per_page' => 100,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded upgrade batch.
					'meta_query'     => array(
						array(
							'key'     => '_trailup_canonical_url',
							'compare' => 'NOT EXISTS',
						),
					),
				)
			);
			foreach ( $maps as $post ) {
				self::backfill_map( $post->ID );
			}
			$posts = get_posts(
				array(
					'post_type'      => array_values( get_post_types() ),
					'post_status'    => 'any',
					'posts_per_page' => 100,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded legacy index upgrade.
					'meta_query'     => array(
						array(
							'key'     => '_trailup_map_usage',
							'compare' => 'EXISTS',
						),
					),
				)
			);
			$usage = new WordPressMapUsage();
			foreach ( $posts as $post ) {
				$usage->index( $post->ID, $post );
			}
			if ( count( $maps ) < 100 && count( $posts ) < 100 ) {
				update_option( 'trailup_maps_data_version', self::DATA_VERSION, false );
				wp_clear_scheduled_hook( 'trailup_maps_upgrade' );
			} elseif ( ! wp_next_scheduled( 'trailup_maps_upgrade' ) ) {
				wp_schedule_single_event( time() + 10, 'trailup_maps_upgrade' );
			}
		} finally {

			$lease->release();
		}
	}
	/** Extract scalars through PHP rather than depending on serialized byte layouts.
	 *
	 * @param int $id Local map.
	 */
	public static function backfill_map( int $id ): void {
		$data = get_post_meta( $id, '_trailup_manifest', true );
		$data = is_array( $data ) ? $data : array();
		foreach ( array(
			'source'       => '_trailup_source',
			'canonicalUrl' => '_trailup_canonical_url',
		) as $field => $key ) {
			update_post_meta( $id, $key, isset( $data[ $field ] ) && is_string( $data[ $field ] ) ? $data[ $field ] : '' );
		}
	}
}
