/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
import type { PublisherUsageRowDto } from './PublisherUsageRowDto';
export type PublisherReportDto = {
  enabled: boolean;
  retentionDays: number;
  coverageStart: string;
  items: Array<PublisherUsageRowDto>;
};
