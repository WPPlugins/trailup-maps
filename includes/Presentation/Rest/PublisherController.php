<?php
/**
 * Capability checked publisher actions; all TrailUp secrets stay server-side.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Rest;

use TrailUp\Maps\Application\UseCases\BeginPublisherConnection;
use TrailUp\Maps\Application\UseCases\PollPublisherConnection;
use TrailUp\Maps\Application\UseCases\GetPublisherConnection;
use TrailUp\Maps\Application\UseCases\DisconnectPublisher;
use TrailUp\Maps\Application\UseCases\ListPublisherMaps;
use TrailUp\Maps\Application\UseCases\ImportPublisherGpx;
use TrailUp\Maps\Application\UseCases\GetPublisherImport;
use TrailUp\Maps\Application\UseCases\GetPublisherDraft;
use TrailUp\Maps\Application\UseCases\PublishPublisherMap;
use TrailUp\Maps\Application\UseCases\CachePublisherMap;
use TrailUp\Maps\Application\UseCases\DisablePublisherMap;
use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;
/** WordPress handles nonce authentication before these capability checks. */
final readonly class PublisherController {
	/** Inject user actions.
	 *
	 * @param BeginPublisherConnection $begin Start grant.
	 * @param PollPublisherConnection  $poll Grant result.
	 * @param GetPublisherConnection   $connection Status.
	 * @param DisconnectPublisher      $disconnect Revoke connection.
	 * @param ListPublisherMaps        $library Remote library.
	 * @param ImportPublisherGpx       $import GPX action.
	 * @param GetPublisherImport       $imports Job status.
	 * @param GetPublisherDraft        $draft Private preview.
	 * @param PublishPublisherMap      $publish Publish revision.
	 * @param CachePublisherMap        $cache Cache public map.
	 * @param DisablePublisherMap      $disable Disable map.
	 */
	public function __construct( private BeginPublisherConnection $begin, private PollPublisherConnection $poll, private GetPublisherConnection $connection, private DisconnectPublisher $disconnect, private ListPublisherMaps $library, private ImportPublisherGpx $import, private GetPublisherImport $imports, private GetPublisherDraft $draft, private PublishPublisherMap $publish, private CachePublisherMap $cache, private DisablePublisherMap $disable ) {}
	/** Register site-local REST endpoints. */
	public function register(): void {
		$this->route( '/connection', 'GET', fn (): array => $this->connection->execute() );
		$this->route( '/connection/start', 'POST', fn (): array => $this->begin->execute(), true );
		$this->route( '/connection/poll', 'POST', fn (): array => $this->poll->execute(), true );
		$this->route(
			'/connection/disconnect',
			'POST',
			function (): array {
				$this->disconnect->execute();
				return array( 'ok' => true );
			},
			true
		);
		$this->route( '/publisher/library', 'GET', fn (): array => $this->library->execute() );
		$this->route(
			'/publisher/imports',
			'POST',
			function ( \WP_REST_Request $r ): array {
				$files = $r->get_file_params();
				$file  = UploadedGpx::validate( $files['file'] ?? null );
				if ( ! is_uploaded_file( $file['tmp_name'] ) ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and typed domain category; escaped at the REST boundary.
					throw new PublisherServiceError( 'Choose a GPX file.', PublisherFailure::InvalidInput );
				}
				try {
					$size = filesize( $file['tmp_name'] );
					if ( false === $size || $size < 1 || ! str_ends_with( strtolower( $file['name'] ), '.gpx' ) ) {
						// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and typed domain category; escaped at the REST boundary.
						throw new PublisherServiceError( 'Choose a GPX file.', PublisherFailure::InvalidInput );
					}
					if ( $size > 10 * 1024 * 1024 || $file['size'] > 10 * 1024 * 1024 ) {
						// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and typed domain category; escaped at the REST boundary.
						throw new PublisherServiceError( 'GPX must be no larger than 10 MB.', PublisherFailure::TooLarge );
					}
					\TrailUp\Maps\Infrastructure\Runtime\GpxUploadBudget::check( $size );
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a verified local PHP upload, never a URL.
					$contents = file_get_contents( $file['tmp_name'] );
					if ( false === $contents ) {
						throw new PublisherServiceError( 'Unable to read the uploaded GPX file.' );
					}
					return $this->import->execute( $contents, $this->text( $r, 'idempotencyKey' ), mb_substr( sanitize_text_field( $this->text( $r, 'title' ) ), 0, 120 ), '' !== $this->text( $r, 'targetMapId' ) ? $this->text( $r, 'targetMapId' ) : null, '' !== $this->text( $r, 'expectedRevision' ) ? $this->text( $r, 'expectedRevision' ) : null );
				} finally {
					wp_delete_file( $file['tmp_name'] );}
			}
		);
		$this->route( '/publisher/imports/(?P<id>[a-f0-9-]{36})', 'GET', fn( \WP_REST_Request $r ): array=>$this->imports->execute( $this->text( $r, 'id' ) ) );
		$this->route( '/publisher/maps/(?P<id>[a-f0-9-]{36})', 'GET', fn( \WP_REST_Request $r ): array=>$this->draft->execute( $this->text( $r, 'id' ) ) );
		$this->route( '/publisher/maps/(?P<id>[a-f0-9-]{36})/publish', 'POST', fn( \WP_REST_Request $r ): array=>$this->publish->execute( $this->text( $r, 'id' ), $this->text( $r, 'revision' ), true === $r->get_param( 'confirmed' ), get_current_user_id(), 'publisher', is_bool( $r->get_param( 'downloadEnabled' ) ) ? $r->get_param( 'downloadEnabled' ) : null ) );
		$this->route( '/publisher/maps/(?P<id>[a-f0-9-]{36})/cache', 'POST', fn( \WP_REST_Request $r ): array=>$this->cache->execute( $this->text( $r, 'id' ), get_current_user_id() ) );
		$this->route(
			'/publisher/maps/(?P<id>[a-f0-9-]{36})/disable',
			'POST',
			function ( \WP_REST_Request $r ): array {
				$this->disable->execute( $this->text( $r, 'id' ) );
				return array( 'ok' => true );
			}
		);
	}
	/** Register an action through the same error boundary.
	 *
	 * @param non-falsy-string $path Local route.
	 * @param string           $method HTTP verb.
	 * @param callable         $action Application callback.
	 * @param bool             $admin Connection management permission.
	 * @phpstan-param callable(\WP_REST_Request):array<string,mixed> $action
	 */
	public function route( string $path, string $method, callable $action, bool $admin = false ): void {
		register_rest_route(
			'trailup/v1',
			$path,
			array(
				'methods'             => $method,
				'args'                => RestArguments::publisher( $path, $method ),
				'permission_callback' => fn(): bool=>current_user_can( $admin ? 'manage_options' : 'trailup_create_maps' ) && (bool) get_option( 'trailup_maps_external_service', false ),
				'callback'            => function ( \WP_REST_Request $request ) use ( $action ): \WP_REST_Response|\WP_Error {
					try {
						return new \WP_REST_Response( $action( $request ), 200, array( 'Cache-Control' => 'no-store' ) );
					} catch ( \DomainException | \InvalidArgumentException $error ) {
						return new \WP_Error( 'trailup_publisher_error', \TrailUp\Maps\Presentation\Privacy\ErrorMessages::translate( $error ), array( 'status' => $error instanceof PublisherServiceError ? $this->status( $error ) : 400 ) );
					}},
			)
		);
	}
	/** Map domain failures only at the HTTP presentation boundary.
	 *
	 * @param PublisherServiceError $error Safe domain failure.
	 */
	private function status( PublisherServiceError $error ): int {
		return match ( $error->failure ) {
			PublisherFailure::InvalidInput => 400,
			PublisherFailure::Unauthorized => 401,
			PublisherFailure::Forbidden => 403,
			PublisherFailure::Unavailable => 404,
			PublisherFailure::Conflict => 409,
			PublisherFailure::TooLarge => 413,
			PublisherFailure::RateLimited => 429,
			PublisherFailure::ServiceUnavailable => 502,
		};
	}

	/** Read scalar input only.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @param string           $key Field.
	 */
	private function text( \WP_REST_Request $request, string $key ): string {
		$value = $request->get_param( $key );
		return is_string( $value ) ? $value : '';}
}
