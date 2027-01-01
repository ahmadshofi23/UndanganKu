# 16 — Roadmap

Urutan dipilih dengan satu aturan: **yang paling cepat membuat Anda bisa menjual
dikerjakan lebih dulu.** Theme builder sengaja belakangan — membangunnya sebelum
punya tema berarti menebak fitur apa yang dibutuhkannya.

Estimasi dalam hari kerja, asumsi satu developer.

---

## Fase 0 — Fondasi (3 hari)

| # | Pekerjaan | Hari |
|---|---|---|
| 0.1 | Scaffold Laravel 13 + Inertia + Vue + Tailwind 4, dua entry Vite | 0,5 |
| 0.2 | Konfigurasi PostgreSQL, Redis, queue, Pint, Larastan, Pest | 0,5 |
| 0.3 | Semua migrasi + model + enum + factory (dokumen 03) | 1,5 |
| 0.4 | Seeder: event types, section variants, packages, admin | 0,5 |

**Selesai bila:** `php artisan migrate:fresh --seed` berjalan bersih, CI hijau.

**Status: SELESAI (27 Desember 2026).** 27 migrasi, 14 enum, 23 model,
23 factory, 6 seeder. Larastan level 6 nol error, Pint bersih, 10 test lolos.

---

## Fase 1 — Produk bisa dijual (18 hari)

### 1A. Rendering engine (5 hari)

| # | Pekerjaan | Hari |
|---|---|---|
| 1.1 | `SectionRegistry`, `ThemeResolver`, `RenderContext` | 1,5 |
| 1.2 | Layout Blade undangan + injeksi token CSS | 0,5 |
| 1.3 | Partial 13 section Fase 1 (varian pertama tiap section) | 2 |
| 1.4 | Bundle `invitation.js`: reveal observer, countdown, musik, galeri, rsvp | 1 |

**Selesai bila:** satu undangan seed tampil penuh di 375 px, anggaran performa
terpenuhi, query ≤ 8.

### 1B. Halaman undangan lengkap (4 hari)

| # | Pekerjaan | Hari |
|---|---|---|
| 1.5 | Resolusi `?to=` hibrida + sanitasi + pencatatan kunjungan | 0,5 |
| 1.6 | Meta OG + job pembuat `og:image` 1200×630 | 0,5 |
| 1.7 | Endpoint RSVP + ucapan cursor + honeypot + rate limit | 1 |
| 1.8 | Modal amplop + endpoint gifts + salin rekening | 0,5 |
| 1.9 | `.ics` + Google Calendar + peta statis | 0,5 |
| 1.10 | Halaman kondisi khusus (not-found, expired, draft) | 0,5 |
| 1.11 | Pipeline gambar + varian WebP via queue | 0,5 |

**Selesai bila:** link dibagikan di WhatsApp menampilkan pratinjau yang benar;
RSVP tersimpan; test browser hijau.

### 1C. Tiga tema (3 hari)

| # | Pekerjaan | Hari |
|---|---|---|
| 1.12 | Varian tambahan yang dibutuhkan 3 tema (dokumen 07) | 2 |
| 1.13 | `ThemeSeeder` + `DemoInvitationSeeder` + thumbnail | 1 |

**Selesai bila:** tiga demo tema dapat dibuka dan dicoba RSVP-nya.

### 1D. Etalase (3 hari)

| # | Pekerjaan | Hari |
|---|---|---|
| 1.14 | Landing page (dokumen 18) | 1 |
| 1.15 | Katalog + detail tema + filter | 0,5 |
| 1.16 | Form pemesanan + cek slug + redirect WhatsApp | 1 |
| 1.17 | Halaman cek pesanan | 0,5 |

### 1E. Dashboard admin (3 hari)

| # | Pekerjaan | Hari |
|---|---|---|
| 1.18 | Auth admin + layout + policy + peran | 0,5 |
| 1.19 | Kanban pesanan + detail + state machine + catat pembayaran | 1 |
| 1.20 | Editor undangan + live preview + checklist pra-review | 1 |
| 1.21 | Manajemen tamu + impor + generator pesan WhatsApp | 0,5 |

**Fase 1 selesai bila:** Anda bisa menerima pesanan dari web, mengerjakannya
sampai terbit, dan customer bisa menyebar link ke tamu — seluruhnya tanpa
menyentuh database secara manual.

---

## Fase 2 — Hapus kerja manual (12 hari)

| # | Pekerjaan | Hari | Status |
|---|---|---|---|
| 2.1 | Magic link + middleware + pencabutan | 0,5 | ✅ |
| 2.2 | Wizard portal 8 langkah + autosave + checklist | 3 | ✅ |
| 2.3 | Unggah foto di portal (crop, kompresi, batas paket) | 1,5 | ✅ |
| 2.4 | Impor tamu di portal (paste/CSV/XLSX + job) | 1 | ✅ |
| 2.5 | Halaman review + catatan revisi per section + kuota | 1,5 | ✅ |
| 2.6 | Notifikasi email + template WhatsApp (dokumen 13) | 1,5 | ✅ |
| 2.7 | Pengingat terjadwal (H+3/7/14, H−7, perpanjangan) | 0,5 | ✅ |
| 2.8 | Section Fase 2: story, dresscode, turut mengundang, livestream, video, filter IG, particles | 2 | ✅ |
| 2.9 | 2FA admin, Horizon, backup terjadwal | 0,5 | ✅ |

**Selesai bila:** satu pesanan bisa berjalan dari bayar sampai terbit tanpa Anda
mengetik ulang data apa pun dari WhatsApp.

### 2.1–2.4 — SELESAI (27 Desember 2026)

Portal pengisian data berjalan tanpa akun: magic link per undangan, wizard
delapan langkah dengan autosave, unggah foto berbatas kuota paket, dan impor
tamu dari tempelan teks atau CSV.

Keputusan yang diambil sepanjang pengerjaan:

- **Validasi longgar saat autosave, ketat saat kirim.** Isian setengah jadi
  tersimpan apa adanya; yang wajib baru ditagih di tombol Kirim. Tanpa ini
  customer terblokir di tengah jalan dan kembali menyetor data lewat WhatsApp.
- **Satu endpoint untuk kedua jenis tautan**, dengan `type` di body, bukan
  endpoint `link-data` tersendiri seperti rancangan awal dokumen 04.
  Menerbitkan tautan baru mencabut yang lama dengan jenis sama.
- **Portal terkunci hanya setelah data diterima**, bukan untuk setiap status
  selain `waiting_data`. Customer yang membuka tautannya lebih awal belum
  mengisi apa pun.
- **Transisi status bisa dipicu customer.** `TransitionOrderStatus` menerima
  aktor null dan mencatatnya sebagai `client`, bukan mengatasnamakan admin
  yang tidak melakukan apa-apa.
- **Relasi pesanan–undangan diselaraskan otomatis** di kedua kolom, plus
  migrasi penyelaras untuk baris lama yang sudah terlanjur timpang.

