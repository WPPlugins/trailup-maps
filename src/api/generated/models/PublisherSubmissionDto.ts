/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
export type PublisherSubmissionDto = {
  id: string;
  siteId: string;
  actorId: string;
  mapId: string;
  routeRevisionId: string;
  title: string;
  notes: string;
  status: 'submitted' | 'prepared' | 'rejected';
  createdAt: string;
  catalogRouteId: string | null;
  decisionNote: string | null;
};
