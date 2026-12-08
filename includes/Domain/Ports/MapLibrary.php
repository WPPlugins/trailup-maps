<?php
/**
 * Local map reference persistence port.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Ports;

use TrailUp\Maps\Domain\Models\PublicMap;

/** Only public reference metadata and local preview information are persisted. */
interface MapLibrary {
	/** List shared catalog references.
	 *
	 * @param int    $limit Page size.
	 * @param int    $offset Page offset.
	 * @param string $query Local title search.
	 * @param string $source Optional source filter, or routes to exclude collections.
	 * @return array{items:list<array<string,mixed>>,limit:int,offset:int,total:int,hasMore:bool}
	 */
	public function list_maps( int $limit = 50, int $offset = 0, string $query = '', string $source = '' ): array;
	/** Find one local reference.
	 *
	 * @param string $route_id Public route identifier.
	 * @param string $source Explicit source.
	 * @param int    $local_id Optional exact local reference.
	 * @return array<string, mixed>|null
	 */
	public function find( string $route_id, string $source = 'catalog', int $local_id = 0 ): ?array;
	/** Find a cached canonical link, never fetching the remote URL.
	 *
	 * @param string $url Canonical service URL.
	 * @return array<string,mixed>|null
	 */
	public function find_url( string $url ): ?array;
	/** Persist an author's own reference.
	 *
	 * @param PublicMap $map Public metadata.
	 * @param int       $preview_id Local attachment.
	 * @param int       $author_id WordPress author.
	 * @return array<string, mixed>
	 */
	public function save( PublicMap $map, int $preview_id, int $author_id ): array;
}
