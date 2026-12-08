<?php
/**
 * Explicit external service opt-in, separate from any analytics.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Admin;

/** Standard Settings API supplies capability and nonce checks. */
final class SettingsPage {
	/** Register a site-local preference, without account pairing. */
	public function register(): void {
		add_action(
			'admin_menu',
			function (): void {
				$hook = add_submenu_page( 'trailup-maps', __( 'TrailUp Maps', 'trailup-maps' ), __( 'Settings', 'trailup-maps' ), 'manage_options', 'trailup-maps-settings', array( $this, 'render' ) );
				add_action( 'load-' . $hook, array( LibraryPage::class, 'enqueue' ) );
			},
			// WordPress needs the parent menu registered before deriving the submenu hook.
			11
		);
		add_action(
			'admin_init',
			static function (): void {
				register_setting(
					'trailup_maps',
					'trailup_maps_external_service',
					array(
						'type'              => 'boolean',
						'default'           => false,
						'sanitize_callback' => 'rest_sanitize_boolean',
						'show_in_rest'      => false,
					)
				);
				wp_add_privacy_policy_content( 'TrailUp Maps', '<p>' . esc_html__( 'If the site administrator enables TrailUp maps, the map player and map resources are loaded from TrailUp when a map approaches the visible part of an article. The reader IP address, the declared site host and a map instance identifier are transmitted to deliver the map. No article path or account token is included by the plugin. The plugin does not send analytics events. Pairing sends the blog URL, name and installation ID; map management sends the numeric WordPress user ID and permission to edit other authors\' maps.', 'trailup-maps' ) . '</p>' );
			}
		);
	}

	/** Show the external service disclosure and local preference. */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot manage TrailUp maps.', 'trailup-maps' ), '', array( 'response' => 403 ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'TrailUp Maps', 'trailup-maps' ); ?></h1>
			<p><?php esc_html_e( 'Public catalog maps work without a TrailUp account. Importing your GPX requires connecting the TrailUp account. A connected blog library also supports the planner and route collections.', 'trailup-maps' ); ?></p>
			<p><?php esc_html_e( 'Maps use the external TrailUp service. Enabling it allows automatic loading near the viewport and transmits the reader IP address, site host and map instance identifier to TrailUp. No TrailUp account is needed for catalog maps.', 'trailup-maps' ); ?></p>
			<p><a href="https://trailup.pl/polityka-prywatnosci" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'TrailUp privacy policy', 'trailup-maps' ); ?></a></p>
			<p><?php esc_html_e( 'The player includes visible TrailUp branding and links to the displayed route. The extra caption below a map is optional and off by default.', 'trailup-maps' ); ?></p>
			<p><?php esc_html_e( 'Connecting sends the blog URL, name and installation ID to TrailUp. Map management also sends your numeric WordPress user ID and permission to edit other authors\' maps.', 'trailup-maps' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'trailup_maps' ); ?>
				<input type="hidden" name="trailup_maps_external_service" value="0" />
				<label><input type="checkbox" name="trailup_maps_external_service" value="1" <?php checked( (bool) get_option( 'trailup_maps_external_service', false ) ); ?> /> <?php esc_html_e( 'Enable the external TrailUp map service', 'trailup-maps' ); ?></label>
				<?php submit_button(); ?>
			</form><div id="trailup-connection"></div>
			<h2><?php esc_html_e( 'Local diagnostics', 'trailup-maps' ); ?></h2>
			<div id="trailup-diagnostics"></div>
		</div>
		<?php
	}
}
