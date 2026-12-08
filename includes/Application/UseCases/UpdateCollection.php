<?php
/**
 * UpdateCollection user action.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;

/** The service owns geometry and publication revisions. */
final readonly class UpdateCollection {
	/** Inject the scoped publisher port.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Execute this action.
	 *
	 * @param string              $id Collection ID.
	 * @param array<string,mixed> $data Definition.
	 * @return array<string,mixed>
	 */
	public function execute( string $id, array $data ): array {
		return $this->publisher->collection_save( $data, $id ); }
}
