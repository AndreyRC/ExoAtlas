# Architecture

## Overview

ExoAtlas follows a layered architecture designed to separate data collection, business logic and presentation.

The application periodically synchronizes confirmed exoplanet data from the NASA Exoplanet Archive into a local database. All user interactions are performed using locally stored data, ensuring better performance and reliability.

---

## High-Level Architecture

```text
                  NASA Exoplanet Archive
                            │
                            ▼
                  Data Import Service
                            │
                            ▼
                    PostgreSQL Database
                            │
                            ▼
                    Laravel Application
                 ┌──────────┴──────────┐
                 ▼                     ▼
          Web Interface          REST API
     (Inertia.js + Vue 3)
```

---

## Components

### NASA Exoplanet Archive

Official source of astronomical data used by the application.

### Data Import Service

Responsible for:

- Fetching data from NASA
- Validating responses
- Normalizing data
- Updating the local database

### PostgreSQL Database

Stores all astronomical information used by the application.

Using a local database allows:

- Faster searches
- Complex filtering
- Reduced dependency on external services

### Laravel Application

Core of the system.

Responsibilities include:

- Business logic
- Authentication (future)
- Data processing
- API endpoints
- Rendering the web interface

### Web Interface

Provides a responsive, visually rich interface for users to explore exoplanets.

Built with **Inertia.js, Vue 3 and TypeScript**. Laravel controllers return Inertia responses whose props are shaped by API Resources, the same resources the REST API will reuse. Derived scientific values (planet classification, habitable zone) are computed server-side; rendering (SVG and WebGL visuals) happens in the browser.

See [frontend.md](frontend.md) for the full specification.

### REST API

Exposes selected application data for external integrations.

---

## Design Principles

- Separation of concerns
- Scalability
- Maintainability
- Performance
- Clean architecture
- API-first mindset