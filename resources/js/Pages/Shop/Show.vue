<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, ChevronDown, Heart, RotateCcw, ShieldCheck, Truck } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import PriceDisplay from '@/Components/PriceDisplay.vue';
import RatingStars from '@/Components/RatingStars.vue';
import QuantitySelector from '@/Components/QuantitySelector.vue';
import ProductGrid from '@/Components/ProductGrid.vue';
import SectionHeading from '@/Components/SectionHeading.vue';
import { useUiStore } from '@/Stores/ui';

const ui = useUiStore();

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    reviews: {
        type: Array,
        default: () => [],
    },
    reviewSummary: {
        type: Object,
        default: () => ({ average: 0, count: 0, distribution: {} }),
    },
    relatedProducts: {
        type: Array,
        default: () => [],
    },
});

const gallery = computed(() => (props.product.gallery?.length ? props.product.gallery : [{ path: props.product.image, alt: props.product.name }]));
const activeImage = ref(0);

const variants = computed(() => props.product.variants ?? []);
const variantAttribute = computed(() => variants.value[0]?.attribute ?? null);
const selectedVariantId = ref(variants.value.find((variant) => variant.is_in_stock)?.id ?? variants.value[0]?.id ?? null);

const selectedVariant = computed(() => variants.value.find((variant) => variant.id === selectedVariantId.value) ?? null);

const displayPrice = computed(() => selectedVariant.value?.price ?? props.product.price);
const inStock = computed(() => (variants.value.length ? Boolean(selectedVariant.value?.is_in_stock) : props.product.is_in_stock));

const quantity = ref(1);
const zoomStyle = ref({});

const handleZoom = (event) => {
    const rect = event.currentTarget.getBoundingClientRect();
    const x = ((event.clientX - rect.left) / rect.width) * 100;
    const y = ((event.clientY - rect.top) / rect.height) * 100;
    zoomStyle.value = { transformOrigin: `${x}% ${y}%` };
};

const openAccordion = ref('description');
const toggleAccordion = (key) => {
    openAccordion.value = openAccordion.value === key ? null : key;
};

const addToBag = () => {
    router.post(
        '/cart',
        {
            product_id: props.product.id,
            variant_id: selectedVariant.value?.id ?? null,
            quantity: quantity.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => ui.openCartDrawer(),
        },
    );
};

const buyNow = () => {
    router.post(
        '/cart',
        {
            product_id: props.product.id,
            variant_id: selectedVariant.value?.id ?? null,
            quantity: quantity.value,
        },
        {
            onSuccess: () => router.visit('/checkout'),
        },
    );
};

const maxRating = computed(() => Math.max(1, ...Object.values(props.reviewSummary.distribution ?? {})));
</script>

