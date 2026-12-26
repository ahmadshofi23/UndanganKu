<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiCopyField from '../../Components/Ui/UiCopyField.vue';
import UiInput from '../../Components/Ui/UiInput.vue';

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
    inquiry: { tone: 'info', note: 'Kami akan menghubungi Anda lewat WhatsApp' },
    paid: { tone: 'success', note: 'Tautan pengisian data sedang kami siapkan' },
    waiting_data: { tone: 'warning', note: 'Silakan lengkapi data undangan' },
    data_received: { tone: 'sage', note: 'Pesanan Anda masuk antrean pengerjaan' },
    in_progress: { tone: 'sage', note: 'Tim sedang menyusun undangan Anda' },
    in_review: { tone: 'gold', note: 'Silakan cek dan setujui undangan Anda' },
    approved: { tone: 'success', note: 'Undangan akan segera diterbitkan' },
    published: { tone: 'success', note: 'Undangan aktif dan siap dibagikan' },
    expired: { tone: 'neutral', note: 'Hubungi kami untuk perpanjangan' },
    cancelled: { tone: 'danger', note: null },
    archived: { tone: 'neutral', note: null },
};

function submit() {
    form.post(route('order.track.lookup'), { preserveScroll: true });
}

function tanggal(value) {
    return value
        ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
        : null;
}
</script>

<template>
    <Head title="Cek Status Pesanan" />

    <div class="mx-auto max-w-[640px] px-5 py-12 md:px-8 md:py-16">
        <h1 class="text-h1">Cek Status Pesanan</h1>
        <p class="mt-3 text-body-lg text-neutral-600">
            Masukkan kode pesanan dan nomor WhatsApp yang Anda pakai saat memesan.
        </p>

        <UiCard class="mt-8 p-6">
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
                <UiButton type="submit" :loading="form.processing">Cek Status</UiButton>
            </form>
        </UiCard>

        <UiCard v-if="order" class="mt-6 flex flex-col gap-5 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <UiCopyField :value="order.code" label="Kode Pesanan" class="flex-1" />
                <UiBadge :tone="STATUS[order.status]?.tone ?? 'neutral'">{{ order.status_label }}</UiBadge>
            </div>

            <p v-if="STATUS[order.status]?.note" class="text-neutral-600">
                {{ STATUS[order.status].note }}
            </p>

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

            <div v-if="order.invitation_url" class="border-t border-neutral-200 pt-5">
                <UiCopyField :value="order.invitation_url" label="Alamat Undangan" />
            </div>
        </UiCard>

        <UiCard v-else-if="notFound" class="mt-6 p-6">
            <p class="text-neutral-800">
                Kode pesanan dan nomor WhatsApp tidak cocok. Periksa lagi, atau
                hubungi kami langsung.
            </p>
        </UiCard>
    </div>
</template>
