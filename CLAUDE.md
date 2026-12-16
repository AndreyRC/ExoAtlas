# CLAUDE.md

Guidance for Claude Code when working on ExoAtlas.

ExoAtlas is an open-source Laravel application for exploring, searching and comparing confirmed exoplanets using NASA Exoplanet Archive data (`ps` and `pscomppars` tables).

## Current Status

> Keep this section up to date in the same commit as each completed task.

- **Sprint:** 1 — Foundation
- **Last completed task:** Task 11 — Coding standards and CI (Pint, ESLint, Prettier, GitHub Actions)
- **Next task:** Task 12 — NASA field mapping specification (see the plan below).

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
| 12 | NASA field mapping specification | Verify `pscomppars` columns via `TAP_SCHEMA`; finalize `docs/database.md` (columns, units, nullability, natural keys, sync metadata) | Next |
| 13 | Planetary systems schema | Migration, complete `PlanetarySystem` model, factory, tests | Pending |
| 14 | Stars schema | Migration, `Star` model, factory, relationship tests | Pending |
| 15 | Exoplanets schema | Migration with search indexes, `Exoplanet` model, factory, tests | Pending |
| 16 | NASA archive client | TAP/ADQL client on Laravel's HTTP client; timeouts, retries, errors; faked HTTP in tests | Pending |
| 17 | Import service | `pscomppars` rows → systems, stars, planets; idempotent upserts; nulls kept; invalid rows logged and skipped | Pending |
| 18 | Import command and first real import | `php artisan exoatlas:import` with summary; first import into the development database with spot checks | Pending |
| 19 | Scheduled synchronization | `import_runs` table, scheduled import, scheduler in Docker documented | Pending |

After these: server-side derived scientific values (classification, temperature band, habitable zone), then Sprint 3 (catalog pages and visuals).

### NASA data findings (measured 2026-12-16, input for Task 12)

- `pscomppars`: 6,477 planets around 4,868 host stars, 400 columns. `ps`: 40,428 parameter solutions for the same 6,477 planets.
- Planned 34 columns: 1.7 MB as CSV (prefer CSV over JSON, 4.6 MB), about 3 s to download. The three planned tables measured about 4.7 MB with indexes.
- **Mass:** `pl_masse` (true mass) is filled for only 39% of planets. Use `pl_bmasse` ("best mass": true mass, or minimum mass M·sin i when the true mass is unknown) and record which kind each value is (`pl_bmassprov`), so the interface can label minimum masses.
- **Radius:** filled for 99% of planets, but many values are calculated by NASA from the mass, not measured. Keep the provenance (`pl_rade_reflink` / calculated flag) so the interface can label estimated radii.
- Equilibrium temperature and semi-major axis are each filled for 92% of planets.
- ADQL runs on Oracle: avoid reserved words such as `rows` as column aliases.

### Frontend direction

A visually impressive frontend is a primary project objective. The specification is [docs/frontend.md](docs/frontend.md): Inertia.js + Vue 3 + TypeScript, visuals generated from the scientific data (the NASA archive has no images), dark-first design, performance budget and accessibility rules.

- Generated visuals must be labelled as illustrations and must never invent missing values.
- Derived scientific values (classification, habitable zone) are computed server-side; rendering happens client-side.
- **Order:** frontend foundation (done) → domain models and NASA importer → visuals in Sprint 3.
- Pages live in `resources/js/pages` (lowercase directories, Inertia v3 default). TypeScript is pinned to 6.x because `vue-tsc` does not support TypeScript 7.
- Run `npm run build` (includes the type check) before checking pages served by the container; with `npm run dev`, a leftover `public/hot` after an abrupt stop must be deleted.

### Known open items

- `PlanetarySystem` references `Star` and `Exoplanet` models that do not exist yet, and has no migration.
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
- No Redis, queue worker or Node.js container at this stage.

## Architecture and Documentation

- [docs/architecture.md](docs/architecture.md): layered architecture (NASA client → import service → PostgreSQL → web and REST API).
- [docs/database.md](docs/database.md): domain model (`PlanetarySystem`, `Star`, `Exoplanet`).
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
