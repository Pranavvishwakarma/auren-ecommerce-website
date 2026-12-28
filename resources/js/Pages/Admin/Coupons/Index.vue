<script setup>
import { reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Search, TicketPercent, Trash2, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';

const props = defineProps({
    coupons: {
        type: Object,
        required: true,
    },
    types: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const fieldClass =
    'mt-2 block w-full rounded-lg border border-black/10 bg-white px-4 py-3 text-sm text-ink outline-none transition placeholder:text-muted/60 focus:border-accent focus:ring-2 focus:ring-accent/20';

const search = reactive({ search: props.filters.search ?? '' });

const applyFilters = () => {
    router.get('/admin/coupons', { ...search }, { preserveState: true, replace: true, preserveScroll: true });
};

const currency = (value) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(
        Number(value ?? 0),
    );

const formatValue = (coupon) => (coupon.type === 'percent' ? `${coupon.value}%` : currency(coupon.value));

const modalOpen = ref(false);
const editing = ref(null);

const form = useForm({
    code: '',
    description: '',
    type: 'percent',
    value: '',
    min_subtotal: '',
    max_discount: '',
    usage_limit: '',
    per_user_limit: '',
    starts_at: '',
    expires_at: '',
    is_active: true,
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
};

const openEdit = (coupon) => {
    editing.value = coupon;
    form.clearErrors();
    form.code = coupon.code;
    form.description = coupon.description ?? '';
    form.type = coupon.type;
    form.value = coupon.value;
    form.min_subtotal = coupon.min_subtotal ?? '';
    form.max_discount = coupon.max_discount ?? '';
    form.usage_limit = coupon.usage_limit ?? '';
    form.per_user_limit = coupon.per_user_limit ?? '';
    form.starts_at = coupon.starts_at ?? '';
    form.expires_at = coupon.expires_at ?? '';
    form.is_active = coupon.is_active;
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    editing.value = null;
    form.reset();
};

const submit = () => {
    if (editing.value) {
        form.put(`/admin/coupons/${editing.value.id}`, { onSuccess: () => closeModal() });
    } else {
        form.post('/admin/coupons', { onSuccess: () => closeModal() });
    }
};

const confirming = ref(null);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    form.delete(`/admin/coupons/${confirming.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirming.value = null;
        },
    });
};
</script>

<template>
    <Head title="Coupons" />

    <AdminLayout title="Coupons" subtitle="Create promo codes and control how they apply at checkout.">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <form class="flex flex-1 items-center gap-3" @submit.prevent="applyFilters">
                <div class="relative min-w-[220px] flex-1">
                    <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                    <input
                        v-model="search.search"
                        type="search"
                        placeholder="Search by code"
                        class="w-full rounded-lg border border-black/10 bg-white py-2.5 pl-9 pr-3 text-sm text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                    />
                </div>
            </form>

            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-4 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                @click="openCreate"
            >
                <Plus :size="16" />
                New coupon
            </button>
        </div>

        <div v-if="props.coupons.data.length" class="overflow-hidden rounded-2xl border border-black/5 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-6 py-3 font-medium">Code</th>
                            <th class="px-6 py-3 font-medium">Type</th>
                            <th class="px-6 py-3 font-medium">Value</th>
                            <th class="px-6 py-3 font-medium">Usage</th>
                            <th class="px-6 py-3 font-medium">Window</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        <tr v-for="coupon in props.coupons.data" :key="coupon.id" class="transition hover:bg-surface/60">
                            <td class="px-6 py-3">
                                <p class="font-semibold text-ink">{{ coupon.code }}</p>
                                <p v-if="coupon.description" class="text-xs text-muted">{{ coupon.description }}</p>
                            </td>
                            <td class="px-6 py-3 text-muted">{{ coupon.type_label }}</td>
                            <td class="px-6 py-3 font-medium text-ink">{{ formatValue(coupon) }}</td>
                            <td class="px-6 py-3 text-muted">
                                {{ coupon.used_count }}<span v-if="coupon.usage_limit"> / {{ coupon.usage_limit }}</span>
                            </td>
                            <td class="px-6 py-3 text-xs text-muted">
                                {{ coupon.starts_at ?? 'Any time' }} — {{ coupon.expires_at ?? 'No expiry' }}
                            </td>
                            <td class="px-6 py-3">
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-1 text-xs font-medium',
                                        coupon.is_currently_valid ? 'bg-emerald-50 text-emerald-700' : 'bg-surface text-muted',
                                    ]"
                                >
                                    {{ coupon.is_currently_valid ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button
                                        type="button"
                                        class="rounded-lg p-2 text-muted transition hover:bg-surface hover:text-ink"
                                        aria-label="Edit coupon"
                                        @click="openEdit(coupon)"
                                    >
                                        <Pencil :size="16" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg p-2 text-muted transition hover:bg-red-50 hover:text-red-600"
                                        aria-label="Delete coupon"
                                        @click="confirming = coupon"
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

        <EmptyState v-else title="No coupons yet" message="Create a promo code to reward your customers." :icon="TicketPercent">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                @click="openCreate"
            >
                <Plus :size="16" />
                New coupon
            </button>
        </EmptyState>

        <div class="mt-6">
            <Pagination :links="props.coupons.meta?.links ?? []" :meta="props.coupons.meta ?? {}" />
        </div>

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
                        <h2 class="text-lg font-semibold text-ink">{{ editing ? 'Edit coupon' : 'New coupon' }}</h2>
                        <button type="button" class="rounded-lg p-1 text-muted transition hover:text-ink" aria-label="Close" @click="closeModal">
                            <X :size="18" />
                        </button>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="coupon-code" class="block text-sm font-medium text-ink">Code</label>
                                <input id="coupon-code" v-model="form.code" type="text" :class="fieldClass" placeholder="AUREN10" />
                                <InputError :message="form.errors.code" />
                            </div>
                            <div>
                                <label for="coupon-type" class="block text-sm font-medium text-ink">Type</label>
                                <select id="coupon-type" v-model="form.type" :class="fieldClass">
                                    <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                                </select>
                                <InputError :message="form.errors.type" />
                            </div>
                        </div>

                        <div>
                            <label for="coupon-description" class="block text-sm font-medium text-ink">Description</label>
                            <input id="coupon-description" v-model="form.description" type="text" :class="fieldClass" />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="coupon-value" class="block text-sm font-medium text-ink">
                                    Value {{ form.type === 'percent' ? '(%)' : '($)' }}
                                </label>
                                <input id="coupon-value" v-model="form.value" type="number" step="0.01" min="0" :class="fieldClass" />
                                <InputError :message="form.errors.value" />
                            </div>
                            <div>
                                <label for="coupon-min" class="block text-sm font-medium text-ink">Min subtotal</label>
                                <input id="coupon-min" v-model="form.min_subtotal" type="number" step="0.01" min="0" :class="fieldClass" />
                                <InputError :message="form.errors.min_subtotal" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label for="coupon-max" class="block text-sm font-medium text-ink">Max discount</label>
                                <input id="coupon-max" v-model="form.max_discount" type="number" step="0.01" min="0" :class="fieldClass" />
                                <InputError :message="form.errors.max_discount" />
                            </div>
                            <div>
                                <label for="coupon-usage" class="block text-sm font-medium text-ink">Usage limit</label>
                                <input id="coupon-usage" v-model="form.usage_limit" type="number" min="1" :class="fieldClass" />
                                <InputError :message="form.errors.usage_limit" />
                            </div>
                            <div>
                                <label for="coupon-per-user" class="block text-sm font-medium text-ink">Per user</label>
                                <input id="coupon-per-user" v-model="form.per_user_limit" type="number" min="1" :class="fieldClass" />
                                <InputError :message="form.errors.per_user_limit" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="coupon-start" class="block text-sm font-medium text-ink">Starts at</label>
                                <input id="coupon-start" v-model="form.starts_at" type="date" :class="fieldClass" />
                                <InputError :message="form.errors.starts_at" />
                            </div>
                            <div>
                                <label for="coupon-expires" class="block text-sm font-medium text-ink">Expires at</label>
                                <input id="coupon-expires" v-model="form.expires_at" type="date" :class="fieldClass" />
                                <InputError :message="form.errors.expires_at" />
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
                                {{ editing ? 'Save changes' : 'Create coupon' }}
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
            title="Delete coupon"
            :message="confirming ? `Delete the coupon “${confirming.code}”?` : ''"
            confirm-label="Delete"
            :processing="deleting"
            @confirm="confirmDelete"
            @close="confirming = null"
        />
    </AdminLayout>
</template>
