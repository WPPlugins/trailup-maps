<?php
/**
 * Resolve a fixed-domain public map link and cache a local reference.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\CatalogGateway;
use TrailUp\Maps\Domain\Errors\CatalogServiceError;

/** Never fetch a user-supplied host. */
final readonly class ResolvePublicMapLink {
	/** Inject public integration ports.
	 *
	 * @param CatalogGateway    $catalog Catalog resolver.
	 * @param AddCatalogMap     $add Catalog cache action.
	 * @param CachePublisherMap $cache Publisher cache action.
	 * @param string            $local_origin Fixed environment origin.
	 */
	public function __construct( private CatalogGateway $catalog, private AddCatalogMap $add, private CachePublisherMap $cache, private string $local_origin ) {}
	/** Parse a link and use only its validated source identifier.
	 *
	 * @param string $url User link.
	 * @param int    $author Local author.
	 * @return array<string,mixed>
	 * @throws CatalogServiceError Unsupported URL.
	 */
	public function execute( string $url, int $author ): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Framework-independent action with strict fixed-origin and path allowlists.
		$parts  = parse_url( trim( $url ) );
		$origin = is_array( $parts ) ? ( $parts['scheme'] ?? '' ) . '://' . ( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) : '';
		if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ! in_array( $origin, array( 'https://trailup.pl', 'https://www.trailup.pl', $this->local_origin ), true ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed domain message, escaped at the REST boundary.
			throw new CatalogServiceError( 'Invalid public map reference.' ); }
		$path = $parts['path'] ?? '';
		if ( preg_match( '#^/trasy/([a-z0-9-]+)/?$#D', $path, $match ) ) {
			$map = $this->catalog->resolve( 'https://trailup.pl/trasy/' . $match[1] );
			return $this->add->execute( $map->id(), $author );
		}
		if ( preg_match( '#^/(mapy|kolekcje)/([a-f0-9-]{36})/?$#D', $path, $match ) ) {
			return $this->cache->execute( $match[2], $author, 'kolekcje' === $match[1] ? 'collection' : 'publisher' ); }
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed domain message, escaped at the REST boundary.
			throw new CatalogServiceError( 'Invalid public map reference.' );
	}
}
