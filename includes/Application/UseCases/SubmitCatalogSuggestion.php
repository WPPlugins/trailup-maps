<?php
/**
 * Explicit route suggestion for editorial review.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;
/** Sharing with editors is separate from publishing a blog map. */
final readonly class SubmitCatalogSuggestion {
	/** Inject the service.
	 *
	 * @param PublisherGateway $publisher Service port.
	 */
	public function __construct( private PublisherGateway $publisher ) {}
	/** Send an explicit suggestion.
	 *
	 * @param string $id Source map.
	 * @param string $revision Reviewed draft.
	 * @param string $notes Editorial context.
	 * @param bool   $confirmed Sharing confirmation.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError Sharing is not confirmed.
	 */
	public function execute( string $id, string $revision, string $notes, bool $confirmed ): array {
		if ( ! $confirmed ) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed domain text and failure enum, escaped in presentation.
			throw new PublisherServiceError( 'Confirm permission to share the route with the editorial team.', PublisherFailure::InvalidInput );
		}
		return $this->publisher->submit( $id, $revision, $notes );
	}
}
