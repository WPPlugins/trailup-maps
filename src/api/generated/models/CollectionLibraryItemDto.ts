/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
import type { CollectionDraftItemDto } from './CollectionDraftItemDto';
export type CollectionLibraryItemDto = {
  mapId: string;
  revision: string;
  title: string;
  state: 'draft' | 'published' | 'disabled';
  items: Array<CollectionDraftItemDto>;
  canManage: boolean;
};
