import { enhanceGallery } from './storefront/gallery';
import { enhanceHeader } from './storefront/header';
import { enhanceMotion } from './storefront/motion';

const controller = new AbortController();
const { signal } = controller;

enhanceHeader(signal);
document.querySelectorAll<HTMLElement>('[data-gallery]').forEach((gallery) => enhanceGallery(gallery, signal));
enhanceMotion(signal);

if (document.querySelector('[data-store-icon]')) {
    void import('./storefront/icons').then(({ renderStorefrontIcons }) => {
        if (!signal.aborted) renderStorefrontIcons(signal);
    });
}

if (import.meta.hot) import.meta.hot.dispose(() => controller.abort());
