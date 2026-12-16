# Docker Environment Specification

> **Status:** ✅ Implemented and verified (Sprint 1, Task 5).
>
> This document specifies the local development environment for ExoAtlas.
> It is implemented by [`docker/php/Dockerfile`](../docker/php/Dockerfile) and [`compose.yaml`](../compose.yaml).
> See [Acceptance Criteria](#acceptance-criteria) for the verification results.
> Tests run against a separate PostgreSQL database (see [Database Testing Strategy](#database-testing-strategy)).

---

## Goals

- Provide a reproducible local environment for ExoAtlas.
- Run the application against PostgreSQL, the planned production database (see [architecture.md](architecture.md)).
- Keep the environment small and efficient on a Windows development machine.
- Keep every piece of configuration explicit and versioned in the repository.

---

## Decision: Custom Docker Compose instead of Laravel Sail

ExoAtlas will use a custom Docker Compose setup rather than Laravel Sail.

| Criterion | Laravel Sail | Custom Docker Compose |
|---|---|---|
| Windows workflow | The `sail` script is written in Bash, and the recommended setup keeps the project inside a WSL Linux distribution | Plain `docker compose` commands work from PowerShell |
| Image size | Ubuntu-based runtime that bundles Node.js and many tools | Small Alpine-based PHP image with only the required extensions |
| Transparency | Configuration lives in `vendor/laravel/sail` | Every line of configuration lives in the repository |
| Maintenance | Maintained by Laravel | Maintained by the project |
| Setup effort | One install command | A small Dockerfile and Compose file |

**Rationale:** Sail's main advantage is a faster initial setup. That advantage depends on a WSL Linux workflow the project does not currently use, and Sail's larger image works against the memory and storage limits of the development machine. A custom setup stays small, transparent and easy to evolve.

---

## Architecture

```text
  Windows host                                Docker Desktop (WSL2 backend)
 ┌───────────────────────────┐     ┌────────────────────────────────────────────┐
 │ IDE and browser           │     │  default Compose bridge network            │
 │ Node.js 24 + Vite (:5173) │     │                                            │
 │ Project files (NTFS)      │═════│═▶ app (PHP 8.4 Alpine CLI)                 │
 │                           │bind │     php artisan serve :8000                │
 │ http://localhost:8000 ────│─────│─▶   │                                      │
 │                           │     │     │ host "db", port 5432                 │
 │                           │     │     ▼                                      │
 │ 127.0.0.1:5432 ───────────│─────│─▶ db (PostgreSQL 18 Alpine)                │
 │                           │     │     volume: exoatlas-pgdata                │
 └───────────────────────────┘     └────────────────────────────────────────────┘
```

### Services

| Service | Image | Responsibility | Host exposure |
|---|---|---|---|
| `app` | Built from a project Dockerfile, based on the official PHP 8.4 Alpine CLI image | Runs Laravel, Composer and Artisan | `http://localhost:8000` |
| `db` | `postgres:18-alpine` | Stores application data | `127.0.0.1:5432` only |
| `scheduler` (opt-in) | Same image as `app` | Runs `php artisan schedule:work`, which starts the daily NASA import | None |

### Scheduler (opt-in)

The Laravel scheduler runs the NASA import daily at 04:30 UTC (`routes/console.php`). It runs in its own `scheduler` service, which belongs to the Compose profile `scheduler`, so a plain `docker compose up -d` never calls the NASA archive on its own.

```powershell
docker compose --profile scheduler up -d      # start app, db and the scheduler
docker compose exec app php artisan schedule:list   # show scheduled tasks and the next run
docker compose logs -f scheduler              # follow the scheduler
docker compose --profile scheduler down       # stop everything, including the scheduler
```

Every import, scheduled or manual, is recorded in the `import_runs` table (see [database.md](database.md#synchronization)). The scheduler service does not survive a host reboot unless Docker Desktop starts with Windows.

### Networking

- Both services use the **default Docker Compose bridge network**. No custom network is defined.
- The application reaches PostgreSQL through the Compose service hostname **`db`** on port `5432`.
- The application is published to the host at **`http://localhost:8000`**.
- PostgreSQL is published **only on `127.0.0.1:5432`**. Local database tools can connect to it, but it is not reachable from other machines on the network.

---

## PHP Application Container (`app`)

The Dockerfile ([`docker/php/Dockerfile`](../docker/php/Dockerfile)):

- Be based on an **official PHP 8.4 Alpine CLI image** (`php:8.4-cli-alpine`).
- Install these PHP extensions:

  | Extension | Purpose |
  |---|---|
  | `pdo_pgsql` | PostgreSQL driver for Laravel |
  | `intl` | Internationalization and number formatting |
  | `zip` | Archive handling for Composer |
  | `bcmath` | Arbitrary-precision arithmetic |
  | `pcntl` | Process control for queue workers and Artisan signal handling |
  | `opcache` | Bytecode caching, which offsets slower bind-mount file access |

  Other extensions Laravel 13 requires (`mbstring`, `ctype`, `curl`, `dom`, `fileinfo`, `openssl`, `tokenizer`, `xml`) already ship with the official image. The implementation must confirm this with `php -m`.

- Include **Composer 2**, copied from the official Composer image.
- Run as a **non-root user** where practical. The application must still be able to write to `storage/` and `bootstrap/cache/`.
- Start Laravel with:

  ```bash
  php artisan serve --host=0.0.0.0 --port=8000
  ```

### Source code

- The project source is **bind-mounted** into the container, so edits on the host apply immediately.
- **PHP, Composer and Artisan commands run inside the container.** The host PHP installation does not have the `pdo_pgsql` extension and cannot reach the `db` hostname, so host `php artisan` commands are not supported once PostgreSQL is configured.

---

## PostgreSQL Container (`db`)

- Image: **`postgres:18-alpine`**. The major version is pinned.
- Health check: **`pg_isready`**, using the configured database user and database name.
- Startup order: `app` waits until `db` reports healthy (`depends_on` with `condition: service_healthy`).
- Persistence: the named volume **`exoatlas-pgdata`**.
- **Mount point:** the volume is mounted at **`/var/lib/postgresql`**, not at `/var/lib/postgresql/data`.

> **Why the mount point matters:** starting with PostgreSQL 18, the official image keeps its data in a version-specific subdirectory under `/var/lib/postgresql`. Many older guides mount `/var/lib/postgresql/data`. Following them with PostgreSQL 18 would mount the wrong path.

---

## Environment Configuration

`.env` is the **single source of truth** for configuration. Docker Compose reads the project's `.env` file automatically, and the Compose file maps Laravel's database variables to the variables the PostgreSQL image expects:

| Laravel variable (`.env`) | Planned value | PostgreSQL container variable |
|---|---|---|
| `APP_NAME` | `ExoAtlas` | — |
| `APP_URL` | `http://localhost:8000` | — |
| `DB_CONNECTION` | `pgsql` | — |
| `DB_HOST` | `db` | — |
| `DB_PORT` | `5432` | — |
| `DB_DATABASE` | `exoatlas` | `POSTGRES_DB` |
| `DB_USERNAME` | `exoatlas` | `POSTGRES_USER` |
| `DB_PASSWORD` | *local development secret* | `POSTGRES_PASSWORD` |

Rules:

- **`DB_PASSWORD` is a local development secret.** Each developer chooses their own value in their local `.env`.
- `.env` is ignored by Git and must never be committed.
- `.env.example` documents variable names and non-secret defaults only. It must never contain real credentials.
- No credentials or secrets may appear in this document, the Dockerfile or the Compose file.

> **Note:** PostgreSQL only reads the `POSTGRES_*` variables when it initializes an **empty** data volume. Changing them later does not change an existing database. The volume must be recreated, which deletes its data (see [Persistence and Lifecycle](#persistence-and-lifecycle)).

---

## Development Workflow

### Decisions

- The project stays on its **current Windows NTFS filesystem** for now.
- The application source is **bind-mounted** into the `app` container.
- **Node.js 24 and Vite run on the Windows host.** There is **no Node.js container.**
- **Redis and queue workers are not part of this stage.** They will be introduced only when a feature needs them.
- **`.wslconfig` is not created or modified** at this stage.
- **Docker's data directory stays on the internal drive.** It must not be moved to the external USB drive, which is slower and is not always connected.

### Planned commands

```powershell
docker compose up -d                          # start the environment
docker compose exec app composer install      # install PHP dependencies
docker compose exec app php artisan migrate   # run migrations
docker compose exec app php artisan test      # run the test suite
docker compose logs -f app                    # follow application logs
docker compose down                           # stop (database data is kept)

npm install                                   # on the host
npm run dev                                   # on the host: Vite dev server
```

### Vite on the host

The Vite dev server runs on the Windows host at `http://localhost:5173`. The expected flow:

1. `npm run dev` on the host writes `public/hot`. The bind mount makes it visible inside the container.
2. Laravel's `@vite` directive reads `public/hot` and points the browser to the Vite dev server.
3. The browser loads assets and receives hot reloads directly from `localhost:5173` on the host.

Verified in Sprint 1, Task 9, with no extra Vite `server` configuration:

- `public/hot` contains `http://[::1]:5173`, and the page served by the container loads `@vite/client`, `app.ts`, `app.css` and the fonts from it.
- The dev server answers with `Access-Control-Allow-Origin: http://localhost:8000`. This relies on `APP_URL` being `http://localhost:8000`.
- `npm run build` writes production assets to `public/build`, which the container serves without the dev server.
- Stop the dev server with `Ctrl+C`. If it is killed abruptly and `public/hot` is left behind, delete that file, otherwise pages keep loading assets from the stopped dev server.

---

## Database Testing Strategy

**Implemented (Sprint 1, Task 6).**

- **Development** uses the `exoatlas` PostgreSQL database.
- **Automated tests** use a separate **`exoatlas_testing`** database on the same PostgreSQL service.
- The test configuration must **never** be able to run destructive operations (such as `RefreshDatabase`, `migrate:fresh` or truncation) against the development database.

### How it works

| Piece | Role |
|---|---|
| [`docker/postgres/init/01-create-testing-database.sql`](../docker/postgres/init/01-create-testing-database.sql) | Mounted at `/docker-entrypoint-initdb.d`. Creates `exoatlas_testing` when a **new, empty** volume is initialized. |
| [`phpunit.xml`](../phpunit.xml) | Forces `DB_CONNECTION=pgsql` and `DB_DATABASE=exoatlas_testing` (`force="true"`, so no other environment value can override them). Host, port and credentials come from `.env`. |
| [`tests/TestCase.php`](../tests/TestCase.php) | **Safety guard.** Aborts the test run if the configured database is not `exoatlas_testing`. It runs in `createApplication()`, before traits such as `RefreshDatabase` touch the database. |
| [`tests/Feature/TestingDatabaseTest.php`](../tests/Feature/TestingDatabaseTest.php) | Confirms the suite really runs on PostgreSQL `exoatlas_testing` and that migrations apply there. |

### Running the tests

```powershell
docker compose exec app php artisan test
```

### Existing volumes

The init script only runs when the volume is first created. A volume created before this script existed does not have the testing database. Create it once, without affecting development data:

```powershell
docker compose exec db sh -c 'createdb -U "$POSTGRES_USER" exoatlas_testing'
```

---

## Persistence and Lifecycle

| Command | Containers | Database volume `exoatlas-pgdata` |
|---|---|---|
| `docker compose stop` | Stopped | Kept |
| `docker compose down` | Removed | **Kept** |
| `docker compose down -v` | Removed | **Permanently deleted** |
| `docker volume rm exoatlas-pgdata` | — | **Permanently deleted** |
| `docker system prune --volumes` | Unused ones removed | **Deleted if no container uses it** |

> ⚠️ **Be careful with destructive commands.** Commands with `-v`, `--volumes` or `volume rm` permanently delete stored database data. There is no undo. Imported data can be restored by re-running the NASA import once it exists, but any other local data is lost.

---

## Resource Considerations

These are qualitative guidelines. No machine-specific limits are set at this stage.

- **Memory:** Docker Desktop and its WSL2 backend reserve system memory even when containers are idle. Monitor usage after implementation with `docker stats` and the Windows Task Manager (`vmmem` process).
- **Filesystem performance:** bind mounts from a Windows NTFS filesystem are slower than a native Linux filesystem, especially for the many small files in `vendor/`. OPcache reduces the impact. If performance becomes a problem, moving the project into a WSL Linux distribution is the documented alternative.
- **Disk usage:** Docker's virtual disk grows with images, build cache and volumes, and does not shrink by itself. Run cleanup commands such as `docker builder prune` periodically, and avoid deleting volumes by accident (see above).
- **Image size:** Alpine-based images and the absence of a Node.js, Redis or queue container keep the footprint small.
- **No premature tuning:** resource limits and WSL configuration are reviewed only after the initial implementation, based on measured usage.

---

## Acceptance Criteria

> ✅ **All criteria met.** Verified on 2026-12-16 (Sprint 1, Task 5) with Docker Engine 29.10, PHP 8.4.28 and PostgreSQL 18.7.

| Criterion | Verification | Result |
|---|---|---|
| `docker compose config` succeeds | `docker compose config --quiet`. Fails on purpose when `DB_PASSWORD` is empty. | ✅ |
| The application image builds successfully | `docker compose build app` (image `exoatlas-app:dev`, 181 MB) | ✅ |
| PHP 8.4 and all required extensions are available | `php -v` → 8.4.28; `pdo_pgsql`, `intl`, `zip`, `bcmath`, `pcntl`, `opcache` loaded | ✅ |
| Laravel runs using PostgreSQL 18 | `php artisan db:show` → PostgreSQL 18.7, connection `pgsql`, host `db` | ✅ |
| Database migrations run successfully | `php artisan migrate`; `migrate:status` → 3 migrations Ran | ✅ |
| Data persists after stopping and restarting | Same cluster `system_identifier` and migrations after `docker compose down` / `up` | ✅ |
| The application responds at `http://localhost:8000` | `GET /` → HTTP 200; sessions stored in PostgreSQL | ✅ |
| The health endpoint `/up` responds | `GET /up` → HTTP 200 | ✅ |
| Composer validation succeeds | `composer validate` in the container | ✅ |
| No secrets are committed to Git | `.env` untracked; no `DB_PASSWORD` value in tracked files | ✅ |

**Observations:**

- Idle memory: about 50 MB for `app` and 30 MB for `db`.
- Requests take about 1.2–1.4 s, and the test suite about 20 s, because of the NTFS bind mount. Accepted for now (see [Resource Considerations](#resource-considerations)).
- Right after `docker compose up --wait`, the server may need about a second before it accepts connections, because `app` has no health check of its own.

---

## Out of Scope for This Stage

- Laravel Sail
- Node.js container
- Redis
- Queue worker container
- Production images and deployment configuration
- `.wslconfig` changes
