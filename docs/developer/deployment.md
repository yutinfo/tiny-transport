# การติดตั้งและนำขึ้นระบบจริง

[สารบัญเอกสาร](../README.md)

## สิ่งที่ต้องมี

- Docker Engine + Docker Compose v2
- Node.js 22+ (สำหรับ build asset ก่อน deploy)
- โดเมนและใบรับรอง HTTPS (จำเป็นสำหรับการสแกน QR ด้วยกล้องมือถือ)

## ติดตั้งครั้งแรก

```bash
git clone <repo> tiny-transport && cd tiny-transport
cp .env.example .env
```

แก้ `.env`

| ตัวแปร | ค่าสำหรับระบบจริง |
| --- | --- |
| `APP_NAME` | ชื่อบริษัท (แสดงบนหน้าเว็บสาธารณะและใบปะหน้า) |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | URL จริง เช่น `https://transport.example.co.th` |
| `APP_KEY` | สร้างด้วยคำสั่งด้านล่าง |
| `DOCKER_DB_PASSWORD`, `DOCKER_DB_ROOT_PASSWORD` | รหัสผ่านสุ่มยาว ๆ ไม่ซ้ำกัน |
| `SESSION_SECURE_COOKIE` | `true` (เมื่อใช้ HTTPS) |
| `SESSION_LIFETIME` | อายุ session เป็นนาที |
| `CORS_ALLOWED_ORIGINS` | ว่างไว้ = อนุญาตเฉพาะ `APP_URL` |

```bash
docker run --rm php:8.6-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

> ห้าม commit ไฟล์ `.env` และห้ามใช้ค่าตัวอย่างใน `.env.example` บนระบบจริง

Build และเริ่มระบบ

```bash
npm ci && npm run build
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force          # บน production ได้เฉพาะข้อมูลจังหวัด/อำเภอ/ตำบล
docker compose exec app php artisan user:create-admin <username> --email=<อีเมลจริง>
docker compose exec app php artisan optimize
```

`db:seed` สร้างบัญชีตัวอย่าง (`admin` / `password`) **เฉพาะเมื่อ `APP_ENV` เป็น `local` หรือ `testing`** — บนระบบจริงให้สร้างผู้ดูแลคนแรกด้วย `user:create-admin` (ระบบถามรหัสผ่านแบบซ่อน)

## HTTPS และ reverse proxy

คอนเทนเนอร์ `app` ฟังที่พอร์ต 80 ภายใน (`8000` บน host) ให้วาง reverse proxy (Nginx, Caddy, Traefik หรือ load balancer) ที่ทำ TLS ไว้ข้างหน้า และ

- ส่ง header `X-Forwarded-Proto` / `X-Forwarded-For` ให้ถูกต้อง
- ไม่เปิดพอร์ต `8000` และ MySQL (`33306`) ออกอินเทอร์เน็ต — ค่าเริ่มต้น MySQL ผูกกับ `127.0.0.1` อยู่แล้ว
- จำกัดขนาด upload ที่ proxy ไม่น้อยกว่า 8 MB (รูปหลักฐานการส่งสูงสุด 5 MB)

## งานตามเวลา (scheduler)

บันทึกการใช้งานที่เก่ากว่า 365 วันถูกลบด้วย `model:prune` ซึ่งตั้งไว้ใน scheduler ของ Laravel ให้เพิ่ม cron บน host

```cron
* * * * * cd /path/to/tiny-transport && docker compose exec -T app php artisan schedule:run >> /dev/null 2>&1
```

## ข้อมูลที่ต้องสำรอง

| ข้อมูล | ที่อยู่ | วิธี |
| --- | --- | --- |
| ฐานข้อมูล | MySQL volume | `mysqldump` ทุกวัน (ตัวอย่างด้านล่าง) |
| หลักฐานการส่ง (รูป/ลายเซ็น) | `storage/app/private/` | สำรองไฟล์พร้อมฐานข้อมูล |
| ค่าตั้งระบบ | `.env` | เก็บในที่ปลอดภัย แยกจากตัวสำรองข้อมูล |

```bash
docker compose exec -T mysql sh -c 'exec mysqldump --single-transaction -uroot -p"$MYSQL_ROOT_PASSWORD" tiny_transport' | gzip > backup-$(date +%F).sql.gz
```

ทดสอบกู้คืนเป็นระยะ — ตัวสำรองที่ไม่เคยกู้คืนได้ ถือว่ายังไม่มี

## อัปเกรดเวอร์ชัน

```bash
git pull
npm ci && npm run build
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize
```

สำรองฐานข้อมูลก่อน `migrate` ทุกครั้ง และรันชุดทดสอบ ([การทดสอบ](testing.md)) บนเครื่องพัฒนาก่อนนำขึ้นจริง

## ตรวจสุขภาพระบบ

```bash
docker compose ps
docker compose logs --tail=100 app
curl -s -o /dev/null -w "%{http_code}\n" https://<โดเมน>/login     # ควรได้ 200
```

log ของแอปอยู่ที่ `storage/logs/laravel-YYYY-MM-DD.log` (แยกรายวัน)

## Checklist ก่อนเปิดใช้งาน

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_KEY` และรหัสผ่านฐานข้อมูลเป็นค่าสุ่มใหม่
- [ ] ใช้ HTTPS และ `SESSION_SECURE_COOKIE=true`
- [ ] ไม่มีบัญชี `admin` / `password` ในระบบ
- [ ] ตั้ง cron สำหรับ `schedule:run`
- [ ] ตั้งการสำรองฐานข้อมูลและ `storage/app/private/` และทดสอบกู้คืนแล้ว
- [ ] MySQL และพอร์ตแอปไม่เปิดออกอินเทอร์เน็ตโดยตรง
