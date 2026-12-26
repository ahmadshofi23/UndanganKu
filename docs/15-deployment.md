# 15 — Deployment & Operasional

Halaman undangan dibuka paling ramai pada hari acara, sering serentak setelah
pesan WhatsApp disebar. Downtime di hari H tidak bisa diperbaiki belakangan —
acaranya sudah lewat.

## 1. Infrastruktur

| Komponen | Pilihan | Catatan |
|---|---|---|
| Server | VPS Ubuntu 24.04 LTS, 2 vCPU / 4 GB untuk mulai | Shared hosting Indonesia jarang punya Postgres |
| Web server | Nginx + PHP-FPM 8.4 | |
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

| Queue | Isi | Worker |
|---|---|---|
| `default` | Notifikasi, pencatatan kunjungan | 2 |
| `media` | Varian gambar, og:image | 1 (CPU-bound) |
| `import` | Impor tamu | 1 |

Supervisor menjaga worker. Horizon dipasang di Fase 2 untuk pemantauan.
Job gagal masuk `failed_jobs` dan memicu notifikasi admin.

## 7. Backup

| Apa | Frekuensi | Retensi | Lokasi |
|---|---|---|---|
| Database | Tiap 6 jam | 30 hari harian, 6 bulan mingguan | Off-site (R2/B2) |
| Media | Harian inkremental | 90 hari | Off-site |
| Konfigurasi `.env` | Manual saat berubah | — | Password manager |

**Pemulihan diuji sebulan sekali** ke staging. Backup yang belum pernah
dipulihkan bukan backup.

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
