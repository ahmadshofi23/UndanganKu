<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Flame, Inbox, LayoutGrid, Table2 } from 'lucide-vue-next';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import UiSearchInput from '../../../Components/Ui/UiSearchInput.vue';
import UiSegmented from '../../../Components/Ui/UiSegmented.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiTable from '../../../Components/Ui/UiTable.vue';
import { COLOR_TONE, URGENCY_EDGE, toneOf } from '../../../Lib/tone';
import { sisaHari } from '../../../Lib/format';

const props = defineProps({
    columns: { type: Array, required: true },
    filters: { type: Object, required: true },
    facets: { type: Object, required: true },
});

const view = ref(localStorage.getItem('uk:orders:view') ?? 'board');
const search = ref(props.filters.search ?? '');

const TAMPILAN = [
    { value: 'board', label: 'Papan', icon: LayoutGrid },
    { value: 'table', label: 'Tabel', icon: Table2 },
];

function setView(value) {
    view.value = value;
    localStorage.setItem('uk:orders:view', value);
}

function apply(patch) {
    router.get(route('admin.orders.index'), { ...props.filters, ...patch }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

let searchTimer = null;
function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => apply({ search: search.value || null }), 350);
}

function move(card, status) {
    router.post(route('admin.orders.status', card.code), { status }, { preserveScroll: true });
}

// Tampilan tabel butuh daftar datar: <tr> tidak boleh bersarang di <tr>.
const rows = computed(() =>
    props.columns.flatMap((column) =>
        column.cards.map((card) => ({ ...card, column_label: column.label, column_color: column.color })),
    ),
);

const total = computed(() => rows.value.length);

const KOLOM = [
    { key: 'code', label: 'Kode', width: '8.5rem' },
    { key: 'client', label: 'Client' },
    { key: 'status', label: 'Status' },
    { key: 'package', label: 'Paket' },
    { key: 'event', label: 'Acara' },
];
</script>

