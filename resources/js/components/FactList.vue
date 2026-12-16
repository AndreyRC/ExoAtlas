<script setup lang="ts">
// A two-column list of labelled facts. Each fact's value is a slot, so
// pages can render measurements, links or derived values.
export interface Fact {
    key: string;
    label: string;
    /** Short explanation shown under the label. */
    hint?: string;
}

defineProps<{
    facts: Fact[];
    title?: string;
}>();
</script>

<template>
    <section class="rounded-2xl border border-space-800 bg-space-900/60 p-6">
        <h2 v-if="title" class="mb-4 text-sm font-semibold tracking-wide text-ink-muted uppercase">{{ title }}</h2>
        <dl class="divide-y divide-space-800">
            <div
                v-for="fact in facts"
                :key="fact.key"
                class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[14rem_1fr] sm:gap-4"
            >
                <dt class="text-sm text-ink-muted">
                    {{ fact.label }}
                    <span v-if="fact.hint" class="block text-xs text-ink-faint">{{ fact.hint }}</span>
                </dt>
                <dd class="text-sm">
                    <slot :name="fact.key" />
                </dd>
            </div>
        </dl>
    </section>
</template>
