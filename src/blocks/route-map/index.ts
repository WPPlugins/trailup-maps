import { __ } from '@wordpress/i18n';
import { registerCollectionBlock } from '../route-collection';
import { createBlock, registerBlockType, type BlockConfiguration } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';
import Save from './save';
import LegacySave from './legacy-save';
import TextOnlySave from './deprecated';
import type { RouteMapAttributes } from './attributes';

registerBlockType<RouteMapAttributes>(metadata.name, {
  ...metadata,
  title: __('TrailUp map', 'trailup-maps'),
  description: __('A route or several route variants on one TrailUp map.', 'trailup-maps'),
  attributes: metadata.attributes as BlockConfiguration<RouteMapAttributes>['attributes'],
  edit: Edit,
  save: Save,
  deprecated: [
    {
      attributes: metadata.attributes as BlockConfiguration<RouteMapAttributes>['attributes'],
      save: LegacySave,
    },
    {
      attributes: metadata.attributes as BlockConfiguration<RouteMapAttributes>['attributes'],
      save: TextOnlySave,
    },
  ],
  transforms: {
    from: [
      {
        type: 'raw',
        isMatch: (node) =>
          node.nodeName === 'P' &&
          /^https:\/\/(?:www\.)?trailup\.pl\/(?:trasy\/[a-z0-9-]+|(?:mapy|kolekcje)\/[a-f0-9-]{36})\/?(?:[?#].*)?$/.test(
            node.textContent?.trim() || '',
          ),
        transform: (node) =>
          createBlock(
            node.textContent?.includes('/kolekcje/')
              ? 'trailup/route-collection'
              : 'trailup/route-map',
            { pendingUrl: node.textContent?.trim() || '' },
          ),
      },
    ],
  },
});

registerCollectionBlock();
