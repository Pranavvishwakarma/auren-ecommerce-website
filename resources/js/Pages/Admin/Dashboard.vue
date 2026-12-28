<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowUpRight,
    Mail,
    Package,
    ShoppingCart,
    Star,
    TrendingUp,
    Users,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    revenueChart: {
        type: Array,
        default: () => [],
    },
    statusBreakdown: {
        type: Array,
        default: () => [],
    },
    topProducts: {
        type: Array,
        default: () => [],
    },
    recentOrders: {
        type: Array,
        default: () => [],
    },
    lowStockProducts: {
        type: Array,
        default: () => [],
    },
});

const currency = (value) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );

const compactCurrency = (value) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', notation: 'compact', maximumFractionDigits: 1 }).format(
        Number(value ?? 0),
    );

const metrics = computed(() => [
    { label: 'Recognised revenue', value: currency(props.stats.revenue), icon: TrendingUp, tone: 'text-emerald-600 bg-emerald-50' },
    { label: 'Total orders', value: props.stats.orders, icon: ShoppingCart, tone: 'text-blue-600 bg-blue-50' },
    { label: 'Customers', value: props.stats.customers, icon: Users, tone: 'text-indigo-600 bg-indigo-50' },
    { label: 'Products', value: props.stats.products, icon: Package, tone: 'text-amber-600 bg-amber-50' },
]);

const secondary = computed(() => [
    { label: 'Pending reviews', value: props.stats.pending_reviews, icon: Star, href: '/admin/reviews?status=pending' },
    { label: 'Subscribers', value: props.stats.subscribers, icon: Mail, href: '/admin/newsletter?status=subscribed' },
    { label: 'Low stock', value: props.stats.low_stock, icon: AlertTriangle, href: '/admin/products?status=active' },
]);

const chartMax = computed(() => Math.max(1, ...props.revenueChart.map((point) => Number(point.total))));

const barHeight = (total) => `${Math.max(2, (Number(total) / chartMax.value) * 100)}%`;

const statusTotal = computed(() => props.statusBreakdown.reduce((sum, item) => sum + Number(item.count), 0) || 1);
const statusWidth = (count) => `${(Number(count) / statusTotal.value) * 100}%`;

const statusTone = {
    pending: 'bg-amber-400',
    processing: 'bg-blue-400',
    shipped: 'bg-indigo-400',
    delivered: 'bg-emerald-400',
    cancelled: 'bg-red-400',
    refunded: 'bg-muted',
};

const badgeTone = {
    pending: 'bg-amber-50 text-amber-700',
    processing: 'bg-blue-50 text-blue-700',
    shipped: 'bg-indigo-50 text-indigo-700',
    delivered: 'bg-emerald-50 text-emerald-700',
    cancelled: 'bg-red-50 text-red-700',
    refunded: 'bg-surface text-muted',
};
</script>

