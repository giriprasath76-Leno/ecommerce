import { expect, test } from '@playwright/test';

test('guest can view the storefront and navigate to sign in', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { name: 'Jewellery Studio' })).toBeVisible();
    await page.getByRole('link', { name: 'Sign in', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Sign in' })).toBeVisible();
});

test('staff route requires authentication', async ({ page }) => {
    await page.goto('/admin');
    await expect(page.getByRole('heading', { name: 'Staff sign in' })).toBeVisible();
});

test('seeded staff password still requires two-factor authentication', async ({ page }) => {
    const email = process.env.DEV_ADMIN_EMAIL;
    const password = process.env.DEV_ADMIN_PASSWORD;
    if (!email || !password) {
        throw new Error('Set DEV_ADMIN_EMAIL and DEV_ADMIN_PASSWORD for the seeded staff test.');
    }

    await page.goto('/admin/login');
    await page.getByLabel('Email address').fill(email);
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page.getByRole('heading', { name: 'Two-factor authentication' })).toBeVisible();
    await expect(page.getByLabel('Authentication code')).toBeVisible();
});

test('health API confirms database connectivity', async ({ request }) => {
    const response = await request.get('/api/v1/health');
    expect(response.status()).toBe(200);
    expect(await response.json()).toMatchObject({ status: 'ok' });
});

test('customer login requires CSRF and Apache keeps configuration private', async ({ request }) => {
    const login = await request.post('/login', { form: { email: 'viewer@example.test', password: 'unused' } });
    expect([403, 419]).toContain(login.status());
    for (const path of ['/.env', '/composer.json', '/storage/logs/laravel.log']) {
        const response = await request.get(path);
        expect([403, 404]).toContain(response.status());
    }
});

test('seeded customer can sign in, access the account and sign out', async ({ page }) => {
    const email = process.env.DEV_CUSTOMER_EMAIL;
    const password = process.env.DEV_CUSTOMER_PASSWORD;
    if (!email || !password) {
        throw new Error('Set DEV_CUSTOMER_EMAIL and DEV_CUSTOMER_PASSWORD for the seeded login test.');
    }

    await page.goto('/login');
    await page.getByLabel('Email address').fill(email);
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.goto('/account');
    await expect(page.getByRole('heading', { name: 'Your account' })).toBeVisible();
    await expect(page.getByText(email, { exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Sign out' }).click();
    await page.goto('/account');
    await expect(page.getByRole('heading', { name: 'Sign in' })).toBeVisible();
});

test('storefront does not overflow on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 740 });
    await page.goto('/');
    await expect(page.getByRole('heading', { name: 'Jewellery Studio' })).toBeVisible();
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(overflow).toBe(false);
});
