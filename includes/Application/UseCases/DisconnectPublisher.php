<?php
/**
 * Revoke publisher management without deleting published maps.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
/** Disconnect is a separate user action. */
final readonly class DisconnectPublisher {
	/** Inject the service.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Disconnect management. */
	public function execute(): void {
		$this->publisher->disconnect();}
}
