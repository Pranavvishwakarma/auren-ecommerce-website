<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Create account" />

    <AuthLayout title="Create your account" subtitle="One account for orders, wishlists, and faster checkout.">
        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <TextInput
                    v-model="form.name"
                    name="name"
                    label="Full name"
                    autocomplete="name"
                    required
                    autofocus
                />
                <InputError :message="form.errors.name" />
            </div>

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
                    v-model="form.phone"
                    name="phone"
                    label="Phone (optional)"
                    type="tel"
                    autocomplete="tel"
                    placeholder="+1 555 000 0000"
                />
                <InputError :message="form.errors.phone" />
            </div>

            <div>
                <TextInput
                    v-model="form.password"
                    name="password"
                    label="Password"
                    type="password"
                    autocomplete="new-password"
                    required
                />
                <InputError :message="form.errors.password" />
            </div>

            <div>
                <TextInput
                    v-model="form.password_confirmation"
                    name="password_confirmation"
                    label="Confirm password"
                    type="password"
                    autocomplete="new-password"
                    required
                />
                <InputError :message="form.errors.password_confirmation" />
            </div>

            <PrimaryButton :loading="form.processing">Create account</PrimaryButton>
        </form>

        <p class="mt-8 text-center text-sm text-muted">
            Already have an account?
            <Link href="/login" class="font-medium text-accent hover:underline">Sign in</Link>
        </p>
    </AuthLayout>
</template>
