/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
import type { CatalogPreviewDto } from './CatalogPreviewDto';
import type { CollectionPublicItemDto } from './CollectionPublicItemDto';
export type CollectionManifestDto = {
  actionsUrl?: string;
  schemaVersion: 1;
  source: 'collection';
  mapId: string;
  revision: string;
  title: string;
  mode: 'static' | 'interactive';
  canonicalUrl: string;
  embedUrl: string;
  geometryUrl: string;
  preview: CatalogPreviewDto;
  items: Array<CollectionPublicItemDto>;
};
