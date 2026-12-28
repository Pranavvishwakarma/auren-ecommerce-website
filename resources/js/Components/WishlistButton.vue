<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';

const props = defineProps({
    productId: {
        type: Number,
        required: true,
    },
});

const page = usePage();

const isSaved = computed(() => (page.props.wishlist?.product_ids ?? []).includes(props.productId));

const toggle = () => {
    router.post(
        '/wishlist/toggle',
        { product_id: props.productId },
        { preserveScroll: true, preserveState: true },
    );
};
</script>

<template>
    <button
        type="button"
        :class="[
            'flex h-9 w-9 items-center justify-center rounded-full border border-black/5 bg-white/90 shadow-sm backdrop-blur transition',
            isSaved ? 'text-accent' : 'text-ink hover:text-accent',
        ]"
        :aria-label="isSaved ? 'Remove from wishlist' : 'Save to wishlist'"
        :aria-pressed="isSaved"
        @click.prevent.stop="toggle"
    >
        <Heart :size="17" :fill="isSaved ? 'currentColor' : 'none'" />
    </button>
</template>
