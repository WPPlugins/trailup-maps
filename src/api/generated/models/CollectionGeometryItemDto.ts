/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
import type { CatalogElevationPointDto } from './CatalogElevationPointDto';
import type { CatalogLineGeometryDto } from './CatalogLineGeometryDto';
export type CollectionGeometryItemDto = {
  itemId: string;
  available: boolean;
  color: string;
  geometry: CatalogLineGeometryDto;
  elevationProfile: Array<CatalogElevationPointDto>;
};
