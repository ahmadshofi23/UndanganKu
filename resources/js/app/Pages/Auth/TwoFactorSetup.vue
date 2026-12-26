<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiInput from '../../Components/Ui/UiInput.vue';

const props = defineProps({
    qr: { type: String, default: null },
    secret: { type: String, default: null },
    recoveryCodes: { type: Array, default: () => [] },
    required: { type: Boolean, default: false },
});

const form = useForm({ code: '' });

function submit() {
    form.post(route('two-factor.confirm'), { onFinish: () => form.reset('code') });
}

function salinKode() {
    navigator.clipboard?.writeText(props.recoveryCodes.join('\n'));
}
</script>

<template>
    <Head title="Pasang verifikasi dua langkah" />

    <div class="flex min-h-dvh items-center justify-center bg-neutral-50 px-5 py-12">
        <div class="w-full max-w-md">
            <p class="text-center font-display text-h2 text-sage-900">
                Undangan<span class="text-gold-700">Ku</span>
            </p>
            <p class="mt-1 text-center text-sm text-neutral-600">
                Verifikasi dua langkah
            </p>

            <UiCard class="mt-6 p-6">
                <p v-if="required" class="rounded-lg bg-sage-50 p-3 text-sm text-sage-900">
                    Peran admin wajib memakai verifikasi dua langkah. Selesaikan
                    langkah ini untuk masuk ke dashboard.
                </p>

                <ol class="mt-4 flex flex-col gap-5 text-sm text-neutral-700">
                    <li>
                        <p class="font-medium text-neutral-900">1. Pindai kode ini</p>
                        <p class="mt-1 text-neutral-600">
                            Pakai Google Authenticator, Authy, atau aplikasi serupa.
                        </p>
                        <!-- eslint-disable-next-line vue/no-v-html -->
                        <div v-if="qr" class="mt-3 inline-block rounded-lg bg-white p-3 ring-1 ring-neutral-200" v-html="qr" />
                    </li>

                    <li>
                        <p class="font-medium text-neutral-900">
                            Tidak bisa memindai? Masukkan kode ini
                        </p>
                        <code class="mt-2 block rounded-lg bg-neutral-100 px-3 py-2 font-mono text-xs tracking-widest break-all">
                            {{ secret }}
                        </code>
                    </li>

                    <li>
                        <p class="font-medium text-neutral-900">2. Simpan kode pemulihan</p>
                        <p class="mt-1 text-neutral-600">
                            Dipakai kalau ponsel Anda hilang. Tiap kode sekali pakai.
                            Simpan di tempat yang bukan ponsel itu.
                        </p>
                        <ul class="mt-2 grid grid-cols-2 gap-1 rounded-lg bg-neutral-100 p-3 font-mono text-xs">
                            <li v-for="kode in recoveryCodes" :key="kode">{{ kode }}</li>
                        </ul>
                        <UiButton type="button" variant="ghost" class="mt-2" @click="salinKode">
                            Salin kode pemulihan
                        </UiButton>
                    </li>
                </ol>

                <form class="mt-6 flex flex-col gap-4 border-t border-neutral-200 pt-5" novalidate @submit.prevent="submit">
                    <UiInput
                        v-model="form.code"
                        label="3. Masukkan kode dari aplikasi"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        required
                        :error="form.errors.code"
                    />
                    <UiButton type="submit" :disabled="form.processing">
                        Aktifkan
                    </UiButton>
                </form>
            </UiCard>
        </div>
    </div>
</template>
