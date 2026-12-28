# UndanganKu — Rancangan Sistem

Dokumen acuan. Versi 1.0 — 27 Desember 2026.

---

## 1. Ringkasan

UndanganKu adalah platform undangan digital dengan model **jasa, bukan swalayan**.
Customer memesan lewat WhatsApp, menyetor data, lalu tim UndanganKu yang
memproduksi undangannya memakai alat internal di dalam website ini.

Yang membedakan dari kompetitor sejenis (yang umumnya WordPress + Elementor,
satu halaman diduplikasi per pesanan):

| Aspek | Kompetitor umum | UndanganKu |
|---|---|---|
| Struktur undangan | 1 halaman WordPress per pesanan, duplikat manual | Data terstruktur + 1 rendering engine |
| Ganti tema setelah jadi | Tidak bisa | Bisa, data tetap utuh |
| Tambah tema baru | Bangun ulang di page builder | Tambah konfigurasi JSON |
| Pelacakan tamu | Tidak ada | Token per tamu, buka/RSVP/check-in tercatat |
| Manajemen pesanan | Di luar sistem (chat) | Pipeline + riwayat status |
| Berat halaman | ~6 MB, 147 request | Target < 1,5 MB muatan awal |

### Keputusan yang sudah diambil

- Tidak ada payment gateway. Pemesanan diarahkan ke WhatsApp, pembayaran
  dikonfirmasi manual oleh admin.
- Customer tidak punya akun berpassword. Akses lewat magic link.
- Tema bukan berkas HTML terpisah, melainkan konfigurasi JSON di atas satu engine.
- Stack: **Laravel 13 + Inertia 3 + Vue 3 + Tailwind 4**, satu repo.
- Database: **PostgreSQL 17**.
- Identitas tamu di URL: **hibrida** — dicocokkan sebagai token tamu terdaftar
  lebih dulu, bila tidak cocok diperlakukan sebagai nama mentah.
- Arah desain: **elegan hangat** (kertas krem, tinta, aksen kuningan). Rinciannya di dokumen 05.
- Halaman undangan dirender **Blade**, bukan Inertia, agar Open Graph ada di
  HTML awal dan bundle-nya tetap ringan.

### Dokumen pendukung

Rancangan ini adalah gambaran besar. Rinciannya ada di dokumen terpisah;
indeksnya di [00-index.md](00-index.md).

| Dokumen | Isi |
|---|---|
| [02 Tech Stack](02-tech-stack.md) | Pilihan teknologi, paket, struktur folder |
| [03 Database](03-database.md) | Tabel, kolom, index, urutan migrasi |
| [04 API Contract](04-api-contract.md) | Route, page props, endpoint JSON, error |
| [05 Design System](05-design-system.md) | Palet, tipografi, komponen |
| [06 Section Registry](06-section-registry.md) | Kontrak tiap section & varian |
| [07 Konfigurasi Tema](07-theme-config.md) | Skema JSON tema, 3 tema awal |
| [08 Alur Kerja](08-user-flows.md) | State machine, alur tiap aktor, hak peran |
| [09 Spesifikasi Admin](09-admin-spec.md) | Rincian tiap halaman dashboard |
| [10 Halaman Undangan](10-invitation-page-spec.md) | Perilaku runtime |
| [11 Performa](11-performance.md) | Anggaran metrik, pipeline gambar |
| [12 Keamanan](12-security-privacy.md) | Token, rate limit, noindex, retensi |
| [13 Notifikasi](13-notifications.md) | Template WhatsApp & email |
| [14 Pengujian](14-testing.md) | Cakupan test, kasus kritis |
| [15 Deployment](15-deployment.md) | Server, CI/CD, backup, monitoring |
| [16 Roadmap](16-roadmap.md) | Milestone per fase, estimasi hari |
| [17 Standar Koding](17-coding-standards.md) | Konvensi, definisi selesai |
| [18 Copywriting](18-content-copy.md) | Teks landing, FAQ, pesan sistem |

---

## 2. Aktor dan permukaan

| Aktor | Permukaan | Autentikasi |
|---|---|---|
| Pengunjung | Landing, katalog tema, demo tema | — |
| Customer | Portal data, halaman review | Magic link (token di URL) |
| Admin / tim | Dashboard produksi | Login + peran |
| Tamu | Halaman undangan | Token tamu di URL |
| Penerima tamu | Halaman scanner check-in | Kode acara + PIN |

Empat permukaan terpisah tegas. Customer tidak pernah masuk dashboard; tamu
tidak bisa menebak link undangan orang lain.

---

## 3. Arsitektur tiga lapis

