<?php
/**
 * Site-local catalog reference library.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Persistence;

use TrailUp\Maps\Domain\Models\PublicMap;
use TrailUp\Maps\Domain\Ports\MapLibrary;
use TrailUp\Maps\Domain\Errors\CatalogServiceError;

/** This post type is never publicly queryable or included in blog REST discovery. */
final class WordPressMapLibrary implements MapLibrary {
	/** Register the local data type independently of installation. */
	public function register(): void {
		register_post_type(
			'trailup_map',
			array(
				'label'              => __( 'Map library', 'trailup-maps' ),
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => false,
				'show_in_rest'       => false,
				'supports'           => array( 'title', 'author' ),
			)
		);
	}
	/** List a bounded page of the entire local library.
	 *
	 * @param int    $limit Page size.
	 * @param int    $offset Page offset.
	 * @param string $query Local title search.
	 * @param string $source Optional source or routes filter.
	 * @return array{items:list<array<string,mixed>>,limit:int,offset:int,total:int,hasMore:bool}
	 */
	public function list_maps( int $limit = 50, int $offset = 0, string $query = '', string $source = '' ): array {
		$limit  = min( 100, max( 1, $limit ) );
		$offset = max( 0, $offset );
		$args   = array(
			'post_type'      => 'trailup_map',
			'post_status'    => 'private',
			'posts_per_page' => $limit,
			'offset'         => $offset,
			'orderby'        => array(
				'modified' => 'DESC',
				'ID'       => 'DESC',
			),
			's'              => $query,
			'search_columns' => array( 'post_title' ),
		);
		if ( '' !== $source && Installer::DATA_VERSION !== get_option( 'trailup_maps_data_version' ) ) {
			return $this->legacy_page( $limit, $offset, $query, $source );
		}
		if ( '' !== $source ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded editor-only lookup, including legacy records.
			$args['meta_query'] = array( $this->source_query( $source ) );
			if ( 'routes' === $source ) {
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Two explicit source predicates, editor-only.
				$args['meta_query'] = array(
					'relation' => 'OR',
					$this->source_query( 'catalog' ),
					$this->source_query( 'publisher' ),
				);
			}
		}
		$page  = new \WP_Query( $args );
		$items = array();
		foreach ( $page->posts ?? array() as $post ) {
			if ( $post instanceof \WP_Post ) {
				$items[] = $this->record( $post );
			}
		}
		return array(
			'items'   => $items,
			'limit'   => $limit,
			'offset'  => $offset,
			'total'   => (int) $page->found_posts,
			'hasMore' => $offset + count( $items ) < $page->found_posts,
		);
	}
	/** Match both source and public identity before limiting results.
	 *
	 * @param string $route_id Public ID.
	 * @param string $source Map source.
	 * @param int    $local_id Optional exact reference.
	 * @return array<string,mixed>|null
	 */
	public function find( string $route_id, string $source = 'catalog', int $local_id = 0 ): ?array {
		if ( $local_id > 0 ) {
			$post = get_post( $local_id );
			if ( ! $post || 'trailup_map' !== $post->post_type || 'private' !== $post->post_status ) {
				return null;
			}
			$record = $this->record( $post );
			return ( $record['source'] ?? '' ) === $source && ( $record[ 'catalog' === $source ? 'routeId' : 'mapId' ] ?? '' ) === $route_id ? $record : null;
		}
		$args  = array(
			'post_type'      => 'trailup_map',
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded local reference lookup.
			'meta_query'     => array(
				$this->field( '_trailup_route_id', $route_id ),
				$this->source_query( $source ),
			),
		);
		$posts = get_posts( $args );
		return isset( $posts[0] ) ? $this->record( $posts[0] ) : $this->legacy_find( 'source', $source, $route_id );
	}
	/** Find a stored canonical link without a remote lookup.
	 *
	 * @param string $url Canonical URL.
	 * @return array<string,mixed>|null
	 */
	public function find_url( string $url ): ?array {
		$args  = array(
			'post_type'      => 'trailup_map',
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Exact canonical URL scalar, no frontend migration writes.
			'meta_query'     => array( $this->field( '_trailup_canonical_url', $url ) ),
		);
		$posts = get_posts( $args );
		return isset( $posts[0] ) ? $this->record( $posts[0] ) : $this->legacy_find( 'canonicalUrl', $url );
	}
	/** Read legacy manifests in bounded pages only while an upgrade is pending.
	 *
	 * @param string $field Manifest field.
	 * @param string $value Expected scalar.
	 * @param string $id Optional public ID.
	 * @param int    $author Optional owner filter.
	 * @return array<string,mixed>|null
	 */
	private function legacy_find( string $field, string $value, string $id = '', int $author = 0 ): ?array {
		if ( Installer::DATA_VERSION === get_option( 'trailup_maps_data_version' ) ) {
			return null;
		}
		$offset = 0;
		do {
			$args = array(
				'post_type'      => 'trailup_map',
				'post_status'    => 'private',
				'posts_per_page' => 100,
				'offset'         => $offset,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Temporary legacy subset during bounded migration.
				'meta_query'     => array( $this->field( 'source' === $field ? '_trailup_source' : '_trailup_canonical_url', '', 'NOT EXISTS' ) ),
			);
			if ( $author > 0 ) {
				$args['author'] = $author; }
			$posts = get_posts( $args );
			foreach ( $posts as $post ) {
				$record = $this->record( $post );
				if ( ( $record[ $field ] ?? '' ) === $value && ( '' === $id || ( $record[ 'catalog' === $value ? 'routeId' : 'mapId' ] ?? '' ) === $id ) ) {
					return $record;
				}
			}
			$count   = count( $posts );
			$offset += $count;
		} while ( 100 === $count );
		return null;
	}
	/** Preserve complete source-filtered pages while legacy rows are being migrated.
	 *
	 * @param int    $limit Page size.
	 * @param int    $offset Matching row offset.
	 * @param string $query Title search.
	 * @param string $source Source filter.
	 * @return array{items:list<array<string,mixed>>,limit:int,offset:int,total:int,hasMore:bool}
	 */
	private function legacy_page( int $limit, int $offset, string $query, string $source ): array {
		$scan  = 0;
		$total = 0;
		$items = array();
		do {
			$posts = get_posts(
				array(
					'post_type'      => 'trailup_map',
					'post_status'    => 'private',
					'posts_per_page' => 100,
					'offset'         => $scan,
					's'              => $query,
					'search_columns' => array( 'post_title' ),
					'orderby'        => array(
						'modified' => 'DESC',
						'ID'       => 'DESC',
					),
				)
			);
			foreach ( $posts as $post ) {
				$record = $this->record( $post );
				if ( ! in_array( $record['source'] ?? '', 'routes' === $source ? array( 'catalog', 'publisher' ) : array( $source ), true ) ) {
					continue;
				}
				if ( $total >= $offset && count( $items ) < $limit ) {
					$items[] = $record;
				}
				++$total;
			}
			$count = count( $posts );
			$scan += $count;
		} while ( 100 === $count );
		return array(
			'items'   => $items,
			'limit'   => $limit,
			'offset'  => $offset,
			'total'   => $total,
			'hasMore' => $offset + count( $items ) < $total,
		);
	}

