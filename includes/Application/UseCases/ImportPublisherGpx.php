<?php
/**
 * Import a private GPX through the connected service.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
use TrailUp\Maps\Domain\Models\MapReference;
use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;
/** No file storage or global WordPress dependency lives here. */
final readonly class ImportPublisherGpx {
	/** Inject the service.
	 *
	 * @param PublisherGateway $publisher Publisher port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Import with a stable retry key.
	 *
	 * @param string      $contents GPX bytes.
	 * @param string      $key Idempotency key.
	 * @param string      $title Display title.
	 * @param string|null $map_id Existing map for replacement.
	 * @param string|null $revision Expected draft revision.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function execute( string $contents, string $key, string $title, ?string $map_id = null, ?string $revision = null ): array {
		if ( ! MapReference::is_uuid( $key ) || '' === $contents ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Choose a GPX file and retry the import.', PublisherFailure::InvalidInput );
		}
		if ( null !== $map_id || null !== $revision ) {
			if ( null === $map_id || null === $revision || ! MapReference::is_uuid( $map_id ) || ! MapReference::is_uuid( $revision ) ) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed domain text and failure enum; escaped in presentation.
				throw new PublisherServiceError( 'Invalid publisher identifier.', PublisherFailure::InvalidInput ); }
			return $this->publisher->import( $contents, $key, $title, $map_id, $revision );
		}
		return $this->publisher->import( $contents, $key, $title );
	}
}
