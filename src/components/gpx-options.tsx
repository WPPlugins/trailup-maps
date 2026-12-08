import { CheckboxControl, TextControl, Notice } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { inspectGpx, prepareGpx, type GpxSelection } from '../gpx/selection';
import { errorMessage } from '../api/client';

export function GpxOptions({
  file,
  onPrepared,
}: {
  file: File | null;
  onPrepared: (file: File | null) => void;
}) {
  const [input, setInput] = useState<GpxSelection | null>(null),
    [selected, setSelected] = useState<number[]>([]),
    [first, setFirst] = useState(1),
    [last, setLast] = useState(1),
    [error, setError] = useState('');
  useEffect(() => {
    let active = true;
    onPrepared(null);
    setInput(null);
    setError('');
    if (file)
      void file
        .arrayBuffer()
        .then((bytes) => {
          const value = inspectGpx(new TextDecoder('utf-8', { fatal: true }).decode(bytes));
          if (!active) return;
          setSelected(value.tracks.map((_, index) => index));
          setFirst(1);
          setLast(value.tracks.reduce((total, track) => total + track.points, 0));
          setInput(value);
        })
        .catch((err: unknown) => {
          if (active) setError(errorMessage(err));
        });
    return () => {
      active = false;
    };
  }, [file, onPrepared]);
  useEffect(() => {
    if (!input) return;
    try {
      const xml = prepareGpx(input, selected, first, last);
      onPrepared(new File([xml], 'trailup-route.gpx', { type: 'application/gpx+xml' }));
      setError('');
    } catch (err: unknown) {
      onPrepared(null);
      setError(errorMessage(err));
    }
  }, [input, selected, first, last, onPrepared]);
  return file ? (
    <section>
      {error && (
        <Notice status="error" isDismissible={false}>
          {error}
        </Notice>
      )}
      {input && (
        <details className="trailup-workflow-advanced">
          <summary>{__('Advanced GPX options', 'trailup-maps')}</summary>
          <h4>{__('Tracks and optional trimming', 'trailup-maps')}</h4>
          <p>
            {__(
              'Select the tracks to import. Point numbers refer to the selected tracks. Separate segments remain separate.',
              'trailup-maps',
            )}
          </p>
          {input.tracks.map((track, index) => (
            <CheckboxControl
              key={index}
              label={`${track.name} (${track.points})`}
              checked={selected.includes(index)}
              onChange={(checked) => {
                setSelected(
                  checked ? [...selected, index] : selected.filter((item) => item !== index),
                );
                setFirst(1);
                setLast(
                  input.tracks
                    .filter((_, i) =>
                      checked
                        ? [...selected, index].includes(i)
                        : selected.filter((item) => item !== index).includes(i),
                    )
                    .reduce((sum, item) => sum + item.points, 0),
                );
              }}
            />
          ))}
          <TextControl
            type="number"
            min={1}
            label={__('First point to keep', 'trailup-maps')}
            value={first}
            onChange={(value) => setFirst(Number(value))}
          />
          <TextControl
            type="number"
            min={first}
            label={__('Last point to keep', 'trailup-maps')}
            value={last}
            onChange={(value) => setLast(Number(value))}
          />
        </details>
      )}
    </section>
  ) : null;
}
