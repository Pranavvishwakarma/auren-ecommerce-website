<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, RotateCcw, ShieldCheck, Truck } from 'lucide-vue-next';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ProductGrid from '@/Components/ProductGrid.vue';
import SectionHeading from '@/Components/SectionHeading.vue';

gsap.registerPlugin(ScrollTrigger);

const props = defineProps({
    heroBanners: { type: Array, default: () => [] },
    promoBanners: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    featuredProducts: { type: Array, default: () => [] },
    newArrivals: { type: Array, default: () => [] },
    bestSellers: { type: Array, default: () => [] },
});

// ─── Hero slider ─────────────────────────────────────────────────────────────
const activeHero = ref(0);
const heroCount = computed(() => props.heroBanners.length);
let heroTimer = null;

// ─── Refs ─────────────────────────────────────────────────────────────────────
const heroSection   = ref(null);
const heroImage     = ref(null);
const heroEyebrow   = ref(null);
const heroTitle     = ref(null);
const heroBody      = ref(null);
const heroCta       = ref(null);
const cardStage     = ref(null);   // the perspective wrapper
const cardRefs      = ref([]);     // individual 3-D cards

// ─── Mouse-driven tilt for the whole card stage ───────────────────────────────
const onStageMouseMove = (e) => {
    if (!cardStage.value) return;
    const rect = cardStage.value.getBoundingClientRect();
    const nx = (e.clientX - rect.left) / rect.width  - 0.5;   // -0.5 → 0.5
    const ny = (e.clientY - rect.top)  / rect.height - 0.5;
    gsap.to(cardStage.value, {
        rotateY:  nx * 14,
        rotateX: -ny * 8,
        duration: 0.6,
        ease: 'power2.out',
    });
};

const onStageMouseLeave = () => {
    gsap.to(cardStage.value, {
        rotateY: 0,
        rotateX: 0,
        duration: 1.2,
        ease: 'elastic.out(1, 0.5)',
    });
};

let ctx = null;

onMounted(() => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (heroCount.value > 1 && !reduced) {
        heroTimer = window.setInterval(() => {
            activeHero.value = (activeHero.value + 1) % heroCount.value;
        }, 7000);
    }

    if (reduced) return;

    ctx = gsap.context(() => {
        // ── Hero text entrance — only if refs exist ─────────────────────────
        const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
        if (heroEyebrow.value) tl.from(heroEyebrow.value, { y: 20, opacity: 0, duration: 0.7 });
        if (heroTitle.value)   tl.from(heroTitle.value,   { y: 40, opacity: 0, duration: 0.8 }, '-=0.4');
        if (heroBody.value)    tl.from(heroBody.value,    { y: 24, opacity: 0, duration: 0.7 }, '-=0.5');
        if (heroCta.value)     tl.from(heroCta.value,     { y: 16, opacity: 0, duration: 0.6 }, '-=0.4');

        // ── Background parallax ─────────────────────────────────────────────
        if (heroImage.value) {
            gsap.to(heroImage.value, {
                yPercent: 18,
                ease: 'none',
                scrollTrigger: {
                    trigger: heroSection.value,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: true,
                },
            });
        }

        // ── 3-D cards entrance: stagger fly-in from bottom-right ───────────
        if (cardRefs.value.length) {
            gsap.from(cardRefs.value, {
                y: 60,
                x: 30,
                opacity: 0,
                rotateY: -20,
                transformPerspective: 1000,
                stagger: 0.1,
                duration: 0.9,
                ease: 'power3.out',
                delay: 0.4,
            });
        }
    });
});

onBeforeUnmount(() => {
    if (heroTimer) window.clearInterval(heroTimer);
    ctx?.revert();
    ScrollTrigger.getAll().forEach((t) => t.kill());
});

const setCardRef = (el, i) => { if (el) cardRefs.value[i] = el; };

