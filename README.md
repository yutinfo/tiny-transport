# Tiny Transport

ระบบจัดการขนส่งและพัสดุขนาดเล็ก พัฒนาด้วย Laravel 13 — มีหน้าเว็บสาธารณะ (landing + ติดตามพัสดุ) ธีม tech-blue ด้วย Vue 3, หน้าแอดมินบน AdminLTE 3 สำหรับสร้างใบสั่งงาน รับพัสดุ จัดรอบจัดส่ง จัดการคนขับ และสรุปข้อมูล COD/ต้นทุน พร้อม driver portal สำหรับพนักงานขับรถ

## Features

### Public (ไม่ต้องเข้าสู่ระบบ)
- **Landing Page** (`/`) - หน้าแรกบริษัท ธีม tech-blue พร้อมช่องค้นหาพัสดุ ลิงก์เข้าสู่ระบบพนักงาน (ผู้ใช้ที่ login อยู่จะถูกส่งไป dashboard ของตนเอง)
- **Parcel Tracking** (`/tracking`) - ติดตามพัสดุด้วยรหัส รองรับหลายรหัสพร้อมกัน (สูงสุด 10), ไทม์ไลน์สถานะ, แชร์ลิงก์ `?q=CODE1,CODE2` (เส้นทางเดิม `/web` redirect มาที่นี่)

### Admin (`/admin/*`)
- **Orders & Order Receive** - สร้างใบสั่งงานขนส่ง บันทึกรายการผู้รับหลายรายการต่อออเดอร์ และลบรายการรับงานได้
- **นำเข้าผู้รับจาก CSV** (`/admin/orders/import`) - สร้าง 1 ออเดอร์พร้อมผู้รับสูงสุด 500 รายการจากไฟล์ CSV (มีไฟล์ตัวอย่างให้ดาวน์โหลด) ถ้ามีแถวผิดจะไม่บันทึกเลยและแจ้งเลขแถวที่ผิด
- **Contacts** - จัดการข้อมูลผู้ติดต่อ พร้อม API สำหรับค้นหา/แนะนำข้อมูลผู้ติดต่อ
- **Dashboard** - สรุปยอดพัสดุ รายรับ COD สถานะจัดส่ง สถานะรอบขนส่ง และรายการล่าสุด
- **Trip Management** - สร้างรอบจัดส่ง มอบหมายพัสดุเข้ารอบ เริ่มรอบ ปิดรอบ ยกเลิกรอบ และแก้ไขข้อมูลรอบ
- **Driver Management** - ฐานข้อมูลคนขับรถ (master data) ที่ `/admin/drivers`: CRUD ค้นหา/กรอง ผูกบัญชี login (สร้างใหม่/ผูกบัญชีเดิม), รีเซ็ตรหัสผ่าน, ปิด/เปิดใช้งาน (ซิงก์สถานะบัญชี login), สถิติการจัดส่ง และตอนสร้างรอบเลือกคนขับจุดเดียวด้วย Select2 พร้อมสถานะ ว่าง/ไม่ว่าง ของวันนั้น (staff ดูได้, admin จัดการได้)
- **COD & Cost Tracking** - บันทึกยอดเก็บเงินปลายทาง ยอดที่เก็บได้ ต้นทุนรอบจัดส่ง และสรุปกำไร/ขาดทุน
- **Parcel Labels & QR** - พิมพ์ใบปะหน้าพัสดุจากออเดอร์หรือรอบจัดส่ง พร้อม QR สำหรับติดตามพัสดุ
- **Parcel Tracking (ภายใน)** - ค้นหา/ดูไทม์ไลน์พัสดุจากรหัสพัสดุ และบันทึกประวัติการแจ้งเตือนลูกค้า
- **Server-side DataTables** - ตารางหลัก (ออเดอร์, รอบจัดส่ง, เลือกพัสดุเข้ารอบ, พัสดุในรอบ, ค้นหาพัสดุ) โหลด/ค้นหา/เรียงผ่าน AJAX endpoint `*/data`
- **CSV Export** - ส่งออกรายการรอบจัดส่ง รายการพัสดุในรอบ และสรุป COD เป็น CSV (กันสูตร Excel/CSV injection)
- **Audit Log** (`/admin/audit-logs`, admin) - บันทึกการเข้าสู่ระบบ/ออกจากระบบ/login ล้มเหลว/ถูกล็อก และการสร้าง-แก้ไข-ลบ ออเดอร์ ผู้รับ รอบจัดส่ง พัสดุในรอบ (รวมยอด COD) คนขับ และผู้ใช้ พร้อม IP — ค่าลับถูกปิดบัง และลบรายการเก่ากว่า 365 วันอัตโนมัติ

