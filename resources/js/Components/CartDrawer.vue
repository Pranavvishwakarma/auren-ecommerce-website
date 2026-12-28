<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Minus, Plus, ShoppingBag, Trash2, X } from 'lucide-vue-next';
import { useUiStore } from '@/Stores/ui';

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    count: {
        type: Number,
        default: 0,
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

const ui = useUiStore();

const items = computed(() => props.items ?? []);
const count = computed(() => props.count ?? 0);
const subtotal = computed(() => props.subtotal ?? 0);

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

    router.patch(
        `/cart/items/${item.id}`,
        { quantity },
        { preserveScroll: true, preserveState: true },
    );
};

const removeItem = (item) => {
    router.delete(`/cart/items/${item.id}`, { preserveScroll: true, preserveState: true });
};
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="opacity-0"
    >
        <div v-if="ui.cartDrawerOpen" class="fixed inset-0 z-50">
            <div class="absolute inset-0 bg-black/40" @click="ui.closeCartDrawer()" />

            <div class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-black/5 px-5 py-4">
                    <p class="flex items-center gap-2 text-sm font-medium text-ink">
                        <ShoppingBag :size="18" />
                        Your bag
                        <span class="text-muted">({{ count }})</span>
                    </p>
                    <button
                        type="button"
                        class="text-muted transition hover:text-ink"
                        aria-label="Close cart"
                        @click="ui.closeCartDrawer()"
                    >
                        <X :size="20" />
                    </button>
                </div>

                <div v-if="items.length" class="flex-1 overflow-y-auto px-5 py-5">
                    <ul class="space-y-5">
                        <li v-for="item in items" :key="item.id" class="flex gap-4">
                            <Link :href="item.url" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-surface">
                                <img v-if="item.image" :src="item.image" :alt="item.name" class="h-full w-full object-cover" />
                            </Link>

                            <div class="flex flex-1 flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <Link :href="item.url" class="text-sm font-medium text-ink transition hover:text-accent">
                                            {{ item.name }}
                                        </Link>
                                        <p v-if="item.variant_label" class="mt-0.5 text-xs text-muted">{{ item.variant_label }}</p>
                                    </div>
                                    <button
                                        type="button"
                                        class="text-muted transition hover:text-ink"
                                        :aria-label="`Remove ${item.name}`"
                                        @click="removeItem(item)"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>

                                <div class="mt-3 flex items-center justify-between">
                                    <div class="inline-flex items-center rounded-lg border border-black/10">
                                        <button
                                            type="button"
                                            class="flex h-8 w-8 items-center justify-center text-ink transition hover:bg-surface disabled:text-muted/40"
                                            :disabled="item.quantity <= 1"
                                            aria-label="Decrease quantity"
                                            @click="updateQuantity(item, item.quantity - 1)"
                                        >
                                            <Minus :size="13" />
                                        </button>
                                        <span class="w-8 text-center text-sm tabular-nums text-ink">{{ item.quantity }}</span>
                                        <button
                                            type="button"
                                            class="flex h-8 w-8 items-center justify-center text-ink transition hover:bg-surface disabled:text-muted/40"
                                            :disabled="item.quantity >= item.available_stock"
                                            aria-label="Increase quantity"
                                            @click="updateQuantity(item, item.quantity + 1)"
                                        >
                                            <Plus :size="13" />
                                        </button>
                                    </div>

                                    <span class="text-sm font-medium text-ink">{{ formatPrice(item.line_total) }}</span>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>

                <div v-else class="flex flex-1 flex-col items-center justify-center px-6 text-center">
                    <ShoppingBag :size="36" class="text-muted/50" />
                    <p class="mt-4 text-sm font-medium text-ink">Your bag is empty</p>
                    <p class="mt-1 text-sm text-muted">Discover something you love.</p>
                    <Link
                        href="/shop"
                        class="mt-6 rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                        @click="ui.closeCartDrawer()"
                    >
                        Start shopping
                    </Link>
                </div>

                <div v-if="items.length" class="border-t border-black/5 px-5 py-5">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-muted">Subtotal</span>
                        <span class="text-base font-semibold text-ink">{{ formatPrice(subtotal) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-muted">Shipping and taxes calculated at checkout.</p>

                    <div class="mt-5 space-y-2.5">
                        <Link
                            href="/checkout"
                            class="block rounded-lg bg-ink px-5 py-3 text-center text-sm font-medium text-white transition hover:bg-night"
                            @click="ui.closeCartDrawer()"
                        >
                            Checkout
                        </Link>
                        <Link
                            href="/cart"
                            class="block rounded-lg border border-black/10 px-5 py-3 text-center text-sm font-medium text-ink transition hover:bg-surface"
                            @click="ui.closeCartDrawer()"
                        >
                            View full bag
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>
