export function enhanceHeader(signal: AbortSignal) {
    const header = document.querySelector<HTMLElement>('[data-storefront-header]');
    if (!header) return;

    const disclosures = [...header.querySelectorAll<HTMLDetailsElement>('details')];
    const syncScroll = () => header.toggleAttribute('data-scrolled', window.scrollY > 48);
    syncScroll();
    window.addEventListener('scroll', syncScroll, { passive: true, signal });

    for (const disclosure of disclosures) {
        disclosure.addEventListener('toggle', () => {
            if (!disclosure.open) return;
            for (const other of disclosures) {
                if (other !== disclosure && !disclosure.contains(other) && !other.contains(disclosure)) {
                    other.open = false;
                }
            }
        }, { signal });

        disclosure.addEventListener('click', (event) => {
            if (event.target instanceof Element && event.target.closest('a[href]')) disclosure.open = false;
        }, { signal });
    }

    header.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !(event.target instanceof Element)) return;
        const disclosure = event.target.closest<HTMLDetailsElement>('details[open]');
        if (disclosure) {
            event.preventDefault();
            disclosure.open = false;
            disclosure.querySelector('summary')?.focus();
        }
    }, { signal });

    document.addEventListener('pointerdown', (event) => {
        if (!(event.target instanceof Node) || header.contains(event.target)) return;
        for (const disclosure of disclosures) disclosure.open = false;
    }, { signal });
}
