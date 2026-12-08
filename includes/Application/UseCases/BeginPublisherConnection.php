<?php
/**
 * Publisher user action.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
/** Delegate exactly one user action through the publisher port. */
final readonly class BeginPublisherConnection {
	/** Inject the publisher service.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Execute the user action.
	 *
	 * @return array<string,mixed>
	 */
	public function execute(): array {
		return $this->publisher->begin();}
}