```
LAPIS 1 — TEMA (milik platform, dipakai ulang)
  themes / theme_versions / section_variants
  berisi: token warna-font-ornamen, daftar section, varian layout

LAPIS 2 — DATA UNDANGAN (milik customer, theme-agnostic)
  invitations + persons + events + media + stories + gifts

LAPIS 3 — DATA TAMU (per undangan)
  guests + rsvps + wishes + checkins + visits
```

Pemisahan ini yang membuat customer bisa berganti tema tanpa kehilangan data,
dan satu tema bisa melayani ribuan undangan tanpa duplikasi.

### Alur render

```
theme_versions.config ──┐
                        ├──> merge ──> RENDERING ENGINE ──> Halaman undangan
invitation.theme_overrides ─┘              │
                                           ├─ urutkan section sesuai config
invitation data ───────────────────────────┤  ambil komponen varian
                                           ├─ suntikkan data yang dibutuhkan
guest (dari ?to=) ─────────────────────────┘  token warna jadi CSS variable
```

Menambah tema = menambah satu baris konfigurasi. Menambah **varian layout** baru
barulah butuh menulis komponen — dan itu wajar.

---

## 4. Section registry

Jantung theme builder. Setiap section punya kontrak tetap: data apa yang ia
butuhkan, varian apa yang tersedia, opsi apa yang bisa diatur.

Contoh kontrak:

```yaml
section: cover
variants: [cover-classic, cover-split, cover-fullbleed, cover-arch]
requires: [persons[].nickname, events.primary.starts_at, media.cover]
optional: [guest.name, ornament.top]
options:  [overlay_opacity, text_align, show_scroll_hint, disclaimer_text]
```

### Daftar section

| Key | Keterangan | Fase |
|---|---|---|
| `cover` | Sampul terkunci, nama tamu, tombol Buka Undangan, pemicu musik | 1 |
| `opening` | Ayat / kutipan / salam pembuka | 1 |
| `profile` | Profil mempelai: nama, gelar, anak ke-, orang tua, Instagram | 1 |
| `countdown` | Hitung mundur + Add to Calendar | 1 |
| `events` | Akad & resepsi: waktu, gedung, alamat, Google Maps | 1 |
| `gallery` | Galeri foto, grid atau slider | 1 |
| `rsvp` | Konfirmasi kehadiran + jumlah tamu | 1 |
| `wishes` | Buku ucapan dan doa | 1 |
| `gift` | Amplop digital, modal/popup, salin rekening, QRIS, alamat kado | 1 |
| `closing` | Penutup + nama mempelai | 1 |
| `bottomnav` | Navigasi melayang: Home, Couple, Event, RSVP, Gallery | 1 |
| `music` | Kontrol musik melayang | 1 |
| `footer` | Kredit "Presented by UndanganKu" | 1 |
| `story` | Love story, timeline | 2 |
| `dresscode` | Dress code dan palet warna | 2 |
| `turut_mengundang` | Daftar keluarga/kerabat yang turut mengundang | 2 |
| `livestream` | Link YouTube / Instagram Live / Zoom + jadwal siaran | 2 |
| `video` | Video prewedding tersemat | 2 |
| `instagram_filter` | Link filter AR / "Add Yours" | 2 |
| `protocol` | Protokol acara / imbauan | 2 |
| `qr_guest` | QR code tamu untuk check-in hari H | 4 |
| `seating` | Nomor meja tamu | 4 |
| `particles` | Efek daun / kelopak / salju jatuh | 2 |

Catatan: `turut_mengundang` sering diminta di Indonesia tapi mudah terlewat.
`gift` sebaiknya modal, bukan section biasa, karena pasang nomor rekening
terbuka di tengah halaman terasa kurang sopan bagi sebagian keluarga.

### Token tema

```json
{
  "color":  { "primary": "#8A9A5B", "accent": "#C9A227", "bg": "#FAF7F2",
              "surface": "#FFFFFF", "text": "#2E2A26", "muted": "#7A736B" },
  "font":   { "display": "Cormorant Garamond", "body": "Inter",
              "script": "Great Vibes" },
  "radius": "lg",
  "ornament_set": "floral-sage",
  "animation": "fade-up",
  "frame": "arch",
  "locale": "id"
}
```

---

## 5. Skema basis data

### Platform dan tema

```
users               id, name, email, password, role(admin|editor), is_active
clients             id, name, phone, email, instagram, notes, created_at
event_types         id, key, name, field_schema(json), sample_data(json)
themes              id, name, slug, category, event_type_keys(json),
                    thumbnail, tier(basic|premium|exclusive),
                    status(draft|published|retired), demo_slug, sort_order
theme_versions      id, theme_id, version, config(json), changelog,
                    status(draft|published|archived), published_at
section_variants    id, section_key, variant_key, name, preview_image,
                    supports(json), default_options(json), is_active
```

