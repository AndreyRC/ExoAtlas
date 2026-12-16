# NASA Exoplanet Archive API

## Overview

The ExoAtlas uses the NASA Exoplanet Archive as its primary source of
confirmed exoplanet data.

The archive provides programmatic access through the **Table Access
Protocol (TAP)**, an HTTP-based service that accepts ADQL queries and
can return data in formats such as CSV, JSON, TSV and VOTable.

For the ExoAtlas MVP, TAP will be the main interface used to retrieve
planetary-system data.

## Main TAP Service

The main TAP service is:

`https://exoplanetarchive.ipac.caltech.edu/TAP`

For synchronous queries through a browser or HTTP client:

`https://exoplanetarchive.ipac.caltech.edu/TAP/sync?query=`

Queries use ADQL and follow the general structure:

``` text
SELECT <columns>
FROM <table>
WHERE <conditions>
```

## Relevant Tables

### Planetary Systems (`ps`)

The `ps` table contains planetary-system data with a row for each
planet/reference combination.

It includes planet, host-star and system parameters, as well as
discovery and observational information.

This table is useful when the ExoAtlas needs to preserve the different
parameter sets and references available in the archive.

### Planetary Systems Composite Parameters (`pscomppars`)

The `pscomppars` table contains one row per planet and provides a more
complete composite set of parameters.

It is particularly useful for presenting a unified view of the known
exoplanet population and for statistical exploration.

For the MVP, `pscomppars` is a candidate for the main import source
because it provides one record per planet. The final choice should be
made during database design.

## Important Fields

The following fields are relevant to the initial ExoAtlas model.

  -----------------------------------------------------------------------
  Field                   Description             Possible ExoAtlas use
  ----------------------- ----------------------- -----------------------
  `pl_name`               Planet name             Planet
                                                  identifier/display name

  `hostname`              Host star name          Relationship with host
                                                  star

  `discoverymethod`       Discovery method        Discovery information

  `disc_year`             Discovery year          Discovery information

  `pl_orbper`             Orbital period          Planetary properties

  `pl_rade`               Planet radius in Earth  Planetary properties
                          radii                   

  `pl_masse`              Planet mass in Earth    Planetary properties
                          masses                  

  `pl_eqt`                Equilibrium temperature Planetary properties

  `pl_orbsmax`            Semi-major axis         Orbital properties

  `sy_dist`               Distance to the         System information
                          planetary system        

  `sy_snum`               Number of stars in the  System information
                          system                  

  `sy_pnum`               Number of planets in    System information
                          the system              

  `ra`                    Right ascension         Sky position

  `dec`                   Declination             Sky position

  `default_flag`          Indicates the archive's Selecting a default
                          default parameter set   solution
  -----------------------------------------------------------------------

The exact fields used by ExoAtlas will be defined during the database
design stage.

## Example Queries

### Retrieve basic planet information

``` sql
SELECT pl_name, hostname, pl_rade, pl_masse
FROM ps
```

### Filter by orbital period

``` sql
SELECT pl_name, hostname, pl_orbper
FROM ps
WHERE pl_orbper > 300
```

### Retrieve default solutions

``` sql
SELECT pl_name, hostname, pl_rade, pl_masse
FROM ps
WHERE default_flag = 1
```

### Return JSON

The TAP service supports output formats through the `format` parameter.

Example:

``` text
https://exoplanetarchive.ipac.caltech.edu/TAP/sync?query=select+pl_name,hostname,pl_rade+from+ps&format=json
```

### Return CSV

``` text
https://exoplanetarchive.ipac.caltech.edu/TAP/sync?query=select+pl_name,hostname,pl_rade+from+ps&format=csv
```

## Schema Discovery

The TAP service exposes metadata through `TAP_SCHEMA`.

List available tables:

``` sql
SELECT schema_name, table_name
FROM TAP_SCHEMA.tables
```

Inspect columns for `ps`:

``` sql
SELECT *
FROM TAP_SCHEMA.columns
WHERE table_name = 'ps'
```

This can be used to inspect column names, data types and other metadata
before designing the ExoAtlas database.

## Data Import Considerations

The ExoAtlas should not blindly import every column available in the
NASA archive.

The import process should:

1.  Query only the fields required by ExoAtlas.
2.  Define how missing values are handled.
3.  Preserve the source and reference information when necessary.
4.  Decide whether `ps` or `pscomppars` is the primary source.
5.  Avoid duplicating information that can be represented through
    relationships.
6.  Allow the import process to be executed repeatedly as the archive is
    updated.

## Planned ExoAtlas Integration

The planned data flow is:

``` text
NASA Exoplanet Archive
        ↓
TAP / ADQL
        ↓
NASA Client
        ↓
Import Service
        ↓
Laravel Models
        ↓
PostgreSQL Database
        ↓
REST API
        ↓
ExoAtlas Interface
```

The Laravel implementation will be divided into a NASA client
responsible for communication with the archive and an import service
responsible for transforming and persisting the returned data.

## NASA Client (implemented)

`App\Services\Nasa\ExoplanetArchiveClient::query(string $adql)` sends a
synchronous TAP request (`GET /TAP/sync?query=...&format=csv`) and
returns the rows as associative arrays of strings, keyed by column name.
Empty values become `null`. The client only transports data; mapping
rows to the domain model belongs to the import service.

Behaviour:

-   **Errors:** a rejected query comes back as a VOTable with
    `<INFO name="QUERY_STATUS" value="ERROR">` (HTTP 400, verified with
    an Oracle error). The client throws `ExoplanetArchiveException` with
    the archive's message. A VOTable with HTTP 200 is treated the same way.
-   **Retries:** connection failures, HTTP 429 and HTTP 5xx are retried.
    Query errors (other 4xx) are not.
-   **CSV:** parsed as RFC 4180 (`fgetcsv` with `escape: ''`). A row with
    the wrong number of fields aborts the query.
-   **Tests:** `Http::preventStrayRequests()` runs for every test, so the
    suite can never call the archive.

Settings in `config/services.php` (`nasa_exoplanet_archive`), all
optional in `.env`:

  Variable                                  Default
  ----------------------------------------- ------------------------------------------------------
  `NASA_EXOPLANET_ARCHIVE_URL`              `https://exoplanetarchive.ipac.caltech.edu/TAP/sync`
  `NASA_EXOPLANET_ARCHIVE_TIMEOUT`          `120` seconds
  `NASA_EXOPLANET_ARCHIVE_CONNECT_TIMEOUT`  `10` seconds
  `NASA_EXOPLANET_ARCHIVE_RETRIES`          `2` (3 attempts in total)
  `NASA_EXOPLANET_ARCHIVE_RETRY_SLEEP_MS`   `2000`

## Initial Architecture Decisions

Current decisions:

-   **Data source:** NASA Exoplanet Archive
-   **Programmatic access:** TAP
-   **Query language:** ADQL
-   **Primary candidate tables:** `ps` and `pscomppars`
-   **Initial data format:** JSON or CSV, depending on the
    implementation needs
-   **Application:** Laravel
-   **Planned database:** PostgreSQL

These decisions may change during database design and implementation.

## References

-   NASA Exoplanet Archive --- TAP User Guide
-   NASA Exoplanet Archive --- Planetary Systems and Planetary Systems
    Composite Parameters
-   NASA Exoplanet Archive --- API User Guide
-   NASA Exoplanet Archive --- Pre-generated API Queries
