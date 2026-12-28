<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import UiAlert from '../../Components/Ui/UiAlert.vue';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiCopyField from '../../Components/Ui/UiCopyField.vue';
import UiInput from '../../Components/Ui/UiInput.vue';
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
