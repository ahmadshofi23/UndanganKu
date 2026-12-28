<script setup>
/*
 * Tabel dasbor. Dulu tiga halaman (Board, Guests, Versions) menulis
 * <table> sendiri dengan padding, border, dan gaya kepala yang berbeda,
 * dan tidak satu pun punya empty state di dalam tabelnya.
 *
 * Kolom dideklarasikan lewat prop; isi selnya lewat slot `cell-<key>`,
 * jadi halaman tetap bebas menaruh tautan atau badge di dalam sel.
 */
defineProps({
    // [{ key, label, align?: 'start'|'end'|'center', numeric?: bool,
    //    width?: string, srOnly?: bool }]
    columns: { type: Array, required: true },
    rows: { type: Array, required: true },
    rowKey: { type: String, default: 'id' },
    emptyTitle: { type: String, default: 'Belum ada data' },
    emptyDescription: { type: String, default: null },
    // Baris bisa diklik → beri cursor dan latar hover yang jelas.
    interactive: { type: Boolean, default: true },
});

const ALIGN = { start: 'text-left', end: 'text-right', center: 'text-center' };
</script>

<template>
    <div class="overflow-hidden rounded-lg bg-white ring-1 ring-neutral-200">
        <!-- Gulir mendatar hanya di sini, bukan di seluruh halaman. -->
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="border-b border-neutral-200 bg-neutral-100">
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            scope="col"
                            :style="column.width ? { width: column.width } : undefined"
                            class="px-4 py-3.5 text-xs font-semibold tracking-[0.06em] text-neutral-700 uppercase whitespace-nowrap"
                            :class="ALIGN[column.align] ?? ALIGN.start"
                        >
                            <!-- Slot header dipakai untuk kolom yang isinya
                                 bukan teks, misalnya centang "pilih semua". -->
                            <slot :name="`header-${column.key}`">
                                <span :class="column.srOnly && 'sr-only'">{{ column.label }}</span>
                            </slot>
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-line">
                    <tr
                        v-for="row in rows"
                        :key="row[rowKey]"
                        class="transition-colors duration-[120ms]"
                        :class="interactive && 'hover:bg-brand-50/60'"
                    >
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            class="px-4 py-3.5 align-middle text-neutral-800"
                            :class="[
                                ALIGN[column.align] ?? ALIGN.start,
                                column.numeric && 'tabular whitespace-nowrap',
                            ]"
                        >
                            <slot :name="`cell-${column.key}`" :row="row">{{ row[column.key] ?? '—' }}</slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Empty state wajib ada di setiap tabel (dokumen 05 §5). -->
        <div v-if="!rows.length" class="flex flex-col items-center gap-2 px-6 py-14 text-center">
            <p class="font-display text-h3 text-neutral-900">{{ emptyTitle }}</p>
            <p v-if="emptyDescription" class="max-w-prose text-sm text-neutral-600">{{ emptyDescription }}</p>
            <div v-if="$slots.empty" class="mt-2">
                <slot name="empty" />
            </div>
        </div>
    </div>
</template>
