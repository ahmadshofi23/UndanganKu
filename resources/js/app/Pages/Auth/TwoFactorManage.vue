<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';

defineProps({
    enabled: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
    recoveryCodes: { type: Array, default: () => [] },
    confirmedAt: { type: String, default: null },
});

const page = usePage();
const sukses = computed(() => page.props.flash?.success);

function buatUlang() {
    router.post(route('two-factor.regenerate'), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Verifikasi dua langkah" />

    <AdminLayout>
        <div class="mx-auto max-w-2xl">
            <h1 class="font-display text-h2 text-sage-900">Verifikasi dua langkah</h1>

            <p v-if="sukses" class="mt-4 rounded-lg bg-sage-50 p-3 text-sm text-sage-900">
                {{ sukses }}
            </p>

            <UiCard class="mt-6 p-6">
                <p class="text-sm text-neutral-700">
                    <span class="font-medium text-neutral-900">Status:</span>
                    {{ enabled ? 'Aktif' : 'Belum aktif' }}
                    <span v-if="confirmedAt" class="text-neutral-500">· sejak {{ confirmedAt }}</span>
                </p>
                <p v-if="required" class="mt-2 text-sm text-neutral-600">
                    Wajib untuk peran admin dan tidak bisa dimatikan.
                </p>
            </UiCard>

            <UiCard class="mt-4 p-6">
                <h2 class="font-medium text-neutral-900">Kode pemulihan</h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Sisa {{ recoveryCodes.length }} kode. Tiap kode sekali pakai.
                </p>
                <ul class="mt-3 grid grid-cols-2 gap-1 rounded-lg bg-neutral-100 p-3 font-mono text-xs">
                    <li v-for="kode in recoveryCodes" :key="kode">{{ kode }}</li>
                </ul>
                <UiButton type="button" variant="ghost" class="mt-3" @click="buatUlang">
                    Buat kode baru
                </UiButton>
                <p class="mt-2 text-xs text-neutral-500">
                    Membuat kode baru membatalkan semua kode lama.
                </p>
            </UiCard>
        </div>
    </AdminLayout>
</template>
