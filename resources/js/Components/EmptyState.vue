<script setup>
defineProps({
    title: {
        type: String,
        default: 'Nothing here yet',
    },
    message: {
        type: String,
        default: '',
    },
    icon: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-black/10 bg-surface px-8 py-20 text-center">
        <div
            v-if="icon"
            class="mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-white text-muted shadow-sm"
        >
            <component :is="icon" :size="24" />
        </div>
        <h3 class="text-lg font-semibold text-ink">{{ title }}</h3>
        <p v-if="message" class="mt-2 max-w-sm text-sm leading-relaxed text-muted">{{ message }}</p>
        <div class="mt-6">
            <slot />
        </div>
    </div>
</template>
