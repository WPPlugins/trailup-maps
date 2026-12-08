<?php
/**
 * Authorized local-only reference actions.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Rest;

use TrailUp\Maps\Application\UseCases\RenameLocalMap;
use TrailUp\Maps\Application\UseCases\DuplicateLocalMap;
use TrailUp\Maps\Application\UseCases\ReadLocalMapUsage;
use TrailUp\Maps\Presentation\Privacy\ErrorMessages;

/** Cookie REST authentication supplies the nonce; capabilities authorize each action. */
final readonly class LocalLibraryController {
	/** Inject local use cases.
	 *
	 * @param RenameLocalMap                                          $rename Rename reference.
	 * @param DuplicateLocalMap                                       $duplicate Duplicate reference.
	 * @param ReadLocalMapUsage                                       $usage Read usage.
	 * @param \TrailUp\Maps\Application\UseCases\ResolvePublicMapLink $resolve Public link resolver.
	 */
	public function __construct( private RenameLocalMap $rename, private DuplicateLocalMap $duplicate, private ReadLocalMapUsage $usage, private \TrailUp\Maps\Application\UseCases\ResolvePublicMapLink $resolve ) {}
	/** Register local actions even when the remote service is temporarily unavailable. */
	public function register(): void {
		$this->route( '/library/resolve', 'POST', fn( \WP_REST_Request $r ): array => $this->resolve->execute( is_string( $r['url'] ) ? $r['url'] : '', get_current_user_id() ) );
		$this->route( '/library/(?P<id>\d+)', 'PATCH', fn( \WP_REST_Request $r ): array => $this->rename->execute( absint( $r['id'] ), is_string( $r['title'] ) ? $r['title'] : '', get_current_user_id(), current_user_can( 'trailup_edit_others_maps' ) ) );
		$this->route( '/library/(?P<id>\d+)/duplicate', 'POST', fn( \WP_REST_Request $r ): array => $this->duplicate->execute( absint( $r['id'] ), get_current_user_id() ) );
		$this->route( '/library/(?P<id>\d+)/usage', 'GET', fn( \WP_REST_Request $r ): array => $this->usage->execute( absint( $r['id'] ) ) );
	}
	/** Register a single local action.
	 *
	 * @param non-falsy-string $path Route pattern.
	 * @param string           $method HTTP method.
	 * @param callable         $action Use case callback.
	 * @phpstan-param callable(\WP_REST_Request):array<string,mixed> $action
	 */
	private function route( string $path, string $method, callable $action ): void {
		register_rest_route(
			'trailup/v1',
			$path,
			array(
				'methods'             => $method,
				'permission_callback' => static fn(): bool => current_user_can( 'trailup_create_maps' ) && ( '/library/resolve' !== $path || (bool) get_option( 'trailup_maps_external_service', false ) ),
				'callback'            => static function ( \WP_REST_Request $request ) use ( $action ): \WP_REST_Response|\WP_Error {
					try {
						return new \WP_REST_Response( $action( $request ), 200, array( 'Cache-Control' => 'no-store' ) ); } catch ( \DomainException | \InvalidArgumentException $error ) {
						return new \WP_Error( 'trailup_local_error', ErrorMessages::translate( $error ), array( 'status' => $error instanceof \TrailUp\Maps\Domain\Errors\PublisherServiceError && \TrailUp\Maps\Domain\Errors\PublisherFailure::Forbidden === $error->failure ? 403 : 400 ) ); }
				},
			)
		);
	}
}
