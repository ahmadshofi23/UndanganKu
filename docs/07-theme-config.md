# 07 — Konfigurasi Tema

Isi kolom `theme_versions.config` (JSONB). Ini satu-satunya sumber tampilan
sebuah undangan, digabung dengan `invitations.theme_overrides`.

## Skema

```jsonc
{
  "schema_version": 1,
  "tokens": {
    "color": {
      "primary":   "#8A9A5B",   // tombol, aksen utama
      "secondary": "#BCC9AC",
      "accent":    "#C9A227",   // garis ornamen, highlight
      "bg":        "#FAF7F2",   // latar halaman
      "surface":   "#FFFFFF",   // kartu
      "text":      "#2E2A26",
      "muted":     "#7A736B",
      "on_primary":"#FFFFFF",
      "overlay":   "#1A1613",   // lapisan gelap di atas foto cover
      "on_cover":  "#FFFFFF"    // teks di atas cover; putih bila tidak diisi
    },
    "font": {
      "display": { "family": "Cormorant Garamond", "weights": [400,600] },
      "body":    { "family": "Inter",              "weights": [400,500] },
      "script":  { "family": "Great Vibes",        "weights": [400] }
    },
    "scale":   { "display": 1.0, "body": 1.0 },
    "radius":  "lg",
    "frame":   "arch",
    "ornament_set": "floral-sage",
    "animation":    "fade-up"
  },
  "sections": [
    { "key": "cover", "variant": "cover-arch", "order": 1, "enabled": true,
      "options": { "overlay_opacity": 0.35, "overlay_gradient": "bottom" } },
    { "key": "opening", "variant": "opening-verse", "order": 2, "enabled": true,
      "options": { "preset": "qs_arrum_21" } },
    { "key": "profile", "variant": "profile-dual", "order": 3, "enabled": true,
      "options": { "photo_shape": "arch", "separator": "ampersand" } },
    { "key": "countdown", "variant": "countdown-box", "order": 4, "enabled": true },
    { "key": "events", "variant": "events-card", "order": 5, "enabled": true },
    { "key": "gallery", "variant": "gallery-grid", "order": 6, "enabled": true,
      "options": { "columns": 2, "aspect": "portrait" } },
    { "key": "rsvp", "variant": "rsvp-card", "order": 7, "enabled": true },
    { "key": "wishes", "variant": "wishes-list", "order": 8, "enabled": true },
    { "key": "gift", "variant": "gift-modal", "order": 9, "enabled": true },
    { "key": "closing", "variant": "closing-ornament", "order": 10, "enabled": true },
    { "key": "footer", "variant": "footer-credit", "order": 11, "enabled": true },
    { "key": "bottomnav", "variant": "bottomnav-icon", "enabled": true,
      "options": { "items": ["cover","profile","events","rsvp","gallery"] } },
    { "key": "music", "variant": "music-floating", "enabled": true },
    { "key": "particles", "variant": "particles-petal", "enabled": true,
      "options": { "density": "low" } }
  ],
  "assets": {
    "ornament_top":    "themes/sage-arch/orn-top.svg",
    "ornament_bottom": "themes/sage-arch/orn-bottom.svg",
    "pattern":         null
  }
}
```

### Token yang tidak dibaca engine

Diperiksa ulang di Fase 3.4 dengan menelusuri apa yang benar-benar dipakai
`invitation.css` dan `CssTokenBuilder`:

- **`divider` dibuang.** Tiga tema terbit menyetelnya (`gold-line`,
  `thin-line`) dan tidak ada satu pun aturan CSS yang membacanya. Tidak ada
  `--uk-divider-*` maupun `.uk-divider-*`.
- **`color.secondary` tidak diberi kontrol di builder.** `CssTokenBuilder`
  memang memancarkannya sebagai `--uk-color-secondary`, tapi nol aturan CSS
  memakainya. Nilainya di tema yang sudah ada tetap disimpan apa adanya.
- **`color.on_cover` ditambahkan.** Kebalikannya: `invitation.css` membacanya
  (`var(--uk-color-on-cover, #fff)`) tapi tidak ada tema yang menyetelnya dan
  dokumen ini tidak menyebutnya.

### Font yang disediakan platform

Hanya yang ikut dibundel `invitation.css`. Beratnya ditentukan bundel, bukan
oleh admin — berat yang tidak dibundel tidak akan pernah muncul.

| Keluarga | Berat | Peran |
|---|---|---|
| Cormorant Garamond | 400, 600 | display |
| Playfair Display | 400, 600 | display |
| Inter | 400, 500, 600 | display, body |
| Great Vibes | 400 | script |

