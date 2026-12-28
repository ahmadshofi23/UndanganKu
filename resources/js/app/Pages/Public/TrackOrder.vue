<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import UiAlert from '../../Components/Ui/UiAlert.vue';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiCopyField from '../../Components/Ui/UiCopyField.vue';
import UiInput from '../../Components/Ui/UiInput.vue';
import UiStat from '../../Components/Ui/UiStat.vue';
import { ORDER_TONE, toneOf } from '../../Lib/tone';
import { tanggalPanjang as tanggal, waktu } from '../../Lib/format';

const props = defineProps({
    order: { type: Object, default: null },
    notFound: { type: Boolean, default: false },
    submitted: { type: Object, default: null },
});

const form = useForm({
    code: props.submitted?.code ?? '',
    phone: '',
});

const analytics = computed(() => props.order?.analytics ?? null);

/*
 * Tinggi batang diukur terhadap hari tersibuk, bukan terhadap angka
 * tetap: undangan dengan 20 tamu dan undangan dengan 500 tamu sama-sama
 * perlu terbaca bentuk sebarannya.
 */
const puncak = computed(
    () => Math.max(1, ...(analytics.value?.daily ?? []).map((d) => d.visits)),
);

function tinggi(visits) {
    // Minimal 2% supaya hari dengan satu kunjungan tetap terlihat ada,
    // tapi hari nol benar-benar kosong.
    return visits === 0 ? 0 : Math.max(2, Math.round((visits / puncak.value) * 100));
}

const STATUS = {
    inquiry: { note: 'Kami akan menghubungi Anda lewat WhatsApp' },
    paid: { note: 'Tautan pengisian data sedang kami siapkan' },
    waiting_data: { note: 'Silakan lengkapi data undangan' },
    data_received: { note: 'Pesanan Anda masuk antrean pengerjaan' },
    in_progress: { note: 'Tim sedang menyusun undangan Anda' },
    in_review: { note: 'Silakan cek dan setujui undangan Anda' },
    approved: { note: 'Undangan akan segera diterbitkan' },
    published: { note: 'Undangan aktif dan siap dibagikan' },
    expired: { note: 'Hubungi kami untuk perpanjangan' },
    cancelled: { note: null },
    archived: { note: null },
};

function submit() {
    form.post(route('order.track.lookup'), { preserveScroll: true });
}

</script>

