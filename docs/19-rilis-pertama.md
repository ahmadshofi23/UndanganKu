# 19 — Rilis pertama: domain, VPS, DNS, Resend

Panduan sekali pakai untuk membawa UndanganKu dari laptop ke server.
Diikuti **berurutan**: langkah 5 gagal kalau 1–4 belum selesai.

Dokumen 15 menjelaskan *mengapa* tiap pilihan diambil. Yang di sini
hanya *apa yang Anda ketik*.

Sediakan satu tempat aman (password manager) untuk mencatat sambil
jalan. Yang akan terkumpul: kata sandi root VPS, kata sandi basis data,
API key Resend, dan `APP_KEY`. Jangan satu pun dari ini masuk ke git,
chat, atau catatan biasa.

---

## Langkah 1 — Beli domain

Ini yang menahan paling banyak hal: TLS, domain kustom pelanggan, dan
email. Kerjakan lebih dulu, karena perubahan DNS butuh waktu menyebar.

Pilihan ekstensi:

| Ekstensi | Harga/tahun | Catatan |
|---|---|---|
| `.com` | ± Rp 150–200 rb | Paling dikenal, tanpa syarat dokumen |
| `.id` | ± Rp 200–250 rb | Paling meyakinkan untuk pasar Indonesia, **perlu KTP** |
| `.my.id` | ± Rp 15–30 rb | Murah, tanpa dokumen, terlihat kurang mapan |

Beli di registrar mana pun yang Anda percaya (Niagahoster, Domainesia,
Rumahweb, Cloudflare). Yang penting: **Anda bisa mengakses panel
DNS-nya sendiri**, karena langkah 3 dan 4 mengandalkan itu.

Catat nama domainnya. Di dokumen ini saya tulis `CONTOH.id` — ganti
semua kemunculannya dengan milik Anda.

> Harga di atas perkiraan per akhir 2026 dan berubah-ubah. Cek di
> registrar masing-masing; jangan jadikan angka ini patokan.

---

## Langkah 2 — Buat VPS di Biznet

Di Biznet Gio, buat instance baru dengan:

| Hal | Nilai | Mengapa |
|---|---|---|
| OS | **Ubuntu 24.04 LTS** | `ops/provision.sh` ditulis untuk ini |
| Spesifikasi | 2 vCPU / 4 GB RAM / ≥ 40 GB | Dokumen 15 §1 |
| Lokasi | Jakarta | Tamu hampir semuanya di Indonesia |
| Akses | **SSH key**, bukan kata sandi | Kata sandi di port 22 akan ditebak terus-menerus |

Kalau belum punya SSH key, di laptop:

```bash
ssh-keygen -t ed25519 -C "undanganku"
```

Tekan Enter untuk lokasi baku, lalu isi passphrase. Kunci publiknya
(yang ditempel ke Biznet) dilihat dengan:

```bash
cat ~/.ssh/id_ed25519.pub
```

Setelah instance jadi, catat **IP publiknya**. Uji dulu bahwa Anda bisa
masuk:

```bash
ssh root@IP_SERVER_ANDA
```

Kalau ini gagal, berhenti di sini — langkah berikutnya semua butuh ini.

---

## Langkah 3 — Arahkan DNS

Di panel DNS registrar (langkah 1), buat dua record:

| Tipe | Nama | Isi |
|---|---|---|
| A | `@` | IP server dari langkah 2 |
| A | `www` | IP server dari langkah 2 |

Tunggu sampai menyebar, lalu periksa dari laptop:

```bash
dig +short CONTOH.id
```

Harus menjawab IP server Anda. Biasanya beberapa menit sampai satu jam;
kalau masih kosong setelah beberapa jam, periksa kembali record-nya.

**Jangan jalankan `systemctl start caddy` sebelum ini menjawab benar.**
Caddy meminta sertifikat begitu dijalankan, dan Let's Encrypt membatasi
jumlah permintaan gagal — gagal berulang kali bisa membuat Anda
menunggu berjam-jam sebelum boleh mencoba lagi.

---

## Langkah 4 — Daftar Resend

Ini yang membuat email benar-benar terkirim. Sampai sekarang semua
email aplikasi hanya masuk file log dan tidak pernah sampai ke siapa
pun.

