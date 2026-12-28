<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Heart, MapPin, Package, Receipt } from 'lucide-vue-next';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({ orders: 0, spent: 0, addresses: 0, wishlist: 0 }),
    },
    recentOrders: {
        type: Array,
        default: () => [],
    },
});

const formatPrice = (value) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );

const cards = [
    { key: 'orders', label: 'Orders placed', icon: Package },
    { key: 'spent', label: 'Lifetime spend', icon: Receipt, money: true },
    { key: 'addresses', label: 'Saved addresses', icon: MapPin },
    { key: 'wishlist', label: 'Wishlist items', icon: Heart },
];
</script>

<template>
    <Head title="Your account" />

    <AccountLayout title="Welcome back" subtitle="Track your orders, manage addresses and keep your details up to date.">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-for="card in cards" :key="card.key" class="rounded-2xl border border-black/5 bg-surface p-5">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted">{{ card.label }}</p>
                    <component :is="card.icon" :size="18" class="text-muted" />
                </div>
                <p class="mt-3 text-2xl font-semibold text-ink">
                    {{ card.money ? formatPrice(props.stats[card.key]) : (props.stats[card.key] ?? 0) }}
                </p>
            </div>
        </div>

        <section class="mt-10">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-ink">Recent orders</h2>
                <Link href="/account/orders" class="text-sm text-accent transition hover:underline">View all</Link>
            </div>

            <ul v-if="recentOrders.length" class="mt-5 divide-y divide-black/5 rounded-2xl border border-black/5">
                <li v-for="order in recentOrders" :key="order.id" class="flex flex-wrap items-center gap-4 p-5">
                    <div class="min-w-0 flex-1">
                        <Link :href="order.url" class="text-sm font-medium text-ink transition hover:text-accent">
                            {{ order.number }}
                        </Link>
                        <p class="mt-1 text-xs text-muted">
                            {{ order.placed_at_human }} · {{ order.items_count }} {{ order.items_count === 1 ? 'item' : 'items' }}
                        </p>
                    </div>
                    <span class="rounded-full bg-surface px-3 py-1 text-xs font-medium text-ink">{{ order.status_label }}</span>
                    <span class="text-sm font-medium text-ink">{{ formatPrice(order.grand_total) }}</span>
                </li>
            </ul>

            <div v-else class="mt-5">
                <EmptyState
                    title="No orders yet"
                    message="When you place your first order it will appear here."
                    :icon="Package"
                >
                    <Link href="/shop" class="inline-flex rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night">
                        Start shopping
                    </Link>
                </EmptyState>
            </div>
        </section>
    </AccountLayout>
</template>
