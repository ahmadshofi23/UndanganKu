# 05 — Design System

Arah: **elegan hangat.** Kertas krem, tinta, kuningan. Serif klasik untuk
judul, sans bersih untuk teks. Premium tanpa ramai.

Warna utamanya **tinta**, bukan warna merek yang mencolok. Alasannya ada di
§1 — ringkasnya: di produk yang isinya pekerjaan orang (pesanan, tamu,
tenggat), warna harus dihemat supaya ia masih berarti ketika dipakai untuk
status. Palet lama memakai hijau zaitun setengah terang sebagai warna utama,
jadi setiap tombol dan setiap tanda aktif berwarna, dan tidak ada satu pun
dari warna itu yang membawa informasi.

Satu catatan penting: design system ini berlaku untuk **etalase dan dashboard**.
Tema undangan punya tokennya sendiri yang datang dari database (dokumen 07) dan
boleh keluar dari palet ini — justru harus, karena tiap pasangan punya selera
berbeda.

---

## 1. Palet

### Warna merek

| Token | Hex | Pemakaian |
|---|---|---|
| `--color-brand-50` | `#F6F4F1` | Latar hover tombol ghost |
| `--color-brand-100` | `#E9E5DF` | Chip, avatar, latar sangat lembut |
| `--color-brand-200` | `#D2CBC1` | **Teks di atas bidang tinta** (11,2:1) |
| `--color-brand-300` | `#A69C8F` | Teks sekunder di atas tinta (6,6:1), ikon nonaktif |
| `--color-brand-500` | `#4A423A` | Ikon dan teks tenang |
| `--color-brand-700` | `#262019` | Hover tombol utama, teks aksen |
| `--color-brand-800` | `#1A1613` | **Warna utama** — tombol, sidebar, hero, kaki halaman |
| `--color-brand-900` | `#100D0B` | Ditekan, tanda halaman aktif di sidebar |

| Token | Hex | Pemakaian |
|---|---|---|
| `--color-brass-200` | `#E4D2A8` | Inisial avatar di atas tinta |
| `--color-brass-300` | `#D4B878` | Garis ornamen, ikon dan eyebrow **di atas tinta** |
| `--color-brass-500` | `#A8803A` | Penanda halaman aktif (garis bawah, garis kiri) |
| `--color-brass-600` | `#96722F` | Cincin fokus, ikon di atas kertas (4,4:1 — di atas ambang 3:1 untuk grafis) |
| `--color-brass-700` | `#7A5C24` | **Teks aksen** di atas kertas (6,0:1) — eyebrow, tingkat Exclusive |

Kuningan dipakai **hemat**: garis rambut, eyebrow, penanda aktif, tingkat
tertinggi. Begitu ia mengisi bidang besar ia langsung terbaca sebagai emas
plastik, dan itu yang membuat palet lama terasa murah meski hex-nya sendiri
tidak salah.

### Netral hangat

| Token | Hex | Pemakaian |
|---|---|---|
| `--color-neutral-0` | `#FFFFFF` | Kartu |
| `--color-neutral-50` | `#FBF9F5` | **Latar halaman** (kertas krem, bukan putih) |
| `--color-neutral-100` | `#F4F1EA` | Blok alternatif, kepala tabel |
| `--color-neutral-200` | `#E4DED3` | **Tepi kartu** |
| `--color-neutral-300` | `#CDC4B6` | Tepi tombol secondary, tepi input |
| `--color-neutral-400` | `#A79C8C` | **Hanya** keadaan nonaktif dan placeholder |
| `--color-neutral-600` | `#6F665B` | Teks sekunder (5,4:1) |
| `--color-neutral-800` | `#3A342D` | Teks utama |
| `--color-neutral-900` | `#241F1A` | Judul (15,9:1) |
| `--color-line` | `#ECE7DD` | **Pemisah di dalam kartu dan antar baris tabel** |

`--color-line` sengaja lebih muda dari `--color-neutral-200`. Tepi luar harus
lebih tegas daripada pemisah dalam; kalau keduanya setebal dan sepekat itu,
kartu berisi daftar terbaca sebagai tabel kosong.

`--color-neutral-400` **tidak boleh** dipakai untuk teks yang membawa
informasi. Di atas kertas ia hanya 2,4:1, di bawah ambang AA mana pun.

### Semantik

| Token | Hex | Kontras di atas putih | Pemakaian |
|---|---|---|---|
| `--color-success` | `#3F6B4A` | 6,1:1 | Lunas, hadir, terbit |
| `--color-warning` | `#8A6418` | 5,4:1 | Menunggu data, akan kedaluwarsa |
| `--color-danger` | `#8F3324` | 7,9:1 | Batal, gagal, hapus |
| `--color-info` | `#3C5C6B` | 7,2:1 | Netral informatif |

