/* generated using openapi-typescript-codegen -- do not edit */
/* istanbul ignore file */
/* tslint:disable */
/* eslint-disable */
export type PublisherTokenInputDto = {
  client_id: 'trailup-wordpress';
  grant_type: 'urn:ietf:params:oauth:grant-type:device_code' | 'refresh_token';
  device_code?: string;
  refresh_token?: string;
  site_id?: string;
  site_url?: string;
};
