<?php
/**
 * Prepare an account-free embed, without network requests.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Models\DisplaySettings;
use TrailUp\Maps\Domain\Models\MapReference;
use TrailUp\Maps\Domain\Ports\EmbedUrlProvider;

/** Rendering is independent of remote API availability. */
final readonly class PrepareEmbed {
	/**
	 * Inject the public URL port.
	 *
	 * @param EmbedUrlProvider $urls URL provider.
	 */
	public function __construct( private EmbedUrlProvider $urls ) {}

	/**
	 * Prepare a public iframe address.
	 *
	 * @param MapReference    $map Public map.
	 * @param DisplaySettings $settings Display options.
	 * @param string          $site Normalized host.
	 * @param string          $embed_id Stable block identifier.
	 * @throws \InvalidArgumentException Invalid instance identifier.
	 */
	public function execute( MapReference $map, DisplaySettings $settings, string $site, string $embed_id ): string {
		if ( ! MapReference::is_uuid( $embed_id ) ) {
			throw new \InvalidArgumentException( 'Invalid embed identifier.' );
		}
		return $this->urls->build( $map, $settings, $site, $embed_id );
	}
}
