<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import UiAlert from '../../../Components/Ui/UiAlert.vue';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiCopyField from '../../../Components/Ui/UiCopyField.vue';
import UiDialog from '../../../Components/Ui/UiDialog.vue';
import UiInput from '../../../Components/Ui/UiInput.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import UiTextarea from '../../../Components/Ui/UiTextarea.vue';
import { COLOR_TONE, toneOf } from '../../../Lib/tone';
import { rupiah, tanggalPanjang as tanggal, waktu } from '../../../Lib/format';

const props = defineProps({
    order: { type: Object, required: true },
    timeline: { type: Array, required: true },
    payments: { type: Array, required: true },
    extensions: { type: Array, default: () => [] },
    domain: { type: Object, default: null },
    invitationDraft: { type: Object, default: null },
    warnings: { type: Array, required: true },
    can: { type: Object, required: true },
});

const konfirmasiPin = ref(false);

function buatPin() {
    konfirmasiPin.value = false;
    router.post(route('admin.orders.pin.store', props.order.code), {}, {
        preserveScroll: true,
    });
}

function matikanPin() {
    router.delete(route('admin.orders.pin.destroy', props.order.code), {
        preserveScroll: true,
    });
}


/* --- transisi status --- */
const statusForm = useForm({ status: '', note: '' });
const cancelOpen = ref(false);

function moveTo(status) {
    if (status === 'cancelled') {
        statusForm.status = status;
        cancelOpen.value = true;

        return;
    }

    statusForm.status = status;
    statusForm.post(route('admin.orders.status', props.order.code), { preserveScroll: true });
}

function confirmCancel() {
    statusForm.post(route('admin.orders.status', props.order.code), {
        preserveScroll: true,
        onSuccess: () => { cancelOpen.value = false; statusForm.reset(); },
    });
}

/* --- pembayaran --- */
const paymentOpen = ref(false);
const paymentForm = useForm({
    amount: props.order.outstanding || '',
    method: 'transfer',
    paid_at: new Date().toISOString().slice(0, 10),
    note: '',
    proof: null,
});

function savePayment() {
    paymentForm.post(route('admin.orders.payment', props.order.code), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => { paymentOpen.value = false; paymentForm.reset(); },
    });
}

/* --- perpanjangan masa aktif --- */
const extendOpen = ref(false);
const extendForm = useForm({
    days: 365,
    note: '',
    amount: '',
    method: 'transfer',
    paid_at: new Date().toISOString().slice(0, 10),
    proof: null,
});

function saveExtension() {
    extendForm.post(route('admin.orders.extend', props.order.code), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => { extendOpen.value = false; extendForm.reset(); },
    });
}

/*
 * Tanggal mati baru dihitung dari masa aktif yang masih berjalan, dan
 * dari hari ini kalau sudah telanjur lewat — sama persis dengan aturan
 * di server. Ditampilkan supaya admin melihat akibat pilihannya sebelum
 * menyimpan, bukan sesudahnya.
 */
const perpanjanganJadi = computed(() => {
    const hari = Number(extendForm.days);

    if (!Number.isFinite(hari) || hari < 1) {
        return null;
    }

    const sekarang = new Date();
    const lama = props.order.invitation?.expires_at
        ? new Date(props.order.invitation.expires_at)
        : null;
    const dasar = lama && lama > sekarang ? lama : sekarang;

    return new Date(dasar.getTime() + hari * 86400000).toISOString();
});

/* --- domain kustom --- */
const domainForm = useForm({ host: props.domain?.host ?? '' });

function saveDomain() {
    domainForm.post(route('admin.orders.domain.store', props.order.code), { preserveScroll: true });
}

function verifyDomain() {
    router.post(route('admin.orders.domain.verify', props.order.code), {}, { preserveScroll: true });
}

function removeDomain() {
    router.delete(route('admin.orders.domain.destroy', props.order.code), { preserveScroll: true });
}

/* --- catatan internal, autosave --- */
const notes = ref(props.order.admin_notes ?? '');
let notesTimer = null;

watch(notes, (value) => {
    clearTimeout(notesTimer);
    notesTimer = setTimeout(() => {
        router.patch(route('admin.orders.notes', props.order.code), { admin_notes: value }, {
            preserveScroll: true,
            preserveState: true,
            only: [],
        });
    }, 800);
});

/* --- magic link --- */
const tersalin = ref(null);

/*
 * Email dikirim admin, bukan otomatis saat status berubah: kanal utamanya
 * tetap WhatsApp, dan tautan portal adalah tautan pembawa — alamat yang
 * salah ketik akan menyerahkan hak ubah undangan diam-diam.
 */
