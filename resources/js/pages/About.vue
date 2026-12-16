<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ValueBadge from '@/components/ValueBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';

// Keep these tables in step with docs/science.md, which defines the rules.
const classes = [
    { name: 'Rocky', radius: 'under 1.6', mass: 'under 2', example: 'Earth' },
    { name: 'Sub-Neptune', radius: '1.6 to 3.5', mass: '2 to 10', example: 'none in the Solar System' },
    { name: 'Neptune-like', radius: '3.5 to 6', mass: '10 to 50', example: 'Neptune, Uranus' },
    { name: 'Gas giant', radius: '6 and above', mass: '50 and above', example: 'Saturn, Jupiter' },
];

const bands = [
    { name: 'Icy', range: 'below 200 K' },
    { name: 'Temperate', range: '200 to 320 K' },
    { name: 'Warm', range: '320 to 600 K' },
    { name: 'Hot', range: '600 to 2,000 K' },
    { name: 'Ultra-hot', range: '2,000 K and above' },
];
</script>

<template>
    <Head title="About and data sources" />

    <AppLayout>
        <article class="mx-auto max-w-3xl px-6 py-14">
            <p class="text-sm font-medium tracking-[0.2em] text-starlight uppercase">About</p>
            <h1 class="mt-4 text-4xl font-semibold tracking-tight text-ink">About ExoAtlas</h1>
            <p class="mt-6 text-lg text-ink-muted">
                ExoAtlas is an open-source atlas for exploring, searching and comparing confirmed exoplanets. Every
                value comes from the NASA Exoplanet Archive; every image is generated from those values.
            </p>

            <section class="mt-12 space-y-4 text-ink-muted">
                <h2 class="text-2xl font-semibold text-ink">Data source</h2>
                <p>
                    ExoAtlas uses the
                    <a
                        href="https://exoplanetarchive.ipac.caltech.edu/"
                        class="text-ink underline underline-offset-4 hover:text-starlight"
                        rel="noopener"
                        target="_blank"
                        >NASA Exoplanet Archive</a
                    >, table <em>Planetary Systems Composite Parameters</em> (<code>pscomppars</code>): one row per
                    confirmed planet, combining the most complete parameters from the published literature. The data is
                    downloaded daily. ExoAtlas is not affiliated with or endorsed by NASA.
                </p>
                <blockquote class="border-l-2 border-starlight/50 pl-4 text-sm">
                    This research has made use of the NASA Exoplanet Archive, which is operated by the California
                    Institute of Technology, under contract with the National Aeronautics and Space Administration under
                    the Exoplanet Exploration Program.
                </blockquote>
            </section>

            <section class="mt-12 space-y-4 text-ink-muted">
                <h2 class="text-2xl font-semibold text-ink">Measured, estimated and unknown</h2>
                <p>Many values in the archive are not direct measurements, and ExoAtlas always says so:</p>
                <ul class="space-y-3">
                    <li class="flex gap-3">
                        <ValueBadge tone="estimate" class="mt-0.5">estimate</ValueBadge>
                        <span
                            >Calculated by NASA rather than measured. Nearly half of all masses are estimated from the
                            planet's radius, and about a quarter of radii from the mass.</span
                        >
                    </li>
                    <li class="flex gap-3">
                        <ValueBadge tone="bound" class="mt-0.5">minimum mass</ValueBadge>
                        <span
                            >Planets found by the radial velocity method often have only a minimum mass: the true mass
                            is at least this value (shown with ≥).</span
                        >
                    </li>
                    <li class="flex gap-3">
                        <ValueBadge tone="missing" class="mt-0.5">insufficient data</ValueBadge>
                        <span>A value the archive does not have. It is shown as “—” and never guessed.</span>
                    </li>
                </ul>
            </section>

            <section class="mt-12 space-y-4 text-ink-muted">
                <h2 class="text-2xl font-semibold text-ink">Planet types</h2>
                <p>
                    A simple size classification for exploring the catalogue and drawing the planets. It is an
                    illustrative grouping, not an official taxonomy. The radius is used when known; otherwise the mass.
                    When only a minimum mass is known, the type reads “at least”.
                </p>
                <div class="overflow-x-auto rounded-xl border border-space-800">
                    <table class="w-full text-sm">
                        <thead class="bg-space-900 text-left text-xs tracking-wide text-ink-faint uppercase">
                            <tr>
                                <th scope="col" class="px-4 py-2">Type</th>
                                <th scope="col" class="px-4 py-2">Radius (Earth = 1)</th>
                                <th scope="col" class="px-4 py-2">Mass (Earth = 1)</th>
                                <th scope="col" class="px-4 py-2">Solar System</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-space-800">
                            <tr v-for="row in classes" :key="row.name">
                                <td class="px-4 py-2 text-ink">{{ row.name }}</td>
                                <td class="px-4 py-2">{{ row.radius }}</td>
                                <td class="px-4 py-2">{{ row.mass }}</td>
                                <td class="px-4 py-2">{{ row.example }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="mt-12 space-y-4 text-ink-muted">
                <h2 class="text-2xl font-semibold text-ink">Temperatures</h2>
                <p>
                    Temperatures are <strong class="text-ink">equilibrium temperatures</strong>: how warm a planet would
                    be as a dark body heated only by its star, without an atmosphere. Earth's is about 255 K (−18 °C),
                    although its atmosphere keeps the surface near 288 K.
                </p>
                <p class="flex flex-wrap gap-2">
                    <span
                        v-for="band in bands"
                        :key="band.name"
                        class="rounded-full border border-space-700 px-3 py-1 text-sm"
                    >
                        <span class="text-ink">{{ band.name }}</span> {{ band.range }}
                    </span>
                </p>
            </section>

            <section class="mt-12 space-y-4 text-ink-muted">
                <h2 class="text-2xl font-semibold text-ink">Habitable zone</h2>
                <p>
                    The habitable zone is the range of distances from a star where a rocky planet with an Earth-like
                    atmosphere could keep liquid water on its surface. ExoAtlas computes it with the model of Kopparapu
                    et al. (2014) from the star's temperature and luminosity, and places each planet using the starlight
                    it receives.
                </p>
                <ul class="list-disc space-y-1 pl-5">
                    <li>
                        <span class="text-ink">Conservative</span> zone: between the runaway greenhouse and maximum
                        greenhouse limits. For the Sun, about 0.95 to 1.68 AU.
                    </li>
                    <li>
                        <span class="text-ink">Optimistic</span> zone: wider limits based on early Venus and early Mars,
                        about 0.75 to 1.77 AU for the Sun.
                    </li>
                    <li>
                        The model covers stars from 2,600 to 7,200 K. Slightly cooler stars down to 2,500 K, such as
                        TRAPPIST-1, are extrapolated and marked as estimates.
                    </li>
                </ul>
                <p>
                    Being in the habitable zone says where a planet orbits, not that it is habitable: a gas giant can
                    orbit there, and a planet's atmosphere matters as much as its distance.
                </p>
            </section>

            <section class="mt-12 space-y-4 text-ink-muted">
                <h2 class="text-2xl font-semibold text-ink">How the visuals are made</h2>
                <p>
                    The archive contains no pictures of these planets. Every visual in ExoAtlas is an
                    <span class="text-ink">illustration generated from the data</span>:
                </p>
                <ul class="list-disc space-y-1 pl-5">
                    <li>
                        <span class="text-ink">Star colours</span> are the approximate colour of a black body at the
                        star's temperature, as seen by the human eye.
                    </li>
                    <li>
                        <span class="text-ink">Size comparisons</span> draw the planet to scale next to Earth, Neptune
                        and Jupiter.
                    </li>
                    <li>
                        <span class="text-ink">Orbit diagrams</span> draw orbit sizes and shapes to scale, with the
                        habitable zone shaded. Planets move at speeds proportional to their real orbital periods; their
                        positions and the orbits' orientation are illustrative.
                    </li>
                    <li>
                        <span class="text-ink">Planet colours</span> follow the temperature band and are artistic
                        choices.
                    </li>
                </ul>
            </section>

            <section class="mt-12 space-y-4 text-ink-muted">
                <h2 class="text-2xl font-semibold text-ink">Open source</h2>
                <p>
                    ExoAtlas is open source. The rules behind every derived value are documented in the project's
                    <code>docs/science.md</code>. Start exploring in the
                    <Link href="/planets" class="text-ink underline underline-offset-4 hover:text-starlight"
                        >planet catalogue</Link
                    >.
                </p>
            </section>
        </article>
    </AppLayout>
</template>
