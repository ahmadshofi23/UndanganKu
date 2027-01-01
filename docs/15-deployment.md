# 15 — Deployment & Operasional

Halaman undangan dibuka paling ramai pada hari acara, sering serentak setelah
pesan WhatsApp disebar. Downtime di hari H tidak bisa diperbaiki belakangan —
acaranya sudah lewat.

## 1. Infrastruktur

| Komponen | Pilihan | Catatan |
|---|---|---|
| Server | VPS Ubuntu 24.04 LTS, 2 vCPU / 4 GB untuk mulai | Biznet Gio (Jakarta): tamu hampir semuanya di Indonesia |
| Web server | **Caddy** + PHP-FPM 8.4 | Lihat §12: TLS domain kustom |
| Database | PostgreSQL 17 | Di server yang sama pada awalnya |
| Cache & Queue | Redis 7 | |
| Penyimpanan media | Disk lokal → Cloudflare R2 saat > 20 GB | R2 tanpa biaya egress |
| CDN | Cloudflare (gratis) | Cache aset & gambar, proteksi dasar |
| Email | Mailgun / Resend | SPF, DKIM, DMARC wajib |
| TLS | Let's Encrypt, perpanjangan otomatis | |

Mengapa bukan serverless: undangan butuh koneksi database persisten, proses
gambar, dan queue — VPS lebih murah dan sederhana pada skala ini.

## 2. Lingkungan

| Nama | Domain | Tujuan |
|---|---|---|
| Lokal | `undanganku.test` | Pengembangan (Herd/Valet) |
| Staging | `staging.undanganku.id` | Uji sebelum rilis, data anonim, `noindex` penuh |
| Produksi | `undanganku.id` | |

Staging memakai basis data hasil salinan produksi yang **dianonimkan**: nama
tamu, telepon, dan nomor rekening diacak oleh perintah
`php artisan db:anonymize`. Jangan pernah menguji dengan data asli pelanggan.

## 3. Pipeline CI/CD (GitHub Actions)

```
push / PR
   ├─ setup PHP 8.4, Node 22
   ├─ composer install --no-dev=false
   ├─ npm ci
   ├─ ./vendor/bin/pint --test
   ├─ ./vendor/bin/phpstan analyse        (Larastan level 6)
   ├─ php artisan test --parallel         (Pest)
   ├─ npm run build
   ├─ npx playwright test                 (E2E + performa + axe)
   └─ gerbang: anggaran performa & aksesibilitas
          │
          ▼ (hanya branch main, setelah semua hijau)
   deploy staging → smoke test → deploy produksi (manual approval)
```

Deploy memakai **Deployer** atau skrip rsync dengan rilis bernomor dan symlink
`current`, sehingga rollback = memindahkan symlink.

## 4. Langkah deploy

```
1. php artisan down --render="errors::503" --retry=30
2. rsync rilis baru
3. composer install --no-dev --optimize-autoloader
4. php artisan migrate --force
5. php artisan config:cache route:cache view:cache event:cache
6. npm run build  (atau kirim hasil build dari CI)
7. php artisan queue:restart
8. symlink current → rilis baru
9. php artisan up
10. smoke test otomatis
```

**Aturan jendela deploy:** tidak boleh deploy pada H−1 sampai H+1 dari acara
mana pun yang terjadwal, kecuali perbaikan darurat. Dashboard menampilkan
peringatan "Ada 3 acara dalam 48 jam ke depan" di halaman rilis.

## 5. Migrasi database

- Harus kompatibel mundur: tambah kolom nullable dulu, isi lewat job, baru
  jadikan wajib di rilis berikutnya.
- Tidak boleh `DROP COLUMN` di rilis yang sama dengan penghentian pemakaiannya.
- Index besar dibuat `CONCURRENTLY` (PostgreSQL) di luar transaksi migrasi.
- Setiap migrasi punya `down()` yang benar-benar diuji di staging.

## 6. Queue

| Queue | Isi | Worker | Timeout |
|---|---|---|---|
| `default` | Notifikasi pesanan, surel pelanggan, pencatatan kunjungan | 2 | 60 s |
| `media` | Varian gambar, og:image, peta statis | 1 | 180 s |
| `berkas` | Impor tamu, render buku ucapan PDF | 1 | 960 s |

Nama antreannya hidup di `App\Enums\Antrean`, bukan sebagai string di
dua tempat. Alasannya bukan kerapian: kalau ejaan di job dan di
`config/horizon.php` berbeda satu huruf, job masuk Redis dan tidak
pernah diambil siapa pun — tanpa galat, tanpa entri di `failed_jobs`,
hanya foto yang selamanya tidak punya varian.

Pemisahan ini soal kepala antrean dan soal memori sekaligus.

Kepala antrean: satu impor 500 tamu atau satu PDF 2000 ucapan yang
sedang dikerjakan akan menahan setiap notifikasi di belakangnya sampai
selesai. Itulah sebabnya pekerjaan borongan punya antreannya sendiri.

