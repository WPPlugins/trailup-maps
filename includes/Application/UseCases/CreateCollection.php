<?php
/**
 * CreateCollection user action.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;

/** The service owns geometry and publication revisions. */
final readonly class CreateCollection {
	/** Inject the scoped publisher port.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Execute this action.
	 *
	 * @param array<string,mixed> $data Definition.
	 * @return array<string,mixed>
	 */
	public function execute( array $data ): array {
		return $this->publisher->collection_save( $data ); }
}