`theme_versions` wajib ada. Tanpa versioning, mengedit tema yang sedang dipakai
300 undangan akan merusak semuanya sekaligus. Undangan di-pin ke versi, dan
pembaruan tema ditawarkan sebagai opt-in.

### Paket dan pesanan

```
packages            id, name, slug, price, duration_days, max_guests,
                    max_photos, max_revisions, theme_tier,
                    features(json), is_active, sort_order
promo_codes         id, code, type(percent|fixed), value, quota, used,
                    valid_until, is_active
orders              id, code UNIQUE, client_id, package_id, invitation_id,
                    theme_id, promo_code_id, requested_slug,
                    amount, discount, total,
                    status, event_date, source(web|wa|referral),
                    admin_notes, created_at
order_events        id, order_id, from_status, to_status, actor_id,
                    note, created_at
payment_records     id, order_id, amount, method, paid_at, recorded_by, note
```

`payment_records` hanya catatan manual admin, bukan integrasi gateway.
`orders.code` adalah kunci yang menyambungkan obrolan WhatsApp dengan data sistem.

### Undangan

```
invitations         id, order_id, client_id, event_type_id, theme_version_id,
                    slug UNIQUE, title, status,
                    published_at, expires_at,
                    theme_overrides(json), settings(json),
                    og_image_path, is_indexable(false),
                    view_count, deleted_at
invitation_persons  id, invitation_id, role, sort_order,
                    full_name, nickname, title_prefix, title_suffix,
                    child_order, father_name, mother_name,
                    instagram, photo_path, bio
invitation_events   id, invitation_id, name, sort_order,
                    starts_at, ends_at, timezone,
                    venue_name, address, maps_url, lat, lng, note
invitation_media    id, invitation_id, type(image|video|audio),
                    collection(cover|gallery|music|qris|ornament),
                    path, variants(json), sort_order, caption, bytes
invitation_stories  id, invitation_id, date_label, title, body,
                    image_path, sort_order
invitation_gifts    id, invitation_id, type(bank|ewallet|qris|address),
                    provider, account_number, account_name,
                    qr_path, note, sort_order
invitation_links    id, invitation_id, type(data_intake|review),
                    token UNIQUE, expires_at, used_at, revoked_at
```

`settings` menampung hal per undangan: teks disclaimer nama, aktif/tidaknya
RSVP, moderasi ucapan, bahasa, link live streaming.

### Tamu dan interaksi

```
guest_categories    id, invitation_id, name, color, wa_template
guests              id, invitation_id, category_id, name, token UNIQUE,
                    phone, quota, table_number, is_vip, note,
                    opened_at, opened_count, last_opened_at,
                    wa_sent_at, created_at
rsvps               id, invitation_id, guest_id?, name,
                    attendance(hadir|tidak|ragu), headcount, message,
                    is_approved, is_pinned, ip_hash, created_at
guest_checkins      id, guest_id, checked_in_at, checked_in_by, headcount
invitation_visits   id, invitation_id, guest_id?, referrer, device,
                    country, created_at
```

Keputusan: RSVP dan ucapan **digabung dalam satu tabel**. Di praktiknya tamu
mengisi satu form berisi nama, kehadiran, jumlah orang, dan ucapan sekaligus.
Memisahnya menghasilkan data ganda dan dua form yang membingungkan — kompetitor
yang memisah terbukti membuat tamu mengisi dua kali.

`guest_categories.wa_template` memungkinkan pesan berbeda untuk keluarga,
rekan kerja, dan tetangga.

---

## 6. URL dan routing

```
/                            Landing
/tema                        Katalog tema
/tema/{slug}                 Detail tema
/demo/{theme_slug}?to=Nama   Demo tema dengan data contoh
/pesan?tema={slug}           Form pemesanan -> redirect WhatsApp
/cek-pesanan                 Lacak status dengan kode pesanan

/{slug}?to={token|nama}      HALAMAN UNDANGAN
/isi/{token}                 Portal pengisian data customer
/review/{token}              Halaman review customer
/scan/{code}                 Scanner check-in penerima tamu

/admin/...                   Dashboard (butuh login)
```

### Aturan slug dan parameter tamu

- Slug **case-insensitive**, trailing slash diarahkan ulang. Link yang diketik
  ulang tidak boleh 404.