const trustItems = [
    { icon: Truck,       title: 'Free express shipping', copy: 'Complimentary on all orders over $150.' },
    { icon: RotateCcw,   title: '30-day returns',        copy: 'Changed your mind? Send it back, free.' },
    { icon: ShieldCheck, title: '2-year warranty',       copy: 'Every AUREN product is covered.' },
];
</script>

<template>
    <Head title="Premium technology & lifestyle" />

    <StorefrontLayout>

        <!-- ═══════════════════════════════════════════════════════════════════
             HERO — full-viewport cinematic slider
        ═════════════════════════════════════════════════════════════════════ -->
        <section
            v-if="heroCount"
            ref="heroSection"
            class="relative overflow-hidden bg-night"
            style="height: 100svh; min-height: 560px;"
        >
            <!-- Background images with parallax target -->
            <div ref="heroImage" class="absolute inset-0 will-change-transform">
                <TransitionGroup
                    enter-active-class="transition-opacity duration-1000 ease-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition-opacity duration-1000 ease-in absolute inset-0"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-for="(banner, index) in heroBanners"
                        v-show="index === activeHero"
                        :key="banner.id"
                        class="absolute inset-0"
                    >
                        <img
                            :src="banner.image"
                            :alt="banner.title"
                            class="h-full w-full object-cover scale-105"
                            :loading="index === 0 ? 'eager' : 'lazy'"
                        />
                    </div>
                </TransitionGroup>
            </div>

            <!-- Gradient overlays — bottom-heavy + subtle left fade -->
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent" />
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-black/40 to-transparent" />

            <!-- Content — split layout: text left + 3D card stage right -->
            <div class="relative flex h-full flex-col justify-end pb-10 sm:pb-16 lg:pb-20">
                <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">

                    <div class="flex flex-col gap-10 lg:flex-row lg:items-end lg:gap-12">

                        <!-- Left: headline + CTA -->
                        <div class="min-w-0 flex-1">
                            <p ref="heroEyebrow" class="text-[11px] font-semibold uppercase tracking-[0.35em] text-white/50">
                                AUREN Collection
                            </p>
                            <h1
                                ref="heroTitle"
                                class="mt-4 text-4xl font-semibold leading-[1.06] tracking-tight text-white sm:text-5xl lg:text-6xl"
                            >
                                {{ heroBanners[activeHero]?.title }}
                            </h1>
                            <p ref="heroBody" class="mt-4 max-w-sm text-sm leading-relaxed text-white/60 sm:text-base">
                                {{ heroBanners[activeHero]?.subtitle }}
                            </p>
                            <div ref="heroCta" class="mt-8 flex flex-wrap items-center gap-3">
                                <Link
                                    v-if="heroBanners[activeHero]?.link_url"
                                    :href="heroBanners[activeHero].link_url"
                                    class="group inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-ink transition hover:bg-white/90 active:scale-[0.98]"
                                >
                                    {{ heroBanners[activeHero]?.cta_label ?? 'Discover' }}
                                    <ArrowRight :size="14" class="transition group-hover:translate-x-0.5" />
                                </Link>
                                <Link
                                    href="/shop"
                                    class="inline-flex items-center gap-1 text-sm font-medium text-white/60 underline-offset-4 transition hover:text-white hover:underline"
                                >
                                    Shop all
                                </Link>
                            </div>

                            <!-- Slide dots -->
                            <div v-if="heroCount > 1" class="mt-8 flex gap-2">
                                <button
                                    v-for="(banner, index) in heroBanners"
                                    :key="banner.id"
                                    type="button"
                                    :aria-label="`Show slide ${index + 1}`"
                                    :class="[
                                        'h-[3px] rounded-full transition-all duration-500',
                                        index === activeHero ? 'w-8 bg-white' : 'w-4 bg-white/30 hover:bg-white/50',
                                    ]"
                                    @click="activeHero = index"
                                />
                            </div>
                        </div>

                        <!-- Right: 3-D card stage (desktop only) -->
                        <div
                            v-if="featuredProducts.length"
                            ref="cardStage"
                            class="hero-stage hidden lg:block"
                            @mousemove="onStageMouseMove"
                            @mouseleave="onStageMouseLeave"
                        >
                            <!-- "Now Trending" label -->
                            <p class="mb-4 text-[10px] font-semibold uppercase tracking-[0.3em] text-white/30">
                                Now trending
                            </p>

                            <!-- Cards arranged in 3-D depth stack -->
                            <div class="hero-cards-wrap">
                                <Link
                                    v-for="(product, i) in featuredProducts.slice(0, 4)"
                                    :key="product.id"
                                    :ref="(el) => setCardRef(el, i)"
                                    :href="product.url"
                                    :class="`hero-card hero-card--${i}`"
                                >
                                    <!-- Image -->
                                    <div class="hero-card__img">
                                        <img
                                            v-if="product.image"
                                            :src="product.image"
                                            :alt="product.name"
                                            loading="lazy"
                                        />
                                        <div class="hero-card__img-shine" />
                                    </div>

                                    <!-- Info -->
                                    <div class="hero-card__info">
                                        <p class="hero-card__category">
                                            {{ product.category?.name ?? 'AUREN' }}
                                        </p>
                                        <p class="hero-card__name">{{ product.name }}</p>
                                        <p class="hero-card__price">
                                            {{ product.currency }} {{ Number(product.price).toFixed(2) }}
                                        </p>
                                    </div>

                                    <!-- Hover arrow -->
                                    <span class="hero-card__arrow">
                                        <ArrowRight :size="12" />
                                    </span>
                                </Link>
                            </div>
                        </div>

                        <!-- Mobile: simple horizontal scroll strip -->
                        <div
                            v-if="featuredProducts.length"
                            class="flex gap-3 overflow-x-auto pb-1 lg:hidden"
                            style="scrollbar-width: none;"
                        >
                            <Link
                                v-for="product in featuredProducts.slice(0, 4)"
                                :key="product.id"
                                :href="product.url"
                                class="group flex shrink-0 items-center gap-3 rounded-2xl border border-white/10 bg-white/8 px-3 py-2.5 backdrop-blur-md transition hover:border-white/20 hover:bg-white/12"
                                style="min-width: 200px;"
                            >
                                <div class="h-11 w-11 shrink-0 overflow-hidden rounded-xl bg-white/10">
                                    <img v-if="product.image" :src="product.image" :alt="product.name" class="h-full w-full object-cover" loading="lazy" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-medium text-white">{{ product.name }}</p>
                                    <p class="mt-0.5 text-[11px] text-white/45">{{ product.currency }} {{ Number(product.price).toFixed(2) }}</p>
                                </div>
                            </Link>
                        </div>

                    </div>
                </div>
            </div>
        </section>

        <!-- ═══════════════════════════════════════════════════════════════════
             TRUST STRIP
        ═════════════════════════════════════════════════════════════════════ -->
        <section class="border-b border-black/5">
            <div class="mx-auto grid max-w-7xl gap-5 px-4 py-9 sm:grid-cols-3 sm:gap-8 sm:px-6 sm:py-11 lg:px-8">
                <div v-for="item in trustItems" :key="item.title" v-reveal class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-ink">
                        <component :is="item.icon" :size="18" />
                    </span>
                    <div>
                        <p class="text-sm font-medium text-ink">{{ item.title }}</p>
                        <p class="mt-1 text-sm text-muted">{{ item.copy }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Featured -->
        <section v-if="featuredProducts.length" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <SectionHeading
                eyebrow="Featured"
                title="This week's highlights"
                action-label="View all"
                action-href="/shop"
            />
            <div v-reveal class="mt-10">
                <ProductGrid :products="featuredProducts" />
            </div>
        </section>

        <!-- ═══════════════════════════════════════════════════════════════════
             CATEGORIES
        ═════════════════════════════════════════════════════════════════════ -->
        <section v-if="categories.length" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-24 lg:px-8">
            <SectionHeading
                eyebrow="Browse"
                title="Shop by category"
                subtitle="Considered essentials across technology, audio, home and more."
            />

            <div class="mt-10 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3">
                <Link
                    v-for="(category, index) in categories"
                    :key="category.id"
                    v-reveal="{ delay: index * 60 }"
                    :href="category.url"
                    class="group relative overflow-hidden rounded-2xl bg-surface"
                >
                    <div class="aspect-[4/3] w-full overflow-hidden">
                        <img
                            :src="category.image"
                            :alt="category.name"
                            loading="lazy"
                            class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                        />
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent" />
                    <div class="absolute inset-x-0 bottom-0 p-5">
                        <h3 class="text-base font-medium text-white">{{ category.name }}</h3>
                        <p v-if="category.products_count !== undefined" class="mt-0.5 text-xs text-white/70">
                            {{ category.products_count }} products
                        </p>
                    </div>
                </Link>
            </div>
        </section>

        <!-- ═══════════════════════════════════════════════════════════════════
             PROMO BANNERS
        ═════════════════════════════════════════════════════════════════════ -->
        <section v-if="promoBanners.length" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="grid gap-5 md:grid-cols-2">
                <Link
                    v-for="banner in promoBanners"
                    :key="banner.id"
                    v-reveal
                    :href="banner.link_url"
                    class="group relative overflow-hidden rounded-2xl bg-surface"
                >
                    <div class="aspect-[16/9] w-full overflow-hidden">
                        <img
                            :src="banner.image"
                            :alt="banner.title"
                            loading="lazy"
                            class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                        />
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-r from-black/60 to-transparent" />
                    <div class="absolute inset-0 flex flex-col justify-center p-8 text-white">
                        <h3 class="text-xl font-semibold sm:text-2xl">{{ banner.title }}</h3>
                        <p class="mt-2 max-w-xs text-sm text-white/75">{{ banner.subtitle }}</p>
                        <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium">
                            {{ banner.cta_label }}
                            <ArrowRight :size="15" class="transition group-hover:translate-x-0.5" />
                        </span>
                    </div>
                </Link>
            </div>
        </section>

        <!-- ═══════════════════════════════════════════════════════════════════
             NEW ARRIVALS
        ═════════════════════════════════════════════════════════════════════ -->
        <section v-if="newArrivals.length" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <SectionHeading
                eyebrow="Just landed"
                title="New arrivals"
                action-label="See what's new"
                action-href="/shop?sort=newest"
            />
            <div v-reveal class="mt-10">
                <ProductGrid :products="newArrivals" />
            </div>
        </section>

        <!-- ═══════════════════════════════════════════════════════════════════
             PHILOSOPHY — dark storytelling block
        ═════════════════════════════════════════════════════════════════════ -->
        <section v-reveal class="bg-night">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-32">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.35em] text-white/40">Our philosophy</p>
                    <h2 class="mt-5 text-3xl font-semibold leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                        Fewer things,<br>made better.
                    </h2>
                </div>
                <div class="flex flex-col justify-end">
                    <p class="text-base leading-relaxed text-white/65">
                        We design a small, deliberate range of technology and lifestyle products — built from durable
                        materials, engineered to be repaired, and made to feel as good in year five as on day one.
                    </p>
                    <Link
                        href="/shop"
                        class="group mt-9 inline-flex w-fit items-center gap-2 rounded-full bg-white px-7 py-3.5 text-sm font-semibold text-ink transition hover:bg-white/90 active:scale-[0.98]"
                    >
                        Shop the collection
                        <ArrowRight :size="15" class="transition group-hover:translate-x-0.5" />
                    </Link>
                </div>
            </div>
        </section>

        <!-- ═══════════════════════════════════════════════════════════════════
             BEST SELLERS
        ═════════════════════════════════════════════════════════════════════ -->
        <section v-if="bestSellers.length" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <SectionHeading
                eyebrow="Loved by many"
                title="Best sellers"
                action-label="Shop best sellers"
                action-href="/shop?sort=rating"
            />
            <div v-reveal class="mt-10">
                <ProductGrid :products="bestSellers" />
            </div>
        </section>

    </StorefrontLayout>
</template>

<style scoped>
/* ── 3-D stage wrapper ───────────────────────────────────────────────────── */
.hero-stage {
    perspective: 900px;
    perspective-origin: 60% 80%;
    width: 380px;
    flex-shrink: 0;
    padding-right: 48px;
}

.hero-cards-wrap {
    position: relative;
    height: 300px;
    transform-style: preserve-3d;
}

/* ── Individual card base ────────────────────────────────────────────────── */
.hero-card {
    position: absolute;
    width: 148px;
    border-radius: 20px;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.11);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    cursor: pointer;
    transform-style: preserve-3d;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
    text-decoration: none;
    display: block;
    will-change: transform;
}

