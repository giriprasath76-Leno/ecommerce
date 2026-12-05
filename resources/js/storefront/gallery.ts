export function enhanceGallery(gallery: HTMLElement, signal: AbortSignal) {
    const image = gallery.querySelector<HTMLImageElement>('[data-gallery-main]');
    const thumbnails = [...gallery.querySelectorAll<HTMLElement>('[data-gallery-image]')];
    const dialog = gallery.querySelector<HTMLDialogElement>('[data-gallery-dialog]');
    const expanded = dialog?.querySelector<HTMLImageElement>('[data-gallery-expanded]');
    const trigger = gallery.querySelector<HTMLElement>('[data-gallery-trigger]');
    const statuses = gallery.querySelectorAll<HTMLElement>('[data-gallery-status]');
    if (!image || !thumbnails.length || !dialog || !expanded || !trigger || typeof dialog.showModal !== 'function') return;

    let selected = 0;
    const select = (index: number) => {
        selected = (index + thumbnails.length) % thumbnails.length;
        const thumbnail = thumbnails[selected];
        const src = thumbnail.dataset.src;
        if (!src) return;
        const alt = thumbnail.dataset.alt ?? image.alt;

        image.removeAttribute('srcset');
        image.src = src;
        image.alt = alt;
        const crop = thumbnail.hasAttribute('data-crop');
        image.classList.toggle('is-detail', crop);
        expanded.src = thumbnail.dataset.fullSrc ?? src;
        expanded.alt = alt;
        expanded.classList.toggle('is-detail', crop);
        for (const status of statuses) status.textContent = 'Image ' + (selected + 1) + ' of ' + thumbnails.length;
        thumbnails.forEach((item, number) => {
            if (number === selected) item.setAttribute('aria-current', 'true');
            else item.removeAttribute('aria-current');
        });
    };

    thumbnails.forEach((item, index) => item.addEventListener('click', (event) => {
        event.preventDefault();
        select(index);
    }, { signal }));

    trigger.hidden = false;
    trigger.addEventListener('click', (event) => {
        event.preventDefault();
        select(selected);
        dialog.showModal();
    }, { signal });

    dialog.querySelector('[data-gallery-close]')?.addEventListener('click', () => dialog.close(), { signal });
    dialog.querySelector('[data-gallery-prev]')?.addEventListener('click', () => select(selected - 1), { signal });
    dialog.querySelector('[data-gallery-next]')?.addEventListener('click', () => select(selected + 1), { signal });
    dialog.addEventListener('keydown', (event) => {
        switch (event.key) {
            case 'ArrowLeft':
                event.preventDefault();
                select(selected - 1);
                break;
            case 'ArrowRight':
                event.preventDefault();
                select(selected + 1);
                break;
        }
    }, { signal });
    dialog.addEventListener('close', () => trigger.focus(), { signal });
    gallery.setAttribute('data-enhanced', '');
}
