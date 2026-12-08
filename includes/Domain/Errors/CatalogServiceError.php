<?php
/**
 * Safe service failure at the catalog boundary.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Errors;

/** Carries no response body, credentials or private URL. */
final class CatalogServiceError extends \DomainException {
	/** Initialize a safe error.
	 *
	 * @param string          $message Safe description.
	 * @param int             $code Exception code.
	 * @param \Throwable|null $previous Diagnostic context.
	 * @param CatalogFailure  $failure Domain category.
	 */
	public function __construct( string $message, int $code = 0, ?\Throwable $previous = null, public readonly CatalogFailure $failure = CatalogFailure::ServiceUnavailable ) {
		parent::__construct( $message, $code, $previous );
	}
}