.hero-card:hover {
    border-color: rgba(255, 255, 255, 0.28);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(255,255,255,0.08);
}

/* ── Card positions — staggered in Z depth + offset ─────────────────────── */
.hero-card--0 {
    left: -30px;
    top: 60px;
    transform: translateZ(60px) rotateY(-6deg) rotateX(2deg);
    z-index: 4;
}
.hero-card--1 {
    left: 56px;
    top: 20px;
    transform: translateZ(30px) rotateY(-3deg) rotateX(1deg);
    z-index: 3;
}
.hero-card--2 {
    left: 142px;
    top: 40px;
    transform: translateZ(0px) rotateY(2deg) rotateX(0deg);
    z-index: 2;
}
.hero-card--3 {
    left: 222px;
    top: 80px;
    transform: translateZ(-30px) rotateY(6deg) rotateX(-1deg) scale(0.92);
    z-index: 1;
}

/* ── Card image ──────────────────────────────────────────────────────────── */
.hero-card__img {
    position: relative;
    width: 100%;
    aspect-ratio: 3/4;
    overflow: hidden;
}

.hero-card__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    display: block;
}

.hero-card:hover .hero-card__img img {
    transform: scale(1.07);
}

/* Specular shine sweep on hover */
.hero-card__img-shine {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.12) 0%, transparent 50%);
    opacity: 0;
    transition: opacity 0.4s ease;
    pointer-events: none;
}
.hero-card:hover .hero-card__img-shine {
    opacity: 1;
}