Dua perbaikan atas pekerjaan Fase 1 yang ditemukan di sini: `child_order`
divalidasi sebagai angka padahal kolomnya teks bebas ("Putri pertama dari dua
bersaudara"), dan gelar depan/belakang tidak pernah ikut tersimpan dari editor
admin.

Seluruh rancangan 2.3/2.4 sudah dikerjakan. ~~Impor XLSX~~ → **selesai**
(28 Desember 2026), lihat bagian di bawah. ~~Pemotongan foto
(crop) di sisi customer~~ → **selesai** (28 Desember 2026), lihat bagian di
bawah. ~~Antrean job untuk impor di atas 100 baris~~ →
**selesai** (28 Desember 2026), lihat bagian di bawah.

### 2.5 — SELESAI (27 Desember 2026)

Customer melihat undangannya dalam bingkai ponsel, lalu menyetujui atau
menitipkan catatan revisi per bagian.

- **Satu kali kirim memakai satu jatah**, berapa pun jumlah catatannya.
  Menghitung per catatan akan menghukum customer yang teliti dan mendorong
  mereka mengirim satu per satu.
- **Bagian yang dikomentari pakai kata sehari-hari** ("Nama & data mempelai"),
  bukan nama section internal tema yang tidak berarti apa-apa bagi customer.
- **Penolakan menyebut angkanya** ("2 dari 2"), bukan sekadar "jatah habis".
- **Pratinjau memakai RenderContextFactory yang sama dengan halaman tamu**,
  supaya yang disetujui benar-benar sama dengan yang akan dilihat tamu.
- **Tautan review terbit otomatis** saat admin memindahkan status ke
  "Menunggu persetujuan", bukan menunggu tombol terpisah yang mudah terlupa.
- Catatan muncul di linimasa dashboard sebagai checklist kerja, lewat kolom
  `order_events.meta` yang baru.

### 2.6–2.7 — SELESAI (27 Desember 2026)

Teks notifikasi hidup di `lang/id/notifications.php`, bukan di dalam kode,
sehingga perubahan kata tidak butuh deploy ulang.

- **WhatsApp disiapkan, tidak dikirim.** Sistem menyusun teks lengkap dengan
  tautannya dan admin yang menekan kirim. Tanpa WhatsApp Business API tidak
  ada pengiriman otomatis, dan mengaku sebaliknya membuat admin mengira pesan
  sudah sampai padahal belum.
- **Tautan mengarah ke nomor customer**, bukan nomor admin seperti pesan
  pemesanan di etalase; "08…" dinormalkan jadi "628…" agar wa.me mengenalinya.
- **Hanya pesan yang sesuai tahap pesanan yang ditawarkan.** Daftar penuh
  berisi pesan untuk tahap yang sudah lewat hanya mengundang salah kirim.
- **Surat ke admin hanya untuk perpindahan yang menuntut tindakannya**
  (data masuk, minta revisi, disetujui). Mengirim surat untuk setiap
  perpindahan akan menenggelamkan yang penting di bawah pemberitahuan atas
  tindakan admin sendiri.
- **Alamat admin kosong berarti sistem diam**, bukan gagal diam-diam ke
  alamat yang salah.
- **Pengingat dicatat di tabel `order_reminders`.** Perintah harian tanpa
  catatan akan mengirim pesan yang sama setiap hari sampai customer
  memblokir nomornya.
- **Tonggak terbesar yang terlewati yang dipakai**, bukan yang persis sama:
  perintah yang tidak berjalan sehari tidak boleh membuat pengingat hilang.
- **Setelah H+14 sistem berhenti** dan menyerahkannya ke admin. Pesanan yang
  diam dua minggu tidak akan dihidupkan oleh pengingat otomatis kelima.
- Pengingat H−7 acara dan perpanjangan masa aktif ikut di perintah yang sama.

Email memakai tata letak tabel tanpa gambar latar dan tanpa pixel pelacak,
dijalankan lewat antrean. Perintahnya `php artisan undanganku:kirim-pengingat`
(ada `--dry-run`), dijadwalkan harian pukul 08.00 WIB.

Seluruh rancangan dokumen 13 sudah dikerjakan. ~~Surat langsung ke alamat
email customer~~ dan ~~rekap H+1 setelah acara~~ → **selesai**
(28 Desember 2026), lihat bagian di bawah.

### 2.8 — SELESAI (27 Desember 2026)

Delapan section Fase 2 (18 varian) kini punya partial Blade-nya dan aktif:
story, dresscode, turut mengundang, livestream, video, filter Instagram,
protokol, dan particles.

- **Video memakai pola facade.** Yang dimuat awalnya hanya satu gambar
  sampul; iframe baru disisipkan saat tamu menekan putar, sehingga ratusan
  kilobyte skrip pemutar tidak pernah dibayar oleh tamu yang tidak
  menontonnya. `youtube-nocookie` dan `dnt=1` dipakai agar tidak ada cookie
  pelacak sebelum itu.
- **URL video diurai di PHP, bukan di Blade.** Hasilnya menentukan `src`
  iframe, jadi URL yang tidak dikenali ditolak sepenuhnya alih-alih
  dibersihkan sebagian.
- **Livestream hanya menautkan**, tidak menyematkan pemutar.
- **Swatch dresscode menuliskan nama warnanya**, karena kotak warna saja
  tidak terbaca oleh tamu dengan buta warna.
- **Particles murni animasi CSS**, maksimal 18 elemen yang dibatasi di PHP
  (bukan di gaya yang bisa ditimpa tema), mati sendiri di layar < 360 px dan
  saat `prefers-reduced-motion` aktif.

Satu perbaikan pada engine yang muncul dari sini: section tanpa `order` di
konfigurasi tema sebelumnya jatuh ke 0 dan muncul mendahului sampul. Sekarang
posisinya disisipkan di antara tetangganya menurut urutan baku dokumen 06 —
penting karena menambah satu section Fase 2 ke tema lama yang sudah menulis
`order` di semua sectionnya adalah kasus yang paling mungkin terjadi. Tema
yang menyebut `order` tetap menang.

---

## Fase 3 — Theme builder (10 hari)

| # | Pekerjaan | Hari | Status |
|---|---|---|---|
| 3.1 | Daftar tema + buat/duplikat/pensiunkan | 1 | ✅ |
| 3.2 | Builder: daftar section dapat diseret, toggle, pilih varian | 2,5 | ✅ |
| 3.3 | Panel opsi per section (dibangkitkan dari `supports`) | 1,5 | ✅ |
| 3.4 | Panel token: warna, font, radius, ornamen, animasi | 1,5 | ✅ |
| 3.5 | Pratinjau `sample_data` dalam iframe + debounce | 1 | ✅ |
| 3.6 | Validator publish + pemeriksa kontras + versioning + changelog | 1,5 | ✅ |
| 3.7 | Bandingkan versi + tawarkan pembaruan ke undangan lama | 1 | ✅ |

**Selesai bila:** tema baru dapat dibuat dan diterbitkan tanpa menulis satu baris
kode, selama variannya sudah ada.

---

## Fase 4 — Nilai tambah (10 hari)

| # | Pekerjaan | Hari | Status |
|---|---|---|---|
| 4.1 | QR per tamu + section `qr_guest` | 1 | **selesai** |
| 4.2 | Scanner check-in + PIN petugas + tahan sinyal buruk | 2,5 | **selesai** |
| 4.3 | Nomor meja + section `seating` | 0,5 | **selesai** |
| 4.4 | Rekap hadir realtime + ekspor XLSX | 1 | **selesai** |
| 4.5 | Analitik per undangan untuk customer | 1,5 | **selesai** |
| 4.6 | Ekspor PDF ucapan | 1 | **selesai** |
| 4.7 | Perpanjangan masa aktif + alur pembayarannya (manual) | 1 | **selesai** |
| 4.8 | Custom domain per undangan | 1,5 | **selesai (tanpa TLS)** |

Program reseller dan payment gateway sengaja **tidak** dijadwalkan — keduanya
baru masuk akal setelah volume pesanan terbukti.

---

## Ringkasan

| Fase | Hari | Kumulatif |
|---|---|---|
| 0 — Fondasi | 3 | 3 |
| 1 — Bisa dijual | 18 | 21 |
| 2 — Tanpa kerja manual | 12 | 33 |
| 3 — Theme builder | 10 | 43 |
| 4 — Nilai tambah | 10 | 53 |

Dengan 5 hari kerja per minggu: Fase 1 selesai sekitar minggu ke-4, Fase 2 di
minggu ke-7.

## Definisi selesai per fase

Berlaku untuk semua fase:

1. Semua test hijau, Larastan bersih, Pint bersih
2. Anggaran performa terpenuhi (dokumen 11)
3. Tidak ada pelanggaran aksesibilitas level serious/critical
4. Dokumen terkait diperbarui bila perilakunya berbeda
5. Diuji manual di perangkat Android dan iOS sungguhan, bukan hanya emulator
6. Satu alur ujung-ke-ujung dijalankan manual oleh orang yang bukan developer

Poin 6 yang paling sering dilewati dan paling sering menemukan masalah.

## Fase 1 — status (27 Desember 2026)

**Sudah jadi:**

- Engine render: `SectionRegistry`, `ThemeResolver`, `RequirementChecker`,
  `RenderContext`, `CssTokenBuilder`, `InvitationDate`, `InvitationLocator`.
- Resolusi tamu hibrida (`GuestResolver`) + sanitasi nama (`GuestNameSanitizer`).
- Halaman undangan Blade dengan OG di HTML awal, `noindex`, dan fallback
  `<noscript>`.
- 36 partial section mencakup seluruh varian aktif fase 1.
- Bundle `invitation`: CSS tulis tangan + JS vanilla (cover, countdown,
  galeri + lightbox, musik, RSVP, ucapan, hadiah, bottomnav, reveal).
- Endpoint: RSVP, ucapan (keyset pagination), hadiah, kalender `.ics`.
- Halaman kondisi khusus: 404 dan 410.
- Perintah `demo:media` untuk gambar undangan demo.
- 86 test lolos, Larastan level 6 bersih, Pint bersih.
- Anggaran performa terlampaui jauh (lihat dokumen 11).

- Pipeline gambar + gambar OG (lihat bagian di bawah).

**Belum:**

- Etalase publik dan dashboard admin (Fase 1D dan 1E).
- Varian fase 2: story, video, particles.

## Pipeline gambar — SELESAI (27 Desember 2026)

- `ImageProcessor` membuat varian 400/800/1200 dalam WebP, kualitas 82.
  Tidak pernah memperbesar sumber yang lebih kecil, dan menerapkan rotasi
  EXIF supaya foto ponsel tidak miring.
- `ProcessInvitationMedia` (antrean) mengisi `variants`, `width`, `height`,
  `bytes`, `processed_at`. Berkas asli tidak pernah diubah; varian lama
  dibuang saat diproses ulang.
- `GenerateOgImage` membuat kartu 1200x630 **JPEG** berisi nama mempelai dan
  tanggal. Nama berkasnya dibubuhi cap waktu karena WhatsApp dan Facebook
  meng-cache `og:image` per URL.
- `php artisan media:process` menjalankan keduanya; `demo:media` memanggilnya
  otomatis setelah menulis berkas.
- Teks pada gambar OG memakai TTF di `resources/fonts/` (FreeType tidak bisa
  membaca woff2). Bila berkas fontnya hilang, kartu tetap dibuat tanpa teks.

### Yang belum tersambung

~~Belum ada titik yang memanggil kedua job ini secara otomatis.~~ **Sudah
tersambung** — lihat "Pemicu gambar OG" di bawah. Unggahan dari portal dan
dari admin memicu kedua job sejak Fase 2.3; catatan ini sudah lama basi saat
akhirnya diperiksa.

Observer pada model `InvitationMedia` sengaja tidak dipakai: seeder menulis
baris database sebelum berkasnya ada, sehingga observer akan menjalankan job
untuk berkas yang belum sempat ditulis.

## Peta statis — SELESAI (27 Desember 2026)

Menutup item 1.9, sehingga **Fase 1B selesai**.

- `StaticMapFetcher` mengambil gambar dari Google Static Maps lalu
  mengubahnya ke WebP. Gambar **diunduh di server dan disimpan**, tidak
  pernah ditautkan dari HTML: menautkan URL Static Maps akan menaruh kunci
  API di kode sumber halaman yang dibuka setiap tamu, dan menagih satu
  permintaan per kunjungan alih-alih satu kali.
- `GenerateStaticMap` (antrean) menulis `static_map_path`. Gambar yang
  diunggah admin sendiri tidak ditimpa kecuali dengan `--force`.
- `php artisan maps:fetch`. Tanpa `STATIC_MAPS_KEY` perintah ini
  memberi tahu dan berhenti — section acara jatuh ke tombol
  "Buka di Google Maps" yang tidak bergantung pada gambar.
- Markup petanya dipindah ke satu partial bersama
  `invitation/partials/static-map.blade.php`. Sebelumnya hanya
  `events-card` yang merender peta; `events-split` dan `events-timeline`
  melewatkannya sama sekali.
- `demo:media` membuat peta contoh berlabel "PETA CONTOH" bila tidak ada
  kunci API, supaya section acara terlihat utuh saat tema didemokan.

### Status Fase 1

| Sub-fase | Status |
| --- | --- |
| 1A Rendering engine | selesai |
| 1B Halaman undangan lengkap | **selesai** |
| 1C Tiga tema | selesai |
| 1D Etalase publik | **selesai** |
| 1E Dashboard admin | **selesai** |

## Fase 1D Etalase — SELESAI (27 Desember 2026)

Frontend Inertia sebelumnya belum dikabelkan sama sekali (`app.js` masih
kosong), jadi sub-fase ini termasuk scaffold-nya.

**Scaffold**

- `HandleInertiaRequests` + `resources/views/app.blade.php` + `app.js`.
  Nomor WhatsApp admin dibagikan sebagai prop global karena hampir setiap
  halaman punya tombolnya.
- Token dokumen 05 masuk ke `@theme` Tailwind 4: palet sage/emas, netral
  hangat, radius, bayangan, skala tipografi. Latar halaman krem
  `#FAF7F2`, bukan putih.
- Font etalase dibatasi berat yang dipakai saja (dokumen 05 §2).
- `ziggy-js` ditambahkan ke npm; sisi PHP-nya sudah ada sejak Fase 0.
- `config/inertia.php` mengarahkan `pages.paths` ke `resources/js/app/Pages`.
  Tanpa ini `assertInertia()` tidak bisa memverifikasi komponennya ada.
- 9 komponen `Ui*` yang dibutuhkan 1D. Sisa daftar dokumen 05 (`UiTable`,
  `UiDialog`, `UiKanbanColumn`, `UiStepper`, dan lainnya) dibuat saat
  Fase 1E membutuhkannya, bukan sekarang.

**Halaman**

| Route | Halaman |
| --- | --- |
| `/` | Hero, cara kerja, keunggulan, tema pilihan, paket, FAQ, penutup |
| `/tema` | Katalog + filter jenis acara/kategori/tingkat |
| `/tema/{slug}` | Detail, paket yang cocok, tema serupa |
| `/paket` | Rincian paket |
| `/pesan` | Form pemesanan → redirect WhatsApp |
| `/cek-pesanan` | Lacak status pesanan |
| `/api/slug-check` | Cek ketersediaan alamat (JSON) |

**Keputusan yang diambil**

- Route etalase harus berada **di atas** `/{slug}` undangan, karena slug
  catch-all itu menelan path apa pun lebih dulu. Semuanya juga ada di
  `reserved_slugs`, jadi tidak ada undangan yang bisa memakainya.
- Prop Inertia memakai `->resolve()` pada resource, supaya bentuknya larik
  polos sesuai kontrak dokumen 04 — bukan `{ data: [...] }`. Endpoint JSON
  tetap memakai amplop `data`.
- Catatan pelanggan disimpan di `order_events`, bukan `admin_notes`: kolom
  itu milik admin dan tidak boleh ditulisi teks bebas dari luar.
- Harga paket **disalin** ke pesanan, tidak dibaca ulang lewat relasi, agar
  kenaikan harga tidak mengubah pesanan yang sudah masuk.
- Alamat undangan dicek ulang di server saat form dikirim; cek langsung di
  browser hanya untuk kenyamanan dan boleh gagal tanpa memblokir.
- Thumbnail tema menunjuk ke sampul undangan demonya (`demo:media` yang
  menyambungkan). Belum ada tangkapan layar halaman penuh.

### Belum tersambung

- ~~**Notifikasi admin** (dokumen 04 §POST /pesan langkah 4) belum ada.
  Untuk sekarang pesan WhatsApp yang dibawa pelangganlah pemberitahuannya.~~
  → **selesai** (28 Desember 2026), lihat bagian di bawah.
- ~~Halaman cek pesanan menampilkan status terkini, belum linimasa
  `order_events`.~~ → **selesai** (28 Desember 2026), lihat bagian di bawah.
- Belum ada SSR; etalase dirender di klien.


## Fase 1E Dashboard Admin — SELESAI (27 Desember 2026)

Menutup item 1.18–1.21. Di luar cakupan sesuai dokumen 09 §7–12: moderasi
ucapan, admin tema, admin paket/promo, laporan, manajemen user.

Dari daftar itu, `/admin/paket` → **selesai** (2 Januari 2027), lihat bagian
di bawah. `/admin/promo` masih belum ada.

**Auth (1.18)**

- `/masuk` dan `/keluar`; tidak ada pendaftaran mandiri, akun dibuat lewat
  seeder atau admin lain.
- Email salah dan kata sandi salah memberi pesan yang **identik** — pesan
  yang berbeda memberi tahu penyerang email mana yang terdaftar.
- Dibatasi 5 percobaan per kombinasi email+IP.
- User nonaktif ditolak **setelah** kredensialnya diverifikasi, lalu
  sesinya di-invalidasi. Middleware `active` juga mengeluarkan user yang
  dinonaktifkan di tengah sesi.
- `OrderPolicy` dan `InvitationPolicy`: Editor boleh mengerjakan undangan,
  tapi membatalkan pesanan, mencatat pembayaran, dan menerbitkan undangan
  hanya untuk Admin.

**Kanban dan pembayaran (1.19)**

- `TransitionOrderStatus` adalah satu-satunya jalan mengubah status: ia
  memvalidasi lewat `canTransitionTo()`, menulis `order_events`, dan
  mencerminkan status ke undangan. Kartu hanya menawarkan transisi yang sah.
- Tepi kartu mengikuti **urgensi** (jarak ke acara), bukan status — status
  sudah terwakili oleh kolomnya.
- Bukti transfer disimpan di disk `local` (privat), bukan `public`: isinya
  nama dan nomor rekening customer.
- Catatan internal tersimpan otomatis ke `admin_notes`; catatan customer
  tetap di `order_events`.

**Editor undangan (1.20)**

- Empat tab: Data, Tampilan, Pengaturan, SEO.
- Pratinjau memakai `<iframe>` ke route pratinjau admin yang merender
  **halaman undangan yang sebenarnya**. Pratinjau yang berbeda dari hasil
  akhir lebih berbahaya daripada tidak ada pratinjau.
- Checklist pra-review memblokir "Minta Review" dan "Terbitkan", tapi tidak
  memblokir simpan draf.
- Daftar section yang aktif di tema tapi tidak tampil karena datanya kurang
  ditampilkan di sisi editor — tanpa ini admin mengira temanya rusak.
- Alamat undangan **tidak bisa diubah setelah terbit**: tautan yang sudah
  dibagikan ke tamu akan mati.
- Masa aktif dihitung sejak **terbit**, bukan sejak pesanan.

**Tamu (1.21)**

- Impor menerima tempelan teks atau CSV; pemisah koma, titik koma, atau tab,
  karena orang menempel dari Excel, Notes, dan WhatsApp.
- Duplikat **dilewati**, tidak menggagalkan seluruh impor — admin biasanya
  menempel ulang daftar yang sudah sebagian masuk. Pembandingan mengabaikan
  besar-kecil huruf dan juga menangkap duplikat di dalam satu tempelan.
- Token tamu tidak pernah berubah saat datanya diperbarui.
- Aksi massal dibatasi ke undangan yang sedang dibuka, supaya id dari
  undangan lain tidak bisa diselipkan lewat request.
- **Tidak ada kirim massal WhatsApp.** Tanpa WhatsApp Business API, `wa.me`
  hanya bisa membuka satu percakapan pada satu waktu. Menjanjikannya akan
  membuat admin mengira tamu sudah dihubungi padahal belum.

**Job tersambung ke alur unggah**

- Unggah foto → `ProcessInvitationMedia` (varian WebP).
- Unggah sampul atau simpan data → `GenerateOgImage`, karena nama/tanggal
  yang berubah membuat kartu WhatsApp yang sudah tersebar jadi usang.
- Koordinat acara dipindah → `GenerateStaticMap` dengan `force`, karena peta
  lama menunjuk tempat yang salah.

### Bug yang ditemukan saat mengerjakan 1E

- `Order::daysToEvent()` membalik arah selisih, sehingga **setiap acara
  mendatang terbaca negatif** — di dasbor tampak "sudah lewat" dan di kanban
  semuanya tampak mendesak. Ada test regresinya sekarang.
- Filter RSVP memakai nilai `'ya'`, padahal enum `Attendance` memakai
  `'hadir'`; filter itu tidak akan pernah cocok dengan baris mana pun.
- `UserFactory` tidak mengisi `role` dan `is_active`, jadi default kolomnya
  tidak terbaca kembali ke instance di memori dan `actingAs()` melihat
  `is_active` bernilai null.
- `@blur` pada komponen `Ui*` jatuh ke div pembungkus dan tidak pernah
  terpanggil, karena `blur` tidak merambat.
- Route admin sempat dikirimi id numerik, padahal `Order` di-bind lewat
  `code` dan `Invitation` lewat `slug`.

### Catatan untuk fase berikutnya

- ~~PHPStan masih level 6~~ → **dinaikkan ke level 7** (27 Desember 2026),
  lihat bagian di bawah.
- Tab Tampilan baru bisa mengganti tema; pemilihan varian per section dan
  override token menunggu Theme Builder (Fase 3).
- Pratinjau dimuat ulang setelah simpan, bukan tiap ketikan: memuat ulang
  halaman penuh tiap 400 ms membuat editor tersendat.


## PHPStan level 7 (27 Desember 2026)

Dinaikkan dari level 6 karena level 6 tidak memeriksa akses properti pada
nilai nullable — bug `$invitation->client->name` pada undangan demo lolos
semua pemeriksaan dan baru ketahuan di peramban.

33 temuan, semuanya diperbaiki. Menariknya **tidak satu pun berupa akses
properti nullable yang baru**: yang seperti itu sudah dibereskan satu per satu
saat mengerjakan 1E. Yang ditemukan level 7 justru nilai balik `false` yang
tidak diperiksa:

- `GenerateDemoMediaCommand` (28 temuan) — `imagecolorallocate()` mengembalikan
  `false` saat palet penuh, dan meneruskan `false` ke fungsi gambar berikutnya
  menghasilkan berkas salah warna **tanpa satu pun pesan error**. Sekarang
  lewat helper `color()` yang melempar exception, `channel()` yang menjepit
  nilai ke 0–255, dan `canvas()` yang menolak ukuran nol. `imagettfbbox()`
  yang gagal tidak lagi mematikan command, hanya membuat label tidak terpusat.
- `GuestMessageController` — `findOrFail()` juga menerima array, jadi tipenya
  union sampai argumennya dipastikan tunggal.
- `config/filesystems.php` — `env()` bisa mengembalikan bool untuk nilai
  `"true"`/`"false"`.
- `ThemeFactory` — `words(2, true)` bertipe `array|string` di stub-nya.

Pengecualian `app/Http/Middleware/*` di `phpstan.neon` juga dihapus:
peninggalan scaffold yang hanya menutup dua berkas, dan keduanya bersih.

Konsekuensi: level 7 hanya seteliti docblock modelnya, jadi `composer annotate`
(ide-helper) jadi makin penting setelah tiap perubahan skema.


### 2.9 — SELESAI (27 Desember 2026)

**Verifikasi dua langkah (TOTP).** Wajib untuk peran `admin`. Rahasia dan
kode pemulihan disimpan terenkripsi lewat cast model dan tidak ikut
serialisasi: siapa pun yang bisa membaca tabel `users` tanpa enkripsi bisa
membangkitkan kode yang sah selamanya, sehingga faktor keduanya tidak
menambah apa-apa. Kode pemulihan habis sekali pakai, dihabiskan di dalam
transaksi dengan `lockForUpdate` supaya dua permintaan bersamaan tidak
dua-duanya lolos. Percobaan dibatasi lima kali per lima menit — kode TOTP
hanya enam digit.

Admin yang belum memasang diarahkan ke halaman pemasangan, bukan ditolak;
mewajibkan sesuatu yang tidak bisa dipasang hanya akan mengunci admin dari
dashboardnya sendiri. `undanganku:reset-dua-langkah {email}` adalah jalan
keluar untuk admin yang kehilangan ponsel sekaligus kode pemulihannya.

Satu jebakan yang ditutup: `session()->regenerate()` hanya mengganti id sesi
dan membawa isinya ikut, jadi bendera `two_factor_passed` harus dibuang
eksplisit saat masuk — tanpa itu sesi lama meloloskan login berikutnya.

**Horizon.** Antrean dipindah dari `database` ke `redis`. Papannya memakai
pintu yang sama dengan dashboard (`auth`, `active`, `2fa`), karena di
lingkungan `local` Horizon melewati gerbangnya sendiri dan papan itu
memperlihatkan muatan job yang memuat data pelanggan. Gerbang `viewHorizon`
ditentukan dari peran, bukan daftar email yang ditulis tangan: daftar itu
harus diubah tiap ada admin baru, dan yang terjadi adalah ia dibiarkan
kosong sehingga tidak ada yang bisa masuk di produksi.

Klien Redis-nya `predis` karena ekstensi `phpredis` tidak ada di mesin
pengembangan. Di produksi `phpredis` lebih cepat; setel `REDIS_CLIENT`.

**Cadangan terjadwal.** `undanganku:cadangkan` tiap enam jam sesuai dokumen
15 §7, dump terkompresi ke disk `backup` dengan masa simpan 30 hari. Disknya
sengaja bisa diarahkan ke S3/R2: cadangan yang berada di mesin yang sama
dengan basis datanya tidak menolong saat mesin itulah yang hilang.

Jalur `pg_dump` dibuat eksplisit lewat `BACKUP_PG_DUMP`. `pg_dump` menolak
bekerja kalau versinya lebih tua dari servernya, dan yang ada di PATH belum
tentu versi yang sama — kegagalan itu muncul di mesin ini dan akan muncul
diam-diam di produksi.

#### Belum dikerjakan

Pengujian pemulihan cadangan ke staging sebulan sekali (dokumen 15 §7) masih
manual. Isi dump sudah diperiksa memuat skema dan data, tapi memulihkannya
betulan ke basis data kosong belum pernah dilakukan — dan dokumen itu sendiri
bilang cadangan yang belum pernah dipulihkan bukan cadangan.

Monitoring luar (Sentry, uptime, notifikasi WhatsApp/Telegram untuk ambang di
dokumen 15 §8) adalah urusan infrastruktur, bukan kode aplikasi, jadi
ditunda sampai ada server sungguhan.


### 3.1 — SELESAI (27 Desember 2026)

`/admin/tema`: grid kartu dengan thumbnail, kategori, tier, status, versi
terbit, dan jumlah pemakaian; saringan status; buat, duplikat, pensiunkan,
aktifkan lagi.

Keputusan:

- **Duplikat adalah cara utama membuat tema.** Menyalin tema yang sudah jadi
  lalu mengubahnya jauh lebih jarang salah daripada menyusun konfigurasi dari
  nol, dan titik awalnya sudah pernah lolos validator.
- **Salinan dan tema baru selalu lahir sebagai draf.** Tema yang langsung
  terbit akan muncul di katalog sebelum sempat diperiksa. `demo_slug` tidak
  ikut disalin karena menunjuk undangan demo milik tema asal.
- **Tema baru lahir berisi satu section cover**, karena validator publish
  mewajibkannya (dokumen 07).
- **Pensiun tidak mengganggu undangan yang memakainya**: undangan menyematkan
  `theme_version_id`, jadi halaman tamu tidak berubah sedikit pun. Tema
  pensiun disembunyikan dari daftar secara bawaan.
- **Mengaktifkan kembali mengembalikannya sebagai draf**, bukan langsung
  terbit: tema dipensiunkan karena suatu alasan.

Dua temuan di luar rencana, keduanya diperbaiki di sini:

- **`themes.usage_count` dibuang.** Kolom denormalisasi untuk "tema terlaris"
  itu tidak pernah ditulis maupun dibaca satu pun kode, jadi nilainya nol
  untuk semua tema sejak hari pertama. Penghitung yang tidak dipelihara lebih
  berbahaya daripada tidak ada penghitung: angkanya terlihat resmi dan cepat
  atau lambat ada yang memakainya untuk mengambil keputusan. Jumlah pemakaian
  kini dihitung lewat relasi `Theme::invitations()`.
- **Test og:description tidak lagi bergantung pada tanggal hari ini.** Seeder
  demo memakai `now()->addMonths(4)` sementara testnya membandingkan dengan
  tanggal yang ditulis mati, jadi ia hanya lulus di sekitar hari test itu
  ditulis — dan memang gagal hari ini tanpa ada kode yang berubah. Waktu kini
  dibekukan di `beforeEach`.

### 3.2 — SELESAI (27 Desember 2026)

`/admin/tema/{theme}/versi/{version}`: susunan section yang bisa diseret,
ditoggle, diganti variannya, dan ditambah/dibuang; disimpan ke draf.

Keputusan:

- **Hanya draf yang bisa disunting.** Versi terbit dibuka hanya-baca: undangan
  yang sudah tayang menyematkan `theme_version_id`, jadi mengubah versi terbit
  di tempat akan mengubah undangan orang lain tanpa pemiliknya tahu. Tombol
  "Buat Draf Baru" menyalin versi terakhir ke draf berikutnya — tanpa ini tema
  yang sudah di katalog tidak bisa disunting sama sekali.
- **Urutan diambil dari posisi array, bukan dari angka yang dikirim klien.**
  Apa yang terlihat di layar adalah apa yang disimpan, sehingga tidak ada
  angka `order` yang bisa menyimpang dari urutan yang dilihat admin.
- **Opsi section ikut terbawa saat variannya diganti.** Daftar opsi melekat
  pada section, bukan pada varian — semua varian satu section menerima opsi
  yang sama — jadi memindahkannya tidak membuat opsinya basi. (Panel opsinya
  sendiri baru di 3.3.)
- **Satu section hanya boleh terpasang sekali.** Konfigurasi memang berupa
  daftar, jadi dua sampul bisa saja tertulis — dan akan dirender dua kali di
  halaman tamu. Ditolak di server, bukan hanya disembunyikan di UI.
- **Section melayang dipisah ke daftarnya sendiri.** Musik, navigasi bawah,
  dan partikel menempel di layar, bukan di urutan halaman, jadi menyeretnya
  tidak berarti apa-apa.
- **Section baru disisipkan menurut urutan baku dokumen 06**, bukan ditempel
  di ujung: section yang mendarat sesudah penutup adalah kesalahan yang harus
  dibetulkan dengan menyeret setiap kali.
- **Varian yang sudah dinonaktifkan dibuang dari tampilan builder**, karena
  menawarkannya berarti menawarkan pilihan yang akan dilewati saat render.

Catatan teknis:

- **Seret memakai HTML5 drag native, tanpa dependensi baru.** Percobaan
  pertama memasang `draggable` hanya saat pegangan ditekan; itu tidak bekerja
  — peramban memutuskan akan menyeret atau menyorot teks pada saat `mousedown`
  itu juga, sebelum Vue sempat memperbarui atributnya, sehingga yang terjadi
  adalah menyorot teks. Seluruh baris kini `draggable`, dengan kontrol di
  dalamnya ditandai `data-nodrag`. Tombol panah naik/turun tetap ada karena
  seret saja tidak bisa dipakai lewat papan ketik.
- `ThemeResolver::CANONICAL_ORDER` dijadikan publik dan dipakai ulang oleh
  `SectionCatalog`, bukan disalin.

### 3.3 — SELESAI (28 Desember 2026)

Panel opsi per section di builder, dibangkitkan dari `supports.options`
registry: 52 kontrol di 19 section, masing-masing dengan jenis kontrol yang
sesuai (sakelar, pilihan, teks, angka, penggeser, daftar section).

Keputusan:

- **Registry tidak cukup untuk membangkitkan panel sendirian.** Ia hanya
  menyimpan nama opsi dan nilai bawaannya — dari situ saja panel tidak tahu
  bedanya `"bottom"` sebagai salah satu dari empat pilihan dengan `"bottom"`
  sebagai teks bebas. `OptionSchema` menambahkan jenis kontrol, label
  Indonesia, dan daftar nilai yang sah. Daftar pilihannya **diambil dari apa
  yang benar-benar dibaca partial Blade dan CSS undangan**, bukan dari
  kemungkinan yang terbayangkan — pilihan yang tidak punya aturan CSS akan
  tampil sebagai "tidak terjadi apa-apa".
- **`options` hanya menyimpan yang menyimpang dari bawaan.** Menyalin seluruh
  bawaan ke konfigurasi tema akan membekukannya: memperbaiki sebuah bawaan di
  registry nanti tidak akan sampai ke tema mana pun. Tiap kontrol yang sedang
  menyimpang punya tautan "Kembalikan ke bawaan".
- **Nilai di luar jangkauan dijepit, bukan ditolak**; nilai yang jenisnya
  salah dibuang diam-diam dan section kembali memakai bawaan varian. Angka
  yang meleset sedikit dari penggeser tidak layak menggagalkan penyimpanan
  seluruh susunan section.
- **Section yang opsinya tidak dikirim mempertahankan yang tersimpan**, supaya
  penyimpanan parsial tidak diam-diam mengembalikan semuanya ke bawaan.
- **Section melayang ikut bisa dipilih** untuk dibuka panel opsinya; versi
  pertama hanya memberi tombol pilih pada baris yang bisa diseret, sehingga
  posisi musik, tujuan navigasi, dan kerapatan partikel tidak bisa disentuh
  sama sekali.

Temuan di luar rencana: **sembilan opsi terdaftar di registry yang tidak
dibaca satu pun partial, JS, atau controller.** Membangkitkan panel langsung
dari daftar itu akan memberi admin sembilan tombol yang tidak mengubah apa
pun — persis kesalahan `usage_count` di 3.1, tapi sembilan kali. Ditangani
satu per satu, bukan diseragamkan:

- **Dibuang dari registry (6):** `countdown.labels` (platform hanya bahasa
  Indonesia), `particles.color` (tidak ada aturan CSS-nya), `video.provider`
  (sudah dideteksi dari URL oleh `VideoEmbed`, dan penyetelan manual hanya
  bisa bertabrakan dengannya), `video.autoplay` dan `gallery.autoplay`
  (diblokir peramban / melawan `prefers-reduced-motion` dan lightbox),
  `music.show_title` (tidak ada sumber judul lagunya).
- **Dipasang (1):** `rsvp.success_text`, lewat `data-success-text` yang
  dibaca modul RSVP.
- **Diakui belum didukung (2):** `wishes.per_page` dan `gift.show_address`
  butuh pemasangan di luar 3.3 — `per_page` dibaca `RenderContextFactory`
  yang berjalan sebelum section di-resolve, `show_address` dibaca endpoint
  hadiah yang tidak punya konteks tema. Keduanya **tidak diberi kontrol tapi
  disebutkan apa adanya** di panel, supaya daftar di registry dan apa yang
  terlihat admin tidak menyimpang tanpa ada yang tahu.

Ikut diperbaiki: `rsvp-inline` mengabaikan `closed_text` dan `show_message`
dan tidak mengirim `data-max-headcount` — tiga opsi yang hanya setengah
terpasang, hanya di satu dari dua varian RSVP.

Catatan teknis: **jsonb PostgreSQL tidak menyimpan urutan kunci** (ia
mengurutkannya sendiri menurut panjang lalu abjad), jadi test yang
membandingkan opsi tersimpan memakai `toEqual`, bukan `toBe`.

Menjalankan ulang `SectionVariantSeeder` wajib setelah perubahan ini: enam
opsi yang dibuang masih ada di kolom `supports` sampai seeder dijalankan.

### 3.4 — SELESAI (28 Desember 2026)

Tab Token di builder: 9 warna (pemilih warna + isian hex), 3 peran font, 5
pilihan radius, bingkai, ornamen, animasi, dan dua penggeser skala tipografi.

Keputusan:

- **Isi panel ditentukan apa yang dibaca `invitation.css` dan
  `CssTokenBuilder`, bukan skema di dokumen 07.** Dokumen menyebut token yang
  tidak pernah terpakai; pemeriksaan ulang ada di dokumen 07 §"Token yang
  tidak dibaca engine".
- **Berat font ditentukan platform, bukan admin.** Hanya empat keluarga yang
  ikut dibundel `invitation.css`, dan beratnya ikut bundel. Memilih keluarga
  di luar daftar berarti peramban diam-diam memakai font cadangan; memilih
  berat yang tidak dibundel berarti berat itu tidak akan pernah muncul. Jadi
  daftar keluarga dibatasi, dan `weights` diisi dari daftar platform —
  apa pun yang dikirim klien.
- **Font per peran dibatasi perannya.** Great Vibes hanya boleh jadi font
  tulisan tangan; memakainya sebagai font teks membuat undangan tidak
  terbaca. Hanya peran `script` yang boleh dikosongkan.
- **Nilai tidak sah dikembalikan ke nilai yang tersimpan, bukan ke bawaan
  pabrik**, supaya satu isian yang salah tidak menghapus pekerjaan yang sudah
  benar. Skala tipografi dijepit ke 0,85–1,25; di luar itu tata letaknya
  pecah.
- **Isian hex diterima apa adanya sampai lengkap enam digit.** Menolaknya
  huruf demi huruf membuat kolomnya tidak bisa diketik sama sekali.
- **Pemeriksa kontras sengaja belum ada di sini** — itu milik 3.6 bersama
  validator publish, supaya aturan yang memblokir publish hanya ditulis di
  satu tempat.

Temuan di luar rencana, pola yang sama dengan 3.3:

- **`tokens.divider` dibuang.** Ketiga tema terbit menyetelnya (`gold-line`,
  `thin-line`), dan tidak ada satu pun aturan CSS yang membacanya — tidak ada
  `--uk-divider-*` maupun `.uk-divider-*`. Juga dibuang dari `starterConfig()`
  dan dari dokumen 07.
- **`color.secondary` tidak diberi kontrol.** `CssTokenBuilder` memancarkannya
  sebagai `--uk-color-secondary`, tapi nol aturan CSS memakainya. Berbeda
  dengan `divider` ia tetap disimpan apa adanya — membuangnya akan menghapus
  data tema yang sudah ada hanya karena panel ini belum menampilkannya — dan
  disebutkan apa adanya di panel.
- **`color.on_cover` ditambahkan.** Kebalikan dari dua di atas: CSS
  membacanya (`var(--uk-color-on-cover, #fff)`) tapi tidak ada tema yang
  menyetelnya dan dokumen 07 tidak menyebutnya. Sekarang bisa disetel, dan
  langsung bekerja karena aturan CSS-nya sudah ada.

Ditangkap verifikasi peramban: panel menampilkan `#000000` untuk warna yang
tidak disetel tema, sementara halaman undangan merendernya putih. Skema kini
membawa `fallback` — warna yang benar-benar tampil, bukan tebakan.

Jalur token diperiksa ujung ke ujung lewat `CssTokenBuilder`: menyimpan
`primary` `#B03A2E` dan `frame` `gold-border` menghasilkan
`--uk-color-primary:#B03A2E` dan kelas `uk-frame-gold-border`.

### 3.5 — SELESAI (28 Desember 2026)

Kolom pratinjau menempel di kanan builder: `UiPhoneFrame` berisi iframe yang
merender draf yang sedang dikerjakan di atas data undangan contoh, diperbarui
500 ms setelah perubahan terakhir.

Keputusan:

- **Dikirim lewat POST dan disuntikkan sebagai `srcdoc`, bukan dimuat dari
  URL.** Yang dipratinjau adalah susunan yang belum tersimpan, jadi tidak ada
  alamat yang bisa menunjuknya; menaruh konfigurasi di URL berarti seluruh
  tema ikut ke log peramban dan server. Satu perjalanan bolak-balik, tanpa
  menyimpan apa pun ke basis data — pratinjau tidak boleh berarti menyimpan
  diam-diam.
- **Data dipinjam dari undangan demo, bukan dibangun dari `sample_data`
  langsung.** Undangan demo memang dibangun dari `sample_data` (lewat
  `DemoInvitationSeeder`) dan sudah punya foto, cerita, dan hadiah sungguhan.
  Karena data undangan tidak terikat tema (arsitektur tiga lapis), demo tema
  mana pun bisa merender konfigurasi tema mana pun — jadi tema baru yang
  belum punya demo sendiri meminjam demo yang jenis acaranya cocok. Ini
  pemakaian arsitekturnya, bukan tambalan.
- **Pratinjau disaring lewat jalur yang sama dengan penyimpanan**
  (`SectionCatalog::sanitizeOptions`, `TokenSchema::sanitize`), supaya tidak
  pernah menunjukkan sesuatu yang tidak akan pernah bisa disimpan.
- **Jawaban yang sudah ketinggalan dibuang** lewat nomor urut permintaan:
  mengetik cepat bisa membuat jawaban lama tiba setelah yang baru.
- **Pemeriksa kontras sengaja tidak ada di sini** — tetap milik 3.6.

Dua hal yang hanya ketahuan di peramban:

- **`sandbox="allow-scripts"` tanpa `allow-same-origin` membuat pratinjau
  tampil polos tanpa gaya sama sekali.** Iframe `srcdoc` beralamat
  `about:srcdoc`, sehingga URL berawalan `/` tidak bisa diurai dan stylesheet
  maupun foto undangan tidak termuat. `allow-same-origin` wajib ada. Jadi
  sandbox di sini bukan batas kepercayaan — isinya render server kami sendiri
  atas draf admin — tapi tetap berguna: tanpa `allow-top-navigation` satu
  tautan di undangan tidak bisa membawa admin keluar dari builder, dan tanpa
  `allow-forms` formulir RSVP tidak bisa terkirim dari pratinjau.
- **Pratinjau kembali ke sampul terkunci setiap kali dimuat ulang.** Artinya
  menyetel opsi section hadiah berarti menekan "Buka Undangan" dan menggulir
  ke bawah lagi setiap kali — sectionnya praktis tidak bisa dilihat sambil
  disetel. Keadaan terbuka dan posisi gulir kini direkam sebelum dokumen
  ditukar lalu dipulihkan setelah termuat.

Ikut berubah: `RenderContextFactory::make()` menerima `?array $config` untuk
merender konfigurasi pengganti, dan `UiPhoneFrame` menerima slot supaya
bingkainya bisa diisi iframe, bukan hanya gambar.

### 3.6 — SELESAI (28 Desember 2026)

Sembilan aturan publish dokumen 07 dijalankan `PublishValidator`, dipanggil
dua kali: oleh builder dengan debounce yang sama dengan pratinjau, dan sekali
lagi saat publish. Publish menaikkan draf jadi versi terbit, mengarsipkan
versi terbit sebelumnya, dan menyimpan changelog.

Keputusan:

- **Kontras dihitung server, bukan disalin ke klien.** Rumus yang disalin
  akan menyimpang dari yang memblokir publish, dan yang menyimpang diam-diam
  adalah yang paling mahal. Builder memanggil endpoint `periksa` dengan
  debounce yang sama dengan pratinjau, supaya kontras yang gagal terlihat
  **saat warnanya disetel** — bukan saat tombol publish ditekan dan
  pekerjaannya sudah selesai.
- **Yang divalidasi saat publish adalah isi draf yang tersimpan**, bukan yang
  dikirim bersama permintaan. Tombol publish mati selama ada perubahan yang
  belum disimpan, dengan alasannya tertulis: menerbitkan sesuatu yang berbeda
  dari isi draf berarti versi terbit tidak sama dengan yang terakhir dilihat
  admin.
- **Endpoint `periksa` sengaja tidak lewat `TokenSchema::sanitize`.**
  Sanitizer mengembalikan hex yang salah ke nilai tersimpan, sehingga aturan 5
  tidak akan pernah berbunyi. Pemeriksaan harus melaporkan apa yang admin
  benar-benar ketik.
- **Dua pemeriksaan kontras lagi ditambahkan sebagai peringatan, bukan
  penghalang** (`muted` terhadap `bg`, `text` terhadap `surface`). Keduanya
  teks berukuran normal juga, tapi menaikkannya jadi aturan memblokir berarti
  mengubah syarat publish tanpa diputuskan siapa pun.

Dua hal yang ketahuan karena validatornya dijalankan atas tema yang sudah ada:

- **Sage Arch gagal aturan 7-nya sendiri.** Putih di atas `#8A9A5B` hanya
  3,06:1 — tema andalan katalog tidak akan bisa diterbitkan oleh validatornya
  sendiri, dan teks tombolnya memang sulit dibaca. `primary` dipertua ke
  sage-700 `#5F6C3C` (5,68:1) dan `muted` ke `#6E6760` (4,37 → 5,21:1). Warna
  teks tombol tidak berubah, jadi watak temanya tetap.
- **Tema draf tidak punya jalan apa pun ke katalog.** `scopeSelectable`
  menyaring `status = published`, tapi tidak ada satu pun aksi yang mengubah
  `themes.status` dari draf — tema baru tidak akan pernah bisa dipilih
  pelanggan. Publish versi pertama kini menaikkannya. Tema pensiun tetap
  pensiun: itu keputusan yang sengaja diambil.

Ikut dibersihkan: `tokens.divider` yang sudah dihapus di 3.4 ternyata masih
ditulis `ThemeSeeder`.

### 3.7 — SELESAI (28 Desember 2026)

Halaman versi per tema: riwayat dengan changelog, banding dua versi, dan
daftar undangan yang masih tertinggal di versi lama berikut tombol untuk
memindahkannya.

Keputusan:

- **Undangan tidak pernah ikut pindah sendiri.** Sematan `theme_version_id`
  adalah janji bahwa undangan yang sudah dibagikan ke tamu tidak berubah
  tanpa diputuskan; publish versi baru tidak menyentuhnya. Pemindahan selalu
  pilihan admin, per undangan atau borongan — borongan hanyalah banyak
  keputusan yang sama, jadi keduanya lewat jalan yang sama.
- **Beda versi diterjemahkan ke bahasa panel builder**, bukan kunci
  konfigurasi: "Varian Grid → Masonry", "Lengkung → Garis emas", "Kepekatan
  lapisan gelap: 0.35 → 0.6". Changelog menceritakan niatnya, daftar beda
  menunjukkan akibatnya.
- **Varian yang sudah dinonaktifkan tetap bisa disebut namanya.** Registry
  menyimpan baris nonaktif juga, jadi versi lama yang memakainya tidak
  berubah jadi kunci mentah saat dibandingkan. Yang benar-benar terhapus baru
  jatuh ke kunci mentah.
- **Pemindahan menolak versi terbit yang tidak lolos `PublishValidator`.**
  Versi bisa jadi tidak sah setelah terbit — misalnya varian yang dipakainya
  dinonaktifkan — dan memindahkan undangan ke sana berarti merusaknya.

Dua hal yang dijaga di layar:

- Undangan yang **sedang tayang** ditandai, dan memilihnya memunculkan
  peringatan bahwa tamu akan langsung melihat tampilan barunya.
- Undangan yang `theme_overrides`-nya memuat `sections` **tidak bisa
  dipilih**, dengan alasannya tertulis di barisnya. Penggabungan mengganti
  array secara total (dokumen 07), jadi pindah versi tidak akan mengubah
  susunannya sama sekali — memindahkannya hanya akan membuat admin mengira
  tata letaknya ikut berubah.

**Fase 3 selesai.** Builder tema lengkap: susunan section, opsi per section,
token, pratinjau langsung, validator publish, dan versioning.

### Data demo dirapikan (28 Desember 2026)

Dua sisa dari pengujian manual Fase 2 dibereskan.

**Section tambahan `sage-arch` sudah hilang sendiri**: konfigurasinya ditimpa
ulang saat `ThemeSeeder` dijalankan di 3.6. Tinggal 15 section sesuai seeder,
tidak ada yang perlu dikerjakan.

**Enam pesanan demo berbagi tiga undangan.** `invitations.order_id` sudah
menunjuk pasangan yang benar; yang timpang hanya sisi `orders.invitation_id`,
tempat tiga pesanan lain ikut mengaku. Pesanan demo ini tidak dibuat seeder
mana pun — sisa percobaan manual — jadi tidak ada seeder yang perlu diubah.

Perbaikannya ditaruh di migrasi, bukan dikerjakan manual, supaya bisa
diulang: lengkapi dulu sisi yang kosong jika pasangannya tidak ambigu, baru
lepas rujukan yang benar-benar bertabrakan, dengan sisi undangan yang menang
karena itu yang dibaca portal customer. Hasilnya tiga pasangan saling
menunjuk dan tiga pesanan tanpa undangan — keadaan yang wajar untuk pesanan
yang undangannya memang belum dibuat.

Setelah itu **indeks unik dipasang di kedua kolom**. Sinkronisasi dua arah di
`Order::booted()` dan `Invitation::booted()` hanya berlaku untuk tulisan yang
lewat model; pembaruan borongan dan SQL manual bisa melewatinya, dan
akibatnya tidak pernah memunculkan pesan error — hanya separuh aplikasi yang
menampilkan pesanan berbeda untuk undangan yang sama.


## Pemicu gambar OG — SELESAI (28 Desember 2026)

Catatan lama "job gambar belum terpicu otomatis" ternyata **sudah basi**.
Unggahan foto dari portal (`IntakeMediaController`) maupun dari admin
(`InvitationMediaController`) sudah memicu `ProcessInvitationMedia` dan
`GenerateOgImage` sejak Fase 2.3, dan `InvitationDataController` membuat
ulang gambar OG tiap kali nama atau tanggal disimpan dari sisi admin.
`media:process` hanya untuk mengejar media lama, bukan satu-satunya pemicu.

Yang benar-benar belum tersambung ada tiga, dan semuanya ditemukan karena
catatannya diperiksa alih-alih dipercaya:

- **Autosave portal.** Customer mengetik nama mempelai dan tanggal acaranya
  sendiri di wizard, dan tidak ada satu pun yang membuat ulang gambar OG
  sesudahnya — kartu pratinjau WhatsApp menyebut nama lama. Sisi admin sudah
  benar sejak awal, jadi gejalanya hanya muncul pada undangan yang datanya
  diisi customer dan tidak pernah disentuh admin.
  Dikirim **tertunda 30 detik**, bukan seketika: autosave menyimpan tiap
  perubahan, dan `GenerateOgImage` mengunci dirinya (`ShouldBeUnique`) sejak
  dikirim sampai dikerjakan, jadi satu penundaan menyerap seluruh ketikan
  dalam jendela itu menjadi satu render. Hanya langkah `persons` dan
  `events` yang memicunya; langkah lain tidak terbaca gambar OG.
- **Ganti tema di tab Tampilan.** Gambar OG digambar memakai
  `tokens.color.primary`, jadi berganti tema atau menimpa tokennya membuat
  kartu yang sudah tersebar berbeda warna dari undangannya.
- **Pindah versi tema (3.7).** Versi baru boleh membawa warna utama yang
  lain. Tanpa ini undangan berpindah versi tapi kartunya tetap berwarna
  lama.

Ikut diperbaiki: `ThemeVersionFactory::baseConfig()` masih memakai sage lama
`#8A9A5B` dengan teks putih (3,06:1), sehingga config bawaan factory tidak
akan pernah lolos `PublishValidator` — ketahuan karena test pemindahan versi
ditolak validator. Disamakan dengan seeder: `#5F6C3C` dan muted `#6E6760`.


## Antrean impor tamu — SELESAI (28 Desember 2026)

Impor di atas `GuestImporter::AMBANG_ANTREAN` (100 baris) pindah ke job
`ImportGuests`. Di bawah ambang impor tetap sinkron: menunggu antrean untuk
20 nama hanya menambah langkah tanpa menambah apa pun. (XLSX menyusul pada
hari yang sama; lihat bagian di bawah.)

Alasannya bukan kerapian. Daftar tamu sungguhan bisa 500 baris dan tiap baris
berarti satu INSERT; dikerjakan di dalam permintaan, impor sebesar itu
menabrak batas waktu PHP, dan pelanggan melihatnya sebagai undangan yang
rusak — bukan sebagai batas yang wajar.

Keputusan:

- **Satu pintu untuk portal dan admin** (`GuestImporter::run()`). Ambang yang
  diputuskan dua kali akan menyimpang, dan yang menyimpang di sini berarti
  customer dan admin melihat perilaku berbeda untuk daftar yang sama.
- **Hasilnya disimpan di tabel `guest_imports`, bukan di cache.** Begitu
  impor pindah ke antrean, hasilnya tidak bisa lagi dikembalikan sebagai
  pesan di respons: customer menutup tab, admin pindah halaman, dan "tadi
  berapa tamu yang masuk?" adalah pertanyaan yang muncul berhari-hari
  kemudian.
- **Teks mentahnya disimpan di baris impor, bukan dibawa muatan antrean.**
  Muatan job cukup satu id, dan job bisa diulang tanpa menyeret 200 KB
  tempelan. Begitu selesai teks itu **dikosongkan**: isinya nomor telepon
  tamu, dan setelah barisnya jadi tidak ada gunanya disimpan dua kali.
- **Halaman menanyakan sendiri tiap 3 detik selama impor berjalan**, lalu
  berhenti. Tanpa itu "sedang diproses di latar belakang" adalah jalan
  buntu — tidak ada yang memberi tahu kapan selesai.
- **Panel disembunyikan 10 menit setelah selesai.** Panel yang menetap akan
  jadi perabot, bukan kabar.
- **Pesan galat aslinya tidak ditampilkan.** Isinya bisa memuat potongan SQL
  dan nama kolom, dan yang membacanya bisa saja customer.

Diverifikasi di peramban dengan 150 nama: panel muncul sebagai "Menunggu
giliran", jumlah tamu tetap 6, lalu berubah sendiri jadi "150 tamu
ditambahkan" dan 156 begitu worker dijalankan — tanpa disentuh. Empat kali
penanyaan, lalu berhenti.


## Crop foto di portal — SELESAI (28 Desember 2026)

Customer mengatur sendiri bingkai foto sampul dan galeri sebelum diunggah,
dan bisa mengubahnya lagi kapan saja. Impor XLSX dan Fase 4 tetap ditunda.

Keputusan yang menentukan bentuknya:

- **Potongan disimpan sebagai koordinat, bukan dengan memotong berkasnya.**
  Customer mengunggah dari ponsel; kalau potongannya dipanggang ke dalam
  berkas, membetulkan bingkai yang meleset berarti meminta mereka mengunggah
  ulang foto 6 MB lewat data seluler. Dengan koordinat, membetulkannya hanya
  menggeser bingkai — dan admin bisa membetulkannya sendiri tanpa
  menghubungi siapa pun. Nilainya dinormalkan 0–1 terhadap foto asli yang
  sudah diluruskan EXIF, supaya tidak ikut basi saat daftar lebar varian
  berubah.
- **Diterapkan di `ImageProcessor`, sebelum varian dibuat.** `width`/`height`
  yang dicatat adalah ukuran **setelah** dipotong: itu yang diwakili varian,
  dan yang dipakai halaman undangan menyisakan ruang sebelum gambar termuat.
- **Koordinat dari peramban tidak dipercaya apa adanya**: dijepit ke dalam
  bingkai gambar, dan potongan yang menyusut jadi nol dikembalikan sebagai
  gambar utuh — bukan dilempar sebagai galat. Foto yang tampil tanpa
  dipotong jauh lebih baik daripada undangan tanpa foto.
- **Pemotongnya ditulis sendiri, tanpa pustaka.** Yang dibutuhkan hanya satu
  bingkai beraspek tetap di atas satu gambar; pustaka pemotong siap pakai
  membawa puluhan kilobyte fitur yang tidak dipakai satu pun.
- **Sampul 9:16, galeri 3:4.** Angka itu hanya menentukan bingkai pemotong —
  tema tetap bebas menampilkannya dengan aspek lain, dan foto aslinya tidak
  pernah hilang.
- **Pemotong memperingatkan potongan di bawah 800 piksel**, karena varian
  tidak pernah diperbesar.
- Untuk unggahan banyak foto ada **"Pakai bagian tengah untuk sisanya"**:
  tanpa potongan artinya bagian tengah, yaitu perilaku yang sama persis
  dengan sebelum ada pemotong.

Dua cacat lama yang ketahuan karena pekerjaan ini:

- **`IntakeMediaController::destroy()` selalu melempar `TypeError`.** Rutenya
  bersarang di bawah `isi/{token}`, jadi Laravel mengirim token sebagai
  argumen kedua, bukan model medianya — menghapus foto dari portal tidak
  pernah bisa berhasil. Tidak ada test yang menyentuhnya. Tanda tangannya
  dibetulkan dan diberi test.
- **`ProcessInvitationMedia` menahan kunci uniknya sampai selesai.** Potongan
  yang diubah selagi varian sedang dibuat akan membuat permintaan ulang itu
  dibuang diam-diam, dan variannya memakai potongan lama selamanya.
  Diganti ke `ShouldBeUniqueUntilProcessing`: kunci dilepas saat job mulai
  dikerjakan.

Diverifikasi di peramban: bingkai 9:16 di portal, geser dan perbesar bekerja,
dan setelah worker jalan varian sampulnya jadi 505×898 — rasio 0,562
terhadap target 0,5625.

### Tombol atur potongan di admin (28 Desember 2026)

Pemotong yang sama dipasang di editor undangan admin, pada sampul dan tiap
foto galeri. Alur portal tidak berubah.

Inilah yang dibayar oleh keputusan menyimpan potongan sebagai koordinat:
customer yang salah membingkai fotonya tidak selalu sadar, dan tidak selalu
mau mengunggah ulang. Admin bisa membetulkannya sendiri tanpa menyentuh
berkas aslinya dan tanpa menghubungi siapa pun.

Aturan potongan dipusatkan di `App\Services\Media\Crop` — rentang yang
diterima dan pembacaan koordinatnya. Portal dan admin sama-sama menerima
potongan; kalau aturannya ditulis dua kali, cepat atau lambat salah satunya
bergeser, dan yang bergeser itu biasanya ketahuan dari foto yang pecah di
undangan orang. `MediaCropper.vue` ikut pindah keluar dari folder `Portal/`
karena sekarang dipakai keduanya.

Tombolnya hanya muncul setelah foto selesai diproses: sebelum itu belum ada
`width`/`height` untuk memperingatkan potongan yang terlalu kecil.

Diverifikasi di peramban: bingkai 3:4 di galeri, peringatan "Potongan ini
hanya 511 piksel" muncul saat diperbesar berlebihan, dan setelah worker
jalan variannya jadi 511×682 — rasio 0,749 terhadap target 0,75.


## Impor XLSX — SELESAI (28 Desember 2026)

Daftar tamu bisa diunggah sebagai XLSX, ODS, atau CSV, di portal customer
maupun di dialog impor admin. Email langsung ke customer dan rekap H+1
tetap ditunda.

Keputusan yang menentukan bentuknya:

- **`openspout/openspout` sudah ada di `composer.json` sejak awal dan tidak
  dipakai di mana pun** — kemungkinan dipasang untuk ekspor XLSX Fase 4
  lalu terlupakan. Jadi tidak ada dependensi baru. PhpSpreadsheet sengaja
  tidak dipertimbangkan: ia memuat seluruh buku kerja ke memori, dan daftar
  500 tamu di hosting bersama adalah persis kasus yang membuatnya jatuh.
- **Baris tidak pernah dirangkai ulang jadi teks.** Sebelumnya `run()`
  menerima string dan job antrean mem-*parse* ulang. Nama di daftar tamu
  Indonesia sering mengandung koma ("Bpk. Budi, S.E."), dan merangkainya
  ulang jadi teks berkoma akan memecah satu nama jadi dua kolom — diam-diam,
  dan baru ketahuan setelah undangannya dikirim. Karena itu
  `guest_imports.raw` (text) diganti `rows` (jsonb): parsing terjadi sekali,
  sumbernya tidak lagi jadi urusan job.
- **Kolom dikenali dari urutan, bukan judulnya.** Orang menamai kolomnya
  "No HP", "Telepon", "WA", "Kontak". Menebak-nebak judul hanya memindahkan
  kegagalannya ke tempat yang lebih sulit dilihat.
- **Baris judul dibuang** lewat daftar kata di `GuestImporter::JUDUL`. Tanpa
  ini, undangan pertama ditujukan kepada tamu bernama "Nama".
- **Hanya lembar pertama yang dibaca.** Buku kerja tamu biasanya punya
  lembar lain berisi catatan atau denah meja; mengimpornya diam-diam lebih
  buruk daripada melewatkannya.
- **Sel angka ditangani sendiri.** `081234567890` yang diketik di Excel
  tersimpan sebagai angka — nol depannya sudah hilang di dalam berkasnya,
  dan tanpa penanganan khusus ia terbaca `8.1234567890E+10`.
  `PhoneNormalizer` sudah mengembalikan awalan 62 untuk nomor tanpa nol,
  jadi yang perlu dipastikan hanya pencetakan tanpa notasi ilmiah.
- **Berkas dan tempelan saling meniadakan di UI.** Kalau keduanya terkirim
  server memakai berkasnya, dan textarea yang masih terisi membuat orang
  mengira tempelannya ikut masuk.

Yang **tidak** dikerjakan, dan sebaiknya diketahui:

- **Isi berkas tidak dipratinjau.** Pratinjau 10 baris hanya untuk tempelan
  teks; untuk berkas, hasilnya baru terlihat setelah impor dijalankan.
  Mempratinjau berkas berarti mengunggahnya dua kali.
- **Kategori hanya dicocokkan, tidak dibuat.** Kolom kategori yang isinya
  belum ada sebagai kategori di undangan itu diabaikan, bukan dibuatkan
  kategori baru — perilaku lama, tidak diubah di sini.

Diverifikasi di peramban dengan XLSX sungguhan, di admin dan di portal:
"Bpk. Hartono, S.H." masuk dengan komanya utuh, nomor yang tersimpan
sebagai angka jadi `6281298765433`, kuota 6 bertahan, dan baris judul
dilewati.


## Email ke customer — SELESAI (28 Desember 2026)

Tautan portal dan kabar status pesanan bisa dikirim ke alamat email
customer, dari kartu "Pesan Siap Kirim" yang sudah ada di halaman pesanan.
Rekap H+1 setelah acara tetap ditunda.

Keputusan yang menentukan bentuknya:

- **Dikirim admin, bukan otomatis saat status berubah.** Pada WhatsApp itu
  keterpaksaan (tidak ada API); pada email itu pilihan. Alasannya dua.
  Pertama, kanal utamanya tetap WhatsApp — kirim otomatis berarti customer
  menerima hal yang sama dua kali dan admin kehilangan kendali kapan
  masing-masing dikirim. Kedua, dan ini yang menentukan: **tautan portal
  adalah tautan pembawa**. Siapa pun yang memegangnya bisa mengubah
  undangan. Alamat email yang salah ketik saat pesanan masuk akan
  menyerahkannya diam-diam, tanpa seorang pun tahu. Admin yang menekan
  kirim berarti ada manusia yang melihat alamatnya lebih dulu — karena itu
  pula ada dialog konfirmasi yang menyebut alamat tujuannya.
- **Teks email ditulis terpisah dari teks WhatsApp**, memakai kunci dan
  penggantian yang sama. Teks WhatsApp disusun untuk ruang chat: baris
  pendek, emoji, tautan telanjang. Dipindah apa adanya ke email, tautannya
  jadi baris mentah dan nadanya terbaca seperti pesan yang salah kamar.
  Tautannya sendiri diambil lewat `CustomerMessages::actionUrl()`, dari
  replacements yang sama, supaya email dan WhatsApp tidak pernah menunjuk
  ke tempat berbeda.
- **Tabel `order_emails` mencatat apa yang sudah dikirim**, beserta
  alamatnya saat itu. Bukan untuk audit: tanpa ini tidak ada cara
  membedakan "belum dikirim" dari "sudah dikirim kemarin", dan yang terjadi
  adalah customer menerima pengingat yang sama tiga kali atau tidak sama
  sekali. Alamatnya ikut disimpan karena alamat customer bisa diperbaiki
  setelah email terkirim, dan catatan yang ikut berubah tidak lagi mencatat
  apa pun.
- **Tanpa alamat email, tombolnya tidak muncul** dan panel menjelaskan
  kenapa, bukan menampilkan tombol yang gagal saat ditekan.

Satu cacat lama yang ketahuan karena pekerjaan ini:

- **Pesan WhatsApp `published` mengirim customer ke URL admin.** Teksnya
  memuat `route('admin.guests.message')` — halaman di dalam grup admin,
  dengan login dan 2FA. Customer yang menekannya mendarat di halaman login,
  dan tidak ada yang pernah melaporkannya karena pesan itu dikirim manual
  dan jarang dibaca ulang. Lebih dari itu, halaman tersebut memang bukan
  urusan customer: di model bisnis ini **admin** yang menyiapkan dan
  membagikan tautan per tamu. Barisnya diganti kalimat yang menyatakan
  tautan tamu dikirim terpisah. Kalau maksud aslinya berbeda — customer
  yang membagikan sendiri — baris itu perlu diganti tautan yang memang bisa
  dibuka customer, bukan dikembalikan apa adanya.

Diverifikasi di peramban dengan `MAIL_MAILER=log`: email terkirim ke alamat
customer, subjeknya memuat kode pesanan, tombolnya menuju tautan portal
yang sama dengan pesan WhatsApp, panel berubah jadi "Email terakhir ke …",
dan di seluruh badan email hanya ada dua URL — tautan portal dan halaman
cek pesanan. Tidak ada URL admin.


## Rekap H+1 — SELESAI (28 Desember 2026)

Sehari setelah acara, customer menerima rangkuman: berapa tamu diundang,
berapa yang membuka undangan, berapa yang menyatakan hadir beserta jumlah
orangnya, dan ucapan yang masuk. Dijalankan oleh
`undanganku:kirim-pengingat` yang sudah terjadwal harian.

Keputusan yang menentukan bentuknya:

- **Yang dilaporkan adalah RSVP, bukan kehadiran.** Scanner check-in
  (Fase 4.2) belum ada, jadi `guest_checkins` selalu kosong. Emailnya
  menyatakan itu terang-terangan: "Angka di atas berasal dari balasan
  RSVP tamu, yaitu siapa yang menyatakan akan datang — bukan catatan
  kehadiran di lokasi." Tanpa kalimat itu customer akan memakai angkanya
  untuk hal yang tidak ditopangnya, misalnya menagih katering. Baris
  check-in **tidak ditampilkan sama sekali** ketika nol: baris bernilai
  nol akan terbaca sebagai "tidak ada yang datang". Begitu Fase 4.2 ada,
  barisnya muncul sendiri dan kalimat penjelasnya hilang — keduanya sudah
  diuji.
- **Ini satu-satunya surat ke customer yang berjalan sendiri**, berbeda
  dari email tautan portal yang sengaja dibuat admin-triggered. Dua
  alasan yang membedakan: isinya tidak memuat tautan pembawa apa pun —
  hanya angka dan ucapan, menuju halaman undangan yang memang publik,
  jadi alamat yang salah ketik tidak menyerahkan hak apa pun. Dan rekap
  yang baru dikirim seminggu kemudian karena menunggu admin menekan
  tombol bukan lagi rekap; momennya sudah lewat.
- **Hanya ucapan yang sudah dimoderasi yang ikut.** Email tidak bisa
  ditarik kembali, dan ucapan yang belum disetujui belum tentu layak
  dibaca. Maksimal lima ditampilkan, sisanya dihitung dan diarahkan ke
  halaman undangan.
- **Acara yang lewat beberapa hari tetap dapat rekap** (`RECAP_WINDOW` =
  7 hari), mengikuti prinsip yang sama dengan pengingat lain di perintah
  ini: perintah yang tidak berjalan sehari tidak boleh membuat rekap
  hilang selamanya. Lewat tujuh hari sistem diam — rekap acara bulan lalu
  yang baru sampai hari ini bukan kabar baik, melainkan tanda sistemnya
  rusak.
- **Admin diberi tahu apa pun hasilnya**, termasuk ketika customer tidak
  punya email. Tanpa itu admin tidak pernah tahu bahwa ada rekap yang
  tidak sampai ke siapa pun. Tonggaknya tetap dicatat di
  `order_reminders` supaya perintah tidak mencobanya lagi tiap hari: yang
  ditandai adalah "tonggak ini sudah dilewati", bukan "surat ini sampai".

Diverifikasi dengan menjalankan perintahnya pada data demo (UK-DEMO6,
tanggal acara digeser ke kemarin): `--dry-run` melaporkan tanpa mengirim,
jalan sungguhan menghasilkan email berjudul "Rekap acara Ayu & Rizky"
berisi 6 tamu diundang, 4 balasan hadir untuk 7 orang, 4 ucapan terbaca
utuh, kalimat penjelas RSVP muncul, baris check-in tidak muncul, dan hanya
dua URL di seluruh badan email — halaman undangan dan cek pesanan.
Dijalankan kedua kali, tidak ada yang dikirim ulang.


## Fase 4.1 — QR per tamu — SELESAI (28 Desember 2026)

Section `qr_guest` / varian `qr-card`: kartu QR yang tampil di undangan
tamu terdaftar, prasyarat pemindai check-in Fase 4.2.

### Isi QR: token, bukan URL

`App\Services\Guest\GuestQr` menyandikan `UK1:<token tamu>`. Dua
keputusan di situ:

- **Bukan URL.** QR berisi URL yang dipindai kamera bawaan ponsel akan
  *membuka* sesuatu. Kalau itu URL undangan, petugas yang memindai malah
  membuka undangan tamu — lambat dan membingungkan di pintu masuk. Kalau
  itu URL check-in, siapa pun yang memotret layar tamu bisa menembaknya
  dari mana saja; check-in harus dilakukan petugas yang sudah masuk
  dengan PIN (Fase 4.2), jadi URL tidak menambah apa pun selain permukaan
  serang.
- **Ada penanda skema `UK1:`.** Token telanjang pun tidak cukup. Petugas
  memindai dalam keadaan terburu-buru, cahaya remang, dan di sekitarnya
  ada QR lain — tiket parkir, barcode minuman, QR sistem lain. Tanpa
  penanda, pemindai hanya bisa bilang "tamu tidak ditemukan" untuk
  barcode sekaleng teh. Dengan penanda, ia bisa bilang "ini bukan QR
  tamu", yang memberi tahu petugas apa yang harus dilakukan berikutnya.
  Angka `1` adalah versinya: kalau isi QR berubah bentuk nanti, QR lama
  yang sudah dicetak tetap bisa dikenali sebagai QR lama.

`GuestQr::tokenFrom()` membaca arah sebaliknya dan sudah siap dipakai
pemindai 4.2.

SVG inline, bukan berkas: tidak ada permintaan tambahan, tidak ada yang
perlu disimpan, dan QR tetap tampil setelah halaman dimuat meski sinyal
di gedung resepsi hilang — persis saat ia dibutuhkan. Koreksi kesalahan
tinggi (30%) dan zona tenang 4 modul sesuai spesifikasi; isinya hanya 14
karakter, jadi keduanya praktis gratis, dan yang dipindai adalah layar
ponsel berisi sidik jari dan pantulan lampu.

Kartunya **berlatar putih dengan modul hampir hitam, bukan warna tema**.
QR sage di atas krem punya kontras yang cantik dan tidak terbaca
pemindai — dan kegagalannya baru ketahuan di pintu masuk, saat antrean
sudah mengular.

### Dua hal yang ikut diperbaiki

Keduanya muncul begitu `qr_guest` jadi section pertama yang syaratnya
bergantung pada **siapa yang membuka halaman**, bukan pada kelengkapan
data undangan.

1. **Peringatan palsu di editor undangan.** Daftar "Section tidak tampil"
   dibuat supaya admin tidak mengira temanya rusak. Pratinjau dirender
   tanpa tamu, jadi `guest.is_registered` tidak akan pernah terpenuhi di
   sana, dan `qr_guest` akan selamanya terdaftar sebagai "data belum
   lengkap" — menyuruh admin memperbaiki sesuatu yang sudah benar.
   `ThemeResolver` kini membedakan alasan `needs_guest` dari
   `missing_data`, dan pesannya berbunyi "hanya tampil untuk tamu
   terdaftar, jadi tidak muncul di pratinjau".
2. **Pratinjau builder tema yang kosong.** Pratinjau memakai nama mentah
   (`Bapak/Ibu Budi Santoso`), dan undangan demo tema tidak punya pesanan
   sehingga tidak punya paket. Akibatnya admin yang baru memasang kartu
   QR melihat halaman kosong lalu menyimpulkan temanya rusak.
   Dua perbaikan: `ThemePreviewController` memakai tamu contoh
   **terdaftar** (model yang tidak disimpan, token `PratinjauA` sepanjang
   token sungguhan supaya ukuran QR-nya jujur), dan `RequirementChecker`
   memperlakukan undangan tanpa pesanan sebagai demo tema yang tidak
   terikat batasan paket — yang dirancang di builder adalah tampilannya,
   bukan hak paket customer. Ini juga menyiapkan jalan untuk section
   berfitur lain di 4.5 dan 4.8.

Selain itu `SectionVariantSeeder` tidak lagi menyalakan varian
berdasarkan nomor fase. Fase 4 dikerjakan satu section per satu, jadi
tiap section menyatakan sendiri lewat `'active'`, dan test penjaganya
memeriksa daftar section fase 4 yang aktif, bukan daftar nomor fase.
`seating` (4.3) tetap mati sampai partialnya ditulis.

### Verifikasi

Di peramban, undangan tamu terdaftar menampilkan kartunya: QR 244×244 px
pada layar 375 px (≈10 px per modul), nama tamu, "Berlaku untuk 2 orang",
dan petunjuk pemakaian. **QR-nya dibaca balik dengan `BarcodeDetector`
peramban dan menghasilkan `UK1:8r5LMdjghF`** — token tamu itu persis.
Di builder tema, section muncul bernama "QR Check-in" dengan opsi
"Tampilkan petunjuk pemakaian", dan kartunya tampil di pratinjau. Di
editor undangan, `music` tetap berbunyi "data belum lengkap" sementara
`qr_guest` berbunyi "hanya tampil untuk tamu terdaftar".

### Belum dikerjakan

Admin belum bisa mengunduh atau mencetak QR tamu dari dashboard. Dalam
model bisnis ini tamu membuka undangannya sendiri dan menunjukkan
layarnya, jadi cetakan baru perlu kalau ada acara yang ingin
mengirim kartu fisik — biarkan sampai ada yang memintanya.


## Fase 4.2 — Pemindai check-in — SELESAI (28 Desember 2026)

`/scan/{code}`: halaman pemindai untuk petugas penerima tamu, dijaga kode
acara + PIN, dibangun untuk tetap bekerja ketika sinyal di gedung resepsi
hilang.

### PIN disimpan terenkripsi, bukan di-hash

Ini keputusan keamanan yang sengaja dilonggarkan, dan alasannya layak
ditulis. PIN yang di-hash tidak bisa dibaca admin lagi, jadi ketika
petugas kedua datang jam berikutnya admin harus **membuat PIN baru** —
dan PIN baru berarti satu langkah lagi di tengah acara. Yang dijaga PIN
ini bukan akun atau uang, melainkan daftar tamu satu acara selama
beberapa jam. Terenkripsi di basis data, bisa dibacakan kapan saja, dan
yang membuatnya cukup adalah `RateLimiter` (10 percobaan/jam per kode
acara, 30/jam per IP) serta sesi yang mati sendiri setelah 12 jam.

Kolomnya sengaja **tidak** `fillable`: PIN tidak boleh pernah bisa masuk
lewat mass assignment dari request mana pun.

### Tahan sinyal buruk: tiga lapis

1. **Daftar tamu dipegang di ponsel.** Dikirim sekali saat petugas masuk,
   lalu disimpan di `localStorage`. Pemindaian dijawab dari sana, jadi
   nama tamu muncul seketika — tamu berdiri di depan petugas, dan
   jawabannya tidak boleh menunggu jaringan.
2. **Catatan kehadiran diantrekan.** Layar berubah saat petugas menekan
   "Catat Hadir", bukan setelah server menjawab. Catatan masuk antrean
   di `localStorage` dan dikirim ketika jaringan ada — dicoba lagi tiap
   20 detik, karena peristiwa `online` tidak terpicu untuk sinyal yang
   ada tapi tidak sampai ke mana-mana, dan itu justru keadaan yang paling
   sering di gedung resepsi.
3. **Service worker bercakupan `/scan/`.** Tanpanya, satu kali muat ulang
   tanpa sinyal mematikan pemindai total — dan ponsel memuat ulang
   sendiri setelah terkunci lama, justru di tengah acara, mengunci
   antrean kehadiran di balik halaman yang tidak bisa dibuka. Daftar
   asetnya dibangkitkan dari `manifest.json` build yang sedang berjalan,
   termasuk potongan impor dinamis jsQR, supaya rilis berikutnya tidak
   menyimpan aset yang sudah tidak ada.

**Waktu kedatangan datang dari jam ponsel petugas**, bukan dari waktu
catatannya sampai ke server. Tanpa itu, semua tamu yang datang saat
sinyal mati akan tercatat masuk pada detik yang sama ketika sinyal
pulih, dan garis waktu kedatangan jadi tak berarti. Tapi jam yang ngawur
juga tidak ditulis: waktu di masa depan atau sebelum petugasnya masuk
kerja diganti waktu server.

### Keputusan lain

- **Tamu yang sudah tercatat tidak ditolak** (dokumen 04 §6). Kartunya
  tetap tampil dengan tanda "sudah tercatat hadir", dan petugas yang
  memutuskan. Rombongan sering masuk bertahap. Jumlah orang yang lebih
  besar diterima, yang lebih kecil diabaikan — supaya pengiriman ulang
  dari antrean luring tidak mengurangi angka yang sudah dikoreksi petugas.
- **Penggabungan daftar tersimpan dengan daftar server.** Tidak bisa
  sekadar memakai yang dari server: petugas yang memuat ulang halaman
  saat masih ada catatan di antrean akan kehilangan tanda hadir yang
  belum terkirim, tamunya tampak belum datang, dan dicatat dua kali. Juga
  tidak bisa sekadar memakai yang tersimpan: tamu baru hanya ada di sisi
  server. Jadi keterangan tamu dari server, dan tanda hadir adalah
  gabungan keduanya — kehadiran tidak pernah batal terjadi.
- **Pencarian nama selalu ada**, bukan hanya pemindaian: kamera bisa
  ditolak izinnya, QR tamu bisa tidak terbaca, dan tamu bisa datang tanpa
  ponsel. Gratis, karena daftarnya sudah di ponsel untuk alasan luring.
- **Dua jalur pembaca QR.** `BarcodeDetector` dipakai bila ada — hemat
  baterai, dan baterai nyata ketika petugas memindai tiga jam tanpa
  colokan. Safari iOS belum memilikinya, jadi jsQR (130 KB, potongan
  terpisah) diunduh **saat petugas masuk**, selagi sinyal biasanya masih
  ada, bukan nanti saat ia menekan "Nyalakan Kamera" di sudut gedung.
- **QR asing dibedakan dari tamu tidak ditemukan.** Penanda `UK1:` dari
  Fase 4.1 dipakai di sisi klien juga: barcode sekaleng teh dijawab "Ini
  bukan QR tamu", bukan "tamu tidak ditemukan".
- **Bundel ketiga, bukan Inertia.** Halaman ini tidak boleh bergantung
  pada permintaan ke server untuk berpindah layar. Blade + Alpine + CSS
  murni; tidak mengimpor apa pun dari bundel `app` maupun `invitation`.
- **Antarmuka gelap dengan sasaran sentuh 52–56 px.** Dipakai sambil
  berdiri di pintu masuk yang remang, oleh orang yang terburu-buru;
  halaman putih terang menyilaukan tamu di depannya dan memaksa mata
  petugas menyesuaikan bolak-balik sepanjang acara.
- **404, bukan 403**, untuk pesanan tanpa undangan atau tanpa fitur
  `qr_checkin`: tidak ada yang perlu diberitahukan kepada orang yang
  menebak kode acara.

### Verifikasi

Diuji di peramban pada UK-DEMO6 dengan 6 tamu. Masuk dengan PIN, QR tamu
dikenali dari penanda `UK1:`, kartu tamu tampil lengkap dengan kategori
dan kuota, dan kehadiran tercatat. Lalu **server dev dimatikan
sepenuhnya**: dua tamu tetap bisa dicatat (layar berubah seketika,
antrean bertambah, status berubah "Offline · 1 menunggu"), halaman
**dimuat ulang tanpa server sama sekali dan tetap terbuka dari service
worker** dengan daftar, tanda hadir, dan antrean utuh. Setelah server
dihidupkan, kelima catatan masuk dengan **waktu kedatangan aslinya**
(20:37:40 sampai 20:38:53), bukan waktu sinkronisasi (20:39:24).

Sebagai pemeriksaan silang, rekap H+1 yang dibuat kemarin otomatis
berubah begitu ada data check-in: baris "Tercatat hadir di lokasi"
muncul dan kalimat penjelas RSVP hilang, tanpa ada yang mengubah kodenya.

### Belum dikerjakan

- ~~Rekap hadir realtime di dashboard admin (Fase 4.4)~~ → **selesai**
  (28 Desember 2026), lihat bagian di bawah.
- **Tidak ada test JavaScript.** Repositori ini belum punya pelari test
  JS, jadi antrean luring, penggabungan daftar, dan pembacaan QR di sisi
  klien diverifikasi di peramban, bukan oleh test otomatis. Logika itu
  jenis yang bisa rusak diam-diam; Vitest layak dipasang sebelum
  bagian ini disentuh lagi.
- **Satu PIN untuk semua petugas**, jadi `checked_in_by` mencatat nama
  yang diketik petugas sendiri — berguna untuk menelusuri, bukan untuk
  membuktikan.


## Fase 4.4 — Rekap hadir realtime + ekspor XLSX — SELESAI (28 Desember 2026)

`/admin/undangan/{invitation}/kehadiran`: layar yang dibuka panitia saat
acara berlangsung, ditautkan dari halaman Kelola Tamu — tapi hanya untuk
pesanan yang paketnya memuat `qr_checkin`, karena untuk yang lain
halaman itu tidak akan pernah berisi apa pun.

### "Realtime" di sini berarti polling, bukan WebSocket

Keputusan yang paling layak ditulis. Reverb atau Pusher berarti satu
proses lagi yang harus tetap hidup, dan halaman ini justru dibuka di
tengah acara — saat tidak ada seorang pun yang sempat memperbaiki proses
yang mati. Penghitung yang berubah beberapa kali semenit tidak sebanding
dengan harga itu. Jadi `fetch` tiap 8 detik ke `attendance.data`, berhenti
saat tab tidak terlihat (laptop panitia sering ditinggal terbuka
sepanjang acara), dan menyegarkan seketika ketika panitia kembali ke tab
— orang yang baru kembali ingin angka sekarang, bukan angka delapan detik
lagi.

### Dua angka yang tidak ada di rekap H+1

Selain "hadir / diundang" dan "orang di lokasi", layar ini menampilkan:

- **Menyatakan hadir, belum datang.** Kursi yang sudah disiapkan tapi
  masih kosong. Angka paling berguna saat acara berjalan, karena panitia
  masih bisa menghubungi mereka.
- **Datang tanpa RSVP hadir.** Ini yang membuat katering meleset, jadi
  layak dilihat terpisah dari total.

Keduanya hanya berarti selama acara masih berlangsung, dan karena itu
tidak ikut ke rekap H+1 — di sana keduanya sudah jadi sejarah.

Ditambah pecahan per kategori tamu dengan bilah kemajuan, dan daftar 15
tamu terakhir yang datang beserta jam dan nama petugas yang mencatatnya.

### Ekspor XLSX

`openspout` menulis mengalir baris demi baris, dan `rows()` memakai
`cursor()`, jadi daftar 500 tamu tidak pernah ada di memori sekaligus.
Itu alasan paket ini dipilih sejak awal, bukan PhpSpreadsheet.

Tiga keputusan kecil di dalamnya:

- **`detectFormulas: false`.** Tanpa itu, nama atau catatan yang diawali
  `=` ditulis sebagai rumus — isinya hilang di mata yang membuka berkas,
  dan di Excel sebagian rumus berjalan sendiri saat dibuka. Tidak ada apa
  pun di daftar tamu yang pernah dimaksudkan sebagai rumus.
- **Waktu ditulis sebagai teks, bukan kolom tanggal Excel.** Kolom
  tanggal ditafsirkan ulang mengikuti setelan regional yang membuka
  berkasnya, dan daftar hadir yang jamnya bergeser lebih buruk daripada
  teks apa adanya.
- **Tamu yang tidak datang tetap ikut.** Daftar hadir juga dipakai untuk
  melihat siapa yang tidak jadi datang; kalau hanya memuat yang hadir,
  pertanyaan itu tidak bisa dijawab dari berkasnya.
- **Nomor telepon ikut.** Ini data tamu milik admin sendiri yang sudah
  tampil di halaman Kelola Tamu, dan daftar hadir tanpa nomor tidak bisa
  dipakai menghubungi siapa pun.

XLSX adalah arsip ZIP yang butuh menulis mundur ke direktori pusatnya,
jadi ia tidak bisa benar-benar dialirkan ke keluaran; ditulis ke berkas
sementara lalu dikirim dengan `deleteFileAfterSend`.

### Verifikasi

Di peramban dengan 6 tamu demo dan 3 check-in: layar menampilkan "3 / 6",
5 orang di lokasi, 1 menyatakan hadir belum datang, 1 datang tanpa RSVP.
Lalu satu check-in **ditambahkan langsung di basis data tanpa menyentuh
halaman** — angka berubah sendiri jadi "4 / 6" dan nama tamunya muncul di
puncak daftar "Baru Datang". Ekspor diunduh lewat HTTP sungguhan (4.873
byte, `Content-Type` spreadsheetml, nama berkas
`daftar-hadir-sage-arch-20261227-2048.xlsx`), lalu **dibaca kembali** dan
berisi 7 baris: header plus keenam tamu, lengkap dengan RSVP, waktu
check-in, jumlah hadir, nama petugas, dan telepon. Satu barisnya
menunjukkan rombongan yang RSVP 2 orang tapi datang 3 — persis kasus yang
membuat angka katering meleset.

### Belum dikerjakan

Analitik customer (Fase 4.5) ditunda sesuai permintaan. Layar ini untuk
admin, bukan untuk customer.


## Fase 4.3 — Nomor meja — SELESAI (28 Desember 2026)

Section `seating` / varian `seating-badge`: kartu bernomor meja yang
tampil di undangan tamu yang sudah diberi meja. Sub-fase terpendek di
Fase 4, dan sebagian besar pekerjaannya sudah ada sebelumnya —
`guests.table_number` sejak Fase 1, `guest.table_number` di
`RequirementChecker` sejak awal, dan barisnya di seeder sejak Fase 0.
Yang kurang hanya partial Blade-nya.

Keputusan yang menentukan bentuknya:

- **Angkanya besar dengan sengaja** (2,8rem, `tabular-nums`). Yang
  membacanya sedang berdiri di pintu aula sambil dipandu petugas, bukan
  duduk tenang membaca undangan — nomornya harus terbaca sekali lihat
  dari jarak satu lengan. `tabular-nums` supaya "11" dan "77" tidak
  melompat lebarnya.
- **Nomor meja diperlakukan sebagai teks, bukan angka.** Di lapangan
  nomornya sering bukan angka sama sekali: "VIP-2", "Teras B",
  "Pelaminan". Kolomnya memang `varchar`, dan test menjaga itu tetap
  begitu.
- **Badge hilang sepenuhnya kalau tamunya belum diberi meja**, bukan
  tampil kosong. Badge kosong lebih buruk daripada tidak ada badge: tamu
  akan mengira nomornya belum dimuat dan menunggu.
- Nama tamu dan jumlah orang ikut ditampilkan, supaya tamu bisa
  memastikan ini memang mejanya sebelum duduk.

Dua hal yang sudah disiapkan di 4.1 langsung terpakai tanpa perubahan:
alasan `needs_guest` membuat section ini tidak muncul sebagai peringatan
palsu di editor undangan, dan tamu contoh di pratinjau builder sudah
punya `table_number`, jadi admin bisa melihat badge-nya saat merancang
tema. Keduanya memang dirancang untuk digeneralisasi ke section
berikutnya, dan ini buktinya.

Penjaga di `SectionVariantViewTest` kini mengharapkan `['qr_guest',
'seating']` sebagai section fase 4 yang aktif. `seating` adalah yang
terakhir dari dua section berbasis tamu di Fase 4; sisa sub-fasenya tidak
menambah section.

Diverifikasi di peramban: badge tampil dengan "NOMOR MEJA", "A-12", nama
tamu, dan "Disediakan untuk 2 orang"; tamu lain yang belum diberi meja
tidak memuat elemen `uk-seating` sama sekali di HTML-nya.


## Vitest — SELESAI (28 Desember 2026)

Sampai sekarang seluruh logika sisi klien hanya diverifikasi dengan
tangan di peramban. Itu sudah mahal saat Fase 4.2 (antrean luring hanya
bisa diuji dengan benar-benar mematikan server dev, lalu memuat ulang
halaman tanpa server sama sekali), dan akan makin mahal tiap kali kode
itu disentuh lagi.

`npm run test` sekarang menjalankan 72 test dalam ~1,2 detik, dan ikut
dijalankan oleh `composer check`.

### Yang diuji

- **`store.js`** — daftar dan antrean di localStorage: pemisahan antar
  acara, antrean yang tidak membuat baris kembar, jumlah orang terbesar
  yang menang, dan dua keadaan yang mustahil dibuat di peramban sungguhan:
  penyimpanan yang penuh dan isi JSON yang rusak. Pemindai harus tetap
  hidup di keduanya.
- **`gabungDaftar`** — penyatuan daftar ponsel dengan daftar server.
  Termasuk penjaga untuk bug yang pernah ada dan tidak boleh kembali:
  memuat ulang halaman saat masih ada catatan di antrean membuat tamunya
  tampak belum datang, lalu dicatat dua kali.
- **`tokenDari`** — menolak QR WiFi gedung, QR pembayaran, tautan
  undangan, dan token yang bentuknya salah.
- **Antrean luring** — dicatat seketika sebelum server menjawab, ditahan
  saat jaringan mati, dikirim ulang saat `online`, dicoba lagi tiap 20
  detik tanpa menunggu peristiwa itu, dikirim satu per satu, dibuang saat
  server menolak (404/422), dan **ditahan utuh saat sesi berakhir (401)**
  supaya tidak ada kehadiran yang hilang.
- **Polling rekap** — berhenti saat tab tersembunyi, menyegar seketika
  saat panitia kembali, menandai basi tanpa mengosongkan angka terakhir,
  dan melepas timer serta pendengarnya saat dihentikan.

### Dua pemisahan kecil yang diperlukan

`resources/js/scanner/index.js` dulu mendefinisikan komponen **dan**
menyalakan Alpine di lingkup modul, jadi mengimpornya di test akan ikut
menjalankan Alpine. Logikanya dipindah ke `scanner/pemindai.js`;
`index.js` tinggal titik masuk.

Polling rekap dikeluarkan dari `Attendance.vue` ke
`app/Lib/rekapPolling.js` sebagai fungsi biasa — sengaja bukan composable
Vue, supaya bisa diuji tanpa memasang komponen dan tanpa menambah
`@vue/test-utils`.

Keduanya membuat kode lebih mudah diuji tanpa mengubah perilakunya.

### Satu test PHP ikut diperbaiki

`InvitationPageTest` yang memastikan halaman undangan memuat tepat satu
berkas CSS dan satu JS gagal di mesin siapa pun yang sedang menjalankan
`npm run dev`: `@vite` ikut menyisipkan klien HMR, jadi berkas JS-nya
jadi dua. Sekarang test itu memaksa pembacaan manifest. Ini ditemukan
justru karena ada server dev hidup saat pemeriksaan dijalankan.

### Belum diuji

Yang butuh kamera sungguhan (`mulaiKamera`, `buatPembaca`, putaran
pemindaian) dan service worker tetap hanya bisa diperiksa di peramban.
Keduanya tipis dan jarang berubah; antrean dan penggabungan daftar —
bagian yang rumit dan punya riwayat bug — kini terjaga.


## Linimasa pesanan di halaman cek pesanan — SELESAI (28 Desember 2026)

Halaman `/cek-pesanan` dulu hanya menampilkan status terkini. Sekarang di
bawahnya ada "Riwayat Pesanan": tiap perpindahan status, kapan, dan siapa
yang memicunya.

### Penyaringan dilakukan di server, bukan di template

Ini keputusan utamanya. `order_events` adalah **jejak audit internal**,
bukan data pelanggan:

- `note` berisi tulisan admin yang tidak ditujukan ke siapa pun di luar
  tim — alasan pembatalan apa adanya, catatan "susah dihubungi", dan
  sejenisnya. Catatan pesanan masuk pun memuat kalimat mentah dari form.
- `meta` berisi payload revisi.
- `actor_id` menunjuk staf tertentu.

`App\Services\Order\OrderTimeline` memetakan tiap peristiwa jadi tepat
empat kolom — `status`, `label`, `by`, `at` — dan tidak ada jalan lain
dari controller ke halaman. Yang tidak pernah ikut ke props tidak bisa
bocor lewat sumber halaman, betapa pun rapinya template ditulis. Ada test
yang menjaga keempat kolom itu, supaya kolom baru di `order_events` tidak
ikut terbawa ke halaman publik tanpa seseorang memutuskannya.

Nama petugas tidak pernah ikut: customer tidak mengenal siapa pun di tim,
dan menyebut nama staf di halaman publik memindahkan tanggung jawab tim
ke satu orang. Yang tampil "Anda", "Tim UndanganKu", atau "Otomatis".

### Yang tidak disembunyikan

Langkah mundur `in_review → in_progress` — putaran revisi — ikut
ditampilkan apa adanya. Menyembunyikannya membuat customer bertanya-tanya
kenapa tanggalnya meleset, padahal justru riwayat itu jawabannya.

### Dua hal yang ketahuan saat mengerjakannya

Relasi `Order::events()` membawa `->latest()` untuk papan admin, jadi
pengurutan maju harus didahului `reorder()`; tanpa itu urutan baru hanya
jadi kunci kedua di belakang `DESC`-nya. Dan transisi beruntun dalam satu
permintaan bisa punya `created_at` yang sama persis, jadi `id` dipakai
sebagai kunci kedua. Keduanya punya test sendiri.

`clientNote()` sengaja **tidak** dipakai di baris linimasa. Kalimat itu
adalah petunjuk untuk keadaan sekarang ("Silakan lengkapi data
undangan"), bukan keterangan peristiwa yang sudah lewat; memasangnya di
langkah lama akan menyuruh customer mengerjakan sesuatu yang sudah
selesai. Ia tetap di tempatnya, untuk status terkini saja.

### Verifikasi

Pesanan demo UK-DEMO1 punya 7 peristiwa, termasuk putaran revisi, tiga
transisi pada detik yang sama, dan catatan admin di semuanya. Respons
mentah Inertia diperiksa langsung: 1.307 byte, tanpa `note`, `meta`,
`actor_id`, maupun `from_status`, dan tanpa satu pun potongan catatan
yang tersimpan di basis data.


## Notifikasi admin saat pesanan masuk — SELESAI (28 Desember 2026)

Sampai sekarang pemberitahuan pesanan baru adalah pesan WhatsApp yang
dibawa pelanggan sendiri. Masalahnya: pesanan sudah tersimpan begitu
formulir dikirim, tapi WhatsApp-nya **belum tentu jadi dikirim** — tab
ditutup, berubah pikiran sejenak, aplikasinya tidak terpasang di
perangkat itu. Pesanan seperti itu tidak terlihat oleh siapa pun sampai
ada yang kebetulan membuka papan kanban.

Karena itu suratnya dikirim dari pembuatan pesanan, bukan dari alur
WhatsApp: yang menentukan adalah **formulir yang masuk**.

### Peristiwa sendiri, bukan menumpang OrderStatusChanged

`OrderPlaced` dibuat terpisah karena pesanan baru bukan perpindahan
status: tidak ada status sebelumnya. Menumpang `OrderStatusChanged`
berarti memaksa `from: null` ke sebuah peristiwa yang namanya berjanji
sebaliknya, dan membangunkan pendengar lain yang tidak ada urusannya.

Dipicu lewat `DB::afterCommit`, bukan di dalam transaksi: pendengarnya
berjalan di antrean, dan pekerja di proses lain belum bisa melihat baris
yang transaksinya belum selesai. Ada test untuk itu.

Pendengarnya `ShouldQueue`, jadi pelanggan tidak menunggu SMTP sebelum
diarahkan ke WhatsApp.

### Isi suratnya

Badan surat memakai catatan peristiwa pertama apa adanya — nama
panggilan mempelai, jenis acara, dan catatan bebas pelanggan. Yang dicari
admin saat membuka surat ini adalah **apa yang ditulis pelanggan**, bukan
ringkasan yang disusun ulang. Perhatikan bedanya dengan linimasa cek
pesanan: di sana catatan justru disaring habis, karena pembacanya
pelanggan. Pembaca yang berbeda, keputusan yang berlawanan.

Template admin juga diberi tiga baris baru: **nomor WhatsApp** (ikut di
semua pemberitahuan admin — apa pun kabarnya, langkah berikutnya hampir
selalu menghubungi orangnya), tema, dan alamat yang diminta.

### Dua cacat lama yang ikut diperbaiki

- **Badan surat multi-baris menyatu jadi satu paragraf.** Tidak ada
  `white-space: pre-line` di mana pun, jadi daftar catatan revisi yang
  disusun `SendOrderStatusNotifications` dengan `•` dan baris baru selama
  ini terbaca sebagai satu kalimat panjang. Sekarang benar untuk semua
  pemberitahuan.
- **Footer menyuruh admin "Lacak pesanan Anda".** Baris itu ditujukan ke
  pelanggan dan ikut terbawa ke surat admin, yang punya dashboard.
  `mail-layout` sekarang punya prop `tracking`, dan surat admin
  mematikannya. Surat pelanggan tidak berubah.

### Verifikasi

Pesanan uji dibuat sungguhan, antrean dijalankan, dan surat di
`laravel.log` dibaca: subjek `[UndanganKu] Pesanan baru UK-NWMET — Uji
Notifikasi`, catatan dua baris pelanggan tampil utuh sebagai dua baris,
nomor WhatsApp, tema, alamat yang diminta dan tanggal acara semuanya
ada, dan tidak ada baris pelacakan. Surat pelanggan diperiksa di saat
yang sama dan baris pelacakannya masih ada.

### Yang tidak dikerjakan

`MAIL_MAILER` masih `log`, jadi seperti semua surat lain di proyek ini,
pemberitahuan ini belum pernah benar-benar terkirim lewat SMTP. Dan
pemberitahuan ini butuh pekerja antrean hidup di server.


## Fase 4.5 — Analitik untuk customer — SELESAI (28 Desember 2026)

Blok "Undangan Anda" di `/cek-pesanan`, muncul hanya setelah undangan
terbit.

### Di halaman cek pesanan, bukan tautan ajaib baru

Pilihan yang menentukan sisanya. Menambah jenis magic link ketiga berarti
satu tautan lagi yang harus diterbitkan, dikirim, dicabut, diperpanjang
dan dijelaskan — padahal customer sudah punya kunci permanen yang tidak
bisa hilang: kode pesanan dan nomornya sendiri. Halaman itu juga yang
sudah mereka buka untuk melihat status.

Konsekuensinya: **angka boleh, daftar tamu tidak.** Halaman ini dijaga
kode pesanan — pendek dan bisa ditebak — bersama nomor telepon, bukan
token rahasia. Jadi yang ditampilkan hanya agregat; siapa yang membuka
dan siapa yang belum tetap di dashboard admin. Ada test yang memastikan
tidak ada nama tamu yang bocor ke halaman ini.

### Hanya setelah terbit

Sebelum itu semua angkanya nol, dan deretan nol membuat customer mengira
ada yang rusak padahal undangannya memang belum dibagikan.

### Angka yang dipilih

Yang paling berguna adalah **belum membuka** — satu-satunya angka di
halaman ini yang masih bisa ditindaklanjuti. Sisanya: sudah membuka dari
total diundang, total kunjungan seumur hidup, menyatakan hadir beserta
jumlah orangnya, ucapan, lalu pecahan tidak hadir / masih ragu / belum
menjawab.

Dua kehalusan yang gampang salah:

- **Total kunjungan diambil dari `invitations.view_count`, bukan dari
  jumlah baris `invitation_visits`.** Barisnya dipangkas setelah 90 hari,
  penghitungnya tidak — mengambil dari tabel akan membuat angka seumur
  hidup menyusut sendiri.
- **"Belum menjawab" dihitung dari tamu yang tidak punya balasan, bukan
  dari pengurangan.** Balasan bisa datang dari nama yang diketik sendiri
  dan tidak ada di daftar tamu, jadi `diundang − balasan` bisa minus.

Perangkat dan referrer sengaja tidak ditampilkan: keduanya tersimpan,
tapi tidak ada tindakan yang bisa diambil customer dari keduanya.

### Grafik harian dan soal zona waktu

Empat belas hari kunjungan, termasuk hari-hari nol — melewati hari sepi
akan memampatkan grafik dan memberi kesan ramai merata. Tinggi batang
diukur terhadap hari tersibuk, supaya undangan 20 tamu dan 500 tamu
sama-sama terbaca bentuknya.

Yang penting: **dikelompokkan menurut tanggal WIB, bukan UTC.** Aplikasi
berjalan di UTC, dan undangan paling sering dibuka malam hari — setelah
17.00 WIB itu sudah tanggal berikutnya menurut jam server, jadi
pengelompokan apa adanya akan menaruh justru jam-jam tersibuk di hari
yang salah. Ditambahkan `undanganku.display_timezone` untuk ini.

Zona waktunya **diikat sebagai parameter kueri**, tidak disisipkan ke
teks SQL. Nilainya memang datang dari konfigurasi, tapi konfigurasi bukan
alasan membangun kueri dengan sambungan teks.

### Satu jebakan yang ketahuan lewat test

Test pertama untuk pengelompokan zona waktu **lulus tanpa menguji apa
pun**. Carbon berzona WIB disimpan jam dindingnya apa adanya oleh driver:
`23.00 WIB` masuk ke basis data sebagai `23.00 UTC`, bukan `16.00 UTC`.
Jadi barisnya tidak pernah menyeberang tanggal, dan test-nya hijau karena
alasan yang salah. Versi sekarang membangun waktunya dalam UTC dan
menegaskan lebih dulu bahwa tanggal UTC dan tanggal WIB-nya memang
berbeda, baru memeriksa di hari mana kunjungannya jatuh.

Kode produksi tidak terkena: `RecordInvitationVisit` membiarkan Eloquent
mengisi `created_at` dengan `now()` di UTC.


## Fase 4.6 — Buku ucapan PDF — SELESAI (28 Desember 2026)

Ucapan yang masuk dirangkum jadi berkas A5 untuk dicetak atau disimpan.
Bisa diunduh admin dari halaman tamu, dan customer sendiri dari
`/cek-pesanan`.

### Dompdf, bukan peramban tanpa kepala

Browsershot memberi tipografi yang lebih baik, tapi menuntut Node dan
Chrome hidup di server. Untuk berkas yang isinya teks, menukar satu
ketergantungan sistem sebesar itu demi tipografi bukan pertukaran yang
sepadan — apalagi selagi cerita penyebaran aplikasi ini belum
ditentukan. Konsekuensinya tata letak harus sederhana: dompdf tidak
mengenal flexbox, grid, atau properti logis.

### Hanya yang sudah disetujui

Bukan sekadar cerminan apa yang tampil di halaman undangan. Ucapan yang
belum dimoderasi bisa berisi apa saja, dan berkas ini dibuat untuk
dicetak dan disimpan — sesuatu yang tidak bisa ditarik kembali setelah
terkirim.

Urutannya kronologis, bukan `publicOrder()`. Di halaman undangan yang
terbaru ada di atas supaya tamu melihat yang segar, dan yang dipaku naik
lebih tinggi lagi; sebuah buku dibaca dari awal, dan ucapan yang dipaku
kehilangan artinya begitu lepas dari halamannya.

### Penjaga untuk customer: tanda tangan URL

Tautannya dibuat saat customer baru saja lolos kode dan nomor di
`/cek-pesanan`, dan berumur dua jam. Tidak ada kredensial baru yang
harus diterbitkan, disimpan atau dicabut, dan tautan yang terlanjur
tersalin ke mana-mana mati sendiri. Ini berbeda dari keputusan 4.5 yang
menolak menampilkan daftar tamu di halaman yang sama: ucapan yang sudah
disetujui memang sudah tampil terbuka di halaman undangan, sedangkan
siapa yang diundang dan siapa yang membuka tidak pernah publik.

### Emoji dibuang, dan itu disengaja

Dompdf hanya membawa DejaVu, yang tidak punya emoji. Titik kode di luar
BMP **tidak** keluar sebagai kotak kosong yang sopan — pasangan
surrogate-nya tergambar sebagai dua glif sampah (`Øß`) di tengah
kalimat. Ucapan pernikahan penuh emoji, jadi ini bukan kasus pinggiran.
Di buku yang dicetak, hilang lebih baik daripada jadi coretan. Aksen dan
tanda baca yang ada di font tetap utuh.

Ketahuan hanya karena PDF-nya benar-benar dibuka dan dibaca isinya; test
`%PDF-` lulus dengan tenang sepanjang waktu.

### Dua cacat tata letak yang hanya kelihatan saat dilihat

- Footer berjalan (`position: fixed`) ikut tercetak di **sampul**.
  Dompdf mengulang elemen fixed di semua halaman tanpa peduli letaknya
  di DOM, jadi footernya dihapus saja.
- Judul 26pt patah dengan "&" menggantung sendirian di ujung baris: A5
  dikurangi margin hanya menyisakan 108mm. Turun ke 20pt dengan
  `line-height` 1.25 — `line-height` 1.55 milik teks isi membuat dua
  baris judul terlihat seperti dua judul terpisah.

### Catatan ukuran

Berkasnya ~500 KB apa pun jumlah ucapannya: hampir seluruhnya font
DejaVu yang ditanam dompdf. Wajar untuk unduhan sesekali, tapi jangan
dikirim sebagai lampiran email tanpa dipikir ulang.


## Fase 4.7 — Perpanjangan masa aktif — SELESAI (28 Desember 2026)

Admin memperpanjang masa aktif dari halaman pesanan, dengan atau tanpa
uang. Customer melihat sisa masa aktifnya di `/cek-pesanan`.

### Dari kapan hari-hari baru dihitung

Keputusan terpenting di sub-fase ini, dan yang paling mudah salah.
Aturannya: **dari masa aktif yang masih berjalan, tapi dari hari ini
kalau sudah telanjur mati.**

Menjumlahkan begitu saja ke `expires_at` lama terlihat benar sampai
pelanggan terlambat. Yang terlambat sebulan lalu membayar 30 hari akan
mendapat undangan yang tetap mati — uangnya habis untuk waktu yang sudah
lewat. Sebaliknya, memakai hari ini untuk undangan yang masih hidup akan
memotong sisa yang sudah dibayar. Keduanya salah, dan hanya aturan
`max(sekarang, expires_at)` yang benar di dua keadaan itu.

Dialog admin menghitung ulang aturan yang sama di peramban dan
menampilkan tanggal hasilnya **sebelum** disimpan, beserta alasannya
("dihitung dari hari ini karena masa aktifnya sudah lewat"). Angka yang
mengejutkan lebih baik ditemukan sebelum tombol ditekan.

### Riwayat, bukan sekadar menimpa tanggal

Tabel `invitation_extensions` menyimpan keadaan sebelum dan sesudah tiap
perpanjangan, berapa hari, siapa yang melakukannya, dan catatan bayar
mana yang menyertainya. Begitu `expires_at` ditimpa tanpa jejak, tidak
ada lagi cara menjawab "saya bayar untuk setahun, kenapa mati bulan
depan?".

Pembayarannya **opsional**: perpanjangan karena itikad baik — permintaan
maaf atas gangguan — tetap harus tercatat sebagai perpanjangan walau
tidak ada uang masuk. Tapi kalau ada, keduanya masuk dalam satu
transaksi: catatan bayar tanpa perpanjangan berarti pelanggan membayar
dan undangannya tetap mati, dan perpanjangan tanpa catatan bayar
menghapus jejak uangnya.

Logika penyimpanan bukti transfer dipindah ke `Services\Order\RecordPayment`
supaya aturan disk privatnya hanya ada di satu tempat, sekarang dipakai
dua pemanggil.

### `expiresInDays()` ternyata terbalik

Metode yang sudah ada menghitung selisih **dari** tanggal mati **ke**
sekarang, jadi undangan yang masih hidup dua belas hari lagi melaporkan
`-12`, dan yang sudah mati tiga hari melaporkan `+3` — kebalikan dari
yang dijanjikan namanya. Ketahuan saat test pertama yang memakainya
gagal.

Aman diperbaiki: grep memastikan metode itu belum pernah dipakai siapa
pun. Sekarang positif berarti sisa, negatif berarti sudah lewat, dan
dibulatkan ke atas — sisa 11,9 hari dibaca orang sebagai 12, dan sisa
setengah hari sebagai 1, bukan 0 yang terbaca "habis hari ini" padahal
undangannya masih bisa dibuka.

### Policy: admin, bukan editor

Memperpanjang menggeser tanggal mati undangan dan biasanya menyentuh
uang — sekelas menerbitkan, bukan menyunting. Ada test yang memastikan
editor ditolak.

### Sisi customer

Masa aktif ditunjukkan di `/cek-pesanan` **sebelum** habis. Halaman 410
yang sudah ada memang mengajak menghubungi WhatsApp, tapi saat itu tamu
sudah telanjur menemuinya — dan itu kerugian yang paling mahal bagi
customer.


## Fase 4.8 — Custom domain — SELESAI TANPA TLS (28 Desember 2026)

Undangan bisa dilayani di domain pelanggan sendiri, setelah kepemilikan
domain dibuktikan lewat record TXT.

### Yang sengaja TIDAK dikerjakan

**Penerbitan sertifikat TLS dan ke mana pelanggan mengarahkan DNS-nya.**
Keduanya bergantung pada keputusan penyebaran yang belum diambil — tidak
ada server, jadi tidak ada alamat untuk di-`A`/`CNAME`-kan dan tidak ada
tempat memasang ACME. Yang sudah ada **berjalan**, tapi hanya di HTTP
sampai bagian itu dikerjakan.

Karena itu skema tautan keluar mengikuti `APP_URL`, tidak dipatok
`https`. Memaksa https akan menghasilkan tautan mati di pemasangan mana
pun yang belum punya sertifikat.

### Penjaga terpenting: host aplikasi tidak bisa diklaim

Tanpa ini, menambahkan `undanganku.test` sebagai domain kustom akan
membuat pencocokan Host membelokkan **seluruh situs** — etalase,
dashboard admin, semuanya — ke satu undangan. `HostNormalizer::reserved()`
menolak host aplikasi beserta subdomainnya, dan tidak tertipu akhiran
yang kebetulan mirip (`bukanundanganku.test` bukan subdomain).

### Domain kustom hanya menyajikan undangannya

Daftar putih: `/` dan `u/*`. Yang kedua adalah endpoint yang dipakai
halaman undangan sendiri (RSVP, ucapan, hadiah, kalender) — tanpanya
undangan di domain kustom tampil tapi tidak bisa dipakai.

Yang dicegah bukan sekadar kerapian. Kalau seluruh aplikasi ikut
disajikan di host pelanggan, cookie sesi admin tersebar ke domain milik
orang lain, dan **tiap domain pelanggan menjadi halaman masuk yang
terlihat sah untuk memancing kredensial**. Slug undangan lain juga ikut
ditutup: domain yang dibayar satu pasangan tidak menyajikan undangan
pasangan lain.

### Normalisasi host

Yang ditempel admin jarang berupa nama host bersih — URL penuh dari
address bar, titik di ujung, port yang ikut tersalin, huruf besar.
Dibereskan di satu tempat supaya pencocokan Host membandingkan dua
bentuk yang sama. Nama berhuruf non-ASCII diubah ke punycode: header
Host dari peramban selalu dalam bentuk itu, jadi menyimpan bentuk
unicode membuat pencocokannya tidak pernah kena.

### Verifikasi tidak pernah mencabut dirinya sendiri

Kegagalan DNS hanya memperbarui `last_checked_at`, tidak menghapus
`verified_at`. Resolver bisa meleset sesaat, dan mematikan undangan
pelanggan karena satu kueri gagal jauh lebih merugikan daripada
membiarkan domain yang recordnya sudah dihapus tetap hidup sampai ada
yang memeriksanya.

Token dibuat ulang setiap host diganti: token lama sudah pernah ditulis
di DNS domain sebelumnya, dan memakainya ulang berarti pemilik domain
lama ikut bisa memverifikasi domain yang baru.

### Dua temuan saat mengerjakan

- **`og:url` menunjuk halaman mati.** `RenderContext::canonicalUrl()`
  memakai `url('/'.$slug)`, yang di domain kustom menghasilkan
  `https://ayu-rizky.com/sage-arch` — jalur yang justru ditutup daftar
  putih di atas. Setiap pratinjau yang dibagikan tamu akan menunjuk 404.
  Ketahuan dari keluaran test yang gagal karena sebab lain.
- **Tautan keluar masih memakai host aplikasi.** Tiga tempat lain
  membangun URL publik undangan (tautan personal tamu, pesan customer,
  pengingat terjadwal). Kalau yang masuk dicocokkan lewat domain kustom
  tapi yang keluar tidak, pelanggan membayar alamat yang tidak pernah
  ditautkan siapa pun. Disatukan jadi `Invitation::publicUrl()`.
  `invitationUrl()` dipanggil sekali per tamu, jadi hasilnya dihafal per
  instance dan `invitation.domain` ikut di-eager-load — tanpa itu daftar
  tamu memicu satu kueri domain per baris.

### Diverifikasi sungguhan

Resolver diuji terhadap DNS nyata (`google.com` mengembalikan 14 record
TXT), dan jalur gagalnya dijalankan dari panel admin terhadap domain
yang memang tidak punya record. Pencocokan Host diuji lewat HTTP
sungguhan dengan header `Host` dipalsukan: akar 200, `/masuk` `/tema`
`/cek-pesanan` dan slug undangan lain semuanya 404, `u/*` 200, dan host
aplikasi tidak terpengaruh.

Jalur sukses verifikasi hanya tertutup test dengan resolver palsu —
tidak ada domain yang bisa saya pasangi record TXT sungguhan.


## Dua opsi tema yang tidak tersambung — SELESAI (29 Desember 2026)

`wishes.per_page` dan `gift.show_address` sudah lama ada di
`OptionSchema`, jadi keduanya muncul di panel opsi theme builder dan
bisa diubah — tapi tidak ada satu pun yang membacanya. Admin mengubah,
menyimpan, lalu tidak terjadi apa-apa. Dari 56 opsi, 54 bekerja.

Default keduanya (`per_page: 10`, `show_address: true`) kebetulan sama
dengan perilaku yang dipatok di kode, jadi menyambungkannya tidak
mengubah apa pun untuk undangan yang sudah ada.

### Kenapa butuh `SectionOptions`

Kedua opsi ini dipakai di endpoint JSON (`/u/{slug}/ucapan` dan
`/u/{slug}/hadiah`), yang tidak membangun `RenderContext` — terlalu
berat untuk permintaan yang hanya mengembalikan data. Tanpa tempat
bersama, kedua sisi akan punya penggabungan opsinya sendiri dan
pelan-pelan tidak sepakat: halaman memakai satu nilai, endpointnya
memakai nilai lain. `ThemeResolver::mergeOptions()` sekarang
mendelegasikan ke sana, jadi definisinya tinggal satu.

`for()` menerima config pengganti karena pratinjau builder merender draf
yang belum tersimpan — `resolvedConfig()` bukan yang dipakai di sana.

### `show_address` membuang hadiahnya, bukan mengosongkan kolomnya

Kolom `address` hanya terisi pada hadiah bertipe `address`; tipe `bank`
dan `ewallet` selalu null. Mengosongkan kolomnya akan menyisakan kartu
"Alamat" tanpa isi di modal hadiah — lebih buruk daripada tidak muncul
sama sekali. Jadi yang disaring barisnya.

Disaring di server, bukan di klien: alamat rumah pengantin adalah data
pribadi, dan menyembunyikannya dengan CSS berarti tetap terkirim ke
siapa pun yang membuka endpoint itu langsung.

### Satu ketidaksesuaian yang ikut ketahuan

`RenderContextFactory` mematok `->limit(10)` untuk halaman pertama yang
dirender server, sementara endpointnya memakai `per_page`. Tema yang
menyetel 25 akan menampilkan 10 ucapan, lalu melompat ke 25 begitu tamu
menekan "muat lagi". Sekarang keduanya memanggil
`SectionOptions::wishesPerPage()` yang sama.

Nilainya dijepit 5–50 di sana, sesuai batas yang sudah tertulis di
`OptionSchema`. Angkanya datang dari jsonb yang bisa disunting tangan
atau tertinggal dari versi tema lama; tanpa jepitan, satu angka nyasar
membuat endpoint mengirim seluruh ucapan sekaligus.

### Diverifikasi di peramban

Dengan 30 ucapan dan kedua opsi diubah seperti yang ditulis builder:
halaman pertama yang dirender server dan endpointnya sama-sama 25,
hadiah yang terkirim tinggal `bank`, dan string alamatnya tidak ada di
mana pun dalam JSON. Modal hadiahnya hanya berisi kartu BCA — tidak ada
kartu kosong.


## Audit aksesibilitas — SELESAI (29 Desember 2026)

Poin 3 definisi selesai ("tidak ada pelanggaran aksesibilitas level
serious/critical") belum pernah benar-benar dijalankan di fase mana pun.
Sekarang sudah: `npm run test:a11y` menjalankan axe-core 4.14 atas 13
halaman lewat Playwright, dan keluar dengan kode 1 bila masih ada
pelanggaran serious/critical, supaya bisa dipakai sebagai gerbang dan
bukan sekadar laporan. Tambahkan `--semua` untuk ikut memeriksa halaman
admin; skripnya masuk sendiri memakai kredensial seeder.

Hasil akhir: **13 halaman bersih di semua tingkat**, bukan hanya
serious/critical.

### Temuan terpenting: validator kontras mengukur ke warna yang tidak pernah dirender

Latar halaman undangan bukan token `bg`. Stylesheet menurunkannya:

    --uk-bg-page: color-mix(in srgb, var(--uk-color-bg) 90%, var(--uk-color-text));

Validator publish memeriksa "teks di atas latar halaman" terhadap `bg`,
jadi setiap angkanya sedikit lebih optimistis daripada halaman
sungguhan. Pada sage-arch selisihnya menentukan: teks redup 5,21:1
terhadap `bg` — lulus — tapi hanya 4,35:1 di tempat ia benar-benar
dipakai. Validator meluluskannya selama ini; axe-core menangkapnya dalam
sekali jalan. Inilah alasan poin 3 ada di definisi selesai.

`Contrast::mix()` sekarang meniru `color-mix(in srgb, ...)` di PHP, dan
ketiga aturan "latar halaman" diukur ke warna turunan itu. Aturan
pemblokir tidak berubah perilakunya: `text` tetap 11:1 ke atas di semua
tema bawaan, jadi tidak ada tema yang mendadak gagal publish.

Ikut ditambahkan: pasangan `accent` terhadap latar halaman, yang tidak
pernah diperiksa sama sekali padahal accent dipakai sebagai warna teks
di belasan tempat (kutipan, sumber ayat, tautan Instagram, tautan
footer). Peringatan, bukan penghalang, dengan alasan yang sama seperti
`muted`.

**Akibatnya dua dari tiga tema bawaan kini membawa peringatan yang
jujur**, dan keduanya nyata:

| Tema | muted / latar | accent / latar |
|---|---|---|
| sage-arch | 4,35:1 | 1,89:1 |
| ivory-minimal | 3,82:1 | 1,98:1 |
| gold-luxe | 5,91:1 | 8,91:1 |

Paletnya sengaja tidak diubah — itu keputusan desain, bukan perbaikan
teknis. Yang diperbaiki adalah tempat warna itu benar-benar jatuh di
bawah ambang pada teks yang dirender.

### Yang diperbaiki

| Temuan | Halaman | Perbaikan |
|---|---|---|
| `color-contrast` 4,32:1 dan 1,87:1 | Undangan, footer | Kredit footer memakai `--uk-color-text`, bukan muted/accent |
| `link-in-text-block` | Undangan, footer | Tautan digarisbawahi (WCAG 1.4.1) |
| `scrollable-region-focusable` | Undangan, ucapan | `tabindex="0"`, `role="region"`, label, dan gaya fokus |
| `color-contrast` 2,39:1 | Beranda, detail tema | Teks pratinjau `neutral-400` → `neutral-600` |
| `color-contrast` 2,70:1 | Paket | Fitur tak termasuk `neutral-400` → `neutral-600` |
| `color-contrast` 3,81:1 | Daftar tema | `opacity-70` dilepas dari angka hitung |
| `landmark-one-main`, `region` | Undangan, masuk | Isi dibungkus `<main>` |
| `heading-order` | Daftar tema | `ThemeCard` dapat prop `titleLevel` |

Catatan pada daerah gulir ucapan: tanpa `tabindex` pengguna papan ketik
tidak bisa menggulirnya sama sekali — isinya terpotong di `max_height`
dan tidak ada cara mencapai sisanya tanpa tetikus. Atributnya hanya
dipasang saat daerahnya memang menggulir; kalau `max_height` bernilai
`none` tidak ada yang tersembunyi dan tab stop tambahan justru
menghalangi. Diverifikasi sungguhan, bukan hanya lewat axe: fokus masuk
dengan papan ketik lalu panah bawah menggeser 90px.

`neutral-500` (#8a8073) tidak dipakai sebagai pengganti karena hanya
3,88:1 di atas putih; `neutral-600` (#6f665b) lulus di putih (5,63) dan
di krem (4,99).

### Yang belum tercakup

Portal customer dan pemindai check-in belum ikut diaudit: keduanya butuh
token dan PIN. Begitu pula keadaan-keadaan yang hanya muncul setelah
interaksi — dialog terbuka, galeri lightbox, formulir RSVP yang sudah
terisi. Poin 5 dan 6 (perangkat sungguhan dan alur ujung-ke-ujung oleh
orang yang bukan developer) tetap belum dikerjakan dan tidak digantikan
oleh audit ini.


## Persiapan deploy VPS — SELESAI (30 Desember 2026)

Target deploy ditetapkan: VPS Biznet Gio (Jakarta). Dokumen 15 sudah
memuat rencananya sejak fase perencanaan, tapi §11 menjanjikan skrip
provisioning ada di repo dan direktori `ops/` tidak pernah dibuat.
Sekarang ada: provision, deploy dengan rollback, Caddyfile, unit
systemd, contoh `.env` produksi.

### Sisa Fase 4.8 ikut selesai

4.8 ditutup "tanpa TLS" karena menerbitkan sertifikat per domain
pelanggan terlalu berat dengan Nginx + certbot. Dengan Caddy itu
bawaan: `on_demand_tls` menerbitkannya saat permintaan pertama masuk,
setelah bertanya ke `CaddyAskController`, yang hanya menjawab 200 untuk
domain yang `verified_at`-nya terisi. Jadi aturan kepemilikan lewat TXT
dari 4.8 justru menjadi penjaga penerbitan sertifikat.

Tanpa gerbang itu siapa pun bisa mengarahkan domainnya ke IP server dan
menghabiskan jatah penerbitan Let's Encrypt kami.

### Kerentanan dependensi yang ikut ketahuan

`composer audit` melaporkan 8 advisory di 5 paket, semuanya transitif
dan sudah ada sebelumnya — tidak terlihat karena `composer check` tidak
menjalankan audit. Dua di antaranya tepat mengenai yang sedang
disiapkan: `egulias/email-validator` (injeksi perintah SMTP) justru saat
email mau dinyalakan, dan `predis/predis` (respons bocor antar-permintaan
pada koneksi persisten) yang dipakai cache dan antrean. Kelimanya
diperbarui; tidak ada perubahan kode yang diperlukan dan semua test
tetap hijau.

### Belum dikerjakan

Servernya sendiri belum disentuh: saya tidak punya dan tidak meminta
akses SSH ke VPS itu. Semua skrip di `ops/` belum pernah dijalankan di
mesin sungguhan — baru diperiksa sintaksnya. Domain juga belum ada,
jadi TLS dan domain kustom belum bisa diuji ujung ke ujung.


## Retensi data — SELESAI (30 Desember 2026)

Dokumen 12 §10 menjanjikan `invitation_visits` dipangkas job harian
setelah 90 hari dan undangan terhapus dipermanenkan setelah 30 hari.
Tidak satu pun pernah dibuat: jadwal hanya berisi pengingat dan
cadangan, dan config `retention` tidak dibaca siapa pun. Baris kunjungan
— catatan siapa membuka undangan siapa — tersimpan selamanya.

Ditemukan lewat audit fitur, bukan lewat test. Tidak ada test yang bisa
menangkapnya: yang hilang adalah kode yang tidak pernah ada.

`undanganku:pangkas` menjalankan keduanya, terjadwal 03.30 WIB.
Penghapusan kunjungan dipecah per 1.000 baris supaya satu DELETE besar
tidak mengunci tabel yang juga dipakai pencatatan kunjungan.

Dua penahan yang sengaja dipasang:

- `view_count` tidak ikut dikurangi — itu total sepanjang masa yang
  dilihat customer, dan memangkas riwayat tidak membatalkan kunjungannya.
- Berkas yang masih dirujuk undangan lain tidak dihapus. Data demo
  memakai berkas bersama di bawah `demo/`; tanpa penahan ini, membuang
  satu undangan akan mengosongkan galeri undangan lain, dan itu tidak
  bisa dibatalkan.

`orders.invitation_id` memang SET NULL, bukan CASCADE, jadi catatan
pesanan tetap ada setelah undangannya dipermanenkan — sesuai dokumen 12
yang menyebut `order_events` permanen.

### Komentar yang keliru ikut diperbaiki

`InvitationAnalytics` menyebut baris kunjungan "dipangkas setelah 90
hari" sebagai alasan memakai `view_count`. Alasannya benar, tapi
pemangkasannya belum ada — komentar itu ditulis dari dokumen 12, bukan
dari kode. Sekarang menyebut nama perintahnya.

### Belum dikerjakan

Baris ketiga tabel §10, media undangan kedaluwarsa ke penyimpanan dingin
setelah 180 hari, masih belum ada: belum ada penyimpanan dingin untuk
dituju. `retention.cold_storage_days` karena itu tetap tidak terbaca.


## Jembatan pesanan → undangan — SELESAI (30 Desember 2026)

Ditemukan saat menjalankan alur ujung-ke-ujung di peramban: tidak ada
satu pun tempat di `app/` yang membuat `Invitation`. Satu-satunya
pembuatnya `DemoInvitationSeeder`. Pesanan sungguhan bisa masuk,
dibayar, pindah ke "Menunggu data" — lalu mentok. Kodenya sendiri sudah
tahu keadaan ini ada dan tidak punya jawabannya:

    abort_if($invitation === null, 404, 'Pesanan ini belum punya undangan.');

Semua yang teruji di hilirnya selama ini hanya berjalan di atas tiga
undangan demo bawaan seeder. 761 test tidak menangkapnya, karena yang
hilang adalah kode yang tidak pernah ada.

### Data intake yang hilang

Jenis acara dan nama panggilan mempelai hanya ikut sebagai teks bebas di
catatan pesanan pertama, padahal `invitations.event_type_id` NOT NULL.
Jadi pesanan tidak menyimpan hal yang dibutuhkan undangan. Ditambahkan
`event_type_id`, `party_a_nickname`, `party_b_nickname` ke `orders`,
nullable — pesanan lama memang tidak pernah menyimpannya dan tidak ada
sumber jujur untuk mengisinya surut.

### Bug kedua yang ikut ketahuan

`Theme::publishedVersion()` memakai `->published()->latestOfMany('version')`,
yang mengambil MAX(version) dari SELURUH versi lalu baru menyaring
statusnya. Akibatnya tema yang sedang digarap draf v2 kehilangan versi
terbitnya sama sekali: hilang dari daftar tema di editor undangan, dan
tidak bisa dipakai undangan baru — padahal v1-nya masih terbit dan
dipakai tamu.

Dua dari tiga tema bawaan terkena. Batasannya sekarang masuk ke dalam
subquery agregat lewat `ofMany()`. Ada test regresinya: mulai menggarap
versi berikutnya tidak boleh menarik tema itu dari peredaran.

### Yang sengaja tidak dilakukan

Undangan lahir sebagai **draf** dengan `expires_at` kosong. Masa aktif
yang dibayar pelanggan mulai berjalan saat tamu bisa membuka, bukan saat
admin mulai menyusun. Menerbitkan tetap keputusan terpisah.

## Kategori tamu yang tidak pernah bisa lahir

Ditemukan saat menguji impor tamu langsung di peramban: kolom kategori
di berkas impor hanya cocok dengan kategori yang **sudah ada**, dan
nama yang belum terdaftar dibuang tanpa sepatah kata. Dari enam baris
uji, empat kehilangan kategorinya sementara layar melaporkan "6 tamu
ditambahkan".

Yang membuatnya bukan sekadar pesan yang kurang: **tidak ada rute,
layar, atau perintah apa pun yang membuat `GuestCategory`.** Satu-satunya
tempat kategori pernah dibuat adalah seeder demo. Jadi untuk setiap
pelanggan sungguhan, kolom kategori yang dijanjikan di layar impor,
dropdown "Kategori untuk semua baris", dan penyaring Kategori di daftar
tamu sama-sama tidak akan pernah terisi — tiga bagian antarmuka yang
tampak bekerja tetapi mustahil dipakai.

Sekarang impor membuat kategori yang belum ada, mencocokkan yang sudah
ada tanpa peduli huruf besar-kecilnya ("Keluarga", "keluarga" dan
"KELUARGA" jadi satu, bukan tiga kembaran yang tak bisa digabung lagi),
memotong nama di 60 karakter sesuai kolomnya, dan menyebutkan apa yang
baru dibuat di layar hasil impor. Pilihan admin di dropdown tetap
mendahului kolom berkas.

Catatannya ditaruh di `GuestImportStatus.vue`, bukan di flash controller:
halaman tamu dan portal sama-sama merender komponen itu dan tidak satu
pun membaca flash — suntingan di controller tidak akan pernah terlihat.

## Halaman tamu yang 500 untuk setiap undangan sungguhan

Ditemukan saat menguji penguncian fitur paket: untuk mengujinya satu
undangan demo harus dilepas dari status demonya, dan begitu dilepas,
halaman tamunya langsung 500.

Penyebabnya satu baris di `ShowInvitationController`:

```php
RecordInvitationVisit::for($invitation, ...)->dispatch();
```

`::for()` mengembalikan instance, lalu `->dispatch()` memanggil
`Dispatchable::dispatch()` yang **statis**. PHP menjalankannya tanpa
satu pun argumen, jadi yang terjadi adalah pembuatan job kedua dengan
konstruktor kosong — `ArgumentCountError`, dan tamu menerima 500.

Cabang itu dijaga `if (! $invitation->is_demo)`, sementara ketiga
undangan di data demo bertanda demo. Jadi jalur ini tidak pernah
dijalani siapa pun: tidak saat pengembangan, tidak saat end-to-end
testing, dan tidak oleh satu test pun — test analitik membuat baris
`InvitationVisit` langsung lewat factory, bukan lewat halaman.

Sekarang `dispatch()` dipanggil sebagai fungsi. Ada tiga test yang
menjalani cabang non-demo itu dari halamannya, bukan dari factory.

## Tiga fitur paket yang dijual tapi tidak dikunci

`video`, `custom_music`, dan `remove_watermark` ada di jsonb `features`
tiap paket dan tampil di halaman harga dengan centang per paket, tetapi
tidak ada satu baris kode pun yang membacanya — `Package::hasFeature()`
sendiri tidak pernah dipanggil dari mana-mana. Paket Basic mendapatkan
ketiganya begitu temanya mengaktifkannya.

### Di mana dikunci

Semuanya di `ThemeResolver::apply()`, satu-satunya tempat yang dilewati
seluruh render: halaman tamu, pratinjau admin, dan pratinjau builder.
Menguncinya di editor saja tidak cukup — tema dipakai bersama lintas
paket, jadi satu suntingan tema membagikan fitur berbayar ke semua
pemakainya sekaligus.

- **video** dan **custom_music** jadi section yang dilewati dengan
  alasan `package_locked`. Diperiksa sebelum syarat data, supaya admin
  tidak disuruh mengunggah video untuk section yang memang tidak dibeli.
- **remove_watermark** bukan section melainkan opsi `footer.show_brand`,
  jadi tidak bisa dilewati: yang dimatikan tema dinyalakan kembali. Dan
  karena kredit juga bisa dihapus dengan membuang section footer dari
  tema, satu footer dipasang kalau tidak ada yang lolos.

Di portal, langkah Musik hilang dari wizard untuk paket tanpa
`custom_music`, penyebut kemajuannya ikut menyusut jadi 7, dan
penyimpanan langkah itu ditolak server — bukan hanya disembunyikan dari
layar, karena tab lama masih memegang formulirnya.

### Yang sengaja dilepas

Undangan demo dan undangan tanpa pesanan. Contoh tema di etalase milik
platform, bukan pelanggan; menguncinya ke paket termurah membuat etalase
memamerkan sesuatu yang lebih miskin daripada yang dijual.

### Yang tidak dikunci

Unggahan lagu dari portal: endpoint medianya memang tidak pernah
menerima koleksi `music` — hanya cover, gallery, dan qris. Gerbang di
sana akan jadi pengaman yang tidak pernah berbunyi, jadi yang dipasang
adalah test yang gagal kalau koleksi musik suatu saat ditambahkan ke
daftar itu tanpa memikirkan paketnya.

Admin tetap boleh mengunggah lagu untuk paket mana pun. Yang menolak
adalah mesin render, dan editor undangan menyebutkan alasannya:
"Section 'music' tidak termasuk paket pesanan ini."

## Sisiran cabang yang tidak pernah dijalani

Setelah bug 500 di halaman tamu — yang lolos karena cabangnya hanya
berjalan untuk undangan non-demo — setiap cabang sejenis disisir.
Bukan dengan membacanya, tapi dengan memasang penanda di tiap cabang
lalu menjalankan seluruh test dan melihat penanda mana yang diam.
Penanda yang diam berarti cabangnya tidak pernah dijalani siapa pun.

Alat cakupan sungguhan (pcov/xdebug) tidak terpasang di mesin ini dan
memasangnya adalah perubahan di luar repositori, jadi penanda manual
yang dipakai. Hasilnya sama untuk daftar cabang sependek ini.

### Yang ternyata sehat

- Pratinjau builder tanpa data contoh — punya tampilan sendiri dan test.
- Undangan kedaluwarsa dan diarsipkan — 410 dengan halamannya sendiri.
- Empat jalur `undanganku:kirim-pengingat` — keempatnya dimasuki test,
  dan rekap H+1 benar-benar sampai ke tahap mengirim.
- Pola `::for(...)->dispatch()` yang menyebabkan bug 500 itu: dicari di
  seluruh aplikasi, tidak ada lagi. Sisanya pemanggilan statis berargumen.

### Yang diam

**Rute demo yang menolak undangan pelanggan.** `themes.demo_slug`
menunjuk slug undangan, dan tidak ada apa pun yang mencegahnya menunjuk
slug milik pelanggan — salah ketik admin, atau pelanggan yang kebetulan
memilih alamat yang sama. Rute `/demo/{slug}` tidak dijaga tamu: siapa
pun boleh membukanya tanpa token. Penjaganya ternyata **bekerja** (404,
tanpa membocorkan nama siapa pun), tapi belum pernah dijalani satu test
pun. Sekarang ada empat.

**`Invitation::isLive()`.** Nol rujukan di seluruh repositori, termasuk
test. Dihapus. Logikanya sudah ada di `InvitationLocator` dalam bentuk
yang benar-benar dipakai; menyimpan salinan kedua yang tidak pernah
dijalankan hanya menunggu keduanya berselisih.

### Satu komentar yang berbohong

Docblock `expiresInDays()` menyatakan "metode ini belum pernah dipakai".
Itu benar saat ditulis; sekarang halaman cek pesanan dan detail pesanan
admin membacanya sebagai `expires_in_days`. Komentarnya dikoreksi —
komentar yang tertinggal dari masa lalu lebih berbahaya daripada tidak
ada komentar, karena yang membacanya akan percaya.

## Pengukuran cakupan: 87,5%, dan satu kuota yang hiasan

Sisiran sebelumnya memakai penanda manual atas cabang yang *dicurigai*.
Itu bukan pengukuran. Dengan izin pemilik, `pcov` dipasang di mesin
pengembangan (`pecl install pcov`, butuh `CFLAGS=-I/opt/homebrew/include`
karena PHP Homebrew tidak membawa header pcre2), lalu seluruh test
dijalankan dengan `--coverage`. Laporannya butuh memori lebih dari 128 MB
bawaan, jadi `php -d memory_limit=6G vendor/bin/pest --coverage`.

Hasilnya **87,5%** untuk seluruh `app/`.

### Yang benar-benar kosong

| Berkas | Cakupan | Kesimpulan |
|---|---|---|
| `Http/Controllers/Admin/OrderNotesController` | 0% | Dipakai, tanpa test. Sekarang lima. |
| `Enums/PromoType` | 0% | **Bug kuota**, di bawah. |
| `Services/Dns/DnsLookup` | 0% | Test memakai `FakeDnsLookup`. Yang asli sudah dijalani langsung saat menguji domain kustom. |
| `Console/Commands/ProcessMediaCommand` | 0% | Dijalankan: 7 media diproses, 1 gambar OG dibuat. Sehat. |
| `Console/Commands/GenerateDemoMediaCommand` | 0% | Perkakas data demo. |
| `Enums/GiftType`, `MediaCollection`, `MediaType`, `PersonRole` | 0% | Metodenya nol pemanggil: `needsAccountNumber`, `countsTowardPhotoQuota`, `needsVariants`. Mati, tapi tidak dihapus — lihat catatan. |

### Kuota promo yang tidak pernah berkurang

`PromoType::discountFor()` 0%, `PromoCode` 37,5%, padahal formulir
pemesanan publik punya field "Kode Promo (opsional)" dan `CreateOrder`
benar-benar memotong harga dengannya.

`isUsable()` dan `scopeUsable()` sama-sama menolak ketika
`used_count >= quota`. Tetapi **tidak ada satu baris pun di seluruh
aplikasi yang menaikkan `used_count`.** Dibuktikan langsung: kode promo
20% berkuota 1 dipakai tiga kali berturut-turut, ketiganya mendapat
potongan Rp 29.800, dan `used_count` tetap 0. Kuotanya hiasan.

Sekarang kuotanya diklaim sebelum dipotong, lewat satu UPDATE
bersyarat — bukan baca-lalu-tulis. Dua pemesan yang menekan tombol pada
detik yang sama sama-sama lolos `isUsable()`, dan `increment()` biasa
akan meloloskan keduanya pada kode berkuota satu; di sini yang kedua
mendapat nol baris terpengaruh lalu memesan tanpa potongan.

Aritmetikanya sendiri ternyata benar dan terjepit di [0, harga] — tidak
ada total negatif sekalipun potongan tetapnya melebihi harga paket. Ada
sebelas test sekarang, tiga di antaranya gagal kalau klaim kuotanya
dicabut.

Parameter `$package` pada `resolvePromo()` tidak pernah dipakai —
`promo_codes` tidak punya kolom paket. Dihapus; bisa kembali saat promo
per-paket benar-benar ada.

### Yang sengaja tidak dihapus

Empat metode enum nol pemanggil. Berbeda dari `isLive()` yang menyalin
logika hidup, keempatnya mendeskripsikan sifat yang memang benar
(`MediaType::Audio` memang tidak butuh varian gambar). Yang mengganggu
adalah `countsTowardPhotoQuota()`: dua controller menghitung kuota foto
dengan `$collection !== MediaCollection::Gallery` yang ditulis tangan,
bukan dengan metode ini. Dua sumber untuk satu aturan. Menyatukannya
mengubah perilaku kuota, jadi itu keputusan pemilik, bukan pembersihan.

## Kuota foto: satu aturan, bukan tiga

Pengukuran cakupan menemukan `MediaCollection::countsTowardPhotoQuota()`
nol pemanggil. Setelah diperiksa, ternyata bukan sekadar metode
menganggur — tiga sumber mengatakan tiga hal berbeda:

| Sumber | Yang dikatakan |
|---|---|
| `countsTowardPhotoQuota()`, tak pernah dipanggil | Sampul **dan** galeri dihitung |
| Dua controller unggahan, kode yang hidup | Hanya galeri |
| Halaman harga yang dibaca pembeli | "Maksimal 6 foto", tanpa kata galeri |

Pesan penolakannya pun berbeda: admin menulis "maksimal 6 foto",
portal menulis "maksimal 6 foto galeri".

Jadi pembeli Basic membaca "Maksimal 6 foto" lalu sebenarnya mendapat
enam foto galeri **plus** satu sampul — tujuh gambar. Perbedaan yang
tidak merugikan siapa pun, tapi tetap janji yang tidak akurat, dan enum
yang bertentangan itu bom waktu: pemanggil pertamanya kelak akan
menghitung kuota berbeda dari dua controller yang sudah ada.

Keputusan pemiliknya: **galeri saja, kalimatnya yang diperjelas.**
Pelanggan tidak kehilangan apa pun.

- Enum dikoreksi jadi galeri saja, dengan alasannya tertulis: sampul
  bagian dari susunan tema, bukan jatah yang bisa dibelanjakan, karena
  setiap undangan punya tepat satu.
- Kedua controller berhenti menuliskan `$collection !== Gallery` sendiri
  dan memanggil enum itu. Satu sumber aturan.
- Pesan penolakan keduanya kini sama persis, dan keduanya menyebut
  sisa jatah — sebelumnya hanya portal yang menyebutkannya.
- Halaman harga: kolom "Foto" jadi "Foto galeri". Detail tema:
  "Maksimal N foto galeri, di luar sampul".

Perilakunya sendiri tidak berubah sedikit pun — galeri tetap
satu-satunya yang dihitung. Yang berubah: aturannya sekarang tinggal di
satu tempat, dan yang dijanjikan sama dengan yang diberikan.

## Kontras tema: emas yang tidak terbaca, dan tema baru yang lahir cacat

Peringatan kontras sudah lama muncul di builder, tapi tidak pernah
ditelusuri sampai ujungnya. Setelah dilihat satu per satu:

### Yang diukur salah

Validator mengukur aksen terhadap **`bg_page`**, bukan `bg` mentah.
`bg_page` adalah campuran `bg` dengan `text` 90% — untuk sage-arch itu
`#E6E3DE`, jauh lebih gelap daripada `#FAF7F2`. Perhitungan pertama
memakai `bg` dan menyimpulkan `#8A6F1B` sudah cukup. Diuji ke
validatornya sendiri, warna itu hanya 3,75:1 dan tetap gagal.

Pelajarannya: memakai pemeriksa milik proyek, bukan rumus sendiri.

### Yang terdampak

| Tema | Aksen lama | Terdampak |
|---|---|---|
| sage-arch | `#C9A227` 1,89:1 | ya |
| ivory-minimal | `#C9A227` 1,98:1 | ya |
| gold-luxe | `#E3CE93` 10,5:1 | tidak, sudah bersih |

Aksen dipakai di dua puluh tempat: sepuluh hiasan yang tidak terikat
aturan kontras, sepuluh sebagai teks. Dari yang teks hanya satu kendali
sungguhan, tombol `.uk-btn--ghost`. Yang paling kelihatan dampaknya di
layar adalah **handle Instagram mempelai**, yang praktis tidak terbaca
di atas krem.

`muted` gagal terpisah dan tidak tersentuh aksen: 4,35:1 di sage-arch
dan 3,82:1 di ivory-minimal.

Sekarang `accent` `#7B6318` dan `muted` `#6B645D` di kedua tema terang.
`#7B6318` adalah emas paling terang yang mencapai 4,5:1 — lebih terang
sedikit saja sudah jatuh.

### Tema baru yang tidak akan pernah bisa diterbitkan

Temuan sampingan, dan lebih berat daripada yang dicari. `starterConfig()`
di `ThemeController` memberi tema baru `primary #8A9A5B`, yang membuat
teks tombol 3,06:1 — sebuah galat **pemblokir**, bukan peringatan. Jadi
setiap tema yang dibuat lewat tombol "Buat Tema" lahir dalam keadaan
tidak bisa diterbitkan, sampai adminnya menebak sendiri warna mana yang
salah. Tidak pernah ketahuan karena ketiga tema bawaan datang dari
seeder, bukan dari tombol itu. Komentar di seeder bahkan sudah
menjelaskan kenapa `#8A9A5B` diganti `#5F6C3C` di sana — perbaikannya
hanya tidak pernah sampai ke tombolnya.

Nilai cadangan di `TokenSchema` juga diperbaiki: cadangan yang gagal
kontras membuat token yang hilang diam-diam menurunkan keterbacaan,
bukan menjaganya.

### Margin tipis, dijaga test

4,51:1 dan 4,55:1 bukan angka yang nyaman, dan itu disengaja: menjaga
warna setua mungkin. Yang membuatnya aman adalah
`ThemeContrastTest` — setiap tema bawaan, tema yang baru dibuat, dan
setiap nilai cadangan harus lolos validator tanpa satu keluhan pun.
Diuji dengan mengembalikan aksen ke nilai yang gagal tipis: test jatuh.

### Yang tidak disentuh

`#C9A227` di `OgImageRenderer` adalah nama merek di atas foto yang
digelapkan — terang di atas gelap. Menggelapkannya justru merusak.
Aksen di sampul juga tidak terbantu: ia duduk di atas foto pelanggan
yang berbeda-beda, bukan latar tema, jadi tidak bisa diandalkan dengan
nilai mana pun. Itu persoalan desain tersendiri.


## Halaman paket: tier yang tidak pernah bisa disetel

Ditemukan dari pertanyaan yang kedengarannya sepele: saat membuat tema baru
ada pilihan tier, tapi tidak ada pengaturan tiernya di mana pun.

Dropdown "Tier" di form tema baru memang berfungsi — daftarnya datang dari
enum `ThemeTier`, divalidasi dengan `Rule::enum`, tersimpan di `themes.tier`.
Yang tidak ada adalah sisi satunya. Arti sebuah tier tinggal di
`packages.theme_tier`: paket tier X membuka tema tier <= X, lewat
`Package::allowsTheme` dan `ThemeTier::allows`. Dan satu-satunya yang pernah
mengisi kolom itu adalah `PackageSeeder`.

Jadi adminnya memilih tier untuk temanya, lalu tidak menemukan tempat mana
pun untuk mengatur tier itu membuka apa. Bukan kerusakan: dokumen 09 §10
sudah merancang `/admin/paket`, dokumen ini menaruhnya di luar cakupan Fase
1E, dan ia tidak pernah kembali.

### Yang dibangun

`PackageListController` (daftar) dan `PackageSettingsController`
(`store`/`update`), halaman `Admin/Packages/Index`, tautan di sidebar admin,
dan `PackageAdminTest` berisi 14 test. Dinamai `PackageSettingsController`
karena `Public\PackageController` sudah ada dan `routes/web.php` mengimpor
keduanya; repo ini tidak memakai alias `use ... as`.

Dropdown tier di halaman ini berbunyi "Premium (Basic, Premium)". Tanpa
kurungnya, "Premium" hanyalah sebuah kata — tidak ada di layar yang memberi
tahu bahwa paket Premium juga memuat tema Basic, dan aturan itu selebihnya
hanya hidup di `ThemeTier::allows`.

Penyuntingan lewat dialog, bukan form inline seperti bunyi dokumen 09 §10
(dokumennya sudah disesuaikan). Sebelas kolom yang bisa disunting, enam di
antaranya centang fitur; dijejalkan ke dalam sel tabel, tidak ada satu pun
yang masih terbaca di ponsel.

### Yang sengaja tidak bisa dilakukan dari sana

- **Menghapus paket.** `orders.package_id` menunjuk ke sini dan laporan
  pendapatan per paket membacanya, jadi paket yang tidak dijual lagi
  dinonaktifkan. Karena itu pula paket nonaktif tetap tampil di daftar,
  tidak seperti tema pensiun di §8: kalau ia ikut disembunyikan, tidak ada
  lagi cara mengaktifkannya tanpa menyentuh kode.
- **Mengganti slug.** Dipakai di `/paket` dan di form pesanan, jadi nama
  boleh berubah tapi slugnya tetap — mengubahnya mematikan setiap tautan
  paket yang sudah pernah dibagikan.

Harga boleh diubah karena `orders.amount` menyimpan harga saat pemesanan dan
tidak pernah dibaca ulang lewat relasi. Sifat itu tidak kelihatan dari
halaman ini, jadi ada test yang menahannya.

### Kunci fitur yang tidak punya daftar resmi

Temuan sampingan. Enam kunci di jsonb `features` hanya hidup di
`PackageSeeder` dan `lang/id/package.php`; tidak ada satu pun daftar yang
bisa dirujuk. Kunci asing tidak pernah mengunci apa pun — `hasFeature` akan
selalu `false` — tapi `Public\PackageController::features()` tetap
menampilkannya di halaman harga, jadi satu salah ketik di form akan menjual
fitur yang tidak ada. Sekarang daftarnya ada di `Package::FEATURE_KEYS`, dan
jsonb yang masuk disusun ulang dari daftar itu, bukan dari apa pun yang
dikirim form.

Urutan kunci di dalam jsonb tidak dijanjikan: Postgres menyimpannya menurut
urutannya sendiri (panjang dulu, baru abjad). Urutan tampil di layar datang
dari `FEATURE_KEYS`, dan testnya membandingkan himpunan, bukan urutan —
versi pertamanya membandingkan urutan dan jatuh.
