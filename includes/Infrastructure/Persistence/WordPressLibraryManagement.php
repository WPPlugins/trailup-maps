<?php
/**
 * WordPress adapter for local reference actions.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Persistence;

use TrailUp\Maps\Domain\Ports\LocalLibraryManagement;
use TrailUp\Maps\Domain\Errors\PublisherServiceError;
use TrailUp\Maps\Domain\Errors\PublisherFailure;

/** Source map geometry and publication remain in TrailUp. */
final readonly class WordPressLibraryManagement implements LocalLibraryManagement {
	/** Inject local adapters.
	 *
	 * @param WordPressMapLibrary $library Local metadata.
	 * @param WordPressMapUsage   $usage Local post index.
	 */
	public function __construct( private WordPressMapLibrary $library, private WordPressMapUsage $usage ) {}
	/** Rename only an authorized local reference.
	 *
	 * @param int    $id Local reference.
	 * @param string $title Local title.
	 * @param int    $actor Local author.
	 * @param bool   $edit_others Editor permission.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError Invalid input or failed local operation.
	 */
	public function rename( int $id, string $title, int $actor, bool $edit_others ): array {
		$post = $this->post( $id );
		if ( (int) $post->post_author !== $actor && ! $edit_others ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Safe fixed message and domain failure enum, escaped by presentation.
			throw new PublisherServiceError( 'You cannot edit this local map.', PublisherFailure::Forbidden ); }
		$title = mb_substr( sanitize_text_field( $title ), 0, 120 );
		if ( '' === trim( $title ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Safe fixed message and domain failure enum, escaped by presentation.
			throw new PublisherServiceError( 'Enter a map title.', PublisherFailure::InvalidInput ); }
		$result = wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => $title,
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Safe fixed message and domain failure enum, escaped by presentation.
			throw new PublisherServiceError( 'Unable to save the local map.' ); }
		return $this->library->record( $this->post( $id ) );
	}
	/** Duplicate a public local reference without copying geometry or issuing remote writes.
	 *
	 * @param int $id Local reference.
	 * @param int $actor Local author.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError Invalid input or failed local operation.
	 */
	public function duplicate( int $id, int $actor ): array {
		$post   = $this->post( $id );
		$result = wp_insert_post(
			array(
				'post_type'   => 'trailup_map',
				'post_status' => 'private',
				'post_title'  => $post->post_title,
				'post_author' => $actor,
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Safe fixed message and domain failure enum, escaped by presentation.
			throw new PublisherServiceError( 'Unable to save the local map.' ); }
		foreach ( array( '_trailup_route_id', '_trailup_manifest', '_trailup_preview_id', '_trailup_canonical_url' ) as $key ) {
			update_post_meta( $result, $key, get_post_meta( $id, $key, true ) ); }
		$manifest = get_post_meta( $id, '_trailup_manifest', true );
		if ( is_array( $manifest ) && isset( $manifest['source'] ) && is_string( $manifest['source'] ) ) {
			update_post_meta( $result, '_trailup_source', $manifest['source'] );
		}
		Installer::backfill_map( $result );
		return $this->library->record( $this->post( $result ) );
	}
	/** Read usage without sending article URLs to TrailUp.
	 *
	 * @param int $id Local reference.
	 * @return array<string,mixed>
	 * @throws PublisherServiceError Invalid input or failed local operation.
	 */
	public function usage( int $id ): array {
		$record = $this->library->record( $this->post( $id ) );
		return array( 'items' => $this->usage->find( (string) $record['source'], (string) $record[ 'catalog' === $record['source'] ? 'routeId' : 'mapId' ] ) );
	}
	/** Validate local identity.
	 *
	 * @param int $id Local reference.
	 * @throws PublisherServiceError Local reference is unavailable.
	 */
	private function post( int $id ): \WP_Post {
		$post = get_post( $id );
		if ( ! $post || 'trailup_map' !== $post->post_type || 'private' !== $post->post_status ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Safe fixed message and domain failure enum, escaped by presentation.
			throw new PublisherServiceError( 'Local map unavailable.', PublisherFailure::Unavailable ); }
		return $post;
	}
}
