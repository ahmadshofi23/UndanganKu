<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Check, CloudOff, Loader2, Send } from 'lucide-vue-next';
import GuestImportStatus from '../../Components/GuestImportStatus.vue';
import MediaCropper from '../../Components/MediaCropper.vue';
import StepEvents from '../../Components/Portal/StepEvents.vue';
import StepGift from '../../Components/Portal/StepGift.vue';
import StepPersons from '../../Components/Portal/StepPersons.vue';
import StepStory from '../../Components/Portal/StepStory.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiDialog from '../../Components/Ui/UiDialog.vue';
import UiInput from '../../Components/Ui/UiInput.vue';
import UiSelect from '../../Components/Ui/UiSelect.vue';
import UiTextarea from '../../Components/Ui/UiTextarea.vue';
import UiAlert from '../../Components/Ui/UiAlert.vue';
import UiToast from '../../Components/Ui/UiToast.vue';

const props = defineProps({
    order: { type: Object, required: true },
    steps: { type: Array, required: true },
    data: { type: Object, required: true },
    completeness: { type: Object, required: true },
    blockers: { type: Array, required: true },
    locked: { type: Boolean, required: true },
    urls: { type: Object, required: true },
    import: { type: Object, default: null },
});

const current = ref(props.steps[0].key);
const saving = ref(false);
const savedAt = ref(null);
const saveError = ref(null);

/*
 * Satu salinan lokal yang diedit bebas, lalu dikirim per langkah. Mengikat
 * langsung ke props akan membuat form ter-render ulang setiap autosave
 * selesai — kursor customer melompat di tengah mengetik.
 */
const draft = reactive({
    persons: props.data.persons.map((p) => ({ ...p })),
    events: props.data.events.map((e) => ({ ...e })),
    stories: props.data.stories.map((s) => ({ ...s })),
    gifts: props.data.gifts.map((g) => ({ ...g })),
    settings: {
        locale: props.data.settings.locale ?? 'id',
        rsvp_enabled: props.data.settings.rsvp_enabled ?? true,
        moderate_wishes: props.data.settings.moderate_wishes ?? false,
        show_name_disclaimer: props.data.settings.show_name_disclaimer ?? true,
        quote: props.data.settings.quote ?? '',
        quote_source: props.data.settings.quote_source ?? '',
    },
});

const PAYLOAD = {
    persons: () => ({ persons: draft.persons }),
    events: () => ({ events: draft.events }),
    story: () => ({ stories: draft.stories }),
    gift: () => ({ gifts: draft.gifts }),
    settings: () => ({ ...draft.settings }),
};

let timer = null;

async function save(step) {
    if (props.locked || !PAYLOAD[step]) {
        return;
    }

    saving.value = true;
    saveError.value = null;

    try {
        const response = await fetch(props.urls.save, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ step, payload: PAYLOAD[step]() }),
        });

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        savedAt.value = new Date();
    } catch {
        // Jangan diam: customer yang mengira datanya tersimpan lalu menutup
        // tab akan kehilangan isian satu langkah penuh.
        saveError.value = 'Gagal menyimpan. Periksa koneksi Anda — jangan tutup halaman ini dulu.';
    } finally {
        saving.value = false;
    }
}

function scheduleSave(step) {
    clearTimeout(timer);
    timer = setTimeout(() => save(step), 800);
}

watch(() => draft.persons, () => scheduleSave('persons'), { deep: true });
watch(() => draft.events, () => scheduleSave('events'), { deep: true });
watch(() => draft.stories, () => scheduleSave('story'), { deep: true });
watch(() => draft.gifts, () => scheduleSave('gift'), { deep: true });
watch(() => draft.settings, () => scheduleSave('settings'), { deep: true });

const doneCount = computed(() => Object.values(props.completeness).filter(Boolean).length);

