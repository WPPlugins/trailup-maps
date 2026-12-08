import { Button, DropdownMenu, TabPanel } from '@wordpress/components';
import { useCallback, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { LibraryMap } from '../api/client';
import { CatalogPicker } from './catalog-picker';
import { PublisherStudio } from './publisher-studio';
import { CollectionStudio } from './collection-studio';

type Task = {
  kind: 'collection' | 'gpx' | 'planner';
  mapId?: string;
  localMapId?: number;
  copy?: boolean;
};
export function EditorMapChooser({
  onSelect,
  initialTab = 'catalog',
  task,
  onGuardChange,
  onRequestBack,
}: {
  onSelect: (map: LibraryMap) => void;
  initialTab?: 'catalog' | 'library';
  task?: Task;
  onGuardChange: (dirty: boolean, busy: boolean) => void;
  onRequestBack: (action: () => void) => void;
}) {
  const [activeTask, setTask] = useState<Task | undefined>(task);
  const [dirty, setDirty] = useState(false);
  const [busy, setBusy] = useState(false);
  const guard = useCallback(
    (value: boolean, working = false): void => {
      setDirty(value);
      setBusy(working);
      onGuardChange(value, working);
    },
    [onGuardChange],
  );
  if (activeTask)
    return (
      <div className="trailup-editor-workspace">
        <div className="trailup-editor-workspace-actions">
          <Button
            variant="secondary"
            disabled={busy}
            onClick={() =>
              onRequestBack(() => {
                setTask(undefined);
                guard(false);
              })
            }
          >
            {__('Back to map selection', 'trailup-maps')}
          </Button>
          {activeTask.mapId && !activeTask.copy && activeTask.kind === 'collection' && (
            <Button
              variant="secondary"
              disabled={busy || dirty}
              onClick={() => setTask({ ...activeTask, copy: true })}
            >
              {__('Create a copy for this post', 'trailup-maps')}
            </Button>
          )}
        </div>
        {activeTask.kind === 'collection' ? (
          <CollectionStudio
            key={`${activeTask.mapId ?? 'new'}-${Boolean(activeTask.copy)}`}
            onSelect={onSelect}
            initialMapId={activeTask.mapId}
            startNew={!activeTask.mapId}
            copy={activeTask.copy}
            selectionLabel={__('Share map and insert', 'trailup-maps')}
            onDirtyChange={guard}
          />
        ) : (
          <PublisherStudio
            onSelect={onSelect}
            initialMode={activeTask.kind}
            initialMapId={activeTask.mapId}
            selectionLabel={__('Share map and insert', 'trailup-maps')}
            onDirtyChange={guard}
          />
        )}
      </div>
    );
  return (
    <TabPanel
      className="trailup-editor-tabs"
      initialTabName={initialTab}
      tabs={[
        { name: 'catalog', title: __('TrailUp routes', 'trailup-maps') },
        { name: 'library', title: __('Map library', 'trailup-maps') },
      ]}
    >
      {(tab) => (
        <>
          {tab.name === 'library' && (
            <div className="trailup-editor-create-actions">
              <DropdownMenu
                icon="plus"
                label={__('Create map', 'trailup-maps')}
                toggleProps={{
                  children: __('Create map', 'trailup-maps'),
                  variant: 'secondary',
                }}
                controls={[
                  {
                    title: __('Upload a GPX file', 'trailup-maps'),
                    onClick: () => setTask({ kind: 'gpx' }),
                  },
                  {
                    title: __('Plan a route on the map', 'trailup-maps'),
                    onClick: () => setTask({ kind: 'planner' }),
                  },
                  {
                    title: __('Add route variants', 'trailup-maps'),
                    onClick: () => setTask({ kind: 'collection' }),
                  },
                ]}
              />
            </div>
          )}
          <CatalogPicker
            key={tab.name}
            mode="picker"
            catalogOnly={tab.name === 'catalog'}
            libraryOnly={tab.name === 'library'}
            chooseLabel={__('Insert map', 'trailup-maps')}
            onSelect={onSelect}
          />
        </>
      )}
    </TabPanel>
  );
}
