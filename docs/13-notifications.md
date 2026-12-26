# 13 — Notifikasi & Template Pesan

Dua kanal: **WhatsApp** (template siap kirim, admin menekan tombol — bukan API
otomatis di Fase 1) dan **email** (otomatis via queue).

Semua template disimpan sebagai berkas bahasa di
`resources/lang/id/notifications.php`, bukan hardcode, agar bisa diubah tanpa
deploy ulang untuk perubahan kata.

## 1. Matriks pemicu

| Pemicu | Ke customer | Ke admin | Kanal |
|---|---|---|---|
| Pesanan dibuat (`inquiry`) | — | ✓ Pesanan baru | Email + badge dashboard |
| Pembayaran dicatat (`paid`) | ✓ Konfirmasi + link data | — | WA (manual) + Email |
| `waiting_data` H+3 | ✓ Pengingat isi data | — | WA (manual) + Email |
| `waiting_data` H+7 | ✓ Pengingat kedua | ✓ Perlu dihubungi | Email |
| `waiting_data` H+14 | — | ✓ Macet, hubungi manual | Email |
| Data dikirim (`data_received`) | ✓ Terima kasih | ✓ Siap dikerjakan | Email |
| Minta review (`in_review`) | ✓ Link review | — | WA (manual) + Email |
| Revisi diminta | — | ✓ Ada revisi | Email |
| Disetujui (`approved`) | — | ✓ Siap diterbitkan | Email |
| Terbit (`published`) | ✓ Link final + panduan bagi link | — | WA (manual) + Email |
| H−7 acara | ✓ Pengingat + rekap RSVP | ✓ | Email |
| H+1 acara | ✓ Rekap lengkap | — | Email |
| `expires_at` − 7 hari | ✓ Pengingat perpanjangan | ✓ | Email |
| Media gagal diproses | — | ✓ | Email + dashboard |

"WA (manual)" berarti sistem menyiapkan teks dan tombol; admin yang menekan.
Tidak ada klaim kirim otomatis tanpa WhatsApp Business API.

## 2. Template WhatsApp — ke customer

### Pesanan masuk (dibangkitkan form, dikirim customer ke admin)

```
Halo UndanganKu, saya ingin memesan undangan digital.

Kode Pesanan : {code}
Nama         : {party_a} & {party_b}
Jenis Acara  : {event_type}
Tanggal      : {event_date}
Tema         : {theme}
Paket        : {package}
Link         : {app_url}/{requested_slug}

{notes}
```

### Pembayaran diterima

```
Terima kasih {client_name}, pembayaran untuk pesanan {code} sudah kami terima. ✅

Langkah berikutnya, silakan isi data undangan di tautan ini:
{intake_url}

Tautan berlaku sampai {expires_at}. Data tersimpan otomatis, jadi boleh diisi
bertahap.

Kalau ada yang perlu ditanyakan, balas pesan ini saja.
```

### Pengingat isi data

```
Halo {client_name}, mengingatkan pesanan {code}.

Data undangan masih menunggu untuk dilengkapi:
{intake_url}

Baru terisi {completed} dari {total} langkah. Yang belum: {missing_steps}.

Acara {party_a} & {party_b} tinggal {days_to_event} hari lagi, jadi makin cepat
datanya masuk makin lega waktu pengerjaannya.
```

### Siap direview

```
Halo {client_name}, undangan {party_a} & {party_b} sudah selesai kami susun. 🎉

Silakan dicek di sini:
{review_url}

Kalau ada yang perlu diperbaiki, tekan tombol "Minta Revisi" di bagian yang
bersangkutan — lebih mudah daripada dijelaskan lewat chat.

Jatah revisi paket {package}: {revisions_left} dari {revisions_quota}.
```

### Undangan terbit

```
Undangan {party_a} & {party_b} sudah aktif. 🎊

Link undangan:
{invitation_url}

Untuk membagikan ke tamu dengan nama masing-masing, gunakan halaman ini:
{guest_share_url}

Masa aktif sampai {expires_at}. Terima kasih sudah mempercayakan undangannya
kepada kami.
```

## 3. Template WhatsApp — ke tamu

Template bawaan, dapat ditimpa per kategori tamu.

### Bawaan

```
Bismillahirrahmanirrahim

Yth. Bapak/Ibu/Saudara/i
*{nama}*

Tanpa mengurangi rasa hormat, kami bermaksud mengundang Bapak/Ibu/Saudara/i
untuk menghadiri acara pernikahan kami:

*{mempelai}*
🗓 {tanggal}
🕐 {waktu}
📍 {tempat}

Informasi lengkap dapat dilihat pada undangan digital berikut:
{link}

Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila
Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.

Terima kasih.
```

### Kategori "Rekan Kerja" (lebih ringkas)

```
Halo {nama},

Saya mengundang Anda ke acara pernikahan kami:

*{mempelai}*
{tanggal} · {waktu}
{tempat}

Undangan lengkap: {link}

Senang sekali kalau bisa hadir. Terima kasih!
```

### Kategori "Keluarga"

```
Assalamu'alaikum {nama},

Insya Allah kami akan melangsungkan pernikahan:

*{mempelai}*
🗓 {tanggal}
🕐 {waktu}
📍 {tempat}

Undangan: {link}

Mohon doa restu dan kehadirannya. 🙏
```

### Placeholder yang tersedia

`{nama}` `{link}` `{mempelai}` `{acara}` `{tanggal}` `{waktu}` `{tempat}`
`{alamat}` `{kuota}` `{meja}`

`{tanggal}` diformat panjang Bahasa Indonesia ("Sabtu, 12 Juni 2027").
`{waktu}` menyertakan zona bila bukan WIB.

## 4. Email

Layout tunggal, gaya etalase (dokumen 05), lebar 600 px, tabel-based agar aman
di klien email lama. Tanpa gambar latar, tanpa font kustom — hanya Georgia dan
Arial sebagai fallback.

| Email | Subjek |
|---|---|
| Pesanan baru (admin) | `[UndanganKu] Pesanan baru {code} — {party_a} & {party_b}` |
| Pembayaran diterima | `Pembayaran pesanan {code} diterima` |
| Pengingat isi data | `Data undangan {party_a} & {party_b} menunggu dilengkapi` |
| Siap direview | `Undangan Anda siap dicek` |
| Terbit | `Undangan {party_a} & {party_b} sudah aktif` |
| Pengingat H−7 | `7 hari menuju acara — rekap kehadiran` |
| Rekap H+1 | `Rekap undangan {party_a} & {party_b}` |
| Pengingat perpanjangan | `Masa aktif undangan berakhir {expires_at}` |

Setiap email memuat kode pesanan dan tautan `/cek-pesanan`. Tidak ada tautan
pelacak, tidak ada pixel.

## 5. Notifikasi dalam dashboard

Lonceng di topbar, dikelompokkan: Pesanan baru · Butuh tindakan · Gagal proses.
Diambil dari query, bukan tabel notifikasi terpisah — jumlahnya kecil dan
selalu dapat dihitung dari status.

## 6. Aturan penulisan pesan

- Sapa dengan nama, bukan "Pelanggan yang terhormat".
- Satu pesan satu tujuan, satu tautan utama.
- Selalu sertakan kode pesanan.
- Sebut tenggat dalam hari, bukan tanggal saja ("tinggal 23 hari lagi").
- Jangan memakai huruf kapital semua, jangan lebih dari dua emoji per pesan.
- Jangan menjanjikan hal yang tidak dilakukan sistem (mis. "kami akan menelepon").
