<script setup>
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CalendarClock,
    Clock,
    Image,
    Inbox,
    MessageSquare,
    Wallet,
    Wrench,
} from 'lucide-vue-next';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiEmptyState from '../../Components/Ui/UiEmptyState.vue';
import UiPage from '../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../Components/Ui/UiPageHeader.vue';
import UiSection from '../../Components/Ui/UiSection.vue';
import UiStat from '../../Components/Ui/UiStat.vue';
import UiTable from '../../Components/Ui/UiTable.vue';
import { rupiah, sisaHari, tanggal } from '../../Lib/format';

defineProps({
    stats: { type: Object, required: true },
    upcoming: { type: Array, required: true },
    needsAction: { type: Object, required: true },
});

const KOLOM = [
    { key: 'code', label: 'Kode', width: '8.5rem' },
    { key: 'client', label: 'Client' },
    { key: 'event_date', label: 'Tanggal acara' },
    { key: 'days_left', label: 'Sisa waktu' },
    { key: 'status_label', label: 'Status' },
];
</script>

<template>
    <Head title="Ringkasan" />

    <UiPage>
        <UiPageHeader
            title="Ringkasan"
            description="Keadaan pekerjaan hari ini: apa yang masuk, apa yang jatuh tempo, dan apa yang menunggu Anda."
        />

        <UiSection>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <UiStat
                    label="Pesanan baru"
                    :value="stats.new_orders"
                    hint="7 hari terakhir"
                    :icon="Inbox"
                    tone="brand"
                    :href="route('admin.orders.index')"
                />
                <UiStat label="Perlu dikerjakan" :value="stats.to_work_on" :icon="Wrench" />
                <UiStat
                    label="Menunggu review customer"
                    :value="stats.awaiting_review"
                    tone="warning"
                    :icon="Clock"
                />
                <UiStat
                    label="Pendapatan bulan ini"
                    :value="rupiah(stats.revenue_this_month)"
                    tone="success"
                    :icon="Wallet"
                />
            </div>
        </UiSection>

        <UiSection
            title="Acara Terdekat"
            description="Ini deadline yang sebenarnya — 30 hari ke depan, yang paling dekat di atas."
        >
            <UiTable
                v-if="upcoming.length"
                :columns="KOLOM"
                :rows="upcoming"
                row-key="code"
                empty-title="Tidak ada acara dalam 30 hari ke depan"
            >
                <template #cell-code="{ row }">
                    <Link :href="row.url" class="tabular font-mono text-brand-700 hover:underline">{{ row.code }}</Link>
                </template>

                <template #cell-client="{ row }">
                    <span class="font-medium text-neutral-900">{{ row.client }}</span>
                </template>

                <template #cell-event_date="{ row }">
                    <span class="tabular whitespace-nowrap text-neutral-600">{{ tanggal(row.event_date) }}</span>
                </template>

                <template #cell-days_left="{ row }">
                    <!-- Yang berisiko ditandai ikon juga, bukan warna merah saja. -->
                    <span
                        class="inline-flex items-center gap-1.5 whitespace-nowrap font-medium"
                        :class="row.at_risk ? 'text-danger' : 'text-neutral-700'"
                    >
                        <AlertTriangle v-if="row.at_risk" class="size-4 shrink-0" aria-hidden="true" />
                        {{ sisaHari(row.days_left) }}
                        <span v-if="row.at_risk" class="sr-only">belum terbit</span>
                    </span>
                </template>

                <template #cell-status_label="{ row }">
                    <span class="text-neutral-600">{{ row.status_label }}</span>
                </template>
            </UiTable>

            <UiEmptyState
                v-else
                :icon="CalendarClock"
                title="Tidak ada acara dalam 30 hari ke depan"
                description="Begitu ada pesanan dengan tanggal acara dalam 30 hari, ia muncul di sini lebih dulu."
            />
        </UiSection>

        <UiSection title="Butuh Tindakan" description="Empat hal yang paling sering tertinggal.">
            <div class="grid items-start gap-4 lg:grid-cols-2">
                <UiCard title="Menunggu data lebih dari 7 hari" padding="sm">
                    <ul v-if="needsAction.stale_waiting_data.length" class="flex flex-col divide-y divide-neutral-200">
                        <li v-for="item in needsAction.stale_waiting_data" :key="item.code" class="py-2 first:pt-0 last:pb-0">
                            <Link :href="item.url" class="flex flex-wrap items-baseline gap-x-2 text-sm hover:underline">
                                <span class="tabular font-mono text-xs text-neutral-600">{{ item.code }}</span>
                                <span class="font-medium text-neutral-900">{{ item.client }}</span>
                                <span class="tabular ml-auto text-xs text-warning">{{ item.days }} hari</span>
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-neutral-600">Tidak ada yang tertahan. Bagus.</p>
                </UiCard>

                <UiCard title="Akan kedaluwarsa 14 hari lagi" padding="sm">
                    <ul v-if="needsAction.expiring_soon.length" class="flex flex-col divide-y divide-neutral-200">
                        <li v-for="item in needsAction.expiring_soon" :key="item.slug" class="py-2 first:pt-0 last:pb-0">
                            <Link :href="item.url" class="flex flex-wrap items-baseline gap-x-2 text-sm hover:underline">
                                <span class="font-medium text-neutral-900">{{ item.title }}</span>
                                <span class="tabular ml-auto text-xs text-neutral-600">{{ tanggal(item.expires_at) }}</span>
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-neutral-600">Tidak ada yang mendekati kedaluwarsa.</p>
                </UiCard>

                <UiStat
                    label="Ucapan menunggu moderasi"
                    :value="needsAction.wishes_pending"
                    :icon="MessageSquare"
                    :tone="needsAction.wishes_pending > 0 ? 'warning' : 'neutral'"
                />

                <UiStat
                    label="Foto belum diproses"
                    :value="needsAction.media_unprocessed"
                    :icon="Image"
                    :tone="needsAction.media_unprocessed > 0 ? 'warning' : 'neutral'"
                    :hint="needsAction.media_unprocessed > 0
                        ? 'Dikirim pada ukuran asli. Jalankan: php artisan media:process'
                        : null"
                />
            </div>
        </UiSection>
    </UiPage>
</template>
