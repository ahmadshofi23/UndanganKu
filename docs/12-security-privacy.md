# 12 — Keamanan & Privasi

Undangan memuat nama lengkap, nama orang tua, alamat gedung, tanggal rumah
kosong, dan nomor rekening keluarga. Ini data pribadi orang lain yang dititipkan
ke Anda — bukan sekadar konten marketing.

## 1. Token

| Token | Panjang | Alfabet | Masa berlaku |
|---|---|---|---|
| `guests.token` | 10 | base62 | Mengikuti undangan |
| `invitation_links.token` (data) | 43 | base62 (32 byte) | 30 hari, dapat diperpanjang |
| `invitation_links.token` (review) | 43 | base62 | 14 hari |
| `orders.code` | 5 | base32 tanpa I/O/0/1 | — |

Semua dibangkitkan dengan `random_bytes()`, bukan `rand()`, `uniqid()`, atau
turunan waktu. Token tamu 10 karakter base62 = 8,4 × 10¹⁷ kemungkinan, cukup
karena satu undangan hanya punya ratusan tamu dan ada rate limit.

**Kode pesanan bukan kredensial.** `/cek-pesanan` wajib kode **dan** nomor
telepon, agar orang tidak bisa mencoba-coba kode dan melihat data orang lain.

Magic link dapat dicabut (`revoked_at`) kapan saja dari dashboard. Pencabutan
berlaku seketika, tidak menunggu kedaluwarsa.

## 2. Indeks mesin pencari

```html
<meta name="robots" content="noindex, nofollow">
```

Wajib di **setiap** halaman undangan, portal data, dan halaman review.
`robots.txt`:

```
User-agent: *
Allow: /$
Allow: /tema
Allow: /paket
Allow: /cek-pesanan
Disallow: /
```

`sitemap.xml` hanya memuat landing, katalog, detail tema, dan paket. Tidak
pernah memuat slug undangan.

Kompetitor yang diperiksa membiarkan undangannya terindeks. Jangan ikuti.
Nama orang tua dan alamat gedung tidak layak muncul di hasil pencarian.

## 3. Rate limit & anti-spam

| Endpoint | Batas | Tambahan |
|---|---|---|
| `POST /rsvp` | 5/menit per IP, 1/10 detik per token | Honeypot `website`, cek panjang pesan |
| `GET /api/slug-check` | 30/menit per IP | |
| `POST /pesan` | 5/jam per IP | |
| Login admin | 5 percobaan/menit, lalu kunci 15 menit | |
| `POST /isi/{token}/media` | 60/jam per token | |
| `POST /scan/{code}/auth` | 10/jam per IP | |

Honeypot: input bernama `website`, disembunyikan dengan
`position:absolute;left:-9999px`, bukan `type="hidden"` (bot mengisi keduanya,
tapi `hidden` juga diabaikan beberapa bot). Bila terisi → kembalikan 201 palsu
tanpa menyimpan, agar bot tidak tahu terdeteksi.

Deteksi spam ucapan: > 3 kiriman dari `ip_hash` sama dalam 10 menit ditandai
`is_approved = false` otomatis, apa pun pengaturan moderasi.

## 4. Data pribadi

| Data | Perlakuan |
|---|---|
| IP tamu | Disimpan sebagai `SHA-256(ip + APP_KEY)`, **tidak pernah mentah** |
| User agent | Hash, hanya untuk deteksi duplikat |
| Nama tamu dari `?to=` mentah | **Tidak pernah disimpan**, hanya ditampilkan |
| Nomor telepon customer | Disimpan, dipakai verifikasi `/cek-pesanan` |
| Nomor telepon tamu | Opsional, hanya untuk generate link WhatsApp |
| Nomor rekening | Disimpan apa adanya (memang untuk ditampilkan), tapi tidak di HTML awal |
| Bukti transfer | Disk privat, diakses lewat route bertanda tangan, tidak pernah URL publik |

Nama mentah dari `?to=` disanitasi sebelum ditampilkan: tag HTML dibuang, emoji
dan karakter kendali dibuang, dipotong 60 karakter, hanya huruf, spasi, titik,
koma, dan apostrof yang dipertahankan. Di-escape saat render (Blade `{{ }}`,
bukan `{!! !!}`).

## 5. Unggahan

- Jenis diperiksa dari **isi berkas** (`finfo`), bukan ekstensi atau
  `Content-Type` kiriman klien.
- Nama berkas diacak total; nama asli hanya disimpan di kolom caption bila perlu.
- Disimpan di disk yang tidak mengeksekusi PHP; disajikan lewat route atau CDN,
  bukan dari `public/` langsung.
- Metadata EXIF dibuang saat membuat varian — **foto prewedding sering memuat
  koordinat GPS lokasi pemotretan.**
- SVG tidak diterima sebagai unggahan pengguna (dapat memuat skrip). Ornamen SVG
  hanya dari aset platform.
