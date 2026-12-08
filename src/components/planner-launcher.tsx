import { Button, Notice } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { startPlanner, plannerStatus } from '../api/composition';
import { errorMessage } from '../api/client';
import type { PlannerLaunchDto } from '../api/generated';
export function PlannerLauncher({ onImport }: { onImport: (id: string) => void }) {
  const [session, setSession] = useState<PlannerLaunchDto | null>(null),
    [busy, setBusy] = useState(false),
    [error, setError] = useState('');
  useEffect(() => {
    if (!session) return;
    let active = true;
    let timer: ReturnType<typeof setTimeout>;
    const poll = async (): Promise<void> => {
      try {
        const result = await plannerStatus(session.id);
        if (!active) return;
        if (result.importId) {
          setSession(null);
          onImport(result.importId);
        } else if (result.state === 'expired') {
          setSession(null);
          setError(__('The planner session expired. Open a new planner.', 'trailup-maps'));
        } else timer = setTimeout(() => void poll(), 2500);
      } catch (err: unknown) {
        if (active) {
          setError(errorMessage(err));
          timer = setTimeout(() => void poll(), 5000);
        }
      }
    };
    timer = setTimeout(() => void poll(), 2500);
    return () => {
      active = false;
      clearTimeout(timer);
    };
  }, [session, onImport]);
  return (
    <section className="trailup-planner">
      <h3>{__('Create a route in the planner', 'trailup-maps')}</h3>
      <p>
        {__(
          'The planner opens in a new tab. Plan your route, choose Add to blog, then return here to review it before sharing.',
          'trailup-maps',
        )}
      </p>
      {error && (
        <Notice status="error" onRemove={() => setError('')}>
          {error}
        </Notice>
      )}
      <Button
        variant="primary"
        disabled={busy || Boolean(session)}
        onClick={() => {
          const tab = window.open('about:blank', '_blank');
          if (tab) {
            tab.opener = null;
            tab.document.body.textContent = __('Preparing the TrailUp planner...', 'trailup-maps');
          }
          setBusy(true);
          setError('');
          void startPlanner()
            .then((session) => {
              setSession(session);
              if (tab) tab.location.replace(session.launchUrl);
            })
            .catch((err: unknown) => {
              tab?.close();
              setError(errorMessage(err));
            })
            .finally(() => setBusy(false));
        }}
      >
        {__('Open TrailUp planner', 'trailup-maps')}
      </Button>
      {session && (
        <p>
          <a
            className="button button-primary"
            href={session.launchUrl}
            target="_blank"
            rel="noopener noreferrer"
          >
            {__('Open planner in a new tab', 'trailup-maps')}
          </a>{' '}
          <span role="status">
            {__('Waiting for the route. You can reopen the same planner link.', 'trailup-maps')}
          </span>
        </p>
      )}
    </section>
  );
}
