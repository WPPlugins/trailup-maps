import { Modal } from './modal';

import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { CatalogPicker } from './catalog-picker';
import { mapShortcode } from '../api/client';

export function ClassicPicker() {
  const [open, setOpen] = useState(false);
  useEffect(() => {
    const button = document.getElementById('trailup-classic-picker');
    const show = (): void => setOpen(true);
    button?.addEventListener('click', show);
    return () => button?.removeEventListener('click', show);
  }, []);
  return open ? (
    <Modal title={__('Add TrailUp map', 'trailup-maps')} onRequestClose={() => setOpen(false)}>
      <CatalogPicker
        onSelect={(map) => {
          window.send_to_editor?.(mapShortcode(map, crypto.randomUUID()));
          setOpen(false);
        }}
      />
    </Modal>
  ) : null;
}
