# 11 — Anggaran Performa

Pembanding diukur langsung dari halaman kompetitor
(`gloirdesign.id/Erna-Dimas`, 27 Desember 2026, jaringan desktop).

## 1. Target

| Metrik | Kompetitor | Target UndanganKu | Gagal bila |
|---|---|---|---|
| Transfer muatan awal | 5,9 MB | **< 1,5 MB** | > 2 MB |
| Jumlah request awal | 147 | **< 40** | > 60 |
| JavaScript | 61 berkas, 529 KB | **≤ 5 berkas, < 120 KB** | > 180 KB |
| CSS | 9 berkas, 1,75 MB | **1 berkas, < 60 KB** | > 100 KB |
| Font | — | **≤ 4 berkas, < 160 KB** | > 240 KB |
| Audio | 3,0 MB, dimuat awal | **< 2 MB, setelah interaksi** | dimuat sebelum interaksi |
| Gambar terbesar | 963 KB | **< 180 KB** | > 300 KB |
| LCP (4G, Moto G) | — | **< 2,5 s** | > 4 s |
| CLS | — | **< 0,05** | > 0,1 |
| INP | — | **< 200 ms** | > 500 ms |
| Lighthouse Performance (mobile) | — | **≥ 90** | < 80 |

Anggaran berlaku untuk **keadaan `locked`**, yaitu yang benar-benar dialami tamu
saat link dibuka. Setelah tombol ditekan, tambahan musik dan galeri tidak
dihitung terhadap anggaran awal.

## 2. Pipeline gambar

```
Unggahan asli (maks 10 MB, jpg/png/webp/heic)
        │  simpan apa adanya di disk media
        ▼
Job GenerateImageVariants (queue)
        ├─ orientasi EXIF dibetulkan, metadata dibuang
        ├─ WebP kualitas 82: 400w, 800w, 1200w
        ├─ cover juga: 1200×630 untuk og:image
        └─ simpan ke invitation_media.variants (JSONB), set processed_at
        ▼
Render: <img srcset="...400w, ...800w, ...1200w"
             sizes="(max-width:480px) 100vw, 480px"
             loading="lazy" decoding="async" width height>
```

Sebelum `processed_at` terisi, halaman memakai berkas asli — tidak pernah
menampilkan kotak kosong.

**Aturan ukuran:** lebar konten undangan 480 px, jadi 1200w sudah cukup untuk
layar 2,5×. Tidak perlu 1920w.

## 3. Strategi JavaScript

Dua entry point Vite:

| Bundle | Isi | Dipakai |
|---|---|---|
| `app` | Inertia + Vue + komponen dashboard | Etalase & dashboard |
| `invitation` | Alpine + countdown + galeri + rsvp + observer | Halaman undangan |

Keduanya **tidak boleh saling impor**. CI memeriksa ini dengan aturan ESLint
`no-restricted-imports`.

Isi `invitation` bundle:
- Alpine 3 (~15 KB gzip)
- dayjs + plugin timezone (~5 KB)
- embla-carousel, hanya bila tema memakai `gallery-slider` (dynamic import)
- composable sendiri: reveal observer, countdown, rsvp, copy, modal (~6 KB)

## 4. Strategi CSS

- Satu berkas CSS per bundle, Tailwind 4 dengan `content` dibatasi ke folder
  masing-masing.
- CSS kritis cover di-inline di `<head>` (≤ 4 KB).
- Warna dan font tema lewat CSS custom property, **bukan** class yang
  di-generate — jadi menambah tema tidak menambah ukuran CSS sama sekali.
- Tidak ada `@import` berantai.

## 5. Strategi font

- Self-hosted (bukan Google Fonts CDN), format WOFF2, `font-display: swap`.
- Subset `latin` + `latin-ext` saja.
- Hanya berat yang dipakai: Cormorant 400/600, Inter 400/500, Great Vibes 400.
- Font display di-`preload`; font body dan script dimuat setelah interaksi.
- Fallback metric-matched (`size-adjust`) untuk menekan CLS.

## 6. Caching

| Aset | Header |
|---|---|
| Build Vite (hash di nama) | `max-age=31536000, immutable` |
| Varian gambar | `max-age=31536000, immutable` |
| Font | `max-age=31536000, immutable` |
| HTML undangan | `max-age=0, must-revalidate` + ETag |
| `GET /wishes` | `no-store` |

Halaman undangan **tidak** di-cache penuh karena nama tamu berbeda per tamu.
Yang di-cache adalah bagian berat: aset dan gambar.

Optimasi Fase 2: cache fragment server-side untuk seluruh bagian selain cover,
dengan nama tamu disuntikkan terakhir.

## 7. Database

