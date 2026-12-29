# 04 — API Contract & Routing

Dua jenis antarmuka:

1. **Halaman Inertia** — dashboard & etalase. "Kontrak"-nya adalah *page props*.
2. **Endpoint JSON** — dipanggil dari halaman undangan (Blade/Alpine) dan dari
   beberapa interaksi dashboard. Ini yang punya kontrak request/response formal.

Halaman undangan sendiri **bukan Inertia** — dirender Blade penuh agar Open Graph
ada di HTML awal (lihat dokumen 02).

---

## 1. Konvensi umum

### Format sukses JSON

```json
{ "data": { ... }, "meta": { ... } }
```

### Format error JSON

```json
{
  "message": "Pesan untuk ditampilkan ke pengguna",
  "errors": { "field": ["Pesan per field"] }
}
```

| Kode | Arti | Dipakai untuk |
|---|---|---|
| 200 | Sukses | |
| 201 | Dibuat | Pesanan, RSVP |
| 204 | Sukses tanpa isi | Autosave |
| 302 | Redirect | Form pemesanan → WhatsApp |
| 403 | Tidak berhak | Magic link dicabut, undangan belum terbit |
| 404 | Tidak ditemukan | Slug tidak dikenal (tetap merender halaman rapi) |
| 410 | Sudah tidak berlaku | Undangan kedaluwarsa, magic link lewat masa |
| 422 | Validasi gagal | |
| 429 | Terlalu sering | Rate limit RSVP & cek slug |

### Rate limit

| Endpoint | Batas |
|---|---|
| `POST /api/invitations/{slug}/rsvp` | 5 per menit per IP, 1 per 10 detik per token tamu |
| `GET /api/slug-check` | 30 per menit per IP |
| `POST /pesan` | 5 per jam per IP |
| `POST /isi/{token}/media` | 60 per jam per token |
| `PATCH /isi/{token}` | 240 per jam per token |
| `POST /scan/{code}/checkin` | 600 per jam per sesi petugas |

---

## 2. Route publik (etalase) — Inertia

| Method | URI | Name | Halaman |
|---|---|---|---|
| GET | `/` | `home` | `Public/Home` |
| GET | `/tema` | `themes.index` | `Public/ThemeCatalog` |
| GET | `/tema/{theme:slug}` | `themes.show` | `Public/ThemeDetail` |
| GET | `/paket` | `packages.index` | `Public/Packages` |
| GET | `/pesan` | `order.create` | `Public/OrderForm` |
| POST | `/pesan` | `order.store` | → redirect WhatsApp |
| GET | `/cek-pesanan` | `order.track` | `Public/TrackOrder` |
| POST | `/cek-pesanan` | `order.track.lookup` | `Public/TrackOrder` |

### `GET /tema` — props

```ts
{
  themes: Array<{
    id: number, name: string, slug: string, category: string,
    tier: 'basic'|'premium'|'exclusive',
    thumbnail: string, demo_url: string,
    event_types: string[]
  }>,
  filters: { category: string|null, event_type: string|null, tier: string|null },
  facets: {
    categories: Array<{ value: string, label: string, count: number }>,
    event_types: Array<{ value: string, label: string, count: number }>
  }
}
```

### `POST /pesan`

Request:

```json
{
  "client_name": "Ahmad Shofi",
  "phone": "081234567890",
  "email": "opsional@mail.com",
  "event_type": "wedding",
  "party_a_nickname": "Erna",
  "party_b_nickname": "Dimas",
  "event_date": "2027-06-12",
  "theme_slug": "sage-arch",
  "package_slug": "premium",
  "requested_slug": "erna-dimas",
  "promo_code": "AWAL2027",
  "notes": "Mohon nuansa hijau"
}
```

Validasi penting:
- `phone` dinormalkan ke format `62xxx`; `08xxx` dan `+62` diterima
- `requested_slug` → `lower`, hanya `[a-z0-9-]`, 3–60 karakter, tidak ada di
  daftar slug terlarang (`admin`, `tema`, `pesan`, `isi`, `review`, `scan`,
  `api`, `demo`, `cek-pesanan`, `paket`)
- `event_date` wajib di masa depan
- `theme_slug` harus mendukung `event_type` dan tier-nya ≤ tier paket

Efek:
1. `clients` dicari berdasarkan `phone`, dibuat bila belum ada
2. `orders` dibuat status `inquiry`, `code` digenerate (`UK-` + 5 base32 tanpa
   huruf rancu I/O/0/1), `slug_reserved_until = now + SLUG_RESERVATION_HOURS`
3. `order_events` dicatat
4. Notifikasi admin dikirim

