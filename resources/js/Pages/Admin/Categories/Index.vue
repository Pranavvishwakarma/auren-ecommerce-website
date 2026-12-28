<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { FolderTree, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
});

const fieldClass =
    'mt-2 block w-full rounded-lg border border-black/10 bg-white px-4 py-3 text-sm text-ink outline-none transition placeholder:text-muted/60 focus:border-accent focus:ring-2 focus:ring-accent/20';

const modalOpen = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    slug: '',
    description: '',
    image: '',
    parent_id: '',
    position: 0,
    is_active: true,
});

const parentName = (id) => props.categories.find((category) => category.id === id)?.name ?? '—';

const parentOptions = computed(() =>
    props.categories.filter((category) => category.id !== editing.value?.id),
);

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
};

const openEdit = (category) => {
    editing.value = category;
    form.clearErrors();
    form.name = category.name;
    form.slug = category.slug;
    form.description = category.description ?? '';
    form.image = category.image ?? '';
    form.parent_id = category.parent_id ?? '';
    form.position = category.position ?? 0;
    form.is_active = category.is_active;
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    editing.value = null;
    form.reset();
};

const submit = () => {
    if (editing.value) {
        form.put(`/admin/categories/${editing.value.id}`, { onSuccess: () => closeModal() });
    } else {
        form.post('/admin/categories', { onSuccess: () => closeModal() });
    }
};

const confirming = ref(null);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    form.delete(`/admin/categories/${confirming.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirming.value = null;
        },
    });
};
</script>

<template>
    <Head title="Categories" />

    <AdminLayout title="Categories" subtitle="Organise the catalogue into collections shoppers can browse.">
        <div class="mb-6 flex items-center justify-between gap-4">
            <p class="text-sm text-muted">{{ props.categories.length }} categories</p>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-4 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                @click="openCreate"
            >
                <Plus :size="16" />
                New category
            </button>
        </div>

        <div v-if="props.categories.length" class="overflow-hidden rounded-2xl border border-black/5 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-6 py-3 font-medium">Name</th>
                            <th class="px-6 py-3 font-medium">Parent</th>
                            <th class="px-6 py-3 font-medium">Products</th>
                            <th class="px-6 py-3 font-medium">Position</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        <tr v-for="category in props.categories" :key="category.id" class="transition hover:bg-surface/60">
                            <td class="px-6 py-3">
                                <p class="font-medium text-ink">{{ category.name }}</p>
                                <p class="text-xs text-muted">{{ category.slug }}</p>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ category.parent_id ? parentName(category.parent_id) : 'Top level' }}</td>
                            <td class="px-6 py-3 text-muted">{{ category.products_count }}</td>
                            <td class="px-6 py-3 text-muted">{{ category.position }}</td>
                            <td class="px-6 py-3">
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-1 text-xs font-medium',
                                        category.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-surface text-muted',
                                    ]"
                                >
                                    {{ category.is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button
                                        type="button"
                                        class="rounded-lg p-2 text-muted transition hover:bg-surface hover:text-ink"
                                        aria-label="Edit category"
                                        @click="openEdit(category)"
                                    >
                                        <Pencil :size="16" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg p-2 text-muted transition hover:bg-red-50 hover:text-red-600"
                                        aria-label="Delete category"
                                        @click="confirming = category"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="No categories yet" message="Create your first category to start organising products." :icon="FolderTree">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                @click="openCreate"
            >
                <Plus :size="16" />
                New category
            </button>
        </EmptyState>

        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="modalOpen" class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-night/40 backdrop-blur-sm" @click="closeModal" />

                <form
                    class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-black/5 bg-white p-6 shadow-xl"
                    @submit.prevent="submit"
                >
                    <div class="flex items-start justify-between">
                        <h2 class="text-lg font-semibold text-ink">{{ editing ? 'Edit category' : 'New category' }}</h2>
                        <button type="button" class="rounded-lg p-1 text-muted transition hover:text-ink" aria-label="Close" @click="closeModal">
                            <X :size="18" />
                        </button>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="cat-name" class="block text-sm font-medium text-ink">Name</label>
                            <input id="cat-name" v-model="form.name" type="text" :class="fieldClass" />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="cat-slug" class="block text-sm font-medium text-ink">Slug</label>
                                <input id="cat-slug" v-model="form.slug" type="text" :class="fieldClass" placeholder="auto" />
                                <InputError :message="form.errors.slug" />
                            </div>
                            <div>
                                <label for="cat-position" class="block text-sm font-medium text-ink">Position</label>
                                <input id="cat-position" v-model="form.position" type="number" min="0" :class="fieldClass" />
                                <InputError :message="form.errors.position" />
                            </div>
                        </div>

                        <div>
                            <label for="cat-parent" class="block text-sm font-medium text-ink">Parent</label>
                            <select id="cat-parent" v-model="form.parent_id" :class="fieldClass">
                                <option value="">Top level</option>
                                <option v-for="category in parentOptions" :key="category.id" :value="category.id">
                                    {{ category.name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.parent_id" />
                        </div>

                        <div>
                            <label for="cat-description" class="block text-sm font-medium text-ink">Description</label>
                            <textarea id="cat-description" v-model="form.description" rows="3" :class="fieldClass" />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div>
                            <label for="cat-image" class="block text-sm font-medium text-ink">Image URL</label>
                            <input id="cat-image" v-model="form.image" type="text" :class="fieldClass" placeholder="https://…" />
                            <InputError :message="form.errors.image" />
                        </div>

                        <label class="flex items-center gap-3 rounded-lg border border-black/5 p-3">
                            <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-black/20 text-accent focus:ring-accent/30" />
                            <span class="text-sm font-medium text-ink">Active on the storefront</span>
                        </label>
                    </div>

                    <div class="mt-6 flex items-center gap-3">
                        <div class="flex-1">
                            <PrimaryButton :loading="form.processing">
                                {{ editing ? 'Save changes' : 'Create category' }}
                            </PrimaryButton>
                        </div>
                        <button type="button" class="text-sm font-medium text-muted transition hover:text-ink" @click="closeModal">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </Transition>

        <ConfirmationDialog
            :open="confirming !== null"
            title="Delete category"
            :message="confirming ? `Delete “${confirming.name}”? Categories with products cannot be removed.` : ''"
            confirm-label="Delete"
            :processing="deleting"
            @confirm="confirmDelete"
            @close="confirming = null"
        />
    </AdminLayout>
</template>
