<div align="center">

# Tiny Transport

**ระบบบริหารงานขนส่งพัสดุสำหรับธุรกิจขนาดเล็ก — ตั้งแต่รับออเดอร์ จัดรอบรถ ส่งถึงมือผู้รับ จนปิดยอด COD**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.6-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3.5-4FC08D?logo=vuedotjs&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-8-646CFF?logo=vite&logoColor=white)
![Playwright](https://img.shields.io/badge/E2E-Playwright-2EAD33?logo=playwright&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

[คู่มือผู้ใช้](docs/README.md) · [เริ่มต้นใช้งาน](#เริ่มต้นใช้งาน) · [การทดสอบ](docs/developer/testing.md) · [นำขึ้นระบบจริง](docs/developer/deployment.md)

![แดชบอร์ด](docs/images/admin-dashboard.png)

</div>

## ภาพรวม

Tiny Transport รวมงานขนส่งทั้งวันไว้ในระบบเดียว ใช้ได้ 3 กลุ่มผู้ใช้

| ผู้ใช้ | ใช้ทำอะไร |
| --- | --- |
| **แอดมิน / พนักงาน** | รับออเดอร์ (ฟอร์มหรือ CSV) จัดรอบจัดส่ง มอบหมายคนขับ ตรวจยอด COD ปิดรอบ ดูรายงานและบันทึกการใช้งาน |
| **คนขับ** | แอปบนมือถือ: เริ่มรอบ สแกน QR หาพัสดุ เก็บเงิน COD ถ่ายรูปและเก็บลายเซ็นผู้รับ ส่งยอดปิดรอบ |
| **ลูกค้า** | ติดตามพัสดุออนไลน์ได้ทันทีโดยไม่ต้องสมัครสมาชิก |

```mermaid
flowchart LR
    A[รับออเดอร์<br/>ฟอร์ม / CSV] --> B[สร้างรอบ<br/>เลือกคนขับ]
    B --> C[เลือกพัสดุ<br/>มอบหมายรอบ]
    C --> D[คนขับนำส่ง<br/>QR · COD · หลักฐาน]
    D --> E[ส่งยอด]
    E --> F[แอดมินตรวจ<br/>ปิดรอบ]
    D -. ไทม์ไลน์ .-> G[ลูกค้าติดตามพัสดุ]
```

## ความสามารถหลัก

**งานหลังบ้าน**
- ออเดอร์หลายผู้รับต่อใบ พร้อมสมุดรายชื่อที่เติมข้อมูลให้อัตโนมัติจากเบอร์โทร
- นำเข้าผู้รับจาก CSV ครั้งละสูงสุด 500 รายการ ตรวจทั้งไฟล์ก่อนบันทึก (ผ่านทั้งไฟล์หรือไม่บันทึกเลย)
- จัดรอบจัดส่งพร้อมสถานะคนขับ ว่าง/มีรอบแล้ว ของวันนั้น
- ใบปะหน้าพัสดุพร้อม QR พิมพ์ได้ทั้งออเดอร์หรือทั้งรอบ
- ติดตาม COD ค่าใช้จ่ายรอบ และกำไร/ขาดทุนต่อรอบ
- ส่งออก CSV (รอบ, พัสดุในรอบ, สรุป COD) ที่ป้องกัน CSV injection
- ค้นหาพัสดุ ไทม์ไลน์สถานะ และบันทึกการแจ้งลูกค้า

**แอปคนขับ (mobile-first)**
- เห็นเฉพาะรอบของตัวเอง
- สแกน QR บนใบปะหน้าเพื่อไปที่พัสดุทันที
- หลักฐานการส่ง: รูปถ่าย ลายเซ็นบนจอ และชื่อผู้รับ เก็บแบบไฟล์ส่วนตัว
- บังคับเก็บเงิน COD ก่อนกดส่งสำเร็จ

**หน้าสาธารณะ (Vue 3)**
- หน้าแรกบริษัท ชื่อแบรนด์ตั้งค่าได้จุดเดียว (`APP_NAME`)
- ติดตามพัสดุหลายรหัสพร้อมกัน แชร์ลิงก์ผลได้ แสดงข้อมูลส่วนตัวแบบปิดบางส่วน

| แอปคนขับ | หลักฐานการส่ง | ติดตามพัสดุ |
| --- | --- | --- |
| ![แอปคนขับ](docs/images/driver-trip-started.png) | ![หลักฐานการส่ง](docs/images/driver-proof-of-delivery.png) | ![ติดตามพัสดุบนมือถือ](docs/images/public-tracking-mobile.png) |

## ความปลอดภัย

- สิทธิ์ตามบทบาท (admin / staff / driver) — คนขับเข้าถึงได้เฉพาะรอบและพัสดุของตัวเอง ตรวจซ้ำทุก action
- บันทึกการใช้งาน (audit log) ทุกการกระทำสำคัญ พร้อมค่าก่อน/หลังและ IP โดยปิดบังค่าลับ
- นโยบายรหัสผ่าน (≥ 8 ตัว มีตัวอักษรและตัวเลข) ล็อกเมื่อใส่ผิดติดกัน และ rate limit ทั้ง login และ API สาธารณะ
- Security headers (CSP, HSTS เมื่อใช้ HTTPS, X-Frame-Options ฯลฯ) และไม่เปิดเผยเวอร์ชันเซิร์ฟเวอร์
- บัญชีตัวอย่างถูกสร้างเฉพาะสภาพแวดล้อม `local` / `testing` และไม่มีรหัสผ่านฝังในไฟล์ Docker

รายละเอียด: [ผู้ดูแลระบบและความปลอดภัย](docs/manual/06-administration.md) · [Checklist ก่อนขึ้นระบบจริง](docs/developer/deployment.md#checklist-ก่อนเปิดใช้งาน)

## เริ่มต้นใช้งาน

ต้องมี **Docker + Docker Compose** และ **Node.js 22+**

```bash
git clone https://github.com/yutinfo/tiny-transport.git
cd tiny-transport
cp .env.example .env
```

ใส่ค่าในบล็อก Docker ของ `.env` (`APP_KEY`, `DOCKER_DB_PASSWORD`, `DOCKER_DB_ROOT_PASSWORD`) — สร้าง `APP_KEY` ได้ด้วย

```bash
docker run --rm php:8.6-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

จากนั้น

```bash
npm install && npm run build
docker compose up -d --build
docker compose exec app php artisan migrate --seed
```

เปิด <http://localhost:8000> แล้วเข้าสู่ระบบด้วยบัญชีตัวอย่าง (สร้างเฉพาะ `APP_ENV=local`)

| ชื่อผู้ใช้ | รหัสผ่าน | บทบาท |
| --- | --- | --- |
| `admin` | `password` | แอดมิน |
| `staff` | `password` | พนักงาน |
| `driver` | `password` | คนขับ |

> **กฎของโปรเจกต์:** คำสั่ง PHP / artisan / composer ทั้งหมดรันในคอนเทนเนอร์ (`docker compose exec app …`) ส่วน `npm` รันบนเครื่อง host
> ห้ามแก้ไฟล์ที่ build แล้วใน `public/build/` และ `public/plugins/` — แก้ใน `resources/` แล้ว `npm run build`

นำขึ้นระบบจริง ดู [การติดตั้งและนำขึ้นระบบจริง](docs/developer/deployment.md)

## การทดสอบ

| ชุด | คำสั่ง | สิ่งที่ตรวจ |
| --- | --- | --- |
| PHPUnit | `docker compose exec app php artisan test` | feature, สิทธิ์การเข้าถึง, validation, ความปลอดภัย |
| Playwright E2E | `npm run test:e2e` | คลิกจริงในเบราว์เซอร์ครบวงจร ตั้งแต่นำเข้าออเดอร์ถึงปิดรอบ ทั้งฝั่งแอดมินและคนขับ |
| ภาพในคู่มือ | `npm run test:e2e:docs` | รันชุด E2E และอัปเดตภาพหน้าจอใน `docs/images/` |

ชุด E2E ใช้เซิร์ฟเวอร์และฐานข้อมูลแยก (`docker compose --profile e2e up -d app-e2e`) จึงไม่กระทบข้อมูลพัฒนา — รายละเอียดใน [การทดสอบ](docs/developer/testing.md)

## เอกสาร

| | |
| --- | --- |
| 📘 [คู่มือผู้ใช้](docs/README.md) | 7 บท พร้อมภาพหน้าจอ: เริ่มต้น · ออเดอร์ · รอบจัดส่ง · แอปคนขับ · ติดตามพัสดุ · ผู้ดูแลระบบ · คำถามที่พบบ่อย |
| 🚀 [Deployment](docs/developer/deployment.md) | ติดตั้ง ตั้งค่าความปลอดภัย สำรองข้อมูล อัปเกรด |
| 🧪 [Testing](docs/developer/testing.md) | PHPUnit, Playwright และการเขียนเทสต์ใหม่ |
| 📚 [Technical reference](docs/developer/reference.md) | Routes, API, สถานะรอบ/พัสดุ, โครงสร้างฐานข้อมูล |

## เทคโนโลยี

| ส่วน | ใช้ |
| --- | --- |
| Backend | Laravel 13, PHP 8.6, Laravel Sanctum 4 |
| Database | MySQL 8.4 LTS |
| หน้าแอดมิน / คนขับ | Blade, AdminLTE 3.2, Bootstrap 4.6, jQuery 3.8, DataTables (server-side) |
| หน้าสาธารณะ | Vue 3.5 (Vite entry แยกต่อหน้า) |
| Build | Vite 8, Sass |
| Testing | PHPUnit, Playwright |
| Runtime | Docker Compose (PHP 8.6 + Apache, MySQL 8.4) |

## โครงสร้างโปรเจกต์

```text
app/                 Controllers, Models, Services, Listeners
database/            Migrations และ Seeders
resources/views/     Blade: admin/, driver/, auth/
resources/js/        app.js (แอดมิน/คนขับ), landing/ และ tracking/ (Vue)
routes/              web.php, admin.php, driver.php, api.php
tests/               PHPUnit
e2e/                 Playwright (tests/, helpers.js, global-setup.js)
docs/                คู่มือผู้ใช้ เอกสารนักพัฒนา และภาพหน้าจอ
docker/              Apache, MySQL init, entrypoint
```

## License

MIT
