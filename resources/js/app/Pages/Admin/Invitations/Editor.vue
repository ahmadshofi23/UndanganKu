<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, Send, Upload, Users } from 'lucide-vue-next';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiDialog from '../../../Components/Ui/UiDialog.vue';
import UiInput from '../../../Components/Ui/UiInput.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiTextarea from '../../../Components/Ui/UiTextarea.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import MediaCropper from '../../../Components/MediaCropper.vue';

const props = defineProps({
    invitation: { type: Object, required: true },
    persons: { type: Array, required: true },
    events: { type: Array, required: true },
    media: { type: Object, required: true },
    themes: { type: Array, required: true },
    checklist: { type: Array, required: true },
    skipped: { type: Array, required: true },
    previewUrl: { type: String, required: true },
    can: { type: Object, required: true },
});

const TABS = [
    { key: 'data', label: 'Data' },
    { key: 'tampilan', label: 'Tampilan' },
    { key: 'pengaturan', label: 'Pengaturan' },
    { key: 'seo', label: 'SEO' },
];

const tab = ref('data');

/* --- pratinjau --- */
const preview = ref(null);
const previewKey = ref(0);

// iframe menampilkan halaman undangan yang sebenarnya, bukan tiruan.
// Dimuat ulang setelah simpan, bukan tiap ketikan — memuat ulang halaman
// penuh tiap 400 ms akan membuat editor tersendat.
function refreshPreview() {
    previewKey.value++;
}

/* --- tab Data --- */
const dataForm = useForm({
    title: props.invitation.title,
    persons: props.persons.map((p) => ({ ...p })),
    events: props.events.map((e) => ({ ...e })),
});

const ROLES = [
    { value: 'bride', label: 'Mempelai perempuan' },
    { value: 'groom', label: 'Mempelai laki-laki' },
];

function addEvent() {
    dataForm.events.push({
        id: null, key: 'resepsi', name: 'Resepsi',
        is_primary: dataForm.events.length === 0,
        starts_at: '', ends_at: null, timezone: 'Asia/Jakarta',
        venue_name: '', address: '', maps_url: '', lat: null, lng: null, note: '',
    });
}

function removeEvent(index) {
    dataForm.events.splice(index, 1);
}

// Tepat satu acara utama: countdown membacanya, dan ada partial unique
// index yang akan menolak dua-duanya.
function setPrimary(index) {
    dataForm.events.forEach((event, i) => (event.is_primary = i === index));
}

function saveData() {
    dataForm.patch(route('admin.invitations.data', props.invitation.slug), {
        preserveScroll: true,
        onSuccess: refreshPreview,
    });
}

/* --- tab Tampilan --- */
const appearanceForm = useForm({
    theme_version_id: props.invitation.theme_version_id,
    theme_overrides: props.invitation.theme_overrides ?? {},
});

const themeOptions = computed(() =>
    props.themes.map((t) => ({ value: t.version_id, label: `${t.name} (${t.tier})` })),
);

function saveAppearance() {
    appearanceForm.patch(route('admin.invitations.appearance', props.invitation.slug), {
        preserveScroll: true,
        onSuccess: refreshPreview,
    });
}

/* --- tab Pengaturan --- */
const settingsForm = useForm({
    slug: props.invitation.slug,
    locale: props.invitation.settings?.locale ?? 'id',
    settings: {
        rsvp_enabled: props.invitation.settings?.rsvp_enabled ?? true,
        moderate_wishes: props.invitation.settings?.moderate_wishes ?? false,
        show_name_disclaimer: props.invitation.settings?.show_name_disclaimer ?? true,
        music_autoplay: props.invitation.settings?.music_autoplay ?? false,
    },
});

function saveSettings() {
    settingsForm.patch(route('admin.invitations.settings', props.invitation.slug), {
        preserveScroll: true,
        onSuccess: refreshPreview,
    });
}

/* --- media --- */
const uploadForm = useForm({ collection: 'gallery', files: [] });

