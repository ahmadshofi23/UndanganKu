# 03 — Skema Database (PostgreSQL 17)

Konvensi: semua tabel punya `id bigserial`, `created_at`, `updated_at` kecuali
disebut lain. Waktu disimpan `timestamptz` dalam UTC. Uang disimpan `integer`
dalam rupiah penuh (tanpa sen).

## Tipe enum

Dibuat sebagai enum PHP + kolom `varchar` dengan `CHECK`, bukan tipe enum
PostgreSQL — agar menambah nilai baru tidak butuh migrasi yang mengunci tabel.

```
user_role          : admin | editor
order_status       : inquiry | paid | waiting_data | data_received |
                     in_progress | in_review | approved | published |
                     expired | cancelled | archived
invitation_status  : draft | in_progress | in_review | approved |
                     published | expired | archived
theme_status       : draft | published | retired
version_status     : draft | published | archived
theme_tier         : basic | premium | exclusive
person_role        : groom | bride | child | graduate | celebrant | parent
media_type         : image | video | audio
media_collection   : cover | gallery | music | qris | ornament | og
gift_type          : bank | ewallet | qris | address
attendance         : hadir | tidak | ragu
magic_link_type    : data_intake | review
promo_type         : percent | fixed
```

---

## 1. Pengguna & klien

### users
Hanya untuk Anda dan tim. Customer tidak ada di sini.

| Kolom | Tipe | Keterangan |
|---|---|---|
| name | varchar(120) | |
| email | varchar(190) | UNIQUE |
| password | varchar(255) | |
| role | varchar(20) | `user_role`, default `editor` |
| is_active | boolean | default true |
| last_login_at | timestamptz | nullable |

### clients
Customer. **Tanpa password.**

| Kolom | Tipe | Keterangan |
|---|---|---|
| name | varchar(120) | |
| phone | varchar(20) | Format 62xxx, UNIQUE |
| email | varchar(190) | nullable |
| instagram | varchar(60) | nullable |
| notes | text | nullable, catatan internal admin |

Index: `clients_phone_unique`.

---

## 2. Jenis acara

### event_types

| Kolom | Tipe | Keterangan |
|---|---|---|
| key | varchar(40) | UNIQUE: `wedding`, `khitanan`, `aqiqah`, `graduation`, `birthday`, `general` |
| name | varchar(80) | "Pernikahan" |
| field_schema | jsonb | Peran orang, acara bawaan, label |
| sample_data | jsonb | Data contoh untuk demo tema & preview builder |
| is_active | boolean | |
| sort_order | smallint | |

Contoh `field_schema` untuk `wedding`:

```json
{
  "persons": [
    { "role": "bride", "label": "Mempelai Wanita", "required": true,
      "fields": ["full_name","nickname","title_suffix","child_order",
                 "father_name","mother_name","instagram","photo"] },
    { "role": "groom", "label": "Mempelai Pria", "required": true,
      "fields": ["full_name","nickname","title_suffix","child_order",
                 "father_name","mother_name","instagram","photo"] }
  ],
  "events": [
    { "key": "akad",    "label": "Akad Nikah", "required": true },
    { "key": "resepsi", "label": "Resepsi",    "required": false }
  ],
  "title_template": "The Wedding of {bride.nickname} & {groom.nickname}"
}
```

---

## 3. Tema

### themes

| Kolom | Tipe | Keterangan |
|---|---|---|
| name | varchar(120) | "Sage Arch" |
| slug | varchar(140) | UNIQUE |
| category | varchar(40) | floral, minimalis, islami, rustic, luxury |
| event_type_keys | jsonb | `["wedding","khitanan"]` |
| thumbnail_path | varchar(255) | |
| tier | varchar(20) | `theme_tier` |
| status | varchar(20) | `theme_status` |
| demo_slug | varchar(140) | Slug halaman demo |
| sort_order | smallint | |
| usage_count | integer | Denormalisasi, untuk "tema terlaris" |

Index GIN pada `event_type_keys` agar filter katalog cepat:
`CREATE INDEX themes_event_types_gin ON themes USING gin (event_type_keys);`

