# 09 — Spesifikasi Dashboard Admin

Semua halaman memakai layout `AdminLayout`: sidebar kiri (desktop) / drawer
(mobile), topbar dengan pencarian global dan notifikasi.

Pencarian global mencari: kode pesanan, nama client, nomor telepon, slug
undangan, nama tamu.

---

## 1. `/admin` — Ringkasan

**Baris statistik** (`UiStat`):
- Pesanan baru (status `inquiry`) — 7 hari terakhir
- Perlu dikerjakan (`data_received` + `in_progress`)
- Menunggu review customer (`in_review`)
- Pendapatan bulan ini (jumlah `payment_records`)

**Panel "Acara Terdekat"** — ini deadline sebenarnya, bukan tanggal pesanan.
Daftar undangan dengan `event_date` ≤ 30 hari, diurutkan menaik, dengan
penanda merah bila statusnya belum `published`. Ini panel paling penting di
seluruh dashboard.

**Panel "Butuh Tindakan"**:
- Pesanan `waiting_data` lebih dari 7 hari
- Undangan `published` yang akan kedaluwarsa dalam 14 hari
- Ucapan menunggu moderasi
- Media yang gagal diproses

**Grafik** sederhana: pesanan per bulan 6 bulan terakhir (batang), tema terlaris
(daftar, bukan pie).

---

## 2. `/admin/pesanan` — Papan Kanban

Kolom = status. Kartu dapat diseret antarkolom; perpindahan memanggil
`POST /status` dan ditolak dengan toast bila transisi tidak sah.

**Isi kartu:** kode pesanan · nama client · nama acara · tanggal acara dengan
hitung mundur ("23 hari lagi") · paket · badge tema · avatar penanggung jawab ·
penanda revisi bila `revisions_used > 0`.

**Pewarnaan tepi kartu berdasar urgensi**, bukan status:
- Merah: acara < 7 hari dan belum `published`
- Kuning: acara < 14 hari dan belum `published`
- Normal: selainnya

**Filter:** jenis acara, paket, rentang tanggal acara, penanggung jawab,
"hanya yang mendesak".

**Tampilan alternatif:** tabel, untuk yang lebih suka daftar. Toggle disimpan
di preferensi pengguna.

---

## 3. `/admin/pesanan/{order}` — Detail Pesanan

Tiga kolom di desktop, bertumpuk di mobile.

**Kolom kiri — Identitas**
Kode pesanan (`UiCopyField`) · client (nama, telepon dengan tombol WhatsApp,
email, Instagram) · paket & harga · promo · total · tanggal acara.

**Kolom tengah — Linimasa**
`order_events` terurut turun, menampilkan pelaku, waktu, catatan. Catatan revisi
dari customer ditampilkan sebagai daftar tercentang, bukan blok teks.

**Kolom kanan — Tindakan**
- Tombol transisi status yang sah saja (sisanya tidak ditampilkan, bukan
  ditampilkan nonaktif)
- "Catat Pembayaran" → dialog: nominal, metode, tanggal, unggah bukti, catatan
- "Buat/Salin Link Data" → `UiCopyField` + tombol "Kirim via WhatsApp"
- "Buka Editor Undangan"
- "Batalkan" (wajib alasan)
- Catatan internal (textarea autosave)

**Peringatan di atas halaman** bila: acara < 7 hari dan belum terbit, kuota
revisi terlampaui, atau data customer belum masuk padahal sudah lunas > 7 hari.

---

## 4. `/admin/undangan/{invitation}/edit` — Editor Undangan

Dua panel: kiri form, kanan pratinjau `UiPhoneFrame` yang diperbarui dengan
debounce 400 ms.

**Tab kiri:**

| Tab | Isi |
|---|---|
| Data | Mempelai, acara, galeri, story, amplop, musik — field dari `field_schema` |
| Tampilan | Pilih tema & versi · daftar section (toggle aktif, drag urutan, pilih varian, opsi per section) · override warna & font |
| Pengaturan | Slug, judul, bahasa, disclaimer nama, RSVP aktif, moderasi ucapan, live streaming, filter IG, turut mengundang, dresscode |
| Tamu | Ringkas; tautan ke halaman tamu penuh |
| SEO | `og:title`, `og:description`, pilih/unggah `og:image` 1200×630, pratinjau kartu WhatsApp |

**Checklist pra-review** selalu terlihat di bawah pratinjau, dengan tautan
langsung ke field yang kurang.

**Peringatan section dilewati:** bila section aktif tapi `requires`-nya tidak
terpenuhi, muncul baris kuning "Section Galeri tidak tampil — belum ada foto".

**Tombol:** Simpan Draf · Pratinjau di Tab Baru · Minta Review · Terbitkan ·
Duplikat.

---

## 5. `/admin/undangan/{invitation}/tamu` — Manajemen Tamu

**Toolbar:** Tambah Tamu · Impor · Ekspor · Kelola Kategori · Buat QR (Fase 4).

**Tabel:** nama · kategori (badge berwarna) · telepon · kuota · nomor meja ·
VIP · status dibuka (ikon + waktu) · status RSVP (badge) · aksi.

