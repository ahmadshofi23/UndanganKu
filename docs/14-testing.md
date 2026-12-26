# 14 — Rencana Pengujian

Pest 4 untuk Feature & Unit, Playwright untuk Browser/E2E dan anggaran performa.

## 1. Prioritas

Tidak semua kode layak dites dengan bobot sama. Urutan prioritas:

1. **Hal yang merusak acara orang** — halaman undangan tidak terbuka, RSVP
   hilang, nama tamu salah, countdown salah zona waktu
2. **Hal yang tidak bisa diperbaiki belakangan** — slug bentrok, token bocor,
   data terhapus
3. **Hal yang memboroskan waktu Anda** — impor tamu gagal, status pesanan macet
4. Sisanya

## 2. Unit test

| Target | Kasus |
|---|---|
| `OrderStateMachine` | Setiap transisi sah lolos; setiap yang tidak sah melempar; `order_events` tertulis |
| `SlugGenerator` | Normalisasi, karakter terlarang, daftar slug terlarang, saran alternatif |
| `GuestTokenGenerator` | Panjang, alfabet, keunikan pada 10.000 iterasi |
| `GuestNameSanitizer` | Tag HTML, emoji, karakter kendali, panjang > 60, nama kosong |
| `WhatsAppMessageBuilder` | Semua placeholder tergantikan, encoding URL benar, tidak ada placeholder tersisa |
| `ThemeConfigMerger` | Objek digabung rekursif, array diganti total, override tidak boleh menambah varian asing |
| `ThemeConfigValidator` | 9 aturan publish di dokumen 07 |
| `ContrastChecker` | Nilai yang diketahui (hitam/putih = 21, pasangan tema Fase 1) |
| `CountdownState` | Tiga keadaan, batas tepat di `starts_at` dan `ends_at`, zona non-WIB |
| `SectionResolver` | Section dengan `requires` tak terpenuhi dilewati, bukan error |
| `GuestImporter` | CSV, XLSX, paste; duplikat; baris rusak; pemetaan kolom |
| `MoneyFormatter` | Integer rupiah, tanpa desimal, pemisah ribuan |

## 3. Feature test — publik

| Test | Harapan |
|---|---|
| `GET /{slug}` undangan terbit | 200, memuat nama mempelai, `noindex` ada |
| `GET /{slug}` draft | 404 halaman not-found, **tidak** membocorkan keberadaannya |
| `GET /{slug}` kedaluwarsa | 410 halaman expired |
| `GET /{slug}` slug huruf besar | 200, sama dengan huruf kecil |
| `GET /{slug}/` trailing slash | 301 ke tanpa slash |
| `?to=` token valid | Nama tamu tampil, kunjungan tercatat |
| `?to=` token tidak dikenal | Diperlakukan nama mentah, 200, tidak ada pencatatan |
| `?to=` berisi `<script>` | Ter-escape, tidak tereksekusi |
| `?to=` kosong | "Tamu Undangan" |
| Meta OG | `og:image` absolut, `og:url` tanpa `?to=`, `og:description` = tanggal |
| Query count halaman undangan | ≤ 8 |

## 4. Feature test — pemesanan

| Test | Harapan |
|---|---|
| `POST /pesan` valid | 302 ke `wa.me`, order `inquiry` dibuat, slug dikunci |
| Slug sudah dipakai | 422 + 3 saran |
| Slug terlarang (`admin`) | 422 |
| Tanggal acara di masa lalu | 422 |
| Tema tidak mendukung jenis acara | 422 |
| Tier tema > tier paket | 422 |
| Nomor telepon `08…`, `+62…`, `62…` | Semua dinormalkan ke `62…` |
| Client dengan telepon sama | Tidak membuat `clients` duplikat |
| Rate limit 6× dalam sejam | 429 |
| Slug kedaluwarsa cadangan | Job melepas, slug tersedia lagi |

## 5. Feature test — RSVP

| Test | Harapan |
|---|---|
| RSVP tamu terdaftar | 201, `guest_id` terisi |
| RSVP kedua tamu sama | Memperbarui baris lama, bukan menambah |
| RSVP tanpa token | 201, `guest_id` null |
| `headcount` > kuota tamu | 422 |
| Honeypot terisi | 201 palsu, **tidak ada baris tersimpan** |
| Moderasi aktif | `is_approved = false`, tidak muncul di daftar publik |
| `rsvp_enabled = false` | 403 |
| Undangan belum terbit | 403 |
| 6 kiriman dalam semenit | 429 |
| 4 kiriman dari IP sama dalam 10 menit | Ditandai spam otomatis |
| `GET /wishes` cursor | Tidak ada duplikat antar halaman, `is_pinned` di halaman 1 |
| IP tersimpan | Hash, bukan mentah |

