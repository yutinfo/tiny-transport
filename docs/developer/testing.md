# การทดสอบ

[สารบัญเอกสาร](../README.md)

ระบบมีการทดสอบ 2 ชั้น

| ชั้น | เครื่องมือ | ทดสอบอะไร | ฐานข้อมูล |
| --- | --- | --- | --- |
| Feature / Unit | PHPUnit (ใน Docker) | controller, สิทธิ์การเข้าถึง, validation, service | `tiny_transport_testing` |
| End-to-end | Playwright (บน host) | ผู้ใช้คลิกจริงในเบราว์เซอร์ ครบวงจรตั้งแต่สร้างออเดอร์ถึงปิดรอบ | `tiny_transport_e2e` |

ทั้งสองชุดใช้ฐานข้อมูลของตัวเอง **ไม่แตะข้อมูลในฐานพัฒนา** (`tiny_transport`)

## PHPUnit

```bash
docker compose exec app php artisan test
docker compose exec app php artisan test --filter=SecurityHardeningTest
```

เทสต์อยู่ใน `tests/Feature` และ `tests/Unit` ทุกฟีเจอร์ที่เกี่ยวกับคนขับต้องมีเทสต์ว่า **คนขับคนอื่นเข้าถึงรอบหรือพัสดุที่ไม่ใช่ของตัวเองไม่ได้**

## Playwright E2E

### เตรียมครั้งแรก

1. ติดตั้งแพ็กเกจฝั่ง host: `npm install`
2. ใช้ Google Chrome ที่ติดตั้งในเครื่อง (`channel: 'chrome'`) จึงไม่ต้องดาวน์โหลดเบราว์เซอร์เพิ่ม
3. เปิดเซิร์ฟเวอร์ทดสอบ (โค้ดชุดเดียวกับ `app` แต่ใช้ฐานข้อมูลแยก ฟังที่ `127.0.0.1:8001`)

   ```bash
   docker compose --profile e2e up -d app-e2e
   docker compose exec app-e2e composer install   # ครั้งแรกเท่านั้น (ต้องมี dev dependencies)
   ```

   ถ้าสร้าง MySQL volume ไว้ก่อนมีไฟล์ `docker/mysql/init/01-testing-db.sql` เวอร์ชันล่าสุด ให้สร้างฐาน `tiny_transport_e2e` และ GRANT ให้ user ของแอปเองครั้งเดียว

### รัน

```bash
npm run test:e2e                         # ทั้งชุด
npx playwright test e2e/tests/02-delivery-lifecycle.spec.js
npx playwright test --headed             # เปิดหน้าต่างเบราว์เซอร์ให้ดู
npx playwright show-report e2e/report    # รายงาน HTML หลังรัน
```

ก่อนเริ่ม `e2e/global-setup.js` จะรัน `migrate:fresh --seed` ใน `app-e2e` แล้วเขียนข้อมูลอ้างอิง (คนขับ รหัสพัสดุตัวอย่าง) ลง `e2e/.state/seed.json`

| ตัวแปร | ผล |
| --- | --- |
| `E2E_SKIP_RESET=1` | ข้ามการล้างฐานข้อมูล (รันซ้ำเร็วขึ้น) |
| `E2E_BASE_URL` | ชี้ไปเซิร์ฟเวอร์อื่น ค่าเริ่มต้น `http://localhost:8001` |
| `DOCS_SCREENSHOTS=1` | บันทึกภาพหน้าจอลง `docs/images/` |

### ชุดทดสอบ

| ไฟล์ | ครอบคลุม |
| --- | --- |
| `01-public-and-auth.spec.js` | หน้าแรก ติดตามพัสดุ (คอม/มือถือ) login สำเร็จ/ผิด สิทธิ์คนขับ (403) guest redirect หน้า 404 |
| `02-delivery-lifecycle.spec.js` | วงจรเต็ม: นำเข้า CSV → สร้างรอบ → เลือกพัสดุ → มอบหมาย → คนขับเริ่มรอบ → ค้นหาด้วย QR → หลักฐานการส่ง → เก็บ COD → ส่งสำเร็จ → ส่งยอด → แอดมินตรวจและปิดรอบ → export CSV / label → ติดตามสาธารณะ → audit log |
| `03-admin-features.spec.js` | สร้างออเดอร์ด้วยฟอร์ม ค่าใช้จ่ายรอบ เพิ่มคนขับพร้อมบัญชี เพิ่มผู้ใช้ (นโยบายรหัสผ่าน) ค้นหาพัสดุและแจ้งลูกค้า ผู้ติดต่อ ประวัติและโปรไฟล์คนขับ |

ทุกเทสต์ตรวจว่า **ไม่มี JavaScript error** ในหน้า (`watchErrors` ใน `e2e/helpers.js`)

### อัปเดตภาพหน้าจอในคู่มือ

ภาพทั้งหมดใน `docs/images/` มาจากชุด E2E — เมื่อหน้าตาเปลี่ยน รันคำสั่งเดียวแล้ว commit ภาพใหม่

```bash
npm run test:e2e:docs
```

ภาพถ่ายด้วยฟังก์ชัน `shot(page, 'ชื่อไฟล์')` ใน `e2e/helpers.js` ถ้าต้องการภาพใหม่ในคู่มือ ให้เพิ่ม `shot()` ในเทสต์ที่เกี่ยวข้อง แล้วอ้างอิงในไฟล์ Markdown ด้วย `../images/ชื่อไฟล์.png`

### เขียนเทสต์ใหม่

- ใช้ข้อมูลที่ไม่ซ้ำกันทุกครั้งที่รัน (ดูตัวแปร `run` ใน `03-admin-features.spec.js`) เพื่อให้รันซ้ำได้โดยไม่ต้องล้างฐาน
- หา element ด้วยข้อความที่ผู้ใช้เห็น (`getByRole`, `getByText`) ก่อน id
- Bootstrap modal: รอให้เปิดเสร็จด้วย `waitForModal()` ก่อนกรอกข้อมูล
- ตาราง DataTables โหลดแบบ AJAX — รอแถวแรกปรากฏก่อนคลิก

## ก่อน merge

```bash
docker compose exec app php artisan test
npm run build
npm run test:e2e
```
