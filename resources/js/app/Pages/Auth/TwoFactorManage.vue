<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import { RefreshCw } from 'lucide-vue-next';
import UiAlert from '../../Components/Ui/UiAlert.vue';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiPage from '../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../Components/Ui/UiPageHeader.vue';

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
        <UiPage width="prose">
            <UiPageHeader
                title="Keamanan Akun"
                description="Verifikasi dua langkah dan kode pemulihan untuk akun Anda."
                :breadcrumb="[
                    { label: 'Ringkasan', href: route('admin.dashboard') },
                    { label: 'Keamanan Akun' },
                ]"
            />

            <UiAlert v-if="sukses" tone="success" class="mt-6">{{ sukses }}</UiAlert>

            <UiCard title="Verifikasi dua langkah" class="mt-6">
                <div class="flex flex-wrap items-center gap-3">
                    <UiBadge dot :tone="enabled ? 'success' : 'warning'">
                        {{ enabled ? 'Aktif' : 'Belum aktif' }}
                    </UiBadge>
                    <p v-if="confirmedAt" class="text-sm text-neutral-600">Sejak {{ confirmedAt }}</p>
                </div>
                <p v-if="required" class="mt-3 text-sm text-neutral-600">
                    Wajib untuk peran admin dan tidak bisa dimatikan.
                </p>
            </UiCard>

            <UiCard title="Kode pemulihan" class="mt-4">
                <p class="text-sm text-neutral-600">
                    Sisa <span class="tabular font-medium text-neutral-900">{{ recoveryCodes.length }}</span>
                    kode. Tiap kode sekali pakai.
                </p>
                <ul class="mt-3 grid grid-cols-2 gap-1 rounded-md bg-neutral-100 p-3 font-mono text-xs text-neutral-800">
                    <li v-for="kode in recoveryCodes" :key="kode" class="tabular">{{ kode }}</li>
                </ul>
                <UiButton type="button" variant="secondary" class="mt-4" :icon="RefreshCw" @click="buatUlang">
                    Buat kode baru
                </UiButton>
                <p class="mt-2 text-xs text-neutral-600">
                    Membuat kode baru membatalkan semua kode lama.
                </p>
            </UiCard>
        </UiPage>
    </AdminLayout>
</template>
