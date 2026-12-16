# CLAUDE.md

Guidance for Claude Code when working on ExoAtlas.

ExoAtlas is an open-source Laravel application for exploring, searching and comparing confirmed exoplanets using NASA Exoplanet Archive data (`ps` and `pscomppars` tables).

## Current Status

> Keep this section up to date in the same commit as each completed task.

- **Sprint:** 3 — Search & Exploration (Sprints 1–2 complete)
- **Last completed task:** Task 31 — Helpful empty results (`SearchHelp`: Solar System names explained, "did you mean" suggestions, clear search and filters)
- **Next task:** Task 32 — 3D foundation (needs the maintainer's approval for `three` and `@tresjs/core`; see the Sprint 3 plan, continued, below).

### Sprint 1 plan

| # | Task | Status |
|---|---|---|
| 0 | Sync `composer.lock` hash | Done |
| 1 | Docker specification (`docs/docker.md`) | Done |
| 2 | PHP 8.4 application image | Done |
| 3 | Docker Compose environment | Done |
| 4 | PostgreSQL as default connection (`.env.example`) | Done |
| 5 | Verification run: `up`, `migrate`, acceptance criteria in `docs/docker.md` | Done |
| 6 | PostgreSQL test database `exoatlas_testing` | Done |
| 7 | README local development section and status update | Done |
| 8 | Frontend specification (`docs/frontend.md`) | Done |
| 9 | Frontend foundation (Inertia + Vue 3 + TypeScript) | Done |

### Sprints 1–2 plan: Tasks 10–19

Run in order: Tasks 13–15 depend on Task 12, and Tasks 16–19 depend on each other.

| # | Task | Summary | Status |
|---|---|---|---|
| 10 | Dependency security review | `composer audit`; targeted updates within current major versions; report anything needing a major upgrade | Done |
| 11 | Coding standards and CI | `pint.json`, ESLint + Prettier for Vue/TS, GitHub Actions (Pint, tests on PostgreSQL 18, type check, build) | Done |
| 12 | NASA field mapping specification | Verify `pscomppars` columns via `TAP_SCHEMA`; finalize `docs/database.md` (columns, units, nullability, natural keys, sync metadata) | Done |
| 13 | Planetary systems schema | Migration, complete `PlanetarySystem` model, factory, tests | Done |
| 14 | Stars schema | Migration, `Star` model, factory, relationship tests | Done |
| 15 | Exoplanets schema | Migration with search indexes, `Exoplanet` model, factory, tests | Done |
| 16 | NASA archive client | TAP/ADQL client on Laravel's HTTP client; timeouts, retries, errors; faked HTTP in tests | Done |
| 17 | Import service | `pscomppars` rows → systems, stars, planets; idempotent upserts; nulls kept; invalid rows logged and skipped | Done |
| 18 | Import command and first real import | `php artisan exoatlas:import` with summary; first import into the development database with spot checks | Done |
| 19 | Scheduled synchronization | `import_runs` table, scheduled import, scheduler in Docker documented | Done |

### Sprint 3 plan: Tasks 20–29

Derived values first (20–23), then pages (24–27), then the first visuals (28–29). Run in order.

| # | Task | Summary | Status |
|---|---|---|---|
| 20 | Derived values specification | [docs/science.md](docs/science.md): planet classes, temperature bands, habitable zone, star colour, behaviour for missing data. No code | Done |
| 21 | Planet class and temperature band | Server-side service with tests; mass as fallback for radius; "insufficient data" instead of guessing | Done |
| 22 | Habitable zone and star colour | Server-side service with tests (Kopparapu limits, blackbody colour) | Done |
| 23 | Catalog search backend | Search by name; filters (size, temperature, year, method, distance); sorting; pagination; tests | Done |
| 24 | Shared UI building blocks | Navigation, fact tables with "—", estimate / minimum-mass badges, number formatting | Done |
| 25 | Planet catalog page | Searchable, filterable list; state in the URL query string | Done |
| 26 | Planet details page | Key facts, discovery, host star summary, data source | Done |
| 27 | Star / system details page | Star facts and its planets | Done |
| 28 | Size comparison and orbit diagram | SVG: planet vs Earth, Neptune, Jupiter; orbit to scale with habitable zone and animated planet | Done |
| 29 | Home and About pages | Hero, search entry, headline statistics, featured planets; NASA attribution and how visuals are made | Done |

### Sprint 3 plan, continued: Tasks 30–34

Better search (30–31), 3D planets (32–33), polish (34). Run in order. Needs the maintainer's approval before starting: the `three` / `@tresjs/core` packages (Task 32). Task 31 compares names in PHP and does not need `pg_trgm`.

| # | Task | Summary | Status |
|---|---|---|---|
| 30 | Search understands full star names | Constellation names → IAU codes (Ceti → Cet), Greek letters → NASA forms (epsilon → eps); also match star names and catalogue IDs (HD, HIP, TIC, Gaia) | Done |
| 31 | Helpful empty results | Solar System names explained with an Earth-like link; "did you mean" suggestions (edit distance in PHP, no `pg_trgm`); clear filters | Done |
| 32 | 3D foundation | Three.js + TresJS loaded only on planet pages; WebGL detection with SVG fallback; performance budget | Pending |
| 33 | 3D planet render | Procedural sphere from the data: class look, temperature palette, ultra-hot glow, star-coloured light, seeded by name, labelled as illustration | Pending |
| 34 | Mobile and accessibility pass | Mobile navigation, small-screen layouts, loading states, keyboard, screen reader and contrast checks | Pending |

After these: Sprint 4 (dashboard).

### NASA data model (verified 2026-12-16)

The field mapping, data profile and import rules are in [docs/database.md](docs/database.md). Key points:

- `pscomppars`: 6,477 planets, 4,868 host stars. 44 mapped columns, about 2.3 MB as CSV.
- **Many values are estimates:** 47% of masses are calculated from the radius, 24% of radii and 18% of equilibrium temperatures are calculated. The schema stores `mass_kind`, `radius_is_calculated` and `equilibrium_temperature_is_calculated`; the interface must label estimates and minimum masses.
- Mass comes from `pl_bmasse` (true mass `pl_masse` covers only 39%).
- One planetary system per host star in the MVP (`pscomppars` has no system name). Star values are resolved per host with a deterministic rule, because planets of 192 hosts disagree on stellar parameters.
- Measurements are `double precision`; column names carry their units (`orbital_period_days`, `luminosity_log_solar`, ...).
- ADQL runs on Oracle: no reserved words such as `rows` as aliases, no subqueries in `FROM`.

### Frontend direction

A visually impressive frontend is a primary project objective. The specification is [docs/frontend.md](docs/frontend.md): Inertia.js + Vue 3 + TypeScript, visuals generated from the scientific data (the NASA archive has no images), dark-first design, performance budget and accessibility rules.

- Generated visuals must be labelled as illustrations and must never invent missing values.
- Derived scientific values (classification, habitable zone) are computed server-side; rendering happens client-side.
- **Order:** frontend foundation (done) → domain models and NASA importer → visuals in Sprint 3.
- Pages live in `resources/js/pages` (lowercase directories, Inertia v3 default). TypeScript is pinned to 6.x because `vue-tsc` does not support TypeScript 7.
- Run `npm run build` (includes the type check) before checking pages served by the container; with `npm run dev`, a leftover `public/hot` after an abrupt stop must be deleted.

### Known open items

- Requests take about 1.2–5 s (test suite about 20 s) because of the NTFS bind mount. Accepted for now; options are listed in `docs/docker.md`.

## Workflow Rules

This project follows a Spec-Driven Development workflow with small, reviewable steps.

- Work on **one task at a time**. Specify and plan before implementing.
- **Stop after each task and report**: files changed, the diff, verification results, `git status`, and a suggested commit message.
- **Never create Git commits.** The maintainer reviews and commits manually.
- Before starting a task, check that the working tree is clean. If it is not, stop and report.
- Only modify the files within the task's scope. Mention related issues instead of fixing them.
- Ask before installing packages, pulling images, running migrations or doing anything destructive.
- Commit messages follow Conventional Commits (`feat:`, `fix:`, `docs:`, `chore:`, `test:`, `ci:`).
- Before reporting a task, run the checks CI runs: `composer lint:check` and `php artisan test` in the container; `npm run lint`, `npm run format:check` and `npm run build` on the host.

## Development Environment

Specification: [docs/docker.md](docs/docker.md).

- Custom Docker Compose (not Laravel Sail): `app` (PHP 8.4 Alpine CLI) and `db` (PostgreSQL 18 Alpine).
- **Run PHP, Composer and Artisan inside the container**, never on the host:

  ```bash
  docker compose exec app php artisan <command>
  docker compose exec app composer <command>
  ```

  The host PHP lacks `pdo_pgsql` and cannot reach the `db` hostname.
- Node.js and Vite run on the Windows host (`npm run dev`).
- `DB_PASSWORD` must be set in `.env`; Compose refuses to start without it.
- `docker compose down -v` permanently deletes the database volume. Never run it without explicit approval.
- No Redis, queue worker or Node.js container at this stage. The `scheduler` service (daily NASA import) is opt-in: `docker compose --profile scheduler up -d`.

## Architecture and Documentation

- [docs/architecture.md](docs/architecture.md): layered architecture (NASA client → import service → PostgreSQL → web and REST API).
- [docs/database.md](docs/database.md): domain model (`PlanetarySystem`, `Star`, `Exoplanet`).
- [docs/science.md](docs/science.md): derived scientific values (planet class, temperature band, habitable zone, star colour) and their rules.
- [docs/nasa-api.md](docs/nasa-api.md): NASA Exoplanet Archive TAP/ADQL integration notes.
- [docs/roadmap.md](docs/roadmap.md): sprint roadmap.
- [docs/vision.md](docs/vision.md): goals and MVP scope.
- [docs/frontend.md](docs/frontend.md): frontend stack, page map, data-driven visuals, performance and accessibility.
- [docs/docker.md](docs/docker.md): development environment.

Keep the domain model independent of the NASA API structure. Do not assume planned features are implemented; check the code.

## Tech Stack

- Laravel 13, PHP 8.4
- PostgreSQL 18
- Inertia.js v3, Vue 3, TypeScript 6 (`vue-tsc`)
- Tailwind CSS 4, Vite 8
- PHPUnit, running in the `app` container against PostgreSQL `exoatlas_testing`. `tests/TestCase.php` refuses any other database, so tests can never touch the development database.
