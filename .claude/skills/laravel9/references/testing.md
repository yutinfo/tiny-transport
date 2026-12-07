# Testing — Laravel feature tests

## Where and how
- Feature tests live in `tests/Feature/`. Follow the existing test style before
  introducing a new one.
- Run inside Docker:
  ```bash
  docker compose exec app php artisan test                       # all
  docker compose exec app php artisan test --filter=TripTest      # focused
  ```
- Run the **focused** test first, then broaden to the full suite when shared
  behavior, routes, middleware, schema, or assets changed.

## Writing a feature test
- Use `RefreshDatabase` when the test depends on DB state.
- Create only the records the test needs — authenticate the right user
  (admin/staff vs driver), hit the route, assert the outcome.
- Assert through observable behavior:
  - HTTP status / redirect (`assertOk`, `assertRedirect`, `assertForbidden`)
  - rendered text (`assertSee`)
  - database state (`assertDatabaseHas` / `assertDatabaseMissing`)
- For access control, assert **both** directions: the allowed user gets in, the
  forbidden user is blocked (driver can't reach admin routes; a driver only sees
  trips where `trips.driver_user_id` matches them).

## End-to-end (Playwright) — runs on the HOST
- Specs live in `e2e/tests/`; helpers (`login`, `watchErrors`, `waitForModal`,
  `shot`) in `e2e/helpers.js`. Config: `playwright.config.js` (installed Chrome,
  `th-TH`, Asia/Bangkok, one worker).
- Target is the separate `app-e2e` service on `127.0.0.1:8001` with its own DB
  `tiny_transport_e2e`; global setup runs `migrate:fresh --seed` there, never
  on the dev DB.
  ```bash
  docker compose --profile e2e up -d app-e2e
  npm run test:e2e                                    # all
  npx playwright test e2e/tests/02-delivery-lifecycle.spec.js
  E2E_SKIP_RESET=1 npx playwright test -g "landing"   # quick rerun, no reset
  npm run test:e2e:docs                               # + refresh docs/images
  ```
- Changed a UI flow covered by a spec → run that spec. New user-facing flow →
  add a spec. Use unique data per run (see `run` in `03-admin-features.spec.js`).
- Screenshots in the manual come from `shot()` calls — only commit the images
  whose content actually changed.

## Don't
- Don't delete or weaken a test to make a check pass.
- Don't assert on implementation details (internal method calls) when an HTTP +
  DB assertion proves the behavior.
- Don't claim a test passed unless it actually ran — quote the result.
