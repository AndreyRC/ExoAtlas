<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import DerivedValue from '@/components/DerivedValue.vue';
import FactList from '@/components/FactList.vue';
import MeasurementValue from '@/components/MeasurementValue.vue';
import ValueBadge from '@/components/ValueBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import OrbitDiagram from '@/visuals/OrbitDiagram.vue';
import {
    formatDeclination,
    formatInteger,
    formatNumber,
    formatRightAscension,
    MISSING,
    parsecsToLightYears,
} from '@/lib/format';
import type { Derived, HabitableZoneLimits, Measurement, StarFacts } from '@/types/catalog';

interface StarPlanet {
    name: string;
    url: string;
    planet_class: Derived | null;
    temperature_band: Derived | null;
    habitable_zone: Derived | null;
    radius: Measurement;
    mass: Measurement;
    temperature: Measurement;
    orbital_period: Measurement;
    semi_major_axis: Measurement;
    eccentricity: number | null;
    orbital_period_days: number | null;
    discovery_year: number | null;
    discovery_method: string | null;
}

const props = defineProps<{
    star: StarFacts & { last_synced_at: string | null; source_url: string };
    system: {
        name: string;
        distance: Measurement;
        right_ascension_deg: number | null;
        declination_deg: number | null;
        star_count: number | null;
        planet_count: number | null;
    };
    habitableZone: HabitableZoneLimits | null;
    habitableZoneApplies: boolean;
    planets: StarPlanet[];
}>();

const lightYears = computed(() =>
    props.system.distance.value === null ? null : parsecsToLightYears(props.system.distance.value),
);

/** The swatch is drawn larger for bigger stars, within limits. */
const swatchSize = computed(() => {
    const radius = props.star.radius.value;

    if (radius === null) {
        return 6;
    }

    return Math.min(10, Math.max(3.5, 6 + Math.log10(radius) * 2.5));
});

const starFacts = [
    { key: 'spectral', label: 'Spectral type' },
    { key: 'temperature', label: 'Surface temperature', hint: 'Effective temperature; Sun ≈ 5,772 K' },
    { key: 'radius', label: 'Radius', hint: 'Sun = 1' },
    { key: 'mass', label: 'Mass', hint: 'Sun = 1' },
    { key: 'luminosity', label: 'Luminosity', hint: 'Sun = 1' },
    { key: 'metallicity', label: 'Metallicity', hint: 'Heavy elements relative to the Sun; 0 = solar' },
    { key: 'gravity', label: 'Surface gravity', hint: 'log₁₀ of cm/s²; Sun ≈ 4.44' },
    { key: 'age', label: 'Age', hint: 'Sun ≈ 4.6 Gyr' },
];

const systemFacts = [
    { key: 'distance', label: 'Distance from Earth' },
    { key: 'ra', label: 'Right ascension' },
    { key: 'dec', label: 'Declination' },
    { key: 'counts', label: 'Stars and planets', hint: 'As reported by NASA for the whole system' },
    { key: 'identifiers', label: 'Catalogue identifiers' },
];
</script>

