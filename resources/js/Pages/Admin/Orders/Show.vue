<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, MapPin, Truck, User } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';
import InputError from '@/Components/Form/InputError.vue';

const props = defineProps({
    order: {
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

const form = useForm({
    status: props.order.status,
    payment_status: props.order.payment_status,
    notes: props.order.notes ?? '',
});

const fieldClass =
    'mt-2 block w-full rounded-lg border border-black/10 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20';

const addressLines = (address) => {
    if (!address) {
        return [];
    }

    return [
        address.full_name ?? address.label ?? null,
        address.line1 ?? null,
        address.line2 ?? null,
        [address.city, address.state, address.postal_code].filter(Boolean).join(' '),
        address.country ?? null,
        address.phone ?? null,
    ].filter((line) => line && String(line).trim() !== '');
};

const shippingLines = computed(() => addressLines(props.order.shipping_address));
const billingLines = computed(() => addressLines(props.order.billing_address));

const submit = () => {
    form.patch(`/admin/orders/${props.order.number}`, { preserveScroll: true });
};
</script>

<template>
    <Head :title="`Order ${order.number}`" />

    <AdminLayout :title="`Order ${order.number}`">
        <div class="mb-6">
            <Link href="/admin/orders" class="inline-flex items-center gap-2 text-sm text-muted transition hover:text-ink">
                <ArrowLeft :size="15" />
                Back to orders
            </Link>
        </div>

        <div class="mb-6 flex flex-wrap items-center gap-3">
            <span :class="['rounded-full px-3 py-1 text-xs font-medium', statusTone[order.status] ?? 'bg-surface text-ink']">
                {{ order.status_label }}
            </span>
            <span class="rounded-full bg-surface px-3 py-1 text-xs font-medium text-ink">{{ order.payment_status_label }}</span>
            <span class="text-sm text-muted">Placed {{ order.placed_at_human }}</span>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="overflow-hidden rounded-2xl border border-black/5 bg-white">
                    <h2 class="border-b border-black/5 px-6 py-4 text-sm font-semibold text-ink">Items</h2>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left text-sm">
                            <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-6 py-3 font-medium">Product</th>
                                    <th class="px-6 py-3 font-medium">SKU</th>
                                    <th class="px-6 py-3 font-medium">Unit</th>
                                    <th class="px-6 py-3 font-medium">Qty</th>
                                    <th class="px-6 py-3 text-right font-medium">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/5">
                                <tr v-for="item in order.items" :key="item.id">
                                    <td class="px-6 py-3">
                                        <div class="flex items-center gap-3">
                                            <img v-if="item.image" :src="item.image" :alt="item.product_name" class="h-10 w-10 rounded-lg object-cover" />
                                            <div v-else class="h-10 w-10 rounded-lg bg-surface" />
                                            <div>
                                                <p class="font-medium text-ink">{{ item.product_name }}</p>
                                                <p v-if="item.variant_label" class="text-xs text-muted">{{ item.variant_label }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-3 text-muted">{{ item.sku }}</td>
                                    <td class="px-6 py-3 text-muted">{{ currency(item.unit_price) }}</td>
                                    <td class="px-6 py-3 text-muted">{{ item.quantity }}</td>
                                    <td class="px-6 py-3 text-right font-medium text-ink">{{ currency(item.line_total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Update order</h2>

                    <form class="mt-5 space-y-4" @submit.prevent="submit">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="status" class="block text-sm font-medium text-ink">Fulfilment status</label>
                                <select id="status" v-model="form.status" :class="fieldClass">
                                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                                </select>
                                <InputError :message="form.errors.status" />
                            </div>

                            <div>
                                <label for="payment_status" class="block text-sm font-medium text-ink">Payment status</label>
                                <select id="payment_status" v-model="form.payment_status" :class="fieldClass">
                                    <option v-for="status in paymentStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                                </select>
                                <InputError :message="form.errors.payment_status" />
                            </div>
                        </div>

                        <div>
                            <label for="notes" class="block text-sm font-medium text-ink">Internal notes</label>
                            <textarea id="notes" v-model="form.notes" rows="3" :class="fieldClass" />
                            <InputError :message="form.errors.notes" />
                        </div>

                        <div class="max-w-xs">
                            <PrimaryButton :loading="form.processing">Save changes</PrimaryButton>
                        </div>
                    </form>
                </section>
            </div>

            <div class="space-y-6">
                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Summary</h2>

                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="text-ink">{{ currency(order.subtotal) }}</dd>
                        </div>
                        <div v-if="order.discount_total" class="flex items-center justify-between">
                            <dt class="text-muted">
                                Discount
                                <span v-if="order.coupon_code" class="text-xs">({{ order.coupon_code }})</span>
                            </dt>
                            <dd class="text-emerald-600">-{{ currency(order.discount_total) }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-muted">Shipping</dt>
                            <dd class="text-ink">{{ currency(order.shipping_total) }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-muted">Tax</dt>
                            <dd class="text-ink">{{ currency(order.tax_total) }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-black/5 pt-3 text-base font-semibold">
                            <dt class="text-ink">Total</dt>
                            <dd class="text-ink">{{ currency(order.grand_total) }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <div class="flex items-center gap-2 text-sm font-semibold text-ink">
                        <User :size="16" class="text-muted" />
                        Customer
                    </div>
                    <p class="mt-3 text-sm text-ink">{{ order.customer_name }}</p>
                    <p class="text-sm text-muted">{{ order.customer_email }}</p>
                    <p v-if="order.customer_phone" class="text-sm text-muted">{{ order.customer_phone }}</p>
                </section>

                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <div class="flex items-center gap-2 text-sm font-semibold text-ink">
                        <MapPin :size="16" class="text-muted" />
                        Shipping address
                    </div>
                    <address class="mt-3 space-y-0.5 text-sm not-italic text-muted">
                        <p v-for="(line, index) in shippingLines" :key="index">{{ line }}</p>
                    </address>
                </section>

                <section class="rounded-2xl border border-black/5 bg-white p-6">
                    <div class="flex items-center gap-2 text-sm font-semibold text-ink">
                        <Truck :size="16" class="text-muted" />
                        Delivery
                    </div>
                    <p class="mt-3 text-sm capitalize text-muted">{{ order.delivery_method }}</p>
                </section>

                <section v-if="billingLines.length" class="rounded-2xl border border-black/5 bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Billing address</h2>
                    <address class="mt-3 space-y-0.5 text-sm not-italic text-muted">
                        <p v-for="(line, index) in billingLines" :key="index">{{ line }}</p>
                    </address>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
