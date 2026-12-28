<script setup>
import { computed } from 'vue';
import { Minus, Plus } from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        type: Number,
        default: 1,
    },
    min: {
        type: Number,
        default: 1,
    },
    max: {
        type: Number,
        default: 99,
    },
});

const emit = defineEmits(['update:modelValue']);

const canDecrease = computed(() => props.modelValue > props.min);
const canIncrease = computed(() => props.modelValue < props.max);

const change = (delta) => {
    const next = Math.min(props.max, Math.max(props.min, props.modelValue + delta));
    emit('update:modelValue', next);
};
</script>

<template>
    <div class="inline-flex items-center rounded-lg border border-black/10">
        <button
            type="button"
            class="flex h-10 w-10 items-center justify-center text-ink transition hover:bg-surface disabled:cursor-not-allowed disabled:text-muted/40"
            :disabled="!canDecrease"
            aria-label="Decrease quantity"
            @click="change(-1)"
        >
            <Minus :size="15" />
        </button>
        <span class="w-10 text-center text-sm font-medium tabular-nums text-ink" aria-live="polite">
            {{ modelValue }}
        </span>
        <button
            type="button"
            class="flex h-10 w-10 items-center justify-center text-ink transition hover:bg-surface disabled:cursor-not-allowed disabled:text-muted/40"
            :disabled="!canIncrease"
            aria-label="Increase quantity"
            @click="change(1)"
        >
            <Plus :size="15" />
        </button>
    </div>
</template>