- Batas: gambar 10 MB, audio 8 MB, jumlah mengikuti paket.

## 6. Nomor rekening

Tidak dirender di HTML awal. Diambil lewat `GET /api/invitations/{slug}/gifts`
saat modal amplop pertama dibuka. Alasannya: HTML undangan bisa disimpan, dibagi
ulang, atau diambil otomatis; nomor rekening keluarga tidak perlu ikut tersebar
ke setiap penyalin halaman.

Endpoint ini tetap publik (tamu harus bisa melihatnya), tapi punya rate limit
30/menit per IP dan tidak tersedia untuk undangan yang belum terbit.

## 7. Autentikasi admin

- Password minimal 12 karakter, dicek terhadap daftar bocoran
  (`Password::uncompromised()`).
- Sesi: `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`, idle 8 jam.
- 2FA (TOTP) di Fase 2 — wajib untuk peran `admin`.
- `users.is_active = false` mencabut akses seketika; akun tidak pernah dihapus
  agar jejak `order_events` tetap dapat dirujuk.

## 8. Otorisasi

- Policy per model: `InvitationPolicy`, `OrderPolicy`, `ThemePolicy`.
- Matriks peran di dokumen 08 §10 adalah sumber kebenarannya.
- Setiap route admin diperiksa policy, bukan hanya middleware `auth` —
  editor tidak boleh menyentuh harga meski tahu URL-nya.

## 9. Header HTTP

```
Content-Security-Policy: default-src 'self';
  img-src 'self' data: https:;
  media-src 'self';
  font-src 'self';
  script-src 'self';
  style-src 'self' 'unsafe-inline';   # blok token tema
  frame-src https://www.youtube-nocookie.com;
  connect-src 'self';
  frame-ancestors 'none'
Referrer-Policy: strict-origin-when-cross-origin
X-Content-Type-Options: nosniff
Strict-Transport-Security: max-age=31536000; includeSubDomains
Permissions-Policy: geolocation=(), camera=(self), microphone=()
```

`camera=(self)` diperlukan untuk scanner QR di Fase 4.
`style-src 'unsafe-inline'` hanya untuk blok token tema; selain itu tidak ada
style inline.

## 10. Retensi & penghapusan

| Data | Retensi |
|---|---|
| `invitation_visits` | 90 hari, dipangkas `undanganku:pangkas` tiap 03.30 WIB |
| Undangan `expired` | Data tetap; media dipindah ke penyimpanan dingin setelah 180 hari — **belum diimplementasikan**, menunggu penyimpanan dingin yang sungguhan |
| Undangan dihapus (soft delete) | Dipermanenkan setelah 30 hari oleh `undanganku:pangkas`, berikut medianya |
| Bukti transfer | 2 tahun (keperluan pembukuan) |
| `order_events` | Permanen |
| Log aplikasi | 30 hari, tanpa PII |

Customer berhak meminta penghapusan undangan beserta data tamunya; admin
menjalankannya dari dashboard, dan penghapusan mencakup media di disk.

## 11. Yang tidak boleh ditulis ke log

Nomor telepon, nama tamu, nomor rekening, isi ucapan, token apa pun, IP mentah.
Log hanya memuat id dan kode pesanan.

## 12. Hak cipta musik

Unggahan musik mandiri berisiko melanggar hak cipta. Mitigasi:
- Sediakan pustaka musik berlisensi/bebas royalti sebagai pilihan utama.
- Unggahan mandiri memunculkan konfirmasi bahwa customer bertanggung jawab atas
  hak pakainya, dicatat di `order_events`.
- Syarat & ketentuan menyebut ini eksplisit.


## 12. Status retensi — 30 Desember 2026

Tabel §10 ditulis saat perencanaan dan selama ini belum berjalan: tidak
ada job terjadwal sama sekali kecuali pengingat dan cadangan, sehingga
`invitation_visits` tumbuh selamanya. Catatan siapa membuka undangan
siapa tersimpan tanpa batas waktu, persis kebalikan dari yang dijanjikan
halaman ini.

`undanganku:pangkas` sekarang menjalankan dua baris pertama tabel itu,
terjadwal tiap hari pukul 03.30 WIB — jam tersepi untuk tamu, dan
penghapusan baris kunjungan menyentuh tabel yang sama dengan pencatatan
kunjungan.

Dua hal yang sengaja tidak dilakukan perintah itu:

- **`view_count` tidak dikurangi.** Angka itu total sepanjang masa yang
  ditampilkan ke customer; memangkas riwayat tidak berarti kunjungannya
  tidak pernah terjadi.
- **Berkas yang dipakai undangan lain tidak dihapus.** Data demo memakai
  berkas bersama di bawah `demo/`; menghapusnya karena satu undangan
  dibuang akan membuat undangan lain kehilangan gambarnya, dan itu tidak
  bisa dibatalkan.

Baris "penyimpanan dingin 180 hari" masih belum dikerjakan: belum ada
penyimpanan dingin untuk dituju.
