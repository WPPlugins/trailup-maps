/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
export type CollectionDraftItemDto = {
  itemId: string;
  position: number;
  source: 'catalog' | 'publisher';
  sourceId: string;
  title: string;
  color: string;
  description: string;
  label?: string;
  canonicalUrl: string;
  available: boolean;
  distanceM: number;
  durationMin: number;
  ascentM: number | null;
  descentM: number | null;
  gotPoints?: number | null;
};
