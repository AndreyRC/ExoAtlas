<script setup lang="ts">
import { computed } from 'vue';
import ValueBadge from '@/components/ValueBadge.vue';
import { formatNumber } from '@/lib/format';
import { planetColour } from '@/lib/planetColours';
import type { Measurement } from '@/types/catalog';

// Circles to scale: the planet next to Earth, Neptune and Jupiter.
const props = defineProps<{
    name: string;
    radius: Measurement;
    temperatureBand?: string | null;
}>();

const REFERENCES = [
    { name: 'Earth', radius: 1, colour: '#4f8fd6' },
    { name: 'Neptune', radius: 3.88, colour: '#5b7fe0' },
    { name: 'Jupiter', radius: 11.21, colour: '#d6b48a' },
];

const HEIGHT = 220;
const GAP = 28;
const MIN_RADIUS_PX = 1.5;

const bodies = computed(() => {
    const planet =
        props.radius.value === null
            ? []
            : [
                  {
                      name: props.name,
                      radius: props.radius.value,
                      colour: planetColour(props.temperatureBand),
                      isPlanet: true,
                  },
              ];

    return [...planet, ...REFERENCES.map((body) => ({ ...body, isPlanet: false }))].sort((a, b) => a.radius - b.radius);
});

const scale = computed(() => {
    const largest = Math.max(...bodies.value.map((body) => body.radius));

    return (HEIGHT / 2 - 12) / largest;
});

const layout = computed(() => {
    let x = GAP;

    return bodies.value.map((body) => {
        const r = Math.max(MIN_RADIUS_PX, body.radius * scale.value);
        const cx = x + r;
        x = cx + r + GAP;

        return { ...body, r, cx, cy: HEIGHT - 28 - r };
    });
});

const width = computed(() => {
    const last = layout.value[layout.value.length - 1];

    return last.cx + last.r + GAP;
});

const uncertain = computed(() => props.radius.estimate || props.radius.bound !== null);

const description = computed(() => {
    if (props.radius.value === null) {
        return `${props.name}'s radius is unknown. Earth, Neptune and Jupiter are shown for reference.`;
    }

    return `${props.name} is ${formatNumber(props.radius.value)} times the radius of Earth, shown to scale next to Earth, Neptune and Jupiter.`;
});
</script>

<template>
    <figure class="rounded-2xl border border-space-800 bg-space-900/60 p-6">
        <figcaption class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <span class="text-sm font-semibold tracking-wide text-ink-muted uppercase">Size, to scale</span>
            <span class="flex flex-wrap gap-2">
                <ValueBadge v-if="radius.value === null" tone="missing">radius unknown</ValueBadge>
                <ValueBadge v-else-if="radius.estimate" tone="estimate">estimated radius</ValueBadge>
                <ValueBadge v-if="radius.bound === 'min'" tone="bound">at least this size</ValueBadge>
                <ValueBadge v-if="radius.bound === 'max'" tone="bound">at most this size</ValueBadge>
                <ValueBadge>illustration</ValueBadge>
            </span>
        </figcaption>

        <svg
            :viewBox="`0 0 ${width} ${HEIGHT}`"
            class="h-auto max-h-64 w-full"
            role="img"
            :aria-label="description"
            preserveAspectRatio="xMidYMax meet"
        >
            <line
                :x1="0"
                :x2="width"
                :y1="HEIGHT - 28"
                :y2="HEIGHT - 28"
                stroke="var(--color-space-700)"
                stroke-width="1"
            />
            <g v-for="body in layout" :key="body.name">
                <circle
                    :cx="body.cx"
                    :cy="body.cy"
                    :r="body.r"
                    :fill="body.colour"
                    :fill-opacity="body.isPlanet ? 0.95 : 0.35"
                    :stroke="body.isPlanet ? 'var(--color-starlight)' : 'none'"
                    :stroke-width="body.isPlanet ? 1.5 : 0"
                    :stroke-dasharray="body.isPlanet && uncertain ? '4 3' : undefined"
                />
                <text
                    :x="body.cx"
                    :y="HEIGHT - 8"
                    text-anchor="middle"
                    class="text-[11px]"
                    :fill="body.isPlanet ? 'var(--color-ink)' : 'var(--color-ink-faint)'"
                >
                    {{ body.isPlanet ? 'This planet' : body.name }}
                </text>
            </g>
        </svg>
        <p class="mt-2 text-xs text-ink-faint">
            Colours are illustrative. Radii: Earth 1, Neptune 3.88, Jupiter 11.2 Earth radii.
        </p>
    </figure>
</template>
