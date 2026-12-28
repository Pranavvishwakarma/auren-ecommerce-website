<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { MapPin, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    addresses: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    label: '',
    full_name: '',
    phone: '',
    line1: '',
    line2: '',
    city: '',
    state: '',
    postal_code: '',
    country: 'United States',
    is_default_shipping: false,
    is_default_billing: false,
});

const showForm = ref(false);
const editingId = ref(null);
const pendingDelete = ref(null);
const deleting = ref(false);

const openCreate = () => {
    form.reset();
    form.clearErrors();
    editingId.value = null;
    showForm.value = true;
};

const openEdit = (address) => {
    form.clearErrors();
    editingId.value = address.id;
    form.label = address.label ?? '';
    form.full_name = address.full_name;
    form.phone = address.phone;
    form.line1 = address.line1;
    form.line2 = address.line2 ?? '';
    form.city = address.city;
    form.state = address.state ?? '';
    form.postal_code = address.postal_code;
    form.country = address.country;
    form.is_default_shipping = address.is_default_shipping;
    form.is_default_billing = address.is_default_billing;
    showForm.value = true;
};

const closeForm = () => {
    showForm.value = false;
    editingId.value = null;
};

const save = () => {
    if (editingId.value) {
        form.patch(`/account/addresses/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => closeForm(),
        });

        return;
    }

    form.post('/account/addresses', {
        preserveScroll: true,
        onSuccess: () => closeForm(),
    });
};

const confirmDelete = (address) => {
    pendingDelete.value = address;
};

const destroy = () => {
    if (!pendingDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(`/account/addresses/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            pendingDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Addresses" />

    <AccountLayout title="Addresses" subtitle="Save the places you ship to most often.">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-ink">Saved addresses</h2>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-ink px-4 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                @click="openCreate"
            >
                <Plus :size="16" />
                Add address
            </button>
        </div>

        <div v-if="showForm" class="mt-6 rounded-2xl border border-black/5 bg-surface p-6 sm:p-8">
            <h3 class="text-base font-semibold text-ink">{{ editingId ? 'Edit address' : 'New address' }}</h3>

            <form class="mt-6" @submit.prevent="save">
                <div class="grid gap-5 sm:grid-cols-2">
                    <TextInput v-model="form.label" name="label" label="Label (optional)" placeholder="Home, Office…" />
                    <TextInput v-model="form.full_name" name="address_full_name" label="Recipient" autocomplete="name" />
                    <TextInput v-model="form.phone" name="address_phone" label="Phone" autocomplete="tel" />
                    <TextInput v-model="form.country" name="address_country" label="Country" autocomplete="country-name" />
                    <div class="sm:col-span-2">
                        <TextInput v-model="form.line1" name="address_line1" label="Address line 1" autocomplete="address-line1" />
                    </div>
                    <div class="sm:col-span-2">
                        <TextInput v-model="form.line2" name="address_line2" label="Address line 2 (optional)" autocomplete="address-line2" />
                    </div>
                    <TextInput v-model="form.city" name="address_city" label="City" autocomplete="address-level2" />
                    <TextInput v-model="form.state" name="address_state" label="State / Region (optional)" autocomplete="address-level1" />
                    <TextInput v-model="form.postal_code" name="address_postal_code" label="Postal code" autocomplete="postal-code" />
                </div>

                <div class="mt-6 flex flex-wrap gap-6">
                    <label class="inline-flex items-center gap-2 text-sm text-ink">
                        <input v-model="form.is_default_shipping" type="checkbox" class="rounded border-black/20 text-accent" />
                        Default shipping address
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-ink">
                        <input v-model="form.is_default_billing" type="checkbox" class="rounded border-black/20 text-accent" />
                        Default billing address
                    </label>
                </div>

                <InputError :message="Object.values(form.errors)[0]" class="mt-4" />

                <div class="mt-6 flex items-center gap-3">
                    <div class="w-36">
                        <PrimaryButton :loading="form.processing">Save address</PrimaryButton>
                    </div>
                    <button type="button" class="text-sm text-muted transition hover:text-ink" @click="closeForm">Cancel</button>
                </div>
            </form>
        </div>

        <ul v-if="props.addresses.length" class="mt-6 grid gap-4 sm:grid-cols-2">
            <li v-for="address in props.addresses" :key="address.id" class="rounded-2xl border border-black/5 p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-ink">
                            {{ address.label || address.full_name }}
                        </p>
                        <p class="mt-1 text-sm text-muted">{{ address.full_name }}</p>
                        <p class="text-sm text-muted">{{ address.formatted }}</p>
                        <p class="text-sm text-muted">{{ address.phone }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button
                            type="button"
                            class="rounded-lg p-2 text-muted transition hover:bg-surface hover:text-ink"
                            aria-label="Edit address"
                            @click="openEdit(address)"
                        >
                            <Pencil :size="16" />
                        </button>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-muted transition hover:bg-surface hover:text-red-600"
                            aria-label="Delete address"
                            @click="confirmDelete(address)"
                        >
                            <Trash2 :size="16" />
                        </button>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    <span v-if="address.is_default_shipping" class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                        Default shipping
                    </span>
                    <span v-if="address.is_default_billing" class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700">
                        Default billing
                    </span>
                </div>
            </li>
        </ul>

        <EmptyState
            v-else-if="!showForm"
            title="No addresses saved"
            message="Add an address to speed up checkout next time."
            :icon="MapPin"
        >
            <button
                type="button"
                class="inline-flex rounded-lg bg-ink px-5 py-2.5 text-sm font-medium text-white transition hover:bg-night"
                @click="openCreate"
            >
                Add your first address
            </button>
        </EmptyState>

        <ConfirmationDialog
            :open="pendingDelete !== null"
            :processing="deleting"
            title="Delete this address?"
            message="You can always add it again later."
            confirm-label="Delete"
            @confirm="destroy"
            @close="pendingDelete = null"
        />
    </AccountLayout>
</template>