### theme_versions

| Kolom | Tipe | Keterangan |
|---|---|---|
| theme_id | bigint | FK → themes, cascade |
| version | integer | Naik per publish, unik per tema |
| config | jsonb | Token + daftar section (lihat dokumen 07) |
| changelog | text | nullable |
| status | varchar(20) | `version_status` |
| published_at | timestamptz | nullable |
| created_by | bigint | FK → users, nullable |

UNIQUE `(theme_id, version)`.
Index: `CREATE INDEX theme_versions_config_gin ON theme_versions USING gin (config jsonb_path_ops);`

**Aturan:** `invitations.theme_version_id` menunjuk ke versi, bukan ke tema.
Mengedit tema membuat versi baru berstatus `draft`; undangan lama tidak
terpengaruh sampai pemiliknya memilih pindah versi.

### section_variants
Katalog varian yang tersedia di engine. Diisi lewat seeder, bukan input admin.

| Kolom | Tipe | Keterangan |
|---|---|---|
| section_key | varchar(40) | `cover`, `profile`, ... |
| variant_key | varchar(60) | `cover-arch` |
| name | varchar(80) | "Cover Arch" |
| preview_image | varchar(255) | |
| supports | jsonb | Field & opsi yang didukung |
| default_options | jsonb | |
| min_photos | smallint | Jumlah foto minimum yang dibutuhkan |
| is_active | boolean | |

UNIQUE `(section_key, variant_key)`.

---

## 4. Paket, promo, pesanan

### packages

| Kolom | Tipe | Keterangan |
|---|---|---|
| name, slug | varchar | |
| price | integer | Rupiah |
| duration_days | smallint | Masa aktif undangan |
| max_guests | integer | 0 = tak terbatas |
| max_photos | smallint | |
| max_revisions | smallint | |
| theme_tier | varchar(20) | Tier tertinggi yang boleh dipilih |
| features | jsonb | `{"qr_checkin":true,"custom_music":true,...}` |
| is_active | boolean | |
| sort_order | smallint | |

### promo_codes

| Kolom | Tipe | Keterangan |
|---|---|---|
| code | varchar(30) | UNIQUE, uppercase |
| type | varchar(10) | `promo_type` |
| value | integer | Persen (1-100) atau rupiah |
| quota | integer | nullable = tak terbatas |
| used_count | integer | default 0 |
| valid_until | timestamptz | nullable |
| is_active | boolean | |

### orders

| Kolom | Tipe | Keterangan |
|---|---|---|
| code | varchar(16) | UNIQUE, format `UK-XXXXX` |
| client_id | bigint | FK → clients |
| package_id | bigint | FK → packages, restrict |
| theme_id | bigint | FK → themes, nullable (tema pilihan awal) |
| invitation_id | bigint | FK → invitations, nullable |

> Relasi pesanan–undangan tersimpan di dua kolom: `orders.invitation_id` dan
> `invitations.order_id`. Keduanya wajib menunjuk satu sama lain. Model
> `Order` dan `Invitation` menyelaraskannya otomatis saat disimpan, karena
> portal customer membaca `invitation->order` sementara dashboard membaca
> `order->invitation` — kalau hanya satu sisi terisi, separuh aplikasi tidak
> melihat apa-apa tanpa satu pun pesan error.
>
> Kedua kolom **unik**. Sinkronisasi di model hanya berlaku untuk tulisan
> yang lewat model; pembaruan borongan, seeder, dan perbaikan manual lewat
> SQL bisa membuat dua pesanan mengaku memiliki undangan yang sama, dan
> separuh aplikasi akan menampilkan pesanan yang berbeda untuk undangan yang
> sama — lagi-lagi tanpa satu pun pesan error. Postgres memperlakukan tiap
> NULL sebagai unik, jadi pesanan yang belum punya undangan tidak saling
> menghalangi.
| promo_code_id | bigint | FK, nullable |
| requested_slug | varchar(140) | Slug yang diminta saat pemesanan |
| slug_reserved_until | timestamptz | nullable |
| amount | integer | Harga paket saat itu |
| discount | integer | default 0 |
| total | integer | |
| status | varchar(24) | `order_status`, default `inquiry` |
| event_date | date | Dipakai untuk urutan prioritas kerja |
| source | varchar(20) | web, wa, referral |
| revisions_used | smallint | default 0 |
| admin_notes | text | nullable |
| cancelled_reason | text | nullable |

