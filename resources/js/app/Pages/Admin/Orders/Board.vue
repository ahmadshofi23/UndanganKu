<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';

const props = defineProps({
    columns: { type: Array, required: true },
    filters: { type: Object, required: true },
    facets: { type: Object, required: true },
});

const view = ref(localStorage.getItem('uk:orders:view') ?? 'board');
const search = ref(props.filters.search ?? '');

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

// Tepi kartu mengikuti urgensi, bukan status — status sudah terwakili
// oleh kolom tempat kartunya berada.
const URGENCY = {
    danger: 'border-l-4 border-l-danger',
    warning: 'border-l-4 border-l-warning',
    normal: 'border-l-4 border-l-transparent',
};

const TONE = {
    info: 'info', success: 'success', warning: 'warning', sage: 'sage',
    'sage-dark': 'sage', gold: 'gold', 'sage-darkest': 'sage', neutral: 'neutral', danger: 'danger',
};

function move(card, status) {
    router.post(route('admin.orders.status', card.code), { status }, { preserveScroll: true });
}

function sisaHari(days) {
    if (days === null) return null;
    if (days < 0) return 'sudah lewat';
    if (days === 0) return 'hari ini';
    return `${days} hari lagi`;
}

// Tampilan tabel butuh daftar datar: <tr> tidak boleh bersarang di <tr>.
const rows = computed(() =>
    props.columns.flatMap((column) =>
        column.cards.map((card) => ({ ...card, column_label: column.label, column_color: column.color })),
    ),
);
</script>

<template>
    <Head title="Pesanan" />

    <div class="px-5 py-8">
        <div class="mx-auto max-w-[1200px]">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h1 class="text-h1">Pesanan</h1>

                <div class="flex rounded-md ring-1 ring-neutral-200" role="group" aria-label="Tampilan">
                    <button
                        type="button"
                        class="min-h-11 rounded-l-md px-4 text-sm"
                        :class="view === 'board' ? 'bg-sage-500 text-white' : 'bg-white text-neutral-600'"
                        :aria-pressed="view === 'board'"
                        @click="setView('board')"
                    >Papan</button>
                    <button
                        type="button"
                        class="min-h-11 rounded-r-md px-4 text-sm"
                        :class="view === 'table' ? 'bg-sage-500 text-white' : 'bg-white text-neutral-600'"
                        :aria-pressed="view === 'table'"
                        @click="setView('table')"
                    >Tabel</button>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-end gap-3">
                <label class="flex flex-col gap-1.5">
                    <span class="text-sm font-medium text-neutral-800">Cari</span>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Kode, nama, atau nomor"
                        class="min-h-11 w-64 rounded-md bg-white px-3 ring-1 ring-inset ring-neutral-200 focus:outline-none focus:ring-sage-500"
                        @input="onSearch"
                    >
                </label>

                <UiSelect
                    label="Paket"
                    placeholder="Semua paket"
                    :model-value="filters.package ?? ''"
                    :options="facets.packages"
                    class="w-48"
                    @update:model-value="(v) => apply({ package: v || null })"
                />

                <UiSelect
                    label="Jenis acara"
                    placeholder="Semua jenis"
                    :model-value="filters.event_type ?? ''"
                    :options="facets.event_types"
                    class="w-48"
                    @update:model-value="(v) => apply({ event_type: v || null })"
                />

                <button
                    type="button"
                    class="min-h-11 rounded-md px-4 text-sm ring-1 ring-inset transition-colors"
                    :class="filters.urgent ? 'bg-danger text-white ring-danger' : 'bg-white text-neutral-600 ring-neutral-200'"
                    :aria-pressed="filters.urgent"
                    @click="apply({ urgent: filters.urgent ? null : 1 })"
                >Hanya yang mendesak</button>
            </div>
        </div>

        <UiEmptyState
            v-if="!rows.length"
            class="mx-auto mt-8 max-w-[1200px]"
            title="Belum ada pesanan"
            description="Pesanan yang masuk dari halaman /pesan akan muncul di sini."
        />

        <!-- Papan -->
        <div v-else-if="view === 'board'" class="mt-6 flex gap-4 overflow-x-auto pb-4">
            <section v-for="column in columns" :key="column.value" class="w-72 shrink-0">
                <h2 class="flex items-center justify-between gap-2 px-1 text-sm font-semibold text-neutral-800">
                    {{ column.label }}
                    <span class="tabular rounded-full bg-neutral-200 px-2 text-xs">{{ column.cards.length }}</span>
                </h2>

                <div class="mt-2 flex flex-col gap-2">
                    <article
                        v-for="card in column.cards"
                        :key="card.id"
                        class="rounded-lg bg-white p-3 shadow-sm ring-1 ring-neutral-200"
                        :class="URGENCY[card.urgency]"
                    >
                        <Link :href="card.url" class="block">
                            <p class="tabular font-mono text-xs text-neutral-600">{{ card.code }}</p>
                            <p class="mt-0.5 font-medium text-neutral-900">{{ card.client }}</p>
                            <p v-if="card.event_date" class="mt-1 text-sm" :class="card.urgency === 'danger' ? 'text-danger' : 'text-neutral-600'">
                                {{ sisaHari(card.days_left) }}
                            </p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <UiBadge>{{ card.package }}</UiBadge>
                                <UiBadge v-if="card.theme" tone="sage">{{ card.theme }}</UiBadge>
                                <UiBadge v-if="card.revisions_used > 0" tone="gold">Revisi {{ card.revisions_used }}×</UiBadge>
                            </div>
                        </Link>

                        <div v-if="card.allowed.length" class="mt-3 border-t border-neutral-200 pt-2">
                            <label class="sr-only" :for="`move-${card.id}`">Pindahkan {{ card.code }}</label>
                            <select
                                :id="`move-${card.id}`"
                                class="min-h-9 w-full rounded-md bg-neutral-50 px-2 text-xs text-neutral-600 ring-1 ring-inset ring-neutral-200"
                                @change="(e) => { move(card, e.target.value); e.target.value = '' }"
                            >
                                <option value="">Pindahkan ke…</option>
                                <option v-for="next in card.allowed" :key="next.value" :value="next.value">
                                    {{ next.label }}
                                </option>
                            </select>
                        </div>
                    </article>

                    <p v-if="!column.cards.length" class="rounded-lg border border-dashed border-neutral-200 px-3 py-6 text-center text-xs text-neutral-400">
                        Kosong
                    </p>
                </div>
            </section>
        </div>

        <!-- Tabel -->
        <div v-else class="mx-auto mt-6 max-w-[1200px] overflow-x-auto rounded-lg bg-white ring-1 ring-neutral-200">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Kode</th>
                        <th scope="col" class="px-4 py-3 font-medium">Client</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 font-medium">Paket</th>
                        <th scope="col" class="px-4 py-3 font-medium">Acara</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    <tr v-for="card in rows" :key="card.id" class="hover:bg-neutral-50">
                        <td class="px-4 py-3"><Link :href="card.url" class="tabular font-mono text-sage-700">{{ card.code }}</Link></td>
                        <td class="px-4 py-3">{{ card.client }}</td>
                        <td class="px-4 py-3"><UiBadge :tone="TONE[card.column_color] ?? 'neutral'">{{ card.column_label }}</UiBadge></td>
                        <td class="px-4 py-3">{{ card.package }}</td>
                        <td class="px-4 py-3" :class="card.urgency === 'danger' && 'text-danger'">{{ sisaHari(card.days_left) ?? '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
