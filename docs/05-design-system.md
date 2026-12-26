# 05 — Design System

Arah: **elegan hangat.** Krem, sage, emas lembut. Serif klasik untuk judul,
sans bersih untuk teks. Premium tanpa ramai.

Satu catatan penting: design system ini berlaku untuk **etalase dan dashboard**.
Tema undangan punya tokennya sendiri yang datang dari database (dokumen 07) dan
boleh keluar dari palet ini — justru harus, karena tiap pasangan punya selera
berbeda.

---

## 1. Palet

### Warna merek

| Token | Hex | Pemakaian |
|---|---|---|
| `--brand-sage-50` | `#F4F6F1` | Latar blok lembut |
| `--brand-sage-100` | `#E6EBDF` | Garis pemisah, chip |
| `--brand-sage-300` | `#BCC9AC` | Aksen pasif, ikon sekunder |
| `--brand-sage-500` | `#8A9A5B` | **Warna utama** — tombol, tautan aktif |
| `--brand-sage-700` | `#5F6C3C` | Hover, teks di atas latar terang |
| `--brand-sage-900` | `#39421F` | Judul tebal |
| `--brand-gold-300` | `#E3CE93` | Garis ornamen |
| `--brand-gold-500` | `#C9A227` | **Aksen** — badge premium, highlight |
| `--brand-gold-700` | `#9A7B18` | Hover aksen |

### Netral hangat

| Token | Hex | Pemakaian |
|---|---|---|
| `--neutral-0` | `#FFFFFF` | Kartu |
| `--neutral-50` | `#FAF7F2` | **Latar halaman** (krem, bukan putih) |
| `--neutral-100` | `#F2EDE4` | Latar blok alternatif |
| `--neutral-200` | `#E5DDD0` | Garis |
| `--neutral-400` | `#B3A897` | Teks nonaktif, placeholder |
| `--neutral-600` | `#7A736B` | Teks sekunder |
| `--neutral-800` | `#403A33` | Teks utama |
| `--neutral-900` | `#2E2A26` | Judul |

### Semantik

| Token | Hex | Pemakaian |
|---|---|---|
| `--success` | `#4A7C59` | Lunas, hadir, terbit |
| `--warning` | `#B8862B` | Menunggu data, akan kedaluwarsa |
| `--danger` | `#9B3B2F` | Batal, gagal, hapus |
| `--info` | `#4A6D7C` | Netral informatif |

Setiap warna semantik punya pasangan `-bg` (tint 8%) dan `-border` (tint 24%)
untuk badge dan alert.

### Aturan kontras

Teks utama di atas `--neutral-50` → rasio 11,8:1. Tombol `--brand-sage-500`
dengan teks putih → 4,6:1, lolos AA untuk teks ≥ 16 px dan tombol. **Jangan**
memakai `--brand-gold-500` untuk teks kecil di atas latar terang (2,8:1) —
emas hanya untuk garis, ikon besar, dan latar badge.

### Status pesanan → warna

| Status | Token |
|---|---|
| inquiry | `--info` |
| paid | `--success` |
| waiting_data | `--warning` |
| data_received | `--brand-sage-500` |
| in_progress | `--brand-sage-700` |
| in_review | `--brand-gold-500` |
| approved | `--success` |
| published | `--brand-sage-900` |
| expired | `--neutral-400` |
| cancelled | `--danger` |
| archived | `--neutral-400` |

---

## 2. Tipografi

| Peran | Font | Fallback | Pemakaian |
|---|---|---|---|
| Display | **Cormorant Garamond** | Georgia, serif | Judul halaman, hero |
| Body | **Inter** | system-ui, sans-serif | Semua teks, UI |
| Script | **Great Vibes** | cursive | Hanya di etalase untuk nuansa, tidak di dashboard |
| Mono | **JetBrains Mono** | monospace | Kode pesanan, nomor rekening, token |

Font dimuat `display: swap`, subset `latin` + `latin-ext`, hanya berat yang
dipakai (Cormorant 400/600, Inter 400/500/600). Maksimal **4 berkas font** untuk
seluruh etalase.

### Skala (rem, basis 16 px)

| Token | Ukuran | Line height | Pemakaian |
|---|---|---|---|
| `text-display` | 3.00 / 2.25 (mobile) | 1.1 | Hero |
| `text-h1` | 2.25 / 1.875 | 1.15 | Judul halaman |
| `text-h2` | 1.75 / 1.5 | 1.2 | Judul section |
| `text-h3` | 1.375 | 1.3 | Judul kartu |
| `text-body-lg` | 1.125 | 1.6 | Paragraf pengantar |
| `text-body` | 1.00 | 1.6 | Teks utama |
| `text-sm` | 0.875 | 1.5 | Label, keterangan tabel |
| `text-xs` | 0.75 | 1.4 | Badge, catatan kaki |

Judul display memakai `letter-spacing: -0.01em`; teks kecil `+0.01em`.
Nomor rekening dan kode pesanan memakai `font-variant-numeric: tabular-nums`.

---

## 3. Spacing, radius, bayangan

**Spacing** kelipatan 4 px: `1=4, 2=8, 3=12, 4=16, 5=20, 6=24, 8=32, 10=40,
12=48, 16=64, 20=80, 24=96`. Jarak antar section halaman: 64 px (mobile) /
96 px (desktop).

