import apiFetch from '@wordpress/api-fetch';
import type {
  PlannerLaunchDto,
  PlannerStatusDto,
  CollectionLibraryDto,
  CollectionDraftDto,
  CollectionInputDto,
} from './generated';
import type { LibraryMap } from './client';
export type PrivateCollection = CollectionDraftDto & { previewDataUrl: string };
export function startPlanner(): Promise<PlannerLaunchDto> {
  return apiFetch({ path: '/trailup/v1/publisher/planner', method: 'POST' });
}
export function plannerStatus(id: string): Promise<PlannerStatusDto> {
  return apiFetch({ path: '/trailup/v1/publisher/planner/' + encodeURIComponent(id) });
}
export function listCollections(): Promise<CollectionLibraryDto> {
  return apiFetch({ path: '/trailup/v1/publisher/collections' });
}
export function collectionDraft(id: string): Promise<PrivateCollection> {
  return apiFetch({ path: '/trailup/v1/publisher/collections/' + encodeURIComponent(id) });
}
export function saveCollection(data: CollectionInputDto, id?: string): Promise<CollectionDraftDto> {
  return apiFetch({
    path: '/trailup/v1/publisher/collections' + (id ? '/' + encodeURIComponent(id) : ''),
    method: id ? 'PUT' : 'POST',
    data,
  });
}
export function publishCollection(id: string, revision: string): Promise<LibraryMap> {
  return apiFetch({
    path: '/trailup/v1/publisher/collections/' + encodeURIComponent(id) + '/publish',
    method: 'POST',
    data: { revision, confirmed: true },
  });
}
export function cacheCollection(id: string): Promise<LibraryMap> {
  return apiFetch({
    path: '/trailup/v1/publisher/collections/' + encodeURIComponent(id) + '/cache',
    method: 'POST',
  });
}
