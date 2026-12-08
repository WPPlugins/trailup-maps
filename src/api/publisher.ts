import apiFetch from '@wordpress/api-fetch';
import type { PublisherImportDto, PublisherDraftDto, PublisherLibraryDto } from './generated';
import type { LibraryMap } from './client';
export type ConnectionState = {
  connected: boolean;
  needsReconnect?: boolean;
  pending?: boolean;
  userCode?: string;
  verificationUrl?: string;
  expiresAt?: number;
  interval?: number;
};
export type PrivateDraft = PublisherDraftDto & { previewDataUrl: string };
export function connectionStatus(): Promise<ConnectionState> {
  return apiFetch({ path: '/trailup/v1/connection' });
}
export function beginConnection(): Promise<ConnectionState> {
  return apiFetch({ path: '/trailup/v1/connection/start', method: 'POST' });
}
export function pollConnection(): Promise<ConnectionState> {
  return apiFetch({ path: '/trailup/v1/connection/poll', method: 'POST' });
}
export function disconnectConnection(): Promise<{ ok: true }> {
  return apiFetch({ path: '/trailup/v1/connection/disconnect', method: 'POST' });
}
export function ownLibrary(): Promise<PublisherLibraryDto> {
  return apiFetch({ path: '/trailup/v1/publisher/library' });
}
export function importGpx(
  file: File,
  key: string,
  title: string,
  replacement?: { mapId: string; revision: string },
): Promise<PublisherImportDto> {
  const body = new FormData();
  body.append('file', file);
  body.append('idempotencyKey', key);
  body.append('title', title);
  if (replacement) {
    body.append('targetMapId', replacement.mapId);
    body.append('expectedRevision', replacement.revision);
  }
  return apiFetch({ path: '/trailup/v1/publisher/imports', method: 'POST', body });
}
export function importStatus(id: string): Promise<PublisherImportDto> {
  return apiFetch({ path: '/trailup/v1/publisher/imports/' + encodeURIComponent(id) });
}
export function privateDraft(id: string): Promise<PrivateDraft> {
  return apiFetch({ path: '/trailup/v1/publisher/maps/' + encodeURIComponent(id) });
}
export function publishMap(
  id: string,
  revision: string,
  downloadEnabled = false,
): Promise<LibraryMap> {
  return apiFetch({
    path: '/trailup/v1/publisher/maps/' + encodeURIComponent(id) + '/publish',
    method: 'POST',
    data: { revision, confirmed: true, downloadEnabled },
  });
}
export function cacheOwnMap(id: string): Promise<LibraryMap> {
  return apiFetch({
    path: '/trailup/v1/publisher/maps/' + encodeURIComponent(id) + '/cache',
    method: 'POST',
  });
}
export function disableOwnMap(id: string): Promise<{ ok: true }> {
  return apiFetch({
    path: '/trailup/v1/publisher/maps/' + encodeURIComponent(id) + '/disable',
    method: 'POST',
  });
}