<template>
    <Head :title="product.meta_title ?? product.name">
        <meta name="description" :content="product.meta_description ?? product.short_description" />
    </Head>

    <StorefrontLayout>
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <nav class="flex flex-wrap items-center gap-2 text-xs text-muted" aria-label="Breadcrumb">
                <Link href="/" class="transition hover:text-ink">Home</Link>
                <span>/</span>
                <Link href="/shop" class="transition hover:text-ink">Shop</Link>
                <template v-if="product.category">
                    <span>/</span>
                    <Link :href="product.category.url ?? `/category/${product.category.slug}`" class="transition hover:text-ink">
                        {{ product.category.name }}
                    </Link>
                </template>
                <span>/</span>
                <span class="text-ink">{{ product.name }}</span>
            </nav>

            <div class="mt-8 grid gap-12 lg:grid-cols-2">
                <!-- Gallery -->
                <div>
                    <div
                        class="relative aspect-square w-full cursor-zoom-in overflow-hidden rounded-2xl bg-surface"
                        @mousemove="handleZoom"
                        @mouseleave="zoomStyle = {}"
                    >
                        <Transition name="fade">
                            <img
                                :key="activeImage"
                                :src="gallery[activeImage]?.path"
                                :alt="gallery[activeImage]?.alt ?? product.name"
                                class="absolute inset-0 h-full w-full object-cover transition-transform duration-300 ease-out hover:scale-[1.6]"
                                :style="zoomStyle"
                            />
                        </Transition>
                    </div>

                    <div v-if="gallery.length > 1" class="mt-3 flex gap-2 overflow-x-auto pb-1 sm:mt-4 sm:flex-wrap sm:overflow-visible sm:pb-0">
                        <button
                            v-for="(image, index) in gallery"
                            :key="index"
                            type="button"
                            :class="[
                                'shrink-0 overflow-hidden rounded-xl border transition',
                                index === activeImage ? 'border-ink' : 'border-transparent hover:border-black/15',
                            ]"
                            :aria-label="`View image ${index + 1}`"
                            @click="activeImage = index"
                        >
                            <img :src="image.path" :alt="image.alt" class="h-16 w-16 object-cover sm:h-20 sm:w-20" loading="lazy" />
                        </button>
                    </div>
                </div>

                <!-- Info -->
                <div class="lg:pt-2">
                    <p v-if="product.category" class="text-xs font-medium uppercase tracking-[0.25em] text-muted">
                        {{ product.category.name }}
                    </p>
                    <h1 class="mt-3 text-3xl font-semibold leading-tight tracking-tight text-ink sm:text-4xl">
                        {{ product.name }}
                    </h1>

                    <div class="mt-4 flex items-center gap-4">
                        <RatingStars :rating="product.rating_avg" :count="product.rating_count" :size="16" />
                        <span v-if="product.is_new_arrival" class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-medium text-ink">
                            New
                        </span>
                    </div>

                    <div class="mt-6">
                        <PriceDisplay
                            :price="displayPrice"
                            :compare-at-price="selectedVariant ? null : product.compare_at_price"
                            :discount-percent="product.discount_percent"
                            :currency="product.currency"
                            size="lg"
                            show-discount
                        />
                    </div>

                    <p class="mt-6 text-sm leading-relaxed text-muted">{{ product.short_description }}</p>

                    <!-- Variants -->
                    <div v-if="variants.length && variantAttribute" class="mt-8">
                        <p class="text-sm font-medium text-ink">{{ variantAttribute }}</p>
                        <div class="mt-3 flex flex-wrap gap-2.5">
                            <button
                                v-for="variant in variants"
                                :key="variant.id"
                                type="button"
                                :disabled="!variant.is_in_stock"
                                :class="[
                                    'rounded-lg border px-4 py-2.5 text-sm font-medium transition',
                                    variant.id === selectedVariantId
                                        ? 'border-ink bg-ink text-white'
                                        : 'border-black/10 text-ink hover:border-ink',
                                    !variant.is_in_stock ? 'cursor-not-allowed opacity-40 line-through' : '',
                                ]"
                                @click="selectedVariantId = variant.id"
                            >
                                {{ variant.value }}
                            </button>
                        </div>
                    </div>

                    <!-- Availability -->
                    <div class="mt-8 flex items-center gap-2 text-sm">
                        <template v-if="inStock">
                            <Check :size="16" class="text-emerald-600" />
                            <span class="text-ink">
                                In stock
                                <span v-if="product.is_low_stock && !variants.length" class="text-muted">— only a few left</span>
                            </span>
                        </template>
                        <span v-else class="text-muted">Currently out of stock</span>
                    </div>

                    <!-- Actions -->
                    <div class="mt-8 flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <QuantitySelector v-model="quantity" :max="20" />
                            <button
                                type="button"
                                :disabled="!inStock"
                                class="flex-1 rounded-lg bg-ink px-4 py-3.5 text-sm font-medium text-white transition hover:bg-night disabled:cursor-not-allowed disabled:opacity-50"
                                @click="addToBag"
                            >
                                Add to bag
                            </button>
                        </div>
                        <button
                            type="button"
                            :disabled="!inStock"
                            class="w-full rounded-lg border border-black/10 px-6 py-3.5 text-sm font-medium text-ink transition hover:bg-surface disabled:cursor-not-allowed disabled:opacity-50"
                            @click="buyNow"
                        >
                            Buy now
                        </button>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-muted">
                        <span class="inline-flex items-center gap-1.5"><Truck :size="15" /> Free express over $150</span>
                        <span class="inline-flex items-center gap-1.5"><RotateCcw :size="15" /> 30-day returns</span>
                        <span class="inline-flex items-center gap-1.5"><ShieldCheck :size="15" /> 2-year warranty</span>
                    </div>

                    <!-- Accordion -->
                    <div class="mt-10 divide-y divide-black/5 border-t border-black/5">
                        <div>
                            <button
                                type="button"
                                class="flex w-full items-center justify-between py-4 text-left text-sm font-medium text-ink"
                                @click="toggleAccordion('description')"
                            >
                                Description
                                <ChevronDown :size="18" :class="['transition', openAccordion === 'description' ? 'rotate-180' : '']" />
                            </button>
                            <div v-show="openAccordion === 'description'" class="pb-5 text-sm leading-relaxed text-muted">
                                {{ product.description }}
                                <p class="mt-3 text-xs text-muted/80">SKU: {{ product.sku }}</p>
                            </div>
                        </div>

                        <div>
                            <button
                                type="button"
                                class="flex w-full items-center justify-between py-4 text-left text-sm font-medium text-ink"
                                @click="toggleAccordion('shipping')"
                            >
                                Shipping &amp; returns
                                <ChevronDown :size="18" :class="['transition', openAccordion === 'shipping' ? 'rotate-180' : '']" />
                            </button>
                            <div v-show="openAccordion === 'shipping'" class="pb-5 text-sm leading-relaxed text-muted">
                                Complimentary express shipping on orders over $150. Standard delivery in 2–4 business days.
                                Free 30-day returns on unused items in original packaging.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews -->
            <section class="mt-24 border-t border-black/5 pt-14">
                <h2 class="text-2xl font-semibold tracking-tight text-ink">Customer reviews</h2>

                <div v-if="reviewSummary.count" class="mt-8 grid gap-8 lg:grid-cols-[300px_1fr] lg:gap-12">
                    <div>
                        <div class="flex items-baseline gap-3">
                            <span class="text-4xl font-semibold text-ink">{{ reviewSummary.average.toFixed(1) }}</span>
                            <RatingStars :rating="reviewSummary.average" :count="null" :size="16" :show-count="false" />
                        </div>
                        <p class="mt-2 text-sm text-muted">Based on {{ reviewSummary.count }} reviews</p>

                        <div class="mt-6 space-y-2">
                            <div v-for="star in [5, 4, 3, 2, 1]" :key="star" class="flex items-center gap-3">
                                <span class="w-3 text-xs text-muted">{{ star }}</span>
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface">
                                    <div
                                        class="h-full rounded-full bg-ink"
                                        :style="{ width: `${((reviewSummary.distribution[star] ?? 0) / maxRating) * 100}%` }"
                                    />
                                </div>
                                <span class="w-6 text-right text-xs text-muted">{{ reviewSummary.distribution[star] ?? 0 }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-8">
                        <article v-for="review in reviews" :key="review.id" class="border-b border-black/5 pb-8 last:border-0">
                            <div class="flex items-center justify-between gap-4">
                                <RatingStars :rating="review.rating" :count="null" :size="14" :show-count="false" />
                                <span class="text-xs text-muted">{{ review.created_at_human }}</span>
                            </div>
                            <h3 v-if="review.title" class="mt-3 text-sm font-medium text-ink">{{ review.title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-muted">{{ review.body }}</p>
                            <p class="mt-3 flex items-center gap-2 text-xs text-muted">
                                {{ review.author }}
                                <span
                                    v-if="review.is_verified"
                                    class="rounded-full bg-surface px-2 py-0.5 text-[10px] font-medium text-ink"
                                >
                                    Verified purchase
                                </span>
                            </p>
                        </article>
                    </div>
                </div>

                <p v-else class="mt-6 text-sm text-muted">No reviews yet. Be the first to share your thoughts.</p>
            </section>

            <!-- Related -->
            <section v-if="relatedProducts.length" class="mt-24">
                <SectionHeading eyebrow="You may also like" title="Related products" />
                <div class="mt-10">
                    <ProductGrid :products="relatedProducts" />
                </div>
            </section>
        </div>
    </StorefrontLayout>
</template>