Response: **302** ke
`https://wa.me/{WHATSAPP_ADMIN}?text={pesan terisi, urlencoded}`
dengan session flash `order_code`.

Bila `requested_slug` sudah dipesan orang lain dan masa cadangnya belum habis:
**422** dengan `errors.requested_slug` dan tiga saran alternatif di
`data.suggestions`.

### `GET /api/slug-check?slug=erna-dimas`

```json
{ "data": { "slug": "erna-dimas", "available": false,
            "reason": "reserved",
            "suggestions": ["erna-dimas-2027","ernadimas","erna-and-dimas"] } }
```

`reason`: `taken` | `reserved` | `blocked` | `invalid` | null.

### `POST /cek-pesanan`

Request: `{ "code": "UK-7X2K9", "phone": "081234567890" }` — **dua-duanya wajib**,
agar orang tidak bisa menebak kode dan melihat data orang lain.

```json
{
  "data": {
    "code": "UK-7X2K9",
    "status": "in_progress",
    "status_label": "Sedang dikerjakan",
    "event_date": "2027-06-12",
    "package": "Premium",
    "theme": "Sage Arch",
    "invitation_url": null,
    "revisions_used": 0,
    "revisions_quota": 3,
    "timeline": [
      { "status": "inquiry",      "label": "Pesanan masuk",        "at": "..." },
      { "status": "paid",         "label": "Pembayaran dicatat",   "at": "..." },
      { "status": "waiting_data", "label": "Menunggu data",        "at": "..." },
      { "status": "in_progress",  "label": "Sedang dikerjakan",    "at": "..." }
    ],
    "next_action": {
      "actor": "admin",
      "text": "Tim sedang menyusun undangan Anda."
    }
  }
}
```

`invitation_url` hanya terisi setelah status `published`.

---

## 3. Halaman undangan — Blade

| Method | URI | Name |
|---|---|---|
| GET | `/{slug}` | `invitation.show` |
| GET | `/demo/{theme:demo_slug}` | `invitation.demo` |

Query string: `?to=` (token tamu **atau** nama mentah).

### Resolusi `?to=` (hibrida)

```
nilai = trim(query 'to')
jika kosong                       -> guest = null, nama tampil "Tamu Undangan"
jika cocok guests.token (exact)   -> guest terdaftar; catat kunjungan
selain itu                        -> nama mentah: sanitasi, maks 60 karakter,
                                     hanya huruf/spasi/titik/koma/apostrof,
                                     Title Case dipertahankan apa adanya
```

Sanitasi nama mentah wajib: buang tag HTML, emoji, dan karakter kendali.
Nama mentah **tidak pernah** disimpan ke database.

Efek untuk tamu terdaftar (dijalankan via job agar tidak memperlambat render):
`guests.opened_at` (bila null), `last_opened_at`, `opened_count++`,
baris `invitation_visits`, `invitations.view_count++`.

### Kondisi respons

| Kondisi | Status | Tampilan |
|---|---|---|
| Slug tidak ada | 404 | `invitation.not-found` |
| `status` draft/in_progress | 404 | `invitation.not-found` |
| `status` in_review + token review valid | 200 | Preview + watermark |
| `expires_at` lewat | 410 | `invitation.expired` |
| `status` archived | 410 | `invitation.expired` |
| Terbit | 200 | Undangan |

### Meta yang wajib ada di HTML awal

```html
<title>{{ invitation.title }}</title>
<meta name="robots" content="noindex, nofollow">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ invitation.title }}">
<meta property="og:description" content="{{ tanggal acara utama, format panjang }}">
<meta property="og:image" content="{{ og_image absolute url, 1200x630 }}">
<meta property="og:url" content="{{ canonical url, tanpa query ?to= }}">
<meta property="og:site_name" content="UndanganKu">
<meta name="twitter:card" content="summary_large_image">
```

`og:url` tidak boleh memuat `?to=` agar pratinjau WhatsApp bisa di-cache bersama
untuk semua tamu.

### Data yang dikirim ke Blade (`RenderContext`)

```php
[
  'invitation' => [...],          // id, slug, title, settings, locale
  'theme'      => [...],          // config hasil merge dengan theme_overrides
  'sections'   => [...],          // terurut, hanya yang enabled
  'persons'    => [...],
  'events'     => [...],          // primary event ditandai
  'gallery'    => [...],          // dengan srcset
  'stories'    => [...],
  'gifts'      => [...],
  'guest'      => [...]|null,     // name, token, quota, table_number, is_registered
  'stats'      => [...],          // jumlah ucapan, rekap hadir (bila ditampilkan)
  'preview'    => bool,           // true -> watermark
]
```

