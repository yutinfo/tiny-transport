# เอกสารอ้างอิงทางเทคนิค

[สารบัญเอกสาร](../README.md)

เส้นทาง (routes), API, สถานะ และโครงสร้างข้อมูลของ Tiny Transport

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