Keempatnya sudah lolos AA sebagai teks biasa, jadi badge boleh memakai
warnanya langsung tanpa perlu nada kedua yang lebih gelap.

### Aturan kontras

| Pasangan | Rasio | Status |
|---|---|---|
| `neutral-900` di atas `neutral-50` | 15,9:1 | AAA |
| `neutral-600` di atas `neutral-50` | 5,4:1 | AA |
| Teks putih di atas `brand-800` (tombol utama) | **18,0:1** | AAA |
| `brand-200` di atas `brand-800` (teks sidebar) | 11,2:1 | AAA |
| `brand-300` di atas `brand-800` (teks sekunder sidebar) | 6,6:1 | AA |
| `brass-700` di atas `neutral-50` | 6,0:1 | AA |
| `brass-600` di atas putih | 4,4:1 | Hanya ikon dan ornamen (ambang grafis 3:1) |

Sebagai pembanding: warna utama lama (`#8A9A5B`) dengan teks putih hanya
**3,1:1**. Versi dokumen ini sebelumnya menulis 4,6:1, dan angka itu salah —
tombol utama lama tidak pernah lolos AA untuk teks biasa, dan hanya lewat
tipis untuk teks besar. Itu salah satu alasan palet diganti, bukan hanya
soal selera.

**Jangan** memakai kuningan untuk teks kecil di atas kertas selain
`brass-700`. Kuningan yang lebih muda hanya untuk garis, ikon, dan teks di
atas tinta.

### Bidang tinta

Satu kelas, `.surface-ink`, dan pendampingnya `.surface-ink-texture` (dua
gradien radial sangat lembut, bukan gambar). Dipakai pada:

- bilah atas dan kaki halaman etalase,
- hero beranda,
- sidebar admin dan bilah atas admin di ponsel.

Alasannya bukan hiasan. Halaman yang seluruhnya kartu putih di atas krem
tidak punya satu pun titik gelap, jadi tidak ada yang menahan komposisinya
dan layarnya terbaca sebagai draf. Satu bidang gelap yang konsisten memberi
halaman jangkar sekaligus memisahkan cangkang dari isi tanpa perlu garis.

Di atas tinta **hierarki tombol dibalik**: yang utama justru yang paling
terang (`variant="inverse"`, isian putih), pendampingnya `ghost-inverse`.
Tombol `primary` biasa isinya tinta, jadi di atas tinta ia hilang.

### Status pesanan → warna

Nama warna di tabel ini adalah yang dikirim `OrderStatus::color()` dan
diterjemahkan ke nada `UiBadge` oleh `COLOR_TONE` di `Lib/tone.js`.

Enum mengirim **nama nada**, bukan nama palet, untuk status yang punya arti
semantik. Dulu `published` dikirim sebagai `sage-darkest` (nama palet),
dipetakan ke nada sage di dasbor, padahal `ORDER_TONE` memetakan status yang
sama ke success di halaman cek pesanan — jadi pesanan terbit tampil hijau ke
customer dan gelap ke admin.

| Status | Nama dari server | Nada badge |
|---|---|---|
| inquiry | `info` | info |
| paid | `success` | success |
| waiting_data | `warning` | warning |
| data_received | `brand` | brand |
| in_progress | `brand-dark` | brand |
| in_review | `brass` | brass |
| approved | `success` | success |
| published | `success` | success |
| expired | `neutral` | neutral |
| cancelled | `danger` | danger |
| archived | `neutral` | neutral |

---

## 2. Tipografi

| Peran | Font | Fallback | Pemakaian |
|---|---|---|---|
| Display | **Cormorant Garamond** | Georgia, serif | Judul halaman (`h1`) dan judul section (`h2`) saja |
| Body | **Inter** | system-ui, sans-serif | Semua teks, UI |
| Script | **Great Vibes** | cursive | Hanya di etalase untuk nuansa, tidak di dashboard |
| Mono | **JetBrains Mono** | monospace | Kode pesanan, nomor rekening, token |

Font dimuat `display: swap`, subset `latin` + `latin-ext`, hanya berat yang
dipakai (Cormorant 400/600, Inter 400/500/600). Maksimal **4 berkas font** untuk
seluruh etalase.

### Skala (rem, basis 16 px)

