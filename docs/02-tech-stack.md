# 02 — Tech Stack

## Ringkasan pilihan

| Lapisan | Pilihan | Versi |
|---|---|---|
| Bahasa | PHP | 8.4+ (mesin dev: 8.5.6) |
| Framework | Laravel | 13.x |
| Jembatan SPA | Inertia.js | 3.x |
| Frontend | Vue | 3.5+ (Composition API, `<script setup>`) |
| CSS | Tailwind CSS | 4.x |
| Bundler | Vite | 8.x |
| Database | PostgreSQL | 18 (dev: ServBay) |
| Cache & Queue | Redis | 7 (Fase 1 boleh database driver) |
| Node | 22 LTS ke atas (dev: 25.6) | |

## Alasan tiap pilihan

**Laravel + Inertia, bukan API terpisah.** Satu repo, satu deploy, satu sesi
autentikasi. Tidak ada aplikasi mobile dalam rencana, jadi REST murni cuma
menambah kerja. Inertia memberi pengalaman SPA di dashboard tanpa harus menulis
state management dan routing sendiri.

**Halaman undangan dirender server-side, bukan Inertia.** Ini pengecualian
penting. Halaman undangan memakai **Blade** biasa, bukan Inertia, karena:
- Open Graph harus ada di HTML awal agar preview WhatsApp benar. Inertia memuat
  isi lewat JavaScript, crawler WhatsApp tidak menjalankan JavaScript.
- Tidak perlu memuat runtime Inertia + Vue penuh untuk halaman yang hanya
  digulir. Target < 120 KB JS tidak tercapai kalau ikut bundle dashboard.
- Interaktivitas halaman undangan sedikit dan terlokalisasi (musik, countdown,
  galeri, form RSVP) — cukup Alpine.js 3 atau Vue yang dipasang per-pulau.

Jadi ada **dua bundle terpisah** di Vite: `app` (dashboard + etalase, Inertia +
Vue) dan `invitation` (halaman undangan, ringan).

**PostgreSQL.** JSONB untuk `theme_versions.config` dan `theme_overrides` bisa
diindeks dan di-query langsung (`config -> 'sections'`), yang akan dipakai
theme builder di Fase 3. Partial index berguna untuk `invitations` yang aktif
saja. Konsekuensi: hosting shared Indonesia jarang menyediakan Postgres, jadi
rencana deploy adalah VPS (lihat dokumen 15).

**Tailwind 4.** Tema undangan memakai **CSS custom properties** yang disuntikkan
dari token tema, bukan class Tailwind yang di-generate. Tailwind dipakai untuk
struktur dan spacing; warna dan font tema lewat `var(--uk-color-primary)` dsb.
Ini wajib, karena warna tema datang dari database saat runtime dan tidak bisa
diketahui Tailwind saat build.

## Paket PHP

| Paket | Fungsi | Fase |
|---|---|---|
| `inertiajs/inertia-laravel` | Jembatan Inertia | 1 |
| `tightenco/ziggy` | Route Laravel tersedia di JS | 1 |

Sisi JS-nya butuh paket npm terpisah `ziggy-js`; `ZiggyVue` diimpor dari
entry utamanya (`import { ZiggyVue } from 'ziggy-js'`), bukan `ziggy-js/vue`.
| `intervention/image` ^4 | Resize & konversi WebP | 1 |
| `spatie/laravel-sluggable` | Slug otomatis + unik | 1 |
| `spatie/laravel-activitylog` | Audit trail perubahan undangan & pesanan | 1 |
| `openspout/openspout` | Impor/ekspor CSV & XLSX tamu, hemat memori | 1 |
| `bacon/bacon-qr-code` | QR code tamu | 4 |
| `barryvdh/laravel-dompdf` | Invoice & ekspor PDF ucapan | 2 |
| `spatie/laravel-backup` | Backup terjadwal DB + media | 2 |
| `laravel/horizon` | Pemantauan queue (butuh Redis) | 2 |
| `pestphp/pest` ^4 | Testing (memutakhirkan PHPUnit ke ^13) | 1 |
| `larastan/larastan` | Analisis statis level 7 | 1 |
| `laravel/pint` | Formatter | 1 |
| `barryvdh/laravel-ide-helper` | Anotasi `@property` model — **wajib**, tanpa ini Larastan menganggap semua atribut bertipe string | 1 |

