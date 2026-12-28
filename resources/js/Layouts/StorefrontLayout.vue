<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppHeader from '@/Components/AppHeader.vue';
import AppFooter from '@/Components/AppFooter.vue';
import CartDrawer from '@/Components/CartDrawer.vue';
import ToastNotification from '@/Components/ToastNotification.vue';

const page = usePage();

const cart = computed(() => page.props.cart ?? { count: 0, subtotal: 0, items: [] });
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white">
        <AppHeader />

        <main class="flex-1">
            <Transition name="page" appear>
                <div>
                    <slot />
                </div>
            </Transition>
        </main>

        <AppFooter />

        <CartDrawer :items="cart.items" :count="cart.count" :subtotal="cart.subtotal" />
        <ToastNotification />
    </div>
</template>