- Slug dicadangkan 48 jam sejak form pemesanan dikirim.
- Parameter `?to=` dibaca hibrida: dicocokkan dulu sebagai token tamu
  terdaftar; bila tidak cocok, diperlakukan sebagai nama mentah. Dengan begitu
  customer yang belum menyetor daftar tamu tetap bisa menyebar link, sementara
  yang rapi mendapat pelacakan dan QR check-in.
- Tanpa `?to=` sama sekali, tampilkan "Tamu Undangan", bukan kosong.

### Halaman kondisi khusus

Tidak boleh ada 404 mentah. Setiap kondisi punya halamannya sendiri:
slug tidak dikenal, undangan masih draft, masa aktif berakhir, token review
kedaluwarsa, undangan diarsipkan.

---

## 7. Alur kerja

### Status pesanan

```
inquiry -> paid -> waiting_data -> data_received
                                        |
                                  in_progress  <-->  in_review
                                        |
                                    approved -> published -> expired
```

Cabang: `cancelled`, `archived`. Setiap perpindahan tercatat di `order_events`.

### Ringkas per tahap

1. **Pengunjung** melihat landing, katalog, mencoba demo tema.
2. **Form pemesanan** mencatat `orders` status `inquiry`, mengunci slug, lalu
   mengarahkan ke WhatsApp dengan pesan terisi otomatis berisi kode pesanan.
3. **Admin** bernegosiasi di WhatsApp, menandai lunas, status jadi
   `waiting_data`, sistem menyiapkan magic link portal data.
4. **Customer** mengisi wizard bertahap dengan autosave, mengunggah foto,
   mengimpor daftar tamu, lalu menekan Kirim.
5. **Admin** merapikan data di editor undangan, memilih tema, menyusun section,
   melihat live preview, lalu meminta review.
6. **Customer** melihat preview bertanda air, menulis catatan revisi per bagian,
   lalu menyetujui atau meminta revisi. Sisa jatah revisi terlihat keduanya.
7. **Terbit** — watermark hilang, masa aktif dihitung, link tamu digenerate.
8. **Distribusi** — pesan WhatsApp per tamu digenerate dari template kategori.
9. **Hari H** — scanner check-in, rekap hadir realtime.
10. **Pascaacara** — rekap dikirim, ucapan bisa diekspor, pengingat perpanjangan.

---

## 8. Daftar fitur

### A. Etalase publik

1. Landing: hero, cara kerja, paket, portofolio, testimoni, FAQ
2. Katalog tema dengan filter jenis acara, warna, tier
3. Demo tiap tema yang bisa dicoba sungguhan, bukan screenshot
4. Form pemesanan dengan cek ketersediaan slug realtime
5. Redirect WhatsApp dengan pesan terisi otomatis
6. Lacak status pesanan dengan kode
7. Tombol WhatsApp melayang
8. Blog / tips pernikahan (opsional, untuk SEO)

### B. Portal customer (magic link)

9. Wizard bertahap sesuai jenis acara
10. Autosave setiap perubahan
11. Checklist kelengkapan data
12. Unggah foto dengan crop dan kompresi otomatis
13. Impor daftar tamu: manual, paste Excel, unggah CSV
14. Pilih musik dari pustaka berlisensi atau unggah sendiri
15. Halaman review dengan catatan revisi per bagian
16. Tombol setujui / minta revisi dengan sisa jatah terlihat
17. Pengingat otomatis bila data mangkrak

### C. Dashboard admin

18. Ringkasan: pesanan baru, perlu dikerjakan, acara terdekat, pendapatan
19. Pipeline kanban pesanan
20. Editor undangan dengan live preview bingkai HP
21. Theme builder: section, varian, token, versioning
22. Manajemen tamu: impor, kategori, kuota, nomor meja, generate link
23. Generator pesan WhatsApp per kategori tamu
24. Catatan pembayaran manual dan invoice PDF
25. Paket, harga, kode promo
26. Media library per undangan
27. Duplikat undangan sebagai template
28. Catatan internal dan riwayat status per pesanan
29. Moderasi ucapan
30. Laporan: pendapatan, tema terlaris, waktu pengerjaan rata-rata
31. Manajemen pengguna dan peran

### D. Halaman undangan

