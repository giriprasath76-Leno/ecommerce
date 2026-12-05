import { chromium } from 'playwright';
import { mkdir, writeFile } from 'node:fs/promises';

const origin = process.env.PLAYWRIGHT_BASE_URL ?? 'http://app';
await mkdir('artifacts/phase-07/performance', { recursive: true });

function percentile(values, p) {
    const sorted = [...values].sort((a, b) => a - b);
    const index = Math.min(sorted.length - 1, Math.ceil((p / 100) * sorted.length) - 1);
    return Math.round(sorted[index] * 100) / 100;
}

const browser = await chromium.launch();
try {
    const routes = ['/', '/collections', '/pieces/contour-ring'];
    const routeMetrics = {};

    for (const path of routes) {
        const samples = [];
        for (let run = 0; run < 2; run += 1) {
            const page = await browser.newPage({
                viewport: { width: 390, height: 844 },
                deviceScaleFactor: 2,
                isMobile: true,
                hasTouch: true,
            });
            const session = await page.context().newCDPSession(page);
            await session.send('Network.enable');
            await session.send('Network.setCacheDisabled', { cacheDisabled: true });
            await session.send('Network.emulateNetworkConditions', {
                offline: false,
                latency: 150,
                downloadThroughput: 1_600_000 / 8,
                uploadThroughput: 750_000 / 8,
            });
            await session.send('Emulation.setCPUThrottlingRate', { rate: 4 });
            await page.addInitScript(() => {
                window.lab = { lcp: null, shifts: [] };
                new PerformanceObserver((list) => {
                    for (const entry of list.getEntries()) window.lab.lcp = entry.startTime;
                }).observe({ type: 'largest-contentful-paint', buffered: true });
                new PerformanceObserver((list) => {
                    for (const entry of list.getEntries()) if (!entry.hadRecentInput) window.lab.shifts.push(entry.value);
                }).observe({ type: 'layout-shift', buffered: true });
            });
            await page.goto(`${origin}${path}`, { waitUntil: 'networkidle' });
            await page.waitForTimeout(300);
            samples.push(await page.evaluate(() => {
                const nav = performance.getEntriesByType('navigation')[0];
                const transferBytes = nav.transferSize + performance.getEntriesByType('resource')
                    .reduce((total, entry) => total + entry.transferSize, 0);
                const cls = window.lab.shifts.reduce((sum, v) => sum + v, 0);
                return {
                    lcpMs: window.lab.lcp === null ? null : Math.round(window.lab.lcp),
                    cls: Math.round(cls * 10000) / 10000,
                    transferBytes,
                    transferKB: Math.round((transferBytes / 1024) * 10) / 10,
                };
            }));
            await page.close();
        }
        routeMetrics[path] = samples;
    }

    // Measure local API p95 latency proxy (20 requests each).
    const catalogueLatencies = [];
    for (let i = 0; i < 20; i += 1) {
        const t0 = performance.now();
        const res = await fetch(`${origin}/api/v1/products?category=rings&availability=in-stock`);
        await res.text();
        catalogueLatencies.push(performance.now() - t0);
    }

    const healthLatencies = [];
    for (let i = 0; i < 20; i += 1) {
        const t0 = performance.now();
        const res = await fetch(`${origin}/api/v1/health`);
        await res.text();
        healthLatencies.push(performance.now() - t0);
    }

    const report = {
        timestampUtc: new Date().toISOString(),
        browser: browser.version(),
        note: 'Local Docker lab proxy only. Field p75 Core Web Vitals and 200-session staging load remain post-staging/launch gates (NFR-01, NFR-05).',
        budgets: { lcpMaxMs: 2500, clsMax: 0.1, transferMaxBytes: 1_572_864, catalogueApiP95MaxMs: 500 },
        routes: routeMetrics,
        apiLatencyProxyMs: {
            catalogueProductsP95Ms: percentile(catalogueLatencies, 95),
            healthP95Ms: percentile(healthLatencies, 95),
            sampleCount: 20,
        },
    };

    await writeFile('artifacts/phase-07/performance/lab-metrics.json', JSON.stringify(report, null, 2) + '\n');
    console.log(JSON.stringify(report, null, 2));
} finally {
    await browser.close();
}
