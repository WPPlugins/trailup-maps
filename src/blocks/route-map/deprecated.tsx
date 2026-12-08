import { useBlockProps } from '@wordpress/block-editor';
import type { BlockSaveProps } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

/** Frozen text-only serialization from the initial development build. */
export default function TextOnlySave({ attributes }: BlockSaveProps<Record<string, unknown>>) {
  const url = attributes['canonicalUrl'];
  const canonical =
    typeof url === 'string' && /^https:\/\/trailup\.pl\/trasy\/[a-z0-9-]+\/?$/.test(url)
      ? url
      : null;
  return (
    <figure {...useBlockProps.save()}>
      <p>
        {(typeof attributes['title'] === 'string' && attributes['title']) ||
          __('TrailUp route map', 'trailup-maps')}
      </p>
      {attributes['showCaption'] === true && canonical && (
        <figcaption>
          <a href={canonical} rel="nofollow noopener">
            {__('View this route in TrailUp', 'trailup-maps')}
          </a>
        </figcaption>
      )}
    </figure>
  );
}
