<?php
/**
 * Local-only rendering of current and previously cached TrailUp oEmbeds.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Editor;

use TrailUp\Maps\Domain\Ports\MapLibrary;
use TrailUp\Maps\Domain\Models\PublicMapUrl;
use TrailUp\Maps\Presentation\Blocks\MapRenderer;

/** Rendering never resolves a route over HTTP or trusts a cached iframe. */
final readonly class LocalEmbeds {
	/** Inject local ports and the shared presentation renderer.
	 *
	 * @param MapLibrary  $library Local references.
	 * @param MapRenderer $renderer Shared renderer.
	 */
	public function __construct( private MapLibrary $library, private MapRenderer $renderer ) {}
	/** Register before WordPress attempts cached or remote oEmbed discovery. */
	public function register(): void {
		add_action(
			'init',
			function (): void {
				wp_embed_register_handler( 'trailup-maps-local', PublicMapUrl::PATTERN, fn( array $matches, array $attr, string $url ): string => $this->render( $url ), 5 );
			}
		);
		add_filter( 'pre_oembed_result', array( $this, 'filter' ), 10, 2 );
		add_filter( 'embed_oembed_html', array( $this, 'filter' ), 10, 2 );
	}
	/** Replace only TrailUp results, preserving other providers.
	 *
	 * @param mixed  $html Original provider result.
	 * @param string $url Public URL.
	 * @return mixed
	 */
	public function filter( mixed $html, string $url ): mixed {
		return null !== PublicMapUrl::canonical( $url ) ? $this->render( $url ) : $html;
	}
	/** Use the local record or a passive, escaped link.
	 *
	 * @param string $url Supported service URL.
	 */
	public function render( string $url ): string {
		$canonical = PublicMapUrl::canonical( $url );
		if ( null === $canonical ) {
			return '<a href="' . esc_url( $url ) . '" rel="nofollow noopener">' . esc_html( $url ) . '</a>';
		}
		$local = $this->library->find_url( $canonical ) ?? $this->library->find_url( $canonical . '/' );
		if ( $local ) {
			$source = $local['source'] ?? '';
			$id     = $local[ 'catalog' === $source ? 'routeId' : 'mapId' ] ?? '';
			return $this->renderer->render_block(
				array(
					'source'     => $source,
					'sourceId'   => $id,
					'localMapId' => $local['localMapId'] ?? 0,
				)
			);
		}
		return '<a href="' . esc_url( $canonical ) . '" rel="nofollow noopener">' . esc_html( $canonical ) . '</a>';
	}
}
