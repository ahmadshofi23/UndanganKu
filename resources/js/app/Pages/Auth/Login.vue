<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiInput from '../../Components/Ui/UiInput.vue';

const form = useForm({ email: '', password: '', remember: false });

function submit() {
    // Kata sandi tidak boleh tertinggal di memori form setelah gagal.
    form.post(route('login'), { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head title="Masuk" />

    <AuthLayout title="Masuk" subtitle="Masuk ke dashboard admin">
            <UiCard padding="lg">
                <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
                    <UiInput
                        v-model="form.email"
                        label="Email"
                        type="email"
                        required
                        autocomplete="username"
                        :error="form.errors.email"
                    />
                    <UiInput
                        v-model="form.password"
                        label="Kata Sandi"
                        type="password"
                        required
                        autocomplete="current-password"
                        :error="form.errors.password"
                    />

                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-neutral-800">
                        <input v-model="form.remember" type="checkbox" class="size-4 cursor-pointer rounded accent-brand-800">
                        Ingat saya
                    </label>

                    <UiButton type="submit" size="lg" block :loading="form.processing">Masuk</UiButton>
                </form>
            </UiCard>
    </AuthLayout>
</template>
