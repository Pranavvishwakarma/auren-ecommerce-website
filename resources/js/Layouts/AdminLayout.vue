<script setup>
import { ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    FolderTree,
    GalleryHorizontalEnd,
    LayoutDashboard,
    LogOut,
    Mail,
    Menu,
    Package,
    Settings,
    ShoppingCart,
    Star,
    Store,
    TicketPercent,
    Users,
    X,
} from 'lucide-vue-next';
import ToastNotification from '@/Components/ToastNotification.vue';

defineProps({
    title: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
});

const page = usePage();
const sidebarOpen = ref(false);

const navigation = [
    { label: 'Dashboard', href: '/admin', icon: LayoutDashboard, exact: true },
    { label: 'Products', href: '/admin/products', icon: Package },
    { label: 'Categories', href: '/admin/categories', icon: FolderTree },
    { label: 'Orders', href: '/admin/orders', icon: ShoppingCart },
    { label: 'Customers', href: '/admin/customers', icon: Users },
    { label: 'Coupons', href: '/admin/coupons', icon: TicketPercent },
    { label: 'Banners', href: '/admin/banners', icon: GalleryHorizontalEnd },
    { label: 'Reviews', href: '/admin/reviews', icon: Star },
    { label: 'Newsletter', href: '/admin/newsletter', icon: Mail },
    { label: 'Settings', href: '/admin/settings', icon: Settings },
];

const isActive = (item) => (item.exact ? page.url === item.href : page.url.startsWith(item.href));

const logout = () => {
    sidebarOpen.value = false;
    router.post('/logout');
};

watch(
    () => page.url,
    () => {
        sidebarOpen.value = false;
    },
);
</script>

<template>
    <div class="flex min-h-screen bg-surface">
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-night/50 backdrop-blur-sm lg:hidden"
            @click="sidebarOpen = false"
        />

        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-night text-white transition-transform lg:static lg:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-16 items-center justify-between px-6">
                <Link href="/admin" class="flex items-baseline gap-2">
                    <span class="text-base font-semibold tracking-[0.3em]">AUREN</span>
                    <span class="text-[10px] font-medium uppercase tracking-wider text-white/50">Admin</span>
                </Link>
                <button
                    type="button"
                    class="rounded-lg p-1 text-white/60 transition hover:text-white lg:hidden"
                    aria-label="Close menu"
                    @click="sidebarOpen = false"
                >
                    <X :size="18" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Admin">
                <Link
                    v-for="item in navigation"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                        isActive(item) ? 'bg-white/10 text-white' : 'text-white/60 hover:bg-white/5 hover:text-white',
                    ]"
                >
                    <component :is="item.icon" :size="18" />
                    {{ item.label }}
                </Link>
            </nav>

            <div class="border-t border-white/10 p-3">
                <Link
                    href="/"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-white/60 transition hover:bg-white/5 hover:text-white"
                >
                    <Store :size="18" />
                    View storefront
                </Link>
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-white/60 transition hover:bg-white/5 hover:text-white"
                    @click="logout"
                >
                    <LogOut :size="18" />
                    Sign out
                </button>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-black/5 bg-white/85 px-4 backdrop-blur sm:px-6 lg:px-8">
                <button
                    type="button"
                    class="-ml-1 rounded-lg p-1 text-ink lg:hidden"
                    aria-label="Open menu"
                    @click="sidebarOpen = true"
                >
                    <Menu :size="22" />
                </button>

                <div class="min-w-0">
                    <h1 class="truncate text-base font-semibold text-ink">{{ title || 'Admin' }}</h1>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-medium text-ink">{{ page.props.auth.user?.name }}</p>
                        <p class="text-xs text-muted">Administrator</p>
                    </div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-ink text-sm font-semibold text-white">
                        {{ (page.props.auth.user?.name ?? 'A').charAt(0).toUpperCase() }}
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-8 sm:px-6 lg:px-8">
                <div v-if="subtitle" class="mb-6">
                    <p class="text-sm text-muted">{{ subtitle }}</p>
                </div>

                <Transition name="page" appear>
                    <div>
                        <slot />
                    </div>
                </Transition>
            </main>
        </div>

        <ToastNotification />
    </div>
</template>
