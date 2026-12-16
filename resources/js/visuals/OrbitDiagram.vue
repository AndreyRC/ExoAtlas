<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';
import ValueBadge from '@/components/ValueBadge.vue';
import { useReducedMotion } from '@/composables/useReducedMotion';
import { formatNumber } from '@/lib/format';
import { niceLength, orbitalPosition, phaseFromName } from '@/lib/orbits';
import { planetColour } from '@/lib/planetColours';
import type { HabitableZoneLimits, OrbitingPlanet } from '@/types/catalog';

// Top-down orbits to scale, star at a focus, habitable zone shaded. Planets
// move at speeds proportional to their real orbital periods.
type DiagramPlanet = OrbitingPlanet & { temperature_band?: { value: string } | null };

const props = defineProps<{
    planets: DiagramPlanet[];
    starName: string;
    starColour: string | null;
    habitableZone: HabitableZoneLimits | null;
}>();

const glowId = `star-glow-${useId()}`;
const SIZE = 520;
const CENTRE = SIZE / 2;
/** The fastest planet completes one orbit in this many seconds. */
const FASTEST_ORBIT_SECONDS = 8;

const drawable = computed(() =>
    props.planets.filter((planet) => planet.semi_major_axis.value !== null && planet.semi_major_axis.value > 0),
);
const withoutOrbit = computed(() => props.planets.filter((planet) => !drawable.value.includes(planet)));
const assumedCircular = computed(() => drawable.value.filter((planet) => planet.eccentricity === null));

const maxApoapsis = computed(() =>
    Math.max(0, ...drawable.value.map((planet) => planet.semi_major_axis.value! * (1 + (planet.eccentricity ?? 0)))),
);

/** Include the habitable zone unless it lies far beyond the planets. */
const showZone = computed(
    () =>
        props.habitableZone !== null &&
        (drawable.value.length === 0 || props.habitableZone.optimistic_inner_au <= maxApoapsis.value * 3),
);

const extentAu = computed(() => {
    const zoneOuter = showZone.value && props.habitableZone ? props.habitableZone.optimistic_outer_au : 0;

    return Math.max(maxApoapsis.value, zoneOuter) * 1.08;
});

const pxPerAu = computed(() => (extentAu.value > 0 ? (SIZE / 2 - 16) / extentAu.value : 0));

const scaleBar = computed(() => {
    const au = niceLength(extentAu.value / 3);

    return { au, px: au * pxPerAu.value };
});

const shortestPeriod = computed(() =>
    Math.min(
        ...drawable.value
            .map((planet) => planet.orbital_period_days)
            .filter((period): period is number => period !== null && period > 0),
    ),
);

const reducedMotion = useReducedMotion();
const paused = ref(false);
const visible = ref(true);
const elapsedSeconds = ref(0);
const animating = computed(() => !reducedMotion.value && !paused.value && visible.value);

const orbits = computed(() =>
    drawable.value.map((planet) => {
        const a = planet.semi_major_axis.value!;
        const e = Math.min(planet.eccentricity ?? 0, 0.97);
        const period = planet.orbital_period_days;
        const daysPerSecond = Number.isFinite(shortestPeriod.value) ? shortestPeriod.value / FASTEST_ORBIT_SECONDS : 0;
        const meanAnomaly =
            phaseFromName(planet.name) +
            (period && period > 0 ? (2 * Math.PI * elapsedSeconds.value * daysPerSecond) / period : 0);
        const position = orbitalPosition(a, e, meanAnomaly);

        return {
            planet,
            colour: planetColour(planet.temperature_band?.value),
            rx: a * pxPerAu.value,
            ry: a * Math.sqrt(1 - e * e) * pxPerAu.value,
            // The ellipse centre sits a·e from the focus (the star), opposite periastron.
            cx: CENTRE - a * e * pxPerAu.value,
            x: CENTRE + position.x * pxPerAu.value,
            y: CENTRE - position.y * pxPerAu.value,
        };
    }),
);

function ring(au: number): number {
    return au * pxPerAu.value;
}

