import { __ } from '@wordpress/i18n';
export type RouteMetricsData = {
  distanceM?: number;
  durationMin?: number;
  ascentM?: number | null;
  descentM?: number | null;
};
export function RouteMetrics({ distanceM, durationMin, ascentM, descentM }: RouteMetricsData) {
  const locale = document.documentElement.lang || 'en';
  return (
    <p className="trailup-route-metrics">
      {distanceM !== undefined && (
        <span>{(distanceM / 1000).toLocaleString(locale, { maximumFractionDigits: 1 })} km</span>
      )}
      {durationMin !== undefined && (
        <span>
          {Math.floor(durationMin / 60) > 0 ? `${Math.floor(durationMin / 60)} h ` : ''}
          {durationMin % 60 || !durationMin ? `${durationMin % 60} min` : ''}
        </span>
      )}
      {ascentM != null && (
        <span>
          <span className="screen-reader-text">{__('Ascent', 'trailup-maps')}: </span>↑{' '}
          {ascentM.toLocaleString(locale)} m
        </span>
      )}
      {descentM != null && (
        <span>
          <span className="screen-reader-text">{__('Descent', 'trailup-maps')}: </span>↓{' '}
          {descentM.toLocaleString(locale)} m
        </span>
      )}
    </p>
  );
}
