<?php
/**
 * Public catalog manifest value object.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Models;

use TrailUp\Maps\Domain\Errors\CatalogServiceError;

/** Validated public metadata; never contains geometry or account data. */
final readonly class PublicMap {
	/**
	 * Store the validated manifest.
	 *
	 * @param array<string, mixed> $data Public metadata.
	 * @throws CatalogServiceError Invalid contract response.
	 */
	public function __construct( public array $data ) {
		foreach ( array( 'title', 'revision', 'canonicalUrl', 'source' ) as $key ) {
			if ( ! isset( $data[ $key ] ) || ! is_string( $data[ $key ] ) || '' === $data[ $key ] ) {
				throw new CatalogServiceError( 'Invalid catalog response.' );
			}
		}
		new MapReference( $this->text( 'source' ), $this->id() );
		if ( 1 !== ( $data['schemaVersion'] ?? null ) ) {
			throw new CatalogServiceError( 'Unsupported catalog contract.' );
		}
		foreach ( 'collection' === $this->text( 'source' ) ? array() : array( 'distanceM', 'durationMin', 'ascentM', 'descentM' ) as $key ) {
			$value = $data[ $key ] ?? null;
			if ( ! array_key_exists( $key, $data ) || ( ! in_array( $key, array( 'ascentM', 'descentM' ), true ) && null === $value ) || ( null !== $value && ( ( ! is_int( $value ) && ! is_float( $value ) ) || ! is_finite( (float) $value ) || $value < 0 ) ) ) {
				throw new CatalogServiceError( 'Invalid catalog metrics.' );
			}
		}
		if ( ! isset( $data['preview'] ) || ! is_array( $data['preview'] ) || ! isset( $data['preview']['url'] ) || ! is_string( $data['preview']['url'] ) ) {
			throw new CatalogServiceError( 'Missing catalog preview.' );
		}
	}

	/** Read the identifier matching the source. */
	public function id(): string {
		return $this->text( 'catalog' === $this->text( 'source' ) ? 'routeId' : 'mapId' ); }

	/** Read an already validated string property.
	 *
	 * @param string $key Field name.
	 */
	public function text( string $key ): string {
		return isset( $this->data[ $key ] ) && is_string( $this->data[ $key ] ) ? $this->data[ $key ] : '';
	}
}
