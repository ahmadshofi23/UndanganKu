<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import {
    ArrowRight, BadgeCheck, Check, Gauge, Image, MessageCircle, Plus, Share2, UserCheck,
} from 'lucide-vue-next';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import ThemeCard from '../../Components/Public/ThemeCard.vue';
import { rupiah } from '../../Lib/format';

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

/*
 * Tiap manfaat punya ikonnya sendiri. Enam kartu teks yang identik tidak
 * memberi mata tempat berpijak — itu yang membuat bagian ini terasa
 * seperti dinding paragraf.
 */
const BENEFITS = [
    { icon: Gauge, title: 'Ringan dibuka di kuota tipis.', body: 'Undangan kami di bawah 1,5 MB. Tamu tidak perlu menunggu lama, dan kuotanya tidak habis hanya untuk melihat undangan.' },
    { icon: UserCheck, title: 'Nama tamu muncul di undangannya.', body: 'Setiap tamu mendapat link sendiri dengan namanya, lengkap dengan pesan WhatsApp yang sudah disiapkan.' },
    { icon: BadgeCheck, title: 'Anda tahu siapa yang sudah membuka.', body: 'Dan siapa yang sudah konfirmasi hadir, berapa orang, untuk perhitungan katering.' },
    { icon: Check, title: 'Revisi tercatat rapi.', body: 'Bukan lewat chat yang berceceran. Tandai bagian yang ingin diubah, kami kerjakan.' },
    { icon: Image, title: 'Pratinjau WhatsApp yang benar.', body: 'Saat link dibagikan, yang muncul foto Anda berdua dan tanggal acara, bukan logo platform.' },
];

const FAQ = [
    { q: 'Berapa lama pengerjaannya?', a: 'Setelah data lengkap kami terima, biasanya 2–3 hari kerja. Kalau acaranya dekat, beri tahu kami — bisa kami dahulukan.' },
    { q: 'Apakah bisa revisi?', a: 'Bisa. Jumlah jatah revisi tergantung paket. Revisi dilakukan lewat halaman review, jadi catatannya tidak tercecer di chat.' },
    { q: 'Apakah tamu perlu memasang aplikasi?', a: 'Tidak. Undangan dibuka langsung di browser ponsel, cukup dari link WhatsApp.' },
    { q: 'Apakah undangan saya bisa dicari di Google?', a: 'Tidak. Semua undangan kami tandai agar tidak diindeks mesin pencari, karena berisi nama keluarga dan alamat acara.' },
    { q: 'Bagaimana cara membayar?', a: 'Lewat transfer, dikonfirmasi langsung dengan admin kami di WhatsApp. Belum ada pembayaran otomatis di website.' },
];

function waLink(text) {
    return `https://wa.me/${page.props.whatsapp}?text=${encodeURIComponent(text)}`;
}
</script>

