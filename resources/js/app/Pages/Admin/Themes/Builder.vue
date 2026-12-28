<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ArrowDown, ArrowUp, FilePlus2, GripVertical, Save, Trash2, Upload } from 'lucide-vue-next';
import UiAlert from '../../../Components/Ui/UiAlert.vue';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiInput from '../../../Components/Ui/UiInput.vue';
import UiDialog from '../../../Components/Ui/UiDialog.vue';
import UiPhoneFrame from '../../../Components/Ui/UiPhoneFrame.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import UiTextarea from '../../../Components/Ui/UiTextarea.vue';
import { THEME_TONE, toneOf } from '../../../Lib/tone';

const props = defineProps({
    theme: { type: Object, required: true },
    version: { type: Object, required: true },
    versions: { type: Array, default: () => [] },
    sections: { type: Array, default: () => [] },
    catalog: { type: Array, default: () => [] },
    tokens: { type: Object, default: () => ({}) },
    tokenSchema: { type: Object, required: true },
});

const page = usePage();
const sukses = computed(() => page.props.flash?.success);


// Salinan kerja: diseret dan ditoggle di sini, baru dikirim saat disimpan.
const urut = ref(props.sections.filter((s) => !melayang(s.key)));
const floating = ref(props.sections.filter((s) => melayang(s.key)));
const kotor = ref(false);
const tab = ref('section');
const menyimpan = ref(false);
const terpilih = ref(urut.value[0]?.key ?? null);

// Salinan dalam, bukan dangkal: token bersarang dua tingkat (color, font,
// scale), dan { ...props.tokens } akan membuat panel menulis langsung ke
// prop — yang ditimpa diam-diam setiap kali Inertia memuat ulang halaman.
function salinToken(sumber) {
    return JSON.parse(JSON.stringify(sumber ?? {}));
}

const token = ref(salinToken(props.tokens));

watch(
    () => props.sections,
    (baru) => {
        urut.value = baru.filter((s) => !melayang(s.key));
        floating.value = baru.filter((s) => melayang(s.key));
        kotor.value = false;
    },
);

watch(
    () => props.tokens,
    (baru) => {
        token.value = salinToken(baru);
    },
);

function definisi(key) {
    return props.catalog.find((c) => c.key === key) ?? null;
}

function melayang(key) {
    return definisi(key)?.floating === true;
}

function varian(key) {
    return definisi(key)?.variants ?? [];
}

function namaVarian(key, nilai) {
    return varian(key).find((v) => v.value === nilai)?.label ?? nilai;
}

const terpakai = computed(() => [...urut.value, ...floating.value].map((s) => s.key));

const belumDipakai = computed(() =>
    props.catalog
        .filter((c) => !terpakai.value.includes(c.key))
        .map((c) => ({ value: c.key, label: c.floating ? `${c.label} (melayang)` : c.label })),
);

const tambahKey = ref('');

function tambah() {
    const key = tambahKey.value;
    const def = definisi(key);

    if (!def || def.variants.length === 0) {
        return;
    }

    const baris = { key, label: def.label, variant: def.variants[0].value, enabled: true };

    if (def.floating) {
        floating.value = [...floating.value, baris];
    } else {
        // Disisipkan menurut urutan baku katalog, bukan ditempel di ujung:
        // section baru yang mendarat sesudah penutup adalah kesalahan yang
        // harus dibetulkan dengan menyeret setiap kali.
        const bakuBaru = props.catalog.findIndex((c) => c.key === key);
        const posisi = urut.value.findIndex(
            (s) => props.catalog.findIndex((c) => c.key === s.key) > bakuBaru,
        );
        const salinan = [...urut.value];
        salinan.splice(posisi === -1 ? salinan.length : posisi, 0, baris);
        urut.value = salinan;
    }

    terpilih.value = key;
    tambahKey.value = '';
    kotor.value = true;
}

function buang(key) {
    urut.value = urut.value.filter((s) => s.key !== key);
    floating.value = floating.value.filter((s) => s.key !== key);

    if (terpilih.value === key) {
        terpilih.value = urut.value[0]?.key ?? null;
    }

    kotor.value = true;
}

function geser(i, arah) {
    const j = i + arah;

    if (j < 0 || j >= urut.value.length) {
        return;
    }

    const salinan = [...urut.value];
    [salinan[i], salinan[j]] = [salinan[j], salinan[i]];
    urut.value = salinan;
    kotor.value = true;
}

// --- Seret ---------------------------------------------------------------
/*
 * Seluruh baris bisa diseret, bukan hanya pegangannya. Memasang `draggable`
 * saat pegangan ditekan tidak bekerja: peramban memutuskan akan menyeret atau
 * menyorot teks di saat mousedown itu juga, sebelum Vue sempat memperbarui
 * atributnya, sehingga yang terjadi adalah menyorot teks. Kontrol di dalam
 * baris ditandai `data-nodrag` supaya dropdown dan tombol tetap bisa dipakai.
 */
const diseret = ref(null);

function mulaiSeret(i, event) {
    if (event.target.closest?.('[data-nodrag]')) {
        event.preventDefault();

        return;
    }

    diseret.value = i;
    event.dataTransfer.effectAllowed = 'move';
    // Firefox tidak memulai drag tanpa data apa pun.
    event.dataTransfer.setData('text/plain', String(i));
}

