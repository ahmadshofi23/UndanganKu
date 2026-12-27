<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import GuestImportStatus from '../../../Components/GuestImportStatus.vue';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiDialog from '../../../Components/Ui/UiDialog.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiInput from '../../../Components/Ui/UiInput.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiStat from '../../../Components/Ui/UiStat.vue';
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
</script>

<template>
    <Head :title="`Tamu — ${invitation.title}`" />

    <div class="mx-auto max-w-[1200px] px-5 py-8">
        <Link :href="invitation.edit_url" class="text-sm text-sage-700 hover:underline">← Editor undangan</Link>

        <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-h1">Tamu</h1>
                <p class="mt-1 text-sm text-neutral-600">{{ invitation.title }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <UiButton variant="ghost" @click="importOpen = true">Impor Daftar</UiButton>
                <UiButton variant="ghost" :href="invitation.message_url">Buat Pesan</UiButton>
                <UiButton v-if="invitation.attendance_url" variant="ghost" :href="invitation.attendance_url">
                    Kehadiran Hari H
                </UiButton>
                <UiButton @click="openCreate">Tambah Tamu</UiButton>
            </div>
        </div>

        <GuestImportStatus
            :import="props.import"
            :only="['import', 'guests', 'summary']"
            class="mt-4"
        />

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <UiStat label="Total tamu" :value="summary.total" />
            <UiStat label="Sudah dikirim" :value="summary.sent" />
            <UiStat label="Sudah membuka" :value="summary.opened" />
            <UiStat
                label="Perkiraan hadir"
                :value="summary.headcount"
                hint="Jumlah orang dari RSVP hadir — angka untuk katering"
                tone="success"
            />
        </div>

        <UiCard class="mt-5 flex flex-wrap items-end gap-3 p-4">
            <label class="flex flex-col gap-1.5">
                <span class="text-sm font-medium text-neutral-800">Cari nama</span>
                <input
                    v-model="search"
                    type="search"
                    class="min-h-11 w-56 rounded-md bg-white px-3 ring-1 ring-inset ring-neutral-200 focus:outline-none focus:ring-sage-500"
                >
            </label>

            <UiSelect
                label="Kategori" placeholder="Semua" class="w-40"
                :model-value="filters.category ?? ''" :options="categoryOptions"
                @update:model-value="(v) => apply({ category: v || null })"
            />
            <UiSelect
                label="Status kirim" placeholder="Semua" class="w-40"
                :model-value="filters.sent ?? ''" :options="SENT"
                @update:model-value="(v) => apply({ sent: v || null })"
            />
            <UiSelect
                label="Dibuka" placeholder="Semua" class="w-40"
                :model-value="filters.opened ?? ''" :options="OPENED"
                @update:model-value="(v) => apply({ opened: v || null })"
            />
            <UiSelect
                label="RSVP" placeholder="Semua" class="w-40"
                :model-value="filters.rsvp ?? ''" :options="RSVP"
                @update:model-value="(v) => apply({ rsvp: v || null })"
            />
        </UiCard>

        <!-- Aksi massal muncul hanya saat ada yang dipilih. -->
        <div
            v-if="selected.length"
            class="mt-4 flex flex-wrap items-center gap-3 rounded-md bg-sage-50 px-4 py-3 ring-1 ring-inset ring-sage-100"
        >
            <p class="text-sm font-medium text-sage-900">{{ selected.length }} tamu dipilih</p>
            <UiSelect
                v-model="bulkForm.category_id" placeholder="Pindah kategori…"
                :options="categoryOptions" class="w-44"
                @update:model-value="() => runBulk('category')"
            />
            <UiButton size="sm" variant="ghost" @click="runBulk('mark_sent')">Tandai terkirim</UiButton>
            <UiButton size="sm" variant="danger" @click="runBulk('delete')">Hapus</UiButton>
            <button type="button" class="ml-auto text-sm text-neutral-600 hover:underline" @click="selected = []">
                Batal pilih
            </button>
        </div>

        <UiEmptyState
            v-if="!guests.data.length"
            class="mt-6"
            title="Belum ada tamu"
            description="Tambahkan satu per satu, atau tempel seluruh daftar sekaligus lewat Impor Daftar."
        />

        <UiCard v-else class="mt-5 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3">
                            <input v-model="allChecked" type="checkbox" class="size-4 rounded accent-sage-500" aria-label="Pilih semua">
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kategori</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kirim</th>
                        <th scope="col" class="px-4 py-3 font-medium">Dibuka</th>
                        <th scope="col" class="px-4 py-3 font-medium">RSVP</th>
                        <th scope="col" class="px-4 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    <tr v-for="guest in guests.data" :key="guest.id" class="hover:bg-neutral-50">
                        <td class="px-4 py-3">
                            <input
                                v-model="selected" :value="guest.id" type="checkbox"
                                class="size-4 rounded accent-sage-500" :aria-label="`Pilih ${guest.name}`"
                            >
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-medium text-neutral-900">{{ guest.name }}</span>
                            <UiBadge v-if="guest.is_vip" tone="gold" class="ml-2">VIP</UiBadge>
                            <p v-if="guest.phone" class="tabular text-xs text-neutral-600">{{ guest.phone }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <UiBadge v-if="guest.category" tone="sage">{{ guest.category }}</UiBadge>
                            <span v-else class="text-neutral-400">—</span>
                        </td>
                        <td class="px-4 py-3">
                            <span :class="guest.wa_sent_at ? 'text-success' : 'text-neutral-400'">
                                {{ guest.wa_sent_at ? 'Terkirim' : 'Belum' }}
                            </span>
                        </td>
                        <td class="tabular px-4 py-3">
                            {{ guest.opened_at ? `${guest.opened_count}×` : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <span v-if="guest.rsvp">
                                {{ guest.rsvp.label }}
                                <span class="tabular text-neutral-600">({{ guest.rsvp.headcount }})</span>
                            </span>
                            <span v-else class="text-neutral-400">—</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-3">
                                <button type="button" class="text-sage-700 hover:underline" @click="copy(guest.url)">Salin link</button>
                                <button type="button" class="text-sage-700 hover:underline" @click="openEdit(guest)">Ubah</button>
                                <button type="button" class="text-danger hover:underline" @click="removeGuest(guest)">Hapus</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </UiCard>

        <nav v-if="guests.links.length > 3" class="mt-5 flex flex-wrap gap-1" aria-label="Halaman">
            <component
                :is="link.url ? Link : 'span'"
                v-for="link in guests.links"
                :key="link.label"
                :href="link.url"
                class="min-h-11 rounded-md px-3 py-2.5 text-sm"
                :class="link.active ? 'bg-sage-500 text-white' : link.url ? 'text-neutral-600 hover:bg-neutral-100' : 'text-neutral-400'"
                v-html="link.label"
            />
        </nav>
    </div>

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
                <input v-model="guestForm.is_vip" type="checkbox" class="size-4 rounded accent-sage-500"> Tamu VIP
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
                    class="text-sm file:mr-3 file:min-h-11 file:cursor-pointer file:rounded-md file:border-0 file:bg-sage-50 file:px-3 file:py-2.5 file:text-sm file:text-sage-700"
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