<template>
    <Head title="Undangan Digital" />

    <!--
        Hero memakai bidang tinta selebar layar. Dua alasan: halaman jadi
        punya satu titik gelap yang menahan komposisinya, dan judul serif
        ukuran besar baru terbaca sebagai judul kalau ia berdiri di atas
        bidang pekat — di atas krem ia selalu terlihat seperti badan teks
        yang kebesaran.

        Judul memakai token `text-display` yang sudah ber-clamp, jadi tidak
        perlu lagi menulis ukuran mobile dan desktop terpisah di sini.
    -->
    <section class="surface-ink surface-ink-texture">
        <div class="section-y mx-auto max-w-(--container-page) px-5 md:px-8">
            <div class="max-w-3xl">
                <p class="eyebrow text-brass-300">Undangan digital · Dibuatkan tim kami</p>

                <h1 class="mt-5 font-display text-display">
                    Undangan digital yang dibuatkan, bukan dikerjakan sendiri.
                </h1>

                <div class="rule-brass mt-7 max-w-[7rem]" aria-hidden="true" />

                <p class="mt-7 max-w-xl text-body-lg text-brand-200">
                    Anda kirim datanya, kami yang menyusun. Undangan siap dibagikan ke tamu
                    lengkap dengan nama masing-masing.
                </p>

                <div class="mt-9 flex flex-wrap gap-3">
                    <!-- Di atas tinta hierarkinya dibalik: yang utama yang paling terang. -->
                    <UiButton size="lg" variant="inverse" :icon="ArrowRight" :href="route('themes.index')">
                        Lihat Tema
                    </UiButton>
                    <UiButton
                        size="lg"
                        variant="ghost-inverse"
                        external
                        :icon="MessageCircle"
                        :href="waLink('Halo, saya ingin bertanya soal undangan digital.')"
                    >
                        Tanya via WhatsApp
                    </UiButton>
                </div>

                <!-- Tiga janji yang paling sering ditanyakan, sebelum pengunjung
                     harus menggulir untuk menemukannya. -->
                <ul class="mt-12 flex flex-wrap gap-x-8 gap-y-3 text-sm text-brand-200">
                    <li class="inline-flex items-center gap-2.5">
                        <Check class="size-4 shrink-0 text-brass-300" aria-hidden="true" />
                        Jadi dalam 2–3 hari kerja
                    </li>
                    <li class="inline-flex items-center gap-2.5">
                        <Check class="size-4 shrink-0 text-brass-300" aria-hidden="true" />
                        Link personal per tamu
                    </li>
                    <li class="inline-flex items-center gap-2.5">
                        <Check class="size-4 shrink-0 text-brass-300" aria-hidden="true" />
                        Tanpa aplikasi tambahan
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <section class="border-b border-neutral-200 bg-neutral-100">
        <div class="section-y mx-auto max-w-(--container-page) px-5 md:px-8">
            <p class="eyebrow">Alurnya</p>
            <h2 class="mt-2 text-h2">Cara kerja</h2>

            <ol class="mt-10 grid gap-8 md:grid-cols-3">
                <li v-for="step in STEPS" :key="step.n" class="flex gap-4">
                    <span
                        class="numeric flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-800 text-base font-semibold text-white"
                        aria-hidden="true"
                    >{{ step.n }}</span>
                    <div class="min-w-0">
                        <h3 class="text-h3">{{ step.title }}</h3>
                        <p class="mt-1.5 text-neutral-600">{{ step.body }}</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <section class="section-y mx-auto max-w-(--container-page) px-5 md:px-8">
        <p class="eyebrow">Bedanya</p>
        <h2 class="mt-2 text-h2">Kenapa UndanganKu</h2>

        <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            <UiCard v-for="item in BENEFITS" :key="item.title">
                <!-- Kotak ikon memakai tinta, bukan krem muda: di atas kartu
                     putih bidang krem nyaris tidak terlihat sehingga ikonnya
                     terbaca melayang tanpa penampung. -->
                <span
                    class="flex size-10 items-center justify-center rounded-md bg-brand-800 text-brass-300"
                    aria-hidden="true"
                >
                    <component :is="item.icon" class="size-5" stroke-width="1.75" />
                </span>
                <h3 class="mt-4 text-h3">{{ item.title }}</h3>
                <p class="mt-2 text-neutral-600">{{ item.body }}</p>
            </UiCard>
        </div>
    </section>

    <section v-if="featuredThemes.length" class="border-y border-neutral-200 bg-neutral-100">
        <div class="section-y mx-auto max-w-(--container-page) px-5 md:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Katalog</p>
                    <h2 class="mt-2 text-h2">Tema pilihan</h2>
                </div>
                <UiButton variant="secondary" :icon="ArrowRight" :href="route('themes.index')">
                    Lihat semua tema
                </UiButton>
            </div>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <ThemeCard v-for="theme in featuredThemes" :key="theme.id" :theme="theme" />
            </div>
        </div>
    </section>

    <section v-if="packages.length" class="section-y mx-auto max-w-(--container-page) px-5 md:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Harga</p>
                <h2 class="mt-2 text-h2">Paket</h2>
            </div>
            <UiButton variant="secondary" :icon="ArrowRight" :href="route('packages.index')">
                Rincian paket
            </UiButton>
        </div>
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <UiCard
                v-for="pkg in packages"
                :key="pkg.slug"
                interactive
                class="flex flex-col"
            >
                <h3 class="text-h3">{{ pkg.name }}</h3>
                <!-- Harga memakai angka sans tabular: kolom "Rp" sejajar antar
                     kartu, dan tingginya tidak naik-turun seperti serif. -->
                <p class="numeric mt-3 text-[1.75rem]/[1.1] font-semibold text-brand-700">{{ rupiah(pkg.price) }}</p>
                <p class="mt-1.5 text-sm text-neutral-600">Aktif {{ pkg.duration_days }} hari</p>
            </UiCard>
        </div>
    </section>

    <section class="border-b border-neutral-200 bg-neutral-100">
        <div class="section-y mx-auto max-w-(--container-prose) px-5 md:px-8">
            <p class="eyebrow">FAQ</p>
            <h2 class="mt-2 text-h2">Pertanyaan yang sering masuk</h2>

            <div class="mt-10 flex flex-col gap-3">
                <details v-for="item in FAQ" :key="item.q" class="group rounded-lg bg-white ring-1 ring-neutral-200">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-medium text-neutral-900 marker:hidden">
                        {{ item.q }}
                        <Plus
                            class="size-5 shrink-0 text-brand-600 transition-transform duration-[120ms] group-open:rotate-45"
                            aria-hidden="true"
                        />
                    </summary>
                    <p class="px-5 pb-5 text-neutral-600">{{ item.a }}</p>
                </details>
            </div>
        </div>
    </section>

    <section class="section-y mx-auto max-w-(--container-page) px-5 text-center md:px-8">
        <div class="rule-brass mx-auto max-w-[12rem]" aria-hidden="true" />
        <h2 class="mt-8 font-display text-h1">Acaranya sekali seumur hidup. Undangannya jangan asal.</h2>
        <p class="mx-auto mt-4 max-w-xl text-body-lg text-neutral-600">
            Ceritakan rencana acara Anda, kami bantu pilihkan temanya.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <UiButton
                size="lg"
                external
                :icon="MessageCircle"
                :href="waLink('Halo, saya ingin membuat undangan digital. Boleh dibantu pilihkan temanya?')"
            >
                Mulai dari WhatsApp
            </UiButton>
            <UiButton size="lg" variant="secondary" :icon="Share2" :href="route('order.create')">
                Isi Formulir Pesanan
            </UiButton>
        </div>
    </section>
</template>
