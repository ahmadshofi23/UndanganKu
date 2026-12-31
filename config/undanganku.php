<?php

declare(strict_types=1);

use App\Services\Invitation\WishBook;

return [
    /*
    |---------------------------------------------------------------------
    | Kontak & pemesanan
    |---------------------------------------------------------------------
    */
    'whatsapp_admin' => env('WHATSAPP_ADMIN', ''),

    /*
     * Tujuan pemberitahuan internal. Dibiarkan kosong berarti sistem tidak
     * mengirim surat sama sekali — lebih baik diam daripada gagal diam-diam
     * ke alamat yang salah.
     */
    'admin_email' => env('ADMIN_EMAIL', ''),

    /*
     * Zona waktu untuk apa pun yang dikelompokkan per hari dan dibaca
     * orang. Aplikasi berjalan di UTC, tapi tamu membuka undangan malam
     * hari — setelah 17.00 WIB itu sudah tanggal berikutnya menurut UTC,
     * dan grafik harian akan menaruhnya di hari yang salah.
     */
    'display_timezone' => env('DISPLAY_TIMEZONE', 'Asia/Jakarta'),

    /*
     * Alamat IP server, ditampilkan di panel domain kustom.
     *
     * Verifikasi TXT membuktikan kepemilikan, tapi tidak membuat domain
     * itu sampai ke sini: tanpa A record, verifikasi berhasil dan
     * situsnya tetap tidak terbuka. Admin perlu melihat IP-nya untuk
     * diteruskan ke pemilik domain. Kosong berarti petunjuk A record
     * tidak ditampilkan — lebih baik diam daripada menyuruh orang
     * mengarahkan domainnya ke alamat yang salah.
     */
    'server_ip' => env('SERVER_IP', ''),

    /*
    |---------------------------------------------------------------------
    | Keamanan masuk
    |---------------------------------------------------------------------
    |
    | Faktor kedua wajib bagi admin (dokumen 12 §6). Bisa dimatikan lewat
    | TWO_FACTOR_REQUIRED=false saat pengembangan lokal, supaya tidak perlu
    | aplikasi autentikator untuk membuka dashboard. Default-nya tetap
    | menyala: lingkungan yang lupa menyetelnya jangan sampai ikut terbuka.
    */
    'two_factor_required' => (bool) env('TWO_FACTOR_REQUIRED', true),

    /*
     * Cadangan basis data (dokumen 15 §7). Disknya sengaja bisa diarahkan
     * ke penyimpanan luar: cadangan yang berada di mesin yang sama dengan
     * basis datanya tidak menolong saat mesin itulah yang hilang.
     */
    'backup' => [
        'disk' => env('BACKUP_DISK', 'backup'),
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),

        /*
         * pg_dump menolak bekerja kalau versinya lebih tua dari servernya,
         * dan yang ada di PATH belum tentu versi yang sama dengan basis
         * data yang dipakai. Jalurnya dibuat eksplisit supaya kegagalan itu
         * tidak baru ketahuan saat cadangan dibutuhkan.
         */
        'pg_dump' => env('BACKUP_PG_DUMP', 'pg_dump'),
    ],

    /*
    |---------------------------------------------------------------------
    | Undangan
    |---------------------------------------------------------------------
    */
    'default_duration_days' => (int) env('INVITATION_DEFAULT_DURATION_DAYS', 365),
    'slug_reservation_hours' => (int) env('SLUG_RESERVATION_HOURS', 48),

    /*
    |---------------------------------------------------------------------
    | Magic link (dokumen 12 §1)
    |---------------------------------------------------------------------
    */
    'magic_link_ttl_days' => (int) env('MAGIC_LINK_TTL_DAYS', 30),
    'review_link_ttl_days' => (int) env('REVIEW_LINK_TTL_DAYS', 14),

    /*
    |---------------------------------------------------------------------
    | Media (dokumen 11 §2)
    |---------------------------------------------------------------------
    */
    'media_disk' => env('MEDIA_DISK', 'public'),
    /*
     * GD cukup untuk semua yang kita lakukan dan tersedia di mana saja.
     * Imagick lebih cepat dan hasilnya sedikit lebih halus; pakai bila ada
     * di server produksi.
     */
    'image_driver' => env('IMAGE_DRIVER', 'gd'),

    'image_variants' => [400, 800, 1200],
    'image_quality' => 82,
    /*
     * Gambar OG dibuat JPEG, bukan WebP: perayap WhatsApp, Telegram, dan
     * beberapa klien email masih belum andal membaca WebP di og:image.
     */
    'og_image_size' => [1200, 630],
    'og_image_quality' => env('OG_IMAGE_QUALITY', 86),

    /*
     * Di atas berapa ucapan buku ucapan dirender di antrean, bukan di
     * dalam permintaan. Angka dan alasannya ada di
     * WishBook::AMBANG_ANTREAN, yang juga jadi nilai bawaannya.
     *
     * Bisa diatur karena yang menentukan bukan kodenya melainkan mesinnya:
     * ambang 150 pas untuk VPS 2 vCPU, tapi di satu inti bersama render
     * yang sama butuh beberapa kali lebih lama dan ambangnya perlu lebih
     * rendah.
     */
    'wish_book_queue_threshold' => env(
        'WISH_BOOK_QUEUE_THRESHOLD',
        WishBook::AMBANG_ANTREAN,
    ),

    /*
     * Peta lokasi. Gambar diambil di server lalu disimpan, TIDAK ditautkan
     * langsung dari HTML: menautkan URL Static Maps akan membocorkan kunci
     * API ke setiap tamu yang membuka undangan, dan menagih satu permintaan
     * per kunjungan alih-alih satu kali saja.
     *
     * Tanpa kunci, peta tidak dibuat dan section acara jatuh ke tombol
     * "Buka di Google Maps" yang sudah jalan. Admin juga boleh mengunggah
     * gambar petanya sendiri ke `static_map_path`.
     */
    'maps' => [
        'key' => env('STATIC_MAPS_KEY'),
        'size' => [640, 320],
        'zoom' => env('STATIC_MAPS_ZOOM', 16),
        'scale' => 2,
        'marker_color' => env('STATIC_MAPS_MARKER', '0x8A9A5B'),
        'quality' => 80,
    ],

    // FreeType tidak bisa membaca woff2, jadi gambar OG memakai TTF sendiri.
    // Lihat resources/fonts/README.md.
    'og_font_display' => resource_path('fonts/CormorantGaramond-SemiBold.ttf'),
    'og_font_body' => resource_path('fonts/Inter-Regular.ttf'),

    /*
     * Pernah ada tiga kunci di sini yang tidak dibaca satu baris pun:
     *
     * - `max_image_bytes` menduplikasi batas yang sebenarnya hidup di
     *   aturan validasi unggahan (`max:10240` di portal, `max:12288` di
     *   admin). Dua angka untuk satu aturan, dan yang di sini mati.
     * - `max_audio_bytes` membatasi fitur yang belum dibangun: tidak ada
     *   endpoint unggah audio di mana pun.
     * - `static_maps_key` adalah duplikat dari `maps.key` di atas, yang
     *   membaca env yang sama persis. Siapa pun yang mengisi
     *   STATIC_MAPS_KEY melihat dua tempat untuk satu hal, dan hanya
     *   satu yang berpengaruh.
     *
     * Batas unggahan baru pantas pindah ke sini kalau ada yang
     * membacanya. Sebelum itu, satu-satunya tempatnya adalah aturan
     * validasi, karena di situlah ia ditegakkan.
     */

    /*
    |---------------------------------------------------------------------
    | Slug terlarang (dokumen 04 §8)
    |---------------------------------------------------------------------
    */
    'reserved_slugs' => [
        'admin', 'api', 'tema', 'themes', 'paket', 'packages', 'pesan', 'order',
        'cek-pesanan', 'isi', 'review', 'scan', 'demo', 'login', 'logout',
        'register', 'password', 'email', 'storage', 'assets', 'build', 'images',
        'img', 'css', 'js', 'favicon.ico', 'robots.txt', 'sitemap.xml',
        'well-known', 'u', 'uk', 'undanganku', 'blog', 'kontak', 'tentang',
        'privasi', 'syarat',
    ],

    /*
    |---------------------------------------------------------------------
    | Retensi (dokumen 12 §10)
    |---------------------------------------------------------------------
    */
    'retention' => [
        'visits_days' => 90,
        'soft_deleted_days' => 30,
        'cold_storage_days' => 180,
    ],
];
