import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { login, MOBILE, seed, shot, today, waitForModal, watchErrors } from '../helpers.js';

/**
 * The whole working day in one story:
 * import an order from CSV → create a trip → assign parcels → driver delivers
 * (COD, proof of delivery, QR lookup) → driver submits → admin closes → exports.
 */
test.describe.configure({ mode: 'serial' });

let admin;
let driver;
let adminErrors;
let driverErrors;
const state = {};

test.beforeAll(async ({ browser }) => {
    admin = await (await browser.newContext({ acceptDownloads: true })).newPage();
    driver = await (await browser.newContext({ viewport: MOBILE, hasTouch: true })).newPage();
    adminErrors = watchErrors(admin);
    driverErrors = watchErrors(driver);
    await login(admin, 'admin');
    await login(driver, 'driver');
});

test.afterAll(async () => {
    await admin?.context().close();
    await driver?.context().close();
});

test('แอดมินนำเข้าผู้รับจากไฟล์ CSV', async () => {
    await admin.goto('/admin/orders');
    await shot(admin, 'admin-orders-list');

    await admin.getByRole('link', { name: /นำเข้า CSV/ }).click();
    await expect(admin).toHaveURL(/\/admin\/orders\/import/);

    const [download] = await Promise.all([
        admin.waitForEvent('download'),
        admin.getByRole('link', { name: /ดาวน์โหลดไฟล์ตัวอย่าง/ }).first().click(),
    ]);
    const templatePath = await download.path();
    expect(readFileSync(templatePath, 'utf8')).toContain('receive_name,receive_mobile');

    await admin.locator('input[name="sender_name"]').fill('ร้านทดสอบ E2E');
    await admin.locator('input[name="sender_mobile"]').fill('0812345678');
    await admin.locator('input[name="file"]').setInputFiles(templatePath);
    await shot(admin, 'admin-orders-import-form', { fullPage: true });

    await admin.getByRole('button', { name: /นำเข้าข้อมูล/ }).click();
    await expect(admin.getByText(/นำเข้า 2 รายการสำเร็จ/)).toBeVisible();
    await shot(admin, 'admin-orders-import-success', { fullPage: true });

    state.orderId = admin.url().match(/\/admin\/orders\/(\d+)/)[1];
    const rows = await admin.request
        .get('/admin/orders/data', { params: { draw: 1, start: 0, length: 50, 'search[value]': 'ร้านทดสอบ E2E' } })
        .then((r) => r.json());
    state.parcelCodes = rows.data
        .filter((row) => row.actions.includes(`/admin/orders/${state.orderId}"`))
        .map((row) => row.parcel_code);
    expect(state.parcelCodes).toHaveLength(2);
});

test('แอดมินสร้างรอบจัดส่งและเลือกคนขับ', async () => {
    const { driverId } = seed();
    await admin.goto('/admin/trips');
    await shot(admin, 'admin-trips-list');

    await admin.goto('/admin/trips/create');
    await admin.locator('#trip_date').fill(today());
    await admin.locator('#driver_id').selectOption(String(driverId));
    await admin.locator('#area_name').fill('กรุงเทพฯ / เชียงใหม่');
    await shot(admin, 'admin-trip-create', { fullPage: true });

    await admin.getByRole('button', { name: /บันทึก/ }).click();
    await expect(admin).toHaveURL(/\/admin\/trips\/\d+$/);
    state.tripId = admin.url().match(/\/trips\/(\d+)$/)[1];
});

test('แอดมินเลือกพัสดุเข้ารอบและมอบหมายรอบ', async () => {
    await admin.goto(`/admin/trips/${state.tripId}/assign`);
    for (const code of state.parcelCodes) {
        await admin.locator('#filter_keyword').fill(code);
        await admin.locator('#apply_filters').click();
        const row = admin.locator('#assign_table tbody tr', { hasText: code });
        await expect(row).toHaveCount(1);
        await row.locator('input[type="checkbox"]').check();
    }
    await expect(admin.locator('#selected_count')).toHaveText('2');
    await shot(admin, 'admin-trip-assign', { fullPage: true });

    await admin.getByRole('button', { name: /เพิ่มพัสดุที่เลือก/ }).click();
    await expect(admin).toHaveURL(new RegExp(`/admin/trips/${state.tripId}`));

    await admin.goto(`/admin/trips/${state.tripId}`);
    await admin.getByRole('button', { name: /มอบหมายรอบ/ }).click();
    await admin.waitForLoadState('networkidle');
    await shot(admin, 'admin-trip-detail', { fullPage: true });
});

test('คนขับเห็นรอบงานและเริ่มจัดส่ง', async () => {
    await driver.goto('/driver');
    await shot(driver, 'driver-home');

    await driver.goto(`/driver/trips/${state.tripId}`);
    await driver.getByRole('button', { name: /เริ่ม/ }).first().click();
    await driver.waitForLoadState('networkidle');
    await expect(driver.locator('[data-parcel-code]')).toHaveCount(2);
    await shot(driver, 'driver-trip-started');
});

test('คนขับค้นหาพัสดุด้วยการสแกน QR (กรอกรหัสแทนกล้อง)', async () => {
    const lastCode = await driver.locator('[data-parcel-code]').last().getAttribute('data-parcel-code');
    await driver.getByRole('button', { name: /สแกน QR/ }).click();
    const modal = driver.locator('#driver-qr-modal');
    await expect(modal).toBeVisible();
    await modal.locator('input[type="text"], input[type="search"]').first().fill(lastCode);
    await shot(driver, 'driver-qr-scan');
    await modal.locator('input[type="text"], input[type="search"]').first().press('Enter');
    await expect(modal).toBeHidden();
    await expect(driver.locator(`[data-parcel-code="${lastCode}"]`)).toBeFocused();
});

