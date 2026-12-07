import { mkdirSync, readFileSync } from 'node:fs';
import { expect } from '@playwright/test';

export const MOBILE = { width: 390, height: 844 };
export const today = () => new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Bangkok' });

export function seed() {
    return JSON.parse(readFileSync('e2e/.state/seed.json', 'utf8'));
}

/**
 * Save a screenshot for the manual (docs/images/<name>.png) when DOCS_SCREENSHOTS=1.
 * Normal runs skip it so the images only change when the docs are refreshed on purpose.
 */
export async function shot(page, name, options = {}) {
    if (process.env.DOCS_SCREENSHOTS !== '1') {
        return;
    }
    mkdirSync('docs/images', { recursive: true });
    await page.waitForLoadState('networkidle').catch(() => {});
    const path = `docs/images/${name}.png`;
    // Long admin pages: capture just the content column — a full-page shot cuts the fixed sidebar short.
    const content = page.locator('.content-wrapper');
    if (options.fullPage && await content.count()) {
        await content.screenshot({ path, animations: 'disabled' });
        return;
    }
    await page.screenshot({ path, animations: 'disabled', ...options });
}

/** Fail the test on any uncaught JS error in the page. */
export function watchErrors(page) {
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('dialog', (dialog) => dialog.accept());
    return () => expect(errors, 'uncaught page errors').toEqual([]);
}

export async function login(page, username, password = 'password') {
    await page.goto('/login');
    await page.locator('input[name="username"]').fill(username);
    await page.locator('input[name="password"]').fill(password);
    await page.locator('form button[type="submit"]').click();
    await page.waitForLoadState('networkidle');
}

/** Wait until a Bootstrap 4 modal has finished its open animation. */
export async function waitForModal(page, selector) {
    await page.waitForFunction((sel) => {
        const modal = window.jQuery(sel);
        return modal.hasClass('show') && !modal.data('bs.modal')?._isTransitioning;
    }, selector);
    return page.locator(selector);
}
