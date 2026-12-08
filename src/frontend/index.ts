import './style.scss';
import { initializeEmbeds } from './loader';

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initializeEmbeds(), { once: true });
} else {
  initializeEmbeds();
}