32. Sampul terkunci dengan nama tamu dan disclaimer nama/gelar
33. Musik latar, dimuat setelah tombol ditekan
34. Animasi scroll reveal, hormati `prefers-reduced-motion`
35. Hitung mundur dengan tiga keadaan: menuju acara, sedang berlangsung, selesai
36. Add to Calendar (Google dan berkas .ics)
37. Google Maps dengan tombol navigasi
38. Galeri lazy load, lightbox
39. RSVP dan ucapan dalam satu form, kirim tanpa reload
40. Daftar ucapan dengan paginasi atau muat bertahap
41. Amplop digital modal, salin rekening, unduh QRIS
42. Live streaming, filter Instagram, turut mengundang
43. Bagikan ke WhatsApp
44. Open Graph per undangan: foto cover mempelai, judul, tanggal
45. `noindex` agar undangan pribadi tidak masuk hasil pencarian
46. Mobile-first, lebar maksimal 480px, di-center di desktop
47. Dukungan dua bahasa (ID/EN) opsional per undangan

### E. Hari H

48. QR code per tamu di dalam undangan
49. Halaman scanner check-in, tahan sinyal buruk
50. Rekap kehadiran realtime
51. Ekspor daftar hadir ke Excel
52. Nomor meja per tamu

### F. Notifikasi

53. Ke customer: pesanan diterima, pembayaran dicatat, pengingat isi data,
    undangan siap review, link final, pengingat H-7, pengingat perpanjangan
54. Ke admin: pesanan baru, data lengkap, permintaan revisi
55. Kanal: WhatsApp (template siap kirim) dan email

### G. Operasional

56. Masa aktif dan perpanjangan
57. Ekspor data undangan (JSON) dan ucapan (PDF)
58. Soft delete dengan masa retensi
59. Backup terjadwal
60. Monitoring uptime — hari H tidak boleh mati
61. Mode pemeliharaan per undangan

---

## 9. Anggaran performa

Diukur dari halaman kompetitor sebagai pembanding:

| Metrik | Kompetitor (Gloir Design) | Target UndanganKu |
|---|---|---|
| Transfer muatan awal | 5,9 MB | < 1,5 MB |
| Jumlah request | 147 | < 40 |
| Berkas JavaScript | 61 (529 KB) | < 5 (< 120 KB) |
| Berkas CSS | 9 (1,75 MB) | 1 (< 60 KB) |
| Musik | 3,0 MB, dimuat di awal | < 2 MB, dimuat setelah tombol |
| Foto terbesar | 963 KB | < 180 KB (WebP) |
| LCP di 4G | — | < 2,5 detik |

Cara mencapainya: musik baru diambil setelah "Buka Undangan" ditekan, foto
dikonversi WebP dengan beberapa ukuran plus `srcset`, galeri lazy load,
ucapan dimuat bertahap, tidak ada page builder.

---

## 10. Keamanan dan privasi

- Token tamu dan magic link: acak 32 karakter, bukan urutan tebakan.
- Magic link punya masa berlaku dan bisa dicabut.
- Undangan `noindex` + `robots.txt` hanya mengizinkan landing dan katalog.
  Undangan berisi nama lengkap, alamat gedung, dan nomor rekening keluarga —
  tidak layak terindeks mesin pencari.
- RSVP dibatasi rate limit per IP, ada honeypot, opsi moderasi sebelum tampil.
- IP tamu disimpan sebagai hash, bukan mentah.
- Unggahan dibatasi jenis dan ukuran, nama berkas diacak, disajikan dari
  jalur non-eksekusi.
- Nomor rekening hanya tampil di dalam modal, tidak di markup awal.
- Musik berlisensi: sediakan pustaka legal, dan beri peringatan untuk unggahan
  mandiri.
- Peran admin dibedakan: admin penuh dan editor (tidak bisa ubah harga/paket).

---

## 11. Urutan pengerjaan

**Fase 1 — Produk bisa dijual**
Rendering engine + section registry, 3 tema, halaman undangan lengkap
(section fase 1), Open Graph per undangan, landing, katalog + demo,
form pesan ke WhatsApp, dashboard pesanan, editor undangan, manajemen tamu,
generator pesan WhatsApp, RSVP dan ucapan.

**Fase 2 — Hapus kerja manual**
Portal customer magic link (wizard, autosave, unggah, impor tamu), review dan
revisi, notifikasi otomatis, section fase 2 (story, dresscode, turut
mengundang, live streaming, video, filter IG, particles).

**Fase 3 — Theme builder penuh**
Builder visual dengan preview, versioning, katalog tema otomatis dari database,
duplikat tema, varian layout tambahan.

**Fase 4 — Nilai tambah**
QR check-in dan scanner, nomor meja, analitik per undangan, ekspor PDF ucapan,
perpanjangan masa aktif, custom domain, program reseller.

Theme builder sengaja di Fase 3: di awal cukup 3 tema yang konfigurasinya
ditulis sebagai seed. Membangun builder sebelum punya tema berarti menebak-nebak
fitur apa yang builder-nya butuhkan.
