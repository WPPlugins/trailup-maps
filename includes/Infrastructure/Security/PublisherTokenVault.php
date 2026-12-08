<?php
/**
 * Authenticated encryption of site-local, nonautoloaded secrets.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Security;

use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;
use TrailUp\Maps\Domain\Models\PublisherCredentials;
/** Derive the encryption key from WordPress salts; never store it with ciphertext. */
final class PublisherTokenVault {
	/** Read the normalized, current blog address. */
	public function site_url(): string {
		return untrailingslashit( home_url( '/' ) );
	}
	/** Read or create the installation UUID. */
	public function site_id(): string {
		$id = get_option( 'trailup_maps_site_id' );
		if ( ! is_string( $id ) || ! wp_is_uuid( $id ) ) {
			$id = wp_generate_uuid4();
			update_option( 'trailup_maps_site_id', $id, false );
		}
		return $id;
	}
	/** Read encrypted credentials, rejecting a copied site's changed URL.
	 *
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function credentials(): ?PublisherCredentials {
		$data = $this->read( 'trailup_maps_connection' );
		if ( ! $data ) {
			return null;
		}
		if ( ( $data['site_url'] ?? '' ) !== $this->site_url() ) {
			return null;
		}
		foreach ( array( 'access_token', 'refresh_token', 'site_id', 'site_url' ) as $key ) {
			if ( ! isset( $data[ $key ] ) || ! is_string( $data[ $key ] ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
				throw new PublisherServiceError( 'Reconnect the TrailUp account.', PublisherFailure::Unauthorized );
			}
		}
		return new PublisherCredentials( $data['access_token'], $data['refresh_token'], (int) ( $data['expires_at'] ?? 0 ), $data['site_id'], $data['site_url'] );
	}
	/** Save newly issued credentials.
	 *
	 * @param array<string,mixed> $tokens Token response.
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function save_tokens( array $tokens ): void {
		if ( ! isset( $tokens['access_token'], $tokens['refresh_token'], $tokens['expires_in'] ) || ! is_string( $tokens['access_token'] ) || ! is_string( $tokens['refresh_token'] ) || ! is_numeric( $tokens['expires_in'] ) ) {
			throw new PublisherServiceError( 'Invalid publisher token response.' );
		}
		$this->write(
			'trailup_maps_connection',
			array(
				'access_token'  => $tokens['access_token'],
				'refresh_token' => $tokens['refresh_token'],
				'expires_at'    => time() + (int) $tokens['expires_in'],
				'site_id'       => $this->site_id(),
				'site_url'      => $this->site_url(),
			)
		);
	}
	/** Prepare identity for a fresh pairing; a clone must not take over the original installation.
	 *
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function prepare_pairing(): void {
		try {
			$old = $this->read( 'trailup_maps_connection' );
		} catch ( PublisherServiceError $error ) {
			if ( PublisherFailure::Unauthorized !== $error->failure ) {
				throw $error;
			}
			// Unreadable salts/ciphertext require a fresh identity, as with a copied site.
			$this->clear();
			update_option( 'trailup_maps_site_id', wp_generate_uuid4(), false );
			return;
		}
		if ( $old && ( $old['site_url'] ?? '' ) !== $this->site_url() ) {
			update_option( 'trailup_maps_site_id', wp_generate_uuid4(), false );
		}
	}

	/** Read private pending data.
	 *
	 * @return array<string,mixed>|null
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function pending(): ?array {
		return $this->read( 'trailup_maps_pairing' );
	}
	/** Store a pending device code server-side.
	 *
	 * @param array<string,mixed> $data Pairing data.
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function save_pending( array $data ): void {
		$this->write( 'trailup_maps_pairing', $data );
	}
	/** Remove the pending grant.
	 *
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function clear_pending(): void {
		delete_option( 'trailup_maps_pairing' );
	}
	/** Forget server-side credentials after remote revocation.
	 *
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function clear(): void {
		delete_option( 'trailup_maps_connection' );
		$this->clear_pending();}
	/** Whether local secrets exist, for a reconnect notice.
	 *
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	public function has_saved_connection(): bool {
		return is_string( get_option( 'trailup_maps_connection' ) );}
	/** Read an encrypted JSON object.
	 *
	 * @param string $option Option key.
	 * @return array<string,mixed>|null
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	private function read( string $option ): ?array {
		$encoded = get_option( $option );
		if ( ! is_string( $encoded ) ) {
			return null;
		}
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			throw new PublisherServiceError( 'OpenSSL is required to connect TrailUp.' );
		}
// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Binary ciphertext or protected PNG encoding; never executable code.
		$packed = base64_decode( $encoded, true );
		if ( false === $packed || strlen( $packed ) < 29 ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Reconnect the TrailUp account.', PublisherFailure::Unauthorized );
		}
		$plain = openssl_decrypt( substr( $packed, 28 ), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, substr( $packed, 0, 12 ), substr( $packed, 12, 16 ), 'trailup-maps-v1' );
		if ( false === $plain ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'WordPress keys changed. Reconnect the TrailUp account.', PublisherFailure::Unauthorized );
		}
		$data = json_decode( $plain, true, 32 );
		if ( ! is_array( $data ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed message and a typed enum category; the enum is not output.
			throw new PublisherServiceError( 'Reconnect the TrailUp account.', PublisherFailure::Unauthorized );
		}return $data;
	}
	/** Encrypt before persistence.
	 *
	 * @param string              $option Option key.
	 * @param array<string,mixed> $data Private data.
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	private function write( string $option, array $data ): void {
		$iv   = random_bytes( 12 );
		$tag  = '';
		$json = wp_json_encode( $data );
		if ( false === $json ) {
			throw new PublisherServiceError( 'Unable to save publisher credentials.' );
		}
		$encrypted = openssl_encrypt( $json, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag, 'trailup-maps-v1' );
		if ( false === $encrypted ) {
			throw new PublisherServiceError( 'Unable to encrypt publisher credentials.' );
		}
// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Binary ciphertext or protected PNG encoding; never executable code.
		update_option( $option, base64_encode( $iv . $tag . $encrypted ), false );
	}
	/** Resolve a server-only key.
	 *
	 * @throws PublisherServiceError If the operation cannot complete.
	 */
	private function key(): string {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			throw new PublisherServiceError( 'OpenSSL is required to connect the TrailUp account.' );
		}return hash_hkdf( 'sha256', wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), 32, 'trailup-maps-v1' );}
}
