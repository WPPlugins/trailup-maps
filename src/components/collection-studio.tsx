import { Modal } from './modal';
import {
  Button,
  CheckboxControl,
  DropdownMenu,
  Dropdown,
  Notice,
  TabPanel,
  TextControl,
  TextareaControl,
} from '@wordpress/components';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { useDispatch } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';
import type {
  CollectionInputItemDto,
  CollectionLibraryItemDto,
  PublisherLibraryItemDto,
} from '../api/generated';
import {
  listCollections,
  collectionDraft,
  saveCollection,
  publishCollection,
  cacheCollection,
  type PrivateCollection,
} from '../api/composition';
import { ownLibrary, type ConnectionState } from '../api/publisher';
import { errorMessage, mapSourceId, mapMetrics, type LibraryMap } from '../api/client';
import { libraryStore } from '../state/library';
import { ConnectionPanel } from './connection-panel';
import { CatalogPicker } from './catalog-picker';
import { RouteMetrics } from './route-metrics';
import { MapDetails } from './map-details';
import { DisableMapDialog, MapStatus, WorkflowSteps } from './workflow';

type Item = CollectionInputItemDto & { title: string; metrics?: ReturnType<typeof mapMetrics> };
const palette = (): { value: CollectionInputItemDto['color']; label: string }[] => [
  { value: '#d97706', label: __('Orange', 'trailup-maps') },
  { value: '#2563eb', label: __('Blue', 'trailup-maps') },
  { value: '#16a34a', label: __('Green', 'trailup-maps') },
  { value: '#dc2626', label: __('Red', 'trailup-maps') },
  { value: '#9333ea', label: __('Purple', 'trailup-maps') },
  { value: '#0891b2', label: __('Teal', 'trailup-maps') },
  { value: '#db2777', label: __('Pink', 'trailup-maps') },
  { value: '#475569', label: __('Gray', 'trailup-maps') },
];
export function CollectionStudio({
  onSelect,
  initialMapId,
  startNew = false,
  copy = false,
  selectionLabel,
  onDirtyChange,
}: {
  onSelect: (map: LibraryMap) => void;
  initialMapId?: string;
  startNew?: boolean;
  copy?: boolean;
  selectionLabel?: string;
  onDirtyChange?: (dirty: boolean, busy: boolean) => void;
}) {
  const [connection, setConnection] = useState<ConnectionState>({ connected: false }),
    [view, setView] = useState<'list' | 'edit' | 'review'>('list'),
    [title, setTitle] = useState(''),
    [items, setItems] = useState<Item[]>([]),
    [draft, setDraft] = useState<PrivateCollection | null>(null),
    [collections, setCollections] = useState<CollectionLibraryItemDto[]>([]),
    [own, setOwn] = useState<PublisherLibraryItemDto[]>([]),
    [chooser, setChooser] = useState(false),
    [busy, setBusy] = useState(false),
    [confirmed, setConfirmed] = useState(false),
    [loading, setLoading] = useState(false),
    [error, setError] = useState(''),
    [selectionError, setSelectionError] = useState(''),
    [disabling, setDisabling] = useState<CollectionLibraryItemDto | null>(null),
    [details, setDetails] = useState<CollectionLibraryItemDto | null>(null),
    [leaving, setLeaving] = useState(false);
  const launched = useRef(false);
  const requestId = useRef(crypto.randomUUID());
  const { upsert } = useDispatch(libraryStore);
  const colors = palette();
  const reload = useCallback((): void => {
    setLoading(true);
    void Promise.all([listCollections(), ownLibrary()])
      .then(([collection, maps]) => {
        setCollections(collection.items);
        setOwn(maps.items);
      })
      .catch((err: unknown) => setError(errorMessage(err)))
      .finally(() => setLoading(false));
  }, []);
  useEffect(() => {
    if (connection.connected) reload();
    else {
      setCollections([]);
      setOwn([]);
      setDraft(null);
      setView('list');
    }
  }, [connection.connected, reload]);
  const useMap = async (map: LibraryMap): Promise<void> => {
    await upsert(map);
    onSelect(map);
  };
  const useSaved = (id: string): void => {
    setBusy(true);
    setError('');
    void cacheCollection(id)
      .then(useMap)
      .catch((err: unknown) => setError(errorMessage(err)))
      .finally(() => setBusy(false));
  };
  const applyDraft = (value: PrivateCollection): void => {
    setDraft(value);
    setTitle(value.title);
    setConfirmed(false);
    setItems(
      value.items.map((item) => ({
        source: item.source,
        sourceId: item.sourceId,
        title: item.title,
        metrics: {
          distanceM: item.distanceM,
          durationMin: item.durationMin,
          ascentM: item.ascentM,
        },
        color: colors.find((c) => c.value === item.color)?.value ?? '#d97706',
        description: item.description,
        label: item.label ?? '',
      })),
    );
  };
  const reset = (): void => {
    setDraft(null);
    setItems([]);
    setTitle('');
    setConfirmed(false);
    setError('');
    setLeaving(false);
    requestId.current = crypto.randomUUID();
  };
  const add = (
    source: 'catalog' | 'publisher',
    sourceId: string,
    name: string,
    metrics?: ReturnType<typeof mapMetrics>,
  ): void => {
    if (items.length >= 20 || items.some((i) => i.source === source && i.sourceId === sourceId)) {
      setSelectionError(
        __(
          'This route is already on this map, or the map has reached its 20-route limit.',
          'trailup-maps',
        ),
      );
      return;
    }
    setItems([
      ...items,
      {
        source,
        sourceId,
        title: name,
        metrics,
        color: colors[items.length % colors.length]!.value,
        description: '',
        label: '',
      },
    ]);
    setConfirmed(false);
    setSelectionError('');
    setChooser(false);
  };
  const patch = (index: number, changes: Partial<Item>): void => {
    setItems(items.map((item, i) => (i === index ? { ...item, ...changes } : item)));
    setConfirmed(false);
  };
  const move = (index: number, offset: number): void => {
    const copy = [...items],
      next = index + offset;
    if (next < 0 || next >= copy.length) return;
    [copy[index], copy[next]] = [copy[next]!, copy[index]!];
    setItems(copy);
    setConfirmed(false);
  };
  const open = (id: string): void => {
    setBusy(true);
    setError('');
    void collectionDraft(id)
      .then((value) => {
        applyDraft(value);
        if (copy) {
          setDraft(null);
          setTitle(value.title + ' (' + __('Copy', 'trailup-maps') + ')');
          requestId.current = crypto.randomUUID();
        }
        setView('edit');
      })
      .catch((err: unknown) => setError(errorMessage(err)))
      .finally(() => setBusy(false));
  };
  const dirty = draft
    ? draft.title !== title ||
      JSON.stringify(
        draft.items.map((i) => [i.source, i.sourceId, i.color, i.description, i.label ?? '']),
      ) !==
        JSON.stringify(
          items.map((i) => [i.source, i.sourceId, i.color, i.description, i.label ?? '']),
        )
    : Boolean(title.trim() || items.length);
  useEffect(() => {
    if (!connection.connected || launched.current) return;
    launched.current = true;
    if (initialMapId) open(initialMapId);
    else if (startNew) setView('edit');
  }, [connection.connected]);
  useEffect(() => {
    onDirtyChange?.(dirty, busy);
  }, [dirty, busy, onDirtyChange]);
  return (
    <section className="trailup-collections trailup-workspace">
      <div hidden={chooser}>
        <div className="trailup-picker__intro">
          <h2>{__('Route variants', 'trailup-maps')}</h2>
          <p>
            {__(
              'Show several trips on one map, such as weekend ideas or different ways to reach a summit. Readers can explore each route separately.',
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
            {view === 'list' ? (
              <>
                <div className="trailup-workflow-actions">
                  <Button
                    variant="primary"
                    disabled={busy}
                    onClick={() => {
                      reset();
                      setView('edit');
                    }}
                  >
                    {__('Create a map with several routes', 'trailup-maps')}
                  </Button>
                </div>
                <section className="trailup-workspace__saved">
                  <div className="trailup-workspace__list-heading">
                    <h3>{__('Saved maps with several routes', 'trailup-maps')}</h3>
                    <Button variant="tertiary" disabled={busy || loading} onClick={reload}>
                      {__('Refresh', 'trailup-maps')}
                    </Button>
                  </div>
                  {loading ? (
                    <p role="status">{__('Loading maps...', 'trailup-maps')}</p>
                  ) : !collections.length ? (
                    <div className="trailup-workflow-empty">
                      <h3>
                        {__('Your maps with several routes will appear here', 'trailup-maps')}
                      </h3>
                      <p>
                        {__(
                          'Create a map, add 2 to 20 routes and review the result before sharing it in a post.',
                          'trailup-maps',
                        )}
                      </p>
                    </div>
                  ) : (
                    <ul className="trailup-saved-maps">
                      {collections.map((collection) => (
                        <li key={collection.mapId}>
                          <div className="trailup-saved-maps__info">
                            <h4>{collection.title}</h4>
                            <MapStatus state={collection.state} />
                            <p>
                              {sprintf(__('%d routes', 'trailup-maps'), collection.items.length)}
                            </p>
                          </div>
                          <div className="trailup-workflow-actions">
                            {collection.state === 'published' && (
                              <>
                                <Button
                                  variant="primary"
                                  disabled={busy}
                                  onClick={() => useSaved(collection.mapId)}
                                >
                                  {__('Use this map', 'trailup-maps')}
                                </Button>
                                <Button
                                  variant="secondary"
                                  disabled={busy}
                                  onClick={() => setDetails(collection)}
                                >
                                  {__('Details', 'trailup-maps')}
                                </Button>
                              </>
                            )}
                            {collection.canManage &&
                              (collection.state === 'published' ? (
                                <DropdownMenu
                                  icon="ellipsis"
                                  label={__('Map actions', 'trailup-maps')}
                                  controls={[
                                    {
                                      title: __('Edit map', 'trailup-maps'),
                                      onClick: () => open(collection.mapId),
                                      isDisabled: busy,
                                    },
                                    {
                                      title: __('Disable public map', 'trailup-maps'),
                                      onClick: () => setDisabling(collection),
                                      isDisabled: busy,
                                    },
                                  ]}
                                />
                              ) : (
                                <Button
                                  variant="primary"
                                  disabled={busy}
                                  onClick={() => open(collection.mapId)}
                                >
                                  {collection.state === 'draft'
                                    ? __('Finish preparing', 'trailup-maps')
                                    : __('Edit map', 'trailup-maps')}
                                </Button>
                              ))}
                          </div>
                        </li>
                      ))}
                    </ul>
                  )}
                </section>
              </>
            ) : (
              <>
                <WorkflowSteps current={view === 'review' ? (busy && confirmed ? 2 : 1) : 0} />
                {!selectionLabel && (
                  <Button
                    variant="tertiary"
                    disabled={busy}
                    onClick={() => {
                      if (dirty) setLeaving(true);
                      else {
                        reset();
                        setView('list');
                      }
                    }}
                  >
                    {__('Back to saved maps', 'trailup-maps')}
                  </Button>
                )}
                {view === 'edit' && (
                  <section className="trailup-workflow-panel">
                    <h3>
                      {draft
                        ? __('Edit map', 'trailup-maps')
                        : __('Create a map with several routes', 'trailup-maps')}
                    </h3>
                    <p>
                      {__(
                        'Choose 2 to 20 routes. They stay separate; distances and times are not added together.',
                        'trailup-maps',
                      )}
                    </p>
                    <fieldset disabled={busy}>
                      <TextControl
                        label={__('Map title', 'trailup-maps')}
                        help={__(
                          'For example: Three weekend hikes in the Bieszczady',
                          'trailup-maps',
                        )}
                        value={title}
                        maxLength={120}
                        onChange={(value) => {
                          setTitle(value);
                          setConfirmed(false);
                        }}
                      />
                      <div className="trailup-workflow-actions">
                        <Button
                          variant="secondary"
                          disabled={busy || items.length >= 20}
                          onClick={() => {
                            setSelectionError('');
                            setChooser(true);
                          }}
                        >
                          {__('Add a route', 'trailup-maps')}
                        </Button>
                        <span>{sprintf(__('%d of 20 routes', 'trailup-maps'), items.length)}</span>
                      </div>
                      {!items.length && (
                        <div className="trailup-workflow-empty">
                          <p>
                            {__(
                              'Add your first route from the TrailUp catalog or your own routes.',
                              'trailup-maps',
                            )}
                          </p>
                        </div>
                      )}
                      <ol className="trailup-collection-items">
                        {items.map((item, index) => (
                          <li key={item.source + item.sourceId}>
                            <div className="trailup-workspace__list-heading">
                              <div>
                                <h4>
                                  {index + 1}. {item.title}
                                </h4>
                                {item.metrics && <RouteMetrics {...item.metrics} />}
                              </div>
                              <DropdownMenu
                                label={__('Variant actions', 'trailup-maps')}
                                icon="ellipsis"
                                controls={[
                                  {
                                    title: __('Move up', 'trailup-maps'),
                                    isDisabled: busy || index === 0,
                                    onClick: () => move(index, -1),
                                  },
                                  {
                                    title: __('Move down', 'trailup-maps'),
                                    isDisabled: busy || index === items.length - 1,
                                    onClick: () => move(index, 1),
                                  },
                                  {
                                    title: __('Remove route', 'trailup-maps'),
                                    isDisabled: busy,
                                    onClick: () => {
                                      setItems(items.filter((_, i) => i !== index));
                                      setConfirmed(false);
                                    },
                                  },
                                ]}
                              />
                            </div>
                            <TextControl
                              label={__('Short variant name (optional)', 'trailup-maps')}
                              help={__(
                                'For example: From Wolosate. Leave empty to use the full route title.',
                                'trailup-maps',
                              )}
                              value={item.label ?? ''}
                              maxLength={64}
                              disabled={busy}
                              onChange={(label) => patch(index, { label })}
                            />
                            <Dropdown
                              className="trailup-variant-color"
                              renderToggle={({ isOpen, onToggle }) => (
                                <Button
                                  variant="secondary"
                                  disabled={busy}
                                  aria-expanded={isOpen}
                                  onClick={onToggle}
                                >
                                  <span
                                    className="trailup-color-swatch"
                                    style={{ backgroundColor: item.color }}
                                    aria-hidden="true"
                                  />
                                  {__('Route color', 'trailup-maps')}
                                </Button>
                              )}
                              renderContent={({ onClose }) => (
                                <div
                                  className="trailup-color-picker"
                                  role="group"
                                  aria-label={__('Route color', 'trailup-maps')}
                                >
                                  {colors.map((color) => (
                                    <Button
                                      key={color.value}
                                      label={color.label}
                                      isPressed={item.color === color.value}
                                      onClick={() => {
                                        patch(index, { color: color.value });
                                        onClose();
                                      }}
                                    >
                                      <span
                                        className="trailup-color-swatch"
                                        style={{ backgroundColor: color.value }}
                                        aria-hidden="true"
                                      />
                                      <span className="screen-reader-text">{color.label}</span>
                                    </Button>
                                  ))}
                                </div>
                              )}
                            />
                            <details className="trailup-workflow-advanced">
                              <summary>
                                {__('Route description (optional)', 'trailup-maps')}
                              </summary>
                              <TextareaControl
                                label={__('Route description (optional)', 'trailup-maps')}
                                value={item.description}
                                maxLength={240}
                                onChange={(description) => patch(index, { description })}
                              />
                            </details>
                          </li>
                        ))}
                      </ol>
                      <div className="trailup-workflow-actions">
                        <Button
                          variant="primary"
                          disabled={busy || items.length < 2 || !title.trim()}
                          onClick={() => {
                            setBusy(true);
                            setError('');
                            void saveCollection(
                              {
                                title,
                                requestId: requestId.current,
                                items: items.map((item) => ({
                                  source: item.source,
                                  sourceId: item.sourceId,
                                  color: item.color,
                                  description: item.description,
                                  label: item.label?.trim() || undefined,
                                })),
                                ...(draft ? { expectedRevision: draft.revision } : {}),
                              },
                              draft?.mapId,
                            )
                              .then((value) => collectionDraft(value.mapId))
                              .then((value) => {
                                applyDraft(value);
                                setView('review');
                                reload();
                              })
                              .catch((err: unknown) => setError(errorMessage(err)))
                              .finally(() => setBusy(false));
                          }}
                        >
                          {busy
                            ? __('Saving map...', 'trailup-maps')
                            : __('Save draft and preview', 'trailup-maps')}
                        </Button>
                      </div>
                    </fieldset>
                  </section>
                )}
                {view === 'review' && draft && (
                  <section className="trailup-collection__draft trailup-workflow-panel">
                    <h3>{draft.title}</h3>
                    <img
                      src={draft.previewDataUrl}
                      alt={draft.title}
                      width={1000}
                      height={600}
                      className="trailup-workflow-preview"
                    />
                    <ol>
                      {draft.items.map((item) => (
                        <li key={item.itemId}>
                          <strong>{item.label || item.title}</strong>
                          <RouteMetrics {...item} />
                        </li>
                      ))}
                    </ol>
                    <p>
                      {__(
                        'Sharing makes every selected route accessible to anyone with the map link. Saving a draft does not change an already shared map. Routes stay separate and their distances are not added together.',
                        'trailup-maps',
                      )}
                    </p>
                    <CheckboxControl
                      label={__(
                        'I have permission to publish all selected routes and want to make this collection public.',
                        'trailup-maps',
                      )}
                      checked={confirmed}
                      onChange={setConfirmed}
                    />
                    <div className="trailup-workflow-actions">
                      <Button
                        variant="primary"
                        disabled={!confirmed || busy || dirty}
                        onClick={() => {
                          setBusy(true);
                          setError('');
                          void publishCollection(draft.mapId, draft.revision)
                            .then(useMap)
                            .then(() => {
                              reset();
                              setView('list');
                              reload();
                            })
                            .catch((err: unknown) => setError(errorMessage(err)))
                            .finally(() => setBusy(false));
                        }}
                      >
                        {selectionLabel ?? __('Share map and get shortcode', 'trailup-maps')}
                      </Button>
                      <Button
                        variant="secondary"
                        disabled={busy}
                        onClick={() => {
                          setConfirmed(false);
                          setView('edit');
                        }}
                      >
                        {__('Back to editing', 'trailup-maps')}
                      </Button>
                    </div>
                  </section>
                )}
              </>
            )}
          </>
        )}
      </div>
      {chooser && (
        <section className="trailup-route-chooser">
          <Button variant="tertiary" onClick={() => setChooser(false)}>
            {__('Back to variants', 'trailup-maps')}
          </Button>
          <h3>{__('Add a route', 'trailup-maps')}</h3>
          {selectionError && (
            <Notice status="warning" onRemove={() => setSelectionError('')}>
              {selectionError}
            </Notice>
          )}
          <TabPanel
            tabs={[
              { name: 'catalog', title: __('TrailUp catalog', 'trailup-maps') },
              { name: 'own', title: __('My routes', 'trailup-maps') },
            ]}
          >
            {(tab) =>
              tab.name === 'catalog' ? (
                <CatalogPicker
                  catalogOnly
                  allowCollections={false}
                  chooseLabel={__('Add to this map', 'trailup-maps')}
                  onSelect={(map) => {
                    if (map.source !== 'collection')
                      add(map.source, mapSourceId(map), map.title, mapMetrics(map));
                  }}
                />
              ) : (
                <>
                  <p>
                    {__(
                      'Choose one of your GPX or planned routes. Draft routes become public only when you share the completed map.',
                      'trailup-maps',
                    )}
                  </p>
                  {!own.filter((map) => map.state !== 'disabled').length && (
                    <Notice status="info" isDismissible={false}>
                      {__(
                        'No own routes are available yet. Add a GPX or planned route in Add your own route first.',
                        'trailup-maps',
                      )}
                    </Notice>
                  )}
                  <ul className="trailup-saved-maps">
                    {own
                      .filter((map) => map.state !== 'disabled')
                      .map((map) => (
                        <li key={map.mapId}>
                          <div className="trailup-saved-maps__info">
                            <h4>{map.title}</h4>
                            <MapStatus state={map.state} />
                            <RouteMetrics {...map} />
                          </div>
                          <Button
                            variant="secondary"
                            disabled={items.some(
                              (i) => i.source === 'publisher' && i.sourceId === map.mapId,
                            )}
                            onClick={() =>
                              add('publisher', map.mapId, map.title, {
                                distanceM: map.distanceM,
                                durationMin: map.durationMin,
                                ascentM: map.ascentM,
                              })
                            }
                          >
                            {items.some((i) => i.source === 'publisher' && i.sourceId === map.mapId)
                              ? __('Already added', 'trailup-maps')
                              : __('Add to this map', 'trailup-maps')}
                          </Button>
                        </li>
                      ))}
                  </ul>
                </>
              )
            }
          </TabPanel>
        </section>
      )}
      {leaving && (
        <Modal
          title={__('Discard unsaved changes?', 'trailup-maps')}
          onRequestClose={() => setLeaving(false)}
        >
          <p>
            {__(
              'Changes since the last saved draft will be lost. Your previously shared map will stay unchanged.',
              'trailup-maps',
            )}
          </p>
          <div className="trailup-workflow-actions">
            <Button variant="secondary" onClick={() => setLeaving(false)}>
              {__('Keep editing', 'trailup-maps')}
            </Button>
            <Button
              variant="primary"
              isDestructive
              onClick={() => {
                reset();
                setView('list');
              }}
            >
              {__('Discard changes', 'trailup-maps')}
            </Button>
          </div>
        </Modal>
      )}
      {disabling && (
        <DisableMapDialog map={disabling} onClose={() => setDisabling(null)} onDisabled={reload} />
      )}
      {details && (
        <MapDetails
          map={{ ...details, id: details.mapId, source: 'collection' }}
          onClose={() => setDetails(null)}
          onUse={() => useSaved(details.mapId)}
          useLabel={__('Use this map', 'trailup-maps')}
          busy={busy}
        />
      )}
    </section>
  );
}
