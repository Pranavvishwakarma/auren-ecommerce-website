<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ShoppingBag } from 'lucide-vue-next';
import PriceDisplay from '@/Components/PriceDisplay.vue';
import RatingStars from '@/Components/RatingStars.vue';
import WishlistButton from '@/Components/WishlistButton.vue';
import { useUiStore } from '@/Stores/ui';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
});

const ui = useUiStore();

const quickAdd = () => {
    router.post(
        '/cart',
        { product_id: props.product.id, quantity: 1 },
        {
            preserveScroll: true,
            onSuccess: () => ui.openCartDrawer(),
        },
    );
};
</script>

<template>
    <article class="group relative flex flex-col">
        <div class="relative">
            <Link
                :href="product.url"
                class="relative block overflow-hidden rounded-2xl bg-surface"
                :aria-label="product.name"
            >
                <div class="aspect-square w-full overflow-hidden">
                    <img
                        v-if="product.image"
                        :src="product.image"
                        :alt="product.name"
                        loading="lazy"
                        decoding="async"
                        class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                    />
                </div>

                <div class="absolute left-3 top-3 flex flex-col items-start gap-1.5">
                    <span
                        v-if="product.discount_percent"
                        class="rounded-full bg-ink px-2.5 py-1 text-[11px] font-medium text-white"
                    >
                        -{{ product.discount_percent }}%
                    </span>
                    <span
                        v-else-if="product.is_new_arrival"
                        class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-ink shadow-sm"
                    >
                        New
                    </span>
                    <span
                        v-else-if="product.is_best_seller"
                        class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-ink shadow-sm"
                    >
                        Best Seller
                    </span>
                </div>
            </Link>

            <div class="absolute right-3 top-3">
                <WishlistButton :product-id="product.id" />
            </div>

            <span
                v-if="!product.is_in_stock"
                class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-medium text-muted shadow-sm"
            >
                Sold out
            </span>

            <button
                v-if="product.is_in_stock"
                type="button"
                class="absolute inset-x-3 bottom-3 inline-flex items-center justify-center gap-2 rounded-lg bg-white/95 px-4 py-2.5 text-sm font-medium text-ink shadow-sm backdrop-blur transition duration-200 hover:bg-white sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100 touch:opacity-100"
                @click.prevent="quickAdd"
            >
                <ShoppingBag :size="16" />
                Quick add
            </button>
        </div>

        <div class="mt-4 flex flex-1 flex-col">
            <p v-if="product.category" class="text-[11px] font-medium uppercase tracking-[0.2em] text-muted">
                {{ product.category.name }}
            </p>

            <h3 class="mt-1.5 text-sm font-medium leading-snug text-ink">
                <Link :href="product.url" class="transition hover:text-accent">
                    {{ product.name }}
                </Link>
            </h3>

            <div class="mt-2">
                <RatingStars :rating="product.rating_avg" :count="product.rating_count" />
            </div>

            <div class="mt-3 mt-auto pt-1">
                <PriceDisplay
                    :price="product.price"
                    :compare-at-price="product.compare_at_price"
                    :currency="product.currency"
                />
            </div>
        </div>
    </article>
</template>