`scale.display` dan `scale.body` dijepit ke 0,85–1,25.

## Penggabungan dengan `theme_overrides`

```
config_final = deep_merge(theme_version.config, invitation.theme_overrides)
```

Aturan:
- Objek digabung rekursif; **array diganti total**, tidak digabung per elemen.
  Jadi mengubah urutan satu section berarti mengirim seluruh array `sections`.
- `theme_overrides` **tidak boleh** memperkenalkan section atau varian yang tidak
  ada di `section_variants` — divalidasi saat simpan, bukan saat render.
- Yang lazim di-override per undangan: `tokens.color`, `tokens.font`,
  `sections[].enabled`, `sections[].options`. Mengubah `variant` diizinkan tapi
  dicatat di activity log.

## Token → CSS custom property

Engine menyuntikkan satu blok `<style>` di `<head>`:

```html
<style>
  :root{
    --uk-color-primary:#8A9A5B;
    --uk-color-accent:#C9A227;
    --uk-color-bg:#FAF7F2;
    --uk-color-surface:#FFFFFF;
    --uk-color-text:#2E2A26;
    --uk-color-muted:#7A736B;
    --uk-color-on-primary:#FFFFFF;
    --uk-color-overlay:#1A1613;
    --uk-font-display:"Cormorant Garamond",Georgia,serif;
    --uk-font-body:"Inter",system-ui,sans-serif;
    --uk-font-script:"Great Vibes",cursive;
    --uk-radius:16px;
  }
</style>
```

Partial section **hanya** memakai variabel ini untuk warna dan font. Tidak boleh
ada hex atau nama font yang ditulis langsung di partial. Inilah yang membuat satu
partial melayani semua tema.

## Validasi saat publish

Versi tema tidak boleh di-publish bila:

1. Ada `key` section yang tidak terdaftar di registry
2. Ada `variant` yang tidak ada / `is_active = false`
3. `order` duplikat di antara section berurut
4. Tidak ada section `cover`
5. Warna bukan hex 6 digit yang sah
6. Kontras `text` terhadap `bg` di bawah 4,5:1
7. Kontras `on_primary` terhadap `primary` di bawah 4,5:1
8. Font tidak ada di daftar font yang disediakan platform
9. `schema_version` tidak dikenal

Poin 6 dan 7 **memblokir publish**, bukan sekadar peringatan. Tema yang tidak
terbaca adalah cacat produk, bukan selera.

Kesembilan aturan dijalankan `PublishValidator`, dan dipanggil dua kali: oleh
builder dengan debounce yang sama dengan pratinjau, supaya kontras yang gagal
terlihat **saat warnanya disetel**, bukan saat tombol publish ditekan dan
pekerjaannya sudah selesai; dan sekali lagi saat publish, atas isi draf yang
**tersimpan** — menerbitkan sesuatu yang berbeda dari isi draf berarti versi
terbit tidak sama dengan yang terakhir dilihat admin.

### Peringatan yang tidak memblokir

Dua pasangan lagi diperiksa dan dilaporkan, tapi tidak menghentikan publish:

| Pasangan | Alasan tidak memblokir |
|---|---|
| `muted` terhadap `bg` | Teks berukuran normal juga, tapi menaikkannya jadi aturan memblokir berarti mengubah syarat publish tanpa diputuskan siapa pun |
| `text` terhadap `surface` | Sama; `surface` sering hampir sama dengan `bg` sehingga jarang berbeda hasilnya |

### Membandingkan versi dan memindahkan undangan lama

Changelog menceritakan niatnya, `VersionDiff` menunjukkan akibatnya: section
yang ditambah, dihapus, berganti varian, dinyalakan/dimatikan, berpindah
urutan, dan opsi serta token yang berubah — semuanya dengan nama yang dipakai
panel builder, bukan kunci konfigurasi.

Undangan **tidak pernah ikut pindah sendiri**. Sematan `theme_version_id`
adalah janji bahwa undangan yang sudah dibagikan ke tamu tidak berubah tanpa
diputuskan. Halaman versi mendaftar undangan yang masih tertinggal, dan admin
memilih mana yang ikut.

Dua hal yang dijaga di sana:

- Undangan yang **sedang tayang** ditandai, dan pilihan yang memuatnya
  memunculkan peringatan: tamu akan langsung melihat tampilan barunya.
- Undangan yang `theme_overrides`-nya memuat `sections` **tidak bisa
  dipilih**. Penggabungan mengganti array secara total, jadi pindah versi
  tidak akan mengubah susunannya sama sekali — memindahkannya hanya akan
  membuat admin mengira tata letaknya ikut berubah.

