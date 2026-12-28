<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, Users } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    customers: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const filters = reactive({
    search: props.filters.search ?? '',
});

const currency = (value) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );

const applyFilters = () => {
    router.get('/admin/customers', { ...filters }, { preserveState: true, replace: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Customers" />

    <AdminLayout title="Customers" subtitle="Everyone who has created an AUREN account.">
        <form class="mb-6 flex flex-wrap items-center gap-3" @submit.prevent="applyFilters">
            <div class="relative min-w-[240px] flex-1">
                <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input
                    v-model="filters.search"
                    type="search"
                    placeholder="Search by name or email"
                    class="w-full rounded-lg border border-black/10 bg-white py-2.5 pl-9 pr-3 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                />
            </div>
            <button type="submit" class="rounded-lg bg-ink px-4 py-2.5 text-sm font-medium text-white transition hover:bg-night">
                Search
            </button>
        </form>

        <div v-if="props.customers.data.length" class="overflow-hidden rounded-2xl border border-black/5 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-6 py-3 font-medium">Customer</th>
                            <th class="px-6 py-3 font-medium">Orders</th>
                            <th class="px-6 py-3 font-medium">Spent</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Joined</th>
                            <th class="px-6 py-3 font-medium">Last login</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        <tr v-for="customer in props.customers.data" :key="customer.id" class="transition hover:bg-surface/60">
                            <td class="px-6 py-3">
                                <Link :href="customer.url" class="block font-medium text-ink transition hover:text-accent">{{ customer.name }}</Link>
                                <p class="text-xs text-muted">{{ customer.email }}</p>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ customer.orders_count }}</td>
                            <td class="px-6 py-3 font-medium text-ink">{{ currency(customer.total_spent) }}</td>
                            <td class="px-6 py-3">
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-1 text-xs font-medium',
                                        customer.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-surface text-muted',
                                    ]"
                                >
                                    {{ customer.status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ customer.created_at }}</td>
                            <td class="px-6 py-3 text-muted">{{ customer.last_login_at ? new Date(customer.last_login_at).toLocaleDateString() : 'Never' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="No customers found" message="Try a different search term." :icon="Users" />

        <div class="mt-6">
            <Pagination :links="props.customers.meta?.links ?? []" :meta="props.customers.meta ?? {}" />
        </div>
    </AdminLayout>
</template>
