<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    BookHeart, CalendarCheck, Check, Eye, MailCheck, UserCheck, MessageSquare, Plus, Upload, UserPlus, Users,
} from 'lucide-vue-next';
import GuestImportStatus from '../../../Components/GuestImportStatus.vue';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiDialog from '../../../Components/Ui/UiDialog.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiInput from '../../../Components/Ui/UiInput.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import UiPagination from '../../../Components/Ui/UiPagination.vue';
import UiSearchInput from '../../../Components/Ui/UiSearchInput.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiStat from '../../../Components/Ui/UiStat.vue';
import UiTable from '../../../Components/Ui/UiTable.vue';
import UiTextarea from '../../../Components/Ui/UiTextarea.vue';

const props = defineProps({
    invitation: { type: Object, required: true },
    guests: { type: Object, required: true },
    categories: { type: Array, required: true },
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
    import: { type: Object, default: null },
});

const search = ref(props.filters.search ?? '');
let searchTimer = null;

function apply(patch) {
    router.get(route('admin.guests.index', props.invitation.slug), { ...props.filters, ...patch }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(search, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => apply({ search: value || null }), 350);
});

const categoryOptions = computed(() => props.categories.map((c) => ({ value: c.id, label: c.name })));

/* --- pilihan massal --- */
const selected = ref([]);
const allChecked = computed({
    get: () => props.guests.data.length > 0 && selected.value.length === props.guests.data.length,
    set: (value) => (selected.value = value ? props.guests.data.map((g) => g.id) : []),
});

const bulkForm = useForm({ ids: [], action: 'category', category_id: null, quota: 1 });

function runBulk(action) {
    if (!selected.value.length) {
        return;
    }

    if (action === 'delete' && !confirm(`Hapus ${selected.value.length} tamu? Tindakan ini tidak bisa dibatalkan.`)) {
        return;
    }

    bulkForm.ids = selected.value;
    bulkForm.action = action;
    bulkForm.post(route('admin.guests.bulk', props.invitation.slug), {
        preserveScroll: true,
        onSuccess: () => (selected.value = []),
    });
}

/* --- tambah / ubah tamu --- */
const formOpen = ref(false);
const editing = ref(null);
const guestForm = useForm({
    name: '', category_id: null, phone: '', quota: 1, table_number: '', is_vip: false, note: '',
});

function openCreate() {
    editing.value = null;
    guestForm.reset();
    guestForm.clearErrors();
    formOpen.value = true;
}

function openEdit(guest) {
    editing.value = guest;
    guestForm.clearErrors();
    guestForm.name = guest.name;
    guestForm.category_id = props.categories.find((c) => c.name === guest.category)?.id ?? null;
    guestForm.phone = guest.phone ?? '';
    guestForm.quota = guest.quota;
    guestForm.table_number = guest.table_number ?? '';
    guestForm.is_vip = guest.is_vip;
    formOpen.value = true;
}

function saveGuest() {
    const done = { preserveScroll: true, onSuccess: () => (formOpen.value = false) };

    editing.value
        ? guestForm.patch(route('admin.guests.update', [props.invitation.slug, editing.value.token]), done)
        : guestForm.post(route('admin.guests.store', props.invitation.slug), done);
}

function removeGuest(guest) {
    if (confirm(`Hapus ${guest.name}?`)) {
        router.delete(route('admin.guests.destroy', [props.invitation.slug, guest.token]), { preserveScroll: true });
    }
}

/* --- impor --- */
const importOpen = ref(false);
const importForm = useForm({ raw: '', file: null, category_id: null });
const importFile = ref(null);

/*
 * Berkas dan tempelan saling meniadakan: kalau keduanya terkirim, server
 * memakai berkasnya, dan textarea yang masih terisi membuat orang mengira
 * daftar tempelannya ikut masuk.
 */
function pilihBerkasImpor(event) {
    importForm.file = event.target.files[0] ?? null;

    if (importForm.file) {
        importForm.raw = '';
        importPreview.value = null;
    }
}
const importPreview = ref(null);

/*
 * Dipicu oleh perubahan isi, bukan oleh blur: @blur pada komponen jatuh ke
 * div pembungkus, dan blur tidak merambat — jadi tidak akan pernah terpanggil.
 */
let previewTimer = null;

watch(() => importForm.raw, () => {
    clearTimeout(previewTimer);
    previewTimer = setTimeout(previewImport, 500);
});

