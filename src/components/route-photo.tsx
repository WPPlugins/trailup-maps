import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { CatalogCoverPhotoDto } from '../api/generated';
import { publicUrl } from '../api/client';
export function RoutePhoto({ photo }: { photo?: CatalogCoverPhotoDto | null }) {
  const [failed, setFailed] = useState(false);
  const url = publicUrl(photo?.url);
  return (
    <div className="trailup-route-photo">
      {url && !failed ? (
        <>
          <img
            src={url}
            alt={photo?.alt ?? ''}
            width={640}
            height={384}
            loading="lazy"
            decoding="async"
            onError={() => setFailed(true)}
          />
          {photo?.attributionName && (
            <span className="trailup-route-photo__credit">
              {__('Photo', 'trailup-maps')}: {photo.attributionName}
            </span>
          )}
        </>
      ) : (
        <span className="trailup-route-photo__empty">
          <span className="dashicons dashicons-format-image" aria-hidden="true" />
          {failed ? __('Photo unavailable', 'trailup-maps') : __('No route photo', 'trailup-maps')}
        </span>
      )}
    </div>
  );
}

export function photoLicenseLabel(type: string): string {
  switch (type) {
    case 'cc0':
      return 'CC0';
    case 'cc-by':
      return 'CC BY';
    case 'own':
      return __('Own photo', 'trailup-maps');
    case 'ugc':
      return __('Author photo', 'trailup-maps');
    case 'commercial':
      return __('Licensed photo', 'trailup-maps');
    default:
      return '';
  }
}
