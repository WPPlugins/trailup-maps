/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
import type { CatalogPreviewDto } from './CatalogPreviewDto';
export type PublisherMapDto = {
  downloadEnabled?: boolean;
  mapId: string;
  revision: string;
  title: string;
  distanceM: number;
  durationMin: number;
  ascentM: number | null;
  descentM: number | null;
  actionsUrl?: string;
  schemaVersion: 1;
  source: 'publisher';
  mode: 'interactive' | 'static';
  canonicalUrl: string;
  embedUrl: string;
  geometryUrl: string;
  preview: CatalogPreviewDto;
  downloadUrl?: string;
};