Memori: dekode foto 24 MP butuh ~114 MB di luar manajer memori PHP, dan
`memory` milik Horizon tidak bisa melihatnya karena buffer piksel libgd
tidak dialokasikan lewat manajer memori Zend. Yang menahan puncaknya
adalah batas sisi di `MediaDimensions` pada sisi unggahan, ditambah
`maxProcesses => 1` pada supervisor `media` di sini. Satu kolam berisi
empat worker tidak aman dengan cara yang sama: keempatnya bisa
kebetulan sama-sama memegang foto besar.

Anggaran memori keseluruhan, dipasangkan dengan `pm.max_children` di
`ops/provision.sh`:

| Antrean | Worker | Puncak per worker | Total |
|---|---|---|---|
| `default` | 2 | ~55 MB | 110 MB |
| `media` | 1 | ~165 MB | 165 MB |
| `berkas` | 1 | ~90 MB | 90 MB |
| | | | **~365 MB** |

Worker harus lebih sabar daripada job terlama yang dilayaninya; kalau
tidak, batas waktu yang dinyatakan job itu tidak pernah berlaku.
`RenderWishBook` menyatakan 900 s dan `ImportGuests` 600 s, jadi
supervisor `berkas` diberi 960 s.

Horizon menjaga worker dan dipasang di Fase 2 untuk pemantauan. Job
gagal masuk `failed_jobs` dan memicu notifikasi admin.

## 7. Backup

Dua lapis, dan keduanya perlu: yang di server menyelamatkan dari
kesalahan, yang di luar server menyelamatkan dari kehilangan server.

| Apa | Frekuensi | Retensi | Lokasi |
|---|---|---|---|
| Database | Tiap 6 jam | 30 hari | `storage/app/backup` di server |
| Database + media | Harian, ditarik | mengikuti server | Laptop, lewat `ops/tarik-cadangan.sh` |
| Konfigurasi `.env` | Manual saat berubah | — | Password manager |

### Lapis pertama: di server

`undanganku:cadangkan` berjalan tiap 6 jam lewat penjadwal dan menulis
dump terkompresi ke `storage/app/backup`, membuang yang lebih tua dari
`BACKUP_KEEP_DAYS`. Ini yang menolong untuk kejadian yang paling sering:
migrasi yang salah, penghapusan tidak sengaja, tabel yang rusak. Tinggal
pulihkan dump enam jam terakhir.

Ini **tidak** menolong saat servernya sendiri yang hilang — tagihan telat
dan instance dihapus, disk gagal, akun ditangguhkan. Salinannya ada di
mesin yang sama dengan aslinya.

### Lapis kedua: ditarik ke luar

```bash
bash ops/tarik-cadangan.sh
```

Dijalankan **di laptop**, bukan di server. Arahnya sengaja menarik, bukan
mendorong: kalau servernya diretas, kredensial yang ada di server untuk
menulis ke penyimpanan luar juga bisa dipakai penyerang untuk menghapus
cadangannya. Dengan menarik, kuncinya tidak pernah ada di server.

Satu rsync itu membawa dump basis data **dan** foto pelanggan sekaligus,
karena keduanya ada di bawah `shared/storage/app`. `app/private` dilewati:
buku ucapan PDF selalu bisa dibuat ulang dari basis data.

Jadwalkan harian lewat cron di laptop:

```
0 20 * * * /bin/bash ~/Documents/WEBSITE/UndanganKu/ops/tarik-cadangan.sh >> ~/cadangan-undanganku/tarik.log 2>&1
```

Skripnya keluar dengan status gagal kalau dump terbaru berumur lebih dari
12 jam — dua siklus terlewat berarti penjadwal di server mati, dan itu
harus ketahuan sekarang, bukan saat cadangannya dibutuhkan.

**Batasnya harus jujur disebut:** cadangan ini hanya sebaik kedisiplinan
menyalakan laptopnya. Begitu pesanan berbayar mulai masuk, pindahkan
penariknya ke VPS kedua atau arahkan `BACKUP_DISK` ke R2/B2 — keduanya
berjalan tanpa perlu diingat. R2 lewat disk `s3` butuh
`league/flysystem-aws-s3-v3`, yang belum terpasang.

### Uji pemulihan

```bash
bash ops/uji-pemulihan.sh
```

**Sebulan sekali.** Skrip ini memulihkan dump terbaru ke basis data sekali
pakai, menghitung pesanan, pelanggan, tamu, dan ucapan di dalamnya, lalu
menghapus basis data ujinya.

Backup yang belum pernah dipulihkan bukan backup. Dan prosedur pemulihan
yang hanya tertulis akan dibaca pertama kali justru saat keadaan sedang
genting, oleh orang yang sedang panik — itulah sebabnya ini skrip yang
dijalankan rutin, bukan catatan yang disimpan.

## 8. Monitoring

