# Frontend — Blade, AdminLTE 3 / Bootstrap 4, Sass, assets

> **Scope:** admin + driver + login screens. **Public-facing Vue 3 pages**
> (`/tracking`, the `/` landing) follow a different pattern — see
> `vue-public.md`. Never load AdminLTE/jQuery on those, never Vue on these.

## Stack reality
- Blade templates under `resources/views/`. Admin screens: `resources/views/admin/`.
  Driver screens: `resources/views/driver/` (mobile-first, **not** the admin
  sidebar shell). Login/auth views are separate.
- UI kit: **AdminLTE 3.2 + Bootstrap 4.6 + jQuery 3.8 + Font Awesome 5 (fontawesome-free)**. This is
  Bootstrap **4**, not 5 — use `data-toggle`/`data-target` (not `data-bs-*`),
  `.form-group`, `.ml-2`/`.mr-2` spacing utilities, etc.

## Blade rules
- Reuse existing layouts and partials before adding a new wrapper. Look for the
  admin layout, the driver layout, and shared partials first.
- Match the existing AdminLTE markup for cards, forms, tables, nav, alerts,
  modals, and buttons — copy the shape that's already in the codebase.
- Extract a partial when the same fragment appears in multiple views.
- Keep output escaped: `{{ $value }}`. Only use `{!! !!}` for content you
  control and have reviewed.

## Sass / CSS
- Source lives in `resources/sass/`: `app.scss` imports `_variables.scss`,
  `_modern-ui.scss`, `_login.scss`, `_driver.scss`.
- Prefer a shared Sass improvement over page-specific CSS. Put driver-only rules
  in `_driver.scss`, login-only in `_login.scss`.
- **`ta-form-grid` gotcha:** it is a custom CSS Grid in `_modern-ui.scss`, not
  real Bootstrap columns. A `col-md-X` / `col-lg-X` class only works inside it
  if that class is mapped in BOTH the width-reset selector list AND a
  `grid-column: span X` rule. Using an unmapped class renders the field tiny —
  add the mapping and rebuild CSS.

## jQuery
- Preserve existing jQuery behavior unless the task explicitly changes it. The
  pages wire up via `public/js/app.js` (built from `resources/js`).

## Asset pipeline (Vite 8 + laravel-vite-plugin) — runs on the HOST
```bash
npm install        # once
npm run dev        # Vite dev server with hot reload
npm run build      # sync AdminLTE plugins + production build to public/build
```
- Entries (`vite.config.js`): `resources/sass/app.scss`, `resources/js/app.js`
  (admin/driver), `resources/js/tracking/app.js`, `resources/js/landing/app.js`.
- jQuery and AdminLTE plugins (DataTables, Select2, SweetAlert2, Font Awesome…)
  load as plain `<script>`/`<link>` from `public/plugins/*`, which
  `scripts/sync-plugins.mjs` copies from `node_modules` during `npm run build`.
  The `jquery` import inside Vite bundles is aliased to that global copy.
- **Never hand-edit** `public/build/**` or `public/plugins/**`. They are
  generated (and `public/build` is committed) — edit source and rebuild.
- Blade loads assets with `@vite('resources/...')`; the manifest maps the
  hashed file names, so always rebuild after changing source.