Index:
- `orders_status_event_date_idx (status, event_date)` — papan kanban & prioritas
- `orders_code_unique`
- Partial: `CREATE INDEX orders_active_idx ON orders (event_date) WHERE status NOT IN ('archived','cancelled','expired');`

### order_events
Audit trail perpindahan status. Inilah sumber jawaban "pesanan saya sampai mana".

| Kolom | Tipe | Keterangan |
|---|---|---|
| order_id | bigint | FK, cascade |
| from_status | varchar(24) | nullable |
| to_status | varchar(24) | |
| actor_id | bigint | FK → users, nullable (null = sistem) |
| actor_type | varchar(20) | admin, client, system |
| note | text | nullable |

Index `(order_id, created_at)`.

Kolom `meta` (jsonb, nullable) menampung payload terstruktur yang menyertai
sebuah perpindahan status — saat ini daftar catatan revisi customer. `note`
tetap kalimat untuk dibaca admin di linimasa.

### payment_records
Catatan manual, bukan integrasi gateway.

| Kolom | Tipe | Keterangan |
|---|---|---|
| order_id | bigint | FK |
| amount | integer | |
| method | varchar(40) | transfer_bca, qris, tunai |
| paid_at | timestamptz | |
| proof_path | varchar(255) | nullable |
| recorded_by | bigint | FK → users |
| note | text | nullable |

---

## 5. Undangan

### invitations

| Kolom | Tipe | Keterangan |
|---|---|---|
| order_id | bigint | FK, nullable (untuk demo tema) |
| client_id | bigint | FK, nullable |
| event_type_id | bigint | FK, restrict |
| theme_version_id | bigint | FK, restrict |
| slug | varchar(140) | UNIQUE, **disimpan lowercase** |
| title | varchar(200) | Dipakai untuk `og:title` |
| status | varchar(20) | `invitation_status` |
| is_demo | boolean | default false |
| published_at | timestamptz | nullable |
| expires_at | timestamptz | nullable |
| theme_overrides | jsonb | default `{}` |
| settings | jsonb | default `{}` |
| og_image_path | varchar(255) | nullable, hasil job |
| view_count | integer | default 0 |
| deleted_at | timestamptz | soft delete |

Index:
- `invitations_slug_unique` pada `lower(slug)`
- Partial: `CREATE INDEX invitations_live_idx ON invitations (slug) WHERE status = 'published' AND deleted_at IS NULL;`

Isi `settings`:

```json
{
  "locale": "id",
  "guest_name_disclaimer": "Mohon maaf apabila terdapat kesalahan nama/gelar",
  "rsvp_enabled": true,
  "wishes_enabled": true,
  "wishes_moderation": false,
  "livestream": { "platform": "instagram", "url": "", "starts_at": null },
  "instagram_filter_url": null,
  "turut_mengundang": ["Keluarga Besar Bapak ..."],
  "dresscode": { "note": "", "colors": ["#8A9A5B","#FAF7F2"] },
  "music": { "media_id": 12, "title": "", "artist": "" }
}
```

**Kenapa `settings` JSONB, bukan kolom:** isinya tumbuh terus mengikuti section
baru, nilainya opsional, dan tidak pernah di-query lintas undangan. Yang perlu
di-query lintas undangan (status, slug, tanggal) tetap jadi kolom asli.

### invitation_persons

> Laravel memakai bentuk jamak `invitation_people`, jadi model
> `InvitationPerson` wajib menyetel `protected $table = 'invitation_persons'`.

