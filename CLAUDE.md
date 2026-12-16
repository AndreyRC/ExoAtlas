# CLAUDE.md

Guidance for Claude Code when working on ExoAtlas.

ExoAtlas is an open-source Laravel application for exploring, searching and comparing confirmed exoplanets using NASA Exoplanet Archive data (`ps` and `pscomppars` tables).

## Current Status

> Keep this section up to date in the same commit as each completed task.

- **Sprint:** 1 — Foundation
- **Last completed task:** Task 8 — Frontend specification (`docs/frontend.md`)
- **Next task:** Task 9 — Frontend foundation
  - Install Inertia (Composer, in the container) and Vue 3, the Inertia Vue adapter, the Vite Vue plugin, TypeScript and `vue-tsc` (npm, on the host).
  - Inertia middleware, root Blade template, Vite and TypeScript config, base layout, dark theme tokens, minimal Vue home page at `/`.
  - Must meet the "Frontend Foundation: Acceptance Criteria" in `docs/frontend.md`.

### Remaining Sprint 1 plan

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
| 9 | Frontend foundation (Inertia + Vue 3 + TypeScript) | Next |
| — | `planetary_systems`, `stars`, `exoplanets` migrations and models | Pending |

### Frontend direction

A visually impressive frontend is a primary project objective. The specification is [docs/frontend.md](docs/frontend.md): Inertia.js + Vue 3 + TypeScript, visuals generated from the scientific data (the NASA archive has no images), dark-first design, performance budget and accessibility rules.

- Generated visuals must be labelled as illustrations and must never invent missing values.
- Derived scientific values (classification, habitable zone) are computed server-side; rendering happens client-side.
- **Order:** frontend foundation (Task 9) → domain models and NASA importer → visuals in Sprint 3.

### Known open items

- `PlanetarySystem` references `Star` and `Exoplanet` models that do not exist yet, and has no migration.
- `composer audit` reports security advisories in some dependencies. To be reviewed in a dedicated task.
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
- Tailwind CSS 4, Vite (Inertia.js + Vue 3 + TypeScript planned, not installed yet)
- PHPUnit, running in the `app` container against PostgreSQL `exoatlas_testing`. `tests/TestCase.php` refuses any other database, so tests can never touch the development database.
