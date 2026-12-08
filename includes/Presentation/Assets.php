<?php
/**
 * Read and validate generated assets once per request.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation;

/** Incomplete installs retain static content and show a scoped administrator notice. */
final class Assets {
	/** Validated request-local build metadata.
	 *
	 * @var array<string,array{dependencies:list<non-empty-string>,version:string}|null> */
	private static array $cache = array();
	/** Read a known build entry.
	 *
	 * @param string $entry Frontend or admin entry.
	 * @return array{dependencies:list<non-empty-string>,version:string}|null
	 */
	public static function load( string $entry ): ?array {
		if ( array_key_exists( $entry, self::$cache ) ) {
			return self::$cache[ $entry ];
		}
		$asset = null;
		$path  = TRAILUP_MAPS_DIR . 'build/' . $entry;
		$style = 'frontend' === $entry ? 'style-frontend.css' : 'admin.css';
		if ( in_array( $entry, array( 'frontend', 'admin' ), true ) && is_readable( $path . '.asset.php' ) && is_readable( $path . '.js' ) && is_readable( TRAILUP_MAPS_DIR . 'build/' . $style ) ) {
			$data = require $path . '.asset.php';
			if ( is_array( $data ) && isset( $data['dependencies'], $data['version'] ) && is_array( $data['dependencies'] ) && is_string( $data['version'] ) && '' !== $data['version'] ) {
				$valid = true;
				foreach ( $data['dependencies'] as $dependency ) {
					if ( ! is_string( $dependency ) || '' === $dependency ) {
						$valid = false;
						break;
					}
				}
				if ( $valid ) {
					$asset = array(
						'dependencies' => array_values( $data['dependencies'] ),
						'version'      => $data['version'],
					);
				}
			}
		}
		self::$cache[ $entry ] = $asset;
		if ( null === $asset ) {
			add_action( 'admin_notices', array( self::class, 'notice' ) );
		}
		return $asset;
	}
	/** Explain recovery only to administrators. */
	public static function notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( null === $screen || ( 'plugins' !== $screen->base && false === strpos( $screen->id, 'trailup-maps' ) ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'TrailUp Maps is missing required plugin files. Reinstall the complete plugin ZIP from Plugins > Add New Plugin > Upload Plugin.', 'trailup-maps' ) . '</p></div>';
	}
}