1. Daftar di [resend.com](https://resend.com) — ada paket gratis yang
   cukup untuk volume awal.
2. Tambahkan domain `CONTOH.id`.
3. Resend menampilkan beberapa record DNS (SPF, DKIM, kadang MX).
   **Salin persis seperti yang ditampilkan** ke panel DNS registrar —
   nilainya dibuat khusus untuk akun Anda, jangan menyalin dari contoh
   mana pun, termasuk dokumen ini.
4. Tunggu statusnya menjadi terverifikasi di dashboard Resend.
5. Buat **API key**, catat di password manager. Kuncinya hanya
   ditampilkan sekali.

Kenapa Resend dan bukan SMTP biasa: penyedia VPS sering memblokir port
25 dan 587 keluar untuk mencegah spam. Resend mengirim lewat HTTPS,
jadi tetap jalan.

Tanpa SPF dan DKIM yang benar, email Anda masuk folder spam. Jangan
lewati langkah 3 di atas.

---

## Langkah 5 — Pasang dan rilis

Mulai dari sini kabari saya; galat pada percobaan pertama hampir pasti
ada, dan lebih cepat dibaca berdua.

Skrip di `ops/` **belum pernah dijalankan di mesin sungguhan** — baru
diperiksa sintaksnya. Perlakukan ini sebagai percobaan, bukan prosedur
yang sudah terbukti.

### 5a. Provisioning

```bash
ssh root@IP_SERVER_ANDA
git clone https://github.com/ahmadshofi23/UndanganKu.git /tmp/undanganku-src
cd /tmp/undanganku-src
```

```bash
sudo UNDANGANKU_DOMAIN=CONTOH.id UNDANGANKU_ACME_EMAIL=anda@CONTOH.id bash ops/provision.sh
```

### 5b. Basis data

Kata sandi di bawah **diganti** dengan yang Anda buat sendiri dan catat
di password manager:

```bash
sudo -u postgres psql -c "CREATE USER undanganku WITH PASSWORD 'GANTI_INI';"
```

```bash
sudo -u postgres psql -c "CREATE DATABASE undanganku OWNER undanganku;"
```

### 5c. Berkas `.env`

```bash
sudo -u undanganku cp /tmp/undanganku-src/ops/env.production.example /var/www/undanganku/shared/.env
sudo -u undanganku nano /var/www/undanganku/shared/.env
```

Yang wajib diisi:

| Kunci | Isi |
|---|---|
| `APP_URL` | `https://CONTOH.id` |
| `DB_PASSWORD` | kata sandi dari 5b |
| `RESEND_API_KEY` | API key dari langkah 4 |
| `MAIL_FROM_ADDRESS` | mis. `halo@CONTOH.id` |
| `ADMIN_EMAIL` | alamat Anda, tujuan pemberitahuan pesanan masuk |
| `SERVER_IP` | IP server; muncul di panel domain kustom |
| `WHATSAPP_ADMIN` | nomor WhatsApp pemesanan, format `62…` |

### 5d. Rilis pertama

```bash
sudo -u undanganku bash /tmp/undanganku-src/ops/deploy.sh
```

Lalu sekali saja, kunci aplikasi dan akun admin:

```bash
cd /var/www/undanganku/current && sudo -u undanganku php artisan key:generate --force
```

```bash
cd /var/www/undanganku/current && sudo -u undanganku php artisan db:seed --force
```

### 5e. Nyalakan Caddy

Hanya setelah `dig +short CONTOH.id` menjawab IP server:

```bash
sudo systemctl start caddy && sudo systemctl status caddy --no-pager
```

Buka `https://CONTOH.id` di peramban. Gembok harus muncul tanpa
peringatan.

### 5f. Ganti kata sandi admin

Seeder membuat admin dengan kata sandi bawaan yang tertulis di repo
publik. **Ganti sebelum apa pun yang lain**: masuk ke `/masuk`, lalu
ubah dari halaman profil.

---

## Langkah 6 — Periksa sebelum dipakai pelanggan

Centang satu per satu; kalau ada yang gagal, jangan lanjut.

- [ ] `https://CONTOH.id` terbuka, gembok hijau, tanpa peringatan
- [ ] Halaman `/tema`, `/paket`, `/cek-pesanan`, `/pesan` terbuka
- [ ] Bisa masuk ke `/masuk` dan kata sandi bawaan sudah diganti
- [ ] `sudo systemctl status undanganku-horizon` → active
- [ ] `sudo systemctl list-timers undanganku-scheduler` → terjadwal
- [ ] Buat satu pesanan uji; email benar-benar masuk ke `ADMIN_EMAIL`
- [ ] Terbitkan satu undangan uji; buka dari **HP sungguhan**, bukan
      simulator peramban
- [ ] `sudo -u undanganku php artisan undanganku:cadangkan` berjalan dan
      menghasilkan berkas
- [ ] **Pulihkan** cadangan itu ke basis data kosong (dokumen 15 §7:
      cadangan yang belum pernah dipulihkan bukan cadangan)

Dua centang terakhir yang paling sering dilewati, dan keduanya hanya
ketahuan bermasalah saat Anda sedang panik membutuhkannya.

---

## Setelah itu: poin 5 dan 6

Dengan server hidup, dua syarat terakhir di definisi selesai
(dokumen 16) bisa diselesaikan **sekaligus**:

- **Poin 5** — diuji di perangkat Android dan iOS sungguhan
- **Poin 6** — satu alur ujung-ke-ujung oleh orang yang bukan developer

Caranya satu: minta seseorang di luar proyek ini — kalau bisa calon
pengantin sungguhan — menjalankan alur penuh dari HP-nya. Pesan lewat
WhatsApp, isi portal, Anda review dan terbitkan, lalu bagikan ke lima
tamu sungguhan dan biarkan mereka RSVP.

Jangan dibimbing. Perhatikan di mana dia berhenti, membaca ulang, atau
bertanya — di situlah letak masalahnya. Roadmap sudah menandai poin 6
sebagai yang paling sering dilewati dan paling sering menemukan
masalah.

---

## Domain kustom pelanggan

Setelah server berjalan, pelanggan dengan paket yang memuat fitur ini
bisa memakai domainnya sendiri. Panel pesanan di admin menampilkan dua
record yang harus mereka pasang:

1. **A record** → IP server (dari `SERVER_IP`)
2. **TXT record** `_undanganku-verify.domain-mereka.com` → token bukti
   kepemilikan

Keduanya wajib. TXT saja membuat tombol verifikasi berhasil sementara
domainnya tetap tidak terbuka — gejala yang menyesatkan. Sertifikat TLS
terbit otomatis saat kunjungan pertama, setelah verifikasi berhasil.
