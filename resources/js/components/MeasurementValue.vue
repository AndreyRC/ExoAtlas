<script setup lang="ts">
import { computed } from 'vue';
import ValueBadge from '@/components/ValueBadge.vue';
import { formatQuantity, MISSING } from '@/lib/format';
import type { Measurement } from '@/types/catalog';

const props = withDefaults(
    defineProps<{
        measurement: Measurement;
        /** Hide the caveat badges, for dense tables (the symbols still show). */
        compact?: boolean;
    }>(),
    { compact: false },
);

const prefix = computed(() => {
    if (props.measurement.value === null || props.measurement.bound === null) {
        return '';
    }

    return props.measurement.bound === 'min' ? '≥ ' : '≤ ';
});

const text = computed(() => formatQuantity(props.measurement.value, props.measurement.unit));
const missing = computed(() => text.value === MISSING);
</script>

<template>
    <span class="inline-flex flex-wrap items-center gap-x-2 gap-y-1">
        <span
            class="tabular-nums"
            :class="missing ? 'text-ink-faint' : 'text-ink'"
            :aria-label="missing ? 'not available' : undefined"
        >
            {{ prefix }}{{ text
            }}<span v-if="!missing && measurement.estimate && compact" class="text-starlight">*</span>
        </span>
        <template v-if="!compact && !missing">
            <ValueBadge v-if="measurement.estimate" tone="estimate" title="Calculated by NASA, not measured">
                estimate
            </ValueBadge>
            <ValueBadge v-if="measurement.note" tone="bound">{{ measurement.note }}</ValueBadge>
        </template>
    </span>
</template>