---

## 4. Endpoint JSON halaman undangan

### `POST /api/invitations/{slug}/rsvp`

Request:

```json
{
  "to": "a7f3k9xq",
  "name": "Ahmad Shofi",
  "attendance": "hadir",
  "headcount": 2,
  "message": "Selamat menempuh hidup baru",
  "website": ""
}
```

`website` adalah honeypot — harus kosong; bila terisi, kembalikan 201 palsu
tanpa menyimpan apa pun.

Validasi:
- `name` wajib, 2–160 karakter
- `attendance` ∈ `hadir|tidak|ragu`, boleh null bila hanya mengirim ucapan
- `headcount` 1–`guest.quota` bila tamu terdaftar, selain itu 1–10
- `message` maks 1000 karakter
- Ditolak 403 bila `settings.rsvp_enabled` false atau undangan belum terbit

Response 201:

```json
{
  "data": {
    "id": 881,
    "name": "Ahmad Shofi",
    "attendance": "hadir",
    "headcount": 2,
    "message": "Selamat menempuh hidup baru",
    "created_at": "2027-06-01T09:12:33Z",
    "is_approved": true
  },
  "meta": { "pending_moderation": false }
}
```

Bila moderasi aktif: `is_approved: false`, `meta.pending_moderation: true`, dan
UI menampilkan "Ucapan Anda akan tampil setelah disetujui".

Satu tamu terdaftar hanya boleh satu RSVP: pengiriman kedua **memperbarui**
baris lama (upsert pada `guest_id`), bukan membuat baris baru.

### `GET /api/invitations/{slug}/wishes?cursor=&limit=10`

Cursor pagination, bukan offset — daftar ucapan terus bertambah saat dibuka.

```json
{
  "data": [
    { "name": "Budi", "message": "...", "attendance": "hadir",
      "created_at": "...", "is_pinned": false }
  ],
  "meta": { "next_cursor": "eyJpZCI6ODc0fQ", "total": 134 }
}
```

Hanya `is_approved = true`. `is_pinned` selalu di halaman pertama.

### `GET /api/invitations/{slug}/summary`

Dipakai bagian rekap bila `settings` mengizinkan.

```json
{ "data": { "hadir": 87, "tidak": 12, "ragu": 5, "headcount_total": 143,
            "wishes_count": 134 } }
```

---

## 5. Portal customer (magic link)

Semua di bawah middleware `ResolveMagicLink` → 403 bila dicabut, 410 bila lewat
masa berlaku. Halaman Inertia, bundle `app`.

| Method | URI | Name | Keterangan |
|---|---|---|---|
| GET | `/isi/{token}` | `intake.show` | Wizard |
| PATCH | `/isi/{token}` | `intake.save` | Autosave per langkah |
| POST | `/isi/{token}/media` | `intake.media.store` | Unggah foto |
| DELETE | `/isi/{token}/media/{media}` | `intake.media.destroy` | |
| POST | `/isi/{token}/tamu` | `intake.guests.import` | CSV/paste |
| POST | `/isi/{token}/kirim` | `intake.submit` | Kunci & kirim ke admin |
| GET | `/review/{token}` | `review.show` | Preview + panel revisi |
| GET | `/review/{token}/pratinjau` | `review.preview` | Undangan asli, bertanda PREVIEW |
| POST | `/review/{token}/revisi` | `review.revision` | Catatan revisi |
| POST | `/review/{token}/setujui` | `review.approve` | Setujui |

### `PATCH /isi/{token}` — autosave

```json
{
  "step": "persons",
  "payload": {
    "persons": [
      { "role": "bride", "full_name": "Erna Sri Rahayu",
        "nickname": "Erna", "title_suffix": "S.I.Kom.",
        "child_order": "Putri pertama dari dua bersaudara",
        "father_name": "Nanang Sunarya", "mother_name": "Aan Henita",
        "instagram": "ernasr" }
    ]
  }
}
```

`step` ∈ `persons | events | gallery | story | gift | music | guests | settings`.
Validasi **longgar** saat autosave (field boleh kosong, hanya tipe & panjang
yang dicek) dan **ketat** saat `submit`. Ini penting: customer mengisi
bertahap, tidak boleh diblokir di tengah jalan.

Response **204**, dengan header `X-Intake-Completeness: 6/8`.

### `POST /isi/{token}/media`

`multipart/form-data`: `file`, `collection` (`cover|gallery|qris|music`),
`sort_order`.

