<?php
/**
 * Escaped local rendering shared by blocks and shortcodes.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Blocks;

use TrailUp\Maps\Application\UseCases\PrepareEmbed;
use TrailUp\Maps\Domain\Models\DisplaySettings;
use TrailUp\Maps\Domain\Models\MapReference;
use TrailUp\Maps\Domain\Ports\MapLibrary;

/** No remote HTTP requests are made when rendering an article. */
final class MapRenderer {
	/**
	 * Stable occurrence order for manually written shortcodes.
	 *
	 * @var int
	 */
	private int $occurrence = 0;

	/**
	 * Inject the use-case.
	 *
	 * @param PrepareEmbed    $prepare Embed preparation.
	 * @param MapLibrary|null $library Local public metadata.
	 */
	public function __construct( private readonly PrepareEmbed $prepare, private readonly ?MapLibrary $library = null ) {}

	/**
	 * Render a dynamic block, preserving saved content on invalid input.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content Saved fallback HTML.
	 */
	public function render_block( array $attributes, string $content = '' ): string {
		try {
			return $this->render( $attributes );
		} catch ( \DomainException | \InvalidArgumentException ) {
			return wp_kses_post( $content );
		}
	}

	/**
	 * Render only trusted variants and locally stored attachment data.
	 *
	 * @param array<string, mixed> $attributes Validated at this boundary.
	 * @throws \DomainException|\InvalidArgumentException If identity or display settings are invalid.
	 */
	public function render( array $attributes ): string {
		$map      = new MapReference( $this->text( $attributes, 'source', 'catalog' ), $this->text( $attributes, 'sourceId' ) );
		$local_id = isset( $attributes['localMapId'] ) && is_numeric( $attributes['localMapId'] ) ? absint( $attributes['localMapId'] ) : 0;
		$local    = $this->library?->find( $map->id, $map->source, $local_id );
		if ( $local_id > 0 && ! $local ) {
			throw new \InvalidArgumentException( 'Invalid public map reference.' );
		}
		if ( $local ) {
			foreach ( array( 'title', 'previewId', 'canonicalUrl', 'distanceM', 'durationMin', 'ascentM', 'descentM', 'items' ) as $key ) {
				if ( 'title' === $key && '' !== $this->text( $attributes, 'title' ) ) {
					continue; }
				if ( array_key_exists( $key, $local ) ) {
					$attributes[ $key ] = $local[ $key ]; }
			}
		}
		$settings = new DisplaySettings(
			$this->text( $attributes, 'language', 'pl' ),
			$this->text( $attributes, 'theme', 'light' ),
			isset( $attributes['height'] ) && is_numeric( $attributes['height'] ) ? (int) $attributes['height'] : 0,
			true === ( $attributes['showMetrics'] ?? true ),
			true === ( $attributes['showProfile'] ?? true ),
			true === ( $attributes['showCaption'] ?? false ),
			false !== ( $attributes['showTitle'] ?? true ),
			$this->text( $attributes, 'alignment', 'center' ),
		);
		$title    = sanitize_text_field( '' !== $this->text( $attributes, 'title' ) ? $this->text( $attributes, 'title' ) : __( 'TrailUp route map', 'trailup-maps' ) );
		$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$embed_id = $this->text( $attributes, 'embedId' );
		if ( ! MapReference::is_uuid( $embed_id ) ) {
			++$this->occurrence;
			$hash     = hash( 'sha256', $host . ':' . get_the_ID() . ':' . $map->id . ':' . $this->occurrence );
			$embed_id = substr( $hash, 0, 8 ) . '-' . substr( $hash, 8, 4 ) . '-5' . substr( $hash, 13, 3 ) . '-a' . substr( $hash, 17, 3 ) . '-' . substr( $hash, 20, 12 );
		}
		$url     = $this->prepare->execute( $map, $settings, $host, $embed_id );
		$enabled = true === (bool) get_option( 'trailup_maps_external_service', false );
		$preview = '';
		$image   = isset( $attributes['previewId'] ) && is_numeric( $attributes['previewId'] ) ? absint( $attributes['previewId'] ) : 0;
		if ( $image > 0 && wp_attachment_is_image( $image ) ) {
			// Only a WordPress attachment may supply the preview, not a remote URL in post content.
			$preview = wp_get_attachment_image(
				$image,
				'large',
				false,
				array(
					'class'    => 'trailup-map__preview',
					'alt'      => '',
					'decoding' => 'async',
					'loading'  => 'lazy',
					'style'    => 'display:block;width:100%;height:var(--trailup-height);object-fit:contain',
				)
			);
		}
		$this->assets( $enabled );
		$details_height = ( 'collection' === $map->source ? 64 : 0 ) + ( $settings->title ? 60 : 44 ) + ( $settings->metrics ? 64 : 0 );
		$mobile_extra   = ( $settings->metrics ? 32 : 0 ) + ( 'collection' === $map->source ? 64 : 0 ) + ( $settings->profile ? 96 : 0 );
		$map_height     = $settings->height > 0 ? $settings->height . 'px' : 'clamp(300px,40cqw,380px)';
		$margin         = match ( $settings->alignment ) {
			'left' => '1.5rem auto 1.5rem 0',
			'right' => '1.5rem 0 1.5rem auto',
			default => '1.5rem auto',
		};
		$style = '--trailup-height:' . $map_height . ';--trailup-details:' . $details_height . 'px;--trailup-mobile-details:' . $mobile_extra . 'px;margin:' . $margin . ';width:100%;max-width:1100px;container:trailup-map / inline-size';
		$data  = $enabled ? ' data-trailup-src="' . esc_url( $url ) . '" data-trailup-origin="' . esc_attr( (string) wp_parse_url( $url, PHP_URL_SCHEME ) . '://' . (string) wp_parse_url( $url, PHP_URL_HOST ) . ( wp_parse_url( $url, PHP_URL_PORT ) ? ':' . wp_parse_url( $url, PHP_URL_PORT ) : '' ) ) . '"' : '';
		$html  = '<figure class="wp-block-trailup-route-map trailup-map" data-state="pending" data-trailup-eid="' . esc_attr( $embed_id ) . '" data-trailup-title="' . esc_attr( $title ) . '" data-trailup-unavailable="' . esc_attr__( 'Route unavailable', 'trailup-maps' ) . '" data-trailup-error="' . esc_attr__( 'The map could not be loaded.', 'trailup-maps' ) . '" data-trailup-retry="' . esc_attr__( 'Try again', 'trailup-maps' ) . '" data-trailup-loading="' . esc_attr__( 'Loading map', 'trailup-maps' ) . '" style="' . esc_attr( $style ) . '"' . $data . '>';
		$html .= '<div class="trailup-map__canvas" style="position:relative;height:calc(var(--trailup-height) + var(--trailup-details) + var(--trailup-mobile-extra,0px));box-sizing:border-box;overflow:hidden;border:1px solid #e5e9e6;border-radius:8px"><div class="trailup-map__fallback" style="position:absolute;inset:0;width:100%;height:100%;overflow:hidden;display:block;align-content:normal"><p class="trailup-map__fallback-label"' . ( $settings->title ? '' : ' hidden' ) . '>' . esc_html( $title ) . '</p>';
		if ( $settings->metrics && isset( $attributes['distanceM'], $attributes['durationMin'] ) && is_numeric( $attributes['distanceM'] ) && is_numeric( $attributes['durationMin'] ) ) {
			$minutes = max( 0, (int) round( (float) $attributes['durationMin'] ) );
			$hours   = intdiv( $minutes, 60 );
			$time    = $hours > 0 ? $hours . ' h' . ( $minutes % 60 > 0 ? ' ' . ( $minutes % 60 ) . ' min' : '' ) : $minutes . ' min';
			$metrics = array(
				__( 'Distance', 'trailup-maps' )       => number_format_i18n( (float) $attributes['distanceM'] / 1000, 1 ) . ' km',
				__( 'Estimated time', 'trailup-maps' ) => $time,
			);
			foreach ( array(
				'ascentM'  => __( 'Ascent', 'trailup-maps' ),
				'descentM' => __( 'Descent', 'trailup-maps' ),
			) as $key => $label ) {
				if ( isset( $attributes[ $key ] ) && is_numeric( $attributes[ $key ] ) ) {
					$metrics[ $label ] = ( 'ascentM' === $key ? '↑ ' : '↓ ' ) . number_format_i18n( (float) $attributes[ $key ] ) . ' m';
				}
			}
			$html .= '<ul class="trailup-map__metrics">';
			foreach ( $metrics as $label => $value ) {
				$html .= '<li><strong>' . esc_html( $value ) . '</strong><span>' . esc_html( $label ) . '</span></li>';
			}
			$html .= '</ul>';
		}
		$html .= $preview;
		if ( 'collection' === $map->source && isset( $attributes['items'] ) && is_array( $attributes['items'] ) ) {
			$html .= '<ol class="trailup-collection-list">';
			foreach ( $attributes['items'] as $item ) {
				if ( is_array( $item ) && isset( $item['title'] ) && is_string( $item['title'] ) ) {
					$html .= '<li>' . esc_html( $item['title'] ) . '</li>';
				}
			}
			$html .= '</ol>';
		}
		$html .= '</div>';
		if ( $enabled ) {
			$html .= '<noscript><iframe src="' . esc_url( $url ) . '" title="' . esc_attr( $title ) . '" loading="lazy" referrerpolicy="no-referrer" allow="fullscreen" sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox" style="visibility:visible"></iframe></noscript>';
		}
		$html .= '</div>';
		if ( $settings->caption ) {
			$planner_query = array( 'from' => 'blog' );
			if ( 'catalog' === $map->source ) {
				$planner_query['routeId'] = $map->id;
			} else {
				$planner_query['mapSource'] = $map->source;
				$planner_query['mapId']     = $map->id;
			}
			$planner = explode( '/embed/', $url, 2 )[0] . '/planer?' . http_build_query( $planner_query, '', '&', PHP_QUERY_RFC3986 );
			$label   = ( 'collection' === $map->source ? __( 'Map:', 'trailup-maps' ) : __( 'Route:', 'trailup-maps' ) ) . ' ' . $title . ' | trailup.pl';
			$html   .= '<figcaption class="trailup-map__caption"><a href="' . esc_url( $planner ) . '" target="_blank" rel="nofollow noopener">' . esc_html( $label ) . '</a></figcaption>';
		}
		return $html . '</figure>';
	}