| Token | Ukuran | Line height | Pemakaian |
|---|---|---|---|
| `text-display` | 4.00 / 2.50 (mobile) | 1.05 | Hero |
| `text-h1` | 2.625 / 2.00 | 1.1 | Judul halaman |
| `text-h2` | 2.00 / 1.625 | 1.2 | Judul section |
| `text-h3` | 1.375 | 1.3 | Judul kartu — **Inter 600**, bukan serif |
| `text-h4` | 1.0625 | 1.4 | Judul kartu padat di dasbor — Inter 600 |
| `text-body-lg` | 1.125 | 1.6 | Paragraf pengantar |
| `text-body` | 1.00 | 1.6 | Teks utama |
| `text-sm` | 0.875 | 1.5 | Label, keterangan tabel |
| `text-xs` | 0.75 | 1.4 | Badge, catatan kaki |

Judul kartu memakai utilitas `.card-title` (Inter 600, 17 px), apa pun
tingkat heading-nya. Tingkat heading tetap mengikuti struktur halaman — `h2`
untuk kartu yang berada langsung di bawah `h1` halaman — supaya urutan
heading tidak bolong, tapi tampilannya tidak lagi bergantung pada tingkat itu.

`h3` dan `h4` sengaja **tidak** memakai Cormorant. Pada 17–22 px serif ini
jadi tipis dan lembek, dan di dasbor yang padat ia membuat judul kartu
terbaca seperti kutipan, bukan label. Serif disimpan untuk `h1`/`h2`, tempat
ukurannya cukup besar untuk memberi kesan hangat yang kita cari.

Ukuran display dinaikkan dari 48 px ke 64 px dan tracking-nya dipertajam ke
`-0.025em`. Serif pada 48 px masih terbaca seperti badan teks yang kebesaran;
di 64 px dengan tracking rapat ia baru terbaca sebagai judul. Judul lain:
`h1` `-0.02em`, `h2` `-0.015em`; teks kecil `+0.01em`, eyebrow `+0.12em`.
Nomor rekening dan kode pesanan memakai `font-variant-numeric: tabular-nums`
(utilitas `.tabular`).

**Angka besar tidak memakai serif.** Cormorant punya angka *old-style* yang
tingginya naik-turun, jadi deretan KPI terlihat goyah walau kotaknya sejajar.
Semua angka besar — nilai `UiStat`, harga paket, total pesanan — memakai
utilitas `.numeric` (Inter + tabular-nums + tracking rapat).

`text-display`, `text-h1`, dan `text-h2` memakai `clamp()`, jadi satu token
sudah mencakup ukuran mobile dan desktop. Halaman **tidak boleh** lagi menulis
`text-[2.25rem] md:text-display` sendiri.

---

## 3. Spacing, radius, bayangan

**Spacing** kelipatan 4 px: `1=4, 2=8, 3=12, 4=16, 5=20, 6=24, 8=32, 10=40,
12=48, 16=64, 20=80, 24=96`. Jarak antar section halaman: 64 px (mobile) /
96 px (desktop).

**Radius:** `sm=4px`, `md=6px`, `lg=10px`, `xl=16px`, `full=9999px`.
Kartu memakai `lg`, tombol `md`, input `md`, avatar `full`.

Sudutnya sengaja diperkecil dari versi lama (6/10/16/24). Sudut besar pada
kartu kecil membuat tepinya terlihat lembek, dan undangan cetak yang bagus
justru potongannya tajam.

**Bayangan** — hangat, nyaris rata, dan selalu **dua lapis**: satu lapis
rapat untuk tepi, satu lapis lebar untuk jarak. Satu lapis saja selalu
terbaca sebagai kabut abu-abu di bawah kotak.

```css
--shadow-sm: 0 1px 1px rgb(26 22 19 / .04), 0 1px 2px rgb(26 22 19 / .06);
--shadow-md: 0 2px 4px rgb(26 22 19 / .04), 0 8px 16px -4px rgb(26 22 19 / .08);
--shadow-lg: 0 4px 8px rgb(26 22 19 / .04), 0 24px 48px -12px rgb(26 22 19 / .14);
```

Hierarki kedalaman dibangun dari **garis**, bukan bayangan: tepi kartu
`neutral-200`, pemisah dalam `--color-line`. Bayangan hanya untuk benda yang
benar-benar mengambang (dialog, kartu yang sedang di-hover, toast).

Cincin fokus memakai `brass-600`, bukan warna utama. Tinta tidak terlihat di
atas sidebar gelap dan tombol utama; kuningan adalah satu-satunya warna yang
kontras di atas kertas maupun tinta.

---

## 4. Grid & breakpoint