/* Bottom gradient on image */
.hero-card__img::after {
    content: '';
    position: absolute;
    inset-x: 0;
    bottom: 0;
    height: 55%;
    background: linear-gradient(to top, rgba(0,0,0,0.78) 0%, transparent 100%);
}

/* ── Card info overlay ───────────────────────────────────────────────────── */
.hero-card__info {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 12px;
    z-index: 2;
}

.hero-card__category {
    font-size: 9px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.18em;
    color: rgba(255, 255, 255, 0.4);
    line-height: 1;
}

.hero-card__name {
    font-size: 11px;
    font-weight: 600;
    color: #fff;
    margin-top: 4px;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.hero-card__price {
    font-size: 10px;
    font-weight: 500;
    color: rgba(255, 255, 255, 0.5);
    margin-top: 3px;
}

/* ── Arrow badge ─────────────────────────────────────────────────────────── */
.hero-card__arrow {
    position: absolute;
    top: 10px;
    right: 10px;
    z-index: 3;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255, 255, 255, 0.5);
    opacity: 0;
    transform: scale(0.8);
    transition: opacity 0.25s ease, transform 0.25s ease;
}
.hero-card:hover .hero-card__arrow {
    opacity: 1;
    transform: scale(1);
}

/* ── Mobile scroller ─────────────────────────────────────────────────────── */
.overflow-x-auto::-webkit-scrollbar {
    display: none;
}
</style>
