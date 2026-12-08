<?php
/**
 * Local authorized planner and collection operations.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Rest;

use TrailUp\Maps\Application\UseCases\StartPlanner;
use TrailUp\Maps\Application\UseCases\ReadPlanner;
use TrailUp\Maps\Application\UseCases\ListCollections;
use TrailUp\Maps\Application\UseCases\GetCollection;
use TrailUp\Maps\Application\UseCases\CreateCollection;
use TrailUp\Maps\Application\UseCases\UpdateCollection;
use TrailUp\Maps\Application\UseCases\PublishPublisherMap;
use TrailUp\Maps\Application\UseCases\CachePublisherMap;

/** Reuse the same safe exception/capability boundary as own GPX. */
final readonly class CompositionController {
	/** Inject separate user actions.
	 *
	 * @param PublisherController $routes Shared REST boundary.
	 * @param StartPlanner        $start Start planner.
	 * @param ReadPlanner         $read Poll planner.
	 * @param ListCollections     $collections List collections.
	 * @param GetCollection       $get Read draft.
	 * @param CreateCollection    $create Create collection.
	 * @param UpdateCollection    $update Edit collection.
	 * @param PublishPublisherMap $publish Explicit publication.
	 * @param CachePublisherMap   $cache Save public local fallback.
	 */
	public function __construct( private PublisherController $routes, private StartPlanner $start, private ReadPlanner $read, private ListCollections $collections, private GetCollection $get, private CreateCollection $create, private UpdateCollection $update, private PublishPublisherMap $publish, private CachePublisherMap $cache ) {}
	/** Register only authenticated site-local actions. */
	public function register(): void {
		$this->routes->route( '/publisher/planner', 'POST', fn(): array => $this->start->execute() );
		$this->routes->route( '/publisher/planner/(?P<id>[a-f0-9-]{36})', 'GET', fn( \WP_REST_Request $r ): array => $this->read->execute( $this->text( $r, 'id' ) ) );
		$this->routes->route( '/publisher/collections', 'GET', fn(): array => $this->collections->execute() );
		$this->routes->route( '/publisher/collections', 'POST', fn( \WP_REST_Request $r ): array => $this->create->execute( $this->definition( $r ) ) );
		$this->routes->route( '/publisher/collections/(?P<id>[a-f0-9-]{36})', 'GET', fn( \WP_REST_Request $r ): array => $this->get->execute( $this->text( $r, 'id' ) ) );
		$this->routes->route( '/publisher/collections/(?P<id>[a-f0-9-]{36})', 'PUT', fn( \WP_REST_Request $r ): array => $this->update->execute( $this->text( $r, 'id' ), $this->definition( $r ) ) );
		$this->routes->route( '/publisher/collections/(?P<id>[a-f0-9-]{36})/publish', 'POST', fn( \WP_REST_Request $r ): array => $this->publish->execute( $this->text( $r, 'id' ), $this->text( $r, 'revision' ), true === $r->get_param( 'confirmed' ), get_current_user_id(), 'collection' ) );
		$this->routes->route( '/publisher/collections/(?P<id>[a-f0-9-]{36})/cache', 'POST', fn( \WP_REST_Request $r ): array => $this->cache->execute( $this->text( $r, 'id' ), get_current_user_id(), 'collection' ) );
	}
	/** Keep the input transport-neutral and let TrailUp validate its versioned DTO.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array<string,mixed>
	 */
	private function definition( \WP_REST_Request $request ): array {
		$data = array(
			'title'     => $this->text( $request, 'title' ),
			'requestId' => $this->text( $request, 'requestId' ),
			'items'     => $request->get_param( 'items' ),
		);
		if ( '' !== $this->text( $request, 'expectedRevision' ) ) {
			$data['expectedRevision'] = $this->text( $request, 'expectedRevision' ); }
		return $data;
	}
	/** Read scalar text.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @param string           $key Field.
	 */
	private function text( \WP_REST_Request $request, string $key ): string {
		$value = $request->get_param( $key );
		return is_string( $value ) ? $value : ''; }
}
