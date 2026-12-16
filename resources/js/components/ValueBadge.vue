<script setup lang="ts">
// A small label for caveats such as "estimate" or "minimum mass".
withDefaults(
    defineProps<{
        tone?: 'estimate' | 'bound' | 'missing' | 'neutral';
        title?: string;
    }>(),
    { tone: 'neutral', title: undefined },
);
</script>

<template>
    <span
        class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs leading-none font-medium whitespace-nowrap"
        :class="{
            'border-starlight/40 text-starlight': tone === 'estimate',
            'border-nebula/40 text-nebula': tone === 'bound',
            'border-space-700 text-ink-faint': tone === 'missing',
            'border-space-700 text-ink-muted': tone === 'neutral',
        }"
        :title="title"
    >
        <slot />
    </span>
</template>
