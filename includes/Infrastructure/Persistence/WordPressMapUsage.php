<?php
/**
 * Site-local index of references in post content, never sent to TrailUp.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Persistence;

use TrailUp\Maps\Domain\Models\MapReference;
use TrailUp\Maps\Domain\Models\PublicMapUrl;
use TrailUp\Maps\Domain\Ports\MapLibrary;

/** Rebuild the small index whenever content changes. */
final class WordPressMapUsage {
	/** Inject the local resolver; usage indexing never discovers remote maps.
	 *
	 * @param MapLibrary $library Locally saved public references.
	 */
	public function __construct( private readonly MapLibrary $library = new WordPressMapLibrary() ) {}

	/** Attach content indexing hooks. */
	public function register(): void {
		add_action( 'save_post', array( $this, 'index' ), 10, 2 );
		add_action( 'updated_post_meta', array( $this, 'metadata' ), 10, 4 );
		add_action( 'added_post_meta', array( $this, 'metadata' ), 10, 4 );
		add_action( 'deleted_post_meta', array( $this, 'metadata' ), 10, 4 );
	}
	/** Index shortcode content held by Elementor.
	 *
	 * @param int|array<int> $meta_id Metadata row(s).
	 * @param int            $post_id Parent post.
	 * @param string         $key Metadata key.
	 * @param mixed          $value Metadata value.
	 */
	public function metadata( int|array $meta_id, int $post_id, string $key, mixed $value ): void {
		unset( $meta_id, $value );
		if ( '_elementor_data' === $key ) {
			$post = get_post( $post_id );
			if ( $post ) {
				$this->index( $post_id, $post );
			}
		}
	}
	/** Replace stale references; no network calls.
	 *
	 * @param int      $post_id Post identifier.
	 * @param \WP_Post $post Saved content.
	 */
	public function index( int $post_id, \WP_Post $post ): void {
		if ( in_array( $post->post_type, array( 'revision', 'attachment', 'trailup_map' ), true ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$references = array();
		$urls       = array();
		$this->blocks( parse_blocks( $post->post_content ), $references, $urls );
		$elementor = get_post_meta( $post_id, '_elementor_data', true );
		$content   = $post->post_content . ( is_string( $elementor ) ? $this->elementor_text( json_decode( $elementor, true ) ) : '' );
		if ( preg_match_all( '/' . get_shortcode_regex( array( 'trailup_map', 'embed' ) ) . '/s', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				if ( '[' === $match[1] && ']' === $match[6] ) {
					continue;
				}
				if ( 'embed' === $match[2] ) {
					$urls[] = trim( $match[5] );
				} else {
					$attrs = shortcode_parse_atts( $match[3] );
					$this->add( $attrs['source'] ?? 'catalog', $attrs['id'] ?? '', $references );
				}
			}
		}
		// Match WordPress autoembed placement without executing discovery or rendering filters.
		$content = wp_replace_in_html_tags( $post->post_content, array( "\n" => '<!-- wp-line-break -->' ) );
		foreach ( array( '|^\s*(https?://[^\s<>"]+)\s*$|im', '|<p(?: [^>]*)?>\s*(https?://[^\s<>"]+)\s*</p>|i' ) as $pattern ) {
			if ( preg_match_all( $pattern, $content, $matches ) ) {
				$urls = array_merge( $urls, $matches[1] );
			}
		}
		$canonical_urls = array();
		foreach ( $urls as $url ) {
			$canonical = PublicMapUrl::canonical( $url );
			if ( null !== $canonical ) {
				$canonical_urls[] = $canonical;
			}
		}
		foreach ( array_unique( $canonical_urls ) as $canonical ) {
			$local = $this->library->find_url( $canonical ) ?? $this->library->find_url( $canonical . '/' );
			if ( $local ) {
				$source = $local['source'] ?? '';
				$this->add( $source, $local[ 'catalog' === $source ? 'routeId' : 'mapId' ] ?? '', $references );
			}
		}
		delete_post_meta( $post_id, '_trailup_map_reference' );
		foreach ( array_unique( $references ) as $reference ) {
			add_post_meta( $post_id, '_trailup_map_reference', $reference );
		}
		delete_post_meta( $post_id, '_trailup_map_usage' );
	}
	/** Extract decoded Elementor string values so escaped JSON quotes do not corrupt shortcode attributes.
	 *
	 * @param mixed $value Decoded Elementor data.
	 */
	private function elementor_text( mixed $value ): string {
		if ( is_string( $value ) ) {
			return '\n' . $value;
		}
		if ( ! is_array( $value ) ) {
			return '';
		}
		$text = '';
		foreach ( $value as $child ) {
			$text .= $this->elementor_text( $child );
		}
		return $text;
	}
	/** Collect nested Gutenberg blocks.
	 *
	 * @param array<mixed> $blocks Parsed blocks.
	 * @param array        $references Collected keys.
	 * @phpstan-param list<string> $references
	 * @param array        $urls Native embed URLs.
	 * @phpstan-param list<string> $urls
	 */
	private function blocks( array $blocks, array &$references, array &$urls ): void {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			if ( in_array( $block['blockName'] ?? '', array( 'trailup/route-map', 'trailup/route-collection' ), true ) ) {
				$this->add( $attrs['source'] ?? 'catalog', $attrs['sourceId'] ?? '', $references );
			}
			if ( 'core/embed' === ( $block['blockName'] ?? '' ) && isset( $attrs['url'] ) && is_string( $attrs['url'] ) ) {
				$urls[] = $attrs['url'];
			}
			if ( isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$this->blocks( $block['innerBlocks'], $references, $urls );
			}
		}
	}
	/** Validate an index key.
	 *
	 * @param mixed $source Source label.
	 * @param mixed $id Public identifier.
	 * @param array $references Collected keys.
	 * @phpstan-param list<string> $references
	 */
	private function add( mixed $source, mixed $id, array &$references ): void {
		if ( is_string( $source ) && is_string( $id ) && in_array( $source, array( 'catalog', 'publisher', 'collection' ), true ) && MapReference::is_uuid( $id ) ) {
			$references[] = $source . ':' . strtolower( $id );
		}
	}
	/** Find editable posts using one source. Each site keeps its own postmeta.
	 *
	 * @param string $source Source label.
	 * @param string $id Public identifier.
	 * @return list<array{id:int,title:string,editUrl:string}>
	 */
	public function find( string $source, string $id ): array {
		$reference = new MapReference( $source, $id );

		$result = array();
		$offset = 0;
		$key    = $reference->source . ':' . strtolower( $reference->id );
		do {
			$posts = get_posts(
				array(
					'post_type'      => array_values( get_post_types( array( 'show_ui' => true ) ) ),
					'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future' ),
					'posts_per_page' => 100,
					'offset'         => $offset,
					'orderby'        => 'ID',
					'order'          => 'ASC',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Exact references, authorized before result limit.
					'meta_query'     => array(
						'relation' => 'OR',
						array(
							'key'     => '_trailup_map_reference',
							'value'   => $key,
							'compare' => '=',
						),
						array(
							'key'     => '_trailup_map_usage',
							'compare' => 'EXISTS',
						),
					),
				)
			);
			foreach ( $posts as $post ) {
				$modern = get_post_meta( $post->ID, '_trailup_map_reference', false );
				$legacy = get_post_meta( $post->ID, '_trailup_map_usage', true );
				if ( ! in_array( $key, $modern, true ) && ( ! is_array( $legacy ) || ! in_array( $key, $legacy, true ) ) ) {
					continue;
				}
				if ( current_user_can( 'edit_post', $post->ID ) ) {
					$result[] = array(
						'id'      => $post->ID,
						'title'   => $post->post_title,
						'editUrl' => (string) get_edit_post_link( $post->ID, 'raw' ),
					);
					if ( count( $result ) >= 100 ) {
						return $result;
					}
				}
			}
			$count   = count( $posts );
			$offset += $count;
		} while ( 100 === $count );
		return $result;
	}
}
