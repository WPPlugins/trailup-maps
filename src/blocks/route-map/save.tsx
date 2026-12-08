import { useBlockProps } from '@wordpress/block-editor';
import type { BlockSaveProps } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import type { RouteMapAttributes } from './attributes';

/** Stored HTML remains readable after deactivation; it cannot load remote resources. */
export default function Save({ attributes }: BlockSaveProps<RouteMapAttributes>) {
  const validReference =
    /^[a-f\d]{8}-[a-f\d]{4}-[1-5][a-f\d]{3}-[89ab][a-f\d]{3}-[a-f\d]{12}$/i.test(
      attributes.sourceId,
    );
  const query = new URLSearchParams({ from: 'blog' });
  if (attributes.source === 'catalog') query.set('routeId', attributes.sourceId);
  else {
    query.set('mapSource', attributes.source);
    query.set('mapId', attributes.sourceId);
  }
  const planner = `https://trailup.pl/planer?${query.toString()}`;
  return (
    <figure
      {...useBlockProps.save({
        ...(attributes.alignment === 'left' || attributes.alignment === 'right'
          ? {
              style: {
                width: '100%',
                maxWidth: 1100,
                marginLeft: attributes.alignment === 'left' ? 0 : 'auto',
                marginRight: attributes.alignment === 'right' ? 0 : 'auto',
              },
            }
          : {}),
      })}
    >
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
      {attributes.showCaption && validReference && (
        <figcaption className="trailup-map__caption">
          <a href={planner} target="_blank" rel="nofollow noopener">
            {`${attributes.source === 'collection' ? __('Map:', 'trailup-maps') : __('Route:', 'trailup-maps')} ${attributes.title || __('TrailUp route map', 'trailup-maps')} | trailup.pl`}
          </a>
        </figcaption>
      )}
    </figure>
  );
}