function lewatiSeret(i) {
    if (diseret.value === null || diseret.value === i) {
        return;
    }

    const salinan = [...urut.value];
    const [pindah] = salinan.splice(diseret.value, 1);
    salinan.splice(i, 0, pindah);
    urut.value = salinan;
    diseret.value = i;
    kotor.value = true;
}

function selesaiSeret() {
    diseret.value = null;
}

function gantiVarian(key, nilai) {
    const ubah = (daftar) =>
        daftar.map((s) => (s.key === key ? { ...s, variant: nilai } : s));

    urut.value = ubah(urut.value);
    floating.value = ubah(floating.value);
    kotor.value = true;
}

function toggle(key) {
    const ubah = (daftar) =>
        daftar.map((s) => (s.key === key ? { ...s, enabled: !s.enabled } : s));

    urut.value = ubah(urut.value);
    floating.value = ubah(floating.value);
    kotor.value = true;
}

// --- Opsi ----------------------------------------------------------------
/*
 * `options` hanya menyimpan yang menyimpang dari bawaan varian. Menyalin
 * seluruh bawaan ke dalam konfigurasi tema akan membekukannya: memperbaiki
 * sebuah bawaan di registry nanti tidak akan sampai ke tema mana pun.
 */
function nilaiOpsi(section, field) {
    return Object.hasOwn(section.options ?? {}, field.key)
        ? section.options[field.key]
        : field.default;
}

function pakaiBawaan(section, field) {
    return !Object.hasOwn(section.options ?? {}, field.key);
}

function aturOpsi(key, field, nilai) {
    const ubah = (daftar) =>
        daftar.map((s) =>
            s.key === key ? { ...s, options: { ...(s.options ?? {}), [field.key]: nilai } } : s,
        );

    urut.value = ubah(urut.value);
    floating.value = ubah(floating.value);
    kotor.value = true;
}

function kembalikanBawaan(key, field) {
    const ubah = (daftar) =>
        daftar.map((s) => {
            if (s.key !== key) {
                return s;
            }

            const { [field.key]: _buang, ...sisa } = s.options ?? {};

            return { ...s, options: sisa };
        });

    urut.value = ubah(urut.value);
    floating.value = ubah(floating.value);
    kotor.value = true;
}

// Tujuan navigasi bawah hanya masuk akal untuk section yang benar-benar
// terpasang dan menyala di tema ini.
const tujuanNavigasi = computed(() =>
    urut.value.filter((s) => s.enabled).map((s) => ({ value: s.key, label: s.label })),
);

function dalamDaftar(section, field, nilai) {
    const daftar = nilaiOpsi(section, field);

    return Array.isArray(daftar) && daftar.includes(nilai);
}

function togglePilihan(section, field, nilai) {
    const daftar = nilaiOpsi(section, field);
    const sekarang = Array.isArray(daftar) ? daftar : [];
    const baru = sekarang.includes(nilai)
        ? sekarang.filter((v) => v !== nilai)
        : [...sekarang, nilai];

    if (field.max && baru.length > field.max) {
        return;
    }

    aturOpsi(section.key, field, baru);
}

// --- Token ---------------------------------------------------------------
/*
 * Warna yang benar-benar tampil: tema yang tidak menyebut sebuah warna tetap
 * merender sesuatu, dan panel harus menunjukkan warna itu — bukan hitam.
 */
function warna(key) {
    return (
        token.value.color?.[key] ??
        props.tokenSchema.colors.find((c) => c.key === key)?.fallback ??
        '#000000'
    );
}

function aturWarna(key, nilai) {
    token.value.color = { ...(token.value.color ?? {}), [key]: nilai };
    kotor.value = true;
}

const HEX = /^#[0-9A-Fa-f]{6}$/;
const hexMentah = ref({});

/*
 * Isian hex diterima apa adanya sampai lengkap enam digit; menolaknya huruf
 * demi huruf membuat kolomnya tidak bisa diketik sama sekali.
 */
function aturHex(key, mentah) {
    const nilai = mentah.trim().toUpperCase();
    hexMentah.value = { ...hexMentah.value, [key]: nilai };

    if (HEX.test(nilai)) {
        aturWarna(key, nilai);
    }
}

// Pemilih warna selalu menang atas apa yang sedang diketik di kolom hex.
function aturDariPemilih(key, nilai) {
    const { [key]: _buang, ...sisa } = hexMentah.value;
    hexMentah.value = sisa;
    aturWarna(key, nilai.toUpperCase());
}

function tampilHex(key) {
    return hexMentah.value[key] ?? warna(key);
}

function hexSalah(key) {
    const nilai = hexMentah.value[key];

    return nilai !== undefined && nilai !== '' && !HEX.test(nilai);
}

function fontTerpilih(role) {
    return token.value.font?.[role]?.family ?? '';
}

function aturFont(role, family) {
    token.value.font = {
        ...(token.value.font ?? {}),
        [role]: family === '' ? null : { family },
    };
    kotor.value = true;
}

function aturToken(key, nilai) {
    token.value[key] = nilai;
    kotor.value = true;
}

