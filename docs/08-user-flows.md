# 08 — Alur Kerja & State Machine

## 1. State machine pesanan

```
            ┌──────────┐
            │ inquiry  │ ← form pemesanan web
            └────┬─────┘
                 │ admin catat pembayaran
            ┌────▼─────┐
            │   paid   │
            └────┬─────┘
                 │ sistem buat magic link
         ┌───────▼────────┐
         │  waiting_data  │ ──── pengingat H+3, H+7, H+14
         └───────┬────────┘
                 │ customer tekan "Kirim ke Admin"
         ┌───────▼────────┐
         │ data_received  │
         └───────┬────────┘
                 │ admin mulai mengerjakan
         ┌───────▼────────┐        minta revisi
         │  in_progress   │◄──────────────────┐
         └───────┬────────┘                   │
                 │ admin minta review         │
         ┌───────▼────────┐                   │
         │   in_review    │───────────────────┘
         └───────┬────────┘
                 │ customer setujui
         ┌───────▼────────┐
         │   approved     │
         └───────┬────────┘
                 │ admin terbitkan
         ┌───────▼────────┐
         │   published    │
         └───────┬────────┘
                 │ expires_at terlewat (job harian)
         ┌───────▼────────┐
         │    expired     │ ──── perpanjangan → published
         └───────┬────────┘
                 │ admin arsipkan
         ┌───────▼────────┐
         │    archived    │
         └────────────────┘

cancelled: bisa dari inquiry, paid, waiting_data (admin, wajib isi alasan)
```

### Tabel transisi yang sah

| Dari | Ke yang diizinkan | Pelaku | Syarat |
|---|---|---|---|
| `inquiry` | paid, cancelled | admin | — |
| `paid` | waiting_data, cancelled | sistem/admin | Ada `payment_records` |
| `waiting_data` | data_received, in_progress, cancelled | customer/admin | — |
| `data_received` | in_progress | admin | — |
| `in_progress` | in_review | admin | `invitation.status` siap, cover ada |
| `in_review` | in_progress, approved | customer/admin | — |
| `approved` | published | admin | Slug final tersedia, `og_image` jadi |
| `published` | expired, archived | sistem/admin | — |
| `expired` | published, archived | admin | Perpanjangan dicatat |
| `cancelled` | archived | admin | — |

Transisi di luar tabel ini ditolak 422 oleh `OrderStateMachine`. Setiap transisi
menulis `order_events`. Status `invitations` mengikuti, tidak diatur terpisah.

### Catatan khusus

- `waiting_data → in_progress` langsung diizinkan untuk kasus Fase 1, di mana
  admin menerima data lewat WhatsApp dan mengetik sendiri tanpa portal.
- `in_review → in_progress` menambah `revisions_used`. Bila sudah mencapai
  `package.max_revisions`, admin tetap bisa melanjutkan tapi sistem mencatat
  "revisi melebihi kuota" di `order_events` sebagai bahan negosiasi.
- Pindah ke `published` menjalankan: hapus watermark, set `published_at`,
  hitung `expires_at = published_at + package.duration_days`, generate token
  semua tamu yang belum punya, bangun `og_image`, dan kirim notifikasi.

---

## 2. Alur pengunjung → pesanan

```
Landing  →  Katalog tema  →  Demo tema (?to=Nama Contoh)
                                   │
                                   ▼
                            Form pemesanan
                      (cek slug realtime, pilih paket)
                                   │
                        POST /pesan  →  orders: inquiry
                                   │    slug dikunci 48 jam
                                   ▼
                      Redirect wa.me dengan pesan terisi
                                   │
                        ┌──────────┴──────────┐
                        ▼                     ▼
                Customer lanjut          Customer hilang
                  di WhatsApp                  │
                        │            slug_reserved_until lewat
                        │            → job melepas slug
                        ▼            → order tetap `inquiry` untuk
                 admin catat lunas      bahan follow-up
```

**Kenapa pesanan dicatat meski bayar lewat WhatsApp:** kode pesanan adalah
penghubung antara obrolan dan sistem. Tanpanya slug tidak terkunci, data harus
diketik ulang, dan tidak ada jejak untuk follow-up.

---

## 3. Alur customer menyetor data

```
Terima link /isi/{token}
        │
        ▼
Wizard 8 langkah ── autosave tiap perubahan (PATCH, 204)
        │           checklist kelengkapan di sidebar
        │           bisa tutup & buka lagi kapan saja
        ▼
Semua field wajib terisi → tombol "Kirim ke Admin" aktif
        │
        ▼
POST /isi/{token}/submit
        │
        ├─ validasi ketat (field wajib, minimal 1 acara, minimal 1 foto)
        ├─ orders: waiting_data → data_received
        ├─ portal jadi read-only
        └─ notifikasi admin
```

Langkah wizard: `persons → events → gallery → story → gift → music → guests →
settings`. Langkah `story`, `gift`, dan `guests` boleh dilewati; sisanya wajib.

Validasi longgar saat autosave, ketat saat submit — customer tidak boleh
terblokir di tengah pengisian.

Pengingat otomatis: H+3, H+7, H+14 setelah `waiting_data` bila belum ada
aktivitas. Setelah H+14 berhenti dan admin diberi tahu untuk menghubungi manual.

