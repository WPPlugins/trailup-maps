<?php
/**
 * Validate the untrusted PHP upload structure before filesystem operations.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Rest;

use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;

/** PHP can supply nested arrays for file[] even when a single file is expected. */
final class UploadedGpx {
	/** Validate structure and PHP upload errors without trusting filename or declared size.
	 *
	 * @param mixed $file Untrusted file entry.
	 * @return array{tmp_name:string,name:string,error:int,size:int}
	 * @throws PublisherServiceError Invalid upload or size limit.
	 */
	public static function validate( mixed $file ): array {
		if ( ! is_array( $file ) || ! isset( $file['tmp_name'], $file['name'], $file['error'], $file['size'] ) || ! is_string( $file['tmp_name'] ) || ! is_string( $file['name'] ) || ! is_int( $file['error'] ) || ! is_int( $file['size'] ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed text and domain enum, escaped at the REST boundary.
			throw new PublisherServiceError( 'Choose a GPX file.', PublisherFailure::InvalidInput );
		}
		if ( in_array( $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || $file['size'] > 10 * 1024 * 1024 ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed text and domain enum, escaped at the REST boundary.
			throw new PublisherServiceError( 'GPX must be no larger than 10 MB.', PublisherFailure::TooLarge );
		}
		if ( UPLOAD_ERR_OK !== $file['error'] || $file['size'] < 1 || '' === $file['tmp_name'] || ! str_ends_with( strtolower( $file['name'] ), '.gpx' ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed text and domain enum, escaped at the REST boundary.
			throw new PublisherServiceError( 'Choose a GPX file.', PublisherFailure::InvalidInput );
		}
		return array(
			'tmp_name' => $file['tmp_name'],
			'name'     => $file['name'],
			'error'    => $file['error'],
			'size'     => $file['size'],
		);
	}
}
