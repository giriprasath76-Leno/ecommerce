import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { mkdir } from 'node:fs/promises';

const widths = [320, 360, 375, 390, 414, 768, 1024, 1280, 1440, 1920];

test('jewellery images animate on hover and respect reduced motion', async ({ page }) => {
    await page.goto('/');
    const collections = page.locator('.collection-card__image');
    await expect(collections).toHaveCount(4);
    for (const image of await collections.all()) {
        await image.hover();
        await expect(image.locator('.jewellery-hover img')).toHaveCSS('animation-name', 'jewellery-hover-orbit');
    }
    await page.goto('/collections');
    const products = page.locator('.product-card__image');
    await expect(products).toHaveCount(12);
    for (const image of await products.all()) {
        await image.hover();
        await expect(image.locator('.jewellery-hover img')).toHaveCSS('animation-name', 'jewellery-hover-orbit');
    }
    for (const slug of ['contour-ring', 'arc-earrings', 'trace-necklace', 'fold-bracelet']) {
        await page.goto('/pieces/' + slug);
        const gallery = page.locator('.piece-gallery__figure');
        await gallery.hover();
        await expect(gallery.locator('.jewellery-hover img')).toHaveCSS('animation-name', 'jewellery-hover-orbit');
    }
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await expect(page.locator('.piece-gallery__figure .jewellery-hover img')).toHaveCSS('animation-name', 'none');
});

function pieceLinks(page: Page) {
    return page.locator('main a[href*="/pieces/"]');
}

async function openPiece(page: Page) {
    await page.goto('/collections');
    await expect(pieceLinks(page).first()).toBeVisible();
    await pieceLinks(page).first().click();
    await expect(page).toHaveURL(/\/pieces\//);
}

test('home renders compiled assets and public collections without registration', async ({ page }) => {
    const errors: string[] = [];
    const failedAssets: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('console', (message) => {
        if (message.type() === 'error') errors.push(message.text());
    });
    page.on('response', (response) => {
        if (response.status() >= 400 && ['stylesheet', 'script', 'image', 'font'].includes(response.request().resourceType())) {
            failedAssets.push(response.url());
        }
    });
    await page.goto('/');
    await expect(page.locator('main h1')).toBeVisible();
    await expect(page.locator('link[rel="canonical"]')).toHaveCount(1);
    await expect(page.locator('link[rel="stylesheet"][href*="/build/assets/"]').first()).toHaveCount(1);
    const images = page.locator('main img:visible');
    expect(await images.count()).toBeGreaterThan(0);
    for (const image of await images.all()) {
        await image.evaluate((element) => element.scrollIntoView({ block: 'center' }));
        await expect.poll(() => image.evaluate((element: HTMLImageElement) => element.complete && element.naturalWidth > 0)).toBe(true);
    }
    await page.goto('/collections');
    await expect(pieceLinks(page).first()).toBeVisible();
    expect(errors).toEqual([]);
    expect(failedAssets).toEqual([]);
});

test('desktop header stays in reach and native scrolling drives motion', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    const header = page.locator('[data-storefront-header]');
    const heroMedia = page.locator('[data-motion-hero-media]');
    await expect.poll(() => heroMedia.evaluate((node) => getComputedStyle(node).transform)).not.toBe('none');
    await page.mouse.wheel(0, 650);
    await expect.poll(() => page.evaluate(() => scrollY)).toBeGreaterThan(150);
    await expect(header).toHaveAttribute('data-scrolled', '');
    await expect.poll(async () => (await header.boundingBox())?.y ?? -1000).toBeGreaterThanOrEqual(-2);
    const menus = header.locator('details:visible');
    if (await menus.count()) {
        const summary = menus.first().locator('summary');
        await summary.click();
        await expect(menus.first()).toHaveAttribute('open', '');
        await summary.press('Escape');
        await expect(menus.first()).not.toHaveAttribute('open', '');
    }
});

test('mobile menu supports keyboard and closes with Escape', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    const menu = page.locator('[data-mobile-nav]');
    const summary = menu.locator('summary');
    await summary.focus();
    await summary.press('Enter');
    await expect(menu).toHaveAttribute('open', '');
    const firstLink = menu.getByRole('link').first();
    await expect(firstLink).toBeVisible();
    await firstLink.focus();
    await firstLink.press('Escape');
    await expect(menu).not.toHaveAttribute('open', '');
    await expect(summary).toBeFocused();
});

