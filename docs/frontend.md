# Frontend Specification

> **Status:** 🏗️ Foundation implemented (Sprint 1, Task 9). **Visuals not implemented yet.**
>
> This document specifies the ExoAtlas user interface. The frontend foundation (Inertia.js + Vue 3 + TypeScript, base layout, theme tokens, home page) is in place. The visuals described here are built later, once the domain models and the NASA importer provide real data (see [roadmap.md](roadmap.md)).

---

## Goals

A visually impressive interface is a **primary objective** of ExoAtlas, alongside scientific accuracy.

- Make every planet page feel unique and worth exploring.
- Turn raw scientific parameters into visuals that non-specialists understand at a glance.
- Never trade accuracy for spectacle: every visual is derived from, and traceable to, the data.
- Stay fast and accessible on ordinary hardware.

---

## Key Constraint: The Data Has No Images

The NASA Exoplanet Archive provides **numbers, not pictures**. Only a tiny fraction of exoplanets have ever been directly imaged, and the archive has no image field.

ExoAtlas therefore **generates its visuals from the scientific parameters** (radius, mass, temperature, orbit, host star properties). Every planet gets a unique visual, including the thousands that have never been photographed.

### Scientific honesty

- Generated visuals are always labelled, for example: *"Illustration generated from measured parameters. Not an image of the planet."*
- The underlying values, with units, are always shown next to the visual.
- Missing values are shown as missing. Visuals degrade visibly (see [Missing data](#missing-data)) rather than inventing values.
- Data is credited to the NASA Exoplanet Archive, as stated in [NOTICE.md](../NOTICE.md).

---

## Technology Stack

| Concern | Choice | Reason |
|---|---|---|
| Page delivery | **Inertia.js** | Laravel keeps routing, controllers, validation and authorization. Vue renders pages without a separate API client or client-side router. |
| UI framework | **Vue 3** (Composition API, `<script setup>`) | Approachable, well supported by Laravel and Inertia, with a mature 3D ecosystem through TresJS. |
| Language | **TypeScript** | Typed page props and visual inputs catch data-shape mistakes early. Type-checked with `vue-tsc`. |
| Styling | **Tailwind CSS 4** | Already installed. Design tokens live in the `@theme` block. |
| Build | **Vite**, on the Windows host | Already installed (see [docker.md](docker.md)). |
| 3D rendering | **Three.js via TresJS** | Declarative Three.js scenes as Vue components. Loaded only on pages that use it. |
| 2D visuals | Hand-built **SVG** Vue components | Orbit diagrams and size comparisons need precise, scale-correct geometry. No library required. |
| Charts | **To be decided in Sprint 4** | Candidates: Apache ECharts, Observable Plot. Chosen when the dashboard is specified. |

**Rejected:** Livewire. Its interactivity runs through server round-trips, while ExoAtlas visuals (WebGL, animation, interactive charts) run entirely in the browser.

---

## Architecture

```text
 Browser                                Laravel (app container)
┌────────────────────────────┐        ┌──────────────────────────────────┐
│ Vue 3 page component        │◀──────│ Controller                       │
│  ├─ Layout                  │ props │  └─ Inertia::render('Planets/    │
│  ├─ UI components           │ (JSON)│        Show', [...])             │
│  └─ Visual components       │       │ API Resource (shapes the props)  │
│      (SVG, TresJS/WebGL)    │       │ Domain services (derived values) │
└────────────────────────────┘        │ Eloquent models → PostgreSQL     │
                                       └──────────────────────────────────┘
```

### Responsibilities

- **Controllers** stay thin. They load data and return `Inertia::render()`.
- **API Resources** (`JsonResource`) shape page props. The same resources are reused by the public REST API (Sprint 6), keeping the project API-first.
- **Derived scientific values are computed server-side** in domain services: planet classification, temperature band, habitable zone limits. They are then available to filters, sorting and the REST API, and have a single tested implementation.
- **Rendering-only mappings are computed client-side**: temperature to colour, sizes to pixels, camera and animation settings.

### Directory layout

Directory names are lowercase, following the Inertia v3 default (`resources/js/pages`) and Laravel's starter kits. Component files are PascalCase.

```text
resources/js/
├── app.ts               # Inertia + Vue bootstrap (pages are lazy-loaded, one chunk each)
├── pages/               # One component per Inertia page (Home.vue, planets/Index.vue, planets/Show.vue, ...)
├── layouts/             # Shared page layouts (AppLayout.vue)
├── components/          # Reusable UI components (cards, data tables, filters, badges)
├── visuals/             # Data-driven visuals (PlanetRender, StarRender, OrbitDiagram, SizeComparison)
├── composables/         # Shared Vue logic (reduced motion, WebGL support, visibility)
├── lib/                 # Pure TypeScript functions (colour mapping, scales, formatting)
└── types/               # TypeScript types for page props and shared props (inertia.d.ts)
```

### Toolchain notes

- **TypeScript is pinned to 6.x** (`~6.0`). TypeScript 7 is the native rewrite and does not ship the JavaScript API that `vue-tsc` depends on. Revisit when `vue-tsc` supports it.
- `npm run build` runs the type check (`vue-tsc --noEmit`) before `vite build`; `npm run type-check` runs it alone.
- Shared props from `HandleInertiaRequests::share()` are typed in `resources/js/types/inertia.d.ts`.

### Shared building blocks

| Piece | Purpose |
|---|---|
| `types/catalog.ts` | Data shapes sent by the server: `Measurement` (value, unit, `estimate`, `bound`, `note`), `Derived` (category with `estimate` and `atLeast`), `Paginated` |
| `lib/format.ts` | Number formatting: 3 significant digits, grouped large numbers, scientific notation for extremes, **"—" for missing values** |
| `components/MeasurementValue.vue` | Renders a measurement with "≥"/"≤" for bounds and an "estimate" badge (`compact` mode: an asterisk) |
| `components/DerivedValue.vue` | Renders a derived category ("at least Rocky", "estimate"), or an "insufficient data" badge |
| `components/ValueBadge.vue` | Caveat badge: `estimate` (starlight), `bound` (nebula), `missing` (faint) |
| `components/FactList.vue` | Labelled fact table with a slot per value |
| `components/PaginationLinks.vue` | Laravel paginator links |

Caveats are decided on the server (a calculated radius, a minimum mass, a limit) and only rendered by these components, so every page labels estimates the same way.

---

## Page Map

| Page | Contents | Sprint |
|---|---|---|
| **Home** (`/`, implemented) | Hero visual, search entry point, headline statistics, featured planets | 3 |
| **Planet catalog** (`/planets`, implemented) | Search, filters, sorting and pagination, all reflected in the URL query string so searches can be shared | 3 |
| **Planet details** (`/planets/{name}`, facts implemented; visuals in Task 28) | Rendered planet, key facts, size comparison, orbit diagram, host star summary, discovery information, data source | 3 |
| **Star / system details** (`/stars/{name}`, facts implemented; orbit diagram in Task 28) | Rendered star in its true colour, system orbit diagram, list of planets | 3 |
| **Dashboard** | Discovery timeline, discovery methods, size, temperature and distance distributions | 4 |
| **Compare** | Side-by-side planets and systems | 5 |
| **About / Data sources** (`/about`, implemented) | Project description, NASA Exoplanet Archive attribution, how the visuals are generated | 3 |

### Catalogue search parameters

The catalogue keeps its whole state in the URL query string, so every search can be bookmarked and shared. Implemented by `App\Services\Catalog\ExoplanetSearch`, validated by `App\Http\Requests\ExoplanetSearchRequest`.

| Parameter | Meaning | Example |
|---|---|---|
| `q` | Planet name, host star name or star catalogue identifier (HD, HIP, TIC, Gaia DR3) contains the text (case-insensitive, no wildcards). Full names are translated to the archive's short forms by `StarNameNormalizer`: constellations to IAU codes ("Tau Ceti" → "tau Cet"), Greek letters ("Epsilon" → "eps"), "Gliese" → "GJ", "HD10700" → "HD 10700", and IAU proper names of hosts ("Aldebaran" → "alf Tau"). Spaces and hyphens in planet names are optional ("kepler 22b") | `q=tau ceti` |
| `class[]` | Planet class: `rocky`, `sub_neptune`, `neptune_like`, `gas_giant` | `class[]=rocky` |
| `band[]` | Temperature band: `icy`, `temperate`, `warm`, `hot`, `ultra_hot` | `band[]=temperate` |
| `hz[]` | Habitable zone status: `conservative`, `optimistic`, `too_hot`, `too_cold` | `hz[]=conservative` |
| `method[]` | Discovery method, as named by NASA | `method[]=Transit` |
| `year_min`, `year_max` | Discovery year range | `year_min=2015` |
| `radius_min`, `radius_max` | Radius in Earth radii | `radius_max=1.6` |
| `mass_min`, `mass_max` | Mass in Earth masses | `mass_min=100` |
| `distance_max` | Distance from Earth in parsecs | `distance_max=20` |
| `sort` | `name` (default), `discovery_year`, `radius`, `mass`, `temperature`, `period`, `distance` | `sort=distance` |
| `dir` | `asc` (default) or `desc` | `dir=desc` |
| `page` | Page number, 25 planets per page | `page=2` |

Filters combine with AND; values inside one list filter combine with OR. A range filter excludes planets without that value. Sorting always puts planets without the value last, in both directions.

**When a name search finds nothing**, the page receives a `searchHelp` prop (otherwise `null`), built by `App\Services\Catalog\SearchHelp`:

- **Solar System names** ("Earth", "the Moon", "planet Mars") are explained: ExoAtlas lists planets around other stars. The page links to rocky planets in the conservative habitable zone instead.
- **"Did you mean"**: up to five star and planet names within a small edit distance of the query (about one edit per three characters, ignoring case, spaces and hyphens), after translating the query and correcting misspelled constellation words ("proxima centaury" → Proxima Cen). Stars come before their planets unless a planet is a closer match. Names are compared in PHP; this runs only for empty results, takes under 100 ms and needs no database extension such as `pg_trgm`.
- A button clears the search and all filters.

---

## Visual Catalog

### Procedurally rendered planet (MVP)

The headline element of the planet details page. A WebGL sphere whose appearance is derived from the data.

| Input | Drives |
|---|---|
| Radius (Earth radii), or mass when radius is missing | Planet class: rocky, sub-Neptune, Neptune-like or gas giant. Rocky planets get continents and craters; gas planets get bands and storms. |
| Equilibrium temperature | Palette and emission: icy, temperate, warm, hot, ultra-hot (glowing night side) |
| Host star colour | Lighting colour |
| Planet identifier | Seed for procedural noise, so a planet always looks the same |

The class boundaries are **illustrative rendering categories, not a scientific taxonomy**. They are defined in [science.md](science.md), implemented and tested in one server-side service, and documented on the About page.

### Host star in its true colour (MVP)

The star's effective temperature is converted to an approximate blackbody colour. Star size is shown relative to the Sun. Used on star pages and as the light source in planet renders.

### Orbit diagram to scale (MVP, implemented: `visuals/OrbitDiagram.vue`)

Top-down SVG diagram of the orbit, built from the semi-major axis and eccentricity, with the host star at a focus. When stellar luminosity and temperature are available, the **habitable zone** is shaded (conservative limits from Kopparapu et al.). The planet animates along its orbit at a speed proportional to its real orbital period. System pages show all known planets on the same scale.

Implementation rules:

- Orbit sizes and shapes are to scale; the star and planet dots are not. Periastron points right: the orbit's orientation is not in the data and is stated as illustrative, as are the starting positions (a stable phase derived from the planet name).
- Time scale: the fastest planet completes an orbit in 8 seconds; the others move proportionally. A planet without a period stays still.
- Missing data: an unknown eccentricity is drawn as a dashed circle and listed; a planet without a semi-major axis is not drawn and is listed.
- The habitable zone is shaded (conservative darker, optimistic lighter) unless it lies more than 3× beyond the outermost orbit; then its range is stated in text.
- Motion stops with `prefers-reduced-motion`, when the diagram is off screen, and with the Pause button.
- Planet colours follow the temperature band (`lib/planetColours.ts`) and are illustrative.

### Size comparison (MVP, implemented: `visuals/SizeComparison.vue`)

SVG circles comparing the planet with Earth, Neptune and Jupiter, to scale. A missing radius shows only the reference bodies with a "radius unknown" badge; an estimated radius or a limit is drawn with a dashed outline and labelled.

### Charts (Sprint 4)

Discovery timeline, discovery methods, and size, temperature and distance distributions on the dashboard.

### Later

| Visual | Notes |
|---|---|
| Interactive sky viewer | Real telescope imagery around the host star's coordinates (for example Aladin Lite). Requires a licensing and attribution check. |
| Artist concepts for famous planets | Only images with a clear licence, credited per image |
| 3D system view | Planets orbiting in 3D |
| 3D galaxy / star map | Out of scope for the MVP (see [vision.md](vision.md)) |

### Missing data

Many planets lack some parameters (for example mass or equilibrium temperature). Every visual defines its behaviour when an input is missing:

- **Fall back** to a documented alternative where one is scientifically reasonable (for example, planet class from mass when radius is missing).
- Otherwise **render a neutral version** with a visible "insufficient data" badge.
- **Never invent** values. Missing values appear as "—" in fact tables.

---

## Design Direction

- **Dark-first "deep space" theme.** Dark backgrounds let rendered stars and planets glow. A light theme can come later as a user preference (Sprint 5).
- **Colour from the data.** The interface is mostly neutral. Strong colour comes from stars, planets and charts.
- **Typography:** Instrument Sans (already configured in Vite), with tabular numerals for scientific values.
- **Motion with purpose.** Orbits, gentle planet rotation and page transitions. Never decorative motion that hides information.
- **Design tokens** (colours, spacing, radii, font sizes) defined once in Tailwind's `@theme`.

---

## Performance Budget

Targets for production builds:

| Metric | Target |
|---|---|
| JavaScript on pages without 3D | ≤ 150 KB gzipped |
| 3D code (Three.js / TresJS) | Lazy-loaded only on pages with a 3D visual |
| Largest Contentful Paint | < 2.5 s |
| 3D render loop | Paused when off-screen or when the tab is hidden |
| Device pixel ratio for WebGL | Capped at 2 |

The page content (facts, tables, text) never waits for the 3D scene to load.

---

## Accessibility

Target: **WCAG 2.2 level AA**.

- Every visual has a **text equivalent**: the facts table on the same page, plus a descriptive label.
- **`prefers-reduced-motion`** stops orbit animation and rotation and disables page transitions.
- **No WebGL** (or WebGL failure): show a static 2D fallback of the planet instead of an empty area.
- Full **keyboard navigation**, with visible focus states.
- **Colour is never the only carrier of meaning.** Classes and temperature bands also have text labels.
- Text contrast meets AA on the dark theme.

---

## Testing

| Layer | Tooling |
|---|---|
| Inertia responses (page component and props) | Laravel feature tests with Inertia's `assertInertia` helpers |
| Derived scientific values | PHP unit tests for the domain services |
| Pure TypeScript functions (colour mapping, scales) | Vitest, introduced with the first visual |
| Types | `vue-tsc` type check, run alongside the build |

---

## Frontend Foundation: Acceptance Criteria

> ✅ **All criteria met.** Verified on 2026-12-16 (Sprint 1, Task 9).

- [x] Inertia.js (server v3.8 and Vue adapter v3.11), Vue 3.5 and TypeScript 6.0 are installed and configured.
- [x] The Vite configuration builds the Vue + TypeScript entry point.
- [x] `npm run build` succeeds. Main bundle 64.6 KB gzipped (budget 150 KB); the home page is a separate 1 KB chunk.
- [x] The TypeScript type check (`vue-tsc`) succeeds.
- [x] `/` renders a minimal ExoAtlas home page through Inertia, with HTTP 200. Inertia XHR visits return JSON; stale asset versions get HTTP 409 as expected.
- [x] A base layout and the dark theme tokens exist.
- [x] The test suite passes, including a test asserting the home page Inertia component.
- [x] `composer validate` succeeds.
- [x] With `npm run dev` on the host, the page served by the container loads its assets from the Vite dev server, which allows the `http://localhost:8000` origin.

---

## Open Questions

| Question | Decide when |
|---|---|
| Chart library (ECharts or Observable Plot) | Sprint 4 dashboard specification |
| Server-side rendering (Inertia SSR) for shareable planet pages and SEO | Before the production release (Sprint 7) |
| Interface languages (English only, or also Portuguese) | Before Sprint 3 |
