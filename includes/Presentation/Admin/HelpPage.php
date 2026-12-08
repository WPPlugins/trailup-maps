<?php
/**
 * Local help and safe diagnostics.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Admin;

/** No automatic error reporting or remote diagnostics. */
final class HelpPage {
	/** Register below the library. */
	public function register(): void {
		add_action(
			'admin_menu',
			function (): void {
				add_submenu_page( 'trailup-maps', __( 'TrailUp help', 'trailup-maps' ), __( 'Help', 'trailup-maps' ), 'trailup_create_maps', 'trailup-maps-help', array( $this, 'render' ) );
			},
			11
		);
	}
	/** Render translated instructions and non-sensitive environment details. */
	public function render(): void {
		if ( ! current_user_can( 'trailup_create_maps' ) ) {
			return; }
		echo '<div class="wrap"><h1>' . esc_html__( 'TrailUp help', 'trailup-maps' ) . '</h1><ol>';
		foreach ( array(
			__( 'Enable the external service in Settings. Public catalog maps work without an account.', 'trailup-maps' ),
			__( 'Choose a catalog route or paste its TrailUp link. Gutenberg offers a TrailUp block; Classic Editor has an Add TrailUp map button.', 'trailup-maps' ),
			__( 'Connect TrailUp once to import GPX, open the planner or create collections. Review the private draft and confirm before publishing.', 'trailup-maps' ),
			__( 'Maps load automatically near the reader viewport. If the service is unavailable, the local image remains visible.', 'trailup-maps' ),
			__( 'Use the blog library to rename or duplicate a local reference and check its usage before updating a published map.', 'trailup-maps' ),
		) as $instruction ) {
			echo '<li>' . esc_html( $instruction ) . '</li>'; }
		echo '</ol><h2>' . esc_html__( 'Local diagnostics', 'trailup-maps' ) . '</h2><p>' . esc_html( 'TrailUp ' . TRAILUP_MAPS_VERSION . ' | WordPress ' . get_bloginfo( 'version' ) . ' | PHP ' . PHP_VERSION ) . '</p><p>' . esc_html__( 'No account tokens, GPX files or article URLs are included in diagnostics or sent automatically.', 'trailup-maps' ) . '</p></div>';
	}
}
