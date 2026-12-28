<script setup>
import { computed } from 'vue';
import { Star } from 'lucide-vue-next';

const props = defineProps({
    rating: {
        type: Number,
        default: 0,
    },
    count: {
        type: Number,
        default: null,
    },
    size: {
        type: Number,
        default: 14,
    },
    showCount: {
        type: Boolean,
        default: true,
    },
});

const percentage = computed(() => Math.max(0, Math.min(100, (props.rating / 5) * 100)));
const hasRating = computed(() => props.rating > 0);
</script>

<template>
    <div class="flex items-center gap-2">
        <div class="relative inline-flex" :style="{ height: `${size}px` }" :aria-label="`Rated ${rating} out of 5`">
            <div class="flex" aria-hidden="true">
                <Star
                    v-for="index in 5"
                    :key="`empty-${index}`"
                    :size="size"
                    class="text-black/15"
                />
            </div>

            <div
                class="pointer-events-none absolute inset-0 flex overflow-hidden"
                :style="{ width: `${percentage}%` }"
                aria-hidden="true"
            >
                <Star
                    v-for="index in 5"
                    :key="`filled-${index}`"
                    :size="size"
                    class="shrink-0 fill-ink text-ink"
                />
            </div>
        </div>

        <span v-if="showCount && count !== null" class="text-xs text-muted">
            {{ hasRating ? rating.toFixed(1) : 'New' }}
            <template v-if="count">({{ count }})</template>
        </span>
    </div>
</template>