function upload(collection, event) {
    uploadForm.collection = collection;
    uploadForm.files = [...event.target.files];

    uploadForm.post(route('admin.invitations.media.store', props.invitation.slug), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => { uploadForm.reset('files'); refreshPreview(); },
    });

    event.target.value = '';
}

/*
 * Potongan foto disimpan sebagai koordinat, jadi membetulkan bingkai yang
 * meleset tidak menyentuh berkas aslinya. Customer yang salah membingkai
 * fotonya tidak selalu sadar dan tidak selalu mau mengunggah ulang; di
 * sini Anda bisa membetulkannya sendiri.
 *
 * Aspeknya sama dengan di portal: sampul memenuhi layar ponsel, galeri
 * memakai 3:4. Angka itu hanya menentukan bingkai pemotong — tema tetap
 * bebas menampilkannya dengan aspek lain.
 */
const ASPEK = { cover: 9 / 16, gallery: 3 / 4 };

const potong = ref(null);

function aturPotongan(item) {
    potong.value = {
        media: item,
        aspect: ASPEK[item.collection] ?? 3 / 4,
        crop: item.crop,
    };
}

function simpanPotongan() {
    router.patch(
        route('admin.invitations.media.update', [props.invitation.slug, potong.value.media.id]),
        { crop: potong.value.crop },
        {
            preserveScroll: true,
            onSuccess: refreshPreview,
            onFinish: () => (potong.value = null),
        },
    );
}

function removeMedia(id) {
    router.delete(route('admin.invitations.media.destroy', [props.invitation.slug, id]), {
        preserveScroll: true,
        onSuccess: refreshPreview,
    });
}

/* --- status --- */
const blockers = computed(() => props.checklist.filter((i) => i.blocking && !i.done));

