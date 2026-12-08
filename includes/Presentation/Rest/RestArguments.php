<?php
/**
 * Shared strict input schemas for local publisher actions.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Rest;

use TrailUp\Maps\Domain\Models\MapReference;

/** Validate untrusted input before invoking application ports. */
final class RestArguments {
	/** Read the request schema for an explicitly registered action.
	 *
	 * @param string $path Route pattern.
	 * @param string $method HTTP verb.
	 * @return array<string,array<string,mixed>>
	 */
	public static function publisher( string $path, string $method ): array {
		$args = str_contains( $path, '(?P<id>' ) ? array( 'id' => self::uuid() ) : array();
		if ( str_ends_with( $path, '/publish' ) ) {
			$args['revision']  = self::uuid();
			$args['confirmed'] = self::confirmation();
			if ( str_contains( $path, '/maps/' ) ) {
				$args['downloadEnabled'] = array(
					'type'              => 'boolean',
					'validate_callback' => static fn( mixed $v ): bool => is_bool( $v ),
				);
			}
		}
		if ( '/publisher/submissions' === $path && 'POST' === $method ) {
			$args = array(
				'mapId'     => self::uuid(),
				'revision'  => self::uuid(),
				'notes'     => self::text( 2000 ),
				'confirmed' => self::confirmation(),
			);
		}
		if ( str_contains( $path, '/collections' ) && in_array( $method, array( 'POST', 'PUT' ), true ) && ! preg_match( '#/(?:publish|cache)$#', $path ) ) {
			$args = array_merge(
				$args,
				array(
					'title'            => self::text( 120, true ),
					'requestId'        => self::uuid(),
					'items'            => array(
						'required' => true,
						'type'     => 'array',
						'minItems' => 2,
						'maxItems' => 20,
						'items'    => array(
							'type'                 => 'object',
							'required'             => array( 'source', 'sourceId', 'color', 'description' ),
							'additionalProperties' => false,
							'properties'           => array(
								'source'      => array(
									'type' => 'string',
									'enum' => array( 'catalog', 'publisher' ),
								),
								'sourceId'    => array(
									'type'   => 'string',
									'format' => 'uuid',
								),
								'color'       => array(
									'type' => 'string',
									'enum' => array( '#d97706', '#2563eb', '#16a34a', '#dc2626', '#9333ea', '#0891b2', '#db2777', '#475569' ),
								),
								'label'       => array(
									'type'      => 'string',
									'maxLength' => 64,
								),
								'description' => array(
									'type'      => 'string',
									'maxLength' => 240,
								),
							),
						),
					),
					'expectedRevision' => self::uuid( 'PUT' === $method ),
				)
			);
		}
		if ( '/publisher/imports' === $path && 'POST' === $method ) {
			$args = array(
				'idempotencyKey'   => self::uuid(),
				'title'            => self::text( 120 ),
				'targetMapId'      => self::uuid( false ),
				'expectedRevision' => self::uuid( false ),
			);
		}
		return $args;
	}
	/** Strict UUID validation, independent of coercion.
	 *
	 * @param bool $required Whether the action needs the field.
	 * @return array<string,mixed>
	 */
	public static function uuid( bool $required = true ): array {
		return array(
			'type'              => 'string',
			'format'            => 'uuid',
			'required'          => $required,
			'validate_callback' => static fn( mixed $v ): bool => is_string( $v ) && MapReference::is_uuid( $v ),
		);
	}
	/** Require a JSON boolean true; strings must never authorize publication.
	 *
	 * @return array<string,mixed>
	 */
	private static function confirmation(): array {
		return array(
			'required'          => true,
			'type'              => 'boolean',
			'enum'              => array( true ),
			'validate_callback' => static fn( mixed $v ): bool => true === $v,
		);
	}
	/** Bounded user text, sanitized after validation.
	 *
	 * @param int  $maximum Character limit.
	 * @param bool $nonempty Require a nonempty title.
	 * @return array<string,mixed>
	 */
	private static function text( int $maximum, bool $nonempty = false ): array {
		return array(
			'required'          => true,
			'type'              => 'string',
			'maxLength'         => $maximum,
			'minLength'         => $nonempty ? 1 : 0,
			'validate_callback' => static fn( mixed $v ): bool => is_string( $v ) && mb_strlen( $v ) <= $maximum && ( ! $nonempty || '' !== trim( sanitize_text_field( $v ) ) ),
			'sanitize_callback' => 'sanitize_textarea_field',
		);
	}
}