function aturSkala(peran, nilai) {
    token.value.scale = { ...(token.value.scale ?? {}), [peran]: Number(nilai) };
    kotor.value = true;
}

function skala(peran) {
    return token.value.scale?.[peran] ?? 1;
}

function muatan() {
    return {
        sections: [...urut.value, ...floating.value].map((s) => ({
            key: s.key,
            variant: s.variant,
            enabled: s.enabled,
            options: s.options ?? {},
        })),
        tokens: token.value,
    };
}

// --- Pratinjau -----------------------------------------------------------
/*
 * Dirender server lalu disuntikkan lewat srcdoc, bukan dimuat dari URL:
 * yang dipratinjau adalah susunan yang belum tersimpan, jadi tidak ada
 * alamat yang bisa menunjuknya.
 *
 * allow-same-origin wajib ada: tanpanya iframe beralamat about:srcdoc dan
 * URL berawalan / tidak bisa diurai, sehingga stylesheet dan foto undangan
 * tidak termuat sama sekali. Jadi sandbox di sini bukan batas kepercayaan —
 * isinya memang render server kami atas draf admin sendiri — tapi tetap
 * berguna: tanpa allow-top-navigation satu tautan di undangan tidak bisa
 * membawa admin keluar dari builder, dan tanpa allow-forms formulir RSVP
 * tidak bisa terkirim dari pratinjau.
 */
const pratinjau = ref('');
const memuatPratinjau = ref(false);
const pratinjauGagal = ref(false);
const bingkai = ref(null);

/*
 * Tiap pemuatan ulang menukar seluruh dokumen, jadi pratinjau kembali ke
 * sampul yang terkunci. Tanpa ini, menyetel opsi section hadiah berarti
 * menekan "Buka Undangan" dan menggulir ke bawah lagi setiap kali —
 * sectionnya praktis tidak bisa dilihat sambil disetel.
 */
let keadaan = { terbuka: false, scrollY: 0 };

function rekamKeadaan() {
    const dokumen = bingkai.value?.contentDocument;

    if (!dokumen?.body) {
        return;
    }

    keadaan = {
        terbuka: !dokumen.body.classList.contains('is-locked'),
        scrollY: bingkai.value.contentWindow?.scrollY ?? 0,
    };
}

function pulihkanKeadaan() {
    const dokumen = bingkai.value?.contentDocument;

    if (!dokumen?.body || !keadaan.terbuka) {
        return;
    }

    dokumen.body.classList.remove('is-locked');
    dokumen.querySelector('.uk-shell')?.classList.add('is-open');
    bingkai.value.contentWindow?.scrollTo(0, keadaan.scrollY);
}

let timerPratinjau = null;
let permintaanKe = 0;

function csrf() {
    const cookie = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

async function muatPratinjau() {
    const ini = ++permintaanKe;
    memuatPratinjau.value = true;

    try {
        const respons = await fetch(
            route('admin.themes.preview', [props.theme.slug, props.version.version]),
            {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'text/html',
                    'X-XSRF-TOKEN': csrf(),
                },
                body: JSON.stringify(muatan()),
            },
        );

        const html = respons.ok ? await respons.text() : '';

        // Jawaban yang sudah ketinggalan dibuang: mengetik cepat bisa
        // membuat jawaban lama tiba setelah yang baru.
        if (ini !== permintaanKe) {
            return;
        }

        rekamKeadaan();
        pratinjau.value = html;
        pratinjauGagal.value = !respons.ok;
    } catch {
        if (ini === permintaanKe) {
            pratinjauGagal.value = true;
        }
    } finally {
        if (ini === permintaanKe) {
            memuatPratinjau.value = false;
        }
    }
}

// --- Pemeriksaan publish -------------------------------------------------
/*
 * Dijalankan server, bukan dihitung ulang di sini. Rumus kontras yang
 * disalin ke klien akan menyimpang dari yang memblokir publish, dan yang
 * menyimpang diam-diam adalah yang paling mahal.
 */
const temuan = ref([]);

const temuanMemblokir = computed(() => temuan.value.filter((t) => t.level === 'blocking'));
const temuanPeringatan = computed(() => temuan.value.filter((t) => t.level === 'warning'));

async function periksa() {
    try {
        const respons = await fetch(
            route('admin.themes.check', [props.theme.slug, props.version.version]),
            {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': csrf(),
                },
                body: JSON.stringify(muatan()),
            },
        );

        temuan.value = respons.ok ? ((await respons.json()).findings ?? []) : [];
    } catch {
        temuan.value = [];
    }
}

function jadwalkanPratinjau() {
    clearTimeout(timerPratinjau);
    timerPratinjau = setTimeout(() => {
        muatPratinjau();
        periksa();
    }, 500);
}

watch([urut, floating, token], jadwalkanPratinjau, { deep: true });

onMounted(() => {
    muatPratinjau();
    periksa();
});
onBeforeUnmount(() => clearTimeout(timerPratinjau));

// --- Publish -------------------------------------------------------------
const dialogPublish = ref(false);
const formPublish = useForm({ changelog: '' });

function terbitkan() {
    formPublish.post(route('admin.themes.publish', [props.theme.slug, props.version.version]), {
        onSuccess: () => {
            dialogPublish.value = false;
            formPublish.reset();
        },
    });
}

