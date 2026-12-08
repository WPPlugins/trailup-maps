import { useBlockProps } from '@wordpress/block-editor';
import type { BlockSaveProps } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import type { RouteMapAttributes } from './attributes';

/** Stored HTML remains readable after deactivation; it cannot load remote resources. */
/** Frozen development fallback, retained for Gutenberg validation and migration. */
export default function LegacySave({ attributes: raw }: BlockSaveProps<Record<string, unknown>>) {
  // The frozen block metadata validates these attributes before serialization.
  const attributes = raw as unknown as RouteMapAttributes;
  const canonical =
    /^https:\/\/trailup\.pl\/(?:trasy\/[a-z0-9-]+|(?:mapy|kolekcje)\/[a-f0-9-]{36})\/?$/.test(
      attributes.canonicalUrl,
    )
      ? attributes.canonicalUrl
      : null;
  return (
    <figure {...useBlockProps.save()}>
      <p hidden={attributes.showTitle === false}>
        {attributes.title || __('TrailUp route map', 'trailup-maps')}
      </p>
      {attributes.previewUrl && (
        <img
          src={attributes.previewUrl}
          srcSet={attributes.previewSrcSet || undefined}
          sizes="(max-width: 700px) 100vw, 700px"
          alt={attributes.title}
          width={1000}
          height={600}
          loading="lazy"
          decoding="async"
          style={{ maxWidth: '100%', height: 'auto' }}
        />
      )}
      {attributes.showMetrics && attributes.metrics.distanceM !== undefined && (
        <p>
          {(attributes.metrics.distanceM / 1000).toFixed(1)} km · {attributes.metrics.durationMin}{' '}
          min · ↑ {attributes.metrics.ascentM ?? '-'} m
        </p>
      )}
      {attributes.source === 'collection' && attributes.collectionItems?.length > 0 && (
        <ol>
          {attributes.collectionItems.map((item) => (
            <li key={item.itemId}>{item.title}</li>
          ))}
        </ol>
      )}
      {attributes.showCaption && canonical && (
        <figcaption>
          <a href={canonical} rel="nofollow noopener">
            {__('View this route in TrailUp', 'trailup-maps')}
          </a>
        </figcaption>
      )}
    </figure>
  );
}
