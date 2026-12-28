<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';
import StatusBanner from '@/Components/Form/StatusBanner.vue';

defineProps({
    status: {
        type: String,
        default: '',
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post('/forgot-password');
};
</script>

<template>
    <Head title="Reset password" />

    <AuthLayout
        title="Reset your password"
        subtitle="Enter your email and we'll send you a secure link to set a new password."
    >
        <StatusBanner :status="status" />

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <TextInput
                    v-model="form.email"
                    name="email"
                    label="Email address"
                    type="email"
                    autocomplete="username"
                    required
                    autofocus
                />
                <InputError :message="form.errors.email" />
            </div>

            <PrimaryButton :loading="form.processing">Email password reset link</PrimaryButton>
        </form>

        <p class="mt-8 text-center text-sm text-muted">
            Remembered it?
            <Link href="/login" class="font-medium text-accent hover:underline">Back to sign in</Link>
        </p>
    </AuthLayout>
</template>
