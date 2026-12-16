<script setup lang="ts">
import ValueBadge from '@/components/ValueBadge.vue';
import type { Derived } from '@/types/catalog';

// A derived category (planet class, temperature band, habitable zone status).
defineProps<{
    derived: Derived | null;
    compact?: boolean;
}>();
</script>

<template>
    <span v-if="derived" class="inline-flex flex-wrap items-center gap-x-2 gap-y-1">
        <span class="text-ink">
            <template v-if="derived.atLeast">at least </template>{{ derived.label
            }}<span v-if="derived.estimate && compact" class="text-starlight">*</span>
        </span>
        <ValueBadge
            v-if="derived.estimate && !compact"
            tone="estimate"
            title="Based on a value calculated by NASA, not measured"
        >
            estimate
        </ValueBadge>
    </span>
    <ValueBadge v-else tone="missing" title="The archive does not have the values needed">insufficient data</ValueBadge>
</template>