| Kolom | Tipe | Keterangan |
|---|---|---|
| invitation_id | bigint | FK, cascade |
| role | varchar(20) | `person_role` |
| sort_order | smallint | |
| full_name | varchar(160) | |
| nickname | varchar(60) | Dipakai di cover & judul |
| title_prefix | varchar(40) | nullable, "dr." |
| title_suffix | varchar(60) | nullable, "S.I.Kom." |
| child_order | varchar(60) | nullable, "Putri pertama dari dua bersaudara" |
| father_name | varchar(160) | nullable |
| mother_name | varchar(160) | nullable |
| instagram | varchar(60) | nullable |
| photo_media_id | bigint | FK → invitation_media, nullable |
| bio | text | nullable |

Index `(invitation_id, sort_order)`.

### invitation_events

| Kolom | Tipe | Keterangan |
|---|---|---|
| invitation_id | bigint | FK, cascade |
| key | varchar(40) | akad, resepsi, tasyakuran |
| name | varchar(80) | Label tampil |
| sort_order | smallint | |
| is_primary | boolean | Satu per undangan — dasar countdown & `og:description` |
| starts_at | timestamptz | |
| ends_at | timestamptz | nullable; null = "sampai selesai" |
| timezone | varchar(40) | Asia/Jakarta |
| venue_name | varchar(160) | |
| address | text | |
| maps_url | text | nullable |
| lat, lng | numeric(10,7) | nullable |
| static_map_path | varchar(255) | nullable, gambar peta statis |
| note | text | nullable |

Index `(invitation_id, sort_order)`, dan partial unique `is_primary` per undangan.

### invitation_media

| Kolom | Tipe | Keterangan |
|---|---|---|
| invitation_id | bigint | FK, cascade |
| type | varchar(10) | `media_type` |
| collection | varchar(20) | `media_collection` |
| disk | varchar(20) | |
| path | varchar(255) | Berkas asli |
| variants | jsonb | `{"400":"...webp","800":"...webp","1200":"...webp"}` |
| width, height | integer | nullable |
| bytes | integer | |
| sort_order | smallint | |
| caption | varchar(200) | nullable |
| processed_at | timestamptz | nullable; null = varian belum jadi |

Index `(invitation_id, collection, sort_order)`.

### invitation_stories

| Kolom | Tipe |
|---|---|
| invitation_id | bigint FK cascade |
| date_label | varchar(60) |
| title | varchar(120) |
| body | text |
| media_id | bigint nullable |
| sort_order | smallint |

### invitation_gifts

| Kolom | Tipe | Keterangan |
|---|---|---|
| invitation_id | bigint | FK, cascade |
| type | varchar(20) | `gift_type` |
| provider | varchar(60) | BCA, Mandiri, GoPay |
| account_number | varchar(60) | nullable |
| account_name | varchar(120) | nullable |
| qr_media_id | bigint | nullable |
| address | text | nullable (untuk type `address`) |
| note | varchar(200) | nullable |
| sort_order | smallint | |

### invitation_links
Magic link untuk portal data & review.

| Kolom | Tipe | Keterangan |
|---|---|---|
| invitation_id | bigint | FK, cascade |
| type | varchar(20) | `magic_link_type` |
| token | varchar(64) | UNIQUE, acak 32 byte base62 |
| expires_at | timestamptz | |
| used_at | timestamptz | nullable (terakhir dibuka) |
| open_count | integer | default 0 |
| revoked_at | timestamptz | nullable |

---

## 6. Tamu & interaksi

### guest_categories

| Kolom | Tipe | Keterangan |
|---|---|---|
| invitation_id | bigint | FK, cascade |
| name | varchar(60) | Keluarga, Rekan Kerja, Tetangga |
| color | varchar(9) | Untuk label di dashboard |
| wa_template | text | nullable, menimpa template bawaan |
| sort_order | smallint | |

### guests

| Kolom | Tipe | Keterangan |
|---|---|---|
| invitation_id | bigint | FK, cascade |
| category_id | bigint | FK, nullable, set null |
| name | varchar(160) | |
| token | varchar(24) | UNIQUE, acak base62 10 karakter |
| phone | varchar(20) | nullable |
| quota | smallint | default 1, boleh membawa berapa orang |
| table_number | varchar(20) | nullable |
| is_vip | boolean | default false |
| note | varchar(200) | nullable |
| opened_at | timestamptz | nullable, pertama kali membuka |
| last_opened_at | timestamptz | nullable |
| opened_count | integer | default 0 |
| wa_sent_at | timestamptz | nullable, ditandai admin |

