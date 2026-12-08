<?php
/**
 * Publisher operations available to application use cases.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Ports;

use TrailUp\Maps\Domain\Models\PublicMap;
/** Credentials and HTTP transport remain behind this port. */
interface PublisherGateway {
	/** Begin pairing.
	 *
	 * @return array<string,mixed>
	 */
	public function begin(): array;
	/** Poll pairing.
	 *
	 * @return array<string,mixed>
	 */
	public function poll(): array;
	/** Read connection status.
	 *
	 * @return array<string,mixed>
	 */
	public function status(): array;
	/** Disconnect management, preserving published maps. */
	public function disconnect(): void;
	/** Read the site library.
	 *
	 * @return array<string,mixed>
	 */
	public function library(): array;
	/** Read available aggregate report.
	 *
	 * @return array<string,mixed>
	 */
	public function report(): array;
	/** Read submitted routes.
	 *
	 * @return array<string,mixed>
	 */
	public function submissions(): array;
	/** Submit a map revision for editorial review.
	 *
	 * @param string $id Map ID.
	 * @param string $revision Revision ID.
	 * @param string $notes Editorial context.
	 * @return array<string,mixed>
	 */
	public function submit( string $id, string $revision, string $notes ): array;

	/** Import a temporary GPX.
	 *
	 * @param string      $contents File data.
	 * @param string      $key Idempotency UUID.
	 * @param string      $title Optional title.
	 * @param string|null $map_id Replacement target.
	 * @param string|null $revision Expected revision.
	 * @return array<string,mixed>
	 */
	public function import( string $contents, string $key, string $title, ?string $map_id = null, ?string $revision = null ): array;
	/** Read import status.
	 *
	 * @param string $id Job ID.
	 * @return array<string,mixed>
	 */
	public function import_status( string $id ): array;
	/** Read a private draft with a protected preview.
	 *
	 * @param string $id Map ID.
	 * @return array<string,mixed>
	 */
	public function draft( string $id ): array;
	/** Explicitly publish a revision.
	 *
	 * @param string    $id Map ID.
	 * @param string    $revision Revision ID.
	 * @param string    $source Map source.
	 * @param bool|null $download Download permission.
	 */
	public function publish( string $id, string $revision, string $source = 'publisher', ?bool $download = null ): PublicMap;
	/** Read an already public map.
	 *
	 * @param string $id Map ID.
	 * @param string $source Map source.
	 */
	public function public_map( string $id, string $source = 'publisher' ): PublicMap;
	/** Disable a published map.
	 *
	 * @param string $id Map ID.
	 */
	public function disable( string $id ): void;
	/** Open a limited planner session.
	 *
	 * @return array<string,mixed>
	 */
	public function planner_start(): array;
	/** Read only this blog's planner result.
	 *
	 * @param string $id Session ID.
	 * @return array<string,mixed>
	 */
	public function planner_status( string $id ): array;
	/** Read collections.
	 *
	 * @return array<string,mixed>
	 */
	public function collections(): array;
	/** Read a protected collection draft.
	 *
	 * @param string $id Collection ID.
	 * @return array<string,mixed>
	 */
	public function collection_draft( string $id ): array;
	/** Save a new collection revision.
	 *
	 * @param array<string,mixed> $data Definition.
	 * @param string|null         $id Existing collection.
	 * @return array<string,mixed>
	 */
	public function collection_save( array $data, ?string $id = null ): array;
}