| Nama | Lebar | Kolom | Gutter | Margin |
|---|---|---|---|---|
| `sm` | < 640 | 4 | 16 | 20 |
| `md` | 640–1023 | 8 | 20 | 32 |
| `lg` | 1024–1279 | 12 | 24 | 48 |
| `xl` | ≥ 1280 | 12 | 24 | auto, max 1200 |

Lebar konten tidak pernah ditulis sebagai angka di halaman. Ia datang dari
token dan dipakai lewat `UiPage`:

| Token | Lebar | Dipakai untuk |
|---|---|---|
| `--container-wide` | 1400 px | Papan pesanan, builder tema, editor undangan |
| `--container-page` | 1200 px | Dasbor dan etalase pada umumnya |
| `--container-prose` | 800 px | Teks panjang, FAQ, riwayat versi |
| `--container-form` | 640 px | Formulir satu kolom |

**Halaman undangan adalah pengecualian:** lebar konten dibatasi **480 px**
dan di-center di layar lebar, dengan latar di luar bingkai memakai warna
`--uk-color-bg` tema. Dirancang mobile-first dan tidak pernah dilebarkan.

---

## 5. Komponen dasar

Semua ada di `resources/js/app/Components/Ui/`. Tidak boleh ditulis ulang
per halaman.

### Kerangka halaman

Tiga komponen ini yang mengunci tata letak. Halaman **tidak boleh** menyusun
pembungkus, judul, atau jarak section sendiri.

| Komponen | Prop | Catatan |
|---|---|---|
| `UiPage` | `width` (page/wide/prose/form/full), `density` (snug/roomy/flush) | Lebar + padding halaman. Satu-satunya tempat `mx-auto max-w-…` ditulis |
| `UiPageHeader` | `title`, `description`, `breadcrumb`, `eyebrow` + slot `title`/`meta`/`actions`/`toolbar` | Kepala halaman dasbor: remah jejak, judul, aksi di kanan, toolbar filter di bawah |
| `UiSection` | `title`, `description` + slot `actions` | Section di dalam halaman; jarak vertikal (`mt-10`) dikunci di sini |

### Komponen dasar

Semua ada di `resources/js/app/Components/Ui/`. Tidak boleh ditulis ulang
per halaman.

| Komponen | Varian | Catatan |
|---|---|---|
| `UiButton` | primary, secondary, ghost, subtle, danger, **inverse**, **ghost-inverse** · sm/md/lg · `block`, `icon` | Satu primary per layar. `inverse`/`ghost-inverse` hanya di atas `.surface-ink`. Hover `primary` sengaja lebih *terang*: tinta sudah hampir hitam, digelapkan lagi tidak terlihat. Punya state `loading` yang mengunci klik ganda |
| `UiInput` | text, email, tel, number | Label di atas, pesan error di bawah, bukan placeholder sebagai label |
| `UiSearchInput` | — | Kolom cari untuk toolbar: label disembunyikan, ada tombol kosongkan |
| `UiTextarea` | — | Penghitung karakter bila ada batas |
| `UiSelect` | — | Native select di mobile |
| `UiFileDrop` | image, audio | Pratinjau, progres, batas ukuran terlihat sebelum unggah |
| `UiBadge` | status, tier, kategori · `dot`, `icon` | Warna dari tabel status di atas. `dot` untuk status, agar tidak bergantung warna saja |
| `UiCard` | `padding` (none/sm/md/lg), `title`, `interactive` | Padding milik komponen, bukan ditulis sebagai `class="p-5"` |
| `UiTable` | `columns`, `rows` + slot `cell-<key>`, `header-<key>` | Kepala tabel uppercase, hover baris, empty state wajib dan sudah built-in |
| `UiPagination` | `links`, `summary` | Paginator Laravel; tombol setinggi target sentuh |
| `UiSegmented` | `options` (label + icon) | Pemilih tampilan, mis. Papan / Tabel |
| `UiAlert` | info, success, warning, danger | Pesan tetap di halaman. Tiap nada punya ikon sendiri |
| `UiSkeleton` | `rows`, `height` | Penahan tempat saat data belum datang |
| `UiDialog` | sm/md/lg · `description` | Fokus terkunci, Esc menutup, kaki bernada netral |
| `UiToast` | success/danger | Posisi bawah di mobile, dengan ikon |
| `UiEmptyState` | `icon` (default `Inbox`) | Ikon + kalimat + satu aksi |
| `UiStat` | `tone`, `icon`, `href` | Label di atas, angka `.numeric` di bawah, ikon di kanan |
| `UiTabs` | — | |
| `UiKanbanColumn` | — | Papan pesanan |
| `UiPhoneFrame` | — | Bingkai pratinjau undangan 375×812 |
| `UiStepper` | — | Wizard portal customer |
| `UiCopyField` | — | Nomor rekening, link tamu, kode pesanan |

