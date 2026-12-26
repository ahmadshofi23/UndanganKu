<script setup>
import { Head, useForm } from '@inertiajs/vue3';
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

    <div class="flex min-h-dvh items-center justify-center bg-neutral-50 px-5 py-12">
        <div class="w-full max-w-sm">
            <p class="text-center font-display text-h2 text-sage-900">
                Undangan<span class="text-gold-700">Ku</span>
            </p>
            <p class="mt-1 text-center text-sm text-neutral-600">
                Satu langkah lagi
            </p>

            <UiCard class="mt-6 p-6">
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
                    <UiButton type="submit" :disabled="form.processing">
                        Verifikasi
                    </UiButton>
                </form>
            </UiCard>
        </div>
    </div>
</template>