**Filter:** kategori · sudah/belum dibuka · sudah/belum dikirim WA ·
sudah/belum RSVP · VIP.

**Aksi massal:** ubah kategori, ubah kuota, hapus, tandai sudah dikirim.

**Dialog impor:** tiga tab — Tempel Teks, Unggah CSV/XLSX, Tambah Manual.
Pratinjau 10 baris pertama dengan pemetaan kolom sebelum dieksekusi. Duplikat
(nama sama dalam satu undangan) ditandai dan dilewati, bukan ditolak semua.

**Ringkasan di atas tabel:** total tamu · sudah membuka · hadir · tidak hadir ·
ragu · total headcount. Angka headcount inilah yang dipakai customer untuk
katering.

---

## 6. `/admin/undangan/{invitation}/tamu/pesan` — Generator Pesan

**Editor template** dengan placeholder yang bisa diklik untuk disisipkan:
`{nama}`, `{link}`, `{acara}`, `{tanggal}`, `{waktu}`, `{tempat}`, `{mempelai}`.
Pratinjau langsung memakai tamu pertama.

Template bisa disimpan per kategori. Template bawaan ada di dokumen 18.

**Tabel kirim:** nama · kategori · pratinjau pesan (terpotong) · tombol **Kirim**
(membuka `wa.me` di tab baru dan menandai `wa_sent_at`) · tombol **Salin Link**.

**Mode kirim berurutan:** tombol "Kirim Berikutnya" yang membuka satu per satu
dan otomatis maju — karena `wa.me` tidak bisa dikirim massal tanpa WhatsApp
Business API. Jangan menjanjikan kirim massal otomatis.

---

## 7. `/admin/undangan/{invitation}/ucapan` — Moderasi

Tabel: nama · kehadiran · jumlah · pesan · waktu · IP (hash, hanya 8 karakter
pertama) · aksi (setujui, sematkan, hapus).

Filter: menunggu moderasi · hadir/tidak/ragu · ada pesan/tanpa pesan.

Deteksi spam sederhana: lebih dari 3 kiriman dari `ip_hash` sama dalam 10 menit
ditandai otomatis.

---

## 8. `/admin/tema` — Daftar Tema

Grid kartu: thumbnail · nama · kategori · tier · jumlah pemakaian · status ·
versi terbit · tombol Demo dan Builder.

Aksi: Buat Tema Baru · Duplikat Tema · Pensiunkan (`retired`, tidak muncul di
katalog tapi undangan lama tetap jalan).

## 9. `/admin/tema/{theme}/versi/{version}` — Theme Builder (Fase 3)

Tiga kolom: daftar section (kiri, dapat diseret) · opsi section terpilih
(tengah) · pratinjau `UiPhoneFrame` dengan `sample_data` jenis acara (kanan).

Panel token di tab terpisah: warna (color picker + input hex), font (dropdown
dari daftar font platform), radius, ornamen, animasi.

**Pemeriksa kontras** berjalan langsung; publish diblokir bila gagal
(dokumen 07).

Tombol: Simpan Draf · Pratinjau · Publish Versi (naikkan nomor versi, isi
changelog) · Bandingkan dengan Versi Terbit.

---

## 10. `/admin/paket` · `/admin/promo`

Tabel paket dengan **dialog sunting**, bukan form inline di dalam sel: satu
paket punya sebelas kolom yang bisa disunting, enam di antaranya centang
fitur, dan dijejalkan ke dalam baris tabel tidak ada satu pun yang masih
terbaca di ponsel. Di bawah tabelnya, matriks fitur per paket.

`theme_tier` diatur di sini, dan di sinilah tier yang dipilih saat membuat
tema (§8) mendapat artinya: paket tier X membuka tema tier <= X. Dropdown
tiernya menyebutkan isinya — "Premium (Basic, Premium)" — karena aturan itu
selain di situ hanya hidup di `ThemeTier::allows`.

Mengubah harga paket **tidak** mengubah pesanan yang sudah ada —
`orders.amount` menyimpan harga saat pemesanan.

Paket **tidak pernah dihapus**, hanya dinonaktifkan: `orders.package_id`
menunjuk ke sini dan laporan §11 membacanya. Karena itu paket nonaktif tetap
tampil di daftar, tidak seperti tema pensiun di §8 — kalau ia ikut
disembunyikan, tidak ada lagi cara mengaktifkannya tanpa menyentuh kode.
Slugnya juga tetap meski namanya berubah; ia dipakai di `/paket` dan di form
pesanan.

`/admin/promo` belum ada. Tabel `promo_codes` sudah terpakai saat memesan,
tapi isinya hanya bisa diubah langsung di basis data — tidak ada seedernya.

## 11. `/admin/laporan`

- Pendapatan per bulan (dari `payment_records`)
- Pesanan per status
- Tema terlaris
- Rata-rata waktu dari `paid` ke `published`
- Rata-rata jumlah revisi per paket
- Tingkat pembukaan undangan (tamu membuka / total tamu)

Semua bisa diekspor XLSX.

## 12. `/admin/pengguna`

Daftar, undang pengguna baru, ubah peran, nonaktifkan. Tidak ada hapus — hanya
`is_active = false`, agar `order_events.actor_id` tetap bisa dirujuk.
