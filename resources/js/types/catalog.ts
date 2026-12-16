// Shapes of the catalogue data the server sends to pages.
// Derived values and their labels come from the server (see docs/science.md).

/** A labelled enum value, for example { value: 'rocky', label: 'Rocky' }. */
export interface Labelled<T extends string = string> {
    value: T;
    label: string;
}

export type PlanetClass = 'rocky' | 'sub_neptune' | 'neptune_like' | 'gas_giant';
export type TemperatureBand = 'icy' | 'temperate' | 'warm' | 'hot' | 'ultra_hot';
export type HabitableZoneStatus = 'conservative' | 'optimistic' | 'too_hot' | 'too_cold';

/**
 * A measured value with its caveats, so the interface can label estimates
 * and limits instead of presenting them as measurements.
 */
export interface Measurement {
    value: number | null;
    /** Unit symbol, for example "R⊕" or "K". Empty for dimensionless values. */
    unit: string;
    /** True when NASA calculated the value instead of measuring it. */
    estimate: boolean;
    /** "min": the true value is at least this (minimum mass, lower limit). "max": an upper limit. */
    bound: 'min' | 'max' | null;
    /** Optional caveat shown next to the value, for example "minimum mass". */
    note?: string | null;
}

/** A derived category with its caveats. */
export interface Derived<T extends string = string> extends Labelled<T> {
    estimate: boolean;
    /** True when the category is a lower bound ("at least"). */
    atLeast?: boolean;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}