const mengirim = ref(null);
const konfirmasiEmail = ref(null);

/*
 * Dikonfirmasi dulu: email terkirim tidak bisa ditarik kembali, dan yang
 * dikirim memuat tautan yang memberi hak ubah undangan.
 */
function kirimEmail(message) {
    konfirmasiEmail.value = message;
}

function lanjutkanEmail() {
    const message = konfirmasiEmail.value;

    mengirim.value = message.key;
    konfirmasiEmail.value = null;

    router.post(
        route('admin.orders.email', props.order.code),
        { key: message.key },
        { preserveScroll: true, onFinish: () => (mengirim.value = null) },
    );
}

async function salinPesan(message) {
    await navigator.clipboard.writeText(message.text);
    tersalin.value = message.key;
    setTimeout(() => (tersalin.value = null), 2000);
}

const linkForm = useForm({ type: '' });

function issueLink(type) {
    const existing = props.order.links[type];

    if (existing && !confirm('Tautan yang sekarang akan dinonaktifkan dan diganti yang baru. Lanjutkan?')) {
        return;
    }

    linkForm.type = type;
    linkForm.post(route('admin.orders.links.store', props.order.code), { preserveScroll: true });
}

function revokeLink(link) {
    if (confirm('Nonaktifkan tautan ini? Customer tidak akan bisa membukanya lagi.')) {
        router.delete(link.revoke_url, { preserveScroll: true });
    }
}

const LINK_TYPES = [
    { key: 'data_intake', label: 'Pengisian Data', hint: 'Dikirim setelah pembayaran diterima.' },
    { key: 'review', label: 'Review', hint: 'Dikirim saat undangan siap ditinjau customer.' },
];

/*
 * Pembuatan undangan. Nilainya diisi dari apa yang pelanggan jawab di
 * formulir pemesanan, jadi admin tinggal memastikan — bukan mengetik
 * ulang sesuatu yang sudah pernah dijawab.
 */
const buatUndanganOpen = ref(false);

const undanganForm = useForm({
    event_type_id: props.invitationDraft?.suggested.event_type_id ?? '',
    theme_id: props.invitationDraft?.suggested.theme_id ?? '',
    slug: props.invitationDraft?.suggested.slug ?? '',
    title: '',
    party_a_nickname: props.invitationDraft?.suggested.party_a_nickname ?? '',
    party_b_nickname: props.invitationDraft?.suggested.party_b_nickname ?? '',
});

const pilihanJenisAcara = computed(
    () => (props.invitationDraft?.event_types ?? []).map((e) => ({ value: e.id, label: e.name })),
);

const pilihanTema = computed(
    () => (props.invitationDraft?.themes ?? []).map((t) => ({ value: t.id, label: t.name })),
);

function buatUndangan() {
    undanganForm.post(route('admin.orders.invitation.store', props.order.code), {
        preserveScroll: true,
        onSuccess: () => { buatUndanganOpen.value = false; },
    });
}

const METHODS = [
    { value: 'transfer', label: 'Transfer bank' },
    { value: 'qris', label: 'QRIS' },
    { value: 'tunai', label: 'Tunai' },
    { value: 'lainnya', label: 'Lainnya' },
];
</script>

