# 🌌 ExoAtlas

[![CI](https://github.com/AndreyRC/ExoAtlas/actions/workflows/ci.yml/badge.svg)](https://github.com/AndreyRC/ExoAtlas/actions/workflows/ci.yml)

> Explore and compare confirmed exoplanets using NASA public datasets.

🚧 **Current Status:** Sprint 3 — Search & Exploration. The NASA catalogue (6,477 planets) is imported and synchronized daily; the searchable catalogue, planet and star pages and data-driven SVG visuals (size comparison, orbit diagram with habitable zone) are in place. The WebGL planet render and the statistics dashboard come next.

---

## About

ExoAtlas is an open-source web platform for exploring, searching and comparing confirmed exoplanets using publicly available astronomical datasets.

The project aims to provide an intuitive interface for exploring scientific data while demonstrating modern software engineering practices using Laravel.

---

## Goals

- Explore confirmed exoplanets
- Search by different astronomical parameters
- Compare planets and star systems
- Visualize astronomical data, with planet and star visuals generated from the scientific data
- Provide a modern, immersive and intuitive interface

---

## Technologies

| Area | Technology | Status |
|---|---|---|
| Backend | Laravel 13, PHP 8.4 | In use |
| Database | PostgreSQL 18 | In use |
| Environment | Docker (custom Compose setup) | In use |
| Styling and build | Tailwind CSS 4, Vite | In use |
| Frontend | Inertia.js, Vue 3, TypeScript | In use |
| Visuals | SVG (in use), Three.js / TresJS (planned) | In use |
| Public API | REST API | Planned |

---

## Roadmap

- 📋 Planning
- ⚙️ Backend
- 📥 Data Import
- 🔍 Search
- 🪐 Planet Details
- 📊 Dashboard
- 🌐 Public API

---

## Local Development

ExoAtlas runs in Docker: a PHP 8.4 application container and a PostgreSQL 18 database. Node.js and Vite run on your machine. The full environment specification is in [docs/docker.md](docs/docker.md).

### Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (on Windows, with the WSL2 backend)
- [Node.js](https://nodejs.org/) 24 and npm
- Git

PHP and Composer are **not** required on your machine. All PHP, Composer and Artisan commands run inside the container.

### First-time setup

```powershell
# 1. Clone the repository
git clone https://github.com/AndreyRC/ExoAtlas.git
cd ExoAtlas

# 2. Create your environment file, then set DB_PASSWORD in .env to a value of your choice
Copy-Item .env.example .env        # macOS/Linux: cp .env.example .env

# 3. Build the application image
docker compose build

# 4. Install PHP dependencies and generate the application key
#    (one-off containers, because the app cannot start before vendor/ exists)
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate

# 5. Start the environment and create the database tables
docker compose up -d
docker compose exec app php artisan migrate

# 6. Import the exoplanet catalogue from the NASA Exoplanet Archive (about 2.3 MB, under a minute)
docker compose exec app php artisan exoatlas:import

# 7. Install frontend dependencies
npm install
```

Open [http://localhost:8000](http://localhost:8000).

> `DB_PASSWORD` is only read when the database volume is first created. If you change it later, see [docs/docker.md](docs/docker.md#environment-configuration).

### Daily commands

| Task | Command |
|---|---|
| Start the environment | `docker compose up -d` |
| Stop the environment (data is kept) | `docker compose down` |
| Run Artisan commands | `docker compose exec app php artisan <command>` |
| Run Composer | `docker compose exec app composer <command>` |
| Update the data from NASA (safe to repeat) | `docker compose exec app php artisan exoatlas:import` |
| Follow application logs | `docker compose logs -f app` |
| Start the Vite dev server | `npm run dev` |
| Build frontend assets | `npm run build` |
| Check container status | `docker compose ps` |

> ⚠️ `docker compose down -v` **permanently deletes the database**. See [docs/docker.md](docs/docker.md#persistence-and-lifecycle).

### Running tests

```powershell
docker compose exec app php artisan test
```

Tests run against a separate `exoatlas_testing` PostgreSQL database and refuse to run against the development database.

### Code quality

| Check | Command |
|---|---|
| PHP code style (Pint) | `docker compose exec app composer lint:check` (fix with `composer lint`) |
| Lint Vue and TypeScript (ESLint) | `npm run lint` (fix with `npm run lint:fix`) |
| Formatting (Prettier) | `npm run format:check` (fix with `npm run format`) |
| Type check | `npm run type-check` |

GitHub Actions runs all of these, the security audits (`composer audit`, `npm audit`), the test suite against PostgreSQL 18 and the production build on every push to `main` and on every pull request ([workflow](.github/workflows/ci.yml)).

---

## Documentation

Project documentation is available in the [`docs`](docs) directory.

- [Vision](docs/vision.md)
- [Architecture](docs/architecture.md)
- [Roadmap](docs/roadmap.md)
- [Database design](docs/database.md)
- [NASA Exoplanet Archive API](docs/nasa-api.md)
- [Docker environment](docs/docker.md)
- [Frontend](docs/frontend.md)

---

## License

This project is licensed under the MIT License.
