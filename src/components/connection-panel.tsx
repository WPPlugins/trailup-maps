import { Button, Notice, Spinner } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
  connectionStatus,
  beginConnection,
  pollConnection,
  disconnectConnection,
  type ConnectionState,
} from '../api/publisher';
import { errorMessage } from '../api/client';
export function ConnectionPanel({
  onStatus,
  compact = false,
}: {
  onStatus?: (state: ConnectionState) => void;
  compact?: boolean;
}) {
  const [state, setState] = useState<ConnectionState | null>(null),
    [busy, setBusy] = useState(false),
    [error, setError] = useState('');
  const enabled = window.trailupMaps?.serviceEnabled === true,
    admin = window.trailupMaps?.canManageOptions === true;
  const accept = (next: ConnectionState): void => {
    setState(next);
    onStatus?.(next);
  };
  useEffect(() => {
    let active = true;
    if (enabled)
      void connectionStatus()
        .then((next) => {
          if (active) accept(next);
        })
        .catch((err: unknown) => {
          if (active) setError(errorMessage(err));
        });
    return () => {
      active = false;
    };
  }, [enabled]);
  useEffect(() => {
    if (!state?.pending) return;
    let active = true;
    const timer = setTimeout(
      () => {
        void pollConnection()
          .then((next) => {
            if (active) accept(next);
          })
          .catch((err: unknown) => {
            if (active) {
              setState({ connected: false });
              setError(errorMessage(err));
            }
          });
      },
      Math.max(5, state.interval || 5) * 1000,
    );
    return () => {
      active = false;
      clearTimeout(timer);
    };
  }, [state]);
  if (!enabled)
    return (
      <Notice status="info" isDismissible={false}>
        {__('Enable the external TrailUp service before connecting the account.', 'trailup-maps')}
      </Notice>
    );
  if (compact && !state && !error)
    return (
      <p className="trailup-connection-status" role="status">
        <Spinner />
        {__('Checking connection...', 'trailup-maps')}
      </p>
    );
  if (compact && state?.connected && !error)
    return (
      <p className="trailup-connection-status">
        <span className="dashicons dashicons-yes-alt" aria-hidden="true" />
        {__('TrailUp account connected.', 'trailup-maps')}
        {admin && <a href={window.trailupMaps?.settingsUrl}>{__('Settings', 'trailup-maps')}</a>}
      </p>
    );
  return (
    <section className="trailup-connection" aria-label={__('TrailUp connection', 'trailup-maps')}>
      <h2>{__('TrailUp account', 'trailup-maps')}</h2>
      {error && (
        <Notice status="error" onRemove={() => setError('')}>
          {error}
        </Notice>
      )}
      {!state && !error && <Spinner />}
      {state?.connected ? (
        <>
          <p>
            {__(
              'The blog library is connected. Authors can import GPX without access to the private part of this account.',
              'trailup-maps',
            )}
          </p>
          {admin && (
            <>
              <p>
                {__(
                  'Disconnecting stops management and keeps published maps available.',
                  'trailup-maps',
                )}
              </p>
              <Button
                variant="secondary"
                disabled={busy}
                onClick={() => {
                  setBusy(true);
                  setError('');
                  void disconnectConnection()
                    .then(() => accept({ connected: false }))
                    .catch((err: unknown) => setError(errorMessage(err)))
                    .finally(() => setBusy(false));
                }}
              >
                {__('Disconnect TrailUp', 'trailup-maps')}
              </Button>
            </>
          )}
        </>
      ) : state?.pending ? (
        <>
          <p>
            {__(
              'Compare this code and the blog address in TrailUp, then approve the connection.',
              'trailup-maps',
            )}
          </p>
          <p>
            <strong className="trailup-connection__code">{state.userCode}</strong>
          </p>
          <a href={state.verificationUrl} target="_blank" rel="noopener noreferrer">
            {__('Open TrailUp to approve', 'trailup-maps')}
          </a>
          <p role="status">
            {__('Waiting for approval. This page will connect automatically.', 'trailup-maps')}
          </p>
        </>
      ) : state || error ? (
        <>
          <p>
            {state?.needsReconnect
              ? __(
                  'The address or connection changed. Connect this installation again.',
                  'trailup-maps',
                )
              : __(
                  'Connect once for this blog to import your own GPX routes. Public catalog maps do not require an account.',
                  'trailup-maps',
                )}
          </p>
          {admin ? (
            <Button
              variant="primary"
              disabled={busy}
              onClick={() => {
                setBusy(true);
                setError('');
                void beginConnection()
                  .then(accept)
                  .catch((err: unknown) => setError(errorMessage(err)))
                  .finally(() => setBusy(false));
              }}
            >
              {__('Connect with TrailUp', 'trailup-maps')}
            </Button>
          ) : (
            <p>{__('Ask a blog administrator to connect the TrailUp account.', 'trailup-maps')}</p>
          )}
        </>
      ) : null}
    </section>
  );
}
