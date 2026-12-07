import { defineConfig } from '@playwright/test';

/**
 * End-to-end suite. Runs against the `app-e2e` service (port 8001), which has
 * its own database that global-setup resets — dev data on :8000 is never touched.
 *
 *   docker compose --profile e2e up -d app-e2e
 *   npm run test:e2e            # run the suite
 *   npm run test:e2e:docs       # same, and refresh the manual's screenshots in docs/images
 */
export default defineConfig({
    testDir: './e2e/tests',
    globalSetup: './e2e/global-setup.js',
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    timeout: 60_000,
    expect: { timeout: 10_000 },
    reporter: [['list'], ['html', { outputFolder: 'e2e/report', open: 'never' }]],
    outputDir: 'e2e/results',
    use: {
        baseURL: process.env.E2E_BASE_URL || 'http://localhost:8001',
        // Use the locally installed Chrome so no browser download is needed.
        channel: process.env.E2E_CHANNEL || 'chrome',
        headless: true,
        locale: 'th-TH',
        timezoneId: 'Asia/Bangkok',
        viewport: { width: 1366, height: 820 },
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
});