- Gambar: jpg/png/webp/heic, maks 10 MB, minimal 800 px sisi terpendek
- Audio: mp3/m4a, maks 8 MB
- Ditolak 422 bila jumlah melebihi `package.max_photos`

Response 201 berisi `id`, `url` sementara (asli), `processed: false`.
Varian WebP dibuat lewat job; klien boleh polling `GET /isi/{token}` atau
menampilkan asli dulu.

### `POST /isi/{token}/tamu`

```json
{ "mode": "paste", "raw": "Ahmad Shofi\nBudi Santoso, 08123, Keluarga" }
```

atau `mode: "file"` dengan `multipart`. Kolom yang dikenali:
`nama`, `telepon`, `kategori`, `kuota`, `meja`, `vip`.

```json
{
  "data": { "imported": 128, "skipped": 4, "duplicates": 2 },
  "meta": { "errors": [ { "row": 17, "message": "Nama kosong" } ] }
}
```

Di atas 100 baris diproses lewat job; response mengembalikan `job_id` dan
status 202.

### `POST /review/{token}/revisi`

```json
{
  "items": [
    { "section": "profile", "note": "Gelar Dimas kurang S.Kom." },
    { "section": "gallery", "note": "Foto ke-3 tolong diganti" }
  ]
}
```

Ditolak bila `orders.revisions_used >= package.max_revisions`, dengan pesan
yang menyebut angkanya ("2 dari 2"), bukan sekadar "jatah habis".

Satu kali kirim memakai satu jatah, berapa pun jumlah catatan di dalamnya —
supaya customer tidak merasa dihukum karena teliti.

Catatan tersimpan di `order_events.meta` sebagai `{"revisions": [{section,
label, note}]}`, sementara `order_events.note` tetap berisi kalimat untuk
manusia. Rancangan awal menaruh JSON-nya di `note`, tapi `note` itulah yang
dirender apa adanya di linimasa dashboard.

---

## 6. Scanner check-in (Fase 4)

| Method | URI | Keterangan |
|---|---|---|
| GET | `/scan/{code}` | Halaman scanner, butuh PIN acara |
| POST | `/scan/{code}/auth` | Tukar PIN jadi sesi petugas |
| POST | `/scan/{code}/checkin` | `{ "token": "a7f3k9xq", "headcount": 2 }` |
| GET | `/scan/{code}/recap` | Rekap hadir |

`POST checkin` mengembalikan data tamu agar petugas bisa memverifikasi:

```json
{ "data": { "name": "Ahmad Shofi", "category": "Keluarga",
            "table_number": "A-12", "quota": 2,
            "already_checked_in": false, "checked_in_at": "..." } }
```

Bila sudah pernah check-in, tetap 200 dengan `already_checked_in: true` —
petugas yang memutuskan, bukan sistem yang menolak.

---

## 7. Dashboard admin — Inertia

Prefix `/admin`, middleware `auth` + `EnsureActive`.

| Method | URI | Name |
|---|---|---|
| GET | `/admin` | `admin.dashboard` |
| GET | `/admin/pesanan` | `admin.orders.index` (kanban) |
| GET | `/admin/pesanan/{order}` | `admin.orders.show` |
| POST | `/admin/pesanan/{order}/status` | `admin.orders.status` |
| POST | `/admin/pesanan/{order}/pembayaran` | `admin.orders.payment` |
| POST | `/admin/pesanan/{order}/undangan` | `admin.orders.invitation.store` |
| POST | `/admin/pesanan/{order}/tautan` | `admin.orders.links.store` |
| DELETE | `/admin/pesanan/{order}/tautan/{link}` | `admin.orders.links.destroy` |

Satu endpoint melayani kedua jenis tautan; jenisnya dikirim di body sebagai
`type` (`data_intake` atau `review`). Menerbitkan tautan baru otomatis
mencabut tautan lama dengan jenis yang sama, supaya tautan yang terlanjur
diteruskan customer tidak tetap hidup berdampingan dengan yang baru.
| GET | `/admin/undangan/{invitation}/edit` | `admin.invitations.edit` |
| PATCH | `/admin/undangan/{invitation}` | `admin.invitations.update` |
| POST | `/admin/undangan/{invitation}/terbitkan` | `admin.invitations.publish` |
| POST | `/admin/undangan/{invitation}/duplikat` | `admin.invitations.duplicate` |
| GET | `/admin/undangan/{invitation}/tamu` | `admin.guests.index` |
| POST | `/admin/undangan/{invitation}/tamu` | `admin.guests.store` |
| PATCH | `/admin/tamu/{guest}` | `admin.guests.update` |
| DELETE | `/admin/tamu/{guest}` | `admin.guests.destroy` |
| GET | `/admin/undangan/{invitation}/tamu/pesan` | `admin.guests.messages` |
| GET | `/admin/undangan/{invitation}/ucapan` | `admin.wishes.index` |
| PATCH | `/admin/ucapan/{rsvp}` | `admin.wishes.update` (approve/pin/hapus) |
| GET | `/admin/tema` | `admin.themes.index` |
| GET | `/admin/tema/{theme}/versi/{version}` | `admin.themes.builder` |
| PATCH | `/admin/tema/{theme}/versi/{version}` | `admin.themes.saveDraft` |
| POST | `/admin/tema/{theme}/versi/{version}/publish` | `admin.themes.publish` |
| GET | `/admin/paket` | `admin.packages.index` |
| GET | `/admin/laporan` | `admin.reports.index` |
| GET | `/admin/pengguna` | `admin.users.index` |

