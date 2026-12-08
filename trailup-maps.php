<?php
/**
 * Plugin Name: TrailUp - Hiking Maps & GPX
 * Description: Embed TrailUp hiking maps, your GPX routes and route collections.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Author: TrailUp
 * Author URI: https://trailup.pl
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: trailup-maps
 * Domain Path: /languages
 *
 * @package TrailUpMaps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TRAILUP_MAPS_VERSION', '1.0.0' );
define( 'TRAILUP_MAPS_FILE', __FILE__ );
define( 'TRAILUP_MAPS_DIR', __DIR__ . '/' );

// @phpstan-ignore booleanOr.leftAlwaysFalse (The entrypoint must handle unsupported PHP before loading PHP 8.2 classes.)
if ( version_compare( PHP_VERSION, '8.2', '<' ) || ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			$screen = get_current_screen();
			if ( null === $screen || ( 'plugins' !== $screen->base && false === strpos( $screen->id, 'trailup-maps' ) ) ) {
				return;
			}
			// @phpstan-ignore ternary.alwaysFalse (The unsupported-PHP notice must run on older PHP; analysis targets PHP 8.2+.)
			$message = version_compare( PHP_VERSION, '8.2', '<' )
				? __( 'TrailUp Maps requires PHP 8.2 or newer. Ask your hosting provider to update PHP.', 'trailup-maps' )
				: __( 'TrailUp Maps is missing required plugin files. Reinstall the complete plugin ZIP from Plugins > Add New Plugin > Upload Plugin.', 'trailup-maps' );
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		}
	);
	return;
}

require_once __DIR__ . '/vendor/autoload.php';
register_activation_hook( __FILE__, array( \TrailUp\Maps\Infrastructure\Persistence\Installer::class, 'activate' ) );
add_action(
	'plugins_loaded',
	static function (): void {
		( new TrailUp\Maps\Plugin() )->boot();
	}
);
