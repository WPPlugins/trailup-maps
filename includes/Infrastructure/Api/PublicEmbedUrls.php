<?php
/**
 * URL adapter for the planned lightweight TrailUp player.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Api;

use TrailUp\Maps\Domain\Models\DisplaySettings;
use TrailUp\Maps\Domain\Models\MapReference;
use TrailUp\Maps\Domain\Ports\EmbedUrlProvider;

/** This adapter does not use the legacy Angular embed. */
final readonly class PublicEmbedUrls implements EmbedUrlProvider {
	/**
	 * Configure a fixed origin in the composition root.
	 *
	 * @param string $origin Approved player origin.
	 */
	public function __construct( private string $origin = 'https://trailup.pl' ) {}

	/**
	 * Build the public iframe address without article paths or credentials.
	 *
	 * @param MapReference    $map Public source.
	 * @param DisplaySettings $settings Display options.
	 * @param string          $site Declared host.
	 * @param string          $embed_id Stable block identifier.
	 */
	public function build( MapReference $map, DisplaySettings $settings, string $site, string $embed_id ): string {
		$host = strtolower( rtrim( $site, '.' ) );
		if ( strlen( $host ) > 253 || 1 !== preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $host ) ) {
			$host = '';
		}
		$query = array(
			'lang'    => $settings->language,
			'theme'   => $settings->theme,
			'metrics' => $settings->metrics ? '1' : '0',
			'profile' => $settings->profile ? '1' : '0',
			'eid'     => $embed_id,
		);
		if ( ! $settings->title ) {
			$query['heading'] = '0'; }
		if ( '' !== $host ) {
			$query['site'] = $host;
		}
		return $this->origin . '/embed/' . $map->source . '/' . rawurlencode( strtolower( $map->id ) ) . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
	}
}