<template>
    <Head :title="`Pesanan ${order.code}`" />

    <UiPage>
        <UiPageHeader
            :title="order.code"
            :description="order.client.name"
            :breadcrumb="[
                { label: 'Pesanan', href: route('admin.orders.index') },
                { label: order.code },
            ]"
        >
            <template #title>
                <h1 class="tabular font-mono text-h2 font-semibold text-neutral-900">{{ order.code }}</h1>
            </template>

            <template #actions>
                <UiBadge dot :tone="toneOf(COLOR_TONE, order.status_color)">{{ order.status_label }}</UiBadge>
            </template>
        </UiPageHeader>

        <!-- Peringatan harus terlihat sebelum admin menggulir. -->
        <div v-if="warnings.length" class="mt-6 flex flex-col gap-2">
            <UiAlert
                v-for="(warning, i) in warnings"
                :key="i"
                :tone="warning.tone === 'danger' ? 'danger' : 'warning'"
            >{{ warning.text }}</UiAlert>
        </div>

        <!-- Tiga kolom: identitas, pekerjaan, aksi. Kolom tengah yang melar,
             supaya catatan panjang tidak menyempitkan kolom aksi. -->
        <div class="mt-6 grid items-start gap-5 lg:grid-cols-[20rem_minmax(0,1fr)] xl:grid-cols-[20rem_minmax(0,1fr)_19rem]">
            <!-- Identitas -->
            <div class="flex flex-col gap-5">
                <UiCard class="flex flex-col gap-4">
                    <UiCopyField :value="order.code" label="Kode Pesanan" />

                    <div>
                        <p class="text-sm text-neutral-600">Client</p>
                        <p class="font-medium text-neutral-900">{{ order.client.name }}</p>
                        <p class="tabular text-sm text-neutral-600">{{ order.client.phone_display }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <a
                                :href="order.client.whatsapp_url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-11 items-center rounded-md bg-brand-50 px-3 text-sm text-brand-700 ring-1 ring-inset ring-brand-100 hover:bg-brand-100"
                            >Buka WhatsApp</a>
                        </div>
                        <p v-if="order.client.email" class="mt-2 text-sm text-neutral-600">{{ order.client.email }}</p>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 border-t border-neutral-200 pt-4 text-sm">
                        <div><dt class="text-neutral-600">Paket</dt><dd>{{ order.package }}</dd></div>
                        <div v-if="order.theme"><dt class="text-neutral-600">Tema</dt><dd>{{ order.theme }}</dd></div>
                        <div v-if="order.promo"><dt class="text-neutral-600">Promo</dt><dd>{{ order.promo }}</dd></div>
                        <div><dt class="text-neutral-600">Total</dt><dd class="tabular">{{ rupiah(order.total) }}</dd></div>
                        <div><dt class="text-neutral-600">Dibayar</dt><dd class="tabular text-success">{{ rupiah(order.paid) }}</dd></div>
                        <div v-if="order.outstanding > 0">
                            <dt class="text-neutral-600">Sisa</dt>
                            <dd class="tabular text-danger">{{ rupiah(order.outstanding) }}</dd>
                        </div>
                        <div v-if="order.event_date">
                            <dt class="text-neutral-600">Tanggal acara</dt>
                            <dd>{{ tanggal(order.event_date) }}</dd>
                        </div>
                        <div v-if="order.requested_slug">
                            <dt class="text-neutral-600">Alamat diminta</dt>
                            <dd class="break-all">{{ order.requested_slug }}</dd>
                        </div>
                    </dl>
                </UiCard>

                <UiCard v-if="domain">
                    <h2 class="card-title">Domain Kustom</h2>

                    <form class="mt-3 flex flex-col gap-3" @submit.prevent="saveDomain">
                        <UiInput
                            v-model="domainForm.host"
                            label="Domain"
                            placeholder="ayu-rizky.com"
                            hint="Tanpa https:// dan tanpa /undangan di belakang."
                            :disabled="!can.manageDomain"
                            :error="domainForm.errors.host"
                        />

                        <div class="flex flex-wrap gap-2">
                            <UiButton
                                type="submit"
                                variant="secondary"
                                :disabled="!can.manageDomain"
                                :loading="domainForm.processing"
                            >{{ domain.host ? 'Ganti Domain' : 'Simpan Domain' }}</UiButton>

                            <UiButton
                                v-if="domain.host && !domain.verified"
                                variant="ghost"
                                :disabled="!can.manageDomain"
                                @click="verifyDomain"
                            >Verifikasi Sekarang</UiButton>

                            <UiButton
                                v-if="domain.host"
                                variant="ghost"
                                :disabled="!can.manageDomain"
                                @click="removeDomain"
                            >Lepas</UiButton>
                        </div>
                    </form>

                    <div v-if="domain.host" class="mt-4">
                        <UiBadge :tone="domain.verified ? 'success' : 'warning'">
                            {{ domain.verified ? 'Terverifikasi' : 'Menunggu verifikasi' }}
                        </UiBadge>

                        <!-- Ditampilkan utuh supaya admin menyalinnya ke panel
                             DNS pelanggan, bukan mengarang formatnya sendiri. -->
                        <div v-if="!domain.verified" class="mt-3 flex flex-col gap-2">
                            <p class="text-sm text-neutral-600">
                                Minta pemilik domain menambahkan <strong>dua</strong> record berikut,
                                lalu verifikasi. Perubahan DNS bisa butuh beberapa jam.
                            </p>

                            <!-- A record disebut lebih dulu karena inilah yang
                                 paling sering terlewat: TXT saja membuat
                                 verifikasi lolos sementara domainnya tetap
                                 tidak terbuka, dan gejalanya menyesatkan. -->
                            <template v-if="domain.server_ip">
                                <p class="mt-1 text-xs font-medium text-neutral-800">1. A record — supaya domainnya sampai ke server</p>
                                <UiCopyField label="Nama record" :value="domain.host" />
                                <UiCopyField label="Isi record" :value="domain.server_ip" />
                            </template>

                            <p class="mt-1 text-xs font-medium text-neutral-800">
                                {{ domain.server_ip ? '2. ' : '' }}TXT record — bukti kepemilikan
                            </p>
                            <UiCopyField label="Nama record" :value="domain.txt_name" />
                            <UiCopyField label="Isi record" :value="domain.txt_value" />

                            <UiAlert v-if="!domain.server_ip" tone="warning" class="mt-1">
                                SERVER_IP belum disetel, jadi petunjuk A record tidak bisa
                                ditampilkan. Tanpa A record, verifikasi TXT bisa berhasil
                                tetapi undangannya tetap tidak terbuka di domain itu.
                            </UiAlert>
                        </div>

                        <p v-if="domain.last_checked_at" class="mt-3 text-xs text-neutral-600">
                            Terakhir diperiksa {{ waktu(domain.last_checked_at) }}
                        </p>

                        <p v-if="domain.verified" class="mt-3 text-xs text-neutral-600">
                            Undangan sudah dilayani di domain ini, dan sertifikat TLS-nya
                            diterbitkan otomatis saat kunjungan pertama.
                        </p>
                    </div>
                </UiCard>

                <UiCard v-if="order.invitation?.expires_at">
                    <h2 class="card-title">Masa Aktif</h2>

                    <p class="mt-2 text-sm">
                        <span :class="order.invitation.expired ? 'text-danger' : 'text-neutral-900'">
                            {{ order.invitation.expired ? 'Berakhir' : 'Aktif sampai' }}
                            {{ tanggal(order.invitation.expires_at) }}
                        </span>
                        <span class="text-neutral-600">
                            ·
                            <!-- Positif = sisa hari, negatif = sudah lewat
                                 sekian hari. Bedanya penting: yang kedua
                                 berarti tamu sudah melihat halaman 410. -->
                            {{ order.invitation.expired
                                ? `${Math.abs(order.invitation.expires_in_days)} hari lalu`
                                : `${order.invitation.expires_in_days} hari lagi` }}
                        </span>
                    </p>

                    <ol v-if="extensions.length" class="mt-4 flex flex-col gap-3">
                        <li
                            v-for="item in extensions"
                            :key="item.id"
                            class="border-b border-neutral-200 pb-3 text-sm last:border-0 last:pb-0"
                        >
                            <p class="text-neutral-900">
                                +{{ item.days }} hari → {{ tanggal(item.to) }}
                            </p>
                            <p class="text-xs text-neutral-600">
                                {{ waktu(item.at) }}<template v-if="item.by"> · {{ item.by }}</template>
                            </p>
                            <p v-if="item.note" class="mt-1 text-xs text-neutral-600">{{ item.note }}</p>
                        </li>
                    </ol>
                </UiCard>

                <UiCard v-if="payments.length">
                    <h2 class="card-title">Pembayaran</h2>
                    <ul class="mt-3 flex flex-col gap-3 text-sm">
                        <li v-for="payment in payments" :key="payment.id" class="border-b border-neutral-200 pb-3 last:border-0 last:pb-0">
                            <p class="tabular font-medium">{{ rupiah(payment.amount) }}</p>
                            <p class="text-neutral-600">{{ payment.method }} · {{ payment.paid_at }}</p>
                            <p v-if="payment.recorded_by" class="text-xs text-neutral-600">Dicatat {{ payment.recorded_by }}</p>
                        </li>
                    </ul>
                </UiCard>
            </div>

            <!-- Linimasa -->
            <UiCard>
                <h2 class="card-title">Linimasa</h2>
                <ol v-if="timeline.length" class="mt-4 flex flex-col gap-4">
                    <li v-for="event in timeline" :key="event.id" class="flex gap-3">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-300" aria-hidden="true" />
                        <div>
                            <p class="text-sm">
                                <span v-if="event.from" class="text-neutral-600">{{ event.from }} → </span>
                                <span class="font-medium text-neutral-900">{{ event.to }}</span>
                            </p>
                            <p class="text-xs text-neutral-600">{{ event.actor }} · {{ waktu(event.at) }}</p>
                            <p v-if="event.note" class="mt-1 text-sm whitespace-pre-line text-neutral-800">{{ event.note }}</p>

                            <!-- Catatan revisi jadi daftar kerja, bukan satu paragraf panjang. -->
                            <ul v-if="event.revisions?.length" class="mt-2 flex flex-col gap-1.5">
                                <li v-for="(item, i) in event.revisions" :key="i"
                                    class="rounded-md bg-neutral-50 px-3 py-2 text-sm ring-1 ring-inset ring-neutral-200">
                                    <span class="font-medium text-brand-900">{{ item.label }}</span>
                                    <span class="text-neutral-800"> — {{ item.note }}</span>
                                </li>
                            </ul>
                        </div>
                    </li>
                </ol>
                <p v-else class="mt-3 text-sm text-neutral-600">Belum ada data di sini.</p>
            </UiCard>

            <!-- Tindakan -->
            <div class="flex flex-col gap-5">
                <UiCard class="flex flex-col gap-3">
                    <h2 class="card-title">Tindakan</h2>

                    <!-- Hanya transisi yang sah yang muncul. -->
                    <UiButton
                        v-for="next in order.allowed.filter((s) => s.value !== 'cancelled')"
                        :key="next.value"
                        variant="ghost"
                        :disabled="!can.transition"
                        @click="moveTo(next.value)"
                    >Pindah ke {{ next.label }}</UiButton>

                    <UiButton v-if="can.recordPayment" @click="paymentOpen = true">Catat Pembayaran</UiButton>

                    <UiButton v-if="can.extend" variant="ghost" @click="extendOpen = true">Perpanjang Masa Aktif</UiButton>

                    <UiButton
                        v-if="order.invitation"
                        variant="ghost"
                        :href="order.invitation.edit_url"
                    >Buka Editor Undangan</UiButton>

                    <UiButton
                        v-if="can.cancel && order.allowed.some((s) => s.value === 'cancelled')"
                        variant="danger"
                        @click="moveTo('cancelled')"
                    >Batalkan Pesanan</UiButton>
                </UiCard>

                <!--
                    Tanpa undangan, pesanan mentok: portal pengisian data,
                    editor, tamu dan penerbitan semuanya bergantung padanya.
                    Karena itu kartunya berdiri sendiri, bukan satu tombol
                    lagi di deret Tindakan.
                -->
                <UiCard v-if="invitationDraft && can.createInvitation" class="flex flex-col gap-3">
                    <h2 class="card-title">Belum ada undangan</h2>
                    <p class="text-sm text-neutral-600">
                        Portal pengisian data baru bisa dikirim setelah undangannya dibuat.
                    </p>
                    <UiAlert
                        v-if="!invitationDraft.themes.length"
                        tone="warning"
                    >Belum ada tema terbit yang dijangkau paket {{ order.package }}. Terbitkan dulu versi temanya.</UiAlert>
                    <UiButton
                        v-else
                        @click="buatUndanganOpen = true"
                    >Buat Undangan</UiButton>
                </UiCard>

                <UiCard v-if="order.invitation" class="flex flex-col gap-2">
                    <h2 class="card-title">Undangan</h2>
                    <p class="text-sm text-neutral-600">{{ order.invitation.status }}</p>
                    <UiCopyField :value="order.invitation.public_url" label="Alamat publik" />
                </UiCard>

                <!--
                    Pesan siap kirim. Sistem hanya menyiapkan teksnya; admin
                    yang menekan kirim, karena tanpa WhatsApp Business API
                    tidak ada pengiriman otomatis dan mengaku sebaliknya
                    membuat admin mengira pesan sudah sampai.
                -->
                <UiCard v-if="order.messages?.length" class="flex flex-col gap-4">
                    <div>
                        <h2 class="card-title">Pesan Siap Kirim</h2>
                        <p class="text-sm text-neutral-600">
                            Teksnya sudah disusun lengkap dengan tautan. Periksa dulu,
                            lalu kirim lewat WhatsApp.
                        </p>
                    </div>

                    <div v-for="message in order.messages" :key="message.key"
                         class="rounded-md ring-1 ring-inset ring-neutral-200">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 px-4 py-2.5">
                            <p class="text-sm font-medium text-brand-900">{{ message.label }}</p>
                            <div class="flex items-center gap-2">
                                <button type="button" class="min-h-11 text-sm text-brand-700 hover:underline"
                                        @click="salinPesan(message)">
                                    {{ tersalin === message.key ? 'Tersalin' : 'Salin teks' }}
                                </button>
                                <button
                                    v-if="message.email_sendable"
                                    type="button"
                                    class="min-h-11 rounded-md px-3 py-2 text-sm text-brand-700 ring-1 ring-inset ring-neutral-200 hover:bg-brand-50 disabled:opacity-50"
                                    :disabled="mengirim === message.key"
                                    @click="kirimEmail(message)"
                                >
                                    {{ mengirim === message.key ? 'Mengirim…' : 'Kirim email' }}
                                </button>
                                <a :href="message.url" target="_blank" rel="noopener"
                                   class="min-h-11 rounded-md bg-brand-800 px-3 py-2 text-sm text-white hover:bg-brand-700">
                                    Kirim WhatsApp
                                </a>
                            </div>
                        </div>

                        <!--
                            Kapan terakhir dikirim, bukan sekadar "sudah":
                            tanpa waktunya admin tetap tidak tahu apakah
                            pengingat kemarin perlu diulang hari ini.
                        -->
                        <p v-if="message.email_sent"
                           class="border-b border-neutral-200 px-4 py-2 text-xs text-neutral-600">
                            Email terakhir ke {{ message.email_sent.email }} ·
                            {{ waktu(message.email_sent.at) }}
                        </p>
                        <p v-else-if="!message.email_sendable && !order.customer_email"
                           class="border-b border-neutral-200 px-4 py-2 text-xs text-neutral-600">
                            Customer ini belum punya alamat email, jadi hanya bisa lewat WhatsApp.
                        </p>
                        <pre class="max-h-44 overflow-auto px-4 py-3 text-xs leading-relaxed whitespace-pre-wrap text-neutral-800">{{ message.text }}</pre>
                    </div>
                </UiCard>

                <UiCard v-if="order.invitation" class="flex flex-col gap-4">
                    <h2 class="card-title">Tautan Customer</h2>

                    <div v-for="type in LINK_TYPES" :key="type.key" class="border-t border-neutral-200 pt-4 first:border-0 first:pt-0">
                        <p class="text-sm font-medium text-neutral-800">{{ type.label }}</p>

                        <template v-if="order.links[type.key]">
                            <UiCopyField class="mt-2" :value="order.links[type.key].url" label="Tautan" />
                            <p class="mt-1.5 text-xs text-neutral-600">
                                Berlaku sampai {{ order.links[type.key].expires_at }} ·
                                dibuka {{ order.links[type.key].open_count }}×
                                <span v-if="order.links[type.key].used_at">
                                    (terakhir {{ order.links[type.key].used_at }})
                                </span>
                                <span v-else>(belum pernah dibuka)</span>
                            </p>
                            <div class="mt-2 flex gap-3 text-sm">
                                <button type="button" class="text-brand-700 hover:underline" @click="issueLink(type.key)">
                                    Buat ulang
                                </button>
                                <button type="button" class="text-danger hover:underline" @click="revokeLink(order.links[type.key])">
                                    Nonaktifkan
                                </button>
                            </div>
                        </template>

                        <template v-else>
                            <p class="mt-1 text-xs text-neutral-600">{{ type.hint }}</p>
                            <UiButton class="mt-2" size="sm" variant="ghost" @click="issueLink(type.key)">
                                Buat Tautan
                            </UiButton>
                        </template>
                    </div>
                </UiCard>

                <UiCard v-if="order.checkin" class="flex flex-col gap-4">
                    <div>
                        <h2 class="card-title">Check-in Hari H</h2>
                        <p class="mt-1 text-xs text-neutral-600">
                            Petugas penerima tamu membuka tautan ini di ponselnya,
                            lalu masuk dengan PIN. Halamannya tetap bekerja saat
                            sinyal di gedung hilang.
                        </p>
                    </div>

                    <UiCopyField :value="order.checkin.url" label="Tautan pemindai" />

                    <div class="border-t border-neutral-200 pt-4">
                        <p class="text-sm font-medium text-neutral-800">PIN petugas</p>

                        <template v-if="order.checkin.pin">
                            <p class="mt-2 font-mono text-2xl tracking-[0.3em] text-neutral-900">
                                {{ order.checkin.pin }}
                            </p>
                            <p class="mt-1 text-xs text-neutral-600">
                                Dibuat {{ order.checkin.set_at }}. Boleh dibacakan ke
                                petugas kapan saja — tidak perlu membuat yang baru.
                            </p>
                            <div class="mt-2 flex gap-3 text-sm">
                                <button type="button" class="text-brand-700 hover:underline" @click="konfirmasiPin = true">
                                    Buat PIN baru
                                </button>
                                <button type="button" class="text-danger hover:underline" @click="matikanPin">
                                    Matikan check-in
                                </button>
                            </div>
                        </template>

                        <template v-else>
                            <p class="mt-1 text-xs text-neutral-600">
                                Belum ada PIN, jadi halaman pemindai belum bisa dimasuki siapa pun.
                            </p>
                            <UiButton class="mt-2" size="sm" variant="ghost" @click="buatPin">
                                Buat PIN
                            </UiButton>
                        </template>
                    </div>
                </UiCard>

                <UiCard>
                    <UiTextarea v-model="notes" label="Catatan internal" :rows="5" hint="Tersimpan otomatis" />
                </UiCard>
            </div>
        </div>
    </UiPage>

    <UiDialog v-model:open="konfirmasiPin" title="Buat PIN check-in baru?" size="sm">
        <div class="flex flex-col gap-3 px-5 py-4">
            <p class="text-sm text-neutral-800">
                PIN lama langsung berhenti berlaku.
            </p>
            <p class="text-sm text-neutral-600">
                Petugas yang sudah masuk tetap bisa bekerja — sesinya tidak
                memeriksa PIN lagi. Yang terkena hanya petugas yang belum masuk.
            </p>
        </div>

        <template #footer>
            <UiButton variant="ghost" @click="konfirmasiPin = false">Batal</UiButton>
            <UiButton @click="buatPin">Buat PIN baru</UiButton>
        </template>
    </UiDialog>

    <UiDialog v-model:open="buatUndanganOpen" title="Buat Undangan">
        <form v-if="invitationDraft" class="flex flex-col gap-4" @submit.prevent="buatUndangan">
            <p class="text-sm text-neutral-600">
                Sudah diisi dari jawaban pelanggan di formulir pemesanan. Undangan dibuat
                sebagai draf — masa aktifnya baru berjalan saat diterbitkan.
            </p>

            <UiSelect
                v-model="undanganForm.event_type_id"
                label="Jenis acara"
                placeholder="Pilih jenis acara"
                :options="pilihanJenisAcara"
                :error="undanganForm.errors.event_type_id"
            />

            <UiSelect
                v-model="undanganForm.theme_id"
                label="Tema"
                placeholder="Pilih tema"
                :options="pilihanTema"
                hint="Hanya tema terbit yang dijangkau paket ini."
                :error="undanganForm.errors.theme_id"
            />

            <UiInput
                v-model="undanganForm.slug"
                label="Alamat undangan"
                required
                hint="Dipakai di tautan yang dibagikan ke tamu, dan tidak mudah diubah setelah dibagikan."
                :error="undanganForm.errors.slug"
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <UiInput
                    v-model="undanganForm.party_a_nickname"
                    label="Nama panggilan (1)"
                    :error="undanganForm.errors.party_a_nickname"
                />
                <UiInput
                    v-model="undanganForm.party_b_nickname"
                    label="Nama panggilan (2)"
                    :error="undanganForm.errors.party_b_nickname"
                />
            </div>

            <UiInput
                v-model="undanganForm.title"
                label="Judul (opsional)"
                hint="Kosongkan untuk disusun dari jenis acara dan nama panggilan."
                :error="undanganForm.errors.title"
            />

            <div class="flex justify-end gap-2">
                <UiButton type="button" variant="ghost" @click="buatUndanganOpen = false">Batal</UiButton>
                <UiButton type="submit" :disabled="undanganForm.processing">Buat Undangan</UiButton>
            </div>
        </form>
    </UiDialog>

    <UiDialog v-model:open="paymentOpen" title="Catat Pembayaran">
        <form id="payment-form" class="flex flex-col gap-4" @submit.prevent="savePayment">
            <UiInput v-model="paymentForm.amount" label="Nominal" type="number" required :error="paymentForm.errors.amount" />
            <UiSelect v-model="paymentForm.method" label="Metode" :options="METHODS" :error="paymentForm.errors.method" />
            <UiInput v-model="paymentForm.paid_at" label="Tanggal bayar" type="date" required :error="paymentForm.errors.paid_at" />
            <div class="flex flex-col gap-1.5">
                <label for="proof" class="text-sm font-medium text-neutral-800">Bukti transfer (opsional)</label>
                <input
                    id="proof"
                    type="file"
                    accept="image/jpeg,image/png,image/webp,application/pdf"
                    class="text-sm"
                    @input="paymentForm.proof = $event.target.files[0]"
                >
                <p class="text-xs text-neutral-600">Disimpan di penyimpanan privat, tidak bisa diakses publik.</p>
                <p v-if="paymentForm.errors.proof" class="text-sm text-danger">{{ paymentForm.errors.proof }}</p>
            </div>
            <UiTextarea v-model="paymentForm.note" label="Catatan" :rows="2" :maxlength="500" />
        </form>

        <template #footer>
            <UiButton variant="ghost" @click="paymentOpen = false">Batal</UiButton>
            <UiButton type="submit" form="payment-form" :loading="paymentForm.processing">Simpan</UiButton>
        </template>
    </UiDialog>

    <UiDialog v-model:open="extendOpen" title="Perpanjang Masa Aktif">
        <form id="extend-form" class="flex flex-col gap-4" @submit.prevent="saveExtension">
            <UiInput
                v-model="extendForm.days"
                label="Tambah berapa hari"
                type="number"
                required
                :error="extendForm.errors.days"
            />

            <UiAlert v-if="perpanjanganJadi" tone="info">
                Masa aktif menjadi <strong>{{ tanggal(perpanjanganJadi) }}</strong>.
                <template v-if="order.invitation?.expired">
                    Dihitung dari hari ini karena masa aktifnya sudah lewat.
                </template>
                <template v-else>
                    Ditambahkan ke sisa masa aktif yang masih berjalan.
                </template>
            </UiAlert>

            <UiTextarea v-model="extendForm.note" label="Catatan" :rows="2" :maxlength="500" />

            <div class="border-t border-neutral-200 pt-4">
                <p class="text-sm font-medium text-neutral-800">Pembayaran (opsional)</p>
                <p class="mt-1 text-xs text-neutral-600">
                    Kosongkan kalau ini perpanjangan gratis. Perpanjangannya tetap tercatat.
                </p>

                <div class="mt-3 flex flex-col gap-4">
                    <UiInput
                        v-model="extendForm.amount"
                        label="Nominal"
                        type="number"
                        :error="extendForm.errors.amount"
                    />
                    <UiSelect
                        v-model="extendForm.method"
                        label="Metode"
                        :options="METHODS"
                        :error="extendForm.errors.method"
                    />
                    <UiInput
                        v-model="extendForm.paid_at"
                        label="Tanggal bayar"
                        type="date"
                        :error="extendForm.errors.paid_at"
                    />
                    <div class="flex flex-col gap-1.5">
                        <label for="extend-proof" class="text-sm font-medium text-neutral-800">Bukti transfer</label>
                        <input
                            id="extend-proof"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            class="text-sm"
                            @input="extendForm.proof = $event.target.files[0]"
                        >
                        <p class="text-xs text-neutral-600">Disimpan di penyimpanan privat.</p>
                        <p v-if="extendForm.errors.proof" class="text-sm text-danger">{{ extendForm.errors.proof }}</p>
                    </div>
                </div>
            </div>
        </form>

        <template #footer>
            <UiButton variant="ghost" @click="extendOpen = false">Batal</UiButton>
            <UiButton type="submit" form="extend-form" :loading="extendForm.processing">Perpanjang</UiButton>
        </template>
    </UiDialog>

    <UiDialog v-model:open="cancelOpen" title="Batalkan Pesanan" size="sm">
        <form id="cancel-form" @submit.prevent="confirmCancel">
            <UiTextarea
                v-model="statusForm.note"
                label="Alasan pembatalan"
                hint="Wajib diisi dan tercatat di linimasa."
                :rows="3"
                :maxlength="1000"
                :error="statusForm.errors.note"
            />
        </form>

        <template #footer>
            <UiButton variant="ghost" @click="cancelOpen = false">Kembali</UiButton>
            <UiButton type="submit" form="cancel-form" variant="danger" :loading="statusForm.processing">Batalkan</UiButton>
        </template>
    </UiDialog>

    <UiDialog
        :open="konfirmasiEmail !== null"
        title="Kirim email ke customer?"
        size="sm"
        @update:open="(terbuka) => terbuka || (konfirmasiEmail = null)"
    >
        <div v-if="konfirmasiEmail" class="flex flex-col gap-3 px-5 py-4">
            <p class="text-sm text-neutral-800">
                <span class="font-medium">{{ konfirmasiEmail.label }}</span>
                akan dikirim ke
                <span class="font-medium">{{ order.customer_email }}</span>.
            </p>
            <p class="text-sm text-neutral-600">
                Email yang sudah terkirim tidak bisa ditarik kembali, dan isinya memuat
                tautan yang memberi hak mengubah undangan. Pastikan alamatnya benar.
            </p>
        </div>

        <template #footer>
            <UiButton variant="ghost" @click="konfirmasiEmail = null">Batal</UiButton>
            <UiButton @click="lanjutkanEmail">Kirim sekarang</UiButton>
        </template>
    </UiDialog>
</template>