function simpan() {
    menyimpan.value = true;

    router.put(
        route('admin.themes.builder.update', [props.theme.slug, props.version.version]),
        muatan(),
        {
            preserveScroll: true,
            onSuccess: () => {
                kotor.value = false;
            },
            onFinish: () => {
                menyimpan.value = false;
            },
        },
    );
}

const sectionTerpilih = computed(
    () => [...urut.value, ...floating.value].find((s) => s.key === terpilih.value) ?? null,
);

const opsiTerpilih = computed(() =>
    sectionTerpilih.value ? (definisi(sectionTerpilih.value.key)?.options ?? []) : [],
);

</script>

<template>
    <Head :title="`Builder ${theme.name} v${version.version}`" />

    <UiPage width="wide">
        <UiPageHeader
            :title="theme.name"
            :breadcrumb="[
                { label: 'Tema', href: route('admin.themes.index') },
                { label: theme.name, href: route('admin.themes.versions', theme.slug) },
                { label: `v${version.version}` },
            ]"
        >
            <template #meta>
                <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-neutral-600">
                    <span class="tabular font-mono">v{{ version.version }}</span>
                    <UiBadge dot :tone="version.status === 'draft' ? 'brass' : toneOf(THEME_TONE, version.status)">
                        {{ version.statusLabel }}
                    </UiBadge>
                    <span v-if="theme.usage > 0">
                        · <span class="tabular">{{ theme.usage }}</span> undangan memakai tema ini
                    </span>
                </p>
            </template>

            <template #actions>
                <UiButton
                    v-if="version.editable"
                    variant="secondary"
                    :icon="Save"
                    :loading="menyimpan"
                    :disabled="!kotor"
                    @click="simpan"
                >
                    {{ kotor ? 'Simpan Draf' : 'Tersimpan' }}
                </UiButton>
                <UiButton
                    v-if="version.editable"
                    :icon="Upload"
                    :disabled="kotor || temuanMemblokir.length > 0"
                    @click="dialogPublish = true"
                >
                    Publish Versi
                </UiButton>
                <UiButton
                    v-else
                    variant="secondary"
                    :icon="FilePlus2"
                    @click="router.post(route('admin.themes.draft', theme.slug))"
                >
                    Buat Draf Baru
                </UiButton>
            </template>
        </UiPageHeader>

        <UiAlert v-if="sukses" tone="success" class="mt-6">{{ sukses }}</UiAlert>

        <UiAlert v-if="!version.editable" tone="warning" class="mt-4">
            Versi {{ version.statusLabel.toLowerCase() }} hanya bisa dibaca. Undangan yang sudah
            tayang menyematkan versi ini, jadi perubahan dibuat di draf baru.
        </UiAlert>

        <nav v-if="versions.length > 1" class="mt-4 flex flex-wrap gap-2" aria-label="Versi tema">
            <Link
                v-for="v in versions"
                :key="v.version"
                :href="route('admin.themes.builder', [theme.slug, v.version])"
                :aria-current="v.version === version.version ? 'page' : undefined"
                class="inline-flex min-h-11 items-center rounded-md px-3.5 text-sm font-medium ring-1 ring-inset transition-colors duration-[120ms]"
                :class="
                    v.version === version.version
                        ? 'bg-brand-800 text-white ring-brand-800'
                        : 'bg-white text-neutral-700 ring-neutral-200 hover:bg-brand-50'
                "
            >
                v{{ v.version }} · {{ v.statusLabel }}
            </Link>
        </nav>

        <section
            v-if="temuan.length > 0"
            class="mt-4 rounded-md px-4 py-3"
            :class="temuanMemblokir.length > 0 ? 'bg-danger/10' : 'bg-warning/10'"
            aria-live="polite"
        >
            <h2
                class="font-sans text-sm font-medium"
                :class="temuanMemblokir.length > 0 ? 'text-danger' : 'text-warning'"
            >
                {{
                    temuanMemblokir.length > 0
                        ? `${temuanMemblokir.length} hal menghalangi publish`
                        : `${temuanPeringatan.length} hal perlu diperhatikan`
                }}
            </h2>
            <ul class="mt-1.5 flex flex-col gap-1 text-sm">
                <li
                    v-for="(t, i) in [...temuanMemblokir, ...temuanPeringatan]"
                    :key="`${t.rule}-${i}`"
                    :class="t.level === 'blocking' ? 'text-danger' : 'text-warning'"
                >
                    {{ t.message }}
                </li>
            </ul>
        </section>

        <p
            v-if="version.editable && kotor && temuanMemblokir.length === 0"
            class="mt-4 text-sm text-neutral-600"
        >
            Simpan draf dulu sebelum menerbitkan — yang diterbitkan adalah isi draf yang
            tersimpan, bukan yang sedang di layar.
        </p>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_280px]">
        <div class="min-w-0">
        <div class="flex gap-1 border-b border-neutral-200" role="tablist">
            <button
                v-for="t in [
                    { key: 'section', label: 'Section' },
                    { key: 'token', label: 'Token' },
                ]"
                :key="t.key"
                type="button"
                role="tab"
                :aria-selected="tab === t.key"
                class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium"
                :class="
                    tab === t.key
                        ? 'border-brand-800 text-brand-700'
                        : 'border-transparent text-neutral-600 hover:text-neutral-800'
                "
                @click="tab = t.key"
            >
                {{ t.label }}
            </button>
        </div>

        <div v-show="tab === 'section'" class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
            <!-- Kolom kiri: susunan section -->
            <div class="min-w-0">
                <UiCard>
                    <h2 class="font-display text-xl text-neutral-900">Susunan Halaman</h2>
                    <p class="mt-1 text-sm text-neutral-600">
                        Urutan di sini adalah urutan yang dilihat tamu.<template v-if="version.editable">
                        Seret barisnya, atau pakai tombol panah.</template>
                    </p>

                    <ul class="mt-4 flex flex-col gap-2">
                        <li
                            v-for="(s, i) in urut"
                            :key="s.key"
                            :draggable="version.editable"
                            class="select-none rounded-md bg-white ring-1 ring-inset ring-neutral-200"
                            :class="diseret === i ? 'opacity-50' : ''"
                            @dragstart="mulaiSeret(i, $event)"
                            @dragover.prevent="lewatiSeret(i)"
                            @dragend="selesaiSeret"
                            @drop.prevent="selesaiSeret"
                        >
                            <div class="flex flex-wrap items-center gap-3 p-3">
                                <span
                                    class="rounded p-1 text-neutral-400"
                                    :class="version.editable ? 'cursor-grab' : ''"
                                    aria-hidden="true"
                                >
                                    <GripVertical :size="18" />
                                </span>

                                <span class="w-6 text-sm tabular-nums text-neutral-600">{{ i + 1 }}</span>

                                <button
                                    type="button"
                                    class="min-w-0 flex-1 text-left"
                                    @click="terpilih = s.key"
                                >
                                    <span
                                        class="font-medium"
                                        :class="s.enabled ? 'text-neutral-900' : 'text-neutral-400'"
                                    >
                                        {{ s.label }}
                                    </span>
                                    <span v-if="!s.enabled" class="ml-2 text-xs text-neutral-600">dimatikan</span>
                                </button>

                                <div class="w-48 shrink-0" data-nodrag>
                                    <UiSelect
                                        :label="`Varian ${s.label}`"
                                        class="[&>label]:sr-only"
                                        :options="varian(s.key)"
                                        :model-value="s.variant"
                                        :disabled="!version.editable"
                                        @update:model-value="gantiVarian(s.key, $event)"
                                    />
                                </div>

                                <div class="flex shrink-0 items-center gap-1" data-nodrag>
                                    <button
                                        type="button"
                                        class="rounded p-2 text-neutral-600 hover:bg-neutral-100 disabled:opacity-30"
                                        :aria-label="`Naikkan ${s.label}`"
                                        :disabled="i === 0 || !version.editable"
                                        @click="geser(i, -1)"
                                    >
                                        <ArrowUp :size="16" aria-hidden="true" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded p-2 text-neutral-600 hover:bg-neutral-100 disabled:opacity-30"
                                        :aria-label="`Turunkan ${s.label}`"
                                        :disabled="i === urut.length - 1 || !version.editable"
                                        @click="geser(i, 1)"
                                    >
                                        <ArrowDown :size="16" aria-hidden="true" />
                                    </button>
                                    <label class="ml-1 inline-flex cursor-pointer items-center gap-2">
                                        <input
                                            type="checkbox"
                                            class="size-5 rounded border-neutral-200 text-brand-500"
                                            :checked="s.enabled"
                                            :disabled="!version.editable"
                                            :aria-label="`Tampilkan ${s.label}`"
                                            @change="toggle(s.key)"
                                        />
                                    </label>
                                    <button
                                        type="button"
                                        class="rounded p-2 text-neutral-600 hover:bg-neutral-100 hover:text-danger disabled:opacity-30"
                                        :aria-label="`Hapus ${s.label}`"
                                        :disabled="!version.editable"
                                        @click="buang(s.key)"
                                    >
                                        <Trash2 :size="16" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <p v-if="urut.length === 0" class="mt-4 text-sm text-neutral-600">
                        Belum ada section. Tambahkan sampul dulu — tanpa itu undangan tidak bisa
                        diterbitkan.
                    </p>
                </UiCard>

                <UiCard v-if="floating.length > 0" class="mt-4">
                    <h2 class="font-display text-xl text-neutral-900">Lapisan Melayang</h2>
                    <p class="mt-1 text-sm text-neutral-600">
                        Musik, navigasi, dan partikel menempel di layar, bukan di urutan halaman,
                        jadi tidak ada yang perlu diseret.
                    </p>

                    <ul class="mt-4 flex flex-col gap-2">
                        <li
                            v-for="s in floating"
                            :key="s.key"
                            class="flex flex-wrap items-center gap-3 rounded-md bg-white p-3 ring-1 ring-inset ring-neutral-200"
                        >
                            <!-- Dapat dipilih seperti baris biasa: section melayang
                                 juga punya opsi (posisi, kerapatan, tujuan navigasi). -->
                            <button
                                type="button"
                                class="min-w-0 flex-1 text-left font-medium"
                                :class="s.enabled ? 'text-neutral-900' : 'text-neutral-400'"
                                @click="terpilih = s.key"
                            >
                                {{ s.label }}
                            </button>

                            <div class="w-48 shrink-0">
                                <UiSelect
                                    :label="`Varian ${s.label}`"
                                    class="[&>label]:sr-only"
                                    :options="varian(s.key)"
                                    :model-value="s.variant"
                                    :disabled="!version.editable"
                                    @update:model-value="gantiVarian(s.key, $event)"
                                />
                            </div>

                            <input
                                type="checkbox"
                                class="size-5 rounded border-neutral-200 text-brand-500"
                                :checked="s.enabled"
                                :disabled="!version.editable"
                                :aria-label="`Tampilkan ${s.label}`"
                                @change="toggle(s.key)"
                            />
                            <button
                                type="button"
                                class="rounded p-2 text-neutral-600 hover:bg-neutral-100 hover:text-danger disabled:opacity-30"
                                :aria-label="`Hapus ${s.label}`"
                                :disabled="!version.editable"
                                @click="buang(s.key)"
                            >
                                <Trash2 :size="16" aria-hidden="true" />
                            </button>
                        </li>
                    </ul>
                </UiCard>
            </div>

            <!-- Kolom kanan: tambah section & keterangan -->
            <div class="flex flex-col gap-4">
                <UiCard v-if="version.editable">
                    <h2 class="font-display text-lg text-neutral-900">Tambah Section</h2>
                    <div class="mt-3 flex flex-col gap-3">
                        <UiSelect
                            v-model="tambahKey"
                            label="Section"
                            placeholder="Pilih section"
                            :options="belumDipakai"
                        />
                        <UiButton variant="ghost" :disabled="tambahKey === ''" @click="tambah">
                            Tambahkan
                        </UiButton>
                    </div>
                    <p v-if="belumDipakai.length === 0" class="mt-3 text-sm text-neutral-600">
                        Semua section yang dikenal engine sudah terpasang.
                    </p>
                </UiCard>

                <UiCard v-if="sectionTerpilih">
                    <h2 class="font-display text-lg text-neutral-900">
                        Opsi {{ sectionTerpilih.label }}
                    </h2>
                    <p class="mt-1 text-sm text-neutral-600">
                        Varian {{ namaVarian(sectionTerpilih.key, sectionTerpilih.variant) }}
                    </p>

                    <div
                        v-if="opsiTerpilih.length > 0"
                        class="mt-4 flex flex-col gap-5"
                        :inert="!version.editable || undefined"
                    >
                        <div v-for="field in opsiTerpilih" :key="field.key" class="flex flex-col gap-1.5">
                            <!-- Sakelar: labelnya sendiri sudah kalimat, jadi tanpa label kedua. -->
                            <label v-if="field.type === 'bool'" class="flex items-start gap-2.5">
                                <input
                                    type="checkbox"
                                    class="mt-0.5 size-5 shrink-0 rounded border-neutral-200 text-brand-500"
                                    :checked="nilaiOpsi(sectionTerpilih, field) === true"
                                    @change="aturOpsi(sectionTerpilih.key, field, $event.target.checked)"
                                />
                                <span class="text-sm font-medium text-neutral-800">{{ field.label }}</span>
                            </label>

                            <UiSelect
                                v-else-if="field.type === 'select'"
                                :label="field.label"
                                :options="field.choices"
                                :model-value="nilaiOpsi(sectionTerpilih, field)"
                                @update:model-value="aturOpsi(sectionTerpilih.key, field, $event)"
                            />

                            <UiTextarea
                                v-else-if="field.type === 'textarea'"
                                :label="field.label"
                                :rows="3"
                                :maxlength="1000"
                                :model-value="nilaiOpsi(sectionTerpilih, field) ?? ''"
                                @update:model-value="aturOpsi(sectionTerpilih.key, field, $event)"
                            />

                            <UiInput
                                v-else-if="field.type === 'number'"
                                type="number"
                                :label="field.label"
                                :min="field.min"
                                :max="field.max"
                                :model-value="nilaiOpsi(sectionTerpilih, field) ?? ''"
                                @update:model-value="
                                    aturOpsi(sectionTerpilih.key, field, Number($event))
                                "
                            />

                            <div v-else-if="field.type === 'range'" class="flex flex-col gap-1.5">
                                <label class="flex items-baseline justify-between text-sm font-medium text-neutral-800">
                                    <span>{{ field.label }}</span>
                                    <span class="tabular-nums text-neutral-600">
                                        {{ nilaiOpsi(sectionTerpilih, field) }}
                                    </span>
                                </label>
                                <input
                                    type="range"
                                    class="w-full accent-brand-800"
                                    :min="field.min"
                                    :max="field.max"
                                    :step="field.step ?? 0.05"
                                    :value="nilaiOpsi(sectionTerpilih, field)"
                                    @input="
                                        aturOpsi(sectionTerpilih.key, field, Number($event.target.value))
                                    "
                                />
                            </div>

                            <fieldset v-else-if="field.type === 'sections'" class="flex flex-col gap-1.5">
                                <legend class="text-sm font-medium text-neutral-800">
                                    {{ field.label }}
                                </legend>
                                <label
                                    v-for="pilihan in tujuanNavigasi"
                                    :key="pilihan.value"
                                    class="flex items-center gap-2.5 text-sm text-neutral-800"
                                >
                                    <input
                                        type="checkbox"
                                        class="size-5 rounded border-neutral-200 text-brand-500"
                                        :checked="dalamDaftar(sectionTerpilih, field, pilihan.value)"
                                        @change="togglePilihan(sectionTerpilih, field, pilihan.value)"
                                    />
                                    {{ pilihan.label }}
                                </label>
                            </fieldset>

                            <UiInput
                                v-else
                                :label="field.label"
                                :model-value="nilaiOpsi(sectionTerpilih, field) ?? ''"
                                @update:model-value="aturOpsi(sectionTerpilih.key, field, $event)"
                            />

                            <p v-if="field.hint" class="text-sm text-neutral-600">{{ field.hint }}</p>

                            <button
                                v-if="version.editable && !pakaiBawaan(sectionTerpilih, field)"
                                type="button"
                                class="self-start text-sm text-brand-700 underline underline-offset-2"
                                @click="kembalikanBawaan(sectionTerpilih.key, field)"
                            >
                                Kembalikan ke bawaan
                            </button>
                        </div>
                    </div>

                    <p v-else class="mt-3 text-sm text-neutral-600">
                        Section ini tidak punya opsi — tampilannya sepenuhnya ditentukan varian dan
                        token tema.
                    </p>

                    <p
                        v-if="definisi(sectionTerpilih.key)?.unsupportedOptions?.length"
                        class="mt-4 rounded-md bg-warning/10 px-3 py-2 text-sm text-warning"
                    >
                        Belum didukung engine, jadi belum diberi kontrol:
                        {{ definisi(sectionTerpilih.key).unsupportedOptions.join(', ') }}.
                    </p>

                    <dl class="mt-4 flex flex-col gap-2 border-t border-neutral-200 pt-4 text-sm">
                        <div v-if="definisi(sectionTerpilih.key)?.requires?.length">
                            <dt class="text-neutral-600">Butuh data</dt>
                            <dd class="text-neutral-800">
                                {{ definisi(sectionTerpilih.key).requires.join(', ') }}
                            </dd>
                        </div>
                        <div v-if="definisi(sectionTerpilih.key)?.minPhotos > 0">
                            <dt class="text-neutral-600">Minimal foto</dt>
                            <dd class="text-neutral-800">{{ definisi(sectionTerpilih.key).minPhotos }}</dd>
                        </div>
                    </dl>
                    <p class="mt-2 text-sm text-neutral-600">
                        Section dilewati diam-diam saat render bila data yang dibutuhkan belum ada,
                        bukan menampilkan ruang kosong.
                    </p>
                </UiCard>
            </div>
        </div>

        <!-- ------------------------------------------------------- Token -->
        <div
            v-show="tab === 'token'"
            class="mt-6 grid gap-6 lg:grid-cols-2"
            :inert="!version.editable || undefined"
        >
            <UiCard>
                <h2 class="font-display text-xl text-neutral-900">Warna</h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Partial undangan tidak pernah menulis warna sendiri — semuanya dari sini.
                </p>

                <div class="mt-4 flex flex-col gap-4">
                    <div v-for="c in tokenSchema.colors" :key="c.key" class="flex flex-col gap-1.5">
                        <label :for="`warna-${c.key}`" class="text-sm font-medium text-neutral-800">
                            {{ c.label }}
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                :id="`warna-${c.key}`"
                                type="color"
                                class="size-11 shrink-0 cursor-pointer rounded-md border border-neutral-200 bg-white p-1"
                                :value="warna(c.key)"
                                @input="aturDariPemilih(c.key, $event.target.value)"
                            />
                            <input
                                type="text"
                                class="min-h-11 w-32 rounded-md bg-white px-3 font-mono text-sm uppercase text-neutral-800 ring-1 ring-inset focus:outline-none"
                                :class="hexSalah(c.key) ? 'ring-danger' : 'ring-neutral-200 focus:ring-brand-800'"
                                maxlength="7"
                                spellcheck="false"
                                :aria-label="`Kode hex ${c.label}`"
                                :aria-invalid="hexSalah(c.key) ? 'true' : undefined"
                                :value="tampilHex(c.key)"
                                @input="aturHex(c.key, $event.target.value)"
                            />
                        </div>
                        <p v-if="hexSalah(c.key)" class="text-sm text-danger" aria-live="polite">
                            Harus enam digit hex, misalnya #8A9A5B.
                        </p>
                        <p v-else-if="c.hint" class="text-sm text-neutral-600">{{ c.hint }}</p>
                    </div>
                </div>

                <p
                    v-if="tokenSchema.unusedColors?.length"
                    class="mt-4 rounded-md bg-warning/10 px-3 py-2 text-sm text-warning"
                >
                    Tidak dibaca satu pun aturan CSS undangan, jadi tidak diberi kontrol:
                    {{ tokenSchema.unusedColors.join(', ') }}. Nilainya di tema tetap disimpan.
                </p>
            </UiCard>

            <div class="flex flex-col gap-6">
                <UiCard>
                    <h2 class="font-display text-xl text-neutral-900">Font</h2>
                    <p class="mt-1 text-sm text-neutral-600">
                        Hanya font yang ikut dibundel halaman undangan. Beratnya mengikuti apa
                        yang dibundel, jadi tidak ada yang perlu dipilih.
                    </p>

                    <div class="mt-4 flex flex-col gap-4">
                        <div v-for="peran in tokenSchema.fontRoles" :key="peran.key">
                            <UiSelect
                                :label="peran.label"
                                :hint="peran.hint"
                                :options="peran.choices"
                                :model-value="fontTerpilih(peran.key)"
                                @update:model-value="aturFont(peran.key, $event)"
                            />
                        </div>
                    </div>
                </UiCard>

                <UiCard>
                    <h2 class="font-display text-xl text-neutral-900">Bentuk &amp; Gerak</h2>

                    <div class="mt-4 flex flex-col gap-4">
                        <UiSelect
                            label="Sudut membulat"
                            :options="tokenSchema.radius"
                            :model-value="token.radius ?? 'lg'"
                            @update:model-value="aturToken('radius', $event)"
                        />
                        <UiSelect
                            label="Bingkai section"
                            :options="tokenSchema.frame"
                            :model-value="token.frame ?? 'none'"
                            @update:model-value="aturToken('frame', $event)"
                        />
                        <UiSelect
                            label="Ornamen judul"
                            :options="tokenSchema.ornament"
                            :model-value="token.ornament_set ?? 'none'"
                            @update:model-value="aturToken('ornament_set', $event)"
                        />
                        <UiSelect
                            label="Animasi masuk"
                            hint="Apa pun pilihannya, animasi dimatikan untuk tamu yang mengurangi gerak."
                            :options="tokenSchema.animation"
                            :model-value="token.animation ?? 'fade'"
                            @update:model-value="aturToken('animation', $event)"
                        />

                        <div
                            v-for="peran in [
                                { key: 'display', label: 'Ukuran judul' },
                                { key: 'body', label: 'Ukuran teks' },
                            ]"
                            :key="peran.key"
                            class="flex flex-col gap-1.5"
                        >
                            <label class="flex items-baseline justify-between text-sm font-medium text-neutral-800">
                                <span>{{ peran.label }}</span>
                                <span class="tabular-nums text-neutral-600">{{ skala(peran.key) }}&times;</span>
                            </label>
                            <input
                                type="range"
                                class="w-full accent-brand-800"
                                min="0.85"
                                max="1.25"
                                step="0.05"
                                :value="skala(peran.key)"
                                :aria-label="peran.label"
                                @input="aturSkala(peran.key, $event.target.value)"
                            />
                        </div>
                    </div>
                </UiCard>
            </div>
        </div>
        </div>

            <!-- ------------------------------------------------ Pratinjau -->
            <div class="min-w-0">
                <div class="lg:sticky lg:top-6">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 class="font-display text-lg text-neutral-900">Pratinjau</h2>
                        <span
                            class="text-sm text-neutral-600"
                            aria-live="polite"
                            :class="memuatPratinjau ? '' : 'invisible'"
                        >
                            memuat…
                        </span>
                    </div>
                    <p class="mb-3 text-sm text-neutral-600">
                        Data undangan contoh, susunan yang sedang Anda kerjakan.
                    </p>

                    <UiPhoneFrame max-width="max-w-[260px]">
                        <iframe
                            v-if="pratinjau"
                            ref="bingkai"
                            :srcdoc="pratinjau"
                            title="Pratinjau undangan"
                            sandbox="allow-scripts allow-same-origin"
                            class="size-full border-0 bg-white"
                            @load="pulihkanKeadaan"
                        ></iframe>
                        <div
                            v-else
                            class="flex size-full items-center justify-center px-4 text-center text-sm"
                            :class="pratinjauGagal ? 'text-danger' : 'text-neutral-600'"
                        >
                            {{ pratinjauGagal ? 'Pratinjau gagal dimuat.' : 'Menyiapkan pratinjau…' }}
                        </div>
                    </UiPhoneFrame>

                    <p class="mt-3 text-sm text-neutral-600">
                        Konfirmasi kehadiran dan ucapan dimatikan di pratinjau.
                    </p>
                </div>
            </div>
        </div>

        <UiDialog v-model:open="dialogPublish" title="Publish versi">
            <form class="flex flex-col gap-4" novalidate @submit.prevent="terbitkan">
                <p class="text-sm text-neutral-600">
                    Versi {{ version.version }} jadi versi yang dipakai undangan baru. Versi
                    terbit sebelumnya diarsipkan — undangan yang sudah memakainya tidak berubah
                    sedikit pun.
                </p>

                <UiTextarea
                    v-model="formPublish.changelog"
                    label="Apa yang berubah?"
                    hint="Dibaca saat membandingkan versi dan saat menawarkan pembaruan ke undangan lama."
                    :rows="3"
                    :maxlength="500"
                    :error="formPublish.errors.changelog"
                />

                <div class="flex justify-end gap-2">
                    <UiButton type="button" variant="ghost" @click="dialogPublish = false">
                        Batal
                    </UiButton>
                    <UiButton type="submit" :disabled="formPublish.processing">Publish</UiButton>
                </div>
            </form>
        </UiDialog>
    </UiPage>
</template>
