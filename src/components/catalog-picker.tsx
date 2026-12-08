import { MapCard } from './map-card';
import { LocalLibrary } from './local-library';
import { CollectionStudio } from './collection-studio';
import { PublisherStudio } from './publisher-studio';
import { useEffect, useState } from '@wordpress/element';
import {
  Button,
  Notice,
  SelectControl,
  Spinner,
  TextControl,
  TabPanel,
} from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import {
  searchCatalog,
  addPublicMapLink,
  addCatalogMap,
  listLibrary,
  errorMessage,
  type LibraryMap,
} from '../api/client';
import type { CatalogSearchDto } from '../api/generated';
import { libraryStore } from '../state/library';

export function CatalogPicker({
  onSelect,
  allowCollections = true,
  collectionsOnly = false,
  catalogOnly = false,
  libraryOnly = false,
  chooseLabel,
  initialTabName,
  mode = 'picker',
}: {
  onSelect: (map: LibraryMap) => void;
  allowCollections?: boolean;
  collectionsOnly?: boolean;
  catalogOnly?: boolean;
  libraryOnly?: boolean;
  chooseLabel?: string;
  initialTabName?: string;
  mode?: 'picker' | 'browse' | 'library';
}) {
  const [activeTab, setActiveTab] = useState(
    initialTabName ??
      (libraryOnly
        ? 'library'
        : mode === 'library'
          ? 'library'
          : collectionsOnly
            ? 'collections'
            : 'catalog'),
  );
  const [query, setQuery] = useState('');
  const [region, setRegion] = useState('');
  const [difficulty, setDifficulty] = useState<'' | 'easy' | 'moderate' | 'hard'>('');
  const [maxDurationMin, setDuration] = useState<'' | '120' | '240' | '360'>('');
  const [offset, setOffset] = useState(0);
  const [url, setUrl] = useState('');
  const [result, setResult] = useState<CatalogSearchDto>({
    items: [],
    limit: 12,
    offset: 0,
    hasMore: false,
  });
  const [loading, setLoading] = useState(false);
  const [libraryLoading, setLibraryLoading] = useState(true);
  const [libraryQuery, setLibraryQuery] = useState('');
  const [libraryOffset, setLibraryOffset] = useState(0);
  const [libraryHasMore, setLibraryHasMore] = useState(false);
  const [libraryRequest, setLibraryRequest] = useState(0);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const maps = useSelect((select) => select(libraryStore).getMaps(), []);
  const { receive, upsert } = useDispatch(libraryStore);
  const enabled = window.trailupMaps?.serviceEnabled === true;
  useEffect(() => {
    if (!enabled || activeTab !== 'catalog') return;
    const controller = new AbortController();
    setLoading(true);
    const timer = setTimeout(() => {
      setError('');
      void searchCatalog({ query, region, difficulty, maxDurationMin, offset }, controller.signal)
        .then(setResult)
        .catch((err: unknown) => {
          if (!controller.signal.aborted) setError(errorMessage(err));
        })
        .finally(() => {
          if (!controller.signal.aborted) setLoading(false);
        });
    }, 300);
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [query, region, difficulty, maxDurationMin, offset, enabled, activeTab]);
  const librarySource = collectionsOnly ? 'collection' : allowCollections ? '' : 'routes';
  const libraryActive = libraryOnly || mode === 'library' || activeTab === 'library';
  useEffect(() => {
    if (!libraryActive) return;
    const controller = new AbortController();
    setLibraryLoading(true);
    const timer = setTimeout(() => {
      void listLibrary(libraryQuery, libraryOffset, librarySource, controller.signal)
        .then((data) => {
          if (controller.signal.aborted) return;
          void receive(data.items);
          setLibraryHasMore(data.hasMore);
        })
        .catch((err: unknown) => {
          if (!controller.signal.aborted) setError(errorMessage(err));
        })
        .finally(() => {
          if (!controller.signal.aborted) setLibraryLoading(false);
        });
    }, 200);
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [libraryActive, libraryQuery, libraryOffset, librarySource, libraryRequest, receive]);
  const library = (
    <LocalLibrary
      maps={maps}
      loading={libraryLoading}
      onSelect={onSelect}
      showHeading={mode !== 'library'}
      selectionOnly={mode === 'picker'}
      chooseLabel={chooseLabel}
      query={libraryQuery}
      onQueryChange={(value) => {
        setLibraryQuery(value);
        setLibraryOffset(0);
      }}
      offset={libraryOffset}
      hasMore={libraryHasMore}
      onPageChange={setLibraryOffset}
      onChanged={() => setLibraryRequest((value) => value + 1)}
    />
  );
  const choose = async (routeId: string): Promise<void> => {
    setSaving(true);
    setError('');
    try {
      const map = await addCatalogMap(routeId);
      await upsert(map);
      onSelect(map);
    } catch (err: unknown) {
      setError(errorMessage(err));
    } finally {
      setSaving(false);
    }
  };
  const linkForm = () => (
    <div className="trailup-picker__link-form">
      <TextControl
        label={__('Public TrailUp route link', 'trailup-maps')}
        value={url}
        onChange={setUrl}
        placeholder="https://trailup.pl/trasy/..."
      />
      <Button
        variant="primary"
        disabled={saving || !url}
        onClick={() => {
          setSaving(true);
          setError('');
          void addPublicMapLink(url)
            .then(async (map) => {
              await upsert(map);
              onSelect(map);
            })
            .catch((err: unknown) => setError(errorMessage(err)))
            .finally(() => setSaving(false));
        }}
      >
        {__('Use this map', 'trailup-maps')}
      </Button>
    </div>
  );
  const renderTab = (tab: { name: string }) =>
    tab.name === 'collections' ? (
      <CollectionStudio onSelect={onSelect} />
    ) : tab.name === 'own' ? (
      <PublisherStudio onSelect={onSelect} />
    ) : tab.name === 'catalog' ? (
      <>
        <div className="trailup-picker__intro">
          <h2>{__('Find a TrailUp route', 'trailup-maps')}</h2>
          <p>
            {mode === 'picker'
              ? __(
                  'Choose a route. Open Details to explore the route and map, then choose Use this map to confirm your selection. No TrailUp account is required.',
                  'trailup-maps',
                )
              : __(
                  'Find a route for your post. Open Details to explore the route and map, then choose Use this map to get a shortcode. No TrailUp account is required.',
                  'trailup-maps',
                )}
          </p>
        </div>
        {(mode === 'browse' || catalogOnly) && (
          <details className="trailup-picker__link">
            <summary>{__('Already have a TrailUp link?', 'trailup-maps')}</summary>
            {linkForm()}
          </details>
        )}
        <div className="trailup-picker__filters">
          <TextControl
            label={__('Route name', 'trailup-maps')}
            placeholder={__('Search by route name', 'trailup-maps')}
            value={query}
            onChange={(value) => {
              setOffset(0);
              setQuery(value);
            }}
          />
          <TextControl
            label={__('Region', 'trailup-maps')}
            placeholder={__('e.g. tatry', 'trailup-maps')}
            value={region}
            onChange={(value) => {
              setOffset(0);
              setRegion(value);
            }}
          />
          <SelectControl
            label={__('Difficulty', 'trailup-maps')}
            value={difficulty}
            options={[
              { label: __('Any', 'trailup-maps'), value: '' },
              { label: __('Easy', 'trailup-maps'), value: 'easy' },
              { label: __('Moderate', 'trailup-maps'), value: 'moderate' },
              { label: __('Hard', 'trailup-maps'), value: 'hard' },
            ]}
            onChange={(value) => {
              setOffset(0);
              setDifficulty(value);
            }}
          />
          <SelectControl
            label={__('Maximum duration', 'trailup-maps')}
            value={maxDurationMin}
            options={[
              { label: __('Any', 'trailup-maps'), value: '' },
              { label: '2 h', value: '120' },
              { label: '4 h', value: '240' },
              { label: '6 h', value: '360' },
            ]}
            onChange={(value) => {
              setOffset(0);
              setDuration(value);
            }}
          />
        </div>
        {loading ? (
          <p className="trailup-picker__loading" role="status">
            <Spinner />
            {__('Loading routes...', 'trailup-maps')}
          </p>
        ) : (
          <>
            <ul className="trailup-picker__results">
              {result.items.map((route) => (
                <MapCard
                  key={route.routeId}
                  map={{ ...route, source: 'catalog', id: route.routeId }}
                  label={__('TrailUp route', 'trailup-maps')}
                  onUse={() => void choose(route.routeId)}
                  useLabel={
                    saving
                      ? __('Saving map...', 'trailup-maps')
                      : (chooseLabel ?? __('Use this map', 'trailup-maps'))
                  }
                  busy={saving}
                />
              ))}
            </ul>
            {!result.items.length && (
              <p>{__('No published routes match these filters.', 'trailup-maps')}</p>
            )}
            <div
              className="trailup-picker__pagination"
              aria-label={__('Route pages', 'trailup-maps')}
            >
              <span>
                {__('Page', 'trailup-maps')} {Math.floor(offset / 12) + 1}
              </span>
              <Button
                variant="secondary"
                disabled={offset === 0 || saving}
                onClick={() => setOffset(Math.max(0, offset - 12))}
              >
                {__('Previous', 'trailup-maps')}
              </Button>
              <Button
                variant="secondary"
                disabled={!result.hasMore || saving}
                onClick={() => setOffset(offset + 12)}
              >
                {__('Next', 'trailup-maps')}
              </Button>
            </div>
          </>
        )}
      </>
    ) : tab.name === 'library' ? (
      library
    ) : (
      linkForm()
    );
  if (!enabled && !libraryOnly && mode !== 'library')
    return (
      <Notice status="info" isDismissible={false}>
        {__(
          'Enable the TrailUp service to browse public routes. No TrailUp account is required.',
          'trailup-maps',
        )}
        {window.trailupMaps?.canManageOptions && (
          <p>
            <a href={window.trailupMaps.settingsUrl}>{__('Open settings', 'trailup-maps')}</a>
          </p>
        )}
      </Notice>
    );
  return (
    <div className="trailup-picker">
      {error && (
        <Notice status="error" onRemove={() => setError('')}>
          {error}
        </Notice>
      )}
      {mode === 'library' || libraryOnly ? (
        library
      ) : catalogOnly ? (
        renderTab({ name: 'catalog' })
      ) : (
        <TabPanel
          onSelect={setActiveTab}
          initialTabName={initialTabName ?? (collectionsOnly ? 'collections' : 'catalog')}
          className="trailup-picker__tabs"
          tabs={[
            ...(!collectionsOnly
              ? [{ name: 'catalog', title: __('Find a TrailUp route', 'trailup-maps') }]
              : []),
            ...(mode === 'picker'
              ? [{ name: 'library', title: __('Map library', 'trailup-maps') }]
              : []),
            ...(!collectionsOnly
              ? [
                  ...(mode === 'picker'
                    ? [{ name: 'link', title: __('Paste a TrailUp link', 'trailup-maps') }]
                    : []),
                  { name: 'own', title: __('Add your own route', 'trailup-maps') },
                ]
              : []),
            ...(allowCollections
              ? [{ name: 'collections', title: __('Multiple routes on one map', 'trailup-maps') }]
              : []),
          ]}
        >
          {renderTab}
        </TabPanel>
      )}
    </div>
  );
}
