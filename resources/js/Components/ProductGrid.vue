<script setup>
import LoadingSkeleton from '@/Components/LoadingSkeleton.vue';
import ProductCard from '@/Components/ProductCard.vue';

defineProps({
    products: {
        type: Array,
        default: () => [],
    },
    loading: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div v-if="loading" class="grid grid-cols-2 gap-x-3 gap-y-8 sm:grid-cols-3 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4">
        <div v-for="index in 8" :key="index">
            <LoadingSkeleton class="aspect-square w-full rounded-2xl" />
            <LoadingSkeleton class="mt-4 h-3 w-16 rounded" />
            <LoadingSkeleton class="mt-3 h-4 w-3/4 rounded" />
            <LoadingSkeleton class="mt-3 h-4 w-20 rounded" />
        </div>
    </div>

    <div v-else-if="products.length" class="grid grid-cols-2 gap-x-3 gap-y-8 sm:grid-cols-3 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4">
        <ProductCard v-for="product in products" :key="product.id" :product="product" />
    </div>

    <slot v-else name="empty" />
</template>