Index: `guests_token_unique`, `(invitation_id, name)`,
partial `(invitation_id) WHERE opened_at IS NULL` untuk "belum membuka".

### rsvps
**RSVP dan ucapan digabung.** Satu form, satu baris.

| Kolom | Tipe | Keterangan |
|---|---|---|
| invitation_id | bigint | FK, cascade |
| guest_id | bigint | FK, nullable (tamu tanpa token) |
| name | varchar(160) | Nama yang diisi/terisi otomatis |
| attendance | varchar(10) | `attendance`, nullable bila hanya kirim ucapan |
| headcount | smallint | default 1 |
| message | text | nullable |
| is_approved | boolean | default true, false bila moderasi aktif |
| is_pinned | boolean | default false |
| ip_hash | varchar(64) | SHA-256 + salt aplikasi |
| user_agent_hash | varchar(64) | nullable |

Index: `(invitation_id, created_at DESC)` untuk paginasi ucapan,
`(invitation_id, attendance)` untuk rekap.

### guest_checkins

| Kolom | Tipe |
|---|---|
| guest_id | bigint FK cascade |
| checked_in_at | timestamptz |
| checked_in_by | varchar(80) — nama petugas |
| headcount | smallint |

UNIQUE `(guest_id)` — satu tamu satu check-in; ubah jumlah lewat update.

### invitation_visits
Dipisah dari `guests.opened_count` agar bisa dianalisis per waktu.

| Kolom | Tipe |
|---|---|
| invitation_id | bigint FK cascade |
| guest_id | bigint FK nullable |
| referrer | varchar(255) nullable |
| device | varchar(20) — mobile/desktop/tablet |
| created_at | timestamptz |

Index `(invitation_id, created_at)`. **Dipangkas** setelah 90 hari lewat job.

---

## 7. Relasi ringkas

```
clients 1──n orders n──1 packages
orders  1──1 invitations
orders  1──n order_events
orders  1──n payment_records

themes  1──n theme_versions 1──n invitations

invitations 1──n invitation_persons
            1──n invitation_events
            1──n invitation_media
            1──n invitation_stories
            1──n invitation_gifts
            1──n invitation_links
            1──n guest_categories 1──n guests
            1──n guests 1──n rsvps
                        1──1 guest_checkins
            1──n invitation_visits
```

## 8. Urutan migrasi

1. `users`, `clients`
2. `event_types`
3. `themes`, `theme_versions`, `section_variants`
4. `packages`, `promo_codes`
5. `invitations` (FK ke theme_versions, event_types)
6. `orders` (FK ke invitations) + `orders.invitation_id` ditambah terakhir untuk
   memutus lingkaran FK
7. `order_events`, `payment_records`
8. `invitation_media` → lalu kolom `photo_media_id`, `qr_media_id` ditambahkan
9. `invitation_persons`, `invitation_events`, `invitation_stories`,
   `invitation_gifts`, `invitation_links`
10. `guest_categories`, `guests`, `rsvps`, `guest_checkins`, `invitation_visits`

Lingkaran `orders ↔ invitations` diselesaikan dengan membuat `invitations` lebih
dulu tanpa FK ke orders, lalu `orders` dengan FK ke invitations, lalu
`invitations.order_id` ditambahkan di migrasi terpisah.

## 9. Seeder

| Seeder | Isi |
|---|---|
| `EventTypeSeeder` | 6 jenis acara + field_schema + sample_data |
| `SectionVariantSeeder` | Semua section & varian yang didukung engine |
| `ThemeSeeder` | 3 tema Fase 1 beserta versi 1 ter-publish |
| `PackageSeeder` | 3 paket: Basic, Premium, Exclusive |
| `DemoInvitationSeeder` | 1 undangan demo per tema, `is_demo = true` |
| `AdminUserSeeder` | Akun admin pertama |
