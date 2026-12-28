<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiInput from '../../Components/Ui/UiInput.vue';

const form = useForm({ code: '' });

function submit() {
    form.post(route('two-factor.verify'), { onFinish: () => form.reset('code') });
}
</script>

<template>
    <Head title="Verifikasi" />

    <AuthLayout title="Verifikasi dua langkah" subtitle="Satu langkah lagi">
            <UiCard padding="lg">
                <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
                    <UiInput
                        v-model="form.code"
                        label="Kode dari aplikasi autentikator"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        autofocus
                        required
                        :error="form.errors.code"
                        hint="Kehilangan ponsel? Masukkan salah satu kode pemulihan Anda di sini."
                    />
                    <UiButton type="submit" block :loading="form.processing">
                        Verifikasi
                    </UiButton>
                </form>
            </UiCard>
    </AuthLayout>
</template>
