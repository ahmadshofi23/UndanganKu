# 10 — Spesifikasi Halaman Undangan

Produk yang dijual. Dirender Blade, bukan Inertia (dokumen 02).

## 1. Urutan pemuatan

| Tahap | Yang dimuat | Catatan |
|---|---|---|
| HTML awal | Markup seluruh section, meta OG, blok `<style>` token tema | ≤ 60 KB |
| Kritis | CSS inline untuk cover saja, font display, gambar cover (`fetchpriority=high`) | |
| Setelah DOMContentLoaded | CSS sisanya, `invitation.js` (`defer`) | ≤ 60 KB JS |
| **Setelah tombol ditekan** | Audio musik, font body & script, galeri (lazy), ucapan (fetch) | |
| Saat digulir mendekat | Gambar galeri per-batch, peta statis | `loading="lazy"` |
| Saat diklik | Iframe video, isi modal amplop | Facade pattern |

Aturan keras: **tidak ada permintaan jaringan untuk musik, galeri, atau ucapan
sebelum tombol "Buka Undangan" ditekan.**

## 2. Keadaan halaman

| Keadaan | Pemicu | Perilaku |
|---|---|---|
| `locked` | Awal | `body` `overflow:hidden`, hanya cover terlihat, bottomnav tersembunyi |
| `opening` | Tombol ditekan | Animasi cover naik 600 ms, audio mulai |
| `open` | Animasi selesai | Scroll bebas, bottomnav muncul, observer animasi aktif |
| `preview` | Token review valid | Sama seperti `open` + watermark, RSVP dinonaktifkan |
| `expired` | `expires_at` lewat | Halaman khusus, tidak merender section |

## 3. Perilaku per section

### Cover
- Nama tamu dari `?to=` (hibrida, dokumen 04 §3). Kosong → "Tamu Undangan".
- Disclaimer nama/gelar tampil kecil di bawah nama.
- Tombol `<button>` sungguhan, bukan `<a href="#">`, agar bisa difokus keyboard.
- Gambar cover memakai `srcset` 400/800/1200 dan `fetchpriority="high"`.

### Musik
- `<audio preload="none" loop>` tanpa `src` di HTML awal.
- Saat tombol ditekan: `audio.src = ...; audio.play()`.
- Bila `play()` ditolak browser, tombol musik tampil dalam keadaan "pause" —
  tidak ada error ke pengguna.
- Tombol melayang punya `aria-label` yang berubah: "Putar musik" / "Jeda musik".
- Musik berhenti otomatis bila tab tidak aktif lebih dari 30 detik? **Tidak.**
  Biarkan browser yang mengatur; menghentikan sendiri terasa seperti bug.

### Countdown
- Dihitung dari `events.primary.starts_at` dalam `timezone` acara.
- Pembaruan tiap 1 detik dengan `setInterval`, dihentikan saat tab tersembunyi
  (`visibilitychange`) dan dihitung ulang saat kembali.
- Tiga keadaan (dokumen 06). Setelah acara selesai, tampilkan `finished_text`,
  bukan angka negatif atau nol.

### Acara & peta
- Waktu ditampilkan dengan nama zona bila berbeda dari WIB
  ("19.00 WITA"), agar tamu luar kota tidak salah.
- Peta: gambar statis + tombol "Buka di Google Maps" (`maps_url` atau
  `https://maps.google.com/?q={lat},{lng}`).
- "Simpan ke Kalender": tautan Google Calendar + unduhan `.ics` yang dibangun
  di server (`/{slug}/acara/{event}.ics`), karena membangun `.ics` di klien
  rawan salah zona waktu.

### Galeri
- `loading="lazy"`, `decoding="async"`, dimensi eksplisit untuk mencegah CLS.
- Lightbox: tanpa library, `<dialog>` native + swipe sederhana.
- Di atas `max_visible`, tampilkan tombol "Lihat Semua" yang memuat sisanya.

### RSVP & ucapan
- Satu form. Nama terisi otomatis dari tamu, **dapat diubah** (sering yang
  membuka adalah pasangan tamu).