<template>
    <Head title="Dashboard" />

    <AdminLayout title="Dashboard" subtitle="A snapshot of how AUREN is performing today.">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                v-for="metric in metrics"
                :key="metric.label"
                class="rounded-2xl border border-black/5 bg-white p-5"
            >
                <div class="flex items-center justify-between">
                    <p class="text-sm text-muted">{{ metric.label }}</p>
                    <span :class="['flex h-9 w-9 items-center justify-center rounded-full', metric.tone]">
                        <component :is="metric.icon" :size="18" />
                    </span>
                </div>
                <p class="mt-4 text-2xl font-semibold tracking-tight text-ink">{{ metric.value }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <Link
                v-for="item in secondary"
                :key="item.label"
                :href="item.href"
                class="flex items-center justify-between rounded-2xl border border-black/5 bg-white px-5 py-4 transition hover:border-black/10"
            >
                <div class="flex items-center gap-3">
                    <component :is="item.icon" :size="18" class="text-muted" />
                    <span class="text-sm text-muted">{{ item.label }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-lg font-semibold text-ink">{{ item.value }}</span>
                    <ArrowUpRight :size="16" class="text-muted" />
                </div>
            </Link>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-black/5 bg-white p-6 lg:col-span-2">
                <div>
                    <h2 class="text-sm font-semibold text-ink">Revenue · last 12 months</h2>
                    <p class="mt-1 text-xs text-muted">Recognised revenue from paid, fulfilled orders.</p>
                </div>

                <div class="mt-6 flex h-48 items-end gap-2">
                    <div
                        v-for="point in revenueChart"
                        :key="point.label"
                        class="group flex h-full flex-1 flex-col items-center justify-end gap-2"
                    >
                        <span class="text-[10px] font-medium text-muted opacity-0 transition group-hover:opacity-100">
                            {{ compactCurrency(point.total) }}
                        </span>
                        <div
                            class="w-full rounded-t-md bg-ink/85 transition group-hover:bg-accent"
                            :style="{ height: barHeight(point.total) }"
                            :title="`${point.label}: ${currency(point.total)}`"
                        />
                        <span class="text-[10px] text-muted">{{ point.label.split(' ')[0] }}</span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-black/5 bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Orders by status</h2>

                <ul class="mt-6 space-y-4">
                    <li v-for="item in statusBreakdown" :key="item.status">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-ink">{{ item.label }}</span>
                            <span class="font-medium text-muted">{{ item.count }}</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-surface">
                            <div :class="['h-full rounded-full', statusTone[item.status] ?? 'bg-ink']" :style="{ width: statusWidth(item.count) }" />
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-black/5 bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Best sellers</h2>

                <ul v-if="topProducts.length" class="mt-4 divide-y divide-black/5">
                    <li v-for="(product, index) in topProducts" :key="product.name" class="flex items-center gap-4 py-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-surface text-xs font-semibold text-muted">
                            {{ index + 1 }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-ink">{{ product.name }}</p>
                            <p class="text-xs text-muted">{{ product.sold }} sold</p>
                        </div>
                        <span class="text-sm font-medium text-ink">{{ currency(product.revenue) }}</span>
                    </li>
                </ul>

                <p v-else class="mt-4 text-sm text-muted">No sales recorded yet.</p>
            </div>

            <div class="rounded-2xl border border-black/5 bg-white p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink">Low stock</h2>
                    <Link href="/admin/products" class="text-xs font-medium text-accent hover:underline">Manage</Link>
                </div>

                <ul v-if="lowStockProducts.length" class="mt-4 divide-y divide-black/5">
                    <li v-for="product in lowStockProducts" :key="product.id" class="flex items-center gap-3 py-3">
                        <img
                            v-if="product.image"
                            :src="product.image"
                            :alt="product.name"
                            class="h-10 w-10 rounded-lg object-cover"
                        />
                        <div v-else class="h-10 w-10 rounded-lg bg-surface" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-ink">{{ product.name }}</p>
                            <p class="text-xs text-muted">{{ product.sku }}</p>
                        </div>
                        <span
                            :class="[
                                'rounded-full px-2.5 py-1 text-xs font-medium',
                                product.stock === 0 ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700',
                            ]"
                        >
                            {{ product.stock === 0 ? 'Out' : `${product.stock} left` }}
                        </span>
                    </li>
                </ul>

                <p v-else class="mt-4 text-sm text-muted">Every product is comfortably stocked.</p>
            </div>
        </div>

        <div class="mt-6 overflow-hidden rounded-2xl border border-black/5 bg-white">
            <div class="flex items-center justify-between border-b border-black/5 px-6 py-4">
                <h2 class="text-sm font-semibold text-ink">Recent orders</h2>
                <Link href="/admin/orders" class="text-xs font-medium text-accent hover:underline">View all</Link>
            </div>

            <div v-if="recentOrders.length" class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-6 py-3 font-medium">Order</th>
                            <th class="px-6 py-3 font-medium">Customer</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Total</th>
                            <th class="px-6 py-3 font-medium">Placed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        <tr v-for="order in recentOrders" :key="order.id" class="transition hover:bg-surface/60">
                            <td class="px-6 py-3">
                                <Link :href="order.url" class="font-medium text-ink transition hover:text-accent">
                                    {{ order.number }}
                                </Link>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ order.customer_name }}</td>
                            <td class="px-6 py-3">
                                <span :class="['rounded-full px-2.5 py-1 text-xs font-medium', badgeTone[order.status] ?? 'bg-surface text-ink']">
                                    {{ order.status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-3 font-medium text-ink">{{ currency(order.grand_total) }}</td>
                            <td class="px-6 py-3 text-muted">{{ order.placed_at_human }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p v-else class="px-6 py-10 text-center text-sm text-muted">No orders yet.</p>
        </div>
    </AdminLayout>
</template>
