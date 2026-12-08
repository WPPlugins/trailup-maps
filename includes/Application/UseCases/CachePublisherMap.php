<?php
/**
 * Add an already published map to the local blog library.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
use TrailUp\Maps\Domain\Ports\PreviewStorage;
use TrailUp\Maps\Domain\Ports\MapLibrary;
/** This read does not grant management access. */
final readonly class CachePublisherMap {
	/** Inject ports.
	 *
	 * @param PublisherGateway $publisher Public read.
	 * @param PreviewStorage   $preview Local media.
	 * @param MapLibrary       $library References.
	 */
	public function __construct( private PublisherGateway $publisher, private PreviewStorage $preview, private MapLibrary $library ) {}
	/** Store a published reference.
	 *
	 * @param string $id Public map ID.
	 * @param int    $author Local author.
	 * @param string $source Map source.
	 * @return array<string,mixed>
	 */
	public function execute( string $id, int $author, string $source = 'publisher' ): array {
		$map = $this->publisher->public_map( $id, $source );
		return $this->library->save( $map, $this->preview->store( $map ), $author );}
}