function go(key) {
    // Simpan langkah yang ditinggalkan sebelum pindah, tanpa menunggu debounce.
    clearTimeout(timer);
    save(current.value);
    current.value = key;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

const index = computed(() => props.steps.findIndex((s) => s.key === current.value));
const prev = computed(() => props.steps[index.value - 1] ?? null);
const next = computed(() => props.steps[index.value + 1] ?? null);

/* --- foto --- */
const uploadForm = useForm({ collection: 'gallery', files: [], crop: [] });

/*
 * Sampul memenuhi layar ponsel; galeri memakai 3:4, aspek bawaan engine.
 * Angka ini hanya menentukan bingkai pemotong — temanya tetap bebas
 * menampilkannya dengan aspek lain, dan foto aslinya tidak pernah hilang.
 */
const ASPEK = { cover: 9 / 16, gallery: 3 / 4 };

/*
 * Potongan diatur sebelum berkasnya terkirim, tapi yang terkirim tetap foto
 * aslinya berikut koordinat — bukan foto yang sudah dipotong. Jadi bingkai
 * yang meleset bisa dibetulkan nanti tanpa mengunggah ulang.
 */
const potong = ref(null);

function pilihBerkas(collection, event) {
    const berkas = [...event.target.files];
    event.target.value = '';

    if (berkas.length === 0) return;

    potong.value = {
        mode: 'unggah',
        collection,
        aspect: ASPEK[collection],
        i: 0,
        item: berkas.map((file) => ({
            file,
            src: URL.createObjectURL(file),
            crop: null,
        })),
    };
}

function aturPotongan(media) {
    potong.value = {
        mode: 'ubah',
        collection: media.collection,
        aspect: ASPEK[media.collection],
        i: 0,
        media,
        item: [{ src: media.source_url, crop: media.crop }],
    };
}

const sedangDipotong = computed(() => potong.value?.item[potong.value.i] ?? null);

const adaLagi = computed(
    () => potong.value !== null && potong.value.i < potong.value.item.length - 1,
);

function simpanPotongan(crop) {
    if (sedangDipotong.value !== null) {
        sedangDipotong.value.crop = crop;
    }
}

function lanjut() {
    if (adaLagi.value) {
        potong.value.i += 1;

        return;
    }

    potong.value.mode === 'unggah' ? kirimUnggahan() : kirimPotongan();
}

/* Lewati semua: sisanya dibiarkan tanpa potongan, yang berarti bagian
 * tengah foto — perilaku yang sama persis dengan sebelum ada pemotong. */
function lewatiSemua() {
    potong.value.item.slice(potong.value.i).forEach((item) => (item.crop = null));
    potong.value.mode === 'unggah' ? kirimUnggahan() : kirimPotongan();
}

function tutupPotong() {
    potong.value?.item.forEach((item) => {
        if (item.file) URL.revokeObjectURL(item.src);
    });
    potong.value = null;
}

function kirimUnggahan() {
    const { collection, item } = potong.value;

    uploadForm.collection = collection;
    uploadForm.files = item.map((i) => i.file);
    uploadForm.crop = item.map((i) => i.crop);

    uploadForm.post(props.urls.media, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => uploadForm.reset('files', 'crop'),
        onFinish: tutupPotong,
    });
}

function kirimPotongan() {
    const { media, item } = potong.value;

    router.patch(
        media.update_url,
        { crop: item[0].crop },
        { preserveScroll: true, onFinish: tutupPotong },
    );
}

const cover = computed(() => props.data.media.find((m) => m.collection === 'cover') ?? null);
const gallery = computed(() => props.data.media.filter((m) => m.collection === 'gallery'));

/* --- tamu --- */
const guestForm = useForm({ raw: '', file: null });

/*
 * Berkas dan tempelan saling meniadakan: kalau keduanya terkirim, server
 * memakai berkasnya, dan textarea yang masih terisi membuat orang mengira
 * daftar tempelannya ikut masuk.
 */
function pilihDaftar(event) {
    guestForm.file = event.target.files[0] ?? null;

    if (guestForm.file) {
        guestForm.raw = '';
    }
}

function kirimDaftar() {
    guestForm.post(props.urls.guests, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            guestForm.reset();

            // Input berkas tidak bisa di-v-model (read-only), jadi
            // dikosongkan langsung — tanpa ini namanya tetap tertulis
            // padahal datanya sudah terkirim.
            if (berkasInput.value) berkasInput.value.value = '';
        },
    });
}

