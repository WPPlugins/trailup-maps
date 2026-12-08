import { __ } from '@wordpress/i18n';
import { createElement } from '@wordpress/element';
import { registerBlockType, type BlockConfiguration } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from '../route-map/edit';
import Save from '../route-map/save';
import LegacySave from '../route-map/legacy-save';
import type { RouteMapAttributes } from '../route-map/attributes';
export function registerCollectionBlock(): void {
  registerBlockType<RouteMapAttributes>(metadata.name, {
    ...metadata,
    title: __('TrailUp route collection', 'trailup-maps'),
    description: __('A collection of 2 to 20 TrailUp, GPX or planned routes.', 'trailup-maps'),
    edit: (props) => createElement(Edit, { ...props, collectionsOnly: true }),
    save: Save,
    deprecated: [
      {
        attributes: metadata.attributes as BlockConfiguration<RouteMapAttributes>['attributes'],
        save: LegacySave,
      },
    ],
  });
}