**Radius:** `sm=6px`, `md=10px`, `lg=16px`, `xl=24px`, `full=9999px`.
Kartu memakai `lg`, tombol `md`, input `md`, avatar `full`.

**Bayangan** — lembut dan hangat, bukan abu-abu netral:

```css
--shadow-sm: 0 1px 2px rgba(46,42,38,.06);
--shadow-md: 0 4px 12px rgba(46,42,38,.08);
--shadow-lg: 0 12px 32px rgba(46,42,38,.10);
--shadow-focus: 0 0 0 3px rgba(138,154,91,.35);
```

---

## 4. Grid & breakpoint

| Nama | Lebar | Kolom | Gutter | Margin |
|---|---|---|---|---|
| `sm` | < 640 | 4 | 16 | 20 |
| `md` | 640–1023 | 8 | 20 | 32 |
| `lg` | 1024–1279 | 12 | 24 | 48 |
| `xl` | ≥ 1280 | 12 | 24 | auto, max 1200 |

**Halaman undangan adalah pengecualian:** lebar konten dibatasi **480 px**
dan di-center di layar lebar, dengan latar di luar bingkai memakai warna
`--uk-color-bg` tema. Dirancang mobile-first dan tidak pernah dilebarkan.

---

## 5. Komponen dasar

Semua ada di `resources/js/app/Components/Ui/`. Tidak boleh ditulis ulang
per halaman.

| Komponen | Varian | Catatan |
|---|---|---|
| `UiButton` | primary, secondary, ghost, danger · sm/md/lg | Punya state `loading` yang mengunci klik ganda |
| `UiInput` | text, email, tel, number | Label di atas, pesan error di bawah, bukan placeholder sebagai label |
| `UiTextarea` | — | Penghitung karakter bila ada batas |
| `UiSelect` | — | Native select di mobile |
| `UiDatePicker` | date, datetime | Zona waktu eksplisit |
| `UiFileDrop` | image, audio | Pratinjau, progres, batas ukuran terlihat sebelum unggah |
| `UiBadge` | status, tier, kategori | Warna dari tabel status di atas |
| `UiCard` | plain, interactive | |
| `UiTable` | — | Sticky header, kosong-state wajib |
| `UiDialog` | sm/md/lg/fullscreen-mobile | Fokus terkunci, Esc menutup |
| `UiToast` | success/warning/danger/info | Posisi bawah di mobile |
| `UiEmptyState` | — | Ikon + kalimat + satu aksi |
| `UiStat` | — | Angka tabular, label di bawah |
| `UiTabs` | — | |
| `UiKanbanColumn` | — | Papan pesanan |
| `UiPhoneFrame` | — | Bingkai pratinjau undangan 375×812 |
| `UiStepper` | — | Wizard portal customer |
| `UiCopyField` | — | Nomor rekening, link tamu, kode pesanan |

### Aturan state

Setiap komponen interaktif wajib punya lima keadaan: default, hover, focus
(ring `--shadow-focus`), active, disabled. Tidak boleh hanya mengandalkan warna
untuk membedakan — tambahkan ikon atau teks.

### Aturan kosong & muat

Setiap tabel dan daftar wajib punya *empty state* dan *skeleton*. Tidak boleh
ada layar kosong tanpa penjelasan.

---

## 6. Ikon

Lucide, ukuran 16/20/24, stroke 1.75. Ikon dekoratif diberi `aria-hidden`;
ikon yang berdiri sendiri sebagai tombol wajib punya `aria-label`.

---

## 7. Gerak

| Keperluan | Durasi | Easing |
|---|---|---|
| Hover, fokus | 120 ms | `ease-out` |
| Dialog, drawer | 200 ms | `cubic-bezier(.2,.8,.2,1)` |
| Scroll reveal (undangan) | 600 ms | `ease-out`, offset 24 px |
| Transisi halaman Inertia | 150 ms | fade saja |

`@media (prefers-reduced-motion: reduce)` mematikan seluruh transform dan
menyisakan opacity, di etalase maupun di halaman undangan.

---

## 8. Aksesibilitas

- Target sentuh minimal 44×44 px.
- Fokus terlihat jelas, tidak boleh `outline: none` tanpa pengganti.
- Teks di atas foto (cover undangan) wajib punya lapisan gelap atau gradien;
  kontras diperiksa terhadap bagian tergelap foto, bukan rata-rata.
- Form: label terkait `for`/`id`, error diumumkan `aria-live="polite"`.
- Halaman undangan: urutan heading masuk akal (`h1` nama mempelai, `h2` tiap
  section), galeri punya `alt` dari caption.
- Bahasa halaman: `lang="id"` atau sesuai `settings.locale`.

---

## 9. Nada visual etalase

- Latar krem `--neutral-50`, bukan putih murni. Ini yang memberi kesan hangat.
- Garis tipis `--neutral-200`, bukan bayangan tebal, untuk memisahkan blok.
- Foto undangan ditampilkan dalam bingkai HP (`UiPhoneFrame`) agar pengunjung
  langsung paham produknya dilihat di ponsel.
- Ornamen emas hanya sebagai garis pemisah tipis atau sudut kartu, tidak pernah
  sebagai blok penuh.
- Satu aksi utama per layar. Tombol primary tidak muncul dua kali berdampingan.
