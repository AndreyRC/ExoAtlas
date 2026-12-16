<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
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

            <div class="mx-auto flex max-w-3xl flex-col items-center px-6 py-32 text-center">
                <p class="text-sm font-medium tracking-[0.2em] text-starlight uppercase">ExoAtlas</p>

                <h1 class="mt-6 text-4xl font-semibold tracking-tight text-balance text-ink sm:text-6xl">
                    Explore the worlds beyond our Solar System
                </h1>

                <p class="mt-6 max-w-xl text-lg text-pretty text-ink-muted">
                    Search, compare and visualize confirmed exoplanets using public data from the NASA Exoplanet
                    Archive.
                </p>

                <p class="mt-10 rounded-full border border-space-700 px-4 py-1.5 text-sm text-ink-muted">
                    The planet catalog is under construction.
                </p>
            </div>
        </section>
    </AppLayout>
</template>
