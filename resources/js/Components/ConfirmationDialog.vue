<script setup>
import { AlertTriangle } from 'lucide-vue-next';

defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Are you sure?',
    },
    message: {
        type: String,
        default: '',
    },
    confirmLabel: {
        type: String,
        default: 'Confirm',
    },
    cancelLabel: {
        type: String,
        default: 'Cancel',
    },
    processing: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['confirm', 'close']);
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="opacity-0"
    >
        <div v-if="open" class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-night/40 backdrop-blur-sm" @click="emit('close')" />

            <div class="relative w-full max-w-sm rounded-2xl border border-black/5 bg-white p-6 shadow-xl">
                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-red-50 text-red-600">
                    <AlertTriangle :size="20" />
                </div>

                <h2 class="mt-4 text-lg font-semibold text-ink">{{ title }}</h2>
                <p v-if="message" class="mt-2 text-sm leading-relaxed text-muted">{{ message }}</p>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="rounded-lg px-4 py-2 text-sm font-medium text-muted transition hover:text-ink"
                        :disabled="processing"
                        @click="emit('close')"
                    >
                        {{ cancelLabel }}
                    </button>
                    <button
                        type="button"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-700 disabled:opacity-60"
                        :disabled="processing"
                        @click="emit('confirm')"
                    >
                        {{ confirmLabel }}
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>
