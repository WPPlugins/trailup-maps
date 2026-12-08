import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import type {
  CatalogMapDto,
  CatalogSearchDto,
  CatalogSummaryDto,
  PublisherMapDto,
  CollectionManifestDto,
} from './generated';

export type LibraryMap = (CatalogMapDto | PublisherMapDto | CollectionManifestDto) & {
  localMapId: number;
  canManage?: boolean;
  authorId: number;
  previewId: number;
  previewUrl: string;
  previewSrcSet: string;
};
export type CatalogFilters = {
  query: string;
  region: string;
  difficulty: string;
  maxDurationMin: string;
  offset: number;
};
export function searchCatalog(
  filters: CatalogFilters,
  signal?: AbortSignal,
): Promise<CatalogSearchDto> {
  const params = new URLSearchParams();
  for (const [key, value] of Object.entries(filters))
    if (value !== '') params.set(key, String(value));
  return apiFetch<CatalogSearchDto>({ path: `/trailup/v1/catalog?${params}`, signal });
}
export function addCatalogMap(routeId: string): Promise<LibraryMap> {
  return apiFetch({ path: '/trailup/v1/library', method: 'POST', data: { routeId } });
}
export type LibraryPage = {
  items: LibraryMap[];
  limit: number;
  offset: number;
  total: number;
  hasMore: boolean;
};
export function listLibrary(
  query = '',
  offset = 0,
  source = '',
  signal?: AbortSignal,
): Promise<LibraryPage> {
  return apiFetch({
    path:
      '/trailup/v1/library?' +
      new URLSearchParams({ query, offset: String(offset), limit: '50', source }),
    signal,
  });
}
export function mapShortcode(map: LibraryMap, embedId?: string): string {
  return `[trailup_map source="${map.source}" id="${mapSourceId(map)}" local_id="${map.localMapId}"${embedId ? ` eid="${embedId}"` : ''}]`;
}
export function errorMessage(error: unknown): string {
  return typeof error === 'object' &&
    error !== null &&
    'message' in error &&
    typeof error.message === 'string'
    ? error.message
    : __('TrailUp is temporarily unavailable.', 'trailup-maps');
}

export function mapSourceId(map: LibraryMap): string {
  return map.source === 'catalog' ? map.routeId : map.mapId;
}

export function mapMetrics(map: LibraryMap): {
  distanceM?: number;
  durationMin?: number;
  ascentM?: number | null;
  descentM?: number | null;
} {
  return map.source === 'collection'
    ? {}
    : {
        distanceM: map.distanceM,
        durationMin: map.durationMin,
        ascentM: map.ascentM,
        descentM: map.descentM,
      };
}

export function addPublicMapLink(url: string): Promise<LibraryMap> {
  return apiFetch({ path: '/trailup/v1/library/resolve', method: 'POST', data: { url } });
}

export function readCatalogMap(id: string, signal?: AbortSignal): Promise<CatalogMapDto> {
  return apiFetch({ path: '/trailup/v1/catalog/' + encodeURIComponent(id), signal });
}
export function readCatalogMetadata(
  ids: string[],
  signal?: AbortSignal,
): Promise<{ items: CatalogSummaryDto[] }> {
  return apiFetch({
    path: '/trailup/v1/catalog/maps?' + new URLSearchParams({ ids: ids.join(',') }),
    signal,
  });
}
/** Resolve public photo/link URLs without allowing executable URL schemes. */
export function publicUrl(value: string | null | undefined): string {
  if (!value) return '';
  try {
    const url = new URL(value, window.trailupMaps?.previewOrigin ?? 'https://trailup.pl');
    return ['http:', 'https:'].includes(url.protocol) && !url.username && !url.password
      ? url.href
      : '';
  } catch {
    return '';
  }
}
