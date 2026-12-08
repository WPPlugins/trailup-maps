<?php
/**
 * Classic Editor and Elementor shortcode adapter.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Shortcodes;

use TrailUp\Maps\Presentation\Blocks\MapRenderer;

/** Shortcode parsing cannot widen supported sources or inject iframe HTML. */
final readonly class MapShortcode {
	/**
	 * Inject shared presentation.
	 *
	 * @param MapRenderer $renderer Renderer.
	 */
	public function __construct( private MapRenderer $renderer ) {}

	/**
	 * Render an untrusted shortcode.
	 *
	 * @param array<string, string>|string $attributes Parsed attributes.
	 */
	public function render( array|string $attributes = array() ): string {
		$attributes = shortcode_atts(
			array(
				'source'    => 'catalog',
				'id'        => '',
				'eid'       => '',
				'local_id'  => '0',
				'title'     => '',
				'height'    => '0',
				'language'  => 'pl',
				'theme'     => 'light',
				'metrics'   => '1',
				'profile'   => '1',
				'caption'   => '0',
				'heading'   => '1',
				'alignment' => 'center',
			),
			is_array( $attributes ) ? $attributes : array(),
			'trailup_map'
		);
		try {
			return $this->renderer->render(
				array(
					'source'      => $attributes['source'],
					'sourceId'    => $attributes['id'],
					'localMapId'  => $attributes['local_id'],
					'embedId'     => $attributes['eid'],
					'title'       => $attributes['title'],
					'height'      => $attributes['height'],
					'language'    => $attributes['language'],
					'theme'       => $attributes['theme'],
					'showMetrics' => '1' === $attributes['metrics'],
					'showProfile' => '1' === $attributes['profile'],
					'showCaption' => '1' === $attributes['caption'],
					'alignment'   => $attributes['alignment'],
					'showTitle'   => '1' === $attributes['heading'],
				)
			);
		} catch ( \DomainException | \InvalidArgumentException ) {
			return '<p class="trailup-map-error">' . esc_html__( 'This route map is unavailable.', 'trailup-maps' ) . '</p>';
		}
	}
}
