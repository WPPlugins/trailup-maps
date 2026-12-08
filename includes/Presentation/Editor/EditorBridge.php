<?php
/**
 * Classic Editor picker entry point.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Editor;

use TrailUp\Maps\Presentation\Admin\LibraryPage;

/** Both editors use the shared picker and the same shortcode renderer. */
final readonly class EditorBridge {
	/** Register the Classic Editor picker. */
	public function register(): void {
		add_action( 'media_buttons', array( $this, 'button' ) );
	}
	/** Render the picker entry only for an authorized Classic Editor. */
	public function button(): void {
		global $post;
		if ( ! current_user_can( 'trailup_create_maps' ) || ( $post instanceof \WP_Post && use_block_editor_for_post( $post ) ) ) {
			return; }
		LibraryPage::enqueue();
		echo '<button type="button" class="button" id="trailup-classic-picker">' . esc_html__( 'Add TrailUp map', 'trailup-maps' ) . '</button><div id="trailup-classic"></div>';
	}
}