function changeStatus(status) {
    router.post(route('admin.invitations.status', props.invitation.slug), { status }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Editor — ${invitation.title}`" />

    <UiPage width="wide">
            <UiPageHeader
                :title="invitation.title"
                :breadcrumb="invitation.order_url
                    ? [
                        { label: 'Pesanan', href: route('admin.orders.index') },
                        { label: 'Detail pesanan', href: invitation.order_url },
                        { label: 'Editor' },
                    ]
                    : [{ label: 'Editor' }]"
            >
                <template #meta>
                    <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-neutral-600">
                        <UiBadge dot>{{ invitation.status_label }}</UiBadge>
                        <span>{{ invitation.client }}</span>
                        <span aria-hidden="true">·</span>
                        <span class="font-mono">/{{ invitation.slug }}</span>
                    </p>
                </template>

                <template #actions>
                    <UiButton variant="secondary" :icon="ExternalLink" external :href="previewUrl">Pratinjau</UiButton>
                    <UiButton variant="secondary" :icon="Users" :href="route('admin.guests.index', invitation.slug)">
                        Kelola Tamu
                    </UiButton>
                    <UiButton
                        variant="secondary"
                        :icon="Send"
                        :disabled="blockers.length > 0"
                        @click="changeStatus('in_review')"
                    >Minta Review</UiButton>
                    <UiButton
                        v-if="can.publish"
                        :icon="Upload"
                        :disabled="blockers.length > 0"
                        @click="changeStatus('published')"
                    >Terbitkan</UiButton>
                </template>
            </UiPageHeader>

            <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <!-- Panel kiri: form -->
                <div>
                    <div class="flex gap-1 border-b border-neutral-200" role="tablist">
                        <button
                            v-for="item in TABS"
                            :key="item.key"
                            type="button"
                            role="tab"
                            :aria-selected="tab === item.key"
                            class="min-h-11 border-b-2 px-4 text-sm font-medium transition-colors"
                            :class="tab === item.key
                                ? 'border-brand-800 text-brand-700'
                                : 'border-transparent text-neutral-600 hover:text-brand-700'"
                            @click="tab = item.key"
                        >{{ item.label }}</button>
                    </div>

                    <!-- Data -->
                    <form v-show="tab === 'data'" class="mt-6 flex flex-col gap-6" @submit.prevent="saveData">
                        <UiCard class="flex flex-col gap-5">
                            <UiInput v-model="dataForm.title" label="Judul undangan" required :error="dataForm.errors.title" />
                        </UiCard>

                        <UiCard class="flex flex-col gap-5">
                            <h2 class="card-title">Mempelai</h2>
                            <div v-for="(person, i) in dataForm.persons" :key="i" class="grid gap-4 border-t border-neutral-200 pt-5 first:border-0 first:pt-0 sm:grid-cols-2">
                                <UiSelect v-model="person.role" label="Peran" :options="ROLES" />
                                <UiInput v-model="person.nickname" label="Nama panggilan" required />
                                <UiInput v-model="person.full_name" label="Nama lengkap" required class="sm:col-span-2" />
                                <UiInput v-model="person.title_prefix" label="Gelar depan" hint="mis. dr., H." />
                                <UiInput v-model="person.title_suffix" label="Gelar belakang" hint="mis. S.Kom., M.M." />
                                <UiInput v-model="person.father_name" label="Nama ayah" />
                                <UiInput v-model="person.mother_name" label="Nama ibu" />
                                <UiInput
                                    v-model="person.child_order"
                                    label="Urutan anak"
                                    hint="Teks bebas, mis. &quot;Putri pertama dari dua bersaudara&quot;"
                                />
                                <UiInput v-model="person.instagram" label="Instagram" />
                            </div>
                            <p v-if="dataForm.errors.persons" class="text-sm text-danger">{{ dataForm.errors.persons }}</p>
                        </UiCard>

                        <UiCard class="flex flex-col gap-5">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="card-title">Acara</h2>
                                <UiButton size="sm" variant="ghost" @click="addEvent">Tambah Acara</UiButton>
                            </div>

                            <div v-for="(event, i) in dataForm.events" :key="i" class="grid gap-4 border-t border-neutral-200 pt-5 first:border-0 first:pt-0 sm:grid-cols-2">
                                <UiInput v-model="event.name" label="Nama acara" required />
                                <UiInput v-model="event.key" label="Kunci" hint="akad, resepsi, …" required />
                                <UiInput v-model="event.starts_at" label="Mulai" type="datetime-local" required />
                                <UiInput v-model="event.ends_at" label="Selesai (opsional)" type="datetime-local" />
                                <UiInput v-model="event.timezone" label="Zona waktu" required />
                                <UiInput v-model="event.venue_name" label="Nama tempat" required />
                                <UiTextarea v-model="event.address" label="Alamat" :rows="2" class="sm:col-span-2" />
                                <UiInput v-model="event.maps_url" label="Tautan Google Maps" />
                                <div class="grid grid-cols-2 gap-3">
                                    <UiInput v-model="event.lat" label="Lat" />
                                    <UiInput v-model="event.lng" label="Lng" />
                                </div>

                                <div class="flex flex-wrap items-center gap-4 sm:col-span-2">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input
                                            type="radio"
                                            name="primary-event"
                                            class="accent-brand-800"
                                            :checked="event.is_primary"
                                            @change="setPrimary(i)"
                                        >
                                        Acara utama (dasar hitung mundur)
                                    </label>
                                    <span v-if="event.has_map" class="text-xs text-success">Peta tersedia</span>
                                    <button
                                        v-if="dataForm.events.length > 1"
                                        type="button"
                                        class="ml-auto min-h-11 text-sm text-danger hover:underline"
                                        @click="removeEvent(i)"
                                    >Hapus acara</button>
                                </div>
                            </div>
                            <p v-if="dataForm.errors.events" class="text-sm text-danger">{{ dataForm.errors.events }}</p>
                        </UiCard>

                        <UiCard class="flex flex-col gap-5">
                            <h2 class="card-title">Foto</h2>

                            <div v-for="collection in ['cover', 'gallery']" :key="collection">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-medium capitalize">{{ collection === 'cover' ? 'Sampul' : 'Galeri' }}</p>
                                    <label class="min-h-11 cursor-pointer rounded-md px-3 py-2.5 text-sm text-brand-700 ring-1 ring-inset ring-neutral-200 hover:bg-brand-50">
                                        Unggah
                                        <input
                                            type="file"
                                            class="sr-only"
                                            accept="image/jpeg,image/png,image/webp"
                                            :multiple="collection === 'gallery'"
                                            @change="upload(collection, $event)"
                                        >
                                    </label>
                                </div>

                                <div v-if="media[collection]?.length" class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-5">
                                    <figure v-for="item in media[collection]" :key="item.id" class="relative">
                                        <img :src="item.url" alt="" class="aspect-[3/4] w-full rounded-md object-cover ring-1 ring-neutral-200">
                                        <figcaption v-if="!item.processed" class="absolute inset-x-1 bottom-1 rounded bg-warning/90 px-1 text-center text-[10px] text-white">
                                            Diproses…
                                        </figcaption>
                                        <button
                                            type="button"
                                            class="absolute top-1 right-1 flex size-7 items-center justify-center rounded-full bg-neutral-900/70 text-white"
                                            :aria-label="`Hapus foto ${item.id}`"
                                            @click="removeMedia(item.id)"
                                        >×</button>
                                        <button
                                            v-if="item.processed"
                                            type="button"
                                            class="absolute inset-x-1 bottom-1 rounded bg-neutral-900/70 px-1 py-0.5 text-[10px] text-white"
                                            @click="aturPotongan(item)"
                                        >Atur potongan</button>
                                    </figure>
                                </div>
                                <p v-else class="mt-2 text-sm text-neutral-600">Belum ada foto.</p>
                            </div>

                            <p v-if="uploadForm.errors.files" class="text-sm text-danger">{{ uploadForm.errors.files }}</p>
                        </UiCard>

                        <div><UiButton type="submit" size="lg" :loading="dataForm.processing">Simpan Draf</UiButton></div>
                    </form>

                    <!-- Tampilan -->
                    <form v-show="tab === 'tampilan'" class="mt-6 flex flex-col gap-6" @submit.prevent="saveAppearance">
                        <UiCard class="flex flex-col gap-5">
                            <h2 class="card-title">Tema</h2>
                            <UiSelect
                                v-model="appearanceForm.theme_version_id"
                                label="Tema terbit"
                                :options="themeOptions"
                                :error="appearanceForm.errors.theme_version_id"
                            />
                            <p class="text-sm text-neutral-600">
                                Pemilihan varian per section dan override token masuk Theme Builder (Fase 3).
                            </p>
                        </UiCard>

                        <div><UiButton type="submit" :loading="appearanceForm.processing">Simpan Tampilan</UiButton></div>
                    </form>

                    <!-- Pengaturan -->
                    <form v-show="tab === 'pengaturan'" class="mt-6 flex flex-col gap-6" @submit.prevent="saveSettings">
                        <UiCard class="flex flex-col gap-5">
                            <UiInput
                                v-model="settingsForm.slug"
                                label="Alamat undangan"
                                :prefix="'/'"
                                :error="settingsForm.errors.slug"
                                :hint="invitation.published_at ? 'Tidak bisa diubah setelah terbit.' : null"
                                :disabled="!!invitation.published_at"
                            />

                            <UiSelect
                                v-model="settingsForm.locale"
                                label="Bahasa"
                                :options="[{ value: 'id', label: 'Indonesia' }, { value: 'en', label: 'English' }]"
                            />

                            <label
                                v-for="(label, key) in {
                                    rsvp_enabled: 'Konfirmasi kehadiran aktif',
                                    moderate_wishes: 'Moderasi ucapan sebelum tampil',
                                    show_name_disclaimer: 'Tampilkan disclaimer kesalahan nama',
                                    music_autoplay: 'Musik mulai setelah undangan dibuka',
                                }"
                                :key="key"
                                class="flex items-center gap-3 text-sm text-neutral-800"
                            >
                                <input v-model="settingsForm.settings[key]" type="checkbox" class="size-4 rounded accent-brand-800">
                                {{ label }}
                            </label>
                        </UiCard>

                        <div><UiButton type="submit" :loading="settingsForm.processing">Simpan Pengaturan</UiButton></div>
                    </form>

                    <!-- SEO -->
                    <div v-show="tab === 'seo'" class="mt-6">
                        <UiCard class="flex flex-col gap-4">
                            <h2 class="card-title">Pratinjau WhatsApp</h2>
                            <p class="text-sm text-neutral-600">
                                Kartu ini dibuat ulang otomatis setiap data mempelai, tanggal, atau
                                sampul berubah. Perayap WhatsApp tidak menjalankan JavaScript, jadi
                                nama dan tanggal digambar ke dalam gambarnya.
                            </p>
                            <img
                                v-if="invitation.og_image_path"
                                :src="`/storage/${invitation.og_image_path}`"
                                alt="Kartu pratinjau WhatsApp"
                                class="w-full max-w-lg rounded-md ring-1 ring-neutral-200"
                            >
                            <p v-else class="text-sm text-warning">
                                Belum dibuat — simpan data undangan sekali untuk membuatnya.
                            </p>
                        </UiCard>
                    </div>
                </div>

                <!-- Panel kanan: pratinjau + checklist -->
                <aside class="flex flex-col gap-5">
                    <div>
                        <div class="mx-auto w-full max-w-[280px] overflow-hidden rounded-[28px] bg-neutral-900 p-2 shadow-lg">
                            <iframe
                                :key="previewKey"
                                ref="preview"
                                :src="previewUrl"
                                title="Pratinjau undangan"
                                class="aspect-[375/812] w-full rounded-[22px] bg-white"
                                loading="lazy"
                            />
                        </div>
                        <button type="button" class="mt-2 w-full min-h-11 text-sm text-brand-700 hover:underline" @click="refreshPreview">
                            Muat ulang pratinjau
                        </button>
                    </div>

                    <UiCard>
                        <h2 class="card-title">Sebelum dikirim</h2>
                        <ul class="mt-3 flex flex-col gap-2">
                            <li v-for="item in checklist" :key="item.key" class="flex items-start gap-2 text-sm">
                                <span
                                    class="mt-0.5"
                                    :class="item.done ? 'text-success' : item.blocking ? 'text-danger' : 'text-neutral-400'"
                                    aria-hidden="true"
                                >{{ item.done ? '✓' : '○' }}</span>
                                <button
                                    type="button"
                                    class="text-left"
                                    :class="item.done ? 'text-neutral-600' : 'text-neutral-900 hover:underline'"
                                    @click="tab = item.tab"
                                >{{ item.label }}</button>
                                <span class="sr-only">{{ item.done ? 'sudah' : 'belum' }}</span>
                            </li>
                        </ul>
                    </UiCard>

                    <UiCard v-if="skipped.length">
                        <h2 class="card-title">Section tidak tampil</h2>
                        <ul class="mt-3 flex flex-col gap-2">
                            <li
                                v-for="item in skipped"
                                :key="item.key"
                                class="rounded-md bg-warning/10 px-3 py-2 text-sm text-warning ring-1 ring-inset ring-warning/25"
                            >{{ item.message }}</li>
                        </ul>
                    </UiCard>
                </aside>
            </div>

        <UiDialog
            :open="potong !== null"
            title="Atur potongan foto"
            @update:open="(terbuka) => terbuka || (potong = null)"
        >
            <div v-if="potong" class="flex flex-col gap-4">
                <p class="text-sm text-neutral-600">
                    Geser fotonya, lalu atur perbesarannya. Berkas aslinya tidak disentuh —
                    potongan ini hanya koordinat, jadi bisa diubah lagi kapan saja.
                </p>

                <MediaCropper
                    :src="potong.media.source_url"
                    :aspect="potong.aspect"
                    :crop="potong.media.crop"
                    @update:crop="(crop) => (potong.crop = crop)"
                />

                <div class="flex justify-end gap-2">
                    <UiButton variant="ghost" @click="potong = null">Batal</UiButton>
                    <UiButton @click="simpanPotongan">Simpan potongan</UiButton>
                </div>
            </div>
        </UiDialog>
    </UiPage>
</template>
