<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import ThemeCard from '../../Components/Public/ThemeCard.vue';

defineProps({
    featuredThemes: { type: Array, required: true },
    packages: { type: Array, required: true },
});

const page = usePage();

const STEPS = [
    { n: '1', title: 'Pilih tema', body: 'Lihat katalog, coba demonya langsung di ponsel Anda. Pesan lewat WhatsApp.' },
    { n: '2', title: 'Kirim data', body: 'Isi data mempelai, acara, dan foto lewat tautan yang kami kirim. Bisa dicicil, tersimpan otomatis.' },
    { n: '3', title: 'Bagikan', body: 'Undangan jadi, lengkap dengan link personal untuk tiap tamu.' },
];

const BENEFITS = [
    { title: 'Ringan dibuka di kuota tipis.', body: 'Undangan kami di bawah 1,5 MB. Tamu tidak perlu menunggu lama, dan kuotanya tidak habis hanya untuk melihat undangan.' },
    { title: 'Nama tamu muncul di undangannya.', body: 'Setiap tamu mendapat link sendiri dengan namanya, lengkap dengan pesan WhatsApp yang sudah disiapkan.' },
    { title: 'Anda tahu siapa yang sudah membuka.', body: 'Dan siapa yang sudah konfirmasi hadir, berapa orang, untuk perhitungan katering.' },
    { title: 'Revisi tercatat rapi.', body: 'Bukan lewat chat yang berceceran. Tandai bagian yang ingin diubah, kami kerjakan.' },
    { title: 'Pratinjau WhatsApp yang benar.', body: 'Saat link dibagikan, yang muncul foto Anda berdua dan tanggal acara, bukan logo platform.' },
];

const FAQ = [
    { q: 'Berapa lama pengerjaannya?', a: 'Setelah data lengkap kami terima, biasanya 2–3 hari kerja. Kalau acaranya dekat, beri tahu kami — bisa kami dahulukan.' },
    { q: 'Apakah bisa revisi?', a: 'Bisa. Jumlah jatah revisi tergantung paket. Revisi dilakukan lewat halaman review, jadi catatannya tidak tercecer di chat.' },
    { q: 'Apakah tamu perlu memasang aplikasi?', a: 'Tidak. Undangan dibuka langsung di browser ponsel, cukup dari link WhatsApp.' },
    { q: 'Apakah undangan saya bisa dicari di Google?', a: 'Tidak. Semua undangan kami tandai agar tidak diindeks mesin pencari, karena berisi nama keluarga dan alamat acara.' },
    { q: 'Bagaimana cara membayar?', a: 'Lewat transfer, dikonfirmasi langsung dengan admin kami di WhatsApp. Belum ada pembayaran otomatis di website.' },
];

function rupiah(value) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
}

function waLink(text) {
    return `https://wa.me/${page.props.whatsapp}?text=${encodeURIComponent(text)}`;
}
</script>

<template>
    <Head title="Undangan Digital" />

    <section class="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24">
        <div class="max-w-2xl">
            <h1 class="font-display text-[2.25rem]/[1.1] md:text-display">
                Undangan digital yang dibuatkan, bukan dikerjakan sendiri.
            </h1>
            <p class="mt-5 text-body-lg text-neutral-600">
                Anda kirim datanya, kami yang menyusun. Undangan siap dibagikan ke tamu
                lengkap dengan nama masing-masing.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <UiButton size="lg" :href="route('themes.index')">Lihat Tema</UiButton>
                <UiButton
                    size="lg"
                    variant="ghost"
                    external
                    :href="waLink('Halo, saya ingin bertanya soal undangan digital.')"
                >
                    Tanya via WhatsApp
                </UiButton>
            </div>
        </div>
    </section>

    <section class="border-y border-neutral-200 bg-neutral-100">
        <div class="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24">
            <h2 class="text-h2">Cara kerja</h2>
            <ol class="mt-8 grid gap-6 md:grid-cols-3">
                <li v-for="step in STEPS" :key="step.n" class="flex gap-4">
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sage-500 font-display text-xl text-white"
                        aria-hidden="true"
                    >{{ step.n }}</span>
                    <div>
                        <h3 class="text-h3">{{ step.title }}</h3>
                        <p class="mt-1 text-neutral-600">{{ step.body }}</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <section class="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24">
        <h2 class="text-h2">Kenapa UndanganKu</h2>
        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            <UiCard v-for="item in BENEFITS" :key="item.title" class="p-5">
                <h3 class="text-h3">{{ item.title }}</h3>
                <p class="mt-2 text-neutral-600">{{ item.body }}</p>
            </UiCard>
        </div>
    </section>

    <section v-if="featuredThemes.length" class="border-y border-neutral-200 bg-neutral-100">
        <div class="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="text-h2">Tema pilihan</h2>
                <UiButton variant="ghost" :href="route('themes.index')">Lihat semua tema</UiButton>
            </div>
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <ThemeCard v-for="theme in featuredThemes" :key="theme.id" :theme="theme" />
            </div>
        </div>
    </section>

    <section v-if="packages.length" class="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-h2">Paket</h2>
            <UiButton variant="ghost" :href="route('packages.index')">Rincian paket</UiButton>
        </div>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <UiCard v-for="pkg in packages" :key="pkg.slug" class="p-5">
                <h3 class="text-h3">{{ pkg.name }}</h3>
                <p class="tabular mt-2 font-display text-h2 text-sage-700">{{ rupiah(pkg.price) }}</p>
                <p class="mt-1 text-sm text-neutral-600">Aktif {{ pkg.duration_days }} hari</p>
            </UiCard>
        </div>
    </section>

    <section class="border-y border-neutral-200 bg-neutral-100">
        <div class="mx-auto max-w-[800px] px-5 py-16 md:px-8 md:py-24">
            <h2 class="text-h2">Pertanyaan yang sering masuk</h2>
            <div class="mt-8 flex flex-col gap-3">
                <details v-for="item in FAQ" :key="item.q" class="group rounded-lg bg-white p-5 ring-1 ring-neutral-200">
                    <summary class="cursor-pointer list-none font-medium text-neutral-900 marker:hidden">
                        <span class="flex items-start justify-between gap-4">
                            {{ item.q }}
                            <span class="text-sage-500 transition-transform duration-[120ms] group-open:rotate-45" aria-hidden="true">+</span>
                        </span>
                    </summary>
                    <p class="mt-3 text-neutral-600">{{ item.a }}</p>
                </details>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-[1200px] px-5 py-16 text-center md:px-8 md:py-24">
        <h2 class="font-display text-h1">Acaranya sekali seumur hidup. Undangannya jangan asal.</h2>
        <p class="mx-auto mt-4 max-w-xl text-body-lg text-neutral-600">
            Ceritakan rencana acara Anda, kami bantu pilihkan temanya.
        </p>
        <div class="mt-8">
            <UiButton
                size="lg"
                external
                :href="waLink('Halo, saya ingin membuat undangan digital. Boleh dibantu pilihkan temanya?')"
            >
                Mulai dari WhatsApp
            </UiButton>
        </div>
    </section>
</template>
