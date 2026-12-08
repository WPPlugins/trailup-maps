import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Modal } from '../../components/modal';
import { EmbedPreview } from '../../components/embed-preview';
import type { RouteMapAttributes } from './attributes';

export function WidgetPreview({
  attributes,
  onClose,
}: {
  attributes: RouteMapAttributes;
  onClose: () => void;
}) {
  const [mobile, setMobile] = useState(false);
  const query = new URLSearchParams({ from: 'blog' });
  if (attributes.source === 'catalog') query.set('routeId', attributes.sourceId);
  else {
    query.set('mapSource', attributes.source);
    query.set('mapId', attributes.sourceId);
  }
  const planner = `${window.trailupMaps?.previewOrigin ?? 'https://trailup.pl'}/planer?${query}`;
  return (
    <Modal
      size="large"
      className="trailup-editor-preview-modal"
      title={__('Widget preview', 'trailup-maps')}
      onRequestClose={onClose}
    >
      <div className="trailup-editor-preview-tools">
        <p>
          {__(
            'This is the widget readers will see. Its layout adapts to the width of your article.',
            'trailup-maps',
          )}
        </p>
        <div
          className="trailup-editor-preview-devices"
          role="group"
          aria-label={__('Preview size', 'trailup-maps')}
        >
          <Button variant="secondary" isPressed={!mobile} onClick={() => setMobile(false)}>
            {__('Desktop', 'trailup-maps')}
          </Button>
          <Button variant="secondary" isPressed={mobile} onClick={() => setMobile(true)}>
            {__('Phone', 'trailup-maps')}
          </Button>
        </div>
      </div>
      <div
        data-alignment={attributes.alignment ?? 'center'}
        className={['trailup-editor-preview-stage', mobile ? 'is-mobile' : '']
          .filter(Boolean)
          .join(' ')}
      >
        <EmbedPreview
          source={attributes.source}
          id={attributes.sourceId}
          title={attributes.title || __('TrailUp route map', 'trailup-maps')}
          language={attributes.language}
          showTitle={attributes.showTitle !== false}
          showMetrics={attributes.showMetrics}
          showProfile={attributes.showProfile}
          height={attributes.height}
        />
        {attributes.showCaption && (
          <p className="trailup-editor-preview-caption">
            <a
              href={planner}
              target="_blank"
              rel="nofollow noopener"
            >{`${attributes.source === 'collection' ? __('Map:', 'trailup-maps') : __('Route:', 'trailup-maps')} ${attributes.title} | trailup.pl`}</a>
          </p>
        )}
      </div>
    </Modal>
  );
}
