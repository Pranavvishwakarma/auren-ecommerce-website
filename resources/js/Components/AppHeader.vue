<script setup>
import { ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Heart, Menu, Search, ShoppingBag, User, X } from 'lucide-vue-next';
import MobileNavigation from '@/Components/MobileNavigation.vue';
import { useUiStore } from '@/Stores/ui';

const page = usePage();
const ui = useUiStore();

const mobileOpen = ref(false);
const searchOpen = ref(false);
const accountOpen = ref(false);
const searchTerm = ref('');

const cartCount = () => page.props.cart?.count ?? 0;
const wishlistCount = () => (page.props.wishlist?.product_ids ?? []).length;

const submitSearch = () => {
    const term = searchTerm.value.trim();

    if (term === '') {
        return;
    }

    router.get('/search', { q: term }, { onSuccess: () => (searchOpen.value = false) });
};

const logout = () => {
    accountOpen.value = false;
    router.post('/logout');
};

watch(
    () => page.url,
    () => {
        accountOpen.value = false;
        mobileOpen.value = false;
    },
);
</script>

<template>
    <header class="sticky top-0 z-40 border-b border-black/5 bg-white/85 backdrop-blur">
        <div class="border-b border-black/5 bg-night">
            <p class="mx-auto max-w-7xl px-4 py-2 text-center text-[11px] font-medium tracking-wide text-white/80 sm:px-6 lg:px-8">
                Complimentary express shipping on orders over $150
            </p>
        </div>

        <div class="mx-auto flex h-14 max-w-7xl items-center gap-3 px-3 sm:h-16 sm:gap-4 sm:px-6 lg:px-8">
            <button
                type="button"
                class="-ml-1 p-1 text-ink lg:hidden"
                aria-label="Open menu"
                @click="mobileOpen = true"
            >
                <Menu :size="22" />
            </button>

            <Link href="/" class="text-base font-semibold tracking-[0.3em] text-ink">
                AUREN
            </Link>

            <nav class="ml-6 hidden items-center gap-7 lg:flex">
                <Link href="/shop" class="text-sm text-ink transition hover:text-accent">Shop all</Link>
                <Link
                    v-for="category in page.props.nav.categories"
                    :key="category.slug"
                    :href="`/category/${category.slug}`"
                    class="text-sm text-ink transition hover:text-accent"
                >
                    {{ category.name }}
                </Link>
                <Link href="/shop?sale=1" class="text-sm text-accent">Sale</Link>
            </nav>

            <div class="ml-auto flex items-center gap-1">
                <button
                    type="button"
                    class="rounded-full p-2 text-ink transition hover:bg-surface"
                    aria-label="Search"
                    @click="searchOpen = !searchOpen"
                >
                    <Search :size="20" />
                </button>

                <div class="relative">
                    <button
                        type="button"
                        class="rounded-full p-2 text-ink transition hover:bg-surface"
                        aria-label="Account"
                        @click="accountOpen = !accountOpen"
                    >
                        <User :size="20" />
                    </button>

                    <div v-if="accountOpen" class="fixed inset-0 z-10" @click="accountOpen = false" />

                    <Transition
                        enter-active-class="transition duration-150 ease-out"
                        enter-from-class="opacity-0 -translate-y-1"
                        leave-active-class="transition duration-100 ease-in"
                        leave-to-class="opacity-0 -translate-y-1"
                    >
                        <div
                            v-if="accountOpen"
                            class="absolute right-0 top-full z-20 mt-2 w-52 overflow-hidden rounded-xl border border-black/5 bg-white py-2 shadow-lg"
                        >
                            <template v-if="page.props.auth.user">
                                <p class="border-b border-black/5 px-4 py-2.5 text-sm font-medium text-ink">
                                    {{ page.props.auth.user.name }}
                                </p>
                                <Link href="/account" class="block px-4 py-2.5 text-sm text-ink transition hover:bg-surface">
                                    My account
                                </Link>
                                <Link href="/account/orders" class="block px-4 py-2.5 text-sm text-ink transition hover:bg-surface">
                                    Orders
                                </Link>
                                <Link
                                    v-if="page.props.auth.user.is_admin"
                                    href="/admin"
                                    class="block px-4 py-2.5 text-sm text-ink transition hover:bg-surface"
                                >
                                    Admin panel
                                </Link>
                                <button
                                    type="button"
                                    class="block w-full px-4 py-2.5 text-left text-sm text-muted transition hover:bg-surface"
                                    @click="logout"
                                >
                                    Sign out
                                </button>
                            </template>
                            <template v-else>
                                <Link href="/login" class="block px-4 py-2.5 text-sm font-medium text-ink transition hover:bg-surface">
                                    Sign in
                                </Link>
                                <Link href="/register" class="block px-4 py-2.5 text-sm text-muted transition hover:bg-surface">
                                    Create account
                                </Link>
                            </template>
                        </div>
                    </Transition>
                </div>

                <Link
                    href="/wishlist"
                    class="relative rounded-full p-2 text-ink transition hover:bg-surface"
                    aria-label="Wishlist"
                >
                    <Heart :size="20" />
                    <span
                        v-if="wishlistCount() > 0"
                        class="absolute -right-0.5 -top-0.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-ink px-1 text-[10px] font-semibold text-white"
                    >
                        {{ wishlistCount() }}
                    </span>
                </Link>

                <button
                    type="button"
                    class="relative rounded-full p-2 text-ink transition hover:bg-surface"
                    aria-label="Open cart"
                    @click="ui.toggleCartDrawer()"
                >
                    <ShoppingBag :size="20" />
                    <span
                        v-if="cartCount() > 0"
                        class="absolute -right-0.5 -top-0.5 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-semibold text-white"
                    >
                        {{ cartCount() }}
                    </span>
                </button>
            </div>
        </div>

        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-2"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0 -translate-y-2"
        >
            <div v-if="searchOpen" class="border-t border-black/5 bg-white">
                <form class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:px-6 lg:px-8" @submit.prevent="submitSearch">
                    <Search :size="18" class="text-muted" />
                    <input
                        v-model="searchTerm"
                        type="search"
                        placeholder="Search products"
                        autofocus
                        class="flex-1 border-0 bg-transparent py-1 text-sm text-ink outline-none placeholder:text-muted/70"
                    />
                    <button
                        type="button"
                        class="text-muted transition hover:text-ink"
                        aria-label="Close search"
                        @click="searchOpen = false"
                    >
                        <X :size="18" />
                    </button>
                </form>
            </div>
        </Transition>

        <MobileNavigation :open="mobileOpen" :categories="page.props.nav.categories" @close="mobileOpen = false" />
    </header>
</template>
