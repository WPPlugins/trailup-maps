/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
import type { CatalogCoverPhotoDto } from './CatalogCoverPhotoDto';
import type { CatalogPreviewDto } from './CatalogPreviewDto';
export type CatalogMapDto = {
  routeId: string;
  title: string;
  regionCode: string | null;
  distanceM: number;
  durationMin: number;
  ascentM: number | null;
  descentM: number | null;
  gotPoints?: number | null;
  canonicalUrl: string;
  embedUrl: string;
  previewUrl: string;
  description?: string | null;
  difficulty?: 'easy' | 'moderate' | 'hard' | null;
  coverPhoto?: CatalogCoverPhotoDto | null;
  actionsUrl?: string;
  schemaVersion: 1;
  source: 'catalog';
  revision: string;
  mode: 'interactive' | 'static';
  geometryUrl: string;
  preview: CatalogPreviewDto;
};
