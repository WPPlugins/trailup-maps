import { Modal } from '../components/modal';
import { ClassicPicker } from '../components/classic-picker';
import { createRoot, useState } from '@wordpress/element';
import { Button, Notice, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { CatalogPicker } from '../components/catalog-picker';
import { mapShortcode, type LibraryMap } from '../api/client';
import { ConnectionPanel } from '../components/connection-panel';
import { PublisherReport, TechnicalDiagnostics } from '../components/publisher-report';
import '../styles/editor.scss';

function LibraryPage({ view }: { view: 'browse' | 'library' | 'submissions' }) {
  const library = view === 'library';
  const [selected, setSelected] = useState<LibraryMap | null>(null);
  const [copied, setCopied] = useState(false);
  const [copyFailed, setCopyFailed] = useState(false);
  const shortcode = selected ? mapShortcode(selected) : '';
  return (
    <>
      <div className="trailup-admin__heading">
        <h1 className="wp-heading-inline">
          {library
            ? __('Map library', 'trailup-maps')
            : view === 'submissions'
              ? __('Submissions to TrailUp', 'trailup-maps')
              : __('TrailUp maps', 'trailup-maps')}
        </h1>
        {library && (
          <a className="page-title-action" href={window.trailupMaps?.catalogUrl}>
            {__('Add map', 'trailup-maps')}
          </a>
        )}
      </div>
      {view === 'submissions' ? (
        <PublisherReport view="submissions" />
      ) : (
        <CatalogPicker
          mode={library ? 'library' : 'browse'}
          onSelect={(map) => {
            setCopied(false);
            setCopyFailed(false);
            setSelected(map);
          }}
        />
      )}
      {selected && (
        <Modal title={__('Use this map', 'trailup-maps')} onRequestClose={() => setSelected(null)}>
          <h3>{selected.title}</h3>
          <Notice status="success" isDismissible={false}>
            {__('This map is saved in the map library.', 'trailup-maps')}
          </Notice>
          <p>
            {__(
              'In Gutenberg, add a TrailUp map block and choose this map from the map library. In Classic Editor or Elementor, paste the shortcode below.',
              'trailup-maps',
            )}
          </p>
          <TextControl
            label={__('Map shortcode', 'trailup-maps')}
            readOnly
            onChange={() => undefined}
            value={shortcode}
            onFocus={(event) => event.currentTarget.select()}
          />
          <Button
            variant="primary"
            onClick={() => {
              if (!navigator.clipboard) {
                setCopyFailed(true);
                return;
              }
              void navigator.clipboard
                .writeText(shortcode)
                .then(() => setCopied(true))
                .catch(() => setCopyFailed(true));
            }}
          >
            {copied ? __('Copied!', 'trailup-maps') : __('Copy shortcode', 'trailup-maps')}
          </Button>
          <p role="status">
            {copied
              ? __('Shortcode copied to the clipboard.', 'trailup-maps')
              : copyFailed
                ? __(
                    'Automatic copying failed. Select and copy the shortcode manually.',
                    'trailup-maps',
                  )
                : __('You can also select and copy the shortcode manually.', 'trailup-maps')}
          </p>
        </Modal>
      )}
    </>
  );
}
const element = document.getElementById('trailup-library');
if (element)
  createRoot(element).render(
    <LibraryPage
      view={
        element.dataset['view'] === 'library'
          ? 'library'
          : element.dataset['view'] === 'submissions'
            ? 'submissions'
            : 'browse'
      }
    />,
  );

const connectionElement = document.getElementById('trailup-connection');
if (connectionElement) createRoot(connectionElement).render(<ConnectionPanel />);

const classic = document.getElementById('trailup-classic');
if (classic) createRoot(classic).render(<ClassicPicker />);

const diagnosticsElement = document.getElementById('trailup-diagnostics');
if (diagnosticsElement) createRoot(diagnosticsElement).render(<TechnicalDiagnostics />);
