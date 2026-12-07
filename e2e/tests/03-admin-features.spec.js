import { test, expect } from '@playwright/test';
import { login, MOBILE, shot, watchErrors } from '../helpers.js';

// Unique per run so the suite can be re-run without resetting the database.
const run = Date.now().toString().slice(-6);

/** Screens an office user touches day to day, one test per feature. */
test.describe('งานแอดมิน', () => {
    let noErrors;

    test.beforeEach(async ({ page }) => {
        noErrors = watchErrors(page);
        await login(page, 'admin');
    });

    test.afterEach(() => noErrors());

    test('สร้างออเดอร์ด้วยฟอร์ม (ผู้ฝาก + ผู้รับ)', async ({ page }) => {
        await page.goto('/admin/orders/create');

        await page.locator('#sender_name').fill('บริษัท ตัวอย่าง จำกัด');
        await page.locator('#sender_mobile').fill(`082${run}3`);

        await page.locator('#receive_name').fill('วิภา สุขใจ');
        await page.locator('#receive_mobile').fill(`086${run}4`);
        await page.locator('#receive_address').fill('99/1 ถนนพระอาทิตย์');
        await page.locator('#receive_province').selectOption({ label: 'กรุงเทพมหานคร' });
        await expect(page.locator('#receive_amphure option', { hasText: 'เขตพระนคร' })).toHaveCount(1);
        await page.locator('#receive_amphure').selectOption({ label: 'เขตพระนคร' });
        await expect(page.locator('#receive_district option', { hasText: 'ชนะสงคราม' })).toHaveCount(1);
        await page.locator('#receive_district').selectOption({ label: 'ชนะสงคราม' });
        await expect(page.locator('#receive_zip_code')).not.toHaveValue('');
        await page.locator('#parcel_description').fill('หนังสือ 2 เล่ม');
        await page.locator('#parcel_pice').fill('320');
        await page.locator('label[for="payment_type2"]').click();
        await expect(page.locator('#payment_type2')).toBeChecked();

        await page.locator('#new_receiver').click();
        await expect(page.locator('#table_tbody_receivers tr')).toHaveCount(1);
        await expect(page.locator('#table_tbody_receivers')).toContainText('วิภา สุขใจ');
        await shot(page, 'admin-order-create', { fullPage: true });

        await page.locator('.btn-save').click();
        await expect(page).toHaveURL(/\/admin\/orders$/, { timeout: 15_000 });
    });

    test('บันทึกค่าใช้จ่ายของรอบจัดส่ง', async ({ page }) => {
        // Costs can only be added to an open trip; pick the first one that is.
        await page.goto('/admin/trips');
        await expect(page.locator('#trips_table tbody a[href*="/admin/trips/"]').first()).toBeVisible();
        const tripLinks = await page.locator('#trips_table tbody a[href*="/admin/trips/"]').evaluateAll(
            (links) => [...new Set(links.map((a) => a.href).filter((href) => /\/admin\/trips\/\d+$/.test(href)))],
        );
        let form;
        for (const href of tripLinks) {
            await page.goto(href);
            form = page.locator('form.ta-trip-cost-form');
            if (await form.count()) break;
        }
        expect(await form.count(), 'an open trip with the cost form').toBe(1);
        await form.locator('#cost_type').selectOption({ index: 1 });
        await form.locator('[name="description"]').fill(`เติมน้ำมันรอบเช้า ${run}`);
        await form.locator('[name="amount"]').fill('450');
        await shot(page, 'admin-trip-costs', { fullPage: true });
        await form.getByRole('button', { name: /เพิ่มค่าใช้จ่าย/ }).click();
        await expect(page.getByRole('cell', { name: `เติมน้ำมันรอบเช้า ${run}` })).toBeVisible();
    });

    test('เพิ่มคนขับพร้อมบัญชีเข้าสู่ระบบ', async ({ page }) => {
        await page.goto('/admin/drivers');
        await shot(page, 'admin-drivers-list');

        await page.goto('/admin/drivers/create');
        await page.locator('[name="name"]').fill(`ประเสริฐ${run}`);
        await page.locator('[name="last_name"]').fill('ขับดี');
        await page.locator('[name="mobile"]').fill(`089${run}0`);
        await page.locator('[name="license_plate"]').fill('2กข 4567');
        await page.locator('[name="area_name"]').fill('นนทบุรี');
        await page.locator('[name="account_mode"][value="create"]').check();
        await page.locator('[name="username"]').fill(`driver.${run}`);
        await page.locator('[name="password"]').fill('Driver2026');
        await page.locator('[name="password_confirmation"]').fill('Driver2026');
        await shot(page, 'admin-driver-create', { fullPage: true });

        await page.locator('button[type="submit"]').last().click();
        await expect(page.getByText(`ประเสริฐ${run}`).first()).toBeVisible();
        await expect(page).not.toHaveURL(/\/create$/);
    });

    test('รหัสผ่านอ่อนถูกปฏิเสธเมื่อสร้างผู้ใช้ และรหัสผ่านที่ดีผ่าน', async ({ page }) => {
        await page.goto('/admin/users');
        await shot(page, 'admin-users-list');

        await page.goto('/admin/users/create');
        await page.locator('[name="username"]').fill(`staff.${run}`);
        await page.locator('[name="name"]').fill('พนักงาน');
        await page.locator('[name="last_name"]').fill('ทดสอบ');
        await page.locator('[name="email"]').fill(`staff.${run}@gmail.com`);
        await page.locator('[name="status"]').selectOption('active');
        await page.locator('[name="role_name"]').selectOption('staff');
        await page.locator('[name="password"]').fill('password');
        await page.getByRole('button', { name: /บันทึก/ }).click();
        await expect(page.locator('.invalid-feedback, .text-danger, .alert-danger').first()).toBeVisible();
        await shot(page, 'admin-user-weak-password', { fullPage: true });

        // The form keeps everything except the password after a failed save.
        await expect(page.locator('[name="role_name"]')).toHaveValue('staff');
        await expect(page.locator('[name="status"]')).toHaveValue('active');
        await page.locator('[name="password"]').fill('Staff2026');
        await page.getByRole('button', { name: /บันทึก/ }).click();
        await expect(page).toHaveURL(/\/admin\/users$/);
        await expect(page.getByRole('cell', { name: `staff.${run}`, exact: true })).toBeVisible();
    });

    test('ค้นหาพัสดุ ดูไทม์ไลน์ และบันทึกการแจ้งลูกค้า', async ({ page }) => {
        await page.goto('/admin/parcels/search');
        await shot(page, 'admin-parcel-search');
        const trackingLink = page.locator('#parcel_table a[href*="/tracking"]').first();
        await expect(trackingLink).toBeVisible();
        await trackingLink.click();
        await expect(page).toHaveURL(/\/admin\/parcels\/\d+\/tracking/);

        await page.locator('#channel').selectOption({ index: 1 });
        await page.locator('#recipient').fill('0861234567');
        await page.locator('#message').fill('พัสดุของคุณออกจัดส่งแล้ววันนี้');
        await shot(page, 'admin-parcel-tracking', { fullPage: true });
        await page.locator('#message').locator('xpath=ancestor::form').locator('button[type="submit"]').click();
        await expect(page.getByText('พัสดุของคุณออกจัดส่งแล้ววันนี้').first()).toBeVisible();
    });

    test('สมุดรายชื่อผู้ติดต่อ', async ({ page }) => {
        await page.goto('/admin/contacts');
        await expect(page.locator('table')).toBeVisible();
        await shot(page, 'admin-contacts');
    });
});

test.describe('ประวัติและโปรไฟล์คนขับ', () => {
    test.use({ viewport: MOBILE, hasTouch: true });

    test('คนขับดูประวัติรอบงานและโปรไฟล์', async ({ page }) => {
        const noErrors = watchErrors(page);
        await login(page, 'driver');
        await page.goto('/driver/trips/history');
        await shot(page, 'driver-history');
        await page.goto('/driver/profile');
        await shot(page, 'driver-profile');
        noErrors();
    });
});