- Satu halaman undangan = maksimal **8 query**. Diuji dengan assertion di test.
- `preventLazyLoading()` aktif di non-produksi.
- Ucapan memakai cursor pagination, tidak pernah `COUNT(*)` penuh di render —
  jumlah total diambil dari kolom denormalisasi yang diperbarui saat RSVP masuk.

## 8. Cara mengukur

```bash
# Lighthouse mobile, 3 kali, ambil median
npx lighthouse https://undanganku.id/demo/sage-arch?to=Contoh \
  --preset=desktop=false --throttling-method=simulate --output=json

# Anggaran otomatis di CI (Playwright)
npm run test:perf
```

Test Playwright `tests/Browser/performance.spec.ts` memeriksa, pada keadaan
`locked`:
1. Total `transferSize` < 1,5 MB
2. Jumlah request < 40
3. Tidak ada request bertipe `audio`
4. Tidak ada request ke domain pihak ketiga
5. Jumlah berkas CSS = 1

**PR yang melanggar anggaran ini ditolak CI**, bukan sekadar diberi peringatan.
Tanpa gerbang otomatis, anggaran performa selalu bocor pelan-pelan.

## Hasil pengukuran Fase 1

Diukur pada `/sage-arch?to=...` dengan aset hasil `npm run build`
(27 Desember 2026):

| | Pesaing (gloirdesign.id) | Target kita | Terukur |
|---|---|---|---|
| Transfer | 5.900 KB | < 1.500 KB | **332 KB** |
| Permintaan | 147 | < 40 | **10** |
| Berkas CSS | 9 (1.750 KB) | 1 | **1 (24,7 KB)** |
| Berkas JS | 61 | ≤ 5 | **1 (10,0 KB)** |
| Audio di muatan awal | 3.000 KB | 0 | **0** |

Yang membuat angkanya sekecil ini:

- Halaman undangan **tidak memakai Tailwind maupun Vue**. CSS-nya ditulis
  tangan dan JS-nya vanilla, dalam bundle terpisah dari dashboard.
- Audio tidak punya atribut `src` sampai tamu menekan "Buka Undangan".
- Galeri memakai `loading="lazy"`; hanya foto sampul yang di-preload.
- Slider dan carousel memakai `scroll-snap` CSS, bukan pustaka.
- Ornamen digambar dengan CSS (`::after`), bukan berkas gambar.
- Font di-host sendiri (Fontsource, subset latin). Keempat keluarga
  dideklarasikan, tapi peramban hanya mengunduh yang dipakai token tema.

Pengukuran ulang:

```bash
php artisan serve --port=8123
# lalu bandingkan dengan tabel di atas
```

## Hasil pengukuran setelah pipeline gambar (27 Desember 2026)

Diukur di peramban pada viewport 375x812, `/sage-arch?to=Ahmad%20Shofi`,
setelah digulir sampai habis sehingga semua gambar lazy ikut terhitung.

| Jenis | Berkas | Ukuran |
| --- | --- | --- |
| HTML | 1 | 27,7 KB |
| CSS | 1 | 25,3 KB |
| JS | 1 | 10,0 KB |
| Font (woff2) | 6 | 149,4 KB |
| Gambar (WebP) | 7 | 15,1 KB |
| **Total** | **15 permintaan** | **~228 KB** |

Anggaran dokumen ini (< 1500 KB, < 40 permintaan, 1 CSS, <= 5 JS): **lolos**.

### Yang perlu diperhatikan

**Angka gambar belum mewakili keadaan sebenarnya.** 15,1 KB itu untuk
placeholder gradien buatan `demo:media`, bukan foto kamera. Diukur dengan
sumber JPEG 2400x3000 seberat 5 MB, satu varian jadi:

| Varian | Ukuran |
| --- | --- |
| 400w | 26 KB |
| 800w | 174 KB |
| 1200w | 599 KB |

Halaman mengambil 800w untuk sampul dan 400w untuk tiap foto galeri. Jadi
undangan dengan 1 sampul + 6 foto galeri berisi foto sungguhan kira-kira
174 + (6 x 26) = ~330 KB gambar, total ~545 KB. Masih di bawah anggaran,
tapi tidak lagi longgar.

**Font kini jadi beban terbesar: 149 KB dari ~228 KB.** Great Vibes sendiri
41 KB. Empat keluarga dideklarasikan di `invitation.css`, tapi peramban hanya
mengambil yang benar-benar dirujuk token `--uk-font-*` tema — Playfair tidak
diunduh pada tema sage-arch. Langkah penghematan berikutnya ada di font, bukan
di gambar: memecah per tema, atau men-subset ke glif yang betul-betul dipakai.

### Cara mengukur ulang

```bash
php artisan serve --port=8123
# lalu di peramban, setelah digulir sampai bawah:
performance.getEntriesByType('resource')
```
