<?php
/**
 * Account-free server-side catalog HTTP adapter.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Api;

use TrailUp\Maps\Domain\Errors\CatalogServiceError;
use TrailUp\Maps\Domain\Models\PublicMap;
use TrailUp\Maps\Domain\Models\MapReference;
use TrailUp\Maps\Domain\Ports\CatalogGateway;

/** No token, cookies or caller-controlled HTTP destination is used. */
final readonly class WordPressCatalogClient implements CatalogGateway {
	/** Inject fixed configuration.
	 *
	 * @param ServiceConfig $config Service configuration.
	 */
	public function __construct( private ServiceConfig $config ) {}
	/** Search approved public routes.
	 *
	 * @param array<string, string|int> $filters Filters.
	 * @return array<string, mixed>
	 */
	public function search( array $filters ): array {
		return $this->json( '/api/v1/publishers/catalog?' . http_build_query( $filters ) );
	}
	/** Read public metadata without separate requests for each card.
	 *
	 * @param string[] $ids Public identifiers.
	 * @phpstan-param list<string> $ids
	 * @return array<string, mixed>
	 */
	public function metadata( array $ids ): array {
		$validated = array_map( static fn ( string $id ): string => ( new MapReference( 'catalog', $id ) )->id, array_slice( $ids, 0, 100 ) );
		return $this->json( '/api/v1/publishers/catalog/maps?' . http_build_query( array( 'ids' => implode( ',', $validated ) ) ) );
	}
	/** Read current publication.
	 *
	 * @param string $route_id Public identifier.
	 */
	public function get_map( string $route_id ): PublicMap {
		$reference = new MapReference( 'catalog', $route_id );
		return $this->manifest( $this->json( '/api/v1/embeds/catalog/' . rawurlencode( $reference->id ) ) );
	}
	/** Resolve a public route URL.
	 *
	 * @param string $url Public URL.
	 */
	public function resolve( string $url ): PublicMap {
		return $this->manifest( $this->json( '/api/v1/embeds/catalog/resolve?' . http_build_query( array( 'url' => $url ) ) ) );
	}
	/** Parse current manifest at the transport boundary.
	 *
	 * @param array<string, mixed> $data Response.
	 * @throws CatalogServiceError Invalid service URL.
	 */
	private function manifest( array $data ): PublicMap {
		$map = new PublicMap( $data );
		if ( ! $this->config->is_route_url( $map->text( 'canonicalUrl' ) ) ) {
			throw new CatalogServiceError( 'Invalid catalog canonical URL.' );
		}
		return $map;
	}
	/** Fetch JSON from the fixed origin.
	 *
	 * @param string $path Internal API path.
	 * @return array<string, mixed>
	 * @throws CatalogServiceError Network or contract failure.
	 */
	private function json( string $path ): array {
		$url      = $this->config->api_origin() . $path;
		$args     = array(
			'timeout'             => 12,
			'redirection'         => 0,
			'limit_response_size' => 512 * 1024,
			'headers'             => array( 'Accept' => 'application/json' ),
			'cookies'             => array(),
		);
		$response = $this->config->is_loopback( $url ) ? wp_remote_get( $url, $args ) : wp_safe_remote_get( $url, $args );
		$status   = wp_remote_retrieve_response_code( $response );
		if ( ! is_wp_error( $response ) && in_array( $status, array( 400, 404, 410, 422, 429 ), true ) ) {
			$failure = match ( $status ) {
				404, 410 => \TrailUp\Maps\Domain\Errors\CatalogFailure::NotFound,
				429 => \TrailUp\Maps\Domain\Errors\CatalogFailure::RateLimited,
				default => \TrailUp\Maps\Domain\Errors\CatalogFailure::InvalidInput,
			};
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed text and domain category, escaped at presentation.
			throw new CatalogServiceError( 'The TrailUp catalog is temporarily unavailable or the route is no longer public.', failure: $failure );
		}
		if ( is_wp_error( $response ) || 200 !== $status ) {
			throw new CatalogServiceError( 'The TrailUp catalog is temporarily unavailable or the route is no longer public.' );
		}
		try {
			$data = json_decode( wp_remote_retrieve_body( $response ), true, 32, JSON_THROW_ON_ERROR );
		} catch ( \JsonException $error ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Previous exception is diagnostic context, not rendered output.
			throw new CatalogServiceError( 'Invalid catalog response.', 0, $error );
		}
		if ( ! is_array( $data ) || array_is_list( $data ) ) {
			throw new CatalogServiceError( 'Invalid catalog response shape.' );
		}
		return $data;
	}
}
