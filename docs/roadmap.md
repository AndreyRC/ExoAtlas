# Roadmap

This roadmap outlines the planned development of **ExoAtlas**. It is intended to guide the project evolution while keeping the MVP focused and achievable.

> **Current Status:** 🚧 Sprint 3 — Search & Exploration (Sprints 1–2 complete; catalogue, planet and star pages, SVG visuals done; WebGL planet render next)

---

# Sprint 0 — Planning

## Goals

- Define project vision
- Define MVP scope
- Research NASA Exoplanet Archive API
- Design database model
- Create project architecture
- Setup GitHub repository
- Setup project documentation

**Deliverables**

- Vision document
- Architecture document
- Initial roadmap
- Database diagram
- README

---

# Sprint 1 — Foundation

## Goals

- Initialize Laravel project
- Configure Docker environment
- Configure PostgreSQL database
- Create initial project structure
- Create Planet model
- Create Star model
- Create migrations
- Create repositories
- Configure coding standards
- Specify the frontend ([frontend.md](frontend.md))
- Set up the frontend foundation (Inertia.js + Vue 3 + TypeScript)

**Deliverables**

- Running development environment
- Database schema
- Initial backend architecture
- Frontend foundation with a base layout and theme

---

# Sprint 2 — Data Import

## Goals

- Integrate NASA Exoplanet Archive
- Create import service
- Create import command
- Normalize imported data
- Handle invalid records
- Schedule automatic synchronization

**Deliverables**

- Functional data importer
- Local astronomical database
- Scheduled synchronization

---

# Sprint 3 — Search & Exploration

## Goals

- Home page
- Planet search
- Advanced filters
- Planet details page
- Star details page
- Pagination
- Sorting
- Procedurally rendered planet (WebGL)
- Host star in its true colour
- Orbit diagram with habitable zone
- Planet size comparison
- About / data sources page

**Deliverables**

- Fully searchable catalog
- Responsive interface
- Data-driven planet and star visuals

---

# Sprint 4 — Dashboard

## Goals

- Statistics dashboard
- Discovery timeline
- Discovery methods chart
- Planet size distribution
- Temperature distribution
- Distance statistics

**Deliverables**

- Interactive dashboard
- Scientific visualizations

---

# Sprint 5 — Advanced Features

## Goals

- User authentication
- Favorites
- Planet comparison
- Saved searches
- Light theme option (the interface is dark-first)
- User preferences

**Deliverables**

- Personalized experience
- Account management

---

# Sprint 6 — Public API

## Goals

- REST API
- API authentication
- API documentation
- Rate limiting
- Versioning

**Deliverables**

- Public developer API
- OpenAPI documentation

---

# Sprint 7 — Production Release

## Goals

- Performance optimization
- Caching
- Automated tests
- CI/CD
- Monitoring
- Deployment

**Deliverables**

- Production-ready application
- Version 1.0

---

# Future Ideas

These features are not part of the initial roadmap but may be implemented in future releases.

- 🌌 3D Galaxy Map (otimist plan)
- 🔭 Interactive sky viewer around each host star
- 🪐 3D planetary system view
- 🛰️ Telescope Explorer
- ⭐ Star Catalog
- 🌍 Habitable Zone Calculator
- 📡 Space Missions Database
- ☄️ Near-Earth Objects
- 🌠 Astronomical Events Calendar
- 🤖 AI-powered planet search
- 📊 Custom dashboards
- 📱 Progressive Web App (PWA)

---

# Long-Term Vision

ExoAtlas aims to become a modern platform for exploring exoplanetary systems, combining scientific data with a clean and intuitive user experience. The project is also intended to demonstrate enterprise-level software architecture, backend development, API integration, and modern Laravel best practices.