### `POST /admin/pesanan/{order}/status`

```json
{ "to": "paid", "note": "Transfer BCA 12 Juni", "payment": {
    "amount": 350000, "method": "transfer_bca", "paid_at": "2027-06-12T03:00:00Z" } }
```

Ditolak 422 bila transisi tidak diizinkan `OrderStateMachine` (lihat dokumen 08),
dengan pesan menyebut status mana yang sah dari posisi sekarang.

### `GET /admin/undangan/{invitation}/tamu/pesan` — props

```ts
{
  invitation: { slug: string, title: string, url: string },
  categories: Array<{ id, name, wa_template: string|null }>,
  default_template: string,
  guests: Array<{
    id: number, name: string, phone: string|null,
    category: string|null, token: string,
    link: string,                 // url lengkap dengan ?to=token
    wa_url: string,               // wa.me lengkap, pesan sudah terisi
    wa_sent_at: string|null,
    opened_at: string|null
  }>
}
```

`wa_url` dibangun di server, bukan di klien, supaya template dan encoding
konsisten dan bisa diuji.

---

## 8. Daftar slug terlarang

Dipakai validasi `requested_slug` dan pembuatan undangan:

```
admin, api, tema, themes, paket, packages, pesan, order, cek-pesanan,
isi, review, scan, demo, login, logout, register, password, email,
storage, assets, build, images, img, css, js, favicon.ico, robots.txt,
sitemap.xml, well-known, uk, undanganku, blog, kontak, tentang, privasi,
syarat
```


## 7. `POST /admin/pesanan/{order}/undangan`

Membuat undangan untuk sebuah pesanan. Sampai 30 Desember 2026 rute ini
tidak ada sama sekali: satu-satunya pembuat `Invitation` adalah seeder
demo, sehingga pesanan sungguhan mentok di `waiting_data` dan seluruh
alur di hilirnya — portal pengisian data, editor, tamu, penerbitan —
tidak pernah bisa dijalani pelanggan nyata.

Hak akses: admin, sekelas menerbitkan. Membuat undangan memaku alamat
publik dan versi tema yang akan dilihat tamu.

### Request

| Field | Wajib | Catatan |
|---|---|---|
| `event_type_id` | ya | Terisi dari pesanan bila pelanggan sudah memilihnya |
| `theme_id` | ya | Hanya tema dengan versi terbit, dan yang dijangkau tier paket |
| `slug` | ya | Huruf kecil, angka, tanda hubung; dibandingkan `lower(slug)` |
| `title` | tidak | Kosong → disusun dari jenis acara dan nama panggilan |
| `party_a_nickname` | tidak | Terisi dari pesanan |
| `party_b_nickname` | tidak | Terisi dari pesanan |

### Yang dibuat

- `Invitation` berstatus `draft`, `is_demo` false, dipaku ke versi tema
  yang sedang terbit.
- `expires_at` **kosong**: masa aktif mulai berjalan saat diterbitkan,
  bukan saat draf dibuat.
- Baris `invitation_persons` dari nama panggilan — `bride`/`groom` untuk
  acara berpasangan, satu tokoh utama (`child`, `graduate`, `celebrant`)
  untuk sisanya. Selain nama panggilan dibiarkan kosong: itu tugas portal.
- `orders.invitation_id` ditautkan, dan satu `OrderEvent` dicatat.

### Penolakan

Semuanya dikembalikan sebagai galat validasi di field `slug`:

- Alamat sudah dipakai, termasuk oleh undangan yang sudah dihapus —
  slug-nya masih memegang tempat sampai retensi 30 hari membuangnya.
- Tema di luar jangkauan tier paket.
- Tema belum punya versi terbit.
- Pesanan sudah punya undangan.
