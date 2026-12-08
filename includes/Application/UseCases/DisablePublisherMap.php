<?php
/**
 * Disable public access to an own map.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
/** This action is deliberately separate from disconnecting an account. */
final readonly class DisablePublisherMap {
	/** Inject the service.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Disable one managed map.
	 *
	 * @param string $id Map ID.
	 */
	public function execute( string $id ): void {
		$this->publisher->disable( $id );}
}
