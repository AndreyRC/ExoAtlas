# ExoAtlas Database Design

> **Status:** ✅ Schema implemented (Tasks 13–15): `planetary_systems`, `stars` and `exoplanets` tables with models, factories and tests. Imported with `php artisan exoatlas:import` (Tasks 16–18). First import on 2026-12-16: 6,477 planets, 4,868 systems and stars, no skipped rows, about 6 s; development database about 14 MB.
>
> The mapping below was verified against the NASA Exoplanet Archive on 2026-12-16, using the archive's `TAP_SCHEMA` metadata and the real `pscomppars` data. The migrations in Tasks 13–15 implement it.

---

## Initial Domain

The initial ExoAtlas domain is composed of three main objects:

- `PlanetarySystem`
- `Star`
- `Exoplanet`

The model is based on the NASA Exoplanet Archive's **`pscomppars`** table (Planetary Systems Composite Parameters): one row per confirmed planet, with one set of parameters per planet. The `ps` table (one row per planet and publication) may be integrated later to show alternative parameter solutions.

The domain model does not reproduce the NASA schema. NASA columns are mapped to domain objects with explicit names and units.

---

## Source Data Profile

Measured on 2026-12-16:

| Fact | Value |
|---|---|
| Planets in `pscomppars` | 6,477 (one row each; `pl_name` is unique) |
| Distinct host stars (`hostname`) | 4,868 |
| Columns in `pscomppars` | 400 (ExoAtlas maps 44) |
| Parameter solutions in `ps` | 40,428 for the same 6,477 planets |
| Download of the mapped columns | About 2.3 MB as CSV, about 3 s (see [Import Rules](#import-rules)) |
| Estimated size in PostgreSQL | About 5 MB including indexes |

### Data quality facts that shape the design

| Fact | Consequence |
|---|---|
| **47% of masses are calculated** by NASA from the radius (`pl_bmassprov = "M-R relationship"`). Only 2,501 are measured masses; 926 are minimum masses (M·sin i). | Store the mass **kind**, so the interface can label estimates and minimum masses. |
| **24% of radii** and **18% of equilibrium temperatures** are calculated (their `*_reflink` contains `CALCULATED_VALUE`). | Store an `*_is_calculated` flag for radius and equilibrium temperature. |
| Some values are **limits**, not measurements (`pl_radelim`: 5 planets, `pl_bmasselim`: 238 planets). | Store the limit flags. |
| 58 planets are flagged **controversial** (`pl_controv_flag`). | Store the flag. |
| Planets of the same host always agree on system values (distance, coordinates, `sy_snum`, `sy_pnum`). | System values are stored once per system. |
| Planets of the same host **disagree on stellar parameters** for 192 hosts (NASA picks parameters per planet). | The importer resolves star values with a deterministic rule (see [Import Rules](#import-rules)). |
| `sy_pnum` differs from the number of planets in the table for 16 hosts. | `planet_count` stores NASA's reported value; the real count comes from the relationship. |
| `pscomppars` has **no system name column**, and 435 hosts belong to multi-star systems. One Gaia DR3 ID is shared by two hosts (HD 41004 A and B). | MVP rule: **one planetary system per host star**. Grouping multi-star systems is a future improvement. |
| HD and HIP names are missing for about 82% of hosts; Gaia DR3 and TIC IDs for about 5–6%. | All identifiers are nullable; none is unique. |
| Values span many orders of magnitude (orbital period 0.09 days to 4×10⁸ days; mass 0.02 to 9,535 Earth masses). | Measurements are stored as `double precision`, like the source, instead of fixed-precision decimals. |

---

## Entity Relationship Diagram

```mermaid
erDiagram

    PLANETARY_SYSTEM ||--o{ STAR : contains
    PLANETARY_SYSTEM ||--o{ EXOPLANET : contains
    STAR ||--o{ EXOPLANET : hosts

    PLANETARY_SYSTEM {
        bigint id PK
        string name UK
        double distance_pc
        double right_ascension_deg
        double declination_deg
        smallint star_count
        smallint planet_count
        timestamp last_synced_at
    }

    STAR {
        bigint id PK
        bigint planetary_system_id FK
        string name UK
        string hd_name
        string hip_name
        string tic_id
        string gaia_dr3_id
        string spectral_type
        double effective_temperature_k
        double radius_solar
        double mass_solar
        double metallicity_dex
        string metallicity_ratio
        double luminosity_log_solar
        double surface_gravity_log_cgs
        double age_gyr
        timestamp last_synced_at
    }

    EXOPLANET {
        bigint id PK
        bigint planetary_system_id FK
        bigint star_id FK
        string name UK
        string letter
        double radius_earth
        boolean radius_is_calculated
        smallint radius_limit
        double mass_earth
        string mass_kind
        smallint mass_limit
        double density_g_cm3
        double equilibrium_temperature_k
        boolean equilibrium_temperature_is_calculated
        double insolation_flux_earth
        double orbital_period_days
        double semi_major_axis_au
        double eccentricity
        double inclination_deg
        string discovery_method
        smallint discovery_year
        string discovery_facility
        string discovery_publication_month
        boolean transit_detected
        boolean radial_velocity_detected
        boolean imaging_detected
        boolean astrometry_detected
        boolean is_controversial
        timestamp last_synced_at
    }
```

All tables also have Laravel's `created_at` and `updated_at`.

---

## Field Mapping

Units come from the archive's `TAP_SCHEMA.columns`. Every measured value is nullable: a missing NASA value is stored as `NULL`, never as zero or an estimate.

### `planetary_systems`

| Column | NASA column | Type | Unit / meaning |
|---|---|---|---|
| `name` | `hostname` | `varchar(255)`, **unique** | Natural key (one system per host star in the MVP) |
| `distance_pc` | `sy_dist` | `double` | Parsecs |
| `right_ascension_deg` | `ra` | `double` | Degrees |
| `declination_deg` | `dec` | `double` | Degrees |
| `star_count` | `sy_snum` | `smallint` | Stars in the system, as reported by NASA |
| `planet_count` | `sy_pnum` | `smallint` | Planets in the system, as reported by NASA |
| `last_synced_at` | — | `timestamp` | Last import that included this system |

### `stars`

| Column | NASA column | Type | Unit / meaning |
|---|---|---|---|
| `planetary_system_id` | — | `bigint`, FK | Owning system |
| `name` | `hostname` | `varchar(255)`, **unique** | Natural key |
| `hd_name` | `hd_name` | `varchar(255)` | Henry Draper catalogue ID |
| `hip_name` | `hip_name` | `varchar(255)` | Hipparcos catalogue ID |
| `tic_id` | `tic_id` | `varchar(255)` | TESS Input Catalog ID |
| `gaia_dr3_id` | `gaia_dr3_id` | `varchar(255)`, indexed | Gaia DR3 ID (not unique) |
| `spectral_type` | `st_spectype` | `varchar(255)` | For example `M8.0 V` |
| `effective_temperature_k` | `st_teff` | `double` | Kelvin |
| `radius_solar` | `st_rad` | `double` | Solar radii |
| `mass_solar` | `st_mass` | `double` | Solar masses |
| `metallicity_dex` | `st_met` | `double` | dex |
| `metallicity_ratio` | `st_metratio` | `varchar(255)` | What the metallicity measures: `[Fe/H]` (5,154 rows), `[M/H]` (586), `[m/H]` (15), or empty |
| `luminosity_log_solar` | `st_lum` | `double` | **log₁₀** of solar luminosities |
| `surface_gravity_log_cgs` | `st_logg` | `double` | **log₁₀**(cm/s²) |
| `age_gyr` | `st_age` | `double` | Billions of years |
| `last_synced_at` | — | `timestamp` | Last import that included this star |

### `exoplanets`

| Column | NASA column | Type | Unit / meaning |
|---|---|---|---|
| `planetary_system_id` | — | `bigint`, FK | Owning system |
| `star_id` | — | `bigint`, FK | Host star |
| `name` | `pl_name` | `varchar(255)`, **unique** | Natural key |
| `letter` | `pl_letter` | `varchar(255)` | For example `e` |
| `radius_earth` | `pl_rade` | `double` | Earth radii |
| `radius_is_calculated` | `pl_rade_reflink` | `boolean` | True when the reference is `CALCULATED_VALUE` (computed in the query, see Import Rules) |
| `radius_limit` | `pl_radelim` | `smallint` | NASA limit flag: `0` value, `1` upper limit, `-1` lower limit |
| `mass_earth` | `pl_bmasse` | `double` | Earth masses ("best mass", see below) |
| `mass_kind` | `pl_bmassprov` | `varchar(255)` | `mass`, `minimum_mass`, `mass_from_minimum_mass`, `calculated_from_radius` |
| `mass_limit` | `pl_bmasselim` | `smallint` | NASA limit flag, as for radius |
| `density_g_cm3` | `pl_dens` | `double` | g/cm³ |
| `equilibrium_temperature_k` | `pl_eqt` | `double` | Kelvin |
| `equilibrium_temperature_is_calculated` | `pl_eqt_reflink` | `boolean` | True when the reference is `CALCULATED_VALUE` |
| `insolation_flux_earth` | `pl_insol` | `double` | Multiples of the flux Earth receives |
| `orbital_period_days` | `pl_orbper` | `double` | Days |
| `semi_major_axis_au` | `pl_orbsmax` | `double` | Astronomical units |
| `eccentricity` | `pl_orbeccen` | `double` | 0 (circular) to below 1 |
| `inclination_deg` | `pl_orbincl` | `double` | Degrees |
| `discovery_method` | `discoverymethod` | `varchar(255)`, indexed | For example `Transit` (11 distinct values) |
| `discovery_year` | `disc_year` | `smallint`, indexed | Year |
| `discovery_facility` | `disc_facility` | `varchar(255)` | Telescope or survey |
| `discovery_publication_month` | `disc_pubdate` | `varchar(7)` | `YYYY-MM` (the archive gives month precision) |
| `transit_detected` | `tran_flag` | `boolean` | `1` → true |
| `radial_velocity_detected` | `rv_flag` | `boolean` | `1` → true |
| `imaging_detected` | `ima_flag` | `boolean` | `1` → true |
| `astrometry_detected` | `ast_flag` | `boolean` | `1` → true |
| `is_controversial` | `pl_controv_flag` | `boolean` | `1` → true |
| `last_synced_at` | — | `timestamp` | Last import that included this planet |

#### Mass

`pl_masse` (true mass only) is filled for just 39% of planets, so ExoAtlas uses **`pl_bmasse`**, the archive's "best mass". Its provenance column `pl_bmassprov` maps to `mass_kind`:

| `pl_bmassprov` | `mass_kind` | Planets | Meaning for the interface |
|---|---|---|---|
| `Mass` | `mass` | 2,501 | Measured mass |
| `Msini` | `minimum_mass` | 926 | Minimum mass (M·sin i); label as "at least" |
| `Msin(i)/sin(i)` | `mass_from_minimum_mass` | 15 | Mass derived from M·sin i with a known inclination |
| `M-R relationship` | `calculated_from_radius` | 3,035 | Estimated from the radius; label as an estimate |

The mapping is implemented by the `App\Enums\MassKind` enum (`MassKind::fromNasaProvenance()`), which the model uses as a cast. An unknown provenance value maps to `null` and fails validation for that row (see [Import Rules](#import-rules)), so a new NASA category is noticed instead of silently mislabelled.

### Indexes

Besides primary keys and the unique names:

- **Foreign keys:** `stars.planetary_system_id`, `exoplanets.planetary_system_id` and `exoplanets.star_id`. PostgreSQL does not index foreign keys automatically.
- **Search filters:** on `exoplanets`, `discovery_year`, `discovery_method`, `radius_earth`, `mass_earth`, `equilibrium_temperature_k`, `orbital_period_days`; on `planetary_systems`, `distance_pc`.
- **Lookups:** `stars.gaia_dr3_id`.

Further indexes are added when the search (Sprint 3) needs them.

### Integrity

- Deleting a system deletes its stars and planets (`ON DELETE CASCADE`).
- A planet's star must belong to the planet's system. This is enforced by the database with a composite foreign key: `exoplanets (star_id, planetary_system_id)` references `stars (id, planetary_system_id)`.

---

## Import Rules

These rules are implemented by `App\Services\Import\ExoplanetCatalogImporter` (query in `PscompparsQuery`, row validation and conversion in `PscompparsRowMapper`). The whole import runs in one database transaction.

1. **Query:** one ADQL query on `pscomppars` selecting only the mapped columns, returned as **CSV**. The two reference columns are long HTML links, so the query reduces them to flags:

   ```sql
   case when pl_rade_reflink like '%CALCULATED_VALUE%' then 1 else 0 end as pl_rade_calculated,
   case when pl_eqt_reflink  like '%CALCULATED_VALUE%' then 1 else 0 end as pl_eqt_calculated
   ```

   This keeps the download at about 2.3 MB instead of 3.8 MB. CSV is also much smaller than JSON. ADQL runs on Oracle: avoid reserved words such as `rows` as aliases; subqueries in `FROM` are not supported.
2. **Natural keys:** systems and stars by `hostname`, planets by `pl_name`. Rows are inserted or updated by these keys, so running the import again never creates duplicates.
3. **Missing values** are stored as `NULL`. If NASA removes a value, the next import clears it. The exception is the 0/1 flags (detection flags, controversial, calculated): an empty flag is stored as `false`.
4. **Host values for hosts with several planets:** for each stellar and system column, use the most frequent non-null value among the host's planets; ties are broken by the alphabetically first planet name. Deterministic, so repeated imports give the same result.
5. **Validation:** a row is skipped and logged (warning, with the row number, planet and reason) when it has no `pl_name` or `hostname`, an unknown `pl_bmassprov`, a mass without `pl_bmassprov`, a value of the wrong type (text in a numeric column, a limit flag other than -1/0/1, a date that is not `YYYY-MM`), or a `pl_name` already seen in the same download. The rest of the import continues.
6. **Sync tracking:** every imported row gets the import's `last_synced_at` (the run's start time). Planets that disappear from the archive are handled as described in [Synchronization](#synchronization).
7. **CSV parsing:** pass the `escape` argument to `fgetcsv()` explicitly (PHP 8.4 deprecates the default).

---

## Synchronization

- **Schedule:** `php artisan exoatlas:import` runs daily at 04:30 UTC through the Laravel scheduler, without overlapping runs. In Docker the scheduler is an opt-in service (see [docker.md](docker.md#scheduler-opt-in)). The command can also be run by hand at any time.
- **Run log:** every run, scheduled or manual, writes one row to `import_runs`:

  | Column | Meaning |
  |---|---|
  | `source` | `pscomppars` |
  | `status` | `running`, `succeeded` or `failed` |
  | `started_at`, `finished_at` | Run times; `started_at` is the `last_synced_at` given to imported rows |
  | `rows_read`, `systems`, `stars`, `planets`, `planets_created` | Counts from the import |
  | `stale_planets` | Planets in the database that this run did not see |
  | `skipped_count`, `skipped_rows` | Invalid rows (JSON list with row number, planet and reason) |
  | `error` | Failure message, for example the archive's error |

  A run left as `running` was interrupted (for example, the container stopped).
- **Planets that disappear from the archive** (retracted planets, or renamed ones) are **never deleted automatically**. Every run counts them as `stale_planets` (their `last_synced_at` is older than the run) and the command prints the count. Removing them is a manual decision. Reason: an archive hiccup that returns a partial table must never empty the catalogue, and a renamed planet should be reviewed rather than silently replaced. The interface may use `last_synced_at` to flag stale planets later.

---

## Relationships

### Planetary System → Stars

A planetary system can contain multiple stars. In the MVP each system has exactly one star (its host), because `pscomppars` does not group hosts into systems.

### Planetary System → Exoplanets

A planetary system can contain multiple confirmed exoplanets. `exoplanets.planetary_system_id` is redundant with the star's system and is kept for direct system queries. The database guarantees the two agree (see [Integrity](#integrity)).

### Star → Exoplanets

A star can host multiple exoplanets. Each planet has exactly one host star.

---

## Out of Scope for the MVP

- Parameter uncertainties (`*err1`, `*err2`) and per-value references (`*_reflink`, other than the calculated flags)
- Alternative parameter solutions from the `ps` table
- Grouping multi-star systems into a single planetary system
- Additional catalogue identifiers (Gaia DR2 and DR4, KIC, KOI)

These may be added when the application needs them.

---

## Future Evolution

Potential future objects include:

- `Discovery`
- `Reference`
- `PlanetaryParameter`
- `Observation`
- `DataSource`

These should only be introduced when the application requires the additional scientific detail.

## Data Flow

```text
NASA Exoplanet Archive (pscomppars, TAP/ADQL, CSV)
          |
          v
      NASA Client          (Task 16)
          |
          v
     Import Service        (Task 17)
          |
          v
   Domain Objects
   /      |      \
  v       v       v
System   Star   Exoplanet
          |
          v
   PostgreSQL Database
```

The domain model remains independent from the structure of the NASA API.
