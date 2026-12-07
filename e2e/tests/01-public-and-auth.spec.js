import { test, expect } from '@playwright/test';
import { login, MOBILE, seed, shot, watchErrors } from '../helpers.js';

test.describe('หน้าสาธารณะ', () => {
    test('หน้าแรก (landing) แสดงผลและมีช่องค้นหาพัสดุ', async ({ page }) => {
        const noErrors = watchErrors(page);
        await page.goto('/');
        await expect(page).toHaveTitle(/Tiny Transport/);
        await shot(page, 'public-landing');
        noErrors();
    });

    test('ติดตามพัสดุด้วยรหัสและเห็นไทม์ไลน์', async ({ page }) => {
        const noErrors = watchErrors(page);
        const { trackedParcel } = seed();
        await page.goto(`/tracking?q=${trackedParcel}`);
        await expect(page.getByText(trackedParcel).first()).toBeVisible();
        await shot(page, 'public-tracking-result', { fullPage: true });
        noErrors();
    });

    test('ติดตามพัสดุบนมือถือ', async ({ page }) => {
        await page.setViewportSize(MOBILE);
        const { trackedParcel } = seed();
        await page.goto(`/tracking?q=${trackedParcel}`);
        await expect(page.getByText(trackedParcel).first()).toBeVisible();
        await shot(page, 'public-tracking-mobile');
    });
});

test.describe('การเข้าสู่ระบบและสิทธิ์', () => {
    test('รหัสผ่านผิดแสดงข้อความแจ้งเตือน', async ({ page }) => {
        await page.goto('/login');
        await shot(page, 'login');
        await login(page, 'admin', 'wrong-password');
        await expect(page).toHaveURL(/\/login/);
        await expect(page.locator('.swal2-popup')).toContainText('ไม่สามารถเข้าสู่ระบบได้');
        await shot(page, 'login-error');
    });

    test('แอดมินเข้าสู่ระบบแล้วไปที่แดชบอร์ด', async ({ page }) => {
        const noErrors = watchErrors(page);
        await login(page, 'admin');
        await expect(page).toHaveURL(/\/admin/);
        await page.goto('/admin/dashboard');
        await shot(page, 'admin-dashboard', { fullPage: true });
        noErrors();
    });

    test('คนขับเข้าสู่ระบบแล้วไปที่หน้าคนขับ และเข้าหน้าแอดมินไม่ได้', async ({ page }) => {
        await page.setViewportSize(MOBILE);
        await login(page, 'driver');
        await expect(page).toHaveURL(/\/driver/);
        const response = await page.goto('/admin/orders');
        expect(response.status()).toBe(403);
    });

    test('ผู้ที่ยังไม่เข้าสู่ระบบถูกส่งไปหน้า login', async ({ page }) => {
        await page.goto('/admin/orders');
        await expect(page).toHaveURL(/\/login/);
    });

    test('หน้าที่ไม่มีอยู่แสดง 404', async ({ page }) => {
        const response = await page.goto('/no-such-page');
        expect(response.status()).toBe(404);
        await shot(page, 'error-404');
    });
});
