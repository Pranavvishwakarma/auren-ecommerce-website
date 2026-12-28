<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { LayoutDashboard, MapPin, Package, UserCog } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';

defineProps({
    title: {
        type: String,
        default: 'Your account',
    },
    subtitle: {
        type: String,
        default: '',
    },
});

const page = usePage();

const links = [
    { label: 'Overview', href: '/account', icon: LayoutDashboard },
    { label: 'Orders', href: '/account/orders', icon: Package },
    { label: 'Addresses', href: '/account/addresses', icon: MapPin },
    { label: 'Profile', href: '/account/profile', icon: UserCog },
];

const isActive = (href) => (href === '/account' ? page.url === href : page.url.startsWith(href));
</script>

<template>
    <StorefrontLayout>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <header class="mb-10">
                <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted">Your account</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">{{ title }}</h1>
                <p v-if="subtitle" class="mt-2 max-w-2xl text-sm text-muted">{{ subtitle }}</p>
            </header>

            <div class="grid gap-10 lg:grid-cols-[220px_1fr]">
                <nav class="flex gap-2 overflow-x-auto lg:flex-col lg:overflow-visible" aria-label="Account">
                    <Link
                        v-for="link in links"
                        :key="link.href"
                        :href="link.href"
                        :class="[
                            'inline-flex items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-medium transition',
                            isActive(link.href) ? 'bg-ink text-white' : 'text-ink hover:bg-surface',
                        ]"
                    >
                        <component :is="link.icon" :size="16" />
                        {{ link.label }}
                    </Link>
                </nav>

                <div class="min-w-0">
                    <slot />
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
