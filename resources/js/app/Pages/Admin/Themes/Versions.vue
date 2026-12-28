<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { CheckCircle2 } from 'lucide-vue-next';
import UiAlert from '../../../Components/Ui/UiAlert.vue';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import UiSection from '../../../Components/Ui/UiSection.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiTable from '../../../Components/Ui/UiTable.vue';
import { THEME_TONE, toneOf } from '../../../Lib/tone';

const props = defineProps({
    theme: { type: Object, required: true },
    versions: { type: Array, required: true },
    dari: { type: Number, default: null },
    ke: { type: Number, default: null },
    diff: { type: Object, default: null },
    target: { type: Number, default: null },
    tertinggal: { type: Array, required: true },
});

const pilihan = computed(() =>
    props.versions.map((v) => ({
        value: v.version,
        label: `v${v.version} · ${v.statusLabel}`,
    })),
);

function banding(dari, ke) {
    router.get(
        route('admin.themes.versions', props.theme.slug),
        { dari, ke },
        { preserveState: true, preserveScroll: true },
    );
}

const nada = {
    added: 'success',
    removed: 'danger',
    variant: 'info',
    enabled: 'warning',
    moved: 'neutral',
    options: 'neutral',
};

const kata = {
    added: 'Ditambah',
    removed: 'Dihapus',
    variant: 'Varian',
    enabled: 'Nyala/mati',
    moved: 'Urutan',
    options: 'Opsi',
};

const adaBeda = computed(
    () => (props.diff?.sections.length ?? 0) + (props.diff?.tokens.length ?? 0) > 0,
);

// --- Pindah versi --------------------------------------------------------
const dipilih = ref([]);
const memindah = ref(false);

const bisaDipindah = computed(() => props.tertinggal.filter((u) => !u.beku));
const semua = computed(
    () =>
        bisaDipindah.value.length > 0 && dipilih.value.length === bisaDipindah.value.length,
);

function togglesSemua() {
    dipilih.value = semua.value ? [] : bisaDipindah.value.map((u) => u.slug);
}

function toggle(slug) {
    dipilih.value = dipilih.value.includes(slug)
        ? dipilih.value.filter((s) => s !== slug)
        : [...dipilih.value, slug];
}

const adaYangTayang = computed(() =>
    props.tertinggal.some((u) => dipilih.value.includes(u.slug) && u.live),
);

function pindah() {
    memindah.value = true;
    router.post(
        route('admin.themes.versions.move', props.theme.slug),
        { slugs: dipilih.value },
        {
            preserveScroll: true,
            onFinish: () => {
                memindah.value = false;
                dipilih.value = [];
            },
        },
    );
}
const KOLOM = [
    { key: 'pick', label: 'Pilih', width: '3rem', srOnly: true },
    { key: 'title', label: 'Undangan' },
    { key: 'status', label: 'Status' },
    { key: 'version', label: 'Versi', align: 'end' },
];
</script>

