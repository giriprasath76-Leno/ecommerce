import { chromium } from 'playwright';
import { mkdir, writeFile } from 'node:fs/promises';

const origin = process.env.PLAYWRIGHT_BASE_URL ?? 'http://app';
const folder = 'artifacts/phase-03';
await mkdir(`${folder}/performance`, { recursive: true });

const browser = await chromium.launch();
try {
    const results = [];
    for (let run = 0; run < 3; run += 1) {
        const page = await browser.newPage({
            viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true,
        });
        const session = await page.context().newCDPSession(page);
        await session.send('Network.enable');
        await session.send('Network.setCacheDisabled', { cacheDisabled: true });
        await session.send('Network.emulateNetworkConditions', {
            offline: false, latency: 150, downloadThroughput: 1_600_000 / 8, uploadThroughput: 750_000 / 8,
        });
        await session.send('Emulation.setCPUThrottlingRate', { rate: 4 });
        await page.addInitScript(() => {
            window.lab = { lcp: null, shifts: [], interactions: [] };
            new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) window.lab.lcp = entry.startTime;
            }).observe({ type: 'largest-contentful-paint', buffered: true });
            new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) if (!entry.hadRecentInput) window.lab.shifts.push([entry.startTime, entry.value]);
            }).observe({ type: 'layout-shift', buffered: true });
            new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) if (entry.interactionId) window.lab.interactions.push(entry.duration);
            }).observe({ type: 'event', buffered: true, durationThreshold: 16 });
        });
        await page.goto(origin, { waitUntil: 'networkidle' });
        const menu = page.getByText('Menu', { exact: true }).first();
        if (await menu.isVisible()) await menu.click();
        await page.waitForTimeout(500);
        results.push(await page.evaluate(() => {
            let cls = 0;
            let sum = 0;
            let start = -Infinity;
            let previous = -Infinity;
            for (const [time, value] of window.lab.shifts) {
                if (time - start > 5000 || time - previous > 1000) {
                    start = time;
                    sum = 0;
                }
                sum += value;
                cls = Math.max(cls, sum);
                previous = time;
            }
            const nav = performance.getEntriesByType('navigation')[0];
            const transferBytes = nav.transferSize + performance.getEntriesByType('resource')
                .reduce((total, entry) => total + entry.transferSize, 0);
            return {
                lcpMs: window.lab.lcp === null ? null : Math.round(window.lab.lcp),
                cls: Math.round(cls * 10000) / 10000,
                longestObservedInteractionMs: window.lab.interactions.length ? Math.max(...window.lab.interactions) : null,
                transferBytes,
            };
        }));
        await page.close();
    }
    const output = { browser: browser.version(), profile: '390×844 / DPR 2 / 4× CPU / 150 ms / 1.6 Mbps down / 0.75 Mbps up / cold context', results };
    await writeFile(`${folder}/performance/mobile-lab.json`, JSON.stringify(output, null, 2) + '\n');
    console.log(JSON.stringify(output, null, 2));
} finally {
    await browser.close();
}

