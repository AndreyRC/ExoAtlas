<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-space-800/80">
            <nav class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4" aria-label="Main">
                <Link href="/" class="text-lg font-semibold tracking-tight text-ink">
                    {{ page.props.name }}
                </Link>
            </nav>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-space-800/80">
            <div class="mx-auto max-w-6xl px-6 py-6 text-sm text-ink-muted">
                Data from the
                <a
                    href="https://exoplanetarchive.ipac.caltech.edu/"
                    class="underline decoration-ink-faint underline-offset-4 hover:text-ink"
                    rel="noopener"
                    target="_blank"
                >
                    NASA Exoplanet Archive</a
                >. ExoAtlas is not affiliated with NASA.
            </div>
        </footer>
    </div>
</template>