## 6. Feature test — portal customer

| Test | Harapan |
|---|---|
| Token valid | 200 wizard |
| Token dicabut | 403 |
| Token kedaluwarsa | 410 |
| Autosave field kosong | 204, tersimpan, tidak divalidasi ketat |
| Submit dengan field wajib kosong | 422 menyebut field mana |
| Submit lengkap | Status → `data_received`, portal read-only |
| Autosave setelah submit | 403 |
| Unggah melebihi `max_photos` | 422 |
| Unggah SVG | 422 |
| Unggah berkas berekstensi jpg tapi isi PHP | 422 (dicek `finfo`) |
| Impor 150 tamu | 202 + job, semua masuk |
| Revisi melebihi kuota | 422 menyebut sisa kuota |

## 7. Feature test — admin

| Test | Harapan |
|---|---|
| Editor tidak bisa catat pembayaran | 403 |
| Editor tidak bisa publish versi tema | 403 |
| Editor tidak bisa ubah harga paket | 403 |
| `is_active = false` | Tidak bisa login |
| Transisi status tidak sah | 422 menyebut status sah |
| Publish undangan | `published_at`, `expires_at`, token tamu digenerate, og_image dibuat |
| Duplikat undangan | Data tersalin, slug baru, tamu **tidak** ikut |
| Ubah harga paket | `orders.amount` lama tidak berubah |
| Hapus undangan | Soft delete, halaman jadi 404 |

## 8. Browser test (Playwright)

| Skenario | Yang diperiksa |
|---|---|
| Buka undangan di viewport 375×812 | Cover penuh, scroll terkunci, bottomnav tersembunyi |
| Tekan "Buka Undangan" | Scroll terbuka, bottomnav muncul, request audio baru muncul sekarang |
| Isi RSVP | Ucapan muncul di daftar tanpa reload |
| Buka modal amplop | Nomor rekening muncul (dan **tidak ada** di HTML awal) |
| Salin rekening | Clipboard terisi, umpan balik tampil |
| `prefers-reduced-motion` | Tidak ada transform, particles tidak ada |
| Bottomnav | Menggulir ke section yang benar, item aktif berubah |
| Galeri lightbox | Buka, navigasi, Esc menutup, fokus kembali |
| Countdown | Tiga keadaan dengan tanggal dipalsukan |
| Wizard portal | Isi sebagian, muat ulang halaman, data masih ada |
| Kanban admin | Seret kartu, status berubah; seret ke kolom tidak sah → toast error |
| Theme builder | Ubah warna, pratinjau berubah; kontras gagal → publish terkunci |

## 9. Test performa (gerbang CI)

`tests/Browser/performance.spec.ts`, dijalankan pada halaman demo tema dalam
keadaan `locked`:

1. Total transfer < 1,5 MB
2. Request < 40
3. Tidak ada request bertipe `audio`
4. Tidak ada request ke domain pihak ketiga
5. Berkas CSS tepat 1
6. Berkas JS ≤ 5, total < 120 KB

PR yang melanggar **ditolak**, bukan diberi peringatan.

## 10. Test aksesibilitas

`axe-core` dijalankan pada: landing, katalog, form pemesanan, wizard portal,
halaman undangan (keadaan `locked` dan `open`), dashboard pesanan.
Pelanggaran level `serious` dan `critical` memblokir PR.

## 11. Data uji

| Factory | Keterangan |
|---|---|
| `ClientFactory` | |
| `OrderFactory` | State per status: `inquiry()`, `paid()`, `published()` … |
| `InvitationFactory` | State: `draft()`, `published()`, `expired()`, `withGallery(n)` |
| `GuestFactory` | State: `opened()`, `withRsvp()`, `vip()` |
| `ThemeFactory` | Dengan versi ter-publish yang sah |

Seeder `DemoInvitationSeeder` dipakai juga sebagai basis test browser, agar
demo tema dan test memakai data yang sama — kalau demo rusak, test ikut merah.

## 12. Yang sengaja tidak dites

- Tampilan piksel per tema (manual, dengan tangkapan layar pembanding)
- Pengiriman WhatsApp sungguhan (tidak ada API; yang dites pembangun URL-nya)
- Rendering email di semua klien (manual, Litmus/pratinjau)

## 13. Perintah

```bash
php artisan test                  # Pest: Unit + Feature
php artisan test --parallel
npm run test:e2e                  # Playwright
npm run test:perf                 # Anggaran performa
./vendor/bin/pint --test
./vendor/bin/phpstan analyse       # Larastan level 6
```