### Driver Portal (`/driver/*`)
- มุมมอง mobile-first ของพนักงานขับรถ: รายการรอบที่ได้รับมอบหมาย เริ่มรอบ อัปเดตสถานะจัดส่ง/การเก็บเงิน COD และส่งยอดปิดรอบ — เห็นเฉพาะรอบของตนเอง
- **หลักฐานการส่ง (POD)** - ถ่ายรูปพัสดุ ให้ผู้รับเซ็นชื่อบนจอ และบันทึกชื่อผู้รับ — ไฟล์เก็บแบบ private ดูได้เฉพาะคนขับเจ้าของรอบและแอดมิน/พนักงาน
- **สแกน QR** - สแกน QR บนใบปะหน้าด้วยกล้องมือถือ (หรือพิมพ์รหัส) เพื่อเลื่อนไปที่พัสดุนั้นในรอบ

### อื่นๆ
- **Location API** - API จังหวัด อำเภอ และตำบล สำหรับฟอร์มที่อยู่

## Tech Stack

- **Backend:** Laravel 13, PHP 8.6 (รองรับ 8.3+)
- **Auth/API:** Laravel Sanctum 4
- **Frontend:** Vite 8 (laravel-vite-plugin), Sass
- **UI (admin/driver):** AdminLTE 3.2, Bootstrap 4.6, jQuery 3.8
- **UI (public pages):** Vue 3.5 SPA แยก entry ต่อหน้า (`resources/js/landing/app.js`, `resources/js/tracking/app.js`)
- **Database:** MySQL 8.4 LTS
- **Docker:** PHP 8.6 Apache, MySQL 8.4

ชื่อแบรนด์ทั้งระบบอ่านจาก `APP_NAME` ใน `.env` (`config('app.name')`) — เปลี่ยนชื่อบริษัทได้ที่จุดเดียว

## Requirements

- PHP 8.3+ (แนะนำ 8.6) พร้อม ext `intl`, `mbstring`, `pdo_mysql`, `zip`
- Composer 2
- MySQL 8.4
- Node.js 22+ + npm
- Docker + Docker Compose ถ้ารันด้วย Docker

## Local Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

ตั้งค่า `.env` ให้ตรงกับฐานข้อมูลที่ใช้งาน จากนั้น:

```bash
php artisan migrate
php artisan db:seed          # local/testing เท่านั้น — สร้างบัญชีและข้อมูลตัวอย่าง
npm run build                # หรือ npm run dev ระหว่างพัฒนา (Vite dev server + hot reload)
php artisan serve
```

เปิดแอปที่ `http://localhost:8000`

> **ความปลอดภัย:** `db:seed` สร้างบัญชีตัวอย่าง (`admin` / `password` ฯลฯ) **เฉพาะเมื่อ `APP_ENV` เป็น `local` หรือ `testing`** — ระบบจริงจะได้แค่ข้อมูลจังหวัด/อำเภอ/ตำบล ให้สร้างผู้ดูแลคนแรกด้วย
>
> ```bash
> php artisan user:create-admin <username> --email=you@example.com
> ```
>
> คำสั่งจะถามรหัสผ่านแบบซ่อน (อย่างน้อย 8 ตัว มีทั้งตัวอักษรและตัวเลข)

## Docker

`docker-compose.yml` ไม่มีรหัสผ่านฝังไว้แล้ว — ต้องตั้งค่าใน `.env` ก่อน (compose จะไม่ยอมเริ่มถ้าขาด) ดูบล็อก Docker ใน `.env.example`:

```dotenv
APP_KEY=base64:...            # สร้างด้วยคำสั่งด้านล่าง
DOCKER_DB_PASSWORD=...        # รหัสผ่าน user ของแอป
DOCKER_DB_ROOT_PASSWORD=...   # รหัสผ่าน root ของ MySQL
```

```bash
docker run --rm php:8.6-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

จากนั้น:

```bash
npm install && npm run build
docker compose up -d --build
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed      # dev เท่านั้น
```

เปิดแอปที่ `http://localhost:8000` — MySQL เปิดที่ `127.0.0.1:33306` (เฉพาะเครื่องตัวเอง) และ `APP_DEBUG` ปิดเป็นค่าเริ่มต้น