let frame = 0;
let last = 0;

function tick(time: number): void {
    if (last !== 0) {
        elapsedSeconds.value += Math.min(0.1, (time - last) / 1000);
    }

    last = time;
    frame = requestAnimationFrame(tick);
}

function start(): void {
    if (frame === 0) {
        last = 0;
        frame = requestAnimationFrame(tick);
    }
}

function stop(): void {
    cancelAnimationFrame(frame);
    frame = 0;
}

const root = ref<HTMLElement | null>(null);
let observer: IntersectionObserver | undefined;

onMounted(() => {
    observer = new IntersectionObserver(([entry]) => {
        visible.value = entry.isIntersecting;
    });

    if (root.value) {
        observer.observe(root.value);
    }

    watch(animating, (value) => (value ? start() : stop()), { immediate: true });
});

onBeforeUnmount(() => {
    stop();
    observer?.disconnect();
});

const description = computed(() => {
    const names = drawable.value.map((planet) => planet.name).join(', ');
    const zone =
        showZone.value && props.habitableZone
            ? ` The habitable zone spans ${formatNumber(props.habitableZone.conservative_inner_au)} to ${formatNumber(props.habitableZone.conservative_outer_au)} AU.`
            : '';

    return `Top-down orbit diagram of ${props.starName} to scale, showing ${names || 'no planets with a known orbit'}.${zone}`;
});
</script>

