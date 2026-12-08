import { Button, CheckboxControl, Notice, TextareaControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { privateDraft } from '../api/publisher';
import { errorMessage } from '../api/client';
export function CatalogSuggestion({
  mapId,
  embedded = false,
}: {
  mapId: string;
  embedded?: boolean;
}) {
  const [open, setOpen] = useState(embedded),
    [notes, setNotes] = useState(''),
    [confirmed, setConfirmed] = useState(false),
    [busy, setBusy] = useState(false),
    [sent, setSent] = useState(false),
    [error, setError] = useState('');
  return (
    <section>
      {!embedded && (
        <Button disabled={busy} onClick={() => setOpen(!open)}>
          {__('Suggest this route for the catalog', 'trailup-maps')}
        </Button>
      )}
      {open && (
        <>
          {error && (
            <Notice status="error" onRemove={() => setError('')}>
              {error}
            </Notice>
          )}
          {sent ? (
            <Notice status="success" isDismissible={false}>
              {__('Route sent for editorial review. Your blog map is unchanged.', 'trailup-maps')}
            </Notice>
          ) : (
            <>
              <TextareaControl
                label={__(
                  'Describe the destination, purpose and why this trip is distinct',
                  'trailup-maps',
                )}
                value={notes}
                maxLength={2000}
                onChange={setNotes}
              />
              <CheckboxControl
                label={__(
                  'I can share this route with the editorial team for review and possible catalog publication.',
                  'trailup-maps',
                )}
                checked={confirmed}
                onChange={setConfirmed}
              />
              <Button
                variant="secondary"
                disabled={busy || !confirmed || !notes.trim()}
                onClick={() => {
                  setBusy(true);
                  void privateDraft(mapId)
                    .then((draft) =>
                      apiFetch({
                        path: '/trailup/v1/publisher/submissions',
                        method: 'POST',
                        data: { mapId, revision: draft.revision, notes, confirmed: true },
                      }),
                    )
                    .then(() => setSent(true))
                    .catch((err: unknown) => setError(errorMessage(err)))
                    .finally(() => setBusy(false));
                }}
              >
                {__('Send for editorial review', 'trailup-maps')}
              </Button>
            </>
          )}
        </>
      )}
    </section>
  );
}
