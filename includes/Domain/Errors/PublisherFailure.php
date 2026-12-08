<?php
/**
 * Domain failure categories, independent of HTTP and WordPress.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Errors;

/** Translate at the relevant presentation or transport boundary. */
enum PublisherFailure {
	/** InvalidInput failure. */
	case InvalidInput;
	/** Unauthorized failure. */
	case Unauthorized;
	/** Forbidden failure. */
	case Forbidden;
	/** Unavailable failure. */
	case Unavailable;
	/** Conflict failure. */
	case Conflict;
	/** TooLarge failure. */
	case TooLarge;
	/** RateLimited failure. */
	case RateLimited;
	/** ServiceUnavailable failure. */
	case ServiceUnavailable;
}
