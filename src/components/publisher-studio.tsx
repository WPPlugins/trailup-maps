import { Modal } from './modal';
import { CatalogSuggestion } from './catalog-suggestion';
import { GpxOptions } from './gpx-options';
import { PlannerLauncher } from './planner-launcher';
import {
  Button,
  CheckboxControl,
  DropdownMenu,
  Notice,
  Spinner,
  TextControl,
} from '@wordpress/components';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { useDispatch } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import type { PublisherImportDto, PublisherLibraryItemDto } from '../api/generated';
import {
  ownLibrary,
  importGpx,
  importStatus,
  privateDraft,
  publishMap,
  cacheOwnMap,
  type ConnectionState,
  type PrivateDraft,
} from '../api/publisher';
import { errorMessage, type LibraryMap } from '../api/client';
import { libraryStore } from '../state/library';
import { ConnectionPanel } from './connection-panel';
import { RouteMetrics } from './route-metrics';
import { MapDetails } from './map-details';
import { DisableMapDialog, MapStatus, WorkflowSteps } from './workflow';

type View = 'choose' | 'gpx' | 'planner' | 'review';
export function PublisherStudio({
  onSelect,
  initialMode,
  initialMapId,
  selectionLabel,
  onDirtyChange,
}: {
  onSelect: (map: LibraryMap) => void;
  initialMode?: 'gpx' | 'planner';
  initialMapId?: string;
  selectionLabel?: string;
  onDirtyChange?: (dirty: boolean, busy: boolean) => void;
}) {
  const [connection, setConnection] = useState<ConnectionState>({ connected: false });
  const [view, setView] = useState<View>('choose');
  const [file, setFile] = useState<File | null>(null),
    [preparedFile, setPreparedFile] = useState<File | null>(null),
    [title, setTitle] = useState(''),
    [job, setJob] = useState<PublisherImportDto | null>(null),
    [draft, setDraft] = useState<PrivateDraft | null>(null),
    [items, setItems] = useState<PublisherLibraryItemDto[]>([]),
    [confirmed, setConfirmed] = useState(false),
    [busy, setBusy] = useState(false),
    [loading, setLoading] = useState(false),
    [error, setError] = useState('');
  const [replacement, setReplacement] = useState<PrivateDraft | null>(null),
    [download, setDownload] = useState(false);
  const [disabling, setDisabling] = useState<PublisherLibraryItemDto | null>(null),
    [suggesting, setSuggesting] = useState<string | null>(null),
    [details, setDetails] = useState<PublisherLibraryItemDto | null>(null);
  const key = useRef('');
  const launched = useRef(false);
  const processing = Boolean(job && ['pending', 'processing'].includes(job.status));
  useEffect(() => {
    if (preparedFile) key.current = crypto.randomUUID();
  }, [preparedFile]);
  const { upsert } = useDispatch(libraryStore);
  const reload = useCallback((): void => {
    setLoading(true);
    void ownLibrary()
      .then((data) => setItems(data.items))
      .catch((err: unknown) => setError(errorMessage(err)))
      .finally(() => setLoading(false));
  }, []);
  useEffect(() => {
    if (connection.connected) reload();
    else {
      setDraft(null);
      setItems([]);
      setJob(null);
      setView('choose');
    }
  }, [connection.connected, reload]);
  const receiveImport = useCallback((id: string): void => {
    setJob({ id, status: 'pending', mapId: null, failureCode: null });
  }, []);
  useEffect(() => {
    if (!job || job.status === 'failed') return;
    let active = true;
    const timer = setTimeout(() => {
      const result = job.status === 'completed' ? Promise.resolve(job) : importStatus(job.id);
      void result
        .then(async (next) => {
          if (!active) return;
          if (next.status === 'completed' && next.mapId) {
            const loaded = await privateDraft(next.mapId);
            if (active) {
              setDraft(loaded);
              setDownload(loaded.downloadEnabled ?? false);
              setConfirmed(false);
              setView('review');
              reload();
            }
          }
          if (!active) return;
          setJob(next.status === 'completed' ? null : next);
          if (next.status === 'failed')
            setError(
              __('Unable to process this GPX. Choose the file again or try later.', 'trailup-maps'),
            );
        })
        .catch((err: unknown) => {
          if (active) {
            setError(errorMessage(err));
            setJob(null);
          }
        });
    }, 2000);
    return () => {
      active = false;
      clearTimeout(timer);
    };
  }, [job, reload]);
  const useMap = async (map: LibraryMap): Promise<void> => {
    await upsert(map);
    onSelect(map);
  };
  const useSaved = (id: string): void => {
    setBusy(true);
    setError('');
    void cacheOwnMap(id)
      .then(useMap)
      .catch((err: unknown) => setError(errorMessage(err)))
      .finally(() => setBusy(false));
  };
  const openDraft = (id: string, replace = false): void => {
    setBusy(true);
    setError('');
    void privateDraft(id)
      .then((next) => {
        setFile(null);
        setPreparedFile(null);
        setJob(null);
        setTitle(next.title);
        setConfirmed(false);
        setDownload(next.downloadEnabled ?? false);
        setReplacement(replace ? next : null);
        setDraft(replace ? null : next);
        setView(replace ? 'gpx' : 'review');
      })
      .catch((err: unknown) => setError(errorMessage(err)))
      .finally(() => setBusy(false));
  };
  const reset = (): void => {
    setView('choose');
    setReplacement(null);
    setFile(null);
    setPreparedFile(null);
    setDraft(null);
    setJob(null);
    setTitle('');
    setConfirmed(false);
    setError('');
  };
  useEffect(() => {
    if (!connection.connected || launched.current) return;
    launched.current = true;
    if (initialMapId) openDraft(initialMapId, true);
    else if (initialMode) setView(initialMode);
  }, [connection.connected]);
  useEffect(() => {
    onDirtyChange?.(Boolean(file || draft || title.trim()), busy || processing);
  }, [busy, processing, file, draft, title, onDirtyChange]);
  return (
    <section className="trailup-studio trailup-workspace">
      <div className="trailup-picker__intro">
        <h2>{__('Add your own route', 'trailup-maps')}</h2>
        <p>
          {__(
            'Add your trip to a post. Upload a GPX file or plan a route on the map, then review and share it.',
            'trailup-maps',
          )}
        </p>
      </div>
      <ConnectionPanel compact onStatus={setConnection} />
      {error && (
        <Notice status="error" onRemove={() => setError('')}>
          {error}
        </Notice>
      )}
      {connection.connected && (
        <>
          <WorkflowSteps current={view === 'review' ? (busy && confirmed ? 2 : 1) : 0} />
          {view === 'choose' && (
            <div className="trailup-workflow-choices">
              <section className="trailup-workflow-choice">
                <span className="dashicons dashicons-upload" aria-hidden="true" />
                <h3>{__('Upload a GPX file', 'trailup-maps')}</h3>
                <p>
                  {__(
                    'Have a route from your watch or an app? Choose its GPX file from your device.',
                    'trailup-maps',
                  )}
                </p>
                <Button variant="primary" disabled={busy} onClick={() => setView('gpx')}>
                  {__('Upload a GPX file', 'trailup-maps')}
                </Button>
              </section>
              <section className="trailup-workflow-choice">
                <span className="dashicons dashicons-location-alt" aria-hidden="true" />
                <h3>{__('Plan a route on the map', 'trailup-maps')}</h3>
                <p>
                  {__(
                    'Choose a start, destination and stops in the TrailUp planner. Your route returns here for review.',
                    'trailup-maps',
                  )}
                </p>
                <Button variant="secondary" disabled={busy} onClick={() => setView('planner')}>
                  {__('Choose the planner', 'trailup-maps')}
                </Button>
              </section>
            </div>
          )}
          {view !== 'choose' && !selectionLabel && (
            <Button variant="tertiary" disabled={busy || processing} onClick={reset}>
              {__('Back to my routes', 'trailup-maps')}
            </Button>
          )}
          {view === 'planner' && (
            <div className="trailup-workflow-panel">
              <PlannerLauncher onImport={receiveImport} />
            </div>
          )}
          {view === 'gpx' && (
            <section className="trailup-workflow-panel">
              <h3>
                {replacement
                  ? __('Replace the route file', 'trailup-maps')
                  : __('Upload a GPX file', 'trailup-maps')}
              </h3>
              {replacement ? (
                <Notice status="info" isDismissible={false}>
                  <strong>{replacement.title}</strong>
                  <p>
                    {__(
                      'The current map in your posts will stay unchanged until you review and share the new version.',
                      'trailup-maps',
                    )}
                  </p>
                </Notice>
              ) : (
                <p>
                  {__(
                    'Choose a GPX file up to 10 MB. Importing saves a private draft; it does not publish the route.',
                    'trailup-maps',
                  )}
                </p>
              )}
              <fieldset disabled={busy || processing}>
                <label className="trailup-gpx-upload">
                  {__('GPX file', 'trailup-maps')}
                  <input
                    type="file"
                    accept=".gpx,application/gpx+xml"
                    key={replacement?.mapId ?? 'new'}
                    onChange={(event) => {
                      const chosen = event.currentTarget.files?.[0] || null;
                      setPreparedFile(null);
                      if (chosen && chosen.size > 10 * 1024 * 1024) {
                        setFile(null);
                        event.currentTarget.value = '';
                        setError(__('GPX must be no larger than 10 MB.', 'trailup-maps'));
                        return;
                      }
                      key.current = crypto.randomUUID();
                      setFile(chosen);
                      setJob(null);
                      setDraft(null);
                      setConfirmed(false);
                      setError('');
                    }}
                  />
                </label>
                <TextControl
                  label={__('Route title (optional)', 'trailup-maps')}
                  value={title}
                  onChange={(value) => {
                    setTitle(value);
                    key.current = crypto.randomUUID();
                  }}
                />
                <GpxOptions file={file} onPrepared={setPreparedFile} />
                <div className="trailup-workflow-actions">
                  <Button
                    variant="primary"
                    disabled={!preparedFile || busy || processing}
                    onClick={() => {
                      if (!preparedFile) return;
                      setBusy(true);
                      setError('');
                      setDraft(null);
                      setConfirmed(false);
                      void importGpx(
                        preparedFile,
                        key.current,
                        title,
                        replacement
                          ? { mapId: replacement.mapId, revision: replacement.revision }
                          : undefined,
                      )
                        .then(setJob)
                        .catch((err: unknown) => setError(errorMessage(err)))
                        .finally(() => setBusy(false));
                    }}
                  >
                    {busy
                      ? __('Uploading route...', 'trailup-maps')
                      : __('Import and preview', 'trailup-maps')}
                  </Button>
                </div>
              </fieldset>
            </section>
          )}
          {processing && (
            <p className="trailup-workflow-progress" role="status">
              <Spinner />
              {__('Preparing your route and map preview. Please wait.', 'trailup-maps')}
            </p>
          )}
          {view === 'review' && draft && (
            <section className="trailup-studio__draft trailup-workflow-panel">
              <h3>{draft.title}</h3>
              <RouteMetrics {...draft} />
              <img
                src={draft.previewDataUrl}
                alt={draft.title}
                width={1000}
                height={600}
                className="trailup-workflow-preview"
              />
              <p>
                {__(
                  'This preview is private. Sharing makes the map accessible to anyone with its link, even before you publish your post. It does not add the route to the TrailUp catalog.',
                  'trailup-maps',
                )}
              </p>
              <CheckboxControl
                label={__(
                  'I have the right to publish this route and want to make its geometry public.',
                  'trailup-maps',
                )}
                checked={confirmed}
                onChange={setConfirmed}
              />
              <CheckboxControl
                label={__('Allow readers to download a cleaned GPX', 'trailup-maps')}
                checked={download}
                onChange={setDownload}
              />
              <div className="trailup-workflow-actions">
                <Button
                  variant="primary"
                  disabled={!confirmed || busy}
                  onClick={() => {
                    setBusy(true);
                    setError('');
                    void publishMap(draft.mapId, draft.revision, download)
                      .then(useMap)
                      .then(() => {
                        reset();
                        reload();
                      })
                      .catch((err: unknown) => setError(errorMessage(err)))
                      .finally(() => setBusy(false));
                  }}
                >
                  {selectionLabel ?? __('Share map and get shortcode', 'trailup-maps')}
                </Button>
              </div>
            </section>
          )}
          {view === 'choose' && (
            <section className="trailup-workspace__saved">
              <div className="trailup-workspace__list-heading">
                <h3>{__('My routes', 'trailup-maps')}</h3>
                <Button variant="tertiary" disabled={busy || loading} onClick={reload}>
                  {__('Refresh', 'trailup-maps')}
                </Button>
              </div>
              {loading ? (
                <p role="status">
                  <Spinner />
                  {__('Loading maps...', 'trailup-maps')}
                </p>
              ) : !items.length ? (
                <div className="trailup-workflow-empty">
                  <h3>{__('Your routes will appear here', 'trailup-maps')}</h3>
                  <p>
                    {__(
                      'Start by uploading a GPX file or planning a route above. You can return to unfinished drafts later.',
                      'trailup-maps',
                    )}
                  </p>
                </div>
              ) : (
                <ul className="trailup-saved-maps">
                  {items.map((item) => (
                    <li key={item.mapId}>
                      <div className="trailup-saved-maps__info">
                        <h4>{item.title}</h4>
                        <MapStatus state={item.state} />
                        <RouteMetrics {...item} />
                      </div>
                      <div className="trailup-workflow-actions">
                        {item.state === 'published' ? (
                          <>
                            <Button
                              variant="primary"
                              disabled={busy}
                              onClick={() => useSaved(item.mapId)}
                            >
                              {__('Use this map', 'trailup-maps')}
                            </Button>
                            <Button variant="secondary" onClick={() => setDetails(item)}>
                              {__('Details', 'trailup-maps')}
                            </Button>
                          </>
                        ) : (
                          item.canManage && (
                            <Button
                              variant="primary"
                              disabled={busy}
                              onClick={() => openDraft(item.mapId)}
                            >
                              {item.state === 'draft'
                                ? __('Finish preparation', 'trailup-maps')
                                : __('Review draft', 'trailup-maps')}
                            </Button>
                          )
                        )}
                        {item.canManage && (
                          <DropdownMenu
                            label={__('More route actions', 'trailup-maps')}
                            icon="ellipsis"
                            controls={[
                              {
                                title: __('Replace GPX', 'trailup-maps'),
                                onClick: () => openDraft(item.mapId, true),
                                isDisabled: busy,
                              },
                              {
                                title: __('Suggest this route for the catalog', 'trailup-maps'),
                                onClick: () => setSuggesting(item.mapId),
                                isDisabled: busy,
                              },
                              ...(item.state === 'published'
                                ? [
                                    {
                                      title: __('Review draft', 'trailup-maps'),
                                      onClick: () => openDraft(item.mapId),
                                      isDisabled: busy,
                                    },
                                    {
                                      title: __('Disable public map', 'trailup-maps'),
                                      onClick: () => setDisabling(item),
                                      isDisabled: busy,
                                    },
                                  ]
                                : []),
                            ]}
                          />
                        )}
                      </div>
                    </li>
                  ))}
                </ul>
              )}
            </section>
          )}
        </>
      )}
      {disabling && (
        <DisableMapDialog map={disabling} onClose={() => setDisabling(null)} onDisabled={reload} />
      )}
      {suggesting && (
        <Modal
          title={__('Suggest this route for the catalog', 'trailup-maps')}
          onRequestClose={() => setSuggesting(null)}
        >
          <p>
            {__(
              'This is optional. Your map can be used in posts without submitting it to the TrailUp catalog.',
              'trailup-maps',
            )}
          </p>
          <CatalogSuggestion mapId={suggesting} embedded />
        </Modal>
      )}
      {details && (
        <MapDetails
          map={{ ...details, id: details.mapId, source: 'publisher' }}
          onClose={() => setDetails(null)}
          onUse={() => useSaved(details.mapId)}
          useLabel={__('Use this map', 'trailup-maps')}
          busy={busy}
        />
      )}
    </section>
  );
}
