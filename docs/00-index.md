# UndanganKu — Indeks Dokumentasi

Acuan tunggal untuk pengembangan. Kalau ada perbedaan antara kode dan dokumen,
dokumen yang diperbarui, bukan dokumen yang diabaikan.

## Daftar dokumen

| No | Dokumen | Isi | Untuk siapa |
|---|---|---|---|
| 01 | [Rancangan Sistem](01-rancangan.md) | Gambaran besar, aktor, arsitektur 3 lapis, daftar 61 fitur, fase | Semua |
| 02 | [Tech Stack](02-tech-stack.md) | Pilihan teknologi dan alasannya, daftar paket, struktur folder | Developer |
| 03 | [Skema Database](03-database.md) | Tabel, kolom, tipe, index, relasi, urutan migrasi | Backend |
| 04 | [API Contract](04-api-contract.md) | Seluruh route, page props Inertia, endpoint JSON, format error | Backend + Frontend |
| 05 | [Design System](05-design-system.md) | Merek, token warna, tipografi, komponen, grid | Frontend + Desainer |
| 06 | [Section Registry](06-section-registry.md) | Spesifikasi tiap section undangan dan variannya | Frontend + Desainer |
| 07 | [Konfigurasi Tema](07-theme-config.md) | Skema JSON tema, contoh 3 tema awal | Frontend |
| 08 | [Alur Kerja](08-user-flows.md) | Alur tiap aktor, state machine, aturan transisi | Semua |
| 09 | [Spesifikasi Admin](09-admin-spec.md) | Rincian tiap halaman dashboard | Fullstack |
| 10 | [Spesifikasi Halaman Undangan](10-invitation-page-spec.md) | Perilaku runtime halaman undangan | Frontend |
| 11 | [Anggaran Performa](11-performance.md) | Target metrik, pipeline gambar, strategi muat | Fullstack |
| 12 | [Keamanan & Privasi](12-security-privacy.md) | Token, rate limit, noindex, retensi data | Backend |
| 13 | [Notifikasi](13-notifications.md) | Template WhatsApp & email, pemicu | Backend |
| 14 | [Rencana Pengujian](14-testing.md) | Cakupan test, kasus kritis, E2E | QA + Developer |
| 15 | [Deployment](15-deployment.md) | Server, CI/CD, backup, monitoring | DevOps |
| 16 | [Roadmap](16-roadmap.md) | Milestone per fase, urutan kerja, definisi selesai | Semua |
| 17 | [Standar Koding](17-coding-standards.md) | Konvensi penamaan, struktur, aturan review | Developer |
| 18 | [Copywriting](18-content-copy.md) | Teks landing, FAQ, pesan sistem, template WA | Konten |
| 19 | [Rilis pertama](19-rilis-pertama.md) | Domain, VPS Biznet, DNS, Resend, checklist go-live | Operasional |

## Keputusan yang sudah terkunci

| Keputusan | Pilihan | Dokumen |
|---|---|---|
| Stack | Laravel 13 + Inertia 3 + Vue 3 + Tailwind 4 | 02 |
| Database | PostgreSQL 17 | 03 |
| Pembayaran | Manual via WhatsApp, tanpa gateway | 01, 08 |
| Akun customer | Tidak ada password, magic link | 08, 12 |
| Identitas tamu di URL | Hibrida: token lalu fallback nama mentah | 04, 10 |
| Arah desain | Elegan hangat: krem, sage, emas lembut | 05 |
| Tema | Konfigurasi JSON di atas satu rendering engine | 06, 07 |

## Cara memakai dokumen ini

1. Sebelum menulis kode fitur apa pun, baca dokumen yang relevan.
2. Perubahan keputusan ditulis di dokumen terkait **dan** dicatat di tabel
   keputusan di atas, dengan tanggal.
3. Setiap PR menyebut nomor dokumen yang jadi acuannya.