<template>
    <UiPage width="prose">
        <Head :title="`Versi ${theme.name}`" />

        <UiPageHeader
            :title="`Versi ${theme.name}`"
            description="Riwayat versi tema, bandingan antar versi, dan pemindahan undangan yang masih tertinggal di versi lama."
            :breadcrumb="[
                { label: 'Tema', href: route('admin.themes.index') },
                { label: theme.name },
            ]"
        />

        <!-- Riwayat ------------------------------------------------------ -->
        <UiSection title="Riwayat">
            <ul class="flex flex-col gap-2">
                <li
                    v-for="v in versions"
                    :key="v.version"
                    class="rounded-lg bg-white px-4 py-3.5 ring-1 ring-neutral-200"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="tabular font-mono text-sm font-medium text-neutral-900">v{{ v.version }}</span>
                        <!-- Draf memakai nada emas, bukan "bukan-hijau": draf
                             adalah keadaan tersendiri, bukan ketiadaan terbit. -->
                        <UiBadge dot :tone="v.status === 'draft' ? 'brass' : toneOf(THEME_TONE, v.status)">
                            {{ v.statusLabel }}
                        </UiBadge>
                        <span class="text-sm text-neutral-600">
                            <span class="tabular">{{ v.usage }}</span> undangan<template v-if="v.publishedAt">
                                · terbit {{ v.publishedAt }}</template
                            >
                        </span>
                    </div>
                    <p v-if="v.changelog" class="mt-1.5 text-sm text-neutral-800">
                        {{ v.changelog }}
                    </p>
                    <p v-else class="mt-1.5 text-sm text-neutral-600">Belum ada catatan.</p>
                </li>
            </ul>
        </UiSection>

        <!-- Banding ------------------------------------------------------ -->
        <UiSection v-if="versions.length > 1" title="Bandingkan">
            <UiCard>
            <div class="flex flex-wrap items-end gap-3">
                <UiSelect
                    label="Dari versi"
                    :options="pilihan"
                    :model-value="dari"
                    @update:model-value="banding($event, ke)"
                />
                <UiSelect
                    label="Ke versi"
                    :options="pilihan"
                    :model-value="ke"
                    @update:model-value="banding(dari, $event)"
                />
            </div>

            <p v-if="dari === ke" class="mt-4 text-sm text-neutral-600">
                Pilih dua versi yang berbeda.
            </p>

            <UiAlert v-else-if="!adaBeda" tone="info" class="mt-4">
                Tidak ada beda yang terbaca antara v{{ dari }} dan v{{ ke }}.
            </UiAlert>

            <template v-else>
                <div v-if="diff.sections.length > 0" class="mt-5">
                    <h3 class="card-title">Section</h3>
                    <ul class="mt-2 flex flex-col gap-1.5">
                        <li
                            v-for="(b, i) in diff.sections"
                            :key="`${b.key}-${b.change}-${i}`"
                            class="flex flex-wrap items-center gap-2 text-sm"
                        >
                            <UiBadge :tone="nada[b.change]">{{ kata[b.change] }}</UiBadge>
                            <span class="font-medium">{{ b.label }}</span>
                            <span class="text-neutral-600">{{ b.detail }}</span>
                        </li>
                    </ul>
                </div>

                <div v-if="diff.tokens.length > 0" class="mt-5">
                    <h3 class="card-title">Token</h3>
                    <ul class="mt-2 flex flex-col gap-1.5">
                        <li
                            v-for="(b, i) in diff.tokens"
                            :key="`${b.label}-${i}`"
                            class="flex flex-wrap items-center gap-2 text-sm"
                        >
                            <span class="font-medium">{{ b.label }}</span>
                            <span class="text-neutral-600">{{ b.from }} → {{ b.to }}</span>
                            <span
                                v-if="b.change === 'color'"
                                class="inline-flex gap-1"
                                aria-hidden="true"
                            >
                                <span
                                    class="size-4 rounded-sm ring-1 ring-inset ring-neutral-300"
                                    :style="{ background: b.from }"
                                />
                                <span
                                    class="size-4 rounded-sm ring-1 ring-inset ring-neutral-300"
                                    :style="{ background: b.to }"
                                />
                            </span>
                        </li>
                    </ul>
                </div>
            </template>
            </UiCard>
        </UiSection>

        <!-- Undangan tertinggal ------------------------------------------ -->
        <UiSection title="Undangan di versi lama">
            <UiEmptyState
                v-if="tertinggal.length === 0"
                :icon="CheckCircle2"
                title="Semua undangan sudah di versi terbit"
                description="Tidak ada yang perlu dipindahkan."
            />

            <template v-else>
                <!-- Peringatan di atas tabel, bukan di bawah tombol: yang
                     membaca setelah mengklik sudah terlambat. -->
                <UiAlert tone="warning" title="Pindah versi terlihat oleh tamu">
                    Memindahkan mengubah tampilan undangan yang sudah dibagikan ke tamu.
                    Bandingkan versinya dulu di atas.
                </UiAlert>

                <UiTable
                    class="mt-4"
                    :columns="KOLOM"
                    :rows="tertinggal"
                    row-key="slug"
                    empty-title="Tidak ada undangan tertinggal"
                >
                    <template #header-pick>
                        <input
                            type="checkbox"
                            class="size-4 cursor-pointer rounded accent-brand-800"
                            :checked="semua"
                            :disabled="bisaDipindah.length === 0"
                            aria-label="Pilih semua undangan"
                            @change="togglesSemua"
                        >
                    </template>

                    <template #cell-pick="{ row }">
                        <input
                            type="checkbox"
                            class="size-4 cursor-pointer rounded accent-brand-800 disabled:cursor-not-allowed"
                            :checked="dipilih.includes(row.slug)"
                            :disabled="row.beku"
                            :aria-label="`Pilih ${row.title}`"
                            @change="toggle(row.slug)"
                        >
                    </template>

                    <template #cell-title="{ row }">
                        <span class="font-medium text-neutral-900">{{ row.title }}</span>
                        <span class="text-neutral-600"> /{{ row.slug }}</span>
                        <p v-if="row.beku" class="mt-1 max-w-prose text-xs text-neutral-600">
                            Susunan section ditimpa khusus untuk undangan ini, jadi
                            pindah versi tidak akan mengubah tata letaknya. Hapus
                            dulu penimpaannya di editor undangan.
                        </p>
                    </template>

                    <template #cell-status="{ row }">
                        <UiBadge dot :tone="row.live ? 'success' : 'neutral'">{{ row.statusLabel }}</UiBadge>
                    </template>

                    <template #cell-version="{ row }">
                        <span class="tabular font-mono text-neutral-600">v{{ row.version }}</span>
                    </template>
                </UiTable>

                <div class="mt-5 flex flex-col gap-3">
                    <UiAlert v-if="target === null" tone="danger">
                        Tema ini belum punya versi terbit untuk dituju.
                    </UiAlert>
                    <UiAlert v-else-if="adaYangTayang" tone="warning">
                        Ada undangan yang sedang tayang di pilihan ini — tamu akan langsung
                        melihat tampilan barunya.
                    </UiAlert>

                    <div>
                        <UiButton
                            :disabled="dipilih.length === 0 || target === null"
                            :loading="memindah"
                            @click="pindah"
                        >
                            Pindahkan {{ dipilih.length }} undangan ke v{{ target }}
                        </UiButton>
                    </div>
                </div>
            </template>
        </UiSection>
    </UiPage>
</template>
