<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div class="grid min-h-screen grid-cols-1 lg:grid-cols-2">
        <!-- Brand panel -->
        <aside
            class="relative hidden overflow-hidden bg-night px-16 py-14 text-white lg:flex lg:flex-col lg:justify-between"
        >
            <div
                class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-accent/20 blur-3xl"
                aria-hidden="true"
            />
            <div
                class="pointer-events-none absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-white/5 blur-3xl"
                aria-hidden="true"
            />

            <Link href="/" class="relative text-lg font-semibold tracking-[0.35em]" aria-label="AUREN home">
                AUREN
            </Link>

            <div class="relative max-w-md">
                <p class="text-xs font-medium uppercase tracking-[0.3em] text-white/50">
                    Designed for the everyday
                </p>
                <h2 class="mt-6 text-4xl font-semibold leading-tight tracking-tight">
                    Thoughtfully engineered technology and lifestyle, made to last.
                </h2>
                <p class="mt-6 text-sm leading-relaxed text-white/60">
                    Join AUREN to track orders, save favourites, and check out faster across every device.
                </p>
            </div>

            <p class="relative text-xs text-white/40">
                &copy; {{ new Date().getFullYear() }} AUREN. All rights reserved.
            </p>
        </aside>

        <!-- Form panel -->
        <main class="flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-20">
            <div class="mx-auto w-full max-w-md">
                <Link href="/" class="mb-10 inline-block text-base font-semibold tracking-[0.35em] text-ink lg:hidden">
                    AUREN
                </Link>

                <h1 class="text-3xl font-semibold tracking-tight text-ink">{{ title }}</h1>
                <p v-if="subtitle" class="mt-3 text-sm leading-relaxed text-muted">{{ subtitle }}</p>

                <div class="mt-10">
                    <Transition name="page" appear>
                        <div>
                            <slot />
                        </div>
                    </Transition>
                </div>
            </div>
        </main>
    </div>
</template>
