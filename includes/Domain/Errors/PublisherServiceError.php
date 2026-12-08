<?php
/**
 * Publisher failures safe to show at the UI boundary.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Errors;

/** Never carries token values or a remote response body. */
final class PublisherServiceError extends \DomainException {
	/** Initialize a safe error.
	 *
	 * @param string           $message Safe description.
	 * @param PublisherFailure $failure Domain failure category.
	 */
	public function __construct( string $message, public readonly PublisherFailure $failure = PublisherFailure::ServiceUnavailable ) {
		parent::__construct( $message ); }
}
