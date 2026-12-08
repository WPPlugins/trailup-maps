/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
export type PublisherLibraryItemDto = {
  downloadEnabled?: boolean;
  mapId: string;
  revision: string;
  title: string;
  distanceM: number;
  durationMin: number;
  ascentM: number | null;
  descentM: number | null;
  state: 'draft' | 'published' | 'disabled';
  canManage: boolean;
};
