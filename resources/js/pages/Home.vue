<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PlanetCard from '@/components/PlanetCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatInteger } from '@/lib/format';
import type { PlanetSummary } from '@/types/catalog';

const props = defineProps<{
    stats: {
        planets: number;
        systems: number;
        rocky: number;
        habitableZone: number;
        latestYear: number | null;
        lastSync: string | null;
    };
    featured: PlanetSummary[];
    recent: PlanetSummary[];
}>();

const query = ref('');

function search(): void {
    router.get('/planets', query.value.trim() === '' ? {} : { q: query.value.trim() });
}

const shortcuts = [
    { label: 'Rocky planets in the habitable zone', href: '/planets?class[]=rocky&hz[]=conservative' },
    { label: 'Nearest planets', href: '/planets?sort=distance' },
    { label: 'Newest discoveries', href: '/planets?sort=discovery_year&dir=desc' },
    { label: 'Largest planets', href: '/planets?sort=radius&dir=desc' },
    { label: 'Found by direct imaging', href: '/planets?method[]=Imaging' },
];

const statistics = computed(() => [
    { value: props.stats.planets, label: 'confirmed planets' },
    { value: props.stats.systems, label: 'planetary systems' },
    { value: props.stats.rocky, label: 'likely rocky planets' },
    { value: props.stats.habitableZone, label: 'in a habitable zone' },
]);

const lastSync = computed(() =>
    props.stats.lastSync ? new Date(props.stats.lastSync).toLocaleDateString('en', { dateStyle: 'long' }) : null,
);
</script>

<template>
    <Head title="Explore confirmed exoplanets" />

    <AppLayout>
        <section class="relative isolate overflow-hidden">
            <!-- Decorative glow standing in for a host star. -->
            <div
                aria-hidden="true"
                class="pointer-events-none absolute top-1/2 left-1/2 -z-10 size-[42rem] -translate-1/2 rounded-full bg-[radial-gradient(circle,var(--color-starlight)_0%,transparent_60%)] opacity-15 blur-3xl"
            />

            <div class="mx-auto flex max-w-3xl flex-col items-center px-6 pt-28 pb-20 text-center">
                <p class="text-sm font-medium tracking-[0.2em] text-starlight uppercase">ExoAtlas</p>

                <h1 class="mt-6 text-4xl font-semibold tracking-tight text-balance text-ink sm:text-6xl">
                    Explore the worlds beyond our Solar System
                </h1>

                <p class="mt-6 max-w-xl text-lg text-pretty text-ink-muted">
                    Search, compare and visualize {{ formatInteger(stats.planets) }} confirmed exoplanets using public
                    data from the NASA Exoplanet Archive.
                </p>

                <form class="mt-10 flex w-full max-w-xl gap-2" role="search" @submit.prevent="search">
                    <label class="flex-1">
                        <span class="sr-only">Search planets by name</span>
                        <input
                            v-model="query"
                            type="search"
                            placeholder="Search a planet or star, for example TRAPPIST-1"
                            class="w-full rounded-xl border border-space-700 bg-space-900/80 px-4 py-3 text-ink placeholder:text-ink-faint focus:border-nebula focus:outline-none"
                        />
                    </label>
                    <button
                        type="submit"
                        class="rounded-xl bg-starlight px-5 py-3 font-medium text-space-950 hover:bg-starlight/90"
                    >
                        Search
                    </button>
                </form>

                <ul class="mt-6 flex flex-wrap justify-center gap-2">
                    <li v-for="shortcut in shortcuts" :key="shortcut.href">
                        <Link
                            :href="shortcut.href"
                            class="block rounded-full border border-space-700 px-3 py-1 text-sm text-ink-muted hover:border-ink-faint hover:text-ink"
                        >
                            {{ shortcut.label }}
                        </Link>
                    </li>
                </ul>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-6" aria-label="Catalogue statistics">
            <dl
                class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-space-800 bg-space-800 lg:grid-cols-4"
            >
                <div v-for="statistic in statistics" :key="statistic.label" class="bg-space-950 p-6">
                    <dt class="text-sm text-ink-muted">{{ statistic.label }}</dt>
                    <dd class="mt-2 text-3xl font-semibold text-ink tabular-nums">
                        {{ formatInteger(statistic.value) }}
                    </dd>
                </div>
            </dl>
            <p class="mt-3 text-xs text-ink-faint">
                Planet types and habitable zones are derived by ExoAtlas from NASA's values (<Link
                    href="/about"
                    class="underline underline-offset-4 hover:text-ink"
                    >how</Link
                >).
                <template v-if="lastSync">Data synchronized on {{ lastSync }}.</template>
            </p>
        </section>

        <section v-if="featured.length" class="mx-auto mt-20 max-w-6xl px-6">
            <h2 class="text-2xl font-semibold tracking-tight text-ink">Famous worlds</h2>
            <p class="mt-2 text-ink-muted">Planets that changed what we know about planetary systems.</p>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <PlanetCard v-for="planet in featured" :key="planet.name" :planet="planet" />
            </div>
        </section>

        <section v-if="recent.length" class="mx-auto mt-16 mb-24 max-w-6xl px-6">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight text-ink">Recently announced</h2>
                    <p class="mt-2 text-ink-muted">The latest confirmed planets, by publication date.</p>
                </div>
                <Link href="/planets?sort=discovery_year&dir=desc" class="text-sm text-nebula hover:text-ink"
                    >All new discoveries →</Link
                >
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <PlanetCard v-for="planet in recent" :key="planet.name" :planet="planet" />
            </div>
        </section>

        <section v-if="stats.planets === 0" class="mx-auto mb-24 max-w-3xl px-6 text-center text-ink-muted">
            The catalogue is empty. Import the data with <code>php artisan exoatlas:import</code>.
        </section>
    </AppLayout>
</template>