<template>
    <figure ref="root" class="rounded-2xl border border-space-800 bg-space-900/60 p-6">
        <figcaption class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <span class="text-sm font-semibold tracking-wide text-ink-muted uppercase">Orbits, to scale</span>
            <span class="flex flex-wrap items-center gap-2">
                <ValueBadge>illustration</ValueBadge>
                <button
                    v-if="!reducedMotion && drawable.length"
                    type="button"
                    class="rounded-full border border-space-700 px-2.5 py-0.5 text-xs text-ink-muted hover:text-ink"
                    :aria-pressed="paused"
                    @click="paused = !paused"
                >
                    {{ paused ? 'Play' : 'Pause' }}
                </button>
            </span>
        </figcaption>

        <svg
            v-if="drawable.length || showZone"
            :viewBox="`0 0 ${SIZE} ${SIZE}`"
            class="mx-auto h-auto w-full max-w-xl"
            role="img"
            :aria-label="description"
        >
            <defs>
                <radialGradient :id="glowId">
                    <stop offset="0%" :stop-color="starColour ?? '#9aa3bf'" stop-opacity="1" />
                    <stop offset="100%" :stop-color="starColour ?? '#9aa3bf'" stop-opacity="0" />
                </radialGradient>
            </defs>

            <g v-if="showZone && habitableZone">
                <!-- Optimistic zone: a ring drawn as a thick stroke between the inner and outer limits. -->
                <circle
                    :cx="CENTRE"
                    :cy="CENTRE"
                    :r="(ring(habitableZone.optimistic_inner_au) + ring(habitableZone.optimistic_outer_au)) / 2"
                    fill="none"
                    stroke="#4ade80"
                    stroke-opacity="0.08"
                    :stroke-width="ring(habitableZone.optimistic_outer_au) - ring(habitableZone.optimistic_inner_au)"
                />
                <circle
                    :cx="CENTRE"
                    :cy="CENTRE"
                    :r="(ring(habitableZone.conservative_inner_au) + ring(habitableZone.conservative_outer_au)) / 2"
                    fill="none"
                    stroke="#4ade80"
                    stroke-opacity="0.16"
                    :stroke-width="
                        ring(habitableZone.conservative_outer_au) - ring(habitableZone.conservative_inner_au)
                    "
                />
            </g>

            <ellipse
                v-for="orbit in orbits"
                :key="`orbit-${orbit.planet.name}`"
                :cx="orbit.cx"
                :cy="CENTRE"
                :rx="orbit.rx"
                :ry="orbit.ry"
                fill="none"
                :stroke="orbit.planet.current ? 'var(--color-starlight)' : 'var(--color-ink-faint)'"
                :stroke-opacity="orbit.planet.current ? 0.8 : 0.45"
                :stroke-width="orbit.planet.current ? 1.5 : 1"
                :stroke-dasharray="orbit.planet.eccentricity === null ? '3 4' : undefined"
            />

            <circle :cx="CENTRE" :cy="CENTRE" r="22" :fill="`url(#${glowId})`" opacity="0.6" />
            <circle :cx="CENTRE" :cy="CENTRE" r="5" :fill="starColour ?? '#9aa3bf'" />

            <g v-for="orbit in orbits" :key="`planet-${orbit.planet.name}`">
                <circle
                    :cx="orbit.x"
                    :cy="orbit.y"
                    :r="orbit.planet.current ? 6 : 4.5"
                    :fill="orbit.colour"
                    :stroke="orbit.planet.current ? 'var(--color-starlight)' : 'var(--color-space-950)'"
                    stroke-width="1.5"
                />
                <text
                    v-if="orbit.planet.current"
                    :x="orbit.x + 10"
                    :y="orbit.y + 4"
                    class="text-[12px]"
                    fill="var(--color-ink)"
                >
                    {{ orbit.planet.name }}
                </text>
            </g>

            <g :transform="`translate(16 ${SIZE - 20})`">
                <line x1="0" :x2="scaleBar.px" y1="0" y2="0" stroke="var(--color-ink-muted)" stroke-width="1.5" />
                <line x1="0" x2="0" y1="-4" y2="4" stroke="var(--color-ink-muted)" />
                <line :x1="scaleBar.px" :x2="scaleBar.px" y1="-4" y2="4" stroke="var(--color-ink-muted)" />
                <text :x="scaleBar.px + 8" y="4" class="text-[11px]" fill="var(--color-ink-muted)">
                    {{ formatNumber(scaleBar.au) }} AU
                </text>
            </g>
        </svg>
        <p v-else class="py-10 text-center text-sm text-ink-muted">
            No orbit can be drawn: the distances of these planets from their star are unknown.
        </p>

        <ul v-if="drawable.length > 1" class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-muted">
            <li v-for="orbit in orbits" :key="`legend-${orbit.planet.name}`" class="flex items-center gap-1.5">
                <span aria-hidden="true" class="size-2 rounded-full" :style="{ backgroundColor: orbit.colour }" />
                <Link
                    :href="orbit.planet.url"
                    :class="orbit.planet.current ? 'text-ink' : 'hover:text-ink'"
                    :aria-current="orbit.planet.current ? 'page' : undefined"
                    >{{ orbit.planet.name }}</Link
                >
                <span class="text-ink-faint">{{ formatNumber(orbit.planet.semi_major_axis.value) }} AU</span>
            </li>
        </ul>

        <div class="mt-4 space-y-1 text-xs text-ink-faint">
            <p>
                Orbit sizes and shapes are to scale; the star and planet dots are not. The orientation of each orbit and
                the planets' positions are illustrative. Planets move at speeds proportional to their real orbital
                periods.
            </p>
            <p v-if="showZone && habitableZone">
                <span class="text-emerald-300">Green</span>: habitable zone (darker: conservative, lighter: optimistic).
                <template v-if="habitableZone.is_estimate">Extrapolated for this cool star.</template>
            </p>
            <p v-else-if="habitableZone">
                The habitable zone ({{ formatNumber(habitableZone.conservative_inner_au) }}–{{
                    formatNumber(habitableZone.conservative_outer_au)
                }}
                AU) lies far beyond these orbits.
            </p>
            <p v-if="assumedCircular.length">
                Dashed orbits: eccentricity unknown, drawn as circles ({{
                    assumedCircular.map((planet) => planet.name).join(', ')
                }}).
            </p>
            <p v-if="withoutOrbit.length">
                Not shown (distance from the star unknown): {{ withoutOrbit.map((planet) => planet.name).join(', ') }}.
            </p>
        </div>
    </figure>
</template>