test('คนขับบันทึกหลักฐานการส่ง (ลายเซ็นและชื่อผู้รับ) ก่อนส่งมอบ', async () => {
    const card = driver.locator('[data-parcel-code]').first();
    await card.getByRole('button', { name: /หลักฐานการส่ง/ }).click();
    const modal = await waitForModal(driver, '#driver-proof-modal');

    const canvas = modal.locator('canvas');
    const box = await canvas.boundingBox();
    await driver.mouse.move(box.x + 30, box.y + box.height * 0.7);
    await driver.mouse.down();
    await driver.mouse.move(box.x + box.width * 0.4, box.y + box.height * 0.3, { steps: 8 });
    await driver.mouse.move(box.x + box.width * 0.7, box.y + box.height * 0.75, { steps: 8 });
    await driver.mouse.move(box.x + box.width - 30, box.y + box.height * 0.35, { steps: 8 });
    await driver.mouse.up();
    await modal.locator('input[name="recipient_name"]').fill('สมชาย ใจดี');
    await shot(driver, 'driver-proof-of-delivery');

    await modal.getByRole('button', { name: /บันทึกหลักฐาน/ }).click();
    await expect(driver.getByText('บันทึกหลักฐานการส่งแล้ว')).toBeVisible();
    await expect(driver.getByText('✓ มีหลักฐานแล้ว')).toBeVisible();
    await driver.getByText('✓ มีหลักฐานแล้ว').scrollIntoViewIfNeeded();
    await shot(driver, 'driver-proof-saved');
});

test('คนขับเก็บเงิน COD และกดส่งสำเร็จทุกชิ้น', async () => {
    // Cards move to the "completed" list after delivery, so work by parcel code, not position.
    const codes = await driver.locator('[data-parcel-code]').evaluateAll(
        (cards) => cards.map((card) => card.dataset.parcelCode),
    );
    expect(codes).toHaveLength(2);

    for (const code of codes) {
        const card = driver.locator(`[data-parcel-code="${code}"]`);
        const collect = card.getByRole('button', { name: /เก็บเงิน/ });
        if (await collect.count()) {
            await card.scrollIntoViewIfNeeded();
            await shot(driver, 'driver-parcel-cod');
            await collect.click();
            await driver.waitForLoadState('networkidle');
            await expect(card).toContainText('เก็บเงิน COD แล้ว');
        }
        await card.locator('form button[type="submit"]', { hasText: 'ส่งสำเร็จ' }).click();
        await driver.waitForLoadState('networkidle');
    }

    await expect(driver.locator('form button[type="submit"]', { hasText: 'ส่งสำเร็จ' })).toHaveCount(0);
});

test('คนขับส่งยอดปิดรอบ', async () => {
    await driver.goto(`/driver/trips/${state.tripId}`);
    await driver.getByRole('button', { name: /ส่งยอด/ }).click();
    await driver.waitForLoadState('networkidle');
    await shot(driver, 'driver-trip-submitted');
    driverErrors();
});

test('แอดมินตรวจยอด ดูหลักฐาน และปิดรอบ', async () => {
    await admin.goto(`/admin/trips/${state.tripId}`);
    // Item actions (incl. proof thumbnails) sit in the responsive child row: expand it.
    const rowWithProof = admin.locator('#trip_items_table tbody tr', { has: admin.locator('img[src*="/proof/signature"]') }).first();
    await rowWithProof.locator('td').first().click();
    await expect(admin.locator('#trip_items_table tr.child img[src*="/proof/signature"]').first()).toBeVisible();
    await shot(admin, 'admin-trip-review', { fullPage: true });

    await admin.getByRole('button', { name: /ยืนยันและปิดรอบขนส่ง/ }).click();
    await admin.waitForLoadState('networkidle');
    await expect(admin.getByText(/เสร็จสิ้น|completed/i).first()).toBeVisible();
});

test('แอดมินส่งออก CSV และพิมพ์ใบปะหน้า', async () => {
    for (const path of [`/admin/trips/${state.tripId}/items/export/csv`, `/admin/trips/${state.tripId}/cod/export/csv`]) {
        const response = await admin.request.get(path);
        expect(response.status()).toBe(200);
        expect(response.headers()['content-type']).toContain('text/csv');
    }

    await admin.goto(`/admin/trips/${state.tripId}/labels`);
    await expect(admin.locator('svg').first()).toBeVisible();
    await shot(admin, 'admin-trip-labels', { fullPage: true });
});

test('ลูกค้าติดตามพัสดุที่ส่งแล้ว และแอดมินเห็นในบันทึกการใช้งาน', async () => {
    const page = await admin.context().newPage();
    const code = await admin.request.get(`/admin/trips/${state.tripId}/items/export/csv`)
        .then((r) => r.text())
        .then((csv) => csv.match(/P\d{4}[A-Z0-9]+/)[0]);
    await page.goto(`/tracking?q=${code}`);
    await expect(page.getByText(code).first()).toBeVisible();
    await page.close();

    await admin.goto('/admin/audit-logs');
    await expect(admin.locator('#audit_logs_table tbody')).toContainText('trip_item.pod_uploaded');
    await shot(admin, 'admin-audit-logs', { fullPage: true });
    adminErrors();
});
