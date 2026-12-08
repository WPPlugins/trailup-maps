<?php
/**
 * Local catalog request schemas.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Rest;

/** Reject malformed parameters before calling the remote service. */
final class CatalogArguments {
	/** Search parameters.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function search(): array {
		$args = array(
			'offset'         => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 10000,
				'default' => 0,
			),
			'maxDurationMin' => array(
				'type'    => 'integer',
				'minimum' => 30,
				'maximum' => 720,
			),
		);
		foreach ( array( 'query', 'region', 'difficulty' ) as $key ) {
			$args[ $key ] = array(
				'type'              => 'string',
				'maxLength'         => 120,
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => 'rest_validate_request_arg',
			);
		}
		return $args;
	}
	/** Public link lookup parameters.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function resolve(): array {
		return array(
			'url' => array(
				'required'          => true,
				'type'              => 'string',
				'format'            => 'uri',
				'maxLength'         => 2048,
				'validate_callback' => static fn( mixed $url ): bool => is_string( $url ) && strlen( $url ) <= 2048 && ( new \TrailUp\Maps\Infrastructure\Api\ServiceConfig() )->is_route_url( $url ),
			),
		);
	}
}
