# 06 — Section Registry

Registry adalah daftar resmi section yang dikenal rendering engine. Tema hanya
boleh memakai section dan varian yang terdaftar di sini. Menambah **tema** tidak
butuh kode; menambah **varian** butuh satu partial Blade baru + satu baris
seeder.

## Kontrak

```yaml
key:        bottomnav              # unik, snake_case
name:       Navigasi Bawah
variants:   [bottomnav-icon, bottomnav-pill]
requires:   []                     # field data yang WAJIB ada, jika tidak -> section dilewati
optional:   []                     # dipakai bila ada
options:    []                     # diatur per tema/undangan
repeatable: false                  # boleh muncul lebih dari sekali?
phase:      1
```

**Aturan penting:** bila `requires` tidak terpenuhi oleh data undangan, engine
**melewati section itu diam-diam** dan mencatat peringatan di log, bukan
menampilkan blok kosong atau error. Editor admin menampilkan peringatan ini
sebagai checklist "Section X belum tampil karena foto cover belum ada".

Sumber data ditulis dengan notasi titik mengacu `RenderContext` (dokumen 04 §3).

---

## Fase 1

### cover
Sampul terkunci. Halaman tidak bisa digulir sebelum tombol ditekan.

```yaml
variants:   [cover-classic, cover-split, cover-fullbleed, cover-arch]
requires:   [persons[].nickname, events.primary.starts_at, gallery.cover]
optional:   [guest.name, invitation.settings.guest_name_disclaimer]
options:
  overlay_opacity:    0.0–0.8  (default 0.35)
  overlay_gradient:   none | bottom | full          (default bottom)
  text_align:         center | left                 (default center)
  show_scroll_hint:   bool                          (default true)
  button_label:       string                        (default "Buka Undangan")
  salutation_label:   string                        (default "Kepada Yth.")
  date_format:        long | short | numeric        (default long)
```

Perilaku wajib: `overflow: hidden` pada `body` sampai tombol ditekan; tombol
memicu pemuatan musik, menghapus kunci scroll, dan menggulir halus ke section
berikutnya. Nama tamu tampil besar; disclaimer nama/gelar tampil kecil di
bawahnya.

### opening
Ayat, kutipan, atau salam pembuka.

```yaml
variants:   [opening-quote, opening-verse, opening-plain]
requires:   []
optional:   [invitation.settings.opening_text, invitation.settings.opening_source]
options:
  preset:       qs_arrum_21 | qs_adzariyat_49 | custom   (default custom)
  show_source:  bool                                      (default true)
  italic:       bool                                      (default false)
```

`opening-verse` menampilkan teks Arab opsional di atas terjemahan.

### profile
Profil mempelai atau tokoh utama.

```yaml
variants:   [profile-dual, profile-single, profile-stacked, profile-card]
requires:   [persons[].full_name]
optional:   [persons[].photo, persons[].instagram, persons[].child_order,
             persons[].father_name, persons[].mother_name, persons[].title_suffix]
options:
  photo_shape:    circle | arch | square | none   (default arch)
  show_parents:   bool                            (default true)
  show_instagram: bool                            (default true)
  order:          bride_first | groom_first       (default bride_first)
  separator:      ampersand | heart | dot | none   (default ampersand)
```

`profile-dual` untuk 2 orang, `profile-single` untuk aqiqah/wisuda/ulang tahun.
Engine memilih otomatis bila tema memakai `auto`.

### countdown
Hitung mundur, **tiga keadaan**.

```yaml
variants:   [countdown-box, countdown-inline, countdown-circle]
requires:   [events.primary.starts_at]
optional:   []
options:
  show_calendar_button: bool              (default true)
  labels:               id | en            (default dari locale)
  ongoing_text:         string             (default "Acara sedang berlangsung")
  finished_text:        string             (default "Terima kasih atas doa dan restunya")
```

Keadaan: **menuju acara** (hitung mundur), **sedang berlangsung** (antara
`starts_at` dan `ends_at`, atau 6 jam bila `ends_at` null), **telah selesai**.
Perhitungan memakai `events.primary.timezone`, bukan zona peramban.

### events
Detail akad & resepsi.

```yaml
variants:   [events-card, events-timeline, events-split]
requires:   [events[].starts_at, events[].venue_name]
optional:   [events[].ends_at, events[].address, events[].maps_url,
             events[].static_map_path, events[].note]
options:
  show_map:        bool                       (default true)
  map_style:       static_image | button_only (default static_image)
  show_add_to_cal: bool                       (default true)
  time_format:     24h | 12h                  (default 24h)
```

