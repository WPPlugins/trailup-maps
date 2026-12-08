<?php
/**
 * Translate safe allowlisted errors at the presentation boundary.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Privacy;

/** Domain and transport layers remain independent of WordPress translation globals. */
final class ErrorMessages {
	/** Translate a known failure without exposing remote response bodies.
	 *
	 * @param \Throwable $error Application failure.
	 */
	public static function translate( \Throwable $error ): string {
		return match ( $error->getMessage() ) {
			'Not enough server memory to import this GPX. Try a smaller file.' => __( 'Not enough server memory to import this GPX. Try a smaller file.', 'trailup-maps' ),
			'Another request is refreshing the connection. Try again.' => __( 'Another request is refreshing the connection. Try again.', 'trailup-maps' ),
			'Ask an administrator to connect the TrailUp account.' => __( 'Ask an administrator to connect the TrailUp account.', 'trailup-maps' ),
			'Check the file, connection code or publication confirmation.' => __( 'Check the file, connection code or publication confirmation.', 'trailup-maps' ),
			'Choose a GPX file and retry the import.' => __( 'Choose a GPX file and retry the import.', 'trailup-maps' ),
			'Choose a GPX file.' => __( 'Choose a GPX file.', 'trailup-maps' ),
			'Confirm that this route may be published.' => __( 'Confirm that this route may be published.', 'trailup-maps' ),
			'Connection code expired. Start a new connection.' => __( 'Connection code expired. Start a new connection.', 'trailup-maps' ),
			'Connection was declined or expired. Start again.' => __( 'Connection was declined or expired. Start again.', 'trailup-maps' ),
			'Enter a map title.' => __( 'Enter a map title.', 'trailup-maps' ),
			'GPX exceeds the file or point limit.' => __( 'GPX exceeds the file or point limit.', 'trailup-maps' ),
			'GPX must be no larger than 10 MB.' => __( 'GPX must be no larger than 10 MB.', 'trailup-maps' ),
			'Invalid catalog canonical URL.' => __( 'Invalid catalog canonical URL.', 'trailup-maps' ),
			'Invalid catalog metrics.' => __( 'Invalid catalog metrics.', 'trailup-maps' ),
			'Invalid catalog response shape.' => __( 'Invalid catalog response shape.', 'trailup-maps' ),
			'Invalid catalog response.' => __( 'Invalid catalog response.', 'trailup-maps' ),
			'Invalid connection response.' => __( 'Invalid connection response.', 'trailup-maps' ),
			'Invalid embed identifier.' => __( 'Invalid embed identifier.', 'trailup-maps' ),
			'Invalid map display settings.' => __( 'Invalid map display settings.', 'trailup-maps' ),
			'Invalid public map reference.' => __( 'Invalid public map reference.', 'trailup-maps' ),
			'Invalid publisher identifier.' => __( 'Invalid publisher identifier.', 'trailup-maps' ),
			'Invalid publisher map response.' => __( 'Invalid publisher map response.', 'trailup-maps' ),
			'Invalid publisher request.' => __( 'Invalid publisher request.', 'trailup-maps' ),
			'Invalid publisher response.' => __( 'Invalid publisher response.', 'trailup-maps' ),
			'Invalid publisher token response.' => __( 'Invalid publisher token response.', 'trailup-maps' ),
			'Local map unavailable.' => __( 'Local map unavailable.', 'trailup-maps' ),
			'Missing catalog preview.' => __( 'Missing catalog preview.', 'trailup-maps' ),
			'OpenSSL is required to connect TrailUp.' => __( 'OpenSSL is required to connect TrailUp.', 'trailup-maps' ),
			'OpenSSL is required to connect the TrailUp account.' => __( 'OpenSSL is required to connect the TrailUp account.', 'trailup-maps' ),
			'Reconnect the TrailUp account.' => __( 'Reconnect the TrailUp account.', 'trailup-maps' ),
			'The TrailUp catalog is temporarily unavailable or the route is no longer public.' => __( 'The TrailUp catalog is temporarily unavailable or the route is no longer public.', 'trailup-maps' ),
			'The TrailUp service could not be reached. Try again with the same file.' => __( 'The TrailUp service could not be reached. Try again with the same file.', 'trailup-maps' ),
			'The draft or map is unavailable.' => __( 'The draft or map is unavailable.', 'trailup-maps' ),
			'The publisher service is temporarily unavailable.' => __( 'The publisher service is temporarily unavailable.', 'trailup-maps' ),
			'The request conflicts with a newer draft. Refresh the library.' => __( 'The request conflicts with a newer draft. Refresh the library.', 'trailup-maps' ),
			'Too many pending requests. Wait and try again.' => __( 'Too many pending requests. Wait and try again.', 'trailup-maps' ),
			'Unable to create preview metadata.' => __( 'Unable to create preview metadata.', 'trailup-maps' ),
			'Unable to download the attributed map preview.' => __( 'Unable to download the attributed map preview.', 'trailup-maps' ),
			'Unable to encrypt publisher credentials.' => __( 'Unable to encrypt publisher credentials.', 'trailup-maps' ),
			'Unable to load the local map.' => __( 'Unable to load the local map.', 'trailup-maps' ),
			'Unable to load the private collection preview.' => __( 'Unable to load the private collection preview.', 'trailup-maps' ),
			'Unable to load the private draft preview.' => __( 'Unable to load the private draft preview.', 'trailup-maps' ),
			'Unable to prepare the preview.' => __( 'Unable to prepare the preview.', 'trailup-maps' ),
			'Unable to read preview size.' => __( 'Unable to read preview size.', 'trailup-maps' ),
			'Unable to read the uploaded GPX file.' => __( 'Unable to read the uploaded GPX file.', 'trailup-maps' ),
			'Unable to save publisher credentials.' => __( 'Unable to save publisher credentials.', 'trailup-maps' ),
			'Unable to save the local map.' => __( 'Unable to save the local map.', 'trailup-maps' ),
			'Unable to store the map preview.' => __( 'Unable to store the map preview.', 'trailup-maps' ),
			'Unsupported catalog contract.' => __( 'Unsupported catalog contract.', 'trailup-maps' ),
			'WordPress keys changed. Reconnect the TrailUp account.' => __( 'WordPress keys changed. Reconnect the TrailUp account.', 'trailup-maps' ),
			'You cannot edit this local map.' => __( 'You cannot edit this local map.', 'trailup-maps' ),
			'You cannot manage this map.' => __( 'You cannot manage this map.', 'trailup-maps' ),
			default => __( 'The request could not be completed. Try again or reconnect TrailUp.', 'trailup-maps' ),
		};
	}
}
