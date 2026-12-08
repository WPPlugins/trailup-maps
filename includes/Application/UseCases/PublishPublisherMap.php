<?php
/**
 * Explicitly publish an own route and cache its public fallback.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
use TrailUp\Maps\Domain\Ports\PreviewStorage;
use TrailUp\Maps\Domain\Ports\MapLibrary;
use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;
/** Draft geometry must not be made public by simply selecting a file. */
final readonly class PublishPublisherMap {
	/** Inject ports.
	 *
	 * @param PublisherGateway $publisher Publisher service.
	 * @param PreviewStorage   $preview Local public preview store.
	 * @param MapLibrary       $library Local references.
	 */
	public function __construct( private PublisherGateway $publisher, private PreviewStorage $preview, private MapLibrary $library ) {}
	/** Publish only the shown revision after confirmation.
	 *
	 * @param string    $id Map ID.
	 * @param string    $revision Shown draft.
	 * @param bool      $confirmed Publication consent.
	 * @param int       $author Local author.
	 * @param string    $source Map source.
	 * @param bool|null $download Reader GPX permission.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function execute( string $id, string $revision, bool $confirmed, int $author, string $source = 'publisher', ?bool $download = null ): array {
		if ( ! $confirmed ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Confirm that this route may be published.', PublisherFailure::InvalidInput );
		}
		if ( null !== $download && 'publisher' === $source ) {
			$map = $this->publisher->publish( $id, $revision, $source, $download ); } else {
			$map = ( 'collection' === $source ? $this->publisher->publish( $id, $revision, $source ) : $this->publisher->publish( $id, $revision ) ); }
			return $this->library->save( $map, $this->preview->store( $map ), $author );}
}
