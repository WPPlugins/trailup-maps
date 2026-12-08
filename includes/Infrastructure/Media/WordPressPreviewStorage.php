<?php
/**
 * Locally cached, attributed catalog PNGs.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Media;

use TrailUp\Maps\Domain\Models\PublicMap;
use TrailUp\Maps\Domain\Ports\PreviewStorage;
use TrailUp\Maps\Domain\Errors\CatalogServiceError;
use TrailUp\Maps\Infrastructure\Api\ServiceConfig;

/** Preview work happens during editing, never on an article request. */
final readonly class WordPressPreviewStorage implements PreviewStorage {
	/** Inject the approved service origin.
	 *
	 * @param ServiceConfig $config Service configuration.
	 */
	public function __construct( private ServiceConfig $config ) {}
	/** Store or reuse a complete, uncropped public PNG.
	 *
	 * @param PublicMap $map Public metadata.
	 * @throws CatalogServiceError Download or local storage failure.
	 */
	public function store( PublicMap $map ): int {
		$key      = hash( 'sha256', 'basemap-v1:' . $map->text( 'source' ) . ':' . $map->id() . ':' . $map->text( 'revision' ) );
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'fields'         => 'ids',
				'posts_per_page' => 1,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded local reference lookup during editing.
				'meta_key'       => '_trailup_preview_key',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Bounded local reference lookup during editing.
				'meta_value'     => $key,
			)
		);
		if ( isset( $existing[0] ) && wp_get_attachment_url( $existing[0] ) ) {
			return $existing[0]; }
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$temporary = wp_tempnam( 'trailup-preview.png' );
		if ( ! $temporary ) {
			throw new CatalogServiceError( 'Unable to prepare the preview.' ); }
		$url  = $this->config->api_origin() . '/api/v1/embeds/' . $map->text( 'source' ) . '/' . rawurlencode( $map->id() ) . '/preview?' . http_build_query( array( 'revision' => $map->text( 'revision' ) ) );
		$args = array(
			'timeout'             => 15,
			'redirection'         => 0,
			'limit_response_size' => 150 * 1024,
			'stream'              => true,
			'filename'            => $temporary,
			'cookies'             => array(),
		);
		try {
			$response = $this->config->is_loopback( $url ) ? wp_remote_get( $url, $args ) : wp_safe_remote_get( $url, $args );
			$image    = wp_getimagesize( $temporary );
			if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) || ! $image || IMAGETYPE_PNG !== $image[2] || 1000 !== $image[0] || 600 !== $image[1] ) {
				throw new CatalogServiceError( 'Unable to download the attributed map preview.' );
			}
			$size = filesize( $temporary );
			if ( false === $size ) {
				throw new CatalogServiceError( 'Unable to read preview size.' );
			}
			$upload = array(
				'name'     => 'trailup-' . substr( $key, 0, 20 ) . '.png',
				'tmp_name' => $temporary,
				'error'    => 0,
				'size'     => $size,
			);
			$file   = wp_handle_sideload(
				$upload,
				array(
					'test_form' => false,
					'mimes'     => array( 'png' => 'image/png' ),
				)
			);
			if ( isset( $file['error'] ) ) {
				throw new CatalogServiceError( 'Unable to store the map preview.' ); }
			$id = wp_insert_attachment(
				array(
					'post_mime_type' => 'image/png',
					'post_title'     => sanitize_text_field( $map->text( 'title' ) ),
					'post_excerpt'   => 'publisher' === $map->text( 'source' ) ? 'TrailUp | Author-provided route' : 'TrailUp | Route data © OpenStreetMap contributors',
					'post_status'    => 'inherit',
				),
				$file['file'],
				0,
				true
			);
			if ( is_wp_error( $id ) ) {
				wp_delete_file( $file['file'] );
				throw new CatalogServiceError( 'Unable to create preview metadata.' ); }
			$uncropped = static function ( array $sizes ): array {
				return array_filter( $sizes, static fn ( array $size ): bool => empty( $size['crop'] ) );
			};
			add_filter( 'intermediate_image_sizes_advanced', $uncropped );
			try {
				wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) ); } finally {
				remove_filter( 'intermediate_image_sizes_advanced', $uncropped ); }
				update_post_meta( $id, '_trailup_preview_key', $key );
				return $id;
		} finally {
			if ( file_exists( $temporary ) ) {
				wp_delete_file( $temporary ); }
		}
	}
}
