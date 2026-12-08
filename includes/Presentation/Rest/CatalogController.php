<?php
/**
 * Authorized editor REST endpoints; account pairing is not required.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Rest;

use TrailUp\Maps\Domain\Ports\CatalogGateway;
use TrailUp\Maps\Domain\Ports\MapLibrary;
use TrailUp\Maps\Application\UseCases\AddCatalogMap;

/** Nonces are handled by WordPress cookie authentication, capabilities here. */
final readonly class CatalogController {
	/** Inject application dependencies.
	 *
	 * @param CatalogGateway $catalog Public reads.
	 * @param MapLibrary     $library Local references.
	 * @param AddCatalogMap  $add Import action.
	 */
	public function __construct( private CatalogGateway $catalog, private MapLibrary $library, private AddCatalogMap $add ) {}
	/** Register finite, capability-checked routes. */
	public function register(): void {
		$permission = array( $this, 'permission' );
		register_rest_route(
			'trailup/v1',
			'/catalog',
			array(
				'args'                => CatalogArguments::search(),
				'methods'             => 'GET',
				'permission_callback' => $permission,
				'callback'            => function ( \WP_REST_Request $request ): mixed {
					return $this->respond(
						function () use ( $request ): array {
							$filters = array(
								'limit'  => 12,
								'offset' => min( 10000, absint( $request->get_param( 'offset' ) ) ),
							);
							foreach ( array( 'query', 'region', 'difficulty' ) as $key ) {
								$value = $request->get_param( $key );
								if ( is_string( $value ) && '' !== $value ) {
									$filters[ $key ] = mb_substr( sanitize_text_field( $value ), 0, 120 ); }
							}
							$duration = $request->get_param( 'maxDurationMin' );
							if ( is_numeric( $duration ) && (int) $duration > 0 ) {
								$filters['maxDurationMin'] = min( 720, max( 30, (int) $duration ) ); }
							return $this->catalog->search( $filters );
						}
					);
				},
			)
		);
		register_rest_route(
			'trailup/v1',
			'/catalog/maps',
			array(
				'methods'             => 'GET',
				'permission_callback' => $permission,
				'args'                => array(
					'ids' => array(
						'required'          => true,
						'type'              => 'string',
						'validate_callback' => static function ( mixed $value ): bool {
							if ( ! is_string( $value ) || strlen( $value ) > 3699 ) {
								return false; }
								$ids = explode( ',', $value );
								return count( $ids ) <= 100 && count( array_unique( $ids ) ) === count( $ids ) && count( array_filter( $ids, 'wp_is_uuid' ) ) === count( $ids );
						},
					),
				),
				'callback'            => function ( \WP_REST_Request $request ): mixed {
					return $this->respond( fn (): array => $this->catalog->metadata( explode( ',', (string) $request['ids'] ) ) );
				},
			)
		);
		register_rest_route(
			'trailup/v1',
			'/catalog/(?P<id>[a-f0-9-]{36})',
			array(
				'methods'             => 'GET',
				'permission_callback' => $permission,
				'args'                => array(
					'id' => array(
						'type'     => 'string',
						'format'   => 'uuid',
						'required' => true,
					),
				),
				'callback'            => function ( \WP_REST_Request $request ): mixed {
					return $this->respond( fn (): array => $this->catalog->get_map( (string) $request['id'] )->data );
				},
			)
		);
		register_rest_route(
			'trailup/v1',
			'/resolve',
			array(
				'args'                => CatalogArguments::resolve(),
				'methods'             => 'GET',
				'permission_callback' => $permission,
				'callback'            => function ( \WP_REST_Request $request ): mixed {
					return $this->respond( fn (): array => $this->catalog->resolve( is_string( $request['url'] ) ? $request['url'] : '' )->data );
				},
			)
		);
		register_rest_route(
			'trailup/v1',
			'/library',
			array(
				array(
					'methods'             => 'GET',
					'args'                => array(
						'limit'  => array(
							'type'    => 'integer',
							'default' => 50,
							'minimum' => 1,
							'maximum' => 100,
						),
						'offset' => array(
							'type'    => 'integer',
							'default' => 0,
							'minimum' => 0,
						),
						'query'  => array(
							'type'              => 'string',
							'default'           => '',
							'maxLength'         => 120,
							'sanitize_callback' => 'sanitize_text_field',
							'validate_callback' => 'rest_validate_request_arg',
						),
						'source' => array(
							'type'    => 'string',
							'default' => '',
							'enum'    => array( '', 'catalog', 'publisher', 'collection', 'routes' ),
						),
					),
					'permission_callback' => fn(): bool => current_user_can( 'trailup_create_maps' ),
					'callback'            => fn ( \WP_REST_Request $request ): mixed => $this->respond( fn (): array => $this->library->list_maps( (int) $request['limit'], (int) $request['offset'], (string) $request['query'], (string) $request['source'] ) ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $permission,
					'args'                => array(
						'routeId' => array(
							'required' => true,
							'type'     => 'string',
							'format'   => 'uuid',
						),
					),
					'callback'            => function ( \WP_REST_Request $request ): mixed {
									return $this->respond( fn (): array => $this->add->execute( is_string( $request['routeId'] ) ? $request['routeId'] : '', get_current_user_id() ) );
					},
				),
			)
		);
	}
	/** Require local capabilities and the independent service switch.
	 *
	 * @return true|\WP_Error
	 */
	public function permission(): bool|\WP_Error {
		if ( ! current_user_can( 'trailup_create_maps' ) ) {
			return new \WP_Error( 'trailup_forbidden', __( 'You cannot manage TrailUp maps.', 'trailup-maps' ), array( 'status' => 403 ) ); }
		if ( ! get_option( 'trailup_maps_external_service', false ) ) {
			return new \WP_Error( 'trailup_service_disabled', __( 'Ask a site administrator to enable the TrailUp map service.', 'trailup-maps' ), array( 'status' => 403 ) ); }
		return true;
	}
	/** Map domain failures at the REST boundary.
	 *
	 * @param callable $operation User action.
	 * @phpstan-param callable():array<string, mixed> $operation
	 * @return array<string, mixed>|\WP_Error
	 */
	private function respond( callable $operation ): array|\WP_Error {
		try {
			return $operation(); } catch ( \DomainException | \InvalidArgumentException $error ) {
			return new \WP_Error( 'trailup_catalog_error', \TrailUp\Maps\Presentation\Privacy\ErrorMessages::translate( $error ), array( 'status' => $this->status( $error ) ) ); }
	}
	/** Map catalog categories without leaking service payloads.
	 *
	 * @param \Throwable $error Safe failure.
	 */
	private function status( \Throwable $error ): int {
		if ( $error instanceof \InvalidArgumentException ) {
			return 400; }
		if ( $error instanceof \TrailUp\Maps\Domain\Errors\CatalogServiceError ) {
			return match ( $error->failure ) {
				\TrailUp\Maps\Domain\Errors\CatalogFailure::NotFound => 404,
				\TrailUp\Maps\Domain\Errors\CatalogFailure::RateLimited => 429,
				\TrailUp\Maps\Domain\Errors\CatalogFailure::InvalidInput => 400,
				default => 502,
			};
		}
		return 502;
	}
}
