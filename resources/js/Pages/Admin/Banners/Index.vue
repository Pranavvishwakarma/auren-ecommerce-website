<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { GalleryHorizontalEnd, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';

const props = defineProps({
    banners: {
        type: Array,
        default: () => [],
    },
    placements: {
        type: Array,
        default: () => [],
    },
});

const fieldClass =
    'mt-2 block w-full rounded-lg border border-black/10 bg-white px-4 py-3 text-sm text-ink outline-none transition placeholder:text-muted/60 focus:border-accent focus:ring-2 focus:ring-accent/20';

const placementLabel = (value) => props.placements.find((placement) => placement.value === value)?.label ?? value;

const modalOpen = ref(false);
const editing = ref(null);

const form = useForm({
    title: '',
    subtitle: '',
    image: '',
    link_url: '',
    cta_label: '',
    placement: props.placements[0]?.value ?? 'home_hero',
    position: 0,
    is_active: true,
    starts_at: '',
    ends_at: '',
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.placement = props.placements[0]?.value ?? 'home_hero';
    modalOpen.value = true;
};

const openEdit = (banner) => {
    editing.value = banner;
    form.clearErrors();
    form.title = banner.title;
    form.subtitle = banner.subtitle ?? '';
    form.image = banner.image ?? '';
    form.link_url = banner.link_url ?? '';
    form.cta_label = banner.cta_label ?? '';
    form.placement = banner.placement;
    form.position = banner.position ?? 0;
    form.is_active = banner.is_active;
    form.starts_at = banner.starts_at ?? '';
    form.ends_at = banner.ends_at ?? '';
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    editing.value = null;
    form.reset();
};

const submit = () => {
    if (editing.value) {
        form.put(`/admin/banners/${editing.value.id}`, { onSuccess: () => closeModal() });
    } else {
        form.post('/admin/banners', { onSuccess: () => closeModal() });
    }
};

const confirming = ref(null);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    form.delete(`/admin/banners/${confirming.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirming.value = null;
        },
    });
};
</script>

<template>
    <Head title="Banners" />

    <AdminLayout title="Banners" subtitle="Hero and promo visuals shown across the storefront.">
        <div class="mb-6 flex items-center justify-between gap-4">
            <p class="text-sm text-muted">{{ props.banners.length }} banners</p>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-4 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                @click="openCreate"
            >
                <Plus :size="16" />
                New banner
            </button>
        </div>

        <div v-if="props.banners.length" class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <article v-for="banner in props.banners" :key="banner.id" class="overflow-hidden rounded-2xl border border-black/5 bg-white">
                <div class="relative aspect-[16/9] bg-surface">
                    <img v-if="banner.image" :src="banner.image" :alt="banner.title" class="h-full w-full object-cover" />
                    <span
                        :class="[
                            'absolute left-3 top-3 rounded-full px-2.5 py-1 text-xs font-medium',
                            banner.is_active ? 'bg-emerald-500 text-white' : 'bg-night/70 text-white',
                        ]"
                    >
                        {{ banner.is_active ? 'Active' : 'Hidden' }}
                    </span>
                </div>

                <div class="p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="truncate text-sm font-semibold text-ink">{{ banner.title }}</h3>
                        <span class="shrink-0 rounded-full bg-surface px-2.5 py-1 text-xs text-muted">
                            {{ placementLabel(banner.placement) }}
                        </span>
                    </div>
                    <p class="mt-1 line-clamp-2 text-xs text-muted">{{ banner.subtitle || 'No subtitle' }}</p>

                    <div class="mt-4 flex items-center justify-between">
                        <span class="text-xs text-muted">Position {{ banner.position }}</span>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                class="rounded-lg p-2 text-muted transition hover:bg-surface hover:text-ink"
                                aria-label="Edit banner"
                                @click="openEdit(banner)"
                            >
                                <Pencil :size="16" />
                            </button>
                            <button
                                type="button"
                                class="rounded-lg p-2 text-muted transition hover:bg-red-50 hover:text-red-600"
                                aria-label="Delete banner"
                                @click="confirming = banner"
                            >
                                <Trash2 :size="16" />
                            </button>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <EmptyState v-else title="No banners yet" message="Add a hero banner to greet shoppers on the homepage." :icon="GalleryHorizontalEnd">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                @click="openCreate"
            >
                <Plus :size="16" />
                New banner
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
                        <h2 class="text-lg font-semibold text-ink">{{ editing ? 'Edit banner' : 'New banner' }}</h2>
                        <button type="button" class="rounded-lg p-1 text-muted transition hover:text-ink" aria-label="Close" @click="closeModal">
                            <X :size="18" />
                        </button>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="banner-title" class="block text-sm font-medium text-ink">Title</label>
                            <input id="banner-title" v-model="form.title" type="text" :class="fieldClass" />
                            <InputError :message="form.errors.title" />
                        </div>

                        <div>
                            <label for="banner-subtitle" class="block text-sm font-medium text-ink">Subtitle</label>
                            <input id="banner-subtitle" v-model="form.subtitle" type="text" :class="fieldClass" />
                            <InputError :message="form.errors.subtitle" />
                        </div>

                        <div>
                            <label for="banner-image" class="block text-sm font-medium text-ink">Image URL</label>
                            <input id="banner-image" v-model="form.image" type="text" :class="fieldClass" placeholder="https://…" />
                            <InputError :message="form.errors.image" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="banner-link" class="block text-sm font-medium text-ink">Link URL</label>
                                <input id="banner-link" v-model="form.link_url" type="text" :class="fieldClass" placeholder="/shop" />
                                <InputError :message="form.errors.link_url" />
                            </div>
                            <div>
                                <label for="banner-cta" class="block text-sm font-medium text-ink">CTA label</label>
                                <input id="banner-cta" v-model="form.cta_label" type="text" :class="fieldClass" placeholder="Shop now" />
                                <InputError :message="form.errors.cta_label" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="banner-placement" class="block text-sm font-medium text-ink">Placement</label>
                                <select id="banner-placement" v-model="form.placement" :class="fieldClass">
                                    <option v-for="placement in placements" :key="placement.value" :value="placement.value">
                                        {{ placement.label }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.placement" />
                            </div>
                            <div>
                                <label for="banner-position" class="block text-sm font-medium text-ink">Position</label>
                                <input id="banner-position" v-model="form.position" type="number" min="0" :class="fieldClass" />
                                <InputError :message="form.errors.position" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="banner-start" class="block text-sm font-medium text-ink">Starts at</label>
                                <input id="banner-start" v-model="form.starts_at" type="date" :class="fieldClass" />
                                <InputError :message="form.errors.starts_at" />
                            </div>
                            <div>
                                <label for="banner-end" class="block text-sm font-medium text-ink">Ends at</label>
                                <input id="banner-end" v-model="form.ends_at" type="date" :class="fieldClass" />
                                <InputError :message="form.errors.ends_at" />
                            </div>
                        </div>

                        <label class="flex items-center gap-3 rounded-lg border border-black/5 p-3">
                            <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-black/20 text-accent focus:ring-accent/30" />
                            <span class="text-sm font-medium text-ink">Active</span>
                        </label>
                    </div>

                    <div class="mt-6 flex items-center gap-3">
                        <div class="flex-1">
                            <PrimaryButton :loading="form.processing">
                                {{ editing ? 'Save changes' : 'Create banner' }}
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
            title="Delete banner"
            :message="confirming ? `Delete the banner “${confirming.title}”?` : ''"
            confirm-label="Delete"
            :processing="deleting"
            @confirm="confirmDelete"
            @close="confirming = null"
        />
    </AdminLayout>
</template>
