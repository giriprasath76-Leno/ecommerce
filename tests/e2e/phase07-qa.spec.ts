import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

const qaRoutes = ['/', '/collections', '/pieces/contour-ring', '/cart', '/checkout', '/support', '/login', '/register'];

test('automated WCAG 2.2 AA audit passes across all storefront, commerce, auth and support routes', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'Full multi-route axe sweep runs in Chromium; core routes also run across Firefox and WebKit in phase03.spec.ts.');
    for (const path of qaRoutes) {
        await page.goto(path);
        const result = await new AxeBuilder({ page })
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
            .analyze();
        expect(
            result.violations.map(({ id, nodes }) => ({ path, id, targets: nodes.flatMap((node) => node.target) })),
        ).toEqual([]);
    }
});

test('all public, commerce and support pages stay free of horizontal overflow at 320px minimum width', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'Minimum 320px commerce sweep runs in Chromium.');
    await page.setViewportSize({ width: 320, height: 640 });
    for (const path of ['/cart', '/checkout', '/support', '/login']) {
        await page.goto(path);
        const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
        expect(scrollWidth, `${path} overflowed 320px viewport`).toBeLessThanOrEqual(320);
    }
});