test('hero replay lifts four separate jewellery images and respects reduced motion', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    const pieces = page.locator('img[data-motion-hero-piece]');
    const replay = page.getByRole('button', { name: 'Replay jewellery motion' });
    const turns = page.locator('.sf-hero-turn');
    await expect(pieces).toHaveCount(4);
    await expect(replay).toBeVisible();
    await replay.click();

    const lifts = await pieces.evaluateAll((elements) => new Promise<number[]>((resolve) => {
        const highest = elements.map(() => 0);
        const start = performance.now();
        function sample(now: number) {
            elements.forEach((element, index) => {
                const value = getComputedStyle(element).transform;
                if (value !== 'none') highest[index] = Math.max(highest[index], -new DOMMatrixReadOnly(value).m42);
            });
            if (now - start < 3100) requestAnimationFrame(sample);
            else resolve(highest);
        }
        requestAnimationFrame(sample);
    }));
    expect(lifts.every((distance) => distance >= 25)).toBe(true);
    await expect.poll(() => turns.evaluateAll((items) => (
        items.every((item) => getComputedStyle(item).animationPlayState === 'running')
    ))).toBe(true);
    const angle = await turns.first().evaluate((item) => getComputedStyle(item).transform);
    await expect.poll(() => turns.first().evaluate((item) => getComputedStyle(item).transform)).not.toBe(angle);

    await page.getByRole('button', { name: 'Pause rotation' }).click();
    await expect(turns.first()).toHaveCSS('animation-play-state', 'paused');
    await page.getByRole('button', { name: 'Resume rotation' }).click();
    await expect(turns.first()).toHaveCSS('animation-play-state', 'running');
    await page.getByRole('link', { name: 'Discover the collections' }).click();
    await expect(turns.first()).toHaveCSS('animation-play-state', 'paused');

    await page.emulateMedia({ reducedMotion: 'reduce' });
    await expect(replay).toBeHidden();
    await expect(pieces.first()).not.toHaveAttribute('style', /transform/);
    await expect(turns.first()).toHaveCSS('animation-name', 'none');
});

test('guest search persists in the catalogue URL and provides an empty state', async ({ page }) => {
    await page.goto('/');
    const search = page.locator('.sf-search');
    await search.locator('summary').press('Enter');
    await search.getByRole('searchbox').fill('unlikely-fixture-name');
    await search.getByRole('button', { name: 'Search', exact: true }).click();
    await expect(page).toHaveURL(/\/collections\?q=unlikely-fixture-name$/);
    await expect(page.getByRole('heading', { name: 'No pieces found' })).toBeVisible();
    await page.getByRole('link', { name: 'View all pieces' }).click();
    await expect(pieceLinks(page).first()).toBeVisible();
});

test('guest can open a product gallery and operate the fullscreen viewer', async ({ page }) => {
    await openPiece(page);
    const gallery = page.locator('[data-gallery]');
    const thumbnails = gallery.locator('[data-gallery-image]');
    await expect(gallery).toHaveAttribute('data-enhanced', '');
    await expect(thumbnails.first()).toHaveAttribute('aria-current', 'true');
    await thumbnails.last().click();
    await expect(thumbnails.last()).toHaveAttribute('aria-current', 'true');
    const trigger = gallery.locator('[data-gallery-trigger]');
    await trigger.click();
    const dialog = gallery.locator('[data-gallery-dialog]');
    await expect(dialog).toBeVisible();
    await page.keyboard.press('ArrowLeft');
    await expect.poll(() => thumbnails.first().getAttribute('aria-current')).toBe('true');
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(trigger).toBeFocused();
});

test('home and listing stay within every required viewport width', async ({ page }) => {
    for (const path of ['/', '/collections']) {
        await page.goto(path);
        for (const width of widths) {
            await page.setViewportSize({ width, height: width === 768 ? 1024 : 844 });
            const layout = await page.evaluate(() => ({
                client: document.documentElement.clientWidth,
                content: document.documentElement.scrollWidth,
            }));
            expect(layout.content, path + ' at ' + width).toBeLessThanOrEqual(layout.client);
        }
    }
    await page.setViewportSize({ width: 844, height: 390 });
    await expect(page.locator('main h1')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(844);
});

test('reduced motion is enforced by the OS and can be toggled on the site', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    const root = page.locator('html');
    await expect(root).toHaveAttribute('data-motion', 'reduced');
    await expect(page.locator('main h1')).toBeVisible();
    await expect(page.locator('[data-motion-hero-media]')).not.toHaveAttribute('style', /transform/);
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    const toggle = page.locator('[data-motion-toggle]').first();
    await expect(toggle).toHaveAttribute('aria-pressed', 'false');
    await toggle.click();
    await expect(root).toHaveAttribute('data-motion', 'reduced');
    await page.reload();
    await expect(root).toHaveAttribute('data-motion', 'reduced');
});

