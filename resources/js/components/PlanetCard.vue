<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DerivedValue from '@/components/DerivedValue.vue';
import MeasurementValue from '@/components/MeasurementValue.vue';
import { formatInteger } from '@/lib/format';
import { planetColour } from '@/lib/planetColours';
import type { PlanetSummary } from '@/types/catalog';

defineProps<{ planet: PlanetSummary }>();
</script>

<template>
    <Link
        :href="planet.url"
        class="group flex flex-col gap-4 rounded-2xl border border-space-800 bg-space-900/60 p-5 transition-colors hover:border-space-700 hover:bg-space-900"
    >
        <div class="flex items-center gap-4">
            <!-- Illustrative planet: colour from the temperature band, lit by the host star's colour. -->
            <span
                aria-hidden="true"
                class="size-12 shrink-0 rounded-full"
                :style="{
                    background: `radial-gradient(circle at 30% 30%, ${planet.host?.colour ?? '#ffffff'}cc 0%, ${planetColour(planet.temperature_band?.value)} 35%, #05060b 100%)`,
                }"
            />
            <div class="min-w-0">
                <h3 class="truncate font-semibold text-ink group-hover:text-starlight">{{ planet.name }}</h3>
                <p class="flex items-center gap-1.5 truncate text-xs text-ink-faint">
                    <span
                        v-if="planet.host"
                        aria-hidden="true"
                        class="size-2 rounded-full"
                        :style="{ backgroundColor: planet.host.colour ?? 'var(--color-ink-faint)' }"
                    />
                    {{ planet.host?.name }}
                    <template v-if="planet.discovery_year">
                        · {{ formatInteger(planet.discovery_year, false) }}</template
                    >
                </p>
            </div>
        </div>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
            <div>
                <dt class="text-ink-faint">Type</dt>
                <dd><DerivedValue :derived="planet.planet_class" compact /></dd>
            </div>
            <div>
                <dt class="text-ink-faint">Radius</dt>
                <dd><MeasurementValue :measurement="planet.radius" compact /></dd>
            </div>
            <div>
                <dt class="text-ink-faint">Eq. temperature</dt>
                <dd><MeasurementValue :measurement="planet.temperature" compact /></dd>
            </div>
            <div>
                <dt class="text-ink-faint">Habitable zone</dt>
                <dd><DerivedValue :derived="planet.habitable_zone" compact /></dd>
            </div>
        </dl>
    </Link>
</template>