async function previewImport() {
    if (!importForm.raw.trim()) {
        importPreview.value = null;

        return;
    }

    try {
        const response = await fetch(route('admin.guests.import.preview', props.invitation.slug), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ raw: importForm.raw }),
        });

        importPreview.value = (await response.json()).data;
    } catch {
        // Pratinjau gagal bukan alasan memblokir impor: server mem-parsing
        // ulang saat submit.
        importPreview.value = null;
    }
}

function runImport() {
    importForm.post(route('admin.guests.import', props.invitation.slug), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            importOpen.value = false;
            importForm.reset();
            importPreview.value = null;

            // Input berkas tidak bisa di-v-model (read-only), jadi
            // dikosongkan langsung.
            if (importFile.value) importFile.value.value = '';
        },
    });
}

function copy(text) {
    navigator.clipboard?.writeText(text);
}

const OPENED = [{ value: 'yes', label: 'Sudah dibuka' }, { value: 'no', label: 'Belum dibuka' }];
const SENT = [{ value: 'yes', label: 'Sudah dikirim' }, { value: 'no', label: 'Belum dikirim' }];
const RSVP = [
    { value: 'hadir', label: 'Hadir' },
    { value: 'tidak', label: 'Tidak hadir' },
    { value: 'ragu', label: 'Ragu' },
    { value: 'none', label: 'Belum mengisi' },
];

const KOLOM = [
    // Label kolom centang disembunyikan secara visual, tapi tetap dibacakan.
    { key: 'pick', label: 'Pilih', width: '3rem', srOnly: true },
    { key: 'name', label: 'Nama' },
    { key: 'category', label: 'Kategori' },
    { key: 'sent', label: 'Kirim' },
    { key: 'opened', label: 'Dibuka', numeric: true },
    { key: 'rsvp', label: 'RSVP' },
    { key: 'actions', label: 'Aksi', align: 'end' },
];
</script>

