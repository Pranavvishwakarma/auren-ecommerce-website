<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import InputError from '@/Components/Form/InputError.vue';
import PrimaryButton from '@/Components/Form/PrimaryButton.vue';
import StatusBanner from '@/Components/Form/StatusBanner.vue';

defineProps({
    canResetPassword: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Sign in" />

    <AuthLayout title="Welcome back" subtitle="Sign in to continue to your AUREN account.">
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

            <div>
                <TextInput
                    v-model="form.password"
                    name="password"
                    label="Password"
                    type="password"
                    autocomplete="current-password"
                    required
                />
                <InputError :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-muted">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        name="remember"
                        class="h-4 w-4 rounded border-black/20 text-accent focus:ring-accent/30"
                    />
                    Remember me
                </label>

                <Link
                    v-if="canResetPassword"
                    href="/forgot-password"
                    class="text-sm font-medium text-accent hover:underline"
                >
                    Forgot password?
                </Link>
            </div>

            <PrimaryButton :loading="form.processing">Sign in</PrimaryButton>
        </form>

        <p class="mt-8 text-center text-sm text-muted">
            New to AUREN?
            <Link href="/register" class="font-medium text-accent hover:underline">Create an account</Link>
        </p>
    </AuthLayout>
</template>
