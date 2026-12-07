---
name: tiny-transport
description: Domain map for the Tiny Transport app — what actually exists: the product (orders, contacts, trips, driver portal, COD/cost tracking, parcel labels/QR/tracking, CSV exports), the route areas (/login, /admin/*, /api/*, /driver/*), the key tables/models, the driver-portal data model, the Docker command map, and how to run/verify the app locally. Invoke whenever you need to know WHERE something lives or HOW a concept works in this codebase, before reading code. Pairs with the `laravel9` skill (which is HOW to build); this one is WHAT exists.
---

# Tiny Transport — domain map

Small transport & parcel-management system: create work orders, receive parcels,
batch them into delivery trips, track status, and reconcile COD vs delivery cost.
Built on **Laravel 13 / PHP 8.6**, AdminLTE 3.2 admin UI, Vue 3 public pages,
MySQL 8.4, Vite 8.

> This is the *what/where*. For *how to build* (conventions, Docker rule,
> testing), use the **`laravel9`** skill. For branching, the **`git-flow`** skill.

## Product surface
- **Orders & Order Receive** — create a transport work order; record multiple
  receivers per order; delete receive lines.
- **Contacts** — contact directory + search/suggest API for address forms.
- **Dashboard** — parcel totals, COD revenue, delivery status, trip status,
  recent activity.
- **Trips** — create a delivery round, assign parcels into it, start / complete /
  cancel / edit a trip. Driver picked via Select2 with live availability
  (🟢 ว่าง / 🔴 มีรอบแล้ว — warn, not block).
- **Driver management** — `drivers` master-data CRUD under `/admin/drivers`:
  optional 1:1 login account (create/link/unlink/reset-password), active toggle
  synced to the linked user, availability API, `drivers:backfill` command.
- **Driver portal** — a driver's view of assigned trips; update parcel delivery
  status and payment status.
- **Public tracking page** — `/tracking` (Vue 3 SPA, no auth; old `/web`
  301-redirects here): multi-code chip search, timeline per parcel,
  `?q=CODE1,CODE2` auto-search; backed by public `GET /api/track`.
- **Public landing page** — `/` for guests (Vue 3: hero with quick tracking,
  services, 4 steps, CTA, footer); logged-in users redirect to their
  dashboard.
- **CSV import** — `/admin/orders/import`: one order + up to 500 receivers,
  all-or-nothing validation.
- **Proof of delivery + QR scan** — drivers save photo/signature/recipient name
  per trip item (private files under `storage/app/private`) and jump to a
  parcel by scanning its label QR.
- **Audit log** — `/admin/audit-logs` (admin only), `activity_logs` table via
  `App\Services\ActivityLogger`; pruned after 365 days by the scheduler.
- **COD & cost tracking** — COD due, COD collected, trip cost, profit/loss.
- **Parcel labels & QR** — print parcel face labels from an order or a trip,
  with a QR for tracking.
- **Parcel tracking** — look up a parcel timeline by code; log customer
  notifications.
- **CSV export** — trips, trip items, COD summary.
- **Location API** — province / district / subdistrict for address forms.

## Route areas
- `/` — guests: public landing; authed: redirect to `/admin` or
  `/driver`.
- `/tracking` — public parcel tracking page (Vue 3, no auth); `/web` redirects.
- `/login`, `/logout` — auth (Sanctum).
- `/admin/*` — dashboard, orders, contacts, users, drivers, trips, reports,
  parcel tracking, labels, exports. Admin/staff only; `role:admin` for writes
  on drivers/users.
- `/api/*` — location APIs + authenticated resource APIs, **plus public
  `GET /api/track`** (outside the sanctum group, capped at 10 codes).
- `/driver/*` — driver portal; **ownership-scoped** to the logged-in driver.

Route files: `routes/web.php` (root/landing/tracking/login), `routes/admin.php`,
`routes/api.php`, `routes/driver.php`.

## Admin list screens — server-side DataTables
The 5 big lists (orders, trips, assign-pool, trip-items, parcel search) are
jQuery DataTables fed by hand-rolled `*.data` GET endpoints (no yajra). Shared
helper: `app/Support/DataTable.php` — whitelist ordering via each column's
`db` key, global search, 200-row page cap. Pattern for any new list: add a
`*.data` route **before** the conflicting wildcard, keep page filters applied
to the base query in the controller, pre-render action cells as HTML partials
(incl. `@csrf`).

## Key tables / models
- `users` — has `role_name` (admin/staff vs driver).
- `drivers` — driver master data (code `DRV-XXXX`, name, mobile unique,
  license_plate, area, status); `drivers.user_id` = optional 1:1 link to a
  driver-role login. Busy = has a non-cancelled trip on that date.
- `orders`, `order_receives` — work orders and their receiver lines; receive
  rows carry parcel price and status columns. **COD amount lives on
  `trip_items.cod_amount`, NOT on `order_receives`.**
- `contacts` — contact directory.
- `trips`, `trip_items` — delivery rounds and the parcels assigned to them.
  `trips.driver_id` → `drivers` (current FK); `trips.driver_user_id` (legacy
  login link, still used for driver-portal ownership) + snapshot columns
  (driver_name/mobile/car_id/area_name) are kept on the trip.
- `trip_costs` — per-trip delivery cost.
- `parcel_status_logs` — parcel timeline events.
- `parcel_notifications` — customer-notification history.
- location tables — province/district/subdistrict.

(Confirm exact columns in `database/migrations/` before relying on them.)

## Driver portal model (security-critical)
- `users.role_name` drives admin/staff vs driver behavior.
- `trips.driver_user_id` = the driver login that owns the trip.
- Driver routes must only show trips where `driver_user_id` = the authenticated
  driver. Driver actions on `trip_items` must verify the item's trip is theirs.
- Driver UI is **mobile-first** and separate from the admin sidebar layout.
- See the `laravel9` skill → `references/access-control.md` for the enforcement
  rules and required tests.

## Command map
**PHP / artisan / composer — inside Docker only:**
```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose exec app php artisan test
docker compose exec app php artisan route:list
docker compose exec app composer install
```
**Frontend — on the host:**
```bash
npm install
npm run build    # or: npm run dev (Vite hot reload)
npm run test:e2e # Playwright, against app-e2e on :8001
```

## Public Vue 3 surface (separate from AdminLTE)
- Vite entries: `resources/js/tracking/app.js` (tracking) and
  `resources/js/landing/app.js` (landing), built into `public/build/`.
- Each page = standalone Blade shell + own Vite entry; no AdminLTE/jQuery there.
- **Brand rename contract:** company name comes ONLY from `config('app.name')`
  (`.env APP_NAME`) → injected as `window.__BRAND`; logo markup only in
  `BrandLogo.vue`. Never hardcode the brand name in a public page.
- Build pattern + rules: `laravel9` skill → `references/vue-public.md`.

## Run & verify locally
- Stack runs via Docker Compose: `app` (PHP 8.6 + Apache, port `8000→80`) and
  `mysql` (8.4, host port `127.0.0.1:33306`). Secrets (`APP_KEY`,
  `DOCKER_DB_*`) come from `.env`; compose refuses to start without them.
  E2E server: `docker compose --profile e2e up -d app-e2e` → `127.0.0.1:8001`.
  ```bash
  docker compose up -d --build
  docker compose ps
  ```
- App: http://localhost:8000 — seeded login `admin` / `password`.
- Quick smoke check:
  ```bash
  curl -s -o /dev/null -w "/login HTTP %{http_code}\n" http://localhost:8000/login
  ```
- `bootstrap/cache/{packages,services}.php` is generated; if you hit a
  "class not found" provider error after a `--no-dev` image build, clear it with
  `docker compose exec app php artisan optimize:clear`.

## Docs & plans
- `README.md` — overview, quick start, testing, docs links (Thai). Update it
  when setup, features, or public behavior change.
- `docs/manual/` — Thai user manual (7 chapters) with screenshots in
  `docs/images/` generated by `npm run test:e2e:docs`. Update the chapter and
  the screenshots when a user-facing screen changes.
- `docs/developer/` — `deployment.md`, `testing.md`, `reference.md` (routes,
  API, statuses, schema notes — update it when routes change).
- `tasks/` — the driver-portal task plans (001–008, all implemented).
- Plan docs are deleted once implemented and merged (repo convention).
