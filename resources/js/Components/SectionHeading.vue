<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

defineProps({
    eyebrow: {
        type: String,
        default: '',
    },
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    actionLabel: {
        type: String,
        default: '',
    },
    actionHref: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p v-if="eyebrow" class="text-xs font-medium uppercase tracking-[0.3em] text-muted">
                {{ eyebrow }}
            </p>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ title }}</h2>
            <p v-if="subtitle" class="mt-2 max-w-xl text-sm leading-relaxed text-muted">{{ subtitle }}</p>
        </div>

        <Link
            v-if="actionLabel && actionHref"
            :href="actionHref"
            class="group inline-flex items-center gap-1.5 text-sm font-medium text-ink transition hover:text-accent"
        >
            {{ actionLabel }}
            <ArrowRight :size="16" class="transition group-hover:translate-x-0.5" />
        </Link>
    </div>
</template>
