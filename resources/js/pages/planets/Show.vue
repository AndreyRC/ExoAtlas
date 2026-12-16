<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import DerivedValue from '@/components/DerivedValue.vue';
import FactList from '@/components/FactList.vue';
import MeasurementValue from '@/components/MeasurementValue.vue';
import ValueBadge from '@/components/ValueBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import OrbitDiagram from '@/visuals/OrbitDiagram.vue';
import SizeComparison from '@/visuals/SizeComparison.vue';
import { formatInteger, formatNumber, MISSING, parsecsToLightYears } from '@/lib/format';
import type { Derived, HabitableZoneLimits, Measurement, OrbitingPlanet, StarFacts } from '@/types/catalog';

interface PlanetDetails {
    name: string;
    letter: string | null;
    planet_class: Derived | null;
    temperature_band: Derived | null;
    habitable_zone: Derived | null;
    radius: Measurement;
    mass: Measurement;
    density: Measurement;
    temperature: Measurement;
    insolation: Measurement;
    orbital_period: Measurement;
    semi_major_axis: Measurement;
    eccentricity: Measurement;
    inclination: Measurement;
    distance: Measurement;
    discovery: {
        year: number | null;
        method: string | null;
        facility: string | null;
        publication_month: string | null;
        detections: string[];
    };
    is_controversial: boolean;
    star: StarFacts | null;
    system: {
        name: string;
        star_count: number | null;
        planet_count: number | null;
    } | null;
    habitable_zone_limits: HabitableZoneLimits | null;
    siblings: (OrbitingPlanet & { temperature_band: Derived | null })[];
    source_url: string;
    last_synced_at: string | null;
}

const props = defineProps<{ planet: PlanetDetails }>();

const lightYears = computed(() =>
    props.planet.distance.value === null ? null : parsecsToLightYears(props.planet.distance.value),
);

const syncedOn = computed(() =>
    props.planet.last_synced_at
        ? new Date(props.planet.last_synced_at).toLocaleDateString('en', { dateStyle: 'medium' })
        : MISSING,
);

const publication = computed(() => {
    const month = props.planet.discovery.publication_month;

    if (!month) {
        return MISSING;
    }

    const [year, monthNumber] = month.split('-').map(Number);

    return new Date(Date.UTC(year, monthNumber - 1, 1)).toLocaleDateString('en', {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    });
});

const planetFacts = [
    { key: 'class', label: 'Planet type', hint: 'From the radius, or the mass when the radius is unknown' },
    { key: 'radius', label: 'Radius', hint: 'Earth = 1' },
    { key: 'mass', label: 'Mass', hint: 'Earth = 1' },
    { key: 'density', label: 'Density', hint: 'Earth ≈ 5.5 g/cm³' },
    { key: 'temperature', label: 'Equilibrium temperature', hint: 'Without an atmosphere; Earth ≈ 255 K' },
    { key: 'band', label: 'Temperature band' },
    { key: 'insolation', label: 'Starlight received', hint: 'Relative to Earth' },
];

const orbitFacts = [
    { key: 'period', label: 'Orbital period' },
    { key: 'axis', label: 'Distance from its star', hint: 'Semi-major axis; Earth = 1 AU' },
    { key: 'eccentricity', label: 'Eccentricity', hint: '0 is a circle' },
    { key: 'inclination', label: 'Inclination', hint: '90° is seen edge-on' },
    { key: 'hz', label: 'Habitable zone', hint: 'Where the planet orbits, not whether it is habitable' },
];

const discoveryFacts = [
    { key: 'year', label: 'Year' },
    { key: 'method', label: 'Method' },
    { key: 'facility', label: 'Facility' },
    { key: 'publication', label: 'Published' },
    { key: 'detections', label: 'Also detected by' },
];