	/** Enqueue known article maps before the head prints styles, without remote requests. */
	public function enqueue_article_assets(): void {
		$post = get_queried_object();
		if ( ! is_singular() || ! $post instanceof \WP_Post ) {
			return; }
		$elementor = get_post_meta( $post->ID, '_elementor_data', true );
		if ( has_block( 'trailup/route-map', $post ) || has_block( 'trailup/route-collection', $post ) || has_shortcode( $post->post_content, 'trailup_map' ) || ( is_string( $elementor ) && str_contains( $elementor, '[trailup_map' ) ) ) {
			$this->assets( (bool) get_option( 'trailup_maps_external_service', false ) );
		}
	}

	/**
	 * Accept only scalar strings, never arrays or object coercion.
	 *
	 * @param array<string, mixed> $attributes Attributes.
	 * @param string               $key Key.
	 * @param string               $fallback Fallback value.
	 */
	private function text( array $attributes, string $key, string $fallback = '' ): string {
		return isset( $attributes[ $key ] ) && is_string( $attributes[ $key ] ) ? $attributes[ $key ] : $fallback;
	}

	/**
	 * Enqueue once, only when a valid map is rendered.
	 *
	 * @param bool $enabled Whether the external service is enabled.
	 */
	private function assets( bool $enabled ): void {
		$asset = \TrailUp\Maps\Presentation\Assets::load( 'frontend' );
		if ( null === $asset ) {
			return; }
		wp_enqueue_style( 'trailup-maps-view', plugins_url( 'build/style-frontend.css', TRAILUP_MAPS_FILE ), array(), $asset['version'] );
		if ( $enabled ) {
			wp_enqueue_script(
				'trailup-maps-view',
				plugins_url( 'build/frontend.js', TRAILUP_MAPS_FILE ),
				$asset['dependencies'],
				$asset['version'],
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}
}
