<?php
/**
 * Fixed service origins with an explicit local development override.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Api;

/** Site administrators cannot redirect HTTP requests to arbitrary servers. */
final readonly class ServiceConfig {
	/** Resolve API origin. */
	public function api_origin(): string {
		return $this->origin( defined( 'TRAILUP_MAPS_API_ORIGIN' ) ? TRAILUP_MAPS_API_ORIGIN : null );
	}
	/** Resolve player origin. */
	public function embed_origin(): string {
		return $this->origin( defined( 'TRAILUP_MAPS_EMBED_ORIGIN' ) ? TRAILUP_MAPS_EMBED_ORIGIN : null );
	}
	/** Validate a canonical route URL from metadata.
	 *
	 * @param string $url Candidate.
	 */
	public function is_route_url( string $url ): bool {
		$parts = wp_parse_url( $url );
		return is_array( $parts ) && isset( $parts['scheme'], $parts['host'], $parts['path'] ) &&
			! isset( $parts['user'] ) && ! isset( $parts['pass'] ) && ! isset( $parts['query'] ) && ! isset( $parts['fragment'] ) &&
			1 === preg_match( '#^/(?:trasy/[a-z0-9-]+|(?:mapy|kolekcje)/[a-f0-9-]{36})/?$#D', $parts['path'] ) &&
			( ( 'https' === $parts['scheme'] && 'trailup.pl' === $parts['host'] && ! isset( $parts['port'] ) ) || $this->is_loopback( $url ) );
	}
	/** Test only configured local/development origins.
	 *
	 * @param string $url Candidate.
	 */
	public function is_loopback( string $url ): bool {
		$parts = wp_parse_url( $url );
		return in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) && is_array( $parts ) &&
			in_array( $parts['host'] ?? '', array( 'localhost', '127.0.0.1', '[::1]', 'host.docker.internal' ), true ) &&
			in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true );
	}
	/** Restrict environment overrides to loopback origins.
	 *
	 * @param mixed $candidate Configured constant.
	 */
	private function origin( mixed $candidate ): string {
		if ( is_string( $candidate ) && $this->is_loopback( $candidate ) ) {
			$parts = wp_parse_url( $candidate );
			if ( is_array( $parts ) && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) && ! isset( $parts['query'] ) && ! isset( $parts['fragment'] ) && empty( $parts['path'] ) ) {
				return $candidate;
			}
		}
		return 'https://trailup.pl';
	}
}
