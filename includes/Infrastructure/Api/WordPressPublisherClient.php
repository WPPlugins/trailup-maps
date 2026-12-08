<?php
/**
 * Server-only publisher HTTP client and grant lifecycle.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Api;

use TrailUp\Maps\Domain\Ports\PublisherGateway;
use TrailUp\Maps\Domain\Models\PublicMap;
use TrailUp\Maps\Domain\Models\MapReference;
use TrailUp\Maps\Domain\Models\PublisherCredentials;
use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;
use TrailUp\Maps\Infrastructure\Security\PublisherTokenVault;
/** Neither access tokens nor device secrets leave this adapter in a REST response. */
final readonly class WordPressPublisherClient implements PublisherGateway {
	/** Inject server dependencies.
	 *
	 * @param ServiceConfig       $config Fixed service origins.
	 * @param PublisherTokenVault $vault Encrypted credentials.
	 */
	public function __construct( private ServiceConfig $config, private PublisherTokenVault $vault ) {
	}
	/** Begin the device grant.
	 *
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function begin(): array {
		$this->vault->prepare_pairing();
		$data = $this->json(
			'POST',
			'/api/v1/publishers/auth/device',
			array(
				'client_id' => 'trailup-wordpress',
				'site_id'   => $this->vault->site_id(),
				'site_url'  => $this->vault->site_url(),
				'site_name' => mb_substr( wp_strip_all_tags( get_bloginfo( 'name' ) ), 0, 120 ),
			),
			false
		);
		foreach ( array( 'device_code', 'user_code', 'verification_uri', 'verification_uri_complete' ) as $key ) {
			if ( ! isset( $data[ $key ] ) || ! is_string( $data[ $key ] ) ) {
				throw new PublisherServiceError( 'Invalid connection response.' );

			}
		}
		$uri = $this->config->embed_origin() . '/wydawcy/polacz';
		// Reconstruct the trusted UI URL rather than following a remote redirect value.
		$pending = array(
			'device_code'     => $data['device_code'],
			'user_code'       => $data['user_code'],
			'verificationUrl' => $uri . '?' . http_build_query( array( 'user_code' => $data['user_code'] ) ),
			'expiresAt'       => time() + 900,
			'interval'        => 5,
			'nextPoll'        => time() + 5,
			'site_url'        => $this->vault->site_url(),
		);
		$this->vault->save_pending( $pending );
		return $this->public_pending( $pending );
	}
	/** Poll the grant at the server's prescribed interval.
	 *
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function poll(): array {
		$pending = $this->vault->pending();
		if ( ! $pending ) {
			return $this->status();

		}
		if ( ( $pending['site_url'] ?? '' ) !== $this->vault->site_url() || (int) ( $pending['expiresAt'] ?? 0 ) <= time() ) {
			$this->vault->clear_pending();
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Connection code expired. Start a new connection.', PublisherFailure::InvalidInput );
		}
		if ( (int) ( $pending['nextPoll'] ?? 0 ) > time() ) {
			return $this->public_pending( $pending );

		}
		$data = $this->json(
			'POST',
			'/api/v1/publishers/auth/token',
			array(
				'client_id'   => 'trailup-wordpress',
				'grant_type'  => 'urn:ietf:params:oauth:grant-type:device_code',
				'device_code' => $pending['device_code'],
			),
			false,
			true
		);
		if ( isset( $data['error'] ) ) {
			if ( in_array( $data['error'], array( 'authorization_pending', 'slow_down' ), true ) ) {
				$interval            = (int) ( $pending['interval'] ?? 5 ) + ( 'slow_down' === $data['error'] ? 5 : 0 );
				$pending['interval'] = $interval;
				$pending['nextPoll'] = time() + $interval;
				$this->vault->save_pending( $pending );
				return $this->public_pending( $pending );
			}
			$this->vault->clear_pending();
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Connection was declined or expired. Start again.', PublisherFailure::InvalidInput );

		}
		$this->vault->save_tokens( $data );
		$this->vault->clear_pending();
		return array( 'connected' => true );
	}
	/** Return only nonsecret connection flags.
	 *
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function status(): array {
		try {
			$credentials = $this->vault->credentials();
		} catch ( PublisherServiceError ) {
			return array(
				'connected'      => false,
				'needsReconnect' => true,
			);
		}
		if ( $credentials ) {
			try {
				$this->json( 'GET', '/api/v1/publishers/auth/status' );
			} catch ( PublisherServiceError $error ) {
				if ( PublisherFailure::Unauthorized === $error->failure ) {
					return array(
						'connected'      => false,
						'needsReconnect' => true,
					);

				}
				throw $error;
			}
		}
		return array(
			'connected'      => null !== $credentials,
			'needsReconnect' => null === $credentials && $this->vault->has_saved_connection(),
		);
	}
	/** Revoke management only.
	 */
	public function disconnect(): void {
		$this->json( 'POST', '/api/v1/publishers/auth/revoke' );
		$this->vault->clear();
	}
	/** Read shared library and manageable drafts.
	 *
	 * @return array<string,mixed>
	 */
	public function library(): array {
		return $this->json( 'GET', '/api/v1/publishers/library' );
	}
	/** Read an authorized report.
	 *
	 * @return array<string,mixed>
	 */
	public function report(): array {
		return $this->json( 'GET', '/api/v1/publishers/reports' ); }
	/** Read this library's suggestions.
	 *
	 * @return array<string,mixed>
	 */
	public function submissions(): array {
		return $this->json( 'GET', '/api/v1/publishers/submissions' ); }
	/** Submit a specific revision.
	 *
	 * @param string $id Map ID.
	 * @param string $revision Revision ID.
	 * @param string $notes Editorial context.
	 * @return array<string,mixed>
	 */
	public function submit( string $id, string $revision, string $notes ): array {
		$this->validate_id( $id );
		$this->validate_id( $revision );
		return $this->json(
			'POST',
			'/api/v1/publishers/submissions',
			array(
				'mapId'     => $id,
				'revision'  => $revision,
				'notes'     => $notes,
				'confirmed' => true,
			)
		);
	}

	/** Upload an in-memory temporary file without writing WordPress media.
	 *
	 * @param string      $contents Temporary GPX bytes.
	 * @param string      $key Stable request UUID.
	 * @param string      $title User title.
	 * @param string|null $map_id Existing map for replacement.
	 * @param string|null $revision Expected draft revision.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function import( string $contents, string $key, string $title, ?string $map_id = null, ?string $revision = null ): array {
		\TrailUp\Maps\Infrastructure\Runtime\GpxUploadBudget::check( strlen( $contents ) );
		if ( strlen( $contents ) > 10 * 1024 * 1024 ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'GPX must be no larger than 10 MB.', PublisherFailure::TooLarge );

		}
		$boundary = 'trailup-' . bin2hex( random_bytes( 16 ) );
		$body     = '';
		$fields   = array(
			'idempotencyKey' => $key,
			'title'          => $title,
		);
		if ( null !== $map_id && null !== $revision ) {
			$this->validate_id( $map_id );
			$this->validate_id( $revision );
			$fields['targetMapId']      = $map_id;
			$fields['expectedRevision'] = $revision; }
		foreach ( $fields as $name => $value ) {
			$body .= '--' . $boundary . "\r\nContent-Disposition: form-data; name=\"" . $name . "\"\r\n\r\n" . $value . "\r\n";
		}
		$body .= '--' . $boundary . "\r\nContent-Disposition: form-data; name=\"file\"; filename=\"route.gpx\"\r\nContent-Type: application/gpx+xml\r\n\r\n" . $contents . "\r\n--" . $boundary . "--\r\n";
		return $this->decode( $this->request( 'POST', '/api/v1/publishers/routes/imports', $body, 'multipart/form-data; boundary=' . $boundary, true ) );
	}
	/** Poll one private import.
	 *
	 * @param string $id Import ID.
	 * @return array<string,mixed>
	 */
	public function import_status( string $id ): array {
		$this->validate_id( $id );
		return $this->json( 'GET', '/api/v1/publishers/routes/imports/' . $id );
	}
	/** Read draft metadata and a protected, in-memory image.
	 *
	 * @param string $id Map ID.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function draft( string $id ): array {
		$this->validate_id( $id );
		$data     = $this->json( 'GET', '/api/v1/publishers/maps/' . $id );
		$response = $this->request( 'GET', '/api/v1/publishers/maps/' . $id . '/preview', '', null, true );
		$png      = wp_remote_retrieve_body( $response );
		if ( 200 !== wp_remote_retrieve_response_code( $response ) || strlen( $png ) > 150 * 1024 || ! str_starts_with( $png, "\x89PNG\r\n\x1a\n" ) ) {
			throw new PublisherServiceError( 'Unable to load the private draft preview.' );

		}
// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Binary ciphertext or protected PNG encoding; never executable code.
		$data['previewDataUrl'] = 'data:image/png;base64,' . base64_encode( $png );
		return $data;
	}
	/** Publish after explicit local confirmation.
	 *
	 * @param string    $id Map ID.
	 * @param string    $revision Draft revision.
	 * @param string    $source Validated source.
	 * @param bool|null $download Reader GPX permission.
	 */
	public function publish( string $id, string $revision, string $source = 'publisher', ?bool $download = null ): PublicMap {
		$this->validate_id( $id );
		$this->validate_id( $revision );
		return $this->manifest(
			$this->json(
				'POST',
				'/api/v1/publishers/' . ( 'collection' === $source ? 'collections' : 'maps' ) . '/' . $id . '/publish',
				array_merge(
					array(
						'revision'  => $revision,
						'confirmed' => true,
					),
					null !== $download && 'publisher' === $source ? array( 'downloadEnabled' => $download ) : array()
				)
			),
			$source
		);
	}
	/** Read a public published map for local caching.
	 *
	 * @param string $id Public ID.
	 * @param string $source Validated source.
	 */
	public function public_map( string $id, string $source = 'publisher' ): PublicMap {
		$this->validate_id( $id );
		return $this->manifest( $this->json( 'GET', '/api/v1/embeds/' . $source . '/' . $id, array(), false ), $source );
	}
	/** Disable public access.
	 *
	 * @param string $id Map ID.
	 */
	public function disable( string $id ): void {
		$this->validate_id( $id );
		$this->json( 'POST', '/api/v1/publishers/maps/' . $id . '/disable' );
	}
	/** Start a limited editor session.
	 *
	 * @return array<string,mixed>
	 */
	public function planner_start(): array {
		return $this->json( 'POST', '/api/v1/publishers/planner-sessions' ); }
	/** Read the session result.
	 *
	 * @param string $id Session ID.
	 * @return array<string,mixed>
	 */
	public function planner_status( string $id ): array {
		$this->validate_id( $id );
		return $this->json( 'GET', '/api/v1/publishers/planner-sessions/' . $id ); }
	/** List blog collections.
	 *
	 * @return array<string,mixed>
	 */
	public function collections(): array {
		return $this->json( 'GET', '/api/v1/publishers/collections' ); }
	/** Read metadata and a private PNG without writing a public attachment.
	 *
	 * @param string $id Collection ID.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the protected image is unavailable.
	 */
	public function collection_draft( string $id ): array {
		$this->validate_id( $id );
		$path     = '/api/v1/publishers/collections/' . $id;
		$data     = $this->json( 'GET', $path );
		$response = $this->request( 'GET', $path . '/preview', '', null, true );
		$png      = wp_remote_retrieve_body( $response );
		if ( 200 !== wp_remote_retrieve_response_code( $response ) || strlen( $png ) > 150 * 1024 || ! str_starts_with( $png, "\x89PNG\r\n\x1a\n" ) ) {
			throw new PublisherServiceError( 'Unable to load the private collection preview.' );
		}
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Protected PNG is encoded in memory, never executable content.
		$data['previewDataUrl'] = 'data:image/png;base64,' . base64_encode( $png );
		return $data;
	}
	/** Save a revision without publishing it.
	 *
	 * @param array<string,mixed> $data Collection definition.
	 * @param string|null         $id Existing collection.
	 * @return array<string,mixed>
	 */
	public function collection_save( array $data, ?string $id = null ): array {
		if ( null !== $id ) {
			$this->validate_id( $id ); }
		return $this->json( null === $id ? 'POST' : 'PUT', '/api/v1/publishers/collections' . ( null === $id ? '' : '/' . $id ), $data );
	}

	/** Validate identifiers before path construction.
	 *
	 * @param string $id Candidate.
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	private function validate_id( string $id ): void {
		if ( ! MapReference::is_uuid( $id ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Invalid publisher identifier.', PublisherFailure::InvalidInput );
		}
	}
	/** Validate public metadata.
	 *
	 * @param array<string,mixed> $data Manifest.
	 * @throws PublisherServiceError If the operation cannot complete.
	 * @param string              $source Validated source.
	 */
	private function manifest( array $data, string $source = 'publisher' ): PublicMap {
		$map = new PublicMap( $data );
		if ( $source !== $map->text( 'source' ) || ! $this->config->is_route_url( $map->text( 'canonicalUrl' ) ) ) {
			throw new PublisherServiceError( 'Invalid publisher map response.' );

		}
		return $map;
	}
	/** Expose only user-facing pairing fields.
	 *
	 * @param array<string,mixed> $pending Stored grant.
	 * @return array<string,mixed>
	 */
	private function public_pending( array $pending ): array {
		return array(
			'connected'       => false,
			'pending'         => true,
			'userCode'        => $pending['user_code'],
			'verificationUrl' => $pending['verificationUrl'],
			'expiresAt'       => $pending['expiresAt'],
			'interval'        => $pending['interval'],
		);
	}
	/** Read authenticated JSON.
	 *
	 * @param string              $method HTTP verb.
	 * @param string              $path Internal path.
	 * @param array<string,mixed> $data Request object.
	 * @param bool                $authenticated Require a scoped connection.
	 * @param bool                $allow_oauth Return expected grant errors.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	private function json( string $method, string $path, array $data = array(), bool $authenticated = true, bool $allow_oauth = false ): array {
		$encoded = $data ? wp_json_encode( $data ) : '';
		if ( false === $encoded ) {
			throw new PublisherServiceError( 'Invalid publisher request.' );

		}
		return $this->decode( $this->request( $method, $path, $encoded, 'application/json', $authenticated ), $allow_oauth );
	}
	/** Decode at the transport boundary, never include the raw remote body in errors.
	 *
	 * @param array<string,mixed> $response HTTP result.
	 * @param bool                $allow_oauth Whether expected device errors may pass.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	private function decode( array $response, bool $allow_oauth = false ): array {
		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true, 32 );
		if ( ! is_array( $data ) || array_is_list( $data ) ) {
			throw new PublisherServiceError( 'Invalid publisher response.' );

		}
		if ( $allow_oauth && 400 === $status && isset( $data['error'] ) && is_string( $data['error'] ) && in_array( $data['error'], array( 'authorization_pending', 'slow_down', 'access_denied', 'expired_token', 'invalid_grant' ), true ) ) {
			return array( 'error' => $data['error'] );

		}
		if ( $status < 200 || $status >= 300 ) {
			$messages = array(
				400 => 'Check the file, connection code or publication confirmation.',
				401 => 'Reconnect the TrailUp account.',
				403 => 'You cannot manage this map.',
				404 => 'The draft or map is unavailable.',
				409 => 'The request conflicts with a newer draft. Refresh the library.',
				413 => 'GPX exceeds the file or point limit.',
				429 => 'Too many pending requests. Wait and try again.',
			);
// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed allowlisted text and numeric HTTP status; never a remote response body.
			$failure = match ( $status ) {
				400 => PublisherFailure::InvalidInput,
				401 => PublisherFailure::Unauthorized,
				403 => PublisherFailure::Forbidden,
				404 => PublisherFailure::Unavailable,
				409 => PublisherFailure::Conflict,
				413 => PublisherFailure::TooLarge,
				429 => PublisherFailure::RateLimited,
				default => PublisherFailure::ServiceUnavailable,
			};
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed allowlisted text, never a remote response body.
			throw new PublisherServiceError( $messages[ $status ] ?? 'The publisher service is temporarily unavailable.', $failure );
		}
		return $data;
	}
	/** Send only to the fixed origin.
	 *
	 * @param string      $method HTTP verb.
	 * @param string      $path Internal path.
	 * @param string      $body Request bytes.
	 * @param string|null $content_type Content type.
	 * @param bool        $authenticated Include server credentials.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	private function request( string $method, string $path, string $body, ?string $content_type, bool $authenticated ): array {
		$headers = array( 'Accept' => 'application/json' );
		if ( $content_type ) {
			$headers['Content-Type'] = $content_type;

		}
		if ( $authenticated ) {
			$credentials = $this->valid_credentials();
			$headers     = array_merge(
				$headers,
				array(
					'Authorization'         => 'Bearer ' . $credentials->access_token,
					'X-TrailUp-Site-Id'     => $credentials->site_id,
					'X-TrailUp-Site-Url'    => rawurlencode( $credentials->site_url ),
					'X-TrailUp-Actor'       => (string) get_current_user_id(),
					'X-TrailUp-Edit-Others' => current_user_can( 'trailup_edit_others_maps' ) ? '1' : '0',
				)
			);
		}
		$url      = $this->config->api_origin() . $path;
		$args     = array(
			'method'              => $method,
			'body'                => $body,
			'headers'             => $headers,
			'timeout'             => 30,
			'redirection'         => 0,
			'limit_response_size' => 512 * 1024,
			'cookies'             => array(),
		);
		$response = $this->config->is_loopback( $url ) ? wp_remote_request( $url, $args ) : wp_safe_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			throw new PublisherServiceError( 'The TrailUp service could not be reached. Try again with the same file.' );

		}
		return $response;
	}
	/** Refresh under a site-local option lease to prevent refresh-token reuse races.
	 *
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	private function valid_credentials(): PublisherCredentials {
		$credentials = $this->vault->credentials();
		if ( ! $credentials ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Ask an administrator to connect the TrailUp account.', PublisherFailure::Unauthorized );

		}
		if ( $credentials->expires_at > time() + 60 ) {
			return $credentials;

		}
		$lease = new \TrailUp\Maps\Infrastructure\Security\OptionLease( 'trailup_maps_refresh_lock' );
		if ( ! $lease->acquire() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Another request is refreshing the connection. Try again.', PublisherFailure::RateLimited );

		}
		try {
			wp_cache_delete( 'trailup_maps_connection', 'options' );
			$latest = $this->vault->credentials();
			if ( ! $latest ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
				throw new PublisherServiceError( 'Reconnect the TrailUp account.', PublisherFailure::Unauthorized );

			}
			if ( $latest->expires_at > time() + 60 ) {
				return $latest;

			}
			$tokens = $this->json(
				'POST',
				'/api/v1/publishers/auth/token',
				array(
					'client_id'     => 'trailup-wordpress',
					'grant_type'    => 'refresh_token',
					'refresh_token' => $latest->refresh_token,
					'site_id'       => $latest->site_id,
					'site_url'      => $latest->site_url,
				),
				false
			);
			$this->vault->save_tokens( $tokens );
			$updated = $this->vault->credentials();
			if ( ! $updated ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
				throw new PublisherServiceError( 'Reconnect the TrailUp account.', PublisherFailure::Unauthorized );

			}
			return $updated;
		} finally {
			$lease->release();

		}
	}
}
