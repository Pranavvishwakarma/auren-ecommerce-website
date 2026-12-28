<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Minus, Plus, ShoppingBag, Trash2 } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    subtotal: {
        type: Number,
        default: 0,
    },
    currency: {
        type: String,
        default: 'USD',
    },
});

const itemCount = computed(() => props.items.reduce((total, item) => total + item.quantity, 0));

const formatPrice = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: props.currency,
        minimumFractionDigits: 2,
    }).format(Number(value ?? 0));

const updateQuantity = (item, quantity) => {
    if (quantity < 1 || quantity > item.available_stock) {
        return;
    }

    router.patch(`/cart/items/${item.id}`, { quantity }, { preserveScroll: true });
};

const removeItem = (item) => {
    router.delete(`/cart/items/${item.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Your bag" />

    <StorefrontLayout>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl">Your bag</h1>
            <p v-if="items.length" class="mt-2 text-sm text-muted">
                {{ itemCount }} {{ itemCount === 1 ? 'item' : 'items' }}
            </p>

            <div v-if="items.length" class="mt-8 grid gap-8 sm:mt-10 lg:grid-cols-[1fr_360px] lg:gap-12">
                <ul class="divide-y divide-black/5 border-y border-black/5">
                    <li v-for="item in items" :key="item.id" class="flex gap-4 py-5 sm:gap-5 sm:py-6">
                        <Link :href="item.url" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-surface sm:h-28 sm:w-28">
                            <img v-if="item.image" :src="item.image" :alt="item.name" class="h-full w-full object-cover" />
                        </Link>

                        <div class="flex flex-1 flex-col">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <Link :href="item.url" class="text-sm font-medium text-ink transition hover:text-accent">
                                        {{ item.name }}
                                    </Link>
                                    <p v-if="item.variant_label" class="mt-1 text-xs text-muted">{{ item.variant_label }}</p>
                                    <p v-if="item.available_stock <= 5" class="mt-1 text-xs text-muted">
                                        Only {{ item.available_stock }} left in stock
                                    </p>
                                </div>
                                <span class="text-sm font-medium text-ink">{{ formatPrice(item.line_total) }}</span>
                            </div>

                            <div class="mt-auto flex items-center justify-between pt-4">
                                <div class="inline-flex items-center rounded-lg border border-black/10">
                                    <button
                                        type="button"
                                        class="flex h-9 w-9 items-center justify-center text-ink transition hover:bg-surface disabled:text-muted/40"
                                        :disabled="item.quantity <= 1"
                                        aria-label="Decrease quantity"
                                        @click="updateQuantity(item, item.quantity - 1)"
                                    >
                                        <Minus :size="14" />
                                    </button>
                                    <span class="w-9 text-center text-sm tabular-nums text-ink">{{ item.quantity }}</span>
                                    <button
                                        type="button"
                                        class="flex h-9 w-9 items-center justify-center text-ink transition hover:bg-surface disabled:text-muted/40"
                                        :disabled="item.quantity >= item.available_stock"
                                        aria-label="Increase quantity"
                                        @click="updateQuantity(item, item.quantity + 1)"
                                    >
                                        <Plus :size="14" />
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 text-sm text-muted transition hover:text-ink"
                                    @click="removeItem(item)"
                                >
                                    <Trash2 :size="15" />
                                    Remove
                                </button>
                            </div>
                        </div>
                    </li>
                </ul>

                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <div class="rounded-2xl border border-black/5 bg-surface p-6">
                        <h2 class="text-sm font-medium text-ink">Order summary</h2>

                        <dl class="mt-5 space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">Subtotal</dt>
                                <dd class="text-ink">{{ formatPrice(subtotal) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">Shipping</dt>
                                <dd class="text-muted">Calculated at checkout</dd>
                            </div>
                        </dl>

                        <div class="mt-5 flex items-center justify-between border-t border-black/10 pt-5">
                            <span class="text-sm font-medium text-ink">Total</span>
                            <span class="text-lg font-semibold text-ink">{{ formatPrice(subtotal) }}</span>
                        </div>

                        <Link
                            href="/checkout"
                            class="mt-6 block rounded-lg bg-ink px-5 py-3.5 text-center text-sm font-medium text-white transition hover:bg-night"
                        >
                            Proceed to checkout
                        </Link>

                        <Link
                            href="/shop"
                            class="mt-3 block text-center text-sm text-muted transition hover:text-ink"
                        >
                            Continue shopping
                        </Link>
                    </div>
                </aside>
            </div>

            <div v-else class="mt-12">
                <EmptyState
                    title="Your bag is empty"
                    message="Once you add something you love, it will appear here."
                    :icon="ShoppingBag"
                >
                    <Link
                        href="/shop"
                        class="inline-flex rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                    >
                        Start shopping
                    </Link>
                </EmptyState>
            </div>
        </div>
    </StorefrontLayout>
</template>