<template>
    <Head title="Cek Status Pesanan" />

    <div class="section-y mx-auto max-w-(--container-form) px-5 md:px-8">
        <h1 class="text-h1">Cek Status Pesanan</h1>
        <p class="mt-4 text-body-lg text-neutral-600">
            Masukkan kode pesanan dan nomor WhatsApp yang Anda pakai saat memesan.
        </p>

        <UiCard class="mt-8" padding="lg">
            <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
                <UiInput
                    v-model="form.code"
                    label="Kode Pesanan"
                    required
                    placeholder="UK-XXXXX"
                    :error="form.errors.code"
                />
                <UiInput
                    v-model="form.phone"
                    label="Nomor WhatsApp"
                    type="tel"
                    required
                    :error="form.errors.phone"
                    placeholder="0812 3456 7890"
                />
                <UiButton type="submit" block :loading="form.processing">Cek Status</UiButton>
            </form>
        </UiCard>

        <UiCard v-if="order" class="mt-6 flex flex-col gap-5" padding="lg">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <UiCopyField :value="order.code" label="Kode Pesanan" class="flex-1" />
                <UiBadge dot :tone="toneOf(ORDER_TONE, order.status)">{{ order.status_label }}</UiBadge>
            </div>

            <UiAlert v-if="STATUS[order.status]?.note" tone="info">
                {{ STATUS[order.status].note }}
            </UiAlert>

            <dl class="grid gap-3 border-t border-neutral-200 pt-5 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-neutral-600">Paket</dt>
                    <dd class="text-neutral-900">{{ order.package }}</dd>
                </div>
                <div v-if="order.theme">
                    <dt class="text-sm text-neutral-600">Tema</dt>
                    <dd class="text-neutral-900">{{ order.theme }}</dd>
                </div>
                <div v-if="order.event_date">
                    <dt class="text-sm text-neutral-600">Tanggal Acara</dt>
                    <dd class="text-neutral-900">{{ tanggal(order.event_date) }}</dd>
                </div>
                <div v-if="order.created_at">
                    <dt class="text-sm text-neutral-600">Dipesan</dt>
                    <dd class="text-neutral-900">{{ tanggal(order.created_at) }}</dd>
                </div>
            </dl>

            <div v-if="order.expires_at" class="border-t border-neutral-200 pt-5">
                <h2 class="font-sans text-sm font-medium text-neutral-900">Masa Aktif</h2>

                <p class="mt-2 text-sm text-neutral-600">
                    <template v-if="order.expired">
                        Undangan sudah tidak bisa dibuka tamu sejak
                        <strong class="text-neutral-900">{{ tanggal(order.expires_at) }}</strong>.
                        Hubungi kami lewat WhatsApp untuk memperpanjangnya.
                    </template>
                    <template v-else>
                        Undangan aktif sampai
                        <strong class="text-neutral-900">{{ tanggal(order.expires_at) }}</strong>
                        <template v-if="order.expires_in_days !== null">
                            ({{ order.expires_in_days }} hari lagi)</template>.
                    </template>
                </p>
            </div>

            <div v-if="analytics" class="border-t border-neutral-200 pt-5">
                <h2 class="font-sans text-sm font-medium text-neutral-900">Undangan Anda</h2>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <UiStat
                        label="Sudah membuka"
                        :value="`${analytics.summary.opened} / ${analytics.summary.invited}`"
                        :hint="`${analytics.summary.views} kali dibuka seluruhnya`"
                    />
                    <UiStat
                        label="Belum membuka"
                        :value="analytics.summary.not_opened"
                        :tone="analytics.summary.not_opened > 0 ? 'warning' : 'neutral'"
                        hint="Bisa diingatkan lagi"
                    />
                    <UiStat
                        label="Menyatakan hadir"
                        :value="analytics.summary.attending"
                        :hint="`${analytics.summary.headcount} orang`"
                    />
                    <UiStat label="Ucapan" :value="analytics.summary.wishes" />
                </div>

                <!-- Hanya kalau ada isinya: buku ucapan kosong bukan
                     kenang-kenangan, cuma sampul. -->
                <a
                    v-if="analytics.summary.wishes > 0 && order.wish_book_url"
                    :href="order.wish_book_url"
                    class="mt-4 inline-flex items-center gap-2 rounded-md border border-neutral-300 px-3 py-2 text-sm text-neutral-900 transition hover:border-brand-700 hover:text-brand-700"
                >
                    Unduh buku ucapan (PDF)
                </a>

                <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-1 text-sm text-neutral-600">
                    <div class="flex gap-1.5">
                        <dt>Tidak hadir</dt>
                        <dd class="text-neutral-900">{{ analytics.summary.declined }}</dd>
                    </div>
                    <div class="flex gap-1.5">
                        <dt>Masih ragu</dt>
                        <dd class="text-neutral-900">{{ analytics.summary.unsure }}</dd>
                    </div>
                    <div class="flex gap-1.5">
                        <dt>Belum menjawab</dt>
                        <dd class="text-neutral-900">{{ analytics.summary.no_reply }}</dd>
                    </div>
                </dl>

                <div v-if="analytics.daily?.length" class="mt-6">
                    <h3 class="font-sans text-xs text-neutral-600">Kunjungan 14 hari terakhir</h3>

                    <div class="mt-3 flex h-24 items-end gap-1">
                        <!-- Batangnya anak langsung: tinggi persen hanya
                             terpakai kalau induknya punya tinggi pasti, dan
                             pembungkus setinggi-auto membuat semuanya rata
                             nol. -->
                        <div
                            v-for="hari in analytics.daily"
                            :key="hari.date"
                            class="flex-1 rounded-t-sm bg-brand-700"
                            :style="{ height: `${tinggi(hari.visits)}%` }"
                            :title="`${hari.label}: ${hari.visits} kunjungan`"
                        />
                    </div>

                    <!-- Hanya ujung-ujungnya yang diberi label: empat belas
                         tanggal berdempetan tidak terbaca di layar ponsel. -->
                    <div class="mt-1.5 flex justify-between text-xs text-neutral-600">
                        <span>{{ analytics.daily[0].label }}</span>
                        <span>{{ analytics.daily[analytics.daily.length - 1].label }}</span>
                    </div>
                </div>
            </div>

            <div v-if="order.timeline?.length" class="border-t border-neutral-200 pt-5">
                <h2 class="font-sans text-sm font-medium text-neutral-900">Riwayat Pesanan</h2>

                <ol class="mt-4 flex flex-col gap-0">
                    <li
                        v-for="(item, i) in order.timeline"
                        :key="`${item.at}-${i}`"
                        class="relative flex gap-3 pb-5 last:pb-0"
                    >
                        <!--
                            Garis digambar oleh tiap baris kecuali yang
                            terakhir, supaya tidak menjuntai di bawah titik
                            penghabisan.
                        -->
                        <span
                            v-if="i < order.timeline.length - 1"
                            class="absolute top-4 bottom-0 left-[5px] w-px bg-neutral-200"
                            aria-hidden="true"
                        />
                        <span
                            class="relative mt-1.5 size-[11px] shrink-0 rounded-full border-2"
                            :class="i === order.timeline.length - 1
                                ? 'border-brand-700 bg-brand-700'
                                : 'border-neutral-200 bg-neutral-0'"
                            aria-hidden="true"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-neutral-900">{{ item.label }}</p>
                            <p class="mt-0.5 text-xs text-neutral-600">
                                {{ waktu(item.at) }} · {{ item.by }}
                            </p>
                        </div>
                    </li>
                </ol>
            </div>

            <div v-if="order.invitation_url" class="border-t border-neutral-200 pt-5">
                <UiCopyField :value="order.invitation_url" label="Alamat Undangan" />
            </div>
        </UiCard>

        <UiAlert v-else-if="notFound" tone="warning" title="Pesanan tidak ditemukan" class="mt-6">
            Kode pesanan dan nomor WhatsApp tidak cocok. Periksa lagi, atau
            hubungi kami langsung lewat WhatsApp.
        </UiAlert>
    </div>
</template>
