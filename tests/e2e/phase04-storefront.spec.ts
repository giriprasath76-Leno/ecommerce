import { expect, test } from '@playwright/test';
import { mkdir } from 'node:fs/promises';

test('guests can narrow the published catalogue by SKU and applied filters and preserve them on back navigation', async ({ page }) => {
    await page.goto('/collections');
    const results = page.locator('.catalogue-grid .product-card');
    await expect(results).toHaveCount(12);

    const filters = page.locator('.catalogue-filter-panel');
    await filters.locator('summary').click();
    await filters.getByRole('searchbox', { name: 'Search pieces' }).fill('DEMO-001-1');
    await filters.getByLabel('Category', { exact: true }).selectOption('rings');
    await filters.getByLabel('Availability', { exact: true }).selectOption('in-stock');
    await filters.getByLabel('Sort by', { exact: true }).selectOption('price-asc');
    await filters.getByRole('button', { name: 'Apply' }).click();

    await expect(page).toHaveURL(/q=DEMO-001-1/);
    await expect(page).toHaveURL(/category=rings/);
    await expect(page).toHaveURL(/availability=in-stock/);
    await expect(page).toHaveURL(/sort=price-asc/);
    await expect(results).toHaveCount(1);
    await expect(results.first()).toContainText('Contour Ring');
    await expect(results.first()).toContainText('INR ');

    await results.first().getByRole('link').click();
    await expect(page).toHaveURL(/\/pieces\/contour-ring/);
    await page.goBack();
    await expect(page).toHaveURL(/q=DEMO-001-1/);
    await expect(page).toHaveURL(/category=rings/);
    await expect(results).toHaveCount(1);
    await expect(filters.getByLabel('Category', { exact: true })).toHaveValue('rings');
});

test('selecting a variant refreshes SKU, price, specifications, breakdown and size guide on the server', async ({ page }) => {
    await page.goto('/pieces/contour-ring');
    const showPrice = page.locator('.piece-price strong');
    const initialPrice = await showPrice.textContent();
    await expect(showPrice).toContainText('INR ');
    await page.getByLabel('Variant', { exact: true }).selectOption('DEMO-001-2');
    await page.getByRole('button', { name: 'View variant' }).click();
    await expect(page).toHaveURL(/variant=DEMO-001-2/);
    await expect(page.getByText('DEMO-001-2', { exact: true })).toBeVisible();
    await expect(page.getByText('US 7', { exact: true })).toBeVisible();
    await expect(page.getByText('Estimated net metal weight', { exact: true })).toBeVisible();
    await expect(showPrice).not.toHaveText(initialPrice ?? '');
    await page.getByText('Price breakdown', { exact: true }).click();
    await expect(page.getByText('Payable', { exact: true })).toBeVisible();
    await expect(page.locator('.piece-detail__content time')).toBeVisible();
    await page.getByText('Size guide', { exact: true }).click();
    await expect(page.getByText('Ring US 6', { exact: true })).toBeVisible();
});

test('stock filters and mobile details expose unavailable stock honestly', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/collections?q=DEMO-007&availability=out-of-stock');
    const result = page.locator('.catalogue-grid .product-card');
    await expect(result).toHaveCount(1);
    await expect(result).toContainText('Out of stock');
    await result.getByRole('link').click();
    await expect(page.locator('.piece-price')).toContainText('Out of stock');
    await expect(page.getByText('This variant is currently out of stock and cannot be ordered.')).toBeVisible();
    await expect(page.locator('main img[data-gallery-main]')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
});

test('capture Phase 4 storefront evidence screenshots', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'Screenshots are captured once in Chromium.');
    await mkdir('artifacts/phase-04/screenshots', { recursive: true });

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/collections?category=rings&availability=in-stock&sort=price-asc');
    await expect(page.locator('.catalogue-grid .product-card').first()).toBeVisible();
    await page.screenshot({ path: 'artifacts/phase-04/screenshots/desktop-filtered-catalogue.png', fullPage: true });

    await page.goto('/pieces/contour-ring?variant=DEMO-001-2');
    await page.getByText('Price breakdown', { exact: true }).click();
    await page.getByText('Size guide', { exact: true }).click();
    await page.screenshot({ path: 'artifacts/phase-04/screenshots/desktop-product-detail-breakdown.png', fullPage: true });

    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/collections?q=DEMO-007&availability=out-of-stock');
    await page.locator('.catalogue-grid .product-card').first().getByRole('link').click();
    await expect(page.locator('.piece-price')).toContainText('Out of stock');
    await page.screenshot({ path: 'artifacts/phase-04/screenshots/mobile-unavailable-variant.png', fullPage: true });
});