คำสั่งที่ใช้บ่อย:

```bash
docker compose logs app
docker compose exec app php artisan test    # ใช้ฐานข้อมูลแยก tiny_transport_testing
docker compose down
```

## Frontend Assets

- Sass หลัก: `resources/sass/app.scss` (ธีมแอดมินอยู่ใน `_modern-ui.scss`, driver portal ใน `_driver.scss`, หน้า login ใน `_login.scss`)
- JS แอดมิน/คนขับ: `resources/js/app.js` (Bootstrap + AdminLTE) — jQuery โหลดเป็น script ปกติจาก `public/plugins/jquery` ก่อนปลั๊กอิน
- Vue public pages: `resources/js/landing/`, `resources/js/tracking/` — แต่ละหน้าเป็น Vite entry แยกของตัวเอง
- ปลั๊กอิน AdminLTE ที่ใช้ (DataTables, Select2, SweetAlert2 ฯลฯ) ถูกคัดลอกจาก `node_modules/admin-lte` ไป `public/plugins` ตอน `npm run build` (`scripts/sync-plugins.mjs`)

```bash
npm run dev      # Vite dev server + hot reload
npm run build    # sync plugins + build ไป public/build
```

ห้ามแก้ไฟล์ที่ build แล้ว (`public/build/**`, `public/plugins/**`) โดยตรง ให้แก้ source แล้ว build ใหม่แทน

## Main Web Routes

### Public

| Method | Path | Description |
| --- | --- | --- |
| GET | `/` | Landing page (guest); ผู้ใช้ที่ login จะ redirect ไป dashboard ตาม role |
| GET | `/tracking` | หน้าติดตามพัสดุ รองรับ `?q=CODE1,CODE2` |
| GET | `/web` | เส้นทางเดิม — 301 redirect ไป `/tracking` (คง query string) |
| GET/POST | `/login` | หน้าเข้าสู่ระบบและ action login |
| POST | `/logout` | ออกจากระบบ |

### Admin

| Method | Path | Description |
| --- | --- | --- |
| GET | `/admin/dashboard` | Dashboard และสถิติการจัดส่ง |
| GET/POST | `/admin/orders` | รายการออเดอร์และสร้างออเดอร์ |
| GET | `/admin/orders/{order}/labels` | พิมพ์ label ของออเดอร์ |
| DELETE | `/admin/order-receive/{id}` | ลบรายการรับพัสดุ |
| GET/POST | `/admin/contacts` | จัดการข้อมูลผู้ติดต่อ |
| GET/POST | `/admin/users` | จัดการผู้ใช้งาน เฉพาะ admin |
| GET | `/admin/audit-logs` | บันทึกการใช้งาน (audit log) เฉพาะ admin |
| GET/POST | `/admin/orders/import` | นำเข้าผู้รับจาก CSV (+ `/import/template` ไฟล์ตัวอย่าง) |
| GET | `/admin/trip-items/{tripItem}/proof/{photo\|signature}` | ดูไฟล์หลักฐานการส่ง |
| GET | `/admin/drivers` | รายการคนขับรถ (admin, staff) |
| GET/POST | `/admin/drivers/create`, `/admin/drivers` | สร้างคนขับ + ผูกบัญชี login (admin) |
| GET/PUT/DELETE | `/admin/drivers/{driver}` | ดู/แก้ไข/ลบคนขับ (ดู: admin+staff, แก้/ลบ: admin) |
| POST | `/admin/drivers/{driver}/toggle-status` | เปิด/ปิดใช้งานคนขับ + ซิงก์บัญชี login (admin) |
| POST | `/admin/drivers/{driver}/reset-password` | รีเซ็ตรหัสผ่านบัญชีคนขับ (admin) |
| GET | `/admin/api/drivers/availability` | สถานะ ว่าง/ไม่ว่าง ของคนขับตามวันที่ (admin, staff) |
| GET/POST | `/admin/trips` | รายการและสร้างรอบจัดส่ง |
| GET | `/admin/trips/export/csv` | Export รายการรอบจัดส่ง |
| GET/POST | `/admin/trips/{trip}` | ดูและบันทึกข้อมูลรอบจัดส่ง |
| GET | `/admin/trips/{trip}/assign` | เลือกพัสดุเข้ารอบจัดส่ง |
| POST | `/admin/trips/{trip}/assign-items` | เพิ่มพัสดุเข้ารอบจัดส่ง |
| POST | `/admin/trips/{trip}/assign-status` | เปลี่ยนสถานะรอบเป็น assigned |
| POST | `/admin/trips/{trip}/start` | เริ่มรอบจัดส่ง |
| POST | `/admin/trips/{trip}/complete` | ปิดรอบจัดส่ง |
| POST | `/admin/trips/{trip}/cancel` | ยกเลิกรอบจัดส่ง |
| GET | `/admin/trips/{trip}/driver` | Driver View |
| GET | `/admin/trips/{trip}/labels` | พิมพ์ label ของพัสดุในรอบ |
| POST | `/admin/trips/{trip}/costs` | บันทึกต้นทุนรอบจัดส่ง |
| GET | `/admin/trips/{trip}/items/export/csv` | Export พัสดุในรอบ |
| GET | `/admin/trips/{trip}/cod/export/csv` | Export สรุป COD |
| POST | `/admin/trip-items/{tripItem}/delivery-status` | อัปเดตสถานะจัดส่ง |
| POST | `/admin/trip-items/{tripItem}/payment-status` | อัปเดตสถานะชำระเงิน |
| GET | `/admin/parcels/search` | ค้นหาพัสดุ |
| GET | `/admin/parcels/code/{parcelCode}` | เปิดหน้าติดตามจากรหัสพัสดุ |
| GET | `/admin/parcels/{orderReceive}/tracking` | ไทม์ไลน์ติดตามพัสดุ |
| POST | `/admin/parcels/{orderReceive}/notifications` | บันทึกประวัติแจ้งเตือนลูกค้า |

