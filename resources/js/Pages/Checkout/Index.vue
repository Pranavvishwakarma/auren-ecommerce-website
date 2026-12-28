<script setup>
import { computed, nextTick, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { AlertCircle, Check, Loader2, ShieldCheck, Tag, X } from 'lucide-vue-next';
import { loadStripe } from '@stripe/stripe-js';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import InputError from '@/Components/Form/InputError.vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    totalsByDelivery: { type: Object, default: () => ({}) },
    deliveryMethods: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    customer: { type: Object, default: () => ({}) },
    addresses: { type: Array, default: () => [] },
    currency: { type: String, default: 'USD' },
    stripeKey: { type: String, default: '' },
});

const steps = ['Customer', 'Shipping', 'Delivery', 'Payment', 'Review'];
const currentStep = ref(1);
const stepError = ref('');

const form = useForm({
    customer_name: props.customer.name ?? '',
    customer_email: props.customer.email ?? '',
    customer_phone: props.customer.phone ?? '',
    full_name: props.customer.name ?? '',
    phone: props.customer.phone ?? '',
    line1: '',
    line2: '',
    city: '',
    state: '',
    postal_code: '',
    country: 'United States',
    delivery_method: props.deliveryMethods[0]?.value ?? 'standard',
    payment_method: props.paymentMethods[0]?.value ?? 'cod',
    notes: '',
});

const couponForm = useForm({ code: '' });

// Stripe state
const stripeInstance = ref(null);
const embeddedCheckout = ref(null);
const stripeContainer = ref(null);
const stripeLoading = ref(false);
const stripeError = ref('');

const totals = computed(
    () =>
        props.totalsByDelivery[form.delivery_method] ?? {
            subtotal: 0,
            discount: 0,
            shipping: 0,
            tax: 0,
            grand_total: 0,
            coupon_code: null,
        },
);

const formatPrice = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: props.currency,
        minimumFractionDigits: 2,
    }).format(Number(value ?? 0));

const applyAddress = (address) => {
    form.full_name = address.full_name;
    form.phone = address.phone;
    form.line1 = address.line1;
    form.line2 = address.line2 ?? '';
    form.city = address.city;
    form.state = address.state ?? '';
    form.postal_code = address.postal_code;
    form.country = address.country;
};

const validateStep = () => {
    if (currentStep.value === 1) {
        if (!form.customer_name.trim() || !form.customer_email.trim()) {
            stepError.value = 'Please provide your name and email address.';

            return false;
        }

        return true;
    }

    if (currentStep.value === 2) {
        const required = ['full_name', 'phone', 'line1', 'city', 'postal_code', 'country'];

        if (required.some((field) => !String(form[field] ?? '').trim())) {
            stepError.value = 'Please complete all required address fields.';

            return false;
        }

        return true;
    }

    return true;
};

const mountStripeEmbeddedCheckout = async () => {
    stripeLoading.value = true;
    stripeError.value = '';

    try {
        if (!stripeInstance.value) {
            stripeInstance.value = await loadStripe(props.stripeKey);
        }

        const response = await window.axios.post('/checkout/stripe/session', form.data());

        embeddedCheckout.value = await stripeInstance.value.initEmbeddedCheckout({
            clientSecret: response.data.client_secret,
        });

        currentStep.value = 5;

        await nextTick();
        embeddedCheckout.value.mount(stripeContainer.value);
    } catch (error) {
        stripeError.value =
            error?.response?.data?.message ??
            error?.message ??
            'Something went wrong. Please try again.';

        const errors = error?.response?.data?.errors;

        if (errors) {
            const first = Object.values(errors)[0];
            stripeError.value = Array.isArray(first) ? first[0] : first;
        }
    } finally {
        stripeLoading.value = false;
    }
};

const retryStripeSession = async () => {
    embeddedCheckout.value?.destroy();
    embeddedCheckout.value = null;
    stripeError.value = '';
    await mountStripeEmbeddedCheckout();
};

const next = async () => {
    stepError.value = '';

    if (!validateStep()) {
        return;
    }

    if (currentStep.value === 4 && form.payment_method === 'card') {
        await mountStripeEmbeddedCheckout();

        return;
    }

    currentStep.value = Math.min(currentStep.value + 1, steps.length);
};

const back = () => {
    stepError.value = '';

    if (currentStep.value === 5 && form.payment_method === 'card') {
        embeddedCheckout.value?.destroy();
        embeddedCheckout.value = null;
        stripeError.value = '';
        currentStep.value = 4;

        return;
    }

    currentStep.value = Math.max(currentStep.value - 1, 1);
};

