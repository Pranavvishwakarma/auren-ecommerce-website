<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';

const props = defineProps({
    email: {
        type: String,
        default: '',
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Set new password" />

    <AuthLayout title="Set a new password" subtitle="Choose a strong password to secure your AUREN account.">
        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <TextInput
                    v-model="form.email"
                    name="email"
                    label="Email address"
                    type="email"
                    autocomplete="username"
                    required
                />
                <InputError :message="form.errors.email" />
            </div>

            <div>
                <TextInput
                    v-model="form.password"
                    name="password"
                    label="New password"
                    type="password"
                    autocomplete="new-password"
                    required
                    autofocus
                />
                <InputError :message="form.errors.password" />
            </div>

            <div>
                <TextInput
                    v-model="form.password_confirmation"
                    name="password_confirmation"
                    label="Confirm new password"
                    type="password"
                    autocomplete="new-password"
                    required
                />
                <InputError :message="form.errors.password_confirmation" />
            </div>

            <PrimaryButton :loading="form.processing">Reset password</PrimaryButton>
        </form>

        <p class="mt-8 text-center text-sm text-muted">
            <Link href="/login" class="font-medium text-accent hover:underline">Back to sign in</Link>
        </p>
    </AuthLayout>
</template>
