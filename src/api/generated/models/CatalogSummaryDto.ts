/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
import type { CatalogCoverPhotoDto } from './CatalogCoverPhotoDto';
export type CatalogSummaryDto = {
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
};
