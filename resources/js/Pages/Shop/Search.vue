<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, SlidersHorizontal, X } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ProductGrid from '@/Components/ProductGrid.vue';
import ProductFilters from '@/Components/ProductFilters.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    products: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    priceBounds: {
        type: Object,
        default: () => ({ min: 0, max: 0 }),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const filtersOpen = ref(false);
const search = reactive({ q: props.filters.q ?? '' });

const term = computed(() => props.filters.q ?? '');
const total = computed(() => props.products.meta?.total ?? 0);

const activeCount = computed(() =>
    [props.filters.category, props.filters.sale, props.filters.in_stock].filter(Boolean).length +
    (props.filters.min_price !== null && props.filters.min_price !== undefined ? 1 : 0) +
    (props.filters.max_price !== null && props.filters.max_price !== undefined ? 1 : 0),
);

const submitSearch = () => {
    const payload = {};

    if (search.q.trim()) {
        payload.q = search.q.trim();
    }

    if (props.filters.category) {
        payload.category = props.filters.category;
    }

    router.get('/search', payload, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
};

watch(
    () => props.filters.q,
    (value) => {
        search.q = value ?? '';
    },
);
</script>

<template>
    <Head :title="term ? `Search: ${term}` : 'Search'" />

    <StorefrontLayout>
        <header class="border-b border-black/5 bg-surface">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <nav class="flex items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
                    <Link href="/" class="transition hover:text-ink">Home</Link>
                    <span>/</span>
                    <span class="text-ink">Search</span>
                </nav>

                <h1 class="mt-4 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                    <template v-if="term">Results for “{{ term }}”</template>
                    <template v-else>Search the store</template>
                </h1>

                <form class="mt-6 flex max-w-xl items-center gap-3" @submit.prevent="submitSearch">
                    <div class="relative flex-1">
                        <Search :size="18" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted" />
                        <input
                            v-model="search.q"
                            type="search"
                            placeholder="Search products…"
                            class="w-full rounded-lg border border-black/10 bg-white py-3 pl-11 pr-4 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                            aria-label="Search products"
                        />
                    </div>
                    <button
                        type="submit"
                        class="rounded-lg bg-ink px-5 py-3 text-sm font-medium text-white transition hover:bg-night"
                    >
                        Search
                    </button>
                </form>
            </div>
        </header>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="lg:grid lg:grid-cols-[260px_1fr] lg:gap-12">
                <!-- Desktop filters -->
                <aside class="hidden lg:block">
                    <div class="sticky top-28">
                        <ProductFilters
                            action-url="/search"
                            :categories="categories"
                            :price-bounds="priceBounds"
                            :filters="filters"
                        />
                    </div>
                </aside>

                <div>
                    <div class="mb-6 flex items-center justify-between lg:justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-lg border border-black/10 px-3.5 py-2 text-sm font-medium text-ink transition hover:bg-surface lg:hidden"
                            @click="filtersOpen = true"
                        >
                            <SlidersHorizontal :size="16" />
                            Filters
                            <span v-if="activeCount" class="rounded-full bg-ink px-1.5 text-[10px] font-semibold text-white">
                                {{ activeCount }}
                            </span>
                        </button>

                        <p class="hidden text-sm text-muted lg:block">
                            {{ total }} {{ total === 1 ? 'result' : 'results' }}
                        </p>
                    </div>

                    <ProductGrid :products="products.data">
                        <template #empty>
                            <EmptyState
                                title="No products found"
                                message="We couldn't find anything matching your search. Try a different term or browse the full catalogue."
                            >
                                <Link
                                    href="/shop"
                                    class="inline-flex rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                                >
                                    Browse all products
                                </Link>
                            </EmptyState>
                        </template>
                    </ProductGrid>

                    <div class="mt-14">
                        <Pagination :links="products.meta?.links ?? []" :meta="products.meta ?? {}" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile filter drawer -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="filtersOpen" class="fixed inset-0 z-50 lg:hidden">
                <div class="absolute inset-0 bg-black/40" @click="filtersOpen = false" />
                <div class="absolute inset-y-0 right-0 flex w-full max-w-sm flex-col bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-black/5 px-5 py-4">
                        <p class="text-sm font-medium text-ink">Filters</p>
                        <button type="button" class="text-muted transition hover:text-ink" aria-label="Close filters" @click="filtersOpen = false">
                            <X :size="20" />
                        </button>
                    </div>
                    <div class="flex-1 overflow-y-auto px-5 py-6">
                        <ProductFilters
                            action-url="/search"
                            :categories="categories"
                            :price-bounds="priceBounds"
                            :filters="filters"
                        />
                    </div>
                </div>
            </div>
        </Transition>
    </StorefrontLayout>
</template>
