const TIMEOUT_MS = 15_000;
const UUID = /^[a-f\d]{8}-[a-f\d]{4}-[1-5][a-f\d]{3}-[89ab][a-f\d]{3}-[a-f\d]{12}$/i;
type Camera = { center: [number, number]; zoom: number; bearing: number; pitch: number };
type Entry = {
  element: HTMLElement;
  url: URL;
  id: string;
  frame: HTMLIFrameElement | null;
  timer: ReturnType<typeof setTimeout> | null;
  near: boolean;
  paused: boolean;
  camera?: Camera;
};

function record(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function camera(value: unknown): Camera | undefined {
  if (!record(value)) return undefined;
  const center = value['center'];
  const zoom = value['zoom'];
  const bearing = value['bearing'];
  const pitch = value['pitch'];
  if (
    !Array.isArray(center) ||
    center.length !== 2 ||
    !center.every((point: unknown) => typeof point === 'number' && Number.isFinite(point)) ||
    Math.abs(Number(center[0])) > 180 ||
    Math.abs(Number(center[1])) > 90 ||
    typeof zoom !== 'number' ||
    !Number.isFinite(zoom) ||
    zoom < 0 ||
    zoom > 24 ||
    typeof bearing !== 'number' ||
    !Number.isFinite(bearing) ||
    Math.abs(bearing) > 360 ||
    typeof pitch !== 'number' ||
    !Number.isFinite(pitch) ||
    pitch < 0 ||
    pitch > 85
  )
    return undefined;
  return { center: [Number(center[0]), Number(center[1])], zoom, bearing, pitch };
}

/** One coordinator per article. No API, persistent storage or analytics. */
export function initializeEmbeds(root: Document = document): () => void {
  const entries: Entry[] = [];
  let observer: IntersectionObserver | undefined;
  let loading: Entry | null = null;
  let scheduled = 0;
  let disposed = false;

  for (const element of root.querySelectorAll<HTMLElement>('[data-trailup-src]')) {
    const raw = element.dataset['trailupSrc'];
    const id = element.dataset['trailupEid'];
    if (!raw || !id || !UUID.test(id)) continue;
    try {
      const url = new URL(raw);
      const local = ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname);
      const approved =
        url.origin === 'https://trailup.pl' ||
        (local && url.origin === element.dataset['trailupOrigin']);
      if (
        !approved ||
        !['https:', ...(local ? ['http:'] : [])].includes(url.protocol) ||
        url.username ||
        url.password ||
        !/^\/embed\/(?:catalog|publisher|collection)\/[a-f\d-]+$/.test(url.pathname)
      )
        continue;
      entries.push({
        element,
        url,
        id,
        frame: null,
        timer: null,
        near: false,
        paused: false,
      });
    } catch {
      element.dataset['state'] = 'error';
    }
  }
  const visible = (entry: Entry): boolean => {
    const rect = entry.element.getBoundingClientRect();
    return rect.bottom > 0 && rect.top < window.innerHeight;
  };
  const clearTimer = (entry: Entry): void => {
    if (entry.timer !== null) clearTimeout(entry.timer);
    entry.timer = null;
  };
  const send = (entry: Entry, type: string): void => {
    entry.frame?.contentWindow?.postMessage(
      { type, embedId: entry.id, camera: entry.camera },
      entry.url.origin,
    );
  };
  const release = (entry: Entry): void => {
    clearTimer(entry);
    if (loading === entry) loading = null;
  };
  const remove = (entry: Entry): void => {
    release(entry);
    entry.frame?.remove();
    entry.frame = null;
  };
  const pump = (): void => {
    if (disposed || loading) return;
    const next = entries
      .filter(
        (entry) =>
          entry.near &&
          !entry.frame &&
          !['error', 'unavailable', 'static'].includes(entry.element.dataset['state'] || ''),
      )
      .sort(
        (a, b) =>
          Number(visible(b)) - Number(visible(a)) ||
          Math.abs(a.element.getBoundingClientRect().top) -
            Math.abs(b.element.getBoundingClientRect().top),
      )[0];
    if (next) {
      const live = entries.filter((entry) => entry.frame);
      if (live.length >= 2) {
        const distance = (entry: Entry): number =>
          Math.abs(entry.element.getBoundingClientRect().top);
        const victim = live
          .filter((entry) => !visible(entry) && entry !== loading)
          .sort((a, b) => distance(b) - distance(a))[0];
        if (!victim || (!visible(next) && distance(victim) <= distance(next))) return;
        remove(victim);
        pending(victim);
      }
      mount(next);
    }
  };
  const notice = (entry: Entry, failed: boolean): void => {
    const previous = entry.element.querySelector<HTMLElement>('.trailup-map-notice');
    if (!failed && previous?.dataset['kind'] === 'loading') return;
    previous?.remove();
    const shell = entry.element.querySelector('.trailup-map__canvas');
    if (!shell) return;
    const english = root.documentElement.lang.startsWith('en');
    const panel = root.createElement('div');
    panel.className = 'trailup-map-notice';
    panel.dataset['kind'] = failed ? 'error' : 'loading';
    const text = root.createElement('p');
    text.setAttribute('role', 'status');
    text.textContent = failed
      ? entry.element.dataset['trailupError'] ||
        (english ? 'The map could not be loaded.' : 'Nie udało się wczytać mapy.')
      : entry.element.dataset['trailupLoading'] || (english ? 'Loading map' : 'Wczytywanie mapy');
    panel.append(text);
    if (failed) {
      const retry = root.createElement('button');
      retry.type = 'button';
      retry.className = 'trailup-map-retry';
      retry.textContent =
        entry.element.dataset['trailupRetry'] || (english ? 'Try again' : 'Spróbuj ponownie');
      retry.onclick = () => {
        pending(entry);
        entry.near = true;
        pump();
      };
      panel.append(retry);
    }
    shell.append(panel);
  };
  const pending = (entry: Entry): void => {
    entry.element.dataset['state'] = 'pending';
    notice(entry, false);
  };
  const fail = (entry: Entry): void => {
    entry.element.dataset['state'] = 'error';
    remove(entry);
    notice(entry, true);
    pump();
  };
  const mount = (entry: Entry): void => {
    const canvas = entry.element.querySelector<HTMLElement>('.trailup-map__canvas');
    if (!canvas) {
      entry.element.dataset['state'] = 'error';
      pump();
      return;
    }
    const frame = root.createElement('iframe');
    frame.title = entry.element.dataset['trailupTitle'] || 'TrailUp map';
    // Hidden cross-origin frames can stop animation frames and never signal readiness.
    // Keep the renderer visible under the loading surface until its first real frame.
    frame.style.cssText =
      'position:absolute;inset:0;width:100%;height:100%;border:0;visibility:visible';
    frame.referrerPolicy = 'no-referrer';
    frame.allow = 'fullscreen';
    frame.setAttribute(
      'sandbox',
      'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox',
    );
    frame.loading = 'eager';
    entry.frame = frame;
    entry.paused = false;
    entry.element.dataset['state'] = 'loading';
    notice(entry, false);
    const timeout = (): void => {
      clearTimer(entry);
      entry.timer = setTimeout(() => fail(entry), TIMEOUT_MS);
    };
    loading = entry;
    timeout();
    frame.addEventListener('error', () => fail(entry), { once: true });
    frame.src = entry.url.href;
    canvas.append(frame);
  };
  const reconcile = (): void => {
    scheduled = 0;
    if (!observer) {
      const margin = window.innerWidth < 768 ? 300 : 600;
      for (const entry of entries) {
        const rect = entry.element.getBoundingClientRect();
        entry.near = rect.bottom > -margin && rect.top < window.innerHeight + margin;
      }
    }
    const live = entries.filter((entry) => entry.frame);
    for (const entry of live) {
      const paused = root.hidden || !visible(entry);
      if (paused !== entry.paused && entry.element.dataset['state'] === 'ready') {
        send(entry, paused ? 'trailup:pause' : 'trailup:resume');
        entry.paused = paused;
      }
    }
    pump();
  };
  const schedule = (): void => {
    if (!scheduled) scheduled = window.requestAnimationFrame(reconcile);
  };
  const onMessage = (event: MessageEvent<unknown>): void => {
    const entry = entries.find(
      (candidate) => candidate.frame && candidate.frame.contentWindow === event.source,
    );
    if (
      !entry ||
      event.origin !== entry.url.origin ||
      !record(event.data) ||
      event.data['embedId'] !== entry.id
    )
      return;
    switch (event.data['type']) {
      case 'trailup:map-ready':
        if (entry.element.dataset['state'] !== 'loading') return;
        release(entry);
        entry.element.querySelector('.trailup-map-notice')?.remove();
        entry.element.dataset['state'] = 'ready';
        if (entry.frame) entry.frame.style.visibility = 'visible';
        send(entry, 'trailup:resume');
        reconcile();
        break;
      case 'trailup:map-unavailable': {
        entry.element.querySelector('.trailup-map__preview')?.remove();
        entry.element.querySelector('.trailup-map__metrics')?.remove();
        const label = entry.element.querySelector<HTMLElement>('.trailup-map__fallback-label');
        if (label) {
          label.textContent = entry.element.dataset['trailupUnavailable'] || 'Route unavailable';
          label.hidden = false;
          label.setAttribute('role', 'status');
        }
        entry.element.querySelector('.trailup-map-notice')?.remove();
        entry.element.dataset['state'] = 'unavailable';
        remove(entry);
        pump();
        break;
      }
      case 'trailup:map-static':
        entry.element.querySelector('.trailup-map-notice')?.remove();
        entry.element.dataset['state'] = 'static';
        remove(entry);
        pump();
        break;
      case 'trailup:map-error':
        fail(entry);
        break;
      case 'trailup:camera':
        entry.camera = camera(event.data['camera']);
        break;
    }
  };
  for (const entry of entries) {
    entry.element.dataset['trailupManaged'] = '1';
    pending(entry);
  }
  window.addEventListener('message', onMessage);
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', schedule, { passive: true });
  root.addEventListener('visibilitychange', schedule);
  if (typeof window.IntersectionObserver === 'function') {
    observer = new IntersectionObserver(
      (updates) => {
        for (const update of updates) {
          const entry = entries.find((candidate) => candidate.element === update.target);
          if (entry) entry.near = update.isIntersecting;
        }
        pump();
        schedule();
      },
      { rootMargin: window.innerWidth < 768 ? '300px 0px' : '600px 0px' },
    );
    for (const entry of entries) {
      observer.observe(entry.element);
      if (visible(entry)) entry.near = true;
    }
    pump();
  } else {
    reconcile();
  }
  return (): void => {
    disposed = true;
    observer?.disconnect();
    if (scheduled) window.cancelAnimationFrame(scheduled);
    window.removeEventListener('message', onMessage);
    window.removeEventListener('scroll', schedule);
    window.removeEventListener('resize', schedule);
    root.removeEventListener('visibilitychange', schedule);
    for (const entry of entries) {
      remove(entry);
      entry.element.querySelector('.trailup-map-notice')?.remove();
      delete entry.element.dataset['trailupManaged'];
    }
  };
}
