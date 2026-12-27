<script setup>
import { computed, ref, watch } from 'vue';

/*
 * Pemotong foto sederhana: geser untuk menggeser, seret penggeser untuk
 * memperbesar. Hasilnya koordinat ternormalkan 0–1 terhadap foto asli,
 * bukan berkas baru — berkas aslinya tetap utuh di server supaya
 * potongannya bisa dibetulkan kapan saja tanpa mengunggah ulang.
 *
 * Ditulis sendiri, tanpa pustaka: yang dibutuhkan hanya satu bingkai
 * beraspek tetap di atas satu gambar, dan pustaka pemotong siap pakai
 * membawa puluhan kilobyte fitur yang tidak dipakai satu pun.
 */
const props = defineProps({
    src: { type: String, required: true },
    aspect: { type: Number, required: true },
    crop: { type: Object, default: null },
});

const emit = defineEmits(['update:crop']);

const bingkai = ref(null);
const alam = ref({ w: 0, h: 0 });

// Skala 1 = sisi pendek foto pas memenuhi bingkai.
const skala = ref(1);
const geser = ref({ x: 0.5, y: 0.5 });

function dimuat(event) {
    alam.value = { w: event.target.naturalWidth, h: event.target.naturalHeight };

    if (props.crop) {
        muatDari(props.crop);
    }

    pancarkan();
}

/* Potongan tersimpan dibalik jadi posisi penggeser, supaya membuka ulang
 * pemotong memperlihatkan bingkai yang persis sama. */
function muatDari(crop) {
    const aspekFoto = alam.value.w / alam.value.h;
    const penuh = aspekFoto > props.aspect ? crop.h : crop.w;

    skala.value = Math.max(1, 1 / Math.max(penuh, 0.0001));
    geser.value = {
        x: crop.w >= 1 ? 0.5 : crop.x / (1 - crop.w),
        y: crop.h >= 1 ? 0.5 : crop.y / (1 - crop.h),
    };
}

/* Bagian foto yang terlihat di dalam bingkai, dalam satuan 0–1. */
const potongan = computed(() => {
    if (alam.value.w === 0) {
        return { x: 0, y: 0, w: 1, h: 1 };
    }

    const aspekFoto = alam.value.w / alam.value.h;

    // Sisi yang berlebih dipotong; sisi yang pas memenuhi bingkai.
    let w = aspekFoto > props.aspect ? props.aspect / aspekFoto : 1;
    let h = aspekFoto > props.aspect ? 1 : aspekFoto / props.aspect;

    w = Math.min(1, w / skala.value);
    h = Math.min(1, h / skala.value);

    return {
        x: Number(((1 - w) * geser.value.x).toFixed(4)),
        y: Number(((1 - h) * geser.value.y).toFixed(4)),
        w: Number(w.toFixed(4)),
        h: Number(h.toFixed(4)),
    };
});

function pancarkan() {
    emit('update:crop', potongan.value);
}

watch([skala, geser], pancarkan, { deep: true });

/* Lebar potongan dalam piksel asli — dipakai memperingatkan potongan yang
 * terlalu kecil, karena varian tidak pernah diperbesar. */
const lebarPiksel = computed(() => Math.round(potongan.value.w * alam.value.w));

// --- Geser ---------------------------------------------------------------
let seret = null;

function mulai(event) {
    const titik = event.touches?.[0] ?? event;
    seret = { x: titik.clientX, y: titik.clientY, awal: { ...geser.value } };
}

function jalan(event) {
    if (seret === null || bingkai.value === null) return;

    event.preventDefault();

    const titik = event.touches?.[0] ?? event;
    const kotak = bingkai.value.getBoundingClientRect();
    const p = potongan.value;

    /* Satu layar penuh bingkai = seluruh sisa foto di luar bingkai. Tanpa
     * pembagian ini, foto yang baru sedikit lebih besar dari bingkai akan
     * melesat dari ujung ke ujung hanya karena digeser beberapa piksel. */
    const jangkauX = (1 - p.w) * (kotak.width / Math.max(p.w, 0.0001));
    const jangkauY = (1 - p.h) * (kotak.height / Math.max(p.h, 0.0001));

    geser.value = {
        x: jepit(seret.awal.x - (titik.clientX - seret.x) / Math.max(jangkauX, 1)),
        y: jepit(seret.awal.y - (titik.clientY - seret.y) / Math.max(jangkauY, 1)),
    };
}

function selesai() {
    seret = null;
}

function jepit(n) {
    return Math.max(0, Math.min(1, n));
}

/* Gaya gambar: diperbesar dari ukuran "menutupi bingkai", lalu digeser
 * memakai persentase background-position yang sama artinya dengan geser. */
const gaya = computed(() => ({
    transform: `scale(${skala.value})`,
    objectPosition: `${geser.value.x * 100}% ${geser.value.y * 100}%`,
}));
</script>

<template>
    <div class="flex flex-col gap-3">
        <div
            ref="bingkai"
            class="relative w-full cursor-grab touch-none overflow-hidden rounded-md bg-neutral-100 active:cursor-grabbing"
            :style="{ aspectRatio: String(aspect) }"
            @mousedown="mulai"
            @mousemove="jalan"
            @mouseup="selesai"
            @mouseleave="selesai"
            @touchstart="mulai"
            @touchmove="jalan"
            @touchend="selesai"
        >
            <img
                :src="src"
                alt=""
                draggable="false"
                class="size-full select-none object-cover"
                :style="gaya"
                @load="dimuat"
            />
        </div>

        <label class="flex items-center gap-3 text-sm text-neutral-600">
            <span class="shrink-0">Perbesar</span>
            <input
                v-model.number="skala"
                type="range"
                min="1"
                max="3"
                step="0.01"
                class="w-full"
                aria-label="Perbesar foto"
            />
        </label>

        <p v-if="lebarPiksel > 0 && lebarPiksel < 800" class="text-sm text-warning">
            Potongan ini hanya {{ lebarPiksel }} piksel. Kurangi perbesarannya supaya
            fotonya tidak pecah di layar besar.
        </p>
    </div>
</template>
