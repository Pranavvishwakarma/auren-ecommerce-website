<script setup>
import { computed } from 'vue';

const props = defineProps({
    price: {
        type: Number,
        required: true,
    },
    compareAtPrice: {
        type: Number,
        default: null,
    },
    discountPercent: {
        type: Number,
        default: null,
    },
    currency: {
        type: String,
        default: 'USD',
    },
    size: {
        type: String,
        default: 'base',
    },
    showDiscount: {
        type: Boolean,
        default: false,
    },
});

const formatted = computed(() =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: props.currency,
        maximumFractionDigits: 2,
    }).format(props.price),
);

const formattedCompare = computed(() =>
    props.compareAtPrice === null
        ? null
        : new Intl.NumberFormat('en-US', {
              style: 'currency',
              currency: props.currency,
              maximumFractionDigits: 2,
          }).format(props.compareAtPrice),
);

const priceClass = computed(() =>
    props.size === 'lg' ? 'text-2xl font-semibold' : 'text-base font-semibold',
);
</script>

<template>
    <div class="flex flex-wrap items-baseline gap-2">
        <span :class="priceClass" class="tracking-tight text-ink">{{ formatted }}</span>

        <span v-if="formattedCompare" class="text-sm text-muted line-through">
            {{ formattedCompare }}
        </span>

        <span
            v-if="showDiscount && discountPercent"
            class="rounded-full bg-accent/10 px-2 py-0.5 text-xs font-medium text-accent"
        >
            -{{ discountPercent }}%
        </span>
    </div>
</template>
