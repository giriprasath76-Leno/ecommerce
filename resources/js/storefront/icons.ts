import { createElement } from 'react';
import { createPortal } from 'react-dom';
import { createRoot } from 'react-dom/client';
import {
    ArrowUpRight, ChevronDown, ChevronLeft, ChevronRight, CircleHelp, Heart, Maximize,
    Menu, Search, ShoppingBag, UserRound, X, ZoomIn,
} from 'lucide-react';

const icons = {
    ArrowUpRight, ChevronDown, ChevronLeft, ChevronRight, CircleHelp, Heart, Maximize,
    Menu, Search, ShoppingBag, UserRound, X, ZoomIn,
};

export function renderStorefrontIcons(signal: AbortSignal) {
    const children = [...document.querySelectorAll<HTMLElement>('[data-store-icon]')].flatMap((host, index) => {
        const name = host.dataset.storeIcon;
        if (!name || !Object.hasOwn(icons, name)) return [];
        const icon = icons[name as keyof typeof icons];
        return createPortal(createElement(icon, { size: 20, strokeWidth: 1.5, 'aria-hidden': true }), host, String(index));
    });

    const root = createRoot(document.createElement('div'));
    root.render(children);
    signal.addEventListener('abort', () => root.unmount(), { once: true });
}
