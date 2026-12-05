import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    use: {
        baseURL: process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8088',
        trace: 'off',
    },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'firefox', testMatch: '**/phase03.spec.ts', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', testMatch: '**/phase03.spec.ts', use: { ...devices['Desktop Safari'] } },
    ],
});
