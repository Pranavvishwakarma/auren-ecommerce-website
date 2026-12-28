<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, X, XCircle } from 'lucide-vue-next';

const page = usePage();
const toast = ref(null);

let timer = null;

const show = (type, message) => {
    if (!message) {
        return;
    }

    toast.value = { type, message };

    clearTimeout(timer);
    timer = setTimeout(() => (toast.value = null), 4000);
};

watch(() => page.props.flash?.success, (message) => show('success', message));
watch(() => page.props.flash?.error, (message) => show('error', message));
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div
            v-if="toast"
            class="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-xl border border-black/5 bg-white px-4 py-3 shadow-lg"
            role="status"
            aria-live="polite"
        >
            <CheckCircle2 v-if="toast.type === 'success'" :size="18" class="shrink-0 text-emerald-600" />
            <XCircle v-else :size="18" class="shrink-0 text-red-600" />
            <p class="text-sm text-ink">{{ toast.message }}</p>
            <button
                type="button"
                class="ml-1 text-muted transition hover:text-ink"
                aria-label="Dismiss"
                @click="toast = null"
            >
                <X :size="16" />
            </button>
        </div>
    </Transition>
</template>