<template>
    <Head :title="`Tamu — ${invitation.title}`" />

    <UiPage>
        <UiPageHeader
            title="Tamu"
            :description="invitation.title"
            :breadcrumb="[
                { label: 'Pesanan', href: route('admin.orders.index') },
                { label: 'Editor undangan', href: invitation.edit_url },
                { label: 'Tamu' },
            ]"
        >
            <template #actions>
                <UiButton variant="secondary" :icon="Upload" @click="importOpen = true">Impor Daftar</UiButton>
                <UiButton variant="secondary" :icon="MessageSquare" :href="invitation.message_url">Buat Pesan</UiButton>
                <UiButton
                    v-if="invitation.attendance_url"
                    variant="secondary"
                    :icon="CalendarCheck"
                    :href="invitation.attendance_url"
                >Kehadiran Hari H</UiButton>
                <!-- external: tanpa ini Inertia menangani kliknya
                     sebagai kunjungan XHR dan berkasnya tidak pernah
                     sampai ke pengguna. -->
                <UiButton
                    v-if="invitation.wish_book_url"
                    variant="secondary"
                    external
                    :icon="BookHeart"
                    :href="invitation.wish_book_url"
                >Buku Ucapan</UiButton>
                <UiButton :icon="Plus" @click="openCreate">Tambah Tamu</UiButton>
            </template>
        </UiPageHeader>

        <GuestImportStatus
            :import="props.import"
            :only="['import', 'guests', 'summary']"
            class="mt-4"
        />

        <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <UiStat label="Total tamu" :value="summary.total" :icon="Users" tone="brand" />
            <UiStat label="Sudah dikirim" :value="summary.sent" :icon="MailCheck" />
            <UiStat label="Sudah membuka" :value="summary.opened" :icon="Eye" />
            <UiStat
                label="Perkiraan hadir"
                :value="summary.headcount"
                hint="Jumlah orang dari RSVP hadir — angka untuk katering"
                tone="success"
                :icon="UserCheck"
            />
        </div>

        <!-- Grid supaya lima kontrol ini tetap sejajar, tidak membungkus
             sendiri-sendiri seperti versi flex-wrap sebelumnya. -->
        <UiCard class="mt-5 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,16rem)_repeat(4,10rem)]" padding="sm">
            <UiSearchInput v-model="search" label="Cari nama tamu" placeholder="Cari nama…" />

            <UiSelect
                label="Kategori" placeholder="Semua"
                :model-value="filters.category ?? ''" :options="categoryOptions"
                @update:model-value="(v) => apply({ category: v || null })"
            />
            <UiSelect
                label="Status kirim" placeholder="Semua"
                :model-value="filters.sent ?? ''" :options="SENT"
                @update:model-value="(v) => apply({ sent: v || null })"
            />
            <UiSelect
                label="Dibuka" placeholder="Semua"
                :model-value="filters.opened ?? ''" :options="OPENED"
                @update:model-value="(v) => apply({ opened: v || null })"
            />
            <UiSelect
                label="RSVP" placeholder="Semua"
                :model-value="filters.rsvp ?? ''" :options="RSVP"
                @update:model-value="(v) => apply({ rsvp: v || null })"
            />
        </UiCard>

        <!-- Aksi massal muncul hanya saat ada yang dipilih. -->
        <div
            v-if="selected.length"
            class="mt-4 flex flex-wrap items-center gap-3 rounded-md bg-brand-50 px-4 py-3 ring-1 ring-inset ring-brand-200"
            role="status"
            aria-live="polite"
        >
            <p class="text-sm font-medium text-brand-900">
                <span class="tabular">{{ selected.length }}</span> tamu dipilih
            </p>
            <UiSelect
                v-model="bulkForm.category_id" placeholder="Pindah kategori…"
                :options="categoryOptions" class="w-44"
                @update:model-value="() => runBulk('category')"
            />
            <UiButton size="sm" variant="secondary" :icon="Check" @click="runBulk('mark_sent')">Tandai terkirim</UiButton>
            <!-- Hapus dipisah ke kanan, jauh dari aksi yang tidak merusak. -->
            <UiButton size="sm" variant="danger" class="ml-auto" @click="runBulk('delete')">Hapus</UiButton>
            <button
                type="button"
                class="cursor-pointer text-sm text-neutral-700 underline-offset-2 hover:underline"
                @click="selected = []"
            >Batal pilih</button>
        </div>

        <UiEmptyState
            v-if="!guests.data.length"
            class="mt-5"
            :icon="UserPlus"
            title="Belum ada tamu"
            description="Tambahkan satu per satu, atau tempel seluruh daftar sekaligus lewat Impor Daftar."
        >
            <template #action>
                <UiButton :icon="Upload" @click="importOpen = true">Impor Daftar</UiButton>
            </template>
        </UiEmptyState>

        <UiTable
            v-else
            class="mt-5"
            :columns="KOLOM"
            :rows="guests.data"
            empty-title="Tidak ada tamu yang cocok"
        >
            <template #header-pick>
                <input
                    v-model="allChecked"
                    type="checkbox"
                    class="size-4 cursor-pointer rounded accent-brand-800"
                    aria-label="Pilih semua tamu di halaman ini"
                >
            </template>

            <template #cell-pick="{ row }">
                <input
                    v-model="selected" :value="row.id" type="checkbox"
                    class="size-4 cursor-pointer rounded accent-brand-800" :aria-label="`Pilih ${row.name}`"
                >
            </template>

            <template #cell-name="{ row }">
                <span class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-neutral-900">{{ row.name }}</span>
                    <UiBadge v-if="row.is_vip" tone="brass">VIP</UiBadge>
                </span>
                <p v-if="row.phone" class="tabular mt-0.5 text-xs text-neutral-600">{{ row.phone }}</p>
            </template>

            <template #cell-category="{ row }">
                <UiBadge v-if="row.category" tone="brand">{{ row.category }}</UiBadge>
                <span v-else class="text-neutral-400">—</span>
            </template>

            <template #cell-sent="{ row }">
                <!-- Ikon centang, bukan hanya teks hijau. -->
                <span
                    class="inline-flex items-center gap-1.5 whitespace-nowrap"
                    :class="row.wa_sent_at ? 'text-success' : 'text-neutral-600'"
                >
                    <Check v-if="row.wa_sent_at" class="size-4" aria-hidden="true" />
                    {{ row.wa_sent_at ? 'Terkirim' : 'Belum' }}
                </span>
            </template>

            <template #cell-opened="{ row }">
                {{ row.opened_at ? `${row.opened_count}×` : '—' }}
            </template>

            <template #cell-rsvp="{ row }">
                <span v-if="row.rsvp" class="whitespace-nowrap">
                    {{ row.rsvp.label }}
                    <span class="tabular text-neutral-600">({{ row.rsvp.headcount }})</span>
                </span>
                <span v-else class="text-neutral-400">—</span>
            </template>

            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-3 whitespace-nowrap">
                    <button type="button" class="cursor-pointer text-brand-700 underline-offset-2 hover:underline" @click="copy(row.url)">Salin link</button>
                    <button type="button" class="cursor-pointer text-brand-700 underline-offset-2 hover:underline" @click="openEdit(row)">Ubah</button>
                    <button type="button" class="cursor-pointer text-danger underline-offset-2 hover:underline" @click="removeGuest(row)">Hapus</button>
                </div>
            </template>
        </UiTable>

        <UiPagination
            class="mt-5"
            :links="guests.links"
            :summary="guests.total ? `${guests.from}–${guests.to} dari ${guests.total} tamu` : null"
        />

    </UiPage>

    <UiDialog v-model:open="formOpen" :title="editing ? 'Ubah Tamu' : 'Tambah Tamu'">
        <form id="guest-form" class="flex flex-col gap-4" @submit.prevent="saveGuest">
            <UiInput v-model="guestForm.name" label="Nama tamu" required :error="guestForm.errors.name" />
            <UiSelect v-model="guestForm.category_id" label="Kategori" placeholder="Tanpa kategori" :options="categoryOptions" />
            <UiInput
                v-model="guestForm.phone" label="Nomor WhatsApp" type="tel"
                hint="Opsional. Tanpa nomor, pesan harus disalin manual."
                :error="guestForm.errors.phone"
            />
            <div class="grid grid-cols-2 gap-4">
                <UiInput v-model="guestForm.quota" label="Jumlah orang" type="number" required :error="guestForm.errors.quota" />
                <UiInput v-model="guestForm.table_number" label="Nomor meja" />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input v-model="guestForm.is_vip" type="checkbox" class="size-4 rounded accent-brand-800"> Tamu VIP
            </label>
        </form>

        <template #footer>
            <UiButton variant="ghost" @click="formOpen = false">Batal</UiButton>
            <UiButton type="submit" form="guest-form" :loading="guestForm.processing">Simpan</UiButton>
        </template>
    </UiDialog>

    <UiDialog v-model:open="importOpen" title="Impor Daftar Tamu" size="lg">
        <form id="import-form" class="flex flex-col gap-4" @submit.prevent="runImport">
            <UiTextarea
                v-model="importForm.raw"
                label="Tempel daftar tamu"
                :rows="8"
                :disabled="importForm.file !== null"
                hint="Satu tamu per baris. Kolom opsional dipisah koma: Nama, Nomor, Jumlah orang, Kategori"
                :error="importForm.errors.raw"
            />

            <div class="flex flex-col gap-2">
                <p class="text-sm font-medium">Atau unggah berkas</p>
                <input
                    ref="importFile"
                    type="file"
                    accept=".xlsx,.ods,.csv,text/csv"
                    class="text-sm file:mr-3 file:min-h-11 file:cursor-pointer file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2.5 file:text-sm file:text-brand-700"
                    @change="pilihBerkasImpor"
                >
                <p class="text-xs text-neutral-600">
                    XLSX, ODS, atau CSV. Kolomnya berurutan: nama, nomor, jumlah orang,
                    kategori. Baris judul otomatis dilewati. Isi berkas tidak dipratinjau —
                    hasilnya muncul setelah impor dijalankan.
                </p>
                <p v-if="importForm.errors.file" class="text-sm text-danger">
                    {{ importForm.errors.file }}
                </p>
            </div>

            <UiSelect
                v-model="importForm.category_id"
                label="Kategori untuk semua baris"
                placeholder="Ikuti kolom kategori di tiap baris"
                :options="categoryOptions"
            />

            <div v-if="importPreview" class="rounded-md bg-neutral-50 p-4 ring-1 ring-inset ring-neutral-200">
                <p class="text-sm font-medium">{{ importPreview.total }} baris terbaca — 10 pertama:</p>
                <ul class="mt-2 flex flex-col gap-1 text-sm text-neutral-600">
                    <li v-for="(row, i) in importPreview.rows" :key="i">
                        {{ row.name }}
                        <span v-if="row.phone" class="tabular">· {{ row.phone }}</span>
                        <span>· {{ row.quota }} orang</span>
                        <span v-if="row.category">· {{ row.category }}</span>
                    </li>
                </ul>
                <p class="mt-2 text-xs text-neutral-600">
                    Nama yang sudah ada akan dilewati, bukan menggagalkan seluruh impor.
                </p>
            </div>
        </form>

        <template #footer>
            <UiButton variant="ghost" @click="importOpen = false">Batal</UiButton>
            <UiButton type="submit" form="import-form" :loading="importForm.processing">Impor</UiButton>
        </template>
    </UiDialog>
</template>
