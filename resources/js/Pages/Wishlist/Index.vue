<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ProductGrid from '@/Components/ProductGrid.vue';
import EmptyState from '@/Components/EmptyState.vue';

defineProps({
    products: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Wishlist" />

    <StorefrontLayout>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl">Wishlist</h1>
            <p class="mt-2 text-sm text-muted">Products you have saved for later.</p>

            <div class="mt-10">
                <ProductGrid :products="products">
                    <template #empty>
                        <EmptyState
                            title="Your wishlist is empty"
                            message="Tap the heart on any product to save it here."
                            :icon="Heart"
                        >
                            <Link
                                href="/shop"
                                class="inline-flex rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                            >
                                Browse products
                            </Link>
                        </EmptyState>
                    </template>
                </ProductGrid>
            </div>
        </div>
    </StorefrontLayout>
</template>