| Hal | Alat | Ambang notifikasi |
|---|---|---|
| Uptime halaman undangan | UptimeRobot/Better Stack, 1 menit | 2 kegagalan berturut |
| Error aplikasi | Sentry | Error baru, atau > 5/menit |
| Antrean queue | Horizon | Menunggu > 100 atau job gagal |
| Ruang disk | Skrip cron | > 80% |
| Sertifikat TLS | Monitor | < 14 hari |
| Waktu respons | Better Stack | p95 > 1,5 s |

Notifikasi masuk ke WhatsApp/Telegram Anda, bukan hanya email — hari H tidak ada
waktu membuka inbox.

## 9. Kesiapan hari H

Job harian memeriksa acara dalam 48 jam dan memastikan:
- Semua undangan terkait berstatus `published`
- Semua media `processed_at` terisi
- `og_image` ada
- Tidak ada job gagal terkait undangan itu

Hasilnya tampil sebagai panel "Kesiapan Acara" di dashboard, dan dikirim sebagai
ringkasan pagi.

## 10. Skala

| Titik | Tindakan |
|---|---|
| > 50 undangan aktif | Pisahkan worker media ke proses sendiri |
| > 200 undangan aktif | Database ke server terpisah |
| > 20 GB media | Pindah ke R2 + CDN |
| Lonjakan hari H | Cache fragment undangan (dokumen 11 §6), naikkan PHP-FPM `pm.max_children` |

## 11. Pemulihan bencana

| Skenario | Tindakan | Target |
|---|---|---|
| Deploy rusak | Pindahkan symlink ke rilis sebelumnya | < 2 menit |
| Database rusak | Pulihkan backup terakhir | < 1 jam, kehilangan ≤ 6 jam |
| Server mati total | Provisioning ulang dari skrip + pulihkan backup | < 4 jam |
| Media hilang | Pulihkan dari off-site | < 2 jam |

Skrip provisioning disimpan di repo (`ops/`), bukan di kepala seseorang.


## 12. Caddy dan TLS domain kustom — DIPUTUSKAN (30 Desember 2026)

§1 semula memilih Nginx. Diganti **Caddy** karena Fase 4.8: tiap
pelanggan bisa memasang domainnya sendiri, dan tiap domain butuh
sertifikat TLS-nya sendiri yang baru diketahui saat pelanggan
menambahkannya. Dengan Nginx itu berarti merangkai certbot plus hook
setiap kali ada domain baru; Caddy menerbitkannya sendiri saat
permintaan HTTPS pertama masuk.

Inilah yang menyelesaikan separuh Fase 4.8 yang semula ditinggalkan.

### Gerbang penerbitan

TLS on-demand tanpa penjaga adalah lubang: siapa pun bisa mengarahkan
domainnya ke IP server dan memaksa kami meminta sertifikat atas
namanya. Let's Encrypt membatasi jumlah permintaan gagal per akun, jadi
beberapa menit penyalahgunaan bisa membekukan penerbitan untuk
pelanggan yang sah.

Caddy karena itu bertanya dulu ke `GET /caddy/ask?domain=<host>`
(`CaddyAskController`). Jawabannya 200 hanya untuk domain aplikasi
sendiri dan domain kustom yang `verified_at`-nya terisi — jadi sertifikat
hanya terbit setelah pelanggan membuktikan kepemilikan lewat TXT, aturan
yang sudah ada sejak 4.8. Endpoint-nya hanya dijangkau dari 127.0.0.1.

Caddy tidak perlu tahu jalur mana yang boleh diakses dari domain kustom;
itu tetap urusan middleware `RestrictCustomDomain`.

## 13. Isi `ops/`

§11 menjanjikan skrip provisioning disimpan di repo. Sekarang ada:

| Berkas | Isi |
|---|---|
| `ops/provision.sh` | Server Ubuntu 24.04 dari kosong: PHP 8.4, PostgreSQL, Redis, Caddy, pool PHP-FPM, unit systemd, ufw. Aman dijalankan ulang. |
| `ops/deploy.sh` | Rilis bernomor + symlink, migrasi, cache, uji asap, `--rollback` |
| `ops/Caddyfile` | Domain utama, blok tangkap-semua untuk domain kustom, gerbang ask |
| `ops/systemd/` | Horizon, scheduler (timer, bukan cron) |
| `ops/env.production.example` | Contoh `.env` produksi |

`provision.sh` sengaja **tidak** membuat basis data dan tidak menulis
`.env`: keduanya memuat kata sandi, dan kata sandi tidak boleh lahir
dari skrip yang tersimpan di git.

`deploy.sh` menolak jalan bila ada acara dalam 48 jam, sesuai aturan
jendela deploy di §4, kecuali diketik `darurat`.

### Yang masih manual, dan sengaja

1. Membuat basis data dan penggunanya.
2. Mengisi `shared/.env` lalu `php artisan key:generate`.
3. Mengarahkan DNS.
4. Akun Resend + SPF/DKIM di DNS.
5. Monitoring eksternal (§8) — tetap butuh layanan di luar server ini.
6. Uji pemulihan cadangan (§7) — `ops/uji-pemulihan.sh`. Cadangan yang
   bukan cadangan, dan ini belum pernah dilakukan.
