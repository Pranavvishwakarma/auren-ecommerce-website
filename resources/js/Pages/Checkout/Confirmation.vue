<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Printer } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';

const props = defineProps({
    order: { type: Object, required: true },
});

const formatPrice = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: props.order.currency ?? 'USD',
        minimumFractionDigits: 2,
    }).format(Number(value ?? 0));

const formatAddress = (address) => {
    if (!address) {
        return '';
    }

    return [address.line1, address.line2, [address.city, address.state, address.postal_code].filter(Boolean).join(' '), address.country]
        .filter(Boolean)
        .join(', ');
};

const printReceipt = () => {
    window.print();
};
</script>

<template>
    <Head :title="`Order ${order.number}`" />

    <StorefrontLayout>
        <div class="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <CheckCircle2 :size="28" />
                </div>
                <h1 class="mt-6 text-3xl font-semibold tracking-tight text-ink">Thank you for your order</h1>
                <p class="mt-3 text-sm text-muted">
                    A confirmation has been sent to {{ order.customer_email }}. Your order number is
                    <span class="font-medium text-ink">{{ order.number }}</span>.
                </p>
            </div>

            <div class="mt-10 rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted">Order placed</p>
                        <p class="text-sm text-ink">{{ order.placed_at_human }}</p>
                    </div>
                    <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-ink">{{ order.status_label }}</span>
                    <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-muted">{{ order.payment_status_label }}</span>
                </div>

                <ul class="mt-6 divide-y divide-black/5 border-y border-black/5">
                    <li v-for="item in order.items" :key="item.id" class="flex items-center gap-4 py-4">
                        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-lg bg-white">
                            <img v-if="item.image" :src="item.image" :alt="item.product_name" class="h-full w-full object-cover" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-ink">{{ item.product_name }}</p>
                            <p class="text-xs text-muted">
                                Qty {{ item.quantity }}<span v-if="item.variant_label"> · {{ item.variant_label }}</span>
                            </p>
                        </div>
                        <span class="text-sm text-ink">{{ formatPrice(item.line_total) }}</span>
                    </li>
                </ul>

                <dl class="mt-6 space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">Subtotal</dt>
                        <dd class="text-ink">{{ formatPrice(order.subtotal) }}</dd>
                    </div>
                    <div v-if="order.discount_total > 0" class="flex items-center justify-between">
                        <dt class="text-muted">Discount</dt>
                        <dd class="text-emerald-600">−{{ formatPrice(order.discount_total) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">Shipping</dt>
                        <dd class="text-ink">{{ order.shipping_total > 0 ? formatPrice(order.shipping_total) : 'Free' }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">Tax</dt>
                        <dd class="text-ink">{{ formatPrice(order.tax_total) }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-t border-black/10 pt-3">
                        <dt class="text-sm font-medium text-ink">Total</dt>
                        <dd class="text-lg font-semibold text-ink">{{ formatPrice(order.grand_total) }}</dd>
                    </div>
                </dl>

                <div class="mt-8 grid gap-6 border-t border-black/10 pt-6 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted">Shipping to</p>
                        <p class="mt-1 text-sm text-ink">{{ order.shipping_address?.full_name }}</p>
                        <p class="text-sm text-muted">{{ formatAddress(order.shipping_address) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted">Delivery</p>
                        <p class="mt-1 text-sm text-ink">{{ order.delivery_label }}</p>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap gap-3">
                    <Link
                        :href="order.url"
                        class="rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                    >
                        View order
                    </Link>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg border border-black/10 px-5 py-2.5 text-sm font-medium text-ink transition hover:bg-white"
                        @click="printReceipt"
                    >
                        <Printer :size="16" />
                        Print receipt
                    </button>
                    <Link href="/shop" class="rounded-lg px-5 py-2.5 text-sm text-muted transition hover:text-ink">
                        Continue shopping
                    </Link>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
