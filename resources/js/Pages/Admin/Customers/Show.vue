<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Mail, MapPin, Phone, ShoppingCart } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    customer: {
        type: Object,
        required: true,
    },
    orders: {
        type: Array,
        default: () => [],
    },
    addresses: {
        type: Array,
        default: () => [],
    },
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
</script>

<template>
    <Head :title="customer.name" />

    <AdminLayout :title="customer.name">
        <div class="mb-6">
            <Link href="/admin/customers" class="inline-flex items-center gap-2 text-sm text-muted transition hover:text-ink">
                <ArrowLeft :size="15" />
                Back to customers
            </Link>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-black/5 bg-white p-5">
                        <p class="text-sm text-muted">Orders</p>
                        <p class="mt-2 text-2xl font-semibold text-ink">{{ customer.orders_count }}</p>
                    </div>
                    <div class="rounded-2xl border border-black/5 bg-white p-5">
                        <p class="text-sm text-muted">Lifetime spend</p>
                        <p class="mt-2 text-2xl font-semibold text-ink">{{ currency(customer.total_spent) }}</p>
                    </div>
                    <div class="rounded-2xl border border-black/5 bg-white p-5">
                        <p class="text-sm text-muted">Status</p>
                        <p class="mt-2 text-lg font-semibold text-ink">{{ customer.status_label }}</p>
                    </div>
                </div>

                <section class="overflow-hidden rounded-2xl border border-black/5 bg-white">
                    <div class="flex items-center justify-between border-b border-black/5 px-6 py-4">
                        <h2 class="text-sm font-semibold text-ink">Recent orders</h2>
                        <ShoppingCart :size="16" class="text-muted" />
                    </div>

                    <div v-if="orders.length" class="overflow-x-auto">
                        <table class="w-full min-w-[560px] text-left text-sm">
                            <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-6 py-3 font-medium">Order</th>
                                    <th class="px-6 py-3 font-medium">Status</th>
                                    <th class="px-6 py-3 font-medium">Total</th>
                                    <th class="px-6 py-3 font-medium">Placed</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/5">
                                <tr v-for="order in orders" :key="order.id" class="transition hover:bg-surface/60">
                                    <td class="px-6 py-3">
                                        <Link :href="order.url" class="font-medium text-ink transition hover:text-accent">{{ order.number }}</Link>
                                    </td>
                                    <td class="px-6 py-3">
                                        <span :class="['rounded-full px-2.5 py-1 text-xs font-medium', statusTone[order.status] ?? 'bg-surface text-ink']">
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
                </section>
            </div>

            <div class="space-y-6">
                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Contact</h2>

                    <ul class="mt-4 space-y-3 text-sm">
                        <li class="flex items-center gap-3 text-muted">
                            <Mail :size="16" />
                            <span class="text-ink">{{ customer.email }}</span>
                        </li>
                        <li v-if="customer.phone" class="flex items-center gap-3 text-muted">
                            <Phone :size="16" />
                            <span class="text-ink">{{ customer.phone }}</span>
                        </li>
                        <li class="text-xs text-muted">Joined {{ customer.created_at }}</li>
                        <li class="text-xs text-muted">
                            Last login {{ customer.last_login_at ? new Date(customer.last_login_at).toLocaleString() : 'Never' }}
                        </li>
                    </ul>
                </section>

                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <div class="flex items-center gap-2 text-sm font-semibold text-ink">
                        <MapPin :size="16" class="text-muted" />
                        Addresses
                    </div>

                    <ul v-if="addresses.length" class="mt-4 space-y-4">
                        <li v-for="address in addresses" :key="address.id" class="rounded-lg border border-black/5 p-4 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-ink">{{ address.label ?? 'Address' }}</span>
                                <span v-if="address.is_default_shipping" class="rounded-full bg-surface px-2 py-0.5 text-xs text-muted">Default</span>
                            </div>
                            <p class="mt-1 text-muted">{{ address.formatted }}</p>
                        </li>
                    </ul>

                    <p v-else class="mt-4 text-sm text-muted">No saved addresses.</p>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
