<?php
/**
 * Public catalog reference.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Models;

use TrailUp\Maps\Domain\Errors\InvalidMapReference;

/** A public identifier is not an authorization credential. */
final readonly class MapReference {
	/**
	 * Validate the first supported source.
	 *
	 * @param string $source Source kind.
	 * @param string $id Public route identifier.
	 * @throws InvalidMapReference Unsupported source or identifier.
	 */
	public function __construct( public string $source, public string $id ) {
		if ( ! in_array( $source, array( 'catalog', 'publisher', 'collection' ), true ) || ! self::is_uuid( $id ) ) {
			throw new InvalidMapReference( 'Invalid public map reference.' );
		}
	}

	/**
	 * Check an RFC 4122 UUID.
	 *
	 * @param string $value Candidate value.
	 */
	public static function is_uuid( string $value ): bool {
		return 1 === preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-[1-5][a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/iD', $value );
	}
}
