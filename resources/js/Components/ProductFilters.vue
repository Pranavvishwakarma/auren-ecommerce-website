<script setup>
import { reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';

const props = defineProps({
    actionUrl: {
        type: String,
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
        required: true,
    },
    lockedCategory: {
        type: Boolean,
        default: false,
    },
});

const form = reactive({
    q: props.filters.q ?? '',
    category: props.filters.category ?? '',
    min_price: props.filters.min_price ?? '',
    max_price: props.filters.max_price ?? '',
    sort: props.filters.sort ?? 'featured',
    sale: Boolean(props.filters.sale),
    in_stock: Boolean(props.filters.in_stock),
});

const hasActiveFilters = () =>
    Boolean(form.category) || Boolean(form.sale) || Boolean(form.in_stock) || form.min_price !== '' || form.max_price !== '';

const apply = () => {
    const payload = {};

    if (form.q) payload.q = form.q;
    if (form.category && !props.lockedCategory) payload.category = form.category;
    if (form.min_price !== '' && form.min_price !== null) payload.min_price = form.min_price;
    if (form.max_price !== '' && form.max_price !== null) payload.max_price = form.max_price;
    if (form.sort && form.sort !== 'featured') payload.sort = form.sort;
    if (form.sale) payload.sale = 1;
    if (form.in_stock) payload.in_stock = 1;

    router.get(props.actionUrl, payload, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
};

const reset = () => {
    form.category = props.lockedCategory ? form.category : '';
    form.min_price = '';
    form.max_price = '';
    form.sale = false;
    form.in_stock = false;
    form.sort = 'featured';
    apply();
};

watch(() => [form.category, form.sale, form.in_stock, form.sort], apply);
</script>

<template>
    <div class="space-y-8">
        <div>
            <label for="catalog-sort" class="block text-xs font-medium uppercase tracking-[0.2em] text-muted">
                Sort by
            </label>
            <select
                id="catalog-sort"
                v-model="form.sort"
                class="mt-3 w-full rounded-lg border border-black/10 bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
            >
                <option value="featured">Featured</option>
                <option value="newest">Newest</option>
                <option value="price_asc">Price: low to high</option>
                <option value="price_desc">Price: high to low</option>
                <option value="rating">Top rated</option>
            </select>
        </div>

        <div v-if="!lockedCategory">
            <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted">Category</p>
            <div class="mt-3 space-y-1.5">
                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink">
                    <input
                        v-model="form.category"
                        type="radio"
                        value=""
                        class="h-4 w-4 border-black/20 text-accent focus:ring-accent/30"
                    />
                    All products
                </label>
                <label
                    v-for="category in categories"
                    :key="category.id"
                    class="flex cursor-pointer items-center gap-2.5 text-sm text-ink"
                >
                    <input
                        v-model="form.category"
                        type="radio"
                        :value="category.slug"
                        class="h-4 w-4 border-black/20 text-accent focus:ring-accent/30"
                    />
                    <span class="flex-1">{{ category.name }}</span>
                    <span v-if="category.products_count !== undefined" class="text-xs text-muted">
                        {{ category.products_count }}
                    </span>
                </label>
            </div>
        </div>

        <div>
            <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted">Price</p>
            <form class="mt-3 flex items-center gap-2" @submit.prevent="apply">
                <input
                    v-model="form.min_price"
                    type="number"
                    min="0"
                    :placeholder="`${Math.floor(priceBounds.min)}`"
                    inputmode="numeric"
                    class="w-full rounded-lg border border-black/10 bg-white px-3 py-2 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                    aria-label="Minimum price"
                />
                <span class="text-muted">–</span>
                <input
                    v-model="form.max_price"
                    type="number"
                    min="0"
                    :placeholder="`${Math.ceil(priceBounds.max)}`"
                    inputmode="numeric"
                    class="w-full rounded-lg border border-black/10 bg-white px-3 py-2 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                    aria-label="Maximum price"
                />
                <button
                    type="submit"
                    class="rounded-lg border border-black/10 px-3 py-2 text-sm font-medium text-ink transition hover:bg-surface"
                >
                    Go
                </button>
            </form>
        </div>

        <div>
            <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted">Availability</p>
            <div class="mt-3 space-y-2">
                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink">
                    <input
                        v-model="form.in_stock"
                        type="checkbox"
                        class="h-4 w-4 rounded border-black/20 text-accent focus:ring-accent/30"
                    />
                    In stock only
                </label>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink">
                    <input
                        v-model="form.sale"
                        type="checkbox"
                        class="h-4 w-4 rounded border-black/20 text-accent focus:ring-accent/30"
                    />
                    On sale
                </label>
            </div>
        </div>

        <button
            v-if="hasActiveFilters()"
            type="button"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-muted transition hover:text-ink"
            @click="reset"
        >
            <X :size="15" />
            Clear filters
        </button>
    </div>
</template>