<template>
    <Head title="Pesanan" />

    <UiPage :width="view === 'board' ? 'wide' : 'page'">
        <UiPageHeader
            title="Pesanan"
            :description="`${total} pesanan aktif. Pindahkan kartu lewat pilihan di kakinya; urutan status tidak bisa dilompati.`"
        >
            <template #actions>
                <UiSegmented
                    label="Tampilan"
                    :options="TAMPILAN"
                    :model-value="view"
                    @update:model-value="setView"
                />
            </template>

            <!--
                Toolbar filter dipisah dari judul dan dibungkus satu baris
                rapat. Dulu kolom cari dibuat manual dengan tinggi berbeda
                dari UiSelect di sebelahnya, jadi dasarnya tidak sejajar.
            -->
            <template #toolbar>
                <!--
                    Grid, bukan flex-wrap. Dengan flex-wrap tiap kontrol
                    membungkus sendiri-sendiri dan barisnya jadi bergerigi;
                    dengan grid, kolomnya tetap sejajar di tiap breakpoint.
                -->
                <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,18rem)_11rem_11rem_auto]">
                    <UiSearchInput
                        v-model="search"
                        label="Cari pesanan"
                        placeholder="Kode, nama, atau nomor"
                        @input="onSearch"
                        @cleared="apply({ search: null })"
                    />

                    <UiSelect
                        label="Paket"
                        placeholder="Semua paket"
                        :model-value="filters.package ?? ''"
                        :options="facets.packages"
                        @update:model-value="(v) => apply({ package: v || null })"
                    />

                    <UiSelect
                        label="Jenis acara"
                        placeholder="Semua jenis"
                        :model-value="filters.event_type ?? ''"
                        :options="facets.event_types"
                        @update:model-value="(v) => apply({ event_type: v || null })"
                    />

                    <button
                        type="button"
                        class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-md px-4 text-sm font-medium ring-1 ring-inset transition-colors duration-[120ms]"
                        :class="filters.urgent
                            ? 'bg-danger text-white ring-danger'
                            : 'bg-white text-neutral-700 ring-neutral-200 hover:bg-neutral-50'"
                        :aria-pressed="Boolean(filters.urgent)"
                        @click="apply({ urgent: filters.urgent ? null : 1 })"
                    >
                        <Flame class="size-4" aria-hidden="true" />
                        Hanya yang mendesak
                    </button>
                </div>
            </template>
        </UiPageHeader>

        <UiEmptyState
            v-if="!total"
            class="mt-8"
            :icon="Inbox"
            title="Belum ada pesanan"
            description="Pesanan yang masuk dari halaman /pesan akan muncul di sini. Kalau filter sedang aktif, coba longgarkan dulu."
        />

        <!-- Papan -->
        <div v-else-if="view === 'board'" class="-mx-5 mt-8 flex gap-4 overflow-x-auto px-5 pb-4 md:-mx-8 md:px-8">
            <section v-for="column in columns" :key="column.value" class="flex w-[17.5rem] shrink-0 flex-col">
                <h2 class="flex items-center justify-between gap-2 px-1 pb-2.5 text-sm font-semibold text-neutral-800">
                    <span class="inline-flex items-center gap-2">
                        <span
                            class="size-2 rounded-full"
                            :class="{
                                info: 'bg-info', success: 'bg-success', warning: 'bg-warning',
                                danger: 'bg-danger', brass: 'bg-brass-500', neutral: 'bg-neutral-400',
                            }[toneOf(COLOR_TONE, column.color)] ?? 'bg-brand-800'"
                            aria-hidden="true"
                        />
                        {{ column.label }}
                    </span>
                    <span class="tabular rounded-full bg-neutral-200 px-2 py-0.5 text-xs text-neutral-700">
                        {{ column.cards.length }}
                    </span>
                </h2>

                <div class="flex flex-col gap-2">
                    <!-- Tepi kartu mengikuti urgensi, bukan status — status sudah
                         terwakili oleh kolom tempat kartunya berada. -->
                    <article
                        v-for="card in column.cards"
                        :key="card.id"
                        class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-neutral-200 transition-shadow duration-[120ms] hover:shadow-md"
                        :class="URGENCY_EDGE[card.urgency]"
                    >
                        <Link :href="card.url" class="block p-3">
                            <p class="tabular font-mono text-xs text-neutral-600">{{ card.code }}</p>
                            <p class="mt-1 font-medium text-neutral-900">{{ card.client }}</p>
                            <p
                                v-if="card.event_date"
                                class="mt-1 text-sm"
                                :class="card.urgency === 'danger' ? 'font-medium text-danger' : 'text-neutral-600'"
                            >{{ sisaHari(card.days_left) }}</p>

                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                <UiBadge>{{ card.package }}</UiBadge>
                                <UiBadge v-if="card.theme" tone="brand">{{ card.theme }}</UiBadge>
                                <UiBadge v-if="card.revisions_used > 0" tone="brass">Revisi {{ card.revisions_used }}×</UiBadge>
                            </div>
                        </Link>

                        <div v-if="card.allowed.length" class="border-t border-neutral-200 bg-neutral-50 px-3 py-2">
                            <label class="sr-only" :for="`move-${card.id}`">Pindahkan {{ card.code }}</label>
                            <select
                                :id="`move-${card.id}`"
                                class="min-h-9 w-full cursor-pointer rounded-sm bg-white px-2 text-xs text-neutral-700 ring-1 ring-inset ring-neutral-200 focus:ring-brand-800 focus:outline-none"
                                @change="(e) => { move(card, e.target.value); e.target.value = '' }"
                            >
                                <option value="">Pindahkan ke…</option>
                                <option v-for="next in card.allowed" :key="next.value" :value="next.value">
                                    {{ next.label }}
                                </option>
                            </select>
                        </div>
                    </article>

                    <p
                        v-if="!column.cards.length"
                        class="rounded-lg border border-dashed border-neutral-300 px-3 py-7 text-center text-xs text-neutral-600"
                    >Kosong</p>
                </div>
            </section>
        </div>

        <!-- Tabel -->
        <div v-else class="mt-8">
            <UiTable :columns="KOLOM" :rows="rows" empty-title="Tidak ada pesanan yang cocok">
                <template #cell-code="{ row }">
                    <Link :href="row.url" class="tabular font-mono text-brand-700 hover:underline">{{ row.code }}</Link>
                </template>

                <template #cell-client="{ row }">
                    <span class="font-medium text-neutral-900">{{ row.client }}</span>
                </template>

                <template #cell-status="{ row }">
                    <UiBadge dot :tone="toneOf(COLOR_TONE, row.column_color)">{{ row.column_label }}</UiBadge>
                </template>

                <template #cell-package="{ row }">
                    <span class="text-neutral-600">{{ row.package }}</span>
                </template>

                <template #cell-event="{ row }">
                    <span
                        class="tabular whitespace-nowrap"
                        :class="row.urgency === 'danger' ? 'font-medium text-danger' : 'text-neutral-600'"
                    >{{ sisaHari(row.days_left) ?? '—' }}</span>
                </template>
            </UiTable>
        </div>
    </UiPage>
</template>
