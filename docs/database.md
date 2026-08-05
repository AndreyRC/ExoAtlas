# ExoAtlas Database Design

## Initial Domain

The initial ExoAtlas domain is composed of three main objects:

- `PlanetarySystem`
- `Star`
- `Exoplanet`

The initial model is based primarily on data available through the NASA Exoplanet Archive's `ps` and `pscomppars` tables.

## Entity Relationship Diagram

```mermaid
erDiagram

    PLANETARY_SYSTEM ||--o{ STAR : contains
    PLANETARY_SYSTEM ||--o{ EXOPLANET : contains
    STAR ||--o{ EXOPLANET : hosts

    PLANETARY_SYSTEM {
        bigint id PK
        string name
        string hd_id
        string hip_id
        string tic_id
        string gaia_dr3_id
        decimal distance_pc
        decimal right_ascension
        decimal declination
        int star_count
        int planet_count
    }

    STAR {
        bigint id PK
        bigint planetary_system_id FK
        string name
        string spectral_type
        decimal effective_temperature
        decimal radius
        decimal mass
        decimal metallicity
        decimal luminosity
        decimal surface_gravity
        decimal age
    }

    EXOPLANET {
        bigint id PK
        bigint planetary_system_id FK
        bigint star_id FK
        string name
        string letter
        decimal radius_earth
        decimal mass_earth
        decimal density
        decimal equilibrium_temperature
        decimal insolation_flux
        decimal orbital_period
        decimal semi_major_axis
        decimal eccentricity
        decimal inclination
        string discovery_method
        int discovery_year
        boolean transit_detected
        boolean rv_detected
        boolean imaging_detected
        boolean astrometry_detected
    }
```

## Relationships

### Planetary System → Stars

A planetary system can contain multiple stars.

This relationship is important for representing binary and multiple-star systems.

### Planetary System → Exoplanets

A planetary system can contain multiple confirmed exoplanets.

### Star → Exoplanets

A star can host multiple exoplanets.

For the initial MVP, the `Star` entity represents the host star associated with the exoplanet data imported from the NASA Exoplanet Archive.

## Design Notes

The initial model intentionally represents only the fields considered relevant to the MVP.

The ExoAtlas should not reproduce the complete NASA Exoplanet Archive schema directly. Instead, NASA fields will be mapped to domain objects appropriate for the application.

The initial implementation will use `pscomppars` as the primary candidate source for the consolidated planet catalog, while `ps` may be integrated later to preserve reference-specific parameter solutions.

NASA-specific reference data, parameter uncertainties, historical parameter solutions and additional stellar components will be considered in future iterations.

## Initial Objects

### PlanetarySystem

Represents a planetary system and stores system-level information such as:

- System name
- Astronomical identifiers
- Distance
- Sky coordinates
- Number of stars
- Number of planets

### Star

Represents a host star and stores relevant stellar properties such as:

- Name
- Spectral type
- Effective temperature
- Radius
- Mass
- Metallicity
- Luminosity
- Surface gravity
- Age

### Exoplanet

Represents a confirmed exoplanet and stores properties such as:

- Name
- Planet designation
- Physical properties
- Orbital properties
- Discovery information
- Detection methods

## Future Evolution

The initial model is expected to evolve as the data synchronization layer is implemented.

Potential future objects include:

- `Discovery`
- `Reference`
- `PlanetaryParameter`
- `Observation`
- `DataSource`

These should only be introduced when the application requires the additional scientific detail.

## Data Flow

The planned relationship between the external data source and the ExoAtlas domain is:

```text
NASA Exoplanet Archive
          |
          v
      NASA Client
          |
          v
     Import Service
          |
          v
   Domain Objects
   /      |      \
  v       v       v
System   Star   Exoplanet
          |
          v
       Database
```

The domain model should remain independent from the structure of the NASA API wherever practical.