### Cangkang

| Layout | Dipakai oleh | Catatan |
|---|---|---|
| `AdminLayout` | `Pages/Admin/*` | Sidebar **bidang tinta**, tetap di ≥1024 px, laci di bawah itu. Halaman aktif ditandai latar lebih pekat **dan** garis kiri kuningan. "Keluar" dipisah di kaki sidebar, jauh dari tautan yang sering diklik |
| `PublicLayout` | `Pages/Public/*` | Header lengket **bidang tinta**, halaman aktif ditandai garis bawah kuningan, kaki tiga kolom juga bidang tinta |
| `AuthLayout` | `Pages/Auth/*` (kecuali `TwoFactorManage`) | Logo, garis kuningan, judul, kartu. Sengaja tanpa navigasi |

Portal customer (`Pages/Portal/*`) sengaja tanpa layout bersama: ia tidak boleh
menampilkan navigasi etalase maupun admin di tengah pengisian.

### Satu sumber untuk status dan format

- `Lib/tone.js` — satu-satunya pemetaan status → nada warna
  (`ORDER_TONE`, `COLOR_TONE`, `THEME_TONE`, `TIER_TONE`, `URGENCY_EDGE`).
  Halaman **tidak boleh** mendefinisikan konstanta `TONE` sendiri; dulu ada
  enam versi yang isinya tidak pernah persis sama.
- `Lib/format.js` — `rupiah`, `angka`, `tanggal`, `tanggalPanjang`, `waktu`,
  `sisaHari`. Satu format untuk seluruh aplikasi.

### Aturan state

Setiap komponen interaktif wajib punya lima keadaan: default, hover, focus
(outline `brass-600`, offset 2 px), active, disabled. Tidak boleh hanya mengandalkan warna
untuk membedakan — tambahkan ikon atau teks.

### Aturan kosong & muat

Setiap tabel dan daftar wajib punya *empty state* dan *skeleton*. Tidak boleh
ada layar kosong tanpa penjelasan.

---

## 6. Ikon

Lucide (`lucide-vue-next`), ukuran 16/18/20/24, stroke 1.75. Ikon dekoratif
diberi `aria-hidden`; ikon yang berdiri sendiri sebagai tombol wajib punya
`aria-label` dan kotak sentuh 44×44 px.

Satu set ikon saja, dan satu gaya (outline) untuk seluruh etalase dan dasbor.
Kotak penampung ikon memakai **tinta** (`bg-brand-800` + ikon `brass-300`),
bukan krem muda: di atas kartu putih bidang krem nyaris tidak terlihat
sehingga ikonnya terbaca melayang tanpa penampung.
**Emoji tidak pernah dipakai sebagai ikon** — termasuk `✓` dan `—` di daftar
fitur paket, yang sekarang memakai `Check` dan `Minus`.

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

- Latar kertas `--color-neutral-50`, bukan putih murni. Ini yang memberi kesan
  hangat.
- Setiap halaman punya **titik gelap**: bilah atas dan kaki halaman di
  etalase, sidebar di admin. Halaman yang seluruhnya krem dan putih tidak
  punya jangkar dan terbaca sebagai draf.
- Garis tipis, bukan bayangan tebal, untuk memisahkan blok: `neutral-200` di
  tepi, `--color-line` di dalam.
- Foto undangan ditampilkan dalam bingkai HP (`UiPhoneFrame`) agar pengunjung
  langsung paham produknya dilihat di ponsel.
- Ornamen kuningan hanya sebagai garis pemisah tipis, eyebrow, atau penanda
  aktif — tidak pernah sebagai blok penuh.
- Satu aksi utama per layar. Tombol primary tidak muncul dua kali
  berdampingan; aksi pendamping memakai `secondary`, aksi tersier `ghost`.
- Label kecil di atas judul section memakai utilitas `.eyebrow`; garis ornamen
  memakai `.rule-brass`; bidang gelap memakai `.surface-ink`. Semuanya ada di
  `@layer components`, bukan ditulis ulang per halaman.
- Di kartu harga, **angkanya** yang besar, nama paketnya jadi `.eyebrow`.
  Yang dibandingkan orang adalah harganya; nama paket hanya label. Versi lama
  menulis nama paket sebagai `h2` sehingga ia ikut mendapat Cormorant pada
  22 px — persis kasus yang dilarang §2.
