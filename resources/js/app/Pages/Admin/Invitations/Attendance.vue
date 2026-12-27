<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiStat from '../../../Components/Ui/UiStat.vue';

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

/*
 * Polling, bukan WebSocket. Satu proses lagi yang harus tetap hidup
 * adalah harga yang tidak sebanding untuk penghitung yang berubah
 * beberapa kali semenit — dan halaman ini dibuka justru saat tidak ada
 * yang sempat memperbaiki proses yang mati.
 */
const JEDA_MS = 8000;
let timer = null;

async function segarkan() {
    // Tab yang tersembunyi tidak perlu disegarkan; laptop panitia sering
    // ditinggal terbuka sepanjang acara.
    if (document.visibilityState !== 'visible') {
        return;
    }

    try {
        const res = await fetch(props.urls.data, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (!res.ok) {
            gagal.value = true;
            return;
        }

        const { data } = await res.json();
        summary.value = data.summary;
        categories.value = data.categories;
        recent.value = data.recent;
        segarPada.value = new Date();
        gagal.value = false;
    } catch {
        gagal.value = true;
    }
}

onMounted(() => {
    timer = setInterval(segarkan, JEDA_MS);
    // Panitia yang kembali ke tab ini ingin angka sekarang, bukan angka
    // delapan detik lagi.
    document.addEventListener('visibilitychange', segarkan);
});

onBeforeUnmount(() => {
    clearInterval(timer);
    document.removeEventListener('visibilitychange', segarkan);
});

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

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <Link :href="urls.guests" class="text-sm text-sage-700 hover:underline">← Kelola Tamu</Link>
                <h1 class="mt-1 font-display text-h1">Kehadiran Hari H</h1>
                <p class="mt-1 text-sm text-neutral-600">{{ invitation.title }}</p>
            </div>

            <div class="flex items-center gap-3">
                <span class="text-xs text-neutral-600">
                    <template v-if="gagal">Gagal menyegarkan — mencoba lagi…</template>
                    <template v-else>Disegarkan {{ jam }}</template>
                </span>
                <a
                    :href="urls.export"
                    class="min-h-11 rounded-md bg-sage-500 px-4 py-2.5 text-sm text-white hover:bg-sage-600"
                >
                    Ekspor XLSX
                </a>
            </div>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <UiStat
                label="Tamu hadir"
                :value="`${summary.checked_in} / ${summary.invited}`"
                :hint="`${persen}% dari daftar undangan`"
            />
            <UiStat
                label="Orang di lokasi"
                :value="summary.headcount"
                :hint="`Kuota undangan ${summary.quota} orang`"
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
            />
            <UiStat
                label="Datang tanpa RSVP hadir"
                :value="summary.unexpected"
                hint="Di luar perkiraan katering"
            />
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_1fr]">
            <UiCard class="p-5">
                <h2 class="text-h3">Baru Datang</h2>

                <UiEmptyState
                    v-if="recent.length === 0"
                    class="mt-4"
                    title="Belum ada tamu yang check-in"
                    description="Angka di halaman ini mulai bergerak begitu petugas memindai QR tamu pertama."
                />

                <ul v-else class="mt-4 divide-y divide-neutral-200">
                    <li v-for="item in recent" :key="item.id" class="flex items-start justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-neutral-900">{{ item.name }}</p>
                            <p v-if="meta(item)" class="mt-0.5 text-xs text-neutral-600">{{ meta(item) }}</p>
                        </div>
                        <div class="flex flex-shrink-0 items-center gap-2">
                            <UiBadge tone="sage">{{ item.headcount }} orang</UiBadge>
                            <span class="tabular text-xs text-neutral-600">{{ item.time }}</span>
                        </div>
                    </li>
                </ul>
            </UiCard>

            <UiCard class="p-5">
                <h2 class="text-h3">Per Kategori</h2>

                <UiEmptyState
                    v-if="categories.length === 0"
                    class="mt-4"
                    title="Belum ada tamu"
                />

                <ul v-else class="mt-4 flex flex-col gap-4">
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
                                class="h-full rounded-full bg-sage-500"
                                :style="{ width: `${row.invited === 0 ? 0 : (row.checked_in / row.invited) * 100}%` }"
                            ></div>
                        </div>
                    </li>
                </ul>
            </UiCard>
        </div>

        <p class="mt-6 text-xs text-neutral-600">
            Angka disegarkan otomatis tiap 8 detik selama tab ini terlihat.
            Ekspor XLSX memuat seluruh tamu beserta RSVP, waktu check-in, dan
            siapa petugas yang mencatatnya.
        </p>
    </div>
</template>
