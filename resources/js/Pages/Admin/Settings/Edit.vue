<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';
import InputError from '@/Components/Form/InputError.vue';

const props = defineProps({
    groups: {
        type: Array,
        default: () => [],
    },
});

const activeGroup = ref(props.groups[0]?.key ?? '');

const initialValues = {};
props.groups.forEach((group) => {
    group.fields.forEach((field) => {
        initialValues[field.key] = field.value ?? '';
    });
});

const form = useForm({ settings: { ...initialValues } });

const currentGroup = computed(() => props.groups.find((group) => group.key === activeGroup.value) ?? props.groups[0]);

const fieldClass =
    'mt-2 block w-full rounded-lg border border-black/10 bg-white px-4 py-3 text-sm text-ink outline-none transition placeholder:text-muted/60 focus:border-accent focus:ring-2 focus:ring-accent/20';

const submit = () => {
    form.put('/admin/settings', { preserveScroll: true });
};
</script>

<template>
    <Head title="Settings" />

    <AdminLayout title="Settings" subtitle="Store-wide configuration used across the storefront and checkout.">
        <form class="grid gap-6 lg:grid-cols-[220px_1fr]" @submit.prevent="submit">
            <nav class="flex gap-2 overflow-x-auto lg:flex-col lg:overflow-visible" aria-label="Settings sections">
                <button
                    v-for="group in props.groups"
                    :key="group.key"
                    type="button"
                    :class="[
                        'whitespace-nowrap rounded-lg px-4 py-2.5 text-left text-sm font-medium transition',
                        activeGroup === group.key ? 'bg-ink text-white' : 'text-ink hover:bg-surface',
                    ]"
                    @click="activeGroup = group.key"
                >
                    {{ group.title }}
                </button>
            </nav>

            <div v-if="currentGroup" class="rounded-2xl border border-black/5 bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">{{ currentGroup.title }}</h2>
                <p class="mt-1 text-xs text-muted">{{ currentGroup.description }}</p>

                <div class="mt-6 space-y-4">
                    <div v-for="field in currentGroup.fields" :key="field.key">
                        <label :for="`setting-${field.key}`" class="block text-sm font-medium text-ink">{{ field.label }}</label>

                        <textarea
                            v-if="field.type === 'textarea'"
                            :id="`setting-${field.key}`"
                            v-model="form.settings[field.key]"
                            rows="3"
                            :class="fieldClass"
                        />
                        <input
                            v-else
                            :id="`setting-${field.key}`"
                            v-model="form.settings[field.key]"
                            :type="field.type"
                            :class="fieldClass"
                        />

                        <InputError :message="form.errors[`settings.${field.key}`]" />
                    </div>
                </div>

                <div class="mt-6 max-w-xs">
                    <PrimaryButton :loading="form.processing">Save settings</PrimaryButton>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>
