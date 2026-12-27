<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { ArrowDown, ArrowUp, GripVertical, Trash2 } from 'lucide-vue-next';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiInput from '../../../Components/Ui/UiInput.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiTextarea from '../../../Components/Ui/UiTextarea.vue';

const props = defineProps({
    theme: { type: Object, required: true },
    version: { type: Object, required: true },
    versions: { type: Array, default: () => [] },
    sections: { type: Array, default: () => [] },
    catalog: { type: Array, default: () => [] },
});

const page = usePage();
const sukses = computed(() => page.props.flash?.success);

const TONE = { published: 'success', draft: 'neutral', archived: 'warning' };

// Salinan kerja: diseret dan ditoggle di sini, baru dikirim saat disimpan.
const urut = ref(props.sections.filter((s) => !melayang(s.key)));
const floating = ref(props.sections.filter((s) => melayang(s.key)));
const kotor = ref(false);
const menyimpan = ref(false);
const terpilih = ref(urut.value[0]?.key ?? null);

watch(
    () => props.sections,
    (baru) => {
        urut.value = baru.filter((s) => !melayang(s.key));
        floating.value = baru.filter((s) => melayang(s.key));
        kotor.value = false;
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

function simpan() {
    menyimpan.value = true;

    router.put(
        route('admin.themes.builder.update', [props.theme.slug, props.version.version]),
        {
            sections: [...urut.value, ...floating.value].map((s) => ({
                key: s.key,
                variant: s.variant,
                enabled: s.enabled,
                options: s.options ?? {},
            })),
        },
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

    <div class="mx-auto max-w-[1200px] px-5 py-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <Link
                    :href="route('admin.themes.index')"
                    class="text-sm text-sage-700 underline underline-offset-4"
                >
                    &larr; Daftar tema
                </Link>
                <h1 class="mt-2 font-display text-3xl text-neutral-900">{{ theme.name }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-neutral-600">
                    <span>Versi {{ version.version }}</span>
                    <UiBadge :tone="TONE[version.status] ?? 'neutral'">{{ version.statusLabel }}</UiBadge>
                    <span v-if="theme.usage > 0">· {{ theme.usage }} undangan memakai tema ini</span>
                </p>
            </div>

            <div class="flex items-center gap-2">
                <UiButton
                    v-if="version.editable"
                    :loading="menyimpan"
                    :disabled="!kotor"
                    @click="simpan"
                >
                    {{ kotor ? 'Simpan Draf' : 'Tersimpan' }}
                </UiButton>
                <UiButton
                    v-else
                    variant="ghost"
                    @click="router.post(route('admin.themes.draft', theme.slug))"
                >
                    Buat Draf Baru
                </UiButton>
            </div>
        </div>

        <p
            v-if="sukses"
            class="mt-4 rounded-md bg-sage-50 px-4 py-3 text-sm text-sage-900"
            aria-live="polite"
        >
            {{ sukses }}
        </p>

        <p
            v-if="!version.editable"
            class="mt-4 rounded-md bg-warning/10 px-4 py-3 text-sm text-warning"
        >
            Versi {{ version.statusLabel.toLowerCase() }} hanya bisa dibaca. Undangan yang sudah
            tayang menyematkan versi ini, jadi perubahan dibuat di draf baru.
        </p>

        <nav v-if="versions.length > 1" class="mt-4 flex flex-wrap gap-2" aria-label="Versi tema">
            <Link
                v-for="v in versions"
                :key="v.version"
                :href="route('admin.themes.builder', [theme.slug, v.version])"
                class="rounded-md px-3 py-1.5 text-sm ring-1 ring-inset"
                :class="
                    v.version === version.version
                        ? 'bg-sage-500 text-white ring-sage-500'
                        : 'bg-white text-neutral-800 ring-neutral-200 hover:bg-sage-50'
                "
            >
                v{{ v.version }} · {{ v.statusLabel }}
            </Link>
        </nav>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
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

                                <span class="w-6 text-sm tabular-nums text-neutral-400">{{ i + 1 }}</span>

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
                                            class="size-5 rounded border-neutral-200 text-sage-500"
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
                                class="size-5 rounded border-neutral-200 text-sage-500"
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
                                    class="mt-0.5 size-5 shrink-0 rounded border-neutral-200 text-sage-500"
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
                                    class="w-full accent-sage-500"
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
                                        class="size-5 rounded border-neutral-200 text-sage-500"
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
                                class="self-start text-sm text-sage-700 underline underline-offset-2"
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
    </div>
</template>
