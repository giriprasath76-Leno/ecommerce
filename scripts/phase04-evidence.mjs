import { chromium } from 'playwright';
import { readFile, mkdir, writeFile } from 'node:fs/promises';
import assert from 'node:assert/strict';

const origin = process.env.PLAYWRIGHT_BASE_URL ?? 'http://app';
const env = await readFile('.env', 'utf8');
const local = (key) => env.match(new RegExp('^' + key + '=(.+)$', 'm'))?.[1].trim();
const email = local('DEV_SUPER_ADMIN_EMAIL');
const password = local('DEV_SUPER_ADMIN_PASSWORD');
assert(email && password, 'Configure the local-only preview administrator for evidence capture.');
const base = 'artifacts/phase-04';
for (const folder of ['screenshots', 'test-reports', 'performance', 'pricing-validation']) {
    await mkdir(base + '/' + folder, { recursive: true });
}

const browser = await chromium.launch();
try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    await page.goto(origin + '/admin/login');
    await page.locator('input[name=email]').fill(email);
    await page.locator('input[name=password]').fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.getByRole('heading', { name: 'Staff dashboard' }).waitFor();
    await page.getByRole('link', { name: 'Catalogue workspace' }).click();
    await page.getByRole('heading', { name: 'Catalogue workspace' }).waitFor();
    const tabs = page.locator('.catalogue-workspace nav button');
    await tabs.first().waitFor();
    const labels = await tabs.allTextContents();
    const screenshot = (name) => page.screenshot({ path: base + '/screenshots/' + name + '.png', fullPage: true });

    for (const label of labels) {
        const slug = label.toLowerCase().replaceAll(/[^a-z0-9]+/g, '-');
        await page.getByRole('button', { name: label, exact: true }).click();
        await page.getByRole('heading', { name: label, exact: true }).waitFor();
        if (label !== 'Price preview') {
            await page.getByRole('table').waitFor();
            await page.getByText('Loading…', { exact: true }).waitFor({ state: 'hidden' });
        }
        if (label === 'Products') {
            await page.getByRole('button', { name: 'New record' }).click();
            await page.getByLabel('Title', { exact: true }).waitFor();
            await screenshot('staff-new-product');
            await page.getByRole('button', { name: 'Cancel', exact: true }).click();
        }
        if (label === 'Price preview') {
            await page.getByRole('button', { name: 'Calculate price' }).click();
            await page.getByLabel('Variant Id', { exact: false }).fill('1');
            await page.getByLabel('Quantity', { exact: true }).fill('1');
            await page.getByRole('button', { name: 'Run calculation' }).click();
            await page.locator('.catalogue-workspace-result pre').waitFor();
            const quote = JSON.parse(await page.locator('.catalogue-workspace-result pre').textContent());
            assert(quote.payable && quote.currency);
            await writeFile(base + '/pricing-validation/admin-price.json', JSON.stringify(quote, null, 2));
        }
        await screenshot('staff-' + slug);
    }

    const publicPage = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    await publicPage.goto(origin + '/collections', { waitUntil: 'networkidle' });
    await publicPage.getByRole('heading', { name: 'Collections', exact: true }).waitFor();
    await publicPage.screenshot({ path: base + '/screenshots/storefront-listing.png', fullPage: true });
    await publicPage.goto(origin + '/collections?q=ring', { waitUntil: 'networkidle' });
    await publicPage.screenshot({ path: base + '/screenshots/storefront-search.png', fullPage: true });
    await publicPage.goto(origin + '/pieces/contour-ring', { waitUntil: 'networkidle' });
    await publicPage.getByRole('heading', { name: 'Contour Ring', exact: true }).waitFor();
    await publicPage.screenshot({ path: base + '/screenshots/storefront-product.png', fullPage: true });
    await publicPage.setViewportSize({ width: 390, height: 844 });
    await publicPage.screenshot({ path: base + '/screenshots/mobile-product.png', fullPage: true });
    await publicPage.goto(origin + '/collections', { waitUntil: 'networkidle' });
    await publicPage.screenshot({ path: base + '/screenshots/mobile-listing.png', fullPage: true });

    const timings = [];
    for (const path of ['/api/v1/products', '/api/v1/products?sort=price-asc', '/api/v1/products/contour-ring']) {
        const durations = [];
        let bytes;
        for (let attempt = 0; attempt < 5; attempt += 1) {
            const start = performance.now();
            const response = await publicPage.request.get(origin + path);
            assert(response.ok(), path + ' ' + response.status());
            bytes = (await response.body()).length;
            durations.push(Math.round(performance.now() - start));
        }
        timings.push({ path, durationsMs: durations, bytes });
    }
    await writeFile(base + '/performance/local-catalogue.json', JSON.stringify(timings, null, 2));
    await writeFile(base + '/test-reports/staff-preview.json', JSON.stringify({ passed: true, modules: labels }, null, 2));
    console.log('Staff login, module screens, price calculation and public browsing verified.');
} finally {
    await browser.close();
}
