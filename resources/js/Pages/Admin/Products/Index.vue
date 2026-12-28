<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Package, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';

const props = defineProps({
    products: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const filters = reactive({
    search: props.filters.search ?? '',
    category: props.filters.category ?? '',
    status: props.filters.status ?? '',
});

const currency = (value) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );

const applyFilters = () => {
    router.get('/admin/products', { ...filters }, { preserveState: true, replace: true, preserveScroll: true });
};

const resetFilters = () => {
    filters.search = '';
    filters.category = '';
    filters.status = '';
    applyFilters();
};

const confirming = ref(null);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    router.delete(`/admin/products/${confirming.value.slug}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirming.value = null;
        },
    });
};
</script>

<template>
    <Head title="Products" />

    <AdminLayout title="Products" subtitle="Manage everything you sell — pricing, stock and visibility.">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <form class="flex flex-1 flex-wrap items-center gap-3" @submit.prevent="applyFilters">
                <div class="relative min-w-[220px] flex-1">
                    <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                    <input
                        v-model="filters.search"
                        type="search"
                        placeholder="Search by name or SKU"
                        class="w-full rounded-lg border border-black/10 bg-white py-2.5 pl-9 pr-3 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                    />
                </div>

                <select
                    v-model="filters.category"
                    class="rounded-lg border border-black/10 bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-accent"
                    @change="applyFilters"
                >
                    <option value="">All categories</option>
                    <option v-for="category in categories" :key="category.id" :value="category.slug">
                        {{ category.name }}
                    </option>
                </select>

                <select
                    v-model="filters.status"
                    class="rounded-lg border border-black/10 bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-accent"
                    @change="applyFilters"
                >
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>

                <button
                    type="button"
                    class="rounded-lg px-3 py-2.5 text-sm font-medium text-muted transition hover:text-ink"
                    @click="resetFilters"
                >
                    Reset
                </button>
            </form>

            <Link
                href="/admin/products/create"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-4 py-2.5 text-sm font-medium text-white transition hover:bg-night"
            >
                <Plus :size="16" />
                New product
            </Link>
        </div>

        <div v-if="props.products.data.length" class="overflow-hidden rounded-2xl border border-black/5 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-left text-sm">
                    <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-6 py-3 font-medium">Product</th>
                            <th class="px-6 py-3 font-medium">Category</th>
                            <th class="px-6 py-3 font-medium">Price</th>
                            <th class="px-6 py-3 font-medium">Stock</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        <tr v-for="product in props.products.data" :key="product.id" class="transition hover:bg-surface/60">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="product.image"
                                        :src="product.image"
                                        :alt="product.name"
                                        class="h-11 w-11 rounded-lg object-cover"
                                    />
                                    <div v-else class="h-11 w-11 rounded-lg bg-surface" />
                                    <div class="min-w-0">
                                        <Link :href="product.edit_url" class="block truncate font-medium text-ink transition hover:text-accent">
                                            {{ product.name }}
                                        </Link>
                                        <p class="text-xs text-muted">{{ product.sku }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ product.category?.name ?? '—' }}</td>
                            <td class="px-6 py-3">
                                <span class="font-medium text-ink">{{ currency(product.price) }}</span>
                                <span v-if="product.compare_at_price" class="ml-2 text-xs text-muted line-through">
                                    {{ currency(product.compare_at_price) }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-1 text-xs font-medium',
                                        product.stock === 0 ? 'bg-red-50 text-red-700' : product.is_low_stock ? 'bg-amber-50 text-amber-700' : 'bg-surface text-ink',
                                    ]"
                                >
                                    {{ product.stock === 0 ? 'Out of stock' : product.stock }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-1 text-xs font-medium',
                                        product.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-surface text-muted',
                                    ]"
                                >
                                    {{ product.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <Link
                                        :href="product.edit_url"
                                        class="rounded-lg p-2 text-muted transition hover:bg-surface hover:text-ink"
                                        aria-label="Edit product"
                                    >
                                        <Pencil :size="16" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded-lg p-2 text-muted transition hover:bg-red-50 hover:text-red-600"
                                        aria-label="Delete product"
                                        @click="confirming = product"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState
            v-else
            title="No products found"
            message="Adjust your filters or add your first product to the catalogue."
            :icon="Package"
        >
            <Link
                href="/admin/products/create"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
            >
                <Plus :size="16" />
                New product
            </Link>
        </EmptyState>

        <div class="mt-6">
            <Pagination :links="props.products.meta?.links ?? []" :meta="props.products.meta ?? {}" />
        </div>

        <ConfirmationDialog
            :open="confirming !== null"
            title="Delete product"
            :message="confirming ? `Delete “${confirming.name}”? This cannot be undone.` : ''"
            confirm-label="Delete"
            :processing="deleting"
            @confirm="confirmDelete"
            @close="confirming = null"
        />
    </AdminLayout>
</template>
