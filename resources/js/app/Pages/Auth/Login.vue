<script setup>
import { Head, useForm } from '@inertiajs/vue3';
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

    <div class="flex min-h-dvh items-center justify-center bg-neutral-50 px-5 py-12">
        <div class="w-full max-w-sm">
            <p class="text-center font-display text-h2 text-sage-900">
                Undangan<span class="text-gold-700">Ku</span>
            </p>
            <p class="mt-1 text-center text-sm text-neutral-600">Masuk ke dashboard admin</p>

            <UiCard class="mt-6 p-6">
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

                    <label class="flex items-center gap-2 text-sm text-neutral-800">
                        <input v-model="form.remember" type="checkbox" class="size-4 rounded accent-sage-500">
                        Ingat saya
                    </label>

                    <UiButton type="submit" size="lg" :loading="form.processing">Masuk</UiButton>
                </form>
            </UiCard>
        </div>
    </div>
</template>