const berkasInput = ref(null);

/* --- kirim --- */
const submitForm = useForm({});

function submit() {
    if (!confirm('Kirim data ke admin? Setelah dikirim, isian tidak bisa diubah lagi.')) {
        return;
    }

    clearTimeout(timer);
    submitForm.post(props.urls.submit, { preserveScroll: true });
}
</script>

<template>
    <Head title="Lengkapi Data Undangan" />

    <div class="min-h-dvh bg-neutral-50">
        <header class="sticky top-0 z-30 border-b border-neutral-200 bg-white/95 backdrop-blur-md">
            <div class="mx-auto flex max-w-(--container-page) flex-wrap items-center justify-between gap-3 px-5 py-3.5 md:px-8">
                <div>
                    <p class="font-display text-h3 text-brand-900">Undangan<span class="text-brass-700">Ku</span></p>
                    <p class="text-sm text-neutral-600">
                        {{ order.couple || 'Undangan Anda' }}
                        <span v-if="order.code" class="tabular font-mono"> · {{ order.code }}</span>
                    </p>
                </div>

                <!--
                    Keadaan simpan otomatis: ikon berputar saat menyimpan,
                    centang saat selesai. Teks saja terlalu mudah terlewat
                    padahal inilah yang menenangkan pengisi formulir panjang.
                -->
                <p
                    v-if="!locked"
                    class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
                    :class="saveError
                        ? 'bg-danger/10 text-danger ring-danger/25'
                        : 'bg-neutral-100 text-neutral-700 ring-neutral-200'"
                    aria-live="polite"
                >
                    <template v-if="saveError">
                        <CloudOff class="size-3.5" aria-hidden="true" />
                        {{ saveError }}
                    </template>
                    <template v-else-if="saving">
                        <Loader2 class="size-3.5 animate-spin" aria-hidden="true" />
                        Menyimpan…
                    </template>
                    <template v-else-if="savedAt">
                        <Check class="size-3.5 text-success" aria-hidden="true" />
                        Tersimpan otomatis
                    </template>
                    <template v-else>Perubahan tersimpan otomatis</template>
                </p>
            </div>
        </header>

        <div v-if="locked" class="border-b border-success/25 bg-success/10">
            <p class="mx-auto max-w-(--container-page) px-5 py-3 text-center text-sm text-success md:px-8" role="status">
                Data Anda sudah kami terima dan sedang dikerjakan. Halaman ini jadi
                hanya-baca. Hubungi kami lewat WhatsApp bila ada yang perlu diubah.
            </p>
        </div>

        <main class="mx-auto grid max-w-(--container-page) items-start gap-6 px-5 py-8 md:px-8 lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-10">
            <!-- Daftar langkah -->
            <nav aria-label="Langkah pengisian" class="min-w-0 lg:sticky lg:top-24">
                <!-- Kemajuan sebagai bilah, bukan hanya kalimat: formulir ini
                     panjang dan pengisi perlu tahu sisanya berapa. -->
                <p class="text-sm font-medium text-neutral-800">
                    <span class="tabular">{{ doneCount }}</span> dari
                    <span class="tabular">{{ steps.length }}</span> langkah siap
                </p>
                <div
                    class="mt-2 h-1.5 overflow-hidden rounded-full bg-neutral-200"
                    role="progressbar"
                    :aria-valuenow="doneCount"
                    :aria-valuemin="0"
                    :aria-valuemax="steps.length"
                >
                    <div
                        class="h-full rounded-full bg-brand-800 transition-[width] duration-300 ease-out"
                        :style="{ width: `${(doneCount / steps.length) * 100}%` }"
                    />
                </div>

                <ol class="mt-4 flex gap-2 overflow-x-auto pb-1 lg:flex-col lg:gap-0.5 lg:overflow-visible lg:pb-0">
                    <li v-for="(step, i) in steps" :key="step.key" class="shrink-0">
                        <button
                            type="button"
                            :aria-current="current === step.key ? 'step' : undefined"
                            class="flex min-h-11 w-full cursor-pointer items-center gap-2.5 rounded-md px-3 text-left text-sm font-medium transition-colors duration-[120ms]"
                            :class="current === step.key
                                ? 'bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-200'
                                : 'text-neutral-700 hover:bg-neutral-100'"
                            @click="go(step.key)"
                        >
                            <!-- Nomor langkah berganti jadi centang saat lengkap:
                                 bentuknya berubah, bukan hanya warnanya. -->
                            <span
                                class="flex size-5 shrink-0 items-center justify-center rounded-full text-[0.6875rem] font-semibold"
                                :class="completeness[step.key]
                                    ? 'bg-success text-white'
                                    : current === step.key ? 'bg-brand-800 text-white' : 'bg-neutral-200 text-neutral-700'"
                                aria-hidden="true"
                            >
                                <Check v-if="completeness[step.key]" class="size-3" stroke-width="3" />
                                <template v-else>{{ i + 1 }}</template>
                            </span>
                            {{ step.label }}
                            <span v-if="step.optional" class="ml-auto text-xs font-normal text-neutral-600">opsional</span>
                            <span class="sr-only">{{ completeness[step.key] ? 'sudah lengkap' : 'belum lengkap' }}</span>
                        </button>
                    </li>
                </ol>
            </nav>

            <!-- Isi langkah -->
            <section class="min-w-0">
                <p class="eyebrow">Langkah {{ index + 1 }} dari {{ steps.length }}</p>
                <h1 class="mt-2 text-h1">{{ steps[index].label }}</h1>
                <p class="mt-2 max-w-prose text-neutral-600">{{ steps[index].hint }}</p>

                <div class="mt-6">
                    <StepPersons v-if="current === 'persons'" v-model="draft.persons" :disabled="locked" />
                    <StepEvents v-else-if="current === 'events'" v-model="draft.events" :disabled="locked" />
                    <StepStory v-else-if="current === 'story'" v-model="draft.stories" :disabled="locked" />
                    <StepGift v-else-if="current === 'gift'" v-model="draft.gifts" :disabled="locked" />

                    <!-- Foto -->
                    <div v-else-if="current === 'gallery'" class="flex flex-col gap-5">
                        <UiCard class="flex flex-col gap-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <h3 class="card-title">Foto sampul</h3>
                                    <p class="text-sm text-neutral-600">Satu foto, tampil paling pertama.</p>
                                </div>
                                <label v-if="!locked" class="inline-flex min-h-11 shrink-0 cursor-pointer items-center rounded-md bg-white px-4 text-sm font-medium text-neutral-800 ring-1 ring-inset ring-neutral-200 transition-colors duration-[120ms] hover:bg-neutral-50">
                                    {{ cover ? 'Ganti' : 'Unggah' }}
                                    <input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp"
                                           @change="pilihBerkas('cover', $event)">
                                </label>
                            </div>

                            <div v-if="cover" class="flex items-end gap-3">
                                <img :src="cover.url" alt="Foto sampul"
                                     class="aspect-[3/4] w-40 rounded-md object-cover ring-1 ring-neutral-200">
                                <button v-if="!locked" type="button"
                                        class="text-sm text-brand-700 underline underline-offset-2"
                                        @click="aturPotongan(cover)">
                                    Atur potongan
                                </button>
                            </div>
                            <p v-else class="text-sm text-neutral-600">Belum ada foto sampul.</p>
                        </UiCard>

                        <UiCard class="flex flex-col gap-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <h3 class="card-title">Galeri</h3>
                                    <p class="text-sm text-neutral-600">
                                        {{ gallery.length }} dari {{ order.max_photos }} foto terpakai.
                                    </p>
                                </div>
                                <label v-if="!locked" class="inline-flex min-h-11 shrink-0 cursor-pointer items-center rounded-md bg-white px-4 text-sm font-medium text-neutral-800 ring-1 ring-inset ring-neutral-200 transition-colors duration-[120ms] hover:bg-neutral-50">
                                    Unggah
                                    <input type="file" class="sr-only" multiple accept="image/jpeg,image/png,image/webp"
                                           @change="pilihBerkas('gallery', $event)">
                                </label>
                            </div>

                            <div v-if="gallery.length" class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                                <figure v-for="item in gallery" :key="item.id" class="relative">
                                    <img :src="item.url" alt="" class="aspect-square w-full rounded-md object-cover ring-1 ring-neutral-200">
                                    <figcaption v-if="!item.processed"
                                                class="absolute inset-x-1 bottom-1 rounded bg-warning/90 px-1 text-center text-[10px] text-white">
                                        Diproses…
                                    </figcaption>
                                    <button v-else-if="!locked" type="button"
                                            class="absolute inset-x-1 bottom-1 rounded bg-neutral-900/70 px-1 py-0.5 text-[10px] text-white"
                                            @click="aturPotongan(item)">
                                        Atur potongan
                                    </button>
                                </figure>
                            </div>
                            <p v-else class="text-sm text-neutral-600">Belum ada foto galeri.</p>

                            <p v-if="uploadForm.errors.files" class="text-sm text-danger">{{ uploadForm.errors.files }}</p>
                            <p class="text-xs text-neutral-600">
                                JPG, PNG, atau WebP. Maksimal 10 MB per foto, sisi terpendek minimal 800 piksel.
                            </p>
                        </UiCard>
                    </div>

                    <!-- Musik -->
                    <UiCard v-else-if="current === 'music'" class="flex flex-col gap-4">
                        <p class="text-neutral-600">
                            Boleh dilewati. Kirimkan judul lagu lewat WhatsApp dan kami yang
                            memasangkannya — berkas audio berhak cipta tidak kami minta Anda unggah sendiri.
                        </p>
                        <label class="flex items-center gap-3 text-sm text-neutral-800">
                            <input v-model="draft.settings.music_autoplay" type="checkbox"
                                   class="size-4 rounded accent-brand-800" :disabled="locked">
                            Musik mulai begitu tamu menekan "Buka Undangan"
                        </label>
                    </UiCard>

                    <!-- Tamu -->
                    <UiCard v-else-if="current === 'guests'" class="flex flex-col gap-4">
                        <p class="text-neutral-600">
                            Boleh dilewati dan dikirim belakangan. Sudah ada
                            <strong>{{ data.guests_count }}</strong> tamu tersimpan.
                        </p>

                        <GuestImportStatus
                            :import="props.import"
                            :only="['import', 'data']"
                        />

                        <form class="flex flex-col gap-4" @submit.prevent="kirimDaftar">
                            <UiTextarea
                                v-model="guestForm.raw"
                                label="Tempel daftar tamu"
                                :rows="8"
                                :disabled="guestForm.file !== null"
                                hint="Satu nama per baris. Kolom opsional dipisah koma: Nama, Nomor HP, Jumlah orang"
                                :error="guestForm.errors.raw"
                            />

                            <div class="flex flex-col gap-2">
                                <p class="text-sm font-medium">Atau unggah berkas</p>
                                <input
                                    ref="berkasInput"
                                    type="file"
                                    accept=".xlsx,.ods,.csv,text/csv"
                                    class="text-sm file:mr-3 file:min-h-11 file:cursor-pointer file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2.5 file:text-sm file:text-brand-700"
                                    @change="pilihDaftar"
                                >
                                <p class="text-xs text-neutral-600">
                                    XLSX, ODS, atau CSV. Kolomnya berurutan: nama, nomor HP, jumlah
                                    orang, kategori. Baris judul otomatis dilewati.
                                </p>
                                <p v-if="guestForm.errors.file" class="text-sm text-danger">
                                    {{ guestForm.errors.file }}
                                </p>
                            </div>

                            <div>
                                <UiButton type="submit" :disabled="locked" :loading="guestForm.processing">
                                    Tambahkan ke Daftar
                                </UiButton>
                            </div>
                        </form>

                        <p class="text-xs text-neutral-600">
                            Nama yang sudah ada akan dilewati, jadi aman kalau Anda menempel ulang.
                        </p>
                    </UiCard>

                    <!-- Pengaturan -->
                    <UiCard v-else-if="current === 'settings'" class="flex flex-col gap-5">
                        <UiSelect v-model="draft.settings.locale" label="Bahasa undangan"
                                  :options="[{ value: 'id', label: 'Indonesia' }, { value: 'en', label: 'English' }]" />

                        <UiTextarea v-model="draft.settings.quote" label="Kutipan pembuka (opsional)"
                                    :rows="3" :maxlength="600"
                                    hint="Ayat, doa, atau kalimat yang ingin ditampilkan di awal undangan" />
                        <UiInput v-model="draft.settings.quote_source" label="Sumber kutipan (opsional)" />

                        <label class="flex items-center gap-3 text-sm text-neutral-800">
                            <input v-model="draft.settings.rsvp_enabled" type="checkbox"
                                   class="size-4 rounded accent-brand-800" :disabled="locked">
                            Tamu boleh mengonfirmasi kehadiran
                        </label>
                        <label class="flex items-center gap-3 text-sm text-neutral-800">
                            <input v-model="draft.settings.moderate_wishes" type="checkbox"
                                   class="size-4 rounded accent-brand-800" :disabled="locked">
                            Ucapan saya setujui dulu sebelum tampil
                        </label>
                        <label class="flex items-center gap-3 text-sm text-neutral-800">
                            <input v-model="draft.settings.show_name_disclaimer" type="checkbox"
                                   class="size-4 rounded accent-brand-800" :disabled="locked">
                            Tampilkan permintaan maaf bila ada salah tulis nama atau gelar
                        </label>
                    </UiCard>
                </div>

                <!-- Navigasi -->
                <div class="mt-10 flex flex-col gap-4 border-t border-neutral-200 pt-6">
                    <div v-if="!next" class="flex flex-col gap-3">
                        <UiAlert v-if="blockers.length" tone="warning" title="Sebelum dikirim">
                            {{ blockers.join(' ') }}
                        </UiAlert>
                        <UiAlert v-if="submitForm.errors.submit" tone="danger">
                            {{ submitForm.errors.submit }}
                        </UiAlert>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <UiButton v-if="prev" variant="secondary" :icon="ArrowLeft" @click="go(prev.key)">
                            {{ prev.label }}
                        </UiButton>
                        <UiButton v-if="next" class="ml-auto" @click="go(next.key)">
                            {{ next.label }}
                            <ArrowRight class="size-[18px]" aria-hidden="true" />
                        </UiButton>

                        <UiButton v-if="!next" size="lg" class="ml-auto" :icon="Send"
                                  :disabled="locked || blockers.length > 0"
                                  :loading="submitForm.processing" @click="submit">
                            Kirim ke Admin
                        </UiButton>
                    </div>
                </div>
            </section>
        </main>

        <UiToast />
    
        <UiDialog
            :open="potong !== null"
            :title="potong?.mode === 'ubah' ? 'Atur potongan foto' : 'Atur potongan sebelum diunggah'"
            @update:open="(terbuka) => terbuka || tutupPotong()"
        >
            <div v-if="sedangDipotong" class="flex flex-col gap-4">
                <p class="text-sm text-neutral-600">
                    Geser fotonya, lalu atur perbesarannya. Foto aslinya tetap kami simpan
                    utuh — potongan ini bisa Anda ubah lagi kapan saja.
                    <template v-if="potong.item.length > 1">
                        Foto {{ potong.i + 1 }} dari {{ potong.item.length }}.
                    </template>
                </p>

                <MediaCropper
                    :key="potong.i"
                    :src="sedangDipotong.src"
                    :aspect="potong.aspect"
                    :crop="sedangDipotong.crop"
                    @update:crop="simpanPotongan"
                />

                <div class="flex flex-wrap justify-end gap-2">
                    <UiButton variant="ghost" @click="tutupPotong">Batal</UiButton>
                    <UiButton
                        v-if="potong.item.length > 1"
                        variant="ghost"
                        @click="lewatiSemua"
                    >
                        Pakai bagian tengah untuk sisanya
                    </UiButton>
                    <UiButton :disabled="uploadForm.processing" @click="lanjut">
                        {{
                            adaLagi
                                ? 'Foto berikutnya'
                                : potong.mode === 'ubah'
                                  ? 'Simpan potongan'
                                  : 'Unggah'
                        }}
                    </UiButton>
                </div>
            </div>
        </UiDialog>
</div>
</template>