ตารางหลักของแอดมิน (ออเดอร์, รอบจัดส่ง, เลือกพัสดุเข้ารอบ, พัสดุในรอบ, ค้นหาพัสดุ) มี endpoint คู่กันรูปแบบ `GET .../data` สำหรับ DataTables server-side

### Driver Portal

| Method | Path | Description |
| --- | --- | --- |
| GET | `/driver` | หน้ารายการรอบขนส่งของคนขับ |
| GET | `/driver/trips/{trip}` | หน้ารายละเอียดรอบขนส่ง mobile สำหรับคนขับ |
| POST | `/driver/trips/{trip}/start` | คนขับเริ่มรอบขนส่งที่ได้รับมอบหมาย |
| POST | `/driver/trips/{trip}/submit` | คนขับส่งยอดและเปลี่ยนรอบเป็นรอตรวจสอบ |
| POST | `/driver/trip-items/{tripItem}/delivery-status` | คนขับอัปเดตสถานะจัดส่งพัสดุของตนเอง |
| POST | `/driver/trip-items/{tripItem}/payment-status` | คนขับบันทึกยอดเก็บเงิน COD ของตนเอง |
| POST | `/driver/trip-items/{tripItem}/proof` | คนขับบันทึกหลักฐานการส่ง (รูป/ลายเซ็น/ชื่อผู้รับ) |
| GET | `/driver/trip-items/{tripItem}/proof/{photo\|signature}` | ดูไฟล์หลักฐานของรอบตนเอง |

Role `driver` ใช้สำหรับบัญชีคนขับรถ หลังเข้าสู่ระบบจะถูกส่งไปที่ `/driver` และเห็นเฉพาะรอบขนส่งที่ `trips.driver_user_id` ตรงกับบัญชีของตนเอง

## API Routes

API สาธารณะ (ไม่ต้อง auth):

| Method | Path | Description |
| --- | --- | --- |
| GET | `/api/track?codes[]=...` | สถานะ + ไทม์ไลน์พัสดุตามรหัส (สูงสุด 10 รหัสต่อครั้ง) |
| GET | `/api/province` | รายการจังหวัด |
| GET | `/api/province/{id}` | รายละเอียดจังหวัด |
| GET | `/api/amphure` | รายการอำเภอ |
| GET | `/api/amphure/{id}` | รายละเอียดอำเภอ |
| GET | `/api/district` | รายการตำบล |
| GET | `/api/district/{id}` | รายละเอียดตำบล |

`/api/track` จำกัด 30 ครั้ง/นาที/IP และคืนเฉพาะข้อมูลที่จำเป็น (ชื่อผู้รับถูกปิดบังบางส่วน, ที่อยู่แสดงแค่อำเภอ/จังหวัด)

API ต่อไปนี้อยู่หลัง `auth:sanctum` และใช้ได้เฉพาะ role `admin`/`staff` (token ของคนขับได้ 403):

