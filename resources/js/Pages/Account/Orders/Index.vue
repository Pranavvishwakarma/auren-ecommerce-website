<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Package } from 'lucide-vue-next';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    orders: {
        type: Object,
        required: true,
    },
});

const formatPrice = (value) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );

const statusClass = (status) =>
    ({
        pending: 'bg-amber-50 text-amber-700',
        processing: 'bg-blue-50 text-blue-700',
        shipped: 'bg-indigo-50 text-indigo-700',
        delivered: 'bg-emerald-50 text-emerald-700',
        cancelled: 'bg-red-50 text-red-700',
        refunded: 'bg-surface text-muted',
    })[status] ?? 'bg-surface text-ink';
</script>

<template>
    <Head title="Your orders" />

    <AccountLayout title="Orders" subtitle="Every order you've placed with AUREN.">
        <div v-if="props.orders.data.length" class="space-y-4">
            <article
                v-for="order in props.orders.data"
                :key="order.id"
                class="rounded-2xl border border-black/5 p-5 transition hover:border-black/10"
            >
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link :href="order.url" class="text-sm font-semibold text-ink transition hover:text-accent">
                            {{ order.number }}
                        </Link>
                        <p class="mt-1 text-xs text-muted">
                            Placed {{ order.placed_at_human }} · {{ order.items_count }}
                            {{ order.items_count === 1 ? 'item' : 'items' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span :class="['rounded-full px-3 py-1 text-xs font-medium', statusClass(order.status)]">
                            {{ order.status_label }}
                        </span>
                        <span class="text-sm font-medium text-ink">{{ formatPrice(order.grand_total) }}</span>
                    </div>
                </div>

                <Link
                    :href="order.url"
                    class="mt-4 inline-flex text-sm text-accent transition hover:underline"
                >
                    View details
                </Link>
            </article>

            <div class="pt-4">
                <Pagination :links="props.orders.meta?.links ?? []" :meta="props.orders.meta ?? {}" />
            </div>
        </div>

        <EmptyState
            v-else
            title="No orders yet"
            message="Once you place an order it will show up here."
            :icon="Package"
        >
            <Link href="/shop" class="inline-flex rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night">
                Start shopping
            </Link>
        </EmptyState>
    </AccountLayout>
</template>