Peta memakai gambar statis + tombol "Buka di Google Maps", **tanpa iframe**
(dokumen 02). Tombol kalender menghasilkan `.ics` dan tautan Google Calendar.

### gallery

```yaml
variants:   [gallery-grid, gallery-slider, gallery-masonry, gallery-filmstrip]
requires:   [gallery.items >= 1]
optional:   [gallery.items[].caption]
options:
  columns:      2 | 3                    (default 2)
  aspect:       square | portrait | auto (default portrait)
  lightbox:     bool                     (default true)
  autoplay:     bool  (slider)           (default false)
  max_visible:  integer                  (default 9, sisanya "lihat semua")
```

Wajib `loading="lazy"` + `srcset` dari `invitation_media.variants`.

### rsvp
Konfirmasi kehadiran. **Digabung dengan ucapan** dalam satu form.

```yaml
variants:   [rsvp-card, rsvp-inline]
requires:   []
optional:   [guest.name, guest.quota]
options:
  show_headcount:   bool    (default true)
  show_message:     bool    (default true)
  allow_ragu:       bool    (default true)
  success_text:     string
  closed_text:      string  (default "Konfirmasi kehadiran sudah ditutup")
```

Nonaktif bila `settings.rsvp_enabled = false` → tampilkan `closed_text`, bukan
disembunyikan, agar tamu tahu bukan error.

### wishes
Daftar ucapan.

```yaml
variants:   [wishes-list, wishes-bubble, wishes-card]
requires:   []
optional:   []
options:
  per_page:        integer  (default 10)
  show_attendance: bool     (default true, badge hadir/tidak)
  show_count:      bool     (default true)
  max_height:      px|none  (default 480, area bergulir sendiri)
```

Dimuat lewat `GET /api/invitations/{slug}/wishes` dengan cursor, **tidak** di-render
semua di HTML awal.

### gift
Amplop digital. **Modal, bukan blok terbuka.**

```yaml
variants:   [gift-modal, gift-accordion]
requires:   [gifts[] >= 1]
optional:   [gifts[].qr, gifts[].address, gifts[].note]
options:
  trigger_label: string  (default "Kirim Hadiah")
  intro_text:    string
  show_address:  bool    (default true)
```

Nomor rekening **tidak dirender di HTML awal** — diambil saat modal dibuka
(dokumen 12). Tiap rekening punya tombol salin sendiri dengan umpan balik
"Tersalin".

### closing

```yaml
variants:   [closing-simple, closing-photo, closing-ornament]
requires:   [persons[].nickname]
optional:   [gallery.closing]
options:
  text: string (default teks baku, lihat dokumen 18)
```

### bottomnav
Navigasi melayang.

```yaml
variants:   [bottomnav-icon, bottomnav-pill]
requires:   []
optional:   []
options:
  items:       array of section keys (default [cover, profile, events, rsvp, gallery])
  show_labels: bool  (default true)
  position:    bottom | bottom-right (default bottom)
```

Hanya muncul setelah cover dibuka. Item yang section-nya tidak aktif otomatis
dibuang. Maksimal 5 item.

### music
Kontrol musik melayang.

```yaml
variants:   [music-floating, music-mini]
requires:   [invitation.settings.music.media_id]
options:
  position:    bottom-right | bottom-left | top-right (default bottom-right)
  show_title:  bool (default false)
  loop:        bool (default true)
```

`preload="none"`. Sumber dipasang saat cover dibuka.

### footer
Kredit platform.

```yaml
variants:   [footer-credit]
requires:   []
options:
  show_brand: bool (default true; false hanya untuk paket Exclusive)
```

---

## Fase 2

### story

```yaml
variants:   [story-timeline, story-alternating, story-card]
requires:   [stories[] >= 1]
optional:   [stories[].image]
options:
  show_dates: bool (default true)
  line_style: solid | dashed | dotted (default dashed)
```

### dresscode

```yaml
variants:   [dresscode-swatch, dresscode-text]
requires:   [invitation.settings.dresscode]
options:
  show_swatches: bool (default true)
```

### turut_mengundang
Daftar keluarga/kerabat yang turut mengundang.

