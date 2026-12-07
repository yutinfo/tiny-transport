---
name: laravel9
description: Complete Laravel development suite for the Tiny Transport app (the skill name is historical — the app runs Laravel 13 / PHP 8.6) — version-locked mindset, the Docker-only command rule, Eloquent/migration/request-validation conventions, Blade + AdminLTE 3 / Bootstrap 4 UI rules, Vue 3 public pages, Sanctum auth, the Vite asset pipeline, PHPUnit + Playwright testing, and the project's access-control rules. ALWAYS use this skill for ANY task touching this codebase — reading a task plan, writing or reviewing PHP/Blade, designing a feature, writing tests, changing the schema, or answering a "how does X work here" question — even if the user doesn't say "Laravel" explicitly.
---

# Laravel Development Suite for Tiny Transport (router)

> The skill is still named `laravel9` so existing references keep working; the
> code is **Laravel 13 on PHP 8.6** (upgraded in PR #9).

This file is intentionally small. **Read it, apply the core rules below, then
load ONLY the reference(s) the task needs.** For deep project facts (routes,
models, driver portal) invoke the **`tiny-transport`** skill. For branching,
invoke the **`git-flow`** skill.

## Core rules (always active, no reference needed)

1. **Target is Laravel 13 on PHP 8.6 (`composer.json`: `php ^8.3`,
   `laravel/framework ^13.45`).** The app kept its classic skeleton through the
   upgrade, so follow the code, not a fresh Laravel 13 install:
   `app/Http/Kernel.php` with `$middlewareAliases`, `app/Console/Kernel.php` for
   the scheduler, `app/Providers/RouteServiceProvider.php` for rate limiters,
   models use the `protected $casts` property. Don't migrate the skeleton to
   the slim `bootstrap/app.php` style unless asked. If a snippet from memory
   targets another version, check it against the installed code first.

2. **All PHP runs inside Docker.** The app + MySQL run as Compose services
   (`app`, `mysql`). Never run host `php`, host `php artisan`, or host
   `composer`. Use:
   ```bash
   docker compose exec app php artisan <cmd>
   docker compose exec app composer <cmd>
   docker compose exec app php artisan test
   ```
   Frontend (`npm`) runs on the **host**. See `tiny-transport` skill for the
   full command map.

3. **Never hand-edit generated assets.** `public/build/**` (Vite output +
   `manifest.json`, committed) and `public/plugins/**` (copied from
   `node_modules` by `scripts/sync-plugins.mjs`) are build output. Edit
   `resources/sass/*` and `resources/js/*`, then rebuild with `npm run build`
   on the host (`npm run dev` = Vite dev server with hot reload).

4. **Read before you write.** Open the real controller/model/migration/Blade and
   verify the route name, column, relationship, or helper exists before you use
   it. Never invent a column, route name, model method, or config key.

5. **Smallest correct diff.** Preserve the existing request flow, Blade layout,
   and jQuery behavior. Don't rename routes/tables/columns/model properties
   without checking every usage (`grep` route names, `->column`, `Route::`).

6. **Validate at the boundary, escape at the edge.** Use Form Request classes
   where the pattern exists; keep Blade output escaped (`{{ }}`, not `{!! !!}`)
   unless there is a reviewed reason. No string-built SQL — use the query
   builder / bindings.

## Routing table — load what the task needs

| If the task involves…                                   | Read this reference            |
|---------------------------------------------------------|--------------------------------|
| Controllers, Eloquent, Form Requests, services, the request lifecycle | `references/backend.md` |
| Migrations, columns, indexes, seeders, rollback safety  | `references/database.md`       |
| Blade, AdminLTE 3 / Bootstrap 4 markup, Sass, jQuery, the asset pipeline | `references/frontend.md` |
| Public Vue 3 pages (`/tracking`, the `/` landing), standalone shells, brand contract, public APIs | `references/vue-public.md` |
| PHPUnit feature tests, Playwright E2E (`e2e/`), what/how to assert | `references/testing.md` |
| Auth, roles, driver-vs-admin access, ownership guards   | `references/access-control.md` |

For domain facts (which routes/models exist, the driver portal model,
COD/trip concepts), invoke the **`tiny-transport`** skill instead — this skill
is *how to build*, that skill is *what exists*.

## Definition of done

- The narrowest useful check ran and passed (focused feature test, route list,
  or a manual `curl` against `http://localhost:8000`), broadened only if shared
  behavior/routes/middleware/schema/assets changed. UI flows changed → run the
  matching Playwright spec (`npx playwright test e2e/tests/<spec>`).
- DB changes have a migration with a working `down()`, plus a data + index
  impact note.
- No generated asset hand-edited; rebuilt from source if assets changed.
- Report what changed with `file:line`, and name any check you could not run.
