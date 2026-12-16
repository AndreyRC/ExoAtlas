# Derived Scientific Values

> **Status:** ✅ Implemented (Tasks 21–22): `app/Services/Science` (`PlanetClassifier`, `HabitableZoneCalculator`, `StarColour`, `DerivedValuesUpdater`).

ExoAtlas shows a few values that NASA does not provide: a planet class, a temperature band, the habitable zone, and the colour of the host star. This document defines how each one is computed, which inputs it uses, and what happens when inputs are missing.

## Principles

1. **Computed on the server, rendered on the client.** The rules live in tested PHP services. The frontend only draws what the server sends (see [frontend.md](frontend.md)).
2. **Never invent values.** When the inputs are missing, the result is "insufficient data", never a guess. A fallback is used only when it is a documented, scientifically reasonable alternative.
3. **Show where a result comes from.** Every derived value carries its basis (which input was used) and whether that input is an estimate, so the interface can label it.
4. **Illustrative, not a taxonomy.** Planet classes and temperature bands are categories for exploring and rendering the catalogue. They are not official scientific classifications, and the About page says so.

## Data Coverage

Measured on the first import (2026-12-16, 6,477 planets, 4,868 stars):

| Input | Available | Note |
|---|---|---|
| Planet radius | 6,427 (99.2%) | 5 are upper or lower limits; 24% of radii are calculated by NASA |
| Mass only (no radius) | 43 | Class falls back to mass; 32 of these masses are only upper limits and cannot be used |
| No usable radius or mass | 39 after the rules below | Class: insufficient data |
| Equilibrium temperature | 5,935 (91.6%) | 18% are calculated by NASA |
| Insolation flux | 5,879 (90.8%) | Used for the habitable zone status |
| Semi-major axis | 5,978 (92.3%) | Used for the orbit diagram |
| Star effective temperature | 4,569 stars (93.9%) | 4,507 are within the habitable zone model range (2,600–7,200 K) |
| Star luminosity | 4,553 stars (93.5%) | |

Fallbacks considered and rejected because they would add no data:

- Equilibrium temperature from insolation would fill only 6 of the 542 missing values.
- Equilibrium temperature from the star's temperature and radius plus the semi-major axis would fill 0.
- Star luminosity from radius and temperature (Stefan–Boltzmann) would fill 0.

## Planet Class

Four classes, chosen to match how the planet is rendered (rocky surface or gas bands):

| Class | `planet_class` | By radius (R⊕) | By mass (M⊕), fallback | Solar System reference |
|---|---|---|---|---|
| Rocky | `rocky` | < 1.6 | < 2 | Earth (1.0 R⊕, 1.0 M⊕) |
| Sub-Neptune | `sub_neptune` | 1.6 to < 3.5 | 2 to < 10 | none |
| Neptune-like | `neptune_like` | 3.5 to < 6 | 10 to < 50 | Neptune (3.9 R⊕, 17 M⊕) |
| Gas giant | `gas_giant` | ≥ 6 | ≥ 50 | Saturn (9.4 R⊕, 95 M⊕), Jupiter (11.2 R⊕, 318 M⊕) |

Why these boundaries:

- **1.6 R⊕:** above about 1.5–1.6 R⊕ most planets are no longer rocky (Rogers 2015; the "radius valley", Fulton et al. 2017).
- **Mass boundaries:** a loose match to the radius classes. 2 M⊕ is close to the rocky/volatile transition of Chen & Kipping (2017).
- **Neptune (3.9 R⊕) and Saturn (9.4 R⊕)** must fall in the classes a reader expects.

Count per class on the first import: rocky 1,198, sub-Neptune 2,529, Neptune-like 517, gas giant 2,194, insufficient data 39. 16 of these come from the mass (13 as "at least"). A radius given only as a limit is not used (2 planets).

### Rules

1. **Use the radius** when it is present and is a measured value, not a limit (`radius_limit = 0`). Basis: `radius`. If `radius_is_calculated` is true, the result is marked as an estimate: NASA calculated that radius from the mass.
2. **Otherwise use the mass**, but only if it is not itself calculated from the radius (`mass_kind ≠ calculated_from_radius`) and is not an upper limit (`mass_limit ≠ 1`). Basis: `mass`.
   - With `mass_kind = minimum_mass`, or a lower limit (`mass_limit = -1`), the true mass is at least this value, so the class can only be equal or larger. Basis: `minimum_mass`. The interface says "at least <class>".
