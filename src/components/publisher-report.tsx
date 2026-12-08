import { Button, Notice, Spinner } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';
import { ConnectionPanel } from './connection-panel';
import { errorMessage } from '../api/client';
import type { ConnectionState } from '../api/publisher';
import type { PublisherReportDto, PublisherSubmissionsDto } from '../api/generated';

export function PublisherReport({ view }: { view: 'submissions' | 'diagnostics' }) {
  const [connection, setConnection] = useState<ConnectionState>({ connected: false }),
    [report, setReport] = useState<PublisherReportDto | null>(null),
    [submissions, setSubmissions] = useState<PublisherSubmissionsDto | null>(null),
    [error, setError] = useState(''),
    [loading, setLoading] = useState(false),
    [request, setRequest] = useState(0);
  useEffect(() => {
    if (!connection.connected) {
      setReport(null);
      setSubmissions(null);
      return;
    }
    const controller = new AbortController();
    setLoading(true);
    setError('');
    const load =
      view === 'submissions'
        ? apiFetch<PublisherSubmissionsDto>({
            path: '/trailup/v1/publisher/submissions',
            signal: controller.signal,
          }).then(setSubmissions)
        : apiFetch<PublisherReportDto>({
            path: '/trailup/v1/publisher/reports',
            signal: controller.signal,
          }).then(setReport);
    void load
      .catch((err: unknown) => {
        if (!controller.signal.aborted) setError(errorMessage(err));
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false);
      });
    return () => controller.abort();
  }, [connection.connected, request, view]);
  return (
    <section className="trailup-workspace">
      {view === 'submissions' && (
        <div className="trailup-picker__intro">
          <p>
            {__(
              'Track the own routes you have suggested for the TrailUp catalog. Submitting a route is optional and is not needed to use its map in a post.',
              'trailup-maps',
            )}
          </p>
        </div>
      )}
      <ConnectionPanel compact onStatus={setConnection} />
      {error && (
        <Notice status="error" onRemove={() => setError('')}>
          {error}
        </Notice>
      )}
      {connection.connected && (
        <>
          <div className="trailup-workflow-actions">
            <Button
              variant="secondary"
              disabled={loading}
              onClick={() => setRequest((value) => value + 1)}
            >
              {__('Refresh', 'trailup-maps')}
            </Button>
          </div>
          {loading && (
            <p role="status">
              <Spinner />
              {__('Loading...', 'trailup-maps')}
            </p>
          )}
          {view === 'submissions' ? (
            <>
              {!loading && !error && submissions && !submissions.items.length && (
                <div className="trailup-workflow-empty">
                  <h3>{__('No routes submitted yet', 'trailup-maps')}</h3>
                  <p>
                    {__(
                      'To suggest a route, open Add your own route, find it in My routes and choose Suggest this route for the catalog from its actions menu. Your blog map stays available during review.',
                      'trailup-maps',
                    )}
                  </p>
                </div>
              )}
              {!!submissions?.items.length && (
                <table className="widefat striped trailup-submissions">
                  <thead>
                    <tr>
                      <th>{__('Route', 'trailup-maps')}</th>
                      <th>{__('Status', 'trailup-maps')}</th>
                      <th>{__('Editorial feedback', 'trailup-maps')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {submissions.items.map((item) => (
                      <tr key={item.id}>
                        <td>{item.title}</td>
                        <td>
                          {item.status === 'submitted'
                            ? __('Awaiting editorial review', 'trailup-maps')
                            : item.status === 'prepared'
                              ? __('Catalog draft prepared', 'trailup-maps')
                              : __('Not accepted', 'trailup-maps')}
                        </td>
                        <td>{item.decisionNote || __('No feedback yet', 'trailup-maps')}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              )}
            </>
          ) : (
            <>
              {!loading && report && !report.enabled && (
                <Notice status="info" isDismissible={false}>
                  {__(
                    'Technical measurement is disabled. No counters are collected by this feature; maps and shortcodes work normally.',
                    'trailup-maps',
                  )}
                </Notice>
              )}
              {report?.enabled && (
                <>
                  <p>
                    {__(
                      'These counters describe technical API requests and recorded link transitions, not readers or complete map views. Cache, robots and blockers affect counts. Data is retained for 90 days and covers connected own maps and collections.',
                      'trailup-maps',
                    )}
                  </p>
                  <table className="widefat striped">
                    <thead>
                      <tr>
                        <th>{__('Map', 'trailup-maps')}</th>
                        <th>{__('API requests', 'trailup-maps')}</th>
                        <th>{__('Link transitions', 'trailup-maps')}</th>
                      </tr>
                    </thead>
                    <tbody>
                      {report.items.map((item) => (
                        <tr key={item.source + item.mapId}>
                          <td>{item.title}</td>
                          <td>{item.apiRequests}</td>
                          <td>{item.clicks}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </>
              )}
            </>
          )}
        </>
      )}
    </section>
  );
}
export function TechnicalDiagnostics() {
  const [open, setOpen] = useState(false);
  return (
    <details
      className="trailup-workflow-advanced"
      onToggle={(event) => setOpen(event.currentTarget.open)}
    >
      <summary>{__('Technical report', 'trailup-maps')}</summary>
      {open && <PublisherReport view="diagnostics" />}
    </details>
  );
}
