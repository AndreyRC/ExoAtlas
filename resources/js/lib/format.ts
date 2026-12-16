// Number formatting for scientific values. Missing values are shown as an
// em dash, never as zero (see docs/frontend.md, "Missing data").

export const MISSING = '—';

const formatters = new Map<string, Intl.NumberFormat>();

function formatter(options: Intl.NumberFormatOptions): Intl.NumberFormat {
    const key = JSON.stringify(options);
    let cached = formatters.get(key);

    if (!cached) {
        cached = new Intl.NumberFormat('en', options);
        formatters.set(key, cached);
    }

    return cached;
}

/**
 * Format a value with sensible precision: up to 3 significant digits for
 * small numbers, grouped integers for large ones, scientific notation for
 * very small or very large values.
 */
export function formatNumber(value: number | null | undefined, maximumSignificantDigits = 3): string {
    if (value === null || value === undefined || !Number.isFinite(value)) {
        return MISSING;
    }

    const magnitude = Math.abs(value);

    if (magnitude !== 0 && (magnitude < 0.001 || magnitude >= 1e7)) {
        return formatter({ notation: 'scientific', maximumSignificantDigits }).format(value).replace('E', '×10^');
    }

    if (magnitude >= 1000) {
        return formatter({ maximumFractionDigits: 0 }).format(value);
    }

    return formatter({ maximumSignificantDigits }).format(value);
}

/** Format an integer such as a count or a year. */
export function formatInteger(value: number | null | undefined, grouping = true): string {
    if (value === null || value === undefined || !Number.isFinite(value)) {
        return MISSING;
    }

    return formatter({ maximumFractionDigits: 0, useGrouping: grouping }).format(value);
}

/** Format a value with its unit, for example "1.07 R⊕" or "249.7 K". */
export function formatQuantity(value: number | null | undefined, unit: string, maximumSignificantDigits = 3): string {
    const number = formatNumber(value, maximumSignificantDigits);

    if (number === MISSING || unit === '') {
        return number;
    }

    return `${number} ${unit}`;
}

/** Light years from parsecs, for readers who think in light years. */
export function parsecsToLightYears(parsecs: number): number {
    return parsecs * 3.26156;
}