3. **Otherwise** the result is `null` (insufficient data).

Output: `planet_class` (nullable), `planet_class_basis` (`radius`, `mass`, `minimum_mass` or null) and `planet_class_is_estimate` (boolean).

## Temperature Band

Based on the equilibrium temperature: the temperature of the planet as a black body heated only by its star, with no atmosphere. It is not the surface temperature. Earth's is about 255 K, although its surface averages about 288 K.

| Band | `temperature_band` | Equilibrium temperature (K) | Rendering |
|---|---|---|---|
| Icy | `icy` | < 200 | Ice, pale blue and white |
| Temperate | `temperate` | 200 to < 320 | Earth-like range |
| Warm | `warm` | 320 to < 600 | Dry, ochre |
| Hot | `hot` | 600 to < 2,000 | Dark, red-orange |
| Ultra-hot | `ultra_hot` | ≥ 2,000 | Glowing night side |

The 2,000 K boundary follows the usual "ultra-hot Jupiter" threshold (dayside above about 2,000–2,200 K; Parmentier et al. 2018).

Count per band on the first import: icy 334, temperate 363, warm 1,415, hot 3,684, ultra-hot 139, missing 542.

### Rules

1. Use `equilibrium_temperature_k`. If `equilibrium_temperature_is_calculated` is true, the result is marked as an estimate.
2. If it is missing, the result is `null` (insufficient data). There is no fallback (see [Data Coverage](#data-coverage)).

Output: `temperature_band` (nullable) and `temperature_band_is_estimate` (boolean).

## Habitable Zone

The range of distances from a star where a rocky planet with an Earth-like atmosphere could keep liquid water on its surface. ExoAtlas uses **Kopparapu et al. (2014)**, 1 Earth-mass case.

### Boundaries

The effective stellar flux at each boundary, relative to the flux Earth receives:

```text
S_eff = S_eff☉ + a·T + b·T² + c·T³ + d·T⁴      with T = T_eff − 5780 K
```

| Boundary | Use | S_eff☉ | a | b | c | d |
|---|---|---|---|---|---|---|
| Recent Venus | Optimistic inner edge | 1.776 | 2.136e-4 | 2.533e-8 | −1.332e-11 | −3.097e-15 |
| Runaway greenhouse | Conservative inner edge | 1.107 | 1.332e-4 | 1.580e-8 | −8.308e-12 | −1.931e-15 |
| Maximum greenhouse | Conservative outer edge | 0.356 | 6.171e-5 | 1.698e-9 | −3.198e-12 | −5.575e-16 |
| Early Mars | Optimistic outer edge | 0.320 | 5.547e-5 | 1.526e-9 | −2.874e-12 | −5.011e-16 |

The distance of each boundary, in AU:

```text
d = sqrt(L / S_eff)      with L in solar luminosities (L = 10^luminosity_log_solar)
```

Reference values for the Sun (T_eff = 5780 K, L = 1): conservative 0.95–1.68 AU, optimistic 0.75–1.77 AU. These are test cases for the implementation.

The fit is valid for **2,600 K ≤ T_eff ≤ 7,200 K**. **Exception:** stars from 2,500 K up to 2,600 K are computed by extrapolating the fit and the results are marked as estimates. Only one host is affected today, TRAPPIST-1 (2,566 K); the next coolest host is at 2,375 K. Outside the extended range (white dwarfs, pulsars, hot stars) the habitable zone is not computed, and the interface says the model does not apply to this star.

### Star output

`habitable_zone` with `conservative_inner_au`, `conservative_outer_au`, `optimistic_inner_au` and `optimistic_outer_au`, plus `is_estimate` (true when extrapolated). It is null when the temperature is outside the model range, or when the temperature or luminosity is missing.

### Planet status

The status uses the planet's insolation flux, so it does not depend on the orbit's distance or eccentricity:

| `habitable_zone_status` | Condition |
|---|---|
| `conservative` | Flux between the maximum greenhouse and runaway greenhouse limits |
| `optimistic` | Not conservative, but between the early Mars and recent Venus limits |
| `too_hot` | Flux above the recent Venus limit |
| `too_cold` | Flux below the early Mars limit |
| `null` | Missing flux or star temperature, or star outside the model range |

Rules:

1. Use `insolation_flux_earth` and the star's `effective_temperature_k` (to compute the limits).
2. **Fallback:** if the flux is missing but the semi-major axis and star luminosity are present, use `S = L / a²`. This adds no planets today, but stays valid as the data changes. The result is then marked as an estimate.
3. "In the habitable zone" describes where the planet orbits, not whether it is habitable. Gas giants can sit in the habitable zone. The interface wording must say this.

Result on the first import: conservative 189, optimistic 96, too hot 5,153, too cold 379, insufficient data or star outside the model 660. Checks against the literature: TRAPPIST-1 e, f and g are conservative and d is optimistic (b, c too hot; h too cold); Proxima Cen b, Kepler-22 b, Kepler-452 b and LHS 1140 b are conservative.

## Star Colour

The approximate colour a star would appear to the human eye, computed from its effective temperature as a black body.

### Method

1. Planck's law gives the black-body spectrum at the star's temperature, sampled from 380 to 780 nm in 5 nm steps.
2. Weight the spectrum by the **CIE 1931 2° colour matching functions**, using the analytic fit by Wyman, Sloan & Shirley (2013) so no lookup table is needed. This gives XYZ.
3. Convert XYZ to linear sRGB with the standard D65 matrix. Clip negative channels to 0.
4. Scale so the largest channel is 1. Only the hue is kept; brightness is handled by the renderer.
5. Apply the sRGB gamma and return a hex colour such as `#ffd9b0`.

Expected look: about 3,000 K orange, about 5,800 K white with a warm tint (the Sun), and above 10,000 K blue-white. Stars never look green. The method gives this naturally because a black body's colour peaks over a wide band.

### Rules

- Input: `effective_temperature_k`. If it is missing, return `null`. The interface draws a neutral grey star with an "insufficient data" badge.
- Temperatures are clamped to 1,000–40,000 K for the colour only (cooler and hotter stars look the same as the limit to the eye). The fact tables always show the real value.

Output: `colour_hex` (nullable).

### Star size

Shown relative to the Sun from `radius_solar`. If the radius is missing, the star is drawn at a neutral size with an "insufficient data" badge.

## Where the Values Live

Planet class, temperature band and habitable zone status are **stored as columns on `exoplanets`**, so the catalogue can filter and sort by them (Task 23):

| Column | Type |
|---|---|
| `planet_class` | `varchar`, nullable, indexed |
| `planet_class_basis` | `varchar`, nullable |
| `planet_class_is_estimate` | `boolean` |
| `temperature_band` | `varchar`, nullable, indexed |
| `temperature_band_is_estimate` | `boolean` |
| `habitable_zone_status` | `varchar`, nullable, indexed |
| `habitable_zone_status_is_estimate` | `boolean` |

The habitable zone limits and star colour are cheap to compute, so they are not stored. They are computed when a star or planet page is built.

- The stored columns are recomputed for all planets at the end of every import, and on demand with `php artisan exoatlas:derive`. A change to these rules therefore needs only the command, not a new import.
- The rules are implemented as PHP enums (`PlanetClass`, `TemperatureBand`, `HabitableZoneStatus`) and pure services that take values and return results. They are unit tested with the boundary values in this document, without a database.

## References

- Kopparapu, R. K. et al. (2014). *Habitable Zones around Main-sequence Stars: Dependence on Planetary Mass.* ApJL 787, L29. [doi:10.1088/2041-8205/787/2/l29](https://dx.doi.org/10.1088/2041-8205/787/2/l29)
- Kopparapu, R. K. et al. (2013). *Habitable Zones around Main-sequence Stars: New Estimates.* ApJ 765, 131. [arXiv:1301.6674](https://arxiv.org/abs/1301.6674)
- Rogers, L. A. (2015). *Most 1.6 Earth-radius Planets are Not Rocky.* ApJ 801, 41.
- Fulton, B. J. et al. (2017). *The California-Kepler Survey. III. A Gap in the Radius Distribution of Small Planets.* AJ 154, 109.
- Chen, J. & Kipping, D. (2017). *Probabilistic Forecasting of the Masses and Radii of Other Worlds.* ApJ 834, 17.
- Parmentier, V. et al. (2018). *From thermal dissociation to condensation in the atmospheres of ultra hot Jupiters.* A&A 617, A110.
- Wyman, C., Sloan, P.-P. & Shirley, P. (2013). *Simple Analytic Approximations to the CIE XYZ Color Matching Functions.* JCGT 2(2).
