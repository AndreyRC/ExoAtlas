<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();

const navigation = [
    { href: '/planets', label: 'Planets' },
    { href: '/about', label: 'About' },
];

const path = computed(() => page.url.split('?')[0]);

function isActive(href: string): boolean {
    return path.value === href || path.value.startsWith(`${href}/`);
}
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <a
            href="#content"
            class="sr-only z-50 rounded-lg bg-space-800 px-4 py-2 text-ink focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
        >
            Skip to content
        </a>

        <header class="sticky top-0 z-40 border-b border-space-800/80 bg-space-950/80 backdrop-blur">
            <nav class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-6 py-4" aria-label="Main">
                <Link href="/" class="flex items-center gap-2 text-lg font-semibold tracking-tight text-ink">
                    <span
                        aria-hidden="true"
                        class="size-3 rounded-full bg-starlight shadow-[0_0_12px_2px_var(--color-starlight)]"
                    />
                    {{ page.props.name }}
                </Link>

                <ul class="flex items-center gap-1">
                    <li v-for="item in navigation" :key="item.href">
                        <Link
                            :href="item.href"
                            class="rounded-lg px-3 py-1.5 text-sm transition-colors"
                            :class="isActive(item.href) ? 'bg-space-800 text-ink' : 'text-ink-muted hover:text-ink'"
                            :aria-current="isActive(item.href) ? 'page' : undefined"
                        >
                            {{ item.label }}
                        </Link>
                    </li>
                </ul>
            </nav>
        </header>

        <main id="content" class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-space-800/80">
            <div
                class="mx-auto flex max-w-6xl flex-col gap-2 px-6 py-6 text-sm text-ink-muted sm:flex-row sm:justify-between"
            >
                <p>
                    Data from the
                    <a
                        href="https://exoplanetarchive.ipac.caltech.edu/"
                        class="underline decoration-ink-faint underline-offset-4 hover:text-ink"
                        rel="noopener"
                        target="_blank"
                    >
                        NASA Exoplanet Archive</a
                    >. ExoAtlas is not affiliated with NASA.
                </p>
                <p class="text-ink-faint">Visuals are illustrations generated from the data.</p>
            </div>
        </footer>
    </div>
</template>
