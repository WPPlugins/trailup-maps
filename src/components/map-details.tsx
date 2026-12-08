import { Modal } from './modal';
import { EmbedPreview } from './embed-preview';
import { Button, Notice, Spinner } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { errorMessage, publicUrl, readCatalogMap } from '../api/client';
import type { CatalogCoverPhotoDto } from '../api/generated';
import { photoLicenseLabel } from './route-photo';
import { RouteMetrics, type RouteMetricsData } from './route-metrics';

export type MapDetailsData = RouteMetricsData & {
  source: 'catalog' | 'publisher' | 'collection';
  id: string;
  title: string;
  canonicalUrl?: string;
  description?: string | null;
  difficulty?: 'easy' | 'moderate' | 'hard' | null;
  coverPhoto?: CatalogCoverPhotoDto | null;
  items?: { title: string; description?: string }[];
};
export function MapDetails({
  map,
  onClose,
  onUse,
  useLabel,
  busy,
}: {
  map: MapDetailsData;
  onClose: () => void;
  onUse: () => void;
  useLabel: string;
  busy?: boolean;
}) {
  const [details, setDetails] = useState(map);
  const [loading, setLoading] = useState(map.source === 'catalog');
  const [error, setError] = useState('');
  const [request, setRequest] = useState(0);
  useEffect(() => {
    if (map.source !== 'catalog') return;
    const controller = new AbortController();
    setLoading(true);
    setError('');
    void readCatalogMap(map.id, controller.signal)
      .then((current) => {
        if (!controller.signal.aborted) setDetails({ ...map, ...current });
      })
      .catch((err: unknown) => {
        if (!controller.signal.aborted) setError(errorMessage(err));
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false);
      });
    return () => controller.abort();
  }, [map.id, map.source, request]);
  const sourceUrl = publicUrl(details.canonicalUrl);
  const photo = details.coverPhoto;
  const photoCreditUrl = publicUrl(photo?.sourceUrl) || publicUrl(photo?.attributionUrl);
  return (
    <Modal
      className="trailup-map-details"
      title={__('Route details', 'trailup-maps')}
      onRequestClose={onClose}
    >
      <h3>{details.title}</h3>
      {loading && (
        <p role="status">
          <Spinner />
          {__('Loading route details...', 'trailup-maps')}
        </p>
      )}
      {error ? (
        <Notice status="error" isDismissible={false}>
          {error}
          <p>
            <Button variant="secondary" onClick={() => setRequest((value) => value + 1)}>
              {__('Try again', 'trailup-maps')}
            </Button>
          </p>
        </Notice>
      ) : (
        <>
          <RouteMetrics {...details} />
          {details.difficulty && (
            <p>
              {__('Difficulty', 'trailup-maps')}:{' '}
              {details.difficulty === 'easy'
                ? __('Easy', 'trailup-maps')
                : details.difficulty === 'moderate'
                  ? __('Moderate', 'trailup-maps')
                  : __('Hard', 'trailup-maps')}
            </p>
          )}
          {details.description && (
            <p className="trailup-map-details__description">{details.description}</p>
          )}
          {details.items && (
            <ol>
              {details.items.map((item, index) => (
                <li key={index}>
                  <strong>{item.title}</strong>
                  {item.description && <p>{item.description}</p>}
                </li>
              ))}
            </ol>
          )}
          {photo && (
            <p className="trailup-map-details__photo-credit">
              {photo.caption && <span>{photo.caption} · </span>}
              {photo.attributionName && (
                <span>
                  {__('Photo', 'trailup-maps')}: {photo.attributionName} ·{' '}
                </span>
              )}
              {photoLicenseLabel(photo.licenseType)}
              {photoCreditUrl && (
                <>
                  {' '}
                  ·{' '}
                  <a href={photoCreditUrl} target="_blank" rel="noopener noreferrer nofollow">
                    {__('Photo source', 'trailup-maps')}
                  </a>
                </>
              )}
            </p>
          )}
          {!loading && (
            <EmbedPreview
              source={map.source}
              id={map.id}
              title={details.title}
              showTitle={false}
              showMetrics={false}
              className="trailup-map-details__map"
            />
          )}
        </>
      )}
      <div className="trailup-map-details__actions">
        <Button
          variant="primary"
          disabled={busy || loading || Boolean(error)}
          onClick={() => {
            onClose();
            onUse();
          }}
        >
          {useLabel}
        </Button>
        {sourceUrl && (
          <a href={sourceUrl} target="_blank" rel="noopener noreferrer nofollow">
            {__('Open in TrailUp', 'trailup-maps')}
          </a>
        )}
      </div>
    </Modal>
  );
}
