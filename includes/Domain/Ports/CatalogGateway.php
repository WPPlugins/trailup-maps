<?php
/**
 * Public service read port, independent of WordPress HTTP.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Ports;

use TrailUp\Maps\Domain\Models\PublicMap;

/** No publisher token is required for these operations. */
interface CatalogGateway {
	/** Search the catalog.
	 *
	 * @param array<string, string|int> $filters Public filters.
	 * @return array<string, mixed>
	 */
	public function search( array $filters ): array;
	/** Read public metadata in one bounded batch.
	 *
	 * @param string[] $ids Public catalog identifiers.
	 * @phpstan-param list<string> $ids
	 * @return array<string, mixed>
	 */
	public function metadata( array $ids ): array;
	/** Read current publication.
	 *
	 * @param string $route_id Public route identifier.
	 */
	public function get_map( string $route_id ): PublicMap;
	/** Resolve an approved route link.
	 *
	 * @param string $url Public route URL.
	 */
	public function resolve( string $url ): PublicMap;
}
