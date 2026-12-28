<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight, Heart, ShoppingBag, User, X } from 'lucide-vue-next';
import { useUiStore } from '@/Stores/ui';

defineProps({
    open: { type: Boolean, default: false },
    categories: { type: Array, default: () => [] },
});

defineEmits(['close']);

const page = usePage();
const ui = useUiStore();
</script>

<template>
    <!-- Full-screen lock layer -->
    <Transition
        enter-active-class="transition-opacity duration-200 ease-out"
        enter-from-class="opacity-0"
        leave-active-class="transition-opacity duration-150 ease-in"
        leave-to-class="opacity-0"
    >
        <div
            v-if="open"
            class="fixed inset-0 z-50 lg:hidden"
            style="position: fixed; top: 0; left: 0; right: 0; bottom: 0;"
        >
            <!-- Backdrop -->
            <div
                class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                @click="$emit('close')"
            />

            <!-- Drawer -->
            <Transition
                enter-active-class="transition-transform duration-300 ease-out"
                enter-from-class="-translate-x-full"
                leave-active-class="transition-transform duration-200 ease-in"
                leave-to-class="-translate-x-full"
                appear
            >
                <div
                    v-if="open"
                    class="absolute left-0 top-0 bottom-0 flex flex-col bg-white shadow-2xl"
                    style="width: min(320px, 85vw); height: 100%; height: 100dvh;"
                >
                    <!-- Header -->
                    <div class="flex shrink-0 items-center justify-between border-b border-black/6 px-5 py-4">
                        <Link
                            href="/"
                            class="text-sm font-semibold tracking-[0.3em] text-ink"
                            @click="$emit('close')"
                        >
                            AUREN
                        </Link>
                        <button
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-full text-muted transition hover:bg-surface hover:text-ink"
                            aria-label="Close menu"
                            @click="$emit('close')"
                        >
                            <X :size="18" />
                        </button>
                    </div>

                    <!-- Scrollable nav body -->
                    <nav class="flex-1 overflow-y-auto px-4 py-5">

                        <!-- Primary links -->
                        <div class="space-y-0.5">
                            <Link
                                href="/shop"
                                class="flex items-center justify-between rounded-xl px-3 py-3 text-sm font-semibold text-ink transition hover:bg-surface"
                                @click="$emit('close')"
                            >
                                Shop all
                                <ChevronRight :size="15" class="text-muted" />
                            </Link>
                            <Link
                                href="/shop?sale=1"
                                class="flex items-center justify-between rounded-xl px-3 py-3 text-sm font-semibold text-accent transition hover:bg-surface"
                                @click="$emit('close')"
                            >
                                Sale
                                <ChevronRight :size="15" class="text-accent/60" />
                            </Link>
                        </div>

                        <!-- Categories -->
                        <div v-if="categories.length" class="mt-6">
                            <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.25em] text-muted">
                                Categories
                            </p>
                            <div class="space-y-0.5">
                                <Link
                                    v-for="category in categories"
                                    :key="category.slug"
                                    :href="`/category/${category.slug}`"
                                    class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm text-ink transition hover:bg-surface"
                                    @click="$emit('close')"
                                >
                                    {{ category.name }}
                                    <ChevronRight :size="14" class="text-muted/60" />
                                </Link>
                            </div>
                        </div>

                    </nav>

                    <!-- Footer: account + actions -->
                    <div class="shrink-0 border-t border-black/6 px-4 py-4">

                        <!-- Logged in -->
                        <template v-if="page.props.auth.user">
                            <div class="mb-3 rounded-xl bg-surface px-4 py-3">
                                <p class="text-xs font-semibold text-ink">{{ page.props.auth.user.name }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-muted">{{ page.props.auth.user.email }}</p>
                            </div>
                            <div class="space-y-0.5">
                                <Link
                                    href="/account"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition hover:bg-surface"
                                    @click="$emit('close')"
                                >
                                    <User :size="16" class="text-muted" />
                                    My account
                                </Link>
                                <Link
                                    href="/account/orders"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition hover:bg-surface"
                                    @click="$emit('close')"
                                >
                                    <ShoppingBag :size="16" class="text-muted" />
                                    Orders
                                </Link>
                                <Link
                                    href="/wishlist"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition hover:bg-surface"
                                    @click="$emit('close')"
                                >
                                    <Heart :size="16" class="text-muted" />
                                    Wishlist
                                </Link>
                                <Link
                                    v-if="page.props.auth.user.is_admin"
                                    href="/admin"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition hover:bg-surface"
                                    @click="$emit('close')"
                                >
                                    Admin panel
                                </Link>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-muted transition hover:bg-surface"
                                    @click="$emit('close')"
                                >
                                    Sign out
                                </Link>
                            </div>
                        </template>

                        <!-- Guest -->
                        <template v-else>
                            <div class="grid grid-cols-2 gap-2">
                                <Link
                                    href="/login"
                                    class="flex items-center justify-center rounded-xl bg-ink px-4 py-3 text-sm font-semibold text-white transition hover:bg-ink/90"
                                    @click="$emit('close')"
                                >
                                    Sign in
                                </Link>
                                <Link
                                    href="/register"
                                    class="flex items-center justify-center rounded-xl border border-black/10 bg-surface px-4 py-3 text-sm font-medium text-ink transition hover:bg-black/5"
                                    @click="$emit('close')"
                                >
                                    Register
                                </Link>
                            </div>
                        </template>
                    </div>
                </div>
            </Transition>
        </div>
    </Transition>
</template>
