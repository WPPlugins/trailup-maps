<?php
/**
 * ReadPlanner user action.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;

/** The service owns geometry and publication revisions. */
final readonly class ReadPlanner {
	/** Inject the scoped publisher port.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Execute this action.
	 *
	 * @param string $id Session ID.
	 * @return array<string,mixed>
	 */
	public function execute( string $id ): array {
		return $this->publisher->planner_status( $id ); }
}
