import { Button, Notice, Spinner } from '@wordpress/components';
import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { CSSProperties } from 'react';
import './embed-preview.scss';

type PreviewStyle = CSSProperties & {
  '--preview-map-height': string;
  '--preview-details': string;
  '--preview-mobile-details': string;
};

/** One public player, mounted only when a dialog requests a preview. */
export function EmbedPreview({
  source,
  id,
  title,
  language = document.documentElement.lang.startsWith('pl') ? 'pl' : 'en',
  showTitle = true,
  showMetrics = true,
  showProfile = true,
  height = 0,
  className = '',
}: {
  source: 'catalog' | 'publisher' | 'collection';
  id: string;
  title: string;
  language?: 'pl' | 'en';
  showTitle?: boolean;
  showMetrics?: boolean;
  showProfile?: boolean;
  height?: 0 | 350 | 450 | 550;
  className?: string;
}) {
  const frameRef = useRef<HTMLIFrameElement>(null);
  const panelRef = useRef<HTMLElement>(null);
  const [request, setRequest] = useState(0);
  const [state, setState] = useState<'loading' | 'ready' | 'error'>('loading');
  const instance = useMemo(
    () => crypto.randomUUID(),
    [source, id, language, showTitle, showMetrics, showProfile, request],
  );
  const origin = window.trailupMaps?.previewOrigin ?? 'https://trailup.pl';
  const valid =
    ['catalog', 'publisher', 'collection'].includes(source) &&
    /^[a-f\d]{8}-[a-f\d]{4}-[1-5][a-f\d]{3}-[89ab][a-f\d]{3}-[a-f\d]{12}$/i.test(id);
  const url = `${origin}/embed/${source}/${encodeURIComponent(id)}?${new URLSearchParams({ eid: instance, lang: language, theme: 'light', metrics: showMetrics ? '1' : '0', profile: showProfile ? '1' : '0', heading: showTitle ? '1' : '0' })}`;
  const style: PreviewStyle = {
    '--preview-map-height': height ? `${height}px` : 'clamp(300px, 40cqw, 380px)',
    '--preview-details': `${(source === 'collection' ? 64 : 0) + (showTitle ? 60 : 44) + (showMetrics ? 64 : 0)}px`,
    '--preview-mobile-details': `${(showMetrics ? 32 : 0) + (source === 'collection' ? 64 : 0) + (showProfile ? 96 : 0)}px`,
  };
  useEffect(() => {
    const frame = frameRef.current;
    const view = frame?.ownerDocument.defaultView;
    if (!valid || !frame || !view) return;
    setState('loading');
    const message = (event: MessageEvent<unknown>): void => {
      if (
        event.origin !== origin ||
        event.source !== frame.contentWindow ||
        typeof event.data !== 'object' ||
        event.data === null
      )
        return;
      const data = event.data as Record<string, unknown>;
      if (data['embedId'] !== instance) return;
      if (data['type'] === 'trailup:map-ready' || data['type'] === 'trailup:map-static')
        setState('ready');
      if (data['type'] === 'trailup:map-error' || data['type'] === 'trailup:map-unavailable')
        setState('error');
    };
    const timer = view.setTimeout(
      () => setState((value) => (value === 'ready' ? value : 'error')),
      20000,
    );
    view.addEventListener('message', message);
    return () => {
      view.clearTimeout(timer);
      view.removeEventListener('message', message);
    };
  }, [instance, origin, valid]);
  if (!valid)
    return (
      <Notice status="warning" isDismissible={false}>
        {__('This route map is unavailable.', 'trailup-maps')}
      </Notice>
    );
  return (
    <section
      ref={panelRef}
      tabIndex={-1}
      className={['trailup-embed-preview', className].filter(Boolean).join(' ')}
      style={style}
      aria-label={__('Route map', 'trailup-maps')}
      data-state={state}
    >
      <div className="trailup-embed-preview-canvas">
        <iframe
          key={instance}
          ref={frameRef}
          src={url}
          title={title}
          sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-downloads"
          referrerPolicy="no-referrer"
          allow="fullscreen"
          allowFullScreen
          onError={() => setState('error')}
        />
        {state === 'loading' && (
          <div className="trailup-embed-preview-overlay" role="status">
            <Spinner />
            <span className="screen-reader-text">{__('Loading map...', 'trailup-maps')}</span>
          </div>
        )}
        {state === 'error' && (
          <div className="trailup-embed-preview-overlay">
            <Notice status="warning" isDismissible={false}>
              {__('The interactive map is unavailable. Try loading it again.', 'trailup-maps')}
            </Notice>
            <Button
              variant="secondary"
              onClick={() => {
                panelRef.current?.focus();
                setRequest((value) => value + 1);
              }}
            >
              {__('Try again', 'trailup-maps')}
            </Button>
          </div>
        )}
      </div>
    </section>
  );
}