<template>
    <Head :title="star.name" />

    <AppLayout>
        <div class="mx-auto max-w-6xl px-6 py-10">
            <nav aria-label="Breadcrumb" class="text-sm text-ink-faint">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><Link href="/planets" class="hover:text-ink">Planets</Link></li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="text-ink-muted">{{ star.name }}</li>
                </ol>
            </nav>

            <header class="mt-6 flex flex-col items-start gap-8 sm:flex-row sm:items-center">
                <figure class="flex shrink-0 flex-col items-center gap-2">
                    <div
                        class="rounded-full"
                        role="img"
                        :aria-label="
                            star.colour
                                ? `Illustration of ${star.name} in its approximate colour`
                                : `${star.name}: colour unknown`
                        "
                        :style="{
                            width: `${swatchSize}rem`,
                            height: `${swatchSize}rem`,
                            background: star.colour
                                ? `radial-gradient(circle at 40% 40%, #fff 0%, ${star.colour} 45%, ${star.colour}00 72%)`
                                : 'radial-gradient(circle, var(--color-space-700) 0%, transparent 70%)',
                            boxShadow: star.colour ? `0 0 60px 10px ${star.colour}55` : undefined,
                        }"
                    />
                    <figcaption class="text-xs text-ink-faint">
                        <template v-if="star.colour">Illustration · approximate colour</template>
                        <ValueBadge v-else tone="missing">insufficient data</ValueBadge>
                    </figcaption>
                </figure>

                <div>
                    <p class="text-sm font-medium tracking-[0.2em] text-starlight uppercase">Host star</p>
                    <h1 class="mt-2 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">{{ star.name }}</h1>
                    <p class="mt-3 text-ink-muted">
                        <template v-if="star.spectral_type">{{ star.spectral_type }} star · </template>
                        {{ planets.length }} known {{ planets.length === 1 ? 'planet' : 'planets' }} in ExoAtlas
                        <template v-if="lightYears !== null">
                            · {{ formatNumber(lightYears) }} light years away</template
                        >
                    </p>
                </div>
            </header>

            <OrbitDiagram
                class="mt-10"
                :planets="planets"
                :star-name="star.name"
                :star-colour="star.colour"
                :habitable-zone="habitableZone"
            />

            <section class="mt-6 rounded-2xl border border-space-800 bg-space-900/60 p-6">
                <h2 class="mb-4 text-sm font-semibold tracking-wide text-ink-muted uppercase">Planets</h2>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[44rem] text-sm">
                        <thead class="text-left text-xs tracking-wide text-ink-faint uppercase">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-semibold">Planet</th>
                                <th scope="col" class="py-2 pr-4 font-semibold">Type</th>
                                <th scope="col" class="py-2 pr-4 text-right font-semibold">Distance from star</th>
                                <th scope="col" class="py-2 pr-4 text-right font-semibold">Period</th>
                                <th scope="col" class="py-2 pr-4 text-right font-semibold">Radius</th>
                                <th scope="col" class="py-2 pr-4 text-right font-semibold">Eq. temp.</th>
                                <th scope="col" class="py-2 font-semibold">Habitable zone</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-space-800">
                            <tr v-for="planet in planets" :key="planet.name">
                                <td class="py-3 pr-4">
                                    <Link :href="planet.url" class="font-medium text-ink hover:text-starlight">{{
                                        planet.name
                                    }}</Link>
                                </td>
                                <td class="py-3 pr-4"><DerivedValue :derived="planet.planet_class" compact /></td>
                                <td class="py-3 pr-4 text-right">
                                    <MeasurementValue :measurement="planet.semi_major_axis" compact />
                                </td>
                                <td class="py-3 pr-4 text-right">
                                    <MeasurementValue :measurement="planet.orbital_period" compact />
                                </td>
                                <td class="py-3 pr-4 text-right">
                                    <MeasurementValue :measurement="planet.radius" compact />
                                </td>
                                <td class="py-3 pr-4 text-right">
                                    <MeasurementValue :measurement="planet.temperature" compact />
                                </td>
                                <td class="py-3"><DerivedValue :derived="planet.habitable_zone" compact /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-ink-faint">
                    Innermost first. <span class="text-starlight">*</span> estimate calculated by NASA, not measured.
                </p>
            </section>

            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <FactList title="Star" :facts="starFacts">
                    <template #spectral>
                        <span :class="star.spectral_type ? 'text-ink' : 'text-ink-faint'">{{
                            star.spectral_type ?? MISSING
                        }}</span>
                    </template>
                    <template #temperature><MeasurementValue :measurement="star.temperature" /></template>
                    <template #radius><MeasurementValue :measurement="star.radius" /></template>
                    <template #mass><MeasurementValue :measurement="star.mass" /></template>
                    <template #luminosity><MeasurementValue :measurement="star.luminosity" /></template>
                    <template #metallicity><MeasurementValue :measurement="star.metallicity" /></template>
                    <template #gravity><MeasurementValue :measurement="star.surface_gravity_log" /></template>
                    <template #age><MeasurementValue :measurement="star.age" /></template>
                </FactList>

                <div class="flex flex-col gap-6">
                    <FactList title="System" :facts="systemFacts">
                        <template #distance>
                            <MeasurementValue :measurement="system.distance" />
                            <span v-if="lightYears !== null" class="ml-2 text-ink-faint"
                                >({{ formatNumber(lightYears) }} ly)</span
                            >
                        </template>
                        <template #ra>
                            <span class="text-ink tabular-nums">{{
                                formatRightAscension(system.right_ascension_deg)
                            }}</span>
                        </template>
                        <template #dec>
                            <span class="text-ink tabular-nums">{{ formatDeclination(system.declination_deg) }}</span>
                        </template>
                        <template #counts>
                            <span class="text-ink tabular-nums"
                                >{{ formatInteger(system.star_count) }}
                                {{ system.star_count === 1 ? 'star' : 'stars' }},
                                {{ formatInteger(system.planet_count) }}
                                {{ system.planet_count === 1 ? 'planet' : 'planets' }}</span
                            >
                        </template>
                        <template #identifiers>
                            <span v-if="star.identifiers.length" class="text-ink">{{
                                star.identifiers.join(' · ')
                            }}</span>
                            <span v-else class="text-ink-faint">{{ MISSING }}</span>
                        </template>
                    </FactList>

                    <section class="rounded-2xl border border-space-800 bg-space-900/60 p-6">
                        <h2 class="mb-4 text-sm font-semibold tracking-wide text-ink-muted uppercase">
                            Habitable zone
                        </h2>
                        <template v-if="habitableZone">
                            <dl class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <dt class="text-ink-muted">Conservative</dt>
                                    <dd class="mt-1 text-ink tabular-nums">
                                        {{ formatNumber(habitableZone.conservative_inner_au) }} –
                                        {{ formatNumber(habitableZone.conservative_outer_au) }} AU
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-ink-muted">Optimistic</dt>
                                    <dd class="mt-1 text-ink tabular-nums">
                                        {{ formatNumber(habitableZone.optimistic_inner_au) }} –
                                        {{ formatNumber(habitableZone.optimistic_outer_au) }} AU
                                    </dd>
                                </div>
                            </dl>
                            <p class="mt-4 text-xs text-ink-faint">
                                Where liquid water could exist on a rocky planet's surface (Kopparapu et al. 2014).
                                <ValueBadge v-if="habitableZone.is_estimate" tone="estimate" class="ml-1"
                                    >extrapolated: star slightly cooler than the model's range</ValueBadge
                                >
                            </p>
                        </template>
                        <p v-else class="text-sm text-ink-muted">
                            <template v-if="!habitableZoneApplies">
                                The habitable zone model covers stars from about 2,500 to 7,200 K, which does not
                                include this star.
                            </template>
                            <template v-else>Not available: the star's luminosity is unknown.</template>
                        </p>
                    </section>
                </div>
            </div>

            <footer class="mt-6 text-sm text-ink-faint">
                Source:
                <a
                    :href="star.source_url"
                    class="underline underline-offset-4 hover:text-ink"
                    rel="noopener"
                    target="_blank"
                    >NASA Exoplanet Archive overview</a
                >. Star values are resolved from the archive's planet rows (docs: database.md).
            </footer>
        </div>
    </AppLayout>
</template>