const starFacts = [
    { key: 'name', label: 'Name' },
    { key: 'spectral', label: 'Spectral type' },
    { key: 'temperature', label: 'Temperature', hint: 'Sun ≈ 5,772 K' },
    { key: 'radius', label: 'Radius', hint: 'Sun = 1' },
    { key: 'mass', label: 'Mass', hint: 'Sun = 1' },
    { key: 'luminosity', label: 'Luminosity', hint: 'Sun = 1' },
    { key: 'distance', label: 'Distance from Earth' },
];
</script>

<template>
    <Head :title="planet.name" />

    <AppLayout>
        <div class="mx-auto max-w-6xl px-6 py-10">
            <nav aria-label="Breadcrumb" class="text-sm text-ink-faint">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><Link href="/planets" class="hover:text-ink">Planets</Link></li>
                    <li aria-hidden="true">/</li>
                    <li v-if="planet.star">
                        <Link :href="planet.star.url" class="hover:text-ink">{{ planet.star.name }}</Link>
                    </li>
                    <li v-if="planet.star" aria-hidden="true">/</li>
                    <li aria-current="page" class="text-ink-muted">{{ planet.name }}</li>
                </ol>
            </nav>

            <header class="mt-6 flex flex-col gap-4">
                <h1 class="text-4xl font-semibold tracking-tight text-ink sm:text-5xl">{{ planet.name }}</h1>
                <p class="flex flex-wrap items-center gap-x-3 gap-y-2 text-ink-muted">
                    <span>
                        <DerivedValue :derived="planet.planet_class" />
                    </span>
                    <span v-if="planet.star" class="flex items-center gap-2">
                        orbiting
                        <span
                            aria-hidden="true"
                            class="size-2.5 rounded-full"
                            :style="{
                                backgroundColor: planet.star.colour ?? 'var(--color-ink-faint)',
                                boxShadow: planet.star.colour ? `0 0 10px ${planet.star.colour}` : undefined,
                            }"
                        />
                        <Link :href="planet.star.url" class="text-ink hover:text-starlight">{{
                            planet.star.name
                        }}</Link>
                    </span>
                    <span v-if="lightYears !== null"> · {{ formatNumber(lightYears) }} light years away </span>
                </p>
                <div class="flex flex-wrap gap-2">
                    <ValueBadge
                        v-if="
                            planet.habitable_zone &&
                            ['conservative', 'optimistic'].includes(planet.habitable_zone.value)
                        "
                        tone="bound"
                    >
                        {{ planet.habitable_zone.label }}
                    </ValueBadge>
                    <ValueBadge v-if="planet.is_controversial" tone="estimate">
                        Disputed: the planet's existence is questioned
                    </ValueBadge>
                </div>
            </header>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <SizeComparison
                    :name="planet.name"
                    :radius="planet.radius"
                    :temperature-band="planet.temperature_band?.value"
                />
                <OrbitDiagram
                    v-if="planet.star"
                    :planets="planet.siblings"
                    :star-name="planet.star.name"
                    :star-colour="planet.star.colour"
                    :habitable-zone="planet.habitable_zone_limits"
                />
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <FactList title="Planet" :facts="planetFacts">
                    <template #class><DerivedValue :derived="planet.planet_class" /></template>
                    <template #radius><MeasurementValue :measurement="planet.radius" /></template>
                    <template #mass><MeasurementValue :measurement="planet.mass" /></template>
                    <template #density><MeasurementValue :measurement="planet.density" /></template>
                    <template #temperature><MeasurementValue :measurement="planet.temperature" /></template>
                    <template #band><DerivedValue :derived="planet.temperature_band" /></template>
                    <template #insolation><MeasurementValue :measurement="planet.insolation" /></template>
                </FactList>

                <FactList title="Orbit" :facts="orbitFacts">
                    <template #period><MeasurementValue :measurement="planet.orbital_period" /></template>
                    <template #axis><MeasurementValue :measurement="planet.semi_major_axis" /></template>
                    <template #eccentricity><MeasurementValue :measurement="planet.eccentricity" /></template>
                    <template #inclination><MeasurementValue :measurement="planet.inclination" /></template>
                    <template #hz><DerivedValue :derived="planet.habitable_zone" /></template>
                </FactList>

                <FactList title="Discovery" :facts="discoveryFacts">
                    <template #year>
                        <span class="text-ink tabular-nums">{{ formatInteger(planet.discovery.year, false) }}</span>
                    </template>
                    <template #method>
                        <span :class="planet.discovery.method ? 'text-ink' : 'text-ink-faint'">{{
                            planet.discovery.method ?? MISSING
                        }}</span>
                    </template>
                    <template #facility>
                        <span :class="planet.discovery.facility ? 'text-ink' : 'text-ink-faint'">{{
                            planet.discovery.facility ?? MISSING
                        }}</span>
                    </template>
                    <template #publication>
                        <span class="text-ink">{{ publication }}</span>
                    </template>
                    <template #detections>
                        <span v-if="planet.discovery.detections.length" class="text-ink">{{
                            planet.discovery.detections.join(', ')
                        }}</span>
                        <span v-else class="text-ink-faint">{{ MISSING }}</span>
                    </template>
                </FactList>

                <FactList v-if="planet.star" title="Host star" :facts="starFacts">
                    <template #name>
                        <Link :href="planet.star.url" class="text-ink hover:text-starlight">{{
                            planet.star.name
                        }}</Link>
                    </template>
                    <template #spectral>
                        <span :class="planet.star.spectral_type ? 'text-ink' : 'text-ink-faint'">{{
                            planet.star.spectral_type ?? MISSING
                        }}</span>
                    </template>
                    <template #temperature><MeasurementValue :measurement="planet.star.temperature" /></template>
                    <template #radius><MeasurementValue :measurement="planet.star.radius" /></template>
                    <template #mass><MeasurementValue :measurement="planet.star.mass" /></template>
                    <template #luminosity><MeasurementValue :measurement="planet.star.luminosity" /></template>
                    <template #distance>
                        <MeasurementValue :measurement="planet.distance" />
                        <span v-if="lightYears !== null" class="ml-2 text-ink-faint"
                            >({{ formatNumber(lightYears) }} ly)</span
                        >
                    </template>
                </FactList>
            </div>

            <section
                v-if="planet.siblings.length > 1"
                class="mt-6 rounded-2xl border border-space-800 bg-space-900/60 p-6"
            >
                <h2 class="mb-4 text-sm font-semibold tracking-wide text-ink-muted uppercase">
                    Planets in this system
                    <span class="font-normal normal-case">(innermost first)</span>
                </h2>
                <ul class="flex flex-wrap gap-2">
                    <li v-for="sibling in planet.siblings" :key="sibling.name">
                        <Link
                            :href="sibling.url"
                            class="flex items-center gap-2 rounded-full border px-3 py-1 text-sm"
                            :class="
                                sibling.current
                                    ? 'border-starlight/60 text-ink'
                                    : 'border-space-700 text-ink-muted hover:border-ink-faint hover:text-ink'
                            "
                            :aria-current="sibling.current ? 'page' : undefined"
                        >
                            {{ sibling.name }}
                            <span v-if="sibling.planet_class" class="text-xs text-ink-faint">{{
                                sibling.planet_class.label
                            }}</span>
                        </Link>
                    </li>
                </ul>
            </section>

            <footer class="mt-6 text-sm text-ink-faint">
                Source:
                <a
                    :href="planet.source_url"
                    class="underline underline-offset-4 hover:text-ink"
                    rel="noopener"
                    target="_blank"
                    >NASA Exoplanet Archive overview</a
                >
                (composite parameters, <code>pscomppars</code>). Last synchronized {{ syncedOn }}.
            </footer>
        </div>
    </AppLayout>
</template>
