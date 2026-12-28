<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Check } from 'lucide-vue-next';

const page = usePage();

const form = useForm({ email: '', name: '' });

const subscribed = computed(() => Boolean(page.props.flash?.success));

const submit = () => {
    form.post('/newsletter', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const shopLinks = [
    { label: 'Shop all', href: '/shop' },
    { label: 'New arrivals', href: '/shop?sort=newest' },
    { label: 'Sale', href: '/shop?sale=1' },
];

const supportLinks = [
    { label: 'Contact', href: '/contact' },
    { label: 'FAQs', href: '/faqs' },
    { label: 'Shipping', href: '/shipping' },
    { label: 'Returns', href: '/returns' },
];

const companyLinks = [
    { label: 'About', href: '/about' },
    { label: 'Privacy', href: '/privacy' },
    { label: 'Terms', href: '/terms' },
];
</script>

<template>
    <footer class="mt-24 border-t border-black/5 bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="grid gap-12 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <p class="text-lg font-semibold tracking-[0.3em] text-ink">AUREN</p>
                    <p class="mt-4 max-w-xs text-sm leading-relaxed text-muted">
                        Premium technology and lifestyle, thoughtfully designed to last.
                    </p>

                    <form class="mt-8" @submit.prevent="submit">
                        <label for="newsletter-email" class="block text-xs font-medium uppercase tracking-[0.2em] text-muted">
                            Newsletter
                        </label>

                        <div v-if="subscribed" class="mt-3 flex items-center gap-2 text-sm font-medium text-ink">
                            <Check :size="16" class="text-accent" />
                            {{ page.props.flash.success }}
                        </div>

                        <div v-else class="mt-3 flex flex-col gap-2 sm:flex-row">
                            <input
                                id="newsletter-email"
                                v-model="form.email"
                                type="email"
                                required
                                placeholder="you@example.com"
                                autocomplete="email"
                                class="w-full rounded-lg border border-black/10 bg-white px-3.5 py-2.5 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                            />
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="shrink-0 rounded-lg bg-ink px-4 py-2.5 text-sm font-medium text-white transition hover:bg-night disabled:opacity-60"
                            >
                                Join
                            </button>
                        </div>
                        <p v-if="form.errors.email" class="mt-2 text-xs text-red-600">{{ form.errors.email }}</p>
                    </form>
                </div>

                <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-6 lg:col-start-7">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted">Shop</p>
                        <ul class="mt-4 space-y-3">
                            <li v-for="link in shopLinks" :key="link.href">
                                <Link :href="link.href" class="text-sm text-ink transition hover:text-accent">{{ link.label }}</Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted">Support</p>
                        <ul class="mt-4 space-y-3">
                            <li v-for="link in supportLinks" :key="link.href">
                                <Link :href="link.href" class="text-sm text-ink transition hover:text-accent">{{ link.label }}</Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted">Company</p>
                        <ul class="mt-4 space-y-3">
                            <li v-for="link in companyLinks" :key="link.href">
                                <Link :href="link.href" class="text-sm text-ink transition hover:text-accent">{{ link.label }}</Link>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="mt-14 flex flex-col items-start justify-between gap-4 border-t border-black/5 pt-8 sm:flex-row sm:items-center">
                <p class="text-xs text-muted">
                    &copy; {{ new Date().getFullYear() }} AUREN. All rights reserved.
                </p>
                <div class="flex items-center gap-6">
                    <Link href="/privacy" class="text-xs text-muted transition hover:text-ink">Privacy</Link>
                    <Link href="/terms" class="text-xs text-muted transition hover:text-ink">Terms</Link>
                </div>
            </div>
        </div>
    </footer>
</template>
