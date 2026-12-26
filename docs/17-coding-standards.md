# 17 — Standar Koding

## Prinsip

1. **Dokumen dulu, kode kemudian.** Setiap PR menyebut nomor dokumen acuannya.
2. **Data undangan tidak boleh tahu soal tema.** Tidak ada kolom, model, atau
   query data undangan yang menyebut nama tema atau varian.
3. **Tema tidak boleh menyimpan data.** Konfigurasi tema hanya berisi tampilan.
4. **Halaman undangan tidak boleh melambat karena fitur dashboard.** Dua bundle
   terpisah, tidak boleh saling impor.

## Penamaan

| Hal | Konvensi | Contoh |
|---|---|---|
| Tabel | snake_case, jamak | `invitation_persons` |
| Kolom | snake_case | `expires_at`, `opened_count` |
| Kolom boolean | awalan `is_`/`has_` | `is_vip`, `has_livestream` |
| Kolom waktu | akhiran `_at` | `published_at` |
| Model | PascalCase tunggal | `InvitationPerson` |
| Enum PHP | PascalCase, backed string | `OrderStatus::WaitingData` |
| Route name | titik, dari umum ke khusus | `admin.invitations.guests.index` |
| Komponen Vue | PascalCase | `GuestImportDialog.vue` |
| Blade partial section | `{section}-{variant}` | `cover-arch.blade.php` |
| Key section | snake_case tunggal | `bottomnav`, `turut_mengundang` |
| CSS variable tema | awalan `--uk-` | `--uk-color-primary` |

## Aturan Laravel

- **Enum untuk setiap status.** Tidak ada string status mentah di kode.
- **Form Request untuk setiap input.** Tidak ada `$request->all()`.
- **State machine terpusat.** Perubahan `orders.status` hanya lewat
  `OrderStateMachine`, yang memvalidasi transisi dan menulis `order_events`.
- **Query scope untuk filter berulang.** `Invitation::published()`,
  `->notExpired()`.
- **Eager loading wajib** di halaman undangan. Satu halaman = satu rangkaian
  query yang terhitung. Larastan + `preventLazyLoading()` aktif di dev.
- **Tidak ada logika bisnis di controller.** Controller memanggil Service.
- **Job untuk semua yang lambat**: proses gambar, kirim notifikasi, impor tamu
  di atas 100 baris, ekspor.
- **Uang disimpan sebagai integer rupiah**, bukan float, bukan desimal.

## Aturan Vue

- `<script setup lang="ts">`, Composition API.
- Props diketik eksplisit, tanpa `any`.
- Tidak ada panggilan `fetch` langsung di komponen — lewat composable.
- Komponen di atas 200 baris dipecah.
- Dialog, tabel, dan form memakai komponen dasar bersama di
  `Components/Ui/`, tidak menulis ulang per halaman.

## Aturan halaman undangan

- Tidak boleh ada permintaan jaringan sebelum tombol "Buka Undangan" ditekan,
  kecuali CSS, font, dan gambar cover.
- Setiap section adalah partial Blade mandiri yang hanya menerima data yang ia
  butuhkan dari `RenderContext` — tidak mengakses model langsung.
- Animasi lewat satu composable Intersection Observer, hormati
  `prefers-reduced-motion`.
- Tidak boleh ada teks yang di-hardcode dalam bahasa Indonesia di dalam partial;
  semua lewat `settings.locale` dan berkas bahasa.

## Git

- Branch: `feat/`, `fix/`, `chore/`, `docs/`.
- Commit: imperatif, Bahasa Inggris, satu perubahan logis per commit.
- PR wajib: lolos Pint, Larastan level 6, dan Pest. Deskripsi menyebut dokumen
  acuan dan cara mengujinya manual.

## Definisi selesai untuk satu fitur

1. Kode + test (Feature minimal, Unit untuk logika murni)
2. Larastan dan Pint bersih
3. Dokumen terkait diperbarui bila perilakunya berbeda dari dokumen
4. Diuji manual di viewport 375 px
5. Untuk fitur halaman undangan: anggaran performa dokumen 11 masih terpenuhi