- `headcount` dibatasi `guest.quota` bila tamu terdaftar.
- Honeypot `website` tersembunyi dengan CSS, bukan `type=hidden`.
- Kirim: tombol terkunci + spinner, hasil disisipkan di puncak daftar
  (optimistic), gagal → toast dan form tetap terisi.
- Tamu terdaftar yang sudah pernah RSVP melihat form terisi nilai sebelumnya
  dan tombol berbunyi "Perbarui Konfirmasi".
- Daftar ucapan: 10 pertama dirender server, sisanya cursor fetch
  ("Muat lebih banyak"). Area bergulir sendiri dengan `max_height`.

### Amplop digital
- Modal. **Nomor rekening tidak ada di HTML awal** — diambil lewat
  `GET /api/invitations/{slug}/gifts` saat modal pertama dibuka.
- Tombol salin per rekening, umpan balik "Tersalin" 2 detik.
- QRIS dapat diunduh sebagai gambar.

### Bottomnav
- Muncul setelah `open`. `position: fixed` dengan
  `padding-bottom: env(safe-area-inset-bottom)` untuk iPhone.
- Item aktif ditandai lewat Intersection Observer pada section terkait.
- Maksimal 5 item; yang section-nya nonaktif dibuang otomatis.

### Particles
- CSS animation murni, maksimal 18 elemen, `pointer-events: none`,
  `will-change: transform`.
- Mati bila `prefers-reduced-motion` atau lebar < 360 px.

## 4. Animasi scroll

Satu `IntersectionObserver` untuk seluruh halaman, `threshold: 0.15`,
`rootMargin: "0px 0px -10% 0px"`. Elemen diberi kelas `.uk-reveal`; saat terlihat
ditambah `.is-visible`. Observer dilepas setelah elemen tampil (`unobserve`).

```css
@media (prefers-reduced-motion: reduce) {
  .uk-reveal { opacity: 1 !important; transform: none !important; transition: none !important; }
}
```

## 5. Pembagian & pratinjau

- Tombol "Bagikan" memakai `navigator.share` bila tersedia, jatuh ke salin
  tautan bila tidak.
- Tautan yang dibagikan tamu **tidak** menyertakan `?to=` miliknya, agar nama
  orang lain tidak muncul salah.

## 6. Halaman kondisi khusus

| Halaman | Isi |
|---|---|
| `invitation.not-found` | "Undangan tidak ditemukan" + tombol ke beranda UndanganKu + pencarian kode pesanan |
| `invitation.expired` | "Masa aktif undangan ini telah berakhir" + nama mempelai + tombol hubungi kami |
| `invitation.draft` | Sama dengan not-found (jangan bocorkan keberadaan draf) |
| `review.expired` | "Tautan review sudah tidak berlaku, hubungi admin" |
| `intake.revoked` | "Tautan pengisian data sudah dicabut" |

Semua halaman ini memakai gaya etalase (dokumen 05), bukan gaya tema undangan,
dan memuat kurang dari 100 KB.

## 7. Aksesibilitas halaman undangan

- `h1` = nama mempelai di cover; tiap section `h2`.
- Cover: teks di atas foto wajib punya gradien gelap; kontras diperiksa terhadap
  bagian tergelap foto.
- Galeri: `alt` dari caption, atau "Foto {n} dari {total}" bila kosong.
- Tombol ikon tunggal (musik, salin, bagikan) wajib `aria-label`.
- Modal amplop: fokus terkunci, Esc menutup, fokus kembali ke pemicu.
- Countdown diumumkan `aria-live="off"` — jangan membacakan tiap detik.
- `lang` sesuai `settings.locale`.

## 8. Yang tidak boleh ada

- Iframe Google Maps
- Library carousel berat (Swiper)
- Pustaka animasi (AOS, GSAP)
- Font lebih dari 4 berkas
- Musik yang dimuat sebelum interaksi
- Semua ucapan dirender sekaligus
- `console.log` di produksi
- Nomor rekening di HTML awal
