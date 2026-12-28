<script setup>
defineProps({
    status: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div
        v-if="status"
        class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
    >
        {{ status }}
    </div>
</template>