---

## 4. Alur produksi oleh admin

```
data_received
      │
      ▼
Buka editor undangan
      ├─ Data customer sudah terisi; admin merapikan ejaan, crop foto,
      │  memperbaiki koordinat peta
      ├─ Pilih/ganti tema  → theme_version_id
      ├─ Atur section: aktif, urutan, varian, opsi
      ├─ Override warna/font bila customer minta
      └─ Live preview di UiPhoneFrame, 375×812
      │
      ▼
Checklist pra-review otomatis:
      ☐ Foto cover ada
      ☐ Minimal 1 acara dengan venue & waktu
      ☐ Acara utama ditandai
      ☐ Nama panggilan kedua mempelai terisi
      ☐ Semua section aktif memenuhi `requires`
      ☐ og_image sudah dibuat
      │
      ▼
"Minta Review" → in_review, magic link review terkirim
```

---

## 5. Alur review & revisi

```
Customer buka /review/{token}
      │
      ├─ Melihat undangan penuh dengan watermark "PREVIEW"
      ├─ Panel mengambang: "Minta revisi di bagian ini" per section
      └─ Melihat sisa jatah revisi
      │
      ├─────────── Setujui ──────────► approved
      │
      └─── Minta revisi (≥1 catatan) ─► in_progress
                                        revisions_used++
                                        catatan jadi checklist di dashboard
```

Catatan revisi disimpan sebagai `order_events` dengan `actor_type = client` dan
`note` berisi JSON `[{section, note}]`.

---

## 6. Alur distribusi ke tamu

```
published
    │
    ▼
Admin/customer buka Manajemen Tamu
    ├─ Impor tamu (manual / paste / CSV)
    ├─ Atur kategori, kuota, nomor meja
    └─ Setiap tamu otomatis dapat token 10 karakter
    │
    ▼
Halaman "Pesan WhatsApp"
    ├─ Template per kategori, placeholder {nama}, {link}, {acara}, {tanggal}
    ├─ Tiap baris punya tombol Kirim (wa.me) dan Salin Link
    └─ Setelah diklik, wa_sent_at ditandai
    │
    ▼
Kolom "Dibuka" terisi saat tamu membuka link
```

---

## 7. Alur tamu

```
Buka link dari WhatsApp
      │  (pratinjau: foto cover + nama mempelai + tanggal)
      ▼
Resolusi ?to=  →  token cocok?  ──ya─► tamu terdaftar
      │                               (pelacakan, QR, nomor meja aktif)
      └──tidak─► nama mentah disanitasi
                 (tampil normal, tanpa pelacakan)
      │
      ▼
Cover terkunci: "Kepada Yth. {nama}" + tombol Buka Undangan
      │  scroll terkunci, tidak ada request jaringan selain cover
      ▼
Tombol ditekan:
      ├─ musik dimuat & diputar
      ├─ kunci scroll dilepas
      ├─ kunjungan dicatat (job, async)
      └─ gulir halus ke section berikutnya
      │
      ▼
Gulir: profil → countdown → acara → peta → story → galeri → dresscode
      │
      ▼
RSVP + ucapan (satu form)  →  POST /rsvp  →  muncul di daftar
      │
      ▼
Amplop digital (modal)  →  salin rekening / unduh QRIS
      │
      ▼
Bagikan · Simpan ke kalender · (Fase 4) QR check-in
```

---

## 8. Alur hari H (Fase 4)

```
Petugas buka /scan/{code}  →  masukkan PIN  →  sesi petugas aktif
      │
      ▼
Scan QR tamu  →  POST /checkin  →  tampil: nama, kategori, meja, kuota
      │                              sudah pernah? tetap ditampilkan,
      │                              petugas yang memutuskan
      ▼
Rekap hadir realtime di dashboard
      │
      ▼
Ekspor daftar hadir (XLSX)
```

---

## 9. Alur pascaacara

| Waktu | Kejadian |
|---|---|
| H+1 | Rekap dikirim ke customer: jumlah pembuka, RSVP, semua ucapan |
| H+1 | Ucapan bisa diekspor PDF (Fase 2) |
| `expires_at` − 7 hari | Pengingat perpanjangan |
| `expires_at` | Status `expired`, halaman jadi "Masa aktif berakhir" |
| `expires_at` + 180 hari | Media dipindah ke arsip dingin, data tetap |
| 90 hari | `invitation_visits` dipangkas |

---

## 10. Peran dan hak

| Aksi | admin | editor |
|---|---|---|
| Lihat pesanan | ✓ | ✓ |
| Ubah status pesanan | ✓ | ✓ |
| Catat pembayaran | ✓ | — |
| Edit undangan | ✓ | ✓ |
| Terbitkan undangan | ✓ | ✓ |
| Kelola tamu | ✓ | ✓ |
| Moderasi ucapan | ✓ | ✓ |
| Kelola tema & versi | ✓ | ✓ |
| Publish versi tema | ✓ | — |
| Kelola paket & harga | ✓ | — |
| Kelola promo | ✓ | — |
| Kelola pengguna | ✓ | — |
| Lihat laporan keuangan | ✓ | — |
| Hapus undangan | ✓ | — |
