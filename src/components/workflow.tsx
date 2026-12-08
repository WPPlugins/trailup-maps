import { Modal } from './modal';
import { Button, Notice } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { disableOwnMap } from '../api/publisher';
import { errorMessage } from '../api/client';

export function WorkflowSteps({ current }: { current: 0 | 1 | 2 }) {
  const steps = [
    __('Add routes', 'trailup-maps'),
    __('Preview', 'trailup-maps'),
    __('Share and use', 'trailup-maps'),
  ];
  return (
    <ol className="trailup-workflow-steps" aria-label={__('Map preparation', 'trailup-maps')}>
      {steps.map((step, index) => (
        <li
          key={step}
          aria-current={index === current ? 'step' : undefined}
          data-complete={index < current}
        >
          <span aria-hidden="true">{index + 1}</span>
          {step}
        </li>
      ))}
    </ol>
  );
}

export function MapStatus({ state }: { state: 'draft' | 'published' | 'disabled' }) {
  return (
    <span className="trailup-map-status" data-state={state}>
      {state === 'draft'
        ? __('Draft', 'trailup-maps')
        : state === 'published'
          ? __('Ready to embed', 'trailup-maps')
          : __('Disabled', 'trailup-maps')}
    </span>
  );
}

export function DisableMapDialog({
  map,
  onClose,
  onDisabled,
}: {
  map: { mapId: string; title: string };
  onClose: () => void;
  onDisabled: () => void;
}) {
  const [busy, setBusy] = useState(false),
    [error, setError] = useState('');
  return (
    <Modal
      title={__('Disable this map?', 'trailup-maps')}
      onRequestClose={() => {
        if (!busy) onClose();
      }}
    >
      <p>
        <strong>{map.title}</strong>
      </p>
      <p>
        {__(
          'The interactive map will stop working in every post where it is embedded. Existing article text and local preview images will remain.',
          'trailup-maps',
        )}
      </p>
      {error && (
        <Notice status="error" isDismissible={false}>
          {error}
        </Notice>
      )}
      <div className="trailup-workflow-actions">
        <Button variant="secondary" disabled={busy} onClick={onClose}>
          {__('Keep map available', 'trailup-maps')}
        </Button>
        <Button
          variant="primary"
          isDestructive
          disabled={busy}
          onClick={() => {
            setBusy(true);
            setError('');
            void disableOwnMap(map.mapId)
              .then(() => {
                onDisabled();
                onClose();
              })
              .catch((err: unknown) => setError(errorMessage(err)))
              .finally(() => setBusy(false));
          }}
        >
          {__('Disable public map', 'trailup-maps')}
        </Button>
      </div>
    </Modal>
  );
}
