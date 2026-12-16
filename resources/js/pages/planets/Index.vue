<script setup lang="ts">
import type { FormDataConvertible } from '@inertiajs/core';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, watch } from 'vue';
import DerivedValue from '@/components/DerivedValue.vue';
import MeasurementValue from '@/components/MeasurementValue.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatInteger, MISSING } from '@/lib/format';
import type { Derived, Labelled, Measurement, Paginated } from '@/types/catalog';

interface PlanetRow {
    name: string;
    url: string;
    host: { name: string; colour: string | null } | null;
    planet_class: Derived | null;
    temperature_band: Derived | null;
    habitable_zone: Derived | null;
    radius: Measurement;
    mass: Measurement;
    temperature: Measurement;
    orbital_period: Measurement;
    distance: Measurement;
    discovery_year: number | null;
    discovery_method: string | null;
}

interface Filters {
    q: string;
    class: string[];
    band: string[];
    hz: string[];
    method: string[];
    year_min: number | null;
    year_max: number | null;
    radius_min: number | null;
    radius_max: number | null;
    mass_min: number | null;
    mass_max: number | null;
    distance_max: number | null;
    sort: string;
    dir: 'asc' | 'desc';
}

const props = defineProps<{
    planets: Paginated<PlanetRow>;
    filters: Filters;
    options: {
        classes: Labelled[];
        bands: Labelled[];
        habitableZone: Labelled[];
        sorts: Labelled[];
        methods: string[];
        years: { min: number | null; max: number | null };
    };
}>();

const form = reactive<Filters>({ ...props.filters });

type ListKey = 'class' | 'band' | 'hz' | 'method';

const chipGroups = computed<{ key: ListKey; label: string; options: Labelled[] }[]>(() => [
    { key: 'class', label: 'Planet type', options: props.options.classes },
    { key: 'band', label: 'Temperature', options: props.options.bands },
    { key: 'hz', label: 'Habitable zone', options: props.options.habitableZone },
    {
        key: 'method',
        label: 'Discovery method',
        options: props.options.methods.map((method) => ({ value: method, label: method })),
    },
]);

const ranges: { label: string; unit: string; min?: keyof Filters; max: keyof Filters; step: string }[] = [
    { label: 'Radius', unit: 'R⊕', min: 'radius_min', max: 'radius_max', step: '0.1' },
    { label: 'Mass', unit: 'M⊕', min: 'mass_min', max: 'mass_max', step: '0.1' },
    { label: 'Discovery year', unit: '', min: 'year_min', max: 'year_max', step: '1' },
    { label: 'Distance up to', unit: 'pc', max: 'distance_max', step: '1' },
];

const activeFilterCount = computed(
    () =>
        form.class.length +
        form.band.length +
        form.hz.length +
        form.method.length +
        (['year_min', 'year_max', 'radius_min', 'radius_max', 'mass_min', 'mass_max', 'distance_max'] as const).filter(
            (key) => form[key] !== null && (form[key] as unknown) !== '',
        ).length,
);

function toggle(key: ListKey, value: string): void {
    const list = form[key];
    const index = list.indexOf(value);

    if (index === -1) {
        list.push(value);
    } else {
        list.splice(index, 1);
    }
}

function sortBy(sort: string): void {
    if (form.sort === sort) {
        form.dir = form.dir === 'asc' ? 'desc' : 'asc';
    } else {
        form.sort = sort;
        form.dir = sort === 'discovery_year' ? 'desc' : 'asc';
    }
}

function clearFilters(): void {
    Object.assign(form, {
        q: '',
        class: [],
        band: [],
        hz: [],
        method: [],
        year_min: null,
        year_max: null,
        radius_min: null,
        radius_max: null,
        mass_min: null,
        mass_max: null,
        distance_max: null,
    });
}

/** Only non-empty parameters go into the URL, so links stay short. */
function queryParameters(): Record<string, FormDataConvertible> {
    const query: Record<string, FormDataConvertible> = {};

    for (const [key, value] of Object.entries(form)) {
        const empty = value === null || value === '' || (Array.isArray(value) && value.length === 0);
        const isDefault = (key === 'sort' && value === 'name') || (key === 'dir' && value === 'asc');

        if (!empty && !isDefault) {
            query[key] = value;
        }
    }

    return query;
}

let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    form,
    () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            router.get('/planets', queryParameters(), {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['planets', 'filters'],
            });
        }, 350);
    },
    { deep: true },
);

onBeforeUnmount(() => clearTimeout(timer));

const columns: { key: string; label: string; sort?: string; align?: 'right' }[] = [
    { key: 'name', label: 'Planet', sort: 'name' },
    { key: 'class', label: 'Type' },
    { key: 'radius', label: 'Radius', sort: 'radius', align: 'right' },
    { key: 'mass', label: 'Mass', sort: 'mass', align: 'right' },
    { key: 'temperature', label: 'Eq. temp.', sort: 'temperature', align: 'right' },
    { key: 'hz', label: 'Habitable zone' },
    { key: 'year', label: 'Discovered', sort: 'discovery_year', align: 'right' },
    { key: 'distance', label: 'Distance', sort: 'distance', align: 'right' },
];