	/** Query a scalar metadata field through the WordPress query API.
	 *
	 * @param string $key Metadata key.
	 * @param string $value Expected scalar.
	 * @param string $compare Comparison operator.
	 * @return array<string,string>
	 */
	private function field( string $key, string $value, string $compare = '=' ): array {
		return array(
			'key'     => $key,
			'value'   => $value,
			'compare' => $compare,
		);
	}
	/** Match the scalar source index.
	 *
	 * @param string $source Map source.
	 * @return array<mixed>
	 */
	private function source_query( string $source ): array {
		return $this->field( '_trailup_source', $source );
	}
	/** Save only a reference owned by this author; never overwrite another author's entry.
	 *
	 * @param PublicMap $map Metadata.
	 * @param int       $preview_id Local image.
	 * @param int       $author_id Local author.
	 * @return array<string, mixed>
	 * @throws CatalogServiceError Persistence failure.
	 */
	public function save( PublicMap $map, int $preview_id, int $author_id ): array {
		$args     = array(
			'post_type'      => 'trailup_map',
			'post_status'    => 'private',
			'author'         => $author_id,
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Stable oldest author reference; duplicates retain separate titles.
			'meta_query'     => array(
				$this->field( '_trailup_route_id', $map->id() ),
				$this->source_query( $map->text( 'source' ) ),
			),
		);
		$existing = get_posts( $args );
		if ( ! $existing ) {
			$legacy      = $this->legacy_find( 'source', $map->text( 'source' ), $map->id(), $author_id );
			$legacy_post = $legacy ? get_post( (int) $legacy['localMapId'] ) : null;
			if ( $legacy_post ) {
				$existing = array( $legacy_post ); }
		}
		$id = wp_insert_post(
			array(
				'ID'          => isset( $existing[0] ) ? $existing[0]->ID : 0,
				'post_type'   => 'trailup_map',
				'post_status' => 'private',
				'post_title'  => isset( $existing[0] ) ? wp_slash( $existing[0]->post_title ) : sanitize_text_field( $map->text( 'title' ) ),
				'post_author' => $author_id,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new CatalogServiceError( 'Unable to save the local map.' );
		}
		update_post_meta( $id, '_trailup_route_id', $map->id() );
		update_post_meta( $id, '_trailup_source', $map->text( 'source' ) );
		update_post_meta( $id, '_trailup_canonical_url', $map->text( 'canonicalUrl' ) );
		update_post_meta( $id, '_trailup_manifest', $map->data );
		update_post_meta( $id, '_trailup_preview_id', $preview_id );
		$post = get_post( $id );
		if ( ! $post ) {
			throw new CatalogServiceError( 'Unable to load the local map.' );
		}
		return $this->record( $post );
	}
	/** Assemble a local presentation record.
	 *
	 * @param \WP_Post $post Local map.
	 * @return array<string, mixed>
	 */
	public function record( \WP_Post $post ): array {
		$manifest       = get_post_meta( $post->ID, '_trailup_manifest', true );
		$preview_id     = (int) get_post_meta( $post->ID, '_trailup_preview_id', true );
		$preview_url    = wp_get_attachment_url( $preview_id );
		$preview_srcset = wp_get_attachment_image_srcset( $preview_id, 'full' );
		return array_merge(
			is_array( $manifest ) ? $manifest : array(),
			array(
				'localMapId'    => $post->ID,
				'title'         => $post->post_title,
				'canManage'     => get_current_user_id() === (int) $post->post_author || current_user_can( 'trailup_edit_others_maps' ),
				'authorId'      => (int) $post->post_author,
				'previewId'     => $preview_id,
				'previewUrl'    => $preview_url ? $preview_url : '',
				'previewSrcSet' => $preview_srcset ? $preview_srcset : '',
			)
		);
	}
}
