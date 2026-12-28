<script setup>
import { onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Clock, Loader2, XCircle } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';

const props = defineProps({
    sessionId: { type: String, required: true },
    stripeKey: { type: String, required: true },
});

const state = ref('loading'); // loading | paid | processing | error
const orderNumber = ref('');
const errorMessage = ref('');

onMounted(async () => {
    if (!props.sessionId) {
        state.value = 'error';
        errorMessage.value = 'No session ID found. Please contact support.';

        return;
    }

    try {
        const response = await window.axios.get(`/checkout/stripe/session/${props.sessionId}`);
        const { status, payment_status, order_number } = response.data;

        orderNumber.value = order_number ?? '';

        if (status === 'complete' && payment_status === 'paid') {
            state.value = 'paid';
        } else if (status === 'complete' && payment_status === 'unpaid') {
            state.value = 'processing';
        } else {
            state.value = 'error';
            errorMessage.value = 'Your payment could not be confirmed. Please try again or contact support.';
        }
    } catch (error) {
        state.value = 'error';
        errorMessage.value =
            error?.response?.data?.message ??
            'Unable to verify your payment status. Please contact support.';
    }
});
</script>

<template>
    <Head title="Payment Result" />

    <StorefrontLayout>
        <div class="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">
            <!-- Loading -->
            <div v-if="state === 'loading'" class="flex flex-col items-center justify-center py-20 text-center">
                <Loader2 :size="40" class="animate-spin text-muted" />
                <p class="mt-4 text-sm text-muted">Verifying your payment…</p>
            </div>

            <!-- Paid -->
            <div v-else-if="state === 'paid'" class="text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <CheckCircle2 :size="28" />
                </div>
                <h1 class="mt-6 text-3xl font-semibold tracking-tight text-ink">Payment confirmed</h1>
                <p class="mt-3 text-sm text-muted">
                    Thank you for your order. Your order number is
                    <span class="font-medium text-ink">{{ orderNumber }}</span>.
                    A confirmation will be sent to your email.
                </p>

                <div class="mt-10 rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                    <div class="flex flex-wrap justify-center gap-3">
                        <Link
                            href="/account/orders"
                            class="rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                        >
                            View order
                        </Link>
                        <Link
                            href="/shop"
                            class="rounded-lg border border-black/10 px-5 py-2.5 text-sm font-medium text-ink transition hover:bg-white"
                        >
                            Continue shopping
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Processing (async payment method) -->
            <div v-else-if="state === 'processing'" class="text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                    <Clock :size="28" />
                </div>
                <h1 class="mt-6 text-3xl font-semibold tracking-tight text-ink">Payment processing</h1>
                <p class="mt-3 text-sm text-muted">
                    Your payment is being processed. This can take a few business days. We'll send you a
                    confirmation email once it completes.
                </p>
                <p v-if="orderNumber" class="mt-2 text-sm text-muted">
                    Your order number is <span class="font-medium text-ink">{{ orderNumber }}</span>.
                </p>

                <div class="mt-10 rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                    <div class="flex flex-wrap justify-center gap-3">
                        <Link
                            href="/account/orders"
                            class="rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                        >
                            View orders
                        </Link>
                        <Link
                            href="/shop"
                            class="rounded-lg border border-black/10 px-5 py-2.5 text-sm font-medium text-ink transition hover:bg-white"
                        >
                            Continue shopping
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Error -->
            <div v-else class="text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-red-600">
                    <XCircle :size="28" />
                </div>
                <h1 class="mt-6 text-3xl font-semibold tracking-tight text-ink">Payment unsuccessful</h1>
                <p class="mt-3 text-sm text-muted">{{ errorMessage }}</p>

                <div class="mt-10 rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
                    <div class="flex flex-wrap justify-center gap-3">
                        <Link
                            href="/checkout"
                            class="rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                        >
                            Return to checkout
                        </Link>
                        <Link
                            href="/shop"
                            class="rounded-lg border border-black/10 px-5 py-2.5 text-sm font-medium text-ink transition hover:bg-white"
                        >
                            Continue shopping
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
