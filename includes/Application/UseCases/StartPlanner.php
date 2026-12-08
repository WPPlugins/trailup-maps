<?php
/**
 * StartPlanner user action.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;

/** The service owns geometry and publication revisions. */
final readonly class StartPlanner {
	/** Inject the scoped publisher port.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Execute this action.
	 *
	 * @return array<string,mixed>
	 */
	public function execute(): array {
		return $this->publisher->planner_start(); }
}
