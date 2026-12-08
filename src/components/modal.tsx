import { Modal as WordPressModal } from '@wordpress/components';
import type { ComponentProps } from 'react';

/** Scope plugin styles to dialogs, including those mounted in WordPress portals. */
export function Modal({ className, ...props }: ComponentProps<typeof WordPressModal>) {
  return (
    <WordPressModal {...props} className={['trailup-modal', className].filter(Boolean).join(' ')} />
  );
}
