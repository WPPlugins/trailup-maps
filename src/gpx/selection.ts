import { __ } from '@wordpress/i18n';
export type GpxSelection = {
  tracks: { name: string; segments: Element[][]; points: number }[];
  points: number;
};
const children = (element: Element, name: string): Element[] =>
  Array.from(element.children).filter((child) => child.localName === name);
export function inspectGpx(xml: string): GpxSelection {
  if (/<!\s*(?:DOCTYPE|ENTITY)/i.test(xml))
    throw new Error(__('GPX entities and external declarations are not allowed.', 'trailup-maps'));
  const doc = new DOMParser().parseFromString(xml, 'application/xml');
  if (doc.getElementsByTagName('parsererror').length || doc.documentElement.localName !== 'gpx')
    throw new Error(__('Choose a valid GPX file.', 'trailup-maps'));
  let points = 0;
  const tracks = Array.from(doc.documentElement.children)
    .filter((child) => ['trk', 'rte'].includes(child.localName))
    .map((track, index) => {
      const segments =
        track.localName === 'trk'
          ? children(track, 'trkseg').map((segment) => children(segment, 'trkpt'))
          : [children(track, 'rtept')];
      const count = segments.reduce((total, segment) => total + segment.length, 0);
      points += count;
      return {
        name:
          children(track, 'name')[0]?.textContent?.trim() ||
          `${__('Track', 'trailup-maps')} ${index + 1}`,
        segments,
        points: count,
      };
    })
    .filter((track) => track.points >= 2);
  if (points > 100000)
    throw new Error(__('GPX may contain at most 100000 points.', 'trailup-maps'));
  if (!tracks.length)
    throw new Error(
      __('GPX must contain a track or route with at least two points.', 'trailup-maps'),
    );
  return { tracks, points };
}
export function prepareGpx(
  input: GpxSelection,
  selected: number[],
  first: number,
  last: number,
): string {
  if (
    !selected.length ||
    first < 1 ||
    last < first ||
    !Number.isInteger(first) ||
    !Number.isInteger(last)
  )
    throw new Error(__('Choose tracks and a valid point range.', 'trailup-maps'));
  const ns = 'http://www.topografix.com/GPX/1/1'; // NOSONAR This is the GPX XML namespace identifier, never a network request; changing it to HTTPS breaks GPX namespace identity.
  const doc = document.implementation.createDocument(ns, 'gpx');
  doc.documentElement.setAttribute('version', '1.1');
  doc.documentElement.setAttribute('creator', 'TrailUp');
  let position = 0,
    retained = 0;
  for (const [index, track] of input.tracks.entries()) {
    if (!selected.includes(index)) continue;
    const output = doc.createElementNS(ns, 'trk'),
      name = doc.createElementNS(ns, 'name');
    name.textContent = track.name;
    output.append(name);
    for (const segment of track.segments) {
      const points = segment.filter(() => {
        position += 1;
        return position >= first && position <= last;
      });
      if (points.length < 2) continue;
      const line = doc.createElementNS(ns, 'trkseg');
      for (const source of points) {
        const point = doc.createElementNS(ns, 'trkpt');
        point.setAttribute('lat', source.getAttribute('lat') ?? '');
        point.setAttribute('lon', source.getAttribute('lon') ?? '');
        const value = children(source, 'ele')[0]?.textContent;
        if (value !== undefined) {
          const elevation = doc.createElementNS(ns, 'ele');
          elevation.textContent = value;
          point.append(elevation);
        }
        line.append(point);
        retained += 1;
      }
      output.append(line);
    }
    if (children(output, 'trkseg').length) doc.documentElement.append(output);
  }
  if (!retained) throw new Error(__('Keep at least two points in one segment.', 'trailup-maps'));
  return new XMLSerializer().serializeToString(doc);
}