test('server-rendered catalogue and image links work with JavaScript disabled', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ javaScriptEnabled: false, baseURL, viewport: { width: 390, height: 844 } });
    try {
        const page = await context.newPage();
        await page.goto('/');
        await expect(page.locator('main h1')).toBeVisible();
        const menu = page.locator('[data-mobile-nav]');
        await menu.locator('summary').click();
        await expect(menu).toHaveAttribute('open', '');
        await openPiece(page);
        await expect(page.locator('[data-gallery-main]')).toBeVisible();
        await expect(page.locator('[data-gallery] a[href]').first()).toBeVisible();
    } finally {
        await context.close();
    }
});

test('automated WCAG checks pass on home and catalogue', async ({ page }) => {
    for (const path of ['/', '/collections']) {
        await page.goto(path);
        const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
        expect(result.violations.map(({ id, nodes }) => ({ id, targets: nodes.flatMap((node) => node.target) }))).toEqual([]);
    }
    await openPiece(page);
    const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    expect(result.violations.map(({ id, nodes }) => ({ id, targets: nodes.flatMap((node) => node.target) }))).toEqual([]);
});

test('capture Phase 3 visual evidence on request', async ({ page, browserName }) => {
    test.skip(process.env.PHASE03_EVIDENCE !== '1' || browserName !== 'chromium', 'Phase 3 evidence is an opt-in Chromium capture.');
    const folder = 'artifacts/phase-03/screenshots';
    await mkdir(folder, { recursive: true });
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const viewports = [
        { name: 'desktop', width: 1440, height: 900 },
        { name: 'laptop', width: 1280, height: 800 },
        { name: 'tablet', width: 768, height: 1024 },
        { name: 'mobile', width: 390, height: 844 },
        { name: 'small-mobile', width: 360, height: 800 },
    ];
    for (const { name, width, height } of viewports) {
        await page.setViewportSize({ width, height });
        await page.goto('/');
        await page.evaluate(async () => { await document.fonts.ready; });
        for (const image of await page.locator('main img:visible').all()) await image.scrollIntoViewIfNeeded();
        await page.evaluate(() => window.scrollTo(0, 0));
        await page.screenshot({ path: folder + '/' + name + '-homepage.png', fullPage: true, animations: 'disabled' });
    }
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    await page.locator('[data-mobile-nav] summary').click();
    await page.screenshot({ path: folder + '/mobile-menu.png', animations: 'disabled' });

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    const desktopMenu = page.locator('.sf-categories summary');
    if (await desktopMenu.isVisible()) {
        await desktopMenu.click();
        await page.screenshot({ path: folder + '/desktop-menu.png', animations: 'disabled' });
        await desktopMenu.press('Escape');
    }
    for (const [name, selector] of [
        ['hero', '[data-motion-hero]'],
        ['story', '[data-motion-story]'],
        ['collections', '#collections'],
        ['featured', '#featured'],
        ['craftsmanship', '#craft'],
        ['footer', 'footer'],
    ]) {
        const scene = page.locator(selector).first();
        if (await scene.count()) await scene.screenshot({ path: folder + '/desktop-' + name + '.png' });
    }
    await page.goto('/collections');
    await page.screenshot({ path: folder + '/desktop-catalogue.png', fullPage: true });
    await openPiece(page);
    await page.screenshot({ path: folder + '/desktop-product.png', fullPage: true });
});

test('record the live desktop storytelling scroll on request', async ({ browser, baseURL, browserName }) => {
    test.skip(process.env.PHASE03_EVIDENCE !== '1' || browserName !== 'chromium', 'Phase 3 evidence is an opt-in Chromium capture.');
    const directory = 'artifacts/phase-03/videos';
    await mkdir(directory, { recursive: true });
    const context = await browser.newContext({ baseURL, viewport: { width: 1280, height: 800 }, recordVideo: { dir: directory } });
    let recording;
    try {
        const page = await context.newPage();
        recording = page.video();
        await page.goto('/');
        await expect(page.locator('main h1')).toBeVisible();
        for (let step = 0; step < 16; step++) {
            await page.mouse.wheel(0, 250);
            await page.waitForTimeout(250);
        }
        await expect.poll(() => page.evaluate(() => scrollY)).toBeGreaterThan(1200);
        await page.waitForTimeout(500);
    } finally {
        await context.close();
    }
    if (recording) {
        await recording.saveAs(directory + '/storefront-scroll.webm');
        await recording.delete();
    }
});
