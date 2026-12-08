import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import type { ReactNode } from 'react';
import { __ } from '@wordpress/i18n';
import { RoutePhoto } from './route-photo';
import { RouteMetrics } from './route-metrics';
import { MapDetails, type MapDetailsData } from './map-details';

export function MapCard({
  map,
  label,
  children,
  footer,
  onUse,
  useLabel,
  busy,
}: {
  map: MapDetailsData;
  label: string;
  children?: ReactNode;
  footer?: ReactNode;
  onUse: () => void;
  useLabel: string;
  busy?: boolean;
}) {
  const [details, setDetails] = useState(false);
  return (
    <li className="trailup-map-card">
      <RoutePhoto key={map.coverPhoto?.url ?? 'empty'} photo={map.coverPhoto} />
      <div className="trailup-map-card__body">
        <div className="trailup-map-card__header">
          <span className="trailup-map-card__type">{label}</span>
          {children}
        </div>
        <h3>{map.title}</h3>
        <RouteMetrics
          distanceM={map.distanceM}
          durationMin={map.durationMin}
          ascentM={map.ascentM}
        />
        <div className="trailup-map-card__actions">
          <Button variant="primary" disabled={busy} onClick={onUse}>
            {useLabel}
          </Button>
          <Button variant="secondary" onClick={() => setDetails(true)}>
            {__('Details', 'trailup-maps')}
          </Button>
        </div>
      </div>
      {footer && <div className="trailup-map-card__footer">{footer}</div>}
      {details && (
        <MapDetails
          map={map}
          onClose={() => setDetails(false)}
          onUse={onUse}
          useLabel={useLabel}
          busy={busy}
        />
      )}
    </li>
  );
}
