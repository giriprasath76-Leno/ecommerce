import { expect, test } from '@playwright/test';
import { mkdir } from 'node:fs/promises';

test('guest completes checkout from product page through hosted sandbox gateway and verified webhook', async ({ page, browserName }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    // Use trace-necklace (DEMO-003, quantity-tracked with 5 units) so repeated browser runs stay safe.
    await page.goto('/pieces/trace-necklace');
    await page.getByRole('button', { name: 'Add to bag' }).click();

    await expect(page).toHaveURL(/\/cart/);
    await expect(page.getByRole('heading', { name: 'Shopping bag' })).toBeVisible();
    await expect(page.getByText('Trace Necklace')).toBeVisible();
    await page.getByRole('link', { name: 'Continue to checkout' }).click();

    await expect(page).toHaveURL(/\/checkout/);
    await page.getByLabel('Delivery postcode', { exact: true }).fill('999999');
    await page.getByRole('button', { name: 'Calculate & lock quote' }).click();
    await expect(page.getByText(/outside our insured jewellery delivery network/)).toBeVisible();

    await page.getByLabel('Delivery postcode', { exact: true }).fill('400001');
    await page.getByLabel('Coupon code (optional)', { exact: true }).fill('WELCOME5');
    await page.getByRole('button', { name: 'Calculate & lock quote' }).click();
    await expect(page.getByRole('heading', { name: '2. Locked server quote review' })).toBeVisible();

    if (browserName === 'chromium') {
        await mkdir('artifacts/phase-05/screenshots', { recursive: true });
        await page.screenshot({ path: 'artifacts/phase-05/screenshots/desktop-checkout-quote.png', fullPage: true });
    }

    await page.getByLabel('Email address').fill('guest-e2e@example.test');
    await page.getByLabel('Phone number').fill('+91 9820012345');
    await page.getByLabel('Recipient name').fill('Ananya Sen');
    await page.getByLabel('Delivery phone').fill('+91 9820012345');
    await page.getByLabel('Address line 1').fill('18 Pedder Road');
    await page.getByRole('button', { name: 'Place order & proceed to hosted payment' }).click();

    await expect(page).toHaveURL(/\/payments\/sandbox\//);
    await expect(page.getByRole('heading', { name: 'Hosted payment sandbox' })).toBeVisible();

    if (browserName === 'chromium') {
        await page.screenshot({ path: 'artifacts/phase-05/screenshots/desktop-sandbox-gateway.png', fullPage: true });
    }

    // Browser redirect alone must NOT confirm payment.
    await page.getByRole('button', { name: 'Return without webhook (pending state)' }).click();
    await expect(page).toHaveURL(/\/orders\/JW-/);
    await expect(page.getByText(/Payment confirmation is pending verified gateway settlement/)).toBeVisible();
    await expect(page.getByText('Pending payment', { exact: true })).toBeVisible();

    // Return to hosted sandbox and simulate signed webhook settlement.
    await page.getByRole('link', { name: 'Continue to hosted sandbox payment' }).click();
    await page.getByRole('button', { name: 'Simulate verified sandbox payment' }).click();
    await expect(page).toHaveURL(/\/orders\/JW-/);
    await expect(page.getByText('Confirmed', { exact: true })).toBeVisible();
    await expect(page.getByText('Captured', { exact: true })).toBeVisible();

    if (browserName === 'chromium') {
        await page.screenshot({ path: 'artifacts/phase-05/screenshots/desktop-order-confirmed.png', fullPage: true });
    }
});

test('mobile cart and checkout stay free of horizontal overflow', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/pieces/trace-necklace');
    await page.getByRole('button', { name: 'Add to bag' }).click();
    await expect(page).toHaveURL(/\/cart/);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
    await page.getByRole('link', { name: 'Continue to checkout' }).click();
    await expect(page).toHaveURL(/\/checkout/);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
});