### Yang terbuka saat publish berhasil

Versi terbit sebelumnya **diarsipkan, bukan dihapus** — undangan lama
menyematkan `theme_version_id` dan tetap harus bisa dirender. Tema yang masih
berstatus draf **naik ke katalog** saat versi pertamanya terbit; tanpa ini tema
baru tidak akan pernah bisa dipilih pelanggan, karena tidak ada jalan lain yang
mengubah `themes.status`. Tema pensiun tetap pensiun: itu keputusan yang
sengaja diambil.

## Tiga tema Fase 1

| Tema | Slug | Kategori | Tier | Nuansa |
|---|---|---|---|---|
| **Sage Arch** | `sage-arch` | floral | basic | Hijau sage, bingkai lengkung, kelopak jatuh |
| **Ivory Minimal** | `ivory-minimal` | minimalis | basic | Krem-putih, tanpa ornamen, tipografi besar |
| **Gold Luxe** | `gold-luxe` | luxury | premium | Gelap hangat, aksen emas, slider galeri |

### Sage Arch

```jsonc
{ "color": { "primary":"#8A9A5B","secondary":"#BCC9AC","accent":"#C9A227",
             "bg":"#FAF7F2","surface":"#FFFFFF","text":"#2E2A26",
             "muted":"#7A736B","on_primary":"#FFFFFF","overlay":"#1A1613" },
  "font":  { "display":"Cormorant Garamond","body":"Inter","script":"Great Vibes" },
  "frame": "arch", "ornament_set":"floral-sage", "animation":"fade-up" }
```
Section: cover-arch · opening-verse · profile-dual · countdown-box · events-card ·
story-timeline · gallery-grid · rsvp-card · wishes-list · gift-modal ·
closing-ornament · bottomnav-icon · music-floating · particles-petal

### Ivory Minimal

```jsonc
{ "color": { "primary":"#2E2A26","secondary":"#B3A897","accent":"#C9A227",
             "bg":"#FFFDF9","surface":"#FFFFFF","text":"#2E2A26",
             "muted":"#7A736B","on_primary":"#FFFFFF","overlay":"#000000" },
  "font":  { "display":"Cormorant Garamond","body":"Inter","script":null },
  "frame": "none", "ornament_set":"none", "animation":"fade" }
```
Section: cover-fullbleed · opening-plain · profile-stacked · countdown-inline ·
events-split · gallery-masonry · rsvp-inline · wishes-card · gift-accordion ·
closing-simple · bottomnav-pill · music-mini · (tanpa particles)

### Gold Luxe

```jsonc
{ "color": { "primary":"#C9A227","secondary":"#9A7B18","accent":"#E3CE93",
             "bg":"#1A1613","surface":"#241F1A","text":"#F2EDE4",
             "muted":"#B3A897","on_primary":"#1A1613","overlay":"#000000" },
  "font":  { "display":"Playfair Display","body":"Inter","script":"Great Vibes" },
  "frame": "gold-border", "ornament_set":"art-deco", "animation":"fade-up" }
```
Section: cover-split · opening-quote · profile-card · countdown-circle ·
events-timeline · story-alternating · gallery-slider · video-thumbnail ·
rsvp-card · wishes-bubble · gift-modal · closing-photo · bottomnav-icon ·
music-floating · particles-sparkle

Tema gelap wajib diperiksa ulang kontrasnya: `text` `#F2EDE4` di atas `bg`
`#1A1613` = 13,9:1 (lolos), `on_primary` `#1A1613` di atas `primary` `#C9A227`
= 7,4:1 (lolos).

### Sage Arch dipertua di Fase 3.6

Saat `PublishValidator` dijalankan atas ketiga tema, **Sage Arch gagal aturan
7-nya sendiri**: putih di atas `#8A9A5B` hanya 3,06:1. Tema andalan katalog
tidak akan bisa diterbitkan oleh validatornya sendiri, dan teks tombolnya
memang sulit dibaca. `primary` dipertua ke sage-700 `#5F6C3C` (putih jadi
5,68:1) dan `muted` dari `#7A736B` ke `#6E6760` (4,37 → 5,21:1). Warna teks
tombol tidak berubah, jadi watak temanya tetap.

## Menambah tema baru (Fase 1–2, sebelum builder jadi)

1. Tambah baris di `ThemeSeeder` dengan `config` penuh
2. Tambah `demo_slug` dan jalankan `DemoInvitationSeeder`
3. Siapkan `thumbnail_path` 600×900
4. `php artisan db:seed --class=ThemeSeeder`

Tidak perlu menulis komponen baru selama semua varian yang dipakai sudah ada.
