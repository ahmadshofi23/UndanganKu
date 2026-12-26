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

| # | Pekerjaan | Hari |
|---|---|---|
| 2.1 | Magic link + middleware + pencabutan | 0,5 |
| 2.2 | Wizard portal 8 langkah + autosave + checklist | 3 |
| 2.3 | Unggah foto di portal (crop, kompresi, batas paket) | 1,5 |
| 2.4 | Impor tamu di portal (paste/CSV/XLSX + job) | 1 |
| 2.5 | Halaman review + catatan revisi per section + kuota | 1,5 |
| 2.6 | Notifikasi email + template WhatsApp (dokumen 13) | 1,5 |
| 2.7 | Pengingat terjadwal (H+3/7/14, H−7, perpanjangan) | 0,5 |
| 2.8 | Section Fase 2: story, dresscode, turut mengundang, livestream, video, filter IG, particles | 2 |
| 2.9 | 2FA admin, Horizon, backup terjadwal | 0,5 |

**Selesai bila:** satu pesanan bisa berjalan dari bayar sampai terbit tanpa Anda
mengetik ulang data apa pun dari WhatsApp.

---

## Fase 3 — Theme builder (10 hari)

| # | Pekerjaan | Hari |
|---|---|---|
| 3.1 | Daftar tema + buat/duplikat/pensiunkan | 1 |
| 3.2 | Builder: daftar section dapat diseret, toggle, pilih varian | 2,5 |
| 3.3 | Panel opsi per section (dibangkitkan dari `supports`) | 1,5 |
| 3.4 | Panel token: warna, font, radius, ornamen, animasi | 1,5 |
| 3.5 | Pratinjau `sample_data` dalam iframe + debounce | 1 |
| 3.6 | Validator publish + pemeriksa kontras + versioning + changelog | 1,5 |
| 3.7 | Bandingkan versi + tawarkan pembaruan ke undangan lama | 1 |

**Selesai bila:** tema baru dapat dibuat dan diterbitkan tanpa menulis satu baris
kode, selama variannya sudah ada.

---

## Fase 4 — Nilai tambah (10 hari)

| # | Pekerjaan | Hari |
|---|---|---|
| 4.1 | QR per tamu + section `qr_guest` | 1 |
| 4.2 | Scanner check-in + PIN petugas + tahan sinyal buruk | 2,5 |
| 4.3 | Nomor meja + section `seating` | 0,5 |
| 4.4 | Rekap hadir realtime + ekspor XLSX | 1 |
| 4.5 | Analitik per undangan untuk customer | 1,5 |
| 4.6 | Ekspor PDF ucapan | 1 |
| 4.7 | Perpanjangan masa aktif + alur pembayarannya (manual) | 1 |
| 4.8 | Custom domain per undangan | 1,5 |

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
