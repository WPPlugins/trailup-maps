<?php
/**
 * Read a publisher resource.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
/** One authorized editor read. */
final readonly class ListCatalogSuggestions {
	/** Inject the service.
	 *
	 * @param PublisherGateway $publisher Service port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Execute the read.
	 *
	 * @return array<string,mixed>
	 */
	public function execute(): array {
		return $this->publisher->submissions(); }
}