const goTo = (step) => {
    if (step <= currentStep.value) {
        if (step < 5 && currentStep.value === 5 && form.payment_method === 'card') {
            embeddedCheckout.value?.destroy();
            embeddedCheckout.value = null;
            stripeError.value = '';
        }

        currentStep.value = step;
    }
};

const submit = () => {
    form.post('/checkout');
};

const applyCoupon = () => {
    couponForm.post('/checkout/coupon', {
        preserveScroll: true,
        onSuccess: () => couponForm.reset(),
    });
};

const removeCoupon = () => {
    router.delete('/checkout/coupon', { preserveScroll: true });
};
</script>

<template>
    <Head title="Checkout" />

    <StorefrontLayout>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl">Checkout</h1>

            <ol class="mt-6 flex flex-wrap items-center gap-x-2 gap-y-2 text-sm sm:mt-8 sm:gap-x-3">
                <li v-for="(step, index) in steps" :key="step" class="flex items-center gap-3">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2"
                        :disabled="index + 1 > currentStep"
                        @click="goTo(index + 1)"
                    >
                        <span
                            :class="[
                                'flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold transition',
                                index + 1 < currentStep
                                    ? 'bg-ink text-white'
                                    : index + 1 === currentStep
                                      ? 'bg-accent text-white'
                                      : 'border border-black/10 text-muted',
                            ]"
                        >
                            <Check v-if="index + 1 < currentStep" :size="14" />
                            <template v-else>{{ index + 1 }}</template>
                        </span>
                        <span :class="index + 1 === currentStep ? 'font-medium text-ink' : 'text-muted'">{{ step }}</span>
                    </button>
                    <span v-if="index < steps.length - 1" class="h-px w-6 bg-black/10" />
                </li>
            </ol>

            <div class="mt-8 grid gap-8 sm:mt-10 lg:grid-cols-[1fr_360px] lg:gap-12">
                <form class="min-w-0 lg:order-1" @submit.prevent="submit">
                    <div
                        v-if="stepError"
                        class="mb-6 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                    >
                        <AlertCircle :size="18" class="mt-0.5 shrink-0" />
                        <span>{{ stepError }}</span>
                    </div>

                    <section v-show="currentStep === 1" class="rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                        <h2 class="text-lg font-semibold text-ink">Customer details</h2>
                        <p class="mt-1 text-sm text-muted">We'll send your receipt and updates here.</p>

                        <div class="mt-6 grid gap-5 sm:grid-cols-2">
                            <TextInput v-model="form.customer_name" name="customer_name" label="Full name" autocomplete="name" />
                            <TextInput v-model="form.customer_email" name="customer_email" label="Email" type="email" autocomplete="email" />
                            <TextInput v-model="form.customer_phone" name="customer_phone" label="Phone (optional)" autocomplete="tel" />
                        </div>

                        <InputError :message="form.errors.customer_name || form.errors.customer_email || form.errors.customer_phone" />
                    </section>

                    <section v-show="currentStep === 2" class="rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                        <h2 class="text-lg font-semibold text-ink">Shipping address</h2>
                        <p class="mt-1 text-sm text-muted">Where should we deliver your order?</p>

                        <div v-if="addresses.length" class="mt-6">
                            <p class="text-xs font-medium uppercase tracking-wide text-muted">Saved addresses</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <button
                                    v-for="address in addresses"
                                    :key="address.id"
                                    type="button"
                                    class="rounded-xl border border-black/10 bg-white p-4 text-left text-sm transition hover:border-accent"
                                    @click="applyAddress(address)"
                                >
                                    <span class="block font-medium text-ink">{{ address.full_name }}</span>
                                    <span class="mt-1 block text-muted">{{ address.formatted }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="mt-6 grid gap-5 sm:grid-cols-2">
                            <TextInput v-model="form.full_name" name="full_name" label="Recipient" autocomplete="name" />
                            <TextInput v-model="form.phone" name="phone" label="Phone" autocomplete="tel" />
                            <div class="sm:col-span-2">
                                <TextInput v-model="form.line1" name="line1" label="Address line 1" autocomplete="address-line1" />
                            </div>
                            <div class="sm:col-span-2">
                                <TextInput v-model="form.line2" name="line2" label="Address line 2 (optional)" autocomplete="address-line2" />
                            </div>
                            <TextInput v-model="form.city" name="city" label="City" autocomplete="address-level2" />
                            <TextInput v-model="form.state" name="state" label="State / Region (optional)" autocomplete="address-level1" />
                            <TextInput v-model="form.postal_code" name="postal_code" label="Postal code" autocomplete="postal-code" />
                            <TextInput v-model="form.country" name="country" label="Country" autocomplete="country-name" />
                        </div>

                        <InputError :message="form.errors.full_name || form.errors.phone || form.errors.line1 || form.errors.city || form.errors.postal_code || form.errors.country" />
                    </section>

                    <section v-show="currentStep === 3" class="rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                        <h2 class="text-lg font-semibold text-ink">Delivery method</h2>
                        <p class="mt-1 text-sm text-muted">Choose how quickly you'd like to receive your order.</p>

                        <div class="mt-6 space-y-3">
                            <label
                                v-for="method in deliveryMethods"
                                :key="method.value"
                                :class="[
                                    'flex cursor-pointer items-center justify-between rounded-xl border bg-white px-5 py-4 transition',
                                    form.delivery_method === method.value ? 'border-accent ring-2 ring-accent/20' : 'border-black/10',
                                ]"
                            >
                                <span class="flex items-center gap-3">
                                    <input v-model="form.delivery_method" type="radio" :value="method.value" class="text-accent" />
                                    <span class="text-sm font-medium text-ink">{{ method.label }}</span>
                                </span>
                                <span class="text-sm text-muted">{{ method.fee > 0 ? formatPrice(method.fee) : 'Free' }}</span>
                            </label>
                        </div>
                    </section>

                    <section v-show="currentStep === 4" class="rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                        <h2 class="text-lg font-semibold text-ink">Payment</h2>
                        <p class="mt-1 text-sm text-muted">All transactions are secured and encrypted.</p>

                        <div class="mt-6 space-y-3">
                            <label
                                v-for="method in paymentMethods"
                                :key="method.value"
                                :class="[
                                    'flex cursor-pointer items-center gap-3 rounded-xl border bg-white px-5 py-4 transition',
                                    form.payment_method === method.value ? 'border-accent ring-2 ring-accent/20' : 'border-black/10',
                                ]"
                            >
                                <input v-model="form.payment_method" type="radio" :value="method.value" class="text-accent" />
                                <span class="text-sm font-medium text-ink">{{ method.label }}</span>
                            </label>
                        </div>

                        <div v-if="form.payment_method === 'card'" class="mt-5 rounded-xl border border-black/5 bg-white p-5">
                            <div class="flex items-center gap-2 text-xs text-muted">
                                <ShieldCheck :size="14" />
                                <span>All payments are encrypted and processed securely by Stripe.</span>
                            </div>
                            <p class="mt-3 text-sm text-muted">Your payment details will be collected in the next step.</p>
                        </div>

                        <div class="mt-6">
                            <label for="notes" class="block text-sm font-medium text-ink">Order notes (optional)</label>
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="3"
                                class="mt-2 block w-full rounded-lg border border-black/10 bg-white px-4 py-3 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                                placeholder="Delivery instructions, gift message, etc."
                            />
                        </div>
                    </section>

                    <section v-show="currentStep === 5" class="space-y-6">
                        <template v-if="form.payment_method === 'card'">
                            <div
                                v-if="stripeLoading"
                                class="flex items-center justify-center rounded-2xl border border-black/5 bg-surface p-12"
                            >
                                <Loader2 :size="24" class="animate-spin text-muted" />
                                <span class="ml-3 text-sm text-muted">Preparing your payment…</span>
                            </div>

                            <div
                                v-else-if="stripeError"
                                class="rounded-2xl border border-red-200 bg-red-50 p-6 text-sm text-red-700"
                            >
                                {{ stripeError }}
                                <button
                                    type="button"
                                    class="mt-3 block font-medium underline"
                                    @click="retryStripeSession"
                                >
                                    Try again
                                </button>
                            </div>

                            <div
                                v-else
                                ref="stripeContainer"
                                class="min-h-[300px] overflow-hidden rounded-2xl border border-black/5 bg-surface"
                            />
                        </template>

                        <template v-else>
                            <div class="rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                                <h2 class="text-lg font-semibold text-ink">Review your order</h2>

                                <dl class="mt-6 space-y-4 text-sm">
                                    <div>
                                        <dt class="text-muted">Customer</dt>
                                        <dd class="text-ink">{{ form.customer_name }} · {{ form.customer_email }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted">Ship to</dt>
                                        <dd class="text-ink">
                                            {{ form.full_name }}, {{ form.line1 }}<span v-if="form.line2">, {{ form.line2 }}</span>,
                                            {{ form.city }} {{ form.postal_code }}, {{ form.country }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted">Delivery</dt>
                                        <dd class="text-ink">
                                            {{ deliveryMethods.find((m) => m.value === form.delivery_method)?.label }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted">Payment</dt>
                                        <dd class="text-ink">
                                            {{ paymentMethods.find((m) => m.value === form.payment_method)?.label }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <ul class="divide-y divide-black/5 rounded-2xl border border-black/5">
                                <li v-for="item in items" :key="item.id" class="flex items-center gap-4 p-4">
                                    <div class="h-14 w-14 shrink-0 overflow-hidden rounded-lg bg-surface">
                                        <img v-if="item.image" :src="item.image" :alt="item.name" class="h-full w-full object-cover" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-ink">{{ item.name }}</p>
                                        <p class="text-xs text-muted">
                                            Qty {{ item.quantity }}<span v-if="item.variant_label"> · {{ item.variant_label }}</span>
                                        </p>
                                    </div>
                                    <span class="text-sm text-ink">{{ formatPrice(item.line_total) }}</span>
                                </li>
                            </ul>
                        </template>
                    </section>

                    <div class="mt-8 flex items-center justify-between gap-4">
                        <button
                            v-if="currentStep > 1"
                            type="button"
                            class="text-sm font-medium text-muted transition hover:text-ink"
                            @click="back"
                        >
                            Back
                        </button>
                        <span v-else />

                        <button
                            v-if="currentStep < steps.length"
                            type="button"
                            :disabled="stripeLoading"
                            class="inline-flex items-center gap-2 rounded-lg bg-ink px-6 py-3 text-sm font-medium text-white transition hover:bg-night disabled:opacity-60"
                            @click="next"
                        >
                            <Loader2 v-if="stripeLoading && currentStep === 4" :size="16" class="animate-spin" />
                            Continue
                        </button>

                        <button
                            v-else-if="form.payment_method !== 'card'"
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-lg bg-ink px-6 py-3 text-sm font-medium text-white transition hover:bg-night disabled:opacity-60"
                        >
                            <Loader2 v-if="form.processing" :size="16" class="animate-spin" />
                            Place order
                        </button>

                        <span v-else />
                    </div>
                </form>

                <aside class="lg:order-2 lg:sticky lg:top-28 lg:self-start">
                    <div class="rounded-2xl border border-black/5 bg-surface p-6">
                        <h2 class="text-sm font-medium text-ink">Order summary</h2>

                        <ul class="mt-4 space-y-3 border-b border-black/10 pb-4">
                            <li v-for="item in items" :key="item.id" class="flex items-start justify-between gap-3 text-sm">
                                <span class="text-muted">
                                    {{ item.name }}
                                    <span class="text-muted/70">× {{ item.quantity }}</span>
                                </span>
                                <span class="shrink-0 text-ink">{{ formatPrice(item.line_total) }}</span>
                            </li>
                        </ul>

                        <div class="mt-4">
                            <div v-if="totals.coupon_code" class="flex items-center justify-between rounded-lg border border-black/10 bg-white px-3 py-2 text-sm">
                                <span class="inline-flex items-center gap-2 text-ink">
                                    <Tag :size="14" class="text-accent" />
                                    {{ totals.coupon_code }}
                                </span>
                                <button type="button" class="text-muted transition hover:text-ink" aria-label="Remove coupon" @click="removeCoupon">
                                    <X :size="14" />
                                </button>
                            </div>

                            <form v-else class="mt-1 flex gap-2" @submit.prevent="applyCoupon">
                                <input
                                    v-model="couponForm.code"
                                    type="text"
                                    placeholder="Promo code"
                                    class="min-w-0 flex-1 rounded-lg border border-black/10 bg-white px-3 py-2 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                                />
                                <button
                                    type="submit"
                                    :disabled="couponForm.processing"
                                    class="rounded-lg border border-black/10 bg-white px-4 py-2 text-sm font-medium text-ink transition hover:bg-surface disabled:opacity-60"
                                >
                                    Apply
                                </button>
                            </form>

                            <InputError :message="couponForm.errors.code" />
                        </div>

                        <dl class="mt-5 space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">Subtotal</dt>
                                <dd class="text-ink">{{ formatPrice(totals.subtotal) }}</dd>
                            </div>
                            <div v-if="totals.discount > 0" class="flex items-center justify-between">
                                <dt class="text-muted">Discount</dt>
                                <dd class="text-emerald-600">−{{ formatPrice(totals.discount) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">Shipping</dt>
                                <dd class="text-ink">{{ totals.shipping > 0 ? formatPrice(totals.shipping) : 'Free' }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">Tax</dt>
                                <dd class="text-ink">{{ formatPrice(totals.tax) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 flex items-center justify-between border-t border-black/10 pt-5">
                            <span class="text-sm font-medium text-ink">Total</span>
                            <span class="text-lg font-semibold text-ink">{{ formatPrice(totals.grand_total) }}</span>
                        </div>

                        <InputError :message="form.errors.cart" class="mt-4" />

                        <Link href="/cart" class="mt-4 block text-center text-sm text-muted transition hover:text-ink">
                            Back to bag
                        </Link>
                    </div>
                </aside>
            </div>
        </div>
    </StorefrontLayout>
</template>