Sengaja **tidak** memakai: `spatie/laravel-permission` (peran cuma dua, cukup
kolom enum + Gate), `spatie/laravel-medialibrary` (pipeline gambar kita spesifik
dan ringan, library-nya terlalu umum), `laravel/jetstream` atau `breeze` penuh
(auth hanya untuk admin, cukup buatan sendiri).

## Paket JavaScript

| Paket | Fungsi | Bundle |
|---|---|---|
| `@inertiajs/vue3` | Inertia client | app |
| `vue` ^3.5 | Framework | app |
| `tailwindcss` ^4 + `@tailwindcss/vite` | CSS | keduanya |
| `@vueuse/core` | Composable utilitas | app |
| `lucide-vue-next` | Ikon | app |
| `dayjs` | Tanggal & countdown (ringan, 2 KB) | keduanya |
| `embla-carousel` | Galeri slider (ringan, tanpa dependensi) | invitation |
| `alpinejs` ^3 | Interaktivitas halaman undangan | invitation |
| `vuedraggable` | Urutkan section di theme builder | app (Fase 3) |
| `@playwright/test` | E2E | dev |

Sengaja **tidak** memakai: `swiper` (berat, kompetitor memakainya dan jadi salah
satu penyebab 1,75 MB CSS), `aos` (cukup Intersection Observer 15 baris),
`moment` (dayjs), `axios` (fetch bawaan cukup), Google Maps JS SDK
(lihat di bawah).

## Keputusan teknis penting

**Peta lokasi tidak memakai iframe embed.** Iframe Google Maps menambah ~500 KB
dan blocking. Gantinya: gambar **Static Maps** (atau tangkapan layar statis yang
diunggah admin) dengan tombol "Buka di Google Maps" yang membuka aplikasi peta
pengguna. Hemat sekali, dan di HP justru lebih berguna karena langsung membuka
aplikasi navigasi.

**Musik dimuat setelah interaksi.** Elemen `<audio>` memakai `preload="none"`.
Sumber baru dipasang saat tombol "Buka Undangan" ditekan. Ini sekaligus syarat
autoplay browser modern dan penghematan ~2-3 MB.

**Gambar diproses lewat queue.** Unggahan asli disimpan, lalu job membuat varian
WebP 400/800/1200 px. Halaman memakai `srcset`. Varian dicatat di
`invitation_media.variants` (JSONB).

**Tidak ada WebSocket di Fase 1.** RSVP memakai optimistic UI + muat ulang daftar
ucapan secara manual. Laravel Reverb dipertimbangkan di Fase 4 untuk rekap
check-in realtime saja.

**Zona waktu.** Semua waktu disimpan UTC di database. Kolom
`invitation_events.timezone` menyimpan zona acara (Asia/Jakarta, Asia/Makassar,
Asia/Jayapura). Tampilan dan countdown memakai zona acara, bukan zona peramban
tamu — tamu di luar negeri harus melihat jam lokal acara.

## Struktur folder

```
app/
  Enums/                  OrderStatus, InvitationStatus, Attendance, GuestRole...
  Models/
  Http/
    Controllers/
      Public/             Landing, ThemeCatalog, OrderIntake, TrackOrder
      Invitation/         ShowInvitation, Rsvp, Wishes
      Intake/             DataIntake (magic link), Review
      Admin/              Dashboard, Orders, Invitations, Themes, Guests...
    Requests/
    Middleware/           ResolveInvitation, ResolveMagicLink, EnsureNotExpired
    Resources/            (hanya untuk endpoint JSON publik)
  Services/
    Invitation/           RenderContext, ThemeResolver, SectionRegistry
    Guest/                GuestImporter, WhatsAppMessageBuilder, TokenGenerator
    Media/                ImagePipeline
    Order/                OrderStateMachine
  Jobs/                   GenerateImageVariants, SendReminder, BuildOgImage
  Support/
database/
  migrations/
  seeders/                EventTypeSeeder, SectionVariantSeeder, ThemeSeeder
resources/
  js/
    app/                  Dashboard + etalase (Inertia + Vue)
      Pages/
      Components/
      Composables/
      Layouts/
    invitation/           Bundle halaman undangan (Alpine)
      sections/
      composables/
  views/
    invitation/           Blade: layout + partial per section-variant
      sections/cover/     cover-classic.blade.php, cover-arch.blade.php ...
    app.blade.php         Root Inertia
  css/
docs/
tests/
  Feature/  Unit/  Browser/
```

