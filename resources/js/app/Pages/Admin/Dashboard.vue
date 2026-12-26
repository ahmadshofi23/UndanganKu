<script setup>
import { Head, Link } from '@inertiajs/vue3';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiEmptyState from '../../Components/Ui/UiEmptyState.vue';
import UiStat from '../../Components/Ui/UiStat.vue';

defineProps({
    stats: { type: Object, required: true },
    upcoming: { type: Array, required: true },
    needsAction: { type: Object, required: true },
});

function rupiah(value) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
}

function tanggal(value) {
    return new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

function sisaHari(days) {
    if (days === null) return '';
    if (days < 0) return 'sudah lewat';
    if (days === 0) return 'hari ini';
    return `${days} hari lagi`;
}
</script>

<template>
    <Head title="Ringkasan" />

    <div class="mx-auto max-w-[1200px] px-5 py-8">
        <h1 class="text-h1">Ringkasan</h1>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <UiStat label="Pesanan baru" :value="stats.new_orders" hint="7 hari terakhir" />
            <UiStat label="Perlu dikerjakan" :value="stats.to_work_on" />
            <UiStat label="Menunggu review customer" :value="stats.awaiting_review" tone="warning" />
            <UiStat label="Pendapatan bulan ini" :value="rupiah(stats.revenue_this_month)" tone="success" />
        </div>

        <section class="mt-10">
            <h2 class="text-h2">Acara Terdekat</h2>
            <p class="mt-1 text-sm text-neutral-600">
                Ini deadline yang sebenarnya — 30 hari ke depan, yang paling dekat di atas.
            </p>

            <UiCard v-if="upcoming.length" class="mt-4 overflow-hidden">
                <ul class="divide-y divide-neutral-200">
                    <li v-for="item in upcoming" :key="item.code">
                        <Link :href="item.url" class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-3 hover:bg-neutral-50">
                            <span
                                class="inline-block size-2 shrink-0 rounded-full"
                                :class="item.at_risk ? 'bg-danger' : 'bg-success'"
                                aria-hidden="true"
                            />
                            <span class="tabular font-mono text-sm text-neutral-600">{{ item.code }}</span>
                            <span class="flex-1 font-medium text-neutral-900">{{ item.client }}</span>
                            <span class="text-sm text-neutral-600">{{ tanggal(item.event_date) }}</span>
                            <span
                                class="text-sm font-medium"
                                :class="item.at_risk ? 'text-danger' : 'text-neutral-600'"
                            >{{ sisaHari(item.days_left) }}</span>
                            <span class="text-sm text-neutral-600">{{ item.status_label }}</span>
                            <span v-if="item.at_risk" class="sr-only">belum terbit</span>
                        </Link>
                    </li>
                </ul>
            </UiCard>

            <UiEmptyState v-else class="mt-4" title="Tidak ada acara dalam 30 hari ke depan" />
        </section>

        <section class="mt-10">
            <h2 class="text-h2">Butuh Tindakan</h2>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <UiCard class="p-5">
                    <h3 class="text-h3">Menunggu data lebih dari 7 hari</h3>
                    <ul v-if="needsAction.stale_waiting_data.length" class="mt-3 flex flex-col gap-2">
                        <li v-for="item in needsAction.stale_waiting_data" :key="item.code">
                            <Link :href="item.url" class="text-sage-700 hover:underline">
                                {{ item.code }} — {{ item.client }}
                            </Link>
                            <span class="text-sm text-neutral-600"> ({{ item.days }} hari)</span>
                        </li>
                    </ul>
                    <p v-else class="mt-3 text-sm text-neutral-600">Belum ada data di sini.</p>
                </UiCard>

                <UiCard class="p-5">
                    <h3 class="text-h3">Akan kedaluwarsa 14 hari lagi</h3>
                    <ul v-if="needsAction.expiring_soon.length" class="mt-3 flex flex-col gap-2">
                        <li v-for="item in needsAction.expiring_soon" :key="item.slug">
                            <Link :href="item.url" class="text-sage-700 hover:underline">{{ item.title }}</Link>
                            <span class="text-sm text-neutral-600"> — {{ tanggal(item.expires_at) }}</span>
                        </li>
                    </ul>
                    <p v-else class="mt-3 text-sm text-neutral-600">Belum ada data di sini.</p>
                </UiCard>

                <UiCard class="p-5">
                    <h3 class="text-h3">Ucapan menunggu moderasi</h3>
                    <p class="tabular mt-2 font-display text-h2">{{ needsAction.wishes_pending }}</p>
                </UiCard>

                <UiCard class="p-5">
                    <h3 class="text-h3">Foto belum diproses</h3>
                    <p class="tabular mt-2 font-display text-h2" :class="needsAction.media_unprocessed > 0 && 'text-warning'">
                        {{ needsAction.media_unprocessed }}
                    </p>
                    <p v-if="needsAction.media_unprocessed > 0" class="mt-1 text-sm text-neutral-600">
                        Foto tanpa varian WebP dikirim pada ukuran aslinya. Jalankan
                        <code class="font-mono text-xs">php artisan media:process</code>.
                    </p>
                </UiCard>
            </div>
        </section>
    </div>
</template>
