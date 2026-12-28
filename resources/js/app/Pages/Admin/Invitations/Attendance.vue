<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import {
    CalendarCheck, Download, QrCode, TriangleAlert, UserCheck, UserPlus, Users,
} from 'lucide-vue-next';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import UiSection from '../../../Components/Ui/UiSection.vue';
import UiStat from '../../../Components/Ui/UiStat.vue';
import { mulaiPolling } from '../../../Lib/rekapPolling';

const props = defineProps({
    invitation: { type: Object, required: true },
    summary: { type: Object, required: true },
    categories: { type: Array, required: true },
    recent: { type: Array, required: true },
    urls: { type: Object, required: true },
});

const summary = ref(props.summary);
const categories = ref(props.categories);
const recent = ref(props.recent);
const segarPada = ref(new Date());
const gagal = ref(false);

let polling = null;

onMounted(() => {
    polling = mulaiPolling({
        url: props.urls.data,
        terima: (data) => {
            summary.value = data.summary;
            categories.value = data.categories;
            recent.value = data.recent;
            segarPada.value = new Date();
        },
        gagal: (ya) => { gagal.value = ya; },
    });
});

onBeforeUnmount(() => polling?.hentikan());

const persen = computed(() => (summary.value.invited === 0
    ? 0
    : Math.round((summary.value.checked_in / summary.value.invited) * 100)));

/*
 * Dirangkai, bukan dironce di template: tamu tanpa kategori akan
 * menyisakan pemisah menggantung di depan baris.
 */
function meta(item) {
    return [
        item.category,
        item.table_number ? `Meja ${item.table_number}` : null,
        item.by ? `oleh ${item.by}` : null,
    ].filter(Boolean).join(' · ');
}

const jam = computed(() => segarPada.value.toLocaleTimeString('id-ID', {
    hour: '2-digit', minute: '2-digit', second: '2-digit',
}));
</script>

<template>
    <Head :title="`Kehadiran — ${invitation.title}`" />

    <UiPage>
        <UiPageHeader
            title="Kehadiran Hari H"
            :description="invitation.title"
            :breadcrumb="[
                { label: 'Pesanan', href: route('admin.orders.index') },
                { label: 'Tamu', href: urls.guests },
                { label: 'Kehadiran' },
            ]"
        >
            <template #actions>
                <!--
                    Keadaan polling ditulis sebagai kalimat, bukan titik
                    berwarna: saat acara berjalan panitia perlu tahu persis
                    kapan angkanya terakhir benar.
                -->
                <span
                    class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
                    :class="gagal
                        ? 'bg-warning/10 text-warning ring-warning/25'
                        : 'bg-success/10 text-success ring-success/25'"
                    role="status"
                    aria-live="polite"
                >
                    <span
                        class="size-1.5 rounded-full"
                        :class="gagal ? 'bg-warning' : 'bg-success'"
                        aria-hidden="true"
                    />
                    <template v-if="gagal">Gagal menyegarkan — mencoba lagi…</template>
                    <template v-else>Disegarkan {{ jam }}</template>
                </span>

                <UiButton :href="urls.export" external :icon="Download">Ekspor XLSX</UiButton>
            </template>
        </UiPageHeader>

        <UiSection>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <UiStat
                label="Tamu hadir"
                :value="`${summary.checked_in} / ${summary.invited}`"
                :hint="`${persen}% dari daftar undangan`"
                tone="success"
                :icon="UserCheck"
            />
            <UiStat
                label="Orang di lokasi"
                :value="summary.headcount"
                :hint="`Kuota undangan ${summary.quota} orang`"
                tone="brand"
                :icon="Users"
            />
            <!--
                Dua angka ini yang paling berguna saat acara berjalan:
                kursi yang disiapkan tapi kosong, dan tamu yang datang
                tanpa menyatakan hadir — itu yang membuat katering meleset.
            -->
            <UiStat
                label="Menyatakan hadir, belum datang"
                :value="summary.expected_absent"
                tone="warning"
                hint="Bisa dihubungi panitia"
                :icon="TriangleAlert"
            />
            <UiStat
                label="Datang tanpa RSVP hadir"
                :value="summary.unexpected"
                hint="Di luar perkiraan katering"
                :icon="UserPlus"
            />
            </div>
        </UiSection>

        <UiSection>
            <div class="grid items-start gap-5 lg:grid-cols-2">
            <UiCard title="Baru Datang" padding="sm">
                <UiEmptyState
                    v-if="recent.length === 0"
                    :icon="QrCode"
                    title="Belum ada tamu yang check-in"
                    description="Angka di halaman ini mulai bergerak begitu petugas memindai QR tamu pertama."
                />

                <ul v-else class="divide-y divide-neutral-200">
                    <li v-for="item in recent" :key="item.id" class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-neutral-900">{{ item.name }}</p>
                            <p v-if="meta(item)" class="mt-0.5 text-xs text-neutral-600">{{ meta(item) }}</p>
                        </div>
                        <div class="flex flex-shrink-0 items-center gap-2">
                            <UiBadge tone="brand">{{ item.headcount }} orang</UiBadge>
                            <span class="tabular text-xs text-neutral-600">{{ item.time }}</span>
                        </div>
                    </li>
                </ul>
            </UiCard>

            <UiCard title="Per Kategori" padding="sm">
                <UiEmptyState
                    v-if="categories.length === 0"
                    :icon="CalendarCheck"
                    title="Belum ada tamu"
                    description="Kategori muncul begitu daftar tamu diisi."
                />

                <ul v-else class="flex flex-col gap-4">
                    <li v-for="row in categories" :key="row.name">
                        <div class="flex items-baseline justify-between gap-3">
                            <span class="text-sm font-medium text-neutral-900">{{ row.name }}</span>
                            <span class="tabular text-sm text-neutral-700">
                                {{ row.checked_in }} / {{ row.invited }}
                                <span class="text-neutral-600">· {{ row.headcount }} orang</span>
                            </span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-neutral-100">
                            <div
                                class="h-full rounded-full bg-brand-800 transition-[width] duration-300 ease-out"
                                :style="{ width: `${row.invited === 0 ? 0 : (row.checked_in / row.invited) * 100}%` }"
                             />
                        </div>
                    </li>
                </ul>
            </UiCard>
            </div>
        </UiSection>

        <p class="mt-6 text-xs text-neutral-600">
            Angka disegarkan otomatis tiap 8 detik selama tab ini terlihat.
            Ekspor XLSX memuat seluruh tamu beserta RSVP, waktu check-in, dan
            siapa petugas yang mencatatnya.
        </p>
    </UiPage>
</template>
