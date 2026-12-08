<?php
/**
 * Catalog failure categories, independent of HTTP.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Errors;

/** Safe categories mapped at the presentation boundary. */
enum CatalogFailure {
	case ServiceUnavailable;
	case NotFound;
	case RateLimited;
	case InvalidInput;
}