| Method | Path | Description |
| --- | --- | --- |
| GET | `/api/order` | รายการออเดอร์ |
| GET | `/api/contacts/suggest` | แนะนำข้อมูลผู้ติดต่อ |
| GET | `/api/contacts/search` | ค้นหาข้อมูลผู้ติดต่อ |
| GET | `/api/trips` | รายการรอบจัดส่ง |
| GET | `/api/trips/{trip}` | รายละเอียดรอบจัดส่ง |
| GET | `/api/trips/{trip}/items` | พัสดุในรอบจัดส่ง |
| POST | `/api/trip-items/{tripItem}/delivery-status` | อัปเดตสถานะจัดส่ง |
| POST | `/api/trip-items/{tripItem}/payment-status` | อัปเดตสถานะชำระเงิน COD |
| GET | `/api/parcels/{parcelCode}` | รายละเอียดและ timeline ของพัสดุ |

## Trip Statuses

รอบจัดส่งรองรับสถานะ:

```text
draft -> assigned -> in_transit -> pending_verification -> completed
cancelled
```

สถานะพัสดุในรอบจัดส่ง:

```text
waiting, picked_up, in_transit, delivered, failed, returned
```

สถานะการชำระเงิน:

```text
waiting, paid, unpaid, waived
```

## Database Notes

- Seeder หลักรัน `LocationSeeder`, `UserSeeder`, `DriverSeeder` และ `SampleDataSeeder` (`DriverSeeder` สร้างคนขับตัวอย่าง 3 คน — ผูกบัญชี 2 / ไม่มีบัญชี 1)
- ตารางรอบจัดส่งประกอบด้วย `trips`, `trip_items`, `trip_costs`, `parcel_status_logs`, และ `parcel_notifications`
- ตาราง `drivers` เป็น master data ของคนขับรถ (มี `code` รูปแบบ `DRV-0001`, `mobile` unique, `user_id` unique → `users`); `trips` เพิ่มคอลัมน์ `driver_id` (FK → `drivers`) โดยยังคงคอลัมน์ snapshot เดิม (`driver_name`, `driver_mobile`, `car_id`, `area_name`, `driver_user_id`) ไว้ครบ
- Backfill ข้อมูลคนขับเดิม: `php artisan drivers:backfill` (idempotent, มี `--dry-run`) สร้างแถว `drivers` ให้ทุก user role `driver` และเติม `trips.driver_id` จาก `driver_user_id`
- `order_receives` รองรับทั้ง `parcel_price` และชื่อเดิม `parcel_pice`; model จะ sync ค่าระหว่างสอง field เพื่อรองรับโค้ดเก่าและโค้ดใหม่
- Migration ล่าสุดมี index เพิ่มเติมสำหรับ `order_receives` และ `trips` (`driver_id, trip_date`) เพื่อช่วยงานค้นหาและ dashboard

## Security

- Security headers ทุก response (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP แบบไม่บล็อกสคริปต์, HSTS เมื่อเป็น HTTPS) และ Apache ไม่เปิดเผยเวอร์ชัน
- Rate limit: login 20 ครั้ง/นาที/IP (+ ล็อกตามชื่อผู้ใช้), `/api/track` 30 ครั้ง/นาที/IP
- นโยบายรหัสผ่าน: อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข (ผู้ใช้และคนขับ)
- บัญชีที่ถูกปิดใช้งานจะถูกออกจากระบบในคำขอถัดไป; เปลี่ยนรหัสผ่านแล้ว session อื่นหมดอายุ
- CORS จำกัดที่ `CORS_ALLOWED_ORIGINS` (ค่าเริ่มต้น = `APP_URL`), Sanctum token หมดอายุตาม `SANCTUM_TOKEN_EXPIRATION` (นาที)
- ตารางข้อมูลจำกัด 200 แถวต่อหน้า, CSV export กันสูตร, ข้อความในฟอร์มถูก escape ก่อนแสดง
- ตั้ง `SESSION_SECURE_COOKIE=true` เมื่อใช้งานผ่าน HTTPS

## Testing & Validation

```bash
# ใน Docker
docker compose exec app php artisan test
docker compose exec app php artisan route:list

# Assets (บน host)
npm run build
```

ถ้าเปลี่ยน migration หรือ seed ให้ทดสอบ lifecycle ฐานข้อมูลที่เกี่ยวข้อง เช่น `php artisan migrate:fresh --seed` หรือคำสั่ง Docker เทียบเท่า

## License

MIT
