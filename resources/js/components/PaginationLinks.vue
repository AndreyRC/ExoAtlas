<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types/catalog';

// Renders Laravel paginator links. Labels from Laravel may contain HTML
// entities ("&laquo; Previous"), so they are mapped to plain text.
defineProps<{
    links: PaginationLink[];
}>();

function label(link: PaginationLink): string {
    if (link.label.includes('Previous')) {
        return '← Previous';
    }

    if (link.label.includes('Next')) {
        return 'Next →';
    }

    return link.label;
}
</script>

<template>
    <nav v-if="links.length > 3" aria-label="Pagination" class="flex flex-wrap items-center justify-center gap-1">
        <template v-for="(link, index) in links" :key="index">
            <Link
                v-if="link.url && !link.active"
                :href="link.url"
                preserve-scroll
                class="min-w-9 rounded-lg px-3 py-1.5 text-center text-sm text-ink-muted tabular-nums hover:bg-space-800 hover:text-ink"
            >
                {{ label(link) }}
            </Link>
            <span
                v-else
                class="min-w-9 rounded-lg px-3 py-1.5 text-center text-sm tabular-nums"
                :class="link.active ? 'bg-space-800 font-semibold text-ink' : 'text-ink-faint'"
                :aria-current="link.active ? 'page' : undefined"
            >
                {{ label(link) }}
            </span>
        </template>
    </nav>
</template>
