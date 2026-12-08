import {
  BlockControls,
  InspectorControls,
  useBlockProps,
  store as blockEditorStore,
} from '@wordpress/block-editor';
import {
  Button,
  Icon,
  Notice,
  PanelBody,
  Placeholder,
  SelectControl,
  Spinner,
  ToggleControl,
  ToolbarButton,
  ToolbarGroup,
} from '@wordpress/components';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { EditorMapChooser } from '../../components/editor-map-chooser';
import { Modal } from '../../components/modal';
import { RouteMetrics } from '../../components/route-metrics';
import { WidgetPreview } from './preview';
import {
  addPublicMapLink,
  errorMessage,
  mapSourceId,
  mapMetrics,
  type LibraryMap,
} from '../../api/client';
import { __ } from '@wordpress/i18n';
import type { BlockEditProps } from '@wordpress/blocks';
import type { RouteMapAttributes } from './attributes';
import './editor.scss';
import '../../styles/editor.scss';

export default function Edit({
  attributes,
  setAttributes,
  clientId,
  collectionsOnly = false,
}: BlockEditProps<RouteMapAttributes> & { collectionsOnly?: boolean }) {
  const [task, setTask] = useState<
    { kind: 'collection' | 'gpx'; mapId?: string; localMapId?: number } | undefined
  >();
  const [working, setWorking] = useState(false);
  const [guard, setGuard] = useState(false);
  const updateGuard = useCallback((dirty: boolean, busy: boolean): void => {
    setGuard(dirty);
    setWorking(busy);
  }, []);
  const [closing, setClosing] = useState(false);
  const pendingNavigation = useRef<() => void>(() => undefined);
  const requestNavigation = (action: () => void): void => {
    if (working) return;
    if (guard) {
      pendingNavigation.current = action;
      setClosing(true);
    } else action();
  };
  const closePicker = (): void =>
    requestNavigation(() => {
      setPicker(false);
      setTask(undefined);
    });
  const [error, setError] = useState('');
  const [picker, setPicker] = useState(false);
  const [preview, setPreview] = useState(false);
  const [resolving, setResolving] = useState(false);
  const enabled = window.trailupMaps?.serviceEnabled === true;
  const selected = Boolean(attributes.sourceId);
  const sourceLabel =
    attributes.source === 'collection'
      ? __('Route collection', 'trailup-maps')
      : attributes.source === 'publisher'
        ? __('Own route', 'trailup-maps')
        : __('TrailUp route', 'trailup-maps');
  const duplicate = useSelect(
    (select) => {
      if (!attributes.embedId) return false;
      const editor = select(blockEditorStore);
      const first = editor
        .getClientIdsWithDescendants()
        .find((id) => editor.getBlockAttributes(id)?.['embedId'] === attributes.embedId);
      return first !== undefined && first !== clientId;
    },
    [attributes.embedId, clientId],
  );
  useEffect(() => {
    if (!attributes.embedId || duplicate) setAttributes({ embedId: crypto.randomUUID() });
  }, [attributes.embedId, duplicate, setAttributes]);
  const choose = (map: LibraryMap): void => {
    setError('');
    setPicker(false);
    setClosing(false);
    setTask(undefined);
    setGuard(false);
    setWorking(false);
    setResolving(false);
    setAttributes({
      source: map.source,
      sourceId: mapSourceId(map),
      localMapId: map.localMapId,
      title: map.title,
      previewId: map.previewId,
      previewUrl: map.previewUrl,
      previewSrcSet: map.previewSrcSet,
      canonicalUrl: map.canonicalUrl,
      pendingUrl: '',
      metrics: mapMetrics(map),
      collectionItems: map.source === 'collection' ? map.items : [],
    });
  };
  useEffect(() => {
    if (!attributes.pendingUrl || !enabled) {
      setResolving(false);
      return;
    }
    let active = true;
    setResolving(true);
    void addPublicMapLink(attributes.pendingUrl)
      .then((map) => {
        if (active) choose(map);
      })
      .catch((err: unknown) => {
        if (active) setError(errorMessage(err));
      })
      .finally(() => {
        if (active) setResolving(false);
      });
    return () => {
      active = false;
    };
    // Each pasted URL is resolved once; presentation edits do not restart import.
  }, [attributes.pendingUrl]);
  return (
    <div {...useBlockProps({ className: 'trailup-editor' })}>
      <BlockControls>
        <ToolbarGroup>
          <ToolbarButton
            icon="edit"
            label={selected ? __('Replace map', 'trailup-maps') : __('Choose map', 'trailup-maps')}
            onClick={() => {
              setTask(undefined);
              setPicker(true);
            }}
          />
          {selected && (
            <ToolbarButton
              icon="visibility"
              label={__('Preview widget', 'trailup-maps')}
              disabled={!enabled}
              onClick={() => setPreview(true)}
            />
          )}
        </ToolbarGroup>
      </BlockControls>
      <InspectorControls>
        <PanelBody title={__('Additional settings', 'trailup-maps')} initialOpen={false}>
          <SelectControl
            label={__('Language', 'trailup-maps')}
            value={attributes.language}
            options={[
              { label: 'Polski', value: 'pl' },
              { label: 'English', value: 'en' },
            ]}
            onChange={(language) => {
              if (language === 'pl' || language === 'en') setAttributes({ language });
            }}
          />
          <SelectControl
            label={__('Map height', 'trailup-maps')}
            value={String(attributes.height)}
            options={[
              { label: __('Responsive (recommended)', 'trailup-maps'), value: '0' },
              ...['350', '450', '550'].map((value) => ({ label: value + ' px', value })),
            ]}
            onChange={(value) => {
              const height = Number(value);
              if (height === 0 || height === 350 || height === 450 || height === 550)
                setAttributes({ height });
            }}
          />
        </PanelBody>
        <PanelBody title={__('Map appearance', 'trailup-maps')}>
          <SelectControl
            label={__('Map alignment', 'trailup-maps')}
            help={__(
              'Alignment is visible when the map is narrower than the content area.',
              'trailup-maps',
            )}
            value={attributes.alignment ?? 'center'}
            options={[
              { label: __('Left', 'trailup-maps'), value: 'left' },
              { label: __('Center', 'trailup-maps'), value: 'center' },
              { label: __('Right', 'trailup-maps'), value: 'right' },
            ]}
            onChange={(alignment) => {
              if (alignment === 'left' || alignment === 'center' || alignment === 'right')
                setAttributes({ alignment });
            }}
          />
          <ToggleControl
            label={__('Show route title', 'trailup-maps')}
            checked={attributes.showTitle !== false}
            onChange={(showTitle) => setAttributes({ showTitle })}
          />
          <ToggleControl
            label={__('Show route metrics', 'trailup-maps')}
            checked={attributes.showMetrics}
            onChange={(showMetrics) => setAttributes({ showMetrics })}
          />
          <ToggleControl
            label={__('Show elevation profile', 'trailup-maps')}
            checked={attributes.showProfile}
            onChange={(showProfile) => setAttributes({ showProfile })}
          />
          <ToggleControl
            label={__('Add a TrailUp link below the map', 'trailup-maps')}
            checked={attributes.showCaption}
            onChange={(showCaption) => setAttributes({ showCaption })}
          />
        </PanelBody>
      </InspectorControls>
      {error && (
        <Notice status="error" onRemove={() => setError('')}>
          {error}
        </Notice>
      )}
      {selected ? (
        <div className="trailup-editor-card">
          <div className="trailup-editor-summary">
            <span className="trailup-editor-icon" aria-hidden="true">
              <Icon icon="location-alt" size={24} />
            </span>
            <div className="trailup-editor-copy">
              <div className="trailup-editor-source">{sourceLabel}</div>
              <h3 className="trailup-editor-title">
                {attributes.title || __('TrailUp route map', 'trailup-maps')}
              </h3>
              {attributes.source === 'collection' ? (
                <p className="trailup-editor-description">
                  {__('Routes in collection', 'trailup-maps')}:{' '}
                  {attributes.collectionItems?.length ?? 0}
                </p>
              ) : (
                <RouteMetrics {...attributes.metrics} />
              )}
            </div>
          </div>
          <div className="trailup-editor-actions">
            {attributes.source !== 'catalog' && (
              <Button
                variant="primary"
                onClick={() => {
                  setTask({
                    kind: attributes.source === 'collection' ? 'collection' : 'gpx',
                    mapId: attributes.sourceId,
                    localMapId: attributes.localMapId,
                  });
                  setPicker(true);
                }}
              >
                {attributes.source === 'collection'
                  ? __('Edit variants', 'trailup-maps')
                  : __('Edit route', 'trailup-maps')}
              </Button>
            )}
            <Button
              variant="secondary"
              onClick={() => {
                setTask(undefined);
                setPicker(true);
              }}
            >
              {__('Replace map', 'trailup-maps')}
            </Button>
            <Button variant="primary" disabled={!enabled} onClick={() => setPreview(true)}>
              {__('Preview widget', 'trailup-maps')}
            </Button>
          </div>
        </div>
      ) : (
        <Placeholder
          className="trailup-editor-empty"
          icon="location-alt"
          label={
            collectionsOnly
              ? __('TrailUp route collection', 'trailup-maps')
              : __('TrailUp route map', 'trailup-maps')
          }
          instructions={
            collectionsOnly
              ? __(
                  'Choose a saved collection or prepare a new one in the map chooser.',
                  'trailup-maps',
                )
              : __(
                  'Choose a TrailUp route, your own GPX or a collection. The map chooser opens in a separate window.',
                  'trailup-maps',
                )
          }
        >
          {resolving ? (
            <p role="status">
              <Spinner />
              {__('Adding map...', 'trailup-maps')}
            </p>
          ) : (
            <Button
              variant="primary"
              onClick={() => {
                setTask(undefined);
                setPicker(true);
              }}
            >
              {__('Choose map', 'trailup-maps')}
            </Button>
          )}
        </Placeholder>
      )}
      {selected && !enabled && (
        <Notice status="info" isDismissible={false}>
          {__('Enable the TrailUp service to preview this widget.', 'trailup-maps')}
          {window.trailupMaps?.canManageOptions && (
            <p>
              <a href={window.trailupMaps.settingsUrl}>{__('Open settings', 'trailup-maps')}</a>
            </p>
          )}
        </Notice>
      )}
      {picker && (
        <Modal
          size="large"
          className="trailup-editor-picker-modal"
          title={__('Choose a TrailUp map', 'trailup-maps')}
          onRequestClose={closePicker}
        >
          {closing && (
            <Notice status="warning" isDismissible={false}>
              <p>{__('Leave this form? Unsaved changes will be lost.', 'trailup-maps')}</p>
              <Button variant="secondary" onClick={() => setClosing(false)}>
                {__('Keep editing', 'trailup-maps')}
              </Button>
              <Button
                variant="secondary"
                isDestructive
                disabled={working}
                onClick={() => {
                  pendingNavigation.current();
                  setClosing(false);
                  setGuard(false);
                }}
              >
                {__('Discard changes', 'trailup-maps')}
              </Button>
            </Notice>
          )}
          <EditorMapChooser
            task={task}
            initialTab={selected || collectionsOnly ? 'library' : 'catalog'}
            onSelect={choose}
            onGuardChange={updateGuard}
            onRequestBack={requestNavigation}
          />
        </Modal>
      )}
      {preview && enabled && selected && (
        <WidgetPreview attributes={attributes} onClose={() => setPreview(false)} />
      )}
    </div>
  );
}
