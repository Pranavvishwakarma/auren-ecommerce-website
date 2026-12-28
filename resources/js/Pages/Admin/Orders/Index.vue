<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, ShoppingCart } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    orders: {
        type: Object,
        required: true,
    },
    statuses: {
        type: Array,
        default: () => [],
    },
    paymentStatuses: {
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
    status: props.filters.status ?? '',
    payment_status: props.filters.payment_status ?? '',
});

const currency = (value) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );

const statusTone = {
    pending: 'bg-amber-50 text-amber-700',
    processing: 'bg-blue-50 text-blue-700',
    shipped: 'bg-indigo-50 text-indigo-700',
    delivered: 'bg-emerald-50 text-emerald-700',
    cancelled: 'bg-red-50 text-red-700',
    refunded: 'bg-surface text-muted',
};

const paymentTone = {
    unpaid: 'bg-surface text-muted',
    pending: 'bg-amber-50 text-amber-700',
    paid: 'bg-emerald-50 text-emerald-700',
    failed: 'bg-red-50 text-red-700',
    refunded: 'bg-purple-50 text-purple-700',
};

const applyFilters = () => {
    router.get('/admin/orders', { ...filters }, { preserveState: true, replace: true, preserveScroll: true });
};

const resetFilters = () => {
    filters.search = '';
    filters.status = '';
    filters.payment_status = '';
    applyFilters();
};
</script>

<template>
    <Head title="Orders" />

    <AdminLayout title="Orders" subtitle="Track fulfilment, payments and delivery for every purchase.">
        <form class="mb-6 flex flex-wrap items-center gap-3" @submit.prevent="applyFilters">
            <div class="relative min-w-[240px] flex-1">
                <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input
                    v-model="filters.search"
                    type="search"
                    placeholder="Search order number, name or email"
                    class="w-full rounded-lg border border-black/10 bg-white py-2.5 pl-9 pr-3 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                />
            </div>

            <select
                v-model="filters.status"
                class="rounded-lg border border-black/10 bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-accent"
                @change="applyFilters"
            >
                <option value="">All statuses</option>
                <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>

            <select
                v-model="filters.payment_status"
                class="rounded-lg border border-black/10 bg-white px-3 py-2.5 text-sm text-ink outline-none transition focus:border-accent"
                @change="applyFilters"
            >
                <option value="">All payments</option>
                <option v-for="status in paymentStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>

            <button type="button" class="rounded-lg px-3 py-2.5 text-sm font-medium text-muted transition hover:text-ink" @click="resetFilters">
                Reset
            </button>
        </form>

        <div v-if="props.orders.data.length" class="overflow-hidden rounded-2xl border border-black/5 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-6 py-3 font-medium">Order</th>
                            <th class="px-6 py-3 font-medium">Customer</th>
                            <th class="px-6 py-3 font-medium">Items</th>
                            <th class="px-6 py-3 font-medium">Total</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Payment</th>
                            <th class="px-6 py-3 font-medium">Placed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        <tr v-for="order in props.orders.data" :key="order.id" class="transition hover:bg-surface/60">
                            <td class="px-6 py-3">
                                <Link :href="order.url" class="font-medium text-ink transition hover:text-accent">{{ order.number }}</Link>
                            </td>
                            <td class="px-6 py-3">
                                <p class="text-ink">{{ order.customer_name }}</p>
                                <p class="text-xs text-muted">{{ order.customer_email }}</p>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ order.items_count }}</td>
                            <td class="px-6 py-3 font-medium text-ink">{{ currency(order.grand_total) }}</td>
                            <td class="px-6 py-3">
                                <span :class="['rounded-full px-2.5 py-1 text-xs font-medium', statusTone[order.status] ?? 'bg-surface text-ink']">
                                    {{ order.status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
                                <span :class="['rounded-full px-2.5 py-1 text-xs font-medium', paymentTone[order.payment_status] ?? 'bg-surface text-ink']">
                                    {{ order.payment_status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ order.placed_at_human }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="No orders found" message="Try a different search or clear the filters." :icon="ShoppingCart" />

        <div class="mt-6">
            <Pagination :links="props.orders.meta?.links ?? []" :meta="props.orders.meta ?? {}" />
        </div>
    </AdminLayout>
</template>
