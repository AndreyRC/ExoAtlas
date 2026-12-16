# CLAUDE.md

Guidance for Claude Code when working on ExoAtlas.

ExoAtlas is an open-source Laravel application for exploring, searching and comparing confirmed exoplanets using NASA Exoplanet Archive data (`ps` and `pscomppars` tables).

## Current Status

> Keep this section up to date in the same commit as each completed task.

- **Sprint:** 1 — Foundation
- **Last completed task:** Task 9 — Frontend foundation (Inertia v3 + Vue 3 + TypeScript, home page at `/`)
- **Next task:** not yet defined. Recommended order:
  1. Dependency security review: `composer audit` reports advisories in 14 packages, including 35 for `laravel/framework`. Update affected packages with targeted updates and run the tests.
  2. Domain schema: `planetary_systems`, `stars`, `exoplanets` migrations and models, after verifying the `pscomppars` column mapping (`docs/database.md`).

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
| — | Dependency security review (`composer audit`) | Recommended next |
| — | `planetary_systems`, `stars`, `exoplanets` migrations and models | Pending |

### Frontend direction

A visually impressive frontend is a primary project objective. The specification is [docs/frontend.md](docs/frontend.md): Inertia.js + Vue 3 + TypeScript, visuals generated from the scientific data (the NASA archive has no images), dark-first design, performance budget and accessibility rules.

- Generated visuals must be labelled as illustrations and must never invent missing values.
- Derived scientific values (classification, habitable zone) are computed server-side; rendering happens client-side.
- **Order:** frontend foundation (done) → domain models and NASA importer → visuals in Sprint 3.
- Pages live in `resources/js/pages` (lowercase directories, Inertia v3 default). TypeScript is pinned to 6.x because `vue-tsc` does not support TypeScript 7.
- Run `npm run build` (includes the type check) before checking pages served by the container; with `npm run dev`, a leftover `public/hot` after an abrupt stop must be deleted.

### Known open items

- `PlanetarySystem` references `Star` and `Exoplanet` models that do not exist yet, and has no migration.
- `composer audit` reports security advisories in 14 packages (about 104 advisories, 35 in `laravel/framework`). Recommended as the next task.
- Requests take about 1.2–5 s (test suite about 20 s) because of the NTFS bind mount. Accepted for now; options are listed in `docs/docker.md`.

## Workflow Rules

This project follows a Spec-Driven Development workflow with small, reviewable steps.

- Work on **one task at a time**. Specify and plan before implementing.
- **Stop after each task and report**: files changed, the diff, verification results, `git status`, and a suggested commit message.
- **Never create Git commits.** The maintainer reviews and commits manually.
- Before starting a task, check that the working tree is clean. If it is not, stop and report.
- Only modify the files within the task's scope. Mention related issues instead of fixing them.
- Ask before installing packages, pulling images, running migrations or doing anything destructive.
- Commit messages follow Conventional Commits (`feat:`, `fix:`, `docs:`, `chore:`, `test:`).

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
