<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';

const props = defineProps({
    profile: {
        type: Object,
        default: () => ({ name: '', email: '', phone: '' }),
    },
});

const profileForm = useForm({
    name: props.profile.name ?? '',
    email: props.profile.email ?? '',
    phone: props.profile.phone ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const saveProfile = () => {
    profileForm.patch('/account/profile', { preserveScroll: true });
};

const savePassword = () => {
    passwordForm.put('/account/profile/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};
</script>

<template>
    <Head title="Profile" />

    <AccountLayout title="Profile" subtitle="Update your personal details and password.">
        <div class="space-y-8">
            <form class="rounded-2xl border border-black/5 bg-surface p-6 sm:p-8" @submit.prevent="saveProfile">
                <h2 class="text-lg font-semibold text-ink">Personal details</h2>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <TextInput v-model="profileForm.name" name="name" label="Full name" autocomplete="name" />
                    <TextInput v-model="profileForm.email" name="email" label="Email address" type="email" autocomplete="email" />
                    <TextInput v-model="profileForm.phone" name="phone" label="Phone (optional)" autocomplete="tel" />
                </div>

                <div class="mt-6 flex items-center gap-4">
                    <div class="w-40">
                        <PrimaryButton :loading="profileForm.processing">Save changes</PrimaryButton>
                    </div>
                    <Transition
                        enter-active-class="transition duration-150"
                        enter-from-class="opacity-0"
                        leave-active-class="transition duration-150"
                        leave-to-class="opacity-0"
                    >
                        <span v-if="profileForm.recentlySuccessful" class="text-sm text-emerald-600">Saved</span>
                    </Transition>
                </div>
            </form>

            <form class="rounded-2xl border border-black/5 bg-surface p-6 sm:p-8" @submit.prevent="savePassword">
                <h2 class="text-lg font-semibold text-ink">Password</h2>
                <p class="mt-1 text-sm text-muted">Choose a strong password of at least 8 characters.</p>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <TextInput
                            v-model="passwordForm.current_password"
                            name="current_password"
                            label="Current password"
                            type="password"
                            autocomplete="current-password"
                        />
                        <InputError :message="passwordForm.errors.current_password" />
                    </div>
                    <TextInput
                        v-model="passwordForm.password"
                        name="password"
                        label="New password"
                        type="password"
                        autocomplete="new-password"
                    />
                    <TextInput
                        v-model="passwordForm.password_confirmation"
                        name="password_confirmation"
                        label="Confirm new password"
                        type="password"
                        autocomplete="new-password"
                    />
                </div>

                <div class="mt-6 flex items-center gap-4">
                    <div class="w-40">
                        <PrimaryButton :loading="passwordForm.processing">Update password</PrimaryButton>
                    </div>
                    <Transition
                        enter-active-class="transition duration-150"
                        enter-from-class="opacity-0"
                        leave-active-class="transition duration-150"
                        leave-to-class="opacity-0"
                    >
                        <span v-if="passwordForm.recentlySuccessful" class="text-sm text-emerald-600">Updated</span>
                    </Transition>
                </div>
            </form>
        </div>
    </AccountLayout>
</template>
