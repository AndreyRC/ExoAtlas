// Pure orbital geometry for the orbit diagram (top-down view, star at a focus).

/**
 * Solve Kepler's equation M = E − e·sin(E) for the eccentric anomaly E
 * (Newton's method; converges in a few steps for e < 0.99).
 */
export function eccentricAnomaly(meanAnomaly: number, eccentricity: number): number {
    let anomaly = eccentricity < 0.8 ? meanAnomaly : Math.PI;

    for (let i = 0; i < 12; i++) {
        const delta =
            (anomaly - eccentricity * Math.sin(anomaly) - meanAnomaly) / (1 - eccentricity * Math.cos(anomaly));
        anomaly -= delta;

        if (Math.abs(delta) < 1e-9) {
            break;
        }
    }

    return anomaly;
}

/**
 * Position relative to the star (at the focus), in the orbit's units, with
 * periastron along +x. Orientation is not known from the data.
 */
export function orbitalPosition(
    semiMajorAxis: number,
    eccentricity: number,
    meanAnomaly: number,
): { x: number; y: number } {
    const anomaly = eccentricAnomaly(meanAnomaly, eccentricity);
    const semiMinorAxis = semiMajorAxis * Math.sqrt(1 - eccentricity * eccentricity);

    return {
        x: semiMajorAxis * (Math.cos(anomaly) - eccentricity),
        y: semiMinorAxis * Math.sin(anomaly),
    };
}

/** A stable pseudo-random phase in [0, 2π) from a name, so starting positions differ but never change. */
export function phaseFromName(name: string): number {
    let hash = 2166136261;

    for (let i = 0; i < name.length; i++) {
        hash ^= name.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
    }

    return ((hash >>> 0) / 4294967296) * Math.PI * 2;
}

/** A "nice" scale bar length (1, 2 or 5 × 10ⁿ) close to the target. */
export function niceLength(target: number): number {
    const exponent = Math.floor(Math.log10(target));
    const base = 10 ** exponent;
    const fraction = target / base;
    const nice = fraction < 1.5 ? 1 : fraction < 3.5 ? 2 : fraction < 7.5 ? 5 : 10;

    return nice * base;
}
