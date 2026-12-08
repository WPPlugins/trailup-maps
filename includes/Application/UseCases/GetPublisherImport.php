<?php
/**
 * Publisher user action.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
/** Delegate exactly one user action through the publisher port. */
final readonly class GetPublisherImport {
	/** Inject the publisher service.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Execute the user action.
	 *
	 * @param string $id Import ID.
	 * @return array<string,mixed>
	 */
	public function execute( string $id ): array {
		return $this->publisher->import_status( $id );}
}
