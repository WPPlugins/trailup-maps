<?php
/**
 * Bound in-memory uploads before allocation.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Runtime;

use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;
/** Retains the 10 MiB product limit and respects the host's remaining PHP memory. */
final class GpxUploadBudget {
	/** Check capacity for multipart construction and HTTP transport copies.
	 *
	 * @param int $bytes GPX length.
	 * @throws PublisherServiceError Insufficient memory for a bounded import.
	 */
	public static function check( int $bytes ): void {
		$limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		if ( $limit > 0 && ! self::fits( $bytes, memory_get_usage( true ), $limit ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed domain text, translated at REST boundary.
			throw new PublisherServiceError( 'Not enough server memory to import this GPX. Try a smaller file.', PublisherFailure::TooLarge );
		}
	}
	/** Reserve four file-sized allocations and 8 MiB for HTTP bookkeeping.
	 *
	 * @param int $bytes GPX length.
	 * @param int $used Allocated memory.
	 * @param int $limit Configured memory limit, nonpositive means unlimited.
	 */
	public static function fits( int $bytes, int $used, int $limit ): bool {
		return $limit <= 0 || $limit - $used >= 4 * $bytes + 8 * 1024 * 1024;
	}
}
