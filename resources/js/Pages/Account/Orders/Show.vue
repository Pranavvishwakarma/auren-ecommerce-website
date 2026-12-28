<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, RotateCcw } from 'lucide-vue-next';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
});

const confirmingCancel = ref(false);
const processing = ref(false);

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

const cancelOrder = () => {
    processing.value = true;

    router.post(`/account/orders/${props.order.number}/cancel`, {}, {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            confirmingCancel.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Order ${order.number}`" />

    <AccountLayout :title="`Order ${order.number}`" :subtitle="`Placed ${order.placed_at_human}`">
        <Link href="/account/orders" class="inline-flex items-center gap-2 text-sm text-muted transition hover:text-ink">
            <ArrowLeft :size="16" />
            Back to orders
        </Link>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <span class="rounded-full bg-surface px-3 py-1 text-xs font-medium text-ink">{{ order.status_label }}</span>
            <span class="rounded-full bg-surface px-3 py-1 text-xs font-medium text-muted">{{ order.payment_status_label }}</span>
            <span v-if="order.coupon_code" class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                {{ order.coupon_code }}
            </span>
        </div>

        <div class="mt-6 rounded-2xl border border-black/5 p-6">
            <h2 class="text-sm font-medium text-ink">Items</h2>

            <ul class="mt-4 divide-y divide-black/5">
                <li v-for="item in order.items" :key="item.id" class="flex items-center gap-4 py-4">
                    <div class="h-14 w-14 shrink-0 overflow-hidden rounded-lg bg-surface">
                        <img v-if="item.image" :src="item.image" :alt="item.product_name" class="h-full w-full object-cover" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <Link v-if="item.url" :href="item.url" class="truncate text-sm font-medium text-ink transition hover:text-accent">
                            {{ item.product_name }}
                        </Link>
                        <p v-else class="truncate text-sm font-medium text-ink">{{ item.product_name }}</p>
                        <p class="text-xs text-muted">
                            Qty {{ item.quantity }}<span v-if="item.variant_label"> · {{ item.variant_label }}</span>
                            <span v-if="item.sku"> · SKU {{ item.sku }}</span>
                        </p>
                    </div>
                    <span class="text-sm text-ink">{{ formatPrice(item.line_total) }}</span>
                </li>
            </ul>

            <dl class="mt-4 space-y-3 border-t border-black/5 pt-4 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-muted">Subtotal</dt>
                    <dd class="text-ink">{{ formatPrice(order.subtotal) }}</dd>
                </div>
                <div v-if="order.discount_total > 0" class="flex items-center justify-between">
                    <dt class="text-muted">Discount</dt>
                    <dd class="text-emerald-600">−{{ formatPrice(order.discount_total) }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-muted">Shipping ({{ order.delivery_label }})</dt>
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
        </div>

        <div class="mt-6 grid gap-6 sm:grid-cols-2">
            <div class="rounded-2xl border border-black/5 p-6">
                <h2 class="text-sm font-medium text-ink">Shipping address</h2>
                <p class="mt-3 text-sm text-ink">{{ order.shipping_address?.full_name }}</p>
                <p class="text-sm text-muted">{{ formatAddress(order.shipping_address) }}</p>
                <p v-if="order.shipping_address?.phone" class="mt-1 text-sm text-muted">{{ order.shipping_address.phone }}</p>
            </div>

            <div class="rounded-2xl border border-black/5 p-6">
                <h2 class="text-sm font-medium text-ink">Contact</h2>
                <p class="mt-3 text-sm text-ink">{{ order.customer_name }}</p>
                <p class="text-sm text-muted">{{ order.customer_email }}</p>
                <p v-if="order.customer_phone" class="text-sm text-muted">{{ order.customer_phone }}</p>
                <p v-if="order.notes" class="mt-3 text-sm text-muted">Notes: {{ order.notes }}</p>
            </div>
        </div>

        <div v-if="order.is_cancellable" class="mt-6">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg border border-red-200 px-5 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50"
                @click="confirmingCancel = true"
            >
                <RotateCcw :size="16" />
                Cancel order
            </button>
        </div>

        <ConfirmationDialog
            :open="confirmingCancel"
            :processing="processing"
            title="Cancel this order?"
            message="Any reserved stock will be returned to inventory. This action cannot be undone."
            confirm-label="Cancel order"
            cancel-label="Keep order"
            @confirm="cancelOrder"
            @close="confirmingCancel = false"
        />
    </AccountLayout>
</template>
