<?php
/**
 * Add one current public route to the local library.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\CatalogGateway;
use TrailUp\Maps\Domain\Ports\MapLibrary;
use TrailUp\Maps\Domain\Ports\PreviewStorage;

/** Each author keeps management of their own local references. */
final readonly class AddCatalogMap {
	/** Inject external ports.
	 *
	 * @param CatalogGateway $catalog Public service.
	 * @param MapLibrary     $library Local references.
	 * @param PreviewStorage $previews Local media.
	 */
	public function __construct( private CatalogGateway $catalog, private MapLibrary $library, private PreviewStorage $previews ) {}
	/** Add the route after checking its current publication.
	 *
	 * @param string $route_id Public identifier.
	 * @param int    $author_id Local author.
	 * @return array<string, mixed>
	 */
	public function execute( string $route_id, int $author_id ): array {
		$map        = $this->catalog->get_map( $route_id );
		$preview_id = $this->previews->store( $map );
		return $this->library->save( $map, $preview_id, $author_id );
	}
}