function ariaSort(sort?: string): 'ascending' | 'descending' | undefined {
    if (!sort || form.sort !== sort) {
        return undefined;
    }

    return form.dir === 'asc' ? 'ascending' : 'descending';
}
</script>

<template>
    <Head title="Planets" />

    <AppLayout>
        <div class="mx-auto max-w-6xl px-6 py-10">
            <header class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-3xl font-semibold tracking-tight text-ink">Confirmed exoplanets</h1>
                    <p class="mt-2 text-ink-muted" aria-live="polite">
                        <span class="text-ink tabular-nums">{{ formatInteger(planets.total) }}</span>
                        {{ planets.total === 1 ? 'planet matches' : 'planets match' }}
                    </p>
                </div>
            </header>

            <form class="mt-8 space-y-4" role="search" @submit.prevent>
                <label class="block">
                    <span class="sr-only">Search planets by name</span>
                    <input
                        v-model="form.q"
                        type="search"
                        placeholder="Search by name, for example TRAPPIST-1 or Kepler-22"
                        class="w-full rounded-xl border border-space-700 bg-space-900 px-4 py-3 text-ink placeholder:text-ink-faint focus:border-nebula focus:outline-none"
                        autocomplete="off"
                    />
                </label>

                <details class="group rounded-xl border border-space-800 bg-space-900/50" open>
                    <summary
                        class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm text-ink-muted select-none"
                    >
                        <span>
                            Filters
                            <span v-if="activeFilterCount" class="ml-1 text-nebula"
                                >({{ activeFilterCount }} active)</span
                            >
                        </span>
                        <span class="text-ink-faint transition-transform group-open:rotate-180" aria-hidden="true"
                            >▾</span
                        >
                    </summary>

                    <div class="space-y-5 border-t border-space-800 px-4 py-5">
                        <fieldset v-for="group in chipGroups" :key="group.key">
                            <legend class="mb-2 text-xs font-semibold tracking-wide text-ink-faint uppercase">
                                {{ group.label }}
                            </legend>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="option in group.options"
                                    :key="option.value"
                                    type="button"
                                    class="rounded-full border px-3 py-1 text-sm transition-colors"
                                    :class="
                                        form[group.key].includes(option.value)
                                            ? 'border-nebula bg-nebula/15 text-ink'
                                            : 'border-space-700 text-ink-muted hover:border-ink-faint hover:text-ink'
                                    "
                                    :aria-pressed="form[group.key].includes(option.value)"
                                    @click="toggle(group.key, option.value)"
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                        </fieldset>

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <fieldset v-for="range in ranges" :key="range.label">
                                <legend class="mb-2 text-xs font-semibold tracking-wide text-ink-faint uppercase">
                                    {{ range.label }}
                                    <span v-if="range.unit" class="normal-case">({{ range.unit }})</span>
                                </legend>
                                <div class="flex items-center gap-2">
                                    <template v-if="range.min">
                                        <input
                                            v-model.number="form[range.min]"
                                            type="number"
                                            min="0"
                                            :step="range.step"
                                            placeholder="min"
                                            :aria-label="`${range.label} minimum`"
                                            class="w-full rounded-lg border border-space-700 bg-space-900 px-3 py-1.5 text-sm text-ink tabular-nums placeholder:text-ink-faint focus:border-nebula focus:outline-none"
                                        />
                                        <span class="text-ink-faint" aria-hidden="true">–</span>
                                    </template>
                                    <input
                                        v-model.number="form[range.max]"
                                        type="number"
                                        min="0"
                                        :step="range.step"
                                        placeholder="max"
                                        :aria-label="`${range.label} maximum`"
                                        class="w-full rounded-lg border border-space-700 bg-space-900 px-3 py-1.5 text-sm text-ink tabular-nums placeholder:text-ink-faint focus:border-nebula focus:outline-none"
                                    />
                                </div>
                            </fieldset>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <label class="flex items-center gap-2 text-sm text-ink-muted">
                                Sort by
                                <select
                                    v-model="form.sort"
                                    class="rounded-lg border border-space-700 bg-space-900 px-3 py-1.5 text-ink focus:border-nebula focus:outline-none"
                                >
                                    <option v-for="sort in options.sorts" :key="sort.value" :value="sort.value">
                                        {{ sort.label }}
                                    </option>
                                </select>
                                <button
                                    type="button"
                                    class="rounded-lg border border-space-700 px-3 py-1.5 text-ink hover:border-ink-faint"
                                    :aria-label="
                                        form.dir === 'asc'
                                            ? 'Ascending, switch to descending'
                                            : 'Descending, switch to ascending'
                                    "
                                    @click="form.dir = form.dir === 'asc' ? 'desc' : 'asc'"
                                >
                                    {{ form.dir === 'asc' ? '↑' : '↓' }}
                                </button>
                            </label>
                            <button
                                type="button"
                                class="text-sm text-ink-muted underline decoration-ink-faint underline-offset-4 hover:text-ink disabled:opacity-40"
                                :disabled="activeFilterCount === 0 && form.q === ''"
                                @click="clearFilters"
                            >
                                Clear filters
                            </button>
                        </div>
                    </div>
                </details>
            </form>

            <div class="mt-8 overflow-x-auto rounded-xl border border-space-800">
                <table class="w-full min-w-[56rem] text-sm">
                    <caption class="sr-only">
                        Exoplanets, page
                        {{
                            planets.current_page
                        }}
                        of
                        {{
                            planets.last_page
                        }}
                    </caption>
                    <thead class="bg-space-900 text-left text-xs tracking-wide text-ink-faint uppercase">
                        <tr>
                            <th
                                v-for="column in columns"
                                :key="column.key"
                                scope="col"
                                class="px-4 py-3 font-semibold"
                                :class="column.align === 'right' ? 'text-right' : ''"
                                :aria-sort="ariaSort(column.sort)"
                            >
                                <button
                                    v-if="column.sort"
                                    type="button"
                                    class="inline-flex items-center gap-1 uppercase hover:text-ink"
                                    :class="form.sort === column.sort ? 'text-ink' : ''"
                                    @click="sortBy(column.sort)"
                                >
                                    {{ column.label }}
                                    <span v-if="form.sort === column.sort" aria-hidden="true">{{
                                        form.dir === 'asc' ? '↑' : '↓'
                                    }}</span>
                                </button>
                                <template v-else>{{ column.label }}</template>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-space-800">
                        <tr v-for="planet in planets.data" :key="planet.name" class="hover:bg-space-900/60">
                            <td class="px-4 py-3">
                                <Link :href="planet.url" class="font-medium text-ink hover:text-starlight">
                                    {{ planet.name }}
                                </Link>
                                <span
                                    v-if="planet.host"
                                    class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-faint"
                                >
                                    <span
                                        aria-hidden="true"
                                        class="size-2 rounded-full"
                                        :style="{ backgroundColor: planet.host.colour ?? 'var(--color-ink-faint)' }"
                                    />
                                    {{ planet.host.name }}
                                </span>
                            </td>
                            <td class="px-4 py-3"><DerivedValue :derived="planet.planet_class" compact /></td>
                            <td class="px-4 py-3 text-right">
                                <MeasurementValue :measurement="planet.radius" compact />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <MeasurementValue :measurement="planet.mass" compact />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <MeasurementValue :measurement="planet.temperature" compact />
                            </td>
                            <td class="px-4 py-3">
                                <span v-if="planet.habitable_zone" class="text-ink-muted">
                                    <span
                                        v-if="
                                            planet.habitable_zone.value === 'conservative' ||
                                            planet.habitable_zone.value === 'optimistic'
                                        "
                                        class="text-emerald-300"
                                        >{{
                                            planet.habitable_zone.value === 'conservative' ? 'Inside' : 'Optimistic'
                                        }}</span
                                    >
                                    <template v-else>{{
                                        planet.habitable_zone.value === 'too_hot' ? 'Too hot' : 'Too cold'
                                    }}</template>
                                    <span v-if="planet.habitable_zone.estimate" class="text-starlight">*</span>
                                </span>
                                <span v-else class="text-ink-faint">{{ MISSING }}</span>
                            </td>
                            <td class="px-4 py-3 text-right text-ink tabular-nums">
                                {{ formatInteger(planet.discovery_year, false) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <MeasurementValue :measurement="planet.distance" compact />
                            </td>
                        </tr>
                        <tr v-if="planets.data.length === 0">
                            <td :colspan="columns.length" class="px-4 py-16 text-center text-ink-muted">
                                No planets match these filters.
                                <button
                                    type="button"
                                    class="ml-1 underline decoration-ink-faint underline-offset-4 hover:text-ink"
                                    @click="clearFilters"
                                >
                                    Clear filters
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="mt-4 text-xs text-ink-faint">
                <span class="text-starlight">*</span> estimate calculated by NASA, not measured. ≥ minimum mass or lower
                limit; ≤ upper limit. Planet type and habitable zone are derived by ExoAtlas (<Link
                    href="/about"
                    class="underline underline-offset-4 hover:text-ink"
                    >how</Link
                >). Equilibrium temperature assumes no atmosphere.
            </p>

            <div class="mt-8">
                <PaginationLinks :links="planets.links" />
            </div>
        </div>
    </AppLayout>
</template>
