import { expect, test } from '@playwright/test';
import { mkdir } from 'node:fs/promises';

test('visitors can submit a studio appointment request without mobile overflow', async ({ page, browserName }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/support');
    await expect(page.getByRole('heading', { name: 'Support & appointments' })).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);

    await page.getByLabel('Request type', { exact: true }).selectOption('appointment');
    await page.getByLabel('Full name', { exact: true }).fill('Kavya Iyer');
    await page.getByLabel('Email address', { exact: true }).fill('kavya@example.test');
    await page.getByLabel('Subject', { exact: true }).fill('Bridal ring viewing');
    await page.getByLabel('Message', { exact: true }).fill('Requesting an afternoon viewing appointment.');
    await page.getByRole('button', { name: 'Submit request' }).click();

    await expect(page.getByText(/Request received\. Reference: SUP-/)).toBeVisible();

    if (browserName === 'chromium') {
        await mkdir('artifacts/phase-06/screenshots', { recursive: true });
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.screenshot({ path: 'artifacts/phase-06/screenshots/desktop-support-confirmation.png', fullPage: true });
    }
});