## Lingkungan

| Variabel | Keterangan |
|---|---|
| `APP_URL` | Domain utama, dipakai untuk membangun link undangan & magic link |
| `WHATSAPP_ADMIN` | Nomor WhatsApp tujuan pemesanan, format 62xxx |
| `INVITATION_DEFAULT_DURATION_DAYS` | Masa aktif bawaan bila paket tidak menentukan |
| `SLUG_RESERVATION_HOURS` | Lama slug dikunci setelah form pemesanan (default 48) |
| `MAGIC_LINK_TTL_DAYS` | Masa berlaku link portal data (default 30) |
| `MEDIA_DISK` | `local` di Fase 1, `r2`/`s3` kemudian |
| `STATIC_MAPS_KEY` | Kunci Static Maps API (opsional, bisa pakai gambar manual) |

## Catatan operasional dev

**Database lokal.** Dev memakai PostgreSQL 18 bawaan ServBay di port 5432
(`psql -U mac -h /Applications/ServBay/tmp -p 5432`). Autentikasi
`scram-sha-256`, jadi `DB_PASSWORD` wajib diisi di `.env`.

Dua basis data:

| Nama | Dipakai |
|---|---|
| `undanganku` | Pengembangan |
| `undanganku_testing` | `php artisan test` (lihat `phpunit.xml`) |

Test **tidak boleh** memakai SQLite in-memory: migrasi memakai `jsonb`,
index GIN, dan partial index yang hanya ada di PostgreSQL.

**Menjalankan ulang anotasi model.** Setiap kali kolom berubah:

```bash
php artisan ide-helper:models -W -n
```

Tanpa anotasi `@property`, Larastan menganggap setiap atribut model bertipe
`string` dan level 7 akan gagal dengan puluhan `method.nonObject`.

Level 7 dipilih karena level 6 **tidak memeriksa akses properti pada nilai
nullable**. Bug `$invitation->client->name` pada undangan demo (yang memang
tidak punya client) lolos seluruh pemeriksaan di level 6 dan baru ketahuan
saat halamannya dibuka di peramban. Anotasi `@property` yang akurat jadi
makin penting: level 7 hanya seteliti docblock modelnya.

`phpstan.neon` tidak lagi mengecualikan `app/Http/Middleware/*`. Pengecualian
itu peninggalan scaffold dan hanya menutup dua berkas yang ternyata bersih.

`ide-helper` menulis docblock dengan gaya yang tidak lolos Pint, jadi Pint
**harus** dijalankan sesudahnya. Keduanya sudah dibungkus jadi satu:

```bash
composer annotate   # ide-helper:models lalu pint
composer lint       # pint --test lalu phpstan
composer check      # lint lalu php artisan test
```

**Zona waktu.** `InvitationEvent` punya mutator yang memaksa `starts_at` dan
`ends_at` disimpan UTC. Ini wajib karena Laravel memformat datetime sebagai
`Y-m-d H:i:s` tanpa offset, sehingga Carbon bersona Asia/Jakarta akan
ditafsirkan PostgreSQL sebagai UTC dan tergeser 7 jam. Model baru yang
menyimpan waktu acara harus mengikuti pola yang sama.

## Font untuk gambar server

Halaman undangan memakai Fontsource (woff2) lewat Vite. Gambar Open Graph
digambar di server dengan GD/FreeType, yang **tidak bisa membaca woff2**,
jadi ada dua TTF terpisah di `resources/fonts/` khusus untuk itu. Cara
membuatnya ulang ada di `resources/fonts/README.md`. Keduanya SIL OFL 1.1 dan
lisensinya ikut disimpan di folder yang sama.
