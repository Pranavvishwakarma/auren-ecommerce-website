<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

defineProps({
    links: {
        type: Array,
        default: () => [],
    },
    meta: {
        type: Object,
        default: () => ({}),
    },
});
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="flex flex-col items-center justify-between gap-4 border-t border-black/5 pt-8 sm:flex-row"
        aria-label="Pagination"
    >
        <p class="text-sm text-muted">
            Showing
            <span class="font-medium text-ink">{{ meta.from ?? 0 }}</span>
            –
            <span class="font-medium text-ink">{{ meta.to ?? 0 }}</span>
            of
            <span class="font-medium text-ink">{{ meta.total ?? 0 }}</span>
            results
        </p>

        <div class="flex items-center gap-1">
            <template v-for="(link, index) in links" :key="index">
                <component
                    :is="link.url ? Link : 'span'"
                    v-if="link.label.includes('Previous') || link.label.includes('Next')"
                    :href="link.url ?? undefined"
                    :class="[
                        'inline-flex h-9 items-center gap-1 rounded-lg px-3 text-sm font-medium transition',
                        link.url
                            ? 'text-ink hover:bg-surface'
                            : 'cursor-not-allowed text-muted/50',
                    ]"
                    :aria-disabled="!link.url"
                >
                    <ChevronLeft v-if="link.label.includes('Previous')" :size="16" />
                    <span class="hidden sm:inline">{{ link.label.replace('&laquo;', '').replace('&raquo;', '') }}</span>
                    <ChevronRight v-if="link.label.includes('Next')" :size="16" />
                </component>

                <component
                    :is="link.url ? Link : 'span'"
                    v-else-if="link.label !== '...'"
                    :href="link.url ?? undefined"
                    :class="[
                        'inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-sm font-medium transition',
                        link.active
                            ? 'bg-ink text-white'
                            : 'text-ink hover:bg-surface',
                    ]"
                    :aria-current="link.active ? 'page' : undefined"
                >
                    {{ link.label }}
                </component>

                <span v-else class="inline-flex h-9 w-9 items-center justify-center text-sm text-muted">
                    …
                </span>
            </template>
        </div>
    </nav>
</template>
