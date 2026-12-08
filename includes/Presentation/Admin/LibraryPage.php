<?php
/**
 * Shared blog library and account-free catalog picker.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Admin;

/** Only authorized editors receive the picker application. */
final class LibraryPage {
	/** Add the library menu and scoped assets. */
	public function register(): void {
		add_action(
			'admin_menu',
			function (): void {
				$hook = add_menu_page( 'TrailUp', 'TrailUp', 'trailup_create_maps', 'trailup-maps', array( $this, 'render' ), 'dashicons-location-alt' );
				add_submenu_page( 'trailup-maps', __( 'TrailUp maps', 'trailup-maps' ), __( 'Add map', 'trailup-maps' ), 'trailup_create_maps', 'trailup-maps', array( $this, 'render' ) );
				$library_hook = add_submenu_page( 'trailup-maps', __( 'Map library', 'trailup-maps' ), __( 'Map library', 'trailup-maps' ), 'trailup_create_maps', 'trailup-maps-library', array( $this, 'render_library' ) );
				add_action( 'load-' . $library_hook, array( self::class, 'enqueue' ) );
				$submissions_hook = add_submenu_page( 'trailup-maps', __( 'Submissions to TrailUp', 'trailup-maps' ), __( 'Submissions to TrailUp', 'trailup-maps' ), 'trailup_create_maps', 'trailup-maps-submissions', array( $this, 'render_submissions' ) );
				add_action( 'load-' . $submissions_hook, array( self::class, 'enqueue' ) );
				add_action(
					'load-' . $hook,
					function (): void {
						self::enqueue();
					}
				);
			}
		);
	}
	/** Enqueue the shared library and settings application. */
	public static function enqueue(): void {
		$asset = \TrailUp\Maps\Presentation\Assets::load( 'admin' );
		if ( null === $asset ) {
			return; }
		wp_enqueue_script( 'trailup-maps-admin', plugins_url( 'build/admin.js', TRAILUP_MAPS_FILE ), $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( 'trailup-maps-admin', plugins_url( 'build/admin.css', TRAILUP_MAPS_FILE ), array( 'wp-components' ), $asset['version'] );
		self::configure_script( 'trailup-maps-admin' );
	}

	/** Configure public UI flags; never credentials.
	 *
	 * @param string $handle Registered editor script.
	 */
	public static function configure_script( string $handle ): void {
		wp_add_inline_script(
			$handle,
			'window.trailupMaps = ' . wp_json_encode(
				array(
					'serviceEnabled'   => (bool) get_option( 'trailup_maps_external_service', false ),
					'canManageOptions' => current_user_can( 'manage_options' ),
					'previewOrigin'    => ( new \TrailUp\Maps\Infrastructure\Api\ServiceConfig() )->embed_origin(),
					'settingsUrl'      => admin_url( 'admin.php?page=trailup-maps-settings' ),
					'catalogUrl'       => admin_url( 'admin.php?page=trailup-maps' ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
		wp_set_script_translations( $handle, 'trailup-maps', TRAILUP_MAPS_DIR . 'languages' );
	}
	/** Render the protected library entry point. */
	public function render(): void {
		$this->render_view( 'browse' );
	}
	/** Render saved maps as an independent sidebar page. */
	public function render_library(): void {
		$this->render_view( 'library' );
	}
	/** Render the optional catalog submission history. */
	public function render_submissions(): void {
		$this->render_view( 'submissions' );
	}
	/** Render a scoped admin view.
	 *
	 * @param string $view Selected page.
	 */
	private function render_view( string $view ): void {
		if ( ! current_user_can( 'trailup_create_maps' ) ) {
			wp_die( esc_html__( 'You cannot manage TrailUp maps.', 'trailup-maps' ), '', array( 'response' => 403 ) ); }
		echo '<div class="wrap trailup-admin"><div id="trailup-library" data-view="' . esc_attr( $view ) . '"></div></div>';
	}
}