```yaml
variants:   [turut-list, turut-columns]
requires:   [invitation.settings.turut_mengundang[] >= 1]
options:
  title:   string (default "Turut Mengundang")
  columns: 1 | 2  (default 1)
```

### livestream

```yaml
variants:   [livestream-button, livestream-card]
requires:   [invitation.settings.livestream.url]
options:
  platform_label: bool (default true)
  show_schedule:  bool (default true)
```

Tidak menyematkan pemutar; hanya tombol yang membuka aplikasi platform.

### video

```yaml
variants:   [video-embed, video-thumbnail]
requires:   [invitation.settings.video_url]
options:
  provider: youtube | vimeo (deteksi otomatis)
  autoplay: false (dikunci false, tidak bisa diubah)
```

`video-thumbnail` memuat gambar sampul dan baru menyisipkan iframe saat diklik
(facade pattern) — wajib untuk anggaran performa.

### instagram_filter

```yaml
variants:   [igfilter-button]
requires:   [invitation.settings.instagram_filter_url]
options:
  label: string (default "Coba Filter Kami")
```

### protocol

```yaml
variants:   [protocol-list, protocol-icons]
requires:   [invitation.settings.protocol[] >= 1]
```

### particles
Efek kelopak/daun/salju.

```yaml
variants:   [particles-petal, particles-leaf, particles-snow, particles-sparkle]
requires:   []
options:
  density: low | medium | high (default low)
  color:   token ref           (default accent)
```

Otomatis mati bila `prefers-reduced-motion` aktif atau lebar < 360 px.
Maksimal 18 elemen, CSS animation murni, **tanpa canvas dan tanpa requestAnimationFrame**.

---

## Fase 4

### qr_guest

```yaml
variants:   [qr-card]
requires:   [guest.is_registered = true, package.features.qr_checkin = true]
options:
  show_instruction: bool (default true)
```

Tidak tampil untuk tamu nama mentah — hanya tamu terdaftar punya token yang bisa
dipindai.

### seating

```yaml
variants:   [seating-badge]
requires:   [guest.table_number]
options:
  label: string (default "Nomor Meja")
```

---

## Urutan bawaan

Urutan ini dipakai bila tema tidak menentukan lain:

```
cover · opening · profile · countdown · events · story · gallery ·
video · livestream · dresscode · protocol · rsvp · wishes · gift ·
turut_mengundang · instagram_filter · closing · footer
(bottomnav, music, particles = melayang/global, tanpa posisi)
```

## Section global vs berurut

| Jenis | Section | Keterangan |
|---|---|---|
| Berurut | semua selain di bawah | Punya `order`, dirender berurutan |
| Melayang | `bottomnav`, `music` | Posisi tetap, di luar aliran |
| Lapisan | `particles` | Latar, `pointer-events: none` |

## Matriks dukungan jenis acara

| Section | wedding | khitanan | aqiqah | graduation | birthday |
|---|:--:|:--:|:--:|:--:|:--:|
| profile-dual | ✓ | — | — | — | — |
| profile-single | — | ✓ | ✓ | ✓ | ✓ |
| story | ✓ | — | — | ✓ | ✓ |
| turut_mengundang | ✓ | ✓ | ✓ | — | — |
| dresscode | ✓ | — | — | — | ✓ |
| gift | ✓ | ✓ | ✓ | — | ✓ |

Engine menyaring section yang tidak didukung jenis acara, meski tema
mengaktifkannya.

## Alasan sebuah section dilewati

Engine **tidak pernah** menggagalkan render karena satu section bermasalah.
Section yang tidak bisa ditampilkan dilewati diam-diam bagi tamu, dan muncul
sebagai peringatan di editor admin. Alasannya (`SkippedSection::$reason`):

| Alasan | Artinya |
|---|---|
| `variant_not_found` | Tema menunjuk varian yang tidak ada di registry |
| `variant_inactive` | Varian terdaftar tapi `is_active = false` |
| `event_type_unsupported` | Varian tidak mendukung jenis acara undangan ini |
| `missing_data` | Data yang disebut `supports.requires` belum lengkap |
| `view_missing` | Varian aktif tapi partial Blade-nya belum dibuat |

`view_missing` adalah kesalahan kami, bukan pelanggan, jadi ikut tercatat di
log aplikasi. Test `ThemeEngineTest` punya penjaga yang gagal bila ada varian
aktif tanpa partial, supaya keadaan itu tidak pernah sampai produksi.
