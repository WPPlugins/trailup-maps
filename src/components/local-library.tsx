import { Modal } from './modal';
import type { CatalogSummaryDto } from '../api/generated';
import { MapCard } from './map-card';
import { Button, DropdownMenu, Notice, Spinner, TextControl } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { useDispatch } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { libraryStore } from '../state/library';
import { errorMessage, readCatalogMetadata, mapSourceId, type LibraryMap } from '../api/client';

type Usage = { id: number; title: string; editUrl: string };
export function LocalLibrary({
  maps,
  onSelect,
  loading = false,
  showHeading = true,
  selectionOnly = false,
  chooseLabel,
  query,
  onQueryChange,
  offset,
  hasMore,
  onPageChange,
  onChanged,
}: {
  maps: LibraryMap[];
  query: string;
  onQueryChange: (value: string) => void;
  offset: number;
  hasMore: boolean;
  onPageChange: (offset: number) => void;
  onChanged: () => void;
  loading?: boolean;
  showHeading?: boolean;
  selectionOnly?: boolean;
  chooseLabel?: string;
  onSelect: (map: LibraryMap) => void;
}) {
  const [editing, setEditing] = useState<number | null>(null),
    [title, setTitle] = useState(''),
    [usage, setUsage] = useState<{ id: number; items: Usage[] } | null>(null),
    [busy, setBusy] = useState(false),
    [error, setError] = useState('');
  const [metadata, setMetadata] = useState<Record<string, CatalogSummaryDto>>({});
  const catalogIds = [
    ...new Set(maps.filter((map) => map.source === 'catalog').map(mapSourceId)),
  ].join(',');
  useEffect(() => {
    if (!catalogIds || !window.trailupMaps?.serviceEnabled) return;
    const controller = new AbortController();
    void readCatalogMetadata(catalogIds.split(','), controller.signal)
      .then((result) => {
        if (!controller.signal.aborted)
          setMetadata(Object.fromEntries(result.items.map((route) => [route.routeId, route])));
      })
      .catch((err: unknown) => {
        if (!controller.signal.aborted) setError(errorMessage(err));
      });
    return () => controller.abort();
  }, [catalogIds]);
  const { upsert } = useDispatch(libraryStore);
  const mutate = (map: LibraryMap, duplicate: boolean): void => {
    setBusy(true);
    setError('');
    void apiFetch<LibraryMap>({
      path: '/trailup/v1/library/' + map.localMapId + (duplicate ? '/duplicate' : ''),
      method: duplicate ? 'POST' : 'PATCH',
      ...(!duplicate ? { data: { title } } : {}),
    })
      .then(async (value) => {
        await upsert(value);
        setEditing(duplicate ? value.localMapId : null);
        setTitle(value.title);
        onChanged();
      })
      .catch((err: unknown) => setError(errorMessage(err)))
      .finally(() => setBusy(false));
  };
  const filtered = maps;
  return (
    <section>
      <div className="trailup-picker__intro">
        {showHeading && <h2>{__('Map library', 'trailup-maps')}</h2>}
        <p>
          {selectionOnly
            ? __(
                'Choose a saved map. You can preview it in Details before choosing.',
                'trailup-maps',
              )
            : __(
                'Maps saved on this site, including routes used in posts and pages. Check where a map is embedded or copy its shortcode to use it elsewhere.',
                'trailup-maps',
              )}
        </p>
      </div>
      {error && (
        <Notice status="error" onRemove={() => setError('')}>
          {error}
        </Notice>
      )}
      <TextControl
        label={__('Search maps', 'trailup-maps')}
        value={query}
        maxLength={120}
        onChange={onQueryChange}
      />
      {loading ? (
        <p role="status">
          <Spinner />
          {__('Loading maps...', 'trailup-maps')}
        </p>
      ) : (
        !filtered.length && (
          <div className="trailup-picker__empty">
            <span className="dashicons dashicons-location-alt" aria-hidden="true" />
            <h3>
              {maps.length
                ? __('No maps match this search.', 'trailup-maps')
                : __('Your map library is empty.', 'trailup-maps')}
            </h3>
            <p>
              {__(
                'Find a TrailUp route, import a GPX file or create a route in the planner. Saved maps will appear here.',
                'trailup-maps',
              )}
            </p>
          </div>
        )
      )}
      <ul className="trailup-picker__results">
        {filtered.map((map) => (
          <MapCard
            key={map.localMapId}
            map={{
              ...map,
              ...(map.source === 'catalog'
                ? {
                    ...metadata[map.routeId],
                    coverPhoto: metadata[map.routeId]?.coverPhoto ?? null,
                  }
                : {}),
              title: map.title,
              id: mapSourceId(map),
            }}
            label={
              map.source === 'collection'
                ? `${map.items.length} ${__('routes', 'trailup-maps')}`
                : map.source === 'publisher'
                  ? __('Own route', 'trailup-maps')
                  : __('TrailUp route', 'trailup-maps')
            }
            onUse={() => onSelect(map)}
            useLabel={chooseLabel ?? __('Use this map', 'trailup-maps')}
            busy={busy}
            footer={
              !selectionOnly && (
                <Button
                  variant="link"
                  disabled={busy}
                  onClick={() => {
                    setBusy(true);
                    setError('');
                    void apiFetch<{ items: Usage[] }>({
                      path: '/trailup/v1/library/' + map.localMapId + '/usage',
                    })
                      .then((value) => setUsage({ id: map.localMapId, items: value.items }))
                      .catch((err: unknown) => setError(errorMessage(err)))
                      .finally(() => setBusy(false));
                  }}
                >
                  {__('Where this map is used', 'trailup-maps')}
                </Button>
              )
            }
          >
            {!selectionOnly && (
              <DropdownMenu
                label={__('Map actions', 'trailup-maps')}
                icon="ellipsis"
                controls={[
                  {
                    title: __('Duplicate local reference', 'trailup-maps'),
                    onClick: () => mutate(map, true),
                    isDisabled: busy,
                  },
                  ...(map.canManage
                    ? [
                        {
                          title: __('Rename local map', 'trailup-maps'),
                          onClick: () => {
                            setEditing(map.localMapId);
                            setTitle(map.title);
                          },
                          isDisabled: busy,
                        },
                      ]
                    : []),
                ]}
              />
            )}
            {editing === map.localMapId && (
              <Modal
                title={__('Rename local map', 'trailup-maps')}
                onRequestClose={() => setEditing(null)}
              >
                <TextControl
                  label={__('Local map title', 'trailup-maps')}
                  value={title}
                  maxLength={120}
                  onChange={setTitle}
                />
                <Button disabled={busy || !title.trim()} onClick={() => mutate(map, false)}>
                  {__('Save local title', 'trailup-maps')}
                </Button>
              </Modal>
            )}
            {usage?.id === map.localMapId && (
              <Modal
                title={__('Where this map is used', 'trailup-maps')}
                onRequestClose={() => setUsage(null)}
              >
                {usage.items.length ? (
                  <ul>
                    {usage.items.map((post) => (
                      <li key={post.id}>
                        <a href={post.editUrl}>{post.title}</a>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p>
                    {__(
                      'No editable posts reference this map. Existing content is indexed when saved.',
                      'trailup-maps',
                    )}
                  </p>
                )}
              </Modal>
            )}
          </MapCard>
        ))}
      </ul>
      <div className="trailup-picker__pagination" aria-label={__('Route pages', 'trailup-maps')}>
        <span>
          {__('Page', 'trailup-maps')} {Math.floor(offset / 50) + 1}
        </span>
        <Button
          variant="secondary"
          disabled={loading || busy || offset === 0}
          onClick={() => onPageChange(Math.max(0, offset - 50))}
        >
          {__('Previous', 'trailup-maps')}
        </Button>
        <Button
          variant="secondary"
          disabled={loading || busy || !hasMore}
          onClick={() => onPageChange(offset + 50)}
        >
          {__('Next', 'trailup-maps')}
        </Button>
      </div>
    </section>
  );
}
